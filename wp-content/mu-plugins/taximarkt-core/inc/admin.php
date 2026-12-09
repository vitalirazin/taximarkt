<?php
/**
 * Backend: Felder an Anzeigen und Firmenprofilen, Moderation mit Ablehnungsgrund,
 * Listen-Spalten, CSV-Export der Newsletter-Abonnenten und die Datenprüfung für den Umstieg.
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_admin() ) {
	return;
}

/* ------------------------------------------------------------- Anzeigen */

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'tm_listing', 'Anzeigendaten', 'tm_mb_listing', TM_PT, 'normal', 'high' );
	add_meta_box( 'tm_listing_mod', 'Prüfung', 'tm_mb_moderation', TM_PT, 'side', 'high' );
	add_meta_box( 'tm_firma', 'Firmendaten', 'tm_mb_firma', 'tm_firma', 'normal', 'high' );
} );

function tm_admin_listing_fields() {
	return array(
		'price'       => array( 'Preis (€)', 'text' ),
		'price_type'  => array( 'Preisart', tm_price_types() ),
		'zipcode'     => array( 'PLZ', 'text' ),
		'address'     => array( 'Ort / Adresse (Freitext)', 'text' ),
		'phone'       => array( 'Telefon', 'text' ),
		'seller'      => array( 'Anbieter', array( 'privat' => 'Privat', 'gewerblich' => 'Gewerblich' ) ),
		'seller_name' => array( 'Angezeigter Name', 'text' ),
		'ez'          => array( 'Erstzulassung', 'text' ),
		'km'          => array( 'Kilometerstand', 'text' ),
		'antrieb'     => array( 'Antrieb', array( '' => '–', 'Hybrid' => 'Hybrid', 'Elektro' => 'Elektro', 'Diesel' => 'Diesel', 'Benzin' => 'Benzin', 'Erdgas' => 'Erdgas' ) ),
		'getriebe'    => array( 'Getriebe', 'text' ),
		'leistung'    => array( 'Leistung', 'text' ),
		'sitze'       => array( 'Sitzplätze', 'text' ),
		'farbe'       => array( 'Farbe', 'text' ),
		'hu'          => array( 'HU', 'text' ),
		'equip'       => array( 'Taxi-Ausstattung (eine je Zeile)', 'textarea' ),
		'genehm'      => array( 'Genehmigungen', 'text' ),
		'behoerde'    => array( 'Genehmigungsbehörde', 'text' ),
		'fahrzeuge'   => array( 'Fahrzeuge', 'text' ),
		'arbeitszeit' => array( 'Arbeitszeit', 'text' ),
		'schicht'     => array( 'Schicht', 'text' ),
		'lohn'        => array( 'Vergütung', 'text' ),
		'vorauss'     => array( 'Voraussetzungen (eine je Zeile)', 'textarea' ),
	);
}

