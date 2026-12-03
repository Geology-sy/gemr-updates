<?php
/**
 * Search and AI visibility: titles, descriptions, Open Graph, structured data, robots.txt, sitemaps.
 * Stands down automatically when a dedicated SEO plugin is active, to avoid duplicate tags.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this module should output head tags.
 */
function gemr_core_seo_enabled() {
	$other = defined( 'AIOSEO_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' );
	return (bool) apply_filters( 'gemr_core_seo_enabled', ! $other );
}

/**
 * Title templates per content type.
 *
 * @param array $parts Title parts.
 */
function gemr_core_title_parts( $parts ) {
	if ( ! gemr_core_seo_enabled() ) {
		return $parts;
	}
	if ( is_tax( 'gemr_governorate' ) ) {
		/* translators: %s: governorate name. */
		$parts['title'] = sprintf( __( '%s: الخامات والمواقع والاحتياطيات', 'gemr-core' ), single_term_title( '', false ) );
		return $parts;
	}
	if ( ! is_singular() ) {
		return $parts;
	}
	$custom = trim( (string) get_post_meta( get_queried_object_id(), 'gemr_seo_title', true ) );
	if ( '' !== $custom ) {
		$parts['title'] = $custom;
		return $parts;
	}
	$id    = get_queried_object_id();
	$title = get_the_title( $id );
	switch ( get_post_type( $id ) ) {
		case 'gemr_ore':
			/* translators: %s: ore name. */
			$parts['title'] = sprintf( __( '%s في سوريا: الخصائص والمواقع والاستخدامات', 'gemr-core' ), $title );
			break;
		case 'gemr_procedure':
			/* translators: %s: procedure name. */
			$parts['title'] = sprintf( __( '%s: الخطوات والوثائق والأجور', 'gemr-core' ), $title );
			break;
		case 'gemr_unit':
			/* translators: %s: unit name. */
			$parts['title'] = sprintf( __( '%s: المهام والخدمات والتواصل', 'gemr-core' ), $title );
			break;
		case 'gemr_tender':
			$close = gemr_core_format_date( (string) gemr_core_get( $id, 'gemr_close_date' ) );
			if ( '' !== $close ) {
				/* translators: 1: tender title, 2: closing date. */
				$parts['title'] = sprintf( __( '%1$s (يُغلق %2$s)', 'gemr-core' ), $title, $close );
			}
			break;
		case 'gemr_law':
			$no   = (string) gemr_core_get( $id, 'gemr_law_no' );
			$year = (string) gemr_core_get( $id, 'gemr_law_year' );
			$type = get_the_terms( $id, 'gemr_law_type' );
			if ( '' !== $no && '' !== $year && $type && ! is_wp_error( $type ) ) {
				/* translators: 1: law type, 2: number, 3: year, 4: title. */
				$parts['title'] = sprintf( __( '%1$s رقم %2$s لعام %3$s: %4$s', 'gemr-core' ), $type[0]->name, $no, $year, $title );
			}
			break;
	}
	return $parts;
}
add_filter( 'document_title_parts', 'gemr_core_title_parts' );

/**
 * Plain-text description of the current view (max ~160 chars).
 */
function gemr_core_meta_description() {
	$text = '';
	if ( is_singular() ) {
		$post   = get_queried_object();
		$custom = trim( (string) get_post_meta( $post->ID, 'gemr_seo_desc', true ) );
		if ( '' !== $custom ) {
			$text = $custom;
		} elseif ( has_excerpt( $post ) ) {
			$text = get_the_excerpt( $post );
		} else {
			// Body text only: drop headings, and keep a space where block tags end.
			$html = preg_replace( '#<h[1-6][^>]*>.*?</h[1-6]>#su', ' ', (string) $post->post_content );
			$html = preg_replace( '#</(p|li|td|th|div|figure)>#i', '$0 ', (string) $html );
			$text = wp_strip_all_tags( strip_shortcodes( (string) $html ) );
		}
	} elseif ( is_tax( 'gemr_governorate' ) && function_exists( 'gemr_core_gov_profile' ) ) {
		$term = get_queried_object();
		$p    = gemr_core_gov_profile( gemr_core_term_base_slug( $term ) );
		$text = trim( term_description() . ' ' . ( $p['tagline'] ?? '' ) );
		if ( ! empty( $p['headline'] ) ) {
			$text .= '. ' . $p['headline'] . ' ' . ( $p['headline_text'] ?? '' );
		}
	} elseif ( is_category() || is_tax() ) {
		$text = term_description();
	} elseif ( is_post_type_archive() ) {
		$obj  = get_queried_object();
		$text = $obj && ! empty( $obj->description ) ? $obj->description : '';
	}
	if ( '' === trim( wp_strip_all_tags( (string) $text ) ) ) {
		$text = get_bloginfo( 'description' );
	}
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $text ) ) );
	if ( mb_strlen( $text ) > 160 ) {
		$text = rtrim( mb_substr( $text, 0, 157 ) ) . '…';
	}
	return $text;
}

