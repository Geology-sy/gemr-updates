<?php
/**
 * Assets and front-end weight control: one stylesheet, one deferred script, no jQuery,
 * no emoji script, no embeds script, no unused block styles.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue theme assets.
 */
function gemr_strata_assets() {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_enqueue_style( 'gemr-strata', $uri . '/assets/css/main.css', array(), (string) filemtime( $dir . '/assets/css/main.css' ) );
	if ( is_404() ) {
		wp_enqueue_style( 'gemr-strata-404', $uri . '/assets/css/not-found.css', array( 'gemr-strata' ), (string) filemtime( $dir . '/assets/css/not-found.css' ) );
	}
	wp_enqueue_script(
		'gemr-strata',
		$uri . '/assets/js/theme.js',
		array(),
		(string) filemtime( $dir . '/assets/js/theme.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'gemr_strata_assets', 5 );

/**
 * Preload the Arabic regular font: it is needed for the first paint of every page.
 */
function gemr_strata_preload_font() {
	$file = 'ar' === substr( get_locale(), 0, 2 ) ? 'plex-arabic-400.woff2' : 'plex-latin-400.woff2';
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( get_template_directory_uri() . '/assets/fonts/' . $file )
	);
}
add_action( 'wp_head', 'gemr_strata_preload_font', 1 );

/**
 * Remove front-end weight that this site does not use.
 */
function gemr_strata_trim_front_end() {
	// Emoji detection script and styles.
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );

	// oEmbed host script and feed links for comments.
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
}
add_action( 'init', 'gemr_strata_trim_front_end' );

/**
 * Feed of the tenders, announced on their list so feed readers find it.
 */
function gemr_strata_tender_feed_link() {
	if ( is_post_type_archive( 'gemr_tender' ) ) {
		printf( '<link rel="alternate" type="application/rss+xml" title="%s" href="%s">' . "\n", esc_attr( post_type_archive_title( '', false ) ), esc_url( (string) get_post_type_archive_feed_link( 'gemr_tender' ) ) );
	}
}
add_action( 'wp_head', 'gemr_strata_tender_feed_link', 4 );

/**
 * Load core block styles only for blocks that are actually on the page.
 */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

/**
 * Drop styles that only serve classic themes without theme.json, and the embed script.
 */
function gemr_strata_dequeue() {
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_script( 'wp-embed' );
	if ( ! is_user_logged_in() ) {
		wp_deregister_style( 'dashicons' );
	}
}
add_action( 'wp_enqueue_scripts', 'gemr_strata_dequeue', 100 );

/**
 * Speculative loading and other inline helpers are not needed on a server-cached site.
 */
add_filter( 'wp_speculation_rules_configuration', '__return_null' );

/**
 * Images: decode asynchronously; core already adds lazy loading and dimensions.
 *
 * @param array $attr Attributes.
 */
function gemr_strata_image_attributes( $attr ) {
	if ( empty( $attr['decoding'] ) ) {
		$attr['decoding'] = 'async';
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'gemr_strata_image_attributes' );

/**
 * Global styles: keep only the identity presets. WordPress otherwise prints its default palette,
 * gradients, shadows, spacing scale and aspect ratios on every page, none of which this theme uses.
 *
 * @param WP_Theme_JSON_Data $theme_json Core defaults.
 */
function gemr_strata_trim_core_presets( $theme_json ) {
	$data  = $theme_json->get_data();
	$empty = static function ( array &$node, $key ) {
		if ( ! isset( $node[ $key ] ) || ! is_array( $node[ $key ] ) ) {
			return;
		}
		if ( isset( $node[ $key ]['default'] ) ) {
			$node[ $key ]['default'] = array();
		} else {
			$node[ $key ] = array();
		}
	};
	if ( isset( $data['settings']['color'] ) ) {
		$empty( $data['settings']['color'], 'palette' );
		$empty( $data['settings']['color'], 'gradients' );
		$empty( $data['settings']['color'], 'duotone' );
	}
	if ( isset( $data['settings']['shadow'] ) ) {
		$empty( $data['settings']['shadow'], 'presets' );
	}
	if ( isset( $data['settings']['spacing'] ) ) {
		$empty( $data['settings']['spacing'], 'spacingSizes' );
		unset( $data['settings']['spacing']['spacingScale'] );
	}
	if ( isset( $data['settings']['dimensions'] ) ) {
		$empty( $data['settings']['dimensions'], 'aspectRatios' );
	}
	if ( isset( $data['settings']['typography'] ) ) {
		$empty( $data['settings']['typography'], 'fontSizes' );
	}
	return new WP_Theme_JSON_Data( $data, 'default' );
}
add_filter( 'wp_theme_json_data_default', 'gemr_strata_trim_core_presets' );
