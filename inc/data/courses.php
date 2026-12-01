<?php
/**
 * Courses and lessons: the lesson tree's order, numbering and children, a
 * course's root lessons and every lesson in it, and the courses a lesson
 * belongs to.
 */

function dfh_get_lesson_hierarchy_number($post_id = null)
{
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'lesson') {
        return '';
    }

    $ancestors = get_post_ancestors($post->ID);
    $ancestors = array_reverse($ancestors);
    $ancestors[] = $post->ID;

    $numbers = array();

    foreach ($ancestors as $ancestor_id) {
        $current_post = get_post($ancestor_id);
        if (!$current_post) {
            continue;
        }

        $siblings = get_posts(array(
            'post_type' => 'lesson',
            'posts_per_page' => -1,
            'post_parent' => $current_post->post_parent,
            'orderby' => 'menu_order title',
            'order' => 'ASC',
            'fields' => 'ids',
        ));

        $position = array_search($current_post->ID, $siblings);
        $numbers[] = (false !== $position) ? ($position + 1) : 1;
    }

    return !empty($numbers) ? implode('.', $numbers) : '';
}

function dfh_get_lesson_code($post_id = null)
{
    if (!$post_id) {
        $post = get_post();
        $post_id = $post ? $post->ID : null;
    }

    if (!$post_id) {
        return '';
    }

    if (function_exists('get_field')) {
        $m = get_field('lesson_module', $post_id);
        $c = get_field('lesson_chapter', $post_id);
        $p = get_field('lesson_page', $post_id);
    } else {
        $m = get_post_meta($post_id, 'lesson_module', true);
        $c = get_post_meta($post_id, 'lesson_chapter', true);
        $p = get_post_meta($post_id, 'lesson_page', true);
    }

    if ($m && $c && $p) {
        return sprintf('%d.%d.%d', (int) $m, (int) $c, (int) $p);
    }

    return dfh_get_lesson_hierarchy_number($post_id);
}

/**
 * Recursively flattens the hierarchical lesson tree into an ordered array of IDs.
 */
function dfh_get_ordered_lesson_tree($parent_id = 0, &$flattened = array())
{
    $args = array(
        'post_type' => 'lesson',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => array('menu_order' => 'ASC', 'date' => 'ASC'),
        'post_parent' => $parent_id,
    );

    $children = get_posts($args);

    foreach ($children as $child) {
        $flattened[] = $child->ID;
        dfh_get_ordered_lesson_tree($child->ID, $flattened);
    }

    return $flattened;
}

/**
 * Find the Next and Previous lesson relative to a current lesson ID in the tree
 */
function dfh_get_adjacent_lesson($current_lesson_id)
{
    $all_lessons = dfh_get_ordered_lesson_tree(0);
    $currentIndex = array_search((int) $current_lesson_id, array_map('intval', $all_lessons), true);

    $result = array(
        'next' => null,
        'previous' => null,
    );

    if (false !== $currentIndex) {
        if (isset($all_lessons[$currentIndex + 1])) {
            $result['next'] = $all_lessons[$currentIndex + 1];
        }
        if (isset($all_lessons[$currentIndex - 1])) {
            $result['previous'] = $all_lessons[$currentIndex - 1];
        }
    }

    return $result;
}

function dfh_get_lesson_children($parent_id)
{
    return get_posts(array(
        'post_type' => 'lesson',
        'post_parent' => $parent_id,
        'posts_per_page' => -1,
        'orderby' => 'menu_order title',
        'order' => 'ASC',
        'fields' => 'ids',
    ));
}

/* A course's root lessons, without any that sit inside another root */
function dfh_get_root_lesson_ids($roots)
{
    if (empty($roots)) {
        return dfh_get_lesson_children(0);
    }
    $root_ids = array();
    foreach ((array) $roots as $r) {
        $id = is_object($r) ? (int) $r->ID : (int) $r;
        if ($id) {
            $root_ids[] = $id;
        }
    }
    $root_ids = array_values(array_unique($root_ids));
    return array_values(array_filter($root_ids, function ($id) use ($root_ids) {
        return !array_intersect(get_post_ancestors($id), $root_ids);
    }));
}

/**
 * Find courses that include the given lesson (by checking each course's root lessons).
 * Returns an array of course post IDs.
 */
function dfh_get_courses_for_lesson($lesson_id)
{
    $courses = get_posts(array(
        'post_type' => 'course',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'fields' => 'ids',
    ));

    $matched = array();
    foreach ($courses as $course_id) {
        // Support both ACF stored arrays and plain postmeta
        $roots = array();
        if (function_exists('get_field')) {
            $roots = get_field('course_root_lessons', $course_id);
        }
        if (empty($roots)) {
            $roots = get_post_meta($course_id, 'course_root_lessons', true);
        }
        if (!is_array($roots)) {
            // Could be single ID or CSV; normalize
            if (empty($roots)) {
                $roots = array();
            } elseif (is_numeric($roots)) {
                $roots = array((int) $roots);
            } elseif (is_string($roots)) {
                $parts = preg_split('/\s*,\s*|\s+/u', trim($roots));
                $roots = array_map('intval', $parts);
            } else {
                $roots = array();
            }
        }

        if (empty($roots)) {
            continue;
        }

        $ancestors = get_post_ancestors($lesson_id);
        foreach ($roots as $root_id) {
            $root_id = (int) $root_id;
            if ($root_id === (int) $lesson_id || in_array($root_id, $ancestors, true)) {
                $matched[] = $course_id;
                break;
            }
        }
    }

    return array_values(array_unique($matched));
}

/**
 * A course's root lesson IDs, however they were stored (an ACF array, an
 * ID, a list in a string or a serialised array).
 */
function dfh_get_course_root_ids($course_id)
{
    $roots = function_exists('get_field') ? get_field('course_root_lessons', $course_id) : null;
    if (empty($roots)) {
        $roots = get_post_meta($course_id, 'course_root_lessons', true);
    }
    if (is_string($roots)) {
        $maybe = @unserialize($roots);
        $roots = false !== $maybe ? $maybe : preg_split('/\s*,\s*|\s+/u', trim($roots));
    }
    $ids = array();
    foreach ((array) $roots as $root) {
        $id = is_object($root) ? (int) $root->ID : (int) $root;
        if ($id) {
            $ids[] = $id;
        }
    }
    return array_values(array_unique($ids));
}

/* Every lesson in a course, in reading order */
function dfh_get_course_lesson_ids($course_id)
{
    $lessons = array();
    foreach (dfh_get_root_lesson_ids(dfh_get_course_root_ids($course_id)) as $root_id) {
        $lessons[] = $root_id;
        $lessons = array_merge($lessons, dfh_get_ordered_lesson_tree($root_id));
    }
    return array_values(array_unique($lessons));
}
