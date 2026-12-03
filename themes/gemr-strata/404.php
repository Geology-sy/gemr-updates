<?php
/**
 * Not found: says what happened and offers the two useful ways forward.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();
gemr_strata_page_head(
	array(
		'title' => __( 'الصفحة غير موجودة', 'gemr-strata' ),
		'lead'  => __( 'الرابط الذي فتحته غير موجود، أو نُقلت الصفحة إلى عنوان آخر.', 'gemr-strata' ),
	)
);
?>
<div class="gemr-container gemr-archive">
	<form class="gemr-search is-wide" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="gemr-s404"><?php esc_html_e( 'ابحث في الموقع', 'gemr-strata' ); ?></label>
		<input id="gemr-s404" type="search" name="s" placeholder="<?php esc_attr_e( 'ابحث في الموقع', 'gemr-strata' ); ?>">
		<button type="submit" aria-label="<?php esc_attr_e( 'بحث', 'gemr-strata' ); ?>"><?php echo gemr_strata_icon( 'search', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
	</form>
	<div class="gemr-actions">
		<a class="gemr-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'العودة إلى الرئيسية', 'gemr-strata' ); ?></a>
	</div>
</div>
<?php
get_footer();
