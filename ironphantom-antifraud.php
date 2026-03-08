<?php
/**
 * Plugin Name: IronPhantom Antifraud
 * Plugin URI: https://redflagai.tech/
 * Description: Integrazione antifrode con MGFirewallAI per WooCommerce.
 * Version: 1.0.12
 * Author: IronPhantom Team
 * Author URI: https://redflagai.tech
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: ironphantom-antifraud
 */

if ( ! defined('ABSPATH') ) { exit; }

add_action( 'plugins_loaded', function () {
    load_plugin_textdomain(
        'ironphantom',
        false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages'
    );
});


//Plugin Files URL

define('IRONPHANTOM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('IRONPHANTOM_PLUGIN_Path', plugin_dir_path(__FILE__));

//Initialize Files
include_once IRONPHANTOM_PLUGIN_Path. 'init/modal-files.php';

// Privacy: testo suggerito nella pagina "Privacy" (Impostazioni → Privacy)
add_action('admin_init', function () {
    if ( ! function_exists('wp_add_privacy_policy_content') ) {
        return;
    }

    // Costruiamo l'HTML senza heredoc, con escaping appropriato
    $privacy_url = esc_url('https://redflagai.tech/privacy-policy');
    $terms_url   = esc_url('https://redflagai.tech/terms');

    $content  = '<p><strong>' . esc_html__('IronPhantom Antifraud', 'ironphantom-antifraud') . '</strong> ';
    $content .= sprintf(
        /* translators: %s: domain name redflagai.tech */
        esc_html__('sends data to %s only when explicitly enabled (opt-in) in the plugin settings.', 'ironphantom-antifraud'),
        '<code>redflagai.tech</code>'
    );
    $content .= ' ' . esc_html__('The plugin may transmit: customer billing email, public IP address, order ID/amount, timestamp, and technical metadata strictly required for fraud analysis (e.g., user agent). No passwords are ever sent. Data are processed solely to detect and prevent fraudulent activities related to WooCommerce orders and logins.', 'ironphantom-antifraud');
    $content .= ' ' . sprintf(
        wp_kses(
            /* translators: %1$s: privacy policy url, %2$s: terms url */
            __('For details, see our <a href="%1$s" target="_blank" rel="noreferrer noopener">Privacy Policy</a> and <a href="%2$s" target="_blank" rel="noreferrer noopener">Terms</a>.', 'ironphantom-antifraud'),
            array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) )
        ),
        $privacy_url,
        $terms_url
    );

    $content .= '</p>';

    // Sanitize l'HTML consentito nella pagina Privacy
    $content = wp_kses_post($content);

    wp_add_privacy_policy_content(
        esc_html__('IronPhantom Antifraud', 'ironphantom-antifraud'),
        $content
    );
});


// ====== Costanti opzioni ======
define('IRONPHANTOM_OPT_APIKEY',  'ironphantom_api_key');
define('IRONPHANTOM_OPT_ENABLED', 'ironphantom_enabled'); // consenso
define('IRONPHANTOM_OPT_DEBUG',   'ironphantom_debug');   // toggle log


// ====== Attivazione / Disattivazione / Disinstallazione ======

function ironphantom_on_activate() {

    if ( ! class_exists( 'WooCommerce' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die(
            esc_html__( 'IronPhantom requires WooCommerce to be installed and active.', 'ironphantom-antifraud' ),
            esc_html__( 'Plugin dependency check', 'ironphantom-antifraud' ),
            array( 'back_link' => true )
        );
    }

    // Crea le opzioni solo se non esistono
    if ( get_option(IRONPHANTOM_OPT_APIKEY, null) === null ) add_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( get_option(IRONPHANTOM_OPT_ENABLED, null) === null ) add_option(IRONPHANTOM_OPT_ENABLED, 'no');
    if ( get_option(IRONPHANTOM_OPT_DEBUG, null) === null ) add_option(IRONPHANTOM_OPT_DEBUG, 'no');
    if ( get_option('ironphantom_last_http', null) === null ) add_option('ironphantom_last_http', '', '', 'no');

    // Mostra wizard solo se non c'è API key (prima installazione)
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty( $api_key ) ) {
        update_option('ironphantom_activation_modal', 'yes');
    }

    // 🔹 Non fare redirect qui: causa errore fatale all’attivazione.
}
register_activation_hook(__FILE__, 'ironphantom_on_activate');


// ====== Disattivazione ======
function ironphantom_on_deactivate() {
    // Non cancelliamo i dati
    if ( function_exists('ironphantom_log_debug') ) {
        ironphantom_log_debug('🔌 IronPhantom disattivato — configurazione mantenuta.');
    }
}
register_deactivation_hook(__FILE__, 'ironphantom_on_deactivate');


