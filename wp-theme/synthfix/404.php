<?php
/**
 * Page not found.
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap notfound">
	<p class="notfound__code" aria-hidden="true">404</p>
	<h1 class="display"><?php esc_html_e( 'Page not found', 'synthfix' ); ?></h1>
	<p class="lead"><?php esc_html_e( 'The address is wrong or the page has moved. Search for a spare part or start with the brands.', 'synthfix' ); ?></p>
	<?php sf_search_form( 's-404' ); ?>
	<div class="hero__actions">
		<a class="btn" href="<?php echo esc_url( sf_page_url( 'spare-parts' ) ); ?>"><?php esc_html_e( 'Browse spare parts', 'synthfix' ); ?></a>
		<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'synthfix' ); ?></a>
	</div>
</div>
<?php
get_footer();
