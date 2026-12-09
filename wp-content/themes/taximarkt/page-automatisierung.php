<?php
/**
 * /automatisierung/ – Übersicht: Seiteninhalt, Unterseiten (Ratgeber/Rechner), Check und Beratung.
 * Unterseiten (z. B. /automatisierung/schichtrechner/) nutzen page.php mit den Shortcodes [tm_rechner …].
 */
get_header();
the_post();
$tm_kids = get_pages( array( 'parent' => get_the_ID(), 'sort_column' => 'menu_order,post_title' ) );
$tm_body = get_the_content();
?>
<div class="wrap" style="padding-top:20px">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<div class="page-h">
		<div><h1><?php the_title(); ?></h1><p><?php echo has_excerpt() ? esc_html( get_the_excerpt() ) : 'Schichtabrechnung, TSE, E-Rechnung und Lohn: weniger Handarbeit im Taxibetrieb – mit kostenlosen Rechnern, Ratgebern und Beratung.'; ?></p></div>
		<a class="btn pri" href="#beratung">Beratung anfragen</a>
	</div>

	<?php if ( trim( $tm_body ) ) : ?><div class="prose mt32" style="max-width:820px"><?php the_content(); ?></div><?php endif; ?>

	<?php if ( $tm_kids ) : ?>
		<section class="mt48" aria-labelledby="tools-h">
			<h2 id="tools-h" style="font-size:26px">Rechner und Ratgeber</h2>
			<div class="grid mt16">
				<?php foreach ( $tm_kids as $tm_k ) : ?>
					<a class="biz" href="<?php echo esc_url( get_permalink( $tm_k ) ); ?>"><span style="display:flex;justify-content:space-between;gap:12px"><strong><?php echo esc_html( $tm_k->post_title ); ?></strong><?php echo tm_icon( 'arrow' ); // phpcs:ignore ?></span><span class="sec" style="font-size:13.5px"><?php echo esc_html( $tm_k->post_excerpt ? $tm_k->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $tm_k->post_content ) ), 16, '…' ) ); ?></span></a>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	// Check und Beratung nur ergänzen, wenn der Seiteninhalt sie nicht schon enthält.
	if ( ! has_shortcode( $tm_body, 'tm_check' ) ) {
		echo do_shortcode( '[tm_check]' ); // phpcs:ignore
	}
	if ( ! has_shortcode( $tm_body, 'tm_beratung' ) ) {
		echo do_shortcode( '[tm_beratung]' ); // phpcs:ignore
	}
	?>
</div>
<?php
get_footer();
