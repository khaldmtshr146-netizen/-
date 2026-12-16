<?php
/**
 * Plugin Name: منصة الدكتور محمد كريم الساعدي
 * Description: الواجهة الجديدة للموقع. عند التفعيل تُنشأ صفحة «مسودة» فقط، ولا تتغير الواجهة الحالية.
 * Version: 1.0.1
 * Author: خالد المولى
 * Requires PHP: 7.4
 * Requires at least: 6.0
 */
defined( 'ABSPATH' ) || exit;

define( 'MKP_VER', '1.0.1' );
define( 'MKP_DIR', plugin_dir_path( __FILE__ ) );
define( 'MKP_URL', plugin_dir_url( __FILE__ ) );
const MKP_TPL = 'mkp-home';

/* ---------- الإعدادات ---------- */
function mkp_defaults() {
	return array(
		'live'      => 0,
		'when'      => 'موعد أول لقاء يُعلن قريباً',
		'question'  => 'هل تغيّر المنصات الرقمية هويتنا؟',
		'opt1'      => 'نعم، بعمق',
		'opt2'      => 'تغيّر الشكل فقط',
		'bio'       => 'أستاذ دكتور في جامعة ميسان، متخصص في جماليات الفنون والنقد ما بعد الكولونيالي والديكولونيالي.',
		'facebook'  => '',
		'instagram' => '',
		'x'         => '',
		'tiktok'    => 'https://www.tiktok.com/@mohamhuo31c',
		'youtube'   => 'https://www.youtube.com/@user-pe4lz5jq8n',
	);
}
function mkp_options() {
	return array_merge( mkp_defaults(), (array) get_option( 'mkp_options', array() ) );
}

/* ---------- المسودة ---------- */
register_activation_hook( __FILE__, function () {
	$id = (int) get_option( 'mkp_page' );
	if ( $id && get_post( $id ) ) {
		return;
	}
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'draft',
		'post_title'   => 'الواجهة الجديدة',
		'post_content' => '',
		'post_author'  => get_current_user_id(),
	) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', MKP_TPL );
		update_option( 'mkp_page', $id, false );
	}
} );
/** منشورة فعلاً؟ قبل ذلك لا يعمل التطبيق ولا يُستقبل تصويت من الزوار. */
function mkp_live() {
	$id = (int) get_option( 'mkp_page' );
	return $id && 'publish' === get_post_status( $id );
}
// أصوات التجربة تُمسح عند نشر الواجهة.
add_action( 'transition_post_status', function ( $new, $old, $p ) {
	if ( 'publish' === $new && 'publish' !== $old && (int) get_option( 'mkp_page' ) === $p->ID ) {
		delete_option( 'mkp_votes' );
	}
}, 10, 3 );
add_filter( 'theme_page_templates', function ( $t ) {
	$t[ MKP_TPL ] = 'الواجهة الجديدة';
	return $t;
} );
add_filter( 'template_include', function ( $t ) {
	return ( is_page() && MKP_TPL === get_post_meta( get_queried_object_id(), '_wp_page_template', true ) ) ? MKP_DIR . 'home.php' : $t;
}, 9999 );

