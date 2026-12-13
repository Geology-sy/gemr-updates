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
			'fp'           => gemr_core_tr_fingerprint( $post ),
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
	<h2 id="gemr-tr"><?php esc_html_e( 'تجهيز النسخة الإنكليزية', 'gemr-core' ); ?></h2>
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
	$pack = function_exists( 'pll_languages_list' ) ? gemr_core_tr_pack( 'en' ) : array();
	if ( $pack ) :
		$when   = (array) get_option( 'gemr_core_tr_imported', array() );
		$report = get_transient( 'gemr_core_tr_report_' . get_current_user_id() );
		?>
		<h3><?php esc_html_e( 'النسخة الإنكليزية الجاهزة', 'gemr-core' ); ?></h3>
		<p>
			<?php
			/* translators: 1: number of items, 2: number of terms, 3: date of the Arabic content it was made from. */
			echo esc_html( sprintf( __( 'حزمة الترجمة في الإضافة: %1$s صفحة وعنصراً و%2$s تصنيفاً، مترجمة من المحتوى العربي بتاريخ %3$s.', 'gemr-core' ), number_format_i18n( count( (array) ( $pack['posts'] ?? array() ) ) ), number_format_i18n( count( (array) ( $pack['terms'] ?? array() ) ) ), wp_date( 'j F Y', strtotime( (string) ( $pack['source_generated'] ?? 'now' ) ) ) ) );
			if ( ! empty( $when['en'] ) ) {
				/* translators: %s: date. */
				echo ' ' . esc_html( sprintf( __( 'آخر إنشاء أو تحديث: %s.', 'gemr-core' ), wp_date( 'j F Y H:i', (int) $when['en'] ) ) );
			}
			?>
		</p>
		<p class="description"><?php esc_html_e( 'يُنشئ الصفحات الإنكليزية مربوطة بأصلها العربي (بنفس الصور والملفات والتصنيفات)، والقوائم، وترجمة اسم الموقع ونصوص الإعدادات والصور. إعادة التشغيل آمنة: لا يكرر شيئاً، ويحدّث ما تغيّر في الحزمة فقط. لا يغيّر شيئاً في المحتوى العربي، ولا يُظهر الإنكليزية للزوار.', 'gemr-core' ); ?></p>
		<?php if ( is_array( $report ) ) : ?>
			<?php delete_transient( 'gemr_core_tr_report_' . get_current_user_id() ); ?>
			<div class="notice <?php echo empty( $report['error'] ) ? 'notice-success' : 'notice-error'; ?> inline"><p>
				<?php
				if ( ! empty( $report['error'] ) ) {
					echo esc_html( (string) $report['error'] );
				} else {
					/* translators: 1: created, 2: updated, 3: unchanged, 4: terms, 5: menus. */
					echo esc_html( sprintf( __( 'أُنشئ %1$s، وحُدّث %2$s، وبقي %3$s كما هو. التصنيفات: %4$s. القوائم: %5$s.', 'gemr-core' ), number_format_i18n( (int) $report['created'] ), number_format_i18n( (int) $report['updated'] ), number_format_i18n( (int) $report['same'] ), number_format_i18n( (int) $report['terms'] ), number_format_i18n( (int) $report['menus'] ) ) );
					if ( ! empty( $report['missing'] ) ) {
						echo ' ' . esc_html__( 'لم يُعثر على أصل:', 'gemr-core' ) . ' <code>' . esc_html( implode( ', ', array_slice( (array) $report['missing'], 0, 20 ) ) ) . '</code>';
					}
				}
				?>
			</p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="gemr_core_tr_import">
			<?php wp_nonce_field( 'gemr_core_tr_import' ); ?>
			<?php submit_button( __( 'إنشاء النسخة الإنكليزية أو تحديثها', 'gemr-core' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	endif;
}
add_action( 'gemr_core_languages_after', 'gemr_core_tr_section' );

/* -------------------------------------------------------------------------- */
/* What still needs translating                                               */
/* -------------------------------------------------------------------------- */

/**
 * Fingerprint of what is translated in an item: title, summary, text and its own fields (not the internal ones).
 * The English item keeps the fingerprint of its source as it was translated; a different one means the source changed.
 *
 * @param int|WP_Post $post Item.
 */
function gemr_core_tr_fingerprint( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$meta = array();
	foreach ( gemr_core_tr_meta( get_post_meta( $post->ID ) ) as $key => $value ) {
		if ( '_' !== substr( (string) $key, 0, 1 ) ) {
			$meta[ (string) $key ] = $value;
		}
	}
	ksort( $meta );
	return md5( (string) wp_json_encode( array( $post->post_title, $post->post_excerpt, $post->post_content, $meta ) ) );
}

/**
 * Published items of the main language with no published translation, or changed since they were translated.
 *
 * @param string $lang Language code.
 * @return array{lang:string,checked:int,missing:array,changed:array,unknown:int}
 */
function gemr_core_tr_status( $lang = 'en' ) {
	$lang = sanitize_key( (string) $lang );
	$out  = array(
		'lang'    => $lang,
		'checked' => 0,
		'missing' => array(),
		'changed' => array(),
		'unknown' => 0,
	);
	if ( ! function_exists( 'pll_get_post' ) || ! gemr_core_multilingual() ) {
		return $out;
	}
	$cached = get_transient( 'gemr_core_tr_status_' . $lang );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$default = gemr_core_default_lang();
	// The complaints desk is for officers only and has no translation.
	$skip = array_filter( array( (int) get_option( 'gemr_desk_page_id' ) ) );
	$ids  = get_posts(
		array(
			'post_type'        => gemr_core_tr_scope()['types'],
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'lang'             => $default,
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'orderby'          => 'modified',
			'order'            => 'DESC',
		)
	);
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( in_array( $id, $skip, true ) || (string) pll_get_post_language( $id ) !== $default ) {
			continue;
		}
		++$out['checked'];
		$tr   = (int) pll_get_post( $id, $lang );
		$item = array(
			'id'       => $id,
			'type'     => get_post_type( $id ),
			'title'    => wp_strip_all_tags( get_the_title( $id ) ),
			'url'      => (string) get_permalink( $id ),
			'modified' => (string) get_post_modified_time( 'Y-m-d', true, $id ),
		);
		if ( ! $tr || $tr === $id || 'publish' !== get_post_status( $tr ) ) {
			$out['missing'][] = $item;
			continue;
		}
		$fp = (string) get_post_meta( $tr, '_gemr_tr_source_fp', true );
		if ( '' === $fp ) {
			++$out['unknown']; // Translated by hand: nothing to compare with.
		} elseif ( gemr_core_tr_fingerprint( $id ) !== $fp ) {
			$item['translation'] = (string) get_permalink( $tr );
			$out['changed'][]    = $item;
		}
	}
	set_transient( 'gemr_core_tr_status_' . $lang, $out, 15 * MINUTE_IN_SECONDS );
	return $out;
}

