<?php
/**
 * Interactive map of Syria: governorate boundaries, the Euphrates, the sea and ore sites.
 *
 * Data lives in data/geo.json (shapes) and data/ore-points.json (sites), both produced by
 * tools/build-geo.py from the ArcGIS shapefiles; data/ore-meta.json holds the ore names and colours.
 * Replace those files to update the map: no code change is needed.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads one of the JSON files in data/.
 *
 * @param string $name File name without extension.
 * @return array<mixed>
 */
function gemr_core_geo_file( $name ) {
	static $cache = array();
	if ( ! isset( $cache[ $name ] ) ) {
		$cache[ $name ] = array();
		$path           = GEMR_CORE_DIR . 'data/' . sanitize_file_name( $name ) . '.json';
		if ( is_readable( $path ) ) {
			$json = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			if ( is_array( $json ) ) {
				$cache[ $name ] = $json;
			}
		}
	}
	return $cache[ $name ];
}

/**
 * Key that links an ore page to its map sites: the slug of the Arabic page.
 *
 * @param int $post_id Ore post ID.
 */
function gemr_core_ore_key( $post_id ) {
	$post_id = (int) $post_id;
	$origin  = (string) get_post_meta( $post_id, '_gemr_translation_of', true );
	if ( '' !== $origin ) {
		return sanitize_title( $origin );
	}
	$post = get_post( $post_id );
	return $post ? $post->post_name : '';
}

/**
 * URL of the approved rock pattern image for an ore key, or an empty string.
 *
 * @param string $key Ore key.
 */
function gemr_core_rock_image_url( $key ) {
	$key  = sanitize_file_name( (string) $key );
	$meta = gemr_core_ore_meta();
	if ( ! empty( $meta[ $key ]['symbol'] ) ) {
		$src = wp_get_attachment_image_url( (int) $meta[ $key ]['symbol'], 'thumbnail' );
		if ( $src ) {
			return $src;
		}
	}
	if ( '' !== $key && is_readable( GEMR_CORE_DIR . 'assets/rocks/' . $key . '.webp' ) ) {
		return GEMR_CORE_URL . 'assets/rocks/' . $key . '.webp';
	}
	return '';
}

/**
 * Published ore pages by key: array( key => [ id, title, url ] ).
 *
 * @return array<string,array<string,mixed>>
 */
