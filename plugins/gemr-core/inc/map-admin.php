<?php
/**
 * Dashboard editing of the map data, so nothing has to be changed in files:
 *  - Ores > Map data: ore names, types, colours and symbols, and the ore sites (latitude/longitude).
 *  - Governorates > Edit: headline figure, tagline, reserves table, priority note, investment ideas.
 *
 * The bundled JSON files in data/ stay as the starting values and as a way back ("restore").
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Capability needed to edit the map data.
 */
function gemr_core_map_cap() {
	return 'edit_others_posts';
}

/**
 * Governorate slugs and names as drawn on the map.
 *
 * @return array<string,string>
 */
function gemr_core_map_governorates() {
	$out = array();
	$geo = gemr_core_geo_file( 'geo' );
	foreach ( (array) ( $geo['gov'] ?? array() ) as $g ) {
		$term              = gemr_core_gov_term( $g['slug'] );
		$out[ $g['slug'] ] = $term ? $term->name : $g['name'];
	}
	return $out;
}

/**
 * Menu entry under Ores.
 */
function gemr_core_map_menu() {
	add_submenu_page(
		'edit.php?post_type=gemr_ore',
		__( 'بيانات الخريطة', 'gemr-core' ),
		__( 'بيانات الخريطة', 'gemr-core' ),
		gemr_core_map_cap(),
		'gemr-core-map',
		'gemr_core_map_page'
	);
}
add_action( 'admin_menu', 'gemr_core_map_menu' );

/**
 * Scripts for the map data page and the governorate edit screen.
 *
 * @param string $hook Admin page hook.
 */
