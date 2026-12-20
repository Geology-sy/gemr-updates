<?php
/**
 * Template helpers. Everything that prints is escaped here; a helper prints nothing when it has no data.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print a GEMR Core section from a template.
 *
 * @param string $name    Section name.
 * @param array  $atts    Attributes.
 * @param array  $context Query context.
 */
function gemr_strata_block( $name, array $atts = array(), array $context = array() ) {
	if ( gemr_strata_has_core() ) {
		echo gemr_core_block( $name, $atts, $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside section templates.
	}
}

/**
 * Organisation detail from the plugin settings.
 *
 * @param string $key Key.
 */
function gemr_strata_org( $key ) {
	$value = function_exists( 'gemr_core_org' ) ? (string) gemr_core_org( $key ) : '';
	// A link to one of the site's own pages leads to that page in the language being viewed.
	if ( '_url' === substr( (string) $key, -4 ) && function_exists( 'gemr_core_local_url' ) ) {
		$value = gemr_core_local_url( $value );
	}
	return $value;
}

/**
 * Icon from the plugin library.
 *
 * @param string $name Name.
 * @param int    $size Size.
 */
function gemr_strata_icon( $name, $size = 24 ) {
	return function_exists( 'gemr_core_icon' ) ? gemr_core_icon( $name, $size ) : '';
}

/**
 * Site logo (custom logo, else the site name).
 */
function gemr_strata_logo() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	echo '<a class="gemr-brand" href="' . esc_url( home_url( '/' ) ) . '" rel="home">';
	if ( $logo_id ) {
		echo wp_get_attachment_image(
			$logo_id,
			'full',
			false,
			array(
				'alt'           => get_bloginfo( 'name' ),
				'loading'       => 'eager',
				'fetchpriority' => 'high',
			)
		);
	} else {
		echo esc_html( get_bloginfo( 'name' ) );
	}
	echo '</a>';
}

/**
 * Language links (WPML). Prints nothing without WPML or when only one language exists.
 */
function gemr_strata_languages() {
	$languages = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	if ( ! is_array( $languages ) || count( $languages ) < 2 ) {
		return;
	}
	foreach ( $languages as $language ) {
		if ( ! empty( $language['active'] ) ) {
			continue;
		}
		// A language still being translated is hidden from visitors (Site settings > Languages); editors see it marked.
		$hidden = function_exists( 'gemr_core_lang_public' ) && ! gemr_core_lang_public( (string) $language['language_code'] );
		if ( $hidden && ! ( function_exists( 'gemr_core_lang_preview' ) && gemr_core_lang_preview() ) ) {
			continue;
		}
		printf(
			'<li><a class="gemr-lang%5$s" href="%1$s" lang="%2$s" hreflang="%2$s"%6$s>%3$s%4$s</a></li>',
			esc_url( $language['url'] ),
			esc_attr( $language['language_code'] ),
			esc_html( $language['native_name'] ),
			$hidden ? ' <small>' . esc_html__( '(مخفية عن الزوار)', 'gemr-strata' ) . '</small>' : '',
			$hidden ? ' is-hidden-lang' : '',
			$hidden ? ' rel="nofollow"' : ''
		);
	}
}

/**
 * Add an accessible toggle button after top-level links that have a sub-menu.
 *
 * @param string   $output Item output.
 * @param WP_Post  $item   Menu item.
 * @param int      $depth  Depth.
 * @param stdClass $args   Arguments.
 */
function gemr_strata_sub_toggle( $output, $item, $depth, $args ) {
	if ( 0 === $depth && isset( $args->theme_location ) && 'primary' === $args->theme_location && in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
		$output .= sprintf(
			'<button type="button" class="gemr-sub-toggle" aria-expanded="false"><span class="screen-reader-text">%s</span></button>',
			/* translators: %s: menu item title. */
			esc_html( sprintf( __( 'القائمة الفرعية: %s', 'gemr-strata' ), wp_strip_all_tags( $item->title ) ) )
		);
	}
	return $output;
}
add_filter( 'walker_nav_menu_start_el', 'gemr_strata_sub_toggle', 10, 4 );

/**
 * Primary menu fallback: links to the main archives, so a fresh install is navigable.
 */
