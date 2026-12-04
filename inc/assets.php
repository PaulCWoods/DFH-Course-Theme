<?php
/**
 * Assets: where the library's published CSS and DFH Shared Styles are loaded
 * from, and the scripts each page needs.
 */

/**
 * The library's published CSS, pinned to a version. Define DFH_COMPONENTS_CSS
 * in wp-config.php to load another build (a local one, or the next version).
 */
function dfh_library_css($file)
{
    $base = defined('DFH_COMPONENTS_CSS') ? DFH_COMPONENTS_CSS : 'https://components.designforhumans.blog/css/1.4.0';
    return rtrim($base, '/') . '/' . $file;
}

/**
 * DFH Shared Styles (what the course, the blog and the components docs share),
 * pinned to a tag. Define DFH_SHARED_CSS in wp-config.php to load another
 * build (a local one, or the next version).
 */
function dfh_shared_css()
{
    return defined('DFH_SHARED_CSS') ? DFH_SHARED_CSS : 'https://cdn.jsdelivr.net/gh/PaulCWoods/dfh-shared-styles@0.5.1/dist/dfh-site.css';
}

/* A script from js/, versioned by its file's modified time */
function dfh_enqueue_theme_script($handle, $file)
{
    $path = get_theme_file_path("js/{$file}");
    wp_enqueue_script($handle, get_theme_file_uri("js/{$file}"), array(), filemtime($path), array('strategy' => 'defer', 'in_footer' => true));
}

/**
 * Each page's scripts. A lesson's only for someone who can read it (the
 * template shows them the gate otherwise); the video player and its toggle
 * only where there's a video.
 */
function dfh_enqueue_scripts()
{
    $readable_lesson = is_singular('lesson') && dfh_user_can_read_lesson(get_queried_object_id());
    if ($readable_lesson) {
        dfh_enqueue_theme_script('dfh-lesson', 'lesson.js');
        wp_add_inline_script('dfh-lesson', 'window.dfhLesson = ' . wp_json_encode(array('ajaxUrl' => admin_url('admin-ajax.php'))) . ';', 'before');
    }
    if ($readable_lesson && get_post_meta(get_queried_object_id(), 'mux_playback_id', true)) {
        wp_enqueue_script('mux-player', 'https://cdn.jsdelivr.net/npm/@mux/mux-player@3.14.1', array(), null, array('strategy' => 'defer', 'in_footer' => true));
        dfh_enqueue_theme_script('dfh-video-toggle', 'video-toggle.js');
    }
    if (is_page('register')) {
        dfh_enqueue_theme_script('dfh-register-error', 'register-error.js');
    }
}
add_action('wp_enqueue_scripts', 'dfh_enqueue_scripts');

/**
 * Umami visitor counts: no cookies, nothing stored on the device. The
 * course shares the docs' website id (Umami Cloud's free plan counts one
 * website), so filter by hostname in Umami. data-domains counts the live
 * site only, so the local site never sends a visit. UTM tags on newsletter
 * links (dfh_free_lesson_share_url()) show up as campaigns.
 */
function dfh_umami()
{
    wp_print_script_tag(array(
        'src' => 'https://cloud.umami.is/script.js',
        'defer' => true,
        'data-website-id' => '7584a422-4fbc-49ae-86e8-c549eb817998',
        'data-domains' => 'courses.designforhumans.blog',
    ));
}
add_action('wp_head', 'dfh_umami');
