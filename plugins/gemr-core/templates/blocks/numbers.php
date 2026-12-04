<?php
/**
 * Section: numbers. A row without a value is skipped; tokens such as %ores% become live counts.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_rows = array();
foreach ( $a['items'] as $gemr_item ) {
	$gemr_value = gemr_core_number_token( $gemr_item['value'] ?? '' );
	$gemr_label = trim( (string) ( $gemr_item['label'] ?? '' ) );
	if ( '' !== $gemr_value && '' !== $gemr_label ) {
		$gemr_rows[] = array( $gemr_value, $gemr_label );
	}
}
if ( ! $gemr_rows ) {
	return;
}
// One number alone on the last row reads as a mistake: on wide screens five or six numbers share one row.
$gemr_cols = max( 1, (int) ( $a['cols'] ?? 4 ) );
$gemr_n    = count( $gemr_rows );
$gemr_fit  = $gemr_n > $gemr_cols && $gemr_n <= 6 && 1 === $gemr_n % $gemr_cols ? ' is-n-' . $gemr_n : '';
echo '<dl class="gemr-grid gemr-numbers' . esc_attr( $gemr_fit ) . '">';
foreach ( $gemr_rows as $gemr_row ) {
	// <bdi>: a value with no letters ("~75%") keeps its own left-to-right order inside the Arabic page.
	printf( '<div class="gemr-number"><dt>%2$s</dt><dd><bdi>%1$s</bdi></dd></div>', esc_html( $gemr_row[0] ), esc_html( $gemr_row[1] ) );
}
echo '</dl>';
