<?php
/**
 * Catalogue index: instrument types → brands → series → models, products per model.
 * Built from a few queries and kept in a transient per language; cleared on every change.
 */

defined( 'ABSPATH' ) || exit;

/** Current language slug for cache keys. */
function sf_lang() {
	return function_exists( 'pll_current_language' ) ? (string) pll_current_language() : '';
}

/** Order of a term (term field "order"). */
function sf_term_order( $term ) {
	return (int) get_term_meta( $term->term_id, 'order', true );
}

/**
 * The whole catalogue.
 *
 * @return array{types: array, models: array, products: array, categories: array}
 */
function sf_catalog() {
	static $cat = null;
	if ( null !== $cat ) {
		return $cat;
	}
	$key = 'sf_catalog_' . sf_lang();
	$cat = get_transient( $key );
	if ( is_array( $cat ) ) {
		return $cat;
	}
	$cat = sf_build_catalog();
	set_transient( $key, $cat, 12 * HOUR_IN_SECONDS );
	return $cat;
}

/** Build the index (no cache). */
function sf_build_catalog() {
	$lang = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
	$q    = function ( $type, $extra = array() ) use ( $lang ) {
		$args = array_merge(
			array(
				'post_type'              => $type,
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'orderby'                => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => true,
				'suppress_filters'       => false,
			),
			$extra
		);
		if ( $lang ) {
			$args['lang'] = $lang;
		}
		return get_posts( $args );
	};

	$out = array( 'types' => array(), 'models' => array(), 'products' => array(), 'categories' => array() );

	// categories
	$cats = get_terms( array( 'taxonomy' => 'sf_category', 'hide_empty' => false ) );
	if ( ! is_wp_error( $cats ) ) {
		usort( $cats, fn ( $a, $b ) => sf_term_order( $a ) <=> sf_term_order( $b ) ?: strcmp( $a->name, $b->name ) );
		foreach ( $cats as $t ) {
			$out['categories'][ $t->term_id ] = array(
				'id'   => $t->term_id,
				'name' => $t->name,
				'slug' => $t->slug,
				'url'  => get_term_link( $t ),
				'icon' => get_term_meta( $t->term_id, 'icon', true ) ?: 'puzzle',
				'note' => sf_t( (string) get_term_meta( $t->term_id, 'note', true ) ),
				'code' => (string) get_term_meta( $t->term_id, 'code', true ),
			);
		}
	}

	// models
	$type_terms   = array();
	$brand_terms  = array();
	$series_terms = array();
	foreach ( $q( 'sf_model' ) as $p ) {
		$type   = sf_model_instrument( $p->ID );
		$brand  = sf_model_brand( $p->ID );
		$series = get_the_terms( $p->ID, 'sf_series' );
		$series = ( $series && ! is_wp_error( $series ) ) ? $series[0] : null;
		if ( ! $type || ! $brand ) {
			continue;
		}
		$type_terms[ $type->term_id ]   = $type;
		$brand_terms[ $brand->term_id ] = $brand;
		if ( $series ) {
			$series_terms[ $series->term_id ] = $series;
		}
		list( $name, $alias ) = sf_split_name( $p->post_title );
		$alias                = get_post_meta( $p->ID, 'alias', true ) ?: $alias;
		$out['models'][ $p->ID ] = array(
			'id'          => $p->ID,
			'name'        => $name,
			'alias'       => $alias,
			'label'       => 'other' === $brand->slug ? $name : $brand->name . ' ' . $name,
			'url'         => get_permalink( $p ),
			'type'        => $type->term_id,
			'brand'       => $brand->term_id,
			'series'      => $series ? $series->term_id : 0,
			'thumb'       => (int) get_post_thumbnail_id( $p ),
			'products'    => array(),
			'requests'    => array(),
			'repair'      => 0,
			'restoration' => 0,
		);
	}

	// products
	foreach ( $q( 'sf_product' ) as $p ) {
		$ids  = array_values( array_filter( array_map( 'intval', (array) get_post_meta( $p->ID, 'models', true ) ), fn ( $id ) => isset( $out['models'][ $id ] ) ) );
		$cat  = get_the_terms( $p->ID, 'sf_category' );
		$cat  = ( $cat && ! is_wp_error( $cat ) ) ? $cat[0]->term_id : 0;
		if ( ! $ids || ! $cat ) {
			continue;
		}
		$gallery = (array) get_post_meta( $p->ID, 'gallery', true );
		$thumb   = (int) get_post_thumbnail_id( $p ) ?: (int) ( $gallery[0] ?? 0 );
		$request = 'on_request' === get_post_meta( $p->ID, 'availability', true );
		$out['products'][ $p->ID ] = array(
			'id'       => $p->ID,
			'title'    => $p->post_title,
			'url'      => get_permalink( $p ),
			'sku'      => (string) get_post_meta( $p->ID, 'sku', true ),
			'category' => $cat,
			'request'  => $request,
			'note'     => (string) get_post_meta( $p->ID, 'request_note', true ),
			'models'   => $ids,
			'thumb'    => $thumb,
		);
		foreach ( $ids as $id ) {
			$out['models'][ $id ][ $request ? 'requests' : 'products' ][] = $p->ID;
		}
	}
	$order = array_flip( array_keys( $out['categories'] ) );
	uasort( $out['products'], fn ( $a, $b ) => ( $order[ $a['category'] ] ?? 99 ) <=> ( $order[ $b['category'] ] ?? 99 ) ?: strcasecmp( $a['title'], $b['title'] ) );

	// repairs and restorations
	foreach ( array( 'sf_repair' => 'repair', 'sf_restoration' => 'restoration' ) as $pt => $field ) {
		foreach ( $q( $pt ) as $p ) {
			$model = (int) get_post_meta( $p->ID, 'model', true );
			if ( isset( $out['models'][ $model ] ) ) {
				$out['models'][ $model ][ $field ] = $p->ID;
				if ( 'repair' === $field ) {
					$out['models'][ $model ]['report'] = (bool) get_post_meta( $p->ID, 'report_file', true ) || (bool) get_post_meta( $p->ID, 'report_title', true );
				}
			}
		}
	}

	// tree: type → brand → series → models
	uasort( $type_terms, fn ( $a, $b ) => sf_term_order( $a ) <=> sf_term_order( $b ) ?: strcmp( $a->name, $b->name ) );
	foreach ( $type_terms as $t ) {
		$out['types'][ $t->term_id ] = array(
			'id'     => $t->term_id,
			'name'   => $t->name,
			'slug'   => $t->slug,
			'url'    => get_term_link( $t ),
			'icon'   => get_term_meta( $t->term_id, 'icon', true ) ?: 'piano',
			'lead'   => sf_t( (string) get_term_meta( $t->term_id, 'lead', true ) ),
			'intro'  => sf_t( (string) get_term_meta( $t->term_id, 'intro', true ) ),
			'brands' => array(),
		);
	}
	$brand_sort = function ( $a, $b ) {
		$ao = 'other' === $a->slug ? PHP_INT_MAX : sf_term_order( $a );
		$bo = 'other' === $b->slug ? PHP_INT_MAX : sf_term_order( $b );
		return $ao <=> $bo ?: strcmp( $a->name, $b->name );
	};
	uasort( $brand_terms, $brand_sort );
	uasort( $series_terms, fn ( $a, $b ) => sf_term_order( $a ) <=> sf_term_order( $b ) ?: strcmp( $a->name, $b->name ) );
	foreach ( $out['types'] as $tid => &$type ) {
		foreach ( $brand_terms as $bid => $b ) {
			$models = array_filter( $out['models'], fn ( $m ) => $m['type'] === $tid && $m['brand'] === $bid );
			if ( ! $models ) {
				continue;
			}
			$groups   = array();
			$has_series = (bool) array_filter( $models, fn ( $m ) => $m['series'] );
			if ( $has_series ) {
				foreach ( $series_terms as $sid => $s ) {
					$in = array_keys( array_filter( $models, fn ( $m ) => $m['series'] === $sid ) );
					if ( $in ) {
						$groups[] = array( 'id' => $sid, 'name' => $s->name, 'slug' => $s->slug, 'models' => $in );
					}
				}
				$rest = array_keys( array_filter( $models, fn ( $m ) => ! $m['series'] ) );
				if ( $rest ) {
					/* translators: %s: brand */
					$groups[] = array( 'id' => 0, 'name' => sprintf( __( 'More %s models', 'synthfix' ), $b->name ), 'slug' => 'more', 'models' => $rest );
				}
			}
			$type['brands'][ $bid ] = array(
				'id'     => $bid,
				'name'   => $b->name,
				'slug'   => $b->slug,
				'url'    => get_term_link( $b ),
				'models' => array_keys( $models ),
				'series' => $groups,
			);
		}
	}
	unset( $type );
	return $out;
}

