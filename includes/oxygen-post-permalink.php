<?php
namespace PageLinkReferencesForAcf;

defined('ABSPATH') || exit;

/** Oxygen's Post Permalink field with a root-relative address; feeds keep the full address. */
class RelativePostPermalink extends \Breakdance\DynamicData\PostPermalink
{
    public function handler($attributes): \Breakdance\DynamicData\StringData
    {
        $post_id = !empty($attributes['post']) ? $attributes['post'] : 0;
        $url = (string) get_permalink($post_id);
        if ($url !== '' && !is_feed()) {
            $url = wp_make_link_relative($url);
        }
        return \Breakdance\DynamicData\StringData::fromString($url);
    }
}
