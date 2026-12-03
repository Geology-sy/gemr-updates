<?php
/**
 * Section: complaints strip. Links to the existing complaints system; nothing here stores or handles a complaint.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_form  = (string) gemr_core_org( 'complaints' );
$gemr_track = (string) gemr_core_org( 'track' );
if ( '' === $gemr_form && '' === $gemr_track ) {
	return;
}
$gemr_title = '' !== $a['title'] ? $a['title'] : __( 'الشكاوى والملاحظات', 'gemr-core' );
$gemr_btn   = gemr_core_button( '' !== $a['btnText'] ? $a['btnText'] : __( 'قدّم شكوى أو ملاحظة', 'gemr-core' ), $gemr_form, 'gemr-btn' );
?>
<section class="<?php echo esc_attr( $class ); ?>">
	<div class="gemr-container">
		<div class="gemr-strip">
			<div class="gemr-strip-main">
				<h2 class="gemr-strip-title"><?php echo esc_html( $gemr_title ); ?></h2>
				<?php if ( '' !== $a['text'] ) : ?>
					<p><?php echo esc_html( $a['text'] ); ?></p>
				<?php endif; ?>
				<?php echo $gemr_btn; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by gemr_core_button(). ?>
			</div>
			<?php if ( '' !== $gemr_track ) : ?>
				<form class="gemr-strip-form" method="get" action="<?php echo esc_url( $gemr_track ); ?>">
					<label for="gemr-track-ref"><?php esc_html_e( 'متابعة شكوى برقم المتابعة', 'gemr-core' ); ?></label>
					<div class="gemr-inline-form">
						<input id="gemr-track-ref" type="text" name="ref" dir="ltr" maxlength="20" required autocomplete="off" placeholder="GEO-00-XXXXXXXX">
						<button type="submit" class="gemr-btn gemr-btn-outline"><?php esc_html_e( 'عرض الحالة', 'gemr-core' ); ?></button>
					</div>
				</form>
			<?php endif; ?>
		</div>
	</div>
</section>
