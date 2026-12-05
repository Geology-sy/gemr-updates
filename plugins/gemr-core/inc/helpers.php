<?php
/**
 * Small shared helpers.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Current language code (WPML aware), used in cache keys.
 */
function gemr_core_lang() {
	$lang = apply_filters( 'wpml_current_language', null );
	return $lang ? sanitize_key( $lang ) : sanitize_key( get_locale() );
}

/**
 * Translate a post/term id to the current language when WPML is active.
 *
 * @param int    $id   Object id.
 * @param string $type Post type or taxonomy.
 */
function gemr_core_tr_id( $id, $type ) {
	$id = (int) $id;
	if ( ! $id ) {
		return 0;
	}
	return (int) apply_filters( 'wpml_object_id', $id, $type, true );
}

/**
 * Today's date in site timezone, Y-m-d.
 */
function gemr_core_today() {
	return wp_date( 'Y-m-d' );
}

/**
 * Format a stored Y-m-d date for display (day month year).
 *
 * @param string $ymd Date.
 */
function gemr_core_format_date( $ymd ) {
	$ymd = (string) $ymd;
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) ) {
		return '';
	}
	$ts = strtotime( $ymd . ' 12:00:00' );
	return $ts ? wp_date( 'j F Y', $ts ) : '';
}

/**
 * Display date of a post (day month year).
 *
 * @param int|WP_Post|null $post Post.
 */
function gemr_core_post_date( $post = null ) {
	return get_the_date( 'j F Y', $post );
}

/**
 * Whether we are rendering for the block editor preview (REST) rather than the public site.
 */
function gemr_core_is_editor_preview() {
	return defined( 'REST_REQUEST' ) && REST_REQUEST;
}

/**
 * Return $value when it is one of the allowed tokens, otherwise the default.
 *
 * @param mixed  $value   Value.
 * @param array  $allowed Allowed values.
 * @param string $default Default.
 */
function gemr_core_pick( $value, array $allowed, $default = '' ) {
	return in_array( $value, $allowed, true ) ? $value : $default;
}

/**
 * Locate a template: theme override first (gemr-core/<path>), then the plugin copy.
 *
 * @param string $path Relative path, e.g. blocks/news.php.
 */
function gemr_core_locate( $path ) {
	$path = ltrim( str_replace( '..', '', $path ), '/' );
	$file = locate_template( array( 'gemr-core/' . $path ) );
	if ( $file ) {
		return $file;
	}
	$file = GEMR_CORE_DIR . 'templates/' . $path;
	return is_readable( $file ) ? $file : '';
}

/**
 * Icon path library (name => SVG path). Angular line icons on a 28x28 grid.
 */
function gemr_core_icon_paths() {
	return array(
		'layers'   => 'M4 10L14 5L24 10L14 15Z M4 15L14 20L24 15 M4 19L14 24L24 19',
		'cube'     => 'M14 3L23 8V20L14 25L5 20V8Z M5 8L14 13L23 8 M14 13V25',
		'document' => 'M7 3H17L22 8V25H7Z M17 3V8H22 M10 13H19 M10 17H19 M10 21H15',
		'download' => 'M7 3H17L22 8V25H7Z M17 3V8H22 M14 12V20 M10 17L14 21L18 17',
		'seal'     => 'M14 3L23 8V20L14 25L5 20V8Z M10 14L13 17L18 11',
		'contract' => 'M6 4H18L22 8V24H6Z M10 12H18 M10 16H18 M10 20L12 18L14 20L16 18L18 20',
		'flask'    => 'M11 3H17 M12 3V11L5 23L7 25H21L23 23L16 11V3 M9 18H19',
		'wave'     => 'M3 14H8L11 6L15 22L18 10L20 14H25',
		'message'  => 'M4 5H24V19H15L9 24V19H4Z M9 10H19 M9 14H16',
		'peak'     => 'M3 23L11 8L15 15L18 11L25 23Z',
		'crystal'  => 'M14 3L23 11L14 25L5 11Z M5 11H23 M10 11L14 3L18 11L14 25Z',
		'steps'    => 'M4 22H10V16H16V10H22V5',
		'table'    => 'M4 5H24V23H4Z M4 11H24 M4 17H24 M12 5V23',
		'question' => 'M14 3L23 8V20L14 25L5 20V8Z M11 11L14 9L17 11L14 14V16 M14 19V20',
		'pin'      => 'M14 3L22 9V15L14 25L6 15V9Z M14 9L17 12L14 15L11 12Z',
		'phone'    => 'M6 4H11L13 10L10 12L16 18L18 15L24 17V22L20 24L10 19L5 9Z',
		'mail'     => 'M4 7H24V21H4Z M4 7L14 15L24 7',
		'clock'    => 'M14 3L23 8V20L14 25L5 20V8Z M14 9V14L18 17',
		'building' => 'M5 25V7L14 3L23 7V25Z M10 11H12 M16 11H18 M10 16H12 M16 16H18 M12 25V20H16V25',
		'search'   => 'M11 4L18 8V16L11 20L4 16V8Z M17 17L25 25',
		'filter'   => 'M4 5H24L16 15V22L12 24V15Z',
		'info'     => 'M14 3L23 8V20L14 25L5 20V8Z M14 12V20 M14 8V9',
		'expand'   => 'M4 10V4H10 M18 4H24V10 M24 18V24H18 M10 24H4V18 M4 4L11 11 M24 4L17 11 M24 24L17 17 M4 24L11 17',
	);
}

