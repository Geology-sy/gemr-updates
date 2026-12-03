<?php
/**
 * Ore page: sample and facts, in-page navigation, content sections, distribution map,
 * related opportunities and news, downloads.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) {
	the_post();
	$gemr_id       = get_the_ID();
	$gemr_has_core = gemr_strata_has_core();
	$gemr_latin    = $gemr_has_core ? trim( (string) gemr_core_get( $gemr_id, 'gemr_latin' ) ) : '';
	$gemr_term     = $gemr_has_core ? gemr_core_term_of_post( $gemr_id ) : 0;
	$gemr_context  = $gemr_term ? array( 'taxonomy' => 'gemr_ore_term', 'term' => $gemr_term ) : array();
	$gemr_sections = gemr_strata_sections();
	$gemr_files    = gemr_strata_files( $gemr_id );
	$gemr_unit     = $gemr_has_core ? gemr_core_tr_id( (int) gemr_core_get( $gemr_id, 'gemr_unit' ), 'gemr_unit' ) : 0;

	$gemr_map   = $gemr_has_core ? gemr_core_block( 'map', array( 'spacing' => 'none', 'title' => __( 'مواقع الانتشار', 'gemr-strata' ) ), array( 'ore' => $gemr_id ) ) : '';
	$gemr_opps  = $gemr_context ? gemr_core_block( 'opportunities', array( 'spacing' => 'none', 'bg' => 'white', 'title' => __( 'فرص استثمارية لهذا الخام', 'gemr-strata' ), 'linkText' => __( 'كل الفرص', 'gemr-strata' ), 'linkUrl' => (string) get_post_type_archive_link( 'gemr_opportunity' ) ), $gemr_context ) : '';
	$gemr_news  = $gemr_context ? gemr_core_block( 'news', array( 'spacing' => 'none', 'title' => __( 'أخبار ودراسات عن هذا الخام', 'gemr-strata' ), 'featured' => false, 'filters' => false, 'images' => false, 'count' => 4 ), $gemr_context ) : '';
	$gemr_extra = array();
	if ( '' !== $gemr_map ) {
		$gemr_extra['gemr-sites'] = __( 'مواقع الانتشار', 'gemr-strata' );
	}
	if ( '' !== $gemr_opps ) {
		$gemr_extra['gemr-invest'] = __( 'الاستثمار', 'gemr-strata' );
	}
	if ( '' !== $gemr_news ) {
		$gemr_extra['gemr-news'] = __( 'أخبار ودراسات', 'gemr-strata' );
	}
	$gemr_others = get_posts(
		array(
			'post_type'        => 'gemr_ore',
			'posts_per_page'   => 4,
			'post__not_in'     => array( $gemr_id ),
			'orderby'          => 'rand',
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);

	gemr_strata_page_head(
		array(
			'title'  => get_the_title(),
			'kicker' => __( 'دليل الخامات', 'gemr-strata' ),
			'latin'  => $gemr_latin,
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'visual' => $gemr_has_core ? '<span class="gemr-ore-head">' . gemr_core_rock_svg( $gemr_id, 140 ) . '</span>' : '',
			'facts'  => gemr_strata_facts( $gemr_id, array( array( __( 'المحافظات', 'gemr-strata' ), gemr_strata_term_links( $gemr_id, 'gemr_governorate' ) ) ) ),
		)
	);
	gemr_strata_toc( $gemr_sections['toc'], $gemr_extra );
	?>
	<div class="gemr-container gemr-layout">
		<article class="gemr-layout-main">
			<?php if ( gemr_strata_has_content( $gemr_sections['html'] ) ) : ?>
				<div class="gemr-prose"><?php echo $gemr_sections['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- post content through the_content filters. ?></div>
			<?php endif; ?>
			<?php if ( '' !== $gemr_map ) : ?>
				<div id="gemr-sites" class="gemr-inner"><?php echo $gemr_map; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in section template. ?></div>
			<?php endif; ?>
			<?php if ( '' !== $gemr_opps ) : ?>
				<div id="gemr-invest" class="gemr-inner"><?php echo $gemr_opps; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in section template. ?></div>
			<?php endif; ?>
			<?php if ( '' !== $gemr_news ) : ?>
				<div id="gemr-news" class="gemr-inner"><?php echo $gemr_news; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in section template. ?></div>
			<?php endif; ?>
		</article>
		<aside class="gemr-layout-aside">
			<?php if ( '' !== $gemr_files ) : ?>
				<div class="gemr-aside-box">
					<h2><?php esc_html_e( 'تحميل', 'gemr-strata' ); ?></h2>
					<?php echo $gemr_files; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by gemr_strata_files(). ?>
				</div>
			<?php endif; ?>
			<?php if ( $gemr_unit && 'publish' === get_post_status( $gemr_unit ) ) : ?>
				<div class="gemr-aside-box">
					<h2><?php esc_html_e( 'الجهة المختصة', 'gemr-strata' ); ?></h2>
					<a href="<?php echo esc_url( get_permalink( $gemr_unit ) ); ?>"><?php echo esc_html( get_the_title( $gemr_unit ) ); ?></a>
				</div>
			<?php endif; ?>
			<?php if ( $gemr_others ) : ?>
				<div class="gemr-aside-box">
					<h2><?php esc_html_e( 'خامات أخرى', 'gemr-strata' ); ?></h2>
					<?php foreach ( $gemr_others as $gemr_other ) : ?>
						<a class="gemr-ore-tile" href="<?php echo esc_url( get_permalink( $gemr_other ) ); ?>"><?php echo $gemr_has_core ? gemr_core_rock_svg( $gemr_other->ID, 44 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG from whitelisted values. ?><span><?php echo esc_html( get_the_title( $gemr_other ) ); ?></span></a>
					<?php endforeach; ?>
					<a href="<?php echo esc_url( (string) get_post_type_archive_link( 'gemr_ore' ) ); ?>"><?php esc_html_e( 'دليل الخامات كاملاً', 'gemr-strata' ); ?></a>
				</div>
			<?php endif; ?>
		</aside>
	</div>
	<?php
}

get_footer();
