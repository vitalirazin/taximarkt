<?php
/**
 * Anzeigen verlängern per Mail, ohne Login.
 *
 * - Täglicher Lauf (Cron „tm_daily“ aus dem Core-Plugin, hier mit Priorität 5, also vor dem Core-Plugin):
 *   1. Abgelaufene Anzeigen beenden (Status „abgelaufen“, nichts wird gelöscht) und Mail
 *      „Ihre Anzeige ist abgelaufen“ mit Verlängern-Button. Das Core-Plugin findet danach
 *      keine fälligen Anzeigen mehr und schickt seine alte Mail nicht.
 *   2. Erinnerung TM_VL_VORHER Tage vor Ablauf mit demselben Button (einmal je Laufzeit).
 * - Der Button ist ein Einmal-Link je Anzeige (Zufallsschlüssel, nur als Hash gespeichert,
 *   gilt TM_VL_LINK_TAGE Tage, nach Nutzung ungültig). Der Link öffnet nur eine Seite mit einem
 *   Bestätigungs-Button (POST): Mail-Scanner, die Links automatisch öffnen, verlängern nichts.
 * - Staging (/franklin): keine Ablauf- und Erinnerungsmails, nur Testmails aus dem Backend.
 * - Gespeichert wird nur Technisches in Optionen (Hash, Ablaufzeit, Anzeigen-ID), keine Personendaten.
 * - Backend: Kleinanzeigen → Verlängerung (anstehende Abläufe, Protokoll, Testmails an mich).
 */

defined( 'ABSPATH' ) || exit;

const TM_VL_VORHER    = 3;  // Erinnerung so viele Tage vor Ablauf
const TM_VL_LINK_TAGE = 14; // so lange gilt ein Verlängern-Link
const TM_VL_FROM      = 'info@taximarkt-deutschland.de';

function tm_vl_staging() {
	return false !== strpos( home_url( '/' ), '/franklin' );
}

/* ------------------------------------------------------------ Einmal-Links */

/** Neuer Link für eine Anzeige. Bis zu 3 gültige Links je Anzeige (z. B. Erinnerung + Testmail). */
function tm_vl_link( $id ) {
	$id  = (int) $id;
	$tok = wp_generate_password( 32, false, false );
	$all = (array) get_option( 'tm_vl_tokens', array() );
	foreach ( $all as $k => $list ) {
		$all[ $k ] = array_values( array_filter( (array) $list, function ( $x ) {
			return ! empty( $x['bis'] ) && $x['bis'] > time();
		} ) );
		if ( ! $all[ $k ] ) {
			unset( $all[ $k ] );
		}
	}
	$list       = isset( $all[ $id ] ) ? $all[ $id ] : array();
	$list[]     = array( 'h' => wp_hash( $tok ), 'bis' => time() + TM_VL_LINK_TAGE * DAY_IN_SECONDS );
	$all[ $id ] = array_slice( $list, -3 );
	update_option( 'tm_vl_tokens', $all, false );
	return add_query_arg( 'tm_vl', $id . '.' . $tok, home_url( '/' ) );
}

/** Prüft einen Link. Rückgabe: [ id, 'ok' | 'ungueltig' | 'abgelaufen' | 'gesperrt' ]. */
function tm_vl_pruefen( $t ) {
	$parts = explode( '.', (string) $t, 2 );
	$id    = (int) $parts[0];
	$tok   = isset( $parts[1] ) ? $parts[1] : '';
	$all   = (array) get_option( 'tm_vl_tokens', array() );
	if ( ! $id || ! $tok || empty( $all[ $id ] ) || TM_PT !== get_post_type( $id ) ) {
		return array( 0, 'ungueltig' );
	}
	$treffer = null;
	foreach ( (array) $all[ $id ] as $x ) {
		if ( hash_equals( (string) $x['h'], wp_hash( $tok ) ) ) {
			$treffer = $x;
		}
	}
	if ( ! $treffer ) {
		return array( 0, 'ungueltig' );
	}
	if ( $treffer['bis'] < time() ) {
		return array( $id, 'abgelaufen' );
	}
	$st = get_post_status( $id );
	if ( ( 'publish' !== $st && TM_EXPIRED !== $st ) || ( defined( 'TM_MOD_LOCK' ) && get_post_meta( $id, TM_MOD_LOCK, true ) ) ) {
		return array( $id, 'gesperrt' ); // in Prüfung, nicht freigegeben oder vom Betreiber offline genommen
	}
	return array( $id, 'ok' );
}

