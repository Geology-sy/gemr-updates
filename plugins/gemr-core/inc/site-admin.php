<?php
/**
 * Dashboard control of two things that used to be fixed in code:
 *  - Interface phrases (Settings > Interface phrases): any short text of the site's interface can be
 *    reworded per language. The original stays in the code as the default.
 *  - Social links (Settings > Organisation data): any number of networks, each a name and a link.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------- */
/* Social links                                                               */
/* -------------------------------------------------------------------------- */

/**
 * Social links: array of [ label, url ]. Falls back to the two older fields until the list is saved once.
 *
 * @return array<int,array<string,string>>
 */
function gemr_core_social() {
	$org = (array) get_option( 'gemr_core_org', array() );
	$out = array();
	if ( isset( $org['social'] ) && is_array( $org['social'] ) ) {
		foreach ( $org['social'] as $row ) {
			if ( ! empty( $row['label'] ) && ! empty( $row['url'] ) ) {
				$out[] = array(
					'label' => (string) $row['label'],
					'url'   => (string) $row['url'],
				);
			}
		}
		return $out;
	}
	foreach ( array( 'facebook' => 'Facebook', 'youtube' => 'YouTube' ) as $key => $label ) {
		if ( ! empty( $org[ $key ] ) ) {
			$out[] = array(
				'label' => $label,
				'url'   => (string) $org[ $key ],
			);
		}
	}
	return $out;
}

/**
 * Cleans the list sent by the settings screen (one JSON field).
 *
 * @param mixed $json Raw JSON.
 * @return array<int,array<string,string>>|null Null when nothing usable was sent.
 */
