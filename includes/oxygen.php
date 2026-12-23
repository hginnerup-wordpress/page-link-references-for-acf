<?php
namespace PageLinkReferencesForAcf;

defined('ABSPATH') || exit;

/*
 * Oxygen 6 (and Breakdance): the "Post Permalink" dynamic field prints the full address
 * (https://example.com/news/post/), unlike this plugin's menu and Link field addresses, which are root-relative.
 * Post grids and "more news" loops bound to it would then keep the old site address after a move.
 * Oxygen registers its fields on wp_loaded and has no filter for their output, so the field is swapped for a
 * subclass that returns the same address made root-relative. The builder's field list is unchanged.
 */

add_action('wp_loaded', function () {
    if (!class_exists('\Breakdance\DynamicData\DynamicDataController')
        || !class_exists('\Breakdance\DynamicData\PostPermalink')) {
        return;
    }
    require_once __DIR__ . '/oxygen-post-permalink.php';

    $controller = \Breakdance\DynamicData\DynamicDataController::getInstance();
    foreach ($controller->fields as $i => $field) {
        if ($field instanceof \Breakdance\DynamicData\PostPermalink && !$field instanceof RelativePostPermalink) {
            $controller->fields[$i] = new RelativePostPermalink();
        }
    }
}, 20);
