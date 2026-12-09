<?php
/**
 * Firmenprofile im Dienstleister-Verzeichnis (/firma/<slug>/) mit Bewertungen.
 * Ein Profil je Mitglied, jede Änderung wird geprüft (Status „pending“).
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'tm_firma', array(
		'labels'        => array(
			'name'          => 'Firmenprofile',
			'singular_name' => 'Firmenprofil',
			'edit_item'     => 'Firmenprofil bearbeiten',
			'all_items'     => 'Alle Firmenprofile',
		),
		'public'        => true,
		'has_archive'   => false,
		'rewrite'       => array( 'slug' => 'firma', 'with_front' => false ),
		'menu_icon'     => 'dashicons-store',
		'menu_position' => 6,
		'supports'      => array( 'title', 'editor', 'author', 'thumbnail', 'comments' ),
		'show_in_rest'  => false,
	) );
} );

function tm_firma_get( $id, $k, $d = '' ) {
	$v = get_post_meta( $id, '_tm_' . $k, true );
	return '' === $v ? $d : $v;
}

/** Firmenprofil eines Mitglieds (beliebiger Status). */
function tm_user_firma( $uid = 0 ) {
	$uid = $uid ? $uid : get_current_user_id();
	if ( ! $uid ) {
		return null;
	}
	$p = get_posts( array( 'post_type' => 'tm_firma', 'author' => $uid, 'post_status' => array( 'publish', 'pending', 'draft' ), 'posts_per_page' => 1 ) );
	return $p ? $p[0] : null;
}

/** Leistungen/Öffnungszeiten: eine Zeile je Eintrag, getrennt mit „ – “ bzw. „: “. */
function tm_firma_pairs( $id, $k, $sep ) {
	$out = array();
	foreach ( preg_split( '/[\r\n]+/', (string) tm_firma_get( $id, $k ) ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$parts = preg_split( $sep, $line, 2 );
		$out[] = array( trim( $parts[0] ), isset( $parts[1] ) ? trim( $parts[1] ) : '' );
	}
	return $out;
}

add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['tm_action'] ) ) { // phpcs:ignore
		return;
	}
	$a = sanitize_key( wp_unslash( $_POST['tm_action'] ) ); // phpcs:ignore
	if ( 'firma_save' === $a ) {
		tm_do_firma_save();
	} elseif ( 'review_save' === $a ) {
		tm_do_review_save();
	}
}, 8 );

