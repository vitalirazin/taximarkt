<?php
/**
 * Fußbereich + mobile Navigation unten.
 */
defined( 'ABSPATH' ) || exit;
$tm_logged = is_user_logged_in();
$tm_favs   = $tm_logged ? count( tm_get_favs() ) : 0;
$tm_col    = function ( $title, $links ) {
	echo '<nav aria-label="' . esc_attr( $title ) . '"><h2>' . esc_html( $title ) . '</h2><ul>';
	foreach ( $links as $l ) {
		echo '<li><a href="' . esc_url( $l[1] ) . '"' . ( ! empty( $l[2] ) ? ' rel="nofollow"' : '' ) . '>' . esc_html( $l[0] ) . '</a></li>';
	}
	echo '</ul></nav>';
};
?>
</main>
<footer class="ft-main">
	<div class="wrap ft-grid">
		<div class="stack" style="gap:12px">
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Taximarkt Deutschland – Startseite"><img class="logo-full" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo.svg' ); ?>" width="149" height="44" alt="Taximarkt Deutschland" loading="lazy"></a>
			<p class="sec" style="font-size:14px">Marktplatz und Branchen-News für Taxiunternehmen, Selbstständige und Fahrer.</p>
		</div>
		<?php
		$tm_col( 'Anzeigen', array(
			array( 'Fahrzeuge', tm_area_url( 'fahrzeuge' ) ),
			array( 'Betriebsanteile', tm_area_url( 'betriebsanteile' ) ),
			array( 'Jobs', tm_area_url( 'jobs' ) ),
			array( 'Teile & Sonstiges', tm_area_url( 'teile' ) ),
			array( 'Alle Kategorien', tm_url( 'kategorien' ) ),
		) );
		$tm_col( 'Für Unternehmen', array_values( array_filter( array(
			array( 'Anzeige aufgeben', tm_url( 'aufgeben' ), 1 ),
			TM_AUTO_SICHTBAR ? array( 'Automatisierung', tm_url( 'auto' ) ) : null,
			array( 'Firmenprofil anlegen', tm_url( 'konto', 'firmenprofil' ), 1 ),
			array( 'Dienstleister-Verzeichnis', tm_url( 'dienstl' ) ),
			array( 'Mediadaten', tm_url( 'werben' ) ),
			array( 'Branchen-News', tm_url( 'news' ) ),
		) ) ) );
		if ( has_nav_menu( 'footer_service' ) ) {
			echo '<nav aria-label="Service"><h2>Service</h2>';
			wp_nav_menu( array( 'theme_location' => 'footer_service', 'container' => false, 'depth' => 1 ) );
			echo '</nav>';
		} else {
			$tm_col( 'Service', array(
				array( 'Hilfe & FAQ', tm_url( 'hilfe' ) ),
				array( 'Kontakt', tm_url( 'kontakt' ) ),
				array( 'Mein Konto', tm_url( 'konto' ), 1 ),
				array( 'Merkliste', tm_url( 'konto', 'favourites' ), 1 ),
			) );
		}
		if ( has_nav_menu( 'footer_legal' ) ) {
			echo '<nav aria-label="Rechtliches"><h2>Rechtliches</h2>';
			wp_nav_menu( array( 'theme_location' => 'footer_legal', 'container' => false, 'depth' => 1 ) );
			echo '</nav>';
		} else {
			$tm_col( 'Rechtliches', array(
				array( 'Impressum', tm_url( 'impressum' ) ),
				array( 'Datenschutz', tm_url( 'datenschutz' ) ),
				array( 'Nutzungsbedingungen', tm_url( 'nutzung' ) ),
				array( 'Widerrufsbelehrung', home_url( '/widerrufsbelehrung/' ) ),
				array( 'Bildnachweis', tm_url( 'bildnachweis' ) ),
			) );
		}
		?>
	</div>
	<div class="ft-bot"><div class="wrap"><span>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></span><span>Bezahlte Platzierungen sind als „Werbung“ gekennzeichnet.</span></div></div>
</footer>
<nav class="bnav" aria-label="Schnellzugriff">
	<?php
	$tm_b = function ( $url, $icon, $label, $on, $badge = 0, $cls = '' ) {
		echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $cls . ( $on ? ' on' : '' ) ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '><span class="bn-i">' . tm_icon( $icon, 24 ) . ( $badge ? '<b class="bn-badge">' . (int) $badge . '</b>' : '' ) . '</span><span>' . esc_html( $label ) . '</span></a>'; // phpcs:ignore
	};
	$tm_b( home_url( '/' ), 'home', 'Start', is_front_page() );
	$tm_b( tm_url( 'anzeigen' ), 'search', 'Suchen', is_post_type_archive( TM_PT ) || is_tax( TM_TAX_CAT ) || is_singular( TM_PT ) );
	$tm_b( tm_url( 'aufgeben' ), 'plus', 'Inserieren', is_page( 'anzeige-aufgeben' ), 0, 'bn-cta' );
	$tm_b( tm_url( 'konto', 'favourites' ), 'heart', 'Merkliste', is_page( 'mein-konto' ) && 'favourites' === tm_account_section(), $tm_favs );
	$tm_b( tm_url( 'konto' ), 'user', $tm_logged ? 'Konto' : 'Anmelden', is_page( 'mein-konto' ) && 'favourites' !== tm_account_section(), $tm_logged ? tm_unread_count() : 0 );
	?>
</nav>
<?php wp_footer(); ?>
</body>
</html>
