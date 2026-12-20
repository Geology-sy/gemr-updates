<?php
/**
 * Data helpers shared by blocks and theme templates.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tender status: manual override, else derived from the closing date.
 *
 * @param int $post_id Tender id.
 * @return array{key:string,label:string}
 */
function gemr_core_tender_status( $post_id ) {
	$manual  = (string) gemr_core_get( $post_id, 'gemr_status_manual' );
	$options = gemr_core_fields()['gemr_tender']['gemr_status_manual']['options'] ?? array();
	if ( '' !== $manual && isset( $options[ $manual ] ) ) { // Names come from Settings > Lists.
		return array(
			'key'   => $manual,
			'label' => $options[ $manual ],
		);
	}
	$close = (string) gemr_core_get( $post_id, 'gemr_close_date' );
	if ( '' === $close ) {
		return array( 'key' => '', 'label' => '' );
	}
	if ( $close < gemr_core_today() ) {
		return array( 'key' => 'closed', 'label' => __( 'مغلقة', 'gemr-core' ) );
	}
	return array( 'key' => 'open', 'label' => __( 'مفتوحة', 'gemr-core' ) );
}

/**
 * «يُغلق اليوم» / «يُغلق بعد 3 أيام» beside an open tender (weekly check of 20 December 2026). Empty for a
 * tender with a manual status, no closing date, or a date already passed. Printed hidden: a small script
 * counts the days in the visitor's browser (in the site's time zone), so pages kept in the page cache do
 * not show yesterday's count. Shown from 14 days before the closing date.
 *
 * @param int $post_id Tender id.
 */
function gemr_core_tender_closing_badge( $post_id ) {
	$state = gemr_core_tender_status( $post_id );
	$close = (string) gemr_core_get( $post_id, 'gemr_close_date' );
	if ( 'open' !== $state['key'] || '' !== (string) gemr_core_get( $post_id, 'gemr_status_manual' ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $close ) ) {
		return '';
	}
	$GLOBALS['gemr_core_closing_used'] = true;
	return '<span class="gemr-closing" data-close="' . esc_attr( $close ) . '" hidden></span>';
}

/**
 * The script of the closing badges, once, only on pages that show one. Its phrases are edited in
 * Site settings > Interface phrases, per language.
 */
