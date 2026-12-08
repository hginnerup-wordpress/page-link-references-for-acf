<?php
/**
 * Plugin Name:       Page Link References for ACF
 * Plugin URI:        https://wordpress.org/plugins/page-link-references-for-acf/
 * Description:       Stores links to this site's pages and posts as references, so they follow a changed slug or site address. ACF Link fields keep the page's ID and the #anchor next to the address; menu items get an optional anchor. Includes a scan and update tool (Tools → Page links (ACF) and WP-CLI `wp page-link-references`) for existing content.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Tested up to:      7.1
 * Requires PHP:      8.1
 * Author:            Henrik Nørgaard Ginnerup
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       page-link-references-for-acf
 * Domain Path:       /languages
 */

namespace PageLinkReferencesForAcf;

defined('ABSPATH') || exit;

const VERSION = '1.1.0';
const MENU_ANCHOR_META = '_plrefs_anchor';

add_action('init', function () {
    load_plugin_textdomain('page-link-references-for-acf', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

require_once __DIR__ . '/includes/engine.php';
require_once __DIR__ . '/includes/acf.php';
require_once __DIR__ . '/includes/menus.php';
require_once __DIR__ . '/includes/admin.php';
if (defined('WP_CLI') && WP_CLI) {
    require_once __DIR__ . '/includes/cli.php';
}
