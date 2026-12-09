<?php
/**
 * Shortcodes für Inhaltsseiten (im Block-Editor als „Shortcode“-Block einfügen):
 *   [tm_rechner typ="schicht|ust|mindestlohn|erechnung"]  Rechner aus dem Prototyp (rechnen im Browser)
 *   [tm_check]                                           Automatisierungs-Check
 *   [tm_beratung]                                        Beratungsanfrage mit Preisschätzung
 *   [tm_kontakt]                                         Kontaktformular
 *   [tm_faq frage="…"]Antwort[/tm_faq]                   aufklappbare Frage
 *   [tm_anzeigen kategorie="slug" anzahl="4"]            Anzeigen-Raster
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'tm_rechner', function ( $atts ) {
	$a     = shortcode_atts( array( 'typ' => 'schicht' ), $atts );
	$today = wp_date( 'Y-m-d' );
	switch ( $a['typ'] ) {
		case 'ust':
			$form = '<h2 style="font-size:22px">Steuersatz-Rechner für Taxifahrten</h2><p class="sec mt8">Welcher Steuersatz gilt, und wie viel Umsatzsteuer steckt im Fahrpreis?</p>'
				. '<form class="tool-form mt16" data-tool="ust"><div class="row"><label class="f">Fahrpreis brutto<input class="in" name="brutto" inputmode="decimal" value="85"></label><label class="f">Beförderungsstrecke in km<input class="in" name="km" inputmode="decimal" value="62"></label></div>'
				. '<label class="chk"><input type="checkbox" name="gemeinde">Fahrt beginnt und endet in derselben Gemeinde</label><label class="chk"><input type="checkbox" name="kurier">Keine Personenbeförderung (z. B. Kurier- oder Botenfahrt)</label><div class="tool-out" aria-live="polite"></div></form>';
			break;
		case 'mindestlohn':
			$form = '<h2 style="font-size:22px">Mindestlohn- und Minijob-Check</h2><p class="sec mt8">Prüfen Sie, ob ein Monatslohn zum Mindestlohn passt.</p>'
				. '<form class="tool-form mt16" data-tool="mindestlohn"><div class="row"><label class="f">Monatslohn brutto<input class="in" name="lohn" inputmode="decimal" value="600"></label><label class="f">Arbeitsstunden im Monat<input class="in" name="std" inputmode="decimal" value="42"></label>'
				. '<label class="f">Monat<select class="in" name="jahr"><option value="2026-12-01">bis Dezember 2026</option><option value="2027-01-01">ab Januar 2027</option></select></label></div><div class="tool-out" aria-live="polite"></div></form>';
			break;
		case 'erechnung':
			$form = '<h2 style="font-size:22px">E-Rechnung: Ab wann gilt die Pflicht für Sie?</h2>'
				. '<form class="tool-form mt16" data-tool="erechnung"><label class="f">Gesamtumsatz im Vorjahr<input class="in" name="umsatz" inputmode="decimal" value="450000"></label>'
				. '<label class="chk"><input type="checkbox" name="b2b" checked>Wir stellen Rechnungen an Unternehmen (z. B. Hotels, Firmenkunden)</label><label class="chk"><input type="checkbox" name="klein">Wir nutzen die Kleinunternehmerregelung (§ 19 UStG)</label><div class="tool-out" aria-live="polite"></div></form>';
			break;
		default:
			$form = '<h2 style="font-size:22px">Schichtrechner</h2><p class="sec mt8">Werte vom Schichtende eingeben, das Ergebnis rechnet sich sofort. Gespeicherte Schichten bleiben nur in diesem Browser.</p>'
				. '<form class="tool-form mt16" data-tool="schicht"><div class="row"><label class="f">Datum<input class="in" name="datum" type="date" value="' . esc_attr( $today ) . '"></label><label class="f">Fahrer/in<input class="in" name="fahrer" maxlength="40" placeholder="Name oder Kürzel"></label><label class="f">Arbeitsstunden<input class="in" name="std" inputmode="decimal" value="9"></label></div>'
				. '<div class="row"><label class="f">Umsatz laut Taxameter (brutto)<input class="in" name="umsatz" inputmode="decimal" value="320"></label><label class="f">davon unbar (Karte, App, Rechnung)<input class="in" name="unbar" inputmode="decimal" value="140"></label><label class="f">Bar ausgelegt (z. B. Tanken)<input class="in" name="auslagen" inputmode="decimal" value="0"></label></div>'
				. '<div class="row"><label class="f">Lohnmodell<select class="in" name="modell"><option value="prozent">Umsatzbeteiligung in %</option><option value="stunde">Stundenlohn in €</option></select></label><label class="f">Wert<input class="in" name="wert" inputmode="decimal" value="45"></label></div>'
				. '<div class="tool-out" aria-live="polite"></div><div class="row"><button type="button" class="btn pri none" data-shift-save>Schicht speichern</button><button type="button" class="btn none" data-shift-csv>Als Tabelle kopieren</button></div><div data-shift-list></div></form>';
	}
	return '<section class="box tool mt24">' . $form . '<p class="muted mt8" style="font-size:12.5px">Allgemeine Information, keine Steuer- oder Rechtsberatung. Werte ohne Gewähr.</p></section>';
} );

add_shortcode( 'tm_check', function () {
	$items = array(
		'Schichtabrechnungen werden nicht mehr von Hand gerechnet',
		'Alle Taxameter haben eine TSE und sind beim Finanzamt gemeldet',
		'Karten-, App- und Zentralen-Umsätze werden automatisch abgeglichen',
		'Krankenfahrten werden elektronisch mit den Kassen abgerechnet',
		'Rechnungen an Firmenkunden können als E-Rechnung erstellt werden',
		'Belege werden digital erfasst und an die Steuerberatung übergeben',
		'Arbeitszeiten werden digital erfasst und gehen direkt in die Lohnabrechnung',
		'Der Steuersatz (7 % / 19 %) wird je Fahrt automatisch gesetzt',
		'Kosten werden je Fahrzeug ausgewertet',
	);
	$h = '<section class="cols mt24" data-check><div class="main"><h2 style="font-size:26px">Automatisierungs-Check</h2><p class="sec mt8">Haken Sie an, was in Ihrem Betrieb schon automatisch läuft. Ihr Stand bleibt in diesem Browser gespeichert.</p><div class="stack mt16" style="gap:10px">';
	foreach ( $items as $i => $t ) {
		$h .= '<label class="chk box" style="padding:14px 16px;background:#fff"><input type="checkbox" data-check-item="' . (int) $i . '">' . esc_html( $t ) . '</label>';
	}
	$h .= '</div></div><aside class="side"><div class="box"><p class="muted" style="font-size:13px">Ihr Ergebnis</p><p class="nums" style="font-size:44px;font-weight:600;line-height:1.1"><span data-check-n>0</span> <span class="muted" style="font-size:22px">von ' . count( $items ) . '</span></p><div class="meter" aria-hidden="true"><i data-check-bar></i></div><p class="sec mt8" style="font-size:14px" data-check-text></p></div></aside></section>';
	return $h;
} );

function tm_beratung_prices() {
	return apply_filters( 'tm_beratung_prices', array(
		'Einmalig'              => array(
			array( 'Erstgespräch', '30 Minuten, online oder telefonisch', 'kostenlos' ),
			array( 'Prozess-Analyse vor Ort', 'Abläufe, Geräte und Software ansehen', '490 €' ),
			array( 'Einrichtung je Prozess', 'z. B. Schichtabrechnung, Belege, E-Rechnung', 'ab 390 €' ),
		),
		'Betreuung'             => array(
			array( 'Betreuung', 'Ansprechpartner, Updates, Fragen per E-Mail', 'ab 79 € / Monat' ),
		),
		'Anfahrt und Zuschläge' => array(
			array( 'Anfahrt bis 25 km', '', 'kostenlos' ),
			array( 'Anfahrt ab 25 km', 'je km Hin- und Rückweg + Fahrzeit', '0,60 € / km' ),
		),
	) );
}

add_shortcode( 'tm_beratung', function () {
	$h  = '<section id="beratung" class="mt48"><div class="sec-h"><div><h2 style="font-size:26px">Beratung zur Automatisierung anfragen</h2><p class="sec mt8">Wir schauen uns Ihre Abläufe an und richten die Automatisierung mit Ihnen ein. Das Erstgespräch ist kostenlos.</p></div></div>';
	$h .= tm_notices();
	$h .= '<div class="berat mt24"><div class="berat-form box"><form method="post" class="stack" data-tool="beratung" style="gap:16px"><input type="hidden" name="tm_action" value="form_beratung">' . tm_guest_fields();
	$h .= '<fieldset><legend>Welche Prozesse möchten Sie automatisieren?</legend><div class="proz">';
	foreach ( array( 'Schichtabrechnung', 'Taxameter & TSE', 'Zahlungen abgleichen', 'Krankenfahrten', 'Rechnungen & E-Rechnung', 'Belege', 'Lohn & Arbeitszeit', 'Umsatzsteuer', 'Fuhrpark-Kosten', 'Sonstiges' ) as $p ) {
		$h .= '<label class="chk"><input type="checkbox" name="proz[]" value="' . esc_attr( $p ) . '">' . esc_html( $p ) . '</label>';
	}
	$h .= '</div></fieldset><div class="row"><label class="f">Anzahl Fahrzeuge<select class="in" name="fahrzeuge"><option>1</option><option>2–5</option><option>6–15</option><option>16–50</option><option>mehr als 50</option></select></label><label class="f">Beratung<select class="in" name="art"><option value="vor Ort">Vor Ort im Betrieb</option><option value="online">Online</option><option value="egal">Egal</option></select></label><label class="f">Entfernung zu uns (ca. km)<input class="in" name="km" inputmode="numeric" value="15"></label></div>';
	$h .= '<div class="row"><label class="f">Name<input class="in" name="name" required autocomplete="name"></label><label class="f">Firma<input class="in" name="firma" autocomplete="organization"></label></div>';
	$h .= '<div class="row"><label class="f">E-Mail-Adresse<input class="in" name="email" type="email" required autocomplete="email"></label><label class="f">Telefon (optional)<input class="in" name="tel" type="tel" autocomplete="tel"></label><label class="f" style="flex:1 1 110px">PLZ<input class="in" name="plz" inputmode="numeric" maxlength="5"></label></div>';
	$h .= '<label class="f">Was läuft heute, was soll besser werden? (optional)<textarea class="in" name="text" rows="4" maxlength="2000"></textarea></label><div class="tool-out" aria-live="polite"></div>';
	$h .= '<label class="chk" style="font-size:13.5px"><input type="checkbox" required>Ich habe die <a href="' . esc_url( tm_url( 'datenschutz' ) ) . '">Datenschutzerklärung</a> gelesen. Die Anfrage ist unverbindlich.</label><button class="btn pri" style="align-self:flex-start">Beratung anfragen</button></form></div>';
	$h .= '<aside class="berat-prices box" aria-label="Preise"><h3 style="font-size:18px">Preise</h3>';
	foreach ( tm_beratung_prices() as $title => $rows ) {
		$h .= '<h3 style="font-size:15px;margin-top:4px">' . esc_html( $title ) . '</h3><dl class="ptbl">';
		foreach ( $rows as $r ) {
			$h .= '<div><dt><b>' . esc_html( $r[0] ) . '</b>' . ( $r[1] ? '<span>' . esc_html( $r[1] ) . '</span>' : '' ) . '</dt><dd class="nums">' . esc_html( $r[2] ) . '</dd></div>';
		}
		$h .= '</dl>';
	}
	return $h . '<p class="muted" style="font-size:12.5px;margin:0">Beispielpreise aus dem Prototyp, netto zzgl. 19 % USt. Vor dem Start festlegen (Filter tm_beratung_prices).</p></aside></div></section>';
} );

add_shortcode( 'tm_kontakt', function () {
	ob_start();
	get_template_part( 'template-parts/form-kontakt' );
	return ob_get_clean();
} );

add_shortcode( 'tm_faq', function ( $atts, $content = '' ) {
	$a = shortcode_atts( array( 'frage' => '' ), $atts );
	return '<div class="faq"><details><summary>' . esc_html( $a['frage'] ) . '</summary><div class="sec mt8">' . wp_kses_post( wpautop( do_shortcode( $content ) ) ) . '</div></details></div>';
} );

add_shortcode( 'tm_anzeigen', function ( $atts ) {
	$a = shortcode_atts( array( 'kategorie' => '', 'anzahl' => 4 ), $atts );
	$q = array( 'post_type' => TM_PT, 'post_status' => 'publish', 'posts_per_page' => min( 24, (int) $a['anzahl'] ), 'fields' => 'ids', 'no_found_rows' => true );
	if ( $a['kategorie'] ) {
		$q['tax_query'] = array( array( 'taxonomy' => TM_TAX_CAT, 'field' => 'slug', 'terms' => array_map( 'trim', explode( ',', $a['kategorie'] ) ) ) );
	}
	$ids = get_posts( $q );
	return $ids ? '<div class="grid mt16">' . implode( '', array_map( 'tm_card', $ids ) ) . '</div>' : '';
} );
