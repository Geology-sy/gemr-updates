<?php
/**
 * Section: governorate map. With an ore in context, its governorates are emphasised.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

// Interactive map when the map data files are present; the schematic tiles below are the fallback.
if ( function_exists( 'gemr_core_geo_available' ) && gemr_core_geo_available() ) {
	$gemr_geo = gemr_core_geo_map(
		array(
			'ore'     => ! empty( $context['ore'] ) ? gemr_core_ore_key( absint( $context['ore'] ) ) : '',
			'filters' => empty( $context['ore'] ),
		)
	);
	if ( '' !== $gemr_geo ) {
		echo '<div class="gemr-map-wrap gemr-geo-wrap">' . $gemr_geo . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built.
	}
	return;
}

$gemr_highlight = array();
if ( ! empty( $context['ore'] ) ) {
	$gemr_terms = get_the_terms( absint( $context['ore'] ), 'gemr_governorate' );
	if ( ! $gemr_terms || is_wp_error( $gemr_terms ) ) {
		return;
	}
	$gemr_highlight = wp_list_pluck( $gemr_terms, 'term_id' );
}
$gemr_map = gemr_core_tile_map(
	array(
		'highlight' => $gemr_highlight,
		'counts'    => ! $gemr_highlight,
	)
);
if ( '' === $gemr_map ) {
	return;
}
echo '<div class="gemr-map-wrap">' . $gemr_map; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built.
echo '<p class="gemr-note">' . esc_html__( 'تمثيل تخطيطي لمواقع المحافظات، وليس خريطة بحدود دقيقة.', 'gemr-core' ) . '</p></div>';
