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

        if ('course' !== get_post_type($course_id) || !dfh_user_completed_course($course_id, $user_id)) {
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
            'completion_date' => date_i18n(get_option('date_format'), dfh_certificate_date($course_id, $user_id)),
        ));
        exit;
    }
}
add_action('init', 'dfh_handle_certificate_download');

/**
 * The date on a certificate: when the student finished the course, else the
 * day they completed its last lesson (for courses finished before the date
 * was recorded), else today. In the site's time zone, as date_i18n() takes it.
 */
function dfh_certificate_date($course_id, $user_id)
{
    $finished = dfh_course_completed_at($course_id, $user_id);
    if ($finished) {
        return $finished;
    }
    $times = get_user_meta($user_id, 'dfh_completed_lessons_timestamps', true);
    $times = is_array($times) ? array_intersect_key($times, array_flip(dfh_get_course_lesson_ids($course_id))) : array();
    return $times ? (int) max($times) : (int) current_time('timestamp');
}
