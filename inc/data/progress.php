<?php
/**
 * Progress: completed lessons and when, the student's current lesson,
 * course completion, and bookmarks.
 */

/**
 * 5. Get Completed Lessons Array
 */
function dfh_get_completed_lessons($user_id = 0)
{
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    if (!$user_id) {
        return array();
    }

    $completed = get_user_meta($user_id, 'dfh_completed_lessons', true);
    return is_array($completed) ? $completed : array();
}

/**
 * 6. Check if Specific Lesson is Completed
 */
function dfh_is_lesson_completed($lesson_id, $user_id = 0)
{
    $completed = dfh_get_completed_lessons($user_id);
    return in_array((int) $lesson_id, array_map('intval', $completed), true);
}

/**
 * A student's current lesson in a course: the first in reading order they
 * haven't completed, 'completed' when they've done them all, or false when
 * the course has no lessons. Each course unlocks on its own; without a
 * course (a lesson in none), the whole tree is the order.
 */
function dfh_get_student_current_lesson($course_id = 0, $user_id = 0)
{
    $lessons = array_map('intval', $course_id ? dfh_get_course_lesson_ids($course_id) : dfh_get_ordered_lesson_tree(0));
    if (!$lessons) {
        return false;
    }
    $completed = array_map('intval', dfh_get_completed_lessons($user_id));
    foreach ($lessons as $lesson_id) {
        if (!in_array($lesson_id, $completed, true)) {
            return $lesson_id;
        }
    }
    return 'completed';
}

/**
 * Whether a student can open a lesson in a course: one they've completed or
 * their current one. Administrators and the local switch open every lesson.
 * Reading it at all needs the course (dfh_user_can_read_lesson()).
 */
function dfh_student_can_open_lesson($lesson_id, $course_id = 0, $user_id = 0)
{
    $user_id = $user_id ?: get_current_user_id();
    if (dfh_lessons_open() || user_can($user_id, 'manage_options')) {
        return true;
    }
    return dfh_is_lesson_completed($lesson_id, $user_id)
        || (int) dfh_get_student_current_lesson($course_id, $user_id) === (int) $lesson_id;
}

/**
 * Internal: mark lesson completed for user and record a completion timestamp.
 * Returns true if the lesson was newly marked as complete, false if it already existed.
 */
function dfh_mark_lesson_completed($lesson_id, $user_id = 0)
{
    if (!$lesson_id) {
        return false;
    }
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    if (!$user_id) {
        return false;
    }

    $completed = dfh_get_completed_lessons($user_id);
    $was_new = false;
    if (!in_array((int) $lesson_id, array_map('intval', $completed), true)) {
        $completed[] = (int) $lesson_id;
        update_user_meta($user_id, 'dfh_completed_lessons', $completed);
        $was_new = true;
    }

    // Record per-lesson completion timestamp
    $timestamps = get_user_meta($user_id, 'dfh_completed_lessons_timestamps', true);
    if (!is_array($timestamps)) {
        $timestamps = array();
    }
    $timestamps[$lesson_id] = (int) current_time('timestamp');
    update_user_meta($user_id, 'dfh_completed_lessons_timestamps', $timestamps);

    // After marking lesson complete, check and timestamp any course completions
    dfh_mark_course_completed_if_needed($lesson_id, $user_id);

    return $was_new;
}

/**
 * Whether a student has finished a course: every lesson in it, its root
 * lessons included (dfh_get_course_lesson_ids()). The course page, the home
 * page, the completion date and the certificate all ask this.
 */
function dfh_user_completed_course($course_id, $user_id = 0)
{
    $lessons = array_map('intval', dfh_get_course_lesson_ids($course_id));
    return $lessons && !array_diff($lessons, array_map('intval', dfh_get_completed_lessons($user_id)));
}

/**
 * When a student finished a course (a timestamp in the site's time zone, as
 * date_i18n() takes it), or null if they haven't.
 */
function dfh_course_completed_at($course_id, $user_id = 0)
{
    $user_id = $user_id ?: get_current_user_id();
    $times = $user_id ? get_user_meta($user_id, 'dfh_course_completed_at', true) : array();
    return is_array($times) && !empty($times[$course_id]) ? (int) $times[$course_id] : null;
}

/**
 * Record the date a student finishes each course the lesson belongs to, the
 * first time they finish it.
 */
function dfh_mark_course_completed_if_needed($lesson_id, $user_id = 0)
{
    $user_id = $user_id ?: get_current_user_id();
    if (!$user_id) {
        return;
    }
    foreach (dfh_get_courses_for_lesson($lesson_id) as $course_id) {
        if (dfh_course_completed_at($course_id, $user_id) || !dfh_user_completed_course($course_id, $user_id)) {
            continue;
        }
        $times = get_user_meta($user_id, 'dfh_course_completed_at', true);
        $times = is_array($times) ? $times : array();
        $times[$course_id] = (int) current_time('timestamp');
        update_user_meta($user_id, 'dfh_course_completed_at', $times);
    }
}

/**
 * Get an array of bookmarked lesson IDs for a user
 */
function dfh_get_bookmarked_lessons($user_id = 0)
{
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    if (!$user_id) {
        return array();
    }

    $bookmarks = get_user_meta($user_id, 'dfh_bookmarked_lessons', true);
    return is_array($bookmarks) ? $bookmarks : array();
}

/**
 * Check if a specific lesson is bookmarked
 */
function dfh_is_lesson_bookmarked($lesson_id, $user_id = 0)
{
    $bookmarks = dfh_get_bookmarked_lessons($user_id);
    return in_array((int) $lesson_id, array_map('intval', $bookmarks), true);
}
