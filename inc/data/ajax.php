<?php
/**
 * Requests: marking a lesson complete and toggling a bookmark.
 */

/**
 * The lesson a request is about, if the student can read it: a published
 * lesson in a course they have. Answers with an error and stops otherwise.
 */
function dfh_requested_lesson()
{
    $lesson_id = isset($_POST['lesson_id']) ? absint($_POST['lesson_id']) : 0;
    $lesson = $lesson_id ? get_post($lesson_id) : null;

    if (!get_current_user_id() || !$lesson || 'lesson' !== $lesson->post_type || 'publish' !== $lesson->post_status) {
        wp_send_json_error(array('message' => 'Invalid request.'), 400);
    }
    if (!dfh_user_can_read_lesson($lesson)) {
        wp_send_json_error(array('message' => 'You need the course to do that.'), 403);
    }
    return $lesson->ID;
}

/**
 * Mark a lesson complete and answer with where to go next: the next lesson
 * in its course, else the course page. Only a lesson the student has
 * reached (dfh_student_can_open_lesson()) can be completed.
 */
function dfh_ajax_mark_lesson_complete()
{
    check_ajax_referer('dfh_progress_nonce', 'nonce');
    $lesson_id = dfh_requested_lesson();
    $user_id = get_current_user_id();
    $course_id = dfh_lesson_course_id($lesson_id, $user_id);

    if (!dfh_student_can_open_lesson($lesson_id, $course_id, $user_id)) {
        wp_send_json_error(array('message' => "You haven't reached this lesson yet."), 403);
    }

    dfh_mark_lesson_completed($lesson_id, $user_id);

    $adjacent = dfh_get_adjacent_lesson($lesson_id, $course_id);
    if ($adjacent['next']) {
        $next_url = get_permalink($adjacent['next']);
    } elseif ($course_id) {
        $next_url = get_permalink($course_id);
    } else {
        $next_url = home_url('/');
    }

    wp_send_json_success(array(
        'message' => 'Lesson marked as complete.',
        'next_url' => $next_url,
    ));
}
add_action('wp_ajax_dfh_mark_complete', 'dfh_ajax_mark_lesson_complete');

/**
 * AJAX Handler to Toggle Bookmark State
 */
function dfh_ajax_toggle_bookmark()
{
    check_ajax_referer('dfh_bookmark_nonce', 'nonce');

    $lesson_id = dfh_requested_lesson();
    $user_id = get_current_user_id();

    $bookmarks = dfh_get_bookmarked_lessons($user_id);
    $is_bookmarked = false;

    // Toggle logic: remove if exists, add if missing
    $key = array_search($lesson_id, array_map('intval', $bookmarks), true);
    if (false !== $key) {
        unset($bookmarks[$key]);
        $bookmarks = array_values($bookmarks); // Reindex array
        $is_bookmarked = false;
    } else {
        $bookmarks[] = $lesson_id;
        $is_bookmarked = true;
    }

    update_user_meta($user_id, 'dfh_bookmarked_lessons', $bookmarks);

    wp_send_json_success(array(
        'is_bookmarked' => $is_bookmarked,
        'message' => $is_bookmarked ? 'Lesson bookmarked.' : 'Bookmark removed.'
    ));
}
add_action('wp_ajax_dfh_toggle_bookmark', 'dfh_ajax_toggle_bookmark');
