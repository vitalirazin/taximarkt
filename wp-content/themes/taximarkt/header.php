<?php
/**
 * Kopfbereich: Servicezeile, Logo, Hauptnavigation mit Mega-Menü (ohne JS über <details>),
 * Suche (mobil), Aktionen, Icon-Leiste der Bereiche.
 */
defined( 'ABSPATH' ) || exit;
$tm_logged = is_user_logged_in();
$tm_favs   = $tm_logged ? count( tm_get_favs() ) : 0;
$tm_unread = $tm_logged ? tm_unread_count() : 0;
$tm_area   = tm_current_area();
// „Aktuell“: neuester Beitrag der Kategorie News (nicht die Ratgeber aus „Info“), sonst der neueste Beitrag.
$tm_latest = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 1, 'no_found_rows' => true, 'category_name' => 'news' ) );
if ( ! $tm_latest ) {
	$tm_latest = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 1, 'no_found_rows' => true ) );
}
$tm_groups = tm_grouped_cats();
$tm_auto   = TM_AUTO_SICHTBAR ? get_page_by_path( 'automatisierung' ) : null; // vorerst ausgeblendet (inc/weiterleitungen.php)
$tm_autos  = $tm_auto ? get_pages( array( 'parent' => $tm_auto->ID, 'sort_column' => 'menu_order,post_title' ) ) : array();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#111418">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#inhalt">Zum Inhalt springen</a>
<header class="hd">
	<div class="hd-bar"><div class="wrap">
		<?php if ( $tm_latest ) : ?>
			<a class="hd-news" href="<?php echo esc_url( get_permalink( $tm_latest[0] ) ); ?>"><b>Aktuell</b><span><?php echo esc_html( get_the_title( $tm_latest[0] ) ); ?></span><?php echo tm_icon( 'chev', 14 ); // phpcs:ignore ?></a>
		<?php else : ?>
			<span class="hd-news"><b>Taximarkt-Deutschland.de</b><span>Der Marktplatz der Taxibranche</span></span>
		<?php endif; ?>
		<nav class="hd-svc" aria-label="Service"><a href="<?php echo esc_url( tm_url( 'werben' ) ); ?>">Mediadaten</a><a href="<?php echo esc_url( tm_url( 'konto', 'firmenprofil' ) ); ?>">Für Dienstleister</a><a href="<?php echo esc_url( tm_url( 'hilfe' ) ); ?>">Hilfe</a></nav>
		<?php echo tm_lang_switcher( 'hd-lang' ); // phpcs:ignore ?>
	</div></div>
	<div class="wrap hd-row">
		<?php if ( has_custom_logo() ) : ?>
			<?php the_custom_logo(); ?>
		<?php else : ?>
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?> – Startseite"><img class="logo-full" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo.svg' ); ?>" width="149" height="44" alt="Taximarkt Deutschland"></a>
		<?php endif; ?>
		<nav class="hd-nav" aria-label="Hauptnavigation">
			<details data-mega>
				<summary class="<?php echo ( is_post_type_archive( TM_PT ) || is_tax( TM_TAX_CAT ) || is_singular( TM_PT ) || is_page( 'kategorien' ) ) ? 'on' : ''; ?>">Anzeigen<?php echo tm_icon( 'down', 14 ); // phpcs:ignore ?></summary>
				<div class="mega"><div class="wrap">
					<?php foreach ( $tm_groups as $tm_aid => $tm_g ) : ?>
						<div><h3><?php echo esc_html( $tm_g['area']['name'] ); ?></h3><ul>
							<?php foreach ( $tm_g['terms'] as $tm_t ) : ?>
								<li><a href="<?php echo esc_url( get_term_link( $tm_t ) ); ?>"><?php echo esc_html( $tm_t->name ); ?></a></li>
							<?php endforeach; ?>
						</ul></div>
					<?php endforeach; ?>
					<div style="border-left:1px solid var(--line);padding-left:24px;display:flex;flex-direction:column;gap:10px">
						<p class="sec" style="font-size:14px">Gewerblich inserieren oder ein Firmenprofil anlegen.</p>
						<a href="<?php echo esc_url( tm_url( 'aufgeben' ) ); ?>" style="font-weight:500">Anzeige aufgeben</a>
						<a href="<?php echo esc_url( tm_url( 'anzeigen' ) ); ?>" style="font-weight:500">Alle Anzeigen</a>
						<a href="<?php echo esc_url( tm_url( 'kategorien' ) ); ?>" style="font-weight:500">Alle Kategorien</a>
					</div>
				</div></div>
			</details>
			<?php if ( $tm_auto ) : ?>
				<?php if ( $tm_autos ) : ?>
					<details data-mega>
						<summary class="<?php echo is_page( 'automatisierung' ) || ( is_page() && in_array( $tm_auto->ID, get_post_ancestors( get_queried_object_id() ), true ) ) ? 'on' : ''; ?>">Automatisierung<?php echo tm_icon( 'down', 14 ); // phpcs:ignore ?></summary>
						<div class="mega"><div class="wrap">
							<div><h3>Überblick</h3><ul><li><a href="<?php echo esc_url( get_permalink( $tm_auto ) ); ?>">Automatisierung &amp; Check</a></li><li><a href="<?php echo esc_url( get_permalink( $tm_auto ) ); ?>#beratung">Beratung anfragen</a></li></ul></div>
							<div style="grid-column:span 3"><h3>Themen</h3><ul style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:9px 20px">
								<?php foreach ( $tm_autos as $tm_p ) : ?>
									<li><a href="<?php echo esc_url( get_permalink( $tm_p ) ); ?>"><?php echo esc_html( $tm_p->post_title ); ?></a></li>
								<?php endforeach; ?>
							</ul></div>
						</div></div>
					</details>
				<?php else : ?>
					<a href="<?php echo esc_url( get_permalink( $tm_auto ) ); ?>" class="<?php echo is_page( 'automatisierung' ) ? 'on' : ''; ?>">Automatisierung</a>
				<?php endif; ?>
			<?php endif; ?>
			<a href="<?php echo esc_url( tm_url( 'dienstl' ) ); ?>" class="<?php echo ( is_page( 'dienstleister' ) || is_singular( 'tm_firma' ) ) ? 'on' : ''; ?>">Dienstleister</a>
			<a href="<?php echo esc_url( tm_url( 'news' ) ); ?>" class="<?php echo ( is_home() || is_singular( 'post' ) || is_category() ) ? 'on' : ''; ?>">News</a>
			<a href="<?php echo esc_url( tm_url( 'werben' ) ); ?>" class="<?php echo is_page( 'werben' ) ? 'on' : ''; ?>">Werben</a>
		</nav>
		<form class="hd-search" role="search" action="<?php echo esc_url( tm_url( 'anzeigen' ) ); ?>">
			<?php echo tm_icon( 'search', 18 ); // phpcs:ignore ?><label class="sr" for="hd-q">Suchbegriff</label>
			<input id="hd-q" name="q" type="search" placeholder="Taxi, Job, Werkstatt …" enterkeyhint="search" value="<?php echo esc_attr( tm_search_args()['q'] ); ?>">
		</form>
		<div class="hd-act">
			<?php echo tm_lang_icon_button(); // phpcs:ignore ?>
			<a class="icon-btn" href="<?php echo esc_url( tm_url( 'anzeigen' ) ); ?>" aria-label="Anzeigen durchsuchen"><?php echo tm_icon( 'search', 18 ); // phpcs:ignore ?></a>
			<a class="icon-btn" href="<?php echo esc_url( tm_url( 'konto', 'favourites' ) ); ?>" aria-label="Merkliste, <?php echo (int) $tm_favs; ?> Einträge" rel="nofollow"><?php echo tm_icon( 'heart', 18 ); // phpcs:ignore ?><span class="cnt" data-fav-count<?php echo $tm_favs ? '' : ' hidden'; ?>><?php echo (int) $tm_favs; ?></span></a>
			<?php if ( $tm_logged ) : ?>
				<a class="icon-btn" href="<?php echo esc_url( tm_url( 'konto', 'nachrichten' ) ); ?>" aria-label="Postfach, <?php echo (int) $tm_unread; ?> ungelesen"><?php echo tm_icon( 'mail', 18 ); // phpcs:ignore ?><?php if ( $tm_unread ) : ?><span class="cnt"><?php echo (int) $tm_unread; ?></span><?php endif; ?></a>
			<?php endif; ?>
			<a class="btn hd-login" href="<?php echo esc_url( tm_url( 'konto' ) ); ?>" style="border:0" rel="nofollow"><?php echo $tm_logged ? 'Mein Konto' : 'Anmelden'; ?></a>
			<a class="btn pri hd-cta" href="<?php echo esc_url( tm_url( 'aufgeben' ) ); ?>" rel="nofollow">Anzeige aufgeben</a>
			<button type="button" class="icon-btn burger" data-menu aria-expanded="false" aria-controls="drawer" aria-label="Menü öffnen"><?php echo tm_icon( 'menu', 20 ); // phpcs:ignore ?></button>
		</div>
	</div>
	<nav class="drawer" id="drawer" aria-label="Menü">
		<?php $tm_lang = tm_lang_switcher( 'dr-lang' ); ?>
		<?php if ( $tm_lang ) : ?>
			<h3>Sprache</h3>
			<?php echo $tm_lang; // phpcs:ignore ?>
		<?php endif; ?>
		<h3>Anzeigen</h3>
		<ul>
			<?php foreach ( $tm_groups as $tm_aid => $tm_g ) : ?>
				<li><a href="<?php echo esc_url( tm_area_url( $tm_aid ) ); ?>"><?php echo esc_html( $tm_g['area']['name'] ); ?><small><?php echo esc_html( implode( ', ', wp_list_pluck( $tm_g['terms'], 'name' ) ) ); ?></small></a></li>
			<?php endforeach; ?>
			<li><a href="<?php echo esc_url( tm_url( 'kategorien' ) ); ?>">Alle Kategorien</a></li>
		</ul>
		<ul class="mt16">
			<?php if ( $tm_auto ) : ?><li><a href="<?php echo esc_url( get_permalink( $tm_auto ) ); ?>">Automatisierung</a></li><?php endif; ?>
			<li><a href="<?php echo esc_url( tm_url( 'dienstl' ) ); ?>">Dienstleister</a></li>
			<li><a href="<?php echo esc_url( tm_url( 'news' ) ); ?>">News</a></li>
			<li><a href="<?php echo esc_url( tm_url( 'werben' ) ); ?>">Werben</a></li>
			<li><a href="<?php echo esc_url( tm_url( 'konto', 'favourites' ) ); ?>">Merkliste<?php echo $tm_favs ? ' (' . (int) $tm_favs . ')' : ''; ?></a></li>
			<?php if ( $tm_logged ) : ?><li><a href="<?php echo esc_url( tm_url( 'konto', 'nachrichten' ) ); ?>">Postfach<?php echo $tm_unread ? ' (' . (int) $tm_unread . ' neu)' : ''; ?></a></li><?php endif; ?>
			<li><a href="<?php echo esc_url( tm_url( 'hilfe' ) ); ?>">Hilfe</a></li>
		</ul>
		<div class="stack mt24" style="gap:8px"><a class="btn pri block" href="<?php echo esc_url( tm_url( 'aufgeben' ) ); ?>">Anzeige aufgeben</a><a class="btn block" href="<?php echo esc_url( tm_url( 'konto' ) ); ?>"><?php echo $tm_logged ? 'Mein Konto' : 'Anmelden'; ?></a></div>
	</nav>
