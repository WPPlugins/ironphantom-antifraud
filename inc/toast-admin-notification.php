<?php
/**
 * IronPhantom – Admin Toast Notifications
 *
 * Mostra un toast intelligente nell’area admin:
 *  - Polling ogni X secondi (intervalMs)
 *  - Nessun trigger al semplice refresh o test manuale
 *  - Ogni installazione usa la propria API key (IRONPHANTOM_OPT_APIKEY)
 *  - Controlla anomalie gravi (fraud_probability >= 60 di default)
 *  - Bottone "Go to Dashboard" che porta alla console MGFirewallAI
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class IronPhantom_Admin_Toast_Notification {

    /**
     * Soglia minima di rischio per scatenare il toast.
     */
    const RISK_THRESHOLD = 60;

    /**
     * URL della dashboard MGFirewall / IronPhantom.
     */
    const DASHBOARD_URL = '';

    public function __construct() {
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_ironphantom_check_high_risk', [ $this, 'ajax_check_high_risk' ] );
    }

    /**
     * Carica CSS e JS su tutta l’area admin.
     */
    public function enqueue_assets( $hook ) {

        if ( empty( $hook ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( ! function_exists( 'ironphantom_opt_enabled' ) || ! ironphantom_opt_enabled() ) {
            return;
        }

        $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );
        if ( empty( $api_key ) ) {
            return;
        }

        wp_enqueue_style(
            'ironphantom-admin-toast',
            IRONPHANTOM_PLUGIN_URL . 'assets/css/toast-admin-notification.css',
            [],
            '7.0.8'
        );

        wp_enqueue_script(
            'ironphantom-admin-toast',
            IRONPHANTOM_PLUGIN_URL . 'assets/toast-admin-notification.js',
            [ 'jquery' ],
            '7.0.8',
            true
        );

        // ✅ CONFIG + I18N (FIX UNICO)
        wp_localize_script(
            'ironphantom-admin-toast',
            'ToastAdminNotificationConfig',
            [
                'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
                'nonce'         => wp_create_nonce( 'ironphantom_admin_toast_nonce' ),
                'intervalMs'    => 120000,
                'debug'         => false,
                'riskThreshold' => self::RISK_THRESHOLD,
                'dashboardUrl'  => admin_url( 'admin.php?page=ironphantom-dashboard' ),

                // 🌍 TESTI MULTILINGUA (WordPress-native, universale)
                'i18n' => [

                    // GENERICO
                    'title_detected' => __( 'Suspicious activity detected', 'ironphantom' ),
                    'order_risk'     => __( 'Order #%s shows %d risk indicator(s)', 'ironphantom' ),
                    'hint_verify'    => __( 'Manual verification of the customer is recommended', 'ironphantom' ),
                    'view_order'     => __( 'View order', 'ironphantom' ),

                    // SEGNALI
                    'flag_email'     => __( 'Email associated with known data breaches', 'ironphantom' ),
                    'flag_password'  => __( 'Password appears compromised', 'ironphantom' ),
                    'flag_ip'        => __( 'High-risk IP detected (VPN / Tor / Proxy)', 'ironphantom' ),
                ],
            ]
        );
    }

    /**
     * Endpoint AJAX chiamato dal JS.
     */
    public function ajax_check_high_risk() {

        check_ajax_referer( 'ironphantom_admin_toast_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ] );
        }

        if ( ! function_exists( 'ironphantom_opt_enabled' ) || ! ironphantom_opt_enabled() ) {
            wp_send_json_success( [ 'has_alert' => false ] );
        }

        $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );
        if ( empty( $api_key ) ) {
            wp_send_json_success( [ 'has_alert' => false ] );
        }

        $alerts = $this->get_latest_high_risk_transactions( $api_key );

        if ( ! empty( $alerts ) ) {
            wp_send_json_success(
                [
                    'has_alert'    => true,
                    'transactions' => $alerts,
                ]
            );
        }

        wp_send_json_success( [ 'has_alert' => false ] );
    }

    /**
     * Recupera le transazioni ad alto rischio dal backend MGFirewallAI.
     */
    protected function get_latest_high_risk_transactions( $api_key ) {

        $url = add_query_arg(
            [ 'min_risk' => self::RISK_THRESHOLD ],
            'https://redflagai.tech/api/alerts'
        );

        $response = wp_remote_get(
            $url,
            [
                'timeout' => 8,
                'headers' => [
                    'Accept'    => 'application/json',
                    'x-api-key' => $api_key,
                ],
            ]
        );

        if ( is_wp_error( $response ) ) {
            return [];
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );

        if ( $code !== 200 || empty( $body ) ) {
            return [];
        }

        $data = json_decode( $body, true );
        if ( ! is_array( $data ) ) {
            return [];
        }

        $plan = isset( $data['plan'] ) ? sanitize_text_field( $data['plan'] ) : 'free';
        $transactions = isset( $data['transactions'] ) ? $data['transactions'] : $data;

        $out = [];

        foreach ( $transactions as $tx ) {

            if ( ! is_array( $tx ) ) {
                continue;
            }

            $risk = isset( $tx['fraud_probability'] ) ? (float) $tx['fraud_probability'] : null;
            if ( $risk === null || $risk < self::RISK_THRESHOLD ) {
                continue;
            }

            // 🔒 campi ESISTENTI (immutati)
            $item = [
                'id'         => isset( $tx['tx_id'] ) ? sanitize_text_field( $tx['tx_id'] ) : '',
                'order_id'   => isset( $tx['order_id'] ) ? sanitize_text_field( $tx['order_id'] ) : '',
                'risk_score' => $risk,
                'reason'     => isset( $tx['motivi'] ) ? sanitize_text_field( $tx['motivi'] ) : '',
                'created_at' => isset( $tx['timestamp'] ) ? sanitize_text_field( $tx['timestamp'] ) : '',
            ];

            // ➕ campi AGGIUNTIVI (immutati)
            $item['plan'] = $plan;

            if ( isset( $tx['email'] ) ) {
                $item['email'] = sanitize_email( $tx['email'] );
            }

            if ( isset( $tx['hibp_status'] ) ) {
                $item['hibp_status'] = sanitize_text_field( $tx['hibp_status'] );
            }

            if ( isset( $tx['password_compromessa'] ) ) {
                $item['password_compromessa'] = (bool) $tx['password_compromessa'];
            }

            if ( isset( $tx['ip_status'] ) ) {
                $item['ip_status'] = sanitize_text_field( $tx['ip_status'] );
            }

            if ( isset( $tx['ip_risk_level'] ) ) {
                $item['ip_risk_level'] = sanitize_text_field( $tx['ip_risk_level'] );
            }

            if ( isset( $tx['card_blacklisted'] ) ) {
                $item['card_blacklisted'] = (bool) $tx['card_blacklisted'];
            }

            if ( isset( $tx['card_on_darkweb'] ) ) {
                $item['card_on_darkweb'] = (bool) $tx['card_on_darkweb'];
            }

            $out[] = $item;
        }

        return $out;
    }
}

new IronPhantom_Admin_Toast_Notification();
