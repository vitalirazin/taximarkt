<?php
/**
 * Formulare: Kontakt, Werbeanfrage, Beratung Automatisierung, Anzeige melden, Newsletter.
 * Jede Anfrage wird als „Anfrage“ im Backend gespeichert und per E-Mail an den Betreiber geschickt.
 * Newsletter mit Double-Opt-in (DSGVO); Abonnenten im Backend, Export als CSV.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'tm_anfrage', array(
		'labels'          => array( 'name' => 'Anfragen', 'singular_name' => 'Anfrage', 'all_items' => 'Anfragen' ),
		'public'          => false,
		'show_ui'         => true,
		'menu_icon'       => 'dashicons-email-alt',
		'menu_position'   => 7,
		'supports'        => array( 'title', 'editor' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	) );
	register_post_type( 'tm_subscriber', array(
		'labels'          => array( 'name' => 'Newsletter', 'singular_name' => 'Abonnent', 'all_items' => 'Abonnenten' ),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => 'edit.php?post_type=tm_anfrage',
		'supports'        => array( 'title' ),
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	) );
} );

function tm_anfrage_types() {
	return array(
		'kontakt'  => 'Kontakt',
		'werbung'  => 'Werbeanfrage',
		'beratung' => 'Beratung Automatisierung',
		'meldung'  => 'Meldung einer Anzeige',
	);
}

function tm_store_anfrage( $typ, $subject, $body, $email = '', $user = 0 ) {
	$id = wp_insert_post( array(
		'post_type'    => 'tm_anfrage',
		'post_title'   => tm_anfrage_types()[ $typ ] . ': ' . $subject,
		'post_content' => $body,
		'post_status'  => 'private',
		'post_author'  => $user ? $user : 0,
	) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_tm_typ', $typ );
		update_post_meta( $id, '_tm_email', $email );
	}
	tm_mail( tm_admin_email(), tm_anfrage_types()[ $typ ] . ': ' . $subject, $body . ( $id ? "\n\nIm Backend: " . admin_url( 'post.php?action=edit&post=' . $id ) : '' ), $email );
	return $id;
}

add_action( 'template_redirect', function () {
	// Newsletter-Bestätigung / Abmeldung per Link
	if ( isset( $_GET['tm_nl'], $_GET['t'] ) ) { // phpcs:ignore
		tm_newsletter_link( sanitize_key( $_GET['tm_nl'] ), sanitize_text_field( wp_unslash( $_GET['t'] ) ) ); // phpcs:ignore
	}
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['tm_action'] ) ) { // phpcs:ignore
		return;
	}
	$a = sanitize_key( wp_unslash( $_POST['tm_action'] ) ); // phpcs:ignore
	if ( ! in_array( $a, array( 'form_kontakt', 'form_werben', 'form_beratung', 'form_report', 'newsletter' ), true ) ) {
		return;
	}
	$back = tm_back_url();
	if ( ! tm_guest_form_ok( $a, 6 ) ) {
		tm_redirect( $back, 'spam' );
	}
	$name  = tm_post( 'name' );
	$email = tm_post( 'email', 'email' );
	$text  = tm_post( 'text', 'textarea' );
	$uid   = get_current_user_id();
	if ( ! $email && $uid ) {
		$email = wp_get_current_user()->user_email;
	}

	switch ( $a ) {
		case 'form_kontakt':
			if ( ! $name || ! is_email( $email ) || ! $text ) {
				tm_redirect( $back, 'error' );
			}
			tm_store_anfrage( 'kontakt', tm_post( 'anliegen' ), "Anliegen: " . tm_post( 'anliegen' ) . "\nName: {$name}\nE-Mail: {$email}\n\n{$text}", $email, $uid );
			tm_redirect( $back, 'form_sent' );
			break;

		case 'form_werben':
			if ( ! $name || ! is_email( $email ) ) {
				tm_redirect( $back, 'error' );
			}
			$firma = tm_post( 'firma' );
			tm_store_anfrage( 'werbung', tm_post( 'werbeform' ) . ' · ' . $firma, "Firma: {$firma}\nAnsprechpartner: {$name}\nE-Mail: {$email}\nWerbeform: " . tm_post( 'werbeform' ) . "\n\n{$text}", $email, $uid );
			tm_redirect( $back, 'form_sent' );
			break;

		case 'form_beratung':
			$proz = isset( $_POST['proz'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['proz'] ) ) : array(); // phpcs:ignore
			if ( ! $name || ! is_email( $email ) || ! $proz ) {
				tm_redirect( $back, 'error' );
			}
			$body = "Prozesse: " . implode( ', ', $proz )
				. "\nFahrzeuge: " . tm_post( 'fahrzeuge' )
				. "\nBeratung: " . tm_post( 'art' )
				. "\nEntfernung ca.: " . tm_post( 'km' ) . ' km · PLZ ' . tm_post( 'plz' )
				. "\nName: {$name}\nFirma: " . tm_post( 'firma' ) . "\nE-Mail: {$email}\nTelefon: " . tm_post( 'tel' )
				. "\n\n{$text}";
			tm_store_anfrage( 'beratung', ( tm_post( 'firma' ) ? tm_post( 'firma' ) : $name ) . ' · ' . count( $proz ) . ' Prozess(e)', $body, $email, $uid );
			tm_redirect( $back, 'form_sent' );
			break;

		case 'form_report':
			$lid = tm_post( 'listing_id', 'int' );
			if ( ! $lid || ! $text ) {
				tm_redirect( $back, 'error' );
			}
			tm_store_anfrage( 'meldung', get_the_title( $lid ), 'Grund: ' . tm_post( 'grund' ) . "\nAnzeige: " . get_permalink( $lid ) . "\nBearbeiten: " . admin_url( 'post.php?action=edit&post=' . $lid ) . "\nGemeldet von: " . ( $email ? $email : 'Gast' ) . "\n\n{$text}", $email, $uid );
			tm_redirect( $back, 'report_sent' );
			break;

		case 'newsletter':
			if ( ! is_email( $email ) || empty( $_POST['consent'] ) ) { // phpcs:ignore
				tm_redirect( $back, 'error' );
			}
			tm_newsletter_subscribe( $email, tm_post( 'rolle' ) );
			tm_redirect( $back, 'nl_pending' );
			break;
	}
} );

function tm_newsletter_find( $email ) {
	$p = get_posts( array( 'post_type' => 'tm_subscriber', 'title' => $email, 'post_status' => array( 'publish', 'pending' ), 'posts_per_page' => 1 ) );
	return $p ? $p[0] : null;
}

function tm_newsletter_subscribe( $email, $rolle = '' ) {
	$s = tm_newsletter_find( $email );
	if ( $s && 'publish' === $s->post_status ) {
		return; // bereits bestätigt – keine weitere Mail
	}
	$token = wp_generate_password( 32, false );
	$id    = $s ? $s->ID : wp_insert_post( array( 'post_type' => 'tm_subscriber', 'post_title' => $email, 'post_status' => 'pending' ) );
	update_post_meta( $id, '_tm_token', wp_hash( $token ) );
	update_post_meta( $id, '_tm_rolle', $rolle );
	update_post_meta( $id, '_tm_requested', current_time( 'mysql' ) );
	update_post_meta( $id, '_tm_ip', wp_privacy_anonymize_ip( tm_client_ip() ) );
	$url = add_query_arg( array( 'tm_nl' => 'confirm', 't' => $id . '.' . $token ), home_url( '/' ) );
	tm_mail( $email, 'Bitte bestätigen: Taxi-Briefing', "Guten Tag,\n\nbitte bestätigen Sie Ihre Anmeldung zum wöchentlichen Taxi-Briefing:\n{$url}\n\nWenn Sie sich nicht angemeldet haben, ignorieren Sie diese E-Mail." );
}

function tm_newsletter_link( $action, $t ) {
	$parts = explode( '.', $t, 2 );
	$id    = (int) $parts[0];
	$tok   = isset( $parts[1] ) ? $parts[1] : '';
	if ( ! $id || 'tm_subscriber' !== get_post_type( $id ) || ! hash_equals( (string) get_post_meta( $id, '_tm_token', true ), wp_hash( $tok ) ) ) {
		tm_redirect( home_url( '/' ), 'error' );
	}
	if ( 'confirm' === $action ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		update_post_meta( $id, '_tm_confirmed', current_time( 'mysql' ) );
		tm_redirect( home_url( '/' ), 'nl_confirmed' );
	}
	if ( 'off' === $action ) {
		wp_delete_post( $id, true );
		tm_redirect( home_url( '/' ), 'nl_removed' );
	}
	tm_redirect( home_url( '/' ) );
}

/** Abmeldelink für einen Abonnenten (für den Newsletter-Versand). */
function tm_newsletter_unsub_url( $id ) {
	$token = wp_generate_password( 32, false );
	update_post_meta( $id, '_tm_token', wp_hash( $token ) );
	return add_query_arg( array( 'tm_nl' => 'off', 't' => $id . '.' . $token ), home_url( '/' ) );
}
