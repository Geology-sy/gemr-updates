<?php
/**
 * Complaints and feedback, carried over from the old site with the same data, so complaints move
 * across as they are and keep opening for the same officers:
 *
 *  - Form ([gg_feedback_form]) and tracking page ([gg_feedback_track]): tracking number GEO-YY-XXXXXXXX,
 *    statuses, public reply. Post type gg_complaint, meta _gg_ref, _gg_status, _gg_type, _gg_sensitive,
 *    _gg_reply, _gg_name, _gg_contact.
 *  - Encryption at rest: subject, text, name and contact are sealed when saved (AES-256-GCM with a
 *    random key per field; that key wrapped with each officer's RSA-OAEP-3072 public key). Officers'
 *    private keys are made in the browser and stored only locked with their passphrase
 *    (PBKDF2-SHA256 600k + AES-GCM). Reading happens in the browser, at the desk ([gemr_complaints_desk]).
 *  - Access: only the role «مسؤول الشكاوى» (capability gemr_complaints). Administrators do not read
 *    complaints. The desk also needs two-step sign-in. Notification e-mails carry the tracking number only.
 *
 * Limits (unchanged): whoever controls the server code can capture FUTURE complaints or an officer's
 * passphrase; if every officer loses their passphrase, encrypted complaints cannot be recovered.
 *
 * @package GemrCore
 */

defined( 'ABSPATH' ) || exit;

define( 'GEMR_CORE_SEAL_PREFIX', 'gemrenc:v1:' );

/**
 * Statuses: key => name (names editable in Settings > Interface phrases, per language).
 *
 * @return array<string,string>
 */
function gemr_core_complaint_statuses() {
	return array(
		'received' => __( 'تم الاستلام', 'gemr-core' ),
		'review'   => __( 'قيد المراجعة', 'gemr-core' ),
		'progress' => __( 'قيد المعالجة', 'gemr-core' ),
		'closed'   => __( 'مغلقة', 'gemr-core' ),
	);
}

/**
 * Kinds of message.
 *
 * @return array<string,string>
 */
function gemr_core_complaint_types() {
	return array(
		'complaint'  => __( 'شكوى', 'gemr-core' ),
		'comment'    => __( 'ملاحظة', 'gemr-core' ),
		'suggestion' => __( 'اقتراح', 'gemr-core' ),
	);
}

/**
 * Settings: e-mail, sensitive_email, form_page, track_page (desk page: option gemr_desk_page_id, as on the old site).
 *
 * @param string $key Key.
 */
function gemr_core_complaints_opt( $key ) {
	$all   = (array) get_option( 'gemr_core_complaints', array() );
	$value = isset( $all[ $key ] ) ? $all[ $key ] : '';
	// On the site, the form and tracking pages are those of the page's language.
	if ( $value && ! is_admin() && in_array( $key, array( 'form_page', 'track_page' ), true ) ) {
		$value = (int) apply_filters( 'wpml_object_id', (int) $value, 'page', true );
	}
	return $value;
}

/**
 * Private post type. Not in the dashboard lists, the API, search or sitemaps: complaints are read at the desk.
 */
function gemr_core_complaints_register() {
	register_post_type(
		'gg_complaint',
		array(
			'labels'              => array(
				'name'          => __( 'الشكاوى والملاحظات', 'gemr-core' ),
				'singular_name' => __( 'شكوى', 'gemr-core' ),
			),
			'public'              => false,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => false, // Not in Tools > Export: complaints move only with GEMR Transfer.
			'supports'            => array( 'title', 'editor' ),
			'capability_type'     => array( 'gg_complaint', 'gg_complaints' ),
			'map_meta_cap'        => true,
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ), // Complaints come from the public form only.
		)
	);
}
add_action( 'init', 'gemr_core_complaints_register' );

/**
 * A new tracking number (letters without look-alikes), unique.
 */
function gemr_core_complaint_new_ref() {
	$alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
	do {
		$code = '';
		for ( $i = 0; $i < 8; $i++ ) {
			$code .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
		}
		$ref = 'GEO-' . gmdate( 'y' ) . '-' . $code;
	} while ( gemr_core_complaint_by_ref( $ref ) );
	return $ref;
}

/**
 * The complaint with a tracking number.
 *
 * @param string $ref Tracking number.
 * @return WP_Post|null
 */
function gemr_core_complaint_by_ref( $ref ) {
	if ( ! preg_match( '/^GEO-\d{2}-[A-Z2-9]{8}$/', (string) $ref ) ) {
		return null;
	}
	$found = get_posts(
		array(
			'post_type'        => 'gg_complaint',
			'post_status'      => 'any',
			'meta_key'         => '_gg_ref', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- indexed lookup by number.
			'meta_value'       => $ref, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- indexed lookup by number.
			'numberposts'      => 1,
			'suppress_filters' => true,
		)
	);
	return $found ? $found[0] : null;
}

/* -------------------------------------------------------------------------- */
/* Encryption                                                                  */
/* -------------------------------------------------------------------------- */

/**
 * A PEM public key if it is RSA of at least 3072 bits, normalised; otherwise null.
 *
 * @param string $pem Key.
 */
function gemr_core_seal_valid_key( $pem ) {
	$key = '' !== (string) $pem ? openssl_pkey_get_public( (string) $pem ) : false;
	if ( ! $key ) {
		return null;
	}
	$details = openssl_pkey_get_details( $key );
	return ( $details && OPENSSL_KEYTYPE_RSA === $details['type'] && $details['bits'] >= 3072 ) ? $details['key'] : null;
}

/**
 * Officers who have set up keys: user id => PEM public key.
 *
 * @return array<int,string>
 */
function gemr_core_seal_recipients() {
	$out = array();
	foreach ( get_users(
		array(
			'capability' => 'gemr_complaints',
			'fields'     => 'ID',
		)
	) as $uid ) {
		$pem = gemr_core_seal_valid_key( (string) get_user_meta( (int) $uid, 'gemr_desk_pk', true ) );
		if ( $pem ) {
			$out[ (int) $uid ] = $pem;
		}
	}
	return $out;
}

/**
 * Whether a value is sealed.
 *
 * @param mixed $value Value.
 */
function gemr_core_is_sealed( $value ) {
	return is_string( $value ) && 0 === strpos( $value, GEMR_CORE_SEAL_PREFIX );
}

/**
 * Seals one text for every current officer. Left as it is while no officer has keys.
 *
 * @param string $plain Text.
 */
