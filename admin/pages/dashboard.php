<?php if ( ! defined( 'ABSPATH' ) ) exit;
$settings = get_option( 'wptlc_settings', array() );
$api_configured = ! empty( $settings['api_key'] );
$today = gmdate( 'Y-m-d' );

if ( $api_configured ) {
    $api       = new WPTLC_TeamLogger_API();
    $projects  = $api->get_projects();
    $timesheet = $api->get_timesheet( $today, $today );
    $users     = $api->get_users();
}
?>
<div class="wrap wptlc-wrap">
    <h1 class="wptlc-page-title">⏱ <?php esc_html_e( 'TeamLogger Dashboard', 'wp-teamlogger-connector' ); ?></h1>

    <?php if ( ! $api_configured ) : ?>
        <div class="notice notice-warning">
            <p>
                <?php esc_html_e( 'TeamLogger is not configured yet.', 'wp-teamlogger-connector' ); ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wptlc-settings' ) ); ?>">
                    <?php esc_html_e( 'Add your API key →', 'wp-teamlogger-connector' ); ?>
                </a>
            </p>
        </div>
    <?php else : ?>

    <!-- Stats Row -->
    <div class="wptlc-stats-row">
        <?php
        $project_count = is_wp_error( $projects ) ? '—' : count( is_array( $projects ) ? ( $projects['data'] ?? $projects ) : array() );
        $user_count    = is_wp_error( $users )    ? '—' : count( is_array( $users )    ? ( $users['data']    ?? $users )    : array() );

        $entries = array();
        $total_today = 0;
        if ( ! is_wp_error( $timesheet ) ) {
            $entries = is_array( $timesheet ) ? ( $timesheet['data'] ?? $timesheet ) : array();
            foreach ( $entries as $e ) {
                $total_today += absint( $e['duration_minutes'] ?? $e['duration'] ?? 0 );
            }
        }
        ?>
        <div class="wptlc-stat-card">
            <div class="wptlc-stat-number"><?php echo esc_html( $project_count ); ?></div>
            <div class="wptlc-stat-label"><?php esc_html_e( 'Projects', 'wp-teamlogger-connector' ); ?></div>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=wptlc-projects' ) ); ?>" class="wptlc-stat-link">View All →</a>
        </div>
        <div class="wptlc-stat-card">
            <div class="wptlc-stat-number"><?php echo esc_html( $user_count ); ?></div>
            <div class="wptlc-stat-label"><?php esc_html_e( 'Team Members', 'wp-teamlogger-connector' ); ?></div>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=wptlc-team' ) ); ?>" class="wptlc-stat-link">View All →</a>
        </div>
        <div class="wptlc-stat-card wptlc-stat-highlight">
            <div class="wptlc-stat-number"><?php echo esc_html( wptlc_format_minutes( $total_today ) ); ?></div>
            <div class="wptlc-stat-label"><?php esc_html_e( "Today's Total Time", 'wp-teamlogger-connector' ); ?></div>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=wptlc-reports' ) ); ?>" class="wptlc-stat-link">Full Report →</a>
        </div>
        <div class="wptlc-stat-card">
            <div class="wptlc-stat-number"><?php echo esc_html( count( $entries ) ); ?></div>
            <div class="wptlc-stat-label"><?php esc_html_e( "Today's Entries", 'wp-teamlogger-connector' ); ?></div>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=wptlc-reports' ) ); ?>" class="wptlc-stat-link">View →</a>
        </div>
    </div>

    <div class="wptlc-grid">

        <!-- Today's Time Entries -->
        <div class="wptlc-card">
            <div class="wptlc-card-header">
                <h2><?php esc_html_e( "Today's Activity", 'wp-teamlogger-connector' ); ?> <span class="wptlc-date"><?php echo esc_html( $today ); ?></span></h2>
            </div>
            <?php if ( is_wp_error( $timesheet ) ) : ?>
                <p class="wptlc-error">⚠️ <?php echo esc_html( $timesheet->get_error_message() ); ?></p>
            <?php elseif ( empty( $entries ) ) : ?>
                <p class="wptlc-muted"><?php esc_html_e( 'No time tracked today yet.', 'wp-teamlogger-connector' ); ?></p>
            <?php else : ?>
                <table class="wptlc-table widefat">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Employee', 'wp-teamlogger-connector' ); ?></th>
                            <th><?php esc_html_e( 'Project', 'wp-teamlogger-connector' ); ?></th>
                            <th><?php esc_html_e( 'Task', 'wp-teamlogger-connector' ); ?></th>
                            <th><?php esc_html_e( 'Duration', 'wp-teamlogger-connector' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( array_slice( $entries, 0, 15 ) as $entry ) :
                            $mins = absint( $entry['duration_minutes'] ?? $entry['duration'] ?? 0 );
                        ?>
                        <tr>
                            <td><?php echo esc_html( $entry['employee_email'] ?? $entry['email'] ?? '—' ); ?></td>
                            <td><?php echo esc_html( $entry['project_name'] ?? $entry['project'] ?? '—' ); ?></td>
                            <td><?php echo esc_html( $entry['task_name'] ?? $entry['task'] ?? '—' ); ?></td>
                            <td><span class="wptlc-duration"><?php echo esc_html( wptlc_format_minutes( $mins ) ); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ( count( $entries ) > 15 ) : ?>
                    <p class="wptlc-muted" style="margin-top:8px;">
                        <?php printf( esc_html__( '+%d more entries. ', 'wp-teamlogger-connector' ), count( $entries ) - 15 ); ?>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wptlc-reports' ) ); ?>"><?php esc_html_e( 'View full report →', 'wp-teamlogger-connector' ); ?></a>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Recent Projects -->
        <div class="wptlc-card">
            <div class="wptlc-card-header">
                <h2><?php esc_html_e( 'Projects', 'wp-teamlogger-connector' ); ?></h2>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wptlc-projects' ) ); ?>" class="button button-small">
                    <?php esc_html_e( 'Manage →', 'wp-teamlogger-connector' ); ?>
                </a>
            </div>
            <?php if ( is_wp_error( $projects ) ) : ?>
                <p class="wptlc-error">⚠️ <?php echo esc_html( $projects->get_error_message() ); ?></p>
            <?php else :
                $project_list = is_array( $projects ) ? ( $projects['data'] ?? $projects ) : array();
            ?>
                <?php if ( empty( $project_list ) ) : ?>
                    <p class="wptlc-muted"><?php esc_html_e( 'No projects yet.', 'wp-teamlogger-connector' ); ?></p>
                <?php else : ?>
                    <ul class="wptlc-project-list">
                        <?php foreach ( array_slice( $project_list, 0, 10 ) as $project ) : ?>
                        <li>
                            <span class="wptlc-project-dot"></span>
                            <strong><?php echo esc_html( $project['project_name'] ?? $project['name'] ?? '—' ); ?></strong>
                            <span class="wptlc-badge"><?php echo esc_html( $project['project_type'] ?? 'RESTRICTED' ); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    </div>

    <?php endif; ?>
</div>
