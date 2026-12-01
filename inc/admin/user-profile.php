<?php
/**
 * User profile: course access and the certificate name, on the admin's
 * user screens.
 */

/**
 * 2. Add User Profile Fields to Admin Screen
 */
function dfh_show_extra_user_profile_fields($user)
{
    if (!current_user_can('administrator')) {
        return;
    }

    $is_enrolled = get_user_meta($user->ID, 'dfh_course_enrolled', true);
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
            <th><label for="dfh_course_enrolled">Course Enrollment</label></th>
            <td>
                <label>
                    <input type="checkbox" name="dfh_course_enrolled" id="dfh_course_enrolled" value="1" <?php checked($is_enrolled, '1'); ?>>
                    Grant access to Design for Humans course and lessons
                </label>
                <p class="description">Check this box to grant manual student access.</p>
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

    // Save enrollment status
    if (isset($_POST['dfh_course_enrolled']) && '1' === $_POST['dfh_course_enrolled']) {
        update_user_meta($user_id, 'dfh_course_enrolled', '1');
    } else {
        delete_user_meta($user_id, 'dfh_course_enrolled');
    }
}
add_action('personal_options_update', 'dfh_save_extra_user_profile_fields');
add_action('edit_user_profile_update', 'dfh_save_extra_user_profile_fields');
