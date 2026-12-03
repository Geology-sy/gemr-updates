<?php
/**
 * Section: link cards chosen by the editor. A card needs a title and a link to be drawn.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_out = '';
foreach ( $a['items'] as $gemr_item ) {
	$gemr_title = trim( (string) ( $gemr_item['title'] ?? '' ) );
	$gemr_url   = trim( (string) ( $gemr_item['url'] ?? '' ) );
	if ( '' === $gemr_title || '' === $gemr_url ) {
		continue;
	}
	$gemr_icon = gemr_core_icon( (string) ( $gemr_item['icon'] ?? '' ) );
	$gemr_text = trim( (string) ( $gemr_item['text'] ?? '' ) );
	$gemr_out .= '<a class="gemr-card gemr-link-card" href="' . esc_url( $gemr_url ) . '">';
	if ( '' !== $gemr_icon ) {
		$gemr_out .= '<span class="gemr-icon-tile">' . $gemr_icon . '</span>';
	}
	$gemr_out .= '<span class="gemr-card-body"><span class="gemr-card-title">' . esc_html( $gemr_title ) . '</span>';
	if ( '' !== $gemr_text ) {
		$gemr_out .= '<span class="gemr-card-text">' . esc_html( $gemr_text ) . '</span>';
	}
	$gemr_out .= '</span></a>';
}
if ( '' === $gemr_out ) {
	return;
}
echo '<div class="gemr-grid">' . $gemr_out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
