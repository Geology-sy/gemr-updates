<?php
/**
 * Who may read complaints.
 *
 * The role «مسؤول الشكاوى» cannot be given or taken from the dashboard's user screens by anyone, the
 * administrators included, so nobody can make themselves or a friend a reader of the complaints:
 *
 *  - Complaints officers add or remove colleagues from the complaints desk (an existing account with
 *    no other role). Every officer and the complaints address are e-mailed.
 *  - One emergency account (the site's main administrator, chosen once) can do the same from
 *    Site settings > Complaints, for when no officer is left. An addition made there takes effect only
 *    after 24 hours; meanwhile every officer and the complaints address are e-mailed and any officer can
 *    cancel it from the desk. Handing the emergency role to another administrator works the same way.
 *  - Officers' accounts and the emergency account can be edited, demoted or deleted only by their owners.
 *  - Any other way the role is given (another plugin, the API, a bulk role change) is undone, logged and
 *    reported to the officers.
 *
 * Every step goes to the audit log. Limit: whoever can change the site's code can still change this.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

define( 'GEMR_CORE_OFFICER_ROLE', 'gemr_complaints_officer' );
define( 'GEMR_CORE_OFFICER_DELAY', DAY_IN_SECONDS );

/* -------------------------------------------------------------------------- */
/* Who is who                                                                  */
/* -------------------------------------------------------------------------- */

/**
 * Accounts holding the officer role.
 *
 * @return WP_User[]
 */
function gemr_core_officers() {
	return get_users( array( 'role' => GEMR_CORE_OFFICER_ROLE ) );
}

/**
 * Whether an account holds the officer role.
 *
 * @param int $user_id Account.
 */
function gemr_core_is_officer( $user_id ) {
	$user = get_userdata( (int) $user_id );
	return $user && in_array( GEMR_CORE_OFFICER_ROLE, (array) $user->roles, true );
}

/**
 * The emergency account, or 0 when none is set (or it no longer is an administrator).
 */
function gemr_core_complaints_guardian() {
	$id   = (int) get_option( 'gemr_complaints_guardian' );
	$user = $id ? get_userdata( $id ) : false;
	return $user && in_array( 'administrator', (array) $user->roles, true ) ? $id : 0;
}

/**
 * Runs a sanctioned change of roles (the guards below let it through).
 *
 * @param callable $change The change.
 */
function gemr_core_officer_change( callable $change ) {
	$GLOBALS['gemr_core_officer_change'] = true;
	try {
		$change();
	} finally {
		unset( $GLOBALS['gemr_core_officer_change'] );
	}
}

/**
 * Whether an account can become an officer: it exists, has no role but «subscriber» (officers do nothing
 * else on the site) and is not the emergency account.
 *
 * @param WP_User|false $user Account.
 * @return true|string True, or why not.
 */
function gemr_core_officer_eligible( $user ) {
	if ( ! $user instanceof WP_User || ! $user->exists() ) {
		return __( 'لا يوجد حساب بهذا الاسم أو البريد.', 'gemr-core' );
	}
	if ( in_array( GEMR_CORE_OFFICER_ROLE, (array) $user->roles, true ) ) {
		return __( 'هذا الحساب مسؤول شكاوى أصلاً.', 'gemr-core' );
	}
	if ( array_diff( (array) $user->roles, array( 'subscriber' ) ) || (int) $user->ID === gemr_core_complaints_guardian() ) {
		return __( 'مسؤول الشكاوى لا يحمل أي دور آخر. أنشئ له حساباً مستقلاً بدور «مشترك» ثم أضفه.', 'gemr-core' );
	}
	return true;
}

/* -------------------------------------------------------------------------- */
/* Changes                                                                     */
/* -------------------------------------------------------------------------- */

/**
 * E-mails every officer, the complaints address and the emergency account about a change of readers.
 *
 * @param string $text  What happened.
 * @param int[]  $extra More accounts to tell (for example one just removed).
 */
