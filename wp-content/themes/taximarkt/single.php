<?php
/**
 * News-Artikel.
 */
get_header();
the_post();
$tm_cats = get_the_category();
?>
<div class="wrap" style="padding-top:20px">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<div class="cols mt24">
		<article class="main" style="max-width:780px">
			<p class="muted" style="font-size:13.5px"><?php echo esc_html( implode( ', ', wp_list_pluck( $tm_cats, 'name' ) ) ); ?> · <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd.m.Y' ) ); ?></time><?php if ( get_the_modified_date( 'Ymd' ) !== get_the_date( 'Ymd' ) ) : ?> · aktualisiert <?php echo esc_html( get_the_modified_date( 'd.m.Y' ) ); ?><?php endif; ?></p>
			<h1 class="mt8" style="font-size:38px;line-height:1.15;letter-spacing:-.02em"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?><p class="sec mt16" style="font-size:19px;line-height:1.55"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="mt24" style="margin-left:0;margin-right:0"><?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high', 'loading' => 'eager', 'style' => 'border-radius:8px;width:100%;height:auto' ) ); ?>
					<?php if ( get_the_post_thumbnail_caption() ) : ?><figcaption class="muted mt8" style="font-size:13px"><?php the_post_thumbnail_caption(); ?></figcaption><?php endif; ?>
				</figure>
				<?php else : ?>
					<figure class="mt24 wide-img" style="margin-left:0;margin-right:0;aspect-ratio:1200/630"><?php echo tm_platzhalter( get_post() ); // phpcs:ignore ?></figure>
			<?php endif; ?>
			<div class="prose mt24"><?php the_content(); ?></div>
			<?php wp_link_pages(); ?>
			<?php echo tm_ad( 'artikel' ); // phpcs:ignore ?>
			<?php the_tags( '<p class="row mt24" style="gap:6px">', '', '</p>' ); ?>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</article>
		<aside class="side">
			<?php
			$tm_rel = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 5, 'post__not_in' => array( get_the_ID() ), 'category__in' => wp_list_pluck( $tm_cats, 'term_id' ), 'no_found_rows' => true ) );
			if ( $tm_rel ) :
				?>
				<div class="box">
					<h2 style="font-size:17px">Mehr zum Thema</h2>
					<ul class="stack mt8" style="list-style:none;margin:0;padding:0;gap:12px">
						<?php foreach ( $tm_rel as $tm_r ) : ?><li><a href="<?php echo esc_url( get_permalink( $tm_r ) ); ?>" style="font-weight:500"><?php echo esc_html( get_the_title( $tm_r ) ); ?></a><br><span class="muted" style="font-size:12.5px"><?php echo esc_html( get_the_date( 'd.m.Y', $tm_r ) ); ?></span></li><?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			<?php echo tm_ad( 'sky' ); // phpcs:ignore ?>
		</aside>
	</div>
</div>
<?php
echo tm_newsletter_box(); // phpcs:ignore
get_footer();
