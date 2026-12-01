<?php
/**
 * Access: the student role, who can open the course, and the local switch
 * that opens every lesson.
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
 * 4. Helper Function: Check if User Has Access (With Admin Safety Override)
 */
function dfh_user_has_course_access($user_id = 0)
{
    if (dfh_lessons_open()) {
        return true;
    }

    if (!$user_id) {
        $user_id = get_current_user_id();
    }

    if (!$user_id) {
        return false;
    }

    if (user_can($user_id, 'administrator')) {
        return true;
    }

    $is_enrolled = get_user_meta($user_id, 'dfh_course_enrolled', true);
    return ('1' === $is_enrolled);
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
