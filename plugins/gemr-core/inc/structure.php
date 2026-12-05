<?php
/**
 * Organisational structure: the departments (or divisions) and sections of each directorate and branch.
 *
 * They are not pages of their own (a hundred near-empty pages would weigh on the site in search engines):
 * each directorate or branch keeps them in its "Structure" field, one line per department or division and
 * a line starting with "-" for each section under it. A section line without "-" belongs to the unit itself.
 *
 * Shown on the unit's page, on the Directorates and branches page as two columns (directorates and
 * branches, each a stack of layers like a geological column), and on the governorate page through the
 * branch that serves it.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The structure field as a tree.
 *
 * @param string $text Lines as typed.
 * @return array<int,array{name:string,children:array<int,string>}>
 */
function gemr_core_outline_parse( $text ) {
	$tree = array();
	foreach ( preg_split( '/\R/u', (string) $text ) as $line ) {
		$line = trim( (string) $line );
		if ( '' === $line ) {
			continue;
		}
		if ( preg_match( '/^[-–—•*·]\s*(.+)$/u', $line, $m ) ) {
			if ( ! $tree ) {
				$tree[] = array(
					'name'     => '',
					'children' => array(),
				);
			}
			$tree[ count( $tree ) - 1 ]['children'][] = trim( $m[1] );
		} else {
			$tree[] = array(
				'name'     => $line,
				'children' => array(),
			);
		}
	}
	return $tree;
}

/**
 * Tidies the field before saving: one item per line, sub-items marked with "- ".
 *
 * @param string $text Raw text.
 */
function gemr_core_outline_clean( $text ) {
	$out = array();
	foreach ( gemr_core_outline_parse( sanitize_textarea_field( (string) $text ) ) as $node ) {
		if ( '' !== $node['name'] ) {
			$out[] = $node['name'];
		}
		foreach ( $node['children'] as $child ) {
			$out[] = '- ' . $child;
		}
	}
	return implode( "\n", $out );
}

/**
 * What a line names: a department (دائرة), a division (قسم) or a section (شعبة).
 *
 * @param string $name Line.
 * @return string department|division|section|other
 */
function gemr_core_outline_kind( $name ) {
	$first = (string) preg_replace( '/^ال/u', '', (string) strtok( trim( (string) $name ), ' ' ) );
	$map   = array(
		'دائرة' => 'department',
		'قسم'   => 'division',
		'شعبة'  => 'section',
	);
	return $map[ $first ] ?? 'other';
}

/**
 * Counts for a summary line.
 *
 * @param array $tree Parsed tree.
 * @return array{department:int,division:int,section:int}
 */
function gemr_core_outline_counts( array $tree ) {
	$n = array(
		'department' => 0,
		'division'   => 0,
		'section'    => 0,
	);
	foreach ( $tree as $node ) {
		$kind = gemr_core_outline_kind( $node['name'] );
		if ( isset( $n[ $kind ] ) ) {
			++$n[ $kind ];
		}
		$n['section'] += count( $node['children'] );
	}
	return $n;
}

/**
 * "Departments 3, sections 5" for a unit, as HTML.
 *
 * @param array $tree Parsed tree.
 */
function gemr_core_outline_summary( array $tree ) {
	$n     = gemr_core_outline_counts( $tree );
	$parts = array();
	foreach ( array(
		'department' => __( 'الدوائر', 'gemr-core' ),
		'division'   => __( 'الأقسام', 'gemr-core' ),
		'section'    => __( 'الشعب', 'gemr-core' ),
	) as $kind => $label ) {
		if ( $n[ $kind ] ) {
			$parts[] = '<span>' . esc_html( $label ) . ' <bdi>' . esc_html( number_format_i18n( $n[ $kind ] ) ) . '</bdi></span>';
		}
	}
	return implode( '', $parts );
}

/**
 * The structure of one unit as nested lists.
 *
 * @param int    $unit_id Directorate or branch.
 * @param string $class   Extra class (is-wide: several columns).
 */
