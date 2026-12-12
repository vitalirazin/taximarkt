<?php
/**
 * Anbieter-Seite: alle aktiven Anzeigen eines Mitglieds (noindex, siehe Core-Plugin).
 * Zeigt nur den öffentlichen Namen, keine Kontaktdaten.
 */
get_header();
$tm_a   = get_queried_object();
$tm_ids = get_posts( array( 'post_type' => TM_PT, 'post_status' => 'publish', 'author' => $tm_a->ID, 'posts_per_page' => 48, 'fields' => 'ids' ) );
$tm_f   = tm_user_firma( $tm_a->ID );
?>
<div class="wrap" style="padding-top:20px">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<div class="page-h"><div><h1><?php echo esc_html( $tm_a->display_name ); ?></h1><p>Mitglied seit <?php echo esc_html( mysql2date( 'F Y', $tm_a->user_registered ) ); ?> · <?php echo count( $tm_ids ); ?> aktive Anzeige<?php echo 1 === count( $tm_ids ) ? '' : 'n'; ?></p></div>
		<?php if ( $tm_f && 'publish' === $tm_f->post_status ) : ?><a class="btn" href="<?php echo esc_url( get_permalink( $tm_f ) ); ?>">Firmenprofil ansehen</a><?php endif; ?>
	</div>
	<?php if ( $tm_ids ) : ?>
		<div class="grid mt32"><?php foreach ( $tm_ids as $tm_id ) { echo tm_card( $tm_id ); } // phpcs:ignore ?></div>
		<?php echo tm_sort_note(); // phpcs:ignore ?>
	<?php else : ?>
		<p class="sec mt32">Derzeit keine aktiven Anzeigen.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
