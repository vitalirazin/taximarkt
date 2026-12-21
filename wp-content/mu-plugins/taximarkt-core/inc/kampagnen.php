<?php
/**
 * Kampagnen-Links mit Zähler: https://taximarkt-deutschland.de/go/<code>
 *
 * - Jeder Aufruf erhöht den Zähler für Code + Tag (Tabelle {prefix}tm_kampagnen).
 *   Gespeichert werden nur Code, Datum und Anzahl – keine IP, kein Cookie, keine personenbezogenen Daten.
 * - Bots/Crawler und Link-Vorschauen (z. B. WhatsApp) werden nicht gezählt.
 * - Danach 302 auf die Startseite ohne Parameter (kommt aus dem Cache, lädt sofort).
 * - Unbekannter Code: ebenfalls Startseite, ohne Zählung.
 * - Admin: Dashboard → Kampagnen (Zahlen, neue Codes, Link kopieren, QR-Code als PNG).
 */

defined( 'ABSPATH' ) || exit;

const TM_KAMP_OPTION = 'tm_kampagnen_codes';
const TM_KAMP_DB     = 2; // Version der Tabelle
const TM_KAMP_START  = array( 'hansa', 'fft', 'wa', 'brief', 'zentrale', 'vattenfall', 'cc', 'best', 'tiktok', 'flyer' );

function tm_kamp_table() {
	global $wpdb;
	return $wpdb->prefix . 'tm_kampagnen';
}

/** Tabelle anlegen und Start-Codes eintragen (einmalig, bei neuer Version). */
function tm_kamp_install() {
	global $wpdb;
	if ( (int) get_option( 'tm_kampagnen_db' ) >= TM_KAMP_DB ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = tm_kamp_table();
	dbDelta( "CREATE TABLE {$t} (
		code varchar(40) NOT NULL,
		day date NOT NULL,
		hits int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (code,day)
	) {$wpdb->get_charset_collate()};" );
	$codes = (array) get_option( TM_KAMP_OPTION, array() );
	foreach ( TM_KAMP_START as $c ) {
		if ( ! isset( $codes[ $c ] ) ) {
			$codes[ $c ] = current_time( 'Y-m-d' );
		}
	}
	update_option( TM_KAMP_OPTION, $codes, false );
	update_option( 'tm_kampagnen_db', TM_KAMP_DB, false );
}
add_action( 'admin_init', 'tm_kamp_install' );
add_action( 'tm_core_upgraded', 'tm_kamp_install' );

/** Alle Codes (Code => angelegt am). */
function tm_kamp_codes() {
	$codes = get_option( TM_KAMP_OPTION );
	if ( ! is_array( $codes ) ) {
		$codes = array_fill_keys( TM_KAMP_START, '' );
	}
	ksort( $codes );
	return $codes;
}

function tm_kamp_url( $code ) {
	return home_url( '/go/' . $code );
}

/** Ziele je Code (Code => interner Pfad, z. B. /news/p-schein-hamburg/). Ohne Eintrag: Startseite. */
const TM_KAMP_TARGETS = 'tm_kampagnen_ziele';

function tm_kamp_target( $code ) {
	$t = (array) get_option( TM_KAMP_TARGETS, array() );
	$p = isset( $t[ $code ] ) ? (string) $t[ $code ] : '';
	return tm_kamp_valid_path( $p ) ? home_url( $p ) : home_url( '/' );
}

/** Nur interne Pfade: beginnt mit genau einem „/“, keine Doppelpunkte oder Leerzeichen. */
function tm_kamp_valid_path( $p ) {
	return '' !== $p && (bool) preg_match( '#^/(?!/)[A-Za-z0-9\-._~%/]*$#', $p );
}

/** Bots, Crawler, Link-Vorschauen und Werkzeuge erkennen (werden nicht gezählt). */
function tm_kamp_is_bot( $ua ) {
	if ( '' === trim( $ua ) ) {
		return true;
	}
	return (bool) preg_match( '/bot|crawl|spider|slurp|preview|fetch|scan|monitor|check|curl|wget|python|java\/|go-http|okhttp|axios|node-fetch|headless|phantom|lighthouse|pagespeed|facebookexternalhit|facebookcatalog|meta-externalagent|whatsapp|telegram|discord|slack|skype|viber|twitter|linkedin|pinterest|embedly|quora|vkshare|bitly|google-|apis-google|mediapartners|feedfetcher|yandex|baidu|duckduck|semrush|ahrefs|mj12|dotbot|petal|bytespider|gptbot|chatgpt-user|oai-searchbot|claudebot|claude-web|claude-user|claude-searchbot|anthropic-ai|perplexity|wordpress|wp_fastest_cache|taximarktcachewarm/i', $ua );
}

/** Aufruf zählen (Code + heutiges Datum, ohne personenbezogene Daten). */
function tm_kamp_count( $code ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . tm_kamp_table() . ' (code, day, hits) VALUES (%s, %s, 1) ON DUPLICATE KEY UPDATE hits = hits + 1', $code, current_time( 'Y-m-d' ) ) ); // phpcs:ignore
}