function gemr_core_structure_html( $unit_id, $class = '' ) {
	$tree = gemr_core_outline_parse( (string) gemr_core_get( (int) $unit_id, 'gemr_structure' ) );
	if ( ! $tree ) {
		return '';
	}
	$html = '<ul class="gemr-tree' . ( '' !== $class ? ' ' . esc_attr( $class ) : '' ) . '">';
	foreach ( $tree as $node ) {
		$kind  = gemr_core_outline_kind( $node['name'] );
		$html .= '<li class="gemr-tree-' . esc_attr( $kind ) . '">';
		if ( '' !== $node['name'] ) {
			$html .= '<span class="gemr-tree-name">' . esc_html( $node['name'] ) . '</span>';
		}
		if ( $node['children'] ) {
			$html .= '<ul>';
			foreach ( $node['children'] as $child ) {
				$html .= '<li>' . esc_html( $child ) . '</li>';
			}
			$html .= '</ul>';
		}
		$html .= '</li>';
	}
	return $html . '</ul>';
}

/**
 * Units of some kinds in their official order.
 *
 * @param string[] $kinds Kinds.
 * @return WP_Post[]
 */
function gemr_core_units_of( array $kinds ) {
	return get_posts(
		array(
			'post_type'        => 'gemr_unit',
			'posts_per_page'   => 100,
			'post_parent'      => 0,
			'orderby'          => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a few dozen units.
				array(
					'key'     => 'gemr_unit_kind',
					'value'   => $kinds,
					'compare' => 'IN',
				),
			),
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);
}

/**
 * The governorate of a branch (or any unit), or null.
 *
 * @param int $unit_id Unit.
 */
function gemr_core_unit_governorate( $unit_id ) {
	$terms = get_the_terms( (int) $unit_id, 'gemr_governorate' );
	return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
}

/**
 * The branch serving a governorate, or null.
 *
 * @param int $term_id Governorate term.
 */
function gemr_core_governorate_branch( $term_id ) {
	$found = get_posts(
		array(
			'post_type'        => 'gemr_unit',
			'posts_per_page'   => 1,
			'meta_key'         => 'gemr_unit_kind', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a few dozen units.
			'meta_value'       => 'branch', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- a few dozen units.
			'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- a few dozen units.
				array(
					'taxonomy' => 'gemr_governorate',
					'field'    => 'term_id',
					'terms'    => (int) $term_id,
				),
			),
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);
	return $found ? $found[0] : null;
}

/**
 * Ores that can mark a branch's layer: key => name.
 *
 * @return array<string,string>
 */
function gemr_core_layer_ore_options() {
	$out = array();
	foreach ( (array) gemr_core_ore_meta() as $key => $row ) {
		$out[ (string) $key ] = (string) ( $row['ar'] ?? $key );
	}
	return $out;
}

/**
 * Lithology pattern of an ore, as on geological maps: [ ground, ink, tile width, tile height, path, filled ].
 * Grounds and inks are identity colours only; no two ores share the same pattern and ground.
 *
 * @param string $ore Ore key.
 * @return array<int,mixed>|null
 */
