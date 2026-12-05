<?php
/**
 * Page parts (Settings > Page parts): order, visibility and headings of the parts of the pages that
 * the theme draws itself (governorate, ore, directorate). The theme declares the pages and their parts
 * through the gemr_core_layout_defs filter; this module stores the choices and hands them back.
 *
 * Stored in the option gemr_core_layouts:
 *   page => [ order => [keys], hidden => [key => true], headings => [lang => [key => heading]] ]
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages and their parts, as declared by the theme:
 *   page => [ title, parts => [ key => [ label, column (main|aside), heading (null: none, '': automatic), required ] ] ]
 *
 * @return array<string,array>
 */
function gemr_core_layout_defs() {
	/**
	 * Pages whose parts can be arranged from the dashboard.
	 *
	 * @param array $defs Pages.
	 */
	$defs = apply_filters( 'gemr_core_layout_defs', array() );
	return is_array( $defs ) ? $defs : array();
}

/**
 * Saved choices of one page.
 *
 * @param string $page Page id.
 * @return array<string,array>
 */
function gemr_core_layout_config( $page ) {
	$all = (array) get_option( 'gemr_core_layouts', array() );
	$cfg = isset( $all[ $page ] ) && is_array( $all[ $page ] ) ? $all[ $page ] : array();
	return array(
		'order'    => array_values( array_filter( (array) ( $cfg['order'] ?? array() ), 'is_string' ) ),
		'hidden'   => (array) ( $cfg['hidden'] ?? array() ),
		'headings' => (array) ( $cfg['headings'] ?? array() ),
	);
}

/**
 * Parts of a page in the saved order, hidden ones included, optionally for one column.
 *
 * @param string $page   Page id.
 * @param string $column main, aside or '' for both.
 * @return array<string,array> key => part definition.
 */
function gemr_core_layout_parts( $page, $column = '' ) {
	$defs  = gemr_core_layout_defs();
	$parts = (array) ( $defs[ $page ]['parts'] ?? array() );
	$cfg   = gemr_core_layout_config( $page );
	$keys  = array_values( array_intersect( $cfg['order'], array_map( 'strval', array_keys( $parts ) ) ) );
	$prev  = null;
	foreach ( array_map( 'strval', array_keys( $parts ) ) as $key ) { // A part added later goes after its neighbour, not to the end.
		if ( ! in_array( $key, $keys, true ) ) {
			array_splice( $keys, null === $prev ? 0 : (int) array_search( $prev, $keys, true ) + 1, 0, array( $key ) );
		}
		$prev = $key;
	}
	$out = array();
	foreach ( $keys as $key ) {
		$part = (array) $parts[ $key ];
		if ( '' !== $column && ( $part['column'] ?? 'main' ) !== $column ) {
			continue;
		}
		$out[ $key ] = $part;
	}
	return $out;
}

/**
 * Visible parts of a page, in order, with their heading in the current language.
 *
 * @param string $page   Page id.
 * @param string $column main, aside or '' for both.
 * @return array<string,array{heading:string,custom:bool}>
 */
function gemr_core_layout( $page, $column = '' ) {
	$cfg      = gemr_core_layout_config( $page );
	$headings = (array) ( $cfg['headings'][ gemr_core_lang() ] ?? array() );
	$out      = array();
	foreach ( gemr_core_layout_parts( $page, $column ) as $key => $part ) {
		if ( ! empty( $cfg['hidden'][ $key ] ) && empty( $part['required'] ) ) {
			continue;
		}
		$custom      = isset( $part['heading'] ) ? trim( (string) ( $headings[ $key ] ?? '' ) ) : '';
		$out[ $key ] = array(
			'heading' => '' !== $custom ? $custom : (string) ( $part['heading'] ?? '' ),
			'custom'  => '' !== $custom,
		);
	}
	return $out;
}

/* -------------------------------------------------------------------------- */
/* Settings > Page parts                                                      */
/* -------------------------------------------------------------------------- */

/**
 * Menu entry.
 */
