<?php
/**
 * Small helpers used in templates.
 */

defined( 'ABSPATH' ) || exit;

/** Inline SVG icon from icons/<name>.svg. */
function sf_icon( $name, $class = '' ) {
	static $cache = array();
	if ( ! isset( $cache[ $name ] ) ) {
		$file = SF_DIR . '/icons/' . sanitize_file_name( $name ) . '.svg';
		if ( ! is_readable( $file ) ) {
			return '';
		}
		$svg = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file
		$svg = preg_replace( '/<!--.*?-->/s', '', $svg );
		$svg = preg_replace( '/\s*class="[^"]*"/', '', $svg, 1 );
		$svg = preg_replace( '/\s*width="24"\s*height="24"/', '', $svg, 1 );
		$svg = trim( preg_replace( array( '/\n\s*/', '/\s+>/', '/>\s+</' ), array( ' ', '>', '><' ), $svg ) );
		$cache[ $name ] = $svg;
	}
	$cls = 'icon' . ( $class ? ' ' . $class : '' );
	return preg_replace( '/<svg/', '<svg class="' . esc_attr( $cls ) . '" aria-hidden="true" focusable="false"', $cache[ $name ], 1 );
}

/** Echo an icon. */
function sf_the_icon( $name, $class = '' ) {
	echo sf_icon( $name, $class ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG from the theme
}

/** "Juno-106 (JU-106)" → name and alias. */
function sf_split_name( $title ) {
	if ( preg_match( '/^(.*?)\s*\((.+)\)\s*$/', $title, $m ) ) {
		return array( $m[1], $m[2] );
	}
	return array( $title, '' );
}

/** Brand term of a model. */
function sf_model_brand( $model_id ) {
	$terms = get_the_terms( $model_id, 'sf_brand' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/** Instrument type term of a model. */
function sf_model_instrument( $model_id ) {
	$terms = get_the_terms( $model_id, 'sf_instrument' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/** Model title without the alias. */
function sf_model_name( $model_id ) {
	return sf_split_name( get_the_title( $model_id ) )[0];
}

/** "Roland Juno-6"; models of "Other brands" without the brand. */
function sf_model_label( $model_id ) {
	$name  = sf_model_name( $model_id );
	$brand = sf_model_brand( $model_id );
	return ( ! $brand || 'other' === $brand->slug ) ? $name : $brand->name . ' ' . $name;
}

/** Short name shown under the model name. */
function sf_model_alias( $model_id ) {
	$alias = sf_field( 'alias', $model_id );
	return $alias ? $alias : sf_split_name( get_the_title( $model_id ) )[1];
}

/** Inline HTML allowed in short texts such as a part's intro. */
function sf_inline_tags() {
	return array(
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
		'a'      => array( 'href' => array(), 'target' => array(), 'rel' => array() ),
	);
}

/** URL of the page that uses a template: inquiry, repair-inquiry, contact, spare-parts, faq. */
function sf_page_url( $template ) {
	$id = sf_page_id( $template );
	return $id ? get_permalink( $id ) : home_url( '/' );
}

/** Page id by template, in the current language. */
function sf_page_id( $template ) {
	static $cache = array();
	if ( ! array_key_exists( $template, $cache ) ) {
		$pages              = get_posts(
			array(
				'post_type'      => 'page',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => 'templates/' . $template . '.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'lang'           => function_exists( 'pll_current_language' ) ? pll_current_language() : '',
			)
		);
		$cache[ $template ] = $pages ? (int) $pages[0] : 0;
	}
	return $cache[ $template ];
}

/** Which main section the page belongs to (for the active menu item). */
function sf_section() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_singular( array( 'sf_model', 'sf_product' ) ) || is_tax( array( 'sf_instrument', 'sf_category', 'sf_brand' ) ) || is_page_template( 'templates/spare-parts.php' ) ) {
		return 'spare-parts';
	}
	if ( is_singular( 'sf_repair' ) || is_post_type_archive( 'sf_repair' ) ) {
		return 'repairs';
	}
	if ( is_singular( 'sf_restoration' ) || is_post_type_archive( 'sf_restoration' ) ) {
		return 'restorations';
	}
	if ( is_singular( 'sf_gear' ) || is_post_type_archive( 'sf_gear' ) ) {
		return 'gear';
	}
	if ( is_page_template( 'templates/repair-inquiry.php' ) ) {
		return 'inquiry';
	}
	return '';
}

/** aria-current for a menu link of the given section. */
function sf_current( $section ) {
	return sf_section() === $section ? ' aria-current="page"' : '';
}

/** Phone link "tel:+491602380327". */
function sf_tel( $phone ) {
	return 'tel:' . preg_replace( '/[^\d+]/', '', $phone );
}

/** EN / DE switch (Polylang); without Polylang only the current language. */
function sf_language_switch() {
	echo '<div class="lang" role="group" aria-label="' . esc_attr__( 'Language', 'synthfix' ) . '">';
	if ( function_exists( 'pll_the_languages' ) ) {
		$langs = pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0, 'hide_if_no_translation' => 0 ) );
		foreach ( (array) $langs as $l ) {
			printf(
				'<a href="%1$s" lang="%2$s" hreflang="%2$s"%3$s>%4$s</a>',
				esc_url( $l['url'] ),
				esc_attr( $l['slug'] ),
				$l['current_lang'] ? ' aria-current="true"' : '',
				esc_html( strtoupper( $l['slug'] ) )
			);
		}
	} else {
		$code = substr( get_locale(), 0, 2 );
		printf( '<a href="%1$s" lang="%2$s" aria-current="true">%3$s</a>', esc_url( home_url( '/' ) ), esc_attr( $code ), esc_html( strtoupper( $code ) ) );
	}
	echo '</div>';
}

/** Breadcrumbs: list of [label, url]; the last one is the current page. */
function sf_crumbs( $items, $class = '' ) {
	echo '<nav class="crumbs' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" aria-label="' . esc_attr__( 'Breadcrumb', 'synthfix' ) . '"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		if ( $i === $last ) {
			echo '<li><span aria-current="page">' . esc_html( $item[0] ) . '</span></li>';
		} else {
			echo '<li><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
		}
	}
	echo '</ol></nav>';
}

