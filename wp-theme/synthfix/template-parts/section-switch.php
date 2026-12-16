<?php
/**
 * Spare parts / Repairs / Full restorations switch above the catalogue.
 *
 * @var array $args current: spare-parts | repairs | restorations
 */

defined( 'ABSPATH' ) || exit;
$sf_cur   = $args['current'] ?? '';
$sf_links = array(
	'spare-parts'  => array( sf_page_url( 'spare-parts' ), 'puzzle', __( 'Spare parts', 'synthfix' ) ),
	'repairs'      => array( get_post_type_archive_link( 'sf_repair' ), 'wrench', __( 'Repairs', 'synthfix' ) ),
	'restorations' => array( get_post_type_archive_link( 'sf_restoration' ), 'paintbrush', __( 'Full restorations', 'synthfix' ) ),
);
?>
<nav class="set-switch" aria-label="<?php esc_attr_e( 'Choose a section', 'synthfix' ); ?>">
	<?php foreach ( $sf_links as $sf_key => list( $sf_url, $sf_icon_name, $sf_label ) ) : ?>
		<a href="<?php echo esc_url( $sf_url ); ?>"<?php echo $sf_key === $sf_cur ? ' aria-current="page"' : ''; ?>><?php sf_the_icon( $sf_icon_name ); ?><?php echo esc_html( $sf_label ); ?></a>
	<?php endforeach; ?>
</nav>
