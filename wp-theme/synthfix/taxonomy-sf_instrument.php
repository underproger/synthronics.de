<?php
/**
 * Instrument type: all brands and models.
 */

defined( 'ABSPATH' ) || exit;
get_header();
sf_search_band();
$sf_term = get_queried_object();
$sf_type = sf_catalog()['types'][ $sf_term->term_id ] ?? null;
$sf_n    = $sf_type ? array_sum( array_map( fn ( $b ) => count( $b['models'] ), $sf_type['brands'] ) ) : 0;
?>
<div class="wrap pb-section">
	<?php sf_crumbs( array( sf_crumb_home(), sf_crumb_parts(), array( $sf_term->name, '' ) ) ); ?>
	<header class="page-head type-head">
		<div>
			<span class="page-head__context"><?php echo esc_html( sf_count( $sf_n, '%s model', '%s models' ) ); ?></span>
			<h1 class="display"><?php echo esc_html( $sf_term->name ); ?></h1>
			<?php if ( ! empty( $sf_type['lead'] ) ) : ?>
				<p class="lead"><?php echo esc_html( $sf_type['lead'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		if ( ! empty( $sf_type['intro'] ) ) {
			echo '<div class="type-intro prose"><p>' . nl2br( esc_html( $sf_type['intro'] ) ) . '</p></div>';
		} elseif ( current_user_can( 'edit_term', $sf_term->term_id ) ) {
			echo sf_text_slot( __( 'Place for a short introduction (Spare parts → Instrument types → Introduction). Only you see this note.', 'synthfix' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
	</header>
	<?php get_template_part( 'template-parts/section-switch', null, array( 'current' => 'spare-parts' ) ); ?>
	<?php echo sf_type_sections( $sf_term->term_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
<?php
get_footer();
