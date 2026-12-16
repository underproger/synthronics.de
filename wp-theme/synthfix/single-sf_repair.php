<?php
/**
 * Repair of a model: text, PDF report with a one-time code.
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$sf_id    = get_the_ID();
	$sf_model = (int) sf_field( 'model', $sf_id, 0 );
	$sf_m     = sf_catalog()['models'][ $sf_model ] ?? null;
	$sf_file  = (int) sf_field( 'report_file', $sf_id, 0 );
	$sf_title = sf_field( 'report_title', $sf_id );
	$sf_cover = sf_field( 'report_cover', $sf_id );
	$sf_text  = '' !== trim( get_the_content() );
	$sf_parts = $sf_m ? '<a class="text-link" href="' . esc_url( $sf_m['url'] ) . '">' . esc_html( sprintf( /* translators: %s: model */ __( 'Spare parts for the %s', 'synthfix' ), $sf_m['label'] ) ) . sf_icon( 'chevron-right' ) . '</a>' : '';
	?>
	<div class="wrap pb-section">
		<?php get_template_part( 'template-parts/service-head', null, array( 'kind' => 'repair', 'model' => $sf_model ) ); ?>

		<?php if ( $sf_text ) : ?>
			<div class="prose service-text"><?php the_content(); ?></div>
		<?php endif; ?>

		<?php if ( $sf_file || $sf_title ) : ?>
			<div class="repair-doc">
				<?php if ( $sf_cover ) : ?>
					<figure class="repair-doc__cover"><?php echo wp_get_attachment_image( $sf_cover, 'sf-card', false, array( 'alt' => __( 'First page of the repair report', 'synthfix' ), 'loading' => 'lazy' ) ); ?></figure>
				<?php endif; ?>
				<div class="repair-doc__body">
					<?php if ( $sf_title ) : ?>
						<h2 class="h3"><?php echo esc_html( $sf_title ); ?></h2>
					<?php endif; ?>
					<dl class="repair-doc__facts">
						<div><dt><?php esc_html_e( 'Format', 'synthfix' ); ?></dt><dd>PDF</dd></div>
						<?php if ( sf_field( 'report_pages', $sf_id ) ) : ?>
							<div><dt><?php esc_html_e( 'Pages', 'synthfix' ); ?></dt><dd><?php echo (int) sf_field( 'report_pages', $sf_id ); ?></dd></div>
						<?php endif; ?>
						<?php if ( sf_field( 'report_language', $sf_id ) ) : ?>
							<div><dt><?php esc_html_e( 'Language', 'synthfix' ); ?></dt><dd><?php echo esc_html( sf_field( 'report_language', $sf_id ) ); ?></dd></div>
						<?php endif; ?>
					</dl>
					<form class="repair-doc__form js-demo-form" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" novalidate data-ajax>
						<input type="hidden" name="action" value="sf_code">
						<input type="hidden" name="repair" value="<?php echo (int) $sf_id; ?>">
						<?php wp_nonce_field( 'sf_code_' . $sf_id, 'sf_nonce', false ); ?>
						<div class="field">
							<label for="code"><?php esc_html_e( 'One-time code', 'synthfix' ); ?></label>
							<input id="code" name="code" type="text" autocomplete="one-time-code" spellcheck="false" required>
						</div>
						<button class="btn" type="submit"><?php sf_the_icon( 'download' ); ?><?php esc_html_e( 'Download PDF', 'synthfix' ); ?></button>
						<p class="form-response" role="status"></p>
					</form>
					<p class="repair-doc__note"><?php esc_html_e( 'No code yet?', 'synthfix' ); ?> <a href="<?php echo esc_url( sf_page_url( 'repair-inquiry' ) ); ?>"><?php esc_html_e( 'Send us an inquiry', 'synthfix' ); ?></a>.</p>
					<?php echo $sf_parts; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		<?php else : ?>
			<div class="service-empty">
				<?php
				if ( ! $sf_text ) {
					/* translators: %s: model */
					echo sf_text_slot( sprintf( __( 'Repair information for the %s to follow.', 'synthfix' ), $sf_m ? $sf_m['label'] : get_the_title() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
				<div class="service-empty__actions">
					<a class="btn" href="<?php echo esc_url( sf_page_url( 'repair-inquiry' ) ); ?>"><?php sf_the_icon( 'send' ); ?><?php esc_html_e( 'Send an inquiry', 'synthfix' ); ?></a>
					<?php echo $sf_parts; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
endwhile;
get_footer();
