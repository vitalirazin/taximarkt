<?php
/**
 * Benutzerkonten: Anmeldung, Registrierung, Passwort vergessen, Profil, Konto löschen,
 * Merkliste und Schutz vor Passwort-Raten (ersetzt Limit Login Attempts).
 *
 * Bestehende WordPress-Benutzer (inkl. Passwörter) bleiben unverändert gültig.
 * Kontobereiche hängen als Endpunkte an der Seite /mein-konto/:
 *   /mein-konto/ (Meine Anzeigen), /favourites/ (Merkliste, alte RTCL-URL), /nachrichten/, /suchauftraege/,
 *   /firmenprofil/, /profil/, /lost-password/ (alte RTCL-URL)
 */

defined( 'ABSPATH' ) || exit;

function tm_account_endpoints() {
	return array(
		'favourites'    => 'Merkliste',
		'nachrichten'   => 'Postfach',
		'suchauftraege' => 'Suchaufträge',
		'firmenprofil'  => 'Firmenprofil',
		'profil'        => 'Profil',
		'lost-password' => 'Passwort vergessen',
		// alte Classified-Listing-Endpunkte
		'listings'      => 'Meine Anzeigen',
		'edit-account'  => 'Profil',
	);
}

add_action( 'init', function () {
	foreach ( array_keys( tm_account_endpoints() ) as $ep ) {
		add_rewrite_endpoint( $ep, EP_PAGES );
	}
} );

/** Aktueller Kontobereich. */
function tm_account_section() {
	global $wp_query;
	foreach ( array_keys( tm_account_endpoints() ) as $ep ) {
		if ( isset( $wp_query->query_vars[ $ep ] ) ) {
			return array( 'listings' => 'anzeigen', 'edit-account' => 'profil' )[ $ep ] ?? $ep;
		}
	}
	return 'anzeigen';
}

/* ------------------------------------------------------------------ Merkliste */

function tm_get_favs( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return array();
	}
	$a = get_user_meta( $user_id, tm_meta_key( 'favourites' ), true );
	$b = get_user_meta( $user_id, '_rtcl_favourites', true ); // ältere Variante
	$ids = array_merge( is_array( $a ) ? $a : array(), is_array( $b ) ? $b : array() );
	return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
}

function tm_is_fav( $post_id ) {
	return in_array( (int) $post_id, tm_get_favs(), true );
}

/** Merkliste umschalten. Gibt den neuen Zustand zurück (true = gemerkt). */
function tm_toggle_fav( $post_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$post_id = (int) $post_id;
	if ( ! $user_id || TM_PT !== get_post_type( $post_id ) ) {
		return false;
	}
	$favs = tm_get_favs( $user_id );
	$i    = array_search( $post_id, $favs, true );
	if ( false !== $i ) {
		unset( $favs[ $i ] );
		$on = false;
	} else {
		array_unshift( $favs, $post_id );
		$on = true;
	}
	update_user_meta( $user_id, tm_meta_key( 'favourites' ), array_values( $favs ) );
	delete_user_meta( $user_id, '_rtcl_favourites' );
	return $on;
}

/* ------------------------------------------------------------- Formular-Router */

add_action( 'template_redirect', 'tm_handle_account_post', 5 );
function tm_handle_account_post() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['tm_action'] ) ) { // phpcs:ignore
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['tm_action'] ) ); // phpcs:ignore
	$map    = array(
		'login'          => 'tm_do_login',
		'register'       => 'tm_do_register',
		'lost'           => 'tm_do_lost_password',
		'profile'        => 'tm_do_profile',
		'delete_account' => 'tm_do_delete_account',
		'fav'            => 'tm_do_fav',
	);
	if ( isset( $map[ $action ] ) ) {
		call_user_func( $map[ $action ] );
	}
}

function tm_check_nonce( $action ) {
	if ( ! isset( $_POST['_tmnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_tmnonce'] ) ), 'tm_' . $action ) ) { // phpcs:ignore
		tm_redirect( tm_back_url(), 'error' );
	}
}

