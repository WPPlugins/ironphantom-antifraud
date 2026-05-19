<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// inc/ajax-identity.php

// ===============================
// DASHBOARD → Identity Request (AJAX)
// ===============================
add_action( 'wp_ajax_ironphantom_identity_request', 'ironphantom_identity_request' );

function ironphantom_identity_request() {

    // 1️⃣ Controllo Permessi
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'reason' => 'unauthorized' ), 403 );
        return;
    }

    // 2️⃣ Verifica Nonce
    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_nonce' ), 403 );
        return;
    }

    // 3️⃣ Rate Limiting (aggiunto)
    $user_id    = get_current_user_id();
    $rate_key   = 'ironphantom_identity_rate_' . $user_id;
    $rate_limit = get_transient( $rate_key );

    if ( false !== $rate_limit && (int) $rate_limit >= 20 ) { // Max 20 richieste/ora
        wp_send_json_error( array( 'reason' => 'rate_limit_exceeded' ), 429 );
        return;
    }

    if ( false === $rate_limit ) {
        set_transient( $rate_key, 1, HOUR_IN_SECONDS );
    } else {
        set_transient( $rate_key, ( (int) $rate_limit ) + 1, HOUR_IN_SECONDS );
    }

    // 4️⃣ Validazione Input con formato
    $order_id = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
    if ( empty( $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'missing_order_id' ), 400 );
        return;
    }

    // 5️⃣ Limite dimensione
    if ( strlen( $order_id ) > 20 ) {
        wp_send_json_error( array( 'reason' => 'order_id_too_long' ), 400 );
        return;
    }

    // Validazione formato order_id (esempio numerico)
    if ( ! preg_match( '/^[0-9]+$/', $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_order_id_format' ), 400 );
        return;
    }

    // 6️⃣ API Key (usando costante consistente)
    $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );
    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'reason' => 'api_key_missing' ), 500 );
        return;
    }

    // 8️⃣ Chiamata al Backend Flask
    $response = wp_remote_post(
        'https://redflagai.tech/api/identity/request',
        array(
            'headers'   => array(
                'X-API-Key'    => $api_key,
                'Content-Type' => 'application/json',
            ),
            'body'      => wp_json_encode(
                array(
                    'order_id' => $order_id,
                )
            ),
            'timeout'   => 15, // Ridotto da 20 a 15
            'sslverify' => true,
        )
    );

    // 9️⃣ Gestione Errori di Connessione
    if ( is_wp_error( $response ) ) {
        wp_send_json_error(
            array(
                'status' => 'error',
                'reason' => 'backend_unreachable',
            ),
            502
        );
        return;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    // 9.5️⃣ Controllo risposta JSON valida
    if ( empty( $body ) || ! is_array( $data ) ) {
        wp_send_json_error(
            array(
                'status' => 'error',
                'reason' => 'invalid_backend_response',
                'code'   => $code,
            ),
            502
        );
        return;
    }

    // 🔟 Gestione Risposta Backend
    if ( $code >= 200 && $code < 300 ) {
        wp_send_json( $data, $code );
    } else {
        $error_reason  = isset( $data['reason'] ) ? $data['reason'] : 'backend_error';
        $error_message = isset( $data['details'] ) ? $data['details'] : ( isset( $data['error'] ) ? $data['error'] : '' );

        wp_send_json_error(
            array(
                'status'  => 'error',
                'reason'  => $error_reason,
                'message' => $error_message,
                'code'    => $code,
            ),
            $code
        );
    }
}

// Funzione identica per identity_status con miglioramenti simili
add_action( 'wp_ajax_ironphantom_identity_status', 'ironphantom_identity_status' );

function ironphantom_identity_status() {

    // 1️⃣ Sicurezza
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'reason' => 'unauthorized' ), 403 );
        return;
    }

    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_nonce' ), 403 );
        return;
    }

    // 2️⃣ Rate limiting per status (meno restrittivo)
    $user_id    = get_current_user_id();
    $rate_key   = 'ironphantom_identity_status_rate_' . $user_id;
    $rate_limit = get_transient( $rate_key );

    if ( false !== $rate_limit && (int) $rate_limit >= 60 ) { // Max 60 richieste/ora
        wp_send_json_error( array( 'reason' => 'rate_limit_exceeded' ), 429 );
        return;
    }

    if ( false === $rate_limit ) {
        set_transient( $rate_key, 1, HOUR_IN_SECONDS );
    } else {
        set_transient( $rate_key, ( (int) $rate_limit ) + 1, HOUR_IN_SECONDS );
    }

    // 3️⃣ Validazione
    $order_id = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
    if ( empty( $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'missing_order_id' ), 400 );
        return;
    }

    if ( strlen( $order_id ) > 20 ) {
        wp_send_json_error( array( 'reason' => 'order_id_too_long' ), 400 );
        return;
    }

    if ( ! preg_match( '/^[0-9]+$/', $order_id ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_order_id_format' ), 400 );
        return;
    }

    $api_key = get_option( IRONPHANTOM_OPT_APIKEY, '' );
    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'reason' => 'api_key_missing' ), 500 );
        return;
    }

    // 4️⃣ READ-ONLY call a Flask (source of truth)
    $response = wp_remote_post(
        'https://redflagai.tech/api/identity/status',
        array(
            'headers'   => array(
                'X-API-Key'    => $api_key,
                'Content-Type' => 'application/json',
            ),
            'body'      => wp_json_encode(
                array(
                    'order_id' => $order_id,
                )
            ),
            'timeout'   => 10,
            'sslverify' => true,
        )
    );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'reason' => 'backend_unreachable' ), 502 );
        return;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    // 4.5️⃣ Controllo risposta JSON valida
    if ( empty( $body ) || ! is_array( $data ) ) {
        wp_send_json_error( array( 'reason' => 'invalid_backend_response' ), 502 );
        return;
    }

    if ( 200 !== $code || empty( $data['identity_status'] ) ) {
        wp_send_json_error( array( 'reason' => 'status_not_available' ), 404 );
        return;
    }

    // 5️⃣ Risposta coerente col JS
    wp_send_json_success(
        array(
            'identity_status' => $data['identity_status'],
        )
    );
}
