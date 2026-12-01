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
 * Find the student's current active lesson (the first uncompleted lesson in sequence).
 * Returns the lesson Post ID, or the first lesson if none started, or false if all complete.
 */
function dfh_get_student_current_lesson($user_id = 0)
{
    if (!$user_id) {
        $user_id = get_current_user_id();
    }

    // Get all published lessons in hierarchical order
    $all_lessons = dfh_get_ordered_lesson_tree(0);
    if (empty($all_lessons)) {
        return false;
    }

    $completed = dfh_get_completed_lessons($user_id);

    // Find the first lesson in the tree that is NOT in the completed array
    foreach ($all_lessons as $lesson_id) {
        if (!in_array((int) $lesson_id, array_map('intval', $completed), true)) {
            return $lesson_id; // This is their active "in-progress" lesson
        }
    }

    // If all lessons are completed, return 'completed'
    return 'completed';
}

/**
 * Record that a user has started a lesson (timestamped).
 * Stores an associative array in user meta `dfh_started_lessons` => [ lesson_id => timestamp ]
 */
function dfh_mark_lesson_started($lesson_id, $user_id = 0)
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

    $timestamps = get_user_meta($user_id, 'dfh_started_lessons', true);
    if (!is_array($timestamps)) {
        $timestamps = array();
    }

    if (empty($timestamps[$lesson_id])) {
        $timestamps[$lesson_id] = (int) current_time('timestamp');
        update_user_meta($user_id, 'dfh_started_lessons', $timestamps);
    }

    return true;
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
 * Get the started timestamp (integer) for a lesson for a user, or null.
 */
function dfh_get_lesson_started_timestamp($lesson_id, $user_id = 0)
{
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    $timestamps = get_user_meta($user_id, 'dfh_started_lessons', true);
    if (is_array($timestamps) && isset($timestamps[$lesson_id])) {
        return (int) $timestamps[$lesson_id];
    }
    return null;
}

/**
 * Get the completed timestamp (integer) for a lesson for a user, or null.
 */
function dfh_get_lesson_completed_timestamp($lesson_id, $user_id = 0)
{
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    $timestamps = get_user_meta($user_id, 'dfh_completed_lessons_timestamps', true);
    if (is_array($timestamps) && isset($timestamps[$lesson_id])) {
        return (int) $timestamps[$lesson_id];
    }
    return null;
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
