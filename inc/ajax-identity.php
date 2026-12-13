<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


add_action( 'wp_ajax_ironphantom_identity_request', 'ironphantom_identity_request' );

function ironphantom_identity_request() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'reason' => 'unauthorized' ), 403 );
        return;
    }

    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_nonce' ), 403 );
        return;
    }

    // Bound identity verification requests per administrator to limit automated abuse.
    $user_id    = get_current_user_id();
    $rate_key   = 'ironphantom_identity_rate_' . $user_id;
    $rate_limit = get_transient( $rate_key );

    if ( false !== $rate_limit && (int) $rate_limit >= 20 ) {
        wp_send_json_error( array( 'reason' => 'rate_limit_exceeded' ), 429 );
        return;
    }

    if ( false === $rate_limit ) {
        set_transient( $rate_key, 1, HOUR_IN_SECONDS );
    } else {
        set_transient( $rate_key, ( (int) $rate_limit ) + 1, HOUR_IN_SECONDS );
    }

    $order_id = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
    if ( empty( $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'missing_order_id' ), 400 );
        return;
    }

    if ( strlen( $order_id ) > 20 ) {
        wp_send_json_error( array( 'reason' => 'order_id_too_long' ), 400 );
        return;
    }

    if ( ! preg_match( '/^[0-9]+$/', $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_order_id_format' ), 400 );
        return;
    }

    $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );
    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'reason' => 'api_key_missing' ), 500 );
        return;
    }

    $response = wp_remote_post(
        'https://redflagai.tech/api/identity/request',
        array(
            'headers'   => array(
                'X-API-Key'    => $api_key,
                'Content-Type' => 'application/json',
            ),
            'body'      => wp_json_encode(
                array(
                    'order_id' => $order_id,
                )
            ),
            'timeout'   => 15,
            'sslverify' => true,
        )
    );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error(
            array(
                'status' => 'error',
                'reason' => 'backend_unreachable',
            ),
            502
        );
        return;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( empty( $body ) || ! is_array( $data ) ) {
        wp_send_json_error(
            array(
                'status' => 'error',
                'reason' => 'invalid_backend_response',
                'code'   => $code,
            ),
            502
        );
        return;
    }

    if ( $code >= 200 && $code < 300 ) {
        wp_send_json( $data, $code );
    } else {
        $error_reason  = isset( $data['reason'] ) ? $data['reason'] : 'backend_error';
        $error_message = isset( $data['details'] ) ? $data['details'] : ( isset( $data['error'] ) ? $data['error'] : '' );

        wp_send_json_error(
            array(
                'status'  => 'error',
                'reason'  => $error_reason,
                'message' => $error_message,
                'code'    => $code,
            ),
            $code
        );
    }
}


add_action( 'wp_ajax_ironphantom_identity_eligibility', 'ironphantom_identity_eligibility' );

function ironphantom_identity_eligibility() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'reason' => 'unauthorized' ), 403 );
        return;
    }

    $nonce = isset( $_POST['nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) )
        : '';

    if (
        empty( $nonce )
        || ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' )
    ) {
        wp_send_json_error( array( 'reason' => 'invalid_nonce' ), 403 );
        return;
    }

    $order_id = isset( $_POST['order_id'] )
        ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) )
        : '';

    if ( empty( $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'missing_order_id' ), 400 );
        return;
    }

    if ( strlen( $order_id ) > 20 ) {
        wp_send_json_error( array( 'reason' => 'order_id_too_long' ), 400 );
        return;
    }

    if ( ! preg_match( '/^[0-9]+$/', $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_order_id_format' ), 400 );
        return;
    }

    $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );

    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'reason' => 'api_key_missing' ), 500 );
        return;
    }

    $response = wp_remote_post(
        'https://redflagai.tech/api/identity/eligibility',
        array(
            'headers'   => array(
                'X-API-Key'    => $api_key,
                'Content-Type' => 'application/json',
            ),
            'body'      => wp_json_encode(
                array(
                    'order_id' => $order_id,
                )
            ),
            'timeout'   => 15,
            'sslverify' => true,
        )
    );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error(
            array(
                'status' => 'error',
                'reason' => 'backend_unreachable',
            ),
            502
        );
        return;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( empty( $body ) || ! is_array( $data ) ) {
        wp_send_json_error(
            array(
                'status' => 'error',
                'reason' => 'invalid_backend_response',
                'code'   => $code,
            ),
            502
        );
        return;
    }

    if ( $code >= 200 && $code < 300 ) {
        wp_send_json( $data, $code );
        return;
    }

    $error_reason = isset( $data['reason'] )
        ? $data['reason']
        : 'backend_error';

    wp_send_json_error(
        array(
            'status' => 'error',
            'reason' => $error_reason,
            'code'   => $code,
        ),
        $code
    );
}


