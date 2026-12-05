<?php
/**
 * The English version of the site, prepared outside WordPress.
 *
 * Export: Site settings > Languages writes the published Arabic content (raw text, fields, terms, menus,
 * setting texts, image texts) to uploads/gemr-translation/source.json. Everything in it is already public
 * on the site; the file is deleted from the same screen once it has been read.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post types and taxonomies that have an English version.
 *
 * @return array{types:string[],taxonomies:string[]}
 */
function gemr_core_tr_scope() {
	$types = array( 'page', 'post' );
	foreach ( array_keys( gemr_core_fields() ) as $type ) {
		if ( 0 === strpos( (string) $type, 'gemr_' ) && post_type_exists( $type ) ) {
			$types[] = (string) $type;
		}
	}
	$taxes = array();
	foreach ( array( 'category', 'post_tag', 'gemr_governorate', 'gemr_ore_term', 'gemr_unit_term', 'gemr_law_type', 'gemr_pub_type' ) as $tax ) {
		if ( taxonomy_exists( $tax ) ) {
			$taxes[] = $tax;
		}
	}
	return array(
		'types'      => array_values( array_unique( $types ) ),
		'taxonomies' => $taxes,
	);
}

/**
 * Folder of the export file.
 *
 * @return array{dir:string,url:string}
 */
function gemr_core_tr_folder() {
	$up = wp_upload_dir( null, false );
	return array(
		'dir' => trailingslashit( $up['basedir'] ) . 'gemr-translation/',
		'url' => trailingslashit( $up['baseurl'] ) . 'gemr-translation/',
	);
}

/**
 * Meta of an object, without WordPress's private bookkeeping.
 *
 * @param array<string,array<int,mixed>> $all Raw meta (get_post_meta( $id ) or get_term_meta( $id )).
 * @return array<string,mixed>
 */
function gemr_core_tr_meta( array $all ) {
	$skip = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_gemr_import_key', '_encloseme', '_pingme', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug', '_wp_attachment_metadata', '_wp_attached_file' );
	$out  = array();
	foreach ( $all as $key => $values ) {
		if ( in_array( $key, $skip, true ) ) {
			continue;
		}
		$values      = array_map( 'maybe_unserialize', (array) $values );
		$out[ $key ] = 1 === count( $values ) ? $values[0] : $values;
	}
	return $out;
}

/**
 * Language of a post or term (Polylang), or ''.
 *
 * @param int    $id   Object id.
 * @param string $kind post or term.
 */
function gemr_core_tr_lang_of( $id, $kind = 'post' ) {
	if ( 'term' === $kind ) {
		return function_exists( 'pll_get_term_language' ) ? (string) pll_get_term_language( $id ) : '';
	}
	return function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $id ) : '';
}

/**
 * Builds the export: everything the visitors see in the main language.
 *
 * @return array<string,mixed>
 */
