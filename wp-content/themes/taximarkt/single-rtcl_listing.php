<?php
/**
 * Einzelne Anzeige: Galerie, Eckdaten, Beschreibung, Kontakt (Nachricht/Telefon auf Klick),
 * Merken, Teilen, Drucken, Melden, ähnliche Anzeigen.
 */
get_header();
the_post();

$tm_id     = get_the_ID();
$tm_cat    = tm_listing_cat( $tm_id );
$tm_typ    = tm_listing_typ( $tm_id );
$tm_imgs   = tm_listing_images( $tm_id );
$tm_facts  = tm_listing_facts( $tm_id );
$tm_equip  = tm_lines( $tm_id, 'equip' );
$tm_vor    = tm_lines( $tm_id, 'vorauss' );
$tm_seller = tm_seller_name( $tm_id );
$tm_comm   = 'gewerblich' === tm_seller_type( $tm_id );
$tm_place  = tm_listing_place( $tm_id, true );
$tm_author = (int) get_post_field( 'post_author', $tm_id );
$tm_mine   = get_current_user_id() === $tm_author;
$tm_phone  = tm_get( $tm_id, 'phone' ) || get_user_meta( $tm_author, tm_meta_key( 'u_phone' ), true );
$tm_firma  = tm_user_firma( $tm_author );
$tm_views  = (int) tm_get( $tm_id, 'views', 0 );
$tm_sim    = $tm_cat ? get_posts( array(
	'post_type'      => TM_PT,
	'post_status'    => 'publish',
	'posts_per_page' => 4,
	'post__not_in'   => array( $tm_id ),
	'fields'         => 'ids',
	'no_found_rows'  => true,
	'tax_query'      => array( array( 'taxonomy' => TM_TAX_CAT, 'terms' => $tm_cat->term_id ) ),
) ) : array();
$tm_status = get_post_status( $tm_id );
?>
<div class="wrap">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<?php echo tm_notices(); // phpcs:ignore ?>
	<div class="cols mt16">
		<div class="main stack" style="gap:32px">
			<?php if ( 'publish' !== $tm_status ) : ?>
				<p class="note" role="status"><?php echo 'pending' === $tm_status ? 'Diese Anzeige wird geprüft und ist erst danach für alle sichtbar.' : 'Diese Anzeige ist nicht öffentlich sichtbar.'; ?></p>
			<?php endif; ?>

			<?php if ( $tm_imgs ) : $tm_n = count( $tm_imgs ); ?>
				<section aria-label="Bilder" class="gal" data-gal>
					<div class="gal-wrap">
						<div class="gal-track" tabindex="0" aria-label="Bilder, mit Pfeiltasten oder Wischen blättern">
							<?php foreach ( $tm_imgs as $tm_i => $tm_aid ) : ?>
								<div class="gal-slide"><?php echo wp_get_attachment_image( $tm_aid, 'tm-gallery', false, array( 'alt' => sprintf( 'Foto %d von %d: %s', $tm_i + 1, $tm_n, get_the_title() ), 'loading' => $tm_i ? 'lazy' : 'eager', 'fetchpriority' => $tm_i ? 'auto' : 'high', 'sizes' => '(max-width:900px) 100vw, 800px' ) ); ?></div>
							<?php endforeach; ?>
						</div>
						<?php if ( $tm_n > 1 ) : ?>
							<button type="button" class="gal-nav prev" data-gal-step="-1" aria-label="Vorheriges Bild"><?php echo tm_icon( 'prev', 20 ); // phpcs:ignore ?></button>
							<button type="button" class="gal-nav next" data-gal-step="1" aria-label="Nächstes Bild"><?php echo tm_icon( 'chev', 20 ); // phpcs:ignore ?></button>
							<span class="gal-cnt" data-gal-cnt>Bild 1 von <?php echo (int) $tm_n; ?></span>
						<?php endif; ?>
					</div>
					<?php if ( $tm_n > 1 ) : ?>
						<div class="gal-thumbs">
							<?php foreach ( $tm_imgs as $tm_i => $tm_aid ) : ?>
								<button type="button" data-gal-go="<?php echo (int) $tm_i; ?>" aria-label="Bild <?php echo (int) $tm_i + 1; ?> anzeigen" aria-pressed="<?php echo 0 === $tm_i ? 'true' : 'false'; ?>"><?php echo wp_get_attachment_image( $tm_aid, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?></button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>
			<?php else : ?>
				<div class="gal-empty"><span style="display:flex;flex-direction:column;align-items:center;gap:8px"><?php echo tm_icon( tm_typ_icon( $tm_typ ), 34 ); // phpcs:ignore ?><span style="font-size:14px">Keine Fotos</span></span></div>
			<?php endif; ?>

			<header class="stack" style="gap:10px">
				<div class="row" style="gap:8px">
					<?php if ( tm_is_top( $tm_id ) ) : ?><span class="badge dark none">Top</span><?php endif; ?>
					<span class="badge none"><?php echo $tm_comm ? 'Gewerblich' : 'Privat'; ?></span>
					<?php if ( $tm_cat ) : ?><a class="badge none" href="<?php echo esc_url( get_term_link( $tm_cat ) ); ?>" style="text-decoration:none"><?php echo esc_html( $tm_cat->name ); ?></a><?php endif; ?>
				</div>
				<h1 style="font-size:30px;line-height:1.25"><?php the_title(); ?></h1>
				<p class="muted" style="font-size:14px"><?php echo esc_html( ( $tm_place ? $tm_place . ' · ' : '' ) . 'eingestellt ' . tm_rel_date( $tm_id ) . ' · Anzeigen-Nr. ' . $tm_id ); ?> · <?php echo tm_icon( 'eye', 14 ); // phpcs:ignore ?> <span data-views><?php echo (int) $tm_views; ?></span> Aufrufe</p>
			</header>

			<?php if ( $tm_facts ) : ?>
				<section><h2 style="font-size:20px;margin-bottom:12px">Eckdaten</h2><dl class="facts">
					<?php foreach ( $tm_facts as $tm_f ) : ?><div><dt><?php echo esc_html( $tm_f[0] ); ?></dt><dd><?php echo esc_html( $tm_f[1] ); ?></dd></div><?php endforeach; ?>
				</dl></section>
			<?php endif; ?>

			<?php if ( $tm_equip ) : ?>
				<section><h2 style="font-size:20px;margin-bottom:12px">Taxi-Ausstattung</h2><ul class="checks"><?php foreach ( $tm_equip as $tm_e ) : ?><li><?php echo tm_icon( 'check', 18 ); // phpcs:ignore ?><?php echo esc_html( $tm_e ); ?></li><?php endforeach; ?></ul></section>
			<?php endif; ?>
			<?php if ( $tm_vor ) : ?>
				<section><h2 style="font-size:20px;margin-bottom:12px">Voraussetzungen</h2><ul class="checks"><?php foreach ( $tm_vor as $tm_e ) : ?><li><?php echo tm_icon( 'check', 18 ); // phpcs:ignore ?><?php echo esc_html( $tm_e ); ?></li><?php endforeach; ?></ul></section>
			<?php endif; ?>

			<section class="prose"><h2 style="margin-top:0">Beschreibung</h2><?php echo wpautop( wp_kses_post( get_the_content() ) ); // phpcs:ignore ?></section>

			<?php if ( in_array( $tm_typ, array( 'betrieb' ), true ) || ( $tm_cat && 'betriebsanteil-gesucht' === $tm_cat->slug ) ) : ?>
				<aside class="note" style="display:flex;gap:12px"><?php echo tm_icon( 'info', 20 ); // phpcs:ignore ?><p><strong>Genehmigung nur mit dem Unternehmen.</strong> Taxi-Genehmigungen gehen nur zusammen mit dem Unternehmen oder einem wesentlichen Unternehmensteil über und brauchen die Zustimmung der Genehmigungsbehörde (§ 2 PBefG).</p></aside>
			<?php elseif ( 'fahrzeug' === $tm_typ ) : ?>
				<aside class="note" style="display:flex;gap:12px"><?php echo tm_icon( 'info', 20 ); // phpcs:ignore ?><p><strong>Verkauf ohne Genehmigung.</strong> Taxi-Genehmigungen gehen nur mit dem Unternehmen über (§ 2 PBefG). Dafür gibt es die Kategorie „Taxi mit Betriebsanteil“.</p></aside>
			<?php endif; ?>

			<div class="share no-print" style="border-top:1px solid var(--line);padding-top:14px;align-items:center">
				<button type="button" class="btn sm" data-share data-title="<?php echo esc_attr( get_the_title() ); ?>"><?php echo tm_icon( 'share', 15 ); // phpcs:ignore ?>Teilen</button>
				<a class="btn sm" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode( get_permalink() ); ?>" target="_blank" rel="noopener nofollow">Facebook</a>
				<a class="btn sm" href="https://wa.me/?text=<?php echo rawurlencode( get_the_title() . ' ' . get_permalink() ); ?>" target="_blank" rel="noopener nofollow">WhatsApp</a>
				<button type="button" class="btn sm" data-print><?php echo tm_icon( 'print', 15 ); // phpcs:ignore ?>Drucken</button>
				<details class="drop-form" style="flex-basis:100%">
					<summary class="sec" style="display:inline-flex;gap:8px;align-items:center;text-decoration:underline"><?php echo tm_icon( 'flag' ); // phpcs:ignore ?>Anzeige melden</summary>
					<form method="post" class="box stack mt16" style="max-width:560px">
						<input type="hidden" name="tm_action" value="form_report"><input type="hidden" name="listing_id" value="<?php echo (int) $tm_id; ?>"><?php echo tm_guest_fields(); // phpcs:ignore ?>
						<label class="f">Grund<select class="in" name="grund"><option>Betrugsverdacht</option><option>Falsche Kategorie oder Angaben</option><option>Rechtswidriger Inhalt</option><option>Sonstiges</option></select></label>
						<label class="f">Begründung<textarea class="in" name="text" rows="3" required></textarea></label>
						<?php if ( ! is_user_logged_in() ) : ?><label class="f">E-Mail für Rückfragen (optional)<input class="in" type="email" name="email" autocomplete="email"></label><?php endif; ?>
						<button class="btn pri" style="align-self:flex-start">Meldung senden</button>
					</form>
				</details>
			</div>
		</div>

		<aside class="side">
			<div class="box stack price-box">
				<p class="nums" style="font-size:32px;font-weight:600;letter-spacing:-.02em"><?php echo esc_html( tm_price_label( $tm_id ) ); ?></p>
				<div class="seller">
					<span class="avatar"><?php echo esc_html( tm_initials( $tm_seller ) ); ?></span>
					<span style="min-width:0"><strong style="display:block"><?php echo esc_html( $tm_seller ); ?></strong>
						<span class="muted" style="font-size:13px"><?php echo esc_html( ( $tm_comm ? 'Gewerblicher Anbieter' : 'Privatanbieter' ) . ( $tm_place ? ' · ' . tm_listing_place( $tm_id ) : '' ) ); ?></span>
						<?php if ( $tm_firma && 'publish' === $tm_firma->post_status ) : ?><br><a href="<?php echo esc_url( get_permalink( $tm_firma ) ); ?>" style="font-size:13px">Zum Firmenprofil</a><?php endif; ?>
						<br><a href="<?php echo esc_url( get_author_posts_url( $tm_author ) ); ?>" style="font-size:13px" rel="nofollow">Alle Anzeigen des Anbieters</a>
					</span>
				</div>
				<?php if ( $tm_mine ) : ?>
					<p class="note">Das ist Ihre Anzeige. <a href="<?php echo esc_url( add_query_arg( 'bearbeiten', $tm_id, tm_url( 'aufgeben' ) ) ); ?>">Bearbeiten</a> · <a href="<?php echo esc_url( tm_url( 'konto' ) ); ?>">Mein Konto</a></p>
				<?php else : ?>
					<?php if ( $tm_phone ) : ?>
						<button type="button" class="btn block" data-phone="<?php echo (int) $tm_id; ?>"><?php echo tm_icon( 'phone', 16 ); // phpcs:ignore ?><span>Telefonnummer anzeigen</span></button>
					<?php endif; ?>
					<details class="drop-form">
						<summary class="btn pri block">Nachricht senden</summary>
						<form method="post" class="stack mt16">
							<input type="hidden" name="tm_action" value="contact_seller"><input type="hidden" name="ref_id" value="<?php echo (int) $tm_id; ?>">
							<?php if ( is_user_logged_in() ) : ?>
								<?php echo tm_nonce_field( 'contact_seller' ); // phpcs:ignore ?>
								<p class="muted" style="font-size:13px;margin:0">Die Nachricht landet im Postfach des Anbieters. Antworten sehen Sie unter „Mein Konto → Postfach“.</p>
							<?php else : ?>
								<?php echo tm_guest_fields(); // phpcs:ignore ?>
								<label class="f">Name<input class="in" name="name" required autocomplete="name"></label>
								<label class="f">E-Mail-Adresse<input class="in" type="email" name="email" required autocomplete="email"></label>
								<label class="f">Telefon (optional)<input class="in" type="tel" name="phone" autocomplete="tel"></label>
							<?php endif; ?>
							<label class="f">Ihre Nachricht<textarea class="in" name="text" rows="4" required maxlength="2000"><?php echo esc_textarea( in_array( $tm_typ, array( 'job' ), true ) ? 'Guten Tag, ich interessiere mich für die Stelle. Wann können wir sprechen?' : 'Guten Tag, ist das Angebot noch verfügbar?' ); ?></textarea></label>
							<?php if ( ! is_user_logged_in() ) : ?><label class="chk" style="font-size:13px"><input type="checkbox" required>Ich habe die <a href="<?php echo esc_url( tm_url( 'datenschutz' ) ); ?>">Datenschutzerklärung</a> gelesen. Meine Angaben gehen an den Anbieter.</label><?php endif; ?>
							<button class="btn pri">Absenden</button>
						</form>
					</details>
				<?php endif; ?>
				<?php echo tm_fav_button( $tm_id, 'btn block' ); // phpcs:ignore ?>
			</div>
			<div class="box"><h2 style="font-size:15px">Sicher handeln</h2><ul class="sec mt8" style="margin-bottom:0;padding-left:18px;font-size:14px;display:flex;flex-direction:column;gap:6px"><li>Fahrzeug und Papiere vor Ort prüfen.</li><li>Keine Anzahlung ohne Besichtigung.</li><li>Kaufvertrag schriftlich abschließen.</li></ul><a href="<?php echo esc_url( tm_url( 'hilfe' ) ); ?>" class="mt8" style="display:inline-block;font-size:14px;font-weight:500">Mehr Tipps</a></div>
			<?php echo tm_ad( 'rectangle' ); // phpcs:ignore ?>
		</aside>
	</div>

	<?php if ( $tm_sim ) : ?>
		<section class="mt64"><div class="sec-h"><h2>Ähnliche Anzeigen</h2><?php echo tm_more( get_term_link( $tm_cat ), 'Alle in ' . $tm_cat->name ); // phpcs:ignore ?></div>
			<div class="grid mt24"><?php foreach ( $tm_sim as $tm_s ) { echo tm_card( $tm_s ); } // phpcs:ignore ?></div></section>
	<?php endif; ?>
</div>
<?php
get_footer();
