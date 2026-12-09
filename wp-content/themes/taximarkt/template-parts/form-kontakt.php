<?php
/**
 * Kontaktformular (ohne Nonce, damit die Seite gecacht werden kann – Schutz über tm_guest_fields).
 */
$tm_u = wp_get_current_user();
?>
<form method="post" class="box stack" style="gap:16px">
	<input type="hidden" name="tm_action" value="form_kontakt"><?php echo tm_guest_fields(); // phpcs:ignore ?>
	<label class="f">Anliegen<select class="in" name="anliegen">
		<?php foreach ( array( 'Frage zu einer Anzeige', 'Frage zu meinem Konto', 'Anzeige melden', 'Werbung & Kooperation', 'Automatisierung & Beratung', 'Presse', 'Sonstiges' ) as $tm_a ) : ?><option><?php echo esc_html( $tm_a ); ?></option><?php endforeach; ?>
	</select></label>
	<div class="row">
		<label class="f">Name *<input class="in" name="name" required autocomplete="name" value="<?php echo esc_attr( $tm_u->exists() ? $tm_u->display_name : '' ); ?>"></label>
		<label class="f">E-Mail-Adresse *<input class="in" type="email" name="email" required autocomplete="email" value="<?php echo esc_attr( $tm_u->exists() ? $tm_u->user_email : '' ); ?>"></label>
	</div>
	<label class="f">Nachricht *<textarea class="in" name="text" rows="6" required maxlength="4000"></textarea></label>
	<label class="chk" style="font-size:13.5px"><input type="checkbox" required>Ich habe die <a href="<?php echo esc_url( tm_url( 'datenschutz' ) ); ?>">Datenschutzerklärung</a> gelesen.</label>
	<button class="btn pri" style="align-self:flex-start"><?php echo tm_icon( 'mail', 16 ); // phpcs:ignore ?>Nachricht senden</button>
</form>