function gemr_core_tr_export_data() {
	$scope   = gemr_core_tr_scope();
	$default = function_exists( 'gemr_core_default_lang' ) ? gemr_core_default_lang() : '';
	$media   = array();
	$data    = array(
		'version'   => 1,
		'generated' => gmdate( 'c' ),
		'site'      => home_url( '/' ),
		'core'      => GEMR_CORE_VERSION,
		'default'   => $default,
		'posts'     => array(),
		'terms'     => array(),
		'menus'     => array(),
		'options'   => array(),
		'media'     => array(),
		'strings'   => array(),
		'skipped'   => array(),
	);

	$posts = get_posts(
		array(
			'post_type'        => $scope['types'],
			'post_status'      => array( 'publish', 'future', 'private', 'draft', 'pending' ),
			'posts_per_page'   => -1,
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'lang'             => '',
			'suppress_filters' => false,
		)
	);
	foreach ( $posts as $post ) {
		$lang = gemr_core_tr_lang_of( $post->ID );
		if ( ! in_array( $post->post_status, array( 'publish', 'future' ), true ) ) {
			$data['skipped'][] = array( $post->ID, $post->post_type, $post->post_status, $lang );
			continue; // Only what visitors can see goes into a public file.
		}
		$meta  = gemr_core_tr_meta( get_post_meta( $post->ID ) );
		$terms = array();
		foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
			if ( 'language' === $tax || 'post_translations' === $tax ) {
				continue;
			}
			$ids = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
			if ( $ids && ! is_wp_error( $ids ) ) {
				$terms[ $tax ] = array_map( 'intval', $ids );
			}
		}
		if ( ! empty( $meta['_thumbnail_id'] ) ) {
			$media[] = (int) $meta['_thumbnail_id'];
		}
		foreach ( array( 'gemr_files', 'gemr_gallery' ) as $key ) {
			foreach ( (array) ( $meta[ $key ] ?? array() ) as $file ) {
				$media[] = (int) $file;
			}
		}
		if ( preg_match_all( '/wp-image-(\d+)|"id":(\d+)/', $post->post_content, $m ) ) {
			foreach ( array_merge( $m[1], $m[2] ) as $found ) {
				if ( '' !== $found ) {
					$media[] = (int) $found;
				}
			}
		}
		$data['posts'][] = array(
			'id'           => $post->ID,
			'type'         => $post->post_type,
			'status'       => $post->post_status,
			'lang'         => $lang,
			'translations' => function_exists( 'pll_get_post_translations' ) ? pll_get_post_translations( $post->ID ) : array(),
			'slug'         => $post->post_name,
			'date'         => $post->post_date,
			'parent'       => (int) $post->post_parent,
			'order'        => (int) $post->menu_order,
			'title'        => $post->post_title,
			'excerpt'      => $post->post_excerpt,
			'content'      => $post->post_content,
			'link'         => get_permalink( $post ),
			'meta'         => $meta,
			'terms'        => $terms,
		);
	}

	foreach ( $scope['taxonomies'] as $tax ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'lang'       => '',
			)
		);
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$data['terms'][] = array(
				'id'           => $term->term_id,
				'taxonomy'     => $tax,
				'lang'         => gemr_core_tr_lang_of( $term->term_id, 'term' ),
				'translations' => function_exists( 'pll_get_term_translations' ) ? pll_get_term_translations( $term->term_id ) : array(),
				'slug'         => $term->slug,
				'name'         => $term->name,
				'description'  => $term->description,
				'parent'       => (int) $term->parent,
				'count'        => (int) $term->count,
				'link'         => is_wp_error( get_term_link( $term ) ) ? '' : get_term_link( $term ),
				'meta'         => gemr_core_tr_meta( get_term_meta( $term->term_id ) ),
			);
		}
	}

	$locations = get_nav_menu_locations();
	foreach ( wp_get_nav_menus() as $menu ) {
		$items = array();
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'any' ) ) as $item ) {
			$items[] = array(
				'id'          => (int) $item->ID,
				'title'       => get_post_field( 'post_title', $item->ID, 'raw' ),
				'label'       => $item->title,
				'attr_title'  => $item->attr_title,
				'description' => get_post_field( 'post_content', $item->ID, 'raw' ),
				'type'        => $item->type,
				'object'      => $item->object,
				'object_id'   => (int) $item->object_id,
				'url'         => $item->url,
				'parent'      => (int) $item->menu_item_parent,
				'order'       => (int) $item->menu_order,
				'classes'     => array_values( array_filter( (array) $item->classes ) ),
				'target'      => $item->target,
			);
		}
		$data['menus'][] = array(
			'id'        => $menu->term_id,
			'name'      => $menu->name,
			'slug'      => $menu->slug,
			'locations' => array_keys( array_filter( $locations, static fn( $id ) => (int) $id === (int) $menu->term_id ) ),
			'items'     => $items,
		);
	}
	$data['options']['nav_menu_locations'] = $locations;
	$data['options']['polylang_nav_menus'] = function_exists( 'PLL' ) ? ( PLL()->options['nav_menus'] ?? array() ) : array();

	// Setting texts shown on the site. E-mail addresses of the complaints desk stay out.
	foreach ( array( 'blogname', 'blogdescription', 'show_on_front', 'page_on_front', 'page_for_posts', 'gemr_core_org', 'gemr_core_ore_meta', 'gemr_core_layouts', 'gemr_core_lists', 'gemr_core_ui_strings', 'gemr_desk_page_id', 'site_icon' ) as $name ) {
		$data['options'][ $name ] = get_option( $name );
	}
	$complaints = (array) get_option( 'gemr_core_complaints', array() );
	foreach ( $complaints as $key => $value ) {
		if ( is_string( $value ) && false !== strpos( $value, '@' ) ) {
			$complaints[ $key ] = '(e-mail)';
		}
	}
	$data['options']['gemr_core_complaints'] = $complaints;
	$data['options']['theme_mods']           = array(
		'gemr_footer_about'    => get_theme_mod( 'gemr_footer_about', '' ),
		'gemr_emblem'          => get_theme_mod( 'gemr_emblem' ),
		'custom_logo'          => get_theme_mod( 'custom_logo' ),
		'gemr_section_kickers' => get_theme_mod( 'gemr_section_kickers' ),
		'gemr_ore_symbols'     => get_theme_mod( 'gemr_ore_symbols', 'image' ),
	);
	foreach ( array( (int) get_theme_mod( 'gemr_emblem' ), (int) get_theme_mod( 'custom_logo' ), (int) get_option( 'site_icon' ) ) as $id ) {
		$media[] = $id;
	}
	$org = (array) get_option( 'gemr_core_org', array() );
	foreach ( $org as $value ) {
		if ( is_numeric( $value ) && 'attachment' === get_post_type( (int) $value ) ) {
			$media[] = (int) $value;
		}
	}

	// Strings Polylang translates (site name, tagline, setting texts declared in wpml-config.xml).
	if ( class_exists( 'PLL_Admin_Strings' ) ) {
		foreach ( (array) PLL_Admin_Strings::get_strings() as $s ) {
			$data['strings'][] = array(
				'name'    => (string) ( $s['name'] ?? '' ),
				'string'  => (string) ( $s['string'] ?? '' ),
				'context' => (string) ( $s['context'] ?? '' ),
				'en'      => function_exists( 'pll_translate_string' ) ? pll_translate_string( (string) ( $s['string'] ?? '' ), 'en' ) : '',
			);
		}
	}

	foreach ( array_unique( array_filter( $media ) ) as $id ) {
		$att = get_post( $id );
		if ( ! $att || 'attachment' !== $att->post_type ) {
			continue;
		}
		$data['media'][] = array(
			'id'          => $att->ID,
			'title'       => $att->post_title,
			'caption'     => $att->post_excerpt,
			'description' => $att->post_content,
			'alt'         => (string) get_post_meta( $att->ID, '_wp_attachment_image_alt', true ),
			'mime'        => $att->post_mime_type,
			'url'         => wp_get_attachment_url( $att->ID ),
			'parent'      => (int) $att->post_parent,
			'lang'        => gemr_core_tr_lang_of( $att->ID ),
		);
	}
	return $data;
}

