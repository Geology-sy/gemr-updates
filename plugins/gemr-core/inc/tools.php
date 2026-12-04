<?php
/**
 * Tools screen: create the default pages, clear the section cache, read the search and 404 logs.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default homepage as serialised blocks, matching the approved layout.
 */
function gemr_core_default_home_content() {
	$ores   = (string) get_post_type_archive_link( 'gemr_ore' );
	$opps   = (string) get_post_type_archive_link( 'gemr_opportunity' );
	$pubs   = (string) get_post_type_archive_link( 'gemr_publication' );
	$svc    = (string) get_post_type_archive_link( 'gemr_service' );
	$news   = (string) get_post_type_archive_link( 'post' );
	$block  = static function ( $name, $attrs ) {
		return array(
			'blockName'    => 'gemr/' . $name,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
	};
	$blocks = array(
		$block(
			'hero',
			array(
				'kicker'   => 'تأسست بالمرسوم رقم 136 لعام 1977',
				'text'     => 'الجهة الوطنية المختصة بالمسح الجيولوجي والتنقيب، وتقييم الثروات المعدنية والصخرية، والدراسات والخدمات الجيولوجية والمخبرية.',
				'btn1Text' => 'دليل الخامات',
				'btn1Url'  => $ores,
				'btn2Text' => 'الفرص الاستثمارية',
				'btn2Url'  => $opps,
				'mapUrl'   => $ores,
			)
		),
		$block( 'news', array( 'kicker' => 'أعمال المؤسسة', 'title' => 'آخر الأخبار', 'linkText' => 'كل الأخبار', 'linkUrl' => $news ) ),
		$block( 'ores', array( 'kicker' => 'الثروات المعدنية', 'title' => 'دليل الخامات', 'text' => 'لكل خام صفحة: الخصائص، الاستخدامات، مواقع الانتشار، المصادر.', 'linkText' => 'الدليل الكامل', 'linkUrl' => $ores ) ),
		$block( 'opportunities', array( 'kicker' => 'الاستثمار والتراخيص', 'title' => 'الفرص الاستثمارية المطروحة', 'linkText' => 'استعرض الفرص', 'linkUrl' => $opps ) ),
		$block( 'procedures', array( 'kicker' => 'دليل الإجراءات' ) ),
		$block(
			'numbers',
			array(
				'kicker' => 'بالأرقام',
				'title'  => 'المؤسسة في أرقام',
				'items'  => array(
					array( 'value' => '1977', 'label' => 'سنة التأسيس بالمرسوم رقم 136' ),
					array( 'value' => '%ores%', 'label' => 'خاماً في دليل الخامات' ),
					array( 'value' => '185,180 كم²', 'label' => 'مساحة الجمهورية العربية السورية' ),
					array( 'value' => '~75%', 'label' => 'من الأراضي تشكيلات رسوبية' ),
					array( 'value' => '%branches%', 'label' => 'فرعاً في المحافظات' ),
				),
			)
		),
		$block(
			'cards',
			array(
				'kicker' => 'الخرائط والبيانات',
				'title'  => 'المعلومات الجيولوجية',
				'items'  => array(
					array( 'title' => 'فهرس الخرائط والمنشورات', 'text' => 'الخرائط والدراسات والتقارير حسب النوع وسنة الإصدار.', 'url' => $pubs, 'icon' => 'layers' ),
					array( 'title' => 'بنك المعلومات الجيولوجي', 'text' => 'الانتقال إلى بنك المعلومات الجيولوجي الرقمي.', 'url' => 'https://www.geobank.sy', 'icon' => 'cube' ),
				),
			)
		),
		$block( 'services', array( 'kicker' => 'الخدمات', 'title' => 'خدمات المؤسسة', 'linkText' => 'دليل الخدمات كاملاً', 'linkUrl' => $svc ) ),
		$block( 'tenders', array() ),
		$block( 'complaints', array( 'text' => 'تُعامل الشكوى بسرية وتصل إلى المدير العام مباشرة، ويمكن التقديم دون ذكر الاسم.' ) ),
	);
	return serialize_blocks( $blocks );
}

/**
 * Offer the default homepage as a pattern too, so an editor can restore it at any time.
 */
function gemr_core_register_patterns() {
	register_block_pattern_category( 'gemr', array( 'label' => __( 'أقسام المؤسسة', 'gemr-core' ) ) );
	register_block_pattern(
		'gemr/home',
		array(
			'title'       => __( 'الصفحة الرئيسية الافتراضية', 'gemr-core' ),
			'description' => __( 'كل أقسام الصفحة الرئيسية بالترتيب المعتمد.', 'gemr-core' ),
			'categories'  => array( 'gemr' ),
			'content'     => gemr_core_default_home_content(),
		)
	);
}
add_action( 'init', 'gemr_core_register_patterns', 30 );

/**
 * Create the starter pages (idempotent): homepage, news page, contact page.
 *
 * @return string[] Messages.
 */
function gemr_core_create_default_pages() {
	$messages = array();

	$home_id = (int) get_option( 'page_on_front' );
	if ( 'page' !== get_option( 'show_on_front' ) || ! $home_id || 'publish' !== get_post_status( $home_id ) ) {
		$news_id = (int) get_option( 'page_for_posts' );
		if ( ! $news_id || 'publish' !== get_post_status( $news_id ) ) {
			$news_id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => 'الأخبار',
					'post_name'   => 'news',
				)
			);
		}
		// The reading settings must be in place before the homepage is built, so its links point to the news page.
		update_option( 'show_on_front', 'page' );
		if ( $news_id && ! is_wp_error( $news_id ) ) {
			update_option( 'page_for_posts', (int) $news_id );
		}
		$home_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'الرئيسية',
				'post_name'    => 'home',
				'post_content' => gemr_core_default_home_content(),
			)
		);
		if ( $home_id && ! is_wp_error( $home_id ) ) {
			update_option( 'page_on_front', (int) $home_id );
			$messages[] = __( 'أُنشئت الصفحة الرئيسية وصفحة الأخبار وعُيّنتا في إعدادات القراءة.', 'gemr-core' );
		}
	} else {
		$messages[] = __( 'الصفحة الرئيسية موجودة مسبقاً، فلم يتغير شيء. لاسترجاع التصميم الافتراضي أضف نمط "الصفحة الرئيسية الافتراضية" من المحرر.', 'gemr-core' );
	}

	if ( ! get_page_by_path( 'contact' ) ) {
		$block   = static function ( $name, $attrs ) {
			return array( 'blockName' => 'gemr/' . $name, 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() );
		};
		$content = serialize_blocks(
			array(
				$block( 'contact', array() ),
				$block( 'complaints', array( 'bg' => 'wheat', 'text' => 'تُعامل الشكوى بسرية وتصل إلى المدير العام مباشرة.' ) ),
				$block( 'units', array( 'title' => 'الفروع في المحافظات', 'kind' => 'branch' ) ),
			)
		);
		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'اتصل بنا',
				'post_name'    => 'contact',
				'post_content' => $content,
			)
		);
		$messages[] = __( 'أُنشئت صفحة "اتصل بنا".', 'gemr-core' );
	}
	flush_rewrite_rules( false );
	gemr_core_cache_flush();
	return $messages;
}

