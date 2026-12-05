<?php
/**
 * Section: latest posts of the establishment's Facebook page (copied to the site every hour, see inc/facebook.php).
 * Prints nothing until the first posts are saved. Variables: $a (attributes), $class, $context.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_posts = function_exists( 'gemr_core_fb_posts' ) ? gemr_core_fb_posts( $a['count'] ) : array();
if ( ! $gemr_posts ) {
	return;
}

// The section head is built after this file from $a: an empty title and link take the defaults below.
if ( '' === trim( $a['title'] ) && '' === trim( $a['kicker'] ) ) {
	$a['title'] = __( 'من صفحتنا على فيسبوك', 'gemr-core' );
}
if ( '' === trim( $a['linkUrl'] ) ) {
	$a['linkUrl']  = gemr_core_fb_page_url();
	$a['linkText'] = '' !== trim( $a['linkText'] ) ? $a['linkText'] : __( 'تابعونا على فيسبوك', 'gemr-core' );
}

$gemr_new_tab = '<span class="screen-reader-text"> ' . esc_html__( '(يفتح فيسبوك في نافذة جديدة)', 'gemr-core' ) . '</span>';
echo '<div class="gemr-grid gemr-fb">';
foreach ( $gemr_posts as $gemr_post ) {
	$gemr_text = (string) $gemr_post['text'];
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $gemr_text ) > 420 ) {
		$gemr_text = rtrim( mb_substr( $gemr_text, 0, 400 ) ) . '…';
	}
	echo '<article class="gemr-fb-post">';
	if ( '' !== $gemr_post['image'] ) {
		// The picture repeats the link below, so it is skipped by keyboard and screen readers.
		echo '<a class="gemr-frame gemr-fb-media" href="' . esc_url( $gemr_post['url'] ) . '" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">';
		printf(
			'<img src="%s" alt="" width="%d" height="%d" loading="lazy" decoding="async">',
			esc_url( $gemr_post['image'] ),
			(int) $gemr_post['w'],
			(int) $gemr_post['h']
		);
		if ( $gemr_post['photos'] > 1 ) {
			echo '<span class="gemr-fb-count" dir="ltr">+' . esc_html( number_format_i18n( $gemr_post['photos'] - 1 ) ) . '</span>'; // More pictures in the post.
		}
		echo '</a>';
	}
	echo '<div class="gemr-fb-body">';
	if ( $gemr_post['time'] ) {
		echo '<time class="gemr-meta" datetime="' . esc_attr( wp_date( 'c', $gemr_post['time'] ) ) . '">' . esc_html( wp_date( 'j F Y', $gemr_post['time'] ) ) . '</time>';
	}
	if ( '' !== $gemr_text ) {
		echo '<p class="gemr-fb-text" dir="auto">' . nl2br( esc_html( $gemr_text ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped before nl2br.
	}
	echo '<a class="gemr-fb-link" href="' . esc_url( $gemr_post['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'المنشور كاملاً على فيسبوك', 'gemr-core' ) . $gemr_new_tab . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above.
	echo '</div></article>';
}
echo '</div>';
