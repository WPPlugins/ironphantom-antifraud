<?php
/**
 * IronPhantom SaaS — 5-Day Pro Trial AJAX Bridge
 *
 * This file handles the WordPress admin AJAX request triggered when
 * a merchant clicks "Try Pro Free for 5 Days" from the dashboard.
 *
 * Flow:
 * - JS calls admin-ajax.php with action ironphantom_activate_pro_trial
 * - WordPress reads the saved IronPhantom API key
 * - WordPress calls the backend endpoint /api/merchant/pro-trial
 * - If successful, WordPress updates local cached mode to pro
 * - WordPress also primes the API-key-specific transient to avoid UI flicker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_ajax_ironphantom_activate_pro_trial', 'ironphantom_activate_pro_trial' );
add_action( 'wp_ajax_ironphantom_refresh_trial_status', 'ironphantom_refresh_trial_status' );

if ( ! function_exists( 'ironphantom_activate_pro_trial' ) ) {

    /**
     * Activate the 5-day Pro trial for the current merchant.
     *
     * @return void
     */
    function ironphantom_activate_pro_trial() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error(
                array(
                    'message' => 'Unauthorized request.',
                ),
                403
            );
        }

        if (
            ! isset( $_POST['nonce'] ) ||
            ! wp_verify_nonce(
                sanitize_text_field( wp_unslash( $_POST['nonce'] ) ),
                'ironphantom_dashboard_nonce'
            )
        ) {
            wp_send_json_error(
                array(
                    'message' => 'Invalid security token.',
                ),
                403
            );
        }

        if ( ! defined( 'IRONPHANTOM_OPT_APIKEY' ) ) {
            wp_send_json_error(
                array(
                    'message' => 'IronPhantom API key option is not defined.',
                ),
                500
            );
        }

        $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );

        if ( empty( $api_key ) ) {
            wp_send_json_error(
                array(
                    'message' => 'API key missing. Please configure your IronPhantom API key first.',
                ),
                400
            );
        }

        $endpoint = 'https://redflagai.tech/api/merchant/pro-trial';

        $response = wp_remote_post(
            esc_url_raw( $endpoint ),
            array(
                'headers' => array(
                    'X-API-Key' => sanitize_text_field( $api_key ),
                    'Accept'    => 'application/json',
                    'Content-Type' => 'application/json',
                ),
                'body'      => wp_json_encode(
                    array(
                        'confirm_trial_activation' => true,
                        'source'                   => 'wordpress_dashboard',
                    )
                ),
                'timeout'   => 15,
                'sslverify' => true,
            )
        );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error(
                array(
                    'message' => 'Backend unreachable.',
                    'error'   => $response->get_error_message(),
                ),
                502
            );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( 200 !== $code || ! is_array( $body ) || empty( $body['ok'] ) ) {
            wp_send_json_error(
                array(
                    'message' => isset( $body['message'] )
                        ? sanitize_text_field( $body['message'] )
                        : ( isset( $body['error'] )
                            ? sanitize_text_field( $body['error'] )
                            : 'Unable to activate Pro trial.' ),
                    'error'        => isset( $body['error'] ) ? sanitize_text_field( $body['error'] ) : '',
                    'status'       => absint( $code ),
                    'mode'         => isset( $body['mode'] ) ? sanitize_text_field( $body['mode'] ) : 'free',
                    'trial_used'   => ! empty( $body['trial_used'] ),
                    'trial_active' => ! empty( $body['trial_active'] ),
                ),
                400
            );
        }

        $mode = isset( $body['mode'] )
            ? sanitize_text_field( $body['mode'] )
            : 'free';

        if ( 'pro' === $mode ) {
            update_option( 'ironphantom_cached_mode', 'pro' );

            /*
             * Store local trial state returned by the SaaS backend.
             *
             * This allows the dashboard to distinguish:
             * - Pro Trial: mode=pro + trial_active=1
             * - Full Pro:  mode=pro + trial_active=0
             */
            update_option( 'ironphantom_trial_active', ! empty( $body['trial_active'] ) ? '1' : '0' );
            update_option( 'ironphantom_trial_used', ! empty( $body['trial_used'] ) ? '1' : '0' );

            update_option(
                'ironphantom_trial_days_remaining',
                isset( $body['days_remaining'] ) ? absint( $body['days_remaining'] ) : 0
            );

            update_option(
                'ironphantom_trial_expires_at',
                isset( $body['expires_at'] ) ? sanitize_text_field( $body['expires_at'] ) : ''
            );

            update_option(
                'ironphantom_trial_started_at',
                isset( $body['trial_started_at'] ) ? sanitize_text_field( $body['trial_started_at'] ) : ''
            );

            update_option(
                'ironphantom_trial_ended_at',
                isset( $body['trial_ended_at'] ) ? sanitize_text_field( $body['trial_ended_at'] ) : ''
            );

            /*
             * Clear old global transient for backward compatibility.
             */
            delete_transient( 'ironphantom_remote_mode_status' );

            /*
             * Prime a richer remote status cache for dashboard logic.
             *
             * This is used by helper functions such as ironphantom_is_trial_mode()
             * to avoid UI flicker and to identify active Pro Trial state.
             */
            set_transient(
                'ironphantom_remote_status',
                array(
                    'ok'             => ! empty( $body['ok'] ),
                    'mode'           => $mode,
                    'role'           => isset( $body['role'] ) ? sanitize_text_field( $body['role'] ) : '',
                    'trial_active'   => ! empty( $body['trial_active'] ),
                    'days_remaining' => isset( $body['days_remaining'] ) ? absint( $body['days_remaining'] ) : 0,
                    'trial_used'     => ! empty( $body['trial_used'] ),
                    'expires_at'     => isset( $body['expires_at'] ) ? sanitize_text_field( $body['expires_at'] ) : '',
                    'trial_started_at' => isset( $body['trial_started_at'] ) ? sanitize_text_field( $body['trial_started_at'] ) : '',
                    'trial_ended_at' => isset( $body['trial_ended_at'] ) ? sanitize_text_field( $body['trial_ended_at'] ) : '',
                ),
                5 * MINUTE_IN_SECONDS
            );

            /*
             * Clear and prime the API-key-specific mode cache.
             *
             * This prevents the dashboard from briefly showing Free after
             * a successful Free → Pro trial activation.
             */
            $mode_transient_key = 'ironphantom_remote_mode_status_' . md5( $api_key );

            delete_transient( $mode_transient_key );

            set_transient(
                $mode_transient_key,
                'pro',
                60
            );
        }

        wp_send_json_success(
            array(
                'message'        => isset( $body['message'] )
                    ? sanitize_text_field( $body['message'] )
                    : 'Pro trial activated.',
                'mode'           => $mode,
                'role'           => isset( $body['role'] )
                    ? sanitize_text_field( $body['role'] )
                    : '',
                'trial_active'   => ! empty( $body['trial_active'] ),
                'days_remaining' => isset( $body['days_remaining'] )
                    ? absint( $body['days_remaining'] )
                    : 0,
                'expires_at'     => isset( $body['expires_at'] )
                    ? sanitize_text_field( $body['expires_at'] )
                    : '',
                'trial_used'     => ! empty( $body['trial_used'] ),
                'trial_started_at' => isset( $body['trial_started_at'] )
                    ? sanitize_text_field( $body['trial_started_at'] )
                    : '',
                'trial_ended_at' => isset( $body['trial_ended_at'] )
                    ? sanitize_text_field( $body['trial_ended_at'] )
                    : '',
            )
        );
    }
}
/* ============================================================
 * IRONPHANTOM PRO TRIAL STATUS REFRESH
 * ------------------------------------------------------------
 * Refreshes local WordPress trial data from the SaaS backend.
 * Keeps days_remaining, trial_active, trial_used and mode synced.
 * Called via admin AJAX from the IronPhantom dashboard.
 * ============================================================ */