/** Verlängert um TM_DAYS Tage ab dem späteren von heute und bisherigem Ende. Alle Links der Anzeige werden ungültig. */
function tm_vl_verlaengern( $id ) {
	$exp = tm_get( $id, 'expiry' );
	$neu = max( time(), $exp ? (int) strtotime( $exp ) : 0 ) + TM_DAYS * DAY_IN_SECONDS;
	tm_set( $id, 'expiry', gmdate( 'Y-m-d H:i:s', $neu ) );
	$all = (array) get_option( 'tm_vl_tokens', array() );
	unset( $all[ (int) $id ] );
	update_option( 'tm_vl_tokens', $all, false );
	if ( TM_EXPIRED === get_post_status( $id ) ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) ); // Cache wird über den Statuswechsel erneuert
	} elseif ( function_exists( 'tm_cache_queue' ) && function_exists( 'tm_cache_listing_urls' ) ) {
		tm_cache_queue( tm_cache_listing_urls( $id ) );
	}
	tm_vl_log( $id, 'verlängert per Mail-Link' );
	return $neu;
}

function tm_vl_log( $id, $was ) {
	$log   = (array) get_option( 'tm_vl_log', array() );
	$log[] = array( 't' => time(), 'id' => (int) $id, 'was' => $was );
	update_option( 'tm_vl_log', array_slice( $log, -200 ), false );
}

function tm_vl_datum( $gmt ) {
	return $gmt ? wp_date( 'd.m.Y', (int) strtotime( $gmt ) ) : '';
}

/* ------------------------------------------------------------ Seite hinter dem Link */

function tm_vl_seite( $title, $text, $button = '', $t = '', $links = array() ) {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'pre_get_document_title', function () use ( $title ) {
		return $title;
	} );
	status_header( 200 );
	get_header();
	echo '<div class="wrap" style="padding-top:20px"><article class="mt24 box" style="max-width:620px"><h1 class="page-title" style="font-size:26px">' . esc_html( $title ) . '</h1><p class="sec mt8">' . esc_html( $text ) . '</p>';
	if ( $button ) {
		echo '<form method="post" class="mt24"><input type="hidden" name="t" value="' . esc_attr( $t ) . '"><input type="hidden" name="tm_vl_klick" value="1"><button class="btn pri">' . esc_html( $button ) . '</button></form>';
	}
	$links[] = array( home_url( '/' ), 'Zur Startseite' );
	echo '<p class="mt24" style="display:flex;gap:18px;flex-wrap:wrap">';
	foreach ( $links as $l ) {
		echo '<a href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a>';
	}
	echo '</p></article></div>';
	get_footer();
	exit;
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['tm_vl'] ) ) { // phpcs:ignore
		return;
	}
	$t = sanitize_text_field( wp_unslash( $_POST['t'] ?? $_GET['tm_vl'] ) ); // phpcs:ignore
	list( $id, $s ) = tm_vl_pruefen( $t );
	$konto = array( tm_url( 'konto' ), 'Zu „Mein Konto“' );
	if ( 'ungueltig' === $s ) {
		tm_vl_seite( 'Link nicht mehr gültig', 'Dieser Link ist ungültig oder wurde schon benutzt. Ihre Anzeigen können Sie jederzeit unter „Mein Konto“ verlängern.', '', '', array( $konto ) );
	}
	$titel = get_the_title( $id );
	if ( 'abgelaufen' === $s ) {
		tm_vl_seite( 'Link abgelaufen', 'Der Link zum Verlängern von „' . $titel . '“ ist abgelaufen. Unter „Mein Konto“ können Sie die Anzeige weiterhin mit einem Klick verlängern.', '', '', array( $konto ) );
	}
	if ( 'gesperrt' === $s ) {
		tm_vl_seite( 'Verlängern gerade nicht möglich', 'Die Anzeige „' . $titel . '“ ist gerade in Prüfung oder nicht freigegeben und lässt sich deshalb nicht per Link verlängern. Den Stand sehen Sie unter „Mein Konto“. Bei Fragen antworten Sie einfach auf unsere E-Mail.', '', '', array( $konto ) );
	}
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && ! empty( $_POST['tm_vl_klick'] ) ) { // phpcs:ignore
		$neu = tm_vl_verlaengern( $id );
		tm_vl_seite( 'Anzeige verlängert', 'Vielen Dank! Ihre Anzeige „' . $titel . '“ ist online und läuft jetzt bis zum ' . wp_date( 'd.m.Y', $neu ) . '.', '', '', array( array( get_permalink( $id ), 'Anzeige ansehen' ), $konto ) );
	}
	$exp = tm_get( $id, 'expiry' );
	$neu = max( time(), $exp ? (int) strtotime( $exp ) : 0 ) + TM_DAYS * DAY_IN_SECONDS;
	$jetzt = TM_EXPIRED === get_post_status( $id ) ? 'ist am ' . tm_vl_datum( $exp ) . ' abgelaufen' : 'läuft bis zum ' . tm_vl_datum( $exp );
	tm_vl_seite( 'Anzeige verlängern', 'Ihre Anzeige „' . $titel . '“ ' . $jetzt . '. Mit einem Klick verlängern Sie sie um ' . TM_DAYS . ' Tage, bis zum ' . wp_date( 'd.m.Y', $neu ) . '.', 'Jetzt um ' . TM_DAYS . ' Tage verlängern', $t );
}, 5 );

