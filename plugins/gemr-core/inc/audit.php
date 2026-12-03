<?php
/**
 * Append-only audit log (same table and columns as the old site's, so entries can be compared):
 * sign-ins, role changes, publishing steps, deletions, plugin changes and every look at the
 * complaints desk. There is no screen or API to edit or delete entries.
 *
 * Read it at Tools > Audit log (capability gemr_view_audit: reviewers, approvers, administrators).
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Table name.
 */
function gemr_core_audit_table() {
	global $wpdb;
	return $wpdb->prefix . 'gemr_audit';
}

/**
 * Creates or updates the table.
 */
function gemr_core_audit_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table = gemr_core_audit_table();
	dbDelta(
		"CREATE TABLE {$table} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		created_at DATETIME NOT NULL,
		user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		user_login VARCHAR(60) NOT NULL DEFAULT '',
		action VARCHAR(40) NOT NULL,
		object_type VARCHAR(40) NOT NULL DEFAULT '',
		object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		details LONGTEXT NULL,
		ip_hash CHAR(64) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		KEY object_idx (object_type, object_id),
		KEY action_idx (action, created_at)
		) {$wpdb->get_charset_collate()};"
	);
}

/**
 * Writes one entry. The address is kept only as a keyed hash.
 *
 * @param string       $action  What happened.
 * @param string       $type    Object type.
 * @param int          $id      Object id.
 * @param array        $details Extra details (no personal data).
 * @param WP_User|null $user    Who; the current user by default.
 */
function gemr_core_audit( $action, $type = '', $id = 0, array $details = array(), $user = null ) {
	global $wpdb;
	if ( ! get_option( 'gemr_core_audit_ready' ) ) {
		return; // Table not created yet (first request after an update).
	}
	$user = $user instanceof WP_User ? $user : wp_get_current_user();
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own append-only table.
	$wpdb->insert(
		gemr_core_audit_table(),
		array(
			'created_at'  => current_time( 'mysql', true ),
			'user_id'     => (int) $user->ID,
			'user_login'  => (string) $user->user_login,
			'action'      => substr( (string) $action, 0, 40 ),
			'object_type' => substr( (string) $type, 0, 40 ),
			'object_id'   => (int) $id,
			'details'     => wp_json_encode( $details, JSON_UNESCAPED_UNICODE ),
			'ip_hash'     => '' !== $ip ? hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ) : '',
		),
		array( '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
	);
}

/**
 * Events recorded automatically.
 */
function gemr_core_audit_hooks() {
	add_action(
		'transition_post_status',
		static function ( $new, $old, $post ) {
			if ( $new === $old || 'auto-draft' === $new || 'revision' === $post->post_type || 'gg_complaint' === $post->post_type ) {
				return;
			}
			gemr_core_audit( 'status_change', $post->post_type, $post->ID, array( 'from' => $old, 'to' => $new, 'title' => $post->post_title ) );
		},
		20,
		3
	);
	add_action(
		'before_delete_post',
		static function ( $id, $post ) {
			if ( $post instanceof WP_Post && 'revision' !== $post->post_type ) {
				gemr_core_audit( 'delete', $post->post_type, $id, 'gg_complaint' === $post->post_type ? array() : array( 'title' => $post->post_title ) );
			}
		},
		10,
		2
	);
	add_action(
		'wp_login',
		static function ( $login, $user ) {
			gemr_core_audit( 'login', 'user', $user->ID, array(), $user );
		},
		10,
		2
	);
	add_action(
		'wp_login_failed',
		static function ( $login ) {
			gemr_core_audit( 'login_failed', 'user', 0, array( 'login' => sanitize_user( (string) $login ) ) );
		}
	);
	add_action(
		'set_user_role',
		static function ( $uid, $role, $old ) {
			gemr_core_audit( 'role_change', 'user', $uid, array( 'to' => $role, 'from' => $old ) );
		},
		10,
		3
	);
	add_action(
		'user_register',
		static function ( $uid ) {
			gemr_core_audit( 'user_create', 'user', $uid );
		}
	);
	add_action(
		'delete_user',
		static function ( $uid ) {
			gemr_core_audit( 'user_delete', 'user', $uid );
		}
	);
	add_action(
		'activated_plugin',
		static function ( $plugin ) {
			gemr_core_audit( 'plugin_activate', 'plugin', 0, array( 'plugin' => $plugin ) );
		}
	);
	add_action(
		'deactivated_plugin',
		static function ( $plugin ) {
			gemr_core_audit( 'plugin_deactivate', 'plugin', 0, array( 'plugin' => $plugin ) );
		}
	);
}
gemr_core_audit_hooks();

