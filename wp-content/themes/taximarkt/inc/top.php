<?php
/**
 * Top-Anzeigen laufen automatisch 30 Tage:
 * - Beim Setzen des Häkchens „Top-Anzeige“ (bzw. bei der Freigabe einer schon markierten Anzeige)
 *   wird „Top bis“ = jetzt + 30 Tage gespeichert.
 * - Die Anzeige selbst wird bei Bedarf bis zu diesem Datum verlängert, damit der Kunde alle Top-Tage bekommt.
 * - Täglich (Ereignis „tm_daily“, vor dem Ablauf-Lauf des Core-Plugins): abgelaufene Top-Zeiträume beenden,
 *   den Anbieter per E-Mail informieren.
 * Das Datum lässt sich in der Box „Top-Laufzeit“ der Anzeige ändern.
 */

defined( 'ABSPATH' ) || exit;

const TM_TOP_DAYS = 30;
const TM_TOP_UNTIL = '_tm_top_until'; // GMT, Y-m-d H:i:s

function tm_top_until( $id ) {
	return (string) get_post_meta( $id, TM_TOP_UNTIL, true );
}

/** Top-Zeitraum ab jetzt starten (falls noch keiner läuft) und die Anzeige ggf. verlängern. */
function tm_top_start( $id, $until = '' ) {
	$cur = tm_top_until( $id );
	if ( ! $until ) {
		if ( $cur && strtotime( $cur . ' UTC' ) > time() ) {
			$until = $cur;
		} else {
			$until = gmdate( 'Y-m-d H:i:s', time() + TM_TOP_DAYS * DAY_IN_SECONDS );
		}
	}
	update_post_meta( $id, TM_TOP_UNTIL, $until );
	tm_top_extend_listing( $id, $until );
}

/** Anzeige läuft mindestens so lange wie die Top-Hervorhebung. */
function tm_top_extend_listing( $id, $until ) {
	if ( tm_get( $id, 'never' ) ) {
		return;
	}
	$exp = tm_get( $id, 'expiry' );
	if ( ! $exp || strtotime( $exp . ' UTC' ) < strtotime( $until . ' UTC' ) ) {
		tm_set( $id, 'expiry', $until );
	}
}

/** Top beenden (Häkchen entfernen). */
function tm_top_end( $id ) {
	tm_set( $id, 'top', '' );
	tm_set( $id, 'featured', '' );
	delete_post_meta( $id, TM_TOP_UNTIL );
}

/* ------------------------------------------------------------ Backend */

add_action( 'add_meta_boxes_' . TM_PT, function () {
	add_meta_box( 'tm_top_box', 'Top-Laufzeit', function ( $post ) {
		$u = tm_top_until( $post->ID );
		if ( tm_is_top( $post->ID ) && $u ) {
			echo '<p>Top bis <strong>' . esc_html( get_date_from_gmt( $u, 'd.m.Y' ) ) . '</strong>, danach endet die Hervorhebung automatisch.</p>';
		} elseif ( tm_is_top( $post->ID ) ) {
			echo '<p>Top startet mit der Freigabe und läuft ' . (int) TM_TOP_DAYS . ' Tage.</p>';
		} else {
			echo '<p>Häkchen „Top-Anzeige“ setzen: Die Hervorhebung läuft dann ' . (int) TM_TOP_DAYS . ' Tage und endet automatisch. Die Anzeige wird bei Bedarf mitverlängert.</p>';
		}
		echo '<p><label>Top bis (optional ändern)<br><input type="date" name="tm_top_until" value="' . esc_attr( $u ? get_date_from_gmt( $u, 'Y-m-d' ) : '' ) . '"></label></p>';
	}, TM_PT, 'side', 'default' );
} );

/** Nach dem Speichern im Core-Plugin (Priorität 10): Top-Zeitraum setzen, ändern oder beenden. */
add_action( 'save_post_' . TM_PT, function ( $id ) {
	if ( ! isset( $_POST['_tm_admin'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_tm_admin'] ) ), 'tm_admin_listing' ) || ! current_user_can( 'edit_post', $id ) ) { // phpcs:ignore
		return;
	}
	if ( ! tm_is_top( $id ) ) {
		delete_post_meta( $id, TM_TOP_UNTIL );
		return;
	}
	$in  = isset( $_POST['tm_top_until'] ) ? sanitize_text_field( wp_unslash( $_POST['tm_top_until'] ) ) : ''; // phpcs:ignore
	$cur = tm_top_until( $id );
	if ( $in && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in ) && ( ! $cur || get_date_from_gmt( $cur, 'Y-m-d' ) !== $in ) ) {
		tm_top_start( $id, get_gmt_from_date( $in . ' 23:59:59' ) ); // Datum von Hand geändert
	} elseif ( 'publish' === get_post_status( $id ) ) {
		tm_top_start( $id ); // neu gesetzt oder läuft weiter
	}
}, 20 );

/** Freigabe einer Anzeige, die schon als Top markiert ist: Zeitraum ab Freigabe. */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( TM_PT === $post->post_type && 'publish' === $new && 'publish' !== $old && tm_is_top( $post->ID ) ) {
		tm_top_start( $post->ID );
	}
}, 20, 3 );

/* ------------------------------------------------------------ Täglich */

add_action( 'tm_daily', function () {
	$ids = get_posts( array(
		'post_type'      => TM_PT,
		'post_status'    => array( 'publish', 'pending', TM_EXPIRED ),
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array(
			'relation' => 'OR',
			array( 'key' => tm_meta_key( 'top' ), 'value' => '1' ),
			array( 'key' => tm_meta_key( 'featured' ), 'value' => '1' ),
		),
	) );
	foreach ( $ids as $id ) {
		$u = tm_top_until( $id );
		if ( ! $u ) {
			if ( 'publish' === get_post_status( $id ) ) {
				tm_top_start( $id ); // ältere Top-Anzeige ohne Datum: ab heute 30 Tage
			}
			continue;
		}
		if ( strtotime( $u . ' UTC' ) <= time() ) {
			tm_top_end( $id );
			$a = get_userdata( (int) get_post_field( 'post_author', $id ) );
			if ( $a && 'publish' === get_post_status( $id ) ) {
				$exp = tm_get( $id, 'expiry' );
				tm_mail( $a->user_email, 'Ihre Top-Anzeige ist beendet', "Guten Tag,\n\ndie " . TM_TOP_DAYS . "-tägige Top-Hervorhebung Ihrer Anzeige „" . get_the_title( $id ) . "“ ist beendet. Die Anzeige bleibt weiter online" . ( $exp ? ' bis ' . get_date_from_gmt( $exp, 'd.m.Y' ) : '' ) . ":\n" . get_permalink( $id ) . "\n\nMöchten Sie wieder eine Top-Anzeige? Antworten Sie einfach auf diese E-Mail oder schreiben Sie an info@taximarkt-deutschland.de." );
			}
		} elseif ( 'publish' === get_post_status( $id ) ) {
			tm_top_extend_listing( $id, $u ); // Sicherheitsnetz: Anzeige nicht vor dem Top-Ende ablaufen lassen
		}
	}
}, 5 );
