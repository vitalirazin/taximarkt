<?php
/**
 * Performance: WordPress-Ballast entfernen und LiteSpeed Cache richtig steuern.
 * Ziel: pro Seite 1 CSS-Datei, 1 kleines JS (defer), kein jQuery im Frontend.
 */

defined( 'ABSPATH' ) || exit;

// Emojis, oEmbed-Discovery, RSD, wlwmanifest, Generator, Shortlinks
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
add_filter( 'emoji_svg_url', '__return_false' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'wp_oembed_add_host_js' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );

add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() ) {
		return;
	}
	// Block-Styles nur dort, wo Blockinhalte vorkommen (Beiträge/Seiten mit Blöcken).
	$blocks = is_singular() && has_blocks( get_queried_object() );
	if ( ! $blocks ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	}
	wp_dequeue_style( 'core-block-supports' );
	// Dashicons nur für angemeldete Redakteure (Admin-Leiste).
	if ( ! is_admin_bar_showing() ) {
		wp_dequeue_style( 'dashicons' );
	}
	// jQuery nur, wenn ein anderer Baustein es ausdrücklich braucht und nicht für Gäste.
	if ( ! is_user_logged_in() ) {
		wp_deregister_script( 'wp-embed' );
	}
}, 100 );

/** Keine Gutenberg-SVG-Filter im Body. */
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );

/** Heartbeat im Frontend abschalten, im Backend verlangsamen. */
add_action( 'init', function () {
	if ( ! is_admin() ) {
		wp_deregister_script( 'heartbeat' );
	}
}, 1 );
add_filter( 'heartbeat_settings', function ( $s ) {
	$s['interval'] = 60;
	return $s;
} );

/* ------------------------------------------------- Backend schneller (nur Admin/Login) */

/**
 * WP-Cron im Backend und auf der Login-Seite nicht vom Server anstoßen lassen, sondern vom Browser
 * nach dem Laden der Seite. Der serverseitige Anstoß (Aufruf der eigenen wp-cron.php) blockiert auf
 * IONOS jeden betroffenen Seitenaufruf um ~0,7–1 s; ein vorzeitiges Beenden der Antwort
 * (fastcgi_finish_request) gibt es dort nicht. Fällige Aufgaben laufen genauso, nur ohne Wartezeit.
 * Admin-Ajax (z. B. Heartbeat) und Besucherseiten bleiben unverändert.
 */
add_action( 'init', function () {
	$login = isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'];
	if ( ! ( is_admin() || $login ) || wp_doing_ajax() || wp_doing_cron() || ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) ) {
		return;
	}
	foreach ( array( array( 'init', 'wp_cron' ), array( 'wp_loaded', '_wp_cron' ) ) as $h ) {
		$prio = has_action( $h[0], $h[1] );
		if ( false !== $prio ) {
			remove_action( $h[0], $h[1], $prio );
		}
	}
	$print = function () {
		$crons = _get_cron_array();
		$first = is_array( $crons ) && $crons ? (int) array_key_first( $crons ) : 0;
		if ( ! $first || $first > time() ) {
			return; // nichts fällig
		}
		$lock = (float) get_transient( 'doing_cron' );
		if ( $lock && $lock + WP_CRON_LOCK_TIMEOUT > microtime( true ) ) {
			return; // läuft gerade
		}
		printf(
			'<script>window.addEventListener("load",function(){setTimeout(function(){fetch(%s,{method:"POST",credentials:"omit",keepalive:true}).catch(function(){})},300)});</script>' . "\n",
			wp_json_encode( site_url( 'wp-cron.php' ) )
		);
	};
	add_action( 'admin_print_footer_scripts', $print, 99 );
	add_action( 'login_footer', $print, 99 );
}, 0 );

/**
 * WP Fastest Cache hängt im Backend an seine CSS/JS-Dateien bei jedem Aufruf die aktuelle Zeit als Version
 * (?ver=<Zeitstempel>), dadurch lädt der Browser sie jedes Mal neu. Feste Version = Browser-Cache greift.
 */
