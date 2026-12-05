<?php
/**
 * Header: utility strip, brand row, primary navigation.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

$gemr_state      = gemr_strata_org( 'state_line' );
$gemr_ministry   = gemr_strata_org( 'ministry_name' );
$gemr_min_url    = gemr_strata_org( 'ministry_url' );
$gemr_complaints = gemr_strata_org( 'complaints' );
$gemr_portals    = array_filter(
	array(
		array( gemr_strata_org( 'databank_label' ), gemr_strata_org( 'databank_url' ), 'cube' ),
		array( gemr_strata_org( 'library_label' ), gemr_strata_org( 'library_url' ), 'layers' ),
	),
	static function ( $p ) {
		return '' !== (string) $p[0] && '' !== (string) $p[1];
	}
);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#002623">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="gemr-skip" href="#main"><?php esc_html_e( 'انتقل إلى المحتوى', 'gemr-strata' ); ?></a>
<?php
if ( function_exists( 'gemr_core_symbol_defs' ) ) {
	echo gemr_core_symbol_defs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG definitions.
}
?>
<nav class="gemr-util" aria-label="<?php esc_attr_e( 'الشريط العلوي', 'gemr-strata' ); ?>">
	<div class="gemr-container">
		<span class="gemr-state">
			<?php
			echo esc_html( $gemr_state );
			if ( '' !== $gemr_ministry ) {
				echo '' !== $gemr_state ? ' · ' : '';
				if ( '' !== $gemr_min_url ) {
					printf( '<a href="%s" rel="noopener">%s</a>', esc_url( $gemr_min_url ), esc_html( $gemr_ministry ) );
				} else {
					echo esc_html( $gemr_ministry );
				}
			}
			?>
		</span>
		<ul>
			<?php
			if ( has_nav_menu( 'utility' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'utility',
						'container'      => false,
						'items_wrap'     => '%3$s',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			}
			gemr_strata_languages();
			?>
		</ul>
	</div>
</nav>
<header class="gemr-header">
	<div class="gemr-container gemr-header-bar">
		<?php gemr_strata_logo(); ?>
		<div class="gemr-header-tools">
			<form class="gemr-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="gemr-s"><?php esc_html_e( 'ابحث في الموقع', 'gemr-strata' ); ?></label>
				<input id="gemr-s" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'ابحث في الموقع', 'gemr-strata' ); ?>">
				<button type="submit" aria-label="<?php esc_attr_e( 'بحث', 'gemr-strata' ); ?>"><?php echo gemr_strata_icon( 'search', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
			</form>
			<?php foreach ( $gemr_portals as $gemr_portal ) : ?>
				<a class="gemr-btn gemr-btn-portal" href="<?php echo esc_url( $gemr_portal[1] ); ?>" rel="noopener"><?php echo gemr_strata_icon( $gemr_portal[2], 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><?php echo esc_html( $gemr_portal[0] ); ?></a>
			<?php endforeach; ?>
			<?php if ( '' !== $gemr_complaints ) : ?>
				<a class="gemr-btn" href="<?php echo esc_url( $gemr_complaints ); ?>"><?php echo gemr_strata_icon( 'message', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><?php esc_html_e( 'الشكاوى', 'gemr-strata' ); ?></a>
			<?php endif; ?>
			<button type="button" class="gemr-search-toggle" aria-controls="gemr-nav" aria-label="<?php esc_attr_e( 'بحث', 'gemr-strata' ); ?>"><?php echo gemr_strata_icon( 'search', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
			<button type="button" class="gemr-nav-toggle" aria-expanded="false" aria-controls="gemr-nav" aria-label="<?php esc_attr_e( 'القائمة', 'gemr-strata' ); ?>"><span class="gemr-burger" aria-hidden="true"></span></button>
		</div>
	</div>
	<nav id="gemr-nav" class="gemr-nav" aria-label="<?php esc_attr_e( 'القائمة الرئيسية', 'gemr-strata' ); ?>">
		<div class="gemr-container">
			<?php // Phones: the search and the header buttons live in the menu panel, so the header is one row. ?>
			<div class="gemr-nav-extra">
				<form class="gemr-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<label class="screen-reader-text" for="gemr-s-m"><?php esc_html_e( 'ابحث في الموقع', 'gemr-strata' ); ?></label>
					<input id="gemr-s-m" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'ابحث في الموقع', 'gemr-strata' ); ?>">
					<button type="submit" aria-label="<?php esc_attr_e( 'بحث', 'gemr-strata' ); ?>"><?php echo gemr_strata_icon( 'search', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
				</form>
				<div class="gemr-nav-extra-btns">
					<?php foreach ( $gemr_portals as $gemr_portal ) : ?>
						<a class="gemr-btn gemr-btn-portal" href="<?php echo esc_url( $gemr_portal[1] ); ?>" rel="noopener"><?php echo gemr_strata_icon( $gemr_portal[2], 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><?php echo esc_html( $gemr_portal[0] ); ?></a>
					<?php endforeach; ?>
					<?php if ( '' !== $gemr_complaints ) : ?>
						<a class="gemr-btn" href="<?php echo esc_url( $gemr_complaints ); ?>"><?php echo gemr_strata_icon( 'message', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><?php esc_html_e( 'الشكاوى', 'gemr-strata' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'gemr-menu',
					'depth'          => 2,
					'fallback_cb'    => 'gemr_strata_menu_fallback',
				)
			);
			if ( has_nav_menu( 'utility' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'utility',
						'container'      => false,
						'menu_class'     => 'gemr-nav-util',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			}
			?>
		</div>
	</nav>
</header>
<main id="main" class="gemr-main">