/** /go/<code> abfangen – früh, ohne Template, ohne Rewrite-Regeln. */
add_action( 'init', function () {
	$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore
	$base = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( ! preg_match( '#^' . preg_quote( $base, '#' ) . '/go(?:/([^/]*))?/?$#i', $path, $m ) ) {
		return;
	}
	$code = strtolower( $m[1] ?? '' );
	$ua   = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ); // phpcs:ignore
	if ( $code && 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) && isset( tm_kamp_codes()[ $code ] ) && ! tm_kamp_is_bot( $ua ) ) {
		tm_kamp_count( $code );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	wp_safe_redirect( tm_kamp_target( $code ), 302, 'Taximarkt' );
	exit;
}, 0 );

/** Zahlen je Code: heute, 7 Tage, 30 Tage, gesamt. */
function tm_kamp_stats() {
	global $wpdb;
	$t     = tm_kamp_table();
	$today = current_time( 'Y-m-d' );
	$d7    = wp_date( 'Y-m-d', strtotime( $today . ' -6 days' ) );
	$d30   = wp_date( 'Y-m-d', strtotime( $today . ' -29 days' ) );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT code, SUM(CASE WHEN day = %s THEN hits ELSE 0 END) heute, SUM(CASE WHEN day >= %s THEN hits ELSE 0 END) d7, SUM(CASE WHEN day >= %s THEN hits ELSE 0 END) d30, SUM(hits) gesamt FROM {$t} GROUP BY code", $today, $d7, $d30 ), OBJECT_K ); // phpcs:ignore
	return $rows ?: array();
}

/* ------------------------------------------------------------ Admin-Seite */

add_action( 'admin_menu', function () {
	add_dashboard_page( 'Kampagnen', 'Kampagnen', 'manage_options', 'tm-kampagnen', 'tm_kamp_page' );
} );

add_action( 'admin_post_tm_kamp_add', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'tm_kamp_add' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	$code = strtolower( trim( (string) wp_unslash( $_POST['code'] ?? '' ) ) ); // phpcs:ignore
	$msg  = 'bad';
	if ( preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,38}[a-z0-9])?$/', $code ) ) {
		$codes = tm_kamp_codes();
		if ( isset( $codes[ $code ] ) ) {
			$msg = 'exists';
		} else {
			$codes[ $code ] = current_time( 'Y-m-d' );
			update_option( TM_KAMP_OPTION, $codes, false );
			$ziel = trim( (string) wp_unslash( $_POST['ziel'] ?? '' ) ); // phpcs:ignore
			if ( '' !== $ziel && tm_kamp_valid_path( $ziel ) ) {
				$tz          = (array) get_option( TM_KAMP_TARGETS, array() );
				$tz[ $code ] = $ziel;
				update_option( TM_KAMP_TARGETS, $tz, false );
			}
			$msg = 'added';
		}
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'tm-kampagnen', 'msg' => $msg, 'code' => rawurlencode( $code ) ), admin_url( 'index.php' ) ) );
	exit;
} );

