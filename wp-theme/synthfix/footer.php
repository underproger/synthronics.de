<?php
/**
 * Facts, footer, inquiry drawer, icon templates, lightbox.
 */

defined( 'ABSPATH' ) || exit;
$sf_phone = sf_option( 'phone', '+49 160 2380327' );
$sf_facts = sf_field( 'facts', 'option', array() );
?>
</main>

<?php if ( $sf_facts ) : ?>
<section class="facts" aria-label="<?php esc_attr_e( 'Why Synthfix', 'synthfix' ); ?>">
	<ul class="wrap facts__list">
		<?php foreach ( $sf_facts as $sf_fact ) : ?>
			<li class="fact"><?php sf_the_icon( $sf_fact['icon'] ? $sf_fact['icon'] : 'award' ); ?><span><?php echo esc_html( sf_t( $sf_fact['text'] ) ); ?></span></li>
		<?php endforeach; ?>
	</ul>
</section>
<?php endif; ?>

<footer class="site-footer">
	<div class="wrap site-footer__grid">
		<div class="site-footer__brand">
			<img class="site-footer__logo" src="<?php echo esc_url( SF_URI . '/assets/img/logo-inverse.svg' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="221" height="28" loading="lazy">
			<address>
				<?php echo nl2br( esc_html( sf_option( 'address' ) ) ); ?><br>
				<a href="<?php echo esc_attr( sf_tel( $sf_phone ) ); ?>"><?php echo esc_html( $sf_phone ); ?></a>
			</address>
		</div>
		<?php
		foreach ( array( 'footer_info' => 'f-info', 'footer_misc' => 'f-misc' ) as $sf_location => $sf_id ) {
			if ( ! has_nav_menu( $sf_location ) ) {
				continue;
			}
			$sf_menu = wp_get_nav_menu_object( get_nav_menu_locations()[ $sf_location ] );
			echo '<nav class="site-footer__col" aria-labelledby="' . esc_attr( $sf_id ) . '"><h2 class="site-footer__title" id="' . esc_attr( $sf_id ) . '">' . esc_html( $sf_menu ? $sf_menu->name : '' ) . '</h2>';
			wp_nav_menu(
				array(
					'theme_location' => $sf_location,
					'container'      => false,
					'items_wrap'     => '%3$s',
					'depth'          => 1,
					'walker'         => new SF_Link_Walker(),
				)
			);
			echo '</nav>';
		}
		?>
	</div>
	<div class="wrap">
		<div class="site-footer__bottom">
			<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> synthfix.tech</p>
			<?php sf_language_switch(); ?>
		</div>
	</div>
</footer>

<?php if ( ! is_page_template( 'templates/inquiry.php' ) ) : ?>
<div class="drawer" id="inquiry-drawer" inert>
	<div class="drawer__backdrop js-drawer-close"></div>
	<div class="drawer__panel" role="dialog" aria-modal="true" aria-labelledby="inq-title">
		<button class="icon-btn drawer__close js-drawer-close" type="button" aria-label="<?php esc_attr_e( 'Close', 'synthfix' ); ?>"><?php sf_the_icon( 'x' ); ?></button>
		<?php get_template_part( 'template-parts/inquiry' ); ?>
	</div>
</div>
<?php endif; ?>

<?php foreach ( array( 'minus', 'plus', 'trash-2', 'file-text', 'x' ) as $sf_icon_name ) : ?>
<template id="icon-<?php echo esc_attr( $sf_icon_name ); ?>"><?php sf_the_icon( $sf_icon_name ); ?></template>
<?php endforeach; ?>

<dialog class="lightbox" id="lightbox" aria-label="<?php esc_attr_e( 'Image view', 'synthfix' ); ?>">
	<button class="icon-btn lightbox__close js-lightbox-close" type="button" aria-label="<?php esc_attr_e( 'Close', 'synthfix' ); ?>"><?php sf_the_icon( 'x' ); ?></button>
	<button class="icon-btn lightbox__nav lightbox__prev js-lightbox-prev" type="button" aria-label="<?php esc_attr_e( 'Previous image', 'synthfix' ); ?>"><?php sf_the_icon( 'chevron-left' ); ?></button>
	<figure class="lightbox__figure"><img src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" alt=""><figcaption></figcaption></figure>
	<button class="icon-btn lightbox__nav lightbox__next js-lightbox-next" type="button" aria-label="<?php esc_attr_e( 'Next image', 'synthfix' ); ?>"><?php sf_the_icon( 'chevron-right' ); ?></button>
</dialog>

<?php wp_footer(); ?>
</body>
</html>
