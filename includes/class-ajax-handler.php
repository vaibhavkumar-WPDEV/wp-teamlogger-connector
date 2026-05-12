<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPTLC_Ajax_Handler {

    public function __construct() {
        $actions = array(
            'wptlc_test_connection',
            'wptlc_get_projects',
            'wptlc_create_project',
            'wptlc_get_tasks',
            'wptlc_create_task',
            'wptlc_get_users',
            'wptlc_add_user_to_project',
            'wptlc_get_timesheet',
            'wptlc_add_manual_entry',
        );

        foreach ( $actions as $action ) {
            add_action( "wp_ajax_{$action}", array( $this, $action ) );
        }
    }

    private function check_permission() {
        check_ajax_referer( 'wptlc_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
        }
    }

    private function api() {
        return new WPTLC_TeamLogger_API();
    }

    public function wptlc_test_connection() {
        $this->check_permission();
        $result = $this->api()->test_connection();
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        wp_send_json_success( array( 'message' => 'Connection successful!' ) );
    }

    public function wptlc_get_projects() {
        $this->check_permission();
        $result = $this->api()->get_projects();
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        wp_send_json_success( array( 'projects' => $result ) );
    }

    public function wptlc_create_project() {
        $this->check_permission();
        $name = sanitize_text_field( $_POST['project_name'] ?? '' );
        $type = sanitize_text_field( $_POST['project_type'] ?? 'RESTRICTED' );

        if ( empty( $name ) ) {
            wp_send_json_error( array( 'message' => 'Project name is required.' ) );
        }

        $result = $this->api()->create_project( $name, $type );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        wp_send_json_success( array( 'message' => "Project \"{$name}\" created successfully.", 'data' => $result ) );
    }

    public function wptlc_get_tasks() {
        $this->check_permission();
        $project = sanitize_text_field( $_POST['project_name'] ?? '' );

        if ( empty( $project ) ) {
            wp_send_json_error( array( 'message' => 'Project name is required.' ) );
        }

        $result = $this->api()->get_tasks( $project );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        wp_send_json_success( array( 'tasks' => $result ) );
    }

    public function wptlc_create_task() {
        $this->check_permission();
        $task    = sanitize_text_field( $_POST['task_name']      ?? '' );
        $project = sanitize_text_field( $_POST['project_name']   ?? '' );
        $email   = sanitize_email(      $_POST['assignee_email'] ?? '' );
        $desc    = sanitize_textarea_field( $_POST['description'] ?? '' );

        if ( empty( $task ) || empty( $project ) ) {
            wp_send_json_error( array( 'message' => 'Task name and project are required.' ) );
        }

        $result = $this->api()->create_task( $task, $project, $email, $desc );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        wp_send_json_success( array( 'message' => "Task \"{$task}\" created successfully.", 'data' => $result ) );
    }

    public function wptlc_get_users() {
        $this->check_permission();
        $result = $this->api()->get_users();
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        wp_send_json_success( array( 'users' => $result ) );
    }

    public function wptlc_add_user_to_project() {
        $this->check_permission();
        $email   = sanitize_email(      $_POST['email']        ?? '' );
        $project = sanitize_text_field( $_POST['project_name'] ?? '' );
        $role    = sanitize_text_field( $_POST['role']         ?? 'MEMBER' );

        if ( empty( $email ) || empty( $project ) ) {
            wp_send_json_error( array( 'message' => 'Email and project are required.' ) );
        }

        $result = $this->api()->add_user_to_project( $email, $project, $role );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        wp_send_json_success( array( 'message' => "{$email} added to \"{$project}\" as {$role}." ) );
    }

    public function wptlc_get_timesheet() {
        $this->check_permission();
        $start = sanitize_text_field( $_POST['start_date'] ?? gmdate( 'Y-m-d' ) );
        $end   = sanitize_text_field( $_POST['end_date']   ?? gmdate( 'Y-m-d' ) );

        $result = $this->api()->get_timesheet( $start, $end );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        wp_send_json_success( array( 'timesheet' => $result ) );
    }

    public function wptlc_add_manual_entry() {
        $this->check_permission();
        $email   = sanitize_email(         $_POST['employee_email']   ?? '' );
        $project = sanitize_text_field(    $_POST['project_name']     ?? '' );
        $task    = sanitize_text_field(    $_POST['task_name']        ?? '' );
        $date    = sanitize_text_field(    $_POST['date']             ?? '' );
        $minutes = absint(                 $_POST['duration_minutes'] ?? 0  );
        $notes   = sanitize_textarea_field( $_POST['notes']           ?? '' );

        if ( empty( $email ) || empty( $project ) || empty( $date ) || $minutes < 1 ) {
            wp_send_json_error( array( 'message' => 'Email, project, date, and duration are required.' ) );
        }

        $result = $this->api()->add_manual_entry( $email, $project, $task, $date, $minutes, $notes );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        wp_send_json_success( array( 'message' => "Time entry added: {$minutes} minutes on \"{$project}\"." ) );
    }
}
