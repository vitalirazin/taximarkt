<?php
/**
 * Besucher-Zähler in der Admin-Leiste (nur für Administratoren):
 * „👁 Heute X · 7 Tage Y · 30 Tage Z“ aus Koko Analytics, Klick öffnet Analytics.
 * Besucher sehen nichts davon; Werte werden 5 Minuten zwischengespeichert.
 */

defined( 'ABSPATH' ) || exit;

/** Besucherzahlen aus der Koko-Tabelle (Tage in Ortszeit, wie Koko sie speichert). */
function tm_adminbar_visitors() {
	$cached = get_transient( 'tm_adminbar_visitors' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$table = $wpdb->prefix . 'koko_analytics_site_stats';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
		return null;
	}
	$now   = current_datetime();
	$today = $now->format( 'Y-m-d' );
	$d7    = $now->modify( '-6 days' )->format( 'Y-m-d' );
	$from  = $now->modify( '-29 days' )->format( 'Y-m-d' );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT date, visitors FROM {$table} WHERE date BETWEEN %s AND %s", $from, $today ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$out   = array( 'heute' => 0, 'w' => 0, 'm' => 0 );
	foreach ( (array) $rows as $r ) {
		$v         = (int) $r->visitors;
		$out['m'] += $v;
		if ( $r->date >= $d7 ) {
			$out['w'] += $v;
		}
		if ( $r->date === $today ) {
			$out['heute'] += $v;
		}
	}
	set_transient( 'tm_adminbar_visitors', $out, 5 * MINUTE_IN_SECONDS );
	return $out;
}

add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$v = tm_adminbar_visitors();
	if ( ! $v ) {
		return;
	}
	$n = function ( $x ) {
		return number_format_i18n( $x );
	};
	$bar->add_node( array(
		'id'    => 'tm-besucher',
		'title' => '👁 Heute ' . $n( $v['heute'] ) . ' · 7 Tage ' . $n( $v['w'] ) . ' · 30 Tage ' . $n( $v['m'] ),
		'href'  => admin_url( 'index.php?page=koko-analytics' ),
		'meta'  => array( 'title' => 'Besucher laut Koko Analytics – Klick öffnet die Statistik' ),
	) );
}, 100 );