/**
 * Any save can change the list.
 */
function gemr_core_tr_status_flush() {
	foreach ( array_keys( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) ) as $code ) {
		delete_transient( 'gemr_core_tr_status_' . sanitize_key( (string) $code ) );
	}
}
add_action( 'save_post', 'gemr_core_tr_status_flush' );
add_action( 'deleted_post', 'gemr_core_tr_status_flush' );

/**
 * Languages screen: the list of what needs translating.
 */
function gemr_core_tr_status_section() {
	if ( ! current_user_can( 'edit_posts' ) || ! gemr_core_multilingual() ) {
		return;
	}
	$default = gemr_core_default_lang();
	foreach ( array_keys( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) ) as $code ) {
		if ( (string) $code === $default ) {
			continue;
		}
		$status = gemr_core_tr_status( (string) $code );
		$rows   = array_merge(
			array_map( static fn( $x ) => $x + array( 'why' => __( 'تغيّر بعد الترجمة', 'gemr-core' ) ), $status['changed'] ),
			array_map( static fn( $x ) => $x + array( 'why' => __( 'بلا ترجمة', 'gemr-core' ) ), $status['missing'] )
		);
		?>
		<h2 id="gemr-tr-status"><?php echo esc_html( sprintf( /* translators: %s: language code. */ __( 'محتوى يحتاج ترجمة (%s)', 'gemr-core' ), strtoupper( (string) $code ) ) ); ?></h2>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: items checked, 2: changed, 3: missing. */
					__( 'فُحص %1$s عنصراً منشوراً: %2$s تغيّر بعد ترجمته، و%3$s بلا ترجمة. القائمة تُرسل أيضاً في الفحص الأسبوعي.', 'gemr-core' ),
					number_format_i18n( (int) $status['checked'] ),
					number_format_i18n( count( $status['changed'] ) ),
					number_format_i18n( count( $status['missing'] ) )
				)
			);
			?>
		</p>
		<?php if ( $rows ) : ?>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr><th><?php esc_html_e( 'العنصر', 'gemr-core' ); ?></th><th><?php esc_html_e( 'الحالة', 'gemr-core' ); ?></th><th><?php esc_html_e( 'آخر تعديل', 'gemr-core' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( array_slice( $rows, 0, 100 ) as $row ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $row['title'] ); ?></a> · <a href="<?php echo esc_url( (string) get_edit_post_link( (int) $row['id'] ) ); ?>"><?php esc_html_e( 'تحرير', 'gemr-core' ); ?></a></td>
						<td>
							<?php echo esc_html( $row['why'] ); ?>
							<?php if ( ! empty( $row['translation'] ) ) : ?>
								· <a href="<?php echo esc_url( $row['translation'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'الترجمة', 'gemr-core' ); ?></a>
								· <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'gemr_core_tr_mark', 'id' => (int) $row['id'], 'lang' => (string) $code ), admin_url( 'admin-post.php' ) ), 'gemr_core_tr_mark_' . (int) $row['id'] ) ); ?>"><?php esc_html_e( 'الترجمة لا تحتاج تغييراً', 'gemr-core' ); ?></a>
							<?php endif; ?>
						</td>
						<td><bdi><?php echo esc_html( $row['modified'] ); ?></bdi></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	}
}
add_action( 'gemr_core_languages_after', 'gemr_core_tr_status_section', 20 );

/**
 * "The translation needs no change": after an Arabic edit that does not touch the meaning (a typo, spacing),
 * the translation is recorded as made from the Arabic as it is now.
 */
