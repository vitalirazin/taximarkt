<?php
/**
 * Taxi-Briefing (Newsletter). Ergänzt die Anmeldung aus dem Core-Plugin (inc/forms.php):
 * - Einwilligungstext, Version und Seite werden beim Abonnenten gespeichert (Nachweis).
 * - Bot-Schutz: Honeypot, Mindest-Ausfüllzeit (nur mit JavaScript), höchstens eine Bestätigungs-Mail
 *   je Adresse und Tag, Obergrenze je Stunde.
 * - Bestätigen und Abmelden nur per Klick auf einen Button: Mail-Scanner öffnen Links automatisch.
 * - Feste Abmeldelinks je Abonnent (ändern sich beim Export nicht), List-Unsubscribe-Header (One-Click).
 * - Freitag früh: Briefing aus den News der Woche und neuen Top-Anzeigen zusammenstellen,
 *   Vorschau nur an TM_BRIEFING_VORSCHAU. Versand an Abonnenten erst nach Klick auf „Senden“ im Backend.
 *   Ohne News in der Woche: keine Vorschau, kein Versand.
 * Auf Staging (/franklin) gehen alle Mails nur an die Admin-Adresse (Filter im Core-Plugin).
 */

defined( 'ABSPATH' ) || exit;

const TM_NL_CONSENT         = 'Ich möchte den Newsletter erhalten und habe die Datenschutzerklärung gelesen. Abmeldung jederzeit.';
const TM_NL_CONSENT_VERSION = '2026-12-23';
const TM_NL_MIN_SECONDS     = 3;   // Mindest-Ausfüllzeit
const TM_NL_MAILS_PER_HOUR  = 20;  // Bestätigungs-Mails je Stunde insgesamt
const TM_BRIEFING_VORSCHAU  = 'taximarkthh@gmail.com';
const TM_BRIEFING_FROM      = 'info@taximarkt-deutschland.de';
const TM_BRIEFING_AB        = '2027-01-08'; // frühester echter Versand (Ortszeit); Staging ausgenommen
const TM_BRIEFING_BATCH     = 20;

function tm_nl_is_staging() {
	return false !== strpos( home_url( '/' ), '/franklin' );
}

/** Einwilligungstext mit Link (für das Formular). */
function tm_nl_consent_html() {
	return str_replace( 'Datenschutzerklärung', '<a href="' . esc_url( tm_url( 'datenschutz' ) ) . '">Datenschutzerklärung</a>', esc_html( TM_NL_CONSENT ) );
}

/* ------------------------------------------------------------ Anmeldung: Schutz und Nachweis */

/** Antwort an Bots: dieselbe Meldung wie bei Erfolg, aber nichts speichern, keine Mail. */
function tm_nl_fake_ok() {
	tm_redirect( tm_back_url(), 'nl_pending' );
}

/** Läuft vor dem Formular-Handler im Core-Plugin (Priorität 10). */
add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'newsletter' !== ( $_POST['tm_action'] ?? '' ) ) { // phpcs:ignore
		return;
	}
	if ( ! empty( $_POST['tm_website'] ) ) { // phpcs:ignore -- Honeypot
		tm_nl_fake_ok();
	}
	// Ausfüllzeit misst das Skript im Browser (ohne JavaScript kein Wert → abgelehnt).
	$dauer = isset( $_POST['tm_d'] ) ? (int) $_POST['tm_d'] : -1; // phpcs:ignore
	if ( $dauer < TM_NL_MIN_SECONDS ) {
		tm_nl_fake_ok();
	}
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ); // phpcs:ignore
	if ( ! is_email( $email ) || empty( $_POST['consent'] ) ) { // phpcs:ignore
		return; // Fehlermeldung kommt vom Core-Plugin
	}
	// Höchstens eine Bestätigungs-Mail je Adresse und Tag.
	$s = function_exists( 'tm_newsletter_find' ) ? tm_newsletter_find( $email ) : null;
	if ( $s && 'pending' === $s->post_status ) {
		$req = strtotime( (string) get_post_meta( $s->ID, '_tm_requested', true ) );
		if ( $req && ( current_time( 'timestamp' ) - $req ) < DAY_IN_SECONDS ) {
			tm_nl_fake_ok();
		}
	}
	// Obergrenze je Stunde (bremst Anmelde-Wellen mit fremden Adressen).
	$key = 'tm_nl_mails_' . gmdate( 'YmdH' );
	$n   = (int) get_transient( $key );
	if ( $n >= TM_NL_MAILS_PER_HOUR ) {
		tm_nl_fake_ok();
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS + 60 );
	$GLOBALS['tm_nl_signup'] = true;
}, 4 );

