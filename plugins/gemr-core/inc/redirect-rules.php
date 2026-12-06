<?php
/**
 * Redirects edited from the dashboard (Settings > Redirects):
 *
 *  1. A table of old address -> new address, for addresses no imported item remembers (old
 *     categories, renamed pages…). A trailing * covers everything under a path (/category/news-ar/*
 *     also covers its pages 2, 3…). An old address with ?query matches that exact query.
 *  2. The missing-addresses log (gemr_core_log_404, filled by logs.php from real visitors only)
 *     shown next to the table, so a useful one is redirected with one click.
 *  3. The old site's address: whatever is still missing is sent to the same path there (302), so
 *     old links from search engines and social media keep opening, at least on the old site.
 *
 * Order on a "not found" request: this table (priority 0), the addresses imported items remember
 * (redirects.php, 1), WordPress's own guess (redirect_canonical, 10), the old site (20).
 * Pages that exist are never redirected.
 *
 * Stored in gemr_core_redirects = [ old => url, rules => [ [from, to, code] ] ],
 * use counts in gemr_core_redirect_hits (not autoloaded).
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings; the old site's known addresses are filled in on first use.
 *
 * @return array{old:string,rules:array<int,array{from:string,to:string,code:int}>}
 */
function gemr_core_redirect_settings() {
	$saved = get_option( 'gemr_core_redirects', null );
	if ( ! is_array( $saved ) ) {
		$saved = array(
			'old'   => '',
			'rules' => gemr_core_redirect_defaults(),
		);
		add_option( 'gemr_core_redirects', $saved );
	}
	return array(
		'old'   => (string) ( $saved['old'] ?? '' ),
		'rules' => array_values( array_filter( (array) ( $saved['rules'] ?? array() ), 'is_array' ) ),
	);
}

/**
 * Old site addresses that no imported item remembers (site check of December 2026).
 *
 * @return array<int,array{from:string,to:string,code:int}>
 */
function gemr_core_redirect_defaults() {
	$map = array(
		'/home-ar/'                              => '/',
		'/en/'                                   => '/',
		'/contact-us/'                           => '/contact/',
		'/contact-us-ar/'                        => '/contact/',
		'/reb/'                                  => '/units/laboratories/',
		'/dwonload/'                             => '/publications/',
		'/مكتب-المدير-العام/'                    => '/units/director-general-office/',
		'/مكتب-المدير-العام-2/'                  => '/units/director-general-office/',
		'/إجراءات-الحصول-على-التراخيص-المقلعية/' => '/procedures/',
		'/الإجراءات-الخاصة-بمشاريع-الاسمنت/'     => '/procedures/',
		'/الإجراءات-الخاصة-بالمشاريع-الاستثما/'  => '/procedures/',
		'/توزع-الخامات-2/'                       => '/minerals-map/',
		'/بنك-المعلومات-الجيولوجي-الرقمي-2/'     => '/geobank/',
		'/خدمات-الحكومة-الالكترونية/'            => '/services/',
		'/category/news-ar/*'                    => '/news/',
		'/category/news-en/*'                    => '/news/',
		'/category/أخبار-بارزة/*'                => '/news/',
		'/category/نشاطات-المؤسسة/*'             => '/news/',
		'/category/ندوات-ومؤتمرات/*'             => '/news/',
		'/category/ads2/*'                       => '/tenders/',
		'/category/إعلانات-و-مناقصات/*'          => '/tenders/',
		'/category/مشاريع-المؤسسة/*'             => '/opportunities/',
		'/category/projectsar/*'                 => '/opportunities/',
		'/category/الاستثمار-التعديني/*'         => '/opportunities/',
		'/category/القولنين/*'                   => '/laws/',
		'/category/rule/*'                       => '/laws/',
		'/category/الخدمات/*'                    => '/services/',
		'/category/الخرائط/*'                    => '/minerals-map/',
		'/category/oremap/*'                     => '/minerals-map/',
		'/category/directory_of_ores_ar/*'       => '/ores/',
		'/category/directory_of_ores_en/*'       => '/ores/',
		'/category/mineral_resources_ar/*'       => '/ores/',
		'/category/دوائر-المؤسسة/*'              => '/units/',
		'/category/مديرية-المخابر/*'             => '/units/laboratories/',
		'/category/مديرية-التخطيط/*'             => '/units/planning/',
	);
	$out = array();
	foreach ( $map as $from => $to ) {
		$out[] = array(
			'from' => $from,
			'to'   => $to,
			'code' => 301,
		);
	}
	return $out;
}

