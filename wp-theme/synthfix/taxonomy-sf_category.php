<?php
/**
 * Product category: parts of all models with filters by instrument, brand and model.
 */

defined( 'ABSPATH' ) || exit;
get_header();
$sf_term = get_queried_object();
$sf_cat  = sf_catalog();
$sf_c    = $sf_cat['categories'][ $sf_term->term_id ] ?? array( 'note' => '' );
$sf_ids  = array_keys( array_filter( $sf_cat['products'], fn ( $p ) => $p['category'] === $sf_term->term_id ) );
// parts with a SKU first, parts on request after them
usort( $sf_ids, fn ( $a, $b ) => (int) $sf_cat['products'][ $a ]['request'] <=> (int) $sf_cat['products'][ $b ]['request'] );
?>
<div class="wrap pb-section">
	<?php sf_crumbs( array( sf_crumb_home(), array( __( 'Spare parts', 'synthfix' ), sf_page_url( 'spare-parts' ) . '#categories' ), array( $sf_term->name, '' ) ) ); ?>
	<header class="page-head">
		<span class="page-head__context"><?php esc_html_e( 'Category', 'synthfix' ); ?></span>
		<h1 class="display"><?php echo esc_html( $sf_term->name ); ?></h1>
		<?php if ( $sf_c['note'] ) : ?>
			<p class="lead"><?php echo esc_html( $sf_c['note'] ); ?></p>
		<?php endif; ?>
	</header>
	<div class="with-aside">
		<aside class="aside-card" aria-labelledby="aside-cat">
			<div class="aside-card__body">
				<p class="aside-card__title" id="aside-cat"><?php esc_html_e( 'Categories', 'synthfix' ); ?></p>
				<nav class="aside-links" aria-label="<?php esc_attr_e( 'Categories', 'synthfix' ); ?>"><?php echo sf_category_links( $sf_term->term_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></nav>
			</div>
		</aside>
		<?php
		if ( $sf_ids ) {
			/* translators: %s: category name */
			echo sf_product_filter( $sf_ids, array( 'facets' => array( 'type', 'brand', 'model' ), 'empty' => sprintf( __( 'No %s for this selection yet.', 'synthfix' ), mb_strtolower( $sf_term->name ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			echo '<div class="empty-note">' . sf_icon( 'info' ) . '<p>' . esc_html__( 'No products in this category yet.', 'synthfix' ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
	</div>
</div>
<?php
get_footer();