/** Nachweis: Einwilligungstext beim Abonnenten speichern, sobald das Core-Plugin die Anmeldung schreibt. */
function tm_nl_store_consent( $meta_id, $post_id, $key ) {
	if ( '_tm_requested' !== $key || empty( $GLOBALS['tm_nl_signup'] ) || 'tm_subscriber' !== get_post_type( $post_id ) ) {
		return;
	}
	$quelle = wp_parse_url( tm_back_url(), PHP_URL_PATH );
	update_post_meta( $post_id, '_tm_consent_text', TM_NL_CONSENT );
	update_post_meta( $post_id, '_tm_consent_version', TM_NL_CONSENT_VERSION );
	update_post_meta( $post_id, '_tm_consent_quelle', $quelle ? $quelle : '/' );
	update_post_meta( $post_id, '_tm_consent_zeit', current_time( 'mysql' ) );
}
add_action( 'added_post_meta', 'tm_nl_store_consent', 10, 3 );
add_action( 'updated_post_meta', 'tm_nl_store_consent', 10, 3 );

/* ------------------------------------------------------------ Bestätigen und Abmelden per Button */

/** Prüft den Bestätigungslink aus der Mail (gleiches Verfahren wie im Core-Plugin). */
function tm_nl_confirm_id( $t ) {
	$parts = explode( '.', (string) $t, 2 );
	$id    = (int) $parts[0];
	$tok   = isset( $parts[1] ) ? $parts[1] : '';
	if ( ! $id || 'tm_subscriber' !== get_post_type( $id ) || ! $tok || ! hash_equals( (string) get_post_meta( $id, '_tm_token', true ), wp_hash( $tok ) ) ) {
		return 0;
	}
	return $id;
}

/** Fester Abmelde-Schlüssel je Abonnent (ändert sich nie, nichts gespeichert). */
function tm_nl_unsub_key( $id ) {
	return substr( hash_hmac( 'sha256', 'tm_nl_abmelden|' . (int) $id, wp_salt( 'auth' ) ), 0, 32 );
}

function tm_nl_unsub_url( $id ) {
	return add_query_arg( array( 'tm_nl' => 'abmelden', 't' => (int) $id . '.' . tm_nl_unsub_key( $id ) ), home_url( '/' ) );
}

function tm_nl_unsub_id( $t ) {
	$parts = explode( '.', (string) $t, 2 );
	$id    = (int) $parts[0];
	if ( ! $id || ! isset( $parts[1] ) || ! hash_equals( tm_nl_unsub_key( $id ), $parts[1] ) ) {
		return 0;
	}
	return 'tm_subscriber' === get_post_type( $id ) ? $id : -1; // -1: schon abgemeldet
}

/** Kleine Seite mit einem Button (nicht gecacht, nicht indexiert). */
function tm_nl_button_page( $title, $text, $button, $t ) {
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
		echo '<form method="post" class="mt24"><input type="hidden" name="t" value="' . esc_attr( $t ) . '"><input type="hidden" name="tm_nl_klick" value="1"><button class="btn pri">' . esc_html( $button ) . '</button></form>';
	}
	echo '<p class="mt24"><a href="' . esc_url( home_url( '/' ) ) . '">Zur Startseite</a></p></article></div>';
	get_footer();
	exit;
}

