<?php
/**
 * Site search: spare parts (also by SKU), models, repairs, restorations, gear and pages.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) {
		return;
	}
	$q->set( 'post_type', array( 'sf_product', 'sf_model', 'sf_repair', 'sf_restoration', 'sf_gear', 'page' ) );
	$q->set( 'posts_per_page', 30 );
} );

/** Find parts by SKU and models by their short name (JU-2) as well as by title and text. */
add_filter( 'posts_search', function ( $search, $q ) {
	global $wpdb;
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() || '' === $search ) {
		return $search;
	}
	$term = $q->get( 's' );
	$like = '%' . $wpdb->esc_like( $term ) . '%';
	$sku  = $wpdb->prepare( "{$wpdb->posts}.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ('sku', 'alias') AND meta_value LIKE %s)", $like );
	// the search clause starts with " AND (" — add the SKU / short name match as an alternative
	return preg_replace( '/^\s*AND\s*\(/', ' AND ( ' . $sku . ' OR ', $search, 1 );
}, 10, 2 );
