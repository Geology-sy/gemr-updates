<?php
/**
 * Search and AI visibility: titles, descriptions, Open Graph, structured data, robots.txt, sitemaps.
 * Stands down automatically when a dedicated SEO plugin is active, to avoid duplicate tags.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this module should output head tags.
 */
function gemr_core_seo_enabled() {
	$other = defined( 'AIOSEO_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' );
	return (bool) apply_filters( 'gemr_core_seo_enabled', ! $other );
}

/**
 * Title templates per content type.
 *
 * @param array $parts Title parts.
 */
function gemr_core_title_parts( $parts ) {
	if ( ! gemr_core_seo_enabled() ) {
		return $parts;
	}
	if ( is_404() ) {
		$parts['title'] = __( 'الصفحة غير موجودة', 'gemr-core' ); // WordPress's own wording ends with a full stop.
		return $parts;
	}
	if ( is_front_page() ) {
		$home = trim( (string) gemr_core_org( 'seo_home_title' ) );
		return '' !== $home ? array( 'title' => $home ) : $parts;
	}
	if ( is_post_type_archive() ) {
		$seo = gemr_core_archive_seo( (string) get_query_var( 'post_type' ) );
		if ( '' !== $seo[0] ) {
			$parts['title'] = $seo[0];
		}
		return $parts;
	}
	if ( is_tax( 'gemr_governorate' ) ) {
		/* translators: %s: governorate name. */
		$parts['title'] = sprintf( __( '%s: الخامات والمواقع والاحتياطيات', 'gemr-core' ), single_term_title( '', false ) );
		return $parts;
	}
	if ( ! is_singular() ) {
		return $parts;
	}
	$custom = trim( (string) get_post_meta( get_queried_object_id(), 'gemr_seo_title', true ) );
	if ( '' !== $custom ) {
		$parts['title'] = $custom;
		return $parts;
	}
	$id    = get_queried_object_id();
	$title = get_the_title( $id );
	switch ( get_post_type( $id ) ) {
		case 'gemr_ore':
			/* translators: %s: ore name. */
			$parts['title'] = sprintf( __( '%s في سوريا: المواقع والاستخدامات', 'gemr-core' ), $title );
			break;
		case 'gemr_procedure':
			/* translators: %s: procedure name. */
			$parts['title'] = sprintf( __( '%s: الخطوات والوثائق والأجور', 'gemr-core' ), $title );
			break;
		case 'gemr_unit':
			/* translators: %s: unit name. */
			$parts['title'] = sprintf( __( '%s: المهام والخدمات والتواصل', 'gemr-core' ), $title );
			break;
		case 'gemr_tender':
			$close = gemr_core_format_date( (string) gemr_core_get( $id, 'gemr_close_date' ) );
			if ( '' !== $close ) {
				/* translators: 1: tender title, 2: closing date. */
				$with = sprintf( __( '%1$s (يُغلق %2$s)', 'gemr-core' ), $title, $close );
				// The closing date only when results still show it whole (70 characters); otherwise it is in the description.
				if ( mb_strlen( wp_strip_all_tags( $with ) ) <= 70 ) {
					$parts['title'] = $with;
				}
			}
			break;
		case 'gemr_law':
			$no   = (string) gemr_core_get( $id, 'gemr_law_no' );
			$year = (string) gemr_core_get( $id, 'gemr_law_year' );
			$type = get_the_terms( $id, 'gemr_law_type' );
			if ( '' !== $no && '' !== $year && $type && ! is_wp_error( $type ) ) {
				/* translators: 1: law type, 2: number, 3: year, 4: title. */
				$parts['title'] = sprintf( __( '%1$s رقم %2$s لعام %3$s: %4$s', 'gemr-core' ), $type[0]->name, $no, $year, $title );
			}
			break;
	}
	return $parts;
}
add_filter( 'document_title_parts', 'gemr_core_title_parts' );

/**
 * The short name after each title (Settings > Organisation), left out when the title is already long
 * or already names the establishment: search results show about 60 characters.
 *
 * @param array $parts Title parts.
 */
function gemr_core_title_suffix( $parts ) {
	$name = trim( (string) gemr_core_org( 'seo_name' ) );
	if ( ! gemr_core_seo_enabled() || is_front_page() || '' === $name ) {
		return $parts;
	}
	unset( $parts['tagline'] );
	$title = (string) ( $parts['title'] ?? '' );
	$full  = (string) get_bloginfo( 'name' );
	$named = false !== mb_strpos( $title, $name ) || ( '' !== $full && false !== mb_strpos( $title, $full ) );
	if ( '' === $title || $named || mb_strlen( $title ) + mb_strlen( $name ) + 3 > 65 ) {
		unset( $parts['site'] );
	} else {
		$parts['site'] = $name;
	}
	return $parts;
}
add_filter( 'document_title_parts', 'gemr_core_title_suffix', 20 );

/**
 * Title and description of each section's list page in search results; editable in Interface phrases.
 *
 * @param string $type Post type.
 * @return array{0:string,1:string}
 */
function gemr_core_archive_seo( $type ) {
	$all = array(
		'gemr_ore'         => array( __( 'الخامات المعدنية في سوريا', 'gemr-core' ), __( 'الخامات المعدنية في سوريا: أماكن وجودها في المحافظات، واحتياطياتها المنشورة، واستخداماتها في الصناعة والبناء.', 'gemr-core' ) ),
		'gemr_opportunity' => array( __( 'فرص الاستثمار التعديني في سوريا', 'gemr-core' ), __( 'فرص الاستثمار التعديني في المحافظات السورية: دراسات جدوى وفرص مطروحة وأفكار مقترحة، مع الخام والموقع وحالة كل فرصة.', 'gemr-core' ) ),
		'gemr_unit'        => array( __( 'مديريات المؤسسة وفروعها', 'gemr-core' ), __( 'مديريات المؤسسة العامة للجيولوجيا والثروة المعدنية ودوائرها وفروعها في المحافظات، مع مهامها ووسائل التواصل معها.', 'gemr-core' ) ),
		'gemr_law'         => array( __( 'تشريعات الثروة المعدنية والمقالع في سوريا', 'gemr-core' ), __( 'القوانين والمراسيم والقرارات الناظمة للثروة المعدنية والمقالع في سوريا، مع حالة كل تشريع ونصه الرسمي.', 'gemr-core' ) ),
		'gemr_service'     => array( __( 'خدمات المؤسسة العامة للجيولوجيا', 'gemr-core' ), __( 'خدمات المؤسسة العامة للجيولوجيا والثروة المعدنية للمواطنين والمستثمرين: المستفيد والمدة والأجور وطريقة التقديم.', 'gemr-core' ) ),
		'gemr_procedure'   => array( __( 'إجراءات التراخيص المقلعية والتعدينية', 'gemr-core' ), __( 'إجراءات الحصول على التراخيص المقلعية والاستثمار التعديني خطوة بخطوة: الوثائق ومكان التقديم والمدة والأساس القانوني.', 'gemr-core' ) ),
		'gemr_tender'      => array( __( 'مناقصات وطلبات عروض المؤسسة', 'gemr-core' ), __( 'المناقصات وطلبات العروض التي تعلنها المؤسسة العامة للجيولوجيا والثروة المعدنية، مع رقم الإعلان وموعد الإغلاق.', 'gemr-core' ) ),
		'gemr_publication' => array( __( 'المنشورات والخرائط الجيولوجية', 'gemr-core' ), __( 'منشورات المؤسسة العامة للجيولوجيا والثروة المعدنية وخرائطها الجيولوجية: سنة الإصدار والمقياس وطريقة الحصول عليها.', 'gemr-core' ) ),
		'gemr_notice'      => array( __( 'الإعلانات الرسمية للمؤسسة', 'gemr-core' ), __( 'الإعلانات والتعاميم الرسمية الصادرة عن المؤسسة العامة للجيولوجيا والثروة المعدنية.', 'gemr-core' ) ),
	);
	return $all[ $type ] ?? array( '', '' );
}

