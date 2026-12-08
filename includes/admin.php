<?php
namespace PageLinkReferencesForAcf;

defined('ABSPATH') || exit;

/*
 * Admin tool, one page under Tools (administrators, manage_options): the scan with status and location filters,
 * the stored http:// site addresses, and "Update all references", which runs migrate_batch() in AJAX batches.
 */

const ADMIN_PAGE = 'page-link-references-for-acf';
const PER_PAGE = 100;

add_action('admin_menu', function () {
    add_management_page(
        __('Page links (ACF)', 'page-link-references-for-acf'),
        __('Page links (ACF)', 'page-link-references-for-acf'),
        'manage_options',
        ADMIN_PAGE,
        __NAMESPACE__ . '\render_admin_page'
    );
});

add_action('wp_ajax_plrefs_migrate', function () {
    check_ajax_referer('plrefs_migrate');
    if (!current_user_can('manage_options')) {
        wp_send_json_error(null, 403);
    }
    wp_send_json_success(migrate_batch(25, import_anchor_key()));
});

/**
 * Menu item meta key under which another plugin or theme stored anchors. Update all references moves them to this
 * plugin's key. Set it with: add_filter('plrefs_import_anchor_meta_key', fn() => '_my_old_anchor');
 */
function import_anchor_key(): ?string
{
    $key = apply_filters('plrefs_import_anchor_meta_key', '');
    return is_string($key) && $key !== '' ? $key : null;
}

