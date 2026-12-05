<?php
/**
 * Edit-screen panel for the custom fields. Plain PHP meta box: no build step, works in the block editor.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add the panel to every post type that has fields.
 */
function gemr_core_add_meta_boxes() {
	foreach ( array_keys( gemr_core_fields() ) as $post_type ) {
		add_meta_box(
			'gemr-core-fields',
			__( 'بيانات العنصر', 'gemr-core' ),
			'gemr_core_render_meta_box',
			$post_type,
			'normal',
			'high',
			array( '__block_editor_compatible_meta_box' => true )
		);
	}
}
add_action( 'add_meta_boxes', 'gemr_core_add_meta_boxes' );

/**
 * Assets for the panel (media picker).
 *
 * @param string $hook Admin page hook.
 */
function gemr_core_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! isset( gemr_core_fields()[ $screen->post_type ] ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'gemr-core-admin', GEMR_CORE_URL . 'assets/css/admin.css', array(), GEMR_CORE_VERSION );
	wp_enqueue_script( 'gemr-core-admin', GEMR_CORE_URL . 'assets/js/admin.js', array(), GEMR_CORE_VERSION, true );
	wp_localize_script(
		'gemr-core-admin',
		'gemrCoreAdmin',
		array(
			'choose' => __( 'اختيار ملفات', 'gemr-core' ),
			'use'    => __( 'استخدام المحدد', 'gemr-core' ),
			'remove' => __( 'إزالة', 'gemr-core' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'gemr_core_admin_assets' );

/**
 * Render the panel.
 *
 * @param WP_Post $post Post.
 */
function gemr_core_render_meta_box( $post ) {
	$defs = gemr_core_fields()[ $post->post_type ] ?? array();
	wp_nonce_field( 'gemr_core_save_' . $post->ID, 'gemr_core_nonce' );
	echo '<p class="description">' . esc_html__( 'الحقل الفارغ لا يظهر في الموقع.', 'gemr-core' ) . '</p>';
	echo '<table class="form-table gemr-fields" role="presentation">';
	foreach ( $defs as $key => $def ) {
		$value = get_post_meta( $post->ID, $key, true );
		$id    = 'gemr-f-' . $key;
		$name  = 'gemr_fields[' . $key . ']';
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $def['label'] ) . '</label></th><td>';
		switch ( $def['type'] ) {
			case 'textarea':
				printf( '<textarea id="%s" name="%s" rows="3" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
				break;
			case 'outline':
				printf( '<textarea id="%1$s" name="%2$s" rows="16" class="large-text gemr-outline" aria-describedby="%1$s-help">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
				printf( '<p class="description" id="%s-help">%s</p>', esc_attr( $id ), esc_html( $def['help'] ?? '' ) );
				break;
			case 'select':
				printf( '<select id="%s" name="%s"%s>', esc_attr( $id ), esc_attr( $name ), empty( $def['help'] ) ? '' : ' aria-describedby="' . esc_attr( $id ) . '-help"' );
				foreach ( $def['options'] as $opt => $label ) {
					// Hidden in Settings > Lists: offered only to items that already use it.
					if ( (string) $opt !== (string) $value && function_exists( 'gemr_core_list_hidden' ) && gemr_core_list_hidden( $post->post_type . ':' . $key, (string) $opt ) ) {
						continue;
					}
					printf( '<option value="%s" %s>%s</option>', esc_attr( $opt ), selected( (string) $value, (string) $opt, false ), esc_html( $label ) );
				}
				echo '</select>';
				if ( ! empty( $def['help'] ) ) {
					printf( '<p class="description" id="%s-help">%s</p>', esc_attr( $id ), esc_html( $def['help'] ) );
				}
				break;
			case 'checkbox':
				printf( '<input type="checkbox" id="%s" name="%s" value="1" %s>', esc_attr( $id ), esc_attr( $name ), checked( ! empty( $value ), true, false ) );
				break;
			case 'post':
			case 'posts':
				$multiple = 'posts' === $def['type'];
				$choices  = get_posts(
					array(
						'post_type'        => $def['post_type'],
						'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
						'posts_per_page'   => 300,
						'orderby'          => 'title',
						'order'            => 'ASC',
						'suppress_filters' => false,
						'no_found_rows'    => true,
					)
				);
				$current  = array_map( 'intval', (array) $value );
				printf( '<select id="%s" name="%s%s" %s>', esc_attr( $id ), esc_attr( $name ), $multiple ? '[]' : '', $multiple ? 'multiple size="5" class="gemr-multi"' : '' );
				if ( ! $multiple ) {
					echo '<option value="0">' . esc_html__( 'بلا', 'gemr-core' ) . '</option>';
				}
				foreach ( $choices as $choice ) {
					if ( (int) $choice->ID === (int) $post->ID ) {
						continue;
					}
					printf( '<option value="%d" %s>%s</option>', (int) $choice->ID, selected( in_array( (int) $choice->ID, $current, true ), true, false ), esc_html( get_the_title( $choice ) ) );
				}
				echo '</select>';
				break;
			case 'files':
				$ids = array_filter( array_map( 'absint', (array) $value ) );
				printf(
					'<div class="gemr-files" data-mime="%s"><input type="hidden" id="%s" name="%s" value="%s"><ul class="gemr-files-list">',
					esc_attr( $def['mime'] ?? '' ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( implode( ',', $ids ) )
				);
				foreach ( $ids as $file_id ) {
					printf(
						'<li data-id="%d"><span>%s</span> <button type="button" class="button-link gemr-file-remove">%s</button></li>',
						(int) $file_id,
						esc_html( get_the_title( $file_id ) ),
						esc_html__( 'إزالة', 'gemr-core' )
					);
				}
				echo '</ul><button type="button" class="button gemr-files-add">' . esc_html__( 'اختيار ملفات', 'gemr-core' ) . '</button></div>';
				break;
			default:
				$type = in_array( $def['type'], array( 'number', 'date', 'url', 'email', 'tel' ), true ) ? $def['type'] : 'text';
				printf(
					'<input type="%s" id="%s" name="%s" value="%s" class="regular-text" %s>',
					esc_attr( $type ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					in_array( $type, array( 'url', 'email', 'tel', 'number', 'date' ), true ) ? 'dir="ltr"' : ''
				);
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

/**
 * Save the panel: nonce, capability, autosave/revision guards, per-type sanitising.
 *
 * @param int $post_id Post id.
 */
function gemr_core_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['gemr_core_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['gemr_core_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'gemr_core_save_' . $post_id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$defs = gemr_core_fields()[ get_post_type( $post_id ) ] ?? array();
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is sanitised per field type below.
	$raw  = isset( $_POST['gemr_fields'] ) && is_array( $_POST['gemr_fields'] ) ? wp_unslash( $_POST['gemr_fields'] ) : array();
	foreach ( $defs as $key => $def ) {
		$value = gemr_core_sanitize_field( $raw[ $key ] ?? '', $def );
		if ( '' === $value || array() === $value || 0 === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}
add_action( 'save_post', 'gemr_core_save_meta_box' );
