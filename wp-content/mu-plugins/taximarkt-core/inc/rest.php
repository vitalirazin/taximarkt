<?php
/**
 * Kleine REST-Endpunkte für das Frontend-JavaScript (kein jQuery, kein admin-ajax).
 *   POST /wp-json/tm/v1/view/<id>   Aufruf zählen (öffentlich, 1× je Besucher/Tag per Cookie im JS)
 *   GET  /wp-json/tm/v1/phone/<id>  Telefonnummer erst auf Klick laden (Schutz vor Spam-Robotern)
 *   POST /wp-json/tm/v1/fav/<id>    Merkliste umschalten (angemeldet, Nonce wp_rest)
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	register_rest_route( 'tm/v1', '/view/(?P<id>\d+)', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			return array( 'views' => tm_count_view( (int) $r['id'] ) );
		},
	) );

	register_rest_route( 'tm/v1', '/phone/(?P<id>\d+)', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			$id = (int) $r['id'];
			$pt = get_post_type( $id );
			if ( ! in_array( $pt, array( TM_PT, 'tm_firma' ), true ) || 'publish' !== get_post_status( $id ) ) {
				return new WP_Error( 'tm_not_found', 'Nicht gefunden', array( 'status' => 404 ) );
			}
			$key = 'tm_rl_phone_' . md5( tm_client_ip() );
			$n   = (int) get_transient( $key );
			if ( $n > 60 ) {
				return new WP_Error( 'tm_limit', 'Zu viele Abrufe', array( 'status' => 429 ) );
			}
			set_transient( $key, $n + 1, HOUR_IN_SECONDS );
			if ( 'tm_firma' === $pt ) {
				$phone = tm_firma_get( $id, 'tel' );
			} else {
				$phone = tm_get( $id, 'phone' );
				if ( ! $phone ) {
					$phone = get_user_meta( (int) get_post_field( 'post_author', $id ), tm_meta_key( 'u_phone' ), true );
				}
			}
			$res = rest_ensure_response( array( 'phone' => (string) $phone ) );
			$res->header( 'Cache-Control', 'no-store' );
			$res->header( 'X-Robots-Tag', 'noindex' );
			return $res;
		},
	) );

	register_rest_route( 'tm/v1', '/fav/(?P<id>\d+)', array(
		'methods'             => 'POST',
		'permission_callback' => 'is_user_logged_in',
		'callback'            => function ( WP_REST_Request $r ) {
			$on = tm_toggle_fav( (int) $r['id'] );
			return array( 'fav' => $on, 'count' => count( tm_get_favs() ) );
		},
	) );
} );
