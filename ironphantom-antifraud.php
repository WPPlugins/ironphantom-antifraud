<?php
/**
 * Plugin Name: IronPhantom Antifraud
 * Plugin URI: https://redflagai.tech/
 * Description: Integrazione antifrode con MGFirewallAI per WooCommerce.
 * Version: 1.1.1
 * Author: IronPhantom Team
 * Author URI: https://redflagai.tech
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: ironphantom-antifraud
 */


if ( ! defined('ABSPATH') ) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'inc/ajax-identity.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/ajax-sensor-toggle.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/ajax-upgrade.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/ajax-pro-trial.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/trial-status.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/ajax-manual-api-key.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/order-risk-metabox.php';


//  _                       _
// (_)_ __ ___  _ __  _ __| |__   __ _ _ __ | |_ ___  _ __ ___
// | | '__/ _ \| '_ \| '_ \ '_ \ / _` | '_ \| __/ _ \| '_ ` _ \
// | | | | (_) | | | | |_) | | | | (_| | | | | || (_) | | | | | |
// |_|_|  \___/|_| |_| .__/|_| |_|\__,_|_| |_|\__\___/|_| |_| |_|
//                   |_|


define('IRONPHANTOM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('IRONPHANTOM_PLUGIN_Path', plugin_dir_path(__FILE__));


//Initialize Files
include_once IRONPHANTOM_PLUGIN_Path. 'init/modal-files.php';


// Privacy: testo suggerito nella pagina "Privacy" (Impostazioni → Privacy)
add_action( 'admin_init', function () {
    if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
        return;
    }

    // Costruiamo l'HTML senza heredoc, con escaping appropriato
    $privacy_url = esc_url( 'https://redflagai.tech/privacy-policy' );
    $terms_url   = esc_url( 'https://redflagai.tech/terms' );

    $content  = '<p><strong>' . esc_html__( 'IronPhantom Antifraud', 'ironphantom-antifraud' ) . '</strong> ';
    $content .= sprintf(
        wp_kses(
            /* translators: %s: domain name redflagai.tech */
            __( 'sends data to %s only when explicitly enabled (opt-in) in the plugin settings.', 'ironphantom-antifraud' ),
            array(
                'code' => array(),
            )
        ),
        '<code>redflagai.tech</code>'
    );
    $content .= ' ' . esc_html__( 'The plugin may transmit: customer billing email, public IP address, order ID/amount, timestamp, and technical metadata strictly required for fraud analysis (e.g. user agent).', 'ironphantom-antifraud' );
    $content .= ' ' . sprintf(
        wp_kses(
            /* translators: %1$s: privacy policy URL, %2$s: terms URL */
            __( 'For details, see our <a href="%1$s" target="_blank" rel="noreferrer noopener">Privacy Policy</a> and <a href="%2$s" target="_blank" rel="noreferrer noopener">Terms</a>.', 'ironphantom-antifraud' ),
            array(
                'a' => array(
                    'href'   => array(),
                    'target' => array(),
                    'rel'    => array(),
                ),
            )
        ),
        $privacy_url,
        $terms_url
    );

    $content .= '</p>';

    // Sanitize l'HTML consentito nella pagina Privacy
    $content = wp_kses_post( $content );

    wp_add_privacy_policy_content(
        esc_html__( 'IronPhantom Antifraud', 'ironphantom-antifraud' ),
        $content
    );
} );

// ====== Costanti opzioni ======
define('IRONPHANTOM_OPT_APIKEY',  'ironphantom_api_key');
define('IRONPHANTOM_OPT_ENABLED', 'ironphantom_enabled'); // consenso
define('IRONPHANTOM_OPT_DEBUG',   'ironphantom_debug');   // toggle log
define('IRONPHANTOM_OPT_SENSOR_ENABLED', 'ironphantom_sensor_enabled'); // sensore comportamentale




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
    if ( get_option( IRONPHANTOM_OPT_SENSOR_ENABLED, null ) === null ) add_option( IRONPHANTOM_OPT_SENSOR_ENABLED, '0' );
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




// ====== Logger ======
if ( ! function_exists('ironphantom_log_debug') ) {
    function ironphantom_log_debug( $message ) {
        if ( ! ironphantom_opt_debug() ) {
            return;
        }

        $message = is_scalar($message) ? sanitize_text_field((string) $message) : 'Invalid log message';

        if ( function_exists('wc_get_logger') ) {
            wc_get_logger()->debug(
                '[IronPhantom] ' . $message,
                array( 'source' => 'ironphantom-antifraud' )
            );
        }
    }
}

