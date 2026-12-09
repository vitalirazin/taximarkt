<?php
/**
 * Sicherheit: Benutzernamen nicht über REST/Autor-Scan preisgeben, XML-RPC aus,
 * Sicherheits-Header. (Login-Schutz gegen Passwort-Raten: siehe accounts.php)
 */

defined( 'ABSPATH' ) || exit;

/** XML-RPC wird nicht gebraucht (häufiges Angriffsziel). */
add_filter( 'xmlrpc_enabled', '__return_false' );

/** /wp-json/wp/v2/users nur für angemeldete Redakteure. */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( current_user_can( 'list_users' ) ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
} );

/** ?author=1 nicht auf den Benutzernamen weiterleiten. */
add_action( 'template_redirect', function () {
	if ( isset( $_GET['author'] ) && ! is_admin() ) { // phpcs:ignore
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

/** Benutzernamen nicht als CSS-Klasse im Kommentar-Markup. */
add_filter( 'comment_class', function ( $classes ) {
	return array_filter( $classes, function ( $c ) {
		return 0 !== strpos( $c, 'comment-author-' );
	} );
} );

add_action( 'send_headers', function () {
	if ( is_admin() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
} );

/** Allgemeine Fehlermeldung beim Login (kein Hinweis, ob der Benutzer existiert). */
add_filter( 'login_errors', function () {
	return 'Anmeldung fehlgeschlagen.';
} );
