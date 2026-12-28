<?php
/**
 * Startseite (ersetzt die Elementor-Seite). Texte und Bild im Customizer → Taximarkt → Startseite.
 */
get_header();

$tm_top = get_posts( array(
	'post_type'      => TM_PT,
	'post_status'    => 'publish',
	'posts_per_page' => 4,
	'fields'         => 'ids',
	'no_found_rows'  => true,
	'meta_query'     => array( 'relation' => 'OR', array( 'key' => tm_meta_key( 'top' ), 'value' => '1' ), array( 'key' => tm_meta_key( 'featured' ), 'value' => '1' ) ),
) );
$tm_new = get_posts( array( 'post_type' => TM_PT, 'post_status' => 'publish', 'posts_per_page' => 8, 'fields' => 'ids', 'no_found_rows' => true ) );
$tm_top = array_values( array_diff( $tm_top, $tm_new ) ); // keine Dopplung mit „Neueste Anzeigen“
$tm_ad_top = tm_ad( 'leaderboard' );
$tm_ad_bb  = tm_ad( 'billboard' );
$tm_news     = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 5, 'no_found_rows' => true ) );
$tm_partners = array_slice( array_filter( tm_firmen(), function ( $p ) {
	return (bool) tm_firma_get( $p->ID, 'premium' );
} ), 0, 4 );
$tm_tabs = array(
	'fahrzeuge'       => array( 'Fahrzeuge', 'Marke, Modell oder Stichwort' ),
	'betriebsanteile' => array( 'Betriebsanteile', 'Ort oder Stichwort' ),
	'jobs'            => array( 'Jobs', 'z. B. Nachtschicht, Teilzeit' ),
	'dienstleister'   => array( 'Dienstleister', 'z. B. Werkstatt, Steuerberatung' ),
	'teile'           => array( 'Teile & Sonstiges', 'z. B. Taxameter, Dachzeichen' ),
);
$tm_hero = get_theme_mod( 'tm_hero_image' );
?>
<?php $tm_nt = tm_notices(); if ( $tm_nt || $tm_ad_top ) : ?><div class="wrap" style="padding-top:16px"><?php echo $tm_nt . $tm_ad_top; // phpcs:ignore ?></div><?php endif; ?>

<section class="wrap hero">
	<div class="txt">
		<p class="over"><?php echo esc_html( get_theme_mod( 'tm_hero_over', 'Marktplatz der Taxibranche' ) ); ?></p>
		<h1><?php echo esc_html( get_theme_mod( 'tm_hero_title', 'Fahrzeuge, Betriebsanteile & Fahrer an einem Ort.' ) ); ?></h1>
		<p class="lead"><?php echo esc_html( get_theme_mod( 'tm_hero_lead', 'Für Taxiunternehmen, Selbstständige und Fahrer – mit geprüften Anzeigen und Branchen-News.' ) ); ?></p>
		<form class="search" role="search" action="<?php echo esc_url( tm_url( 'anzeigen' ) ); ?>">
			<div class="tabs" role="radiogroup" aria-label="Bereich">
				<?php $tm_first = true; foreach ( $tm_tabs as $tm_k => $tm_t ) : ?>
					<label><input type="radio" name="bereich" value="<?php echo esc_attr( $tm_k ); ?>" data-ph="<?php echo esc_attr( $tm_t[1] ); ?>"<?php checked( $tm_first ); ?>><?php echo esc_html( $tm_t[0] ); ?></label>
				<?php $tm_first = false; endforeach; ?>
			</div>
			<div class="row" style="gap:8px">
				<label style="flex:3 1 220px"><span class="sr">Suchbegriff</span><input class="in" name="q" type="search" placeholder="<?php echo esc_attr( $tm_tabs['fahrzeuge'][1] ); ?>" data-home-q></label>
				<label><span class="sr">PLZ oder Ort</span><input class="in" name="ort" placeholder="PLZ oder Ort"></label>
				<button class="btn pri" style="flex:0 0 auto">Suchen</button>
			</div>
		</form>
		<ul class="trust">
			<li><?php echo tm_icon( 'check' ); // phpcs:ignore ?>Anzeigen werden vor Veröffentlichung geprüft</li>
			<li><?php echo tm_icon( 'check' ); // phpcs:ignore ?>Standard-Anzeigen kostenlos</li>
			<li><?php echo tm_icon( 'check' ); // phpcs:ignore ?>Gewerbliche Anbieter gekennzeichnet</li>
		</ul>
	</div>
	<div class="pic">
		<?php if ( $tm_hero ) : ?>
			<?php echo tm_hero_img( $tm_hero, get_theme_mod( 'tm_hero_alt', '' ) ); // phpcs:ignore ?>
		<?php endif; ?>
	</div>
