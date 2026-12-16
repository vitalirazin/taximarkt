<?php
/**
 * SEO ohne Plugin: Titel, Beschreibung, Canonical, Open Graph, strukturierte Daten (JSON-LD),
 * robots-Regeln und Sitemaps (WordPress-Kern-Sitemap unter /wp-sitemap.xml).
 */

defined( 'ABSPATH' ) || exit;

/** Seitentitel: „Titel – Taximarkt-Deutschland.de“. */
add_filter( 'document_title_separator', function () {
	return '–';
} );

add_filter( 'document_title_parts', function ( $p ) {
	if ( is_post_type_archive( TM_PT ) ) {
		$p['title'] = 'Alle Anzeigen – Taxis, Betriebsanteile, Jobs';
	} elseif ( is_tax( TM_TAX_CAT ) ) {
		$p['title'] = single_term_title( '', false ) . ' – Anzeigen';
	} elseif ( is_tax( TM_TAX_LOC ) ) {
		$p['title'] = 'Taxi-Anzeigen in ' . single_term_title( '', false );
	} elseif ( is_singular( TM_PT ) ) {
		$c = tm_listing_cat( get_queried_object_id() );
		$p['title'] = get_the_title() . ( $c ? ' – ' . $c->name : '' ) . ' in ' . tm_listing_place( get_queried_object_id() );
	} elseif ( is_singular( 'post' ) ) {
		$t = trim( (string) get_post_meta( get_queried_object_id(), 'tm_seo_title', true ) );
		if ( '' !== $t ) {
			$p = array( 'title' => $t ); // eigener SEO-Titel ersetzt den ganzen Titel
		}
	}
	return $p;
} );

/** Eigener SEO-Titel und Meta-Beschreibung für News-Beiträge (Box „SEO“ im Editor). */
add_action( 'init', function () {
	foreach ( array( 'tm_seo_title', 'tm_seo_desc' ) as $k ) {
		register_post_meta( 'post', $k, array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		) );
	}
} );

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'tm-seo', 'SEO', function ( $post ) {
		wp_nonce_field( 'tm_seo', 'tm_seo_nonce' );
		$t = get_post_meta( $post->ID, 'tm_seo_title', true );
		$d = get_post_meta( $post->ID, 'tm_seo_desc', true );
		echo '<p><label for="tm_seo_title"><strong>SEO-Titel</strong> (leer = Beitragstitel)</label><br><input type="text" id="tm_seo_title" name="tm_seo_title" value="' . esc_attr( $t ) . '" style="width:100%" maxlength="120"></p>';
		echo '<p><label for="tm_seo_desc"><strong>Meta-Beschreibung</strong> (max. 160 Zeichen, leer = Textanfang)</label><br><textarea id="tm_seo_desc" name="tm_seo_desc" rows="3" style="width:100%" maxlength="300">' . esc_textarea( $d ) . '</textarea></p>';
	}, 'post', 'normal', 'default' );
} );

add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['tm_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tm_seo_nonce'] ), 'tm_seo' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	foreach ( array( 'tm_seo_title', 'tm_seo_desc' ) as $k ) {
		$v = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
		if ( '' === $v ) {
			delete_post_meta( $id, $k );
		} else {
			update_post_meta( $id, $k, $v );
		}
	}
} );

/** Meta-Beschreibung (max. 160 Zeichen). */
function tm_meta_description() {
	$d = '';
	if ( is_front_page() ) {
		$d = get_bloginfo( 'description' );
		if ( ! $d ) {
			$d = 'Der Marktplatz der Taxibranche: Taxis kaufen und verkaufen, Betriebsanteile, Fahrer-Jobs und Dienstleister. Anzeigen werden geprüft, Standard-Anzeigen sind kostenlos.';
		}
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		$d    = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
		if ( 'post' === $post->post_type && get_post_meta( $post->ID, 'tm_seo_desc', true ) ) {
			$d = get_post_meta( $post->ID, 'tm_seo_desc', true );
		}
		if ( is_singular( TM_PT ) ) {
			$d = tm_price_label( $post->ID ) . ' · ' . tm_listing_place( $post->ID, true ) . ' · ' . $d;
		}
	} elseif ( is_tax() || is_category() ) {
		$d = term_description();
		if ( ! $d && is_tax( TM_TAX_CAT ) ) {
			$d = single_term_title( '', false ) . ': aktuelle Anzeigen auf dem Marktplatz der Taxibranche.';
		}
	} elseif ( is_post_type_archive( TM_PT ) ) {
		$d = 'Alle Anzeigen auf Taximarkt-Deutschland.de: Taxis, Betriebsanteile, Jobs für Fahrer, Teile und Dienstleister.';
	}
	$d = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( (string) $d ) ) ) );
	return mb_strlen( $d ) > 160 ? rtrim( mb_substr( $d, 0, 157 ) ) . '…' : $d;
}

