<?php
/**
 * Custom fields: one registry drives registration (register_post_meta), sanitising, the edit screen,
 * the public "facts" card and the WPML configuration.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rock symbol patterns (conventional lithology hatches, simplified).
 */
function gemr_core_symbols() {
	return array(
		''      => __( 'بلا رمز', 'gemr-core' ),
		'brick' => __( 'طوب (حجر كلسي)', 'gemr-core' ),
		'dots'  => __( 'نقاط (رمال)', 'gemr-core' ),
		'dash'  => __( 'شرطات', 'gemr-core' ),
		'plus'  => __( 'علامات +', 'gemr-core' ),
		'diag'  => __( 'خطوط مائلة', 'gemr-core' ),
		'v'     => __( 'علامات V (صخور بركانية)', 'gemr-core' ),
		'tri'   => __( 'مثلثات', 'gemr-core' ),
	);
}

/**
 * Sample colours for the rock symbol (identity palette and derived tints).
 */
function gemr_core_sample_colors() {
	return array(
		'wheat'      => array( __( 'قمحي', 'gemr-core' ), '#b9a779', false ),
		'wheat-dark' => array( __( 'قمحي داكن', 'gemr-core' ), '#988561', false ),
		'sand'       => array( __( 'رملي فاتح', 'gemr-core' ), '#e3dfcf', false ),
		'chalk'      => array( __( 'أبيض كلسي', 'gemr-core' ), '#f4f2e9', false ),
		'white'      => array( __( 'أبيض', 'gemr-core' ), '#ffffff', false ),
		'sage'       => array( __( 'أخضر فاتح', 'gemr-core' ), '#c5d6d2', false ),
		'forest'     => array( __( 'أخضر', 'gemr-core' ), '#428177', true ),
		'umber'      => array( __( 'أحمر داكن', 'gemr-core' ), '#6b1f2a', true ),
		'charcoal'   => array( __( 'رمادي داكن', 'gemr-core' ), '#3d3a3b', true ),
		'black'      => array( __( 'أسود', 'gemr-core' ), '#161616', true ),
	);
}

/**
 * Field registry: post type => key => definition.
 *
 * Definition keys: label, type (text|textarea|number|date|url|email|tel|select|checkbox|file|files|post|posts),
 * options (select), post_type (post/posts), public (shown in the facts card), translate (WPML action).
 *
 * @return array<string,array<string,array>>
 */
