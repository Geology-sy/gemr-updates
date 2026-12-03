<?php
/**
 * Editable choice lists (Settings > Lists): opportunity types and statuses, service channels,
 * tender statuses, legislation statuses, publication availability, directorate kinds.
 *
 * For each list the dashboard can rename an option (per language), add options, hide an option
 * from the editing screens and change the order. Built-in options cannot be deleted because the
 * site's logic may rely on them (for example "awarded" tenders or "branch" directorates); an added
 * option can be deleted while no item uses it.
 *
 * Stored in the option gemr_core_lists:
 *   list id => [ order => [keys], custom => [key => true], hidden => [key => true], labels => [lang => [key => label]] ]
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The editable lists: id (post type:field) => screen title.
 *
 * @return array<string,string>
 */
function gemr_core_lists() {
	return array(
		'gemr_opportunity:gemr_opp_type'  => __( 'أنواع الفرص الاستثمارية', 'gemr-core' ),
		'gemr_opportunity:gemr_status'    => __( 'حالات الفرص الاستثمارية', 'gemr-core' ),
		'gemr_service:gemr_channel'       => __( 'قنوات تقديم الخدمات', 'gemr-core' ),
		'gemr_tender:gemr_status_manual'  => __( 'حالات المناقصات (اليدوية)', 'gemr-core' ),
		'gemr_law:gemr_law_status'        => __( 'حالات التشريعات', 'gemr-core' ),
		'gemr_publication:gemr_availability' => __( 'توفّر المنشورات', 'gemr-core' ),
		'gemr_unit:gemr_unit_kind'        => __( 'أنواع المديريات والفروع', 'gemr-core' ),
	);
}

/**
 * Original options of a list as written in the code (before dashboard changes), recorded by
 * gemr_core_fields() while it builds the field registry.
 *
 * @param string     $id      List id.
 * @param array|null $options Options to record.
 * @return array<string,string>
 */
function gemr_core_list_defaults( $id, $options = null ) {
	static $defaults = array();
	if ( null !== $options ) {
		$defaults[ $id ] = $options;
	}
	return $defaults[ $id ] ?? array();
}

/**
 * Saved changes of one list.
 *
 * @param string $id List id.
 * @return array<string,array>
 */
function gemr_core_list_config( $id ) {
	$all = (array) get_option( 'gemr_core_lists', array() );
	$cfg = isset( $all[ $id ] ) && is_array( $all[ $id ] ) ? $all[ $id ] : array();
	return array(
		'order'  => array_values( array_filter( (array) ( $cfg['order'] ?? array() ), 'is_string' ) ),
		'custom' => (array) ( $cfg['custom'] ?? array() ),
		'hidden' => (array) ( $cfg['hidden'] ?? array() ),
		'labels' => (array) ( $cfg['labels'] ?? array() ),
	);
}

/**
 * Applies the dashboard changes to the options of a list: renamed labels (current language),
 * added options and the saved order. Hidden options stay, so existing items still show their value.
 *
 * @param string               $id      List id.
 * @param array<string,string> $options Options from the code.
 * @return array<string,string>
 */
function gemr_core_list_apply( $id, array $options ) {
	gemr_core_list_defaults( $id, $options );
	$cfg = gemr_core_list_config( $id );
	if ( ! $cfg['order'] && ! $cfg['custom'] && ! $cfg['labels'] ) {
		return $options;
	}
	$lang   = gemr_core_lang();
	$labels = (array) ( $cfg['labels'][ $lang ] ?? array() );
	$out    = array();
	if ( isset( $options[''] ) ) {
		$out[''] = $options[''];
	}
	$keys = array_unique( array_merge( $cfg['order'], array_keys( $options ), array_keys( $cfg['custom'] ) ) );
	foreach ( $keys as $key ) {
		$key = (string) $key;
		if ( '' === $key ) {
			continue;
		}
		$label = trim( (string) ( $labels[ $key ] ?? '' ) );
		if ( isset( $options[ $key ] ) ) {
			$out[ $key ] = '' !== $label ? $label : $options[ $key ];
		} elseif ( ! empty( $cfg['custom'][ $key ] ) ) {
			if ( '' === $label ) { // Not named in this language yet: use any language's name.
				foreach ( $cfg['labels'] as $other ) {
					if ( '' !== trim( (string) ( $other[ $key ] ?? '' ) ) ) {
						$label = trim( (string) $other[ $key ] );
						break;
					}
				}
			}
			$out[ $key ] = '' !== $label ? $label : $key;
		}
	}
	return $out;
}

