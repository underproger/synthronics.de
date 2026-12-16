<?php
/**
 * Top bar, header with the mega menu, slide-out menu.
 */

defined( 'ABSPATH' ) || exit;
$sf_phone = sf_option( 'phone', '+49 160 2380327' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?> data-root="">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'synthfix' ); ?></a>

<div class="topbar">
	<div class="wrap topbar__inner">
		<a class="topbar__phone" href="<?php echo esc_attr( sf_tel( $sf_phone ) ); ?>"><?php sf_the_icon( 'phone' ); ?><span><?php echo esc_html( $sf_phone ); ?></span></a>
		<?php
		wp_nav_menu(
			array(
				'theme_location'  => 'topbar',
				'container'       => 'nav',
				'container_class' => 'topbar__nav',
				'container_aria_label' => __( 'Service', 'synthfix' ),
				'items_wrap'      => '%3$s',
				'depth'           => 1,
				'fallback_cb'     => false,
				'walker'          => new SF_Link_Walker(),
			)
		);
		sf_language_switch();
		?>
	</div>
</div>

<header class="site-header">
	<div class="wrap site-header__inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<img src="<?php echo esc_url( SF_URI . '/assets/img/logo.svg' ); ?>" alt="<?php echo esc_attr( sprintf( /* translators: %s: site name */ __( '%s – home', 'synthfix' ), get_bloginfo( 'name' ) ) ); ?>" width="268" height="34">
		</a>

		<nav class="main-nav" aria-label="<?php esc_attr_e( 'Main', 'synthfix' ); ?>">
			<div class="nav-item js-mega">
				<a href="<?php echo esc_url( sf_page_url( 'spare-parts' ) ); ?>"<?php echo sf_current( 'spare-parts' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e( 'Spare parts', 'synthfix' ); ?></a>
				<button class="nav-item__toggle" type="button" aria-expanded="false" aria-controls="mega-parts" aria-label="<?php esc_attr_e( 'Spare parts menu', 'synthfix' ); ?>"><?php sf_the_icon( 'chevron-down' ); ?></button>
				<div class="mega" id="mega-parts">
					<div class="mega__col">
						<p class="mega__title"><?php esc_html_e( 'By instrument', 'synthfix' ); ?></p>
						<?php echo sf_instrument_links(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<a class="mega__all" href="<?php echo esc_url( sf_page_url( 'spare-parts' ) ); ?>"><?php esc_html_e( 'All spare parts', 'synthfix' ); ?></a>
					</div>
					<div class="mega__col">
						<p class="mega__title"><?php esc_html_e( 'By category', 'synthfix' ); ?></p>
						<div class="mega__grid"><?php echo sf_category_links(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<a class="mega__all" href="<?php echo esc_url( sf_page_url( 'spare-parts' ) . '#categories' ); ?>"><?php esc_html_e( 'All categories', 'synthfix' ); ?></a>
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
					'walker'         => new SF_Link_Walker(),
				)
			);
			?>
		</nav>

		<div class="header-actions">
			<button class="icon-btn js-search-toggle" type="button" aria-expanded="false" aria-controls="header-search" aria-label="<?php esc_attr_e( 'Open search', 'synthfix' ); ?>"><?php sf_the_icon( 'search' ); ?></button>
			<a class="icon-btn inquiry-link js-inquiry-open" href="<?php echo esc_url( sf_page_url( 'inquiry' ) ); ?>" aria-label="<?php esc_attr_e( 'Cart (inquiry list)', 'synthfix' ); ?>"><?php sf_the_icon( 'shopping-cart' ); ?><span class="inquiry-count js-inquiry-count" hidden>0</span></a>
			<a class="btn btn--small header-cta" href="<?php echo esc_url( sf_page_url( 'repair-inquiry' ) ); ?>"<?php echo sf_current( 'inquiry' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e( 'Inquiry', 'synthfix' ); ?></a>
			<button class="burger js-menu-toggle" type="button" aria-expanded="false" aria-controls="menu-panel" aria-label="<?php esc_attr_e( 'Open menu', 'synthfix' ); ?>"><span></span><span></span><span></span></button>
		</div>
	</div>

	<div class="header-search" id="header-search">
		<div class="header-search__inner">
			<div class="wrap"><?php sf_search_form( 's-header' ); ?></div>
		</div>
	</div>
</header>

<?php get_template_part( 'template-parts/menu-panel' ); ?>

<main id="main">
