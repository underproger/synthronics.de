<?php
/**
 * Template Name: Spare parts (instrument types and categories)
 */

defined( 'ABSPATH' ) || exit;
get_header();
sf_search_band();
?>
<div class="wrap pb-section">
	<?php sf_crumbs( array( sf_crumb_home(), array( get_the_title(), '' ) ) ); ?>
	<header class="page-head">
		<h1 class="display"><?php esc_html_e( 'Which instrument do you need parts for?', 'synthfix' ); ?></h1>
	</header>
	<?php get_template_part( 'template-parts/section-switch', null, array( 'current' => 'spare-parts' ) ); ?>
	<?php echo sf_type_cards(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<section class="catalog-categories" id="categories" aria-labelledby="h-categories">
		<h2 class="h2 section-title" id="h-categories"><?php esc_html_e( 'Or choose a product category', 'synthfix' ); ?></h2>
		<?php echo sf_category_cards(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</section>
</div>
<?php
get_footer();