function gemr_core_tr_mark() {
	$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked just below.
	$lang = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	check_admin_referer( 'gemr_core_tr_mark_' . $id );
	$tr = $id && function_exists( 'pll_get_post' ) ? (int) pll_get_post( $id, $lang ) : 0;
	if ( ! $tr || $tr === $id || ! current_user_can( 'edit_post', $tr ) ) {
		wp_die( esc_html__( 'لا تملك صلاحية تعديل هذه الترجمة.', 'gemr-core' ), 403 );
	}
	update_post_meta( $tr, '_gemr_tr_source_fp', gemr_core_tr_fingerprint( $id ) );
	gemr_core_tr_status_flush();
	if ( function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( 'translation_marked', get_post_type( $id ), $id, array( 'translation' => $tr ) );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=gemr-core-languages#gemr-tr-status' ) );
	exit;
}
add_action( 'admin_post_gemr_core_tr_mark', 'gemr_core_tr_mark' );

/**
 * The same list for the weekly check (published items only: what visitors can already see).
 */
function gemr_core_tr_status_route() {
	register_rest_route(
		'gemr/v1',
		'/translation-status',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => static function ( WP_REST_Request $request ) {
				$lang = sanitize_key( (string) ( $request->get_param( 'lang' ) ? $request->get_param( 'lang' ) : 'en' ) );
				$keep = static fn( $x ) => array_intersect_key( $x, array_flip( array( 'title', 'url', 'translation', 'modified', 'type' ) ) );
				$s    = gemr_core_tr_status( $lang );
				return rest_ensure_response(
					array(
						'lang'    => $s['lang'],
						'checked' => $s['checked'],
						'unknown' => $s['unknown'],
						'changed' => array_map( $keep, $s['changed'] ),
						'missing' => array_map( $keep, $s['missing'] ),
					)
				);
			},
		)
	);
}
add_action( 'rest_api_init', 'gemr_core_tr_status_route' );

/**
 * Import button.
 */
function gemr_core_tr_import_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	check_admin_referer( 'gemr_core_tr_import' );
	gemr_core_backup_run( 'import' ); // A backup first; the import goes ahead even if it fails (the screen shows why).
	set_transient( 'gemr_core_tr_report_' . get_current_user_id(), gemr_core_tr_import( 'en' ), 10 * MINUTE_IN_SECONDS );
	wp_safe_redirect( gemr_core_page_url( 'gemr-core-languages' ) . '#gemr-tr' );
	exit;
}
add_action( 'admin_post_gemr_core_tr_import', 'gemr_core_tr_import_action' );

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

/* -------------------------------------------------------------------------
 * Import: data/<lang>/pack.json -> linked translations (posts, terms, menus,
 * Polylang strings, image texts, governorate profiles, ore names).
 * ---------------------------------------------------------------------- */

/**
 * The translation pack shipped with the plugin.
 *
 * @param string $lang Language code.
 * @return array<string,mixed>
 */
function gemr_core_tr_pack( $lang = 'en' ) {
	$file = GEMR_CORE_DIR . 'data/' . sanitize_key( $lang ) . '/pack.json';
	if ( ! is_readable( $file ) ) {
		return array();
	}
	$pack = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- bundled file.
	return is_array( $pack ) ? $pack : array();
}

/**
 * The item in the main language with this type and slug.
 *
 * @param string $type Post type.
 * @param string $slug Slug.
 */
function gemr_core_tr_source_post( $type, $slug ) {
	$default = gemr_core_default_lang();
	$ids     = get_posts(
		array(
			'post_type'        => $type,
			'name'             => $slug,
			'post_status'      => array( 'publish', 'future', 'private', 'draft', 'pending' ),
			'posts_per_page'   => 10,
			'fields'           => 'ids',
			'lang'             => '',
			'suppress_filters' => true,
		)
	);
	foreach ( $ids as $id ) {
		if ( (string) pll_get_post_language( (int) $id ) === $default ) {
			return get_post( (int) $id );
		}
	}
	return null;
}

/**
 * The term in the main language with this taxonomy and slug.
 *
 * @param string $tax  Taxonomy.
 * @param string $slug Slug (as stored, possibly percent-encoded).
 */
function gemr_core_tr_source_term( $tax, $slug ) {
	$default = gemr_core_default_lang();
	$terms   = get_terms(
		array(
			'taxonomy'   => $tax,
			'slug'       => $slug,
			'hide_empty' => false,
			'lang'       => '',
		)
	);
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		if ( (string) pll_get_term_language( $term->term_id ) === $default ) {
			return $term;
		}
	}
	return null;
}

/**
 * Links a new term to its source as a translation.
 *
 * @param int    $source Source term id.
 * @param int    $id     Translation id.
 * @param string $lang   Language.
 */
function gemr_core_tr_link_term( $source, $id, $lang ) {
	pll_set_term_language( $id, $lang );
	$group          = (array) pll_get_term_translations( $source );
	$group[ $lang ] = $id;
	$group[ gemr_core_default_lang() ] = $source;
	pll_save_term_translations( $group );
}

/**
 * Translation of a term, created when missing.
 *
 * @param WP_Term $source Source term.
 * @param string  $lang   Language.
 * @param string  $name   Name in that language.
 * @param string  $slug   Slug in that language.
 * @param string  $desc   Description.
 * @return int Term id, 0 on failure.
 */
function gemr_core_tr_term( $source, $lang, $name, $slug, $desc = '' ) {
	$id     = (int) pll_get_term( $source->term_id, $lang );
	$parent = $source->parent ? (int) pll_get_term( $source->parent, $lang ) : 0;
	if ( $id && $id !== (int) $source->term_id ) {
		wp_update_term(
			$id,
			$source->taxonomy,
			array(
				'name'        => $name,
				'slug'        => $slug,
				'description' => $desc,
				'parent'      => $parent,
			)
		);
		return $id;
	}
	$made = wp_insert_term(
		$name,
		$source->taxonomy,
		array(
			'slug'        => $slug,
			'description' => $desc,
			'parent'      => $parent,
		)
	);
	if ( is_wp_error( $made ) ) {
		$id = (int) $made->get_error_data( 'term_exists' );
		if ( ! $id || $id === (int) $source->term_id ) {
			return 0;
		}
		// A term with this name already exists: reuse it if it is not a translation of something else
		// (e.g. the term of an English page imported from the old site and given the main language).
		if ( (string) pll_get_term_language( $id ) === gemr_core_default_lang() && count( (array) pll_get_term_translations( $id ) ) > 1 ) {
			return 0;
		}
		wp_update_term(
			$id,
			$source->taxonomy,
			array(
				'slug'        => $slug,
				'description' => $desc,
				'parent'      => $parent,
			)
		);
	} else {
		$id = (int) $made['term_id'];
	}
	gemr_core_tr_link_term( $source->term_id, $id, $lang );
	return $id;
}

