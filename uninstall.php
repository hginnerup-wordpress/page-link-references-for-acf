<?php
/**
 * Removes the menu anchors this plugin stored. ACF link values are left alone: their `url` still works without
 * the plugin, and ACF ignores the extra `post_id` and `fragment` keys.
 */
defined('WP_UNINSTALL_PLUGIN') || exit;

delete_metadata('post', 0, '_plrefs_anchor', '', true);