function gemr_core_officer_notify( $text, array $extra = array() ) {
	$to = array();
	foreach ( array_merge( wp_list_pluck( gemr_core_officers(), 'ID' ), $extra, array( gemr_core_complaints_guardian() ) ) as $id ) {
		$user = $id ? get_userdata( (int) $id ) : false;
		if ( $user && is_email( $user->user_email ) ) {
			$to[] = $user->user_email;
		}
	}
	$box = function_exists( 'gemr_core_complaints_opt' ) ? (string) gemr_core_complaints_opt( 'email' ) : '';
	if ( is_email( $box ) ) {
		$to[] = $box;
	}
	$subject = __( 'تنبيه أمني: تغيير في حسابات مسؤولي الشكاوى', 'gemr-core' );
	$body    = $text . "\n\n" . sprintf(
		/* translators: 1: date and time, 2: desk address. */
		__( "الوقت: %1\$s\nإن لم يكن هذا معروفاً لكم فافتحوا مكتب الشكاوى فوراً: %2\$s", 'gemr-core' ),
		wp_date( 'Y-m-d H:i' ),
		function_exists( 'gemr_core_complaints_desk_url' ) ? gemr_core_complaints_desk_url() : home_url( '/' )
	);
	foreach ( array_unique( $to ) as $address ) {
		wp_mail( $address, $subject, $body );
	}
}

/**
 * Name of an account for messages.
 *
 * @param int $user_id Account.
 */
function gemr_core_officer_name( $user_id ) {
	$user = get_userdata( (int) $user_id );
	return $user ? $user->display_name . ' (' . $user->user_login . ')' : '#' . (int) $user_id;
}

/**
 * Makes an account an officer.
 *
 * @param int    $user_id Account.
 * @param int    $by      Who decided.
 * @param string $source  desk|emergency.
 * @return true|string
 */
function gemr_core_officer_grant( $user_id, $by, $source ) {
	$user = get_userdata( (int) $user_id );
	$ok   = gemr_core_officer_eligible( $user );
	if ( true !== $ok ) {
		return $ok;
	}
	gemr_core_officer_change( static fn() => $user->set_role( GEMR_CORE_OFFICER_ROLE ) );
	gemr_core_audit( 'officer_added', 'user', $user->ID, array( 'by' => (int) $by, 'via' => $source ) );
	/* translators: 1: account, 2: who. */
	gemr_core_officer_notify( sprintf( __( 'أصبح الحساب %1$s مسؤول شكاوى، بقرار %2$s. ليقرأ الشكاوى السابقة يجب أن يشاركها معه أحد المسؤولين من المكتب («مشاركة مع زملاء جدد»).', 'gemr-core' ), gemr_core_officer_name( $user->ID ), gemr_core_officer_name( $by ) ) );
	return true;
}

/**
 * Takes the officer role from an account (it becomes a plain subscriber).
 *
 * @param int    $user_id Account.
 * @param int    $by      Who decided.
 * @param string $source  desk|emergency.
 * @return true|string
 */
function gemr_core_officer_revoke( $user_id, $by, $source ) {
	$user = get_userdata( (int) $user_id );
	if ( ! $user || ! in_array( GEMR_CORE_OFFICER_ROLE, (array) $user->roles, true ) ) {
		return __( 'هذا الحساب ليس مسؤول شكاوى.', 'gemr-core' );
	}
	gemr_core_officer_change( static fn() => $user->set_role( 'subscriber' ) );
	gemr_core_audit( 'officer_removed', 'user', $user->ID, array( 'by' => (int) $by, 'via' => $source ) );
	/* translators: 1: account, 2: who. */
	gemr_core_officer_notify( sprintf( __( 'لم يعد الحساب %1$s مسؤول شكاوى، بقرار %2$s.', 'gemr-core' ), gemr_core_officer_name( $user->ID ), gemr_core_officer_name( $by ) ), array( $user->ID ) );
	return true;
}

/**
 * Changes waiting for their 24 hours: key "officer:ID" or "guardian:ID" => [ kind, user, by, due ].
 *
 * @return array<string,array{kind:string,user:int,by:int,due:int}>
 */
function gemr_core_officer_pending() {
	$all = get_option( 'gemr_complaints_pending', array() );
	return is_array( $all ) ? $all : array();
}

