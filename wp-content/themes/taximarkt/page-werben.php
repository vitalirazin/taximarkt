<?php
/**
 * /werben/ – Werbeformate mit Preisen (Customizer → Taximarkt → Preise), Anfrageformular und FAQ.
 *
 * Preisangaben (PAngV): Die Top-Anzeige können auch Privatpersonen buchen, ihr Preis steht daher
 * brutto (inkl. 19 % USt.). Alle übrigen Formate richten sich nur an Unternehmer (§ 14 BGB) und
 * stehen netto; im Anfrageformular bestätigt man dafür, als Unternehmer zu buchen (Prüfung in inc/legal.php).
 */
get_header();
the_post();
$tm_formats = tm_werbe_formats();
$tm_b2c     = tm_werbe_b2c_keys();
$tm_stats   = array_filter( array(
	wp_count_posts( TM_PT )->publish ? array( number_format_i18n( wp_count_posts( TM_PT )->publish ), 'aktive Anzeigen' ) : null,
	array( number_format_i18n( count_users()['total_users'] ), 'registrierte Mitglieder' ),
) );
$tm_td = 'padding:10px;border-bottom:1px solid var(--line)';
?>
<div class="wrap" style="padding-top:20px">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<div class="page-h"><div><h1><?php the_title(); ?></h1><p>Erreichen Sie Taxiunternehmen, Selbstständige und Fahrer dort, wo sie kaufen, verkaufen und Personal suchen.</p></div><a class="btn pri" href="#anfrage">Angebot anfragen</a></div>
	<?php echo tm_notices(); // phpcs:ignore ?>
	<?php if ( $tm_stats ) : ?>
		<div class="row mt32">
			<?php foreach ( $tm_stats as $tm_s ) : ?><div class="box"><p class="nums" style="font-size:34px;font-weight:600;line-height:1.1"><?php echo esc_html( $tm_s[0] ); ?></p><p class="sec"><?php echo esc_html( $tm_s[1] ); ?></p></div><?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if ( trim( get_the_content() ) ) : ?><div class="prose mt32" style="max-width:820px"><?php the_content(); ?></div><?php endif; ?>

	<section class="mt48" aria-labelledby="fmt-h">
		<h2 id="fmt-h">Werbeformate und Preise</h2>
		<?php $tm_hint = tm_price_text( 'hinweis' ); if ( $tm_hint ) : ?><p class="price-hint mt16"><?php echo esc_html( $tm_hint ); ?></p><?php endif; ?>
		<div style="overflow-x:auto" class="mt16">
			<table class="prose ptable" style="width:100%;border-collapse:collapse;font-size:15px">
				<thead><tr><th style="text-align:left;padding:10px;border-bottom:2px solid var(--ink)">Format</th><th class="c-pl" style="text-align:left;padding:10px;border-bottom:2px solid var(--ink)">Platzierung</th><th class="c-gf" style="text-align:left;padding:10px;border-bottom:2px solid var(--ink)">Geeignet für</th><th style="text-align:right;padding:10px;border-bottom:2px solid var(--ink)">Preis</th></tr></thead>
				<tbody>
					<?php
					$tm_head = false;
					foreach ( $tm_formats as $tm_k => $tm_f ) :
						$tm_is_b2c = in_array( $tm_k, $tm_b2c, true );
						$tm_vat    = $tm_is_b2c ? ' inkl. 19 % USt.' : '';
						if ( ! $tm_is_b2c && ! $tm_head ) :
							$tm_head = true;
							?>
							<tr><th colspan="4" class="pgroup">Nur für Unternehmer im Sinne von § 14 BGB · Preise netto zzgl. 19 % USt.</th></tr>
						<?php endif; ?>
						<tr>
							<td style="<?php echo esc_attr( $tm_td ); ?>;font-weight:600"><?php echo esc_html( $tm_f[0] ); ?><small class="pl-m"><?php echo esc_html( $tm_f[1] ); ?></small><?php if ( $tm_is_b2c ) : ?><small class="pfor">Auch für Privatpersonen · <a href="<?php echo esc_url( home_url( '/widerrufsbelehrung/' ) ); ?>">Widerrufsrecht</a></small><?php endif; ?></td>
							<td style="<?php echo esc_attr( $tm_td ); ?>" class="c-pl"><?php echo esc_html( $tm_f[1] ); ?></td>
							<td style="<?php echo esc_attr( $tm_td ); ?>" class="sec c-gf"><?php echo esc_html( $tm_f[2] ); ?></td>
							<td style="<?php echo esc_attr( $tm_td ); ?>;text-align:right" class="nums pcell"><b><?php echo tm_price_nobreak( tm_price( $tm_k ) ); // phpcs:ignore ?></b><?php if ( $tm_vat ) : ?><small><?php echo esc_html( trim( $tm_vat ) ); ?></small><?php endif; ?><?php $tm_reg = tm_price_regular( $tm_k ); if ( $tm_reg ) : ?><small>ab 01.07.2027: <?php echo tm_price_nobreak( $tm_reg . $tm_vat ); // phpcs:ignore ?></small><?php endif; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php $tm_rab = tm_price_text( 'rabatt' ); if ( $tm_rab ) : ?><p class="sec mt8" style="font-size:14px"><?php echo esc_html( $tm_rab ); ?></p><?php endif; ?>
		<p class="muted mt8" style="font-size:12.5px">Top-Anzeige: Endpreis inkl. 19 % USt., buchbar für alle. Alle anderen Formate nur für Unternehmer im Sinne von § 14 BGB, Preise netto zzgl. 19 % USt. Werbung wird als „Werbung“ bzw. „Premium“ gekennzeichnet.</p>
	</section>

	<section id="anfrage" class="cols mt48">
		<div class="main">
			<h2 style="font-size:26px">Angebot anfragen</h2>
			<form method="post" class="box stack mt16" style="gap:16px" data-werben-form>
				<input type="hidden" name="tm_action" value="form_werben"><?php echo tm_guest_fields(); // phpcs:ignore ?>
				<div class="row">
					<label class="f">Werbeform<select class="in" name="werbeform" data-werbeform>
						<?php foreach ( $tm_formats as $tm_k => $tm_f ) : ?><option value="<?php echo esc_attr( $tm_f[0] ); ?>" data-b2b="<?php echo in_array( $tm_k, $tm_b2c, true ) ? '0' : '1'; ?>"><?php echo esc_html( $tm_f[0] ); ?></option><?php endforeach; ?>
						<option value="Noch offen – bitte beraten" data-b2b="1">Noch offen – bitte beraten</option>
					</select></label>
					<label class="f">Ansprechpartner/in *<input class="in" name="name" required autocomplete="name"></label>
				</div>
				<div class="row">
					<label class="f">E-Mail-Adresse *<input class="in" type="email" name="email" required autocomplete="email"></label>
					<label class="f" data-firma><span>Firmenname<span data-req> *</span></span><input class="in" name="firma" required autocomplete="organization"></label>
				</div>
				<label class="f">Nachricht<textarea class="in" name="text" rows="5" maxlength="3000" placeholder="Zeitraum, Zielgruppe, Region …"></textarea></label>
				<label class="chk" style="font-size:13.5px" data-unternehmer><input type="checkbox" name="unternehmer" value="1" required>Ich buche als Unternehmer im Sinne von § 14 BGB (gewerblich oder selbstständig beruflich). *</label>
				<label class="chk" style="font-size:13.5px"><input type="checkbox" required>Ich habe die <a href="<?php echo esc_url( tm_url( 'datenschutz' ) ); ?>">Datenschutzerklärung</a> gelesen.</label>
				<p class="muted" style="font-size:12.5px;margin:0">Banner, Premium-Einträge, Sponsoring, Newsletter und Ratgeber-Beiträge buchen nur Unternehmer. Die Top-Anzeige können Sie auch privat buchen.</p>
				<button class="btn pri" style="align-self:flex-start">Anfrage senden</button>
			</form>
		</div>
		<aside class="side">
			<div class="faq">
				<?php
				$tm_faq = array(
					'Wie schnell ist meine Werbung online?' => 'Nach Freigabe des Motivs meist innerhalb eines Werktags.',
					'Welche Dateiformate brauchen Sie?' => 'JPG, PNG oder WebP in der jeweiligen Größe, für hochauflösende Bildschirme gern in doppelter Größe.',
					'Gibt es Mindestlaufzeiten?' => 'Banner und Premium-Einträge buchen Sie monatsweise, Top-Anzeigen für 30 Tage.',
					'Wer kann buchen?' => 'Die Top-Anzeige kann jeder buchen, der Preis ist ein Endpreis inkl. 19 % USt. Alle anderen Formate richten sich ausschließlich an Unternehmer im Sinne von § 14 BGB.',
					'Kann ich eine Buchung widerrufen?' => 'Wenn Sie die Top-Anzeige als Verbraucher buchen, haben Sie ein 14-tägiges Widerrufsrecht – Einzelheiten und Muster-Formular in der Widerrufsbelehrung. Für Unternehmer gilt kein gesetzliches Widerrufsrecht.',
					'Wird Werbung gekennzeichnet?' => 'Ja. Banner tragen den Hinweis „Werbung“, bezahlte Einträge den Hinweis „Premium“ bzw. „Top“.',
				);
				foreach ( $tm_faq as $tm_q => $tm_a ) :
					?>
					<details><summary><?php echo esc_html( $tm_q ); ?></summary><p class="sec mt8"><?php echo esc_html( $tm_a ); ?></p></details>
				<?php endforeach; ?>
			</div>
		</aside>
	</section>
</div>
<?php
get_footer();
