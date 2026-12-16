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
 * WP-Cron im Backend und auf der Login-Seite erst anstoßen, nachdem die Seite ausgeliefert ist.
 * Das Anstoßen (Aufruf der eigenen wp-cron.php) blockiert auf IONOS bis zu ~1 s pro Seitenaufruf.
 * Besucherseiten bleiben unverändert.
 */
add_action( 'init', function () {
	$login = isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'];
	if ( ! ( is_admin() || $login ) || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	$finish = function_exists( 'fastcgi_finish_request' ) ? 'fastcgi_finish_request' : ( function_exists( 'litespeed_finish_request' ) ? 'litespeed_finish_request' : '' );
	if ( '' === $finish ) {
		return;
	}
	$hook = has_action( 'wp_loaded', '_wp_cron' ) ? array( 'wp_loaded', '_wp_cron' ) : ( has_action( 'init', 'wp_cron' ) ? array( 'init', 'wp_cron' ) : null );
	if ( ! $hook ) {
		return;
	}
	remove_action( $hook[0], $hook[1], has_action( $hook[0], $hook[1] ) );
	add_action( 'shutdown', function () use ( $finish, $hook ) {
		// Nur bei fertig ausgegebenen Seiten vorzeitig beenden (nicht bei Weiterleitungen, Downloads o. Ä.).
		if ( did_action( 'admin_footer' ) || did_action( 'login_footer' ) ) {
			call_user_func( $finish );
		}
		call_user_func( $hook[1] );
	}, PHP_INT_MAX );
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
