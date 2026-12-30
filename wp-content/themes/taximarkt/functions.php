<?php
/**
 * Taximarkt Theme.
 * Die Geschäftslogik steckt im Must-Use-Plugin „Taximarkt Core“; das Theme ist nur Darstellung.
 */

defined( 'ABSPATH' ) || exit;

define( 'TM_THEME_VERSION', '1.0.0' );

if ( ! function_exists( 'tm_get' ) ) {
	// Ohne Core-Plugin nur ein Hinweis statt eines Fehlers.
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p>Das Theme „Taximarkt“ braucht das Must-Use-Plugin <code>wp-content/mu-plugins/taximarkt-core.php</code>.</p></div>';
	} );
	return;
}

require_once __DIR__ . '/inc/template-tags.php';
require_once __DIR__ . '/inc/customizer.php';
require_once __DIR__ . '/inc/shortcodes.php';
require_once __DIR__ . '/inc/legal.php';
require_once __DIR__ . '/inc/top.php';
require_once __DIR__ . '/inc/briefing.php';
require_once __DIR__ . '/inc/platzhalter.php';
require_once __DIR__ . '/inc/verlaengerung.php';
require_once __DIR__ . '/inc/unbegrenzt.php';
require_once __DIR__ . '/inc/genehmigung.php';
require_once __DIR__ . '/inc/diagnose.php';
require_once __DIR__ . '/inc/weiterleitungen.php';
require_once __DIR__ . '/inc/cache.php';
require_once __DIR__ . '/inc/images.php';
require_once __DIR__ . '/inc/orte.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 320, 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'responsive-embeds' );
	register_nav_menus( array(
		'footer_service' => 'Footer: Service',
		'footer_legal'   => 'Footer: Rechtliches',
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	wp_register_style( 'taximarkt', false, array(), TM_THEME_VERSION ); // phpcs:ignore
	wp_enqueue_style( 'taximarkt' );
	wp_add_inline_style( 'taximarkt', tm_inline_css() );
	wp_enqueue_script( 'taximarkt', $uri . '/assets/js/app.js', array(), TM_THEME_VERSION . '.' . filemtime( $dir . '/assets/js/app.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'taximarkt', 'TM', array(
		'rest'     => esc_url_raw( rest_url( 'tm/v1/' ) ),
		'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		'loggedIn' => is_user_logged_in(),
		'login'    => tm_url( 'konto' ),
		'view'     => is_singular( TM_PT ) ? get_queried_object_id() : 0,
	) );
	if ( is_singular( 'post' ) && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
} );

/** Das Hero-Bild der Startseite früh laden (LCP) – mit denselben Größen wie das <img>, damit der Browser nur eine Datei lädt. */
add_action( 'wp_head', function () {
	if ( is_front_page() ) {
		$img = get_theme_mod( 'tm_hero_image' );
		if ( $img ) {
			$set = tm_hero_srcset( $img );
			echo '<link rel="preload" as="image" href="' . esc_url( $img ) . '"'
				. ( $set ? ' imagesrcset="' . esc_attr( $set ) . '" imagesizes="' . esc_attr( TM_HERO_SIZES ) . '"' : '' )
				. ' fetchpriority="high">' . "\n";
		}
	}
}, 1 );

/** Angezeigte Breite des Hero-Bilds: Handy volle Breite, sonst höchstens 400 px (siehe .hero .pic in app.css). */
const TM_HERO_SIZES = '(max-width:640px) 100vw, 400px';

/** srcset des Hero-Bilds (falls es ein Bild aus der Mediathek ist und kleinere Größen hat). */
function tm_hero_srcset( $url ) {
	$id = attachment_url_to_postid( $url );
	if ( ! $id ) {
		return '';
	}
	$meta = wp_get_attachment_metadata( $id );
	$set  = array();
	foreach ( (array) ( $meta['sizes'] ?? array() ) as $name => $s ) {
		if ( 0 === strpos( $name, 'tm-hero-' ) ) {
			$set[ (int) $s['width'] ] = dirname( $url ) . '/' . $s['file'] . ' ' . (int) $s['width'] . 'w';
		}
	}
	if ( ! $set ) {
		return '';
	}
	$set[ (int) $meta['width'] ] = $url . ' ' . (int) $meta['width'] . 'w';
	ksort( $set );
	return implode( ', ', $set );
}

/** Hero-Bild (LCP): sofort laden, hohe Priorität, passende Größe je Bildschirm. */
function tm_hero_img( $url, $alt ) {
	$set = tm_hero_srcset( $url );
	return '<img src="' . esc_url( $url ) . '"'
		. ( $set ? ' srcset="' . esc_attr( $set ) . '" sizes="' . esc_attr( TM_HERO_SIZES ) . '"' : '' )
		. ' alt="' . esc_attr( $alt ) . '" fetchpriority="high" loading="eager" decoding="async" width="900" height="1000">';
}

/**
 * CSS direkt im HTML statt als blockierende Datei (spart eine Anfrage vor dem ersten Bild;
 * kein Flackern, da alles Nötige sofort da ist). Das CSS ist klein (~7 KB komprimiert).
 */
function tm_inline_css() {
	$file = get_template_directory() . '/assets/css/app.css';
	$key  = 'tm_css_' . filemtime( $file );
	$css  = get_transient( $key );
	if ( false === $css ) {
		$css = (string) file_get_contents( $file ); // phpcs:ignore
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		$css = trim( preg_replace( '/\s*\n\s*/', ' ', $css ) );
		set_transient( $key, $css, WEEK_IN_SECONDS );
	}
	return $css;
}

/**
 * Site-Icon (Favicon, Homescreen) aus dem Theme: Taximarkt-Icon (Kreis).
 * Ersetzt ein evtl. altes Website-Icon aus Design → Customizer.
 */
remove_action( 'wp_head', 'wp_site_icon', 99 );
add_action( 'wp_head', 'tm_site_icon_links', 99 );
add_action( 'login_head', 'tm_site_icon_links', 99 );
function tm_site_icon_links() {
	$u = get_template_directory_uri() . '/assets/img/';
	$v = '?v=2';
	echo '<link rel="icon" href="' . esc_url( $u . 'icon.svg' . $v ) . '" type="image/svg+xml">' . "\n";
	echo '<link rel="icon" href="' . esc_url( $u . 'icon-192.png' . $v ) . '" sizes="192x192" type="image/png">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( $u . 'icon-180.png' . $v ) . '">' . "\n";
	echo '<link rel="manifest" href="' . esc_url( $u . 'site.webmanifest' . $v ) . '">' . "\n";
}

/** Body-Klassen ohne Benutzernamen. */
add_filter( 'body_class', function ( $c ) {
	return array_filter( $c, function ( $x ) {
		return 0 !== strpos( $x, 'author-' );
	} );
} );

/** Auszugslänge für News-Karten. */
add_filter( 'excerpt_length', function () {
	return 28;
} );
add_filter( 'excerpt_more', function () {
	return ' …';
} );

/** Hinweis-Meldungen (?tm_msg=...) als Text. */
function tm_notices() {
	$code = isset( $_GET['tm_msg'] ) ? sanitize_key( $_GET['tm_msg'] ) : ''; // phpcs:ignore
	$out  = '';
	if ( $code ) {
		$n = 'b2b_missing' === $code ? array( 'bad', 'Dieses Werbeformat buchen nur Unternehmer. Bitte Firmenname angeben und bestätigen, dass Sie als Unternehmer buchen.' ) : tm_notice_text( $code );
		if ( $n ) {
			$out .= '<p class="note ' . esc_attr( $n[0] ) . '" role="' . ( 'bad' === $n[0] ? 'alert' : 'status' ) . '">' . esc_html( $n[1] ) . '</p>';
		}
	}
	if ( 'reg_error' === $code ) {
		$errs = get_transient( 'tm_reg_err_' . md5( tm_client_ip() ) );
		if ( $errs ) {
			$out .= '<ul class="note bad">' . implode( '', array_map( function ( $e ) {
				return '<li>' . esc_html( $e ) . '</li>';
			}, $errs ) ) . '</ul>';
		}
	}
	return $out ? '<div class="notices">' . $out . '</div>' : '';
}

/** Gespeicherte Formulardaten nach Fehler (Anzeige aufgeben, Firmenprofil). */
function tm_form_state() {
	static $s = null;
	if ( null === $s ) {
		$uid = get_current_user_id();
		$s   = $uid ? get_transient( 'tm_form_' . $uid ) : false;
		if ( $uid && $s ) {
			delete_transient( 'tm_form_' . $uid );
		}
		$s = is_array( $s ) ? $s : array( 'errors' => array(), 'data' => array() );
	}
	return $s;
}
