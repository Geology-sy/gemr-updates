<?php
/**
 * GEMR Strata theme bootstrap.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

define( 'GEMR_STRATA_VERSION', '1.0.1' );

require get_template_directory() . '/inc/setup.php';
require get_template_directory() . '/inc/assets.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/layouts.php';
require get_template_directory() . '/inc/not-found.php';
require get_template_directory() . '/inc/org.php';
require get_template_directory() . '/inc/hub.php'; // Site settings: every setting of the site in one menu.
