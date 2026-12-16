<?php
/**
 * Content types and taxonomies.
 *
 * URLs (Polylang adds /de/ for German):
 *   /instruments/synthesizers/   instrument type with all brands and models
 *   /brands/roland/              brand, models by type and series
 *   /categories/psus/            product category
 *   /models/roland-juno-6/       model with its spare parts
 *   /parts/sf-ju-6-psu/          spare part
 *   /repairs/ and /repairs/roland-juno-2/
 *   /restorations/ and /restorations/korg-polysix/
 *   /gear-for-sale/ and /gear-for-sale/korg-polysix-383786/
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	$type = function ( $name, $one, $many, $args ) {
		register_post_type(
			$name,
			array_merge(
				array(
					'labels'        => array(
						'name'          => $many,
						'singular_name' => $one,
						'add_new_item'  => sprintf( /* translators: %s: content type */ __( 'Add %s', 'synthfix' ), $one ),
						'edit_item'     => sprintf( /* translators: %s: content type */ __( 'Edit %s', 'synthfix' ), $one ),
						'all_items'     => $many,
						'search_items'  => sprintf( /* translators: %s: content type, plural */ __( 'Search %s', 'synthfix' ), $many ),
					),
					'public'        => true,
					'show_in_rest'  => true,
					'menu_position' => 21,
				),
				$args
			)
		);
	};

	$type( 'sf_model', __( 'Model', 'synthfix' ), __( 'Models', 'synthfix' ), array(
		'menu_icon'   => 'dashicons-playlist-audio',
		'supports'    => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
		'rewrite'     => array( 'slug' => 'models', 'with_front' => false ),
		'has_archive' => false,
	) );
	$type( 'sf_product', __( 'Spare part', 'synthfix' ), __( 'Spare parts', 'synthfix' ), array(
		'menu_icon'   => 'dashicons-admin-generic',
		'supports'    => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
		'rewrite'     => array( 'slug' => 'parts', 'with_front' => false ),
		'has_archive' => false,
	) );
	$type( 'sf_repair', __( 'Repair', 'synthfix' ), __( 'Repairs', 'synthfix' ), array(
		'menu_icon'   => 'dashicons-admin-tools',
		'supports'    => array( 'title', 'editor', 'thumbnail' ),
		'rewrite'     => array( 'slug' => 'repairs', 'with_front' => false ),
		'has_archive' => 'repairs',
	) );
	$type( 'sf_restoration', __( 'Restoration', 'synthfix' ), __( 'Restorations', 'synthfix' ), array(
		'menu_icon'   => 'dashicons-art',
		'supports'    => array( 'title', 'editor', 'thumbnail' ),
		'rewrite'     => array( 'slug' => 'restorations', 'with_front' => false ),
		'has_archive' => 'restorations',
	) );
	$type( 'sf_gear', __( 'Gear for sale', 'synthfix' ), __( 'Gear for sale', 'synthfix' ), array(
		'menu_icon'   => 'dashicons-cart',
		'supports'    => array( 'title', 'editor', 'thumbnail' ),
		'rewrite'     => array( 'slug' => 'gear-for-sale', 'with_front' => false ),
		'has_archive' => 'gear-for-sale',
	) );
	$type( 'sf_inquiry', __( 'Inquiry', 'synthfix' ), __( 'Inquiries', 'synthfix' ), array(
		'public'              => false,
		'show_ui'             => true,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'menu_icon'           => 'dashicons-email-alt',
		'menu_position'       => 26,
		'supports'            => array( 'title' ),
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => true,
	) );

	$tax = function ( $name, $types, $one, $many, $slug, $args = array() ) {
		register_taxonomy(
			$name,
			$types,
			array_merge(
				array(
					'labels'            => array(
						'name'          => $many,
						'singular_name' => $one,
						'all_items'     => $many,
						'edit_item'     => sprintf( /* translators: %s: taxonomy */ __( 'Edit %s', 'synthfix' ), $one ),
						'add_new_item'  => sprintf( /* translators: %s: taxonomy */ __( 'Add %s', 'synthfix' ), $one ),
					),
					'public'            => true,
					'hierarchical'      => false,
					'show_in_rest'      => true,
					'show_admin_column' => true,
					// the terms are chosen in the SCF fields, so the default boxes are hidden
					'meta_box_cb'       => false,
					'rewrite'           => array( 'slug' => $slug, 'with_front' => false ),
				),
				$args
			)
		);
	};
	$tax( 'sf_instrument', array( 'sf_model' ), __( 'Instrument type', 'synthfix' ), __( 'Instrument types', 'synthfix' ), 'instruments' );
	$tax( 'sf_brand', array( 'sf_model' ), __( 'Brand', 'synthfix' ), __( 'Brands', 'synthfix' ), 'brands' );
	$tax( 'sf_series', array( 'sf_model' ), __( 'Series', 'synthfix' ), __( 'Series', 'synthfix' ), 'series', array( 'public' => false, 'show_ui' => true ) );
	$tax( 'sf_category', array( 'sf_product' ), __( 'Product category', 'synthfix' ), __( 'Product categories', 'synthfix' ), 'categories' );
} );

