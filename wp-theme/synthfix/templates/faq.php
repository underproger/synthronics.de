<?php
/**
 * Template Name: FAQ (questions in fields)
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$sf_faq = sf_field( 'faq', get_the_ID(), array() );
	?>
	<div class="wrap pb-section">
		<?php sf_crumbs( array( sf_crumb_home(), array( get_the_title(), '' ) ) ); ?>
		<header class="page-head"><h1 class="display"><?php the_title(); ?></h1></header>
		<?php if ( '' !== trim( get_the_content() ) ) : ?>
			<div class="prose page-intro"><?php the_content(); ?></div>
		<?php endif; ?>
		<?php if ( $sf_faq ) : ?>
			<div class="accordion">
				<?php foreach ( $sf_faq as $sf_q ) : ?>
					<details class="accordion__item">
						<summary><?php echo esc_html( $sf_q['question'] ); ?><?php sf_the_icon( 'chevron-down' ); ?></summary>
						<div class="accordion__body prose"><?php echo wp_kses_post( $sf_q['answer'] ); ?></div>
					</details>
				<?php endforeach; ?>
			</div>
		<?php elseif ( '' === trim( get_the_content() ) ) : ?>
			<div class="empty-note"><?php sf_the_icon( 'info' ); ?><p><?php printf( esc_html__( 'This page is being prepared. If you have questions, reach us via the %s.', 'synthfix' ), '<a href="' . esc_url( sf_page_url( 'contact' ) ) . '">' . esc_html__( 'contact page', 'synthfix' ) . '</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
		<?php endif; ?>
	</div>
	<?php
endwhile;
get_footer();
