<?php
/**
 * Ort-Suche (Tippen statt Scrollen) für „Anzeige aufgeben/bearbeiten“ und den Ort-Filter der Anzeigenliste.
 *
 * - assets/js/ort.js macht aus dem Dropdown „Ort wählen“ ein Suchfeld mit Vorschlägen.
 *   Gespeichert wird weiter die Ort-ID (rtcl_location) aus dem versteckten Dropdown; ohne JavaScript bleibt das Dropdown.
 * - Ortsliste und PLZ-Zuordnung liegen als kleine statische Datei in uploads/tm-orte.json
 *   (kein PHP-Aufruf beim Tippen, vom Webserver direkt ausgeliefert). Sie wird neu geschrieben,
 *   wenn sich Orte oder Anzeigen ändern.
 * - PLZ → Ort kommt nur aus eigenen Daten: PLZ, die in bisherigen Anzeigen immer demselben Ort zugeordnet war.
 *   Keine externen Dienste.
 */

defined( 'ABSPATH' ) || exit;

/** Pfad und Adresse der Datei. */
function tm_orte_file() {
	$u = wp_upload_dir( null, false );
	return array( $u['basedir'] . '/tm-orte.json', $u['baseurl'] . '/tm-orte.json' );
}

/** Datei neu schreiben: o = [ID, Name, Bundesland] (Bundesland leer bei Bundesländern), p = { PLZ: ID }. */
function tm_orte_write() {
	global $wpdb;
	$terms = get_terms( array( 'taxonomy' => TM_TAX_LOC, 'hide_empty' => false, 'orderby' => 'name' ) );
	if ( is_wp_error( $terms ) ) {
		return false;
	}
	$names = array();
	foreach ( $terms as $t ) {
		$names[ $t->term_id ] = $t->name;
	}
	$o = array();
	foreach ( $terms as $t ) {
		$o[] = array( (int) $t->term_id, html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), $t->parent && isset( $names[ $t->parent ] ) ? html_entity_decode( $names[ $t->parent ], ENT_QUOTES, 'UTF-8' ) : '' );
	}
	// PLZ, die in Anzeigen genau einem Ort zugeordnet ist.
	$rows = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore
		"SELECT pm.meta_value AS plz, GROUP_CONCAT( DISTINCT tt.term_id ) AS ids
		 FROM {$wpdb->postmeta} pm
		 JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_type = %s
		 JOIN {$wpdb->term_relationships} tr ON tr.object_id = pm.post_id
		 JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = %s
		 WHERE pm.meta_key = %s AND pm.meta_value REGEXP '^[0-9]{5}$'
		 GROUP BY pm.meta_value",
		TM_PT,
		TM_TAX_LOC,
		tm_meta_key( 'zipcode' )
	) );
	$p = new stdClass();
	foreach ( (array) $rows as $r ) {
		if ( ctype_digit( (string) $r->ids ) && isset( $names[ (int) $r->ids ] ) ) {
			$p->{$r->plz} = (int) $r->ids;
		}
	}
	list( $file ) = tm_orte_file();
	$ok = false !== file_put_contents( $file, wp_json_encode( array( 'o' => $o, 'p' => $p ), JSON_UNESCAPED_UNICODE ) ); // phpcs:ignore
	if ( $ok ) {
		update_option( 'tm_orte_ver', (string) filemtime( $file ), false );
	}
	return $ok;
}

/** Adresse der Datei mit Version (legt sie bei Bedarf an). */
function tm_orte_url() {
	list( $file, $url ) = tm_orte_file();
	if ( ! file_exists( $file ) ) {
		tm_orte_write();
	}
	return $url . '?v=' . rawurlencode( (string) get_option( 'tm_orte_ver', '1' ) );
}

/** Bei Änderungen neu schreiben (am Ende der Anfrage, höchstens einmal). */
function tm_orte_mark() {
	static $done = false;
	if ( ! $done ) {
		$done = true;
		add_action( 'shutdown', 'tm_orte_write' );
	}
}
foreach ( array( 'created_', 'edited_', 'delete_' ) as $tm_h ) {
	add_action( $tm_h . TM_TAX_LOC, 'tm_orte_mark' );
}
add_action( 'save_post_' . TM_PT, 'tm_orte_mark' );

/** Skript nur auf „Anzeige aufgeben/bearbeiten“ und der Anzeigenliste (mit Ort-Filter). */
add_action( 'wp_enqueue_scripts', function () {
	$form = is_page( 'anzeige-aufgeben' );
	$list = is_post_type_archive( TM_PT ) || is_tax( array( TM_TAX_CAT, TM_TAX_LOC ) );
	if ( ! $form && ! $list ) {
		return;
	}
	$f = get_template_directory() . '/assets/js/ort.js';
	wp_enqueue_script( 'tm-ort', get_template_directory_uri() . '/assets/js/ort.js', array(), TM_THEME_VERSION . '.' . filemtime( $f ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'tm-ort', 'TMORT', array( 'url' => tm_orte_url() ) );
	if ( $form && is_user_logged_in() ) {
		// Live-Hinweis bei Risiko-Begriffen (Moderation); Seite ist privat und wird nicht gecacht.
		$m = get_template_directory() . '/assets/js/mod.js';
		wp_enqueue_script( 'tm-mod', get_template_directory_uri() . '/assets/js/mod.js', array(), TM_THEME_VERSION . '.' . filemtime( $m ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
} );
