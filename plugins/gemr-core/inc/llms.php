<?php
/**
 * Plain-text guides for AI assistants and search: /llms.txt (an index with a line about each page) and
 * /llms-full.txt (the facts themselves), in each public language (/en/llms.txt…). Built from the site's own
 * content and settings, so every edit in the dashboard reaches them; nothing here is written by hand.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Which file the request asks for: [language code, full?], or null.
 *
 * @return array{0:string,1:bool}|null
 */
function gemr_core_llms_request() {
	$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- matched against a fixed pattern only.
	$base = untrailingslashit( (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH ) );
	if ( '' !== $base && 0 === strpos( $path, $base ) ) {
		$path = substr( $path, strlen( $base ) );
	}
	if ( ! preg_match( '#^/(?:([a-z]{2,3})/)?llms(-full)?\.txt$#', $path, $m ) ) {
		return null;
	}
	return array( (string) ( $m[1] ?? '' ), ! empty( $m[2] ) );
}

/**
 * Serve the file (before WordPress decides it is a missing page).
 */
function gemr_core_llms_serve() {
	$req = gemr_core_llms_request();
	if ( ! $req ) {
		return;
	}
	list( $lang, $full ) = $req;
	$default             = gemr_core_default_lang();
	$current             = gemr_core_lang();
	// The main language has no prefix; another language only when it is shown to visitors and is the page's language.
	$ok = gemr_core_multilingual()
		? ( '' === $lang ? $current === $default : ( $lang === $current && $lang !== $default && gemr_core_lang_public( $lang ) ) )
		: '' === $lang;
	if ( ! $ok ) {
		return; // WordPress answers "not found".
	}
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'X-Robots-Tag: noindex' ); // A guide to the pages, not a page to list in results.
	echo gemr_core_cache( 'llms|' . ( $full ? 'full' : 'index' ), static fn() => gemr_core_llms_build( $full ), DAY_IN_SECONDS ); // phpcs:ignore WordPress.Security.EscapeOutput -- plain text.
	exit;
}
add_action( 'template_redirect', 'gemr_core_llms_serve', -1 );

/**
 * Address of a file in a language ("" = the language being viewed).
 *
 * @param bool   $full Full file.
 * @param string $lang Language code.
 */
function gemr_core_llms_url( $full = false, $lang = '' ) {
	$file = $full ? 'llms-full.txt' : 'llms.txt';
	if ( '' === $lang || ! function_exists( 'pll_home_url' ) ) {
		return gemr_core_lang_home( $file );
	}
	return trailingslashit( (string) pll_home_url( $lang ) ) . $file;
}

/**
 * HTML of an item as readable plain text: headings, list items and table rows kept on their own lines.
 *
 * @param string $html Content.
 */
function gemr_core_llms_text( $html ) {
	$h = (string) preg_replace( '/<!--.*?-->/s', '', strip_shortcodes( (string) $html ) );
	$h = (string) preg_replace( '#<(script|style)[^>]*>.*?</\1>#si', '', $h );
	$h = (string) preg_replace( '#<h[1-6][^>]*>(.*?)</h[1-6]>#si', "\n\n#### $1\n\n", $h );
	$h = (string) preg_replace( '#<li[^>]*>#i', "\n- ", $h );
	$h = (string) preg_replace( '#</t[dh]>\s*<t[dh][^>]*>#i', ' | ', $h );
	$h = (string) preg_replace( '#</tr>#i', "\n", $h );
	$h = (string) preg_replace( '#<br\s*/?>#i', "\n", $h );
	$h = (string) preg_replace( '#</(p|div|figure|figcaption|ul|ol|table|blockquote|details|summary)>#i', "\n\n", $h );
	$h = html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' );
	$lines = array_map( static fn( $l ) => trim( (string) preg_replace( '/[ \t\x{00A0}]+/u', ' ', $l ) ), explode( "\n", $h ) );
	$text  = (string) preg_replace( "/\n{3,}/", "\n\n", implode( "\n", $lines ) );
	$text  = (string) preg_replace( "/\n{2,}(?=- )/", "\n", $text ); // List items stay together.
	return trim( $text );
}

/**
 * One line about an item: the same description search engines get.
 *
 * @param WP_Post $post Item.
 * @param int     $max  Most characters.
 */
