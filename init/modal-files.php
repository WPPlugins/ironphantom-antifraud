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

    // ✅ Recupera automaticamente il dominio del sito corrente
    $site_url = get_site_url();
    $domain   = parse_url($site_url, PHP_URL_HOST);
    $domain   = preg_replace('/^www\./', '', $domain);

    // ✅ Endpoint sul tuo server SaaS
    $url = 'https://redflagai.tech/api/wp/issue-key';

    // ✅ Payload (compat + rotazione)
    $data = [
        'domain'       => $domain,
        'consent'      => 'yes',
        'allow_data'   => 'yes',
        'force_rotate' => '1',   // 🔥 se dominio esiste, ruota sempre key
        'source'       => 'wp-plugin',
    ];

    $response = wp_remote_post($url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => wp_json_encode($data),
        'timeout' => 20,
    ]);

    if (is_wp_error($response)) {
        wp_send_json_error(['message' => 'Request failed: ' . $response->get_error_message()]);
    }

    $body    = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);

    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('🔑 API Response (/api/wp/issue-key): ' . print_r($decoded, true)); // phpcs:ignore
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

    $api_key = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : '';
    if (empty($api_key)) {
        wp_send_json_error(['message' => 'API key is missing.']);
    }

    $verify_url = 'https://redflagai.tech/api/wp/issue-key'; // TODO: sostituisci con /api/verify-key quando pronto

    $response = wp_remote_post($verify_url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => wp_json_encode(['api_key' => $api_key]),
        'timeout' => 20,
    ]);

    if (is_wp_error($response)) {
        wp_send_json_error(['message' => 'Request failed: ' . $response->get_error_message()]);
    }

    $body    = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);

    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('API Response (verify_api_key): ' . print_r($decoded, true)); // phpcs:ignore
    }

    if (!empty($decoded['valid']) && (int)$decoded['valid'] === 1) {
        // ✅ qui va bene salvare: l’utente ha inserito una key
        update_option('ironphantom_api_key', $api_key);

        wp_send_json_success([
            'message'  => 'API key is valid ✅',
            'response' => 'valid',
        ]);
    }

    wp_send_json_error([
        'message'  => 'API key verification failed ❌',
        'response' => 'invalid',
    ]);
}

/**
 * -----------------------------
 * AJAX: Save Plugin Settings (Wizard)
 * -----------------------------
 */
add_action('wp_ajax_iron_phn_save_settings', 'iron_phn_save_settings');
add_action('wp_ajax_ironphantom_on_activation_save_settings', 'iron_phn_save_settings'); // alias per JS

function iron_phn_save_settings() {
    check_ajax_referer('iron_phantom_nonce_action', 'nonce');

    $auto_update = (isset($_POST['auto_update']) && 'yes' === sanitize_text_field(wp_unslash($_POST['auto_update']))) ? 'yes' : 'no';
    $debug_log   = (isset($_POST['debug_log'])   && 'yes' === sanitize_text_field(wp_unslash($_POST['debug_log'])))   ? 'yes' : 'no';

    $api_key = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : '';
    $domain  = isset($_POST['domain'])  ? sanitize_text_field(wp_unslash($_POST['domain']))  : '';

    // ✅ allow_data/consent: se presente nel wizard minimal, usalo; altrimenti fallback
    $allow_data = isset($_POST['allow_data']) ? sanitize_text_field(wp_unslash($_POST['allow_data'])) : '';
    $consent    = ($allow_data === 'yes') ? 'yes' : 'no';

    // ✅ salva opzioni “safe”
    update_option('ironphantom_auto_update', $auto_update);
    update_option('ironphantom_debug',       $debug_log);
    update_option('ironphantom_enabled',     $consent);

    if (!empty($domain)) {
        update_option('ironphantom_domain', $domain);
    }

    /**
     * 🔥 FIX CRITICO:
     * NON sovrascrivere mai la key se è vuota.
     * Questo evita che la key “sparisca” per POST incomplete o bug JS.
     */
    $saved_key = get_option('ironphantom_api_key', '');
    if (!empty($api_key)) {
        update_option('ironphantom_api_key', $api_key);
        $saved_key = $api_key;

        // ✅ Setup completato: spegni stati wizard/resume
        update_option('ironphantom_resume_installation', 'no');
        update_option('ironphantom_activation_modal', 'no');
    }

    wp_send_json_success([
        'message'     => 'Settings saved successfully',
        'api_key'     => $saved_key,
        'saved_new'   => !empty($api_key),
        'iron_enabled'=> $consent,
    ]);
}