/**
 * Writes the export file.
 *
 * @return string|WP_Error File URL.
 */
function gemr_core_tr_export() {
	$folder = gemr_core_tr_folder();
	if ( ! wp_mkdir_p( $folder['dir'] ) ) {
		return new WP_Error( 'gemr_tr_dir', __( 'تعذّر إنشاء مجلد التصدير.', 'gemr-core' ) );
	}
	$json = wp_json_encode( gemr_core_tr_export_data(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
	if ( ! $json || false === file_put_contents( $folder['dir'] . 'source.json', $json ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- one file in uploads.
		return new WP_Error( 'gemr_tr_write', __( 'تعذّر كتابة ملف التصدير.', 'gemr-core' ) );
	}
	if ( function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( 'translation_exported', 'languages', 0 );
	}
	return $folder['url'] . 'source.json';
}

/**
 * Deletes the export file.
 */
function gemr_core_tr_export_delete() {
	$file = gemr_core_tr_folder()['dir'] . 'source.json';
	if ( is_file( $file ) ) {
		wp_delete_file( $file );
	}
}

/**
 * The English version section of Site settings > Languages.
 */
function gemr_core_tr_section() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$folder = gemr_core_tr_folder();
	$exists = is_file( $folder['dir'] . 'source.json' );
	?>
	<h2><?php esc_html_e( 'تجهيز النسخة الإنكليزية', 'gemr-core' ); ?></h2>
	<p><?php esc_html_e( 'تصدير المحتوى العربي المنشور (النصوص والحقول والتصنيفات والقوائم ونصوص الإعدادات والصور) في ملف واحد لترجمته. الملف لا يحوي إلا ما يراه الزوار أصلاً، ويُحذف بعد قراءته.', 'gemr-core' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="gemr-hub-links">
		<input type="hidden" name="action" value="gemr_core_tr_export">
		<?php wp_nonce_field( 'gemr_core_tr_export' ); ?>
		<button type="submit" name="do" value="export" class="button button-primary"><?php esc_html_e( 'تصدير المحتوى العربي', 'gemr-core' ); ?></button>
		<?php if ( $exists ) : ?>
			<a href="<?php echo esc_url( $folder['url'] . 'source.json' ); ?>" target="_blank" rel="noopener"><code>source.json</code></a>
			<button type="submit" name="do" value="delete" class="button-link button-link-delete"><?php esc_html_e( 'حذف ملف التصدير', 'gemr-core' ); ?></button>
		<?php endif; ?>
	</form>
	<?php
}
add_action( 'gemr_core_languages_after', 'gemr_core_tr_section' );

/**
 * Export and delete buttons.
 */
function gemr_core_tr_export_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	check_admin_referer( 'gemr_core_tr_export' );
	$do  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$msg = 'deleted';
	if ( 'export' === $do ) {
		$done = gemr_core_tr_export();
		$msg  = is_wp_error( $done ) ? 'export_failed' : 'exported';
	} else {
		gemr_core_tr_export_delete();
	}
	wp_safe_redirect( gemr_core_page_url( 'gemr-core-languages', array( 'gemr_msg' => $msg ) ) );
	exit;
}
add_action( 'admin_post_gemr_core_tr_export', 'gemr_core_tr_export_action' );

/**
 * The export file is removed by itself a day later if it was not deleted by hand.
 */
function gemr_core_tr_export_expire() {
	$file = gemr_core_tr_folder()['dir'] . 'source.json';
	if ( is_file( $file ) && filemtime( $file ) < time() - DAY_IN_SECONDS ) {
		wp_delete_file( $file );
	}
}
add_action( 'admin_init', 'gemr_core_tr_export_expire' );
