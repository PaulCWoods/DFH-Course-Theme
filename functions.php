<?php
/**
 * DFH Course Theme
 *
 * Loads the theme's files, each one area: view/ is how the theme presents
 * the course. The course itself (lessons, enrolment, progress, protection,
 * certificates) is the DFH Courses plugin, which the theme needs.
 */

/**
 * Without the plugin, the templates have nothing to show: visitors get a
 * short "being updated" page (503, so search engines come back) and the
 * admin a notice, rather than a fatal error.
 */
if (!defined('DFH_COURSES_VERSION')) {
    add_action('admin_notices', function () {
        echo '<div class="notice notice-error"><p>The DFH Course Theme needs the DFH Courses plugin. Activate it under Plugins.</p></div>';
    });
    add_action('template_redirect', function () {
        wp_die('The course is being updated. Please come back in a few minutes.', 'Back soon', array('response' => 503));
    });
    return;
}

foreach (array(
    'setup',
    'assets',
    'view/lesson-tree',
    'view/accounts',
    'view/woocommerce',
    'view/blocks',
) as $file) {
    require_once get_theme_file_path("inc/{$file}.php");
}
