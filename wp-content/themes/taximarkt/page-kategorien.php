<?php
/**
 * /kategorien/ – alle Kategorien nach Bereich, mit Anzahl und Unterkategorien.
 */
get_header();
$tm_counts = tm_cat_counts();
?>
<div class="wrap" style="padding-top:20px">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<div class="page-h"><div><h1>Alle Kategorien</h1><p>Fahrzeuge, Betriebsanteile, Jobs, Dienstleister sowie Teile und Zubehör für die Taxibranche.</p></div><a class="btn pri" href="<?php echo esc_url( tm_url( 'aufgeben' ) ); ?>">Anzeige aufgeben</a></div>
	<div class="stack mt32" style="gap:40px">
		<?php foreach ( tm_grouped_cats() as $tm_aid => $tm_g ) : if ( ! $tm_g['terms'] ) { continue; } ?>
			<section aria-labelledby="area-<?php echo esc_attr( $tm_aid ); ?>">
				<div class="sec-h">
					<div><h2 id="area-<?php echo esc_attr( $tm_aid ); ?>" style="display:flex;gap:10px;align-items:center"><?php echo tm_icon( $tm_g['area']['icon'], 22 ); // phpcs:ignore ?><?php echo esc_html( $tm_g['area']['name'] ); ?></h2><p class="sec mt8"><?php echo esc_html( $tm_g['area']['text'] ); ?></p></div>
					<?php echo tm_more( 'dienstleister' === $tm_aid ? tm_url( 'dienstl' ) : tm_area_url( $tm_aid ), 'dienstleister' === $tm_aid ? 'Zum Verzeichnis' : 'Alle im Bereich' ); // phpcs:ignore ?>
				</div>
				<ul class="rows mt16">
					<?php foreach ( $tm_g['terms'] as $tm_t ) : ?>
						<li>
							<span style="flex:1 1 260px;min-width:0"><a class="stretch" href="<?php echo esc_url( get_term_link( $tm_t ) ); ?>" style="font-weight:600;text-decoration:none"><?php echo esc_html( $tm_t->name ); ?></a>
								<?php if ( $tm_t->description ) : ?><br><span class="muted" style="font-size:13.5px"><?php echo esc_html( wp_trim_words( $tm_t->description, 18, '…' ) ); ?></span><?php endif; ?>
							</span>
							<?php
							$tm_subs = get_terms( array( 'taxonomy' => TM_TAX_CAT, 'parent' => $tm_t->term_id, 'hide_empty' => true ) );
							if ( $tm_subs && ! is_wp_error( $tm_subs ) ) :
								?>
								<span class="actions"><?php foreach ( $tm_subs as $tm_s ) : ?><a class="badge" href="<?php echo esc_url( get_term_link( $tm_s ) ); ?>"><?php echo esc_html( $tm_s->name ); ?></a><?php endforeach; ?></span>
							<?php endif; ?>
							<span class="muted nums none" style="font-size:13.5px"><?php echo (int) ( isset( $tm_counts[ $tm_t->slug ] ) ? $tm_counts[ $tm_t->slug ] : 0 ); ?> Anzeigen</span>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
	</div>
</div>
<?php
get_footer();