/**
 * Plain-text description of the current view (max ~160 chars).
 */
function gemr_core_meta_description() {
	$text = '';
	if ( is_front_page() ) {
		$text = (string) gemr_core_org( 'seo_home_desc' );
	} elseif ( is_home() ) {
		$page = (int) get_option( 'page_for_posts' );
		$text = $page ? trim( (string) get_post_meta( $page, 'gemr_seo_desc', true ) ) : '';
		if ( '' === $text ) {
			$text = __( 'أخبار المؤسسة العامة للجيولوجيا والثروة المعدنية ونشاطاتها: الجولات الميدانية، والتعاون مع الجهات الأخرى، وأعمال المسح والتنقيب.', 'gemr-core' );
		}
	} elseif ( is_singular() ) {
		$post   = get_queried_object();
		$custom = trim( (string) get_post_meta( $post->ID, 'gemr_seo_desc', true ) );
		if ( '' !== $custom ) {
			$text = $custom;
		} elseif ( has_excerpt( $post ) ) {
			$text = get_the_excerpt( $post );
		} else {
			// Body text only: drop headings, and keep a space where block tags end.
			$html = preg_replace( '#<h[1-6][^>]*>.*?</h[1-6]>#su', ' ', (string) $post->post_content );
			$html = preg_replace( '#</(p|li|td|th|div|figure)>#i', '$0 ', (string) $html );
			$text = wp_strip_all_tags( strip_shortcodes( (string) $html ) );
		}
		if ( '' === $custom ) {
			$text = gemr_core_seo_complete( $post, (string) $text );
		}
	} elseif ( is_tax( 'gemr_governorate' ) && function_exists( 'gemr_core_gov_profile' ) ) {
		$term = get_queried_object();
		$p    = gemr_core_gov_profile( gemr_core_term_base_slug( $term ) );
		$text = trim( term_description() . ' ' . ( $p['tagline'] ?? '' ) );
		if ( ! empty( $p['headline'] ) ) {
			$text .= '. ' . $p['headline'] . ' ' . ( $p['headline_text'] ?? '' );
		}
	} elseif ( is_category() || is_tax() ) {
		$text = term_description();
		if ( '' === trim( wp_strip_all_tags( (string) $text ) ) ) {
			$term = get_queried_object();
			$name = single_term_title( '', false );
			if ( is_category() ) {
				/* translators: 1: news category, 2: name of the establishment. */
				$text = sprintf( __( 'أخبار %1$s من %2$s.', 'gemr-core' ), $name, get_bloginfo( 'name' ) );
			} else {
				$tax   = $term instanceof WP_Term ? get_taxonomy( $term->taxonomy ) : null;
				$about = $tax ? gemr_core_archive_seo( (string) ( $tax->object_type[0] ?? '' ) )[1] : '';
				/* translators: 1: type name, 2: what the section holds. */
				$text = sprintf( __( '%1$s: %2$s', 'gemr-core' ), $name, '' !== $about ? $about : gemr_core_org( 'seo_home_desc' ) );
			}
		}
	} elseif ( is_post_type_archive() ) {
		$obj  = get_queried_object();
		$text = $obj && ! empty( $obj->description ) ? $obj->description : gemr_core_archive_seo( (string) get_query_var( 'post_type' ) )[1];
	}
	if ( '' === trim( wp_strip_all_tags( (string) $text ) ) ) {
		$text = (string) gemr_core_org( 'seo_home_desc' );
	}
	if ( '' === trim( (string) $text ) ) {
		$text = get_bloginfo( 'description' );
	}
	return gemr_core_seo_trim( (string) $text );
}

/**
 * Plain text cut to 160 characters at a word boundary.
 *
 * @param string $text Text.
 */
function gemr_core_seo_trim( $text ) {
	$text = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
	if ( mb_strlen( $text ) <= 160 ) {
		return $text;
	}
	$cut   = mb_substr( $text, 0, 157 );
	$space = mb_strrpos( $cut, ' ' );
	return rtrim( false !== $space && $space > 100 ? mb_substr( $cut, 0, $space ) : $cut, " \t،,.:;-" ) . '…';
}

/**
 * The label of a list option (Settings > Lists), or ''.
 *
 * @param string $type  Post type.
 * @param string $field Field key.
 * @param string $value Stored value.
 */
function gemr_core_seo_option( $type, $field, $value ) {
	if ( '' === (string) $value ) {
		return '';
	}
	$fields = gemr_core_fields();
	return (string) ( $fields[ $type ][ $field ]['options'][ $value ] ?? '' );
}

/**
 * Names of an item's terms, joined.
 *
 * @param int    $id       Post ID.
 * @param string $taxonomy Taxonomy.
 */
function gemr_core_seo_terms( $id, $taxonomy ) {
	$terms = get_the_terms( $id, $taxonomy );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	return implode( __( '، ', 'gemr-core' ), array_slice( wp_list_pluck( $terms, 'name' ), 0, 3 ) );
}

/**
 * Facts about an item, from its own fields, for its description.
 *
 * @param WP_Post $post Item.
 * @return array<int,string>
 */