/* ------------------------------------------------------------ Mails */

/**
 * Mail mit Verlängern-Button. $typ: 'erinnerung' | 'abgelaufen'.
 * $an: abweichender Empfänger (Testmail aus dem Backend).
 */
function tm_vl_mail( $id, $typ, $an = '' ) {
	$p = get_post( $id );
	$u = $p ? get_userdata( $p->post_author ) : null;
	if ( ! $p || ( ! $u && ! $an ) ) {
		return false;
	}
	$an    = $an ? $an : $u->user_email;
	$hallo = ( $u && function_exists( 'tm_mod_hello' ) ) ? tm_mod_hello( $u->ID ) : 'Guten Tag,';
	$link  = tm_vl_link( $id );
	$exp   = tm_get( $id, 'expiry' );
	$datum = tm_vl_datum( $exp );
	$titel = $p->post_title;

	if ( 'erinnerung' === $typ ) {
		$heute = new DateTime( 'today', wp_timezone() );
		$ende  = ( new DateTime( '@' . (int) strtotime( $exp ) ) )->setTimezone( wp_timezone() )->setTime( 0, 0 );
		$n     = (int) $heute->diff( $ende )->format( '%r%a' );
		$wann  = $n > 1 ? 'in ' . $n . ' Tagen' : ( 1 === $n ? 'morgen' : 'heute' );
		$betr  = 'Ihre Anzeige läuft ' . $wann . ' ab';
		$kopf  = 'Ihre Anzeige läuft ' . $wann . ' ab';
		$satz  = 'Ihre Anzeige „' . $titel . '“ läuft am ' . $datum . ' ab. Danach ist sie nicht mehr sichtbar.';
		$satz2 = 'Mit einem Klick verlängern Sie sie um ' . TM_DAYS . ' Tage, ab dem bisherigen Ende. Sie müssen sich dafür nicht anmelden.';
	} else {
		$betr  = 'Ihre Anzeige ist abgelaufen';
		$kopf  = 'Ihre Anzeige ist abgelaufen';
		$satz  = 'Ihre Anzeige „' . $titel . '“ ist am ' . $datum . ' abgelaufen und nicht mehr sichtbar. Sie bleibt gespeichert und wird nicht gelöscht.';
		$satz2 = 'Mit einem Klick ist sie wieder online, für ' . TM_DAYS . ' Tage. Sie müssen sich dafür nicht anmelden.';
	}
	$knopf = 'Jetzt um ' . TM_DAYS . ' Tage verlängern';
	$klein = 'Der Button öffnet eine Seite, auf der Sie die Verlängerung bestätigen. Der Link gilt ' . TM_VL_LINK_TAGE . ' Tage und nur einmal. Sie können Ihre Anzeigen auch jederzeit unter „Mein Konto“ verlängern: ' . tm_url( 'konto' );
	$gruss = 'Freundliche Grüße' . "\n" . 'Ihr Team von Taximarkt Deutschland';
	$fuss  = 'Taximarkt Deutschland · ' . TM_VL_FROM . ' · ' . home_url( '/' );

	$e    = 'esc_html';
	$html = '<!DOCTYPE html><html lang="de"><body style="margin:0;padding:16px;background:#f4f4f5;font:15px/1.55 Arial,sans-serif;color:#1f1f1f">'
		. '<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;border:1px solid #e5e7eb">'
		. '<div style="background:#F5B800;padding:14px 22px;font:bold 18px Arial,sans-serif;letter-spacing:.5px">TAXIMARKT <span style="font-weight:normal;font-size:14px">Deutschland</span></div>'
		. '<div style="padding:22px">'
		. '<h1 style="font-size:21px;margin:0 0 14px">' . $e( $kopf ) . '</h1>'
		. '<p style="margin:0 0 12px">' . $e( $hallo ) . '</p>'
		. '<p style="margin:0 0 12px">' . $e( $satz ) . '</p>'
		. '<p style="margin:0 0 20px">' . $e( $satz2 ) . '</p>'
		. '<p style="margin:0 0 22px"><a href="' . esc_url( $link ) . '" style="display:inline-block;background:#1F1F1F;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:8px">' . $e( $knopf ) . '</a></p>'
		. '<p style="margin:0 0 16px;font-size:13px;color:#6b7280">' . $e( $klein ) . '</p>'
		. '<p style="margin:0">' . nl2br( $e( $gruss ) ) . '</p>'
		. '</div>'
		. '<div style="padding:12px 22px;background:#fafafa;border-top:1px solid #eee;font-size:12px;color:#6b7280">' . $e( $fuss ) . '</div>'
		. '</div></body></html>';
	$text = $hallo . "\n\n" . $satz . "\n\n" . $satz2 . "\n\n" . $knopf . ":\n" . $link . "\n\n" . $klein . "\n\n" . $gruss . "\n\n--\n" . $fuss;

	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: Taximarkt Deutschland <' . TM_VL_FROM . '>',
		'Reply-To: ' . TM_VL_FROM,
	);
	$alt = function ( $m ) use ( $text ) {
		$m->AltBody = $text; // phpcs:ignore
	};
	add_action( 'phpmailer_init', $alt );
	$ok = wp_mail( $an, '[Taximarkt] ' . $betr, $html, $headers );
	remove_action( 'phpmailer_init', $alt );
	return $ok;
}

