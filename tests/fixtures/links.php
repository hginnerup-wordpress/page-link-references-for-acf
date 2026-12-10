<?php
/**
 * Test content for the compatibility tests: `wp eval-file tests/fixtures/links.php`.
 * A target page, a source page whose Link field points at it, and a menu with an anchor on the target.
 * Then the target's slug changes; tests/ci/run.sh checks that the link and the menu follow it.
 */

defined('ABSPATH') || exit;

$page = function (string $title, string $slug, string $content = ''): int {
    $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content], true);
    if (is_wp_error($id)) {
        WP_CLI::error($id);
    }
    return (int) $id;
};

$target = $page('Link target', 'link-target');
$source = $page('Link source', 'link-source', '<!-- wp:shortcode -->[plrefs_test_link]<!-- /wp:shortcode --><!-- wp:shortcode -->[plrefs_test_menu]<!-- /wp:shortcode -->');

// Saved like the editor saves it: a full URL, which the plugin stores as a reference.
update_field('plrefs_test_link', ['title' => 'Go to target', 'url' => get_permalink($target), 'target' => ''], $source);
$stored = get_post_meta($source, 'plrefs_test_link', true);
if ((int) ($stored['post_id'] ?? 0) !== $target) {
    WP_CLI::line('::error::The Link field was not stored as a reference to the target page.');
    exit(1);
}
WP_CLI::line('  ok: the Link field is stored as a reference');

$menu = wp_create_nav_menu('Link test menu');
$item = wp_update_nav_menu_item($menu, 0, [
    'menu-item-title' => 'Target section', 'menu-item-object' => 'page', 'menu-item-object-id' => $target,
    'menu-item-type' => 'post_type', 'menu-item-status' => 'publish',
]);
update_post_meta($item, '_plrefs_anchor', 'section-two');

wp_update_post(['ID' => $target, 'post_name' => 'link-target-moved']);
WP_CLI::success('Link test pages and menu are in place; the target moved to /link-target-moved/.');
