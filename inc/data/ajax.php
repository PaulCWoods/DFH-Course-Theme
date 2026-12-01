<?php
/**
 * Requests: marking a lesson complete and toggling a bookmark.
 */

/**
 * 7. AJAX Handler to Mark Lesson Complete & Return Next URL
 */
function dfh_ajax_mark_lesson_complete()
{
    check_ajax_referer('dfh_progress_nonce', 'nonce');

    $user_id = get_current_user_id();
    $lesson_id = isset($_POST['lesson_id']) ? intval($_POST['lesson_id']) : 0;

    if (!$user_id || !$lesson_id) {
        wp_send_json_error(array('message' => 'Invalid request.'));
    }
    // Record completion and timestamps using helper (handles per-lesson and per-course timestamps)
    dfh_mark_lesson_completed($lesson_id, $user_id);

    // Determine next lesson in tree sequence
    $adjacent = dfh_get_adjacent_lesson($lesson_id);
    $next_url = '';

    if (!empty($adjacent['next'])) {
        $next_url = get_permalink($adjacent['next']);
    } else {
        // If no next lesson, try to return to the Course page that contains this lesson
        $courses = dfh_get_courses_for_lesson($lesson_id);
        if (!empty($courses)) {
            $next_url = get_permalink((int) $courses[0]);
        } else {
            // Fallback to course archive
            $next_url = get_post_type_archive_link('course');
        }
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

    $user_id = get_current_user_id();
    $lesson_id = isset($_POST['lesson_id']) ? intval($_POST['lesson_id']) : 0;

    if (!$user_id || !$lesson_id) {
        wp_send_json_error(array('message' => 'Invalid request.'));
    }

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