/**
 * Human labels for icons (used by editor selects).
 */
function gemr_core_icon_labels() {
	return array(
		''         => __( 'بلا أيقونة', 'gemr-core' ),
		'layers'   => __( 'طبقات', 'gemr-core' ),
		'cube'     => __( 'بلّورة', 'gemr-core' ),
		'document' => __( 'وثيقة', 'gemr-core' ),
		'download' => __( 'تحميل', 'gemr-core' ),
		'seal'     => __( 'ترخيص', 'gemr-core' ),
		'contract' => __( 'عقد', 'gemr-core' ),
		'flask'    => __( 'مخبر', 'gemr-core' ),
		'wave'     => __( 'قياس', 'gemr-core' ),
		'message'  => __( 'رسالة', 'gemr-core' ),
		'peak'     => __( 'قمة', 'gemr-core' ),
		'crystal'  => __( 'خام', 'gemr-core' ),
		'steps'    => __( 'خطوات', 'gemr-core' ),
		'table'    => __( 'جدول', 'gemr-core' ),
		'question' => __( 'سؤال', 'gemr-core' ),
		'pin'      => __( 'موقع', 'gemr-core' ),
		'phone'    => __( 'هاتف', 'gemr-core' ),
		'mail'     => __( 'بريد', 'gemr-core' ),
		'clock'    => __( 'وقت', 'gemr-core' ),
		'building' => __( 'مبنى', 'gemr-core' ),
		'search'   => __( 'بحث', 'gemr-core' ),
	);
}

/**
 * Inline stroke icon (decorative, currentColor).
 *
 * @param string $name Icon name.
 * @param int    $size Pixel size.
 */
function gemr_core_icon( $name, $size = 28 ) {
	$paths = gemr_core_icon_paths();
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	$size = max( 12, (int) $size );
	return sprintf(
		'<svg class="gemr-icon" width="%1$d" height="%1$d" viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false"><path d="%2$s"/></svg>',
		$size,
		esc_attr( $paths[ $name ] )
	);
}

/**
 * Render a link button only when both its label and URL exist (empty buttons are never drawn).
 *
 * @param string $text  Label.
 * @param string $url   URL.
 * @param string $class CSS classes.
 */
function gemr_core_button( $text, $url, $class = 'gemr-btn' ) {
	$text = is_string( $text ) ? trim( $text ) : '';
	$url  = is_string( $url ) ? trim( $url ) : '';
	if ( '' === $text || '' === $url ) {
		return '';
	}
	return sprintf( '<a class="%s" href="%s">%s</a>', esc_attr( $class ), esc_url( $url ), esc_html( $text ) );
}

/**
 * Levantine month names for Arabic (كانون الثاني … كانون الأول), as used in Syrian official writing.
 * WordPress ships the Arabic locale with the Egyptian-style names (يناير …). Filterable.
 */