/**
 * Internal addresses of a text in another language (/ores/ -> /en/ores/, a page -> its translation).
 *
 * @param string $text Content or attribute JSON.
 * @param string $lang Language.
 */
function gemr_core_tr_localize_links( $text, $lang ) {
	$home     = untrailingslashit( (string) get_option( 'home' ) );
	$language = PLL()->model->get_language( $lang );
	if ( ! $language || '' === $home ) {
		return $text;
	}
	$pattern = '#' . preg_quote( $home, '#' ) . '(/[^"\'\s<>\\\\]*)?#';
	return (string) preg_replace_callback(
		$pattern,
		static function ( $m ) use ( $home, $lang, $language ) {
			$url  = $m[0];
			$path = $m[1] ?? '';
			if ( 0 === strpos( $path, '/wp-content/' ) || 0 === strpos( $path, '/wp-json/' ) || preg_match( '#^/' . preg_quote( $lang, '#' ) . '(/|$)#', $path ) ) {
				return $url;
			}
			$id = url_to_postid( $url );
			if ( $id ) {
				$tr = (int) pll_get_post( $id, $lang );
				if ( $tr && 'publish' === get_post_status( $tr ) ) {
					return (string) get_permalink( $tr );
				}
			}
			return (string) PLL()->links_model->switch_language_in_link( $url, $language );
		},
		$text
	);
}

/**
 * Creates or updates the translation of one item of the pack.
 *
 * @param array<string,mixed> $row    Pack item.
 * @param string              $lang   Language.
 * @param bool                $force  Rewrite even when the pack row has not changed.
 * @param array<string,mixed> $report Report, counts added here.
 * @return int Translation id, or 0.
 */
function gemr_core_tr_import_post( array $row, $lang, $force, array &$report ) {
	$default = gemr_core_default_lang();
	$fields  = gemr_core_fields();
	$sync    = function_exists( 'gemr_core_sync_map' ) ? gemr_core_sync_map() : array();
	$skip    = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_gemr_legacy_path', '_gemr_approved_at', '_gemr_approved_by', '_gemr_reviewed_at', '_gemr_reviewed_by', '_gemr_term_id', '_gemr_import_key', '_gemr_tr_hash', '_gemr_tr_source', '_gemr_tr_source_fp', '_gemr_lang', '_gemr_translation_of', '_encloseme', '_pingme' );

	$source = gemr_core_tr_source_post( (string) $row['type'], (string) $row['source'] );
	if ( ! $source ) {
		$report['missing'][] = $row['type'] . ':' . $row['source'];
		return 0;
	}
	$hash = md5( (string) wp_json_encode( $row ) );
	$id   = (int) pll_get_post( $source->ID, $lang );
	if ( $id === (int) $source->ID ) {
		$id = 0;
	}
	if ( $id && ! $force && get_post_meta( $id, '_gemr_tr_hash', true ) === $hash ) {
		++$report['same'];
		if ( '' === (string) get_post_meta( $id, '_gemr_tr_source_fp', true ) ) {
			update_post_meta( $id, '_gemr_tr_source_fp', (string) ( $row['source_fp'] ?? gemr_core_tr_fingerprint( $source ) ) );
		}
		return $id;
	}
	$is_new  = ! $id;
	$postarr = array(
		'post_type'      => $source->post_type,
		'post_title'     => (string) $row['title'],
		'post_name'      => (string) $row['slug'],
		'post_content'   => (string) $row['content'],
		'post_excerpt'   => (string) $row['excerpt'],
		'post_status'    => $is_new ? 'draft' : $source->post_status,
		'post_author'    => (int) $source->post_author,
		'post_date'      => $source->post_date,
		'post_date_gmt'  => $source->post_date_gmt,
		'menu_order'     => (int) $source->menu_order,
		'post_parent'    => $source->post_parent ? (int) pll_get_post( $source->post_parent, $lang ) : 0,
		'comment_status' => $source->comment_status,
		'ping_status'    => $source->ping_status,
	);
	if ( $id ) {
		$postarr['ID'] = $id;
	}
	$id = wp_insert_post( wp_slash( $postarr ), true );
	if ( is_wp_error( $id ) ) {
		$report['missing'][] = $row['type'] . ':' . $row['source'] . ' (' . $id->get_error_message() . ')';
		return 0;
	}
	pll_set_post_language( $id, $lang );
	$group             = (array) pll_get_post_translations( $source->ID );
	$group[ $default ] = $source->ID;
	$group[ $lang ]    = $id;
	pll_save_post_translations( $group );

	// Fields: translated values from the pack, the others copied; links to other items follow their translation.
	$type_fields = (array) ( $fields[ $source->post_type ] ?? array() );
	foreach ( gemr_core_tr_meta( get_post_meta( $source->ID ) ) as $key => $value ) {
		if ( in_array( $key, $skip, true ) || 0 === strpos( $key, '_gemr_tr_' ) ) {
			continue;
		}
		if ( array_key_exists( $key, (array) $row['meta'] ) ) {
			$value = $row['meta'][ $key ];
		} elseif ( 'post' === ( $type_fields[ $key ]['type'] ?? '' ) && is_numeric( $value ) ) {
			$value = (int) pll_get_post( (int) $value, $lang ) ?: $value;
		} elseif ( 'posts' === ( $type_fields[ $key ]['type'] ?? '' ) && is_array( $value ) ) {
			$value = array_map( static fn( $v ) => (int) pll_get_post( (int) $v, $lang ) ?: (int) $v, $value );
		}
		update_post_meta( $id, $key, is_string( $value ) ? wp_slash( $value ) : $value );
	}
	foreach ( (array) $row['meta'] as $key => $value ) {
		if ( ! metadata_exists( 'post', $source->ID, $key ) ) {
			update_post_meta( $id, $key, is_string( $value ) ? wp_slash( $value ) : $value );
		}
	}

	// Ores and directorates have a term of their own; it is made here, so the automatic one is not.
	if ( isset( $sync[ $source->post_type ] ) ) {
		$tax       = $sync[ $source->post_type ];
		$src_term  = (int) get_post_meta( $source->ID, '_gemr_term_id', true );
		$src_term  = $src_term ? get_term( $src_term, $tax ) : null;
		$term_id   = $src_term instanceof WP_Term ? gemr_core_tr_term( $src_term, $lang, (string) $row['title'], $src_term->slug . '-' . $lang ) : 0;
		if ( $term_id ) {
			update_post_meta( $id, '_gemr_term_id', $term_id );
			update_term_meta( $term_id, '_gemr_post_id', $id );
		}
	}

	// Terms: the translation of each term of the source.
	foreach ( get_object_taxonomies( $source->post_type ) as $tax ) {
		if ( in_array( $tax, array( 'language', 'post_translations' ), true ) ) {
			continue;
		}
		$ids = wp_get_object_terms( $source->ID, $tax, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $ids ) ) {
			continue;
		}
		$mapped = array_values( array_filter( array_map( static fn( $t ) => (int) pll_get_term( (int) $t, $lang ), $ids ) ) );
		wp_set_object_terms( $id, $mapped, $tax );
	}

	if ( $is_new && 'draft' !== $source->post_status ) {
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => $source->post_status,
			)
		);
	}
	update_post_meta( $id, '_gemr_tr_hash', $hash );
	update_post_meta( $id, '_gemr_tr_source', $source->ID );
	// What the translation was made from: the export's fingerprint when the pack has it, else the source as it is now.
	update_post_meta( $id, '_gemr_tr_source_fp', (string) ( $row['source_fp'] ?? gemr_core_tr_fingerprint( $source ) ) );
	++$report[ $is_new ? 'created' : 'updated' ];
	return $id;
}

