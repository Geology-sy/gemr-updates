<?php
/**
 * Section: hero. Variables: $a (attributes), $class (wrapper classes), $context.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_title = '' !== $a['title'] ? $a['title'] : get_bloginfo( 'name' );
$gemr_btn1  = gemr_core_button( $a['btn1Text'], $a['btn1Url'], 'gemr-btn gemr-btn-accent' );
$gemr_btn2  = gemr_core_button( $a['btn2Text'], $a['btn2Url'], 'gemr-btn gemr-btn-deep' );
$gemr_media = '';
if ( 'map' === $a['media'] ) {
	$gemr_geo = function_exists( 'gemr_core_geo_available' ) && gemr_core_geo_available();
	$gemr_map = $gemr_geo
		? gemr_core_geo_map(
			array(
				'filters'  => true,
				'variant'  => 'hero',
				'more_url' => (string) $a['mapUrl'],
			)
		)
		: gemr_core_tile_map( array( 'counts' => true ) );
	if ( '' !== $gemr_map ) {
		// The new map carries its own "open" icon; the old tile map keeps the text link.
		$gemr_media = $gemr_map . ( $gemr_geo ? '' : gemr_core_button( __( 'افتح الخريطة والدليل', 'gemr-core' ), $a['mapUrl'], 'gemr-hero-maplink' ) );
	}
} elseif ( 'image' === $a['media'] && $a['imageId'] ) {
	$gemr_media = wp_get_attachment_image(
		$a['imageId'],
		'large',
		false,
		array(
			'class'         => 'gemr-hero-img',
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'decoding'      => 'async',
		)
	);
}

// Background picture: the one chosen in the block, otherwise the bundled default.
$gemr_bg = '';
if ( ! empty( $a['bgId'] ) ) {
	$gemr_bg = wp_get_attachment_image(
		(int) $a['bgId'],
		'full',
		false,
		array(
			'class'    => 'gemr-hero-bg',
			'alt'      => '',
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'decoding'      => 'async',
			'sizes'         => '100vw',
		)
	);
} elseif ( is_readable( GEMR_CORE_DIR . 'assets/img/hero-bg.webp' ) ) {
	// Phones load the 800-pixel copy; the picture is the first thing on the home page, so it is fetched first.
	$gemr_img = GEMR_CORE_URL . 'assets/img/';
	$gemr_ver = '?ver=' . rawurlencode( GEMR_CORE_VERSION ); // A new picture reaches browsers that kept the old one.
	$gemr_bg  = sprintf(
		'<img class="gemr-hero-bg" src="%1$s" srcset="%1$s 1774w, %2$s 800w, %3$s 1200w" sizes="100vw" alt="" width="1774" height="887" fetchpriority="high" decoding="async">',
		esc_url( $gemr_img . 'hero-bg.webp' . $gemr_ver ),
		esc_url( $gemr_img . 'hero-bg-800.webp' . $gemr_ver ),
		esc_url( $gemr_img . 'hero-bg-1200.webp' . $gemr_ver )
	);
}
$gemr_veil = in_array( $a['bgVeil'] ?? '', array( 'light', 'medium', 'strong' ), true ) ? $a['bgVeil'] : 'medium';
$gemr_tone = 'dark' === ( $a['bgTone'] ?? '' ) ? 'dark' : 'light'; // Light picture: dark text on a light veil.
$gemr_hero = ' gemr-hero' . ( '' !== $gemr_bg ? ' has-bg is-tone-' . $gemr_tone . ' is-veil-' . $gemr_veil . ( ! empty( $a['bgFlip'] ) ? ' is-flip' : '' ) : '' );
?>
<section class="<?php echo esc_attr( $class . $gemr_hero ); ?>">
	<?php echo $gemr_bg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped values. ?>
	<div class="gemr-container gemr-hero-inner">
		<div class="gemr-hero-text">
			<?php if ( '' !== $a['kicker'] ) : ?>
				<p class="gemr-hero-kicker"><?php echo esc_html( $a['kicker'] ); ?></p>
			<?php endif; ?>
			<h1 class="gemr-hero-title"><?php echo esc_html( $gemr_title ); ?></h1>
			<?php if ( '' !== $a['text'] ) : ?>
				<p class="gemr-hero-lead"><?php echo esc_html( $a['text'] ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $gemr_btn1 . $gemr_btn2 ) : ?>
				<div class="gemr-actions"><?php echo $gemr_btn1 . $gemr_btn2; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by gemr_core_button(). ?></div>
			<?php endif; ?>
		</div>
		<?php if ( '' !== $gemr_media ) : ?>
			<div class="gemr-hero-media"><?php echo $gemr_media; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built. ?></div>
		<?php endif; ?>
	</div>
</section>
<?php
echo gemr_core_strata( 'lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
