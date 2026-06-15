<?php
/**
 * IronPhantom Order Risk Metabox.
 *
 * Displays the fraud analysis already stored in WooCommerce order meta.
 * This file does not call the SaaS API directly.
 *
 * @package IronPhantom_Antifraud
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;

/**
 * Register IronPhantom metabox on WooCommerce order edit pages.
 */
add_action( 'add_meta_boxes', 'ironphantom_add_order_risk_metabox' );

function ironphantom_add_order_risk_metabox() {

    if ( ! function_exists( 'wc_get_container' ) || ! function_exists( 'wc_get_page_screen_id' ) ) {
        $screen = 'shop_order';
    } else {
        $screen = wc_get_container()
            ->get( CustomOrdersTableController::class )
            ->custom_orders_table_usage_is_enabled()
            ? wc_get_page_screen_id( 'shop-order' )
            : 'shop_order';
    }

    add_meta_box(
        'ironphantom_order_risk_metabox',
        __( 'IronPhantom Checkout Insight', 'ironphantom-antifraud' ),
        'ironphantom_render_order_risk_metabox',
        $screen,
        'side',
        'high'
    );
}

/**
 * Enqueue metabox CSS only on WooCommerce order pages.
 *
 * @param string $hook Current admin hook.
 */
add_action( 'admin_enqueue_scripts', 'ironphantom_enqueue_order_risk_metabox_css' );

function ironphantom_enqueue_order_risk_metabox_css( $hook ) {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

    if (
        ! $screen ||
        ! in_array(
            $screen->id,
            array( 'shop_order', 'woocommerce_page_wc-orders' ),
            true
        )
    ) {
        return;
    }

    $css_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/css/order-risk-metabox.css';
    $css_url  = plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/order-risk-metabox.css';

    wp_enqueue_style(
        'ironphantom-order-risk-metabox',
        $css_url,
        array(),
        file_exists( $css_path ) ? filemtime( $css_path ) : ( defined( 'IRONPHANTOM_VERSION' ) ? IRONPHANTOM_VERSION : '1.1.1' )
    );
}

/**
 * Render IronPhantom risk metabox.
 *
 * @param WP_Post|WC_Order $post Current WooCommerce order post or order object.
 */
