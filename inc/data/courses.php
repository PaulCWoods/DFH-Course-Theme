<?php
/**
 * Courses and lessons: the lesson tree's order, numbering and children, a
 * course's root lessons and every lesson in it, and the courses a lesson
 * belongs to.
 */

/**
 * The one order for lessons among their siblings: the Order attribute, then
 * the title. Numbering, the tree, reading order and unlocking all use it.
 */
function dfh_lesson_order()
{
    return array('menu_order' => 'ASC', 'title' => 'ASC');
}

/**
 * Every published lesson, loaded once per request with one query: each
 * lesson's parent, and each parent's children in dfh_lesson_order(). The
 * numbering, children, reading order, ancestors and adjacency are all
 * worked out from it, so a page asks the database once however many lessons
 * it lists. Loaded again if a post changes during the request.
 */
function dfh_lesson_tree()
{
    static $tree = null, $version = null;
    $last_changed = wp_cache_get_last_changed('posts');
    if (null !== $tree && $version === $last_changed) {
        return $tree;
    }

    $parents = get_posts(array(
        'post_type' => 'lesson',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => dfh_lesson_order(),
        'fields' => 'id=>parent',
        'no_found_rows' => true,
    ));

    $tree = array('parent' => array(), 'children' => array());
    foreach ($parents as $id => $parent) {
        $tree['parent'][(int) $id] = (int) $parent;
        $tree['children'][(int) $parent][] = (int) $id;
    }
    $version = $last_changed;
    return $tree;
}

/**
 * Load every published lesson's post into WordPress's cache in one query,
 * before drawing a tree: each title and link would otherwise load its own.
 */
function dfh_prime_lessons()
{
    static $primed = null;
    $ids = array_keys(dfh_lesson_tree()['parent']);
    if ($ids && $primed !== $ids) {
        get_posts(array(
            'post_type' => 'lesson',
            'post__in' => $ids,
            'posts_per_page' => -1,
            'orderby' => 'none',
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ));
        $primed = $ids;
    }
}

/* A lesson's ancestors, nearest first, as get_post_ancestors() gives them */
function dfh_lesson_ancestors($lesson_id)
{
    $tree = dfh_lesson_tree();
    $ancestors = array();
    $parent = $tree['parent'][(int) $lesson_id] ?? (int) wp_get_post_parent_id($lesson_id);
    while ($parent && !in_array($parent, $ancestors, true)) {
        $ancestors[] = $parent;
        if (!isset($tree['parent'][$parent])) {
            // An unpublished ancestor: the rest of the way from the database
            return array_merge($ancestors, array_map('intval', get_post_ancestors($parent)));
        }
        $parent = $tree['parent'][$parent];
    }
    return $ancestors;
}

/* A lesson's number in the tree (2.3.1): its place among its siblings at each level */
function dfh_get_lesson_hierarchy_number($post_id = null)
{
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'lesson') {
        return '';
    }

    $tree = dfh_lesson_tree();
    $numbers = array();
    foreach (array_merge(array_reverse(dfh_lesson_ancestors($post->ID)), array($post->ID)) as $id) {
        $parent = $tree['parent'][$id] ?? (int) wp_get_post_parent_id($id);
        $position = array_search($id, $tree['children'][$parent] ?? array(), true);
        $numbers[] = false !== $position ? $position + 1 : 1;
    }
    return implode('.', $numbers);
}

/* Every published lesson under a parent (0: the whole tree), depth first, in reading order */
function dfh_get_ordered_lesson_tree($parent_id = 0)
{
    $tree = dfh_lesson_tree();
    $flattened = array();
    foreach ($tree['children'][(int) $parent_id] ?? array() as $child_id) {
        $flattened[] = $child_id;
        $flattened = array_merge($flattened, dfh_get_ordered_lesson_tree($child_id));
    }
    return $flattened;
}

/**
 * The lessons either side of a lesson in its course's reading order (or in
 * the whole tree, for a lesson in no course): next and previous IDs, or null.
 */
function dfh_get_adjacent_lesson($current_lesson_id, $course_id = 0)
{
    $lessons = array_map('intval', $course_id ? dfh_get_course_lesson_ids($course_id) : dfh_get_ordered_lesson_tree(0));
    $index = array_search((int) $current_lesson_id, $lessons, true);

    return array(
        'next' => false !== $index ? ($lessons[$index + 1] ?? null) : null,
        'previous' => false !== $index && $index > 0 ? $lessons[$index - 1] : null,
    );
}

/* A lesson's published children (0: the top-level lessons), in order */
function dfh_get_lesson_children($parent_id)
{
    return dfh_lesson_tree()['children'][(int) $parent_id] ?? array();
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
        return !array_intersect(dfh_lesson_ancestors($id), $root_ids);
    }));
}

/**
 * Find courses that include the given lesson (by checking each course's root lessons).
 * Returns an array of course post IDs.
 */
function dfh_get_courses_for_lesson($lesson_id)
{
    static $found = array();
    if (isset($found[(int) $lesson_id])) {
        return $found[(int) $lesson_id];
    }

    $ancestors = dfh_lesson_ancestors($lesson_id);
    $matched = array();
    foreach (dfh_course_ids() as $course_id) {
        $roots = dfh_get_course_root_ids($course_id);
        if (empty($roots)) {
            continue;
        }

        foreach ($roots as $root_id) {
            if ($root_id === (int) $lesson_id || in_array($root_id, $ancestors, true)) {
                $matched[] = $course_id;
                break;
            }
        }
    }

    return $found[(int) $lesson_id] = array_values(array_unique($matched));
}

/**
 * The course a lesson is read in: the first of its courses the user has,
 * else its first course, else 0 (a lesson in no course).
 */
function dfh_lesson_course_id($lesson_id, $user_id = 0)
{
    $courses = dfh_get_courses_for_lesson($lesson_id);
    foreach ($courses as $course_id) {
        if (dfh_user_has_course_access($user_id, $course_id)) {
            return (int) $course_id;
        }
    }
    return $courses ? (int) $courses[0] : 0;
}

/* The published courses' IDs, once per request */
function dfh_course_ids()
{
    static $ids = null;
    if (null === $ids) {
        $ids = array_map('intval', get_posts(array('post_type' => 'course', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true)));
    }
    return $ids;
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
    static $found = array();
    $key = (int) $course_id . ':' . wp_cache_get_last_changed('posts');
    if (isset($found[$key])) {
        return $found[$key];
    }
    $lessons = array();
    foreach (dfh_get_root_lesson_ids(dfh_get_course_root_ids($course_id)) as $root_id) {
        $lessons[] = $root_id;
        $lessons = array_merge($lessons, dfh_get_ordered_lesson_tree($root_id));
    }
    return $found[$key] = array_values(array_unique(array_map('intval', $lessons)));
}
