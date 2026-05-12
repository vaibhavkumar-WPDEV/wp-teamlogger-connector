<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPTLC_TeamLogger_API {

    private $api_key;
    private $company_id;
    private $base_url;

    public function __construct() {
        $settings         = get_option( 'wptlc_settings', array() );
        $this->api_key    = $settings['api_key']    ?? '';
        $this->company_id = $settings['company_id'] ?? '';
        $this->base_url   = rtrim( $settings['base_url'] ?? 'https://api2.teamlogger.com/api', '/' );
    }

    // ── Core request method ───────────────────────────────────────

    private function request( $method, $endpoint, $body = null ) {
        if ( empty( $this->api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'TeamLogger API key is not configured.', 'wp-teamlogger-connector' ) );
        }

        $url = $this->base_url . $endpoint
            . ( strpos( $endpoint, '?' ) !== false ? '&' : '?' )
            . http_build_query( array(
                'api_key'    => $this->api_key,
                'company_id' => $this->company_id,
            ) );

        $args = array(
            'method'  => strtoupper( $method ),
            'headers' => array( 'Content-Type' => 'application/json' ),
            'timeout' => 20,
        );

        if ( $body !== null ) {
            $args['body'] = wp_json_encode( $body );
        }

        $response = wp_remote_request( $url, $args );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code( $response );
        $data   = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $status === 401 || $status === 403 ) {
            return new WP_Error( 'unauthorized', __( 'Invalid API key or company ID.', 'wp-teamlogger-connector' ) );
        }

        if ( $status < 200 || $status >= 300 ) {
            $msg = $data['message'] ?? $data['error'] ?? "HTTP {$status}";
            return new WP_Error( 'api_error', $msg );
        }

        return $data;
    }

    // ── Connection test ───────────────────────────────────────────

    public function test_connection() {
        $result = $this->request( 'GET', '/integration/list_projects' );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        return true;
    }

    // ── Projects ──────────────────────────────────────────────────

    public function get_projects() {
        return $this->request( 'GET', '/integration/list_projects' );
    }

    public function create_project( $name, $type = 'RESTRICTED' ) {
        return $this->request( 'POST', '/integration/create_project', array(
            'project_name' => sanitize_text_field( $name ),
            'project_type' => in_array( $type, array( 'OPEN', 'RESTRICTED' ), true ) ? $type : 'RESTRICTED',
        ) );
    }

    // ── Tasks ─────────────────────────────────────────────────────

    public function get_tasks( $project_name ) {
        return $this->request( 'GET', '/integration/list_tasks?' . http_build_query( array( 'project_name' => $project_name ) ) );
    }

    public function create_task( $task_name, $project_name, $assignee_email = '', $description = '' ) {
        return $this->request( 'POST', '/integration/create_task', array(
            'task_name'      => sanitize_text_field( $task_name ),
            'project_name'   => sanitize_text_field( $project_name ),
            'assignee_email' => sanitize_email( $assignee_email ),
            'description'    => sanitize_textarea_field( $description ),
        ) );
    }

    // ── Users ─────────────────────────────────────────────────────

    public function get_users() {
        return $this->request( 'GET', '/integration/list_users' );
    }

    public function add_user_to_project( $email, $project_name, $role = 'MEMBER' ) {
        return $this->request( 'POST', '/integration/add_user_to_project', array(
            'assignee_email' => sanitize_email( $email ),
            'project_name'   => sanitize_text_field( $project_name ),
            'role'           => in_array( $role, array( 'MANAGER', 'MEMBER' ), true ) ? $role : 'MEMBER',
        ) );
    }

    // ── Time reports ──────────────────────────────────────────────

    public function get_timesheet( $start_date, $end_date ) {
        return $this->request( 'GET', '/timesheet_data?' . http_build_query( array(
            'start_date' => sanitize_text_field( $start_date ),
            'end_date'   => sanitize_text_field( $end_date ),
        ) ) );
    }

    public function add_manual_entry( $employee_email, $project_name, $task_name, $date, $duration_minutes, $notes = '' ) {
        return $this->request( 'POST', '/integration/add_manual_entry', array(
            'employee_email'   => sanitize_email( $employee_email ),
            'project_name'     => sanitize_text_field( $project_name ),
            'task_name'        => sanitize_text_field( $task_name ),
            'date'             => sanitize_text_field( $date ),
            'duration_minutes' => absint( $duration_minutes ),
            'notes'            => sanitize_textarea_field( $notes ),
        ) );
    }
}