function ironphantom_render_order_risk_metabox( $post ) {
    if ( ! function_exists( 'wc_get_order' ) ) {
        echo '<p>' . esc_html__( 'WooCommerce order data is not available.', 'ironphantom-antifraud' ) . '</p>';
        return;
    }

    $order    = false;
    $order_id = 0;

    /*
     * HPOS compatibility.
     * WooCommerce may pass a WC_Order object instead of a WP_Post object.
     */
    if ( is_object( $post ) && method_exists( $post, 'get_id' ) ) {
        $order    = $post;
        $order_id = absint( $post->get_id() );
    } elseif ( is_object( $post ) && isset( $post->ID ) ) {
        $order_id = absint( $post->ID );
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only order ID lookup in admin context, no data is modified.
    if ( ! $order_id && isset( $_GET['id'] ) ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only order ID lookup in admin context, no data is modified.
        $order_id = absint( wp_unslash( $_GET['id'] ) );
    }

    if ( ! $order && $order_id ) {
        $order = wc_get_order( $order_id );
    }

    if ( ! $order ) {
        echo '<p>' . esc_html__( 'Order not found.', 'ironphantom-antifraud' ) . '</p>';
        return;
    }

    $tx_id      = $order->get_meta( 'ironphantom_tx_id' );
    $risk_level = $order->get_meta( 'ironphantom_risk_level' );
    $motivi     = $order->get_meta( 'ironphantom_motivi' );
    $sent       = $order->get_meta( 'ironphantom_sent' );

    /*
     * Backend checkout insight.
     * These values are calculated by MGFirewallAI and stored as WooCommerce order meta.
     * The metabox only displays them.
     */
    $checkout_review_score     = $order->get_meta( 'ironphantom_checkout_review_score' );
    $card_testing_likelihood   = $order->get_meta( 'ironphantom_card_testing_likelihood' );
    $card_testing_pattern      = $order->get_meta( 'ironphantom_card_testing_pattern' );
    $recent_attempts_count     = $order->get_meta( 'ironphantom_recent_attempts_count' );
    $pattern_window_minutes    = $order->get_meta( 'ironphantom_pattern_window_minutes' );
    $checkout_recommendation   = $order->get_meta( 'ironphantom_checkout_recommendation' );

    /*
     * Legacy fallback.
     * Used only if the backend insight has not been stored yet.
     */
    $stored_score = $checkout_review_score;

    if ( '' === $stored_score ) {
        $stored_score = $order->get_meta( 'ironphantom_review_score' );
    }

    if ( '' === $stored_score ) {
        $stored_score = $order->get_meta( 'ironphantom_fraud_probability' );
    }

    $risk_level = $risk_level ? strtolower( trim( sanitize_text_field( $risk_level ) ) ) : 'not_analyzed';
    $risk_class = sanitize_html_class( $risk_level );

    $risk_label = str_replace( '_', ' ', strtoupper( $risk_level ) );

    if ( 'not_analyzed' === $risk_level ) {
        $risk_label = __( 'NOT ANALYZED', 'ironphantom-antifraud' );
    }
    $review_score = ironphantom_get_review_score( $risk_level, $stored_score, $motivi );

    $card_testing_likelihood_value = is_numeric( $card_testing_likelihood ) ? (float) $card_testing_likelihood : 0.0;
    $has_card_testing_pattern      = $card_testing_likelihood_value >= 50 && ! empty( $card_testing_pattern );

    if ( $has_card_testing_pattern ) {
        $display_score = round( $card_testing_likelihood_value, 1 );
        $score_label   = __( 'Card testing likelihood', 'ironphantom-antifraud' );
    } else {
        $display_score = round( (float) $review_score, 1 );
        $score_label   = __( 'Checkout review score', 'ironphantom-antifraud' );
    }

    $score_class = ironphantom_get_score_class( $display_score );

    /*
     * Display badge based on the actual metabox score.
     * This avoids showing ALERT when the backend insight is low-risk.
     */
    if ( 'green' === $score_class ) {
        $risk_label = __( 'CLEAN', 'ironphantom-antifraud' );
        $risk_class = 'clean';
    } elseif ( 'yellow' === $score_class ) {
        $risk_label = __( 'REVIEW', 'ironphantom-antifraud' );
        $risk_class = 'review';
    } else {
        $risk_label = __( 'ALERT', 'ironphantom-antifraud' );
        $risk_class = 'alert';
    }

    $recommendation = $checkout_recommendation ? ironphantom_format_checkout_recommendation( $checkout_recommendation ) : ironphantom_get_short_recommendation( $risk_level, $sent, $display_score );
    $short_summary  = ironphantom_get_short_summary( $risk_level, $motivi, $sent, $has_card_testing_pattern, $card_testing_pattern );
    $signals        = ironphantom_get_detected_transaction_signals( $motivi );
    $checks         = ironphantom_get_suggested_checks( $risk_level, $sent, $display_score );
    ?>

    <div class="ironphantom-order-risk-card ironphantom-risk-<?php echo esc_attr( $risk_class ); ?> ironphantom-score-<?php echo esc_attr( $score_class ); ?>">

        <div class="ironphantom-order-risk-card__top">
            <div class="ironphantom-order-risk-card__icon">IP</div>

            <div class="ironphantom-order-risk-card__title">
                <strong><?php esc_html_e( 'IronPhantom Checkout Insight', 'ironphantom-antifraud' ); ?></strong>
                <span><?php esc_html_e( 'Order review support.', 'ironphantom-antifraud' ); ?></span>
            </div>
        </div>

        <div class="ironphantom-order-risk-card__status">
            <span class="ironphantom-order-risk-card__badge">
                <?php echo esc_html( $risk_label ); ?>
            </span>
        </div>

        <div class="ironphantom-order-risk-card__section ironphantom-order-risk-card__score">
            <span><?php echo esc_html( $score_label ); ?></span>

            <strong>
                <span class="ironphantom-review-score-dot"></span>
                <?php echo esc_html( $display_score ); ?>%
            </strong>
        </div>

        <div class="ironphantom-order-risk-card__section">
            <span><?php esc_html_e( 'Recommendation', 'ironphantom-antifraud' ); ?></span>
            <strong><?php echo esc_html( $recommendation ); ?></strong>
            <p><?php echo esc_html( $short_summary ); ?></p>
        </div>

        <?php if ( ! empty( $checks ) ) : ?>
            <div class="ironphantom-order-risk-card__section ironphantom-order-risk-card__signals">
                <span><?php esc_html_e( 'Suggested checks', 'ironphantom-antifraud' ); ?></span>

                <ul>
                    <?php foreach ( $checks as $check ) : ?>
                        <li><?php echo esc_html( $check ); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <details class="ironphantom-order-risk-card__details">
            <summary><?php esc_html_e( 'Signals', 'ironphantom-antifraud' ); ?></summary>

            <?php if ( ! empty( $signals ) ) : ?>
                <ul>
                    <?php foreach ( $signals as $signal ) : ?>
                        <li><?php echo esc_html( $signal ); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else : ?>
                <p><?php esc_html_e( 'No relevant transaction signals detected.', 'ironphantom-antifraud' ); ?></p>
            <?php endif; ?>
        </details>

        <details class="ironphantom-order-risk-card__details">
            <summary><?php esc_html_e( 'Technical details', 'ironphantom-antifraud' ); ?></summary>

            <div class="ironphantom-order-risk-card__section">
                <span><?php esc_html_e( 'Analysis status', 'ironphantom-antifraud' ); ?></span>
                <strong>
                    <?php
                    echo $sent
                        ? esc_html__( 'Analyzed', 'ironphantom-antifraud' )
                        : esc_html__( 'Pending / not sent yet', 'ironphantom-antifraud' );
                    ?>
                </strong>
            </div>

            <div class="ironphantom-order-risk-card__section">
                <span><?php esc_html_e( 'Transaction ID', 'ironphantom-antifraud' ); ?></span>
                <strong><?php echo esc_html( $tx_id ? $tx_id : 'Not available' ); ?></strong>
            </div>

            <?php if ( $has_card_testing_pattern ) : ?>
                <div class="ironphantom-order-risk-card__section">
                    <span><?php esc_html_e( 'Recent activity', 'ironphantom-antifraud' ); ?></span>
                    <strong>
                        <?php
                        printf(
                             /* translators: 1: number of recent attempts, 2: time window in minutes. */
                            esc_html__( '%1$s attempts in %2$s minutes', 'ironphantom-antifraud' ),
                            esc_html( $recent_attempts_count ? $recent_attempts_count : 0 ),
                            esc_html( $pattern_window_minutes ? $pattern_window_minutes : 15 )
                        );
                        ?>
                    </strong>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $motivi ) ) : ?>
                <div class="ironphantom-order-risk-card__section ironphantom-order-risk-card__signals">
                    <span><?php esc_html_e( 'Raw reason', 'ironphantom-antifraud' ); ?></span>
                    <p><?php echo esc_html( wp_strip_all_tags( $motivi ) ); ?></p>
                </div>
            <?php endif; ?>
        </details>

        <div class="ironphantom-order-risk-card__hint">
            <?php esc_html_e( 'Use this insight before fulfillment or manual review.', 'ironphantom-antifraud' ); ?>
        </div>

    </div>

    <?php
}

