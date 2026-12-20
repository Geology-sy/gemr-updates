<?php
/**
 * Hardening that is safe to apply from a plugin. Server-level items (page cache, compression,
 * rate limiting, backups) are documented in the README and belong in nginx or Plesk.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

// No file editing from the dashboard.
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

// XML-RPC off: not used by this site and a common brute-force target.
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );

/**
 * Refuse XML-RPC requests outright (also block xmlrpc.php in nginx; see the README).
 */
function gemr_core_block_xmlrpc() {
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
		status_header( 403 );
		exit;
	}
}
add_action( 'plugins_loaded', 'gemr_core_block_xmlrpc', 0 );
add_filter( 'wp_headers', 'gemr_core_remove_pingback_header' );

/**
 * Remove the X-Pingback header.
 *
 * @param array $headers Headers.
 */
function gemr_core_remove_pingback_header( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
}

// Do not advertise the WordPress version or legacy discovery links.
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
add_filter( 'the_generator', '__return_empty_string' );

/**
 * Security headers for public pages.
 */
function gemr_core_security_headers() {
	if ( is_admin() || headers_sent() ) {
		return;
	}
	/**
	 * Headers the web server (Plesk) already adds to every page. Sending them here too doubled them
	 * ("nosniff, nosniff"). The weekly check reports them if the server stops sending them: then remove
	 * them from this list (filter) so the site sends them again.
	 *
	 * @param string[] $names Lower-case header names.
	 */
	$from_server = (array) apply_filters( 'gemr_core_headers_from_server', array( 'x-content-type-options', 'referrer-policy', 'permissions-policy' ) );
	$headers     = array(
		'x-content-type-options' => 'X-Content-Type-Options: nosniff',
		'referrer-policy'        => 'Referrer-Policy: strict-origin-when-cross-origin',
		'permissions-policy'     => 'Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()',
	);
	foreach ( $headers as $name => $line ) {
		if ( ! in_array( $name, $from_server, true ) ) {
			header( $line );
		}
	}
	// Not when the .htaccess block below already adds it for every page (two identical headers otherwise).
	if ( is_ssl() && '1' !== get_option( 'gemr_core_htaccess_hsts' ) ) {
		header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
	}
	header_remove( 'X-Powered-By' );

	// Not when the .htaccess block below already adds it for every page (two headers otherwise).
	$csp = gemr_core_csp();
	if ( '' === $csp ) {
		// Framing through CSP frame-ancestors, not X-Frame-Options: the server may already send that header
		// with another value, and two different values make browsers refuse every frame.
		header( "Content-Security-Policy: frame-ancestors 'self'" );
	} elseif ( '1' !== get_option( 'gemr_core_htaccess_csp' ) ) {
		header( 'Content-Security-Policy: ' . $csp );
	}
}
add_action( 'send_headers', 'gemr_core_security_headers' );

/**
 * Content-Security-Policy of the public site (weekly check of 20 December 2026, owner's go-ahead). Everything
 * the site loads is its own (scripts, styles, fonts, images, map data), so only the site itself is allowed:
 * a script or form injected from elsewhere is refused by the browser. 'unsafe-inline' stays for scripts and
 * styles because WordPress and the page cache print small inline ones. YouTube frames are allowed for videos
 * in news. Not sent in the dashboard (see the .htaccess block). Checked with every public page type before
 * shipping: no refusals.
 *
 * @return string Policy, '' to send none (only frame-ancestors).
 */
function gemr_core_csp() {
	/**
	 * Content-Security-Policy value; '' turns it off.
	 *
	 * @param string $policy Policy.
	 */
	return trim( (string) apply_filters(
		'gemr_core_csp',
		"default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; media-src 'self'; frame-src 'self' https://www.youtube-nocookie.com https://www.youtube.com; worker-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; upgrade-insecure-requests"
	) );
}

/**
 * Pages served straight from the page cache (WP Super Cache files read by Apache) never reach PHP, so the
 * header above is missing there: the weekly check of 13 December 2026 found no HSTS on the home page. The
 * same header is written into the site's .htaccess, in a block of its own, so Apache adds it to every
 * response. "set" replaces the one PHP sends, so pages are not doubled. Without mod_headers the block does
 * nothing. Written again only when the lines change; the filter returning an empty list removes the block.
 */
