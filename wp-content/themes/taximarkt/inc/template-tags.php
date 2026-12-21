<?php
/**
 * Bausteine für Templates: Icons, Brotkrumen, Karten, Werbeflächen, Newsletter.
 */

defined( 'ABSPATH' ) || exit;

/** Sprachumschalter des aktiven Übersetzungs-Plugins (TranslatePress oder GTranslate), sonst leer. */
function tm_lang_switcher( $class ) {
	if ( shortcode_exists( 'language-switcher' ) ) {
		$html = do_shortcode( '[language-switcher]' );
	} elseif ( shortcode_exists( 'gtranslate' ) ) {
		return tm_lang_switcher_gt( $class ); // eigene Auswahl, lädt Google erst nach der Wahl (inc/legal.php)
	} else {
		return '';
	}
	return $html ? '<div class="' . esc_attr( $class ) . '">' . $html . '</div>' : '';
}

/** Inline-SVG-Icons (aus dem Prototyp). */
function tm_icon( $name, $size = 16, $fill = false ) {
	static $p = array(
		'arrow'   => 'M5 12h14M13 6l6 6-6 6',
		'chev'    => 'M9 6l6 6-6 6',
		'prev'    => 'M15 6l-6 6 6 6',
		'down'    => 'M6 9l6 6 6-6',
		'search'  => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-4-4',
		'heart'   => 'M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z',
		'check'   => 'M5 12l5 5L20 7',
		'x'       => 'M6 6l12 12M18 6L6 18',
		'menu'    => 'M4 7h16M4 12h16M4 17h16',
		'globe'   => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z',
		'info'    => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 11v5M12 8h.01',
		'pin'     => 'M12 21s-6-5.6-6-11a6 6 0 0 1 12 0c0 5.4-6 11-6 11zM12 8a2 2 0 1 0 0 4 2 2 0 0 0 0-4z',
		'camera'  => 'M4 8h3l2-3h6l2 3h3v11H4zM12 10a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z',
		'job'     => 'M4 8h16v11H4zM9 8V5h6v3M4 13h16',
		'betrieb' => 'M4 21V8l8-4 8 4v13M9 21v-5h6v5',
		'flag'    => 'M5 21V4M5 4h11l-2 4 2 4H5',
		'user'    => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
		'bell'    => 'M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0',
		'upload'  => 'M12 16V4M7 9l5-5 5 5M4 16v4h16v-4',
		'mail'    => 'M3 6h18v12H3zM3 7l9 6 9-6',
		'edit'    => 'M4 20h4L19 9l-4-4L4 16zM14 6l4 4',
		'star'    => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z',
		'clock'   => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 2',
		'bolt'    => 'M13 2L4 14h7l-1 8 9-12h-7z',
		'car'     => 'M5 17h14v-5l-2-5H7l-2 5zM5 12h14M7.5 17v2M16.5 17v2M8 14.5h.01M16 14.5h.01',
		'wrench'  => 'M14.7 6.3a4 4 0 0 0-5.4 5.4L4 17l3 3 5.3-5.3a4 4 0 0 0 5.4-5.4l-2.4 2.4-2.6-.6-.6-2.6z',
		'gear'    => 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1L7 17M17 7l2.1-2.1',
		'news'    => 'M4 5h13v14H6a2 2 0 0 1-2-2zM17 9h3v8a2 2 0 0 1-2 2M8 9h5M8 13h5M8 16h3',
		'mega'    => 'M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15 9a3 3 0 0 1 0 6M18 6a7 7 0 0 1 0 12',
		'grid'    => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
		'home'    => 'M3 11l9-7 9 7v9h-6v-6H9v6H3z',
		'plus'    => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 8v8M8 12h8',
		'chat'    => 'M4 5h16v11H9l-5 4zM8 9h8M8 12h5',
		'phone'   => 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2',
		'print'   => 'M7 9V3h10v6M7 17H4v-7h16v7h-3M7 14h10v7H7z',
		'share'   => 'M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM8.6 13.5l6.8 4M15.4 6.5l-6.8 4',
		'eye'     => 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
	);
	$d = isset( $p[ $name ] ) ? $p[ $name ] : $p['info'];
	return '<svg class="ic" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" aria-hidden="true"' . ( $fill ? ' style="fill:currentColor"' : '' ) . '><path d="' . $d . '"/></svg>';
}

