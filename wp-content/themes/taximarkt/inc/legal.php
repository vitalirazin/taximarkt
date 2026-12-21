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

/** Sprachen der Auswahl in fester Reihenfolge, Muttersprachliche Namen (fa-AF = Dari, Afghanisch-Persisch). */
function tm_lang_list() {
	return array(
		'de'    => 'Deutsch',
		'en'    => 'English',
		'ru'    => 'Русский',
		'uk'    => 'Українська',
		'tr'    => 'Türkçe',
		'fa-AF' => 'دری (Dari)',
		'ar'    => 'العربية',
		'es'    => 'Español',
		'pl'    => 'Polski',
		'ku'    => 'Kurdî (Kurmancî)',
	);
}

/** Läuft die eigene Sprachauswahl (GTranslate vorhanden, kein TranslatePress)? */
function tm_lang_active() {
	return shortcode_exists( 'gtranslate' ) && ! shortcode_exists( 'language-switcher' );
}

/** Beschriftung des Sprach-Buttons: dreisprachig, damit er auch ohne Deutschkenntnisse auffällt. */
const TM_LANG_LABEL = 'Sprache / Язык / Dil';

/** Punkte eines Sterns (für Türkei und Kurdistan). */
function tm_flag_star( $cx, $cy, $r_out, $r_in, $n, $rot ) {
	$pts = array();
	for ( $i = 0; $i < $n * 2; $i++ ) {
		$rad   = ( $i % 2 ) ? $r_in : $r_out;
		$a     = deg2rad( $rot + $i * 180 / $n );
		$pts[] = round( $cx + $rad * cos( $a ), 2 ) . ',' . round( $cy + $rad * sin( $a ), 2 );
	}
	return implode( ' ', $pts );
}

/** Kleine Flagge als SVG (24 × 16, keine Emojis). Leer, wenn es für die Sprache keine passende Flagge gibt. */
function tm_flag_svg( $code ) {
	$o = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="16" viewBox="0 0 24 16" aria-hidden="true" focusable="false">';
	switch ( $code ) {
		case 'de':
			$b = '<rect width="24" height="5.34" fill="#000"/><rect y="5.33" width="24" height="5.34" fill="#D00"/><rect y="10.66" width="24" height="5.34" fill="#FFCE00"/>';
			break;
		case 'ru':
			$b = '<rect width="24" height="5.34" fill="#fff"/><rect y="5.33" width="24" height="5.34" fill="#0039A6"/><rect y="10.66" width="24" height="5.34" fill="#D52B1E"/>';
			break;
		case 'uk':
			$b = '<rect width="24" height="8" fill="#0057B7"/><rect y="8" width="24" height="8" fill="#FFD700"/>';
			break;
		case 'tr':
			$b = '<rect width="24" height="16" fill="#E30A17"/><circle cx="9" cy="8" r="4.2" fill="#fff"/><circle cx="10.3" cy="8" r="3.4" fill="#E30A17"/><polygon points="' . tm_flag_star( 14.4, 8, 2.4, 0.96, 5, -18 ) . '" fill="#fff"/>';
			break;
		case 'pl':
			$b = '<rect width="24" height="8" fill="#fff"/><rect y="8" width="24" height="8" fill="#DC143C"/>';
			break;
		case 'en':
			$b = '<rect width="24" height="16" fill="#012169"/><path d="M0 0L24 16M24 0L0 16" stroke="#fff" stroke-width="3.2"/><path d="M0 0L24 16M24 0L0 16" stroke="#C8102E" stroke-width="1.1"/><path d="M12 0V16M0 8H24" stroke="#fff" stroke-width="5.4"/><path d="M12 0V16M0 8H24" stroke="#C8102E" stroke-width="3.2"/>';
			break;
		case 'es':
			$b = '<rect width="24" height="16" fill="#AA151B"/><rect y="4" width="24" height="8" fill="#F1BF00"/>';
			break;
		case 'ku':
			$b ='<rect width="24" height="5.34" fill="#ED2024"/><rect y="5.33" width="24" height="5.34" fill="#fff"/><rect y="10.66" width="24" height="5.34" fill="#278E43"/><polygon points="' . tm_flag_star( 12, 8, 4.3, 3, 21, -90 ) . '" fill="#FEBD11"/>';
			break;
		default:
			return '';
	}
	return $o . $b . '</svg>';
}

/** Flaggen-Feld: Flagge, sonst neutrales Globus-Symbol (Arabisch und Dari: bewusst keine Landesflagge). */
function tm_flag_html( $code ) {
	$svg = tm_flag_svg( $code );
	return $svg ? '<span class="fl">' . $svg . '</span>' : '<span class="fl ph">' . tm_icon( 'globe', 18 ) . '</span>';
}

