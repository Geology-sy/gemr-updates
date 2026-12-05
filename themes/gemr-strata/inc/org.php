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

/**
 * Ore of an opportunity (first linked ore): key and name, for its symbol.
 *
 * @param int $post_id Opportunity.
 * @return array{0:string,1:string} Ore key ('' when none) and name.
 */
function gemr_strata_post_ore( $post_id ) {
	$terms = get_the_terms( (int) $post_id, 'gemr_ore_term' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return array( '', '' );
	}
	$ore = function_exists( 'gemr_core_post_of_term' ) ? gemr_core_post_of_term( $terms[0]->term_id ) : 0;
	$key = $ore && function_exists( 'gemr_core_ore_key' ) ? (string) gemr_core_ore_key( $ore ) : '';
	return array( $key, $terms[0]->name );
}

/**
 * One opportunity as a card: the ore's symbol down its side, type, title, line, ore and governorate.
 *
 * @param WP_Post $post Opportunity.
 */
function gemr_strata_opportunity_card( $post ) {
	$id    = $post->ID;
	$types = gemr_core_fields()['gemr_opportunity']['gemr_opp_type']['options'] ?? array();
	$type  = (string) gemr_core_get( $id, 'gemr_opp_type' );
	list( $ore, $ore_name ) = gemr_strata_post_ore( $id );
	$mark  = '' !== $ore && function_exists( 'gemr_core_ore_mark_style' ) ? gemr_core_ore_mark_style( $ore ) : '';
	$govs  = get_the_terms( $id, 'gemr_governorate' );
	$where = $govs && ! is_wp_error( $govs ) ? implode( __( '، ', 'gemr-strata' ), wp_list_pluck( $govs, 'name' ) ) : '';
	$meta  = array_filter( array( $ore_name, $where ) );
	echo '<a class="gemr-opp-card' . ( '' === $mark ? ' is-plain' : '' ) . '" href="' . esc_url( get_permalink( $post ) ) . '"' . ( '' !== $mark ? ' style="' . esc_attr( $mark ) . '"' : '' ) . '>';
	echo '<span class="gemr-opp-body">';
	if ( '' !== $type && isset( $types[ $type ] ) ) {
		echo '<span class="gemr-badge">' . esc_html( $types[ $type ] ) . '</span>';
	}
	echo '<strong class="gemr-opp-title">' . esc_html( get_the_title( $post ) ) . '</strong>';
	if ( has_excerpt( $post ) ) {
		echo '<span class="gemr-opp-line">' . esc_html( wp_strip_all_tags( get_the_excerpt( $post ) ) ) . '</span>';
	}
	if ( $meta ) {
		echo '<span class="gemr-opp-meta">' . esc_html( implode( ' · ', $meta ) ) . '</span>';
	}
	echo '</span></a>';
}

/**
 * Investment opportunities: filters (governorate, ore, type, status) and cards.
 */
function gemr_strata_opportunities_archive() {
	$fields  = gemr_core_fields()['gemr_opportunity'] ?? array();
	$filters = array(
		'gov'    => array( __( 'المحافظة', 'gemr-strata' ), __( 'كل المحافظات', 'gemr-strata' ), array() ),
		'ore'    => array( __( 'الخام', 'gemr-strata' ), __( 'كل الخامات', 'gemr-strata' ), array() ),
		'type'   => array( __( 'النوع', 'gemr-strata' ), __( 'كل الأنواع', 'gemr-strata' ), (array) ( $fields['gemr_opp_type']['options'] ?? array() ) ),
		'status' => array( __( 'الحالة', 'gemr-strata' ), __( 'كل الحالات', 'gemr-strata' ), (array) ( $fields['gemr_status']['options'] ?? array() ) ),
	);
	unset( $filters['type'][2][''], $filters['status'][2][''] ); // "Not set" is not a choice to filter by.
	foreach ( array( 'gov' => 'gemr_governorate', 'ore' => 'gemr_ore_term' ) as $param => $tax ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => true,
			)
		);
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$filters[ $param ][2][ $term->slug ] = $term->name;
		}
	}
	global $wp_query;
	echo '<div class="gemr-container gemr-archive">';
	echo '<form class="gemr-filters gemr-opp-filters" method="get" action="' . esc_url( (string) get_post_type_archive_link( 'gemr_opportunity' ) ) . '" role="search" aria-label="' . esc_attr__( 'تصفية الفرص', 'gemr-strata' ) . '">';
	$active = 0;
	foreach ( $filters as $param => $f ) {
		if ( ! $f[2] ) {
			continue;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public filter.
		$current = isset( $_GET[ $param ] ) ? sanitize_title( wp_unslash( $_GET[ $param ] ) ) : '';
		$active += '' !== $current ? 1 : 0;
		echo '<label class="gemr-filter"><span>' . esc_html( $f[0] ) . '</span><select name="' . esc_attr( $param ) . '"><option value="">' . esc_html( $f[1] ) . '</option>';
		foreach ( $f[2] as $value => $label ) {
			echo '<option value="' . esc_attr( (string) $value ) . '"' . selected( $current, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label>';
	}
	echo '<button class="gemr-btn" type="submit">' . esc_html__( 'عرض الفرص', 'gemr-strata' ) . '</button>';
	if ( $active ) {
		echo '<a class="gemr-filter-reset" href="' . esc_url( (string) get_post_type_archive_link( 'gemr_opportunity' ) ) . '">' . esc_html__( 'إلغاء التصفية', 'gemr-strata' ) . '</a>';
	}
	echo '</form>';
	/* translators: %s: number of opportunities. */
	echo '<p class="gemr-count">' . wp_kses( sprintf( __( 'عدد الفرص: %s', 'gemr-strata' ), '<bdi>' . esc_html( number_format_i18n( (int) $wp_query->found_posts ) ) . '</bdi>' ), array( 'bdi' => array() ) ) . '</p>';
	if ( have_posts() ) {
		echo '<div class="gemr-opp-grid">';
		while ( have_posts() ) {
			the_post();
			gemr_strata_opportunity_card( get_post() );
		}
		echo '</div>';
		gemr_strata_pagination();
	} else {
		echo '<p class="gemr-empty">' . esc_html__( 'لا توجد فرص بهذه التصفية. جرّب محافظة أو خاماً آخر.', 'gemr-strata' ) . '</p>';
	}
	echo '</div>';
}
