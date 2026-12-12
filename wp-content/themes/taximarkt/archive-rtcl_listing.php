<?php
/**
 * Anzeigenliste mit Filter: /alle-anzeigen/, /listing-category/<slug>/, /listing-location/<slug>/.
 * Filter arbeiten ohne JavaScript (GET-Formular); JS sendet nur bei Änderung automatisch ab.
 */
get_header();

global $wp_query;
$tm_a     = tm_search_args();
$tm_term  = ( is_tax( TM_TAX_CAT ) || is_tax( TM_TAX_LOC ) ) ? get_queried_object() : null;
$tm_cat   = is_tax( TM_TAX_CAT ) ? $tm_term : ( $tm_a['cats'] ? get_term_by( 'slug', $tm_a['cats'][0], TM_TAX_CAT ) : null );
$tm_areaid = $tm_cat ? tm_cat_meta( $tm_cat->slug )['area'] : $tm_a['bereich'];
$tm_area  = $tm_areaid ? tm_areas()[ $tm_areaid ] : null;
$tm_title = $tm_term ? ( is_tax( TM_TAX_LOC ) ? 'Anzeigen in ' . $tm_term->name : $tm_term->name ) : ( $tm_cat ? $tm_cat->name : ( $tm_area ? $tm_area['name'] : ( $tm_a['q'] ? 'Suche: „' . $tm_a['q'] . '“' : 'Alle Anzeigen' ) ) );
$tm_total = (int) $wp_query->found_posts;
$tm_paged = max( 1, (int) get_query_var( 'paged' ) );
$tm_pages = (int) $wp_query->max_num_pages;
$tm_typ   = $tm_cat ? tm_cat_meta( $tm_cat->slug )['typ'] : '';
$tm_veh   = ! $tm_cat || 'fahrzeug' === $tm_typ || 'fahrzeuge' === $tm_areaid;
$tm_base  = $tm_term ? get_term_link( $tm_term ) : tm_url( 'anzeigen' );
$tm_firmen = ( $tm_cat && 'dienst' === $tm_typ ) ? array_filter( tm_firmen(), function ( $p ) use ( $tm_cat ) {
	return tm_firma_get( $p->ID, 'cat' ) === $tm_cat->slug;
} ) : array();

