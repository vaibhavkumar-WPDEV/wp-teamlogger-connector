<?php if ( ! defined( 'ABSPATH' ) ) exit;
$api      = new WPTLC_TeamLogger_API();
$projects = $api->get_projects();
$project_list = array();
if ( ! is_wp_error( $projects ) ) {
    $project_list = is_array( $projects ) ? ( $projects['data'] ?? $projects ) : array();
}
?>
<div class="wrap wptlc-wrap">
    <h1 class="wptlc-page-title">📁 <?php esc_html_e( 'Projects', 'wp-teamlogger-connector' ); ?></h1>

    <div class="wptlc-grid">

        <!-- Create Project -->
        <div class="wptlc-card wptlc-card-narrow">
            <h2><?php esc_html_e( '+ Create New Project', 'wp-teamlogger-connector' ); ?></h2>
            <div id="wptlc-create-project-form">
                <div class="wptlc-field">
                    <label><?php esc_html_e( 'Project Name', 'wp-teamlogger-connector' ); ?></label>
                    <input type="text" id="wptlc-project-name" class="regular-text" placeholder="e.g. Website Redesign" />
                </div>
                <div class="wptlc-field">
                    <label><?php esc_html_e( 'Type', 'wp-teamlogger-connector' ); ?></label>
                    <select id="wptlc-project-type">
                        <option value="RESTRICTED">RESTRICTED — assigned employees only</option>
                        <option value="OPEN">OPEN — all employees</option>
                    </select>
                </div>
                <button type="button" id="wptlc-create-project-btn" class="button button-primary">
                    <?php esc_html_e( '+ Create Project', 'wp-teamlogger-connector' ); ?>
                </button>
                <div id="wptlc-create-project-msg" style="margin-top:10px;display:none;"></div>
            </div>
        </div>

        <!-- Projects List -->
        <div class="wptlc-card">
            <div class="wptlc-card-header">
                <h2><?php esc_html_e( 'All Projects', 'wp-teamlogger-connector' ); ?>
                    <span class="wptlc-count"><?php echo esc_html( count( $project_list ) ); ?></span>
                </h2>
                <button type="button" id="wptlc-refresh-projects" class="button button-small">🔄 Refresh</button>
            </div>

            <?php if ( is_wp_error( $projects ) ) : ?>
                <p class="wptlc-error">⚠️ <?php echo esc_html( $projects->get_error_message() ); ?></p>
            <?php elseif ( empty( $project_list ) ) : ?>
                <p class="wptlc-muted"><?php esc_html_e( 'No projects found. Create your first project.', 'wp-teamlogger-connector' ); ?></p>
            <?php else : ?>
                <div id="wptlc-projects-table-wrap">
                    <table class="wptlc-table widefat striped" id="wptlc-projects-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Project Name', 'wp-teamlogger-connector' ); ?></th>
                                <th><?php esc_html_e( 'Type', 'wp-teamlogger-connector' ); ?></th>
                                <th><?php esc_html_e( 'Actions', 'wp-teamlogger-connector' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $project_list as $project ) :
                                $name = esc_attr( $project['project_name'] ?? $project['name'] ?? '' );
                                $type = $project['project_type'] ?? $project['type'] ?? 'RESTRICTED';
                            ?>
                            <tr>
                                <td><strong><?php echo esc_html( $project['project_name'] ?? $project['name'] ?? '—' ); ?></strong></td>
                                <td><span class="wptlc-badge wptlc-badge-<?php echo esc_attr( strtolower( $type ) ); ?>"><?php echo esc_html( $type ); ?></span></td>
                                <td>
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=wptlc-tasks&project=' . urlencode( $name ) ) ); ?>"
                                       class="button button-small">📋 Tasks</a>
                                    <button type="button"
                                        class="button button-small wptlc-view-tasks-btn"
                                        data-project="<?php echo esc_attr( $name ); ?>">
                                        👥 Members
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>
