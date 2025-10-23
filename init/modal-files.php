<?php

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

add_action('wp_ajax_request_api_key', 'iron_phn_handle_api_key_request');
add_action('wp_ajax_nopriv_request_api_key', 'iron_phn_handle_api_key_request'); // if called from frontend

function iron_phn_handle_api_key_request() {
    // Get POST data
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $domain = isset($_POST['domain']) ? sanitize_text_field($_POST['domain']) : '';

    // External API URL
    $url = 'https://redflagai.tech/api/request-key';

    // JSON body
    $data = [
        'email'   => $email,
        'domain'  => $domain,
        'consent' => true,
    ];

    // Send POST request
    $response = wp_remote_post($url, [
        'headers' => [
            'Content-Type' => 'application/json',
        ],
        'body'    => wp_json_encode($data),
        'timeout' => 20,
    ]);

    // Handle error
    if (is_wp_error($response)) {
        wp_send_json_error([
            'message' => 'Request failed: ' . $response->get_error_message(),
        ]);
    }

    // Decode body
    $body = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);


if($decoded["success"] == "true"){
  $valu="Value is True";
}else{
  $valu="Value is False";
}

    // Log for debugging
    error_log('API Response: ' . print_r($decoded, true));

    // ✅ Send JSON response back to AJAX
    wp_send_json_success($decoded);
}





// Hook for logged-in and non-logged-in users
add_action('wp_ajax_verify_api_key', 'iron_phn_verify_api_key');
add_action('wp_ajax_nopriv_verify_api_key', 'iron_phn_verify_api_key');

function iron_phn_verify_api_key() {
    // Nonce check

    // Get the API key from POST
    $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';

    if (empty($api_key)) {
        wp_send_json_error(['message' => 'API key is missing.']);
    }

    // External API endpoint for verification
    $verify_url = 'https://redflagai.tech/api/verify-key';

    $response = wp_remote_post($verify_url, [
        'headers' => [
            'Content-Type' => 'application/json',
        ],
        'body'    => wp_json_encode(['api_key' => $api_key]),
        'timeout' => 20,
    ]);

    if (is_wp_error($response)) {
        wp_send_json_error(['message' => 'Request failed: ' . $response->get_error_message()]);
    }

    $body = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);

    // Check if the verification was successful
    if ($decoded['valid'] === true) {

    update_option( "ironphantom_api_key", $api_key);


        wp_send_json_success([
            'message'  => 'API key is valid ✅',
            'response' => "valid"
        ]);
    } else {
        wp_send_json_error([
            'message'  => 'API key verification failed ❌',
            'response' => "invalid"
        ]);
    }
}



// Hook for logged-in users
// Hook for logged-in users
add_action('wp_ajax_iron_phn_save_settings', 'iron_phn_save_settings');

function iron_phn_save_settings() {
    // Verify nonce
       // Get checkbox values ("yes" or "no")
    $auto_update = (isset($_POST['auto_update']) && $_POST['auto_update'] === 'yes') ? 'yes' : 'no';
    $debug_log  = (isset($_POST['debug_log']) && $_POST['debug_log'] === 'yes') ? 'yes' : 'no';

    // Save to WordPress options
    update_option('ironphantom_enabled', $auto_update);
    update_option('ironphantom_debug', $debug_log);

    wp_send_json_success(['message' => 'Settings saved successfully']);
    wp_die();
}
