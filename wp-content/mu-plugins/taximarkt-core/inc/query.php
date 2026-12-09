<?php
/**
 * Suche, Filter und Sortierung für /alle-anzeigen/, Kategorie- und Ortsseiten.
 *
 * GET-Parameter (alle optional):
 *   q, bereich, rtcl_category (Slug, mehrere mit Komma), rtcl_location, ort (PLZ-Anfang oder Ortsname),
 *   pmin, pmax, antrieb[] , seller (privat|gewerblich), foto (1), sort.
 * rtcl_category=…,… ist der alte Parameter von Classified Listing und funktioniert weiter.
 */

defined( 'ABSPATH' ) || exit;

const TM_PER_PAGE = 12;

function tm_sort_options() {
	return array(
		'neu'       => 'Neueste zuerst',
		'alt'       => 'Älteste zuerst',
		'pa'        => 'Preis aufsteigend',
		'pd'        => 'Preis absteigend',
		'views'     => 'Am meisten angesehen',
		'views_asc' => 'Am wenigsten angesehen',
		'az'        => 'A bis Z',
		'za'        => 'Z bis A',
	);
}

/** Aktuelle Suchparameter aus der URL (bereinigt). */
function tm_search_args( $src = null ) {
	$src = null === $src ? $_GET : $src; // phpcs:ignore
	$g   = function ( $k ) use ( $src ) {
		return isset( $src[ $k ] ) && ! is_array( $src[ $k ] ) ? sanitize_text_field( wp_unslash( $src[ $k ] ) ) : '';
	};
	$cats = array_filter( array_map( 'sanitize_title', explode( ',', $g( 'rtcl_category' ) ) ) );
	$ant  = isset( $src['antrieb'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $src['antrieb'] ) ) : array();
	$sort = $g( 'sort' );
	$args = array(
		'q'       => $g( 'q' ),
		'bereich' => sanitize_key( $g( 'bereich' ) ),
		'cats'    => array_values( $cats ),
		'loc'     => sanitize_title( $g( 'rtcl_location' ) ),
		'ort'     => $g( 'ort' ),
		'pmin'    => preg_replace( '/\D/', '', $g( 'pmin' ) ),
		'pmax'    => preg_replace( '/\D/', '', $g( 'pmax' ) ),
		'antrieb' => array_values( array_intersect( $ant, array( 'Hybrid', 'Elektro', 'Diesel', 'Benzin', 'Erdgas' ) ) ),
		'seller'  => in_array( $g( 'seller' ), array( 'privat', 'gewerblich' ), true ) ? $g( 'seller' ) : '',
		'foto'    => '1' === $g( 'foto' ) ? '1' : '',
		'sort'    => isset( tm_sort_options()[ $sort ] ) ? $sort : 'neu',
	);
	if ( ! isset( tm_areas()[ $args['bereich'] ] ) ) {
		$args['bereich'] = '';
	}
	return $args;
}

/** Hat die Suche Filter jenseits der Grundansicht? (dann noindex) */
function tm_search_is_filtered( $a ) {
	return $a['q'] || $a['ort'] || $a['pmin'] || $a['pmax'] || $a['antrieb'] || $a['seller'] || $a['foto'] || 'neu' !== $a['sort'] || count( $a['cats'] ) > 1;
}

/**
 * WP_Query-Argumente aus Suchparametern bauen.
 * $context_term: Term der aktuellen Kategorie-/Ortsseite (wird automatisch berücksichtigt).
 */
function tm_build_query_args( $a, $base = array() ) {
	$q = array_merge( array(
		'post_type'      => TM_PT,
		'post_status'    => 'publish',
		'posts_per_page' => TM_PER_PAGE,
	), $base );

	$tax  = isset( $q['tax_query'] ) ? $q['tax_query'] : array();
	$meta = isset( $q['meta_query'] ) ? $q['meta_query'] : array();

	$cats = $a['cats'];
	if ( ! $cats && $a['bereich'] ) {
		$cats = tm_area_slugs( $a['bereich'] );
	}
	if ( $cats ) {
		$tax[] = array( 'taxonomy' => TM_TAX_CAT, 'field' => 'slug', 'terms' => $cats, 'include_children' => true );
	}
	if ( $a['loc'] ) {
		$tax[] = array( 'taxonomy' => TM_TAX_LOC, 'field' => 'slug', 'terms' => array( $a['loc'] ), 'include_children' => true );
	}
	if ( $a['q'] ) {
		$q['s'] = $a['q'];
	}
	if ( $a['ort'] ) {
		$ids           = tm_ids_for_place( $a['ort'] );
		$q['post__in'] = $ids ? $ids : array( 0 );
	}
	if ( '' !== $a['pmin'] || '' !== $a['pmax'] ) {
		$min    = '' !== $a['pmin'] ? (int) $a['pmin'] : 0;
		$max    = '' !== $a['pmax'] ? (int) $a['pmax'] : PHP_INT_MAX;
		$meta[] = array( 'key' => tm_meta_key( 'price' ), 'value' => array( $min, $max ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' );
	}
	if ( $a['antrieb'] ) {
		$meta[] = array( 'key' => tm_meta_key( 'antrieb' ), 'value' => $a['antrieb'], 'compare' => 'IN' );
	}
	if ( 'gewerblich' === $a['seller'] ) {
		$meta[] = array( 'key' => tm_meta_key( 'seller' ), 'value' => 'gewerblich' );
	} elseif ( 'privat' === $a['seller'] ) {
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => tm_meta_key( 'seller' ), 'value' => 'gewerblich', 'compare' => '!=' ),
			array( 'key' => tm_meta_key( 'seller' ), 'compare' => 'NOT EXISTS' ),
		);
	}
	if ( $a['foto'] ) {
		$meta[] = array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' );
	}

	switch ( $a['sort'] ) {
		case 'alt':
			$q['orderby'] = 'date';
			$q['order']   = 'ASC';
			break;
		case 'az':
		case 'za':
			$q['orderby'] = 'title';
			$q['order']   = 'az' === $a['sort'] ? 'ASC' : 'DESC';
			break;
		case 'pa':
		case 'pd':
		case 'views':
		case 'views_asc':
			$key    = in_array( $a['sort'], array( 'pa', 'pd' ), true ) ? 'price' : 'views';
			$meta[] = array(
				'relation'  => 'OR',
				'tm_sortkey' => array( 'key' => tm_meta_key( $key ), 'compare' => 'EXISTS', 'type' => 'NUMERIC' ),
				array( 'key' => tm_meta_key( $key ), 'compare' => 'NOT EXISTS' ),
			);
			$q['orderby'] = array( 'tm_sortkey' => in_array( $a['sort'], array( 'pa', 'views_asc' ), true ) ? 'ASC' : 'DESC', 'date' => 'DESC' );
			$q['tm_nulls_last'] = true;
			break;
		default:
			$q['orderby']      = 'date';
			$q['order']        = 'DESC';
			$q['tm_top_first'] = true;
	}

	if ( $tax ) {
		$q['tax_query'] = array_merge( array( 'relation' => 'AND' ), $tax );
	}
	if ( $meta ) {
		$q['meta_query'] = array_merge( array( 'relation' => 'AND' ), $meta );
	}
	return $q;
}

