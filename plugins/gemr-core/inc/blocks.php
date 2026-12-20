<?php
/**
 * Sections (dynamic blocks). One registry drives server registration, the editor controls and rendering.
 * Design options store nothing by default: an empty value means "use the identity default".
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Design option choices shared by all sections (value => label). '' is always "identity default".
 */
function gemr_core_design_options() {
	return array(
		'cols'    => array(
			'label'   => __( 'عدد الأعمدة', 'gemr-core' ),
			'options' => array(
				''  => __( 'افتراضي', 'gemr-core' ),
				'2' => '2',
				'3' => '3',
				'4' => '4',
				'5' => '5',
			),
		),
		'spacing' => array(
			'label'   => __( 'المسافة العلوية والسفلية', 'gemr-core' ),
			'options' => array(
				''     => __( 'افتراضي', 'gemr-core' ),
				'none' => __( 'بلا', 'gemr-core' ),
				'sm'   => __( 'صغيرة', 'gemr-core' ),
				'md'   => __( 'متوسطة', 'gemr-core' ),
				'lg'   => __( 'كبيرة', 'gemr-core' ),
			),
		),
		'bg'      => array(
			'label'   => __( 'الخلفية', 'gemr-core' ),
			'options' => array(
				''       => __( 'افتراضي', 'gemr-core' ),
				'white'  => __( 'أبيض', 'gemr-core' ),
				'wheat'  => __( 'قمحي', 'gemr-core' ),
				'forest' => __( 'أخضر داكن', 'gemr-core' ),
			),
		),
		'accent'  => array(
			'label'   => __( 'لون التمييز', 'gemr-core' ),
			'options' => array(
				''       => __( 'افتراضي', 'gemr-core' ),
				'wheat'  => __( 'قمحي', 'gemr-core' ),
				'forest' => __( 'أخضر', 'gemr-core' ),
				'umber'  => __( 'أحمر داكن', 'gemr-core' ),
			),
		),
		'card'    => array(
			'label'   => __( 'نمط البطاقة', 'gemr-core' ),
			'options' => array(
				''       => __( 'افتراضي', 'gemr-core' ),
				'framed' => __( 'بإطار', 'gemr-core' ),
				'flat'   => __( 'مسطّحة', 'gemr-core' ),
			),
		),
	);
}

/**
 * Section registry.
 *
 * Each entry: title, icon, description, defaults (identity values for design options),
 * design (which design options apply), fields (content controls: key => [type, label, default, extra]).
 *
 * @return array<string,array>
 */