/* ------------------------------------------------------------ Täglicher Lauf */

function tm_vl_meta_ohne_never() {
	return array(
		'relation' => 'OR',
		array( 'key' => tm_meta_key( 'never' ), 'compare' => 'NOT EXISTS' ),
		array( 'key' => tm_meta_key( 'never' ), 'value' => array( '', '0', 'no' ), 'compare' => 'IN' ),
	);
}

function tm_vl_ids( $von, $bis ) {
	$q = array(
		array( 'key' => tm_meta_key( 'expiry' ), 'value' => gmdate( 'Y-m-d H:i:s', $bis ), 'compare' => '<', 'type' => 'DATETIME' ),
	);
	if ( null !== $von ) {
		$q[] = array( 'key' => tm_meta_key( 'expiry' ), 'value' => gmdate( 'Y-m-d H:i:s', $von ), 'compare' => '>=', 'type' => 'DATETIME' );
	}
	$q[] = tm_vl_meta_ohne_never();
	return get_posts( array(
		'post_type'      => TM_PT,
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'meta_query'     => array_merge( array( 'relation' => 'AND' ), $q ), // phpcs:ignore
	) );
}

/** Anzeigen, die jetzt eine Erinnerung bekommen: Ende spätestens am Tag „heute + TM_VL_VORHER“ (Ortszeit). */
function tm_vl_erinnern_ids() {
	$grenze = ( new DateTime( 'today', wp_timezone() ) )->modify( '+' . ( TM_VL_VORHER + 1 ) . ' days' )->getTimestamp();
	$done   = (array) get_option( 'tm_vl_erinnert', array() );
	return array_values( array_filter( tm_vl_ids( time(), $grenze ), function ( $id ) use ( $done ) {
		return ! isset( $done[ $id ] ) || $done[ $id ] !== tm_get( $id, 'expiry' );
	} ) );
}