function gemr_strata_menu_fallback() {
	$items = array();
	foreach ( array( 'gemr_ore', 'gemr_opportunity', 'gemr_procedure', 'gemr_service', 'gemr_publication', 'gemr_law', 'gemr_unit' ) as $type ) {
		$object = get_post_type_object( $type );
		$link   = $object ? get_post_type_archive_link( $type ) : '';
		if ( $link ) {
			$items[] = array( $object->labels->name, $link, is_post_type_archive( $type ) || is_singular( $type ) );
		}
	}
	$news = get_post_type_archive_link( 'post' );
	if ( $news && 'page' === get_option( 'show_on_front' ) ) {
		$items[] = array( __( 'الأخبار', 'gemr-strata' ), $news, is_home() || is_singular( 'post' ) || is_category() );
	}
	echo '<ul class="gemr-menu">';
	foreach ( $items as $item ) {
		printf( '<li class="%s"><a href="%s">%s</a></li>', $item[2] ? 'current-menu-item' : '', esc_url( $item[1] ), esc_html( $item[0] ) );
	}
	echo '</ul>';
}

/**
 * Breadcrumb navigation.
 */
function gemr_strata_breadcrumbs() {
	if ( ! function_exists( 'gemr_core_breadcrumbs' ) ) {
		return;
	}
	$trail = gemr_core_breadcrumbs();
	if ( count( $trail ) < 2 ) {
		return;
	}
	echo '<nav class="gemr-crumbs" aria-label="' . esc_attr__( 'مسار الصفحة', 'gemr-strata' ) . '"><ol>';
	foreach ( $trail as $crumb ) {
		if ( '' !== $crumb[1] ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $crumb[1] ), esc_html( $crumb[0] ) );
		} else {
			printf( '<li aria-current="page">%s</li>', esc_html( $crumb[0] ) );
		}
	}
	echo '</ol></nav>';
}

/**
 * Facts card: public custom fields that hold a value, plus optional extra rows.
 *
 * @param int   $post_id Post id.
 * @param array $extra   Extra rows: [ label, safe HTML ].
 */
function gemr_strata_facts( $post_id, array $extra = array() ) {
	$rows = array();
	foreach ( $extra as $row ) {
		if ( '' !== trim( (string) $row[1] ) ) {
			$rows[] = array(
				'label' => $row[0],
				'html'  => $row[1],
			);
		}
	}
	if ( function_exists( 'gemr_core_facts' ) ) {
		$rows = array_merge( $rows, gemr_core_facts( $post_id ) );
	}
	if ( ! $rows ) {
		return '';
	}
	$out = '<dl class="gemr-facts">';
	foreach ( $rows as $row ) {
		$out .= '<div><dt>' . esc_html( $row['label'] ) . '</dt><dd>' . wp_kses_post( $row['html'] ) . '</dd></div>';
	}
	return $out . '</dl>';
}

/**
 * Terms of a post as a comma-separated string of links.
 *
 * @param int    $post_id  Post id.
 * @param string $taxonomy Taxonomy.
 */
function gemr_strata_term_links( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$links = array();
	foreach ( $terms as $term ) {
		$url = get_term_link( $term );
		if ( ! is_wp_error( $url ) ) {
			$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>';
		}
	}
	return implode( __( '، ', 'gemr-strata' ), $links );
}

/**
 * Page head band: breadcrumbs, kicker, title, lead, optional visual and facts card.
 *
 * @param array $args { title, kicker, lead, latin, visual (safe HTML), facts (safe HTML), links (label => url) }.
 */
