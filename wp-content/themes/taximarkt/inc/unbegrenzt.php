<?php
/**
 * Unbegrenzte Laufzeit – nur für Administratoren sichtbar und änderbar.
 *
 * - Pro Anzeige: Schalter „Unbegrenzte Laufzeit“ (Bearbeiten-Fenster und Schnellbearbeitung).
 *   Gespeichert im Feld „never“ des Core-Plugins; Ablauf-Lauf, Erinnerungen und Verlängerung
 *   überspringen solche Anzeigen bereits. Schalter aus: Ablaufdatum ab heute + TM_DAYS Tage.
 * - Pro Benutzer: „Alle Anzeigen unbegrenzt“ (Benutzer-Meta tm_unbegrenzt). Setzt den Schalter an allen
 *   bestehenden und neuen Anzeigen des Benutzers; ausgeschaltet nur an denen, die er selbst gesetzt hat.
 * - Liste „Alle Anzeigen“: „∞ unbegrenzt“ in der Spalte „Läuft bis“, Ansicht „∞ Unbegrenzt“.
 */

defined( 'ABSPATH' ) || exit;

const TM_UNB_USER   = 'tm_unbegrenzt';
const TM_UNB_QUELLE = '_tm_unb_quelle'; // 'benutzer' = über den Benutzer-Schalter gesetzt

/** Anzeige läuft unbegrenzt (gleiche Werte wie in den Abfragen des Core-Plugins). */
function tm_unb( $id ) {
	return ! in_array( (string) tm_get( $id, 'never' ), array( '', '0', 'no' ), true );
}

function tm_unb_user( $uid ) {
	return (bool) get_user_meta( (int) $uid, TM_UNB_USER, true );
}

function tm_unb_darf() {
	return current_user_can( 'manage_options' );
}

/** Alle Stati, in denen eine Anzeige existieren kann. */
function tm_unb_stati() {
	return array( 'publish', 'pending', 'draft', 'future', 'private', TM_EXPIRED );
}

/**
 * Schalter an einer Anzeige setzen. Aus → Ablaufdatum ab heute + TM_DAYS Tage.
 * $quelle: 'anzeige' (einzeln gesetzt) oder 'benutzer' (über den Benutzer-Schalter).
 */
function tm_unb_setzen( $id, $an, $quelle = 'anzeige', $war = null ) {
	$war = null === $war ? tm_unb( $id ) : $war;
	if ( $an ) {
		tm_set( $id, 'never', '1' );
		if ( ! $war || 'anzeige' === $quelle ) {
			update_post_meta( $id, TM_UNB_QUELLE, $quelle );
		}
	} else {
		tm_set( $id, 'never', '' );
		delete_post_meta( $id, TM_UNB_QUELLE );
		if ( $war ) {
			tm_set( $id, 'expiry', gmdate( 'Y-m-d H:i:s', time() + TM_DAYS * DAY_IN_SECONDS ) );
		}
	}
	if ( (bool) $war !== (bool) $an && function_exists( 'tm_vl_log' ) ) {
		$wer = wp_get_current_user();
		tm_vl_log( $id, $an ? 'Unbegrenzte Laufzeit an' . ( 'benutzer' === $quelle ? ' (Benutzer-Schalter)' : '' ) : 'Unbegrenzte Laufzeit aus, läuft bis ' . tm_vl_datum( tm_get( $id, 'expiry' ) ) . ( $wer->exists() ? ' (' . $wer->user_login . ')' : '' ) );
	}
}

/* ------------------------------------------------------------ Speichern einer Anzeige */

// Zustand vor dem Speichern merken (das Core-Plugin überschreibt „never“ mit Priorität 20).
add_action( 'save_post_' . TM_PT, function ( $id ) {
	if ( ! isset( $GLOBALS['tm_unb_vorher'][ $id ] ) ) {
		$GLOBALS['tm_unb_vorher'][ $id ] = tm_unb( $id );
	}
}, 5 );

