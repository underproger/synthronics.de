<?php
/**
 * Brand: models by instrument type (and series).
 */

defined( 'ABSPATH' ) || exit;
get_header();
sf_search_band();
$sf_term = get_queried_object();
$sf_cat  = sf_catalog();
?>
<div class="wrap pb-section">
	<?php sf_crumbs( array( sf_crumb_home(), sf_crumb_parts(), array( $sf_term->name, '' ) ) ); ?>
	<header class="page-head">
		<span class="page-head__context"><?php esc_html_e( 'Brand', 'synthfix' ); ?></span>
		<h1 class="display"><?php echo esc_html( $sf_term->name ); ?></h1>
	</header>
	<?php get_template_part( 'template-parts/section-switch', null, array( 'current' => 'spare-parts' ) ); ?>
	<div class="brand-sections brand-sections--series">
		<?php
		foreach ( $sf_cat['types'] as $sf_type ) {
			$sf_brand = $sf_type['brands'][ $sf_term->term_id ] ?? null;
			if ( ! $sf_brand ) {
				continue;
			}
			$sf_id = $sf_type['slug'] . '-' . $sf_brand['slug'];
			echo '<section class="brand-section" id="' . esc_attr( $sf_id ) . '" aria-labelledby="h-' . esc_attr( $sf_id ) . '"><header class="brand-section__head">';
			echo '<h2 class="brand-section__name" id="h-' . esc_attr( $sf_id ) . '">' . esc_html( $sf_type['name'] ) . '</h2>';
			echo '<span class="brand-section__count">' . esc_html( sf_count( count( $sf_brand['models'] ), '%s model', '%s models' ) ) . '</span></header>';
			echo $sf_brand['series'] ? sf_series_blocks( $sf_brand, $sf_id ) : sf_model_grid( $sf_brand['models'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</section>';
		}
		?>
	</div>
</div>
<?php
get_footer();