/**
 * Texts of one image or file (title, alternative text, caption) in a language, from a pack row.
 *
 * @param array<string,mixed> $row  Pack media row (file, title, alt, caption).
 * @param string              $lang Language.
 * @return bool Whether the file was found.
 */
function gemr_core_tr_import_media( array $row, $lang ) {
	$found = get_posts(
		array(
			'post_type'        => 'attachment',
			'post_status'      => 'inherit',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'meta_key'         => '_wp_attached_file', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a few files, once.
			'meta_value'       => (string) $row['file'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- a few files, once.
			'suppress_filters' => true,
		)
	);
	if ( $found ) {
		$i18n          = get_post_meta( (int) $found[0], '_gemr_i18n', true );
		$i18n          = is_array( $i18n ) ? array_filter( $i18n, 'is_array' ) : array();
		$i18n[ $lang ] = array_filter(
			array(
				'title'   => (string) ( $row['title'] ?? '' ),
				'alt'     => (string) ( $row['alt'] ?? '' ),
				'caption' => (string) ( $row['caption'] ?? '' ),
			)
		);
		update_post_meta( (int) $found[0], '_gemr_i18n', $i18n );
		return true;
	}
	return false;
}

/**
 * Creates or updates every translation of the pack.
 *
 * @param string $lang  Language of the pack.
 * @param bool   $force Rewrite items even when the pack has not changed.
 * @return array<string,mixed> Report.
 */
function gemr_core_tr_import( $lang = 'en', $force = false ) {
	$report = array(
		'created' => 0,
		'updated' => 0,
		'same'    => 0,
		'terms'   => 0,
		'menus'   => 0,
		'strings' => 0,
		'media'   => 0,
		'missing' => array(),
	);
	if ( ! function_exists( 'pll_set_post_language' ) || ! PLL()->model->get_language( $lang ) ) {
		$report['error'] = __( 'أضف اللغة في Polylang أولاً.', 'gemr-core' );
		return $report;
	}
	$pack = gemr_core_tr_pack( $lang );
	if ( ! $pack ) {
		$report['error'] = __( 'لا توجد حزمة ترجمة لهذه اللغة.', 'gemr-core' );
		return $report;
	}
	wp_raise_memory_limit( 'admin' );
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- one-off import of a few hundred items.
	}
	gemr_core_writing_lang( $lang );
	wp_defer_term_counting( true );

	// 1. Terms (governorates, news categories, legislation and publication types).
	foreach ( (array) ( $pack['terms'] ?? array() ) as $row ) {
		$source = gemr_core_tr_source_term( (string) $row['taxonomy'], (string) $row['source'] );
		if ( ! $source ) {
			$report['missing'][] = $row['taxonomy'] . ':' . $row['source'];
			continue;
		}
		$id = gemr_core_tr_term( $source, $lang, (string) $row['name'], (string) $row['slug'], (string) ( $row['description'] ?? '' ) );
		if ( $id ) {
			++$report['terms'];
			if ( 'gemr_governorate' === $source->taxonomy && ! empty( $pack['gov_profiles'][ $source->slug ] ) ) {
				update_term_meta( $id, '_gemr_gov_profile', $pack['gov_profiles'][ $source->slug ] );
			}
		}
	}

	// 2. Items: ores and directorates first (their terms are used by the other items), pages last.
	$rank  = array(
		'gemr_ore'  => 0,
		'gemr_unit' => 1,
		'page'      => 9,
	);
	$posts = (array) ( $pack['posts'] ?? array() );
	usort( $posts, static fn( $a, $b ) => ( $rank[ $a['type'] ] ?? 5 ) <=> ( $rank[ $b['type'] ] ?? 5 ) );
	$done  = array();
	foreach ( $posts as $row ) {
		$id = gemr_core_tr_import_post( (array) $row, $lang, $force, $report );
		if ( $id ) {
			$done[ $id ] = true;
		}
	}

	// 3. Links inside the new texts point to the same language.
	foreach ( array_keys( $done ) as $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		$content = gemr_core_tr_localize_links( $post->post_content, $lang );
		if ( $content !== $post->post_content ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_content' => $content,
					)
				)
			);
		}
	}

	// 4. Texts of images and files (title, alternative text, caption) for this language.
	foreach ( (array) ( $pack['media'] ?? array() ) as $row ) {
		if ( gemr_core_tr_import_media( (array) $row, $lang ) ) {
			++$report['media'];
		}
	}

	// 5. Ore names and kinds on the maps.
	$ore_i18n          = (array) get_option( 'gemr_core_ore_meta_i18n', array() );
	$ore_i18n[ $lang ] = (array) ( $pack['ore_meta'] ?? array() );
	update_option( 'gemr_core_ore_meta_i18n', $ore_i18n, false );

	// 6. Menus: a copy of each menu of the main language, pointing to the translations.
	$report['menus'] = gemr_core_tr_menus( (array) ( $pack['menus'] ?? array() ), $lang );

	// 7. Strings Polylang translates (site name, tagline, setting texts).
	$strings = (array) ( $pack['strings'] ?? array() );
	$org     = (array) get_option( 'gemr_core_org', array() );
	foreach ( array( 'complaints', 'track' ) as $key ) {
		if ( ! empty( $org[ $key ] ) ) {
			$strings[ (string) $org[ $key ] ] = gemr_core_tr_localize_links( (string) $org[ $key ], $lang );
		}
	}
	if ( class_exists( 'PLL_MO' ) && $strings ) {
		$language = PLL()->model->get_language( $lang );
		$mo       = new PLL_MO();
		$mo->import_from_db( $language );
		foreach ( $strings as $original => $translation ) {
			$mo->add_entry( $mo->make_entry( (string) $original, (string) $translation ) );
			++$report['strings'];
		}
		$mo->export_to_db( $language );
	}

	wp_defer_term_counting( false );
	gemr_core_writing_lang( '' );
	update_option( 'gemr_core_tr_imported', array( $lang => time() ) + (array) get_option( 'gemr_core_tr_imported', array() ), false );
	gemr_core_tr_status_flush();
	if ( function_exists( 'gemr_core_cache_flush' ) ) {
		gemr_core_cache_flush();
	}
	if ( function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( 'translation_imported', 'languages', 0, array_diff_key( $report, array( 'missing' => 1 ) ) );
	}
	return $report;
}