function gemr_core_ore_pages() {
	static $pages = null;
	if ( null === $pages ) {
		$pages = array();
		$posts = get_posts(
			array(
				'post_type'        => 'gemr_ore',
				'post_status'      => 'publish',
				'posts_per_page'   => 200,
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		foreach ( $posts as $post ) {
			$pages[ gemr_core_ore_key( $post->ID ) ] = array(
				'id'    => $post->ID,
				'title' => get_the_title( $post ),
				'url'   => get_permalink( $post ),
			);
		}
	}
	return $pages;
}

/**
 * The governorate term in the current language for a slug of the default language.
 * The map data (shapes, sites, profiles) is keyed by the default-language slug; under WPML the term
 * shown to the visitor is its translation.
 *
 * @param string $base_slug Slug in the default language.
 * @return WP_Term|false
 */
function gemr_core_gov_term( $base_slug ) {
	static $cache = array();
	$lang = gemr_core_lang();
	if ( ! isset( $cache[ $lang ][ $base_slug ] ) ) {
		$default = (string) apply_filters( 'wpml_default_language', null );
		$current = (string) apply_filters( 'wpml_current_language', null );
		$other   = '' !== $default && '' !== $current && $current !== $default;
		global $sitepress;
		$wpml = is_object( $sitepress ) && method_exists( $sitepress, 'switch_lang' );
		if ( $other && $wpml ) {
			$sitepress->switch_lang( $default );
		}
		// The term of the main language (Polylang reads "lang"; WPML follows the switched language).
		$found = get_terms(
			array(
				'taxonomy'   => 'gemr_governorate',
				'slug'       => $base_slug,
				'hide_empty' => false,
				'lang'       => $default,
			)
		);
		if ( $other && $wpml ) {
			$sitepress->switch_lang( $current );
		}
		$term = $found && ! is_wp_error( $found ) ? reset( $found ) : false;
		if ( $term && $other ) {
			$id = (int) apply_filters( 'wpml_object_id', $term->term_id, 'gemr_governorate', true, $current );
			$tr = $id ? get_term( $id, 'gemr_governorate' ) : null;
			if ( $tr instanceof WP_Term ) {
				$term = $tr;
			}
		}
		$cache[ $lang ][ $base_slug ] = $term ? $term : false;
	}
	return $cache[ $lang ][ $base_slug ];
}

/**
 * Loads the map script. Called when a map is drawn, and again by gemr_core_block() when a section
 * that contains a map comes from the cache (the drawing code does not run then).
 */
function gemr_core_geo_enqueue() {
	wp_enqueue_script( 'gemr-core-geomap', GEMR_CORE_URL . 'assets/js/geomap.js', array(), GEMR_CORE_VERSION, true );
}

/**
 * Whether map data is present.
 */
function gemr_core_geo_available() {
	$geo = gemr_core_geo_file( 'geo' );
	return ! empty( $geo['gov'] );
}

/**
 * Renders the map.
 *
 * @param array $args {
 *     ore     string Ore key: show only its sites (single ore page).
 *     gov     string Governorate slug: highlight it and show only its sites (governorate page).
 *     filters bool   Show the ore chips under the map; they work as legend and filter.
 *     variant string "hero" for the compact version on the dark home section.
 *     more_url string Hero only: link of the "open the full map" icon.
 * }
 */
function gemr_core_geo_map( array $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'ore'     => '',
			'gov'     => '',
			'filters'  => true,
			'variant'  => '',
			'more_url' => '',
		)
	);
	$hero = 'hero' === $args['variant'];
	$geo  = gemr_core_geo_file( 'geo' );
	if ( empty( $geo['gov'] ) ) {
		return '';
	}
	$points = gemr_core_ore_points();
	$meta   = gemr_core_ore_meta();
	$pages  = gemr_core_ore_pages();
	$single = sanitize_title( (string) $args['ore'] );
	$only   = sanitize_title( (string) $args['gov'] );
	if ( '' !== $only ) {
		$points = array_values(
			array_filter(
				$points,
				static function ( $p ) use ( $only ) {
					return isset( $p['gov'] ) && $p['gov'] === $only;
				}
			)
		);
	}

	if ( '' !== $single ) {
		$points = array_values(
			array_filter(
				$points,
				static function ( $p ) use ( $single ) {
					return isset( $p['ore'] ) && $p['ore'] === $single;
				}
			)
		);
		if ( ! $points ) {
			return '';
		}
	}
	$active = array();
	$counts = array();
	foreach ( $points as $p ) {
		$active[ $p['gov'] ] = true;
		$counts[ $p['ore'] ] = ( $counts[ $p['ore'] ] ?? 0 ) + 1;
	}
	$name_of = static function ( $key ) use ( $meta, $pages ) {
		if ( isset( $pages[ $key ] ) ) {
			return $pages[ $key ]['title'];
		}
		return isset( $meta[ $key ]['ar'] ) ? (string) $meta[ $key ]['ar'] : $key;
	};
	// Every ore of the guide is listed, including those with no recorded site yet.
	$all = array();
	if ( '' === $single ) {
		foreach ( ( '' !== $only ? array() : array_keys( $meta ) ) as $key ) {
			$all[ $key ] = $counts[ $key ] ?? 0;
		}
		foreach ( $counts as $key => $n ) {
			$all[ $key ] = $n;
		}
		uksort(
			$all,
			static function ( $a, $b ) use ( $name_of ) {
				return strcmp( $name_of( $a ), $name_of( $b ) );
			}
		);
	}

	gemr_core_geo_enqueue();

	$out = '<div class="gemr-geo' . ( $hero ? ' gemr-geo-hero' : '' ) . ( '' !== $only ? ' is-gov' : '' ) . '" data-gemr-geo' . ( '' !== $single ? ' data-single="1"' : '' ) . ( '' !== $only ? ' data-gov-page="' . esc_attr( $only ) . '"' : '' )
		/* translators: {name}: ore name, {n}: number of sites, {m}: number of governorates. Keep the braces. */
		. ' data-l-result="' . esc_attr__( '{name} · {n} موقع في {m} محافظة', 'gemr-core' ) . '" data-l-page="' . esc_attr__( 'صفحة الخام', 'gemr-core' ) . '">';
	if ( $hero ) {
		$out .= '<div class="gemr-geo-stage">'; // The corner tools and the legend panel are placed over the drawing.
	}

	$out .= sprintf( '<svg class="gemr-geo-svg" viewBox="0 0 %d %d" role="group" aria-label="%s">', (int) $geo['w'], (int) $geo['h'], esc_attr__( 'خريطة سورية مع مواقع الخامات', 'gemr-core' ) );
	if ( ! empty( $geo['sea'] ) ) {
		$out .= '<path class="gemr-geo-sea" d="' . esc_attr( $geo['sea'] ) . '"/>';
	}
	$out .= '<g class="gemr-geo-gov">';
	foreach ( $geo['gov'] as $g ) {
		$term = gemr_core_gov_term( $g['slug'] );
		$link = $term ? get_term_link( $term ) : '';
		$cls  = 'gemr-geo-g' . ( isset( $active[ $g['slug'] ] ) ? ' has-sites' : '' ) . ( $only === $g['slug'] ? ' is-current' : '' );
		$name = $term ? $term->name : $g['name'];
		$path = '<path class="' . esc_attr( $cls ) . '" data-gov="' . esc_attr( $g['slug'] ) . '" d="' . esc_attr( $g['d'] ) . '"><title>' . esc_html( $name ) . '</title></path>';
		$out .= ( $link && ! is_wp_error( $link ) ) ? '<a href="' . esc_url( $link ) . '">' . $path . '</a>' : $path;
	}
	$out .= '</g>';
	if ( ! empty( $geo['valley'] ) ) {
		$out .= '<path class="gemr-geo-valley" d="' . esc_attr( $geo['valley'] ) . '"/>';
	}
	$out .= '<g class="gemr-geo-rivers">';
	foreach ( (array) $geo['rivers'] as $d ) {
		$out .= '<path d="' . esc_attr( $d ) . '"/>';
	}
	$out .= '</g>';
	$labels = '<g class="gemr-geo-labels" aria-hidden="true">';
	foreach ( $geo['gov'] as $g ) {
		$term    = gemr_core_gov_term( $g['slug'] );
		$labels .= '<text x="' . esc_attr( $g['cx'] ) . '" y="' . esc_attr( $g['cy'] + 22 ) . '" text-anchor="middle">' . esc_html( $term ? $term->name : $g['name'] ) . '</text>';
	}
	$labels .= '</g>';

	// Each ore is drawn with its approved rock symbol; ores without one use their colour.
	$defs = '';
	$fill = array();
	foreach ( array_keys( $all ? $all : $counts ) as $key ) {
		$img = gemr_core_ore_symbol_url( $key, 22, 22 );
		if ( $img ) {
			$id           = 'gemr-sym-' . $key;
			$defs        .= '<pattern id="' . esc_attr( $id ) . '" patternContentUnits="objectBoundingBox" width="1" height="1"><image href="' . gemr_core_symbol_src( $img ) . '" width="1" height="1" preserveAspectRatio="xMidYMid slice"/></pattern>';
			$fill[ $key ] = 'url(#' . $id . ')';
		} else {
			$fill[ $key ] = (string) ( $meta[ $key ]['color'] ?? '#988561' );
		}
	}
	if ( $defs ) {
		$out .= '<defs>' . $defs . '</defs>';
	}
	// What the popup of a marker says: governorate, type, sites and reserves from the governorate profiles.
	$gov_name = array();
	foreach ( $geo['gov'] as $g ) {
		$term                   = gemr_core_gov_term( $g['slug'] );
		$gov_name[ $g['slug'] ] = $term ? $term->name : $g['name'];
	}
	$class_of = static function ( $key ) use ( $meta, $pages ) {
		$class = isset( $pages[ $key ] ) ? (string) get_post_meta( $pages[ $key ]['id'], 'gemr_ore_class', true ) : '';
		return '' !== $class ? $class : (string) ( $meta[ $key ]['class'] ?? '' );
	};

	$out .= '<g class="gemr-geo-pts">';
	$r    = $hero ? 11.0 : 9.5;
	foreach ( gemr_core_geo_clusters( $points, $r, '' === $single ) as $c ) {
		$moved = hypot( $c['x'] - $c['ax'], $c['y'] - $c['ay'] ) > 2;
		$rows  = array();
		$prof  = gemr_core_gov_profile( $c['gov'] );
		foreach ( (array) ( $prof['rows'] ?? array() ) as $row ) {
			if ( in_array( $c['ore'], (array) ( $row['keys'] ?? array() ), true ) ) {
				$rows[] = array(
					's' => (string) ( $row['site'] ?? '' ),
					'r' => gemr_core_geo_reserve_text( (string) ( $row['reserve'] ?? '' ) ),
				);
			}
		}
		$name = $name_of( $c['ore'] );
		$gov  = (string) ( $gov_name[ $c['gov'] ] ?? '' );
		$out .= '<g class="gemr-geo-pt" tabindex="0" role="button" aria-label="' . esc_attr( $name . __( '، ', 'gemr-core' ) . $gov ) . '" data-ore="' . esc_attr( $c['ore'] ) . '" data-gov="' . esc_attr( $c['gov'] ) . '" data-n="' . (int) $c['n'] . '" data-name="' . esc_attr( $name ) . '" data-govname="' . esc_attr( $gov ) . '" data-class="' . esc_attr( $class_of( $c['ore'] ) ) . '" data-img="' . gemr_core_symbol_src( gemr_core_ore_symbol_url( $c['ore'], 36, 26 ) ) . '" data-color="' . esc_attr( (string) ( $meta[ $c['ore'] ]['color'] ?? '' ) ) . '" data-url="' . esc_url( $pages[ $c['ore'] ]['url'] ?? '' ) . '" data-rows="' . esc_attr( (string) wp_json_encode( $rows ) ) . '">';
		if ( $moved ) {
			$out .= '<line class="gemr-geo-lead" x1="' . round( $c['ax'], 1 ) . '" y1="' . round( $c['ay'], 1 ) . '" x2="' . round( $c['x'], 1 ) . '" y2="' . round( $c['y'], 1 ) . '"/><circle class="gemr-geo-anchor" cx="' . round( $c['ax'], 1 ) . '" cy="' . round( $c['ay'], 1 ) . '" r="2.2"/>';
		}
		$out .= '<circle class="gemr-geo-dot" cx="' . round( $c['x'], 1 ) . '" cy="' . round( $c['y'], 1 ) . '" r="' . $r . '" fill="' . esc_attr( $fill[ $c['ore'] ] ) . '"/>';
		if ( $c['n'] > 1 ) {
			$out .= '<g class="gemr-geo-badge" aria-hidden="true"><circle cx="' . round( $c['x'] + $r * 0.85, 1 ) . '" cy="' . round( $c['y'] - $r * 0.85, 1 ) . '" r="' . ( $r * 0.72 ) . '"/><text x="' . round( $c['x'] + $r * 0.85, 1 ) . '" y="' . round( $c['y'] - $r * 0.85 + $r * 0.3, 1 ) . '" text-anchor="middle" style="font-size:' . round( $r * 0.9, 1 ) . 'px">' . (int) $c['n'] . '</text></g>';
		}
		$out .= '</g>';
	}
	$out .= '</g>' . $labels . '</svg>';

	// The card that opens on a marker (filled by geomap.js).
	$out .= '<div class="gemr-geo-pop" data-gemr-pop hidden data-l-sites="' . esc_attr__( 'المواقع المسجلة', 'gemr-core' ) . '" data-l-unit="' . esc_attr__( 'الكمية', 'gemr-core' ) . '" data-l-more="' . esc_attr__( 'صفحة الخام', 'gemr-core' ) . '"></div>';

	// Legend and filter in one: a chip per ore.
	$chips = '';
	$empty_names = array();
	if ( $args['filters'] && $all ) {
		$chips .= '<div class="gemr-geo-filter' . ( $hero ? ' is-tiles' : '' ) . '" role="group" aria-label="' . esc_attr__( 'دليل الخامات وتصفية الخريطة', 'gemr-core' ) . '">';
		$chips .= '<button type="button" class="gemr-geo-chip gemr-geo-all is-on" data-ore="" aria-pressed="true">' . esc_html__( 'الكل', 'gemr-core' ) . ' <b>' . esc_html( number_format_i18n( count( $points ) ) ) . '</b></button>';
		foreach ( $all as $key => $n ) {
			$img   = gemr_core_ore_symbol_url( $key, 36, 26 );
			$dot   = $img ? '<img src="' . gemr_core_symbol_src( $img ) . '" alt="" width="28" height="20" loading="lazy">' : '<i style="background:' . esc_attr( $fill[ $key ] ) . '"></i>';
			$empty = 0 === $n;
			if ( $empty ) {
				$empty_names[] = $name_of( $key );
				if ( $hero ) {
					continue;
				}
			}
			$label  = $hero ? '<span class="gemr-geo-chip-name">' . esc_html( $name_of( $key ) ) . '</span>' : esc_html( $name_of( $key ) );
			$chips .= '<button type="button" class="gemr-geo-chip' . ( $empty ? ' is-empty' : '' ) . '" data-ore="' . esc_attr( $key ) . '" data-name="' . esc_attr( $name_of( $key ) ) . '" data-n="' . (int) $n . '" data-url="' . esc_url( $pages[ $key ]['url'] ?? '' ) . '" aria-pressed="false"' . ( $hero ? ' title="' . esc_attr( $name_of( $key ) . ' · ' . $n ) . '"' : '' ) . ( $empty ? ' disabled' : '' ) . '>' . $dot . $label . ' <b>' . esc_html( $empty ? '–' : number_format_i18n( $n ) ) . '</b></button>';
		}
		$chips .= '</div>';
	}
	$info = '' !== $chips ? '<p class="gemr-geo-info" data-gemr-info aria-live="polite"></p>' : '';

	if ( $hero ) {
		// Compact version: nothing under the map. Three icons in the empty corner; the legend opens from the first one.
		$tools = '';
		if ( '' !== $chips ) {
			$panel  = wp_unique_id( 'gemr-geo-panel-' );
			$tip    = __( 'تصفية حسب الخام', 'gemr-core' );
			$tools .= '<button type="button" class="gemr-geo-tool" data-gemr-panel-toggle aria-expanded="false" aria-controls="' . esc_attr( $panel ) . '" aria-label="' . esc_attr( $tip ) . '" data-tip="' . esc_attr( $tip ) . '" data-tip-base="' . esc_attr( $tip ) . '">' . gemr_core_icon( 'filter', 20 ) . '</button>';
			$out   .= '<div class="gemr-geo-panel" id="' . esc_attr( $panel ) . '" hidden>' . $chips . '<p class="gemr-geo-hint" data-gemr-preview></p></div>';
		}
		if ( $empty_names ) {
			$tip    = __( 'قيد الاستكشاف أو بلا مواقع مسجلة:', 'gemr-core' ) . ' ' . implode( __( '، ', 'gemr-core' ), $empty_names );
			$tools .= '<button type="button" class="gemr-geo-tool" data-gemr-tip-toggle aria-label="' . esc_attr( $tip ) . '" data-tip="' . esc_attr( $tip ) . '">' . gemr_core_icon( 'info', 20 ) . '</button>';
		}
		// Full screen: the map opens over the page with a side panel for the selected ore or governorate.
		// Without scripts the icon is a plain link to the map page.
		$tip    = __( 'عرض الخريطة بملء الشاشة', 'gemr-core' );
		$more   = (string) $args['more_url'];
		$tools .= ( '' !== $more ? '<a href="' . esc_url( $more ) . '"' : '<button type="button"' ) . ' class="gemr-geo-tool" data-gemr-full aria-label="' . esc_attr( $tip ) . '" data-tip="' . esc_attr( $tip ) . '">' . gemr_core_icon( 'expand', 20 ) . ( '' !== $more ? '</a>' : '</button>' );
		$out   .= gemr_core_geo_full_data( $geo, $empty_names );
		// Under the map, off the points: what the points are, and the three tools.
		$sum = sprintf(
			/* translators: 1: number of sites on the map, 2: number of ores. */
			__( 'المواقع المسجّلة: %1$s، الخامات: %2$s', 'gemr-core' ),
			'<bdi>' . esc_html( number_format_i18n( count( $points ) ) ) . '</bdi>',
			'<bdi>' . esc_html( number_format_i18n( count( array_filter( $all ) ) ) ) . '</bdi>'
		);
		$bar = '<div class="gemr-geo-bar"><p class="gemr-geo-sum">' . $sum . '</p>' . ( '' !== $tools ? '<div class="gemr-geo-tools">' . $tools . '</div>' : '' ) . '</div>';
		// The line under the bar appears only while one ore is selected.
		return $out . '</div>' . $bar . $info . '</div>';
	}
	$out .= $chips . $info;
	$out .= '<p class="gemr-note">' . esc_html__( 'تمثّل النقاط مواقع الخامات المسجّلة لدى المؤسسة. مرّر المؤشر على الرمز أو اضغطه لعرض بياناته. الحدود لأغراض العرض.', 'gemr-core' ) . '</p></div>';
	return $out;
}

