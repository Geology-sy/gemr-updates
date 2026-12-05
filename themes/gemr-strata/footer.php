<?php
/**
 * Footer: about, two menus, contact, legal row. The state emblem appears here only.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

$gemr_logo    = (int) get_theme_mod( 'custom_logo' );
$gemr_emblem  = (int) get_theme_mod( 'gemr_emblem' );
$gemr_about   = (string) get_theme_mod( 'gemr_footer_about', '' );
$gemr_about   = '' !== $gemr_about ? $gemr_about : get_bloginfo( 'description' );
$gemr_state   = gemr_strata_org( 'state_line' );
$gemr_min     = gemr_strata_org( 'ministry_name' );
$gemr_address = gemr_strata_org( 'address' );
$gemr_phone   = gemr_strata_org( 'phone' );
$gemr_email   = gemr_strata_org( 'email' );
// Social links come from Settings > Organisation data (any number of networks).
$gemr_social  = array();
foreach ( function_exists( 'gemr_core_social' ) ? gemr_core_social() : array() as $gemr_row ) {
	$gemr_social[ $gemr_row['label'] ] = $gemr_row['url'];
}
$gemr_updated = gemr_strata_last_updated();
$gemr_menus   = get_nav_menu_locations();
?>
</main>
<footer class="gemr-footer">
	<?php
	if ( function_exists( 'gemr_core_strata' ) ) {
		echo gemr_core_strata( 'sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	}
	?>
	<div class="gemr-container gemr-footer-cols">
		<div class="gemr-footer-col is-about">
			<?php if ( $gemr_logo ) : ?>
				<span class="gemr-footer-logo"><?php echo wp_get_attachment_image( $gemr_logo, 'medium', false, array( 'alt' => get_bloginfo( 'name' ), 'loading' => 'lazy' ) ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $gemr_about ) : ?>
				<p><?php echo esc_html( $gemr_about ); ?></p>
			<?php endif; ?>
			<?php if ( $gemr_emblem || '' !== $gemr_state . $gemr_min ) : ?>
				<div class="gemr-footer-state">
					<?php
					if ( $gemr_emblem ) {
						echo wp_get_attachment_image( $gemr_emblem, 'thumbnail', false, array( 'alt' => $gemr_state, 'loading' => 'lazy' ) );
					}
					?>
					<span><?php echo esc_html( $gemr_state ); ?><?php echo '' !== $gemr_state && '' !== $gemr_min ? '<br>' : ''; ?><?php echo esc_html( $gemr_min ); ?></span>
				</div>
			<?php endif; ?>
		</div>
		<?php foreach ( array( 'footer-1', 'footer-2' ) as $gemr_location ) : ?>
			<?php
			if ( ! has_nav_menu( $gemr_location ) ) {
				continue;
			}
			$gemr_menu = wp_get_nav_menu_object( $gemr_menus[ $gemr_location ] );
			?>
			<nav class="gemr-footer-col" aria-label="<?php echo esc_attr( $gemr_menu ? $gemr_menu->name : '' ); ?>">
				<?php if ( $gemr_menu ) : ?>
					<h2><?php echo esc_html( $gemr_menu->name ); ?></h2>
				<?php endif; ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => $gemr_location,
						'container'      => false,
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
				?>
			</nav>
		<?php endforeach; ?>
		<?php if ( '' !== $gemr_address . $gemr_phone . $gemr_email || $gemr_social ) : ?>
			<div class="gemr-footer-col">
				<h2><?php esc_html_e( 'تواصل', 'gemr-strata' ); ?></h2>
				<?php if ( '' !== $gemr_address ) : ?>
					<p><?php echo esc_html( $gemr_address ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $gemr_phone ) : ?>
					<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $gemr_phone ) ); ?>"><bdi dir="ltr"><?php echo esc_html( $gemr_phone ); ?></bdi></a>
				<?php endif; ?>
				<?php if ( '' !== $gemr_email ) : ?>
					<a href="mailto:<?php echo esc_attr( antispambot( $gemr_email ) ); ?>"><bdi dir="ltr"><?php echo esc_html( antispambot( $gemr_email ) ); ?></bdi></a>
				<?php endif; ?>
				<?php if ( $gemr_social ) : ?>
					<div class="gemr-footer-social">
						<?php foreach ( $gemr_social as $gemr_label => $gemr_url ) : ?>
							<a href="<?php echo esc_url( $gemr_url ); ?>" rel="noopener"><?php echo esc_html( $gemr_label ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<div class="gemr-footer-legal">
		<div class="gemr-container">
			<span>
				&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?>
				<?php if ( '' !== $gemr_updated ) : ?>
					· <?php esc_html_e( 'آخر تحديث:', 'gemr-strata' ); ?> <?php echo esc_html( $gemr_updated ); ?>
				<?php endif; ?>
			</span>
			<?php
			if ( has_nav_menu( 'legal' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'legal',
						'container'      => false,
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			}
			?>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