/**
 * Whether an option is hidden from the editing screens.
 *
 * @param string $id  List id.
 * @param string $key Option key.
 */
function gemr_core_list_hidden( $id, $key ) {
	return ! empty( gemr_core_list_config( $id )['hidden'][ $key ] );
}

/**
 * Whether the dashboard renamed an option in the current language.
 *
 * @param string $id  List id.
 * @param string $key Option key.
 */
function gemr_core_list_renamed( $id, $key ) {
	$cfg = gemr_core_list_config( $id );
	return '' !== trim( (string) ( $cfg['labels'][ gemr_core_lang() ][ $key ] ?? '' ) );
}

/**
 * Options of a list, after the dashboard changes.
 *
 * @param string $id List id (post type:field).
 * @return array<string,string>
 */
function gemr_core_list_options( $id ) {
	list( $type, $field ) = array_pad( explode( ':', $id, 2 ), 2, '' );
	$fields               = gemr_core_fields();
	return (array) ( $fields[ $type ][ $field ]['options'] ?? array() );
}

/**
 * Directorate kinds as section headings, in the list order: plural names for the built-in kinds
 * (unless renamed in Settings > Lists), the list name for added kinds.
 *
 * @return array<string,string>
 */
function gemr_core_unit_kind_titles() {
	$plural = array(
		'technical'  => __( 'المديريات الفنية', 'gemr-core' ),
		'admin'      => __( 'المديريات الإدارية والمالية', 'gemr-core' ),
		'office'     => __( 'المكاتب', 'gemr-core' ),
		'department' => __( 'الدوائر', 'gemr-core' ),
		'branch'     => __( 'الفروع', 'gemr-core' ),
		'company'    => __( 'الشركات التابعة', 'gemr-core' ),
	);
	$out    = array();
	foreach ( gemr_core_list_options( 'gemr_unit:gemr_unit_kind' ) as $key => $label ) {
		$key = (string) $key;
		if ( '' === $key ) {
			continue;
		}
		$out[ $key ] = isset( $plural[ $key ] ) && ! gemr_core_list_renamed( 'gemr_unit:gemr_unit_kind', $key ) ? $plural[ $key ] : $label;
	}
	return $out;
}

/**
 * How many items use each value of a list.
 *
 * @param string $id List id.
 * @return array<string,int>
 */
