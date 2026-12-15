<?php
/**
 * Automatische Anzeigen-Moderation (ohne externe Dienste, ohne Plugin).
 *
 * Jede Anzeige wird beim Absenden und bei jeder Bearbeitung geprüft
 * (Titel, Text, Kategorie, Bild-Dateinamen, Alt-Texte):
 *
 *   GRÜN  → sofort veröffentlichen (keine Risiko-Begriffe, kein Spam, E-Mail des Kontos bestätigt).
 *           Ist die E-Mail noch nicht bestätigt: „In Prüfung“ + Bestätigungslink; nach dem Klick geht
 *           die Anzeige automatisch online.
 *   GELB  → Entwurf; nach 2 Stunden E-Mail an den Autor mit Begründung (§ 2 Abs. 3 PBefG), gefundenen
 *           Wörtern, Formulierungsvorschlag und Link „Anzeige bearbeiten“. Nach der Bearbeitung neue Prüfung.
 *   ROT   → Spam: Entwurf + kurze E-Mail mit Grund (Begründungspflicht nach Art. 17 DSA).
 *
 * Der Betreiber hat das letzte Wort (Kleinanzeigen → Moderation): Trotzdem veröffentlichen (gilt auch
 * für spätere kleine Änderungen ohne neue Beanstandung), Zurück an Autor, Offline nehmen (danach gehen
 * Änderungen des Autors nicht mehr automatisch online), Löschen (nur Spam, Papierkorb).
 * Täglich 20:00 eine Mail mit den neuen Anzeigen und Einmal-Links; Sofort-Mail bei Missbrauchsverdacht
 * (derselbe Nutzer 3× hintereinander GELB oder ROT). Jede Prüfung und Entscheidung steht im Protokoll.
 *
 * Datenschutz: Es werden keine zusätzlichen personenbezogenen Daten gespeichert. Das Protokoll enthält
 * Anzeigen-ID, Titel, Ergebnis, Grund und den Benutzernamen des entscheidenden Admins (90 Tage). Am Konto
 * stehen nur ein Bestätigungs-Zeitpunkt der E-Mail-Adresse und ein Zähler für aufeinanderfolgende Beanstandungen.
 */

defined( 'ABSPATH' ) || exit;

const TM_MOD_OPT      = 'tm_mod_settings';
const TM_MOD_LOG      = 'tm_mod_log';
const TM_MOD_META     = '_tm_mod';          // letztes Prüfergebnis an der Anzeige
const TM_MOD_IMG_OK   = '_tm_img_ok';       // Autor hat bestätigt: Bilder ohne Konzessions-Angebot
const TM_MOD_EMAIL_OK = 'tm_email_ok';      // Benutzer: Zeitpunkt der E-Mail-Bestätigung
const TM_MOD_TOKEN    = 'tm_email_token';   // Benutzer: Hash des Bestätigungslinks + Ablauf
const TM_MOD_STRIKES  = 'tm_mod_strikes';   // Benutzer: GELB/ROT hintereinander
const TM_MOD_FROM     = 'info@taximarkt-deutschland.de';
const TM_MOD_KEEP     = 90;                 // Tage im Protokoll
const TM_MOD_AMPEL    = '_tm_mod_ampel';    // Anzeige: letzte Ampel (für Filter in der Übersicht)
const TM_MOD_OVERRIDE = '_tm_mod_override'; // Anzeige: „Trotzdem veröffentlichen“ [t, wer, keys]
const TM_MOD_LOCK     = '_tm_mod_lock';     // Anzeige: vom Betreiber offline genommen [t, wer, grund]
const TM_MOD_DEC      = '_tm_mod_dec';      // Anzeige: letzte Betreiber-Entscheidung [t, wer, act, grund]
const TM_MOD_DUE      = '_tm_mod_due';      // Anzeige: Zeitpunkt der verzögerten GELB-Mail
const TM_MOD_MAILED   = '_tm_mod_mailed';   // Anzeige: Autor hat schon eine GELB/ROT-Mail bekommen
const TM_MOD_DELAY    = 2 * HOUR_IN_SECONDS; // GELB-Mail erst nach 2 Stunden (Betreiber kann vorher eingreifen)

/* ------------------------------------------------------------------ Einstellungen */

function tm_mod_defaults() {
	return array(
		'risk'  => implode( "\n", array(
			'konzession kauf',
			'konzession verkauf',
			'konzession such',
			'konzession abzugeben',
			'konzession abgabe',
			'konzession uebernahme',
			'nur konzession',
			'ohne fahrzeug + konzession|genehmigung',
			'konzessionsnummer',
			'preisvorstellung + konzession|genehmigung',
			'kaufabwicklung + konzession|genehmigung',
			'taxischein verkauf',
		) ),
		'spam'  => implode( "\n", array(
			'casino', 'viagra', 'cialis', 'bitcoin', 'krypto', 'crypto', 'forex', 'onlyfans', 'escort',
			'kredit ohne schufa', 'geld verdienen', 'western union', 'paysafecard', 'gewinnspiel', 'investment',
		) ),
		'trash' => implode( "\n", array(
			'mailinator.com', 'yopmail.com', 'yopmail.fr', 'guerrillamail.com', 'sharklasers.com', '10minutemail.com',
			'temp-mail.org', 'tempmail.com', 'trashmail.com', 'trashmail.de', 'trash-mail.com', 'wegwerfemail.de',
			'wegwerfmail.de', 'einrot.com', 'spambog.com', 'byom.de', 'maildrop.cc', 'getnada.com', 'dispostable.com',
			'throwawaymail.com', 'fakeinbox.com', 'mohmal.com', 'emailondeck.com', 'mailnesia.com', 'discard.email',
		) ),
	);
}

function tm_mod_settings() {
	$s = get_option( TM_MOD_OPT );
	return wp_parse_args( is_array( $s ) ? $s : array(), tm_mod_defaults() );
}

/** Zeilen einer Liste (leer und Kommentare mit # ausgelassen). */
function tm_mod_lines( $key ) {
	$out = array();
	foreach ( preg_split( '/\R/', (string) tm_mod_settings()[ $key ] ) as $l ) {
		$l = trim( $l );
		if ( '' !== $l && '#' !== $l[0] ) {
			$out[] = $l;
		}
	}
	return $out;
}

/* ------------------------------------------------------------------ Textprüfung */

