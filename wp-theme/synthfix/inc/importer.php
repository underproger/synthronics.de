<?php
/**
 * One-time import of the current catalogue and content from import/ into WordPress.
 *
 * Tools → Synthfix import (button), or WP-CLI:  wp synthfix import
 * Safe to run again: entries are found by their import id and updated, photos are not uploaded twice.
 *
 * import/catalog.json   instrument types, brands, series, models (with REP / RENO marks)
 * import/products.json  parts by SKU and parts "on request"
 * import/content.json   texts, photos, before/after pairs, repair report, gear for sale
 * import/site.json      pages, home page fields, menus, site settings
 * import/media/         photos referenced by the JSON files
 */

defined( 'ABSPATH' ) || exit;

class SF_Importer {
	/** @var string[] */
	public $log = array();
	/** @var string */
	private $dir;
	/** @var array */
	private $models = array();
	/** @var array */
	private $products = array();
	/** @var array */
	private $pages = array();
	/** @var string */
	private $lang = '';
	/** @var int[] category slug → term id */
	private $categories = array();

	public function __construct() {
		$this->dir = SF_DIR . '/import';
	}

	private function json( $name ) {
		$file = $this->dir . '/' . $name;
		if ( ! is_readable( $file ) ) {
			throw new RuntimeException( "Missing import/$name" );
		}
		return json_decode( file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	private function note( $msg ) {
		$this->log[] = $msg;
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::log( $msg );
		}
	}

	/** Field value through SCF when it is active (keeps its field references), else plain meta. */
	private function set( $name, $value, $id ) {
		if ( function_exists( 'update_field' ) ) {
			update_field( $name, $value, $id );
			return;
		}
		if ( is_string( $id ) && str_starts_with( $id, 'term_' ) ) {
			update_term_meta( (int) substr( $id, 5 ), $name, $value );
		} elseif ( 'option' === $id ) {
			update_option( 'options_' . $name, $value );
		} else {
			update_post_meta( (int) $id, $name, $value );
		}
	}

	/** Post found by import id, created or updated. */
	private function post( $type, $import_id, $data ) {
		$found = get_posts(
			array(
				'post_type'        => $type,
				'post_status'      => 'any',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'meta_key'         => '_sf_import_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => $import_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'lang'             => '',
				'suppress_filters' => false,
			)
		);
		$data = array_merge( array( 'post_type' => $type, 'post_status' => 'publish' ), $data );
		if ( $found ) {
			$data['ID'] = $found[0];
			$id         = wp_update_post( wp_slash( $data ), true );
		} else {
			$id = wp_insert_post( wp_slash( $data ), true );
		}
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		update_post_meta( $id, '_sf_import_id', $import_id );
		if ( $this->lang && function_exists( 'pll_set_post_language' ) ) {
			pll_set_post_language( $id, $this->lang );
		}
		return $id;
	}

	/** Term by slug, created or updated. */
	private function term( $taxonomy, $slug, $name, $translate = false ) {
		$t = get_term_by( 'slug', $slug, $taxonomy );
		if ( $t ) {
			wp_update_term( $t->term_id, $taxonomy, array( 'name' => $name ) );
			$id = $t->term_id;
		} else {
			$r = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
			if ( is_wp_error( $r ) && 'term_exists' === $r->get_error_code() ) {
				// a term hidden from get_term_by, e.g. by the Polylang language filter
				$id = (int) $r->get_error_data();
			} elseif ( is_wp_error( $r ) ) {
				throw new RuntimeException( $r->get_error_message() );
			} else {
				$id = $r['term_id'];
			}
		}
		if ( $translate && $this->lang && function_exists( 'pll_set_term_language' ) ) {
			pll_set_term_language( $id, $this->lang );
		}
		return (int) $id;
	}

	/** Attachment for a file under import/media, uploaded once. */
	private function media( $path, $caption = '', $alt = '' ) {
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_sf_import_src', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $path, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'lang'           => '',
			)
		);
		if ( $found ) {
			$id = $found[0];
		} else {
			$file = $this->dir . '/media/' . $path;
			if ( ! is_readable( $file ) ) {
				$this->note( "  ! photo missing: $path" );
				return 0;
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$tmp = wp_tempnam( basename( $file ) );
			copy( $file, $tmp );
			$id = media_handle_sideload( array( 'name' => basename( $file ), 'tmp_name' => $tmp ), 0 );
			if ( is_wp_error( $id ) ) {
				$this->note( "  ! $path: " . $id->get_error_message() );
				return 0;
			}
			update_post_meta( $id, '_sf_import_src', $path );
		}
		if ( '' !== $caption ) {
			wp_update_post( array( 'ID' => $id, 'post_excerpt' => $caption ) );
		}
		if ( '' !== $alt || '' !== $caption ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alt ? $alt : $caption );
		}
		return (int) $id;
	}

	/** Replace assets/… links in HTML with uploaded media. */
	private function html_media( $html ) {
		return preg_replace_callback(
			'/\b(src|href)="(assets\/[^"]+\.(?:jpe?g|png|gif|webp|pdf))"/i',
			function ( $m ) {
				$id = $this->media( $m[2] );
				return $id ? $m[1] . '="' . esc_url( wp_get_attachment_url( $id ) ) . '"' : $m[0];
			},
			$html
		);
	}

	public function run() {
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 0 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}
		$this->lang = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '';
		if ( ! function_exists( 'update_field' ) ) {
			$this->note( 'Note: Secure Custom Fields is not active, values are saved as plain meta.' );
		}
		$catalog  = $this->json( 'catalog.json' );
		$products = $this->json( 'products.json' );
		$content  = $this->json( 'content.json' );
		$site     = $this->json( 'site.json' );

		$this->import_catalog( $catalog );
		$this->import_products( $products, $content['products'] ?? array() );
		$this->import_services( $catalog, $content['repairs'] ?? array() );
		$this->import_gear( $content['gear'] ?? array() );
		$this->import_site( $site );

		sf_flush_catalog();
		flush_rewrite_rules();
		$this->note( 'Done.' );
		return $this->log;
	}

	private function import_catalog( $catalog ) {
		$cats = array();
		foreach ( $catalog['categories'] as $i => $c ) {
			$id = $this->term( 'sf_category', $c['id'], $c['name'], true );
			foreach ( array( 'code' => $c['code'] ?? '', 'note' => $c['note'] ?? '', 'icon' => $c['icon'], 'order' => $i ) as $k => $v ) {
				$this->set( $k, $v, 'term_' . $id );
			}
			$cats[ $c['id'] ] = $id;
		}
		$this->categories = $cats;
		$this->note( count( $cats ) . ' categories' );

		$brand_order  = array();
		$series_order = array();
		$n            = 0;
		foreach ( $catalog['types'] as $ti => $t ) {
			$type = $this->term( 'sf_instrument', $t['id'], $t['name'], true );
			foreach ( array( 'icon' => $t['icon'], 'lead' => $t['lead'] ?? '', 'order' => $ti ) as $k => $v ) {
				$this->set( $k, $v, 'term_' . $type );
			}
			foreach ( $t['brands'] as $b ) {
				$brand = $this->term( 'sf_brand', $b['id'], $b['name'] );
				if ( ! isset( $brand_order[ $brand ] ) ) {
					$brand_order[ $brand ] = count( $brand_order );
					$this->set( 'order', $brand_order[ $brand ], 'term_' . $brand );
				}
				$groups = isset( $b['series'] ) ? $b['series'] : array( array( 'name' => '', 'models' => $b['models'] ) );
				$order  = 0;
				foreach ( $groups as $g ) {
					$series = 0;
					if ( '' !== $g['name'] ) {
						$series = $this->term( 'sf_series', sanitize_title( $b['id'] . '-' . $g['name'] ), $g['name'] );
						if ( ! isset( $series_order[ $series ] ) ) {
							$series_order[ $series ] = count( $series_order );
							$this->set( 'order', $series_order[ $series ], 'term_' . $series );
						}
					}
					foreach ( $g['models'] as $m ) {
						list( $name, $alias ) = sf_split_name( $m['name'] );
						$id                   = $this->post(
							'sf_model',
							'model:' . $m['id'],
							array( 'post_title' => $name, 'post_name' => $m['id'], 'menu_order' => $order++ )
						);
						wp_set_object_terms( $id, $type, 'sf_instrument' );
						wp_set_object_terms( $id, $brand, 'sf_brand' );
						wp_set_object_terms( $id, $series ? array( $series ) : array(), 'sf_series' );
						$this->set( 'alias', $alias, $id );
						$this->set( 'instrument', $type, $id );
						$this->set( 'brand', $brand, $id );
						$this->set( 'series', $series ? $series : '', $id );
						$this->models[ $m['id'] ] = array( 'post' => $id, 'data' => $m, 'label' => 'other' === $b['id'] ? $name : $b['name'] . ' ' . $name, 'brand' => $b['name'] );
						++$n;
					}
				}
			}
		}
		$this->note( "$n models" );
	}

	private function import_products( $data, $content ) {
		$n = 0;
		foreach ( $data['products'] as $i => $p ) {
			$models = array_values( array_filter( array_map( fn ( $m ) => $this->models[ $m ]['post'] ?? 0, $p['models'] ) ) );
			if ( ! $models ) {
				continue;
			}
			$c     = $content[ $p['sku'] ] ?? array();
			$tabs  = $c['tabs'] ?? array();
			$desc  = $tabs ? $this->html_media( $tabs[0]['html'] ) : '';
			$id    = $this->post(
				'sf_product',
				'sku:' . $p['sku'],
				array(
					'post_title'   => $c['title'] ?? $p['title'],
					'post_name'    => $p['id'],
					'post_content' => $desc,
					'menu_order'   => $i,
				)
			);
			wp_set_object_terms( $id, $this->categories[ $p['category'] ], 'sf_category' );
			$this->set( 'sku', $p['sku'], $id );
			$this->set( 'availability', 'available', $id );
			$this->set( 'category', $this->categories[ $p['category'] ], $id );
			$this->set( 'models', $models, $id );
			$this->set( 'intro', $c['intro'] ?? '', $id );
			$gallery = array();
			foreach ( $c['images'] ?? array() as $im ) {
				$aid = $this->media( $im['src'], $im['caption'] ?? '', $im['alt'] ?? '' );
				if ( $aid ) {
					$gallery[] = $aid;
				}
			}
			$this->set( 'gallery', $gallery, $id );
			if ( $gallery ) {
				set_post_thumbnail( $id, $gallery[0] );
			}
			$extra = array();
			foreach ( array_slice( $tabs, 1 ) as $t ) {
				$extra[] = array( 'title' => $t['title'], 'content' => $this->html_media( $t['html'] ) );
			}
			$this->set( 'tabs', $extra, $id );
			$pairs = array();
			foreach ( $c['compare']['pairs'] ?? array() as $pair ) {
				$pairs[] = array( 'before' => $this->media( $pair['before'] ), 'after' => $this->media( $pair['after'] ), 'caption' => $pair['caption'] ?? '' );
			}
			if ( $pairs ) {
				$this->set( 'compare_label_before', $c['compare']['labels'][0] ?? 'Before', $id );
				$this->set( 'compare_label_after', $c['compare']['labels'][1] ?? 'After', $id );
			}
			$this->set( 'compare_pairs', $pairs, $id );
			$this->products[ $p['sku'] ] = $id;
			++$n;
		}
		$this->note( "$n parts" );

		$r   = 0;
		$cat = array_column( $this->json( 'catalog.json' )['categories'], 'name', 'id' );
		foreach ( $data['requests'] as $q ) {
			$m = $this->models[ $q['model'] ] ?? null;
			if ( ! $m ) {
				continue;
			}
			$id = $this->post(
				'sf_product',
				'request:' . $q['id'],
				array(
					'post_title' => sprintf( '%s for %s', $cat[ $q['category'] ] ?? $q['category'], $m['label'] ),
					'post_name'  => sanitize_title( $q['id'] ),
					'menu_order' => 1000 + $r,
				)
			);
			wp_set_object_terms( $id, $this->categories[ $q['category'] ], 'sf_category' );
			$this->set( 'sku', '', $id );
			$this->set( 'availability', 'on_request', $id );
			$this->set( 'request_note', $q['note'] ?? '', $id );
			$this->set( 'category', $this->categories[ $q['category'] ], $id );
			$this->set( 'models', array( $m['post'] ), $id );
			++$r;
		}
		$this->note( "$r parts on request" );
	}

	private function import_services( $catalog, $repairs ) {
		$rep  = 0;
		$reno = 0;
		foreach ( $this->models as $mid => $m ) {
			if ( ! empty( $m['data']['rep'] ) ) {
				$c  = $repairs[ $mid ] ?? array();
				$id = $this->post( 'sf_repair', 'repair:' . $mid, array( 'post_title' => $m['label'], 'post_name' => $mid ) );
				$this->set( 'model', $m['post'], $id );
				if ( $c ) {
					$this->set( 'report_title', $c['title'] ?? '', $id );
					$this->set( 'report_pages', $c['pages'] ?? '', $id );
					$this->set( 'report_language', $c['language'] ?? '', $id );
					if ( ! empty( $c['cover']['src'] ) ) {
						$this->set( 'report_cover', $this->media( $c['cover']['src'], '', 'First page of the repair report' ), $id );
					}
					$this->note( "  repair report for {$m['label']}: upload the PDF ({$c['file']}) in Repairs → {$m['label']} → PDF report" );
				}
				++$rep;
			}
			if ( ! empty( $m['data']['reno'] ) ) {
				$id = $this->post( 'sf_restoration', 'restoration:' . $mid, array( 'post_title' => $m['label'], 'post_name' => $mid ) );
				$this->set( 'model', $m['post'], $id );
				++$reno;
			}
		}
		$this->note( "$rep repairs, $reno restorations" );
	}

	private function import_gear( $gear ) {
		foreach ( $gear as $i => $g ) {
			$id = $this->post( 'sf_gear', 'gear:' . $g['id'], array( 'post_title' => $g['title'], 'post_name' => $g['id'], 'post_content' => $this->html_media( $g['html'] ), 'menu_order' => $i ) );
			$this->set( 'model', $this->models[ $g['model'] ]['post'] ?? 0, $id );
			$this->set( 'headline', $g['headline'] ?? '', $id );
			$this->set( 'serial', $g['serial'] ?? '', $id );
			$this->set( 'status', 'available', $id );
			$gallery = array_values( array_filter( array_map( fn ( $im ) => $this->media( $im['src'], '', $g['title'] ), $g['images'] ) ) );
			$this->set( 'gallery', $gallery, $id );
			if ( $gallery ) {
				set_post_thumbnail( $id, $gallery[0] );
			}
		}
		$this->note( count( $gear ) . ' gear for sale' );
	}

	private function link_target( $item ) {
		if ( isset( $item['page'] ) ) {
			return get_permalink( $this->pages[ $item['page'] ] ) . ( isset( $item['fragment'] ) ? '#' . $item['fragment'] : '' );
		}
		if ( isset( $item['archive'] ) ) {
			return get_post_type_archive_link( $item['archive'] );
		}
		if ( isset( $item['product'] ) ) {
			return get_permalink( $this->products[ $item['product'] ] ?? 0 );
		}
		return $item['url'] ?? '';
	}

	private function import_site( $site ) {
		foreach ( $site['pages'] as $p ) {
			$id = $this->post( 'page', 'page:' . $p['key'], array( 'post_title' => $p['title'], 'post_name' => $p['slug'], 'post_content' => $p['content'] ) );
			update_post_meta( $id, '_wp_page_template', $p['template'] ? $p['template'] : 'default' );
			$this->pages[ $p['key'] ] = $id;
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $this->pages['home'] );
		update_option( 'wp_page_for_privacy_policy', $this->pages['privacy-policy'] );
		if ( ! get_option( 'permalink_structure' ) ) {
			update_option( 'permalink_structure', '/%postname%/' );
		}

		$home = $site['home'];
		$hid  = $this->pages['home'];
		$this->set( 'hero_title', $home['hero_title'], $hid );
		$this->set( 'hero_image', $this->media( $home['hero_image'], '', $home['hero_image_alt'] ?? '' ), $hid );
		$this->set( 'hero_tag', array( 'title' => $home['hero_tag']['title'], 'url' => $this->link_target( $home['hero_tag'] ), 'target' => '' ), $hid );
		$features = array();
		foreach ( $home['features'] as $f ) {
			$features[] = array( 'icon' => $f['icon'], 'title' => $f['title'], 'text' => $f['text'], 'link' => array( 'title' => $f['link']['title'], 'url' => $this->link_target( $f['link'] ), 'target' => '' ) );
		}
		$this->set( 'features', $features, $hid );
		$this->set( 'cta_title', $home['cta_title'], $hid );
		$this->set( 'cta_link', array( 'title' => $home['cta_link']['title'], 'url' => $this->link_target( $home['cta_link'] ), 'target' => '' ), $hid );
		$this->set( 'about_title', $home['about_title'], $hid );
		$this->set( 'about_text', $home['about_text'], $hid );

		foreach ( $site['options'] as $k => $v ) {
			$this->set( $k, $v, 'option' );
		}

		$locations = get_theme_mod( 'nav_menu_locations', array() );
		foreach ( $site['menus'] as $location => $menu ) {
			$obj     = wp_get_nav_menu_object( $menu['name'] );
			$menu_id = $obj ? $obj->term_id : wp_create_nav_menu( $menu['name'] );
			foreach ( wp_get_nav_menu_items( $menu_id ) ? wp_get_nav_menu_items( $menu_id ) : array() as $old ) {
				wp_delete_post( $old->ID, true );
			}
			foreach ( $menu['items'] as $pos => $item ) {
				$args = array(
					'menu-item-status'   => 'publish',
					'menu-item-position' => $pos + 1,
					'menu-item-classes'  => $item['classes'] ?? '',
				);
				if ( isset( $item['page'] ) && ! isset( $item['fragment'] ) ) {
					$args += array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $this->pages[ $item['page'] ], 'menu-item-title' => $item['title'] ?? '' );
				} elseif ( isset( $item['archive'] ) ) {
					$args += array( 'menu-item-type' => 'post_type_archive', 'menu-item-object' => $item['archive'], 'menu-item-title' => $item['title'] ?? '' );
				} else {
					$args += array( 'menu-item-type' => 'custom', 'menu-item-url' => $this->link_target( $item ), 'menu-item-title' => $item['title'] ?? '' );
				}
				wp_update_nav_menu_item( $menu_id, 0, $args );
			}
			$locations[ $location ] = $menu_id;
		}
		set_theme_mod( 'nav_menu_locations', $locations );
		$this->note( count( $site['pages'] ) . ' pages, menus and site settings' );
	}
}