function tm_typ_icon( $typ ) {
	$m = array( 'job' => 'job', 'jobgesuch' => 'user', 'betrieb' => 'betrieb', 'gesuch' => 'search', 'dienst' => 'wrench', 'teil' => 'gear' );
	return isset( $m[ $typ ] ) ? $m[ $typ ] : 'car';
}

function tm_initials( $name ) {
	$w = preg_split( '/\s+/', trim( preg_replace( '/[^\p{L} ]/u', '', $name ) ) );
	$o = '';
	foreach ( array_slice( array_filter( $w ), 0, 2 ) as $x ) {
		$o .= mb_strtoupper( mb_substr( $x, 0, 1 ) );
	}
	return $o ? $o : 'T';
}

function tm_more( $url, $label ) {
	return '<a class="more" href="' . esc_url( $url ) . '">' . esc_html( $label ) . tm_icon( 'arrow' ) . '</a>';
}

/* ---------------------------------------------------------- Brotkrumen */

/** Brotkrumen als Liste [Titel, URL]; letzter Eintrag ohne URL. Auch für JSON-LD genutzt. */
function tm_breadcrumbs() {
	$c = array( array( 'Startseite', home_url( '/' ) ) );
	if ( is_front_page() ) {
		return array();
	}
	if ( is_singular( TM_PT ) ) {
		$id  = get_queried_object_id();
		$cat = tm_listing_cat( $id );
		$c[] = array( 'Anzeigen', tm_url( 'anzeigen' ) );
		if ( $cat ) {
			$c[] = array( $cat->name, get_term_link( $cat ) );
		}
		$c[] = array( get_the_title( $id ), '' );
	} elseif ( is_tax( TM_TAX_CAT ) || is_tax( TM_TAX_LOC ) ) {
		$t   = get_queried_object();
		$c[] = array( 'Anzeigen', tm_url( 'anzeigen' ) );
		foreach ( array_reverse( get_ancestors( $t->term_id, $t->taxonomy ) ) as $a ) {
			$at  = get_term( $a, $t->taxonomy );
			$c[] = array( $at->name, get_term_link( $at ) );
		}
		$c[] = array( $t->name, '' );
	} elseif ( is_post_type_archive( TM_PT ) ) {
		$c[] = array( 'Anzeigen', '' );
	} elseif ( is_singular( 'tm_firma' ) ) {
		$c[] = array( 'Dienstleister', tm_url( 'dienstl' ) );
		$c[] = array( get_the_title(), '' );
	} elseif ( is_singular( 'post' ) ) {
		$c[] = array( 'News', tm_url( 'news' ) );
		$cats = get_the_category();
		if ( $cats ) {
			$c[] = array( $cats[0]->name, get_category_link( $cats[0] ) );
		}
		$c[] = array( get_the_title(), '' );
	} elseif ( is_category() ) {
		$c[] = array( 'News', tm_url( 'news' ) );
		$c[] = array( single_cat_title( '', false ), '' );
	} elseif ( is_home() ) {
		$c[] = array( 'News', '' );
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $a ) {
			$c[] = array( get_the_title( $a ), get_permalink( $a ) );
		}
		$c[] = array( get_the_title(), '' );
	} elseif ( is_author() ) {
		$c[] = array( 'Anbieter: ' . get_the_author_meta( 'display_name', get_queried_object_id() ), '' );
	} elseif ( is_search() ) {
		$c[] = array( 'Suche', '' );
	} elseif ( is_404() ) {
		$c[] = array( 'Seite nicht gefunden', '' );
	}
	return $c;
}

function tm_crumb_html() {
	$c = tm_breadcrumbs();
	if ( count( $c ) < 2 ) {
		return '';
	}
	$h = '<nav class="crumb" aria-label="Brotkrümelnavigation">';
	foreach ( $c as $i => $x ) {
		$h .= ( $i ? '<span aria-hidden="true">/</span>' : '' );
		$h .= $x[1] ? '<a href="' . esc_url( $x[1] ) . '">' . esc_html( $x[0] ) . '</a>' : '<span aria-current="page">' . esc_html( $x[0] ) . '</span>';
	}
	return $h . '</nav>';
}

/* ---------------------------------------------------------- Karten */

