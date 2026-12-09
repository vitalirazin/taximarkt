<?php
/**
 * /kontakt/ – Seiteninhalt (optional) + Kontaktformular + Kontaktdaten aus dem Customizer.
 */
get_header();
the_post();
$tm_mail = get_theme_mod( 'tm_c_email', '' );
$tm_tel  = get_theme_mod( 'tm_c_phone', '' );
$tm_addr = get_theme_mod( 'tm_c_address', '' );
?>
<div class="wrap" style="padding-top:20px">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<div class="page-h"><div><h1><?php the_title(); ?></h1><p>Fragen zu Anzeigen, Ihrem Konto, Werbung oder Beratung? Wir antworten in der Regel innerhalb eines Werktags.</p></div></div>
	<?php echo tm_notices(); // phpcs:ignore ?>
	<div class="cols mt32">
		<div class="main">
			<?php if ( trim( get_the_content() ) ) : ?><div class="prose" style="margin-bottom:24px"><?php the_content(); ?></div><?php endif; ?>
			<?php get_template_part( 'template-parts/form-kontakt' ); ?>
		</div>
		<aside class="side">
			<div class="box stack">
				<h2 style="font-size:17px">Kontakt</h2>
				<?php if ( $tm_mail ) : ?><p><?php echo tm_icon( 'mail', 16 ); // phpcs:ignore ?> <a href="mailto:<?php echo esc_attr( antispambot( $tm_mail ) ); ?>"><?php echo esc_html( antispambot( $tm_mail ) ); ?></a></p><?php endif; ?>
				<?php if ( $tm_tel ) : ?><p><?php echo tm_icon( 'phone', 16 ); // phpcs:ignore ?> <a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $tm_tel ) ); ?>"><?php echo esc_html( $tm_tel ); ?></a></p><?php endif; ?>
				<?php if ( $tm_addr ) : ?><p class="sec" style="white-space:pre-line"><?php echo esc_html( $tm_addr ); ?></p><?php endif; ?>
				<p class="sec" style="font-size:14px">Eine Anzeige verstößt gegen die Regeln? Nutzen Sie „Anzeige melden“ direkt in der Anzeige.</p>
			</div>
			<div class="box stack">
				<h2 style="font-size:17px">Häufige Themen</h2>
				<ul class="stack" style="list-style:none;margin:0;padding:0;gap:8px">
					<li><a href="<?php echo esc_url( tm_url( 'konto', 'lost-password' ) ); ?>">Passwort vergessen</a></li>
					<li><a href="<?php echo esc_url( tm_url( 'aufgeben' ) ); ?>">Anzeige aufgeben</a></li>
					<li><a href="<?php echo esc_url( tm_url( 'werben' ) ); ?>">Werben auf Taximarkt</a></li>
					<li><a href="<?php echo esc_url( tm_url( 'hilfe' ) ); ?>">Hilfe &amp; FAQ</a></li>
				</ul>
			</div>
		</aside>
	</div>
</div>
<?php
get_footer();
