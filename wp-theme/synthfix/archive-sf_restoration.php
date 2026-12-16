<?php
/**
 * Full restorations: models with a restoration page.
 */

defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( 'template-parts/service-archive', null, array( 'kind' => 'reno' ) );
get_footer();