function gemr_core_ore_symbol_spec( $ore ) {
	$f   = '#edebe0';
	$d   = '#002623';
	$map = array(
		'limestone'         => array( '#b9a779', $d, 24, 12, 'M0 .5H24M0 6.5H24M6 .5V6.5M18 6.5V12', false ),
		'cement'            => array( '#b9a779', $d, 24, 12, 'M0 .5H24M0 6.5H24M6 .5V6.5M2 9.5H10M14 9.5H22', false ),
		'dolomite'          => array( '#b9a779', $d, 12, 12, 'M0 6L6 0L12 6L6 12Z', false ),
		'marble'            => array( '#edebe0', $d, 16, 12, 'M0 4Q4 1 8 4T16 4M0 10Q4 7 8 10T16 10', false ),
		'gypsum'            => array( '#988561', $d, 16, 14, 'M2 6L5 2L8 6M10 13L13 9L16 13', false ),
		'salt'              => array( '#b9a779', $d, 14, 14, 'M2 2H6V6H2ZM9 9H13V13H9Z', false ),
		'potash'            => array( '#988561', $d, 14, 14, 'M2 2H6V6H2ZM9 9H13V13H9Z', true ),
		'oil-shale'         => array( '#002623', $f, 20, 10, 'M1 3H9M11 3H19M5 8H13M16 8H17', false ),
		'asphalt'           => array( '#14100a', $f, 8, 8, 'M-2 2L2 -2M0 8L8 0M6 10L10 6', false ),
		'peat'              => array( '#14100a', $f, 16, 10, 'M1 7H7M4 7V3M9 3H15M12 3V0', false ),
		'phosphate'         => array( '#428177', $d, 10, 10, 'M4 2.5A1.5 1.5 0 1 1 3.99 2.5M9 7.5A1.5 1.5 0 1 1 8.99 7.5', false ),
		'iron'              => array( '#6b1f2a', $f, 12, 12, 'M3 1L5 3L3 5L1 3ZM9 7L11 9L9 11L7 9Z', true ),
		'basalt'            => array( '#054239', $f, 16, 14, 'M3 3L5 7L7 3M11 9L13 13L15 9', false ),
		'scoria'            => array( '#6b1f2a', $f, 16, 14, 'M2 6L4.5 2L7 6ZM9 12L11.5 8L14 12Z', false ),
		'trachyte'          => array( '#428177', $d, 16, 14, 'M3 3L5 7L7 3M11 9V13M9 11H13', false ),
		'volcanic-tuff'     => array( '#b9a779', $d, 16, 14, 'M3 3L5 7L7 3M11 9L13 13L15 9', false ),
		'zeolite'           => array( '#428177', $d, 14, 14, 'M4 2V6M2 4H6M11 9V13M9 11H13', false ),
		'magnesia'          => array( '#428177', $d, 14, 14, 'M2 2L6 6M6 2L2 6M9 9L13 13M13 9L9 13', false ),
		'nepheline-syenite' => array( '#988561', $d, 14, 14, 'M4 2V6M2 4H6M9 9L13 13M13 9L9 13', false ),
		'quartz-sand'       => array( '#b9a779', $d, 10, 10, 'M2 2H2.01M7 7H7.01', false ),
		'sandstone'         => array( '#988561', $d, 10, 10, 'M2 2H2.01M7 7H7.01M7 2H7.01', false ),
		'tripoli'           => array( '#edebe0', $d, 6, 6, 'M1.5 1.5h.01M4.5 4.5h.01', false ),
		'clay'              => array( '#988561', $d, 18, 8, 'M1 2H9M10 6H18', false ),
		'bentonite'         => array( '#edebe0', $d, 18, 8, 'M1 2H9M10 6H18', false ),
		'river-gravel'      => array( '#988561', $d, 14, 14, 'M5 3.5A2.5 2.5 0 1 1 4.99 3.5M12 10.5A2.5 2.5 0 1 1 11.99 10.5', false ),
	);
	$map = (array) apply_filters( 'gemr_core_ore_symbols', $map );
	return isset( $map[ $ore ] ) && is_array( $map[ $ore ] ) && 6 === count( $map[ $ore ] ) ? array_values( $map[ $ore ] ) : null;
}

/**
 * The SVG path of a pattern tile, painted in the ore's ink.
 *
 * @param array<int,mixed> $spec   From gemr_core_ore_symbol_spec().
 * @param bool             $strong Darker, slightly thicker lines for small pictures (cards, map keys).
 */
function gemr_core_ore_symbol_path( array $spec, $strong = false ) {
	list( , $ink, , , $path, $filled ) = $spec;
	$dots  = false !== strpos( $path, '.01' ); // Points drawn as round dots.
	$light = '#edebe0' === strtolower( $ink );
	$alpha = $strong ? ( $light ? '.75' : '.7' ) : ( $light ? '.6' : '.5' );
	$width = $dots ? ( $strong ? ' stroke-width="2.6" stroke-linecap="round"' : ' stroke-width="2.2" stroke-linecap="round"' ) : ( $strong ? ' stroke-width="1.25"' : '' );
	$paint = $filled ? 'fill="' . $ink . '" fill-opacity="' . ( $strong ? '.75' : '.6' ) . '"' : 'fill="none" stroke="' . $ink . '" stroke-opacity="' . $alpha . '"' . $width;
	return '<path d="' . $path . '" ' . $paint . '/>';
}