function tm_nonce_field( $action ) {
	return wp_nonce_field( 'tm_' . $action, '_tmnonce', false, false );
}

function tm_do_login() {
	tm_check_nonce( 'login' );
	$back = tm_back_url( tm_url( 'konto' ) );
	if ( tm_login_blocked() ) {
		tm_redirect( $back, 'login_blocked' );
	}
	$user = wp_signon( array(
		'user_login'    => tm_post( 'log' ),
		'user_password' => isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '', // phpcs:ignore -- Passwort nicht verändern
		'remember'      => ! empty( $_POST['rememberme'] ), // phpcs:ignore
	), is_ssl() );
	if ( is_wp_error( $user ) ) {
		tm_redirect( $back, tm_login_blocked() ? 'login_blocked' : 'login_failed' );
	}
	$to = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' ) : ''; // phpcs:ignore
	if ( ! $to ) {
		$to = user_can( $user, 'edit_posts' ) ? admin_url() : remove_query_arg( 'tm_msg', $back );
	}
	wp_safe_redirect( $to );
	exit;
}

function tm_do_register() {
	tm_check_nonce( 'register' );
	$back = tm_back_url( tm_url( 'konto' ) );
	if ( ! apply_filters( 'tm_registration_open', true ) || ! tm_guest_form_ok( 'register', 5 ) ) {
		tm_redirect( $back, 'reg_error' );
	}
	$first = tm_post( 'first_name' );
	$last  = tm_post( 'last_name' );
	$login = sanitize_user( tm_post( 'user_login' ), true );
	$email = tm_post( 'user_email', 'email' );
	$pass  = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : ''; // phpcs:ignore
	$pass2 = isset( $_POST['pass2'] ) ? (string) wp_unslash( $_POST['pass2'] ) : ''; // phpcs:ignore
	$errors = array();
	if ( ! $first || ! $last ) {
		$errors[] = 'Bitte Vor- und Nachnamen angeben.';
	}
	if ( ! $login || ! validate_username( $login ) || username_exists( $login ) ) {
		$errors[] = 'Der Benutzername ist ungültig oder bereits vergeben.';
	}
	if ( ! is_email( $email ) || email_exists( $email ) ) {
		$errors[] = 'Die E-Mail-Adresse ist ungültig oder bereits registriert.';
	}
	if ( strlen( $pass ) < 8 || $pass !== $pass2 ) {
		$errors[] = 'Das Passwort muss mindestens 8 Zeichen haben und zweimal gleich eingegeben werden.';
	}
	if ( empty( $_POST['terms'] ) ) { // phpcs:ignore
		$errors[] = 'Bitte akzeptieren Sie die Nutzungsbedingungen.';
	}
	if ( $errors ) {
		set_transient( 'tm_reg_err_' . md5( tm_client_ip() ), $errors, 120 );
		tm_redirect( $back, 'reg_error' );
	}
	$uid = wp_insert_user( array(
		'user_login'   => $login,
		'user_email'   => $email,
		'user_pass'    => $pass,
		'first_name'   => $first,
		'last_name'    => $last,
		'display_name' => trim( $first . ' ' . mb_substr( $last, 0, 1 ) . '.' ),
		'role'         => get_option( 'default_role', 'subscriber' ),
	) );
	if ( is_wp_error( $uid ) ) {
		tm_redirect( $back, 'reg_error' );
	}
	update_user_meta( $uid, tm_meta_key( 'u_phone' ), tm_post( 'phone' ) );
	if ( ! empty( $_POST['gewerblich'] ) ) { // phpcs:ignore
		update_user_meta( $uid, tm_meta_key( 'u_commercial' ), 1 );
		update_user_meta( $uid, tm_meta_key( 'u_company' ), tm_post( 'company' ) );
	}
	wp_new_user_notification( $uid, null, 'admin' );
	wp_set_current_user( $uid );
	wp_set_auth_cookie( $uid, true, is_ssl() );
	tm_redirect( tm_url( 'konto' ), 'registered' );
}

