<?php
/**
 * Roles, publishing approval and sign-in protection, carried over from the old site so the same
 * accounts keep the same rights. Principle: nobody who writes content can publish it alone.
 *
 * | Role (same slugs as the old site) | Writes                                       | Reviews | Publishes |
 * |-----------------------------------|----------------------------------------------|---------|-----------|
 * | gemr_author       محرر محتوى       | news, pages, tenders, laws, publications…    | no      | no        |
 * | gemr_tech_editor  محرر بيانات فنية | ores, opportunities, services                | no      | no        |
 * | gemr_reviewer     مراجع            | edits others' content (both kinds)           | yes     | no        |
 * | gemr_approver     معتمد النشر      | edits others' content (both kinds)           | yes     | yes       |
 * | gemr_complaints_officer مسؤول الشكاوى | complaints only (see complaints.php)     | —       | —         |
 *
 * Approval (Settings > Permissions): when on, only users with gemr_approve publish; a writer's
 * "Publish" becomes "Submit for review", and a reviewer's becomes "Reviewed" (status gemr_reviewed),
 * waiting for an approver. Already published items can still be corrected by whoever may edit them.
 * When off (for example while the experts correct the content), whoever may write a kind of content
 * may publish it. It is switched from the same screen at any time.
 *
 * Two-step sign-in (Two Factor plugin) is required for reviewers, approvers, administrators and
 * complaints officers. Five wrong passwords lock the name for 15 minutes from that address.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post types whose content is "technical data" (own capabilities).
 */
function gemr_core_technical_types() {
	return array( 'gemr_ore', 'gemr_opportunity', 'gemr_service' );
}

/**
 * Post types under the approval rule.
 */
function gemr_core_approval_types() {
	return array_merge( array( 'post', 'page' ), gemr_core_types() );
}

/**
 * Settings of this module.
 *
 * @param string $key approval | two_factor.
 */
function gemr_core_access( $key ) {
	$all = wp_parse_args(
		(array) get_option( 'gemr_core_access', array() ),
		array(
			'approval'   => 1,
			'two_factor' => 1,
		)
	);
	return ! empty( $all[ $key ] );
}

/**
 * Capabilities over technical data.
 *
 * @param bool $others  Others' items too.
 * @param bool $publish Publish and delete published.
 * @return array<string,bool>
 */
function gemr_core_tech_caps( $others, $publish ) {
	$caps = array(
		'edit_gemr_technicals'   => true,
		'delete_gemr_technicals' => true,
	);
	if ( $others ) {
		$caps += array(
			'edit_others_gemr_technicals'    => true,
			'edit_published_gemr_technicals' => true,
			'edit_private_gemr_technicals'   => true,
			'read_private_gemr_technicals'   => true,
		);
	}
	if ( $publish ) {
		$caps += array(
			'publish_gemr_technicals'          => true,
			'delete_others_gemr_technicals'    => true,
			'delete_published_gemr_technicals' => true,
			'delete_private_gemr_technicals'   => true,
		);
	}
	return $caps;
}

/**
 * Capabilities of a complaints officer: complaints and nothing else.
 *
 * @return array<string,bool>
 */
function gemr_core_officer_caps() {
	return array(
		'read'                         => true,
		'gemr_complaints'              => true,
		'edit_gg_complaints'           => true,
		'edit_others_gg_complaints'    => true,
		'edit_private_gg_complaints'   => true,
		'read_private_gg_complaints'   => true,
		'edit_published_gg_complaints' => true,
	);
}

/**
 * Creates or refreshes the roles (and the audit table). Runs once per plugin version.
 */