function gemr_core_tender_closing_script() {
	if ( empty( $GLOBALS['gemr_core_closing_used'] ) ) {
		return;
	}
	$data = array(
		'tz' => wp_timezone_string(),
		'max' => 14,
		/* translators: closing badge of a tender. */
		't0' => __( 'يُغلق اليوم', 'gemr-core' ),
		't1' => __( 'يُغلق غداً', 'gemr-core' ),
		't2' => __( 'يُغلق بعد يومين', 'gemr-core' ),
		/* translators: %d: number of days, 3 to 10. */
		'tn' => __( 'يُغلق بعد %d أيام', 'gemr-core' ),
		/* translators: %d: number of days, 11 or more. */
		'tm' => __( 'يُغلق بعد %d يوماً', 'gemr-core' ),
	);
	?>
<script>
(function(d){var c=document.querySelectorAll('.gemr-closing[data-close]');if(!c.length)return;var t;
try{t=new Intl.DateTimeFormat('en-CA',{timeZone:d.tz,year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());}catch(e){t=new Date().toISOString().slice(0,10);}
var p=function(s){s=s.split('-');return Date.UTC(+s[0],+s[1]-1,+s[2]);},now=p(t);
c.forEach(function(el){var n=Math.round((p(el.getAttribute('data-close'))-now)/864e5);if(isNaN(n)||n<0||n>d.max)return;
el.textContent=n===0?d.t0:n===1?d.t1:n===2?d.t2:(n<=10?d.tn:d.tm).replace('%d',n);el.classList.add(n<=2?'is-urgent':'is-soon');el.hidden=false;});
})(<?php echo wp_json_encode( $data ); ?>);
</script>
	<?php
}
add_action( 'wp_footer', 'gemr_core_tender_closing_script', 30 );

/**
 * Meta query that keeps notices whose display period has not ended.
 */
function gemr_core_active_notice_meta_query() {
	return array(
		'relation' => 'OR',
		array(
			'key'     => 'gemr_expire_date',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => 'gemr_expire_date',
			'value'   => gemr_core_today(),
			'compare' => '>=',
			'type'    => 'DATE',
		),
	);
}

/**
 * News archive filters from the query string: gov, ore, unit (term slugs) and y (year).
 *
 * @param WP_Query $query Query.
 */
function gemr_core_news_filters( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	$opps = $query->is_post_type_archive( 'gemr_opportunity' );
	if ( ! ( $opps || $query->is_home() || $query->is_category() ) ) {
		return;
	}
	if ( $opps ) { // Opportunities also by type and status, a full page of cards at a time.
		$query->set( 'posts_per_page', 24 );
		$meta = array();
		foreach ( array( 'type' => 'gemr_opp_type', 'status' => 'gemr_status' ) as $param => $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only filter.
			$value = isset( $_GET[ $param ] ) ? sanitize_key( wp_unslash( $_GET[ $param ] ) ) : '';
			if ( '' !== $value ) {
				$meta[] = array(
					'key'   => $key,
					'value' => $value,
				);
			}
		}
		if ( $meta ) {
			$query->set( 'meta_query', $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a few hundred items.
		}
	}
	$map       = array(
		'gov'  => 'gemr_governorate',
		'ore'  => 'gemr_ore_term',
		'unit' => 'gemr_unit_term',
	);
	$tax_query = (array) $query->get( 'tax_query' );
	foreach ( $map as $param => $tax ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only filter.
		$slug = isset( $_GET[ $param ] ) ? sanitize_title( wp_unslash( $_GET[ $param ] ) ) : '';
		if ( '' !== $slug && term_exists( $slug, $tax ) ) {
			$tax_query[] = array(
				'taxonomy' => $tax,
				'field'    => 'slug',
				'terms'    => $slug,
			);
		}
	}
	if ( $tax_query ) {
		$query->set( 'tax_query', $tax_query );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only filter.
	$year = isset( $_GET['y'] ) ? absint( wp_unslash( $_GET['y'] ) ) : 0;
	if ( $year >= 1977 && $year <= (int) wp_date( 'Y' ) + 1 ) {
		$query->set( 'year', $year );
	}
}
add_action( 'pre_get_posts', 'gemr_core_news_filters' );

/**
 * Slug of a term in the site's default language (stable key for the governorate map under WPML).
 *
 * @param WP_Term $term Term.
 */
function gemr_core_term_base_slug( $term ) {
	$default = apply_filters( 'wpml_default_language', null );
	if ( $default ) {
		$base_id = (int) apply_filters( 'wpml_object_id', $term->term_id, $term->taxonomy, true, $default );
		if ( $base_id && $base_id !== (int) $term->term_id ) {
			global $sitepress;
			$wpml = is_object( $sitepress ) && method_exists( $sitepress, 'switch_lang' );
			if ( $wpml ) {
				$current = apply_filters( 'wpml_current_language', null );
				$sitepress->switch_lang( $default );
			}
			$base = get_term( $base_id, $term->taxonomy ); // Polylang returns any language's term by id.
			if ( $wpml ) {
				$sitepress->switch_lang( $current );
			}
			if ( $base && ! is_wp_error( $base ) ) {
				return $base->slug;
			}
		}
	}
	return $term->slug;
}

/**
 * Inline SVG pattern definitions for rock symbols. Printed once per page by the theme.
 */
function gemr_core_symbol_defs() {
	$dark  = 'stroke="#002623" stroke-opacity="0.5" stroke-width="1" fill="none"';
	$light = 'stroke="#edebe0" stroke-opacity="0.6" stroke-width="1" fill="none"';
	$defs  = '';
	$paths = array(
		'brick' => array( 24, 12, 'M0 0.5H24 M0 6.5H24 M6 0.5V6.5 M18 6.5V12' ),
		'dash'  => array( 18, 8, 'M1 2H9 M10 6H18' ),
		'plus'  => array( 14, 14, 'M4 2V6 M2 4H6 M11 9V13 M9 11H13' ),
		'diag'  => array( 8, 8, 'M-2 2L2 -2 M0 8L8 0 M6 10L10 6' ),
		'v'     => array( 16, 14, 'M3 3L5 7L7 3 M11 9L13 13L15 9' ),
		'tri'   => array( 16, 14, 'M2 6L4.5 2L7 6Z M9 12L11.5 8L14 12Z' ),
	);
	foreach ( $paths as $name => $p ) {
		$defs .= sprintf( '<pattern id="gemr-p-%1$s" width="%2$d" height="%3$d" patternUnits="userSpaceOnUse"><path d="%4$s" %5$s/></pattern>', $name, $p[0], $p[1], $p[2], $dark );
		$defs .= sprintf( '<pattern id="gemr-p-%1$s-l" width="%2$d" height="%3$d" patternUnits="userSpaceOnUse"><path d="%4$s" %5$s/></pattern>', $name, $p[0], $p[1], $p[2], $light );
	}
	$defs .= '<pattern id="gemr-p-dots" width="10" height="10" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="#002623" fill-opacity="0.55"/><circle cx="7" cy="7" r="1" fill="#002623" fill-opacity="0.55"/></pattern>';
	$defs .= '<pattern id="gemr-p-dots-l" width="10" height="10" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="#edebe0" fill-opacity="0.6"/><circle cx="7" cy="7" r="1" fill="#edebe0" fill-opacity="0.6"/></pattern>';
	return '<svg class="gemr-defs" width="0" height="0" aria-hidden="true" focusable="false"><defs>' . $defs . '</defs></svg>';
}

/**
 * Faceted "rock sample" SVG for an ore: colour and lithology pattern come from its fields.
 *
 * @param int $post_id Ore id (0 draws an empty outline).
 * @param int $width   Pixel width.
 */
function gemr_core_rock_svg( $post_id, $width = 60 ) {
	$shapes = array(
		array( '8,20 24,4 46,6 60,24 52,46 28,52 10,42', 'M24 4L30 26L60 24 M30 26L28 52 M30 26L8 20' ),
		array( '6,28 18,8 40,4 58,16 60,38 42,52 16,48', 'M18 8L34 24L58 16 M34 24L42 52 M34 24L6 28' ),
		array( '10,14 34,4 56,14 60,34 44,50 20,52 4,36', 'M34 4L28 28L60 34 M28 28L20 52 M28 28L10 14' ),
		array( '4,24 20,6 44,8 60,26 50,48 26,52 8,44', 'M44 8L32 28L50 48 M32 28L8 44 M32 28L20 6' ),
	);
	$post_id = (int) $post_id;
	$shape   = $shapes[ $post_id % 4 ];
	$key     = gemr_core_ore_key( $post_id );
	$w       = max( 24, (int) $width );
	$k       = max( 1, $w / 80 ); // Big pictures get a larger pattern area, so the tiles keep a readable size.
	$image   = function_exists( 'gemr_core_ore_symbol_url' ) ? gemr_core_ore_symbol_url( $key, (int) round( 64 * $k ), (int) round( 56 * $k ) ) : '';
	if ( '' !== $image ) {
		static $uid = 0;
		++$uid;
		$pattern = 0 === strpos( $image, 'data:' );
		return sprintf(
			'<svg class="gemr-rock%6$s" width="%1$d" height="%2$d" viewBox="0 0 64 56" aria-hidden="true" focusable="false"><defs><pattern id="gemr-rk%3$d" patternUnits="userSpaceOnUse" width="64" height="56"><image href="%4$s" width="64" height="56" preserveAspectRatio="xMidYMid slice"/></pattern></defs><polygon points="%5$s" fill="url(#gemr-rk%3$d)"/><polygon points="%5$s" fill="none" stroke="#002623" stroke-opacity="0.6" stroke-width="1"/></svg>',
			$w,
			(int) round( $w * 56 / 64 ),
			$uid,
			gemr_core_symbol_src( $image ),
			esc_attr( $shape[0] ),
			$pattern ? ' is-pattern' : ''
		);
	}
	$colors  = gemr_core_sample_colors();
	$color   = (string) gemr_core_get( $post_id, 'gemr_color' );
	$symbol  = (string) gemr_core_get( $post_id, 'gemr_symbol' );
	$width   = max( 24, (int) $width );
	$height  = (int) round( $width * 56 / 64 );

	if ( ! isset( $colors[ $color ] ) ) {
		return sprintf(
			'<svg class="gemr-rock" width="%1$d" height="%2$d" viewBox="0 0 64 56" aria-hidden="true" focusable="false"><polygon points="%3$s" fill="none" stroke="#988561" stroke-width="1.2" stroke-dasharray="4 3"/></svg>',
			$width,
			$height,
			esc_attr( $shape[0] )
		);
	}
	$is_dark = $colors[ $color ][2];
	$line    = $is_dark ? '#edebe0' : '#002623';
	$out     = sprintf( '<svg class="gemr-rock" width="%1$d" height="%2$d" viewBox="0 0 64 56" aria-hidden="true" focusable="false">', $width, $height );
	$out    .= sprintf( '<polygon points="%s" fill="%s"/>', esc_attr( $shape[0] ), esc_attr( $colors[ $color ][1] ) );
	if ( '' !== $symbol && isset( gemr_core_symbols()[ $symbol ] ) ) {
		$out .= sprintf( '<polygon points="%s" fill="url(#gemr-p-%s%s)"/>', esc_attr( $shape[0] ), esc_attr( $symbol ), $is_dark ? '-l' : '' );
	}
	$out .= sprintf( '<path d="%s" fill="none" stroke="%s" stroke-opacity="0.45" stroke-width="1"/>', esc_attr( $shape[1] ), $line );
	if ( ! $is_dark ) {
		$out .= sprintf( '<polygon points="%s" fill="none" stroke="#002623" stroke-opacity="0.6" stroke-width="1"/>', esc_attr( $shape[0] ) );
	}
	return $out . '</svg>';
}

/**
 * Tokens allowed as a "number" value: replaced by a live count.
 *
 * @param string $value Raw value, possibly a token such as %ores%.
 */
function gemr_core_number_token( $value ) {
	$value = trim( (string) $value );
	$count = 'gemr_core_count_published'; // In the language of the page.
	switch ( $value ) {
		case '%ores%':
			$n = $count( 'gemr_ore' );
			break;
		case '%laws%':
			$n = $count( 'gemr_law' );
			break;
		case '%publications%':
			$n = $count( 'gemr_publication' );
			break;
		case '%opportunities%':
			$n = $count( 'gemr_opportunity' );
			break;
		case '%branches%':
			$n = count(
				get_posts(
					array(
						'post_type'      => 'gemr_unit',
						'post_status'    => 'publish',
						'meta_key'       => 'gemr_unit_kind',
						'meta_value'     => 'branch',
						'fields'         => 'ids',
						'posts_per_page' => 200,
						'no_found_rows'  => true,
					)
				)
			);
			break;
		default:
			return $value;
	}
	return $n > 0 ? number_format_i18n( $n ) : '';
}

/**
 * Linked items "mentioned in" a post: ores and units resolved from the linking taxonomies, plus governorates.
 *
 * @param int $post_id Post id.
 * @return array{ores:int[],units:int[],governorates:WP_Term[]}
 */
function gemr_core_mentions( $post_id ) {
	$out = array(
		'ores'         => array(),
		'units'        => array(),
		'governorates' => array(),
	);
	foreach ( array( 'gemr_ore_term' => 'ores', 'gemr_unit_term' => 'units' ) as $tax => $bucket ) {
		$terms = get_the_terms( $post_id, $tax );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$linked = gemr_core_post_of_term( $term->term_id );
				if ( $linked ) {
					$out[ $bucket ][] = $linked;
				}
			}
		}
	}
	$govs = get_the_terms( $post_id, 'gemr_governorate' );
	if ( $govs && ! is_wp_error( $govs ) ) {
		$out['governorates'] = $govs;
	}
	return $out;
}

/**
 * Posts of any type tagged with the linking term of an ore or unit.
 *
 * @param int    $source_id Ore or unit id.
 * @param string $post_type Post type to fetch.
 * @param int    $count     Max items.
 * @return WP_Post[]
 */
function gemr_core_related( $source_id, $post_type, $count = 3 ) {
	$map     = gemr_core_sync_map();
	$type    = get_post_type( $source_id );
	$term_id = gemr_core_term_of_post( $source_id );
	if ( ! isset( $map[ $type ] ) || ! $term_id ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'        => $post_type,
			'post_status'      => 'publish',
			'posts_per_page'   => max( 1, (int) $count ),
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'tax_query'        => array(
				array(
					'taxonomy' => $map[ $type ],
					'field'    => 'term_id',
					'terms'    => $term_id,
				),
			),
		)
	);
}

