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
if ( ! empty( $context['lang'] ) ) {
	$gemr_args['lang'] = sanitize_key( $context['lang'] ); // The category filter (REST) names the language.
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

// The look of the section (block setting "Look"): rock layers by default, title on the picture,
// sample labels, or the earlier list.
$gemr_style = in_array( $a['style'] ?? '', array( 'strata', 'overlay', 'samples', 'classic' ), true ) ? $a['style'] : 'strata';

$gemr_badge = static function ( $post_id ) {
	$cats = get_the_category( $post_id );
	return $cats ? '<span class="gemr-badge">' . esc_html( $cats[0]->name ) . '</span>' : '';
};

if ( $a['filters'] ) {
	$gemr_cats = get_categories( array( 'hide_empty' => true ) );
	if ( count( $gemr_cats ) > 1 ) {
		$gemr_all = get_post_type_archive_link( 'post' );
		// The chips stay links (new tab, no script); news.js swaps the list in place on a plain click.
		$gemr_live = array(
			'url'      => rest_url( 'gemr/v1/news' ),
			'count'    => (int) $a['count'],
			'featured' => $a['featured'] ? 1 : 0,
			'images'   => $a['images'] ? 1 : 0,
			'style'    => $gemr_style,
			'lang'     => function_exists( 'gemr_core_lang' ) ? (string) gemr_core_lang() : '',
			'empty'    => __( 'لا أخبار في هذا التصنيف بعد.', 'gemr-core' ),
			/* translators: %s: category name. */
			'shown'    => __( 'تُعرض أخبار: %s', 'gemr-core' ),
		);
		echo '<nav class="gemr-chips" aria-label="' . esc_attr__( 'تصنيفات الأخبار', 'gemr-core' ) . '" data-gemr-news="' . esc_attr( (string) wp_json_encode( $gemr_live ) ) . '">';
		if ( $gemr_all ) {
			echo '<a class="gemr-chip is-current" aria-current="true" data-cat="" href="' . esc_url( $gemr_all ) . '">' . esc_html__( 'الكل', 'gemr-core' ) . '</a>';
		}
		foreach ( $gemr_cats as $gemr_cat ) {
			echo '<a class="gemr-chip" data-cat="' . esc_attr( (string) $gemr_cat->term_id ) . '" href="' . esc_url( get_category_link( $gemr_cat ) ) . '">' . esc_html( $gemr_cat->name ) . '</a>';
		}
		echo '</nav>';
	}
}

// The newest news is shown large, also when it is the only one (a category with one news item).
$gemr_featured = $a['featured'] ? array_shift( $gemr_posts ) : null;
echo '<div class="gemr-news is-style-' . esc_attr( $gemr_style ) . ( $gemr_featured ? ' has-featured' : '' ) . ( $gemr_featured && ! $gemr_posts ? ' is-single' : '' ) . '">';

if ( $gemr_featured ) {
	echo '<a class="gemr-news-featured" href="' . esc_url( get_permalink( $gemr_featured ) ) . '">';
	if ( $a['images'] && has_post_thumbnail( $gemr_featured ) ) {
		echo '<span class="gemr-frame">' . get_the_post_thumbnail( $gemr_featured, 'gemr-wide', array( 'loading' => 'lazy', 'decoding' => 'async' ) ) . '</span>';
	}
	echo '<span class="gemr-news-featured-text"><span class="gemr-meta">' . $gemr_badge( $gemr_featured->ID ) . '<time datetime="' . esc_attr( get_the_date( 'c', $gemr_featured ) ) . '">' . esc_html( gemr_core_post_date( $gemr_featured ) ) . '</time></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<h3 class="gemr-news-title is-lg">' . esc_html( get_the_title( $gemr_featured ) ) . '</h3></span>';
	echo '</a>';
}

if ( ! $gemr_posts ) {
	echo '</div>';
	return;
}
echo '<div class="gemr-news-list">';
foreach ( $gemr_posts as $gemr_post ) {
	echo '<a class="gemr-news-item" href="' . esc_url( get_permalink( $gemr_post ) ) . '">';
	if ( $a['images'] && 'strata' !== $gemr_style && has_post_thumbnail( $gemr_post ) ) {
		// Sample labels show every picture at card size; the other looks a small thumbnail. Layers show none.
		$gemr_thumb = 'samples' === $gemr_style
			? get_the_post_thumbnail( $gemr_post, 'gemr-wide', array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 760px) 80vw, 300px' ) )
			: get_the_post_thumbnail( $gemr_post, 'gemr-thumb', array( 'loading' => 'lazy', 'decoding' => 'async' ) );
		echo '<span class="gemr-frame is-sm">' . $gemr_thumb . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '<span class="gemr-news-body"><span class="gemr-meta">' . $gemr_badge( $gemr_post->ID ) . '<time datetime="' . esc_attr( get_the_date( 'c', $gemr_post ) ) . '">' . esc_html( gemr_core_post_date( $gemr_post ) ) . '</time></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<span class="gemr-news-title">' . esc_html( get_the_title( $gemr_post ) ) . '</span></span>';
	echo '</a>';
}
echo '</div></div>';