if ( ! function_exists( 'ironphantom_get_review_score' ) ) {
    /**
     * Get compact review score for the metabox.
     *
     * @param string $risk_level   Stored risk level.
     * @param mixed  $stored_score Optional stored score.
     * @param string $motivi       Raw stored reason.
     * @return int
     */
    function ironphantom_get_review_score( $risk_level, $stored_score = '', $motivi = '' ) {
        if ( '' !== $stored_score && is_numeric( $stored_score ) ) {
            $score = (float) $stored_score;

            /*
             * If score is stored as 0.90, convert it to 90.
             */
            if ( $score <= 1 ) {
                $score = $score * 100;
            }

            return max( 0, min( 100, absint( round( $score ) ) ) );
        }

        $motivi_lower = strtolower( wp_strip_all_tags( (string) $motivi ) );

        $has_network = (
            false !== strpos( $motivi_lower, 'proxy' ) ||
            false !== strpos( $motivi_lower, 'vpn' ) ||
            false !== strpos( $motivi_lower, 'tor' )
        );

        $has_email = (
            false !== strpos( $motivi_lower, 'email leak' ) ||
            false !== strpos( $motivi_lower, 'email exposure' ) ||
            false !== strpos( $motivi_lower, 'leak' )
        );

        $has_hosting = (
            false !== strpos( $motivi_lower, 'hosting' ) ||
            false !== strpos( $motivi_lower, 'datacenter' ) ||
            false !== strpos( $motivi_lower, 'data center' ) ||
            false !== strpos( $motivi_lower, 'asn' )
        );

        $has_ip_email_compromised = (
            false !== strpos( $motivi_lower, 'ip + email compromised' ) ||
            false !== strpos( $motivi_lower, 'ip and email compromised' )
        );

        /*
         * Signal-based score.
         * This keeps the score useful without making VPN/email cases look like confirmed fraud.
         */
        if ( $has_network && $has_email && $has_ip_email_compromised ) {
            return 70;
        }

        if ( $has_network && $has_email ) {
            return 65;
        }

        if ( $has_network && $has_hosting ) {
            return 60;
        }

        if ( $has_network ) {
            return 45;
        }

        if ( $has_email ) {
            return 45;
        }

        if ( $has_hosting ) {
            return 40;
        }

        /*
         * Fallback only when no readable signal is available.
         */
        switch ( $risk_level ) {
            case 'block':
            case 'deny':
                return 90;

            case 'alert':
            case 'high':
                return 75;

            case 'review':
            case 'medium':
            case 'escrow':
                return 55;

            case 'allow':
            case 'low':
            case 'safe':
            case 'clean':
                return 15;

            case 'not_analyzed':
            default:
                return 0;
        }
    }
}

