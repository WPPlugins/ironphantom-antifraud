<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Check whether the current merchant is using an active Pro trial.
 *
 * The backend is the source of truth. Local WordPress options are used only
 * as a fallback when no remote status is available.
 *
 * @return bool
 */
function ironphantom_is_trial_mode() {
    $status = get_transient( 'ironphantom_remote_status' );

    if ( is_array( $status ) && isset( $status['mode'], $status['trial_active'] ) ) {
        return (
            'pro' === (string) $status['mode']
            && ! empty( $status['trial_active'] )
        );
    }

    $local_mode         = get_option( 'ironphantom_cached_mode', 'free' );
    $local_trial_active = get_option( 'ironphantom_trial_active', '0' );

    return (
        'pro' === (string) $local_mode
        && '1' === (string) $local_trial_active
    );
}