/**
 * An ore's lithology pattern for CSS: [ ground colour, url() of one tile ], or null.
 *
 * @param string $ore Ore key.
 */
function gemr_core_ore_symbol( $ore ) {
	$spec = gemr_core_ore_symbol_spec( (string) $ore );
	if ( ! $spec ) {
		return null;
	}
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $spec[2] . '" height="' . $spec[3] . '">' . gemr_core_ore_symbol_path( $spec ) . '</svg>';
	return array( $spec[0], 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")' );
}

/**
 * A ready picture of an ore's pattern (ground plus tiles) as a data URI, for <img> and SVG <image>.
 * The size sets how dense the pattern looks: a 64×56 picture shown 60 pixels wide keeps the tiles at their own size.
 *
 * @param string $ore    Ore key.
 * @param int    $width  Picture width in pattern units.
 * @param int    $height Picture height in pattern units.
 */
function gemr_core_ore_pattern_uri( $ore, $width = 64, $height = 56 ) {
	$spec = gemr_core_ore_symbol_spec( (string) $ore );
	if ( ! $spec ) {
		return '';
	}
	$w   = max( 8, (int) $width );
	$h   = max( 8, (int) $height );
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '"><defs><pattern id="p" width="' . $spec[2] . '" height="' . $spec[3] . '" patternUnits="userSpaceOnUse">' . gemr_core_ore_symbol_path( $spec, true ) . '</pattern></defs><rect width="' . $w . '" height="' . $h . '" fill="' . $spec[0] . '"/><rect width="' . $w . '" height="' . $h . '" fill="url(#p)"/></svg>';
	return 'data:image/svg+xml,' . rawurlencode( $svg );
}

/**
 * How ores are drawn across the site: 'image' (rock pictures, the default) or 'pattern' (lithology patterns).
 * Chosen in Site settings > Appearance and footer.
 */
function gemr_core_ore_symbol_mode() {
	return 'pattern' === (string) apply_filters( 'gemr_core_ore_symbol_mode', 'image' ) ? 'pattern' : 'image';
}

/**
 * The picture of an ore in the chosen mode: a pattern data URI, a rock image URL, or '' (the ore's colour is used).
 * An ore without a pattern keeps its rock image.
 *
 * @param string $key    Ore key.
 * @param int    $width  Pattern width (pattern mode only).
 * @param int    $height Pattern height (pattern mode only).
 */
function gemr_core_ore_symbol_url( $key, $width = 64, $height = 56 ) {
	if ( 'pattern' === gemr_core_ore_symbol_mode() ) {
		$uri = gemr_core_ore_pattern_uri( (string) $key, $width, $height );
		if ( '' !== $uri ) {
			return $uri;
		}
	}
	return function_exists( 'gemr_core_rock_image_url' ) ? gemr_core_rock_image_url( (string) $key ) : '';
}

/**
 * Escapes a symbol picture for an attribute: esc_url() would drop data URIs.
 *
 * @param string $src URL or data URI.
 */
function gemr_core_symbol_src( $src ) {
	$src = (string) $src;
	return 0 === strpos( $src, 'data:image/svg+xml,' ) ? esc_attr( $src ) : esc_url( $src );
}

/**
 * Inline style of a card's ore strip in the chosen mode (pattern tiles, or the rock picture).
 *
 * @param string $ore Ore key.
 */
function gemr_core_ore_mark_style( $ore ) {
	$ore = (string) $ore;
	if ( 'pattern' === gemr_core_ore_symbol_mode() && gemr_core_ore_symbol_spec( $ore ) ) {
		return gemr_core_ore_symbol_style( $ore );
	}
	$img  = function_exists( 'gemr_core_rock_image_url' ) ? gemr_core_rock_image_url( $ore ) : '';
	$meta = function_exists( 'gemr_core_ore_meta' ) ? gemr_core_ore_meta() : array();
	$rock = (string) ( sanitize_hex_color( (string) ( $meta[ $ore ]['color'] ?? '' ) ) ?: '#b9a779' );
	return '--rock:' . $rock . ';' . ( '' !== $img ? '--hatch:url("' . esc_url_raw( $img ) . '");--hatch-size:100% auto;' : '' );
}

/**
 * Inline style giving a layer (or a swatch) an ore's symbol.
 *
 * @param string $ore Ore key.
 */
function gemr_core_ore_symbol_style( $ore ) {
	$sym = gemr_core_ore_symbol( (string) $ore );
	return $sym ? '--rock:' . $sym[0] . ';--hatch:' . $sym[1] . ';' : '';
}

/**
 * Edit screen of a branch: warns when another branch already uses the same ore symbol.
 */
function gemr_core_layer_ore_notice() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$post   = get_post();
	if ( ! $screen || 'post' !== $screen->base || 'gemr_unit' !== $screen->post_type || ! $post ) {
		return;
	}
	$ore = (string) get_post_meta( $post->ID, 'gemr_layer_ore', true );
	if ( '' === $ore ) {
		return;
	}
	$same = get_posts(
		array(
			'post_type'        => 'gemr_unit',
			'post_status'      => array( 'publish', 'pending', 'draft' ),
			'posts_per_page'   => 5,
			'post__not_in'     => array( $post->ID ),
			'meta_key'         => 'gemr_layer_ore', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a few dozen units.
			'meta_value'       => $ore, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- a few dozen units.
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);
	if ( $same ) {
		$names = implode( '، ', array_map( static fn( $p ) => get_the_title( $p ), $same ) );
		$ores  = gemr_core_layer_ore_options();
		/* translators: 1: ore, 2: branch names. */
		echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( 'رمز «%1$s» مستعمل أيضاً في: %2$s. اختر لكل فرع خاماً مختلفاً حتى لا تتشابه الطبقات.', 'gemr-core' ), $ores[ $ore ] ?? $ore, $names ) ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'gemr_core_layer_ore_notice' );

/**
 * Totals of a column ("Directorates 12, departments 54, sections 120") as HTML.
 *
 * @param WP_Post[] $units Units of the column.
 * @param string    $label Name of the units ("Directorates", "Branches").
 */
function gemr_core_org_totals( array $units, $label ) {
	$n = array(
		'department' => 0,
		'division'   => 0,
		'section'    => 0,
	);
	foreach ( $units as $unit ) {
		foreach ( gemr_core_outline_counts( gemr_core_outline_parse( (string) gemr_core_get( $unit->ID, 'gemr_structure' ) ) ) as $kind => $count ) {
			$n[ $kind ] += $count;
		}
	}
	$parts = array( '<span>' . esc_html( $label ) . ' <bdi>' . esc_html( number_format_i18n( count( $units ) ) ) . '</bdi></span>' );
	foreach ( array(
		'department' => __( 'الدوائر', 'gemr-core' ),
		'division'   => __( 'الأقسام', 'gemr-core' ),
		'section'    => __( 'الشعب', 'gemr-core' ),
	) as $kind => $name ) {
		if ( $n[ $kind ] ) {
			$parts[] = '<span>' . esc_html( $name ) . ' <bdi>' . esc_html( number_format_i18n( $n[ $kind ] ) ) . '</bdi></span>';
		}
	}
	return implode( '', $parts );
}

/**
 * One column of the structure page: every directorate (or every branch) as a layer that opens on its
 * departments and sections, like a geological column. The layers take the identity strata in turn and
 * are thicker where the unit is larger.
 *
 * @param string $group   directorates|branches.
 * @param string $heading Column heading ('' for none).
 */
function gemr_core_org_column( $group, $heading = '' ) {
	$branches = 'branches' === $group;
	$units    = gemr_core_units_of( $branches ? array( 'branch' ) : array( 'technical', 'admin' ) );
	if ( ! $units ) {
		return '';
	}
	$html = '<section class="gemr-org-col"' . ( '' !== $heading ? ' aria-labelledby="gemr-org-' . esc_attr( $group ) . '"' : '' ) . '><header class="gemr-org-head">';
	if ( '' !== $heading ) {
		$html .= '<h2 id="gemr-org-' . esc_attr( $group ) . '">' . esc_html( $heading ) . '</h2>';
	}
	$html .= '<p class="gemr-org-totals">' . gemr_core_org_totals( $units, $branches ? __( 'الفروع', 'gemr-core' ) : __( 'المديريات', 'gemr-core' ) ) . '</p></header>';
	$html .= '<ol class="gemr-column gemr-column-' . esc_attr( $group ) . '">';
	foreach ( $units as $i => $unit ) {
		$tree  = gemr_core_outline_parse( (string) gemr_core_get( $unit->ID, 'gemr_structure' ) );
		$size  = count( $tree ) + array_sum( array_map( static fn( $node ) => count( $node['children'] ), $tree ) );
		$gov   = $branches ? gemr_core_unit_governorate( $unit->ID ) : null;
		$ore   = $branches ? (string) gemr_core_get( $unit->ID, 'gemr_layer_ore' ) : '';
		$mark  = '' !== $ore ? gemr_core_ore_symbol_style( $ore ) : '';
		$html .= '<li class="gemr-layer gemr-layer-' . ( $i % 6 + 1 ) . '" id="' . esc_attr( 'unit-' . rawurldecode( $unit->post_name ) ) . '" style="' . esc_attr( '--n:' . (int) min( $size, 24 ) . ';' . $mark ) . '"><details>';
		$html .= '<summary><span class="gemr-layer-name">' . esc_html( get_the_title( $unit ) ) . '</span>';
		$html .= '<span class="gemr-layer-count">' . gemr_core_outline_summary( $tree ) . '</span></summary>';
		$html .= '<div class="gemr-layer-body">';
		if ( '' !== $mark ) {
			$names = gemr_core_layer_ore_options();
			/* translators: %s: ore. */
			$html .= '<p class="gemr-layer-ore"><span class="gemr-ore-swatch" style="' . esc_attr( $mark ) . '" aria-hidden="true"></span>' . esc_html( sprintf( __( 'رمز الطبقة: %s، أبرز خامات المحافظة', 'gemr-core' ), $names[ $ore ] ?? $ore ) ) . '</p>';
		}
		$html .= gemr_core_structure_html( $unit->ID );
		$html .= '<p class="gemr-layer-links"><a href="' . esc_url( get_permalink( $unit ) ) . '">' . esc_html( $branches ? __( 'صفحة الفرع', 'gemr-core' ) : __( 'صفحة المديرية', 'gemr-core' ) ) . '</a>';
		if ( $gov ) {
			$link = get_term_link( $gov );
			if ( ! is_wp_error( $link ) ) {
				/* translators: %s: governorate. */
				$html .= '<a href="' . esc_url( $link ) . '">' . esc_html( sprintf( __( 'محافظة %s: الخامات والاستثمار', 'gemr-core' ), $gov->name ) ) . '</a>';
			}
		}
		$phone = (string) gemr_core_get( $unit->ID, 'gemr_phone' );
		if ( '' !== $phone ) {
			$html .= '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '" dir="ltr">' . esc_html( $phone ) . '</a>';
		}
		$html .= '</p></div></details></li>';
	}
	return $html . '</ol></section>';
}

/**
 * [gemr_org_chart group="directorates|branches|both"]: the structure columns anywhere.
 *
 * @param array $atts Attributes.
 */
function gemr_core_org_chart_shortcode( $atts ) {
	$atts   = shortcode_atts( array( 'group' => 'both' ), (array) $atts );
	$names  = array(
		'directorates' => __( 'المديريات', 'gemr-core' ),
		'branches'     => __( 'الفروع في المحافظات', 'gemr-core' ),
	);
	$groups = 'both' === $atts['group'] ? array_keys( $names ) : array_intersect( array( (string) $atts['group'] ), array_keys( $names ) );
	$out    = '';
	foreach ( $groups as $group ) {
		$out .= gemr_core_org_column( $group, $names[ $group ] );
	}
	return '' !== $out ? '<div class="gemr-org-cols">' . $out . '</div>' : '';
}
add_shortcode( 'gemr_org_chart', 'gemr_core_org_chart_shortcode' );