// ====== Impostazioni WooCommerce ======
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

        // 🔥 MODIFICA: Prepariamo la chiave mascherata per la visualizzazione
        $actual_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
        $display_key = '';
        if ( ! empty( $actual_key ) ) {
            // Se la chiave è lunga, mostriamo solo 4 caratteri e asterischi
            $display_key = substr($actual_key, 0, 4) . '****************' . substr($actual_key, -4);
        }
        // API Key - display only, do not overwrite the real saved key.
        $settings[] = array(
            'name'              => 'IronPhantom API Key',
            'desc_tip'          => 'API key provided by MGFirewallAI. Stored securely and masked for display.',
            'id'                => 'ironphantom_api_key_display',
            'type'              => 'text',
            'css'               => 'min-width:300px;',
            'value'             => $display_key,
            'custom_attributes' => array(
                'readonly' => 'readonly',
            ),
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

        // 🔥 MODIFICA LOGICA SALVATAGGIO API KEY
        $api_input = isset( $_POST[ IRONPHANTOM_OPT_APIKEY ] )
            ? sanitize_text_field( wp_unslash( $_POST[ IRONPHANTOM_OPT_APIKEY ] ) )
            : '';

        // Se l'input NON contiene gli asterischi, significa che l'utente ha inserito una NUOVA chiave
        if ( ! empty( $api_input ) && strpos( $api_input, '****************' ) === false ) {
            if ( ! empty( $api_input ) && strlen( $api_input ) < 20 ) {
                ironphantom_log_debug( '⚠️ API Key corta (<20).' );
            }
            update_option( IRONPHANTOM_OPT_APIKEY, $api_input );
        }
        // Se contiene gli asterischi, NON facciamo nulla (manteniamo la chiave vera già nel DB)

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
            /*
             * Checkout insight fields calculated by MGFirewallAI backend.
             * These values are used by the WooCommerce metabox.
             */
            if ( isset($decoded['checkout_review_score']) ) {
                $order_data->update_meta_data(
                    'ironphantom_checkout_review_score',
                    sanitize_text_field($decoded['checkout_review_score'])
                );
            }

            if ( isset($decoded['card_testing_likelihood']) ) {
                $order_data->update_meta_data(
                    'ironphantom_card_testing_likelihood',
                    sanitize_text_field($decoded['card_testing_likelihood'])
                );
            }

            if ( isset($decoded['card_testing_pattern']) && !is_null($decoded['card_testing_pattern']) ) {
                $order_data->update_meta_data(
                    'ironphantom_card_testing_pattern',
                    sanitize_text_field($decoded['card_testing_pattern'])
                );
            }

            if ( isset($decoded['recent_attempts_count']) ) {
                $order_data->update_meta_data(
                    'ironphantom_recent_attempts_count',
                    absint($decoded['recent_attempts_count'])
                );
            }

            if ( isset($decoded['pattern_window_minutes']) ) {
                $order_data->update_meta_data(
                    'ironphantom_pattern_window_minutes',
                    absint($decoded['pattern_window_minutes'])
                );
            }

            if ( isset($decoded['checkout_recommendation']) ) {
                $order_data->update_meta_data(
                    'ironphantom_checkout_recommendation',
                    sanitize_text_field($decoded['checkout_recommendation'])
                );
            }

            /*
             * Optional legacy compatibility.
             */
            if ( isset($decoded['fraud_probability']) ) {
                $order_data->update_meta_data(
                    'ironphantom_fraud_probability',
                    sanitize_text_field($decoded['fraud_probability'])
                );
            }

            $order_data->update_meta_data('ironphantom_sent', 1);
            $order_data->save();
            ironphantom_log_debug("💾 Meta antifrode + checkout insight salvati e ordine segnato come inviato.");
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
        'ajaxurl'              => admin_url('admin-ajax.php'),
        'nonce'                => wp_create_nonce('iron_phantom_nonce_action'), // must match backend
        'manual_api_key_nonce' => wp_create_nonce('ironphantom_verify_manual_api_key'),
    ));
}


        add_action('admin_enqueue_scripts', 'iron_phn_enqueue_scripts'); // admin page

        // add_action( 'admin_footer', 'iron_phn_show_activation_modal' ); // Disabled: wizard is rendered directly by dashboard page.


function iron_phn_show_activation_modal() {

    // Show the wizard only inside the IronPhantom dashboard page.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page check, no data is modified.
    $ironphantom_current_page = isset( $_GET["page"] ) ? sanitize_key( wp_unslash( $_GET["page"] ) ) : "";

    if ( "ironphantom-dashboard" !== $ironphantom_current_page ) {
        return;
    }

    // Show the wizard only if activation is still pending.
    $show_modal = get_option( 'ironphantom_activation_modal' );

    if ( $show_modal !== 'yes' ) {
        return;
    }

    // If the API key already exists, IronPhantom is already configured.
    $api_key = get_option( 'ironphantom_api_key', '' );

    if ( ! empty( $api_key ) ) {
        return;
    }

    $modal_path = plugin_dir_path( __FILE__ ) . 'inc/modal.php';

    if ( file_exists( $modal_path ) ) {
        include $modal_path;
    }
}


add_action( 'admin_init', 'ironphantom_redirect_after_activation' );

