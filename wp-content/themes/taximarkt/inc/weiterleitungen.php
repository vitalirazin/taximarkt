<?php
/**
 * Alte Seiten, die es noch in der Datenbank gibt, die Besucher aber nicht mehr sehen sollen:
 * 301 auf die Startseite, nicht in der Sitemap und nicht im Cache-Aufbau (siehe inc/cache.php).
 *
 * Ausgeblendete Seiten (vorerst): bleiben erreichbar, stehen aber in keinem Menü,
 * sind noindex und nicht in der Sitemap (mit allen Unterseiten).
 *
 * Verschobene Beiträge: alte Adressen /uncategorized/<slug>/ leiten per 301 auf die neue Adresse.
 * Zurückgezogene Beiträge (Entwurf, nicht gelöscht): alle Adressen <kategorie>/<slug>/ → 301 auf den
 * Ersatz-Beitrag oder /news/.
 */

defined( 'ABSPATH' ) || exit;

/** Slugs der alten Seiten. „startseite“ = frühere Elementor-Startseite (ID 7), ersetzt durch front-page.php. */
const TM_ALTE_SEITEN = array( 'startseite' );

/**
 * Zurückgezogene Beiträge (auf Entwurf gesetzt): Slug => Slug des Ersatz-Beitrags.
 * Leer oder Ersatz nicht veröffentlicht: Weiterleitung auf /news/.
 */
const TM_ZURUECKGEZOGEN = array(
	'hamburg-bei-nacht-eine-taxifahrt-durch-die-vorweihnachtszeit' => '',
	'bald-ist-weihnachten-eine-schoene-vorweihnachtszeit'          => '',
	'schoene-feiertage-wuenscht-taximarkt-deutschland'             => '',
	'guten-rutsch-und-ein-frohes-neues-jahr-2027'                  => '',
);

/** „Automatisierung“ in Menüs, Icon-Leiste, Footer und Startseite zeigen? */
const TM_AUTO_SICHTBAR = false;

/** Ausgeblendete Seiten (Slug der obersten Seite). */
function tm_ausgeblendete_seiten() {
	return TM_AUTO_SICHTBAR ? array() : array( 'automatisierung' );
}

/** IDs der ausgeblendeten Seiten samt Unterseiten. */
function tm_ausgeblendete_ids() {
	$ids = array();
	foreach ( tm_ausgeblendete_seiten() as $slug ) {
		$p = get_page_by_path( $slug );
		if ( $p ) {
			$ids[] = $p->ID;
			foreach ( get_pages( array( 'child_of' => $p->ID, 'post_status' => 'publish' ) ) as $c ) {
				$ids[] = $c->ID;
			}
		}
	}
	return $ids;
}

add_action( 'template_redirect', function () {
	if ( ! is_page() || is_front_page() || is_preview() ) {
		return;
	}
	$p = get_queried_object();
	if ( $p instanceof WP_Post && 0 === (int) $p->post_parent && in_array( $p->post_name, TM_ALTE_SEITEN, true ) ) {
		wp_safe_redirect( home_url( '/' ), 301, 'Taximarkt' );
		exit;
	}
}, 1 );

/** Ausgeblendete Seiten: noindex (nach seo.php, Priorität 10). */
add_filter( 'wp_robots', function ( $r ) {
	if ( is_page() && in_array( get_queried_object_id(), tm_ausgeblendete_ids(), true ) ) {
		$r['noindex'] = true;
		$r['follow']  = true;
		unset( $r['max-image-preview'] );
	}
	return $r;
}, 20 );

/** Nach dem Filter in seo.php (Priorität 10), der post__not_in für Konto und Aufgeben setzt. */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'page' === $post_type ) {
		foreach ( TM_ALTE_SEITEN as $slug ) {
			$p = get_page_by_path( $slug );
			if ( $p && (int) get_option( 'page_on_front' ) !== $p->ID ) {
				$args['post__not_in'][] = $p->ID;
			}
		}
		foreach ( tm_ausgeblendete_ids() as $id ) {
			$args['post__not_in'][] = $id;
		}
	}
	return $args;
}, 20, 2 );

/**
 * Beitrag in eine andere Kategorie verschoben: /uncategorized/<slug>/ (oder eine andere alte
 * Kategorie) findet nichts mehr → 301 auf die aktuelle Adresse des Beitrags.
 */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path  = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ); // phpcs:ignore
	$home  = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home && 0 === strpos( $path, $home . '/' ) ) {
		$path = substr( $path, strlen( $home ) + 1 );
	}
	$parts = explode( '/', $path );
	if ( 2 !== count( $parts ) || ! get_category_by_slug( $parts[0] ) ) {
		return;
	}
	$slug = sanitize_title( $parts[1] );
	if ( isset( TM_ZURUECKGEZOGEN[ $slug ] ) ) {
		$ersatz = TM_ZURUECKGEZOGEN[ $slug ] ? get_page_by_path( TM_ZURUECKGEZOGEN[ $slug ], OBJECT, 'post' ) : null;
		wp_safe_redirect( $ersatz && 'publish' === $ersatz->post_status ? get_permalink( $ersatz ) : tm_url( 'news' ), 301, 'Taximarkt' );
		exit;
	}
	$p = get_page_by_path( $slug, OBJECT, 'post' );
	if ( $p && 'publish' === $p->post_status ) {
		wp_safe_redirect( get_permalink( $p ), 301, 'Taximarkt' );
		exit;
	}
}, 1 );
