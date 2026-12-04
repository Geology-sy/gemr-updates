<?php
/**
 * Ore page: sample and facts, in-page navigation, content sections, distribution map,
 * related opportunities and news, downloads. Order of the parts: Settings > Page parts.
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

	$gemr_main  = gemr_strata_layout( 'ore', 'main' ); // Order, visibility and headings: Settings > Page parts.
	$gemr_aside = gemr_strata_layout( 'ore', 'aside' );
	$gemr_html  = array();
	if ( isset( $gemr_main['map'] ) && $gemr_has_core ) {
		$gemr_html['map'] = gemr_core_block( 'map', array( 'spacing' => 'none', 'title' => $gemr_main['map']['heading'] ), array( 'ore' => $gemr_id ) );
	}
	if ( isset( $gemr_main['opportunities'] ) && $gemr_context ) {
		$gemr_html['opportunities'] = gemr_core_block( 'opportunities', array( 'spacing' => 'none', 'bg' => 'white', 'title' => $gemr_main['opportunities']['heading'], 'linkText' => __( 'كل الفرص', 'gemr-strata' ), 'linkUrl' => (string) get_post_type_archive_link( 'gemr_opportunity' ) ), $gemr_context );
	}
	if ( isset( $gemr_main['news'] ) && $gemr_context ) {
		$gemr_html['news'] = gemr_core_block( 'news', array( 'spacing' => 'none', 'title' => $gemr_main['news']['heading'], 'featured' => false, 'filters' => false, 'images' => false, 'count' => 4 ), $gemr_context );
	}
	// In-page navigation follows the order of the page: short names unless a heading was written.
	$gemr_ids   = array(
		'map'           => 'gemr-sites',
		'opportunities' => 'gemr-invest',
		'news'          => 'gemr-news',
	);
	$gemr_short = array(
		'map'           => __( 'مواقع الانتشار', 'gemr-strata' ),
		'opportunities' => __( 'الاستثمار', 'gemr-strata' ),
		'news'          => __( 'أخبار ودراسات', 'gemr-strata' ),
	);
	$gemr_toc   = array();
	foreach ( $gemr_main as $gemr_key => $gemr_part ) {
		if ( 'content' === $gemr_key ) {
			$gemr_toc = array_merge( $gemr_toc, (array) $gemr_sections['toc'] );
		} elseif ( '' !== ( $gemr_html[ $gemr_key ] ?? '' ) ) {
			$gemr_toc[] = array(
				'id'    => $gemr_ids[ $gemr_key ],
				'title' => $gemr_part['custom'] ? $gemr_part['heading'] : $gemr_short[ $gemr_key ],
			);
		}
	}
	$gemr_others = isset( $gemr_aside['others'] ) ? get_posts(
		array(
			'post_type'        => 'gemr_ore',
			'posts_per_page'   => 4,
			'post__not_in'     => array( $gemr_id ),
			'orderby'          => 'rand',
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	) : array();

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
	gemr_strata_toc( $gemr_toc );
	?>
	<div class="gemr-container gemr-layout">
		<article class="gemr-layout-main">
			<?php
			foreach ( array_keys( $gemr_main ) as $gemr_key ) {
				if ( 'content' === $gemr_key ) {
					if ( gemr_strata_has_content( $gemr_sections['html'] ) ) {
						echo '<div class="gemr-prose">' . $gemr_sections['html'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- post content through the_content filters.
					}
				} elseif ( '' !== ( $gemr_html[ $gemr_key ] ?? '' ) ) {
					echo '<div id="' . esc_attr( $gemr_ids[ $gemr_key ] ) . '" class="gemr-inner">' . $gemr_html[ $gemr_key ] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in section templates.
				}
			}
			gemr_strata_share();
			?>
		</article>
		<aside class="gemr-layout-aside">
			<?php
			foreach ( $gemr_aside as $gemr_key => $gemr_part ) {
				$gemr_box = '';
				if ( 'files' === $gemr_key ) {
					$gemr_box = $gemr_files;
				} elseif ( 'unit' === $gemr_key && $gemr_unit && 'publish' === get_post_status( $gemr_unit ) ) {
					$gemr_box = '<a href="' . esc_url( get_permalink( $gemr_unit ) ) . '">' . esc_html( get_the_title( $gemr_unit ) ) . '</a>';
				} elseif ( 'others' === $gemr_key && $gemr_others ) {
					foreach ( $gemr_others as $gemr_other ) {
						$gemr_box .= '<a class="gemr-ore-tile" href="' . esc_url( get_permalink( $gemr_other ) ) . '">' . ( $gemr_has_core ? gemr_core_rock_svg( $gemr_other->ID, 44 ) : '' ) . '<span>' . esc_html( get_the_title( $gemr_other ) ) . '</span></a>';
					}
					$gemr_box .= '<a href="' . esc_url( (string) get_post_type_archive_link( 'gemr_ore' ) ) . '">' . esc_html__( 'دليل الخامات كاملاً', 'gemr-strata' ) . '</a>';
				}
				if ( '' !== $gemr_box ) {
					echo '<div class="gemr-aside-box">' . ( '' !== $gemr_part['heading'] ? '<h2>' . esc_html( $gemr_part['heading'] ) . '</h2>' : '' ) . $gemr_box . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above; files built by gemr_strata_files().
				}
			}
			?>
		</aside>
	</div>
	<?php
}

get_footer();
