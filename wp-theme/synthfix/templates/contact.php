<?php
/**
 * Template Name: Contact and imprint
 */

defined( 'ABSPATH' ) || exit;
get_header();
$sf_phone = sf_option( 'phone', '+49 160 2380327' );
while ( have_posts() ) :
	the_post();
	?>
	<div class="wrap pb-section">
		<?php sf_crumbs( array( sf_crumb_home(), array( get_the_title(), '' ) ) ); ?>
		<header class="page-head"><h1 class="display"><?php the_title(); ?></h1></header>
		<?php if ( '' !== trim( get_the_content() ) ) : ?>
			<div class="prose page-intro"><?php the_content(); ?></div>
		<?php endif; ?>

		<div class="contact">
			<div class="panel panel--alu" id="imprint">
				<h2 class="h3 contact__title"><?php esc_html_e( 'Imprint', 'synthfix' ); ?></h2>
				<address><?php echo nl2br( esc_html( sf_option( 'address' ) ) ); ?></address>
				<dl>
					<dt><?php esc_html_e( 'Phone', 'synthfix' ); ?></dt><dd><a href="<?php echo esc_attr( sf_tel( $sf_phone ) ); ?>"><?php echo esc_html( $sf_phone ); ?></a></dd>
					<?php if ( sf_option( 'vat_id' ) ) : ?>
						<dt><?php esc_html_e( 'VAT ID', 'synthfix' ); ?></dt><dd><?php echo esc_html( sf_option( 'vat_id' ) ); ?></dd>
					<?php endif; ?>
					<?php if ( sf_option( 'weee' ) ) : ?>
						<dt><?php esc_html_e( 'WEEE reg. no.', 'synthfix' ); ?></dt><dd><?php echo esc_html( sf_option( 'weee' ) ); ?></dd>
					<?php endif; ?>
				</dl>
			</div>

			<form class="js-demo-form" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" novalidate data-ajax data-success="<?php esc_attr_e( 'Thank you! Your message has been sent.', 'synthfix' ); ?>">
				<?php sf_form_hidden( 'contact' ); ?>
				<div class="field-row">
					<div class="field"><label for="c-name"><?php esc_html_e( 'Name', 'synthfix' ); ?></label><input id="c-name" name="name" type="text" autocomplete="name" required></div>
					<div class="field"><label for="c-email"><?php esc_html_e( 'Email', 'synthfix' ); ?></label><input id="c-email" name="email" type="email" autocomplete="email" required></div>
				</div>
				<div class="field"><label for="c-phone"><?php esc_html_e( 'Phone', 'synthfix' ); ?> <span class="optional"><?php esc_html_e( '(optional)', 'synthfix' ); ?></span></label><input id="c-phone" name="phone" type="tel" autocomplete="tel"></div>
				<div class="field"><label for="c-msg"><?php esc_html_e( 'Message', 'synthfix' ); ?></label><textarea id="c-msg" name="message" rows="7" required></textarea></div>
				<label class="check"><input type="checkbox" name="privacy" value="1" required><span><?php echo wp_kses_post( sf_privacy_link() ); ?></span></label>
				<div class="form-actions">
					<button class="btn" type="submit"><?php sf_the_icon( 'send' ); ?><?php esc_html_e( 'Send message', 'synthfix' ); ?></button>
					<p class="form-response" role="status"></p>
				</div>
			</form>
		</div>
	</div>
	<?php
endwhile;
get_footer();