function gemr_core_layouts_menu() {
	add_options_page( __( 'أجزاء الصفحات', 'gemr-core' ), __( 'أجزاء الصفحات', 'gemr-core' ), 'manage_options', 'gemr-core-layouts', 'gemr_core_layouts_page' );
}
add_action( 'admin_menu', 'gemr_core_layouts_menu' );

/**
 * Scripts of the screen (editable rows).
 *
 * @param string $hook Admin page hook.
 */
function gemr_core_layouts_assets( $hook ) {
	if ( 'settings_page_gemr-core-layouts' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'gemr-core-admin', GEMR_CORE_URL . 'assets/css/admin.css', array(), GEMR_CORE_VERSION );
	wp_enqueue_script( 'gemr-core-map-admin', GEMR_CORE_URL . 'assets/js/map-admin.js', array(), GEMR_CORE_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'gemr_core_layouts_assets' );

/**
 * Saves one page for one language.
 */
function gemr_core_layouts_save() {
	if ( ! isset( $_POST['gemr_core_layouts_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_layouts_nonce'] ) ), 'gemr_core_layouts' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	$page  = isset( $_POST['gemr_layout_page'] ) ? sanitize_key( wp_unslash( $_POST['gemr_layout_page'] ) ) : '';
	$langs = gemr_core_ui_languages();
	$lang  = isset( $_POST['gemr_layout_lang'] ) ? sanitize_key( wp_unslash( $_POST['gemr_layout_lang'] ) ) : '';
	$defs  = gemr_core_layout_defs();
	if ( ! isset( $defs[ $page ] ) || ! isset( $langs[ $lang ] ) ) {
		return;
	}
	$back  = add_query_arg(
		array(
			'page'   => 'gemr-core-layouts',
			'layout' => $page,
			'lang'   => $lang,
		),
		admin_url( 'options-general.php' )
	);
	$parts = (array) $defs[ $page ]['parts'];
	$rows  = array();
	foreach ( array( 'gemr_layout_main', 'gemr_layout_aside' ) as $field ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, every value is sanitised below.
		$set = isset( $_POST[ $field ] ) ? json_decode( wp_unslash( $_POST[ $field ] ), true ) : array();
		if ( null === $set ) {
			wp_safe_redirect( add_query_arg( 'gemr_msg', 'nojs', $back ) );
			exit;
		}
		$rows = array_merge( $rows, (array) $set );
	}
	$cfg      = gemr_core_layout_config( $page );
	$order    = array();
	$hidden   = array();
	$headings = array();
	foreach ( $rows as $row ) {
		$key = sanitize_key( (string) ( $row['key'] ?? '' ) );
		if ( ! isset( $parts[ $key ] ) || in_array( $key, $order, true ) ) {
			continue;
		}
		$order[] = $key;
		if ( ! empty( $row['hidden'] ) && empty( $parts[ $key ]['required'] ) ) {
			$hidden[ $key ] = true;
		}
		$heading = trim( sanitize_text_field( (string) ( $row['heading'] ?? '' ) ) );
		if ( '' !== $heading && isset( $parts[ $key ]['heading'] ) && $heading !== (string) $parts[ $key ]['heading'] ) {
			$headings[ $key ] = $heading;
		}
	}
	$cfg['order']             = $order;
	$cfg['hidden']            = $hidden;
	$cfg['headings'][ $lang ] = $headings;
	$all                      = (array) get_option( 'gemr_core_layouts', array() );
	$all[ $page ]             = $cfg;
	update_option( 'gemr_core_layouts', $all );
	gemr_core_cache_flush();
	wp_safe_redirect( add_query_arg( 'gemr_msg', 'saved', $back ) );
	exit;
}
add_action( 'admin_init', 'gemr_core_layouts_save' );

/**
 * Puts the page's original order back (all languages' headings are kept).
 */
function gemr_core_layouts_reset() {
	if ( ! isset( $_GET['gemr_layout_reset'], $_GET['_wpnonce'] ) ) {
		return;
	}
	$page = sanitize_key( wp_unslash( $_GET['gemr_layout_reset'] ) );
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'gemr_layout_reset_' . $page ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	$all = (array) get_option( 'gemr_core_layouts', array() );
	if ( isset( $all[ $page ] ) ) {
		$all[ $page ]['order']  = array();
		$all[ $page ]['hidden'] = array();
		update_option( 'gemr_core_layouts', $all );
		gemr_core_cache_flush();
	}
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'     => 'gemr-core-layouts',
				'layout'   => $page,
				'gemr_msg' => 'reset',
			),
			admin_url( 'options-general.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'gemr_core_layouts_reset' );

/**
 * The screen.
 */
function gemr_core_layouts_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$defs  = gemr_core_layout_defs();
	$langs = gemr_core_ui_languages();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	$page = isset( $_GET['layout'] ) ? sanitize_key( wp_unslash( $_GET['layout'] ) ) : '';
	$lang = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '';
	$msg  = isset( $_GET['gemr_msg'] ) ? sanitize_key( wp_unslash( $_GET['gemr_msg'] ) ) : '';
	// phpcs:enable
	echo '<div class="wrap gemr-lists-admin"><h1>' . esc_html__( 'أجزاء الصفحات', 'gemr-core' ) . '</h1>';
	if ( ! $defs ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'القالب المفعّل لا يعرّف أجزاء صفحات. فعّل قالب GEMR Strata.', 'gemr-core' ) . '</p></div></div>';
		return;
	}
	if ( ! isset( $defs[ $page ] ) ) {
		$page = (string) array_key_first( $defs );
	}
	if ( ! isset( $langs[ $lang ] ) ) {
		$lang = isset( $langs[ gemr_core_lang() ] ) ? gemr_core_lang() : (string) array_key_first( $langs );
	}
	$cfg      = gemr_core_layout_config( $page );
	$headings = (array) ( $cfg['headings'][ $lang ] ?? array() );
	$link     = static function ( $p, $l ) {
		return add_query_arg(
			array(
				'page'   => 'gemr-core-layouts',
				'layout' => $p,
				'lang'   => $l,
			),
			admin_url( 'options-general.php' )
		);
	};
	if ( 'saved' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'حُفظ ترتيب الصفحة.', 'gemr-core' ) . '</p></div>';
	} elseif ( 'reset' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'عاد الترتيب الأصلي وظهرت كل الأجزاء. العناوين المخصّصة بقيت كما هي.', 'gemr-core' ) . '</p></div>';
	} elseif ( 'nojs' === $msg ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'لم يُحفظ شيء: لم تصل البيانات. حدّث الصفحة وحاول مرة ثانية.', 'gemr-core' ) . '</p></div>';
	}
	echo '<p>' . esc_html__( 'رتّب أجزاء الصفحات بالأسهم، أو أخفِ جزءاً، أو غيّر عنوانه. الترتيب واحد لكل اللغات، والعناوين لكل لغة. الجزء الفارغ لا يظهر أصلاً، فلا داعي لإخفائه.', 'gemr-core' ) . '</p>';

	echo '<nav class="nav-tab-wrapper">';
	foreach ( $defs as $p => $def ) {
		printf( '<a class="nav-tab%s" href="%s">%s</a>', $p === $page ? ' nav-tab-active' : '', esc_url( $link( $p, $lang ) ), esc_html( (string) ( $def['title'] ?? $p ) ) );
	}
	echo '</nav>';
	if ( count( $langs ) > 1 ) {
		echo '<p>' . esc_html__( 'لغة العناوين:', 'gemr-core' );
		foreach ( $langs as $code => $name ) {
			printf( ' <a class="button%s" href="%s">%s</a>', $code === $lang ? ' button-primary' : '', esc_url( $link( $page, $code ) ), esc_html( $name ) );
		}
		echo '</p>';
	}
	if ( ! empty( $defs[ $page ]['note'] ) ) {
		echo '<p class="description">' . esc_html( (string) $defs[ $page ]['note'] ) . '</p>';
	}

	echo '<form method="post">';
	wp_nonce_field( 'gemr_core_layouts', 'gemr_core_layouts_nonce' );
	printf( '<input type="hidden" name="gemr_layout_page" value="%s"><input type="hidden" name="gemr_layout_lang" value="%s">', esc_attr( $page ), esc_attr( $lang ) );
	$columns = array(
		'main'  => __( 'العمود الرئيسي', 'gemr-core' ),
		'aside' => __( 'العمود الجانبي', 'gemr-core' ),
	);
	foreach ( $columns as $column => $column_title ) {
		$parts = gemr_core_layout_parts( $page, $column );
		if ( ! $parts ) {
			continue;
		}
		if ( 'aside' === $column || count( gemr_core_layout_parts( $page, 'aside' ) ) ) {
			echo '<h2>' . esc_html( $column_title ) . '</h2>';
		}
		echo '<div data-gemr-rows><input type="hidden" name="gemr_layout_' . esc_attr( $column ) . '" data-gemr-json>';
		echo '<table class="widefat striped gemr-rows-table" style="max-width:900px"><thead><tr><th style="width:56px"></th><th>' . esc_html__( 'الجزء', 'gemr-core' ) . '</th><th>' . esc_html__( 'العنوان الظاهر', 'gemr-core' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $parts as $key => $part ) {
			echo '<tr>';
			echo '<td class="gemr-list-move"><button type="button" class="button-link" data-gemr-up aria-label="' . esc_attr__( 'أعلى', 'gemr-core' ) . '">▲</button> <button type="button" class="button-link" data-gemr-down aria-label="' . esc_attr__( 'أسفل', 'gemr-core' ) . '">▼</button></td>';
			echo '<td><input type="hidden" data-k="key" value="' . esc_attr( $key ) . '"><strong>' . esc_html( (string) ( $part['label'] ?? $key ) ) . '</strong>';
			if ( ! empty( $part['help'] ) ) {
				echo '<br><span class="description">' . esc_html( (string) $part['help'] ) . '</span>';
			}
			echo '</td><td>';
			if ( isset( $part['heading'] ) ) {
				$placeholder = '' !== (string) $part['heading'] ? (string) $part['heading'] : __( 'تلقائي', 'gemr-core' );
				printf( '<input type="text" data-k="heading" value="%s" placeholder="%s">', esc_attr( (string) ( $headings[ $key ] ?? '' ) ), esc_attr( $placeholder ) );
			} else {
				echo '<span class="description">' . esc_html__( 'بلا عنوان', 'gemr-core' ) . '</span>';
			}
			echo '</td><td>';
			if ( empty( $part['required'] ) ) {
				printf( '<label><input type="checkbox" data-k="hidden" value="1"%s> %s</label>', checked( ! empty( $cfg['hidden'][ $key ] ), true, false ), esc_html__( 'مخفي', 'gemr-core' ) );
			} else {
				echo '<span class="description">' . esc_html__( 'دائماً ظاهر', 'gemr-core' ) . '</span>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
	echo '<p class="description">' . esc_html__( 'خانة العنوان الفارغة تعني العنوان الأصلي (الظاهر باهتاً). «تلقائي» يعني أن العنوان يتغير حسب الصفحة، مثل نوع الجهات التابعة لمديرية.', 'gemr-core' ) . '</p>';
	submit_button( __( 'حفظ الترتيب', 'gemr-core' ) );
	$reset = wp_nonce_url(
		add_query_arg(
			array(
				'page'              => 'gemr-core-layouts',
				'gemr_layout_reset' => $page,
			),
			admin_url( 'options-general.php' )
		),
		'gemr_layout_reset_' . $page
	);
	echo '<p><a href="' . esc_url( $reset ) . '" data-gemr-confirm="' . esc_attr__( 'إرجاع الترتيب الأصلي وإظهار كل الأجزاء؟', 'gemr-core' ) . '">' . esc_html__( 'إرجاع الترتيب الأصلي', 'gemr-core' ) . '</a></p>';
	echo '</form></div>';
}
