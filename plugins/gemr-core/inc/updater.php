<?php
/**
 * Updates from GitHub, without any key on the site.
 *
 * The source code stays in the organisation's private repository. Each release there also
 * publishes the installable zip files and a small update.json to a public repository that holds
 * nothing else (Geology-sy/gemr-updates). The site reads update.json from it and offers the plugin
 * and theme updates in Dashboard > Updates, like any plugin from wordpress.org.
 * No token is needed or stored on the site.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default public repository the updates come from.
 */
const GEMR_CORE_UPDATES_REPO = 'Geology-sy/gemr-updates';

/**
 * What can be updated: release file prefix => [ type, plugin file or theme folder ].
 *
 * @return array<string,array{0:string,1:string}>
 */
function gemr_core_gh_components() {
	return array(
		'gemr-core'   => array( 'plugin', 'gemr-core/gemr-core.php' ),
		'gemr-import' => array( 'plugin', 'gemr-import/gemr-import.php' ),
		'gemr-strata' => array( 'theme', 'gemr-strata' ),
	);
}

/**
 * Public repository the updates come from, as owner/name (Settings > Site updates).
 */
function gemr_core_gh_repo() {
	$saved = (array) get_option( 'gemr_core_github', array() );
	$repo  = trim( (string) ( $saved['repo'] ?? '' ), " /\t\n" );
	if ( '' === $repo || 'Geology-sy/gemr-core-theme' === $repo ) { // The private source repository is never an update source.
		$repo = GEMR_CORE_UPDATES_REPO;
	}
	return preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) ? $repo : GEMR_CORE_UPDATES_REPO;
}

/**
 * The latest published versions, read from update.json of the latest release. Cached for six hours
 * (thirty minutes after an error). This address is a plain public download, not the GitHub API, so
 * it has no request limit to worry about.
 *
 * @param bool $force Skip the cache.
 * @return array<string,mixed> tag, url, notes, date, items[prefix => version, package, sha256], or error.
 */
function gemr_core_gh_release( $force = false ) {
	$repo   = gemr_core_gh_repo();
	$key    = 'gemr_core_gh_release';
	$cached = $force ? false : get_site_transient( $key );
	if ( is_array( $cached ) && ( $cached['repo'] ?? '' ) === $repo ) {
		return $cached;
	}
	$out      = array(
		'repo'    => $repo,
		'checked' => time(),
	);
	$response = wp_remote_get(
		'https://github.com/' . $repo . '/releases/latest/download/update.json',
		array(
			'timeout'     => 15,
			'redirection' => 5,
			'headers'     => array( 'Accept' => 'application/json' ),
			'user-agent'  => 'GEMR-Core/' . GEMR_CORE_VERSION . '; ' . home_url( '/' ),
		)
	);
	$code     = (int) wp_remote_retrieve_response_code( $response );
	$data     = 200 === $code ? json_decode( (string) wp_remote_retrieve_body( $response ), true ) : null;
	if ( is_wp_error( $response ) ) {
		/* translators: %s: error message. */
		$out['error'] = sprintf( __( 'تعذّر الاتصال بـ GitHub: %s', 'gemr-core' ), $response->get_error_message() );
	} elseif ( 404 === $code ) {
		$out['error'] = __( 'لا يوجد إصدار منشور في مستودع التحديثات بعد.', 'gemr-core' );
	} elseif ( ! is_array( $data ) || empty( $data['items'] ) || ! is_array( $data['items'] ) ) {
		/* translators: %d: HTTP status. */
		$out['error'] = 200 === $code ? __( 'ملف update.json في الإصدار غير صالح.', 'gemr-core' ) : sprintf( __( 'GitHub أجاب برمز %d.', 'gemr-core' ), $code );
	} else {
		$tag   = (string) ( $data['tag'] ?? '' );
		$items = array();
		foreach ( $data['items'] as $prefix => $item ) {
			$file = (string) ( $item['file'] ?? '' );
			if ( isset( gemr_core_gh_components()[ $prefix ] ) && preg_match( '/^gemr-[a-z]+-\d+(?:\.\d+)*\.zip$/', $file ) && preg_match( '/^\d+(?:\.\d+)*$/', (string) ( $item['version'] ?? '' ) ) ) {
				$items[ $prefix ] = array(
					'version' => (string) $item['version'],
					'package' => 'https://github.com/' . $repo . '/releases/download/' . rawurlencode( $tag ) . '/' . $file,
					'sha256'  => preg_match( '/^[a-f0-9]{64}$/', (string) ( $item['sha256'] ?? '' ) ) ? (string) $item['sha256'] : '',
				);
			}
		}
		$out += array(
			'tag'   => $tag,
			'url'   => 'https://github.com/' . $repo . '/releases/tag/' . rawurlencode( $tag ),
			'notes' => (string) ( $data['notes'] ?? '' ),
			'date'  => (string) ( $data['published'] ?? '' ),
			'items' => $items,
		);
		if ( ! $items ) {
			$out['error'] = __( 'ملف update.json لا يذكر أي مكوّن معروف.', 'gemr-core' );
		}
	}
	set_site_transient( $key, $out, isset( $out['error'] ) ? 30 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS );
	return $out;
}

