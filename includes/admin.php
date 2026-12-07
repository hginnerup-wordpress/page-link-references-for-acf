<?php
namespace AcfPageLinkReferences;

defined('ABSPATH') || exit;

/*
 * Admin tool, one page under Tools (administrators, manage_options): the scan with status and location filters,
 * the stored http:// site addresses, and "Update all references", which runs migrate_batch() in AJAX batches.
 */

const ADMIN_PAGE = 'acf-page-link-references';
const PER_PAGE = 100;

add_action('admin_menu', function () {
    add_management_page(
        __('Page links (ACF)', 'acf-page-link-references'),
        __('Page links (ACF)', 'acf-page-link-references'),
        'manage_options',
        ADMIN_PAGE,
        __NAMESPACE__ . '\render_admin_page'
    );
});

add_action('wp_ajax_acf_page_link_references_migrate', function () {
    check_ajax_referer('acf_page_link_references_migrate');
    if (!current_user_can('manage_options')) {
        wp_send_json_error(null, 403);
    }
    wp_send_json_success(migrate_batch(25, legacy_anchor_key()));
});

/** Menu anchor meta key of an earlier site-specific field, moved by the update (filter `acf_page_link_references_legacy_anchor_key`). */
function legacy_anchor_key(): ?string
{
    $key = apply_filters('acf_page_link_references_legacy_anchor_key', '');
    return is_string($key) && $key !== '' ? $key : null;
}

function render_admin_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $rows = scan(legacy_anchor_key());
    $statuses = status_labels();
    $locations = location_labels();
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
    $paged = max(1, (int) ($_GET['paged'] ?? 1));
    $pages = max(1, (int) ceil(count($filtered) / PER_PAGE));
    $shown = array_slice($filtered, ($paged - 1) * PER_PAGE, PER_PAGE);
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Page links (ACF)', 'acf-page-link-references'); ?></h1>
        <p><?php esc_html_e('Links to this site\'s pages and posts are stored with the page\'s ID, so they follow a changed slug or site address. This list shows every ACF link field value and every menu item.', 'acf-page-link-references'); ?></p>
        <p>
            <?php foreach ($counts as $key => $n) {
                printf('<strong>%s:</strong> %d &nbsp; ', esc_html($statuses[$key] ?? $key), (int) $n);
            } ?>
        </p>
        <p>
            <button type="button" class="button button-primary" id="acf-page-link-references-migrate" <?php disabled($pending, 0); ?>>
                <?php esc_html_e('Update all references', 'acf-page-link-references'); ?>
            </button>
            <span id="acf-page-link-references-progress" aria-live="polite">
                <?php printf(esc_html__('%d to update.', 'acf-page-link-references'), (int) $pending); ?>
            </span>
        </p>
        <form method="get">
            <input type="hidden" name="page" value="<?php echo esc_attr(ADMIN_PAGE); ?>">
            <label for="acf-page-link-references-status"><?php esc_html_e('Status', 'acf-page-link-references'); ?></label>
            <select name="status" id="acf-page-link-references-status">
                <option value=""><?php esc_html_e('All', 'acf-page-link-references'); ?></option>
                <option value="pending" <?php selected($status, 'pending'); ?>><?php esc_html_e('To update', 'acf-page-link-references'); ?></option>
                <?php foreach ($statuses as $key => $label) { ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?>><?php echo esc_html($label); ?></option>
                <?php } ?>
                <option value="http" <?php selected($status, 'http'); ?>><?php esc_html_e('http:// site address', 'acf-page-link-references'); ?></option>
            </select>
            <label for="acf-page-link-references-location"><?php esc_html_e('Location', 'acf-page-link-references'); ?></label>
            <select name="location" id="acf-page-link-references-location">
                <option value=""><?php esc_html_e('All', 'acf-page-link-references'); ?></option>
                <?php foreach ($locations as $key => $label) { ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($location, $key); ?>><?php echo esc_html($label); ?></option>
                <?php } ?>
            </select>
            <?php submit_button(__('Filter', 'acf-page-link-references'), 'secondary', '', false); ?>
            <span><?php printf(esc_html__('%d rows', 'acf-page-link-references'), count($filtered)); ?></span>
        </form>
        <table class="widefat striped" style="margin-top:12px">
            <thead><tr>
                <th><?php esc_html_e('Status', 'acf-page-link-references'); ?></th>
                <th><?php esc_html_e('Location', 'acf-page-link-references'); ?></th>
                <th><?php esc_html_e('Address', 'acf-page-link-references'); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($shown as $row) {
                $edit = $row['location'] === 'post' ? get_edit_post_link($row['object_id']) : ($row['location'] === 'menu' ? admin_url('nav-menus.php') : '');
                ?>
                <tr>
                    <td><?php echo esc_html($statuses[$row['status']] ?? $row['status']);
                        echo $row['http'] ? ' · http://' : '';
                        echo !empty($row['legacy']) ? ' · ' . esc_html__('old anchor field', 'acf-page-link-references') : ''; ?></td>
                    <td><?php echo $edit ? '<a href="' . esc_url($edit) . '">' . esc_html(row_location($row)) . '</a>' : esc_html(row_location($row)); ?></td>
                    <td><code><?php echo esc_html($row['url']); ?></code></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
        <?php if ($pages > 1) {
            echo '<p>' . paginate_links(['base' => add_query_arg('paged', '%#%'), 'format' => '', 'current' => $paged, 'total' => $pages]) . '</p>';
        } ?>
        <h2><?php esc_html_e('Stored http:// site addresses', 'acf-page-link-references'); ?></h2>
        <p><?php esc_html_e('Listed only, never changed here. Store this site\'s addresses as // (or https:// where // cannot work), never http://.', 'acf-page-link-references'); ?></p>
        <?php if (!$http) { ?>
            <p><?php esc_html_e('None.', 'acf-page-link-references'); ?></p>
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
        var button = document.getElementById('acf-page-link-references-migrate');
        var progress = document.getElementById('acf-page-link-references-progress');
        if (!button) return;
        var updated = 0;
        function batch() {
            var body = new URLSearchParams({action: 'acf_page_link_references_migrate', _ajax_nonce: <?php echo wp_json_encode(wp_create_nonce('acf_page_link_references_migrate')); ?>});
            fetch(ajaxurl, {method: 'POST', credentials: 'same-origin', body: body}).then(function (r) { return r.json(); }).then(function (json) {
                if (!json.success) throw new Error();
                updated += json.data.updated;
                progress.textContent = <?php echo wp_json_encode(__('Updated: %1$d. Remaining: %2$d.', 'acf-page-link-references')); ?>.replace('%1$d', updated).replace('%2$d', json.data.remaining);
                if (json.data.remaining > 0 && json.data.updated > 0) return batch();
                location.reload();
            }).catch(function () {
                progress.textContent = <?php echo wp_json_encode(__('The update stopped. Reload the page and try again.', 'acf-page-link-references')); ?>;
                button.disabled = false;
            });
        }
        button.addEventListener('click', function () { button.disabled = true; batch(); });
    })();
    </script>
    <?php
}