/** Kleinbuchstaben, Umlaute ausgeschrieben, Akzente weg. */
function tm_mod_norm( $s ) {
	$s = mb_strtolower( (string) $s, 'UTF-8' );
	$s = strtr( $s, array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss' ) );
	return remove_accents( $s );
}

/** Text in Wörter zerlegen: [ [original, normalisiert], … ]. */
function tm_mod_tokens( $text ) {
	$out = array();
	if ( preg_match_all( '/[\p{L}\p{N}]+/u', (string) $text, $m ) ) {
		foreach ( $m[0] as $w ) {
			$out[] = array( $w, tm_mod_norm( $w ) );
		}
	}
	return $out;
}

/**
 * Sucht einen Begriff in einem Text. Schreibweise der Begriffsliste:
 *   „konzession verkauf“   → beide Wortteile nah beieinander (bis 2 Wörter dazwischen, Reihenfolge egal),
 *                             Wortteile treffen auch in längeren Wörtern („Taxi-Konzessionen“, „verkaufe“).
 *   „konzessionsnummer“    → auch mit Leerzeichen/Bindestrich geschrieben („Konzessions-Nummer“).
 * Gibt die gefundene Textstelle im Original zurück oder ''.
 */
function tm_mod_find_near( $term, $tokens ) {
	$words = preg_split( '/\s+/', tm_mod_norm( $term ) );
	$words = array_values( array_filter( $words, 'strlen' ) );
	if ( ! $words || ! $tokens ) {
		return '';
	}
	$pos = array();
	foreach ( $words as $i => $w ) {
		foreach ( $tokens as $k => $t ) {
			if ( false !== strpos( $t[1], $w ) ) {
				$pos[ $i ][] = $k;
			}
		}
		if ( empty( $pos[ $i ] ) ) {
			$pos = null;
			break;
		}
	}
	if ( $pos ) {
		$gap = count( $words ) + 1; // größter Abstand zwischen erstem und letztem Wort
		foreach ( $pos[0] as $start ) {
			$lo = $start;
			$hi = $start;
			$ok = true;
			for ( $i = 1; $i < count( $words ); $i++ ) {
				$best = null;
				foreach ( $pos[ $i ] as $p ) {
					if ( abs( $p - $start ) <= $gap && ( null === $best || abs( $p - $start ) < abs( $best - $start ) ) ) {
						$best = $p;
					}
				}
				if ( null === $best ) {
					$ok = false;
					break;
				}
				$lo = min( $lo, $best );
				$hi = max( $hi, $best );
			}
			if ( $ok && $hi - $lo <= $gap ) {
				return implode( ' ', array_map( function ( $t ) { return $t[0]; }, array_slice( $tokens, $lo, $hi - $lo + 1 ) ) );
			}
		}
	}
	// Zusammengeschrieben bzw. mit Leerzeichen/Bindestrich getrennt („Konzessions-Nummer“).
	$glued = implode( '', $words );
	$n     = count( $tokens );
	for ( $a = 0; $a < $n; $a++ ) {
		$acc = '';
		for ( $b = $a; $b < min( $n, $a + 4 ); $b++ ) {
			$acc .= $tokens[ $b ][1];
			if ( false !== strpos( $acc, $glued ) && ( $b > $a || count( $words ) > 1 ) ) {
				return implode( ' ', array_map( function ( $t ) { return $t[0]; }, array_slice( $tokens, $a, $b - $a + 1 ) ) );
			}
		}
	}
	return '';
}

/**
 * Risiko-Begriffe in den Feldern einer Anzeige.
 * $fields: [ 'Titel' => '…', 'Text' => '…', … ]. Ergebnis: Liste [ 'feld' => …, 'stelle' => …, 'begriff' => … ].
 */
function tm_mod_risk_hits( $fields, $jobs = false ) {
	$hits = array();
	$tok  = array();
	foreach ( $fields as $f => $txt ) {
		$tok[ $f ] = tm_mod_tokens( $txt );
	}
	foreach ( tm_mod_lines( 'risk' ) as $term ) {
		// In Jobs-Kategorien ist „ohne Fahrzeug“ normal (Fahrer ohne eigenes Auto) und wird nie gewertet.
		if ( $jobs && false !== strpos( tm_mod_norm( $term ), 'ohne fahrzeug' ) ) {
			continue;
		}
		if ( false !== strpos( $term, '+' ) ) {
			// „a + b“: beide irgendwo in der Anzeige; „b|c“ = eines davon genügt
			$parts = array_map( 'trim', explode( '+', $term ) );
			$found = array();
			foreach ( $parts as $p ) {
				foreach ( $tok as $f => $t ) {
					$s = '';
					foreach ( array_map( 'trim', explode( '|', $p ) ) as $alt ) {
						$s = '' !== $alt ? tm_mod_find_near( $alt, $t ) : '';
						if ( '' !== $s ) {
							break;
						}
					}
					if ( '' !== $s ) {
						$found[] = array( $f, $s );
						break;
					}
				}
			}
			if ( count( $found ) === count( $parts ) ) {
				$hits[] = array( 'feld' => $found[0][0], 'stelle' => implode( ' … ', wp_list_pluck( $found, 1 ) ), 'begriff' => $term );
			}
			continue;
		}
		foreach ( $tok as $f => $t ) {
			$s = tm_mod_find_near( $term, $t );
			if ( '' !== $s ) {
				$hits[] = array( 'feld' => $f, 'stelle' => $s, 'begriff' => $term );
			}
		}
	}
	// Doppelte Fundstellen (gleiches Feld, gleiche Stelle) zusammenfassen.
	$uniq = array();
	foreach ( $hits as $h ) {
		$uniq[ $h['feld'] . '|' . mb_strtolower( $h['stelle'] ) ] = $h;
	}
	return array_values( $uniq );
}

/** Spam-Gründe (ROT). */
function tm_mod_spam_reasons( $title, $desc, $uid, $post_id = 0 ) {
	$r   = array();
	$all = $title . "\n" . $desc;

	// mehrere externe Links
	$own = wp_parse_url( home_url(), PHP_URL_HOST );
	$ext = 0;
	if ( preg_match_all( '~(?:https?://|www\.)([a-z0-9.-]+\.[a-z]{2,})~i', $all, $m ) ) {
		foreach ( $m[1] as $host ) {
			$host = preg_replace( '/^www\./i', '', strtolower( $host ) );
			if ( $host !== preg_replace( '/^www\./i', '', (string) $own ) ) {
				$ext++;
			}
		}
	}
	if ( $ext >= 2 ) {
		$r[] = 'mehrere Links auf fremde Internetseiten';
	}

	// Wegwerf-Adresse
	$u = get_userdata( $uid );
	if ( $u ) {
		$dom = strtolower( substr( strrchr( $u->user_email, '@' ), 1 ) );
		foreach ( tm_mod_lines( 'trash' ) as $d ) {
			$d = strtolower( ltrim( $d, '@.' ) );
			if ( $dom === $d || substr( $dom, -strlen( '.' . $d ) ) === '.' . $d ) {
				$r[] = 'Wegwerf-E-Mail-Adresse am Konto';
				break;
			}
		}
	}

	// Telefonnummer im Titel (beginnt mit + oder 0, mindestens 7 Ziffern; „150000 km“ zählt nicht)
	if ( preg_match( '/(?:\+\d|\b0)\d*[\d\s\/().-]{5,}\d/', $title, $pm ) && strlen( preg_replace( '/\D/', '', $pm[0] ) ) >= 7 ) {
		$r[] = 'Telefonnummer im Titel';
	}

	// nur Großbuchstaben
	$letters = preg_replace( '/[^\p{L}]/u', '', $all );
	$upper   = preg_replace( '/[^\p{Lu}]/u', '', $all );
	if ( mb_strlen( $letters ) >= 20 && mb_strlen( $upper ) / mb_strlen( $letters ) >= 0.85 ) {
		$r[] = 'Text nur in Großbuchstaben';
	}

	// Spam-Wörter
	$tok = tm_mod_tokens( $all );
	foreach ( tm_mod_lines( 'spam' ) as $w ) {
		if ( '' !== tm_mod_find_near( $w, $tok ) ) {
			$r[] = 'unerlaubtes Wort „' . $w . '“';
		}
	}

	// mehr als 3 Anzeigen in 10 Minuten
	if ( $uid ) {
		$q = new WP_Query( array(
			'post_type'      => TM_PT,
			'author'         => $uid,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'date_query'     => array( array( 'column' => 'post_date_gmt', 'after' => gmdate( 'Y-m-d H:i:s', time() - 10 * MINUTE_IN_SECONDS ) ) ),
		) );
		if ( (int) $q->found_posts > 3 ) {
			$r[] = 'mehr als 3 Anzeigen in 10 Minuten';
		}
	}
	return array_values( array_unique( $r ) );
}

/** Betrifft die Anzeige eine Konzession / Betriebsübernahme? */
function tm_mod_is_konz( $post_id, $title, $desc ) {
	$c = tm_listing_cat( $post_id );
	if ( $c && 'betriebsanteile' === tm_cat_meta( $c->slug )['area'] ) {
		return true;
	}
	return (bool) preg_match( '/konzession|genehmigung/iu', $title . ' ' . $desc );
}

/** Bild-Dateinamen und Alt-Texte einer Anzeige (für die Prüfung). */
function tm_mod_image_text( $post_id ) {
	$names = array();
	$alts  = array();
	foreach ( tm_listing_images( $post_id ) as $aid ) {
		$f = get_attached_file( $aid );
		if ( $f ) {
			$names[] = preg_replace( '/[-_.]+/', ' ', pathinfo( $f, PATHINFO_FILENAME ) );
		}
		$a = get_post_meta( $aid, '_wp_attachment_image_alt', true );
		if ( $a ) {
			$alts[] = $a;
		}
	}
	return array( implode( ' · ', $names ), implode( ' · ', $alts ) );
}

/**
 * Prüft eine gespeicherte Anzeige. Ergebnis:
 *   [ 'ampel' => gruen|gelb|rot|email, 'gruende' => [..], 'treffer' => [..], 'bilder' => bool, 'konz' => bool ]
 */
function tm_mod_check( $post_id ) {
	$p     = get_post( $post_id );
	$uid   = (int) $p->post_author;
	$title = $p->post_title;
	$desc  = $p->post_content;
	$cat   = tm_listing_cat( $post_id );
	$sub   = get_the_terms( $post_id, TM_TAX_CAT );
	list( $img_names, $img_alts ) = tm_mod_image_text( $post_id );

	$res = array( 'ampel' => 'gruen', 'gruende' => array(), 'treffer' => array(), 'bilder' => false, 'konz' => false, 'zeit' => time() );

	$spam = tm_mod_spam_reasons( $title, $desc, $uid, $post_id );
	if ( $spam ) {
		$res['ampel']   = 'rot';
		$res['gruende'] = $spam;
		return $res;
	}

	$fields = array(
		'Titel'          => $title,
		'Text'           => $desc,
		'Kategorie'      => ( $sub && ! is_wp_error( $sub ) ? $sub[0]->name : '' ) . ( $cat ? ' ' . $cat->name : '' ),
		'Bild-Dateiname' => $img_names,
		'Bild-Alt-Text'  => $img_alts,
	);
	$hits         = tm_mod_risk_hits( $fields, $cat && 'jobs' === tm_cat_meta( $cat->slug )['area'] );
	$res['konz']  = tm_mod_is_konz( $post_id, $title, $desc );
	$has_imgs     = (bool) tm_listing_images( $post_id );
	$res['bilder'] = $res['konz'] && $has_imgs && ! get_post_meta( $post_id, TM_MOD_IMG_OK, true );

	if ( $hits ) {
		$res['ampel']   = 'gelb';
		$res['treffer'] = $hits;
		$res['gruende'][] = 'Konzession: ' . implode( ', ', array_map( function ( $h ) { return '„' . $h['stelle'] . '“ (' . $h['feld'] . ')'; }, $hits ) );
	}
	if ( $res['bilder'] ) {
		$res['ampel']     = 'gelb';
		$res['gruende'][] = 'Bestätigung zu den Bildern fehlt (Konzessions-Anzeige)';
	}
	if ( 'gruen' === $res['ampel'] && ! tm_mod_email_ok( $uid ) ) {
		$res['ampel']     = 'email';
		$res['gruende'][] = 'E-Mail-Adresse noch nicht bestätigt';
	}
	return $res;
}

/* ------------------------------------------------------------------ Ablauf */

/**
 * Prüfen, Status setzen, Mails senden, protokollieren.
 * $context: 'neu' | 'bearbeitet' | 'bestaetigt' | 'admin'
 * Gibt die Ampel zurück.
 */
function tm_mod_run( $post_id, $context = 'neu' ) {
	$p = get_post( $post_id );
	if ( ! $p || TM_PT !== $p->post_type ) {
		return '';
	}
	$res = tm_mod_check( $post_id );
	$uid = (int) $p->post_author;
	$old = $p->post_status;

	// Eine noch nicht verschickte GELB-Mail ist mit jeder neuen Prüfung hinfällig.
	tm_mod_cancel_due( $post_id );

	// Der Betreiber hat das letzte Wort.
	$lock = get_post_meta( $post_id, TM_MOD_LOCK, true );
	$ov   = get_post_meta( $post_id, TM_MOD_OVERRIDE, true );
	if ( $lock && 'rot' !== $res['ampel'] && 'admin' !== $context ) {
		// vom Betreiber offline genommen: Änderungen des Autors gehen nicht automatisch online
		$res['ampel']   = 'warten';
		$res['gruende'] = array( 'vom Betreiber offline genommen – Änderung wartet auf Freigabe' );
	} elseif ( 'gruen' !== $res['ampel'] && is_array( $ov ) && ! array_diff( tm_mod_hit_keys( $res ), (array) $ov['keys'] ) ) {
		// „Trotzdem veröffentlicht“: kleine Änderungen ohne neue Beanstandung bleiben online
		$res['ampel']    = 'gruen';
		$res['gruende']  = array( 'vom Betreiber freigegeben (' . $ov['wer'] . ', ' . wp_date( 'd.m.Y H:i', $ov['t'] ) . ')' );
		$res['freigabe'] = 1;
	}

	update_post_meta( $post_id, TM_MOD_META, $res );
	update_post_meta( $post_id, TM_MOD_AMPEL, $res['ampel'] );
	tm_mod_log( $post_id, $res, $context );

	switch ( $res['ampel'] ) {
		case 'gruen':
			tm_set( $post_id, 'reject', '' );
			update_user_meta( $uid, TM_MOD_STRIKES, 0 );
			if ( TM_EXPIRED === $old ) {
				break; // abgelaufene Anzeige bleibt abgelaufen, bis sie verlängert wird
			}
			tm_mod_set_status( $post_id, 'publish' );
			if ( 'bestaetigt' === $context || 'admin' === $context || ( $res['konz'] && 'publish' !== $old ) || ( 'publish' !== $old && get_post_meta( $post_id, TM_MOD_MAILED, true ) ) ) {
				tm_mod_mail_online( $post_id, $res );
			}
			delete_post_meta( $post_id, TM_MOD_MAILED );
			break;
		case 'email':
			tm_set( $post_id, 'reject', '' );
			tm_mod_set_status( $post_id, 'pending' );
			tm_mod_send_confirm( $uid );
			break;
		case 'warten':
			tm_set( $post_id, 'reject', 'Ihre Änderung wird von uns geprüft.' );
			tm_mod_set_status( $post_id, 'pending' );
			break;
		case 'gelb':
			tm_set( $post_id, 'reject', 'Bitte anpassen: ' . implode( '; ', $res['gruende'] ) . '.' );
			tm_mod_set_status( $post_id, 'draft' );
			tm_mod_queue_gelb( $post_id ); // Mail an den Autor erst nach 2 Stunden
			tm_mod_strike( $uid, $post_id, $res );
			break;
		case 'rot':
			tm_set( $post_id, 'reject', 'Nicht veröffentlicht: ' . implode( '; ', $res['gruende'] ) . '.' );
			tm_mod_set_status( $post_id, 'draft' );
			tm_mod_mail_rot( $post_id, $res );
			tm_mod_strike( $uid, $post_id, $res );
			break;
	}
	return $res['ampel'];
}

/** Schlüssel der Beanstandungen (Begriffe, Bilder, Spam-Gründe) – zum Vergleich mit einer Betreiber-Freigabe. */
function tm_mod_hit_keys( $res ) {
	$k = array();
	foreach ( (array) ( $res['treffer'] ?? array() ) as $h ) {
		$k[] = 'risk:' . $h['begriff'];
	}
	if ( ! empty( $res['bilder'] ) ) {
		$k[] = 'bilder';
	}
	if ( 'rot' === ( $res['ampel'] ?? '' ) ) {
		foreach ( (array) $res['gruende'] as $g ) {
			$k[] = 'spam:' . $g;
		}
	}
	return array_values( array_unique( $k ) );
}

/* ------------------------------------------------------------------ Verzögerte GELB-Mail */

function tm_mod_queue_gelb( $post_id ) {
	$due = time() + TM_MOD_DELAY;
	update_post_meta( $post_id, TM_MOD_DUE, $due );
	wp_schedule_single_event( $due, 'tm_mod_gelb_mail', array( (int) $post_id ) );
}

function tm_mod_cancel_due( $post_id ) {
	wp_clear_scheduled_hook( 'tm_mod_gelb_mail', array( (int) $post_id ) );
	delete_post_meta( $post_id, TM_MOD_DUE );
}

add_action( 'tm_mod_gelb_mail', 'tm_mod_send_due_gelb' );
/** Nach 2 Stunden: GELB-Mail nur, wenn die Anzeige immer noch GELB ist und der Betreiber nicht entschieden hat. */
function tm_mod_send_due_gelb( $post_id ) {
	if ( ! get_post_meta( $post_id, TM_MOD_DUE, true ) ) {
		return;
	}
	delete_post_meta( $post_id, TM_MOD_DUE );
	$m = get_post_meta( $post_id, TM_MOD_META, true );
	if ( ! is_array( $m ) || 'gelb' !== $m['ampel'] || 'draft' !== get_post_status( $post_id ) || get_post_meta( $post_id, TM_MOD_OVERRIDE, true ) ) {
		return;
	}
	tm_mod_mail_gelb( $post_id, $m );
	tm_mod_log_raw( $post_id, 'mail', 'Hinweis-Mail an den Autor gesendet', 'auto', 'automatisch' );
}

/** Falls WP-Cron einen Termin verpasst hat: fällige GELB-Mails nachholen. */
function tm_mod_send_overdue() {
	$ids = get_posts( array(
		'post_type'      => TM_PT,
		'post_status'    => 'any',
		'posts_per_page' => 50,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => TM_MOD_DUE, 'value' => time(), 'compare' => '<=', 'type' => 'NUMERIC' ) ), // phpcs:ignore
	) );
	foreach ( $ids as $id ) {
		tm_mod_send_due_gelb( $id );
	}
}