function gemr_core_access_install() {
	$base = array(
		'read'         => true,
		'upload_files' => true,
	);
	$content_others = array(
		'edit_posts'           => true,
		'edit_others_posts'    => true,
		'edit_published_posts' => true,
		'read_private_posts'   => true,
		'edit_pages'           => true,
		'edit_others_pages'    => true,
		'edit_published_pages' => true,
		'read_private_pages'   => true,
	);
	$roles = array(
		'gemr_author'      => array(
			'محرر محتوى',
			$base + array(
				'edit_posts'   => true,
				'delete_posts' => true,
			),
		),
		'gemr_tech_editor' => array( 'محرر بيانات فنية', $base + gemr_core_tech_caps( false, false ) ),
		'gemr_reviewer'    => array(
			'مراجع',
			$base + $content_others + gemr_core_tech_caps( true, false ) + array(
				// "Publish" stays visible to reviewers; while approval is on it is stored as «Reviewed».
				'publish_posts'           => true,
				'publish_pages'           => true,
				'publish_gemr_technicals' => true,
				'gemr_review'             => true,
				'gemr_view_audit'         => true,
			),
		),
		'gemr_approver'    => array(
			'معتمد النشر',
			$base + $content_others + gemr_core_tech_caps( true, true ) + array(
				'publish_posts'          => true,
				'publish_pages'          => true,
				'delete_posts'           => true,
				'delete_published_posts' => true,
				'delete_pages'           => true,
				'delete_published_pages' => true,
				'manage_categories'      => true,
				'gemr_review'            => true,
				'gemr_approve'           => true,
				'gemr_view_audit'        => true,
			),
		),
		'gemr_complaints_officer' => array( 'مسؤول الشكاوى', gemr_core_officer_caps() ),
	);
	foreach ( $roles as $slug => $role ) {
		remove_role( $slug ); // Recreated so its rights always match this list.
		add_role( $slug, $role[0], $role[1] );
	}
	// Administrators and editors keep full rights over technical data; administrators also review,
	// approve and read the audit log. Neither reads complaints: that is the officers' role only.
	foreach ( array( 'administrator', 'editor' ) as $slug ) {
		$role = get_role( $slug );
		if ( ! $role ) {
			continue;
		}
		foreach ( array_keys( gemr_core_tech_caps( true, true ) ) as $cap ) {
			$role->add_cap( $cap );
		}
	}
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( array( 'gemr_review', 'gemr_approve', 'gemr_view_audit' ) as $cap ) {
			$admin->add_cap( $cap );
		}
	}
	gemr_core_audit_install();
	update_option( 'gemr_core_audit_ready', 1, false );
	update_option( 'gemr_core_access_version', GEMR_CORE_VERSION, false );
}

/**
 * Installs on activation and after each update (the activation hook does not run on updates).
 */
function gemr_core_access_maybe_install() {
	if ( get_option( 'gemr_core_access_version' ) !== GEMR_CORE_VERSION ) {
		gemr_core_access_install();
	}
}
add_action( 'init', 'gemr_core_access_maybe_install', 1 );

/**
 * Technical data uses its own capabilities.
 *
 * @param array  $args Post type arguments.
 * @param string $type Post type.
 */
function gemr_core_access_post_type_args( $args, $type ) {
	if ( in_array( $type, gemr_core_technical_types(), true ) ) {
		$args['capability_type'] = array( 'gemr_technical', 'gemr_technicals' );
		$args['map_meta_cap']    = true;
	}
	return $args;
}
add_filter( 'register_post_type_args', 'gemr_core_access_post_type_args', 10, 2 );

/**
 * Anyone who may write either kind of content may attach terms (governorates, ores…) to it.
 *
 * @param array  $args     Taxonomy arguments.
 * @param string $taxonomy Taxonomy.
 */
function gemr_core_access_taxonomy_args( $args, $taxonomy ) {
	if ( 0 === strpos( $taxonomy, 'gemr_' ) ) {
		$args['capabilities']                 = (array) ( $args['capabilities'] ?? array() );
		$args['capabilities']['assign_terms'] = 'gemr_assign_terms';
	}
	return $args;
}
add_filter( 'register_taxonomy_args', 'gemr_core_access_taxonomy_args', 10, 2 );

/**
 * Capabilities worked out at check time: term assignment, and publishing while approval is on.
 *
 * @param array $allcaps Capabilities of the user.
 */
