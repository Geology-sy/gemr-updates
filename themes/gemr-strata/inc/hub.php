<?php
/**
 * Site settings hub: one menu ("Site settings") with tabs for every setting of the site — the theme's own,
 * GEMR Core's, and those of the import and transfer plugins while they are installed. The plugins put their
 * screens here through the gemr_settings_parent filter and fall back to Settings or Tools without this theme.
 *
 * Tabs are groups of screens (Site and appearance, Content, Complaints, Access, Updates and tools); a screen
 * this file does not know joins "Other". When GEMR Core is missing or inactive, every dashboard screen shows a
 * red notice until it is installed and active.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugins' settings screens go under this menu.
 */
function gemr_strata_hub_parent() {
	return 'gemr-settings';
}
add_filter( 'gemr_settings_parent', 'gemr_strata_hub_parent' );

/**
 * Groups of screens (the tabs), in order, with the screens each holds and a line on what they do.
 *
 * @return array<string,array{title:string,pages:array<string,string>}>
 */
function gemr_strata_hub_groups() {
	$groups = array(
		'overview'    => array(
			'title' => __( 'نظرة عامة', 'gemr-strata' ),
			'pages' => array( 'gemr-settings' => __( 'حالة الموقع وإضافاته، وروابط كل الإعدادات.', 'gemr-strata' ) ),
		),
		'site'        => array(
			'title' => __( 'الموقع والمظهر', 'gemr-strata' ),
			'pages' => array(
				'gemr-core-org'          => __( 'الاسم والعنوان والهاتف ووسائل التواصل، ومحركات البحث وصورة المشاركة.', 'gemr-strata' ),
				'gemr-strata-appearance' => __( 'نص التذييل وشعار الجمهورية، ورموز الخامات، وروابط القوائم وأيقونة الموقع.', 'gemr-strata' ),
				'gemr-core-ui'           => __( 'كل عبارة تظهر للزوار، بالعربية والإنكليزية.', 'gemr-strata' ),
				'gemr-core-languages'    => __( 'النسخة الإنكليزية: متى تظهر للزوار، وروابط الترجمة.', 'gemr-strata' ),
			),
		),
		'content'     => array(
			'title' => __( 'المحتوى', 'gemr-strata' ),
			'pages' => array(
				'gemr-core-layouts'   => __( 'ترتيب أجزاء صفحات المحافظة والخام والمديرية وإخفاؤها وعناوينها.', 'gemr-strata' ),
				'gemr-core-lists'     => __( 'خيارات القوائم المنسدلة: أنواع الفرص وحالاتها، أنواع المديريات…', 'gemr-strata' ),
				'gemr-core-redirects' => __( 'تحويل الروابط القديمة، والعناوين التي طلبها الزوار ولم يجدوها.', 'gemr-strata' ),
			),
		),
		'complaints'  => array(
			'title' => __( 'الشكاوى', 'gemr-strata' ),
			'pages' => array( 'gemr-core-complaints' => __( 'أنواع الشكاوى والجهات المختصة ومدد الرد والرسائل.', 'gemr-strata' ) ),
		),
		'access'      => array(
			'title' => __( 'الصلاحيات والأمان', 'gemr-strata' ),
			'pages' => array(
				'gemr-core-access' => __( 'الأدوار وما يحق لكل دور، واعتماد المحتوى قبل النشر.', 'gemr-strata' ),
				'gemr-audit'       => __( 'من غيّر ماذا ومتى.', 'gemr-strata' ),
			),
		),
		'maintenance' => array(
			'title' => __( 'التحديثات والأدوات', 'gemr-strata' ),
			'pages' => array(
				'gemr-core-github' => __( 'تحديث الإضافة والقالب من المستودع، والفحص الآن.', 'gemr-strata' ),
				'gemr-core-tools'  => __( 'تفريغ الذاكرة المؤقتة وإعادة إنشاء البيانات وغيرها.', 'gemr-strata' ),
				'gemr-import'      => __( 'استيراد محتوى الموقع (إضافة الاستيراد).', 'gemr-strata' ),
				'gemr-transfer'    => __( 'نقل المستخدمين بين المواقع (إضافة النقل).', 'gemr-strata' ),
			),
		),
	);
	/**
	 * Lets a plugin place its screen in a group: add [ group => [ pages => [ slug => description ] ] ].
	 */
	$groups          = (array) apply_filters( 'gemr_settings_groups', $groups );
	$groups['other'] = array(
		'title' => __( 'أخرى', 'gemr-strata' ),
		'pages' => (array) ( $groups['other']['pages'] ?? array() ),
	);
	return $groups;
}