/* ------------------------------------------------------------------ Betreiber-Entscheidungen */

function tm_mod_who() {
	$u = wp_get_current_user();
	return $u && $u->exists() ? $u->user_login : 'unbekannt';
}

function tm_mod_act_labels() {
	return array(
		'freigeben' => 'Trotzdem veröffentlicht',
		'zurueck'   => 'Zurück an Autor',
		'offline'   => 'Offline genommen',
		'loeschen'  => 'Gelöscht (Papierkorb)',
	);
}

/**
 * Entscheidung des Betreibers ausführen. Gibt '' zurück oder eine Fehlermeldung.
 * $act: freigeben | zurueck | offline | loeschen
 */
function tm_mod_decide( $post_id, $act, $reason = '', $who = '' ) {
	$p = get_post( $post_id );
	if ( ! $p || TM_PT !== $p->post_type || 'trash' === $p->post_status ) {
		return 'Anzeige nicht gefunden.';
	}
	$who    = $who ? $who : tm_mod_who();
	$reason = trim( preg_replace( '/\s+/', ' ', (string) $reason ) );
	$m      = get_post_meta( $post_id, TM_MOD_META, true );
	$m      = is_array( $m ) ? $m : tm_mod_check( $post_id );
	$a      = $m['ampel'];
	$labels = tm_mod_act_labels();
	if ( ! isset( $labels[ $act ] ) ) {
		return 'Unbekannte Aktion.';
	}
	// „Zurück an Autor“ bei einer GRÜNEN/wartenden Anzeige = offline nehmen mit Begründung
	if ( 'zurueck' === $act && ! in_array( $a, array( 'gelb', 'rot' ), true ) ) {
		$act = 'offline';
	}
	if ( 'offline' === $act && '' === $reason ) {
		return 'Bitte einen kurzen Grund angeben – er geht per E-Mail an den Autor.';
	}
	if ( 'loeschen' === $act && 'rot' !== $a ) {
		return 'Löschen ist nur bei Spam (ROT) möglich.';
	}

	tm_mod_cancel_due( $post_id );
	switch ( $act ) {
		case 'freigeben':
			update_post_meta( $post_id, TM_MOD_OVERRIDE, array( 't' => time(), 'wer' => $who, 'keys' => tm_mod_hit_keys( $m ) ) );
			delete_post_meta( $post_id, TM_MOD_LOCK );
			tm_set( $post_id, 'reject', '' );
			update_user_meta( (int) $p->post_author, TM_MOD_STRIKES, 0 );
			if ( 'publish' !== $p->post_status ) {
				tm_mod_set_status( $post_id, 'publish' );
				// Nur wer schon eine Beanstandung per Mail hatte, bekommt die Nachricht „online“.
				if ( get_post_meta( $post_id, TM_MOD_MAILED, true ) || 'email' === $a ) {
					tm_mod_mail_online( $post_id, $m );
				}
			}
			delete_post_meta( $post_id, TM_MOD_MAILED );
			break;
		case 'zurueck':
			delete_post_meta( $post_id, TM_MOD_OVERRIDE );
			tm_mod_set_status( $post_id, 'draft' );
			if ( 'gelb' === $a ) {
				tm_mod_mail_gelb( $post_id, $m, $reason );
			} else {
				tm_mod_mail_rot( $post_id, $m, $reason, true );
			}
			break;
		case 'offline':
			delete_post_meta( $post_id, TM_MOD_OVERRIDE );
			update_post_meta( $post_id, TM_MOD_LOCK, array( 't' => time(), 'wer' => $who, 'grund' => $reason ) );
			tm_set( $post_id, 'reject', 'Von uns offline genommen: ' . $reason );
			tm_mod_set_status( $post_id, 'draft' );
			tm_mod_mail_offline( $post_id, $reason );
			break;
		case 'loeschen':
			wp_trash_post( $post_id );
			break;
	}
	// Anzeige im Überblick unter dem Stand der Entscheidung führen (Beanstandungen bleiben für den Vergleich erhalten).
	if ( 'freigeben' === $act || 'offline' === $act ) {
		$m['ampel']   = 'freigeben' === $act ? 'gruen' : 'offline';
		$m['gruende'] = array( ( 'freigeben' === $act ? 'von Ihnen freigegeben' : 'von Ihnen offline genommen: ' . $reason ) . ' (' . $who . ', ' . wp_date( 'd.m.Y H:i' ) . ')' );
		update_post_meta( $post_id, TM_MOD_META, $m );
		update_post_meta( $post_id, TM_MOD_AMPEL, $m['ampel'] );
	}
	update_post_meta( $post_id, TM_MOD_DEC, array( 't' => time(), 'wer' => $who, 'act' => $act, 'grund' => $reason ) );
	tm_mod_log_raw( $post_id, $act, $reason ? $reason : $labels[ $act ], 'betreiber', $who, $p->post_title );
	tm_mod_drop_tokens( $post_id );
	return '';
}

function tm_mod_set_status( $post_id, $status ) {
	if ( get_post_status( $post_id ) !== $status ) {
		$GLOBALS['tm_mod_running'] = true; // die „online“-Mail schickt die Moderation selbst
		wp_update_post( array( 'ID' => $post_id, 'post_status' => $status ) );
		$GLOBALS['tm_mod_running'] = false;
	}
}

/** Zähler GELB/ROT hintereinander; bei 3, 6, 9 … Sofort-Mail an den Betreiber. */
function tm_mod_strike( $uid, $post_id, $res ) {
	if ( ! $uid || user_can( $uid, 'edit_others_posts' ) ) {
		return;
	}
	$n = (int) get_user_meta( $uid, TM_MOD_STRIKES, true ) + 1;
	update_user_meta( $uid, TM_MOD_STRIKES, $n );
	if ( 0 !== $n % 3 ) {
		return;
	}
	$u    = get_userdata( $uid );
	$rows = array();
	foreach ( array_slice( array_reverse( tm_mod_log_entries() ), 0, 50 ) as $e ) {
		if ( (int) get_post_field( 'post_author', $e['id'] ) === $uid && in_array( $e['ampel'], array( 'gelb', 'rot' ), true ) ) {
			$rows[] = wp_date( 'd.m. H:i', $e['t'] ) . '  ' . strtoupper( $e['ampel'] ) . '  „' . $e['titel'] . '“ – ' . $e['grund'];
		}
		if ( count( $rows ) >= $n ) {
			break;
		}
	}
	tm_mod_mail(
		tm_admin_email(),
		'Missbrauchsverdacht: ' . $n . '× hintereinander beanstandet',
		"Ein Nutzer wurde {$n}× hintereinander als GELB oder ROT eingestuft.\n\n"
		. 'Konto: ' . ( $u ? $u->user_login : '#' . $uid ) . "\n"
		. 'Benutzer im Backend: ' . admin_url( 'user-edit.php?user_id=' . $uid ) . "\n\n"
		. "Letzte Prüfungen:\n" . implode( "\n", array_slice( $rows, 0, $n ) ) . "\n\n"
		. 'Moderation: ' . admin_url( 'edit.php?post_type=' . TM_PT . '&page=tm-moderation' ) . "\n\n"
		. 'Es ist nichts zu tun, wenn alles in Ordnung ist. Bei Missbrauch: Konto im Backend sperren oder löschen.'
	);
}