/**
 * Asks for a change that waits 24 hours (made with the emergency account).
 *
 * @param string $kind    officer (add an officer) | guardian (hand over the emergency account).
 * @param int    $user_id Account.
 * @param int    $by      Who asked.
 * @return true|string
 */
function gemr_core_officer_request( $kind, $user_id, $by ) {
	$user = get_userdata( (int) $user_id );
	if ( 'guardian' === $kind ) {
		if ( ! $user || ! in_array( 'administrator', (array) $user->roles, true ) || in_array( GEMR_CORE_OFFICER_ROLE, (array) $user->roles, true ) ) {
			return __( 'الحساب الأساسي للطوارئ يجب أن يكون مديراً للموقع.', 'gemr-core' );
		}
		if ( ! gemr_core_has_two_factor( $user->ID ) ) {
			return __( 'فعّل التحقق بخطوتين لذلك الحساب أولاً.', 'gemr-core' );
		}
	} else {
		$ok = gemr_core_officer_eligible( $user );
		if ( true !== $ok ) {
			return $ok;
		}
	}
	$all = gemr_core_officer_pending();
	$key = $kind . ':' . $user->ID;
	if ( isset( $all[ $key ] ) ) {
		return __( 'هذا الطلب قائم وينتظر مدته.', 'gemr-core' );
	}
	$all[ $key ] = array(
		'kind' => $kind,
		'user' => (int) $user->ID,
		'by'   => (int) $by,
		'due'  => time() + GEMR_CORE_OFFICER_DELAY,
	);
	update_option( 'gemr_complaints_pending', $all, true );
	gemr_core_audit( 'guardian' === $kind ? 'guardian_requested' : 'officer_requested', 'user', $user->ID, array( 'by' => (int) $by ) );
	$when = wp_date( 'Y-m-d H:i', $all[ $key ]['due'] );
	gemr_core_officer_notify(
		'guardian' === $kind
			/* translators: 1: account, 2: who, 3: date. */
			? sprintf( __( 'طلب %2$s جعل الحساب %1$s الحساب الأساسي للطوارئ في الشكاوى. يصبح نافذاً في %3$s ما لم يُلغِه أحد مسؤولي الشكاوى من المكتب («فريق الشكاوى»).', 'gemr-core' ), gemr_core_officer_name( $user->ID ), gemr_core_officer_name( $by ), $when )
			/* translators: 1: account, 2: who, 3: date. */
			: sprintf( __( 'طلب %2$s من الحساب الأساسي للطوارئ إضافة الحساب %1$s مسؤولَ شكاوى. يصبح نافذاً في %3$s ما لم يُلغِه أحد مسؤولي الشكاوى من المكتب («فريق الشكاوى»).', 'gemr-core' ), gemr_core_officer_name( $user->ID ), gemr_core_officer_name( $by ), $when )
	);
	return true;
}

/**
 * Cancels a waiting change.
 *
 * @param string $key "officer:ID" or "guardian:ID".
 * @param int    $by  Who cancelled.
 * @return true|string
 */
function gemr_core_officer_cancel( $key, $by ) {
	$all = gemr_core_officer_pending();
	if ( ! isset( $all[ $key ] ) ) {
		return __( 'لا يوجد طلب كهذا.', 'gemr-core' );
	}
	$row = $all[ $key ];
	unset( $all[ $key ] );
	update_option( 'gemr_complaints_pending', $all, true );
	gemr_core_audit( 'officer_request_cancelled', 'user', $row['user'], array( 'by' => (int) $by, 'kind' => $row['kind'] ) );
	/* translators: 1: who, 2: account. */
	gemr_core_officer_notify( sprintf( __( 'ألغى %1$s طلب الحساب الأساسي للطوارئ بشأن الحساب %2$s.', 'gemr-core' ), gemr_core_officer_name( $by ), gemr_core_officer_name( $row['user'] ) ) );
	return true;
}

/**
 * Carries out the waiting changes whose 24 hours have passed.
 */
