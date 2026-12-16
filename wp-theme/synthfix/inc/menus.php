<?php
/**
 * Menus as plain links (the stylesheet styles <a> inside the nav), search form.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Walker without <li>. A CSS class "icon-<name>" on a menu item puts that icon
 * in front of the link where the menu shows icons (slide-out menu).
 */
class SF_Link_Walker extends Walker_Nav_Menu {
	/** @var string Class for each link. */
	public $link_class = '';
	/** @var bool Show icons from the "icon-…" classes. */
	public $icons = false;

	public function __construct( $link_class = '', $icons = false ) {
		$this->link_class = $link_class;
		$this->icons      = $icons;
	}

	public function start_lvl( &$output, $depth = 0, $args = null ) {}
	public function end_lvl( &$output, $depth = 0, $args = null ) {}

	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$item    = $data_object;
		$classes = array_filter( (array) $item->classes );
		$icon    = '';
		foreach ( $classes as $c ) {
			if ( str_starts_with( $c, 'icon-' ) ) {
				$icon = substr( $c, 5 );
			}
		}
		$current = $item->current
			|| ( 'post_type_archive' === $item->type && ( is_singular( $item->object ) || is_post_type_archive( $item->object ) ) );
		$output .= sprintf(
			'<a href="%1$s"%2$s%3$s%4$s>%5$s%6$s</a>',
			esc_url( $item->url ),
			$this->link_class ? ' class="' . esc_attr( $this->link_class ) . '"' : '',
			$current ? ' aria-current="page"' : '',
			$item->target ? ' target="' . esc_attr( $item->target ) . '" rel="noopener"' : '',
			( $this->icons && $icon ) ? sf_icon( $icon ) : '',
			esc_html( $item->title )
		);
	}

	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {}
}

/** Search form with the theme markup. */
function sf_search_form( $id = 's-main', $class = '' ) {
	?>
	<form class="search-field<?php echo $class ? ' ' . esc_attr( $class ) : ''; ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
		<label class="visually-hidden" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Search', 'synthfix' ); ?></label>
		<?php sf_the_icon( 'search', 'search-field__icon' ); ?>
		<input id="<?php echo esc_attr( $id ); ?>" name="s" type="search" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search for a part, model or brand', 'synthfix' ); ?>" autocomplete="off">
		<button class="btn" type="submit"><?php esc_html_e( 'Search', 'synthfix' ); ?></button>
	</form>
	<?php
}

/** Grey band with the search under the header. */
function sf_search_band() {
	echo '<div class="searchband"><div class="wrap">';
	sf_search_form( 's-band' );
	echo '</div></div>';
}

/** Same markup when WordPress asks for get_search_form(). */
add_filter( 'get_search_form', function () {
	ob_start();
	sf_search_form( 's-' . wp_rand( 100, 999 ) );
	return ob_get_clean();
} );
