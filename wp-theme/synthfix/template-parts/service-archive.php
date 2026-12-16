<?php
/**
 * List of models with a repair (rep) or restoration (reno) page.
 *
 * @var array $args kind: rep | reno
 */

defined( 'ABSPATH' ) || exit;
$sf_kind  = $args['kind'];
$sf_title = 'rep' === $sf_kind ? __( 'Repairs', 'synthfix' ) : __( 'Full restorations', 'synthfix' );
$sf_intro = sf_option( 'rep' === $sf_kind ? 'repairs_intro' : 'restorations_intro' );
$sf_n     = sf_service_count( $sf_kind );
sf_search_band();
?>
<div class="wrap pb-section">
	<?php sf_crumbs( array( sf_crumb_home(), array( $sf_title, '' ) ) ); ?>
	<header class="page-head type-head">
		<div>
			<span class="page-head__context"><?php echo esc_html( sf_count( $sf_n, '%s model', '%s models' ) ); ?></span>
			<h1 class="display"><?php echo esc_html( $sf_title ); ?></h1>
		</div>
		<?php
		if ( $sf_intro ) {
			echo '<div class="type-intro prose"><p>' . nl2br( esc_html( $sf_intro ) ) . '</p></div>';
		} elseif ( current_user_can( 'edit_theme_options' ) ) {
			echo sf_text_slot( __( 'Place for a short introduction (Site settings → Introductions). Only you see this note.', 'synthfix' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
	</header>
	<?php get_template_part( 'template-parts/section-switch', null, array( 'current' => 'rep' === $sf_kind ? 'repairs' : 'restorations' ) ); ?>
	<?php echo sf_service_sections( $sf_kind ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
