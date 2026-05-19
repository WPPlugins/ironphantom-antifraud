<?php
/**
 * IronPhantom SaaS Uninstall
 *
 * Cleans IronPhantom data only when the plugin is deleted from WordPress.
 * Deactivation does not remove saved settings or local data.
 *
 * Before removing local data, the SaaS backend is notified while the real API
 * key is still available in the WordPress database. This allows the remote
 * service to invalidate or clean merchant-side data associated with the site.
 *
 * @package IronPhantom
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
        exit;
}

global $wpdb;

/*
 * 1. Read the real API key directly from the database before deleting plugin data.
 *
 * This intentionally bypasses any admin/UI masking layer, because uninstall
 * needs the original stored value in order to notify the SaaS backend.
 */

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required during uninstall to read the real stored API key before deleting plugin data.
$ironphantom_api_key = $wpdb->get_var(
        $wpdb->prepare(
                "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
                'ironphantom_api_key'
        )
);

/*
 * 2. Notify the SaaS backend before local cleanup.
 *
 * If the stored value contains "*", it is treated as a masked UI value and is
 * not sent to the backend.
 */
if ( ! empty( $ironphantom_api_key ) && false === strpos( $ironphantom_api_key, '*' ) ) {
        $ironphantom_response = wp_remote_post(
                'https://redflagai.tech/api/wp/uninstall',
                array(
                        'headers'  => array(
                                'X-API-Key'          => $ironphantom_api_key,
                                'Content-Type'       => 'application/json',
                                'X-Uninstall-Source' => 'wordpress_plugin_deletion',
                        ),
                        'body'     => wp_json_encode(
                                array(
                                        'domain'         => get_site_url(),
                                        'confirm'        => true,
                                        'source'         => 'wp_uninstall',
                                        'plugin_version' => '1.1.0',
                                        'timestamp'      => time(),
                                )
                        ),
                        'timeout'  => 5,
                        'blocking' => true,
                )
        );

        /*
         * Local cleanup must continue even if the SaaS notification fails.
         *
         * No debug log is written here to avoid production warnings and reduce
         * the risk of exposing sensitive uninstall/API information.
         */
        unset( $ironphantom_response );
}

/*
 * 3. Delete IronPhantom options and transients.
 *
 * This removes plugin-owned settings, cached mode values, temporary status
 * checks, and transient expiration records stored in the WordPress options table.
 */
$ironphantom_option_patterns = array(
        'ironphantom_%',
        '_transient_ironphantom_%',
        '_transient_timeout_ironphantom_%',
        '_site_transient_ironphantom_%',
        '_site_transient_timeout_ironphantom_%',
);

foreach ( $ironphantom_option_patterns as $ironphantom_pattern ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required during uninstall to remove plugin-owned options and transients by prefix.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                        $ironphantom_pattern
                )
        );
}

/*
 * 4. Delete IronPhantom metadata from legacy WooCommerce orders/posts.
 *
 * This targets metadata stored in wp_postmeta, including legacy WooCommerce
 * orders and any plugin-owned post metadata created with IronPhantom prefixes.
 */
$ironphantom_meta_patterns = array(
        'ironphantom_%',
        '_ironphantom_%',
);

foreach ( $ironphantom_meta_patterns as $ironphantom_pattern ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required during uninstall to remove plugin-owned post/order metadata by prefix.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
                        $ironphantom_pattern
                )
        );
}

/*
 * 5. Delete IronPhantom metadata from users.
 *
 * This removes plugin-owned user metadata such as local preferences, flags,
 * cached states, or account-level IronPhantom values.
 */
foreach ( $ironphantom_meta_patterns as $ironphantom_pattern ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required during uninstall to remove plugin-owned user metadata by prefix.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
                        $ironphantom_pattern
                )
        );
}

/*
 * 6. WooCommerce HPOS metadata cleanup is intentionally not performed with
 * custom SQL here.
 *
 * WordPress Plugin Check warns against dynamically interpolated HPOS table
 * names in uninstall queries. IronPhantom cleans legacy WooCommerce metadata
 * from postmeta above, while HPOS-specific cleanup should be handled only
 * through WooCommerce-supported APIs in a future production-safe routine.
 */

/*
 * 7. Clear IronPhantom scheduled events.
 *
 * This prevents leftover cron jobs from running after the plugin has been
 * deleted from WordPress.
 */
$ironphantom_hooks = array(
        'ironphantom_daily_cleanup',
        'ironphantom_remote_update_check',
        'ironphantom_sync_event',
        'ironphantom_refresh_mode_status',
        'ironphantom_cleanup_rate_limits',
        'ironphantom_cron_event',
        'ironphantom_trial_expiry_check',
        'ironphantom_saas_uninstall_notify',
);

foreach ( $ironphantom_hooks as $ironphantom_hook ) {
        wp_clear_scheduled_hook( $ironphantom_hook );
}

/*
 * 8. Custom tables are not dropped here.
 *
 * IronPhantom currently uses WordPress options, metadata, WooCommerce order
 * metadata, and SaaS-side storage. Since no custom WordPress tables are created
 * by the plugin, no table-drop operation is required during uninstall.
 */
