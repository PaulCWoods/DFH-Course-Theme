<?php
/**
 * Access: the student role, enrolment in each course, who can open a
 * course, and the local switch that opens every lesson.
 */

/**
 * 1. Register Custom Student Role
 */
function dfh_add_student_role()
{
    add_role(
        'course_student',
        __('Course Student', 'dfh'),
        array(
            'read' => true,
            'edit_posts' => false,
            'upload_files' => false,
        )
    );
}
add_action('after_switch_theme', 'dfh_add_student_role');

/**
 * Every lesson open to anyone, for working on the templates: only on a local
 * install, and only when its wp-config.php defines DFH_OPEN_LESSONS as true.
 */
function dfh_lessons_open()
{
    return 'local' === wp_get_environment_type() && defined('DFH_OPEN_LESSONS') && DFH_OPEN_LESSONS;
}

/**
 * A user's enrolments: course ID => when they were enrolled (a Unix time).
 * Each course is sold on its own, so each is recorded on its own.
 */
function dfh_get_enrolments($user_id = 0)
{
    $user_id = $user_id ?: get_current_user_id();
    if (!$user_id) {
        return array();
    }
    $enrolments = get_user_meta($user_id, 'dfh_enrolments', true);
    return is_array($enrolments) ? array_map('intval', $enrolments) : array();
}

/* Enrol a user in a course, keeping the first enrolment's date */
function dfh_enrol($user_id, $course_id, $time = null)
{
    $enrolments = dfh_get_enrolments($user_id);
    if (!$user_id || !$course_id || isset($enrolments[(int) $course_id])) {
        return;
    }
    $enrolments[(int) $course_id] = $time ? (int) $time : time();
    update_user_meta($user_id, 'dfh_enrolments', $enrolments);
}

function dfh_unenrol($user_id, $course_id)
{
    $enrolments = dfh_get_enrolments($user_id);
    if (!isset($enrolments[(int) $course_id])) {
        return;
    }
    unset($enrolments[(int) $course_id]);
    if ($enrolments) {
        update_user_meta($user_id, 'dfh_enrolments', $enrolments);
    } else {
        delete_user_meta($user_id, 'dfh_enrolments');
    }
}

/**
 * Whether a user has a course: enrolled in it, or an administrator, or the
 * local switch is on. Without a course, whether they have any course (for a
 * lesson that belongs to none).
 */
function dfh_user_has_course_access($user_id = 0, $course_id = 0)
{
    if (dfh_lessons_open()) {
        return true;
    }
    $user_id = $user_id ?: get_current_user_id();
    if (!$user_id) {
        return false;
    }
    if (user_can($user_id, 'manage_options')) {
        return true;
    }
    $enrolments = dfh_get_enrolments($user_id);
    return $course_id ? isset($enrolments[(int) $course_id]) : !empty($enrolments);
}

/**
 * Automatically assign the 'course_student' role to newly registered users.
 *
 * @param int $user_id ID of the newly registered user.
 */
function dfh_set_default_user_role($user_id)
{
    $user = new WP_User($user_id);

    // Ensure we don't accidentally override administrator registrations
    if (in_array('administrator', $user->roles, true)) {
        return;
    }

    // Set role to course_student
    $user->set_role('course_student');
}
add_action('user_register', 'dfh_set_default_user_role');