function gemr_core_officer_due() {
	$all = gemr_core_officer_pending();
	if ( ! $all ) {
		return;
	}
	$left = $all;
	foreach ( $all as $key => $row ) {
		if ( (int) $row['due'] > time() ) {
			continue;
		}
		unset( $left[ $key ] );
		update_option( 'gemr_complaints_pending', $left, true ); // Before acting, so a failure is not retried forever.
		if ( 'guardian' === $row['kind'] ) {
			$user = get_userdata( (int) $row['user'] );
			if ( $user && in_array( 'administrator', (array) $user->roles, true ) ) {
				update_option( 'gemr_complaints_guardian', (int) $row['user'], false );
				gemr_core_audit( 'guardian_changed', 'user', (int) $row['user'], array( 'by' => (int) $row['by'] ) );
				/* translators: %s: account. */
				gemr_core_officer_notify( sprintf( __( 'أصبح الحساب %s الحساب الأساسي للطوارئ في الشكاوى.', 'gemr-core' ), gemr_core_officer_name( $row['user'] ) ) );
			}
		} else {
			gemr_core_officer_grant( (int) $row['user'], (int) $row['by'], 'emergency' );
		}
	}
}
add_action( 'init', 'gemr_core_officer_due', 30 );

/* -------------------------------------------------------------------------- */
/* Guards                                                                      */
/* -------------------------------------------------------------------------- */

/**
 * The officer role is never offered in the user screens (new account, edit, bulk change).
 *
 * @param array $roles Roles the current user may give.
 */
function gemr_core_officer_not_editable( $roles ) {
	unset( $roles[ GEMR_CORE_OFFICER_ROLE ] );
	return $roles;
}
add_filter( 'editable_roles', 'gemr_core_officer_not_editable' );

/**
 * Officers' accounts and the emergency account are changed only by their owners.
 *
 * @param string[] $caps    Primitive capabilities.
 * @param string   $cap     Meta capability.
 * @param int      $user_id Acting account.
 * @param array    $args    Target account first.
 */
function gemr_core_officer_protect( $caps, $cap, $user_id, $args ) {
	if ( ! in_array( $cap, array( 'edit_user', 'delete_user', 'promote_user', 'remove_user' ), true ) || empty( $args[0] ) ) {
		return $caps;
	}
	$target = (int) $args[0];
	if ( $target !== (int) $user_id && ( gemr_core_is_officer( $target ) || $target === gemr_core_complaints_guardian() ) ) {
		return array( 'do_not_allow' );
	}
	return $caps;
}
add_filter( 'map_meta_cap', 'gemr_core_officer_protect', 10, 4 );

/**
 * Undoes any other way of giving or taking the role, and reports it.
 *
 * @param int      $user_id   Account.
 * @param string   $role      New role.
 * @param string[] $old_roles Previous roles.
 */
function gemr_core_officer_guard_set( $user_id, $role, $old_roles ) {
	if ( ! empty( $GLOBALS['gemr_core_officer_change'] ) ) {
		return;
	}
	$user = get_userdata( (int) $user_id );
	if ( ! $user ) {
		return;
	}
	if ( GEMR_CORE_OFFICER_ROLE === $role && ! in_array( GEMR_CORE_OFFICER_ROLE, (array) $old_roles, true ) ) {
		gemr_core_officer_change( static fn() => $user->set_role( $old_roles ? (string) reset( $old_roles ) : 'subscriber' ) );
		gemr_core_officer_blocked( $user->ID, 'grant' );
	} elseif ( GEMR_CORE_OFFICER_ROLE !== $role && in_array( GEMR_CORE_OFFICER_ROLE, (array) $old_roles, true ) ) {
		gemr_core_officer_change( static fn() => $user->set_role( GEMR_CORE_OFFICER_ROLE ) );
		gemr_core_officer_blocked( $user->ID, 'change' );
	}
}
add_action( 'set_user_role', 'gemr_core_officer_guard_set', 1, 3 );

/**
 * Same, for roles added on top of others.
 *
 * @param int    $user_id Account.
 * @param string $role    Role added.
 */
