<?php
/**
 * Repairs: models with a repair page.
 */

defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( 'template-parts/service-archive', null, array( 'kind' => 'rep' ) );
get_footer();