/* ---------- المحتوى ---------- */
function mkp_cat( $id ) {
	$u = get_category_link( $id );
	return $u && ! is_wp_error( $u ) ? $u : home_url( '/' );
}
function mkp_count( $id ) {
	$t = get_term( $id, 'category' );
	return $t && ! is_wp_error( $t ) ? $t->count : 0;
}
function mkp_img( $p ) {
	$u = get_the_post_thumbnail_url( $p, 'large' );
	if ( ! $u && preg_match( '/<img[^>]+src=["\']([^"\']+)/i', $p->post_content, $m ) ) {
		$u = html_entity_decode( $m[1] );
	}
	return $u ? $u : MKP_URL . 'assets/img/library.webp';
}
function mkp_date( $p ) {
	$m = array( 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر' );
	return get_post_time( 'j', false, $p ) . ' ' . $m[ (int) get_post_time( 'n', false, $p ) - 1 ] . ' ' . get_post_time( 'Y', false, $p );
}
/** عنوان العرض فقط: يختصر تكرار الاسم الكامل، ولا يغيّر عنوان المقال نفسه. */
function mkp_title( $p ) {
	$t = trim( wp_strip_all_tags( html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ) );
	$s = preg_replace( '/\s*\bلل[أا]ستاذ الدكتور محمد كريم الساعدي/u', '', $t );
	$s = preg_replace( '/(ال[أا]ستاذ الدكتور|البروفسور|البروفيسور) محمد كريم الساعدي/u', 'الدكتور', $s );
	$s = trim( preg_replace( '/\s+/u', ' ', $s ), " .\t" );
	return mb_strlen( $s ) >= 8 ? $s : $t;
}
/** نشاط أم مقال؟ أغلب المقالات مصنفة في الاثنين، فيُحدَّد من العنوان ما لم يختر المحرر بنفسه. */
function mkp_is_news( $p ) {
	$m = get_post_meta( $p->ID, '_mkp_kind', true );
	if ( 'news' === $m || 'article' === $m ) {
		return 'news' === $m;
	}
	$t = preg_replace( '/[\x{064B}-\x{0652}\x{0640}]/u', '', $p->post_title );
	return (bool) preg_match( '/ندوة|تكريم|وسام|مناقشة|لجنة|ستضاف|محاضرة|مشرفا|مؤتمر|مهرجان|شارك|يشارك/u', $t );
}
function mkp_query( $cat, $n, $news ) {
	$out = array();
	$q   = new WP_Query( array(
		'cat'                 => $cat,
		'posts_per_page'      => 40,
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) );
	foreach ( $q->posts as $p ) {
		if ( count( $out ) >= $n ) {
			break;
		}
		$title = mkp_title( $p );
		if ( '' === $title || mkp_is_news( $p ) !== $news ) {
			continue; // مقال بلا عنوان لا يُعرض في الواجهة
		}
		$out[] = array(
			'id'    => $p->ID,
			'title' => $title,
			'url'   => get_permalink( $p ),
			'date'  => mkp_date( $p ),
			'ts'    => get_post_time( 'U', true, $p ),
			'img'   => $news ? mkp_img( $p ) : '',
		);
	}
	return $out;
}
function mkp_news() {
	return mkp_query( 100, 3, true );
}
function mkp_latest() {
	// من الأخص إلى الأعم: الأول يحدد الوسم الظاهر، والمقال يظهر في كل تبويب ينتمي إليه.
	$all = array();
	foreach ( array( 84 => 'إعلام', 82 => 'نقد فني', 73 => 'ثقافية', 72 => 'فكرية' ) as $c => $tab ) {
		foreach ( mkp_query( $c, 6, false ) as $p ) {
			if ( ! isset( $all[ $p['id'] ] ) ) {
				$p['tab']        = '';
				$p['tabs']       = array();
				$all[ $p['id'] ] = $p;
			}
		}
	}
	foreach ( $all as $id => $p ) {
		foreach ( array( 84 => 'إعلام', 82 => 'نقد فني', 73 => 'ثقافية', 72 => 'فكرية' ) as $c => $tab ) {
			if ( has_category( $c, $id ) ) {
				$all[ $id ]['tabs'][] = $tab;
			}
		}
		$all[ $id ]['tab'] = $all[ $id ]['tabs'][0];
	}
	usort( $all, function ( $x, $y ) {
		return $y['ts'] <=> $x['ts'];
	} );
	return $all;
}
add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'mkp_kind', 'مكان الظهور في الواجهة', function ( $p ) {
		wp_nonce_field( 'mkp_kind', 'mkp_kind_n' );
		$m = get_post_meta( $p->ID, '_mkp_kind', true );
		echo '<select name="mkp_kind" aria-label="مكان الظهور في الواجهة">';
		foreach ( array( '' => 'تلقائي حسب العنوان', 'article' => 'أحدث المقالات', 'news' => 'النشاطات والأخبار' ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $m, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
	}, 'post', 'side' );
} );
add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['mkp_kind_n'], $_POST['mkp_kind'] ) || ! wp_verify_nonce( sanitize_key( $_POST['mkp_kind_n'] ), 'mkp_kind' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$k = sanitize_key( $_POST['mkp_kind'] );
	if ( in_array( $k, array( 'news', 'article' ), true ) ) {
		update_post_meta( $id, '_mkp_kind', $k );
	} else {
		delete_post_meta( $id, '_mkp_kind' );
	}
} );