function gemr_core_access_user_caps( $allcaps ) {
	if ( ! empty( $allcaps['edit_posts'] ) || ! empty( $allcaps['edit_gemr_technicals'] ) ) {
		$allcaps['gemr_assign_terms'] = true;
	}
	$publish = array(
		'publish_posts'           => 'edit_posts',
		'publish_pages'           => 'edit_pages',
		'publish_gemr_technicals' => 'edit_gemr_technicals',
	);
	if ( gemr_core_access( 'approval' ) ) {
		// Writers who may not approve see "Submit for review" instead of "Publish".
		// Reviewers keep the button: their "Publish" is stored as «Reviewed» (gemr_core_access_enforce).
		if ( empty( $allcaps['gemr_approve'] ) && empty( $allcaps['gemr_review'] ) ) {
			foreach ( array_keys( $publish ) as $cap ) {
				unset( $allcaps[ $cap ] );
			}
		}
	} else {
		// Approval off: whoever may write a kind of content may publish it.
		foreach ( $publish as $cap => $needs ) {
			if ( ! empty( $allcaps[ $needs ] ) ) {
				$allcaps[ $cap ] = true;
			}
		}
	}
	return $allcaps;
}
add_filter( 'user_has_cap', 'gemr_core_access_user_caps', 5 );

/**
 * Status «Reviewed» between «Pending review» and «Published».
 */
function gemr_core_access_statuses() {
	register_post_status(
		'gemr_reviewed',
		array(
			'label'                     => __( 'تمت المراجعة', 'gemr-core' ),
			'public'                    => false,
			'protected'                 => true,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: count. */
			'label_count'               => _n_noop( 'تمت المراجعة <span class="count">(%s)</span>', 'تمت المراجعة <span class="count">(%s)</span>', 'gemr-core' ),
		)
	);
}
add_action( 'init', 'gemr_core_access_statuses' );

/**
 * Server-side rule, whatever the screen or the API: only approvers publish new content.
 *
 * @param array $data    Post data about to be saved.
 * @param array $postarr Raw request.
 */
