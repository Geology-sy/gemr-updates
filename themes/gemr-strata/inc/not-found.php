<?php
/**
 * "Page not found": the eagle illustration and the list of sections to go to instead.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

/**
 * The illustration: inline SVG so its parts can be animated by not-found.css.
 * Built by tools/art/build-404-svg.py; replaceable through the 'gemr_strata_404_art' filter.
 */
function gemr_strata_404_art() {
	$file = get_theme_file_path( 'assets/img/eagle-404.svg' );
	$svg  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
	if ( 'ar' !== substr( get_locale(), 0, 2 ) ) {
		$svg = str_replace( '؟', '?', $svg );
	}
	return (string) apply_filters( 'gemr_strata_404_art', $svg );
}

/**
 * Where to go instead: the menu set in Appearance > Menus > "Page not found links", or else
 * every section that has something published, with one line on what it holds.
 *
 * @return array<int,array{0:string,1:string,2:string}> Label, address, description.
 */
function gemr_strata_404_links() {
	$out       = array();
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['not-found'] ) ) {
		foreach ( (array) wp_get_nav_menu_items( $locations['not-found'] ) as $item ) {
			if ( $item && ! $item->menu_item_parent ) {
				$out[] = array( (string) $item->title, (string) $item->url, (string) $item->description );
			}
		}
		if ( $out ) {
			return $out;
		}
	}
	$types = get_post_types(
		array(
			'public'      => true,
			'has_archive' => true,
		),
		'objects'
	);
	foreach ( $types as $type ) {
		$count = function_exists( 'gemr_core_count_published' ) ? gemr_core_count_published( $type->name ) : (int) ( wp_count_posts( $type->name )->publish ?? 0 );
		if ( ! $count ) {
			continue;
		}
		$about = function_exists( 'gemr_core_archive_seo' ) ? gemr_core_archive_seo( $type->name )[1] : '';
		$out[] = array( (string) $type->labels->name, (string) get_post_type_archive_link( $type->name ), $about );
	}
	$news = (int) get_option( 'page_for_posts' );
	if ( $news && 'publish' === get_post_status( $news ) ) {
		$out[] = array( get_the_title( $news ), (string) get_permalink( $news ), __( 'أخبار المؤسسة ونشاطاتها.', 'gemr-strata' ) );
	}
	return $out;
}
