<?php
/**
 * Data upgrades, run once each on the first request after a deploy, after
 * every plugin has loaded (WooCommerce's orders need its types registered).
 * Each is safe to run twice, and is marked done only once it has finished.
 * Delete an upgrade once it has run on the live site.
 */

/**
 * 2: one enrolment per course. The old flag (dfh_course_enrolled) opened
 * every course; each flagged student is enrolled in every published course
 * there is today (one, when this was written), dated by their paid order for
 * it, else by when they registered. The flag goes once they're enrolled.
 */
function dfh_upgrade_enrolments()
{
    if ((int) get_option('dfh_data_version') >= 2) {
        return;
    }

    $courses = get_posts(array('post_type' => 'course', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids'));
    $user_ids = get_users(array('meta_key' => 'dfh_course_enrolled', 'meta_value' => '1', 'fields' => 'ID'));

    foreach ($user_ids as $user_id) {
        $user_id = (int) $user_id;
        foreach ($courses as $course_id) {
            $time = strtotime(get_userdata($user_id)->user_registered . ' UTC');
            $product_id = (int) get_post_meta($course_id, '_dfh_product_id', true);
            try {
                $order = $product_id && function_exists('dfh_paid_order_for') ? dfh_paid_order_for($user_id, $product_id) : null;
                if ($order && $order->get_date_created()) {
                    $time = $order->get_date_created()->getTimestamp();
                }
            } catch (Exception $e) {
                // The registration date will do
            }
            dfh_enrol($user_id, $course_id, $time);
        }
        if (count(dfh_get_enrolments($user_id)) >= count($courses)) {
            delete_user_meta($user_id, 'dfh_course_enrolled');
        }
    }

    update_option('dfh_data_version', 2, true);
}
add_action('wp_loaded', 'dfh_upgrade_enrolments');