function gemr_core_block_defs() {
	static $defs = null;
	if ( null !== $defs ) {
		return $defs;
	}

	$head = array(
		'kicker'   => array( 'text', __( 'عنوان صغير فوق العنوان', 'gemr-core' ), '' ),
		'title'    => array( 'text', __( 'العنوان', 'gemr-core' ), '' ),
		'text'     => array( 'textarea', __( 'الوصف', 'gemr-core' ), '' ),
		'linkText' => array( 'text', __( 'نص رابط "الكل"', 'gemr-core' ), '' ),
		'linkUrl'  => array( 'url', __( 'رابط "الكل"', 'gemr-core' ), '' ),
	);
	$cats = array( '' => __( 'كل التصنيفات', 'gemr-core' ) );
	foreach ( get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) ) as $cat ) {
		if ( ! is_wp_error( $cat ) && is_object( $cat ) ) {
			$cats[ (string) $cat->term_id ] = $cat->name;
		}
	}

	$defs = array(
		'hero'          => array(
			'title'       => __( 'الواجهة', 'gemr-core' ),
			'icon'        => 'cover-image',
			'description' => __( 'عنوان الصفحة مع زرّين وخريطة المحافظات أو صورة.', 'gemr-core' ),
			'bare'        => true,
			'defaults'    => array( 'bg' => 'forest', 'spacing' => 'lg' ),
			'design'      => array(),
			'fields'      => array(
				'kicker'   => array( 'text', __( 'سطر فوق العنوان', 'gemr-core' ), '' ),
				'title'    => array( 'text', __( 'العنوان (يُترك فارغاً لاستخدام اسم الموقع)', 'gemr-core' ), '' ),
				'text'     => array( 'textarea', __( 'الوصف', 'gemr-core' ), '' ),
				'btn1Text' => array( 'text', __( 'نص الزر الأول', 'gemr-core' ), '' ),
				'btn1Url'  => array( 'url', __( 'رابط الزر الأول', 'gemr-core' ), '' ),
				'btn2Text' => array( 'text', __( 'نص الزر الثاني', 'gemr-core' ), '' ),
				'btn2Url'  => array( 'url', __( 'رابط الزر الثاني', 'gemr-core' ), '' ),
				// Default "none" since 20 December 2026: the map's site data is being corrected, so the home page
				// shows the background picture alone. To bring the map back, choose "Governorate map" in the block.
				'media'    => array(
					'select',
					__( 'الجانب المرئي', 'gemr-core' ),
					'none',
					array(
						'map'   => __( 'خريطة المحافظات', 'gemr-core' ),
						'image' => __( 'صورة', 'gemr-core' ),
						'none'  => __( 'بلا', 'gemr-core' ),
					),
				),
				'imageId'  => array( 'image', __( 'الصورة', 'gemr-core' ), 0 ),
				'mapUrl'   => array( 'url', __( 'رابط صفحة الخريطة', 'gemr-core' ), '' ),
				'bgId'     => array( 'image', __( 'صورة الخلفية (اتركها فارغة لاستخدام الصورة الافتراضية)', 'gemr-core' ), 0 ),
				'bgFlip'   => array( 'toggle', __( 'قلب صورة الخلفية أفقياً', 'gemr-core' ), false ),
				'bgTone'   => array(
					'select',
					__( 'لون النص فوق صورة الخلفية', 'gemr-core' ),
					'light',
					array(
						'light' => __( 'نص داكن (لصورة فاتحة)', 'gemr-core' ),
						'dark'  => __( 'نص أبيض (لصورة داكنة)', 'gemr-core' ),
					),
				),
				'bgVeil'   => array(
					'select',
					__( 'الطبقة فوق الصورة جهة النص (لوضوحه)', 'gemr-core' ),
					'medium',
					array(
						'light'  => __( 'خفيف', 'gemr-core' ),
						'medium' => __( 'متوسط', 'gemr-core' ),
						'strong' => __( 'قوي', 'gemr-core' ),
					),
				),
			),
		),
		'news'          => array(
			'title'       => __( 'آخر الأخبار', 'gemr-core' ),
			'icon'        => 'megaphone',
			'description' => __( 'خبر رئيسي وقائمة أخبار، مع فلترة بالتصنيف.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'white', 'spacing' => 'md', 'accent' => 'wheat', 'count' => 4 ),
			'design'      => array( 'spacing', 'bg', 'accent' ),
			'fields'      => $head + array(
				'count'    => array( 'number', __( 'عدد الأخبار', 'gemr-core' ), 0 ),
				'category' => array( 'select', __( 'التصنيف', 'gemr-core' ), '', $cats ),
				'featured' => array( 'toggle', __( 'إبراز الخبر الأحدث', 'gemr-core' ), true ),
				'filters'  => array( 'toggle', __( 'إظهار أزرار التصنيفات', 'gemr-core' ), true ),
				'images'   => array( 'toggle', __( 'إظهار الصور', 'gemr-core' ), true ),
				'style'    => array(
					'select',
					__( 'شكل القسم', 'gemr-core' ),
					'strata',
					array(
						'strata'  => __( 'طبقات صخرية: الأخبار طبقات بألوان الهوية بجانب الخبر الرئيسي', 'gemr-core' ),
						'overlay' => __( 'العنوان على الصورة: عنوان الخبر الرئيسي فوق صورته', 'gemr-core' ),
						'samples' => __( 'بطاقات عيّنات: أخبار متساوية كبطاقات العيّنات الصخرية', 'gemr-core' ),
						'classic' => __( 'القائمة السابقة', 'gemr-core' ),
					),
				),
			),
		),
		'facebook'      => array(
			'title'       => __( 'منشورات فيسبوك', 'gemr-core' ),
			'icon'        => 'facebook',
			'description' => __( 'آخر منشورات صفحة المؤسسة على فيسبوك بصورها، تُنسخ إلى الموقع كل ساعة.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'wheat', 'spacing' => 'md', 'cols' => '3', 'count' => 3 ),
			'design'      => array( 'cols', 'spacing', 'bg' ),
			'fields'      => $head + array(
				'count' => array( 'number', __( 'عدد المنشورات', 'gemr-core' ), 0 ),
			),
		),
		'ores'          => array(
			'title'       => __( 'شبكة الخامات', 'gemr-core' ),
			'icon'        => 'screenoptions',
			'description' => __( 'كل الخامات المنشورة برموزها.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'wheat', 'spacing' => 'md', 'cols' => '5', 'count' => 0 ),
			'design'      => array( 'cols', 'spacing', 'bg', 'accent' ),
			'fields'      => $head + array(
				'count' => array( 'number', __( 'عدد الخامات (0 = الكل)', 'gemr-core' ), 0 ),
			),
		),
		'opportunities' => array(
			'title'       => __( 'الفرص الاستثمارية', 'gemr-core' ),
			'icon'        => 'chart-line',
			'description' => __( 'أحدث الفرص المطروحة ودراسات الجدوى.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'forest', 'spacing' => 'md', 'cols' => '3', 'count' => 3 ),
			'design'      => array( 'cols', 'spacing', 'bg', 'accent' ),
			'fields'      => $head + array(
				'count'    => array( 'number', __( 'عدد الفرص', 'gemr-core' ), 0 ),
				'btn2Text' => array( 'text', __( 'نص زر ثانٍ', 'gemr-core' ), '' ),
				'btn2Url'  => array( 'url', __( 'رابط الزر الثاني', 'gemr-core' ), '' ),
			),
		),
		'procedures'    => array(
			'title'       => __( 'قائمة الإجراءات', 'gemr-core' ),
			'icon'        => 'editor-ol',
			'description' => __( 'روابط كل الإجراءات المنشورة.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'forest', 'spacing' => 'sm', 'cols' => '4' ),
			'design'      => array( 'cols', 'spacing', 'bg' ),
			'fields'      => $head,
		),
		'numbers'       => array(
			'title'       => __( 'الأرقام', 'gemr-core' ),
			'icon'        => 'editor-ol-rtl',
			'description' => __( 'أرقام مع وصف. الرقم الفارغ لا يظهر. الرموز %ores% و %branches% و %laws% و %publications% و %opportunities% تُستبدل بالعدد الفعلي.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'white', 'spacing' => 'md', 'cols' => '4', 'accent' => 'wheat' ),
			'design'      => array( 'cols', 'spacing', 'bg', 'accent' ),
			'fields'      => $head + array(
				'items' => array(
					'repeater',
					__( 'الأرقام', 'gemr-core' ),
					array(),
					array(
						'value' => array( 'text', __( 'الرقم', 'gemr-core' ) ),
						'label' => array( 'text', __( 'الوصف', 'gemr-core' ) ),
					),
				),
			),
		),
		'cards'         => array(
			'title'       => __( 'بطاقات روابط', 'gemr-core' ),
			'icon'        => 'grid-view',
			'description' => __( 'بطاقات تقود إلى صفحات يختارها المحرر. البطاقة بلا رابط لا تظهر.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'wheat', 'spacing' => 'md', 'cols' => '3', 'card' => 'framed' ),
			'design'      => array( 'cols', 'spacing', 'bg', 'card' ),
			'fields'      => $head + array(
				'items' => array(
					'repeater',
					__( 'البطاقات', 'gemr-core' ),
					array(),
					array(
						'title' => array( 'text', __( 'العنوان', 'gemr-core' ) ),
						'text'  => array( 'text', __( 'الوصف', 'gemr-core' ) ),
						'url'   => array( 'url', __( 'الرابط', 'gemr-core' ) ),
						'icon'  => array( 'select', __( 'الأيقونة', 'gemr-core' ), gemr_core_icon_labels() ),
					),
				),
			),
		),
		'services'      => array(
			'title'       => __( 'الخدمات', 'gemr-core' ),
			'icon'        => 'admin-tools',
			'description' => __( 'بطاقات الخدمات المنشورة مع المدة والأجور.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'white', 'spacing' => 'md', 'cols' => '4', 'count' => 4, 'card' => 'framed' ),
			'design'      => array( 'cols', 'spacing', 'bg', 'card' ),
			'fields'      => $head + array(
				'count' => array( 'number', __( 'عدد الخدمات (0 = الافتراضي)', 'gemr-core' ), 0 ),
			),
		),
		'tenders'       => array(
			'title'       => __( 'المناقصات والإعلانات', 'gemr-core' ),
			'icon'        => 'clipboard',
			'description' => __( 'أحدث المناقصات المفتوحة والإعلانات السارية.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'wheat', 'spacing' => 'sm', 'count' => 3 ),
			'design'      => array( 'spacing', 'bg' ),
			'fields'      => array(
				'count'       => array( 'number', __( 'عدد العناصر في كل قائمة', 'gemr-core' ), 0 ),
				'showTenders' => array( 'toggle', __( 'إظهار المناقصات', 'gemr-core' ), true ),
				'showNotices' => array( 'toggle', __( 'إظهار الإعلانات', 'gemr-core' ), true ),
			),
		),
		'complaints'    => array(
			'title'       => __( 'شريط الشكاوى', 'gemr-core' ),
			'icon'        => 'format-chat',
			'description' => __( 'رابط تقديم شكوى وحقل متابعة برقم المتابعة. الروابط من "بيانات المؤسسة".', 'gemr-core' ),
			'bare'        => true,
			'defaults'    => array( 'bg' => 'white', 'spacing' => 'sm' ),
			'design'      => array( 'spacing', 'bg' ),
			'fields'      => array(
				'title'   => array( 'text', __( 'العنوان', 'gemr-core' ), '' ),
				'text'    => array( 'textarea', __( 'النص', 'gemr-core' ), '' ),
				'btnText' => array( 'text', __( 'نص الزر', 'gemr-core' ), '' ),
			),
		),
		'map'           => array(
			'title'       => __( 'خريطة المحافظات', 'gemr-core' ),
			'icon'        => 'location-alt',
			'description' => __( 'توزع الخامات على مستوى المحافظة.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'white', 'spacing' => 'md' ),
			'design'      => array( 'spacing', 'bg' ),
			'fields'      => $head,
		),
		'units'         => array(
			'title'       => __( 'شبكة المديريات والفروع', 'gemr-core' ),
			'icon'        => 'networking',
			'description' => __( 'المديريات أو الفروع أو الشركات التابعة مع بيانات التواصل.', 'gemr-core' ),
			'defaults'    => array( 'bg' => 'white', 'spacing' => 'md', 'cols' => '3', 'card' => 'framed' ),
			'design'      => array( 'cols', 'spacing', 'bg', 'card' ),
			'fields'      => $head + array(
				'kind' => array(
					'select',
					__( 'النوع', 'gemr-core' ),
					'',
					array( '' => __( 'الكل', 'gemr-core' ) ) + gemr_core_unit_kind_titles(), // Kinds from Settings > Lists.
				),
			),
		),
		'cta'           => array(
			'title'       => __( 'شريط دعوة', 'gemr-core' ),
			'icon'        => 'megaphone',
			'description' => __( 'عنوان ونص وزر أو زران.', 'gemr-core' ),
			'bare'        => true,
			'defaults'    => array( 'bg' => 'forest', 'spacing' => 'sm' ),
			'design'      => array( 'spacing', 'bg' ),
			'fields'      => array(
				'title'    => array( 'text', __( 'العنوان', 'gemr-core' ), '' ),
				'text'     => array( 'textarea', __( 'النص', 'gemr-core' ), '' ),
				'btn1Text' => array( 'text', __( 'نص الزر الأول', 'gemr-core' ), '' ),
				'btn1Url'  => array( 'url', __( 'رابط الزر الأول', 'gemr-core' ), '' ),
				'btn2Text' => array( 'text', __( 'نص الزر الثاني', 'gemr-core' ), '' ),
				'btn2Url'  => array( 'url', __( 'رابط الزر الثاني', 'gemr-core' ), '' ),
			),
		),
		'contact'       => array(
			'title'       => __( 'بيانات التواصل', 'gemr-core' ),
			'icon'        => 'phone',
			'description' => __( 'عنوان الإدارة العامة وهاتفها وبريدها وساعات الدوام، من "بيانات المؤسسة".', 'gemr-core' ),
			'bare'        => true,
			'defaults'    => array( 'bg' => 'white', 'spacing' => 'md' ),
			'design'      => array( 'spacing', 'bg' ),
			'fields'      => array(
				'title'   => array( 'text', __( 'العنوان', 'gemr-core' ), '' ),
				'imageId' => array( 'image', __( 'صورة خريطة الموقع (اختيارية)', 'gemr-core' ), 0 ),
			),
		),
	);

	/**
	 * Filter the section registry.
	 *
	 * @param array $defs Registry.
	 */
	$defs = apply_filters( 'gemr_core_block_defs', $defs );
	return $defs;
}

/**
 * Attribute schema for one section.
 *
 * @param array $def Section definition.
 */
function gemr_core_block_attributes( array $def ) {
	$atts = array(
		'hidden' => array( 'type' => 'boolean', 'default' => false ),
		'wide'   => array( 'type' => 'boolean', 'default' => false ),
	);
	foreach ( $def['design'] as $key ) {
		$atts[ $key ] = array( 'type' => 'string', 'default' => '' );
	}
	foreach ( $def['fields'] as $key => $field ) {
		switch ( $field[0] ) {
			case 'number':
			case 'image':
				$atts[ $key ] = array( 'type' => 'number', 'default' => (int) $field[2] );
				break;
			case 'toggle':
				$atts[ $key ] = array( 'type' => 'boolean', 'default' => (bool) $field[2] );
				break;
			case 'repeater':
				$atts[ $key ] = array(
					'type'    => 'array',
					'default' => array(),
					'items'   => array( 'type' => 'object' ),
				);
				break;
			default:
				$atts[ $key ] = array( 'type' => 'string', 'default' => (string) $field[2] );
		}
	}
	return $atts;
}

/**
 * Register the sections and the editor script.
 */
function gemr_core_register_blocks() {
	wp_register_script(
		'gemr-core-blocks',
		GEMR_CORE_URL . 'assets/js/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
		GEMR_CORE_VERSION,
		true
	);

	$design = gemr_core_design_options();
	$client = array();
	foreach ( gemr_core_block_defs() as $name => $def ) {
		register_block_type(
			'gemr/' . $name,
			array(
				'api_version'     => 3,
				'title'           => $def['title'],
				'description'     => $def['description'],
				'category'        => 'gemr',
				'icon'            => $def['icon'],
				'attributes'      => gemr_core_block_attributes( $def ),
				'supports'        => array(
					'html'            => false,
					'customClassName' => false,
					'reusable'        => true,
				),
				'editor_script'   => 'gemr-core-blocks',
				'render_callback' => static function ( $attributes ) use ( $name ) {
					return gemr_core_block( $name, (array) $attributes );
				},
			)
		);
		$controls = array();
		foreach ( $def['design'] as $key ) {
			$controls[ $key ] = $design[ $key ];
		}
		$client[ 'gemr/' . $name ] = array(
			'title'       => $def['title'],
			'description' => $def['description'],
			'icon'        => $def['icon'],
			'fields'      => $def['fields'],
			'design'      => $controls,
			'attributes'  => gemr_core_block_attributes( $def ),
		);
	}

	wp_add_inline_script(
		'gemr-core-blocks',
		'window.gemrCoreBlocks = ' . wp_json_encode(
			array(
				'blocks' => $client,
				'l10n'   => array(
					'content'   => __( 'المحتوى', 'gemr-core' ),
					'design'    => __( 'التصميم', 'gemr-core' ),
					'reset'     => __( 'إعادة ضبط إلى الهوية', 'gemr-core' ),
					'wide'      => __( 'بعرض الشاشة', 'gemr-core' ),
					'hidden'    => __( 'إخفاء هذا القسم', 'gemr-core' ),
					'visibility' => __( 'الظهور', 'gemr-core' ),
					'add'       => __( 'إضافة عنصر', 'gemr-core' ),
					'remove'    => __( 'حذف', 'gemr-core' ),
					'up'        => __( 'تحريك لأعلى', 'gemr-core' ),
					'choose'    => __( 'اختيار صورة', 'gemr-core' ),
					'clear'     => __( 'إزالة الصورة', 'gemr-core' ),
					'item'      => __( 'عنصر', 'gemr-core' ),
					'zero'      => __( '0 = القيمة الافتراضية', 'gemr-core' ),
				),
			)
		) . ';',
		'before'
	);
}
add_action( 'init', 'gemr_core_register_blocks', 20 );

/**
 * Editor category.
 *
 * @param array $categories Categories.
 */
function gemr_core_block_category( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'gemr',
			'title' => __( 'أقسام المؤسسة', 'gemr-core' ),
		)
	);
	return $categories;
}
add_filter( 'block_categories_all', 'gemr_core_block_category' );

/**
 * Normalise raw attributes against the definition: types, allowed tokens, effective design values.
 *
 * @param array $def  Definition.
 * @param array $atts Raw attributes.
 */
function gemr_core_block_normalize( array $def, array $atts ) {
	$design = gemr_core_design_options();
	$out    = array(
		'hidden' => ! empty( $atts['hidden'] ),
		'wide'   => ! empty( $atts['wide'] ),
	);
	foreach ( array( 'cols', 'spacing', 'bg', 'accent', 'card' ) as $key ) {
		$value = isset( $atts[ $key ] ) ? (string) $atts[ $key ] : '';
		$value = isset( $design[ $key ]['options'][ $value ] ) ? $value : '';
		if ( '' === $value ) {
			$value = isset( $def['defaults'][ $key ] ) ? (string) $def['defaults'][ $key ] : '';
		}
		$out[ $key ] = $value;
	}
	foreach ( $def['fields'] as $key => $field ) {
		$raw = $atts[ $key ] ?? $field[2];
		switch ( $field[0] ) {
			case 'number':
				$out[ $key ] = max( 0, (int) $raw );
				if ( 0 === $out[ $key ] && isset( $def['defaults'][ $key ] ) ) {
					$out[ $key ] = (int) $def['defaults'][ $key ];
				}
				break;
			case 'image':
				$out[ $key ] = absint( $raw );
				break;
			case 'toggle':
				$out[ $key ] = (bool) $raw;
				break;
			case 'select':
				$raw         = (string) $raw;
				$out[ $key ] = isset( $field[3][ $raw ] ) ? $raw : (string) $field[2];
				break;
			case 'url':
				$out[ $key ] = esc_url_raw( trim( (string) $raw ) );
				break;
			case 'textarea':
				$out[ $key ] = sanitize_textarea_field( (string) $raw );
				break;
			case 'repeater':
				$rows = array();
				foreach ( (array) $raw as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$clean = array();
					foreach ( $field[3] as $sub => $sub_def ) {
						$value = isset( $row[ $sub ] ) ? (string) $row[ $sub ] : '';
						if ( 'url' === $sub_def[0] ) {
							$value = esc_url_raw( trim( $value ) );
						} elseif ( 'select' === $sub_def[0] ) {
							$value = isset( $sub_def[2][ $value ] ) ? $value : '';
						} else {
							$value = sanitize_text_field( $value );
						}
						$clean[ $sub ] = $value;
					}
					$rows[] = $clean;
				}
				$out[ $key ] = $rows;
				break;
			default:
				$out[ $key ] = sanitize_text_field( (string) $raw );
		}
	}
	return $out;
}

/**
 * Render a section by name. Usable from templates: gemr_core_block( 'news', array( 'count' => 3 ) ).
 *
 * @param string $name    Section name without the namespace.
 * @param array  $atts    Attributes.
 * @param array  $context Extra query context (e.g. tax filter) supplied by templates.
 */
function gemr_core_block( $name, array $atts = array(), array $context = array() ) {
	$defs = gemr_core_block_defs();
	if ( ! isset( $defs[ $name ] ) ) {
		return '';
	}
	$def = $defs[ $name ];
	$a   = gemr_core_block_normalize( $def, $atts );

	if ( $a['hidden'] ) {
		return gemr_core_is_editor_preview()
			? '<div class="gemr-editor-note">' . esc_html__( 'هذا القسم مخفي عن الزوار.', 'gemr-core' ) . '</div>'
			: '';
	}

	$key  = 'block|' . $name . '|' . md5( (string) wp_json_encode( array( $a, $context, gemr_core_section_kickers(), gemr_core_ore_symbol_mode() ) ) );
	$html = gemr_core_cache(
		$key,
		static function () use ( $name, $def, $a, $context ) {
			return gemr_core_block_build( $name, $def, $a, $context );
		}
	);

	if ( false !== strpos( (string) $html, 'data-gemr-geo' ) ) {
		gemr_core_geo_enqueue(); // Cached markup: the map script still has to be loaded.
	}
	if ( false !== strpos( (string) $html, 'data-gemr-news' ) ) {
		wp_enqueue_script( 'gemr-core-news', GEMR_CORE_URL . 'assets/js/news.js', array(), GEMR_CORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	if ( '' === $html && gemr_core_is_editor_preview() ) {
		return '<div class="gemr-editor-note">' . sprintf(
			/* translators: %s: section title. */
			esc_html__( 'قسم "%s" لا يظهر في الموقع حالياً لأنه لا يحتوي بيانات.', 'gemr-core' ),
			esc_html( $def['title'] )
		) . '</div>';
	}
	return $html;
}

/**
 * Build the section markup (uncached).
 *
 * @param string $name    Name.
 * @param array  $def     Definition.
 * @param array  $a       Normalised attributes.
 * @param array  $context Context.
 */
function gemr_core_block_build( $name, array $def, array $a, array $context ) {
	$template = gemr_core_locate( 'blocks/' . $name . '.php' );
	if ( '' === $template ) {
		return '';
	}

	$classes = array( 'gemr-section', 'gemr-b-' . $name );
	foreach ( array( 'bg' => 'is-bg-', 'spacing' => 'is-space-', 'accent' => 'is-accent-', 'card' => 'is-card-', 'cols' => 'has-cols-' ) as $key => $prefix ) {
		if ( '' !== $a[ $key ] ) {
			$classes[] = $prefix . $a[ $key ];
		}
	}
	if ( $a['wide'] ) {
		$classes[] = 'is-wide';
	}
	$class = implode( ' ', array_map( 'sanitize_html_class', $classes ) );

	ob_start();
	include $template;
	$inner = trim( (string) ob_get_clean() );
	if ( '' === $inner ) {
		return '';
	}
	if ( ! empty( $def['bare'] ) ) {
		return $inner;
	}

	$head = gemr_core_section_head( $a );
	return sprintf( '<section class="%s"><div class="gemr-container">%s%s</div></section>', esc_attr( $class ), $head, $inner );
}

/**
 * Whether sections show the small line above their title (theme setting, Site settings > Appearance).
 */
function gemr_core_section_kickers() {
	return (bool) apply_filters( 'gemr_core_section_kickers', true );
}

/**
 * Section header: kicker, title, description and the "all" link. Each part prints only when set.
 *
 * @param array $a     Attributes.
 * @param int   $level Heading level.
 */
function gemr_core_section_head( array $a, $level = 2 ) {
	$kicker = isset( $a['kicker'] ) ? trim( (string) $a['kicker'] ) : '';
	$title  = isset( $a['title'] ) ? trim( (string) $a['title'] ) : '';
	if ( '' !== $kicker && ! gemr_core_section_kickers() ) {
		if ( '' === $title ) { // A section named only by its small line keeps it, as its heading.
			$title = $kicker;
			$level = 3;
		}
		$kicker = '';
	}
	$text   = isset( $a['text'] ) ? trim( (string) $a['text'] ) : '';
	$link   = gemr_core_button( $a['linkText'] ?? '', $a['linkUrl'] ?? '', 'gemr-more' );
	if ( '' === $kicker && '' === $title && '' === $text && '' === $link ) {
		return '';
	}
	$level = max( 2, min( 4, (int) $level ) );
	$out   = '<header class="gemr-section-head"><div>';
	if ( '' !== $kicker ) {
		$out .= '<span class="gemr-kicker">' . esc_html( $kicker ) . '</span>';
	}
	if ( '' !== $title ) {
		$out .= sprintf( '<h%1$d class="gemr-section-title">%2$s</h%1$d>', $level, esc_html( $title ) );
	}
	if ( '' !== $text ) {
		$out .= '<p class="gemr-section-text">' . esc_html( $text ) . '</p>';
	}
	return $out . '</div>' . $link . '</header>';
}

/**
 * Default section styles: one small file on the front end, and the same file inside the editor canvas.
 */
function gemr_core_section_styles() {
	wp_enqueue_style( 'gemr-core-sections', GEMR_CORE_URL . 'assets/css/sections.css', array(), GEMR_CORE_VERSION );
}
add_action( 'wp_enqueue_scripts', 'gemr_core_section_styles', 20 );
add_action( 'enqueue_block_assets', 'gemr_core_section_styles' );

/* -------------------------------------------------------------------------- */
/* News category filter without reloading the page                            */
/* -------------------------------------------------------------------------- */

/**
 * GET /wp-json/gemr/v1/news?cat=&count=&featured=&images=&lang= : the news list of one category, as the
 * "Latest news" section prints it (used by its category chips).
 */
function gemr_core_news_route() {
	register_rest_route(
		'gemr/v1',
		'/news',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'gemr_core_news_rest',
			'args'                => array(
				'cat'      => array( 'sanitize_callback' => 'absint' ),
				'count'    => array( 'sanitize_callback' => 'absint' ),
				'featured' => array( 'sanitize_callback' => 'absint' ),
				'images'   => array( 'sanitize_callback' => 'absint' ),
				'style'    => array( 'sanitize_callback' => 'sanitize_key' ),
				'lang'     => array( 'sanitize_callback' => 'sanitize_key' ),
			),
		)
	);
}
add_action( 'rest_api_init', 'gemr_core_news_route' );

/**
 * Builds the list.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function gemr_core_news_rest( WP_REST_Request $request ) {
	$lang = (string) $request['lang'];
	if ( '' !== $lang && function_exists( 'pll_languages_list' ) && in_array( $lang, (array) pll_languages_list(), true ) ) {
		$locale = function_exists( 'gemr_core_lang_locale' ) ? (string) gemr_core_lang_locale( $lang ) : '';
		if ( '' !== $locale ) {
			switch_to_locale( $locale ); // Dates and interface words in the visitor's language.
		}
	} else {
		$lang = '';
	}
	$defs     = gemr_core_block_defs();
	$a        = gemr_core_block_normalize(
		$defs['news'],
		array(
			'count'    => min( 12, max( 1, (int) $request['count'] ) ),
			'category' => $request['cat'] ? (string) $request['cat'] : '',
			'featured' => (bool) $request['featured'],
			'images'   => (bool) $request['images'],
			'style'    => (string) $request['style'],
			'filters'  => false,
		)
	);
	$context  = array( 'lang' => $lang );
	$template = gemr_core_locate( 'blocks/news.php' );
	ob_start();
	if ( '' !== $template ) {
		include $template;
	}
	$response = new WP_REST_Response( array( 'html' => trim( (string) ob_get_clean() ) ) );
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}
