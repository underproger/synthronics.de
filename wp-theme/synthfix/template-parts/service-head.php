<?php
/**
 * Head of a repair or restoration page.
 *
 * @var array $args kind: repair | restoration, model: model id
 */

defined( 'ABSPATH' ) || exit;
$sf_kind  = $args['kind'];
$sf_cat   = sf_catalog();
$sf_m     = $sf_cat['models'][ (int) $args['model'] ] ?? null;
$sf_type  = $sf_m ? ( $sf_cat['types'][ $sf_m['type'] ] ?? null ) : null;
$sf_arch  = get_post_type_archive_link( 'sf_' . $sf_kind );
$sf_label = 'repair' === $sf_kind ? __( 'Repairs', 'synthfix' ) : __( 'Full restorations', 'synthfix' );
$sf_crumb = array( sf_crumb_home(), array( $sf_label, $sf_arch ) );
if ( $sf_type ) {
	$sf_crumb[] = array( $sf_type['name'], $sf_arch . '#' . ( 'repair' === $sf_kind ? 'repairs' : 'restorations' ) . '-' . $sf_type['slug'] );
}
$sf_crumb[] = array( $sf_m ? $sf_m['name'] : get_the_title(), '' );
$sf_brand   = $sf_m ? get_term( $sf_m['brand'] ) : null;
sf_crumbs( $sf_crumb );
?>
<header class="page-head">
	<span class="page-head__context"><?php echo esc_html( ( $sf_brand ? $sf_brand->name . ' · ' : '' ) . ( 'repair' === $sf_kind ? __( 'Repair', 'synthfix' ) : __( 'Full restoration', 'synthfix' ) ) ); ?></span>
	<h1 class="display"><?php echo esc_html( $sf_m ? $sf_m['name'] : get_the_title() ); ?><?php echo ( $sf_m && $sf_m['alias'] ) ? ' <span class="display__alias">' . esc_html( $sf_m['alias'] ) . '</span>' : ''; ?></h1>
</header>
