<?php
/**
 * Lese-Funktionen für Anzeigen, Kategorien, Preise und Bilder.
 */

defined( 'ABSPATH' ) || exit;

/** Post-Meta einer Anzeige über den internen Namen lesen. */
function tm_get( $post_id, $name, $default = '' ) {
	$v = get_post_meta( $post_id, tm_meta_key( $name ), true );
	return ( '' === $v || null === $v || false === $v ) ? $default : $v;
}

function tm_set( $post_id, $name, $value ) {
	if ( '' === $value || null === $value || array() === $value ) {
		delete_post_meta( $post_id, tm_meta_key( $name ) );
	} else {
		update_post_meta( $post_id, tm_meta_key( $name ), $value );
	}
}

/** Bereich und Typ (fahrzeug, gesuch, betrieb, job, jobgesuch, dienst, teil) für einen Kategorie-Slug. */
function tm_cat_meta( $slug ) {
	foreach ( tm_areas() as $area_id => $area ) {
		if ( isset( $area['cats'][ $slug ] ) ) {
			return array( 'area' => $area_id, 'typ' => $area['cats'][ $slug ] );
		}
	}
	return array( 'area' => 'teile', 'typ' => 'teil' );
}

/** Hauptkategorie (Term) einer Anzeige – bei Unterkategorien der oberste Elternterm. */
function tm_listing_cat( $post_id ) {
	$terms = get_the_terms( $post_id, TM_TAX_CAT );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return null;
	}
	$t = $terms[0];
	while ( $t->parent ) {
		$p = get_term( $t->parent, TM_TAX_CAT );
		if ( ! $p || is_wp_error( $p ) ) {
			break;
		}
		$t = $p;
	}
	return $t;
}

function tm_listing_typ( $post_id ) {
	$c = tm_listing_cat( $post_id );
	return $c ? tm_cat_meta( $c->slug )['typ'] : 'teil';
}

/** Ortsangabe einer Anzeige: PLZ + Ort (Taxonomie) oder Adresse. */
function tm_listing_place( $post_id, $with_zip = false ) {
	$terms = get_the_terms( $post_id, TM_TAX_LOC );
	$place = '';
	if ( $terms && ! is_wp_error( $terms ) ) {
		$deep = $terms[0];
		foreach ( $terms as $t ) {
			if ( $t->parent ) {
				$deep = $t; // Unterort bevorzugen
			}
		}
		$place = $deep->name;
	}
	if ( ! $place ) {
		$place = (string) tm_get( $post_id, 'address' );
	}
	$zip = (string) tm_get( $post_id, 'zipcode' );
	return trim( ( $with_zip && $zip ? $zip . ' ' : '' ) . $place );
}

function tm_is_top( $post_id ) {
	return (bool) tm_get( $post_id, 'top' ) || (bool) tm_get( $post_id, 'featured' );
}

function tm_seller_type( $post_id ) {
	$s = tm_get( $post_id, 'seller' );
	if ( $s ) {
		return $s;
	}
	$author = (int) get_post_field( 'post_author', $post_id );
	return get_user_meta( $author, tm_meta_key( 'u_commercial' ), true ) ? 'gewerblich' : 'privat';
}

function tm_seller_name( $post_id ) {
	$n = tm_get( $post_id, 'seller_name' );
	if ( $n ) {
		return $n;
	}
	$author = (int) get_post_field( 'post_author', $post_id );
	$company = get_user_meta( $author, tm_meta_key( 'u_company' ), true );
	if ( $company ) {
		return $company;
	}
	$u = get_userdata( $author );
	return $u ? $u->display_name : 'Privatanbieter';
}

/** Preisarten (Werte kompatibel zu Classified Listing, ergänzt um from/to). */
function tm_price_types() {
	return array(
		'fixed'      => 'Festpreis',
		'negotiable' => 'VB',
		'from'       => 'ab',
		'to'         => 'bis',
		'on_call'    => 'auf Anfrage',
	);
}

function tm_eur( $n ) {
	return number_format_i18n( (float) $n, ( floor( (float) $n ) == (float) $n ) ? 0 : 2 ) . ' €';
}

