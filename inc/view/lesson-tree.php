<?php
/**
 * Lesson tree markup: a lesson's sub-brand class, its state for the
 * visitor, and the lessons as the library's Navigation Tree and course plan.
 */

/**
 * The sub-brand class for a top-level lesson number, set beside its
 * data-lesson or data-syllabus. Lesson 1 wears the course itself; 2 to 4
 * their own colours (tokens/themes/course-*.json in DFH-Components).
 */
function dfh_lesson_theme_class($number)
{
    $themes = array('1' => 'theme-course', '2' => 'theme-course-aqua', '3' => 'theme-course-purple', '4' => 'theme-course-olive');
    return $themes[(string) $number] ?? '';
}

/**
 * The lesson tree, as the library's Navigation Tree: nested lists of
 * Buttons. A lesson the student can open is a link (aria-current on the
 * page being read); one they haven't reached is an unavailable link,
 * dimmed and locked; for someone without the course, every lesson is
 * plain text, so the plan reads as a list rather than a wall of locks.
 * The caller wraps the lists: a <nav class="navigation-tree"> where the
 * lessons can be opened, a <div class="navigation-tree"> otherwise.
 */
function dfh_lesson_tree_context($course_id = 0)
{
    dfh_prime_lessons();
    $access = dfh_user_has_course_access(0, $course_id);
    return array(
        'active' => $access ? dfh_get_student_current_lesson($course_id) : false,
        'access' => $access,
        'open' => dfh_lessons_open() || current_user_can('manage_options'),
    );
}

/* What a student can do with a lesson: read it, not yet, or only see it.
   A free lesson can be read by anyone, so it's a link for everyone who
   hasn't completed it or isn't on it */
function dfh_lesson_state($lesson_id, $context)
{
    if (!$context['access']) {
        return dfh_lesson_is_free($lesson_id) ? 'free' : 'listed';
    }
    $is_active = $context['active'] && (int) $context['active'] === (int) $lesson_id;
    if (dfh_is_lesson_completed($lesson_id)) {
        return 'complete';
    }
    if ($is_active) {
        return 'in-progress';
    }
    if (dfh_lesson_is_free($lesson_id)) {
        return 'free';
    }
    return $context['open'] ? 'open' : 'locked';
}

/* Started: the lesson or any lesson under it is complete or in progress */
function dfh_lesson_started($lesson_id, $context)
{
    if (in_array(dfh_lesson_state($lesson_id, $context), array('complete', 'in-progress'), true)) {
        return true;
    }
    foreach (dfh_get_lesson_children($lesson_id) as $child_id) {
        if (dfh_lesson_started($child_id, $context)) {
            return true;
        }
    }
    return false;
}

function dfh_lesson_status_html($state)
{
    $statuses = array(
        'complete' => '<span class="status status--plain status--success"><svg class="icon" width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#check" /></svg><span class="status__text">Complete</span></span>',
        'in-progress' => '<span class="status status--plain status--accent"><span class="status__text">In progress</span></span>',
        'free' => '<span class="status status--plain status--info"><span class="status__text">Free</span></span>',
    );
    return $statuses[$state] ?? '';
}

function dfh_lesson_label_html($lesson_id)
{
    $code = dfh_get_lesson_hierarchy_number($lesson_id);
    return ($code ? esc_html($code) . ' ' : '') . esc_html(get_the_title($lesson_id));
}

function dfh_render_lesson_item($lesson_id, $context)
{
    $label = '<span>' . dfh_lesson_label_html($lesson_id) . '</span>';
    $state = dfh_lesson_state($lesson_id, $context);

    if ('listed' === $state) {
        return '<span class="button">' . $label . '</span>';
    }
    if ('locked' === $state) {
        return '<a role="link" class="button" aria-disabled="true">' . $label
            . '<svg class="icon" width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#lock" /></svg><span class="sr-only">, locked</span></a>';
    }

    $bookmark = dfh_is_lesson_bookmarked($lesson_id)
        ? '<svg class="icon" width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#bookmark-filled" /></svg><span class="sr-only">, bookmarked</span>'
        : '';
    $current = (int) $lesson_id === (int) get_the_ID() ? ' aria-current="page"' : '';

    return '<a class="button" href="' . esc_url(get_permalink($lesson_id)) . '"' . $current . '>' . $label . $bookmark . dfh_lesson_status_html($state) . '</a>';
}

/* An <ol> of lessons, each with its own children nested inside it, and a
   Divider between them when $divided */
function dfh_render_lesson_list($lesson_ids, $context, $divided = false)
{
    if (empty($lesson_ids)) {
        return '';
    }
    $output = '<ol>';
    foreach ($lesson_ids as $i => $lesson_id) {
        if ($divided && $i > 0) {
            $output .= '<li role="separator" class="divider"></li>';
        }
        $output .= '<li>' . dfh_render_lesson_item($lesson_id, $context)
            . dfh_render_lesson_list(dfh_get_lesson_children($lesson_id), $context) . '</li>';
    }
    return $output . '</ol>';
}

/* A lesson's children, in the course it's read in */
function dfh_render_lesson_children($parent_id, $course_id = 0)
{
    return dfh_render_lesson_list(dfh_get_lesson_children($parent_id), dfh_lesson_tree_context($course_id));
}

/* A course's lessons (every top-level lesson, without a course) */
function dfh_render_lesson_tree($course_id = 0)
{
    $roots = $course_id ? dfh_get_course_root_ids($course_id) : null;
    return dfh_render_lesson_list(dfh_get_root_lesson_ids($roots), dfh_lesson_tree_context($course_id), true);
}

/**
 * The course plan: a Card for each root lesson, in its sub-brand colour,
 * with the root as its title and its lessons as a Navigation Tree. The
 * caller wraps it in a <nav> when the lessons can be opened.
 */
function dfh_render_course_plan($course_id)
{
    $context = dfh_lesson_tree_context($course_id);
    $roots = dfh_get_course_root_ids($course_id);
    $output = '<ol class="grid grid--2-col grid--sm" role="list">';
    foreach (dfh_get_root_lesson_ids($roots) as $root_id) {
        $state = dfh_lesson_state($root_id, $context);
        $title = dfh_lesson_label_html($root_id);
        if (in_array($state, array('complete', 'in-progress', 'open', 'free'), true)) {
            $title = '<a class="link link--plain" href="' . esc_url(get_permalink($root_id)) . '">' . $title . '</a>';
        } elseif ('locked' === $state) {
            $title .= '<span class="sr-only">, locked</span>';
        }
        $frame = dfh_lesson_started($root_id, $context) ? ' border bg-accent border-accent' : ' border border-muted';
        $output .= '<li class="card card--ruled ' . esc_attr(dfh_lesson_theme_class(dfh_get_lesson_hierarchy_number($root_id)) . $frame) . '">'
            . '<header class="card__header"><h3 class="card__title heading">' . $title . '</h3>' . dfh_lesson_status_html($state) . '</header>'
            . '<div class="card__body"><div class="navigation-tree navigation-tree--compact">'
            . dfh_render_lesson_list(dfh_get_lesson_children($root_id), $context)
            . '</div></div></li>';
    }
    return $output . '</ol>';
}
