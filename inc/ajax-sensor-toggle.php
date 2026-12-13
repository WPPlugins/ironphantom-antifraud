<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_ajax_ironphantom_toggle_sensor', 'ironphantom_toggle_sensor' );

function ironphantom_toggle_sensor() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error(
            array(
                'reason'  => 'unauthorized',
                'message' => 'Unauthorized request.',
            ),
            403
        );
    }

    $nonce = isset( $_POST['nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) )
        : '';

    if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' ) ) {
        wp_send_json_error(
            array(
                'reason'  => 'invalid_nonce',
                'message' => 'Invalid security token.',
            ),
            403
        );
    }

    $enabled = isset( $_POST['enabled'] )
        ? sanitize_text_field( wp_unslash( $_POST['enabled'] ) )
        : '0';

    $enabled = ( '1' === $enabled ) ? '1' : '0';

    if ( ! defined( 'IRONPHANTOM_OPT_SENSOR_ENABLED' ) ) {
        wp_send_json_error(
            array(
                'reason'  => 'missing_option_key',
                'message' => 'Sensor option key is not defined.',
            ),
            500
        );
    }

    update_option( IRONPHANTOM_OPT_SENSOR_ENABLED, $enabled );

    wp_send_json_success(
        array(
            'sensor_enabled' => $enabled,
            'message'        => ( '1' === $enabled )
                ? 'Behavioral sensor enabled.'
                : 'Behavioral sensor disabled.',
        )
    );
}


/**
 * Return the current Behavioral Sensor status.
 * Used by the dashboard live refresh to synchronize multiple open devices.
 */
add_action( 'wp_ajax_ironphantom_get_sensor_status', 'ironphantom_get_sensor_status' );

function ironphantom_get_sensor_status() {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error(
            array(
                'reason'  => 'unauthorized',
                'message' => 'Unauthorized request.',
            ),
            403
        );
    }

    $nonce = isset( $_POST['nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) )
        : '';

    if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' ) ) {
        wp_send_json_error(
            array(
                'reason'  => 'invalid_nonce',
                'message' => 'Invalid security token.',
            ),
            403
        );
    }

    if ( ! defined( 'IRONPHANTOM_OPT_SENSOR_ENABLED' ) ) {
        wp_send_json_error(
            array(
                'reason'  => 'missing_option_key',
                'message' => 'Sensor option key is not defined.',
            ),
            500
        );
    }

    $enabled = get_option( IRONPHANTOM_OPT_SENSOR_ENABLED, '0' );
    $enabled = ( '1' === (string) $enabled ) ? '1' : '0';

    $transaction_period = get_user_meta(
        get_current_user_id(),
        'ironphantom_transaction_period',
        true
    );

    $allowed_periods = array( '24h', '7d', '30d', 'all' );

    if ( ! in_array( $transaction_period, $allowed_periods, true ) ) {
        $transaction_period = '7d';
    }

    wp_send_json_success(
        array(
            'sensor_enabled'     => $enabled,
            'transaction_period' => $transaction_period,
        )
    );
}
