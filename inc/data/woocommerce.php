<?php
/**
 * WooCommerce data: the course a product sells, enrolment on payment and
 * its removal on a refund or cancellation, and virtual orders completed
 * automatically.
 */

/**
 * The courses an order sells, by the products in it.
 */
function dfh_courses_in_order($order)
{
    $courses = array();
    foreach ($order->get_items() as $item) {
        $course = dfh_course_for_product($item->get_product_id());
        if ($course) {
            $courses[$course->ID] = $item->get_product_id();
        }
    }
    return $courses;
}

/**
 * Enrol the customer in each course an order sells, once it's paid
 * (processing or completed). On hold (a payment still clearing) gives no
 * access: the course page says the payment is going through.
 */
function dfh_grant_course_access_on_purchase($order_id)
{
    $order = wc_get_order($order_id);
    if (!$order || !$order->get_user_id()) {
        return;
    }
    foreach (array_keys(dfh_courses_in_order($order)) as $course_id) {
        dfh_enrol($order->get_user_id(), $course_id);
    }
}
add_action('woocommerce_order_status_processing', 'dfh_grant_course_access_on_purchase');
add_action('woocommerce_order_status_completed', 'dfh_grant_course_access_on_purchase');

/**
 * Take a course away when its order is refunded in full or cancelled,
 * unless another paid order still sells it to the same customer. Progress
 * is kept, so buying again carries on where they left off.
 */
function dfh_revoke_course_access($order_id)
{
    $order = wc_get_order($order_id);
    if (!$order || !$order->get_user_id()) {
        return;
    }
    foreach (dfh_courses_in_order($order) as $course_id => $product_id) {
        if (!dfh_paid_order_for($order->get_user_id(), $product_id, array('processing', 'completed'), $order->get_id())) {
            dfh_unenrol($order->get_user_id(), $course_id);
        }
    }
}
add_action('woocommerce_order_status_refunded', 'dfh_revoke_course_access');
add_action('woocommerce_order_status_cancelled', 'dfh_revoke_course_access');

/**
 * A customer's most recent order for a product in the given statuses
 * (paid ones by default), leaving one order out; or null.
 */
function dfh_paid_order_for($user_id, $product_id, $statuses = array('processing', 'completed'), $except_order_id = 0)
{
    if (!$user_id || !function_exists('wc_get_orders')) {
        return null;
    }
    $orders = wc_get_orders(array(
        'customer_id' => $user_id,
        'status' => $statuses,
        'limit' => -1,
        'exclude' => $except_order_id ? array($except_order_id) : array(),
    ));
    foreach ($orders as $order) {
        foreach ($order->get_items() as $item) {
            if ((int) $item->get_product_id() === (int) $product_id) {
                return $order;
            }
        }
    }
    return null;
}

/**
 * The course a WooCommerce product sells (the course's WooCommerce Product ID),
 * or null.
 */
function dfh_course_for_product($product_id)
{
    $courses = get_posts(array(
        'post_type' => 'course',
        'meta_key' => '_dfh_product_id',
        'meta_value' => $product_id,
        'numberposts' => 1,
    ));
    return $courses ? $courses[0] : null;
}

/**
 * Automatically complete orders for virtual products.
 */
function dfh_auto_complete_virtual_orders($order_id)
{
    if (!$order_id) {
        return;
    }

    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }

    // Only affect orders that are currently processing
    if ('processing' !== $order->get_status()) {
        return;
    }

    $has_downloadable_or_virtual = false;

    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        if ($product && ($product->is_virtual() || $product->is_downloadable())) {
            $has_downloadable_or_virtual = true;
            break;
        }
    }

    if ($has_downloadable_or_virtual) {
        $order->update_status('completed');
    }
}
add_action('woocommerce_thankyou', 'dfh_auto_complete_virtual_orders');
add_action('woocommerce_payment_complete', 'dfh_auto_complete_virtual_orders');
