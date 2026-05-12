<?php if ( ! defined( 'ABSPATH' ) ) exit;
$settings = get_option( 'wptlc_settings', array() );
?>
<div class="wrap wptlc-wrap">
    <h1 class="wptlc-page-title">⚙️ <?php esc_html_e( 'TeamLogger Settings', 'wp-teamlogger-connector' ); ?></h1>

    <?php if ( isset( $_GET['settings-updated'] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Settings saved.', 'wp-teamlogger-connector' ); ?></strong></p></div>
    <?php endif; ?>

    <div class="wptlc-grid">

        <!-- Settings Form -->
        <div class="wptlc-card">
            <h2><?php esc_html_e( 'API Configuration', 'wp-teamlogger-connector' ); ?></h2>
            <form method="post" action="options.php">
                <?php settings_fields( 'wptlc_settings_group' ); ?>
                <table class="form-table">
                    <tr>
                        <th><label for="wptlc_api_key"><?php esc_html_e( 'API Key', 'wp-teamlogger-connector' ); ?></label></th>
                        <td>
                            <input type="password" id="wptlc_api_key" name="wptlc_settings[api_key]"
                                value="<?php echo esc_attr( $settings['api_key'] ?? '' ); ?>"
                                class="regular-text" placeholder="Your TeamLogger API key" autocomplete="off" />
                            <p class="description">
                                <?php esc_html_e( 'Find your API key in TeamLogger dashboard → Settings → API Integration.', 'wp-teamlogger-connector' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="wptlc_company_id"><?php esc_html_e( 'Company ID', 'wp-teamlogger-connector' ); ?></label></th>
                        <td>
                            <input type="text" id="wptlc_company_id" name="wptlc_settings[company_id]"
                                value="<?php echo esc_attr( $settings['company_id'] ?? '' ); ?>"
                                class="regular-text" placeholder="Your company ID" />
                            <p class="description">
                                <?php esc_html_e( 'Found in TeamLogger dashboard → Settings → Company.', 'wp-teamlogger-connector' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="wptlc_base_url"><?php esc_html_e( 'API Base URL', 'wp-teamlogger-connector' ); ?></label></th>
                        <td>
                            <input type="url" id="wptlc_base_url" name="wptlc_settings[base_url]"
                                value="<?php echo esc_attr( $settings['base_url'] ?? 'https://api2.teamlogger.com/api' ); ?>"
                                class="regular-text" />
                            <p class="description"><?php esc_html_e( 'Default: https://api2.teamlogger.com/api — only change if you self-host.', 'wp-teamlogger-connector' ); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button( __( 'Save Settings', 'wp-teamlogger-connector' ) ); ?>
            </form>
        </div>

        <!-- Connection Test -->
        <div class="wptlc-card">
            <h2><?php esc_html_e( '🔌 Test Connection', 'wp-teamlogger-connector' ); ?></h2>
            <p><?php esc_html_e( 'Verify your API key and company ID are working.', 'wp-teamlogger-connector' ); ?></p>
            <button type="button" id="wptlc-test-btn" class="button button-secondary button-large">
                <?php esc_html_e( 'Test Connection', 'wp-teamlogger-connector' ); ?>
            </button>
            <div id="wptlc-test-result" style="margin-top:12px;display:none;"></div>

            <hr>
            <h2><?php esc_html_e( 'ℹ️ About This Plugin', 'wp-teamlogger-connector' ); ?></h2>
            <p><?php esc_html_e( 'WP TeamLogger Connector bridges your WordPress site with TeamLogger time tracking.', 'wp-teamlogger-connector' ); ?></p>
            <ul style="list-style:disc;padding-left:20px;">
                <li><?php esc_html_e( 'View and create projects from WordPress', 'wp-teamlogger-connector' ); ?></li>
                <li><?php esc_html_e( 'Manage tasks per project', 'wp-teamlogger-connector' ); ?></li>
                <li><?php esc_html_e( 'View time reports with date filtering', 'wp-teamlogger-connector' ); ?></li>
                <li><?php esc_html_e( 'Add manual time entries', 'wp-teamlogger-connector' ); ?></li>
                <li><?php esc_html_e( 'Manage team members and project assignments', 'wp-teamlogger-connector' ); ?></li>
                <li><?php esc_html_e( 'Dashboard widget with today\'s activity', 'wp-teamlogger-connector' ); ?></li>
            </ul>
            <p>
                <strong><?php esc_html_e( 'Built by', 'wp-teamlogger-connector' ); ?>:</strong>
                <a href="https://www.upwork.com/freelancers/vaibhavkumar" target="_blank">Vaibhav Kumar</a> |
                <a href="https://github.com/vaibhavkumar-WPDEV/wp-teamlogger-connector" target="_blank">GitHub</a>
            </p>
        </div>

    </div>
</div>
