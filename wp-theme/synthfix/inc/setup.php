<?php
/**
 * Theme supports, menus, scripts and styles.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'synthfix', SF_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );

	add_image_size( 'sf-card', 640, 480, false );
	add_image_size( 'sf-large', 1600, 1600, false );

	register_nav_menus(
		array(
			'primary'      => __( 'Main menu (after “Spare parts”)', 'synthfix' ),
			'topbar'       => __( 'Top bar', 'synthfix' ),
			'footer_info'  => __( 'Footer: Information', 'synthfix' ),
			'footer_misc'  => __( 'Footer: Good to know', 'synthfix' ),
		)
	);
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'synthfix-fonts', SF_URI . '/assets/css/fonts.css', array(), SF_VERSION );
	wp_enqueue_style( 'synthfix', SF_URI . '/assets/css/style.css', array( 'synthfix-fonts' ), SF_VERSION );
	wp_enqueue_script( 'synthfix', SF_URI . '/assets/js/main.js', array(), SF_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script(
		'synthfix',
		'SF_CONFIG',
		array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'inquiryUrl' => sf_page_url( 'inquiry' ),
			'strings'    => sf_js_strings(),
		)
	);
	// WordPress block styles are not used by the theme
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );
}, 20 );

/** Strings used by assets/js/main.js, translated with the theme text domain. */
function sf_js_strings() {
	$list = array(
		'product', 'products', 'Sent.', 'SKU', 'Variant', 'Quantity', 'Decrease quantity', 'Increase quantity',
		'Quantity of {name}', 'Remove {name}', '{n} item', '{n} items', 'Cart (inquiry list), {count}',
		'{name}: only {types} files', '{name}: larger than {mb} MB', '{name}: {max} files max',
		'Something went wrong. Please try again or call us.',
	);
	$out = array();
	foreach ( $list as $s ) {
		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- the strings are listed above and in languages/synthfix.pot
		$out[ $s ] = __( $s, 'synthfix' );
	}
	return $out;
}

add_action( 'wp_head', function () {
	printf( '<link rel="icon" href="%s" sizes="any">' . "\n", esc_url( SF_URI . '/assets/img/favicon.ico' ) );
	printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( SF_URI . '/assets/img/favicon.svg' ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( SF_URI . '/assets/img/apple-touch-icon.png' ) );
	echo '<meta name="theme-color" content="#ffffff">' . "\n";
}, 2 );

// no emoji scripts, no generator tag
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );

/** Page title separator. */
add_filter( 'document_title_separator', fn () => '–' );

/** Body classes the stylesheet uses. */
add_filter( 'body_class', function ( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'page-home';
	} elseif ( is_singular( array( 'sf_product', 'sf_gear' ) ) ) {
		$classes[] = 'page-product';
	} elseif ( is_singular( array( 'sf_repair', 'sf_restoration' ) ) || is_page_template( 'templates/repair-inquiry.php' ) ) {
		$classes[] = 'page-service';
	} elseif ( is_page_template( 'templates/inquiry.php' ) ) {
		$classes[] = 'page-inquiry';
	} elseif ( is_page_template( 'templates/contact.php' ) ) {
		$classes[] = 'page-contact';
	} elseif ( is_post_type_archive( 'sf_gear' ) ) {
		$classes[] = 'page-shop';
	} elseif ( is_tax( array( 'sf_instrument', 'sf_category', 'sf_brand' ) ) || is_singular( 'sf_model' ) || is_post_type_archive( array( 'sf_repair', 'sf_restoration' ) ) ) {
		$classes[] = 'page-catalogue';
		if ( is_tax( 'sf_instrument' ) || is_tax( 'sf_brand' ) || is_post_type_archive( array( 'sf_repair', 'sf_restoration' ) ) ) {
			$classes[] = 'page-type';
		}
	} elseif ( is_search() ) {
		$classes[] = 'page-search';
	} elseif ( is_404() ) {
		$classes[] = 'page-404';
	} elseif ( is_page() ) {
		$classes[] = 'page-text';
	}
	return $classes;
} );

/** Admin: SCF is needed. */
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'get_field' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'The Synthfix theme needs the Secure Custom Fields plugin. Please install and activate it.', 'synthfix' ) . '</p></div>';
	}
} );
