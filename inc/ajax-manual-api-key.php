<?php
/**
 * IronPhantom Manual API Key AJAX Handler.
 *
 * Handles the setup wizard flow for merchants who already have an API key.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Verify a manually provided IronPhantom API key and activate the plugin locally.
 *
 * This AJAX action is triggered by the setup wizard when the user clicks:
 * "I already have an API key" -> "Activate protection".
 *
 * Expected POST fields:
 * - nonce
 * - api_key
 *
 * Remote backend endpoint:
 * - POST https://redflagai.tech/api/verify-key
 */
function ironphantom_verify_manual_api_key_ajax() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error(
            array(
                'message' => 'You do not have permission to perform this action.',
            ),
            403
        );
    }

    check_ajax_referer( 'ironphantom_verify_manual_api_key', 'nonce' );

    $api_key = isset( $_POST['api_key'] )
        ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) )
        : '';

    if ( empty( $api_key ) ) {
        wp_send_json_error(
            array(
                'message' => 'API key is required.',
            ),
            400
        );
    }

    if ( strlen( $api_key ) < 8 ) {
        wp_send_json_error(
            array(
                'message' => 'The API key format looks invalid.',
            ),
            400
        );
    }

    $verify_url = 'https://redflagai.tech/api/verify-key';

    $response = wp_remote_post(
        $verify_url,
        array(
            'timeout' => 20,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ),
            'body' => wp_json_encode(
                array(
                    'api_key' => $api_key,
                )
            ),
        )
    );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error(
            array(
                'message' => 'Unable to contact IronPhantom server. Please try again.',
                'debug'   => $response->get_error_message(),
            ),
            500
        );
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = wp_remote_retrieve_body( $response );
    $data        = json_decode( $body, true );

    if ( $status_code < 200 || $status_code >= 300 ) {
        wp_send_json_error(
            array(
                'message' => isset( $data['error'] )
                    ? sanitize_text_field( $data['error'] )
                    : 'The IronPhantom server rejected the request.',
                'status_code' => $status_code,
            ),
            400
        );
    }

    if ( ! is_array( $data ) ) {
        wp_send_json_error(
            array(
                'message' => 'Invalid response from IronPhantom server.',
            ),
            400
        );
    }

    if ( empty( $data['ok'] ) ) {
        wp_send_json_error(
            array(
                'message' => 'IronPhantom server returned an invalid response.',
            ),
            400
        );
    }

    if ( empty( $data['valid'] ) ) {
        $remote_status = isset( $data['status'] )
            ? sanitize_text_field( $data['status'] )
            : 'invalid';

        wp_send_json_error(
            array(
                'message' => 'The API key is not valid. Status: ' . $remote_status . '.',
                'status'  => $remote_status,
            ),
            400
        );
    }

    $remote_status = isset( $data['status'] )
        ? sanitize_text_field( $data['status'] )
        : '';

    if ( 'active' !== $remote_status ) {
        wp_send_json_error(
            array(
                'message' => 'The API key is not active. Status: ' . $remote_status . '.',
                'status'  => $remote_status,
            ),
            400
        );
    }

    $role = isset( $data['role'] )
        ? sanitize_text_field( $data['role'] )
        : 'merchant';

    $plan = isset( $data['plan'] )
        ? sanitize_text_field( $data['plan'] )
        : 'Merchant';

    $merchant_id = isset( $data['merchant_id'] )
        ? sanitize_text_field( $data['merchant_id'] )
        : '';

    /*
     * Resolve IronPhantom option names.
     * Use plugin constants when available, fallback to raw option names.
     */
    $api_key_option = defined( 'IRONPHANTOM_OPT_APIKEY' )
        ? IRONPHANTOM_OPT_APIKEY
        : 'ironphantom_api_key';

    $enabled_option = defined( 'IRONPHANTOM_OPT_ENABLED' )
        ? IRONPHANTOM_OPT_ENABLED
        : 'ironphantom_enabled';

    $sensor_option = defined( 'IRONPHANTOM_OPT_SENSOR_ENABLED' )
        ? IRONPHANTOM_OPT_SENSOR_ENABLED
        : 'ironphantom_sensor_enabled';

    /*
     * Local mode cache.
     * Current backend roles are admin / merchant / trial.
     * If in future role merchant+ is returned, map it to pro.
     */
    $mode = 'free';

    if ( 'merchant+' === $role || 'pro' === strtolower( $plan ) ) {
        $mode = 'pro';
    }

    /*
     * Save verified API key and activate IronPhantom locally.
     */
    update_option( $api_key_option, $api_key, false );
    update_option( $enabled_option, 'yes', false );
    update_option( 'ironphantom_resume_installation', 'no', false );
    update_option( 'ironphantom_activation_modal', 'no', false );

    if ( ! empty( $merchant_id ) ) {
        update_option( 'ironphantom_merchant_id', $merchant_id, false );
    }

    update_option( 'ironphantom_cached_mode', $mode, false );

    /*
     * Keep behavioral sensor disabled by default unless the merchant enables it later.
     */
    if ( null === get_option( $sensor_option, null ) ) {
        update_option( $sensor_option, '0', false );
    }

    wp_send_json_success(
        array(
            'message'        => 'Your API key has been verified and IronPhantom is now active.',
            'merchant_id'    => $merchant_id,
            'role'           => $role,
            'plan'           => $plan,
            'mode'           => $mode,
            'redirect_url'   => admin_url( 'admin.php?page=ironphantom-dashboard' ),
            'expires_at'     => isset( $data['expires_at'] ) ? sanitize_text_field( $data['expires_at'] ) : null,
            'days_to_expiry' => isset( $data['days_to_expiry'] ) ? intval( $data['days_to_expiry'] ) : null,
        )
    );
}
add_action( 'wp_ajax_ironphantom_verify_manual_api_key', 'ironphantom_verify_manual_api_key_ajax' );
