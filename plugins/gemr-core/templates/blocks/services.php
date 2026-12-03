<?php
/**
 * Section: services.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_items = get_posts(
	array(
		'post_type'        => 'gemr_service',
		'post_status'      => 'publish',
		'posts_per_page'   => max( 1, $a['count'] ),
		'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'    => true,
		'suppress_filters' => false,
	)
);
if ( ! $gemr_items ) {
	return;
}
echo '<div class="gemr-grid">';
foreach ( $gemr_items as $gemr_item ) {
	$gemr_icon     = gemr_core_icon( (string) gemr_core_get( $gemr_item->ID, 'gemr_icon' ) );
	$gemr_excerpt  = has_excerpt( $gemr_item ) ? get_the_excerpt( $gemr_item ) : '';
	$gemr_duration = trim( (string) gemr_core_get( $gemr_item->ID, 'gemr_duration' ) );
	$gemr_fee      = trim( (string) gemr_core_get( $gemr_item->ID, 'gemr_fee' ) );
	$gemr_meta     = array();
	if ( '' !== $gemr_duration ) {
		$gemr_meta[] = __( 'المدة:', 'gemr-core' ) . ' ' . $gemr_duration;
	}
	if ( '' !== $gemr_fee ) {
		$gemr_meta[] = __( 'الأجور:', 'gemr-core' ) . ' ' . $gemr_fee;
	}
	echo '<a class="gemr-card gemr-service" href="' . esc_url( get_permalink( $gemr_item ) ) . '">';
	if ( '' !== $gemr_icon ) {
		echo '<span class="gemr-icon-tile">' . $gemr_icon . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	}
	echo '<h3 class="gemr-card-title">' . esc_html( get_the_title( $gemr_item ) ) . '</h3>';
	if ( '' !== $gemr_excerpt ) {
		echo '<p class="gemr-card-text">' . esc_html( $gemr_excerpt ) . '</p>';
	}
	if ( $gemr_meta ) {
		echo '<span class="gemr-card-foot">' . esc_html( implode( ' · ', $gemr_meta ) ) . '</span>';
	}
	echo '</a>';
}
echo '</div>';
