<?php
/**
 * IronPhantom – Admin Toast Notifications
 *
 * Shows intelligent toast notifications inside the WordPress admin area:
 *  - Polling every X seconds
 *  - No trigger on simple refresh or manual testing
 *  - Each installation uses its own API key
 *  - Checks high-risk anomalies
 *  - Button redirects to the IronPhantom dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class IronPhantom_Admin_Toast_Notification {

    /**
     * Minimum fraud risk threshold required to trigger the toast.
     */
    const RISK_THRESHOLD = 60;

    /**
     * Dashboard URL placeholder.
     */
    const DASHBOARD_URL = '';

    public function __construct() {
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_ironphantom_check_high_risk', [ $this, 'ajax_check_high_risk' ] );
    }

    /**
     * Loads the admin toast CSS and JS.
     *
     * @param string $hook Current admin page hook.
     * @return void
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
            '7.1.1'
        );

        wp_enqueue_script(
            'ironphantom-admin-toast',
            IRONPHANTOM_PLUGIN_URL . 'assets/toast-admin-notification.js',
            [ 'jquery' ],
            '7.1.1',
            true
        );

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

                /**
                 *
                 * No WordPress translation layer needed anymore.
                 */
                'texts' => [
                    'title_detected' => 'Suspicious activity detected',
                    'order_risk'     => 'shows risk indicators',
                    'hint_verify'    => 'Manual verification of the customer is recommended',
                    'view_order'     => 'View order',
                    'go_dashboard'   => 'Go to Dashboard',

                    'flag_email'     => 'Email associated with known data breaches',
                    'flag_password'  => 'Password appears compromised',
                    'flag_ip'        => 'High-risk IP detected (VPN / Tor / Proxy)',
                    'flag_card'      => 'Payment card risk signal detected',
                ],

                /**
                 * Kept for backward compatibility.
                 * If the current JS still reads config.i18n, it will not break.
                 */
                'i18n' => [
                    'title_detected' => 'Suspicious activity detected',
                    'order_risk'     => 'Order #%1$s shows %2$d risk indicator(s)',
                    'hint_verify'    => 'Manual verification of the customer is recommended',
                    'view_order'     => 'View order',

                    'flag_email'     => 'Email associated with known data breaches',
                    'flag_password'  => 'Password appears compromised',
                    'flag_ip'        => 'High-risk IP detected (VPN / Tor / Proxy)',
                ],
            ]
        );
    }

    /**
     * AJAX endpoint called by the admin toast JavaScript.
     *
     * @return void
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
     * Retrieves high-risk transactions from the MGFirewallAI backend.
     *
     * @param string $api_key Merchant API key.
     * @return array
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

        $transactions = isset( $data['transactions'] ) && is_array( $data['transactions'] )
            ? $data['transactions']
            : $data;

        $out = [];

        foreach ( $transactions as $tx ) {

            if ( ! is_array( $tx ) ) {
                continue;
            }

            $risk = isset( $tx['fraud_probability'] ) ? (float) $tx['fraud_probability'] : null;

            if ( $risk === null || $risk < self::RISK_THRESHOLD ) {
                continue;
            }

            $order_id = $this->extract_order_id( $tx );
            $order_display = $this->build_order_display( $order_id, $tx );
            $order_url = $this->build_order_url( $order_id );

            $item = [
                'id'            => isset( $tx['tx_id'] ) ? sanitize_text_field( $tx['tx_id'] ) : '',
                'order_id'      => $order_id,
                'order_display' => $order_display,
                'order_url'     => $order_url,
                'risk_score'    => $risk,
                'reason'        => isset( $tx['motivi'] ) ? sanitize_text_field( $tx['motivi'] ) : '',
                'created_at'    => isset( $tx['timestamp'] ) ? sanitize_text_field( $tx['timestamp'] ) : '',
                'plan'          => $plan,
            ];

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

    /**
     * Extracts the WooCommerce order ID from different possible backend keys.
     *
     * This avoids toast messages showing a wrong or empty order number.
     *
     * @param array $tx Transaction payload from MGFirewallAI.
     * @return string
     */
    protected function extract_order_id( array $tx ) {

        $possible_keys = [
            'order_id',
            'wc_order_id',
            'woocommerce_order_id',
            'order_number',
        ];

        foreach ( $possible_keys as $key ) {
            if ( isset( $tx[ $key ] ) && $tx[ $key ] !== '' && $tx[ $key ] !== null ) {
                return sanitize_text_field( (string) $tx[ $key ] );
            }
        }

        return '';
    }

    /**
     * Builds a clean order label for the admin toast.
     *
     * @param string $order_id WooCommerce order ID.
     * @param array  $tx       Transaction payload.
     * @return string
     */
    protected function build_order_display( $order_id, array $tx ) {

        if ( ! empty( $order_id ) ) {

            if ( function_exists( 'wc_get_order' ) && is_numeric( $order_id ) ) {
                $order = wc_get_order( absint( $order_id ) );

                if ( $order ) {
                    return 'Order #' . $order->get_order_number();
                }
            }

            return 'Order #' . $order_id;
        }

        if ( ! empty( $tx['tx_id'] ) ) {
            return 'Transaction ' . sanitize_text_field( (string) $tx['tx_id'] );
        }

        return 'High-risk transaction';
    }

    /**
     * Builds a WooCommerce admin order URL when the order ID is available.
     *
     * @param string $order_id WooCommerce order ID.
     * @return string
     */
    protected function build_order_url( $order_id ) {

        if ( empty( $order_id ) || ! is_numeric( $order_id ) ) {
            return '';
        }

        return admin_url(
            'post.php?post=' . absint( $order_id ) . '&action=edit'
        );
    }
}

new IronPhantom_Admin_Toast_Notification();