/** Preisangabe wie im Prototyp: „18.900 €“, „27.400 € VB“, „ab 89 €“, „bis 25.000 €“, „VB“. */
function tm_price_label( $post_id ) {
	$typ   = tm_listing_typ( $post_id );
	$price = tm_get( $post_id, 'price' );
	$pt    = tm_get( $post_id, 'price_type', 'fixed' );
	if ( in_array( $typ, array( 'job', 'jobgesuch' ), true ) && '' === $price ) {
		return tm_get( $post_id, 'arbeitszeit', '' );
	}
	if ( '' === $price || ! is_numeric( $price ) || 'on_call' === $pt ) {
		return 'negotiable' === $pt ? 'VB' : ( 'on_call' === $pt || '' === $price ? 'auf Anfrage' : '' );
	}
	$eur = tm_eur( $price );
	switch ( $pt ) {
		case 'negotiable':
			return $eur . ' VB';
		case 'from':
			return 'ab ' . $eur;
		case 'to':
			return 'bis ' . $eur;
		default:
			return $eur;
	}
}

/** Bild-IDs einer Anzeige: Beitragsbild zuerst, dann angehängte Bilder in Reihenfolge. */
function tm_listing_images( $post_id ) {
	$ids   = array();
	$thumb = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb ) {
		$ids[] = $thumb;
	}
	$att = get_posts( array(
		'post_type'      => 'attachment',
		'post_parent'    => $post_id,
		'post_mime_type' => 'image',
		'posts_per_page' => 30,
		'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
	foreach ( $att as $id ) {
		if ( (int) $id !== $thumb ) {
			$ids[] = (int) $id;
		}
	}
	return $ids;
}

function tm_listing_thumb_id( $post_id ) {
	$t = (int) get_post_thumbnail_id( $post_id );
	if ( $t ) {
		return $t;
	}
	$imgs = tm_listing_images( $post_id );
	return $imgs ? $imgs[0] : 0;
}

/** „heute“, „gestern“, „vor 3 Tagen“, sonst Datum. */
function tm_rel_date( $post = null ) {
	$ts   = get_post_timestamp( $post );
	$days = (int) floor( ( current_time( 'timestamp' ) - (int) get_post_time( 'U', false, $post ) ) / DAY_IN_SECONDS );
	if ( $days <= 0 ) {
		return 'heute';
	}
	if ( 1 === $days ) {
		return 'gestern';
	}
	if ( $days < 7 ) {
		return sprintf( 'vor %d Tagen', $days );
	}
	return wp_date( 'd.m.Y', $ts );
}

/**
 * Eckdaten einer Anzeige als Liste [Label, Wert], abhängig vom Typ.
 * Bestehende Classified-Listing-Zusatzfelder (_field_<ID>) werden mit ihrem Label angehängt.
 */
function tm_listing_facts( $post_id ) {
	$typ   = tm_listing_typ( $post_id );
	$facts = array();
	$add   = function ( $label, $name, $suffix = '' ) use ( $post_id, &$facts ) {
		$v = tm_get( $post_id, $name );
		if ( '' !== $v ) {
			$facts[] = array( $label, ( $suffix && is_numeric( $v ) ) ? number_format_i18n( (float) $v ) . $suffix : (string) $v );
		}
	};
	if ( in_array( $typ, array( 'fahrzeug', 'gesuch' ), true ) ) {
		$add( 'Erstzulassung', 'ez' );
		$add( 'Kilometerstand', 'km', ' km' );
		$add( 'Antrieb', 'antrieb' );
		$add( 'Getriebe', 'getriebe' );
		$add( 'Leistung', 'leistung' );
		$add( 'Sitzplätze', 'sitze' );
		$add( 'Farbe', 'farbe' );
		$add( 'HU', 'hu' );
	}
	if ( in_array( $typ, array( 'betrieb', 'gesuch' ), true ) ) {
		$add( 'Genehmigungen', 'genehm' );
		$add( 'Genehmigungsbehörde', 'behoerde' );
		$add( 'Fahrzeuge', 'fahrzeuge' );
	}
	if ( in_array( $typ, array( 'job', 'jobgesuch' ), true ) ) {
		$add( 'Arbeitszeit', 'arbeitszeit' );
		$add( 'Schicht', 'schicht' );
		$add( 'Vergütung', 'lohn' );
	}
	return array_merge( $facts, tm_rtcl_custom_fields( $post_id ) );
}

/** Zusatzfelder aus Classified Listing (Meta _field_<ID>, Label = Titel des rtcl_cf-Beitrags). */
function tm_rtcl_custom_fields( $post_id ) {
	$out = array();
	foreach ( get_post_meta( $post_id ) as $key => $vals ) {
		if ( ! preg_match( '/^_field_(\d+)$/', $key, $m ) ) {
			continue;
		}
		$v = maybe_unserialize( $vals[0] );
		if ( is_array( $v ) ) {
			$v = implode( ', ', array_filter( array_map( 'strval', $v ) ) );
		}
		$v = trim( (string) $v );
		if ( '' === $v ) {
			continue;
		}
		$field = get_post( (int) $m[1] );
		$label = $field ? ( get_post_meta( $field->ID, '_label', true ) ?: $field->post_title ) : '';
		if ( $label ) {
			$out[] = array( $label, $v );
		}
	}
	return $out;
}

function tm_lines( $post_id, $name ) {
	$v = tm_get( $post_id, $name );
	if ( is_array( $v ) ) {
		return array_values( array_filter( array_map( 'trim', $v ) ) );
	}
	return array_values( array_filter( array_map( 'trim', preg_split( '/[\r\n]+/', (string) $v ) ) ) );
}

/** Seiten-URLs (bestehende Slugs). */
function tm_url( $what, $arg = '' ) {
	$base = array(
		'konto'     => 'mein-konto',
		'aufgeben'  => 'anzeige-aufgeben',
		'kategorien'=> 'kategorien',
		'dienstl'   => 'dienstleister',
		'werben'    => 'werben',
		'kontakt'   => 'kontakt',
		'hilfe'     => 'hilfe',
		'auto'      => 'automatisierung',
		'impressum' => 'impressum',
		'datenschutz' => 'datenschutzerklaerung',
		'nutzung'   => 'nutzungsbedingungen',
		'bildnachweis' => 'bildnachweis',
	);
	if ( 'anzeigen' === $what ) {
		return get_post_type_archive_link( TM_PT );
	}
	if ( 'news' === $what ) {
		$p = (int) get_option( 'page_for_posts' );
		return $p ? get_permalink( $p ) : home_url( '/news/' );
	}
	if ( ! isset( $base[ $what ] ) ) {
		return home_url( '/' );
	}
	$url = home_url( '/' . $base[ $what ] . '/' );
	if ( 'konto' === $what && $arg ) {
		$url .= trailingslashit( $arg );
	}
	return $url;
}

/** Anzahl veröffentlichter Anzeigen je Kategorie-Slug (gecacht). */
function tm_cat_counts() {
	$c = wp_cache_get( 'tm_cat_counts', 'tm' );
	if ( false !== $c ) {
		return $c;
	}
	$c     = array();
	$terms = get_terms( array( 'taxonomy' => TM_TAX_CAT, 'hide_empty' => false ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$c[ $t->slug ] = (int) $t->count;
		}
	}
	wp_cache_set( 'tm_cat_counts', $c, 'tm', 300 );
	return $c;
}

/** Alle Kategorien gruppiert nach Bereich: [area_id => [area, terms[]]]. Neue Terme ohne Zuordnung landen in „teile“. */
function tm_grouped_cats() {
	$terms = get_terms( array( 'taxonomy' => TM_TAX_CAT, 'hide_empty' => false, 'parent' => 0, 'orderby' => 'term_order' ) );
	$areas = tm_areas();
	$out   = array();
	foreach ( $areas as $id => $a ) {
		$out[ $id ] = array( 'area' => $a, 'terms' => array() );
	}
	if ( is_wp_error( $terms ) ) {
		return $out;
	}
	$by_slug = array();
	foreach ( $terms as $t ) {
		$by_slug[ $t->slug ] = $t;
	}
	foreach ( $areas as $id => $a ) {
		foreach ( array_keys( $a['cats'] ) as $slug ) {
			if ( isset( $by_slug[ $slug ] ) ) {
				$out[ $id ]['terms'][] = $by_slug[ $slug ];
				unset( $by_slug[ $slug ] );
			}
		}
	}
	foreach ( $by_slug as $t ) {
		$out['teile']['terms'][] = $t;
	}
	return $out;
}

/** Slugs aller Kategorien eines Bereichs. */
function tm_area_slugs( $area_id ) {
	$areas = tm_areas();
	return isset( $areas[ $area_id ] ) ? array_keys( $areas[ $area_id ]['cats'] ) : array();
}

/** Prüft, ob der aktuelle Request eine geschützte (nicht cachebare) Seite ist. */
function tm_is_private_page() {
	return is_page( array( 'mein-konto', 'anzeige-aufgeben' ) ) || is_singular( 'tm_firma' ) && isset( $_GET['bearbeiten'] ); // phpcs:ignore
}

/** Einfache Hinweis-Meldungen über Redirect (?tm_msg=...). */
function tm_notice_text( $code ) {
	$m = array(
		'login_failed'   => array( 'bad', 'Anmeldung fehlgeschlagen. Bitte Benutzername/E-Mail und Passwort prüfen.' ),
		'login_blocked'  => array( 'bad', 'Zu viele Fehlversuche. Bitte warten Sie 15 Minuten.' ),
		'registered'     => array( 'ok', 'Willkommen! Ihr Konto ist angelegt und Sie sind angemeldet.' ),
		'reg_error'      => array( 'bad', 'Registrierung nicht möglich. Bitte die Angaben prüfen.' ),
		'lost_sent'      => array( 'ok', 'Falls ein Konto existiert, haben wir eine E-Mail mit einem Link zum Zurücksetzen gesendet.' ),
		'pass_reset'     => array( 'ok', 'Ihr Passwort wurde geändert. Sie können sich jetzt anmelden.' ),
		'pass_invalid'   => array( 'bad', 'Der Link ist ungültig oder abgelaufen. Bitte fordern Sie einen neuen an.' ),
		'profile_saved'  => array( 'ok', 'Profil gespeichert.' ),
		'listing_saved'  => array( 'ok', 'Danke. Ihre Anzeige wird geprüft und erscheint nach der Freigabe.' ),
		'listing_online' => array( 'ok', 'Geprüft und veröffentlicht: Ihre Anzeige ist jetzt online.' ),
		'listing_returned' => array( 'bad', 'Ihre Anzeige ist noch nicht online. Bitte passen Sie die gelb markierten Stellen an und speichern Sie erneut. Ist alles in Ordnung, geht sie sofort online.' ),
		'listing_review' => array( 'ok', 'Danke. Ihre Änderung wird von uns geprüft; Sie bekommen Bescheid, sobald die Anzeige wieder online ist.' ),
		'listing_wait_email' => array( 'ok', 'Fast geschafft: Bitte bestätigen Sie Ihre E-Mail-Adresse über den Link, den wir Ihnen gerade geschickt haben. Danach geht Ihre Anzeige automatisch online.' ),
		'listing_rejected' => array( 'bad', 'Ihre Anzeige wurde nicht veröffentlicht. Den Grund sehen Sie unten bei der Anzeige und in der E-Mail, die wir Ihnen geschickt haben.' ),
		'email_ok'       => array( 'ok', 'Danke, Ihre E-Mail-Adresse ist bestätigt.' ),
		'email_ok_online'=> array( 'ok', 'Danke, Ihre E-Mail-Adresse ist bestätigt. Ihre Anzeige ist jetzt online.' ),
		'email_invalid'  => array( 'bad', 'Der Bestätigungslink ist ungültig oder abgelaufen. Unten können Sie einen neuen anfordern.' ),
		'email_sent'     => array( 'ok', 'Wir haben Ihnen einen neuen Bestätigungslink geschickt.' ),
		'listing_updated'=> array( 'ok', 'Änderungen gespeichert.' ),
		'listing_review' => array( 'ok', 'Änderungen gespeichert. Die Anzeige wird kurz erneut geprüft.' ),
		'listing_deleted'=> array( 'ok', 'Anzeige gelöscht.' ),
		'listing_ended'  => array( 'ok', 'Anzeige beendet.' ),
		'listing_renewed'=> array( 'ok', 'Die Anzeige läuft 30 weitere Tage.' ),
		'listing_limit'  => array( 'bad', 'Sie haben die Höchstzahl an Anzeigen erreicht. Bitte löschen Sie zuerst eine ältere Anzeige.' ),
		'msg_sent'       => array( 'ok', 'Ihre Nachricht wurde gesendet.' ),
		'form_sent'      => array( 'ok', 'Danke. Ihre Nachricht ist angekommen, wir melden uns.' ),
		'report_sent'    => array( 'ok', 'Danke. Wir prüfen die Meldung.' ),
		'nl_pending'     => array( 'ok', 'Danke. Bitte bestätigen Sie die Anmeldung über den Link in der E-Mail.' ),
		'nl_confirmed'   => array( 'ok', 'Ihre Anmeldung zum Taxi-Briefing ist bestätigt.' ),
		'nl_removed'     => array( 'ok', 'Sie wurden vom Taxi-Briefing abgemeldet.' ),
		'firma_saved'    => array( 'ok', 'Gespeichert. Das Firmenprofil wird geprüft.' ),
		'review_saved'   => array( 'ok', 'Danke für Ihre Bewertung.' ),
		'search_saved'   => array( 'ok', 'Suchauftrag gespeichert. Neue Treffer schicken wir Ihnen täglich per E-Mail.' ),
		'search_deleted' => array( 'ok', 'Suchauftrag gelöscht.' ),
		'error'          => array( 'bad', 'Das hat nicht geklappt. Bitte versuchen Sie es erneut.' ),
		'spam'           => array( 'bad', 'Die Nachricht wurde nicht gesendet. Bitte warten Sie einen Moment und versuchen Sie es erneut.' ),
	);
	return isset( $m[ $code ] ) ? $m[ $code ] : null;
}

function tm_redirect( $url, $msg = '' ) {
	if ( $msg ) {
		$url = add_query_arg( 'tm_msg', $msg, $url );
	}
	wp_safe_redirect( $url );
	exit;
}

/** Zurück-URL aus dem Formular (nur eigene Seite). */
function tm_back_url( $fallback = '' ) {
	$ref = isset( $_POST['_tm_back'] ) ? esc_url_raw( wp_unslash( $_POST['_tm_back'] ) ) : ''; // phpcs:ignore
	if ( ! $ref ) {
		$ref = wp_get_referer();
	}
	$ref = $ref ? remove_query_arg( 'tm_msg', $ref ) : '';
	return wp_validate_redirect( $ref, $fallback ? $fallback : home_url( '/' ) );
}

/**
 * Spam-Schutz für Gäste-Formulare ohne Nonce (Seiten werden von LiteSpeed gecacht,
 * Nonces würden dort veralten): Honeypot-Feld + Mindestzeit + Rate-Limit je IP.
 */
function tm_guest_form_ok( $bucket = 'form', $limit = 8 ) {
	if ( ! empty( $_POST['tm_website'] ) ) { // phpcs:ignore -- Honeypot
		return false;
	}
	$t = isset( $_POST['tm_t'] ) ? (int) $_POST['tm_t'] : 0; // phpcs:ignore
	if ( $t && ( time() - $t ) < 3 ) {
		return false;
	}
	$key = 'tm_rl_' . $bucket . '_' . md5( tm_client_ip() );
	$n   = (int) get_transient( $key );
	if ( $n >= $limit ) {
		return false;
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );
	return true;
}

function tm_client_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
}