function gemr_core_llms_line( $post, $max = 220 ) {
	$text = trim( (string) get_post_meta( $post->ID, 'gemr_seo_desc', true ) );
	if ( '' === $text ) {
		$text = has_excerpt( $post ) ? (string) $post->post_excerpt : gemr_core_llms_text( (string) preg_replace( '#<h[1-6][^>]*>.*?</h[1-6]>#su', ' ', $post->post_content ) );
		$text = function_exists( 'gemr_core_seo_complete' ) ? gemr_core_seo_complete( $post, (string) $text ) : (string) $text;
	}
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	return mb_strlen( $text ) > $max ? rtrim( mb_substr( $text, 0, $max - 1 ) ) . '…' : $text;
}

/**
 * Published items of a type in the language being viewed.
 *
 * @param string $type  Post type.
 * @param array  $extra Extra query arguments.
 * @return WP_Post[]
 */
function gemr_core_llms_items( $type, array $extra = array() ) {
	if ( ! post_type_exists( $type ) ) {
		return array();
	}
	$args = array_merge(
		array(
			'post_type'        => $type,
			'post_status'      => 'publish',
			'posts_per_page'   => 300,
			'orderby'          => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'    => true,
			'suppress_filters' => false,
		),
		$extra
	);
	if ( gemr_core_multilingual() ) {
		$args['lang'] = gemr_core_lang();
	}
	$skip = (int) get_option( 'gemr_desk_page_id' ); // Officers only.
	return array_values(
		array_filter(
			get_posts( $args ),
			static fn( $p ) => (int) $p->ID !== $skip && ! get_post_meta( $p->ID, 'gemr_seo_noindex', true ) && ! get_post_meta( $p->ID, 'gemr_noindex', true )
		)
	);
}

/**
 * Public fields of an item as "label: value" lines.
 *
 * @param WP_Post $post Item.
 * @return string[]
 */
function gemr_core_llms_fields( $post ) {
	$lines = array();
	foreach ( (array) ( gemr_core_fields()[ $post->post_type ] ?? array() ) as $key => $def ) {
		if ( empty( $def['public'] ) || ! in_array( $def['type'] ?? '', array( 'text', 'textarea', 'select', 'date', 'url' ), true ) ) {
			continue;
		}
		$value = trim( wp_strip_all_tags( (string) gemr_core_get( $post->ID, $key ) ) );
		if ( 'select' === $def['type'] ) {
			$value = (string) ( $def['options'][ $value ] ?? '' );
		}
		if ( '' !== $value ) {
			/* translators: 1: field name, 2: value. */
			$lines[] = sprintf( __( '%1$s: %2$s', 'gemr-core' ), $def['label'], $value );
		}
	}
	return $lines;
}

/**
 * Build a file.
 *
 * @param bool $full The full file (facts and texts), or the index.
 */