/** Läuft vor der Link-Verarbeitung im Core-Plugin (Priorität 10). */
add_action( 'template_redirect', function () {
	$a = isset( $_GET['tm_nl'] ) ? sanitize_key( $_GET['tm_nl'] ) : ''; // phpcs:ignore
	if ( 'confirm' !== $a && 'abmelden' !== $a ) {
		return;
	}
	$post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	$t    = sanitize_text_field( wp_unslash( $_POST['t'] ?? $_GET['t'] ?? '' ) ); // phpcs:ignore

	if ( 'confirm' === $a ) {
		$id = tm_nl_confirm_id( $t );
		if ( ! $id ) {
			return; // Core-Plugin zeigt den Fehler
		}
		if ( 'publish' === get_post_status( $id ) ) {
			tm_redirect( home_url( '/' ), 'nl_confirmed' );
		}
		if ( $post && ! empty( $_POST['tm_nl_klick'] ) ) { // phpcs:ignore
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			update_post_meta( $id, '_tm_confirmed', current_time( 'mysql' ) );
			update_post_meta( $id, '_tm_confirm_art', 'button' );
			tm_redirect( home_url( '/' ), 'nl_confirmed' );
		}
		tm_nl_button_page( 'Anmeldung bestätigen', 'Bitte bestätigen Sie mit einem Klick, dass Sie das Taxi-Briefing von Taximarkt Deutschland per E-Mail erhalten möchten. Abmeldung jederzeit.', 'Anmeldung bestätigen', $t );
	}

	// Abmelden
	$id = tm_nl_unsub_id( $t );
	if ( -1 === $id ) {
		tm_nl_button_page( 'Abgemeldet', 'Diese Adresse ist nicht mehr für das Taxi-Briefing angemeldet.', '', '' );
	}
	if ( ! $id ) {
		tm_redirect( home_url( '/' ), 'error' );
	}
	$one_click = $post && 'One-Click' === ( $_POST['List-Unsubscribe'] ?? '' ); // phpcs:ignore -- RFC 8058
	if ( $one_click || ( $post && ! empty( $_POST['tm_nl_klick'] ) ) ) { // phpcs:ignore
		wp_delete_post( $id, true );
		if ( $one_click ) {
			status_header( 200 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 'abgemeldet';
			exit;
		}
		tm_redirect( home_url( '/' ), 'nl_removed' );
	}
	tm_nl_button_page( 'Vom Taxi-Briefing abmelden', 'Mit einem Klick melden Sie diese Adresse vom Taxi-Briefing ab. Ihre Adresse wird dabei gelöscht.', 'Jetzt abmelden', $t );
}, 5 );

/* ------------------------------------------------------------ Empfänger und Export */

/** Empfänger: bestätigt per Button und mit gespeichertem Einwilligungstext. */
function tm_briefing_recipients() {
	return get_posts( array(
		'post_type'      => 'tm_subscriber',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array(
			array( 'key' => '_tm_confirm_art', 'value' => 'button' ),
			array( 'key' => '_tm_consent_text', 'compare' => 'EXISTS' ),
		),
	) );
}

/** CSV-Export mit festen Abmeldelinks und Einwilligungsnachweis (ersetzt den Export im Core-Plugin). */
add_action( 'admin_post_tm_nl_csv', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'tm_nl_csv' ) ) {
		wp_die( 'Keine Berechtigung' );
	}
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=taxi-briefing-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'email', 'rolle', 'angemeldet', 'bestaetigt', 'bestaetigt_per', 'einwilligung', 'einwilligung_version', 'quelle', 'abmelden' ), ';' );
	foreach ( get_posts( array( 'post_type' => 'tm_subscriber', 'post_status' => 'publish', 'posts_per_page' => -1 ) ) as $s ) {
		$m = function ( $k ) use ( $s ) {
			return (string) get_post_meta( $s->ID, $k, true );
		};
		fputcsv( $out, array( $s->post_title, $m( '_tm_rolle' ), $m( '_tm_requested' ), $m( '_tm_confirmed' ), $m( '_tm_confirm_art' ) ? $m( '_tm_confirm_art' ) : 'Link (alt)', $m( '_tm_consent_text' ), $m( '_tm_consent_version' ), $m( '_tm_consent_quelle' ), tm_nl_unsub_url( $s->ID ) ), ';' );
	}
	fclose( $out ); // phpcs:ignore
	exit;
}, 1 );

/* ------------------------------------------------------------ Briefing zusammenstellen */

/** Nächster Freitag 06:00 Ortszeit (als Zeitstempel). */
function tm_briefing_next_run() {
	$tz  = wp_timezone();
	$now = new DateTimeImmutable( 'now', $tz );
	$run = $now->setTime( 6, 0 );
	if ( 5 !== (int) $now->format( 'N' ) || $now >= $run ) {
		$run = $now->modify( 'next friday' )->setTime( 6, 0 );
	}
	return $run->getTimestamp();
}

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'tm_briefing_build' ) ) {
		wp_schedule_single_event( tm_briefing_next_run(), 'tm_briefing_build' );
	}
} );

add_action( 'tm_briefing_build', function () {
	tm_briefing_build();
} );

