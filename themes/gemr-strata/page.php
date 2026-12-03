<?php
/**
 * Pages. A page that opens with the hero section supplies its own heading; other pages get the standard head.
 * Pages built from sections run edge to edge; text pages use the reading column.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) {
	the_post();
	$gemr_has_hero     = has_block( 'gemr/hero' );
	$gemr_has_sections = false;
	foreach ( parse_blocks( get_the_content() ) as $gemr_block ) {
		if ( ! empty( $gemr_block['blockName'] ) && 0 === strpos( $gemr_block['blockName'], 'gemr/' ) ) {
			$gemr_has_sections = true;
			break;
		}
	}

	if ( ! $gemr_has_hero ) {
		gemr_strata_page_head(
			array(
				'title' => get_the_title(),
				'lead'  => has_excerpt() ? get_the_excerpt() : '',
			)
		);
	}

	if ( $gemr_has_sections ) {
		the_content();
	} else {
		echo '<div class="gemr-container gemr-layout"><div class="gemr-layout-main"><div class="gemr-prose">';
		the_content();
		echo '</div></div></div>';
	}
}

get_footer();
