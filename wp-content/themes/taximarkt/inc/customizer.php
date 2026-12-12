<?php
/**
 * Customizer (Design → Customizer → „Taximarkt“): Startseite, Werbeflächen, Kontakt, Social-Bild.
 * Ersetzt die bisher mit Elementor gebauten Inhalte der Startseite.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', function ( WP_Customize_Manager $c ) {
	$c->add_panel( 'tm', array( 'title' => 'Taximarkt', 'priority' => 30 ) );

	// Startseite
	$c->add_section( 'tm_home', array( 'title' => 'Startseite', 'panel' => 'tm' ) );
	$fields = array(
		'tm_hero_over'  => array( 'Überzeile', 'Marktplatz der Taxibranche' ),
		'tm_hero_title' => array( 'Überschrift', 'Fahrzeuge, Betriebsanteile & Fahrer an einem Ort.' ),
		'tm_hero_lead'  => array( 'Einleitung', 'Für Taxiunternehmen, Selbstständige und Fahrer – mit geprüften Anzeigen und Branchen-News.' ),
		'tm_hero_alt'   => array( 'Alternativtext Bild', 'Taxischild auf dem Dach eines Fahrzeugs in der Innenstadt' ),
	);
	foreach ( $fields as $id => $f ) {
		$c->add_setting( $id, array( 'default' => $f[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$c->add_control( $id, array( 'label' => $f[0], 'section' => 'tm_home', 'type' => 'tm_hero_lead' === $id ? 'textarea' : 'text' ) );
	}
	$c->add_setting( 'tm_hero_image', array( 'sanitize_callback' => 'esc_url_raw' ) );
	$c->add_control( new WP_Customize_Image_Control( $c, 'tm_hero_image', array( 'label' => 'Bild rechts (ca. 900 × 1000 px)', 'section' => 'tm_home' ) ) );
	$c->add_setting( 'tm_og_image', array( 'sanitize_callback' => 'esc_url_raw' ) );
	$c->add_control( new WP_Customize_Image_Control( $c, 'tm_og_image', array( 'label' => 'Standardbild für Social Media (1200 × 630 px)', 'section' => 'tm_home' ) ) );

	// Werbeflächen
	$c->add_section( 'tm_ads', array( 'title' => 'Werbeflächen', 'panel' => 'tm', 'description' => 'Je Format ein Bild und ein Link. Leer = Platzhalter „Werbefläche buchen“. Bezahlte Flächen werden automatisch als „Werbung“ gekennzeichnet.' ) );
	$c->add_setting( 'tm_ads_off', array( 'sanitize_callback' => 'absint' ) );
	$c->add_control( 'tm_ads_off', array( 'label' => 'Alle Werbeflächen ausblenden', 'section' => 'tm_ads', 'type' => 'checkbox' ) );
	foreach ( array( 'leaderboard' => 'Leaderboard 970 × 90', 'billboard' => 'Billboard 970 × 250', 'rectangle' => 'Rectangle 300 × 250', 'sky' => 'Skyscraper 300 × 600', 'artikel' => 'Artikel 728 × 90' ) as $k => $l ) {
		$c->add_setting( 'tm_ad_' . $k . '_img', array( 'sanitize_callback' => 'esc_url_raw' ) );
		$c->add_control( new WP_Customize_Image_Control( $c, 'tm_ad_' . $k . '_img', array( 'label' => $l . ': Bild', 'section' => 'tm_ads' ) ) );
		$c->add_setting( 'tm_ad_' . $k . '_url', array( 'sanitize_callback' => 'esc_url_raw' ) );
		$c->add_control( 'tm_ad_' . $k . '_url', array( 'label' => $l . ': Link', 'section' => 'tm_ads', 'type' => 'url' ) );
		$c->add_setting( 'tm_ad_' . $k . '_alt', array( 'default' => 'Werbung', 'sanitize_callback' => 'sanitize_text_field' ) );
		$c->add_control( 'tm_ad_' . $k . '_alt', array( 'label' => $l . ': Alternativtext', 'section' => 'tm_ads' ) );
	}

	// Kontakt
	$c->add_section( 'tm_contact', array( 'title' => 'Kontaktdaten', 'panel' => 'tm' ) );
	foreach ( array( 'tm_c_email' => 'E-Mail', 'tm_c_phone' => 'Telefon', 'tm_c_company' => 'Firma', 'tm_c_address' => 'Anschrift' ) as $id => $l ) {
		$c->add_setting( $id, array( 'sanitize_callback' => 'sanitize_text_field' ) );
		$c->add_control( $id, array( 'label' => $l, 'section' => 'tm_contact' ) );
	}

	// Preise (Werben / Beratung)
	$c->add_section( 'tm_prices', array( 'title' => 'Preise', 'panel' => 'tm', 'description' => 'Preise für die Seite „Werben“. Je Format: aktueller Preis (Einführungspreis) und „Preis ab 01.07.2027“ – erscheint klein darunter als „ab 01.07.2027: X €“, nicht durchgestrichen. Top-Anzeige als Endpreis inkl. 19 % USt. eintragen (der Zusatz „inkl. 19 % USt.“ erscheint automatisch), alle anderen Formate netto. Preis leer = „auf Anfrage“, Preis ab 01.07.2027 leer = keine zweite Zeile.' ) );
	foreach ( tm_price_text_settings() as $id => $p ) {
		$c->add_setting( $id, array( 'default' => $p[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$c->add_control( $id, array( 'label' => $p[0], 'section' => 'tm_prices', 'type' => 'textarea' ) );
	}
	foreach ( tm_price_settings() as $id => $p ) {
		$c->add_setting( $id, array( 'default' => $p[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$c->add_control( $id, array( 'label' => $p[0], 'section' => 'tm_prices' ) );
		$rid = str_replace( 'tm_p_', 'tm_pr_', $id );
		$c->add_setting( $rid, array( 'default' => $p[2], 'sanitize_callback' => 'sanitize_text_field' ) );
		$c->add_control( $rid, array( 'label' => $p[0] . ' – Preis ab 01.07.2027', 'section' => 'tm_prices' ) );
	}
} );

/** Hinweistexte über/unter der Preistabelle. */
function tm_price_text_settings() {
	return array(
		'tm_p_hinweis' => array( 'Hinweis über der Tabelle', 'Einführungspreise bis 30.06.2027 – wer bis dahin bucht, behält den Preis 12 Monate.' ),
		'tm_p_rabatt'  => array( 'Rabatte (unter der Tabelle)', 'Rabatte: 10 % ab 6 Monaten, 20 % ab 12 Monaten.' ),
	);
}