function ironphantom_redirect_after_activation() {

    // Avoid redirect during AJAX or cron requests.
    if ( wp_doing_ajax() || wp_doing_cron() ) {
        return;
    }

    // If merchant clicked Exit, allow them to leave the wizard.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce value is sanitized and verified before updating the wizard exit option.
    $ironphantom_exit_wizard = isset( $_GET["ironphantom_exit_wizard"] ) ? sanitize_key( wp_unslash( $_GET["ironphantom_exit_wizard"] ) ) : "";

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce value is sanitized and verified before updating the wizard exit option.
    $ironphantom_exit_nonce = isset( $_GET["ironphantom_exit_nonce"] ) ? sanitize_text_field( wp_unslash( $_GET["ironphantom_exit_nonce"] ) ) : "";

    if ( "1" === $ironphantom_exit_wizard ) {
        if ( ! wp_verify_nonce( $ironphantom_exit_nonce, "ironphantom_exit_wizard" ) ) {
            return;
        }

        update_option( "ironphantom_wizard_exit", "yes" );
        return;
    }

    // If merchant already exited the wizard manually, do not force redirect anymore.
    if ( get_option( 'ironphantom_wizard_exit' ) === 'yes' ) {
        return;
    }

    // Redirect only if the wizard is pending.
    if ( get_option( 'ironphantom_activation_modal' ) !== 'yes' ) {
        return;
    }

    // Do not redirect if we are already inside the IronPhantom dashboard.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page check, no data is modified.
    $ironphantom_current_page = isset( $_GET["page"] ) ? sanitize_key( wp_unslash( $_GET["page"] ) ) : "";

    if ( "ironphantom-dashboard" === $ironphantom_current_page ) {
        return;
    }

    wp_safe_redirect( admin_url( 'admin.php?page=ironphantom-dashboard' ) );
    exit;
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

    // carica solo nelle pagine IronPhantom
    if ( strpos($hook, 'ironphantom') === false ) {
        return;
    }

    $api_key    = get_option( 'ironphantom_api_key', '' );
    $is_enabled = get_option( 'ironphantom_enabled', 'no' );

    /*
     * If IronPhantom is not configured yet, do not load dashboard assets.
     * The setup wizard has its own CSS and must stay WordPress-style.
     */
    if ( empty( $api_key ) || $is_enabled !== 'yes' ) {
        return;
    }

    // scegli qui il tema
    $theme = 'bordeaux';

    wp_enqueue_style(
        'ip-base',
        plugin_dir_url(__FILE__) . 'assets/css/ironphantom-dashboard-base.css',
        [],
        filemtime(plugin_dir_path(__FILE__) . 'assets/css/ironphantom-dashboard-base.css')
    );

    wp_enqueue_style(
        'ip-theme',
        plugin_dir_url(__FILE__) . "assets/css/ironphantom-theme-{$theme}.css",
        ['ip-base'],
        filemtime(plugin_dir_path(__FILE__) . "assets/css/ironphantom-theme-{$theme}.css")
    );

    wp_enqueue_script(
        'ironphantom-dashboard-js',
        plugin_dir_url(__FILE__) . 'assets/ironphantom-dashboard.js',
        [],
        filemtime(plugin_dir_path(__FILE__) . 'assets/ironphantom-dashboard.js'),
        true
    );

    /**
     * Resolve current SaaS mode for the dashboard JS.
     *
     * This prevents frontend cards from falling back to "free"
     * after the backend has already promoted the merchant to Pro.
     */
    $ironphantom_current_mode = function_exists( 'ironphantom_get_remote_mode' )
        ? ironphantom_get_remote_mode()
        : get_option( 'ironphantom_cached_mode', 'free' );

    if ( ! in_array( $ironphantom_current_mode, array( 'free', 'pro' ), true ) ) {
        $ironphantom_current_mode = 'free';
    }

    wp_localize_script('ironphantom-dashboard-js', 'IronPhantomDashboard', [
        'ajaxurl'   => admin_url('admin-ajax.php'),
        'admin_url' => admin_url(),
        'nonce'     => wp_create_nonce('ironphantom_dashboard_nonce'),
        'mode'      => $ironphantom_current_mode,
    ]);

    wp_localize_script(
        'ironphantom-dashboard-js',
        'ironphantomUpgrade',
        array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'ironphantom_dashboard_nonce' ),
        )
    );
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
    // LOCALIZE — i18n (ESISTENTE)
    // =========================
    wp_localize_script(
        'ironphantom-cerebrusx-js',
        'CerebrusXI18n',
        [
            'monitoring_alert' => __( 'Monitoring Alert', 'ironphantom-antifraud' ),
            'new_user'         => __( 'New user', 'ironphantom-antifraud' ),
            'orders'           => __( 'orders', 'ironphantom-antifraud' ),
            'no_behavior'      => __( 'No behavioral analysis available', 'ironphantom-antifraud' ),
            'manual_verify'    => __( 'Manual verification recommended', 'ironphantom-antifraud' ),
            'upgrade_pro'      => __( 'Upgrade to PRO for advanced analysis', 'ironphantom-antifraud' ),
        ]
    );

    // =====================================================
    // CSS — IDENTITY VERIFICATION (NUOVO)
    // =====================================================
    wp_enqueue_style(
        'ironphantom-identity-css',
        plugin_dir_url(__FILE__) . 'assets/css/ironphantom-identity.css',
        [],
        filemtime(
            plugin_dir_path(__FILE__) . 'assets/css/ironphantom-identity.css'
        )
    );

    // =====================================================
    // JS — IDENTITY VERIFICATION (NUOVO)
    // =====================================================
    wp_enqueue_script(
        'ironphantom-identity-js',
        plugin_dir_url(__FILE__) . 'assets/ironphantom-identity.js',
        [],
        filemtime(
            plugin_dir_path(__FILE__) . 'assets/ironphantom-identity.js'
        ),
        true
    );
    // =====================================================
    // LOCALIZE — IDENTITY DASHBOARD CONTEXT
    // =====================================================
    wp_localize_script(
         'ironphantom-identity-js',
         'IronPhantomDashboard',
         [
             'ajaxurl'   => admin_url('admin-ajax.php'),
             'nonce'     => wp_create_nonce('ironphantom_dashboard_nonce'),
             'mode'      => function_exists('ironphantom_get_remote_mode')
                 ? ironphantom_get_remote_mode()
                 : get_option( 'ironphantom_cached_mode', 'free' ),
             'admin_url' => admin_url(),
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
        ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'ironphantom_dashboard_nonce')
    ) {
        ironphantom_log_debug('[TX-AJAX 03] NONCE INVALID OR MISSING');
        wp_send_json_error('Invalid nonce');
    }
    ironphantom_log_debug('[TX-AJAX 03] nonce OK');

    // 🔑 API key
    $api_key = sanitize_text_field(get_option(IRONPHANTOM_OPT_APIKEY, ''));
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
        ironphantom_log_debug('[TX-AJAX 06] wp_remote_get ERROR: ' . sanitize_text_field($response->get_error_message()));
        wp_send_json_error('Backend unreachable');
    }

    $http_code = wp_remote_retrieve_response_code($response);
    ironphantom_log_debug('[TX-AJAX 06] Backend HTTP CODE: ' . absint($http_code));

    $body = wp_remote_retrieve_body($response);

    $data = json_decode($body, true);
    if ( json_last_error() !== JSON_ERROR_NONE ) {
        ironphantom_log_debug('[TX-AJAX 08] JSON decode error: ' . sanitize_text_field(json_last_error_msg()));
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
            '[TX-AJAX 11] TX #' . absint($i) .
            ' tx_id=' . sanitize_text_field($tx['tx_id'] ?? 'n/a') .
            ' action=' . sanitize_text_field($tx['action'] ?? 'n/a')
        );

        $action = $tx['action'] ?? 'allow';
        $action = sanitize_text_field($action);

        $level = $action === 'alert'
            ? 'high'
            : ($action === 'monitor'
                ? 'medium'
                : 'low');

        $mapped[] = [
            'tx_id'     => isset($tx['tx_id']) ? sanitize_text_field($tx['tx_id']) : '—',
            'order_id'  => isset($tx['order_id']) ? sanitize_text_field($tx['order_id']) : null,
            'timestamp' => isset($tx['timestamp']) ? sanitize_text_field($tx['timestamp']) : null,

            'user_id' => isset($tx['user_id']) && $tx['user_id'] !== ''
                     ? sanitize_text_field($tx['user_id'])
                     : '—',


            'ip' => isset($tx['ip']) && $tx['ip'] !== ''
                ? sanitize_text_field($tx['ip'])
                : '—',

            'amount' => isset($tx['amount']) && $tx['amount'] !== null
                ? number_format((float)$tx['amount'], 2)
                : '—',

            'motivi'  => $tx['motivi'] ?? [],
            'reasons' => $tx['motivi'] ?? [],

            'status' => strtoupper($action),
            'level'  => $level,

            'ip_risk_level' => isset($tx['ip_status']) ? sanitize_text_field($tx['ip_status']) : $level,

            // =====================================
            // ✅ IDENTITY / DECISION (NUOVI CAMPI)
            // =====================================
            'decision'        => isset($tx['decision']) ? sanitize_text_field($tx['decision']) : null,
            'identity_status' => isset($tx['identity_status']) ? sanitize_text_field($tx['identity_status']) : 'NONE',
            // email cliente → NECESSARIA per il bottone
            'customer_email' => isset($tx['customer_email'])
                ? sanitize_email($tx['customer_email'])
                : (isset($tx['email'])
                    ? sanitize_email($tx['email'])
                    : ''),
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
        ! wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['nonce'])),
            'ironphantom_dashboard_nonce'
        )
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

    $response = wp_remote_get(esc_url_raw($endpoint), [
        'headers' => [
            'X-API-Key' => sanitize_text_field($api_key),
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

    /**
     * Resolve current SaaS mode locally.
     *
     * The /api/dashboard/alerts endpoint can return monitoring defaults.
     * The WordPress dashboard must use the mode resolved by the plugin.
     */
    $mode = function_exists( 'ironphantom_get_remote_mode' )
        ? ironphantom_get_remote_mode()
        : get_option( 'ironphantom_cached_mode', 'free' );

    if ( ! in_array( $mode, array( 'free', 'pro' ), true ) ) {
        $mode = 'free';
    }

    // Force correct dashboard mode into the AJAX payload.
    $body['mode'] = $mode;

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
        ! wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['nonce'])),
            'ironphantom_dashboard_nonce'
        )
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

    $response = wp_remote_get(esc_url_raw($endpoint), [
        'headers' => [
            'X-API-Key' => sanitize_text_field($api_key),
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
        ! wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['nonce'])),
            'ironphantom_dashboard_nonce'
        )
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

    // FIX: inoltra al backend se questa chiamata può consumare il toast
    $consume_toast = isset($_POST['consume_toast'])
        ? sanitize_text_field(wp_unslash($_POST['consume_toast']))
        : '0';

    $response = wp_remote_post(esc_url_raw($endpoint), [
        'headers' => [
            'X-API-Key'    => sanitize_text_field($api_key),
            'Accept'       => 'application/json',
            'Content-Type' => 'application/x-www-form-urlencoded',
        ],
        'body' => [
            'consume_toast' => $consume_toast,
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

    // Mai wp_send_json_error → il JS non lo gestisce
    if ( ! is_array($body) || ! isset($body['data']) ) {
        wp_send_json_success([
            'fire' => false
        ]);
    }

    wp_send_json_success($body['data']);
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
        ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_error('Invalid nonce');
    }

    // 🔑 API key
    $api_key = sanitize_text_field(get_option(IRONPHANTOM_OPT_APIKEY, ''));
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
            'site'    => esc_url_raw(get_site_url()),
            'user_id' => absint(get_current_user_id()),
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
        'multiple_payment_attempts' => isset($body['multiple_payment_attempts'])
            ? sanitize_text_field($body['multiple_payment_attempts'])
            : 'Monitoring',
        'possible_card_testing'     => isset($body['possible_card_testing'])
            ? sanitize_text_field($body['possible_card_testing'])
            : 'Not detected',
        'ghost_orders_pattern'      => isset($body['ghost_orders_pattern'])
            ? sanitize_text_field($body['ghost_orders_pattern'])
            : 'None',
        'current_focus'             => isset($body['current_focus'])
            ? sanitize_text_field($body['current_focus'])
            : 'Bot activity monitoring',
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
        ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_error('Invalid nonce');
    }

    // 📌 TX ID
    $tx_id = isset($_POST['tx_id']) ? sanitize_text_field(wp_unslash($_POST['tx_id'])) : '';
    if ( empty($tx_id) ) {
        wp_send_json_error('Missing tx_id');
    }

    // 🔑 API key salvata nel plugin (come fai già)
    $api_key = sanitize_text_field(get_option(IRONPHANTOM_OPT_APIKEY, ''));
    if ( empty($api_key) ) {
        wp_send_json_error('API key missing');
    }

    // ✅ ENDPOINT MGFirewall
    $endpoint = 'https://redflagai.tech/api/alerts/' . rawurlencode($tx_id) . '/dismiss';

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

    $code = absint(wp_remote_retrieve_response_code($response));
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
        ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'ironphantom_dashboard_nonce')
    ) {
        wp_send_json_error('Invalid nonce');
    }

    // 🔑 API key
    $api_key = sanitize_text_field(get_option(IRONPHANTOM_OPT_APIKEY, ''));
    if ( empty($api_key) ) {
        wp_send_json_error('API key missing');
    }

    // 🔗 ENDPOINT FLASK (Cerebrus-X status)
    $endpoint = 'https://redflagai.tech/api/dashboard/cerebrusx/status';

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

    if ( ! is_array($body) || empty($body['ok']) || empty($body['cerebrusx']) ) {
        wp_send_json_error('Invalid backend response');
    }

    // ✅ SOLO la sezione utile alla card
    $cerebrusx = is_array($body['cerebrusx'])
        ? map_deep($body['cerebrusx'], 'sanitize_text_field')
        : sanitize_text_field($body['cerebrusx']);

    wp_send_json_success($cerebrusx);
}