/**
 * Reserve text for the popup: a bare leading figure is in million tonnes, so the unit is added after it.
 *
 * @param string $text Reserve cell as stored in governorates.json.
 */
function gemr_core_geo_reserve_text( $text ) {
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( preg_match( '/^([\d.,]+(?:\s*\+\s*[\d.,]+)*)(?:\s+(.*))?$/u', $text, $m ) ) {
		$rest = (string) ( $m[2] ?? '' );
		if ( ! preg_match( '/^(مليون|مليار|ألف|إلى|%|million|billion|thousand|to\b)/ui', $rest ) ) {
			return trim( $m[1] . ' ' . __( 'مليون طن', 'gemr-core' ) . ' ' . $rest );
		}
	}
	return $text;
}

/**
 * Profile of a governorate (headline, tagline, ores, reserves, opportunity ideas) from data/governorates.json.
 *
 * @param string $slug Governorate term slug.
 * @return array<string,mixed>
 */
function gemr_core_gov_profile( $slug ) {
	static $cache = array();
	$slug = (string) $slug;
	$ck   = gemr_core_lang() . '|' . $slug;
	if ( ! isset( $cache[ $ck ] ) ) {
		$all     = gemr_core_geo_file( 'governorates' );
		$profile = isset( $all[ $slug ] ) && is_array( $all[ $slug ] ) ? $all[ $slug ] : array();
		// Edited in the dashboard (Governorates > Edit): stored with the term and used instead of the bundled file.
		// Under WPML each language edits its own term; a language without its own data shows the default language's.
		$term = '' !== $slug ? gemr_core_gov_term( $slug ) : false;
		if ( $term ) {
			$saved   = get_term_meta( $term->term_id, '_gemr_gov_profile', true );
			$default = apply_filters( 'wpml_default_language', null );
			if ( ! is_array( $saved ) && $default ) {
				$base_id = (int) apply_filters( 'wpml_object_id', $term->term_id, 'gemr_governorate', true, $default );
				if ( $base_id && $base_id !== (int) $term->term_id ) {
					$saved = get_term_meta( $base_id, '_gemr_gov_profile', true );
				}
			}
			if ( is_array( $saved ) ) {
				$profile = $saved;
			}
		}
		$cache[ $ck ] = $profile;
	}
	return $cache[ $ck ];
}

