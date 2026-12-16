<?php
/**
 * Markup of the catalogue blocks: cards, grids, filters, galleries, before/after.
 * All functions return HTML strings with escaped content.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ small parts */

/** "3 models" / "1 model". */
function sf_count( $n, $one, $many ) {
	return sprintf( _n( $one, $many, $n, 'synthfix' ), number_format_i18n( $n ) ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralSingle,WordPress.WP.I18n.NonSingularStringLiteralPlural
}

/** Dashed note "text to follow". */
function sf_text_slot( $text ) {
	return '<div class="text-slot" role="note">' . sf_icon( 'info' ) . '<p>' . esc_html( $text ) . '</p></div>';
}

/** Filter chips. $options: [value => label]. */
function sf_chips( $key, $options, $label_id, $label ) {
	$html  = '<div class="filter-group" role="group" aria-labelledby="' . esc_attr( $label_id ) . '">';
	$html .= '<span class="filter-label" id="' . esc_attr( $label_id ) . '">' . esc_html( $label ) . '</span><div class="filter-chips">';
	$html .= '<button class="filter-chip" type="button" data-filter="' . esc_attr( $key ) . '" data-value="" aria-pressed="true">' . esc_html__( 'All', 'synthfix' ) . '</button>';
	foreach ( $options as $value => $name ) {
		$html .= '<button class="filter-chip" type="button" data-filter="' . esc_attr( $key ) . '" data-value="' . esc_attr( $value ) . '" aria-pressed="false">' . esc_html( $name ) . '</button>';
	}
	return $html . '</div></div>';
}

/** Hidden note shown when a filter leaves nothing. */
function sf_empty_note( $text ) {
	return '<div class="empty-note filter-empty js-filter-empty" hidden>' . sf_icon( 'info' ) . '<p>' . esc_html( $text ) . ' <button type="button" class="js-filter-reset">' . esc_html__( 'Reset filters', 'synthfix' ) . '</button></p></div>';
}

/** Sticky row of anchors with counts. $items: [[id, name, n], …]. */
function sf_jump_nav( $label, $items ) {
	$html = '<nav class="jump-nav" aria-label="' . esc_attr( $label ) . '"><div class="jump-nav__inner">';
	foreach ( $items as $i ) {
		$html .= '<a class="filter-chip" href="#' . esc_attr( $i[0] ) . '">' . esc_html( $i[1] ) . ' <span class="filter-chip__count">' . (int) $i[2] . '</span></a>';
	}
	return $html . '</div></nav>';
}

/** Placeholder picture of a category (inquiry list thumbnails). */
function sf_placeholder_url( $category_slug ) {
	$file = '/assets/img/placeholders/' . sanitize_file_name( $category_slug ) . '.svg';
	return SF_URI . ( is_readable( SF_DIR . $file ) ? $file : '/assets/img/placeholders/pcbs.svg' );
}

/** JSON for data-item of the "Add to inquiry" forms. */
function sf_inquiry_item( $id, $brand, $title, $sku, $img, $url ) {
	return esc_attr( wp_json_encode( compact( 'id', 'brand', 'title', 'sku', 'img', 'url' ) ) );
}

/* ------------------------------------------------------------------ models */

/** Card of a model. $href and $meta override the link and the small line. */
function sf_model_card( $model_id, $href = null, $meta = null ) {
	$cat = sf_catalog();
	$m   = $cat['models'][ $model_id ] ?? null;
	if ( ! $m ) {
		return '';
	}
	$type = $cat['types'][ $m['type'] ] ?? array( 'icon' => 'piano' );
	if ( null === $meta ) {
		$n    = count( $m['products'] );
		$meta = $n ? sf_count( $n, '%s part', '%s parts' ) : ( $m['requests'] ? __( 'On request', 'synthfix' ) : '' );
	}
	$photo = $m['thumb'] ? wp_get_attachment_image( $m['thumb'], 'sf-card', false, array( 'alt' => '', 'loading' => 'lazy' ) )
		: sf_icon( $type['icon'], 'model-card__placeholder' ) . '<span class="visually-hidden">' . esc_html( sprintf( /* translators: %s: model */ __( 'Photo of the %s to follow', 'synthfix' ), $m['label'] ) ) . '</span>';
	return '<a class="model-card" href="' . esc_url( $href ?? $m['url'] ) . '"><span class="model-card__photo">' . $photo . '</span>'
		. '<span class="model-card__name">' . esc_html( $m['name'] ) . ( $m['alias'] ? '<small>' . esc_html( $m['alias'] ) . '</small>' : '' )
		. ( $meta ? '<span class="model-card__meta">' . esc_html( $meta ) . '</span>' : '' ) . '</span></a>';
}

/** Grid of model cards; $link( $model ) may return [href, meta]. */
function sf_model_grid( $ids, $link = null ) {
	$html = '<div class="model-grid">';
	foreach ( $ids as $id ) {
		if ( $link ) {
			list( $href, $meta ) = $link( sf_catalog()['models'][ $id ] );
			$html               .= sf_model_card( $id, $href, $meta );
		} else {
			$html .= sf_model_card( $id );
		}
	}
	return $html . '</div>';
}

/** Series blocks of a brand. */
function sf_series_blocks( $brand, $prefix ) {
	$html = '';
	foreach ( $brand['series'] as $s ) {
		$html .= '<div class="series" id="' . esc_attr( $prefix . '-' . $s['slug'] ) . '"><h3 class="series__title">' . esc_html( $s['name'] )
			. '<span class="series__count">' . count( $s['models'] ) . '</span></h3>' . sf_model_grid( $s['models'] ) . '</div>';
	}
	return $html;
}

/** One brand on the page of an instrument type. */
function sf_brand_section( $type, $brand ) {
	$id   = $type['slug'] . '-' . $brand['slug'];
	$n    = count( $brand['models'] );
	$more = $brand['series'] ? '<a class="text-link" href="' . esc_url( $brand['url'] ) . '">' . esc_html( sprintf( /* translators: 1: brand, 2: instrument type */ __( '%1$s %2$s by series', 'synthfix' ), $brand['name'], mb_strtolower( $type['name'] ) ) ) . sf_icon( 'chevron-right' ) . '</a>' : '';
	$body = $brand['series'] ? sf_series_blocks( $brand, $id ) : sf_model_grid( $brand['models'] );
	return '<section class="brand-section" id="' . esc_attr( $id ) . '" aria-labelledby="h-' . esc_attr( $id ) . '"><header class="brand-section__head">'
		. '<h2 class="brand-section__name" id="h-' . esc_attr( $id ) . '">' . esc_html( $brand['name'] ) . '</h2>'
		. '<span class="brand-section__count">' . esc_html( sf_count( $n, '%s model', '%s models' ) ) . '</span>' . $more . '</header>' . $body . '</section>';
}

/** All brands of an instrument type with the jump row. */
function sf_type_sections( $type_id ) {
	$type = sf_catalog()['types'][ $type_id ] ?? null;
	if ( ! $type ) {
		return '';
	}
	$items = array();
	foreach ( $type['brands'] as $b ) {
		$items[] = array( $type['slug'] . '-' . $b['slug'], $b['name'], count( $b['models'] ) );
	}
	$html = sf_jump_nav( __( 'Brands', 'synthfix' ), $items ) . '<div class="brand-sections">';
	foreach ( $type['brands'] as $b ) {
		$html .= sf_brand_section( $type, $b );
	}
	return $html . '</div>';
}

/** Models with a repair or restoration page, by type and brand. */
function sf_service_sections( $kind ) {
	$cat    = sf_catalog();
	$field  = 'rep' === $kind ? 'repair' : 'restoration';
	$prefix = 'rep' === $kind ? 'repairs' : 'restorations';
	$groups = array();
	foreach ( $cat['types'] as $t ) {
		$brands = array();
		foreach ( $t['brands'] as $b ) {
			$list = array_values( array_filter( $b['models'], fn ( $id ) => $cat['models'][ $id ][ $field ] ) );
			if ( $list ) {
				$brands[] = array( $b, $list );
			}
		}
		if ( $brands ) {
			$groups[] = array( $t, $brands );
		}
	}
	$items = array();
	foreach ( $groups as $g ) {
		$items[] = array( $prefix . '-' . $g[0]['slug'], $g[0]['name'], array_sum( array_map( fn ( $x ) => count( $x[1] ), $g[1] ) ) );
	}
	$html = sf_jump_nav( __( 'Instruments', 'synthfix' ), $items );
	foreach ( $groups as list( $t, $brands ) ) {
		$id    = $prefix . '-' . $t['slug'];
		$html .= '<section class="service-group" id="' . esc_attr( $id ) . '" aria-labelledby="h-' . esc_attr( $id ) . '"><h2 class="service-group__title" id="h-' . esc_attr( $id ) . '">' . sf_icon( $t['icon'] ) . esc_html( $t['name'] ) . '</h2>';
		foreach ( $brands as list( $b, $list ) ) {
			$html .= '<div class="series"><h3 class="series__title">' . esc_html( $b['name'] ) . '<span class="series__count">' . count( $list ) . '</span></h3>';
			$html .= sf_model_grid(
				$list,
				function ( $m ) use ( $field ) {
					$meta = ( 'repair' === $field && ! empty( $m['report'] ) ) ? __( 'PDF report', 'synthfix' ) : '';
					return array( get_permalink( $m[ $field ] ), $meta );
				}
			);
			$html .= '</div>';
		}
		$html .= '</section>';
	}
	return $html;
}

/** Cards of the instrument types. */
function sf_type_cards() {
	$cat  = sf_catalog();
	$html = '<div class="type-grid">';
	foreach ( $cat['types'] as $t ) {
		$brands = array_values( array_map( fn ( $b ) => $b['name'], array_filter( $t['brands'], fn ( $b ) => 'other' !== $b['slug'] ) ) );
		$names  = $brands ? implode( ', ', array_slice( $brands, 0, 4 ) ) . ( count( $brands ) > 4 ? ' ' . __( 'and more', 'synthfix' ) : '' ) : __( 'Other brands', 'synthfix' );
		$n      = array_sum( array_map( fn ( $b ) => count( $b['models'] ), $t['brands'] ) );
		$html  .= '<a class="type-card" href="' . esc_url( $t['url'] ) . '"><span class="type-card__icon">' . sf_icon( $t['icon'] ) . '</span><span class="type-card__body">'
			. '<span class="type-card__name">' . esc_html( $t['name'] ) . '</span>'
			. ( $t['lead'] ? '<span class="type-card__lead">' . esc_html( $t['lead'] ) . '</span>' : '' )
			. '<span class="type-card__meta">' . esc_html( sf_count( $n, '%s model', '%s models' ) . ': ' . $names ) . '</span></span>'
			. sf_icon( 'chevron-right', 'type-card__chevron' ) . '</a>';
	}
	return $html . '</div>';
}

/** All manufacturers with the number of models. */
function sf_manufacturers() {
	$seen = array();
	foreach ( sf_catalog()['types'] as $t ) {
		foreach ( $t['brands'] as $b ) {
			if ( 'other' === $b['slug'] ) {
				continue;
			}
			if ( ! isset( $seen[ $b['id'] ] ) ) {
				$seen[ $b['id'] ] = array( $b['name'], $b['url'], 0 );
			}
			$seen[ $b['id'] ][2] += count( $b['models'] );
		}
	}
	$html = '<div class="manufacturers">';
	foreach ( $seen as $b ) {
		$html .= '<a class="filter-chip" href="' . esc_url( $b[1] ) . '">' . esc_html( $b[0] ) . ' <span class="filter-chip__count">' . (int) $b[2] . '</span></a>';
	}
	return $html . '</div>';
}

/** Category cards (hub and home). */
function sf_category_cards() {
	$html = '<div class="category-grid">';
	foreach ( sf_catalog()['categories'] as $c ) {
		$html .= '<a class="category-card" href="' . esc_url( $c['url'] ) . '"><span class="category-card__icon">' . sf_icon( $c['icon'] ) . '</span><span class="category-card__text">'
			. '<span class="category-card__name">' . esc_html( $c['name'] ) . '</span><span class="category-card__note">' . esc_html( $c['note'] ) . '</span></span>'
			. sf_icon( 'chevron-right', 'category-card__chevron' ) . '</a>';
	}
	return $html . '</div>';
}

/** Category links for the menus; with $active: side list with chevrons. */
function sf_category_links( $active = null ) {
	$html = '';
	foreach ( sf_catalog()['categories'] as $c ) {
		$cur   = ( null !== $active && (int) $active === $c['id'] ) ? ' aria-current="page"' : '';
		$html .= '<a href="' . esc_url( $c['url'] ) . '"' . $cur . '>' . sf_icon( $c['icon'] ) . esc_html( $c['name'] ) . ( null !== $active ? sf_icon( 'chevron-right' ) : '' ) . '</a>';
	}
	return $html;
}

/** Instrument type links for the menus. */
function sf_instrument_links() {
	$html = '';
	foreach ( sf_catalog()['types'] as $t ) {
		$html .= '<a href="' . esc_url( $t['url'] ) . '">' . sf_icon( $t['icon'] ) . esc_html( $t['name'] ) . '</a>';
	}
	return $html;
}

/* ------------------------------------------------------------------ products */

/** Fits line: "Roland Juno-6", "A, B", "A and 3 more". */
function sf_fit_text( $ids ) {
	$models = sf_catalog()['models'];
	$labels = array_map( fn ( $id ) => $models[ $id ]['label'] ?? '', $ids );
	if ( count( $labels ) <= 2 ) {
		return implode( ', ', $labels );
	}
	/* translators: 1: model, 2: number of other models */
	return sprintf( __( '%1$s and %2$s more', 'synthfix' ), $labels[0], number_format_i18n( count( $labels ) - 1 ) );
}

/** data-type / data-brand / data-model for the filters. */
function sf_facets( $ids ) {
	$models = sf_catalog()['models'];
	$types  = array();
	$brands = array();
	foreach ( $ids as $id ) {
		$types[]  = $models[ $id ]['type'];
		$brands[] = $models[ $id ]['brand'];
	}
	return ' data-type="' . esc_attr( implode( ' ', array_unique( $types ) ) ) . '" data-brand="' . esc_attr( implode( ' ', array_unique( $brands ) ) ) . '" data-model="' . esc_attr( implode( ' ', $ids ) ) . '"';
}

/** Card of a product, or of parts on request. */
function sf_product_card( $product_id, $facets = true, $show_fit = true ) {
	$cat = sf_catalog();
	$p   = $cat['products'][ $product_id ] ?? null;
	if ( ! $p ) {
		return '';
	}
	$c     = $cat['categories'][ $p['category'] ];
	$attrs = ' data-cat="' . esc_attr( $c['slug'] ) . '"' . ( $facets ? sf_facets( $p['models'] ) : '' );
	$media = $p['thumb'] ? '<span class="product-card__media">' . wp_get_attachment_image( $p['thumb'], 'sf-card', false, array( 'alt' => '', 'loading' => 'lazy' ) ) . '</span>'
		: '<span class="product-card__media product-card__media--icon">' . sf_icon( $c['icon'] ) . '</span>';
	$fit   = $show_fit ? '<span class="product-card__fit">' . esc_html( sf_fit_text( $p['models'] ) ) . '</span>' : '';
	if ( ! $p['request'] ) {
		return '<a class="product-card" href="' . esc_url( $p['url'] ) . '"' . $attrs . '>' . $media . '<span class="product-card__body">' . $fit
			. '<span class="product-card__title">' . esc_html( $p['title'] ) . '</span>'
			. ( $p['sku'] ? '<span class="product-card__sku">' . esc_html( $p['sku'] ) . '</span>' : '' ) . '</span></a>';
	}
	$brand = $cat['models'][ $p['models'][0] ]['brand'] ?? 0;
	$item  = sf_inquiry_item( 'request-' . $p['id'], $brand ? get_term( $brand )->name : '', $p['title'], __( 'on request', 'synthfix' ), sf_placeholder_url( $c['slug'] ), $p['url'] );
	return '<div class="product-card product-card--request"' . $attrs . '>' . $media . '<span class="product-card__body">' . $fit
		. '<a class="product-card__title" href="' . esc_url( $p['url'] ) . '">' . esc_html( $c['name'] ) . '</a>'
		. '<span class="product-card__note">' . esc_html( $p['note'] ? $p['note'] : __( 'Several parts available. Ask us for details.', 'synthfix' ) ) . '</span>'
		. '<form class="js-add-to-inquiry" action="' . esc_url( sf_page_url( 'inquiry' ) ) . '" data-item="' . $item . '"><button class="btn btn--small btn--ghost" type="submit">' . sf_icon( 'shopping-cart' ) . esc_html__( 'Add to inquiry', 'synthfix' ) . '</button></form>'
		. '</span></div>';
}

/** Filterable grid: chips or a model select above product cards. */
function sf_product_filter( $product_ids, $args = array() ) {
	$args  = wp_parse_args( $args, array( 'facets' => array( 'cat' ), 'show_fit' => true, 'empty' => __( 'No spare parts for this selection yet.', 'synthfix' ) ) );
	$cat   = sf_catalog();
	$total = count( $product_ids );
	$bar   = '';
	$used  = array( 'type' => array(), 'brand' => array(), 'model' => array(), 'cat' => array() );
	foreach ( $product_ids as $pid ) {
		$p                                     = $cat['products'][ $pid ];
		$used['cat'][ $cat['categories'][ $p['category'] ]['slug'] ] = $cat['categories'][ $p['category'] ]['name'];
		foreach ( $p['models'] as $mid ) {
			$m                               = $cat['models'][ $mid ];
			$used['model'][ $mid ]           = $m['label'];
			$used['type'][ $m['type'] ]      = $cat['types'][ $m['type'] ]['name'] ?? '';
			$used['brand'][ $m['brand'] ]    = get_term( $m['brand'] )->name;
		}
	}
	if ( in_array( 'cat', $args['facets'], true ) ) {
		$ordered = array();
		foreach ( $cat['categories'] as $c ) {
			if ( isset( $used['cat'][ $c['slug'] ] ) ) {
				$ordered[ $c['slug'] ] = $c['name'];
			}
		}
		$bar .= sf_chips( 'cat', $ordered, 'f-cat', __( 'Category', 'synthfix' ) );
	}
	if ( in_array( 'type', $args['facets'], true ) && count( $used['type'] ) > 1 ) {
		$bar .= sf_chips( 'type', $used['type'], 'f-type', __( 'Instrument', 'synthfix' ) );
	}
	if ( in_array( 'brand', $args['facets'], true ) && count( $used['brand'] ) > 1 ) {
		asort( $used['brand'] );
		$bar .= sf_chips( 'brand', $used['brand'], 'f-brand', __( 'Brand', 'synthfix' ) );
	}
	$count = '<p class="filter-count" aria-live="polite"><strong class="js-filter-count">' . (int) $total . '</strong> <span class="js-filter-noun">' . esc_html( _n( 'product', 'products', $total, 'synthfix' ) ) . '</span></p>';
	if ( in_array( 'model', $args['facets'], true ) ) {
		asort( $used['model'] );
		$opts = '<option value="">' . esc_html__( 'All models', 'synthfix' ) . '</option>';
		foreach ( $used['model'] as $mid => $label ) {
			$opts .= '<option value="' . (int) $mid . '" data-brand="' . (int) $cat['models'][ $mid ]['brand'] . '" data-type="' . (int) $cat['models'][ $mid ]['type'] . '">' . esc_html( $label ) . '</option>';
		}
		$bar .= '<div class="filter-row"><div class="filter-group"><label class="filter-label" for="f-model">' . esc_html__( 'Model', 'synthfix' ) . '</label><select class="filter-select" id="f-model" data-filter="model">' . $opts . '</select></div>' . $count . '</div>';
		$bar  = '<div class="filter-bar filter-bar--stack">' . $bar . '</div>';
	} else {
		$bar = '<div class="filter-bar">' . $bar . $count . '</div>';
	}
	$cards = '';
	foreach ( $product_ids as $pid ) {
		$cards .= sf_product_card( $pid, true, $args['show_fit'] || count( $cat['products'][ $pid ]['models'] ) > 1 );
	}
	return '<div class="js-catalog-filter">' . $bar . '<div class="product-grid">' . $cards . '</div>' . sf_empty_note( $args['empty'] ) . '</div>';
}

/* ------------------------------------------------------------------ product page parts */

/** Photo gallery with captions; a category icon when there are no photos. */
function sf_gallery( $image_ids, $title, $fallback_icon ) {
	$images = array_values( array_filter( array_map( 'sf_image', (array) $image_ids ) ) );
	if ( ! $images ) {
		return '<div class="gallery"><figure class="gallery__main gallery__main--icon">' . sf_icon( $fallback_icon ) . '<figcaption class="visually-hidden">' . esc_html__( 'Photos to follow', 'synthfix' ) . '</figcaption></figure></div>';
	}
	$alt      = fn ( $im ) => $im['alt'] ? $im['alt'] : ( $im['caption'] ? $im['caption'] : $title );
	$first    = $images[0];
	$captions = (bool) array_filter( $images, fn ( $im ) => $im['caption'] );
	$html     = '<div class="gallery js-gallery"><figure class="gallery__main' . ( $first['png'] ? ' is-contain' : '' ) . '">'
		. '<button type="button" aria-label="' . esc_attr__( 'Enlarge image', 'synthfix' ) . '"><img src="' . esc_url( $first['src'] ) . '" alt="' . esc_attr( $alt( $first ) ) . '" width="' . (int) $first['w'] . '" height="' . (int) $first['h'] . '"></button>'
		. ( $captions ? '<figcaption class="gallery__caption js-gallery-caption">' . esc_html( $first['caption'] ) . '</figcaption>' : '' ) . '</figure>';
	if ( count( $images ) > 1 ) {
		$html .= '<ul class="gallery__thumbs" aria-label="' . esc_attr__( 'Images', 'synthfix' ) . '">';
		foreach ( $images as $i => $im ) {
			$html .= '<li><button type="button"' . ( 0 === $i ? ' aria-current="true"' : '' ) . ' data-full="' . esc_url( $im['src'] ) . '" data-caption="' . esc_attr( $im['caption'] ) . '"' . ( $im['png'] ? ' data-contain' : '' ) . '>'
				. '<img src="' . esc_url( $im['sm'] ) . '" alt="' . esc_attr( $alt( $im ) ) . '" width="' . (int) $im['w'] . '" height="' . (int) $im['h'] . '" loading="lazy"></button></li>';
		}
		$html .= '</ul>';
	}
	$html .= '<div class="js-gallery-source" hidden>';
	foreach ( $images as $im ) {
		$html .= '<a href="' . esc_url( $im['src'] ) . '" data-lightbox="gallery" data-caption="' . esc_attr( $im['caption'] ? $im['caption'] : $title ) . '"></a>';
	}
	return $html . '</div></div>';
}

/** Description and extra tabs. $tabs: [[title, html], …]. */
function sf_info_tabs( $tabs ) {
	$tabs = array_values( array_filter( $tabs, fn ( $t ) => '' !== trim( wp_strip_all_tags( $t[1], true ) ) || str_contains( $t[1], '<img' ) ) );
	if ( ! $tabs ) {
		return '<section class="product-info" aria-labelledby="h-desc"><h2 class="h3 product-info__title" id="h-desc">' . esc_html__( 'Description', 'synthfix' ) . '</h2>' . sf_text_slot( __( 'Description and photos to follow.', 'synthfix' ) ) . '</section>';
	}
	if ( 1 === count( $tabs ) ) {
		return '<section class="product-info" aria-labelledby="h-desc"><h2 class="h3 product-info__title" id="h-desc">' . esc_html( $tabs[0][0] ) . '</h2><div class="prose">' . $tabs[0][1] . '</div></section>';
	}
	$html = '<div class="tabs js-tabs"><div class="tabs__list" role="tablist" aria-label="' . esc_attr__( 'Product information', 'synthfix' ) . '">';
	foreach ( $tabs as $i => $t ) {
		$html .= '<button type="button" role="tab" id="tab-' . $i . '" aria-controls="panel-' . $i . '" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '"' . ( $i ? ' tabindex="-1"' : '' ) . '>' . esc_html( $t[0] ) . '</button>';
	}
	$html .= '</div>';
	foreach ( $tabs as $i => $t ) {
		$html .= '<div class="tabs__panel prose" role="tabpanel" id="panel-' . $i . '" aria-labelledby="tab-' . $i . '" tabindex="0"' . ( $i ? ' hidden' : '' ) . '>' . $t[1] . '</div>';
	}
	return $html . '</div>';
}

/** One before/after comparison. */
function sf_ba_figure( $before_id, $after_id, $labels, $name, $caption = '', $hint = false ) {
	$a = sf_image( $after_id );
	$b = sf_image( $before_id );
	if ( ! $a || ! $b ) {
		return '';
	}
	list( $lb, $la ) = $labels;
	$r               = $a['h'] ? round( $a['w'] / $a['h'], 4 ) : 1.3333;
	return '<figure class="ba js-ba' . ( $hint ? ' js-ba-hint' : '' ) . '" style="--pos: 50%; --r: ' . esc_attr( $r ) . '"><div class="ba__frame">'
		. '<img class="ba__img" src="' . esc_url( $a['src'] ) . '" alt="' . esc_attr( $name . ', ' . mb_strtolower( $la ) ) . '" width="' . (int) $a['w'] . '" height="' . (int) $a['h'] . '" loading="lazy">'
		. '<div class="ba__before"><img class="ba__img" src="' . esc_url( $b['src'] ) . '" alt="' . esc_attr( $name . ', ' . mb_strtolower( $lb ) ) . '" width="' . (int) $b['w'] . '" height="' . (int) $b['h'] . '" loading="lazy"></div>'
		. '<span class="ba__label ba__label--before" aria-hidden="true">' . esc_html( $lb ) . '</span><span class="ba__label ba__label--after" aria-hidden="true">' . esc_html( $la ) . '</span>'
		. '<span class="ba__handle" aria-hidden="true"><span class="ba__knob">' . sf_icon( 'chevrons-left-right' ) . '</span></span>'
		/* translators: 1: name, 2: first label, 3: second label */
		. '<input class="ba__range" type="range" min="0" max="100" step="1" value="50" aria-label="' . esc_attr( sprintf( __( '%1$s: move the divider between %2$s and %3$s', 'synthfix' ), $name, mb_strtolower( $lb ), mb_strtolower( $la ) ) ) . '">'
		/* translators: %s: name */
		. '<button class="icon-btn ba__expand js-ba-open" type="button" aria-label="' . esc_attr( sprintf( __( 'Enlarge %s', 'synthfix' ), $name ) ) . '">' . sf_icon( 'maximize-2' ) . '</button>'
		. '</div>' . ( $caption ? '<figcaption class="ba__caption">' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure>';
}

/** Before/after block of a post (product or restoration); empty when no pairs. */
function sf_compare_block( $post_id ) {
	$pairs = sf_field( 'compare_pairs', $post_id, array() );
	if ( ! $pairs ) {
		return '';
	}
	$labels = array( sf_field( 'compare_label_before', $post_id, __( 'Before', 'synthfix' ) ), sf_field( 'compare_label_after', $post_id, __( 'After', 'synthfix' ) ) );
	$title  = get_the_title( $post_id );
	$figs   = '';
	foreach ( array_values( $pairs ) as $i => $pair ) {
		/* translators: 1: title, 2: number */
		$figs .= sf_ba_figure( $pair['before'], $pair['after'], $labels, sprintf( __( '%1$s, photo %2$s', 'synthfix' ), $title, $i + 1 ), $pair['caption'] ?? '', 0 === $i );
	}
	if ( ! $figs ) {
		return '';
	}
	ob_start();
	get_template_part( 'template-parts/ba-dialog' );
	$dialog = ob_get_clean();
	/* translators: 1: first label, 2: second label */
	return '<section class="compare" aria-labelledby="h-compare"><div class="section-head compare__head"><div><h2 class="h3" id="h-compare">' . esc_html( sprintf( __( '%1$s and %2$s', 'synthfix' ), $labels[0], mb_strtolower( $labels[1] ) ) ) . '</h2>'
		. '<p class="ba-hint">' . sf_icon( 'chevrons-left-right' ) . esc_html__( 'Drag the divider to compare', 'synthfix' ) . '</p></div></div><div class="ba-grid">' . $figs . '</div></section>' . $dialog;
}

/** Text of the post (the_content filters) for templates outside the loop. */
function sf_content( $post_id ) {
	$post = get_post( $post_id );
	return $post ? apply_filters( 'the_content', $post->post_content ) : ''; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
}
