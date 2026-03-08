<?php
/**
 * IronPhantom Pro – Upgrade & Payment Page
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'ironphantom_render_pro_coming_soon_page' ) ) {

function ironphantom_render_pro_coming_soon_page() {

    $logo = plugin_dir_url( __FILE__ ) . '../assets/img/my_logo.png';
    $stripe_url = 'https://stripe.com/';
    ?>

<div class="ironpro-page">

    <!-- HERO -->
    <section class="ironpro-hero">
        <img src="<?php echo esc_url( $logo ); ?>" class="ironpro-logo" alt="IronPhantom Logo">

        <h1 class="ironpro-title">
            IRONPHANTOM <span>PRO</span>
        </h1>

        <p class="ironpro-subtitle">
            Advanced anti-chargeback protection powered by Cerebrus-X.
            Unlock behavioural pattern analysis, high-value transaction monitoring
            and intelligent fraud signals designed for serious WooCommerce merchants.
        </p>

        <div class="ironpro-badge">🔐 UPGRADE REQUIRED</div>
    </section>

    <!-- CONTENT -->
    <section class="ironpro-content">

        <div class="ironpro-grid">

            <article class="ironpro-card">
                <h3>⚡ What you unlock with Pro</h3>
                <ul>
                    <li>🧠 Cerebrus-X behavioural pattern engine</li>
                    <li>💰 High-value order protection & thresholds</li>
                    <li>🔔 Intelligent fraud notifications</li>
                    <li>🧾 Chargeback evidence & decision tracking</li>
                    <li>📊 Advanced risk visibility inside the dashboard</li>
                </ul>
            </article>

            <article class="ironpro-card">
                <h3>🎯 Designed for merchants who</h3>
                <ul>
                    <li>Handle higher-value WooCommerce orders</li>
                    <li>Want to reduce disputes before shipping</li>
                    <li>Need behavioural fraud detection, not static rules</li>
                    <li>Prefer prevention over refunds & chargebacks</li>
                </ul>
            </article>

        </div>

        <!-- CTA -->
        <div class="ironpro-cta-box">
            <h2>Upgrade to IronPhantom Pro</h2>

            <div class="ironpro-price">€XX / month</div>
            <div class="ironpro-price-note">
                Secure payment via Stripe • Cancel anytime • No card data stored by IronPhantom
            </div>

            <a href="<?php echo esc_url( $stripe_url ); ?>"
               class="ironpro-btn"
               target="_blank"
               rel="noopener noreferrer">
                🔴 Upgrade with Stripe
            </a>
        </div>

        <div class="ironpro-footer">
            IronPhantom Pro builds on top of the Free protection you are already using.<br>
            Payments are securely processed by Stripe. IronPhantom never stores card data.<br>
            GDPR & privacy-first by design.
        </div>

    </section>

</div>

<?php
}

}
