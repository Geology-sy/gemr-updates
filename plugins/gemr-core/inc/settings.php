<?php
/**
 * Organisation details (single option, Settings API). Kept in the plugin so any theme can read them.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field definitions: key => [label, type].
 */
function gemr_core_org_fields() {
	return array(
		'state_line'    => array( __( 'اسم الدولة (الشريط العلوي)', 'gemr-core' ), 'text' ),
		'ministry_name' => array( __( 'اسم الوزارة', 'gemr-core' ), 'text' ),
		'ministry_url'  => array( __( 'رابط موقع الوزارة', 'gemr-core' ), 'url' ),
		'address'       => array( __( 'عنوان الإدارة العامة', 'gemr-core' ), 'text' ),
		'phone'         => array( __( 'الهاتف', 'gemr-core' ), 'tel' ),
		'email'         => array( __( 'البريد الإلكتروني', 'gemr-core' ), 'email' ),
		'hours'         => array( __( 'ساعات الدوام', 'gemr-core' ), 'text' ),
		'complaints'    => array( __( 'رابط صفحة الشكاوى', 'gemr-core' ), 'url' ),
		'track'         => array( __( 'رابط صفحة متابعة الشكوى', 'gemr-core' ), 'url' ),
		'databank_label' => array( __( 'زر الهيدر الأول: النص', 'gemr-core' ), 'text' ),
		'databank_url'   => array( __( 'زر الهيدر الأول: الرابط (بنك المعلومات، موقع منفصل)', 'gemr-core' ), 'url' ),
		'library_label'  => array( __( 'زر الهيدر الثاني: النص', 'gemr-core' ), 'text' ),
		'library_url'    => array( __( 'زر الهيدر الثاني: الرابط (المكتبة الرقمية، موقع منفصل)', 'gemr-core' ), 'url' ),
		'ai_training'   => array( __( 'السماح لزواحف تدريب نماذج الذكاء الاصطناعي (GPTBot، ClaudeBot، CCBot…)', 'gemr-core' ), 'checkbox' ),
		'seo_name'       => array( __( 'محركات البحث: الاسم بعد عنوان كل صفحة (قصير)', 'gemr-core' ), 'text' ),
		'seo_home_title' => array( __( 'محركات البحث: عنوان الصفحة الرئيسية', 'gemr-core' ), 'text' ),
		'seo_home_desc'  => array( __( 'محركات البحث: وصف الموقع (حتى 160 حرفاً)', 'gemr-core' ), 'textarea' ),
		'google_verify'  => array( __( 'رمز التحقق من Google Search Console', 'gemr-core' ), 'verify' ),
		'bing_verify'    => array( __( 'رمز التحقق من Bing Webmaster Tools', 'gemr-core' ), 'verify' ),
		'share_image'    => array( __( 'المشاركة: صورة افتراضية لكل الصفحات (1200×630، اتركها فارغة لصور الأقسام الجاهزة)', 'gemr-core' ), 'url' ),
		'share_bar'      => array( __( 'المشاركة: أزرار المشاركة أسفل الأخبار والخامات والفرص والصفحات المشابهة', 'gemr-core' ), 'checkbox' ),
	);
}

/**
 * Default values.
 */
function gemr_core_org_defaults() {
	return array(
		'state_line'    => __( 'الجمهورية العربية السورية', 'gemr-core' ),
		'ministry_name' => __( 'وزارة الطاقة', 'gemr-core' ),
		'ministry_url'  => 'https://moenergy.gov.sy/',
		'address'       => '',
		'phone'         => '',
		'email'         => '',
		'hours'         => '',
		'facebook'      => '',
		'youtube'       => '',
		'complaints'    => '',
		'track'         => '',
		'databank_label' => __( 'بنك المعلومات', 'gemr-core' ),
		'databank_url'   => 'https://www.geobank.sy',
		'library_label'  => __( 'المكتبة الرقمية', 'gemr-core' ),
		'library_url'    => '',
		'ai_training'   => 1,
		'seo_name'       => __( 'المؤسسة العامة للجيولوجيا', 'gemr-core' ),
		'seo_home_title' => __( 'المؤسسة العامة للجيولوجيا والثروة المعدنية في سوريا', 'gemr-core' ),
		'seo_home_desc'  => __( 'الخامات المعدنية في المحافظات السورية، وفرص الاستثمار التعديني، وإجراءات التراخيص المقلعية، والخدمات المخبرية والخرائط والمنشورات الجيولوجية.', 'gemr-core' ),
		// Search Console, property https://geology.gov.sy/: the establishment's account first, then the owner's (public codes).
		'google_verify'  => 'vIUWgdBQW0qMW5_vqNuQ2wTGNj4LX_Lu8k_7r9SO53M RMUX1Zqss3jCxzrgp8gtRyItL17TnaV5qI3Q_22G_iI',
		'bing_verify'    => '',
		'share_image'    => '',
		'share_bar'      => 1,
	);
}

