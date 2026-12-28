<?php
/**
 * Platzhalter für Beiträge ohne Beitragsbild: Taxi-Gelb, Logo, Kategorie-Name.
 * - Im Seiteninhalt als Inline-SVG (keine zusätzliche Datei, keine Ladezeit).
 * - Für die Social-Vorschau (og:image) als PNG aus assets/img/og-*.png.
 */

defined( 'ABSPATH' ) || exit;

/** Kategorie-Name für den Platzhalter (erste Kategorie außer „Uncategorized“, sonst „News“). */
function tm_ph_label( $post ) {
	foreach ( get_the_category( is_object( $post ) ? $post->ID : $post ) as $c ) {
		if ( 'uncategorized' !== $c->slug ) {
			return $c->name;
		}
	}
	return 'News';
}

/** Logo-Zeichen (aus assets/img/icon.svg) für eine Kreismitte und einen Radius. */
function tm_ph_icon( $cx, $cy, $r, $cid ) {
	$s = $r / 32;
	$t = 'translate(' . ( $cx - 36 * $s ) . ' ' . ( $cy - 36 * $s ) . ') scale(' . $s . ')';
	$q = '';
	foreach ( array( array( 4, 14 ), array( 20, 14 ), array( 36, 14 ), array( 52, 14 ), array( 12, 22 ), array( 28, 22 ), array( 44, 22 ), array( 60, 22 ) ) as $p ) {
		$q .= '<rect x="' . $p[0] . '" y="' . $p[1] . '" width="8" height="8"/>';
	}
	return '<g transform="' . $t . '"><clipPath id="' . $cid . '"><circle cx="36" cy="36" r="32"/></clipPath><circle cx="36" cy="36" r="32" fill="#1F1F1F"/><g clip-path="url(#' . $cid . ')" fill="#F5B800">' . $q . '</g><rect x="20" y="35" width="32" height="9" rx="3" fill="#F5B800"/><rect x="32" y="44" width="9" height="19" rx="3" fill="#F5B800"/><circle cx="36" cy="36" r="32" fill="none" stroke="#F5B800" stroke-width="3"/></g>';
}

/** Schachbrett-Streifen (Taxi-Karo) am unteren Rand. */
function tm_ph_karo( $w, $y, $size ) {
	$h = '';
	for ( $row = 0; $row < 2; $row++ ) {
		for ( $x = ( $row % 2 ) * $size; $x < $w; $x += 2 * $size ) {
			$h .= '<rect x="' . $x . '" y="' . ( $y + $row * $size ) . '" width="' . $size . '" height="' . $size . '"/>';
		}
	}
	return '<g fill="#1F1F1F">' . $h . '</g>';
}

/**
 * Platzhalter als Inline-SVG.
 * $variant: 'wide' (Karten, Aufmacher, Artikel) oder 'thumb' (kleines Vorschaubild 4:3).
 */