/* ------------------------------------------------------------------ E-Mails */

function tm_mod_mail( $to, $subject, $body ) {
	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'From: Taximarkt Deutschland <' . TM_MOD_FROM . '>',
		'Reply-To: ' . TM_MOD_FROM,
	);
	$footer = "\n\n--\nTaximarkt Deutschland\n" . TM_MOD_FROM . "\n" . home_url( '/' );
	return wp_mail( $to, '[Taximarkt] ' . $subject, $body . $footer, $headers );
}

function tm_mod_hello( $uid ) {
	$u = get_userdata( $uid );
	$n = $u ? trim( $u->first_name . ' ' . $u->last_name ) : '';
	return $n ? 'Guten Tag ' . $n . ',' : 'Guten Tag,';
}

function tm_mod_edit_url( $post_id ) {
	return add_query_arg( 'bearbeiten', (int) $post_id, tm_url( 'aufgeben' ) );
}

/** Formulierungsvorschlag für Konzessions-Anzeigen. */
function tm_mod_suggestion( $post_id ) {
	$typ   = tm_listing_typ( $post_id );
	$place = '';
	$t     = get_the_terms( $post_id, TM_TAX_LOC );
	if ( $t && ! is_wp_error( $t ) ) {
		$place = preg_replace( '/,.*$/', '', $t[0]->name );
	} elseif ( tm_get( $post_id, 'address' ) ) {
		$place = tm_get( $post_id, 'address' );
	}
	$gesuch = in_array( $typ, array( 'gesuch', 'jobgesuch' ), true ) || 'buy' === tm_get( $post_id, 'ad_type' );
	return array(
		'titel' => ( $gesuch ? 'Suche Taxibetrieb zur Übernahme' : 'Taxibetrieb zur Übernahme' ) . ( $place ? ' in ' . $place : '' ),
		'text'  => tm_mod_hint_text( $gesuch ),
	);
}

function tm_mod_hint_text( $gesuch = false ) {
	return $gesuch
		? 'Ich suche einen Taxibetrieb zur Übernahme (Unternehmen oder wesentlicher Unternehmensteil mit Fahrzeug und Genehmigung). Die Übertragung der Genehmigung ist nur mit Zustimmung der zuständigen Genehmigungsbehörde möglich (§ 2 Abs. 3 PBefG).'
		: 'Taxibetrieb zur Übernahme (Unternehmen oder wesentlicher Unternehmensteil mit Fahrzeug und Genehmigung). Die Übertragung der Genehmigung ist nur mit Zustimmung der zuständigen Genehmigungsbehörde möglich (§ 2 Abs. 3 PBefG).';
}

function tm_mod_img_hint() {
	return 'Bitte keine Bilder mit „ohne Fahrzeug“ oder „Konzession verkaufen“ verwenden. Bei Anzeigen zu Betrieben und Genehmigungen bestätigen Sie im Formular unter „Bilder“: „Meine Bilder enthalten keine Angebote zum Verkauf einer Konzession.“';
}

/** Mail mit HTML-Teil (nur für den Betreiber: Tagesübersicht mit Buttons). */
function tm_mod_mail_html( $to, $subject, $html ) {
	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: Taximarkt Deutschland <' . TM_MOD_FROM . '>',
	);
	return wp_mail( $to, '[Taximarkt] ' . $subject, '<!DOCTYPE html><html lang="de"><body style="margin:0;padding:16px;background:#f4f4f5;font:15px/1.5 Arial,sans-serif;color:#111"><div style="max-width:640px;margin:0 auto">' . $html . '</div></body></html>', $headers );
}

function tm_mod_extra( $extra ) {
	return '' !== (string) $extra ? 'Hinweis von uns: ' . $extra . "\n\n" : '';
}

function tm_mod_mail_gelb( $post_id, $res, $extra = '' ) {
	$p = get_post( $post_id );
	$u = get_userdata( $p->post_author );
	if ( ! $u ) {
		return;
	}
	update_post_meta( $post_id, TM_MOD_MAILED, time() );
	$b  = tm_mod_hello( $u->ID ) . "\n\n";
	$b .= 'vielen Dank für Ihre Anzeige „' . $p->post_title . "“. Sie ist noch nicht veröffentlicht – mit einer kleinen Änderung geht sie automatisch online.\n\n";
	$b .= tm_mod_extra( $extra );
	if ( $res['treffer'] ) {
		$b .= "Unsere automatische Prüfung hat diese Formulierungen gefunden:\n";
		foreach ( $res['treffer'] as $h ) {
			$b .= '  – „' . $h['stelle'] . '“ (' . $h['feld'] . ")\n";
		}
		$b .= "\nWarum? Eine Taxigenehmigung (Konzession) kann nicht einzeln gekauft oder verkauft werden. Nach § 2 Abs. 3 Personenbeförderungsgesetz geht sie nur zusammen mit dem Unternehmen oder einem wesentlichen Unternehmensteil über – und nur mit Zustimmung der Genehmigungsbehörde.\n\n";
		$s  = tm_mod_suggestion( $post_id );
		$b .= "Unser Vorschlag zum Übernehmen:\n";
		$b .= '  Titel: ' . $s['titel'] . "\n";
		$b .= '  Text (erster Absatz): ' . $s['text'] . "\n\n";
		$b .= "Bitte entfernen Sie außerdem die oben genannten Formulierungen aus dem Text.\n\n";
	}
	if ( $res['bilder'] || $res['konz'] ) {
		$b .= tm_mod_img_hint() . "\n\n";
	}
	$b .= 'Anzeige bearbeiten: ' . tm_mod_edit_url( $post_id ) . "\n\n";
	$b .= "Nach dem Speichern prüfen wir die Anzeige sofort erneut. Ist alles in Ordnung, wird sie automatisch veröffentlicht.\n\n";
	$b .= "Diese Prüfung läuft automatisch. Wenn Sie meinen, dass es ein Fehler ist, antworten Sie einfach auf diese E-Mail.\n\nFreundliche Grüße\nIhr Team von Taximarkt Deutschland";
	tm_mod_mail( $u->user_email, 'Ihre Anzeige „' . $p->post_title . '“: bitte kurz anpassen', $b );
}

function tm_mod_mail_rot( $post_id, $res, $extra = '', $manual = false ) {
	$p = get_post( $post_id );
	$u = get_userdata( $p->post_author );
	if ( ! $u ) {
		return;
	}
	update_post_meta( $post_id, TM_MOD_MAILED, time() );
	$b  = tm_mod_hello( $u->ID ) . "\n\n";
	$b .= 'Ihre Anzeige „' . $p->post_title . "“ wurde nicht veröffentlicht.\n\n";
	$b .= "Grund:\n  – " . implode( "\n  – ", $res['gruende'] ) . "\n\n";
	$b .= tm_mod_extra( $extra );
	$b .= 'Die Entscheidung wurde ' . ( $manual ? 'von uns' : 'automatisch' ) . " getroffen (Begründung nach Art. 17 Digital Services Act). Die Regeln stehen in unseren Nutzungsbedingungen: " . tm_url( 'nutzung' ) . "\n\n";
	$b .= 'Sie können die Anzeige unter „Mein Konto“ bearbeiten und erneut absenden: ' . tm_mod_edit_url( $post_id ) . "\n";
	$b .= "Wenn Sie meinen, dass es ein Fehler ist, antworten Sie auf diese E-Mail.\n\nFreundliche Grüße\nIhr Team von Taximarkt Deutschland";
	tm_mod_mail( $u->user_email, 'Ihre Anzeige wurde nicht veröffentlicht', $b );
}

function tm_mod_mail_offline( $post_id, $reason ) {
	$p = get_post( $post_id );
	$u = get_userdata( $p->post_author );
	if ( ! $u ) {
		return;
	}
	update_post_meta( $post_id, TM_MOD_MAILED, time() );
	$b  = tm_mod_hello( $u->ID ) . "\n\n";
	$b .= 'Ihre Anzeige „' . $p->post_title . "“ haben wir offline genommen.\n\n";
	$b .= 'Grund: ' . $reason . "\n\n";
	$b .= 'Die Regeln stehen in unseren Nutzungsbedingungen: ' . tm_url( 'nutzung' ) . " (Begründung nach Art. 17 Digital Services Act).\n\n";
	$b .= 'Sie können die Anzeige bearbeiten: ' . tm_mod_edit_url( $post_id ) . "\nNach dem Speichern sehen wir uns die Änderung an und schalten die Anzeige wieder frei, wenn alles in Ordnung ist.\n\n";
	$b .= "Wenn Sie meinen, dass es ein Fehler ist, antworten Sie einfach auf diese E-Mail.\n\nFreundliche Grüße\nIhr Team von Taximarkt Deutschland";
	tm_mod_mail( $u->user_email, 'Ihre Anzeige „' . $p->post_title . '“ wurde offline genommen', $b );
}

function tm_mod_mail_online( $post_id, $res ) {
	$p = get_post( $post_id );
	$u = get_userdata( $p->post_author );
	if ( ! $u ) {
		return;
	}
	$b  = tm_mod_hello( $u->ID ) . "\n\n";
	$b .= 'Ihre Anzeige „' . $p->post_title . "“ ist jetzt online:\n" . get_permalink( $post_id ) . "\n\n";
	$b .= 'Sie läuft ' . TM_DAYS . " Tage und lässt sich unter „Mein Konto“ verlängern.\n";
	if ( $res['konz'] ) {
		$b .= "\n" . tm_mod_img_hint() . "\n";
	}
	$b .= "\nFreundliche Grüße\nIhr Team von Taximarkt Deutschland";
	tm_mod_mail( $u->user_email, 'Ihre Anzeige ist online', $b );
}

