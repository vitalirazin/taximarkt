<?php
/**
 * Bilder schlank ausliefern:
 * - srcset ohne Riesenbilder (höchstens 1200 px breit), damit Handys mit hoher Pixeldichte
 *   für eine Anzeigenkarte nicht das 2560-px-Original laden.
 * - Fehlende Größen (Karte 480×360 und 720×540, Galerie 1200×900, Vorschau 150×150, Hero 480/800 px) als WebP nachrechnen:
 *   REST tm/v1/images (nur Admins), in Stapeln. Originale bleiben unverändert.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'max_srcset_image_width', function () {
	return 1200;
} );

/** Größere Kartenvariante (720×540) für Handys mit hoher Pixeldichte – statt des 1200-px-Galeriebilds. */
add_action( 'after_setup_theme', function () {
	add_image_size( 'tm-card-l', 720, 540, true );
}, 20 );

/** WebP-Qualität 75 (kaum sichtbarer Unterschied, deutlich kleinere Dateien). */
add_filter( 'wp_editor_set_quality', function ( $q, $mime ) {
	return 'image/webp' === $mime ? 75 : $q;
}, 10, 2 );

/** Bildgrößen, die für alte Uploads nachgerechnet werden. */
const TM_IMG_SIZES = array(
	'tm-card'    => array( 480, 360, true ),
	'tm-card-l'  => array( 720, 540, true ),
	'tm-gallery' => array( 1200, 900, false ),
	'thumbnail'  => array( 150, 150, true ),
);

/** Zusätzliche Größen nur für das Hero-Bild der Startseite (Seitenverhältnis bleibt). */
const TM_HERO_IMG_SIZES = array(
	'tm-hero-480' => array( 480, null, false ),
	'tm-hero-800' => array( 800, null, false ), // Handys: 412 px × 1,75 bzw. 375 px × 2
);

/**
 * Fehlende Größen als WebP (Qualität 75) erzeugen.
 * Vorhandene WebP-Größen bleiben. Liefert die Namen der erzeugten Größen.
 */
function tm_image_make_sizes( $id, $sizes = TM_IMG_SIZES ) {
	$meta = wp_get_attachment_metadata( $id );
	if ( ! is_array( $meta ) || empty( $meta['file'] ) ) {
		return array();
	}
	$src = wp_get_original_image_path( $id );
	$src = $src && file_exists( $src ) ? $src : get_attached_file( $id );
	if ( ! $src || ! file_exists( $src ) ) {
		return array();
	}
	$dir  = dirname( get_attached_file( $id ) );
	$base = pathinfo( $meta['file'], PATHINFO_FILENAME );
	$made = array();
	foreach ( $sizes as $name => $s ) {
		$have = $meta['sizes'][ $name ] ?? null;
		if ( $have && 'image/webp' === ( $have['mime-type'] ?? '' ) ) {
			continue;
		}
		// Nur verkleinern, nie vergrößern (sonst wird das Original selbst gezeigt).
		if ( (int) ( $meta['width'] ?? 0 ) <= $s[0] && ( null === $s[1] || (int) ( $meta['height'] ?? 0 ) <= $s[1] ) ) {
			continue;
		}
		$ed = wp_get_image_editor( $src );
		if ( is_wp_error( $ed ) || ! $ed->supports_mime_type( 'image/webp' ) ) {
			break;
		}
		$ed->set_quality( 75 );
		if ( is_wp_error( $ed->resize( $s[0], $s[1], $s[2] ) ) ) {
			continue;
		}
		$res = $ed->save( $dir . '/' . $base . '-' . $name . '.webp', 'image/webp' );
		if ( is_wp_error( $res ) ) {
			continue;
		}
		$meta['sizes'][ $name ] = array(
			'file'      => $res['file'],
			'width'     => $res['width'],
			'height'    => $res['height'],
			'mime-type' => 'image/webp',
			'filesize'  => isset( $res['path'] ) && file_exists( $res['path'] ) ? filesize( $res['path'] ) : 0,
		);
		$made[] = $name;
	}
	if ( $made ) {
		wp_update_attachment_metadata( $id, $meta );
	}
	return $made;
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
			$hero = 0 === $off ? attachment_url_to_postid( (string) get_theme_mod( 'tm_hero_image' ) ) : 0;
			if ( $hero ) {
				$m = tm_image_make_sizes( $hero, TM_HERO_IMG_SIZES );
				if ( $m ) {
					$made[ 'hero-' . $hero ] = $m;
				}
			}
			foreach ( array_slice( $ids, $off, $size ) as $id ) {
				$m = tm_image_make_sizes( $id );
				if ( $m ) {
					$made[ $id ] = $m;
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