/**
 * Ore sites of the map: the list saved in the dashboard (Ores > Map data), otherwise the bundled file.
 *
 * @return array<int,array<string,mixed>>
 */
function gemr_core_ore_points() {
	$saved = get_option( 'gemr_core_ore_points', null );
	return is_array( $saved ) ? $saved : gemr_core_geo_file( 'ore-points' );
}

/**
 * Ore names, types, colours and symbols for the map: saved in the dashboard, otherwise the bundled file.
 *
 * @return array<string,array<string,mixed>>
 */
function gemr_core_ore_meta() {
	$saved = get_option( 'gemr_core_ore_meta', null );
	$meta  = is_array( $saved ) && $saved ? $saved : gemr_core_geo_file( 'ore-meta' );
	return (array) apply_filters( 'gemr_core_ore_meta', $meta ); // Names and kinds in the language of the page.
}

/**
 * Places a site given as latitude/longitude on the map drawing (WGS84 -> UTM zone of geo.json -> viewBox).
 *
 * @param float $lat Latitude in decimal degrees.
 * @param float $lon Longitude in decimal degrees.
 * @return array{0:float,1:float}|null x and y, or null when the map has no projection data.
 */
function gemr_core_geo_project( $lat, $lon ) {
	$geo = gemr_core_geo_file( 'geo' );
	if ( empty( $geo['proj']['scale'] ) ) {
		return null;
	}
	$proj = $geo['proj'];
	$a    = 6378137.0;
	$f    = 1 / 298.257223563;
	$e2   = $f * ( 2 - $f );
	$ep2  = $e2 / ( 1 - $e2 );
	$k0   = 0.9996;
	$phi  = deg2rad( (float) $lat );
	$lam0 = deg2rad( ( (int) $proj['zone'] - 1 ) * 6 - 180 + 3 );
	$n    = $a / sqrt( 1 - $e2 * sin( $phi ) ** 2 );
	$t    = tan( $phi ) ** 2;
	$c    = $ep2 * cos( $phi ) ** 2;
	$aa   = ( deg2rad( (float) $lon ) - $lam0 ) * cos( $phi );
	$m    = $a * (
		( 1 - $e2 / 4 - 3 * $e2 ** 2 / 64 - 5 * $e2 ** 3 / 256 ) * $phi
		- ( 3 * $e2 / 8 + 3 * $e2 ** 2 / 32 + 45 * $e2 ** 3 / 1024 ) * sin( 2 * $phi )
		+ ( 15 * $e2 ** 2 / 256 + 45 * $e2 ** 3 / 1024 ) * sin( 4 * $phi )
		- ( 35 * $e2 ** 3 / 3072 ) * sin( 6 * $phi )
	);
	$east  = $k0 * $n * ( $aa + ( 1 - $t + $c ) * $aa ** 3 / 6 + ( 5 - 18 * $t + $t ** 2 + 72 * $c - 58 * $ep2 ) * $aa ** 5 / 120 ) + 500000;
	$north = $k0 * ( $m + $n * tan( $phi ) * ( $aa ** 2 / 2 + ( 5 - $t + 9 * $c + 4 * $c ** 2 ) * $aa ** 4 / 24 + ( 61 - 58 * $t + $t ** 2 + 600 * $c - 330 * $ep2 ) * $aa ** 6 / 720 ) );
	return array(
		round( ( $east - (float) $proj['minx'] ) * (float) $proj['scale'], 1 ),
		round( ( (float) $proj['maxy'] - $north ) * (float) $proj['scale'], 1 ),
	);
}

