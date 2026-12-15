<?php
/**
 * Anzeigen im Frontend: aufgeben, bearbeiten, beenden, verlängern, löschen.
 * Moderation (Prüfung vor Veröffentlichung), Laufzeit und Ablauf.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['tm_action'] ) ) { // phpcs:ignore
		return;
	}
	$a = sanitize_key( wp_unslash( $_POST['tm_action'] ) ); // phpcs:ignore
	if ( 'listing_save' === $a ) {
		tm_do_listing_save();
	} elseif ( in_array( $a, array( 'listing_end', 'listing_renew', 'listing_delete' ), true ) ) {
		tm_do_listing_state( $a );
	}
}, 6 );

/** Darf der aktuelle Benutzer diese Anzeige bearbeiten? */
function tm_user_owns( $post_id, $uid = 0 ) {
	$uid = $uid ? $uid : get_current_user_id();
	return $uid && $post_id && TM_PT === get_post_type( $post_id ) && ( (int) get_post_field( 'post_author', $post_id ) === $uid || user_can( $uid, 'edit_others_posts' ) );
}

function tm_user_listing_count( $uid ) {
	$q = new WP_Query( array(
		'post_type'      => TM_PT,
		'author'         => $uid,
		'post_status'    => array( 'publish', 'pending', 'draft', TM_EXPIRED ),
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );
	return (int) $q->found_posts;
}

function tm_do_listing_save() {
	tm_check_nonce( 'listing_save' );
	$uid = get_current_user_id();
	if ( ! $uid ) {
		tm_redirect( tm_url( 'konto' ), 'error' );
	}
	$id     = tm_post( 'listing_id', 'int' );
	$is_new = ! $id;
	if ( ! $is_new && ! tm_user_owns( $id ) ) {
		tm_redirect( tm_url( 'konto' ), 'error' );
	}
	if ( $is_new && ! current_user_can( 'edit_others_posts' ) && tm_user_listing_count( $uid ) >= TM_MAX_ADS ) {
		tm_redirect( tm_url( 'konto' ), 'listing_limit' );
	}

	$title = tm_post( 'title' );
	$desc  = tm_post( 'desc', 'textarea' );
	$cat   = tm_post( 'cat', 'int' );
	$loc   = tm_post( 'loc', 'int' );
	$back  = add_query_arg( $id ? array( 'bearbeiten' => $id ) : array(), tm_url( 'aufgeben' ) );

	$err = array();
	if ( mb_strlen( $title ) < 10 ) {
		$err[] = 'Bitte geben Sie einen Titel mit mindestens 10 Zeichen ein.';
	}
	if ( mb_strlen( $desc ) < 30 ) {
		$err[] = 'Bitte beschreiben Sie Ihr Angebot mit mindestens 30 Zeichen.';
	}
	if ( ! $cat || ! term_exists( $cat, TM_TAX_CAT ) ) {
		$err[] = 'Bitte wählen Sie eine Kategorie.';
	}
	if ( ! $loc && ! tm_post( 'address' ) ) {
		$err[] = 'Bitte geben Sie einen Ort an.';
	}
	if ( $is_new && empty( $_POST['agb'] ) ) { // phpcs:ignore
		$err[] = 'Bitte akzeptieren Sie die Nutzungsbedingungen.';
	}
	if ( $err ) {
		set_transient( 'tm_form_' . $uid, array( 'errors' => $err, 'data' => wp_unslash( $_POST ) ), 300 ); // phpcs:ignore
		tm_redirect( $back );
	}

	// Betreiber veröffentlicht direkt; alle anderen Anzeigen prüft die automatische Moderation
	// (moderation.php) nach dem Speichern. Bis dahin bleibt der bisherige Status, neue Anzeigen „In Prüfung“.
	$admin  = current_user_can( 'edit_others_posts' );
	$status = $admin ? ( $is_new ? 'publish' : get_post_status( $id ) ) : ( $is_new ? 'pending' : get_post_status( $id ) );
	$msg    = $is_new ? 'listing_saved' : 'listing_updated';

	$old_top_wish = $is_new ? '' : tm_get( $id, 'top_wish' );
	$postarr      = array(
		'post_type'    => TM_PT,
		'post_title'   => $title,
		'post_content' => $desc,
		'post_status'  => $status,
	);
	if ( $is_new ) {
		$postarr['post_author'] = $uid;
		$id                     = wp_insert_post( $postarr, true );
	} else {
		$postarr['ID'] = $id;
		$id            = wp_update_post( $postarr, true );
	}
	if ( is_wp_error( $id ) ) {
		tm_redirect( $back, 'error' );
	}

	wp_set_object_terms( $id, array( $cat ), TM_TAX_CAT );
	wp_set_object_terms( $id, $loc ? array( $loc ) : array(), TM_TAX_LOC );

	$pt = tm_post( 'price_type' );
	tm_set( $id, 'price', tm_post( 'price', 'num' ) );
	tm_set( $id, 'price_type', isset( tm_price_types()[ $pt ] ) ? $pt : 'fixed' );
	tm_set( $id, 'zipcode', preg_replace( '/\D/', '', tm_post( 'zipcode' ) ) );
	tm_set( $id, 'address', tm_post( 'address' ) );
	tm_set( $id, 'phone', tm_post( 'phone' ) );
	tm_set( $id, 'seller', 'gewerblich' === tm_post( 'seller' ) ? 'gewerblich' : 'privat' );
	tm_set( $id, 'seller_name', tm_post( 'seller_name' ) );
	tm_set( $id, 'top_wish', 'top' === tm_post( 'pack' ) ? 1 : '' );

	$typ = tm_listing_typ( $id ); // Unterkategorien erben den Typ der Hauptkategorie
	tm_set( $id, 'ad_type', in_array( $typ, array( 'gesuch', 'jobgesuch' ), true ) ? 'buy' : ( 'job' === $typ ? 'job' : 'sell' ) );
	$fields = array(
		'fahrzeug'  => array( 'ez', 'km', 'antrieb', 'getriebe', 'leistung', 'sitze', 'farbe', 'hu', 'equip' ),
		'gesuch'    => array( 'antrieb', 'sitze', 'genehm' ),
		'betrieb'   => array( 'genehm', 'behoerde', 'fahrzeuge' ),
		'job'       => array( 'arbeitszeit', 'schicht', 'lohn', 'vorauss' ),
		'jobgesuch' => array( 'arbeitszeit', 'schicht' ),
	);
	foreach ( isset( $fields[ $typ ] ) ? $fields[ $typ ] : array() as $f ) {
		$v = in_array( $f, array( 'equip', 'vorauss' ), true ) ? tm_post( 'f_' . $f, 'textarea' ) : tm_post( 'f_' . $f );
		if ( 'km' === $f ) {
			$v = tm_post( 'f_km', 'num' );
		}
		tm_set( $id, $f, $v );
	}

	tm_handle_listing_images( $id );
	update_post_meta( $id, '_tm_img_ok', empty( $_POST['img_ok'] ) ? '' : 1 ); // phpcs:ignore -- Bestätigung „keine Konzessions-Angebote auf Bildern“

	delete_transient( 'tm_form_' . $uid );

	// Top-Anzeige angefragt: das ist eine Kaufanfrage, keine Moderation – Betreiber sofort informieren.
	if ( 'top' === tm_post( 'pack' ) && ( $is_new || ! $old_top_wish ) && ! $admin ) {
		tm_mail( tm_admin_email(), 'Top-Anzeige angefragt: ' . $title, "Ein Anbieter möchte seine Anzeige als Top-Anzeige buchen.\n\n" . $title . "\n" . admin_url( 'post.php?action=edit&post=' . $id ) );
	}

	if ( $admin || ! function_exists( 'tm_mod_run' ) ) {
		tm_redirect( tm_url( 'konto' ), $msg );
	}
	$ampel = tm_mod_run( $id, $is_new ? 'neu' : 'bearbeitet' );
	if ( 'gelb' === $ampel ) {
		tm_redirect( add_query_arg( 'bearbeiten', $id, tm_url( 'aufgeben' ) ), 'listing_returned' );
	}
	tm_redirect( tm_url( 'konto' ), array( 'gruen' => 'listing_online', 'email' => 'listing_wait_email', 'rot' => 'listing_rejected', 'warten' => 'listing_review' )[ $ampel ] ?? $msg );
}

/** Bilder hochladen, entfernen, Reihenfolge (erstes Bild = Titelbild). */
function tm_handle_listing_images( $id ) {
	$keep = tm_listing_images( $id );
	$rm   = isset( $_POST['remove_img'] ) ? array_map( 'intval', (array) $_POST['remove_img'] ) : array(); // phpcs:ignore
	foreach ( $rm as $aid ) {
		if ( in_array( $aid, $keep, true ) && (int) get_post_field( 'post_parent', $aid ) === (int) $id ) {
			wp_delete_attachment( $aid, true );
		}
	}
	$keep = array_values( array_diff( $keep, $rm ) );

	if ( ! empty( $_FILES['images']['name'][0] ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$files = $_FILES['images']; // phpcs:ignore
		$n     = count( $files['name'] );
		for ( $i = 0; $i < $n && count( $keep ) < TM_MAX_IMGS; $i++ ) {
			if ( UPLOAD_ERR_OK !== $files['error'][ $i ] || $files['size'][ $i ] > 8 * MB_IN_BYTES ) {
				continue;
			}
			$check = wp_check_filetype_and_ext( $files['tmp_name'][ $i ], $files['name'][ $i ] );
			if ( ! in_array( $check['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
				continue;
			}
			$file = array(
				'name'     => sanitize_file_name( $files['name'][ $i ] ),
				'type'     => $check['type'],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => 0,
				'size'     => $files['size'][ $i ],
			);
			$aid = media_handle_sideload( $file, $id, get_the_title( $id ) );
			if ( ! is_wp_error( $aid ) ) {
				wp_update_post( array( 'ID' => $aid, 'menu_order' => count( $keep ) ) );
				$keep[] = (int) $aid;
			}
		}
	}
	$main = tm_post( 'main_img', 'int' );
	if ( $main && in_array( $main, $keep, true ) ) {
		set_post_thumbnail( $id, $main );
	} elseif ( $keep ) {
		if ( ! in_array( (int) get_post_thumbnail_id( $id ), $keep, true ) ) {
			set_post_thumbnail( $id, $keep[0] );
		}
	} else {
		delete_post_thumbnail( $id );
	}
}

function tm_delete_listing_media( $id ) {
	foreach ( get_posts( array( 'post_type' => 'attachment', 'post_parent' => $id, 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $aid ) {
		wp_delete_attachment( $aid, true );
	}
}

function tm_do_listing_state( $action ) {
	tm_check_nonce( $action );
	$id = tm_post( 'listing_id', 'int' );
	if ( ! tm_user_owns( $id ) ) {
		tm_redirect( tm_url( 'konto' ), 'error' );
	}
	switch ( $action ) {
		case 'listing_end':
			wp_update_post( array( 'ID' => $id, 'post_status' => TM_EXPIRED ) );
			tm_redirect( tm_url( 'konto' ), 'listing_ended' );
			break;
		case 'listing_renew':
			$approved = get_post_meta( $id, '_tm_approved', true ) || 'publish' === get_post_status( $id );
			tm_set( $id, 'expiry', gmdate( 'Y-m-d H:i:s', time() + TM_DAYS * DAY_IN_SECONDS ) );
			wp_update_post( array( 'ID' => $id, 'post_status' => $approved ? 'publish' : 'pending' ) );
			tm_redirect( tm_url( 'konto' ), $approved ? 'listing_renewed' : 'listing_saved' );
			break;
		case 'listing_delete':
			tm_delete_listing_media( $id );
			wp_delete_post( $id, true );
			tm_redirect( tm_url( 'konto' ), 'listing_deleted' );
			break;
	}
}

/** Freigabe durch den Betreiber: Laufzeit setzen und Anbieter informieren. */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( TM_PT !== $post->post_type || 'publish' !== $new || 'publish' === $old ) {
		return;
	}
	$exp = tm_get( $post->ID, 'expiry' );
	if ( ! tm_get( $post->ID, 'never' ) && ( ! $exp || strtotime( $exp ) < time() ) ) {
		tm_set( $post->ID, 'expiry', gmdate( 'Y-m-d H:i:s', time() + TM_DAYS * DAY_IN_SECONDS ) );
	}
	update_post_meta( $post->ID, '_tm_approved', 1 );
	delete_post_meta( $post->ID, tm_meta_key( 'reject' ) );
	if ( 'pending' === $old && empty( $GLOBALS['tm_mod_running'] ) ) { // automatische Freigabe schickt ihre eigene Mail
		$u = get_userdata( $post->post_author );
		if ( $u && (int) $u->ID !== get_current_user_id() ) {
			tm_mail( $u->user_email, 'Ihre Anzeige ist online', "Guten Tag,\n\nIhre Anzeige „" . $post->post_title . "“ wurde geprüft und ist jetzt online:\n" . get_permalink( $post ) . "\n\nSie läuft " . TM_DAYS . ' Tage und lässt sich unter „Mein Konto“ verlängern.' );
		}
	}
	wp_cache_delete( 'tm_cat_counts', 'tm' );
}, 10, 3 );

/** Täglich: abgelaufene Anzeigen beenden und Anbieter informieren. */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'tm_daily' ) ) {
		wp_schedule_event( strtotime( 'tomorrow 04:00' ), 'daily', 'tm_daily' );
	}
} );

