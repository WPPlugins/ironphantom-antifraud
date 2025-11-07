<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * -----------------------------
 * AJAX: Request API Key
 * -----------------------------
 */
add_action('wp_ajax_request_api_key', 'iron_phn_handle_api_key_request');
add_action('wp_ajax_nopriv_request_api_key', 'iron_phn_handle_api_key_request');

function iron_phn_handle_api_key_request() {
    check_ajax_referer('iron_phantom_nonce_action', 'nonce');

    // ✅ Always unslash before sanitizing (fixes WPCS warnings)
    $email  = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $domain = isset($_POST['domain']) ? sanitize_text_field(wp_unslash($_POST['domain'])) : '';
    
    // Step 2: Extract only the hostname (removes https://, http://, etc.)
//    $parsed_domain = parse_url($domain, PHP_URL_HOST);

    // Step 3: Fallback if parse_url() fails (e.g., if user entered "example.com")

    // Step 4: Remove "www." if present
    $clean_domain = preg_replace('/^www\./', '', $domain);

    $url = 'https://redflagai.tech/api/request-key';

    $data = [
        'email'   => $email,
        'domain'  => $clean_domain,
        'consent' => true,
    ];

    $response = wp_remote_post($url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => wp_json_encode($data),
        'timeout' => 20,
    ]);

    if (is_wp_error($response)) {
        wp_send_json_error(['message' => 'Request failed: ' . $response->get_error_message()]);
    }

    $body = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);

    // ✅ Remove debug logs in production (use only if debugging)
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('API Response (request_api_key): ' . print_r($decoded, true)); // phpcs:ignore
    }

    wp_send_json_success($decoded);
}

/**
 * -----------------------------
 * AJAX: Verify API Key
 * -----------------------------
 */
add_action('wp_ajax_verify_api_key', 'iron_phn_verify_api_key');
add_action('wp_ajax_nopriv_verify_api_key', 'iron_phn_verify_api_key');

function iron_phn_verify_api_key() {

    check_ajax_referer('iron_phantom_nonce_action', 'nonce');

    // ✅ Unslash first, then sanitize
    $api_key = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : '';

    if (empty($api_key)) {
        wp_send_json_error(['message' => 'API key is missing.']);
    }

    $verify_url = 'https://redflagai.tech/api/verify-key';

    $response = wp_remote_post($verify_url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => wp_json_encode(['api_key' => $api_key]),
        'timeout' => 20,
    ]);

    if (is_wp_error($response)) {
        wp_send_json_error(['message' => 'Request failed: ' . $response->get_error_message()]);
    }

    $body = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);

    // ✅ Only log during debugging
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('API Response (verify_api_key): ' . print_r($decoded, true)); // phpcs:ignore
    }

    if (!empty($decoded['valid']) && $decoded["valid"]==1) {
        update_option('ironphantom_api_key', $api_key);

        wp_send_json_success([
            'message'  => 'API key is valid ✅',
            'response' => 'valid',
        ]);
    } else {
        wp_send_json_error([
            'message'  => 'API key verification failed ❌',
            'response' => 'invalid',
        ]);
    }
}

/**
 * -----------------------------
 * AJAX: Save Plugin Settings (Wizard)
 * -----------------------------
 */
add_action('wp_ajax_iron_phn_save_settings', 'iron_phn_save_settings');
add_action('wp_ajax_ironphantom_on_activation_save_settings', 'iron_phn_save_settings'); // ← alias per il JS

function iron_phn_save_settings() {
    check_ajax_referer('iron_phantom_nonce_action', 'nonce');

    $auto_update = (isset($_POST['auto_update']) && 'yes' === sanitize_text_field(wp_unslash($_POST['auto_update']))) ? 'yes' : 'no';
    $debug_log   = (isset($_POST['debug_log'])   && 'yes' === sanitize_text_field(wp_unslash($_POST['debug_log'])))   ? 'yes' : 'no';

    // consenso va SEMPRE gestito esplicitamente (non legarlo ad auto_update)
    $consent = 'yes'; // oppure leggi $_POST['consent'] se aggiungi una checkbox nel wizard

    update_option('ironphantom_auto_update', $auto_update);
    update_option('ironphantom_debug',       $debug_log);
    update_option('ironphantom_enabled',     $consent);   // ← attiva invio dati a MGFirewall

    wp_send_json_success(['message' => 'Settings saved successfully']);
}
