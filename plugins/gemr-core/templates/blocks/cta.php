<?php
/**
 * Section: call-to-action band. Needs a title and at least one working button.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_btn1 = gemr_core_button( $a['btn1Text'], $a['btn1Url'], 'gemr-btn gemr-btn-accent' );
$gemr_btn2 = gemr_core_button( $a['btn2Text'], $a['btn2Url'], 'gemr-btn gemr-btn-deep' );
if ( '' === $a['title'] || '' === $gemr_btn1 . $gemr_btn2 ) {
	return;
}
?>
<section class="<?php echo esc_attr( $class ); ?>">
	<div class="gemr-container">
		<div class="gemr-band">
			<div class="gemr-band-main">
				<h2 class="gemr-band-title"><?php echo esc_html( $a['title'] ); ?></h2>
				<?php if ( '' !== $a['text'] ) : ?>
					<p><?php echo esc_html( $a['text'] ); ?></p>
				<?php endif; ?>
			</div>
			<div class="gemr-actions"><?php echo $gemr_btn1 . $gemr_btn2; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by gemr_core_button(). ?></div>
		</div>
	</div>
</section>