/**
 * Read one organisation value (already sanitised on save; escape on output).
 *
 * @param string $key Key.
 */
function gemr_core_org( $key ) {
	$all = wp_parse_args( (array) get_option( 'gemr_core_org', array() ), gemr_core_org_defaults() );
	return isset( $all[ $key ] ) ? $all[ $key ] : '';
}

/**
 * Sanitise the whole option.
 *
 * @param mixed $input Raw input.
 */
function gemr_core_org_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	foreach ( gemr_core_org_fields() as $key => $def ) {
		$raw = isset( $input[ $key ] ) ? wp_unslash( $input[ $key ] ) : '';
		switch ( $def[1] ) {
			case 'url':
				$out[ $key ] = esc_url_raw( trim( (string) $raw ) );
				break;
			case 'email':
				$out[ $key ] = sanitize_email( (string) $raw );
				break;
			case 'checkbox':
				$out[ $key ] = empty( $raw ) ? 0 : 1;
				break;
			case 'textarea':
				$out[ $key ] = sanitize_textarea_field( (string) $raw );
				break;
			case 'verify':
				// Codes alone or whole <meta …content="code"> tags as the console shows them; several accounts may verify.
				$raw         = preg_match_all( '/content=["\']([^"\']+)/i', (string) $raw, $m ) ? implode( ' ', $m[1] ) : (string) $raw;
				$codes       = preg_split( '/[\s,]+/', (string) preg_replace( '/[^A-Za-z0-9_\-\s,]/', '', $raw ), -1, PREG_SPLIT_NO_EMPTY );
				$out[ $key ] = implode( ' ', array_unique( $codes ) );
				break;
			default:
				$out[ $key ] = sanitize_text_field( (string) $raw );
		}
	}
	// Social links: the list comes as one JSON field from the screen, or as an array when set by code.
	$social = null;
	if ( isset( $input['social_json'] ) ) {
		$social = gemr_core_social_sanitize( wp_unslash( $input['social_json'] ) );
	} elseif ( isset( $input['social'] ) && is_array( $input['social'] ) ) {
		$social = gemr_core_social_sanitize( wp_json_encode( $input['social'] ) );
	}
	if ( null === $social ) {
		$saved = (array) get_option( 'gemr_core_org', array() );
		if ( isset( $saved['social'] ) && is_array( $saved['social'] ) ) {
			$social = $saved['social'];
		} else {
			// Not edited yet: keep the two older fields so the footer does not lose them.
			foreach ( array( 'facebook', 'youtube' ) as $legacy ) {
				$out[ $legacy ] = esc_url_raw( (string) ( $input[ $legacy ] ?? ( $saved[ $legacy ] ?? '' ) ) );
			}
		}
	}
	if ( null !== $social ) {
		$out['social'] = $social;
	}
	// A field that was still showing its default (never saved) keeps following the default, which is
	// translated into each language. Saving the screen with the language bar on English had frozen the
	// English default as the main value of "Search engines: home page title" (December 2026).
	$stored = gemr_core_org_raw();
	foreach ( gemr_core_org_defaults() as $key => $default ) {
		if ( isset( $out[ $key ] ) && ! array_key_exists( $key, $stored ) && (string) $out[ $key ] === (string) $default ) {
			unset( $out[ $key ] );
		}
	}
	gemr_core_cache_flush();
	return $out;
}

/**
 * Organisation data exactly as saved, without the language filter Polylang applies to the option.
 *
 * @return array<string,mixed>
 */
