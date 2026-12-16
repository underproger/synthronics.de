<?php
/**
 * Home page. Texts and photos: Pages → Home (fields "Home page").
 */

defined( 'ABSPATH' ) || exit;
get_header();
$sf_id       = get_queried_object_id();
$sf_hero     = sf_field( 'hero_image', $sf_id );
$sf_tag      = sf_field( 'hero_tag', $sf_id );
$sf_features = sf_field( 'features', $sf_id, array() );
$sf_cta      = sf_field( 'cta_link', $sf_id );
$sf_cta_img  = sf_field( 'cta_image', $sf_id );
$sf_parts    = sf_page_url( 'spare-parts' );
?>
<section class="hero">
	<div class="wrap hero__grid">
		<div class="hero__text">
			<h1 class="display hero__title"><?php echo esc_html( sf_field( 'hero_title', $sf_id, __( 'Easily find the right spare part for your synth', 'synthfix' ) ) ); ?></h1>
			<?php sf_search_form( 's-hero' ); ?>
			<div class="hero__actions">
				<a class="btn" href="<?php echo esc_url( $sf_parts ); ?>"><?php esc_html_e( 'Browse spare parts', 'synthfix' ); ?></a>
				<a class="btn btn--ghost" href="<?php echo esc_url( sf_page_url( 'repair-inquiry' ) ); ?>"><?php esc_html_e( 'Inquiry', 'synthfix' ); ?></a>
			</div>
		</div>
		<?php if ( $sf_hero ) : ?>
			<figure class="hero__media">
				<?php echo wp_get_attachment_image( $sf_hero, 'sf-large', false, array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
				<?php if ( $sf_tag && ! empty( $sf_tag['url'] ) ) : ?>
					<a class="hero__tag" href="<?php echo esc_url( $sf_tag['url'] ); ?>"><?php sf_the_icon( 'cpu' ); ?><?php echo esc_html( $sf_tag['title'] ); ?></a>
				<?php endif; ?>
			</figure>
		<?php endif; ?>
	</div>
</section>

<section class="section section--alu" aria-labelledby="h-instruments">
	<div class="wrap">
		<div class="section-head">
			<h2 class="h2" id="h-instruments"><?php esc_html_e( 'Find parts for your instrument', 'synthfix' ); ?></h2>
			<a class="text-link" href="<?php echo esc_url( $sf_parts ); ?>"><?php esc_html_e( 'All spare parts', 'synthfix' ); ?><?php sf_the_icon( 'chevron-right' ); ?></a>
		</div>
		<?php echo sf_type_cards(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="manufacturers-block">
			<h3 class="manufacturers-block__title" id="h-brands"><?php esc_html_e( 'Manufacturers', 'synthfix' ); ?></h3>
			<?php echo sf_manufacturers(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
</section>

<section class="section" aria-labelledby="h-categories">
	<div class="wrap">
		<div class="section-head"><h2 class="h2" id="h-categories"><?php esc_html_e( 'Product categories', 'synthfix' ); ?></h2></div>
		<?php echo sf_category_cards(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</section>

<?php if ( $sf_features ) : ?>
<section class="section section--flush-top" aria-label="<?php esc_attr_e( 'What we do', 'synthfix' ); ?>">
	<div class="wrap features">
		<?php foreach ( $sf_features as $sf_f ) : ?>
			<article class="feature">
				<span class="feature__key"><?php sf_the_icon( $sf_f['icon'] ? $sf_f['icon'] : 'puzzle' ); ?></span>
				<h3 class="h3"><?php echo esc_html( $sf_f['title'] ); ?></h3>
				<?php if ( $sf_f['text'] ) : ?>
					<p><?php echo esc_html( $sf_f['text'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $sf_f['link']['url'] ) ) : ?>
					<a class="text-link" href="<?php echo esc_url( $sf_f['link']['url'] ); ?>"><?php echo esc_html( $sf_f['link']['title'] ); ?><?php sf_the_icon( 'chevron-right' ); ?></a>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<section class="cta-band" aria-labelledby="h-repair"<?php echo $sf_cta_img ? ' style="background-image: url(' . esc_url( wp_get_attachment_image_url( $sf_cta_img, 'sf-large' ) ) . ')"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="wrap cta-band__inner">
		<h2 class="h2" id="h-repair"><?php echo esc_html( sf_field( 'cta_title', $sf_id, __( 'Want us to repair your instrument for you?', 'synthfix' ) ) ); ?></h2>
		<a class="btn btn--light" href="<?php echo esc_url( ! empty( $sf_cta['url'] ) ? $sf_cta['url'] : sf_page_url( 'repair-inquiry' ) ); ?>"><?php echo esc_html( ! empty( $sf_cta['title'] ) ? $sf_cta['title'] : __( 'Go to the repair form', 'synthfix' ) ); ?></a>
	</div>
</section>

<section class="section" aria-labelledby="h-about">
	<div class="wrap about">
		<h2 class="h2" id="h-about"><?php echo esc_html( sf_field( 'about_title', $sf_id, __( 'About us – Synthfix', 'synthfix' ) ) ); ?></h2>
		<div class="about__text"><?php echo wp_kses_post( sf_field( 'about_text', $sf_id ) ); ?></div>
	</div>
</section>
<?php
get_footer();