/**
 * Groups sites of the same ore in the same governorate into one marker with a count, then spreads
 * the markers so that none overlap. The true location stays as a small anchor joined by a thin line.
 *
 * @param array<int,array<string,mixed>> $points  Sites (ore, gov, x, y).
 * @param float                          $radius  Marker radius in viewBox units.
 * @param bool                           $cluster False keeps every site as its own marker.
 * @return array<int,array<string,mixed>> Markers: ore, gov, n, ax, ay (true), x, y (drawn).
 */
function gemr_core_geo_clusters( array $points, $radius, $cluster = true ) {
	$groups = array();
	foreach ( $points as $i => $p ) {
		$k = $cluster ? $p['ore'] . '|' . $p['gov'] : (string) $i;
		if ( ! isset( $groups[ $k ] ) ) {
			$groups[ $k ] = array( 'ore' => $p['ore'], 'gov' => $p['gov'], 'n' => 0, 'sx' => 0.0, 'sy' => 0.0 );
		}
		++$groups[ $k ]['n'];
		$groups[ $k ]['sx'] += (float) $p['x'];
		$groups[ $k ]['sy'] += (float) $p['y'];
	}
	ksort( $groups );
	$m = array();
	foreach ( $groups as $g ) {
		$x   = $g['sx'] / $g['n'];
		$y   = $g['sy'] / $g['n'];
		$m[] = array( 'ore' => $g['ore'], 'gov' => $g['gov'], 'n' => $g['n'], 'ax' => $x, 'ay' => $y, 'x' => $x, 'y' => $y );
	}
	$gap = $radius * 2 + 1.5;
	$max = $radius * 4.5;
	$cnt = count( $m );
	for ( $it = 0; $it < 120; $it++ ) {
		$moved = false;
		for ( $i = 0; $i < $cnt; $i++ ) {
			for ( $j = $i + 1; $j < $cnt; $j++ ) {
				$dx = $m[ $j ]['x'] - $m[ $i ]['x'];
				$dy = $m[ $j ]['y'] - $m[ $i ]['y'];
				$d  = hypot( $dx, $dy );
				if ( $d >= $gap ) {
					continue;
				}
				if ( $d < 0.01 ) { // Same spot: separate along a fixed angle per pair.
					$a  = ( $i * 2.399 + $j * 0.7 );
					$dx = cos( $a );
					$dy = sin( $a );
					$d  = 1.0;
				}
				$push = ( $gap - $d ) / 2;
				$ux   = $dx / $d;
				$uy   = $dy / $d;
				$m[ $i ]['x'] -= $ux * $push;
				$m[ $i ]['y'] -= $uy * $push;
				$m[ $j ]['x'] += $ux * $push;
				$m[ $j ]['y'] += $uy * $push;
				$moved = true;
			}
		}
		// Pull each marker back toward its true location, never farther than $max.
		for ( $i = 0; $i < $cnt; $i++ ) {
			$dx = $m[ $i ]['x'] - $m[ $i ]['ax'];
			$dy = $m[ $i ]['y'] - $m[ $i ]['ay'];
			$d  = hypot( $dx, $dy );
			if ( $d > $max ) {
				$m[ $i ]['x'] = $m[ $i ]['ax'] + $dx / $d * $max;
				$m[ $i ]['y'] = $m[ $i ]['ay'] + $dy / $d * $max;
			} elseif ( $d > 0 ) {
				$m[ $i ]['x'] -= $dx * 0.03;
				$m[ $i ]['y'] -= $dy * 0.03;
			}
		}
		if ( ! $moved ) {
			break;
		}
	}
	return $m;
}