/**
 * The request relative to the site, normalised like the stored rules.
 *
 * @return array{0:string,1:string} Path, and path?query.
 */
function gemr_core_redirect_request() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared, never printed.
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$qs   = (string) wp_parse_url( $uri, PHP_URL_QUERY );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $home && '/' !== $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) - 1 );
	}
	$path = gemr_core_normalize_path( $path );
	return array( $path, '' !== $qs ? $path . '?' . strtolower( rawurldecode( $qs ) ) : $path );
}

/**
 * Normalises an old address typed in the table: a path, or a full address of the old or new site.
 *
 * @param string $from Typed value.
 */
function gemr_core_redirect_clean_from( $from ) {
	$from = trim( (string) $from );
	$from = (string) preg_replace( '#^https?://[^/?]+#i', '', $from );
	$star = '*' === substr( $from, -1 );
	$from = rtrim( $from, '*' );
	$qs   = '';
	if ( false !== strpos( $from, '?' ) ) {
		list( $from, $qs ) = explode( '?', $from, 2 );
		$star              = false; // A query is matched exactly.
	}
	$from = gemr_core_normalize_path( $from );
	if ( '/' === $from && '' === $qs ) {
		return ''; // The home page exists; never redirect it.
	}
	return $from . ( '' !== $qs ? '?' . strtolower( rawurldecode( $qs ) ) : '' ) . ( $star ? '*' : '' );
}

/**
 * The rule matching a request: an exact address first, then the longest matching prefix.
 *
 * @param string $path      Normalised path.
 * @param string $with_args Path with its query.
 * @return array{from:string,to:string,code:int}|null
 */
function gemr_core_redirect_match( $path, $with_args ) {
	$best = null;
	foreach ( gemr_core_redirect_settings()['rules'] as $rule ) {
		$from = (string) $rule['from'];
		if ( $from === $with_args || ( $from === $path && false === strpos( $from, '?' ) ) ) {
			return $rule;
		}
		if ( '*' === substr( $from, -1 ) ) {
			$prefix = substr( $from, 0, -1 );
			if ( 0 === strpos( $path, $prefix ) && ( ! $best || strlen( $from ) > strlen( $best['from'] ) ) ) {
				$best = $rule;
			}
		}
	}
	return $best;
}

/**
 * 1. The table, before anything else on a "not found" request.
 */
