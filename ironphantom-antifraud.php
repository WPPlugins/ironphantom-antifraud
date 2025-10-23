<?php
/**
 * Plugin Name: IronPhantom Antifraud
 * Plugin URI: https://redflagai.tech/
 * Description: Integrazione antifrode con MGFirewallAI per WooCommerce.
 * Version: 1.0.6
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






//Plugin Files URL 


define('IRON_PHN_PLUGIN_URL', plugin_dir_url(__FILE__));
define('IRON_PHN_PLUGIN_Path', plugin_dir_path(__FILE__));




//Initialize Files
include_once IRON_PHN_PLUGIN_Path. 'init/modal-files.php';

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


// ====== Attivazione / Disinstallazione ======
register_activation_hook(__FILE__, 'ironphantom_on_activate');


function ironphantom_on_activate(){

    if ( ! class_exists( 'WooCommerce' ) ) {
        // Deactivate the plugin immediately
        deactivate_plugins( plugin_basename( __FILE__ ) );

        // Show admin notice
        wp_die(
            esc_html__( 'IronPhantom requires WooCommerce to be installed and active.', 'ironphantom-antifraud' ),
            esc_html__( 'Plugin dependency check', 'ironphantom-antifraud' ),
            array( 'back_link' => true )
        );
    }

    if ( get_option(IRONPHANTOM_OPT_APIKEY,  null) === null ) add_option(IRONPHANTOM_OPT_APIKEY,  '');
    if ( get_option(IRONPHANTOM_OPT_ENABLED, null) === null ) add_option(IRONPHANTOM_OPT_ENABLED, 'no'); // yes/no
    if ( get_option(IRONPHANTOM_OPT_DEBUG,   null) === null ) add_option(IRONPHANTOM_OPT_DEBUG,   'no'); // yes/no
    // registra anche l'ultima risposta HTTP con autoload disattivato
    if ( get_option('ironphantom_last_http', null) === null ) add_option('ironphantom_last_http', '', '', 'no');

    update_option('ironphantom_activation_modal', 'yes');    
     wp_redirect(admin_url());

}

register_uninstall_hook(__FILE__, 'ironphantom_on_uninstall');
function ironphantom_on_uninstall(){
    // Opzioni
    delete_option(IRONPHANTOM_OPT_APIKEY);
    delete_option(IRONPHANTOM_OPT_ENABLED);
    delete_option(IRONPHANTOM_OPT_DEBUG);
    delete_option('ironphantom_last_http'); // nuova: pulizia debug

    // Meta ordini (schema classico)
    if ( function_exists('delete_post_meta_by_key') ) {
        delete_post_meta_by_key('ironphantom_tx_id');
        delete_post_meta_by_key('ironphantom_risk_level');
        delete_post_meta_by_key('ironphantom_motivi');
        delete_post_meta_by_key('ironphantom_sent');
    }

    // Meta utente (flag post-login)
    delete_metadata('user', 0, 'ironphantom_appena_loggato', '', true);

    // (Opzionale) Pulizia meta anche su HPOS (wc_orders_meta)
    global $wpdb;
    $hpos_meta = $wpdb->prefix . 'wc_orders_meta';
    global $wpdb;

global $wpdb;


 update_option('ironphantom_activation_modal', 'no'); 

// HPOS table name
$hpos_meta = $wpdb->prefix . 'wc_orders_meta';

// Check if the table exists
if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $hpos_meta ) ) === $hpos_meta ) {

    // Meta keys to delete
    $keys = array(
        'ironphantom_tx_id',
        'ironphantom_risk_level',
        'ironphantom_motivi',
        'ironphantom_sent',
    );

    // Build placeholders for each key
    $placeholders = implode( ',', array_fill( 0, count( $keys ), '%s' ) );

    // Escape table name (cannot use placeholders for table names)
    $table = esc_sql( $hpos_meta );

    // Build prepared SQL statement
    $sql = "DELETE FROM `$table` WHERE meta_key IN ($placeholders)";

    // Execute query with prepared statement (expand array with ...)
    $wpdb->query( $wpdb->prepare( $sql, ...$keys ) );
}

}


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
add_action('init', function(){ ironphantom_log_debug("🚀 Plugin IronPhantom caricato (init)."); });


// ====== Impostazioni WooCommerce (manteniamo tua area Generali) ======
add_filter('woocommerce_get_settings_general', 'ironphantom_add_api_key_field');
function ironphantom_add_api_key_field( $settings ) {
    try {
        $settings[] = array(
            'name' => 'IronPhantom Antifraud',
            'type' => 'title',
            'id'   => 'ironphantom_section_title',
            'desc' => 'Invia dati a IronPhantom/MGFirewallAI <strong>solo se abiliti il consenso</strong>.'
        );

        // Consenso
        $settings[] = array(
            'name' => 'Abilita invio dati (consenso)',
            'id'   => IRONPHANTOM_OPT_ENABLED,
            'type' => 'checkbox',
            'desc' => 'Acconsento all\'invio dei dati necessari a IronPhantom per l\'analisi antifrode.',
        );

        // API Key
        $settings[] = array(
            'name'     => 'IronPhantom API Key',
            'desc_tip' => 'Chiave API fornita da MGFirewallAI.',
            'id'       => IRONPHANTOM_OPT_APIKEY,
            'type'     => 'text',
            'css'      => 'min-width:300px;',
            'desc'     => 'Inserisci la tua API Key per attivare il sistema antifrode IronPhantom. '
                           . 'Non ne hai una? Scrivi a <a href="mailto:security@redflagai.tech">security@redflagai.tech</a>.',
        );

        // Debug
        $settings[] = array(
            'name' => 'Abilita log diagnostici',
            'id'   => IRONPHANTOM_OPT_DEBUG,
            'type' => 'checkbox',
            'desc' => 'Scrive log anonimizzati (sconsigliato in produzione).',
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
// 1️⃣ Enqueue blank handles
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



    $show_modal = get_option( 'ironphantom_activation_modal' );

   if ( $show_modal === 'no' ) {
add_action( 'wp_enqueue_scripts', 'ironphantom_enqueue_toast_assets' );
   }

//Load Front End JS
function iron_phn_enqueue_scripts() {
    // Use WordPress's built-in jQuery
    wp_enqueue_script('jquery');

    // Enqueue your custom JS
       wp_enqueue_script(
        'iron_phn_modaljs', // Handle
        plugin_dir_url(__FILE__) . 'assets/modal.js', // Path to your JS file
        array('jquery'), // Dependencies
        '1.0.0',
        true // Load in footer
    );

  wp_enqueue_style(
    'iron_phn_styles',                             // Handle
    plugin_dir_url(__FILE__) . 'assets/css/styles.css', // Source
    array(),                                       // Dependencies
    '1.0',                                         // Version
    'all'                                          // Media
);


    // Pass Ajax URL & nonce
    wp_localize_script('iron_phn_modal_js', 'ironPhnData', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('iron_phantom_nonce')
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


add_action('wp_footer', function(){
    if (!is_user_logged_in() || !ironphantom_opt_enabled()) return;

    $user = wp_get_current_user();
    $user_id = $user->ID;

    $just_logged_in = get_user_meta($user_id, 'ironphantom_appena_loggato', true);
    if (empty($just_logged_in)) return;
    delete_user_meta($user_id, 'ironphantom_appena_loggato');

    $email = sanitize_email($user->user_email);
    $ip    = ironphantom_client_ip();
    $url   = home_url( isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '/' );

    $payload = array('email'=>$email,'ip'=>$ip,'password'=>'','url'=>$url);
    $response = wp_remote_post('https://redflagai.tech/api/verify-login', array(
        'headers' => array('Content-Type'=>'application/json'),
        'body'    => wp_json_encode($payload),
        'timeout' => 8,
        'sslverify' => true,
    ));
    if (is_wp_error($response)) { ironphantom_log_debug('verify-login WP_Error: '.$response->get_error_message()); return; }
    $body = json_decode( wp_remote_retrieve_body($response), true );
    if (json_last_error() !== JSON_ERROR_NONE) { ironphantom_log_debug('verify-login JSON error'); return; }

    // Only output HTML if needed
    if (!empty($body['motivi']) && is_array($body['motivi'])) : ?>
        <div id="ironphantom-toast" style="display:none;opacity:0;position:fixed;bottom:30px;right:30px;background:#121212;color:#ffffff;padding:16px;border-radius:12px;box-shadow:0 0 15px rgba(0,0,0,0.5);z-index:9999;max-width:360px;font-family:sans-serif;border:1px solid #2c2c2c;">
            <strong style="color:#ff6b6b;">🛡️ IRONPHANTOM</strong><br>
            🔎 AI security check in progress..
            <div style="margin-top:8px; width:100%; height:6px; background:#333; border-radius:4px;">
                <div style="width:100%; height:100%; background:#007BFF; animation:progressBar 6s linear;"></div>
            </div>
        </div>
    <?php endif;
});
