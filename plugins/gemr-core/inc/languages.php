<?php
/**
 * Languages of the site (Polylang, or WPML through the same filters).
 *
 * The site's main language is always public. Any other language stays hidden from visitors until it is shown
 * from Site settings > Languages: visitors who open its addresses are sent to the main language, it gets no
 * switcher link, no hreflang and no sitemap, and editors who are signed in can still browse it to prepare it.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a languages plugin is running with at least two languages.
 */
function gemr_core_multilingual() {
	$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	return is_array( $langs ) && count( $langs ) > 1;
}

/**
 * Code of the main language, or '' without a languages plugin.
 */
function gemr_core_default_lang() {
	$lang = apply_filters( 'wpml_default_language', null );
	return $lang ? sanitize_key( (string) $lang ) : '';
}

/**
 * Codes of the languages shown to visitors besides the main one.
 *
 * @return string[]
 */
function gemr_core_public_langs() {
	return array_values( array_filter( array_map( 'sanitize_key', (array) get_option( 'gemr_public_languages', array() ) ) ) );
}

/**
 * Whether visitors may see a language.
 *
 * @param string $lang Language code.
 */
function gemr_core_lang_public( $lang ) {
	$lang    = sanitize_key( (string) $lang );
	$default = gemr_core_default_lang();
	return '' === $default || '' === $lang || $lang === $default || in_array( $lang, gemr_core_public_langs(), true );
}

/**
 * Whether the current user may browse hidden languages (to write and check the translation).
 */
function gemr_core_lang_preview() {
	return is_user_logged_in() && current_user_can( 'edit_posts' );
}

/**
 * Address of the current page in the main language, or the main home page.
 */
function gemr_core_default_lang_url() {
	$default = gemr_core_default_lang();
	$url     = '';
	if ( is_singular() ) {
		$id = (int) apply_filters( 'wpml_object_id', get_queried_object_id(), get_post_type(), false, $default );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			$url = (string) get_permalink( $id );
		}
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$id = (int) apply_filters( 'wpml_object_id', $term->term_id, $term->taxonomy, false, $default );
			if ( $id ) {
				$link = get_term_link( $id, $term->taxonomy );
				$url  = is_wp_error( $link ) ? '' : (string) $link;
			}
		}
	}
	if ( '' === $url ) {
		$url = function_exists( 'pll_home_url' ) ? (string) pll_home_url( $default ) : (string) apply_filters( 'wpml_home_url', home_url( '/' ) );
	}
	return $url;
}

/**
 * Home page of the language being viewed ("/" in Arabic, "/en/" in English).
 *
 * @param string $path Optional path or query added after the home address.
 */
function gemr_core_lang_home( $path = '' ) {
	if ( function_exists( 'pll_home_url' ) ) {
		$home = (string) pll_home_url();
	} else {
		$home = (string) apply_filters( 'wpml_home_url', home_url( '/' ) );
	}
	$home = '' !== $home ? trailingslashit( $home ) : home_url( '/' );
	return $home . ltrim( (string) $path, '/' );
}

/**
 * A link to a page of this site, in the language being viewed. Settings hold the main language's links
 * (the header buttons, for example); in English they lead to the English page when there is one.
 *
 * @param string $url Address.
 */
function gemr_core_local_url( $url ) {
	$url = (string) $url;
	if ( '' === $url || is_admin() || ! gemr_core_multilingual() || ! function_exists( 'pll_get_post' ) || ! function_exists( 'PLL' ) ) {
		return $url;
	}
	$lang = gemr_core_lang();
	$home = untrailingslashit( (string) get_option( 'home' ) );
	if ( $lang === gemr_core_default_lang() || '' === $home || ( 0 !== strpos( $url, $home . '/' ) && $url !== $home ) ) {
		return $url;
	}
	$path = (string) substr( $url, strlen( $home ) );
	if ( preg_match( '#^/(wp-content|wp-json|wp-admin|' . preg_quote( $lang, '#' ) . ')(/|$)#', $path ) ) {
		return $url;
	}
	static $memo = array();
	if ( isset( $memo[ $lang ][ $url ] ) ) {
		return $memo[ $lang ][ $url ];
	}
	$id = url_to_postid( $url );
	if ( ! $id ) {
		$page = get_page_by_path( trim( (string) wp_parse_url( $path, PHP_URL_PATH ), '/' ) );
		$id   = $page ? (int) $page->ID : 0;
	}
	$tr  = $id ? (int) pll_get_post( $id, $lang ) : 0;
	$out = $tr && 'publish' === get_post_status( $tr ) ? (string) get_permalink( $tr ) : '';
	if ( '' === $out ) {
		$language = PLL()->model->get_language( $lang );
		$out      = $language ? (string) PLL()->links_model->switch_language_in_link( $url, $language ) : $url;
	}
	return $memo[ $lang ][ $url ] = $out;
}

