<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action(
    'wp_ajax_ironphantom_save_transaction_period',
    'ironphantom_save_transaction_period'
);

function ironphantom_save_transaction_period() {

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

    if (
        empty( $nonce ) ||
        ! wp_verify_nonce( $nonce, 'ironphantom_dashboard_nonce' )
    ) {
        wp_send_json_error(
            array(
                'reason'  => 'invalid_nonce',
                'message' => 'Invalid security token.',
            ),
            403
        );
    }

    $period = isset( $_POST['period'] )
        ? sanitize_key( wp_unslash( $_POST['period'] ) )
        : '';

    $allowed_periods = array( '24h', '7d', '30d', 'all' );

    if ( ! in_array( $period, $allowed_periods, true ) ) {
        wp_send_json_error(
            array(
                'reason'  => 'invalid_period',
                'message' => 'Invalid transaction period.',
            ),
            400
        );
    }

    update_user_meta(
        get_current_user_id(),
        'ironphantom_transaction_period',
        $period
    );

    wp_send_json_success(
        array(
            'period' => $period,
        )
    );
}
