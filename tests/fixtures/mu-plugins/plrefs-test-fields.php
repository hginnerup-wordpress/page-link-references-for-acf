<?php
// Test fields and shortcodes for the compatibility tests (tests/ci/run.sh). Generic test data only.
add_action('acf/init', function () {
    acf_add_local_field_group([
        'key' => 'group_plrefs_test', 'title' => 'Link test',
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'page']]],
        'fields' => [
            ['key' => 'field_plrefs_test_link', 'name' => 'plrefs_test_link', 'label' => 'Link', 'type' => 'link', 'return_format' => 'array'],
        ],
    ]);
});

// [plrefs_test_link]: the page's Link field as a link. [plrefs_test_menu]: the test menu.
add_shortcode('plrefs_test_link', function () {
    $link = function_exists('get_field') ? get_field('plrefs_test_link') : null;
    return is_array($link) ? '<a class="plrefs-test-link" href="' . esc_url($link['url']) . '">' . esc_html($link['title']) . '</a>' : '';
});
add_shortcode('plrefs_test_menu', function () {
    return (string) wp_nav_menu(['menu' => 'Link test menu', 'echo' => false, 'container' => false, 'fallback_cb' => false]);
});