/* ------------------------------------------------------------------ E-Mail-Bestätigung */

/**
 * Gilt die E-Mail-Adresse als bestätigt?
 * Bestehende Konten, die schon eine freigegebene Anzeige hatten, gelten als bestätigt.
 */
function tm_mod_email_ok( $uid ) {
	if ( ! $uid ) {
		return false;
	}
	if ( user_can( $uid, 'edit_others_posts' ) || get_user_meta( $uid, TM_MOD_EMAIL_OK, true ) ) {
		return true;
	}
	$since = (int) get_option( 'tm_mod_since' );
	$u     = get_userdata( $uid );
	if ( $since && $u && strtotime( $u->user_registered . ' UTC' ) < $since ) {
		global $wpdb;
		$had = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_tm_approved'
			 WHERE p.post_type = %s AND p.post_author = %d",
			TM_PT,
			$uid
		) );
		if ( $had ) {
			update_user_meta( $uid, TM_MOD_EMAIL_OK, time() );
			return true;
		}
	}
	return false;
}

/** Bestätigungslink senden (höchstens alle 10 Minuten). */
function tm_mod_send_confirm( $uid, $force = false ) {
	$u = get_userdata( $uid );
	if ( ! $u || tm_mod_email_ok( $uid ) ) {
		return false;
	}
	$cur = get_user_meta( $uid, TM_MOD_TOKEN, true );
	if ( ! $force && is_array( $cur ) && ! empty( $cur['sent'] ) && time() - (int) $cur['sent'] < 10 * MINUTE_IN_SECONDS ) {
		return false;
	}
	$token = wp_generate_password( 32, false );
	update_user_meta( $uid, TM_MOD_TOKEN, array( 'h' => wp_hash( $token ), 'exp' => time() + 7 * DAY_IN_SECONDS, 'sent' => time() ) );
	$url = add_query_arg( 'tm_confirm', $uid . '.' . $token, home_url( '/' ) );
	$b   = tm_mod_hello( $uid ) . "\n\nbitte bestätigen Sie Ihre E-Mail-Adresse für Taximarkt Deutschland:\n" . $url . "\n\n";
	$b  .= "Danach gehen Ihre Anzeigen, die auf die Bestätigung warten, automatisch online. Der Link gilt 7 Tage.\n\nWenn Sie kein Konto angelegt haben, ignorieren Sie diese E-Mail.\n\nFreundliche Grüße\nIhr Team von Taximarkt Deutschland";
	tm_mod_mail( $u->user_email, 'Bitte bestätigen Sie Ihre E-Mail-Adresse', $b );
	return true;
}

add_action( 'template_redirect', function () {
	if ( empty( $_GET['tm_confirm'] ) ) { // phpcs:ignore
		return;
	}
	nocache_headers();
	$raw = sanitize_text_field( wp_unslash( $_GET['tm_confirm'] ) ); // phpcs:ignore
	$uid = (int) strtok( $raw, '.' );
	$tok = (string) substr( $raw, strlen( (string) $uid ) + 1 );
	$cur = $uid ? get_user_meta( $uid, TM_MOD_TOKEN, true ) : '';
	if ( ! is_array( $cur ) || empty( $cur['h'] ) || time() > (int) $cur['exp'] || ! hash_equals( $cur['h'], wp_hash( $tok ) ) ) {
		tm_redirect( tm_url( 'konto' ), 'email_invalid' );
	}
	update_user_meta( $uid, TM_MOD_EMAIL_OK, time() );
	delete_user_meta( $uid, TM_MOD_TOKEN );
	$wait = get_posts( array( 'post_type' => TM_PT, 'author' => $uid, 'post_status' => 'pending', 'posts_per_page' => 20, 'fields' => 'ids' ) );
	$on   = 0;
	foreach ( $wait as $id ) {
		$m = get_post_meta( $id, TM_MOD_META, true );
		if ( is_array( $m ) && 'email' === $m['ampel'] && 'gruen' === tm_mod_run( $id, 'bestaetigt' ) ) {
			$on++;
		}
	}
	tm_redirect( tm_url( 'konto' ), $on ? 'email_ok_online' : 'email_ok' );
}, 1 );

/** Neue Registrierung im Frontend: Bestätigungslink gleich mitschicken. */
add_action( 'user_register', function ( $uid ) {
	if ( ! is_admin() ) {
		tm_mod_send_confirm( $uid, true );
	}
}, 20 );

/** Geänderte E-Mail-Adresse muss neu bestätigt werden. */
add_action( 'profile_update', function ( $uid, $old ) {
	$u = get_userdata( $uid );
	if ( $u && $old && $u->user_email !== $old->user_email && ! user_can( $uid, 'edit_others_posts' ) ) {
		delete_user_meta( $uid, TM_MOD_EMAIL_OK );
		tm_mod_send_confirm( $uid, true );
	}
}, 10, 2 );

/** „Link erneut senden“ aus „Mein Konto“. */
add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'email_resend' !== ( $_POST['tm_action'] ?? '' ) ) { // phpcs:ignore
		return;
	}
	tm_check_nonce( 'email_resend' );
	tm_mod_send_confirm( get_current_user_id(), true );
	tm_redirect( tm_url( 'konto' ), 'email_sent' );
}, 6 );

/* ------------------------------------------------------------------ Protokoll */

function tm_mod_log_entries() {
	$l = get_option( TM_MOD_LOG );
	return is_array( $l ) ? $l : array();
}

function tm_mod_log( $post_id, $res, $context ) {
	$who = 'admin' === $context ? tm_mod_who() : 'automatisch';
	tm_mod_log_raw( $post_id, $res['ampel'], $res['gruende'] ? implode( '; ', $res['gruende'] ) : '–', $context, $who );
}

/** Protokollzeile: wann (t), welche Anzeige, was (ampel/Aktion), warum, Anlass, wer. */
function tm_mod_log_raw( $post_id, $what, $grund, $context, $who, $title = null ) {
	$l   = tm_mod_log_entries();
	$l[] = array(
		't'     => time(),
		'id'    => (int) $post_id,
		'titel' => null === $title ? get_the_title( $post_id ) : $title,
		'ampel' => $what,
		'grund' => $grund,
		'ctx'   => $context,
		'wer'   => $who,
	);
	$min = time() - TM_MOD_KEEP * DAY_IN_SECONDS;
	$l   = array_values( array_filter( $l, function ( $e ) use ( $min ) { return $e['t'] >= $min; } ) );
	update_option( TM_MOD_LOG, array_slice( $l, -2000 ), false );
}

/* ------------------------------------------------------------------ Tagesmail an den Betreiber */

add_action( 'init', function () {
	if ( ! get_option( 'tm_mod_since' ) ) {
		update_option( 'tm_mod_since', time(), false ); // Stichtag für bestehende Konten
	}
	// Tagesmail um 20:00 ersetzt die frühere Wochenübersicht.
	if ( wp_next_scheduled( 'tm_mod_weekly' ) ) {
		wp_clear_scheduled_hook( 'tm_mod_weekly' );
	}
	if ( ! wp_next_scheduled( 'tm_mod_daily' ) ) {
		$next = new DateTime( 'today 20:00', wp_timezone() );
		if ( $next->getTimestamp() <= time() ) {
			$next->modify( '+1 day' );
		}
		wp_schedule_event( $next->getTimestamp(), 'daily', 'tm_mod_daily' );
	}
	if ( ! wp_next_scheduled( 'tm_mod_overdue' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'tm_mod_overdue' );
	}
} );

add_action( 'tm_mod_overdue', 'tm_mod_send_overdue' );

function tm_mod_colors() {
	return array(
		'gruen'  => array( 'GRÜN', '#15803d' ),
		'gelb'   => array( 'GELB', '#a16207' ),
		'rot'    => array( 'ROT', '#b91c1c' ),
		'email'  => array( 'E-MAIL OFFEN', '#1d4ed8' ),
		'warten' => array( 'WARTET AUF SIE', '#7c3aed' ),
		'offline' => array( 'VON IHNEN OFFLINE GENOMMEN', '#52525b' ),
	);
}

