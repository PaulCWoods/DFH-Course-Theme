<?php
/**
 * DFH Course Theme
 *
 * Loads the theme's files, each one area. data/ is the course's
 * functionality (what would outlive a redesign), admin/ its edit screens,
 * view/ how the theme presents it.
 */

foreach (array(
    'setup',
    'assets',
    'data/post-types',
    'data/fields',
    'data/courses',
    'data/access',
    'data/upgrade',
    'data/progress',
    'data/ajax',
    'data/protection',
    'data/woocommerce',
    'data/certificate',
    'admin/meta-boxes',
    'admin/user-profile',
    'view/lesson-tree',
    'view/accounts',
    'view/woocommerce',
    'view/blocks',
) as $file) {
    require_once get_theme_file_path("inc/{$file}.php");
}
