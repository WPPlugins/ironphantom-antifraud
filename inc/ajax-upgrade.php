<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_ajax_ironphantom_create_checkout', 'ironphantom_create_checkout' );

function ironphantom_create_checkout() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unauthorized.',
            ),
            403
        );
    }

    if ( ! isset( $_POST['nonce'] ) ) {
        wp_send_json_error(
            array(
                'message' => 'Missing nonce.',
            ),
            400
        );
    }

    $nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ) );

    if ( ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' ) ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid nonce.',
            ),
            400
        );
    }

    $checkout_url = defined( 'IRONPHANTOM_UPGRADE_URL' )
        ? IRONPHANTOM_UPGRADE_URL
        : 'https://redflagai.tech/request-key';

    wp_send_json_success(
        array(
            'checkout_url' => esc_url_raw( $checkout_url ),
        )
    );
}