/**
 * Decorative strata band: stacked geological layers in identity colours with lithology hatches.
 *
 * @param string $size 'lg' (below the hero) or 'sm'.
 */
function gemr_core_strata( $size = 'sm' ) {
	if ( 'lg' === $size ) {
		return '<svg class="gemr-strata" width="100%" height="64" aria-hidden="true" focusable="false">'
			. '<rect width="100%" height="10" fill="#054239"/>'
			. '<rect y="10" width="100%" height="16" fill="#428177"/><rect y="10" width="100%" height="16" fill="url(#gemr-p-brick)"/>'
			. '<rect y="26" width="100%" height="6" fill="#002623"/>'
			. '<rect y="32" width="100%" height="14" fill="#b9a779"/><rect y="32" width="100%" height="14" fill="url(#gemr-p-dots)"/>'
			. '<rect y="46" width="100%" height="8" fill="#988561"/><rect y="46" width="100%" height="8" fill="url(#gemr-p-dash)"/>'
			. '<rect y="54" width="100%" height="10" fill="#6b1f2a"/></svg>';
	}
	return '<svg class="gemr-strata" width="100%" height="20" aria-hidden="true" focusable="false">'
		. '<rect width="100%" height="6" fill="#428177"/>'
		. '<rect y="6" width="100%" height="8" fill="#b9a779"/><rect y="6" width="100%" height="8" fill="url(#gemr-p-dots)"/>'
		. '<rect y="14" width="100%" height="6" fill="#6b1f2a"/></svg>';
}

