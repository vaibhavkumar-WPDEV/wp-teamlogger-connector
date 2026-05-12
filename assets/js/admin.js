jQuery( document ).ready( function ( $ ) {

    // ── Helpers ───────────────────────────────────────────────────

    function ajaxAction( action, data, onSuccess, $msgEl ) {
        var payload = $.extend( { action: action, nonce: wptlc.nonce }, data );

        if ( $msgEl ) {
            $msgEl.hide().text( '' );
        }

        $.ajax( {
            url:    wptlc.ajax_url,
            method: 'POST',
            data:   payload,
            success: function ( r ) {
                if ( r.success ) {
                    if ( $msgEl ) showMsg( $msgEl, r.data.message || wptlc.i18n.success, 'success' );
                    if ( typeof onSuccess === 'function' ) onSuccess( r.data );
                } else {
                    if ( $msgEl ) showMsg( $msgEl, r.data.message || wptlc.i18n.error, 'error' );
                }
            },
            error: function () {
                if ( $msgEl ) showMsg( $msgEl, wptlc.i18n.error, 'error' );
            }
        } );
    }

    function showMsg( $el, message, type ) {
        var cls = type === 'success' ? 'wptlc-msg-success' : 'wptlc-msg-error';
        $el.removeClass( 'wptlc-msg-success wptlc-msg-error' )
           .addClass( cls )
           .text( message )
           .show();
    }

    // ── Test Connection ───────────────────────────────────────────

    $( '#wptlc-test-btn' ).on( 'click', function () {
        var $btn    = $( this );
        var $result = $( '#wptlc-test-result' );

        $btn.prop( 'disabled', true ).text( 'Testing...' );
        $result.hide();

        $.ajax( {
            url:    wptlc.ajax_url,
            method: 'POST',
            data:   { action: 'wptlc_test_connection', nonce: wptlc.nonce },
            success: function ( r ) {
                var html = r.success
                    ? '<div class="wptlc-msg-success">✅ ' + ( r.data.message || 'Connection successful!' ) + '</div>'
                    : '<div class="wptlc-msg-error">❌ ' + ( r.data.message || 'Connection failed.' ) + '</div>';
                $result.html( html ).show();
            },
            error: function () {
                $result.html( '<div class="wptlc-msg-error">❌ Connection failed.</div>' ).show();
            },
            complete: function () {
                $btn.prop( 'disabled', false ).text( 'Test Connection' );
            }
        } );
    } );

    // ── Create Project ────────────────────────────────────────────

    $( '#wptlc-create-project-btn' ).on( 'click', function () {
        var name = $( '#wptlc-project-name' ).val().trim();
        var type = $( '#wptlc-project-type' ).val();
        var $msg = $( '#wptlc-create-project-msg' );

        if ( ! name ) {
            showMsg( $msg, 'Project name is required.', 'error' );
            return;
        }

        $( this ).prop( 'disabled', true );

        ajaxAction( 'wptlc_create_project', { project_name: name, project_type: type }, function () {
            $( '#wptlc-project-name' ).val( '' );
            setTimeout( function () { location.reload(); }, 1500 );
        }, $msg );

        $( this ).prop( 'disabled', false );
    } );

    // ── Refresh Projects ──────────────────────────────────────────

    $( '#wptlc-refresh-projects' ).on( 'click', function () {
        location.reload();
    } );

    // ── Create Task ───────────────────────────────────────────────

    $( '#wptlc-create-task-btn' ).on( 'click', function () {
        var task    = $( '#wptlc-task-name' ).val().trim();
        var project = $( '#wptlc-task-project' ).val();
        var email   = $( '#wptlc-task-email' ).val().trim();
        var desc    = $( '#wptlc-task-desc' ).val().trim();
        var $msg    = $( '#wptlc-create-task-msg' );

        if ( ! task || ! project ) {
            showMsg( $msg, 'Task name and project are required.', 'error' );
            return;
        }

        $( this ).prop( 'disabled', true );

        ajaxAction( 'wptlc_create_task', {
            task_name:      task,
            project_name:   project,
            assignee_email: email,
            description:    desc,
        }, function () {
            $( '#wptlc-task-name' ).val( '' );
            $( '#wptlc-task-email' ).val( '' );
            $( '#wptlc-task-desc' ).val( '' );
        }, $msg );

        $( this ).prop( 'disabled', false );
    } );

    // ── Load Tasks ────────────────────────────────────────────────

    $( '#wptlc-load-tasks-btn' ).on( 'click', function () {
        var project   = $( '#wptlc-filter-project' ).val();
        var $container = $( '#wptlc-tasks-container' );

        if ( ! project ) {
            $container.html( '<p class="wptlc-muted">Please select a project.</p>' );
            return;
        }

        $container.html( '<p class="wptlc-muted">Loading...</p>' );

        ajaxAction( 'wptlc_get_tasks', { project_name: project }, function ( data ) {
            var tasks = data.tasks;
            var rows  = Array.isArray( tasks ) ? ( tasks.data || tasks ) : [];

            if ( ! rows.length ) {
                $container.html( '<p class="wptlc-muted">No tasks found in this project.</p>' );
                return;
            }

            var html = '<table class="wptlc-table widefat striped">'
                + '<thead><tr><th>Task</th><th>Assignee</th><th>Status</th></tr></thead><tbody>';

            rows.forEach( function ( t ) {
                html += '<tr>'
                    + '<td><strong>' + ( t.task_name || t.name || '—' ) + '</strong></td>'
                    + '<td>' + ( t.assignee_email || t.assignee || '—' ) + '</td>'
                    + '<td><span class="wptlc-badge wptlc-badge-status">' + ( t.status || 'open' ) + '</span></td>'
                    + '</tr>';
            } );

            html += '</tbody></table>';
            $container.html( html );
        }, null );
    } );

    // ── Assign User to Project ────────────────────────────────────

    $( '#wptlc-assign-btn' ).on( 'click', function () {
        var email   = $( '#wptlc-assign-email' ).val().trim();
        var project = $( '#wptlc-assign-project' ).val();
        var role    = $( '#wptlc-assign-role' ).val();
        var $msg    = $( '#wptlc-assign-msg' );

        if ( ! email || ! project ) {
            showMsg( $msg, 'Email and project are required.', 'error' );
            return;
        }

        $( this ).prop( 'disabled', true );

        ajaxAction( 'wptlc_add_user_to_project', {
            email:        email,
            project_name: project,
            role:         role,
        }, function () {
            $( '#wptlc-assign-email' ).val( '' );
        }, $msg );

        $( this ).prop( 'disabled', false );
    } );

    // ── Add Manual Entry ──────────────────────────────────────────

    $( '#wptlc-add-entry-btn' ).on( 'click', function () {
        var email   = $( '#wptlc-me-email' ).val().trim();
        var project = $( '#wptlc-me-project' ).val();
        var task    = $( '#wptlc-me-task' ).val().trim();
        var date    = $( '#wptlc-me-date' ).val();
        var minutes = parseInt( $( '#wptlc-me-minutes' ).val() );
        var notes   = $( '#wptlc-me-notes' ).val().trim();
        var $msg    = $( '#wptlc-add-entry-msg' );

        if ( ! email || ! project || ! date || ! minutes ) {
            showMsg( $msg, 'Email, project, date, and duration are required.', 'error' );
            return;
        }

        $( this ).prop( 'disabled', true );

        ajaxAction( 'wptlc_add_manual_entry', {
            employee_email:   email,
            project_name:     project,
            task_name:        task,
            date:             date,
            duration_minutes: minutes,
            notes:            notes,
        }, function () {
            $( '#wptlc-me-minutes' ).val( '' );
            $( '#wptlc-me-notes' ).val( '' );
            setTimeout( function () { location.reload(); }, 1500 );
        }, $msg );

        $( this ).prop( 'disabled', false );
    } );

} );