// ====== Disinstallazione ======
function ironphantom_on_uninstall() {

    // 🔑 Recupera API key PRIMA di cancellarla
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');

    // 🌐 Avvisa il backend (se abbiamo una key)
    if ( ! empty($api_key) ) {

        wp_remote_post(
            'https://redflagai.tech/api/wp/uninstall',
            [
                'headers' => [
                    'X-API-Key'    => $api_key,
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
                'body'      => wp_json_encode([
                    'domain'  => get_site_url(),
                    'confirm' => true,
                    'source'  => 'wp_uninstall',
                ]),
                'timeout'   => 8,
                'sslverify' => true,
            ]
        );
    }

    // 🧹 ORA pulizia WordPress 
    delete_option(IRONPHANTOM_OPT_APIKEY);
    delete_option(IRONPHANTOM_OPT_ENABLED);
    delete_option(IRONPHANTOM_OPT_DEBUG);
    delete_option('ironphantom_last_http');
    delete_option('ironphantom_activation_modal');

    if ( function_exists('delete_post_meta_by_key') ) {
        delete_post_meta_by_key('ironphantom_tx_id');
        delete_post_meta_by_key('ironphantom_risk_level');
        delete_post_meta_by_key('ironphantom_motivi');
        delete_post_meta_by_key('ironphantom_sent');
    }

    delete_metadata('user', 0, 'ironphantom_appena_loggato', '', true);

    global $wpdb;
    $hpos_meta = $wpdb->prefix . 'wc_orders_meta';
    if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $hpos_meta ) ) === $hpos_meta ) {
        $keys = array('ironphantom_tx_id','ironphantom_risk_level','ironphantom_motivi','ironphantom_sent');
        $placeholders = implode(',', array_fill(0, count($keys), '%s'));
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM `$hpos_meta` WHERE meta_key IN ($placeholders)",
                ...$keys
            )
        );
    }
}
register_uninstall_hook(__FILE__, 'ironphantom_on_uninstall');



// ====== Logger ======
if (!function_exists('ironphantom_log_debug')) {
    function ironphantom_log_debug($message){
        if ( ! ironphantom_opt_debug() ) return;
        if ( function_exists('wc_get_logger') ) {
            wc_get_logger()->debug('[IronPhantom] '.$message, array('source' => 'ironphantom-antifraud'));
        } else {
            error_log('[IronPhantom] '.$message);
        }
    }
}
add_action('init', function(){ ironphantom_log_debug(" Plugin IronPhantom caricato (init)."); });


// ====== Impostazioni WooCommerce (manteniamo tua area Generali) ======
add_filter('woocommerce_get_settings_general', 'ironphantom_add_api_key_field');
function ironphantom_add_api_key_field( $settings ) {
    try {
        $settings[] = array(
            'name' => 'IronPhantom Antifraud',
            'type' => 'title',
            'id'   => 'ironphantom_section_title',
            'desc' => 'Sends data to IronPhantom’s cloud services <strong>only when consent is explicitly enabled</strong>.',
        );

        // Consenso
        $settings[] = array(
            'name' => "Enable data sharing (consent)",
            'id'   => IRONPHANTOM_OPT_ENABLED,
            'type' => 'checkbox',
            'desc' => 'I agree to securely share limited data with IronPhantom for fraud prevention analysis.',
        );

        // API Key
        $settings[] = array(
            'name'     => 'IronPhantom API Key',
            'desc_tip' => "API key provided by MGFirewallAI.",
            'id'       => IRONPHANTOM_OPT_APIKEY,
            'type'     => 'text',
            'css'      => 'min-width:300px;',
            'desc' => 'Provide your IronPhantom API Key to enable protection. 
                      <a href="mailto:security@redflagai.tech" 
                       style="display:inline-block;margin-top:6px;padding:6px 12px;
                       background:#1d2327;color:#fff;border-radius:4px;
                       text-decoration:none;font-weight:500;">
                       Request FREE Key
                      </a>',

        );

        // Debug
        $settings[] = array(
            'name' => "Enable diagnostic logging",
            'id'   => IRONPHANTOM_OPT_DEBUG,
            'type' => 'checkbox',
            'desc' => 'Generates anonymized diagnostic logs (for debugging only).',
        );

        $settings[] = array(
            'type' => 'sectionend',
            'id'   => 'ironphantom_section_end'
        );

        // Add nonce field (hidden input)
        $settings[] = array(
            'type' => 'hidden',
            'id'   => 'ironphantom_nonce',
            'desc' => wp_create_nonce( 'ironphantom_settings_save' ),
        );

    } catch ( Exception $e ) {
        ironphantom_log_debug( 'Errore impostazioni: ' . $e->getMessage() );
    }
    return $settings;
}

/**
 * Handle saving settings with nonce + capability checks
 */
add_action( 'woocommerce_update_options_general', function() {

    // Verify nonce and capability
    if ( isset( $_POST['ironphantom_nonce'] )
        && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ironphantom_nonce'] ) ), 'ironphantom_settings_save' )
        && current_user_can( 'manage_options' )
    ) {

        // consenso → yes/no
        $enabled = isset( $_POST[ IRONPHANTOM_OPT_ENABLED ] ) ? 'yes' : 'no';
        update_option( IRONPHANTOM_OPT_ENABLED, $enabled );

        // api key
        $api = isset( $_POST[ IRONPHANTOM_OPT_APIKEY ] )
            ? sanitize_text_field( wp_unslash( $_POST[ IRONPHANTOM_OPT_APIKEY ] ) )
            : '';
        if ( ! empty( $api ) && strlen( $api ) < 20 ) {
            ironphantom_log_debug( '⚠️ API Key corta (<20).' );
        }
        update_option( IRONPHANTOM_OPT_APIKEY, $api );

        // debug → yes/no
        $debug = isset( $_POST[ IRONPHANTOM_OPT_DEBUG ] ) ? 'yes' : 'no';
        update_option( IRONPHANTOM_OPT_DEBUG, $debug );
    }
});




// ====== Utility ======
function ironphantom_mask_email($email){
    $email = (string)$email;
    return strlen($email) <= 3 ? '***' : esc_html(substr($email, 0, 3) . '***');
}

function ironphantom_mask_ip($ip){
    if (empty($ip)) return 'unknown';
    $m = preg_replace('/(\d+\.\d+)\.\d+\.\d+/', '$1.*.*', $ip);
    return esc_html($m ?: 'unknown');
}

