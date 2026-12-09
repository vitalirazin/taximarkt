<?php
/**
 * Postfach: Nachrichten zwischen Mitgliedern zu einer Anzeige oder einem Firmenprofil.
 * Gäste können Anbieter per Formular anschreiben; das geht als E-Mail an den Anbieter
 * (dessen Adresse bleibt verborgen, Antwort geht direkt an den Gast).
 */

defined( 'ABSPATH' ) || exit;

function tm_msg_table() {
	global $wpdb;
	return $wpdb->prefix . 'tm_messages';
}

add_action( 'tm_core_upgraded', 'tm_msg_install' );
function tm_msg_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = tm_msg_table();
	dbDelta( "CREATE TABLE {$t} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		thread varchar(64) NOT NULL,
		ref_id bigint(20) unsigned NOT NULL DEFAULT 0,
		sender bigint(20) unsigned NOT NULL,
		recipient bigint(20) unsigned NOT NULL,
		body text NOT NULL,
		created datetime NOT NULL,
		read_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY thread (thread),
		KEY recipient (recipient, read_at),
		KEY sender (sender)
	) {$wpdb->get_charset_collate()};" );
}

function tm_msg_send( $thread, $ref_id, $from, $to, $body ) {
	global $wpdb;
	$body = trim( mb_substr( $body, 0, 4000 ) );
	if ( ! $body || ! $from || ! $to || $from === $to ) {
		return false;
	}
	$ok = $wpdb->insert( tm_msg_table(), array(
		'thread'    => $thread,
		'ref_id'    => $ref_id,
		'sender'    => $from,
		'recipient' => $to,
		'body'      => $body,
		'created'   => current_time( 'mysql', true ),
	), array( '%s', '%d', '%d', '%d', '%s', '%s' ) );
	if ( $ok && 'no' !== get_user_meta( $to, 'tm_mail_messages', true ) ) {
		$u    = get_userdata( $to );
		$from_u = get_userdata( $from );
		if ( $u ) {
			tm_mail( $u->user_email, 'Neue Nachricht: ' . tm_thread_title( $thread, $ref_id ), ( $from_u ? $from_u->display_name : 'Ein Mitglied' ) . " hat Ihnen geschrieben:\n\n" . $body . "\n\nAntworten im Postfach: " . tm_url( 'konto', 'nachrichten' ) . '?thread=' . rawurlencode( $thread ) );
		}
	}
	return (bool) $ok;
}

function tm_thread_title( $thread, $ref_id ) {
	return $ref_id ? get_the_title( $ref_id ) : 'Nachricht';
}

/** Unterhaltungen eines Benutzers (neueste zuerst). */
function tm_threads( $uid ) {
	global $wpdb;
	$t    = tm_msg_table();
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT m.* FROM {$t} m
		 INNER JOIN (SELECT thread, MAX(id) AS mid FROM {$t} WHERE sender = %d OR recipient = %d GROUP BY thread) x ON x.mid = m.id
		 ORDER BY m.id DESC LIMIT 200",
		$uid,
		$uid
	) );
	$unread = $wpdb->get_results( $wpdb->prepare( "SELECT thread, COUNT(*) n FROM {$t} WHERE recipient = %d AND read_at IS NULL GROUP BY thread", $uid ), OBJECT_K );
	foreach ( $rows as $r ) {
		$r->partner = (int) ( (int) $r->sender === $uid ? $r->recipient : $r->sender );
		$r->unread  = isset( $unread[ $r->thread ] ) ? (int) $unread[ $r->thread ]->n : 0;
	}
	return $rows;
}

function tm_thread_messages( $thread, $uid ) {
	global $wpdb;
	$t = tm_msg_table();
	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE thread = %s AND (sender = %d OR recipient = %d) ORDER BY id ASC LIMIT 500", $thread, $uid, $uid ) );
}

function tm_thread_mark_read( $thread, $uid ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . tm_msg_table() . ' SET read_at = %s WHERE thread = %s AND recipient = %d AND read_at IS NULL', current_time( 'mysql', true ), $thread, $uid ) );
}