/** Soll die aktuelle Seite nicht indexiert werden? */
function tm_noindex() {
	if ( is_search() || is_404() || is_author() || tm_is_private_page() ) {
		return true;
	}
	if ( is_page() && get_query_var( 'favourites', null ) !== null ) {
		return true;
	}
	if ( ( is_post_type_archive( TM_PT ) || is_tax( array( TM_TAX_CAT, TM_TAX_LOC ) ) ) && tm_search_is_filtered( tm_search_args() ) ) {
		return true;
	}
	return false;
}

add_filter( 'wp_robots', function ( $r ) {
	if ( tm_noindex() ) {
		$r['noindex'] = true;
		$r['follow']  = true;
		unset( $r['max-image-preview'] );
	} else {
		$r['max-image-preview'] = 'large';
	}
	return $r;
} );

add_action( 'wp_head', function () {
	$desc  = tm_meta_description();
	$title = wp_get_document_title();
	$url   = tm_canonical_url();
	$img   = '';
	if ( is_singular() ) {
		$tid = is_singular( TM_PT ) ? tm_listing_thumb_id( get_queried_object_id() ) : get_post_thumbnail_id();
		$img = $tid ? wp_get_attachment_image_url( $tid, 'large' ) : '';
	}
	if ( ! $img ) {
		$img = get_theme_mod( 'tm_og_image', '' );
	}
	echo "\n";
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $url && ! is_singular() ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n"; // Einzelseiten: Canonical setzt WordPress selbst
	}
	echo '<meta property="og:locale" content="de_DE">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	echo '<meta property="og:type" content="' . ( is_singular( array( 'post', TM_PT ) ) ? 'article' : 'website' ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $url ) {
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	}
	if ( $img ) {
		echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	}
	$ld = tm_jsonld();
	if ( $ld ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}
}, 2 );

/**
 * URL in der aktuell angezeigten Sprache (TranslatePress: /en/…, /pl/… usw.).
 * Ohne TranslatePress oder in der Standardsprache unverändert.
 */
function tm_lang_url( $url ) {
	global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
	if ( ! $url || empty( $TRP_LANGUAGE ) || ! class_exists( 'TRP_Translate_Press' ) ) {
		return $url;
	}
	$trp  = TRP_Translate_Press::get_trp_instance();
	$conv = $trp ? $trp->get_component( 'url_converter' ) : null;
	return $conv ? $conv->get_url_for_language( $TRP_LANGUAGE, $url, '' ) : $url;
}

function tm_canonical_url() {
	return tm_lang_url( tm_canonical_url_base() );
}

function tm_canonical_url_base() {
	if ( is_singular() ) {
		return get_permalink( get_queried_object_id() );
	}
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	$base  = '';
	if ( is_post_type_archive( TM_PT ) ) {
		$base = get_post_type_archive_link( TM_PT );
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$base = get_term_link( get_queried_object() );
	} elseif ( is_home() ) {
		$base = tm_url( 'news' );
	}
	if ( ! $base || is_wp_error( $base ) ) {
		return '';
	}
	return $paged > 1 ? trailingslashit( $base ) . 'page/' . $paged . '/' : $base;
}

