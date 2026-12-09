<?php
/**
 * /dienstleister/ – Verzeichnis der Firmenprofile (Premium zuerst), Filter nach Branche, Ort und Stichwort.
 */
get_header();
$tm_cats   = tm_areas()['dienstleister']['cats'];
$tm_branch = isset( $_GET['branche'] ) ? sanitize_title( wp_unslash( $_GET['branche'] ) ) : ''; // phpcs:ignore
$tm_q      = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore
$tm_ort    = isset( $_GET['ort'] ) ? sanitize_text_field( wp_unslash( $_GET['ort'] ) ) : ''; // phpcs:ignore
$tm_all    = tm_firmen();
$tm_list   = array_values( array_filter( $tm_all, function ( $p ) use ( $tm_branch, $tm_q, $tm_ort ) {
	if ( $tm_branch && tm_firma_get( $p->ID, 'cat' ) !== $tm_branch ) {
		return false;
	}
	if ( $tm_ort ) {
		$place = tm_firma_get( $p->ID, 'plz' ) . ' ' . tm_firma_get( $p->ID, 'place' );
		if ( false === mb_stripos( $place, $tm_ort ) ) {
			return false;
		}
	}
	if ( $tm_q ) {
		$hay = $p->post_title . ' ' . $p->post_content . ' ' . tm_firma_get( $p->ID, 'tags' ) . ' ' . tm_firma_get( $p->ID, 'services' );
		if ( false === mb_stripos( $hay, $tm_q ) ) {
			return false;
		}
	}
	return true;
} ) );
$tm_names = array();
foreach ( array_keys( $tm_cats ) as $tm_slug ) {
	$tm_t                 = get_term_by( 'slug', $tm_slug, TM_TAX_CAT );
	$tm_names[ $tm_slug ] = $tm_t ? $tm_t->name : ucwords( str_replace( '-', ' ', $tm_slug ) );
}
?>
<div class="wrap" style="padding-top:20px">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<div class="page-h">
		<div><h1>Dienstleister mit Taxi-Erfahrung</h1><p>Werkstätten, Gutachter, Versicherungen, Kanzleien und Steuerberatung, die sich mit der Taxibranche auskennen.</p></div>
		<a class="btn" href="<?php echo esc_url( tm_url( 'konto', 'firmenprofil' ) ); ?>">Firmenprofil anlegen</a>
	</div>
	<?php if ( have_posts() ) : the_post(); if ( trim( get_the_content() ) ) : ?><div class="prose mt16" style="max-width:820px"><?php the_content(); ?></div><?php endif; endif; ?>

	<form class="box row mt24" style="align-items:flex-end" role="search">
		<label class="f">Branche<select class="in" name="branche"><option value="">Alle Branchen</option><?php foreach ( $tm_names as $tm_s => $tm_n ) : ?><option value="<?php echo esc_attr( $tm_s ); ?>"<?php selected( $tm_branch, $tm_s ); ?>><?php echo esc_html( $tm_n ); ?></option><?php endforeach; ?></select></label>
		<label class="f">PLZ oder Ort<input class="in" name="ort" value="<?php echo esc_attr( $tm_ort ); ?>"></label>
		<label class="f">Stichwort<input class="in" name="q" type="search" value="<?php echo esc_attr( $tm_q ); ?>" placeholder="z. B. Taxameter, Hybrid"></label>
		<button class="btn pri none">Filtern</button>
	</form>

	<p class="muted mt24" style="font-size:14px"><?php echo count( $tm_list ); ?> von <?php echo count( $tm_all ); ?> Dienstleistern<?php echo ( $tm_branch || $tm_q || $tm_ort ) ? ' · <a href="' . esc_url( tm_url( 'dienstl' ) ) . '">Filter zurücksetzen</a>' : ''; // phpcs:ignore ?></p>
	<?php if ( $tm_list ) : ?>
		<div class="grid mt16"><?php foreach ( $tm_list as $tm_p ) { echo tm_firma_card( $tm_p ); } // phpcs:ignore ?></div>
		<p class="muted mt8" style="font-size:12.5px">Premium-Einträge sind bezahlte Platzierungen und stehen oben.</p>
	<?php else : ?>
		<div class="box mt16"><h2 style="font-size:18px">Keine Dienstleister gefunden</h2><p class="sec mt8">Ändern Sie die Filter oder sehen Sie sich passende <a href="<?php echo esc_url( tm_area_url( 'dienstleister' ) ); ?>">Anzeigen von Dienstleistern</a> an.</p></div>
	<?php endif; ?>

	<section class="box mt48" style="background:var(--soft);display:flex;flex-wrap:wrap;gap:16px 32px;justify-content:space-between;align-items:center">
		<div style="flex:1 1 380px"><h2 style="font-size:20px">Sie bieten Leistungen für Taxiunternehmen an?</h2><p class="sec mt8">Legen Sie kostenlos ein Firmenprofil an. Mit Premium stehen Sie ganz oben und auf der Startseite.</p></div>
		<div class="row" style="flex:0 1 auto"><a class="btn pri none" href="<?php echo esc_url( tm_url( 'konto', 'firmenprofil' ) ); ?>">Profil anlegen</a><a class="btn none" href="<?php echo esc_url( tm_url( 'werben' ) ); ?>">Premium &amp; Werbung</a></div>
	</section>
</div>
<?php
get_footer();
