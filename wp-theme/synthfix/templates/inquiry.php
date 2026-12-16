<?php
/**
 * Template Name: Inquiry list
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="wrap pb-section">
		<?php sf_crumbs( array( sf_crumb_home(), array( get_the_title(), '' ) ) ); ?>
		<header class="page-head">
			<h1 class="display"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php else : ?>
				<p class="lead"><?php esc_html_e( 'There is no checkout. Collect the parts you need, send us the list and we will confirm availability, price and shipping by email.', 'synthfix' ); ?></p>
			<?php endif; ?>
		</header>
		<div class="inquiry-page"><?php get_template_part( 'template-parts/inquiry' ); ?></div>
	</div>
	<?php
endwhile;
get_footer();