function gemr_strata_page_head( array $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'title'  => '',
			'kicker' => '',
			'lead'   => '',
			'latin'  => '',
			'visual' => '',
			'facts'  => '',
			'links'  => array(),
		)
	);
	echo '<header class="gemr-pagehead"><div class="gemr-container">';
	gemr_strata_breadcrumbs();
	echo '<div class="gemr-pagehead-row"><div class="gemr-pagehead-main">';
	echo $args['visual']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built from whitelisted values.
	echo '<div class="gemr-pagehead-text">';
	if ( '' !== $args['kicker'] ) {
		echo '<span class="gemr-kicker">' . esc_html( $args['kicker'] ) . '</span>';
	}
	echo '<h1>' . esc_html( $args['title'] ) . '</h1>';
	if ( '' !== $args['latin'] ) {
		echo '<span class="gemr-latin">' . esc_html( $args['latin'] ) . '</span>';
	}
	if ( '' !== $args['lead'] ) {
		echo '<p class="gemr-lead">' . esc_html( $args['lead'] ) . '</p>';
	}
	if ( $args['links'] ) {
		echo '<div class="gemr-pagehead-links">';
		foreach ( $args['links'] as $label => $url ) {
			if ( $url ) {
				printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $label ) );
			}
		}
		echo '</div>';
	}
	echo '</div></div>';
	echo $args['facts']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by gemr_strata_facts().
	echo '</div></div></header>';
	if ( function_exists( 'gemr_core_strata' ) ) {
		echo gemr_core_strata( 'sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	}
}

/**
 * In-page navigation from content headings.
 *
 * @param array $toc   Items: id, title.
 * @param array $extra Extra anchors: id => title (only passed when their section exists).
 */
function gemr_strata_toc( array $toc, array $extra = array() ) {
	foreach ( $extra as $id => $title ) {
		$toc[] = array(
			'id'    => $id,
			'title' => $title,
		);
	}
	if ( count( $toc ) < 2 ) {
		return;
	}
	echo '<nav class="gemr-toc" aria-label="' . esc_attr__( 'أقسام الصفحة', 'gemr-strata' ) . '"><div class="gemr-container">';
	foreach ( $toc as $item ) {
		printf( '<a href="#%s">%s</a>', esc_attr( $item['id'] ), esc_html( $item['title'] ) );
	}
	echo '</div></nav>';
}

/**
 * Downloadable files of a post.
 *
 * @param int    $post_id Post id.
 * @param string $key     Meta key.
 */
function gemr_strata_files( $post_id, $key = 'gemr_files' ) {
	if ( ! function_exists( 'gemr_core_files' ) ) {
		return '';
	}
	$files = gemr_core_files( $post_id, $key );
	if ( ! $files ) {
		return '';
	}
	$out = '<ul class="gemr-files">';
	foreach ( $files as $file ) {
		$meta = trim( $file['ext'] . ' ' . $file['size'] );
		$out .= sprintf(
			'<li><a href="%s">%s<span>%s%s</span></a></li>',
			esc_url( $file['url'] ),
			gemr_strata_icon( 'download', 28 ),
			esc_html( $file['title'] ),
			'' !== $meta ? '<small dir="ltr">' . esc_html( $meta ) . '</small>' : ''
		);
	}
	return $out . '</ul>';
}

/**
 * Pagination for archives.
 */
function gemr_strata_pagination() {
	$links = paginate_links(
		array(
			'mid_size'  => 1,
			'prev_text' => __( 'السابق', 'gemr-strata' ),
			'next_text' => __( 'التالي', 'gemr-strata' ),
			'type'      => 'array',
		)
	);
	if ( ! $links ) {
		return;
	}
	echo '<nav class="gemr-pagination" aria-label="' . esc_attr__( 'صفحات الأرشيف', 'gemr-strata' ) . '">' . wp_kses_post( implode( '', $links ) ) . '</nav>';
}

/**
 * Meta line of a news card: category badge and date.
 *
 * @param WP_Post $post Post.
 */
function gemr_strata_post_meta( $post ) {
	$cats = 'post' === $post->post_type ? get_the_category( $post->ID ) : array();
	$out  = '<span class="gemr-meta">';
	if ( $cats ) {
		$out .= '<span class="gemr-badge">' . esc_html( $cats[0]->name ) . '</span>';
	}
	$out .= '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'j F Y', $post ) ) . '</time>';
	return $out . '</span>';
}

/**
 * News card for archives.
 *
 * @param WP_Post $post     Post.
 * @param bool    $featured Large layout.
 */
function gemr_strata_post_card( $post, $featured = false ) {
	$tags  = array();
	$terms = get_the_terms( $post->ID, 'gemr_governorate' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		$tags = wp_list_pluck( $terms, 'name' );
	}
	$image = has_post_thumbnail( $post ) ? '<span class="gemr-frame">' . get_the_post_thumbnail( $post, 'gemr-wide', $featured ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array( 'loading' => 'lazy' ) ) . '</span>' : '';
	$tag   = $featured ? 'h2' : 'h3';

	echo '<a class="gemr-post-card' . ( $featured ? ' is-featured' : '' ) . '" href="' . esc_url( get_permalink( $post ) ) . '">';
	echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
	if ( $featured ) {
		echo '<div>';
	}
	echo gemr_strata_post_meta( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
	printf( '<%1$s>%2$s</%1$s>', $tag, esc_html( get_the_title( $post ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name.
	if ( $featured && has_excerpt( $post ) ) {
		echo '<p>' . esc_html( get_the_excerpt( $post ) ) . '</p>';
	}
	if ( $tags ) {
		echo '<span class="gemr-line">' . esc_html( implode( ' · ', $tags ) ) . '</span>';
	}
	if ( $featured ) {
		echo '</div>';
	}
	echo '</a>';
}

/**
 * Row for list-style archives (tenders, notices, laws, publications, opportunities, procedures, services, search).
 *
 * @param WP_Post $post Post.
 */
function gemr_strata_row( $post ) {
	$id     = $post->ID;
	$lines  = array();
	$status = '';
	$get    = static function ( $key ) use ( $id ) {
		return function_exists( 'gemr_core_get' ) ? trim( (string) gemr_core_get( $id, $key ) ) : '';
	};

	switch ( $post->post_type ) {
		case 'gemr_tender':
			$state = function_exists( 'gemr_core_tender_status' ) ? gemr_core_tender_status( $id ) : array( 'key' => '', 'label' => '' );
			if ( '' !== $state['label'] ) {
				$status = '<span class="gemr-status is-' . esc_attr( $state['key'] ) . '">' . esc_html( $state['label'] ) . '</span>';
			}
			$lines[] = __( 'نُشر:', 'gemr-strata' ) . ' ' . get_the_date( 'j F Y', $post );
			$close   = function_exists( 'gemr_core_format_date' ) ? gemr_core_format_date( $get( 'gemr_close_date' ) ) : '';
			if ( '' !== $close ) {
				$lines[] = __( 'يُغلق:', 'gemr-strata' ) . ' ' . $close;
			}
			break;
		case 'gemr_law':
			$terms = get_the_terms( $id, 'gemr_law_type' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$lines[] = $terms[0]->name;
			}
			if ( '' !== $get( 'gemr_law_no' ) ) {
				$lines[] = __( 'رقم', 'gemr-strata' ) . ' ' . $get( 'gemr_law_no' );
			}
			if ( '' !== $get( 'gemr_law_year' ) ) {
				$lines[] = $get( 'gemr_law_year' );
			}
			break;
		case 'gemr_publication':
			$terms = get_the_terms( $id, 'gemr_pub_type' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$lines[] = $terms[0]->name;
			}
			foreach ( array( 'gemr_pub_year', 'gemr_scale' ) as $key ) {
				if ( '' !== $get( $key ) ) {
					$lines[] = $get( $key );
				}
			}
			break;
		case 'gemr_opportunity':
			$terms = get_the_terms( $id, 'gemr_ore_term' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$lines[] = implode( __( '، ', 'gemr-strata' ), wp_list_pluck( $terms, 'name' ) );
			}
			if ( '' !== $get( 'gemr_site' ) ) {
				$lines[] = $get( 'gemr_site' );
			}
			break;
		case 'gemr_service':
		case 'gemr_procedure':
			if ( '' !== $get( 'gemr_duration' ) ) {
				$lines[] = __( 'المدة:', 'gemr-strata' ) . ' ' . $get( 'gemr_duration' );
			}
			break;
		case 'post':
		case 'gemr_notice':
			$lines[] = get_the_date( 'j F Y', $post );
			break;
	}
	$type = get_post_type_object( $post->post_type );

	echo '<a class="gemr-row" href="' . esc_url( get_permalink( $post ) ) . '"><span class="gemr-row-main">';
	if ( is_search() && $type ) {
		echo '<span class="gemr-badge">' . esc_html( $type->labels->singular_name ) . '</span>';
	}
	echo '<strong>' . esc_html( get_the_title( $post ) ) . '</strong>';
	if ( has_excerpt( $post ) ) {
		echo '<span class="gemr-line">' . esc_html( get_the_excerpt( $post ) ) . '</span>';
	}
	if ( $lines ) {
		echo '<span class="gemr-line">' . esc_html( implode( ' · ', $lines ) ) . '</span>';
	}
	if ( 'gemr_tender' === $post->post_type && function_exists( 'gemr_core_tender_closing_badge' ) ) {
		echo gemr_core_tender_closing_badge( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the plugin.
	}
	echo '</span>' . $status . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
}

/**
 * Date of the most recent content change on the site.
 */
function gemr_strata_last_updated() {
	$modified = get_lastpostmodified( 'blog', 'any' );
	return $modified ? wp_date( 'j F Y', strtotime( $modified ) ) : '';
}

/**
 * Content split into sections with a table of contents (falls back to plain content without the plugin).
 *
 * @return array{html:string,toc:array}
 */
function gemr_strata_sections() {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
	$html = (string) apply_filters( 'the_content', get_the_content() );
	if ( function_exists( 'gemr_core_content_sections' ) ) {
		return gemr_core_content_sections( $html );
	}
	return array(
		'html' => $html,
		'toc'  => array(),
	);
}

/**
 * Whether rendered content has anything to show: text, or media such as an image, table or embed.
 *
 * @param string $html Rendered HTML.
 */
function gemr_strata_has_content( $html ) {
	$html = (string) $html;
	return '' !== trim( wp_strip_all_tags( $html ) ) || (bool) preg_match( '/<(img|table|iframe|video|audio|svg)\b/i', $html );
}

/**
 * Wide tables scroll sideways inside their figure; a keyboard user can reach the figure and scroll it.
 *
 * @param string $content Post content.
 */
function gemr_strata_table_scroll( $content ) {
	return (string) preg_replace( '/<figure(?![^>]*\btabindex=)([^>]*\bclass="[^"]*\bwp-block-table\b)/', '<figure tabindex="0"$1', (string) $content );
}
add_filter( 'the_content', 'gemr_strata_table_scroll', 20 );

/**
 * Share bar under a page: the phone's own share sheet where there is one, WhatsApp, Telegram, Facebook, X,
 * copy the link, print. Plain links (no outside scripts). Switched off in Settings > Organisation.
 */
function gemr_strata_share() {
	if ( function_exists( 'gemr_core_org' ) && ! gemr_core_org( 'share_bar' ) ) {
		return;
	}
	if ( is_singular() ) {
		$url   = (string) get_permalink();
		$title = wp_strip_all_tags( get_the_title() );
	} else {
		$term  = get_queried_object();
		$home  = function_exists( 'gemr_core_lang_home' ) ? gemr_core_lang_home() : home_url( '/' );
		$url   = $term instanceof WP_Term ? (string) get_term_link( $term ) : $home;
		$title = wp_strip_all_tags( single_term_title( '', false ) );
	}
	// A space, not a line break: links are cleaned of encoded line breaks, which ran the title into the address.
	$links = array(
		'WhatsApp' => 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url ),
		'Telegram' => 'https://t.me/share/url?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( $title ),
		'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ),
		'X'        => 'https://x.com/intent/post?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( $title ),
	);
	echo '<div class="gemr-share" data-url="' . esc_url( $url ) . '" data-title="' . esc_attr( $title ) . '">';
	echo '<strong>' . esc_html__( 'مشاركة', 'gemr-strata' ) . '</strong>';
	echo '<button type="button" class="gemr-btn gemr-btn-outline" data-gemr-native hidden>' . esc_html__( 'مشاركة عبر الهاتف', 'gemr-strata' ) . '</button>';
	foreach ( $links as $name => $href ) {
		printf(
			'<a class="gemr-btn gemr-btn-outline" href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( $href ),
			esc_html( $name ),
			esc_html__( '(يفتح في نافذة جديدة)', 'gemr-strata' )
		);
	}
	echo '<button type="button" class="gemr-btn gemr-btn-outline" data-gemr-copy data-done="' . esc_attr__( 'نُسخ الرابط', 'gemr-strata' ) . '">' . esc_html__( 'نسخ الرابط', 'gemr-strata' ) . '</button>';
	echo '<button type="button" class="gemr-btn gemr-btn-outline" data-gemr-print>' . esc_html__( 'طباعة', 'gemr-strata' ) . '</button>';
	echo '</div>';
}

/**
 * Small line above section titles: off unless chosen in Site settings > Appearance and footer.
 */
function gemr_strata_section_kickers() {
	return (bool) get_theme_mod( 'gemr_section_kickers', false );
}
add_filter( 'gemr_core_section_kickers', 'gemr_strata_section_kickers' );

/**
 * How ores are drawn (rock pictures or lithology patterns): chosen in Site settings > Appearance and footer.
 */
function gemr_strata_ore_symbol_mode() {
	return 'pattern' === get_theme_mod( 'gemr_ore_symbols', 'image' ) ? 'pattern' : 'image';
}
add_filter( 'gemr_core_ore_symbol_mode', 'gemr_strata_ore_symbol_mode' );

/**
 * Phone numbers typed in Arabic text (+963 …) keep their order: the "+" would otherwise move to the end.
 *
 * @param string $content Post content.
 */
function gemr_strata_isolate_numbers( $content ) {
	if ( false === strpos( (string) $content, '+' ) ) {
		return $content;
	}
	$parts = preg_split( '/(<[^>]*>)/', (string) $content, -1, PREG_SPLIT_DELIM_CAPTURE );
	$skip  = 0; // Inside <bdi> or <code> already.
	foreach ( $parts as $i => $part ) {
		if ( '' === $part ) {
			continue;
		}
		if ( '<' === $part[0] ) {
			if ( preg_match( '#^<(bdi|code|pre|script|style)\b#i', $part ) ) {
				++$skip;
			} elseif ( preg_match( '#^</(bdi|code|pre|script|style)>#i', $part ) ) {
				$skip = max( 0, $skip - 1 );
			}
			continue;
		}
		if ( ! $skip ) {
			$parts[ $i ] = preg_replace( '/(?<![\w\/])\+\d[\d \-]{5,}\d/u', '<bdi dir="ltr">$0</bdi>', $part );
		}
	}
	return implode( '', $parts );
}
add_filter( 'the_content', 'gemr_strata_isolate_numbers', 20 );

/**
 * Menu links to a section with nothing published yet (for example Services) are left out until it has
 * content, so visitors never land on an empty page. They come back by themselves.
 *
 * @param WP_Post[] $items Menu items.
 */
function gemr_strata_menu_hide_empty( $items ) {
	$empty = array();
	foreach ( get_post_types( array( 'public' => true, '_builtin' => false ), 'names' ) as $type ) {
		$link = get_post_type_archive_link( $type );
		$count = function_exists( 'gemr_core_count_published' ) ? gemr_core_count_published( $type ) : (int) ( wp_count_posts( $type )->publish ?? 0 );
		if ( $link && ! $count ) {
			$empty[ untrailingslashit( (string) $link ) ] = $type;
		}
	}
	if ( ! $empty ) {
		return $items;
	}
	$gone = array();
	foreach ( $items as $i => $item ) {
		$type = 'post_type_archive' === $item->type ? (string) $item->object : ( $empty[ untrailingslashit( (string) $item->url ) ] ?? '' );
		if ( ( 'post_type_archive' === $item->type && in_array( $type, $empty, true ) ) || ( 'custom' === $item->type && '' !== $type ) || in_array( (int) $item->menu_item_parent, $gone, true ) ) {
			$gone[] = (int) $item->ID;
			unset( $items[ $i ] );
		}
	}
	return $items;
}
add_filter( 'wp_nav_menu_objects', 'gemr_strata_menu_hide_empty' );

/**
 * Body class for the smooth mouse-wheel scrolling (Site settings > Appearance, on by default).
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function gemr_strata_smooth_scroll_class( $classes ) {
	if ( get_theme_mod( 'gemr_smooth_scroll', true ) ) {
		$classes[] = 'has-smooth-scroll';
	}
	return $classes;
}
add_filter( 'body_class', 'gemr_strata_smooth_scroll_class' );

/**
 * Escaped text with each bracket that holds Latin letters (a formula, a grade such as "(P₂O₅ 23–26%)")
 * isolated and kept on one line, so it does not break apart or swap order inside Arabic text.
 *
 * @param string $text Plain text.
 * @return string HTML.
 */
function gemr_strata_isolate( $text ) {
	return (string) preg_replace_callback(
		'/\([^()]*[A-Za-z][^()]*\)/u',
		static function ( $m ) {
			// Latin only: left to right as one unit. With Arabic words inside ("SiO₂ حتى 99%"): right to left.
			$dir = preg_match( '/\p{Arabic}/u', $m[0] ) ? 'rtl' : 'ltr';
			return '<bdi dir="' . $dir . '" class="gemr-keep">' . $m[0] . '</bdi>';
		},
		esc_html( (string) $text )
	);
}
