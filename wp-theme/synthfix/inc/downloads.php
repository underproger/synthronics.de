<?php
/**
 * PDF repair reports with one-time codes.
 *
 * The PDF field of a repair uploads into uploads/sf-private/reports (closed for direct access).
 * A customer enters a code on the repair page; a valid unused code is marked as used and
 * the browser gets a short-lived download link (15 minutes, works once).
 */

defined( 'ABSPATH' ) || exit;

/** Uploads through the "PDF file" field of a repair go to the private folder. */
add_filter( 'acf/upload_prefilter/name=report_file', function ( $errors ) {
	add_filter( 'upload_dir', 'sf_reports_upload_dir' );
	return $errors;
} );

/** Upload folder for reports. */
function sf_reports_upload_dir( $dirs ) {
	$dir           = sf_private_dir( 'reports', $dirs['basedir'] );
	$dirs['path']  = $dir;
	$dirs['url']   = trailingslashit( $dirs['baseurl'] ) . 'sf-private/reports';
	$dirs['subdir'] = '/sf-private/reports';
	return $dirs;
}

add_action( 'wp_ajax_sf_code', 'sf_handle_code' );
add_action( 'wp_ajax_nopriv_sf_code', 'sf_handle_code' );

/** Check a one-time code. */
function sf_handle_code() {
	$repair = (int) ( $_POST['repair'] ?? 0 );
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sf_nonce'] ?? '' ) ), 'sf_code_' . $repair ) ) {
		wp_send_json_error( array( 'message' => __( 'The page has expired. Please reload it and try again.', 'synthfix' ) ), 403 );
	}
	// at most 10 attempts per address in 10 minutes
	$ip       = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$key      = 'sf_code_tries_' . md5( $ip );
	$attempts = (int) get_transient( $key );
	if ( $attempts >= 10 ) {
		wp_send_json_error( array( 'message' => __( 'Too many attempts. Please try again in a few minutes.', 'synthfix' ) ), 429 );
	}
	set_transient( $key, $attempts + 1, 10 * MINUTE_IN_SECONDS );

	$code = strtoupper( trim( sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) ) ) );
	$file = (int) get_post_meta( $repair, 'report_file', true );
	if ( 'sf_repair' !== get_post_type( $repair ) || ! $file || '' === $code ) {
		wp_send_json_error( array( 'message' => __( 'This code is not valid.', 'synthfix' ) ), 422 );
	}
	$rows = (int) get_post_meta( $repair, 'codes', true );
	for ( $i = 0; $i < $rows; $i++ ) {
		$stored = strtoupper( trim( (string) get_post_meta( $repair, "codes_{$i}_code", true ) ) );
		if ( $stored !== $code ) {
			continue;
		}
		if ( get_post_meta( $repair, "codes_{$i}_used_at", true ) ) {
			wp_send_json_error( array( 'message' => __( 'This code has already been used.', 'synthfix' ) ), 422 );
		}
		update_post_meta( $repair, "codes_{$i}_used_at", wp_date( 'Y-m-d H:i' ) );
		update_post_meta( $repair, "_codes_{$i}_used_at", 'field_sf_repair_codes_used_at' );
		$token = wp_generate_password( 32, false );
		set_transient( 'sf_dl_' . $token, $file, 15 * MINUTE_IN_SECONDS );
		delete_transient( $key );
		wp_send_json_success(
			array(
				'message'  => __( 'Thank you. Your download starts now.', 'synthfix' ),
				'redirect' => add_query_arg( array( 'action' => 'sf_download', 't' => $token ), admin_url( 'admin-ajax.php' ) ),
			)
		);
	}
	wp_send_json_error( array( 'message' => __( 'This code is not valid.', 'synthfix' ) ), 422 );
}

add_action( 'wp_ajax_sf_download', 'sf_handle_download' );
add_action( 'wp_ajax_nopriv_sf_download', 'sf_handle_download' );

/** Send the PDF for a download link (once). */
function sf_handle_download() {
	$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $_GET['t'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the token is the check
	$file  = $token ? (int) get_transient( 'sf_dl_' . $token ) : 0;
	$path  = $file ? get_attached_file( $file ) : '';
	if ( ! $path || ! is_readable( $path ) ) {
		wp_die( esc_html__( 'The download link has expired. Please contact us.', 'synthfix' ), '', 410 );
	}
	delete_transient( 'sf_dl_' . $token );
	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Disposition: attachment; filename="' . basename( $path ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	exit;
}

/** Admin: button that adds a random code to the list. */
add_action( 'acf/input/admin_footer', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'sf_repair' !== $screen->post_type ) {
		return;
	}
	?>
	<script>
	(function () {
		if (!window.acf) return;
		acf.addAction('ready_field/key=field_sf_repair_codes', function (field) {
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'button';
			btn.textContent = <?php echo wp_json_encode( __( 'Generate a code', 'synthfix' ) ); ?>;
			btn.style.marginTop = '8px';
			btn.addEventListener('click', function () {
				var abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789', code = '';
				var rnd = new Uint32Array(10);
				crypto.getRandomValues(rnd);
				rnd.forEach(function (n) { code += abc[n % abc.length]; });
				field.add();
				var rows = field.$rows();
				var last = rows.last();
				last.find('[data-name="code"] input').val(code.slice(0, 5) + '-' + code.slice(5));
			});
			field.$el.append(btn);
		});
	})();
	</script>
	<?php
} );