// =================================================
// IronPhantom SaaS — Remote MODE Resolver (PHP)
// =================================================
function ironphantom_get_remote_mode() {

    /**
     * Persistent fallback:
     * keeps the last valid mode to avoid UI flicker on reload.
     */
    $last_known_mode = get_option( 'ironphantom_cached_mode', 'free' );

    if ( ! in_array( $last_known_mode, array( 'free', 'pro' ), true ) ) {
        $last_known_mode = 'free';
    }

    // Solo admin.
    if ( ! current_user_can( 'manage_options' ) ) {
        return $last_known_mode;
    }

    /**
     * API key must be resolved BEFORE transient.
     *
     * Important:
     * The transient must be unique per API key, otherwise switching
     * from a Pro key to a Free key can keep showing Pro.
     */
    $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );

    if ( empty( $api_key ) ) {
        update_option( 'ironphantom_cached_mode', 'free' );
        return 'free';
    }

    // Cache separata per ogni API key.
    $transient_key = 'ironphantom_remote_mode_status_' . md5( $api_key );

    $cached_mode = get_transient( $transient_key );

    if ( false !== $cached_mode && in_array( $cached_mode, array( 'free', 'pro' ), true ) ) {
        update_option( 'ironphantom_cached_mode', $cached_mode );
        return $cached_mode;
    }

    $endpoint = 'https://redflagai.tech/api/cerebrusx/status';

    $response = wp_remote_post(
        $endpoint,
        array(
            'headers' => array(
                'X-API-Key'  => $api_key,
                'Accept'     => 'application/json',
                'User-Agent' => 'IronPhantom/1.0; ' . home_url(),
            ),
            'timeout'   => 5,
            'sslverify' => true,
        )
    );

    // In caso di errore temporaneo, non forzare Free.
    if ( is_wp_error( $response ) ) {
        return $last_known_mode;
    }

    if ( wp_remote_retrieve_response_code( $response ) !== 200 ) {
        return $last_known_mode;
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( ! is_array( $body ) ) {
        return $last_known_mode;
    }

    $mode = ( isset( $body['data']['mode'] ) && 'pro' === $body['data']['mode'] )
        ? 'pro'
        : 'free';

    // Cache breve per questa specifica API key.
    set_transient( $transient_key, $mode, 60 );

    // Ultimo mode valido globale, usato solo come fallback.
    update_option( 'ironphantom_cached_mode', $mode );

    return $mode;
}