/** Zähler eines Codes zurücksetzen (alle Tage löschen). Der Code selbst bleibt. */
add_action( 'admin_post_tm_kamp_reset', function () {
	$code = sanitize_title( wp_unslash( $_POST['code'] ?? '' ) ); // phpcs:ignore
	if ( ! current_user_can( 'manage_options' ) || ! $code || ! check_admin_referer( 'tm_kamp_reset_' . $code ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	$msg = 'bad';
	if ( isset( tm_kamp_codes()[ $code ] ) ) {
		global $wpdb;
		$wpdb->delete( tm_kamp_table(), array( 'code' => $code ), array( '%s' ) );
		$msg = 'reset';
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'tm-kampagnen', 'msg' => $msg, 'code' => rawurlencode( $code ) ), admin_url( 'index.php' ) ) );
	exit;
} );

function tm_kamp_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	tm_kamp_install();
	$stats = tm_kamp_stats();
	$codes = tm_kamp_codes();
	$sum   = array( 'heute' => 0, 'd7' => 0, 'd30' => 0, 'gesamt' => 0 );
	$msg   = sanitize_key( $_GET['msg'] ?? '' ); // phpcs:ignore
	$mcode = sanitize_title( wp_unslash( $_GET['code'] ?? '' ) ); // phpcs:ignore
	?>
	<div class="wrap tm-kamp">
		<h1>Kampagnen</h1>
		<p>Jede Werbung bekommt einen eigenen Link. Wer ihn aufruft, landet auf der Startseite; gezählt wird nur Code + Tag (keine IP, keine Cookies). Bots und Link-Vorschauen (z. B. WhatsApp) werden nicht gezählt.</p>
		<?php if ( 'added' === $msg ) : ?>
			<div class="notice notice-success"><p>Code <strong><?php echo esc_html( $mcode ); ?></strong> angelegt.</p></div>
		<?php elseif ( 'reset' === $msg ) : ?>
			<div class="notice notice-success"><p>Zähler für <strong><?php echo esc_html( $mcode ); ?></strong> auf 0 gesetzt.</p></div>
		<?php elseif ( 'exists' === $msg ) : ?>
			<div class="notice notice-warning"><p>Den Code <strong><?php echo esc_html( $mcode ); ?></strong> gibt es schon.</p></div>
		<?php elseif ( 'bad' === $msg ) : ?>
			<div class="notice notice-error"><p>Ungültiger Code. Erlaubt: a–z, 0–9 und Bindestrich (nicht am Anfang oder Ende), höchstens 40 Zeichen.</p></div>
		<?php endif; ?>

		<div style="overflow-x:auto;margin-top:16px">
		<table class="widefat striped" style="max-width:1200px;min-width:980px">
			<thead><tr><th>Code</th><th style="text-align:right">heute</th><th style="text-align:right">7 Tage</th><th style="text-align:right">30 Tage</th><th style="text-align:right">gesamt</th><th>Link</th><th>QR-Code</th><th>Zähler</th></tr></thead>
			<tbody>
			<?php
			foreach ( $codes as $code => $created ) :
				$s = $stats[ $code ] ?? null;
				$v = array(
					'heute'  => (int) ( $s->heute ?? 0 ),
					'd7'     => (int) ( $s->d7 ?? 0 ),
					'd30'    => (int) ( $s->d30 ?? 0 ),
					'gesamt' => (int) ( $s->gesamt ?? 0 ),
				);
				foreach ( $v as $k => $n ) {
					$sum[ $k ] += $n;
				}
				$url = tm_kamp_url( $code );
				?>
				<tr>
					<td><strong><?php echo esc_html( $code ); ?></strong><?php $tm_z = (array) get_option( TM_KAMP_TARGETS, array() ); if ( ! empty( $tm_z[ $code ] ) ) : ?><br><small style="color:#646970">→ <?php echo esc_html( $tm_z[ $code ] ); ?></small><?php endif; ?></td>
					<?php foreach ( $v as $n ) : ?>
						<td style="text-align:right;font-variant-numeric:tabular-nums"><?php echo esc_html( number_format_i18n( $n ) ); ?></td>
					<?php endforeach; ?>
					<td style="white-space:nowrap">
						<input type="text" readonly value="<?php echo esc_attr( $url ); ?>" style="width:290px" onclick="this.select()">
						<button type="button" class="button tm-kamp-copy" data-url="<?php echo esc_attr( $url ); ?>">Kopieren</button>
					</td>
					<td><button type="button" class="button tm-kamp-qr" data-url="<?php echo esc_attr( $url ); ?>" data-code="<?php echo esc_attr( $code ); ?>">QR als PNG</button></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tm-kamp-reset" data-code="<?php echo esc_attr( $code ); ?>" data-total="<?php echo (int) $v['gesamt']; ?>">
							<input type="hidden" name="action" value="tm_kamp_reset">
							<input type="hidden" name="code" value="<?php echo esc_attr( $code ); ?>">
							<?php wp_nonce_field( 'tm_kamp_reset_' . $code ); ?>
							<button class="button button-link-delete"<?php disabled( 0, $v['gesamt'] ); ?>>Zähler zurücksetzen</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
			<tfoot><tr><th>Summe</th>
				<?php foreach ( $sum as $n ) : ?>
					<th style="text-align:right"><?php echo esc_html( number_format_i18n( $n ) ); ?></th>
				<?php endforeach; ?>
				<th colspan="3"></th></tr></tfoot>
		</table>
		</div>

		<h2 style="margin-top:28px">Neuen Code anlegen</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tm_kamp_add">
			<?php wp_nonce_field( 'tm_kamp_add' ); ?>
			<code><?php echo esc_html( home_url( '/go/' ) ); ?></code>
			<input type="text" name="code" required maxlength="40" pattern="[a-z0-9](?:[a-z0-9\-]{0,38}[a-z0-9])?" placeholder="z. B. messe-2027" title="a–z, 0–9 und Bindestrich" style="width:200px">
			<input type="text" name="ziel" maxlength="120" placeholder="Ziel (optional), z. B. /news/p-schein-hamburg/" title="Interner Pfad, beginnt mit /. Leer = Startseite" style="width:340px">
			<button class="button button-primary">Anlegen</button>
		</form>
		<p class="description">Codes werden nicht gelöscht, damit die Zahlen erhalten bleiben. Ohne Ziel führt der Link auf die Startseite, mit Ziel direkt auf die angegebene Seite dieser Website.</p>

		<div id="tm-kamp-preview" style="margin-top:24px"></div>
	</div>
	<script>
	<?php echo tm_kamp_qr_js(); // phpcs:ignore ?>
	(function () {
		document.querySelectorAll('.tm-kamp-copy').forEach(function (b) {
			b.addEventListener('click', function () {
				navigator.clipboard.writeText(b.dataset.url).then(function () { b.textContent = 'Kopiert ✓'; setTimeout(function () { b.textContent = 'Kopieren'; }, 1500); });
			});
		});
		document.querySelectorAll('.tm-kamp-reset').forEach(function (f) {
			f.addEventListener('submit', function (e) {
				if (!window.confirm('Zähler für „' + f.dataset.code + '“ wirklich auf 0 setzen?\n\nDabei werden alle ' + f.dataset.total + ' gezählten Aufrufe dieses Codes gelöscht. Das lässt sich nicht rückgängig machen. Der Link selbst bleibt.')) {
					e.preventDefault();
				}
			});
		});
		document.querySelectorAll('.tm-kamp-qr').forEach(function (b) {
			b.addEventListener('click', function () {
				var c = tmQrCanvas(b.dataset.url, 16);
				var a = document.createElement('a');
				a.href = c.toDataURL('image/png');
				a.download = 'taximarkt-qr-' + b.dataset.code + '.png';
				document.body.appendChild(a); a.click(); a.remove();
				var p = document.getElementById('tm-kamp-preview');
				p.innerHTML = '<p><strong>QR-Code für ' + b.dataset.code + '</strong> (' + b.dataset.url + ')</p>';
				c.style.width = '220px'; c.style.border = '1px solid #ddd';
				p.appendChild(c);
			});
		});
	})();
	</script>
	<?php
}