function tm_unread_count( $uid = 0 ) {
	global $wpdb;
	$uid = $uid ? $uid : get_current_user_id();
	if ( ! $uid ) {
		return 0;
	}
	$c = wp_cache_get( 'tm_unread_' . $uid, 'tm' );
	if ( false === $c ) {
		$c = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . tm_msg_table() . ' WHERE recipient = %d AND read_at IS NULL', $uid ) );
		wp_cache_set( 'tm_unread_' . $uid, $c, 'tm', 60 );
	}
	return $c;
}

add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['tm_action'] ) ) { // phpcs:ignore
		return;
	}
	$a = sanitize_key( wp_unslash( $_POST['tm_action'] ) ); // phpcs:ignore
	if ( 'contact_seller' === $a ) {
		tm_do_contact_seller();
	} elseif ( 'msg_reply' === $a ) {
		tm_do_msg_reply();
	}
}, 7 );

/** Nachricht an Anbieter einer Anzeige oder an ein Firmenprofil. */
function tm_do_contact_seller() {
	$ref  = tm_post( 'ref_id', 'int' );
	$post = get_post( $ref );
	$back = tm_back_url( $post ? get_permalink( $post ) : home_url( '/' ) );
	if ( ! $post || ! in_array( $post->post_type, array( TM_PT, 'tm_firma' ), true ) || 'publish' !== $post->post_status ) {
		tm_redirect( $back, 'error' );
	}
	$to   = (int) $post->post_author;
	$text = tm_post( 'text', 'textarea' );
	if ( mb_strlen( $text ) < 5 ) {
		tm_redirect( $back, 'error' );
	}
	$prefix = TM_PT === $post->post_type ? 'l' : 'f';

	if ( is_user_logged_in() ) {
		if ( ! isset( $_POST['_tmnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_tmnonce'] ) ), 'tm_contact_seller' ) ) { // phpcs:ignore
			tm_redirect( $back, 'error' );
		}
		$me = get_current_user_id();
		$ok = tm_msg_send( $prefix . $ref . '-' . $me, $ref, $me, $to, $text );
		tm_redirect( $back, $ok ? 'msg_sent' : 'error' );
	}

	// Gast: E-Mail an Anbieter
	if ( ! tm_guest_form_ok( 'contact', 6 ) ) {
		tm_redirect( $back, 'spam' );
	}
	$name  = tm_post( 'name' );
	$email = tm_post( 'email', 'email' );
	$phone = tm_post( 'phone' );
	if ( ! $name || ! is_email( $email ) ) {
		tm_redirect( $back, 'error' );
	}
	$u = get_userdata( $to );
	if ( ! $u ) {
		tm_redirect( $back, 'error' );
	}
	tm_mail(
		$u->user_email,
		'Anfrage zu „' . $post->post_title . '“',
		"Guten Tag,\n\nSie haben eine Anfrage zu Ihrer Anzeige erhalten:\n" . get_permalink( $post ) . "\n\nVon: {$name}\nE-Mail: {$email}" . ( $phone ? "\nTelefon: {$phone}" : '' ) . "\n\n{$text}\n\nAntworten Sie direkt auf diese E-Mail.",
		$email
	);
	tm_redirect( $back, 'msg_sent' );
}

function tm_do_msg_reply() {
	tm_check_nonce( 'msg_reply' );
	$me     = get_current_user_id();
	$thread = preg_replace( '/[^a-z0-9\-]/', '', tm_post( 'thread' ) );
	$back   = add_query_arg( 'thread', $thread, tm_url( 'konto', 'nachrichten' ) );
	$msgs   = $me ? tm_thread_messages( $thread, $me ) : array();
	if ( ! $msgs ) {
		tm_redirect( $back, 'error' );
	}
	$first   = $msgs[0];
	$partner = (int) ( (int) $first->sender === $me ? $first->recipient : $first->sender );
	$ok      = tm_msg_send( $thread, (int) $first->ref_id, $me, $partner, tm_post( 'text', 'textarea' ) );
	tm_redirect( $back, $ok ? 'msg_sent' : 'error' );
}

/** Beim Löschen eines Kontos dessen Nachrichten entfernen (DSGVO). */
add_action( 'delete_user', function ( $uid ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . tm_msg_table() . ' WHERE sender = %d OR recipient = %d', $uid, $uid ) );
} );
