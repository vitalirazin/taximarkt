<?php
/**
 * Standardseite (Impressum, Datenschutz, Hilfe, Ratgeber …).
 * Frühere Elementor-Seiten zeigen ihren gespeicherten Inhalt; bei Bedarf im Block-Editor neu setzen.
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="wrap" style="padding-top:20px">
		<?php echo tm_crumb_html(); // phpcs:ignore ?>
		<?php echo tm_notices(); // phpcs:ignore ?>
		<article class="mt24" style="max-width:820px">
			<h1 style="font-size:38px;line-height:1.15;letter-spacing:-.02em"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?><p class="sec mt8" style="font-size:18px"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
			<div class="prose mt24"><?php the_content(); ?></div>
			<?php wp_link_pages(); ?>
		</article>
		<?php
		$tm_kids = get_pages( array( 'parent' => get_the_ID(), 'sort_column' => 'menu_order,post_title' ) );
		if ( $tm_kids ) :
			?>
			<div class="grid mt48">
				<?php foreach ( $tm_kids as $tm_k ) : ?>
					<a class="biz" href="<?php echo esc_url( get_permalink( $tm_k ) ); ?>"><span style="display:flex;justify-content:space-between;gap:12px"><strong><?php echo esc_html( $tm_k->post_title ); ?></strong><?php echo tm_icon( 'arrow' ); // phpcs:ignore ?></span><?php if ( $tm_k->post_excerpt ) : ?><span class="sec" style="font-size:13.5px"><?php echo esc_html( $tm_k->post_excerpt ); ?></span><?php endif; ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
endwhile;
get_footer();