/* ---------- سؤال الأسبوع وأسئلة الجمهور ---------- */
add_action( 'init', function () {
	register_post_type( 'mkp_question', array(
		'labels'              => array( 'name' => 'أسئلة المجلس', 'singular_name' => 'سؤال' ),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'mkp',
		'exclude_from_search' => true,
		'supports'            => array( 'title', 'editor' ),
		'capability_type'     => 'page',
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => true,
	) );
} );
function mkp_allow() {
	return mkp_live() || current_user_can( 'edit_pages' );
}
function mkp_who() {
	return substr( wp_hash( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ), 0, 20 );
}
function mkp_votes( $key ) {
	$v = get_option( 'mkp_votes', array() );
	return isset( $v['key'] ) && $v['key'] === $key ? $v : array( 'key' => $key, 'n' => array( 0, 0 ) );
}
add_action( 'rest_api_init', function () {
	register_rest_route( 'mkp/v1', '/vote', array(
		'methods'             => 'POST',
		'permission_callback' => 'mkp_allow',
		'args'                => array( 'o' => array( 'type' => 'integer', 'enum' => array( 0, 1 ), 'required' => true ) ),
		'callback'            => function ( $r ) {
			$o   = mkp_options();
			$key = md5( $o['question'] );
			if ( $r['key'] !== $key ) {
				return new WP_Error( 'mkp_old', 'تغيّر سؤال الأسبوع. حدّث الصفحة.', array( 'status' => 409 ) );
			}
			$v    = mkp_votes( $key );
			$slot = 'mkp_v_' . substr( $key, 0, 8 ) . mkp_who();
			$old  = get_transient( $slot );
			$new  = (int) $r['o'];
			if ( false === $old || (int) $old !== $new ) {
				if ( false !== $old ) {
					$v['n'][ (int) $old ] = max( 0, $v['n'][ (int) $old ] - 1 );
				}
				$v['n'][ $new ]++;
				update_option( 'mkp_votes', $v, false );
				set_transient( $slot, $new, 8 * DAY_IN_SECONDS );
			}
			return array( 'votes' => $v['n'] );
		},
	) );
	register_rest_route( 'mkp/v1', '/ask', array(
		'methods'             => 'POST',
		'permission_callback' => 'mkp_allow',
		'args'                => array( 'q' => array( 'type' => 'string', 'required' => true ) ),
		'callback'            => function ( $r ) {
			if ( ! empty( $r['site'] ) ) {
				return array( 'ok' => true ); // مصيدة الرسائل الآلية
			}
			$q = trim( sanitize_textarea_field( $r['q'] ) );
			$l = mb_strlen( $q );
			if ( $l < 5 || $l > 500 ) {
				return new WP_Error( 'mkp_len', 'اكتب سؤالاً بين 5 أحرف و500 حرف.', array( 'status' => 400 ) );
			}
			$slot = 'mkp_q_' . mkp_who();
			$n    = (int) get_transient( $slot );
			if ( $n >= 3 ) {
				return new WP_Error( 'mkp_many', 'أرسلت عدة أسئلة. حاول مجدداً بعد ساعة.', array( 'status' => 429 ) );
			}
			$id = wp_insert_post( array(
				'post_type'    => 'mkp_question',
				'post_status'  => 'private',
				'post_title'   => wp_slash( wp_trim_words( $q, 12 ) ),
				'post_content' => wp_slash( $q ),
			), true );
			if ( is_wp_error( $id ) ) {
				return new WP_Error( 'mkp_fail', 'تعذّر الإرسال. حاول مرة أخرى.', array( 'status' => 500 ) );
			}
			set_transient( $slot, $n + 1, HOUR_IN_SECONDS );
			return array( 'ok' => true );
		},
	) );
} );

