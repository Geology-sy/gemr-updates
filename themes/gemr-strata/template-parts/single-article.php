<?php
/**
 * News article.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

$gemr_id       = get_the_ID();
$gemr_source   = function_exists( 'gemr_core_get' ) ? trim( (string) gemr_core_get( $gemr_id, 'gemr_source' ) ) : '';
$gemr_gallery  = function_exists( 'gemr_core_get' ) ? array_filter( array_map( 'absint', (array) gemr_core_get( $gemr_id, 'gemr_gallery' ) ) ) : array();
$gemr_mentions = function_exists( 'gemr_core_mentions' ) ? gemr_core_mentions( $gemr_id ) : array( 'ores' => array(), 'units' => array(), 'governorates' => array() );
$gemr_cats     = get_the_category();
$gemr_latest   = get_posts(
	array(
		'post_type'        => 'post',
		'posts_per_page'   => 4,
		'post__not_in'     => array( $gemr_id ),
		'no_found_rows'    => true,
		'suppress_filters' => false,
	)
);
?>
<header class="gemr-pagehead">
	<div class="gemr-container">
		<?php gemr_strata_breadcrumbs(); ?>
		<div class="gemr-pagehead-text is-narrow">
			<span class="gemr-meta">
				<?php if ( $gemr_cats ) : ?>
					<a class="gemr-badge" href="<?php echo esc_url( get_category_link( $gemr_cats[0] ) ); ?>"><?php echo esc_html( $gemr_cats[0]->name ); ?></a>
				<?php endif; ?>
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
				<?php if ( '' !== $gemr_source ) : ?>
					<span><?php echo esc_html( $gemr_source ); ?></span>
				<?php endif; ?>
			</span>
			<h1><?php the_title(); ?></h1>
		</div>
	</div>
</header>
<?php
if ( function_exists( 'gemr_core_strata' ) ) {
	echo gemr_core_strata( 'sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
}
?>
<div class="gemr-container gemr-layout">
	<article class="gemr-layout-main">
		<?php if ( has_post_thumbnail() ) : ?>
			<span class="gemr-frame"><?php the_post_thumbnail( 'gemr-wide', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?></span>
		<?php endif; ?>
		<div class="gemr-prose"><?php the_content(); ?></div>

		<?php if ( $gemr_gallery ) : ?>
			<div class="gemr-gallery">
				<?php foreach ( $gemr_gallery as $gemr_image ) : ?>
					<a class="gemr-frame" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $gemr_image, 'large' ) ); ?>"><?php echo wp_get_attachment_image( $gemr_image, 'gemr-wide', false, array( 'loading' => 'lazy' ) ); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $gemr_mentions['ores'] || $gemr_mentions['units'] || $gemr_mentions['governorates'] ) : ?>
			<section class="gemr-mentions" aria-labelledby="gemr-mentions-h">
				<h2 id="gemr-mentions-h"><?php esc_html_e( 'ورد في هذا الخبر', 'gemr-strata' ); ?></h2>
				<?php if ( $gemr_mentions['ores'] ) : ?>
					<div>
						<h3><?php esc_html_e( 'الخامات', 'gemr-strata' ); ?></h3>
						<div class="gemr-grid gemr-ore-grid is-compact">
							<?php foreach ( $gemr_mentions['ores'] as $gemr_ore ) : ?>
								<a class="gemr-ore-tile" href="<?php echo esc_url( get_permalink( $gemr_ore ) ); ?>"><?php echo gemr_core_rock_svg( $gemr_ore, 44 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG from whitelisted values. ?><span><?php echo esc_html( get_the_title( $gemr_ore ) ); ?></span></a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
				<?php if ( $gemr_mentions['governorates'] ) : ?>
					<div>
						<h3><?php esc_html_e( 'المحافظات', 'gemr-strata' ); ?></h3>
						<div class="gemr-chips is-flush">
							<?php foreach ( $gemr_mentions['governorates'] as $gemr_term ) : ?>
								<a class="gemr-chip" href="<?php echo esc_url( add_query_arg( 'gov', $gemr_term->slug, (string) get_post_type_archive_link( 'post' ) ) ); ?>"><?php echo esc_html( $gemr_term->name ); ?></a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
				<?php if ( $gemr_mentions['units'] ) : ?>
					<div>
						<h3><?php esc_html_e( 'الجهات', 'gemr-strata' ); ?></h3>
						<div class="gemr-chips is-flush">
							<?php foreach ( $gemr_mentions['units'] as $gemr_unit ) : ?>
								<a class="gemr-chip" href="<?php echo esc_url( get_permalink( $gemr_unit ) ); ?>"><?php echo esc_html( get_the_title( $gemr_unit ) ); ?></a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<div class="gemr-share">
			<strong><?php esc_html_e( 'مشاركة', 'gemr-strata' ); ?></strong>
			<button type="button" class="gemr-btn gemr-btn-outline" data-gemr-copy data-done="<?php esc_attr_e( 'نُسخ الرابط', 'gemr-strata' ); ?>"><?php esc_html_e( 'نسخ الرابط', 'gemr-strata' ); ?></button>
			<a class="gemr-btn gemr-btn-outline" rel="noopener" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( get_permalink() ) ); ?>">Facebook</a>
			<button type="button" class="gemr-btn gemr-btn-outline" data-gemr-print><?php esc_html_e( 'طباعة', 'gemr-strata' ); ?></button>
		</div>
	</article>

	<?php if ( $gemr_latest ) : ?>
		<aside class="gemr-layout-aside">
			<div class="gemr-aside-box">
				<h2><?php esc_html_e( 'أحدث الأخبار', 'gemr-strata' ); ?></h2>
				<?php foreach ( $gemr_latest as $gemr_item ) : ?>
					<a class="gemr-list-item" href="<?php echo esc_url( get_permalink( $gemr_item ) ); ?>">
						<span class="gemr-line"><?php echo esc_html( get_the_date( 'j F Y', $gemr_item ) ); ?></span>
						<span><?php echo esc_html( get_the_title( $gemr_item ) ); ?></span>
					</a>
				<?php endforeach; ?>
				<a href="<?php echo esc_url( (string) get_post_type_archive_link( 'post' ) ); ?>"><?php esc_html_e( 'كل الأخبار', 'gemr-strata' ); ?></a>
			</div>
		</aside>
	<?php endif; ?>
</div>
