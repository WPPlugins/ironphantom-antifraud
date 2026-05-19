<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register AJAX action for the upgrade checkout request.
 */
add_action( 'wp_ajax_ironphantom_create_checkout', 'ironphantom_create_checkout' );

/**
 * Handle dashboard AJAX request for the Free to Pro upgrade flow.
 *
 * This endpoint:
 * - checks user capability
 * - validates the security nonce
 * - returns the upgrade landing page URL
 *
 * @return void
 */
function ironphantom_create_checkout() {

    // Check user capability.
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unauthorized.',
            ),
            403
        );
    }

    // Ensure nonce is present.
    if ( ! isset( $_POST['nonce'] ) ) {
        wp_send_json_error(
            array(
                'message' => 'Missing nonce.',
            ),
            400
        );
    }

    // Sanitize nonce value.
    $nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ) );

    // Verify nonce validity.
    if ( ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' ) ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid nonce.',
            ),
            400
        );
    }

    // Resolve upgrade URL.
    $checkout_url = defined( 'IRONPHANTOM_UPGRADE_URL' )
        ? IRONPHANTOM_UPGRADE_URL
        : 'https://redflagai.tech/request-key';

    // Return upgrade landing page.
    wp_send_json_success(
        array(
            'checkout_url' => esc_url_raw( $checkout_url ),
        )
    );
}
