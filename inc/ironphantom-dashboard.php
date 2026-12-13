<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'IronPhantom_Dashboard' ) ) {

    class IronPhantom_Dashboard {

        private $mode = 'free';

        private $is_trial = false;

        private $trial_used = false;

        public function __construct() {
            $this->mode = function_exists( 'ironphantom_get_remote_mode' )
                ? ironphantom_get_remote_mode()
                : 'free';

            $this->is_trial = function_exists( 'ironphantom_is_trial_mode' )
                ? (bool) ironphantom_is_trial_mode()
                : false;

            $this->trial_used = get_option( 'ironphantom_trial_used', '0' ) === '1';
        }

        public function render_page() {
            ?>
            <div
                class="ironphantom-dashboard"
                data-ip-mode="<?php echo esc_attr( $this->mode ); ?>"
                data-ip-trial-active="<?php echo $this->is_trial ? '1' : '0'; ?>"
                data-ip-trial-used="<?php echo $this->trial_used ? '1' : '0'; ?>"
            >
                <?php $this->render_header(); ?>
                <?php $this->render_transactions_section(); ?>
                <?php $this->render_top_stats(); ?>
                <?php $this->render_bottom_stats(); ?>
                <?php $this->render_footer(); ?>
                <?php $this->render_pro_upgrade_modal(); ?>
                <?php $this->render_pro_trial_modal(); ?>
                <?php $this->render_pro_key_modal(); ?>
                <?php $this->render_verify_info_modal(); ?>
                <?php $this->render_identity_policy_modal(); ?>
                <?php $this->render_transaction_risk_insight_modal(); ?>
                <?php $this->render_bot_analysis_modal(); ?>
            </div>
            <?php
        }

        private function render_header() {
            ?>
            
            <header class="ip-header">
                <div class="ip-header-content">
                    <h1><?php echo esc_html__( 'IRONPHANTOM FRAUD DEFENSE', 'ironphantom-antifraud' ); ?></h1>
                    <div class="ip-subtitle">
                        <?php echo esc_html__( 'REAL-TIME TRANSACTION MONITORING & THREAT ANALYSIS', 'ironphantom-antifraud' ); ?>
                    </div>

                    <div class="ip-local-time" aria-label="Store local time">
                        <span class="ip-local-time-dot" aria-hidden="true"></span>
                        <span class="ip-local-time-label"><?php echo esc_html__( 'LOCAL TIME', 'ironphantom-antifraud' ); ?></span>
                        <span class="ip-local-time-clock" id="ip-local-time-clock">--:--:--</span>
                        <span class="ip-local-time-zone" id="ip-local-time-zone"></span>
                    </div>
                </div>

                <div class="ip-status">
                    <?php if ( $this->mode === 'pro' ) : ?>

                        <div class="ip-status-segment ip-status-pro">
                            <div class="ip-status-copy">
                                <span class="ip-status-main">
                                    <span class="ip-pro-name"><?php echo esc_html__( 'IRONPHANTOM', 'ironphantom-antifraud' ); ?></span>
                                    <span class="ip-pro-badge"><?php echo esc_html__( 'PRO', 'ironphantom-antifraud' ); ?></span>
                                </span>

                                <span class="ip-status-sub">
                                    <?php echo esc_html__( 'Full Protection Active', 'ironphantom-antifraud' ); ?>
                                </span>
                            </div>
                        </div>

                    <?php else : ?>

                        <div class="ip-status-segment ip-status-essential">
                            <div class="ip-status-copy">
                                <span class="ip-status-main ip-status-main-free">
                                    <?php echo esc_html__( 'IRONPHANTOM', 'ironphantom-antifraud' ); ?>
                                </span>

                                <span class="ip-status-sub">
                                    <?php echo esc_html__( 'ESSENTIAL PROTECTION', 'ironphantom-antifraud' ); ?>
                                </span>
                            </div>
                        </div>

                        <div class="ip-status-segment ip-status-core">

                            <span class="ip-enterprise-shield" aria-hidden="true">
                                <svg viewBox="0 0 24 28" focusable="false">
                                    <path d="M12 1.5L21 5V12.5C21 19 17.2 24 12 26.5C6.8 24 3 19 3 12.5V5L12 1.5Z"/>
                                    <path class="ip-shield-check" d="M7.8 13.8L10.5 16.5L16.7 9.8"/>
                                </svg>
                            </span>

                            <div class="ip-status-copy">
                                <span class="ip-status-heading">
                                    <?php echo esc_html__( 'CORE PROTECTION', 'ironphantom-antifraud' ); ?>
                                </span>

                                <span class="ip-core-active">
                                    <span class="ip-core-active-dot" aria-hidden="true"></span>
                                    <?php echo esc_html__( 'ACTIVE', 'ironphantom-antifraud' ); ?>
                                </span>
                            </div>

                        </div>

                        <div class="ip-free-upgrade-wrap">

                            <button id="ip-upgrade-pro-btn" class="ip-upgrade-pro-btn" type="button">

                                <span class="ip-enterprise-shield ip-enterprise-shield-pro" aria-hidden="true">
                                    <svg viewBox="0 0 24 28" focusable="false">
                                        <path d="M12 1.5L21 5V12.5C21 19 17.2 24 12 26.5C6.8 24 3 19 3 12.5V5L12 1.5Z"/>
                                        <path class="ip-shield-star" d="M12 7.3L13.5 10.4L17 10.9L14.5 13.3L15.1 16.8L12 15.2L8.9 16.8L9.5 13.3L7 10.9L10.5 10.4Z"/>
                                    </svg>
                                </span>

                                <span class="ip-upgrade-copy">

                                    <span class="ip-upgrade-pro-btn-label">
                                        <?php echo esc_html__( 'UPGRADE TO PRO', 'ironphantom-antifraud' ); ?>
                                    </span>

                                    <span class="ip-upgrade-pro-btn-sub">
                                        <?php
                                        echo $this->trial_used
                                            ? esc_html__( 'ENTER PRO LICENSE KEY', 'ironphantom-antifraud' )
                                            : esc_html__( '5-DAY TRIAL • FULL ACCESS', 'ironphantom-antifraud' );
                                        ?>
                                    </span>

                                </span>

                            </button>

                        </div>

                    <?php endif; ?>
                </div>
            </header>
            <?php
        }

        private function render_sensor_section() {
            $sensor_enabled = get_option( IRONPHANTOM_OPT_SENSOR_ENABLED, '0' );
            ?>
            
            <section class="ip-sensor-section">
                <div class="ip-stat-card ip-sensor-card">
                    <div class="ip-stat-header">
                        <span class="ip-stat-title">
                            <?php echo esc_html__( 'Behavioral Sensor', 'ironphantom-antifraud' ); ?>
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

                    <span class="ip-stat-badge" id="ip-sensor-badge">
                        <?php
                        echo ( $sensor_enabled === '1' )
                            ? esc_html__( 'ON', 'ironphantom-antifraud' )
                            : esc_html__( 'OFF', 'ironphantom-antifraud' );
                        ?>
                    </span>

                    <p class="ip-sensor-description">
                        <?php echo esc_html__( 'Activates secure telemetry for advanced fraud and bot intelligence.', 'ironphantom-antifraud' ); ?>
                    </p>
                </div>
            </section>
            <?php
        }

        private function render_transactions_section() {
            $sensor_enabled = get_option( IRONPHANTOM_OPT_SENSOR_ENABLED, '0' );

            $transaction_period = get_user_meta(
                get_current_user_id(),
                'ironphantom_transaction_period',
                true
            );

            $allowed_periods = array( '24h', '7d', '30d', 'all' );

            if ( ! in_array( $transaction_period, $allowed_periods, true ) ) {
                $transaction_period = '7d';
            }

            $period_labels = array(
                '24h' => __( 'Last 24h', 'ironphantom-antifraud' ),
                '7d'  => __( 'Last 7 days', 'ironphantom-antifraud' ),
                '30d' => __( 'Last 30 days', 'ironphantom-antifraud' ),
                'all' => __( 'All Time', 'ironphantom-antifraud' ),
            );
            ?>
            
            <section class="ip-transactions-section">
                <div class="ip-transactions-header">
                    <h3 class="ip-section-title">
                        <?php echo esc_html__( 'Live Transactions Monitoring', 'ironphantom-antifraud' ); ?>
                    </h3>
                </div>

                <div class="ip-transactions-toolbar">

                    <div class="ip-toolbar-filters">
                        <input
                            type="search"
                            id="ip-transaction-search"
                            class="ip-toolbar-search"
                            placeholder="<?php echo esc_attr__( 'Search transactions...', 'ironphantom-antifraud' ); ?>"
                        />

                        <select id="ip-risk-filter" class="ip-toolbar-select">
                            <option value="all"><?php echo esc_html__( 'All Risks', 'ironphantom-antifraud' ); ?></option>
                            <option value="low"><?php echo esc_html__( 'Low Risk', 'ironphantom-antifraud' ); ?></option>
                            <option value="medium"><?php echo esc_html__( 'Medium Risk', 'ironphantom-antifraud' ); ?></option>
                            <option value="high"><?php echo esc_html__( 'High Risk', 'ironphantom-antifraud' ); ?></option>
                        </select>

                        <div class="ip-desktop-filter" data-select-id="ip-risk-filter">
                            <button type="button" class="ip-desktop-filter-toggle" aria-expanded="false">
                                <span class="ip-desktop-filter-label"><?php echo esc_html__( 'All Risks', 'ironphantom-antifraud' ); ?></span>
                                <span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
                            </button>
                            <div class="ip-desktop-filter-menu" hidden>
                                <button type="button" class="ip-desktop-filter-option" data-value="all"><?php echo esc_html__( 'All Risks', 'ironphantom-antifraud' ); ?></button>
                                <button type="button" class="ip-desktop-filter-option" data-value="low"><?php echo esc_html__( 'Low Risk', 'ironphantom-antifraud' ); ?></button>
                                <button type="button" class="ip-desktop-filter-option" data-value="medium"><?php echo esc_html__( 'Medium Risk', 'ironphantom-antifraud' ); ?></button>
                                <button type="button" class="ip-desktop-filter-option" data-value="high"><?php echo esc_html__( 'High Risk', 'ironphantom-antifraud' ); ?></button>
                            </div>
                        </div>

                        <select id="ip-period-filter" class="ip-toolbar-select">
                            <option value="24h" <?php selected( $transaction_period, '24h' ); ?>><?php echo esc_html__( 'Last 24h', 'ironphantom-antifraud' ); ?></option>
                            <option value="7d" <?php selected( $transaction_period, '7d' ); ?>><?php echo esc_html__( 'Last 7 days', 'ironphantom-antifraud' ); ?></option>
                            <option value="30d" <?php selected( $transaction_period, '30d' ); ?>><?php echo esc_html__( 'Last 30 days', 'ironphantom-antifraud' ); ?></option>
                            <option value="all" <?php selected( $transaction_period, 'all' ); ?>><?php echo esc_html__( 'All Time', 'ironphantom-antifraud' ); ?></option>
                        </select>

                        <div class="ip-desktop-filter" data-select-id="ip-period-filter">
                            <button type="button" class="ip-desktop-filter-toggle" aria-expanded="false">
                                <span class="ip-desktop-filter-label"><?php echo esc_html( $period_labels[ $transaction_period ] ); ?></span>
                                <span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
                            </button>
                            <div class="ip-desktop-filter-menu" hidden>
                                <button type="button" class="ip-desktop-filter-option" data-value="24h"><?php echo esc_html__( 'Last 24h', 'ironphantom-antifraud' ); ?></button>
                                <button type="button" class="ip-desktop-filter-option" data-value="7d"><?php echo esc_html__( 'Last 7 days', 'ironphantom-antifraud' ); ?></button>
                                <button type="button" class="ip-desktop-filter-option" data-value="30d"><?php echo esc_html__( 'Last 30 days', 'ironphantom-antifraud' ); ?></button>
                                <button type="button" class="ip-desktop-filter-option" data-value="all"><?php echo esc_html__( 'All Time', 'ironphantom-antifraud' ); ?></button>
                            </div>
                        </div>

                        <button
                            type="button"
                            id="ip-download-security-report"
                            class="ip-download-security-report"
                            data-report-url="<?php echo esc_url(
                                wp_nonce_url(
                                    admin_url( 'admin-ajax.php?action=ironphantom_download_security_report' ),
                                    'ironphantom_dashboard_nonce',
                                    'nonce'
                                )
                            ); ?>"
                        >
                            <span class="dashicons dashicons-pdf" aria-hidden="true"></span>
                            <?php echo esc_html__( 'DOWNLOAD PDF REPORT', 'ironphantom-antifraud' ); ?>
                        </button>


                        <div class="ip-toolbar-sensor">
                            <label for="ip-sensor-toggle" class="ip-toolbar-sensor-control">
                                <input
                                    type="checkbox"
                                    id="ip-sensor-toggle"
                                    <?php checked( $sensor_enabled, '1' ); ?>
                                />

                                <span class="ip-toolbar-sensor-power" aria-hidden="true">⏻</span>

                                <span class="ip-toolbar-sensor-copy">
                                    <span class="ip-toolbar-sensor-title">
                                        <?php echo esc_html__( 'Behavioral Sensor', 'ironphantom-antifraud' ); ?>
                                    </span>

                                    <span class="ip-sensor-info"
                                          tabindex="0"
                                          aria-label="<?php echo esc_attr__( 'Behavioral Sensor information', 'ironphantom-antifraud' ); ?>">
                                        i
                                        <span class="ip-sensor-tooltip">
                                            <strong><?php echo esc_html__( 'Behavioral Sensor', 'ironphantom-antifraud' ); ?></strong>
                                            <span><?php echo esc_html__( 'Monitors behavioral activity and automated interactions to identify suspicious patterns and potential bot activity.', 'ironphantom-antifraud' ); ?></span>
                                        </span>
                                    </span>
                                    <span id="ip-sensor-status-text" class="ip-toolbar-sensor-text">
                                        <?php
                                        echo ( $sensor_enabled === '1' )
                                            ? esc_html__( 'Real-time behavioral risk analysis', 'ironphantom-antifraud' )
                                            : esc_html__( 'Behavioral analysis disabled', 'ironphantom-antifraud' );
                                        ?>
                                    </span>
                                </span>

                                <span class="ip-toolbar-switch" aria-hidden="true">
                                    <span class="ip-toolbar-switch-knob"></span>
                                </span>

                                <span class="ip-toolbar-sensor-badge" id="ip-sensor-badge">
                                    <?php
                                    echo ( $sensor_enabled === '1' )
                                        ? esc_html__( 'ON', 'ironphantom-antifraud' )
                                        : esc_html__( 'OFF', 'ironphantom-antifraud' );
                                    ?>
                                </span>
                            </label>
                        </div>

                    </div>

                    <div class="ip-toolbar-mini-charts">

                        <div
                            id="ip-bot-activity-chart"
                            class="ip-mini-chart ip-bot-activity-chart"
                            aria-live="polite"
                        >
                            <div class="ip-mini-chart-heading">
                                <?php echo esc_html__( 'Bot Activity', 'ironphantom-antifraud' ); ?>
                            </div>

                            <div class="ip-mini-chart-value">
                                0 events
                            </div>

                            <div class="ip-mini-chart-bars">
                                <span class="ip-mini-chart-bar is-empty"></span>
                            </div>
                        </div>

                        <div
                            id="ip-transaction-risk-chart"
                            class="ip-mini-chart ip-transaction-risk-chart"
                            aria-live="polite"
                        >
                            <div class="ip-mini-chart-heading">
                                <?php echo esc_html__( 'Transaction Risk', 'ironphantom-antifraud' ); ?>
                            </div>

                            <div class="ip-mini-chart-value">
                                High 0 / Med 0
                            </div>

                            <div class="ip-mini-chart-bars">
                                <span class="ip-mini-chart-bar is-empty"></span>
                            </div>
                        </div>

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
                                <!-- Action column reserved for client-side transaction controls. -->
                                <th><!-- Action --></th>
                            </tr>
                        </thead>
                        <tbody id="ip-tbody">
                            <!-- Transaction rows are populated client-side. -->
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

                <!-- Mobile transactions cards -->
                <div
                    id="ip-transactions-mobile-list"
                    class="ip-transactions-mobile-list"
                    aria-live="polite"
                ></div>

                <!-- Shared pagination: desktop + mobile -->
                <div
                    id="ip-transactions-pagination"
                    class="ip-transactions-pagination"
                    aria-label="<?php echo esc_attr__( 'Transactions pagination', 'ironphantom-antifraud' ); ?>"
                ></div>

            </section>
            <?php
        }

        private function render_top_stats() {
            ?>
            
            <section class="ip-stats ip-top-stats">

                
                <div class="ip-stat-card" id="ip-cerebrus-top-card">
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

                   <button type="button"
                           class="ip-alert-free-note ip-bot-intelligence-button"
                           id="alerts-live-note"
                           style="display:none;">
                       Bot Analysis <span class="ip-bot-analysis-chevron">›</span>
                   </button>
                </div>

                
                <div class="ip-stat-card" id="ip-system-top-card">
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

        private function render_bottom_stats() {
            ?>
            
            <section class="ip-stats ip-bottom-stats">

                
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

                
                <div class="ip-stat-card" id="ip-system-card">
                    <div class="ip-system-title-row">
                        <div>
                            <div class="ip-stat-title">System Check</div>
                            <div class="ip-system-subtitle">
                                Environment and connectivity diagnostics
                            </div>
                        </div>

                        <div class="ip-system-header-actions">
                            <div class="ip-stat-value" id="ip-system-status">IDLE</div>
                        </div>
                    </div>

                    <ul class="ip-system-list" id="ip-system-list">
                        <li data-check="php">
                            <span class="label">PHP Version</span>
                            <span class="state">NOT CHECKED</span>
                        </li>
                        <li data-check="curl">
                            <span class="label">cURL Availability</span>
                            <span class="state">NOT CHECKED</span>
                        </li>
                        <li data-check="firewall">
                            <span class="label">Firewall / Network</span>
                            <span class="state">NOT CHECKED</span>
                        </li>
                        <li data-check="waf">
                            <span class="label">WAF Detection</span>
                            <span class="state">NOT CHECKED</span>
                        </li>
                    </ul>

                    <button class="ip-system-btn" id="ip-run-system-check" type="button">
                        Run Check <span class="ip-bot-analysis-chevron">›</span>
                    </button>
                </div>

                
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

        private function render_footer() {
            ?>
            
            <footer class="ip-footer">
               <div class="ip-footer-content">
                <div class="ip-footer-support">
                 <span class="ip-footer-phantom">CEREBRUS-X — Cybernetic Engine for Real-time Evaluation of Behavioral Risk Using Signals · eXtended AI</span>
               </div>
              </div>
            </footer>
          <?php
        }

        private function render_pro_upgrade_modal() {
            ?>

            <div id="ip-pro-modal" class="ip-modal" aria-hidden="true">

                <div class="ip-policy-backdrop"></div>

                <div
                    class="ip-policy-dialog ip-pro-identity-dialog"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="ip-pro-identity-title"
                >

                    <button
                        id="ip-modal-close"
                        type="button"
                        class="ip-policy-close"
                        aria-label="<?php echo esc_attr__( 'Close', 'ironphantom-antifraud' ); ?>"
                    >
                        ×
                    </button>

                    <div class="ip-policy-header">

                        <div class="ip-policy-icon" aria-hidden="true">🔐</div>

                        <div>
                            <div class="ip-policy-eyebrow">
                                <?php echo esc_html__( 'IRONPHANTOM PRO', 'ironphantom-antifraud' ); ?>
                            </div>

                            <h2 id="ip-pro-identity-title">
                                <?php echo esc_html__( 'Advanced Identity Protection', 'ironphantom-antifraud' ); ?>
                            </h2>

                            <p>
                                <?php echo esc_html__(
                                    'Add an additional identity verification layer when a transaction requires greater assurance.',
                                    'ironphantom-antifraud'
                                ); ?>
                            </p>
                        </div>

                    </div>

                    <div class="ip-policy-content">

                        <div class="ip-pro-benefits-title">
                            <?php echo esc_html__( 'Why use Identity Verification?', 'ironphantom-antifraud' ); ?>
                        </div>

                        <div class="ip-pro-benefits">

                            <div class="ip-pro-benefit">
                                <span class="ip-pro-benefit-icon">✓</span>
                                <div>
                                    <strong>Additional identity assurance</strong>
                                    <p>Request an additional identity check before proceeding with selected transactions.</p>
                                </div>
                            </div>

                            <div class="ip-pro-benefit">
                                <span class="ip-pro-benefit-icon">✓</span>
                                <div>
                                    <strong>High-value transaction review</strong>
                                    <p>Increase confidence when reviewing orders with a higher economic value.</p>
                                </div>
                            </div>

                            <div class="ip-pro-benefit">
                                <span class="ip-pro-benefit-icon">✓</span>
                                <div>
                                    <strong>Fraud investigation support</strong>
                                    <p>Add identity verification results to the transaction signals already collected by IronPhantom.</p>
                                </div>
                            </div>

                            <div class="ip-pro-benefit">
                                <span class="ip-pro-benefit-icon">✓</span>
                                <div>
                                    <strong>Manual or automatic verification</strong>
                                    <p>Verify individual users manually or define transaction amount ranges for automatic verification.</p>
                                </div>
                            </div>

                        </div>

                        <div class="ip-pro-feature-note">

                            <div class="ip-pro-feature-badge">
                                PRO FEATURE
                            </div>

                            <div>
                                <strong>
                                    Identity Verification is available with IronPhantom Pro.
                                </strong>

                                <p>
                                    Pro includes Verify User and automatic identity verification policies.
                                </p>
                            </div>

                        </div>

                    </div>

                    <div class="ip-policy-footer">

                        <div class="ip-policy-brand" aria-hidden="true">
                            <strong>IRONPHANTOM</strong>
                            <span>FRAUD DEFENSE</span>
                        </div>

                        <div class="ip-policy-actions">
                            <button
                                id="ip-modal-close-footer"
                                type="button"
                                class="ip-policy-cancel"
                            >
                                Close
                            </button>
                        </div>

                    </div>

                </div>
            </div>

            <?php
        }


        private function render_pro_key_modal() {
            ?>
            <div
                id="ip-pro-key-modal"
                class="ip-modal"
                aria-hidden="true"
            >
                <div
                    class="ip-modal-content ip-pro-key-modal-content"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="ip-pro-key-modal-title"
                >
                    <button
                        type="button"
                        id="ip-pro-key-modal-x"
                        class="ip-modal-close"
                        aria-label="<?php echo esc_attr__( 'Close', 'ironphantom-antifraud' ); ?>"
                    >
                        &times;
                    </button>

                    <div class="ip-pro-key-hero">

                        <div class="ip-pro-key-shield" aria-hidden="true">
                            <svg viewBox="0 0 24 28" focusable="false">
                                <path d="M12 1.5L21 5V12.5C21 19 17.2 24 12 26.5C6.8 24 3 19 3 12.5V5L12 1.5Z"/>
                                <path class="ip-pro-key-star" d="M12 7.3L13.5 10.4L17 10.9L14.5 13.3L15.1 16.8L12 15.2L8.9 16.8L9.5 13.3L7 10.9L10.5 10.4Z"/>
                            </svg>
                        </div>

                        <div class="ip-pro-key-eyebrow">
                            <?php echo esc_html__( 'IRONPHANTOM PRO', 'ironphantom-antifraud' ); ?>
                        </div>

                        <h3 id="ip-pro-key-modal-title">
                            <?php echo esc_html__( 'Activate IronPhantom PRO', 'ironphantom-antifraud' ); ?>
                        </h3>

                        <p class="ip-pro-key-modal-intro">
                            <?php echo esc_html__( 'Enter your license key to activate IronPhantom PRO and unlock the advanced protection features available for your store.', 'ironphantom-antifraud' ); ?>
                        </p>

                    </div>

                    <div class="ip-pro-key-field-wrap">
                        <label for="ip-pro-license-key">
                            <?php echo esc_html__( 'PRO License Key', 'ironphantom-antifraud' ); ?>
                        </label>

                        <div class="ip-pro-key-input-wrap">
                            <span class="ip-pro-key-icon" aria-hidden="true">◆</span>

                            <input
                                type="text"
                                id="ip-pro-license-key"
                                autocomplete="off"
                                spellcheck="false"
                                placeholder="<?php echo esc_attr__( 'Enter your PRO license key', 'ironphantom-antifraud' ); ?>"
                            />
                        </div>
                    </div>

                    <div
                        id="ip-pro-key-message"
                        class="ip-pro-key-message"
                        aria-live="polite"
                    ></div>

                    <div class="ip-pro-key-primary-action">
                        <button
                            type="button"
                            id="ip-activate-pro-key"
                            class="button button-primary"
                        >
                            <span><?php echo esc_html__( 'ACTIVATE LICENSE', 'ironphantom-antifraud' ); ?></span>
                            <span class="ip-pro-key-arrow" aria-hidden="true">→</span>
                        </button>
                    </div>

                    <div class="ip-pro-key-divider">
                        <span></span>
                        <strong><?php echo esc_html__( 'SECURE LICENSE ACTIVATION', 'ironphantom-antifraud' ); ?></strong>
                        <span></span>
                    </div>

                    <div class="ip-pro-key-footer">
                        <div>
                            <strong><?php echo esc_html__( 'License activation', 'ironphantom-antifraud' ); ?></strong>
                            <span><?php echo esc_html__( 'Your key is verified securely by IronPhantom.', 'ironphantom-antifraud' ); ?></span>
                        </div>

                        <button
                            type="button"
                            id="ip-pro-key-modal-close"
                            class="button"
                        >
                            <?php echo esc_html__( 'CANCEL', 'ironphantom-antifraud' ); ?>
                        </button>
                    </div>

                </div>
            </div>
            <?php
        }


        private function render_pro_trial_modal() {
            ?>
            <!-- ================= PRO TRIAL MODAL ================= -->
            <div id="ip-pro-trial-modal" class="ip-modal" aria-hidden="true">
                <div class="ip-modal-content ip-trial-modal-content">

                    <button id="ip-trial-modal-x" class="ip-modal-x" type="button" aria-label="Close">
                        ×
                    </button>

                    <div class="ip-modal-lock">
                         <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
         aria-hidden="true">
        <path d="M12 2 4 5v6c0 5 3.4 8.7 8 11 4.6-2.3 8-6 8-11V5L12 2Z"/>
        <rect x="9" y="11" width="6" height="5" rx="1"/>
        <path d="M10.5 11V9a1.5 1.5 0 0 1 3 0v2"/>
    </svg>
                    </div>

                    <h3 id="ip-trial-modal-title">
        Activate IronPhantom <em>Pro</em>
        <span>5-Day Free Trial</span>
    </h3>

                    <p class="ip-trial-intro" id="ip-trial-modal-intro">
                        Test the advanced protection layer of <b>IronPhantom Pro</b> for <b>5 days at no cost</b>.
                    </p>

                    <ul class="ip-trial-benefits" id="ip-trial-modal-benefits"><li><svg class="ip-trial-feature-icon" viewBox="0 0 24 24"
        fill="none" stroke="currentColor" stroke-width="1.7"
        stroke-linecap="round" stroke-linejoin="round"
        aria-hidden="true"><rect x="4" y="7" width="16" height="13" rx="3"/><path d="M12 3v4M1 12h3m16 0h3M9 12h.01M15 12h.01M9 16h6"/></svg><div><strong>Automated Mitigation</strong><span>against suspicious bot activity</span></div></li><li><svg class="ip-trial-feature-icon" viewBox="0 0 24 24"
        fill="none" stroke="currentColor" stroke-width="1.7"
        stroke-linecap="round" stroke-linejoin="round"
        aria-hidden="true"><circle cx="10" cy="7" r="4"/><path d="M2 21v-2a8 8 0 0 1 12-7"/><circle cx="18" cy="17" r="5"/><path d="m16 17 1.5 1.5L20 16"/></svg><div><strong>Verify User</strong><span>identity verification requests available during the 5-day trial</span></div></li><li><svg class="ip-trial-feature-icon" viewBox="0 0 24 24"
        fill="none" stroke="currentColor" stroke-width="1.7"
        stroke-linecap="round" stroke-linejoin="round"
        aria-hidden="true"><path d="M12 2 4 5v6c0 5 3.4 8.7 8 11 4.6-2.3 8-6 8-11V5L12 2Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg><div><strong>Pro fraud enforcement</strong><span>and enhanced security response</span></div></li><li><svg class="ip-trial-feature-icon" viewBox="0 0 24 24"
        fill="none" stroke="currentColor" stroke-width="1.7"
        stroke-linecap="round" stroke-linejoin="round"
        aria-hidden="true"><rect x="3" y="14" width="4" height="7" rx="1"/><rect x="10" y="9" width="4" height="12" rx="1"/><rect x="17" y="4" width="4" height="17" rx="1"/></svg><div><strong>Advanced protection features</strong><span>reserved for Pro merchants</span></div></li></ul>

                    <div class="ip-trial-note" id="ip-trial-modal-note">
                        <p><strong>No payment required today.</strong></p>
                        <p>No automatic charge will be applied.</p>
                        <p>
                            At the end of the 5-day trial, your account will automatically return to
                            <strong>Free</strong> unless you choose to upgrade.
                        </p>
                    </div>

                    <label class="ip-trial-checkbox" id="ip-trial-modal-privacy">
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
         * Render the pre-verification notice for Pro identity verification requests.
         */
        private function render_verify_info_modal() {
            ?>

            <div
                id="ip-verify-user-info-modal"
                class="ip-verify-info-modal"
                aria-hidden="true"
            >
                <div class="ip-verify-modal-backdrop"></div>

                <div
                    class="ip-verify-modal-dialog"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="ip-verify-modal-title"
                >
                    <button
                        type="button"
                        class="ip-verify-modal-close"
                        aria-label="<?php echo esc_attr__( 'Close', 'ironphantom-antifraud' ); ?>"
                    >
                        ×
                    </button>

                    <div class="ip-verify-modal-hero">

                        <div class="ip-verify-modal-icon" aria-hidden="true">
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                xmlns="http://www.w3.org/2000/svg"
                            >
                                <path
                                    d="M12 3L19 6V11.2C19 15.7 16.2 19.8 12 21C7.8 19.8 5 15.7 5 11.2V6L12 3Z"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linejoin="round"
                                />
                                <path
                                    d="M9 12L11 14L15.5 9.5"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                        </div>

                        <div class="ip-verify-modal-heading">

                            <div class="ip-verify-modal-eyebrow">
                                <?php echo esc_html__( 'Identity Verification', 'ironphantom-antifraud' ); ?>
                            </div>

                            <h2 id="ip-verify-modal-title">
                                <?php echo esc_html__( 'Verify User', 'ironphantom-antifraud' ); ?>
                            </h2>

                            <p>
                                <?php echo esc_html__(
                                    'Additional identity verification for orders requiring review.',
                                    'ironphantom-antifraud'
                                ); ?>
                            </p>

                        </div>

                        <div class="ip-verify-modal-status">
                            <span class="ip-verify-modal-status-dot" aria-hidden="true"></span>
                            <?php echo esc_html__( 'Secure Check', 'ironphantom-antifraud' ); ?>
                        </div>

                    </div>

                    <div class="ip-verify-modal-content">

                        <div class="ip-verify-modal-steps">

                            <div class="ip-verify-modal-step">
                                <div class="ip-verify-step-number">01</div>
                                <div class="ip-verify-step-title">
                                    <?php echo esc_html__( 'Request', 'ironphantom-antifraud' ); ?>
                                </div>
                                <div class="ip-verify-step-text">
                                    <?php echo esc_html__(
                                        'Send a secure verification request to the customer.',
                                        'ironphantom-antifraud'
                                    ); ?>
                                </div>
                            </div>

                            <div class="ip-verify-step-connector" aria-hidden="true"></div>

                            <div class="ip-verify-modal-step">
                                <div class="ip-verify-step-number">02</div>
                                <div class="ip-verify-step-title">
                                    <?php echo esc_html__( 'Verify', 'ironphantom-antifraud' ); ?>
                                </div>
                                <div class="ip-verify-step-text">
                                    <?php echo esc_html__(
                                        'The customer completes the identity check.',
                                        'ironphantom-antifraud'
                                    ); ?>
                                </div>
                            </div>

                            <div class="ip-verify-step-connector" aria-hidden="true"></div>

                            <div class="ip-verify-modal-step">
                                <div class="ip-verify-step-number">03</div>
                                <div class="ip-verify-step-title">
                                    <?php echo esc_html__( 'Result', 'ironphantom-antifraud' ); ?>
                                </div>
                                <div class="ip-verify-step-text">
                                    <?php echo esc_html__(
                                        'The verification result appears directly in IronPhantom.',
                                        'ironphantom-antifraud'
                                    ); ?>
                                </div>
                            </div>

                        </div>

                        <div class="ip-verify-modal-note">
                            <span class="ip-verify-modal-note-icon" aria-hidden="true">i</span>

                            <span>
                                <?php echo esc_html__(
                                    'Use only when additional verification is necessary.',
                                    'ironphantom-antifraud'
                                ); ?>
                            </span>
                        </div>

                    </div>

                    <div class="ip-verify-modal-footer">

                        <div class="ip-verify-modal-brand" aria-hidden="true">
                            <strong>IRONPHANTOM</strong>
                            <span>FRAUD DEFENSE</span>
                        </div>

                        <div class="ip-verify-modal-actions">

                            <button
                                type="button"
                                class="ip-verify-modal-exit"
                            >
                                <?php echo esc_html__( 'Exit', 'ironphantom-antifraud' ); ?>
                            </button>

                            <button
                                type="button"
                                class="ip-verify-modal-continue"
                            >
                                <?php echo esc_html__( 'Continue Verification', 'ironphantom-antifraud' ); ?>
                                <span aria-hidden="true">→</span>
                            </button>

                        </div>

                    </div>

                </div>
            </div>
            <?php
        }
        private function render_identity_policy_modal() {
            ?>

            <div
                id="ip-identity-policy-modal"
                class="ip-identity-policy-modal"
                aria-hidden="true"
            >
                <div class="ip-policy-backdrop"></div>

                <div
                    class="ip-policy-dialog"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="ip-policy-title"
                >
                    <button
                        type="button"
                        class="ip-policy-close"
                        aria-label="<?php echo esc_attr__( 'Close', 'ironphantom-antifraud' ); ?>"
                    >
                        ×
                    </button>

                    <div class="ip-policy-header">
                        <div class="ip-policy-icon" aria-hidden="true">🛂</div>

                        <div>
                            <div class="ip-policy-eyebrow">
                                <?php echo esc_html__( 'VERIFY USER', 'ironphantom-antifraud' ); ?>
                            </div>

                            <h2 id="ip-policy-title">
                                <?php echo esc_html__( 'Identity Verification Policy', 'ironphantom-antifraud' ); ?>
                            </h2>

                            <p>
                                <?php echo esc_html__(
                                    'Define the transaction amount range in which Verify User can be initiated.',
                                    'ironphantom-antifraud'
                                ); ?>
                            </p>
                        </div>
                    </div>

                    <div class="ip-policy-content">

                        <div class="ip-policy-toggle-row">
                            <div>
                                <strong>
                                    <?php echo esc_html__( 'Verification Policy', 'ironphantom-antifraud' ); ?>
                                </strong>
                                <span>
                                    <?php echo esc_html__(
                                        'Allow Verify User only for transactions within the selected amount range.',
                                        'ironphantom-antifraud'
                                    ); ?>
                                </span>
                            </div>

                            <label class="ip-policy-switch">
                                <input
                                    id="ip-policy-enabled"
                                    type="checkbox"
                                    checked
                                >
                                <span class="ip-policy-switch-slider"></span>
                            </label>
                        </div>

                        <div class="ip-policy-persistence-note">
                            <strong>
                                <?php echo esc_html__( 'Applies to future transactions', 'ironphantom-antifraud' ); ?>
                            </strong>
                            <span>
                                <?php echo esc_html__(
                                    'This policy remains active for future transactions until you change or disable it.',
                                    'ironphantom-antifraud'
                                ); ?>
                            </span>
                        </div>

                        <div class="ip-policy-section-label">
                            <?php echo esc_html__( 'Transaction Amount Range', 'ironphantom-antifraud' ); ?>
                        </div>

                        <div class="ip-policy-amount-grid">

                            <label class="ip-policy-field">
                                <span>
                                    <?php echo esc_html__( 'Minimum Amount', 'ironphantom-antifraud' ); ?>
                                </span>

                                <div class="ip-policy-input-wrap">
                                    <span class="ip-policy-currency">€</span>
                                    <input
                                        id="ip-policy-min-amount"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value="500"
                                    >
                                </div>
                            </label>

                            <label class="ip-policy-field">
                                <span>
                                    <?php echo esc_html__( 'Maximum Amount', 'ironphantom-antifraud' ); ?>
                                </span>

                                <div class="ip-policy-input-wrap">
                                    <span class="ip-policy-currency">€</span>
                                    <input
                                        id="ip-policy-max-amount"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value="1500"
                                    >
                                </div>
                            </label>

                        </div>

                        <div class="ip-policy-summary">
                            <div class="ip-policy-summary-title">
                                <?php echo esc_html__( 'Current Policy', 'ironphantom-antifraud' ); ?>
                            </div>

                            <div id="ip-policy-summary-text">
                                Automatically verify transactions between
                                <strong>€500</strong> and <strong>€1,500</strong>.
                            </div>
                        </div>

                        <div class="ip-policy-note">
                            <span aria-hidden="true">i</span>
                            <p>
                                <?php echo esc_html__(
                                    'Verify User remains available manually for transactions outside this range.',
                                    'ironphantom-antifraud'
                                ); ?>
                            </p>
                        </div>

                    </div>

                    <div class="ip-policy-footer">

                        <div class="ip-policy-brand" aria-hidden="true">
                            <strong>IRONPHANTOM</strong>
                            <span>FRAUD DEFENSE</span>
                        </div>

                        <div class="ip-policy-actions">
                            <button
                                type="button"
                                class="ip-policy-cancel"
                            >
                                <?php echo esc_html__( 'Cancel', 'ironphantom-antifraud' ); ?>
                            </button>

                            <button
                                type="button"
                                class="ip-policy-save"
                            >
                                <?php echo esc_html__( 'Save Policy', 'ironphantom-antifraud' ); ?>
                            </button>
                        </div>

                    </div>
                </div>
            </div>

            <?php
        }

                /**
         * Render the Transaction Risk Insight modal.
         * UI only: transaction data will be connected separately.
         */
        private function render_bot_analysis_modal() {
            ?>

            <div
                id="ip-bot-analysis-modal"
                class="ip-risk-insight-modal"
                aria-hidden="true"
            >
                <div class="ip-bot-analysis-backdrop ip-risk-insight-backdrop"></div>

                <div
                    class="ip-bot-analysis-dialog ip-risk-insight-dialog ip-policy-dialog"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="ip-bot-analysis-title"
                >
                    <button
                        type="button"
                        class="ip-bot-analysis-close ip-risk-insight-close ip-policy-close"
                        aria-label="<?php echo esc_attr__( 'Close', 'ironphantom-antifraud' ); ?>"
                    >
                        ×
                    </button>

                    <header class="ip-bot-analysis-hero">

                        <div class="ip-bot-analysis-hero-icon" aria-hidden="true">
                            <svg
                                class="ip-bot-analysis-hero-svg"
                                viewBox="0 0 64 64"
                                xmlns="http://www.w3.org/2000/svg"
                                role="img"
                                aria-hidden="true"
                            >
                                <circle class="ip-bot-svg-antenna-dot" cx="32" cy="10" r="3"></circle>
                                <path class="ip-bot-svg-antenna-line" d="M32 13 V20"></path>

                                <rect class="ip-bot-svg-head" x="16" y="20" width="32" height="24" rx="8" ry="8"></rect>

                                <circle class="ip-bot-svg-eye" cx="26" cy="31" r="2.5"></circle>
                                <circle class="ip-bot-svg-eye" cx="38" cy="31" r="2.5"></circle>

                                <path class="ip-bot-svg-mouth" d="M25 38 H39"></path>

                                <path class="ip-bot-svg-arm" d="M16 29 H10"></path>
                                <path class="ip-bot-svg-arm" d="M48 29 H54"></path>

                                <path class="ip-bot-svg-leg" d="M25 44 V50"></path>
                                <path class="ip-bot-svg-leg" d="M39 44 V50"></path>
                            </svg>
                        </div>

                        <div class="ip-bot-analysis-hero-copy">
                            <div class="ip-bot-analysis-kicker">
                                THREAT INTELLIGENCE / BOT MONITORING
                            </div>

                            <h2 id="ip-bot-analysis-title">
                                <?php echo esc_html__( 'Bot Analysis', 'ironphantom-antifraud' ); ?>
                            </h2>

                            <p>
                                Behavioral traffic investigation
                            </p>
                        </div>

                    <section class="ip-bot-risk-row">

                            <span class="ip-bot-risk-label">
                                Risk level
                            </span>

                            <span
                                id="ip-bot-analysis-risk"
                                class="ip-bot-risk-badge ip-bot-risk-low"
                            >
                                <span class="ip-bot-risk-dot"></span>
                                LOW RISK
                            </span>

                            <span class="ip-bot-risk-line"></span>

                        </section>
</header>


                    <div class="ip-bot-analysis-content">

                        


                        <section class="ip-bot-type-block">

                            <span class="ip-bot-type-label">
                                Detected bot type
                            </span>

                            <strong id="ip-bot-analysis-type">
                                Automated browser
                            </strong>

                            <small>
                                Classification based on observed signals
                            </small>

                        </section>


                        <section class="ip-bot-context-row">

                            <div>
                                <span>Source IP</span>
                                <strong id="ip-bot-analysis-ip">—</strong>
                            </div>

                            <div>
                                <span>User Agent</span>
                                <strong id="ip-bot-analysis-user-agent">—</strong>
                            </div>

                        </section>


                        <section class="ip-bot-meta-row">

                            <div>
                                <span>Session</span>
                                <strong id="ip-bot-analysis-session">BT-00482</strong>
                            </div>

                            <div>
                                <span>Signals in this event</span>
                                <strong id="ip-bot-analysis-signals">Awaiting signals</strong>
                            </div>

                            <div>
                                <span>Observation</span>
                                <strong id="ip-bot-analysis-observation">Live monitoring</strong>
                            </div>

                            <div>
                                <span>Response</span>
                                <strong id="ip-bot-analysis-response">Monitoring</strong>
                            </div>

                        </section>


                        <section class="ip-bot-evidence-card">

                            <h3>Observed characteristics</h3>

                            <div id="ip-bot-analysis-characteristics">

                                <div class="ip-bot-evidence-row">
                                    <div class="ip-bot-evidence-icon">▣</div>

                                    <div class="ip-bot-evidence-copy">
                                        <strong>WebDriver detected</strong>
                                        <span>Browser exposes an automation flag.</span>
                                    </div>

                                    <span class="ip-bot-evidence-tag">
                                        WEBDRIVER
                                    </span>
                                </div>

                                <div class="ip-bot-evidence-row">
                                    <div class="ip-bot-evidence-icon">▤</div>

                                    <div class="ip-bot-evidence-copy">
                                        <strong>Limited supporting evidence</strong>
                                        <span>No additional behavioral signal in this example.</span>
                                    </div>

                                </div>

                            </div>

                        </section>


                        <section class="ip-bot-analysis-box ip-bot-assessment-box">

                            <div class="ip-bot-analysis-box-icon">i</div>

                            <div>
                                <h3>Assessment</h3>

                                <p id="ip-bot-analysis-assessment">
                                    Automation indicator observed. The available evidence is limited.
                                </p>
                            </div>

                        </section>


                        <section class="ip-bot-analysis-box ip-bot-action-box">

                            <div class="ip-bot-action-accent"></div>

                            <div>
                                <h3>Suggested action</h3>

                                <p id="ip-bot-analysis-action">
                                    Monitor for repeated activity.
                                </p>
                            </div>

                        </section>

                    </div>


                    <footer class="ip-bot-analysis-footer">

                        <div class="ip-bot-brand">
                            <strong>IRONPHANTOM</strong>
                            <span class="ip-bot-brand-separator">•</span>
                            <span>FRAUD DEFENSE</span>
                        </div>

                        <button
                            type="button"
                            class="ip-bot-analysis-dismiss"
                        >
                            Close
                        </button>

                    </footer>

                </div>
            </div>

            <?php
        }

        private function render_transaction_risk_insight_modal() {
            ?>

            <div
                id="ip-risk-insight-modal"
                class="ip-risk-insight-modal"
                aria-hidden="true"
            >
                <div class="ip-risk-insight-backdrop ip-policy-backdrop"></div>

                <div
                    class="ip-risk-insight-dialog ip-policy-dialog"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="ip-risk-insight-title"
                >
                    <button
                        type="button"
                        class="ip-risk-insight-close ip-policy-close"
                        aria-label="<?php echo esc_attr__( 'Close', 'ironphantom-antifraud' ); ?>"
                    >
                        ×
                    </button>

                    <header class="ip-risk-insight-header ip-policy-header">

                        <div class="ip-risk-insight-title-row">
                            <div class="ip-risk-insight-title-icon ip-policy-icon" aria-hidden="true">
                                ◈
                            </div>

                            <div>
                                <h2 id="ip-risk-insight-title">
                                    <?php echo esc_html__( 'Transaction Risk Insight', 'ironphantom-antifraud' ); ?>
                                </h2>
                            </div>
                        </div>

                        <div class="ip-risk-insight-summary-grid">

                            <div class="ip-risk-insight-order">
                                <strong id="ip-risk-insight-order">Order #289</strong>

                                <span id="ip-risk-insight-meta">
                                    27/09/2026&nbsp;&nbsp;·&nbsp;&nbsp;20:11:28
                                </span>
                            </div>

                            <div class="ip-risk-insight-score-card">
                                <span>
                                    <?php echo esc_html__( 'Risk Assessment', 'ironphantom-antifraud' ); ?>
                                </span>

                                <div>
                                    <span id="ip-risk-insight-level" class="ip-risk-insight-badge ip-risk-insight-review">
                                        ● REVIEW
                                    </span>
                                </div>
                            </div>

                        </div>
                    </header>

                    <div class="ip-risk-insight-content">

                        <section class="ip-risk-insight-panel ip-risk-insight-signals-panel">

                            <div class="ip-risk-insight-panel-title">
                                <span aria-hidden="true">⌘</span>
                                <h3>
                                    <?php echo esc_html__( 'Checkout signals detected', 'ironphantom-antifraud' ); ?>
                                </h3>
                            </div>

                            <div id="ip-risk-insight-signals" class="ip-risk-insight-signals">

                                <div class="ip-risk-insight-signal">
                                    <div class="ip-risk-insight-signal-icon">🌐</div>

                                    <div class="ip-risk-insight-signal-copy">
                                        <strong>Access from anonymous network (VPN/Proxy)</strong>
                                        <span>
                                            The connection was identified as a VPN or proxy network.
                                        </span>
                                    </div>

                                    <span class="ip-risk-insight-level ip-risk-level-medium">
                                        MEDIUM
                                    </span>
                                </div>

                                <div class="ip-risk-insight-signal">
                                    <div class="ip-risk-insight-signal-icon">🛡</div>

                                    <div class="ip-risk-insight-signal-copy">
                                        <strong>IP reputation</strong>
                                        <span>
                                            The IP address has a medium risk reputation.
                                        </span>
                                    </div>

                                    <span class="ip-risk-insight-level ip-risk-level-medium">
                                        MEDIUM
                                    </span>
                                </div>

                                <div class="ip-risk-insight-signal">
                                    <div class="ip-risk-insight-signal-icon">✉</div>

                                    <div class="ip-risk-insight-signal-copy">
                                        <strong>Email exposure signal</strong>
                                        <span>
                                            The customer email has been found in known data leaks.
                                        </span>
                                    </div>

                                    <span class="ip-risk-insight-level ip-risk-level-medium">
                                        MEDIUM
                                    </span>
                                </div>

                                <div class="ip-risk-insight-signal">
                                    <div class="ip-risk-insight-signal-icon">▣</div>

                                    <div class="ip-risk-insight-signal-copy">
                                        <strong>Browser / device</strong>
                                        <span>
                                            Characteristics consistent with automated environments.
                                        </span>
                                    </div>

                                    <span class="ip-risk-insight-level ip-risk-level-low">
                                        LOW
                                    </span>
                                </div>

                            </div>
                        </section>

                        <section class="ip-risk-insight-panel ip-risk-insight-explanation">

                            <div class="ip-risk-insight-panel-title">
                                <span aria-hidden="true">▤</span>
                                <h3>
                                    <?php echo esc_html__( 'What this means', 'ironphantom-antifraud' ); ?>
                                </h3>
                            </div>

                            <p id="ip-risk-insight-meaning">
                                This transaction is not confirmed as fraudulent, but the checkout
                                session includes signals that reduce trust in the buyer environment.
                                Single indicators such as VPN usage may be common, but in combination
                                they can increase the overall risk score.
                            </p>

                        </section>

                        <section class="ip-risk-insight-panel ip-risk-insight-action">

                            <div class="ip-risk-insight-panel-title">
                                <span aria-hidden="true">💡</span>
                                <h3>
                                    <?php echo esc_html__( 'Suggested action', 'ironphantom-antifraud' ); ?>
                                </h3>
                            </div>

                            <p id="ip-risk-insight-action-text">
                                Review the order before fulfillment. Use Verify User if additional
                                assurance is required.
                            </p>

                        </section>

                    </div>

                    <footer class="ip-risk-insight-footer ip-policy-footer">

                        <div class="ip-policy-brand ip-risk-insight-brand" aria-hidden="true">
                            <strong>IRONPHANTOM</strong>
                            <span class="ip-risk-insight-brand-separator">•</span>
                            <span>FRAUD DEFENSE</span>
                        </div>

                        <div class="ip-risk-insight-actions">
                            <button
                                type="button"
                                class="ip-risk-insight-dismiss ip-policy-cancel"
                            >
                                <?php echo esc_html__( 'Close', 'ironphantom-antifraud' ); ?>
                            </button>
                        </div>

                    </footer>
                </div>
            </div>

            <?php
        }
    }
}

if ( ! function_exists( 'ironphantom_render_dashboard_page' ) ) {

    /**
     * Preserve the legacy dashboard entry point.
     */
    function ironphantom_render_dashboard_page() {

        $api_key    = get_option( 'ironphantom_api_key', '' );
        $is_enabled = get_option( 'ironphantom_enabled', 'no' );

        /*
         * Prevent dashboard initialization until plugin activation is complete.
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
