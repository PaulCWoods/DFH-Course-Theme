<?php
/**
 * Blocks: library classes on WordPress's block output.
 */

// The footnotes list takes the library's small text
function dfh_footnotes_small_text($content)
{
    $tags = new WP_HTML_Tag_Processor($content);
    if ($tags->next_tag('ol')) {
        $tags->add_class('small-text');
    }
    return $tags->get_updated_html();
}
add_filter('render_block_core/footnotes', 'dfh_footnotes_small_text');