/** Clear the cached index whenever catalogue content changes. */
function sf_flush_catalog() {
	$langs   = function_exists( 'pll_languages_list' ) ? (array) pll_languages_list() : array();
	$langs[] = '';
	foreach ( $langs as $l ) {
		delete_transient( 'sf_catalog_' . $l );
	}
}
add_action( 'update_option_permalink_structure', 'sf_flush_catalog' );
add_action( 'after_switch_theme', 'sf_flush_catalog' );
add_action( 'save_post', function ( $id, $post ) {
	if ( in_array( $post->post_type, array( 'sf_model', 'sf_product', 'sf_repair', 'sf_restoration' ), true ) ) {
		sf_flush_catalog();
	}
}, 10, 2 );
add_action( 'deleted_post', 'sf_flush_catalog' );
add_action( 'trashed_post', 'sf_flush_catalog' );
foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $sf_hook ) {
	add_action( $sf_hook, function ( $term_id = 0, $tt_id = 0, $taxonomy = '' ) {
		if ( in_array( $taxonomy, array( 'sf_instrument', 'sf_brand', 'sf_series', 'sf_category' ), true ) ) {
			sf_flush_catalog();
		}
	}, 10, 3 );
}
add_action( 'acf/save_post', function ( $id ) {
	if ( is_string( $id ) && ( str_starts_with( $id, 'term_' ) || 'options' === $id ) ) {
		sf_flush_catalog();
	}
} );

/** Number of models with a repair (rep) or restoration (reno) page. */
function sf_service_count( $kind ) {
	$field = 'rep' === $kind ? 'repair' : 'restoration';
	return count( array_filter( sf_catalog()['models'], fn ( $m ) => $m[ $field ] ) );
}
