<?php
/**
 * Model: all its spare parts with a category filter, links to repair and restoration.
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$sf_cat = sf_catalog();
	$sf_m   = $sf_cat['models'][ get_the_ID() ] ?? null;
	if ( ! $sf_m ) {
		echo '<div class="wrap pb-section"><h1 class="display">' . esc_html( get_the_title() ) . '</h1></div>';
		continue;
	}
	$sf_type  = $sf_cat['types'][ $sf_m['type'] ] ?? null;
	$sf_brand = $sf_type['brands'][ $sf_m['brand'] ] ?? null;
	$sf_ids   = array_merge( $sf_m['products'], $sf_m['requests'] );
	$sf_crumb = array( sf_crumb_home(), sf_crumb_parts() );
	if ( $sf_type ) {
		$sf_crumb[] = array( $sf_type['name'], $sf_type['url'] );
		if ( $sf_brand ) {
			$sf_crumb[] = array( $sf_brand['name'], $sf_type['url'] . '#' . $sf_type['slug'] . '-' . $sf_brand['slug'] );
		}
	}
	$sf_crumb[] = array( $sf_m['name'], '' );
	?>
	<div class="wrap pb-section">
		<?php sf_crumbs( $sf_crumb ); ?>
		<header class="page-head">
			<span class="page-head__context"><?php echo esc_html( $sf_brand['name'] ?? '' ); ?></span>
			<h1 class="display"><?php echo esc_html( $sf_m['name'] ); ?><?php echo $sf_m['alias'] ? ' <span class="display__alias">' . esc_html( $sf_m['alias'] ) . '</span>' : ''; ?></h1>
		</header>

		<div class="with-aside">
			<aside class="aside-card" aria-label="<?php esc_attr_e( 'About this model', 'synthfix' ); ?>">
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="aside-card__media"><?php the_post_thumbnail( 'sf-card', array( 'alt' => '' ) ); ?></div>
				<?php else : ?>
					<div class="aside-card__media model-photo"><?php sf_the_icon( $sf_type['icon'] ?? 'piano', 'model-card__placeholder' ); ?><span class="model-photo__label"><?php esc_html_e( 'Model photo', 'synthfix' ); ?></span></div>
				<?php endif; ?>
				<div class="aside-card__body">
					<p class="aside-card__title"><?php echo esc_html( $sf_m['name'] ); ?></p>
					<nav class="aside-links" aria-label="<?php esc_attr_e( 'More for this model', 'synthfix' ); ?>">
						<?php if ( $sf_m['repair'] ) : ?>
							<a href="<?php echo esc_url( get_permalink( $sf_m['repair'] ) ); ?>"><?php sf_the_icon( 'wrench' ); ?><?php esc_html_e( 'Repair', 'synthfix' ); ?><?php sf_the_icon( 'chevron-right' ); ?></a>
						<?php endif; ?>
						<?php if ( $sf_m['restoration'] ) : ?>
							<a href="<?php echo esc_url( get_permalink( $sf_m['restoration'] ) ); ?>"><?php sf_the_icon( 'paintbrush' ); ?><?php esc_html_e( 'Full restoration', 'synthfix' ); ?><?php sf_the_icon( 'chevron-right' ); ?></a>
						<?php endif; ?>
						<a href="<?php echo esc_url( sf_page_url( 'repair-inquiry' ) ); ?>"><?php sf_the_icon( 'send' ); ?><?php esc_html_e( 'Send an inquiry', 'synthfix' ); ?><?php sf_the_icon( 'chevron-right' ); ?></a>
					</nav>
				</div>
			</aside>

			<div>
				<?php if ( '' !== trim( get_the_content() ) ) : ?>
					<div class="prose model-intro"><?php the_content(); ?></div>
				<?php endif; ?>
				<?php
				if ( $sf_ids ) {
					echo sf_product_filter( $sf_ids, array( 'facets' => array( 'cat' ), 'show_fit' => false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				} else {
					echo '<div class="empty-note">' . sf_icon( 'info' ) . '<p>' . esc_html__( 'No spare parts listed for this model yet.', 'synthfix' ) . ' <a href="' . esc_url( sf_page_url( 'repair-inquiry' ) ) . '">' . esc_html__( 'Send us an inquiry', 'synthfix' ) . '</a> ' . esc_html__( 'and we will check what we can do.', 'synthfix' ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		</div>
	</div>
	<?php
endwhile;
get_footer();
