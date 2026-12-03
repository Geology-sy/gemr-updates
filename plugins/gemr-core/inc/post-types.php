<?php
/**
 * Custom post types. Standard WordPress structures only: public, archived, REST-enabled.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content model definition.
 *
 * @return array<string,array>
 */
function gemr_core_post_type_defs() {
	return array(
		'gemr_ore'         => array(
			'singular' => __( 'خام', 'gemr-core' ),
			'plural'   => __( 'الخامات', 'gemr-core' ),
			'slug'     => 'ores',
			'icon'     => 'dashicons-admin-site-alt3',
			'order'    => true,
		),
		'gemr_opportunity' => array(
			'singular' => __( 'فرصة استثمارية', 'gemr-core' ),
			'plural'   => __( 'الفرص الاستثمارية', 'gemr-core' ),
			'slug'     => 'opportunities',
			'icon'     => 'dashicons-chart-line',
		),
		'gemr_procedure'   => array(
			'singular' => __( 'إجراء', 'gemr-core' ),
			'plural'   => __( 'الإجراءات', 'gemr-core' ),
			'slug'     => 'procedures',
			'icon'     => 'dashicons-editor-ol',
			'order'    => true,
		),
		'gemr_service'     => array(
			'singular' => __( 'خدمة', 'gemr-core' ),
			'plural'   => __( 'الخدمات', 'gemr-core' ),
			'slug'     => 'services',
			'icon'     => 'dashicons-admin-tools',
			'order'    => true,
		),
		'gemr_tender'      => array(
			'singular' => __( 'مناقصة', 'gemr-core' ),
			'plural'   => __( 'المناقصات وطلبات العروض', 'gemr-core' ),
			'slug'     => 'tenders',
			'icon'     => 'dashicons-clipboard',
		),
		'gemr_notice'      => array(
			'singular' => __( 'إعلان', 'gemr-core' ),
			'plural'   => __( 'الإعلانات الرسمية', 'gemr-core' ),
			'slug'     => 'notices',
			'icon'     => 'dashicons-megaphone',
		),
		'gemr_law'         => array(
			'singular' => __( 'تشريع', 'gemr-core' ),
			'plural'   => __( 'التشريعات', 'gemr-core' ),
			'slug'     => 'laws',
			'icon'     => 'dashicons-book',
		),
		'gemr_publication' => array(
			'singular' => __( 'منشور أو خريطة', 'gemr-core' ),
			'plural'   => __( 'المنشورات والخرائط', 'gemr-core' ),
			'slug'     => 'publications',
			'icon'     => 'dashicons-media-document',
		),
		'gemr_unit'        => array(
			'singular'     => __( 'مديرية أو فرع', 'gemr-core' ),
			'plural'       => __( 'المديريات والفروع', 'gemr-core' ),
			'slug'         => 'units',
			'icon'         => 'dashicons-networking',
			'hierarchical' => true,
			'order'        => true,
		),
	);
}

/**
 * Starter content (core blocks only) offered when creating a new item.
 *
 * @param string $type Post type.
 */
function gemr_core_block_template( $type ) {
	$h = static function ( $text ) {
		return array( 'core/heading', array( 'level' => 2, 'content' => $text ) );
	};
	$p = array( 'core/paragraph', array() );
	switch ( $type ) {
		case 'gemr_ore':
			return array(
				$h( __( 'لمحة', 'gemr-core' ) ),
				$p,
				$h( __( 'الخصائص', 'gemr-core' ) ),
				array( 'core/table', array() ),
				$h( __( 'الاستخدامات', 'gemr-core' ) ),
				array( 'core/list', array() ),
				$h( __( 'المواقع', 'gemr-core' ) ),
				array( 'core/list', array() ),
				$h( __( 'المصادر', 'gemr-core' ) ),
				array( 'core/list', array( 'ordered' => true ) ),
			);
		case 'gemr_procedure':
			return array(
				$h( __( 'الوثائق المطلوبة', 'gemr-core' ) ),
				array( 'core/list', array( 'className' => 'is-style-gemr-checklist' ) ),
				$h( __( 'الخطوات', 'gemr-core' ) ),
				array( 'core/list', array( 'ordered' => true, 'className' => 'is-style-gemr-steps' ) ),
				$h( __( 'الأجور', 'gemr-core' ) ),
				array( 'core/table', array() ),
				$h( __( 'النماذج', 'gemr-core' ) ),
				$p,
				$h( __( 'أسئلة شائعة', 'gemr-core' ) ),
				array( 'core/details', array() ),
			);
		case 'gemr_unit':
			return array(
				$h( __( 'المهام', 'gemr-core' ) ),
				array( 'core/list', array( 'ordered' => true ) ),
				$h( __( 'التجهيزات', 'gemr-core' ) ),
				array( 'core/list', array() ),
			);
	}
	return array( $p );
}