function gemr_core_social_sanitize( $json ) {
	$rows = is_string( $json ) ? json_decode( $json, true ) : null;
	if ( ! is_array( $rows ) ) {
		return null;
	}
	$out = array();
	foreach ( $rows as $row ) {
		$label = sanitize_text_field( (string) ( $row['label'] ?? '' ) );
		$url   = esc_url_raw( (string) ( $row['url'] ?? '' ) );
		if ( '' !== $label && '' !== $url ) {
			$out[] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
	}
	return array_slice( $out, 0, 12 );
}

/**
 * The editable list, printed inside the organisation settings form.
 */
function gemr_core_social_field() {
	$row = static function ( array $r ) {
		return '<tr><td><input type="text" data-k="label" value="' . esc_attr( (string) ( $r['label'] ?? '' ) ) . '" placeholder="Telegram"></td><td><input type="url" dir="ltr" data-k="url" value="' . esc_attr( (string) ( $r['url'] ?? '' ) ) . '" placeholder="https://"></td><td><button type="button" class="button-link button-link-delete" data-gemr-del>' . esc_html__( 'حذف', 'gemr-core' ) . '</button></td></tr>';
	};
	echo '<div data-gemr-rows style="max-width:720px"><input type="hidden" name="gemr_core_org[social_json]" data-gemr-json>';
	echo '<table class="widefat striped gemr-rows-table"><thead><tr><th>' . esc_html__( 'الاسم الظاهر', 'gemr-core' ) . '</th><th>' . esc_html__( 'الرابط', 'gemr-core' ) . '</th><th></th></tr></thead><tbody>';
	foreach ( gemr_core_social() as $r ) {
		echo $row( $r ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
	}
	echo '</tbody></table><template>' . $row( array() ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
	echo '<p><button type="button" class="button" data-gemr-add>' . esc_html__( 'إضافة رابط', 'gemr-core' ) . '</button></p>';
	echo '<p class="description">' . esc_html__( 'تظهر في التذييل بالترتيب نفسه، وتُضاف إلى بيانات المؤسسة لمحركات البحث. أي شبكة: فيسبوك، يوتيوب، تلغرام، إكس، لينكدإن…', 'gemr-core' ) . '</p></div>';
}

/* -------------------------------------------------------------------------- */
/* Interface phrases                                                          */
/* -------------------------------------------------------------------------- */

/**
 * Text domains whose phrases can be reworded.
 *
 * @return array<string,string> Domain => label.
 */
function gemr_core_ui_domains() {
	return array(
		'gemr-strata' => __( 'القالب (الهيدر، التذييل، الصفحات)', 'gemr-core' ),
		'gemr-core'   => __( 'الأقسام والخريطة والمحتوى', 'gemr-core' ),
	);
}

/**
 * Catalogue of interface phrases, read from data/ui-strings.json (built by tools/build-strings.py).
 *
 * @return array<string,array<int,string>> Domain => original texts.
 */
function gemr_core_ui_catalog() {
	$all = gemr_core_geo_file( 'ui-strings' );
	$out = array();
	foreach ( array_keys( gemr_core_ui_domains() ) as $domain ) {
		$out[ $domain ] = array_values( array_filter( (array) ( $all[ $domain ] ?? array() ), 'is_string' ) );
	}
	return $out;
}

/**
 * Saved rewordings: lang => domain => original => text.
 *
 * @return array<string,array<string,array<string,string>>>
 */
function gemr_core_ui_saved() {
	static $saved = null;
	if ( null === $saved ) {
		$saved = (array) get_option( 'gemr_core_ui_strings', array() );
	}
	return $saved;
}

/**
 * Applies a saved rewording to a phrase.
 *
 * @param string $translation Text WordPress is about to show.
 * @param string $text        Original text in the code.
 * @param string $domain      Text domain.
 */
function gemr_core_ui_filter( $translation, $text, $domain ) {
	static $index = null; // domain => original => true, for a cheap first test.
	if ( 'gemr-core' !== $domain && 'gemr-strata' !== $domain ) {
		return $translation;
	}
	if ( null === $index ) {
		$index = array();
		foreach ( gemr_core_ui_saved() as $domains ) {
			foreach ( (array) $domains as $d => $pairs ) {
				foreach ( (array) $pairs as $original => $custom ) {
					$index[ $d ][ $original ] = true;
				}
			}
		}
	}
	if ( empty( $index[ $domain ][ $text ] ) ) {
		return $translation;
	}
	$saved = gemr_core_ui_saved();
	$lang  = gemr_core_lang();
	return isset( $saved[ $lang ][ $domain ][ $text ] ) ? $saved[ $lang ][ $domain ][ $text ] : $translation;
}
add_filter( 'gettext', 'gemr_core_ui_filter', 20, 3 );

/**
 * Same for phrases with a context.
 *
 * @param string $translation Text to show.
 * @param string $text        Original.
 * @param string $context     Context (unused).
 * @param string $domain      Text domain.
 */
function gemr_core_ui_filter_x( $translation, $text, $context, $domain ) {
	return gemr_core_ui_filter( $translation, $text, $domain );
}
add_filter( 'gettext_with_context', 'gemr_core_ui_filter_x', 20, 4 );

/**
 * Same for phrases that carry a number ("%s result"): the rewording is used for every number.
 *
 * @param string $translation Text to show.
 * @param string $single      Original (singular).
 * @param string $plural      Original (plural).
 * @param int    $number      Number.
 * @param string $domain      Text domain.
 */
function gemr_core_ui_filter_n( $translation, $single, $plural, $number, $domain ) {
	return gemr_core_ui_filter( $translation, $single, $domain );
}
add_filter( 'ngettext', 'gemr_core_ui_filter_n', 20, 5 );

/**
 * Placeholders of a phrase (%s, %1$s, {name}), which a rewording has to keep.
 *
 * @param string $text Phrase.
 * @return array<int,string> Sorted list.
 */
function gemr_core_ui_tokens( $text ) {
	preg_match_all( '/%(?:\d+\$)?[sd]|\{[a-z]+\}/', (string) $text, $m );
	$tokens = $m[0];
	sort( $tokens );
	return $tokens;
}

/**
 * Languages the screen offers: WPML's active languages, otherwise the site language only.
 *
 * @return array<string,string> Code => name.
 */
function gemr_core_ui_languages() {
	$out   = array();
	$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	if ( is_array( $langs ) && $langs ) {
		foreach ( $langs as $code => $l ) {
			$out[ sanitize_key( $code ) ] = (string) ( $l['native_name'] ?? $code );
		}
		return $out;
	}
	$out[ gemr_core_lang() ] = get_bloginfo( 'language' );
	return $out;
}

/**
 * Menu entry under Settings.
 */
function gemr_core_ui_menu() {
	add_options_page(
		__( 'عبارات الواجهة', 'gemr-core' ),
		__( 'عبارات الواجهة', 'gemr-core' ),
		'manage_options',
		'gemr-core-ui',
		'gemr_core_ui_page'
	);
}
add_action( 'admin_menu', 'gemr_core_ui_menu' );

/**
 * Scripts of the two settings screens (editable rows, table filter).
 *
 * @param string $hook Admin page hook.
 */
function gemr_core_site_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'settings_page_gemr-core-ui', 'settings_page_gemr-core-org' ), true ) ) {
		return;
	}
	wp_enqueue_style( 'gemr-core-admin', GEMR_CORE_URL . 'assets/css/admin.css', array(), GEMR_CORE_VERSION );
	wp_enqueue_script( 'gemr-core-map-admin', GEMR_CORE_URL . 'assets/js/map-admin.js', array(), GEMR_CORE_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'gemr_core_site_admin_assets' );