function tm_briefing_get() {
	return (array) get_option( 'tm_briefing', array() );
}

function tm_briefing_save( $b ) {
	update_option( 'tm_briefing', $b, false );
}

/** Inhalte der letzten 7 Tage. */
function tm_briefing_inhalte() {
	$seit  = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );
	$news  = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 8,
		'no_found_rows'  => true,
		'date_query'     => array( array( 'after' => $seit, 'column' => 'post_date_gmt' ) ),
	) );
	$tops  = array();
	$cands = get_posts( array(
		'post_type'      => TM_PT,
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'no_found_rows'  => true,
		'meta_query'     => array(
			'relation' => 'OR',
			array( 'key' => tm_meta_key( 'top' ), 'value' => '1' ),
			array( 'key' => tm_meta_key( 'featured' ), 'value' => '1' ),
		),
	) );
	foreach ( $cands as $p ) {
		$u     = function_exists( 'tm_top_until' ) ? tm_top_until( $p->ID ) : '';
		$start = $u ? strtotime( $u . ' UTC' ) - TM_TOP_DAYS * DAY_IN_SECONDS : 0;
		if ( $p->post_date_gmt >= $seit || ( $start && $start >= time() - 7 * DAY_IN_SECONDS ) ) {
			$tops[] = $p;
		}
		if ( count( $tops ) >= 6 ) {
			break;
		}
	}
	return array( $news, $tops );
}

/** Briefing bauen und Vorschau senden. Ohne News: nichts (eine ältere Vorschau verfällt). */
function tm_briefing_build() {
	$b = tm_briefing_get();
	if ( isset( $b['status'] ) && 'versand' === $b['status'] ) {
		return 'Versand läuft noch';
	}
	list( $news, $tops ) = tm_briefing_inhalte();
	$heute = wp_date( 'Y-m-d' );
	if ( ! $news ) {
		if ( isset( $b['status'] ) && 'vorschau' === $b['status'] ) {
			$b['status'] = 'verfallen';
			tm_briefing_save( $b );
		}
		update_option( 'tm_briefing_check', array( 'zeit' => time(), 'ergebnis' => 'keine News in den letzten 7 Tagen' ), false );
		return 'keine News';
	}
	$kw      = (int) wp_date( 'W' );
	$betreff = 'Taxi-Briefing KW ' . $kw . ': ' . $news[0]->post_title;
	list( $html, $text ) = tm_briefing_render( $news, $tops, $betreff );
	$b = array(
		'id'       => $heute,
		'erstellt' => time(),
		'betreff'  => $betreff,
		'html'     => $html,
		'text'     => $text,
		'news'     => count( $news ),
		'tops'     => count( $tops ),
		'status'   => 'vorschau',
		'queue'    => array(),
		'gesendet' => 0,
		'fehler'   => 0,
	);
	tm_briefing_save( $b );
	update_option( 'tm_briefing_check', array( 'zeit' => time(), 'ergebnis' => 'Vorschau erstellt' ), false );
	tm_briefing_send_preview( $b );
	return 'Vorschau gesendet';
}

function tm_briefing_link( $url ) {
	return esc_url( $url );
}

