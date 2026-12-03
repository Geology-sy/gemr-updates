<?php
/**
 * News archive (blog index and category archives): filters, featured latest item, card grid.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

global $wp_query;

$gemr_base    = is_category() ? get_category_link( get_queried_object_id() ) : get_post_type_archive_link( 'post' );
$gemr_current = array(
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public, read-only filters.
	'gov'  => isset( $_GET['gov'] ) ? sanitize_title( wp_unslash( $_GET['gov'] ) ) : '',
	'ore'  => isset( $_GET['ore'] ) ? sanitize_title( wp_unslash( $_GET['ore'] ) ) : '',
	'unit' => isset( $_GET['unit'] ) ? sanitize_title( wp_unslash( $_GET['unit'] ) ) : '',
	'y'    => isset( $_GET['y'] ) ? absint( wp_unslash( $_GET['y'] ) ) : 0,
	// phpcs:enable
);
$gemr_selects = array(
	'gov'  => array( 'gemr_governorate', __( 'المحافظة', 'gemr-strata' ), __( 'كل المحافظات', 'gemr-strata' ) ),
	'ore'  => array( 'gemr_ore_term', __( 'الخام', 'gemr-strata' ), __( 'كل الخامات', 'gemr-strata' ) ),
	'unit' => array( 'gemr_unit_term', __( 'المديرية أو الفرع', 'gemr-strata' ), __( 'كل الجهات', 'gemr-strata' ) ),
);
$gemr_cats    = get_categories( array( 'hide_empty' => true ) );
$gemr_oldest  = get_posts(
	array(
		'post_type'      => 'post',
		'posts_per_page' => 1,
		'orderby'        => 'date',
		'order'          => 'ASC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);
$gemr_first_y = $gemr_oldest ? (int) get_the_date( 'Y', $gemr_oldest[0] ) : (int) wp_date( 'Y' );

gemr_strata_page_head(
	array(
		'title' => is_category() ? single_cat_title( '', false ) : __( 'الأخبار', 'gemr-strata' ),
		'lead'  => is_category() ? wp_strip_all_tags( category_description() ) : '',
		'links' => array(
			__( 'المناقصات وطلبات العروض', 'gemr-strata' ) => get_post_type_archive_link( 'gemr_tender' ),
			__( 'الإعلانات الرسمية', 'gemr-strata' )       => get_post_type_archive_link( 'gemr_notice' ),
		),
	)
);
?>
<div class="gemr-container gemr-archive">
	<form class="gemr-filters" method="get" action="<?php echo esc_url( (string) $gemr_base ); ?>">
		<?php if ( count( $gemr_cats ) > 1 ) : ?>
			<nav class="gemr-chips" aria-label="<?php esc_attr_e( 'تصنيفات الأخبار', 'gemr-strata' ); ?>">
				<a class="gemr-chip<?php echo is_category() ? '' : ' is-current'; ?>" href="<?php echo esc_url( (string) get_post_type_archive_link( 'post' ) ); ?>"><?php esc_html_e( 'الكل', 'gemr-strata' ); ?></a>
				<?php foreach ( $gemr_cats as $gemr_cat ) : ?>
					<a class="gemr-chip<?php echo is_category( $gemr_cat->term_id ) ? ' is-current' : ''; ?>" href="<?php echo esc_url( get_category_link( $gemr_cat ) ); ?>"><?php echo esc_html( $gemr_cat->name ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
		<div class="gemr-filter-row">
			<?php foreach ( $gemr_selects as $gemr_param => $gemr_select ) : ?>
				<?php
				$gemr_terms = get_terms(
					array(
						'taxonomy'   => $gemr_select[0],
						'hide_empty' => true,
					)
				);
				if ( is_wp_error( $gemr_terms ) || ! $gemr_terms ) {
					continue;
				}
				?>
				<div class="gemr-field">
					<label for="gemr-f-<?php echo esc_attr( $gemr_param ); ?>"><?php echo esc_html( $gemr_select[1] ); ?></label>
					<select id="gemr-f-<?php echo esc_attr( $gemr_param ); ?>" name="<?php echo esc_attr( $gemr_param ); ?>">
						<option value=""><?php echo esc_html( $gemr_select[2] ); ?></option>
						<?php foreach ( $gemr_terms as $gemr_term ) : ?>
							<option value="<?php echo esc_attr( $gemr_term->slug ); ?>" <?php selected( $gemr_current[ $gemr_param ], $gemr_term->slug ); ?>><?php echo esc_html( $gemr_term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endforeach; ?>
			<div class="gemr-field">
				<label for="gemr-f-y"><?php esc_html_e( 'السنة', 'gemr-strata' ); ?></label>
				<select id="gemr-f-y" name="y">
					<option value=""><?php esc_html_e( 'كل السنوات', 'gemr-strata' ); ?></option>
					<?php for ( $gemr_y = (int) wp_date( 'Y' ); $gemr_y >= $gemr_first_y; $gemr_y-- ) : ?>
						<option value="<?php echo esc_attr( (string) $gemr_y ); ?>" <?php selected( $gemr_current['y'], $gemr_y ); ?>><?php echo esc_html( (string) $gemr_y ); ?></option>
					<?php endfor; ?>
				</select>
			</div>
			<div class="gemr-field">
				<button type="submit" class="gemr-btn"><?php esc_html_e( 'تطبيق الفلترة', 'gemr-strata' ); ?></button>
			</div>
		</div>
	</form>

	<?php if ( have_posts() ) : ?>
		<p class="gemr-count">
			<?php
			/* translators: %s: number of news items. */
			echo esc_html( sprintf( _n( '%s خبر', '%s خبراً', (int) $wp_query->found_posts, 'gemr-strata' ), number_format_i18n( (int) $wp_query->found_posts ) ) );
			?>
		</p>
		<div class="gemr-post-grid">
			<?php
			$gemr_index = 0;
			while ( have_posts() ) {
				the_post();
				gemr_strata_post_card( get_post(), 0 === $gemr_index && ! is_paged() && $wp_query->post_count > 1 );
				++$gemr_index;
			}
			?>
		</div>
		<?php gemr_strata_pagination(); ?>
	<?php else : ?>
		<p class="gemr-empty"><?php esc_html_e( 'لا توجد أخبار تطابق هذه الفلترة. غيّر أحد الخيارات أو اعرض كل الأخبار.', 'gemr-strata' ); ?></p>
	<?php endif; ?>
</div>