/**
 * Installed version of a component, or an empty string.
 *
 * @param string $prefix Component prefix.
 */
function gemr_core_gh_installed( $prefix ) {
	$c = gemr_core_gh_components()[ $prefix ] ?? null;
	if ( ! $c ) {
		return '';
	}
	if ( 'theme' === $c[0] ) {
		$theme = wp_get_theme( $c[1] );
		return $theme->exists() ? (string) $theme->get( 'Version' ) : '';
	}
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$plugins = get_plugins();
	return isset( $plugins[ $c[1] ] ) ? (string) $plugins[ $c[1] ]['Version'] : '';
}

/**
 * Adds the plugin updates to WordPress's update list.
 *
 * @param mixed $transient Value being saved.
 */
function gemr_core_gh_plugin_updates( $transient ) {
	if ( ! is_object( $transient ) ) {
		return $transient;
	}
	$release = gemr_core_gh_release();
	foreach ( gemr_core_gh_components() as $prefix => $c ) {
		if ( 'plugin' !== $c[0] ) {
			continue;
		}
		$installed = gemr_core_gh_installed( $prefix );
		if ( '' === $installed || empty( $release['items'][ $prefix ] ) ) {
			continue;
		}
		$item  = $release['items'][ $prefix ];
		$entry = (object) array(
			'id'            => 'github.com/' . gemr_core_gh_repo() . '/' . $prefix,
			'slug'          => $prefix,
			'plugin'        => $c[1],
			'new_version'   => $item['version'],
			'url'           => $release['url'],
			'package'       => $item['package'],
			'requires'      => '6.6',
			'requires_php'  => '8.1',
			'icons'         => array(),
			'banners'       => array(),
			'compatibility' => new stdClass(),
		);
		if ( version_compare( $item['version'], $installed, '>' ) ) {
			$transient->response[ $c[1] ] = $entry;
			unset( $transient->no_update[ $c[1] ] );
		} else {
			$transient->no_update[ $c[1] ] = $entry;
			unset( $transient->response[ $c[1] ] );
		}
	}
	return $transient;
}
add_filter( 'pre_set_site_transient_update_plugins', 'gemr_core_gh_plugin_updates' );

/**
 * Adds the theme update to WordPress's update list.
 *
 * @param mixed $transient Value being saved.
 */
function gemr_core_gh_theme_updates( $transient ) {
	if ( ! is_object( $transient ) ) {
		return $transient;
	}
	$release = gemr_core_gh_release();
	foreach ( gemr_core_gh_components() as $prefix => $c ) {
		if ( 'theme' !== $c[0] ) {
			continue;
		}
		$installed = gemr_core_gh_installed( $prefix );
		if ( '' === $installed || empty( $release['items'][ $prefix ] ) ) {
			continue;
		}
		$item  = $release['items'][ $prefix ];
		$entry = array(
			'theme'        => $c[1],
			'new_version'  => $item['version'],
			'url'          => $release['url'],
			'package'      => $item['package'],
			'requires'     => '6.6',
			'requires_php' => '8.1',
		);
		if ( version_compare( $item['version'], $installed, '>' ) ) {
			$transient->response[ $c[1] ] = $entry;
			unset( $transient->no_update[ $c[1] ] );
		} else {
			$transient->no_update[ $c[1] ] = $entry;
			unset( $transient->response[ $c[1] ] );
		}
	}
	return $transient;
}
add_filter( 'pre_set_site_transient_update_themes', 'gemr_core_gh_theme_updates' );

/**
 * Checks a downloaded update against the fingerprint published in update.json, so a damaged or
 * altered file is never installed.
 *
 * @param mixed  $reply   False, or what another filter returned.
 * @param string $package Package URL.
 */