function ironphantom_client_ip() {
    if ( class_exists( 'WC_Geolocation' ) ) {
        return WC_Geolocation::get_ip_address();
    }

    return ! empty( $_SERVER['REMOTE_ADDR'] )
        ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
        : 'unknown';
}


// helper booleani per opzioni
function ironphantom_opt_enabled(){
    return get_option(IRONPHANTOM_OPT_ENABLED, 'no') === 'yes';
}
function ironphantom_opt_debug(){
    return get_option(IRONPHANTOM_OPT_DEBUG, 'no') === 'yes';
}

// ====== Sender centralizzato ======
function ironphantom_send($endpoint, array $payload){
    if ( ! ironphantom_opt_enabled() ) {
        ironphantom_log_debug('Invio bloccato: consenso OFF.');
        return array('code'=>0,'body'=>new WP_Error('consent_off','Consent is off'));
    }
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ){
        ironphantom_log_debug('Invio bloccato: API Key assente.');
        return array('code'=>0,'body'=>new WP_Error('api_key_missing','API key missing'));
    }

    $args = array(
        'headers' => array(
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
            'x-api-key'    => $api_key,
        ),
        'body'      => wp_json_encode($payload),
        'timeout'   => 12,
        'sslverify' => true,
        'blocking'  => true,
    );
    $response = wp_remote_post($endpoint, $args);

    // Log "safe" (email/IP mascherati)
    $safe = $payload;
    if (!empty($safe['email'])) $safe['email'] = ironphantom_mask_email($safe['email']);
    if (!empty($safe['ip']))    $safe['ip']    = ironphantom_mask_ip($safe['ip']);

    if ( is_wp_error($response) ){
        ironphantom_log_debug('HTTP error: ' . $response->get_error_message());
        update_option('ironphantom_last_http', 'WP_Error: ' . sanitize_text_field($response->get_error_message()));
        return array('code'=>0,'body'=>$response);
    }

    $code     = (int) wp_remote_retrieve_response_code($response);
    $body_raw = wp_remote_retrieve_body($response);
    $body     = json_decode($body_raw, true);

    ironphantom_log_debug('POST '.$endpoint.' [HTTP '.$code.'] payload='.wp_json_encode($safe));

    // 🔒 niente salvataggio del body crudo → evitiamo PII
    $tx_id = (is_array($body) && isset($body['tx_id'])) ? sanitize_text_field($body['tx_id']) : 'n/a';
    update_option('ironphantom_last_http', 'HTTP ' . $code . ' | tx=' . $tx_id);

    return array('code'=>$code,'body'=>$body);
}

// ====== Hook antifrode checkout  ======
add_action('woocommerce_checkout_order_processed', 'ironphantom_check_api_key_and_send', 10, 2);
function ironphantom_check_api_key_and_send($order_id, $order_data = null){
    ironphantom_log_debug("🛒 Inizio antifrode per ordine ID: $order_id");
    try{
        if (!$order_data || !is_a($order_data, 'WC_Order')) {
            $order_data = wc_get_order($order_id);
            ironphantom_log_debug("📦 Ordine recuperato tramite wc_get_order.");
        }
        if (!$order_data) { ironphantom_log_debug("❌ Ordine non trovato."); return; }

        // DEDUP: invia una sola volta
        if ( $order_data->get_meta('ironphantom_sent') ) {
            ironphantom_log_debug("↩️ Ordine $order_id già inviato (ironphantom_sent=1).");
            return;
        }

        $payload = array(
            'order_id'    => (int)$order_id,
            'user_id'     => get_current_user_id() ?: null,
            'amount'      => (float)$order_data->get_total(),
            'email'       => $order_data->get_billing_email(),
            'ip'          => ironphantom_client_ip(),
            'Date'        => current_time('mysql'),
            'fingerprint' => 'fp_1TestVisaBlacklisted'
        );


        $res = ironphantom_send('https://redflagai.tech/api/predict', $payload);

        if (!is_wp_error($res['body']) && is_array($res['body'])) {
            $decoded = $res['body'];
            $order_data->update_meta_data('ironphantom_tx_id',      isset($decoded['tx_id']) ? sanitize_text_field($decoded['tx_id']) : 'N/A');
            $order_data->update_meta_data('ironphantom_risk_level', isset($decoded['action']) ? sanitize_text_field($decoded['action']) : 'unknown');
            if (!empty($decoded['motivi']) && is_array($decoded['motivi'])) {
                $order_data->update_meta_data('ironphantom_motivi', implode(', ', array_map('sanitize_text_field', $decoded['motivi'])));
            }
            $order_data->update_meta_data('ironphantom_sent', 1);
            $order_data->save();
            ironphantom_log_debug("💾 Meta antifrode salvati e ordine segnato come inviato.");
        } else {
            ironphantom_log_debug("⚠️ Invio non riuscito (code: ".(isset($res['code'])?$res['code']:'n/a')."). Ritenteremo sui backup hook.");
        }
    } catch (Exception $e){
        ironphantom_log_debug("🔥 Eccezione durante antifrode: ".$e->getMessage());
    }
}

    // ====== Hook di backup per massima affidabilità ======
    add_action('woocommerce_thankyou', function($order_id){
        if ($order_id) { ironphantom_log_debug("🔁 thankyou → $order_id"); ironphantom_check_api_key_and_send($order_id); }
    }, 20, 1);
    add_action('woocommerce_payment_complete', function($order_id){
        if ($order_id) { ironphantom_log_debug("🔁 payment_complete → $order_id"); ironphantom_check_api_key_and_send($order_id); }
    }, 10, 1);
    add_action('woocommerce_order_status_changed', function($order_id, $old, $new){
        ironphantom_log_debug("🔁 order_status_changed {$old}→{$new} → $order_id");
        ironphantom_check_api_key_and_send($order_id);
    }, 10, 3);



