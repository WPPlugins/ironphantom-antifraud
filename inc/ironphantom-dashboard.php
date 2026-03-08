<?php
// inc/ironphantom-dashboard.php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'ironphantom_render_dashboard_page' ) ) {

function ironphantom_render_dashboard_page() {

    // =================================================
    // SaaS MODE (deciso SOLO dal backend MGFirewallAI)
    // =================================================
    $mode = function_exists('ironphantom_get_remote_mode')
        ? ironphantom_get_remote_mode()
        : 'free';
?>
<div class="ironphantom-dashboard">

    <!-- ================= HEADER ================= -->
    <header class="ip-header">
        <div>
            <h1><?php echo esc_html__( 'IRONPHANTOM FRAUD DEFENSE', 'ironphantom' ); ?></h1>

            <div class="ip-subtitle">
                <?php echo esc_html__( 'REAL-TIME TRANSACTION MONITORING & THREAT ANALYSIS', 'ironphantom' ); ?>
            </div>
        </div>

        <div class="ip-status">
            <?php if ( $mode === 'pro' ): ?>
                <?php echo esc_html__( 'IRONPHANTOM PRO', 'ironphantom' ); ?>
                <span class="ip-status-sub">
                    <?php echo esc_html__( 'Full Protection Active', 'ironphantom' ); ?>
                </span>
            <?php else: ?>
                <?php echo esc_html__( 'IRONPHANTOM FREE', 'ironphantom' ); ?>
                <span class="ip-status-sub">
                    <?php echo esc_html__( 'Core Protection Active', 'ironphantom' ); ?>
                </span>
            <?php endif; ?>
        </div>
    </header>

    <!-- ================= TRANSACTIONS ================= -->
    <section class="ip-transactions-section">
        <div class="ip-transactions-header">
            <h3 class="ip-section-title">
                <?php echo esc_html__( 'Live Transactions Monitoring', 'ironphantom' ); ?>
            </h3>
            <div class="ip-actions">
                <button id="ip-export" type="button"><?php echo esc_html__( 'Esporta', 'ironphantom' ); ?></button>
                <button id="ip-delete" type="button"><?php echo esc_html__( 'Elimina', 'ironphantom' ); ?></button>
            </div>
        </div>

        <div class="ip-table-wrapper">

            <table class="ip-transactions-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="ip-select-all" class="ip-checkbox"></th>
                        <th>Transaction ID</th>
                        <th>Date</th>
                        <th>IP Address</th>
                        <th>Password</th>
                        <th>Amount</th>
                        <th>Reasons</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="ip-tbody">
                    <!-- popolato via JS -->
                </tbody>
            </table>

            <div id="ip-empty-placeholder" class="ironphantom-empty-state" style="display:none;">
                <div class="empty-icon"></div>
                <div class="empty-title">No critical transactions detected</div>
                <div class="empty-subtitle">Monitoring active • Real-time analysis enabled</div>
            </div>

        </div>
    </section>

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

        <!-- ALERTS LIVE -->
        <div class="ip-stat-card" id="alerts-live-card">
            <div class="ip-stat-header">
                <span class="ip-stat-title">Alerts</span>
                <span class="ip-stat-badge"></span>
            </div>
            <ul class="ip-stat-list">
                <li>High-Risk Alerts: <strong>—</strong></li>
                <li>Medium Risk: <strong>—</strong></li>
                <li>Last Alert: <strong>—</strong></li>
            </ul>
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
                <li><div class="cerebrus-progress" id="cx-progress"></div></li>
                <li class="cx-demo-label">Behavioral Risk Engine • Live Analysis</li>
            </ul>
        </div>

        <!-- SYSTEM CHECK -->
        <div class="ip-stat-card" id="ip-system-card">
            <div class="ip-stat-title">System Check</div>
            <div class="ip-stat-value" id="ip-system-status">Idle</div>

            <ul class="ip-system-list" id="ip-system-list">
                <li data-check="php"><span class="label">PHP Version</span><span class="state">—</span></li>
                <li data-check="curl"><span class="label">cURL Availability</span><span class="state">—</span></li>
                <li data-check="firewall"><span class="label">Firewall / Network</span><span class="state">—</span></li>
                <li data-check="waf"><span class="label">WAF Detection</span><span class="state">—</span></li>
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

    <!-- ================= FOOTER ================= -->
    <footer class="ip-footer">
        <strong>Advanced Threat Detection • Real-Time Protection</strong>
    </footer>

</div>
<?php
}
}
