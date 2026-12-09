<?php
/**
 * Konto › Firmenprofil anlegen/bearbeiten (Eintrag im Dienstleister-Verzeichnis).
 */
$tm_f     = tm_user_firma();
$tm_state = tm_form_state();
$tm_d     = $tm_state['data'];
$tm_v     = function ( $k, $meta = true ) use ( $tm_f, $tm_d ) {
	if ( isset( $tm_d[ $k ] ) ) {
		return (string) $tm_d[ $k ];
	}
	if ( ! $tm_f ) {
		return '';
	}
	if ( 'name' === $k ) {
		return $tm_f->post_title;
	}
	if ( 'about' === $k ) {
		return $tm_f->post_content;
	}
	return (string) tm_firma_get( $tm_f->ID, $k );
};
$tm_status = $tm_f ? $tm_f->post_status : '';
?>
<div class="cols">
	<div class="main">
		<?php if ( $tm_f ) : ?>
			<p class="note <?php echo 'publish' === $tm_status ? 'ok' : ''; ?>">
				<?php if ( 'publish' === $tm_status ) : ?>
					Ihr Profil ist online: <a href="<?php echo esc_url( get_permalink( $tm_f ) ); ?>"><?php echo esc_html( get_permalink( $tm_f ) ); ?></a>. Änderungen werden vor der Veröffentlichung geprüft.
				<?php elseif ( 'pending' === $tm_status ) : ?>
					Ihr Profil wird geprüft. Das dauert meist weniger als einen Werktag.
				<?php else : ?>
					Ihr Profil ist nicht veröffentlicht. Bitte prüfen Sie die Angaben und speichern Sie erneut.
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<?php foreach ( $tm_state['errors'] as $tm_e ) : ?><p class="note bad mt8" role="alert"><?php echo esc_html( $tm_e ); ?></p><?php endforeach; ?>

		<form method="post" enctype="multipart/form-data" class="stack mt16">
			<input type="hidden" name="tm_action" value="firma_save"><?php echo tm_nonce_field( 'firma_save' ); // phpcs:ignore ?>
			<div class="row">
				<label class="f">Firmenname *<input class="in" name="name" required minlength="2" value="<?php echo esc_attr( $tm_v( 'name' ) ); ?>"></label>
				<label class="f">Branche *<select class="in" name="cat" required>
					<?php
					$tm_terms = tm_areas()['dienstleister']['cats'];
					foreach ( array_keys( $tm_terms ) as $tm_slug ) {
						$tm_term = get_term_by( 'slug', $tm_slug, TM_TAX_CAT );
						echo '<option value="' . esc_attr( $tm_slug ) . '"' . selected( $tm_v( 'cat' ), $tm_slug, false ) . '>' . esc_html( $tm_term ? $tm_term->name : ucwords( str_replace( '-', ' ', $tm_slug ) ) ) . '</option>';
					}
					?>
				</select></label>
			</div>
			<div class="row">
				<label class="f" style="flex:0 1 140px">PLZ<input class="in" name="plz" inputmode="numeric" maxlength="5" value="<?php echo esc_attr( $tm_v( 'plz' ) ); ?>"></label>
				<label class="f">Ort *<input class="in" name="place" required value="<?php echo esc_attr( $tm_v( 'place' ) ); ?>"></label>
			</div>
			<div class="row">
				<label class="f">Telefon<input class="in" type="tel" name="tel" value="<?php echo esc_attr( $tm_v( 'tel' ) ); ?>"></label>
				<label class="f">Website<input class="in" type="url" name="website" placeholder="https://" value="<?php echo esc_attr( $tm_v( 'website' ) ); ?>"></label>
			</div>
			<label class="f">Schlagworte<input class="in" name="tags" placeholder="z. B. Taxameter, Eichung, Hybrid" value="<?php echo esc_attr( $tm_v( 'tags' ) ); ?>"><small>Durch Komma getrennt, höchstens fünf.</small></label>
			<label class="f">Über uns *<textarea class="in" name="about" rows="6" required minlength="30"><?php echo esc_textarea( $tm_v( 'about' ) ); ?></textarea></label>
			<label class="f">Leistungen und Preise<textarea class="in" name="services" rows="5" placeholder="Taxameter-Eichung – ab 89 €&#10;Dachzeichen-Montage – ab 45 €"><?php echo esc_textarea( $tm_v( 'services' ) ); ?></textarea><small>Eine Leistung je Zeile, Preis nach einem Gedankenstrich.</small></label>
			<label class="f">Öffnungszeiten<textarea class="in" name="hours" rows="4" placeholder="Mo–Fr: 8–18 Uhr&#10;Sa: 9–13 Uhr"><?php echo esc_textarea( $tm_v( 'hours' ) ); ?></textarea><small>Eine Zeile je Tag oder Zeitraum.</small></label>
			<div class="f">Logo oder Foto
				<?php if ( $tm_f && has_post_thumbnail( $tm_f ) ) : ?>
					<span class="row" style="align-items:center"><span class="thumb none"><?php echo get_the_post_thumbnail( $tm_f, 'thumbnail', array( 'alt' => '' ) ); ?></span><label class="chk none"><input type="checkbox" name="remove_photo" value="1">Bild entfernen</label></span>
				<?php endif; ?>
				<input class="in" type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding-top:9px"><small>JPG, PNG oder WebP, bis 8 MB.</small>
			</div>
			<label class="chk"><input type="checkbox" name="ok" value="1" required>Ich bin berechtigt, für diese Firma zu sprechen, und die Angaben sind richtig.</label>
			<button class="btn pri" style="align-self:flex-start"><?php echo $tm_f ? 'Änderungen zur Prüfung senden' : 'Profil zur Prüfung senden'; ?></button>
		</form>
	</div>
	<aside class="side">
		<div class="box">
			<h2 style="font-size:17px">So funktioniert es</h2>
			<p class="sec mt8" style="font-size:14.5px">Ihr Profil erscheint im <a href="<?php echo esc_url( tm_url( 'dienstl' ) ); ?>">Dienstleister-Verzeichnis</a> und bei passenden Anzeigen. Kunden können Ihnen über Taximarkt schreiben und Sie bewerten.</p>
			<p class="sec mt8" style="font-size:14.5px">Premium-Platzierung und Werbeflächen: <a href="<?php echo esc_url( tm_url( 'werben' ) ); ?>">Werben auf Taximarkt</a>.</p>
		</div>
	</aside>
</div>