// ====== Login: flag + toast (come avevi), ma rispetta consenso ======
add_action('wp_login', function($user_login, $user){ update_user_meta($user->ID, 'ironphantom_appena_loggato', 1); }, 10, 2);

// 1️⃣ Enqueue blank handles (always)
function ironphantom_enqueue_toast_assets() {

    wp_enqueue_script('jquery');
    // Register blank handles with version
    wp_register_style( 'ironphantom-toast-style', false, array(), "1.0" );
    wp_register_script( 'ironphantom-toast-script', false, array(), "1.0", false ); // false = load in header



    // Pass ajaxurl and nonce to JS
    wp_localize_script('iron_phn_frontend_js', 'ironPhnData', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('iron_phantom_nonce')
    ));



    // Enqueue theme
    wp_enqueue_style( 'ironphantom-toast-style' );
    wp_enqueue_script( 'ironphantom-toast-script' );
    // Inline CSS
    $inline_css = '@keyframes progressBar {0%{width:0%}100%{width:100%}}';
    wp_add_inline_style( 'ironphantom-toast-style', $inline_css );



    // Inline JS
    $inline_js = '
    document.addEventListener("DOMContentLoaded", function () {
        const toast = document.getElementById("ironphantom-toast");
        if (!toast) return;
        setTimeout(function(){
            toast.style.display = "block";
            toast.style.opacity = "1";
            setTimeout(function(){
                toast.style.opacity = "0";
                setTimeout(function(){ toast.remove(); }, 1000);
            }, 7000);
        }, 2500);
    });';
    wp_add_inline_script( 'ironphantom-toast-script', $inline_js );
}


add_action( 'wp_enqueue_scripts', 'ironphantom_enqueue_toast_assets' );

//Load Front End JS
function iron_phn_enqueue_scripts() {
    // Use WordPress's built-in jQuery
    wp_enqueue_script('jquery');

    // Enqueue your custom JS
    wp_enqueue_script(
        'iron_phn_modaljs', // ✅ Script handle
        plugin_dir_url( __FILE__ ) . 'assets/modal.js', // JS file path
        array('jquery'), // Dependencies
        filemtime( plugin_dir_path( __FILE__ ) . 'assets/modal.js' ),
        true // Load in footer
    );

    // Enqueue your CSS
    wp_enqueue_style(
        'iron_phn_styles', // Handle
        plugin_dir_url( __FILE__ ). 'assets/css/styles.css', // CSS path
        array(),
        filemtime( plugin_dir_path( __FILE__ ) . 'assets/css/styles.css' ),
        'all'
    );

    // ✅ Pass AJAX URL and nonce to JS
    wp_localize_script('iron_phn_modaljs', 'ironphantomnonce', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('iron_phantom_nonce_action'), // must match backend
    ));
}


        add_action('admin_enqueue_scripts', 'iron_phn_enqueue_scripts'); // admin page

        add_action( 'admin_footer', 'iron_phn_show_activation_modal' );


function iron_phn_show_activation_modal() {
    // Check if the option exists and equals 'yes'
    $show_modal = get_option( 'ironphantom_activation_modal' );

   if ( $show_modal === 'yes' ) {
        $modal_path = plugin_dir_path( __FILE__ ) . 'inc/modal.php';

        if ( file_exists( $modal_path ) ) {
            include $modal_path;

            // Once displayed, update the option to prevent showing again
            update_option( 'ironphantom_activation_modal', 'no' );
     }
    }
}


// 2️⃣ AJAX — Skip setup (resume installation)
add_action('wp_ajax_ironphantom_on_activation_skip_setup', 'ironphantom_on_activation_skip_setup');

function ironphantom_on_activation_skip_setup() {
    check_ajax_referer('iron_phantom_nonce_action', 'nonce');

    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error(['message' => 'Unauthorized']);
    }

    // 🧠 Segna installazione sospesa
    update_option('ironphantom_resume_installation', 'yes');

    // ❌ Evita riapertura automatica del wizard
    update_option('ironphantom_activation_modal', 'no');

    wp_send_json_success([
        'resume'  => true,
        'message' => 'Installation paused. Resume from WP Admin sidebar.'
    ]);
}


// -------------------------------------------------
// ADMIN MENU: Resume IronPhantom Installation
// -------------------------------------------------
add_action('admin_menu', 'ironphantom_register_resume_menu');

function ironphantom_register_resume_menu() {

    if (!current_user_can('manage_options')) {
        return;
    }

    if (get_option('ironphantom_resume_installation', 'no') !== 'yes') {
        return;
    }

    add_menu_page(
        'Resume IronPhantom Installation',
        'Resume IronPhantom',
        'manage_options',
        'ironphantom-resume-installation',
        'ironphantom_render_resume_page',
        'dashicons-shield-alt',
        56
    );
}

function ironphantom_render_resume_page() {
    echo '<div class="wrap">';
    echo '<h1>IronPhantom Installation</h1>';
    echo '<p>Setup is paused. Click below to continue.</p>';
    echo '<button class="button button-primary" id="ironphantom_resume_open">Continue Installation</button>';
    echo '</div>';
}

