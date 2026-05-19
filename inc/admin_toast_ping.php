<?php
/**
 * inc/admin_toast_ping.php
 *
 * IronPhantom - Admin LIVE Ping (backend)
 * - wp-admin: 1 volta al giorno per utente admin
 * - AJAX: chiama /api/ping sul server e ritorna ok/errore
 * - Il toast vero lo farà assets/admin_toast_ping.js (stile IronPhantom)
 */

if (!defined('ABSPATH')) exit;

const IRONPHANTOM_APIKEY_OPTION        = 'ironphantom_api_key';
const IRONPHANTOM_INSTALLATION_OPTION  = 'ironphantom_installation_id';

add_action('admin_enqueue_scripts', function () {

    if (!current_user_can('manage_options')) return;

    $user_id = get_current_user_id();
    if (!$user_id) return;

    // 1 volta al giorno per utente
    $today = wp_date('Y-m-d');
    $last  = get_user_meta($user_id, 'ironphantom_last_live_toast_day', true);
    if ($last === $today) return;

    // cooldown: se server giù non ritentare ogni refresh
    $cooldown_until = (int) get_user_meta($user_id, 'ironphantom_live_toast_cooldown_until', true);
    if ($cooldown_until && time() < $cooldown_until) return;

    // -------------------------------------------------
    // ✅ FIX: URL puliti (no ../) + cache-bust con filemtime
    // -------------------------------------------------

    // Base URL plugin (rimuove /inc/ dalla url)
    $base_url = plugin_dir_url(__FILE__); // .../plugins/ironphantom-antifraud/inc/
    $base_url = preg_replace('~/?inc/?$~', '', rtrim($base_url, '/')) . '/'; // .../plugins/ironphantom-antifraud/

    // Paths su filesystem (per filemtime)
    $js_path  = plugin_dir_path(__FILE__) . '../assets/admin_toast_ping.js';
    $css_path = plugin_dir_path(__FILE__) . '../assets/css/toast-admin-notification.css';

    // URLs pubbliche (pulite)
    $js_url  = $base_url . 'assets/admin_toast_ping.js';
    $css_url = $base_url . 'assets/css/toast-admin-notification.css';

    $js_ver  = file_exists($js_path)  ? filemtime($js_path)  : (defined('IRONPHANTOM_VERSION') ? IRONPHANTOM_VERSION : '1.0.0');
    $css_ver = file_exists($css_path) ? filemtime($css_path) : (defined('IRONPHANTOM_VERSION') ? IRONPHANTOM_VERSION : '1.0.0');

    // ✅ enqueue JS admin (toast LIVE)
    wp_enqueue_script(
        'ironphantom_admin_toast_ping',
        $js_url,
        array('jquery'),
        $js_ver,
        true
    );

    // ✅ CSS reale toast admin (quello che già usi)
    wp_enqueue_style(
        'ironphantom_toast_admin_notification_css',
        $css_url,
        array(),
        $css_ver
    );

    // Config per JS (delay random + durata toast)
    wp_localize_script('ironphantom_admin_toast_ping', 'IronPhantomAdminPing', array(
        'ajaxurl'       => admin_url('admin-ajax.php'),
        'nonce'         => wp_create_nonce('ironphantom_admin_toast_ping_nonce'),
        'ttl_ms'        => 7800,
        'min_delay_ms'  => 2000,
        'max_delay_ms'  => 9000,
    ));
});

function ironphantom_get_ping_url(): string {
    $default = 'https://api.redflagai.tech/api/ping';
    return (string) apply_filters('ironphantom_ping_url', $default);
}

function ironphantom_get_or_create_installation_id(): string {
    $id = get_option(IRONPHANTOM_INSTALLATION_OPTION, '');
    if (!empty($id)) return $id;

    $id = wp_generate_uuid4();
    update_option(IRONPHANTOM_INSTALLATION_OPTION, $id, false);
    return $id;
}

add_action('wp_ajax_ironphantom_admin_toast_ping', function () {

    check_ajax_referer('ironphantom_admin_toast_ping_nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('error' => 'Unauthorized'), 403);
    }

    $user_id = get_current_user_id();
    if (!$user_id) {
        wp_send_json_error(array('error' => 'No user'), 400);
    }

    $api_key = get_option(IRONPHANTOM_APIKEY_OPTION, '');
    if (empty($api_key)) {
        update_user_meta($user_id, 'ironphantom_live_toast_cooldown_until', time() + 1800);
        wp_send_json_error(array('error' => 'Missing API key'), 400);
    }

    $installation_id = ironphantom_get_or_create_installation_id();
    $domain = wp_parse_url(home_url(), PHP_URL_HOST);

    $event = isset($_POST['event']) ? sanitize_text_field(wp_unslash($_POST['event'])) : 'admin_login_toast';

    $payload = array(
        'installation_id' => $installation_id,
        'domain'          => (string) $domain,
        'plugin_version'  => defined('IRONPHANTOM_VERSION') ? IRONPHANTOM_VERSION : 'unknown',
        'event'           => $event,
    );

    $resp = wp_remote_post(ironphantom_get_ping_url(), array(
        'timeout' => 6,
        'headers' => array(
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . trim($api_key),
        ),
        'body' => wp_json_encode($payload),
    ));

    if (is_wp_error($resp)) {
        update_user_meta($user_id, 'ironphantom_live_toast_cooldown_until', time() + 1800);
        wp_send_json_error(array('error' => 'Ping failed', 'details' => $resp->get_error_message()), 502);
    }

    $code = (int) wp_remote_retrieve_response_code($resp);
    $body = (string) wp_remote_retrieve_body($resp);
    $json = json_decode($body, true);

    $ok = ($code === 200) && is_array($json) && !empty($json['ok']);

    if ($ok) {
        update_user_meta($user_id, 'ironphantom_last_live_toast_day', wp_date('Y-m-d'));
        delete_user_meta($user_id, 'ironphantom_live_toast_cooldown_until');

        wp_send_json_success(array(
            'ok'              => true,
            'merchant_id'     => $json['merchant_id'] ?? '',
            'server_time_utc' => $json['server_time_utc'] ?? '',
            'domain'          => (string) $domain,
        ), 200);
    }

    update_user_meta($user_id, 'ironphantom_live_toast_cooldown_until', time() + 1800);

    wp_send_json_error(array(
        'ok'    => false,
        'error' => 'Ping not confirmed',
        'http'  => $code,
        'raw'   => substr($body, 0, 250),
    ), 502);
});
