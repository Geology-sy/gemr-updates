<?php
/**
 * Taxonomies: news categories (core), shared governorate/ore/unit taxonomies, and two type taxonomies.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Taxonomy definitions.
 *
 * @return array<string,array>
 */
function gemr_core_taxonomy_defs() {
	return array(
		'gemr_governorate' => array(
			'singular' => __( 'محافظة', 'gemr-core' ),
			'plural'   => __( 'المحافظات', 'gemr-core' ),
			'slug'     => 'governorate',
			'objects'  => array( 'post', 'gemr_ore', 'gemr_opportunity', 'gemr_publication', 'gemr_unit' ),
		),
		'gemr_ore_term'    => array(
			'singular' => __( 'خام (ربط)', 'gemr-core' ),
			'plural'   => __( 'الخامات المرتبطة', 'gemr-core' ),
			'slug'     => 'ore-topic',
			'objects'  => array( 'post', 'gemr_opportunity', 'gemr_publication' ),
			'auto'     => true,
		),
		'gemr_unit_term'   => array(
			'singular' => __( 'جهة (ربط)', 'gemr-core' ),
			'plural'   => __( 'الجهات المرتبطة', 'gemr-core' ),
			'slug'     => 'unit-topic',
			'objects'  => array( 'post', 'gemr_service', 'gemr_tender', 'gemr_notice' ),
			'auto'     => true,
		),
		'gemr_law_type'    => array(
			'singular' => __( 'نوع التشريع', 'gemr-core' ),
			'plural'   => __( 'أنواع التشريعات', 'gemr-core' ),
			'slug'     => 'law-type',
			'objects'  => array( 'gemr_law' ),
		),
		'gemr_pub_type'    => array(
			'singular' => __( 'نوع المنشور', 'gemr-core' ),
			'plural'   => __( 'أنواع المنشورات', 'gemr-core' ),
			'slug'     => 'publication-type',
			'objects'  => array( 'gemr_publication' ),
		),
	);
}

/**
 * Register taxonomies and switch off free-form tags.
 */
function gemr_core_register_taxonomies() {
	foreach ( gemr_core_taxonomy_defs() as $tax => $def ) {
		register_taxonomy(
			$tax,
			$def['objects'],
			array(
				'labels'            => array(
					'name'          => $def['plural'],
					'singular_name' => $def['singular'],
					'menu_name'     => $def['plural'],
					'all_items'     => $def['plural'],
					/* translators: %s: taxonomy singular name. */
					'add_new_item'  => sprintf( __( 'إضافة %s', 'gemr-core' ), $def['singular'] ),
					/* translators: %s: taxonomy singular name. */
					'edit_item'     => sprintf( __( 'تحرير %s', 'gemr-core' ), $def['singular'] ),
					/* translators: %s: taxonomy plural name. */
					'search_items'  => sprintf( __( 'بحث في %s', 'gemr-core' ), $def['plural'] ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => $def['slug'],
					'with_front' => false,
				),
			)
		);
	}
	unregister_taxonomy_for_object_type( 'post_tag', 'post' );
}
add_action( 'init', 'gemr_core_register_taxonomies', 6 );

/**
 * Fixed term lists (slug => Arabic name).
 */
function gemr_core_seed_lists() {
	return array(
		'gemr_governorate' => array(
			'damascus'     => 'دمشق',
			'rif-dimashq'  => 'ريف دمشق',
			'aleppo'       => 'حلب',
			'homs'         => 'حمص',
			'hama'         => 'حماة',
			'latakia'      => 'اللاذقية',
			'tartus'       => 'طرطوس',
			'idlib'        => 'إدلب',
			'deir-ez-zor'  => 'دير الزور',
			'raqqa'        => 'الرقة',
			'hasakah'      => 'الحسكة',
			'daraa'        => 'درعا',
			'sweida'       => 'السويداء',
			'quneitra'     => 'القنيطرة',
		),
		'category'         => array(
			'exploration-studies'       => 'استكشاف ودراسات',
			'investment-agreements'     => 'استثمار واتفاقيات',
			'international-cooperation' => 'تعاون دولي',
			'field-oversight-safety'    => 'رقابة ميدانية وسلامة',
			'events'                    => 'فعاليات',
		),
		'gemr_law_type'    => array(
			'law'          => 'قانون',
			'decree'       => 'مرسوم',
			'decision'     => 'قرار',
			'instructions' => 'تعليمات تنفيذية',
		),
		'gemr_pub_type'    => array(
			'map'    => 'خريطة',
			'study'  => 'دراسة',
			'report' => 'تقرير',
		),
	);
}

/**
 * Create the fixed terms once (idempotent).
 */
function gemr_core_seed_terms() {
	foreach ( gemr_core_seed_lists() as $tax => $terms ) {
		if ( ! taxonomy_exists( $tax ) ) {
			continue;
		}
		foreach ( $terms as $slug => $name ) {
			if ( ! get_term_by( 'slug', $slug, $tax ) ) {
				wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
			}
		}
	}
	update_option( 'gemr_core_seeded', GEMR_CORE_VERSION, false );
}

/**
 * Seed on first load too (covers must-use installs and network activation).
 */
function gemr_core_maybe_seed() {
	if ( get_option( 'gemr_core_seeded' ) !== GEMR_CORE_VERSION && current_user_can( 'manage_options' ) ) {
		gemr_core_seed_terms();
		flush_rewrite_rules( false );
	}
}
add_action( 'admin_init', 'gemr_core_maybe_seed' );

/**
 * Geographic tile layout of the 14 governorates (column, row), west to east and north to south.
 * A schematic used until an official boundary file is supplied through the 'gemr_core_map_svg' filter.
 *
 * @return array<string,int[]>
 */
function gemr_core_governorate_tiles() {
	return array(
		'idlib'       => array( 2, 1 ),
		'aleppo'      => array( 3, 1 ),
		'raqqa'       => array( 4, 1 ),
		'hasakah'     => array( 5, 1 ),
		'latakia'     => array( 1, 2 ),
		'hama'        => array( 2, 2 ),
		'deir-ez-zor' => array( 4, 2 ),
		'tartus'      => array( 1, 3 ),
		'homs'        => array( 2, 3 ),
		'quneitra'    => array( 1, 4 ),
		'damascus'    => array( 2, 4 ),
		'rif-dimashq' => array( 3, 4 ),
		'daraa'       => array( 2, 5 ),
		'sweida'      => array( 3, 5 ),
	);
}
