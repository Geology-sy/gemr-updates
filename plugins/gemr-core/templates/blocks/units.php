<?php
/**
 * Section: directorates, branches or affiliated companies.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_args = array(
	'post_type'        => 'gemr_unit',
	'post_status'      => 'publish',
	'posts_per_page'   => 100,
	'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	'no_found_rows'    => true,
	'suppress_filters' => false,
);
if ( '' !== $a['kind'] ) {
	$gemr_args['meta_key']   = 'gemr_unit_kind';
	$gemr_args['meta_value'] = $a['kind'];
} else {
	$gemr_args['post_parent'] = 0;
}
if ( isset( $context['parent'] ) ) {
	unset( $gemr_args['meta_key'], $gemr_args['meta_value'] );
	$gemr_args['post_parent'] = absint( $context['parent'] );
}
$gemr_units = get_posts( $gemr_args );
if ( ! $gemr_units ) {
	return;
}
echo '<div class="gemr-grid">';
foreach ( $gemr_units as $gemr_unit ) {
	$gemr_lines = array_filter(
		array(
			trim( (string) gemr_core_get( $gemr_unit->ID, 'gemr_address' ) ),
			trim( (string) gemr_core_get( $gemr_unit->ID, 'gemr_phone' ) ),
		)
	);
	echo '<a class="gemr-card gemr-unit" href="' . esc_url( get_permalink( $gemr_unit ) ) . '">';
	echo '<span class="gemr-card-title">' . esc_html( get_the_title( $gemr_unit ) ) . '</span>';
	if ( has_excerpt( $gemr_unit ) ) {
		echo '<span class="gemr-card-text">' . esc_html( get_the_excerpt( $gemr_unit ) ) . '</span>';
	}
	if ( $gemr_lines ) {
		echo '<span class="gemr-line">' . esc_html( implode( ' · ', $gemr_lines ) ) . '</span>';
	}
	echo '</a>';
}
echo '</div>';