/**
 * Menus of a language: one per menu of the main language, same order, items pointing to translations.
 *
 * @param array<int,array<string,mixed>> $rows Pack menus (English names and item titles, in the source order).
 * @param string                         $lang Language.
 * @return int Menus written.
 */
function gemr_core_tr_menus( array $rows, $lang ) {
	$default   = gemr_core_default_lang();
	$theme     = get_stylesheet();
	$nav_menus = (array) PLL()->options->get( 'nav_menus' );
	$locations = get_nav_menu_locations();
	$made      = (array) get_option( 'gemr_core_tr_menus', array() );
	$count     = 0;
	foreach ( $rows as $row ) {
		$loc = (string) ( $row['locations'][0] ?? '' );
		if ( '' === $loc ) {
			continue;
		}
		$source = (int) ( $nav_menus[ $theme ][ $loc ][ $default ] ?? 0 );
		if ( ! $source ) {
			$source = (int) ( $locations[ $loc ] ?? 0 );
		}
		if ( ! $source || ! is_nav_menu( $source ) ) {
			continue;
		}
		$menu_id = (int) ( $made[ $lang ][ $loc ] ?? 0 );
		if ( ! $menu_id || ! is_nav_menu( $menu_id ) ) {
			$menu_id = wp_create_nav_menu( (string) $row['name'] );
			if ( is_wp_error( $menu_id ) ) {
				$existing = wp_get_nav_menu_object( (string) $row['name'] );
				$menu_id  = $existing ? (int) $existing->term_id : 0;
			}
		}
		if ( ! $menu_id ) {
			continue;
		}
		$object = wp_get_nav_menu_object( $menu_id );
		if ( $object && $object->name !== (string) $row['name'] ) {
			wp_update_nav_menu_object( $menu_id, array( 'menu-name' => (string) $row['name'] ) ); // Footer columns show the menu name.
		}
		foreach ( (array) wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) ) as $old ) {
			wp_delete_post( $old->ID, true );
		}
		$items  = (array) wp_get_nav_menu_items( $source, array( 'post_status' => 'any' ) );
		$titles = (array) ( $row['items'] ?? array() );
		$map    = array();
		foreach ( array_values( $items ) as $i => $item ) {
			$title = (string) ( $titles[ $i ]['title'] ?? '' );
			$args  = array(
				'menu-item-title'     => $title,
				'menu-item-attr-title' => (string) ( $titles[ $i ]['attr_title'] ?? '' ),
				'menu-item-type'      => $item->type,
				'menu-item-object'    => $item->object,
				'menu-item-parent-id' => (int) ( $map[ (int) $item->menu_item_parent ] ?? 0 ),
				'menu-item-position'  => (int) $item->menu_order,
				'menu-item-classes'   => implode( ' ', array_filter( (array) $item->classes ) ),
				'menu-item-target'    => $item->target,
				'menu-item-status'    => 'publish',
			);
			if ( 'post_type' === $item->type ) {
				$tr = (int) pll_get_post( (int) $item->object_id, $lang );
				if ( ! $tr ) {
					continue; // No translation of that page yet.
				}
				$args['menu-item-object-id'] = $tr;
			} elseif ( 'taxonomy' === $item->type ) {
				$tr = (int) pll_get_term( (int) $item->object_id, $lang );
				if ( ! $tr ) {
					continue;
				}
				$args['menu-item-object-id'] = $tr;
			} elseif ( 'custom' === $item->type ) {
				$args['menu-item-url'] = gemr_core_tr_localize_links( (string) $item->url, $lang );
			}
			$new = wp_update_nav_menu_item( $menu_id, 0, $args );
			if ( ! is_wp_error( $new ) ) {
				$map[ (int) $item->ID ] = (int) $new;
			}
		}
		$nav_menus[ $theme ][ $loc ][ $default ] = $source;
		$nav_menus[ $theme ][ $loc ][ $lang ]    = $menu_id;
		$made[ $lang ][ $loc ]                   = $menu_id;
		++$count;
	}
	PLL()->options->set( 'nav_menus', $nav_menus );
	PLL()->options->save();
	update_option( 'gemr_core_tr_menus', $made, false );
	return $count;
}

