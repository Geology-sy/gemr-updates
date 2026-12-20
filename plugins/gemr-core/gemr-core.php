<?php
/**
 * Plugin Name:       GEMR Core
 * Description:       أنواع المحتوى والتصنيفات والحقول والأقسام (البلوكات) الخاصة بموقع المؤسسة العامة للجيولوجيا والثروة المعدنية. البيانات كلها بصيغ ووردبريس القياسية وتبقى عند تغيير القالب.
 * Version:           1.35.1
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            المؤسسة العامة للجيولوجيا والثروة المعدنية
 * License:           GPL-2.0-or-later
 * Text Domain:       gemr-core
 * Update URI:        https://github.com/Geology-sy/gemr-updates
 * Domain Path:       /languages
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

define( 'GEMR_CORE_VERSION', '1.35.1' );
define( 'GEMR_CORE_FILE', __FILE__ );
define( 'GEMR_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'GEMR_CORE_URL', plugin_dir_url( __FILE__ ) );

$gemr_core_modules = array(
	'helpers',
	'settings',
	'post-types',
	'taxonomies',
	'fields',
	'lists',
	'layouts',
	'meta-boxes',
	'term-sync',
	'cache',
	'queries',
	'geomap',
	'map-admin',
	'search',
	'site-admin',
	'languages',
	'translation',
	'updater',
	'content',
	'blocks',
	'seo',
	'llms',
	'facebook',
	'security',
	'audit',
	'backup',
	'access',
	'complaints',
	'complaints-team',
	'redirects',
	'redirect-rules',
	'structure',
	'seed',
	'logs',
	'tools',
);
foreach ( $gemr_core_modules as $gemr_core_module ) {
	require_once GEMR_CORE_DIR . 'inc/' . $gemr_core_module . '.php';
}
unset( $gemr_core_modules, $gemr_core_module );

/**
 * Load translations (Arabic is the source language; other locales ship as .l10n.php/.mo files).
 */
function gemr_core_load_textdomain() {
	load_plugin_textdomain( 'gemr-core', false, dirname( plugin_basename( GEMR_CORE_FILE ) ) . '/languages' );
}
add_action( 'init', 'gemr_core_load_textdomain', 1 );

/**
 * Activation: register content model, seed fixed terms, flush rewrite rules.
 */
function gemr_core_activate() {
	gemr_core_register_post_types();
	gemr_core_register_taxonomies();
	gemr_core_seed_terms();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'gemr_core_activate' );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
