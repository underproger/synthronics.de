<?php
/**
 * Text pages (legal pages, shipping, returns …).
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
		</header>
		<?php if ( '' !== trim( get_the_content() ) ) : ?>
			<div class="prose"><?php the_content(); ?></div>
		<?php else : ?>
			<div class="empty-note">
				<?php sf_the_icon( 'info' ); ?>
				<p>
					<?php
					/* translators: %s: link to the contact page */
					printf( esc_html__( 'This page is being prepared. If you have questions, reach us via the %s.', 'synthfix' ), '<a href="' . esc_url( sf_page_url( 'contact' ) ) . '">' . esc_html__( 'contact page', 'synthfix' ) . '</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</p>
			</div>
		<?php endif; ?>
	</div>
	<?php
endwhile;
get_footer();
