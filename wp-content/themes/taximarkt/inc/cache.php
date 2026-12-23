<?php
/**
 * Seiten-Cache (WP Fastest Cache) gezielt erneuern statt komplett zu leeren.
 *
 * - Ändert sich eine Anzeige (Freigabe, Bearbeitung, Ablauf, Löschung), werden nur
 *   die Anzeige, die Startseite und „Alle Anzeigen“ erneuert.
 * - „Erneuern“ heißt: Cache-Datei der Seite löschen und die Seite sofort einmal als Gast
 *   aufrufen, damit WP Fastest Cache sie neu speichert. Besucher treffen so fast nie
 *   auf eine ungecachte Seite.
 * - Für das Deploy: REST-Route tm/v1/cache (nur Admins) erneuert eine Liste von Pfaden
 *   oder – in Stapeln – alle wichtigen Seiten.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sitemaps (wp-sitemap*.xml/.xsl) nicht cachen: Sie sollen neue Anzeigen und Kategorien sofort zeigen.
 * Wirksam ist die Ausnahme „startwith wp-sitemap“ in WP Fastest Cache (seit 14.12.2026 gesetzt) –
 * DONOTCACHEPAGE allein beachtet WPFC bei XML nicht. Der Header zeigt: Antwort kam von PHP, nicht aus dem Cache.
 */
add_action( 'init', function () {
	$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore
	if ( preg_match( '#/wp-sitemap[^/]*\.(xml|xsl)/?$#', $path ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		header( 'X-TM-Cache: sitemap-no-cache' );
	}
}, 0 );

/** Einmalig: bereits gespeicherte Sitemap-Kopien aus dem Cache löschen. */
add_action( 'admin_init', function () {
	if ( get_option( 'tm_cache_sitemaps_cleared' ) ) {
		return;
	}
	$n = 0;
	foreach ( tm_cache_dirs() as $dir ) {
		foreach ( (array) glob( $dir . '/wp-sitemap*', GLOB_ONLYDIR ) as $d ) {
			foreach ( (array) glob( $d . '/*' ) as $f ) {
				if ( is_file( $f ) ) {
					@unlink( $f ); // phpcs:ignore
				}
			}
			@rmdir( $d ); // phpcs:ignore
			$n++;
		}
	}
	update_option( 'tm_cache_sitemaps_cleared', gmdate( 'c' ) . ' (' . $n . ')', false );
} );

/** Verzeichnisse, in denen WP Fastest Cache Seiten ablegt. */
function tm_cache_dirs() {
	$base = WP_CONTENT_DIR . '/cache/';
	return array( $base . 'all', $base . 'wpfc-mobile-cache' );
}

/**
 * Vollständiger Pfad aus einer URL (nur eigene Seite), z. B. „/werben/“
 * (bei einer Installation im Unterordner mit Ordner, z. B. „/franklin/werben/“ – so legt WP Fastest Cache auch die Dateien ab).
 */
function tm_cache_path( $url ) {
	$p = wp_parse_url( $url );
	if ( ! $p || ( isset( $p['host'] ) && wp_parse_url( home_url(), PHP_URL_HOST ) !== $p['host'] ) ) {
		return null;
	}
	$path = '/' . trim( $p['path'] ?? '/', '/' ) . '/';
	$path = '//' === $path ? '/' : $path;
	// Nur einfache Pfade (keine „..“, keine Sonderzeichen außer Kodierungen).
	return preg_match( '#^/[A-Za-z0-9/_%\-.]*$#', $path ) && false === strpos( $path, '..' ) ? $path : null;
}

/** Cache-Dateien einer Seite löschen (Desktop + Mobil). Liefert die Zahl gelöschter Dateien. */
function tm_cache_delete_path( $path ) {
	$n = 0;
	foreach ( tm_cache_dirs() as $dir ) {
		$d = rtrim( $dir . $path, '/' );
		foreach ( array( 'index.html', 'index.html.gz', 'index.xml' ) as $f ) {
			if ( is_file( $d . '/' . $f ) && @unlink( $d . '/' . $f ) ) { // phpcs:ignore
				$n++;
			}
		}
	}
	return $n;
}

/** Seite als Gast aufrufen, damit sie neu im Cache landet. Liefert Antwortzeit und Status. */
function tm_cache_warm_url( $url ) {
	$t = microtime( true );
	$r = wp_remote_get( $url, array(
		'timeout'     => 20,
		'redirection' => 0,
		'sslverify'   => false,
		'user-agent'  => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) TaximarktCacheWarm/1.0',
		'headers'     => array( 'Accept' => 'text/html' ),
		'cookies'     => array(),
	) );
	return array(
		'url'  => $url,
		'ms'   => (int) round( ( microtime( true ) - $t ) * 1000 ),
		'code' => is_wp_error( $r ) ? $r->get_error_message() : wp_remote_retrieve_response_code( $r ),
	);
}

