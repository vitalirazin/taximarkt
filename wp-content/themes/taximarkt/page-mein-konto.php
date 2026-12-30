<?php
/**
 * /mein-konto/ – Anmeldung/Registrierung für Gäste, Kontobereiche für Mitglieder.
 */
get_header();
$tm_sec = tm_account_section();
?>
<div class="wrap" style="padding-top:32px">
<?php if ( ! is_user_logged_in() ) : ?>
	<?php
	$tm_redirect = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ) : ''; // phpcs:ignore
	?>
	<div class="page-h" style="margin-top:0"><div><h1 style="font-size:34px"><?php echo 'lost-password' === $tm_sec ? 'Passwort vergessen' : 'Mein Konto'; ?></h1><p>Melden Sie sich an, um Anzeigen aufzugeben, Anbietern zu schreiben und Ihre Merkliste zu speichern.</p></div></div>
	<?php echo tm_notices(); // phpcs:ignore ?>
	<?php if ( 'lost-password' === $tm_sec ) : ?>
		<form method="post" class="box stack mt24" style="max-width:520px">
			<input type="hidden" name="tm_action" value="lost"><?php echo tm_nonce_field( 'lost' ); // phpcs:ignore ?><?php echo tm_guest_fields(); // phpcs:ignore ?>
			<p class="sec">Geben Sie Ihren Benutzernamen oder Ihre E-Mail-Adresse ein. Sie bekommen einen Link, mit dem Sie ein neues Passwort festlegen.</p>
			<label class="f">Benutzername oder E-Mail-Adresse<input class="in" name="user_login" required autocomplete="username"></label>
			<button class="btn pri" style="align-self:flex-start">Link senden</button>
			<a href="<?php echo esc_url( tm_url( 'konto' ) ); ?>" style="font-size:14px">Zurück zur Anmeldung</a>
		</form>
	<?php else : ?>
		<div class="cols mt24">
			<section class="box stack" style="flex:1 1 360px" aria-labelledby="login-h">
				<h2 id="login-h" style="font-size:22px">Anmelden</h2>
				<form method="post" class="stack">
					<input type="hidden" name="tm_action" value="login"><?php echo tm_nonce_field( 'login' ); // phpcs:ignore ?>
					<?php if ( $tm_redirect ) : ?><input type="hidden" name="redirect_to" value="<?php echo esc_url( $tm_redirect ); ?>"><?php endif; ?>
					<label class="f">Benutzername oder E-Mail-Adresse<input class="in" name="log" required autocomplete="username"></label>
					<label class="f">Passwort<input class="in" type="password" name="pwd" required autocomplete="current-password"></label>
					<label class="chk"><input type="checkbox" name="rememberme" value="1">Angemeldet bleiben</label>
					<button class="btn pri" style="align-self:flex-start">Anmelden</button>
					<a href="<?php echo esc_url( tm_url( 'konto', 'lost-password' ) ); ?>" style="font-size:14px">Passwort vergessen?</a>
				</form>
			</section>
			<section class="box stack" id="registrieren" style="flex:1 1 420px" aria-labelledby="reg-h">
				<h2 id="reg-h" style="font-size:22px">Neu hier? Konto anlegen</h2>
				<form method="post" class="stack">
					<input type="hidden" name="tm_action" value="register"><?php echo tm_nonce_field( 'register' ); // phpcs:ignore ?><?php echo tm_guest_fields(); // phpcs:ignore ?>
					<div class="row"><label class="f">Vorname *<input class="in" name="first_name" required autocomplete="given-name"></label><label class="f">Nachname *<input class="in" name="last_name" required autocomplete="family-name"></label></div>
					<label class="f">Telefonnummer<input class="in" type="tel" name="phone" autocomplete="tel"></label>
					<label class="f">Benutzername *<input class="in" name="user_login" required autocomplete="username" pattern="[A-Za-z0-9_.\-@]{3,60}"><small>Kann später nicht geändert werden. Bitte nicht Ihre E-Mail-Adresse verwenden.</small></label>
					<label class="f">E-Mail-Adresse *<input class="in" type="email" name="user_email" required autocomplete="email"></label>
					<div class="row"><label class="f">Passwort *<input class="in" type="password" name="pass1" required minlength="8" autocomplete="new-password"></label><label class="f">Passwort bestätigen *<input class="in" type="password" name="pass2" required minlength="8" autocomplete="new-password"></label></div>
					<label class="chk"><input type="checkbox" name="gewerblich" value="1" data-toggle="#reg-company">Ich biete gewerblich an</label>
					<label class="f" id="reg-company" hidden>Firmenname<input class="in" name="company" autocomplete="organization"></label>
					<label class="chk" style="font-size:13.5px"><input type="checkbox" name="terms" value="1" required>Ich akzeptiere die <a href="<?php echo esc_url( tm_url( 'nutzung' ) ); ?>">Nutzungsbedingungen</a> und habe die <a href="<?php echo esc_url( tm_url( 'datenschutz' ) ); ?>">Datenschutzerklärung</a> gelesen.</label>
					<button class="btn pri" style="align-self:flex-start">Konto anlegen</button>
				</form>
			</section>
		</div>
	<?php endif; ?>