/** HTML und Text des Briefings. {{ABMELDEN}} wird je Empfänger ersetzt. */
function tm_briefing_render( $news, $tops, $betreff ) {
	$a   = 'color:#111;text-decoration:underline';
	$h2  = 'font:700 18px/1.3 Arial,sans-serif;margin:28px 0 8px;color:#111';
	$h   = '<div style="background:#111;color:#fff;padding:18px 20px;border-radius:8px 8px 0 0"><div style="font:700 13px Arial,sans-serif;letter-spacing:.08em;color:#facc15">TAXIMARKT DEUTSCHLAND</div><div style="font:700 22px/1.3 Arial,sans-serif;margin-top:4px">Taxi-Briefing</div><div style="font:13px Arial,sans-serif;color:#d4d4d8;margin-top:2px">' . esc_html( wp_date( 'l, j. F Y' ) ) . '</div></div>';
	$h  .= '<div style="background:#fff;padding:8px 20px 20px;border-radius:0 0 8px 8px">';
	$h  .= '<p style="margin:16px 0 0">Guten Tag,<br>hier ist der Überblick der Woche aus dem Taxigewerbe.</p>';
	$t   = "Taxi-Briefing – " . wp_date( 'j. F Y' ) . "\n\nGuten Tag,\nhier ist der Überblick der Woche aus dem Taxigewerbe.\n";

	$h .= '<h2 style="' . $h2 . '">News der Woche</h2>';
	$t .= "\nNEWS DER WOCHE\n";
	foreach ( $news as $p ) {
		$ex  = wp_trim_words( wp_strip_all_tags( $p->post_excerpt ? $p->post_excerpt : strip_shortcodes( $p->post_content ) ), 32, ' …' );
		$url = get_permalink( $p );
		$h  .= '<div style="margin:0 0 16px"><a href="' . tm_briefing_link( $url ) . '" style="' . $a . ';font-weight:700;font-size:16px">' . esc_html( $p->post_title ) . '</a><div style="color:#52525b;font-size:13px;margin-top:2px">' . esc_html( get_the_date( 'd.m.Y', $p ) ) . '</div>' . ( $ex ? '<div style="margin-top:4px">' . esc_html( $ex ) . '</div>' : '' ) . '</div>';
		$t  .= "\n" . $p->post_title . "\n" . $url . ( $ex ? "\n" . $ex : '' ) . "\n";
	}

	if ( $tops ) {
		$h .= '<h2 style="' . $h2 . '">Neue Top-Anzeigen</h2>';
		$t .= "\nNEUE TOP-ANZEIGEN\n";
		foreach ( $tops as $p ) {
			$info = trim( tm_price_label( $p->ID ) . ( tm_listing_place( $p->ID ) ? ' · ' . tm_listing_place( $p->ID ) : '' ), ' ·' );
			$url  = get_permalink( $p );
			$h   .= '<div style="margin:0 0 12px;padding:10px 12px;border:1px solid #e4e4e7;border-radius:6px"><a href="' . tm_briefing_link( $url ) . '" style="' . $a . ';font-weight:700">' . esc_html( $p->post_title ) . '</a>' . ( $info ? '<div style="color:#52525b;font-size:13px;margin-top:2px">' . esc_html( $info ) . '</div>' : '' ) . '</div>';
			$t   .= "\n" . $p->post_title . ( $info ? ' – ' . $info : '' ) . "\n" . $url . "\n";
		}
	}

	$h .= '<p style="margin:24px 0 0"><a href="' . tm_briefing_link( tm_url( 'anzeigen' ) ) . '" style="display:inline-block;background:#111;color:#fff;text-decoration:none;padding:10px 16px;border-radius:6px;font-weight:700">Alle Anzeigen ansehen</a></p>';
	$h .= '<p style="margin:12px 0 0;font-size:14px">Etwas anzubieten? <a href="' . tm_briefing_link( tm_url( 'aufgeben' ) ) . '" style="' . $a . '">Anzeige aufgeben</a> – Standard-Anzeigen sind kostenlos.</p>';
	$h .= '</div>';
	$t .= "\nAlle Anzeigen: " . tm_url( 'anzeigen' ) . "\nAnzeige aufgeben (Standard kostenlos): " . tm_url( 'aufgeben' ) . "\n";

	// Fuß mit Abmeldung und Impressum-Angaben
	$imp = array(
		'Vitali Razin Taxenbetrieb – Betreiber von Taximarkt Deutschland',
		'Otto-Schumann-Weg 13, 21031 Hamburg',
		'Telefon 040 648 51 054 · info@taximarkt-deutschland.de',
		'USt-IdNr. DE272729943 · Verantwortlich nach § 18 Abs. 2 MStV: Vitali Razin',
	);
	$f  = '<div style="font:12px/1.5 Arial,sans-serif;color:#52525b;padding:16px 4px">';
	$f .= '<p style="margin:0 0 8px">Sie erhalten das Taxi-Briefing, weil Sie es auf taximarkt-deutschland.de abonniert und bestätigt haben. <a href="{{ABMELDEN}}" style="color:#52525b">Hier abmelden</a> (ein Klick).</p>';
	$f .= '<p style="margin:0">' . implode( '<br>', array_map( 'esc_html', $imp ) ) . '<br><a href="' . tm_briefing_link( tm_url( 'impressum' ) ) . '" style="color:#52525b">Impressum</a> · <a href="' . tm_briefing_link( tm_url( 'datenschutz' ) ) . '" style="color:#52525b">Datenschutz</a></p></div>';
	$t .= "\n--\nSie erhalten das Taxi-Briefing, weil Sie es auf taximarkt-deutschland.de abonniert und bestätigt haben.\nAbmelden: {{ABMELDEN}}\n\n" . implode( "\n", $imp ) . "\nImpressum: " . tm_url( 'impressum' ) . "\nDatenschutz: " . tm_url( 'datenschutz' ) . "\n";

	$html = '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( $betreff ) . '</title></head><body style="margin:0;padding:16px;background:#f4f4f5;font:15px/1.5 Arial,sans-serif;color:#111"><div style="max-width:600px;margin:0 auto">' . $h . $f . '</div></body></html>';
	return array( $html, $t );
}

