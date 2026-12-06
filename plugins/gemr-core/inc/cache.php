<?php
/**
 * Fragment cache for rendered sections. Transients with a global version: any content change bumps
 * the version, so stale fragments are never served and nothing has to be deleted one by one.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Current cache version.
 */
function gemr_core_cache_version() {
	return (int) get_option( 'gemr_core_cache_v', 1 );
}

/**
 * Invalidate every cached fragment.
 */
function gemr_core_cache_flush() {
	update_option( 'gemr_core_cache_v', gemr_core_cache_version() + 1, true );
	// A page cache plugin keeps whole pages: settings, menus and synced posts change every page, so it is
	// emptied too (WP Super Cache clears by itself only when a post changes).
	static $clearing = false;
	if ( function_exists( 'wp_cache_clear_cache' ) && ! $clearing ) {
		$clearing = true;
		wp_cache_clear_cache();
		$clearing = false;
	}
}

/**
 * Get or build a cached fragment. Skipped for logged-in users and previews so editors always see live data.
 *
 * @param string   $key      Unique key.
 * @param callable $callback Builder returning a string.
 * @param int      $ttl      Lifetime in seconds.
 */
function gemr_core_cache( $key, callable $callback, $ttl = DAY_IN_SECONDS ) {
	if ( is_user_logged_in() || is_preview() || gemr_core_is_editor_preview() || ( defined( 'WP_DEBUG' ) && WP_DEBUG && apply_filters( 'gemr_core_cache_off_in_debug', false ) ) ) {
		return (string) call_user_func( $callback );
	}
	$name  = 'gemr_' . md5( $key . '|' . gemr_core_cache_version() . '|' . gemr_core_lang() . '|' . GEMR_CORE_VERSION );
	$value = get_transient( $name );
	if ( false !== $value ) {
		return (string) $value;
	}
	$value = (string) call_user_func( $callback );
	set_transient( $name, $value, $ttl );
	return $value;
}

/**
 * Flush on any change that can alter a rendered section.
 *
 * @param int $post_id Post id (unused for term hooks).
 */
function gemr_core_cache_on_change( $post_id = 0 ) {
	if ( $post_id && ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) ) {
		return;
	}
	gemr_core_cache_flush();
}
add_action( 'save_post', 'gemr_core_cache_on_change' );
add_action( 'deleted_post', 'gemr_core_cache_on_change' );
add_action( 'created_term', 'gemr_core_cache_flush' );
add_action( 'edited_term', 'gemr_core_cache_flush' );
add_action( 'delete_term', 'gemr_core_cache_flush' );
add_action( 'set_object_terms', 'gemr_core_cache_flush' );
add_action( 'wp_update_nav_menu', 'gemr_core_cache_flush' );
add_action( 'customize_save_after', 'gemr_core_cache_flush' );
add_action( 'switch_theme', 'gemr_core_cache_flush' );

/**
 * Daily: fragments also expire when dates pass (tenders closing, notices expiring).
 */
function gemr_core_cache_schedule() {
	if ( ! wp_next_scheduled( 'gemr_core_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'gemr_core_daily' );
	}
}
add_action( 'init', 'gemr_core_cache_schedule' );
add_action( 'gemr_core_daily', 'gemr_core_cache_flush' );

/**
 * A new version of the plugin or the theme (a deploy) empties the caches once, page cache included, so
 * visitors never get a stored page whose markup no longer matches the new styles and scripts. It runs on
 * the first request that reaches WordPress after the deploy (any address with ?…, the dashboard, a filter).
 */
function gemr_core_cache_on_new_version() {
	$now = GEMR_CORE_VERSION . '|' . (string) wp_get_theme()->get( 'Version' );
	if ( get_option( 'gemr_core_version_seen' ) !== $now ) {
		update_option( 'gemr_core_version_seen', $now, true );
		gemr_core_cache_flush();
	}
}
add_action( 'init', 'gemr_core_cache_on_new_version', 1 );
