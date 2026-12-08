<?php
namespace PageLinkReferencesForAcf;

defined('ABSPATH') || exit;

/*
 * ACF Link fields: whenever ACF saves a link (editor, update_field()), a link to a post on this site also stores
 * `post_id` and `fragment` inside the same array; whenever ACF loads it, `url` is rebuilt from the post's current
 * permalink, root-relative. get_field(), get_sub_field() and every element that reads them get the usual
 * {title, url, target}. Values written outside ACF get their reference from the scan tool or WP-CLI.
 */
add_filter('acf/update_value/type=link', __NAMESPACE__ . '\with_reference', 20);
add_filter('acf/load_value/type=link', __NAMESPACE__ . '\resolve', 20);
