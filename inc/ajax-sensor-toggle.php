<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register AJAX action for the behavioral sensor toggle.
 */
add_action( 'wp_ajax_ironphantom_toggle_sensor', 'ironphantom_toggle_sensor' );

/**
 * Handle dashboard AJAX request that enables or disables the behavioral sensor.
 *
 * Security checks performed:
 * - verifies the current user capability
 * - verifies the AJAX nonce
 * - sanitizes incoming data
 *
 * Stored value:
 * - '1' = enabled
 * - '0' = disabled
 *
 * @return void
 */
function ironphantom_toggle_sensor() {

    // 1. Check user capability.
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error(
            array(
                'reason'  => 'unauthorized',
                'message' => 'Unauthorized request.',
            ),
            403
        );
    }

    // 2. Verify nonce.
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

    // 3. Normalize input value.
    $enabled = isset( $_POST['enabled'] )
        ? sanitize_text_field( wp_unslash( $_POST['enabled'] ) )
        : '0';

    $enabled = ( '1' === $enabled ) ? '1' : '0';

    // 4. Ensure the option key exists.
    if ( ! defined( 'IRONPHANTOM_OPT_SENSOR_ENABLED' ) ) {
        wp_send_json_error(
            array(
                'reason'  => 'missing_option_key',
                'message' => 'Sensor option key is not defined.',
            ),
            500
        );
    }

    // 5. Persist option.
    update_option( IRONPHANTOM_OPT_SENSOR_ENABLED, $enabled );

    // 6. Return JSON response.
    wp_send_json_success(
        array(
            'sensor_enabled' => $enabled,
            'message'        => ( '1' === $enabled )
                ? 'Behavioral sensor enabled.'
                : 'Behavioral sensor disabled.',
        )
    );
}