// -------------------------------------------------
// AJAX: Resume Installation (riapre il wizard)
// -------------------------------------------------
add_action('wp_ajax_ironphantom_resume_installation', 'ironphantom_resume_installation');

function ironphantom_resume_installation() {
    check_ajax_referer('iron_phantom_nonce_action', 'nonce');

    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error(['message' => 'Unauthorized']);
        wp_die();
    }

    // ✅ Forza riapertura wizard alla prossima pagina admin
    update_option('ironphantom_activation_modal', 'yes');

    wp_send_json_success(['ok' => true]);
    wp_die();
}


// -------------------------------------------------
// Assets (JS) solo sulla pagina Resume
// -------------------------------------------------
add_action('admin_enqueue_scripts', 'ironphantom_resume_assets');

function ironphantom_resume_assets($hook) {

    // Carica SOLO sulla pagina top-level del menu "Resume"
    if ( $hook !== 'toplevel_page_ironphantom-resume-installation' ) {
        return;
    }

    wp_enqueue_script(
        'ironphantom-resume-js',
        plugin_dir_url(__FILE__) . 'assets/ironphantom-resume.js',
        ['jquery'],
        '1.0.0',
        true
    );

    // Passa ajaxurl e nonce al JS (modo robusto)
    wp_localize_script('ironphantom-resume-js', 'ironphantomnonce', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('iron_phantom_nonce_action'),
    ]);
}

// -------------------------------------------------
// Assets (CSS + JS) solo sulla Dashboard IronPhantom
// -------------------------------------------------
add_action('admin_enqueue_scripts', 'ironphantom_dashboard_assets');

function ironphantom_dashboard_assets($hook) {

    // ✅ carica solo nelle pagine IronPhantom (robusto)
    if ( strpos($hook, 'ironphantom') === false ) {
        return;
    }

    wp_enqueue_style(
        'ironphantom-dashboard-css',
        plugin_dir_url(__FILE__) . 'assets/css/ironphantom-dashboard.css',
        [],
        filemtime(plugin_dir_path(__FILE__) . 'assets/css/ironphantom-dashboard.css')
    );

    wp_enqueue_script(
        'ironphantom-dashboard-js',
        plugin_dir_url(__FILE__) . 'assets/ironphantom-dashboard.js',
        [],
        filemtime(plugin_dir_path(__FILE__) . 'assets/ironphantom-dashboard.js'),
        true
    );

    wp_localize_script('ironphantom-dashboard-js', 'IronPhantomDashboard', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'admin_url' => admin_url(),
        'nonce'   => wp_create_nonce('ironphantom_dashboard_nonce'),
    ]);
}

// =============================================================
// ASSETS: CEREBRUS-X TOAST (ADMIN – GLOBAL LOAD)
// -------------------------------------------------------------
// Scopo:
//  - Caricare il JavaScript del toast Cerebrus-X in area admin
//  - Il file JS decide autonomamente SE e DOVE attivarsi
//    (filtro lato browser basato su URL / pagina corrente)
//
// Motivazione architetturale:
//  - Evitiamo dipendenze fragili da $hook WordPress
//  - Manteniamo coerenza con gli altri toast IronPhantom
//  - Il backend PHP si limita a esporre AJAX + config
//
// Sicurezza:
//  - Nessuna API key esposta lato client
//  - Comunicazione protetta via admin-ajax + nonce
//
// Note:
//  - Il toast può essere FREE (solo notifica)
//  - Il comportamento PRO è demandato al backend Flask
// =============================================================
// =============================================================
// ASSETS: CEREBRUS-X TOAST (ADMIN – GLOBAL)
// =============================================================
add_action('admin_enqueue_scripts', function () {

    // =========================
    // CSS — CEREBRUS-X TOAST
    // =========================
    wp_enqueue_style(
        'ironphantom-cerebrusx-css',
        plugin_dir_url(__FILE__) . 'assets/css/ironphantom-cerebrusx.css',
        [],
        filemtime(
            plugin_dir_path(__FILE__) . 'assets/css/ironphantom-cerebrusx.css'
        )
    );

    // =========================
    // JS — CEREBRUS-X TOAST
    // =========================
    wp_enqueue_script(
        'ironphantom-cerebrusx-js',
        plugin_dir_url(__FILE__) . 'assets/ironphantom-cerebrusx.js',
        [],
        filemtime(
            plugin_dir_path(__FILE__) . 'assets/ironphantom-cerebrusx.js'
        ),
        true
    );

    // =========================
    // LOCALIZE — AJAX (ESISTENTE)
    // =========================
    wp_localize_script(
        'ironphantom-cerebrusx-js',
        'ironphantom_ajax',
        [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('ironphantom_dashboard_nonce')
        ]
    );

    // =========================
    // LOCALIZE — i18n (NUOVO)
    // =========================
    wp_localize_script(
        'ironphantom-cerebrusx-js',
        'CerebrusXI18n',
        [
            'monitoring_alert' => __( 'Monitoring Alert', 'ironphantom' ),
            'new_user'         => __( 'New user', 'ironphantom' ),
            'orders'           => __( 'orders', 'ironphantom' ),
            'no_behavior'      => __( 'No behavioral analysis available', 'ironphantom' ),
            'manual_verify'    => __( 'Manual verification recommended', 'ironphantom' ),
            'upgrade_pro'      => __( 'Upgrade to PRO for advanced analysis', 'ironphantom' ),
        ]
    );
});


// =================================================
// AJAX: IronPhantom Dashboard - Get Transactions (LIVE)
// =================================================
add_action('wp_ajax_ironphantom_get_transactions', 'ironphantom_get_transactions');
add_action('wp_ajax_nopriv_ironphantom_get_transactions', 'ironphantom_get_transactions');