function tm_mb_listing( $post ) {
	wp_nonce_field( 'tm_admin_listing', '_tm_admin' );
	echo '<table class="form-table" role="presentation">';
	foreach ( tm_admin_listing_fields() as $k => $f ) {
		$v = tm_get( $post->ID, $k );
		echo '<tr><th><label for="tm_' . esc_attr( $k ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
		if ( is_array( $f[1] ) ) {
			echo '<select id="tm_' . esc_attr( $k ) . '" name="tm[' . esc_attr( $k ) . ']">';
			foreach ( $f[1] as $ov => $ol ) {
				echo '<option value="' . esc_attr( $ov ) . '"' . selected( (string) $v, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $f[1] ) {
			echo '<textarea id="tm_' . esc_attr( $k ) . '" name="tm[' . esc_attr( $k ) . ']" rows="3" class="large-text">' . esc_textarea( is_array( $v ) ? implode( "\n", $v ) : $v ) . '</textarea>';
		} else {
			echo '<input type="text" class="regular-text" id="tm_' . esc_attr( $k ) . '" name="tm[' . esc_attr( $k ) . ']" value="' . esc_attr( is_array( $v ) ? implode( ', ', $v ) : $v ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</table><p class="description">Weitere Felder aus Classified Listing bleiben in der Datenbank erhalten und werden auf der Anzeige angezeigt.</p>';
}

function tm_mb_moderation( $post ) {
	$exp = tm_get( $post->ID, 'expiry' );
	echo '<p><label><input type="checkbox" name="tm_top" value="1"' . checked( tm_is_top( $post->ID ), true, false ) . '> Top-Anzeige</label>';
	if ( tm_get( $post->ID, 'top_wish' ) ) {
		echo '<br><em>Anbieter wünscht Top-Anzeige.</em>';
	}
	echo '</p><p><label>Läuft bis<br><input type="date" name="tm_expiry" value="' . esc_attr( $exp ? gmdate( 'Y-m-d', strtotime( $exp ) ) : '' ) . '"></label></p>';
	echo '<p><label><input type="checkbox" name="tm_never" value="1"' . checked( (bool) tm_get( $post->ID, 'never' ), true, false ) . '> läuft nie ab</label></p>';
	echo '<p>Aufrufe: ' . (int) tm_get( $post->ID, 'views', 0 ) . '</p><hr>';
	echo '<p><label>Ablehnen mit Grund (Anbieter bekommt eine E-Mail, Anzeige wird Entwurf)<br><textarea name="tm_reject" rows="3" style="width:100%">' . esc_textarea( tm_get( $post->ID, 'reject' ) ) . '</textarea></label></p>';
	echo '<p><label><input type="checkbox" name="tm_reject_now" value="1"> Jetzt ablehnen</label></p>';
}

add_action( 'save_post_' . TM_PT, function ( $id ) {
	if ( ! isset( $_POST['_tm_admin'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_tm_admin'] ) ), 'tm_admin_listing' ) || ! current_user_can( 'edit_post', $id ) ) { // phpcs:ignore
		return;
	}
	$in = isset( $_POST['tm'] ) ? (array) wp_unslash( $_POST['tm'] ) : array(); // phpcs:ignore
	foreach ( tm_admin_listing_fields() as $k => $f ) {
		if ( isset( $in[ $k ] ) ) {
			tm_set( $id, $k, 'textarea' === $f[1] ? sanitize_textarea_field( $in[ $k ] ) : sanitize_text_field( $in[ $k ] ) );
		}
	}
	$top = ! empty( $_POST['tm_top'] ); // phpcs:ignore
	tm_set( $id, 'top', $top ? '1' : '' );
	tm_set( $id, 'featured', $top ? '1' : '' );
	$exp = tm_post( 'tm_expiry' );
	if ( $exp ) {
		tm_set( $id, 'expiry', gmdate( 'Y-m-d 23:59:59', strtotime( $exp ) ) );
	}
	tm_set( $id, 'never', empty( $_POST['tm_never'] ) ? '' : '1' ); // phpcs:ignore
	$reason = tm_post( 'tm_reject', 'textarea' );
	tm_set( $id, 'reject', $reason );
	if ( ! empty( $_POST['tm_reject_now'] ) ) { // phpcs:ignore
		remove_all_actions( 'save_post_' . TM_PT );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		$u = get_userdata( (int) get_post_field( 'post_author', $id ) );
		if ( $u ) {
			tm_mail( $u->user_email, 'Ihre Anzeige wurde nicht freigegeben', "Guten Tag,\n\nIhre Anzeige „" . get_the_title( $id ) . "“ wurde nicht freigegeben." . ( $reason ? "\nGrund: " . $reason : '' ) . "\n\nSie können sie unter „Mein Konto“ bearbeiten und erneut einreichen:\n" . tm_url( 'konto' ) );
		}
	}
}, 20 );

/* Spalten */
add_filter( 'manage_' . TM_PT . '_posts_columns', function ( $c ) {
	$new = array();
	foreach ( $c as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['tm_price'] = 'Preis';
			$new['tm_exp']   = 'Läuft bis';
			$new['tm_views'] = 'Aufrufe';
		}
	}
	return $new;
} );
add_action( 'manage_' . TM_PT . '_posts_custom_column', function ( $col, $id ) {
	if ( 'tm_price' === $col ) {
		echo esc_html( tm_price_label( $id ) ) . ( tm_is_top( $id ) ? ' <strong>· Top</strong>' : '' );
	} elseif ( 'tm_exp' === $col ) {
		$e = tm_get( $id, 'expiry' );
		echo tm_get( $id, 'never' ) ? 'nie' : esc_html( $e ? wp_date( 'd.m.Y', strtotime( $e ) ) : '–' );
	} elseif ( 'tm_views' === $col ) {
		echo (int) tm_get( $id, 'views', 0 );
	}
}, 10, 2 );

/* Zähler „zu prüfen“ im Menü */
add_action( 'admin_menu', function () {
	global $menu;
	$n = (int) wp_count_posts( TM_PT )->pending + (int) wp_count_posts( 'tm_firma' )->pending;
	if ( ! $n ) {
		return;
	}
	foreach ( $menu as $i => $m ) {
		if ( 'edit.php?post_type=' . TM_PT === $m[2] ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod">' . $n . '</span>'; // phpcs:ignore
		}
	}
}, 99 );

/* ---------------------------------------------------------- Firmenprofile */

function tm_mb_firma( $post ) {
	wp_nonce_field( 'tm_admin_firma', '_tm_admin_f' );
	$cats = tm_areas()['dienstleister']['cats'];
	$cur  = tm_firma_get( $post->ID, 'cat' );
	echo '<table class="form-table" role="presentation"><tr><th>Leistung</th><td><select name="tmf[cat]">';
	foreach ( array_keys( $cats ) as $slug ) {
		$t = get_term_by( 'slug', $slug, TM_TAX_CAT );
		echo '<option value="' . esc_attr( $slug ) . '"' . selected( $cur, $slug, false ) . '>' . esc_html( $t ? $t->name : $slug ) . '</option>';
	}
	echo '</select></td></tr>';
	foreach ( array( 'plz' => 'PLZ', 'place' => 'Ort', 'tel' => 'Telefon', 'website' => 'Website', 'tags' => 'Schlagworte' ) as $k => $l ) {
		echo '<tr><th>' . esc_html( $l ) . '</th><td><input class="regular-text" name="tmf[' . esc_attr( $k ) . ']" value="' . esc_attr( tm_firma_get( $post->ID, $k ) ) . '"></td></tr>';
	}
	foreach ( array( 'services' => 'Leistungen (je Zeile, Beschreibung nach „ – “)', 'hours' => 'Öffnungszeiten (je Zeile „Tag: Zeit“)' ) as $k => $l ) {
		echo '<tr><th>' . esc_html( $l ) . '</th><td><textarea class="large-text" rows="5" name="tmf[' . esc_attr( $k ) . ']">' . esc_textarea( tm_firma_get( $post->ID, $k ) ) . '</textarea></td></tr>';
	}
	echo '<tr><th>Premium-Eintrag</th><td><label><input type="checkbox" name="tmf[premium]" value="1"' . checked( (bool) tm_firma_get( $post->ID, 'premium' ), true, false ) . '> bezahlte Platzierung (oben im Verzeichnis und auf der Startseite)</label></td></tr></table>';
}

add_action( 'save_post_tm_firma', function ( $id ) {
	if ( ! isset( $_POST['_tm_admin_f'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_tm_admin_f'] ) ), 'tm_admin_firma' ) || ! current_user_can( 'edit_post', $id ) ) { // phpcs:ignore
		return;
	}
	$in = isset( $_POST['tmf'] ) ? (array) wp_unslash( $_POST['tmf'] ) : array(); // phpcs:ignore
	foreach ( array( 'cat', 'plz', 'place', 'tel', 'website', 'tags' ) as $k ) {
		update_post_meta( $id, '_tm_' . $k, sanitize_text_field( isset( $in[ $k ] ) ? $in[ $k ] : '' ) );
	}
	foreach ( array( 'services', 'hours' ) as $k ) {
		update_post_meta( $id, '_tm_' . $k, sanitize_textarea_field( isset( $in[ $k ] ) ? $in[ $k ] : '' ) );
	}
	update_post_meta( $id, '_tm_premium', empty( $in['premium'] ) ? '' : '1' );
} );

/* -------------------------------------------------- Newsletter-CSV-Export */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=tm_anfrage', 'Newsletter exportieren', 'Newsletter exportieren', 'manage_options', 'tm-nl-export', function () {
		echo '<div class="wrap"><h1>Newsletter-Abonnenten exportieren</h1><p>Nur bestätigte Abonnenten (Double-Opt-in). Die CSV-Datei lässt sich in jedes Versandprogramm importieren.</p><p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tm_nl_csv' ), 'tm_nl_csv' ) ) . '">CSV herunterladen</a></p></div>';
	} );
	add_management_page( 'Taximarkt Datenprüfung', 'Taximarkt Datenprüfung', 'manage_options', 'tm-check', 'tm_admin_check_page' );
} );

add_action( 'admin_post_tm_nl_csv', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'tm_nl_csv' ) ) {
		wp_die( 'Keine Berechtigung' );
	}
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=taxi-briefing-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'email', 'rolle', 'bestaetigt', 'abmelden' ), ';' );
	foreach ( get_posts( array( 'post_type' => 'tm_subscriber', 'post_status' => 'publish', 'posts_per_page' => -1 ) ) as $s ) {
		fputcsv( $out, array( $s->post_title, get_post_meta( $s->ID, '_tm_rolle', true ), get_post_meta( $s->ID, '_tm_confirmed', true ), tm_newsletter_unsub_url( $s->ID ) ), ';' );
	}
	fclose( $out ); // phpcs:ignore
	exit;
} );

