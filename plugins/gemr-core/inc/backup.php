<?php
/**
 * Database backups made by the plugin itself, before any change to the site's data.
 *
 * - A new version of the plugin or the theme (a deploy) takes a backup of the site's tables first, in the
 *   background (WP-Cron). One-time data fixes wait for it: they start with gemr_core_backup_ready().
 * - The translation import button takes one before it writes.
 * - Site settings > Backups lists them, takes one on demand and downloads them (administrators only).
 *
 * Files are gzip SQL dumps in wp-content/gemr-database-backups (see gemr_core_backup_dir()). Each is a .php
 * file that stops at its first line (`<?php exit; __halt_compiler();`), so opening it from the web returns
 * nothing even where .htaccess is not read; the download strips that line. If the folder cannot be written,
 * no backup is made, the data fixes stay on hold and the weekly check reports it
 * (/wp-json/gemr/v1/backup-status: times and counts only).
 * The newest five are kept.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Version of the code a backup is taken for: plugin and theme together.
 */
function gemr_core_backup_code_version() {
	return GEMR_CORE_VERSION . '|' . (string) wp_get_theme()->get( 'Version' );
}

/**
 * Last backup state.
 *
 * @return array{version?:string,last?:int,size?:int,tables?:int,error?:string,tried?:int,reason?:string}
 */
function gemr_core_backup_state() {
	$state = get_option( 'gemr_core_backup_state', array() );
	return is_array( $state ) ? $state : array();
}

/**
 * Whether data may be changed: a backup was taken for the code now running.
 */
function gemr_core_backup_ready() {
	$state = gemr_core_backup_state();
	return ( $state['version'] ?? '' ) === gemr_core_backup_code_version() && empty( $state['error'] );
}

/**
 * Folder for the backups: wp-content/gemr-database-backups, a name that says what it holds (the owner's choice),
 * so nobody takes it for junk or malware. Its index.php explains it to whoever opens it in the file manager.
 * Protection: .htaccess closes it, every file name ends in random letters, and every file is a .php file that
 * stops at its first line. Returns '' when it cannot be written.
 */
