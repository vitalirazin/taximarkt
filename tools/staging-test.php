<?php
/**
 * NUR STAGING: Testwerkzeug für die automatische Moderation.
 * Wird als wp-content/mu-plugins/tm-staging-test.php nur auf /franklin hochgeladen und nach dem Test gelöscht.
 *
 * admin-post.php?action=tm_test_user     (POST name)            → legt Testkonto name@example.test an, gibt ID zurück
 * admin-post.php?action=tm_test_listing  (POST uid, title, desc, cat, loc, listing_id, img_ok)
 *   → speichert als dieser Nutzer über denselben Weg wie das Formular (tm_do_listing_save), leitet wie dort weiter.
 */

defined( 'ABSPATH' ) || exit;

if ( false === strpos( home_url( '/' ), '/franklin' ) ) {
	return; // niemals auf live
}

add_action( 'admin_post_tm_test_user', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'nein' );
	}
	$name = sanitize_user( wp_unslash( $_POST['name'] ?? '' ), true ); // phpcs:ignore
	$u    = get_user_by( 'login', $name );
	$id   = $u ? $u->ID : wp_insert_user( array( 'user_login' => $name, 'user_email' => $name . '@example.test', 'user_pass' => wp_generate_password( 24 ), 'first_name' => 'Test', 'last_name' => ucfirst( $name ), 'role' => 'subscriber' ) );
	wp_send_json( array( 'id' => is_wp_error( $id ) ? 0 : $id ) );
} );

/** Zeit vorspulen: fällige GELB-Mail einer Anzeige jetzt auslösen (als wären 2 Stunden vergangen). */
add_action( 'admin_post_tm_test_due', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'nein' );
	}
	$id = (int) ( $_POST['id'] ?? 0 ); // phpcs:ignore
	$had = (int) get_post_meta( $id, TM_MOD_DUE, true );
	tm_mod_send_due_gelb( $id );
	wp_send_json( array( 'faellig_war' => $had ? wp_date( 'H:i', $had ) : 'keine' ) );
} );

/** Tagesmail jetzt senden (alle Anzeigen der letzten 24 Stunden). */
add_action( 'admin_post_tm_test_daily', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'nein' );
	}
	update_option( 'tm_mod_daily_last', time() - DAY_IN_SECONDS, false );
	tm_mod_daily_mail();
	$t = get_option( 'tm_mod_tokens' );
	wp_send_json( array( 'tokens' => is_array( $t ) ? count( $t ) : 0, 'next' => wp_date( 'd.m. H:i', wp_next_scheduled( 'tm_mod_daily' ) ), 'weekly' => (bool) wp_next_scheduled( 'tm_mod_weekly' ) ) );
} );

add_action( 'admin_post_tm_test_listing', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'nein' );
	}
	$uid = (int) ( $_POST['uid'] ?? 0 ); // phpcs:ignore
	$cat = get_term_by( 'slug', sanitize_title( wp_unslash( $_POST['cat'] ?? '' ) ), TM_TAX_CAT ); // phpcs:ignore
	wp_set_current_user( $uid );
	$_POST['cat']        = $cat ? $cat->term_id : 0;
	$_POST['agb']        = 1;
	$_POST['tm_action']  = 'listing_save';
	$_POST['_tmnonce']   = wp_create_nonce( 'tm_listing_save' );
	$_POST['address']    = $_POST['address'] ?? 'Hamburg'; // phpcs:ignore
	tm_do_listing_save();
} );