/** Knopf, der die Sprachliste öffnet (Kopfzeile, Menü). Die Liste selbst steht einmal im Footer. */
function tm_lang_switcher_gt( $class ) {
	return '<div class="' . esc_attr( $class ) . ' tm-lang notranslate">'
		. '<button type="button" class="lang-btn notranslate" data-lang-open aria-haspopup="dialog" aria-controls="lang-dlg">'
		. '<span class="lang-bg" data-lang-bg aria-hidden="true">' . tm_flag_svg( 'de' ) . '</span><span class="lang-flag" data-lang-flag aria-hidden="true">' . tm_flag_html( 'de' ) . '</span><span class="lang-txt">' . esc_html( TM_LANG_LABEL ) . '</span></button>'
		. '<a class="tm-lang-note" href="' . esc_url( tm_url( 'datenschutz' ) . '#uebersetzung' ) . '">Übersetzung durch Google</a>'
		. '</div>';
}

/** Nur das Globus-Symbol (mobile Kopfzeile, Tipp-Fläche 44 px). */
function tm_lang_icon_button() {
	if ( ! tm_lang_active() ) {
		return '';
	}
	return '<button type="button" class="icon-btn lang-ic notranslate" data-lang-open aria-haspopup="dialog" aria-controls="lang-dlg" aria-label="' . esc_attr( TM_LANG_LABEL ) . '"><span class="lang-bg" data-lang-bg aria-hidden="true">' . tm_flag_svg( 'de' ) . '</span><span class="lang-flag" data-lang-flag aria-hidden="true">' . tm_flag_html( 'de' ) . '</span></button>';
}

/** Frage des Hinweises in der jeweiligen Sprache: Frage, Ja, Nein. */
function tm_lang_ask_texts() {
	return array(
		'en'    => array( 'Show this page in English?', 'Yes', 'No' ),
		'ru'    => array( 'Показать эту страницу на русском?', 'Да', 'Нет' ),
		'uk'    => array( 'Показати цю сторінку українською?', 'Так', 'Ні' ),
		'tr'    => array( 'Bu sayfa Türkçe gösterilsin mi?', 'Evet', 'Hayır' ),
		'fa-AF' => array( 'این صفحه به دری نمایش داده شود؟', 'بله', 'نخیر' ),
		'ar'    => array( 'هل تريد عرض هذه الصفحة بالعربية؟', 'نعم', 'لا' ),
		'es'    => array( '¿Mostrar esta página en español?', 'Sí', 'No' ),
		'pl'    => array( 'Wyświetlić tę stronę po polsku?', 'Tak', 'Nie' ),
		'ku'    => array( 'Ev rûpel bi kurdî were nîşandan?', 'Erê', 'Na' ),
	);
}

/**
 * Sprachliste (Dialog) und Hinweis für neue Besucher, einmal im Footer. Beides ist reines HTML ohne
 * Google; der Hinweis erscheint nur per JavaScript, wenn die Browsersprache nicht Deutsch ist.
 */
add_action( 'wp_footer', function () {
	if ( ! tm_lang_active() ) {
		return;
	}
	echo '<dialog class="lang-dlg notranslate" id="lang-dlg" data-lang-dlg aria-labelledby="lang-t">';
	echo '<div class="lang-hd"><h2 id="lang-t">' . esc_html( TM_LANG_LABEL ) . '</h2><button type="button" class="icon-btn" data-lang-close aria-label="Schließen / Закрыть / Kapat">' . tm_icon( 'x', 20 ) . '</button></div>';
	echo '<ul class="lang-list">';
	foreach ( tm_lang_list() as $code => $name ) {
		echo '<li><button type="button" data-lang="' . esc_attr( $code ) . '" lang="' . esc_attr( $code ) . '" aria-current="false">' . tm_flag_html( $code ) . '<span class="nm" dir="ltr">' . esc_html( $name ) . '</span><span class="ck">' . tm_icon( 'check', 22 ) . '</span></button></li>';
	}
	echo '</ul>';
	echo '<p class="lang-foot"><a class="tm-lang-note" href="' . esc_url( tm_url( 'datenschutz' ) . '#uebersetzung' ) . '">Übersetzung durch Google</a></p>';
	echo '</dialog>';
	echo '<div class="lang-ask notranslate" data-lang-ask hidden role="region" aria-label="' . esc_attr( TM_LANG_LABEL ) . '" data-texts="' . esc_attr( wp_json_encode( tm_lang_ask_texts() ) ) . '">'
		. '<p data-ask-q></p><div class="lang-ask-btns"><button type="button" class="btn pri" data-ask-yes></button><button type="button" class="btn" data-ask-no></button></div></div>';
}, 20 );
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
