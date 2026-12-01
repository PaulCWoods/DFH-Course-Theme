<?php
/**
 * Assets: where the library's published CSS and DFH Shared Styles are loaded from.
 */

/**
 * The library's published CSS, pinned to a version. Define DFH_COMPONENTS_CSS
 * in wp-config.php to load another build (a local one, or the next version).
 */
function dfh_library_css($file)
{
    $base = defined('DFH_COMPONENTS_CSS') ? DFH_COMPONENTS_CSS : 'https://components.designforhumans.blog/css/1.3.3';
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