add_action( 'save_post_' . TM_PT, function ( $id, $post ) {
	if ( wp_is_post_revision( $id ) || 'auto-draft' === $post->post_status ) {
		return;
	}
	$war   = ! empty( $GLOBALS['tm_unb_vorher'][ $id ] );
	$autor = tm_unb_user( $post->post_author );

	if ( tm_unb_darf() && isset( $_POST['_tm_admin'] ) ) { // phpcs:ignore -- Bearbeiten-Fenster, Nonce prüft das Core-Plugin
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_tm_admin'] ) ), 'tm_admin_listing' ) ) { // phpcs:ignore
			return;
		}
		$soll = $autor || ! empty( $_POST['tm_never'] ); // phpcs:ignore
	} elseif ( tm_unb_darf() && isset( $_POST['tm_unb_qe'] ) ) { // phpcs:ignore -- Schnellbearbeitung
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tm_unb_qe'] ) ), 'tm_unb_qe' ) ) { // phpcs:ignore
			return;
		}
		$soll = $autor || ! empty( $_POST['tm_unb'] ); // phpcs:ignore
	} else {
		// Alle anderen Speichervorgänge (neue Anzeige, Bearbeitung durch den Inserenten …): nur den Benutzer-Schalter anwenden.
		if ( $autor && ! tm_unb( $id ) ) {
			tm_unb_setzen( $id, true, 'benutzer', false );
		}
		return;
	}
	if ( $soll ) {
		tm_unb_setzen( $id, true, $war ? ( get_post_meta( $id, TM_UNB_QUELLE, true ) ? get_post_meta( $id, TM_UNB_QUELLE, true ) : 'anzeige' ) : ( $autor ? 'benutzer' : 'anzeige' ), $war );
	} else {
		tm_unb_setzen( $id, false, 'anzeige', $war );
	}
}, 30, 2 );

/* ------------------------------------------------------------ Google-Markup */

// Stellenanzeigen mit unbegrenzter Laufzeit: kein „validThrough“. Das Core-Plugin baut das Markup
// in wp_head (Priorität 2) aus dem Ablaufdatum und lässt leere Werte weg; nur währenddessen
// liefert das Ablaufdatum dieser Anzeige einen leeren Wert. Normale Anzeigen bleiben unverändert.
add_action( 'wp_head', function () {
	if ( ! is_singular( TM_PT ) || ! tm_unb( get_queried_object_id() ) ) {
		return;
	}
	$id  = get_queried_object_id();
	$key = tm_meta_key( 'expiry' );
	$f   = function ( $v, $oid, $k ) use ( $id, $key ) {
		return ( (int) $oid === $id && $k === $key ) ? '' : $v;
	};
	add_filter( 'get_post_metadata', $f, 10, 3 );
	add_action( 'wp_head', function () use ( $f ) {
		remove_filter( 'get_post_metadata', $f, 10 );
	}, 3 );
}, 1 );

/* ------------------------------------------------------------ Bearbeiten-Fenster */

// Kasten „Prüfung“ des Core-Plugins übernehmen, nur die Laufzeit-Zeilen ersetzen.
add_action( 'add_meta_boxes', function () {
	if ( ! function_exists( 'tm_mb_moderation' ) ) {
		return;
	}
	remove_meta_box( 'tm_listing_mod', TM_PT, 'side' );
	add_meta_box( 'tm_listing_mod', 'Prüfung', 'tm_unb_mb', TM_PT, 'side', 'high' );
}, 20 );

function tm_unb_mb( $post ) {
	ob_start();
	tm_mb_moderation( $post );
	$html  = ob_get_clean();
	$unb   = tm_unb( $post->ID );
	$autor = tm_unb_user( $post->post_author );
	$never = '#<p><label><input type="checkbox" name="tm_never"[^>]*> läuft nie ab</label></p>#';
	$datum = '#<p><label>Läuft bis<br><input type="date"[^>]*></label></p>#';
	if ( ! preg_match( $never, $html ) || ! preg_match( $datum, $html ) ) {
		echo $html; // phpcs:ignore -- Aufbau im Core-Plugin geändert: unverändert anzeigen
		return;
	}
	if ( tm_unb_darf() ) {
		$box = '<p style="padding:8px 10px;background:#f6f7f7;border-left:3px solid ' . ( $unb ? '#2271b1' : '#c3c4c7' ) . '">';
		if ( $autor ) {
			$u    = get_userdata( $post->post_author );
			$box .= '<label><input type="checkbox" checked disabled> <strong>Unbegrenzte Laufzeit</strong></label><input type="hidden" name="tm_never" value="1">'
				. '<br><small>Gilt über den Benutzer-Schalter „Alle Anzeigen unbegrenzt“ von <a href="' . esc_url( get_edit_user_link( $post->post_author ) ) . '">' . esc_html( $u ? $u->display_name : '#' . $post->post_author ) . '</a>.</small>';
		} else {
			$box .= '<label><input type="checkbox" name="tm_never" value="1"' . checked( $unb, true, false ) . '> <strong>Unbegrenzte Laufzeit</strong></label>'
				. '<br><small>Kein Ablauf, keine Erinnerungs- und Ablauf-Mails. Ausschalten: läuft ab heute ' . (int) TM_DAYS . ' Tage.</small>';
		}
		$box .= '</p>';
	} else {
		$box = '<input type="hidden" name="tm_never" value="' . ( $unb ? '1' : '' ) . '">';
	}
	$html = preg_replace_callback( $never, function () use ( $box ) {
		return $box;
	}, $html );
	if ( $unb ) { // Datum ohne Wirkung, solange unbegrenzt (Feld fehlt → Core-Plugin lässt das Datum unverändert)
		$html = preg_replace( $datum, '<p>Läuft bis: <strong>∞ unbegrenzt</strong></p>', $html );
	}
	echo $html; // phpcs:ignore
}

