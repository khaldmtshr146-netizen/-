<?php
/** مجلس الدكتور: قبل البث (موعد وعدّ تنازلي)، وأثناءه (مباشر الآن)، وبعده (التسجيلات والملخصات). */
defined( 'ABSPATH' ) || exit;

// الصفحة تُنشأ مرة واحدة.
add_action( 'init', function () {
	if ( get_option( 'mkp_maj' ) || ! add_option( 'mkp_maj_lock', time(), '', false ) ) {
		return;
	}
	$id = wp_insert_post( array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'post_name'      => 'majlis',
		'post_title'     => 'مجلس الدكتور محمد كريم الساعدي',
		'post_content'   => 'لقاء فكري مباشر كل أسبوع.',
		'comment_status' => 'closed',
	) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( 'mkp_maj', $id );
	}
}, 98 );
function mkp_maj_id() {
	return (int) get_option( 'mkp_maj' );
}
function mkp_maj_url() {
	$id = mkp_maj_id();
	return $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : mkp_home() . '#majlis';
}

/* ---------- الموعد ---------- */
function mkp_tz() {
	return new DateTimeZone( 'Asia/Baghdad' );
}
function mkp_maj_at( $o ) {
	$d = empty( $o['at'] ) ? false : DateTime::createFromFormat( 'Y-m-d\TH:i', $o['at'], mkp_tz() );
	return $d ? $d->getTimestamp() : 0;
}
/** live: على الهواء، soon: موعد قادم، now: حان الموعد ولم يُفعّل البث بعد، none: لا موعد. */
function mkp_maj_phase( $o ) {
	$at = mkp_maj_at( $o );
	if ( $o['live'] ) {
		return 'live';
	}
	if ( $at > time() ) {
		return 'soon';
	}
	return $at && time() - $at < HOUR_IN_SECONDS ? 'now' : 'none';
}
function mkp_day( $ts, $time = false ) {
	$d = ( new DateTime( '@' . $ts ) )->setTimezone( mkp_tz() );
	$w = array( 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت' );
	$m = array( 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر' );
	$s = $w[ (int) $d->format( 'w' ) ] . ' ' . $d->format( 'j' ) . ' ' . $m[ (int) $d->format( 'n' ) - 1 ];
	return $time ? $s . '، الساعة ' . $d->format( 'g:i' ) . ' ' . ( (int) $d->format( 'G' ) < 12 ? 'صباحاً' : 'مساءً' ) . " بتوقيت\u{00A0}بغداد" : $s . ' ' . $d->format( 'Y' );
}
function mkp_maj_count( $at ) {
	$s = max( 0, $at - time() );
	echo '<div class="ctd" role="timer" data-left="' . (int) $s . '">';
	foreach ( array( array( floor( $s / 86400 ), 'يوم' ), array( floor( $s / 3600 ) % 24, 'ساعة' ), array( floor( $s / 60 ) % 60, 'دقيقة' ) ) as $x ) {
		echo '<div><b>' . esc_html( sprintf( '%02d', $x[0] ) ) . '</b><span>' . esc_html( $x[1] ) . '</span></div>';
	}
	echo '</div>';
}
/** سطر الموعد في قسم المجلس بالواجهة. */
function mkp_maj_when( $o ) {
	$p = mkp_maj_phase( $o );
	if ( 'soon' === $p ) {
		echo '<p>' . ( $o['topic'] ? '<strong>' . esc_html( $o['topic'] ) . '</strong><br>' : '' ) . esc_html( mkp_day( mkp_maj_at( $o ), true ) ) . '</p>';
		mkp_maj_count( mkp_maj_at( $o ) );
	} else {
		echo '<p>' . esc_html( 'live' === $p ? 'الدكتور مباشر الآن' : ( 'now' === $p ? 'حان موعد اللقاء' : $o['when'] ) ) . '</p>';
	}
}
function mkp_maj_cal( $o ) {
	$at = mkp_maj_at( $o );
	return array(
		gmdate( 'Ymd\THis\Z', $at ),
		gmdate( 'Ymd\THis\Z', $at + HOUR_IN_SECONDS ),
		'مجلس الدكتور محمد كريم الساعدي' . ( $o['topic'] ? ': ' . $o['topic'] : '' ),
	);
}
add_action( 'init', function () {
	if ( ! isset( $_GET['mkp'] ) || 'ics' !== $_GET['mkp'] ) {
		return;
	}
	$o = mkp_options();
	if ( 'soon' !== mkp_maj_phase( $o ) ) {
		wp_safe_redirect( mkp_maj_url() );
		exit;
	}
	$c = mkp_maj_cal( $o );
	$t = str_replace( array( '\\', ';', ',' ), array( '\\\\', '\;', '\,' ), $c[2] );
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="majlis.ics"' );
	echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//dr-mohamadk.com//majlis//AR\r\nBEGIN:VEVENT\r\nUID:majlis-{$c[0]}@dr-mohamadk.com\r\nDTSTAMP:" . gmdate( 'Ymd\THis\Z' ) . "\r\nDTSTART:{$c[0]}\r\nDTEND:{$c[1]}\r\nSUMMARY:{$t}\r\nURL:" . esc_url_raw( mkp_maj_url() ) . "\r\nBEGIN:VALARM\r\nTRIGGER:-PT15M\r\nACTION:DISPLAY\r\nDESCRIPTION:{$t}\r\nEND:VALARM\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
	exit;
}, 100 );

/* ---------- أثناء البث ---------- */
function mkp_maj_lines( $s ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) $s ) ) ) );
}
add_action( 'rest_api_init', function () {
	register_rest_route( 'mkp/v1', '/live', array(
		'methods'             => 'GET',
		'permission_callback' => 'mkp_allow',
		'callback'            => function () {
			$o = mkp_options();
			$r = new WP_REST_Response( array( 'phase' => mkp_maj_phase( $o ), 'at' => mkp_maj_at( $o ), 'q' => $o['live'] ? mkp_maj_lines( $o['lq'] ) : array() ) );
			$r->header( 'Cache-Control', 'no-store' );
			return $r;
		},
	) );
} );

