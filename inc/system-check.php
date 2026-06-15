<?php
/**
 * IronPhantom System Check
 * Version: 1.0.8
 * Ensures the Compatibility Check and Cloud Console pages are styled consistently.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class IronPhantom_System_Check {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_admin_pages' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_ironphantom_system_check', [ $this, 'run_system_check' ] );
    }

    /** Register admin pages */
    public function register_admin_pages() {
        $api_key    = get_option( IRONPHANTOM_OPT_APIKEY, '' );
        $is_enabled = get_option( IRONPHANTOM_OPT_ENABLED, 'no' );

        // Warning if plugin is not active yet.
        // Do not return here: the IronPhantom dashboard page must remain accessible
        // so the setup wizard can be displayed before the API key exists.
        if ( empty( $api_key ) || $is_enabled !== 'yes' ) {
            add_action( 'admin_notices', function() {
                echo '<div class="notice notice-warning"><p><strong>IronPhantom</strong> is not active yet. Please complete the setup to unlock the dashboard.</p></div>';
            });
        }

        // Dashboard main page
        add_menu_page(
            'IronPhantom Security',
            'IronPhantom',
            'manage_options',
            'ironphantom-dashboard',
            'ironphantom_render_dashboard_page',
            'dashicons-shield-alt',
            58
        );

/*

        // Submenu: Compatibility Check
        add_submenu_page(
            'ironphantom-dashboard',
            'Compatibility Check',
            'Compatibility Check',
            'manage_options',
            'ironphantom-system-check',
            [ $this, 'render_system_check_page' ]
        );
*/



/*
        // Submenu: IronPhantom Pro
        add_submenu_page(
            'ironphantom-dashboard',
            'IronPhantom Pro',
            'IronPhantom Pro',
            'manage_options',
            'ironphantom-pro',
            'ironphantom_render_pro_coming_soon_page'

        );
        */
    }


    /** Load CSS & JS (also for Cloud Console page) */
    public function enqueue_assets( $hook ) {

        if (! is_string( $hook ) ) return;

        if (
            strpos( $hook, 'ironphantom-dashboard' ) === false &&
            strpos( $hook, 'ironphantom-system-check' ) === false &&
            strpos( $hook, 'ironphantom-pro' ) === false
        ) {
            return;
        }

        wp_enqueue_style(
            'ironphantom-system-check',
            plugins_url( 'assets/css/system-check.css', dirname( __FILE__ ) ),
            [],
            '1.0.9'
        );

        wp_enqueue_script(
            'ironphantom-system-check',
            plugins_url( 'assets/system-check.js', dirname( __FILE__ ) ),
            [ 'jquery' ],
            '1.0.9',
            true
        );

        wp_localize_script( 'ironphantom-system-check', 'IronPhantomAjax', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'ironphantom_system_check_nonce' ),
        ]);

