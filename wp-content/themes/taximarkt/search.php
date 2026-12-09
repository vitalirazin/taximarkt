<?php
/**
 * WordPress-Suche (?s=). Anzeigen werden über /alle-anzeigen/?q= gesucht – Hinweis oben.
 */
get_header();
$tm_s = get_search_query();
get_template_part( 'template-parts/post-list', null, array(
	'title' => 'Suche: ' . $tm_s,
	'intro' => 'Sie suchen Anzeigen? <a href="' . esc_url( add_query_arg( 'q', rawurlencode( $tm_s ), tm_url( 'anzeigen' ) ) ) . '">„' . esc_html( $tm_s ) . '“ in den Anzeigen suchen</a>.',
) );
get_footer();
