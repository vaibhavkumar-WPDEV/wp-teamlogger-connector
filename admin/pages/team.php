<?php if ( ! defined( 'ABSPATH' ) ) exit;
$api      = new WPTLC_TeamLogger_API();
$users    = $api->get_users();
$user_list = array();
if ( ! is_wp_error( $users ) ) {
    $user_list = is_array( $users ) ? ( $users['data'] ?? $users ) : array();
}

$projects     = $api->get_projects();
$project_list = array();
if ( ! is_wp_error( $projects ) ) {
    $project_list = is_array( $projects ) ? ( $projects['data'] ?? $projects ) : array();
}
?>
<div class="wrap wptlc-wrap">
    <h1 class="wptlc-page-title">👥 <?php esc_html_e( 'Team Members', 'wp-teamlogger-connector' ); ?></h1>

    <div class="wptlc-grid">

        <!-- Assign to Project -->
        <div class="wptlc-card wptlc-card-narrow">
            <h2><?php esc_html_e( 'Assign to Project', 'wp-teamlogger-connector' ); ?></h2>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Employee Email', 'wp-teamlogger-connector' ); ?></label>
                <input type="email" id="wptlc-assign-email" class="regular-text" placeholder="employee@example.com" />
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Project', 'wp-teamlogger-connector' ); ?></label>
                <select id="wptlc-assign-project">
                    <option value=""><?php esc_html_e( '— Select Project —', 'wp-teamlogger-connector' ); ?></option>
                    <?php foreach ( $project_list as $p ) :
                        $pname = $p['project_name'] ?? $p['name'] ?? '';
                    ?>
                        <option value="<?php echo esc_attr( $pname ); ?>"><?php echo esc_html( $pname ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="wptlc-field">
                <label><?php esc_html_e( 'Role', 'wp-teamlogger-connector' ); ?></label>
                <select id="wptlc-assign-role">
                    <option value="MEMBER">MEMBER</option>
                    <option value="MANAGER">MANAGER</option>
                </select>
            </div>
            <button type="button" id="wptlc-assign-btn" class="button button-primary">
                <?php esc_html_e( 'Assign to Project', 'wp-teamlogger-connector' ); ?>
            </button>
            <div id="wptlc-assign-msg" style="margin-top:10px;display:none;"></div>
        </div>

        <!-- Team List -->
        <div class="wptlc-card">
            <div class="wptlc-card-header">
                <h2><?php esc_html_e( 'All Team Members', 'wp-teamlogger-connector' ); ?>
                    <span class="wptlc-count"><?php echo esc_html( count( $user_list ) ); ?></span>
                </h2>
            </div>

            <?php if ( is_wp_error( $users ) ) : ?>
                <p class="wptlc-error">⚠️ <?php echo esc_html( $users->get_error_message() ); ?></p>
            <?php elseif ( empty( $user_list ) ) : ?>
                <p class="wptlc-muted"><?php esc_html_e( 'No team members found.', 'wp-teamlogger-connector' ); ?></p>
            <?php else : ?>
                <table class="wptlc-table widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Name', 'wp-teamlogger-connector' ); ?></th>
                            <th><?php esc_html_e( 'Email', 'wp-teamlogger-connector' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'wp-teamlogger-connector' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $user_list as $user ) : ?>
                        <tr>
                            <td><strong><?php echo esc_html( $user['name'] ?? $user['full_name'] ?? '—' ); ?></strong></td>
                            <td><?php echo esc_html( $user['email'] ?? $user['user_email'] ?? '—' ); ?></td>
                            <td>
                                <span class="wptlc-badge wptlc-badge-<?php echo ( $user['status'] ?? 'active' ) === 'active' ? 'active' : 'inactive'; ?>">
                                    <?php echo esc_html( $user['status'] ?? 'active' ); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</div>