/**
 * ===============================================================
 *  IRONPHANTOM – PRO RISK ENFORCEMENT (Checkout Hook)
 * ===============================================================
 *
 *  Hook: woocommerce_checkout_order_processed
 *
 *  Questo modulo intercetta la creazione dell’ordine WooCommerce
 *  e invia i dati al backend IronPhantom SaaS per applicare
 *  la matrice decisionale antifrode.
 *
 *  Modalità:
 *   - FREE → Solo rilevamento (mai blocca transazioni)
 *   - PRO  → Enforcement attivo:
 *       • ALLOW
 *       • BLOCK
 *       • REQUIRE_IDENTITY (verifica documentale / step-up)
 *
 *  Funzioni principali:
 *   - Riduzione chargeback
 *   - Blocco transazioni ad alto rischio
 *   - Escalation verifica per prodotti regolamentati
 *   - Fail-safe in caso di errore backend
 *
 *  Nota:
 *   Tutta la logica antifrode risiede nel backend MGFirewallAI.
 *   Il plugin agisce esclusivamente come enforcement layer.
 *
 * ===============================================================
 */

add_action('woocommerce_checkout_order_processed', 'ironphantom_risk_decision', 20, 3);

function ironphantom_risk_decision($order_id, $posted_data, $order) {

    // 🔑 API key
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if ( empty($api_key) ) {
        return;
    }

    // 🧠 Risk score (già salvato o fallback)
    $risk_score = floatval( get_post_meta($order_id, '_ironphantom_risk_score', true) );

    // 📦 Prodotti (lasciamo, anche se ora non usati)
    $products = [];

    foreach ( $order->get_items() as $item ) {
        $product_id = $item->get_product_id();

        $regulated = has_term('regulated', 'product_tag', $product_id);

        $products[] = [
            'product_id' => $product_id,
            'regulated'  => $regulated ? true : false,
        ];
    }

    // 🔗 Endpoint Risk Decision
    $endpoint = 'https://redflagai.tech/api/risk/decision';

    $response = wp_remote_post($endpoint, [
        'headers' => [
            'X-API-Key'    => $api_key,
            'Content-Type' => 'application/json',
        ],
        'body' => json_encode([
            'order_id'   => $order_id,
            'risk_score' => $risk_score,
            'products'   => $products,
        ]),
        'timeout'   => 15,
        'sslverify' => true,
    ]);

    if ( is_wp_error($response) ) {
        return;
    }

    $response_code = wp_remote_retrieve_response_code($response);
    if ( $response_code !== 200 ) {
        return;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    if (
        ! is_array($body) ||
        empty($body['status']) ||
        $body['status'] !== 'ok' ||
        empty($body['decision'])
    ) {
        return;
    }

    $decision = $body['decision'];

    // ==============================
    // SAVE DECISION (FASE 1)
    // ==============================

    update_post_meta(
        $order_id,
        '_ironphantom_decision',
        sanitize_text_field($decision)
    );

    update_post_meta(
        $order_id,
        '_ironphantom_risk_score_final',
        $risk_score
    );

}


// =====================================================
// IRONPHANTOM — FRONTEND BEHAVIORAL SENSOR LOADER
// -----------------------------------------------------
// Scopo:
//  Caricare il sensore comportamentale IronPhantom nel
//  frontend del sito WordPress.
//
// Il sensore JavaScript raccoglie segnali comportamentali
//  dell’utente (movimento mouse, velocità, fingerprint,
//  segnali bot) e li invia al backend CerebrusX / Kraken
//  per l’analisi antifrode.
//
// Architettura:
//  WordPress Plugin
//        ↓
//  Behavioral Sensor (JS)
//        ↓
//  Kraken / CerebrusX API
//        ↓
//  Decision Engine antifrode
//
// Sicurezza:
//  • Il sensore NON viene caricato nel backend WordPress
//  • Il sensore viene attivato solo se esiste una API key
//  • I parametri vengono passati tramite wp_localize_script
//
// Note:
//  • Il sensore è leggero e non blocca il rendering
//  • Tutta l'intelligenza antifrode vive nel backend
// =====================================================

add_action('wp_enqueue_scripts', 'ironphantom_enqueue_sensor');

function ironphantom_enqueue_sensor() {

    // Il sensore analizza solo il comportamento dei visitatori frontend
    if ( is_admin() ) {
        return;
    }

    // --------------------------------------------------
    // 🔑 RECUPERO API KEY DAL DATABASE
    // --------------------------------------------------

    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');

    if ( empty($api_key) ) {
        return;
    }

    // --------------------------------------------------
    // 🟢 TOGGLE SENSOR ENABLED
    // --------------------------------------------------

    $sensor_enabled = get_option( IRONPHANTOM_OPT_SENSOR_ENABLED, '0' );
    if ( '1' !== $sensor_enabled ) {
        return;
    }

    // --------------------------------------------------
    // 📁 PERCORSO FILE SENSOR
    // --------------------------------------------------

    $script_url = plugin_dir_url(__FILE__) . 'assets/ironphantom-behavioral-sensor.js';

    // --------------------------------------------------
    // 🧠 ENQUEUE SCRIPT
    // --------------------------------------------------

    wp_enqueue_script(
        'ironphantom-behavioral-sensor',
        $script_url,
        array(),
        '1.9',
        true
    );

    // --------------------------------------------------
    // 🔗 CONFIG PASSATA AL JS
    // --------------------------------------------------

    $params = array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('ironphantom_sensor_nonce'),
    );

    wp_localize_script(
        'ironphantom-behavioral-sensor',
        'ip_sensor_params',
        $params
    );
}

