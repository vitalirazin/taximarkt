<?php
/**
 * Rechtliches im Theme:
 * - Werbeformate, Buchung nur als Unternehmer (§ 14 BGB) außer Top-Anzeige
 * - Sprachauswahl ohne Google, bis jemand eine Sprache wählt
 * - Hinweis „So sortieren wir Anzeigen“ (UWG § 5b)
 * - Löschfristen für Anfragen und unbestätigte Newsletter-Anmeldungen
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------ Werbeformate */

/** Format-Schlüssel => [Name, Platzierung, Geeignet für]. Preise: Customizer → Taximarkt → Preise. */
function tm_werbe_formats() {
	return array(
		'top'         => array( 'Top-Anzeige', '30 Tage oben in Liste und Kategorie, auf der Startseite', 'Fahrzeuge, Betriebe, Jobs' ),
		'premium'     => array( 'Premium-Eintrag Dienstleister', 'Ganz oben im Verzeichnis, Startseite „Dienstleister“', 'Werkstätten, Kanzleien, Versicherungen' ),
		'leaderboard' => array( 'Leaderboard 970 × 90', 'Oben auf Start- und Listenseiten', 'Reichweite' ),
		'billboard'   => array( 'Billboard 970 × 250', 'Startseite, zwischen den Abschnitten', 'Markenauftritt' ),
		'rectangle'   => array( 'Medium Rectangle 300 × 250', 'In der Anzeigenliste und Seitenleiste', 'Gezielt nach Kategorie' ),
		'sky'         => array( 'Skyscraper 300 × 600', 'Seitenleiste der Anzeigen', 'Desktop' ),
		'artikel'     => array( 'Artikel-Banner 728 × 90', 'In News-Artikeln', 'Fachpublikum' ),
		'katspons'    => array( 'Kategorie-Sponsoring', 'Ihr Logo in einer Kategorie, z. B. Werkstatt', 'Exklusiv je Kategorie' ),
		'nlspons'     => array( 'Newsletter-Sponsor', 'Präsentiert-von im Taxi-Briefing', 'Wöchentlich' ),
		'ratgeber'    => array( 'Ratgeber-Beitrag', 'Gekennzeichneter Fachbeitrag mit Link', 'Dauerhaft' ),
	);
}

/** Formate, die auch Verbraucher buchen können (Preis brutto). */
function tm_werbe_b2c_keys() {
	return array( 'top' );
}

/**
 * Werbeanfrage: Für alle Formate außer der Top-Anzeige sind Firmenname und die Bestätigung
 * „Ich buche als Unternehmer“ Pflicht. Läuft vor dem Formular-Handler im Core-Plugin (Priorität 10).
 */
add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['tm_action'] ) || 'form_werben' !== $_POST['tm_action'] ) { // phpcs:ignore
		return;
	}
	$form = sanitize_text_field( wp_unslash( $_POST['werbeform'] ?? '' ) ); // phpcs:ignore
	$b2c  = array();
	foreach ( tm_werbe_b2c_keys() as $k ) {
		$b2c[] = tm_werbe_formats()[ $k ][0];
	}
	$is_b2b = ! in_array( $form, $b2c, true );
	$unt    = ! empty( $_POST['unternehmer'] ); // phpcs:ignore
	$firma  = trim( sanitize_text_field( wp_unslash( $_POST['firma'] ?? '' ) ) ); // phpcs:ignore
	if ( $is_b2b && ( ! $unt || '' === $firma ) ) {
		tm_redirect( tm_back_url() . '#anfrage', 'b2b_missing' );
	}
	// Bestätigung in der gespeicherten Anfrage festhalten.
	$line = $unt ? 'Bucht als Unternehmer (§ 14 BGB): ja – bestätigt am ' . wp_date( 'd.m.Y H:i' ) : 'Bucht als Unternehmer: nein (Top-Anzeige, Endpreis inkl. USt.)';
	$_POST['text'] = wp_slash( $line . "\n\n" . wp_unslash( $_POST['text'] ?? '' ) ); // phpcs:ignore
}, 5 );

/* ------------------------------------------------------------ Sprachauswahl */