function gemr_core_fields() {
	static $cache = array();
	$lang         = gemr_core_lang(); // Option names edited in Settings > Lists differ per language.
	if ( isset( $cache[ $lang ] ) ) {
		return $cache[ $lang ];
	}

	$symbols = gemr_core_symbols();
	$colors  = array();
	foreach ( gemr_core_sample_colors() as $key => $c ) {
		$colors[ $key ] = $c[0];
	}

	$fields = array(
		'gemr_ore'         => array(
			'gemr_latin'          => array( 'label' => __( 'الاسم العلمي أو الصيغة', 'gemr-core' ), 'type' => 'text', 'translate' => 'copy' ),
			'gemr_ore_class'      => array( 'label' => __( 'تصنيف الخام', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_symbol'         => array( 'label' => __( 'رمز الصخر', 'gemr-core' ), 'type' => 'select', 'options' => $symbols ),
			'gemr_color'          => array( 'label' => __( 'لون العيّنة', 'gemr-core' ), 'type' => 'select', 'options' => $colors ),
			'gemr_main_sites'     => array( 'label' => __( 'أهم المواقع', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_reserve'        => array( 'label' => __( 'الاحتياطي المنشور', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_reserve_source' => array( 'label' => __( 'مصدر رقم الاحتياطي', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_approval_no'    => array( 'label' => __( 'رقم قرار اعتماد النشر', 'gemr-core' ), 'type' => 'text', 'public' => true ),
			'gemr_approval_date'  => array( 'label' => __( 'تاريخ قرار الاعتماد', 'gemr-core' ), 'type' => 'date', 'public' => true ),
			'gemr_unit'           => array( 'label' => __( 'المديرية المختصة', 'gemr-core' ), 'type' => 'post', 'post_type' => 'gemr_unit' ),
			'gemr_files'          => array( 'label' => __( 'ملفات للتحميل', 'gemr-core' ), 'type' => 'files' ),
		),
		'post'             => array(
			'gemr_source'  => array( 'label' => __( 'المصدر', 'gemr-core' ), 'type' => 'text', 'translate' => 'translate' ),
			'gemr_gallery' => array( 'label' => __( 'معرض الصور', 'gemr-core' ), 'type' => 'files', 'mime' => 'image' ),
		),
		'gemr_opportunity' => array(
			'gemr_opp_type' => array(
				'label'   => __( 'النوع', 'gemr-core' ),
				'type'    => 'select',
				'public'  => true,
				'options' => array(
					''            => __( 'غير محدد', 'gemr-core' ),
					'feasibility' => __( 'دراسة جدوى', 'gemr-core' ),
					'offered'     => __( 'فرصة مطروحة', 'gemr-core' ),
					'proposed'    => __( 'فكرة مقترحة', 'gemr-core' ),
				),
			),
			'gemr_site'     => array( 'label' => __( 'الموقع', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_area'     => array( 'label' => __( 'المساحة', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_status'   => array(
				'label'   => __( 'الحالة', 'gemr-core' ),
				'type'    => 'select',
				'public'  => true,
				'options' => array(
					''            => __( 'غير محددة', 'gemr-core' ),
					'open'        => __( 'مطروحة', 'gemr-core' ),
					'negotiation' => __( 'قيد التعاقد', 'gemr-core' ),
					'closed'      => __( 'مغلقة', 'gemr-core' ),
				),
			),
			'gemr_files'    => array( 'label' => __( 'ملفات للتحميل', 'gemr-core' ), 'type' => 'files' ),
		),
		'gemr_procedure'   => array(
			'gemr_where'       => array( 'label' => __( 'مكان التقديم', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_duration'    => array( 'label' => __( 'المدة التقريبية', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_legal_basis' => array( 'label' => __( 'الأساس القانوني', 'gemr-core' ), 'type' => 'posts', 'post_type' => 'gemr_law', 'public' => true ),
			'gemr_review_date' => array( 'label' => __( 'آخر مراجعة', 'gemr-core' ), 'type' => 'date', 'public' => true ),
			'gemr_unit'        => array( 'label' => __( 'المديرية المختصة', 'gemr-core' ), 'type' => 'post', 'post_type' => 'gemr_unit' ),
			'gemr_files'       => array( 'label' => __( 'النماذج (ملفات)', 'gemr-core' ), 'type' => 'files' ),
		),
		'gemr_service'     => array(
			'gemr_icon'      => array( 'label' => __( 'الأيقونة', 'gemr-core' ), 'type' => 'select', 'options' => gemr_core_icon_labels() ),
			'gemr_audience'  => array( 'label' => __( 'المستفيد', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_duration'  => array( 'label' => __( 'المدة', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_fee'       => array( 'label' => __( 'الأجور', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_channel'   => array(
				'label'   => __( 'قناة التقديم', 'gemr-core' ),
				'type'    => 'select',
				'public'  => true,
				'options' => array(
					''          => __( 'غير محددة', 'gemr-core' ),
					'in-person' => __( 'حضورياً', 'gemr-core' ),
					'online'    => __( 'إلكترونياً', 'gemr-core' ),
					'both'      => __( 'حضورياً وإلكترونياً', 'gemr-core' ),
				),
			),
			'gemr_procedure' => array( 'label' => __( 'الإجراء المرتبط', 'gemr-core' ), 'type' => 'post', 'post_type' => 'gemr_procedure', 'public' => true ),
			'gemr_link'      => array( 'label' => __( 'رابط الخدمة الإلكترونية', 'gemr-core' ), 'type' => 'url' ),
		),
		'gemr_tender'      => array(
			'gemr_ref_no'        => array( 'label' => __( 'رقم الإعلان', 'gemr-core' ), 'type' => 'text', 'public' => true ),
			'gemr_tender_type'   => array( 'label' => __( 'النوع', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_close_date'    => array( 'label' => __( 'تاريخ الإغلاق', 'gemr-core' ), 'type' => 'date', 'public' => true ),
			'gemr_status_manual' => array(
				'label'   => __( 'الحالة (اتركها تلقائية لتُحسب من تاريخ الإغلاق)', 'gemr-core' ),
				'type'    => 'select',
				'options' => array(
					''          => __( 'تلقائية', 'gemr-core' ),
					'awarded'   => __( 'مُرسّاة', 'gemr-core' ),
					'cancelled' => __( 'ملغاة', 'gemr-core' ),
				),
			),
			'gemr_book_price'    => array( 'label' => __( 'ثمن دفتر الشروط', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_files'         => array( 'label' => __( 'ملفات (دفتر الشروط، الإعلان)', 'gemr-core' ), 'type' => 'files' ),
		),
		'gemr_notice'      => array(
			'gemr_expire_date' => array( 'label' => __( 'تاريخ انتهاء العرض في القوائم', 'gemr-core' ), 'type' => 'date' ),
			'gemr_noindex'     => array( 'label' => __( 'منع أرشفته في محركات البحث (للإعلانات التي فيها أسماء أشخاص)', 'gemr-core' ), 'type' => 'checkbox' ),
			'gemr_files'       => array( 'label' => __( 'ملفات مرفقة', 'gemr-core' ), 'type' => 'files' ),
		),
		'gemr_law'         => array(
			'gemr_law_no'     => array( 'label' => __( 'الرقم', 'gemr-core' ), 'type' => 'text', 'public' => true ),
			'gemr_law_year'   => array( 'label' => __( 'السنة', 'gemr-core' ), 'type' => 'number', 'public' => true ),
			'gemr_issue_date' => array( 'label' => __( 'تاريخ الصدور', 'gemr-core' ), 'type' => 'date', 'public' => true ),
			'gemr_law_status' => array(
				'label'   => __( 'الحالة', 'gemr-core' ),
				'type'    => 'select',
				'public'  => true,
				'options' => array(
					''         => __( 'غير محددة', 'gemr-core' ),
					'in-force' => __( 'نافذ', 'gemr-core' ),
					'amended'  => __( 'معدَّل', 'gemr-core' ),
					'repealed' => __( 'ملغى', 'gemr-core' ),
				),
			),
			'gemr_amends'     => array( 'label' => __( 'يعدّل التشريع', 'gemr-core' ), 'type' => 'post', 'post_type' => 'gemr_law', 'public' => true ),
			'gemr_files'      => array( 'label' => __( 'ملف النص الرسمي (PDF)', 'gemr-core' ), 'type' => 'files' ),
		),
		'gemr_publication' => array(
			'gemr_pub_year'     => array( 'label' => __( 'سنة الإصدار', 'gemr-core' ), 'type' => 'number', 'public' => true ),
			'gemr_scale'        => array( 'label' => __( 'المقياس', 'gemr-core' ), 'type' => 'text', 'public' => true ),
			'gemr_sheet_no'     => array( 'label' => __( 'رقم اللوحة', 'gemr-core' ), 'type' => 'text', 'public' => true ),
			'gemr_authors'      => array( 'label' => __( 'المعدّون', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_availability' => array(
				'label'   => __( 'التوفر', 'gemr-core' ),
				'type'    => 'select',
				'public'  => true,
				'options' => array(
					''           => __( 'غير محدد', 'gemr-core' ),
					'download'   => __( 'متاح للتحميل', 'gemr-core' ),
					'on-request' => __( 'بالطلب', 'gemr-core' ),
					'reference'  => __( 'للاطلاع في المؤسسة', 'gemr-core' ),
				),
			),
			'gemr_files'        => array( 'label' => __( 'الملف', 'gemr-core' ), 'type' => 'files' ),
		),
		'gemr_unit'        => array(
			'gemr_unit_kind'  => array(
				'label'   => __( 'النوع', 'gemr-core' ),
				'type'    => 'select',
				'options' => array(
					''           => __( 'غير محدد', 'gemr-core' ),
					'technical'  => __( 'مديرية فنية', 'gemr-core' ),
					'admin'      => __( 'مديرية إدارية أو مالية', 'gemr-core' ),
					'office'     => __( 'مكتب', 'gemr-core' ),
					'department' => __( 'دائرة', 'gemr-core' ),
					'branch'     => __( 'فرع في محافظة', 'gemr-core' ),
					'company'    => __( 'شركة تابعة', 'gemr-core' ),
				),
			),
			'gemr_head_name'  => array( 'label' => __( 'اسم المدير', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_head_title' => array( 'label' => __( 'صفة المدير', 'gemr-core' ), 'type' => 'text', 'translate' => 'translate' ),
			'gemr_phone'      => array( 'label' => __( 'الهاتف', 'gemr-core' ), 'type' => 'tel', 'public' => true ),
			'gemr_email'      => array( 'label' => __( 'البريد الإلكتروني', 'gemr-core' ), 'type' => 'email', 'public' => true ),
			'gemr_address'    => array( 'label' => __( 'العنوان', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_hours'      => array( 'label' => __( 'ساعات الدوام', 'gemr-core' ), 'type' => 'text', 'public' => true, 'translate' => 'translate' ),
			'gemr_layer_ore'  => array(
				'label'   => __( 'رمز الطبقة في الهيكل التنظيمي (للفروع)', 'gemr-core' ),
				'type'    => 'select',
				'options' => array( '' => __( 'بلا رمز (ألوان الطبقات بالتناوب)', 'gemr-core' ) ) + gemr_core_layer_ore_options(),
				'help'    => __( 'نقش أبرز خام في محافظة الفرع، يظهر في عمود الفروع. اختر خاماً لا يستعمله فرع آخر.', 'gemr-core' ),
			),
			'gemr_structure'  => array(
				'label'     => __( 'الهيكلية: الدوائر أو الأقسام والشعب', 'gemr-core' ),
				'type'      => 'outline',
				'help'      => __( 'سطر لكل دائرة أو قسم، وتحته سطر يبدأ بشَرطة (-) لكل شعبة فيه. الشعبة التابعة للجهة مباشرة تُكتب بلا شَرطة. الترتيب هنا هو ترتيب العرض.', 'gemr-core' ),
				'translate' => 'translate',
			),
		),
	);

	// Choice lists edited from the dashboard (Settings > Lists).
	if ( function_exists( 'gemr_core_list_apply' ) ) {
		foreach ( array_keys( gemr_core_lists() ) as $gemr_list ) {
			list( $gemr_type, $gemr_field ) = explode( ':', $gemr_list, 2 );
			if ( isset( $fields[ $gemr_type ][ $gemr_field ]['options'] ) ) {
				$fields[ $gemr_type ][ $gemr_field ]['options'] = gemr_core_list_apply( $gemr_list, $fields[ $gemr_type ][ $gemr_field ]['options'] );
			}
		}
	}

	/**
	 * Filter the field registry.
	 *
	 * @param array $fields Registry.
	 */
	$cache[ $lang ] = apply_filters( 'gemr_core_fields', $fields );
	return $cache[ $lang ];
}

/**
 * Sanitise one value by field type.
 *
 * @param mixed $value Raw value.
 * @param array $def   Field definition.
 */
function gemr_core_sanitize_field( $value, array $def ) {
	switch ( $def['type'] ) {
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		case 'outline':
			return gemr_core_outline_clean( (string) $value );
		case 'number':
			return '' === $value || null === $value ? '' : (string) (int) $value;
		case 'date':
			$value = sanitize_text_field( (string) $value );
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) && false !== strtotime( $value ) ? $value : '';
		case 'url':
			return esc_url_raw( trim( (string) $value ) );
		case 'email':
			return sanitize_email( (string) $value );
		case 'tel':
			return preg_replace( '/[^0-9+\-\s()]/', '', (string) $value );
		case 'select':
			$value = sanitize_text_field( (string) $value );
			return isset( $def['options'][ $value ] ) ? $value : '';
		case 'checkbox':
			return empty( $value ) ? '' : '1';
		case 'post':
			$id = absint( $value );
			return $id && get_post_type( $id ) === $def['post_type'] ? $id : 0;
		case 'file':
			$id = absint( $value );
			return $id && 'attachment' === get_post_type( $id ) ? $id : 0;
		case 'files':
		case 'posts':
			if ( is_string( $value ) ) {
				$value = explode( ',', $value );
			}
			$expected = 'posts' === $def['type'] ? $def['post_type'] : 'attachment';
			$ids      = array();
			foreach ( (array) $value as $id ) {
				$id = absint( $id );
				if ( $id && get_post_type( $id ) === $expected ) {
					$ids[] = $id;
				}
			}
			return array_values( array_unique( $ids ) );
		default:
			return sanitize_text_field( (string) $value );
	}
}

/**
 * Register every field with WordPress (REST-visible, typed, sanitised, permission-checked).
 */
function gemr_core_register_meta() {
	foreach ( gemr_core_fields() as $post_type => $defs ) {
		foreach ( $defs as $key => $def ) {
			$is_list = in_array( $def['type'], array( 'files', 'posts' ), true );
			$is_int  = in_array( $def['type'], array( 'post', 'file' ), true );
			$args    = array(
				'single'            => true,
				'type'              => $is_list ? 'array' : ( $is_int ? 'integer' : 'string' ),
				'default'           => $is_list ? array() : ( $is_int ? 0 : '' ),
				'sanitize_callback' => static function ( $value ) use ( $def ) {
					return gemr_core_sanitize_field( $value, $def );
				},
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
				'show_in_rest'      => $is_list
					? array(
						'schema' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'integer' ),
						),
					)
					: true,
			);
			register_post_meta( $post_type, $key, $args );
		}
	}
}
add_action( 'init', 'gemr_core_register_meta', 7 );

/**
 * Read a field value.
 *
 * @param int    $post_id Post id.
 * @param string $key     Meta key.
 */
function gemr_core_get( $post_id, $key ) {
	return get_post_meta( (int) $post_id, $key, true );
}

/**
 * Display HTML for one field value. Returns '' when empty so callers can skip the row.
 *
 * @param int    $post_id Post id.
 * @param string $key     Meta key.
 * @param array  $def     Definition.
 */
function gemr_core_field_html( $post_id, $key, array $def ) {
	$value = gemr_core_get( $post_id, $key );
	if ( '' === $value || array() === $value || 0 === $value || null === $value || false === $value ) {
		return '';
	}
	switch ( $def['type'] ) {
		case 'date':
			return esc_html( gemr_core_format_date( $value ) );
		case 'select':
			return isset( $def['options'][ $value ] ) ? esc_html( $def['options'][ $value ] ) : '';
		case 'url':
			return sprintf( '<a href="%1$s" dir="ltr">%2$s</a>', esc_url( $value ), esc_html( $value ) );
		case 'email':
			return sprintf( '<a href="mailto:%1$s" dir="ltr">%1$s</a>', esc_attr( antispambot( $value ) ) );
		case 'tel':
			return sprintf( '<a href="tel:%1$s" dir="ltr">%2$s</a>', esc_attr( preg_replace( '/[^0-9+]/', '', $value ) ), esc_html( $value ) );
		case 'post':
		case 'posts':
			$links = array();
			foreach ( (array) $value as $id ) {
				$id = gemr_core_tr_id( $id, $def['post_type'] );
				if ( $id && 'publish' === get_post_status( $id ) ) {
					$links[] = sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $id ) ), esc_html( get_the_title( $id ) ) );
				}
			}
			return implode( '<br>', $links );
		case 'checkbox':
		case 'file':
		case 'files':
			return '';
		default:
			return esc_html( $value );
	}
}

/**
 * Rows for the public facts card: only fields flagged public that hold a value.
 *
 * @param int $post_id Post id.
 * @return array<int,array{label:string,html:string}>
 */
function gemr_core_facts( $post_id ) {
	$post_id = (int) $post_id;
	$fields  = gemr_core_fields();
	$type    = get_post_type( $post_id );
	$rows    = array();
	if ( ! isset( $fields[ $type ] ) ) {
		return $rows;
	}
	foreach ( $fields[ $type ] as $key => $def ) {
		if ( empty( $def['public'] ) ) {
			continue;
		}
		$html = gemr_core_field_html( $post_id, $key, $def );
		if ( '' !== $html ) {
			$rows[] = array(
				'label' => $def['label'],
				'html'  => $html,
			);
		}
	}
	return $rows;
}

/**
 * Downloadable files attached through the gemr_files field.
 *
 * @param int    $post_id Post id.
 * @param string $key     Meta key.
 * @return array<int,array{title:string,url:string,ext:string,size:string}>
 */
function gemr_core_files( $post_id, $key = 'gemr_files' ) {
	$out = array();
	foreach ( (array) gemr_core_get( $post_id, $key ) as $id ) {
		$id  = (int) $id;
		$url = $id ? wp_get_attachment_url( $id ) : '';
		if ( ! $url ) {
			continue;
		}
		$path = get_attached_file( $id );
		// For images, offer the file as uploaded rather than the web-optimised copy.
		if ( wp_attachment_is_image( $id ) ) {
			$original_url  = wp_get_original_image_url( $id );
			$original_path = wp_get_original_image_path( $id );
			if ( $original_url && $original_path && is_readable( $original_path ) ) {
				$url  = $original_url;
				$path = $original_path;
			}
		}
		$out[] = array(
			'title' => get_the_title( $id ),
			'url'   => $url,
			'ext'   => strtoupper( (string) pathinfo( $url, PATHINFO_EXTENSION ) ),
			'size'  => $path && is_readable( $path ) ? size_format( (int) filesize( $path ) ) : '',
		);
	}
	return $out;
}
