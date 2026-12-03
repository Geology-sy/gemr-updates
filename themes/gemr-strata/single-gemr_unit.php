<?php
/**
 * Directorate, branch or affiliated company: contact card, tasks, departments, services, news.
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
	$gemr_kind     = $gemr_has_core ? (string) gemr_core_get( $gemr_id, 'gemr_unit_kind' ) : '';
	$gemr_kinds    = $gemr_has_core ? gemr_core_fields()['gemr_unit']['gemr_unit_kind']['options'] : array();
	$gemr_term     = $gemr_has_core ? gemr_core_term_of_post( $gemr_id ) : 0;
	$gemr_context  = $gemr_term ? array( 'taxonomy' => 'gemr_unit_term', 'term' => $gemr_term ) : array();
	$gemr_title_x  = $gemr_has_core ? trim( (string) gemr_core_get( $gemr_id, 'gemr_head_title' ) ) : '';

	$gemr_children = $gemr_has_core ? gemr_core_block( 'units', array( 'spacing' => 'none', 'title' => __( 'الدوائر', 'gemr-strata' ), 'cols' => '2' ), array( 'parent' => $gemr_id ) ) : '';
	$gemr_news     = $gemr_context ? gemr_core_block( 'news', array( 'spacing' => 'none', 'title' => __( 'أخبار الجهة', 'gemr-strata' ), 'featured' => false, 'filters' => false, 'images' => false, 'count' => 4 ), $gemr_context ) : '';
	$gemr_services = $gemr_context ? get_posts(
		array(
			'post_type'        => 'gemr_service',
			'posts_per_page'   => 10,
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'tax_query'        => array(
				array(
					'taxonomy' => 'gemr_unit_term',
					'field'    => 'term_id',
					'terms'    => $gemr_term,
				),
			),
		)
	) : array();
	$gemr_siblings = '' !== $gemr_kind ? get_posts(
		array(
			'post_type'        => 'gemr_unit',
			'posts_per_page'   => 30,
			'meta_key'         => 'gemr_unit_kind',
			'meta_value'       => $gemr_kind,
			'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	) : array();

	gemr_strata_page_head(
		array(
			'title'  => get_the_title(),
			'kicker' => $gemr_kinds[ $gemr_kind ] ?? __( 'الهيكل التنظيمي', 'gemr-strata' ),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'facts'  => gemr_strata_facts( $gemr_id, '' !== $gemr_title_x ? array( array( __( 'الصفة', 'gemr-strata' ), esc_html( $gemr_title_x ) ) ) : array() ),
		)
	);
	?>
	<div class="gemr-container gemr-layout">
		<article class="gemr-layout-main">
			<?php if ( gemr_strata_has_content( $gemr_sections['html'] ) ) : ?>
				<div class="gemr-prose"><?php echo $gemr_sections['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- post content through the_content filters. ?></div>
			<?php endif; ?>
			<?php if ( '' !== $gemr_children ) : ?>
				<div class="gemr-inner"><?php echo $gemr_children; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in section template. ?></div>
			<?php endif; ?>
			<?php if ( $gemr_services ) : ?>
				<section>
					<h2 class="gemr-block-title"><?php esc_html_e( 'خدمات تقدّمها الجهة', 'gemr-strata' ); ?></h2>
					<div class="gemr-rows">
						<?php
						foreach ( $gemr_services as $gemr_service ) {
							gemr_strata_row( $gemr_service );
						}
						?>
					</div>
				</section>
			<?php endif; ?>
			<?php if ( '' !== $gemr_news ) : ?>
				<div class="gemr-inner"><?php echo $gemr_news; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in section template. ?></div>
			<?php endif; ?>
		</article>
		<aside class="gemr-layout-aside">
			<?php if ( count( $gemr_siblings ) > 1 ) : ?>
				<div class="gemr-aside-box">
					<h2><?php echo esc_html( $gemr_kinds[ $gemr_kind ] ?? '' ); ?></h2>
					<?php foreach ( $gemr_siblings as $gemr_sibling ) : ?>
						<?php if ( (int) $gemr_sibling->ID === (int) $gemr_id ) : ?>
							<span class="is-current" aria-current="page"><?php echo esc_html( get_the_title( $gemr_sibling ) ); ?></span>
						<?php else : ?>
							<a href="<?php echo esc_url( get_permalink( $gemr_sibling ) ); ?>"><?php echo esc_html( get_the_title( $gemr_sibling ) ); ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="gemr-aside-box">
				<h2><?php esc_html_e( 'الهيكل التنظيمي', 'gemr-strata' ); ?></h2>
				<a href="<?php echo esc_url( (string) get_post_type_archive_link( 'gemr_unit' ) ); ?>"><?php esc_html_e( 'كل المديريات والفروع', 'gemr-strata' ); ?></a>
			</div>
		</aside>
	</div>
	<?php
}

get_footer();
