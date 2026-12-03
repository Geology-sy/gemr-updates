<?php
/**
 * Section: ore grid. Each ore is drawn as a faceted rock sample with its lithology symbol.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_ores = get_posts(
	array(
		'post_type'        => 'gemr_ore',
		'post_status'      => 'publish',
		'posts_per_page'   => $a['count'] > 0 ? $a['count'] : 100,
		'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'    => true,
		'suppress_filters' => false,
	)
);
if ( ! $gemr_ores ) {
	return;
}
echo '<div class="gemr-grid gemr-ore-grid">';
foreach ( $gemr_ores as $gemr_ore ) {
	printf(
		'<a class="gemr-ore-tile" href="%s">%s<span>%s</span></a>',
		esc_url( get_permalink( $gemr_ore ) ),
		gemr_core_rock_svg( $gemr_ore->ID, 60 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built from whitelisted values.
		esc_html( get_the_title( $gemr_ore ) )
	);
}
echo '</div>';