/**
 * Schematic governorate map: 14 tiles placed geographically (west to east, north to south).
 * Pure HTML and CSS, no script and no external map service. Replaceable through the
 * 'gemr_core_map_html' filter once an official boundary drawing is available.
 *
 * @param array $args { highlight: int[] term ids to emphasise, counts: bool show ore counts }.
 */
function gemr_core_tile_map( array $args = array() ) {
	$args  = wp_parse_args(
		$args,
		array(
			'highlight' => array(),
			'counts'    => true,
		)
	);
	$tiles = gemr_core_governorate_tiles();
	$terms = get_terms(
		array(
			'taxonomy'   => 'gemr_governorate',
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}
	$highlight = array_map( 'intval', (array) $args['highlight'] );
	$out       = '';
	foreach ( $terms as $term ) {
		$slug = gemr_core_term_base_slug( $term );
		if ( ! isset( $tiles[ $slug ] ) ) {
			continue;
		}
		$count = 0;
		if ( $args['counts'] ) {
			$count = count(
				get_posts(
					array(
						'post_type'        => 'gemr_ore',
						'post_status'      => 'publish',
						'fields'           => 'ids',
						'posts_per_page'   => 100,
						'no_found_rows'    => true,
						'suppress_filters' => false,
						'tax_query'        => array(
							array(
								'taxonomy' => 'gemr_governorate',
								'field'    => 'term_id',
								'terms'    => $term->term_id,
							),
						),
					)
				)
			);
		}
		$classes = array( 'gemr-map-tile', 'c' . $tiles[ $slug ][0], 'r' . $tiles[ $slug ][1] );
		if ( $highlight ) {
			$classes[] = in_array( (int) $term->term_id, $highlight, true ) ? 'is-on' : 'is-off';
		} elseif ( $count > 0 ) {
			$classes[] = 'has-ores';
		}
		$link = get_term_link( $term );
		$meta = '';
		if ( $args['counts'] && $count > 0 ) {
			/* translators: %s: number of ores. */
			$meta = '<span class="gemr-map-count">' . esc_html( sprintf( _n( '%s خام', '%s خامات', $count, 'gemr-core' ), number_format_i18n( $count ) ) ) . '</span>';
		}
		$out .= sprintf(
			'<a class="%s" href="%s" dir="auto"><span class="gemr-map-name">%s</span>%s</a>',
			esc_attr( implode( ' ', $classes ) ),
			esc_url( is_wp_error( $link ) ? '#' : $link ),
			esc_html( $term->name ),
			$meta
		);
	}
	if ( '' === $out ) {
		return '';
	}
	$html = '<div class="gemr-map" dir="ltr">' . $out . '</div>';

	/**
	 * Filter the governorate map HTML (e.g. to swap in an official SVG).
	 *
	 * @param string $html Map HTML.
	 * @param array  $args Arguments.
	 */
	return (string) apply_filters( 'gemr_core_map_html', $html, $args );
}
