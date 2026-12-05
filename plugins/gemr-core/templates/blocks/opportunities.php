<?php
/**
 * Section: investment opportunities.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_args = array(
	'post_type'        => 'gemr_opportunity',
	'post_status'      => 'publish',
	'posts_per_page'   => max( 1, $a['count'] ),
	'no_found_rows'    => true,
	'suppress_filters' => false,
);
if ( ! empty( $context['taxonomy'] ) && ! empty( $context['term'] ) ) {
	$gemr_args['tax_query'] = array(
		array(
			'taxonomy' => sanitize_key( $context['taxonomy'] ),
			'field'    => 'term_id',
			'terms'    => absint( $context['term'] ),
		),
	);
}
$gemr_items = get_posts( $gemr_args );
if ( ! $gemr_items ) {
	return;
}
$gemr_defs = gemr_core_fields()['gemr_opportunity'];

echo '<div class="gemr-grid gemr-opp-grid">';
foreach ( $gemr_items as $gemr_item ) {
	$gemr_type   = gemr_core_field_html( $gemr_item->ID, 'gemr_opp_type', $gemr_defs['gemr_opp_type'] );
	$gemr_status = gemr_core_field_html( $gemr_item->ID, 'gemr_status', $gemr_defs['gemr_status'] );
	$gemr_site   = gemr_core_field_html( $gemr_item->ID, 'gemr_site', $gemr_defs['gemr_site'] );
	$gemr_ores   = get_the_terms( $gemr_item->ID, 'gemr_ore_term' );
	echo '<a class="gemr-card gemr-opp" href="' . esc_url( get_permalink( $gemr_item ) ) . '">';
	if ( '' !== $gemr_type ) {
		echo '<span class="gemr-badge is-solid">' . $gemr_type . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in gemr_core_field_html().
	}
	echo '<h3 class="gemr-card-title">' . esc_html( get_the_title( $gemr_item ) ) . '</h3>';
	if ( $gemr_ores && ! is_wp_error( $gemr_ores ) ) {
		echo '<span class="gemr-line">' . esc_html__( 'الخام:', 'gemr-core' ) . ' ' . esc_html( implode( __( '، ', 'gemr-core' ), wp_list_pluck( $gemr_ores, 'name' ) ) ) . '</span>';
	}
	if ( '' !== $gemr_site ) {
		echo '<span class="gemr-line">' . esc_html__( 'الموقع:', 'gemr-core' ) . ' ' . $gemr_site . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	if ( '' !== $gemr_status ) {
		echo '<span class="gemr-line">' . esc_html__( 'الحالة:', 'gemr-core' ) . ' ' . $gemr_status . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</a>';
}
echo '</div>';

$gemr_btn2 = gemr_core_button( $a['btn2Text'], $a['btn2Url'], 'gemr-btn gemr-btn-deep' );
if ( '' !== $gemr_btn2 ) {
	echo '<div class="gemr-actions">' . $gemr_btn2 . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
