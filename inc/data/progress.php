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
 * For each course that the lesson belongs to, if all its lessons are completed by the user,
 * set/update a per-user course completion timestamp stored in `dfh_course_completed_at` (assoc array course_id => timestamp).
 */
function dfh_mark_course_completed_if_needed($lesson_id, $user_id = 0)
{
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    if (!$user_id) {
        return;
    }

    $courses = dfh_get_courses_for_lesson($lesson_id);
    if (empty($courses)) {
        return;
    }

    $completed = dfh_get_completed_lessons($user_id);

    foreach ($courses as $course_id) {
        // Gather all lessons for this course from its root lessons
        $roots = get_field('course_root_lessons', $course_id);
        if (empty($roots)) {
            $roots = get_post_meta($course_id, 'course_root_lessons', true);
        }
        if (!is_array($roots)) {
            if (is_numeric($roots)) {
                $roots = array((int) $roots);
            } elseif (is_string($roots)) {
                $parts = preg_split('/\s*,\s*|\s+/u', trim($roots));
                $roots = array_map('intval', $parts);
            } else {
                $roots = array();
            }
        }

        $course_lessons = array();
        foreach ($roots as $r) {
            $course_lessons = array_merge($course_lessons, dfh_get_ordered_lesson_tree((int) $r));
        }
        $course_lessons = array_values(array_unique($course_lessons));

        if (empty($course_lessons)) {
            continue;
        }

        // If every lesson in course_lessons is in $completed, mark course completed
        $all_done = true;
        $completed_int = array_map('intval', $completed);
        foreach ($course_lessons as $lid) {
            if (!in_array((int) $lid, $completed_int, true)) {
                $all_done = false;
                break;
            }
        }

        if ($all_done) {
            $course_timestamps = get_user_meta($user_id, 'dfh_course_completed_at', true);
            if (!is_array($course_timestamps)) {
                $course_timestamps = array();
            }
            if (empty($course_timestamps[$course_id])) {
                $course_timestamps[$course_id] = (int) current_time('timestamp');
                update_user_meta($user_id, 'dfh_course_completed_at', $course_timestamps);
            }
        }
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
