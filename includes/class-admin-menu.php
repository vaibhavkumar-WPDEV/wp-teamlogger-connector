<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPTLC_Admin_Menu {

    public function __construct() {
        add_action( 'admin_menu',             array( $this, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts',  array( $this, 'enqueue_assets' ) );
        add_action( 'admin_init',             array( $this, 'register_settings' ) );
        add_action( 'wp_dashboard_setup',     array( $this, 'register_dashboard_widget' ) );
    }

    public function register_menu() {
        add_menu_page(
            __( 'TeamLogger', 'wp-teamlogger-connector' ),
            __( 'TeamLogger', 'wp-teamlogger-connector' ),
            'manage_options',
            'wptlc-dashboard',
            array( $this, 'render_dashboard' ),
            'dashicons-clock',
            56
        );

        add_submenu_page(
            'wptlc-dashboard',
            __( 'Dashboard', 'wp-teamlogger-connector' ),
            __( 'Dashboard', 'wp-teamlogger-connector' ),
            'manage_options',
            'wptlc-dashboard',
            array( $this, 'render_dashboard' )
        );

        add_submenu_page(
            'wptlc-dashboard',
            __( 'Projects', 'wp-teamlogger-connector' ),
            __( 'Projects', 'wp-teamlogger-connector' ),
            'manage_options',
            'wptlc-projects',
            array( $this, 'render_projects' )
        );

        add_submenu_page(
            'wptlc-dashboard',
            __( 'Tasks', 'wp-teamlogger-connector' ),
            __( 'Tasks', 'wp-teamlogger-connector' ),
            'manage_options',
            'wptlc-tasks',
            array( $this, 'render_tasks' )
        );

        add_submenu_page(
            'wptlc-dashboard',
            __( 'Time Reports', 'wp-teamlogger-connector' ),
            __( 'Time Reports', 'wp-teamlogger-connector' ),
            'manage_options',
            'wptlc-reports',
            array( $this, 'render_reports' )
        );

        add_submenu_page(
            'wptlc-dashboard',
            __( 'Team Members', 'wp-teamlogger-connector' ),
            __( 'Team Members', 'wp-teamlogger-connector' ),
            'manage_options',
            'wptlc-team',
            array( $this, 'render_team' )
        );

        add_submenu_page(
            'wptlc-dashboard',
            __( 'Settings', 'wp-teamlogger-connector' ),
            __( 'Settings', 'wp-teamlogger-connector' ),
            'manage_options',
            'wptlc-settings',
            array( $this, 'render_settings' )
        );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'wptlc' ) === false && $hook !== 'index.php' ) {
            return;
        }

        wp_enqueue_style(
            'wptlc-admin',
            WPTLC_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            WPTLC_VERSION
        );

        wp_enqueue_script(
            'wptlc-admin',
            WPTLC_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            WPTLC_VERSION,
            true
        );

        wp_localize_script( 'wptlc-admin', 'wptlc', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'wptlc_nonce' ),
            'i18n'     => array(
                'confirm_delete' => __( 'Are you sure?', 'wp-teamlogger-connector' ),
                'loading'        => __( 'Loading...', 'wp-teamlogger-connector' ),
                'success'        => __( 'Done!', 'wp-teamlogger-connector' ),
                'error'          => __( 'Something went wrong.', 'wp-teamlogger-connector' ),
            ),
        ) );
    }

    public function register_settings() {
        register_setting( 'wptlc_settings_group', 'wptlc_settings', array(
            'sanitize_callback' => array( $this, 'sanitize_settings' ),
        ) );
    }

    public function sanitize_settings( $input ) {
        return array(
            'api_key'    => sanitize_text_field( $input['api_key']    ?? '' ),
            'company_id' => sanitize_text_field( $input['company_id'] ?? '' ),
            'base_url'   => esc_url_raw( $input['base_url'] ?? 'https://api2.teamlogger.com/api' ),
        );
    }

    public function register_dashboard_widget() {
        wp_add_dashboard_widget(
            'wptlc_dashboard_widget',
            __( '⏱ TeamLogger — Today\'s Activity', 'wp-teamlogger-connector' ),
            array( $this, 'render_dashboard_widget' )
        );
    }

    // ── Page renderers ────────────────────────────────────────────

    public function render_dashboard() {
        require_once WPTLC_PLUGIN_DIR . 'admin/pages/dashboard.php';
    }

    public function render_projects() {
        require_once WPTLC_PLUGIN_DIR . 'admin/pages/projects.php';
    }

    public function render_tasks() {
        require_once WPTLC_PLUGIN_DIR . 'admin/pages/tasks.php';
    }

    public function render_reports() {
        require_once WPTLC_PLUGIN_DIR . 'admin/pages/reports.php';
    }

    public function render_team() {
        require_once WPTLC_PLUGIN_DIR . 'admin/pages/team.php';
    }

    public function render_settings() {
        require_once WPTLC_PLUGIN_DIR . 'admin/pages/settings.php';
    }

    public function render_dashboard_widget() {
        $settings = get_option( 'wptlc_settings', array() );
        if ( empty( $settings['api_key'] ) ) {
            echo '<p>' . esc_html__( 'Configure your TeamLogger API key in ', 'wp-teamlogger-connector' );
            echo '<a href="' . esc_url( admin_url( 'admin.php?page=wptlc-settings' ) ) . '">';
            echo esc_html__( 'Settings', 'wp-teamlogger-connector' ) . '</a>.</p>';
            return;
        }

        $api        = new WPTLC_TeamLogger_API();
        $today      = gmdate( 'Y-m-d' );
        $timesheet  = $api->get_timesheet( $today, $today );

        if ( is_wp_error( $timesheet ) ) {
            echo '<p class="wptlc-error">⚠️ ' . esc_html( $timesheet->get_error_message() ) . '</p>';
            return;
        }

        $entries = is_array( $timesheet ) ? ( $timesheet['data'] ?? $timesheet ) : array();
        $total   = 0;

        echo '<div class="wptlc-widget">';

        if ( empty( $entries ) ) {
            echo '<p class="wptlc-muted">' . esc_html__( 'No time tracked today yet.', 'wp-teamlogger-connector' ) . '</p>';
        } else {
            echo '<table class="wptlc-widget-table">';
            echo '<thead><tr><th>Employee</th><th>Project</th><th>Time</th></tr></thead>';
            echo '<tbody>';

            foreach ( array_slice( $entries, 0, 8 ) as $entry ) {
                $minutes = absint( $entry['duration_minutes'] ?? $entry['duration'] ?? 0 );
                $total  += $minutes;
                printf(
                    '<tr><td>%s</td><td>%s</td><td>%s</td></tr>',
                    esc_html( $entry['employee_email'] ?? $entry['email'] ?? '—' ),
                    esc_html( $entry['project_name']   ?? $entry['project'] ?? '—' ),
                    esc_html( wptlc_format_minutes( $minutes ) )
                );
            }

            echo '</tbody></table>';
        }

        printf(
            '<div class="wptlc-widget-footer">Total today: <strong>%s</strong> &nbsp;|&nbsp; <a href="%s">Full Report →</a></div>',
            esc_html( wptlc_format_minutes( $total ) ),
            esc_url( admin_url( 'admin.php?page=wptlc-reports' ) )
        );

        echo '</div>';
    }
}

// ── Helper ────────────────────────────────────────────────────────

function wptlc_format_minutes( $minutes ) {
    $minutes = absint( $minutes );
    $h = floor( $minutes / 60 );
    $m = $minutes % 60;
    if ( $h > 0 ) {
        return "{$h}h {$m}m";
    }
    return "{$m}m";
}
