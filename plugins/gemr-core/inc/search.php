<?php
/**
 * Site search across everything: titles and text of every content type, the custom fields
 * (sites, scientific name, numbers…), category and governorate names, and the governorate profiles.
 * Arabic spelling variants (ة/ه, ى/ي, with or without "ال") are searched together.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content types the search covers: every public type except media files.
 *
 * @return array<int,string>
 */
function gemr_core_search_types() {
	$types = array_values( get_post_types( array( 'exclude_from_search' => false ) ) );
	return array_values( array_diff( $types, array( 'attachment' ) ) );
}

/**
 * Taxonomies whose term names are searched.
 *
 * @return array<int,string>
 */
function gemr_core_search_taxonomies() {
	$out = array();
	foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax ) {
		if ( 'post_format' !== $tax->name ) {
			$out[] = $tax->name;
		}
	}
	return $out;
}

/**
 * Text fields (custom fields) that are searched.
 *
 * @return array<int,string>
 */
function gemr_core_search_meta_keys() {
	$keys = array();
	foreach ( gemr_core_fields() as $defs ) {
		foreach ( $defs as $key => $def ) {
			if ( in_array( $def['type'], array( 'text', 'textarea' ), true ) ) {
				$keys[ $key ] = true;
			}
		}
	}
	return array_keys( $keys );
}

/**
 * Spelling variants of one search word, so that "اسفلت", "الإسفلت" and "مديريه"/"مديرية" meet.
 * (Hamza forms are already equal in the database collation.)
 *
 * @param string $term Search word.
 * @return array<int,string>
 */
function gemr_core_search_variants( $term ) {
	$term = trim( (string) $term );
	$out  = array( $term );
	if ( ! preg_match( '/\p{Arabic}/u', $term ) ) {
		return $out;
	}
	if ( preg_match( '/^ال(.{3,})$/u', $term, $m ) ) {
		$out[] = $m[1];
	}
	foreach ( $out as $word ) {
		if ( preg_match( '/ة$/u', $word ) ) {
			$out[] = preg_replace( '/ة$/u', 'ه', $word );
		} elseif ( preg_match( '/ه$/u', $word ) ) {
			$out[] = preg_replace( '/ه$/u', 'ة', $word );
		}
		if ( preg_match( '/ى$/u', $word ) ) {
			$out[] = preg_replace( '/ى$/u', 'ي', $word );
		} elseif ( preg_match( '/ي$/u', $word ) ) {
			$out[] = preg_replace( '/ي$/u', 'ى', $word );
		}
	}
	return array_slice( array_values( array_unique( $out ) ), 0, 4 );
}

/**
 * Folds Arabic spelling differences for comparisons done in PHP: hamza forms, ة/ه, ى/ي, diacritics.
 *
 * @param string $text Text.
 */
function gemr_core_search_fold( $text ) {
	$text = preg_replace( '/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', (string) $text );
	$text = str_replace( array( 'أ', 'إ', 'آ', 'ٱ', 'ى', 'ة' ), array( 'ا', 'ا', 'ا', 'ا', 'ي', 'ه' ), (string) $text );
	return mb_strtolower( $text );
}

/**
 * Whether a query is a front-end search this module should widen.
 *
 * @param WP_Query $query Query.
 */
function gemr_core_is_site_search( $query ) {
	if ( is_admin() || ! $query->is_search() ) {
		return false;
	}
	return $query->is_main_query() || $query->get( 'gemr_search' );
}

/**
 * Scope of the search page: all types, or the one chosen in the tabs (?type=).
 *
 * @param WP_Query $query Query.
 */
function gemr_core_search_scope( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	$types = gemr_core_search_types();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public filter.
	$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
	$query->set( 'post_type', in_array( $type, $types, true ) ? array( $type ) : $types );
}
add_action( 'pre_get_posts', 'gemr_core_search_scope' );