function tm_do_lost_password() {
	tm_check_nonce( 'lost' );
	if ( tm_guest_form_ok( 'lost', 5 ) ) {
		$login = tm_post( 'user_login' );
		if ( $login ) {
			retrieve_password( $login ); // Ergebnis bewusst nicht anzeigen (keine Konto-Ermittlung)
		}
	}
	tm_redirect( tm_url( 'konto' ), 'lost_sent' );
}

function tm_do_profile() {
	tm_check_nonce( 'profile' );
	$uid = get_current_user_id();
	if ( ! $uid ) {
		tm_redirect( tm_url( 'konto' ), 'error' );
	}
	$data = array(
		'ID'           => $uid,
		'first_name'   => tm_post( 'first_name' ),
		'last_name'    => tm_post( 'last_name' ),
		'display_name' => tm_post( 'display_name' ),
	);
	$email = tm_post( 'user_email', 'email' );
	$user  = wp_get_current_user();
	if ( $email && $email !== $user->user_email ) {
		if ( is_email( $email ) && ! email_exists( $email ) ) {
			$data['user_email'] = $email;
		} else {
			tm_redirect( tm_url( 'konto', 'profil' ), 'error' );
		}
	}
	$new = isset( $_POST['pass_new'] ) ? (string) wp_unslash( $_POST['pass_new'] ) : ''; // phpcs:ignore
	if ( $new ) {
		$cur = isset( $_POST['pass_cur'] ) ? (string) wp_unslash( $_POST['pass_cur'] ) : ''; // phpcs:ignore
		if ( strlen( $new ) < 8 || ! wp_check_password( $cur, $user->user_pass, $uid ) ) {
			tm_redirect( tm_url( 'konto', 'profil' ), 'error' );
		}
		$data['user_pass'] = $new;
	}
	if ( ! $data['display_name'] ) {
		unset( $data['display_name'] );
	}
	wp_update_user( $data );
	update_user_meta( $uid, tm_meta_key( 'u_phone' ), tm_post( 'phone' ) );
	update_user_meta( $uid, tm_meta_key( 'u_zipcode' ), tm_post( 'zipcode' ) );
	update_user_meta( $uid, tm_meta_key( 'u_address' ), tm_post( 'address' ) );
	update_user_meta( $uid, tm_meta_key( 'u_website' ), tm_post( 'website', 'url' ) );
	update_user_meta( $uid, tm_meta_key( 'u_commercial' ), empty( $_POST['gewerblich'] ) ? '' : 1 ); // phpcs:ignore
	update_user_meta( $uid, tm_meta_key( 'u_company' ), tm_post( 'company' ) );
	update_user_meta( $uid, 'tm_mail_messages', empty( $_POST['mail_messages'] ) ? 'no' : 'yes' ); // phpcs:ignore
	if ( $new ) {
		wp_set_auth_cookie( $uid, true, is_ssl() );
	}
	tm_redirect( tm_url( 'konto', 'profil' ), 'profile_saved' );
}

