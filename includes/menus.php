<?php
namespace PageLinkReferencesForAcf;

defined('ABSPATH') || exit;

/*
 * Menus: page and post menu items already reference their object. An optional anchor (menu item meta, field
 * "Anchor" in Appearance → Menus) is appended at render, so a section link follows its page. On the front end,
 * post and term item addresses are root-relative. Section links get no current-page highlight or aria-current.
 */

add_action('wp_nav_menu_item_custom_fields', function ($item_id, $item) {
    if (($item->type ?? '') === 'custom') {
        return;
    }
    printf(
        '<p class="description description-wide"><label for="edit-menu-item-plrefs-anchor-%1$d">%3$s<br>'
        . '<input type="text" id="edit-menu-item-plrefs-anchor-%1$d" class="widefat" name="menu-item-plrefs-anchor[%1$d]" value="%2$s">'
        . '</label><span class="description">%4$s</span></p>',
        (int) $item_id,
        esc_attr((string) get_post_meta($item_id, MENU_ANCHOR_META, true)),
        esc_html__('Anchor (optional)', 'page-link-references-for-acf'),
        esc_html__('The section\'s anchor without #, e.g. teams. The link then goes straight to that section of the page.', 'page-link-references-for-acf')
    );
}, 10, 2);

add_action('wp_update_nav_menu_item', function ($menu_id, $item_id) {
    // Only the Appearance → Menus form sends the anchors, with its own nonce.
    if (!isset($_POST['update-nav-menu-nonce'])
        || !wp_verify_nonce(sanitize_key(wp_unslash($_POST['update-nav-menu-nonce'])), 'update-nav_menu')) {
        return;
    }
    $posted = isset($_POST['menu-item-plrefs-anchor']) ? map_deep(wp_unslash($_POST['menu-item-plrefs-anchor']), 'sanitize_text_field') : null;
    if (!is_array($posted) || !array_key_exists($item_id, $posted) || !current_user_can('edit_theme_options')) {
        return;
    }
    $anchor = sanitize_anchor((string) $posted[$item_id]);
    $anchor === '' ? delete_post_meta($item_id, MENU_ANCHOR_META) : update_post_meta($item_id, MENU_ANCHOR_META, $anchor);
}, 10, 2);

add_filter('wp_setup_nav_menu_item', function ($item) {
    if (!is_object($item) || empty($item->ID) || ($item->type ?? '') === 'custom' || empty($item->url)) {
        return $item;
    }
    if (!is_admin() && is_site_address((string) $item->url)) {
        $item->url = wp_make_link_relative((string) $item->url);
    }
    $anchor = sanitize_anchor(get_post_meta($item->ID, MENU_ANCHOR_META, true));
    if ($anchor !== '' && strpos($item->url, '#') === false) {
        $item->url .= '#' . $anchor;
        $item->plrefs_anchor = $anchor;
    }
    return $item;
});

add_filter('nav_menu_css_class', function ($classes, $item) {
    return empty($item->plrefs_anchor) ? $classes
        : array_values(array_diff((array) $classes, ['current-menu-item', 'current_page_item']));
}, 10, 2);

add_filter('nav_menu_link_attributes', function ($atts, $item) {
    if (!empty($item->plrefs_anchor)) {
        unset($atts['aria-current']);
    }
    return $atts;
}, 10, 2);
