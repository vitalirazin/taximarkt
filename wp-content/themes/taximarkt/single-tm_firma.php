<?php
/**
 * Firmenprofil /firma/<slug>/ – Leistungen, Über uns, Öffnungszeiten, Bewertungen, Kontakt.
 */
get_header();
the_post();
$tm_id    = get_the_ID();
$tm_cat   = get_term_by( 'slug', tm_firma_get( $tm_id, 'cat' ), TM_TAX_CAT );
$tm_place = trim( tm_firma_get( $tm_id, 'plz' ) . ' ' . tm_firma_get( $tm_id, 'place' ) );
$tm_web   = tm_firma_get( $tm_id, 'website' );
$tm_srv   = tm_firma_pairs( $tm_id, 'services', '/\s+[–-]\s+/u' );
$tm_hours = tm_firma_pairs( $tm_id, 'hours', '/:\s*/' );
list( $tm_avg, $tm_n ) = tm_rating( $tm_id );
$tm_revs  = tm_reviews( $tm_id );
$tm_uid   = get_current_user_id();
$tm_own   = $tm_uid && (int) get_post_field( 'post_author', $tm_id ) === $tm_uid;
$tm_mine  = null;
foreach ( $tm_revs as $tm_r ) {
	if ( $tm_uid && (int) $tm_r->user_id === $tm_uid ) {
		$tm_mine = $tm_r;
	}
}
?>
<div class="wrap" style="padding-top:20px">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<?php echo tm_notices(); // phpcs:ignore ?>
	<div class="cols mt24">
		<article class="main stack" style="gap:28px">
			<header style="display:flex;gap:20px;align-items:center;flex-wrap:wrap">
				<?php if ( has_post_thumbnail() ) : ?>
					<span class="thumb" style="width:120px;aspect-ratio:1"><?php the_post_thumbnail( 'thumbnail', array( 'alt' => 'Logo ' . get_the_title(), 'fetchpriority' => 'high' ) ); ?></span>
				<?php else : ?>
					<span class="avatar" style="width:72px;height:72px;font-size:24px"><?php echo esc_html( tm_initials( get_the_title() ) ); ?></span>
				<?php endif; ?>
				<div style="flex:1 1 280px;min-width:0">
					<p class="muted" style="font-size:13.5px"><?php echo esc_html( ( $tm_cat ? $tm_cat->name : 'Dienstleister' ) . ( $tm_place ? ' · ' . $tm_place : '' ) ); ?><?php echo tm_firma_get( $tm_id, 'premium' ) ? ' <span class="badge">Premium</span>' : ''; // phpcs:ignore ?></p>
					<h1 style="font-size:34px;line-height:1.15;letter-spacing:-.02em"><?php the_title(); ?></h1>
					<?php if ( $tm_n ) : ?><p class="mt8"><?php echo tm_stars( $tm_avg ); // phpcs:ignore ?> <span class="sec"><?php echo esc_html( number_format_i18n( $tm_avg, 1 ) ); ?> · <?php echo (int) $tm_n; ?> Bewertung<?php echo 1 === $tm_n ? '' : 'en'; ?></span></p><?php endif; ?>
				</div>
			</header>
			<?php if ( tm_firma_get( $tm_id, 'tags' ) ) : ?>
				<p class="row" style="gap:6px"><?php foreach ( array_slice( array_filter( array_map( 'trim', explode( ',', tm_firma_get( $tm_id, 'tags' ) ) ) ), 0, 5 ) as $tm_tag ) : ?><span class="badge none"><?php echo esc_html( $tm_tag ); ?></span><?php endforeach; ?></p>
			<?php endif; ?>

			<?php if ( $tm_srv ) : ?>
				<section aria-labelledby="srv-h">
					<h2 id="srv-h" style="font-size:22px">Leistungen</h2>
					<dl class="ptbl mt8"><?php foreach ( $tm_srv as $tm_s ) : ?><div><dt><b><?php echo esc_html( $tm_s[0] ); ?></b></dt><dd class="nums"><?php echo esc_html( $tm_s[1] ); ?></dd></div><?php endforeach; ?></dl>
				</section>
			<?php endif; ?>

			<section aria-labelledby="about-h">
				<h2 id="about-h" style="font-size:22px">Über uns</h2>
				<div class="prose mt8"><?php echo wp_kses_post( wpautop( get_the_content() ) ); ?></div>
			</section>

			<section aria-labelledby="rev-h">
				<h2 id="rev-h" style="font-size:22px">Bewertungen</h2>
				<p class="muted mt8 rev-note">So entstehen die Bewertungen: Bewerten können nur angemeldete Mitglieder, je Mitglied eine Bewertung pro Firma, nicht für die eigene Firma. Wir prüfen nicht, ob ein Kauf oder Auftrag stattgefunden hat. Bewertungen erscheinen sofort; gemeldete Verstöße gegen die <a href="<?php echo esc_url( tm_url( 'nutzung' ) . '#bewertungen' ); ?>">Regeln</a> entfernen wir.</p>
				<?php if ( $tm_revs ) : ?>
					<ul class="rows mt16">
						<?php foreach ( $tm_revs as $tm_r ) : ?>
							<li style="display:block">
								<p><?php echo tm_stars( (int) get_comment_meta( $tm_r->comment_ID, 'tm_stars', true ) ); // phpcs:ignore ?> <b style="margin-left:6px"><?php echo esc_html( $tm_r->comment_author ); ?></b> <span class="muted" style="font-size:13px">· <?php echo esc_html( mysql2date( 'd.m.Y', $tm_r->comment_date ) ); ?></span></p>
								<?php if ( $tm_r->comment_content ) : ?><p class="sec mt8" style="white-space:pre-line"><?php echo esc_html( $tm_r->comment_content ); ?></p><?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="sec mt8">Noch keine Bewertungen.</p>
				<?php endif; ?>

				<?php if ( ! $tm_uid ) : ?>
					<p class="mt16"><a href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( get_permalink() ), tm_url( 'konto' ) ) ); ?>" rel="nofollow">Anmelden, um eine Bewertung zu schreiben</a></p>
				<?php elseif ( ! $tm_own ) : ?>
					<details class="box drop-form mt16"<?php echo $tm_mine ? '' : ' open'; ?>>
						<summary style="font-weight:600"><?php echo $tm_mine ? 'Ihre Bewertung ändern' : 'Bewertung schreiben'; ?></summary>
						<form method="post" class="stack mt16">
							<input type="hidden" name="tm_action" value="review_save"><input type="hidden" name="firma_id" value="<?php echo (int) $tm_id; ?>"><?php echo tm_nonce_field( 'review_save' ); // phpcs:ignore ?>
							<fieldset style="border:0;padding:0;margin:0"><legend class="f" style="margin-bottom:6px">Sterne</legend>
								<div class="row" style="gap:6px">
									<?php $tm_cur = $tm_mine ? (int) get_comment_meta( $tm_mine->comment_ID, 'tm_stars', true ) : 5; ?>
									<?php for ( $tm_i = 5; $tm_i >= 1; $tm_i-- ) : ?><label class="chk none" style="border:1px solid var(--line);border-radius:6px;padding:8px 12px"><input type="radio" name="stars" value="<?php echo (int) $tm_i; ?>"<?php checked( $tm_cur, $tm_i ); ?>><?php echo (int) $tm_i; ?> ★</label><?php endfor; ?>
								</div>
							</fieldset>
							<label class="f">Ihre Erfahrung<textarea class="in" name="text" rows="4" maxlength="800"><?php echo $tm_mine ? esc_textarea( $tm_mine->comment_content ) : ''; ?></textarea><small>Sachlich und aus eigener Erfahrung. Ihr öffentlicher Name wird angezeigt.</small></label>
							<button class="btn pri" style="align-self:flex-start">Bewertung speichern</button>
						</form>
					</details>
				<?php endif; ?>
			</section>
		</article>

		<aside class="side">
			<div class="box stack">
				<h2 style="font-size:17px">Kontakt</h2>
				<?php if ( tm_firma_get( $tm_id, 'tel' ) ) : ?>
					<button type="button" class="btn pri block" data-phone="<?php echo (int) $tm_id; ?>"><?php echo tm_icon( 'phone', 16 ); // phpcs:ignore ?><span>Telefonnummer anzeigen</span></button>
				<?php endif; ?>
				<?php if ( $tm_web ) : ?><a class="btn block" href="<?php echo esc_url( $tm_web ); ?>" rel="nofollow noopener" target="_blank">Website besuchen</a><?php endif; ?>
				<?php if ( ! $tm_own ) : ?>
					<details class="drop-form" id="kontakt">
						<summary class="btn block"><?php echo tm_icon( 'mail', 16 ); // phpcs:ignore ?>Nachricht schreiben</summary>
						<form method="post" class="stack mt16">
							<input type="hidden" name="tm_action" value="contact_seller"><input type="hidden" name="ref_id" value="<?php echo (int) $tm_id; ?>">
							<?php if ( $tm_uid ) : ?>
								<?php echo tm_nonce_field( 'contact_seller' ); // phpcs:ignore ?>
							<?php else : ?>
								<?php echo tm_guest_fields(); // phpcs:ignore ?>
								<label class="f">Name *<input class="in" name="name" required autocomplete="name"></label>
								<label class="f">E-Mail-Adresse *<input class="in" type="email" name="email" required autocomplete="email"></label>
								<label class="f">Telefon<input class="in" type="tel" name="phone" autocomplete="tel"></label>
							<?php endif; ?>
							<label class="f">Nachricht *<textarea class="in" name="text" rows="5" required minlength="5" maxlength="4000"></textarea></label>
							<?php if ( ! $tm_uid ) : ?><label class="chk" style="font-size:13px"><input type="checkbox" required>Ich habe die <a href="<?php echo esc_url( tm_url( 'datenschutz' ) ); ?>">Datenschutzerklärung</a> gelesen.</label><?php endif; ?>
							<button class="btn pri">Senden</button>
						</form>
					</details>
				<?php else : ?>
					<a class="btn block" href="<?php echo esc_url( tm_url( 'konto', 'firmenprofil' ) ); ?>"><?php echo tm_icon( 'edit', 16 ); // phpcs:ignore ?>Profil bearbeiten</a>
				<?php endif; ?>
			</div>
			<?php if ( $tm_hours ) : ?>
				<div class="box">
					<h2 style="font-size:17px">Öffnungszeiten</h2>
					<dl class="ptbl mt8"><?php foreach ( $tm_hours as $tm_h ) : ?><div><dt><b><?php echo esc_html( $tm_h[0] ); ?></b></dt><dd><?php echo esc_html( $tm_h[1] ); ?></dd></div><?php endforeach; ?></dl>
				</div>
			<?php endif; ?>
			<?php echo tm_ad( 'rectangle' ); // phpcs:ignore ?>
		</aside>
	</div>
	<?php
	if ( $tm_cat ) {
		$tm_more = get_posts( array( 'post_type' => TM_PT, 'post_status' => 'publish', 'posts_per_page' => 4, 'fields' => 'ids', 'no_found_rows' => true, 'tax_query' => array( array( 'taxonomy' => TM_TAX_CAT, 'terms' => $tm_cat->term_id ) ) ) );
		if ( $tm_more ) {
			echo '<section class="mt64"><div class="sec-h"><h2>Anzeigen in ' . esc_html( $tm_cat->name ) . '</h2>' . tm_more( get_term_link( $tm_cat ), 'Alle ansehen' ) . '</div><div class="grid mt24">' . implode( '', array_map( 'tm_card', $tm_more ) ) . '</div></section>'; // phpcs:ignore
		}
	}
	?>
</div>
<?php
get_footer();