function gemr_core_levantine_months() {
	global $wp_locale;
	if ( ! is_object( $wp_locale ) || 'ar' !== substr( determine_locale(), 0, 2 ) || ! apply_filters( 'gemr_core_levantine_months', true ) ) {
		return;
	}
	$names = array(
		'01' => 'كانون الثاني',
		'02' => 'شباط',
		'03' => 'آذار',
		'04' => 'نيسان',
		'05' => 'أيار',
		'06' => 'حزيران',
		'07' => 'تموز',
		'08' => 'آب',
		'09' => 'أيلول',
		'10' => 'تشرين الأول',
		'11' => 'تشرين الثاني',
		'12' => 'كانون الأول',
	);
	$old   = $wp_locale->month;
	foreach ( $names as $num => $name ) {
		$previous = $old[ $num ] ?? '';
		unset( $wp_locale->month_abbrev[ $previous ] );
		$wp_locale->month[ $num ]          = $name;
		$wp_locale->month_genitive[ $num ] = $name;
		$wp_locale->month_abbrev[ $name ]  = $name;
	}
}
add_action( 'init', 'gemr_core_levantine_months', 2 );
add_action( 'change_locale', 'gemr_core_levantine_months', 20 );

/**
 * The plugin's styles and scripts are kept by browsers for a year (assets/.htaccess), so their address
 * carries the file's date as well as the release: a changed file is fetched again even within a release.
 *
 * @param string $src Address of a style or script.
 */
function gemr_core_asset_version( $src ) {
	if ( 0 !== strpos( (string) $src, GEMR_CORE_URL ) ) {
		return $src;
	}
	$file = GEMR_CORE_DIR . strtok( substr( (string) $src, strlen( GEMR_CORE_URL ) ), '?' );
	return is_readable( $file ) ? add_query_arg( 'ver', GEMR_CORE_VERSION . '.' . filemtime( $file ), $src ) : $src;
}
add_filter( 'style_loader_src', 'gemr_core_asset_version' );
add_filter( 'script_loader_src', 'gemr_core_asset_version' );

/* -------------------------------------------------------------------------- */
/* Admin screens: in the theme's "Site settings" menu when it offers one       */
/* -------------------------------------------------------------------------- */

/**
 * The menu the site's settings screens go under: the theme's settings hub when it registers one
 * (filter gemr_settings_parent), otherwise WordPress's Settings or Tools menu as before.
 *
 * @param string $fallback options-general.php or tools.php.
 */
function gemr_core_settings_parent( $fallback = 'options-general.php' ) {
	$parent = (string) apply_filters( 'gemr_settings_parent', '' );
	return '' !== $parent ? $parent : $fallback;
}

/**
 * Registers a settings screen (in place of add_options_page / add_management_page).
 *
 * @param string   $title    Title.
 * @param string   $cap      Capability.
 * @param string   $slug     Page slug.
 * @param callable $callback Renders the screen.
 * @param string   $fallback Menu without the hub.
 * @return string|false Page hook.
 */
function gemr_core_add_page( $title, $cap, $slug, $callback, $fallback = 'options-general.php' ) {
	return add_submenu_page( gemr_core_settings_parent( $fallback ), $title, $title, $cap, $slug, $callback );
}

/**
 * Base address of the settings screens (add ?page=… to it).
 *
 * @param string $fallback Menu file without the hub.
 */
function gemr_core_admin_base( $fallback = 'options-general.php' ) {
	return admin_url( '' !== (string) apply_filters( 'gemr_settings_parent', '' ) ? 'admin.php' : $fallback );
}

/**
 * Address of a settings screen.
 *
 * @param string $slug     Page slug.
 * @param array  $args     More query arguments.
 * @param string $fallback Menu file without the hub.
 */
function gemr_core_page_url( $slug, array $args = array(), $fallback = 'options-general.php' ) {
	return add_query_arg( array_merge( array( 'page' => $slug ), $args ), gemr_core_admin_base( $fallback ) );
}

/**
 * Whether an admin page hook is the given settings screen, whatever menu it sits in.
 *
 * @param string $hook Hook suffix from admin_enqueue_scripts.
 * @param string $slug Page slug.
 */
function gemr_core_on_page( $hook, $slug ) {
	return str_ends_with( (string) $hook, '_page_' . $slug );
}

/**
 * Published items of a type in the language of the page (wp_count_posts() counts every language).
 *
 * @param string $type Post type.
 */
function gemr_core_count_published( $type ) {
	$query = new WP_Query(
		array(
			'post_type'              => $type,
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	return (int) $query->found_posts;
}
