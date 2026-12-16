<?php
/**
 * Spare part: photos, add to inquiry, SKU, fits, description and tabs, before/after, more parts of the model.
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$sf_id   = get_the_ID();
	$sf_cat  = sf_catalog();
	$sf_p    = $sf_cat['products'][ $sf_id ] ?? null;
	$sf_cats = get_the_terms( $sf_id, 'sf_category' );
	$sf_c    = ( $sf_cats && ! is_wp_error( $sf_cats ) ) ? ( $sf_cat['categories'][ $sf_cats[0]->term_id ] ?? null ) : null;
	$sf_ids  = $sf_p ? $sf_p['models'] : array_filter( array_map( 'intval', (array) get_post_meta( $sf_id, 'models', true ) ) );
	$sf_one  = 1 === count( $sf_ids ) ? reset( $sf_ids ) : 0;
	$sf_sku  = (string) get_post_meta( $sf_id, 'sku', true );
	$sf_req  = 'on_request' === get_post_meta( $sf_id, 'availability', true );
	$sf_gal  = (array) sf_field( 'gallery', $sf_id, array() );
	if ( has_post_thumbnail() && ! in_array( get_post_thumbnail_id(), array_map( 'intval', $sf_gal ), true ) ) {
		array_unshift( $sf_gal, get_post_thumbnail_id() );
	}
	$sf_img   = $sf_gal ? wp_get_attachment_image_url( (int) $sf_gal[0], 'sf-card' ) : sf_placeholder_url( $sf_c['slug'] ?? '' );
	$sf_brand = $sf_one ? get_term( $sf_cat['models'][ $sf_one ]['brand'] )->name : get_bloginfo( 'name' );
	$sf_item  = sf_inquiry_item( (string) $sf_id, $sf_brand, get_the_title(), $sf_req ? __( 'on request', 'synthfix' ) : $sf_sku, $sf_img, get_permalink() );
	$sf_crumb = array( sf_crumb_home(), sf_crumb_parts() );
	if ( $sf_c ) {
		$sf_crumb[] = array( $sf_c['name'], $sf_c['url'] );
	}
	$sf_crumb[] = array( get_the_title(), '' );
	$sf_tabs    = array( array( __( 'Description', 'synthfix' ), apply_filters( 'the_content', get_the_content() ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	foreach ( (array) sf_field( 'tabs', $sf_id, array() ) as $sf_tab ) {
		$sf_tabs[] = array( $sf_tab['title'], $sf_tab['content'] );
	}
	?>
	<div class="wrap pb-section">
		<?php sf_crumbs( $sf_crumb ); ?>
		<div class="product">
			<?php echo sf_gallery( $sf_gal, get_the_title(), $sf_c['icon'] ?? 'puzzle' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<div class="summary">
				<span class="page-head__context">
					<?php
					echo esc_html(
						$sf_one
							/* translators: %s: model */
							? sprintf( __( 'For %s', 'synthfix' ), $sf_cat['models'][ $sf_one ]['label'] )
							/* translators: %s: number of models */
							: sprintf( __( 'For %s', 'synthfix' ), sf_count( count( $sf_ids ), '%s model', '%s models' ) )
					);
					?>
				</span>
				<h1 class="display summary__title"><?php the_title(); ?></h1>
				<?php if ( sf_field( 'intro', $sf_id ) ) : ?>
					<p class="summary__intro"><?php echo wp_kses( sf_field( 'intro', $sf_id ), sf_inline_tags() ); ?></p>
				<?php elseif ( $sf_req ) : ?>
					<p class="summary__intro"><?php echo esc_html( sf_field( 'request_note', $sf_id, __( 'Several parts available. Ask us for details.', 'synthfix' ) ) ); ?></p>
				<?php endif; ?>

				<form class="js-add-to-inquiry" action="<?php echo esc_url( sf_page_url( 'inquiry' ) ); ?>" data-item="<?php echo $sf_item; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sf_inquiry_item ?>">
					<div class="buy">
						<div class="qty">
							<button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'synthfix' ); ?>"><?php sf_the_icon( 'minus' ); ?></button>
							<input type="number" name="quantity" value="1" min="1" inputmode="numeric" aria-label="<?php esc_attr_e( 'Quantity', 'synthfix' ); ?>">
							<button type="button" data-step="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'synthfix' ); ?>"><?php sf_the_icon( 'plus' ); ?></button>
						</div>
						<button class="btn" type="submit"><?php sf_the_icon( 'shopping-cart' ); ?><?php esc_html_e( 'Add to inquiry', 'synthfix' ); ?></button>
					</div>
					<p class="buy-note"><?php esc_html_e( 'No online checkout: send us an inquiry and we will reply with price, availability and shipping.', 'synthfix' ); ?></p>
				</form>

				<div class="product-meta">
					<?php if ( $sf_sku ) : ?>
						<p><?php esc_html_e( 'SKU', 'synthfix' ); ?>: <?php echo esc_html( $sf_sku ); ?></p>
					<?php endif; ?>
					<?php if ( $sf_c ) : ?>
						<p><?php esc_html_e( 'Category', 'synthfix' ); ?>: <a href="<?php echo esc_url( $sf_c['url'] ); ?>"><?php echo esc_html( $sf_c['name'] ); ?></a></p>
					<?php endif; ?>
					<?php if ( $sf_ids ) : ?>
						<p><?php esc_html_e( 'Fits', 'synthfix' ); ?>:
							<?php
							echo implode( ', ', array_map( fn ( $mid ) => isset( $sf_cat['models'][ $mid ] ) ? '<a href="' . esc_url( $sf_cat['models'][ $mid ]['url'] ) . '">' . esc_html( $sf_cat['models'][ $mid ]['label'] ) . '</a>' : '', $sf_ids ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							?>
						</p>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<?php echo sf_info_tabs( $sf_tabs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php echo sf_compare_block( $sf_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

		<?php
		$sf_more = $sf_one ? array_slice( array_values( array_diff( $sf_cat['models'][ $sf_one ]['products'], array( $sf_id ) ) ), 0, 4 ) : array();
		if ( $sf_more ) :
			?>
			<section class="related" aria-labelledby="h-related">
				<div class="section-head">
					<h2 class="h3" id="h-related"><?php echo esc_html( sprintf( /* translators: %s: model */ __( 'More for the %s', 'synthfix' ), $sf_cat['models'][ $sf_one ]['label'] ) ); ?></h2>
					<a class="text-link" href="<?php echo esc_url( $sf_cat['models'][ $sf_one ]['url'] ); ?>"><?php esc_html_e( 'All parts', 'synthfix' ); ?><?php sf_the_icon( 'chevron-right' ); ?></a>
				</div>
				<div class="product-grid">
					<?php
					foreach ( $sf_more as $sf_pid ) {
						echo sf_product_card( $sf_pid, false, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</section>
		<?php endif; ?>
	</div>
	<?php
endwhile;
get_footer();
