<?php
/**
 * Konto › Postfach: Liste der Unterhaltungen bzw. eine Unterhaltung (?thread=).
 */
$tm_uid    = get_current_user_id();
$tm_thread = isset( $_GET['thread'] ) ? preg_replace( '/[^a-z0-9\-]/', '', sanitize_text_field( wp_unslash( $_GET['thread'] ) ) ) : ''; // phpcs:ignore

$tm_partner_name = function ( $id ) {
	$u = get_userdata( $id );
	return $u ? $u->display_name : 'Gelöschtes Konto';
};

if ( $tm_thread ) :
	$tm_msgs = tm_thread_messages( $tm_thread, $tm_uid );
	if ( ! $tm_msgs ) {
		echo '<p class="note bad">Diese Unterhaltung gibt es nicht.</p><p class="mt16"><a href="' . esc_url( tm_url( 'konto', 'nachrichten' ) ) . '">Zurück zum Postfach</a></p>';
		return;
	}
	tm_thread_mark_read( $tm_thread, $tm_uid );
	wp_cache_delete( 'tm_unread_' . $tm_uid, 'tm' );
	$tm_first   = $tm_msgs[0];
	$tm_partner = (int) ( (int) $tm_first->sender === $tm_uid ? $tm_first->recipient : $tm_first->sender );
	$tm_ref     = (int) $tm_first->ref_id;
	?>
	<p><a href="<?php echo esc_url( tm_url( 'konto', 'nachrichten' ) ); ?>"><?php echo tm_icon( 'prev', 14 ); // phpcs:ignore ?> Alle Unterhaltungen</a></p>
	<div class="box mt16 stack">
		<div>
			<h2 style="font-size:19px"><?php echo esc_html( $tm_partner_name( $tm_partner ) ); ?></h2>
			<?php if ( $tm_ref && get_post_status( $tm_ref ) ) : ?>
				<p class="muted" style="font-size:14px">zu <a href="<?php echo esc_url( get_permalink( $tm_ref ) ); ?>"><?php echo esc_html( get_the_title( $tm_ref ) ); ?></a></p>
			<?php endif; ?>
		</div>
		<ul class="msgs" data-scroll-end>
			<?php foreach ( $tm_msgs as $tm_m ) : ?>
				<li class="<?php echo (int) $tm_m->sender === $tm_uid ? 'me' : ''; ?>">
					<span class="muted" style="font-size:12.5px"><?php echo esc_html( (int) $tm_m->sender === $tm_uid ? 'Sie' : $tm_partner_name( (int) $tm_m->sender ) ); ?> · <?php echo esc_html( get_date_from_gmt( $tm_m->created, 'd.m.Y H:i' ) ); ?></span>
					<p><?php echo esc_html( $tm_m->body ); ?></p>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( get_userdata( $tm_partner ) ) : ?>
			<form method="post" class="stack">
				<input type="hidden" name="tm_action" value="msg_reply"><input type="hidden" name="thread" value="<?php echo esc_attr( $tm_thread ); ?>"><?php echo tm_nonce_field( 'msg_reply' ); // phpcs:ignore ?>
				<label class="f">Antwort<textarea class="in" name="text" rows="4" required minlength="2" maxlength="4000"></textarea></label>
				<button class="btn pri" style="align-self:flex-start"><?php echo tm_icon( 'mail', 16 ); // phpcs:ignore ?>Senden</button>
			</form>
		<?php else : ?>
			<p class="muted">Das Konto Ihres Gegenübers wurde gelöscht. Antworten ist nicht mehr möglich.</p>
		<?php endif; ?>
	</div>
	<?php
	return;
endif;

$tm_threads = tm_threads( $tm_uid );
if ( ! $tm_threads ) {
	echo '<div class="box"><h2 style="font-size:18px">Noch keine Nachrichten</h2><p class="sec mt8">Wenn Sie einem Anbieter schreiben oder jemand auf Ihre Anzeige antwortet, erscheint die Unterhaltung hier. Bei neuen Nachrichten bekommen Sie eine E-Mail (abschaltbar im Profil).</p></div>';
	return;
}
echo '<ul class="rows">';
foreach ( $tm_threads as $tm_t ) {
	$tm_url = add_query_arg( 'thread', $tm_t->thread, tm_url( 'konto', 'nachrichten' ) );
	echo '<li><span class="avatar none" aria-hidden="true">' . esc_html( tm_initials( $tm_partner_name( $tm_t->partner ) ) ) . '</span>';
	echo '<span style="flex:1 1 260px;min-width:0"><a class="stretch" href="' . esc_url( $tm_url ) . '" style="text-decoration:none;font-weight:' . ( $tm_t->unread ? '700' : '600' ) . '">' . esc_html( $tm_partner_name( $tm_t->partner ) ) . '</a>';
	if ( $tm_t->unread ) {
		echo ' <span class="badge dark">' . (int) $tm_t->unread . ' neu</span>';
	}
	echo '<br><span class="muted" style="font-size:13.5px">' . esc_html( tm_thread_title( $tm_t->thread, (int) $tm_t->ref_id ) ) . ' · ' . esc_html( wp_trim_words( $tm_t->body, 14, ' …' ) ) . '</span></span>';
	echo '<span class="muted none" style="font-size:13px">' . esc_html( get_date_from_gmt( $tm_t->created, 'd.m.Y' ) ) . '</span></li>';
}
echo '</ul>';