function gemr_core_officer_guard_add( $user_id, $role ) {
	if ( empty( $GLOBALS['gemr_core_officer_change'] ) && GEMR_CORE_OFFICER_ROLE === $role ) {
		$user = get_userdata( (int) $user_id );
		gemr_core_officer_change( static fn() => $user->remove_role( GEMR_CORE_OFFICER_ROLE ) );
		gemr_core_officer_blocked( (int) $user_id, 'grant' );
	}
}
add_action( 'add_user_role', 'gemr_core_officer_guard_add', 1, 2 );

/**
 * Same, for the role removed directly.
 *
 * @param int    $user_id Account.
 * @param string $role    Role removed.
 */
function gemr_core_officer_guard_remove( $user_id, $role ) {
	if ( empty( $GLOBALS['gemr_core_officer_change'] ) && GEMR_CORE_OFFICER_ROLE === $role ) {
		$user = get_userdata( (int) $user_id );
		gemr_core_officer_change( static fn() => $user->set_role( GEMR_CORE_OFFICER_ROLE ) );
		gemr_core_officer_blocked( (int) $user_id, 'change' );
	}
}
add_action( 'remove_user_role', 'gemr_core_officer_guard_remove', 1, 2 );

/**
 * Logs and reports a blocked attempt.
 *
 * @param int    $user_id Account.
 * @param string $what    grant|change.
 */
function gemr_core_officer_blocked( $user_id, $what ) {
	$by = get_current_user_id();
	gemr_core_audit( 'grant' === $what ? 'officer_grant_blocked' : 'officer_change_blocked', 'user', $user_id, array( 'by' => $by ) );
	gemr_core_officer_notify(
		'grant' === $what
			/* translators: 1: account, 2: who. */
			? sprintf( __( 'مُنعت محاولة لجعل الحساب %1$s مسؤول شكاوى من خارج مكتب الشكاوى (الفاعل: %2$s). لم يتغيّر شيء.', 'gemr-core' ), gemr_core_officer_name( $user_id ), $by ? gemr_core_officer_name( $by ) : __( 'غير معروف', 'gemr-core' ) )
			/* translators: 1: account, 2: who. */
			: sprintf( __( 'مُنعت محاولة لتغيير دور مسؤول الشكاوى %1$s من خارج مكتب الشكاوى (الفاعل: %2$s). لم يتغيّر شيء.', 'gemr-core' ), gemr_core_officer_name( $user_id ), $by ? gemr_core_officer_name( $by ) : __( 'غير معروف', 'gemr-core' ) )
	);
}

/**
 * An officer's account removed by code (not possible from the screens): at least it is logged and reported.
 *
 * @param int $user_id Account.
 */
function gemr_core_officer_deleted( $user_id ) {
	if ( gemr_core_is_officer( $user_id ) ) {
		gemr_core_audit( 'officer_deleted', 'user', (int) $user_id, array( 'by' => get_current_user_id() ) );
		/* translators: %s: account. */
		gemr_core_officer_notify( sprintf( __( 'حُذف حساب مسؤول الشكاوى %s.', 'gemr-core' ), gemr_core_officer_name( $user_id ) ) );
	}
}
add_action( 'delete_user', 'gemr_core_officer_deleted' );

/* -------------------------------------------------------------------------- */
/* Desk: the team                                                              */
/* -------------------------------------------------------------------------- */

/**
 * Routes of the team panel at the desk (officers only).
 */
function gemr_core_officer_routes() {
	$can = static fn() => current_user_can( 'gemr_complaints' ) && gemr_core_has_two_factor( get_current_user_id() );
	register_rest_route(
		'gemr/v1',
		'/desk/team',
		array(
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => 'gemr_core_officer_team',
			),
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => 'gemr_core_officer_team_add',
			),
		)
	);
	register_rest_route(
		'gemr/v1',
		'/desk/team/(?P<id>\d+)/remove',
		array(
			'methods'             => 'POST',
			'permission_callback' => $can,
			'callback'            => 'gemr_core_officer_team_remove',
		)
	);
	register_rest_route(
		'gemr/v1',
		'/desk/team/cancel',
		array(
			'methods'             => 'POST',
			'permission_callback' => $can,
			'callback'            => 'gemr_core_officer_team_cancel',
		)
	);
}
add_action( 'rest_api_init', 'gemr_core_officer_routes' );

/**
 * Officers, waiting changes and the emergency account.
 */
