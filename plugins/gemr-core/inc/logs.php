<?php
/**
 * Lightweight monitoring without any tracker: internal searches and 404s, stored as small capped
 * options. No IP addresses or user data are recorded.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add one hit to a capped counter list.
 *
 * @param string $option Option name.
 * @param string $key    Item key.
 * @param array  $extra  Extra data stored with the item.
 */
function gemr_core_log_hit( $option, $key, array $extra = array() ) {
	$key = mb_substr( trim( $key ), 0, 150 );
	if ( '' === $key ) {
		return;
	}
	$log = get_option( $option, array() );
	$log = is_array( $log ) ? $log : array();
	if ( ! isset( $log[ $key ] ) ) {
		$log[ $key ] = array( 'n' => 0 ) + $extra;
	}
	++$log[ $key ]['n'];
	$log[ $key ]['t'] = time();
	$log[ $key ]      = array_merge( $log[ $key ], $extra );
	if ( count( $log ) > 300 ) {
		uasort(
			$log,
			static function ( $a, $b ) {
				return $b['t'] <=> $a['t'];
			}
		);
		$log = array_slice( $log, 0, 250, true );
	}
	update_option( $option, $log, false );
}

/**
 * Record searches and missing pages from real visitors.
 *
 * @param bool $forwarded The missing page is being sent on to the old site (redirect-rules.php).
 */
function gemr_core_log_request( $forwarded = false ) {
	if ( is_user_logged_in() || is_admin() || is_feed() || is_robots() ) {
		return;
	}
	$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';
	if ( '' === $agent || preg_match( '/bot|crawl|spider|slurp|curl|wget|python|http/i', $agent ) ) {
		return;
	}
	if ( is_search() ) {
		global $wp_query;
		gemr_core_log_hit( 'gemr_core_log_search', get_search_query( false ), array( 'r' => (int) $wp_query->found_posts ) );
	} elseif ( is_404() ) {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$probe = preg_match( '#\.(php|env|git|sql|bak|zip|ini|log)$|wp-login|xmlrpc#i', (string) $path )
			|| ( function_exists( 'gemr_core_redirect_is_probe' ) && gemr_core_redirect_is_probe( gemr_core_normalize_path( (string) $path ) ) );
		if ( $path && ! $probe ) {
			$extra = $forwarded ? array( 'f' => 1 ) : array();
			$ref   = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
			$host  = (string) wp_parse_url( $ref, PHP_URL_HOST );
			if ( '' !== $host ) { // Where the broken link is: a page of this site, or just the other site's name (no tracking details).
				$extra['ref'] = strtolower( $host ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) )
					? mb_substr( urldecode( (string) wp_parse_url( $ref, PHP_URL_PATH ) ), 0, 150 )
					: $host;
			}
			gemr_core_log_hit( 'gemr_core_log_404', urldecode( (string) $path ), $extra );
		}
	}
}
add_action( 'template_redirect', 'gemr_core_log_request', 99 );