function gemr_core_backup_dir() {
	/**
	 * Backup folder.
	 *
	 * @param string $dir Absolute path.
	 */
	$dir = untrailingslashit( (string) apply_filters( 'gemr_core_backup_dir', WP_CONTENT_DIR . '/gemr-database-backups' ) );
	if ( ! ( is_dir( $dir ) || wp_mkdir_p( $dir ) ) || ! wp_is_writable( $dir ) ) {
		return '';
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "# GEMR Core: database backups, closed to visitors.\nRequire all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- tiny guard file.
	}
	if ( ! file_exists( $dir . '/index.php' ) || false === strpos( (string) file_get_contents( $dir . '/index.php' ), 'GEMR Core' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		file_put_contents( // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- tiny guard file.
			$dir . '/index.php',
			"<?php\n/*\n * نسخ احتياطية لقاعدة بيانات الموقع، تأخذها إضافة GEMR Core تلقائياً قبل أي تعديل على البيانات.\n * لا تحذفوا هذا المجلد: النسخ القديمة تُحذف وحدها ويبقى آخر خمس.\n * التنزيل والاسترجاع: إعدادات الموقع ← النسخ الاحتياطية.\n *\n * Database backups of this site, taken automatically by the GEMR Core plugin before any data change.\n * Do not delete this folder: old backups are removed automatically and the newest five are kept.\n * Each file stops at its first line when opened from the web, so it cannot be read by visitors.\n */\nexit;\n"
		);
	}
	gemr_core_backup_move_old( $dir );
	return $dir;
}

/**
 * Backups made by 1.34.1 in folders with a random name (wp-content/gemr-backups-…) move into the backup folder,
 * and the empty folders go. Found by their name pattern, so nothing depends on a stored option.
 *
 * @param string $dir Backup folder.
 */
function gemr_core_backup_move_old( $dir ) {
	foreach ( (array) glob( WP_CONTENT_DIR . '/gemr-backups-*', GLOB_ONLYDIR ) as $old ) {
		if ( ! preg_match( '/^gemr-backups-[a-z0-9]{24}$/', basename( (string) $old ) ) ) {
			continue;
		}
		foreach ( (array) glob( $old . '/db-*' ) as $file ) {
			if ( ! rename( (string) $file, $dir . '/' . basename( (string) $file ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- same disk.
				continue 2; // Leave the folder (and its guard files) as it is; tried again next time.
			}
		}
		wp_delete_file( $old . '/.htaccess' );
		wp_delete_file( $old . '/index.php' );
		@rmdir( (string) $old ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- empty folder; harmless if it stays.
	}
	delete_option( 'gemr_core_backup_inner' );
}

/**
 * First line of a backup kept inside the site: PHP stops there and never reads the rest.
 */
function gemr_core_backup_guard() {
	return "<?php exit; __halt_compiler();\n";
}

/**
 * Whether the backups are inside the site's folder (protected), not outside it.
 *
 * @param string $dir Backup folder.
 */
function gemr_core_backup_is_inner( $dir ) {
	return '' !== $dir && 0 === strpos( wp_normalize_path( $dir ), wp_normalize_path( WP_CONTENT_DIR ) . '/' );
}

/**
 * Backups on disk, newest first.
 *
 * @return array<int,array{file:string,name:string,size:int,time:int}>
 */
function gemr_core_backup_list() {
	$dir = gemr_core_backup_dir();
	if ( '' === $dir ) {
		return array();
	}
	$out = array();
	foreach ( array_merge( (array) glob( $dir . '/db-*.sql.gz' ), (array) glob( $dir . '/db-*.sql.gz.php' ) ) as $file ) {
		$guarded = '.php' === substr( (string) $file, -4 );
		$skip    = $guarded ? strlen( gemr_core_backup_guard() ) : 0;
		$out[]   = array(
			'file' => (string) $file,
			'name' => basename( (string) $file, $guarded ? '.php' : '' ), // What the download is called: a plain .sql.gz.
			'size' => max( 0, (int) filesize( (string) $file ) - $skip ),
			'skip' => $skip,
			'time' => (int) filemtime( (string) $file ),
		);
	}
	usort( $out, static fn( $a, $b ) => $b['time'] <=> $a['time'] );
	return $out;
}

/**
 * Takes a backup of every table of the site (those with the site's prefix) now.
 *
 * @param string $reason deploy | import | manual.
 * @return bool Whether it succeeded.
 */
function gemr_core_backup_run( $reason = 'manual' ) {
	global $wpdb;
	if ( get_transient( 'gemr_core_backup_lock' ) ) {
		return false;
	}
	set_transient( 'gemr_core_backup_lock', 1, 15 * MINUTE_IN_SECONDS );
	$state = array(
		'version' => '',
		'tried'   => time(),
		'reason'  => sanitize_key( $reason ),
		'for'     => gemr_core_backup_code_version(),
	) + gemr_core_backup_state();
	$fail  = static function ( $code ) use ( $state ) {
		$state['error'] = $code;
		update_option( 'gemr_core_backup_state', $state, false );
		delete_transient( 'gemr_core_backup_lock' );
		if ( function_exists( 'gemr_core_audit' ) ) {
			gemr_core_audit( 'backup_failed', 'backup', 0, array( 'error' => $code ) );
		}
		return false;
	};
	$dir = gemr_core_backup_dir();
	if ( '' === $dir ) {
		return $fail( 'no_folder' );
	}
	if ( ! function_exists( 'gzopen' ) ) {
		return $fail( 'no_zlib' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 0 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- a database dump.
	}
	ignore_user_abort( true );
	wp_raise_memory_limit( 'admin' );

	$inner = gemr_core_backup_is_inner( $dir );
	$base  = $dir . '/db-' . wp_date( 'Y-m-d-Hi' ) . '-' . strtolower( wp_generate_password( 12, false, false ) ); // Date first, readable; random tail, unguessable.
	$file  = $base . '.sql.gz' . ( $inner ? '.php' : '' );
	$part  = $base . '.part' . ( $inner ? '.php' : '' );
	if ( $inner && false === file_put_contents( $part, gemr_core_backup_guard() ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- first line, then the gzip stream.
		return $fail( 'cannot_write' );
	}
	$gz = gzopen( $part, $inner ? 'ab6' : 'wb6' );
	if ( ! $gz ) {
		return $fail( 'cannot_write' );
	}
	$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
	gzwrite( $gz, '-- GEMR Core database backup, ' . gmdate( 'c' ) . ', ' . gemr_core_backup_code_version() . ', ' . $reason . "\n" );
	gzwrite( $gz, "SET NAMES utf8mb4;\nSET foreign_key_checks = 0;\nSET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';\n\n" );
	$escape = static function ( $value ) use ( $wpdb ) {
		return null === $value ? 'NULL' : "'" . $wpdb->remove_placeholder_escape( $wpdb->_real_escape( (string) $value ) ) . "'";
	};
	foreach ( $tables as $table ) {
		$table  = (string) $table;
		$quoted = '`' . str_replace( '`', '``', $table ) . '`';
		$create = $wpdb->get_row( "SHOW CREATE TABLE {$quoted}", ARRAY_N ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table names come from SHOW TABLES.
		if ( empty( $create[1] ) ) {
			gzclose( $gz );
			wp_delete_file( $part );
			return $fail( 'read_failed' );
		}
		gzwrite( $gz, "DROP TABLE IF EXISTS {$quoted};\n" . $create[1] . ";\n\n" );
		$keys  = $wpdb->get_col( "SHOW KEYS FROM {$quoted} WHERE Key_name = 'PRIMARY'", 4 ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- see above.
		$order = $keys ? ' ORDER BY ' . implode( ', ', array_map( static fn( $k ) => '`' . str_replace( '`', '``', (string) $k ) . '`', $keys ) ) : '';
		for ( $offset = 0; ; $offset += 500 ) {
			$rows = $wpdb->get_results( "SELECT * FROM {$quoted}{$order} LIMIT {$offset}, 500", ARRAY_N ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- see above; integers only.
			if ( '' !== $wpdb->last_error ) {
				gzclose( $gz );
				wp_delete_file( $part );
				return $fail( 'read_failed' );
			}
			if ( ! $rows ) {
				break;
			}
			$values = array();
			foreach ( $rows as $row ) {
				$values[] = '(' . implode( ',', array_map( $escape, $row ) ) . ')';
			}
			gzwrite( $gz, "INSERT INTO {$quoted} VALUES\n" . implode( ",\n", $values ) . ";\n" );
			if ( count( $rows ) < 500 ) {
				break;
			}
		}
		gzwrite( $gz, "\n" );
	}
	gzwrite( $gz, "SET foreign_key_checks = 1;\n-- End of backup.\n" );
	gzclose( $gz );
	if ( ! rename( $part, $file ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- same folder.
		return $fail( 'cannot_write' );
	}

	// Keep the newest five.
	foreach ( array_slice( gemr_core_backup_list(), 5 ) as $old ) {
		wp_delete_file( $old['file'] );
	}
	foreach ( (array) glob( $dir . '/db-*.part*' ) as $stale ) {
		if ( filemtime( (string) $stale ) < time() - DAY_IN_SECONDS ) {
			wp_delete_file( (string) $stale );
		}
	}
	$size  = (int) filesize( $file ) - ( $inner ? strlen( gemr_core_backup_guard() ) : 0 );
	$state = array(
		'version' => gemr_core_backup_code_version(),
		'last'    => time(),
		'size'    => $size,
		'tables'  => count( $tables ),
		'error'   => '',
		'tried'   => time(),
		'reason'  => sanitize_key( $reason ),
		'inner'   => $inner,
	);
	update_option( 'gemr_core_backup_state', $state, false );
	delete_transient( 'gemr_core_backup_lock' );
	if ( function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( 'backup_made', 'backup', 0, array( 'reason' => $reason, 'tables' => count( $tables ), 'kb' => (int) ( $size / 1024 ) ) );
	}
	return true;
}

/**
 * New code (a deploy): a backup in the background before anything else touches the data.
 */
function gemr_core_backup_on_new_version() {
	if ( gemr_core_backup_ready() || get_transient( 'gemr_core_backup_lock' ) || wp_next_scheduled( 'gemr_core_backup_event', array( 'deploy' ) ) ) {
		return;
	}
	$state = gemr_core_backup_state();
	// A failure is tried again an hour later, or at once when new code arrives.
	if ( ! empty( $state['error'] ) && (int) ( $state['tried'] ?? 0 ) > time() - HOUR_IN_SECONDS && ( $state['for'] ?? '' ) === gemr_core_backup_code_version() ) {
		return;
	}
	wp_schedule_single_event( time(), 'gemr_core_backup_event', array( 'deploy' ) );
	if ( ! wp_doing_cron() ) {
		spawn_cron();
	}
}
add_action( 'init', 'gemr_core_backup_on_new_version', 2 );
add_action( 'gemr_core_backup_event', 'gemr_core_backup_run' );

/**
 * Result of a one-time data fix (page ids and a word: done, same, error, no_page), for backup-status.
 *
 * @param string $name   Fix.
 * @param string $result Result.
 */
function gemr_core_fix_result( $name, $result ) {
	$all          = (array) get_option( 'gemr_core_fix_results', array() );
	$all[ $name ] = substr( preg_replace( '/[^a-z0-9_:,]/', '', strtolower( (string) $result ) ), 0, 120 );
	update_option( 'gemr_core_fix_results', array_slice( $all, -10, null, true ), false );
}

/**
 * When WP-Cron last ran (any request to wp-cron.php that WordPress handled), at most one write a minute. Shown
 * in backup-status, so a stopped WP-Cron is seen by the weekly check.
 */
function gemr_core_cron_seen() {
	if ( wp_doing_cron() && (int) get_option( 'gemr_core_cron_seen' ) < time() - MINUTE_IN_SECONDS ) {
		update_option( 'gemr_core_cron_seen', time(), false );
	}
}
add_action( 'wp_loaded', 'gemr_core_cron_seen' );

/**
 * Status for the weekly check: times and counts, nothing else.
 */
function gemr_core_backup_status_route() {
	register_rest_route(
		'gemr/v1',
		'/backup-status',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => static function () {
				$state = gemr_core_backup_state();
				$last  = (int) ( $state['last'] ?? 0 );
				return rest_ensure_response(
					array(
						'ready'     => gemr_core_backup_ready(),
						'last'      => $last ? gmdate( 'c', $last ) : null,
						'age_hours' => $last ? round( ( time() - $last ) / HOUR_IN_SECONDS, 1 ) : null,
						'count'     => count( gemr_core_backup_list() ),
						'error'     => (string) ( $state['error'] ?? '' ),
						'cron_seen' => get_option( 'gemr_core_cron_seen' ) ? gmdate( 'c', (int) get_option( 'gemr_core_cron_seen' ) ) : null,
						'fixes'     => (object) array_map( 'strval', (array) get_option( 'gemr_core_fix_results', array() ) ),
					)
				);
			},
		)
	);
}
add_action( 'rest_api_init', 'gemr_core_backup_status_route' );

/* -------------------------------------------------------------------------- */
/* Screen                                                                     */
/* -------------------------------------------------------------------------- */

/**
 * Menu entry.
 */
function gemr_core_backup_menu() {
	gemr_core_add_page( __( 'النسخ الاحتياطية', 'gemr-core' ), 'manage_options', 'gemr-core-backups', 'gemr_core_backup_page', 'tools.php' );
}
add_action( 'admin_menu', 'gemr_core_backup_menu' );

/**
 * Take a backup now.
 */
function gemr_core_backup_now_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	check_admin_referer( 'gemr_core_backup_now' );
	$ok = gemr_core_backup_run( 'manual' );
	wp_safe_redirect( gemr_core_page_url( 'gemr-core-backups', array( 'gemr_backup' => $ok ? 'ok' : 'failed' ), 'tools.php' ) );
	exit;
}
add_action( 'admin_post_gemr_core_backup_now', 'gemr_core_backup_now_action' );

/**
 * Download one backup (streams the file; its folder is not public).
 */
function gemr_core_backup_download_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	check_admin_referer( 'gemr_core_backup_get' );
	$name = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
	foreach ( gemr_core_backup_list() as $item ) {
		if ( $item['name'] === $name ) {
			if ( function_exists( 'gemr_core_audit' ) ) {
				gemr_core_audit( 'backup_downloaded', 'backup', 0, array( 'file' => $name ) );
			}
			nocache_headers();
			header( 'Content-Type: application/gzip' );
			header( 'Content-Disposition: attachment; filename="' . $name . '"' );
			header( 'Content-Length: ' . $item['size'] );
			$fh = fopen( $item['file'], 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming a download.
			if ( $fh ) {
				fseek( $fh, $item['skip'] ); // Past the PHP guard line of a backup kept inside the site.
				fpassthru( $fh );
				fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- see above.
			}
			exit;
		}
	}
	wp_die( esc_html__( 'النسخة غير موجودة.', 'gemr-core' ) );
}
add_action( 'admin_post_gemr_core_backup_get', 'gemr_core_backup_download_action' );

/**
 * The screen.
 */
function gemr_core_backup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$state  = gemr_core_backup_state();
	$list   = gemr_core_backup_list();
	$flag   = isset( $_GET['gemr_backup'] ) ? sanitize_key( wp_unslash( $_GET['gemr_backup'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- message only.
	$errors = array(
		'no_folder'    => __( 'تعذّرت الكتابة في مجلد wp-content/gemr-database-backups على الخادم.', 'gemr-core' ),
		'no_zlib'      => __( 'ضغط الملفات (zlib) غير متاح في PHP على الخادم.', 'gemr-core' ),
		'cannot_write' => __( 'تعذّرت كتابة ملف النسخة.', 'gemr-core' ),
		'read_failed'  => __( 'تعذّرت قراءة أحد جداول قاعدة البيانات.', 'gemr-core' ),
	);
	echo '<div class="wrap"><h1>' . esc_html__( 'النسخ الاحتياطية', 'gemr-core' ) . '</h1>';
	if ( 'ok' === $flag ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'أُخذت نسخة جديدة.', 'gemr-core' ) . '</p></div>';
	} elseif ( 'failed' === $flag ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'لم تُؤخذ النسخة.', 'gemr-core' ) . '</p></div>';
	}
	if ( ! empty( $state['error'] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $errors[ $state['error'] ] ?? $state['error'] ) . ' ' . esc_html__( 'تعديلات البيانات التي تأتي مع التحديثات تنتظر حتى تنجح نسخة.', 'gemr-core' ) . '</p></div>';
	}
	echo '<p>' . esc_html__( 'تأخذ الإضافة نسخة من قاعدة البيانات (جداول الموقع كلها) تلقائياً بعد كل تحديث وقبل أي تعديل على البيانات، وقبل زر إنشاء النسخة الإنكليزية. تُحفظ في مجلد wp-content/gemr-database-backups على الخادم، محمية فلا تُقرأ من الإنترنت، ويبقى آخر خمس نسخ.', 'gemr-core' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="gemr_core_backup_now">';
	wp_nonce_field( 'gemr_core_backup_now' );
	submit_button( __( 'خذ نسخة الآن', 'gemr-core' ), 'primary', 'submit', false );
	echo '</form>';
	if ( $list ) {
		echo '<table class="widefat striped" style="max-width:760px;margin-top:16px"><thead><tr><th>' . esc_html__( 'التاريخ', 'gemr-core' ) . '</th><th>' . esc_html__( 'الحجم', 'gemr-core' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $list as $item ) {
			$url = wp_nonce_url( add_query_arg( array( 'action' => 'gemr_core_backup_get', 'file' => $item['name'] ), admin_url( 'admin-post.php' ) ), 'gemr_core_backup_get' );
			echo '<tr><td>' . esc_html( wp_date( 'j F Y، H:i', $item['time'] ) ) . '</td><td dir="ltr">' . esc_html( size_format( $item['size'], 1 ) ) . '</td><td><a href="' . esc_url( $url ) . '">' . esc_html__( 'تنزيل', 'gemr-core' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	} else {
		echo '<p>' . esc_html__( 'لا توجد نسخ بعد.', 'gemr-core' ) . '</p>';
	}
	echo '<h2>' . esc_html__( 'الاسترجاع', 'gemr-core' ) . '</h2><p>' . esc_html__( 'نزّل النسخة، ثم من Plesk: Databases ← قاعدة بيانات الموقع ← Import Dump، واختر الملف. يستبدل الاسترجاع جداول الموقع كلها بما في النسخة.', 'gemr-core' ) . '</p></div>';
}