/* ------------------------------------------------------------ Liste „Alle Anzeigen“ */

// Spalte „Läuft bis“ des Core-Plugins durch eine eigene ersetzen (gleiche Stelle, mit ∞).
add_filter( 'manage_' . TM_PT . '_posts_columns', function ( $c ) {
	$neu = array();
	foreach ( $c as $k => $v ) {
		$neu[ 'tm_exp' === $k ? 'tm_laufzeit' : $k ] = $v;
	}
	return $neu;
}, 20 );

add_action( 'manage_' . TM_PT . '_posts_custom_column', function ( $col, $id ) {
	if ( 'tm_laufzeit' !== $col ) {
		return;
	}
	$unb   = tm_unb( $id );
	$autor = tm_unb_user( get_post_field( 'post_author', $id ) );
	if ( $unb ) {
		echo '<strong title="Unbegrenzte Laufzeit" style="font-size:20px;line-height:1">∞</strong><br><small>unbegrenzt' . ( $autor ? ', über Benutzer' : '' ) . '</small>';
	} else {
		$e = tm_get( $id, 'expiry' );
		echo esc_html( $e ? wp_date( 'd.m.Y', strtotime( $e ) ) : '–' );
	}
	echo '<span class="tm-unb-data" hidden data-unb="' . ( $unb ? 1 : 0 ) . '" data-autor="' . ( $autor ? 1 : 0 ) . '"></span>';
}, 10, 2 );

// Ansicht „∞ Unbegrenzt (n)“ über der Liste.
add_filter( 'views_edit-' . TM_PT, function ( $views ) {
	if ( ! tm_unb_darf() ) {
		return $views;
	}
	$n = count( get_posts( array(
		'post_type'      => TM_PT,
		'post_status'    => tm_unb_stati(),
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( tm_unb_meta() ), // phpcs:ignore
	) ) );
	$akt               = ! empty( $_GET['tm_unb'] ); // phpcs:ignore
	$views['tm_unb'] = '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . TM_PT . '&post_status=all&tm_unb=1' ) ) . '"' . ( $akt ? ' class="current" aria-current="page"' : '' ) . '>∞ Unbegrenzt <span class="count">(' . (int) $n . ')</span></a>';
	if ( $akt && isset( $views['all'] ) ) {
		$views['all'] = str_replace( array( ' class="current"', ' aria-current="page"' ), '', $views['all'] );
	}
	return $views;
} );

function tm_unb_meta() {
	return array( 'key' => tm_meta_key( 'never' ), 'value' => array( '', '0', 'no' ), 'compare' => 'NOT IN' );
}

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || empty( $_GET['tm_unb'] ) || TM_PT !== $q->get( 'post_type' ) || ! tm_unb_darf() ) { // phpcs:ignore
		return;
	}
	$mq   = (array) $q->get( 'meta_query' );
	$mq[] = tm_unb_meta();
	$q->set( 'meta_query', $mq );
	$q->set( 'post_status', tm_unb_stati() );
} );

// Schnellbearbeitung: Schalter in der Spalte „Läuft bis“.
add_action( 'quick_edit_custom_box', function ( $col, $pt ) {
	if ( 'tm_laufzeit' !== $col || TM_PT !== $pt || ! tm_unb_darf() ) {
		return;
	}
	echo '<fieldset class="inline-edit-col-right"><div class="inline-edit-col"><label class="alignleft"><input type="checkbox" name="tm_unb" value="1"> <span class="checkbox-title"><strong>Unbegrenzte Laufzeit</strong></span></label>';
	echo '<span class="tm-unb-hinweis" style="display:none;clear:both;font-style:italic">gilt über den Benutzer-Schalter</span>';
	wp_nonce_field( 'tm_unb_qe', 'tm_unb_qe', false );
	echo '</div></fieldset>';
}, 10, 2 );