function gemr_core_htaccess_headers() {
	/**
	 * Lines of the GEMR Core block in .htaccess.
	 *
	 * @param string[] $lines Apache lines.
	 */
	$default = array(
		'<IfModule mod_headers.c>',
		'Header set Strict-Transport-Security "max-age=31536000; includeSubDomains"',
		'</IfModule>',
	);
	$csp     = gemr_core_csp();
	if ( '' !== $csp && false === strpos( $csp, '"' ) ) {
		// The policy for the public pages only: the dashboard and the sign-in page are left without it.
		// SetEnvIf and env= work on every Apache version (no <If>, which an old server would refuse).
		$default = array_merge(
			$default,
			array(
				'<IfModule mod_setenvif.c>',
				'<IfModule mod_headers.c>',
				'SetEnvIf Request_URI "^/wp-(admin|login\\.php)" GEMR_NO_CSP',
				'Header set Content-Security-Policy "' . $csp . '" env=!GEMR_NO_CSP',
				'</IfModule>',
				'</IfModule>',
			)
		);
	}
	$lines = (array) apply_filters( 'gemr_core_htaccess_headers', $default );
	$sum   = md5( '3|' . implode( "\n", $lines ) ); // 3: also records whether the block holds HSTS and CSP.
	if ( get_option( 'gemr_core_htaccess_sum' ) === $sum ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$file = get_home_path() . '.htaccess';
	// Only an existing, writable file (WordPress and WP Super Cache keep their rules there): never create one.
	if ( ! is_file( $file ) || ! wp_is_writable( $file ) ) {
		update_option( 'gemr_core_htaccess_sum', $sum, false );
		update_option( 'gemr_core_htaccess_hsts', '', true );
		update_option( 'gemr_core_htaccess_csp', '', true );
		if ( function_exists( 'gemr_core_audit' ) ) {
			gemr_core_audit( 'htaccess_not_writable', 'security', 0, array() );
		}
		return;
	}
	$ok = insert_with_markers( $file, 'GEMR Core headers', $lines );
	update_option( 'gemr_core_htaccess_sum', $sum, false );
	update_option( 'gemr_core_htaccess_hsts', $ok && false !== stripos( implode( "\n", $lines ), 'Strict-Transport-Security' ) ? '1' : '', true );
	update_option( 'gemr_core_htaccess_csp', $ok && false !== stripos( implode( "\n", $lines ), 'Content-Security-Policy' ) ? '1' : '', true );
	if ( function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( $ok ? 'htaccess_headers_written' : 'htaccess_not_writable', 'security', 0, array() );
	}
}
add_action( 'init', 'gemr_core_htaccess_headers', 30 );

/**
 * Hide the user list from anonymous REST clients.
 *
 * @param array $endpoints Endpoints.
 */
function gemr_core_rest_hide_users( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
	}
	return $endpoints;
}
add_filter( 'rest_endpoints', 'gemr_core_rest_hide_users' );

/**
 * No author archives and no ?author=N enumeration.
 */
function gemr_core_block_author_pages() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
	if ( is_author() || isset( $_GET['author'] ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}
add_action( 'template_redirect', 'gemr_core_block_author_pages', 1 );

/**
 * One login error for every failure, so valid usernames are not revealed.
 */
function gemr_core_login_errors() {
	return esc_html__( 'بيانات الدخول غير صحيحة.', 'gemr-core' );
}
add_filter( 'login_errors', 'gemr_core_login_errors' );

/**
 * Uploads: never accept SVG or script-capable types, whatever another plugin adds.
 *
 * @param array $mimes Allowed mime types.
 */
function gemr_core_upload_mimes( $mimes ) {
	unset( $mimes['svg'], $mimes['svgz'], $mimes['htm|html'], $mimes['js'], $mimes['swf'], $mimes['exe'] );
	return $mimes;
}
add_filter( 'upload_mimes', 'gemr_core_upload_mimes', 99 );

// Comments are not used: close them everywhere and remove their feed links.
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'feed_links_show_comments_feed', '__return_false' );
