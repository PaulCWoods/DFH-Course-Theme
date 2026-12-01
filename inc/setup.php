<?php
/**
 * Setup: WordPress's own front-end styles and emoji taken out, and the page's meta description.
 */

/**
 * Add a meta description using the current post excerpt when available.
 */
function dfh_add_meta_description()
{
    $description = '';

    if (is_singular()) {
        $description = get_post_field('post_excerpt', get_queried_object_id());
        $description = preg_replace('/\s+/', ' ', wp_strip_all_tags($description));
        $description = trim($description);
    }

    if (empty($description)) {
        $description = 'Learn to design and build digital products that work better for the people who use them.';
    }

    echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
}
add_action('wp_head', 'dfh_add_meta_description', 1);

/**
 * WordPress's own front-end styles. It prints them outside any cascade layer,
 * so they beat every rule in the library's layers whatever its specificity.
 * The course styles its content with the library instead; css/src/wordpress.css
 * covers the WordPress classes that still need styling. The editor keeps them.
 */
function dfh_remove_wordpress_styles()
{
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');
    wp_dequeue_style('woocommerce-inline');
}
add_action('wp_enqueue_scripts', 'dfh_remove_wordpress_styles', 100);

remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
remove_action('wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles');
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');

// Each core block's own stylesheet, which loads when the block is on the page
function dfh_remove_core_block_styles($args, $name)
{
    if (!is_admin() && str_starts_with($name, 'core/')) {
        $args['style_handles'] = array();
    }
    return $args;
}
add_filter('register_block_type_args', 'dfh_remove_core_block_styles', 10, 2);