/**
 * Register all post types.
 */
function gemr_core_register_post_types() {
	foreach ( gemr_core_post_type_defs() as $type => $def ) {
		$supports = array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' );
		if ( ! empty( $def['order'] ) || ! empty( $def['hierarchical'] ) ) {
			$supports[] = 'page-attributes';
		}
		register_post_type(
			$type,
			array(
				'labels'              => array(
					'name'               => $def['plural'],
					'singular_name'      => $def['singular'],
					'menu_name'          => $def['plural'],
					/* translators: %s: singular item name. */
					'add_new_item'       => sprintf( __( 'إضافة %s', 'gemr-core' ), $def['singular'] ),
					/* translators: %s: singular item name. */
					'edit_item'          => sprintf( __( 'تحرير %s', 'gemr-core' ), $def['singular'] ),
					/* translators: %s: singular item name. */
					'new_item'           => sprintf( __( '%s جديد', 'gemr-core' ), $def['singular'] ),
					/* translators: %s: singular item name. */
					'view_item'          => sprintf( __( 'عرض %s', 'gemr-core' ), $def['singular'] ),
					/* translators: %s: plural items name. */
					'search_items'       => sprintf( __( 'بحث في %s', 'gemr-core' ), $def['plural'] ),
					'not_found'          => __( 'لا توجد عناصر.', 'gemr-core' ),
					'not_found_in_trash' => __( 'لا توجد عناصر في سلة المحذوفات.', 'gemr-core' ),
					'all_items'          => $def['plural'],
					'archives'           => $def['plural'],
				),
				'public'              => true,
				'hierarchical'        => ! empty( $def['hierarchical'] ),
				'has_archive'         => $def['slug'],
				'rewrite'             => array(
					'slug'       => $def['slug'],
					'with_front' => false,
				),
				'show_in_rest'        => true,
				'menu_position'       => 21,
				'menu_icon'           => $def['icon'],
				'supports'            => $supports,
				'template'            => gemr_core_block_template( $type ),
				'delete_with_user'    => false,
				'exclude_from_search' => false,
			)
		);
	}
}
add_action( 'init', 'gemr_core_register_post_types', 5 );

/**
 * List of our post type names.
 *
 * @return string[]
 */
function gemr_core_types() {
	return array_keys( gemr_core_post_type_defs() );
}

/**
 * Archives are ordered by menu order for curated types and show everything on one page for short lists.
 *
 * @param WP_Query $query Query.
 */
function gemr_core_archive_order( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive() ) {
		return;
	}
	$type = $query->get( 'post_type' );
	if ( is_array( $type ) ) {
		return;
	}
	$defs = gemr_core_post_type_defs();
	if ( isset( $defs[ $type ] ) && ( ! empty( $defs[ $type ]['order'] ) || ! empty( $defs[ $type ]['hierarchical'] ) ) ) {
		$query->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		$query->set( 'posts_per_page', 100 );
	}
	if ( 'gemr_notice' === $type ) {
		$query->set( 'meta_query', gemr_core_active_notice_meta_query() );
	}
}
add_action( 'pre_get_posts', 'gemr_core_archive_order' );