add_action( 'admin_footer-edit.php', function () {
	if ( TM_PT !== get_current_screen()->post_type || ! tm_unb_darf() ) {
		return;
	}
	?>
	<script>
	jQuery(function ($) {
		if (typeof inlineEditPost === 'undefined') { return; }
		var orig = inlineEditPost.edit;
		inlineEditPost.edit = function (id) {
			orig.apply(this, arguments);
			var pid = typeof id === 'object' ? parseInt(this.getId(id), 10) : id;
			var d = $('#post-' + pid + ' .tm-unb-data'), row = $('#edit-' + pid);
			var autor = d.data('autor') == 1;
			row.find('input[name="tm_unb"]').prop('checked', d.data('unb') == 1 || autor).prop('disabled', autor);
			row.find('.tm-unb-hinweis').toggle(autor);
		};
	});
	</script>
	<?php
} );

/* ------------------------------------------------------------ Benutzerprofil */

function tm_unb_profil( $user ) {
	if ( ! tm_unb_darf() ) {
		return;
	}
	$ids = tm_unb_user_anzeigen( $user->ID );
	$abg = tm_unb_user_anzeigen( $user->ID, array( TM_EXPIRED ) );
	echo '<h2 id="tm-unbegrenzt">Taximarkt: Laufzeit</h2><table class="form-table" role="presentation"><tr><th>Unbegrenzte Laufzeit</th><td>';
	echo '<input type="hidden" name="tm_unb_profil" value="1"><label><input type="checkbox" name="tm_unb_user" value="1"' . checked( tm_unb_user( $user->ID ), true, false ) . '> <strong>Alle Anzeigen unbegrenzt</strong></label>';
	echo '<p class="description">Gilt für alle bestehenden und neuen Anzeigen dieses Benutzers: kein Ablauf, keine Erinnerungs- und Ablauf-Mails. Ausschalten: Anzeigen, die über diesen Schalter unbegrenzt waren, laufen ab heute ' . (int) TM_DAYS . ' Tage. Nur für Administratoren sichtbar.</p>';
	echo '<p>' . count( $ids ) . ' Anzeige(n), davon ' . count( array_filter( $ids, 'tm_unb' ) ) . ' unbegrenzt, ' . count( $abg ) . ' abgelaufen. <a href="' . esc_url( admin_url( 'edit.php?post_type=' . TM_PT . '&post_status=all&author=' . $user->ID ) ) . '">Anzeigen ansehen</a></p>';
	if ( $abg ) {
		echo '<p><label><input type="checkbox" name="tm_unb_reaktiv" value="1"> Abgelaufene Anzeigen (' . count( $abg ) . ') beim Speichern wieder aktivieren</label></p>';
	}
	echo '</td></tr></table>';
}
add_action( 'show_user_profile', 'tm_unb_profil' );
add_action( 'edit_user_profile', 'tm_unb_profil' );

function tm_unb_user_anzeigen( $uid, $stati = null ) {
	return get_posts( array(
		'post_type'      => TM_PT,
		'post_status'    => $stati ? $stati : tm_unb_stati(),
		'author'         => (int) $uid,
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );
}

function tm_unb_profil_speichern( $uid ) {
	// WordPress hat den Nonce „update-user_{id}“ hier bereits geprüft.
	if ( ! tm_unb_darf() || empty( $_POST['tm_unb_profil'] ) ) { // phpcs:ignore
		return;
	}
	$an  = ! empty( $_POST['tm_unb_user'] ); // phpcs:ignore
	$war = tm_unb_user( $uid );
	if ( $an !== $war ) {
		if ( $an ) {
			update_user_meta( $uid, TM_UNB_USER, 1 );
		} else {
			delete_user_meta( $uid, TM_UNB_USER );
		}
		foreach ( tm_unb_user_anzeigen( $uid ) as $id ) {
			if ( $an && ! tm_unb( $id ) ) {
				tm_unb_setzen( $id, true, 'benutzer', false );
			} elseif ( ! $an && 'benutzer' === get_post_meta( $id, TM_UNB_QUELLE, true ) ) {
				tm_unb_setzen( $id, false, 'benutzer', true );
			}
		}
	}
	if ( ! empty( $_POST['tm_unb_reaktiv'] ) ) { // phpcs:ignore
		foreach ( tm_unb_user_anzeigen( $uid, array( TM_EXPIRED ) ) as $id ) {
			if ( defined( 'TM_MOD_LOCK' ) && get_post_meta( $id, TM_MOD_LOCK, true ) ) {
				continue; // vom Betreiber offline genommen
			}
			if ( ! tm_unb( $id ) ) {
				tm_set( $id, 'expiry', gmdate( 'Y-m-d H:i:s', time() + TM_DAYS * DAY_IN_SECONDS ) );
			}
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			if ( function_exists( 'tm_vl_log' ) ) {
				tm_vl_log( $id, 'wieder aktiviert (Benutzerprofil)' );
			}
		}
	}
}
add_action( 'personal_options_update', 'tm_unb_profil_speichern' );
add_action( 'edit_user_profile_update', 'tm_unb_profil_speichern' );