function gemr_core_seal( $plain ) {
	$plain = (string) $plain;
	if ( '' === $plain || gemr_core_is_sealed( $plain ) ) {
		return $plain;
	}
	$recipients = gemr_core_seal_recipients();
	if ( ! $recipients ) {
		update_option( 'gemr_desk_unencrypted_pending', 1, false );
		return $plain;
	}
	$key    = random_bytes( 32 );
	$iv     = random_bytes( 12 );
	$tag    = '';
	$cipher = openssl_encrypt( $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16 );
	if ( false === $cipher ) {
		return $plain;
	}
	$wrapped = array();
	foreach ( $recipients as $uid => $pem ) {
		$sealed = '';
		// RSA-OAEP with SHA-1, as WebCrypto {name: 'RSA-OAEP', hash: 'SHA-1'} in the desk.
		if ( openssl_public_encrypt( $key, $sealed, $pem, OPENSSL_PKCS1_OAEP_PADDING ) ) {
			$wrapped[ (string) $uid ] = base64_encode( $sealed ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary in JSON.
		}
	}
	// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary in JSON.
	return GEMR_CORE_SEAL_PREFIX . base64_encode(
		(string) wp_json_encode(
			array(
				'alg' => 'RSA-OAEP-3072/AES-256-GCM',
				'n'   => base64_encode( $iv ),
				'c'   => base64_encode( $cipher . $tag ),
				'k'   => $wrapped,
			)
		)
	);
	// phpcs:enable
}

/**
 * The envelope of a sealed value, or null.
 *
 * @param string $value Sealed value.
 */
function gemr_core_seal_envelope( $value ) {
	if ( ! gemr_core_is_sealed( $value ) ) {
		return null;
	}
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- sealed format.
	$env = json_decode( (string) base64_decode( substr( (string) $value, strlen( GEMR_CORE_SEAL_PREFIX ) ), true ), true );
	return is_array( $env ) && isset( $env['n'], $env['c'], $env['k'] ) ? $env : null;
}

/**
 * Seals subject and text when a complaint is saved.
 *
 * @param array $data Post data.
 */
function gemr_core_complaints_seal_post( $data ) {
	if ( 'gg_complaint' !== $data['post_type'] ) {
		return $data;
	}
	foreach ( array( 'post_title', 'post_content' ) as $field ) {
		$plain = wp_unslash( (string) $data[ $field ] );
		if ( '' !== $plain && ! gemr_core_is_sealed( $plain ) ) {
			$data[ $field ] = wp_slash( gemr_core_seal( $plain ) );
		}
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'gemr_core_complaints_seal_post', 5 );

/**
 * Seals the complainant's name and contact when saved.
 *
 * @param mixed $value Meta value.
 */
function gemr_core_complaints_seal_meta( $value ) {
	return is_string( $value ) ? gemr_core_seal( $value ) : $value;
}
add_filter( 'sanitize_post_meta__gg_name_for_gg_complaint', 'gemr_core_complaints_seal_meta' );
add_filter( 'sanitize_post_meta__gg_contact_for_gg_complaint', 'gemr_core_complaints_seal_meta' );

/**
 * Seals every stored complaint that is still plain text, for the current officers.
 *
 * @return int Complaints processed.
 */
function gemr_core_complaints_seal_existing() {
	global $wpdb;
	if ( ! gemr_core_seal_recipients() ) {
		return 0;
	}
	$count = 0;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off maintenance over our own type.
	foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'gg_complaint'" ) as $id ) {
		$post   = get_post( (int) $id );
		$update = array();
		foreach ( array( 'post_title', 'post_content' ) as $col ) {
			if ( '' !== $post->$col && ! gemr_core_is_sealed( $post->$col ) ) {
				$update[ $col ] = gemr_core_seal( $post->$col );
			}
		}
		if ( $update ) {
			$wpdb->update( $wpdb->posts, $update, array( 'ID' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- raw sealed values.
			clean_post_cache( (int) $id );
		}
		foreach ( array( '_gg_name', '_gg_contact' ) as $key ) {
			$value = (string) get_post_meta( (int) $id, $key, true );
			if ( '' !== $value && ! gemr_core_is_sealed( $value ) ) {
				$wpdb->update( $wpdb->postmeta, array( 'meta_value' => gemr_core_seal( $value ) ), array( 'post_id' => (int) $id, 'meta_key' => $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.SlowDBQuery -- raw sealed values.
			}
		}
		wp_cache_delete( (int) $id, 'post_meta' );
		++$count;
	}
	// Revisions may hold older plain copies.
	$wpdb->query( "DELETE r FROM {$wpdb->posts} r JOIN {$wpdb->posts} p ON r.post_parent = p.ID WHERE r.post_type = 'revision' AND p.post_type = 'gg_complaint'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	delete_option( 'gemr_desk_unencrypted_pending' );
	gemr_core_audit( 'complaints_encrypted_existing', 'gg_complaint', 0, array( 'count' => $count ) );
	return $count;
}

/* -------------------------------------------------------------------------- */
/* Public form and tracking                                                    */
/* -------------------------------------------------------------------------- */

/**
 * The complaints form.
 */
function gemr_core_complaints_form() {
	$out = '';
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- messages after the redirect.
	$ref = isset( $_GET['gg_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['gg_ref'] ) ) : '';
	if ( preg_match( '/^GEO-\d{2}-[A-Z2-9]{8}$/', $ref ) ) {
		$out .= '<div class="gemr-cnote is-ok" role="status"><strong>' . esc_html__( 'شكراً لك، تم استلام رسالتك.', 'gemr-core' ) . '</strong><br>' . esc_html__( 'رقم المتابعة:', 'gemr-core' ) . ' <span class="gemr-cref" dir="ltr">' . esc_html( $ref ) . '</span><br>' . esc_html__( 'احتفظ به لمتابعة شكواك.', 'gemr-core' ) . '</div>';
	}
	if ( isset( $_GET['gg_err'] ) ) {
		$err = sanitize_key( wp_unslash( $_GET['gg_err'] ) );
		$msg = array(
			'links' => __( 'لم تُرسل رسالتك لأنها تحتوي روابط كثيرة. احذف الروابط (أو اترك رابطاً واحداً في التفاصيل) وأعد الإرسال.', 'gemr-core' ),
			'fast'  => __( 'لم تُرسل رسالتك لأن النموذج أُرسل بسرعة كبيرة. انتظر ثواني قليلة وأعد الإرسال.', 'gemr-core' ),
			'lang'  => __( 'لم تُرسل رسالتك. اكتبها بالعربية أو الإنكليزية وأعد الإرسال.', 'gemr-core' ),
		);
		$out .= '<div class="gemr-cnote is-err" role="alert">' . esc_html( $msg[ $err ] ?? __( 'تعذّر إرسال رسالتك. تحقّق من الحقول وأعد المحاولة لاحقاً.', 'gemr-core' ) ) . '</div>';
	}
	// phpcs:enable
	ob_start();
	?>
	<form class="gemr-cform" id="gg-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="gg_feedback">
		<input type="hidden" name="gg_back" value="<?php echo esc_url( (string) get_permalink() ); ?>">
		<?php wp_nonce_field( 'gg_feedback', 'gg_nonce' ); ?>
		<input type="hidden" name="gg_t" value="<?php echo esc_attr( gemr_core_complaints_time_token() ); ?>">
		<p><label for="gg_type"><?php esc_html_e( 'النوع', 'gemr-core' ); ?></label>
		<select id="gg_type" name="gg_type">
			<?php foreach ( gemr_core_complaint_types() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select></p>
		<p><label for="gg_subject"><?php esc_html_e( 'الموضوع', 'gemr-core' ); ?> *</label>
		<input id="gg_subject" name="gg_subject" type="text" required maxlength="150"></p>
		<p><label for="gg_message"><?php esc_html_e( 'التفاصيل', 'gemr-core' ); ?> *</label>
		<textarea id="gg_message" name="gg_message" rows="6" required maxlength="4000"></textarea></p>
		<p><label for="gg_name"><?php esc_html_e( 'الاسم (اختياري)', 'gemr-core' ); ?></label>
		<input id="gg_name" name="gg_name" type="text" maxlength="100" autocomplete="name"></p>
		<p><label for="gg_contact"><?php esc_html_e( 'هاتف أو بريد إلكتروني (اختياري، لنتمكن من الرد)', 'gemr-core' ); ?></label>
		<input id="gg_contact" name="gg_contact" type="text" maxlength="120" autocomplete="off" dir="ltr"></p>
		<p class="gemr-ccheck"><label><input type="checkbox" name="gg_sensitive" value="1"> <?php esc_html_e( 'بلاغ حساس (فساد، احتيال، سرقة، إساءة)', 'gemr-core' ); ?></label></p>
		<p class="gemr-chp" aria-hidden="true" style="position:absolute;inset-inline-start:-10000px;width:1px;height:1px;overflow:hidden"><label>Leave empty <input type="text" name="gg_website" tabindex="-1" autocomplete="off"></label></p>
		<p class="gemr-cnote is-info"><?php esc_html_e( 'تُحفظ رسالتك مشفّرة، ولا يقرؤها إلا مسؤولو الشكاوى المخوّلون. يمكنك الإرسال دون ذكر اسمك.', 'gemr-core' ); ?></p>
		<p><button type="submit" class="gemr-btn"><?php esc_html_e( 'إرسال', 'gemr-core' ); ?></button></p>
	</form>
	<script>
	(function(f){if(!f)return;f.addEventListener('submit',function(e){
		var u=/(https?:\/\/|www\.)\S+/gi,c=function(v){return (v.match(u)||[]).length;},g=function(n){return f.elements[n]?f.elements[n].value:'';};
		if(c(g('gg_subject'))+c(g('gg_name'))+c(g('gg_contact'))>0||c(g('gg_message'))>1){e.preventDefault();
			var n=f.querySelector('.gemr-cnote.is-links');if(!n){n=document.createElement('p');n.className='gemr-cnote is-err is-links';n.setAttribute('role','alert');n.textContent=<?php echo wp_json_encode( __( 'احذف الروابط من رسالتك (يُقبل رابط واحد في التفاصيل) ثم أعد الإرسال.', 'gemr-core' ) ); ?>;f.insertBefore(n,f.querySelector('button[type=submit]').parentNode);}
			n.scrollIntoView({block:'center'});}
	});})(document.getElementById('gg-form'));
	</script>
	<?php
	return $out . (string) ob_get_clean();
}
add_shortcode( 'gg_feedback_form', 'gemr_core_complaints_form' );

/**
 * Signed time the form was shown (spam protection, weekly check of 20 December 2026): a message sent a few
 * seconds after the page opened was not typed by a person.
 */
function gemr_core_complaints_time_token() {
	$t = (string) time();
	return $t . '.' . substr( hash_hmac( 'sha256', 'gg_t|' . $t, wp_salt( 'nonce' ) ), 0, 16 );
}

/**
 * Why a message looks like advertising spam, or '' (weekly check of 20 December 2026: spam reached the
 * complaints). Real complaints are written by people, in Arabic or English, and rarely carry links. The
 * sender is told what to change, so a real person can send again.
 *
 * @param array<string,string> $f Fields: subject, message, name, contact, t.
 * @return string '', 'fast' or 'links' or 'lang'.
 */
function gemr_core_complaints_spam_reason( $f ) {
	$parts = explode( '.', (string) ( $f['t'] ?? '' ) );
	$time  = (int) ( $parts[0] ?? 0 );
	$ok    = 2 === count( $parts ) && hash_equals( substr( hash_hmac( 'sha256', 'gg_t|' . $parts[0], wp_salt( 'nonce' ) ), 0, 16 ), (string) $parts[1] );
	/**
	 * Fewest seconds between showing the form and sending it.
	 *
	 * @param int $seconds Seconds.
	 */
	if ( ! $ok || time() - $time < (int) apply_filters( 'gemr_core_complaints_min_seconds', 4 ) ) {
		return 'fast';
	}
	$links = static fn( $text ) => (int) preg_match_all( '#(https?://|www\.)\S+#iu', (string) $text );
	if ( $links( $f['subject'] ?? '' ) + $links( $f['name'] ?? '' ) + $links( $f['contact'] ?? '' ) > 0 || $links( $f['message'] ?? '' ) > 1 ) {
		return 'links';
	}
	$text = ( $f['subject'] ?? '' ) . ' ' . ( $f['message'] ?? '' );
	if ( $links( $text ) > 0 && ! preg_match( '/\p{Arabic}/u', $text ) ) {
		return 'links'; // A link with no Arabic word at all: advertising.
	}
	if ( preg_match_all( '/[\p{Cyrillic}\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{Thai}]/u', $text ) >= 10 ) {
		return 'lang';
	}
	return '';
}

/**
 * Counts refused messages by reason (no text kept), for Site settings > Complaints.
 *
 * @param string $reason Reason.
 */
function gemr_core_complaints_count_refused( $reason ) {
	$all = get_option( 'gemr_core_complaints_refused', array() );
	$all = is_array( $all ) ? $all : array();
	$all[ $reason ] = (int) ( $all[ $reason ] ?? 0 ) + 1;
	$all['last']    = time();
	update_option( 'gemr_core_complaints_refused', $all, false );
}
add_shortcode( 'gemr_complaint_form', 'gemr_core_complaints_form' );

/**
 * Receives the form.
 */
function gemr_core_complaints_receive() {
	$back = isset( $_POST['gg_back'] ) ? esc_url_raw( wp_unslash( $_POST['gg_back'] ) ) : home_url( '/' );
	$back = wp_validate_redirect( $back, home_url( '/' ) );
	$fail = static function ( $code = '1' ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'gg_err', $code, $back ) . '#gg-form' );
		exit;
	};
	if ( ! isset( $_POST['gg_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gg_nonce'] ) ), 'gg_feedback' ) ) {
		$fail();
	}
	if ( ! empty( $_POST['gg_website'] ) ) {
		gemr_core_complaints_count_refused( 'trap' );
		$fail(); // Honeypot.
	}
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key  = 'gg_rl_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
	$hits = (int) get_transient( $key );
	if ( $hits >= 5 ) {
		$fail();
	}
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );

	$subject   = isset( $_POST['gg_subject'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['gg_subject'] ) ), 0, 150 ) : '';
	$message   = isset( $_POST['gg_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['gg_message'] ) ), 0, 4000 ) : '';
	$name      = isset( $_POST['gg_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['gg_name'] ) ), 0, 100 ) : '';
	$contact   = isset( $_POST['gg_contact'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['gg_contact'] ) ), 0, 120 ) : '';
	$type      = isset( $_POST['gg_type'] ) ? sanitize_key( wp_unslash( $_POST['gg_type'] ) ) : 'complaint';
	$type      = isset( gemr_core_complaint_types()[ $type ] ) ? $type : 'complaint';
	$sensitive = empty( $_POST['gg_sensitive'] ) ? 0 : 1;
	if ( '' === $subject || '' === $message ) {
		$fail();
	}
	$spam = gemr_core_complaints_spam_reason(
		array(
			'subject' => $subject,
			'message' => $message,
			'name'    => $name,
			'contact' => $contact,
			't'       => isset( $_POST['gg_t'] ) ? sanitize_text_field( wp_unslash( $_POST['gg_t'] ) ) : '',
		)
	);
	if ( '' !== $spam ) {
		gemr_core_complaints_count_refused( $spam );
		$fail( $spam );
	}

	$ref = gemr_core_complaint_new_ref();
	$id  = wp_insert_post(
		array(
			'post_type'    => 'gg_complaint',
			'post_status'  => 'private',
			'post_title'   => $ref . ' — ' . wp_html_excerpt( $subject, 100 ),
			'post_content' => $message,
			'post_author'  => 0,
		),
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		$fail();
	}
	update_post_meta( $id, '_gg_ref', $ref );
	update_post_meta( $id, '_gg_status', 'received' );
	update_post_meta( $id, '_gg_type', $type );
	update_post_meta( $id, '_gg_sensitive', $sensitive );
	update_post_meta( $id, '_gg_name', $name );
	update_post_meta( $id, '_gg_contact', $contact );

	// The e-mail carries the number only: the text stays sealed on the site.
	$general = (string) gemr_core_complaints_opt( 'email' );
	$general = is_email( $general ) ? $general : ( is_email( gemr_core_org( 'email' ) ) ? gemr_core_org( 'email' ) : get_option( 'admin_email' ) );
	$special = (string) gemr_core_complaints_opt( 'sensitive_email' );
	$to      = $sensitive && is_email( $special ) ? $special : $general;
	$desk    = gemr_core_complaints_desk_url();
	$body    = sprintf(
		/* translators: 1: tracking number, 2: kind, 3: desk address. */
		__( "وصلت رسالة جديدة برقم المتابعة: %1\$s\nالنوع: %2\$s\n\nلا يُرسل نص الشكوى بالبريد حفاظاً على السرية.\nللاطلاع عليها: %3\$s\n", 'gemr-core' ),
		$ref,
		gemr_core_complaint_types()[ $type ],
		$desk
	);
	/* translators: %s: tracking number. */
	wp_mail( $to, ( $sensitive ? __( '[بلاغ حساس] ', 'gemr-core' ) : '' ) . sprintf( __( 'شكوى/ملاحظة جديدة %s', 'gemr-core' ), $ref ), $body );
	gemr_core_audit( 'complaint_received', 'gg_complaint', (int) $id, array( 'ref' => $ref ) );

	wp_safe_redirect( add_query_arg( 'gg_ref', rawurlencode( $ref ), $back ) . '#gg-form' );
	exit;
}
add_action( 'admin_post_nopriv_gg_feedback', 'gemr_core_complaints_receive' );
add_action( 'admin_post_gg_feedback', 'gemr_core_complaints_receive' );

/**
 * The tracking form and result: status, date and the public reply only.
 */
function gemr_core_complaints_track() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public lookup by number.
	$ref = isset( $_GET['ref'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['ref'] ) ) ) : '';
	ob_start();
	?>
	<form class="gemr-cform" method="get" action="<?php echo esc_url( (string) get_permalink() ); ?>">
		<?php if ( ! get_option( 'permalink_structure' ) ) : ?><input type="hidden" name="page_id" value="<?php echo (int) get_the_ID(); ?>"><?php endif; ?>
		<p><label for="gg_ref_in"><?php esc_html_e( 'رقم المتابعة', 'gemr-core' ); ?></label>
		<input id="gg_ref_in" name="ref" type="text" value="<?php echo esc_attr( $ref ); ?>" placeholder="GEO-26-XXXXXXXX" dir="ltr" required maxlength="20"></p>
		<p><button class="gemr-btn" type="submit"><?php esc_html_e( 'عرض الحالة', 'gemr-core' ); ?></button></p>
	</form>
	<?php
	if ( '' !== $ref ) {
		$post = gemr_core_complaint_by_ref( $ref );
		if ( $post ) {
			$statuses = gemr_core_complaint_statuses();
			$status   = (string) get_post_meta( $post->ID, '_gg_status', true );
			$status   = isset( $statuses[ $status ] ) ? $status : 'received';
			$reply    = (string) get_post_meta( $post->ID, '_gg_reply', true );
			echo '<div class="gemr-cnote is-ok" role="status"><strong>' . esc_html__( 'الحالة:', 'gemr-core' ) . ' ' . esc_html( $statuses[ $status ] ) . '</strong><br>' . esc_html__( 'تاريخ الاستلام:', 'gemr-core' ) . ' ' . esc_html( get_the_date( 'Y-m-d', $post ) );
			if ( '' !== $reply ) {
				echo '<br><br><strong>' . esc_html__( 'الرد:', 'gemr-core' ) . '</strong><br>' . nl2br( esc_html( $reply ) );
			}
			echo '</div>';
		} else {
			echo '<div class="gemr-cnote is-err" role="alert">' . esc_html__( 'لم يتم العثور على شكوى بهذا الرقم.', 'gemr-core' ) . '</div>';
		}
	}
	return (string) ob_get_clean();
}
add_shortcode( 'gg_feedback_track', 'gemr_core_complaints_track' );
add_shortcode( 'gemr_complaint_track', 'gemr_core_complaints_track' );

/**
 * Styles of the form, tracking and desk, only on the pages that hold them.
 */
function gemr_core_complaints_assets() {
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	foreach ( array( 'gg_feedback_form', 'gemr_complaint_form', 'gg_feedback_track', 'gemr_complaint_track', 'gemr_complaints_desk' ) as $tag ) {
		if ( has_shortcode( (string) $post->post_content, $tag ) ) {
			wp_enqueue_style( 'gemr-core-complaints', GEMR_CORE_URL . 'assets/css/complaints.css', array(), GEMR_CORE_VERSION );
			return;
		}
	}
}
add_action( 'wp_enqueue_scripts', 'gemr_core_complaints_assets' );

/* -------------------------------------------------------------------------- */
/* Desk: API                                                                   */
/* -------------------------------------------------------------------------- */

/**
 * Desk routes (same as the old site, so the desk script is unchanged in what it asks).
 */
function gemr_core_desk_routes() {
	$can = static function () {
		return current_user_can( 'gemr_complaints' );
	};
	register_rest_route(
		'gemr/v1',
		'/desk/keys',
		array(
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => 'gemr_core_desk_get_keys',
			),
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => 'gemr_core_desk_set_keys',
			),
		)
	);
	register_rest_route(
		'gemr/v1',
		'/desk/officers',
		array(
			'methods'             => 'GET',
			'permission_callback' => $can,
			'callback'            => 'gemr_core_desk_officers',
		)
	);
	register_rest_route(
		'gemr/v1',
		'/desk/complaints',
		array(
			'methods'             => 'GET',
			'permission_callback' => $can,
			'callback'            => 'gemr_core_desk_list',
		)
	);
	register_rest_route(
		'gemr/v1',
		'/desk/complaints/(?P<id>\d+)',
		array(
			'methods'             => 'POST',
			'permission_callback' => $can,
			'callback'            => 'gemr_core_desk_update',
		)
	);
	register_rest_route(
		'gemr/v1',
		'/desk/complaints/(?P<id>\d+)/share',
		array(
			'methods'             => 'POST',
			'permission_callback' => $can,
			'callback'            => 'gemr_core_desk_share',
		)
	);
}
add_action( 'rest_api_init', 'gemr_core_desk_routes' );

/**
 * The officer's own keys (private key locked with their passphrase).
 */
function gemr_core_desk_get_keys() {
	$uid = get_current_user_id();
	return new WP_REST_Response(
		array(
			'user_id'    => $uid,
			'pk'         => (string) get_user_meta( $uid, 'gemr_desk_pk', true ),
			'sk_enc'     => json_decode( (string) get_user_meta( $uid, 'gemr_desk_sk_enc', true ), true ),
			'two_factor' => gemr_core_has_two_factor( $uid ),
		)
	);
}

/**
 * Stores keys made in the officer's browser.
 *
 * @param WP_REST_Request $request Request.
 */
function gemr_core_desk_set_keys( WP_REST_Request $request ) {
	$uid    = get_current_user_id();
	$pem    = gemr_core_seal_valid_key( (string) $request->get_param( 'pk' ) );
	$secret = $request->get_param( 'sk_enc' );
	if ( ! $pem ) {
		return new WP_Error( 'gemr_pk', __( 'مفتاح عام غير صالح (يجب RSA بطول 3072 بت على الأقل).', 'gemr-core' ), array( 'status' => 400 ) );
	}
	if ( ! is_array( $secret ) || empty( $secret['salt'] ) || empty( $secret['iv'] ) || empty( $secret['ct'] ) || (int) ( $secret['it'] ?? 0 ) < 600000 ) {
		return new WP_Error( 'gemr_sk', __( 'المفتاح الخاص المشفّر غير صالح.', 'gemr-core' ), array( 'status' => 400 ) );
	}
	$had = (bool) get_user_meta( $uid, 'gemr_desk_pk', true );
	if ( $had && 'yes' !== $request->get_param( 'replace' ) ) {
		return new WP_Error( 'gemr_exists', __( 'لديك مفاتيح مسبقاً. الاستبدال يفقدك الوصول إلى الشكاوى السابقة ما لم يُعِد زميل مشاركتها.', 'gemr-core' ), array( 'status' => 409 ) );
	}
	$clean = array(
		'salt' => sanitize_text_field( (string) $secret['salt'] ),
		'iv'   => sanitize_text_field( (string) $secret['iv'] ),
		'ct'   => sanitize_text_field( (string) $secret['ct'] ),
		'it'   => (int) $secret['it'],
		'alg'  => 'PBKDF2-SHA256/AES-256-GCM',
	);
	update_user_meta( $uid, 'gemr_desk_pk', $pem );
	update_user_meta( $uid, 'gemr_desk_sk_enc', wp_json_encode( $clean ) );
	gemr_core_audit( $had ? 'desk_keys_replaced' : 'desk_keys_created', 'user', $uid );
	return new WP_REST_Response( array( 'ok' => true ) );
}

/**
 * Officers and their public keys (for sharing with colleagues).
 */
function gemr_core_desk_officers() {
	$out = array();
	foreach ( get_users( array( 'capability' => 'gemr_complaints' ) ) as $user ) {
		$out[] = array(
			'id'   => (int) $user->ID,
			'name' => $user->display_name,
			'pk'   => (string) get_user_meta( $user->ID, 'gemr_desk_pk', true ),
		);
	}
	return new WP_REST_Response( $out );
}

/**
 * Complaints, still sealed: the browser opens them.
 */
function gemr_core_desk_list() {
	$query = new WP_Query(
		array(
			'post_type'        => 'gg_complaint',
			'post_status'      => array( 'private', 'publish', 'draft', 'pending' ),
			'posts_per_page'   => 500,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	$items = array();
	foreach ( $query->posts as $post ) {
		$items[] = array(
			'id'        => $post->ID,
			'date'      => get_post_time( 'c', true, $post ),
			'ref'       => (string) get_post_meta( $post->ID, '_gg_ref', true ),
			'status'    => (string) get_post_meta( $post->ID, '_gg_status', true ),
			'type'      => (string) get_post_meta( $post->ID, '_gg_type', true ),
			'sensitive' => (bool) get_post_meta( $post->ID, '_gg_sensitive', true ),
			'reply'     => (string) get_post_meta( $post->ID, '_gg_reply', true ),
			'enc'       => array(
				'title'   => $post->post_title,
				'content' => $post->post_content,
				'name'    => (string) get_post_meta( $post->ID, '_gg_name', true ),
				'contact' => (string) get_post_meta( $post->ID, '_gg_contact', true ),
			),
		);
	}
	gemr_core_audit( 'desk_list_viewed', 'gg_complaint', 0, array( 'count' => count( $items ) ) );
	return new WP_REST_Response(
		array(
			'items'    => $items,
			'statuses' => gemr_core_complaint_statuses(),
			'types'    => gemr_core_complaint_types(),
		)
	);
}

/**
 * Changes the status and the public reply.
 *
 * @param WP_REST_Request $request Request.
 */
function gemr_core_desk_update( WP_REST_Request $request ) {
	$id = (int) $request['id'];
	if ( 'gg_complaint' !== get_post_type( $id ) ) {
		return new WP_Error( 'gemr_404', __( 'غير موجود.', 'gemr-core' ), array( 'status' => 404 ) );
	}
	$changed = array();
	$status  = $request->get_param( 'status' );
	if ( null !== $status ) {
		if ( ! isset( gemr_core_complaint_statuses()[ (string) $status ] ) ) {
			return new WP_Error( 'gemr_status', __( 'حالة غير معروفة.', 'gemr-core' ), array( 'status' => 400 ) );
		}
		update_post_meta( $id, '_gg_status', (string) $status );
		$changed[] = 'status';
	}
	$reply = $request->get_param( 'reply' );
	if ( null !== $reply ) {
		update_post_meta( $id, '_gg_reply', sanitize_textarea_field( (string) $reply ) ); // Public: shown on the tracking page.
		$changed[] = 'reply';
	}
	gemr_core_audit(
		'complaint_updated',
		'gg_complaint',
		$id,
		array(
			'fields' => $changed,
			'status' => $status,
		)
	);
	return new WP_REST_Response( array( 'ok' => true ) );
}

/**
 * Adds a colleague's wrapped keys to a complaint (made in the browser of an officer who can read it).
 *
 * @param WP_REST_Request $request Request.
 */
function gemr_core_desk_share( WP_REST_Request $request ) {
	global $wpdb;
	$id   = (int) $request['id'];
	$to   = (int) $request->get_param( 'user_id' );
	$keys = (array) $request->get_param( 'keys' );
	if ( 'gg_complaint' !== get_post_type( $id ) || ! user_can( $to, 'gemr_complaints' ) || ! get_user_meta( $to, 'gemr_desk_pk', true ) ) {
		return new WP_Error( 'gemr_share', __( 'طلب مشاركة غير صالح.', 'gemr-core' ), array( 'status' => 400 ) );
	}
	$add = static function ( $value, $sealed ) use ( $to ) {
		$env = gemr_core_seal_envelope( (string) $value );
		$raw = base64_decode( (string) $sealed, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- wrapped key.
		if ( ! $env || false === $raw || strlen( $raw ) < 384 || strlen( $raw ) > 512 ) { // RSA-3072..4096.
			return (string) $value;
		}
		$env['k'][ (string) $to ] = base64_encode( $raw ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- wrapped key.
		return GEMR_CORE_SEAL_PREFIX . base64_encode( (string) wp_json_encode( $env ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- sealed format.
	};
	$post   = get_post( $id );
	$update = array();
	foreach ( array(
		'title'   => 'post_title',
		'content' => 'post_content',
	) as $field => $col ) {
		if ( isset( $keys[ $field ] ) ) {
			$update[ $col ] = $add( $post->$col, $keys[ $field ] );
		}
	}
	if ( $update ) {
		$wpdb->update( $wpdb->posts, $update, array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- raw sealed values.
		clean_post_cache( $id );
	}
	foreach ( array(
		'name'    => '_gg_name',
		'contact' => '_gg_contact',
	) as $field => $key ) {
		if ( isset( $keys[ $field ] ) ) {
			$value = (string) get_post_meta( $id, $key, true );
			$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $add( $value, $keys[ $field ] ) ), array( 'post_id' => $id, 'meta_key' => $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.SlowDBQuery -- raw sealed values.
		}
	}
	wp_cache_delete( $id, 'post_meta' );
	gemr_core_audit( 'complaint_shared', 'gg_complaint', $id, array( 'to' => $to ) );
	return new WP_REST_Response( array( 'ok' => true ) );
}

/* -------------------------------------------------------------------------- */
/* Desk: page                                                                  */
/* -------------------------------------------------------------------------- */

/**
 * Address of the desk page.
 */
function gemr_core_complaints_desk_url() {
	$id = (int) get_option( 'gemr_desk_page_id' );
	return $id && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : home_url( '/' );
}

/**
 * The desk: sign-in, role and two-step checks; then the browser does the rest.
 */
function gemr_core_complaints_desk() {
	if ( ! is_user_logged_in() ) {
		return '<div class="gemr-desk-msg"><p>' . esc_html__( 'هذه الصفحة مخصّصة لمسؤولي الشكاوى المخوّلين.', 'gemr-core' ) . '</p><p><a class="gemr-btn" href="' . esc_url( wp_login_url( gemr_core_complaints_desk_url() ) ) . '">' . esc_html__( 'تسجيل الدخول', 'gemr-core' ) . '</a></p></div>';
	}
	if ( ! current_user_can( 'gemr_complaints' ) ) {
		gemr_core_audit( 'desk_denied', 'user', get_current_user_id() );
		return '<div class="gemr-desk-msg"><p>' . esc_html__( 'لا تملك صلاحية الاطلاع على الشكاوى.', 'gemr-core' ) . '</p></div>';
	}
	if ( ! gemr_core_has_two_factor( get_current_user_id() ) ) {
		return '<div class="gemr-desk-msg"><p>' . esc_html__( 'يجب تفعيل التحقق بخطوتين لحسابك قبل الوصول إلى مكتب الشكاوى.', 'gemr-core' ) . '</p><p><a href="' . esc_url( admin_url( 'profile.php#two-factor-options' ) ) . '">' . esc_html__( 'تفعيله الآن', 'gemr-core' ) . '</a></p></div>';
	}
	wp_enqueue_script( 'gemr-core-desk', GEMR_CORE_URL . 'assets/js/complaints-desk.js', array(), GEMR_CORE_VERSION, true );
	// Settings travel as attributes: no inline script, so a strict Content-Security-Policy keeps working.
	return sprintf(
		'<div id="gemr-desk" dir="rtl" lang="ar" data-api="%s" data-nonce="%s" data-user="%d"><noscript>%s</noscript><p>%s</p></div>',
		esc_url( rest_url( 'gemr/v1/desk' ) ),
		esc_attr( wp_create_nonce( 'wp_rest' ) ),
		get_current_user_id(),
		esc_html__( 'يتطلب مكتب الشكاوى تفعيل JavaScript لأن فك التشفير يتم في متصفحك فقط.', 'gemr-core' ),
		esc_html__( 'جارٍ التحميل…', 'gemr-core' )
	);
}
add_shortcode( 'gemr_complaints_desk', 'gemr_core_complaints_desk' );

/**
 * The desk page is never cached, indexed or sent as a referrer.
 */
function gemr_core_complaints_desk_headers() {
	$id = (int) get_option( 'gemr_desk_page_id' );
	if ( $id && is_page( $id ) ) {
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		header( 'Referrer-Policy: no-referrer', true );
	}
}
add_action( 'template_redirect', 'gemr_core_complaints_desk_headers' );

/**
 * Pages with the complaint form, the tracking form or the desk are never kept by a page cache (a cache
 * plugin or the server's): their forms carry a security code that expires within a day, and the desk
 * is private. DONOTCACHEPAGE is the signal cache plugins read; the headers are for the server's cache.
 */
function gemr_core_complaints_no_cache() {
	if ( ! is_singular() ) {
		return;
	}
	$id   = get_queried_object_id();
	$hit  = in_array( $id, array_filter( array( (int) get_option( 'gemr_desk_page_id' ), (int) gemr_core_complaints_opt( 'form_page' ), (int) gemr_core_complaints_opt( 'track_page' ) ) ), true );
	$post = get_post( $id );
	if ( ! $hit && $post ) {
		foreach ( array( 'gg_feedback_form', 'gemr_complaint_form', 'gg_feedback_track', 'gemr_complaint_track', 'gemr_complaints_desk' ) as $tag ) {
			if ( has_shortcode( (string) $post->post_content, $tag ) ) {
				$hit = true;
				break;
			}
		}
	}
	if ( $hit ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
}
add_action( 'template_redirect', 'gemr_core_complaints_no_cache', 5 );

/**
 * WordPress guesses a page for an unknown address (redirect_canonical); it must never send anyone
 * to the officers' desk that way (the old «Complain» page /complain/ went there). Such guesses go
 * to the complaints form instead. The desk's own address is not affected.
 *
 * @param string|false $url       Address WordPress is about to redirect to.
 * @param string       $requested Address asked for.
 */
function gemr_core_complaints_no_desk_guess( $url, $requested ) {
	$id = (int) get_option( 'gemr_desk_page_id' );
	if ( ! $id || ! $url || ! is_404() ) {
		return $url;
	}
	$desk = untrailingslashit( (string) wp_parse_url( (string) get_permalink( $id ), PHP_URL_PATH ) );
	if ( '' !== $desk && untrailingslashit( (string) wp_parse_url( (string) $url, PHP_URL_PATH ) ) === $desk && untrailingslashit( (string) wp_parse_url( (string) $requested, PHP_URL_PATH ) ) !== $desk ) {
		$form = (int) gemr_core_complaints_opt( 'form_page' );
		return $form ? (string) get_permalink( $form ) : false;
	}
	return $url;
}
add_filter( 'redirect_canonical', 'gemr_core_complaints_no_desk_guess', 10, 2 );

/**
 * Keeps the desk page out of sitemaps.
 *
 * @param array $args Query arguments.
 */
function gemr_core_complaints_sitemap( $args ) {
	$id = (int) get_option( 'gemr_desk_page_id' );
	if ( $id ) {
		$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), array( $id ) );
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'gemr_core_complaints_sitemap' );

/**
 * Keeps the desk page out of search results.
 *
 * @param WP_Query $query Query.
 */
function gemr_core_complaints_search( $query ) {
	$id = (int) get_option( 'gemr_desk_page_id' );
	if ( $id && ! is_admin() && $query->is_main_query() && $query->is_search() ) {
		$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), array( $id ) ) );
	}
}
add_action( 'pre_get_posts', 'gemr_core_complaints_search' );

/**
 * Dashboard addresses of complaints (old menus, bookmarks, old e-mails) open the desk; officers get a menu link to it.
 */
function gemr_core_complaints_admin_to_desk() {
	global $pagenow;
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- redirects only.
	$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
	$post = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:enable
	if ( ( in_array( $pagenow, array( 'edit.php', 'post-new.php' ), true ) && 'gg_complaint' === $type )
		|| ( 'post.php' === $pagenow && $post && 'gg_complaint' === get_post_type( $post ) )
		|| ( 'admin.php' === $pagenow && 'gemr-complaints-desk' === $page ) ) {
		wp_safe_redirect( gemr_core_complaints_desk_url() );
		exit;
	}
	add_menu_page( __( 'مكتب الشكاوى', 'gemr-core' ), __( 'مكتب الشكاوى', 'gemr-core' ), 'gemr_complaints', 'gemr-complaints-desk', '__return_null', 'dashicons-feedback', 26 );
}
add_action( 'admin_menu', 'gemr_core_complaints_admin_to_desk', 0 );

/**
 * Officers land on the desk after signing in (and technical editors on the ores list).
 *
 * @param string           $to   Destination.
 * @param string           $req  Requested destination.
 * @param WP_User|WP_Error $user User.
 */
function gemr_core_complaints_login_redirect( $to, $req, $user ) {
	if ( ! $user instanceof WP_User || user_can( $user, 'edit_posts' ) || ! in_array( (string) $req, array( '', 'wp-admin/', admin_url() ), true ) ) {
		return $to;
	}
	if ( user_can( $user, 'gemr_complaints' ) ) {
		return gemr_core_complaints_desk_url();
	}
	if ( user_can( $user, 'edit_gemr_technicals' ) ) { // Technical editors start at the ores list, not their profile.
		return admin_url( 'edit.php?post_type=gemr_ore' );
	}
	return $to;
}
add_filter( 'login_redirect', 'gemr_core_complaints_login_redirect', 10, 3 );

/**
 * Warns when new complaints cannot be sealed yet.
 */
function gemr_core_complaints_notice() {
	if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'gemr_complaints' ) ) {
		return;
	}
	if ( ! get_option( 'gemr_desk_page_id' ) && ! get_option( 'gemr_desk_unencrypted_pending' ) ) {
		return; // Complaints not set up yet on this site.
	}
	if ( ! gemr_core_seal_recipients() ) {
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'الشكاوى:', 'gemr-core' ) . '</strong> ' . esc_html__( 'لم يُعِدّ أي مسؤول شكاوى مفاتيحه بعد، لذلك الشكاوى الجديدة تُحفظ غير مشفّرة. يجب أن يفتح مسؤول شكاوى صفحة مكتب الشكاوى ويُعِدّ مفاتيحه (يضيف المسؤولين زملاؤهم من المكتب، أو الحساب الأساسي للطوارئ من إعدادات الموقع ← الشكاوى)، ثم اضغط هناك «تشفير الشكاوى غير المشفّرة».', 'gemr-core' ) . '</p></div>';
	} elseif ( get_option( 'gemr_desk_unencrypted_pending' ) && current_user_can( 'manage_options' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'توجد شكاوى محفوظة دون تشفير. من إعدادات الموقع ← الشكاوى اضغط «تشفير الشكاوى غير المشفّرة».', 'gemr-core' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'gemr_core_complaints_notice' );

/* -------------------------------------------------------------------------- */
/* Settings > Complaints                                                       */
/* -------------------------------------------------------------------------- */

/**
 * Menu entry.
 */
function gemr_core_complaints_menu() {
	gemr_core_add_page( __( 'الشكاوى', 'gemr-core' ), 'manage_options', 'gemr-core-complaints', 'gemr_core_complaints_page' );
}
add_action( 'admin_menu', 'gemr_core_complaints_menu' );

/**
 * Whether a page holds any of these shortcodes.
 *
 * @param WP_Post  $page       Page.
 * @param string[] $shortcodes Shortcodes.
 */
function gemr_core_complaints_page_has( $page, array $shortcodes ) {
	foreach ( $shortcodes as $tag ) {
		if ( has_shortcode( (string) $page->post_content, $tag ) ) {
			return true;
		}
	}
	return false;
}

/**
 * A published page that already holds one of these shortcodes, or has one of these addresses;
 * never one of the pages in $skip, nor one that holds a shortcode in $avoid (each page has one job).
 *
 * @param string[] $slugs      Page slugs to look for.
 * @param string[] $shortcodes Shortcodes to look for.
 * @param int[]    $skip       Pages already given another job.
 * @param string[] $avoid      Shortcodes of the other jobs.
 */
function gemr_core_complaints_find_page( array $slugs, array $shortcodes, array $skip = array(), array $avoid = array() ) {
	$fits = static function ( $page ) use ( $skip, $avoid ) {
		return $page instanceof WP_Post && 'publish' === $page->post_status && ! in_array( (int) $page->ID, $skip, true ) && ! gemr_core_complaints_page_has( $page, $avoid );
	};
	foreach ( get_pages( array( 'post_status' => 'publish' ) ) as $page ) {
		if ( $fits( $page ) && gemr_core_complaints_page_has( $page, $shortcodes ) ) {
			return $page;
		}
	}
	foreach ( $slugs as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $fits( $page ) ) {
			return $page;
		}
	}
	return null;
}

/**
 * Sets up the three pages: reuses the imported «الشكاوى والملاحظات» and «متابعة شكوى» pages (their
 * placeholder paragraph becomes the form), and creates whatever is missing at the old addresses.
 *
 * @return int Pages created or completed.
 */
function gemr_core_complaints_create_pages() {
	$made  = 0;
	$opts  = (array) get_option( 'gemr_core_complaints', array() );
	$pages = array(
		'form_page'  => array( __( 'الشكاوى والملاحظات', 'gemr-core' ), array( 'feedback' ), array( 'gg_feedback_form', 'gemr_complaint_form' ), '[نموذج الشكاوى', '<!-- wp:paragraph --><p>' . __( 'تُعامل الشكوى بسرية وتصل إلى مسؤولي الشكاوى مباشرة، ويمكن تقديمها دون ذكر الاسم. احتفظ برقم المتابعة الذي يظهر بعد الإرسال.', 'gemr-core' ) . '</p><!-- /wp:paragraph -->', '' ),
		'track_page' => array( __( 'متابعة شكوى', 'gemr-core' ), array( 'feedback-track' ), array( 'gg_feedback_track', 'gemr_complaint_track' ), '[نموذج متابعة الشكوى', '', '' ),
		'desk_page'  => array( __( 'مكتب الشكاوى', 'gemr-core' ), array( 'complaints', 'complaints-desk' ), array( 'gemr_complaints_desk' ), '', '', '/complaints-desk/' ),
	);
	$codes = array(
		'form_page'  => 'gg_feedback_form',
		'track_page' => 'gg_feedback_track',
		'desk_page'  => 'gemr_complaints_desk',
	);
	// The desk never shares a page with the public form or tracking: take it off such pages first.
	$public = array_merge( $pages['form_page'][2], $pages['track_page'][2] );
	foreach ( get_pages( array( 'post_status' => 'publish' ) ) as $shared ) {
		if ( has_shortcode( (string) $shared->post_content, 'gemr_complaints_desk' ) && gemr_core_complaints_page_has( $shared, $public ) ) {
			wp_update_post(
				array(
					'ID'           => $shared->ID,
					'post_content' => (string) preg_replace( '#\s*(<!-- wp:shortcode -->\s*)?\[gemr_complaints_desk\](\s*<!-- /wp:shortcode -->)?#', '', (string) $shared->post_content ),
				)
			);
			++$made;
		}
	}
	$used = array();
	foreach ( $pages as $key => $page ) {
		$avoid   = 'desk_page' === $key ? $public : array();
		$current = 'desk_page' === $key ? (int) get_option( 'gemr_desk_page_id' ) : (int) ( $opts[ $key ] ?? 0 );
		$post    = $current ? get_post( $current ) : null;
		// The page saved for this job is kept only if it is published and does not do another job.
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || in_array( (int) $post->ID, $used, true ) || gemr_core_complaints_page_has( $post, $avoid ) ) {
			$post = gemr_core_complaints_find_page( $page[1], $page[2], $used, $avoid );
		}
		$block = '<!-- wp:shortcode -->[' . $codes[ $key ] . ']<!-- /wp:shortcode -->';
		if ( $post instanceof WP_Post ) {
			$has = false;
			foreach ( $page[2] as $tag ) {
				$has = $has || has_shortcode( (string) $post->post_content, $tag );
			}
			if ( ! $has ) { // An imported page: its placeholder paragraph becomes the form, or the form goes at the end.
				$content = (string) $post->post_content;
				$count   = 0;
				if ( '' !== $page[3] ) {
					$content = (string) preg_replace( '#<!-- wp:paragraph -->\s*<p>' . preg_quote( $page[3], '#' ) . '[^<]*</p>\s*<!-- /wp:paragraph -->#u', $block, $content, 1, $count );
				}
				if ( ! $count ) {
					$content .= "\n\n" . $block;
				}
				wp_update_post(
					array(
						'ID'           => $post->ID,
						'post_content' => $content,
					)
				);
				++$made;
			}
			$id = (int) $post->ID;
		} else {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $page[0],
					'post_name'    => $page[1][0],
					'post_content' => $page[4] . $block,
				)
			);
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			++$made;
		}
		if ( '' !== $page[5] && ! get_post_meta( $id, '_gemr_legacy_path', true ) ) {
			update_post_meta( $id, '_gemr_legacy_path', $page[5] );
		}
		if ( 'desk_page' === $key ) {
			update_option( 'gemr_desk_page_id', $id, false );
		} else {
			$opts[ $key ] = $id;
		}
		$used[] = (int) $id;
	}
	update_option( 'gemr_core_complaints', $opts );
	// The header, footer and home links to the form and tracking pages, if not set by hand.
	$org = (array) get_option( 'gemr_core_org', array() );
	foreach ( array(
		'complaints' => 'form_page',
		'track'      => 'track_page',
	) as $link => $key ) {
		if ( empty( $org[ $link ] ) && ! empty( $opts[ $key ] ) ) {
			$org[ $link ] = (string) get_permalink( (int) $opts[ $key ] );
		}
	}
	update_option( 'gemr_core_org', $org );
	return $made;
}

/**
 * Saves the screen and runs its buttons.
 */
function gemr_core_complaints_save() {
	if ( ! isset( $_POST['gemr_core_complaints_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gemr_core_complaints_nonce'] ) ), 'gemr_core_complaints' ) ) {
		wp_die( esc_html__( 'غير مسموح.', 'gemr-core' ) );
	}
	$do   = isset( $_POST['gemr_do'] ) ? sanitize_key( wp_unslash( $_POST['gemr_do'] ) ) : 'save';
	$back = gemr_core_page_url( 'gemr-core-complaints' );
	if ( 'pages' === $do ) {
		wp_safe_redirect( add_query_arg( 'gemr_made', gemr_core_complaints_create_pages(), $back ) );
		exit;
	}
	if ( 'seal' === $do ) {
		wp_safe_redirect( add_query_arg( 'gemr_sealed', gemr_core_complaints_seal_existing(), $back ) );
		exit;
	}
	$opts = (array) get_option( 'gemr_core_complaints', array() );
	foreach ( array( 'email', 'sensitive_email' ) as $key ) {
		$value        = isset( $_POST[ 'gemr_' . $key ] ) ? sanitize_email( wp_unslash( $_POST[ 'gemr_' . $key ] ) ) : '';
		$opts[ $key ] = is_email( $value ) ? $value : '';
	}
	foreach ( array( 'form_page', 'track_page' ) as $key ) {
		$opts[ $key ] = isset( $_POST[ 'gemr_' . $key ] ) ? absint( $_POST[ 'gemr_' . $key ] ) : 0;
	}
	$opts['form_below'] = empty( $_POST['gemr_form_top'] ) ? 1 : 0;
	$opts['side_off']   = empty( $_POST['gemr_side_on'] ) ? 1 : 0;
	$opts['side_phone'] = isset( $_POST['gemr_side_phone'] ) ? preg_replace( '/[^0-9+ ()-]/', '', sanitize_text_field( wp_unslash( $_POST['gemr_side_phone'] ) ) ) : '';
	$desk  = isset( $_POST['gemr_desk_page'] ) ? absint( $_POST['gemr_desk_page'] ) : 0;
	$clash = $desk && in_array( $desk, array( (int) $opts['form_page'], (int) $opts['track_page'] ), true );
	update_option( 'gemr_core_complaints', $opts );
	update_option( 'gemr_desk_page_id', $clash ? 0 : $desk, false ); // The desk needs a page of its own.
	gemr_core_audit( 'complaints_settings', 'option', 0 );
	wp_safe_redirect( add_query_arg( 'gemr_msg', $clash ? 'clash' : 'saved', $back ) );
	exit;
}
add_action( 'admin_init', 'gemr_core_complaints_save' );