/**
 * Search clause: every word must be found in the title, the text, the excerpt, a text field,
 * or the name of a category/governorate of the item.
 *
 * @param string   $search SQL built by WordPress.
 * @param WP_Query $query  Query.
 */
function gemr_core_search_sql( $search, $query ) {
	global $wpdb;
	if ( ! gemr_core_is_site_search( $query ) ) {
		return $search;
	}
	$terms = array_filter( array_map( 'trim', (array) $query->get( 'search_terms' ) ) );
	if ( ! $terms ) {
		return $search;
	}
	$meta_keys = gemr_core_search_meta_keys();
	$taxes     = gemr_core_search_taxonomies();
	$meta_in   = $meta_keys ? "'" . implode( "','", array_map( 'esc_sql', $meta_keys ) ) . "'" : '';
	$tax_in    = $taxes ? "'" . implode( "','", array_map( 'esc_sql', $taxes ) ) . "'" : '';
	$all       = array();
	foreach ( array_slice( $terms, 0, 8 ) as $term ) {
		$any = array();
		foreach ( gemr_core_search_variants( $term ) as $word ) {
			$like  = '%' . $wpdb->esc_like( $word ) . '%';
			$any[] = $wpdb->prepare( "{$wpdb->posts}.post_title LIKE %s", $like );
			$any[] = $wpdb->prepare( "{$wpdb->posts}.post_excerpt LIKE %s", $like );
			$any[] = $wpdb->prepare( "{$wpdb->posts}.post_content LIKE %s", $like );
			if ( '' !== $meta_in ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the key list is escaped above.
				$any[] = $wpdb->prepare( "EXISTS ( SELECT 1 FROM {$wpdb->postmeta} gm WHERE gm.post_id = {$wpdb->posts}.ID AND gm.meta_key IN ( {$meta_in} ) AND gm.meta_value LIKE %s )", $like );
			}
			if ( '' !== $tax_in ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the taxonomy list is escaped above.
				$any[] = $wpdb->prepare( "EXISTS ( SELECT 1 FROM {$wpdb->term_relationships} gr INNER JOIN {$wpdb->term_taxonomy} gx ON gx.term_taxonomy_id = gr.term_taxonomy_id INNER JOIN {$wpdb->terms} gt ON gt.term_id = gx.term_id WHERE gr.object_id = {$wpdb->posts}.ID AND gx.taxonomy IN ( {$tax_in} ) AND gt.name LIKE %s )", $like );
			}
		}
		$all[] = '( ' . implode( ' OR ', $any ) . ' )';
	}
	$sql = ' AND ( ' . implode( ' AND ', $all ) . ' ) ';
	if ( ! is_user_logged_in() ) {
		$sql .= " AND ( {$wpdb->posts}.post_password = '' ) ";
	}
	return $sql;
}
add_filter( 'posts_search', 'gemr_core_search_sql', 20, 2 );

/**
 * Number of results per content type for a search, for the tabs of the results page.
 *
 * @param string $s Search words.
 * @return array<string,int> Type => count, largest first.
 */