function gemr_core_llms_build( $full ) {
	$out   = array();
	$name  = (string) get_bloginfo( 'name' );
	$home  = gemr_core_lang_home();
	$out[] = '# ' . $name;
	$out[] = '';
	$desc = trim( (string) gemr_core_org( 'seo_home_desc' ) );
	if ( '' === $desc ) {
		$desc = (string) get_bloginfo( 'description' );
	}
	if ( '' !== $desc ) {
		$out[] = '> ' . $desc;
		$out[] = '';
	}

	// Who we are and how to reach us.
	$facts = array(
		/* translators: %s: address of the website. */
		sprintf( __( 'الموقع الرسمي: %s', 'gemr-core' ), $home ),
	);
	if ( '' !== (string) gemr_core_org( 'state_line' ) ) {
		$facts[] = (string) gemr_core_org( 'state_line' );
	}
	if ( '' !== (string) gemr_core_org( 'ministry_name' ) ) {
		/* translators: %s: ministry. */
		$facts[] = sprintf( __( 'تتبع: %s', 'gemr-core' ), trim( gemr_core_org( 'ministry_name' ) . ' ' . ( '' !== (string) gemr_core_org( 'ministry_url' ) ? '(' . gemr_core_org( 'ministry_url' ) . ')' : '' ) ) );
	}
	foreach (
		array(
			'address' => __( 'العنوان: %s', 'gemr-core' ),
			'phone'   => __( 'الهاتف: %s', 'gemr-core' ),
			'email'   => __( 'البريد الإلكتروني: %s', 'gemr-core' ),
			'hours'   => __( 'أوقات الدوام: %s', 'gemr-core' ),
		) as $key => $pattern
	) {
		if ( '' !== trim( (string) gemr_core_org( $key ) ) ) {
			$facts[] = sprintf( $pattern, trim( wp_strip_all_tags( (string) gemr_core_org( $key ) ) ) );
		}
	}
	$social = array_values( array_filter( wp_list_pluck( gemr_core_social(), 'url' ) ) );
	if ( $social ) {
		/* translators: %s: list of links. */
		$facts[] = sprintf( __( 'الحسابات الرسمية: %s', 'gemr-core' ), implode( __( '، ', 'gemr-core' ), $social ) );
	}
	foreach ( $facts as $fact ) {
		$out[] = '- ' . $fact;
	}
	$out[] = '';
	$out[] = __( 'هذا الملف دليل للمساعدات الذكية ومحركات البحث، يُولَّد تلقائياً من محتوى الموقع الرسمي. المرجع عند أي اختلاف هو الصفحة الرسمية المرتبطة. أرقام الاحتياطيات كما نشرتها المؤسسة مع مصدرها، ومعظمها من دراسات قديمة تحتاج تحديثاً؛ اذكر المصدر والتاريخ عند نقلها.', 'gemr-core' );
	$out[] = '';
	if ( $full ) {
		/* translators: %s: address of the short index. */
		$out[] = sprintf( __( 'الفهرس المختصر: %s', 'gemr-core' ), gemr_core_llms_url( false ) );
	} else {
		/* translators: %s: address of the full file. */
		$out[] = sprintf( __( 'النص الكامل للبيانات (الخامات والمحافظات والإجراءات والتشريعات): %s', 'gemr-core' ), gemr_core_llms_url( true ) );
	}
	if ( gemr_core_multilingual() ) {
		foreach ( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) as $code => $l ) {
			if ( (string) $code !== gemr_core_lang() && gemr_core_lang_public( (string) $code ) ) {
				$out[] = sprintf( '%1$s: %2$s', (string) ( $l['native_name'] ?? $code ), gemr_core_llms_url( $full, (string) $code ) );
			}
		}
	}
	$out[] = '';

	// Main pages.
	$skip  = array_filter( array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ) ); // Listed elsewhere.
	$pages = array_filter( gemr_core_llms_items( 'page' ), static fn( $p ) => ! in_array( (int) apply_filters( 'wpml_object_id', $p->ID, 'page', true, gemr_core_default_lang() ), $skip, true ) );
	if ( $pages ) {
		$out[] = '## ' . __( 'الصفحات الرئيسية', 'gemr-core' );
		$out[] = '';
		foreach ( $pages as $p ) {
			$out[] = sprintf( '- [%1$s](%2$s): %3$s', get_the_title( $p ), get_permalink( $p ), gemr_core_llms_line( $p, 180 ) );
		}
		$out[] = '';
	}

	// Sections, then each section's items.
	$sections = array( 'gemr_ore', 'gemr_opportunity', 'gemr_procedure', 'gemr_service', 'gemr_law', 'gemr_publication', 'gemr_tender', 'gemr_notice', 'gemr_unit' );
	$out[]    = '## ' . __( 'أقسام الموقع', 'gemr-core' );
	$out[]    = '';
	foreach ( $sections as $type ) {
		$count = function_exists( 'gemr_core_count_published' ) ? (int) gemr_core_count_published( $type ) : 1;
		$link  = get_post_type_archive_link( $type );
		list( $title, $about ) = gemr_core_archive_seo( $type );
		if ( $count && $link && '' !== $title ) {
			/* translators: 1: section, 2: address, 3: what it holds, 4: number of items. */
			$out[] = sprintf( __( '- [%1$s](%2$s): %3$s (%4$s)', 'gemr-core' ), $title, $link, $about, number_format_i18n( $count ) );
		}
	}
	$news = (int) get_option( 'page_for_posts' );
	if ( $news ) {
		$news = (int) apply_filters( 'wpml_object_id', $news, 'page', true );
		$out[] = sprintf( '- [%1$s](%2$s)', get_the_title( $news ), get_permalink( $news ) );
	}
	$out[] = '';

	// Ores.
	$ores = gemr_core_llms_items( 'gemr_ore' );
	if ( $ores ) {
		$out[] = '## ' . gemr_core_archive_seo( 'gemr_ore' )[0];
		$out[] = '';
		foreach ( $ores as $p ) {
			if ( ! $full ) {
				$out[] = sprintf( '- [%1$s](%2$s): %3$s', get_the_title( $p ), get_permalink( $p ), gemr_core_llms_line( $p ) );
				continue;
			}
			$out[] = '### ' . get_the_title( $p );
			$out[] = get_permalink( $p );
			foreach ( gemr_core_llms_fields( $p ) as $line ) {
				$out[] = '- ' . $line;
			}
			$out[] = '';
			$out[] = gemr_core_llms_text( $p->post_content );
			$out[] = '';
		}
		$out[] = '';
	}

	// Governorates.
	$govs = get_terms(
		array(
			'taxonomy'   => 'gemr_governorate',
			'hide_empty' => false,
		)
	);
	if ( $govs && ! is_wp_error( $govs ) && function_exists( 'gemr_core_gov_profile' ) ) {
		$out[] = '## ' . __( 'المحافظات: الخامات والمواقع والاحتياطيات', 'gemr-core' );
		$out[] = '';
		foreach ( $govs as $term ) {
			$profile = gemr_core_gov_profile( gemr_core_term_base_slug( $term ) );
			$link    = get_term_link( $term );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$about = trim( (string) ( $profile['tagline'] ?? '' ) );
			if ( '' !== (string) ( $profile['headline'] ?? '' ) ) {
				$about = trim( $about . ( '' !== $about ? __( '. ', 'gemr-core' ) : '' ) . $profile['headline'] . ' ' . ( $profile['headline_text'] ?? '' ) );
			}
			if ( ! $full ) {
				$out[] = sprintf( '- [%1$s](%2$s)%3$s', $term->name, $link, '' !== $about ? ': ' . $about : '' );
				continue;
			}
			$out[] = '### ' . $term->name;
			$out[] = $link;
			if ( '' !== $about ) {
				$out[] = $about;
			}
			if ( ! empty( $profile['rows'] ) ) {
				$out[] = '';
				/* translators: column headings of the reserves table. */
				$out[] = __( 'الخام | الموقع | الاحتياطي (مليون طن)', 'gemr-core' );
				foreach ( (array) $profile['rows'] as $row ) {
					$out[] = implode( ' | ', array( (string) ( $row['ore'] ?? '' ), (string) ( $row['site'] ?? '' ), (string) ( $row['reserve'] ?? '' ) ) );
				}
			}
			if ( '' !== (string) ( $profile['priority'] ?? '' ) ) {
				$out[] = (string) $profile['priority'];
			}
			$out[] = '';
		}
		$out[] = '';
	}

	// Procedures, services and legislation: what people ask about most.
	foreach ( array( 'gemr_procedure', 'gemr_service', 'gemr_law', 'gemr_publication' ) as $type ) {
		$items = gemr_core_llms_items( $type );
		if ( ! $items ) {
			continue;
		}
		$out[] = '## ' . gemr_core_archive_seo( $type )[0];
		$out[] = '';
		foreach ( $items as $p ) {
			if ( ! $full ) {
				$out[] = sprintf( '- [%1$s](%2$s): %3$s', get_the_title( $p ), get_permalink( $p ), gemr_core_llms_line( $p ) );
				continue;
			}
			$out[] = '### ' . get_the_title( $p );
			$out[] = get_permalink( $p );
			foreach ( gemr_core_llms_fields( $p ) as $line ) {
				$out[] = '- ' . $line;
			}
			$out[] = '';
			$out[] = gemr_core_llms_text( $p->post_content );
			$out[] = '';
		}
		$out[] = '';
	}

	// Opportunities, tenders, notices and directorates: one line each, in the full file only.
	if ( $full ) {
		foreach ( array( 'gemr_opportunity', 'gemr_tender', 'gemr_notice', 'gemr_unit' ) as $type ) {
			$items = gemr_core_llms_items( $type );
			if ( ! $items ) {
				continue;
			}
			$out[] = '## ' . gemr_core_archive_seo( $type )[0];
			$out[] = '';
			foreach ( $items as $p ) {
				$out[] = sprintf( '- [%1$s](%2$s): %3$s', get_the_title( $p ), get_permalink( $p ), gemr_core_llms_line( $p, 260 ) );
			}
			$out[] = '';
		}
	}

	// Latest news.
	$posts = gemr_core_llms_items(
		'post',
		array(
			'posts_per_page' => $full ? 30 : 10,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	if ( $posts ) {
		$out[] = '## ' . __( 'آخر الأخبار', 'gemr-core' );
		$out[] = '';
		foreach ( $posts as $p ) {
			$out[] = sprintf( '- %1$s: [%2$s](%3$s)', get_the_date( 'Y-m-d', $p ), get_the_title( $p ), get_permalink( $p ) );
		}
		$out[] = '';
	}

	/**
	 * Extra sections (for example the approved terms).
	 *
	 * @param string[] $out  Lines so far.
	 * @param bool     $full Full file.
	 */
	$out = (array) apply_filters( 'gemr_core_llms_lines', $out, $full );
	return trim( implode( "\n", array_map( 'strval', $out ) ) ) . "\n";
}
