<?php
/**
 * Customizer: footer text and the state emblem shown in the footer.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register settings.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function gemr_strata_customize( $wp_customize ) {
	$wp_customize->add_section(
		'gemr_footer',
		array(
			'title'    => __( 'الفوتر', 'gemr-strata' ),
			'priority' => 120,
		)
	);
	$wp_customize->add_setting(
		'gemr_footer_about',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'gemr_footer_about',
		array(
			'label'   => __( 'نص تعريفي قصير', 'gemr-strata' ),
			'section' => 'gemr_footer',
			'type'    => 'textarea',
		)
	);
	$wp_customize->add_setting(
		'gemr_emblem',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'gemr_emblem',
			array(
				'label'       => __( 'شعار الجمهورية (يظهر في الفوتر فقط)', 'gemr-strata' ),
				'description' => __( 'استخدم الملف الرسمي كما ورد في دليل الهوية البصرية.', 'gemr-strata' ),
				'section'     => 'gemr_footer',
				'mime_type'   => 'image',
			)
		)
	);
}
add_action( 'customize_register', 'gemr_strata_customize' );
