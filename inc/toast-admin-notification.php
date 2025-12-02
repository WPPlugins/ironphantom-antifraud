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
    const DASHBOARD_URL = 'https://redflagai.tech/dashboard';

    public function __construct() {
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_ironphantom_check_high_risk', [ $this, 'ajax_check_high_risk' ] );
    }

    /**
     * Carica CSS e JS su tutta l’area admin (non solo Compatibility Check).
     *
     * @param string $hook
     */
    public function enqueue_assets( $hook ) {

        if ( empty( $hook ) ) {
            return;
        }

        // Solo admin con permessi
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Consenso + API key obbligatori
        if ( ! function_exists( 'ironphantom_opt_enabled' ) || ! ironphantom_opt_enabled() ) {
            return;
        }

        $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );
        if ( empty( $api_key ) ) {
            return;
        }

        // ✅ Path coerenti con la tua struttura
        $css_url = IRONPHANTOM_PLUGIN_URL . 'assets/css/toast-admin-notification.css';
        $js_url  = IRONPHANTOM_PLUGIN_URL . 'assets/toast-admin-notification.js';

        wp_enqueue_style(
            'ironphantom-admin-toast',
            $css_url,
            [],
            '7.0.1'
        );

        wp_enqueue_script(
            'ironphantom-admin-toast',
            $js_url,
            [ 'jquery' ],
            '7.0.1',
            true
        );

        // ✅ Config globale valida per tutta l’area admin
        wp_localize_script(
            'ironphantom-admin-toast',
            'ToastAdminNotificationConfig',
            [
                'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
                'nonce'         => wp_create_nonce( 'ironphantom_admin_toast_nonce' ),
                'intervalMs'    => 120000, //  secondi (in ms)
                'debug'         => False,  // Imposta true per log in console
                'riskThreshold' => self::RISK_THRESHOLD,
                'dashboardUrl'  => self::DASHBOARD_URL,
            ]
        );
    }

    /**
     * Endpoint AJAX chiamato dal JS ogni X secondi.
     * Ritorna eventuali transazioni ad alto rischio per il merchant corrente.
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
     *
     * Chiama:  GET https://redflagai.tech/api/alerts?min_risk=60
     * con header x-api-key = API key del merchant.
     *
     * @param string $api_key
     * @return array
     */
    protected function get_latest_high_risk_transactions( $api_key ) {

        // URL con filtro di rischio lato server
        $url = add_query_arg(
            [
                'min_risk' => self::RISK_THRESHOLD,
            ],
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
            if ( function_exists( 'ironphantom_log_debug' ) ) {
                ironphantom_log_debug( 'Toast alerts HTTP error: ' . $response->get_error_message() );
            }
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

        // Supporta sia {"transactions":[...]} sia una lista pura [...]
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

            $action   = isset( $tx['action'] ) ? sanitize_text_field( $tx['action'] ) : '';
            $amount   = isset( $tx['amount'] ) ? (float) $tx['amount'] : 0;
            $order_id = isset( $tx['order_id'] ) ? (int) $tx['order_id'] : 0;
            $ip_raw   = isset( $tx['ip'] ) ? $tx['ip'] : '';

            // Maschera IP usando l’helper del plugin
            if ( function_exists( 'ironphantom_mask_ip' ) ) {
                $ip_mask = ! empty( $ip_raw ) ? ironphantom_mask_ip( $ip_raw ) : '';
            } else {
                $ip_mask = ! empty( $ip_raw ) ? esc_html( $ip_raw ) : '';
            }

            // 💬 Testo “reason” mostrato nel toast in admin
            if ( function_exists( 'wc_price' ) && $amount > 0 ) {
                $amount_formatted = wc_price( $amount );
            } else {
                $amount_formatted = $amount > 0 ? $amount : __( 'unknown', 'ironphantom-antifraud' );
            }

            $reason = sprintf(
                'Critical anomaly: %s · Risk: %d%% · Amount: %s · IP: %s',
                strtoupper( $action ?: 'RISK' ),
                (int) round( $risk ),
                $amount_formatted,
                $ip_mask ?: 'n/a'
            );

            $out[] = [
                'id'         => isset( $tx['tx_id'] ) ? sanitize_text_field( $tx['tx_id'] ) : 0,
                'order_id'   => $order_id,
                'risk_score' => $risk,
                'reason'     => $reason,
                'created_at' => isset( $tx['timestamp'] ) ? sanitize_text_field( $tx['timestamp'] ) : '',
            ];
        }

        return $out;
    }
}

new IronPhantom_Admin_Toast_Notification();
