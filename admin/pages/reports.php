<?php if ( ! defined( 'ABSPATH' ) ) exit;

$start_date = sanitize_text_field( $_GET['start'] ?? gmdate( 'Y-m-d' ) );
$end_date   = sanitize_text_field( $_GET['end']   ?? gmdate( 'Y-m-d' ) );

$api       = new WPTLC_TeamLogger_API();
$timesheet = $api->get_timesheet( $start_date, $end_date );
$entries   = array();
$totals    = array(); // totals per employee

if ( ! is_wp_error( $timesheet ) ) {
    $raw     = is_array( $timesheet ) ? ( $timesheet['data'] ?? $timesheet ) : array();
    foreach ( $raw as $entry ) {
        $mins  = absint( $entry['duration_minutes'] ?? $entry['duration'] ?? 0 );
        $email = $entry['employee_email'] ?? $entry['email'] ?? '—';

        $entries[] = $entry;
        $totals[ $email ] = ( $totals[ $email ] ?? 0 ) + $mins;
    }
}

$grand_total = array_sum( $totals );

// Get projects for manual entry form
$projects     = $api->get_projects();
$project_list = array();
if ( ! is_wp_error( $projects ) ) {
    $project_list = is_array( $projects ) ? ( $projects['data'] ?? $projects ) : array();
}
?>
<div class="wrap wptlc-wrap">
    <h1 class="wptlc-page-title">📊 <?php esc_html_e( 'Time Reports', 'wp-teamlogger-connector' ); ?></h1>

    <!-- Date Filter -->
    <div class="wptlc-card wptlc-filter-bar">
        <form method="get" action="">
            <input type="hidden" name="page" value="wptlc-reports" />
            <div class="wptlc-filter-row">
                <label><?php esc_html_e( 'From', 'wp-teamlogger-connector' ); ?></label>
                <input type="date" name="start" value="<?php echo esc_attr( $start_date ); ?>" />
                <label><?php esc_html_e( 'To', 'wp-teamlogger-connector' ); ?></label>
                <input type="date" name="end" value="<?php echo esc_attr( $end_date ); ?>" />
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Load Report', 'wp-teamlogger-connector' ); ?></button>

                <!-- Quick filters -->
                <a href="?page=wptlc-reports&start=<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>&end=<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" class="button">Today</a>
                <a href="?page=wptlc-reports&start=<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( 'monday this week' ) ) ); ?>&end=<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" class="button">This Week</a>
                <a href="?page=wptlc-reports&start=<?php echo esc_attr( gmdate( 'Y-m-01' ) ); ?>&end=<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" class="button">This Month</a>
            </div>
        </form>
    </div>

    <?php if ( is_wp_error( $timesheet ) ) : ?>
        <div class="notice notice-error"><p>⚠️ <?php echo esc_html( $timesheet->get_error_message() ); ?></p></div>
    <?php else : ?>

    <!-- Summary cards -->
    <?php if ( ! empty( $totals ) ) : ?>
    <div class="wptlc-stats-row">
        <div class="wptlc-stat-card wptlc-stat-highlight">
            <div class="wptlc-stat-number"><?php echo esc_html( wptlc_format_minutes( $grand_total ) ); ?></div>
            <div class="wptlc-stat-label"><?php esc_html_e( 'Total Hours', 'wp-teamlogger-connector' ); ?></div>
        </div>
        <div class="wptlc-stat-card">
            <div class="wptlc-stat-number"><?php echo esc_html( count( $entries ) ); ?></div>
            <div class="wptlc-stat-label"><?php esc_html_e( 'Time Entries', 'wp-teamlogger-connector' ); ?></div>
        </div>
        <div class="wptlc-stat-card">
            <div class="wptlc-stat-number"><?php echo esc_html( count( $totals ) ); ?></div>
            <div class="wptlc-stat-label"><?php esc_html_e( 'Team Members', 'wp-teamlogger-connector' ); ?></div>
        </div>
    </div>

    <!-- Per-employee summary -->
    <div class="wptlc-card">
        <h2><?php esc_html_e( 'Summary by Employee', 'wp-teamlogger-connector' ); ?>
            <span class="wptlc-date"><?php echo esc_html( $start_date . ' → ' . $end_date ); ?></span>
        </h2>
        <table class="wptlc-table widefat">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Employee', 'wp-teamlogger-connector' ); ?></th>
                    <th><?php esc_html_e( 'Total Time', 'wp-teamlogger-connector' ); ?></th>
                    <th><?php esc_html_e( 'Share', 'wp-teamlogger-connector' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php arsort( $totals );
                foreach ( $totals as $email => $mins ) :
                    $pct = $grand_total > 0 ? round( ( $mins / $grand_total ) * 100 ) : 0;
                ?>
                <tr>
                    <td><?php echo esc_html( $email ); ?></td>
                    <td><span class="wptlc-duration"><?php echo esc_html( wptlc_format_minutes( $mins ) ); ?></span></td>
                    <td>
                        <div class="wptlc-progress">
                            <div class="wptlc-progress-bar" style="width:<?php echo esc_attr( $pct ); ?>%"></div>
                        </div>
                        <small><?php echo esc_html( $pct ); ?>%</small>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Detailed entries -->
    <div class="wptlc-card">
        <h2><?php esc_html_e( 'Detailed Time Entries', 'wp-teamlogger-connector' ); ?></h2>
        <?php if ( empty( $entries ) ) : ?>
            <p class="wptlc-muted"><?php esc_html_e( 'No time entries found for this date range.', 'wp-teamlogger-connector' ); ?></p>
        <?php else : ?>
            <table class="wptlc-table widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Date', 'wp-teamlogger-connector' ); ?></th>
                        <th><?php esc_html_e( 'Employee', 'wp-teamlogger-connector' ); ?></th>
                        <th><?php esc_html_e( 'Project', 'wp-teamlogger-connector' ); ?></th>
                        <th><?php esc_html_e( 'Task', 'wp-teamlogger-connector' ); ?></th>
                        <th><?php esc_html_e( 'Duration', 'wp-teamlogger-connector' ); ?></th>
                        <th><?php esc_html_e( 'Notes', 'wp-teamlogger-connector' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $entries as $entry ) :
                        $mins = absint( $entry['duration_minutes'] ?? $entry['duration'] ?? 0 );
                    ?>
                    <tr>
                        <td><?php echo esc_html( $entry['date'] ?? $entry['work_date'] ?? '—' ); ?></td>
                        <td><?php echo esc_html( $entry['employee_email'] ?? $entry['email'] ?? '—' ); ?></td>
                        <td><?php echo esc_html( $entry['project_name'] ?? $entry['project'] ?? '—' ); ?></td>
                        <td><?php echo esc_html( $entry['task_name'] ?? $entry['task'] ?? '—' ); ?></td>
                        <td><span class="wptlc-duration"><?php echo esc_html( wptlc_format_minutes( $mins ) ); ?></span></td>
                        <td class="wptlc-notes"><?php echo esc_html( $entry['notes'] ?? $entry['description'] ?? '' ); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php endif; ?>

    <!-- Add Manual Entry -->
    <div class="wptlc-card">
        <h2><?php esc_html_e( '+ Add Manual Time Entry', 'wp-teamlogger-connector' ); ?></h2>
        <div class="wptlc-form-row">
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Employee Email', 'wp-teamlogger-connector' ); ?></label>
                <input type="email" id="wptlc-me-email" class="regular-text" placeholder="employee@example.com" />
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Project', 'wp-teamlogger-connector' ); ?></label>
                <select id="wptlc-me-project">
                    <option value=""><?php esc_html_e( '— Select —', 'wp-teamlogger-connector' ); ?></option>
                    <?php foreach ( $project_list as $p ) :
                        $pname = $p['project_name'] ?? $p['name'] ?? '';
                    ?>
                        <option value="<?php echo esc_attr( $pname ); ?>"><?php echo esc_html( $pname ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Task', 'wp-teamlogger-connector' ); ?></label>
                <input type="text" id="wptlc-me-task" class="regular-text" placeholder="Task name" />
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Date', 'wp-teamlogger-connector' ); ?></label>
                <input type="date" id="wptlc-me-date" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" />
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Duration (minutes)', 'wp-teamlogger-connector' ); ?></label>
                <input type="number" id="wptlc-me-minutes" min="1" placeholder="60" style="width:100px;" />
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Notes', 'wp-teamlogger-connector' ); ?></label>
                <input type="text" id="wptlc-me-notes" class="regular-text" placeholder="Optional notes" />
            </div>
        </div>
        <button type="button" id="wptlc-add-entry-btn" class="button button-primary">
            <?php esc_html_e( '+ Add Entry', 'wp-teamlogger-connector' ); ?>
        </button>
        <div id="wptlc-add-entry-msg" style="margin-top:10px;display:none;"></div>
    </div>

</div>