/**
 * Data for the full-screen view of the map: labels and the governorate profiles, as a JSON block
 * that geomap.js reads (it is data, not a script, so the content security policy does not affect it).
 *
 * @param array<string,mixed> $geo         Map shapes.
 * @param array<int,string>   $empty_names Ores without recorded sites.
 */
function gemr_core_geo_full_data( array $geo, array $empty_names ) {
	$govs = array();
	foreach ( (array) $geo['gov'] as $g ) {
		$term = gemr_core_gov_term( $g['slug'] );
		$link = $term ? get_term_link( $term ) : '';
		$p    = gemr_core_gov_profile( $g['slug'] );
		$rows = array();
		foreach ( (array) ( $p['rows'] ?? array() ) as $row ) {
			$rows[] = array(
				'ore'     => (string) ( $row['ore'] ?? '' ),
				'site'    => (string) ( $row['site'] ?? '' ),
				'reserve' => (string) ( $row['reserve'] ?? '' ),
			);
		}
		$govs[ $g['slug'] ] = array(
			'name'     => $term ? $term->name : $g['name'],
			'url'      => ( $link && ! is_wp_error( $link ) ) ? $link : '',
			'headline' => (string) ( $p['headline'] ?? '' ),
			'text'     => (string) ( $p['headline_text'] ?? '' ),
			'tagline'  => (string) ( $p['tagline'] ?? '' ),
			'priority' => (string) ( $p['priority'] ?? '' ),
			'rows'     => $rows,
		);
	}
	$data = array(
		'govs'    => $govs,
		'pending' => $empty_names ? __( 'قيد الاستكشاف أو بلا مواقع مسجلة:', 'gemr-core' ) . ' ' . implode( __( '، ', 'gemr-core' ), $empty_names ) : '',
		'l'       => array(
			'title'    => __( 'خريطة الثروات المعدنية', 'gemr-core' ),
			'close'    => __( 'إغلاق', 'gemr-core' ),
			'hint'     => __( 'اختر خاماً أو محافظة من الخريطة أو من القائمة لعرض بياناتها.', 'gemr-core' ),
			'ores'     => __( 'الخامات', 'gemr-core' ),
			'govs'     => __( 'المحافظات', 'gemr-core' ),
			'back'     => __( 'كل الخريطة', 'gemr-core' ),
			'orePage'  => __( 'صفحة الخام', 'gemr-core' ),
			'govPage'  => __( 'صفحة المحافظة', 'gemr-core' ),
			'sites'    => __( 'المواقع المسجلة', 'gemr-core' ),
			/* translators: {n}: number of sites, {m}: number of governorates. Keep the braces. */
			'count'    => __( '{n} موقع في {m} محافظة', 'gemr-core' ),
			/* translators: {n}: number of sites. Keep the braces. */
			'nSites'   => __( '{n} موقع', 'gemr-core' ),
			'govOres'  => __( 'خامات المحافظة', 'gemr-core' ),
			'reserves' => __( 'المواقع والاحتياطيات', 'gemr-core' ),
			'ore'      => __( 'الخام', 'gemr-core' ),
			'site'     => __( 'الموقع', 'gemr-core' ),
			'reserve'  => __( 'الاحتياطي (مليون طن)', 'gemr-core' ),
			'qty'      => __( 'الكمية', 'gemr-core' ),
			'where'    => __( 'أين يوجد', 'gemr-core' ),
			/* translators: {name}: ore name. Keep the braces. */
			'allOre'   => __( 'كل مواقع {name}', 'gemr-core' ),
			/* translators: {name}: governorate name. Keep the braces. */
			'allGov'   => __( 'كل خامات {name}', 'gemr-core' ),
			'none'     => __( 'لا مواقع مسجلة على الخريطة لهذه المحافظة.', 'gemr-core' ),
		),
	);
	return '<script type="application/json" data-gemr-full-data>' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
}