/* ------------------------------------------------------------------ admin page */
add_action( 'admin_menu', function () {
	add_management_page( __( 'Synthfix import', 'synthfix' ), __( 'Synthfix import', 'synthfix' ), 'manage_options', 'sf-import', 'sf_import_page' );
} );

/** Tools → Synthfix import. */
function sf_import_page() {
	$log = get_transient( 'sf_import_log_' . get_current_user_id() );
	delete_transient( 'sf_import_log_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Synthfix import', 'synthfix' ); ?></h1>
		<p><?php esc_html_e( 'Loads the catalogue (instrument types, brands, models, parts, repairs, restorations), the texts and photos of the first upload, the pages, menus and site settings from the theme folder import/. Running it again updates the same entries instead of adding new ones; changes made in the admin to imported entries are overwritten.', 'synthfix' ); ?></p>
		<?php if ( ! function_exists( 'update_field' ) ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Activate Secure Custom Fields before the import.', 'synthfix' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $log ) : ?>
			<pre style="background:#fff;border:1px solid #ccd0d4;padding:12px;max-height:420px;overflow:auto"><?php echo esc_html( implode( "\n", $log ) ); ?></pre>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sf_import">
			<?php wp_nonce_field( 'sf_import' ); ?>
			<?php submit_button( __( 'Run the import', 'synthfix' ) ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_sf_import', function () {
	check_admin_referer( 'sf_import' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'synthfix' ), 403 );
	}
	try {
		$log = ( new SF_Importer() )->run();
	} catch ( Throwable $e ) {
		$log = array( 'Error: ' . $e->getMessage() );
	}
	set_transient( 'sf_import_log_' . get_current_user_id(), $log, 10 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'tools.php?page=sf-import' ) );
	exit;
} );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'synthfix import',
		function () {
			try {
				( new SF_Importer() )->run();
				WP_CLI::success( 'Import finished.' );
			} catch ( Throwable $e ) {
				WP_CLI::error( $e->getMessage() );
			}
		}
	);
}
