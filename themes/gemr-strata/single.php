<?php
/**
 * Single view. News posts get the article layout; every other type uses the generic detail layout
 * (facts card from its custom fields, content, files).
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) {
	the_post();
	if ( 'post' === get_post_type() ) {
		get_template_part( 'template-parts/single', 'article' );
	} else {
		get_template_part( 'template-parts/single', 'detail' );
	}
}

get_footer();