/** Polylang: content types and translatable taxonomies. Brands and series have the same names in every language. */
add_filter( 'pll_get_post_types', function ( $types, $settings ) {
	foreach ( array( 'sf_model', 'sf_product', 'sf_repair', 'sf_restoration', 'sf_gear' ) as $t ) {
		$types[ $t ] = $t;
	}
	return $types;
}, 10, 2 );
add_filter( 'pll_get_taxonomies', function ( $taxonomies, $settings ) {
	$taxonomies['sf_instrument'] = 'sf_instrument';
	$taxonomies['sf_category']   = 'sf_category';
	unset( $taxonomies['sf_brand'], $taxonomies['sf_series'] );
	return $taxonomies;
}, 10, 2 );

/** New permalinks after the theme is switched on. */
add_action( 'after_switch_theme', function () {
	flush_rewrite_rules();
} );

/** Catalogue lists: all items on one page, in the menu order. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_post_type_archive( array( 'sf_repair', 'sf_restoration', 'sf_gear' ) ) ) {
		$q->set( 'posts_per_page', -1 );
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
	}
} );

/* ------------------------------------------------------------ admin columns */
add_filter( 'manage_sf_product_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'title' === $k ) {
			$out['sf_sku']    = __( 'SKU', 'synthfix' );
			$out['sf_models'] = __( 'Fits', 'synthfix' );
		}
	}
	return $out;
} );
add_action( 'manage_sf_product_posts_custom_column', function ( $col, $id ) {
	if ( 'sf_sku' === $col ) {
		$sku = get_post_meta( $id, 'sku', true );
		echo esc_html( $sku ? $sku : ( 'on_request' === get_post_meta( $id, 'availability', true ) ? __( 'on request', 'synthfix' ) : '—' ) );
	}
	if ( 'sf_models' === $col ) {
		$ids = (array) get_post_meta( $id, 'models', true );
		echo esc_html( implode( ', ', array_map( 'sf_model_label', array_filter( array_map( 'intval', $ids ) ) ) ) );
	}
}, 10, 2 );
add_filter( 'manage_edit-sf_product_sortable_columns', function ( $cols ) {
	$cols['sf_sku'] = 'sf_sku';
	return $cols;
} );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'sf_sku' === $q->get( 'orderby' ) ) {
		$q->set( 'meta_key', 'sku' );
		$q->set( 'orderby', 'meta_value' );
	}
} );
add_filter( 'manage_sf_inquiry_posts_columns', function ( $cols ) {
	return array(
		'cb'         => $cols['cb'],
		'title'      => __( 'Inquiry', 'synthfix' ),
		'sf_kind'    => __( 'Form', 'synthfix' ),
		'sf_from'    => __( 'From', 'synthfix' ),
		'date'       => $cols['date'],
	);
} );
add_action( 'manage_sf_inquiry_posts_custom_column', function ( $col, $id ) {
	if ( 'sf_kind' === $col ) {
		echo esc_html( sf_form_label( get_post_meta( $id, '_sf_form', true ) ) );
	}
	if ( 'sf_from' === $col ) {
		$f = (array) get_post_meta( $id, '_sf_fields', true );
		echo esc_html( trim( ( $f['name'] ?? trim( ( $f['firstname'] ?? '' ) . ' ' . ( $f['lastname'] ?? '' ) ) ) . ' <' . ( $f['email'] ?? '' ) . '>' ) );
	}
}, 10, 2 );
