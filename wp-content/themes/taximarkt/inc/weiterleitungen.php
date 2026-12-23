<?php
/**
 * Alte Seiten, die es noch in der Datenbank gibt, die Besucher aber nicht mehr sehen sollen:
 * 301 auf die Startseite, nicht in der Sitemap und nicht im Cache-Aufbau (siehe inc/cache.php).
 */

defined( 'ABSPATH' ) || exit;

/** Slugs der alten Seiten. „startseite“ = frühere Elementor-Startseite (ID 7), ersetzt durch front-page.php. */
const TM_ALTE_SEITEN = array( 'startseite' );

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

/** Nach dem Filter in seo.php (Priorität 10), der post__not_in für Konto und Aufgeben setzt. */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'page' === $post_type ) {
		foreach ( TM_ALTE_SEITEN as $slug ) {
			$p = get_page_by_path( $slug );
			if ( $p && (int) get_option( 'page_on_front' ) !== $p->ID ) {
				$args['post__not_in'][] = $p->ID;
			}
		}
	}
	return $args;
}, 20, 2 );
