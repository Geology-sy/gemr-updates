<?php
/**
 * Not found: says what happened, then offers search, the home page and the site's sections.
 * The eagle illustration is decorative (aria-hidden); everything it says is in the text.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();
$gemr_links = gemr_strata_404_links();
?>
<section class="gemr-404" aria-labelledby="gemr-404-title">
	<div class="gemr-container gemr-404-inner">
		<div class="gemr-404-text">
			<h1 id="gemr-404-title"><?php esc_html_e( 'الصفحة غير موجودة', 'gemr-strata' ); ?></h1>
			<p class="gemr-404-lead">
				<?php esc_html_e( 'الرابط الذي فتحته غير موجود، أو نُقلت الصفحة إلى عنوان آخر.', 'gemr-strata' ); ?>
				<?php esc_html_e( 'ابحث عنها، أو اختر قسماً من أقسام الموقع.', 'gemr-strata' ); ?>
			</p>
			<form class="gemr-search is-wide" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="gemr-s404"><?php esc_html_e( 'ابحث في الموقع', 'gemr-strata' ); ?></label>
				<input id="gemr-s404" type="search" name="s" placeholder="<?php esc_attr_e( 'ابحث في الموقع', 'gemr-strata' ); ?>">
				<button type="submit" aria-label="<?php esc_attr_e( 'بحث', 'gemr-strata' ); ?>"><?php echo gemr_strata_icon( 'search', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
			</form>
			<p class="gemr-404-actions"><a class="gemr-btn gemr-btn-accent" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'العودة إلى الرئيسية', 'gemr-strata' ); ?></a></p>
		</div>
		<div class="gemr-404-art">
			<?php echo gemr_strata_404_art(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG shipped with the theme. ?>
		</div>
	</div>
</section>
<?php
if ( function_exists( 'gemr_core_strata' ) ) {
	echo gemr_core_strata( 'lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
}
if ( $gemr_links ) :
	?>
	<section class="gemr-container gemr-404-sections" aria-labelledby="gemr-404-sections">
		<h2 id="gemr-404-sections"><?php esc_html_e( 'أقسام الموقع', 'gemr-strata' ); ?></h2>
		<ul class="gemr-404-links">
			<?php foreach ( $gemr_links as $gemr_link ) : ?>
				<li>
					<a href="<?php echo esc_url( $gemr_link[1] ); ?>">
						<strong><?php echo esc_html( $gemr_link[0] ); ?></strong>
						<?php if ( '' !== $gemr_link[2] ) : ?>
							<span><?php echo esc_html( $gemr_link[2] ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
endif;
get_footer();