function render_admin_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $rows = scan(import_anchor_key());
    $statuses = status_labels();
    $locations = location_labels();
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters and paging.
    $status = sanitize_key(wp_unslash($_GET['status'] ?? ''));
    $location = sanitize_key(wp_unslash($_GET['location'] ?? ''));
    $counts = count_statuses($rows);
    $pending = count(array_filter($rows, fn($row) => $row['pending']));
    $http = http_site_strings();
    $filtered = array_values(array_filter($rows, function ($row) use ($status, $location) {
        if ($status === 'http') {
            $ok = $row['http'];
        } else {
            $ok = $status === '' || $row['status'] === $status || $status === 'pending' && $row['pending'];
        }
        return $ok && ($location === '' || $row['location'] === $location);
    }));
    $paged = max(1, absint(wp_unslash($_GET['paged'] ?? 1)));
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    $pages = max(1, (int) ceil(count($filtered) / PER_PAGE));
    $shown = array_slice($filtered, ($paged - 1) * PER_PAGE, PER_PAGE);
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Page links (ACF)', 'page-link-references-for-acf'); ?></h1>
        <p><?php esc_html_e('Links to this site\'s pages and posts are stored with the page\'s ID, so they follow a changed slug or site address. This list shows every ACF link field value and every menu item.', 'page-link-references-for-acf'); ?></p>
        <p>
            <?php foreach ($counts as $key => $n) {
                printf('<strong>%s:</strong> %d &nbsp; ', esc_html($statuses[$key] ?? $key), (int) $n);
            } ?>
        </p>
        <p>
            <button type="button" class="button button-primary" id="page-link-references-for-acf-migrate" <?php disabled($pending, 0); ?>>
                <?php esc_html_e('Update all references', 'page-link-references-for-acf'); ?>
            </button>
            <span id="page-link-references-for-acf-progress" aria-live="polite">
                <?php
                /* translators: %d: number of references to update */
                printf(esc_html__('%d to update.', 'page-link-references-for-acf'), (int) $pending); ?>
            </span>
        </p>
        <form method="get">
            <input type="hidden" name="page" value="<?php echo esc_attr(ADMIN_PAGE); ?>">
            <label for="page-link-references-for-acf-status"><?php esc_html_e('Status', 'page-link-references-for-acf'); ?></label>
            <select name="status" id="page-link-references-for-acf-status">
                <option value=""><?php esc_html_e('All', 'page-link-references-for-acf'); ?></option>
                <option value="pending" <?php selected($status, 'pending'); ?>><?php esc_html_e('To update', 'page-link-references-for-acf'); ?></option>
                <?php foreach ($statuses as $key => $label) { ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?>><?php echo esc_html($label); ?></option>
                <?php } ?>
                <option value="http" <?php selected($status, 'http'); ?>><?php esc_html_e('http:// site address', 'page-link-references-for-acf'); ?></option>
            </select>
            <label for="page-link-references-for-acf-location"><?php esc_html_e('Location', 'page-link-references-for-acf'); ?></label>
            <select name="location" id="page-link-references-for-acf-location">
                <option value=""><?php esc_html_e('All', 'page-link-references-for-acf'); ?></option>
                <?php foreach ($locations as $key => $label) { ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($location, $key); ?>><?php echo esc_html($label); ?></option>
                <?php } ?>
            </select>
            <?php submit_button(__('Filter', 'page-link-references-for-acf'), 'secondary', '', false); ?>
            <span><?php
                /* translators: %d: number of rows shown */
                printf(esc_html__('%d rows', 'page-link-references-for-acf'), count($filtered)); ?></span>
        </form>
        <table class="widefat striped" style="margin-top:12px">
            <thead><tr>
                <th><?php esc_html_e('Status', 'page-link-references-for-acf'); ?></th>
                <th><?php esc_html_e('Location', 'page-link-references-for-acf'); ?></th>
                <th><?php esc_html_e('Address', 'page-link-references-for-acf'); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($shown as $row) {
                $edit = $row['location'] === 'post' ? get_edit_post_link($row['object_id']) : ($row['location'] === 'menu' ? admin_url('nav-menus.php') : '');
                ?>
                <tr>
                    <td><?php echo esc_html($statuses[$row['status']] ?? $row['status']);
                        echo $row['http'] ? ' · http://' : '';
                        echo !empty($row['import']) ? ' · ' . esc_html__('anchor to import', 'page-link-references-for-acf') : ''; ?></td>
                    <td><?php echo $edit ? '<a href="' . esc_url($edit) . '">' . esc_html(row_location($row)) . '</a>' : esc_html(row_location($row)); ?></td>
                    <td><code><?php echo esc_html($row['url']); ?></code></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
        <?php if ($pages > 1) {
            echo '<p>' . wp_kses_post(paginate_links(['base' => add_query_arg('paged', '%#%'), 'format' => '', 'current' => $paged, 'total' => $pages])) . '</p>';
        } ?>
        <h2><?php esc_html_e('Stored http:// site addresses', 'page-link-references-for-acf'); ?></h2>
        <p><?php esc_html_e('Listed only, never changed here. Store this site\'s addresses as // (or https:// where // cannot work), never http://.', 'page-link-references-for-acf'); ?></p>
        <?php if (!$http) { ?>
            <p><?php esc_html_e('None.', 'page-link-references-for-acf'); ?></p>
        <?php } else { ?>
            <table class="widefat striped"><tbody>
            <?php foreach ($http as $h) {
                printf('<tr><td>%s</td><td>%s</td><td>%s</td><td>×%d</td></tr>', esc_html($h['table']), $h['id'] ? (int) $h['id'] : '', esc_html($h['key']), (int) $h['count']);
            } ?>
            </tbody></table>
        <?php } ?>
    </div>
    <script>
    (function () {
        var button = document.getElementById('page-link-references-for-acf-migrate');
        var progress = document.getElementById('page-link-references-for-acf-progress');
        if (!button) return;
        var updated = 0;
        function batch() {
            var body = new URLSearchParams({action: 'plrefs_migrate', _ajax_nonce: <?php echo wp_json_encode(wp_create_nonce('plrefs_migrate')); ?>});
            fetch(ajaxurl, {method: 'POST', credentials: 'same-origin', body: body}).then(function (r) { return r.json(); }).then(function (json) {
                if (!json.success) throw new Error();
                updated += json.data.updated;
                progress.textContent = <?php
                    /* translators: 1: references updated so far, 2: references remaining */
                    echo wp_json_encode(__('Updated: %1$d. Remaining: %2$d.', 'page-link-references-for-acf')); ?>.replace('%1$d', updated).replace('%2$d', json.data.remaining);
                if (json.data.remaining > 0 && json.data.updated > 0) return batch();
                location.reload();
            }).catch(function () {
                progress.textContent = <?php echo wp_json_encode(__('The update stopped. Reload the page and try again.', 'page-link-references-for-acf')); ?>;
                button.disabled = false;
            });
        }
        button.addEventListener('click', function () { button.disabled = true; batch(); });
    })();
    </script>
    <?php
}
