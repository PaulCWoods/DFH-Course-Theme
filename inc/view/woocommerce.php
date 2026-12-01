<?php
/**
 * WooCommerce markup: its output in the library's Field, Banner, Table and
 * Choice markup, its styles off, and the cart, checkout and shop trimmed
 * for courses.
 */

/**
 * Courses are sold from their own page, so a product's page (which the cart
 * links to) goes to the course it sells, or the courses home.
 */
function dfh_redirect_product_to_course()
{
    if (!function_exists('is_product') || !is_product()) {
        return;
    }
    $course = dfh_course_for_product(get_queried_object_id());
    wp_safe_redirect($course ? get_permalink($course) : home_url('/'), 301);
    exit;
}
add_action('template_redirect', 'dfh_redirect_product_to_course');

/**
 * Completely disable WooCommerce default stylesheets.
 */
add_filter('woocommerce_enqueue_styles', '__return_empty_array');

/**
 * WooCommerce's generated fields (addresses) take the library's Field classes.
 * Its account forms are overridden in woocommerce/myaccount/.
 */
function dfh_woocommerce_field_classes($args)
{
    // A state is a text input where the country has no list (the UK)
    $controls = array('select' => 'select', 'country' => 'select', 'textarea' => 'textarea', 'checkbox' => 'checkbox-input', 'radio' => 'radio-input');
    $args['class'][] = 'field';
    $args['label_class'][] = 'field__label';
    $args['label_class'][] = 'label';
    $args['input_class'][] = $controls[$args['type']] ?? 'input';
    return $args;
}
add_filter('woocommerce_form_field_args', 'dfh_woocommerce_field_classes');

// Without selectWoo, WooCommerce keeps the native country and state selects
function dfh_remove_select_woo()
{
    wp_dequeue_script('selectWoo');
    wp_dequeue_style('select2');
}
add_action('wp_enqueue_scripts', 'dfh_remove_select_woo', 100);

/**
 * A WooCommerce notice as the library's Banner: the intent's icon, the message
 * in a text atom, and any links WooCommerce styles as buttons ("View cart",
 * "Confirm email address") moved under it in a cluster. Used by the theme's
 * woocommerce/notices templates.
 */
