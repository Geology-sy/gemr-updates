<?php
/**
 * Section: latest news. Prints nothing when there are no posts.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_args = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => max( 1, $a['count'] ),
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
	'suppress_filters'    => false,
);
if ( '' !== $a['category'] ) {
	$gemr_args['cat'] = absint( $a['category'] );
}
if ( ! empty( $context['taxonomy'] ) && ! empty( $context['term'] ) ) {
	$gemr_args['tax_query'] = array(
		array(
			'taxonomy' => sanitize_key( $context['taxonomy'] ),
			'field'    => 'term_id',
			'terms'    => absint( $context['term'] ),
		),
	);
}
$gemr_posts = get_posts( $gemr_args );
if ( ! $gemr_posts ) {
	return;
}

$gemr_badge = static function ( $post_id ) {
	$cats = get_the_category( $post_id );
	return $cats ? '<span class="gemr-badge">' . esc_html( $cats[0]->name ) . '</span>' : '';
};

if ( $a['filters'] ) {
	$gemr_cats = get_categories( array( 'hide_empty' => true ) );
	if ( count( $gemr_cats ) > 1 ) {
		$gemr_all = get_post_type_archive_link( 'post' );
		echo '<nav class="gemr-chips" aria-label="' . esc_attr__( 'تصنيفات الأخبار', 'gemr-core' ) . '">';
		if ( $gemr_all ) {
			echo '<a class="gemr-chip is-current" href="' . esc_url( $gemr_all ) . '">' . esc_html__( 'الكل', 'gemr-core' ) . '</a>';
		}
		foreach ( $gemr_cats as $gemr_cat ) {
			echo '<a class="gemr-chip" href="' . esc_url( get_category_link( $gemr_cat ) ) . '">' . esc_html( $gemr_cat->name ) . '</a>';
		}
		echo '</nav>';
	}
}

$gemr_featured = $a['featured'] && count( $gemr_posts ) > 1 ? array_shift( $gemr_posts ) : null;
echo '<div class="gemr-news' . ( $gemr_featured ? ' has-featured' : '' ) . '">';

if ( $gemr_featured ) {
	echo '<a class="gemr-news-featured" href="' . esc_url( get_permalink( $gemr_featured ) ) . '">';
	if ( $a['images'] && has_post_thumbnail( $gemr_featured ) ) {
		echo '<span class="gemr-frame">' . get_the_post_thumbnail( $gemr_featured, 'gemr-wide', array( 'loading' => 'lazy', 'decoding' => 'async' ) ) . '</span>';
	}
	echo '<span class="gemr-meta">' . $gemr_badge( $gemr_featured->ID ) . '<time datetime="' . esc_attr( get_the_date( 'c', $gemr_featured ) ) . '">' . esc_html( gemr_core_post_date( $gemr_featured ) ) . '</time></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<h3 class="gemr-news-title is-lg">' . esc_html( get_the_title( $gemr_featured ) ) . '</h3>';
	echo '</a>';
}

echo '<div class="gemr-news-list">';
foreach ( $gemr_posts as $gemr_post ) {
	echo '<a class="gemr-news-item" href="' . esc_url( get_permalink( $gemr_post ) ) . '">';
	if ( $a['images'] && has_post_thumbnail( $gemr_post ) ) {
		echo '<span class="gemr-frame is-sm">' . get_the_post_thumbnail( $gemr_post, 'gemr-thumb', array( 'loading' => 'lazy', 'decoding' => 'async' ) ) . '</span>';
	}
	echo '<span class="gemr-news-body"><span class="gemr-meta">' . $gemr_badge( $gemr_post->ID ) . '<time datetime="' . esc_attr( get_the_date( 'c', $gemr_post ) ) . '">' . esc_html( gemr_core_post_date( $gemr_post ) ) . '</time></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<span class="gemr-news-title">' . esc_html( get_the_title( $gemr_post ) ) . '</span></span>';
	echo '</a>';
}
echo '</div></div>';
