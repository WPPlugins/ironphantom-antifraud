<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * -----------------------------
 * AJAX: Request API Key
 * -----------------------------
 */
add_action('wp_ajax_request_api_key', 'ironphantom_handle_api_key_request');
add_action('wp_ajax_nopriv_request_api_key', 'ironphantom_handle_api_key_request');

function ironphantom_handle_api_key_request() {
    check_ajax_referer('iron_phantom_nonce_action', 'nonce');

    // ✅ Recupera automaticamente il dominio del sito corrente
    $site_url = get_site_url();
    $domain   = wp_parse_url($site_url, PHP_URL_HOST);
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

    //  SICUREZZA: Salvataggio lato server e offuscamento per il browser
    if (!empty($decoded['api_key'])) {
        $real_key = $decoded['api_key'];

        // Salva subito la chiave reale nel database (Server-Side)
        update_option('ironphantom_api_key', $real_key);
        update_option('ironphantom_enabled', 'yes');
        update_option('ironphantom_resume_installation', 'no');
        update_option('ironphantom_activation_modal', 'no');

        // Maschera la chiave per il browser (JS solo gli asterischi)
        $decoded['api_key'] = substr($real_key, 0, 4) . '****************' . substr($real_key, -4);
        $decoded['already_saved'] = true; // Flag per il JS
        $decoded['redirect_url'] = admin_url( 'admin.php?page=ironphantom-dashboard' );
    }

    wp_send_json_success($decoded);
}

/**
 * -----------------------------
 * AJAX: Verify API Key
 * -----------------------------
 */
add_action('wp_ajax_verify_api_key', 'ironphantom_verify_api_key');
add_action('wp_ajax_nopriv_verify_api_key', 'ironphantom_verify_api_key');

function ironphantom_verify_api_key() {
    check_ajax_referer('iron_phantom_nonce_action', 'nonce');

    $api_key = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : '';
    if (empty($api_key)) {
        wp_send_json_error(['message' => 'API key is missing.']);
    }

    $verify_url = 'https://redflagai.tech/api/wp/issue-key';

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
        // L’utente ha inserito una API key valida.
        update_option('ironphantom_api_key', $api_key);
        update_option('ironphantom_enabled', 'yes');
        update_option('ironphantom_resume_installation', 'no');
        update_option('ironphantom_activation_modal', 'no');

        wp_send_json_success([
            'message'      => 'API key is valid ✅',
            'response'     => 'valid',
            'redirect_url' => admin_url( 'admin.php?page=ironphantom-dashboard' ),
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
add_action('wp_ajax_iron_phn_save_settings', 'ironphantom_save_settings');
add_action('wp_ajax_ironphantom_on_activation_save_settings', 'ironphantom_save_settings'); // alias per JS

function ironphantom_save_settings() {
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
     *
     * NON sovrascrivere mai la key se è vuota o se è una maschera (asterischi).
     */
    $saved_key = get_option('ironphantom_api_key', '');
    if (!empty($api_key) && strpos($api_key, '****') === false) {
        update_option('ironphantom_api_key', $api_key);
        $saved_key = $api_key;

        // ✅ Setup completato
        update_option('ironphantom_resume_installation', 'no');
        update_option('ironphantom_activation_modal', 'no');
    }

    // Per la risposta JS, mostriamo sempre la versione offuscata se esiste
    $display_key = $saved_key;
    if (!empty($saved_key)) {
        $display_key = substr($saved_key, 0, 4) . '****************' . substr($saved_key, -4);
    }

    wp_send_json_success([
        'message'      => 'Settings saved successfully',
        'api_key'      => $display_key,
        'saved_new'    => !empty($api_key),
        'iron_enabled' => $consent,
        'redirect_url' => admin_url( 'admin.php?page=ironphantom-dashboard' ),
    ]);
}