/*

        // css per la pagina ironphantom PRO
        if ( strpos( $hook, 'ironphantom-pro' ) !== false ) {
            wp_enqueue_style(
                'ironphantom-coming-soon-pro',
                plugins_url( 'assets/css/coming-soon-pro.css', dirname( __FILE__ ) ),
                [ 'ironphantom-system-check' ],
                filemtime( plugin_dir_path( dirname( __FILE__ ) ) . 'assets/css/coming-soon-pro.css' )
            );
        }
        */
    }



    /** Main dashboard */
    public function render_dashboard_placeholder() {
        ?>
        <div class="wrap ironphantom-wrap">
            <div class="iron-header">
                <img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . '../assets/img/my_logo.png' ); ?>" alt="IronPhantom Logo" class="iron-logo">
                <h1>IronPhantom Security Suite</h1>
                <p class="subtitle">AI-Powered Fraud Detection &amp; System Diagnostics</p>
            </div>

            <div class="iron-card">
                <h2>Welcome to the IronPhantom Console ⚙️</h2>
                <p>From here you can monitor your system status, run compatibility checks, and view real-time anti-fraud logs.<br><br>
                This plugin uses <strong>MGFirewallAI</strong> to detect anomalies and prevent fraudulent WooCommerce orders, ensuring <em>enterprise-grade protection</em> for your store.</p>
            </div>

            <div class="iron-actions">
                <a href="<?php echo esc_url( admin_url('admin.php?page=ironphantom-system-check') ); ?>" class="button iron-btn">🔍 Run System Check</a>
            </div>
        </div>
        <?php
    }

    /** Compatibility Check page */
    public function render_system_check_page() {
        ?>
        <div class="wrap ironphantom-wrap">
            <h1>IronPhantom Compatibility Check</h1>
            <p>This tool verifies server compatibility and secure connectivity with IronPhantom’s cloud infrastructure.</p>

            <div id="ironphantom-checklist">
                <div class="check-item" data-check="php">PHP Version</div>
                <div class="check-item" data-check="curl">cURL Availability</div>
                <div class="check-item" data-check="firewall">Firewall / Network Reachability</div>
                <div class="check-item" data-check="waf">WAF Detection</div>
            </div>

            <button id="ironphantom-start" class="button iron-btn">Start Check</button>
            <div id="ironphantom-result"></div>
        </div>
        <?php
    }

    /** Cloud Console page */
    public function render_cloud_console_page() {
        $url = esc_url( 'https://redflagai.tech/access' );
        ?>
        <div class="wrap ironphantom-wrap">
            <div class="iron-header">
                <img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . '../assets/img/my_logo.png' ); ?>" alt="IronPhantom Logo" class="iron-logo">
                <h1>IronPhantom Cloud Console</h1>
                <p class="subtitle">Secure AI Management &amp; Cloud Intelligence Access</p>
            </div>

            <div class="iron-card">
                <h2>Access Your Cloud Dashboard ☁️</h2>
                <p>
                    The IronPhantom Cloud Console allows you to manage advanced AI security settings,
                    monitor real-time fraud analytics, and control API access for your WooCommerce store.<br><br>
                    Open the console in a new browser tab to continue.
                </p>

                <div class="iron-actions">
                    <button id="ironphantom-open-console" class="button iron-btn">
                        🌐 Open Cloud Console
                    </button>
                </div>

                <p style="text-align:center; margin-top:20px; color:var(--iron-muted);">
                    If the popup doesn’t open automatically,
                    <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" style="color:var(--iron-red-light); text-decoration:none;">
                        click here to open it manually
                    </a>.
                </p>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const btn = document.getElementById('ironphantom-open-console');
                    if (btn) {
                        btn.addEventListener('click', function() {
                            window.open('<?php echo esc_js($url); ?>', '_blank', 'noopener,noreferrer');
                        });
                    }
                });
            </script>
        </div>
        <?php
    }

    /** AJAX handler */
    public function run_system_check() {
        check_ajax_referer( 'ironphantom_system_check_nonce', 'nonce' );

        $results = [];

        // PHP version check
        $results['php'] = [
            'label'  => 'PHP ' . PHP_VERSION,
            'status' => version_compare( PHP_VERSION, '8.0', '>=' ) ? 'ok' : 'fail'
        ];

        // cURL check
        $results['curl'] = [
            'label'  => function_exists( 'curl_version' ) ? 'Enabled' : 'Missing',
            'status' => function_exists( 'curl_version' ) ? 'ok' : 'fail'
        ];

        // Network reachability
        $url  = 'https://redflagai.tech/api/predict';
        $resp = wp_remote_get( $url, [
            'timeout'     => 5,
            'redirection' => 3,
            'sslverify'   => true,
        ]);

        if ( is_wp_error( $resp ) ) {
            $results['firewall'] = [
                'label'  => sanitize_text_field( $resp->get_error_message() ),
                'status' => 'fail'
            ];
        } else {
            $code = (int) wp_remote_retrieve_response_code( $resp );
            if ( $code === 200 ) {
                $label = 'HTTP 200 (OK)';
                $status = 'ok';
            } elseif ( $code === 405 ) {
                $label = 'HTTP 405 (reachable, POST required)';
                $status = 'ok';
            } else {
                $label = 'HTTP ' . $code;
                $status = ( $code >= 200 && $code < 400 ) ? 'ok' : 'warn';
            }

            $results['firewall'] = [
                'label'  => $label,
                'status' => $status
            ];
        }

        // ✅ FIXED WAF detection (no more array warnings)
        $headers = [];
        if ( ! is_wp_error( $resp ) ) {
            $raw_headers = wp_remote_retrieve_headers( $resp );
            if ( $raw_headers instanceof WP_Http_Headers ) {
                $headers = $raw_headers->getAll();
            } elseif ( is_array( $raw_headers ) ) {
                $headers = $raw_headers;
            }
        }

        // Flatten header values safely
        $headers_flat = [];
        if ( is_array( $headers ) ) {
            foreach ( $headers as $key => $value ) {
                if ( is_array( $value ) ) {
                    $headers_flat[] = implode( ' ', $value );
                } else {
                    $headers_flat[] = $value;
                }
            }
        }

        $joined = strtolower( implode( ' ', array_map( 'sanitize_text_field', $headers_flat ) ) );

        if ( preg_match( '/cloudflare|sucuri|mod_security|wordfence|imunify|akamai/', $joined ) ) {
            $results['waf'] = [
                'label'  => 'Possible WAF detected',
                'status' => 'warn'
            ];
        } else {
            $results['waf'] = [
                'label'  => 'No WAF signatures detected',
                'status' => 'ok'
            ];
        }

        wp_send_json_success( $results );
    }
}

new IronPhantom_System_Check();