function tm_fav_button( $id, $class = 'fav' ) {
	$on = is_user_logged_in() && tm_is_fav( $id );
	if ( ! is_user_logged_in() ) {
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( add_query_arg( 'redirect_to', rawurlencode( get_permalink( $id ) ), tm_url( 'konto' ) ) ) . '" aria-label="Zum Merken anmelden" rel="nofollow">' . tm_icon( 'heart', 18 ) . '</a>';
	}
	return '<form method="post" style="display:contents"><input type="hidden" name="tm_action" value="fav"><input type="hidden" name="listing" value="' . (int) $id . '">' . tm_nonce_field( 'fav' )
		. '<button type="submit" class="' . esc_attr( $class ) . '" data-fav="' . (int) $id . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '" aria-label="' . ( $on ? 'Von der Merkliste entfernen' : 'Auf die Merkliste' ) . '">' . tm_icon( 'heart', 18 ) . ( 'fav' === $class ? '' : '<span>' . ( $on ? 'Gemerkt' : 'Merken' ) . '</span>' ) . '</button></form>';
}

function tm_listing_meta_line( $id ) {
	$typ = tm_listing_typ( $id );
	if ( 'fahrzeug' === $typ ) {
		$km = tm_get( $id, 'km' );
		return implode( ' · ', array_filter( array( tm_get( $id, 'ez' ), is_numeric( $km ) ? number_format_i18n( (float) $km ) . ' km' : '', tm_get( $id, 'antrieb' ) ) ) );
	}
	if ( 'betrieb' === $typ && tm_get( $id, 'genehm' ) ) {
		$n = (int) tm_get( $id, 'genehm' );
		return $n . ( 1 === $n ? ' Genehmigung' : ' Genehmigungen' );
	}
	if ( in_array( $typ, array( 'job', 'jobgesuch' ), true ) ) {
		return implode( ' · ', array_filter( array( tm_get( $id, 'schicht' ), tm_get( $id, 'arbeitszeit' ) ) ) );
	}
	return '';
}

/**
 * Wichtigste Fahrzeugdaten für die Karte (EZ, km, Antrieb, Getriebe, Leistung, HU).
 * Nutzt eigene Felder und alte Classified-Listing-Zusatzfelder (über das Label).
 */
function tm_card_facts( $id ) {
	if ( ! in_array( tm_listing_typ( $id ), array( 'fahrzeug', 'gesuch', 'betrieb' ), true ) ) {
		return array();
	}
	$cache = wp_cache_get( 'tm_cf_' . $id, 'taximarkt' );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	// Ältere Anzeigen: Angaben stehen nur im Text („Baujahr: 2023“, „Kilometerstand: 180.000 km“, „TÜV … bis 2028“).
	$text  = wp_strip_all_tags( str_replace( array( '<br>', '<br />', '</p>', '<li>', '</li>' ), "\n", (string) get_post_field( 'post_content', $id ) ) );
	$found = array();
	if ( preg_match( '/(?:TÜV|HU)[^\n]{0,30}?bis\s+(\d{1,2}[\/.]\d{2,4}|\d{4})/iu', $text, $m ) ) {
		$found[] = array( 'HU', $m[1] );
	}
	if ( preg_match_all( '/^[\s\-•*]*(Erstzulassung|Baujahr|EZ|Kilometerstand|Km-Stand|Laufleistung|Antrieb|Kraftstoff|Getriebe|Leistung|HU|TÜV)\s*[:\-–]\s*([^\n]{1,40})$/imu', $text, $mm, PREG_SET_ORDER ) ) {
		foreach ( $mm as $m ) {
			$found[] = array( $m[1], trim( $m[2], " \t.;," ) );
		}
	}
	$rules = array(
		'ez'       => array( '/erstzul|baujahr|^ez\b|zulassung/i', 'EZ %s' ),
		'km'       => array( '/kilomet|km-?stand|laufleist|^km\b/i', '%s' ),
		'antrieb'  => array( '/antrieb|kraftstoff|treibstoff/i', '%s' ),
		'getriebe' => array( '/getriebe|schaltung/i', '%s' ),
		'leistung' => array( '/leistung|^ps\b|^kw\b/i', '%s' ),
		'hu'       => array( '/^hu\b|tüv|hauptunters/i', 'HU %s' ),
	);
	$out = array();
	foreach ( array_merge( tm_listing_facts( $id ), $found ) as $f ) {
		list( $label, $val ) = $f;
		$val = trim( wp_strip_all_tags( (string) $val ) );
		if ( '' === $val ) {
			continue;
		}
		foreach ( $rules as $k => $r ) {
			if ( isset( $out[ $k ] ) || ! preg_match( $r[0], $label ) ) {
				continue;
			}
			if ( 'km' === $k ) {
				$num = preg_replace( '/[^\d]/', '', $val );
				$val = ( '' !== $num && ! preg_match( '/km/i', $val ) ) ? number_format_i18n( (float) $num ) . ' km' : $val;
			}
			$out[ $k ] = sprintf( $r[1], $val );
			break;
		}
	}
	$res = array_values( array_filter( array_replace( array_fill_keys( array_keys( $rules ), '' ), $out ) ) );
	wp_cache_set( 'tm_cf_' . $id, $res, 'taximarkt' );
	return $res;
}