if ( ! function_exists( 'ironphantom_get_short_recommendation' ) ) {
    /**
     * Get short merchant-friendly recommendation.
     *
     * @param string $risk_level   Stored risk level.
     * @param mixed  $sent         Whether the order was analyzed.
     * @param int    $review_score Display review score.
     * @return string
     */
    function ironphantom_get_short_recommendation( $risk_level, $sent, $review_score = 0 ) {
        if ( ! $sent || 'not_analyzed' === $risk_level ) {
            return __( 'Pending analysis', 'ironphantom-antifraud' );
        }

        if ( $review_score >= 80 ) {
            return __( 'Manual review suggested', 'ironphantom-antifraud' );
        }

        if ( $review_score >= 45 ) {
            return __( 'Review suggested', 'ironphantom-antifraud' );
        }

        return __( 'Looks normal', 'ironphantom-antifraud' );
    }
}

if ( ! function_exists( 'ironphantom_get_short_summary' ) ) {
    /**
     * Get compact summary for the metabox.
     *
     * @param string $risk_level Stored risk level.
     * @param string $motivi     Raw stored reason.
     * @param mixed  $sent       Whether the order was analyzed.
     * @return string
     */
    function ironphantom_get_short_summary( $risk_level, $motivi, $sent, $has_card_testing_pattern = false, $card_testing_pattern = '' ) {
        if ( ! $sent || 'not_analyzed' === $risk_level ) {
            return __( 'Checkout insight is not available yet.', 'ironphantom-antifraud' );
        }

        if ( $has_card_testing_pattern ) {
            if ( 'strong_repeated_checkout_activity' === $card_testing_pattern ) {
                return __( 'Strong repeated checkout pattern found.', 'ironphantom-antifraud' );
            }

            return __( 'Repeated checkout pattern found.', 'ironphantom-antifraud' );
        }

        $motivi_lower = strtolower( wp_strip_all_tags( (string) $motivi ) );

        $has_network = (
            false !== strpos( $motivi_lower, 'proxy' ) ||
            false !== strpos( $motivi_lower, 'vpn' ) ||
            false !== strpos( $motivi_lower, 'tor' )
        );

        $has_email = (
            false !== strpos( $motivi_lower, 'email leak' ) ||
            false !== strpos( $motivi_lower, 'email exposure' ) ||
            false !== strpos( $motivi_lower, 'leak' )
        );

        $has_hosting = (
            false !== strpos( $motivi_lower, 'hosting' ) ||
            false !== strpos( $motivi_lower, 'datacenter' ) ||
            false !== strpos( $motivi_lower, 'data center' ) ||
            false !== strpos( $motivi_lower, 'asn' )
        );

        if ( $has_network && $has_email ) {
            return __( 'Network and email signals found.', 'ironphantom-antifraud' );
        }

        if ( $has_network ) {
            return __( 'Network reputation signal found.', 'ironphantom-antifraud' );
        }

        if ( $has_email ) {
            return __( 'Email reputation signal found.', 'ironphantom-antifraud' );
        }

        if ( $has_hosting ) {
            return __( 'Hosting network signal found.', 'ironphantom-antifraud' );
        }

        switch ( $risk_level ) {
            case 'block':
            case 'deny':
            case 'alert':
            case 'high':
                return __( 'Multiple checkout signals found.', 'ironphantom-antifraud' );

            case 'review':
            case 'medium':
            case 'escrow':
                return __( 'Some checkout signals found.', 'ironphantom-antifraud' );

            case 'allow':
            case 'low':
            case 'safe':
            case 'clean':
                return __( 'No relevant checkout signals detected.', 'ironphantom-antifraud' );

            default:
                return __( 'Checkout insight available.', 'ironphantom-antifraud' );
        }
    }
}

