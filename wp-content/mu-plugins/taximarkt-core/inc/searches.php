<?php
/**
 * Suchaufträge: Mitglieder speichern eine Suche, neue Treffer kommen einmal täglich per E-Mail.
 * Gespeichert im Benutzer-Meta „tm_searches“.
 */

defined( 'ABSPATH' ) || exit;

function tm_get_searches( $uid = 0 ) {
	$uid = $uid ? $uid : get_current_user_id();
	$s   = $uid ? get_user_meta( $uid, 'tm_searches', true ) : array();
	return is_array( $s ) ? $s : array();
}

function tm_search_label( $a ) {
	$parts = array();
	if ( $a['cats'] ) {
		$t       = get_term_by( 'slug', $a['cats'][0], TM_TAX_CAT );
		$parts[] = $t ? $t->name : 'Anzeigen';
	} elseif ( $a['bereich'] ) {
		$parts[] = tm_areas()[ $a['bereich'] ]['name'];
	} else {
		$parts[] = 'Alle Anzeigen';
	}
	if ( $a['q'] ) {
		$parts[] = '„' . $a['q'] . '“';
	}
	if ( $a['ort'] ) {
		$parts[] = $a['ort'];
	}
	if ( $a['antrieb'] ) {
		$parts[] = implode( '/', $a['antrieb'] );
	}
	if ( $a['pmin'] || $a['pmax'] ) {
		$parts[] = ( $a['pmin'] ? $a['pmin'] : 0 ) . '–' . ( $a['pmax'] ? $a['pmax'] : '∞' ) . ' €';
	}
	return implode( ' · ', $parts );
}

function tm_search_url( $a ) {
	$q = array_filter( array(
		'q'             => $a['q'],
		'bereich'       => $a['bereich'],
		'rtcl_category' => implode( ',', $a['cats'] ),
		'rtcl_location' => $a['loc'],
		'ort'           => $a['ort'],
		'pmin'          => $a['pmin'],
		'pmax'          => $a['pmax'],
		'seller'        => $a['seller'],
		'foto'          => $a['foto'],
	) );
	if ( $a['antrieb'] ) {
		$q['antrieb'] = $a['antrieb'];
	}
	return add_query_arg( urlencode_deep( $q ), tm_url( 'anzeigen' ) );
}

/** Anzahl neuer Treffer seit $since (MySQL-Datum). */
function tm_search_new_hits( $a, $since, $count_only = true ) {
	$args                   = tm_build_query_args( $a, array( 'posts_per_page' => $count_only ? 1 : 10, 'fields' => 'ids' ) );
	$args['date_query']     = array( array( 'after' => $since, 'inclusive' => false ) );
	unset( $args['tm_top_first'], $args['tm_nulls_last'] );
	$q = new WP_Query( $args );
	return $count_only ? (int) $q->found_posts : $q->posts;
}

add_action( 'template_redirect', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['tm_action'] ) ) { // phpcs:ignore
		return;
	}
	$a = sanitize_key( wp_unslash( $_POST['tm_action'] ) ); // phpcs:ignore
	if ( 'search_save' !== $a && 'search_delete' !== $a ) {
		return;
	}
	tm_check_nonce( $a );
	$uid = get_current_user_id();
	if ( ! $uid ) {
		tm_redirect( tm_url( 'konto' ), 'error' );
	}
	$list = tm_get_searches( $uid );
	if ( 'search_save' === $a ) {
		parse_str( (string) wp_parse_url( tm_post( 'query', 'url' ) ? tm_post( 'query', 'url' ) : '', PHP_URL_QUERY ), $src );
		$args = tm_search_args( $src );
		if ( ! empty( $_POST['context_cat'] ) && ! $args['cats'] ) { // phpcs:ignore
			$args['cats'] = array( sanitize_title( wp_unslash( $_POST['context_cat'] ) ) ); // phpcs:ignore
		}
		array_unshift( $list, array(
			'args'    => $args,
			'label'   => tm_search_label( $args ),
			'created' => current_time( 'mysql' ),
			'seen'    => current_time( 'mysql' ),
		) );
		update_user_meta( $uid, 'tm_searches', array_slice( $list, 0, 20 ) );
		tm_redirect( tm_url( 'konto', 'suchauftraege' ), 'search_saved' );
	}
	$i = tm_post( 'index', 'int' );
	if ( isset( $list[ $i ] ) ) {
		array_splice( $list, $i, 1 );
		update_user_meta( $uid, 'tm_searches', $list );
	}
	tm_redirect( tm_url( 'konto', 'suchauftraege' ), 'search_deleted' );
} );

/** Täglicher Versand neuer Treffer. */
add_action( 'tm_daily', function () {
	$users = get_users( array( 'meta_key' => 'tm_searches', 'fields' => 'ID', 'number' => 2000 ) );
	foreach ( $users as $uid ) {
		$list    = tm_get_searches( $uid );
		$lines   = array();
		$changed = false;
		foreach ( $list as $i => $s ) {
			$ids = tm_search_new_hits( $s['args'], $s['seen'], false );
			if ( $ids ) {
				$lines[] = $s['label'] . ":\n" . implode( "\n", array_map( function ( $id ) {
					return '- ' . get_the_title( $id ) . ' – ' . get_permalink( $id );
				}, $ids ) );
				$list[ $i ]['seen'] = current_time( 'mysql' );
				$changed            = true;
			}
		}
		if ( $changed ) {
			update_user_meta( $uid, 'tm_searches', $list );
			$u = get_userdata( $uid );
			if ( $u ) {
				tm_mail( $u->user_email, 'Neue Anzeigen zu Ihren Suchaufträgen', "Guten Tag,\n\nes gibt neue Anzeigen zu Ihren Suchaufträgen:\n\n" . implode( "\n\n", $lines ) . "\n\nSuchaufträge verwalten: " . tm_url( 'konto', 'suchauftraege' ) );
			}
		}
	}
} );
