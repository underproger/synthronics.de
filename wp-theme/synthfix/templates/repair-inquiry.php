<?php
/**
 * Template Name: Send your inquiry (repair form)
 */

defined( 'ABSPATH' ) || exit;
get_header();
$sf_phone = sf_option( 'phone', '+49 160 2380327' );
while ( have_posts() ) :
	the_post();
	$sf_note    = sf_field( 'form_note', get_the_ID(), __( "Your inquiry will be ignored and deleted in case you write incorrect data and don't describe the fault carefully.", 'synthfix' ) );
	$sf_success = sf_field( 'success_message', get_the_ID(), __( 'Thank you! Your inquiry has been sent. We will get back to you.', 'synthfix' ) );
	?>
	<div class="wrap pb-section">
		<div class="article-top">
			<?php sf_crumbs( array( sf_crumb_home(), array( __( 'Inquiry', 'synthfix' ), '' ) ), 'crumbs--flush' ); ?>
			<a class="support-note" href="<?php echo esc_attr( sf_tel( $sf_phone ) ); ?>"><?php sf_the_icon( 'phone' ); ?><span><?php esc_html_e( "Questions? We're happy to help:", 'synthfix' ); ?> <strong><?php echo esc_html( $sf_phone ); ?></strong></span></a>
		</div>
		<header class="page-head">
			<h1 class="display"><?php the_title(); ?></h1>
		</header>
		<?php if ( '' !== trim( get_the_content() ) ) : ?>
			<div class="prose page-intro"><?php the_content(); ?></div>
		<?php endif; ?>

		<form class="panel js-demo-form" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" enctype="multipart/form-data" novalidate data-ajax data-success="<?php echo esc_attr( $sf_success ); ?>">
			<?php sf_form_hidden( 'repair' ); ?>
			<div class="form-grid">
				<fieldset class="fieldset">
					<legend><?php esc_html_e( 'Instrument details', 'synthfix' ); ?></legend>
					<div class="field"><label for="rs-manufacturer"><?php esc_html_e( 'Manufacturer', 'synthfix' ); ?></label><input id="rs-manufacturer" name="manufacturer" type="text" required></div>
					<div class="field"><label for="rs-model"><?php esc_html_e( 'Model', 'synthfix' ); ?></label><input id="rs-model" name="model" type="text" required></div>
					<div class="field"><label for="rs-serial"><?php esc_html_e( 'Serial number', 'synthfix' ); ?></label><input id="rs-serial" name="serialnumber" type="text" required></div>
					<div class="field"><label for="rs-error"><?php esc_html_e( 'Fault description (as the player experiences it)', 'synthfix' ); ?></label><textarea id="rs-error" name="errordescription" rows="6" required></textarea></div>
					<?php sf_attach_field( 'rs-att', 'repair', __( 'Attach files', 'synthfix' ), __( 'Only JPEG up to 1 MB per file accepted. Max. 10 files.', 'synthfix' ) ); ?>
				</fieldset>

				<fieldset class="fieldset">
					<legend><?php esc_html_e( 'Your details', 'synthfix' ); ?></legend>
					<div class="field-row">
						<div class="field"><label for="rs-first"><?php esc_html_e( 'First name', 'synthfix' ); ?></label><input id="rs-first" name="firstname" type="text" autocomplete="given-name" required></div>
						<div class="field"><label for="rs-last"><?php esc_html_e( 'Last name', 'synthfix' ); ?></label><input id="rs-last" name="lastname" type="text" autocomplete="family-name" required></div>
					</div>
					<div class="field"><label for="rs-email"><?php esc_html_e( 'Email', 'synthfix' ); ?></label><input id="rs-email" name="email" type="email" autocomplete="email" required></div>
					<div class="field"><label for="rs-phone"><?php esc_html_e( 'Phone (incl. country prefix)', 'synthfix' ); ?></label><input id="rs-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="+49 160 1234567" pattern="(\+|00)[0-9][0-9 ()/\-]{5,}" required></div>
					<div class="field"><label for="rs-zip"><?php esc_html_e( 'Postcode and city', 'synthfix' ); ?></label><input id="rs-zip" name="zipcity" type="text" autocomplete="address-level2" required></div>
					<?php if ( $sf_note ) : ?>
						<p class="form-note"><?php sf_the_icon( 'triangle-alert' ); ?><span><strong><?php esc_html_e( 'Note:', 'synthfix' ); ?></strong> <?php echo esc_html( $sf_note ); ?></span></p>
					<?php endif; ?>
					<label class="check"><input type="checkbox" name="privacy" value="1" required><span><?php echo wp_kses_post( sf_privacy_link() ); ?></span></label>
					<div class="form-actions">
						<button class="btn" type="submit"><?php sf_the_icon( 'send' ); ?><?php esc_html_e( 'Send inquiry', 'synthfix' ); ?></button>
						<p class="form-response" role="status"></p>
					</div>
				</fieldset>
			</div>
		</form>
	</div>
	<?php
endwhile;
get_footer();
