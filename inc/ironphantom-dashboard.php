<?php
// inc/ironphantom-dashboard.php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'IronPhantom_Dashboard' ) ) {

    /**
     * IronPhantom Dashboard Renderer
     *
     * OOP wrapper for rendering the admin dashboard page while preserving
     * the existing structure, HTML IDs/classes, and public entry point.
     */
    class IronPhantom_Dashboard {

        /**
         * Current SaaS mode.
         *
         * @var string
         */
        private $mode = 'free';

        /**
         * Whether the current Pro mode is a 14-day trial.
         *
         * @var bool
         */
        private $is_trial = false;

        /**
         * Constructor.
         *
         * Resolves the SaaS mode from the remote backend if available.
         */
        public function __construct() {
            $this->mode = function_exists( 'ironphantom_get_remote_mode' )
                ? ironphantom_get_remote_mode()
                : 'free';

            $this->is_trial = function_exists( 'ironphantom_is_trial_mode' )
                ? (bool) ironphantom_is_trial_mode()
                : false;
        }

        /**
         * Render the full dashboard page.
         *
         * @return void
         */
        public function render_page() {
            ?>
            <div
                class="ironphantom-dashboard"
                data-ip-mode="<?php echo esc_attr( $this->mode ); ?>"
                data-ip-trial-active="<?php echo $this->is_trial ? '1' : '0'; ?>"
            >
                <?php $this->render_header(); ?>
                <?php $this->render_sensor_section(); ?>
                <?php $this->render_transactions_section(); ?>
                <?php $this->render_top_stats(); ?>
                <?php $this->render_bottom_stats(); ?>
                <?php $this->render_footer(); ?>
                <?php $this->render_pro_upgrade_modal(); ?>
                <?php $this->render_pro_trial_modal(); ?>
                <?php $this->render_verify_trial_modal(); ?>
            </div>
            <?php
        }

        /**
         * Render the dashboard header.
         *
         * @return void
         */
        private function render_header() {
            ?>
            <!-- ================= HEADER ================= -->
            <header class="ip-header">
                <div class="ip-header-content">
                    <h1><?php echo esc_html__( 'IRONPHANTOM FRAUD DEFENSE', 'ironphantom-antifraud' ); ?></h1>
                    <div class="ip-subtitle">
                        <?php echo esc_html__( 'REAL-TIME TRANSACTION MONITORING & THREAT ANALYSIS', 'ironphantom-antifraud' ); ?>
                    </div>
                </div>

                <div class="ip-status">
                    <?php if ( $this->mode === 'pro' ) : ?>
                        <?php echo esc_html__( 'IRONPHANTOM PRO', 'ironphantom-antifraud' ); ?>
                        <span class="ip-status-sub">
                            <?php echo esc_html__( 'Full Protection Active', 'ironphantom-antifraud' ); ?>
                        </span>
                    <?php else : ?>
                        <?php echo esc_html__( 'IRONPHANTOM FREE', 'ironphantom-antifraud' ); ?>
                        <span class="ip-status-sub">
                            <?php echo esc_html__( 'Core Protection Active', 'ironphantom-antifraud' ); ?>
                        </span>
                    <?php endif; ?>

                    <div
                        class="ip-free-upgrade-wrap"
                        <?php if ( $this->mode === 'pro' ) : ?>style="display:none;"<?php endif; ?>
                    >
                        <button id="ip-upgrade-pro-btn" class="ip-upgrade-pro-btn" type="button">
                            <span class="ip-upgrade-pro-btn-label">
                                <?php echo esc_html__( 'Try Pro Free for 14 Days', 'ironphantom-antifraud' ); ?>
                            </span>
                        </button>
                    </div>
                </div>
            </header>
            <?php
        }

        /**
         * Render the behavioral sensor section.
         *
         * @return void
         */
        private function render_sensor_section() {
            $sensor_enabled = get_option( IRONPHANTOM_OPT_SENSOR_ENABLED, '0' );
            ?>
            <!-- ================= SENSOR CONTROLS ================= -->
            <section class="ip-sensor-section">
                <div class="ip-stat-card ip-sensor-card">
                    <div class="ip-stat-header">
                        <span class="ip-stat-title">
                            <?php echo esc_html__( 'Behavioral Sensor', 'ironphantom-antifraud' ); ?>
                        </span>

                        <span class="ip-stat-badge" id="ip-sensor-badge">
                            <?php
                            echo ( $sensor_enabled === '1' )
                                ? esc_html__( 'Enabled', 'ironphantom-antifraud' )
                                : esc_html__( 'Disabled', 'ironphantom-antifraud' );
                            ?>
                        </span>
                    </div>

                    <ul class="ip-stat-list">
                        <li>
                            <?php echo esc_html__( 'Frontend Telemetry:', 'ironphantom-antifraud' ); ?>
                            <strong id="ip-sensor-status-text">
                                <?php
                                echo ( $sensor_enabled === '1' )
                                    ? esc_html__( 'Active', 'ironphantom-antifraud' )
                                    : esc_html__( 'Inactive', 'ironphantom-antifraud' );
                                ?>
                            </strong>
                        </li>
                    </ul>

                    <div class="ip-modal-actions ip-sensor-toggle-wrap">
                        <label for="ip-sensor-toggle" class="ip-toggle-label">
                            <input
                                type="checkbox"
                                id="ip-sensor-toggle"
                                <?php checked( $sensor_enabled, '1' ); ?>
                            />
                            <span>
                                <?php echo esc_html__( 'Enable Behavioral Sensor', 'ironphantom-antifraud' ); ?>
                            </span>
                        </label>
                    </div>

                    <p class="ip-sensor-description">
                        <?php echo esc_html__( 'Activates secure telemetry for advanced fraud and bot intelligence.', 'ironphantom-antifraud' ); ?>
                    </p>
                </div>
            </section>
            <?php
        }

        /**
         * Render the live transactions monitoring section.
         *
         * @return void
         */
        private function render_transactions_section() {
            ?>
            <!-- ================= TRANSACTIONS ================= -->
            <section class="ip-transactions-section">
                <div class="ip-transactions-header">
                    <h3 class="ip-section-title">
                        <?php echo esc_html__( 'Live Transactions Monitoring', 'ironphantom-antifraud' ); ?>
                    </h3>

                    <div class="ip-actions">
                        <button id="ip-export" type="button">
                            <?php echo esc_html__( 'Export', 'ironphantom-antifraud' ); ?>
                        </button>
                        <button id="ip-delete" type="button">
                            <?php echo esc_html__( 'Delete', 'ironphantom-antifraud' ); ?>
                        </button>
                    </div>
                </div>

                <div class="ip-table-wrapper">
                    <table class="ip-transactions-table" style="display:none;">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="ip-select-all" class="ip-checkbox"></th>
                                <th>Transaction ID</th>
                                <th>Date</th>
                                <th>User ID</th>
                                <th>Password</th>
                                <th>Amount</th>
                                <th>Reasons</th>
                                <th>Status</th>
                                <!-- ACTION COLUMN (used by JS, Phase 1) -->
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="ip-tbody">
                            <!-- Populated via JS -->
                        </tbody>
                    </table>

                    <div id="ip-empty-placeholder" class="ironphantom-empty-state" style="display:none;">
                        <div class="empty-icon">
                            <svg viewBox="0 0 72 72" fill="none" aria-hidden="true" class="ip-empty-shield-svg">
                                <path
                                    class="ip-shield-main"
                                    d="M36 7L57 15V31C57 45.5 48.2 58.2 36 65C23.8 58.2 15 45.5 15 31V15L36 7Z"
                                />

                                <path
                                    class="ip-shield-soft"
                                    d="M36 14L50 19.5V31.5C50 42.5 44.1 52.2 36 58C27.9 52.2 22 42.5 22 31.5V19.5L36 14Z"
                                />

                                <path
                                    class="ip-shield-accent"
                                    d="M27.5 35.5L33.2 41.2L45 28.8"
                                />

                                <path class="ip-shield-signal" d="M28 11V6" />
                                <path class="ip-shield-signal" d="M44 11V6" />
                            </svg>
                        </div>

                        <div class="empty-title">No critical transactions detected</div>
                        <div class="empty-subtitle">Monitoring active • Real-time analysis enabled</div>
                    </div>
                </div>
            </section>
            <?php
        }

        /**
         * Render the top stats cards.
         *
         * @return void
         */
        private function render_top_stats() {
            ?>
            <!-- ================= TOP STATS ================= -->
            <section class="ip-stats">

                <!-- CEREBRUS-X STATUS -->
                <div class="ip-stat-card">
                    <div class="ip-stat-header">
                        <span class="ip-stat-title">Cerebrus-X</span>
                        <span class="ip-stat-badge">—</span>
                    </div>
                    <ul class="ip-stat-list">
                        <li>Behavioral Engine: <strong>—</strong></li>
                        <li>Anomaly Detection: <strong>—</strong></li>
                        <li>Learning Mode: <strong>—</strong></li>
                    </ul>
                </div>
                <!-- BOT MITIGATION / MONITORING OVERVIEW -->
                <div class="ip-stat-card" id="alerts-live-card">
                    <div class="ip-stat-header">
                        <span class="ip-stat-title" id="alerts-live-title">Bot Mitigation Overview</span>
                        <span class="ip-stat-badge" id="alerts-live-badge"></span>
                    </div>

                    <ul class="ip-stat-list">
                       <li>
                           <span class="ip-alert-row-label">High-Risk Mitigated:</span>
                           <strong>—</strong>
                       </li>
                       <li>
                           <span class="ip-alert-row-label">Medium-Risk Mitigated:</span>
                           <strong>—</strong>
                       </li>
                       <li>
                           <span class="ip-alert-row-label">Last Detection:</span>
                           <strong>—</strong>
                       </li>
                   </ul>

                   <p class="ip-alert-free-note" id="alerts-live-note" style="display:none;">
                      Monitor Mode: scanning for suspicious bot patterns.
                   </p>
                </div>

                <!-- SYSTEM STATUS -->
                <div class="ip-stat-card">
                    <div class="ip-stat-header">
                        <span class="ip-stat-title">System Status</span>
                        <span class="ip-stat-badge">—</span>
                    </div>
                    <ul class="ip-stat-list">
                        <li>API Connection: <strong>—</strong></li>
                        <li>Database Sync: <strong>—</strong></li>
                        <li>Latency: <strong>—</strong></li>
                    </ul>
                </div>

            </section>
            <?php
        }

        /**
         * Render the bottom stats cards.
         *
         * @return void
         */
        private function render_bottom_stats() {
            ?>
            <!-- ================= BOTTOM STATS ================= -->
            <section class="ip-stats">

                <!-- CEREBRUS-X ALERT -->
                <div class="ip-stat-card" id="cerebrusx-card">
                    <div class="ip-stat-header">
                        <span class="ip-stat-title">Cerebrus-X Alert</span>
                        <span class="ip-stat-badge">—</span>
                    </div>

                    <ul class="ip-stat-list" id="cerebrusx-demo">
                        <li>Monitoring User: <strong id="cx-user">—</strong></li>
                        <li>Risk Score: <strong id="cx-score">—</strong></li>
                        <li>Risk Level: <strong id="cx-level">—</strong></li>
                        <li>Decision Hint: <strong id="cx-decision">—</strong></li>
                        <li>Trend: <strong id="cx-trend">—</strong></li>
                        <li>Pattern Analysis: <strong id="cx-pattern">—</strong></li>
                        <li>Confidence Level: <strong id="cx-confidence">—</strong></li>
                        <li>
                            <div class="cerebrus-progress" id="cx-progress"></div>
                        </li>
                        <li class="cx-demo-label">Behavioral Risk Engine • Live Analysis</li>
                    </ul>
                </div>

                <!-- SYSTEM CHECK -->
                <div class="ip-stat-card" id="ip-system-card">
                    <div class="ip-stat-title">System Check</div>
                    <div class="ip-stat-value" id="ip-system-status">Idle</div>

                    <ul class="ip-system-list" id="ip-system-list">
                        <li data-check="php">
                            <span class="label">PHP Version</span>
                            <span class="state">—</span>
                        </li>
                        <li data-check="curl">
                            <span class="label">cURL Availability</span>
                            <span class="state">—</span>
                        </li>
                        <li data-check="firewall">
                            <span class="label">Firewall / Network</span>
                            <span class="state">—</span>
                        </li>
                        <li data-check="waf">
                            <span class="label">WAF Detection</span>
                            <span class="state">—</span>
                        </li>
                    </ul>

                    <button class="ip-system-btn" id="ip-run-system-check" type="button">
                        Run Check
                    </button>
                </div>

                <!-- SUSPICIOUS ACTIVITY -->
                <div class="ip-stat-card" id="suspicious-activity-card">
                    <div class="ip-stat-header">
                        <span class="ip-stat-title">Suspicious Activity Monitor</span>
                    </div>

                    <ul class="ip-stat-list">
                        <li>Multiple Payment Attempts: <strong id="sa-attempts">—</strong></li>
                        <li>Possible Card Testing: <strong id="sa-card-testing">—</strong></li>
                        <li>Ghost Orders Pattern: <strong id="sa-ghost-orders">—</strong></li>
                        <li>Current Focus: <strong id="sa-focus">—</strong></li>
                    </ul>
                </div>

            </section>
            <?php
        }

        /**
         * Render the dashboard footer.
         *
         * @return void
         */
        private function render_footer() {
            ?>
            <!-- ================= FOOTER ================= -->
            <footer class="ip-footer">
               <div class="ip-footer-content">
                <div class="ip-footer-support">
                 <a href="mailto:security@redflagai.tech">security@redflagai.tech</a>
               </div>
              </div>
            </footer>
          <?php
        }

        /**
         * Render the Pro upgrade modal.
         *
         * @return void
         */
        private function render_pro_upgrade_modal() {
            ?>
            <!-- ================= PRO UPGRADE MODAL ================= -->
            <div id="ip-pro-modal" class="ip-modal">
                <div class="ip-modal-content">

                    <div class="ip-modal-lock">
                         <span>🔐</span>
                    </div>

                    <h3>Advanced Identity Protection</h3>

                    <p>
                       Identity verification is available in the <b>IronPhantom Pro</b> plan.
                       Upgrade to enable real-time customer verification and advanced fraud protection.
                    </p>

                    <div class="ip-modal-actions">
                        <button id="ip-modal-close" type="button">Close</button>
                    </div>

                 </div>
            </div>
            <?php
        }

        /**
         * Render the 14-day Pro trial confirmation modal.
         *
         * @return void
         */
        private function render_pro_trial_modal() {
            ?>
            <!-- ================= PRO TRIAL MODAL ================= -->
            <div id="ip-pro-trial-modal" class="ip-modal" aria-hidden="true">
                <div class="ip-modal-content ip-trial-modal-content">

                    <button id="ip-trial-modal-x" class="ip-modal-x" type="button" aria-label="Close">
                        ×
                    </button>

                    <div class="ip-modal-lock">
                         <span>🔐</span>
                    </div>

                    <h3>Activate IronPhantom Pro — 14-Day Free Trial</h3>

                    <p class="ip-trial-intro">
                        Test the advanced protection layer of <b>IronPhantom Pro</b> for <b>14 days at no cost</b>.
                    </p>

                    <ul class="ip-trial-benefits">
                        <li><strong>Automated Mitigation</strong> against suspicious bot activity</li>
                        <li><strong>Verify User Preview</strong> — real identity verification requests are disabled during the 14-day trial</li>
                        <li><strong>Pro fraud enforcement</strong> and enhanced security response</li>
                        <li><strong>Advanced protection features</strong> reserved for Pro merchants</li>
                    </ul>

                    <div class="ip-trial-note">
                        <p><strong>No payment required today.</strong></p>
                        <p>No automatic charge will be applied.</p>
                        <p>
                            At the end of the 14-day trial, your account will automatically return to
                            <strong>Free</strong> unless you choose to upgrade.
                        </p>
                    </div>

                    <label class="ip-trial-checkbox">
                        <input type="checkbox" id="ip-trial-privacy-check">
                        <span>
                            I have read and accept the
                            <a href="https://redflagai.tech/privacy-policy" target="_blank" rel="noopener noreferrer">
                                Privacy Policy
                            </a>
                        </span>
                    </label>

                    <div class="ip-modal-actions">
                        <button id="ip-trial-modal-close" type="button">Close</button>
                        <button id="ip-confirm-trial" type="button" disabled>
                            Activate Free Trial
                        </button>
                    </div>

                 </div>
            </div>
            <?php
        }

        /**
         * Render the Verify User trial-disabled modal.
         *
         * @return void
         */
        private function render_verify_trial_modal() {
            ?>
            <!-- ================= VERIFY USER TRIAL MODAL ================= -->
            <div id="ip-verify-trial-modal" class="ip-modal" aria-hidden="true">
                <div class="ip-modal-content ip-verify-trial-content">

                    <button
                        type="button"
                        class="ip-modal-x"
                        data-ip-close-verify-trial
                        aria-label="<?php echo esc_attr__( 'Close', 'ironphantom-antifraud' ); ?>"
                    >
                        ×
                    </button>

                    <div class="ip-modal-lock">
                         <span>🔒</span>
                    </div>

                    <h3>
                        <?php echo esc_html__( 'Verify User is disabled during the 14-day Pro Trial', 'ironphantom-antifraud' ); ?>
                    </h3>

                    <p>
                        <?php echo esc_html__( 'Verify User is available in IronPhantom Pro, but real identity verification requests are disabled during the 14-day trial.', 'ironphantom-antifraud' ); ?>
                    </p>

                    <p>
                        <?php echo esc_html__( 'This prevents misuse and avoids sending unnecessary verification requests to customers while the merchant is testing the platform.', 'ironphantom-antifraud' ); ?>
                    </p>

                    <p>
                        <?php echo esc_html__( 'As described in the README, IronPhantom provides decision-support information. It does not automatically block payments, cancel orders, refund orders, or stop shipments. The final decision always remains with the merchant.', 'ironphantom-antifraud' ); ?>
                    </p>

                    <div class="ip-modal-actions">
                        <button type="button" data-ip-close-verify-trial>
                            <?php echo esc_html__( 'I understand', 'ironphantom-antifraud' ); ?>
                        </button>
                    </div>

                 </div>
            </div>
            <?php
        }
    }
}

if ( ! function_exists( 'ironphantom_render_dashboard_page' ) ) {

    /**
     * Backward-compatible public renderer function.
     *
     * Keeps the original function name intact while delegating
     * rendering to the OOP dashboard class.
     *
     * @return void
     */
    function ironphantom_render_dashboard_page() {

        $api_key    = get_option( 'ironphantom_api_key', '' );
        $is_enabled = get_option( 'ironphantom_enabled', 'no' );

        /*
         * If IronPhantom is not configured yet, show the activation wizard
         * instead of loading the dashboard.
         */
        if ( empty( $api_key ) || $is_enabled !== 'yes' ) {
            $modal_path = __DIR__ . '/modal.php';

            if ( file_exists( $modal_path ) ) {
                include $modal_path;
            }

            return;
        }

        $dashboard = new IronPhantom_Dashboard();
        $dashboard->render_page();
    }
}