/**
 * Saves the interface phrases of one language.
 */
function gemr_core_ui_save() {
	if ( ! isset( $_POST['gemr_core_ui_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_ui_nonce'] ) ), 'gemr_core_ui' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	$langs = gemr_core_ui_languages();
	$lang  = isset( $_POST['gemr_ui_lang'] ) ? sanitize_key( wp_unslash( $_POST['gemr_ui_lang'] ) ) : '';
	if ( ! isset( $langs[ $lang ] ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is sanitised below.
	$in    = isset( $_POST['gemr_ui'] ) && is_array( $_POST['gemr_ui'] ) ? wp_unslash( $_POST['gemr_ui'] ) : array();
	$saved = (array) get_option( 'gemr_core_ui_strings', array() );
	$new   = array();
	$bad   = 0;
	foreach ( gemr_core_ui_catalog() as $domain => $texts ) {
		foreach ( $texts as $text ) {
			$custom = trim( sanitize_textarea_field( (string) ( $in[ md5( $domain . '|' . $text ) ] ?? '' ) ) );
			if ( '' === $custom || $custom === $text ) {
				continue;
			}
			if ( gemr_core_ui_tokens( $custom ) !== gemr_core_ui_tokens( $text ) ) {
				++$bad; // A placeholder such as %s was removed or changed: the phrase would break.
				if ( isset( $saved[ $lang ][ $domain ][ $text ] ) ) {
					$new[ $domain ][ $text ] = $saved[ $lang ][ $domain ][ $text ];
				}
				continue;
			}
			$new[ $domain ][ $text ] = $custom;
		}
	}
	if ( $new ) {
		$saved[ $lang ] = $new;
	} else {
		unset( $saved[ $lang ] );
	}
	update_option( 'gemr_core_ui_strings', $saved );
	gemr_core_cache_flush();
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'     => 'gemr-core-ui',
				'lang'     => $lang,
				'gemr_msg' => 'saved',
				'gemr_bad' => $bad,
			),
			admin_url( 'options-general.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'gemr_core_ui_save' );

/**
 * English wording shipped with the plugin/theme, to show as the current text of the English screen.
 *
 * @param string $domain Text domain.
 * @return array<string,string>
 */
function gemr_core_ui_shipped_en( $domain ) {
	$file = 'gemr-core' === $domain
		? GEMR_CORE_DIR . 'languages/gemr-core-en_US.l10n.php'
		: get_template_directory() . '/languages/en_US.l10n.php';
	if ( is_readable( $file ) ) {
		$data = include $file;
		if ( is_array( $data ) && isset( $data['messages'] ) ) {
			return (array) $data['messages'];
		}
	}
	return array();
}

/**
 * The interface phrases screen.
 */
function gemr_core_ui_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$langs = gemr_core_ui_languages();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	$lang = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '';
	$msg  = isset( $_GET['gemr_msg'] ) ? sanitize_key( wp_unslash( $_GET['gemr_msg'] ) ) : '';
	$bad  = isset( $_GET['gemr_bad'] ) ? absint( $_GET['gemr_bad'] ) : 0;
	// phpcs:enable
	if ( ! isset( $langs[ $lang ] ) ) {
		$lang = isset( $langs[ gemr_core_lang() ] ) ? gemr_core_lang() : (string) array_key_first( $langs );
	}
	$saved   = (array) get_option( 'gemr_core_ui_strings', array() );
	$english = 0 === strpos( $lang, 'en' );
	?>
	<div class="wrap gemr-ui-admin">
		<h1><?php esc_html_e( 'عبارات الواجهة', 'gemr-core' ); ?></h1>
		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				esc_html_e( 'حُفظت العبارات.', 'gemr-core' );
				if ( $bad ) {
					/* translators: %d: number of phrases. */
					echo ' ' . esc_html( sprintf( __( 'لم تُحفظ %d عبارة لأن رمزاً مثل %%s أو {name} حُذف منها أو تغيّر؛ هذه الرموز يُوضع مكانها رقم أو اسم ويجب أن تبقى كما هي.', 'gemr-core' ), $bad ) );
				}
				?>
			</p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'العبارات القصيرة الثابتة في واجهة الموقع (الأزرار، العناوين الصغيرة، رسائل البحث، نصوص الخريطة…). اكتب صيغتك في العمود الأخير واحفظ؛ الخانة الفارغة تعني الصيغة الأصلية. نصوص الصفحات والأقسام نفسها تُعدَّل من محرر كل صفحة، لا من هنا.', 'gemr-core' ); ?></p>

		<?php if ( count( $langs ) > 1 ) : ?>
			<p class="gemr-ui-langs">
				<?php
				foreach ( $langs as $code => $name ) {
					printf( '<a class="button%s" href="%s">%s</a> ', $code === $lang ? ' button-primary' : '', esc_url( add_query_arg( array( 'page' => 'gemr-core-ui', 'lang' => $code ), admin_url( 'options-general.php' ) ) ), esc_html( $name ) );
				}
				?>
			</p>
		<?php endif; ?>

		<p><input type="search" class="regular-text" data-gemr-tablefilter placeholder="<?php esc_attr_e( 'ابحث عن عبارة…', 'gemr-core' ); ?>"> <label><input type="checkbox" data-gemr-onlyfilled> <?php esc_html_e( 'المعدَّلة فقط', 'gemr-core' ); ?></label></p>

		<form method="post">
			<?php wp_nonce_field( 'gemr_core_ui', 'gemr_core_ui_nonce' ); ?>
			<input type="hidden" name="gemr_ui_lang" value="<?php echo esc_attr( $lang ); ?>">
			<?php foreach ( gemr_core_ui_catalog() as $domain => $texts ) : ?>
				<?php $shipped = $english ? gemr_core_ui_shipped_en( $domain ) : array(); ?>
				<h2><?php echo esc_html( gemr_core_ui_domains()[ $domain ] ); ?></h2>
				<table class="widefat striped gemr-ui-table" data-gemr-filtered>
					<thead><tr><th><?php esc_html_e( 'العبارة الأصلية', 'gemr-core' ); ?></th><?php if ( $english ) : ?><th><?php esc_html_e( 'الترجمة الحالية', 'gemr-core' ); ?></th><?php endif; ?><th><?php esc_html_e( 'صيغتك', 'gemr-core' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $texts as $text ) : ?>
						<?php $custom = (string) ( $saved[ $lang ][ $domain ][ $text ] ?? '' ); ?>
						<tr>
							<td><?php echo esc_html( $text ); ?></td>
							<?php if ( $english ) : ?>
								<td dir="ltr"><?php echo esc_html( (string) ( $shipped[ $text ] ?? '' ) ); ?></td>
							<?php endif; ?>
							<td><input type="text" class="large-text" name="gemr_ui[<?php echo esc_attr( md5( $domain . '|' . $text ) ); ?>]" value="<?php echo esc_attr( $custom ); ?>" <?php echo $english ? 'dir="ltr"' : ''; ?>></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endforeach; ?>
			<?php submit_button( __( 'حفظ العبارات', 'gemr-core' ) ); ?>
		</form>
	</div>
	<?php
}
