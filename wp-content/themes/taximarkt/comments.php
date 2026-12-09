<?php
/**
 * Kommentare unter News-Artikeln (nur wenn für den Beitrag aktiviert).
 */
if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="mt48" aria-labelledby="comments-h">
	<?php if ( have_comments() ) : ?>
		<h2 id="comments-h" style="font-size:22px"><?php echo (int) get_comments_number(); ?> Kommentar<?php echo 1 === (int) get_comments_number() ? '' : 'e'; ?></h2>
		<ol class="rows mt16" style="list-style:none">
			<?php
			wp_list_comments( array(
				'style'       => 'ol',
				'avatar_size' => 0,
				'short_ping'  => true,
				'callback'    => function ( $c, $args, $depth ) {
					echo '<li id="comment-' . (int) $c->comment_ID . '" style="display:block"><p><b>' . esc_html( get_comment_author( $c ) ) . '</b> <span class="muted" style="font-size:13px">· ' . esc_html( get_comment_date( 'd.m.Y', $c ) ) . '</span></p><div class="sec mt8">' . wp_kses_post( wpautop( get_comment_text( $c ) ) ) . '</div>';
					comment_reply_link( array_merge( $args, array( 'depth' => $depth, 'max_depth' => $args['max_depth'] ) ), $c );
				},
			) );
			?>
		</ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php
	if ( comments_open() ) {
		comment_form( array(
			'class_form'         => 'stack mt16',
			'title_reply'        => 'Kommentar schreiben',
			'title_reply_before' => '<h2 id="reply-title" style="font-size:20px" class="mt24">',
			'title_reply_after'  => '</h2>',
			'class_submit'       => 'btn pri',
			'comment_field'      => '<label class="f">Kommentar<textarea class="in" id="comment" name="comment" rows="5" required maxlength="3000"></textarea></label>',
		) );
	}
	?>
</section>
