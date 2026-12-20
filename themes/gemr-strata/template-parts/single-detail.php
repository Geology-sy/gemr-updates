<?php
/**
 * Generic detail layout for tenders, notices, laws, publications, opportunities and services.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

$gemr_id     = get_the_ID();
$gemr_type   = get_post_type();
$gemr_object = get_post_type_object( $gemr_type );
$gemr_extra  = array();

if ( 'gemr_tender' === $gemr_type && function_exists( 'gemr_core_tender_status' ) ) {
	$gemr_state = gemr_core_tender_status( $gemr_id );
	if ( '' !== $gemr_state['label'] ) {
		$gemr_badge   = function_exists( 'gemr_core_tender_closing_badge' ) ? gemr_core_tender_closing_badge( $gemr_id ) : '';
		$gemr_extra[] = array( __( 'الحالة', 'gemr-strata' ), '<span class="gemr-status is-' . esc_attr( $gemr_state['key'] ) . '">' . esc_html( $gemr_state['label'] ) . '</span>' . ( '' !== $gemr_badge ? ' ' . $gemr_badge : '' ) );
	}
	$gemr_extra[] = array( __( 'تاريخ النشر', 'gemr-strata' ), esc_html( get_the_date( 'j F Y' ) ) );
}
if ( 'gemr_notice' === $gemr_type ) {
	$gemr_extra[] = array( __( 'تاريخ النشر', 'gemr-strata' ), esc_html( get_the_date( 'j F Y' ) ) );
}
$gemr_tax_rows = array(
	'gemr_law_type'    => __( 'النوع', 'gemr-strata' ),
	'gemr_pub_type'    => __( 'النوع', 'gemr-strata' ),
	'gemr_ore_term'    => __( 'الخام', 'gemr-strata' ),
	'gemr_governorate' => __( 'المحافظة', 'gemr-strata' ),
);
foreach ( $gemr_tax_rows as $gemr_tax => $gemr_label ) {
	if ( ! is_object_in_taxonomy( $gemr_type, $gemr_tax ) ) {
		continue;
	}
	$gemr_terms = get_the_terms( $gemr_id, $gemr_tax );
	if ( ! $gemr_terms || is_wp_error( $gemr_terms ) ) {
		continue;
	}
	$gemr_names = array();
	foreach ( $gemr_terms as $gemr_term ) {
		$gemr_linked = 'gemr_ore_term' === $gemr_tax && function_exists( 'gemr_core_post_of_term' ) ? gemr_core_post_of_term( $gemr_term->term_id ) : 0;
		$gemr_names[] = $gemr_linked
			? '<a href="' . esc_url( get_permalink( $gemr_linked ) ) . '">' . esc_html( $gemr_term->name ) . '</a>'
			: esc_html( $gemr_term->name );
	}
	$gemr_extra[] = array( $gemr_label, implode( __( '، ', 'gemr-strata' ), $gemr_names ) );
}

$gemr_sections = gemr_strata_sections();
$gemr_files    = gemr_strata_files( $gemr_id );
$gemr_service  = 'gemr_service' === $gemr_type && function_exists( 'gemr_core_get' ) ? (string) gemr_core_get( $gemr_id, 'gemr_link' ) : '';
$gemr_others   = get_posts(
	array(
		'post_type'        => $gemr_type,
		'posts_per_page'   => 5,
		'post__not_in'     => array( $gemr_id ),
		'no_found_rows'    => true,
		'suppress_filters' => false,
	)
);

gemr_strata_page_head(
	array(
		'title'  => get_the_title(),
		'kicker' => $gemr_object ? $gemr_object->labels->singular_name : '',
		'lead'   => has_excerpt() ? get_the_excerpt() : '',
		'facts'  => gemr_strata_facts( $gemr_id, $gemr_extra ),
	)
);
gemr_strata_toc( $gemr_sections['toc'] );
?>
<div class="gemr-container gemr-layout">
	<article class="gemr-layout-main">
		<?php if ( gemr_strata_has_content( $gemr_sections['html'] ) ) : ?>
			<div class="gemr-prose"><?php echo $gemr_sections['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- post content through the_content filters. ?></div>
		<?php endif; ?>
		<?php if ( '' !== $gemr_service ) : ?>
			<div class="gemr-actions"><a class="gemr-btn" href="<?php echo esc_url( $gemr_service ); ?>"><?php esc_html_e( 'ابدأ الخدمة إلكترونياً', 'gemr-strata' ); ?></a></div>
		<?php endif; ?>
		<?php if ( '' !== $gemr_files ) : ?>
			<section>
				<h2 class="gemr-block-title"><?php esc_html_e( 'ملفات للتحميل', 'gemr-strata' ); ?></h2>
				<?php echo $gemr_files; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by gemr_strata_files(). ?>
			</section>
		<?php endif; ?>
		<?php gemr_strata_share(); ?>
	</article>
	<?php if ( $gemr_others && $gemr_object ) : ?>
		<aside class="gemr-layout-aside">
			<div class="gemr-aside-box">
				<h2><?php echo esc_html( $gemr_object->labels->name ); ?></h2>
				<?php foreach ( $gemr_others as $gemr_item ) : ?>
					<a href="<?php echo esc_url( get_permalink( $gemr_item ) ); ?>"><?php echo esc_html( get_the_title( $gemr_item ) ); ?></a>
				<?php endforeach; ?>
				<a href="<?php echo esc_url( (string) get_post_type_archive_link( $gemr_type ) ); ?>"><?php esc_html_e( 'عرض الكل', 'gemr-strata' ); ?></a>
			</div>
		</aside>
	<?php endif; ?>
</div>