function gemr_core_seo_facts( $post ) {
	$id    = $post->ID;
	$type  = $post->post_type;
	$facts = array();
	$get   = static function ( $key ) use ( $id ) {
		return trim( wp_strip_all_tags( (string) gemr_core_get( $id, $key ) ) );
	};
	$gov   = gemr_core_seo_terms( $id, 'gemr_governorate' );
	$org   = (string) get_bloginfo( 'name' );
	switch ( $type ) {
		case 'gemr_opportunity':
			$kind = gemr_core_seo_option( $type, 'gemr_opp_type', $get( 'gemr_opp_type' ) );
			$line = '' !== $kind ? $kind : __( 'فرصة استثمار تعديني', 'gemr-core' );
			if ( '' !== $get( 'gemr_site' ) ) {
				/* translators: 1: kind of opportunity, 2: place. */
				$line = sprintf( __( '%1$s في %2$s', 'gemr-core' ), $line, $get( 'gemr_site' ) );
			}
			if ( '' !== $gov ) {
				/* translators: 1: sentence so far, 2: governorate. */
				$line = sprintf( __( '%1$s، محافظة %2$s', 'gemr-core' ), $line, $gov );
			}
			$facts[] = $line;
			$ores    = gemr_core_seo_terms( $id, 'gemr_ore_term' );
			if ( '' !== $ores ) {
				/* translators: %s: ores. */
				$facts[] = sprintf( __( 'الخام: %s', 'gemr-core' ), $ores );
			}
			$status = gemr_core_seo_option( $type, 'gemr_status', $get( 'gemr_status' ) );
			if ( '' !== $status ) {
				/* translators: %s: status. */
				$facts[] = sprintf( __( 'الحالة: %s', 'gemr-core' ), $status );
			}
			break;
		case 'gemr_unit':
			$parent  = $post->post_parent ? get_the_title( $post->post_parent ) : '';
			$facts[] = '' !== $parent
				/* translators: 1: unit, 2: parent directorate, 3: name of the establishment. */
				? sprintf( __( '%1$s، %2$s في %3$s: المهام والخدمات ووسائل التواصل', 'gemr-core' ), get_the_title( $post ), $parent, $org )
				/* translators: 1: unit, 2: name of the establishment. */
				: sprintf( __( '%1$s في %2$s: المهام والخدمات ووسائل التواصل', 'gemr-core' ), get_the_title( $post ), $org );
			if ( '' !== $get( 'gemr_address' ) ) {
				/* translators: %s: address. */
				$facts[] = sprintf( __( 'العنوان: %s', 'gemr-core' ), $get( 'gemr_address' ) );
			}
			if ( '' !== $get( 'gemr_phone' ) ) {
				/* translators: %s: phone. */
				$facts[] = sprintf( __( 'الهاتف: %s', 'gemr-core' ), $get( 'gemr_phone' ) );
			}
			break;
		case 'gemr_law':
			$kind = gemr_core_seo_terms( $id, 'gemr_law_type' );
			if ( '' !== $kind && '' !== $get( 'gemr_law_no' ) && '' !== $get( 'gemr_law_year' ) ) {
				/* translators: 1: law type, 2: number, 3: year. */
				$facts[] = sprintf( __( '%1$s رقم %2$s لعام %3$s', 'gemr-core' ), $kind, $get( 'gemr_law_no' ), $get( 'gemr_law_year' ) );
			}
			$status = gemr_core_seo_option( $type, 'gemr_law_status', $get( 'gemr_law_status' ) );
			if ( '' !== $status ) {
				/* translators: %s: status. */
				$facts[] = sprintf( __( 'الحالة: %s', 'gemr-core' ), $status );
			}
			if ( ! $facts ) {
				$facts[] = __( 'من التشريعات الناظمة للثروة المعدنية والمقالع في سوريا', 'gemr-core' );
			}
			if ( gemr_core_get( $id, 'gemr_files' ) ) {
				$facts[] = __( 'النص الرسمي متاح للتحميل', 'gemr-core' );
			}
			break;
		case 'gemr_publication':
			$facts[] = gemr_core_seo_terms( $id, 'gemr_pub_type' );
			if ( '' !== $get( 'gemr_pub_year' ) ) {
				/* translators: %s: year. */
				$facts[] = sprintf( __( 'سنة الإصدار %s', 'gemr-core' ), $get( 'gemr_pub_year' ) );
			}
			if ( '' !== $get( 'gemr_scale' ) ) {
				/* translators: %s: map scale. */
				$facts[] = sprintf( __( 'المقياس %s', 'gemr-core' ), $get( 'gemr_scale' ) );
			}
			$facts[] = gemr_core_seo_option( $type, 'gemr_availability', $get( 'gemr_availability' ) );
			break;
		case 'gemr_tender':
			/* translators: %s: name of the establishment. */
			$facts[] = sprintf( __( 'إعلان من %s', 'gemr-core' ), $org );
			if ( '' !== $get( 'gemr_ref_no' ) ) {
				/* translators: %s: reference number. */
				$facts[] = sprintf( __( 'رقم الإعلان %s', 'gemr-core' ), $get( 'gemr_ref_no' ) );
			}
			$close = gemr_core_format_date( $get( 'gemr_close_date' ) );
			if ( '' !== $close ) {
				/* translators: %s: closing date. */
				$facts[] = sprintf( __( 'آخر موعد للتقديم %s', 'gemr-core' ), $close );
			}
			break;
		case 'gemr_ore':
			if ( '' !== $get( 'gemr_main_sites' ) ) {
				/* translators: %s: main sites. */
				$facts[] = sprintf( __( 'أهم مواقعه في سوريا: %s', 'gemr-core' ), $get( 'gemr_main_sites' ) );
			} elseif ( '' !== $gov ) {
				/* translators: %s: governorates. */
				$facts[] = sprintf( __( 'يوجد في محافظات %s', 'gemr-core' ), $gov );
			}
			if ( '' !== $get( 'gemr_reserve' ) ) {
				/* translators: %s: published reserve. */
				$facts[] = sprintf( __( 'الاحتياطي المنشور: %s', 'gemr-core' ), $get( 'gemr_reserve' ) );
			}
			if ( ! array_filter( $facts ) ) {
				/* translators: %s: name of the establishment. */
				$facts[] = sprintf( __( 'أماكن وجوده في سوريا واستخداماته، من بيانات %s', 'gemr-core' ), $org );
			}
			break;
		case 'gemr_procedure':
		case 'gemr_service':
			$labels = array(
				/* translators: %s: where to apply. */
				'gemr_where'    => __( 'مكان التقديم: %s', 'gemr-core' ),
				/* translators: %s: who it is for. */
				'gemr_audience' => __( 'المستفيد: %s', 'gemr-core' ),
				/* translators: %s: duration. */
				'gemr_duration' => __( 'المدة: %s', 'gemr-core' ),
				/* translators: %s: fees. */
				'gemr_fee'      => __( 'الأجور: %s', 'gemr-core' ),
			);
			foreach ( $labels as $key => $pattern ) {
				if ( '' !== $get( $key ) ) {
					$facts[] = sprintf( $pattern, $get( $key ) );
				}
			}
			break;
	}
	return array_values( array_filter( $facts, 'strlen' ) );
}

/**
 * A short or missing description completed from the item's own fields, so each page has its own:
 * the same site-wide sentence on many pages tells search engines nothing about any of them.
 *
 * @param WP_Post $post Item.
 * @param string  $text Description so far (excerpt or body).
 */
function gemr_core_seo_complete( $post, $text ) {
	$text = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
	if ( mb_strlen( $text ) >= 120 ) {
		return $text;
	}
	$title = trim( wp_strip_all_tags( get_the_title( $post ) ) );
	$facts = implode( __( '. ', 'gemr-core' ), gemr_core_seo_facts( $post ) );
	if ( '' === $text && '' === $facts ) {
		$facts = (string) gemr_core_org( 'seo_home_desc' ); // Nothing else to say: the title and what the site is.
	}
	if ( '' === $text ) {
		// Facts that already start with the title (units) need no "title:" before them.
		if ( '' === $facts ) {
			return $title;
		}
		$line = 0 === mb_strpos( $facts, $title ) ? $facts : $title . __( ': ', 'gemr-core' ) . $facts;
		return rtrim( $line, '.' ) . __( '.', 'gemr-core' ); // The site description may already end with a full stop.
	}
	// A short excerpt often reads as a subtitle ("from the Kfarieh asphalt"): lead with the title.
	if ( mb_strlen( $text ) < 70 && false === mb_strpos( $text, $title ) ) {
		$text = $title . __( ': ', 'gemr-core' ) . $text;
	}
	if ( '' === $facts ) {
		return $text;
	}
	return rtrim( $text, '.' ) . __( '. ', 'gemr-core' ) . $facts . __( '.', 'gemr-core' );
}