function gemr_core_gh_download( $reply, $package ) {
	if ( false !== $reply ) {
		return $reply;
	}
	$expected = '';
	foreach ( (array) ( gemr_core_gh_release()['items'] ?? array() ) as $item ) {
		if ( $item['package'] === $package ) {
			$expected = $item['sha256'];
		}
	}
	if ( '' === $expected ) {
		return $reply; // Not ours, or no fingerprint published: WordPress downloads it as usual.
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$file = download_url( $package, 300 );
	if ( is_wp_error( $file ) ) {
		return $file;
	}
	if ( ! hash_equals( $expected, (string) hash_file( 'sha256', $file ) ) ) {
		wp_delete_file( $file );
		return new WP_Error( 'gemr_gh_checksum', __( 'ملف التحديث لا يطابق البصمة المنشورة، فلم يُثبَّت. حاول مرة أخرى لاحقاً.', 'gemr-core' ) );
	}
	return $file;
}
add_filter( 'upgrader_pre_download', 'gemr_core_gh_download', 10, 2 );

/**
 * "View version details" on the plugins and updates screens: the release notes.
 *
 * @param mixed  $result Result.
 * @param string $action Action.
 * @param object $args   Arguments.
 */
function gemr_core_gh_plugin_info( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) ) {
		return $result;
	}
	$c = gemr_core_gh_components()[ $args->slug ] ?? null;
	if ( ! $c || 'plugin' !== $c[0] ) {
		return $result;
	}
	$release = gemr_core_gh_release();
	if ( empty( $release['items'][ $args->slug ] ) ) {
		return $result;
	}
	$notes = '' !== trim( (string) $release['notes'] ) ? (string) $release['notes'] : __( 'انظر سجل الإصدارات.', 'gemr-core' );
	return (object) array(
		'name'          => 'gemr-core' === $args->slug ? 'GEMR Core' : 'GEMR Import',
		'slug'          => $args->slug,
		'version'       => $release['items'][ $args->slug ]['version'],
		'author'        => esc_html__( 'المؤسسة العامة للجيولوجيا والثروة المعدنية', 'gemr-core' ),
		'homepage'      => $release['url'],
		'requires'      => '6.6',
		'requires_php'  => '8.1',
		'last_updated'  => $release['date'],
		'download_link' => $release['items'][ $args->slug ]['package'],
		'sections'      => array(
			'changelog' => '<h4>' . esc_html( $release['tag'] ) . '</h4>' . wpautop( esc_html( str_replace( array( '**', '`' ), '', $notes ) ) ),
		),
	);
}
add_filter( 'plugins_api', 'gemr_core_gh_plugin_info', 20, 3 );

/**
 * After an update, check again next time instead of trusting the cache.
 */
function gemr_core_gh_after_update() {
	delete_site_transient( 'gemr_core_gh_release' );
}
add_action( 'upgrader_process_complete', 'gemr_core_gh_after_update' );

/**
 * Removes the access token that version 1.8.0 could store: it is no longer used.
 */
function gemr_core_gh_forget_token() {
	$saved = get_option( 'gemr_core_github', null );
	if ( is_array( $saved ) && array_key_exists( 'token', $saved ) ) {
		unset( $saved['token'] );
		if ( ( $saved['repo'] ?? '' ) === 'Geology-sy/gemr-core-theme' ) {
			unset( $saved['repo'] );
		}
		update_option( 'gemr_core_github', $saved, false );
		delete_site_transient( 'gemr_core_gh_release' );
	}
}
add_action( 'admin_init', 'gemr_core_gh_forget_token', 1 );

/* -------------------------------------------------------------------------- */
/* Settings > Site updates                                                    */
/* -------------------------------------------------------------------------- */

/**
 * Menu entry.
 */
function gemr_core_gh_menu() {
	add_options_page( __( 'تحديثات الموقع', 'gemr-core' ), __( 'تحديثات الموقع', 'gemr-core' ), 'update_plugins', 'gemr-core-github', 'gemr_core_gh_page' );
}
add_action( 'admin_menu', 'gemr_core_gh_menu' );

/**
 * Saves the source, or checks for updates now.
 */
function gemr_core_gh_save() {
	if ( ! isset( $_POST['gemr_core_gh_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'update_plugins' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_gh_nonce'] ) ), 'gemr_core_gh' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	if ( isset( $_POST['gemr_gh_repo'] ) ) {
		$repo = trim( sanitize_text_field( wp_unslash( $_POST['gemr_gh_repo'] ) ) );
		update_option( 'gemr_core_github', array( 'repo' => $repo === GEMR_CORE_UPDATES_REPO ? '' : $repo ), false );
	}
	delete_site_transient( 'gemr_core_gh_release' );
	delete_site_transient( 'update_plugins' );
	delete_site_transient( 'update_themes' );
	if ( isset( $_POST['gemr_gh_check'] ) ) {
		wp_safe_redirect( admin_url( 'update-core.php?force-check=1' ) );
		exit;
	}
	gemr_core_gh_release( true );
	wp_safe_redirect( add_query_arg( 'gemr_msg', 'saved', admin_url( 'options-general.php?page=gemr-core-github' ) ) );
	exit;
}
add_action( 'admin_init', 'gemr_core_gh_save' );

