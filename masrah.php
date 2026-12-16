<?php
/** قسم المسرح: يجمع مقالات المسرح من كل الأقسام تلقائياً من عناوينها، دون نقلها أو تغيير روابطها. وزر الاستماع للمقال. */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	if ( get_option( 'mkp_msr' ) || ! add_option( 'mkp_msr_lock', time(), '', false ) ) {
		return;
	}
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'masrah', 'post_title' => 'المسرح', 'post_content' => 'كتابات الدكتور محمد كريم الساعدي في المسرح.', 'comment_status' => 'closed' ) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( 'mkp_msr', $id );
	}
}, 98 );
function mkp_msr_id() {
	return (int) get_option( 'mkp_msr' );
}
function mkp_msr_url( $t = '' ) {
	$u = (string) get_permalink( mkp_msr_id() );
	return $t ? add_query_arg( 'qism', $t, $u ) : $u;
}
function mkp_msr_tabs() {
	return array( '' => 'الكل', 'derasat' => 'دراسات ونقد', 'share' => 'مسرح الشارع', 'iraq' => 'المسرح في العراق', 'akhbar' => 'ندوات وأخبار' );
}
function mkp_msr_tab() {
	$t = isset( $_GET['qism'] ) && is_string( $_GET['qism'] ) ? sanitize_key( $_GET['qism'] ) : '';
	return isset( mkp_msr_tabs()[ $t ] ) ? $t : '';
}
/** أرقام مقالات المسرح: كلمات العنوان، مع ما أضافه المحرر أو استثناه. */
function mkp_msr_ids( $tab = '' ) {
	global $wpdb;
	static $all = null;
	if ( null === $all ) {
		$w = array();
		foreach ( array( 'مسرح', 'دراما', 'درامي', 'تراجيد', 'كوميدي', 'شكسبير', 'شايلوك' ) as $k ) {
			$w[] = $wpdb->prepare( 'post_title LIKE %s', '%' . $wpdb->esc_like( $k ) . '%' );
		}
		$all = array();
		foreach ( $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND (" . implode( ' OR ', $w ) . ')' ) as $p ) {
			$all[ (int) $p->ID ] = $p;
		}
		foreach ( get_posts( array( 'numberposts' => -1, 'meta_key' => '_mkp_msr', 'post_status' => 'publish' ) ) as $p ) {
			if ( '0' === get_post_meta( $p->ID, '_mkp_msr', true ) ) {
				unset( $all[ $p->ID ] );
			} else {
				$all[ $p->ID ] = $p;
			}
		}
		_prime_post_caches( array_keys( $all ), false, true );
	}
	$out = array();
	foreach ( $all as $id => $p ) {
		$n  = in_array( $tab, array( 'derasat', 'akhbar' ), true ) && mkp_is_news( $p );
		$ok = ! $tab || ( 'derasat' === $tab && ! $n ) || ( 'akhbar' === $tab && $n ) || ( 'share' === $tab && preg_match( '/الشارع/u', $p->post_title ) ) || ( 'iraq' === $tab && preg_match( '/عراقي|العراق|ميسان|البص\x{0651}ري/u', $p->post_title ) );
		if ( $ok ) {
			$out[] = $id;
		}
	}
	return $out;
}
function mkp_msr_query() {
	$ids = mkp_msr_ids( mkp_msr_tab() );
	return new WP_Query( array( 'post__in' => $ids ? $ids : array( 0 ), 'post_type' => 'post', 'posts_per_page' => 12, 'paged' => max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) ), 'ignore_sticky_posts' => true ) );
}
function mkp_msr_chips() {
	echo '<nav class="cp" aria-label="أقسام المسرح">';
	foreach ( mkp_msr_tabs() as $k => $l ) {
		if ( mkp_msr_ids( $k ) ) {
			echo '<a href="' . esc_url( mkp_msr_url( $k ) ) . '"' . ( mkp_msr_tab() === $k ? ' aria-current="page"' : '' ) . '>' . esc_html( $l ) . '</a>';
		}
	}
	echo '</nav>';
}
function mkp_msr_books() {
	echo '<section class="bk mb"><div class="hd"><h2>كتبه في المسرح</h2><a href="' . esc_url( get_permalink( MKP_LIB ) ) . '">المكتبة</a></div><ul class="books">';
	foreach ( array( 'street', 'horizons', 'visual' ) as $k ) {
		$b   = mkp_lib_books()[ $k ];
		$img = wp_get_attachment_image_url( $b[2], 'medium_large' );
		echo '<li><a href="' . esc_url( $b[3] && 'publish' === get_post_status( $b[3] ) ? get_permalink( $b[3] ) : get_permalink( MKP_LIB ) ) . '"><img src="' . esc_url( $img ? $img : MKP_URL . 'assets/img/library.webp' ) . '" alt="' . esc_attr( 'غلاف كتاب ' . $b[0] ) . '" loading="lazy"><b>' . esc_html( $b[0] ) . '</b></a></li>';
	}
	echo '</ul></section>';
}
function mkp_msr_tile() {
	$n = count( mkp_msr_ids() );
	echo '<a class="tile msr" href="' . esc_url( mkp_msr_url() ) . '"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4c3 1.2 7 1.2 10 0v6.5c0 3.2-2.2 5.5-5 5.5s-5-2.300-5-5.500zM6 8h.01M10 8h.01M6 11.500c1.200 1.200 2.800 1.200 4 0"/><path d="M15.500 7.600c1.900.3 3.800.1 5.500-.6v6.500c0 3.200-2.200 5.500-5 5.500-1.700 0-3.200-.8-4.100-2.200M14.500 15.500c1.200-1.200 2.800-1.200 4 0M18.500 11h.01"/></svg><b>المسرح</b><span>' . esc_html( mkp_num( $n, 'مقال واحد', 'مقالان', 'مقالات', 'مقالاً' ) ) . '</span></a>';
}
add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'mkp_msr', 'قسم المسرح', function ( $p ) {
		wp_nonce_field( 'mkp_msr', 'mkp_msr_n' );
		$m = (string) get_post_meta( $p->ID, '_mkp_msr', true );
		echo '<select name="mkp_msr" aria-label="الظهور في قسم المسرح">';
		foreach ( array( '' => 'تلقائي حسب العنوان', '1' => 'يظهر في قسم المسرح', '0' => 'لا يظهر فيه' ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $m, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
	}, 'post', 'side' );
} );
add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['mkp_msr_n'], $_POST['mkp_msr'] ) || ! wp_verify_nonce( sanitize_key( $_POST['mkp_msr_n'] ), 'mkp_msr' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	if ( in_array( $_POST['mkp_msr'], array( '0', '1' ), true ) ) {
		update_post_meta( $id, '_mkp_msr', $_POST['mkp_msr'] );
	} else {
		delete_post_meta( $id, '_mkp_msr' );
	}
} );

/* ---------- الاستماع للمقال ---------- */
function mkp_listen_button() {
	echo '<button type="button" class="lsn" hidden><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-2a8 8 0 0116 0v2M4 14h3v6H5a1 1 0 01-1-1zM20 14h-3v6h2a1 1 0 001-1z"/></svg><span>استمع للمقال</span></button>';
}