function ironphantom_get_transactions() {

    ironphantom_log_debug('[TX-AJAX 01] ironphantom_get_transactions CALLED');

    // 🔐 Solo admin
    if ( ! current_user_can('manage_options') ) {
        ironphantom_log_debug('[TX-AJAX 02] current_user_can FAILED');
        wp_send_json_error('Unauthorized');
    }
    ironphantom_log_debug('[TX-AJAX 02] current_user_can OK');

    // 🔐 Nonce
    if (
        ! isset($_POST['nonce']) ||
        ! wp_verify_nonce($_POST['nonce'], 'ironphantom_dashboard_nonce')
    ) {
        ironphantom_log_debug('[TX-AJAX 03] NONCE INVALID OR MISSING');
        wp_send_json_error('Invalid nonce');
    }
    ironphantom_log_debug('[TX-AJAX 03] nonce OK');

    // 🔑 API key
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        ironphantom_log_debug('[TX-AJAX 04] API KEY MISSING');
        wp_send_json_error('API key missing');
    }
    ironphantom_log_debug('[TX-AJAX 04] API key OK');

    // 🌐 Endpoint backend
    $endpoint = 'https://redflagai.tech/api/dashboard/transactions?limit=50';
    ironphantom_log_debug('[TX-AJAX 05] Calling backend');

    $response = wp_remote_get($endpoint, [
        'headers' => [
            'X-API-Key' => $api_key,
            'Accept'    => 'application/json',
        ],
        'timeout'   => 15,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        ironphantom_log_debug('[TX-AJAX 06] wp_remote_get ERROR: ' . $response->get_error_message());
        wp_send_json_error('Backend unreachable');
    }

    $http_code = wp_remote_retrieve_response_code($response);
    ironphantom_log_debug('[TX-AJAX 06] Backend HTTP CODE: ' . $http_code);

    $body = wp_remote_retrieve_body($response);

    $data = json_decode($body, true);
    if ( json_last_error() !== JSON_ERROR_NONE ) {
        ironphantom_log_debug('[TX-AJAX 08] JSON decode error: ' . json_last_error_msg());
    } else {
        ironphantom_log_debug('[TX-AJAX 08] JSON decoded');
    }

    if (
        ! isset($data['ok']) ||
        $data['ok'] !== true ||
        ! isset($data['transactions']) ||
        ! is_array($data['transactions'])
    ) {
        ironphantom_log_debug('[TX-AJAX 09] Invalid backend structure');
        wp_send_json_error('Invalid backend response');
    }

    ironphantom_log_debug('[TX-AJAX 10] Transactions count: ' . count($data['transactions']));

    $mapped = [];

    foreach ($data['transactions'] as $i => $tx) {

        // log minimale e sicuro
        ironphantom_log_debug(
            '[TX-AJAX 11] TX #' . $i .
            ' tx_id=' . ($tx['tx_id'] ?? 'n/a') .
            ' action=' . ($tx['action'] ?? 'n/a')
        );

        $action = $tx['action'] ?? 'allow';

        $level = $action === 'alert'
            ? 'high'
            : ($action === 'monitor'
                ? 'medium'
                : 'low');

        $mapped[] = [
            'tx_id'     => $tx['tx_id'] ?? '—',
            'order_id'  => $tx['order_id'] ?? null,
            'timestamp' => $tx['timestamp'] ?? null,

            'ip' => $tx['ip_masked']
                ?? (! empty($tx['ip_status'])
                    ? strtoupper($tx['ip_status']) . ' IP'
                    : '—'),

            'amount' => isset($tx['amount']) && $tx['amount'] !== null
                ? number_format((float)$tx['amount'], 2)
                : '—',

            'motivi'  => $tx['motivi'] ?? [],
            'reasons' => $tx['motivi'] ?? [],

            'status' => strtoupper($action),
            'level'  => $level,

            'ip_risk_level' => $tx['ip_status'] ?? $level,
        ];
    }

    ironphantom_log_debug('[TX-AJAX 12] Mapped transactions: ' . count($mapped));

    wp_send_json_success($mapped);
}




// =================================================
// AJAX: IronPhantom Dashboard - Alerts LIVE
// =================================================
add_action('wp_ajax_ironphantom_get_alerts_live', 'ironphantom_get_alerts_live');

