<?php
/**
 * Plugin Name: ACF Page Link References
 * Description: Stores links to this site's pages and posts as references, so they follow a changed slug or site address. ACF Link fields keep the page's ID and the #anchor next to the address; menu items get an optional anchor. Includes a scan and update tool (Tools → Page links (ACF) and WP-CLI `wp acf-page-link-references`) for existing content.
 * Author: Henrik Nørgaard Ginnerup
 * License: GPLv2
 * Version: 1.0.0
 * Requires PHP: 8.1
 * Text Domain: acf-page-link-references
 * Domain Path: /languages
 */

namespace AcfPageLinkReferences;

defined('ABSPATH') || exit;

const VERSION = '1.0.0';
const MENU_ANCHOR_META = '_acf_page_link_references_anchor';

add_action('init', function () {
    load_plugin_textdomain('acf-page-link-references', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

require_once __DIR__ . '/includes/engine.php';
require_once __DIR__ . '/includes/acf.php';
require_once __DIR__ . '/includes/menus.php';
require_once __DIR__ . '/includes/admin.php';
if (defined('WP_CLI') && WP_CLI) {
    require_once __DIR__ . '/includes/cli.php';
}