/* -------------------------------------------------------------------------- */
/* Site icon and link-preview pictures                                        */
/* -------------------------------------------------------------------------- */

/**
 * The establishment's emblem as the site icon (browser tab, search results, phone home screen) until one is
 * chosen in Appearance > Customise > Site identity, which then takes over.
 *
 * @param string $url  Icon chosen in the dashboard, or ''.
 * @param int    $size Size asked for.
 */
function gemr_core_site_icon_fallback( $url, $size ) {
	if ( '' !== (string) $url ) {
		return $url;
	}
	foreach ( array( 32, 180, 192, 270, 512 ) as $have ) {
		if ( (int) $size <= $have ) {
			return GEMR_CORE_URL . 'assets/icons/icon-' . $have . '.png';
		}
	}
	return GEMR_CORE_URL . 'assets/icons/icon-512.png';
}
add_filter( 'get_site_icon_url', 'gemr_core_site_icon_fallback', 10, 2 );

/**
 * /favicon.ico: the emblem itself rather than WordPress's logo, when no site icon is chosen.
 */
function gemr_core_favicon_ico() {
	if ( get_option( 'site_icon' ) || ! is_readable( GEMR_CORE_DIR . 'assets/icons/favicon.ico' ) ) {
		return;
	}
	header( 'Content-Type: image/x-icon' );
	header( 'Cache-Control: public, max-age=2592000' );
	readfile( GEMR_CORE_DIR . 'assets/icons/favicon.ico' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- bundled icon.
	exit;
}
add_action( 'do_faviconico', 'gemr_core_favicon_ico' );

/**
 * A picture from the media library as [url, width, height, alt], or null.
 *
 * @param int $id Attachment ID.
 */
function gemr_core_share_attachment( $id ) {
	$src = $id ? wp_get_attachment_image_src( (int) $id, 'full' ) : false;
	if ( ! $src ) {
		return null;
	}
	if ( $src[1] > 1600 ) {
		$large = wp_get_attachment_image_src( (int) $id, 'large' );
		$src   = $large && $large[1] >= 1000 ? $large : $src;
	}
	// Uploads are stored as WebP (theme); some apps still show no preview for WebP. The original JPEG or PNG
	// is kept next to it: use it when it is a reasonable size for a preview.
	if ( preg_match( '/\.webp$/i', (string) $src[0] ) ) {
		$path = (string) wp_get_original_image_path( (int) $id );
		$size = $path && is_readable( $path ) ? wp_getimagesize( $path ) : false;
		if ( $size && in_array( $size['mime'] ?? '', array( 'image/jpeg', 'image/png' ), true ) && $size[0] <= 2400 && filesize( $path ) < 900 * KB_IN_BYTES ) {
			$src = array( (string) wp_get_original_image_url( (int) $id ), (int) $size[0], (int) $size[1] );
		}
	}
	return array( (string) $src[0], (int) $src[1], (int) $src[2], trim( function_exists( 'gemr_core_media_text' ) && '' !== gemr_core_media_text( (int) $id, 'alt' ) ? gemr_core_media_text( (int) $id, 'alt' ) : (string) get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) ) );
}

/**
 * The picture shown when the current page is shared, in this order: the item's featured image, the first
 * picture of a news gallery or of the text, the default set in Settings > Organisation, then the bundled
 * picture of the section (emblem, name and section on the identity colours, 1200x630).
 *
 * @return array{0:string,1:int,2:int,3:string} URL, width, height, description.
 */
function gemr_core_share_image() {
	static $image = null;
	if ( null !== $image ) {
		return $image;
	}
	$id = is_singular() ? get_queried_object_id() : 0;
	if ( $id ) {
		$candidates = array( (int) get_post_thumbnail_id( $id ) );
		$gallery    = gemr_core_get( $id, 'gemr_gallery' );
		$gallery    = array_filter( array_map( 'absint', is_array( $gallery ) ? $gallery : explode( ',', (string) $gallery ) ) );
		if ( $gallery ) {
			$candidates[] = (int) reset( $gallery );
		}
		if ( preg_match( '/wp-image-(\d+)/', (string) get_post_field( 'post_content', $id ), $m ) ) {
			$candidates[] = (int) $m[1];
		}
		foreach ( $candidates as $candidate ) {
			$found = gemr_core_share_attachment( $candidate );
			if ( $found && $found[1] >= 200 && $found[2] >= 200 ) { // Smaller pictures make poor previews.
				$found[3] = '' !== $found[3] ? $found[3] : wp_strip_all_tags( get_the_title( $id ) );
				return $image = $found;
			}
		}
	}
	$set = (string) gemr_core_org( 'share_image' );
	if ( '' !== $set ) {
		$found = gemr_core_share_attachment( attachment_url_to_postid( $set ) );
		return $image = $found ? $found : array( $set, 0, 0, get_bloginfo( 'name' ) );
	}
	// The emblem alone (tools/art/build-share-images.py): it reads at every preview size and crop, and the page's
	// title travels with the link.
	/* translators: %s: name of the establishment. */
	return $image = array( GEMR_CORE_URL . 'assets/share/emblem.jpg', 1200, 630, sprintf( __( 'شعار %s', 'gemr-core' ), get_bloginfo( 'name' ) ) );
}

/**
 * The emblem as the organisation's logo for search engines: square, at least 112 pixels, on white.
 *
 * @return array<string,mixed>
 */
function gemr_core_schema_logo() {
	$url = get_site_icon_url( 512 );
	return array(
		'@type'  => 'ImageObject',
		'url'    => $url,
		'width'  => 512,
		'height' => 512,
	);
}

/**
 * Open Graph locale for the current language.
 */
function gemr_core_og_locale( $locale = '' ) {
	$locale = '' !== $locale ? (string) $locale : get_locale();
	$map    = array(
		'ar'    => 'ar_AR',
		'ary'   => 'ar_AR',
		'en_US' => 'en_US',
		'en_GB' => 'en_GB',
	);
	return $map[ $locale ] ?? $locale;
}

/**
 * Canonical URL of the current view (singular handled by core).
 */
function gemr_core_canonical() {
	if ( is_front_page() ) {
		return gemr_core_lang_home();
	}
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}
	if ( is_post_type_archive() ) {
		return (string) get_post_type_archive_link( get_query_var( 'post_type' ) );
	}
	if ( is_category() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		return is_wp_error( $link ) ? '' : $link;
	}
	if ( is_home() ) {
		$page = (int) get_option( 'page_for_posts' );
		return $page ? (string) get_permalink( $page ) : gemr_core_lang_home();
	}
	return '';
}

/**
 * Head tags.
 */