add_action( 'tm_mod_daily', 'tm_mod_daily_mail' );
/** Täglich 20:00: alle neuen Anzeigen seit der letzten Tagesmail, mit Einmal-Links „Veröffentlichen“ / „Zurück an Autor“. */
function tm_mod_daily_mail() {
	tm_mod_send_overdue();
	$since = (int) get_option( 'tm_mod_daily_last', time() - DAY_IN_SECONDS );
	update_option( 'tm_mod_daily_last', time(), false );
	$ids = array();
	foreach ( tm_mod_log_entries() as $e ) {
		if ( $e['t'] > $since && in_array( $e['ctx'], array( 'neu', 'bearbeitet' ), true ) ) {
			$ids[ $e['id'] ] = 1;
		}
	}
	$items = array();
	foreach ( array_keys( $ids ) as $id ) {
		$p = get_post( $id );
		$m = $p ? get_post_meta( $id, TM_MOD_META, true ) : '';
		if ( $p && 'trash' !== $p->post_status && is_array( $m ) ) {
			$items[] = array( $p, $m );
		}
	}
	if ( ! $items ) {
		return; // ohne neue Anzeigen keine Mail
	}
	$order = array( 'warten' => 0, 'gelb' => 1, 'rot' => 2, 'email' => 3, 'gruen' => 4 );
	usort( $items, function ( $a, $b ) use ( $order ) { return ( $order[ $a[1]['ampel'] ] ?? 9 ) <=> ( $order[ $b[1]['ampel'] ] ?? 9 ); } );
	$count = array_count_values( array_map( function ( $i ) { return $i[1]['ampel']; }, $items ) );
	$col   = tm_mod_colors();
	$btn   = function ( $url, $label, $bg ) {
		return '<a href="' . esc_url( $url ) . '" style="display:inline-block;padding:9px 16px;margin:8px 8px 0 0;border-radius:6px;background:' . $bg . ';color:#fff;text-decoration:none;font-weight:bold;font-size:14px">' . esc_html( $label ) . '</a>';
	};
	$h  = '<h1 style="font-size:20px;margin:0 0 4px">Neue Anzeigen seit ' . esc_html( wp_date( 'd.m. H:i', $since ) ) . '</h1>';
	$h .= '<p style="margin:0 0 16px;color:#555">' . (int) ( $count['gruen'] ?? 0 ) . ' grün · ' . (int) ( $count['gelb'] ?? 0 ) . ' gelb · ' . (int) ( $count['rot'] ?? 0 ) . ' rot' . ( ! empty( $count['warten'] ) ? ' · ' . (int) $count['warten'] . ' warten auf Sie' : '' ) . ( ! empty( $count['email'] ) ? ' · ' . (int) $count['email'] . ' warten auf E-Mail-Bestätigung' : '' ) . '. Die Buttons funktionieren je einmal und 7 Tage lang; vor dem Ausführen kommt eine Bestätigungsseite.</p>';
	foreach ( $items as $it ) {
		list( $p, $m ) = $it;
		$c   = $col[ $m['ampel'] ] ?? array( strtoupper( $m['ampel'] ), '#555' );
		$cat = tm_listing_cat( $p->ID );
		$u   = get_userdata( $p->post_author );
		$st  = get_post_status_object( $p->post_status );
		$h  .= '<div style="background:#fff;border:1px solid #ddd;border-left:5px solid ' . $c[1] . ';border-radius:8px;padding:12px 16px;margin:0 0 12px">';
		$h  .= '<div style="font-size:12px;font-weight:bold;color:' . $c[1] . '">' . esc_html( $c[0] ) . ' · ' . esc_html( $st ? $st->label : $p->post_status ) . '</div>';
		$h  .= '<div style="font-size:17px;font-weight:bold;margin:2px 0"><a style="color:#111" href="' . esc_url( 'publish' === $p->post_status ? get_permalink( $p ) : admin_url( 'post.php?action=edit&post=' . $p->ID ) ) . '">' . esc_html( $p->post_title ) . '</a></div>';
		$h  .= '<div style="font-size:13px;color:#555">#' . (int) $p->ID . ( $cat ? ' · ' . esc_html( $cat->name ) : '' ) . ( $u ? ' · ' . esc_html( $u->user_login ) : '' ) . '</div>';
		if ( $m['gruende'] ) {
			$h .= '<div style="font-size:14px;margin-top:6px"><strong>Grund:</strong> ' . esc_html( implode( '; ', $m['gruende'] ) ) . '</div>';
		}
		$h .= '<div style="font-size:14px;color:#333;margin-top:6px">' . esc_html( wp_trim_words( wp_strip_all_tags( $p->post_content ), 45, ' …' ) ) . '</div>';
		if ( 'publish' !== $p->post_status ) {
			$h .= $btn( tm_mod_token( $p->ID, 'freigeben' ), 'Veröffentlichen', '#15803d' );
		}
		$h .= $btn( tm_mod_token( $p->ID, 'zurueck' ), 'Zurück an Autor', '#52525b' );
		$h .= '</div>';
	}
	$h .= '<p style="font-size:13px;color:#555">Alles im Überblick: <a href="' . esc_url( admin_url( 'edit.php?post_type=' . TM_PT . '&page=tm-moderation' ) ) . '">Kleinanzeigen → Moderation</a></p>';
	tm_mod_mail_html( tm_admin_email(), 'Neue Anzeigen heute: ' . count( $items ) . ' (' . (int) ( $count['gelb'] ?? 0 ) . ' gelb, ' . (int) ( $count['rot'] ?? 0 ) . ' rot)', $h );
}

/* ------------------------------------------------------------------ Einmal-Links aus der Tagesmail */

function tm_mod_tokens_all() {
	$a = get_option( 'tm_mod_tokens' );
	$a = is_array( $a ) ? $a : array();
	return array_filter( $a, function ( $t ) { return (int) $t['exp'] > time(); } );
}

function tm_mod_token( $post_id, $act ) {
	$tok = wp_generate_password( 32, false );
	$all = tm_mod_tokens_all();
	$all[ wp_hash( $tok ) ] = array( 'id' => (int) $post_id, 'act' => $act, 'exp' => time() + 7 * DAY_IN_SECONDS );
	update_option( 'tm_mod_tokens', $all, false );
	return add_query_arg( 'tm_mod', $tok, home_url( '/' ) );
}

/** Nach einer Entscheidung gelten alle übrigen Links derselben Anzeige nicht mehr. */
function tm_mod_drop_tokens( $post_id ) {
	$all = tm_mod_tokens_all();
	$new = array_filter( $all, function ( $t ) use ( $post_id ) { return (int) $t['id'] !== (int) $post_id; } );
	if ( count( $new ) !== count( $all ) || count( $all ) !== count( (array) get_option( 'tm_mod_tokens', array() ) ) ) {
		update_option( 'tm_mod_tokens', $new, false );
	}
}

function tm_mod_page( $title, $html ) {
	status_header( 200 );
	nocache_headers();
	echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html( $title ) . ' – Taximarkt</title></head>';
	echo '<body style="margin:0;padding:24px 16px;background:#f4f4f5;font:16px/1.5 Arial,sans-serif;color:#111"><div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px 24px"><h1 style="font-size:20px;margin:0 0 12px">' . esc_html( $title ) . '</h1>' . $html . '</div></body></html>'; // phpcs:ignore
	exit;
}

add_action( 'template_redirect', function () {
	if ( empty( $_REQUEST['tm_mod'] ) ) { // phpcs:ignore
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	$tok  = sanitize_text_field( wp_unslash( $_REQUEST['tm_mod'] ) ); // phpcs:ignore
	$all  = tm_mod_tokens_all();
	$key  = wp_hash( $tok );
	$back = '<p><a href="' . esc_url( admin_url( 'edit.php?post_type=' . TM_PT . '&page=tm-moderation' ) ) . '">Zur Moderation im Backend</a></p>';
	if ( ! isset( $all[ $key ] ) ) {
		tm_mod_page( 'Link nicht mehr gültig', '<p>Dieser Link wurde schon benutzt, ist abgelaufen oder für diese Anzeige wurde bereits entschieden.</p>' . $back );
	}
	$t = $all[ $key ];
	$p = get_post( $t['id'] );
	if ( ! $p || 'trash' === $p->post_status ) {
		tm_mod_page( 'Anzeige nicht gefunden', $back );
	}
	$m      = get_post_meta( $p->ID, TM_MOD_META, true );
	$a      = is_array( $m ) ? $m['ampel'] : '';
	$offl   = 'zurueck' === $t['act'] && ! in_array( $a, array( 'gelb', 'rot' ), true );
	$label  = 'freigeben' === $t['act'] ? 'Jetzt veröffentlichen' : ( $offl ? 'Offline nehmen und Autor informieren' : 'Zurück an den Autor (mit E-Mail)' );
	$err    = '';
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		$reason = sanitize_textarea_field( wp_unslash( $_POST['grund'] ?? '' ) ); // phpcs:ignore
		$err    = tm_mod_decide( $p->ID, $t['act'], $reason, 'Tagesmail-Link' );
		if ( '' === $err ) {
			tm_mod_page( 'Erledigt', '<p><strong>' . esc_html( $p->post_title ) . '</strong>: ' . esc_html( tm_mod_act_labels()[ $offl ? 'offline' : $t['act'] ] ) . '.</p><p>Die Entscheidung steht im Protokoll.</p>' . $back );
		}
	}
	$c  = tm_mod_colors()[ $a ] ?? array( strtoupper( $a ), '#555' );
	$h  = '<p style="font-size:13px;font-weight:bold;color:' . $c[1] . ';margin:0">' . esc_html( $c[0] ) . '</p><p style="font-size:18px;font-weight:bold;margin:2px 0 8px">' . esc_html( $p->post_title ) . '</p>';
	if ( is_array( $m ) && $m['gruende'] ) {
		$h .= '<p style="font-size:14px"><strong>Grund:</strong> ' . esc_html( implode( '; ', $m['gruende'] ) ) . '</p>';
	}
	if ( $err ) {
		$h .= '<p style="color:#b91c1c"><strong>' . esc_html( $err ) . '</strong></p>';
	}
	$h .= '<form method="post"><input type="hidden" name="tm_mod" value="' . esc_attr( $tok ) . '">';
	if ( 'zurueck' === $t['act'] ) {
		$h .= '<label style="display:block;font-size:14px;margin:8px 0 4px">' . ( $offl ? 'Grund für den Autor (Pflicht):' : 'Zusätzlicher Hinweis an den Autor (freiwillig):' ) . '</label><textarea name="grund" rows="3" style="width:100%;box-sizing:border-box;font:inherit"' . ( $offl ? ' required' : '' ) . '></textarea>';
	}
	$h .= '<button style="margin-top:12px;padding:10px 18px;border:0;border-radius:6px;background:' . ( 'freigeben' === $t['act'] ? '#15803d' : '#52525b' ) . ';color:#fff;font:inherit;font-weight:bold;cursor:pointer">' . esc_html( $label ) . '</button></form>';
	tm_mod_page( 'freigeben' === $t['act'] ? 'Anzeige veröffentlichen?' : 'Anzeige zurück an den Autor?', $h );
}, 0 );

/* ------------------------------------------------------------------ Backend */

if ( is_admin() ) {
	add_action( 'admin_menu', function () {
		add_submenu_page( 'edit.php?post_type=' . TM_PT, 'Moderation', 'Moderation', 'edit_others_posts', 'tm-moderation', 'tm_mod_admin_page' );
		add_options_page( 'Moderation', 'Moderation', 'manage_options', 'tm-moderation-settings', 'tm_mod_settings_page' );
	} );
}

function tm_mod_ampel_label( $a ) {
	$l = tm_mod_colors() + array(
		'freigeben' => array( 'ENTSCHEIDUNG: VERÖFFENTLICHT', '#111' ),
		'zurueck'   => array( 'ENTSCHEIDUNG: ZURÜCK AN AUTOR', '#111' ),
		'offline'   => array( 'ENTSCHEIDUNG: OFFLINE', '#111' ),
		'loeschen'  => array( 'ENTSCHEIDUNG: GELÖSCHT', '#111' ),
		'mail'      => array( 'MAIL', '#555' ),
	);
	$x = isset( $l[ $a ] ) ? $l[ $a ] : array( $a, '#555' );
	return '<strong style="color:' . $x[1] . '">' . esc_html( $x[0] ) . '</strong>';
}

function tm_mod_admin_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'edit.php?post_type=' . TM_PT . '&page=tm-moderation' ) );
}