function gemr_core_redirect_rules() {
	if ( ! is_404() || is_admin() ) {
		return;
	}
	list( $path, $with_args ) = gemr_core_redirect_request();
	$rule                     = gemr_core_redirect_match( $path, $with_args );
	if ( ! $rule ) {
		return;
	}
	$to   = (string) $rule['to'];
	$to   = preg_match( '#^https?://#i', $to ) ? $to : home_url( $to );
	$same = (string) wp_parse_url( $to, PHP_URL_HOST ) === (string) wp_parse_url( home_url(), PHP_URL_HOST );
	if ( $same && gemr_core_normalize_path( (string) wp_parse_url( $to, PHP_URL_PATH ) ) === $path ) {
		return; // Would loop.
	}
	$hits                  = get_option( 'gemr_core_redirect_hits', array() );
	$hits                  = is_array( $hits ) ? $hits : array();
	$hits[ $rule['from'] ] = (int) ( $hits[ $rule['from'] ] ?? 0 ) + 1;
	update_option( 'gemr_core_redirect_hits', $hits, false );
	wp_redirect( $to, 302 === (int) $rule['code'] ? 302 : 301, 'GEMR Core' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- target typed by an administrator.
	exit;
}
add_action( 'template_redirect', 'gemr_core_redirect_rules', 0 );

/**
 * Whether a missing address is a scanner probing for weaknesses: not worth sending to the old site.
 *
 * @param string $path Normalised path.
 */
function gemr_core_redirect_is_probe( $path ) {
	return (bool) preg_match( '#\.(php\d?|env|ini|log|sql|bak|old|swp|tar|gz|rar|7z|asp|aspx|jsp|cgi|sh|ya?ml|git)/$|^/(wp-admin|wp-includes|wp-login|wp-json|xmlrpc|cgi-bin|\.well-known|\.git|\.env|vendor|phpmyadmin|wp-content/plugins|wp-content/themes)/#i', $path );
}

/**
 * 3. Still missing after WordPress's own guess: open the same address on the old site.
 */
function gemr_core_redirect_fallback() {
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	$old    = gemr_core_redirect_settings()['old'];
	if ( '' === $old || ! is_404() || is_admin() || ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
		return;
	}
	list( $path, $with_args ) = gemr_core_redirect_request();
	if ( '/' === $with_args || strlen( $with_args ) > 400 || gemr_core_redirect_is_probe( $path ) ) {
		return;
	}
	if ( function_exists( 'gemr_core_log_request' ) ) {
		gemr_core_log_request( true ); // Still listed among the missing addresses, marked as sent on.
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passed on as an address, cleaned by wp_redirect.
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $home && '/' !== $home && 0 === strpos( $uri, $home ) ) {
		$uri = substr( $uri, strlen( $home ) - 1 );
	}
	wp_redirect( $old . '/' . ltrim( $uri, '/' ), 302, 'GEMR Core' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the old site, set by an administrator.
	exit;
}
add_action( 'template_redirect', 'gemr_core_redirect_fallback', 20 );

/* -------------------------------------------------------------------------- */
/* Settings > Redirects                                                        */
/* -------------------------------------------------------------------------- */

/**
 * Menu entry.
 */
function gemr_core_redirect_menu() {
	gemr_core_add_page( __( 'التحويلات', 'gemr-core' ), 'manage_options', 'gemr-core-redirects', 'gemr_core_redirect_page' );
}
add_action( 'admin_menu', 'gemr_core_redirect_menu' );

/**
 * Scripts of the screen.
 *
 * @param string $hook Admin page hook.
 */
function gemr_core_redirect_assets( $hook ) {
	if ( gemr_core_on_page( $hook, 'gemr-core-redirects' ) ) {
		wp_enqueue_style( 'gemr-core-admin', GEMR_CORE_URL . 'assets/css/admin.css', array(), GEMR_CORE_VERSION );
		wp_enqueue_script( 'gemr-core-map-admin', GEMR_CORE_URL . 'assets/js/map-admin.js', array(), GEMR_CORE_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'gemr_core_redirect_assets' );

/**
 * Saves the screen.
 */
function gemr_core_redirect_save() {
	if ( ! isset( $_POST['gemr_core_redirects_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_redirects_nonce'] ) ), 'gemr_core_redirects' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	$back = gemr_core_page_url( 'gemr-core-redirects' );
	if ( isset( $_POST['gemr_clear_log'] ) ) {
		delete_option( 'gemr_core_log_404' );
		wp_safe_redirect( add_query_arg( 'gemr_msg', 'cleared', $back ) );
		exit;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON; every value is sanitised below.
	$rows = isset( $_POST['gemr_redirects_json'] ) ? json_decode( wp_unslash( $_POST['gemr_redirects_json'] ), true ) : null;
	if ( ! is_array( $rows ) ) {
		wp_safe_redirect( add_query_arg( 'gemr_msg', 'nojs', $back ) );
		exit;
	}
	$rules   = array();
	$skipped = 0;
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$typed = trim( sanitize_text_field( (string) ( $row['from'] ?? '' ) ) );
		$to    = trim( sanitize_text_field( (string) ( $row['to'] ?? '' ) ) );
		if ( '' === $typed && '' === $to ) {
			continue; // An empty row.
		}
		$from = gemr_core_redirect_clean_from( $typed );
		$to   = preg_match( '#^https?://#i', $to ) ? esc_url_raw( $to ) : ( '' !== $to ? '/' . ltrim( $to, '/' ) : '' );
		$self = '' !== $to && '/' === $to[0] && rtrim( $from, '*' ) === gemr_core_normalize_path( (string) wp_parse_url( $to, PHP_URL_PATH ) );
		if ( '' === $from || '' === $to || isset( $rules[ $from ] ) || $self ) {
			++$skipped; // Incomplete, repeated, or pointing to itself.
			continue;
		}
		$rules[ $from ] = array(
			'from' => $from,
			'to'   => $to,
			'code' => 302 === (int) ( $row['code'] ?? 301 ) ? 302 : 301,
		);
	}
	$old = isset( $_POST['gemr_old_site'] ) ? esc_url_raw( trim( sanitize_text_field( wp_unslash( $_POST['gemr_old_site'] ) ) ), array( 'https', 'http' ) ) : '';
	$old = untrailingslashit( (string) preg_replace( '#^(https?://[^/?\#]+).*$#i', '$1', $old ) ); // The site, without a path.
	$bad = '' !== $old && strtolower( (string) wp_parse_url( $old, PHP_URL_HOST ) ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( $bad ) {
		$old = ''; // Sending missing pages to this same site would loop.
	}
	update_option(
		'gemr_core_redirects',
		array(
			'old'   => $old,
			'rules' => array_values( $rules ),
		)
	);
	$hits = get_option( 'gemr_core_redirect_hits', array() );
	if ( is_array( $hits ) ) {
		update_option( 'gemr_core_redirect_hits', array_intersect_key( $hits, $rules ), false );
	}
	gemr_core_audit(
		'redirects_saved',
		'option',
		0,
		array(
			'rules' => count( $rules ),
			'old'   => $old,
		)
	);
	wp_safe_redirect(
		add_query_arg(
			array(
				'gemr_msg'  => $bad ? 'samesite' : 'saved',
				'gemr_skip' => $skipped,
			),
			$back
		)
	);
	exit;
}
add_action( 'admin_init', 'gemr_core_redirect_save' );

/**
 * The screen.
 */
function gemr_core_redirect_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$cfg  = gemr_core_redirect_settings();
	$hits = get_option( 'gemr_core_redirect_hits', array() );
	$hits = is_array( $hits ) ? $hits : array();
	$log  = get_option( 'gemr_core_log_404', array() );
	$log  = is_array( $log ) ? $log : array();
	uasort(
		$log,
		static function ( $a, $b ) {
			return array( (int) ( $b['n'] ?? 0 ), (int) ( $b['t'] ?? 0 ) ) <=> array( (int) ( $a['n'] ?? 0 ), (int) ( $a['t'] ?? 0 ) );
		}
	);
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- messages only.
	$msg  = isset( $_GET['gemr_msg'] ) ? sanitize_key( wp_unslash( $_GET['gemr_msg'] ) ) : '';
	$skip = isset( $_GET['gemr_skip'] ) ? absint( $_GET['gemr_skip'] ) : 0;
	// phpcs:enable
	$row = static function ( $from, $to, $code, $count ) {
		return '<tr>'
			. '<td><input type="text" data-k="from" dir="ltr" value="' . esc_attr( $from ) . '" placeholder="/old-page/" aria-label="' . esc_attr__( 'العنوان القديم', 'gemr-core' ) . '"></td>'
			. '<td><input type="text" data-k="to" dir="ltr" value="' . esc_attr( $to ) . '" placeholder="/new-page/" aria-label="' . esc_attr__( 'العنوان الجديد', 'gemr-core' ) . '"></td>'
			. '<td><select data-k="code" aria-label="' . esc_attr__( 'النوع', 'gemr-core' ) . '"><option value="301"' . selected( 301, $code, false ) . '>' . esc_html__( 'دائم', 'gemr-core' ) . '</option><option value="302"' . selected( 302, $code, false ) . '>' . esc_html__( 'مؤقت', 'gemr-core' ) . '</option></select></td>'
			. '<td>' . esc_html( number_format_i18n( $count ) ) . '</td>'
			. '<td><button type="button" class="button-link button-link-delete" data-gemr-del>' . esc_html__( 'حذف', 'gemr-core' ) . '</button></td>'
			. '</tr>';
	};
	echo '<div class="wrap gemr-redirects-admin"><h1>' . esc_html__( 'التحويلات', 'gemr-core' ) . '</h1>';
	if ( 'saved' === $msg || 'samesite' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'حُفظت التحويلات.', 'gemr-core' );
		if ( $skip ) {
			/* translators: %s: number of rows. */
			echo ' ' . esc_html( sprintf( __( 'تُرك %s من الأسطر لأنها ناقصة أو مكررة أو تحوّل إلى نفسها.', 'gemr-core' ), number_format_i18n( $skip ) ) );
		}
		echo '</p></div>';
		if ( 'samesite' === $msg ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'عنوان الموقع القديم هو عنوان هذا الموقع نفسه، فتُرك فارغاً.', 'gemr-core' ) . '</p></div>';
		}
	} elseif ( 'cleared' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'مُسح السجل.', 'gemr-core' ) . '</p></div>';
	} elseif ( 'nojs' === $msg ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'لم يُحفظ شيء: لم تصل البيانات. حدّث الصفحة وحاول مرة ثانية.', 'gemr-core' ) . '</p></div>';
	}
	echo '<p>' . esc_html__( 'حين يطلب زائر عنواناً غير موجود: يُبحث عنه أولاً في هذا الجدول، ثم في العناوين القديمة للمحتوى المنقول، ثم يخمّن ووردبريس، ثم يُفتح على الموقع القديم إن كُتب عنوانه. الصفحات الموجودة لا تُحوَّل أبداً.', 'gemr-core' ) . '</p>';

	echo '<form method="post">';
	wp_nonce_field( 'gemr_core_redirects', 'gemr_core_redirects_nonce' );
	echo '<table class="form-table" role="presentation"><tbody><tr><th scope="row"><label for="gemr_old_site">' . esc_html__( 'عنوان الموقع القديم', 'gemr-core' ) . '</label></th><td>';
	printf( '<input type="url" id="gemr_old_site" name="gemr_old_site" class="regular-text" dir="ltr" value="%s" placeholder="https://old.geology.gov.sy">', esc_attr( $cfg['old'] ) );
	echo '<p class="description">' . esc_html__( 'ما بقي غير موجود يُفتح بالعنوان نفسه على الموقع القديم (تحويل مؤقت). اتركه فارغاً حتى يعمل الموقع القديم، وامنع فيه أرشفة محركات البحث كي لا ينافس هذا الموقع.', 'gemr-core' ) . '</p></td></tr></tbody></table>';

	echo '<h2>' . esc_html__( 'الجدول', 'gemr-core' ) . '</h2><p>' . esc_html__( 'العنوان القديم مسار مثل /contact-us/ ونجمة في آخره تشمل كل ما تحته (مثل /category/news-ar/* لصفحاته كلها). العنوان الجديد مسار في هذا الموقع أو رابط كامل. «دائم» لما انتقل نهائياً، و«مؤقت» لما سيعود.', 'gemr-core' ) . '</p>';
	echo '<div data-gemr-rows id="gemr-redirect-rows"><input type="hidden" name="gemr_redirects_json" data-gemr-json>';
	echo '<table class="widefat striped gemr-rows-table"><thead><tr><th>' . esc_html__( 'العنوان القديم', 'gemr-core' ) . '</th><th>' . esc_html__( 'العنوان الجديد', 'gemr-core' ) . '</th><th>' . esc_html__( 'النوع', 'gemr-core' ) . '</th><th>' . esc_html__( 'مرات الاستعمال', 'gemr-core' ) . '</th><th><span class="screen-reader-text">' . esc_html__( 'حذف', 'gemr-core' ) . '</span></th></tr></thead><tbody>';
	foreach ( $cfg['rules'] as $rule ) {
		echo $row( (string) $rule['from'], (string) $rule['to'], (int) $rule['code'], (int) ( $hits[ $rule['from'] ] ?? 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
	}
	echo '</tbody></table><template>' . $row( '', '', 301, 0 ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
	echo '<p><button type="button" class="button" data-gemr-add>' . esc_html__( 'إضافة تحويل', 'gemr-core' ) . '</button></p></div>';
	submit_button( __( 'حفظ التحويلات', 'gemr-core' ) );
	echo '</form>';

	echo '<h2 id="gemr-missing">' . esc_html__( 'عناوين طُلبت ولم توجد', 'gemr-core' ) . '</h2>';
	echo '<p>' . esc_html__( 'ما طلبه زوار حقيقيون ولم يجدوه، الأكثر طلباً أولاً (لا تُسجّل طلبات المسجّلين ومحركات البحث ومحاولات الاختراق). «تحويل» يضيف العنوان إلى الجدول أعلاه: اكتب له العنوان الجديد ثم احفظ.', 'gemr-core' ) . '</p>';
	if ( ! $log ) {
		echo '<p class="description">' . esc_html__( 'لا شيء بعد.', 'gemr-core' ) . '</p></div>';
		return;
	}
	echo '<table class="widefat striped gemr-missing"><thead><tr><th>' . esc_html__( 'العنوان', 'gemr-core' ) . '</th><th>' . esc_html__( 'المرات', 'gemr-core' ) . '</th><th>' . esc_html__( 'آخر مرة', 'gemr-core' ) . '</th><th>' . esc_html__( 'جاء من', 'gemr-core' ) . '</th><th><span class="screen-reader-text">' . esc_html__( 'تحويل', 'gemr-core' ) . '</span></th></tr></thead><tbody>';
	foreach ( array_slice( $log, 0, 150, true ) as $address => $item ) {
		$address = (string) $address;
		$norm    = gemr_core_normalize_path( $address );
		$action  = gemr_core_redirect_match( $norm, $norm )
			? '<span class="description">' . esc_html__( 'له تحويل الآن', 'gemr-core' ) . '</span>'
			: sprintf( '<button type="button" class="button button-small" data-gemr-prefill="%s" data-gemr-target="gemr-redirect-rows">%s</button>', esc_attr( $norm ), esc_html__( 'تحويل', 'gemr-core' ) );
		printf(
			'<tr><td><bdi dir="ltr">%s</bdi>%s</td><td>%s</td><td>%s</td><td dir="ltr">%s</td><td>%s</td></tr>',
			esc_html( $address ),
			! empty( $item['f'] ) ? '<br><span class="description">' . esc_html__( 'فُتح على الموقع القديم', 'gemr-core' ) . '</span>' : '',
			esc_html( number_format_i18n( (int) ( $item['n'] ?? 0 ) ) ),
			esc_html( wp_date( 'Y-m-d H:i', (int) ( $item['t'] ?? 0 ) ) ),
			esc_html( (string) ( $item['ref'] ?? '' ) ),
			$action // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts.
		);
	}
	echo '</tbody></table>';
	echo '<form method="post" style="margin-top:12px">';
	wp_nonce_field( 'gemr_core_redirects', 'gemr_core_redirects_nonce' );
	echo '<button class="button" name="gemr_clear_log" value="1" data-gemr-confirm="' . esc_attr__( 'مسح سجل العناوين غير الموجودة؟', 'gemr-core' ) . '">' . esc_html__( 'مسح السجل', 'gemr-core' ) . '</button></form>';
	echo '</div>';
}

/**
 * One-time addition (weekly check of 6 December 2026): the old site's two photo galleries still answered
 * "not found". They go to the news, where the photos of the establishment's activities are now.
 * Rules already in the table for these addresses are left as they are.
 */
function gemr_core_redirect_add_galleries() {
	if ( '1' === get_option( 'gemr_core_redirects_2612' ) ) {
		return;
	}
	$settings = gemr_core_redirect_settings();
	$have     = array_map(
		static function ( $rule ) {
			return untrailingslashit( rtrim( (string) ( $rule['from'] ?? '' ), '*' ) );
		},
		$settings['rules']
	);
	$added = array();
	foreach ( array( '/images-gallery/*', '/gallery/*' ) as $from ) {
		if ( ! in_array( untrailingslashit( rtrim( $from, '*' ) ), $have, true ) ) {
			$settings['rules'][] = array(
				'from' => $from,
				'to'   => '/news/',
				'code' => 301,
			);
			$added[] = $from;
		}
	}
	if ( $added ) {
		update_option( 'gemr_core_redirects', $settings );
		if ( function_exists( 'gemr_core_audit' ) ) {
			gemr_core_audit( 'redirects_added', '', 0, array( 'from' => implode( ', ', $added ), 'to' => '/news/' ) );
		}
	}
	update_option( 'gemr_core_redirects_2612', '1', true );
}
add_action( 'init', 'gemr_core_redirect_add_galleries', 20 );

/**
 * When an item that remembers an old address (_gemr_legacy_path) is published, the table's rule for that
 * exact address is pointed at it. So a page prepared as a draft for an old link takes the link over the
 * moment it goes public, and the table shows where the old address now leads.
 *
 * @param string  $new_status New status.
 * @param string  $old_status Old status.
 * @param WP_Post $post       Item.
 */
function gemr_core_redirect_link_published( $new_status, $old_status, $post ) {
	$publishing   = 'publish' === $new_status && 'publish' !== $old_status;
	$unpublishing = 'publish' === $old_status && 'publish' !== $new_status;
	if ( ( ! $publishing && ! $unpublishing ) || ! $post instanceof WP_Post ) {
		return;
	}
	$legacy = (string) get_post_meta( $post->ID, '_gemr_legacy_path', true );
	if ( '' === $legacy ) {
		return;
	}
	$legacy   = gemr_core_normalize_path( $legacy );
	$mine     = wp_make_link_relative( (string) get_permalink( $post ) );
	$before   = (string) get_post_meta( $post->ID, '_gemr_legacy_prev_to', true );
	$settings = gemr_core_redirect_settings();
	$changed  = false;
	foreach ( $settings['rules'] as $i => $rule ) {
		$from = (string) ( $rule['from'] ?? '' );
		$to   = (string) ( $rule['to'] ?? '' );
		if ( '*' === substr( $from, -1 ) || gemr_core_normalize_path( $from ) !== $legacy ) {
			continue;
		}
		if ( $publishing && $to !== $mine ) {
			update_post_meta( $post->ID, '_gemr_legacy_prev_to', $to ); // Where it led before, for an unpublish.
			$settings['rules'][ $i ]['to'] = $mine;
			$changed                       = true;
		} elseif ( $unpublishing && '' !== $before ) {
			$settings['rules'][ $i ]['to'] = $before; // Back to where it led, not to a page visitors cannot open.
			$changed                       = true;
		}
	}
	$target = $publishing ? $mine : $before;
	if ( $changed && '' !== $target ) {
		update_option( 'gemr_core_redirects', $settings );
		if ( function_exists( 'gemr_core_audit' ) ) {
			gemr_core_audit( 'redirect_linked', get_post_type( $post ), $post->ID, array( 'from' => $legacy, 'to' => $target ) );
		}
	}
}
add_action( 'transition_post_status', 'gemr_core_redirect_link_published', 10, 3 );

/**
 * One-time preparation (weekly check of 6 December 2026): the old site had three procedure pages; only
 * one came over. The other three are created as drafts with their headings, each remembering its old
 * address. Editors write the content and publish; the old link then opens the procedure (see above).
 */
function gemr_core_procedure_drafts_2612() {
	if ( '1' === get_option( 'gemr_core_procedure_drafts_2612' ) || ! post_type_exists( 'gemr_procedure' ) ) {
		return;
	}
	$items    = array(
		'quarry-licensing'    => array( 'إجراءات الحصول على التراخيص المقلعية', '/إجراءات-الحصول-على-التراخيص-المقلعية/' ),
		'cement-projects'     => array( 'الإجراءات الخاصة بمشاريع الإسمنت', '/الإجراءات-الخاصة-بمشاريع-الاسمنت/' ),
		'investment-projects' => array( 'الإجراءات الخاصة بالمشاريع الاستثمارية', '/الإجراءات-الخاصة-بالمشاريع-الاستثما/' ),
	);
	$heading  = static function ( $text ) {
		return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $text . "</h2>\n<!-- /wp:heading -->\n\n";
	};
	$skeleton = $heading( 'الوثائق المطلوبة' )
		. "<!-- wp:list {\"className\":\"is-style-gemr-checklist\"} -->\n<ul class=\"wp-block-list is-style-gemr-checklist\"><!-- wp:list-item -->\n<li></li>\n<!-- /wp:list-item --></ul>\n<!-- /wp:list -->\n\n"
		. $heading( 'الخطوات' )
		. "<!-- wp:list {\"ordered\":true,\"className\":\"is-style-gemr-steps\"} -->\n<ol class=\"wp-block-list is-style-gemr-steps\"><!-- wp:list-item -->\n<li></li>\n<!-- /wp:list-item --></ol>\n<!-- /wp:list -->\n\n"
		. $heading( 'الأجور والرسوم' )
		. "<!-- wp:paragraph -->\n<p></p>\n<!-- /wp:paragraph -->";
	$made     = array();
	kses_remove_filters(); // Block markup written by the site itself, not by a visitor.
	foreach ( $items as $slug => $item ) {
		$legacy = gemr_core_normalize_path( $item[1] );
		$exists = get_posts(
			array(
				'post_type'        => 'gemr_procedure',
				'post_status'      => 'any',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
				'meta_key'         => '_gemr_legacy_path',
				'meta_value'       => $legacy,
			)
		);
		if ( $exists || get_page_by_path( $slug, OBJECT, 'gemr_procedure' ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'gemr_procedure',
				'post_status'  => 'draft',
				'post_title'   => $item[0],
				'post_name'    => $slug,
				'post_content' => $skeleton,
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}
		update_post_meta( $id, '_gemr_legacy_path', $legacy );
		if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
			pll_set_post_language( $id, pll_default_language() );
		}
		$made[] = $id;
	}
	kses_init();
	if ( $made && function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( 'procedure_drafts_created', 'gemr_procedure', 0, array( 'posts' => implode( ',', $made ) ) );
	}
	update_option( 'gemr_core_procedure_drafts_2612', '1', true );
}
add_action( 'init', 'gemr_core_procedure_drafts_2612', 20 );
