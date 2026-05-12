<?php if ( ! defined( 'ABSPATH' ) ) exit;
$api          = new WPTLC_TeamLogger_API();
$projects     = $api->get_projects();
$project_list = array();
if ( ! is_wp_error( $projects ) ) {
    $project_list = is_array( $projects ) ? ( $projects['data'] ?? $projects ) : array();
}

$selected_project = sanitize_text_field( $_GET['project'] ?? '' );
$tasks = array();
if ( $selected_project ) {
    $tasks_result = $api->get_tasks( $selected_project );
    if ( ! is_wp_error( $tasks_result ) ) {
        $tasks = is_array( $tasks_result ) ? ( $tasks_result['data'] ?? $tasks_result ) : array();
    }
}
?>
<div class="wrap wptlc-wrap">
    <h1 class="wptlc-page-title">✅ <?php esc_html_e( 'Tasks', 'wp-teamlogger-connector' ); ?></h1>

    <div class="wptlc-grid">

        <!-- Create Task -->
        <div class="wptlc-card wptlc-card-narrow">
            <h2><?php esc_html_e( '+ Create New Task', 'wp-teamlogger-connector' ); ?></h2>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Task Name', 'wp-teamlogger-connector' ); ?></label>
                <input type="text" id="wptlc-task-name" class="regular-text" placeholder="e.g. Homepage redesign" />
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Project', 'wp-teamlogger-connector' ); ?></label>
                <select id="wptlc-task-project">
                    <option value=""><?php esc_html_e( '— Select Project —', 'wp-teamlogger-connector' ); ?></option>
                    <?php foreach ( $project_list as $p ) :
                        $pname = $p['project_name'] ?? $p['name'] ?? '';
                    ?>
                        <option value="<?php echo esc_attr( $pname ); ?>"
                            <?php selected( $selected_project, $pname ); ?>>
                            <?php echo esc_html( $pname ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Assign To (email)', 'wp-teamlogger-connector' ); ?></label>
                <input type="email" id="wptlc-task-email" class="regular-text" placeholder="employee@example.com" />
                <p class="description"><?php esc_html_e( 'Optional. Leave blank for unassigned.', 'wp-teamlogger-connector' ); ?></p>
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Description', 'wp-teamlogger-connector' ); ?></label>
                <textarea id="wptlc-task-desc" rows="3" style="width:100%;"></textarea>
            </div>
            <button type="button" id="wptlc-create-task-btn" class="button button-primary">
                <?php esc_html_e( '+ Create Task', 'wp-teamlogger-connector' ); ?>
            </button>
            <div id="wptlc-create-task-msg" style="margin-top:10px;display:none;"></div>
        </div>

        <!-- Tasks List -->
        <div class="wptlc-card">
            <div class="wptlc-card-header">
                <h2><?php esc_html_e( 'Tasks', 'wp-teamlogger-connector' ); ?></h2>
                <div class="wptlc-project-filter">
                    <select id="wptlc-filter-project">
                        <option value=""><?php esc_html_e( 'Filter by project…', 'wp-teamlogger-connector' ); ?></option>
                        <?php foreach ( $project_list as $p ) :
                            $pname = $p['project_name'] ?? $p['name'] ?? '';
                        ?>
                            <option value="<?php echo esc_attr( $pname ); ?>"
                                <?php selected( $selected_project, $pname ); ?>>
                                <?php echo esc_html( $pname ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" id="wptlc-load-tasks-btn" class="button">
                        <?php esc_html_e( 'Load Tasks', 'wp-teamlogger-connector' ); ?>
                    </button>
                </div>
            </div>

            <div id="wptlc-tasks-container">
                <?php if ( $selected_project && empty( $tasks ) ) : ?>
                    <p class="wptlc-muted"><?php esc_html_e( 'No tasks found in this project.', 'wp-teamlogger-connector' ); ?></p>
                <?php elseif ( ! empty( $tasks ) ) : ?>
                    <table class="wptlc-table widefat striped">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Task', 'wp-teamlogger-connector' ); ?></th>
                                <th><?php esc_html_e( 'Assignee', 'wp-teamlogger-connector' ); ?></th>
                                <th><?php esc_html_e( 'Status', 'wp-teamlogger-connector' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $tasks as $task ) : ?>
                            <tr>
                                <td><strong><?php echo esc_html( $task['task_name'] ?? $task['name'] ?? '—' ); ?></strong>
                                    <?php if ( ! empty( $task['description'] ) ) : ?>
                                        <p class="wptlc-muted" style="margin:2px 0 0;"><?php echo esc_html( wp_trim_words( $task['description'], 12 ) ); ?></p>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html( $task['assignee_email'] ?? $task['assignee'] ?? '—' ); ?></td>
                                <td><span class="wptlc-badge wptlc-badge-status"><?php echo esc_html( $task['status'] ?? 'open' ); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p class="wptlc-muted"><?php esc_html_e( 'Select a project above to view its tasks.', 'wp-teamlogger-connector' ); ?></p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>
