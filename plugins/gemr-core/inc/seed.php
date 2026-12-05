<?php
/**
 * One-time tasks on the live site that would otherwise need someone in the dashboard or the hosting panel.
 * Each runs once, is written to the audit log, and never undoes a choice an editor made since.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The hosting panel's default favicon.ico (a gear icon from 2022) sits in the site root and answers
 * /favicon.ico before WordPress can serve the emblem. It is renamed, not deleted, and only if it is
 * exactly that file.
 */
function gemr_core_seed_panel_favicon() {
	if ( get_option( 'gemr_core_seed_favicon' ) ) {
		return;
	}
	update_option( 'gemr_core_seed_favicon', gmdate( 'c' ), true ); // Once, whatever happens below.
	$file = ABSPATH . 'favicon.ico';
	if ( ! is_file( $file ) || '1db747255c64a30f9236e9d929e986ca' !== md5_file( $file ) || ! wp_is_writable( ABSPATH ) ) {
		return;
	}
	if ( rename( $file, ABSPATH . 'favicon-panel-default.ico' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- one local file, kept under a new name.
		gemr_core_audit( 'panel_favicon_renamed', 'file', 0, array( 'kept_as' => 'favicon-panel-default.ico' ) );
	}
}
add_action( 'init', 'gemr_core_seed_panel_favicon', 99 );

/**
 * Illustrations made for the first news items (tools/art/build-news-images.py), with their descriptions.
 *
 * @return array<string,string> Post slug => alternative text.
 */
function gemr_core_seed_news_images_list() {
	return array(
		'crushers-occupational-safety-joint-tour'  => 'رسم توضيحي: كسارة وحزام نقل وكومة بحص، مع خوذة سلامة وقائمة تحقق',
		'hama-branch-balaas-quarries-tour'         => 'رسم توضيحي: مدرّجات مقلع وجهاز رصد طبوغرافي وآلية تحميل، مع علامة موقع',
		'turkish-cooperation-investment-agreement' => 'رسم توضيحي: نسختا اتفاقية مع ختم وقلم، وعيّنات صخرية وخريطة جيولوجية',
		'geological-survey-to-investment'          => 'رسم توضيحي: مقطع جيولوجي فيه جسم خام وحفّارة وعدسة مكبّرة، وأعمدة صاعدة نحو الاستثمار',
	);
}

/**
 * Adds those illustrations to the media library and sets each as its item's featured image, unless the
 * item already has one. Retried up to five times if something fails; the outcome goes to the audit log.
 */
function gemr_core_seed_news_images() {
	$state = get_option( 'gemr_core_seed_news', array() );
	$state = is_array( $state ) ? $state : array();
	if ( ! empty( $state['done'] ) || (int) ( $state['tries'] ?? 0 ) >= 5 || get_transient( 'gemr_core_seed_news_lock' ) ) {
		return;
	}
	set_transient( 'gemr_core_seed_news_lock', 1, 10 * MINUTE_IN_SECONDS );
	$state['tries'] = (int) ( $state['tries'] ?? 0 ) + 1;
	$result         = array();
	try {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		foreach ( gemr_core_seed_news_images_list() as $slug => $alt ) {
			$post = get_page_by_path( $slug, OBJECT, 'post' );
			$src  = GEMR_CORE_DIR . 'assets/seed/news/' . $slug . '.jpg';
			if ( ! $post ) {
				$result[ $slug ] = 'no-post';
				continue;
			}
			if ( has_post_thumbnail( $post ) ) {
				$result[ $slug ] = 'has-image';
				continue;
			}
			$bits = is_readable( $src ) ? wp_upload_bits( $slug . '.jpg', null, (string) file_get_contents( $src ) ) : array( 'error' => 'no-file' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- bundled file.
			if ( ! empty( $bits['error'] ) ) {
				$result[ $slug ] = 'upload: ' . $bits['error'];
				continue;
			}
			$id = wp_insert_attachment(
				array(
					'post_mime_type' => 'image/jpeg',
					'post_title'     => wp_strip_all_tags( get_the_title( $post ) ),
					'post_status'    => 'inherit',
				),
				$bits['file'],
				$post->ID,
				true
			);
			if ( is_wp_error( $id ) ) {
				$result[ $slug ] = 'attach: ' . $id->get_error_code();
				continue;
			}
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $bits['file'] ) );
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			set_post_thumbnail( $post, $id );
			$result[ $slug ] = (int) $id;
		}
	} catch ( Throwable $e ) {
		$result['error'] = get_class( $e ) . ': ' . $e->getMessage();
	}
	$failed          = array_filter( $result, static fn( $r ) => ! is_int( $r ) && ! in_array( $r, array( 'has-image', 'no-post' ), true ) );
	$state['done']   = ! $failed;
	$state['result'] = $result;
	update_option( 'gemr_core_seed_news', $state, true );
	delete_transient( 'gemr_core_seed_news_lock' );
	gemr_core_audit( $failed ? 'news_images_failed' : 'news_images_added', 'post', 0, $result );
}
add_action( 'admin_init', 'gemr_core_seed_news_images' ); // When someone opens the dashboard.

/**
 * Otherwise, after a visitor's page has been sent (they do not wait for it).
 */
function gemr_core_seed_after_response() {
	$state = get_option( 'gemr_core_seed_news', array() );
	if ( ! empty( $state['done'] ) || (int) ( $state['tries'] ?? 0 ) >= 5 || is_admin() || wp_doing_cron() || wp_doing_ajax() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.
		return;
	}
	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}
	gemr_core_seed_news_images();
}

