<?php
/**
 * Betriebsanteile / Taxigenehmigung absichern:
 * - Hinweis § 2 PBefG unter Anzeigen und im Formular „Anzeige aufgeben“ (Bereich „Betriebsanteile“).
 * - Backend: Warnung bei „Konzession“/„Genehmigung“ in Titel oder Text, Vorlage für den Ablehnungsgrund.
 */

defined( 'ABSPATH' ) || exit;

const TM_GENEHM_NOTE = 'Eine Taxigenehmigung geht nur mit dem Unternehmen oder einem wesentlichen Unternehmensteil über und braucht die Zustimmung der Genehmigungsbehörde (§ 2 PBefG).';

const TM_GENEHM_REJECT = 'Ihre Anzeige bietet nach unserer Prüfung eine Taxigenehmigung (Konzession) ohne den dazugehörigen Betrieb an. Eine Taxigenehmigung kann nicht einzeln verkauft werden: Sie geht nur zusammen mit dem Unternehmen oder einem wesentlichen Unternehmensteil über und braucht die Zustimmung der Genehmigungsbehörde (§ 2 PBefG). Bitte bieten Sie den Betrieb bzw. Betriebsanteil in der Kategorie „Taxi mit Betriebsanteil verkaufen“ oder „Betriebsanteil verkaufen“ an und beschreiben Sie, was übergeht (Unternehmen oder Anteil, Fahrzeuge, Genehmigungen, Genehmigungsbehörde).';

/** Gehört die Anzeige zum Bereich „Betriebsanteile“? */
function tm_is_genehm_listing( $id ) {
	$c = tm_listing_cat( $id );
	return $c && 'betriebsanteile' === tm_cat_meta( $c->slug )['area'];
}

/** Kategorie-IDs (inkl. Unterkategorien) im Bereich „Betriebsanteile“ – für das Formular. */
function tm_genehm_cat_ids() {
	$ids   = array();
	$terms = get_terms( array( 'taxonomy' => TM_TAX_CAT, 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return $ids;
	}
	$by = array();
	foreach ( $terms as $t ) {
		$by[ $t->term_id ] = $t;
	}
	foreach ( $terms as $t ) {
		$top = $t;
		while ( $top->parent && isset( $by[ $top->parent ] ) ) {
			$top = $by[ $top->parent ];
		}
		if ( 'betriebsanteile' === tm_cat_meta( $top->slug )['area'] ) {
			$ids[] = (int) $t->term_id;
		}
	}
	return $ids;
}

function tm_genehm_note_html( $attrs = '' ) {
	return '<aside class="note genehm-note" style="display:flex;gap:12px"' . $attrs . '>' . tm_icon( 'info', 20 ) . '<p><strong>Genehmigung nur mit dem Unternehmen.</strong> ' . esc_html( TM_GENEHM_NOTE ) . '</p></aside>';
}

/** Enthält Titel oder Text „Konzession“ oder „Genehmigung“? */
function tm_genehm_flag( $id ) {
	$txt = get_the_title( $id ) . ' ' . get_post_field( 'post_content', $id );
	return (bool) preg_match( '/konzession|genehmigung/iu', $txt );
}

/* ------------------------------------------------------------ Backend */

add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || 'post' !== $s->base || TM_PT !== $s->post_type ) {
		return;
	}
	$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore
	if ( ! $id || ! tm_genehm_flag( $id ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Prüfen: wird nur die Genehmigung ohne Betrieb angeboten? Dann ablehnen.</strong> Titel oder Text enthält „Konzession“ oder „Genehmigung“. Erlaubt ist nur der Verkauf zusammen mit dem Unternehmen oder einem wesentlichen Unternehmensteil (§ 2 PBefG).</p>';
	echo '<p><button type="button" class="button" id="tm-genehm-reject">Ablehnungsgrund-Vorlage einsetzen</button> <span class="description">Setzt den Text in „Ablehnen mit Grund“ ein. Danach „Jetzt ablehnen“ anhaken und aktualisieren.</span></p></div>';
	echo '<script>document.getElementById("tm-genehm-reject").addEventListener("click",function(){var t=document.querySelector("textarea[name=tm_reject]");if(!t)return;t.value=' . wp_json_encode( TM_GENEHM_REJECT ) . ';t.focus();t.scrollIntoView({block:"center"});});</script>';
} );

/** In der Anzeigenliste: Hinweis „Prüfen: Genehmigung“ bei Anzeigen in Prüfung. */
add_filter( 'display_post_states', function ( $states, $post ) {
	if ( TM_PT === $post->post_type && 'pending' === $post->post_status && tm_genehm_flag( $post->ID ) ) {
		$states['tm_genehm'] = 'Prüfen: Genehmigung';
	}
	return $states;
}, 10, 2 );