/**
 * Menu entry.
 */
function gemr_core_audit_menu() {
	add_management_page( __( 'سجل التدقيق', 'gemr-core' ), __( 'سجل التدقيق', 'gemr-core' ), 'gemr_view_audit', 'gemr-audit', 'gemr_core_audit_page' );
}
add_action( 'admin_menu', 'gemr_core_audit_menu' );

/**
 * Read-only list of the last 300 entries, with filters.
 */
function gemr_core_audit_page() {
	global $wpdb;
	if ( ! current_user_can( 'gemr_view_audit' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ), 403 );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
	$action = isset( $_GET['a'] ) ? sanitize_key( wp_unslash( $_GET['a'] ) ) : '';
	$object = isset( $_GET['o'] ) ? absint( $_GET['o'] ) : 0;
	$who    = isset( $_GET['u'] ) ? sanitize_user( wp_unslash( $_GET['u'] ) ) : '';
	// phpcs:enable
	$where = array( '1=1' );
	$args  = array();
	if ( '' !== $action ) {
		$where[] = 'action = %s';
		$args[]  = $action;
	}
	if ( $object ) {
		$where[] = 'object_id = %d';
		$args[]  = $object;
	}
	if ( '' !== $who ) {
		$where[] = 'user_login = %s';
		$args[]  = $who;
	}
	$table = gemr_core_audit_table();
	$sql   = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT 300';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- placeholders only for values; table name is ours.
	$rows = get_option( 'gemr_core_audit_ready' ) ? $wpdb->get_results( $args ? $wpdb->prepare( $sql, $args ) : $sql ) : array();
	echo '<div class="wrap"><h1>' . esc_html__( 'سجل التدقيق', 'gemr-core' ) . '</h1>';
	echo '<p>' . esc_html__( 'آخر 300 حدث. السجل للقراءة فقط، ولا يمكن تعديله أو حذفه من الموقع. الأوقات بتوقيت UTC.', 'gemr-core' ) . '</p>';
	echo '<form method="get"><input type="hidden" name="page" value="gemr-audit">';
	printf( '<label>%s <input name="a" value="%s" dir="ltr"></label> ', esc_html__( 'الإجراء', 'gemr-core' ), esc_attr( $action ) );
	printf( '<label>%s <input name="u" value="%s" dir="ltr"></label> ', esc_html__( 'المستخدم', 'gemr-core' ), esc_attr( $who ) );
	printf( '<label>%s <input name="o" type="number" value="%s"></label> ', esc_html__( 'رقم العنصر', 'gemr-core' ), esc_attr( $object ? (string) $object : '' ) );
	echo '<button class="button">' . esc_html__( 'تصفية', 'gemr-core' ) . '</button></form>';
	echo '<table class="widefat striped" style="margin-top:12px"><thead><tr><th>' . esc_html__( 'الوقت', 'gemr-core' ) . '</th><th>' . esc_html__( 'المستخدم', 'gemr-core' ) . '</th><th>' . esc_html__( 'الإجراء', 'gemr-core' ) . '</th><th>' . esc_html__( 'النوع', 'gemr-core' ) . '</th><th>' . esc_html__( 'العنصر', 'gemr-core' ) . '</th><th>' . esc_html__( 'التفاصيل', 'gemr-core' ) . '</th></tr></thead><tbody>';
	foreach ( (array) $rows as $row ) {
		printf(
			'<tr><td dir="ltr">%s</td><td dir="ltr">%s</td><td dir="ltr">%s</td><td dir="ltr">%s</td><td>%d</td><td><code dir="ltr">%s</code></td></tr>',
			esc_html( $row->created_at ),
			esc_html( $row->user_login ),
			esc_html( $row->action ),
			esc_html( $row->object_type ),
			(int) $row->object_id,
			esc_html( (string) $row->details )
		);
	}
	echo '</tbody></table></div>';
}