/* ------------------------------------------------------------ Versand */

/** Eine Mail mit Text-Alternative senden. */
function tm_briefing_mail( $to, $subject, $html, $text, $extra_headers = array() ) {
	$headers = array_merge( array(
		'Content-Type: text/html; charset=UTF-8',
		'From: Taximarkt Deutschland <' . TM_BRIEFING_FROM . '>',
		'Reply-To: ' . TM_BRIEFING_FROM,
	), $extra_headers );
	$alt = function ( $m ) use ( $text ) {
		$m->AltBody = $text; // phpcs:ignore
	};
	add_action( 'phpmailer_init', $alt );
	$ok = wp_mail( $to, $subject, $html, $headers );
	remove_action( 'phpmailer_init', $alt );
	return $ok;
}

function tm_briefing_admin_url() {
	return admin_url( 'edit.php?post_type=tm_anfrage&page=tm-briefing' );
}

function tm_briefing_send_preview( $b ) {
	$n      = count( tm_briefing_recipients() );
	$ab     = tm_nl_is_staging() || wp_date( 'Y-m-d' ) >= TM_BRIEFING_AB;
	$banner = '<div style="background:#fef3c7;border:1px solid #f59e0b;border-radius:8px;padding:12px 14px;margin:0 0 16px;font:14px/1.5 Arial,sans-serif;color:#111"><strong>Vorschau – noch nicht verschickt.</strong><br>Empfänger beim Senden: ' . (int) $n . ' bestätigte Abonnenten.<br>'
		. ( $ab ? '' : 'Versand frühestens ab ' . esc_html( wp_date( 'd.m.Y', strtotime( TM_BRIEFING_AB . ' 12:00' ) ) ) . ' möglich.<br>' )
		. 'Senden im Backend: <a href="' . esc_url( tm_briefing_admin_url() ) . '">Taxi-Briefing öffnen</a> (Anmeldung nötig, dort „Senden“ klicken).</div>';
	$html = str_replace( '<div style="max-width:600px;margin:0 auto">', '<div style="max-width:600px;margin:0 auto">' . $banner, $b['html'] );
	$html = str_replace( '{{ABMELDEN}}', esc_url( home_url( '/' ) ), $html );
	$text = "VORSCHAU – noch nicht verschickt. Empfänger: {$n}. Senden im Backend: " . tm_briefing_admin_url() . "\n\n" . str_replace( '{{ABMELDEN}}', home_url( '/' ), $b['text'] );
	return tm_briefing_mail( TM_BRIEFING_VORSCHAU, '[Vorschau] ' . $b['betreff'], $html, $text );
}

/** Ob die aktuelle Vorschau jetzt gesendet werden darf (mit Grund). */
function tm_briefing_can_send( $b ) {
	if ( empty( $b['status'] ) || 'vorschau' !== $b['status'] ) {
		return 'Keine offene Vorschau.';
	}
	if ( time() - (int) $b['erstellt'] > 6 * DAY_IN_SECONDS ) {
		return 'Die Vorschau ist älter als 6 Tage.';
	}
	if ( ! tm_nl_is_staging() && wp_date( 'Y-m-d' ) < TM_BRIEFING_AB ) {
		return 'Versand frühestens ab ' . wp_date( 'd.m.Y', strtotime( TM_BRIEFING_AB . ' 12:00' ) ) . '.';
	}
	if ( ! tm_briefing_recipients() ) {
		return 'Keine Empfänger.';
	}
	return '';
}

function tm_briefing_start_send() {
	$b = tm_briefing_get();
	if ( '' !== tm_briefing_can_send( $b ) ) {
		return;
	}
	$b['status'] = 'versand';
	$b['queue']  = tm_briefing_recipients();
	$b['start']  = time();
	tm_briefing_save( $b );
	tm_briefing_batch();
}

