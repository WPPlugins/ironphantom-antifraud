<?php
/**
 * IronPhantom Pro - Coming Soon (Admin Page)
 * Questa pagina viene richiamata dal submenu registrato in system-check.php
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render della pagina "IronPhantom Pro"
 */
function ironphantom_render_pro_coming_soon_page() {

    $logo = plugin_dir_url( __FILE__ ) . '../assets/img/my_logo.png';
    ?>

    <div class="wrap ironphantom-pro-page">

        <!-- HERO -->
        <section class="ironpro-hero">

            <div class="ironpro-logo-wrapper">
                <img src="<?php echo esc_url( $logo ); ?>" alt="IronPhantom Logo" class="ironpro-logo">
            </div>

            <h1 class="ironpro-title">
                IRONPHANTOM <span>PRO</span>
            </h1>

            <p class="ironpro-subtitle">
                The next behavioural fraud layer powered by Cerebrus-X, designed to deliver
                intelligent notifications when your store behaviour “doesn’t look normal”.
                Built on top of the current Free protection you are already using.
            </p>

            <div class="ironpro-badge">
                🔒 PRO • COMING SOON
            </div>
        </section>

        <!-- CONTENUTO PRINCIPALE -->
        <section class="ironpro-content">

            <!-- BLOCCO 1: COS'È PRO -->
            <article class="ironpro-card">
                <h2> What is IronPhantom Pro?</h2>
                <p>
                    IronPhantom Pro is the planned premium evolution of your current protection layer.
                    While the Free version already connects your store to MGFirewallAI for real-time
                    risk scoring and alerts, Pro is being designed to activate Cerebrus-X in
                    <strong>pattern mode</strong>, analysing values, recurrences and historical
                    behaviour across multiple orders.
                </p>
                <p>
                    Instead of looking at a single transaction in isolation, Pro will correlate
                    <strong>behavioural patterns, risk signals and card usage</strong> to
                    generate intelligent notifications when a situation starts to look abnormal.
                </p>
            </article>

            <!-- BLOCCO 2: COSA SBLOCCHI + PER CHI È -->
            <div class="ironpro-grid">

                <!-- CARD A: COSA SBLOCCHI -->
                <article class="ironpro-card">
                    <h3>⚡ What you will unlock with Pro</h3>
                    <ul>
                        <li>
                            🤖 <strong>Cerebrus-X Pattern Engine</strong><br>
                            Planned to analyse behavioural values (amount, timing, recurrence, user history)
                            and detect suspicious patterns instead of relying only on static rules.
                        </li>
                        <li>
                            🔔 <strong>Intelligent Notifications</strong><br>
                            Merchants will receive clearer alerts when Cerebrus-X detects
                            anomalies in the patterns — not just one-off “red flags”, but
                            behaviour that is starting to look unusual over time.
                        </li>
                        <li>
                            💳 <strong>Card BIN Intelligence</strong><br>
                            Pro will add card BIN information and, combined with existing
                            risk indicators, will help build a more complete picture around the payment.
                        </li>
                        <li>
                            🧩 <strong>Combined Risk View</strong><br>
                            Card BIN data, IP reputation, email status and other suspicious
                            patterns already available in the Free version are planned to be
                            correlated to show <strong>how serious the situation really is</strong>.
                        </li>
                        <li>
                            📈 <strong>Extended Pro Dashboard</strong><br>
                            A future, extended dashboard with behaviour trends, recurring risk patterns
                            and anomaly scores to help you understand “why” a notification was triggered.
                        </li>
                    </ul>
                    <p style="margin-top:8px;font-size:0.85rem;color:#ccc;">
                        All planned Pro features are designed with a privacy-first and GDPR-aware approach,
                        just like the current Free protection you are using.
                    </p>
                </article>

                <!-- CARD B: PER CHI È PENSATO -->
                <article class="ironpro-card">
                    <h3>🎯 Who is IronPhantom Pro for?</h3>
                    <ul>
                        <li>Stores that already see suspicious behaviour and potential fraud attempts.</li>
                        <li>Merchants who want to understand <strong>patterns over time</strong>, not only single alerts.</li>
                        <li>Shops handling higher-value orders or sensitive product categories.</li>
                        <li>Teams that want behavioural AI and BIN intelligence without building everything in-house.</li>
                    </ul>
                </article>

            </div>

            <!-- BLOCCO 3: ROADMAP -->
            <article class="ironpro-card">
                <h3>🧭 Pro Roadmap</h3>
                <p>
                    IronPhantom Pro is being developed on top of real data from real merchants
                    already using the Free version — not on pure simulation.
                    Cerebrus-X needs enough real-world signals to provide reliable patterns and
                    intelligent notifications.
                </p>
                <ul>
                    <li>
                        <strong>Phase 1 (active now)</strong> — Data collection from the Free version:
                        email, IP, password and transaction risk signals from live stores, plus current alerts
                        and explanations in your dashboard.
                    </li>
                    <li>
                        <strong>Phase 2 (in development)</strong> — Activation of behavioural pattern analysis:
                        Cerebrus-X starts correlating values and recurrences over time to build a pattern view.
                    </li>
                    <li>
                        <strong>Phase 3 (planned)</strong> — Card BIN intelligence and extended Pro dashboard:
                        a more complete risk picture around payments and user behaviour, with deeper insights
                        for Pro users.
                    </li>
                </ul>
            </article>

            <!-- BLOCCO 4: CTA EARLY ACCESS -->
            <article class="ironpro-card">
                <h3>🛡 Want early access to IronPhantom Pro?</h3>
                <p>
                    We are preparing the <strong>Pro Early Access Program</strong>.
                    A small group of merchants will be invited once the first Pro modules are ready,
                    with the goal of testing Cerebrus-X behavioural insights and the combined risk view
                    described in this roadmap.
                </p>
                <p>
                    There is no live Pro demo yet — this page is a preview of what is being built
                    on top of the current Free protection layer that you already have installed.
                </p>

                <div class="ironpro-cta-wrapper">
                    <a href="https://redflagai.tech/#contact"
                       target="_blank"
                       class="ironpro-cta ironpro-cta-primary">
                        👁‍🗨 Apply for Pro Early Access
                    </a>
                    <a href="https://redflagai.tech"
                       target="_blank"
                       class="ironpro-cta ironpro-cta-secondary">
                        Learn more about the Free version
                    </a>
                </div>
            </article>

            <!-- FOOTER NOTE -->
            <p class="ironpro-footer-note">
                IronPhantom Free already connects your store to MGFirewallAI to detect high-risk situations
                in real time. IronPhantom Pro will extend this foundation with Cerebrus-X pattern analysis,
                intelligent notifications and card BIN insights — giving you a clearer, fuller picture of
                every risky situation once the Pro modules are released.
            </p>

        </section>
    </div>

    <?php
}