function gemr_core_access_enforce( $data, $postarr ) {
	if ( ! gemr_core_access( 'approval' ) || ! in_array( $data['post_type'], gemr_core_approval_types(), true ) || defined( 'WP_IMPORTING' ) || ! is_user_logged_in() || current_user_can( 'gemr_approve' ) ) {
		return $data;
	}
	$id     = (int) ( $postarr['ID'] ?? 0 );
	$target = (string) $data['post_status'];
	$was    = $id ? (string) get_post_status( $id ) : '';
	$reason = '';
	if ( in_array( $target, array( 'publish', 'future' ), true ) && ! in_array( $was, array( 'publish', 'future' ), true ) ) {
		$data['post_status'] = current_user_can( 'gemr_review' ) ? 'gemr_reviewed' : 'pending';
		$reason              = current_user_can( 'gemr_review' ) ? __( 'سُجّل المحتوى «تمت المراجعة» وينتظر معتمد النشر.', 'gemr-core' ) : __( 'أُرسل المحتوى للمراجعة؛ ينشره معتمد النشر.', 'gemr-core' );
	} elseif ( 'gemr_reviewed' === $target && ! current_user_can( 'gemr_review' ) ) {
		$data['post_status'] = 'pending';
		$reason              = __( 'وضع «تمت المراجعة» للمراجعين فقط؛ أُرسل المحتوى للمراجعة.', 'gemr-core' );
	}
	if ( '' !== $reason ) {
		set_transient( 'gemr_core_access_notice_' . get_current_user_id(), $reason, 120 );
		gemr_core_audit( 'workflow_held', $data['post_type'], $id, array( 'requested' => $target, 'stored' => $data['post_status'] ) );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'gemr_core_access_enforce', 20, 2 );

/**
 * Who reviewed and who approved, and when.
 *
 * @param string  $new  New status.
 * @param string  $old  Old status.
 * @param WP_Post $post Post.
 */
function gemr_core_access_stamp( $new, $old, $post ) {
	if ( $new === $old || ! in_array( $post->post_type, gemr_core_approval_types(), true ) || ! is_user_logged_in() ) {
		return;
	}
	if ( 'gemr_reviewed' === $new ) {
		update_post_meta( $post->ID, '_gemr_reviewed_by', get_current_user_id() );
		update_post_meta( $post->ID, '_gemr_reviewed_at', current_time( 'mysql', true ) );
	} elseif ( in_array( $new, array( 'publish', 'future' ), true ) ) {
		update_post_meta( $post->ID, '_gemr_approved_by', get_current_user_id() );
		update_post_meta( $post->ID, '_gemr_approved_at', current_time( 'mysql', true ) );
	}
}
add_action( 'transition_post_status', 'gemr_core_access_stamp', 10, 3 );

/**
 * Tells the writer what happened to their "Publish", on the next screen and in the block editor.
 */
function gemr_core_access_notice() {
	$key = 'gemr_core_access_notice_' . get_current_user_id();
	$msg = get_transient( $key );
	if ( $msg ) {
		delete_transient( $key );
		printf( '<div class="notice notice-info is-dismissible"><p>%s</p></div>', esc_html( (string) $msg ) );
	}
}
add_action( 'admin_notices', 'gemr_core_access_notice' );

/**
 * "Reviewed" items listed for approvers in the admin bar count and the posts list status filter
 * come from register_post_status; the block editor shows the label below the title.
 *
 * @param array   $states Post states.
 * @param WP_Post $post   Post.
 */
function gemr_core_access_post_states( $states, $post ) {
	if ( 'gemr_reviewed' === $post->post_status ) {
		$states['gemr_reviewed'] = __( 'تمت المراجعة', 'gemr-core' );
	}
	return $states;
}
add_filter( 'display_post_states', 'gemr_core_access_post_states', 10, 2 );

/* -------------------------------------------------------------------------- */
/* Sign-in protection                                                         */
/* -------------------------------------------------------------------------- */

/**
 * Accounts that must use two-step sign-in.
 *
 * @param WP_User $user User.
 */
function gemr_core_access_privileged( $user ) {
	return user_can( $user, 'gemr_approve' ) || user_can( $user, 'manage_options' ) || user_can( $user, 'gemr_review' ) || user_can( $user, 'gemr_complaints' );
}

/**
 * Whether a user signs in in two steps.
 *
 * @param int $user_id User.
 */
function gemr_core_has_two_factor( $user_id ) {
	return class_exists( 'Two_Factor_Core' ) && Two_Factor_Core::is_user_using_two_factor( $user_id );
}

/**
 * Sends privileged accounts without two-step sign-in to their profile until they enable it.
 */
function gemr_core_access_require_two_factor() {
	if ( ! gemr_core_access( 'two_factor' ) || wp_doing_ajax() ) {
		return;
	}
	$user = wp_get_current_user();
	if ( ! $user->exists() || ! gemr_core_access_privileged( $user ) ) {
		return;
	}
	if ( ! class_exists( 'Two_Factor_Core' ) ) {
		add_action(
			'admin_notices',
			static function () {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'إضافة «Two Factor» غير مثبّتة. التحقق بخطوتين إلزامي لحسابات المراجعة والاعتماد والإدارة والشكاوى: الإضافات ← أضف جديد ← Two Factor.', 'gemr-core' ) . '</p></div>';
			}
		);
		return;
	}
	if ( gemr_core_has_two_factor( $user->ID ) ) {
		return;
	}
	global $pagenow;
	if ( 'profile.php' !== $pagenow ) {
		wp_safe_redirect( admin_url( 'profile.php#two-factor-options' ) );
		exit;
	}
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'فعّل التحقق بخطوتين لحسابك (أسفل هذه الصفحة) قبل متابعة العمل في لوحة التحكم.', 'gemr-core' ) . '</p></div>';
		}
	);
}
add_action( 'admin_init', 'gemr_core_access_require_two_factor' );

