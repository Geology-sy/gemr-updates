<?php
/**
 * Parts of the pages this theme draws itself (governorate, ore, directorate). The order, visibility
 * and headings are chosen in Settings > Page parts (GEMR Core); without the plugin the parts keep
 * the order written here.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages and their parts. heading: null = the part has no heading, '' = worked out per page.
 *
 * @return array<string,array>
 */
function gemr_strata_layout_defs() {
	return array(
		'governorate' => array(
			'title' => __( 'صفحة المحافظة', 'gemr-strata' ),
			'note'  => __( 'الخريطة والمواقع والاحتياطيات يظهران متجاورين إذا جاءا متتاليين.', 'gemr-strata' ),
			'parts' => array(
				'description'   => array(
					'label'   => __( 'الوصف', 'gemr-strata' ),
					'help'    => __( 'خانة الوصف في المحافظة، حين يوجد سطر تعريفي في أعلى الصفحة.', 'gemr-strata' ),
					'heading' => null,
				),
				'headline'      => array(
					'label'   => __( 'الرقم الرئيسي', 'gemr-strata' ),
					'heading' => null,
				),
				'ores'          => array(
					'label'   => __( 'خامات المحافظة', 'gemr-strata' ),
					'heading' => null,
				),
				'map'           => array(
					'label'   => __( 'الخريطة', 'gemr-strata' ),
					'heading' => null,
				),
				'reserves'      => array(
					'label'   => __( 'المواقع والاحتياطيات', 'gemr-strata' ),
					'help'    => __( 'الجدول وملاحظته والأولوية.', 'gemr-strata' ),
					'heading' => __( 'المواقع والاحتياطيات', 'gemr-strata' ),
				),
				'opportunities' => array(
					'label'   => __( 'الفرص الاستثمارية', 'gemr-strata' ),
					'help'    => __( 'الفرص المنشورة في المحافظة، أو الأفكار المقترحة إن لم توجد.', 'gemr-strata' ),
					'heading' => '',
				),
				'branch'        => array(
					'label'   => __( 'فرع المؤسسة في المحافظة', 'gemr-strata' ),
					'help'    => __( 'الفرع المرتبط بالمحافظة: معلومات التواصل والدوائر أو الأقسام.', 'gemr-strata' ),
					'heading' => __( 'فرع المؤسسة في المحافظة', 'gemr-strata' ),
				),
			),
		),
		'ore'         => array(
			'title' => __( 'صفحة الخام', 'gemr-strata' ),
			'parts' => array(
				'content'       => array(
					'label'    => __( 'نص الصفحة', 'gemr-strata' ),
					'heading'  => null,
					'required' => true,
				),
				'map'           => array(
					'label'   => __( 'مواقع الانتشار', 'gemr-strata' ),
					'heading' => __( 'مواقع الانتشار', 'gemr-strata' ),
				),
				'opportunities' => array(
					'label'   => __( 'الفرص الاستثمارية', 'gemr-strata' ),
					'heading' => __( 'فرص استثمارية لهذا الخام', 'gemr-strata' ),
				),
				'news'          => array(
					'label'   => __( 'الأخبار والدراسات', 'gemr-strata' ),
					'heading' => __( 'أخبار ودراسات عن هذا الخام', 'gemr-strata' ),
				),
				'files'         => array(
					'label'   => __( 'ملفات للتحميل', 'gemr-strata' ),
					'column'  => 'aside',
					'heading' => __( 'تحميل', 'gemr-strata' ),
				),
				'unit'          => array(
					'label'   => __( 'الجهة المختصة', 'gemr-strata' ),
					'column'  => 'aside',
					'heading' => __( 'الجهة المختصة', 'gemr-strata' ),
				),
				'others'        => array(
					'label'   => __( 'خامات أخرى', 'gemr-strata' ),
					'column'  => 'aside',
					'heading' => __( 'خامات أخرى', 'gemr-strata' ),
				),
			),
		),
		'unit'        => array(
			'title' => __( 'صفحة المديرية أو الفرع', 'gemr-strata' ),
			'parts' => array(
				'content'   => array(
					'label'    => __( 'نص الصفحة', 'gemr-strata' ),
					'heading'  => null,
					'required' => true,
				),
				'tree'      => array(
					'label'   => __( 'الهيكل الإداري', 'gemr-strata' ),
					'help'    => __( 'الدوائر أو الأقسام والشعب، من خانة «الهيكلية» في صفحة الجهة.', 'gemr-strata' ),
					'heading' => __( 'الهيكل الإداري', 'gemr-strata' ),
				),
				'children'  => array(
					'label'   => __( 'الجهات التابعة', 'gemr-strata' ),
					'help'    => __( 'العنوان التلقائي من نوعها: الدوائر، الشعب…', 'gemr-strata' ),
					'heading' => '',
				),
				'services'  => array(
					'label'   => __( 'الخدمات', 'gemr-strata' ),
					'heading' => __( 'خدمات تقدّمها الجهة', 'gemr-strata' ),
				),
				'news'      => array(
					'label'   => __( 'الأخبار', 'gemr-strata' ),
					'heading' => __( 'أخبار الجهة', 'gemr-strata' ),
				),
				'governorate' => array(
					'label'   => __( 'المحافظة (في صفحة الفرع)', 'gemr-strata' ),
					'column'  => 'aside',
					'help'    => __( 'محافظة الفرع: خاماتها وفرصها الاستثمارية.', 'gemr-strata' ),
					'heading' => __( 'المحافظة', 'gemr-strata' ),
				),
				'siblings'  => array(
					'label'   => __( 'جهات من النوع نفسه', 'gemr-strata' ),
					'column'  => 'aside',
					'help'    => __( 'العنوان التلقائي من نوع الجهة.', 'gemr-strata' ),
					'heading' => '',
				),
				'structure' => array(
					'label'   => __( 'رابط الهيكل التنظيمي', 'gemr-strata' ),
					'column'  => 'aside',
					'heading' => __( 'الهيكل التنظيمي', 'gemr-strata' ),
				),
			),
		),
	);
}

/**
 * Registers the pages with GEMR Core (Settings > Page parts).
 *
 * @param array $defs Pages declared so far.
 */
function gemr_strata_register_layouts( $defs ) {
	return array_merge( (array) $defs, gemr_strata_layout_defs() );
}
add_filter( 'gemr_core_layout_defs', 'gemr_strata_register_layouts' );

/**
 * Visible parts of a page in the chosen order: key => [ heading, custom ].
 *
 * @param string $page   governorate, ore or unit.
 * @param string $column main, aside or '' for both.
 * @return array<string,array{heading:string,custom:bool}>
 */
function gemr_strata_layout( $page, $column = '' ) {
	if ( function_exists( 'gemr_core_layout' ) ) {
		return gemr_core_layout( $page, $column );
	}
	$out = array();
	foreach ( (array) ( gemr_strata_layout_defs()[ $page ]['parts'] ?? array() ) as $key => $part ) {
		if ( '' === $column || ( $part['column'] ?? 'main' ) === $column ) {
			$out[ $key ] = array(
				'heading' => (string) ( $part['heading'] ?? '' ),
				'custom'  => false,
			);
		}
	}
	return $out;
}