/** Anzeigen-IDs zu einer PLZ (Anfang) oder einem Ortsnamen. */
function tm_ids_for_place( $ort ) {
	global $wpdb;
	$ort = trim( $ort );
	$ids = array();
	if ( preg_match( '/^\d{2,5}$/', $ort ) ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s", tm_meta_key( 'zipcode' ), $wpdb->esc_like( $ort ) . '%' ) );
	} else {
		$terms = get_terms( array( 'taxonomy' => TM_TAX_LOC, 'name__like' => $ort, 'hide_empty' => false, 'fields' => 'ids' ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$all = $terms;
			foreach ( $terms as $tid ) {
				$all = array_merge( $all, get_term_children( $tid, TM_TAX_LOC ) );
			}
			$ids = get_posts( array(
				'post_type'      => TM_PT,
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( array( 'taxonomy' => TM_TAX_LOC, 'terms' => $all ) ),
			) );
		}
		$like = '%' . $wpdb->esc_like( $ort ) . '%';
		$ids  = array_merge( $ids, $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s", tm_meta_key( 'address' ), $like ) ) );
	}
	return array_values( array_unique( array_map( 'intval', $ids ) ) );
}

/** Hauptabfrage auf Anzeigen-Seiten anpassen. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( ! ( $q->is_post_type_archive( TM_PT ) || $q->is_tax( array( TM_TAX_CAT, TM_TAX_LOC ) ) ) ) {
		return;
	}
	$args = tm_build_query_args( tm_search_args() );
	foreach ( array( 'post_type', 'posts_per_page', 's', 'post__in', 'orderby', 'order', 'meta_query', 'tm_top_first', 'tm_nulls_last' ) as $k ) {
		if ( isset( $args[ $k ] ) ) {
			$q->set( $k, $args[ $k ] );
		}
	}
	if ( isset( $args['tax_query'] ) ) {
		// Kategorie/Ort der aktuellen Seite bleibt erhalten, Filter kommen dazu.
		$existing = $q->get( 'tax_query' );
		$q->set( 'tax_query', array_merge( is_array( $existing ) ? $existing : array(), $args['tax_query'] ) );
	}
	$q->set( 'post_status', 'publish' );
} );

/** Top-Anzeigen zuerst, und leere Sortierwerte ans Ende. */
add_filter( 'posts_clauses', function ( $clauses, $q ) {
	global $wpdb;
	if ( $q->get( 'tm_top_first' ) ) {
		$keys              = "'" . esc_sql( tm_meta_key( 'top' ) ) . "','" . esc_sql( tm_meta_key( 'featured' ) ) . "'";
		$clauses['orderby'] = "(SELECT COUNT(*) FROM {$wpdb->postmeta} tmtop WHERE tmtop.post_id = {$wpdb->posts}.ID AND tmtop.meta_key IN ($keys) AND tmtop.meta_value = '1') DESC, " . $clauses['orderby'];
	}
	if ( $q->get( 'tm_nulls_last' ) && isset( $q->meta_query ) && $q->meta_query instanceof WP_Meta_Query ) {
		$c = $q->meta_query->get_clauses();
		if ( ! empty( $c['tm_sortkey']['alias'] ) ) {
			$clauses['orderby'] = esc_sql( $c['tm_sortkey']['alias'] ) . '.meta_value IS NULL ASC, ' . $clauses['orderby'];
		}
	}
	return $clauses;
}, 10, 2 );

/** Bei Suche nur in Titel und Text suchen (nicht in Auszug-Feldern anderer Typen). */
add_filter( 'posts_search_columns', function ( $cols, $search, $q ) {
	return TM_PT === $q->get( 'post_type' ) ? array( 'post_title', 'post_content' ) : $cols;
}, 10, 3 );