add_action( 'tm_briefing_batch', 'tm_briefing_batch' );

function tm_briefing_batch() {
	$b = tm_briefing_get();
	if ( empty( $b['status'] ) || 'versand' !== $b['status'] ) {
		return;
	}
	$jetzt      = array_splice( $b['queue'], 0, TM_BRIEFING_BATCH );
	$b['status'] = 'versand';
	tm_briefing_save( $b ); // Warteschlange zuerst kürzen: keine doppelten Mails bei Abbruch
	foreach ( $jetzt as $id ) {
		if ( 'publish' !== get_post_status( $id ) || get_post_meta( $id, '_tm_briefing_last', true ) === $b['id'] ) {
			continue;
		}
		$email = get_the_title( $id );
		$unsub = tm_nl_unsub_url( $id );
		$ok    = is_email( $email ) && tm_briefing_mail(
			$email,
			$b['betreff'],
			str_replace( '{{ABMELDEN}}', esc_url( $unsub ), $b['html'] ),
			str_replace( '{{ABMELDEN}}', $unsub, $b['text'] ),
			array( 'List-Unsubscribe: <' . $unsub . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click' )
		);
		update_post_meta( $id, '_tm_briefing_last', $b['id'] );
		$ok ? $b['gesendet']++ : $b['fehler']++;
	}
	if ( $b['queue'] ) {
		tm_briefing_save( $b );
		wp_schedule_single_event( time() + 60, 'tm_briefing_batch' );
		return;
	}
	$b['status']      = 'gesendet';
	$b['gesendet_am'] = time();
	tm_briefing_save( $b );
	$log   = (array) get_option( 'tm_briefing_log', array() );
	$log[] = array( 'id' => $b['id'], 'betreff' => $b['betreff'], 'gesendet' => $b['gesendet'], 'fehler' => $b['fehler'], 'zeit' => $b['gesendet_am'] );
	update_option( 'tm_briefing_log', array_slice( $log, -20 ), false );
}

/* ------------------------------------------------------------ Backend: Taxi-Briefing */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=tm_anfrage', 'Taxi-Briefing', 'Taxi-Briefing', 'manage_options', 'tm-briefing', 'tm_briefing_admin_page' );
}, 20 );

add_action( 'admin_post_tm_briefing', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'tm_briefing' ) ) {
		wp_die( 'Keine Berechtigung' );
	}
	$do  = sanitize_key( $_POST['do'] ?? '' ); // phpcs:ignore
	$msg = '';
	if ( 'build' === $do ) {
		$msg = tm_briefing_build();
	} elseif ( 'preview' === $do ) {
		$b   = tm_briefing_get();
		$msg = ( ! empty( $b['html'] ) && tm_briefing_send_preview( $b ) ) ? 'Vorschau erneut gesendet' : 'Keine Vorschau vorhanden';
	} elseif ( 'send' === $do ) {
		$grund = tm_briefing_can_send( tm_briefing_get() );
		if ( '' === $grund ) {
			tm_briefing_start_send();
			$msg = 'Versand gestartet';
		} else {
			$msg = $grund;
		}
	}
	wp_safe_redirect( add_query_arg( 'tm_info', rawurlencode( $msg ), tm_briefing_admin_url() ) );
	exit;
} );