if ( ! function_exists( 'ironphantom_get_detected_transaction_signals' ) ) {
    /**
     * Get detected transaction signals.
     *
     * Shows only detected signals, not missing checks.
     *
     * @param string $motivi Raw stored reason.
     * @return array
     */
    function ironphantom_get_detected_transaction_signals( $motivi ) {
        $motivi_lower = strtolower( wp_strip_all_tags( (string) $motivi ) );

        $signals = array();

        if (
            false !== strpos( $motivi_lower, 'proxy' ) ||
            false !== strpos( $motivi_lower, 'vpn' ) ||
            false !== strpos( $motivi_lower, 'tor' )
        ) {
            $signals[] = __( 'Network reputation', 'ironphantom-antifraud' );
        }

        if (
            false !== strpos( $motivi_lower, 'email leak' ) ||
            false !== strpos( $motivi_lower, 'email exposure' ) ||
            false !== strpos( $motivi_lower, 'leak' )
        ) {
            $signals[] = __( 'Email reputation', 'ironphantom-antifraud' );
        }

        if (
            false !== strpos( $motivi_lower, 'hosting' ) ||
            false !== strpos( $motivi_lower, 'datacenter' ) ||
            false !== strpos( $motivi_lower, 'data center' ) ||
            false !== strpos( $motivi_lower, 'asn' )
        ) {
            $signals[] = __( 'Network origin', 'ironphantom-antifraud' );
        }

        return array_unique( $signals );
    }
}

if ( ! function_exists( 'ironphantom_get_suggested_checks' ) ) {
    /**
     * Get compact merchant checklist.
     *
     * @param string $risk_level   Stored risk level.
     * @param mixed  $sent         Whether the order was analyzed.
     * @param int    $review_score Display review score.
     * @return array
     */
    function ironphantom_get_suggested_checks( $risk_level, $sent, $review_score = 0 ) {
        if ( ! $sent || 'not_analyzed' === $risk_level ) {
            return array(
                __( 'Wait for analysis', 'ironphantom-antifraud' ),
            );
        }

        if ( $review_score < 45 ) {
            return array(
                __( 'Process normally', 'ironphantom-antifraud' ),
            );
        }

        $checks = array(
            __( 'Customer details', 'ironphantom-antifraud' ),
            __( 'Order value', 'ironphantom-antifraud' ),
            __( 'Billing / shipping match', 'ironphantom-antifraud' ),
        );

        if ( $review_score >= 80 ) {
            $checks[] = __( 'Contact customer if needed', 'ironphantom-antifraud' );
        }

        return array_unique( $checks );
    }
}

if ( ! function_exists( 'ironphantom_get_score_class' ) ) {
    /**
     * Get score color class.
     *
     * Green: 0-44
     * Yellow: 45-79
     * Red: 80-100
     *
     * @param int $review_score Review score.
     * @return string
     */
    function ironphantom_get_score_class( $review_score ) {
        $review_score = absint( $review_score );

        if ( $review_score >= 80 ) {
            return 'red';
        }

        if ( $review_score >= 45 ) {
            return 'yellow';
        }

        return 'green';
    }
}

if ( ! function_exists( 'ironphantom_format_checkout_recommendation' ) ) {
    /**
     * Format backend checkout recommendation for the metabox.
     *
     * @param string $recommendation Backend recommendation key.
     * @return string
     */
    function ironphantom_format_checkout_recommendation( $recommendation ) {
        $recommendation = strtolower( trim( sanitize_text_field( (string) $recommendation ) ) );

        switch ( $recommendation ) {
            case 'manual_review_suggested':
                return __( 'Manual review suggested', 'ironphantom-antifraud' );

            case 'review_suggested':
                return __( 'Review suggested', 'ironphantom-antifraud' );

            case 'light_review':
            default:
                return __( 'Looks normal', 'ironphantom-antifraud' );
        }
    }
}