function gemr_core_officer_team() {
	$officers = array();
	foreach ( gemr_core_officers() as $user ) {
		$officers[] = array(
			'id'   => (int) $user->ID,
			'name' => $user->display_name,
			'keys' => (bool) get_user_meta( $user->ID, 'gemr_desk_pk', true ),
			'two'  => gemr_core_has_two_factor( $user->ID ),
			'me'   => (int) $user->ID === get_current_user_id(),
		);
	}
	$pending = array();
	foreach ( gemr_core_officer_pending() as $key => $row ) {
		$pending[] = array(
			'key'  => $key,
			'kind' => $row['kind'],
			'name' => gemr_core_officer_name( $row['user'] ),
			'by'   => gemr_core_officer_name( $row['by'] ),
			'due'  => wp_date( 'Y-m-d H:i', (int) $row['due'] ),
		);
	}
	$guardian = gemr_core_complaints_guardian();
	return new WP_REST_Response(
		array(
			'officers' => $officers,
			'pending'  => $pending,
			'guardian' => $guardian ? gemr_core_officer_name( $guardian ) : '',
		)
	);
}

/**
 * Adds a colleague (by user name or e-mail).
 *
 * @param WP_REST_Request $request Request.
 */
function gemr_core_officer_team_add( WP_REST_Request $request ) {
	$who  = trim( sanitize_text_field( (string) $request->get_param( 'user' ) ) );
	$user = is_email( $who ) ? get_user_by( 'email', $who ) : get_user_by( 'login', $who );
	$ok   = gemr_core_officer_grant( $user ? $user->ID : 0, get_current_user_id(), 'desk' );
	return true === $ok ? gemr_core_officer_team() : new WP_Error( 'gemr_team', $ok, array( 'status' => 400 ) );
}

/**
 * Removes a colleague (not oneself).
 *
 * @param WP_REST_Request $request Request.
 */
function gemr_core_officer_team_remove( WP_REST_Request $request ) {
	$id = (int) $request['id'];
	if ( get_current_user_id() === $id ) {
		return new WP_Error( 'gemr_team', __( 'لا يمكنك إزالة نفسك. يزيلك زميل أو الحساب الأساسي للطوارئ.', 'gemr-core' ), array( 'status' => 400 ) );
	}
	$ok = gemr_core_officer_revoke( $id, get_current_user_id(), 'desk' );
	return true === $ok ? gemr_core_officer_team() : new WP_Error( 'gemr_team', $ok, array( 'status' => 400 ) );
}

/**
 * Cancels a change waiting for its 24 hours.
 *
 * @param WP_REST_Request $request Request.
 */
function gemr_core_officer_team_cancel( WP_REST_Request $request ) {
	$ok = gemr_core_officer_cancel( sanitize_text_field( (string) $request->get_param( 'key' ) ), get_current_user_id() );
	return true === $ok ? gemr_core_officer_team() : new WP_Error( 'gemr_team', $ok, array( 'status' => 400 ) );
}

/* -------------------------------------------------------------------------- */
/* Site settings > Complaints: the emergency account                           */
/* -------------------------------------------------------------------------- */

/**
 * The officers section of the complaints settings screen.
 */
