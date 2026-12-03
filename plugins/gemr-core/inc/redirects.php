<?php
/**
 * Old addresses keep working: a request that would be a 404 is matched against the legacy paths
 * recorded on imported content (post meta "_gemr_legacy_path") and answered with a 301.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normalise a URL path for comparison: decoded, lower-case, single leading and trailing slash.
 *
 * @param string $path Raw path.
 */
function gemr_core_normalize_path( $path ) {
	$path = rawurldecode( (string) $path );
	$path = '/' . trim( $path, "/ \t\n\r" ) . '/';
	return '//' === $path ? '/' : mb_strtolower( $path );
}

/**
 * Redirect legacy addresses.
 */
function gemr_core_legacy_redirect() {
	if ( ! is_404() || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$request = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
	$home    = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$path    = (string) $request;
	if ( $home && '/' !== $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) - 1 );
	}
	$path = gemr_core_normalize_path( $path );
	if ( '/' === $path || strlen( $path ) > 400 ) {
		return;
	}
	$found = get_posts(
		array(
			'post_type'        => 'any',
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'meta_key'         => '_gemr_legacy_path',
			'meta_value'       => $path,
		)
	);
	if ( $found ) {
		$target = get_permalink( $found[0] );
		if ( $target ) {
			wp_safe_redirect( $target, 301, 'GEMR Core' );
			exit;
		}
	}
}
add_action( 'template_redirect', 'gemr_core_legacy_redirect', 1 );
