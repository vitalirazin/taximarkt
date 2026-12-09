<?php
/**
 * 404 – Seite nicht gefunden (abgelaufene Anzeigen bekommen 410, siehe Core-Plugin).
 */
get_header();
$tm_gone = (bool) get_query_var( 'tm_gone' );
?>
<div class="wrap" style="padding-top:48px;max-width:820px">
	<h1 style="font-size:38px"><?php echo $tm_gone ? 'Diese Anzeige ist nicht mehr online' : 'Seite nicht gefunden'; ?></h1>
	<p class="sec mt16" style="font-size:17px"><?php echo $tm_gone ? 'Die Anzeige ist abgelaufen oder wurde vom Anbieter beendet. Ähnliche Angebote finden Sie in der Suche.' : 'Die Adresse gibt es nicht (mehr). Vielleicht hilft die Suche weiter.'; ?></p>
	<form class="row mt24" action="<?php echo esc_url( tm_url( 'anzeigen' ) ); ?>" role="search">
		<label style="flex:3 1 260px"><span class="sr">Suchbegriff</span><input class="in" name="q" type="search" placeholder="Fahrzeug, Job, Betrieb …"></label>
		<button class="btn pri none">Anzeigen suchen</button>
	</form>
	<div class="row mt32">
		<a class="btn none" href="<?php echo esc_url( home_url( '/' ) ); ?>">Zur Startseite</a>
		<a class="btn none" href="<?php echo esc_url( tm_url( 'kategorien' ) ); ?>">Alle Kategorien</a>
		<a class="btn none" href="<?php echo esc_url( tm_url( 'news' ) ); ?>">News</a>
	</div>
</div>
<?php
get_footer();
