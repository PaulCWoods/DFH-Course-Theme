<?php
/**
 * Certificate: the route that checks a student finished a course and prints
 * their certificate (content-certificate.php).
 */

/**
 * Handle certificate generation and download request.
 */
function dfh_handle_certificate_download()
{
    if (isset($_GET['action']) && 'download_certificate' === $_GET['action']) {
        $course_id = isset($_GET['course_id']) ? absint($_GET['course_id']) : 0;
        $user_id = get_current_user_id();

        // Security validation
        $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';
        if (!$user_id || !wp_verify_nonce($nonce, 'dfh_cert_' . $course_id)) {
            wp_die('Access denied or security check failed.', 'Error', array('response' => 403));
        }

        // Verify user actually completed the course
        $root_lessons = function_exists('get_field') ? get_field('course_root_lessons', $course_id) : get_post_meta($course_id, 'course_root_lessons', true);
        if (!is_array($root_lessons)) {
            $root_lessons = empty($root_lessons) ? array() : array($root_lessons);
        }
        $all_lessons = array();
        foreach ($root_lessons as $root_lesson) {
            $current_root_id = is_object($root_lesson) ? (int) $root_lesson->ID : (int) $root_lesson;
            if ($current_root_id) {
                $all_lessons[] = $current_root_id;
                $all_lessons = array_merge($all_lessons, dfh_get_ordered_lesson_tree($current_root_id));
            }
        }
        $all_lessons = array_values(array_unique(array_map('intval', $all_lessons)));
        $completed_lessons = dfh_get_completed_lessons($user_id);
        $completed_count = count(array_intersect(array_map('intval', $completed_lessons), $all_lessons));

        if ($completed_count < count($all_lessons) || count($all_lessons) === 0) {
            wp_die('You must complete all lessons before downloading your certificate.', 'Incomplete', array('response' => 403));
        }

        $user = get_userdata($user_id);
        // Use custom student name, fallback to display_name, then user_login
        $student_name = get_user_meta($user_id, 'dfh_student_name', true);
        if (empty($student_name)) {
            $student_name = $user->display_name ? $user->display_name : $user->user_login;
        }
        get_template_part('content', 'certificate', array(
            'student_name' => $student_name,
            'course_title' => get_the_title($course_id),
            'completion_date' => date_i18n(get_option('date_format')),
        ));
        exit;
    }
}
add_action('init', 'dfh_handle_certificate_download');
