<?php
/**
 * Section: tenders and official notices, side by side. A list with no items is not drawn.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_count = max( 1, $a['count'] );
$gemr_out   = '';

if ( $a['showTenders'] ) {
	$gemr_tenders = get_posts(
		array(
			'post_type'        => 'gemr_tender',
			'post_status'      => 'publish',
			'posts_per_page'   => $gemr_count,
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);
	if ( $gemr_tenders ) {
		$gemr_out .= '<div class="gemr-box"><div class="gemr-box-head"><h2>' . esc_html__( 'المناقصات وطلبات العروض', 'gemr-core' ) . '</h2>';
		$gemr_out .= '<a href="' . esc_url( (string) get_post_type_archive_link( 'gemr_tender' ) ) . '">' . esc_html__( 'الكل', 'gemr-core' ) . '</a></div>';
		foreach ( $gemr_tenders as $gemr_tender ) {
			$gemr_status = gemr_core_tender_status( $gemr_tender->ID );
			$gemr_close  = gemr_core_format_date( (string) gemr_core_get( $gemr_tender->ID, 'gemr_close_date' ) );
			$gemr_out   .= '<a class="gemr-box-item" href="' . esc_url( get_permalink( $gemr_tender ) ) . '">';
			if ( '' !== $gemr_status['label'] ) {
				$gemr_out .= '<span class="gemr-status is-' . esc_attr( $gemr_status['key'] ) . '">' . esc_html( $gemr_status['label'] ) . '</span>';
			}
			$gemr_out .= '<span class="gemr-box-title">' . esc_html( get_the_title( $gemr_tender ) ) . '</span>';
			$gemr_line = __( 'نُشر:', 'gemr-core' ) . ' ' . gemr_core_post_date( $gemr_tender );
			if ( '' !== $gemr_close ) {
				$gemr_line .= ' · ' . __( 'يُغلق:', 'gemr-core' ) . ' ' . $gemr_close;
			}
			$gemr_out .= '<span class="gemr-line">' . esc_html( $gemr_line ) . '</span>' . gemr_core_tender_closing_badge( $gemr_tender->ID ) . '</a>';
		}
		$gemr_out .= '</div>';
	}
}

if ( $a['showNotices'] ) {
	$gemr_notices = get_posts(
		array(
			'post_type'        => 'gemr_notice',
			'post_status'      => 'publish',
			'posts_per_page'   => $gemr_count,
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_query'       => gemr_core_active_notice_meta_query(),
		)
	);
	if ( $gemr_notices ) {
		$gemr_out .= '<div class="gemr-box"><div class="gemr-box-head"><h2>' . esc_html__( 'الإعلانات الرسمية', 'gemr-core' ) . '</h2>';
		$gemr_out .= '<a href="' . esc_url( (string) get_post_type_archive_link( 'gemr_notice' ) ) . '">' . esc_html__( 'الكل', 'gemr-core' ) . '</a></div>';
		foreach ( $gemr_notices as $gemr_notice ) {
			$gemr_out .= '<a class="gemr-box-item" href="' . esc_url( get_permalink( $gemr_notice ) ) . '">';
			$gemr_out .= '<span class="gemr-box-title">' . esc_html( get_the_title( $gemr_notice ) ) . '</span>';
			$gemr_out .= '<span class="gemr-line">' . esc_html( gemr_core_post_date( $gemr_notice ) ) . '</span></a>';
		}
		$gemr_out .= '</div>';
	}
}

if ( '' === $gemr_out ) {
	return;
}
echo '<div class="gemr-grid gemr-box-grid">' . $gemr_out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
