<?php
/**
 * Facebook page posts on the site.
 *
 * Every hour the site copies the latest posts of the establishment's Facebook page (text, first picture,
 * link, date) and shows them in the site's own design with the "Facebook posts" section. Visitors load
 * nothing from Facebook: the pictures are saved under uploads/gemr-facebook/ (Facebook's picture links
 * expire), and only links lead to Facebook.
 *
 * The page number and the page access token live in wp-config.php on the server only, never in the
 * database, the dashboard or the repository:
 *
 *   define( 'GEMR_FB_PAGE_ID', '100066448969700' );
 *   define( 'GEMR_FB_TOKEN', '…' );          // Page access token with pages_read_engagement.
 *   define( 'GEMR_FB_API_VERSION', 'v26.0' ); // Optional.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the page number and token are set in wp-config.php.
 */
function gemr_core_fb_configured() {
	return defined( 'GEMR_FB_PAGE_ID' ) && defined( 'GEMR_FB_TOKEN' ) && '' !== trim( (string) GEMR_FB_PAGE_ID ) && '' !== trim( (string) GEMR_FB_TOKEN );
}

/**
 * The saved posts, newest first.
 *
 * @param int $count How many.
 * @return array<int,array<string,mixed>>
 */
function gemr_core_fb_posts( $count = 3 ) {
	$posts = get_option( 'gemr_fb_posts', array() );
	return is_array( $posts ) ? array_slice( $posts, 0, max( 1, (int) $count ) ) : array();
}

/**
 * Link to the Facebook page: from the social links in Organisation data, otherwise built from the page number.
 */
function gemr_core_fb_page_url() {
	foreach ( function_exists( 'gemr_core_social' ) ? gemr_core_social() : array() as $row ) {
		$host = (string) wp_parse_url( $row['url'], PHP_URL_HOST );
		if ( preg_match( '/(^|\.)(facebook\.com|fb\.com)$/i', $host ) ) {
			return $row['url'];
		}
	}
	return gemr_core_fb_configured() ? 'https://www.facebook.com/' . rawurlencode( (string) GEMR_FB_PAGE_ID ) : '';
}

/**
 * Folder for the saved pictures.
 *
 * @return array{dir:string,url:string}
 */
function gemr_core_fb_dir() {
	$up = wp_upload_dir( null, false );
	return array(
		'dir' => trailingslashit( $up['basedir'] ) . 'gemr-facebook',
		'url' => trailingslashit( $up['baseurl'] ) . 'gemr-facebook',
	);
}

/**
 * Saves a post's picture on the site (once), at most 960 pixels wide.
 *
 * @param string $id  Post id.
 * @param string $src Picture address on Facebook's servers.
 * @return array{url:string,w:int,h:int}|null
 */
function gemr_core_fb_image( $id, $src ) {
	$host = (string) wp_parse_url( $src, PHP_URL_HOST );
	if ( ! preg_match( '/(^|\.)(fbcdn\.net|facebook\.com)$/i', $host ) ) {
		return null; // Only pictures from Facebook itself.
	}
	$folder = gemr_core_fb_dir();
	$name   = sanitize_file_name( str_replace( '_', '-', $id ) ) . '.jpg';
	$path   = $folder['dir'] . '/' . $name;
	if ( ! is_readable( $path ) ) {
		wp_mkdir_p( $folder['dir'] );
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$tmp = download_url( $src, 20 );
		if ( is_wp_error( $tmp ) ) {
			return null;
		}
		$editor = wp_get_image_editor( $tmp );
		if ( is_wp_error( $editor ) ) {
			wp_delete_file( $tmp );
			return null;
		}
		$size = $editor->get_size();
		if ( $size['width'] > 960 ) {
			$editor->resize( 960, null );
		}
		$editor->set_quality( 80 );
		$saved = $editor->save( $path, 'image/jpeg' );
		wp_delete_file( $tmp );
		if ( is_wp_error( $saved ) ) {
			return null;
		}
	}
	$info = wp_getimagesize( $path );
	return array(
		'url' => $folder['url'] . '/' . $name,
		'w'   => $info ? (int) $info[0] : 0,
		'h'   => $info ? (int) $info[1] : 0,
	);
}

/**
 * Fetches the latest posts from Facebook and saves them. Keeps the old ones when Facebook answers with an error.
 *
 * @return int|WP_Error Number of posts saved.
 */