// aktive Filter als entfernbare Chips
$tm_chips = array();
$tm_rm    = function ( $keys ) {
	return remove_query_arg( array_merge( (array) $keys, array( 'paged' ) ) );
};
if ( $tm_a['q'] ) {
	$tm_chips[] = array( '„' . $tm_a['q'] . '“', $tm_rm( 'q' ) );
}
if ( $tm_a['ort'] ) {
	$tm_chips[] = array( 'Ort: ' . $tm_a['ort'], $tm_rm( 'ort' ) );
}
if ( $tm_a['pmin'] || $tm_a['pmax'] ) {
	$tm_chips[] = array( 'Preis ' . ( $tm_a['pmin'] ? $tm_a['pmin'] : 0 ) . '–' . ( $tm_a['pmax'] ? $tm_a['pmax'] : '∞' ) . ' €', $tm_rm( array( 'pmin', 'pmax' ) ) );
}
if ( $tm_a['antrieb'] ) {
	$tm_chips[] = array( 'Antrieb: ' . implode( ', ', $tm_a['antrieb'] ), $tm_rm( 'antrieb' ) );
}
if ( $tm_a['seller'] ) {
	$tm_chips[] = array( 'privat' === $tm_a['seller'] ? 'Privat' : 'Gewerblich', $tm_rm( 'seller' ) );
}
if ( $tm_a['foto'] ) {
	$tm_chips[] = array( 'Mit Foto', $tm_rm( 'foto' ) );
}
$tm_ids = wp_list_pluck( $wp_query->posts, 'ID' );
?>
<div class="wrap">
	<?php echo tm_crumb_html(); // phpcs:ignore ?>
	<?php echo tm_notices(); // phpcs:ignore ?>
	<div class="page-h">
		<div>
			<h1><?php echo esc_html( $tm_title ); ?></h1>
			<p class="nums"><?php echo esc_html( $tm_total . ( 1 === $tm_total ? ' Anzeige' : ' Anzeigen' ) . ( $tm_firmen ? ' · ' . count( $tm_firmen ) . ' Dienstleister' : '' ) . ( $tm_pages > 1 ? ' · Seite ' . $tm_paged . ' von ' . $tm_pages : '' ) ); ?></p>
			<?php if ( $tm_term && $tm_term->description && 1 === $tm_paged ) : ?><p><?php echo esc_html( $tm_term->description ); ?></p><?php endif; ?>
		</div>
		<div class="row" style="flex:0 1 auto;gap:8px;align-items:flex-end">
			<form class="f" action="<?php echo esc_url( $tm_base ); ?>" data-autosubmit>
				<?php foreach ( $_GET as $tm_k => $tm_v ) : if ( in_array( $tm_k, array( 'sort', 'paged', 'tm_msg' ), true ) ) { continue; } // phpcs:ignore ?>
					<?php foreach ( (array) $tm_v as $tm_vv ) : ?><input type="hidden" name="<?php echo esc_attr( is_array( $tm_v ) ? $tm_k . '[]' : $tm_k ); ?>" value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $tm_vv ) ) ); ?>"><?php endforeach; ?>
				<?php endforeach; ?>
				<label class="f">Sortieren<select class="in" name="sort" style="min-width:210px">
					<?php foreach ( tm_sort_options() as $tm_k => $tm_l ) : ?><option value="<?php echo esc_attr( $tm_k ); ?>"<?php selected( $tm_a['sort'], $tm_k ); ?>><?php echo esc_html( $tm_l ); ?></option><?php endforeach; ?>
				</select></label>
				<noscript><button class="btn sm">OK</button></noscript>
			</form>
			<?php if ( is_user_logged_in() ) : ?>
				<form method="post"><input type="hidden" name="tm_action" value="search_save"><?php echo tm_nonce_field( 'search_save' ); // phpcs:ignore ?>
					<input type="hidden" name="query" value="<?php echo esc_attr( home_url( add_query_arg( array() ) ) ); ?>">
					<?php if ( $tm_cat ) : ?><input type="hidden" name="context_cat" value="<?php echo esc_attr( $tm_cat->slug ); ?>"><?php endif; ?>
					<button class="btn"><?php echo tm_icon( 'bell' ); // phpcs:ignore ?>Suchauftrag speichern</button></form>
			<?php else : ?>
				<a class="btn" rel="nofollow" href="<?php echo esc_url( tm_url( 'konto' ) ); ?>"><?php echo tm_icon( 'bell' ); // phpcs:ignore ?>Suchauftrag speichern</a>
			<?php endif; ?>
		</div>
	</div>

	<button type="button" class="btn block mfilter-btn mt16" data-filter-toggle aria-expanded="false" aria-controls="filter"><?php echo tm_icon( 'grid', 16 ); // phpcs:ignore ?>Filter<?php echo $tm_chips ? ' (' . count( $tm_chips ) . ' aktiv)' : ''; ?></button>

	<div class="cols mt24">
		<aside class="side filt" id="filter" style="flex:1 1 260px;max-width:100%" aria-label="Filter">
			<form class="box stack" action="<?php echo esc_url( tm_url( 'anzeigen' ) ); ?>" style="padding:20px" role="search">
				<div style="display:flex;justify-content:space-between;align-items:baseline"><h2 style="font-size:16px">Filter</h2><a class="sec" href="<?php echo esc_url( $tm_base ); ?>" style="font-size:14px">Zurücksetzen</a></div>
				<label class="f">Suchbegriff<input class="in" name="q" type="search" value="<?php echo esc_attr( $tm_a['q'] ); ?>"></label>
				<label class="f">Kategorie<select class="in" name="rtcl_category"><?php echo tm_cat_options( $tm_cat ? $tm_cat->slug : '' ); // phpcs:ignore ?></select></label>
				<?php if ( ! $tm_cat && $tm_a['bereich'] ) : ?><input type="hidden" name="bereich" value="<?php echo esc_attr( $tm_a['bereich'] ); ?>"><?php endif; ?>
				<label class="f">PLZ oder Ort<input class="in" name="ort" value="<?php echo esc_attr( $tm_a['ort'] ); ?>" placeholder="z. B. 20095 oder Hamburg"></label>
				<?php if ( is_tax( TM_TAX_LOC ) ) : ?><input type="hidden" name="rtcl_location" value="<?php echo esc_attr( $tm_term->slug ); ?>"><?php endif; ?>
				<fieldset><legend>Preis in Euro</legend><div class="row" style="gap:8px">
					<label class="f" style="flex:1 1 80px;font-weight:400">von<input class="in" name="pmin" inputmode="numeric" value="<?php echo esc_attr( $tm_a['pmin'] ); ?>"></label>
					<label class="f" style="flex:1 1 80px;font-weight:400">bis<input class="in" name="pmax" inputmode="numeric" value="<?php echo esc_attr( $tm_a['pmax'] ); ?>"></label>
				</div></fieldset>
				<?php if ( $tm_veh ) : ?>
					<fieldset class="stack" style="gap:8px"><legend>Antrieb</legend>
						<?php foreach ( array( 'Hybrid', 'Elektro', 'Diesel', 'Benzin' ) as $tm_x ) : ?>
							<label class="chk"><input type="checkbox" name="antrieb[]" value="<?php echo esc_attr( $tm_x ); ?>"<?php checked( in_array( $tm_x, $tm_a['antrieb'], true ) ); ?>><?php echo esc_html( $tm_x ); ?></label>
						<?php endforeach; ?>
					</fieldset>
				<?php endif; ?>
				<fieldset class="stack" style="gap:8px"><legend>Anbieter</legend>
					<?php foreach ( array( '' => 'Alle', 'privat' => 'Privat', 'gewerblich' => 'Gewerblich' ) as $tm_k => $tm_l ) : ?>
						<label class="chk"><input type="radio" name="seller" value="<?php echo esc_attr( $tm_k ); ?>"<?php checked( $tm_a['seller'], $tm_k ); ?>><?php echo esc_html( $tm_l ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<label class="chk"><input type="checkbox" name="foto" value="1"<?php checked( '1', $tm_a['foto'] ); ?>>Nur mit Foto</label>
				<?php if ( 'neu' !== $tm_a['sort'] ) : ?><input type="hidden" name="sort" value="<?php echo esc_attr( $tm_a['sort'] ); ?>"><?php endif; ?>
				<button class="btn pri block">Ergebnisse anzeigen</button>
			</form>
			<?php echo tm_ad( 'sky' ); // phpcs:ignore ?>
		</aside>

		<div class="main" style="flex:4 1 560px;display:flex;flex-direction:column;gap:20px">
			<?php if ( $tm_chips ) : ?>
				<div class="row" style="gap:8px;align-items:center"><span class="muted" style="flex:none;font-size:13px">Aktive Filter:</span>
					<?php foreach ( $tm_chips as $tm_c ) : ?><a class="chip" href="<?php echo esc_url( $tm_c[1] ); ?>" aria-label="Filter entfernen: <?php echo esc_attr( $tm_c[0] ); ?>"><?php echo esc_html( $tm_c[0] ); ?><?php echo tm_icon( 'x', 14 ); // phpcs:ignore ?></a><?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( $tm_firmen && 1 === $tm_paged ) : ?>
				<section><h2 style="font-size:18px">Dienstleister in dieser Kategorie</h2><div class="grid mt16"><?php foreach ( $tm_firmen as $tm_p ) { echo tm_firma_card( $tm_p ); } // phpcs:ignore ?></div></section>
				<?php if ( $tm_ids ) : ?><h2 style="font-size:18px">Angebote</h2><?php endif; ?>
			<?php endif; ?>

			<?php if ( $tm_ids ) : ?>
				<div class="grid"><?php foreach ( array_slice( $tm_ids, 0, 6 ) as $tm_i => $tm_id ) { echo tm_card( $tm_id, 0 === $tm_i ); } // phpcs:ignore ?></div>
				<?php if ( count( $tm_ids ) > 6 ) : ?>
					<?php echo tm_ad( 'leaderboard' ); // phpcs:ignore ?>
					<div class="grid"><?php foreach ( array_slice( $tm_ids, 6 ) as $tm_id ) { echo tm_card( $tm_id ); } // phpcs:ignore ?></div>
				<?php endif; ?>
				<nav class="pager" aria-label="Seiten"><?php echo paginate_links( array( 'prev_text' => 'Zurück', 'next_text' => 'Weiter', 'mid_size' => 1 ) ); // phpcs:ignore ?></nav>
				<?php echo tm_sort_note(); // phpcs:ignore ?>
			<?php elseif ( ! $tm_firmen ) : ?>
				<div class="box"><h2 style="font-size:18px">Keine Anzeigen gefunden</h2><p class="sec mt8">Ändern Sie die Filter oder speichern Sie einen Suchauftrag – neue Treffer schicken wir Ihnen per E-Mail.</p>
					<div class="row mt16" style="gap:8px"><a class="btn none" href="<?php echo esc_url( $tm_base ); ?>">Filter zurücksetzen</a><a class="btn pri none" href="<?php echo esc_url( tm_url( 'aufgeben' ) ); ?>">Gesuch aufgeben</a></div></div>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php
get_footer();