function tm_platzhalter( $post, $variant = 'wide' ) {
	static $n = 0;
	++$n;
	$label = tm_ph_label( $post );
	$font  = 'Arial,Helvetica,sans-serif';
	$cid   = 'tmph' . $n;
	if ( 'thumb' === $variant ) {
		$svg = '<rect width="160" height="120" fill="#F5B800"/>' . tm_ph_icon( 80, 44, 26, $cid )
			. '<text x="80" y="93" text-anchor="middle" font-family="' . $font . '" font-size="19" font-weight="700" fill="#1F1F1F">' . esc_html( $label ) . '</text>'
			. tm_ph_karo( 160, 108, 6 );
		return '<svg class="tm-ph" viewBox="0 0 160 120" preserveAspectRatio="xMidYMid slice" role="img" aria-label="' . esc_attr( 'Taximarkt ' . $label ) . '" xmlns="http://www.w3.org/2000/svg">' . $svg . '</svg>';
	}
	$len = function_exists( 'mb_strlen' ) ? mb_strlen( $label ) : strlen( $label );
	$pw  = (int) round( 56 + $len * 30 );
	$svg = '<rect width="1200" height="630" fill="#F5B800"/>'
		. tm_ph_icon( 250, 290, 130, $cid )
		. '<text x="430" y="262" font-family="' . $font . '" font-size="84" font-weight="700" letter-spacing="3" fill="#1F1F1F">TAXIMARKT</text>'
		. '<rect x="432" y="284" width="190" height="14" rx="5" fill="#1F1F1F"/>'
		. '<text x="432" y="350" font-family="' . $font . '" font-size="40" fill="#1F1F1F">Deutschland</text>'
		. '<rect x="430" y="392" width="' . $pw . '" height="76" rx="12" fill="#1F1F1F"/>'
		. '<text x="' . ( 430 + $pw / 2 ) . '" y="444" text-anchor="middle" font-family="' . $font . '" font-size="44" font-weight="700" fill="#F5B800">' . esc_html( $label ) . '</text>'
		. tm_ph_karo( 1200, 570, 30 );
	return '<svg class="tm-ph" viewBox="0 0 1200 630" preserveAspectRatio="xMidYMid slice" role="img" aria-label="' . esc_attr( 'Taximarkt ' . $label ) . '" xmlns="http://www.w3.org/2000/svg">' . $svg . '</svg>';
}

/** Karte eines Beitrags (oder einer Seite/eines Treffers in der Suche) für Listen. */
function tm_beitrag_karte( $p, $eager = false ) {
	$typ = get_post_type( $p );
	$h   = '<article class="card">';
	if ( has_post_thumbnail( $p ) ) {
		// Beiträge: ungeschnittene Größe (tm-card ist auf 4:3 zugeschnitten und schneidet 16:9-Bilder links/rechts ab).
		$h .= '<div class="ph" style="aspect-ratio:16/9">' . get_the_post_thumbnail( $p, 'post' === $typ ? 'large' : 'tm-card', array( 'alt' => '', 'loading' => $eager ? 'eager' : 'lazy', 'sizes' => '(max-width:640px) 100vw, 400px' ) ) . '</div>';
	} elseif ( 'post' === $typ ) {
		$h .= '<div class="ph" style="aspect-ratio:16/9">' . tm_platzhalter( $p ) . '</div>';
	}
	$k  = 'post' === $typ ? implode( ', ', wp_list_pluck( get_the_category( $p->ID ), 'name' ) ) : ( 'page' === $typ ? 'Seite' : get_post_type_object( $typ )->labels->singular_name );
	$h .= '<div class="bd"><span class="k">' . esc_html( $k ) . '</span>'
		. '<h2 style="font-size:17px;line-height:1.35"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h2>'
		. '<p class="meta">' . esc_html( wp_trim_words( get_the_excerpt( $p ), 22, ' …' ) ) . '</p>'
		. '<div class="ft"><span class="where">' . esc_html( get_the_date( 'd.m.Y', $p ) ) . '</span></div></div></article>';
	return $h;
}

/** PNG für die Social-Vorschau: je Kategorie, sonst allgemein. */
function tm_og_platzhalter_url( $post ) {
	$slug = 'news';
	foreach ( get_the_category( $post->ID ) as $c ) {
		if ( 'uncategorized' !== $c->slug ) {
			$slug = $c->slug;
			break;
		}
	}
	$file = '/assets/img/og-' . sanitize_file_name( $slug ) . '.png';
	if ( ! file_exists( get_template_directory() . $file ) ) {
		$file = '/assets/img/og-taximarkt.png';
	}
	return get_template_directory_uri() . $file;
}

/**
 * Social-Vorschau: Beiträge ohne Beitragsbild bekommen das Platzhalter-PNG.
 * Das Core-Plugin (seo.php) nimmt get_theme_mod( 'tm_og_image' ), wenn kein Bild da ist.
 */
add_filter( 'theme_mod_tm_og_image', function ( $v ) {
	if ( is_singular( 'post' ) && ! has_post_thumbnail( get_queried_object_id() ) ) {
		return tm_og_platzhalter_url( get_queried_object() );
	}
	return $v;
} );
