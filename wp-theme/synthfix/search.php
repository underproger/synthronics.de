<?php
/**
 * Search results.
 */

defined( 'ABSPATH' ) || exit;
get_header();
sf_search_band();
$sf_types = array(
	'sf_product'     => array( 'puzzle', __( 'Spare part', 'synthfix' ) ),
	'sf_model'       => array( 'piano', __( 'Model', 'synthfix' ) ),
	'sf_repair'      => array( 'wrench', __( 'Repair', 'synthfix' ) ),
	'sf_restoration' => array( 'paintbrush', __( 'Full restoration', 'synthfix' ) ),
	'sf_gear'        => array( 'shopping-cart', __( 'Gear for sale', 'synthfix' ) ),
	'page'           => array( 'file-text', __( 'Page', 'synthfix' ) ),
);
?>
<div class="wrap wrap--narrow pb-section">
	<header class="page-head">
		<h1 class="display"><?php esc_html_e( 'Search results for:', 'synthfix' ); ?> <span class="muted"><?php echo esc_html( get_search_query() ); ?></span></h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<ul class="results">
			<?php
			while ( have_posts() ) :
				the_post();
				list( $sf_icon_name, $sf_label ) = $sf_types[ get_post_type() ] ?? array( 'file-text', '' );
				$sf_thumb = get_post_thumbnail_id();
				if ( ! $sf_thumb && in_array( get_post_type(), array( 'sf_product', 'sf_gear', 'sf_restoration' ), true ) ) {
					$sf_gal   = (array) sf_field( 'gallery', get_the_ID(), array() );
					$sf_thumb = (int) ( $sf_gal[0] ?? 0 );
				}
				$sf_sku = 'sf_product' === get_post_type() ? get_post_meta( get_the_ID(), 'sku', true ) : '';
				?>
				<li class="result">
					<a href="<?php the_permalink(); ?>">
						<?php if ( $sf_thumb ) : ?>
							<?php echo wp_get_attachment_image( $sf_thumb, 'sf-card', false, array( 'class' => 'result__thumb', 'alt' => '', 'loading' => 'lazy' ) ); ?>
						<?php else : ?>
							<span class="result__thumb result__thumb--icon"><?php sf_the_icon( $sf_icon_name ); ?></span>
						<?php endif; ?>
						<div>
							<span class="result__type"><?php sf_the_icon( $sf_icon_name ); ?><?php echo esc_html( $sf_label ); ?></span>
							<span class="result__title"><?php the_title(); ?></span>
							<p class="result__excerpt"><?php echo esc_html( $sf_sku ? $sf_sku : wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
						</div>
					</a>
				</li>
			<?php endwhile; ?>
		</ul>
	<?php else : ?>
		<div class="empty-note"><?php sf_the_icon( 'info' ); ?><p><?php esc_html_e( 'Nothing found. Try a model name, a brand or a SKU.', 'synthfix' ); ?></p></div>
	<?php endif; ?>
</div>
<?php
get_footer();