/** Strukturierte Daten. */
function tm_jsonld() {
	$graph = array();
	$home  = home_url( '/' );
	if ( is_front_page() ) {
		$graph[] = array(
			'@type'           => 'WebSite',
			'@id'             => $home . '#website',
			'url'             => $home,
			'name'            => get_bloginfo( 'name' ),
			'inLanguage'      => 'de-DE',
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => add_query_arg( 'q', '{search_term_string}', tm_url( 'anzeigen' ) ),
				'query-input' => 'required name=search_term_string',
			),
		);
		$graph[] = array(
			'@type' => 'Organization',
			'@id'   => $home . '#org',
			'name'  => get_bloginfo( 'name' ),
			'url'   => $home,
			'logo'  => get_site_icon_url( 512 ) ? get_site_icon_url( 512 ) : null,
		);
	}

	$crumbs = function_exists( 'tm_breadcrumbs' ) ? tm_breadcrumbs() : array();
	if ( count( $crumbs ) > 1 ) {
		$items = array();
		foreach ( $crumbs as $i => $c ) {
			$items[] = array_filter( array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ? $c[1] : null ) );
		}
		$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $items );
	}

	if ( is_singular( TM_PT ) ) {
		$id    = get_queried_object_id();
		$typ   = tm_listing_typ( $id );
		$img   = tm_listing_thumb_id( $id );
		$desc  = wp_strip_all_tags( get_post_field( 'post_content', $id ) );
		$price = tm_get( $id, 'price' );
		if ( 'job' === $typ ) {
			$graph[] = array(
				'@type'              => 'JobPosting',
				'title'              => get_the_title( $id ),
				'description'        => wpautop( esc_html( $desc ) ),
				'datePosted'         => get_the_date( 'c', $id ),
				'validThrough'       => tm_get( $id, 'expiry' ) ? gmdate( 'c', strtotime( tm_get( $id, 'expiry' ) ) ) : null,
				'employmentType'     => 'Teilzeit' === tm_get( $id, 'arbeitszeit' ) ? 'PART_TIME' : 'FULL_TIME',
				'hiringOrganization' => array( '@type' => 'Organization', 'name' => tm_seller_name( $id ) ),
				'jobLocation'        => array(
					'@type'   => 'Place',
					'address' => array_filter( array( '@type' => 'PostalAddress', 'postalCode' => tm_get( $id, 'zipcode' ), 'addressLocality' => tm_listing_place( $id ), 'addressCountry' => 'DE' ) ),
				),
			);
		} elseif ( in_array( $typ, array( 'fahrzeug', 'teil' ), true ) && is_numeric( $price ) && (float) $price > 0 ) {
			$graph[] = array_filter( array(
				'@type'       => 'Product',
				'name'        => get_the_title( $id ),
				'description' => mb_substr( $desc, 0, 500 ),
				'image'       => $img ? wp_get_attachment_image_url( $img, 'large' ) : null,
				'offers'      => array(
					'@type'           => 'Offer',
					'price'           => (float) $price,
					'priceCurrency'   => 'EUR',
					'availability'    => 'https://schema.org/InStock',
					'itemCondition'   => 'teil' === $typ ? null : 'https://schema.org/UsedCondition',
					'url'             => get_permalink( $id ),
					'seller'          => array( '@type' => 'gewerblich' === tm_seller_type( $id ) ? 'Organization' : 'Person', 'name' => tm_seller_name( $id ) ),
				),
			) );
		}
	}

	if ( is_singular( 'tm_firma' ) ) {
		$id = get_queried_object_id();
		list( $avg, $n ) = tm_rating( $id );
		$graph[] = array_filter( array(
			'@type'           => 'LocalBusiness',
			'name'            => get_the_title( $id ),
			'description'     => mb_substr( wp_strip_all_tags( get_post_field( 'post_content', $id ) ), 0, 300 ),
			'image'           => has_post_thumbnail( $id ) ? get_the_post_thumbnail_url( $id, 'large' ) : null,
			'url'             => get_permalink( $id ),
			'address'         => array( '@type' => 'PostalAddress', 'postalCode' => tm_firma_get( $id, 'plz' ), 'addressLocality' => tm_firma_get( $id, 'place' ), 'addressCountry' => 'DE' ),
			'aggregateRating' => $n ? array( '@type' => 'AggregateRating', 'ratingValue' => $avg, 'reviewCount' => $n ) : null,
		) );
	}

	if ( is_singular( 'post' ) ) {
		$id      = get_queried_object_id();
		$graph[] = array(
			'@type'         => 'Article',
			'headline'      => get_the_title( $id ),
			'datePublished' => get_the_date( 'c', $id ),
			'dateModified'  => get_the_modified_date( 'c', $id ),
			'image'         => has_post_thumbnail( $id ) ? get_the_post_thumbnail_url( $id, 'large' ) : null,
			'author'        => array( '@type' => 'Organization', 'name' => 'Redaktion ' . get_bloginfo( 'name' ) ),
			'publisher'     => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) ),
		);
	}

	if ( ! $graph ) {
		return null;
	}
	// null-Werte entfernen
	$clean = function ( $v ) use ( &$clean ) {
		if ( is_array( $v ) ) {
			$v = array_map( $clean, $v );
			return array_filter( $v, function ( $x ) {
				return null !== $x && '' !== $x;
			} );
		}
		return $v;
	};
	return array( '@context' => 'https://schema.org', '@graph' => array_values( $clean( $graph ) ) );
}