/**
 * WordPress locale of a language ("en_US"), or ''.
 *
 * @param string $lang Language code.
 */
function gemr_core_lang_locale( $lang ) {
	if ( function_exists( 'PLL' ) && PLL()->model ) {
		$language = PLL()->model->get_language( (string) $lang );
		return $language ? (string) $language->locale : '';
	}
	$details = (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	return (string) ( $details[ $lang ]['default_locale'] ?? '' );
}

/**
 * Other public languages of the page being viewed, as language codes (for og:locale:alternate).
 *
 * @return string[]
 */
function gemr_core_page_other_langs() {
	if ( ! gemr_core_multilingual() ) {
		return array();
	}
	$current = gemr_core_lang();
	$others  = array();
	foreach ( array_keys( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) ) as $code ) {
		$code = (string) $code;
		if ( $code === $current || ! gemr_core_lang_public( $code ) ) {
			continue;
		}
		if ( is_singular() ) {
			$id = (int) apply_filters( 'wpml_object_id', get_queried_object_id(), get_post_type(), false, $code );
			if ( ! $id || 'publish' !== get_post_status( $id ) ) {
				continue;
			}
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();
			if ( ! $term instanceof WP_Term || ! apply_filters( 'wpml_object_id', $term->term_id, $term->taxonomy, false, $code ) ) {
				continue;
			}
		}
		$others[] = $code;
	}
	return $others;
}

/**
 * Visitors who open a hidden language are sent to the main language; editors see it with "noindex".
 */
