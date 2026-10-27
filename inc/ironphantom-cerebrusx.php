<?php

if ( ! defined('ABSPATH') ) {
    exit;
}

add_action('wp_ajax_ironphantom_cerebrusx_status',   'ironphantom_cerebrusx_status');
add_action('wp_ajax_ironphantom_cerebrusx_behavior', 'ironphantom_cerebrusx_behavior');


function ironphantom_cx_validate_merchant() {

    if ( ! is_user_logged_in() ) {
        wp_send_json_error([
            'error'   => true,
            'message' => 'Merchant not authenticated'
        ], 403);
    }

    if (
        ! isset($_POST['nonce']) ||
        ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_error([
            'error'   => true,
            'message' => 'Invalid nonce'
        ], 403);
    }

    // The API key identifies the merchant to the Cerebrus-X backend.
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        wp_send_json_error([
            'error'   => true,
            'message' => 'IronPhantom not configured (API key missing)'
        ], 403);
    }

    return $api_key;
}


function ironphantom_cerebrusx_status() {

    $api_key = ironphantom_cx_validate_merchant();

    $endpoint = 'https://redflagai.tech/api/cerebrusx/status';

    $response = wp_remote_post($endpoint, [
        'headers' => [
            'X-API-Key' => $api_key,
            'Accept'    => 'application/json',
        ],
        'timeout'   => 15,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        wp_send_json_error([
            'error'   => true,
            'message' => 'Cerebrus-X backend unreachable'
        ], 502);
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ( $code !== 200 || ! is_array($body) ) {
        wp_send_json_error([
            'error'   => true,
            'message' => 'Cerebrus-X status error'
        ], 502);
    }

    wp_send_json_success($body);
}


function ironphantom_cerebrusx_behavior() {

    $api_key = ironphantom_cx_validate_merchant();

    $endpoint = 'https://redflagai.tech/api/cerebrusx/behavior';

    $response = wp_remote_post($endpoint, [
        'headers' => [
            'X-API-Key' => $api_key,
            'Accept'    => 'application/json',
        ],
        'timeout'   => 20,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        wp_send_json_error([
            'error'   => true,
            'message' => 'Cerebrus-X behavioral backend unreachable'
        ], 502);
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    // A 403 response indicates that behavioral analysis is not available for this plan.
    if ( $code === 403 ) {
        wp_send_json_error([
            'status'  => 'restricted',
            'message' => 'Cerebrus-X Behavioral Engine available for PRO accounts only'
        ], 403);
    }

    if ( $code !== 200 || ! is_array($body) ) {
        wp_send_json_error([
            'error'   => true,
            'message' => 'Cerebrus-X behavioral error'
        ], 502);
    }

    wp_send_json_success($body);
}