function dfh_notice_banner($messages, $intent, $icon, $extra_class = '')
{
    $actions = array();
    $items = array();
    foreach ($messages as $notice) {
        $html = wc_kses_notice($notice['notice']);
        $html = preg_replace_callback('#<a\s[^>]*class="[^"]*\bbutton\b[^"]*"[^>]*>.*?</a>#s', function ($match) use (&$actions) {
            $actions[] = $match[0];
            return '';
        }, $html);
        $items[] = array('html' => trim($html), 'attr' => wc_get_notice_data_attr($notice));
    }
    ?>
    <div class="banner banner--<?php echo esc_attr($intent); ?> prose-end <?php echo esc_attr($extra_class); ?>">
        <span class="icon-box" aria-hidden="true"><svg class="icon" width="1em" height="1em" aria-hidden="true"
                focusable="false">
                <use href="#<?php echo esc_attr($icon); ?>" />
            </svg></span>
        <div class="banner__body">
            <?php if (count($items) === 1): ?>
                <p class="text" <?php echo $items[0]['attr']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo $items[0]['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($items as $item): ?>
                        <li class="text" <?php echo $item['attr']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo $item['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($actions): ?>
                <div class="cluster mt-sm">
                    <?php echo implode('', $actions); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

// WooCommerce filters the whole notice output, Banner and all: let the
// Banner's sprite icon through
function dfh_notice_allowed_icon($tags)
{
    $tags['svg'] = array('class' => true, 'width' => true, 'height' => true, 'aria-hidden' => true, 'focusable' => true);
    $tags['use'] = array('href' => true);
    return $tags;
}
add_filter('woocommerce_kses_notice_allowed_tags', 'dfh_notice_allowed_icon');

/**
 * WooCommerce's account tables that its own templates print (downloads and an
 * order's details, there and on the order received page) as the library's Table, each in a labelled container
 * that scrolls on a narrow screen. After the shortcodes run (priority 11).
 */
function dfh_woocommerce_tables($content)
{
    if (!function_exists('is_account_page') || !(is_account_page() || is_order_received_page())) {
        return $content;
    }
    $labels = array(
        'woocommerce-table--order-downloads' => __('Downloads', 'woocommerce'),
        'woocommerce-table--order-details' => __('Order details', 'woocommerce'),
    );
    return preg_replace_callback('#<table class="([^"]*\bshop_table\b[^"]*)"(.*?)</table>#s', function ($match) use ($labels) {
        $label = __('Table', 'dfh');
        foreach ($labels as $class => $text) {
            if (str_contains($match[1], $class)) {
                $label = $text;
            }
        }
        return '<div class="table-container" tabindex="0" role="region" aria-label="' . esc_attr($label) . '">'
            . '<table class="table ' . $match[1] . '"' . $match[2] . '</table></div>';
    }, $content);
}
add_filter('the_content', 'dfh_woocommerce_tables', 20);

/**
 * The checkout's order review as the library's Table. It sits in the order
 * Card, which is narrow enough without a scrolling container, and
 * WooCommerce's script replaces it whole as a fragment.
 */
function dfh_review_order_table($html)
{
    return str_replace('<table class="shop_table ', '<table class="table table--plain shop_table ', $html);
}

function dfh_review_order_fragment($fragments)
{
    if (isset($fragments['.woocommerce-checkout-review-order-table'])) {
        $fragments['.woocommerce-checkout-review-order-table'] = dfh_review_order_table($fragments['.woocommerce-checkout-review-order-table']);
    }
    return $fragments;
}
add_filter('woocommerce_update_order_review_fragments', 'dfh_review_order_fragment');

/**
 * WooCommerce's saved cards ("Visa ending in 4242", "Use a new payment
 * method") and its "Save to account" checkbox as the library's Choice, the
 * list without bullets. Each input stays beside its label (see
 * woocommerce/checkout/payment-method.php). Its script finds them by
 * their classes, which stay.
 */
function dfh_payment_choices($html)
{
    $html = preg_replace_callback('#<input([^>]*)/>\s*<label for="([^"]+)"[^>]*>(.*?)</label>#s', function ($match) {
        $input = str_replace(' style="width:auto;"', '', $match[1]);
        $control = str_contains($input, 'type="checkbox"') ? 'checkbox-input' : 'radio-input';
        $input = str_contains($input, 'class="')
            ? str_replace('class="', 'class="' . $control . ' ', $input)
            : $input . ' class="' . $control . '"';
        return '<div class="choice"><input' . $input . ' /><label for="' . $match[2] . '">' . $match[3] . '</label></div>';
    }, $html);
    return str_replace('<ul class="woocommerce-SavedPaymentMethods ', '<ul role="list" class="stack woocommerce-SavedPaymentMethods ', $html);
}
add_filter('wc_payment_gateway_form_saved_payment_methods_html', 'dfh_payment_choices');
add_filter('woocommerce_payment_gateway_save_new_payment_method_option_html', 'dfh_payment_choices');

// A course sells one place at a time, so the cart has no quantities
add_filter('woocommerce_is_sold_individually', '__return_true');

// One place per course, so the order review leaves out the "× 1"
add_filter('woocommerce_checkout_cart_item_quantity', '__return_empty_string');

// Nothing about a course needs a note with the order
add_filter('woocommerce_enable_order_notes_field', '__return_false');

// The shop lists a handful of courses: no count or sort menu above them
remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);

/**
 * Add a "Return to Course" link on the WooCommerce Order Received (Thank You) page.
 */
function dfh_add_return_to_course_link($order_id)
{
    // Convert order ID to order object
    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }

    // Find if the order contains a course product
    $course_url = home_url(); // Fallback to home

    foreach ($order->get_items() as $item) {
        $product_id = $item->get_product_id();
        $course = dfh_course_for_product($product_id);
        if ($course) {
            $course_url = get_permalink($course);
            break;
        }
    }
    ?>
    <p class="text-center my-cushion">
        <a href="<?php echo esc_url($course_url); ?>" class="button button--strong button--accent">
            <span>Go to your course</span>
            <svg class="icon icon--dir" width="1em" height="1em" aria-hidden="true" focusable="false">
                <use href="#arrow-right" />
            </svg>
        </a>
    </p>
    <?php
}
add_action('woocommerce_thankyou', 'dfh_add_return_to_course_link', 20);