</header>
<?php
$tm_ico = array(
	array( 'fahrzeuge', 'Fahrzeuge', 'car', tm_area_url( 'fahrzeuge' ) ),
	array( 'betriebsanteile', 'Betriebsanteile', 'betrieb', tm_area_url( 'betriebsanteile' ) ),
	array( 'jobs', 'Jobs', 'job', tm_area_url( 'jobs' ) ),
	array( 'dienstleister', 'Dienstleister', 'wrench', tm_url( 'dienstl' ) ),
	array( 'teile', 'Teile', 'gear', tm_area_url( 'teile' ) ),
);
if ( $tm_auto ) {
	$tm_ico[] = array( 'automatisierung', 'Automatisierung', 'bolt', get_permalink( $tm_auto ) );
}
$tm_ico[] = array( 'news', 'News', 'news', tm_url( 'news' ) );
$tm_ico[] = array( 'werben', 'Werben', 'mega', tm_url( 'werben' ) );
$tm_ico[] = array( 'alle', 'Alle', 'grid', tm_url( 'kategorien' ) );
?>
<nav class="icobar" aria-label="Bereiche"><div class="wrap"><ul>
	<?php
	foreach ( $tm_ico as $tm_x ) :
		$tm_on = $tm_area === $tm_x[0]
			|| ( 'dienstleister' === $tm_x[0] && ( is_page( 'dienstleister' ) || is_singular( 'tm_firma' ) ) )
			|| ( 'news' === $tm_x[0] && ( is_home() || is_singular( 'post' ) || is_category() ) )
			|| ( 'automatisierung' === $tm_x[0] && is_page( 'automatisierung' ) )
			|| ( 'werben' === $tm_x[0] && is_page( 'werben' ) )
			|| ( 'alle' === $tm_x[0] && is_page( 'kategorien' ) );
		?>
		<li><a href="<?php echo esc_url( $tm_x[3] ); ?>"<?php echo $tm_on ? ' class="on" aria-current="page"' : ''; ?>><span class="ico"><?php echo tm_icon( $tm_x[2], 24 ); // phpcs:ignore ?></span><span class="lbl"><?php echo $tm_x[1]; // phpcs:ignore -- fester Text ?></span></a></li>
	<?php endforeach; ?>
</ul></div></nav>
<main id="inhalt">