function gemr_core_search_counts( $s ) {
	global $wpdb;
	$s = trim( (string) $s );
	if ( '' === $s ) {
		return array();
	}
	$q   = new WP_Query(
		array(
			's'                      => $s,
			'gemr_search'            => true,
			'post_type'              => gemr_core_search_types(),
			'post_status'            => 'publish',
			'posts_per_page'         => 500,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$ids = array_map( 'intval', (array) $q->posts );
	if ( ! $ids ) {
		return array();
	}
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- integer ids only; one grouped read.
	$rows = $wpdb->get_results( "SELECT post_type, COUNT(*) AS n FROM {$wpdb->posts} WHERE ID IN ( " . implode( ',', $ids ) . ' ) GROUP BY post_type' );
	$out  = array();
	foreach ( (array) $rows as $row ) {
		$out[ $row->post_type ] = (int) $row->n;
	}
	arsort( $out );
	return $out;
}

/**
 * Governorates that match a search: by name, or by a site, ore or text of their profile.
 *
 * @param string $s Search words.
 * @return array<int,array<string,string>> name, url, text.
 */
function gemr_core_search_governorates( $s ) {
	$s = trim( (string) $s );
	if ( '' === $s || ! function_exists( 'gemr_core_geo_file' ) ) {
		return array();
	}
	$words = array();
	foreach ( preg_split( '/\s+/u', gemr_core_search_fold( $s ) ) as $word ) {
		if ( mb_strlen( $word ) >= 2 ) {
			// With and without the article, as in the database search.
			$words[] = preg_match( '/^ال(.{3,})$/u', $word, $m ) ? array( $word, $m[1] ) : array( $word );
		}
	}
	if ( ! $words ) {
		return array();
	}
	$has = static function ( $hay, array $variants ) {
		foreach ( $variants as $v ) {
			if ( false !== mb_strpos( $hay, $v ) ) {
				return true;
			}
		}
		return false;
	};
	$by_name = array();
	$by_text = array();
	$geo     = gemr_core_geo_file( 'geo' );
	foreach ( (array) ( $geo['gov'] ?? array() ) as $g ) {
		$term = gemr_core_gov_term( $g['slug'] );
		if ( ! $term ) {
			continue;
		}
		$p    = gemr_core_gov_profile( $g['slug'] );
		$name = gemr_core_search_fold( $term->name );
		$hay  = $name . ' ' . gemr_core_search_fold( ( $p['tagline'] ?? '' ) . ' ' . ( $p['headline_text'] ?? '' ) );
		$rows = array();
		foreach ( (array) ( $p['rows'] ?? array() ) as $row ) {
			$line   = trim( ( $row['ore'] ?? '' ) . ': ' . ( $row['site'] ?? '' ), ': ' );
			$rows[] = array( gemr_core_search_fold( $line ), $line );
			$hay   .= ' ' . gemr_core_search_fold( $line );
		}
		$ok = true;
		foreach ( $words as $variants ) {
			if ( ! $has( $hay, $variants ) ) {
				$ok = false;
				break;
			}
		}
		if ( ! $ok ) {
			continue;
		}
		$in_name = $has( $name, $words[0] );
		$text    = (string) ( $p['tagline'] ?? '' );
		if ( ! $in_name ) { // Show the site or ore that matched.
			foreach ( $rows as $r ) {
				if ( $has( $r[0], $words[0] ) ) {
					$text = $r[1];
					break;
				}
			}
		}
		$link = get_term_link( $term );
		$item = array(
			'name' => $term->name,
			'url'  => is_wp_error( $link ) ? '' : $link,
			'text' => $text,
		);
		if ( $in_name ) {
			$by_name[] = $item;
		} else {
			$by_text[] = $item;
		}
	}
	return array_merge( $by_name, $by_text );
}

/**
 * Categories and other classification terms whose name matches (governorates are listed separately).
 *
 * @param string $s Search words.
 * @return array<int,array<string,string>> name, url, type.
 */
function gemr_core_search_terms( $s ) {
	$s = trim( (string) $s );
	if ( mb_strlen( $s ) < 2 ) {
		return array();
	}
	$taxes = array_diff( gemr_core_search_taxonomies(), array( 'gemr_governorate', 'gemr_ore_term' ) );
	if ( ! $taxes ) {
		return array();
	}
	$terms = get_terms(
		array(
			'taxonomy'   => array_values( $taxes ),
			'name__like' => $s,
			'hide_empty' => true,
			'number'     => 8,
		)
	);
	$out = array();
	foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
		$link = get_term_link( $term );
		$tax  = get_taxonomy( $term->taxonomy );
		if ( is_wp_error( $link ) ) {
			continue;
		}
		$out[] = array(
			'name' => $term->name,
			'url'  => $link,
			'type' => $tax ? $tax->labels->singular_name : '',
		);
	}
	return $out;
}
