<?php
/**
 * WooCommerce data: the course a product sells, access granted on purchase,
 * and virtual orders completed automatically.
 */

/**
 * Automatically grant course access when a WooCommerce order is processing or completed.
 */
function dfh_grant_course_access_on_purchase($order_id)
{
    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }

    $user_id = $order->get_user_id();
    if (!$user_id) {
        return;
    }

    foreach ($order->get_items() as $item) {
        $product_id = $item->get_product_id();

        if (dfh_course_for_product($product_id)) {
            update_user_meta($user_id, 'dfh_course_enrolled', '1');
        }
    }
}

// Listen to both processing and completed states so the user gets instant access
add_action('woocommerce_order_status_processing', 'dfh_grant_course_access_on_purchase');
add_action('woocommerce_order_status_completed', 'dfh_grant_course_access_on_purchase');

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