function gemr_core_fb_sync() {
	if ( ! gemr_core_fb_configured() ) {
		return new WP_Error( 'gemr_fb_off', __( 'ربط فيسبوك غير مضبوط: رقم الصفحة ورمز الوصول غير موجودين في ملف wp-config.php على الخادم.', 'gemr-core' ) );
	}
	$version = defined( 'GEMR_FB_API_VERSION' ) && preg_match( '/^v\d+\.\d+$/', (string) GEMR_FB_API_VERSION ) ? GEMR_FB_API_VERSION : 'v26.0';
	$url     = add_query_arg(
		array(
			'fields' => 'id,message,created_time,permalink_url,full_picture,attachments{media_type,subattachments.limit(10){media_type}}',
			'limit'  => 12,
		),
		'https://graph.facebook.com/' . $version . '/' . rawurlencode( trim( (string) GEMR_FB_PAGE_ID ) ) . '/posts'
	);
	// The token travels in a header, so it never appears in an address or a log line.
	$res  = wp_remote_get(
		$url,
		array(
			'timeout' => 20,
			'headers' => array( 'Authorization' => 'Bearer ' . trim( (string) GEMR_FB_TOKEN ) ),
		)
	);
	$body = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
	if ( is_wp_error( $res ) || ! is_array( $body ) || isset( $body['error'] ) || ! isset( $body['data'] ) ) {
		$detail = is_wp_error( $res ) ? $res->get_error_message() : ( $body['error']['message'] ?? __( 'رد غير مفهوم من فيسبوك.', 'gemr-core' ) );
		$error  = new WP_Error( 'gemr_fb_api', sanitize_text_field( (string) $detail ) );
		gemr_core_fb_state( $error );
		return $error;
	}

	$posts = array();
	foreach ( $body['data'] as $p ) {
		$text = trim( (string) ( $p['message'] ?? '' ) );
		$id   = preg_replace( '/[^0-9_]/', '', (string) ( $p['id'] ?? '' ) );
		if ( '' === $id ) {
			continue;
		}
		$image = ! empty( $p['full_picture'] ) ? gemr_core_fb_image( $id, (string) $p['full_picture'] ) : null;
		if ( '' === $text && ! $image ) {
			continue; // Shares of other pages' posts without a word of ours.
		}
		$photos = 0;
		foreach ( (array) ( $p['attachments']['data'] ?? array() ) as $att ) {
			$photos += ! empty( $att['subattachments']['data'] ) ? count( $att['subattachments']['data'] ) : 1;
		}
		$posts[] = array(
			'id'     => $id,
			'text'   => sanitize_textarea_field( $text ),
			'time'   => (int) strtotime( (string) ( $p['created_time'] ?? '' ) ),
			'url'    => esc_url_raw( (string) ( $p['permalink_url'] ?? 'https://www.facebook.com/' . $id ) ),
			'image'  => $image ? $image['url'] : '',
			'w'      => $image ? $image['w'] : 0,
			'h'      => $image ? $image['h'] : 0,
			'photos' => $photos,
		);
	}

	// Pictures of posts that are no longer kept are deleted.
	$keep   = wp_list_pluck( $posts, 'id' );
	$folder = gemr_core_fb_dir();
	foreach ( (array) glob( $folder['dir'] . '/*.jpg' ) as $file ) {
		if ( ! in_array( str_replace( '-', '_', basename( $file, '.jpg' ) ), $keep, true ) ) {
			wp_delete_file( $file );
		}
	}

	if ( get_option( 'gemr_fb_posts' ) !== $posts ) {
		update_option( 'gemr_fb_posts', $posts, false );
		gemr_core_cache_flush();
	}
	gemr_core_fb_state( count( $posts ) );
	return count( $posts );
}

/**
 * Records the result of the last sync for the dashboard screen.
 *
 * @param int|WP_Error $result Number of posts or the error.
 */
function gemr_core_fb_state( $result ) {
	$state = (array) get_option( 'gemr_fb_state', array() );
	$state['checked'] = time();
	if ( is_wp_error( $result ) ) {
		$state['error'] = $result->get_error_message();
	} else {
		$state['error'] = '';
		$state['ok']    = time();
		$state['count'] = (int) $result;
	}
	update_option( 'gemr_fb_state', $state, false );
}

/* -------------------------------------------------------------------------- */
/* Hourly sync                                                                */
/* -------------------------------------------------------------------------- */

add_action( 'gemr_core_fb_sync_event', 'gemr_core_fb_sync' );

/**
 * Schedules the hourly sync while the page is set, and removes it otherwise.
 */
function gemr_core_fb_schedule() {
	$next = wp_next_scheduled( 'gemr_core_fb_sync_event' );
	if ( gemr_core_fb_configured() && ! $next ) {
		wp_schedule_event( time() + 60, 'hourly', 'gemr_core_fb_sync_event' );
	} elseif ( ! gemr_core_fb_configured() && $next ) {
		wp_clear_scheduled_hook( 'gemr_core_fb_sync_event' );
	}
}
add_action( 'init', 'gemr_core_fb_schedule' );