/**
 * Open Graph locale for the current language.
 */
function gemr_core_og_locale() {
	$locale = get_locale();
	$map    = array(
		'ar'    => 'ar_AR',
		'ary'   => 'ar_AR',
		'en_US' => 'en_US',
		'en_GB' => 'en_GB',
	);
	return $map[ $locale ] ?? $locale;
}

/**
 * Canonical URL of the current view (singular handled by core).
 */
function gemr_core_canonical() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}
	if ( is_post_type_archive() ) {
		return (string) get_post_type_archive_link( get_query_var( 'post_type' ) );
	}
	if ( is_category() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		return is_wp_error( $link ) ? '' : $link;
	}
	if ( is_home() ) {
		$page = (int) get_option( 'page_for_posts' );
		return $page ? (string) get_permalink( $page ) : home_url( '/' );
	}
	return '';
}

/**
 * Head tags.
 */
function gemr_core_head_tags() {
	if ( ! gemr_core_seo_enabled() || is_404() || is_search() ) {
		return;
	}
	$desc  = gemr_core_meta_description();
	$url   = gemr_core_canonical();
	$title = wp_get_document_title();
	$image = '';
	if ( is_singular() && has_post_thumbnail() ) {
		$image = (string) get_the_post_thumbnail_url( null, 'large' );
	}
	if ( '' === $image && has_custom_logo() ) {
		$image = (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
	}
	if ( '' === $image && is_readable( GEMR_CORE_DIR . 'assets/img/hero-bg.webp' ) ) {
		$image = GEMR_CORE_URL . 'assets/img/hero-bg.webp';
	}

	if ( '' !== $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( '' !== $url && ! is_singular() ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	echo '<meta property="og:locale" content="' . esc_attr( gemr_core_og_locale() ) . '">' . "\n";
	echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( '' !== $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( '' !== $url ) {
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	}
	if ( '' !== $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="' . ( '' !== $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";

	$graph = gemr_core_schema_graph();
	if ( $graph ) {
		echo '<script type="application/ld+json">' . wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
		) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'gemr_core_head_tags', 5 );

/**
 * Organisation node shared by all pages.
 */
function gemr_core_schema_org() {
	$org = array(
		'@type' => 'GovernmentOrganization',
		'@id'   => home_url( '/#organization' ),
		'name'  => get_bloginfo( 'name' ),
		'url'   => home_url( '/' ),
	);
	if ( has_custom_logo() ) {
		$org['logo'] = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
	}
	$same = array_values( array_filter( wp_list_pluck( gemr_core_social(), 'url' ) ) );
	if ( $same ) {
		$org['sameAs'] = $same;
	}
	if ( '' !== gemr_core_org( 'ministry_name' ) ) {
		$org['parentOrganization'] = array_filter(
			array(
				'@type' => 'GovernmentOrganization',
				'name'  => gemr_core_org( 'ministry_name' ),
				'url'   => gemr_core_org( 'ministry_url' ),
			)
		);
	}
	$address = gemr_core_org( 'address' );
	if ( '' !== $address ) {
		$org['address'] = array(
			'@type'          => 'PostalAddress',
			'streetAddress'  => $address,
			'addressCountry' => 'SY',
		);
	}
	foreach ( array( 'telephone' => 'phone', 'email' => 'email' ) as $prop => $key ) {
		if ( '' !== gemr_core_org( $key ) ) {
			$org[ $prop ] = gemr_core_org( $key );
		}
	}
	return $org;
}

/**
 * Breadcrumb trail as [name, url] pairs. Shared with the theme so markup and data always match.
 *
 * @return array<int,array{0:string,1:string}>
 */
function gemr_core_breadcrumbs() {
	$trail = array( array( __( 'الرئيسية', 'gemr-core' ), home_url( '/' ) ) );
	if ( is_front_page() ) {
		return $trail;
	}
	if ( is_home() ) {
		$trail[] = array( __( 'الأخبار', 'gemr-core' ), '' );
	} elseif ( is_singular( 'post' ) ) {
		$trail[] = array( __( 'الأخبار', 'gemr-core' ), (string) get_post_type_archive_link( 'post' ) );
		$cats    = get_the_category();
		if ( $cats ) {
			$trail[] = array( $cats[0]->name, (string) get_category_link( $cats[0] ) );
		}
	} elseif ( is_singular( 'page' ) ) {
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $ancestor ) {
			$trail[] = array( get_the_title( $ancestor ), (string) get_permalink( $ancestor ) );
		}
		$trail[] = array( get_the_title(), '' );
	} elseif ( is_singular() ) {
		$type = get_post_type_object( get_post_type() );
		if ( $type && $type->has_archive ) {
			$trail[] = array( $type->labels->name, (string) get_post_type_archive_link( $type->name ) );
		}
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $ancestor ) {
			$trail[] = array( get_the_title( $ancestor ), (string) get_permalink( $ancestor ) );
		}
		$trail[] = array( get_the_title(), '' );
	} elseif ( is_post_type_archive() ) {
		$trail[] = array( post_type_archive_title( '', false ), '' );
	} elseif ( is_category() ) {
		$trail[] = array( __( 'الأخبار', 'gemr-core' ), (string) get_post_type_archive_link( 'post' ) );
		$trail[] = array( single_cat_title( '', false ), '' );
	} elseif ( is_tax() ) {
		$trail[] = array( single_term_title( '', false ), '' );
	} elseif ( is_search() ) {
		$trail[] = array( __( 'نتائج البحث', 'gemr-core' ), '' );
	} elseif ( is_404() ) {
		$trail[] = array( __( 'الصفحة غير موجودة', 'gemr-core' ), '' );
	}
	return $trail;
}

/**
 * JSON-LD graph for the current view.
 */
function gemr_core_schema_graph() {
	$graph   = array( gemr_core_schema_org() );
	$graph[] = array(
		'@type'           => 'WebSite',
		'@id'             => home_url( '/#website' ),
		'url'             => home_url( '/' ),
		'name'            => get_bloginfo( 'name' ),
		'inLanguage'      => get_bloginfo( 'language' ),
		'publisher'       => array( '@id' => home_url( '/#organization' ) ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => home_url( '/?s={search_term_string}' ),
			'query-input' => 'required name=search_term_string',
		),
	);

	$trail = gemr_core_breadcrumbs();
	if ( count( $trail ) > 1 ) {
		$items = array();
		foreach ( $trail as $i => $crumb ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $crumb[0],
			);
			if ( '' !== $crumb[1] ) {
				$item['item'] = $crumb[1];
			}
			$items[] = $item;
		}
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}

	if ( is_tax( 'gemr_governorate' ) ) {
		$term = get_queried_object();
		$link = get_term_link( $term );
		$node = array(
			'@type'            => 'AdministrativeArea',
			'name'             => $term->name,
			'containedInPlace' => array( '@type' => 'Country', 'name' => 'Syria' ),
		);
		if ( ! is_wp_error( $link ) ) {
			$node['url'] = $link;
		}
		$desc = gemr_core_meta_description();
		if ( '' !== $desc ) {
			$node['description'] = $desc;
		}
		$graph[] = $node;
		return $graph;
	}
	if ( ! is_singular() ) {
		return $graph;
	}

	$id   = get_queried_object_id();
	$post = get_post( $id );
	$base = array(
		'@id'           => get_permalink( $id ) . '#main',
		'name'          => get_the_title( $id ),
		'url'           => get_permalink( $id ),
		'inLanguage'    => get_bloginfo( 'language' ),
		'dateModified'  => get_the_modified_date( 'c', $id ),
		'datePublished' => get_the_date( 'c', $id ),
	);
	$desc = gemr_core_meta_description();
	if ( '' !== $desc ) {
		$base['description'] = $desc;
	}
	$publisher = array( '@id' => home_url( '/#organization' ) );

	switch ( $post->post_type ) {
		case 'post':
			$node = array( '@type' => 'NewsArticle', 'headline' => get_the_title( $id ), 'publisher' => $publisher, 'author' => $publisher ) + $base;
			if ( has_post_thumbnail( $id ) ) {
				$node['image'] = get_the_post_thumbnail_url( $id, 'large' );
			}
			break;
		case 'gemr_procedure':
		case 'gemr_service':
			$node = array( '@type' => 'GovernmentService', 'provider' => $publisher, 'serviceType' => get_the_title( $id ) ) + $base;
			break;
		case 'gemr_law':
			$node = array( '@type' => 'Legislation', 'publisher' => $publisher ) + $base;
			$no   = (string) gemr_core_get( $id, 'gemr_law_no' );
			$date = (string) gemr_core_get( $id, 'gemr_issue_date' );
			if ( '' !== $no ) {
				$node['legislationIdentifier'] = $no;
			}
			if ( '' !== $date ) {
				$node['legislationDate'] = $date;
			}
			break;
		case 'gemr_publication':
			$types = get_the_terms( $id, 'gemr_pub_type' );
			$slug  = $types && ! is_wp_error( $types ) ? gemr_core_term_base_slug( $types[0] ) : '';
			$node  = array( '@type' => 'map' === $slug ? 'Map' : 'Report', 'publisher' => $publisher ) + $base;
			break;
		case 'gemr_unit':
			$node = array( '@type' => 'GovernmentOffice', 'parentOrganization' => $publisher ) + $base;
			foreach ( array( 'telephone' => 'gemr_phone', 'email' => 'gemr_email', 'openingHours' => 'gemr_hours' ) as $prop => $key ) {
				$value = (string) gemr_core_get( $id, $key );
				if ( '' !== $value ) {
					$node[ $prop ] = $value;
				}
			}
			$address = (string) gemr_core_get( $id, 'gemr_address' );
			if ( '' !== $address ) {
				$node['address'] = array( '@type' => 'PostalAddress', 'streetAddress' => $address, 'addressCountry' => 'SY' );
			}
			break;
		case 'gemr_ore':
			$node = array(
				'@type'     => 'Article',
				'headline'  => get_the_title( $id ),
				'publisher' => $publisher,
				'about'     => array( '@type' => 'DefinedTerm', 'name' => get_the_title( $id ) ),
			) + $base;
			$latin = (string) gemr_core_get( $id, 'gemr_latin' );
			if ( '' !== $latin ) {
				$node['about']['alternateName'] = $latin;
			}
			$govs = get_the_terms( $id, 'gemr_governorate' );
			if ( $govs && ! is_wp_error( $govs ) ) {
				$node['spatialCoverage'] = array();
				foreach ( $govs as $gov ) {
					$node['spatialCoverage'][] = array( '@type' => 'AdministrativeArea', 'name' => $gov->name );
				}
			}
			break;
		default:
			$node = array( '@type' => 'WebPage', 'isPartOf' => array( '@id' => home_url( '/#website' ) ) ) + $base;
	}
	$graph[] = $node;

	// FAQ data from core "details" blocks in the content.
	if ( has_block( 'core/details', $post ) ) {
		$faq = array();
		foreach ( parse_blocks( $post->post_content ) as $block ) {
			if ( 'core/details' !== $block['blockName'] ) {
				continue;
			}
			$html = render_block( $block );
			if ( preg_match( '#<summary[^>]*>(.*?)</summary>(.*)</details>#su', $html, $m ) ) {
				$question = trim( wp_strip_all_tags( $m[1] ) );
				$answer   = trim( wp_strip_all_tags( $m[2] ) );
				if ( '' !== $question && '' !== $answer ) {
					$faq[] = array(
						'@type'          => 'Question',
						'name'           => $question,
						'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $answer ),
					);
				}
			}
		}
		if ( $faq ) {
			$graph[] = array( '@type' => 'FAQPage', 'mainEntity' => $faq );
		}
	}
	return $graph;
}

/**
 * Robots meta: flagged notices and filtered archive views stay out of the index.
 *
 * @param array $robots Directives.
 */
function gemr_core_robots( $robots ) {
	$noindex = false;
	if ( is_singular( 'gemr_notice' ) && gemr_core_get( get_queried_object_id(), 'gemr_noindex' ) ) {
		$noindex = true;
	}
	if ( is_singular() && get_post_meta( get_queried_object_id(), 'gemr_seo_noindex', true ) ) {
		$noindex = true;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
	if ( ( is_home() || is_category() ) && array_intersect( array( 'gov', 'ore', 'unit', 'y' ), array_keys( $_GET ) ) ) {
		$noindex = true;
	}
	if ( $noindex ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'gemr_core_robots' );

/**
 * robots.txt: name AI search crawlers explicitly; training crawlers follow the site setting.
 *
 * @param string $output Robots.txt content.
 * @param bool   $public Site visibility.
 */
function gemr_core_robots_txt( $output, $public ) {
	if ( ! $public ) {
		return $output;
	}
	$search   = array( 'OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot', 'DuckAssistBot' );
	$training = array( 'GPTBot', 'ClaudeBot', 'CCBot', 'meta-externalagent', 'Google-Extended' );
	$output  .= "\n# AI search crawlers\n";
	foreach ( $search as $bot ) {
		$output .= "User-agent: {$bot}\nAllow: /\nDisallow: /wp-admin/\n\n";
	}
	$allow   = (bool) gemr_core_org( 'ai_training' );
	$output .= "# AI training crawlers\n";
	foreach ( $training as $bot ) {
		$output .= "User-agent: {$bot}\n" . ( $allow ? "Allow: /\nDisallow: /wp-admin/\n\n" : "Disallow: /\n\n" );
	}
	return $output;
}
add_filter( 'robots_txt', 'gemr_core_robots_txt', 20, 2 );

/**
 * Sitemaps: no user list; flagged notices excluded.
 *
 * @param WP_Sitemaps_Provider $provider Provider.
 * @param string               $name     Name.
 */
function gemr_core_sitemap_providers( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'gemr_core_sitemap_providers', 10, 2 );

/**
 * Keep no-index notices out of the sitemap.
 *
 * @param array  $args      Query args.
 * @param string $post_type Post type.
 */
function gemr_core_sitemap_query( $args, $post_type ) {
	// Items hidden from search engines in their SEO box stay out of the sitemap too.
	$args['meta_query'] = array(
		array(
			'key'     => 'gemr_seo_noindex',
			'compare' => 'NOT EXISTS',
		),
	);
	if ( 'gemr_notice' === $post_type ) {
		$args['meta_query'][] = array(
			'key'     => 'gemr_noindex',
			'compare' => 'NOT EXISTS',
		);
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'gemr_core_sitemap_query', 10, 2 );

/**
 * The linking taxonomies have no public value as sitemap entries.
 *
 * @param array $taxonomies Taxonomies.
 */
function gemr_core_sitemap_taxonomies( $taxonomies ) {
	unset( $taxonomies['gemr_ore_term'], $taxonomies['gemr_unit_term'], $taxonomies['post_format'] );
	return $taxonomies;
}
add_filter( 'wp_sitemaps_taxonomies', 'gemr_core_sitemap_taxonomies' );

/* -------------------------------------------------------------------------- */
/* SEO box on every content item                                              */
/* -------------------------------------------------------------------------- */

/**
 * Content types that get the SEO box: every public type except media files.
 *
 * @return array<int,string>
 */
function gemr_core_seo_post_types() {
	return array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
}

/**
 * Registers the three values of the box.
 */
function gemr_core_seo_register_meta() {
	foreach ( gemr_core_seo_post_types() as $type ) {
		foreach ( array( 'gemr_seo_title', 'gemr_seo_desc', 'gemr_seo_noindex' ) as $key ) {
			register_post_meta(
				$type,
				$key,
				array(
					'single'            => true,
					'type'              => 'string',
					'default'           => '',
					'show_in_rest'      => false,
					'sanitize_callback' => 'gemr_seo_desc' === $key ? 'sanitize_textarea_field' : 'sanitize_text_field',
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}
}
add_action( 'init', 'gemr_core_seo_register_meta', 20 );

/**
 * Adds the box to the edit screens.
 */
function gemr_core_seo_add_box() {
	if ( ! gemr_core_seo_enabled() ) {
		return;
	}
	foreach ( gemr_core_seo_post_types() as $type ) {
		add_meta_box( 'gemr-core-seo', __( 'محركات البحث والمشاركة (SEO)', 'gemr-core' ), 'gemr_core_seo_box', $type, 'normal', 'low', array( '__block_editor_compatible_meta_box' => true ) );
	}
}
add_action( 'add_meta_boxes', 'gemr_core_seo_add_box' );

/**
 * The box.
 *
 * @param WP_Post $post Post.
 */
function gemr_core_seo_box( $post ) {
	wp_nonce_field( 'gemr_core_seo_' . $post->ID, 'gemr_core_seo_nonce' );
	$title = (string) get_post_meta( $post->ID, 'gemr_seo_title', true );
	$desc  = (string) get_post_meta( $post->ID, 'gemr_seo_desc', true );
	echo '<p class="description">' . esc_html__( 'اتركها فارغة ليُكتب العنوان والوصف تلقائياً من عنوان العنصر ونصه. املأها فقط إن أردت صيغة مختلفة في نتائج Google وعند مشاركة الرابط.', 'gemr-core' ) . '</p>';
	echo '<table class="form-table gemr-fields" role="presentation">';
	echo '<tr><th scope="row"><label for="gemr-seo-title">' . esc_html__( 'عنوان الصفحة في نتائج البحث', 'gemr-core' ) . '</label></th><td><input type="text" id="gemr-seo-title" name="gemr_seo[title]" class="large-text" value="' . esc_attr( $title ) . '" maxlength="120"><p class="description">' . esc_html__( 'يفضّل أقل من 60 حرفاً. اسم الموقع يُضاف بعده تلقائياً.', 'gemr-core' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="gemr-seo-desc">' . esc_html__( 'الوصف', 'gemr-core' ) . '</label></th><td><textarea id="gemr-seo-desc" name="gemr_seo[desc]" rows="2" class="large-text" maxlength="300">' . esc_textarea( $desc ) . '</textarea><p class="description">' . esc_html__( 'جملة أو جملتان تصفان الصفحة، حتى 160 حرفاً.', 'gemr-core' ) . '</p></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'الظهور', 'gemr-core' ) . '</th><td><label><input type="checkbox" name="gemr_seo[noindex]" value="1" ' . checked( (bool) get_post_meta( $post->ID, 'gemr_seo_noindex', true ), true, false ) . '> ' . esc_html__( 'إخفاء هذه الصفحة عن محركات البحث وخريطة الموقع', 'gemr-core' ) . '</label></td></tr>';
	echo '</table>';
}

/**
 * Saves the box.
 *
 * @param int $post_id Post id.
 */
function gemr_core_seo_save( $post_id ) {
	if ( ! isset( $_POST['gemr_core_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_seo_nonce'] ) ), 'gemr_core_seo_' . $post_id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is sanitised below.
	$in     = isset( $_POST['gemr_seo'] ) && is_array( $_POST['gemr_seo'] ) ? wp_unslash( $_POST['gemr_seo'] ) : array();
	$values = array(
		'gemr_seo_title'   => sanitize_text_field( (string) ( $in['title'] ?? '' ) ),
		'gemr_seo_desc'    => sanitize_textarea_field( (string) ( $in['desc'] ?? '' ) ),
		'gemr_seo_noindex' => empty( $in['noindex'] ) ? '' : '1',
	);
	foreach ( $values as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}
add_action( 'save_post', 'gemr_core_seo_save' );
