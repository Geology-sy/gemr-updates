<?php
/**
 * Governorate profile: description, headline figure, ores, map, reserves, opportunities, the branch serving it.
 * Content comes from the governorate's fields (GEMR Core); the order of the parts from Settings > Page parts.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();

$gemr_term    = get_queried_object();
// The map and the profile are keyed by the default-language slug (same under WPML translations).
$gemr_slug    = $gemr_term instanceof WP_Term ? ( function_exists( 'gemr_core_term_base_slug' ) ? gemr_core_term_base_slug( $gemr_term ) : $gemr_term->slug ) : '';
$gemr_profile = function_exists( 'gemr_core_gov_profile' ) ? gemr_core_gov_profile( $gemr_slug ) : array();
$gemr_lead    = ! empty( $gemr_profile['tagline'] ) ? (string) $gemr_profile['tagline'] : wp_strip_all_tags( term_description() );

gemr_strata_page_head(
	array(
		'title'  => single_term_title( '', false ),
		'kicker' => __( 'المحافظة', 'gemr-strata' ),
		'lead'   => $gemr_lead,
	)
);

$gemr_pages = function_exists( 'gemr_core_ore_pages' ) ? gemr_core_ore_pages() : array();
$gemr_meta  = function_exists( 'gemr_core_ore_meta' ) ? gemr_core_ore_meta() : array();
$gemr_parts = gemr_strata_layout( 'governorate' ); // Order, visibility and headings: Settings > Page parts.
$gemr_html  = array();

if ( isset( $gemr_parts['description'] ) && ! empty( $gemr_profile['tagline'] ) && '' !== trim( wp_strip_all_tags( term_description() ) ) ) {
	$gemr_html['description'] = '<div class="gemr-prose">' . wp_kses_post( term_description() ) . '</div>';
}
if ( isset( $gemr_parts['headline'] ) && ! empty( $gemr_profile['headline'] ) ) {
	$gemr_html['headline'] = '<p class="gemr-gov-facts"><strong>' . esc_html( (string) $gemr_profile['headline'] ) . '</strong><span>' . esc_html( (string) ( $gemr_profile['headline_text'] ?? '' ) ) . '</span></p>';
}
if ( isset( $gemr_parts['ores'] ) && ! empty( $gemr_profile['ore_keys'] ) ) {
	$gemr_items = '';
	foreach ( (array) $gemr_profile['ore_keys'] as $gemr_key ) {
		$gemr_name = isset( $gemr_pages[ $gemr_key ] ) ? $gemr_pages[ $gemr_key ]['title'] : ( $gemr_meta[ $gemr_key ]['ar'] ?? '' );
		if ( '' === $gemr_name ) {
			continue;
		}
		$gemr_items .= '<li>' . ( isset( $gemr_pages[ $gemr_key ] ) ? '<a href="' . esc_url( $gemr_pages[ $gemr_key ]['url'] ) . '">' . esc_html( $gemr_name ) . '</a>' : esc_html( $gemr_name ) ) . '</li>';
	}
	if ( '' !== $gemr_items ) {
		$gemr_html['ores'] = '<ul class="gemr-gov-pills">' . $gemr_items . '</ul>';
	}
}
if ( isset( $gemr_parts['map'] ) && function_exists( 'gemr_core_geo_map' ) ) {
	$gemr_html['map'] = (string) gemr_core_geo_map(
		array(
			'gov'     => $gemr_slug,
			'filters' => false,
		)
	);
}
if ( isset( $gemr_parts['reserves'] ) ) {
	ob_start();
	if ( 'damascus' === $gemr_slug ) {
		echo '<p class="gemr-note">' . esc_html__( 'دمشق مدينة إدارية، لا مساحات ولا مقالع فيها، لذلك لا خامات مسجلة. خامات ريف دمشق في صفحتها.', 'gemr-strata' ) . '</p>';
	}
	if ( ! empty( $gemr_profile['rows'] ) ) {
		if ( '' !== $gemr_parts['reserves']['heading'] ) {
			echo '<h2>' . esc_html( $gemr_parts['reserves']['heading'] ) . '</h2>';
		}
		?>
		<table class="gemr-gov-table">
			<thead><tr><th><?php esc_html_e( 'الخام', 'gemr-strata' ); ?></th><th><?php esc_html_e( 'الموقع', 'gemr-strata' ); ?></th><th><?php esc_html_e( 'الاحتياطي (مليون طن)', 'gemr-strata' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $gemr_profile['rows'] as $gemr_row ) : ?>
				<tr><td><?php echo gemr_strata_isolate( $gemr_row['ore'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></td><td><?php echo gemr_strata_isolate( $gemr_row['site'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td><td><?php echo gemr_strata_isolate( $gemr_row['reserve'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="gemr-note"><?php esc_html_e( 'قابل للاستثمار: احتياطي مثبت بالدراسات. مأمول: تقدير من دراسات أولية لم تكتمل أدلته واختباراته بعد. معظم التقديرات من دراسات سابقة (2010 وما قبل).', 'gemr-strata' ); ?></p>
		<?php
	}
	if ( ! empty( $gemr_profile['priority'] ) ) {
		echo '<p class="gemr-gov-priority">' . esc_html( (string) $gemr_profile['priority'] ) . '</p>';
	}
	$gemr_html['reserves'] = trim( (string) ob_get_clean() );
}
if ( isset( $gemr_parts['opportunities'] ) ) {
	$gemr_opps = new WP_Query(
		array(
			'post_type'      => 'gemr_opportunity',
			'post_status'    => 'publish',
			'posts_per_page' => 24,
			'no_found_rows'  => true,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small set.
				array(
					'taxonomy' => 'gemr_governorate',
					'terms'    => array( (int) $gemr_term->term_id ),
				),
			),
		)
	);
	$gemr_custom = $gemr_parts['opportunities']['custom'] ? $gemr_parts['opportunities']['heading'] : '';
	ob_start();
	if ( $gemr_opps->have_posts() ) {
		echo '<div class="gemr-section-head"><div><h2>' . esc_html( '' !== $gemr_custom ? $gemr_custom : __( 'الفرص والأفكار الاستثمارية في المحافظة', 'gemr-strata' ) ) . '</h2></div></div><div class="gemr-rows">';
		while ( $gemr_opps->have_posts() ) {
			$gemr_opps->the_post();
			gemr_strata_row( get_post() );
		}
		wp_reset_postdata();
		echo '</div>';
		if ( $gemr_opps->post_count > 3 ) { // Phones show the first three; all of them, with filters, on the opportunities page.
			/* translators: %s: number of opportunities. */
			echo '<p class="gemr-gov-opps-all"><a href="' . esc_url( add_query_arg( 'gov', $gemr_term->slug, (string) get_post_type_archive_link( 'gemr_opportunity' ) ) ) . '">' . wp_kses( sprintf( __( 'كل فرص المحافظة (%s)', 'gemr-strata' ), '<bdi>' . esc_html( number_format_i18n( $gemr_opps->post_count ) ) . '</bdi>' ), array( 'bdi' => array() ) ) . '</a></p>';
		}
	} elseif ( ! empty( $gemr_profile['opps'] ) ) {
		echo '<div class="gemr-section-head"><div><h2>' . esc_html( '' !== $gemr_custom ? $gemr_custom : __( 'أفكار استثمارية مقترحة', 'gemr-strata' ) ) . '</h2></div></div><ul class="gemr-gov-ideas">';
		foreach ( $gemr_profile['opps'] as $gemr_idea ) {
			echo '<li>' . esc_html( (string) $gemr_idea ) . '</li>';
		}
		echo '</ul>';
	}
	$gemr_html['opportunities'] = trim( (string) ob_get_clean() );
}