/* ---------- التطبيق (PWA): يعمل بعد نشر الواجهة فقط ---------- */
add_action( 'init', function () {
	$w = isset( $_GET['mkp'] ) ? sanitize_key( wp_unslash( $_GET['mkp'] ) ) : '';
	if ( ! in_array( $w, array( 'manifest', 'sw' ), true ) ) {
		return;
	}
	if ( ! mkp_live() ) {
		status_header( 404 );
		exit;
	}
	$a = MKP_URL . 'assets/';
	nocache_headers();
	if ( 'manifest' === $w ) {
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		echo wp_json_encode( array(
			'id'               => '/',
			'name'             => 'الأستاذ الدكتور محمد كريم الساعدي',
			'short_name'       => 'د. محمد الساعدي',
			'lang'             => 'ar',
			'dir'              => 'rtl',
			'start_url'        => home_url( '/' ),
			'scope'            => home_url( '/' ),
			'display'          => 'standalone',
			'background_color' => '#0E3A40',
			'theme_color'      => '#0E3A40',
			'icons'            => array(
				array( 'src' => $a . 'img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png' ),
				array( 'src' => $a . 'img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png' ),
			),
		), JSON_UNESCAPED_UNICODE );
		exit;
	}
	header( 'Content-Type: text/javascript; charset=utf-8' );
	header( 'Service-Worker-Allowed: /' );
	echo "const C='mkp-" . esc_js( MKP_VER ) . "',A=" . wp_json_encode( $a ) . ",H=" . wp_json_encode( home_url( '/' ) ) . ";
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x.startsWith('mkp-')&&x!=C).map(x=>caches.delete(x)))).then(()=>clients.claim())));
self.addEventListener('fetch',e=>{const r=e.request;if(r.method!='GET')return;
if(r.url.startsWith(A))e.respondWith(caches.open(C).then(c=>c.match(r).then(m=>m||fetch(r).then(x=>{if(x.ok&&x.status==200)c.put(r,x.clone());return x}))));
else if(r.mode=='navigate'&&r.url==H)e.respondWith(fetch(r).then(x=>{if(x.ok){const y=x.clone();caches.open(C).then(c=>c.put(H,y))}return x}).catch(()=>caches.match(H).then(m=>m||Response.error())))});";
	exit;
} );

