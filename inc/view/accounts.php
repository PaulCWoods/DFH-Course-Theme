<?php
/**
 * Accounts: the login screen, where students land after logging in, the
 * admin bar, and My account's login page.
 */

/**
 * Style the native WordPress login/lost password screen to match theme branding.
 */
function dfh_custom_login_styles()
{
    ?>
    <style type="text/css">
        .wp-login-logo {
            display: none;
        }

        body.login {
            background-color: #f9f9f9;
            /* Match your background token */
        }

        body.login div#login h1 a {
            background-image: url('<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/logo.svg'); ?>');
            background-size: contain;
            width: 200px;
            height: 60px;
        }

        /* Style form buttons to match your theme buttons */
        body.login .button.button-primary {
            background: var(--color-primary, #0073aa);
            border-color: var(--color-primary, #0073aa);
            box-shadow: none;
        }
    </style>
    <?php
}
add_action('login_enqueue_scripts', 'dfh_custom_login_styles');

/**
 * Redirect course students to the course page upon login instead of the WP Dashboard.
 * Administrators are still allowed into the dashboard.
 *
 * @param string  $redirect_to           The default redirect destination.
 * @param string  $requested_redirect_to The requested redirect destination.
 * @param WP_User $user                  The logged-in user object.
 * @return string                        The modified redirect URL.
 */
function dfh_redirect_student_after_login($redirect_to, $requested_redirect_to, $user)
{
    // Make sure $user is a valid WP_User object
    if (isset($user->roles) && is_array($user->roles)) {
        // If they are a course student (and NOT an administrator), redirect to the course
        if (in_array('course_student', $user->roles, true) && !in_array('administrator', $user->roles, true)) {
            return home_url(); // Adjust if your course archive/slug differs
        }
    }

    return $redirect_to;
}
add_filter('login_redirect', 'dfh_redirect_student_after_login', 10, 3);

/**
 * Hide the WordPress admin bar for course students.
 * Administrators will still see it.
 */
function dfh_hide_admin_bar_for_students($show)
{
    if (current_user_can('course_student') && !current_user_can('administrator')) {
        return false;
    }
    return $show;
}
add_filter('show_admin_bar', 'dfh_hide_admin_bar_for_students');

/**
 * Logged out, My account's front page (WooCommerce's login form) sends the
 * visitor to the course's own login page, and back again after. Its lost and
 * reset password sections stay. WooCommerce handles a posted login before
 * this runs, so only page loads are sent on.
 */
function dfh_account_login_redirect()
{
    if ('GET' === $_SERVER['REQUEST_METHOD'] && !is_user_logged_in() && function_exists('is_account_page') && is_account_page() && !is_wc_endpoint_url()) {
        wp_safe_redirect(add_query_arg('redirect_to', rawurlencode(wc_get_page_permalink('myaccount')), home_url('/login/')));
        exit;
    }
}
add_action('template_redirect', 'dfh_account_login_redirect');