/* -------------------------------------------------------------------------- */
/* Dashboard screen                                                           */
/* -------------------------------------------------------------------------- */

/**
 * Menu entry.
 */
function gemr_core_fb_menu() {
	gemr_core_add_page( __( 'منشورات فيسبوك', 'gemr-core' ), 'manage_options', 'gemr-facebook', 'gemr_core_fb_page' );
}
add_action( 'admin_menu', 'gemr_core_fb_menu' );

/**
 * "Sync now" button.
 */
function gemr_core_fb_sync_now() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'لا تملك صلاحية لهذا الإجراء.', 'gemr-core' ) );
	}
	check_admin_referer( 'gemr_core_fb_sync' );
	$result = gemr_core_fb_sync();
	if ( function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( 'facebook_synced', '', 0, array( 'result' => is_wp_error( $result ) ? 'error' : $result ) );
	}
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'   => 'gemr-facebook',
				'synced' => is_wp_error( $result ) ? '0' : '1',
			),
			gemr_core_admin_base()
		)
	);
	exit;
}
add_action( 'admin_post_gemr_core_fb_sync', 'gemr_core_fb_sync_now' );

/**
 * The screen: status, last sync, and where the settings go.
 */
function gemr_core_fb_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$state = (array) get_option( 'gemr_fb_state', array() );
	$posts = gemr_core_fb_posts( 50 );
	echo '<div class="wrap"><h1>' . esc_html__( 'منشورات فيسبوك', 'gemr-core' ) . '</h1>';
	if ( isset( $_GET['synced'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$ok = '1' === sanitize_key( wp_unslash( $_GET['synced'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice ' . ( $ok ? 'notice-success' : 'notice-error' ) . ' is-dismissible"><p>' . esc_html( $ok ? __( 'تمت المزامنة.', 'gemr-core' ) : __( 'لم تنجح المزامنة. السبب مكتوب في جدول الحالة.', 'gemr-core' ) ) . '</p></div>';
	}
	echo '<p>' . esc_html__( 'ينسخ الموقع آخر منشورات صفحة المؤسسة على فيسبوك كل ساعة، بنصها وصورتها الأولى، ويعرضها قسم "منشورات فيسبوك" بتصميم الموقع. لا يحمّل الزوار شيئاً من فيسبوك.', 'gemr-core' ) . '</p>';

	if ( ! gemr_core_fb_configured() ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'الربط غير مضبوط بعد. يضيف مدير الخادم هذين السطرين إلى ملف wp-config.php (من مدير الملفات في Plesk)، قبل السطر الذي فيه "That\'s all, stop editing". رمز الوصول لا يُكتب في لوحة التحكم ولا يُرسل في المحادثات.', 'gemr-core' ) . '</p>';
		echo '<pre dir="ltr" style="text-align:left">define( \'GEMR_FB_PAGE_ID\', \'…\' );' . "\n" . 'define( \'GEMR_FB_TOKEN\', \'…\' );</pre></div>';
	} else {
		echo '<table class="widefat striped" style="max-width:720px"><tbody>';
		echo '<tr><th>' . esc_html__( 'الحالة', 'gemr-core' ) . '</th><td>' . ( empty( $state['error'] ) ? esc_html__( 'يعمل', 'gemr-core' ) : '<strong style="color:#b32d2e">' . esc_html__( 'خطأ', 'gemr-core' ) . '</strong>: ' . esc_html( $state['error'] ) ) . '</td></tr>';
		echo '<tr><th>' . esc_html__( 'آخر مزامنة ناجحة', 'gemr-core' ) . '</th><td>' . ( ! empty( $state['ok'] ) ? esc_html( wp_date( 'j F Y، H:i', (int) $state['ok'] ) ) : '—' ) . '</td></tr>';
		echo '<tr><th>' . esc_html__( 'المنشورات المحفوظة', 'gemr-core' ) . '</th><td>' . esc_html( number_format_i18n( count( $posts ) ) ) . '</td></tr>';
		echo '</tbody></table>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px"><input type="hidden" name="action" value="gemr_core_fb_sync">';
		wp_nonce_field( 'gemr_core_fb_sync' );
		submit_button( __( 'مزامنة الآن', 'gemr-core' ), 'primary', 'submit', false );
		echo '</form>';
	}
	echo '<p>' . esc_html__( 'لعرض المنشورات: أضف قسم "منشورات فيسبوك" إلى الصفحة الرئيسية من محرر الصفحة. يمكن تغيير عنوانه وعدد المنشورات وعدد الأعمدة والخلفية.', 'gemr-core' ) . '</p>';
	echo '</div>';
}