/* ---------- لوحة التحكم ---------- */
add_action( 'admin_menu', function () {
	add_menu_page( 'منصة الدكتور', 'منصة الدكتور', 'edit_pages', 'mkp', 'mkp_admin', 'dashicons-smartphone', 3 );
	add_submenu_page( 'mkp', 'منصة الدكتور', 'الواجهة والمجلس', 'edit_pages', 'mkp', 'mkp_admin', 0 );
} );
add_action( 'admin_post_mkp_save', function () {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( 'غير مسموح.' );
	}
	check_admin_referer( 'mkp_save' );
	$in  = isset( $_POST['mkp'] ) ? (array) wp_unslash( $_POST['mkp'] ) : array();
	$out = array( 'live' => empty( $in['live'] ) ? 0 : 1 );
	$def = mkp_defaults();
	foreach ( array( 'when', 'question', 'opt1', 'opt2' ) as $k ) {
		$v         = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
		$out[ $k ] = '' === $v ? $def[ $k ] : $v;
	}
	$out['bio'] = isset( $in['bio'] ) && trim( $in['bio'] ) ? sanitize_textarea_field( $in['bio'] ) : $def['bio'];
	foreach ( array( 'facebook', 'instagram', 'x', 'tiktok', 'youtube' ) as $k ) {
		$v         = isset( $in[ $k ] ) ? esc_url_raw( trim( $in[ $k ] ), array( 'https', 'http' ) ) : '';
		$out[ $k ] = '' === $v ? $def[ $k ] : $v;
	}
	update_option( 'mkp_options', $out );
	wp_safe_redirect( admin_url( 'admin.php?page=mkp&saved=1' ) );
	exit;
} );
function mkp_admin() {
	$o  = mkp_options();
	$id = (int) get_option( 'mkp_page' );
	$v  = mkp_votes( md5( $o['question'] ) );
	$f  = function ( $k, $l, $type = 'text' ) use ( $o ) {
		printf( '<tr><th><label for="mkp-%1$s">%2$s</label></th><td><input class="regular-text" id="mkp-%1$s" type="%3$s" name="mkp[%1$s]" value="%4$s"%5$s></td></tr>', esc_attr( $k ), esc_html( $l ), esc_attr( $type ), esc_attr( $o[ $k ] ), 'url' === $type ? ' dir="ltr"' : '' );
	};
	echo '<div class="wrap"><h1>منصة الدكتور محمد كريم الساعدي</h1>';
	if ( isset( $_GET['saved'] ) ) {
		echo '<div class="notice notice-success"><p>حُفظت التغييرات.</p></div>';
	}
	if ( $id && get_post( $id ) ) {
		echo '<p>' . ( mkp_live() ? 'الواجهة منشورة.' : 'الواجهة مسودة، ولا يراها الزوار.' ) . '</p>';
		echo '<p><a class="button button-primary button-hero" target="_blank" href="' . esc_url( mkp_live() ? get_permalink( $id ) : get_preview_post_link( $id ) ) . '">معاينة الواجهة الجديدة</a></p>';
	} else {
		echo '<p>صفحة المسودة غير موجودة. عطّل الإضافة ثم فعّلها لإنشائها من جديد.</p>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mkp_save">';
	wp_nonce_field( 'mkp_save' );
	echo '<h2>المجلس</h2><table class="form-table"><tr><th>البث المباشر</th><td><label><input type="checkbox" name="mkp[live]" value="1"' . checked( $o['live'], 1, false ) . '> الدكتور على الهواء الآن (أزل العلامة بعد انتهاء البث)</label></td></tr>';
	$f( 'when', 'موعد اللقاء' );
	$f( 'question', 'سؤال الأسبوع' );
	$f( 'opt1', 'الخيار الأول' );
	$f( 'opt2', 'الخيار الثاني' );
	echo '<tr><th>نتيجة التصويت</th><td>' . esc_html( $o['opt1'] ) . ': ' . (int) $v['n'][0] . '<br>' . esc_html( $o['opt2'] ) . ': ' . (int) $v['n'][1] . '<p class="description">يبدأ العدّ من الصفر عند تغيير السؤال.</p></td></tr></table>';
	echo '<h2>روابط التواصل</h2><table class="form-table">';
	$f( 'facebook', 'فيسبوك', 'url' );
	$f( 'instagram', 'انستغرام', 'url' );
	$f( 'x', 'تويتر X', 'url' );
	$f( 'tiktok', 'تيك توك', 'url' );
	$f( 'youtube', 'يوتيوب', 'url' );
	echo '</table><p>المنصة التي تبقى بلا رابط لا تظهر للزوار.</p><h2>السيرة المختصرة</h2><textarea name="mkp[bio]" rows="4" class="large-text" aria-label="السيرة المختصرة">' . esc_textarea( $o['bio'] ) . '</textarea>';
	submit_button( 'حفظ' );
	echo '</form></div>';
}