</section>

<?php if ( $tm_new ) : ?>
<section class="wrap home-new">
	<div class="sec-h"><h2>Neueste Anzeigen</h2><?php echo tm_more( tm_url( 'anzeigen' ), 'Alle Anzeigen' ); // phpcs:ignore ?></div>
	<div class="grid mt16"><?php $tm_lcp = true; foreach ( $tm_new as $tm_id ) { $tm_hat = (bool) tm_listing_thumb_id( $tm_id ); echo tm_card( $tm_id, $tm_lcp && $tm_hat ); $tm_lcp = $tm_lcp && ! $tm_hat; /* erstes Anzeigenbild = LCP auf dem Handy */ } // phpcs:ignore ?></div>
	<?php echo tm_sort_note(); // phpcs:ignore ?>
</section>
<?php endif; ?>

<section class="wrap mt48">
	<div class="sec-h"><h2>Kategorien</h2><?php echo tm_more( tm_url( 'kategorien' ), 'Alle Kategorien' ); // phpcs:ignore ?></div>
	<div class="areas mt16">
		<?php foreach ( tm_grouped_cats() as $tm_aid => $tm_g ) : ?>
			<div><h3><a href="<?php echo esc_url( 'dienstleister' === $tm_aid ? tm_url( 'dienstl' ) : tm_area_url( $tm_aid ) ); ?>"><?php echo esc_html( $tm_g['area']['name'] ); ?></a></h3><ul>
				<?php foreach ( $tm_g['terms'] as $tm_t ) : ?>
					<li><a href="<?php echo esc_url( get_term_link( $tm_t ) ); ?>"><span><?php echo esc_html( $tm_t->name ); ?></span><?php if ( $tm_t->description ) : ?><small><?php echo esc_html( wp_trim_words( $tm_t->description, 6, '…' ) ); ?></small><?php endif; ?></a></li>
				<?php endforeach; ?>
			</ul></div>
		<?php endforeach; ?>
	</div>
</section>

<section class="band mt48"><div class="wrap" style="padding-top:32px;padding-bottom:32px">
	<div class="sec-h"><h2>Für Unternehmen</h2><p class="sec">Inserieren, Personal finden und sichtbar werden.</p></div>
	<div class="bizgrid mt16">
		<?php
		$tm_biz = array(
			array( 'Gewerblich inserieren', 'Fahrzeuge und Betriebsanteile mit Firmenangaben anbieten.', tm_url( 'aufgeben' ) ),
			array( 'Personal finden', 'Stellenanzeigen für Fahrerinnen und Fahrer schalten.', tm_url( 'aufgeben' ) ),
			array( 'Firmenprofil anlegen', 'Im Dienstleister-Verzeichnis gefunden werden.', tm_url( 'konto', 'firmenprofil' ) ),
			array( 'Buchhaltung automatisieren', 'Schichtabrechnung, TSE, E-Rechnung und Lohn – mit Rechnern.', TM_AUTO_SICHTBAR ? tm_url( 'auto' ) : '' ),
			array( 'Werben', 'Banner, Premium-Platzierung und Sponsoring.', tm_url( 'werben' ) ),
		);
		$tm_biz = array_filter( $tm_biz, function ( $b ) {
			return '' !== $b[2];
		} );
		foreach ( $tm_biz as $tm_b ) :
			?>
			<a class="biz" href="<?php echo esc_url( $tm_b[2] ); ?>"><span style="display:flex;justify-content:space-between;gap:12px"><strong><?php echo esc_html( $tm_b[0] ); ?></strong><?php echo tm_icon( 'arrow' ); // phpcs:ignore ?></span><span class="sec" style="font-size:13.5px"><?php echo esc_html( $tm_b[1] ); ?></span></a>
		<?php endforeach; ?>
	</div>
</div></section>

