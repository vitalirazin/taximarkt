<?php
/**
 * Diagnose für Administratoren (Werkzeuge → Taximarkt-Diagnose):
 * PHP/OPcache, WP-Cron, Cache-Einstellungen, .htaccess und eine Zeitmessung der Seitenerzeugung.
 * Zeitmessung einer Seite: als Admin die Seite mit ?tm_profile=1 aufrufen (Ergebnis als HTML-Kommentar am Ende).
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------ Zeitmessung */

if ( isset( $_GET['tm_profile'] ) ) { // phpcs:ignore
	$tm_early           = isset( $GLOBALS['tm_prof_early'] ) ? $GLOBALS['tm_prof_early'] : array( 'marks' => array(), 'teile' => array() );
	$GLOBALS['tm_prof'] = array( 'marks' => $tm_early['marks'] + array( 'theme geladen' => microtime( true ) ), 'http' => array(), 'q' => 0, 'qt' => 0.0 );
	foreach ( array( 'after_setup_theme', 'init', 'wp_loaded', 'admin_init', 'current_screen', 'admin_head', 'wp', 'template_redirect', 'wp_head', 'admin_footer', 'wp_footer' ) as $h ) {
		add_action( $h, function () use ( $h ) {
			$GLOBALS['tm_prof']['marks'][ $h ] = microtime( true );
		}, -9999 );
	}
	add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
		$GLOBALS['tm_prof']['http_start'][ $url ] = microtime( true );
		return $pre;
	}, -9999, 3 );
	add_action( 'http_api_debug', function ( $r, $ctx, $cls, $args, $url ) {
		$s = $GLOBALS['tm_prof']['http_start'][ $url ] ?? microtime( true );
		$GLOBALS['tm_prof']['http'][] = round( ( microtime( true ) - $s ) * 1000 ) . ' ms ' . $url;
	}, 10, 5 );
	add_action( 'shutdown', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		global $wpdb;
		$p     = $GLOBALS['tm_prof'];
		$start = $_SERVER['REQUEST_TIME_FLOAT'] ?? $p['marks']['theme geladen'];
		$out   = "\n<!-- tm_profile\n";
		foreach ( $p['marks'] as $k => $t ) {
			$out .= sprintf( "%-18s %6d ms\n", $k, ( $t - $start ) * 1000 );
		}
		$out .= sprintf( "%-18s %6d ms\n", 'Ende', ( microtime( true ) - $start ) * 1000 );
		if ( ! empty( $GLOBALS['tm_prof_early']['teile'] ) ) {
			$t = $GLOBALS['tm_prof_early']['teile'];
			arsort( $t );
			$out .= 'Ladezeit je Teil: ' . implode( ', ', array_map( function ( $k, $v ) { return $k . ' ' . $v . ' ms'; }, array_keys( $t ), $t ) ) . "\n";
		}
		$out .= 'DB-Abfragen: ' . $wpdb->num_queries . "\n";
		$out .= 'Speicher max: ' . round( memory_get_peak_usage() / 1048576, 1 ) . " MB\n";
		$out .= 'Externe Aufrufe: ' . ( $p['http'] ? "\n  " . implode( "\n  ", $p['http'] ) : 'keine' ) . "\n-->";
		echo $out; // phpcs:ignore
	}, 9999 );
}

/* ------------------------------------------------------------ Admin-Seite */

add_action( 'admin_menu', function () {
	add_management_page( 'Taximarkt-Diagnose', 'Taximarkt-Diagnose', 'manage_options', 'tm-diagnose', 'tm_diagnose_page' );
} );

