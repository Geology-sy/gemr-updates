<?php
/**
 * Archives of the custom types and of the shared taxonomies.
 * Ores show as a rock-sample grid with the governorate map; units as the organisational chart (offices, then
 * directorates and branches as two columns of layers, then the other kinds); everything else lists as rows.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();

$gemr_type  = is_post_type_archive() ? (string) get_query_var( 'post_type' ) : '';
$gemr_title = is_post_type_archive() ? post_type_archive_title( '', false ) : single_term_title( '', false );
$gemr_lead  = is_tax() ? wp_strip_all_tags( term_description() ) : '';
if ( '' === $gemr_lead && '' !== $gemr_type && function_exists( 'gemr_core_archive_seo' ) ) {
	$gemr_lead = gemr_core_archive_seo( $gemr_type )[1]; // One sentence on what the section holds (Interface phrases).
}

gemr_strata_page_head(
	array(
		'title' => (string) $gemr_title,
		'lead'  => $gemr_lead,
		// Suppliers can follow new tenders in a feed reader or an e-mail feed service.
		'links' => 'gemr_tender' === $gemr_type ? array( __( 'تابع المناقصات الجديدة (RSS)', 'gemr-strata' ) => get_post_type_archive_feed_link( 'gemr_tender' ) ) : array(),
	)
);

if ( 'gemr_ore' === $gemr_type ) {
	gemr_strata_block( 'ores', array( 'bg' => 'white', 'cols' => '4' ) );
	gemr_strata_block(
		'map',
		array(
			'bg'    => 'wheat',
			'title' => __( 'توزع الخامات حسب المحافظة', 'gemr-strata' ),
		)
	);
	if ( ! have_posts() ) {
		echo '<div class="gemr-container gemr-archive"><p class="gemr-empty">' . esc_html__( 'تُنشر صفحات الخامات بعد اعتمادها.', 'gemr-strata' ) . '</p></div>';
	}
	get_footer();
	return;
}

if ( 'gemr_opportunity' === $gemr_type && function_exists( 'gemr_core_fields' ) ) {
	gemr_strata_opportunities_archive();
	get_footer();
	return;
}

if ( 'gemr_unit' === $gemr_type ) {
	$gemr_groups = array(
		'technical' => __( 'المديريات الفنية', 'gemr-strata' ),
		'admin'     => __( 'المديريات الإدارية والمالية', 'gemr-strata' ),
		'office'    => __( 'المكاتب', 'gemr-strata' ),
		'branch'    => __( 'الفروع في المحافظات', 'gemr-strata' ),
		'company'   => __( 'الشركات التابعة', 'gemr-strata' ),
	);
	if ( function_exists( 'gemr_core_list_options' ) ) { // Order, names and added kinds from Settings > Lists.
		$gemr_named = array();
		foreach ( gemr_core_list_options( 'gemr_unit:gemr_unit_kind' ) as $gemr_kind => $gemr_label ) {
			$gemr_kind = (string) $gemr_kind;
			if ( '' === $gemr_kind || 'department' === $gemr_kind ) { // Departments are listed inside their directorate.
				continue;
			}
			$gemr_named[ $gemr_kind ] = isset( $gemr_groups[ $gemr_kind ] ) && ! gemr_core_list_renamed( 'gemr_unit:gemr_unit_kind', $gemr_kind ) ? $gemr_groups[ $gemr_kind ] : $gemr_label;
		}
		$gemr_groups = $gemr_named;
	}
	$gemr_alt = false;
	if ( function_exists( 'gemr_core_org_column' ) ) {
		/*
		 * The organisational chart: the offices of the general management on top, then the directorates and
		 * the branches as two columns of layers. Other kinds (companies, kinds added in Settings > Lists)
		 * follow as before.
		 */
		$gemr_cols = '';
		if ( isset( $gemr_groups['technical'] ) || isset( $gemr_groups['admin'] ) ) {
			$gemr_cols .= gemr_core_org_column( 'directorates', __( 'المديريات', 'gemr-strata' ) );
		}
		if ( isset( $gemr_groups['branch'] ) ) {
			$gemr_cols .= gemr_core_org_column( 'branches', $gemr_groups['branch'] );
		}
		$gemr_offices = isset( $gemr_groups['office'] ) ? gemr_core_units_of( array( 'office' ) ) : array();
		if ( '' !== $gemr_cols || $gemr_offices ) {
			echo '<section class="gemr-section is-bg-white gemr-org"><div class="gemr-container">';
			if ( '' !== $gemr_cols ) {
				echo '<p class="gemr-org-hint">' . esc_html__( 'افتح أي مديرية أو فرع لترى دوائره أو أقسامه وشعبه، والروابط إلى صفحته ومحافظته.', 'gemr-strata' ) . '</p>';
			}
			if ( $gemr_offices ) {
				echo '<div class="gemr-org-cap"><h2>' . esc_html__( 'مكاتب الإدارة العامة', 'gemr-strata' ) . '</h2><ul>';
				foreach ( $gemr_offices as $gemr_office ) {
					echo '<li><a href="' . esc_url( get_permalink( $gemr_office ) ) . '">' . esc_html( get_the_title( $gemr_office ) ) . '</a></li>';
				}
				echo '</ul></div>';
			}
			if ( '' !== $gemr_cols ) {
				echo '<div class="gemr-org-cols">' . $gemr_cols . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in gemr_core_org_column().
			}
			echo '</div></section>';
			$gemr_alt = true;
		}
		unset( $gemr_groups['technical'], $gemr_groups['admin'], $gemr_groups['branch'], $gemr_groups['office'] );
	}
	foreach ( $gemr_groups as $gemr_kind => $gemr_label ) {
		$gemr_html = gemr_strata_has_core() ? gemr_core_block(
			'units',
			array(
				'title' => $gemr_label,
				'kind'  => $gemr_kind,
				'bg'    => $gemr_alt ? 'wheat' : 'white',
			)
		) : '';
		if ( '' !== trim( (string) $gemr_html ) ) { // Empty kinds print nothing and keep the colours alternating.
			echo $gemr_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside section templates.
			$gemr_alt = ! $gemr_alt;
		}
	}
	get_footer();
	return;
}
?>
<div class="gemr-container gemr-archive">
	<?php if ( have_posts() ) : ?>
		<div class="gemr-rows">
			<?php
			while ( have_posts() ) {
				the_post();
				gemr_strata_row( get_post() );
			}
			?>
		</div>
		<?php gemr_strata_pagination(); ?>
	<?php else : ?>
		<p class="gemr-empty"><?php esc_html_e( 'لا يوجد محتوى منشور هنا بعد.', 'gemr-strata' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
