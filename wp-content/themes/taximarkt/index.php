<?php
/**
 * Rückfall-Template.
 */
get_header();
get_template_part( 'template-parts/post-list', null, array( 'title' => wp_get_document_title() ) );
get_footer();
