<?php
/**
 * /anzeige-aufgeben/ – neue Anzeige oder ?bearbeiten=ID.
 */
get_header();
?>
<div class="wrap" style="padding-top:32px;max-width:960px">
<?php
if ( ! is_user_logged_in() ) :
	?>
	<div class="page-h" style="margin-top:0"><div><h1 style="font-size:34px">Anzeige aufgeben</h1><p>Kostenlos für Fahrzeuge, Betriebsanteile, Jobs, Dienstleistungen und Teile. Bitte melden Sie sich dafür an.</p></div></div>
	<div class="row mt24">
		<a class="btn pri none" href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( tm_url( 'aufgeben' ) ), tm_url( 'konto' ) ) ); ?>">Anmelden</a>
		<a class="btn none" href="<?php echo esc_url( tm_url( 'konto' ) . '#registrieren' ); ?>">Konto anlegen</a>
	</div>
	<?php
	get_footer();
	return;
endif;

$tm_uid   = get_current_user_id();
$tm_id    = isset( $_GET['bearbeiten'] ) ? absint( $_GET['bearbeiten'] ) : 0; // phpcs:ignore
$tm_state = tm_form_state();
$tm_d     = $tm_state['data'];

if ( $tm_id && ( TM_PT !== get_post_type( $tm_id ) || ! tm_user_owns( $tm_id ) ) ) {
	echo '<p class="note bad">Diese Anzeige können Sie nicht bearbeiten.</p>';
	get_footer();
	return;
}
if ( ! $tm_id && ! current_user_can( 'edit_others_posts' ) && tm_user_listing_count( $tm_uid ) >= TM_MAX_ADS ) {
	echo '<div class="page-h" style="margin-top:0"><div><h1 style="font-size:34px">Anzeige aufgeben</h1></div></div><p class="note bad mt24">Sie haben bereits ' . (int) TM_MAX_ADS . ' Anzeigen. Bitte beenden oder löschen Sie zuerst eine Anzeige in <a href="' . esc_url( tm_url( 'konto' ) ) . '">Mein Konto</a>.</p>';
	get_footer();
	return;
}

$tm_u = wp_get_current_user();
/** Wert für ein Feld: zuerst Formulardaten nach Fehler, dann gespeicherter Wert, dann Vorgabe. */
$tm_v = function ( $k, $default = '' ) use ( $tm_id, $tm_d ) {
	if ( isset( $tm_d[ $k ] ) && ! is_array( $tm_d[ $k ] ) ) {
		return (string) $tm_d[ $k ];
	}
	if ( ! $tm_id ) {
		return (string) $default;
	}
	switch ( $k ) {
		case 'title':
			return get_the_title( $tm_id );
		case 'desc':
			return get_post_field( 'post_content', $tm_id );
		case 'cat':
			$t = get_the_terms( $tm_id, TM_TAX_CAT );
			return $t && ! is_wp_error( $t ) ? (string) $t[0]->term_id : '';
		case 'loc':
			$t = get_the_terms( $tm_id, TM_TAX_LOC );
			return $t && ! is_wp_error( $t ) ? (string) $t[0]->term_id : '';
	}
	$name = 0 === strpos( $k, 'f_' ) ? substr( $k, 2 ) : $k;
	return (string) tm_get( $tm_id, $name, $default );
};

// Kategorie-ID → Typ, damit das Formular die passenden Zusatzfelder zeigt.
$tm_typs  = array();
$tm_terms = get_terms( array( 'taxonomy' => TM_TAX_CAT, 'hide_empty' => false ) );
if ( ! is_wp_error( $tm_terms ) ) {
	$tm_by_id = array();
	foreach ( $tm_terms as $tm_t ) {
		$tm_by_id[ $tm_t->term_id ] = $tm_t;
	}
	foreach ( $tm_terms as $tm_t ) {
		$tm_top = $tm_t;
		while ( $tm_top->parent && isset( $tm_by_id[ $tm_top->parent ] ) ) {
			$tm_top = $tm_by_id[ $tm_top->parent ];
		}
		// PKW (kein Taxi): Fahrzeugfelder ohne Taxi-Ausstattung.
		$tm_typs[ $tm_t->term_id ] = 'pkw' === $tm_top->slug ? 'pkw' : tm_cat_meta( $tm_top->slug )['typ'];
	}
}