/**
 * The screens actually registered in the menu that the current user can open: slug => title, in menu order.
 *
 * @return array<string,string>
 */
function gemr_strata_hub_pages() {
	global $submenu;
	$out = array();
	foreach ( (array) ( $submenu[ gemr_strata_hub_parent() ] ?? array() ) as $item ) {
		if ( current_user_can( $item[1] ) ) {
			$out[ (string) $item[2] ] = wp_strip_all_tags( (string) $item[0] );
		}
	}
	return $out;
}

/**
 * Group of a screen.
 *
 * @param string $slug Page slug.
 */
function gemr_strata_hub_group_of( $slug ) {
	foreach ( gemr_strata_hub_groups() as $key => $group ) {
		if ( isset( $group['pages'][ $slug ] ) ) {
			return $key;
		}
	}
	return 'other';
}

/**
 * The hub screen being shown, or ''.
 */
function gemr_strata_hub_current() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen, read only.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	return '' !== $page && isset( gemr_strata_hub_pages()[ $page ] ) ? $page : '';
}

/**
 * The menu and the theme's own screens. Runs early so the plugins' screens find their parent.
 */
function gemr_strata_hub_menu() {
	$title = __( 'إعدادات الموقع', 'gemr-strata' );
	add_menu_page( $title, $title, 'manage_options', gemr_strata_hub_parent(), 'gemr_strata_hub_overview', 'dashicons-admin-settings', 3 );
	add_submenu_page( gemr_strata_hub_parent(), $title, __( 'نظرة عامة', 'gemr-strata' ), 'manage_options', gemr_strata_hub_parent(), 'gemr_strata_hub_overview' );
	add_submenu_page( gemr_strata_hub_parent(), __( 'المظهر والتذييل', 'gemr-strata' ), __( 'المظهر والتذييل', 'gemr-strata' ), 'edit_theme_options', 'gemr-strata-appearance', 'gemr_strata_hub_appearance' );
}
add_action( 'admin_menu', 'gemr_strata_hub_menu', 5 );

/**
 * Orders the menu's entries by group, as the tabs are.
 */
function gemr_strata_hub_sort() {
	global $submenu;
	$parent = gemr_strata_hub_parent();
	if ( empty( $submenu[ $parent ] ) ) {
		return;
	}
	$rank = array();
	$i    = 0;
	foreach ( gemr_strata_hub_groups() as $group ) {
		foreach ( array_keys( $group['pages'] ) as $slug ) {
			$rank[ $slug ] = $i++;
		}
	}
	$items = $submenu[ $parent ];
	usort(
		$items,
		static function ( $a, $b ) use ( $rank ) {
			return ( $rank[ $a[2] ] ?? 999 ) <=> ( $rank[ $b[2] ] ?? 999 );
		}
	);
	$submenu[ $parent ] = $items; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- reordering our own menu.
}
add_action( 'admin_menu', 'gemr_strata_hub_sort', 999 );

/**
 * Old addresses of the screens (Settings > …, Tools > …) open them in the hub.
 */
