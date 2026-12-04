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
 * item already has one. Runs from WordPress's scheduler, so no visitor waits for it.
 */
function gemr_core_seed_news_images() {
	if ( get_option( 'gemr_core_seed_news_images' ) || get_transient( 'gemr_core_seed_news_lock' ) ) {
		return;
	}
	set_transient( 'gemr_core_seed_news_lock', 1, 5 * MINUTE_IN_SECONDS );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$result = array();
	foreach ( gemr_core_seed_news_images_list() as $slug => $alt ) {
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		$src  = GEMR_CORE_DIR . 'assets/seed/news/' . $slug . '.jpg';
		if ( ! $post || has_post_thumbnail( $post ) || ! is_readable( $src ) ) {
			$result[ $slug ] = 'skipped';
			continue;
		}
		$tmp = wp_tempnam( $slug . '.jpg' );
		if ( ! $tmp || ! copy( $src, $tmp ) ) {
			$result[ $slug ] = 'copy failed';
			continue;
		}
		$id = media_handle_sideload(
			array(
				'name'     => $slug . '.jpg',
				'tmp_name' => $tmp,
			),
			$post->ID,
			wp_strip_all_tags( get_the_title( $post ) )
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			$result[ $slug ] = $id->get_error_message();
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		set_post_thumbnail( $post, $id );
		$result[ $slug ] = $id;
	}
	update_option( 'gemr_core_seed_news_images', $result, true );
	delete_transient( 'gemr_core_seed_news_lock' );
	gemr_core_audit( 'news_images_added', 'post', 0, $result );
}
add_action( 'gemr_core_seed_news_images', 'gemr_core_seed_news_images' );
add_action( 'admin_init', 'gemr_core_seed_news_images' ); // Also when someone first opens the dashboard.

/**
 * Queues the news illustrations once.
 */
function gemr_core_seed_schedule() {
	if ( ! get_option( 'gemr_core_seed_news_images' ) && ! wp_next_scheduled( 'gemr_core_seed_news_images' ) ) {
		wp_schedule_single_event( time(), 'gemr_core_seed_news_images' );
	}
}
add_action( 'init', 'gemr_core_seed_schedule', 99 );
