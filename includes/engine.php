<?php
namespace PageLinkReferencesForAcf;

defined('ABSPATH') || exit;

/*
 * One engine for the ACF filters, the admin tool and WP-CLI.
 *
 * An internal link is an address on this site's host (or root-relative) that resolves to a post of any public type.
 * Its reference is the post ID plus the part after the path (`?query#fragment`). Rendered addresses are
 * root-relative (`/path/#anchor`), so they carry neither host nor scheme.
 */

/** Post ID and suffix (?query#fragment) of an internal address, or null when it is external or resolves to nothing. */
function internal_target(string $url): ?array
{
    if (!is_site_address($url)) {
        return null;
    }
    $parts = wp_parse_url(trim($url));
    $path = $parts['path'] ?? '/';
    $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    $post_id = 0;
    if (trailingslashit($path) === $home_path) {
        $post_id = get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;
    } else {
        $post_id = url_to_postid(home_url(substr($path, strlen(rtrim($home_path, '/')))));
        if ($post_id <= 0) {
            // url_to_postid() does not resolve the posts page; pages also resolve by their path.
            $page = get_page_by_path(trim(substr($path, strlen(rtrim($home_path, '/'))), '/'));
            $post_id = $page ? (int) $page->ID : 0;
        }
    }
    if ($post_id <= 0) {
        return null;
    }
    $suffix = (isset($parts['query']) ? '?' . $parts['query'] : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    return ['post_id' => $post_id, 'fragment' => $suffix];
}

/** Whether an address points at this site: same host (any or no scheme) or root-relative. Not #anchor, mailto:, tel:. */
function is_site_address(string $url): bool
{
    $url = trim($url);
    if ($url === '' || $url[0] === '#' || $url[0] === '?') {
        return false;
    }
    $parts = wp_parse_url($url);
    if (!is_array($parts) || isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
        return false;
    }
    $host = $parts['host'] ?? '';
    if ($host === '') {
        return isset($parts['path']) && $parts['path'] !== '' && $parts['path'][0] === '/';
    }
    return strcasecmp($host, (string) wp_parse_url(home_url(), PHP_URL_HOST)) === 0;
}

/** Root-relative address of a post plus suffix. */
function relative_permalink(int $post_id, string $suffix = ''): string
{
    return wp_make_link_relative((string) get_permalink($post_id)) . $suffix;
}

/** Whether a referenced post still exists outside the trash. */
function target_exists(int $post_id): bool
{
    $status = get_post_status($post_id);
    return $status && $status !== 'trash';
}

/** ACF link value with its reference added (or removed when the address is no longer internal). `url` becomes root-relative. */
function with_reference($value)
{
    if (!is_array($value) || empty($value['url'])) {
        return $value;
    }
    unset($value['post_id'], $value['fragment']);
    $target = internal_target((string) $value['url']);
    if ($target) {
        $value['post_id'] = $target['post_id'];
        $value['fragment'] = $target['fragment'];
        $value['url'] = relative_permalink($target['post_id'], $target['fragment']);
    }
    return $value;
}

/** ACF link value with `url` rebuilt from its reference; a missing target keeps the stored address. */
function resolve($value)
{
    if (is_array($value) && !empty($value['post_id']) && target_exists((int) $value['post_id'])) {
        $value['url'] = relative_permalink((int) $value['post_id'], (string) ($value['fragment'] ?? ''));
    }
    return $value;
}

/** Status of a stored ACF link value: reference, broken, internal, unresolved, external or empty. */
function link_status($value): string
{
    if (!is_array($value) || empty($value['url'])) {
        return 'empty';
    }
    if (!empty($value['post_id'])) {
        return target_exists((int) $value['post_id']) ? 'reference' : 'broken';
    }
    if (internal_target((string) $value['url'])) {
        return 'internal';
    }
    return is_site_address((string) $value['url']) ? 'unresolved' : 'external';
}

/** Whether an address stores this site's host with http://. */
function is_http_site_address(string $url): bool
{
    $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    return $host !== '' && stripos(trim($url), 'http://' . $host) === 0;
}

function status_labels(): array
{
    return [
        'reference' => __('Reference', 'page-link-references-for-acf'),
        'internal' => __('Internal, no reference', 'page-link-references-for-acf'),
        'broken' => __('Target missing', 'page-link-references-for-acf'),
        'unresolved' => __('Site address without a target', 'page-link-references-for-acf'),
        'external' => __('External', 'page-link-references-for-acf'),
    ];
}

function location_labels(): array
{
    return [
        'post' => __('Post meta', 'page-link-references-for-acf'),
        'option' => __('Options', 'page-link-references-for-acf'),
        'term' => __('Term meta', 'page-link-references-for-acf'),
        'user' => __('User meta', 'page-link-references-for-acf'),
        'menu' => __('Menu item', 'page-link-references-for-acf'),
    ];
}

/** ACF field (cached) for a field key, or null. */
function acf_field(string $key): ?array
{
    static $cache = [];
    if (!array_key_exists($key, $cache)) {
        $field = function_exists('acf_get_field') ? acf_get_field($key) : false;
        $cache[$key] = is_array($field) ? $field : null;
    }
    return $cache[$key];
}

/**
 * Every stored ACF link value (post, term and user meta outside revisions; options of any ACF post_id prefix),
 * found through its `_name` → field key companion, which ACF writes for top-level, group, repeater and flexible rows.
 */
function acf_link_rows(): array
{
    global $wpdb;
    $rows = [];
    $tables = [
        'post' => [$wpdb->postmeta, 'post_id', "JOIN $wpdb->posts p ON p.ID = m.post_id AND p.post_type <> 'revision'"],
        'term' => [$wpdb->termmeta, 'term_id', ''],
        'user' => [$wpdb->usermeta, 'user_id', ''],
    ];
    foreach ($tables as $type => [$table, $id_col, $join]) {
        $sql = "SELECT m.$id_col AS object_id, m.meta_key, m.meta_value, k.meta_value AS field_key
            FROM $table m $join
            JOIN $table k ON k.$id_col = m.$id_col AND k.meta_key = CONCAT('_', m.meta_key)
            WHERE k.meta_value LIKE 'field\\_%'";
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery -- only core table and column names are interpolated; a full scan has nothing to cache.
        foreach ($wpdb->get_results($sql) as $r) {
            $field = acf_field((string) $r->field_key);
            if (($field['type'] ?? '') === 'link') {
                $rows[] = ['location' => $type, 'object_id' => (int) $r->object_id, 'key' => $r->meta_key,
                    'field' => $field, 'value' => maybe_unserialize($r->meta_value)];
            }
        }
    }
    $sql = "SELECT o.option_name, o.option_value, k.option_value AS field_key FROM $wpdb->options o
        JOIN $wpdb->options k ON k.option_name = CONCAT('_', o.option_name)
        WHERE k.option_value LIKE 'field\\_%'";
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- a fixed query on core tables; a full scan has nothing to cache.
    foreach ($wpdb->get_results($sql) as $r) {
        $field = acf_field((string) $r->field_key);
        if (($field['type'] ?? '') === 'link') {
            $rows[] = ['location' => 'option', 'object_id' => 0, 'key' => $r->option_name,
                'field' => $field, 'value' => maybe_unserialize($r->option_value)];
        }
    }
    return $rows;
}

/** Menu items: post/term items are references; custom items are internal, unresolved or external. */
function menu_rows(?string $import_anchor_key = null): array
{
    $rows = [];
    foreach (get_posts(['post_type' => 'nav_menu_item', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC']) as $item) {
        $type = (string) get_post_meta($item->ID, '_menu_item_type', true);
        $url = (string) get_post_meta($item->ID, '_menu_item_url', true);
        $anchor = (string) get_post_meta($item->ID, MENU_ANCHOR_META, true);
        if ($type === 'custom') {
            $target = internal_target($url);
            // A query string cannot be kept on a post item, so such a link stays a custom link.
            $convertible = $target && ($target['fragment'] === '' || '#' . sanitize_anchor($target['fragment']) === $target['fragment']);
            $status = $convertible ? 'internal' : (is_site_address($url) ? 'unresolved' : 'external');
        } else {
            $object_id = (int) get_post_meta($item->ID, '_menu_item_object_id', true);
            $status = $type === 'post_type' && !target_exists($object_id) ? 'broken' : 'reference';
            $url = $type === 'post_type' ? relative_permalink($object_id) : (string) get_term_link($object_id, (string) get_post_meta($item->ID, '_menu_item_object', true));
            if (is_wp_error($url)) {
                $url = '';
            }
            $url .= $anchor !== '' ? '#' . $anchor : '';
        }
        $imported = $import_anchor_key ? (string) get_post_meta($item->ID, $import_anchor_key, true) : '';
        $rows[] = ['location' => 'menu', 'object_id' => $item->ID, 'key' => $item->post_title, 'field' => null,
            'value' => ['url' => $url], 'status' => $status, 'import' => $imported !== ''];
    }
    return $rows;
}

/** The whole scan: one row per ACF link value and menu item, with status, label and address. */
function scan(?string $import_anchor_key = null): array
{
    $rows = [];
    foreach (acf_link_rows() as $row) {
        $row['status'] = link_status($row['value']);
        if ($row['status'] === 'empty') {
            continue;
        }
        $rows[] = $row;
    }
    $rows = array_merge($rows, menu_rows($import_anchor_key));
    foreach ($rows as &$row) {
        $row['url'] = is_array($row['value']) ? (string) ($row['value']['url'] ?? '') : '';
        $row['http'] = is_http_site_address($row['url']);
        $row['pending'] = $row['status'] === 'internal' || !empty($row['import']);
    }
    return $rows;
}

/** Counts per status. */
function count_statuses(array $rows): array
{
    $counts = array_fill_keys(array_keys(status_labels()), 0);
    foreach ($rows as $row) {
        $counts[$row['status']] = ($counts[$row['status']] ?? 0) + 1;
    }
    return $counts;
}

/** Writes the reference for one pending row. Returns true when something was stored. */
function migrate_row(array $row, ?string $import_anchor_key = null): bool
{
    if ($row['location'] === 'menu') {
        return migrate_menu_item((int) $row['object_id'], $import_anchor_key);
    }
    $new = with_reference($row['value']);
    if ($new === $row['value']) {
        return false;
    }
    switch ($row['location']) {
        case 'post': return (bool) update_post_meta($row['object_id'], $row['key'], wp_slash($new));
        case 'term': return (bool) update_term_meta($row['object_id'], $row['key'], wp_slash($new));
        case 'user': return (bool) update_user_meta($row['object_id'], $row['key'], wp_slash($new));
        case 'option': return (bool) update_option($row['key'], $new);
    }
    return false;
}

/** Turns a custom menu item to an internal page into a post item plus anchor; imports an anchor stored under another meta key. */
function migrate_menu_item(int $item_id, ?string $import_anchor_key = null): bool
{
    $changed = false;
    if ($import_anchor_key) {
        $imported = (string) get_post_meta($item_id, $import_anchor_key, true);
        if ($imported !== '') {
            update_post_meta($item_id, MENU_ANCHOR_META, sanitize_anchor($imported));
            delete_post_meta($item_id, $import_anchor_key);
            $changed = true;
        }
    }
    if (get_post_meta($item_id, '_menu_item_type', true) !== 'custom') {
        return $changed;
    }
    $target = internal_target((string) get_post_meta($item_id, '_menu_item_url', true));
    if (!$target) {
        return $changed;
    }
    $anchor = sanitize_anchor($target['fragment']);
    if ($target['fragment'] !== '' && '#' . $anchor !== $target['fragment']) {
        return $changed; // A query string cannot be kept on a post item; leave it as a custom link.
    }
    $post = get_post($target['post_id']);
    update_post_meta($item_id, '_menu_item_type', 'post_type');
    update_post_meta($item_id, '_menu_item_object', $post->post_type);
    update_post_meta($item_id, '_menu_item_object_id', (string) $post->ID);
    update_post_meta($item_id, '_menu_item_url', '');
    $anchor === '' ? delete_post_meta($item_id, MENU_ANCHOR_META) : update_post_meta($item_id, MENU_ANCHOR_META, $anchor);
    return true;
}

/** Processes up to $limit pending rows. Returns ['updated' => n, 'remaining' => n]. */
function migrate_batch(int $limit = 50, ?string $import_anchor_key = null, bool $dry_run = false, ?callable $report = null): array
{
    $pending = array_values(array_filter(scan($import_anchor_key), fn($row) => $row['pending']));
    $updated = 0;
    foreach (array_slice($pending, 0, $limit) as $row) {
        if ($report) {
            $report($row);
        }
        if (!$dry_run && migrate_row($row, $import_anchor_key)) {
            $updated++;
        }
    }
    return ['updated' => $updated, 'remaining' => $dry_run ? count($pending) : max(0, count($pending) - $limit)];
}

function sanitize_anchor($anchor): string
{
    return (string) preg_replace('/[^A-Za-z0-9_-]/', '', ltrim(trim((string) $anchor), '#'));
}

/** Readable location of a scan row. */
function row_location(array $row): string
{
    $label = $row['field']['label'] ?? '';
    switch ($row['location']) {
        case 'post':
            $title = get_the_title($row['object_id']);
            return sprintf('%s %d (%s) · %s', get_post_type($row['object_id']), $row['object_id'], $title, $label ?: $row['key']);
        case 'term':
            $term = get_term($row['object_id']);
            return sprintf('term %d (%s) · %s', $row['object_id'], $term && !is_wp_error($term) ? $term->name : '', $label ?: $row['key']);
        case 'user':
            return sprintf('user %d · %s', $row['object_id'], $label ?: $row['key']);
        case 'option':
            return sprintf('%s · %s', $row['key'], $label);
        case 'menu':
            $menus = wp_get_object_terms($row['object_id'], 'nav_menu', ['fields' => 'names']);
            return sprintf('%s · %d %s', is_array($menus) ? implode(', ', $menus) : '', $row['object_id'], $row['key']);
    }
    return '';
}

/**
 * Stored http:// addresses of this site's host anywhere in posts, meta and options (plain or JSON-escaped),
 * outside revisions and transients. Listed only; never changed by this plugin.
 */
function http_site_strings(): array
{
    global $wpdb;
    $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    if ($host === '') {
        return [];
    }
    $plain = '%' . $wpdb->esc_like('http://' . $host) . '%';
    $json = '%' . $wpdb->esc_like('http:\\/\\/' . $host) . '%';
    $out = [];
    $queries = [
        'post_content' => "SELECT ID AS id, 'post_content' AS k, post_content AS v FROM $wpdb->posts WHERE post_type <> 'revision' AND (post_content LIKE %s OR post_content LIKE %s)",
        'postmeta' => "SELECT m.post_id AS id, m.meta_key AS k, m.meta_value AS v FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id AND p.post_type <> 'revision' WHERE m.meta_value LIKE %s OR m.meta_value LIKE %s",
        'termmeta' => "SELECT term_id AS id, meta_key AS k, meta_value AS v FROM $wpdb->termmeta WHERE meta_value LIKE %s OR meta_value LIKE %s",
        'usermeta' => "SELECT user_id AS id, meta_key AS k, meta_value AS v FROM $wpdb->usermeta WHERE meta_value LIKE %s OR meta_value LIKE %s",
        'options' => "SELECT 0 AS id, option_name AS k, option_value AS v FROM $wpdb->options WHERE option_name NOT LIKE '\\_%%transient\\_%%' AND (option_value LIKE %s OR option_value LIKE %s)",
    ];
    foreach ($queries as $table => $sql) {
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- $sql is one of the fixed queries above, prepared here; a full scan has nothing to cache.
        foreach ($wpdb->get_results($wpdb->prepare($sql, $plain, $json)) as $r) {
            $count = substr_count((string) $r->v, 'http://' . $host) + substr_count((string) $r->v, 'http:\\/\\/' . $host);
            $out[] = ['table' => $table, 'id' => (int) $r->id, 'key' => (string) $r->k, 'count' => $count];
        }
    }
    return $out;
}