function gemr_strata_hub_old_urls() {
	global $pagenow;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- redirect only.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( '' !== $page && in_array( $pagenow, array( 'options-general.php', 'tools.php' ), true ) && isset( gemr_strata_hub_pages()[ $page ] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- same query, new address.
		wp_safe_redirect( add_query_arg( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
add_action( 'admin_page_access_denied', 'gemr_strata_hub_old_urls' );

/**
 * Body class for the hub's screens.
 *
 * @param string $classes Classes.
 */
function gemr_strata_hub_body_class( $classes ) {
	return '' !== gemr_strata_hub_current() ? $classes . ' gemr-hub-screen' : $classes;
}
add_filter( 'admin_body_class', 'gemr_strata_hub_body_class' );

/**
 * Styles (and, on the appearance screen, the media picker) of the hub.
 */
function gemr_strata_hub_assets() {
	$page = gemr_strata_hub_current();
	if ( '' === $page ) {
		return;
	}
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'gemr-strata-hub', $uri . '/assets/css/admin-hub.css', array(), (string) filemtime( $dir . '/assets/css/admin-hub.css' ) );
	if ( 'gemr-strata-appearance' === $page ) {
		wp_enqueue_media();
		wp_enqueue_script( 'gemr-strata-hub', $uri . '/assets/js/admin-hub.js', array( 'jquery' ), (string) filemtime( $dir . '/assets/js/admin-hub.js' ), true );
	}
}
add_action( 'admin_enqueue_scripts', 'gemr_strata_hub_assets' );

/**
 * State of GEMR Core: active, inactive (installed) or missing.
 */
function gemr_strata_core_state() {
	if ( gemr_strata_has_core() ) {
		return 'active';
	}
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	return isset( get_plugins()['gemr-core/gemr-core.php'] ) ? 'inactive' : 'missing';
}

/**
 * Button that activates or installs GEMR Core, for those allowed to.
 *
 * @param string $state inactive|missing.
 */
function gemr_strata_core_action( $state ) {
	if ( 'inactive' === $state && current_user_can( 'activate_plugins' ) ) {
		$url = wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( 'gemr-core/gemr-core.php' ) ), 'activate-plugin_gemr-core/gemr-core.php' );
		return '<a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'تفعيل GEMR Core', 'gemr-strata' ) . '</a>';
	}
	if ( 'missing' === $state && current_user_can( 'install_plugins' ) ) {
		return '<a class="button button-primary" href="' . esc_url( admin_url( 'plugin-install.php?tab=upload' ) ) . '">' . esc_html__( 'رفع إضافة GEMR Core', 'gemr-strata' ) . '</a>';
	}
	return '';
}

/**
 * Red notice on every dashboard screen while GEMR Core is missing or inactive.
 */
function gemr_strata_core_notice() {
	if ( gemr_strata_has_core() || ! current_user_can( 'activate_plugins' ) || '' !== gemr_strata_hub_current() ) {
		return; // On the hub's own screens the header says it.
	}
	$state = gemr_strata_core_state();
	$text  = 'missing' === $state
		? __( 'إضافة GEMR Core غير مثبّتة. الموقع يحتاجها ليعمل: الخامات والفرص والمديريات والخريطة والشكاوى وأغلب الإعدادات منها. ارفعها وفعّلها.', 'gemr-strata' )
		: __( 'إضافة GEMR Core مثبّتة لكنها غير مفعّلة. الموقع يحتاجها ليعمل: الخامات والفرص والمديريات والخريطة والشكاوى وأغلب الإعدادات منها.', 'gemr-strata' );
	echo '<div class="notice notice-error gemr-core-required"><p><strong>' . esc_html__( 'مطلوب:', 'gemr-strata' ) . '</strong> ' . esc_html( $text ) . '</p>';
	$action = gemr_strata_core_action( $state );
	if ( '' !== $action ) {
		echo '<p>' . $action . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in gemr_strata_core_action().
	}
	echo '</div>';
}
add_action( 'admin_notices', 'gemr_strata_core_notice' );

/**
 * Header and tabs above every hub screen (printed before the notices, which WordPress moves under the
 * screen's own heading).
 */
function gemr_strata_hub_chrome() {
	$current = gemr_strata_hub_current();
	if ( '' === $current ) {
		return;
	}
	$pages  = gemr_strata_hub_pages();
	$groups = gemr_strata_hub_groups();
	$active = gemr_strata_hub_group_of( $current );
	$tabs   = array(); // group => [ title, first page, pages ].
	foreach ( $pages as $slug => $title ) {
		$g = gemr_strata_hub_group_of( $slug );
		if ( ! isset( $tabs[ $g ] ) ) {
			$tabs[ $g ] = array(
				'title' => $groups[ $g ]['title'],
				'first' => $slug,
				'pages' => array(),
			);
		}
		$tabs[ $g ]['pages'][ $slug ] = $title;
	}
	$order = array_flip( array_keys( $groups ) );
	uksort( $tabs, static fn( $a, $b ) => ( $order[ $a ] ?? 99 ) <=> ( $order[ $b ] ?? 99 ) );
	$icon  = get_site_icon_url( 96 );
	$theme = wp_get_theme( get_template() );
	?>
	<div class="gemr-hub">
		<div class="gemr-hub-head">
			<div class="gemr-hub-brand">
				<?php if ( $icon ) : ?>
					<span class="gemr-hub-mark"><img src="<?php echo esc_url( $icon ); ?>" alt="" width="40" height="40"></span>
				<?php endif; ?>
				<div>
					<p class="gemr-hub-title"><?php esc_html_e( 'إعدادات الموقع', 'gemr-strata' ); ?></p>
					<p class="gemr-hub-meta">
						<?php
						if ( defined( 'GEMR_CORE_VERSION' ) ) {
							echo '<span dir="ltr">GEMR Core ' . esc_html( GEMR_CORE_VERSION ) . '</span>';
						}
						echo '<span dir="ltr">GEMR Strata ' . esc_html( (string) $theme->get( 'Version' ) ) . '</span>';
						?>
					</p>
				</div>
			</div>
			<nav class="gemr-hub-tabs" aria-label="<?php esc_attr_e( 'أقسام الإعدادات', 'gemr-strata' ); ?>">
				<?php
				foreach ( $tabs as $g => $tab ) {
					$on = $g === $active;
					printf(
						'<a href="%s" class="%s"%s>%s</a>',
						esc_url( admin_url( 'admin.php?page=' . $tab['first'] ) ),
						$on ? 'is-active' : '',
						$on ? ' aria-current="true"' : '',
						esc_html( $tab['title'] )
					);
				}
				?>
			</nav>
		</div>
		<?php if ( isset( $tabs[ $active ] ) && count( $tabs[ $active ]['pages'] ) > 1 ) : ?>
			<nav class="gemr-hub-sub" aria-label="<?php echo esc_attr( $tabs[ $active ]['title'] ); ?>">
				<?php
				foreach ( $tabs[ $active ]['pages'] as $slug => $title ) {
					$on = $slug === $current;
					printf(
						'<a href="%s" class="%s"%s>%s</a>',
						esc_url( admin_url( 'admin.php?page=' . $slug ) ),
						$on ? 'is-active' : '',
						$on ? ' aria-current="page"' : '',
						esc_html( $title )
					);
				}
				?>
			</nav>
		<?php endif; ?>
		<?php if ( ! gemr_strata_has_core() ) : ?>
			<div class="gemr-hub-alert" role="alert">
				<p><strong><?php esc_html_e( 'GEMR Core مطلوبة', 'gemr-strata' ); ?></strong> <?php esc_html_e( 'إعدادات المؤسسة والمحتوى والشكاوى والصلاحيات والتحديثات تظهر هنا حين تكون الإضافة مثبّتة ومفعّلة.', 'gemr-strata' ); ?></p>
				<?php echo gemr_strata_core_action( gemr_strata_core_state() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'admin_notices', 'gemr_strata_hub_chrome', -1000 );

/**
 * "Settings saved" after a Settings API form, as WordPress shows it under Settings (it does so only there).
 */
function gemr_strata_hub_settings_saved() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- message only.
	if ( '' !== gemr_strata_hub_current() && isset( $_GET['settings-updated'] ) ) {
		settings_errors();
	}
}
add_action( 'admin_notices', 'gemr_strata_hub_settings_saved' );

/**
 * State of one of the site's plugins, for the overview.
 *
 * @param string $file Plugin file.
 * @return array{0:string,1:string,2:string} state class, label, action HTML.
 */
function gemr_strata_hub_plugin_state( $file ) {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$all = get_plugins();
	if ( ! isset( $all[ $file ] ) ) {
		return array( 'is-off', __( 'غير مثبّتة', 'gemr-strata' ), '' );
	}
	/* translators: %s: version. */
	$version = sprintf( __( 'الإصدار %s', 'gemr-strata' ), $all[ $file ]['Version'] );
	if ( is_plugin_active( $file ) ) {
		return array( 'is-on', __( 'مفعّلة', 'gemr-strata' ) . ' · ' . $version, '' );
	}
	$action = current_user_can( 'activate_plugins' )
		? '<a href="' . esc_url( wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ) ) . '">' . esc_html__( 'تفعيل', 'gemr-strata' ) . '</a>'
		: '';
	return array( 'is-idle', __( 'غير مفعّلة', 'gemr-strata' ) . ' · ' . $version, $action );
}

/**
 * Overview: state of the site's parts, then every settings screen by group.
 */
function gemr_strata_hub_overview() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$core   = gemr_strata_core_state();
	$theme  = wp_get_theme( get_template() );
	$update = get_site_transient( 'update_plugins' );
	$utheme = get_site_transient( 'update_themes' );
	$news   = array();
	if ( isset( $update->response['gemr-core/gemr-core.php'] ) ) {
		$news[] = 'GEMR Core ' . $update->response['gemr-core/gemr-core.php']->new_version;
	}
	if ( isset( $utheme->response[ get_template() ] ) ) {
		$news[] = 'GEMR Strata ' . $utheme->response[ get_template() ]['new_version'];
	}
	$state = array(
		array(
			'GEMR Core',
			'active' === $core ? 'is-on' : 'is-error',
			'active' === $core ? __( 'مفعّلة', 'gemr-strata' ) . ' · ' . sprintf( /* translators: %s: version. */ __( 'الإصدار %s', 'gemr-strata' ), GEMR_CORE_VERSION ) : ( 'missing' === $core ? __( 'غير مثبّتة، ومطلوبة', 'gemr-strata' ) : __( 'غير مفعّلة، ومطلوبة', 'gemr-strata' ) ),
			'active' === $core ? '' : gemr_strata_core_action( $core ),
		),
		array( 'GEMR Strata', 'is-on', __( 'القالب المفعّل', 'gemr-strata' ) . ' · ' . sprintf( /* translators: %s: version. */ __( 'الإصدار %s', 'gemr-strata' ), $theme->get( 'Version' ) ), '' ),
		array(
			__( 'التحديثات', 'gemr-strata' ),
			$news ? 'is-idle' : 'is-on',
			/* translators: %s: versions available. */
			$news ? sprintf( __( 'متوفّر: %s', 'gemr-strata' ), implode( '، ', $news ) ) : __( 'لا تحديثات معلّقة', 'gemr-strata' ),
			$news && current_user_can( 'update_plugins' ) ? '<a href="' . esc_url( admin_url( 'update-core.php' ) ) . '">' . esc_html__( 'تحديث الآن', 'gemr-strata' ) . '</a>' : '',
		),
	);
	foreach ( array(
		'gemr-import/gemr-import.php'     => __( 'إضافة الاستيراد', 'gemr-strata' ),
		'gemr-transfer/gemr-transfer.php' => __( 'إضافة نقل المستخدمين', 'gemr-strata' ),
	) as $file => $name ) {
		list( $class, $label, $action ) = gemr_strata_hub_plugin_state( $file );
		$state[]                        = array( $name, $class, $label, $action );
	}
	$pages  = gemr_strata_hub_pages();
	$groups = gemr_strata_hub_groups();
	?>
	<div class="wrap gemr-hub-overview">
		<h1><?php esc_html_e( 'نظرة عامة', 'gemr-strata' ); ?></h1>
		<h2 class="gemr-hub-h2"><?php esc_html_e( 'حالة الموقع', 'gemr-strata' ); ?></h2>
		<ul class="gemr-hub-state">
			<?php foreach ( $state as $row ) : ?>
				<li class="<?php echo esc_attr( $row[1] ); ?>">
					<strong><?php echo esc_html( $row[0] ); ?></strong>
					<span><?php echo esc_html( $row[2] ); ?></span>
					<?php echo $row[3]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built. ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<h2 class="gemr-hub-h2"><?php esc_html_e( 'كل الإعدادات', 'gemr-strata' ); ?></h2>
		<div class="gemr-hub-cards">
			<?php
			foreach ( $groups as $g => $group ) {
				if ( 'overview' === $g ) {
					continue;
				}
				$items = '';
				foreach ( $pages as $slug => $title ) {
					if ( gemr_strata_hub_group_of( $slug ) === $g ) {
						$items .= '<li><a href="' . esc_url( admin_url( 'admin.php?page=' . $slug ) ) . '">' . esc_html( $title ) . '</a>'
							. ( isset( $group['pages'][ $slug ] ) ? '<span>' . esc_html( $group['pages'][ $slug ] ) . '</span>' : '' ) . '</li>';
					}
				}
				if ( '' !== $items ) {
					echo '<section class="gemr-hub-card"><h3>' . esc_html( $group['title'] ) . '</h3><ul>' . $items . '</ul></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				}
			}
			$more = array();
			if ( post_type_exists( 'gemr_ore' ) && function_exists( 'gemr_core_map_cap' ) && current_user_can( gemr_core_map_cap() ) ) {
				$more[] = array( admin_url( 'edit.php?post_type=gemr_ore&page=gemr-core-map' ), __( 'بيانات الخريطة', 'gemr-strata' ), __( 'مواقع الخامات ورموزها وألوانها على الخريطة.', 'gemr-strata' ) );
			}
			if ( current_user_can( 'edit_theme_options' ) ) {
				$more[] = array( admin_url( 'nav-menus.php' ), __( 'قوائم الموقع', 'gemr-strata' ), __( 'روابط القائمة الرئيسية والتذييل وصفحة الخطأ.', 'gemr-strata' ) );
			}
			if ( $more ) {
				echo '<section class="gemr-hub-card"><h3>' . esc_html__( 'في أماكن أخرى من اللوحة', 'gemr-strata' ) . '</h3><ul>';
				foreach ( $more as $row ) {
					echo '<li><a href="' . esc_url( $row[0] ) . '">' . esc_html( $row[1] ) . '</a><span>' . esc_html( $row[2] ) . '</span></li>';
				}
				echo '</ul></section>';
			}
			?>
		</div>
	</div>
	<?php
}

/**
 * Appearance and footer (the theme's own settings, kept as theme options).
 */
function gemr_strata_hub_appearance() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$emblem = (int) get_theme_mod( 'gemr_emblem' );
	$about  = (string) get_theme_mod( 'gemr_footer_about', '' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$saved = isset( $_GET['gemr_msg'] ) && 'saved' === sanitize_key( wp_unslash( $_GET['gemr_msg'] ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'المظهر والتذييل', 'gemr-strata' ); ?></h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'حُفظت التغييرات.', 'gemr-strata' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="gemr_strata_appearance">
			<?php wp_nonce_field( 'gemr_strata_appearance' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="gemr-footer-about"><?php esc_html_e( 'نص تعريفي قصير في التذييل', 'gemr-strata' ); ?></label></th>
					<td>
						<textarea id="gemr-footer-about" name="gemr_footer_about" rows="3" class="large-text" aria-describedby="gemr-footer-about-help"><?php echo esc_textarea( $about ); ?></textarea>
						<p class="description" id="gemr-footer-about-help"><?php esc_html_e( 'سطر أو سطران تحت شعار المؤسسة في أسفل كل صفحة. فارغ = الوصف الافتراضي.', 'gemr-strata' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'شعار الجمهورية في التذييل', 'gemr-strata' ); ?></th>
					<td>
						<div class="gemr-hub-media" data-gemr-media>
							<input type="hidden" name="gemr_emblem" value="<?php echo esc_attr( (string) $emblem ); ?>" data-gemr-media-id>
							<div class="gemr-hub-media-preview" data-gemr-media-preview><?php echo $emblem ? wp_get_attachment_image( $emblem, 'thumbnail' ) : ''; ?></div>
							<button type="button" class="button" data-gemr-media-pick data-title="<?php esc_attr_e( 'اختر شعار الجمهورية', 'gemr-strata' ); ?>"><?php esc_html_e( 'اختيار صورة', 'gemr-strata' ); ?></button>
							<button type="button" class="button-link button-link-delete" data-gemr-media-clear<?php echo $emblem ? '' : ' hidden'; ?>><?php esc_html_e( 'إزالة', 'gemr-strata' ); ?></button>
						</div>
						<p class="description"><?php esc_html_e( 'استخدم الملف الرسمي كما ورد في دليل الهوية البصرية. يظهر في التذييل فقط.', 'gemr-strata' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'العناوين الصغيرة فوق الأقسام', 'gemr-strata' ); ?></th>
					<td>
						<label><input type="checkbox" name="gemr_section_kickers" value="1"<?php checked( (bool) get_theme_mod( 'gemr_section_kickers', false ) ); ?>> <?php esc_html_e( 'إظهار السطر الصغير فوق عنوان كل قسم (مثل «أعمال المؤسسة» فوق «آخر الأخبار»)', 'gemr-strata' ); ?></label>
						<p class="description"><?php esc_html_e( 'مخفي افتراضياً: العنوان وحده أوضح. القسم الذي ليس له عنوان يظهر سطره الصغير عنواناً له.', 'gemr-strata' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'التمرير بعجلة الفأرة', 'gemr-strata' ); ?></th>
					<td>
						<label><input type="checkbox" name="gemr_smooth_scroll" value="1"<?php checked( (bool) get_theme_mod( 'gemr_smooth_scroll', true ) ); ?>> <?php esc_html_e( 'تمرير ناعم: الصفحة تنزلق قليلاً بدل أن تقفز مع كل حركة للعجلة', 'gemr-strata' ); ?></label>
						<p class="description"><?php esc_html_e( 'لا يغيّر شيئاً على الموبايل ولوحة اللمس ولوحة المفاتيح، ولا عند من اختار تقليل الحركة في جهازه.', 'gemr-strata' ); ?></p>
					</td>
				</tr>
				<?php if ( function_exists( 'gemr_core_ore_pattern_uri' ) ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'رموز الخامات', 'gemr-strata' ); ?></th>
						<td>
							<fieldset class="gemr-hub-choice" aria-describedby="gemr-ore-symbols-help">
								<legend class="screen-reader-text"><?php esc_html_e( 'رموز الخامات', 'gemr-strata' ); ?></legend>
								<?php
								$gemr_mode    = gemr_strata_ore_symbol_mode();
								$gemr_samples = array( 'limestone', 'phosphate', 'basalt', 'gypsum', 'salt' );
								$gemr_options = array(
									'image'   => array( __( 'صور الصخور', 'gemr-strata' ), __( 'صورة الرمز المعتمدة لكل صخر، أو الصورة المرفوعة له في بيانات الخريطة.', 'gemr-strata' ) ),
									'pattern' => array( __( 'نقوش الطبقات', 'gemr-strata' ), __( 'النقش الذي ترسم به الخرائط الجيولوجية كل صخر، بألوان الهوية. أوضح في الأحجام الصغيرة.', 'gemr-strata' ) ),
								);
								foreach ( $gemr_options as $gemr_value => $gemr_option ) :
									?>
									<label class="gemr-hub-choice-item">
										<input type="radio" name="gemr_ore_symbols" value="<?php echo esc_attr( $gemr_value ); ?>"<?php checked( $gemr_mode, $gemr_value ); ?>>
										<span class="gemr-hub-choice-swatches" aria-hidden="true">
											<?php
											foreach ( $gemr_samples as $gemr_ore ) {
												$gemr_src = 'pattern' === $gemr_value ? gemr_core_ore_pattern_uri( $gemr_ore, 48, 34 ) : ( function_exists( 'gemr_core_rock_image_url' ) ? gemr_core_rock_image_url( $gemr_ore ) : '' );
												if ( '' !== $gemr_src ) {
													echo '<img src="' . gemr_core_symbol_src( $gemr_src ) . '" alt="" width="48" height="34">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by gemr_core_symbol_src().
												}
											}
											?>
										</span>
										<strong><?php echo esc_html( $gemr_option[0] ); ?></strong>
										<span class="gemr-hub-choice-note"><?php echo esc_html( $gemr_option[1] ); ?></span>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description" id="gemr-ore-symbols-help"><?php esc_html_e( 'يسري على بطاقات الخامات، ورمز صفحة كل خام، والخرائط ومفتاحها، وبطاقات الفرص. الخام الذي ليس له نقش يبقى بصورته.', 'gemr-strata' ); ?></p>
						</td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'إعدادات أخرى للمظهر', 'gemr-strata' ); ?></th>
					<td class="gemr-hub-links">
						<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'قوائم الموقع', 'gemr-strata' ); ?></a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) ); ?>"><?php esc_html_e( 'أيقونة الموقع واسمه', 'gemr-strata' ); ?></a>
						<?php if ( function_exists( 'gemr_core_page_url' ) ) : ?>
							<a href="<?php echo esc_url( gemr_core_page_url( 'gemr-core-org' ) ); ?>"><?php esc_html_e( 'صورة مشاركة الروابط ووسائل التواصل', 'gemr-strata' ); ?></a>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'حفظ التغييرات', 'gemr-strata' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Saves the appearance screen.
 */
