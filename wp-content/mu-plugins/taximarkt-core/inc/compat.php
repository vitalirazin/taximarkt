<?php
/**
 * Datenmodell – kompatibel mit dem Plugin „Classified Listing“ (RTCL).
 *
 * Post-Type, Taxonomien, Status und Meta-Keys heißen genau wie bei Classified Listing.
 * Dadurch bleiben alle bestehenden Anzeigen, Bilder, Kategorien, Orte, Aufrufe und
 * Merklisten ohne Migration erhalten, und die URLs ändern sich nicht:
 *   /rtcl_listing/<slug>/, /alle-anzeigen/, /listing-category/<slug>/, /listing-location/<slug>/
 *
 * Wenn die Datenprüfung (Werkzeuge → Taximarkt Datenprüfung) andere Meta-Keys zeigt,
 * nur die Tabelle TM_META anpassen.
 */

defined( 'ABSPATH' ) || exit;

const TM_PT       = 'rtcl_listing';
const TM_TAX_CAT  = 'rtcl_category';
const TM_TAX_LOC  = 'rtcl_location';
const TM_EXPIRED  = 'rtcl-expired';
const TM_DAYS     = 30;   // Laufzeit einer Anzeige in Tagen
const TM_MAX_ADS  = 15;   // Anzeigen je Mitglied
const TM_MAX_IMGS = 8;    // Bilder je Anzeige

/**
 * Meta-Keys. Links: interner Name, rechts: Key in der Datenbank.
 * Die rtcl-Keys stammen von Classified Listing, die _tm-Keys sind neu.
 */
function tm_meta_key( $name ) {
	static $map = null;
	if ( null === $map ) {
		$map = apply_filters( 'tm_meta_keys', array(
			// Classified Listing (bestehend)
			'price'       => 'price',
			'price_max'   => '_rtcl_max_price',
			'price_type'  => 'price_type',      // fixed | negotiable | on_call (+ neu: from | to)
			'ad_type'     => 'ad_type',         // sell | buy | job | ...
			'views'       => '_views',
			'featured'    => 'featured',
			'top'         => '_top',
			'expiry'      => 'expiry_date',     // Y-m-d H:i:s
			'never'       => 'never_expires',
			'address'     => 'address',
			'zipcode'     => 'zipcode',
			'phone'       => 'phone',
			'whatsapp'    => '_rtcl_whatsapp_number',
			'email'       => 'email',
			'website'     => 'website',
			'lat'         => 'latitude',
			'lng'         => 'longitude',
			'video'       => '_rtcl_video_urls',
			// Benutzer (Classified Listing)
			'u_phone'     => '_rtcl_phone',
			'u_whatsapp'  => '_rtcl_whatsapp_number',
			'u_website'   => '_rtcl_website',
			'u_zipcode'   => '_rtcl_zipcode',
			'u_address'   => '_rtcl_address',
			'favourites'  => 'rtcl_favourites', // Fallback-Lesen auch aus _rtcl_favourites, siehe tm_get_favs()
			// neu (Taximarkt)
			'seller'      => '_tm_seller',      // privat | gewerblich
			'seller_name' => '_tm_seller_name',
			'ez'          => '_tm_ez',
			'km'          => '_tm_km',
			'antrieb'     => '_tm_antrieb',
			'getriebe'    => '_tm_getriebe',
			'leistung'    => '_tm_leistung',
			'sitze'       => '_tm_sitze',
			'farbe'       => '_tm_farbe',
			'hu'          => '_tm_hu',
			'equip'       => '_tm_equip',       // Zeilen
			'genehm'      => '_tm_genehmigungen',
			'behoerde'    => '_tm_behoerde',
			'fahrzeuge'   => '_tm_fahrzeuge',
			'arbeitszeit' => '_tm_arbeitszeit',
			'schicht'     => '_tm_schicht',
			'lohn'        => '_tm_lohn',
			'vorauss'     => '_tm_voraussetzungen', // Zeilen
			'top_wish'    => '_tm_top_wunsch',
			'reject'      => '_tm_reject_reason',
			'u_commercial'=> 'tm_gewerblich',
			'u_company'   => 'tm_firma',
		) );
	}
	return isset( $map[ $name ] ) ? $map[ $name ] : $name;
}

/**
 * Bereiche (Gruppen von Kategorien). Kategorien sind die bestehenden rtcl_category-Terme;
 * die Zuordnung zum Bereich erfolgt über den Slug. Unbekannte Slugs landen in „Teile & Sonstiges“.
 */