/**
 * Key of the failed sign-in counter for a name from this address.
 *
 * @param string $login Name typed.
 */
function gemr_core_access_lock_key( $login ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'gemr_lf_' . substr( hash_hmac( 'sha256', $ip . '|' . strtolower( $login ), wp_salt( 'auth' ) ), 0, 32 );
}

/**
 * Refuses sign-in while a name is locked.
 *
 * @param WP_User|WP_Error|null $user     Result so far.
 * @param string                $username Name typed.
 */
function gemr_core_access_check_lock( $user, $username ) {
	if ( '' !== (string) $username && (int) get_transient( gemr_core_access_lock_key( (string) $username ) ) >= 5 ) {
		return new WP_Error( 'gemr_locked', __( 'أُوقفت المحاولات مؤقتاً. حاول بعد 15 دقيقة.', 'gemr-core' ) );
	}
	return $user;
}
add_filter( 'authenticate', 'gemr_core_access_check_lock', 30, 2 );

/**
 * Counts a failed sign-in.
 *
 * @param string $username Name typed.
 */
function gemr_core_access_record_fail( $username ) {
	$key = gemr_core_access_lock_key( (string) $username );
	set_transient( $key, (int) get_transient( $key ) + 1, 15 * MINUTE_IN_SECONDS );
}
add_action( 'wp_login_failed', 'gemr_core_access_record_fail' );

/* -------------------------------------------------------------------------- */
/* Settings > Permissions                                                     */
/* -------------------------------------------------------------------------- */

/**
 * Menu entry.
 */
function gemr_core_access_menu() {
	gemr_core_add_page( __( 'الصلاحيات', 'gemr-core' ), 'manage_options', 'gemr-core-access', 'gemr_core_access_page' );
}
add_action( 'admin_menu', 'gemr_core_access_menu' );

/**
 * Saves the screen.
 */
function gemr_core_access_save() {
	if ( ! isset( $_POST['gemr_core_access_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_access_nonce'] ) ), 'gemr_core_access' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	$new = array(
		'approval'   => empty( $_POST['gemr_approval'] ) ? 0 : 1,
		'two_factor' => empty( $_POST['gemr_two_factor'] ) ? 0 : 1,
	);
	update_option( 'gemr_core_access', $new );
	gemr_core_audit( 'access_settings', 'option', 0, $new );
	wp_safe_redirect( gemr_core_page_url( 'gemr-core-access', array( 'gemr_msg' => 'saved' ) ) );
	exit;
}
add_action( 'admin_init', 'gemr_core_access_save' );

/**
 * The screen.
 */