/** Felder für Spam-Schutz in Gäste-Formularen. */
function tm_guest_fields() {
	return '<input type="hidden" name="tm_t" value="" data-tm-time><div class="sr" aria-hidden="true"><label>Website<input type="text" name="tm_website" tabindex="-1" autocomplete="off"></label></div>';
}

function tm_post( $key, $type = 'text' ) {
	if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore
		return '';
	}
	$v = wp_unslash( $_POST[ $key ] ); // phpcs:ignore
	switch ( $type ) {
		case 'textarea':
			return sanitize_textarea_field( $v );
		case 'email':
			return sanitize_email( $v );
		case 'int':
			return (int) $v;
		case 'num':
			$v = str_replace( array( '.', ' ', '€' ), '', (string) $v );
			$v = str_replace( ',', '.', $v );
			return is_numeric( $v ) ? $v + 0 : '';
		case 'url':
			return esc_url_raw( $v );
		default:
			return sanitize_text_field( $v );
	}
}

/** Betreiber-Adresse für Benachrichtigungen. */
function tm_admin_email() {
	return apply_filters( 'tm_admin_email', get_option( 'admin_email' ) );
}

function tm_mail( $to, $subject, $body, $reply_to = '' ) {
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	if ( $reply_to && is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}
	$footer = "\n\n--\n" . get_bloginfo( 'name' ) . "\n" . home_url( '/' );
	return wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] ' . $subject, $body . $footer, $headers );
}
