<?php
/**
 * Post types: lessons, courses, downloads, sample lessons and testimonials.
 */

/**
 * Register the hierarchical `lesson` custom post type.
 * Supports parent/child nesting for module/chapter/page structure.
 *
 * @return void
 */
function dfh_register_lesson_cpt()
{
    $labels = array(
        'name' => 'Lessons',
        'singular_name' => 'Lesson',
        'menu_name' => 'Course Lessons',
        'add_new' => 'Add New Lesson',
        'add_new_item' => 'Add New Lesson',
        'edit_item' => 'Edit Lesson',
        'new_item' => 'New Lesson',
        'view_item' => 'View Lesson',
        'search_items' => 'Search Lessons',
        'not_found' => 'No lessons found',
        'not_found_in_trash' => 'No lessons found in trash'
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        // No archive and no search results: the course page lists lessons
        'has_archive' => false,
        'exclude_from_search' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => true, // Enables Gutenberg block editor support
        'hierarchical' => true, // Enables parent/child lesson nesting
        'menu_icon' => 'dashicons-welcome-learn-more',
        'supports' => array('title', 'editor', 'thumbnail', 'revisions', 'page-attributes', 'custom-fields'), // page-attributes adds Parent Lesson dropdown; custom-fields enables the Footnotes block.
        'rewrite' => array('slug' => 'lesson', 'with_front' => false),
    );

    register_post_type('lesson', $args);
}
add_action('init', 'dfh_register_lesson_cpt', 0);

/**
 * Register the `course` custom post type.
 * Used for course landing pages and syllabi that reference Lessons.
 *
 * @return void
 */
function dfh_register_course_cpt()
{
    $labels = array(
        'name' => 'Courses',
        'singular_name' => 'Course',
        'menu_name' => 'Courses',
        'add_new' => 'Add New Course',
        'add_new_item' => 'Add New Course',
        'edit_item' => 'Edit Course',
        'new_item' => 'New Course',
        'view_item' => 'View Course',
        'search_items' => 'Search Courses',
        'not_found' => 'No courses found',
        'not_found_in_trash' => 'No courses found in trash'
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'has_archive' => 'course',
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => true, // Enables Gutenberg block editor
        'menu_icon' => 'dashicons-welcome-add-page',
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'page-attributes'),
        'rewrite' => array('slug' => 'course', 'with_front' => false),
    );

    register_post_type('course', $args);
}
add_action('init', 'dfh_register_course_cpt', 0);

/**
 * Register Downloadable Resources Custom Post Type.
 */
function dfh_register_download_post_type()
{
    register_post_type('download', array(
        'labels' => array(
            'name' => __('Downloads', 'dfh'),
            'singular_name' => __('Download', 'dfh'),
            'add_new_item' => __('Add New Download', 'dfh'),
        ),
        // Shown only inside lessons: no pages of their own
        'public' => false,
        'show_ui' => true,
        'has_archive' => false,
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
        'show_in_rest' => true, // Enables the Gutenberg block editor
        'menu_icon' => 'dashicons-media-document',
    ));
}
add_action('init', 'dfh_register_download_post_type');

/**
 * Register Sample Lesson Custom Post Type.
 */
function dfh_register_sample_lesson_post_type()
{
    register_post_type('sample-lesson', array(
        'labels' => array(
            'name' => __('Sample Lessons', 'dfh'),
            'singular_name' => __('Sample Lesson', 'dfh'),
            'add_new_item' => __('Add New Sample Lesson', 'dfh'),
        ),
        'public' => true,
        'has_archive' => false,
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'), // Custom fields enable the Footnotes block.
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-welcome-view-site',
        'rewrite' => array('slug' => 'sample-lesson'),
    ));
}
add_action('init', 'dfh_register_sample_lesson_post_type');

/**
 * Register Testimonial Custom Post Type.
 */
function dfh_register_testimonial_post_type()
{
    register_post_type('testimonial', array(
        'labels' => array(
            'name' => __('Testimonials', 'dfh'),
            'singular_name' => __('Testimonial', 'dfh'),
            'add_new_item' => __('Add New Testimonial', 'dfh'),
        ),
        'public' => false, // We only need them for backend management and frontend display, no single archive page needed
        'show_ui' => true,
        'has_archive' => false,
        'supports' => array('title', 'editor'), // Title = Student Name, Editor = Testimonial Quote
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-testimonial',
    ));
}

add_action('init', 'dfh_register_testimonial_post_type');
