<?php
/**
 * Slide-out menu (burger).
 */

defined( 'ABSPATH' ) || exit;
$sf_phone = sf_option( 'phone', '+49 160 2380327' );
?>
<div class="menu-backdrop js-menu-backdrop"></div>
<div class="menu-panel" id="menu-panel" aria-label="<?php esc_attr_e( 'Menu', 'synthfix' ); ?>" inert>
	<div class="menu-panel__scroll">
		<div class="wrap menu-panel__inner">
			<?php sf_search_form( 's-menu', 'menu-panel__search' ); ?>

			<nav class="menu-main" aria-label="<?php esc_attr_e( 'Main', 'synthfix' ); ?>">
				<a class="menu-main__link" href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo sf_current( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e( 'Home', 'synthfix' ); ?></a>
				<div class="menu-group">
					<button class="menu-main__link menu-group__toggle" type="button" aria-expanded="false" aria-controls="menu-parts"><?php esc_html_e( 'Spare parts', 'synthfix' ); ?><?php sf_the_icon( 'chevron-down' ); ?></button>
					<div class="menu-group__body" id="menu-parts">
						<div class="menu-group__inner">
							<p class="menu-group__title"><?php esc_html_e( 'By instrument', 'synthfix' ); ?></p>
							<div class="menu-group__links menu-group__links--single">
								<?php echo sf_instrument_links(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<a class="menu-group__all" href="<?php echo esc_url( sf_page_url( 'spare-parts' ) ); ?>"><?php esc_html_e( 'All spare parts', 'synthfix' ); ?></a>
							</div>
							<p class="menu-group__title"><?php esc_html_e( 'By category', 'synthfix' ); ?></p>
							<div class="menu-group__links menu-group__links--single"><?php echo sf_category_links(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						</div>
					</div>
				</div>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'items_wrap'     => '%3$s',
						'depth'          => 1,
						'fallback_cb'    => false,
						'walker'         => new SF_Link_Walker( 'menu-main__link' ),
					)
				);
				?>
			</nav>

			<a class="btn btn--block menu-panel__cta" href="<?php echo esc_url( sf_page_url( 'repair-inquiry' ) ); ?>"><?php sf_the_icon( 'send' ); ?><?php esc_html_e( 'Inquiry', 'synthfix' ); ?></a>

			<?php
			wp_nav_menu(
				array(
					'theme_location'       => 'topbar',
					'container'            => 'nav',
					'container_class'      => 'menu-secondary',
					'container_aria_label' => __( 'Service', 'synthfix' ),
					'items_wrap'           => '%3$s',
					'depth'                => 1,
					'fallback_cb'          => false,
					'walker'               => new SF_Link_Walker( '', true ),
				)
			);
			?>

			<div class="menu-panel__foot">
				<a class="topbar__phone" href="<?php echo esc_attr( sf_tel( $sf_phone ) ); ?>"><?php sf_the_icon( 'phone' ); ?><span><?php echo esc_html( $sf_phone ); ?></span></a>
				<?php sf_language_switch(); ?>
			</div>
		</div>
	</div>
</div>