function tm_diagnose_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wpdb;
	$rows = array();

	$rows['PHP']        = PHP_VERSION . ' (' . PHP_SAPI . ')';
	$rows['memory_limit'] = ini_get( 'memory_limit' ) . ' / WP_MEMORY_LIMIT ' . WP_MEMORY_LIMIT;
	$rows['max_execution_time'] = ini_get( 'max_execution_time' );
	$op = function_exists( 'opcache_get_status' ) ? @opcache_get_status( false ) : false; // phpcs:ignore
	if ( is_array( $op ) ) {
		$st  = $op['opcache_statistics'] ?? array();
		$mem = $op['memory_usage'] ?? array();
		$rows['OPcache'] = ( ! empty( $op['opcache_enabled'] ) ? 'an' : 'aus' )
			. ', Trefferquote ' . round( $st['opcache_hit_rate'] ?? 0, 1 ) . ' %'
			. ', Skripte ' . ( $st['num_cached_scripts'] ?? '?' )
			. ', Speicher frei ' . round( ( $mem['free_memory'] ?? 0 ) / 1048576 ) . ' MB von ' . round( ( ( $mem['used_memory'] ?? 0 ) + ( $mem['free_memory'] ?? 0 ) ) / 1048576 ) . ' MB'
			. ', Neustarts (voll) ' . ( $st['oom_restarts'] ?? 0 ) . '/' . ( $st['hash_restarts'] ?? 0 )
			. ', validate_timestamps ' . ini_get( 'opcache.validate_timestamps' ) . ' revalidate_freq ' . ini_get( 'opcache.revalidate_freq' );
	} else {
		$rows['OPcache'] = 'opcache.enable=' . var_export( ini_get( 'opcache.enable' ), true ) . ' (Status nicht abrufbar)';
	}
	$rows['Objekt-Cache'] = wp_using_ext_object_cache() ? 'extern' : 'keiner (nur pro Aufruf)';
	$rows['WP_CACHE']     = defined( 'WP_CACHE' ) && WP_CACHE ? 'an' : 'aus';
	$rows['DISABLE_WP_CRON'] = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'ja' : 'nein';
	$rows['ALTERNATE_WP_CRON'] = defined( 'ALTERNATE_WP_CRON' ) && ALTERNATE_WP_CRON ? 'ja' : 'nein';

	$cron = _get_cron_array();
	$now  = time();
	$due  = array();
	$all  = array();
	foreach ( (array) $cron as $ts => $hooks ) {
		foreach ( $hooks as $hook => $ev ) {
			foreach ( $ev as $e ) {
				$all[] = wp_date( 'd.m. H:i', $ts ) . ' ' . $hook . ( $e['schedule'] ? ' (' . $e['schedule'] . ')' : '' );
				if ( $ts < $now - 300 ) {
					$due[] = $hook . ' seit ' . human_time_diff( $ts, $now );
				}
			}
		}
	}
	$rows['Cron-Ereignisse'] = count( $all ) . ' geplant, überfällig: ' . ( $due ? implode( ', ', $due ) : 'keine' );
	$rows['doing_cron']      = get_transient( 'doing_cron' ) ? 'läuft/hängt seit ' . human_time_diff( (int) get_transient( 'doing_cron' ), $now ) : 'nein';

	$auto = $wpdb->get_row( "SELECT COUNT(*) n, SUM(LENGTH(option_value)) s FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto-on','auto')" ); // phpcs:ignore
	$rows['Autoload-Optionen'] = $auto->n . ' Stück, ' . round( $auto->s / 1024 ) . ' KB';
	$big = $wpdb->get_results( "SELECT option_name, LENGTH(option_value) l FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto-on','auto') ORDER BY l DESC LIMIT 8" ); // phpcs:ignore
	$rows['größte Autoload'] = implode( ', ', array_map( function ( $o ) {
		return $o->option_name . ' ' . round( $o->l / 1024 ) . ' KB';
	}, $big ) );
	$rows['Transients'] = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_%'" ); // phpcs:ignore
	$rows['Aktive Plugins'] = implode( ', ', (array) get_option( 'active_plugins' ) );
	$rows['MU-Plugins']     = implode( ', ', array_keys( get_mu_plugins() ) );

	// Loopback-Zeit (so lange braucht WP-Cron zum Anstoßen)
	$t = microtime( true );
	$r = wp_remote_get( home_url( '/wp-cron.php?doing_wp_cron=0' ), array( 'timeout' => 15, 'blocking' => true, 'sslverify' => false ) );
	$rows['Loopback wp-cron.php'] = round( ( microtime( true ) - $t ) * 1000 ) . ' ms, ' . ( is_wp_error( $r ) ? $r->get_error_message() : wp_remote_retrieve_response_code( $r ) );
	// So lange blockiert das Anstoßen von WP-Cron (nicht blockierend, wie WordPress es macht) die Seite.
	$t = microtime( true );
	wp_remote_post( home_url( '/wp-cron.php?doing_wp_cron=0' ), array( 'timeout' => 0.01, 'blocking' => false, 'sslverify' => false ) );
	$rows['Cron-Anstoß blockiert'] = round( ( microtime( true ) - $t ) * 1000 ) . ' ms';
	$rows['Antwort vorzeitig senden'] = function_exists( 'fastcgi_finish_request' ) ? 'fastcgi_finish_request' : ( function_exists( 'litespeed_finish_request' ) ? 'litespeed_finish_request' : 'nicht möglich' );
	$rows['WordPress']               = get_bloginfo( 'version' ) . ', Cron-Hook: ' . ( has_action( 'wp_loaded', '_wp_cron' ) ? 'wp_loaded/_wp_cron' : ( has_action( 'init', 'wp_cron' ) ? 'init/wp_cron' : '?' ) );

	echo '<div class="wrap"><h1>Taximarkt-Diagnose</h1><table class="widefat striped" id="tm-diag"><tbody>';
	foreach ( $rows as $k => $v ) {
		echo '<tr><th style="width:200px">' . esc_html( $k ) . '</th><td>' . esc_html( (string) $v ) . '</td></tr>';
	}
	echo '</tbody></table>';

	echo '<h2>WP Fastest Cache</h2><pre id="tm-wpfc" style="white-space:pre-wrap">';
	foreach ( array( 'WpFastestCache', 'WpFastestCacheExclude', 'WpFastestCachePreLoad', 'WpFastestCacheCDN' ) as $o ) {
		echo esc_html( $o . ': ' . wp_json_encode( get_option( $o ) ) ) . "\n";
	}
	echo '</pre>';

	$ht = ABSPATH . '.htaccess';
	echo '<h2>.htaccess</h2><pre id="tm-htaccess" style="white-space:pre-wrap;max-height:600px;overflow:auto;background:#fff;padding:8px">' . esc_html( is_readable( $ht ) ? file_get_contents( $ht ) : 'nicht lesbar' ) . '</pre>'; // phpcs:ignore

	echo '<h2>Geplante Cron-Ereignisse</h2><pre id="tm-cron">' . esc_html( implode( "\n", $all ) ) . '</pre></div>';
}
