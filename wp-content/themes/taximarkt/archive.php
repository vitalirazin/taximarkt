<?php
/**
 * Kategorie-, Schlagwort- und Datumsarchive der News.
 */
get_header();
get_template_part( 'template-parts/post-list', null, array(
	'title' => wp_strip_all_tags( get_the_archive_title() ),
	'intro' => get_the_archive_description(),
) );
get_footer();