/* ------------------------------------------------------- Datenprüfung */

function tm_admin_check_page() {
	global $wpdb;
	$counts = wp_count_posts( TM_PT );
	$users  = count_users();
	$meta   = $wpdb->get_results( $wpdb->prepare(
		"SELECT pm.meta_key k, COUNT(*) n FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = %s GROUP BY pm.meta_key ORDER BY n DESC",
		TM_PT
	) );
	$umeta  = $wpdb->get_results( "SELECT meta_key k, COUNT(*) n FROM {$wpdb->usermeta} WHERE meta_key LIKE '%rtcl%' OR meta_key LIKE 'tm\\_%' GROUP BY meta_key ORDER BY n DESC" ); // phpcs:ignore
	$known  = array();
	foreach ( array_keys( tm_admin_listing_fields() ) + array() as $k ) {
		$known[ tm_meta_key( $k ) ] = $k;
	}
	foreach ( array( 'views', 'featured', 'top', 'expiry', 'never', 'top_wish', 'reject', 'ad_type', 'lat', 'lng', 'email', 'website', 'whatsapp', 'video', 'price_max' ) as $k ) {
		$known[ tm_meta_key( $k ) ] = $k;
	}
	echo '<div class="wrap"><h1>Taximarkt Datenprüfung</h1>';
	if ( tm_plugin_active( 'classified-listing/classified-listing.php' ) ) {
		echo '<div class="notice notice-warning"><p><strong>Classified Listing ist noch aktiv.</strong> Bitte deaktivieren (nicht löschen), damit Post-Type und Taxonomien nicht doppelt registriert werden.</p></div>';
	}
	echo '<h2>Bestand</h2><ul>';
	echo '<li>Anzeigen: veröffentlicht ' . (int) $counts->publish . ', in Prüfung ' . (int) $counts->pending . ', Entwurf ' . (int) $counts->draft . ', abgelaufen ' . (int) ( $counts->{TM_EXPIRED} ?? 0 ) . '</li>';
	echo '<li>Kategorien: ' . (int) wp_count_terms( array( 'taxonomy' => TM_TAX_CAT, 'hide_empty' => false ) ) . ', Orte: ' . (int) wp_count_terms( array( 'taxonomy' => TM_TAX_LOC, 'hide_empty' => false ) ) . '</li>';
	echo '<li>Benutzerkonten: ' . (int) $users['total_users'] . '</li></ul>';
	echo '<h2>Kategorien ohne Bereichszuordnung</h2>';
	$all = array();
	foreach ( tm_areas() as $a ) {
		$all = array_merge( $all, array_keys( $a['cats'] ) );
	}
	$miss = array();
	foreach ( get_terms( array( 'taxonomy' => TM_TAX_CAT, 'hide_empty' => false, 'parent' => 0 ) ) as $t ) {
		if ( ! in_array( $t->slug, $all, true ) ) {
			$miss[] = $t->name . ' (' . $t->slug . ')';
		}
	}
	echo $miss ? '<p>Diese erscheinen unter „Teile &amp; Sonstiges“. Zuordnung in <code>tm_areas()</code> ergänzen: ' . esc_html( implode( ', ', $miss ) ) . '</p>' : '<p>Alle Kategorien sind zugeordnet.</p>';
	echo '<h2>Meta-Felder der Anzeigen</h2><p>„genutzt“ = wird vom neuen Theme gelesen. Andere Felder bleiben unverändert erhalten; <code>_field_*</code> werden automatisch als Zusatzfelder angezeigt.</p><table class="widefat striped"><thead><tr><th>Meta-Key</th><th>Anzahl</th><th>Status</th></tr></thead><tbody>';
	foreach ( $meta as $m ) {
		$st = isset( $known[ $m->k ] ) ? 'genutzt (' . $known[ $m->k ] . ')' : ( 0 === strpos( $m->k, '_field_' ) ? 'Zusatzfeld' : ( in_array( $m->k, array( '_thumbnail_id', '_edit_lock', '_edit_last', '_tm_approved', '_wp_old_slug' ), true ) ? 'WordPress' : '–' ) );
		echo '<tr><td><code>' . esc_html( $m->k ) . '</code></td><td>' . (int) $m->n . '</td><td>' . esc_html( $st ) . '</td></tr>';
	}
	echo '</tbody></table><h2>Benutzer-Meta (Classified Listing / Taximarkt)</h2><table class="widefat striped"><tbody>';
	foreach ( $umeta as $m ) {
		echo '<tr><td><code>' . esc_html( $m->k ) . '</code></td><td>' . (int) $m->n . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

function tm_plugin_active( $plugin ) {
	return in_array( $plugin, (array) get_option( 'active_plugins', array() ), true );
}