/**
 * Kleiner QR-Code-Erzeuger (Byte-Modus, Fehlerkorrektur M, Version 1–6, bis 106 Zeichen),
 * nach der Norm ISO/IEC 18004. Erzeugt ein Canvas mit 4 Modulen Ruhezone.
 */
function tm_kamp_qr_js() {
	return <<<'JS'
function tmQrMatrix(text) {
	var data = Array.from(new TextEncoder().encode(text));
	// [Datencodewörter je Block, Blöcke, EC-Codewörter je Block] für Fehlerkorrektur M
	var VER = [null, [16, 1, 10], [28, 1, 16], [44, 1, 26], [32, 2, 18], [43, 2, 24], [27, 4, 16]];
	var ver = 0;
	for (var v = 1; v <= 6; v++) { if (VER[v][0] * VER[v][1] * 8 >= 4 + 8 + data.length * 8) { ver = v; break; } }
	if (!ver) { throw new Error('Text zu lang für QR'); }
	var dcw = VER[ver][0], nb = VER[ver][1], ecw = VER[ver][2], cap = dcw * nb;
	// Bitstrom
	var bits = [];
	var put = function (val, len) { for (var i = len - 1; i >= 0; i--) { bits.push((val >>> i) & 1); } };
	put(4, 4); put(data.length, 8); data.forEach(function (b) { put(b, 8); });
	put(0, Math.min(4, cap * 8 - bits.length));
	while (bits.length % 8) { bits.push(0); }
	var bytes = [];
	for (var i = 0; i < bits.length; i += 8) { var x = 0; for (var j = 0; j < 8; j++) { x = (x << 1) | bits[i + j]; } bytes.push(x); }
	for (var pad = 0xEC; bytes.length < cap; pad ^= 0xEC ^ 0x11) { bytes.push(pad); }
	// Reed-Solomon
	var mul = function (x, y) { var z = 0; for (var i = 7; i >= 0; i--) { z = (z << 1) ^ ((z >>> 7) * 0x11D); z ^= ((y >>> i) & 1) * x; } return z & 0xFF; };
	var div = []; for (var i = 0; i < ecw - 1; i++) { div.push(0); } div.push(1);
	var root = 1;
	for (var i = 0; i < ecw; i++) { for (var j = 0; j < div.length; j++) { div[j] = mul(div[j], root); if (j + 1 < div.length) { div[j] ^= div[j + 1]; } } root = mul(root, 2); }
	var rem = function (blk) { var r = div.map(function () { return 0; }); blk.forEach(function (b) { var f = b ^ r.shift(); r.push(0); div.forEach(function (c, i) { r[i] ^= mul(c, f); }); }); return r; };
	var blocks = [], eccs = [];
	for (var b = 0; b < nb; b++) { var blk = bytes.slice(b * dcw, (b + 1) * dcw); blocks.push(blk); eccs.push(rem(blk)); }
	var cw = [];
	for (var i = 0; i < dcw; i++) { for (var b = 0; b < nb; b++) { cw.push(blocks[b][i]); } }
	for (var i = 0; i < ecw; i++) { for (var b = 0; b < nb; b++) { cw.push(eccs[b][i]); } }
	// Matrix
	var size = ver * 4 + 17;
	var mod = [], fn = [];
	for (var y = 0; y < size; y++) { mod.push(new Array(size).fill(false)); fn.push(new Array(size).fill(false)); }
	var set = function (x, y, d) { mod[y][x] = d; fn[y][x] = true; };
	for (var i = 0; i < size; i++) { set(6, i, i % 2 === 0); set(i, 6, i % 2 === 0); }
	var finder = function (cx, cy) {
		for (var dy = -4; dy <= 4; dy++) { for (var dx = -4; dx <= 4; dx++) {
			var x = cx + dx, y = cy + dy, d = Math.max(Math.abs(dx), Math.abs(dy));
			if (x >= 0 && x < size && y >= 0 && y < size) { set(x, y, d !== 2 && d !== 4); }
		} }
	};
	finder(3, 3); finder(size - 4, 3); finder(3, size - 4);
	if (ver > 1) {
		var c = ver * 4 + 10;
		for (var dy = -2; dy <= 2; dy++) { for (var dx = -2; dx <= 2; dx++) { set(c + dx, c + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1); } }
	}
	var drawFormat = function (mask) {
		var d = (0 << 3) | mask, r = d; // M = 00
		for (var i = 0; i < 10; i++) { r = (r << 1) ^ ((r >>> 9) * 0x537); }
		var bitsF = ((d << 10) | r) ^ 0x5412;
		var g = function (i) { return ((bitsF >>> i) & 1) !== 0; };
		for (var i = 0; i <= 5; i++) { set(8, i, g(i)); }
		set(8, 7, g(6)); set(8, 8, g(7)); set(7, 8, g(8));
		for (var i = 9; i < 15; i++) { set(14 - i, 8, g(i)); }
		for (var i = 0; i < 8; i++) { set(size - 1 - i, 8, g(i)); }
		for (var i = 8; i < 15; i++) { set(8, size - 15 + i, g(i)); }
		set(8, size - 8, true);
	};
	drawFormat(0);
	// Daten setzen
	var k = 0;
	for (var right = size - 1; right >= 1; right -= 2) {
		if (right === 6) { right = 5; }
		for (var vert = 0; vert < size; vert++) {
			for (var j = 0; j < 2; j++) {
				var x = right - j, up = ((right + 1) & 2) === 0, y = up ? size - 1 - vert : vert;
				if (!fn[y][x] && k < cw.length * 8) { mod[y][x] = ((cw[k >>> 3] >>> (7 - (k & 7))) & 1) === 1; k++; }
			}
		}
	}
	var maskFn = [
		function (x, y) { return (x + y) % 2 === 0; },
		function (x, y) { return y % 2 === 0; },
		function (x, y) { return x % 3 === 0; },
		function (x, y) { return (x + y) % 3 === 0; },
		function (x, y) { return (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0; },
		function (x, y) { return x * y % 2 + x * y % 3 === 0; },
		function (x, y) { return (x * y % 2 + x * y % 3) % 2 === 0; },
		function (x, y) { return ((x + y) % 2 + x * y % 3) % 2 === 0; }
	];
	var applyMask = function (m) { for (var y = 0; y < size; y++) { for (var x = 0; x < size; x++) { if (!fn[y][x] && maskFn[m](x, y)) { mod[y][x] = !mod[y][x]; } } } };
	var penalty = function () {
		var p = 0, dark = 0;
		var line = function (get) {
			for (var a = 0; a < size; a++) {
				var run = 1, s = '';
				for (var b = 0; b < size; b++) {
					var v = get(a, b); s += v ? '1' : '0';
					if (b > 0) { if (v === get(a, b - 1)) { run++; } else { if (run >= 5) { p += run - 2; } run = 1; } }
				}
				if (run >= 5) { p += run - 2; }
				var re = /(?=(10111010000|00001011101))/g; while (re.exec(s)) { p += 40; re.lastIndex++; }
			}
		};
		line(function (a, b) { return mod[a][b]; });
		line(function (a, b) { return mod[b][a]; });
		for (var y = 0; y < size; y++) { for (var x = 0; x < size; x++) {
			if (mod[y][x]) { dark++; }
			if (x < size - 1 && y < size - 1) { var c = mod[y][x]; if (c === mod[y][x + 1] && c === mod[y + 1][x] && c === mod[y + 1][x + 1]) { p += 3; } }
		} }
		return p + Math.floor(Math.abs(dark * 20 - size * size * 10) / (size * size)) * 10;
	};
	var best = 0, bestP = Infinity;
	for (var m = 0; m < 8; m++) { applyMask(m); drawFormat(m); var pp = penalty(); if (pp < bestP) { bestP = pp; best = m; } applyMask(m); }
	applyMask(best); drawFormat(best);
	return mod;
}
function tmQrCanvas(text, scale) {
	var m = tmQrMatrix(text), n = m.length, q = 4, c = document.createElement('canvas');
	c.width = c.height = (n + q * 2) * scale;
	var g = c.getContext('2d');
	g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.fillStyle = '#000';
	for (var y = 0; y < n; y++) { for (var x = 0; x < n; x++) { if (m[y][x]) { g.fillRect((x + q) * scale, (y + q) * scale, scale, scale); } } }
	return c;
}
JS;
}