if ( isset( $gemr_parts['branch'] ) ) {
	$gemr_html['branch'] = gemr_strata_governorate_branch( $gemr_term, $gemr_parts['branch']['heading'] );
}

/*
 * Parts flow inside white sections; the opportunities part is a band of its own. The map and the
 * reserves sit side by side when they follow each other.
 */
$gemr_bands = array( 'opportunities' => 'wheat' );
$gemr_flow  = array();
$gemr_keys  = array(); // Parts with content, in the chosen order.
foreach ( array_keys( $gemr_parts ) as $gemr_key ) {
	if ( '' !== ( $gemr_html[ $gemr_key ] ?? '' ) ) {
		$gemr_keys[] = $gemr_key;
	}
}
$gemr_flush = static function ( array &$flow ) {
	if ( $flow ) {
		echo '<section class="gemr-section is-bg-white"><div class="gemr-container gemr-parts">' . implode( '', $flow ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped above.
		$flow = array();
	}
};
foreach ( array_keys( $gemr_parts ) as $gemr_key ) {
	if ( ! in_array( $gemr_key, $gemr_keys, true ) ) {
		continue;
	}
	if ( isset( $gemr_bands[ $gemr_key ] ) ) {
		$gemr_flush( $gemr_flow );
		echo '<section id="' . esc_attr( $gemr_key ) . '" class="gemr-section is-bg-' . esc_attr( $gemr_bands[ $gemr_key ] ) . '"><div class="gemr-container">' . $gemr_html[ $gemr_key ] . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		continue;
	}
	$gemr_pos  = array_search( $gemr_key, $gemr_keys, true );
	$gemr_next = $gemr_keys[ $gemr_pos + 1 ] ?? '';
	$gemr_prev = $gemr_keys[ $gemr_pos - 1 ] ?? '';
	$gemr_pair = array( 'map', 'reserves' );
	if ( in_array( $gemr_key, $gemr_pair, true ) && in_array( $gemr_prev, $gemr_pair, true ) && $gemr_prev !== $gemr_key ) {
		continue; // Already drawn with its neighbour.
	}
	if ( in_array( $gemr_key, $gemr_pair, true ) && in_array( $gemr_next, $gemr_pair, true ) && $gemr_next !== $gemr_key ) {
		$gemr_flow[] = '<div class="gemr-gov-grid' . ( 'reserves' === $gemr_key ? ' is-swapped' : '' ) . '"><div>' . $gemr_html[ $gemr_key ] . '</div><div>' . $gemr_html[ $gemr_next ] . '</div></div>';
		continue;
	}
	$gemr_flow[] = '<div id="' . esc_attr( $gemr_key ) . '" class="gemr-part-' . esc_attr( $gemr_key ) . '">' . $gemr_html[ $gemr_key ] . '</div>';
}
$gemr_flush( $gemr_flow );
echo '<div class="gemr-container gemr-share-wrap">';
gemr_strata_share();
echo '</div>';

get_footer();
