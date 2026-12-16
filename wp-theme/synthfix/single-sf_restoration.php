<?php
/**
 * Full restoration of a model: text, photos, before/after.
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$sf_id    = get_the_ID();
	$sf_model = (int) sf_field( 'model', $sf_id, 0 );
	$sf_m     = sf_catalog()['models'][ $sf_model ] ?? null;
	$sf_gal   = (array) sf_field( 'gallery', $sf_id, array() );
	$sf_text  = '' !== trim( get_the_content() );
	?>
	<div class="wrap pb-section">
		<?php get_template_part( 'template-parts/service-head', null, array( 'kind' => 'restoration', 'model' => $sf_model ) ); ?>
		<?php if ( $sf_gal ) : ?>
			<div class="product product--service">
				<?php echo sf_gallery( $sf_gal, get_the_title(), 'paintbrush' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<div class="summary">
					<?php if ( $sf_text ) : ?>
						<div class="prose"><?php the_content(); ?></div>
					<?php endif; ?>
					<div class="service-empty__actions">
						<a class="btn" href="<?php echo esc_url( sf_page_url( 'repair-inquiry' ) ); ?>"><?php sf_the_icon( 'send' ); ?><?php esc_html_e( 'Send an inquiry', 'synthfix' ); ?></a>
					</div>
				</div>
			</div>
		<?php else : ?>
			<div class="service-empty">
				<?php
				if ( $sf_text ) {
					echo '<div class="prose">' . apply_filters( 'the_content', get_the_content() ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				} else {
					/* translators: %s: model */
					echo sf_text_slot( sprintf( __( 'Restoration information for the %s to follow.', 'synthfix' ), $sf_m ? $sf_m['label'] : get_the_title() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
				<div class="service-empty__actions">
					<a class="btn" href="<?php echo esc_url( sf_page_url( 'repair-inquiry' ) ); ?>"><?php sf_the_icon( 'send' ); ?><?php esc_html_e( 'Send an inquiry', 'synthfix' ); ?></a>
					<?php if ( $sf_m ) : ?>
						<a class="text-link" href="<?php echo esc_url( $sf_m['url'] ); ?>"><?php echo esc_html( sprintf( /* translators: %s: model */ __( 'Spare parts for the %s', 'synthfix' ), $sf_m['label'] ) ); ?><?php sf_the_icon( 'chevron-right' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
		<?php echo sf_compare_block( $sf_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
	<?php
endwhile;
get_footer();
