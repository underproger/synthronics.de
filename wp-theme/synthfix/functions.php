<?php
/**
 * Synthfix theme.
 *
 * Content model (inc/post-types.php):
 *   sf_model        instrument model (Juno-6), taxonomies sf_instrument, sf_brand, sf_series
 *   sf_product      spare part with SKU, category sf_category, fits one or more models
 *   sf_repair       repair page of a model, optional PDF report sold with one-time codes
 *   sf_restoration  full restoration page of a model
 *   sf_gear         instrument for sale
 *   sf_inquiry      inquiries sent from the site (admin only)
 * Fields: Secure Custom Fields, field groups in acf-json/.
 * Languages: Polylang (all content types and the category and instrument terms are translatable).
 */

defined( 'ABSPATH' ) || exit;

define( 'SF_VERSION', '1.0.0' );
define( 'SF_DIR', get_template_directory() );
define( 'SF_URI', get_template_directory_uri() );

require SF_DIR . '/inc/setup.php';
require SF_DIR . '/inc/post-types.php';
require SF_DIR . '/inc/fields.php';
require SF_DIR . '/inc/helpers.php';
require SF_DIR . '/inc/menus.php';
require SF_DIR . '/inc/catalog.php';
require SF_DIR . '/inc/render.php';
require SF_DIR . '/inc/forms.php';
require SF_DIR . '/inc/downloads.php';
require SF_DIR . '/inc/search.php';
require SF_DIR . '/inc/importer.php';