function gemr_core_hidden_lang_redirect() {
	if ( ! gemr_core_multilingual() || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	$lang = gemr_core_lang();
	if ( gemr_core_lang_public( $lang ) ) {
		return;
	}
	if ( gemr_core_lang_preview() ) {
		header( 'X-Robots-Tag: noindex, nofollow', true );
		return;
	}
	nocache_headers();
	// The address is built from the site's own links; anything else falls back to the main home page.
	wp_redirect( wp_validate_redirect( gemr_core_default_lang_url(), trailingslashit( (string) get_option( 'home' ) ) ), 302, 'GEMR languages' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- validated just above.
	exit;
}
add_action( 'template_redirect', 'gemr_core_hidden_lang_redirect', 0 );

/**
 * No search engine indexing of a hidden language, even for editors' previews.
 *
 * @param array<string,mixed> $robots Robots directives.
 */
function gemr_core_hidden_lang_robots( $robots ) {
	if ( gemr_core_multilingual() && ! gemr_core_lang_public( gemr_core_lang() ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'gemr_core_hidden_lang_robots', 20 );

/**
 * Keys of a language as they appear in hreflang lists ("en", "en-US").
 *
 * @param string $lang Language code.
 * @return string[]
 */
function gemr_core_lang_tags( $lang ) {
	$tags = array( strtolower( $lang ) );
	if ( function_exists( 'PLL' ) && PLL()->model ) {
		$language = PLL()->model->get_language( $lang );
		if ( $language ) {
			$tags[] = strtolower( (string) $language->get_locale( 'display' ) );
			$tags[] = strtolower( strtok( (string) $language->get_locale( 'display' ), '-' ) );
		}
	}
	return array_unique( $tags );
}

/**
 * Hidden languages are left out of the hreflang links (Polylang); a page left alone gets none, and a page with
 * two or more languages also gets "x-default" pointing to the main language.
 *
 * @param array<string,string> $hreflangs Language tag => URL.
 */
function gemr_core_hidden_lang_hreflang( $hreflangs ) {
	$hidden = array();
	foreach ( array_keys( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) ) as $code ) {
		if ( ! gemr_core_lang_public( (string) $code ) ) {
			$hidden = array_merge( $hidden, gemr_core_lang_tags( (string) $code ) );
		}
	}
	foreach ( array_keys( $hreflangs ) as $tag ) {
		if ( in_array( strtolower( (string) $tag ), $hidden, true ) ) {
			unset( $hreflangs[ $tag ] );
		}
	}
	$real = array_diff( array_keys( $hreflangs ), array( 'x-default' ) );
	if ( count( $real ) < 2 ) {
		return array();
	}
	// Readers whose language is not on the site are pointed to the main language.
	if ( ! isset( $hreflangs['x-default'] ) ) {
		foreach ( gemr_core_lang_tags( gemr_core_default_lang() ) as $tag ) {
			foreach ( $hreflangs as $key => $href ) {
				if ( strtolower( (string) $key ) === $tag ) {
					$hreflangs['x-default'] = $href;
					break 2;
				}
			}
		}
	}
	return $hreflangs;
}
add_filter( 'pll_rel_hreflang_attributes', 'gemr_core_hidden_lang_hreflang' );

/**
 * Whether a sitemap query is for a hidden language (Polylang adds "lang" to the query of each language's sitemap).
 *
 * @param array<string,mixed> $args Query arguments.
 */
function gemr_core_sitemap_hidden( $args ) {
	if ( ! gemr_core_multilingual() ) {
		return false;
	}
	$lang = isset( $args['lang'] ) && is_string( $args['lang'] ) && '' !== $args['lang'] ? $args['lang'] : gemr_core_lang();
	return ! gemr_core_lang_public( $lang );
}

/**
 * The pages of a hidden language are in no sitemap: its sitemaps are empty, so the index leaves them out.
 *
 * @param array<string,mixed> $args Query arguments of a posts sitemap.
 */
function gemr_core_hidden_lang_sitemap_posts( $args ) {
	if ( gemr_core_sitemap_hidden( $args ) ) {
		$args['post__in'] = array( 0 );
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'gemr_core_hidden_lang_sitemap_posts', 20 );

/**
 * Same for the terms (governorates, ores…) of a hidden language.
 *
 * @param array<string,mixed> $args Query arguments of a taxonomies sitemap.
 */
function gemr_core_hidden_lang_sitemap_terms( $args ) {
	if ( gemr_core_sitemap_hidden( $args ) ) {
		$args['include'] = array( 0 );
	}
	return $args;
}
add_filter( 'wp_sitemaps_taxonomies_query_args', 'gemr_core_hidden_lang_sitemap_terms', 20 );

/**
 * Pages imported from the old site in English (meta _gemr_lang) get their language and are linked
 * to the Arabic page they translate (meta _gemr_translation_of). Runs once per set of languages.
 */
function gemr_core_link_imported_translations() {
	if ( ! function_exists( 'pll_set_post_language' ) || ! function_exists( 'pll_save_post_translations' ) || ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$langs   = function_exists( 'pll_languages_list' ) ? (array) pll_languages_list() : array();
	$default = gemr_core_default_lang();
	$stamp   = 'v2:' . implode( ',', $langs ); // v2: the Arabic pages may still have had no language on the first run.
	if ( count( $langs ) < 2 || '' === $default || get_option( 'gemr_imported_translations' ) === $stamp ) {
		return;
	}
	$posts = get_posts(
		array(
			'post_type'        => 'any',
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page'   => 500,
			'meta_key'         => '_gemr_lang', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a handful of imported pages, once.
			'lang'             => '',
			'suppress_filters' => false,
		)
	);
	$done = 0;
	foreach ( $posts as $post ) {
		$lang = sanitize_key( (string) get_post_meta( $post->ID, '_gemr_lang', true ) );
		if ( '' === $lang || ! in_array( $lang, $langs, true ) ) {
			continue;
		}
		pll_set_post_language( $post->ID, $lang );
		$origin = sanitize_title( (string) get_post_meta( $post->ID, '_gemr_translation_of', true ) );
		if ( '' !== $origin && $lang !== $default ) {
			$source = get_posts(
				array(
					'post_type'        => $post->post_type,
					'name'             => $origin,
					'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'posts_per_page'   => 1,
					'post__not_in'     => array( $post->ID ),
					'lang'             => '', // Any: right after Polylang's setup the Arabic pages may not have their language yet.
					'suppress_filters' => false,
				)
			);
			if ( $source ) {
				if ( ! pll_get_post_language( $source[0]->ID ) ) {
					pll_set_post_language( $source[0]->ID, $default );
				}
				$group             = function_exists( 'pll_get_post_translations' ) ? (array) pll_get_post_translations( $source[0]->ID ) : array();
				$group[ $default ] = $source[0]->ID;
				$group[ $lang ]    = $post->ID;
				pll_save_post_translations( $group );
			}
		}
		++$done;
	}
	update_option( 'gemr_imported_translations', $stamp, false );
	if ( $done && function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( 'translations_linked', 'languages', 0, array( 'count' => $done ) );
	}
	if ( function_exists( 'gemr_core_cache_flush' ) ) {
		gemr_core_cache_flush();
	}
}
add_action( 'admin_init', 'gemr_core_link_imported_translations', 30 );

/**
 * Menu entry: Site settings > Languages.
 */
function gemr_core_languages_menu() {
	gemr_core_add_page( __( 'اللغات', 'gemr-core' ), 'manage_options', 'gemr-core-languages', 'gemr_core_languages_page' );
}
add_action( 'admin_menu', 'gemr_core_languages_menu' );

/**
 * Number of published items in a language (posts, pages and the establishment's content).
 *
 * @param string $lang Language code.
 */
function gemr_core_lang_count( $lang ) {
	$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
	$q     = new WP_Query(
		array(
			'post_type'              => $types,
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'lang'                   => $lang,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	return (int) $q->found_posts;
}

/**
 * The languages screen.
 */
function gemr_core_languages_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$msg   = isset( $_GET['gemr_msg'] ) ? sanitize_key( wp_unslash( $_GET['gemr_msg'] ) ) : '';
	$saved = 'saved' === $msg;
	$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	$pll   = function_exists( 'pll_languages_list' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'اللغات', 'gemr-core' ); ?></h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'حُفظت التغييرات.', 'gemr-core' ); ?></p></div>
		<?php elseif ( 'exported' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'صُدّر المحتوى العربي. احذف الملف بعد قراءته.', 'gemr-core' ); ?></p></div>
		<?php elseif ( 'deleted' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'حُذف ملف التصدير.', 'gemr-core' ); ?></p></div>
		<?php elseif ( 'export_failed' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'تعذّر التصدير: تحقق من صلاحية الكتابة في مجلد الرفع.', 'gemr-core' ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! is_array( $langs ) || ! $langs ) : ?>
			<p><?php esc_html_e( 'الموقع بلغة واحدة. لإضافة نسخة بلغة ثانية ثبّت إضافة Polylang المجانية وأضف اللغة العربية أولاً ثم اللغة الثانية، وتعود هنا لتقرّر متى تظهر للزوار.', 'gemr-core' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'اللغة الأساسية ظاهرة دائماً. أي لغة ثانية تبقى مخفية عن الزوار حتى تُترجم صفحاتها: من يفتح عناوينها يُحوَّل إلى الصفحة العربية، ولا يظهر رابطها في الموقع ولا في محركات البحث. المحررون المسجّلون يرونها ليجهّزوها.', 'gemr-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="gemr_core_languages">
				<?php wp_nonce_field( 'gemr_core_languages' ); ?>
				<table class="widefat striped gemr-lang-table">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'اللغة', 'gemr-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'المحتوى المنشور', 'gemr-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'للزوار', 'gemr-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'معاينة', 'gemr-core' ); ?></th>
					</tr></thead>
					<tbody>
					<?php
					$default = gemr_core_default_lang();
					foreach ( $langs as $code => $l ) :
						$code = sanitize_key( (string) $code );
						$main = $code === $default;
						?>
						<tr>
							<th scope="row"><strong><?php echo esc_html( (string) ( $l['native_name'] ?? $code ) ); ?></strong> <code><?php echo esc_html( $code ); ?></code><?php echo $main ? ' <span class="description">' . esc_html__( '(الأساسية)', 'gemr-core' ) . '</span>' : ''; ?></th>
							<td><bdi><?php echo esc_html( number_format_i18n( gemr_core_lang_count( $code ) ) ); ?></bdi></td>
							<td>
								<?php if ( $main ) : ?>
									<?php esc_html_e( 'ظاهرة دائماً', 'gemr-core' ); ?>
								<?php else : ?>
									<label><input type="checkbox" name="gemr_public_languages[]" value="<?php echo esc_attr( $code ); ?>"<?php checked( gemr_core_lang_public( $code ) ); ?>> <?php esc_html_e( 'ظاهرة للزوار', 'gemr-core' ); ?></label>
								<?php endif; ?>
							</td>
							<td><a href="<?php echo esc_url( (string) ( $l['url'] ?? home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'فتح الموقع بهذه اللغة', 'gemr-core' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php submit_button( __( 'حفظ التغييرات', 'gemr-core' ) ); ?>
			</form>
			<?php if ( $pll ) : ?>
				<h2><?php esc_html_e( 'الترجمة', 'gemr-core' ); ?></h2>
				<ul class="ul-disc">
					<li><?php esc_html_e( 'لترجمة صفحة أو خام أو خبر: افتح قائمته (مثل الخامات) واضغط علامة + في عمود اللغة الثانية بجانبه.', 'gemr-core' ); ?></li>
					<li><?php esc_html_e( 'الصفحة الرئيسية تُترجم بالطريقة نفسها من الصفحات، ثم تُبنى أقسامها بالمحرر.', 'gemr-core' ); ?></li>
					<li><?php esc_html_e( 'القوائم: لكل لغة قائمتها من المظهر ← القوائم.', 'gemr-core' ); ?></li>
				</ul>
				<p class="gemr-hub-links">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=mlang' ) ); ?>"><?php esc_html_e( 'إعدادات اللغات في Polylang', 'gemr-core' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=mlang_strings' ) ); ?>"><?php esc_html_e( 'ترجمة اسم الموقع ووصفه', 'gemr-core' ); ?></a>
					<a href="<?php echo esc_url( gemr_core_page_url( 'gemr-core-ui' ) ); ?>"><?php esc_html_e( 'عبارات الواجهة', 'gemr-core' ); ?></a>
				</p>
			<?php endif; ?>
		<?php endif; ?>
		<?php do_action( 'gemr_core_languages_after' ); ?>
	</div>
	<?php
}

/**
 * Saves which languages visitors see.
 */
function gemr_core_languages_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	check_admin_referer( 'gemr_core_languages' );
	$langs   = array_map( 'strval', array_keys( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) ) );
	$default = gemr_core_default_lang();
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised below.
	$in     = isset( $_POST['gemr_public_languages'] ) && is_array( $_POST['gemr_public_languages'] ) ? wp_unslash( $_POST['gemr_public_languages'] ) : array();
	$public = array_values( array_intersect( array_map( 'sanitize_key', $in ), array_diff( array_map( 'sanitize_key', $langs ), array( $default ) ) ) );
	$before = gemr_core_public_langs();
	update_option( 'gemr_public_languages', $public, true );
	if ( $before !== $public ) {
		if ( function_exists( 'gemr_core_audit' ) ) {
			gemr_core_audit( 'languages_shown', 'languages', 0, array( 'public' => implode( ',', $public ) ) );
		}
		if ( function_exists( 'gemr_core_cache_flush' ) ) {
			gemr_core_cache_flush();
		}
	}
	wp_safe_redirect( gemr_core_page_url( 'gemr-core-languages', array( 'gemr_msg' => 'saved' ) ) );
	exit;
}
add_action( 'admin_post_gemr_core_languages', 'gemr_core_languages_save' );

/**
 * Language being written by the English import (the post has no language yet when its slug is chosen).
 *
 * @param string|null $lang Set a language, or '' to clear; null reads it.
 */
function gemr_core_writing_lang( $lang = null ) {
	static $current = '';
	if ( null !== $lang ) {
		$current = sanitize_key( (string) $lang );
	}
	return $current;
}

/**
 * The same address slug in every language (/ores/phosphate/ and /en/ores/phosphate/), as Polylang Pro does:
 * a slug only has to be unique among the posts of the same type in the same language.
 * Hierarchical types (pages, directorates) resolve addresses without the language, so they keep unique slugs.
 *
 * @param string $slug          Slug WordPress made unique.
 * @param int    $post_id       Post id.
 * @param string $status        Post status.
 * @param string $type          Post type.
 * @param int    $parent        Parent id.
 * @param string $original      Slug asked for.
 */
function gemr_core_shared_slug( $slug, $post_id, $status, $type, $parent, $original ) {
	if ( $slug === $original || '' === (string) $original || 'page' === $type || ! function_exists( 'pll_is_translated_post_type' ) || ! pll_is_translated_post_type( $type ) ) {
		return $slug;
	}
	$lang = $post_id ? (string) pll_get_post_language( (int) $post_id ) : '';
	if ( '' === $lang ) {
		$lang = gemr_core_writing_lang();
	}
	if ( '' === $lang ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- read only: the language Polylang's own form sends with the post.
		foreach ( array( 'post_lang_choice', 'new_lang' ) as $key ) {
			if ( ! empty( $_REQUEST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$lang = sanitize_key( wp_unslash( $_REQUEST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				break;
			}
		}
	}
	if ( '' === $lang ) {
		return $slug;
	}
	$others = get_posts(
		array(
			'post_type'        => $type,
			'name'             => $original,
			'post_status'      => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'post__not_in'     => array( (int) $post_id ),
			'posts_per_page'   => 20,
			'fields'           => 'ids',
			'lang'             => '',
			'suppress_filters' => true,
		)
	);
	foreach ( $others as $other ) {
		$other_lang = (string) pll_get_post_language( (int) $other );
		if ( '' === $other_lang || $other_lang === $lang ) {
			return $slug; // Taken in the same language (or by a post without a language).
		}
	}
	return $original;
}
add_filter( 'wp_unique_post_slug', 'gemr_core_shared_slug', 20, 6 );

/**
 * With shared slugs, the single item of an address is the one in the language of the address.
 * WordPress ignores taxonomy (language) conditions on single-item queries, so the item is picked here by id.
 *
 * @param WP_Query $query Query.
 */
function gemr_core_shared_slug_query( $query ) {
	$name = (string) $query->get( 'name' );
	if ( is_admin() || ! $query->is_main_query() || '' === $name || $query->get( 'p' ) || ! function_exists( 'pll_current_language' ) ) {
		return;
	}
	$lang = (string) pll_current_language();
	$type = $query->get( 'post_type' );
	$type = '' === $type || null === $type ? 'post' : $type;
	if ( '' === $lang || is_array( $type ) || 'page' === $type || ! pll_is_translated_post_type( $type ) ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'        => $type,
			'name'             => $name,
			'post_status'      => 'any',
			'posts_per_page'   => 10,
			'fields'           => 'ids',
			'lang'             => '',
			'suppress_filters' => true,
		)
	);
	if ( count( $ids ) < 2 ) {
		return; // Only one item has this slug: nothing to choose.
	}
	foreach ( $ids as $id ) {
		if ( (string) pll_get_post_language( (int) $id ) === $lang ) {
			$query->set( 'p', (int) $id );
			$query->set( 'name', '' );
			$query->set( 'post_type', $type );
			$object = get_post_type_object( $type );
			if ( $object && $object->hierarchical && is_string( $object->query_var ) && '' !== $object->query_var ) {
				$query->set( $object->query_var, '' ); // Otherwise WordPress looks the path up again without the language.
			}
			return;
		}
	}
}
add_action( 'pre_get_posts', 'gemr_core_shared_slug_query', 5 );