/** Sprachen der Auswahl (aus den GTranslate-Einstellungen), Muttersprachliche Namen. */
function tm_lang_list() {
	$names = array(
		'de' => 'Deutsch',
		'en' => 'English',
		'ar' => 'العربية',
		'fa' => 'فارسی',
		'ru' => 'Русский',
		'es' => 'Español',
		'tr' => 'Türkçe',
		'pl' => 'Polski',
		'uk' => 'Українська',
		'fr' => 'Français',
		'it' => 'Italiano',
	);
	$opt   = get_option( 'GTranslate' );
	$langs = is_array( $opt ) && ! empty( $opt['incl_langs'] ) ? (array) $opt['incl_langs'] : array( 'de', 'en', 'ar', 'fa', 'ru', 'es', 'tr' );
	$out   = array( 'de' => 'Deutsch' );
	foreach ( $langs as $l ) {
		if ( isset( $names[ $l ] ) ) {
			$out[ $l ] = $names[ $l ];
		}
	}
	return $out;
}

/**
 * Eigene Sprachauswahl statt des GTranslate-Widgets: Beim normalen Aufruf wird nichts von
 * GTranslate oder Google geladen. Erst wenn jemand eine Sprache wählt, lädt assets/js/app.js
 * das Übersetzungsprogramm (cdn.gtranslate.net, Übersetzung durch Google).
 */
function tm_lang_switcher_gt( $class ) {
	static $n = 0;
	$n++;
	$id   = 'tm-lang-' . $n;
	$opts = '';
	foreach ( tm_lang_list() as $code => $name ) {
		$opts .= '<option value="' . esc_attr( $code ) . '" lang="' . esc_attr( $code ) . '">' . esc_html( $name ) . '</option>';
	}
	return '<div class="' . esc_attr( $class ) . ' tm-lang notranslate">'
		. '<label class="sr" for="' . esc_attr( $id ) . '">Sprache wählen</label>'
		. '<select id="' . esc_attr( $id ) . '" class="notranslate" data-tm-lang>' . $opts . '</select>'
		. '<a class="tm-lang-note" href="' . esc_url( tm_url( 'datenschutz' ) . '#uebersetzung' ) . '">Übersetzung durch Google</a>'
		. '</div>';
}

/* ---------------------------------------------------------- Sortierhinweis */

/** Link „So sortieren wir Anzeigen“ unter Anzeigenlisten (Transparenz nach § 5b UWG). */
function tm_sort_note() {
	return '<p class="sort-note"><a href="' . esc_url( tm_url( 'hilfe' ) . '#sortierung' ) . '">So sortieren wir Anzeigen</a></p>';
}

/* ------------------------------------------------------------- Löschfristen */

/** Beim Löschen eines Kontos auch dessen Firmen-Bewertungen entfernen (DSGVO). */
add_action( 'delete_user', function ( $uid ) {
	foreach ( get_comments( array( 'user_id' => $uid, 'type' => 'tm_review', 'status' => 'all', 'fields' => 'ids' ) ) as $cid ) {
		wp_delete_comment( $cid, true );
	}
} );

const TM_ANFRAGE_DAYS = 180; // Anfragen (Kontakt, Werbung, Beratung, Meldungen) im Backend
const TM_NL_PENDING_DAYS = 30; // unbestätigte Newsletter-Anmeldungen

/** Täglich (Ereignis „tm_daily“ aus dem Core-Plugin): alte Anfragen und unbestätigte Anmeldungen löschen. */
add_action( 'tm_daily', function () {
	$old = get_posts( array(
		'post_type'      => 'tm_anfrage',
		'post_status'    => 'any',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'date_query'     => array( array( 'before' => TM_ANFRAGE_DAYS . ' days ago', 'column' => 'post_date_gmt' ) ),
	) );
	$nl  = get_posts( array(
		'post_type'      => 'tm_subscriber',
		'post_status'    => 'pending',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'date_query'     => array( array( 'before' => TM_NL_PENDING_DAYS . ' days ago', 'column' => 'post_date_gmt' ) ),
	) );
	foreach ( array_merge( $old, $nl ) as $id ) {
		wp_delete_post( $id, true );
	}
}, 20 );
