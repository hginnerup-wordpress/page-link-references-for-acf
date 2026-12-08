<?php
namespace PageLinkReferencesForAcf;

defined('ABSPATH') || exit;

/** Scan and update stored links. */
class CLI
{
    /**
     * Lists every ACF link value and menu item with its status, and the stored http:// site addresses.
     *
     * ## OPTIONS
     *
     * [--status=<status>]
     * : Only rows with this status (reference, internal, broken, unresolved, external).
     *
     * [--import-anchor-key=<meta_key>]
     * : Menu item meta key where another plugin or theme stored anchors; items with one are reported as pending.
     */
    public function scan($args, $assoc)
    {
        $rows = scan($assoc['import-anchor-key'] ?? null);
        $only = $assoc['status'] ?? '';
        $out = [];
        foreach ($rows as $row) {
            if ($only === '' || $row['status'] === $only) {
                $out[] = ['status' => $row['status'], 'location' => row_location($row), 'url' => $row['url'], 'http' => $row['http'] ? 'yes' : ''];
            }
        }
        \WP_CLI\Utils\format_items('table', $out, ['status', 'location', 'url', 'http']);
        $this->summary($rows);
    }

    /**
     * Adds references to existing ACF link values and turns custom menu links to this site's pages into page items
     * with an anchor. Stored http:// site addresses are listed, not changed.
     *
     * ## OPTIONS
     *
     * [--dry-run]
     * : Show what would change.
     *
     * [--import-anchor-key=<meta_key>]
     * : Import menu anchors stored under another meta key into this plugin's key.
     */
    public function migrate($args, $assoc)
    {
        $dry = \WP_CLI\Utils\get_flag_value($assoc, 'dry-run', false);
        $imported = $assoc['import-anchor-key'] ?? null;
        $report = function (array $row) use ($dry) {
            \WP_CLI::log(($dry ? 'would update  ' : 'update  ') . row_location($row) . '  ' . $row['url']);
        };
        $total = 0;
        do {
            $result = migrate_batch(100, $imported, $dry, $report);
            $total += $result['updated'];
        } while (!$dry && $result['remaining'] > 0 && $result['updated'] > 0);
        $this->summary(scan($imported));
        \WP_CLI::success($dry ? sprintf('%d pending.', $result['remaining']) : sprintf('%d updated, %d still pending.', $total, $result['remaining']));
    }

    private function summary(array $rows): void
    {
        $counts = count_statuses($rows);
        \WP_CLI::log(implode(', ', array_map(fn($k, $v) => "$k: $v", array_keys($counts), $counts)));
        $http = http_site_strings();
        if ($http) {
            \WP_CLI::log(sprintf('Stored http:// site addresses (not changed): %d', array_sum(array_column($http, 'count'))));
            foreach ($http as $h) {
                \WP_CLI::log(sprintf('  %s %s %s ×%d', $h['table'], $h['id'] ?: '', $h['key'], $h['count']));
            }
        }
    }
}

\WP_CLI::add_command('page-link-references', CLI::class);