/** Anzeigen-Karte (Raster). */
function tm_card( $id, $lcp = false ) {
	$cat   = tm_listing_cat( $id );
	$typ   = tm_listing_typ( $id );
	$thumb = tm_listing_thumb_id( $id );
	$facts = tm_card_facts( $id );
	$meta  = ( $facts && 'betrieb' !== $typ ) ? '' : tm_listing_meta_line( $id );
	$img   = $thumb ? wp_get_attachment_image( $thumb, 'tm-card', false, array_merge( array( 'alt' => '', 'loading' => $lcp ? 'eager' : 'lazy', 'decoding' => 'async', 'sizes' => '(max-width:640px) 100vw, 300px' ), $lcp ? array( 'fetchpriority' => 'high' ) : array() ) ) : tm_icon( tm_typ_icon( $typ ), 30 );
	ob_start();
	?>
	<article class="card">
		<div class="ph"><?php echo $img; // phpcs:ignore ?>
			<?php if ( tm_is_top( $id ) ) : ?><span class="tag badge dark">Top</span><?php endif; ?>
			<?php echo tm_fav_button( $id ); // phpcs:ignore ?>
		</div>
		<div class="bd">
			<span class="k"><?php echo esc_html( ( $cat ? $cat->name . ' · ' : '' ) . ( 'gewerblich' === tm_seller_type( $id ) ? 'Gewerblich' : 'Privat' ) ); ?></span>
			<h3><a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></h3>
			<?php if ( $facts ) : ?><ul class="cfacts" aria-label="Fahrzeugdaten"><?php foreach ( $facts as $tm_f ) : ?><li><?php echo esc_html( $tm_f ); ?></li><?php endforeach; ?></ul><?php endif; ?>
			<?php if ( $meta ) : ?><p class="meta"><?php echo esc_html( $meta ); ?></p><?php endif; ?>
			<div class="ft"><span class="price"><?php echo esc_html( tm_price_label( $id ) ); ?></span><span class="where"><?php echo esc_html( tm_listing_place( $id ) . ' · ' . tm_rel_date( $id ) ); ?></span></div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/** Anzeigen-Zeile (Liste). */
function tm_row( $id ) {
	$cat   = tm_listing_cat( $id );
	$thumb = tm_listing_thumb_id( $id );
	return '<li><span class="thumb">' . ( $thumb ? wp_get_attachment_image( $thumb, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : tm_icon( tm_typ_icon( tm_listing_typ( $id ) ), 20 ) ) . '</span>'
		. '<span style="flex:1 1 240px;min-width:0;display:flex;flex-direction:column;gap:2px"><a class="stretch" href="' . esc_url( get_permalink( $id ) ) . '" style="font-weight:500;text-decoration:none">' . esc_html( get_the_title( $id ) ) . '</a>'
		. ( tm_card_facts( $id ) ? '<span class="sec" style="font-size:13px">' . esc_html( implode( ' · ', tm_card_facts( $id ) ) ) . '</span>' : '' )
		. '<span class="muted" style="font-size:13px">' . esc_html( ( $cat ? $cat->name . ' · ' : '' ) . tm_listing_place( $id ) . ' · ' . tm_rel_date( $id ) ) . '</span></span>'
		. '<span class="nums" style="flex:none;font-weight:600">' . esc_html( tm_price_label( $id ) ) . '</span></li>';
}

/** Sterne-Anzeige. */
function tm_stars( $avg ) {
	$r = round( $avg * 2 ) / 2;
	$h = '';
	for ( $i = 1; $i <= 5; $i++ ) {
		$h .= '<span style="color:' . ( $i <= $r + 0.5 ? '#B7791F' : 'var(--line2)' ) . '">' . tm_icon( 'star', 15, $i <= $r ) . '</span>';
	}
	return '<span aria-label="' . esc_attr( number_format_i18n( $avg, 1 ) ) . ' von 5 Sternen" style="display:inline-flex;gap:1px;vertical-align:-2px">' . $h . '</span>';
}

/** Firmen-Karte. */
function tm_firma_card( $p ) {
	$cat = get_term_by( 'slug', tm_firma_get( $p->ID, 'cat' ), TM_TAX_CAT );
	list( $avg, $n ) = tm_rating( $p->ID );
	$h = '<article class="card">';
	if ( has_post_thumbnail( $p ) ) {
		$h .= '<div class="ph" style="aspect-ratio:16/9">' . get_the_post_thumbnail( $p, 'tm-card', array( 'alt' => '', 'loading' => 'lazy' ) ) . '</div>';
	}
	$h .= '<div class="bd"><div style="display:flex;justify-content:space-between;align-items:center"><span class="avatar">' . esc_html( tm_initials( $p->post_title ) ) . '</span>' . ( tm_firma_get( $p->ID, 'premium' ) ? '<span class="badge">Premium</span>' : '' ) . '</div>';
	$h .= '<h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></h3>';
	$h .= '<p class="meta">' . esc_html( ( $cat ? $cat->name . ' · ' : '' ) . tm_firma_get( $p->ID, 'place' ) ) . '</p>';
	if ( $n ) {
		$h .= '<p class="meta">' . tm_stars( $avg ) . ' <span class="muted">' . esc_html( number_format_i18n( $avg, 1 ) ) . ' (' . (int) $n . ')</span></p>';
	}
	$h .= '<p class="meta">' . esc_html( tm_firma_get( $p->ID, 'tags' ) ) . '</p></div></article>';
	return $h;
}

/** Veröffentlichte Firmenprofile (Premium zuerst). */
function tm_firmen( $args = array() ) {
	$posts = get_posts( array_merge( array(
		'post_type'      => 'tm_firma',
		'post_status'    => 'publish',
		'posts_per_page' => 200,
	), $args ) );
	usort( $posts, function ( $a, $b ) {
		return (int) tm_firma_get( $b->ID, 'premium' ) - (int) tm_firma_get( $a->ID, 'premium' ) ?: strcasecmp( $a->post_title, $b->post_title );
	} );
	return $posts;
}

/* ---------------------------------------------------------- Werbung */

/**
 * Werbefläche. Bild + Link im Customizer (Design → Customizer → Werbeflächen).
 * Ohne Buchung wird nichts ausgegeben.
 */
function tm_ad( $fmt ) {
	$sizes = array( 'leaderboard' => '970 × 90', 'billboard' => '970 × 250', 'rectangle' => '300 × 250', 'sky' => '300 × 600', 'artikel' => '728 × 90' );
	if ( ! isset( $sizes[ $fmt ] ) || get_theme_mod( 'tm_ads_off' ) ) {
		return '';
	}
	$img  = get_theme_mod( 'tm_ad_' . $fmt . '_img' );
	$link = get_theme_mod( 'tm_ad_' . $fmt . '_url' );
	$alt  = get_theme_mod( 'tm_ad_' . $fmt . '_alt', 'Werbung' );
	if ( ! $img ) {
		return ''; // nichts gebucht: Fläche ausblenden (kein Platzhalter)
	}
	$inner = '<a class="ad-slot has-img ad-' . $fmt . '" href="' . esc_url( $link ? $link : '#' ) . '" rel="sponsored noopener" target="_blank"><img src="' . esc_url( $img ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async"></a>';
	return '<aside class="ad ad-wrap-' . esc_attr( $fmt ) . '" aria-label="Werbung"><span>Werbung</span>' . $inner . '</aside>';
}

/* ---------------------------------------------------------- Newsletter */

function tm_newsletter_box() {
	ob_start();
	?>
	<section class="wrap mt48" aria-labelledby="nl-h">
		<div class="box" style="background:var(--soft);display:flex;flex-wrap:wrap;gap:20px 40px;justify-content:space-between">
			<div style="flex:1 1 320px"><h2 id="nl-h" style="font-size:20px">Taxi-Briefing</h2><p class="sec mt8">Der wöchentliche Branchen-Überblick: News, neue Top-Anzeigen und Praxiswissen. Jeden Freitag, kostenlos.</p></div>
			<form method="post" style="flex:1 1 460px" class="stack">
				<input type="hidden" name="tm_action" value="newsletter"><?php echo tm_guest_fields(); // phpcs:ignore ?>
				<div class="row" style="align-items:flex-end;gap:8px">
					<label class="f" style="flex:2 1 200px">E-Mail-Adresse<input class="in" name="email" type="email" required autocomplete="email" placeholder="name@firma.de"></label>
					<label class="f" style="flex:1 1 150px">Ich bin<select class="in" name="rolle"><option>Unternehmer/in</option><option>selbstständig</option><option>Fahrer/in</option><option>Dienstleister/in</option></select></label>
					<button class="btn pri" style="flex:0 0 auto">Abonnieren</button>
				</div>
				<label class="chk" style="font-size:12.5px;color:var(--sec)"><input type="checkbox" name="consent" value="1" required>Ich möchte den Newsletter erhalten und habe die <a href="<?php echo esc_url( tm_url( 'datenschutz' ) ); ?>">Datenschutzerklärung</a> gelesen. Abmeldung jederzeit.</label>
			</form>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/** Kategorie-Auswahl (optgroup je Bereich). */
function tm_cat_options( $selected = '', $by = 'slug', $placeholder = 'Alle Kategorien' ) {
	$h = $placeholder ? '<option value="">' . esc_html( $placeholder ) . '</option>' : '';
	foreach ( tm_grouped_cats() as $g ) {
		if ( ! $g['terms'] ) {
			continue;
		}
		$h .= '<optgroup label="' . esc_attr( $g['area']['name'] ) . '">';
		foreach ( $g['terms'] as $t ) {
			$v  = 'id' === $by ? $t->term_id : $t->slug;
			$h .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $selected, (string) $v, false ) . '>' . esc_html( $t->name ) . '</option>';
		}
		$h .= '</optgroup>';
	}
	return $h;
}

/** Orts-Auswahl (hierarchisch eingerückt). */
function tm_loc_options( $selected = 0, $by = 'id', $placeholder = 'Ort wählen' ) {
	$terms = get_terms( array( 'taxonomy' => TM_TAX_LOC, 'hide_empty' => false, 'orderby' => 'name' ) );
	if ( is_wp_error( $terms ) ) {
		return '';
	}
	$kids = array();
	foreach ( $terms as $t ) {
		$kids[ $t->parent ][] = $t;
	}
	$h    = '<option value="">' . esc_html( $placeholder ) . '</option>';
	$walk = function ( $parent, $depth ) use ( &$walk, &$h, $kids, $selected, $by ) {
		if ( empty( $kids[ $parent ] ) ) {
			return;
		}
		foreach ( $kids[ $parent ] as $t ) {
			$v  = 'id' === $by ? $t->term_id : $t->slug;
			$h .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $selected, (string) $v, false ) . '>' . str_repeat( '– ', $depth ) . esc_html( $t->name ) . '</option>';
			$walk( $t->term_id, $depth + 1 );
		}
	};
	$walk( 0, 0 );
	return $h;
}

/** Aktiver Bereich für Navigation. */
function tm_current_area() {
	if ( is_tax( TM_TAX_CAT ) ) {
		$t = get_queried_object();
		while ( $t->parent ) {
			$t = get_term( $t->parent, TM_TAX_CAT );
		}
		return tm_cat_meta( $t->slug )['area'];
	}
	if ( is_singular( TM_PT ) ) {
		$c = tm_listing_cat( get_queried_object_id() );
		return $c ? tm_cat_meta( $c->slug )['area'] : '';
	}
	if ( is_post_type_archive( TM_PT ) ) {
		return tm_search_args()['bereich'];
	}
	return '';
}

function tm_area_url( $area_id ) {
	return add_query_arg( 'bereich', $area_id, tm_url( 'anzeigen' ) );
}
