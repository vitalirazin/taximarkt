<?php
/**
 * Bilder schlank ausliefern:
 * - srcset ohne Riesenbilder (höchstens 1200 px breit), damit Handys mit hoher Pixeldichte
 *   für eine Anzeigenkarte nicht das 2560-px-Original laden.
 * - Fehlende Kartenbilder (tm-card, 480×360) für ältere Uploads als WebP nachrechnen:
 *   REST tm/v1/images (nur Admins), in Stapeln. Originale bleiben unverändert.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'max_srcset_image_width', function () {
	return 1200;
} );

/** Kartenbild (tm-card) als WebP erzeugen, falls es fehlt oder kein WebP ist. true = erzeugt. */
function tm_image_make_card( $id ) {
	$meta = wp_get_attachment_metadata( $id );
	if ( ! is_array( $meta ) || empty( $meta['file'] ) ) {
		return false;
	}
	$card = $meta['sizes']['tm-card'] ?? null;
	if ( $card && 'image/webp' === ( $card['mime-type'] ?? '' ) ) {
		return false;
	}
	$src = wp_get_original_image_path( $id );
	$src = $src && file_exists( $src ) ? $src : get_attached_file( $id );
	if ( ! $src || ! file_exists( $src ) ) {
		return false;
	}
	$ed = wp_get_image_editor( $src );
	if ( is_wp_error( $ed ) || ! $ed->supports_mime_type( 'image/webp' ) ) {
		return false;
	}
	$ed->set_quality( 78 );
	$r = $ed->resize( 480, 360, true );
	if ( is_wp_error( $r ) ) {
		return false;
	}
	$dir  = dirname( get_attached_file( $id ) );
	$name = pathinfo( $meta['file'], PATHINFO_FILENAME ) . '-480x360-card.webp';
	$res  = $ed->save( $dir . '/' . $name, 'image/webp' );
	if ( is_wp_error( $res ) ) {
		return false;
	}
	$meta['sizes']['tm-card'] = array(
		'file'      => $res['file'],
		'width'     => $res['width'],
		'height'    => $res['height'],
		'mime-type' => 'image/webp',
		'filesize'  => isset( $res['path'] ) && file_exists( $res['path'] ) ? filesize( $res['path'] ) : 0,
	);
	wp_update_attachment_metadata( $id, $meta );
	return true;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'tm/v1', '/images', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function ( WP_REST_Request $req ) {
			@set_time_limit( 120 ); // phpcs:ignore
			// Nur Bilder, die als Anzeigen-, Firmen- oder Beitragsbild verwendet werden.
			global $wpdb;
			$ids = array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->posts} par ON par.ID = p.post_parent WHERE p.post_type = 'attachment' AND p.post_mime_type LIKE 'image/%' AND ( par.post_type IN ('" . TM_PT . "','tm_firma','post') OR p.ID IN ( SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' ) ) ORDER BY p.ID DESC" ) ); // phpcs:ignore
			$off  = max( 0, (int) $req->get_param( 'offset' ) );
			$size = min( 10, max( 1, (int) ( $req->get_param( 'size' ) ?: 5 ) ) );
			$made = array();
			foreach ( array_slice( $ids, $off, $size ) as $id ) {
				if ( tm_image_make_card( $id ) ) {
					$made[] = $id;
				}
			}
			return array(
				'total' => count( $ids ),
				'next'  => $off + $size < count( $ids ) ? $off + $size : null,
				'made'  => $made,
			);
		},
	) );
} );