function gemr_core_head_tags() {
	if ( ! gemr_core_seo_enabled() || is_404() || is_search() ) {
		return;
	}
	$desc  = gemr_core_meta_description();
	$url   = gemr_core_canonical();
	$title = wp_get_document_title();
	$image = gemr_core_share_image();
	$post  = is_singular() ? get_queried_object() : null;
	$news  = $post instanceof WP_Post && 'post' === $post->post_type;

	if ( '' !== $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( is_front_page() ) {
		foreach ( array(
			'google_verify' => 'google-site-verification',
			'bing_verify'   => 'msvalidate.01',
		) as $key => $name ) {
			$code = (string) gemr_core_org( $key );
			if ( '' === $code ) {
				$code = (string) ( gemr_core_org_defaults()[ $key ] ?? '' ); // Must stay for the property to stay verified.
			}
			foreach ( preg_split( '/[\s,]+/', $code, -1, PREG_SPLIT_NO_EMPTY ) as $one ) {
				echo '<meta name="' . esc_attr( $name ) . '" content="' . esc_attr( $one ) . '">' . "\n";
			}
		}
	}
	if ( '' !== $url && ! is_singular() ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	echo '<meta property="og:locale" content="' . esc_attr( gemr_core_og_locale() ) . '">' . "\n";
	foreach ( gemr_core_page_other_langs() as $other ) {
		$locale = gemr_core_lang_locale( $other );
		if ( '' !== $locale ) {
			echo '<meta property="og:locale:alternate" content="' . esc_attr( gemr_core_og_locale( $locale ) ) . '">' . "\n";
		}
	}
	echo '<meta property="og:type" content="' . ( $news ? 'article' : 'website' ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( '' !== $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( '' !== $url ) {
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	}
	echo '<meta property="og:image" content="' . esc_url( $image[0] ) . '">' . "\n";
	if ( $image[1] && $image[2] ) {
		echo '<meta property="og:image:width" content="' . (int) $image[1] . '">' . "\n";
		echo '<meta property="og:image:height" content="' . (int) $image[2] . '">' . "\n";
	}
	if ( '' !== $image[3] ) {
		echo '<meta property="og:image:alt" content="' . esc_attr( $image[3] ) . '">' . "\n";
	}
	if ( $news ) {
		echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . "\n";
		echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c', $post ) ) . '">' . "\n";
		$cats = get_the_category( $post->ID );
		if ( $cats ) {
			echo '<meta property="article:section" content="' . esc_attr( $cats[0]->name ) . '">' . "\n";
		}
	}
	// X reads Open Graph, but only its own tags for the card type; title and picture are repeated for older readers.
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( '' !== $desc ) {
		echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	echo '<meta name="twitter:image" content="' . esc_url( $image[0] ) . '">' . "\n";

	$graph = gemr_core_schema_graph();
	if ( $graph ) {
		echo '<script type="application/ld+json">' . wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
		) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'gemr_core_head_tags', 5 );

/**
 * Organisation node shared by all pages.
 */
function gemr_core_schema_org() {
	$org = array(
		'@type' => 'GovernmentOrganization',
		'@id'   => home_url( '/#organization' ),
		'name'  => get_bloginfo( 'name' ),
		'url'   => home_url( '/' ),
	);
	$org['logo'] = gemr_core_schema_logo();
	if ( is_front_page() ) {
		$org['image'] = gemr_core_share_image()[0];
	}
	$same = array_values( array_filter( wp_list_pluck( gemr_core_social(), 'url' ) ) );
	if ( $same ) {
		$org['sameAs'] = $same;
	}
	if ( '' !== gemr_core_org( 'ministry_name' ) ) {
		$org['parentOrganization'] = array_filter(
			array(
				'@type' => 'GovernmentOrganization',
				'name'  => gemr_core_org( 'ministry_name' ),
				'url'   => gemr_core_org( 'ministry_url' ),
			)
		);
	}
	$address = gemr_core_org( 'address' );
	if ( '' !== $address ) {
		$org['address'] = array(
			'@type'          => 'PostalAddress',
			'streetAddress'  => $address,
			'addressCountry' => 'SY',
		);
	}
	foreach ( array( 'telephone' => 'phone', 'email' => 'email' ) as $prop => $key ) {
		if ( '' !== gemr_core_org( $key ) ) {
			$org[ $prop ] = gemr_core_org( $key );
		}
	}
	// The name in the site's other public languages, so search and AI assistants join the Arabic and English names.
	if ( gemr_core_multilingual() && function_exists( 'pll_translate_string' ) ) {
		$raw  = (string) ( wp_load_alloptions()['blogname'] ?? '' ); // As typed, before any translation.
		$alts = array();
		foreach ( array_keys( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) ) as $code ) {
			if ( (string) $code === gemr_core_lang() || ! gemr_core_lang_public( (string) $code ) ) {
				continue;
			}
			$alt = (string) $code === gemr_core_default_lang() ? $raw : (string) pll_translate_string( $raw, (string) $code );
			if ( '' !== $alt && $alt !== $org['name'] ) {
				$alts[] = $alt;
			}
		}
		if ( $alts ) {
			$org['alternateName'] = array_values( array_unique( $alts ) );
		}
	}
	$org['areaServed'] = array(
		'@type' => 'Country',
		'name'  => __( 'سوريا', 'gemr-core' ),
	);
	// What the establishment is an authority on: the ores of its guide.
	if ( function_exists( 'gemr_core_ore_pages' ) ) {
		$ores = array_values( array_filter( wp_list_pluck( gemr_core_ore_pages(), 'title' ) ) );
		if ( $ores ) {
			$org['knowsAbout'] = array_merge( array( __( 'الجيولوجيا', 'gemr-core' ), __( 'الثروة المعدنية', 'gemr-core' ) ), array_slice( $ores, 0, 40 ) );
		}
	}
	return $org;
}

/**
 * Breadcrumb trail as [name, url] pairs. Shared with the theme so markup and data always match.
 *
 * @return array<int,array{0:string,1:string}>
 */
function gemr_core_breadcrumbs() {
	$trail = array( array( __( 'الرئيسية', 'gemr-core' ), gemr_core_lang_home() ) );
	if ( is_front_page() ) {
		return $trail;
	}
	if ( is_home() ) {
		$trail[] = array( __( 'الأخبار', 'gemr-core' ), '' );
	} elseif ( is_singular( 'post' ) ) {
		$trail[] = array( __( 'الأخبار', 'gemr-core' ), (string) get_post_type_archive_link( 'post' ) );
		$cats    = get_the_category();
		if ( $cats ) {
			$trail[] = array( $cats[0]->name, (string) get_category_link( $cats[0] ) );
		}
	} elseif ( is_singular( 'page' ) ) {
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $ancestor ) {
			$trail[] = array( get_the_title( $ancestor ), (string) get_permalink( $ancestor ) );
		}
		$trail[] = array( get_the_title(), '' );
	} elseif ( is_singular() ) {
		$type = get_post_type_object( get_post_type() );
		if ( $type && $type->has_archive ) {
			$trail[] = array( $type->labels->name, (string) get_post_type_archive_link( $type->name ) );
		}
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $ancestor ) {
			$trail[] = array( get_the_title( $ancestor ), (string) get_permalink( $ancestor ) );
		}
		$trail[] = array( get_the_title(), '' );
	} elseif ( is_post_type_archive() ) {
		$trail[] = array( post_type_archive_title( '', false ), '' );
	} elseif ( is_category() ) {
		$trail[] = array( __( 'الأخبار', 'gemr-core' ), (string) get_post_type_archive_link( 'post' ) );
		$trail[] = array( single_cat_title( '', false ), '' );
	} elseif ( is_tax() ) {
		$trail[] = array( single_term_title( '', false ), '' );
	} elseif ( is_search() ) {
		$trail[] = array( __( 'نتائج البحث', 'gemr-core' ), '' );
	} elseif ( is_404() ) {
		$trail[] = array( __( 'الصفحة غير موجودة', 'gemr-core' ), '' );
	}
	return $trail;
}

/**
 * JSON-LD graph for the current view.
 */
function gemr_core_schema_graph() {
	$graph   = array( gemr_core_schema_org() );
	$graph[] = array(
		'@type'           => 'WebSite',
		'@id'             => gemr_core_lang_home( '#website' ),
		'url'             => gemr_core_lang_home(),
		'name'            => get_bloginfo( 'name' ),
		'inLanguage'      => get_bloginfo( 'language' ),
		'publisher'       => array( '@id' => home_url( '/#organization' ) ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => gemr_core_lang_home( '?s={search_term_string}' ),
			'query-input' => 'required name=search_term_string',
		),
	);

	$trail = gemr_core_breadcrumbs();
	if ( count( $trail ) > 1 ) {
		$items = array();
		foreach ( $trail as $i => $crumb ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $crumb[0],
			);
			if ( '' !== $crumb[1] ) {
				$item['item'] = $crumb[1];
			}
			$items[] = $item;
		}
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}

	if ( is_tax( 'gemr_governorate' ) ) {
		$term = get_queried_object();
		$link = get_term_link( $term );
		$node = array(
			'@type'            => 'AdministrativeArea',
			'name'             => $term->name,
			'containedInPlace' => array( '@type' => 'Country', 'name' => 'Syria' ),
		);
		if ( ! is_wp_error( $link ) ) {
			$node['url'] = $link;
		}
		$desc = gemr_core_meta_description();
		if ( '' !== $desc ) {
			$node['description'] = $desc;
		}
		$graph[] = $node;
		return $graph;
	}
	if ( ! is_singular() ) {
		return $graph;
	}

	$id   = get_queried_object_id();
	$post = get_post( $id );
	$base = array(
		'@id'           => get_permalink( $id ) . '#main',
		'name'          => get_the_title( $id ),
		'url'           => get_permalink( $id ),
		'inLanguage'    => get_bloginfo( 'language' ),
		'dateModified'  => get_the_modified_date( 'c', $id ),
		'datePublished' => get_the_date( 'c', $id ),
	);
	$desc = gemr_core_meta_description();
	if ( '' !== $desc ) {
		$base['description'] = $desc;
	}
	$publisher = array( '@id' => home_url( '/#organization' ) );
	$share     = gemr_core_share_image();
	$picture   = array_filter(
		array(
			'@type'  => 'ImageObject',
			'url'    => $share[0],
			'width'  => $share[1],
			'height' => $share[2],
		)
	);

	switch ( $post->post_type ) {
		case 'post':
			$node = array(
				'@type'     => 'NewsArticle',
				'headline'  => mb_substr( wp_strip_all_tags( get_the_title( $id ) ), 0, 110 ),
				'publisher' => $publisher,
				'author'    => $publisher,
				'image'     => $picture,
				'mainEntityOfPage' => get_permalink( $id ),
			) + $base;
			break;
		case 'gemr_procedure':
		case 'gemr_service':
			$node = array( '@type' => 'GovernmentService', 'provider' => $publisher, 'serviceType' => get_the_title( $id ) ) + $base;
			break;
		case 'gemr_law':
			$node = array( '@type' => 'Legislation', 'publisher' => $publisher ) + $base;
			$no   = (string) gemr_core_get( $id, 'gemr_law_no' );
			$date = (string) gemr_core_get( $id, 'gemr_issue_date' );
			if ( '' !== $no ) {
				$node['legislationIdentifier'] = $no;
			}
			if ( '' !== $date ) {
				$node['legislationDate'] = $date;
			}
			break;
		case 'gemr_publication':
			$types = get_the_terms( $id, 'gemr_pub_type' );
			$slug  = $types && ! is_wp_error( $types ) ? gemr_core_term_base_slug( $types[0] ) : '';
			$node  = array( '@type' => 'map' === $slug ? 'Map' : 'Report', 'publisher' => $publisher ) + $base;
			break;
		case 'gemr_unit':
			$node = array( '@type' => 'GovernmentOffice', 'parentOrganization' => $publisher ) + $base;
			foreach ( array( 'telephone' => 'gemr_phone', 'email' => 'gemr_email', 'openingHours' => 'gemr_hours' ) as $prop => $key ) {
				$value = (string) gemr_core_get( $id, $key );
				if ( '' !== $value ) {
					$node[ $prop ] = $value;
				}
			}
			$address = (string) gemr_core_get( $id, 'gemr_address' );
			if ( '' !== $address ) {
				$node['address'] = array( '@type' => 'PostalAddress', 'streetAddress' => $address, 'addressCountry' => 'SY' );
			}
			break;
		case 'gemr_ore':
			$node = array(
				'@type'     => 'Article',
				'headline'  => mb_substr( wp_strip_all_tags( get_the_title( $id ) ), 0, 110 ),
				'publisher' => $publisher,
				'author'    => $publisher,
				'image'     => $picture,
				'mainEntityOfPage' => get_permalink( $id ),
				'about'     => array( '@type' => 'DefinedTerm', 'name' => get_the_title( $id ) ),
			) + $base;
			$latin = (string) gemr_core_get( $id, 'gemr_latin' );
			if ( '' !== $latin ) {
				$node['about']['alternateName'] = $latin;
			}
			$govs = get_the_terms( $id, 'gemr_governorate' );
			if ( $govs && ! is_wp_error( $govs ) ) {
				$node['spatialCoverage'] = array();
				foreach ( $govs as $gov ) {
					$node['spatialCoverage'][] = array( '@type' => 'AdministrativeArea', 'name' => $gov->name );
				}
			}
			break;
		default:
			$node = array( '@type' => 'WebPage', 'isPartOf' => array( '@id' => gemr_core_lang_home( '#website' ) ) ) + $base;
	}
	$graph[] = $node;

	// FAQ data from core "details" blocks in the content.
	if ( has_block( 'core/details', $post ) ) {
		$faq = array();
		foreach ( parse_blocks( $post->post_content ) as $block ) {
			if ( 'core/details' !== $block['blockName'] ) {
				continue;
			}
			$html = render_block( $block );
			if ( preg_match( '#<summary[^>]*>(.*?)</summary>(.*)</details>#su', $html, $m ) ) {
				$question = trim( wp_strip_all_tags( $m[1] ) );
				$answer   = trim( wp_strip_all_tags( $m[2] ) );
				if ( '' !== $question && '' !== $answer ) {
					$faq[] = array(
						'@type'          => 'Question',
						'name'           => $question,
						'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $answer ),
					);
				}
			}
		}
		if ( $faq ) {
			$graph[] = array( '@type' => 'FAQPage', 'mainEntity' => $faq );
		}
	}
	return $graph;
}

/**
 * Robots meta: flagged notices and filtered archive views stay out of the index.
 *
 * @param array $robots Directives.
 */
function gemr_core_robots( $robots ) {
	$noindex = false;
	if ( is_singular( 'gemr_notice' ) && gemr_core_get( get_queried_object_id(), 'gemr_noindex' ) ) {
		$noindex = true;
	}
	if ( is_singular() && get_post_meta( get_queried_object_id(), 'gemr_seo_noindex', true ) ) {
		$noindex = true;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
	if ( ( is_home() || is_category() ) && array_intersect( array( 'gov', 'ore', 'unit', 'y' ), array_keys( $_GET ) ) ) {
		$noindex = true;
	}
	if ( gemr_core_seo_thin_term() ) {
		$noindex = true;
	}
	if ( $noindex ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'gemr_core_robots' );

/**
 * How many items a category or type page needs before search engines are asked to list it.
 * Below that it only repeats its items and the section's own list page.
 */
function gemr_core_seo_min_term_items() {
	return (int) apply_filters( 'gemr_core_seo_min_term_items', 3 );
}

/**
 * Whether the current view is a near-empty category or type page (governorate pages are always listed).
 */
function gemr_core_seo_thin_term() {
	if ( ! ( is_category() || is_tax() ) || is_tax( 'gemr_governorate' ) ) {
		return false;
	}
	$term = get_queried_object();
	return $term instanceof WP_Term && (int) $term->count < gemr_core_seo_min_term_items();
}

/**
 * Keeps near-empty category and type pages out of the sitemap.
 *
 * @param array  $args     Term query arguments.
 * @param string $taxonomy Taxonomy.
 */
function gemr_core_sitemap_terms( $args, $taxonomy ) {
	if ( 'gemr_governorate' === $taxonomy ) {
		return $args;
	}
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'lang'       => '', // Every language: each language's sitemap and the index must agree.
		)
	);
	$thin  = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		if ( (int) $term->count < gemr_core_seo_min_term_items() ) {
			$thin[] = (int) $term->term_id;
		}
	}
	if ( $thin ) {
		$args['exclude'] = $thin;
	}
	return $args;
}
add_filter( 'wp_sitemaps_taxonomies_query_args', 'gemr_core_sitemap_terms', 10, 2 );

