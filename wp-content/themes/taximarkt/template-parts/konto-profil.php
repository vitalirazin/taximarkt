<?php
/**
 * Konto › Profil: Kontaktdaten, Passwort, Benachrichtigungen, Konto löschen.
 */
$tm_u   = wp_get_current_user();
$tm_uid = $tm_u->ID;
$tm_um  = function ( $k ) use ( $tm_uid ) {
	return (string) get_user_meta( $tm_uid, tm_meta_key( $k ), true );
};
$tm_com = (bool) $tm_um( 'u_commercial' );
?>
<div class="cols">
	<form method="post" class="main stack">
		<input type="hidden" name="tm_action" value="profile"><?php echo tm_nonce_field( 'profile' ); // phpcs:ignore ?>
		<h2 style="font-size:20px">Persönliche Daten</h2>
		<div class="row">
			<label class="f">Vorname<input class="in" name="first_name" autocomplete="given-name" value="<?php echo esc_attr( $tm_u->first_name ); ?>"></label>
			<label class="f">Nachname<input class="in" name="last_name" autocomplete="family-name" value="<?php echo esc_attr( $tm_u->last_name ); ?>"></label>
		</div>
		<label class="f">Öffentlicher Name<input class="in" name="display_name" required value="<?php echo esc_attr( $tm_u->display_name ); ?>"><small>So erscheinen Sie bei Anzeigen und Nachrichten.</small></label>
		<div class="row">
			<label class="f">E-Mail-Adresse<input class="in" type="email" name="user_email" required autocomplete="email" value="<?php echo esc_attr( $tm_u->user_email ); ?>"></label>
			<label class="f">Telefon<input class="in" type="tel" name="phone" autocomplete="tel" value="<?php echo esc_attr( $tm_um( 'u_phone' ) ); ?>"></label>
		</div>
		<div class="row">
			<label class="f" style="flex:0 1 140px">PLZ<input class="in" name="zipcode" inputmode="numeric" maxlength="5" autocomplete="postal-code" value="<?php echo esc_attr( $tm_um( 'u_zipcode' ) ); ?>"></label>
			<label class="f">Adresse<input class="in" name="address" autocomplete="street-address" value="<?php echo esc_attr( $tm_um( 'u_address' ) ); ?>"></label>
		</div>
		<label class="f">Website<input class="in" type="url" name="website" placeholder="https://" value="<?php echo esc_attr( $tm_um( 'u_website' ) ); ?>"></label>
		<label class="chk"><input type="checkbox" name="gewerblich" value="1" data-toggle="#pf-company"<?php checked( $tm_com ); ?>>Ich biete gewerblich an</label>
		<label class="f" id="pf-company"<?php echo $tm_com ? '' : ' hidden'; ?>>Firmenname<input class="in" name="company" autocomplete="organization" value="<?php echo esc_attr( $tm_um( 'u_company' ) ); ?>"></label>

		<h2 style="font-size:20px" class="mt16">Benachrichtigungen</h2>
		<label class="chk"><input type="checkbox" name="mail_messages" value="1"<?php checked( 'no' !== get_user_meta( $tm_uid, 'tm_mail_messages', true ) ); ?>>E-Mail bei neuen Nachrichten im Postfach</label>

		<h2 style="font-size:20px" class="mt16">Passwort ändern</h2>
		<div class="row">
			<label class="f">Aktuelles Passwort<input class="in" type="password" name="pass_cur" autocomplete="current-password"></label>
			<label class="f">Neues Passwort<input class="in" type="password" name="pass_new" minlength="8" autocomplete="new-password"><small>Leer lassen, um es nicht zu ändern.</small></label>
		</div>
		<button class="btn pri" style="align-self:flex-start">Speichern</button>
	</form>

	<aside class="side">
		<div class="box stack">
			<h2 style="font-size:17px">Benutzername</h2>
			<p class="sec" style="font-size:14.5px"><?php echo esc_html( $tm_u->user_login ); ?> · Mitglied seit <?php echo esc_html( mysql2date( 'F Y', $tm_u->user_registered ) ); ?></p>
		</div>
		<?php if ( ! current_user_can( 'edit_others_posts' ) ) : ?>
			<details class="box drop-form">
				<summary class="bad" style="font-weight:600">Konto löschen</summary>
				<form method="post" class="stack mt16" data-confirm="Konto, Anzeigen, Nachrichten und Firmenprofil endgültig löschen?">
					<input type="hidden" name="tm_action" value="delete_account"><?php echo tm_nonce_field( 'delete_account' ); // phpcs:ignore ?>
					<p class="sec" style="font-size:14.5px">Ihr Konto, alle Anzeigen mit Bildern, Nachrichten, Suchaufträge und Ihr Firmenprofil werden endgültig gelöscht. Das lässt sich nicht rückgängig machen.</p>
					<label class="f">Zur Bestätigung LÖSCHEN eingeben<input class="in" name="confirm" required pattern="[Ll][Öö][Ss][Cc][Hh][Ee][Nn]" autocomplete="off"></label>
					<button class="btn danger" style="align-self:flex-start">Konto endgültig löschen</button>
				</form>
			</details>
		<?php endif; ?>
	</aside>
</div>