/**
 * Mail aus dem täglichen Lauf. Rückgabe 'ok' | 'fehler' | 'staging' (Staging: keine Mail;
 * zum Testen lässt sich dort ein Fehlschlag für eine Anzeige vortäuschen).
 */
function tm_vl_senden( $id, $typ ) {
	if ( tm_vl_staging() ) {
		return (int) ( $GLOBALS['tm_vl_sim_fehler'] ?? 0 ) === (int) $id ? 'fehler' : 'staging';
	}
	return tm_vl_mail( $id, $typ ) ? 'ok' : 'fehler';
}

/** Fehlgeschlagene Erinnerungen [ id => Ablaufdatum ]; sie werden bei jedem Lauf erneut versucht. */
function tm_vl_fehler() {
	tm_vl_umstellen();
	return (array) get_option( 'tm_vl_fehler', array() );
}

/**
 * Einmalig: Erinnerungen, die vor dieser Korrektur fehlschlugen, galten als erledigt.
 * Jetzt: wieder offen und als fehlgeschlagen markiert (anhand des Protokolls).
 */
function tm_vl_umstellen() {
	if ( get_option( 'tm_vl_v2' ) ) {
		return;
	}
	$done   = (array) get_option( 'tm_vl_erinnert', array() );
	$fehler = (array) get_option( 'tm_vl_fehler', array() );
	$letzte = array();
	foreach ( (array) get_option( 'tm_vl_log', array() ) as $l ) {
		if ( 0 === strpos( $l['was'], 'Erinnerung' ) ) {
			$letzte[ $l['id'] ] = $l['was'];
		}
	}
	foreach ( $letzte as $id => $was ) {
		if ( 'Erinnerung fehlgeschlagen' === $was && isset( $done[ $id ] ) ) {
			$fehler[ $id ] = $done[ $id ];
			unset( $done[ $id ] );
		}
	}
	update_option( 'tm_vl_erinnert', $done, false );
	update_option( 'tm_vl_fehler', $fehler, false );
	update_option( 'tm_vl_v2', 1, false );
}

function tm_vl_taeglich() {
	// 1. Abgelaufene beenden (nicht löschen) und informieren.
	foreach ( tm_vl_ids( null, time() ) as $id ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => TM_EXPIRED ) );
		$r = tm_vl_senden( $id, 'abgelaufen' );
		tm_vl_log( $id, 'abgelaufen' . ( 'ok' === $r ? ', Mail gesendet' : ( 'fehler' === $r ? ', Mail fehlgeschlagen' : ', keine Mail (Staging)' ) ) );
	}

	// 2. Erinnerung vor Ablauf: einmal je Laufzeit; fehlgeschlagene bei jedem Lauf erneut, bis zum Ablauf.
	$aktuell = function ( $liste ) { // Einträge abgelaufener Laufzeiten entfernen
		return array_filter( (array) $liste, function ( $v ) {
			return strtotime( $v ) >= time();
		} );
	};
	$fehler  = $aktuell( tm_vl_fehler() );
	$done    = $aktuell( get_option( 'tm_vl_erinnert', array() ) );
	foreach ( tm_vl_erinnern_ids() as $id ) {
		$exp   = tm_get( $id, 'expiry' );
		$nochm = isset( $fehler[ $id ] ) && $fehler[ $id ] === $exp;
		$r     = tm_vl_senden( $id, 'erinnerung' );
		if ( 'fehler' === $r ) {
			$fehler[ $id ] = $exp; // nicht als erledigt merken → nächster Lauf versucht es erneut
			tm_vl_log( $id, 'Erinnerung fehlgeschlagen' . ( $nochm ? ' (erneuter Versuch)' : '' ) . ', nächster Versuch beim nächsten Lauf' );
			continue;
		}
		unset( $fehler[ $id ] );
		$done[ $id ] = $exp;
		tm_vl_log( $id, 'ok' === $r ? 'Erinnerung gesendet' . ( $nochm ? ' (erneuter Versuch)' : '' ) : 'Erinnerung: keine Mail (Staging)' );
	}
	update_option( 'tm_vl_erinnert', $done, false );
	update_option( 'tm_vl_fehler', $fehler, false );
}
add_action( 'tm_daily', 'tm_vl_taeglich', 5 );

