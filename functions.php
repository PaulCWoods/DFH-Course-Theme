<?php
/**
 * DFH Course Theme
 *
 * Loads the theme's files, each one area: view/ is how the theme presents
 * the course. The course's functionality (data/ and admin/: what would
 * outlive a redesign) is the DFH Courses plugin. Until the plugin is active
 * on the live site, the theme carries its own copy and loads it only when
 * the plugin isn't there.
 */

$dfh_files = array('setup', 'assets');

if (!defined('DFH_COURSES_VERSION')) {
    array_push(
        $dfh_files,
        'data/post-types',
        'data/fields',
        'data/courses',
        'data/access',
        'data/progress',
        'data/ajax',
        'data/protection',
        'data/woocommerce',
        'data/certificate',
        'admin/meta-boxes',
        'admin/user-profile'
    );
}

array_push($dfh_files, 'view/lesson-tree', 'view/accounts', 'view/woocommerce', 'view/blocks');

foreach ($dfh_files as $file) {
    require_once get_theme_file_path("inc/{$file}.php");
}
unset($dfh_files, $file);
