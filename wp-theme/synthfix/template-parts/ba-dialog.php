<?php
/**
 * Dialog that shows one before/after comparison large. Printed once per page.
 */

defined( 'ABSPATH' ) || exit;
if ( defined( 'SF_BA_DIALOG_DONE' ) ) {
	return;
}
define( 'SF_BA_DIALOG_DONE', true );
$sf_pixel = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';
?>
<dialog class="ba-dialog js-ba-dialog" aria-label="<?php esc_attr_e( 'Before and after', 'synthfix' ); ?>">
	<button class="icon-btn ba-dialog__close js-ba-close" type="button" aria-label="<?php esc_attr_e( 'Close', 'synthfix' ); ?>"><?php sf_the_icon( 'x' ); ?></button>
	<figure class="ba js-ba" style="--pos: 50%; --r: 1.3333">
		<div class="ba__frame">
			<img class="ba__img js-ba-after" src="<?php echo esc_attr( $sf_pixel ); ?>" alt="" width="1200" height="900">
			<div class="ba__before"><img class="ba__img js-ba-before" src="<?php echo esc_attr( $sf_pixel ); ?>" alt="" width="1200" height="900"></div>
			<span class="ba__label ba__label--before" aria-hidden="true"><?php esc_html_e( 'Before', 'synthfix' ); ?></span>
			<span class="ba__label ba__label--after" aria-hidden="true"><?php esc_html_e( 'After', 'synthfix' ); ?></span>
			<span class="ba__handle" aria-hidden="true"><span class="ba__knob"><?php sf_the_icon( 'chevrons-left-right' ); ?></span></span>
			<input class="ba__range" type="range" min="0" max="100" step="1" value="50" aria-label="<?php esc_attr_e( 'Move the divider', 'synthfix' ); ?>">
		</div>
		<figcaption class="ba__caption js-ba-caption"></figcaption>
	</figure>
</dialog>