/* ------------------------------------------------------------ Backend */

function tm_vl_admin_url( $msg = '' ) {
	return add_query_arg( array_filter( array( 'post_type' => TM_PT, 'page' => 'tm-verlaengerung', 'tm_msg' => $msg ) ), admin_url( 'edit.php' ) );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=' . TM_PT, 'Verlängerung', 'Verlängerung', 'manage_options', 'tm-verlaengerung', 'tm_vl_admin_page' );
} );

add_action( 'admin_post_tm_vl_test', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	check_admin_referer( 'tm_vl_test' );
	$id  = (int) ( $_POST['id'] ?? 0 ); // phpcs:ignore
	$typ = 'abgelaufen' === ( $_POST['typ'] ?? '' ) ? 'abgelaufen' : 'erinnerung'; // phpcs:ignore
	$ok  = TM_PT === get_post_type( $id ) && tm_vl_mail( $id, $typ, wp_get_current_user()->user_email );
	if ( $ok ) {
		tm_vl_log( $id, 'Testmail ' . $typ . ' an Admin' );
	}
	wp_safe_redirect( tm_vl_admin_url( $ok ? 'test_ok' : 'test_fehler' ) );
	exit;
} );

/** Nur Staging: täglichen Lauf von Hand starten (dort ohne Mails). */
add_action( 'admin_post_tm_vl_lauf', function () {
	if ( ! current_user_can( 'manage_options' ) || ! tm_vl_staging() ) {
		wp_die( 'Nur auf Staging.' );
	}
	check_admin_referer( 'tm_vl_lauf' );
	$GLOBALS['tm_vl_sim_fehler'] = (int) ( $_POST['sim_fehler'] ?? 0 ); // phpcs:ignore -- Test: Fehlschlag für diese Anzeige vortäuschen
	tm_vl_taeglich();
	wp_safe_redirect( tm_vl_admin_url( 'lauf_ok' ) );
	exit;
} );