/**
 * Menu entry.
 */
function gemr_core_tools_menu() {
	add_management_page(
		__( 'أدوات موقع المؤسسة', 'gemr-core' ),
		__( 'أدوات موقع المؤسسة', 'gemr-core' ),
		'manage_options',
		'gemr-core-tools',
		'gemr_core_tools_page'
	);
}
add_action( 'admin_menu', 'gemr_core_tools_menu' );

/**
 * Tools screen.
 */
function gemr_core_tools_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$messages = array();
	if ( isset( $_POST['gemr_tool'], $_POST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'gemr_core_tools' ) ) {
		$tool = sanitize_key( wp_unslash( $_POST['gemr_tool'] ) );
		if ( 'pages' === $tool ) {
			$messages = gemr_core_create_default_pages();
		} elseif ( 'cache' === $tool ) {
			gemr_core_cache_flush();
			$messages[] = __( 'مُسح التخزين المؤقت للأقسام.', 'gemr-core' );
		} elseif ( 'logs' === $tool ) {
			delete_option( 'gemr_core_log_search' );
			delete_option( 'gemr_core_log_404' );
			$messages[] = __( 'مُسح سجلّا البحث والروابط المكسورة.', 'gemr-core' );
		}
	}
	$button = static function ( $tool, $label, $primary = false ) {
		echo '<form method="post" style="display:inline-block;margin-inline-end:8px">';
		wp_nonce_field( 'gemr_core_tools' );
		echo '<input type="hidden" name="gemr_tool" value="' . esc_attr( $tool ) . '">';
		submit_button( $label, $primary ? 'primary' : 'secondary', 'submit', false );
		echo '</form>';
	};
	$table = static function ( $title, $option, $with_results ) {
		$log = get_option( $option, array() );
		$log = is_array( $log ) ? $log : array();
		uasort(
			$log,
			static function ( $a, $b ) {
				return $b['n'] <=> $a['n'];
			}
		);
		echo '<h2>' . esc_html( $title ) . '</h2>';
		if ( ! $log ) {
			echo '<p>' . esc_html__( 'لا توجد بيانات بعد.', 'gemr-core' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>' . esc_html__( 'العنصر', 'gemr-core' ) . '</th><th>' . esc_html__( 'المرات', 'gemr-core' ) . '</th>';
		if ( $with_results ) {
			echo '<th>' . esc_html__( 'عدد النتائج', 'gemr-core' ) . '</th>';
		}
		echo '<th>' . esc_html__( 'آخر مرة', 'gemr-core' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( $log, 0, 100, true ) as $key => $row ) {
			echo '<tr><td>' . esc_html( (string) $key ) . '</td><td>' . (int) $row['n'] . '</td>';
			if ( $with_results ) {
				echo '<td>' . ( isset( $row['r'] ) ? (int) $row['r'] : '' ) . '</td>';
			}
			echo '<td>' . esc_html( wp_date( 'j F Y', (int) ( $row['t'] ?? 0 ) ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	};
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'أدوات موقع المؤسسة', 'gemr-core' ); ?></h1>
		<?php foreach ( $messages as $message ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( $message ); ?></p></div>
		<?php endforeach; ?>
		<p><?php esc_html_e( 'إنشاء الصفحات الأساسية آمن عند التكرار: لا يستبدل صفحة موجودة.', 'gemr-core' ); ?></p>
		<p>
			<?php
			$button( 'pages', __( 'إنشاء الصفحات الأساسية', 'gemr-core' ), true );
			$button( 'cache', __( 'مسح التخزين المؤقت للأقسام', 'gemr-core' ) );
			$button( 'logs', __( 'مسح السجلات', 'gemr-core' ) );
			?>
		</p>
		<?php
		$table( __( 'عمليات البحث داخل الموقع', 'gemr-core' ), 'gemr_core_log_search', true );
		$table( __( 'روابط غير موجودة (404)', 'gemr-core' ), 'gemr_core_log_404', false );
		if ( current_user_can( 'manage_options' ) ) {
			printf( '<p><a href="%s">%s</a></p>', esc_url( admin_url( 'options-general.php?page=gemr-core-redirects#gemr-missing' ) ), esc_html__( 'حوّل أي رابط منها إلى صفحته الجديدة من الإعدادات ← التحويلات', 'gemr-core' ) );
		}
		?>
	</div>
	<?php
}