function tm_areas() {
	return apply_filters( 'tm_areas', array(
		'fahrzeuge'       => array(
			'name' => 'Fahrzeuge', 'icon' => 'car',
			'text' => 'Taxis, Großraumfahrzeuge und PKW kaufen und verkaufen.',
			// pkw: normale Autos (kein Taxi) – gleiche Felder wie Fahrzeuge, im Formular ohne Taxi-Ausstattung.
			'cats' => array( 'taxi-verkaufen' => 'fahrzeug', 'taxi-kaufen' => 'gesuch', 'pkw' => 'fahrzeug' ),
		),
		'betriebsanteile' => array(
			'name' => 'Betriebsanteile', 'icon' => 'betrieb',
			'text' => 'Betriebe mit Genehmigung, Anteile und Gesuche. Eine Übertragung braucht die Zustimmung der Genehmigungsbehörde.',
			'cats' => array( 'taxi-mit-betriebsanteil-verkaufen' => 'betrieb', 'betriebsanteil-verkaufen' => 'betrieb', 'betriebsanteil-gesucht' => 'gesuch' ),
		),
		'jobs'            => array(
			'name' => 'Jobs', 'icon' => 'job',
			'text' => 'Stellenangebote und Stellengesuche für Fahrerinnen und Fahrer.',
			'cats' => array( 'fahrer-gesucht' => 'job', 'job-gesucht' => 'jobgesuch' ),
		),
		'dienstleister'   => array(
			'name' => 'Dienstleister', 'icon' => 'wrench',
			'text' => 'Werkstätten, Gutachter, Versicherungen, Kanzleien und Steuerberatung mit Taxi-Erfahrung.',
			'cats' => array( 'werkstatt-service' => 'dienst', 'gutachter-sachverstaendiger' => 'dienst', 'versicherung-makler' => 'dienst', 'rechtsanwalt' => 'dienst', 'steuerberatung' => 'dienst' ),
		),
		'teile'           => array(
			'name' => 'Teile & Sonstiges', 'icon' => 'gear',
			'text' => 'Taxameter, Dachzeichen, Ersatzteile und alles rund ums Taxi.',
			'cats' => array( 'taxi-ersatzteile' => 'teil', 'sonstiges' => 'teil' ),
		),
	) );
}

add_action( 'init', 'tm_register_data_model', 5 );
function tm_register_data_model() {
	if ( defined( 'RTCL_VERSION' ) ) {
		return; // Classified Listing ist noch aktiv und registriert die Typen selbst (Übergangsphase).
	}
	register_post_type( TM_PT, array(
		'labels'          => array(
			'name'          => 'Kleinanzeigen',
			'singular_name' => 'Anzeige',
			'add_new_item'  => 'Neue Anzeige',
			'edit_item'     => 'Anzeige bearbeiten',
			'all_items'     => 'Alle Anzeigen',
			'search_items'  => 'Anzeigen durchsuchen',
			'menu_name'     => 'Kleinanzeigen',
		),
		'public'          => true,
		'has_archive'     => 'alle-anzeigen',
		'rewrite'         => array( 'slug' => 'rtcl_listing', 'with_front' => false ),
		'menu_icon'       => 'dashicons-megaphone',
		'menu_position'   => 5,
		'supports'        => array( 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments' ),
		'show_in_rest'    => false,
		'capability_type' => 'post',
		'map_meta_cap'    => true,
	) );

	register_taxonomy( TM_TAX_CAT, TM_PT, array(
		'labels'            => array( 'name' => 'Kategorien', 'singular_name' => 'Kategorie' ),
		'hierarchical'      => true,
		'public'            => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'listing-category', 'with_front' => false, 'hierarchical' => true ),
	) );

	register_taxonomy( TM_TAX_LOC, TM_PT, array(
		'labels'            => array( 'name' => 'Orte', 'singular_name' => 'Ort' ),
		'hierarchical'      => true,
		'public'            => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'listing-location', 'with_front' => false, 'hierarchical' => true ),
	) );

	register_post_status( TM_EXPIRED, array(
		'label'                     => 'Abgelaufen',
		'public'                    => false,
		'protected'                 => true,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		/* translators: %s: Anzahl */
		'label_count'               => _n_noop( 'Abgelaufen <span class="count">(%s)</span>', 'Abgelaufen <span class="count">(%s)</span>' ),
	) );
	// Classified Listing kennt einen temporären Status für halbfertige Anzeigen.
	register_post_status( 'rtcl-temp', array(
		'label'    => 'Entwurf (alt)',
		'public'   => false,
		'internal' => true,
	) );
}

/** Nach dem Wechsel von Classified Listing einmal die Permalinks neu schreiben. */
add_action( 'init', function () {
	if ( get_option( 'tm_core_version' ) !== TM_CORE_VERSION ) {
		flush_rewrite_rules( false );
		update_option( 'tm_core_version', TM_CORE_VERSION, false );
		do_action( 'tm_core_upgraded' );
	}
}, 99 );

/**
 * Aus WPCode übernommen (Snippet 433): „+49 0…“ / „+49 (0)…“ → „+49 …“ in Telefonnummern.
 */
function tm_core_fix_phone_zero( $meta_id, $post_id, $meta_key, $value ) {
	if ( ! in_array( $meta_key, array( 'phone', '_rtcl_whatsapp_number' ), true ) || ! is_string( $value ) ) {
		return;
	}
	$clean = preg_replace( '/^\+49[\s\-]*\(?0\)?[\s\-]*/', '+49 ', $value );
	if ( null !== $clean && $clean !== $value ) {
		update_post_meta( $post_id, $meta_key, $clean );
	}
}
add_action( 'added_post_meta', 'tm_core_fix_phone_zero', 10, 4 );
add_action( 'updated_post_meta', 'tm_core_fix_phone_zero', 10, 4 );

/**
 * Aus WPCode übernommen (Snippet 436): Mails immer von info@taximarkt-deutschland.de.
 */
add_action( 'phpmailer_init', function ( $phpmailer ) {
	$phpmailer->setFrom( 'info@taximarkt-deutschland.de', 'Taximarkt-Deutschland.de', false );
	$phpmailer->Sender = 'info@taximarkt-deutschland.de';
}, 999 );
