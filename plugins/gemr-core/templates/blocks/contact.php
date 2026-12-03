<?php
/**
 * Section: head-office contact details from "organisation details". Empty rows are skipped.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

$gemr_rows    = array();
$gemr_address = (string) gemr_core_org( 'address' );
$gemr_phone   = (string) gemr_core_org( 'phone' );
$gemr_email   = (string) gemr_core_org( 'email' );
$gemr_hours   = (string) gemr_core_org( 'hours' );
if ( '' !== $gemr_address ) {
	$gemr_rows[] = array( 'pin', __( 'العنوان', 'gemr-core' ), esc_html( $gemr_address ) );
}
if ( '' !== $gemr_phone ) {
	$gemr_rows[] = array( 'phone', __( 'الهاتف', 'gemr-core' ), sprintf( '<a href="tel:%s" dir="ltr">%s</a>', esc_attr( preg_replace( '/[^0-9+]/', '', $gemr_phone ) ), esc_html( $gemr_phone ) ) );
}
if ( '' !== $gemr_email ) {
	$gemr_rows[] = array( 'mail', __( 'البريد الإلكتروني', 'gemr-core' ), sprintf( '<a href="mailto:%1$s" dir="ltr">%1$s</a>', esc_attr( antispambot( $gemr_email ) ) ) );
}
if ( '' !== $gemr_hours ) {
	$gemr_rows[] = array( 'clock', __( 'ساعات الدوام', 'gemr-core' ), esc_html( $gemr_hours ) );
}
if ( ! $gemr_rows ) {
	return;
}
$gemr_image = $a['imageId'] ? wp_get_attachment_image( $a['imageId'], 'gemr-wide', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ) : '';
$gemr_title = '' !== $a['title'] ? $a['title'] : __( 'الإدارة العامة', 'gemr-core' );
?>
<section class="<?php echo esc_attr( $class ); ?>">
	<div class="gemr-container">
		<div class="gemr-contact<?php echo '' !== $gemr_image ? ' has-image' : ''; ?>">
			<div class="gemr-contact-card">
				<h2 class="gemr-strip-title"><?php echo esc_html( $gemr_title ); ?></h2>
				<?php foreach ( $gemr_rows as $gemr_row ) : ?>
					<div class="gemr-contact-row">
						<span class="gemr-icon-tile is-sm"><?php echo gemr_core_icon( $gemr_row[0], 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
						<div><span class="gemr-line"><?php echo esc_html( $gemr_row[1] ); ?></span><strong><?php echo $gemr_row[2]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></strong></div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( '' !== $gemr_image ) : ?>
				<div class="gemr-frame"><?php echo $gemr_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?></div>
			<?php endif; ?>
		</div>
	</div>
</section>