if ( class_exists( 'WP_Sitemaps_Provider' ) && ! class_exists( 'GEMR_Core_Archive_Sitemap' ) ) {
	/**
	 * The sections' list pages (/ores/, /opportunities/…): WordPress's sitemap lists only items and terms.
	 */
	class GEMR_Core_Archive_Sitemap extends WP_Sitemaps_Provider {
		/**
		 * Provider name and type.
		 */
		public function __construct() {
			$this->name        = 'archives';
			$this->object_type = 'archive';
		}

		/**
		 * List pages that have something published, dated by their latest change.
		 *
		 * @param int    $page_num       Page.
		 * @param string $object_subtype Unused.
		 * @return array<int,array<string,string>>
		 */
		public function get_url_list( $page_num, $object_subtype = '' ) {
			$out   = array();
			$types = get_post_types(
				array(
					'public'      => true,
					'has_archive' => true,
				)
			);
			foreach ( $types as $type ) {
				$link = get_post_type_archive_link( $type );
				// Same filter as the items' sitemaps, so a languages plugin limits it to one language.
				$args   = (array) apply_filters(
					'wp_sitemaps_posts_query_args',
					array(
						'post_type'        => $type,
						'post_status'      => 'publish',
						'numberposts'      => 1,
						'orderby'          => 'modified',
						'fields'           => 'ids',
						'suppress_filters' => false,
					),
					$type
				);
				$args['numberposts']    = 1;
				$args['posts_per_page'] = 1;
				$args['fields']         = 'ids';
				$latest                 = get_posts( $args );
				if ( $link && $latest ) {
					$out[] = array(
						'loc'     => $link,
						'lastmod' => (string) get_post_modified_time( 'c', true, $latest[0] ),
					);
				}
			}
			return $out;
		}

		/**
		 * One page.
		 *
		 * @param string $object_subtype Unused.
		 */
		public function get_max_num_pages( $object_subtype = '' ) {
			return $this->get_url_list( 1 ) ? 1 : 0;
		}
	}
}