function tm_briefing_admin_page() {
	$b     = tm_briefing_get();
	$alle  = (int) wp_count_posts( 'tm_subscriber' )->publish;
	$empf  = count( tm_briefing_recipients() );
	$grund = tm_briefing_can_send( $b );
	$next  = wp_next_scheduled( 'tm_briefing_build' );
	$check = (array) get_option( 'tm_briefing_check', array() );
	$form  = function ( $do, $label, $primary = false, $disabled = false, $confirm = '' ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-right:8px"' . ( $confirm ? ' onsubmit="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>' . wp_nonce_field( 'tm_briefing', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="tm_briefing"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><button class="button' . ( $primary ? ' button-primary' : '' ) . '"' . disabled( $disabled, true, false ) . '>' . esc_html( $label ) . '</button></form>';
	};
	echo '<div class="wrap"><h1>Taxi-Briefing</h1>';
	if ( ! empty( $_GET['tm_info'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-info"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['tm_info'] ) ) ) . '</p></div>'; // phpcs:ignore
	}
	echo '<p>Freitags um 6 Uhr wird das Briefing aus den News der letzten 7 Tage und neuen Top-Anzeigen zusammengestellt. Die Vorschau geht nur an ' . esc_html( TM_BRIEFING_VORSCHAU ) . '. An die Abonnenten geht es erst, wenn Sie hier auf „Senden“ klicken. Ohne News in der Woche gibt es keine Vorschau und keinen Versand.</p>';
	echo '<table class="widefat striped" style="max-width:760px"><tbody>';
	echo '<tr><td>Empfänger beim Senden</td><td><strong>' . (int) $empf . '</strong> (bestätigt per Button, Einwilligungstext gespeichert)</td></tr>';
	echo '<tr><td>Bestätigte ohne Nachweis</td><td>' . (int) max( 0, $alle - $empf ) . ' (alte Anmeldungen, bekommen nichts)</td></tr>';
	echo '<tr><td>Nächste Zusammenstellung</td><td>' . ( $next ? esc_html( wp_date( 'D, d.m.Y H:i', $next ) ) : '–' ) . '</td></tr>';
	echo '<tr><td>Letzte Prüfung</td><td>' . ( $check ? esc_html( wp_date( 'd.m.Y H:i', $check['zeit'] ) . ' – ' . $check['ergebnis'] ) : '–' ) . '</td></tr>';
	echo '<tr><td>Frühester Versand</td><td>' . esc_html( wp_date( 'd.m.Y', strtotime( TM_BRIEFING_AB . ' 12:00' ) ) ) . ( tm_nl_is_staging() ? ' (gilt nicht auf Staging)' : '' ) . '</td></tr>';
	if ( $b ) {
		$st = array( 'vorschau' => 'Vorschau, nicht gesendet', 'versand' => 'Versand läuft', 'gesendet' => 'gesendet', 'verfallen' => 'verfallen (keine News)' );
		echo '<tr><td>Aktuelles Briefing</td><td><strong>' . esc_html( $b['betreff'] ?? '' ) . '</strong><br>erstellt ' . esc_html( wp_date( 'd.m.Y H:i', (int) ( $b['erstellt'] ?? 0 ) ) ) . ' · ' . (int) ( $b['news'] ?? 0 ) . ' News · ' . (int) ( $b['tops'] ?? 0 ) . ' Top-Anzeigen · Status: ' . esc_html( $st[ $b['status'] ?? '' ] ?? '' ) . ( ! empty( $b['gesendet_am'] ) ? ' am ' . esc_html( wp_date( 'd.m.Y H:i', $b['gesendet_am'] ) ) . ' an ' . (int) $b['gesendet'] . ( $b['fehler'] ? ', Fehler: ' . (int) $b['fehler'] : '' ) : '' ) . ( 'versand' === ( $b['status'] ?? '' ) ? ' (' . (int) $b['gesendet'] . ' gesendet, ' . count( (array) $b['queue'] ) . ' offen)' : '' ) . '</td></tr>';
	}
	$log = array_reverse( (array) get_option( 'tm_briefing_log', array() ) );
	echo '<tr><td>Zuletzt verschickt</td><td>' . ( $log ? esc_html( wp_date( 'd.m.Y H:i', $log[0]['zeit'] ) . ' – ' . $log[0]['betreff'] . ' – an ' . $log[0]['gesendet'] ) : 'noch nie' ) . '</td></tr>';
	echo '</tbody></table><p style="margin-top:16px">';
	echo $form( 'send', 'Senden an ' . $empf . ' Abonnenten', true, '' !== $grund, 'Taxi-Briefing jetzt an ' . $empf . ' Abonnenten senden?' ); // phpcs:ignore
	echo $form( 'build', 'Jetzt neu zusammenstellen und Vorschau senden' ); // phpcs:ignore
	echo $form( 'preview', 'Vorschau erneut senden', false, empty( $b['html'] ) ); // phpcs:ignore
	echo '</p>' . ( '' !== $grund ? '<p class="description">Senden nicht möglich: ' . esc_html( $grund ) . '</p>' : '' );
	if ( ! empty( $b['html'] ) ) {
		echo '<h2>Vorschau</h2><iframe title="Vorschau" style="width:100%;max-width:680px;height:900px;border:1px solid #ccd0d4;background:#fff" srcdoc="' . esc_attr( str_replace( '{{ABMELDEN}}', '#', $b['html'] ) ) . '"></iframe>';
	}
	echo '</div>';
}
