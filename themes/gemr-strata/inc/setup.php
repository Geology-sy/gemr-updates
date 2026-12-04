<?php
/**
 * Theme setup: supports, menus, image sizes.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the companion plugin is active.
 */
function gemr_strata_has_core() {
	return function_exists( 'gemr_core_block' );
}

/**
 * Supports and menus.
 */
function gemr_strata_setup() {
	load_theme_textdomain( 'gemr-strata', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 108,
			'width'       => 500,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/main.css' );
	remove_theme_support( 'core-block-patterns' );

	register_nav_menus(
		array(
			'primary'  => __( 'القائمة الرئيسية', 'gemr-strata' ),
			'utility'  => __( 'روابط الشريط العلوي', 'gemr-strata' ),
			'footer-1' => __( 'الفوتر: العمود الأول', 'gemr-strata' ),
			'footer-2' => __( 'الفوتر: العمود الثاني', 'gemr-strata' ),
			'legal'    => __( 'الفوتر: الروابط القانونية', 'gemr-strata' ),
			'not-found' => __( 'روابط صفحة «غير موجودة»', 'gemr-strata' ),
		)
	);

	add_image_size( 'gemr-wide', 960, 540, true );
	add_image_size( 'gemr-thumb', 240, 180, true );
}
add_action( 'after_setup_theme', 'gemr_strata_setup' );

/**
 * Content width for embeds and images.
 */
function gemr_strata_content_width() {
	$GLOBALS['content_width'] = 760;
}
add_action( 'after_setup_theme', 'gemr_strata_content_width', 0 );

/**
 * Tell administrators when the companion plugin is missing.
 */
function gemr_strata_core_notice() {
	if ( gemr_strata_has_core() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' . esc_html__( 'قالب GEMR Strata يحتاج إضافة GEMR Core لعرض الأقسام وأنواع المحتوى. فعّل الإضافة من صفحة الإضافات.', 'gemr-strata' ) . '</p></div>';
}
add_action( 'admin_notices', 'gemr_strata_core_notice' );

/**
 * New JPEG uploads are stored as WebP: smaller files for slow connections.
 *
 * @param array $formats Output format map.
 */
function gemr_strata_webp_output( $formats ) {
	if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		$formats['image/jpeg'] = 'image/webp';
	}
	return $formats;
}
add_filter( 'image_editor_output_format', 'gemr_strata_webp_output' );

/**
 * Cap very large originals at upload.
 */
function gemr_strata_big_image_threshold() {
	return 1920;
}
add_filter( 'big_image_size_threshold', 'gemr_strata_big_image_threshold' );

/**
 * Short excerpts without the default "[...]".
 *
 * @param string $more Suffix.
 */
function gemr_strata_excerpt_more( $more ) {
	return '…';
}
add_filter( 'excerpt_more', 'gemr_strata_excerpt_more' );

/**
 * Excerpt length in words.
 */
function gemr_strata_excerpt_length() {
	return 28;
}
add_filter( 'excerpt_length', 'gemr_strata_excerpt_length' );

/**
 * Search results cover every public content type.
 *
 * @param WP_Query $query Query.
 */
function gemr_strata_search_scope( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
		$query->set( 'posts_per_page', 12 );
	}
}
add_action( 'pre_get_posts', 'gemr_strata_search_scope' );
