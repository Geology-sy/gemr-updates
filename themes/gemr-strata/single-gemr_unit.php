<?php
/**
 * Directorate, branch or affiliated company: contact card, tasks, its departments and sections, units under it,
 * services, news; a branch also shows its governorate.
 * Order of the parts: Settings > Page parts.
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

	$gemr_main     = gemr_strata_layout( 'unit', 'main' ); // Order, visibility and headings: Settings > Page parts.
	$gemr_aside    = gemr_strata_layout( 'unit', 'aside' );
	$gemr_titles   = function_exists( 'gemr_core_unit_kind_titles' ) ? gemr_core_unit_kind_titles() : array();
	$gemr_html     = array();

	if ( isset( $gemr_main['children'] ) && $gemr_has_core ) {
		$gemr_heading = $gemr_main['children']['heading'];
		if ( '' === $gemr_heading ) { // Automatic: the kind of the units under this one (departments, sections…).
			$gemr_child_kinds = array();
			foreach ( get_posts( array( 'post_type' => 'gemr_unit', 'post_parent' => $gemr_id, 'posts_per_page' => 100, 'fields' => 'ids', 'no_found_rows' => true, 'suppress_filters' => false ) ) as $gemr_child ) {
				$gemr_child_kinds[ (string) gemr_core_get( $gemr_child, 'gemr_unit_kind' ) ] = true;
			}
			$gemr_child_kind = 1 === count( $gemr_child_kinds ) ? (string) array_key_first( $gemr_child_kinds ) : '';
			$gemr_heading    = '' !== $gemr_child_kind && isset( $gemr_titles[ $gemr_child_kind ] ) ? $gemr_titles[ $gemr_child_kind ] : __( 'الجهات التابعة', 'gemr-strata' );
		}
		$gemr_html['children'] = gemr_core_block( 'units', array( 'spacing' => 'none', 'title' => $gemr_heading, 'cols' => '2' ), array( 'parent' => $gemr_id ) );
	}
	if ( isset( $gemr_main['tree'] ) && function_exists( 'gemr_core_structure_html' ) ) {
		$gemr_tree = gemr_core_structure_html( $gemr_id, 'is-wide' );
		if ( '' !== $gemr_tree ) {
			$gemr_html['tree'] = '<section id="structure" class="gemr-unit-tree">'
				. ( '' !== $gemr_main['tree']['heading'] ? '<h2 class="gemr-block-title">' . esc_html( $gemr_main['tree']['heading'] ) . '</h2>' : '' )
				. '<p class="gemr-org-totals">' . gemr_core_outline_summary( gemr_core_outline_parse( (string) gemr_core_get( $gemr_id, 'gemr_structure' ) ) ) . '</p>'
				. $gemr_tree . '</section>';
		}
	}
	if ( isset( $gemr_main['news'] ) && $gemr_context ) {
		$gemr_html['news'] = gemr_core_block( 'news', array( 'spacing' => 'none', 'title' => $gemr_main['news']['heading'], 'featured' => false, 'filters' => false, 'images' => false, 'count' => 4 ), $gemr_context );
	}
	if ( isset( $gemr_main['services'] ) && $gemr_context ) {
		$gemr_services = get_posts(
			array(
				'post_type'        => 'gemr_service',
				'posts_per_page'   => 10,
				'no_found_rows'    => true,
				'suppress_filters' => false,
				'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small set.
					array(
						'taxonomy' => 'gemr_unit_term',
						'field'    => 'term_id',
						'terms'    => $gemr_term,
					),
				),
			)
		);
		if ( $gemr_services ) {
			ob_start();
			echo '<section>';
			if ( '' !== $gemr_main['services']['heading'] ) {
				echo '<h2 class="gemr-block-title">' . esc_html( $gemr_main['services']['heading'] ) . '</h2>';
			}
			echo '<div class="gemr-rows">';
			foreach ( $gemr_services as $gemr_service ) {
				gemr_strata_row( $gemr_service );
			}
			echo '</div></section>';
			$gemr_html['services'] = (string) ob_get_clean();
		}
	}
	$gemr_siblings = isset( $gemr_aside['siblings'] ) && '' !== $gemr_kind ? get_posts(
		array(
			'post_type'        => 'gemr_unit',
			'posts_per_page'   => 30,
			'meta_key'         => 'gemr_unit_kind', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small set.
			'meta_value'       => $gemr_kind, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- small set.
			'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	) : array();

	gemr_strata_page_head(
		array(
			'title'  => get_the_title(),
			'kicker' => '' !== $gemr_kind && isset( $gemr_kinds[ $gemr_kind ] ) ? $gemr_kinds[ $gemr_kind ] : __( 'الهيكل التنظيمي', 'gemr-strata' ),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'facts'  => gemr_strata_facts( $gemr_id, '' !== $gemr_title_x ? array( array( __( 'الصفة', 'gemr-strata' ), esc_html( $gemr_title_x ) ) ) : array() ),
		)
	);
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
					echo in_array( $gemr_key, array( 'services', 'tree' ), true ) ? $gemr_html[ $gemr_key ] : '<div class="gemr-inner">' . $gemr_html[ $gemr_key ] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above and in section templates.
				}
			}
			gemr_strata_share();
			?>
		</article>
		<aside class="gemr-layout-aside">
			<?php
			foreach ( $gemr_aside as $gemr_key => $gemr_part ) {
				if ( 'governorate' === $gemr_key ) {
					echo gemr_strata_unit_governorate( $gemr_id, $gemr_part['heading'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
				} elseif ( 'siblings' === $gemr_key && count( $gemr_siblings ) > 1 ) {
					$gemr_heading = '' !== $gemr_part['heading'] ? $gemr_part['heading'] : ( $gemr_titles[ $gemr_kind ] ?? ( $gemr_kinds[ $gemr_kind ] ?? '' ) );
					echo '<div class="gemr-aside-box">' . ( '' !== $gemr_heading ? '<h2>' . esc_html( $gemr_heading ) . '</h2>' : '' );
					foreach ( $gemr_siblings as $gemr_sibling ) {
						if ( (int) $gemr_sibling->ID === (int) $gemr_id ) {
							echo '<span class="is-current" aria-current="page">' . esc_html( get_the_title( $gemr_sibling ) ) . '</span>';
						} else {
							echo '<a href="' . esc_url( get_permalink( $gemr_sibling ) ) . '">' . esc_html( get_the_title( $gemr_sibling ) ) . '</a>';
						}
					}
					echo '</div>';
				} elseif ( 'structure' === $gemr_key ) {
					$gemr_anchor = in_array( $gemr_kind, array( 'technical', 'admin', 'branch' ), true ) ? '#unit-' . rawurldecode( get_post_field( 'post_name', $gemr_id ) ) : '';
					echo '<div class="gemr-aside-box">' . ( '' !== $gemr_part['heading'] ? '<h2>' . esc_html( $gemr_part['heading'] ) . '</h2>' : '' ) . '<a href="' . esc_url( get_post_type_archive_link( 'gemr_unit' ) . $gemr_anchor ) . '">' . esc_html__( 'كل المديريات والفروع', 'gemr-strata' ) . '</a></div>';
				}
			}
			?>
		</aside>
	</div>
	<?php
}

get_footer();
