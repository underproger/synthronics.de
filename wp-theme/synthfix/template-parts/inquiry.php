<?php
/**
 * Inquiry list and form (drawer and inquiry page).
 */

defined( 'ABSPATH' ) || exit;
$sf_more = sf_page_url( 'spare-parts' );
?>
<div class="inquiry js-inquiry">
	<section class="inquiry__list" aria-labelledby="inq-list-title">
		<div class="inquiry__list-head">
			<h2 class="inquiry__h" id="inq-list-title"><?php esc_html_e( 'Your inquiry list', 'synthfix' ); ?></h2>
			<span class="muted js-inquiry-total"><?php echo esc_html( sprintf( /* translators: %s: number */ _n( '%s item', '%s items', 0, 'synthfix' ), 0 ) ); ?></span>
		</div>
		<ul class="inquiry-items js-inquiry-items"></ul>
		<div class="inquiry-empty js-inquiry-empty">
			<?php sf_the_icon( 'shopping-cart' ); ?>
			<p><?php esc_html_e( 'Your inquiry list is empty. Add parts from the catalogue, or simply describe what you need in the form.', 'synthfix' ); ?></p>
		</div>
		<a class="btn btn--ghost btn--block js-inquiry-more" href="<?php echo esc_url( $sf_more ); ?>"><?php sf_the_icon( 'search' ); ?><?php esc_html_e( 'Add more parts', 'synthfix' ); ?></a>
	</section>

	<section class="inquiry__form" aria-labelledby="inq-title">
		<div class="js-inquiry-form-wrap">
			<h2 class="inquiry__title" id="inq-title"><?php esc_html_e( 'Send us your inquiry', 'synthfix' ); ?></h2>
			<p class="inquiry__lead"><?php esc_html_e( 'Tell us which parts you need and we will get back to you by email.', 'synthfix' ); ?></p>

			<form class="js-inquiry-form" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" enctype="multipart/form-data" novalidate data-ajax>
				<?php sf_form_hidden( 'parts' ); ?>
				<div class="field-row">
					<div class="field">
						<label for="inq-name"><?php esc_html_e( 'Name', 'synthfix' ); ?></label>
						<input id="inq-name" name="name" type="text" autocomplete="name" required>
					</div>
					<div class="field">
						<label for="inq-company"><?php esc_html_e( 'Company', 'synthfix' ); ?> <span class="optional"><?php esc_html_e( '(optional)', 'synthfix' ); ?></span></label>
						<input id="inq-company" name="company" type="text" autocomplete="organization">
					</div>
				</div>
				<div class="field">
					<label for="inq-email"><?php esc_html_e( 'Email', 'synthfix' ); ?></label>
					<input id="inq-email" name="email" type="email" autocomplete="email" required>
				</div>
				<div class="field-row">
					<div class="field">
						<label for="inq-phone"><?php esc_html_e( 'Phone', 'synthfix' ); ?> <span class="optional"><?php esc_html_e( '(optional)', 'synthfix' ); ?></span></label>
						<input id="inq-phone" name="phone" type="tel" autocomplete="tel">
					</div>
					<div class="field">
						<label for="inq-ref"><?php esc_html_e( 'Reference number', 'synthfix' ); ?> <span class="optional"><?php esc_html_e( '(optional)', 'synthfix' ); ?></span></label>
						<input id="inq-ref" name="reference" type="text">
					</div>
				</div>
				<div class="field">
					<label for="inq-msg"><?php esc_html_e( 'Message', 'synthfix' ); ?></label>
					<textarea id="inq-msg" name="message" rows="5"></textarea>
				</div>

				<?php
				sf_attach_field(
					'inq-att',
					'parts',
					__( 'Attachments', 'synthfix' ),
					__( 'Photos of the device or the fault help. JPG, PNG or PDF, up to 10 MB each, 10 files max.', 'synthfix' )
				);
				?>

				<label class="check">
					<input type="checkbox" name="privacy" value="1" required>
					<span><?php echo wp_kses_post( sf_privacy_link() ); ?></span>
				</label>
				<p class="field__error js-inquiry-error" role="alert" hidden></p>
				<button class="btn btn--block" type="submit"><?php sf_the_icon( 'send' ); ?><?php esc_html_e( 'Send inquiry', 'synthfix' ); ?></button>
			</form>
		</div>

		<div class="inquiry-success js-inquiry-success" hidden tabindex="-1">
			<?php sf_the_icon( 'circle-check' ); ?>
			<h3><?php esc_html_e( 'Thank you, your inquiry has been sent.', 'synthfix' ); ?></h3>
			<p><?php esc_html_e( 'We will get back to you at the email address you gave us.', 'synthfix' ); ?></p>
			<a class="btn btn--ghost js-inquiry-more" href="<?php echo esc_url( $sf_more ); ?>"><?php esc_html_e( 'Continue browsing', 'synthfix' ); ?></a>
		</div>
	</section>
</div>