function gemr_core_access_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$counts = count_users();
	$roles  = array(
		'gemr_author'             => __( 'يكتب الأخبار والصفحات والإعلانات والتشريعات والمنشورات والمديريات. ينشر فقط إن كان الاعتماد موقفاً.', 'gemr-core' ),
		'gemr_tech_editor'        => __( 'يكتب البيانات الفنية: الخامات والفرص والخدمات. ينشر فقط إن كان الاعتماد موقفاً.', 'gemr-core' ),
		'gemr_reviewer'           => __( 'يراجع ويعدّل محتوى غيره ويضعه «تمت المراجعة». ينشر فقط إن كان الاعتماد موقفاً.', 'gemr-core' ),
		'gemr_approver'           => __( 'يعتمد وينشر، ويدير التصنيفات.', 'gemr-core' ),
		'gemr_complaints_officer' => __( 'يقرأ الشكاوى ويعالجها في مكتب الشكاوى، ولا شيء غيرها. حتى المدير لا يقرأ الشكاوى. لا يُعطى من هنا ولا من صفحة المستخدمين: يضيفه زملاؤه من مكتب الشكاوى، أو الحساب الأساسي للطوارئ من إعدادات الموقع ← الشكاوى.', 'gemr-core' ),
		'editor'                  => __( 'محرر ووردبريس: كل المحتوى، والنشر يخضع للاعتماد إن كان مفعّلاً.', 'gemr-core' ),
		'administrator'           => __( 'كل شيء عدا قراءة الشكاوى.', 'gemr-core' ),
	);
	echo '<div class="wrap"><h1>' . esc_html__( 'الصلاحيات', 'gemr-core' ) . '</h1>';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- message only.
	if ( isset( $_GET['gemr_msg'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'حُفظت الإعدادات.', 'gemr-core' ) . '</p></div>';
	}
	echo '<form method="post">';
	wp_nonce_field( 'gemr_core_access', 'gemr_core_access_nonce' );
	echo '<table class="form-table" role="presentation"><tbody>';
	printf(
		'<tr><th scope="row">%s</th><td><label><input type="checkbox" name="gemr_approval" value="1"%s> %s</label><p class="description">%s</p></td></tr>',
		esc_html__( 'الاعتماد قبل النشر', 'gemr-core' ),
		checked( gemr_core_access( 'approval' ), true, false ),
		esc_html__( 'لا يُنشر محتوى جديد إلا من «معتمد النشر» أو المدير', 'gemr-core' ),
		esc_html__( 'الكاتب يرسل للمراجعة، والمراجع يضعه «تمت المراجعة»، والمعتمد ينشر. تصحيح المنشور لا يحتاج اعتماداً جديداً. عند الإيقاف (مثلاً أثناء تصحيح المحتوى) ينشر كل كاتب ما يكتبه مباشرة.', 'gemr-core' )
	);
	printf(
		'<tr><th scope="row">%s</th><td><label><input type="checkbox" name="gemr_two_factor" value="1"%s> %s</label><p class="description">%s</p></td></tr>',
		esc_html__( 'التحقق بخطوتين', 'gemr-core' ),
		checked( gemr_core_access( 'two_factor' ), true, false ),
		esc_html__( 'إلزامي للمراجعين والمعتمدين والمدراء ومسؤولي الشكاوى', 'gemr-core' ),
		class_exists( 'Two_Factor_Core' ) ? esc_html__( 'إضافة Two Factor مثبّتة.', 'gemr-core' ) : esc_html__( 'يحتاج إضافة «Two Factor» من الإضافات ← أضف جديد. مكتب الشكاوى لا يفتح بدونها.', 'gemr-core' )
	);
	echo '</tbody></table>';
	submit_button();
	echo '</form>';
	echo '<h2>' . esc_html__( 'الأدوار', 'gemr-core' ) . '</h2><p>' . esc_html__( 'يُعطى الدور من المستخدمين ← تحرير المستخدم ← الدور.', 'gemr-core' ) . '</p>';
	echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>' . esc_html__( 'الدور', 'gemr-core' ) . '</th><th>' . esc_html__( 'ما يفعله', 'gemr-core' ) . '</th><th>' . esc_html__( 'الحسابات', 'gemr-core' ) . '</th></tr></thead><tbody>';
	foreach ( $roles as $slug => $what ) {
		$role = wp_roles()->roles[ $slug ] ?? null;
		if ( ! $role ) {
			continue;
		}
		printf(
			'<tr><td><strong>%s</strong></td><td>%s</td><td><a href="%s">%s</a></td></tr>',
			esc_html( translate_user_role( $role['name'] ) ),
			esc_html( $what ),
			esc_url( admin_url( 'users.php?role=' . $slug ) ),
			esc_html( number_format_i18n( (int) ( $counts['avail_roles'][ $slug ] ?? 0 ) ) )
		);
	}
	echo '</tbody></table>';
	echo '<p>' . esc_html__( 'دخول خاطئ خمس مرات متتالية يوقف المحاولة على ذلك الاسم 15 دقيقة. كل دخول وتغيير دور ونشر وحذف يُسجّل في إعدادات الموقع ← سجل التدقيق.', 'gemr-core' ) . '</p></div>';
}
