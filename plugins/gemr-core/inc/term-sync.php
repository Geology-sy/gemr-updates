<?php
/**
 * Keeps the linking taxonomies in step with their post types: every published ore and unit
 * gets exactly one term, so news, opportunities and publications can be tagged with it.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post type => linking taxonomy.
 */
function gemr_core_sync_map() {
	return array(
		'gemr_ore'  => 'gemr_ore_term',
		'gemr_unit' => 'gemr_unit_term',
	);
}

/**
 * Create or rename the term that mirrors a post.
 *
 * @param int     $post_id Post id.
 * @param WP_Post $post    Post.
 */
function gemr_core_sync_term( $post_id, $post ) {
	$map = gemr_core_sync_map();
	if ( ! isset( $map[ $post->post_type ] ) || wp_is_post_revision( $post_id ) || 'publish' !== $post->post_status ) {
		return;
	}
	$tax     = $map[ $post->post_type ];
	$term_id = (int) get_post_meta( $post_id, '_gemr_term_id', true );
	$term    = $term_id ? get_term( $term_id, $tax ) : null;

	if ( $term && ! is_wp_error( $term ) ) {
		if ( $term->name !== $post->post_title ) {
			wp_update_term( $term_id, $tax, array( 'name' => $post->post_title ) );
		}
		return;
	}

	$created = wp_insert_term( $post->post_title, $tax, array( 'slug' => $post->post_name ) );
	if ( is_wp_error( $created ) ) {
		$existing = $created->get_error_data( 'term_exists' );
		if ( ! $existing ) {
			return;
		}
		$term_id = (int) $existing;
	} else {
		$term_id = (int) $created['term_id'];
	}
	update_post_meta( $post_id, '_gemr_term_id', $term_id );
	update_term_meta( $term_id, '_gemr_post_id', $post_id );
	if ( 'gemr_ore' === $post->post_type ) {
		gemr_core_attach_opps( gemr_core_ore_key( $post_id ), $term_id );
	}
}
add_action( 'save_post', 'gemr_core_sync_term', 20, 2 );

/**
 * Tags the opportunities that were imported for an ore (meta _gemr_ore_keys) with its term,
 * once the ore is published and the term exists.
 *
 * @param string $key     Ore key.
 * @param int    $term_id Term id in gemr_ore_term.
 */
function gemr_core_attach_opps( $key, $term_id ) {
	if ( '' === $key || ! $term_id ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'        => 'gemr_opportunity',
			'post_status'      => 'any',
			'posts_per_page'   => 200,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small set, runs on publish only.
				array(
					'key'     => '_gemr_ore_keys',
					'value'   => ',' . $key . ',',
					'compare' => 'LIKE',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		wp_set_object_terms( (int) $id, array( (int) $term_id ), 'gemr_ore_term', true );
	}
}

/**
 * Remove the mirror term when its post is deleted for good.
 *
 * @param int $post_id Post id.
 */
function gemr_core_sync_delete( $post_id ) {
	$map  = gemr_core_sync_map();
	$type = get_post_type( $post_id );
	if ( ! isset( $map[ $type ] ) ) {
		return;
	}
	$term_id = (int) get_post_meta( $post_id, '_gemr_term_id', true );
	if ( $term_id ) {
		wp_delete_term( $term_id, $map[ $type ] );
	}
}
add_action( 'before_delete_post', 'gemr_core_sync_delete' );

/**
 * The linking term id of a post (0 when none).
 *
 * @param int $post_id Post id.
 */
function gemr_core_term_of_post( $post_id ) {
	return (int) get_post_meta( (int) $post_id, '_gemr_term_id', true );
}

/**
 * The post that a linking term mirrors (0 when none or unpublished).
 *
 * @param int $term_id Term id.
 */
function gemr_core_post_of_term( $term_id ) {
	$post_id = (int) get_term_meta( (int) $term_id, '_gemr_post_id', true );
	return $post_id && 'publish' === get_post_status( $post_id ) ? $post_id : 0;
}
