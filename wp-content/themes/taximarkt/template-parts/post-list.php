<?php
/**
 * Beitragsliste für News, Kategorien, Schlagworte und Suche (Haupt-Query).
 * $args['title'], $args['intro'] optional.
 */
$tm_title = isset( $args['title'] ) ? $args['title'] : '';
$tm_intro = isset( $args['intro'] ) ? $args['intro'] : '';
?>
<div class="wrap" style="padding-top:20px">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<div class="page-h"><div><h1><?php echo esc_html( $tm_title ); ?></h1><?php if ( $tm_intro ) : ?><p><?php echo wp_kses_post( $tm_intro ); ?></p><?php endif; ?></div></div>
	<?php
	$tm_cats = get_categories( array( 'hide_empty' => true, 'number' => 12, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( $tm_cats && ( is_home() || is_category() ) ) :
		?>
		<nav class="tabs tabs-scroll mt24" aria-label="Themen">
			<a href="<?php echo esc_url( tm_url( 'news' ) ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>>Alle</a>
			<?php foreach ( $tm_cats as $tm_c ) : ?><a href="<?php echo esc_url( get_category_link( $tm_c ) ); ?>"<?php echo is_category( $tm_c->term_id ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tm_c->name ); ?></a><?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="grid mt32">
			<?php
			$tm_i = 0;
			while ( have_posts() ) :
				the_post();
				?>
				<article class="card">
					<?php if ( has_post_thumbnail() ) : ?><div class="ph" style="aspect-ratio:16/9"><?php the_post_thumbnail( 'tm-card', array( 'alt' => '', 'loading' => $tm_i < 3 ? 'eager' : 'lazy', 'sizes' => '(max-width:640px) 100vw, 400px' ) ); ?></div>
					<?php elseif ( 'post' === get_post_type() ) : ?><div class="ph" style="aspect-ratio:16/9"><?php echo tm_platzhalter( get_post() ); // phpcs:ignore ?></div><?php endif; ?>
					<div class="bd">
						<span class="k"><?php echo esc_html( 'post' === get_post_type() ? implode( ', ', wp_list_pluck( get_the_category(), 'name' ) ) : ( 'page' === get_post_type() ? 'Seite' : get_post_type_object( get_post_type() )->labels->singular_name ) ); ?></span>
						<h2 style="font-size:17px;line-height:1.35"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<p class="meta"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22, ' …' ) ); ?></p>
						<div class="ft"><span class="where"><?php echo esc_html( get_the_date( 'd.m.Y' ) ); ?></span></div>
					</div>
				</article>
				<?php
				++$tm_i;
				if ( 6 === $tm_i && is_home() ) {
					$tm_adh = tm_ad( 'leaderboard' );
					if ( $tm_adh ) {
						echo '<div style="grid-column:1/-1">' . $tm_adh . '</div>'; // phpcs:ignore
					}
				}
			endwhile;
			?>
		</div>
		<nav class="pager" aria-label="Seiten"><?php echo paginate_links( array( 'prev_text' => '‹ Zurück', 'next_text' => 'Weiter ›', 'mid_size' => 1 ) ); // phpcs:ignore ?></nav>
	<?php else : ?>
		<div class="box mt32"><h2 style="font-size:18px">Nichts gefunden</h2><p class="sec mt8">Versuchen Sie einen anderen Suchbegriff oder sehen Sie sich die <a href="<?php echo esc_url( tm_url( 'anzeigen' ) ); ?>">aktuellen Anzeigen</a> an.</p></div>
	<?php endif; ?>
</div>
<?php
echo tm_newsletter_box(); // phpcs:ignore