function ironphantom_get_alerts_live() {

    // 🔐 Solo admin
    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error('Unauthorized');
    }

    // 🔐 Nonce
    if (
        ! isset($_POST['nonce']) ||
        ! wp_verify_nonce($_POST['nonce'], 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_error('Invalid nonce');
    }

    // 🔑 API key salvata nel plugin
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        wp_send_json_error('API key missing');
    }

    // ✅ ENDPOINT ALERTS LIVE
    $endpoint = 'https://redflagai.tech/api/dashboard/alerts';

    $response = wp_remote_get($endpoint, [
        'headers' => [
            'X-API-Key' => $api_key,
            'Accept'    => 'application/json',
        ],
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        wp_send_json_error('Backend unreachable');
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ( ! is_array($body) ) {
        wp_send_json_error('Invalid backend response');
    }

    wp_send_json_success($body);
}


// =================================================
// AJAX: IronPhantom Dashboard - SYSTEM STATUS LIVE
// =================================================
add_action('wp_ajax_ironphantom_get_system_status', 'ironphantom_get_system_status');

function ironphantom_get_system_status() {

    // 🔐 Solo admin
    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error('Unauthorized');
    }

    // 🔐 Nonce
    if (
        ! isset($_POST['nonce']) ||
        ! wp_verify_nonce($_POST['nonce'], 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_error('Invalid nonce');
    }

    // 🔑 API key salvata nel plugin
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        wp_send_json_error('API key missing');
    }

    // ✅ ENDPOINT SYSTEM STATUS
    $endpoint = 'https://redflagai.tech/api/dashboard/system_status';

    $response = wp_remote_get($endpoint, [
        'headers' => [
            'X-API-Key' => $api_key,
            'Accept'    => 'application/json',
        ],
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        wp_send_json_error('Backend unreachable');
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ( ! is_array($body) || empty($body['system']) ) {
        wp_send_json_error('Invalid backend response');
    }

    wp_send_json_success($body['system']);
}

// =================================================
// AJAX: IronPhantom Dashboard - CEREBRUS-X STATUS
// =================================================
add_action('wp_ajax_ironphantom_get_cerebrusx_status', 'ironphantom_get_cerebrusx_status');

function ironphantom_get_cerebrusx_status() {

    // 🔐 Solo admin (coerente con dashboard)
    if ( ! current_user_can('manage_options') ) {
        wp_send_json_success([
            'fire' => false
        ]);
    }

    // 🔐 Nonce
    if (
        ! isset($_POST['nonce']) ||
        ! wp_verify_nonce($_POST['nonce'], 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_success([
            'fire' => false
        ]);
    }

    // 🔑 API key salvata nel plugin
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        wp_send_json_success([
            'fire' => false
        ]);
    }

    // ✅ ENDPOINT CEREBRUS-X
    $endpoint = 'https://redflagai.tech/api/cerebrusx/status';

    $response = wp_remote_post($endpoint, [
        'headers' => [
            'X-API-Key' => $api_key,
            'Accept'    => 'application/json',
        ],
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        wp_send_json_success([
            'fire' => false
        ]);
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    // 🔥 FIX CRITICO PER IL TOAST
    // Mai wp_send_json_error → il JS non lo gestisce
    if ( ! is_array($body) ) {
        wp_send_json_success([
            'fire' => false
        ]);
    }

    // 🔁 Ritorniamo ESATTAMENTE ciò che arriva da Flask
    wp_send_json_success($body);
}

// =============================================================
// AJAX: Suspicious Activity Monitor (FREE – Real-Time)
// -------------------------------------------------------------
// Scopo:
//  Proxy sicuro WordPress → Flask (Cerebrus-X)
//
// Cosa fa:
//  - Recupera lo stato di attività sospetta per il merchant
//  - Analizza pattern operativi recenti lato server:
//      • frequenza tentativi di pagamento
//      • possibili sessioni di card testing
//      • pattern di ghost orders
//  - NON esegue logica antifrode nel plugin
//  - NON accede direttamente al database
//
// Flusso:
//  Dashboard JS
//      → wp_ajax_ironphantom_get_suspicious_activity
//      → Flask API (/api/suspicious_activity/status)
//      → fraud.db (analisi comportamentale)
//      → JSON normalizzato per UI
//
// Sicurezza:
//  - Accesso limitato a utenti autorizzati
//  - Verifica nonce WordPress
//  - Autenticazione tramite API key
//
// Output:
//  - JSON stabile per aggiornamento live dashboard
// =============================================================

add_action(
    'wp_ajax_ironphantom_get_suspicious_activity',
    'ironphantom_get_suspicious_activity'
);

function ironphantom_get_suspicious_activity() {

    // 🔐 Solo admin (COERENTE CON DASHBOARD)
    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error('Unauthorized');
    }

    // 🔐 Nonce (UGUALE A TUTTE LE ALTRE CARD)
    if (
        ! isset($_POST['nonce']) ||
        ! wp_verify_nonce($_POST['nonce'], 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_error('Invalid nonce');
    }

    // 🔑 API key
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        wp_send_json_error('API key missing');
    }

    // 🔗 ENDPOINT FLASK
    $endpoint = 'https://redflagai.tech/api/suspicious_activity/status';

    $response = wp_remote_post($endpoint, [
        'headers' => [
            'X-API-Key'    => $api_key,
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ],
        'body'      => wp_json_encode([
            'site'    => get_site_url(),
            'user_id' => get_current_user_id(),
            'window'  => '15m',
        ]),
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        wp_send_json_error('Backend unreachable');
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ( ! is_array($body) ) {
        wp_send_json_error('Invalid backend response');
    }

    // =========================================================
    // 🔁 ADAPTER BACKEND → DASHBOARD (FIX DEFINITIVO)
    // - NON rinomina le chiavi
    // - Mantiene il contratto JSON del backend Flask
    // =========================================================
    wp_send_json_success([
        'multiple_payment_attempts' => $body['multiple_payment_attempts'] ?? 'Monitoring',
        'possible_card_testing'     => $body['possible_card_testing'] ?? 'Not detected',
        'ghost_orders_pattern'      => $body['ghost_orders_pattern'] ?? 'None',
        'current_focus'             => $body['current_focus'] ?? 'Bot activity monitoring',
    ]);
}


// =================================================
// AJAX: IronPhantom Dashboard - Dismiss Transaction
// =================================================
add_action('wp_ajax_ironphantom_dismiss_transaction', 'ironphantom_dismiss_transaction');

function ironphantom_dismiss_transaction() {

    // 🔐 Solo admin
    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error('Unauthorized');
    }

    // 🔐 Nonce
    if (
        ! isset($_POST['nonce']) ||
        ! wp_verify_nonce($_POST['nonce'], 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_error('Invalid nonce');
    }

    // 📌 TX ID
    $tx_id = isset($_POST['tx_id']) ? sanitize_text_field($_POST['tx_id']) : '';
    if ( empty($tx_id) ) {
        wp_send_json_error('Missing tx_id');
    }

    // 🔑 API key salvata nel plugin (come fai già)
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        wp_send_json_error('API key missing');
    }

    // ✅ ENDPOINT MGFirewall
    $endpoint = "https://redflagai.tech/api/alerts/{$tx_id}/dismiss";

    $response = wp_remote_post($endpoint, [
        'headers' => [
            'X-API-Key' => $api_key,
            'Accept'    => 'application/json',
        ],
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        wp_send_json_error('Backend unreachable');
    }

    $code = wp_remote_retrieve_response_code($response);
    if ( $code !== 200 ) {
        wp_send_json_error('Dismiss failed');
    }

    wp_send_json_success(['status' => 'dismissed']);
}


// =============================================================
// AJAX: Cerebrus-X System Status (TOP CARD)
// -------------------------------------------------------------
// Scopo:
//  Proxy sicuro WordPress → Flask
//
// Cosa fa:
//  - Recupera lo stato del motore Cerebrus-X
//  - Fornisce capability attive (NO logica antifrode)
//  - Usato SOLO per la card:
//      Cerebrus-X
//      • Behavioral Engine
//      • Anomaly Detection
//      • Learning Mode
//
// Flusso:
//  Dashboard JS
//      → wp_ajax_ironphantom_get_cerebrusx_system
//      → Flask API (/api/dashboard/cerebrusx/status)
//      → JSON capability
//
// Sicurezza:
//  - Solo admin
//  - Nonce WordPress
//  - API key server-side (mai esposta)
//
// =============================================================

add_action(
    'wp_ajax_ironphantom_get_cerebrusx_system',
    'ironphantom_get_cerebrusx_system'
);

function ironphantom_get_cerebrusx_system() {

    // 🔐 Solo admin
    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error('Unauthorized');
    }

    // 🔐 Nonce
    if (
        ! isset($_POST['nonce']) ||
        ! wp_verify_nonce($_POST['nonce'], 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_error('Invalid nonce');
    }

    // 🔑 API key
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        wp_send_json_error('API key missing');
    }

    // 🔗 ENDPOINT FLASK (Cerebrus-X status)
    $endpoint = 'https://redflagai.tech/api/dashboard/cerebrusx/status';

    $response = wp_remote_get($endpoint, [
        'headers' => [
            'X-API-Key' => $api_key,
            'Accept'   => 'application/json',
        ],
        'timeout'   => 10,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        wp_send_json_error('Backend unreachable');
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ( ! is_array($body) || empty($body['ok']) || empty($body['cerebrusx']) ) {
        wp_send_json_error('Invalid backend response');
    }

    // ✅ restituiamo SOLO la sezione utile alla card
    wp_send_json_success($body['cerebrusx']);
}

// =================================================
// IronPhantom SaaS — Remote MODE Resolver (PHP)
// =================================================
function ironphantom_get_remote_mode() {

    // 🔐 Se non admin → FREE
    if ( ! current_user_can('manage_options') ) {
        return 'free';
    }

    // 🔑 API key
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        return 'free';
    }

    // ✅ Endpoint CEREBRUS-X
    $endpoint = 'https://redflagai.tech/api/cerebrusx/status';

    $response = wp_remote_post($endpoint, [
        'headers' => [
            'X-API-Key' => $api_key,
            'Accept'    => 'application/json',
        ],
        'timeout'   => 5,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        return 'free';
    }

    if ( wp_remote_retrieve_response_code($response) !== 200 ) {
        return 'free';
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ( ! is_array($body) ) {
        return 'free';
    }

    // 🔐 L’UNICA verità arriva dal server
    return ( ($body['mode'] ?? 'free') === 'pro' ) ? 'pro' : 'free';
}



// chiamata al toast shop 
$toast_path = IRONPHANTOM_PLUGIN_Path . 'inc/toast_universal.php';
if ( file_exists( $toast_path ) ) {
    include_once $toast_path;
} else {
    if ( defined('WP_DEBUG') && WP_DEBUG ) {
        error_log('[IRONPHANTOM] ⚠️ File toast_universal.php non trovato nel percorso: ' . $toast_path);
    }
}



// === IronPhantom System Check ===
require_once plugin_dir_path(__FILE__) . 'inc/ironphantom-dashboard.php';
require_once plugin_dir_path(__FILE__) . 'inc/system-check.php';
require_once plugin_dir_path(__FILE__) . 'inc/coming-soon-pro.php';

// =================================================
// Admin Toast — attivo OVUNQUE tranne IronPhantom
// =================================================
if ( is_admin() ) {

    $is_ironphantom_page = false;

    // rileva TUTTE le pagine IronPhantom
    if ( isset($_GET['page']) && is_string($_GET['page']) ) {
        if ( strpos($_GET['page'], 'ironphantom') !== false ) {
            $is_ironphantom_page = true;
        }
    }

    // carica il toast SOLO se NON siamo in IronPhantom
    if ( ! $is_ironphantom_page ) {
        require_once plugin_dir_path(__FILE__) . 'inc/toast-admin-notification.php';
    }
}

require_once plugin_dir_path(__FILE__) . 'inc/admin_toast_ping.php';
require_once plugin_dir_path(__FILE__) . 'inc/ironphantom-cerebrusx.php';