add_action( 'tm_daily', function () {
	$ids = get_posts( array(
		'post_type'      => TM_PT,
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'meta_query'     => array(
			'relation' => 'AND',
			array( 'key' => tm_meta_key( 'expiry' ), 'value' => gmdate( 'Y-m-d H:i:s' ), 'compare' => '<', 'type' => 'DATETIME' ),
			array(
				'relation' => 'OR',
				array( 'key' => tm_meta_key( 'never' ), 'compare' => 'NOT EXISTS' ),
				array( 'key' => tm_meta_key( 'never' ), 'value' => array( '', '0', 'no' ), 'compare' => 'IN' ),
			),
		),
	) );
	foreach ( $ids as $id ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => TM_EXPIRED ) );
		$u = get_userdata( (int) get_post_field( 'post_author', $id ) );
		if ( $u ) {
			tm_mail( $u->user_email, 'Ihre Anzeige ist abgelaufen', "Guten Tag,\n\nIhre Anzeige „" . get_the_title( $id ) . "“ ist abgelaufen. Unter „Mein Konto“ können Sie sie mit einem Klick um " . TM_DAYS . " Tage verlängern:\n" . tm_url( 'konto' ) );
		}
	}
} );

/**
 * Einmalig nach dem Umstieg: Anzeigen ohne Titelbild bekommen das erste angehängte Bild
 * (schnellere Listen, Filter „Nur mit Foto“).
 */
add_action( 'tm_core_upgraded', function () {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT p.ID, (SELECT a.ID FROM {$wpdb->posts} a WHERE a.post_parent = p.ID AND a.post_type = 'attachment' AND a.post_mime_type LIKE 'image/%%' ORDER BY a.menu_order, a.ID LIMIT 1) AS img
		 FROM {$wpdb->posts} p
		 LEFT JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_thumbnail_id'
		 WHERE p.post_type = %s AND t.meta_id IS NULL",
		TM_PT
	) );
	foreach ( $rows as $r ) {
		if ( $r->img ) {
			set_post_thumbnail( (int) $r->ID, (int) $r->img );
		}
	}
} );

/** Aufrufe zählen (per REST-Beacon, funktioniert auch mit Seiten-Cache). */
function tm_count_view( $id ) {
	if ( TM_PT !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return 0;
	}
	$n = (int) tm_get( $id, 'views', 0 ) + 1;
	update_post_meta( $id, tm_meta_key( 'views' ), $n );
	return $n;
}