/**
 * Title, alternative text and caption of an image or file in the language of the page.
 *
 * @param int    $id   Attachment id.
 * @param string $part title, alt or caption.
 */
function gemr_core_media_text( $id, $part ) {
	if ( is_admin() || ! function_exists( 'gemr_core_default_lang' ) ) {
		return '';
	}
	$lang = gemr_core_lang();
	if ( '' === $lang || gemr_core_default_lang() === $lang ) {
		return '';
	}
	$i18n = get_post_meta( (int) $id, '_gemr_i18n', true );
	return is_array( $i18n ) ? (string) ( $i18n[ $lang ][ $part ] ?? '' ) : '';
}

/**
 * File titles in download lists.
 *
 * @param string $title Title.
 * @param int    $id    Post id.
 */
function gemr_core_media_title( $title, $id = 0 ) {
	if ( $id && 'attachment' === get_post_type( (int) $id ) ) {
		$text = gemr_core_media_text( (int) $id, 'title' );
		return '' !== $text ? $text : $title;
	}
	return $title;
}
add_filter( 'the_title', 'gemr_core_media_title', 10, 2 );

/**
 * Alternative text of images.
 *
 * @param array<string,string> $attr       Attributes.
 * @param WP_Post              $attachment Image.
 */
function gemr_core_media_alt( $attr, $attachment ) {
	$text = gemr_core_media_text( (int) $attachment->ID, 'alt' );
	if ( '' !== $text ) {
		$attr['alt'] = $text;
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'gemr_core_media_alt', 10, 2 );

/**
 * Captions of images.
 *
 * @param string $caption Caption.
 * @param int    $id      Image id.
 */
function gemr_core_media_caption( $caption, $id ) {
	$text = gemr_core_media_text( (int) $id, 'caption' );
	return '' !== $text ? $text : $caption;
}
add_filter( 'wp_get_attachment_caption', 'gemr_core_media_caption', 10, 2 );

/**
 * Ore names and kinds on the maps in the language of the page (the dashboard keeps the main language).
 *
 * @param array<string,array<string,mixed>> $meta Ore data.
 * @return array<string,array<string,mixed>>
 */
function gemr_core_ore_meta_localized( $meta ) {
	if ( is_admin() || ! function_exists( 'gemr_core_default_lang' ) ) {
		return $meta;
	}
	$lang = gemr_core_lang();
	if ( '' === gemr_core_default_lang() || gemr_core_default_lang() === $lang ) {
		return $meta;
	}
	$i18n = (array) ( get_option( 'gemr_core_ore_meta_i18n', array() )[ $lang ] ?? array() );
	foreach ( $meta as $key => $row ) {
		if ( ! empty( $i18n[ $key ]['name'] ) ) {
			$meta[ $key ]['ar'] = (string) $i18n[ $key ]['name']; // "ar" is the display name field.
		} elseif ( ! empty( $row[ $lang ] ) ) {
			$meta[ $key ]['ar'] = (string) $row[ $lang ];
		}
		if ( ! empty( $i18n[ $key ]['class'] ) ) {
			$meta[ $key ]['class'] = (string) $i18n[ $key ]['class'];
		}
	}
	return $meta;
}
add_filter( 'gemr_core_ore_meta', 'gemr_core_ore_meta_localized' );

/**
 * One-time fix (weekly check of 13 December 2026), run on the first request after the deploy:
 * 1. The tender of 2 November («إعلان طلب عروض داخلي») had only a scan of the notice: it gets a title that
 *    says what is requested, the notice as text above the scan, an alternative text, and its fields (number,
 *    closing date, type, price of the documents), read from the signed notice. Done only while its text is
 *    still the scan alone, and only empty fields are filled.
 * 2. Its English version and the English version of the solar power tender (published, not translated) are
 *    written from the translation pack, the same way the import button writes them.
 * Not run for a signed-in user who cannot publish, so the publishing workflow does not hold the translation.
 */
function gemr_core_tenders_fix_2613() {
	if ( '1' === get_option( 'gemr_core_tenders_fix_2613' ) || ! function_exists( 'pll_get_post' ) || ! gemr_core_backup_ready() ) {
		return;
	}
	if ( is_user_logged_in() && ! current_user_can( 'gemr_approve' ) ) {
		return;
	}
	$done = array();
	$old  = gemr_core_tr_source_post( 'gemr_tender', 'internal-rfq-2026-11' );
	if ( $old && false === strpos( $old->post_content, '<p' ) && preg_match( '/<!-- wp:image .*?<!-- \/wp:image -->/s', $old->post_content, $scan ) ) {
		$alt   = 'صورة الإعلان الرسمي الموقّع لطلب العروض الداخلي للمرة الثانية لتوريد 5 أجهزة طبوغرافية';
		$image = preg_replace( '/ alt="[^"]*"/', ' alt="' . esc_attr( $alt ) . '"', $scan[0], 1 );
		$p     = static fn( $t ) => "<!-- wp:paragraph -->\n<p>" . $t . "</p>\n<!-- /wp:paragraph -->";
		$h     = static fn( $t ) => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $t . "</h2>\n<!-- /wp:heading -->";
		$li    = static fn( $t ) => "<!-- wp:list-item -->\n<li>" . $t . "</li>\n<!-- /wp:list-item -->";
		$text  = implode(
			"\n\n",
			array(
				$p( 'تعلن المؤسسة العامة للجيولوجيا والثروة المعدنية عن إجراء <strong>طلب عروض داخلي للمرة الثانية بالسرعة الكلية</strong>، بالظرف المختوم، لتوريد <strong>أجهزة طبوغرافية عدد 5</strong>، وفق الشروط الآتية.' ),
				$h( 'شروط الإعلان' ),
				"<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $li( '<strong>التأمينات المؤقتة:</strong> 450,000 ل.س.' ) . $li( '<strong>التأمينات النهائية:</strong> 10% من قيمة الإحالة.' ) . $li( '<strong>مدة التنفيذ:</strong> 45 يوماً من تاريخ أمر المباشرة.' ) . $li( '<strong>مدة الارتباط بالعرض:</strong> 60 يوماً من تاريخ الإغلاق.' ) . "</ul>\n<!-- /wp:list -->",
				$h( 'تقديم العروض' ),
				$p( 'تُقدَّم العروض إلى <strong>الديوان العام</strong> في المؤسسة العامة للجيولوجيا والثروة المعدنية، في مجمع عدرا، مفرق حفير، الطابق الأول، وذلك حتى <strong>الساعة 14:30 من يوم 10 تشرين الثاني 2026</strong>.' ),
				$h( 'دفاتر الشروط' ),
				$p( 'يمكن الحصول على دفاتر الشروط الفنية والحقوقية والمالية الخاصة بهذا الإعلان من <strong>دائرة العقود</strong> في مبنى المؤسسة في عدرا، لقاء مبلغ 500 ل.س.' ),
				$p( 'دمشق في 1 تشرين الثاني 2026، المدير العام: الجيولوجي سراج الحريري.' ),
				$h( 'نسخة الإعلان الموقّعة' ),
				$image,
			)
		);
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $old->ID,
					'post_title'   => 'طلب عروض داخلي للمرة الثانية لتوريد 5 أجهزة طبوغرافية',
					'post_content' => $text,
					'post_excerpt' => '' !== trim( $old->post_excerpt ) ? $old->post_excerpt : 'طلب عروض داخلي للمرة الثانية، بالظرف المختوم، لتوريد 5 أجهزة طبوغرافية. أُغلق في 10 تشرين الثاني 2026.',
				)
			)
		);
		$fields = array(
			'gemr_ref_no'      => '18/ع',
			'gemr_close_date'  => '2026-11-10',
			'gemr_tender_type' => 'طلب عروض داخلي للمرة الثانية بالسرعة الكلية',
			'gemr_book_price'  => '500 ل.س',
		);
		foreach ( $fields as $key => $value ) {
			if ( '' === trim( (string) get_post_meta( $old->ID, $key, true ) ) ) {
				update_post_meta( $old->ID, $key, $value );
			}
		}
		if ( preg_match( '/"id":(\d+)/', $scan[0], $m ) && '' === (string) get_post_meta( (int) $m[1], '_wp_attachment_image_alt', true ) ) {
			update_post_meta( (int) $m[1], '_wp_attachment_image_alt', $alt );
		}
		$done[] = $old->ID;
	}

	$pack   = gemr_core_tr_pack( 'en' );
	$report = array(
		'created' => 0,
		'updated' => 0,
		'same'    => 0,
		'missing' => array(),
	);
	gemr_core_writing_lang( 'en' );
	foreach ( (array) ( $pack['posts'] ?? array() ) as $row ) {
		if ( 'gemr_tender' === ( $row['type'] ?? '' ) && in_array( $row['source'] ?? '', array( 'internal-rfq-2026-11', 'internal-rfq-solar-2026-12' ), true ) ) {
			$id = gemr_core_tr_import_post( (array) $row, 'en', true, $report );
			if ( $id ) {
				$done[] = $id;
			}
		}
	}
	foreach ( array( '18', '816' ) as $key ) {
		if ( isset( $pack['media'][ $key ] ) ) {
			gemr_core_tr_import_media( (array) $pack['media'][ $key ], 'en' );
		}
	}
	gemr_core_writing_lang( '' );

	update_option( 'gemr_core_tenders_fix_2613', '1', true );
	gemr_core_tr_status_flush();
	gemr_core_cache_flush();
	if ( function_exists( 'gemr_core_audit' ) ) {
		gemr_core_audit( 'tenders_fixed', 'gemr_tender', 0, array( 'posts' => implode( ',', $done ) ) + array_diff_key( $report, array( 'missing' => 1 ) ) );
	}
}
add_action( 'init', 'gemr_core_tenders_fix_2613', 25 );
