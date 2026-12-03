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
echo '<dl class="gemr-grid gemr-numbers">';
foreach ( $gemr_rows as $gemr_row ) {
	printf( '<div class="gemr-number"><dt>%2$s</dt><dd>%1$s</dd></div>', esc_html( $gemr_row[0] ), esc_html( $gemr_row[1] ) );
}
echo '</dl>';