function gemr_strata_hub_appearance_save() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-strata' ) );
	}
	check_admin_referer( 'gemr_strata_appearance' );
	set_theme_mod( 'gemr_footer_about', sanitize_textarea_field( wp_unslash( $_POST['gemr_footer_about'] ?? '' ) ) );
	$emblem = absint( $_POST['gemr_emblem'] ?? 0 );
	set_theme_mod( 'gemr_emblem', $emblem && wp_attachment_is_image( $emblem ) ? $emblem : 0 );
	set_theme_mod( 'gemr_section_kickers', ! empty( $_POST['gemr_section_kickers'] ) );
	set_theme_mod( 'gemr_smooth_scroll', ! empty( $_POST['gemr_smooth_scroll'] ) );
	if ( isset( $_POST['gemr_ore_symbols'] ) ) {
		set_theme_mod( 'gemr_ore_symbols', 'pattern' === sanitize_key( wp_unslash( $_POST['gemr_ore_symbols'] ) ) ? 'pattern' : 'image' );
	}
	if ( function_exists( 'gemr_core_cache_flush' ) ) {
		gemr_core_cache_flush(); // Sections are cached with their headings and ore symbols.
	}
	if ( function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( 'appearance_saved', 'theme', 0 );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=gemr-strata-appearance&gemr_msg=saved' ) );
	exit;
}
add_action( 'admin_post_gemr_strata_appearance', 'gemr_strata_hub_appearance_save' );