/**
 * The settings page: status, check now, and the source repository.
 */
function gemr_core_gh_page() {
	if ( ! current_user_can( 'update_plugins' ) ) {
		return;
	}
	$release = gemr_core_gh_release();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$msg   = isset( $_GET['gemr_msg'] ) ? sanitize_key( wp_unslash( $_GET['gemr_msg'] ) ) : '';
	$names = array(
		'gemr-core'   => 'GEMR Core',
		'gemr-strata' => 'GEMR Strata',
		'gemr-import' => 'GEMR Import',
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'تحديثات الموقع', 'gemr-core' ); ?></h1>
		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'حُفظ وفُحص آخر إصدار.', 'gemr-core' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'عند نشر إصدار جديد للموقع يظهر التحديث في لوحة التحكم ← التحديثات، ويُثبَّت بزر «تحديث» كأي إضافة. لا يحتاج أي رمز أو إعداد. الموقع يفحص كل 6 ساعات، أو فوراً بالزر أدناه.', 'gemr-core' ); ?></p>

		<?php if ( ! empty( $release['error'] ) ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( $release['error'] ); ?></p></div>
		<?php endif; ?>
		<table class="widefat striped" style="max-width:720px">
			<thead><tr><th><?php esc_html_e( 'المكوّن', 'gemr-core' ); ?></th><th><?php esc_html_e( 'المثبّت', 'gemr-core' ); ?></th><th><?php esc_html_e( 'آخر إصدار', 'gemr-core' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $names as $prefix => $label ) : ?>
				<?php
				$installed = gemr_core_gh_installed( $prefix );
				if ( '' === $installed ) {
					continue;
				}
				$latest = (string) ( $release['items'][ $prefix ]['version'] ?? '' );
				$state  = '' === $latest ? '' : ( version_compare( $latest, $installed, '>' ) ? __( 'يوجد تحديث', 'gemr-core' ) : __( 'محدّث', 'gemr-core' ) );
				?>
				<tr><td><?php echo esc_html( $label ); ?></td><td dir="ltr"><?php echo esc_html( $installed ); ?></td><td dir="ltr"><?php echo esc_html( '' !== $latest ? $latest : '—' ); ?></td><td><?php echo esc_html( $state ); ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">
			<?php
			if ( ! empty( $release['tag'] ) ) {
				/* translators: %s: release tag. */
				echo esc_html( sprintf( __( 'آخر إصدار: %s.', 'gemr-core' ), $release['tag'] ) ) . ' ';
			}
			if ( ! empty( $release['checked'] ) ) {
				/* translators: %s: time since the last check. */
				echo esc_html( sprintf( __( 'آخر فحص قبل %s.', 'gemr-core' ), human_time_diff( (int) $release['checked'] ) ) );
			}
			?>
		</p>

		<?php if ( ! empty( $release['tag'] ) && '' !== trim( (string) $release['notes'] ) ) : ?>
			<div class="card" style="max-width:720px">
				<h2 class="title">
					<?php
					/* translators: %s: release tag. */
					echo esc_html( sprintf( __( 'ما الجديد في %s', 'gemr-core' ), $release['tag'] ) );
					?>
				</h2>
				<?php echo wp_kses_post( wpautop( esc_html( str_replace( array( '**', '`' ), '', (string) $release['notes'] ) ) ) ); ?>
			</div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'gemr_core_gh', 'gemr_core_gh_nonce' ); ?>
			<p><button type="submit" name="gemr_gh_check" value="1" class="button button-primary"><?php esc_html_e( 'تحقّق من التحديثات الآن', 'gemr-core' ); ?></button></p>

			<details style="margin-top:24px">
				<summary><?php esc_html_e( 'متقدّم: مصدر التحديثات', 'gemr-core' ); ?></summary>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="gemr-gh-repo"><?php esc_html_e( 'مستودع التحديثات العام', 'gemr-core' ); ?></label></th>
						<td>
							<input type="text" id="gemr-gh-repo" name="gemr_gh_repo" class="regular-text" dir="ltr" value="<?php echo esc_attr( gemr_core_gh_repo() ); ?>">
							<p class="description"><?php esc_html_e( 'لا تغيّره إلا إذا نُقلت التحديثات إلى مستودع آخر. الصيغة: المؤسسة/المستودع.', 'gemr-core' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'حفظ وفحص', 'gemr-core' ), 'secondary', 'submit', false ); ?>
			</details>
		</form>
	</div>
	<?php
}
