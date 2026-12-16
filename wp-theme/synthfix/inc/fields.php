<?php
/**
 * Secure Custom Fields: field groups live in acf-json/ (edit them in the admin,
 * SCF writes the changes back to that folder), plus the "Site settings" options page.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'acf/settings/save_json', fn () => SF_DIR . '/acf-json' );
add_filter( 'acf/settings/load_json', function ( $paths ) {
	$paths[] = SF_DIR . '/acf-json';
	return array_unique( $paths );
} );

add_action( 'acf/init', function () {
	if ( function_exists( 'acf_add_options_page' ) ) {
		acf_add_options_page(
			array(
				'page_title' => __( 'Site settings', 'synthfix' ),
				'menu_title' => __( 'Site settings', 'synthfix' ),
				'menu_slug'  => 'sf-settings',
				'capability' => 'edit_theme_options',
				'icon_url'   => 'dashicons-admin-settings',
				'position'   => 59,
				'redirect'   => false,
			)
		);
	}
} );

/**
 * Field value with a fallback when SCF is missing.
 *
 * @param string   $name    Field name.
 * @param int|bool $post_id Post id, 'option' or term ("term_12").
 * @param mixed    $default Value when empty.
 */
function sf_field( $name, $post_id = false, $default = '' ) {
	if ( function_exists( 'get_field' ) ) {
		$v = get_field( $name, $post_id );
	} else {
		$id = $post_id ? $post_id : get_the_ID();
		if ( 'option' === $id ) {
			$v = get_option( 'options_' . $name );
		} elseif ( is_string( $id ) && str_starts_with( $id, 'term_' ) ) {
			$v = get_term_meta( (int) substr( $id, 5 ), $name, true );
		} else {
			$v = get_post_meta( (int) $id, $name, true );
		}
	}
	return ( null === $v || '' === $v || false === $v || array() === $v ) ? $default : $v;
}

/**
 * Site setting. Texts entered in the settings can be translated in
 * Languages → Translations (Polylang), group "Synthfix".
 */
function sf_option( $name, $default = '' ) {
	$v = sf_field( $name, 'option', $default );
	return is_string( $v ) ? sf_t( $v ) : $v;
}

/** Translate a text entered in the admin (Polylang strings), if Polylang is active. */
function sf_t( $text ) {
	return ( '' !== $text && function_exists( 'pll__' ) ) ? pll__( $text ) : $text;
}

/** Register the setting texts with Polylang so they show up under Languages → Translations. */
add_action( 'init', function () {
	if ( ! function_exists( 'pll_register_string' ) || ! function_exists( 'get_field' ) ) {
		return;
	}
	foreach ( array( 'address', 'facts_title' ) as $name ) {
		$v = get_field( $name, 'option' );
		if ( $v ) {
			pll_register_string( $name, $v, 'Synthfix', 'address' === $name );
		}
	}
	foreach ( (array) get_field( 'facts', 'option' ) as $i => $row ) {
		if ( ! empty( $row['text'] ) ) {
			pll_register_string( 'fact_' . $i, $row['text'], 'Synthfix' );
		}
	}
	foreach ( get_terms( array( 'taxonomy' => array( 'sf_instrument', 'sf_category' ), 'hide_empty' => false ) ) as $term ) {
		foreach ( array( 'lead', 'note' ) as $name ) {
			$v = get_term_meta( $term->term_id, $name, true );
			if ( $v ) {
				pll_register_string( $term->taxonomy . '_' . $name, $v, 'Synthfix' );
			}
		}
	}
}, 20 );

/** Icons for the select fields (file names in icons/). */
function sf_icon_choices() {
	$out = array();
	foreach ( glob( SF_DIR . '/icons/*.svg' ) as $file ) {
		$name         = basename( $file, '.svg' );
		$out[ $name ] = $name;
	}
	return $out;
}
foreach ( array( 'icon' ) as $sf_icon_field ) {
	add_filter( 'acf/load_field/name=' . $sf_icon_field, function ( $field ) {
		if ( 'select' === $field['type'] ) {
			$field['choices'] = sf_icon_choices();
		}
		return $field;
	} );
}
