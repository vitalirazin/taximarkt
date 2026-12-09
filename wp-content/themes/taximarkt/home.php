<?php
/**
 * News-Übersicht (Beitragsseite).
 */
get_header();
$tm_pfp = (int) get_option( 'page_for_posts' );
get_template_part( 'template-parts/post-list', null, array(
	'title' => $tm_pfp ? get_the_title( $tm_pfp ) : 'Branchen-News',
	'intro' => 'Nachrichten, Urteile und Praxiswissen für Taxiunternehmen, Selbstständige und Fahrer.',
) );
get_footer();
