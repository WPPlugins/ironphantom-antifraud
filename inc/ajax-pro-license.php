<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function ironphantom_activate_pro_license_ajax() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error(
            array(
                'message' => 'You do not have permission to perform this action.',
            ),
            403
        );
    }

    check_ajax_referer( 'ironphantom_activate_pro_license', 'nonce' );

    $license_key = isset( $_POST['license_key'] )
        ? sanitize_text_field( wp_unslash( $_POST['license_key'] ) )
        : '';

    if ( empty( $license_key ) ) {
        wp_send_json_error(
            array(
                'message' => 'Pro license key is required.',
            ),
            400
        );
    }

    if ( strlen( $license_key ) < 16 ) {
        wp_send_json_error(
            array(
                'message' => 'The Pro license key format looks invalid.',
            ),
            400
        );
    }

    $api_key_option = defined( 'IRONPHANTOM_OPT_APIKEY' )
        ? IRONPHANTOM_OPT_APIKEY
        : 'ironphantom_api_key';

    $api_key = trim( (string) get_option( $api_key_option, '' ) );

    if ( empty( $api_key ) ) {
        wp_send_json_error(
            array(
                'message' => 'IronPhantom API key is not configured.',
            ),
            400
        );
    }

    $response = wp_remote_post(
        'https://redflagai.tech/api/pro-license/activate',
        array(
            'timeout' => 20,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
                'X-API-Key'    => $api_key,
            ),
            'body' => wp_json_encode(
                array(
                    'license_key' => $license_key,
                )
            ),
        )
    );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to contact IronPhantom server. Please try again.',
            ),
            500
        );
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = wp_remote_retrieve_body( $response );
    $data        = json_decode( $body, true );

    if ( ! is_array( $data ) ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid response from IronPhantom server.',
            ),
            500
        );
    }

    if ( $status_code < 200 || $status_code >= 300 || empty( $data['ok'] ) ) {
        $remote_error = isset( $data['error'] )
            ? sanitize_text_field( $data['error'] )
            : 'license_activation_failed';

        $messages = array(
            'license_not_found'     => 'The Pro license key is not valid.',
            'license_already_used'  => 'This Pro license key has already been activated.',
            'invalid_license_key'   => 'The Pro license key format is invalid.',
        );

        $message = isset( $messages[ $remote_error ] )
            ? $messages[ $remote_error ]
            : 'Unable to activate IronPhantom Pro.';

        wp_send_json_error(
            array(
                'message' => $message,
                'error'   => $remote_error,
            ),
            $status_code >= 400 ? $status_code : 400
        );
    }

    $mode = isset( $data['mode'] )
        ? strtolower( sanitize_text_field( $data['mode'] ) )
        : '';

    if ( 'pro' !== $mode ) {
        wp_send_json_error(
            array(
                'message' => 'The license was accepted but Pro mode was not enabled.',
            ),
            400
        );
    }

    update_option( 'ironphantom_cached_mode', 'pro', false );

    // Synchronize the dashboard mode cache after successful Pro activation.
    $mode_transient_key = 'ironphantom_remote_mode_status_' . md5( $api_key );
    set_transient( $mode_transient_key, 'pro', 60 );

    // Invalidate stale status data that could restore the previous Free state.
    delete_transient( 'ironphantom_remote_status' );

    wp_send_json_success(
        array(
            'message'     => 'IronPhantom Pro activated successfully.',
            'mode'        => 'pro',
            'plan'        => isset( $data['plan'] ) ? sanitize_text_field( $data['plan'] ) : 'Pro',
            'merchant_id' => isset( $data['merchant_id'] ) ? sanitize_text_field( $data['merchant_id'] ) : '',
            'expires_at'  => isset( $data['expires_at'] ) ? sanitize_text_field( $data['expires_at'] ) : null,
        )
    );
}

add_action(
    'wp_ajax_ironphantom_activate_pro_license',
    'ironphantom_activate_pro_license_ajax'
);