<?php if ( $tm_top ) : ?>
<section class="wrap mt48">
	<div class="sec-h"><div style="display:flex;gap:12px;align-items:baseline;flex-wrap:wrap"><h2>Top-Anzeigen</h2><span class="muted" style="font-size:13px">Hervorgehobene Anzeigen</span></div><?php echo tm_more( tm_url( 'anzeigen' ), 'Alle Anzeigen' ); // phpcs:ignore ?></div>
	<div class="grid mt24"><?php foreach ( $tm_top as $tm_id ) { echo tm_card( $tm_id ); } // phpcs:ignore ?></div>
	<?php echo tm_sort_note(); // phpcs:ignore ?>
</section>
<?php endif; ?>

<?php if ( $tm_ad_bb ) : ?><div class="wrap mt48"><?php echo $tm_ad_bb; // phpcs:ignore ?></div><?php endif; ?>

<?php if ( $tm_news ) : $tm_f = array_shift( $tm_news ); ?>
<section class="wrap mt48">
	<div class="sec-h"><h2>Branchen-News</h2>
		<div class="row" style="flex:0 1 auto;gap:16px;align-items:center">
			<div class="seg" role="group" aria-label="Nach Zielgruppe">
				<?php foreach ( array( 'fahrer' => 'Fahrer', 'selbststaendige' => 'Selbstständige', 'unternehmer' => 'Unternehmer' ) as $tm_slug => $tm_l ) : $tm_cat = get_category_by_slug( $tm_slug ); if ( ! $tm_cat ) { continue; } ?>
					<a href="<?php echo esc_url( get_category_link( $tm_cat ) ); ?>"><?php echo esc_html( $tm_l ); ?></a>
				<?php endforeach; ?>
			</div>
			<?php echo tm_more( tm_url( 'news' ), 'Alle News' ); // phpcs:ignore ?>
		</div>
	</div>
	<div class="news-top mt24">
		<article>
			<div class="wide-img"><?php echo has_post_thumbnail( $tm_f ) ? get_the_post_thumbnail( $tm_f, 'large', array( 'alt' => '', 'loading' => 'lazy' ) ) : tm_platzhalter( $tm_f ); // phpcs:ignore ?></div>
			<span class="muted mt8" style="font-size:12.5px"><?php echo esc_html( implode( ', ', wp_list_pluck( get_the_category( $tm_f->ID ), 'name' ) ) ); ?></span>
			<h3 style="font-size:26px;line-height:1.25"><a class="stretch" href="<?php echo esc_url( get_permalink( $tm_f ) ); ?>" style="text-decoration:none"><?php echo esc_html( get_the_title( $tm_f ) ); ?></a></h3>
			<p class="sec" style="font-size:16px"><?php echo esc_html( get_the_excerpt( $tm_f ) ); ?></p>
			<span class="muted" style="font-size:13px"><?php echo esc_html( get_the_date( 'd.m.Y', $tm_f ) ); ?></span>
		</article>
		<?php if ( $tm_news ) : ?>
		<ul class="list">
			<?php foreach ( $tm_news as $tm_n ) : ?>
				<li><?php if ( has_post_thumbnail( $tm_n ) ) : // Ungeschnittenes 16:9-Bild statt quadratischem Ausschnitt. ?><span class="thumb" style="width:112px;aspect-ratio:16/9"><?php echo get_the_post_thumbnail( $tm_n, 'medium', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '112px' ) ); ?></span><?php else : ?><span class="thumb" style="width:96px"><?php echo tm_platzhalter( $tm_n, 'thumb' ); // phpcs:ignore ?></span><?php endif; ?><span style="display:flex;flex-direction:column;gap:4px;min-width:0"><a class="stretch" href="<?php echo esc_url( get_permalink( $tm_n ) ); ?>" style="font-weight:600;line-height:1.4;text-decoration:none"><?php echo esc_html( get_the_title( $tm_n ) ); ?></a><span class="muted" style="font-size:12.5px"><?php echo esc_html( get_the_date( 'd.m.Y', $tm_n ) ); ?></span></span></li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( $tm_partners ) : ?>
<section class="wrap mt48">
	<div class="sec-h"><h2>Dienstleister mit Taxi-Erfahrung</h2><?php echo tm_more( tm_url( 'dienstl' ), 'Zum Verzeichnis' ); // phpcs:ignore ?></div>
	<div class="grid mt24"><?php foreach ( $tm_partners as $tm_p ) { echo tm_firma_card( $tm_p ); } // phpcs:ignore ?></div>
	<p class="muted mt8" style="font-size:12.5px">Premium-Einträge sind bezahlte Platzierungen.</p>
</section>
<?php endif; ?>

<?php
echo tm_newsletter_box(); // phpcs:ignore
get_footer();
