<?php
/**
 * Gear for sale.
 */

defined( 'ABSPATH' ) || exit;
get_header();
sf_search_band();
$sf_intro = sf_option( 'gear_intro' );
?>
<div class="wrap pb-section">
	<?php sf_crumbs( array( sf_crumb_home(), array( __( 'Gear for sale', 'synthfix' ), '' ) ) ); ?>
	<header class="page-head">
		<h1 class="display"><?php esc_html_e( 'Discover used gear in top condition', 'synthfix' ); ?></h1>
		<?php if ( $sf_intro ) : ?>
			<p class="lead"><?php echo esc_html( $sf_intro ); ?></p>
		<?php endif; ?>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="product-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				$sf_gal    = (array) sf_field( 'gallery', get_the_ID(), array() );
				$sf_thumb  = has_post_thumbnail() ? get_post_thumbnail_id() : (int) ( $sf_gal[0] ?? 0 );
				$sf_model  = (int) sf_field( 'model', get_the_ID(), 0 );
				$sf_m      = sf_catalog()['models'][ $sf_model ] ?? null;
				$sf_status = sf_field( 'status', get_the_ID(), 'available' );
				?>
				<a class="product-card" href="<?php the_permalink(); ?>">
					<span class="product-card__media"><?php echo $sf_thumb ? wp_get_attachment_image( $sf_thumb, 'sf-card', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : sf_icon( 'piano' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="product-card__body">
						<?php if ( $sf_m ) : ?>
							<span class="product-card__fit"><?php echo esc_html( $sf_m['label'] ); ?></span>
						<?php endif; ?>
						<span class="product-card__title"><?php echo esc_html( sf_field( 'headline', get_the_ID(), get_the_title() ) ); ?></span>
						<?php if ( 'available' !== $sf_status ) : ?>
							<span class="stock stock--out"><?php echo esc_html( 'sold' === $sf_status ? __( 'Sold', 'synthfix' ) : __( 'Reserved', 'synthfix' ) ); ?></span>
						<?php elseif ( sf_field( 'serial', get_the_ID() ) ) : ?>
							<span class="product-card__sku"><?php echo esc_html( 'S/N ' . sf_field( 'serial', get_the_ID() ) ); ?></span>
						<?php endif; ?>
					</span>
				</a>
			<?php endwhile; ?>
		</div>
	<?php else : ?>
		<div class="empty-note"><?php sf_the_icon( 'info' ); ?><p><?php esc_html_e( 'Nothing for sale at the moment.', 'synthfix' ); ?></p></div>
	<?php endif; ?>
</div>
<?php
get_footer();