function gemr_core_map_assets( $hook ) {
	$screen = get_current_screen();
	$is_map = 'gemr_ore_page_gemr-core-map' === $hook;
	$is_gov = $screen && 'gemr_governorate' === $screen->taxonomy && 'term.php' === $hook;
	if ( ! $is_map && ! $is_gov ) {
		return;
	}
	if ( $is_map ) {
		wp_enqueue_media();
	}
	wp_enqueue_style( 'gemr-core-admin', GEMR_CORE_URL . 'assets/css/admin.css', array(), GEMR_CORE_VERSION );
	wp_enqueue_script( 'gemr-core-map-admin', GEMR_CORE_URL . 'assets/js/map-admin.js', array(), GEMR_CORE_VERSION, true );
	wp_localize_script(
		'gemr-core-map-admin',
		'gemrCoreMapAdmin',
		array(
			'choose' => __( 'اختيار صورة الرمز', 'gemr-core' ),
			'use'    => __( 'استخدام الصورة', 'gemr-core' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'gemr_core_map_assets' );

/**
 * Saves the map data page.
 */
function gemr_core_map_save() {
	if ( ! isset( $_POST['gemr_core_map_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( gemr_core_map_cap() ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_map_nonce'] ) ), 'gemr_core_map' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	$back = admin_url( 'edit.php?post_type=gemr_ore&page=gemr-core-map' );

	if ( isset( $_POST['gemr_map_restore'] ) ) {
		delete_option( 'gemr_core_ore_points' );
		delete_option( 'gemr_core_ore_meta' );
		gemr_core_cache_flush();
		wp_safe_redirect( add_query_arg( 'gemr_msg', 'restored', $back ) );
		exit;
	}

	// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, every value is sanitised below.
	$meta_in   = isset( $_POST['gemr_meta_json'] ) ? json_decode( wp_unslash( $_POST['gemr_meta_json'] ), true ) : null;
	$points_in = isset( $_POST['gemr_points_json'] ) ? json_decode( wp_unslash( $_POST['gemr_points_json'] ), true ) : null;
	// phpcs:enable
	if ( ! is_array( $meta_in ) || ! is_array( $points_in ) ) {
		// The script did not run (no JSON was sent): keep everything as it is.
		wp_safe_redirect( add_query_arg( 'gemr_msg', 'nojs', $back ) );
		exit;
	}

	$old  = gemr_core_ore_meta();
	$meta = array();
	foreach ( $meta_in as $row ) {
		$key = sanitize_title( (string) ( $row['key'] ?? '' ) );
		$ar  = sanitize_text_field( (string) ( $row['ar'] ?? '' ) );
		if ( '' === $key || '' === $ar || isset( $meta[ $key ] ) ) {
			continue;
		}
		$symbol       = absint( $row['symbol'] ?? 0 );
		$meta[ $key ] = array(
			'ar'     => $ar,
			'en'     => (string) ( $old[ $key ]['en'] ?? '' ),
			'class'  => sanitize_text_field( (string) ( $row['class'] ?? '' ) ),
			'color'  => (string) ( sanitize_hex_color( (string) ( $row['color'] ?? '' ) ) ?: '#988561' ),
			'symbol' => ( $symbol && wp_attachment_is_image( $symbol ) ) ? $symbol : 0,
		);
	}

	$govs    = gemr_core_map_governorates();
	$points  = array();
	$skipped = 0;
	foreach ( $points_in as $row ) {
		$ore = sanitize_title( (string) ( $row['ore'] ?? '' ) );
		$gov = sanitize_title( (string) ( $row['gov'] ?? '' ) );
		$lat = (float) str_replace( ',', '.', (string) ( $row['lat'] ?? '' ) );
		$lon = (float) str_replace( ',', '.', (string) ( $row['lon'] ?? '' ) );
		$xy  = ( $lat > 31 && $lat < 38.5 && $lon > 34.5 && $lon < 43.5 ) ? gemr_core_geo_project( $lat, $lon ) : null;
		if ( ! isset( $meta[ $ore ] ) || ! isset( $govs[ $gov ] ) || ! $xy ) {
			++$skipped;
			continue;
		}
		$points[] = array(
			'ore' => $ore,
			'x'   => $xy[0],
			'y'   => $xy[1],
			'lon' => round( $lon, 5 ),
			'lat' => round( $lat, 5 ),
			'gov' => $gov,
		);
	}
	if ( ! $meta ) {
		wp_safe_redirect( add_query_arg( 'gemr_msg', 'empty', $back ) );
		exit;
	}
	foreach ( $meta as $key => $row ) {
		$meta[ $key ]['sites'] = count(
			array_filter(
				$points,
				static function ( $p ) use ( $key ) {
					return $p['ore'] === $key;
				}
			)
		);
	}
	update_option( 'gemr_core_ore_meta', $meta, false );
	update_option( 'gemr_core_ore_points', $points, false );
	gemr_core_cache_flush();
	wp_safe_redirect(
		add_query_arg(
			array(
				'gemr_msg'     => 'saved',
				'gemr_skipped' => $skipped,
			),
			$back
		)
	);
	exit;
}
add_action( 'admin_init', 'gemr_core_map_save' );

/**
 * A <select> for one row cell.
 *
 * @param string               $k       Data key of the cell.
 * @param array<string,string> $options Value => label.
 * @param string               $current Selected value.
 * @param string               $empty   Label of the empty choice, or '' for none.
 */
function gemr_core_map_select( $k, array $options, $current, $empty = '' ) {
	$out = '<select data-k="' . esc_attr( $k ) . '">';
	if ( '' !== $empty ) {
		$out .= '<option value="">' . esc_html( $empty ) . '</option>';
	}
	foreach ( $options as $value => $label ) {
		$out .= '<option value="' . esc_attr( $value ) . '"' . selected( (string) $current, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	return $out . '</select>';
}

/**
 * The map data page.
 */
function gemr_core_map_page() {
	if ( ! current_user_can( gemr_core_map_cap() ) ) {
		return;
	}
	$meta   = gemr_core_ore_meta();
	$points = gemr_core_ore_points();
	$govs   = gemr_core_map_governorates();
	$pages  = gemr_core_ore_pages();
	$names  = array();
	foreach ( $meta as $key => $row ) {
		$names[ $key ] = (string) ( $row['ar'] ?? $key );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	$msg     = isset( $_GET['gemr_msg'] ) ? sanitize_key( wp_unslash( $_GET['gemr_msg'] ) ) : '';
	$skipped = isset( $_GET['gemr_skipped'] ) ? absint( $_GET['gemr_skipped'] ) : 0;
	// phpcs:enable
	$del = '<button type="button" class="button-link button-link-delete" data-gemr-del>' . esc_html__( 'حذف', 'gemr-core' ) . '</button>';

	$meta_row = static function ( $key, array $row ) use ( $del, $pages ) {
		$symbol = (int) ( $row['symbol'] ?? 0 );
		$src    = $symbol ? (string) wp_get_attachment_image_url( $symbol, 'thumbnail' ) : gemr_core_rock_image_url( $key );
		$out    = '<tr>';
		$out   .= '<td><input type="text" data-k="key" value="' . esc_attr( $key ) . '" class="code" dir="ltr" ' . ( '' !== $key ? 'readonly' : 'placeholder="new-ore"' ) . '></td>';
		$out   .= '<td><input type="text" data-k="ar" value="' . esc_attr( (string) ( $row['ar'] ?? '' ) ) . '">' . ( isset( $pages[ $key ] ) ? '<br><small>' . esc_html__( 'الصفحة منشورة: الاسم الظاهر هو عنوانها', 'gemr-core' ) . '</small>' : '' ) . '</td>';
		$out   .= '<td><input type="text" data-k="class" value="' . esc_attr( (string) ( $row['class'] ?? '' ) ) . '"></td>';
		$out   .= '<td><input type="color" data-k="color" value="' . esc_attr( (string) ( sanitize_hex_color( (string) ( $row['color'] ?? '' ) ) ?: '#988561' ) ) . '"></td>';
		$out   .= '<td class="gemr-symbol"><input type="hidden" data-k="symbol" value="' . esc_attr( (string) $symbol ) . '"><img src="' . esc_url( $src ) . '" alt="" width="44" height="30"' . ( '' === $src ? ' hidden' : '' ) . '> <button type="button" class="button button-small" data-gemr-pick>' . esc_html__( 'تغيير', 'gemr-core' ) . '</button> <button type="button" class="button-link" data-gemr-unpick>' . esc_html__( 'الافتراضي', 'gemr-core' ) . '</button></td>';
		$out   .= '<td>' . $del . '</td></tr>';
		return $out;
	};
	$point_row = static function ( array $p ) use ( $del, $names, $govs ) {
		return '<tr><td>' . gemr_core_map_select( 'ore', $names, (string) ( $p['ore'] ?? '' ), __( '— اختر —', 'gemr-core' ) ) . '</td><td>' . gemr_core_map_select( 'gov', $govs, (string) ( $p['gov'] ?? '' ), __( '— اختر —', 'gemr-core' ) ) . '</td><td><input type="text" inputmode="decimal" dir="ltr" data-k="lat" value="' . esc_attr( (string) ( $p['lat'] ?? '' ) ) . '" size="10"></td><td><input type="text" inputmode="decimal" dir="ltr" data-k="lon" value="' . esc_attr( (string) ( $p['lon'] ?? '' ) ) . '" size="10"></td><td>' . $del . '</td></tr>';
	};
	?>
	<div class="wrap gemr-map-admin">
		<h1><?php esc_html_e( 'بيانات الخريطة', 'gemr-core' ); ?></h1>
		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				esc_html_e( 'حُفظت البيانات.', 'gemr-core' );
				if ( $skipped ) {
					/* translators: %d: number of rows. */
					echo ' ' . esc_html( sprintf( __( 'تُركت %d صفوف لأن الخام أو المحافظة غير محددين أو الإحداثيات خارج سورية.', 'gemr-core' ), $skipped ) );
				}
				?>
			</p></div>
		<?php elseif ( 'restored' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'استُرجعت البيانات الأصلية.', 'gemr-core' ); ?></p></div>
		<?php elseif ( 'nojs' === $msg || 'empty' === $msg ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'لم يُحفظ شيء: لم تصل البيانات. حدّث الصفحة وحاول مرة ثانية.', 'gemr-core' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'من هنا تُعدَّل الخامات الظاهرة على الخريطة ومواقعها. التغيير يظهر في كل الخرائط بعد الحفظ.', 'gemr-core' ); ?></p>

		<form method="post" data-gemr-rows-form>
			<?php wp_nonce_field( 'gemr_core_map', 'gemr_core_map_nonce' ); ?>

			<h2><?php esc_html_e( 'الخامات ورموزها', 'gemr-core' ); ?></h2>
			<p class="description"><?php esc_html_e( 'الاسم والنوع يظهران في بطاقة الرمز. الرمز صورة صغيرة (يفضّل 120×80)؛ الخام بلا رمز يظهر بلونه. المفتاح اسم برمجي بالإنكليزية يطابق رابط صفحة الخام، ولا يتغير بعد الحفظ.', 'gemr-core' ); ?></p>
			<p class="description">
				<?php
				echo esc_html( 'pattern' === gemr_core_ore_symbol_mode() ? __( 'الموقع يرسم الخامات الآن بنقوش الطبقات، فهذه الصور لا تظهر إلا للخام الذي ليس له نقش.', 'gemr-core' ) : __( 'الموقع يرسم الخامات الآن بهذه الصور. يمكن رسمها بنقوش الطبقات بدلاً منها.', 'gemr-core' ) );
				if ( current_user_can( 'edit_theme_options' ) && function_exists( 'gemr_strata_hub_parent' ) ) {
					echo ' <a href="' . esc_url( gemr_core_page_url( 'gemr-strata-appearance' ) ) . '">' . esc_html__( 'التبديل من المظهر والتذييل', 'gemr-core' ) . '</a>';
				}
				?>
			</p>
			<div data-gemr-rows>
				<input type="hidden" name="gemr_meta_json" data-gemr-json>
				<table class="widefat striped gemr-rows-table">
					<thead><tr><th><?php esc_html_e( 'المفتاح', 'gemr-core' ); ?></th><th><?php esc_html_e( 'الاسم', 'gemr-core' ); ?></th><th><?php esc_html_e( 'النوع', 'gemr-core' ); ?></th><th><?php esc_html_e( 'اللون', 'gemr-core' ); ?></th><th><?php esc_html_e( 'الرمز', 'gemr-core' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php
					foreach ( $meta as $key => $row ) {
						echo $meta_row( $key, (array) $row ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
					}
					?>
					</tbody>
				</table>
				<template><?php echo $meta_row( '', array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure. ?></template>
				<p><button type="button" class="button" data-gemr-add><?php esc_html_e( 'إضافة خام', 'gemr-core' ); ?></button></p>
			</div>

			<h2><?php esc_html_e( 'مواقع الخامات', 'gemr-core' ); ?></h2>
			<p class="description"><?php esc_html_e( 'كل صف موقع واحد. الإحداثيات بالدرجات العشرية (مثال: خط العرض 34.5512، خط الطول 38.2841) كما تظهر في خرائط Google أو في برنامج GIS. المواقع من الخام نفسه في المحافظة نفسها تُجمع على الخريطة برمز واحد عليه عددها.', 'gemr-core' ); ?></p>
			<div data-gemr-rows>
				<input type="hidden" name="gemr_points_json" data-gemr-json>
				<p>
					<label><?php esc_html_e( 'اعرض مواقع:', 'gemr-core' ); ?>
						<select data-gemr-rowfilter="ore"><option value=""><?php esc_html_e( 'كل الخامات', 'gemr-core' ); ?></option>
							<?php foreach ( $names as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<span class="description">
						<?php
						/* translators: %d: number of sites. */
						echo esc_html( sprintf( __( 'المجموع: %d موقعاً', 'gemr-core' ), count( $points ) ) );
						?>
					</span>
				</p>
				<table class="widefat striped gemr-rows-table">
					<thead><tr><th><?php esc_html_e( 'الخام', 'gemr-core' ); ?></th><th><?php esc_html_e( 'المحافظة', 'gemr-core' ); ?></th><th><?php esc_html_e( 'خط العرض (Lat)', 'gemr-core' ); ?></th><th><?php esc_html_e( 'خط الطول (Lon)', 'gemr-core' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php
					foreach ( $points as $p ) {
						echo $point_row( (array) $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
					}
					?>
					</tbody>
				</table>
				<template><?php echo $point_row( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure. ?></template>
				<p><button type="button" class="button" data-gemr-add><?php esc_html_e( 'إضافة موقع', 'gemr-core' ); ?></button></p>
			</div>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'حفظ التغييرات', 'gemr-core' ); ?></button>
				<button type="submit" name="gemr_map_restore" value="1" class="button" data-gemr-confirm="<?php esc_attr_e( 'سترجع الخامات والمواقع إلى البيانات الأصلية وتُلغى تعديلاتك هنا. متابعة؟', 'gemr-core' ); ?>"><?php esc_html_e( 'استرجاع البيانات الأصلية', 'gemr-core' ); ?></button>
			</p>
		</form>
	</div>
	<?php
}

/**
 * Governorate edit screen: the profile shown on the governorate page.
 *
 * @param WP_Term $term Term being edited.
 */
function gemr_core_gov_fields( $term ) {
	$p     = gemr_core_gov_profile( gemr_core_term_base_slug( $term ) );
	$names = array();
	foreach ( gemr_core_ore_meta() as $key => $row ) {
		$names[ $key ] = (string) ( $row['ar'] ?? $key );
	}
	$del = '<button type="button" class="button-link button-link-delete" data-gemr-del>' . esc_html__( 'حذف', 'gemr-core' ) . '</button>';
	$row = static function ( array $r ) use ( $names, $del ) {
		$keys    = implode( ',', array_map( 'sanitize_title', (array) ( $r['keys'] ?? array() ) ) );
		$options = $names;
		if ( false !== strpos( $keys, ',' ) ) { // A row tied to two ores keeps that link as its own choice.
			$labels = array();
			foreach ( explode( ',', $keys ) as $k ) {
				$labels[] = $names[ $k ] ?? $k;
			}
			$options = array( $keys => implode( ' + ', $labels ) ) + $options;
		}
		return '<tr><td><input type="text" data-k="ore" value="' . esc_attr( (string) ( $r['ore'] ?? '' ) ) . '"></td><td>' . gemr_core_map_select( 'keys', $options, $keys, __( 'بلا ربط', 'gemr-core' ) ) . '</td><td><input type="text" data-k="site" value="' . esc_attr( (string) ( $r['site'] ?? '' ) ) . '"></td><td><input type="text" data-k="reserve" value="' . esc_attr( (string) ( $r['reserve'] ?? '' ) ) . '"></td><td>' . $del . '</td></tr>';
	};
	$text = static function ( $name, $label, $value, $help = '' ) {
		echo '<tr class="form-field"><th scope="row"><label for="gemr-gov-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td><input type="text" id="gemr-gov-' . esc_attr( $name ) . '" name="gemr_gov[' . esc_attr( $name ) . ']" value="' . esc_attr( (string) $value ) . '">' . ( '' !== $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</td></tr>';
	};
	wp_nonce_field( 'gemr_core_gov', 'gemr_core_gov_nonce' );
	echo '<tr><th colspan="2"><h2>' . esc_html__( 'صفحة المحافظة: الخامات والاحتياطيات', 'gemr-core' ) . '</h2></th></tr>';
	$text( 'headline', __( 'الرقم الرئيسي', 'gemr-core' ), $p['headline'] ?? '', __( 'الرقم الكبير أعلى الصفحة، مثل 858 أو «محدودة».', 'gemr-core' ) );
	$text( 'headline_text', __( 'شرح الرقم', 'gemr-core' ), $p['headline_text'] ?? '', __( 'مثل: مليون طن فوسفات قابل للاستثمار.', 'gemr-core' ) );
	$text( 'tagline', __( 'السطر التعريفي', 'gemr-core' ), $p['tagline'] ?? '', __( 'يظهر تحت اسم المحافظة.', 'gemr-core' ) );
	?>
	<tr class="form-field"><th scope="row"><label for="gemr-gov-priority"><?php esc_html_e( 'ملاحظة الأولوية', 'gemr-core' ); ?></label></th>
		<td><textarea id="gemr-gov-priority" name="gemr_gov[priority]" rows="2"><?php echo esc_textarea( (string) ( $p['priority'] ?? '' ) ); ?></textarea></td></tr>
	<tr class="form-field"><th scope="row"><?php esc_html_e( 'المواقع والاحتياطيات', 'gemr-core' ); ?></th>
		<td>
			<div data-gemr-rows>
				<input type="hidden" name="gemr_gov_rows_json" data-gemr-json>
				<table class="widefat striped gemr-rows-table">
					<thead><tr><th><?php esc_html_e( 'الخام (كما يُكتب في الجدول)', 'gemr-core' ); ?></th><th><?php esc_html_e( 'رمزه على الخريطة', 'gemr-core' ); ?></th><th><?php esc_html_e( 'الموقع', 'gemr-core' ); ?></th><th><?php esc_html_e( 'الاحتياطي (مليون طن)', 'gemr-core' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php
					foreach ( (array) ( $p['rows'] ?? array() ) as $r ) {
						echo $row( (array) $r ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
					}
					?>
					</tbody>
				</table>
				<template><?php echo $row( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure. ?></template>
				<p><button type="button" class="button" data-gemr-add><?php esc_html_e( 'إضافة صف', 'gemr-core' ); ?></button></p>
			</div>
			<p class="description"><?php esc_html_e( 'الرقم المجرد يُعرض «مليون طن» في بطاقة الخريطة؛ اكتب الوحدة إن كانت غير ذلك (مثل: 4.6 مليون م³). «رمزه على الخريطة» يربط الصف ببطاقة الرمز في هذه المحافظة.', 'gemr-core' ); ?></p>
		</td></tr>
	<tr class="form-field"><th scope="row"><label for="gemr-gov-opps"><?php esc_html_e( 'أفكار استثمارية (كل فكرة بسطر)', 'gemr-core' ); ?></label></th>
		<td><textarea id="gemr-gov-opps" name="gemr_gov[opps]" rows="6"><?php echo esc_textarea( implode( "\n", (array) ( $p['opps'] ?? array() ) ) ); ?></textarea>
			<p class="description"><?php esc_html_e( 'تظهر فقط ما دامت المحافظة بلا فرص استثمارية منشورة.', 'gemr-core' ); ?></p></td></tr>
	<?php
}
add_action( 'gemr_governorate_edit_form_fields', 'gemr_core_gov_fields' );

/**
 * Saves the governorate profile.
 *
 * @param int $term_id Term id.
 */
function gemr_core_gov_save( $term_id ) {
	if ( ! isset( $_POST['gemr_core_gov_nonce'], $_POST['gemr_gov'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_gov_nonce'] ) ), 'gemr_core_gov' ) || ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}
	$term = get_term( $term_id, 'gemr_governorate' );
	if ( ! $term || is_wp_error( $term ) ) {
		return;
	}
	$in      = (array) wp_unslash( $_POST['gemr_gov'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is sanitised below.
	$current = gemr_core_gov_profile( gemr_core_term_base_slug( $term ) );
	$profile = array(
		'name'          => $term->name,
		'headline'      => sanitize_text_field( (string) ( $in['headline'] ?? '' ) ),
		'headline_text' => sanitize_text_field( (string) ( $in['headline_text'] ?? '' ) ),
		'tagline'       => sanitize_text_field( (string) ( $in['tagline'] ?? '' ) ),
		'priority'      => sanitize_textarea_field( (string) ( $in['priority'] ?? '' ) ),
		'ores'          => (array) ( $current['ores'] ?? array() ),
		'rows'          => (array) ( $current['rows'] ?? array() ),
		'opps'          => array_values( array_filter( array_map( 'sanitize_text_field', explode( "\n", (string) ( $in['opps'] ?? '' ) ) ) ) ),
	);
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, sanitised below.
	$rows = isset( $_POST['gemr_gov_rows_json'] ) ? json_decode( wp_unslash( $_POST['gemr_gov_rows_json'] ), true ) : null;
	if ( is_array( $rows ) ) { // Null means the script did not run: the table is left as it was.
		$profile['rows'] = array();
		foreach ( $rows as $r ) {
			$ore = sanitize_text_field( (string) ( $r['ore'] ?? '' ) );
			if ( '' === $ore ) {
				continue;
			}
			$profile['rows'][] = array(
				'ore'     => $ore,
				'site'    => sanitize_text_field( (string) ( $r['site'] ?? '' ) ),
				'reserve' => sanitize_text_field( (string) ( $r['reserve'] ?? '' ) ),
				'keys'    => array_values( array_filter( array_map( 'sanitize_title', explode( ',', (string) ( $r['keys'] ?? '' ) ) ) ) ),
			);
		}
	}
	$keys = array();
	foreach ( $profile['rows'] as $r ) {
		$keys = array_merge( $keys, (array) $r['keys'] );
	}
	$profile['ore_keys'] = array_values( array_unique( $keys ) );
	update_term_meta( $term_id, '_gemr_gov_profile', $profile );
	gemr_core_cache_flush();
}
add_action( 'edited_gemr_governorate', 'gemr_core_gov_save' );