function gemr_core_list_usage( $id ) {
	global $wpdb;
	list( $type, $field ) = array_pad( explode( ':', $id, 2 ), 2, '' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- grouped count for the settings screen only.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT pm.meta_value AS v, COUNT(DISTINCT pm.post_id) AS n FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft') GROUP BY pm.meta_value", $field, $type ) );
	$out  = array();
	foreach ( (array) $rows as $row ) {
		$out[ (string) $row->v ] = (int) $row->n;
	}
	return $out;
}

/* -------------------------------------------------------------------------- */
/* Settings > Lists                                                           */
/* -------------------------------------------------------------------------- */

/**
 * Menu entry.
 */
function gemr_core_lists_menu() {
	add_options_page( __( 'القوائم', 'gemr-core' ), __( 'القوائم', 'gemr-core' ), 'manage_options', 'gemr-core-lists', 'gemr_core_lists_page' );
}
add_action( 'admin_menu', 'gemr_core_lists_menu' );

/**
 * Scripts of the screen (editable rows).
 *
 * @param string $hook Admin page hook.
 */
function gemr_core_lists_assets( $hook ) {
	if ( 'settings_page_gemr-core-lists' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'gemr-core-admin', GEMR_CORE_URL . 'assets/css/admin.css', array(), GEMR_CORE_VERSION );
	wp_enqueue_script( 'gemr-core-map-admin', GEMR_CORE_URL . 'assets/js/map-admin.js', array(), GEMR_CORE_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'gemr_core_lists_assets' );

/**
 * A key for a new option: from its name when that gives Latin letters, otherwise generated.
 *
 * @param string             $label Name.
 * @param array<string,bool> $taken Keys in use.
 */
function gemr_core_list_new_key( $label, array $taken ) {
	$slug = sanitize_title( $label ); // Arabic names come back percent-encoded: use a generated key for them.
	$key  = false === strpos( $slug, '%' ) ? sanitize_key( $slug ) : '';
	if ( '' === $key || ! preg_match( '/^[a-z0-9-]+$/', $key ) ) {
		$key = 'opt-' . substr( md5( $label . wp_rand() ), 0, 6 );
	}
	$base = $key;
	$n    = 2;
	while ( isset( $taken[ $key ] ) ) {
		$key = $base . '-' . $n++;
	}
	return $key;
}

/**
 * Saves one list for one language.
 */
function gemr_core_lists_save() {
	if ( ! isset( $_POST['gemr_core_lists_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_lists_nonce'] ) ), 'gemr_core_lists' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	$id    = isset( $_POST['gemr_list_id'] ) ? sanitize_text_field( wp_unslash( $_POST['gemr_list_id'] ) ) : '';
	$langs = gemr_core_ui_languages();
	$lang  = isset( $_POST['gemr_list_lang'] ) ? sanitize_key( wp_unslash( $_POST['gemr_list_lang'] ) ) : '';
	if ( ! isset( gemr_core_lists()[ $id ] ) || ! isset( $langs[ $lang ] ) ) {
		return;
	}
	$back = add_query_arg(
		array(
			'page' => 'gemr-core-lists',
			'list' => rawurlencode( $id ),
			'lang' => $lang,
		),
		admin_url( 'options-general.php' )
	);
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, every value is sanitised below.
	$rows = isset( $_POST['gemr_list_json'] ) ? json_decode( wp_unslash( $_POST['gemr_list_json'] ), true ) : null;
	if ( ! is_array( $rows ) ) {
		wp_safe_redirect( add_query_arg( 'gemr_msg', 'nojs', $back ) );
		exit;
	}
	gemr_core_fields(); // Records the original options.
	$defaults = gemr_core_list_defaults( $id );
	$cfg      = gemr_core_list_config( $id );
	$usage    = gemr_core_list_usage( $id );
	$taken    = array_fill_keys( array_map( 'strval', array_merge( array_keys( $defaults ), array_keys( $cfg['custom'] ) ) ), true );
	$order    = array();
	$hidden   = array();
	$labels   = array();
	$custom   = array();
	$kept     = 0;
	foreach ( $rows as $row ) {
		$key   = sanitize_key( (string) ( $row['key'] ?? '' ) );
		$label = trim( sanitize_text_field( (string) ( $row['label'] ?? '' ) ) );
		if ( '' === $key ) { // A new option.
			if ( '' === $label ) {
				continue;
			}
			$key           = gemr_core_list_new_key( $label, $taken );
			$taken[ $key ] = true;
		} elseif ( ! isset( $defaults[ $key ] ) && empty( $cfg['custom'][ $key ] ) ) {
			continue; // Unknown key: ignore.
		}
		if ( ! isset( $defaults[ $key ] ) ) {
			$custom[ $key ] = true;
		}
		$order[] = $key;
		if ( ! empty( $row['hidden'] ) ) {
			$hidden[ $key ] = true;
		}
		if ( '' !== $label && ( ! isset( $defaults[ $key ] ) || $label !== $defaults[ $key ] ) ) {
			$labels[ $key ] = $label;
		}
	}
	// Built-in options cannot be removed; an added option that is still used is kept as well.
	foreach ( array_keys( $defaults ) as $key ) {
		if ( '' !== (string) $key && ! in_array( (string) $key, $order, true ) ) {
			$order[] = (string) $key;
		}
	}
	foreach ( array_keys( $cfg['custom'] ) as $key ) {
		if ( ! isset( $custom[ $key ] ) && ! empty( $usage[ $key ] ) ) {
			$custom[ $key ] = true;
			$order[]        = $key;
			if ( '' !== (string) ( $cfg['labels'][ $lang ][ $key ] ?? '' ) ) { // Keep its name and state as they were.
				$labels[ $key ] = (string) $cfg['labels'][ $lang ][ $key ];
			}
			if ( ! empty( $cfg['hidden'][ $key ] ) ) {
				$hidden[ $key ] = true;
			}
			++$kept;
		}
	}
	$cfg['order']           = $order;
	$cfg['custom']          = $custom;
	$cfg['hidden']          = $hidden;
	$cfg['labels'][ $lang ] = $labels;
	foreach ( $cfg['labels'] as $l => $set ) { // Forget names of options that no longer exist.
		$cfg['labels'][ $l ] = array_intersect_key( (array) $set, array_flip( $order ) );
	}
	$all        = (array) get_option( 'gemr_core_lists', array() );
	$all[ $id ] = $cfg;
	update_option( 'gemr_core_lists', $all );
	gemr_core_cache_flush();
	wp_safe_redirect(
		add_query_arg(
			array(
				'gemr_msg'  => 'saved',
				'gemr_kept' => $kept,
			),
			$back
		)
	);
	exit;
}
add_action( 'admin_init', 'gemr_core_lists_save' );

/**
 * The screen.
 */
function gemr_core_lists_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	gemr_core_fields(); // Records the original options.
	$lists = gemr_core_lists();
	$langs = gemr_core_ui_languages();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	$id   = isset( $_GET['list'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['list'] ) ) ) : '';
	$lang = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '';
	$msg  = isset( $_GET['gemr_msg'] ) ? sanitize_key( wp_unslash( $_GET['gemr_msg'] ) ) : '';
	$kept = isset( $_GET['gemr_kept'] ) ? absint( $_GET['gemr_kept'] ) : 0;
	// phpcs:enable
	if ( ! isset( $lists[ $id ] ) ) {
		$id = (string) array_key_first( $lists );
	}
	if ( ! isset( $langs[ $lang ] ) ) {
		$lang = isset( $langs[ gemr_core_lang() ] ) ? gemr_core_lang() : (string) array_key_first( $langs );
	}
	$defaults = gemr_core_list_defaults( $id );
	$cfg      = gemr_core_list_config( $id );
	$usage    = gemr_core_list_usage( $id );
	$labels   = (array) ( $cfg['labels'][ $lang ] ?? array() );
	$keys     = array_values( array_unique( array_merge( $cfg['order'], array_map( 'strval', array_keys( $defaults ) ), array_keys( $cfg['custom'] ) ) ) );
	$link     = static function ( $list, $l ) {
		return add_query_arg(
			array(
				'page' => 'gemr-core-lists',
				'list' => rawurlencode( $list ),
				'lang' => $l,
			),
			admin_url( 'options-general.php' )
		);
	};
	$row      = static function ( $key, $original, $label, $hidden, $count, $builtin ) {
		$out  = '<tr>';
		$out .= '<td class="gemr-list-move"><button type="button" class="button-link" data-gemr-up aria-label="' . esc_attr__( 'أعلى', 'gemr-core' ) . '">▲</button> <button type="button" class="button-link" data-gemr-down aria-label="' . esc_attr__( 'أسفل', 'gemr-core' ) . '">▼</button></td>';
		$out .= '<td><input type="hidden" data-k="key" value="' . esc_attr( $key ) . '"><input type="text" data-k="label" value="' . esc_attr( $label ) . '" placeholder="' . esc_attr( '' !== $original ? $original : __( 'اسم الخيار', 'gemr-core' ) ) . '"' . ( $builtin || '' !== $original ? '' : ' required' ) . '></td>';
		$out .= '<td class="gemr-list-key">' . ( '' !== $key ? '<code dir="ltr">' . esc_html( $key ) . '</code>' : '<span class="description">' . esc_html__( 'جديد', 'gemr-core' ) . '</span>' ) . '</td>';
		$out .= '<td>' . esc_html( number_format_i18n( $count ) ) . '</td>';
		$out .= '<td><label><input type="checkbox" data-k="hidden" value="1"' . checked( $hidden, true, false ) . '> ' . esc_html__( 'مخفي', 'gemr-core' ) . '</label></td>';
		$out .= '<td>' . ( ! $builtin && 0 === $count ? '<button type="button" class="button-link button-link-delete" data-gemr-del>' . esc_html__( 'حذف', 'gemr-core' ) . '</button>' : '' ) . '</td>';
		return $out . '</tr>';
	};
	?>
	<div class="wrap gemr-lists-admin">
		<h1><?php esc_html_e( 'القوائم', 'gemr-core' ); ?></h1>
		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				esc_html_e( 'حُفظت القائمة.', 'gemr-core' );
				if ( $kept ) {
					/* translators: %d: number of options. */
					echo ' ' . esc_html( sprintf( __( 'أُبقي %d خيار لأن عناصر تستخدمه؛ غيّر قيمتها أولاً ثم احذفه.', 'gemr-core' ), $kept ) );
				}
				?>
			</p></div>
		<?php elseif ( 'nojs' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'لم يُحفظ شيء: لم تصل البيانات. حدّث الصفحة وحاول مرة ثانية.', 'gemr-core' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'خيارات القوائم المنسدلة في شاشات التحرير، وتظهر للزوار في بطاقات المعلومات. غيّر اسم أي خيار، أو أضف خياراً، أو رتّبها بالأسهم. «مخفي» يزيله من القائمة عند التحرير مع بقاء العناصر التي تستخدمه كما هي. الخيارات الأصلية لا تُحذف لأن الموقع قد يعتمد عليها؛ والمضافة تُحذف ما دام لا يستخدمها عنصر.', 'gemr-core' ); ?></p>

		<nav class="nav-tab-wrapper">
			<?php foreach ( $lists as $list => $title ) : ?>
				<a class="nav-tab<?php echo $list === $id ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( $link( $list, $lang ) ); ?>"><?php echo esc_html( $title ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php if ( count( $langs ) > 1 ) : ?>
			<p>
				<?php
				esc_html_e( 'اللغة:', 'gemr-core' );
				foreach ( $langs as $code => $name ) {
					printf( ' <a class="button%s" href="%s">%s</a>', $code === $lang ? ' button-primary' : '', esc_url( $link( $id, $code ) ), esc_html( $name ) );
				}
				?>
			</p>
		<?php endif; ?>

		<form method="post" data-gemr-rows-form>
			<?php wp_nonce_field( 'gemr_core_lists', 'gemr_core_lists_nonce' ); ?>
			<input type="hidden" name="gemr_list_id" value="<?php echo esc_attr( $id ); ?>">
			<input type="hidden" name="gemr_list_lang" value="<?php echo esc_attr( $lang ); ?>">
			<div data-gemr-rows>
				<input type="hidden" name="gemr_list_json" data-gemr-json>
				<table class="widefat striped gemr-rows-table" style="max-width:900px">
					<thead><tr><th style="width:56px"></th><th><?php esc_html_e( 'الاسم الظاهر', 'gemr-core' ); ?></th><th class="gemr-list-key"><?php esc_html_e( 'المفتاح', 'gemr-core' ); ?></th><th><?php esc_html_e( 'العناصر', 'gemr-core' ); ?></th><th></th><th></th></tr></thead>
					<tbody>
					<?php
					foreach ( $keys as $key ) {
						if ( '' === $key || ( ! isset( $defaults[ $key ] ) && empty( $cfg['custom'][ $key ] ) ) ) {
							continue;
						}
						$builtin  = isset( $defaults[ $key ] );
						$value    = (string) ( $labels[ $key ] ?? '' );
						$original = $builtin ? (string) $defaults[ $key ] : '';
						if ( ! $builtin ) { // An added option not named in this language yet shows its other name.
							foreach ( $cfg['labels'] as $other ) {
								if ( '' !== (string) ( $other[ $key ] ?? '' ) ) {
									$original = (string) $other[ $key ];
									break;
								}
							}
						}
						echo $row( $key, $original, $value, ! empty( $cfg['hidden'][ $key ] ), (int) ( $usage[ $key ] ?? 0 ), $builtin ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
					}
					?>
					</tbody>
				</table>
				<template><?php echo $row( '', '', '', false, 0, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure. ?></template>
				<p><button type="button" class="button" data-gemr-add><?php esc_html_e( 'إضافة خيار', 'gemr-core' ); ?></button></p>
			</div>
			<p class="description"><?php esc_html_e( 'الخانة الفارغة تعني الاسم الأصلي (الظاهر باهتاً). المفتاح يُنشأ تلقائياً ولا يتغير، فتبقى العناصر مرتبطة بخيارها مهما تغيّر اسمه.', 'gemr-core' ); ?></p>
			<?php submit_button( __( 'حفظ القائمة', 'gemr-core' ) ); ?>
		</form>
	</div>
	<?php
}
