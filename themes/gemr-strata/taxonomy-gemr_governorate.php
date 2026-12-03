<?php
/**
 * Governorate profile: headline figure, ores, map, reserves, opportunity ideas.
 * Content comes from the core plugin's data/governorates.json; the posts list falls back to the generic rows.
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
?>
<section class="gemr-section is-bg-white"><div class="gemr-container">
	<?php if ( '' !== trim( wp_strip_all_tags( term_description() ) ) && ! empty( $gemr_profile['tagline'] ) ) : ?>
		<div class="gemr-prose" style="margin-bottom:24px"><?php echo wp_kses_post( term_description() ); ?></div>
	<?php endif; ?>
	<?php if ( ! empty( $gemr_profile['headline'] ) ) : ?>
		<p class="gemr-gov-facts"><strong><?php echo esc_html( (string) $gemr_profile['headline'] ); ?></strong><span><?php echo esc_html( (string) ( $gemr_profile['headline_text'] ?? '' ) ); ?></span></p>
	<?php endif; ?>

	<?php if ( ! empty( $gemr_profile['ore_keys'] ) ) : ?>
		<ul class="gemr-gov-pills">
			<?php
			foreach ( (array) $gemr_profile['ore_keys'] as $gemr_key ) {
				$gemr_name = isset( $gemr_pages[ $gemr_key ] ) ? $gemr_pages[ $gemr_key ]['title'] : ( $gemr_meta[ $gemr_key ]['ar'] ?? '' );
				if ( '' === $gemr_name ) {
					continue;
				}
				echo '<li>';
				if ( isset( $gemr_pages[ $gemr_key ] ) ) {
					echo '<a href="' . esc_url( $gemr_pages[ $gemr_key ]['url'] ) . '">' . esc_html( $gemr_name ) . '</a>';
				} else {
					echo esc_html( $gemr_name );
				}
				echo '</li>';
			}
			?>
		</ul>
	<?php endif; ?>

	<div class="gemr-gov-grid" style="margin-top:32px">
		<div>
			<?php
			if ( function_exists( 'gemr_core_geo_map' ) ) {
				echo gemr_core_geo_map( array( 'gov' => $gemr_slug, 'filters' => false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
			}
			?>
		</div>
		<div>
			<?php if ( 'damascus' === $gemr_slug ) : ?>
				<p class="gemr-note"><?php esc_html_e( 'دمشق مدينة إدارية، لا مساحات ولا مقالع فيها، لذلك لا خامات مسجلة. خامات ريف دمشق في صفحتها.', 'gemr-strata' ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $gemr_profile['rows'] ) ) : ?>
				<h2><?php esc_html_e( 'المواقع والاحتياطيات', 'gemr-strata' ); ?></h2>
				<table class="gemr-gov-table">
					<thead><tr><th><?php esc_html_e( 'الخام', 'gemr-strata' ); ?></th><th><?php esc_html_e( 'الموقع', 'gemr-strata' ); ?></th><th><?php esc_html_e( 'الاحتياطي (مليون طن)', 'gemr-strata' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $gemr_profile['rows'] as $gemr_row ) : ?>
						<tr><td><?php echo esc_html( (string) $gemr_row['ore'] ); ?></td><td><?php echo esc_html( (string) $gemr_row['site'] ); ?></td><td><?php echo esc_html( (string) $gemr_row['reserve'] ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="gemr-note"><?php esc_html_e( 'قابل للاستثمار: احتياطي مثبت بالدراسات. مأمول: تقدير من دراسات أولية لم تكتمل أدلته واختباراته بعد. معظم التقديرات من دراسات سابقة (2010 وما قبل).', 'gemr-strata' ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $gemr_profile['priority'] ) ) : ?>
				<p class="gemr-gov-priority"><?php echo esc_html( (string) $gemr_profile['priority'] ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</div></section>

<?php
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
if ( $gemr_opps->have_posts() ) :
	?>
<section class="gemr-section is-bg-wheat"><div class="gemr-container">
	<div class="gemr-section-head"><div><h2><?php esc_html_e( 'الفرص والأفكار الاستثمارية في المحافظة', 'gemr-strata' ); ?></h2></div></div>
	<div class="gemr-rows">
		<?php
		while ( $gemr_opps->have_posts() ) {
			$gemr_opps->the_post();
			gemr_strata_row( get_post() );
		}
		wp_reset_postdata();
		?>
	</div>
</div></section>
<?php elseif ( ! empty( $gemr_profile['opps'] ) ) : ?>
<section class="gemr-section is-bg-wheat"><div class="gemr-container">
	<div class="gemr-section-head"><div><h2><?php esc_html_e( 'أفكار استثمارية مقترحة', 'gemr-strata' ); ?></h2></div></div>
	<ul class="gemr-gov-ideas">
		<?php foreach ( $gemr_profile['opps'] as $gemr_idea ) : ?>
			<li><?php echo esc_html( (string) $gemr_idea ); ?></li>
		<?php endforeach; ?>
	</ul>
</div></section>
<?php endif; ?>
<?php
get_footer();