/**
 * Registers the list-pages sitemap.
 */
function gemr_core_sitemap_archives() {
	if ( class_exists( 'GEMR_Core_Archive_Sitemap' ) && function_exists( 'wp_register_sitemap_provider' ) ) {
		wp_register_sitemap_provider( 'archives', new GEMR_Core_Archive_Sitemap() );
	}
}
add_action( 'init', 'gemr_core_sitemap_archives', 30 );

/**
 * robots.txt: name AI search crawlers explicitly; training crawlers follow the site setting.
 *
 * @param string $output Robots.txt content.
 * @param bool   $public Site visibility.
 */
function gemr_core_robots_txt( $output, $public ) {
	if ( ! $public ) {
		return $output;
	}
	// Search crawlers and the fetchers that open a page when someone asks an assistant about it.
	$search   = array( 'OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'DuckAssistBot' );
	$training = array( 'GPTBot', 'ClaudeBot', 'CCBot', 'meta-externalagent', 'Google-Extended', 'Applebot-Extended' );
	if ( function_exists( 'gemr_core_llms_url' ) ) {
		$output .= "\n# Guide for AI assistants: " . home_url( '/llms.txt' ) . "\n";
	}
	$output  .= "\n# AI search crawlers\n";
	foreach ( $search as $bot ) {
		$output .= "User-agent: {$bot}\nAllow: /\nDisallow: /wp-admin/\n\n";
	}
	$allow   = (bool) gemr_core_org( 'ai_training' );
	$output .= "# AI training crawlers\n";
	foreach ( $training as $bot ) {
		$output .= "User-agent: {$bot}\n" . ( $allow ? "Allow: /\nDisallow: /wp-admin/\n\n" : "Disallow: /\n\n" );
	}
	return $output;
}
add_filter( 'robots_txt', 'gemr_core_robots_txt', 20, 2 );

/**
 * Sitemaps: no user list; flagged notices excluded.
 *
 * @param WP_Sitemaps_Provider $provider Provider.
 * @param string               $name     Name.
 */
function gemr_core_sitemap_providers( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'gemr_core_sitemap_providers', 10, 2 );

/**
 * Keep no-index notices out of the sitemap.
 *
 * @param array  $args      Query args.
 * @param string $post_type Post type.
 */
function gemr_core_sitemap_query( $args, $post_type ) {
	// Items hidden from search engines in their SEO box stay out of the sitemap too.
	$args['meta_query'] = array(
		array(
			'key'     => 'gemr_seo_noindex',
			'compare' => 'NOT EXISTS',
		),
	);
	if ( 'gemr_notice' === $post_type ) {
		$args['meta_query'][] = array(
			'key'     => 'gemr_noindex',
			'compare' => 'NOT EXISTS',
		);
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'gemr_core_sitemap_query', 10, 2 );

/**
 * The linking taxonomies have no public value as sitemap entries.
 *
 * @param array $taxonomies Taxonomies.
 */
function gemr_core_sitemap_taxonomies( $taxonomies ) {
	unset( $taxonomies['gemr_ore_term'], $taxonomies['gemr_unit_term'], $taxonomies['post_format'] );
	return $taxonomies;
}
add_filter( 'wp_sitemaps_taxonomies', 'gemr_core_sitemap_taxonomies' );

/* -------------------------------------------------------------------------- */
/* SEO box on every content item                                              */
/* -------------------------------------------------------------------------- */

/**
 * Content types that get the SEO box: every public type except media files.
 *
 * @return array<int,string>
 */
function gemr_core_seo_post_types() {
	return array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
}

/**
 * Registers the three values of the box.
 */
function gemr_core_seo_register_meta() {
	foreach ( gemr_core_seo_post_types() as $type ) {
		foreach ( array( 'gemr_seo_title', 'gemr_seo_desc', 'gemr_seo_noindex' ) as $key ) {
			register_post_meta(
				$type,
				$key,
				array(
					'single'            => true,
					'type'              => 'string',
					'default'           => '',
					'show_in_rest'      => false,
					'sanitize_callback' => 'gemr_seo_desc' === $key ? 'sanitize_textarea_field' : 'sanitize_text_field',
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}
}
add_action( 'init', 'gemr_core_seo_register_meta', 20 );

/**
 * Adds the box to the edit screens.
 */
function gemr_core_seo_add_box() {
	if ( ! gemr_core_seo_enabled() ) {
		return;
	}
	foreach ( gemr_core_seo_post_types() as $type ) {
		add_meta_box( 'gemr-core-seo', __( 'محركات البحث والمشاركة (SEO)', 'gemr-core' ), 'gemr_core_seo_box', $type, 'normal', 'low', array( '__block_editor_compatible_meta_box' => true ) );
	}
}
add_action( 'add_meta_boxes', 'gemr_core_seo_add_box' );

/**
 * The box.
 *
 * @param WP_Post $post Post.
 */
function gemr_core_seo_box( $post ) {
	wp_nonce_field( 'gemr_core_seo_' . $post->ID, 'gemr_core_seo_nonce' );
	$title = (string) get_post_meta( $post->ID, 'gemr_seo_title', true );
	$desc  = (string) get_post_meta( $post->ID, 'gemr_seo_desc', true );
	echo '<p class="description">' . esc_html__( 'اتركها فارغة ليُكتب العنوان والوصف تلقائياً من عنوان العنصر ونصه. املأها فقط إن أردت صيغة مختلفة في نتائج Google وعند مشاركة الرابط.', 'gemr-core' ) . '</p>';
	echo '<table class="form-table gemr-fields" role="presentation">';
	echo '<tr><th scope="row"><label for="gemr-seo-title">' . esc_html__( 'عنوان الصفحة في نتائج البحث', 'gemr-core' ) . '</label></th><td><input type="text" id="gemr-seo-title" name="gemr_seo[title]" class="large-text" value="' . esc_attr( $title ) . '" maxlength="120"><p class="description">' . esc_html__( 'يفضّل أقل من 60 حرفاً. اسم الموقع يُضاف بعده تلقائياً.', 'gemr-core' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="gemr-seo-desc">' . esc_html__( 'الوصف', 'gemr-core' ) . '</label></th><td><textarea id="gemr-seo-desc" name="gemr_seo[desc]" rows="2" class="large-text" maxlength="300">' . esc_textarea( $desc ) . '</textarea><p class="description">' . esc_html__( 'جملة أو جملتان تصفان الصفحة، حتى 160 حرفاً.', 'gemr-core' ) . '</p></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'الظهور', 'gemr-core' ) . '</th><td><label><input type="checkbox" name="gemr_seo[noindex]" value="1" ' . checked( (bool) get_post_meta( $post->ID, 'gemr_seo_noindex', true ), true, false ) . '> ' . esc_html__( 'إخفاء هذه الصفحة عن محركات البحث وخريطة الموقع', 'gemr-core' ) . '</label></td></tr>';
	echo '</table>';
}

/**
 * Saves the box.
 *
 * @param int $post_id Post id.
 */
function gemr_core_seo_save( $post_id ) {
	if ( ! isset( $_POST['gemr_core_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_seo_nonce'] ) ), 'gemr_core_seo_' . $post_id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is sanitised below.
	$in     = isset( $_POST['gemr_seo'] ) && is_array( $_POST['gemr_seo'] ) ? wp_unslash( $_POST['gemr_seo'] ) : array();
	$values = array(
		'gemr_seo_title'   => sanitize_text_field( (string) ( $in['title'] ?? '' ) ),
		'gemr_seo_desc'    => sanitize_textarea_field( (string) ( $in['desc'] ?? '' ) ),
		'gemr_seo_noindex' => empty( $in['noindex'] ) ? '' : '1',
	);
	foreach ( $values as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}
add_action( 'save_post', 'gemr_core_seo_save' );

/**
 * One-time addition (weekly check of 6 December 2026): short search titles for four news items whose own
 * titles run past what search results show. Editors change them in the SEO box of each news item; a title
 * already written there is kept. The English translations already have their own, so their translation
 * status is kept as "up to date".
 */
function gemr_core_seo_short_titles_2612() {
	if ( '1' === get_option( 'gemr_core_seo_titles_2612' ) || ! gemr_core_backup_ready() ) {
		return;
	}
	$titles = array(
		'geological-survey-to-investment'         => 'من المسح الجيولوجي إلى الاستثمار: دراسة الثروات المعدنية في سورية',
		'turkish-cooperation-investment-agreement' => 'مباحثات مع الجانب التركي حول اتفاقية تعاون واستثمار في التعدين',
		'hama-branch-balaas-quarries-tour'        => 'فرع حماة يتابع أعمال الاستثمار في مقالع البلعاس بمنطقة سلمية',
		'crushers-occupational-safety-joint-tour' => 'جولة مشتركة لتعزيز السلامة المهنية في كسارات ريف دمشق',
	);
	$main = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '';
	$done = array();
	foreach ( $titles as $slug => $title ) {
		$args = array(
			'name'           => $slug,
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);
		if ( '' !== $main ) {
			$args['lang'] = $main;
		}
		$ids = get_posts( $args );
		$id  = $ids ? (int) $ids[0] : 0;
		if ( ! $id || '' !== trim( (string) get_post_meta( $id, 'gemr_seo_title', true ) ) ) {
			continue;
		}
		update_post_meta( $id, 'gemr_seo_title', $title );
		$done[] = $id;
		if ( function_exists( 'pll_get_post_translations' ) && function_exists( 'gemr_core_tr_fingerprint' ) ) {
			foreach ( (array) pll_get_post_translations( $id ) as $tr ) {
				if ( (int) $tr !== $id && '' !== (string) get_post_meta( (int) $tr, '_gemr_tr_source_fp', true ) ) {
					update_post_meta( (int) $tr, '_gemr_tr_source_fp', gemr_core_tr_fingerprint( get_post( $id ) ) );
				}
			}
		}
	}
	if ( $done ) {
		if ( function_exists( 'gemr_core_tr_status_flush' ) ) {
			gemr_core_tr_status_flush();
		}
		gemr_core_cache_flush();
		if ( function_exists( 'gemr_core_audit' ) ) {
			gemr_core_audit( 'seo_titles_added', 'post', 0, array( 'posts' => implode( ',', $done ) ) );
		}
	}
	update_option( 'gemr_core_seo_titles_2612', '1', true );
}
add_action( 'init', 'gemr_core_seo_short_titles_2612', 20 );