/**
 * Later one-time tasks, after a visitor's page has been sent.
 */
function gemr_core_seed_after_response_more() {
	if ( ! gemr_core_seed_structure_pending() || is_admin() || wp_doing_cron() || wp_doing_ajax() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.
		return;
	}
	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}
	do_action( 'gemr_core_seed_after_response' );
}
add_action( 'shutdown', 'gemr_core_seed_after_response_more', 30 );
add_action( 'shutdown', 'gemr_core_seed_after_response', 20 );

/**
 * Outcome for the weekly check: ?gemr-seed-status adds a header with short codes (no paths, no details).
 */
function gemr_core_seed_status_header() {
	if ( isset( $_GET['gemr-seed-status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status.
		$state = get_option( 'gemr_core_seed_news', array() );
		$codes = array();
		foreach ( (array) ( $state['result'] ?? array() ) as $slug => $r ) {
			$codes[] = is_int( $r ) ? 'ok' : preg_replace( '/[^a-z-].*$/', '', (string) $r );
		}
		header( 'X-Gemr-Seed: tries=' . (int) ( $state['tries'] ?? 0 ) . ' done=' . ( empty( $state['done'] ) ? 0 : 1 ) . ' ' . implode( ',', $codes ) );
	}
}
add_action( 'send_headers', 'gemr_core_seed_status_header' );

/**
 * The official structure (assets/seed/structure.json, from the paper chart of November 2026): fills each
 * directorate's and branch's Structure field where it is still empty, sets their order, official names and
 * kinds, gives each branch the symbol of its governorate's main ore (no two alike), and adds a directorate
 * that does not exist yet. Runs once per version of the file; this tells if it is due.
 */
function gemr_core_seed_structure_pending() {
	return (int) get_option( 'gemr_core_seed_structure' ) < 1; // 1 = "version" in structure.json.
}

/**
 * Applies structure.json (see above).
 */
function gemr_core_seed_structure() {
	if ( ! gemr_core_seed_structure_pending() || get_transient( 'gemr_core_seed_structure_lock' ) ) {
		return;
	}
	$file = GEMR_CORE_DIR . 'assets/seed/structure.json';
	$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- bundled file.
	if ( ! is_array( $data ) || empty( $data['units'] ) ) {
		return;
	}
	set_transient( 'gemr_core_seed_structure_lock', 1, 5 * MINUTE_IN_SECONDS );
	$done = array();
	foreach ( (array) ( $data['units'] ?? array() ) as $row ) {
		$unit = get_page_by_path( (string) $row['slug'], OBJECT, 'gemr_unit' );
		if ( ! $unit && ! empty( $row['title'] ) ) {
			$id = wp_insert_post(
				array(
					'post_type'   => 'gemr_unit',
					'post_status' => 'publish',
					'post_title'  => (string) $row['title'],
					'post_name'   => (string) $row['slug'],
					'menu_order'  => (int) $row['order'],
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				$done[ $row['slug'] ] = 'error';
				continue;
			}
			update_post_meta( $id, 'gemr_unit_kind', (string) $row['kind'] );
			$unit                 = get_post( $id );
			$done[ $row['slug'] ] = 'added';
		} elseif ( ! $unit ) {
			$done[ $row['slug'] ] = 'missing';
			continue;
		}
		$change = array(
			'ID'         => $unit->ID,
			'menu_order' => (int) $row['order'],
		);
		if ( ! empty( $row['title'] ) && $unit->post_title !== $row['title'] ) {
			$change['post_title'] = (string) $row['title']; // The address (slug) stays, so links keep working.
		}
		wp_update_post( $change );
		if ( ! empty( $row['kind'] ) && (string) get_post_meta( $unit->ID, 'gemr_unit_kind', true ) !== $row['kind'] ) {
			update_post_meta( $unit->ID, 'gemr_unit_kind', (string) $row['kind'] );
		}
		if ( ! empty( $row['ore'] ) && '' === (string) get_post_meta( $unit->ID, 'gemr_layer_ore', true ) ) {
			update_post_meta( $unit->ID, 'gemr_layer_ore', (string) $row['ore'] );
		}
		if ( '' === trim( (string) get_post_meta( $unit->ID, 'gemr_structure', true ) ) ) {
			update_post_meta( $unit->ID, 'gemr_structure', gemr_core_outline_clean( (string) $row['outline'] ) );
		}
		$done[ $row['slug'] ] = $done[ $row['slug'] ] ?? 'updated';
	}
	update_option( 'gemr_core_seed_structure', (int) $data['version'], true );
	delete_transient( 'gemr_core_seed_structure_lock' );
	gemr_core_audit( 'structure_imported', 'post', 0, $done );
}
add_action( 'admin_init', 'gemr_core_seed_structure' );
add_action( 'gemr_core_seed_after_response', 'gemr_core_seed_structure' );

/**
 * The emergency account for complaints officers (complaints-team.php): the site's main administrator
 * account «admin», chosen once. Changed afterwards only by handing it over from Site settings > Complaints.
 */
function gemr_core_seed_complaints_guardian() {
	if ( false !== get_option( 'gemr_complaints_guardian' ) ) {
		return;
	}
	$user = get_user_by( 'login', 'admin' );
	$id   = $user && in_array( 'administrator', (array) $user->roles, true ) ? (int) $user->ID : 0;
	update_option( 'gemr_complaints_guardian', $id, false );
	gemr_core_audit( 'guardian_set', 'user', $id, array( 'via' => 'first setup' ) );
}
add_action( 'init', 'gemr_core_seed_complaints_guardian', 20 );