add_action( 'wp_ajax_ironphantom_identity_status', 'ironphantom_identity_status' );

function ironphantom_identity_status() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'reason' => 'unauthorized' ), 403 );
        return;
    }

    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_nonce' ), 403 );
        return;
    }

    // Allow higher polling frequency for read-only verification status checks.
    $user_id    = get_current_user_id();
    $rate_key   = 'ironphantom_identity_status_rate_' . $user_id;
    $rate_limit = get_transient( $rate_key );

    if ( false !== $rate_limit && (int) $rate_limit >= 60 ) {
        wp_send_json_error( array( 'reason' => 'rate_limit_exceeded' ), 429 );
        return;
    }

    if ( false === $rate_limit ) {
        set_transient( $rate_key, 1, HOUR_IN_SECONDS );
    } else {
        set_transient( $rate_key, ( (int) $rate_limit ) + 1, HOUR_IN_SECONDS );
    }

    $order_id = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
    if ( empty( $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'missing_order_id' ), 400 );
        return;
    }

    if ( strlen( $order_id ) > 20 ) {
        wp_send_json_error( array( 'reason' => 'order_id_too_long' ), 400 );
        return;
    }

    if ( ! preg_match( '/^[0-9]+$/', $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_order_id_format' ), 400 );
        return;
    }

    $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );
    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'reason' => 'api_key_missing' ), 500 );
        return;
    }

    // Verification state is resolved by the backend as the authoritative source.
    $response = wp_remote_post(
        'https://redflagai.tech/api/identity/status',
        array(
            'headers'   => array(
                'X-API-Key'    => $api_key,
                'Content-Type' => 'application/json',
            ),
            'body'      => wp_json_encode(
                array(
                    'order_id' => $order_id,
                )
            ),
            'timeout'   => 10,
            'sslverify' => true,
        )
    );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'reason' => 'backend_unreachable' ), 502 );
        return;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( empty( $body ) || ! is_array( $data ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_backend_response' ), 502 );
        return;
    }

    if ( 200 !== $code || empty( $data['identity_status'] ) ) {
        wp_send_json_error( array( 'reason' => 'status_not_available' ), 404 );
        return;
    }

    wp_send_json_success(
        array(
            'identity_status' => $data['identity_status'],
        )
    );
}


/* =========================================================
 * IDENTITY VERIFICATION POLICY
 * ========================================================= */

add_action(
    'wp_ajax_ironphantom_identity_policy_get',
    'ironphantom_identity_policy_get'
);