function tm_do_firma_save() {
	tm_check_nonce( 'firma_save' );
	$uid  = get_current_user_id();
	$back = tm_url( 'konto', 'firmenprofil' );
	if ( ! $uid ) {
		tm_redirect( tm_url( 'konto' ), 'error' );
	}
	$name  = tm_post( 'name' );
	$about = tm_post( 'about', 'textarea' );
	if ( mb_strlen( $name ) < 2 || mb_strlen( $about ) < 30 || empty( $_POST['ok'] ) ) { // phpcs:ignore
		set_transient( 'tm_form_' . $uid, array( 'errors' => array( 'Bitte Firmenname, eine Beschreibung mit mindestens 30 Zeichen und die Bestätigung angeben.' ), 'data' => wp_unslash( $_POST ) ), 300 ); // phpcs:ignore
		tm_redirect( $back );
	}
	$f   = tm_user_firma( $uid );
	$arr = array(
		'post_type'    => 'tm_firma',
		'post_title'   => $name,
		'post_content' => $about,
		'post_status'  => current_user_can( 'edit_others_posts' ) ? 'publish' : 'pending',
		'post_author'  => $uid,
		'comment_status' => 'open',
	);
	if ( $f ) {
		$arr['ID'] = $f->ID;
		$id        = wp_update_post( $arr, true );
	} else {
		$id = wp_insert_post( $arr, true );
	}
	if ( is_wp_error( $id ) ) {
		tm_redirect( $back, 'error' );
	}
	$cats = array_keys( tm_areas()['dienstleister']['cats'] );
	$cat  = tm_post( 'cat' );
	update_post_meta( $id, '_tm_cat', in_array( $cat, $cats, true ) ? $cat : $cats[0] );
	foreach ( array( 'plz', 'place', 'tel', 'tags', 'website' ) as $k ) {
		update_post_meta( $id, '_tm_' . $k, 'website' === $k ? tm_post( $k, 'url' ) : tm_post( $k ) );
	}
	update_post_meta( $id, '_tm_services', tm_post( 'services', 'textarea' ) );
	update_post_meta( $id, '_tm_hours', tm_post( 'hours', 'textarea' ) );

	if ( ! empty( $_FILES['photo']['name'] ) && UPLOAD_ERR_OK === $_FILES['photo']['error'] && $_FILES['photo']['size'] <= 8 * MB_IN_BYTES ) { // phpcs:ignore
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$check = wp_check_filetype_and_ext( $_FILES['photo']['tmp_name'], $_FILES['photo']['name'] ); // phpcs:ignore
		if ( in_array( $check['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			$aid = media_handle_upload( 'photo', $id );
			if ( ! is_wp_error( $aid ) ) {
				$old = get_post_thumbnail_id( $id );
				set_post_thumbnail( $id, $aid );
				if ( $old ) {
					wp_delete_attachment( $old, true );
				}
			}
		}
	}
	if ( ! empty( $_POST['remove_photo'] ) ) { // phpcs:ignore
		$old = get_post_thumbnail_id( $id );
		delete_post_thumbnail( $id );
		if ( $old ) {
			wp_delete_attachment( $old, true );
		}
	}
	if ( 'pending' === get_post_status( $id ) ) {
		tm_mail( tm_admin_email(), 'Firmenprofil zur Prüfung: ' . $name, 'Prüfen: ' . admin_url( 'post.php?action=edit&post=' . $id ) );
	}
	delete_transient( 'tm_form_' . $uid );
	tm_redirect( $back, 'firma_saved' );
}

/* ---------------------------------------------------------------- Bewertungen */

function tm_reviews( $firma_id ) {
	return get_comments( array( 'post_id' => $firma_id, 'type' => 'tm_review', 'status' => 'approve', 'orderby' => 'comment_date_gmt', 'order' => 'DESC' ) );
}

/** [Durchschnitt, Anzahl] */
function tm_rating( $firma_id ) {
	$r = tm_reviews( $firma_id );
	if ( ! $r ) {
		return array( 0, 0 );
	}
	$sum = 0;
	foreach ( $r as $c ) {
		$sum += (int) get_comment_meta( $c->comment_ID, 'tm_stars', true );
	}
	return array( round( $sum / count( $r ), 1 ), count( $r ) );
}

function tm_do_review_save() {
	tm_check_nonce( 'review_save' );
	$uid   = get_current_user_id();
	$id    = tm_post( 'firma_id', 'int' );
	$stars = max( 1, min( 5, tm_post( 'stars', 'int' ) ) );
	$back  = get_permalink( $id );
	if ( ! $uid || 'tm_firma' !== get_post_type( $id ) || (int) get_post_field( 'post_author', $id ) === $uid ) {
		tm_redirect( $back ? $back : home_url( '/' ), 'error' );
	}
	$mine = get_comments( array( 'post_id' => $id, 'user_id' => $uid, 'type' => 'tm_review', 'number' => 1 ) );
	$u    = wp_get_current_user();
	$data = array(
		'comment_post_ID'      => $id,
		'comment_content'      => mb_substr( tm_post( 'text', 'textarea' ), 0, 800 ),
		'comment_type'         => 'tm_review',
		'user_id'              => $uid,
		'comment_author'       => $u->display_name,
		'comment_author_email' => $u->user_email,
		'comment_approved'     => 1,
	);
	if ( $mine ) {
		$data['comment_ID'] = $mine[0]->comment_ID;
		wp_update_comment( $data );
		$cid = $mine[0]->comment_ID;
	} else {
		$cid = wp_insert_comment( $data );
	}
	update_comment_meta( $cid, 'tm_stars', $stars );
	tm_redirect( $back, 'review_saved' );
}

/** Bewertungen nicht als normale Kommentare (z. B. im Kommentar-Feed) ausgeben. */
add_filter( 'comments_clauses', function ( $c, $q ) {
	if ( empty( $q->query_vars['type'] ) && ! is_admin() ) {
		$c['where'] .= " AND comment_type != 'tm_review'";
	}
	return $c;
}, 10, 2 );