/* ----------------------------------------------------------------- Sitemaps */

/** Benutzer-Sitemap entfernen: Benutzernamen sind teils aus E-Mail-Adressen gebildet (Datenschutz). */
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );

/** Interne Typen nicht in die Sitemap. */
add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	foreach ( array( 'attachment', 'e-floating-buttons', 'elementor_library', 'tm_anfrage', 'tm_subscriber' ) as $t ) {
		unset( $types[ $t ] );
	}
	return $types;
} );

/**
 * Kategorien in der Sitemap: WordPress nimmt nur Kategorien mit Anzeigen auf.
 * Neue Kategorien aus TM_SITEMAP_NEW_CATS stehen schon vorher drin (die Seite hat Bereichstext und Filter).
 */
const TM_SITEMAP_NEW_CATS = array( 'pkw' );
add_filter( 'wp_sitemaps_taxonomies_query_args', function ( $args, $taxonomy ) {
	if ( TM_TAX_CAT !== $taxonomy ) {
		return $args;
	}
	$terms = get_terms( array( 'taxonomy' => TM_TAX_CAT, 'hide_empty' => false ) );
	$keep  = array();
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		if ( (int) $t->count > 0 || in_array( $t->slug, TM_SITEMAP_NEW_CATS, true ) ) {
			$keep[] = (int) $t->term_id;
		}
	}
	if ( $keep ) {
		$args['hide_empty'] = false;
		$args['include']    = $keep;
	}
	return $args;
}, 10, 2 );

/** Private Seiten (Konto, Aufgeben) aus der Sitemap. */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'page' === $post_type ) {
		$ex = array();
		foreach ( array( 'mein-konto', 'anzeige-aufgeben' ) as $slug ) {
			$p = get_page_by_path( $slug );
			if ( $p ) {
				$ex[] = $p->ID;
			}
		}
		$args['post__not_in'] = $ex;
	}
	return $args;
}, 10, 2 );

/** Abgelaufene/gelöschte Anzeigen: 410 statt 404, damit Suchmaschinen sie schneller entfernen. */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$name = get_query_var( 'name' );
	if ( $name && TM_PT === get_query_var( 'post_type' ) ) {
		$p = get_page_by_path( $name, OBJECT, TM_PT );
		if ( ! $p || TM_EXPIRED === $p->post_status ) {
			status_header( 410 );
			set_query_var( 'tm_gone', 1 ); // 404.php zeigt dann „nicht mehr online“
		}
	}
}, 1 );

/** robots.txt: Konto- und Filterseiten nicht crawlen, Sitemap angeben. */
add_filter( 'robots_txt', function ( $out, $public ) {
	if ( ! $public ) {
		return $out;
	}
	// Die Sitemap-Zeile ergänzt WordPress selbst.
	return $out . "Disallow: /mein-konto/\nDisallow: /anzeige-aufgeben/\nDisallow: /*?*sort=\nDisallow: /wp-json/tm/\n";
}, 10, 2 );
