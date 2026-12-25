<?php
/**
 * Seite „News“ (/news/): Text der Seite bleibt, darunter die Beiträge als Karten
 * (mit Beitragsbild oder Taximarkt-Platzhalter), Themen-Reiter und Seitenzahlen.
 * Steht im Seiteninhalt ein Block „Neueste Beiträge“, wird nur der Text davor
 * gezeigt (Einleitung); der Block und alles danach (z. B. „Artikel erscheinen in
 * Kürze“) entfallen, weil die Karten sie ersetzen.
 * Folgeseiten ohne Beiträge (z. B. /news/page/9/) melden 404.
 */
$tm_seite = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$tm_q     = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => (int) get_option( 'posts_per_page', 10 ),
		'paged'               => $tm_seite,
		'ignore_sticky_posts' => true,
	)
);
if ( $tm_seite > 1 && ! $tm_q->have_posts() ) {
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	include get_404_template();
	return;
}
get_header();
while ( have_posts() ) :
	the_post();
	$tm_bl = array();
	foreach ( parse_blocks( get_the_content() ) as $tm_b ) {
		if ( 'core/latest-posts' === $tm_b['blockName'] ) {
			break;
		}
		$tm_bl[] = $tm_b;
	}
	$tm_inhalt = trim( do_shortcode( wptexturize( implode( '', array_map( 'render_block', $tm_bl ) ) ) ) );
	?>
	<div class="wrap" style="padding-top:20px">
		<?php echo tm_crumb_html(); // phpcs:ignore ?>
		<div class="page-h"><div><h1><?php the_title(); ?></h1></div></div>
		<?php if ( has_excerpt() ) : ?><p class="sec mt8" style="font-size:18px"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
		<?php if ( $tm_inhalt ) : ?><div class="prose mt8" style="max-width:820px"><?php echo $tm_inhalt; // phpcs:ignore ?></div><?php endif; ?>
		<?php
		$tm_cats = get_categories( array( 'hide_empty' => true, 'number' => 12, 'orderby' => 'count', 'order' => 'DESC', 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
		if ( $tm_cats ) :
			?>
			<nav class="tabs tabs-scroll mt24" aria-label="Themen">
				<a href="<?php the_permalink(); ?>" aria-current="page">Alle</a>
				<?php foreach ( $tm_cats as $tm_c ) : ?><a href="<?php echo esc_url( get_category_link( $tm_c ) ); ?>"><?php echo esc_html( $tm_c->name ); ?></a><?php endforeach; ?>
			</nav>
		<?php endif; ?>
		<?php
		if ( $tm_q->have_posts() ) :
			?>
			<div class="grid mt32">
				<?php
				$tm_i = 0;
				foreach ( $tm_q->posts as $tm_p ) {
					echo tm_beitrag_karte( $tm_p, $tm_i < 3 ); // phpcs:ignore
					++$tm_i;
					if ( 6 === $tm_i ) {
						$tm_adh = tm_ad( 'leaderboard' );
						if ( $tm_adh ) {
							echo '<div style="grid-column:1/-1">' . $tm_adh . '</div>'; // phpcs:ignore
						}
					}
				}
				?>
			</div>
			<?php if ( $tm_q->max_num_pages > 1 ) : ?>
				<nav class="pager" aria-label="Seiten">
					<?php
					echo paginate_links( // phpcs:ignore
						array(
							'base'      => trailingslashit( get_permalink() ) . '%_%',
							'format'    => 'page/%#%/',
							'current'   => $tm_seite,
							'total'     => $tm_q->max_num_pages,
							'prev_text' => '‹ Zurück',
							'next_text' => 'Weiter ›',
							'mid_size'  => 1,
						)
					);
					?>
				</nav>
			<?php endif; ?>
		<?php else : ?>
			<div class="box mt32"><p class="sec">Noch keine Beiträge.</p></div>
		<?php endif; ?>
	</div>
	<?php
endwhile;
echo tm_newsletter_box(); // phpcs:ignore
get_footer();