/** Konto löschen (DSGVO): löscht den Benutzer samt eigener Anzeigen. Administratoren ausgenommen. */
function tm_do_delete_account() {
	tm_check_nonce( 'delete_account' );
	$uid = get_current_user_id();
	if ( ! $uid || user_can( $uid, 'edit_others_posts' ) || 'LÖSCHEN' !== mb_strtoupper( tm_post( 'confirm' ) ) ) {
		tm_redirect( tm_url( 'konto', 'profil' ), 'error' );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	$posts = get_posts( array( 'post_type' => array( TM_PT, 'tm_firma' ), 'author' => $uid, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	foreach ( $posts as $pid ) {
		tm_delete_listing_media( $pid );
		wp_delete_post( $pid, true );
	}
	do_action( 'tm_delete_account', $uid );
	wp_logout();
	wp_delete_user( $uid );
	tm_redirect( home_url( '/' ) );
}

/** Merkliste ohne JavaScript (Fallback für den Herz-Knopf). */
function tm_do_fav() {
	tm_check_nonce( 'fav' );
	if ( is_user_logged_in() ) {
		tm_toggle_fav( tm_post( 'listing', 'int' ) );
	}
	tm_redirect( tm_back_url() );
}

/* --------------------------------------------------------- Login-Schutz (LLAR) */

const TM_LOGIN_MAX  = 5;
const TM_LOGIN_LOCK = 15; // Minuten

function tm_login_key() {
	return 'tm_lf_' . md5( tm_client_ip() );
}

function tm_login_blocked() {
	return (int) get_transient( tm_login_key() ) >= TM_LOGIN_MAX;
}

add_action( 'wp_login_failed', function () {
	$n = (int) get_transient( tm_login_key() );
	set_transient( tm_login_key(), $n + 1, TM_LOGIN_LOCK * MINUTE_IN_SECONDS );
} );

add_filter( 'authenticate', function ( $user ) {
	if ( tm_login_blocked() ) {
		return new WP_Error( 'tm_blocked', 'Zu viele Fehlversuche. Bitte warten Sie ' . TM_LOGIN_LOCK . ' Minuten.' );
	}
	return $user;
}, 30 );

add_action( 'wp_login', function () {
	delete_transient( tm_login_key() );
} );

/* --------------------------------------------------- Mitglieder & Backend */

/** Mitglieder (ohne Redaktionsrechte) sehen keine Admin-Leiste und kein Backend. */
add_filter( 'show_admin_bar', function ( $show ) {
	return current_user_can( 'edit_posts' ) ? $show : false;
} );

add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || current_user_can( 'edit_posts' ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	wp_safe_redirect( tm_url( 'konto' ) );
	exit;
} );

/** „Passwort vergessen“-Link überall auf die Kontoseite. */
add_filter( 'lostpassword_url', function () {
	return tm_url( 'konto', 'lost-password' );
} );

add_filter( 'register_url', function () {
	return tm_url( 'konto' ) . '#registrieren';
} );

/** Nach dem Zurücksetzen des Passworts zurück zur Kontoseite. */
add_action( 'after_password_reset', function () {
	add_filter( 'login_redirect', function () {
		return add_query_arg( 'tm_msg', 'pass_reset', tm_url( 'konto' ) );
	} );
} );

/** Gewerbliche Angaben im Backend-Benutzerprofil. */
add_action( 'show_user_profile', 'tm_user_profile_fields' );
add_action( 'edit_user_profile', 'tm_user_profile_fields' );
function tm_user_profile_fields( $user ) {
	?>
	<h2>Taximarkt</h2>
	<table class="form-table">
		<tr><th><label for="tm_phone">Telefon</label></th><td><input type="text" id="tm_phone" name="tm_phone" class="regular-text" value="<?php echo esc_attr( get_user_meta( $user->ID, tm_meta_key( 'u_phone' ), true ) ); ?>"></td></tr>
		<tr><th>Gewerblicher Anbieter</th><td><label><input type="checkbox" name="tm_gewerblich" value="1" <?php checked( (bool) get_user_meta( $user->ID, tm_meta_key( 'u_commercial' ), true ) ); ?>> ja</label></td></tr>
		<tr><th><label for="tm_company">Firmenname</label></th><td><input type="text" id="tm_company" name="tm_company" class="regular-text" value="<?php echo esc_attr( get_user_meta( $user->ID, tm_meta_key( 'u_company' ), true ) ); ?>"></td></tr>
	</table>
	<?php
}
add_action( 'personal_options_update', 'tm_save_user_profile_fields' );
add_action( 'edit_user_profile_update', 'tm_save_user_profile_fields' );
function tm_save_user_profile_fields( $uid ) {
	if ( ! current_user_can( 'edit_user', $uid ) ) {
		return;
	}
	update_user_meta( $uid, tm_meta_key( 'u_phone' ), tm_post( 'tm_phone' ) );
	update_user_meta( $uid, tm_meta_key( 'u_commercial' ), empty( $_POST['tm_gewerblich'] ) ? '' : 1 ); // phpcs:ignore
	update_user_meta( $uid, tm_meta_key( 'u_company' ), tm_post( 'tm_company' ) );
}
