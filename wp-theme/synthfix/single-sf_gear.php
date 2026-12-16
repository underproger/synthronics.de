<?php
/**
 * Instrument for sale.
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$sf_id     = get_the_ID();
	$sf_model  = (int) sf_field( 'model', $sf_id, 0 );
	$sf_m      = sf_catalog()['models'][ $sf_model ] ?? null;
	$sf_gal    = (array) sf_field( 'gallery', $sf_id, array() );
	$sf_head   = sf_field( 'headline', $sf_id );
	$sf_serial = sf_field( 'serial', $sf_id );
	$sf_status = sf_field( 'status', $sf_id, 'available' );
	$sf_item   = sf_inquiry_item( 'gear-' . $sf_id, $sf_m ? get_term( $sf_m['brand'] )->name : '', $sf_head ? $sf_head : get_the_title(), $sf_serial ? 'S/N ' . $sf_serial : '', $sf_gal ? wp_get_attachment_image_url( (int) $sf_gal[0], 'sf-card' ) : '', get_permalink() );
	?>
	<div class="wrap pb-section">
		<?php sf_crumbs( array( sf_crumb_home(), array( __( 'Gear for sale', 'synthfix' ), get_post_type_archive_link( 'sf_gear' ) ), array( get_the_title(), '' ) ) ); ?>
		<div class="product">
			<?php echo sf_gallery( $sf_gal, get_the_title(), 'piano' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="summary">
				<span class="page-head__context"><?php esc_html_e( 'Gear for sale', 'synthfix' ); ?></span>
				<h1 class="display summary__title"><?php the_title(); ?></h1>
				<?php if ( $sf_head ) : ?>
					<p class="summary__intro"><strong><?php echo esc_html( $sf_head ); ?></strong></p>
				<?php endif; ?>
				<?php if ( 'available' === $sf_status ) : ?>
					<form class="js-add-to-inquiry" action="<?php echo esc_url( sf_page_url( 'inquiry' ) ); ?>" data-item="<?php echo $sf_item; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
						<div class="buy"><button class="btn" type="submit"><?php sf_the_icon( 'shopping-cart' ); ?><?php esc_html_e( 'Ask about this instrument', 'synthfix' ); ?></button></div>
						<p class="buy-note"><?php esc_html_e( 'No online checkout: send us an inquiry and we will reply with price and shipping.', 'synthfix' ); ?></p>
					</form>
				<?php else : ?>
					<p class="stock stock--out"><?php echo esc_html( 'sold' === $sf_status ? __( 'Sold', 'synthfix' ) : __( 'Reserved', 'synthfix' ) ); ?></p>
				<?php endif; ?>
				<div class="product-meta">
					<?php if ( $sf_serial ) : ?>
						<p><?php esc_html_e( 'S/N', 'synthfix' ); ?>: <?php echo esc_html( $sf_serial ); ?></p>
					<?php endif; ?>
					<?php if ( $sf_m ) : ?>
						<p><?php esc_html_e( 'Model', 'synthfix' ); ?>: <a href="<?php echo esc_url( $sf_m['url'] ); ?>"><?php echo esc_html( $sf_m['label'] ); ?></a></p>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php echo sf_info_tabs( array( array( __( 'Description', 'synthfix' ), apply_filters( 'the_content', get_the_content() ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>
	</div>
	<?php
endwhile;
get_footer();