/** Seiten erneuern: Cache löschen und sofort neu aufbauen. */
function tm_cache_refresh( array $urls ) {
	$out = array();
	foreach ( array_unique( $urls ) as $url ) {
		$path = tm_cache_path( $url );
		if ( ! $path ) {
			continue;
		}
		$del   = tm_cache_delete_path( $path );
		$res   = tm_cache_warm_url( wp_parse_url( home_url(), PHP_URL_SCHEME ) . '://' . wp_parse_url( home_url(), PHP_URL_HOST ) . $path );
		$res['deleted'] = $del;
		$out[] = $res;
	}
	return $out;
}

/** Alle Seiten, die im Cache warm gehalten werden (wichtigste zuerst). */
function tm_cache_all_urls() {
	$urls = array( home_url( '/' ), tm_url( 'anzeigen' ) );
	foreach ( array( 'werben', 'dienstl', 'hilfe', 'kategorien', 'kontakt', 'auto', 'impressum', 'datenschutz', 'nutzung' ) as $k ) {
		$urls[] = tm_url( $k );
	}
	$news = tm_url( 'news' );
	if ( $news ) {
		$urls[] = $news;
	}
	$ids = get_posts( array(
		'post_type'      => array( TM_PT, 'tm_firma', 'post', 'page' ),
		'post_status'    => 'publish',
		'posts_per_page' => 1000,
		'fields'         => 'ids',
		'orderby'        => 'modified',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	) );
	foreach ( $ids as $id ) {
		$urls[] = get_permalink( $id );
	}
	$urls = array_filter( array_unique( $urls ), function ( $u ) {
		$p = tm_cache_path( $u );
		return $p && ! in_array( trim( basename( $p ), '/' ), TM_ALTE_SEITEN, true ) && false === strpos( $p, '/mein-konto/' ) && false === strpos( $p, '/anzeige-aufgeben/' );
	} );
	return array_values( $urls );
}

/* --------------------------------------------- Bei Änderungen an Anzeigen */

/** Seiten, die sich ändern, wenn sich eine Anzeige ändert. */
function tm_cache_listing_urls( $id ) {
	$urls = array( home_url( '/' ), tm_url( 'anzeigen' ) );
	$link = get_permalink( $id );
	if ( $link ) {
		$urls[] = $link;
	}
	return $urls;
}

/** Zu erneuernde Seiten sammeln und nach Ende der Anfrage per Cron erneuern (blockiert das Speichern nicht). */
function tm_cache_queue( array $urls ) {
	$q = (array) get_option( 'tm_cache_queue', array() );
	$q = array_values( array_unique( array_merge( $q, $urls ) ) );
	update_option( 'tm_cache_queue', $q, false );
	if ( ! wp_next_scheduled( 'tm_cache_run_queue' ) ) {
		wp_schedule_single_event( time(), 'tm_cache_run_queue' );
	}
}

add_action( 'tm_cache_run_queue', function () {
	$q = (array) get_option( 'tm_cache_queue', array() );
	delete_option( 'tm_cache_queue' );
	if ( $q ) {
		tm_cache_refresh( $q );
	}
} );

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( TM_PT !== $post->post_type || ( 'publish' !== $new && 'publish' !== $old ) ) {
		return;
	}
	tm_cache_queue( tm_cache_listing_urls( $post->ID ) );
}, 30, 3 );

add_action( 'save_post_' . TM_PT, function ( $id, $post ) {
	if ( 'publish' === $post->post_status && ! wp_is_post_revision( $id ) ) {
		tm_cache_queue( tm_cache_listing_urls( $id ) );
	}
}, 30, 2 );

add_action( 'before_delete_post', function ( $id ) {
	if ( TM_PT === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
		tm_cache_queue( tm_cache_listing_urls( $id ) );
	}
} );

/* ------------------------------------------------------- REST für Deploys */

add_action( 'rest_api_init', function () {
	register_rest_route( 'tm/v1', '/cache', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function ( WP_REST_Request $req ) {
			@set_time_limit( 120 ); // phpcs:ignore
			$paths = (array) $req->get_param( 'paths' );
			if ( 'all' === $req->get_param( 'scope' ) || 'listings' === $req->get_param( 'scope' ) ) {
				$all = tm_cache_all_urls();
				if ( 'listings' === $req->get_param( 'scope' ) ) {
					$all = array_values( array_filter( $all, function ( $u ) {
						return false !== strpos( $u, '/rtcl_listing/' ) || home_url( '/' ) === $u || tm_url( 'anzeigen' ) === $u;
					} ) );
				}
				$off  = max( 0, (int) $req->get_param( 'offset' ) );
				$size = min( 40, max( 1, (int) ( $req->get_param( 'size' ) ?: 15 ) ) );
				return array(
					'total' => count( $all ),
					'next'  => $off + $size < count( $all ) ? $off + $size : null,
					'done'  => tm_cache_refresh( array_slice( $all, $off, $size ) ),
				);
			}
			$urls = array_map( function ( $p ) {
				return home_url( '/' . ltrim( (string) $p, '/' ) );
			}, $paths );
			return array( 'done' => tm_cache_refresh( $urls ) );
		},
	) );
} );
