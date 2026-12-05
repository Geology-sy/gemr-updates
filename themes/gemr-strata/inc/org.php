<?php
/**
 * Links between a branch and its governorate: the branch page shows the governorate (ores, investment
 * opportunities), the governorate page shows the branch (contact details, departments).
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ores of a governorate as links (or names when an ore has no page yet).
 *
 * @param WP_Term $term  Governorate.
 * @param int     $limit Most to show.
 * @return string[] HTML items.
 */
function gemr_strata_gov_ore_links( $term, $limit = 8 ) {
	if ( ! function_exists( 'gemr_core_gov_profile' ) ) {
		return array();
	}
	$slug    = function_exists( 'gemr_core_term_base_slug' ) ? gemr_core_term_base_slug( $term ) : $term->slug;
	$profile = gemr_core_gov_profile( $slug );
	$pages   = function_exists( 'gemr_core_ore_pages' ) ? gemr_core_ore_pages() : array();
	$meta    = function_exists( 'gemr_core_ore_meta' ) ? gemr_core_ore_meta() : array();
	$items   = array();
	foreach ( (array) ( $profile['ore_keys'] ?? array() ) as $key ) {
		$name = isset( $pages[ $key ] ) ? $pages[ $key ]['title'] : ( $meta[ $key ]['ar'] ?? '' );
		if ( '' !== $name ) {
			$items[] = isset( $pages[ $key ] ) ? '<a href="' . esc_url( $pages[ $key ]['url'] ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
		}
		if ( count( $items ) >= $limit ) {
			break;
		}
	}
	return $items;
}

/**
 * Published investment opportunities in a governorate.
 *
 * @param int $term_id Governorate.
 */
function gemr_strata_gov_opportunity_count( $term_id ) {
	$query = new WP_Query(
		array(
			'post_type'      => 'gemr_opportunity',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small set.
				array(
					'taxonomy' => 'gemr_governorate',
					'terms'    => array( (int) $term_id ),
				),
			),
		)
	);
	return (int) $query->found_posts;
}

/**
 * Aside box on a branch page: the governorate it serves, its ores and opportunities.
 *
 * @param int    $unit_id Branch.
 * @param string $heading Box heading.
 */
function gemr_strata_unit_governorate( $unit_id, $heading ) {
	if ( ! function_exists( 'gemr_core_unit_governorate' ) || 'branch' !== (string) gemr_core_get( $unit_id, 'gemr_unit_kind' ) ) {
		return '';
	}
	$term = gemr_core_unit_governorate( $unit_id );
	$link = $term ? get_term_link( $term ) : '';
	if ( ! $term || is_wp_error( $link ) ) {
		return '';
	}
	$out = '<div class="gemr-aside-box gemr-gov-box">' . ( '' !== $heading ? '<h2>' . esc_html( $heading ) . '</h2>' : '' );
	/* translators: %s: governorate. */
	$out  .= '<a class="gemr-gov-box-name" href="' . esc_url( $link ) . '">' . esc_html( sprintf( __( 'محافظة %s', 'gemr-strata' ), $term->name ) ) . '</a>';
	$ores  = gemr_strata_gov_ore_links( $term );
	if ( $ores ) {
		$out .= '<p class="gemr-gov-box-label">' . esc_html__( 'خامات المحافظة', 'gemr-strata' ) . '</p><ul class="gemr-gov-pills"><li>' . implode( '</li><li>', $ores ) . '</li></ul>';
	}
	$count = gemr_strata_gov_opportunity_count( $term->term_id );
	if ( $count ) {
		/* translators: %s: number of opportunities. */
		$out .= '<a class="gemr-gov-box-more" href="' . esc_url( $link . '#opportunities' ) . '">' . wp_kses( sprintf( __( 'الفرص الاستثمارية في المحافظة: %s', 'gemr-strata' ), '<bdi>' . esc_html( number_format_i18n( $count ) ) . '</bdi>' ), array( 'bdi' => array() ) ) . '</a>';
	} else {
		$out .= '<a class="gemr-gov-box-more" href="' . esc_url( $link ) . '">' . esc_html__( 'المواقع والاحتياطيات والأفكار الاستثمارية', 'gemr-strata' ) . '</a>';
	}
	return $out . '</div>';
}

/**
 * Part of a governorate page: the branch that serves it, with its contact details and departments.
 *
 * @param WP_Term $term    Governorate.
 * @param string  $heading Part heading.
 */
function gemr_strata_governorate_branch( $term, $heading ) {
	if ( ! function_exists( 'gemr_core_governorate_branch' ) || ! $term instanceof WP_Term ) {
		return '';
	}
	$branch = gemr_core_governorate_branch( $term->term_id );
	if ( ! $branch || 'publish' !== $branch->post_status ) {
		return '';
	}
	$tree = gemr_core_outline_parse( (string) gemr_core_get( $branch->ID, 'gemr_structure' ) );
	$url  = get_permalink( $branch );
	$out  = '<div class="gemr-gov-branch"><div class="gemr-gov-branch-main">';
	$out .= '' !== $heading ? '<h2>' . esc_html( $heading ) . '</h2>' : '';
	$out .= '<p class="gemr-gov-branch-name"><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $branch ) ) . '</a></p>';
	$out .= gemr_strata_facts( $branch->ID );
	$out .= '</div>';
	if ( $tree ) {
		$out .= '<div class="gemr-gov-branch-units"><p class="gemr-org-totals">' . gemr_core_outline_summary( $tree ) . '</p><ul>';
		foreach ( $tree as $node ) {
			if ( '' !== $node['name'] ) {
				$out .= '<li>' . esc_html( $node['name'] ) . '</li>';
			}
		}
		$out .= '</ul><a class="gemr-btn gemr-btn-outline" href="' . esc_url( $url . '#structure' ) . '">' . esc_html__( 'الهيكل الإداري للفرع', 'gemr-strata' ) . '</a></div>';
	}
	return $out . '</div>';
}
