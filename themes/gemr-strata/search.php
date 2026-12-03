<?php
/**
 * Search results across the whole site: every content type, governorates and classifications,
 * with tabs to narrow the results to one type.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();
global $wp_query;

$gemr_s      = trim( (string) get_search_query( false ) );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public filter.
$gemr_type   = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
$gemr_counts = ( '' !== $gemr_s && function_exists( 'gemr_core_search_counts' ) ) ? gemr_core_search_counts( $gemr_s ) : array();
$gemr_govs   = ( '' !== $gemr_s && ! is_paged() && function_exists( 'gemr_core_search_governorates' ) ) ? gemr_core_search_governorates( $gemr_s ) : array();
$gemr_terms  = ( '' !== $gemr_s && ! is_paged() && function_exists( 'gemr_core_search_terms' ) ) ? gemr_core_search_terms( $gemr_s ) : array();
$gemr_total  = array_sum( $gemr_counts );
$gemr_base   = add_query_arg( 's', rawurlencode( $gemr_s ), home_url( '/' ) );

gemr_strata_page_head(
	array(
		'title' => '' !== $gemr_s
			/* translators: %s: search terms. */
			? sprintf( __( 'نتائج البحث عن: %s', 'gemr-strata' ), $gemr_s )
			: __( 'البحث في الموقع', 'gemr-strata' ),
	)
);
?>
<div class="gemr-container gemr-archive gemr-searchpage">
	<form class="gemr-search is-wide" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="gemr-search-page"><?php esc_html_e( 'ابحث في الموقع', 'gemr-strata' ); ?></label>
		<input type="search" id="gemr-search-page" name="s" value="<?php echo esc_attr( $gemr_s ); ?>" placeholder="<?php esc_attr_e( 'اسم خام، محافظة، إجراء، قانون، مناقصة…', 'gemr-strata' ); ?>">
		<button type="submit" aria-label="<?php esc_attr_e( 'بحث', 'gemr-strata' ); ?>"><?php echo gemr_strata_icon( 'search', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
	</form>

	<?php if ( '' === $gemr_s ) : ?>
		<p class="gemr-empty"><?php esc_html_e( 'اكتب كلمة للبحث: يشمل البحث الخامات والمحافظات والفرص والإجراءات والتشريعات والمناقصات والأخبار وكل صفحات الموقع.', 'gemr-strata' ); ?></p>
	<?php else : ?>

		<?php if ( count( $gemr_counts ) > 1 ) : ?>
			<nav class="gemr-chips gemr-search-tabs" aria-label="<?php esc_attr_e( 'تصفية النتائج حسب النوع', 'gemr-strata' ); ?>">
				<a class="gemr-chip<?php echo '' === $gemr_type ? ' is-current' : ''; ?>" href="<?php echo esc_url( $gemr_base ); ?>"<?php echo '' === $gemr_type ? ' aria-current="true"' : ''; ?>><?php esc_html_e( 'الكل', 'gemr-strata' ); ?> <b><?php echo esc_html( number_format_i18n( $gemr_total ) ); ?></b></a>
				<?php
				foreach ( $gemr_counts as $gemr_pt => $gemr_n ) {
					$gemr_obj = get_post_type_object( $gemr_pt );
					if ( ! $gemr_obj ) {
						continue;
					}
					printf(
						'<a class="gemr-chip%s" href="%s"%s>%s <b>%s</b></a>',
						$gemr_type === $gemr_pt ? ' is-current' : '',
						esc_url( add_query_arg( 'type', $gemr_pt, $gemr_base ) ),
						$gemr_type === $gemr_pt ? ' aria-current="true"' : '',
						esc_html( 'post' === $gemr_pt ? __( 'الأخبار', 'gemr-strata' ) : ( 'page' === $gemr_pt ? __( 'صفحات الموقع', 'gemr-strata' ) : $gemr_obj->labels->name ) ),
						esc_html( number_format_i18n( $gemr_n ) )
					);
				}
				?>
			</nav>
		<?php endif; ?>

		<?php if ( $gemr_govs && '' === $gemr_type ) : ?>
			<section class="gemr-search-group" aria-label="<?php esc_attr_e( 'محافظات', 'gemr-strata' ); ?>">
				<h2><?php esc_html_e( 'محافظات', 'gemr-strata' ); ?></h2>
				<div class="gemr-rows">
					<?php foreach ( $gemr_govs as $gemr_g ) : ?>
						<a class="gemr-row" href="<?php echo esc_url( $gemr_g['url'] ); ?>"><span class="gemr-row-main"><span class="gemr-badge"><?php esc_html_e( 'محافظة', 'gemr-strata' ); ?></span><strong><?php echo esc_html( $gemr_g['name'] ); ?></strong><?php if ( '' !== $gemr_g['text'] ) : ?><span class="gemr-line"><?php echo esc_html( $gemr_g['text'] ); ?></span><?php endif; ?></span></a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $gemr_terms && '' === $gemr_type ) : ?>
			<p class="gemr-chips gemr-search-terms">
				<?php foreach ( $gemr_terms as $gemr_t ) : ?>
					<a class="gemr-chip" href="<?php echo esc_url( $gemr_t['url'] ); ?>"><?php echo esc_html( ( '' !== $gemr_t['type'] ? $gemr_t['type'] . ': ' : '' ) . $gemr_t['name'] ); ?></a>
				<?php endforeach; ?>
			</p>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<p class="gemr-count">
				<?php
				/* translators: %s: number of results. */
				echo esc_html( sprintf( _n( '%s نتيجة', '%s نتيجة', (int) $wp_query->found_posts, 'gemr-strata' ), number_format_i18n( (int) $wp_query->found_posts ) ) );
				?>
			</p>
			<div class="gemr-rows">
				<?php
				while ( have_posts() ) {
					the_post();
					gemr_strata_row( get_post() );
				}
				?>
			</div>
			<?php gemr_strata_pagination(); ?>
		<?php elseif ( ! $gemr_govs && ! $gemr_terms ) : ?>
			<p class="gemr-empty"><?php esc_html_e( 'لا توجد نتائج لهذه الكلمات. جرّب كلمة أعمّ، أو اسم الخام أو الإجراء مباشرة.', 'gemr-strata' ); ?></p>
		<?php endif; ?>

	<?php endif; ?>
</div>
<?php
get_footer();