// =====================================================
// SENSOR AJAX HANDLER (CON LOG STRATEGICI)
// =====================================================

/**
 * SENSOR AJAX HANDLER - Versione Stealth & Blindata
 *
 * Riceve segnali comportamentali dal sensore frontend IronPhantom,
 * valida il nonce, applica rate limiting locale, ricostruisce
 *
 * Sicurezza:
 * - Solo richieste POST
 * - Nonce verification
 * - Rate limiting per IP
 * - Payload size check
 * - Sanitizzazione input
 * - JSON decode con fallback sicuro
 *
 */

add_action('wp_ajax_nopriv_ironphantom_behavioral_signal', 'ironphantom_behavioral_signal');
add_action('wp_ajax_ironphantom_behavioral_signal', 'ironphantom_behavioral_signal');

function ironphantom_behavioral_signal() {

    /**
     * Feature flag: il sensore deve essere esplicitamente
     * attivato dal merchant. Di default resta disabilitato.
     */
    $sensor_enabled = get_option( IRONPHANTOM_OPT_SENSOR_ENABLED, '0' );
    if ( '1' !== $sensor_enabled ) {
        wp_send_json_error( array( 'reason' => 'sensor_disabled' ), 403 );
        return;
    }

    /**
     * Accettiamo solo POST.
     */
    $request_method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : '';
    if ($request_method !== 'POST') {
        wp_send_json_error('Method not allowed', 405);
        return;
    }

    /**
     * Verifica nonce.
     */
    $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (empty($nonce) || !wp_verify_nonce($nonce, 'ironphantom_sensor_nonce')) {
        wp_send_json_error('Invalid nonce', 403);
        return;
    }

    /**
     * API key obbligatoria.
     */
    $api_key = get_option(IRONPHANTOM_OPT_APIKEY, '');
    if (empty($api_key)) {
        wp_send_json_error('API key missing', 500);
        return;
    }

    /**
     * Estrazione campi dal sensore nuovo.
     */
    $event = isset($_POST['event']) ? sanitize_text_field(wp_unslash($_POST['event'])) : '';
    $fingerprint = isset($_POST['fingerprint']) ? sanitize_text_field(wp_unslash($_POST['fingerprint'])) : '';
    $raw_raw_data = isset($_POST['raw_data']) ? sanitize_textarea_field(wp_unslash($_POST['raw_data'])) : '';
    $raw_bot_hints = isset($_POST['bot_hints']) ? sanitize_textarea_field(wp_unslash($_POST['bot_hints'])) : '';
    $raw_metrics = isset($_POST['metrics']) ? sanitize_textarea_field(wp_unslash($_POST['metrics'])) : '';


    /**
     * Whitelist eventi consentiti.
     */
    $allowed_events = array('page_load', 'interaction', 'timer_check', 'headless_detected', 'exit_check');
    if (!in_array($event, $allowed_events, true)) {
        wp_send_json_error('Invalid event type', 400);
        return;
    }

    /**
     * Recupero IP client per rate limiting e payload.
     */
    $client_ip = ironphantom_client_ip();
    if (empty($client_ip)) {
        $client_ip = 'unknown';
    }

    /**
     * Rate limit specifico per IP + evento + fingerprint.
     */
    $fingerprint_fragment = !empty($fingerprint) ? substr(md5($fingerprint), 0, 12) : 'nofp';
    $rate_key = 'ironphantom_rate_' . md5($client_ip . '|' . $event . '|' . $fingerprint_fragment);
    $rate_limit = get_transient($rate_key);

    if ($rate_limit !== false && (int) $rate_limit >= 30) {
        wp_send_json_error('Too many requests', 429);
        return;
    }

    if ($rate_limit === false) {
        set_transient($rate_key, 1, HOUR_IN_SECONDS);
    } else {
        set_transient($rate_key, ((int) $rate_limit) + 1, HOUR_IN_SECONDS);
    }

    /**
     * Rate limit globale per IP.
     */
    $global_rate_key = 'ironphantom_rate_global_' . md5($client_ip);
    $global_rate_limit = get_transient($global_rate_key);

    if ($global_rate_limit !== false && (int) $global_rate_limit >= 120) {
        wp_send_json_error('Too many requests', 429);
        return;
    }

    if ($global_rate_limit === false) {
        set_transient($global_rate_key, 1, HOUR_IN_SECONDS);
    } else {
        set_transient($global_rate_key, ((int) $global_rate_limit) + 1, HOUR_IN_SECONDS);
    }

    /**
     * Fingerprint:
     * - exit_check può arrivare senza fingerprint
     * - gli altri eventi la richiedono
     */
    if ($event !== 'exit_check' && empty($fingerprint)) {
        wp_send_json_error('Invalid fingerprint', 400);
        return;
    }

    if (!empty($fingerprint)) {
        if (strlen($fingerprint) > 1000) {
            wp_send_json_error('Invalid fingerprint', 400);
            return;
        }

        if (!preg_match('/^[A-Za-z0-9\+\/\=\_\-]+$/', $fingerprint)) {
            wp_send_json_error('Invalid fingerprint', 400);
            return;
        }
    }

    /**
     * Limiti base sui campi JSON prima del decode.
     */
    if (strlen($raw_bot_hints) > 5000 || strlen($raw_raw_data) > 30000 || strlen($raw_metrics) > 5000) {
        wp_send_json_error('Payload too large', 413);
        return;
    }

    /**
     * Decode JSON.
     */
    $raw_data = array();
    $bot_hints = array();
    $metrics = array();

    if (!empty($raw_raw_data)) {
        $decoded_raw_data = json_decode($raw_raw_data, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_raw_data)) {
            $raw_data = $decoded_raw_data;
        }
    }

    if (!empty($raw_bot_hints)) {
        $decoded_bot_hints = json_decode($raw_bot_hints, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_bot_hints)) {
            $bot_hints = $decoded_bot_hints;
        }
    }

    if (!empty($raw_metrics)) {
        $decoded_metrics = json_decode($raw_metrics, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_metrics)) {
            $metrics = $decoded_metrics;
        }
    }

    /**
     * Validazione base struttura raw_data.
     */
    if (!empty($raw_data) && !is_array($raw_data)) {
        wp_send_json_error('Invalid raw_data', 400);
        return;
    }

    /**
     * Costruzione payload per il backend.
     * Manteniamo mitigate come cervello centrale.
     */
    $data = array(
        'event'       => $event,
        'fingerprint' => $fingerprint,
        'raw_data'    => $raw_data,
        'bot_hints'   => $bot_hints,
        'metrics'     => $metrics,
        'ip'          => $client_ip,
        'site'        => get_site_url(),
    );

    /**
     * Controllo dimensione payload finale.
     */
    $encoded_payload = wp_json_encode($data);
    $payload_size = is_string($encoded_payload) ? strlen($encoded_payload) : 0;

    if ($payload_size > 50000) {
        wp_send_json_error('Payload too large', 413);
        return;
    }

    $response = wp_remote_post(
        'https://redflagai.tech/api/cerebrusx/mitigate',
        array(
            'headers' => array(
                'Content-Type' => 'application/json',
                'X-API-Key'    => $api_key,
            ),
            'body'        => $encoded_payload,
            'timeout'     => 10,
            'sslverify'   => true,
            'redirection' => 0,
        )
    );

    if (is_wp_error($response)) {
        wp_send_json_error(array(
            'reason' => 'saas_connection_error',
            'message' => sanitize_text_field($response->get_error_message()),
        ), 502);
        return;
    }

    $http_code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);

    /**
     * Proviamo a ritornare al sensore un JSON utile, se il backend risponde JSON.
     * Altrimenti fallback compatibile.
     */
    $decoded_body = json_decode($body, true);

    if ($http_code >= 200 && $http_code < 300) {
        if (is_array($decoded_body)) {
            wp_send_json_success($decoded_body, 200);
            return;
        }

        wp_send_json_success(array(
            'status' => 'sent',
        ), 200);
        return;
    }

    wp_send_json_error(array(
        'reason' => 'saas_error',
        'http_code' => (int) $http_code,
        'body' => is_string($body) ? substr(wp_strip_all_tags($body), 0, 1000) : '',
    ), 502);
}
// chiamata al toast shop
$toast_path = IRONPHANTOM_PLUGIN_Path . 'inc/toast_universal.php';
if ( file_exists( $toast_path ) ) {
    include_once $toast_path;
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
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin page slug only for conditional loading, no state change.
    $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

    if ( $page !== '' && strpos( $page, 'ironphantom' ) !== false ) {
        $is_ironphantom_page = true;
    }

    // carica il toast SOLO se NON siamo in IronPhantom
    if ( ! $is_ironphantom_page ) {
        /*
         * Admin toast notification temporarily disabled for this release.
         * The file is kept in the plugin but not loaded until the notification logic is reviewed.
         */
        // require_once plugin_dir_path( __FILE__ ) . 'inc/toast-admin-notification.php';
    }
}

require_once plugin_dir_path(__FILE__) . 'inc/admin_toast_ping.php';
require_once plugin_dir_path(__FILE__) . 'inc/ironphantom-cerebrusx.php';