function tm_vl_admin_page() {
	$msg = sanitize_key( $_GET['tm_msg'] ?? '' ); // phpcs:ignore
	echo '<div class="wrap"><h1>Verlängerung</h1>';
	if ( 'lauf_ok' === $msg ) {
		echo '<div class="notice notice-success"><p>Täglicher Lauf ausgeführt (Staging: ohne Mails). Ergebnis im Protokoll.</p></div>';
	}
	if ( 'test_ok' === $msg ) {
		echo '<div class="notice notice-success"><p>Testmail an ' . esc_html( wp_get_current_user()->user_email ) . ' gesendet. Der Link darin funktioniert wirklich: ein Klick auf „Bestätigen“ verlängert die Anzeige.</p></div>';
	} elseif ( 'test_fehler' === $msg ) {
		echo '<div class="notice notice-error"><p>Testmail konnte nicht gesendet werden.</p></div>';
	}
	echo '<p>Erinnerung ' . (int) TM_VL_VORHER . ' Tage vor Ablauf und Mail nach Ablauf, beide mit Button „Jetzt um ' . (int) TM_DAYS . ' Tage verlängern“ (Einmal-Link, ' . (int) TM_VL_LINK_TAGE . ' Tage gültig, Bestätigung per Klick). Täglicher Lauf mit dem Cron „tm_daily“';
	$next = wp_next_scheduled( 'tm_daily' );
	echo $next ? ', nächster Lauf ' . esc_html( wp_date( 'd.m.Y H:i', $next ) ) : '';
	echo '.</p>';
	if ( tm_vl_staging() ) {
		echo '<div class="notice notice-warning inline"><p><strong>Staging:</strong> Ablauf- und Erinnerungsmails werden nicht verschickt, nur Testmails von dieser Seite.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0 0 10px"><input type="hidden" name="action" value="tm_vl_lauf">';
		wp_nonce_field( 'tm_vl_lauf' );
		echo '<label>Fehlschlag vortäuschen für Anzeige-ID <input type="number" name="sim_fehler" style="width:90px"></label> ';
		echo '<button class="button">Täglichen Lauf jetzt ausführen (ohne Mails)</button></form></div>';
	}

	$ids = get_posts( array(
		'post_type'      => TM_PT,
		'post_status'    => array( 'publish', TM_EXPIRED ),
		'posts_per_page' => 100,
		'fields'         => 'ids',
		'meta_key'       => tm_meta_key( 'expiry' ), // phpcs:ignore
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
	) );
	$fehler = tm_vl_fehler();
	$done   = (array) get_option( 'tm_vl_erinnert', array() );
	echo '<h2>Anzeigen (aktiv und abgelaufen)</h2><table class="widefat striped"><thead><tr><th>Anzeige</th><th>Status</th><th>Läuft bis</th><th>Erinnerung</th><th>Testmail an mich</th></tr></thead><tbody>';
	foreach ( $ids as $id ) {
		$exp = tm_get( $id, 'expiry' );
		$st  = get_post_status( $id );
		echo '<tr><td><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a> <span style="color:#888">#' . (int) $id . '</span></td>';
		$unb = function_exists( 'tm_unb' ) && tm_unb( $id );
		echo '<td>' . ( 'publish' === $st ? 'aktiv' : 'abgelaufen' ) . '</td><td>' . ( $unb ? '<strong>∞</strong> unbegrenzt' : esc_html( tm_vl_datum( $exp ) ) ) . '</td>';
		if ( $unb ) {
			$e = '– (unbegrenzt)';
		} elseif ( isset( $fehler[ $id ] ) && $fehler[ $id ] === $exp ) {
			$e = '<strong style="color:#b32d2e">fehlgeschlagen</strong><br><small>nächster Versuch beim nächsten Lauf</small>';
		} elseif ( isset( $done[ $id ] ) && $done[ $id ] === $exp ) {
			$e = 'gesendet';
		} else {
			$e = '–';
		}
		echo '<td>' . $e . '</td><td>'; // phpcs:ignore
		foreach ( array( 'erinnerung' => 'Erinnerung', 'abgelaufen' => 'Ablauf' ) as $k => $l ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"><input type="hidden" name="action" value="tm_vl_test"><input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="typ" value="' . esc_attr( $k ) . '">';
			wp_nonce_field( 'tm_vl_test' );
			echo '<button class="button button-small">' . esc_html( $l ) . '</button></form> ';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';

	echo '<h2>Protokoll</h2><table class="widefat striped"><thead><tr><th>Zeit</th><th>Anzeige</th><th>Vorgang</th></tr></thead><tbody>';
	$log = array_reverse( (array) get_option( 'tm_vl_log', array() ) );
	if ( ! $log ) {
		echo '<tr><td colspan="3">Noch keine Einträge.</td></tr>';
	}
	foreach ( array_slice( $log, 0, 50 ) as $l ) {
		echo '<tr><td>' . esc_html( wp_date( 'd.m.Y H:i', $l['t'] ) ) . '</td><td>' . esc_html( get_the_title( $l['id'] ) ) . ' #' . (int) $l['id'] . '</td><td>' . esc_html( $l['was'] ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}
