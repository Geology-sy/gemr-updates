<?php
/**
 * Post content helpers: section anchors, in-page navigation and removal of empty sections.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Split rendered content on H2 headings, drop sections that have no content, add ids to the rest.
 *
 * @param string $html Rendered post content.
 * @return array{html:string,toc:array<int,array{id:string,title:string}>}
 */
function gemr_core_content_sections( $html ) {
	$result = array(
		'html' => $html,
		'toc'  => array(),
	);
	if ( '' === trim( (string) $html ) || false === stripos( $html, '<h2' ) || ! class_exists( 'DOMDocument' ) ) {
		return $result;
	}

	$doc      = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$loaded   = $doc->loadHTML( '<?xml encoding="utf-8"?><div id="gemr-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	if ( ! $loaded ) {
		return $result;
	}
	$root = $doc->getElementById( 'gemr-root' );
	if ( ! $root ) {
		return $result;
	}

	// Group top-level nodes under their H2.
	$groups  = array();
	$current = -1;
	foreach ( iterator_to_array( $root->childNodes ) as $node ) {
		if ( XML_ELEMENT_NODE === $node->nodeType && 'h2' === strtolower( $node->nodeName ) ) {
			++$current;
			$groups[ $current ] = array(
				'heading' => $node,
				'nodes'   => array(),
			);
			continue;
		}
		if ( $current >= 0 ) {
			$groups[ $current ]['nodes'][] = $node;
		}
	}

	$used = array();
	foreach ( $groups as $index => $group ) {
		$has_content = false;
		foreach ( $group['nodes'] as $node ) {
			$text = trim( preg_replace( '/\s+/u', ' ', (string) $node->textContent ) );
			if ( '' !== $text ) {
				$has_content = true;
				break;
			}
			if ( XML_ELEMENT_NODE === $node->nodeType && $node->getElementsByTagName( 'img' )->length ) {
				$has_content = true;
				break;
			}
		}
		$title = trim( (string) $group['heading']->textContent );
		if ( ! $has_content || '' === $title ) {
			// The empty never shows: remove the heading together with its empty body.
			foreach ( $group['nodes'] as $node ) {
				$root->removeChild( $node );
			}
			$root->removeChild( $group['heading'] );
			continue;
		}
		$id = $group['heading']->getAttribute( 'id' );
		if ( '' === $id ) {
			$id = 'sec-' . ( $index + 1 );
		}
		while ( isset( $used[ $id ] ) ) {
			$id .= '-2';
		}
		$used[ $id ] = true;
		$group['heading']->setAttribute( 'id', $id );
		$result['toc'][] = array(
			'id'    => $id,
			'title' => $title,
		);
	}

	$out = '';
	foreach ( $root->childNodes as $node ) {
		$out .= $doc->saveHTML( $node );
	}
	$result['html'] = $out;
	return $result;
}

/**
 * Rendered content of a post, run through the standard filters.
 *
 * @param int|WP_Post|null $post Post.
 */
function gemr_core_rendered_content( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
	return (string) apply_filters( 'the_content', $post->post_content );
}

/**
 * Register block styles that give core lists their "checklist" and "steps" looks (theme supplies the CSS).
 */
function gemr_core_block_styles() {
	register_block_style(
		'core/list',
		array(
			'name'  => 'gemr-checklist',
			'label' => __( 'قائمة تحقق', 'gemr-core' ),
		)
	);
	register_block_style(
		'core/list',
		array(
			'name'  => 'gemr-steps',
			'label' => __( 'خطوات مرقّمة', 'gemr-core' ),
		)
	);
}
add_action( 'init', 'gemr_core_block_styles' );