function ironphantom_identity_policy_get() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error(
            array( 'reason' => 'unauthorized' ),
            403
        );
        return;
    }

    $nonce = isset( $_POST['nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) )
        : '';

    if (
        empty( $nonce ) ||
        ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' )
    ) {
        wp_send_json_error(
            array( 'reason' => 'invalid_nonce' ),
            403
        );
        return;
    }

    $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );

    if ( empty( $api_key ) ) {
        wp_send_json_error(
            array( 'reason' => 'api_key_missing' ),
            500
        );
        return;
    }

    $response = wp_remote_get(
        'https://redflagai.tech/api/identity/policy',
        array(
            'headers' => array(
                'X-API-Key' => $api_key,
            ),
            'timeout'   => 10,
            'sslverify' => true,
        )
    );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error(
            array( 'reason' => 'backend_unreachable' ),
            502
        );
        return;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if (
        200 !== $code ||
        ! is_array( $data ) ||
        empty( $data['policy'] )
    ) {
        wp_send_json_error(
            array(
                'reason' => 'invalid_backend_response',
                'code'   => $code,
            ),
            502
        );
        return;
    }

    wp_send_json_success(
        array(
            'enabled'    => ! empty( $data['policy']['enabled'] ),
            'min_amount' => isset( $data['policy']['min_amount'] )
                ? (float) $data['policy']['min_amount']
                : 0,
            'max_amount' => isset( $data['policy']['max_amount'] )
                ? (float) $data['policy']['max_amount']
                : 0,
            'updated_at' => isset( $data['policy']['updated_at'] )
                ? sanitize_text_field( $data['policy']['updated_at'] )
                : null,
        )
    );
}


add_action(
    'wp_ajax_ironphantom_identity_policy_save',
    'ironphantom_identity_policy_save'
);

function ironphantom_identity_policy_save() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error(
            array( 'reason' => 'unauthorized' ),
            403
        );
        return;
    }

    $nonce = isset( $_POST['nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) )
        : '';

    if (
        empty( $nonce ) ||
        ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' )
    ) {
        wp_send_json_error(
            array( 'reason' => 'invalid_nonce' ),
            403
        );
        return;
    }

    $enabled = isset( $_POST['enabled'] )
        && sanitize_text_field( wp_unslash( $_POST['enabled'] ) ) === '1';

    $min_amount = isset( $_POST['min_amount'] ) && is_scalar( $_POST['min_amount'] )
        ? (float) sanitize_text_field( wp_unslash( $_POST['min_amount'] ) )
        : 0;

    $max_amount = isset( $_POST['max_amount'] ) && is_scalar( $_POST['max_amount'] )
        ? (float) sanitize_text_field( wp_unslash( $_POST['max_amount'] ) )
        : 0;

    if ( $min_amount < 0 || $max_amount < 0 ) {
        wp_send_json_error(
            array( 'reason' => 'invalid_amount' ),
            400
        );
        return;
    }

    if ( $max_amount <= $min_amount ) {
        wp_send_json_error(
            array( 'reason' => 'invalid_range' ),
            400
        );
        return;
    }

    $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );

    if ( empty( $api_key ) ) {
        wp_send_json_error(
            array( 'reason' => 'api_key_missing' ),
            500
        );
        return;
    }

    $response = wp_remote_post(
        'https://redflagai.tech/api/identity/policy',
        array(
            'headers' => array(
                'X-API-Key'    => $api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode(
                array(
                    'enabled'    => $enabled,
                    'min_amount' => $min_amount,
                    'max_amount' => $max_amount,
                )
            ),
            'timeout'   => 10,
            'sslverify' => true,
        )
    );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error(
            array( 'reason' => 'backend_unreachable' ),
            502
        );
        return;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if (
        $code < 200 ||
        $code >= 300 ||
        ! is_array( $data ) ||
        empty( $data['policy'] )
    ) {
        wp_send_json_error(
            array(
                'reason' => isset( $data['reason'] )
                    ? sanitize_text_field( $data['reason'] )
                    : 'invalid_backend_response',
                'code' => $code,
            ),
            $code >= 400 ? $code : 502
        );
        return;
    }

    wp_send_json_success(
        array(
            'enabled'    => ! empty( $data['policy']['enabled'] ),
            'min_amount' => isset( $data['policy']['min_amount'] )
                ? (float) $data['policy']['min_amount']
                : $min_amount,
            'max_amount' => isset( $data['policy']['max_amount'] )
                ? (float) $data['policy']['max_amount']
                : $max_amount,
        )
    );
}