if ( ! function_exists( 'ironphantom_refresh_trial_status' ) ) {

    /**
     * Refresh the local Pro trial status from the SaaS backend.
     *
     * This function is called by the WordPress admin dashboard via AJAX.
     * It keeps the local WordPress options aligned with the backend state,
     * especially trial days remaining, trial active status and expiration date.
     *
     * @return void
     */
    function ironphantom_refresh_trial_status() {

        // 1. Permission check.
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error(
                array(
                    'message' => 'Unauthorized request.',
                ),
                403
            );
        }

        // 2. Nonce verification.
        if (
            ! isset( $_POST['nonce'] ) ||
            ! wp_verify_nonce(
                sanitize_text_field( wp_unslash( $_POST['nonce'] ) ),
                'ironphantom_dashboard_nonce'
            )
        ) {
            wp_send_json_error(
                array(
                    'message' => 'Invalid security token.',
                ),
                403
            );
        }

        // 3. API key option constant check.
        if ( ! defined( 'IRONPHANTOM_OPT_APIKEY' ) ) {
            wp_send_json_error(
                array(
                    'message' => 'IronPhantom API key constant is not defined.',
                ),
                500
            );
        }

        $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );

        if ( empty( $api_key ) ) {
            wp_send_json_error(
                array(
                    'message' => 'API key missing in settings.',
                ),
                400
            );
        }

        // 4. SaaS backend endpoint.
        $endpoint = 'https://redflagai.tech/api/merchant/pro-trial';

        $response = wp_remote_post(
            esc_url_raw( $endpoint ),
            array(
                'headers' => array(
                    'X-API-Key' => sanitize_text_field( $api_key ),
                    'Accept'    => 'application/json',
                ),
                'timeout'   => 15,
                'sslverify' => true,
            )
        );

        // 5. Connection error handling.
        if ( is_wp_error( $response ) ) {
            wp_send_json_error(
                array(
                    'message' => 'Backend unreachable.',
                    'error'   => $response->get_error_message(),
                ),
                502
            );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        // 6. Backend response validation.
        if ( 200 !== $code || ! is_array( $body ) || empty( $body['ok'] ) ) {
            wp_send_json_error(
                array(
                    'message' => isset( $body['message'] )
                        ? sanitize_text_field( $body['message'] )
                        : 'Unable to refresh trial status.',
                    'error'  => isset( $body['error'] )
                        ? sanitize_text_field( $body['error'] )
                        : '',
                    'status' => absint( $code ),
                ),
                400
            );
        }

        // 7. Sanitize backend data.
        $mode = isset( $body['mode'] )
            ? sanitize_text_field( $body['mode'] )
            : 'free';

        $days_remaining = isset( $body['days_remaining'] )
            ? absint( $body['days_remaining'] )
            : 0;

        $expires_at = isset( $body['expires_at'] )
            ? sanitize_text_field( $body['expires_at'] )
            : '';

        $trial_started_at = isset( $body['trial_started_at'] )
            ? sanitize_text_field( $body['trial_started_at'] )
            : '';

        $trial_ended_at = isset( $body['trial_ended_at'] )
            ? sanitize_text_field( $body['trial_ended_at'] )
            : '';

        $role = isset( $body['role'] )
            ? sanitize_text_field( $body['role'] )
            : '';

        $trial_active = ! empty( $body['trial_active'] );
        $trial_used   = ! empty( $body['trial_used'] );

        // 8. Update local WordPress options.
        update_option( 'ironphantom_cached_mode', $mode );
        update_option( 'ironphantom_trial_active', $trial_active ? '1' : '0' );
        update_option( 'ironphantom_trial_used', $trial_used ? '1' : '0' );
        update_option( 'ironphantom_trial_days_remaining', $days_remaining );
        update_option( 'ironphantom_trial_expires_at', $expires_at );
        update_option( 'ironphantom_trial_started_at', $trial_started_at );
        update_option( 'ironphantom_trial_ended_at', $trial_ended_at );

        // 9. Clear old/global transient for backward compatibility.
        delete_transient( 'ironphantom_remote_mode_status' );

        // 10. Update richer remote status cache.
        set_transient(
            'ironphantom_remote_status',
            array(
                'ok'               => true,
                'mode'             => $mode,
                'role'             => $role,
                'trial_active'     => $trial_active,
                'days_remaining'   => $days_remaining,
                'trial_used'       => $trial_used,
                'expires_at'       => $expires_at,
                'trial_started_at' => $trial_started_at,
                'trial_ended_at'   => $trial_ended_at,
            ),
            5 * MINUTE_IN_SECONDS
        );

        // 11. Update API-key-specific mode cache to avoid dashboard flicker.
        $mode_transient_key = 'ironphantom_remote_mode_status_' . md5( $api_key );

        delete_transient( $mode_transient_key );

        set_transient(
            $mode_transient_key,
            $mode,
            60
        );

        // 12. Return refreshed state to the dashboard.
        wp_send_json_success(
            array(
                'message'          => 'Trial status refreshed.',
                'mode'             => $mode,
                'role'             => $role,
                'trial_active'     => $trial_active,
                'days_remaining'   => $days_remaining,
                'expires_at'       => $expires_at,
                'trial_used'       => $trial_used,
                'trial_started_at' => $trial_started_at,
                'trial_ended_at'   => $trial_ended_at,
            )
        );
    }
}
