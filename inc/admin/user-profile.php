<?php
/**
 * User profile: the courses a student is enrolled in and the name on their
 * certificate, on the admin's user screens.
 */

/**
 * 2. Add User Profile Fields to Admin Screen
 */
function dfh_show_extra_user_profile_fields($user)
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $enrolments = dfh_get_enrolments($user->ID);
    $courses = get_posts(array('post_type' => 'course', 'post_status' => array('publish', 'draft', 'private'), 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC'));
    $student_name = get_user_meta($user->ID, 'dfh_student_name', true);
    ?>
    <h3>Course Access Control</h3>
    <table class="form-table">
        <tr>
            <th><label for="dfh_student_name">Student Display Name</label></th>
            <td>
                <input type="text" name="dfh_student_name" id="dfh_student_name"
                    value="<?php echo esc_attr($student_name); ?>" class="regular-text" />
                <p class="description">Custom name to display on certificates. If empty, will use Display Name or username.
                </p>
            </td>
        </tr>
        <tr>
            <th scope="row">Enrolled in</th>
            <td>
                <fieldset>
                    <legend class="screen-reader-text">Enrolled in</legend>
                    <input type="hidden" name="dfh_enrolments_shown" value="1">
                    <?php foreach ($courses as $course): ?>
                        <label for="dfh_enrolment_<?php echo esc_attr($course->ID); ?>">
                            <input type="checkbox" name="dfh_enrolments[]" id="dfh_enrolment_<?php echo esc_attr($course->ID); ?>"
                                value="<?php echo esc_attr($course->ID); ?>" <?php checked(isset($enrolments[$course->ID])); ?>>
                            <?php echo esc_html(get_the_title($course)); ?>
                            <?php if (isset($enrolments[$course->ID])): ?>
                                (since <?php echo esc_html(wp_date(get_option('date_format'), $enrolments[$course->ID])); ?>)
                            <?php endif; ?>
                        </label><br>
                    <?php endforeach; ?>
                    <p class="description">Paid orders enrol students, and refunds and cancellations take the course away. Tick a course to give it without an order.</p>
                </fieldset>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'dfh_show_extra_user_profile_fields');
add_action('edit_user_profile', 'dfh_show_extra_user_profile_fields');

/**
 * 3. Save User Profile Fields Data
 */
function dfh_save_extra_user_profile_fields($user_id)
{
    if (!current_user_can('edit_user', $user_id)) {
        return;
    }

    // Save student name
    if (isset($_POST['dfh_student_name'])) {
        $student_name = sanitize_text_field(wp_unslash($_POST['dfh_student_name']));
        if (!empty($student_name)) {
            update_user_meta($user_id, 'dfh_student_name', wp_slash($student_name));
        } else {
            delete_user_meta($user_id, 'dfh_student_name');
        }
    }

    // Enrolments: administrators only, or students could enrol themselves
    // from their own profile
    if (!current_user_can('manage_options') || !isset($_POST['dfh_enrolments_shown'])) {
        return;
    }
    $ticked = isset($_POST['dfh_enrolments']) ? array_map('absint', (array) wp_unslash($_POST['dfh_enrolments'])) : array();
    foreach (get_posts(array('post_type' => 'course', 'post_status' => array('publish', 'draft', 'private'), 'numberposts' => -1, 'fields' => 'ids')) as $course_id) {
        if (in_array($course_id, $ticked, true)) {
            dfh_enrol($user_id, $course_id);
        } else {
            dfh_unenrol($user_id, $course_id);
        }
    }
}
add_action('personal_options_update', 'dfh_save_extra_user_profile_fields');
add_action('edit_user_profile_update', 'dfh_save_extra_user_profile_fields');
