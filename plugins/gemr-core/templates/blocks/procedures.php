<?php
/**
 * Section: list of procedures.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_items = get_posts(
	array(
		'post_type'        => 'gemr_procedure',
		'post_status'      => 'publish',
		'posts_per_page'   => 50,
		'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'    => true,
		'suppress_filters' => false,
	)
);
if ( ! $gemr_items ) {
	return;
}
echo '<div class="gemr-grid gemr-pill-grid">';
foreach ( $gemr_items as $gemr_item ) {
	printf( '<a class="gemr-pill" href="%s">%s</a>', esc_url( get_permalink( $gemr_item ) ), esc_html( get_the_title( $gemr_item ) ) );
}
echo '</div>';