function gemr_core_org_raw() {
	global $wpdb;
	$value = maybe_unserialize( (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'gemr_core_org' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return is_array( $value ) ? $value : array();
}

/**
 * The default texts in one language.
 *
 * @param string $locale Locale such as en_US.
 * @return array<string,string>
 */
function gemr_core_org_defaults_in( $locale ) {
	$switched = switch_to_locale( $locale );
	$defaults = gemr_core_org_defaults();
	if ( $switched ) {
		restore_previous_locale();
	}
	return $defaults;
}

/**
 * One-time repair: main values that are only the English version of a default go back to following the
 * default, so the Arabic pages show the Arabic text again (the home page title showed in English).
 */
function gemr_core_org_repair_defaults() {
	if ( '1' === get_option( 'gemr_core_org_repaired_2612' ) ) {
		return;
	}
	$stored  = gemr_core_org_raw();
	$main    = gemr_core_org_defaults_in( get_locale() );
	$english = gemr_core_org_defaults_in( 'en_US' );
	$fixed   = array();
	$saved   = false;
	foreach ( $english as $key => $text ) {
		if ( isset( $stored[ $key ] ) && is_string( $stored[ $key ] ) && '' !== $text && $stored[ $key ] === $text && $text !== ( $main[ $key ] ?? '' ) ) {
			unset( $stored[ $key ] );
			$fixed[] = $key;
			$saved   = true;
		}
	}
	// The same English text may sit in the main language's column of Polylang's string translations.
	if ( class_exists( 'PLL_MO' ) && function_exists( 'pll_default_language' ) && function_exists( 'PLL' ) ) {
		$language = PLL()->model->get_language( pll_default_language() );
		if ( $language ) {
			$mo = new PLL_MO();
			$mo->import_from_db( $language );
			$changed = false;
			foreach ( $english as $key => $text ) {
				$original = isset( $stored[ $key ] ) && is_string( $stored[ $key ] ) ? $stored[ $key ] : (string) ( $main[ $key ] ?? '' );
				if ( '' !== $original && '' !== $text && $original !== $text && $mo->translate( $original ) === $text ) {
					$mo->add_entry( $mo->make_entry( $original, $original ) );
					$fixed[] = $key . ' (pll)';
					$changed = true;
				}
			}
			if ( $changed ) {
				$mo->export_to_db( $language );
			}
		}
	}
	if ( $saved ) {
		global $wpdb;
		$wpdb->update( $wpdb->options, array( 'option_value' => maybe_serialize( $stored ) ), array( 'option_name' => 'gemr_core_org' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- past Polylang's option filter on purpose.
		wp_cache_delete( 'gemr_core_org', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
	}
	if ( $fixed ) {
		gemr_core_cache_flush();
		if ( function_exists( 'gemr_core_audit' ) ) {
			gemr_core_audit( 'settings_repaired', '', 0, array( 'fields' => implode( ',', $fixed ) ) );
		}
	}
	update_option( 'gemr_core_org_repaired_2612', '1', true );
}
add_action( 'init', 'gemr_core_org_repair_defaults', 20 );

/**
 * Register the option and its screen.
 */
function gemr_core_org_register() {
	register_setting(
		'gemr_core_org_group',
		'gemr_core_org',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'gemr_core_org_sanitize',
			'default'           => gemr_core_org_defaults(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'gemr_core_org_register' );

/**
 * Menu entry.
 */
function gemr_core_org_menu() {
	gemr_core_add_page( __( 'بيانات المؤسسة', 'gemr-core' ), 'manage_options', 'gemr-core-org', 'gemr_core_org_page' );
}
add_action( 'admin_menu', 'gemr_core_org_menu' );

/**
 * Settings screen.
 */
function gemr_core_org_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$values = wp_parse_args( (array) get_option( 'gemr_core_org', array() ), gemr_core_org_defaults() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'بيانات المؤسسة', 'gemr-core' ); ?></h1>
		<p><?php esc_html_e( 'تُستخدم هذه البيانات في الهيدر والفوتر وصفحة التواصل والبيانات المنظّمة. الحقل الفارغ لا يظهر في الموقع.', 'gemr-core' ); ?></p>
		<?php
		// With the admin bar's language filter on one language, Polylang saves the change for that language only.
		$filtered = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'name' ) : '';
		if ( '' !== $filtered ) :
			?>
			<div class="notice notice-warning inline"><p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: language name. */
						__( 'شريط اللغة أعلى الصفحة على «%s»: ما تحفظه هنا يغيّر قيم هذه اللغة فقط. لتعديل القيم الأصلية اختر «كل اللغات» أولاً.', 'gemr-core' ),
						$filtered
					)
				);
				?>
			</p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'gemr_core_org_group' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( gemr_core_org_fields() as $key => $def ) : ?>
					<tr>
						<th scope="row"><label for="gemr-org-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $def[0] ); ?></label></th>
						<td>
							<?php if ( 'checkbox' === $def[1] ) : ?>
								<input type="checkbox" id="gemr-org-<?php echo esc_attr( $key ); ?>" name="gemr_core_org[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $values[ $key ] ) ); ?>>
							<?php elseif ( 'textarea' === $def[1] ) : ?>
								<textarea class="large-text" rows="3" id="gemr-org-<?php echo esc_attr( $key ); ?>" name="gemr_core_org[<?php echo esc_attr( $key ); ?>]"><?php echo esc_textarea( $values[ $key ] ); ?></textarea>
							<?php elseif ( 'verify' === $def[1] ) : ?>
								<input type="text" class="regular-text" dir="ltr" id="gemr-org-<?php echo esc_attr( $key ); ?>" name="gemr_core_org[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $values[ $key ] ); ?>" placeholder="<meta name=&quot;…&quot; content=&quot;…&quot;>">
								<p class="description"><?php esc_html_e( 'الصق الوسم كما تعطيه الخدمة أو الرمز وحده، ثم احفظ واضغط «تحقق» هناك.', 'gemr-core' ); ?></p>
							<?php else : ?>
								<input type="<?php echo esc_attr( $def[1] ); ?>" class="regular-text" id="gemr-org-<?php echo esc_attr( $key ); ?>" name="gemr_core_org[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $values[ $key ] ); ?>" <?php echo in_array( $def[1], array( 'url', 'email', 'tel' ), true ) ? 'dir="ltr"' : ''; ?>>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'روابط التواصل الاجتماعي', 'gemr-core' ); ?></th>
					<td><?php gemr_core_social_field(); ?></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