/** Home crumb. */
function sf_crumb_home() {
	return array( __( 'Home', 'synthfix' ), home_url( '/' ) );
}

/** Spare parts crumb. */
function sf_crumb_parts() {
	return array( __( 'Spare parts', 'synthfix' ), sf_page_url( 'spare-parts' ) );
}

/** Image data for templates: src, small src, width, height, alt, caption, png. */
function sf_image( $id, $size = 'sf-large' ) {
	$id  = (int) $id;
	$big = wp_get_attachment_image_src( $id, $size );
	if ( ! $big ) {
		return null;
	}
	$sm = wp_get_attachment_image_src( $id, 'sf-card' );
	return array(
		'id'      => $id,
		'src'     => $big[0],
		'w'       => $big[1],
		'h'       => $big[2],
		'sm'      => $sm ? $sm[0] : $big[0],
		'alt'     => trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
		'caption' => trim( (string) wp_get_attachment_caption( $id ) ),
		'png'     => 'image/png' === get_post_mime_type( $id ),
	);
}

/** Names of the forms (admin list). */
function sf_form_label( $form ) {
	$labels = array(
		'parts'   => __( 'Parts inquiry', 'synthfix' ),
		'repair'  => __( 'Repair inquiry', 'synthfix' ),
		'contact' => __( 'Contact', 'synthfix' ),
	);
	return $labels[ $form ] ?? $form;
}

/** Privacy policy link for the consent checkboxes. */
function sf_privacy_link() {
	$url = get_privacy_policy_url();
	return sprintf(
		/* translators: %s: link "privacy policy" */
		__( 'I agree to the processing of my details in line with the %s.', 'synthfix' ),
		$url ? '<a href="' . esc_url( $url ) . '">' . esc_html__( 'privacy policy', 'synthfix' ) . '</a>' : esc_html__( 'privacy policy', 'synthfix' )
	);
}
