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

// Zeitmessung (nur mit ?tm_profile=1, Ausgabe nur für Admins – siehe Theme inc/diagnose.php):
// wie lange WordPress bis hierher braucht, jede Datei dieses Plugins, jedes weitere MU-/normale Plugin.
if ( isset( $_GET['tm_profile'] ) ) { // phpcs:ignore
	$GLOBALS['tm_prof_early'] = array(
		'marks' => array(
			'WordPress-Start' => isset( $GLOBALS['timestart'] ) ? $GLOBALS['timestart'] : microtime( true ),
			'Taximarkt Core'  => microtime( true ),
		),
		'teile' => array(),
	);
}

foreach ( array(
	'compat',     // Datenmodell (rtcl_listing, rtcl_category, rtcl_location, Meta-Keys)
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
	'adminbar',    // Besucher-Zähler (Koko) in der Admin-Leiste, nur für Administratoren
) as $tm_file ) {
	$tm_t = microtime( true );
	require_once TM_CORE_DIR . 'inc/' . $tm_file . '.php';
	if ( isset( $GLOBALS['tm_prof_early'] ) ) {
		$GLOBALS['tm_prof_early']['teile'][ 'Core ' . $tm_file ] = round( ( microtime( true ) - $tm_t ) * 1000 );
	}
}
unset( $tm_file, $tm_t );

if ( isset( $GLOBALS['tm_prof_early'] ) ) {
	$GLOBALS['tm_prof_early']['last'] = microtime( true );
	$tm_prof_part = function ( $file, $prefix ) {
		$now = microtime( true );
		$key = $prefix . ' ' . basename( 'MU' === $prefix ? $file : dirname( $file ) );
		$GLOBALS['tm_prof_early']['teile'][ $key ] = round( ( $now - $GLOBALS['tm_prof_early']['last'] ) * 1000 );
		$GLOBALS['tm_prof_early']['last'] = $now;
	};
	add_action( 'mu_plugin_loaded', function ( $f ) use ( $tm_prof_part ) { $tm_prof_part( $f, 'MU' ); }, -9999 );
	add_action( 'muplugins_loaded', function () {
		$GLOBALS['tm_prof_early']['marks']['MU-Plugins fertig'] = microtime( true );
		$GLOBALS['tm_prof_early']['last']                       = microtime( true );
	}, -9999 );
	add_action( 'plugin_loaded', function ( $f ) use ( $tm_prof_part ) { $tm_prof_part( $f, 'Plugin' ); }, -9999 );
	add_action( 'plugins_loaded', function () { $GLOBALS['tm_prof_early']['marks']['plugins_loaded Anfang'] = microtime( true ); }, -9999 );
	add_action( 'plugins_loaded', function () { $GLOBALS['tm_prof_early']['marks']['plugins_loaded Ende'] = microtime( true ); }, PHP_INT_MAX );
	add_action( 'setup_theme', function () { $GLOBALS['tm_prof_early']['marks']['setup_theme'] = microtime( true ); }, -9999 );
	unset( $tm_prof_part );
}
