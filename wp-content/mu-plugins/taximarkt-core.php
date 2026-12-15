<?php
/**
 * Plugin Name: Taximarkt Core
 * Description: Marktplatz-Funktionen für Taximarkt-Deutschland.de (Anzeigen, Konten, Merkliste, Postfach, Firmenprofile, Formulare, SEO, Performance). Ersetzt Classified Listing, Elementor, GeneratePress-Funktionen und Limit Login Attempts. Datenkompatibel mit Classified Listing (rtcl_*).
 * Version: 1.0.0
 * Author: Taximarkt Deutschland
 * Requires PHP: 7.4
 *
 * Als Must-Use-Plugin geladen: erscheint nicht in der Plugin-Liste und kann nicht versehentlich deaktiviert werden.
 */

defined( 'ABSPATH' ) || exit;

define( 'TM_CORE_VERSION', '1.0.0' );
define( 'TM_CORE_DIR', __DIR__ . '/taximarkt-core/' );

foreach ( array(
	'compat',      // Datenmodell (rtcl_listing, rtcl_category, rtcl_location, Meta-Keys)
	'helpers',     // Lese-Funktionen für Anzeigen, Preise, Bereiche
	'query',       // Suche, Filter, Sortierung
	'accounts',    // Anmeldung, Registrierung, Passwort, Profil, Merkliste, Login-Schutz
	'listings',    // Anzeige aufgeben, bearbeiten, verlängern, löschen, Aufrufe, Ablauf
	'moderation',  // automatische Prüfung (Grün/Gelb/Rot), E-Mail-Bestätigung, Betreiber-Entscheidungen, Tagesmail
	'messages',    // Postfach (Nachrichten zwischen Mitgliedern) und Kontakt an Anbieter
	'firmen',      // Firmenprofile + Bewertungen
	'forms',       // Kontakt, Werben, Beratung, Meldungen, Newsletter (Double-Opt-in)
	'searches',    // Suchaufträge + tägliche E-Mail
	'rest',        // kleine REST-Endpunkte (Merkliste, Telefonnummer, Aufrufe)
	'seo',         // Meta, Open Graph, JSON-LD, Sitemaps, robots
	'performance', // Aufräumen von WordPress-Ballast, LiteSpeed-Regeln
	'security',    // REST-User-Enumeration, Header, XML-RPC
	'admin',       // Metaboxen, Spalten, Moderation, Datenprüfung
	'kampagnen',   // Kampagnen-Links /go/<code> mit Zähler (ohne personenbezogene Daten)
) as $tm_file ) {
	require_once TM_CORE_DIR . 'inc/' . $tm_file . '.php';
}
unset( $tm_file );