/* ---------- اللقاءات السابقة ---------- */
add_action( 'init', function () {
	register_post_type( 'mkp_session', array(
		'labels'              => array( 'name' => 'اللقاءات السابقة', 'singular_name' => 'لقاء', 'add_new' => 'إضافة لقاء', 'add_new_item' => 'إضافة لقاء', 'edit_item' => 'تعديل اللقاء', 'not_found' => 'لا توجد لقاءات بعد.' ),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'mkp',
		'exclude_from_search' => true,
		'supports'            => array( 'title', 'editor' ),
		'capability_type'     => 'page',
		'map_meta_cap'        => true,
	) );
} );
add_action( 'add_meta_boxes_mkp_session', function () {
	add_meta_box( 'mkp_ses', 'تفاصيل اللقاء', function ( $p ) {
		$m = (array) get_post_meta( $p->ID, '_mkp_ses', true ) + array( 'video' => '', 'qa' => '', 'books' => array() );
		wp_nonce_field( 'mkp_ses', 'mkp_ses_n' );
		echo '<p>اكتب ملخص اللقاء في المربع الكبير أعلاه.</p>';
		echo '<p><label>تاريخ اللقاء<br><input type="date" name="mkp_ses[date]" value="' . esc_attr( get_post_meta( $p->ID, '_mkp_date', true ) ) . '"></label></p>';
		echo '<p><label>رابط التسجيل (يوتيوب أو تيك توك أو فيسبوك)<br><input type="url" dir="ltr" class="widefat" name="mkp_ses[video]" value="' . esc_attr( $m['video'] ) . '"></label></p>';
		echo '<p><label>الأسئلة والأجوبة: سؤال في كل سطر، ثم علامة | ثم الجواب<br><textarea class="widefat" rows="5" name="mkp_ses[qa]">' . esc_textarea( $m['qa'] ) . '</textarea></label></p><p>كتب ذُكرت في اللقاء:</p>';
		foreach ( mkp_lib_books() as $k => $b ) {
			echo '<label style="display:inline-block;margin:0 0 8px 18px"><input type="checkbox" name="mkp_ses[books][]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, (array) $m['books'], true ), true, false ) . '> ' . esc_html( $b[0] ) . '</label>';
		}
	}, 'mkp_session', 'normal', 'high' );
} );
add_action( 'save_post_mkp_session', function ( $id ) {
	if ( ! isset( $_POST['mkp_ses_n'], $_POST['mkp_ses'] ) || ! wp_verify_nonce( sanitize_key( $_POST['mkp_ses_n'] ), 'mkp_ses' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in = wp_unslash( (array) $_POST['mkp_ses'] );
	$d  = isset( $in['date'] ) && preg_match( '/^\d{4}-\d\d-\d\d$/', $in['date'] ) ? $in['date'] : ( new DateTime( 'now', mkp_tz() ) )->format( 'Y-m-d' );
	update_post_meta( $id, '_mkp_date', $d );
	update_post_meta( $id, '_mkp_ses', wp_slash( array(
		'video' => esc_url_raw( trim( (string) ( $in['video'] ?? '' ) ), array( 'https', 'http' ) ),
		'qa'    => sanitize_textarea_field( (string) ( $in['qa'] ?? '' ) ),
		'books' => array_values( array_intersect( array_keys( mkp_lib_books() ), (array) ( $in['books'] ?? array() ) ) ),
	) ) );
} );
function mkp_sessions() {
	return get_posts( array( 'post_type' => 'mkp_session', 'post_status' => 'publish', 'numberposts' => 60, 'meta_key' => '_mkp_date', 'orderby' => 'meta_value', 'order' => 'DESC' ) );
}
function mkp_ses_date( $p ) {
	$d = DateTime::createFromFormat( 'Y-m-d H:i', get_post_meta( $p->ID, '_mkp_date', true ) . ' 12:00', mkp_tz() );
	return $d ? mkp_day( $d->getTimestamp() ) : '';
}
function mkp_ses_show( $p ) {
	$m  = (array) get_post_meta( $p->ID, '_mkp_ses', true ) + array( 'video' => '', 'qa' => '', 'books' => array() );
	$yt = preg_match( '~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|live/|shorts/|embed/))([\w-]{11})~', $m['video'], $x ) ? $x[1] : '';
	echo '<article class="ses" id="liqa">';
	$tabs = array();
	if ( $m['video'] ) {
		$tabs['v'] = 'التسجيل';
	}
	if ( trim( $p->post_content ) ) {
		$tabs['s'] = 'الملخّص';
	}
	$qa = mkp_maj_lines( $m['qa'] );
	if ( $qa ) {
		$tabs['q'] = 'الأسئلة';
	}
	echo '<h3>' . esc_html( get_the_title( $p ) ) . '</h3><p class="sd">' . esc_html( mkp_ses_date( $p ) ) . '</p>';
	if ( count( $tabs ) > 1 ) {
		echo '<div class="stb">';
		foreach ( $tabs as $k => $l ) {
			echo '<button type="button" data-tab="' . esc_attr( $k ) . '" aria-pressed="' . ( array_key_first( $tabs ) === $k ? 'true' : 'false' ) . '">' . esc_html( $l ) . '</button>';
		}
		echo '</div>';
	}
	$h = function ( $k ) use ( $tabs ) {
		return '<div class="stp" data-pane="' . $k . '"' . ( array_key_first( $tabs ) === $k ? '' : ' hidden' ) . '>';
	};
	if ( isset( $tabs['v'] ) ) {
		echo $h( 'v' ) . '<a class="vid" href="' . esc_url( $m['video'] ) . '" target="_blank" rel="noopener"' . ( $yt ? ' data-yt="' . esc_attr( $yt ) . '"' : '' ) . ' aria-label="' . esc_attr( 'شاهد تسجيل ' . get_the_title( $p ) ) . '"><img src="' . esc_url( MKP_URL . 'assets/img/about.webp' ) . '" alt=""><i><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5l11 7-11 7z"/></svg></i></a></div>';
	}
	if ( isset( $tabs['s'] ) ) {
		echo $h( 's' ) . wp_kses_post( wpautop( $p->post_content ) ) . '</div>';
	}
	if ( $qa ) {
		echo $h( 'q' ) . '<dl>';
		foreach ( $qa as $l ) {
			$l = array_map( 'trim', explode( '|', $l, 2 ) );
			echo '<dt>' . esc_html( $l[0] ) . '</dt>' . ( empty( $l[1] ) ? '' : '<dd>' . esc_html( $l[1] ) . '</dd>' );
		}
		echo '</dl></div>';
	}
	$bk = array_intersect_key( mkp_lib_books(), array_flip( (array) $m['books'] ) );
	if ( $bk ) {
		echo '<h4>كتب ذُكرت في اللقاء</h4><ul class="sbk">';
		foreach ( $bk as $b ) {
			$img = is_int( $b[2] ) ? wp_get_attachment_image_url( $b[2], 'medium' ) : MKP_URL . 'assets/img/' . $b[2] . '.webp';
			echo '<li><a href="' . esc_url( get_permalink( MKP_LIB ) ) . '"><img src="' . esc_url( $img ? $img : MKP_URL . 'assets/img/library.webp' ) . '" alt="' . esc_attr( $b[0] ) . '" loading="lazy"></a></li>';
		}
		echo '</ul>';
	}
	echo '<button type="button" class="shr" data-t="' . esc_attr( get_the_title( $p ) ) . '" data-u="' . esc_url( add_query_arg( 'liqa', $p->ID, mkp_maj_url() ) ) . '"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.7 10.6l6.6-4M8.7 13.4l6.6 4"/></svg>شارك اللقاء</button></article>';
}

/* ---------- الصفحة ---------- */
function mkp_maj_page() {
	$o  = mkp_options();
	$ph = mkp_maj_phase( $o );
	$a  = MKP_URL . 'assets/img/';
	$tk = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>';
	$go = function ( $t ) use ( $o, $tk ) {
		echo '<a class="btn" href="' . esc_url( $o['tiktok'] ) . '" target="_blank" rel="noopener">' . $tk . esc_html( $t ) . '</a>';
	};
	echo '<section class="mh' . ( 'live' === $ph ? ' on' : '' ) . '" data-phase="' . esc_attr( $ph ) . '" data-at="' . (int) mkp_maj_at( $o ) . '">';
	if ( 'live' === $ph ) {
		echo '<img src="' . esc_url( $a . 'majlis.webp' ) . '" alt="الدكتور محمد كريم الساعدي"><span class="onair"><i></i>مباشر الآن</span>';
	} else {
		echo '<picture><source media="(min-width:900px)" srcset="' . esc_url( MKP_URL . 'majlis/room.webp' ) . '"><img src="' . esc_url( MKP_URL . 'majlis/room-m.webp' ) . '" alt="" fetchpriority="high"></picture>';
	}
	echo '<div class="mt1"><h1><span>مجلس الدكتور</span> محمد كريم الساعدي</h1><p>لقاء فكري مباشر كل أسبوع</p></div></section><div class="mw"><section class="nx">';
	if ( 'live' === $ph ) {
		echo '<h2>الدكتور مباشر الآن</h2>' . ( $o['topic'] ? '<p>' . esc_html( $o['topic'] ) . '</p>' : '' );
		$go( 'شاهد على تيك توك' );
	} elseif ( 'soon' === $ph ) {
		$at = mkp_maj_at( $o );
		$c  = mkp_maj_cal( $o );
		echo '<h2>' . esc_html( $o['topic'] ? $o['topic'] : 'اللقاء القادم' ) . '</h2><p>' . esc_html( mkp_day( $at, true ) ) . '</p>';
		mkp_maj_count( $at );
		echo '<a class="btn rem" target="_blank" rel="noopener" data-ics="' . esc_url( home_url( '/?mkp=ics' ) ) . '" href="' . esc_url( 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode( $c[2] ) . '&dates=' . $c[0] . '/' . $c[1] . '&details=' . rawurlencode( mkp_maj_url() ) ) . '"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 17V11a6 6 0 0112 0v6l1.5 2h-15zM10 21.5h4"/></svg>ذكّرني بالموعد</a>';
	} else {
		echo '<h2>' . esc_html( 'now' === $ph ? 'حان موعد اللقاء' : $o['when'] ) . '</h2><p>يُبث اللقاء مباشرة على حساب الدكتور في تيك&nbsp;توك.</p>';
		$go( 'تابع الحساب على تيك توك' );
	}
	echo '</section>';
	$lq = 'live' === $ph ? mkp_maj_lines( $o['lq'] ) : array();
	if ( 'live' === $ph ) {
		echo '<section class="aud"' . ( $lq ? '' : ' hidden' ) . '><h2>أسئلة الجمهور</h2><ol>';
		foreach ( $lq as $l ) {
			echo '<li>' . esc_html( $l ) . '</li>';
		}
		echo '</ol></section>';
	}
	?>
<section class="qq"><h3>سؤال الأسبوع</h3><p><?php echo esc_html( $o['question'] ); ?></p><button type="button" class="vt" aria-pressed="false"><i></i><em></em><?php echo esc_html( $o['opt1'] ); ?></button><button type="button" class="vt" aria-pressed="false"><i></i><em></em><?php echo esc_html( $o['opt2'] ); ?></button><form><label for="ask">سؤالك للدكتور</label><div><input id="ask" name="ask" type="text" maxlength="500" autocomplete="off"><input class="hp" name="site" type="text" tabindex="-1" autocomplete="off" aria-hidden="true"><button type="submit">إرسال</button></div></form></section></div>
	<?php
	$all = mkp_sessions();
	if ( $all ) {
		$cur = $all[0];
		$w   = isset( $_GET['liqa'] ) ? absint( $_GET['liqa'] ) : 0;
		foreach ( $all as $p ) {
			$cur = $p->ID === $w ? $p : $cur;
		}
		echo '<section class="past"><h2>اللقاءات السابقة</h2>';
		mkp_ses_show( $cur );
		if ( count( $all ) > 1 ) {
			echo '<ul class="sls">';
			foreach ( $all as $p ) {
				echo $p->ID === $cur->ID ? '' : '<li><a href="' . esc_url( add_query_arg( 'liqa', $p->ID, mkp_maj_url() ) . '#liqa' ) . '"><b>' . esc_html( get_the_title( $p ) ) . '</b><span>' . esc_html( mkp_ses_date( $p ) ) . '</span></a></li>';
			}
			echo '</ul>';
		}
		echo '</section>';
	}
}

/* ---------- سرعة الواجهة الأولى ---------- */
/** يضع التنسيقات داخل صفحة الواجهة نفسها، فتظهر شاشة الشعار دون انتظار ملفات أخرى. */
function mkp_home_css() {
	ob_start();
	mkp_theme_boot();
	echo preg_replace( '/<link[^>]+>\s*/', '', ob_get_clean() ); // يبقى سطر الوضع الليلي فقط
	$css = '';
	foreach ( array( 'assets/style.css', 'assets/plus.css', 'majlis/majlis.css' ) as $f ) {
		$css .= (string) file_get_contents( MKP_DIR . $f ) . "\n";
	}
	$css = str_replace( array( 'url(fonts/', 'url(img/' ), array( 'url(' . MKP_URL . 'assets/fonts/', 'url(' . MKP_URL . 'assets/img/' ), $css );
	echo '<style>' . $css . '.splash .lib{display:block;padding:0}.splash i:before{animation-duration:2.4s}</style>' . "\n";
}
require_once MKP_DIR . 'majlis/masrah.php';
