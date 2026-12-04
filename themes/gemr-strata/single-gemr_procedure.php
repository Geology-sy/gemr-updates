<?php
/**
 * Procedure page: facts, required documents, numbered steps, fees, forms, FAQ.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) {
	the_post();
	$gemr_id       = get_the_ID();
	$gemr_has_core = gemr_strata_has_core();
	$gemr_sections = gemr_strata_sections();
	$gemr_files    = gemr_strata_files( $gemr_id );
	$gemr_where    = $gemr_has_core ? trim( (string) gemr_core_get( $gemr_id, 'gemr_where' ) ) : '';
	$gemr_unit     = $gemr_has_core ? gemr_core_tr_id( (int) gemr_core_get( $gemr_id, 'gemr_unit' ), 'gemr_unit' ) : 0;
	$gemr_laws     = $gemr_has_core ? array_filter( array_map( 'absint', (array) gemr_core_get( $gemr_id, 'gemr_legal_basis' ) ) ) : array();
	$gemr_others   = get_posts(
		array(
			'post_type'        => 'gemr_procedure',
			'posts_per_page'   => 10,
			'post__not_in'     => array( $gemr_id ),
			'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);

	gemr_strata_page_head(
		array(
			'title'  => get_the_title(),
			'kicker' => __( 'دليل الإجراءات', 'gemr-strata' ),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'facts'  => gemr_strata_facts( $gemr_id ),
		)
	);
	gemr_strata_toc( $gemr_sections['toc'], '' !== $gemr_files ? array( 'gemr-forms' => __( 'النماذج', 'gemr-strata' ) ) : array() );
	?>
	<div class="gemr-container gemr-layout">
		<article class="gemr-layout-main">
			<?php if ( gemr_strata_has_content( $gemr_sections['html'] ) ) : ?>
				<div class="gemr-prose"><?php echo $gemr_sections['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- post content through the_content filters. ?></div>
			<?php endif; ?>
			<?php if ( '' !== $gemr_files ) : ?>
				<section id="gemr-forms">
					<h2 class="gemr-block-title"><?php esc_html_e( 'النماذج', 'gemr-strata' ); ?></h2>
					<?php echo $gemr_files; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by gemr_strata_files(). ?>
				</section>
			<?php endif; ?>
			<?php gemr_strata_share(); ?>
		</article>
		<aside class="gemr-layout-aside">
			<?php if ( '' !== $gemr_where ) : ?>
				<div class="gemr-aside-box is-dark">
					<h2><?php esc_html_e( 'مكان التقديم', 'gemr-strata' ); ?></h2>
					<span><?php echo esc_html( $gemr_where ); ?></span>
					<a href="<?php echo esc_url( (string) get_post_type_archive_link( 'gemr_unit' ) ); ?>"><?php esc_html_e( 'المديريات والفروع', 'gemr-strata' ); ?></a>
				</div>
			<?php endif; ?>
			<?php if ( $gemr_laws ) : ?>
				<div class="gemr-aside-box">
					<h2><?php esc_html_e( 'الأساس القانوني', 'gemr-strata' ); ?></h2>
					<?php foreach ( $gemr_laws as $gemr_law ) : ?>
						<?php if ( 'publish' === get_post_status( $gemr_law ) ) : ?>
							<a href="<?php echo esc_url( get_permalink( $gemr_law ) ); ?>"><?php echo esc_html( get_the_title( $gemr_law ) ); ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $gemr_others ) : ?>
				<div class="gemr-aside-box">
					<h2><?php esc_html_e( 'إجراءات أخرى', 'gemr-strata' ); ?></h2>
					<?php foreach ( $gemr_others as $gemr_other ) : ?>
						<a href="<?php echo esc_url( get_permalink( $gemr_other ) ); ?>"><?php echo esc_html( get_the_title( $gemr_other ) ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $gemr_unit && 'publish' === get_post_status( $gemr_unit ) ) : ?>
				<div class="gemr-aside-box">
					<h2><?php esc_html_e( 'للاستفسار', 'gemr-strata' ); ?></h2>
					<a href="<?php echo esc_url( get_permalink( $gemr_unit ) ); ?>"><?php echo esc_html( get_the_title( $gemr_unit ) ); ?></a>
					<?php
					$gemr_phone = trim( (string) gemr_core_get( $gemr_unit, 'gemr_phone' ) );
					if ( '' !== $gemr_phone ) {
						printf( '<a href="tel:%s" dir="ltr">%s</a>', esc_attr( preg_replace( '/[^0-9+]/', '', $gemr_phone ) ), esc_html( $gemr_phone ) );
					}
					?>
				</div>
			<?php endif; ?>
		</aside>
	</div>
	<?php
}

get_footer();