function gemr_core_officer_admin_section() {
	$guardian = gemr_core_complaints_guardian();
	$me       = get_current_user_id();
	echo '<h2>' . esc_html__( 'حسابات مسؤولي الشكاوى', 'gemr-core' ) . '</h2>';
	echo '<p>' . esc_html__( 'دور «مسؤول الشكاوى» لا يُعطى ولا يُسحب من صفحة المستخدمين، ولا يستطيع أي مدير تعديل حسابات المسؤولين. يضيف المسؤولون زملاءهم ويزيلونهم من مكتب الشكاوى («فريق الشكاوى»)، ويستطيع الحساب الأساسي للطوارئ ذلك من هنا: الإضافة تنفذ بعد 24 ساعة، ويُبلَّغ كل المسؤولين بالبريد ويستطيع أيٌّ منهم إلغاءها.', 'gemr-core' ) . '</p>';
	/* translators: %s: account. */
	echo '<p><strong>' . esc_html__( 'الحساب الأساسي للطوارئ:', 'gemr-core' ) . '</strong> ' . esc_html( $guardian ? gemr_core_officer_name( $guardian ) : __( 'غير محدّد', 'gemr-core' ) ) . '</p>';
	$pending = gemr_core_officer_pending();
	if ( $pending ) {
		echo '<ul style="list-style:disc;padding-inline-start:20px">';
		foreach ( $pending as $row ) {
			printf(
				'<li>%s</li>',
				esc_html(
					sprintf(
						/* translators: 1: change, 2: account, 3: date. */
						__( 'بانتظار مدته: %1$s %2$s، ينفذ في %3$s.', 'gemr-core' ),
						'guardian' === $row['kind'] ? __( 'جعل الحساب الأساسي للطوارئ', 'gemr-core' ) : __( 'إضافة مسؤول شكاوى', 'gemr-core' ),
						gemr_core_officer_name( $row['user'] ),
						wp_date( 'Y-m-d H:i', (int) $row['due'] )
					)
				)
			);
		}
		echo '</ul>';
	}
	$can_claim = ! $guardian && current_user_can( 'manage_options' );
	if ( $me !== $guardian && ! $can_claim ) {
		return;
	}
	if ( ! gemr_core_has_two_factor( $me ) ) {
		echo '<p><strong>' . esc_html__( 'فعّل التحقق بخطوتين لحسابك لتظهر أدوات الطوارئ.', 'gemr-core' ) . '</strong></p>';
		return;
	}
	echo '<form method="post" class="gemr-officer-admin">';
	wp_nonce_field( 'gemr_core_officers', 'gemr_core_officers_nonce' );
	if ( $can_claim ) {
		echo '<p>' . esc_html__( 'لا يوجد حساب أساسي للطوارئ. يمكنك أن تطلب أن يكون حسابك هو، وينفذ الطلب بعد 24 ساعة ما لم يلغه أحد المسؤولين.', 'gemr-core' ) . '</p>';
		echo '<p><button class="button button-primary" name="gemr_officer_do" value="claim">' . esc_html__( 'اطلب أن يكون حسابي الحساب الأساسي للطوارئ', 'gemr-core' ) . '</button></p></form>';
		return;
	}
	$candidates = get_users(
		array(
			'role__in' => array( 'subscriber' ),
			'fields'   => array( 'ID', 'display_name', 'user_login' ),
		)
	);
	$officers   = gemr_core_officers();
	$admins     = get_users(
		array(
			'role'    => 'administrator',
			'exclude' => array( $me ),
			'fields'  => array( 'ID', 'display_name', 'user_login' ),
		)
	);
	$options    = static function ( $users ) {
		$out = '<option value="0">' . esc_html__( '— اختر حساباً —', 'gemr-core' ) . '</option>';
		foreach ( $users as $u ) {
			$out .= '<option value="' . (int) $u->ID . '">' . esc_html( $u->display_name . ' (' . $u->user_login . ')' ) . '</option>';
		}
		return $out;
	};
	echo '<table class="form-table" role="presentation"><tbody>';
	printf(
		'<tr><th scope="row"><label for="gemr-officer-add">%s</label></th><td><select id="gemr-officer-add" name="gemr_officer_add">%s</select> <button class="button" name="gemr_officer_do" value="add">%s</button><p class="description">%s</p></td></tr>',
		esc_html__( 'إضافة مسؤول شكاوى', 'gemr-core' ),
		$options( $candidates ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
		esc_html__( 'اطلب الإضافة', 'gemr-core' ),
		esc_html__( 'الحسابات بدور «مشترك» فقط. أنشئ الحساب أولاً من المستخدمين ← إضافة جديد بدور «مشترك». تنفذ بعد 24 ساعة.', 'gemr-core' )
	);
	printf(
		'<tr><th scope="row"><label for="gemr-officer-remove">%s</label></th><td><select id="gemr-officer-remove" name="gemr_officer_remove">%s</select> <button class="button" name="gemr_officer_do" value="remove">%s</button><p class="description">%s</p></td></tr>',
		esc_html__( 'إزالة مسؤول شكاوى', 'gemr-core' ),
		$options( $officers ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
		esc_html__( 'إزالة', 'gemr-core' ),
		esc_html__( 'فورية: يصبح الحساب «مشتركاً» ولا تصله الشكاوى الجديدة.', 'gemr-core' )
	);
	printf(
		'<tr><th scope="row"><label for="gemr-guardian-to">%s</label></th><td><select id="gemr-guardian-to" name="gemr_guardian_to">%s</select> <button class="button" name="gemr_officer_do" value="handover">%s</button><p class="description">%s</p></td></tr>',
		esc_html__( 'تسليم حساب الطوارئ', 'gemr-core' ),
		$options( $admins ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
		esc_html__( 'اطلب التسليم', 'gemr-core' ),
		esc_html__( 'لمدير آخر مفعّل لديه التحقق بخطوتين. ينفذ بعد 24 ساعة.', 'gemr-core' )
	);
	echo '</tbody></table>';
	if ( $pending ) {
		echo '<p>';
		foreach ( $pending as $key => $row ) {
			printf(
				'<button class="button" name="gemr_officer_cancel" value="%s">%s</button> ',
				esc_attr( $key ),
				/* translators: %s: account. */
				esc_html( sprintf( __( 'إلغاء طلب %s', 'gemr-core' ), gemr_core_officer_name( $row['user'] ) ) )
			);
		}
		echo '</p>';
	}
	echo '</form>';
}

/**
 * Carries out the emergency account's requests.
 */
function gemr_core_officer_admin_save() {
	if ( ! isset( $_POST['gemr_core_officers_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_officers_nonce'] ) ), 'gemr_core_officers' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	$me       = get_current_user_id();
	$guardian = gemr_core_complaints_guardian();
	$claim    = ! $guardian && current_user_can( 'manage_options' );
	if ( ( $me !== $guardian && ! $claim ) || ! gemr_core_has_two_factor( $me ) ) {
		gemr_core_audit( 'officer_admin_denied', 'user', $me );
		wp_die( esc_html__( 'هذا للحساب الأساسي للطوارئ فقط، مع التحقق بخطوتين.', 'gemr-core' ) );
	}
	$do = isset( $_POST['gemr_officer_do'] ) ? sanitize_key( wp_unslash( $_POST['gemr_officer_do'] ) ) : '';
	if ( isset( $_POST['gemr_officer_cancel'] ) && ! $claim ) {
		$result = gemr_core_officer_cancel( sanitize_text_field( wp_unslash( $_POST['gemr_officer_cancel'] ) ), $me );
	} elseif ( 'claim' === $do && $claim ) {
		$result = gemr_core_officer_request( 'guardian', $me, $me );
	} elseif ( $claim ) {
		$result = __( 'غير مسموح.', 'gemr-core' );
	} elseif ( 'add' === $do ) {
		$result = gemr_core_officer_request( 'officer', absint( $_POST['gemr_officer_add'] ?? 0 ), $me );
	} elseif ( 'remove' === $do ) {
		$result = gemr_core_officer_revoke( absint( $_POST['gemr_officer_remove'] ?? 0 ), $me, 'emergency' );
	} elseif ( 'handover' === $do ) {
		$result = gemr_core_officer_request( 'guardian', absint( $_POST['gemr_guardian_to'] ?? 0 ), $me );
	} else {
		$result = __( 'لم يُختر أي إجراء.', 'gemr-core' );
	}
	set_transient( 'gemr_officer_msg_' . $me, true === $result ? __( 'تم. أُبلغ مسؤولو الشكاوى بالبريد.', 'gemr-core' ) : (string) $result, 60 );
	wp_safe_redirect( gemr_core_page_url( 'gemr-core-complaints' ) );
	exit;
}
add_action( 'admin_init', 'gemr_core_officer_admin_save' );

/**
 * The outcome of the last request, once.
 */
function gemr_core_officer_admin_message() {
	$key = 'gemr_officer_msg_' . get_current_user_id();
	$msg = get_transient( $key );
	if ( $msg ) {
		delete_transient( $key );
		echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( (string) $msg ) . '</p></div>';
	}
}