function tm_mod_admin_page() {
	$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'anzeigen'; // phpcs:ignore
	echo '<div class="wrap"><h1>Moderation</h1>';
	echo '<p>Jede Anzeige wird beim Absenden und bei jeder Bearbeitung automatisch geprüft. <strong>Sie haben das letzte Wort:</strong> Ihre Entscheidung gilt vor der automatischen Prüfung. Die Hinweis-Mail bei GELB geht erst nach 2 Stunden an den Autor. Begriffe ändern: <a href="' . esc_url( admin_url( 'options-general.php?page=tm-moderation-settings' ) ) . '">Einstellungen → Moderation</a>.</p>';
	if ( isset( $_GET['tm_done'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-success is-dismissible"><p>Anzeige #' . (int) $_GET['tm_done'] . ': ' . esc_html( wp_unslash( $_GET['tm_text'] ?? '' ) ) . '</p></div>'; // phpcs:ignore
	}
	if ( isset( $_GET['tm_err'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-error"><p>' . esc_html( wp_unslash( $_GET['tm_err'] ) ) . '</p></div>'; // phpcs:ignore
	}
	echo '<nav class="nav-tab-wrapper" style="margin-bottom:12px"><a class="nav-tab' . ( 'protokoll' !== $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( tm_mod_admin_url() ) . '">Anzeigen</a><a class="nav-tab' . ( 'protokoll' === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( tm_mod_admin_url( array( 'tab' => 'protokoll' ) ) ) . '">Protokoll (wer, wann, was)</a></nav>';
	if ( 'protokoll' === $tab ) {
		tm_mod_protocol();
	} else {
		tm_mod_listing_cards();
	}
	if ( tm_mod_is_staging() ) {
		echo '<h2>E-Mails (nur Staging-Protokoll)</h2><p>Auf Staging geht jede E-Mail nur an die Admin-Adresse (Betreff mit [STAGING]); hier steht der ursprüngliche Empfänger.</p>';
		foreach ( array_reverse( (array) get_option( 'tm_mod_maillog', array() ) ) as $m ) {
			$html = false !== stripos( $m['body'], '<html' );
			echo '<details style="background:#fff;border:1px solid #ddd;padding:8px 12px;margin:6px 0"><summary><strong>' . esc_html( $m['subject'] ) . '</strong> → ' . esc_html( $m['to'] ) . ' · ' . esc_html( wp_date( 'd.m. H:i:s', $m['t'] ) ) . ( $m['sent'] ? '' : ' · <em>nicht versendet</em>' ) . '</summary>' . ( $html ? '<iframe sandbox style="width:100%;height:640px;border:0" srcdoc="' . esc_attr( $m['body'] ) . '"></iframe>' : '<pre style="white-space:pre-wrap;font:13px/1.5 monospace">' . esc_html( $m['body'] ) . '</pre>' ) . '</details>';
		}
	}
	echo '</div>';
}

/** Alle geprüften Anzeigen als Karten: Text, Bilder, Grund, Entscheidung, Buttons. */
function tm_mod_listing_cards() {
	// Einträge von vor der Übersicht bekommen das Filterfeld nachgetragen.
	foreach ( get_posts( array( 'post_type' => TM_PT, 'post_status' => 'any', 'posts_per_page' => 200, 'fields' => 'ids', 'meta_query' => array( array( 'key' => TM_MOD_META, 'compare' => 'EXISTS' ), array( 'key' => TM_MOD_AMPEL, 'compare' => 'NOT EXISTS' ) ) ) ) as $id ) { // phpcs:ignore
		$m = get_post_meta( $id, TM_MOD_META, true );
		update_post_meta( $id, TM_MOD_AMPEL, is_array( $m ) ? $m['ampel'] : '' );
	}
	$filter = isset( $_GET['ampel'] ) ? sanitize_key( $_GET['ampel'] ) : ''; // phpcs:ignore
	$paged  = max( 1, (int) ( $_GET['paged'] ?? 1 ) ); // phpcs:ignore
	$counts = array();
	foreach ( array( 'warten', 'gelb', 'rot', 'email', 'gruen', 'offline' ) as $k ) {
		$counts[ $k ] = count( get_posts( array( 'post_type' => TM_PT, 'post_status' => array( 'publish', 'pending', 'draft', TM_EXPIRED ), 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => TM_MOD_AMPEL, 'meta_value' => $k ) ) ); // phpcs:ignore
	}
	echo '<p>';
	foreach ( array( '' => 'Alle', 'warten' => 'Wartet auf Sie', 'gelb' => 'Gelb', 'rot' => 'Rot', 'email' => 'E-Mail offen', 'gruen' => 'Grün', 'offline' => 'Offline genommen' ) as $k => $l ) {
		echo '<a class="button' . ( $filter === $k ? ' button-primary' : '' ) . '" href="' . esc_url( tm_mod_admin_url( array( 'ampel' => $k ) ) ) . '">' . esc_html( $l ) . ( $k ? ' (' . (int) $counts[ $k ] . ')' : '' ) . '</a> ';
	}
	echo '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:8px 0 16px"><input type="hidden" name="action" value="tm_mod_recheck">' . wp_nonce_field( 'tm_mod_recheck', '_wpnonce', true, false ) . '<label>Anzeige-ID neu prüfen: <input type="number" name="id" min="1" style="width:110px"></label> <button class="button">Prüfen</button></form>';

	$q = new WP_Query( array(
		'post_type'      => TM_PT,
		'post_status'    => array( 'publish', 'pending', 'draft', TM_EXPIRED ),
		'posts_per_page' => 20,
		'paged'          => $paged,
		'orderby'        => 'modified',
		'order'          => 'DESC',
		'meta_query'     => array( $filter ? array( 'key' => TM_MOD_AMPEL, 'value' => $filter ) : array( 'key' => TM_MOD_AMPEL, 'compare' => 'EXISTS' ) ), // phpcs:ignore
	) );
	if ( ! $q->have_posts() ) {
		echo '<p>Keine Anzeigen in dieser Ansicht.</p>';
		return;
	}
	echo '<style>.tmm{background:#fff;border:1px solid #dcdcde;border-left-width:5px;border-radius:6px;padding:12px 16px;margin:0 0 12px;display:flex;gap:16px;flex-wrap:wrap}.tmm-main{flex:1 1 420px;min-width:0}.tmm-img{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0}.tmm-img img{width:84px;height:84px;object-fit:cover;border-radius:4px;border:1px solid #ddd}.tmm-act{flex:0 0 240px;display:flex;flex-direction:column;gap:8px}.tmm-act form{margin:0}.tmm-act .button{width:100%;text-align:center}.tmm-text{white-space:pre-wrap;background:#f6f7f7;padding:8px 10px;border-radius:4px;max-height:220px;overflow:auto;font-size:13px}.tmm small{color:#646970}</style>';
	$col = tm_mod_colors();
	foreach ( $q->posts as $p ) {
		$m   = get_post_meta( $p->ID, TM_MOD_META, true );
		$m   = is_array( $m ) ? $m : array( 'ampel' => '', 'gruende' => array() );
		$a   = $m['ampel'];
		$c   = $col[ $a ] ?? array( strtoupper( $a ), '#555' );
		$cat = tm_listing_cat( $p->ID );
		$u   = get_userdata( $p->post_author );
		$st  = get_post_status_object( $p->post_status );
		$dec = get_post_meta( $p->ID, TM_MOD_DEC, true );
		$due = (int) get_post_meta( $p->ID, TM_MOD_DUE, true );
		echo '<div class="tmm" style="border-left-color:' . esc_attr( $c[1] ) . '"><div class="tmm-main">';
		echo '<div><strong style="color:' . esc_attr( $c[1] ) . '">' . esc_html( $c[0] ) . '</strong> · ' . esc_html( $st ? $st->label : $p->post_status ) . ' · <small>geprüft ' . esc_html( isset( $m['zeit'] ) ? wp_date( 'd.m.Y H:i', $m['zeit'] ) : '' ) . '</small></div>';
		echo '<h3 style="margin:4px 0">' . esc_html( $p->post_title ) . ' <small>#' . (int) $p->ID . '</small></h3>';
		echo '<div><small>' . ( $cat ? esc_html( $cat->name ) . ' · ' : '' ) . ( $u ? 'von <a href="' . esc_url( admin_url( 'user-edit.php?user_id=' . $u->ID ) ) . '">' . esc_html( $u->user_login ) . '</a> (' . esc_html( $u->user_email ) . ')' : 'unbekannter Autor' ) . ' · erstellt ' . esc_html( get_the_date( 'd.m.Y H:i', $p ) ) . ' · <a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">im Editor</a>' . ( 'publish' === $p->post_status ? ' · <a href="' . esc_url( get_permalink( $p ) ) . '" target="_blank">ansehen</a>' : '' ) . '</small></div>';
		if ( $m['gruende'] ) {
			echo '<p style="margin:8px 0"><strong>Grund:</strong> ' . esc_html( implode( '; ', $m['gruende'] ) ) . '</p>';
		}
		$imgs = tm_listing_images( $p->ID );
		if ( $imgs ) {
			echo '<div class="tmm-img">';
			foreach ( $imgs as $aid ) {
				$alt = (string) get_post_meta( $aid, '_wp_attachment_image_alt', true );
				echo '<a href="' . esc_url( wp_get_attachment_url( $aid ) ) . '" target="_blank" title="' . esc_attr( basename( (string) get_attached_file( $aid ) ) . ( $alt ? ' · Alt: ' . $alt : '' ) ) . '">' . wp_get_attachment_image( $aid, 'thumbnail' ) . '</a>';
			}
			echo '</div><small>Bilder-Bestätigung: ' . ( get_post_meta( $p->ID, TM_MOD_IMG_OK, true ) ? 'ja' : 'nein' ) . '</small>';
		}
		echo '<div class="tmm-text">' . esc_html( wp_strip_all_tags( $p->post_content ) ) . '</div>';
		if ( is_array( $dec ) ) {
			echo '<p style="margin:8px 0 0"><small><strong>Ihre Entscheidung:</strong> ' . esc_html( tm_mod_act_labels()[ $dec['act'] ] ?? $dec['act'] ) . ' – ' . esc_html( $dec['wer'] ) . ', ' . esc_html( wp_date( 'd.m.Y H:i', $dec['t'] ) ) . ( $dec['grund'] ? ' – „' . esc_html( $dec['grund'] ) . '“' : '' ) . '</small></p>';
		}
		if ( $due ) {
			echo '<p style="margin:8px 0 0;color:#a16207"><strong>Hinweis-Mail an den Autor geht um ' . esc_html( wp_date( 'H:i', $due ) ) . ' Uhr raus</strong> – außer Sie entscheiden vorher.</p>';
		}
		echo '</div><div class="tmm-act">';
		$form = function ( $act, $label, $cls, $reason = '' ) use ( $p ) {
			$r = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tm_mod_act"><input type="hidden" name="id" value="' . (int) $p->ID . '"><input type="hidden" name="act" value="' . esc_attr( $act ) . '">' . wp_nonce_field( 'tm_mod_act_' . $p->ID, '_wpnonce', true, false );
			if ( $reason ) {
				$r .= '<textarea name="grund" rows="2" style="width:100%;margin-bottom:4px" placeholder="' . esc_attr( $reason ) . '"' . ( 'offline' === $act ? ' required' : '' ) . '></textarea>';
			}
			$confirm = 'loeschen' === $act ? ' onclick="return confirm(\'Anzeige in den Papierkorb legen?\')"' : '';
			return $r . '<button class="button ' . $cls . '"' . $confirm . '>' . esc_html( $label ) . '</button></form>';
		};
		if ( 'publish' === $p->post_status ) {
			echo $form( 'offline', 'Offline nehmen', '', 'Kurze Begründung (geht an den Autor)' ); // phpcs:ignore
		} elseif ( TM_EXPIRED !== $p->post_status ) {
			echo $form( 'freigeben', 'Trotzdem veröffentlichen', 'button-primary' ); // phpcs:ignore
			if ( in_array( $a, array( 'gelb', 'rot' ), true ) ) {
				echo $form( 'zurueck', 'Zurück an Autor', '', 'Zusätzlicher Hinweis (freiwillig)' ); // phpcs:ignore
			} elseif ( 'warten' === $a ) {
				echo $form( 'offline', 'Zurück an Autor', '', 'Kurze Begründung (geht an den Autor)' ); // phpcs:ignore
			}
			if ( 'rot' === $a ) {
				echo $form( 'loeschen', 'Löschen (Spam)', 'button-link-delete' ); // phpcs:ignore
			}
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tm_mod_recheck"><input type="hidden" name="id" value="' . (int) $p->ID . '">' . wp_nonce_field( 'tm_mod_recheck', '_wpnonce', true, false ) . '<button class="button-link">neu prüfen</button></form>';
		echo '</div></div>';
	}
	$pages = (int) $q->max_num_pages;
	if ( $pages > 1 ) {
		echo '<p>';
		for ( $i = 1; $i <= $pages; $i++ ) {
			echo $i === $paged ? '<strong style="margin-right:8px">' . (int) $i . '</strong>' : '<a style="margin-right:8px" href="' . esc_url( tm_mod_admin_url( array( 'ampel' => $filter, 'paged' => $i ) ) ) . '">' . (int) $i . '</a>';
		}
		echo '</p>';
	}
}

/** Protokoll: jede Prüfung und jede Entscheidung (wer, wann, was). */
function tm_mod_protocol() {
	$ctx = array( 'neu' => 'neu', 'bearbeitet' => 'bearbeitet', 'bestaetigt' => 'nach E-Mail-Bestätigung', 'admin' => 'von Hand neu geprüft', 'betreiber' => 'Ihre Entscheidung', 'auto' => 'automatisch' );
	echo '<p>Letzte ' . (int) TM_MOD_KEEP . ' Tage, neueste zuerst.</p><table class="widefat striped"><thead><tr><th>Wann</th><th>Wer</th><th>Anzeige</th><th>Was</th><th>Grund / Begründung</th><th>Anlass</th></tr></thead><tbody>';
	$n = 0;
	foreach ( array_reverse( tm_mod_log_entries() ) as $e ) {
		if ( ++$n > 500 ) {
			break;
		}
		$exists = get_post( $e['id'] );
		echo '<tr><td>' . esc_html( wp_date( 'd.m.Y H:i', $e['t'] ) ) . '</td><td>' . esc_html( $e['wer'] ?? 'automatisch' ) . '</td>';
		echo '<td>' . ( $exists ? '<a href="' . esc_url( get_edit_post_link( $e['id'] ) ) . '">' . esc_html( $e['titel'] ) . '</a>' : esc_html( $e['titel'] ) . ' <em>(gelöscht)</em>' ) . ' <span class="description">#' . (int) $e['id'] . '</span></td>';
		echo '<td>' . tm_mod_ampel_label( $e['ampel'] ) . '</td><td>' . esc_html( $e['grund'] ) . '</td><td>' . esc_html( $ctx[ $e['ctx'] ] ?? $e['ctx'] ) . '</td></tr>'; // phpcs:ignore
	}
	if ( ! $n ) {
		echo '<tr><td colspan="6">Noch keine Einträge.</td></tr>';
	}
	echo '</tbody></table>';
}

add_action( 'admin_post_tm_mod_recheck', function () {
	if ( ! current_user_can( 'edit_others_posts' ) || ! check_admin_referer( 'tm_mod_recheck' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	$id  = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore
	$res = $id && TM_PT === get_post_type( $id ) ? tm_mod_run( $id, 'admin' ) : '';
	$c   = tm_mod_colors()[ $res ] ?? array( $res ? $res : 'nicht gefunden' );
	wp_safe_redirect( tm_mod_admin_url( array( 'tm_done' => $id, 'tm_text' => rawurlencode( 'neu geprüft – ' . $c[0] ) ) ) );
	exit;
} );

/** Buttons in der Übersicht: Trotzdem veröffentlichen / Zurück an Autor / Offline nehmen / Löschen. */
add_action( 'admin_post_tm_mod_act', function () {
	$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore
	if ( ! current_user_can( 'edit_others_posts' ) || ! check_admin_referer( 'tm_mod_act_' . $id ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	$act    = sanitize_key( $_POST['act'] ?? '' ); // phpcs:ignore
	$reason = sanitize_textarea_field( wp_unslash( $_POST['grund'] ?? '' ) ); // phpcs:ignore
	$err    = tm_mod_decide( $id, $act, $reason );
	$back   = wp_get_referer() ? wp_get_referer() : tm_mod_admin_url();
	$back   = remove_query_arg( array( 'tm_done', 'tm_text', 'tm_err' ), $back );
	wp_safe_redirect( $err ? add_query_arg( 'tm_err', rawurlencode( $err ), $back ) : add_query_arg( array( 'tm_done' => $id, 'tm_text' => rawurlencode( tm_mod_act_labels()[ $act ] ?? $act ) ), $back ) );
	exit;
} );

function tm_mod_settings_page() {
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && check_admin_referer( 'tm_mod_settings' ) && current_user_can( 'manage_options' ) ) {
		$new = array();
		foreach ( array( 'risk', 'spam', 'trash' ) as $k ) {
			$new[ $k ] = sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ); // phpcs:ignore
		}
		if ( ! empty( $_POST['reset'] ) ) { // phpcs:ignore
			delete_option( TM_MOD_OPT );
		} else {
			update_option( TM_MOD_OPT, $new, false );
		}
		echo '<div class="notice notice-success"><p>Gespeichert.</p></div>';
	}
	$s = tm_mod_settings();
	echo '<div class="wrap"><h1>Moderation – Begriffe</h1><form method="post">' . wp_nonce_field( 'tm_mod_settings', '_wpnonce', true, false );
	echo '<p>Ein Begriff je Zeile. Groß-/Kleinschreibung, Umlaute (ä = ae) und Bindestriche/Leerzeichen sind egal. Wortteile treffen auch längere Wörter („verkauf“ findet „verkaufe“, „Verkauf“, „verkauft“).<br>';
	echo '<code>konzession verkauf</code> = beide Wörter nah beieinander (bis 2 Wörter dazwischen, Reihenfolge egal) · <code>preisvorstellung + konzession|genehmigung</code> = beides irgendwo in der Anzeige (<code>|</code> = eines davon genügt) · Begriffe mit „ohne fahrzeug“ zählen in Jobs-Kategorien nie · Zeilen mit <code>#</code> sind Kommentare.</p>';
	echo '<h2>Risiko-Begriffe Konzession (→ GELB, zurück an den Autor)</h2><textarea name="risk" rows="14" class="large-text code">' . esc_textarea( $s['risk'] ) . '</textarea>';
	echo '<h2>Spam-Wörter (→ ROT)</h2><textarea name="spam" rows="8" class="large-text code">' . esc_textarea( $s['spam'] ) . '</textarea>';
	echo '<h2>Wegwerf-E-Mail-Domains (→ ROT)</h2><textarea name="trash" rows="8" class="large-text code">' . esc_textarea( $s['trash'] ) . '</textarea>';
	echo '<p>Feste Regeln (→ ROT): 2 oder mehr Links auf fremde Seiten, Telefonnummer im Titel, Text fast nur in Großbuchstaben, mehr als 3 Anzeigen in 10 Minuten.</p>';
	echo '<p><button class="button button-primary">Speichern</button> <button class="button" name="reset" value="1" onclick="return confirm(\'Alle drei Listen auf die Vorgaben zurücksetzen?\')">Vorgaben wiederherstellen</button></p></form></div>';
}

/* ------------------------------------------------------------------ Staging: Mail-Protokoll */

function tm_mod_is_staging() {
	return false !== strpos( home_url( '/' ), '/franklin' );
}

if ( tm_mod_is_staging() ) {
	/**
	 * Staging: JEDE Mail geht nur an die Admin-Adresse, nie an echte Nutzer.
	 * Betreff beginnt mit [STAGING], der ursprüngliche Empfänger steht oben im Text. Cc/Bcc werden entfernt.
	 */
	add_filter( 'wp_mail', function ( $atts ) {
		$admin = tm_admin_email();
		$to    = is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : (string) $atts['to'];
		if ( 0 !== strpos( (string) $atts['subject'], '[STAGING]' ) ) {
			$atts['subject'] = '[STAGING] ' . $atts['subject'];
		}
		$note = 'Testmail von Staging (/franklin) – ursprünglich an: ' . $to;
		if ( false !== stripos( (string) $atts['message'], '<body' ) ) {
			$atts['message'] = preg_replace( '/<body([^>]*)>/i', '<body$1><p style="background:#fef3c7;padding:8px 12px;font:13px Arial,sans-serif;margin:0 0 12px">' . esc_html( $note ) . '</p>', $atts['message'], 1 );
		} else {
			$atts['message'] = $note . "\n\n" . $atts['message'];
		}
		$atts['to'] = $admin;
		$h          = is_array( $atts['headers'] ) ? $atts['headers'] : preg_split( '/\r?\n/', (string) $atts['headers'] );
		$atts['headers'] = array_values( array_filter( $h, function ( $l ) { return $l && ! preg_match( '/^\s*b?cc\s*:/i', $l ); } ) );

		$log   = (array) get_option( 'tm_mod_maillog', array() );
		$log[] = array( 't' => time(), 'to' => $to, 'an' => $admin, 'subject' => $atts['subject'], 'body' => $atts['message'], 'sent' => true, 'headers' => $atts['headers'] );
		update_option( 'tm_mod_maillog', array_slice( $log, -40 ), false );
		return $atts;
	}, PHP_INT_MAX );
}