<?php else : ?>
	<?php
	$tm_u      = wp_get_current_user();
	$tm_uid    = $tm_u->ID;
	$tm_unread = tm_unread_count();
	$tm_favs   = tm_get_favs();
	$tm_srch   = tm_get_searches();
	$tm_tabs   = array(
		'anzeigen'      => array( 'Meine Anzeigen', tm_url( 'konto' ) ),
		'nachrichten'   => array( 'Postfach' . ( $tm_unread ? ' (' . $tm_unread . ')' : '' ), tm_url( 'konto', 'nachrichten' ) ),
		'favourites'    => array( 'Merkliste' . ( $tm_favs ? ' (' . count( $tm_favs ) . ')' : '' ), tm_url( 'konto', 'favourites' ) ),
		'suchauftraege' => array( 'Suchaufträge' . ( $tm_srch ? ' (' . count( $tm_srch ) . ')' : '' ), tm_url( 'konto', 'suchauftraege' ) ),
		'firmenprofil'  => array( 'Firmenprofil', tm_url( 'konto', 'firmenprofil' ) ),
		'profil'        => array( 'Profil', tm_url( 'konto', 'profil' ) ),
	);
	if ( 'lost-password' === $tm_sec ) {
		$tm_sec = 'profil';
	}
	?>
	<div class="page-h" style="margin-top:0">
		<div><h1 style="font-size:34px">Hallo, <?php echo esc_html( $tm_u->first_name ? $tm_u->first_name : $tm_u->display_name ); ?></h1><p>Angemeldet als <?php echo esc_html( $tm_u->user_login ); ?> · <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Abmelden</a></p></div>
		<a class="btn pri" href="<?php echo esc_url( tm_url( 'aufgeben' ) ); ?>">Neue Anzeige</a>
	</div>
	<?php echo tm_notices(); // phpcs:ignore ?>
	<?php if ( function_exists( 'tm_mod_email_ok' ) && ! tm_mod_email_ok( $tm_u->ID ) ) : ?>
		<form method="post" class="note mt16 row" style="align-items:center;gap:8px 16px">
			<span style="flex:1 1 300px"><strong>Bitte bestätigen Sie Ihre E-Mail-Adresse.</strong> Wir haben Ihnen einen Link an <?php echo esc_html( $tm_u->user_email ); ?> geschickt. Erst danach gehen neue Anzeigen automatisch online.</span>
			<input type="hidden" name="tm_action" value="email_resend"><?php echo tm_nonce_field( 'email_resend' ); // phpcs:ignore ?>
			<button class="btn sm">Link erneut senden</button>
		</form>
	<?php endif; ?>
	<nav class="tabs tabs-scroll mt24" aria-label="Kontobereiche">
		<?php foreach ( $tm_tabs as $tm_k => $tm_t ) : ?><a href="<?php echo esc_url( $tm_t[1] ); ?>"<?php echo $tm_k === $tm_sec ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tm_t[0] ); ?></a><?php endforeach; ?>
	</nav>
	<div class="mt24">
	<?php
	switch ( $tm_sec ) :
		case 'nachrichten':
			get_template_part( 'template-parts/konto', 'postfach' );
			break;

		case 'favourites':
			$tm_ids = $tm_favs ? get_posts( array( 'post_type' => TM_PT, 'post__in' => $tm_favs, 'orderby' => 'post__in', 'posts_per_page' => 100, 'fields' => 'ids' ) ) : array();
			if ( $tm_ids ) {
				echo '<div class="grid">' . implode( '', array_map( 'tm_card', $tm_ids ) ) . '</div>'; // phpcs:ignore
			} else {
				echo '<div class="box"><h2 style="font-size:18px">Ihre Merkliste ist leer</h2><p class="sec mt8">Tippen Sie bei einer Anzeige auf das Herz, um sie hier zu sammeln.</p><a class="btn mt16" href="' . esc_url( tm_url( 'anzeigen' ) ) . '">Anzeigen ansehen</a></div>';
			}
			break;

		case 'suchauftraege':
			if ( $tm_srch ) {
				echo '<ul class="rows">';
				foreach ( $tm_srch as $tm_i => $tm_s ) {
					$tm_new = tm_search_new_hits( $tm_s['args'], $tm_s['seen'] );
					echo '<li><span style="flex:1 1 260px;min-width:0"><strong>' . esc_html( $tm_s['label'] ) . '</strong>' . ( $tm_new ? ' <span class="badge dark">' . (int) $tm_new . ' neu</span>' : '' ) . '<br><span class="muted" style="font-size:13px">gespeichert am ' . esc_html( mysql2date( 'd.m.Y', $tm_s['created'] ) ) . ' · neue Treffer kommen täglich per E-Mail</span></span>';
					echo '<span class="actions"><a class="btn sm pri" href="' . esc_url( tm_search_url( $tm_s['args'] ) ) . '">Ausführen</a><form method="post"><input type="hidden" name="tm_action" value="search_delete"><input type="hidden" name="index" value="' . (int) $tm_i . '">' . tm_nonce_field( 'search_delete' ) . '<button class="btn sm">Löschen</button></form></span></li>'; // phpcs:ignore
				}
				echo '</ul>';
			} else {
				echo '<div class="box"><h2 style="font-size:18px">Keine Suchaufträge</h2><p class="sec mt8">Speichern Sie eine Suche mit „Suchauftrag speichern“. Neue passende Anzeigen schicken wir Ihnen täglich per E-Mail.</p><a class="btn mt16" href="' . esc_url( tm_url( 'anzeigen' ) ) . '">Zur Suche</a></div>';
			}
			break;

		case 'firmenprofil':
			get_template_part( 'template-parts/konto', 'firma' );
			break;

		case 'profil':
			get_template_part( 'template-parts/konto', 'profil' );
			break;

		default:
			$tm_q = new WP_Query( array( 'post_type' => TM_PT, 'author' => $tm_uid, 'post_status' => array( 'publish', 'pending', 'draft', TM_EXPIRED ), 'posts_per_page' => 100, 'orderby' => 'date' ) );
			if ( ! $tm_q->have_posts() ) {
				echo '<div class="box"><h2 style="font-size:18px">Noch keine Anzeigen</h2><p class="sec mt8">Ihre aufgegebenen Anzeigen erscheinen hier mit ihrem Status.</p><a class="btn pri mt16" href="' . esc_url( tm_url( 'aufgeben' ) ) . '">Anzeige aufgeben</a></div>';
				break;
			}
			$tm_labels = array( 'publish' => 'Aktiv', 'pending' => 'In Prüfung', 'draft' => 'Nicht freigegeben', TM_EXPIRED => 'Abgelaufen/beendet' );
			$tm_modl   = array( 'gelb' => 'Bitte anpassen', 'rot' => 'Abgelehnt', 'email' => 'Wartet auf E-Mail-Bestätigung', 'warten' => 'In Prüfung' );
			echo '<ul class="rows">';
			foreach ( $tm_q->posts as $tm_p ) {
				$tm_id   = $tm_p->ID;
				$tm_st   = $tm_p->post_status;
				$tm_m    = get_post_meta( $tm_id, '_tm_mod', true );
				$tm_ma   = is_array( $tm_m ) && in_array( $tm_st, array( 'draft', 'pending' ), true ) && isset( $tm_modl[ $tm_m['ampel'] ] ) ? $tm_m['ampel'] : '';
				$tm_exp  = tm_get( $tm_id, 'expiry' );
				$tm_days = $tm_exp ? (int) ceil( ( strtotime( $tm_exp ) - time() ) / DAY_IN_SECONDS ) : null;
				$tm_th   = tm_listing_thumb_id( $tm_id );
				$tm_form = function ( $action, $label, $cls = 'btn sm', $confirm = '' ) use ( $tm_id ) {
					return '<form method="post"' . ( $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '><input type="hidden" name="tm_action" value="' . esc_attr( $action ) . '"><input type="hidden" name="listing_id" value="' . (int) $tm_id . '">' . tm_nonce_field( $action ) . '<button class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</button></form>';
				};
				echo '<li><span class="thumb" style="width:110px">' . ( $tm_th ? wp_get_attachment_image( $tm_th, 'thumbnail', false, array( 'alt' => '' ) ) : tm_icon( 'camera', 22 ) ) . '</span>'; // phpcs:ignore
				echo '<span style="flex:1 1 260px;min-width:0"><a href="' . esc_url( get_permalink( $tm_id ) ) . '" style="font-weight:600;text-decoration:none">' . esc_html( get_the_title( $tm_id ) ) . '</a><br>';
				echo '<span class="row" style="gap:12px;font-size:13.5px;margin-top:4px"><span class="status none ' . esc_attr( $tm_st ) . '">' . esc_html( $tm_ma ? $tm_modl[ $tm_ma ] : ( isset( $tm_labels[ $tm_st ] ) ? $tm_labels[ $tm_st ] : $tm_st ) ) . '</span>';
				echo '<span class="muted none">' . esc_html( tm_price_label( $tm_id ) ) . ' · ' . (int) tm_get( $tm_id, 'views', 0 ) . ' Aufrufe</span>';
				if ( 'publish' === $tm_st && null !== $tm_days && ! tm_get( $tm_id, 'never' ) ) {
					echo '<span class="muted none">' . tm_icon( 'clock', 14 ) . ' läuft noch ' . max( 0, $tm_days ) . ' Tage</span>'; // phpcs:ignore
				}
				echo '</span>';
				if ( 'draft' === $tm_st && tm_get( $tm_id, 'reject' ) ) {
					echo '<span class="bad" style="font-size:13px">Grund: ' . esc_html( tm_get( $tm_id, 'reject' ) ) . '</span>';
				}
				echo '</span><span class="actions">';
				if ( TM_EXPIRED === $tm_st || ( 'publish' === $tm_st && null !== $tm_days && $tm_days <= 7 && ! tm_get( $tm_id, 'never' ) ) ) {
					echo $tm_form( 'listing_renew', 'Um 30 Tage verlängern', 'btn sm pri' ); // phpcs:ignore
				}
				echo '<a class="btn sm" href="' . esc_url( add_query_arg( 'bearbeiten', $tm_id, tm_url( 'aufgeben' ) ) ) . '">' . tm_icon( 'edit', 14 ) . 'Bearbeiten</a>'; // phpcs:ignore
				if ( 'publish' === $tm_st ) {
					echo $tm_form( 'listing_end', 'Beenden' ); // phpcs:ignore
				}
				echo $tm_form( 'listing_delete', 'Löschen', 'btn sm danger', 'Anzeige mit allen Bildern endgültig löschen?' ); // phpcs:ignore
				echo '</span></li>';
			}
			echo '</ul><p class="muted mt8" style="font-size:13px">' . (int) $tm_q->found_posts . ' von ' . (int) TM_MAX_ADS . ' möglichen Anzeigen. Freigegebene Anzeigen laufen ' . (int) TM_DAYS . ' Tage.</p>';
	endswitch;
	?>
	</div>
<?php endif; ?>
</div>
<?php
get_footer();