/** Format => [Label, Einführungspreis, Preis ab 01.07.2027]. */
function tm_price_settings() {
	return array(
		'tm_p_top'         => array( 'Top-Anzeige (30 Tage, inkl. USt.)', '9 €', '19 €' ),
		'tm_p_premium'     => array( 'Premium-Eintrag Dienstleister', '3 Monate kostenlos, dann 19 € / Monat', '29 € / Monat' ),
		'tm_p_leaderboard' => array( 'Leaderboard', '49 € / Monat', '99 € / Monat' ),
		'tm_p_billboard'   => array( 'Billboard', '59 € / Monat', '149 € / Monat' ),
		'tm_p_rectangle'   => array( 'Medium Rectangle', '29 € / Monat', '59 € / Monat' ),
		'tm_p_sky'         => array( 'Skyscraper', '29 € / Monat', '79 € / Monat' ),
		'tm_p_artikel'     => array( 'Artikel-Banner', '19 € / Monat', '49 € / Monat' ),
		'tm_p_katspons'    => array( 'Kategorie-Sponsoring', '29 € / Monat', '49 € / Monat' ),
		'tm_p_nlspons'     => array( 'Newsletter-Sponsor', '19 € / Ausgabe', '39 € / Ausgabe' ),
		'tm_p_ratgeber'    => array( 'Ratgeber-Beitrag', '79 € einmalig', '149 € einmalig' ),
	);
}

/** Aktueller Preis eines Formats (Customizer), sonst „auf Anfrage“. */
function tm_price( $key ) {
	$all = tm_price_settings();
	$def = isset( $all[ 'tm_p_' . $key ] ) ? $all[ 'tm_p_' . $key ][1] : '';
	$v   = trim( (string) get_theme_mod( 'tm_p_' . $key, $def ) );
	return '' === $v ? 'auf Anfrage' : $v;
}

/** Preis ab 01.07.2027 (klein unter dem Einführungspreis, nicht durchgestrichen) oder leer. */
function tm_price_regular( $key ) {
	$all = tm_price_settings();
	$def = isset( $all[ 'tm_p_' . $key ] ) ? $all[ 'tm_p_' . $key ][2] : '';
	return trim( (string) get_theme_mod( 'tm_pr_' . $key, $def ) );
}

/** Preisangabe escapen; „19 € / Monat“ wird nicht umbrochen. */
function tm_price_nobreak( $v ) {
	return preg_replace( '/(\d[\d.,]*) € \/ (\S+)/u', '<span style="white-space:nowrap">$1&nbsp;€&nbsp;/&nbsp;$2</span>', esc_html( $v ) );
}

/** Hinweistext (Customizer) mit Vorgabe. */
function tm_price_text( $key ) {
	$all = tm_price_text_settings();
	return trim( (string) get_theme_mod( 'tm_p_' . $key, isset( $all[ 'tm_p_' . $key ] ) ? $all[ 'tm_p_' . $key ][1] : '' ) );
}