add_filter( 'style_loader_src', 'tm_admin_wpfc_ver', 20 );
add_filter( 'script_loader_src', 'tm_admin_wpfc_ver', 20 );
function tm_admin_wpfc_ver( $src ) {
	if ( is_admin() && false !== strpos( $src, '/plugins/wp-fastest-cache/' ) && preg_match( '/[?&]ver=\d{9,}/', $src ) ) {
		$file = WP_PLUGIN_DIR . '/' . preg_replace( '~^.*/plugins/|\?.*$~', '', $src );
		$src  = preg_replace( '/([?&]ver=)\d{9,}/', '${1}' . ( is_file( $file ) ? filemtime( $file ) : 'wpfc' ), $src );
	}
	return $src;
}

/**
 * WP Fastest Cache: Preload nur alle 30 statt alle 5 Minuten (das Plugin bietet dafür keine Einstellung;
 * „everyfiveminute“ wird nur von WPFC benutzt). Weniger Hintergrundlast auf dem Server,
 * die Plugin-Einstellungen selbst bleiben unverändert.
 */
add_filter( 'cron_schedules', function ( $s ) {
	if ( isset( $s['everyfiveminute'] ) ) {
		$s['everyfiveminute']['interval'] = 30 * MINUTE_IN_SECONDS;
		$s['everyfiveminute']['display']  = 'Alle 30 Minuten (Taximarkt)';
	}
	return $s;
}, 99 );

/** Weniger Revisionen in der Datenbank. */
add_filter( 'wp_revisions_to_keep', function ( $num, $post ) {
	return in_array( $post->post_type, array( TM_PT, 'tm_firma' ), true ) ? 0 : 5;
}, 10, 2 );

/** Bildgrößen für Karten (4:3) und Galerie. */
add_action( 'after_setup_theme', function () {
	add_image_size( 'tm-card', 480, 360, true );
	add_image_size( 'tm-gallery', 1200, 900, false );
} );

/** Nur benötigte Zwischengrößen erzeugen (spart Speicher und Upload-Zeit). */
add_filter( 'intermediate_image_sizes_advanced', function ( $sizes ) {
	unset( $sizes['1536x1536'], $sizes['2048x2048'], $sizes['medium_large'] );
	return $sizes;
} );

/** Hochgeladene Riesenbilder auf 2000 px begrenzen. */
add_filter( 'big_image_size_threshold', function () {
	return 2000;
} );

/** WebP-Ausgabe für JPEG-Uploads (falls der Server es kann). */
add_filter( 'image_editor_output_format', function ( $formats ) {
	if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		$formats['image/jpeg'] = 'image/webp';
	}
	return $formats;
} );

/* --------------------------------------------------------- LiteSpeed Cache */

/**
 * Persönliche Seiten nie cachen. Gäste-Seiten (Start, Suche, Anzeigen) werden gecacht;
 * Gäste-Formulare nutzen deshalb keine Nonces (siehe tm_guest_form_ok()).
 */
add_action( 'template_redirect', function () {
	if ( tm_is_private_page() || is_user_logged_in() || isset( $_GET['tm_msg'] ) ) { // phpcs:ignore
		do_action( 'litespeed_control_set_nocache', 'taximarkt: private' );
		if ( ! headers_sent() ) {
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
		}
		nocache_headers();
	}
}, 0 );

/** Nach Änderungen an Anzeigen die betroffenen Listen leeren. */
add_action( 'save_post_' . TM_PT, function ( $id ) {
	do_action( 'litespeed_purge_post', $id );
	do_action( 'litespeed_purge_url', get_post_type_archive_link( TM_PT ) );
	do_action( 'litespeed_purge_url', home_url( '/' ) );
	wp_cache_delete( 'tm_cat_counts', 'tm' );
} );
