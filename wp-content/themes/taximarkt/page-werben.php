<?php
/**
 * /werben/ – Werbeformate mit Preisen (Customizer → Taximarkt → Preise), Anfrageformular und FAQ.
 */
get_header();
the_post();
$tm_formats = array(
	array( 'top', 'Top-Anzeige', '30 Tage oben in Liste und Kategorie, auf der Startseite', 'Fahrzeuge, Betriebe, Jobs' ),
	array( 'premium', 'Premium-Eintrag Dienstleister', 'Ganz oben im Verzeichnis, Startseite „Dienstleister“', 'Werkstätten, Kanzleien, Versicherungen' ),
	array( 'leaderboard', 'Leaderboard 970 × 90', 'Oben auf Start- und Listenseiten', 'Reichweite' ),
	array( 'billboard', 'Billboard 970 × 250', 'Startseite, zwischen den Abschnitten', 'Markenauftritt' ),
	array( 'rectangle', 'Medium Rectangle 300 × 250', 'In der Anzeigenliste und Seitenleiste', 'Gezielt nach Kategorie' ),
	array( 'sky', 'Skyscraper 300 × 600', 'Seitenleiste der Anzeigen', 'Desktop' ),
	array( 'artikel', 'Artikel-Banner 728 × 90', 'In News-Artikeln', 'Fachpublikum' ),
	array( 'katspons', 'Kategorie-Sponsoring', 'Ihr Logo in einer Kategorie, z. B. Werkstatt', 'Exklusiv je Kategorie' ),
	array( 'nlspons', 'Newsletter-Sponsor', 'Präsentiert-von im Taxi-Briefing', 'Wöchentlich' ),
	array( 'ratgeber', 'Ratgeber-Beitrag', 'Gekennzeichneter Fachbeitrag mit Link', 'Dauerhaft' ),
);
$tm_stats = array_filter( array(
	wp_count_posts( TM_PT )->publish ? array( number_format_i18n( wp_count_posts( TM_PT )->publish ), 'aktive Anzeigen' ) : null,
	array( number_format_i18n( count_users()['total_users'] ), 'registrierte Mitglieder' ),
) );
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
					<?php foreach ( $tm_formats as $tm_f ) : ?>
						<tr><td style="padding:10px;border-bottom:1px solid var(--line);font-weight:600"><?php echo esc_html( $tm_f[1] ); ?><small class="pl-m"><?php echo esc_html( $tm_f[2] ); ?></small></td><td style="padding:10px;border-bottom:1px solid var(--line)" class="c-pl"><?php echo esc_html( $tm_f[2] ); ?></td><td style="padding:10px;border-bottom:1px solid var(--line)" class="sec c-gf"><?php echo esc_html( $tm_f[3] ); ?></td><td style="padding:10px;border-bottom:1px solid var(--line);text-align:right" class="nums pcell"><b><?php echo tm_price_nobreak( tm_price( $tm_f[0] ) ); // phpcs:ignore ?></b><?php $tm_reg = tm_price_regular( $tm_f[0] ); if ( $tm_reg ) : ?><small><?php echo esc_html( tm_price_text( 'spaeter' ) ); ?> <?php echo tm_price_nobreak( $tm_reg ); // phpcs:ignore ?></small><?php endif; ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php $tm_rab = tm_price_text( 'rabatt' ); if ( $tm_rab ) : ?><p class="sec mt8" style="font-size:14px"><?php echo esc_html( $tm_rab ); ?></p><?php endif; ?>
		<p class="muted mt8" style="font-size:12.5px">Preise netto zzgl. 19 % USt. Werbung wird als „Werbung“ bzw. „Premium“ gekennzeichnet.</p>
	</section>

	<section id="anfrage" class="cols mt48">
		<div class="main">
			<h2 style="font-size:26px">Angebot anfragen</h2>
			<form method="post" class="box stack mt16" style="gap:16px">
				<input type="hidden" name="tm_action" value="form_werben"><?php echo tm_guest_fields(); // phpcs:ignore ?>
				<div class="row">
					<label class="f">Firma *<input class="in" name="firma" required autocomplete="organization"></label>
					<label class="f">Ansprechpartner/in *<input class="in" name="name" required autocomplete="name"></label>
				</div>
				<div class="row">
					<label class="f">E-Mail-Adresse *<input class="in" type="email" name="email" required autocomplete="email"></label>
					<label class="f">Werbeform<select class="in" name="werbeform"><?php foreach ( $tm_formats as $tm_f ) : ?><option><?php echo esc_html( $tm_f[1] ); ?></option><?php endforeach; ?><option>Noch offen – bitte beraten</option></select></label>
				</div>
				<label class="f">Nachricht<textarea class="in" name="text" rows="5" maxlength="3000" placeholder="Zeitraum, Zielgruppe, Region …"></textarea></label>
				<label class="chk" style="font-size:13.5px"><input type="checkbox" required>Ich habe die <a href="<?php echo esc_url( tm_url( 'datenschutz' ) ); ?>">Datenschutzerklärung</a> gelesen.</label>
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