$tm_field = function ( $name, $label, $attrs = '', $hint = '' ) use ( $tm_v ) {
	return '<label class="f">' . esc_html( $label ) . '<input class="in" name="f_' . esc_attr( $name ) . '" value="' . esc_attr( $tm_v( 'f_' . $name ) ) . '" ' . $attrs . '>' . ( $hint ? '<small>' . esc_html( $hint ) . '</small>' : '' ) . '</label>';
};
$tm_imgs   = $tm_id ? tm_listing_images( $tm_id ) : array();
$tm_status = $tm_id ? get_post_status( $tm_id ) : '';
?>
	<div class="page-h" style="margin-top:0">
		<div>
			<h1 style="font-size:34px"><?php echo $tm_id ? 'Anzeige bearbeiten' : 'Anzeige aufgeben'; ?></h1>
			<p><?php echo $tm_id ? 'Nach dem Speichern wird die Anzeige automatisch erneut geprüft. Ist alles in Ordnung, ist sie sofort online.' : 'Jede Anzeige wird beim Absenden automatisch geprüft und ist meist sofort online. Laufzeit ' . (int) TM_DAYS . ' Tage, verlängerbar.'; ?></p>
		</div>
	</div>
	<ol class="steps" aria-label="Ablauf">
		<li><i>1</i>Kategorie</li><li><i>2</i>Angaben</li><li><i>3</i>Bilder</li><li><i>4</i>Prüfung &amp; online</li>
	</ol>
	<?php echo tm_notices(); // phpcs:ignore ?>
	<?php if ( $tm_state['errors'] ) : ?>
		<ul class="note bad mt16" role="alert" style="padding-left:34px"><?php foreach ( $tm_state['errors'] as $tm_e ) : ?><li><?php echo esc_html( $tm_e ); ?></li><?php endforeach; ?></ul>
	<?php endif; ?>
	<?php
	$tm_mod = $tm_id ? get_post_meta( $tm_id, '_tm_mod', true ) : '';
	$tm_mod = is_array( $tm_mod ) ? $tm_mod : array();
	if ( 'draft' === $tm_status && $tm_mod && 'gelb' === $tm_mod['ampel'] && function_exists( 'tm_mod_suggestion' ) ) :
		$tm_sug = tm_mod_suggestion( $tm_id );
		?>
		<div class="note warn mt16" role="alert">
			<strong>Noch nicht online – bitte kurz anpassen.</strong>
			<?php if ( $tm_mod['treffer'] ) : ?>
				Diese Formulierungen haben wir gefunden:
				<ul><?php foreach ( $tm_mod['treffer'] as $tm_h ) : ?><li><mark><?php echo esc_html( $tm_h['stelle'] ); ?></mark> (<?php echo esc_html( $tm_h['feld'] ); ?>)</li><?php endforeach; ?></ul>
				Eine Taxigenehmigung kann nicht einzeln verkauft werden. Sie geht nur mit dem Unternehmen oder einem wesentlichen Unternehmensteil über und braucht die Zustimmung der Genehmigungsbehörde (§ 2 Abs. 3 PBefG).<br>
				Vorschlag – Titel: <b><?php echo esc_html( $tm_sug['titel'] ); ?></b>. Text: <?php echo esc_html( $tm_sug['text'] ); ?>
			<?php endif; ?>
			<?php if ( ! empty( $tm_mod['bilder'] ) ) : ?>
				<p class="mt8">Bitte bestätigen Sie unter „3. Bilder“, dass Ihre Bilder keine Angebote zum Verkauf einer Konzession enthalten.</p>
			<?php endif; ?>
			<p class="mt8">Nach dem Speichern prüfen wir sofort neu. Passt alles, ist die Anzeige direkt online.</p>
		</div>
	<?php elseif ( 'draft' === $tm_status && tm_get( $tm_id, 'reject' ) ) : ?>
		<p class="note bad mt16"><?php echo esc_html( tm_get( $tm_id, 'reject' ) ); ?></p>
	<?php endif; ?>

	<?php
	$tm_risk = function_exists( 'tm_mod_lines' ) ? tm_mod_lines( 'risk' ) : array();
	$tm_mjs  = array(
		'risk' => $tm_risk,
		'sug'  => function_exists( 'tm_mod_hint_text' ) ? array( 'titel' => 'Taxibetrieb zur Übernahme', 'titelG' => 'Suche Taxibetrieb zur Übernahme', 'text' => tm_mod_hint_text( false ), 'textG' => tm_mod_hint_text( true ) ) : null,
	);
	?>
	<form method="post" enctype="multipart/form-data" class="stack mt24" data-listing-form data-mod="<?php echo esc_attr( wp_json_encode( $tm_mjs ) ); ?>">
		<input type="hidden" name="tm_action" value="listing_save"><?php echo tm_nonce_field( 'listing_save' ); // phpcs:ignore ?>
		<?php if ( $tm_id ) : ?><input type="hidden" name="listing_id" value="<?php echo (int) $tm_id; ?>"><?php endif; ?>

		<section class="box stack">
			<h2 style="font-size:20px">1. Kategorie</h2>
			<label class="f">Kategorie *<select class="in" name="cat" required data-typ-select data-typs="<?php echo esc_attr( wp_json_encode( $tm_typs ) ); ?>"><?php echo tm_cat_options( $tm_v( 'cat' ), 'id', 'Bitte wählen' ); // phpcs:ignore ?></select></label>
			<?php echo tm_genehm_note_html( ' data-genehm-note data-cats="' . esc_attr( wp_json_encode( tm_genehm_cat_ids() ) ) . '" hidden' ); // phpcs:ignore ?>
		</section>

		<section class="box stack">
			<h2 style="font-size:20px">2. Angaben</h2>
			<label class="f">Titel *<input class="in" name="title" required minlength="10" maxlength="120" value="<?php echo esc_attr( $tm_v( 'title' ) ); ?>" placeholder="z. B. Mercedes E 220 d Taxi, Taxameter, HU neu"><small>Mindestens 10 Zeichen. Keine Telefonnummern im Titel.</small></label>
			<label class="f">Beschreibung *<textarea class="in" name="desc" rows="8" required minlength="30"><?php echo esc_textarea( $tm_v( 'desc' ) ); ?></textarea></label>
			<div class="note warn" data-mod-hint hidden aria-live="polite"></div>

			<div class="row">
				<label class="f">Preis (€)<input class="in" name="price" inputmode="decimal" value="<?php echo esc_attr( $tm_v( 'price' ) ); ?>" placeholder="leer = auf Anfrage"></label>
				<label class="f">Preisart<select class="in" name="price_type">
					<?php foreach ( tm_price_types() as $tm_k => $tm_l ) : ?><option value="<?php echo esc_attr( $tm_k ); ?>"<?php selected( $tm_v( 'price_type', 'fixed' ), $tm_k ); ?>><?php echo esc_html( $tm_l ); ?></option><?php endforeach; ?>
				</select></label>
			</div>

			<div class="stack" data-typ-fields="fahrzeug pkw">
				<div class="row">
					<?php echo $tm_field( 'ez', 'Erstzulassung', 'placeholder="MM/JJJJ"' ); // phpcs:ignore ?>
					<?php echo $tm_field( 'km', 'Kilometerstand', 'inputmode="numeric"' ); // phpcs:ignore ?>
				</div>
				<div class="row">
					<label class="f">Antrieb<select class="in" name="f_antrieb"><option value="">–</option><?php foreach ( array( 'Hybrid', 'Elektro', 'Diesel', 'Benzin', 'Erdgas' ) as $tm_x ) : ?><option<?php selected( $tm_v( 'f_antrieb' ), $tm_x ); ?>><?php echo esc_html( $tm_x ); ?></option><?php endforeach; ?></select></label>
					<label class="f">Getriebe<select class="in" name="f_getriebe"><option value="">–</option><?php foreach ( array( 'Automatik', 'Schaltgetriebe' ) as $tm_x ) : ?><option<?php selected( $tm_v( 'f_getriebe' ), $tm_x ); ?>><?php echo esc_html( $tm_x ); ?></option><?php endforeach; ?></select></label>
				</div>
				<div class="row">
					<?php echo $tm_field( 'leistung', 'Leistung', 'placeholder="z. B. 143 kW (194 PS)"' ); // phpcs:ignore ?>
					<?php echo $tm_field( 'sitze', 'Sitzplätze', 'inputmode="numeric"' ); // phpcs:ignore ?>
				</div>
				<div class="row">
					<?php echo $tm_field( 'farbe', 'Farbe', 'placeholder="z. B. Hellelfenbein RAL 1015"' ); // phpcs:ignore ?>
					<?php echo $tm_field( 'hu', 'HU bis', 'placeholder="MM/JJJJ"' ); // phpcs:ignore ?>
				</div>
				<div class="stack" data-typ-fields="fahrzeug"><label class="f">Taxi-Ausstattung<textarea class="in" name="f_equip" rows="4" placeholder="Taxameter&#10;Dachzeichen&#10;Funk / Vermittlungs-App"><?php echo esc_textarea( $tm_v( 'f_equip' ) ); ?></textarea><small>Eine Ausstattung je Zeile.</small></label></div>
			</div>

			<div class="stack" data-typ-fields="gesuch">
				<div class="row">
					<label class="f">Antrieb<select class="in" name="f_antrieb" disabled><option value="">egal</option><?php foreach ( array( 'Hybrid', 'Elektro', 'Diesel', 'Benzin', 'Erdgas' ) as $tm_x ) : ?><option<?php selected( $tm_v( 'f_antrieb' ), $tm_x ); ?>><?php echo esc_html( $tm_x ); ?></option><?php endforeach; ?></select></label>
					<?php echo $tm_field( 'sitze', 'Sitzplätze (mind.)', 'inputmode="numeric" disabled' ); // phpcs:ignore ?>
				</div>
				<?php echo $tm_field( 'genehm', 'Gesuchte Genehmigung', 'placeholder="z. B. Taxibetrieb mit Genehmigung in Berlin" disabled' ); // phpcs:ignore ?>
			</div>

			<div class="stack" data-typ-fields="betrieb">
				<div class="row">
					<?php echo $tm_field( 'genehm', 'Genehmigungen', 'placeholder="z. B. 2 Taxigenehmigungen" disabled' ); // phpcs:ignore ?>
					<?php echo $tm_field( 'fahrzeuge', 'Fahrzeuge', 'placeholder="z. B. 2 Fahrzeuge inklusive" disabled' ); // phpcs:ignore ?>
				</div>
				<?php echo $tm_field( 'behoerde', 'Genehmigungsbehörde', 'placeholder="z. B. LABO Berlin" disabled', 'Eine Übertragung braucht die Zustimmung der Genehmigungsbehörde (§ 2 Abs. 3 PBefG).' ); // phpcs:ignore ?>
			</div>

			<div class="stack" data-typ-fields="job jobgesuch">
				<div class="row">
					<?php echo $tm_field( 'arbeitszeit', 'Arbeitszeit', 'placeholder="Vollzeit, Teilzeit, Minijob" disabled' ); // phpcs:ignore ?>
					<?php echo $tm_field( 'schicht', 'Schicht', 'placeholder="Tag, Nacht, Wochenende" disabled' ); // phpcs:ignore ?>
				</div>
			</div>
			<div class="stack" data-typ-fields="job">
				<?php echo $tm_field( 'lohn', 'Vergütung', 'placeholder="z. B. 15 € / Std. + Umsatzbeteiligung" disabled' ); // phpcs:ignore ?>
				<label class="f">Voraussetzungen<textarea class="in" name="f_vorauss" rows="4" placeholder="Personenbeförderungsschein (P-Schein)&#10;Ortskenntnis" disabled><?php echo esc_textarea( $tm_v( 'f_vorauss' ) ); ?></textarea><small>Eine je Zeile.</small></label>
			</div>
		</section>

		<section class="box stack">
			<h2 style="font-size:20px">3. Bilder</h2>
			<?php if ( $tm_imgs ) : ?>
				<ul class="ups">
					<?php foreach ( $tm_imgs as $tm_i => $tm_img ) : ?>
						<li><?php echo wp_get_attachment_image( $tm_img, 'tm-card', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
							<span class="ctl">
								<label><input type="radio" name="main_img" value="<?php echo (int) $tm_img; ?>"<?php checked( 0 === $tm_i ); ?>>Titelbild</label>
								<label><input type="checkbox" name="remove_img[]" value="<?php echo (int) $tm_img; ?>">Löschen</label>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<label class="drop">
				<?php echo tm_icon( 'upload', 24 ); // phpcs:ignore ?>
				<b>Bilder auswählen</b>
				<small class="muted">Bis zu <?php echo (int) TM_MAX_IMGS; ?> Bilder, JPG, PNG oder WebP, je bis 8 MB. Das erste Bild wird das Titelbild.</small>
				<input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-img-preview="#tm-preview">
			</label>
			<ul class="ups" id="tm-preview" aria-live="polite"></ul>
			<label class="chk" data-mod-imgok><input type="checkbox" name="img_ok" value="1"<?php checked( ! empty( $tm_d['img_ok'] ) || ( $tm_id && get_post_meta( $tm_id, '_tm_img_ok', true ) ) ); ?>><span>Meine Bilder enthalten keine Angebote zum Verkauf einer Konzession. <small class="muted">Nötig bei Anzeigen zu Betrieben, Betriebsanteilen und Genehmigungen mit Bildern.</small></span></label>
		</section>

		<section class="box stack">
			<h2 style="font-size:20px">4. Ort und Kontakt</h2>
			<div class="row">
				<label class="f">Ort<select class="in" name="loc"><?php echo tm_loc_options( $tm_v( 'loc' ), 'id', 'Ort wählen' ); // phpcs:ignore ?></select></label>
				<label class="f" style="flex:0 1 140px">PLZ<input class="in" name="zipcode" inputmode="numeric" maxlength="5" value="<?php echo esc_attr( $tm_v( 'zipcode', get_user_meta( $tm_uid, tm_meta_key( 'u_zipcode' ), true ) ) ); ?>"></label>
			</div>
			<label class="f">Ort / Stadtteil (falls nicht in der Liste)<input class="in" name="address" value="<?php echo esc_attr( $tm_v( 'address' ) ); ?>"></label>
			<label class="f">Telefon<input class="in" type="tel" name="phone" value="<?php echo esc_attr( $tm_v( 'phone', get_user_meta( $tm_uid, tm_meta_key( 'u_phone' ), true ) ) ); ?>"><small>Wird erst nach Klick angezeigt, damit Bots die Nummer nicht sammeln.</small></label>
			<fieldset class="stack" style="border:0;padding:0;margin:0">
				<legend class="f" style="margin-bottom:6px">Anbieter</legend>
				<div class="pick">
					<?php $tm_sel = $tm_v( 'seller', get_user_meta( $tm_uid, tm_meta_key( 'u_commercial' ), true ) ? 'gewerblich' : 'privat' ); ?>
					<label><input type="radio" name="seller" value="privat"<?php checked( 'gewerblich' !== $tm_sel ); ?>><b>Privat</b><small>Privatverkauf</small></label>
					<label><input type="radio" name="seller" value="gewerblich"<?php checked( 'gewerblich' === $tm_sel ); ?>><b>Gewerblich</b><small>Unternehmen, Händler</small></label>
				</div>
			</fieldset>
			<label class="f">Angezeigter Name<input class="in" name="seller_name" value="<?php echo esc_attr( $tm_v( 'seller_name', get_user_meta( $tm_uid, tm_meta_key( 'u_company' ), true ) ? get_user_meta( $tm_uid, tm_meta_key( 'u_company' ), true ) : $tm_u->display_name ) ); ?>"></label>
		</section>

		<section class="box stack">
			<h2 style="font-size:20px">5. Paket</h2>
			<div class="pick">
				<?php $tm_pack = $tm_v( 'pack', tm_get( $tm_id, 'top_wish' ) ? 'top' : 'basis' ); ?>
				<label><input type="radio" name="pack" value="basis"<?php checked( 'top' !== $tm_pack ); ?>><b>Basis – kostenlos</b><small><?php echo (int) TM_DAYS; ?> Tage online, bis <?php echo (int) TM_MAX_IMGS; ?> Bilder</small></label>
				<label><input type="radio" name="pack" value="top"<?php checked( 'top' === $tm_pack ); ?>><b>Top-Anzeige anfragen</b><small>Oben in der Liste und auf der Startseite<?php echo tm_price( 'top' ) ? ' · ' . esc_html( tm_price( 'top' ) ) : ''; ?> inkl. 19 % USt. Wir melden uns mit einem Angebot. Verbraucher haben ein <a href="<?php echo esc_url( home_url( '/widerrufsbelehrung/' ) ); ?>" target="_blank" rel="noopener">Widerrufsrecht</a>.</small></label>
			</div>
		</section>

		<?php if ( ! $tm_id ) : ?>
			<label class="chk"><input type="checkbox" name="agb" value="1" required<?php checked( ! empty( $tm_d['agb'] ) ); ?>><span>Ich akzeptiere die <a href="<?php echo esc_url( tm_url( 'nutzung' ) ); ?>" target="_blank">Nutzungsbedingungen</a>. Ich biete nur an, was ich anbieten darf (bei Betriebsanteilen: Zustimmung der Genehmigungsbehörde).</span></label>
		<?php endif; ?>
		<div class="row">
			<button class="btn pri none"><?php echo $tm_id ? 'Änderungen speichern' : 'Anzeige absenden'; ?></button>
			<a class="btn none" href="<?php echo esc_url( tm_url( 'konto' ) ); ?>">Abbrechen</a>
		</div>
	</form>
</div>
<?php
get_footer();
