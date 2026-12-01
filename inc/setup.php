<?php
/**
 * Setup: what the theme supports, the page's title and meta description,
 * and WordPress's own front-end styles and emoji taken out.
 */

/**
 * WordPress (or Yoast, when it's active) writes the <title>. Not
 * add_theme_support('woocommerce'): without it, WooCommerce draws the shop
 * inside page-shop.php; with it, its own archive template takes the page.
 */
function dfh_setup()
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'gallery', 'caption', 'style', 'script'));
}
add_action('after_setup_theme', 'dfh_setup');

// Titles end with the site's name: "Lesson | Design for Humans Courses"
function dfh_title_separator()
{
    return '|';
}
add_filter('document_title_separator', 'dfh_title_separator');

/**
 * The page's description: its excerpt, else the courses' summary. Yoast
 * prints the tag when it's active, and this is its fallback where no
 * description is set, so a page never gets two.
 */
function dfh_meta_description()
{
    $description = is_singular() ? get_post_field('post_excerpt', get_queried_object_id()) : '';
    $description = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($description)));
    return $description ?: 'Learn to design and build digital products that work better for the people who use them.';
}

function dfh_yoast_meta_description($description)
{
    return $description ?: dfh_meta_description();
}

function dfh_print_meta_description()
{
    echo '<meta name="description" content="' . esc_attr(dfh_meta_description()) . '">' . "\n";
}

if (defined('WPSEO_VERSION')) {
    add_filter('wpseo_metadesc', 'dfh_yoast_meta_description');
} else {
    add_action('wp_head', 'dfh_print_meta_description', 1);
}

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