/**
 * The screen: e-mails, pages, officers and the state of encryption. Never the complaints themselves.
 */
function gemr_core_complaints_page() {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- counts only.
	$rows   = $wpdb->get_results( "SELECT post_title, post_content FROM {$wpdb->posts} WHERE post_type = 'gg_complaint'" );
	$total  = count( (array) $rows );
	$sealed = 0;
	foreach ( (array) $rows as $row ) {
		if ( '' === $row->post_content || gemr_core_is_sealed( $row->post_content ) ) {
			++$sealed;
		}
	}
	$officers = get_users( array( 'capability' => 'gemr_complaints' ) );
	$pages    = get_pages( array( 'post_status' => 'publish,private,draft' ) );
	$select   = static function ( $name, $current ) use ( $pages ) {
		$out = '<select name="' . esc_attr( $name ) . '"><option value="0">' . esc_html__( '— لا شيء —', 'gemr-core' ) . '</option>';
		foreach ( $pages as $page ) {
			$out .= '<option value="' . (int) $page->ID . '"' . selected( (int) $current, (int) $page->ID, false ) . '>' . esc_html( $page->post_title ) . '</option>';
		}
		return $out . '</select>';
	};
	echo '<div class="wrap"><h1>' . esc_html__( 'الشكاوى', 'gemr-core' ) . '</h1>';
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- messages only.
	if ( isset( $_GET['gemr_msg'] ) && 'clash' === $_GET['gemr_msg'] ) {
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'حُفظت الإعدادات، عدا صفحة مكتب الشكاوى: يجب أن تكون صفحة مستقلة، لا صفحة النموذج أو المتابعة. اتركها «لا شيء» واضغط «تجهيز الصفحات» لتُنشأ.', 'gemr-core' ) . '</p></div>';
	} elseif ( isset( $_GET['gemr_msg'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'حُفظت الإعدادات.', 'gemr-core' ) . '</p></div>';
	}
	if ( isset( $_GET['gemr_made'] ) ) {
		/* translators: %d: pages created or completed. */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'جُهّزت الصفحات: أُنشئت أو أُكملت %d.', 'gemr-core' ), absint( $_GET['gemr_made'] ) ) ) . '</p></div>';
	}
	if ( isset( $_GET['gemr_sealed'] ) ) {
		/* translators: %d: complaints. */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'عولجت %d شكوى: كلها الآن مشفّرة لمسؤولي الشكاوى الحاليين.', 'gemr-core' ), absint( $_GET['gemr_sealed'] ) ) ) . '</p></div>';
	}
	// phpcs:enable
	echo '<p>' . esc_html__( 'الشكاوى نفسها لا تظهر هنا ولا في أي مكان في لوحة التحكم: تُقرأ في صفحة «مكتب الشكاوى» فقط، ولمن يحمل دور «مسؤول الشكاوى» مع التحقق بخطوتين.', 'gemr-core' ) . '</p>';

	echo '<h2>' . esc_html__( 'الحالة', 'gemr-core' ) . '</h2><ul style="list-style:disc;padding-inline-start:20px">';
	/* translators: 1: total, 2: sealed. */
	echo '<li>' . esc_html( sprintf( __( 'الشكاوى المحفوظة: %1$d، منها %2$d مشفّرة.', 'gemr-core' ), $total, $sealed ) ) . '</li>';
	foreach ( $officers as $officer ) {
		printf(
			'<li>%s: %s، %s</li>',
			esc_html( $officer->display_name ),
			get_user_meta( $officer->ID, 'gemr_desk_pk', true ) ? esc_html__( 'أعدّ مفاتيحه', 'gemr-core' ) : '<strong>' . esc_html__( 'لم يُعِدّ مفاتيحه بعد', 'gemr-core' ) . '</strong>',
			gemr_core_has_two_factor( $officer->ID ) ? esc_html__( 'التحقق بخطوتين مفعّل', 'gemr-core' ) : '<strong>' . esc_html__( 'بلا تحقق بخطوتين', 'gemr-core' ) . '</strong>'
		);
	}
	if ( ! $officers ) {
		echo '<li><strong>' . esc_html__( 'لا يوجد أي حساب بدور «مسؤول الشكاوى». يُنصح باثنين على الأقل.', 'gemr-core' ) . '</strong></li>';
	}
	if ( ! class_exists( 'Two_Factor_Core' ) ) {
		echo '<li><strong>' . esc_html__( 'إضافة Two Factor غير مثبّتة: مكتب الشكاوى لا يفتح بدونها.', 'gemr-core' ) . '</strong></li>';
	}
	echo '</ul>';
	gemr_core_officer_admin_message();
	gemr_core_officer_admin_section();

	echo '<form method="post">';
	wp_nonce_field( 'gemr_core_complaints', 'gemr_core_complaints_nonce' );
	if ( $total > $sealed && gemr_core_seal_recipients() ) {
		echo '<p><button class="button button-primary" name="gemr_do" value="seal">' . esc_html__( 'تشفير الشكاوى غير المشفّرة', 'gemr-core' ) . '</button></p>';
	}
	echo '<h2>' . esc_html__( 'البريد', 'gemr-core' ) . '</h2><p>' . esc_html__( 'يصل إليه إشعار برقم المتابعة فقط، دون نص الشكوى.', 'gemr-core' ) . '</p><table class="form-table" role="presentation"><tbody>';
	printf( '<tr><th scope="row"><label for="gemr_email">%s</label></th><td><input type="email" id="gemr_email" name="gemr_email" class="regular-text" dir="ltr" value="%s" placeholder="%s"></td></tr>', esc_html__( 'بريد الشكاوى', 'gemr-core' ), esc_attr( (string) gemr_core_complaints_opt( 'email' ) ), esc_attr( (string) get_option( 'admin_email' ) ) );
	printf( '<tr><th scope="row"><label for="gemr_sensitive_email">%s</label></th><td><input type="email" id="gemr_sensitive_email" name="gemr_sensitive_email" class="regular-text" dir="ltr" value="%s"><p class="description">%s</p></td></tr>', esc_html__( 'بريد البلاغات الحساسة', 'gemr-core' ), esc_attr( (string) gemr_core_complaints_opt( 'sensitive_email' ) ), esc_html__( 'فارغ = بريد الشكاوى.', 'gemr-core' ) );
	echo '</tbody></table>';
	echo '<h2>' . esc_html__( 'الصفحات', 'gemr-core' ) . '</h2><table class="form-table" role="presentation"><tbody>';
	printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html__( 'نموذج الشكاوى', 'gemr-core' ), $select( 'gemr_form_page', (int) gemr_core_complaints_opt( 'form_page' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
	printf( '<tr><th scope="row">%s</th><td><label><input type="checkbox" name="gemr_form_top" value="1"%s> %s</label><p class="description">%s</p></td></tr>', esc_html__( 'مكان النموذج', 'gemr-core' ), checked( ! gemr_core_complaints_opt( 'form_below' ), true, false ), esc_html__( 'النموذج في أعلى صفحة الشكاوى', 'gemr-core' ), esc_html__( 'يظهر قبل نص الصفحة مهما كان مكانه فيه، ليصل إليه الزائر فوراً. الشرح يبقى تحته.', 'gemr-core' ) );
	printf( '<tr><th scope="row">%s</th><td><label><input type="checkbox" name="gemr_side_on" value="1"%s> %s</label><p class="description">%s</p></td></tr>', esc_html__( 'العمود الجانبي', 'gemr-core' ), checked( ! gemr_core_complaints_opt( 'side_off' ), true, false ), esc_html__( 'عمود بجانب النموذج: ماذا يحدث بعد الإرسال، ومتابعة شكوى، وطرق التواصل الأخرى', 'gemr-core' ), esc_html__( 'يظهر مع النموذج في أعلى الصفحة، وينزل تحته على الموبايل. عباراته تُعدَّل من «عبارات الواجهة»، والعنوان من «بيانات المؤسسة».', 'gemr-core' ) );
	printf( '<tr><th scope="row"><label for="gemr_side_phone">%s</label></th><td><input type="tel" id="gemr_side_phone" name="gemr_side_phone" class="regular-text" dir="ltr" value="%s"><p class="description">%s</p></td></tr>', esc_html__( 'هاتف الشكاوى', 'gemr-core' ), esc_attr( (string) gemr_core_complaints_opt( 'side_phone' ) ), esc_html__( 'يظهر في العمود الجانبي. فارغ = لا يظهر هاتف.', 'gemr-core' ) );
	printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html__( 'متابعة شكوى', 'gemr-core' ), $select( 'gemr_track_page', (int) gemr_core_complaints_opt( 'track_page' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
	printf( '<tr><th scope="row">%s</th><td>%s<p class="description">%s</p></td></tr>', esc_html__( 'مكتب الشكاوى', 'gemr-core' ), $select( 'gemr_desk_page', (int) get_option( 'gemr_desk_page_id' ) ), esc_html__( 'لا يظهر في البحث ولا في خريطة الموقع، ولا يُفتح إلا لمسؤولي الشكاوى.', 'gemr-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
	echo '</tbody></table>';
	$refused = get_option( 'gemr_core_complaints_refused', array() );
	$refused = is_array( $refused ) ? $refused : array();
	echo '<h2>' . esc_html__( 'رسائل الإعلانات المرفوضة', 'gemr-core' ) . '</h2><p>' . esc_html__( 'يرفض النموذج الرسائل التي تبدو إعلانات آلية، ويقول للمرسل ما يغيّره ليعيد الإرسال. لا يُحفظ نصها، فقط عددها:', 'gemr-core' ) . '</p><ul>';
	foreach (
		array(
			'fast'  => __( 'أُرسلت بعد فتح الصفحة بأقل من 4 ثوانٍ', 'gemr-core' ),
			'links' => __( 'فيها روابط كثيرة (أو رابط بلا أي كلمة عربية)', 'gemr-core' ),
			'lang'  => __( 'بلغة غير العربية والإنكليزية', 'gemr-core' ),
			'trap'  => __( 'ملأت حقلاً مخفياً لا يراه الناس', 'gemr-core' ),
		) as $key => $label
	) {
		echo '<li>' . esc_html( $label ) . ': <strong>' . (int) ( $refused[ $key ] ?? 0 ) . '</strong></li>';
	}
	echo '</ul>';
	if ( ! empty( $refused['last'] ) ) {
		echo '<p class="description">' . esc_html__( 'آخر رسالة مرفوضة:', 'gemr-core' ) . ' ' . esc_html( wp_date( 'j F Y H:i', (int) $refused['last'] ) ) . '</p>';
	}
	submit_button( __( 'حفظ', 'gemr-core' ), 'primary', 'gemr_do_save', false );
	echo ' <button class="button" name="gemr_do" value="pages">' . esc_html__( 'تجهيز الصفحات', 'gemr-core' ) . '</button>';
	echo '<p class="description">' . esc_html__( 'يضع النموذج مكان العبارة المؤقتة في صفحتَي «الشكاوى والملاحظات» و«متابعة شكوى» المنقولتين، وينشئ ما ينقص بالعناوين القديمة (feedback، feedback-track، complaints) فتبقى الروابط القديمة تعمل، ويضع رابطَي النموذج والمتابعة في بيانات المؤسسة إن كانا فارغين.', 'gemr-core' ) . '</p>';
	echo '</form></div>';
}

/**
 * The complaints form at the top of its page (Site settings > Complaints), before the explanations,
 * wherever the editors put it in the text.
 *
 * @param string $content Page content, before shortcodes run.
 */
function gemr_core_complaints_form_first( $content ) {
	$page = (int) gemr_core_complaints_opt( 'form_page' );
	if ( ! $page || gemr_core_complaints_opt( 'form_below' ) || ! is_page( $page ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( ! preg_match( '/\[gg_feedback_form[^\]]*\]/', (string) $content, $m, PREG_OFFSET_CAPTURE ) || $m[0][1] < 20 ) {
		return $content;
	}
	$before = substr( (string) $content, 0, $m[0][1] );
	$after  = substr( (string) $content, $m[0][1] + strlen( $m[0][0] ) );
	// The heading written just above the form («قدّم شكوى أو ملاحظة») goes up with it, so it is not left alone at the end.
	$heading = '';
	if ( preg_match( '#(?:<!-- wp:heading[^>]*-->\s*)?(<h([2-4])[^>]*>(?:(?!<h[1-6]).)*?</h\2>)\s*(?:<!-- /wp:heading -->)?\s*(?:<!-- wp:shortcode -->\s*)?$#s', $before, $h, PREG_OFFSET_CAPTURE ) ) {
		$heading = $h[1][0];
		$before  = substr( $before, 0, $h[0][1] ) . ( false !== strpos( $h[0][0], '<!-- wp:shortcode -->' ) ? '<!-- wp:shortcode -->' : '' );
	}
	$side = gemr_core_complaints_side();
	return '<div class="gemr-form-first' . ( '' !== $side ? ' has-side' : '' ) . '"><div class="gemr-form-first-main">' . $heading . $m[0][0] . '</div>' . $side . '</div>' . "\n\n" . $before . $after;
}

/**
 * Column beside the form (Site settings > Complaints): what happens after sending, the tracking box and the
 * other ways to reach the complaints office. Its phrases are edited in Site settings > Interface phrases;
 * the phone is a setting of its own. Below the form on narrow screens.
 */
function gemr_core_complaints_side() {
	if ( gemr_core_complaints_opt( 'side_off' ) ) {
		return '';
	}
	$steps = array(
		array( __( 'رقم متابعة', 'gemr-core' ), __( 'يظهر لك فوراً بعد الإرسال، احتفظ به.', 'gemr-core' ) ),
		array( __( 'تأكيد الاستلام', 'gemr-core' ), __( 'خلال 3 أيام عمل على الأكثر.', 'gemr-core' ) ),
		array( __( 'المعالجة', 'gemr-core' ), __( 'حتى 15 يوم عمل بحسب الموضوع، والبلاغ الخطير حتى شهر.', 'gemr-core' ) ),
		array( __( 'النتيجة', 'gemr-core' ), __( 'نبلغك بها إن تركت وسيلة تواصل.', 'gemr-core' ) ),
	);
	$out = '<aside class="gemr-cside" aria-label="' . esc_attr__( 'عن معالجة الشكاوى', 'gemr-core' ) . '">';
	$out .= '<div class="gemr-cside-box"><h2>' . esc_html__( 'ماذا يحدث بعد الإرسال؟', 'gemr-core' ) . '</h2><ol class="gemr-csteps">';
	foreach ( $steps as $step ) {
		$out .= '<li><strong>' . esc_html( $step[0] ) . '</strong><span>' . esc_html( $step[1] ) . '</span></li>';
	}
	$out .= '</ol></div>';
	$track = (int) gemr_core_complaints_opt( 'track_page' );
	if ( $track && 'publish' === get_post_status( $track ) ) {
		$out .= '<form class="gemr-cside-box gemr-ctrack" method="get" action="' . esc_url( (string) get_permalink( $track ) ) . '">'
			. '<h2><label for="gemr-cside-ref">' . esc_html__( 'عندك رقم متابعة؟', 'gemr-core' ) . '</label></h2>'
			. '<div class="gemr-inline-form"><input id="gemr-cside-ref" type="text" name="ref" dir="ltr" maxlength="20" required autocomplete="off" placeholder="GEO-00-XXXXXXXX">'
			. '<button type="submit" class="gemr-btn gemr-btn-outline">' . esc_html__( 'عرض الحالة', 'gemr-core' ) . '</button></div></form>';
	}
	$phone   = (string) gemr_core_complaints_opt( 'side_phone' );
	$address = (string) gemr_core_org( 'address' );
	$out    .= '<div class="gemr-cside-box is-soft"><h2>' . esc_html__( 'طرق أخرى للتواصل', 'gemr-core' ) . '</h2>';
	if ( '' !== $phone ) {
		$out .= '<p>' . esc_html__( 'الهاتف:', 'gemr-core' ) . ' <a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '"><bdi dir="ltr">' . esc_html( $phone ) . '</bdi></a></p>';
	}
	if ( '' !== $address ) {
		/* translators: %s: address of the head office. */
		$out .= '<p>' . esc_html( sprintf( __( 'الحضور إلى مكاتب المؤسسة: %s.', 'gemr-core' ), $address ) ) . '</p>';
	}
	$out .= '<p class="gemr-cside-note">' . esc_html__( 'بلاغ عن فساد أو احتيال؟ علّم «بلاغ حساس» في النموذج ليصل مباشرة إلى الجهة المختصة.', 'gemr-core' ) . '</p>';
	$out .= '</div></aside>';
	return $out;
}
add_filter( 'the_content', 'gemr_core_complaints_form_first', 8 );

/**
 * One-time (weekly check of 13 December 2026): the complaints phone already written in the complaints page
 * becomes the phone of the side column, if none is set. Waits for the database backup.
 */
function gemr_core_complaints_side_phone_2613() {
	if ( '1' === get_option( 'gemr_core_side_phone_2613' ) || ! gemr_core_backup_ready() ) {
		return;
	}
	$opts = (array) get_option( 'gemr_core_complaints', array() );
	if ( empty( $opts['side_phone'] ) ) {
		$opts['side_phone'] = '+963 989 080 752';
		update_option( 'gemr_core_complaints', $opts );
	}
	update_option( 'gemr_core_side_phone_2613', '1', true );
}
add_action( 'init', 'gemr_core_complaints_side_phone_2613', 25 );

/**
 * One-time (weekly check of 20 December 2026): the complaints page text said the form is «في أسفل هذه الصفحة»,
 * but the form now opens the page (Site settings > Complaints > form at the top). Only while the form is at the
 * top. Waits for the database backup.
 */
function gemr_core_complaints_form_text_2620() {
	if ( '1' === get_option( 'gemr_core_form_text_2620' ) || ! gemr_core_backup_ready() ) {
		return;
	}
	$page = (int) gemr_core_complaints_opt( 'form_page' );
	$post = $page ? get_post( $page ) : null;
	if ( is_user_logged_in() && ! current_user_can( 'edit_post', $page ) ) {
		return; // A signed-in user who cannot edit the page would leave it to the publishing workflow.
	}
	if ( $post && ! gemr_core_complaints_opt( 'form_below' ) && false !== strpos( $post->post_content, '</strong> في أسفل هذه الصفحة' ) ) {
		kses_remove_filters(); // The page's own text with two words changed, not text from a visitor.
		wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => wp_slash( str_replace( '</strong> في أسفل هذه الصفحة', '</strong> في أعلى هذه الصفحة', $post->post_content ) ),
			)
		);
		kses_init();
	}
	update_option( 'gemr_core_form_text_2620', '1', true );
}
add_action( 'init', 'gemr_core_complaints_form_text_2620', 25 );

/**
 * One-time (owner, 20 December 2026), on the published pages that hold the complaints form:
 * - «النموذج الإلكتروني في أسفل هذه الصفحة» → «في أعلى» (the 2620 fix left the page unchanged);
 * - the section «ماذا يحدث بعد أن تتواصل معنا؟» is removed: the column beside the form says the same
 *   (only while that column is shown); the table «مدد الرد» stays;
 * - the phone in the text is written with spaces, as in the column.
 * Pages are found by the form's shortcode, not by the setting. Waits for the database backup. The result is
 * kept (gemr_core_fix_results) and shown in backup-status.
 */
function gemr_core_complaints_page_text_2621() {
	if ( '1' === get_option( 'gemr_core_page_text_2621' ) || ! gemr_core_backup_ready() ) {
		return;
	}
	if ( is_user_logged_in() && ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	global $wpdb;
	$ids    = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[gg\\_feedback\\_form%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$result = array();
	foreach ( array_map( 'intval', (array) $ids ) as $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		$text = $post->post_content;
		if ( ! gemr_core_complaints_opt( 'form_below' ) ) {
			$text = str_replace( '</strong> في أسفل هذه الصفحة', '</strong> في أعلى هذه الصفحة', $text );
		}
		if ( ! gemr_core_complaints_opt( 'side_off' ) ) {
			$text = (string) preg_replace( '#<!-- wp:heading[^>]*-->\s*<h[2-4][^>]*>\s*ماذا يحدث بعد أن تتواصل معنا؟\s*</h[2-4]>\s*<!-- /wp:heading -->\s*<!-- wp:list[^>]*-->.*?<!-- /wp:list -->\s*#su', '', $text, 1 );
		}
		$text = str_replace( '>+963989080752</bdi>', '>+963 989 080 752</bdi>', $text );
		if ( $text === $post->post_content ) {
			$result[] = $id . ':same';
			continue;
		}
		$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $text, 'post_modified' => current_time( 'mysql' ), 'post_modified_gmt' => current_time( 'mysql', true ) ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $id );
		if ( function_exists( 'gemr_core_cache_on_change' ) ) {
			gemr_core_cache_on_change( $id );
		}
		$result[] = $id . ( false === $done ? ':error' : ':done' );
	}
	gemr_core_fix_result( 'complaints_page_2621', $result ? implode( ',', $result ) : 'no_page' );
	update_option( 'gemr_core_page_text_2621', '1', true );
}
add_action( 'init', 'gemr_core_complaints_page_text_2621', 26 );
