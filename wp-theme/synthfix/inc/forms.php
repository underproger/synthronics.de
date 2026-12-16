<?php
/**
 * Forms: parts inquiry (inquiry list), "Send your inquiry" (repair), contact.
 * Sent with fetch() to admin-ajax.php (action sf_form). Every inquiry is saved
 * as an "Inquiry" entry in the admin and emailed with the attachments.
 */

defined( 'ABSPATH' ) || exit;

/** Rules for attachments per form. */
function sf_attach_rules( $profile ) {
	$rules = array(
		// "Send your inquiry": JPEG only, up to 1 MB per file, 10 files (client's rule)
		'repair' => array( 'mimes' => array( 'jpg|jpeg' => 'image/jpeg' ), 'label' => 'JPEG', 'mb' => 1, 'max' => 10 ),
		'parts'  => array( 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf' ), 'label' => 'JPG, PNG, PDF', 'mb' => 10, 'max' => 10 ),
	);
	return $rules[ $profile ] ?? $rules['parts'];
}

/** Hidden fields of every form: action, form type, nonce, honeypot. */
function sf_form_hidden( $form ) {
	echo '<input type="hidden" name="action" value="sf_form">';
	echo '<input type="hidden" name="sf_form" value="' . esc_attr( $form ) . '">';
	wp_nonce_field( 'sf_form_' . $form, 'sf_nonce', false );
	echo '<div class="visually-hidden" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
}

/** Drag-and-drop attachment field. */
function sf_attach_field( $id, $profile, $label, $hint ) {
	$r      = sf_attach_rules( $profile );
	$types  = implode( ',', array_values( $r['mimes'] ) );
	$accept = array();
	foreach ( $r['mimes'] as $ext => $mime ) {
		foreach ( explode( '|', $ext ) as $e ) {
			$accept[] = '.' . $e;
		}
		$accept[] = $mime;
	}
	?>
	<div class="field js-attach" data-types="<?php echo esc_attr( $types ); ?>" data-type-label="<?php echo esc_attr( $r['label'] ); ?>" data-max-mb="<?php echo (int) $r['mb']; ?>" data-max-files="<?php echo (int) $r['max']; ?>">
		<span class="field__label" id="<?php echo esc_attr( $id ); ?>-label"><?php echo esc_html( $label ); ?> <span class="optional"><?php esc_html_e( '(optional)', 'synthfix' ); ?></span></span>
		<label class="dropzone js-dropzone">
			<input class="visually-hidden" type="file" name="attachments[]" multiple accept="<?php echo esc_attr( implode( ',', array_unique( $accept ) ) ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-label" aria-describedby="<?php echo esc_attr( $id ); ?>-hint">
			<?php sf_the_icon( 'upload' ); ?>
			<span><?php echo wp_kses( __( '<strong>Click to upload</strong> or drag and drop', 'synthfix' ), array( 'strong' => array() ) ); ?></span>
		</label>
		<p class="field__hint" id="<?php echo esc_attr( $id ); ?>-hint"><?php echo esc_html( $hint ); ?></p>
		<ul class="file-list js-file-list"></ul>
		<p class="field__error js-file-error" role="alert" hidden></p>
	</div>
	<?php
}

/** Fields of each form: name => [label, required, type]. */
function sf_form_fields( $form ) {
	$fields = array(
		'parts'   => array(
			'name'      => array( __( 'Name', 'synthfix' ), true, 'text' ),
			'company'   => array( __( 'Company', 'synthfix' ), false, 'text' ),
			'email'     => array( __( 'Email', 'synthfix' ), true, 'email' ),
			'phone'     => array( __( 'Phone', 'synthfix' ), false, 'text' ),
			'reference' => array( __( 'Reference number', 'synthfix' ), false, 'text' ),
			'message'   => array( __( 'Message', 'synthfix' ), false, 'textarea' ),
		),
		'repair'  => array(
			'manufacturer'     => array( __( 'Manufacturer', 'synthfix' ), true, 'text' ),
			'model'            => array( __( 'Model', 'synthfix' ), true, 'text' ),
			'serialnumber'     => array( __( 'Serial number', 'synthfix' ), true, 'text' ),
			'errordescription' => array( __( 'Fault description', 'synthfix' ), true, 'textarea' ),
			'firstname'        => array( __( 'First name', 'synthfix' ), true, 'text' ),
			'lastname'         => array( __( 'Last name', 'synthfix' ), true, 'text' ),
			'email'            => array( __( 'Email', 'synthfix' ), true, 'email' ),
			'phone'            => array( __( 'Phone (incl. country prefix)', 'synthfix' ), true, 'phone' ),
			'zipcity'          => array( __( 'Postcode and city', 'synthfix' ), true, 'text' ),
		),
		'contact' => array(
			'name'    => array( __( 'Name', 'synthfix' ), true, 'text' ),
			'email'   => array( __( 'Email', 'synthfix' ), true, 'email' ),
			'phone'   => array( __( 'Phone', 'synthfix' ), false, 'text' ),
			'message' => array( __( 'Message', 'synthfix' ), true, 'textarea' ),
		),
	);
	return $fields[ $form ] ?? array();
}

add_action( 'wp_ajax_sf_form', 'sf_handle_form' );
add_action( 'wp_ajax_nopriv_sf_form', 'sf_handle_form' );

/** Check, save and email a form. */
function sf_handle_form() {
	$form = sanitize_key( wp_unslash( $_POST['sf_form'] ?? '' ) );
	if ( ! in_array( $form, array( 'parts', 'repair', 'contact' ), true ) ) {
		wp_send_json_error( array( 'message' => __( 'Unknown form.', 'synthfix' ) ), 400 );
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sf_nonce'] ?? '' ) ), 'sf_form_' . $form ) ) {
		wp_send_json_error( array( 'message' => __( 'The page has expired. Please reload it and send the form again.', 'synthfix' ) ), 403 );
	}
	// bots fill the hidden field; answer as if all went well
	if ( ! empty( $_POST['website'] ) ) {
		wp_send_json_success( array( 'message' => __( 'Thank you!', 'synthfix' ) ) );
	}

	$values = array();
	$errors = array();
	foreach ( sf_form_fields( $form ) as $name => list( $label, $required, $type ) ) {
		$raw = wp_unslash( $_POST[ $name ] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised below
		$v   = 'textarea' === $type ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		if ( 'email' === $type && $v && ! is_email( $v ) ) {
			$errors[] = $label;
		} elseif ( 'phone' === $type && $v && ! preg_match( '/^(\+|00)[0-9][0-9 ()\/\-]{5,}$/', $v ) ) {
			$errors[] = $label;
		} elseif ( $required && '' === $v ) {
			$errors[] = $label;
		}
		$values[ $name ] = $v;
	}
	if ( empty( $_POST['privacy'] ) ) {
		$errors[] = __( 'Privacy policy', 'synthfix' );
	}
	if ( $errors ) {
		/* translators: %s: list of fields */
		wp_send_json_error( array( 'message' => sprintf( __( 'Please check: %s.', 'synthfix' ), implode( ', ', $errors ) ) ), 422 );
	}

	$items = array();
	if ( 'parts' === $form && ! empty( $_POST['items'] ) ) {
		$decoded = json_decode( wp_unslash( $_POST['items'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is sanitised below
		foreach ( is_array( $decoded ) ? array_slice( $decoded, 0, 100 ) : array() as $it ) {
			$items[] = array(
				'title' => sanitize_text_field( $it['title'] ?? '' ),
				'sku'   => sanitize_text_field( $it['sku'] ?? '' ),
				'qty'   => max( 1, (int) ( $it['qty'] ?? 1 ) ),
				'url'   => esc_url_raw( $it['url'] ?? '' ),
			);
		}
	}

	$files = sf_take_uploads( 'contact' === $form ? null : ( 'repair' === $form ? 'repair' : 'parts' ) );
	if ( is_wp_error( $files ) ) {
		wp_send_json_error( array( 'message' => $files->get_error_message() ), 422 );
	}

	$who   = $values['name'] ?? trim( ( $values['firstname'] ?? '' ) . ' ' . ( $values['lastname'] ?? '' ) );
	$title = sprintf( '%s – %s', sf_form_label( $form ), $who );
	$id    = wp_insert_post(
		array(
			'post_type'   => 'sf_inquiry',
			'post_status' => 'private',
			'post_title'  => $title,
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_sf_form', $form );
		update_post_meta( $id, '_sf_fields', $values );
		update_post_meta( $id, '_sf_items', $items );
		update_post_meta( $id, '_sf_files', $files );
		update_post_meta( $id, '_sf_page', esc_url_raw( wp_get_referer() ) );
	}

	// email
	$lines = array();
	foreach ( sf_form_fields( $form ) as $name => list( $label ) ) {
		if ( '' !== $values[ $name ] ) {
			$lines[] = $label . ': ' . $values[ $name ];
		}
	}
	if ( $items ) {
		$lines[] = '';
		$lines[] = __( 'Inquiry list', 'synthfix' ) . ':';
		foreach ( $items as $it ) {
			$lines[] = sprintf( '%d × %s (%s) %s', $it['qty'], $it['title'], $it['sku'], $it['url'] );
		}
	}
	$lines[] = '';
	$lines[] = __( 'In the admin:', 'synthfix' ) . ' ' . admin_url( 'post.php?post=' . (int) $id . '&action=edit' );
	$to      = sf_field( 'inquiry_email', 'option', get_option( 'admin_email' ) );
	$headers = array();
	if ( ! empty( $values['email'] ) ) {
		$headers[] = 'Reply-To: ' . ( $who ? $who . ' ' : '' ) . '<' . $values['email'] . '>';
	}
	wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] ' . $title, implode( "\n", $lines ), $headers, $files );

	$message = 'repair' === $form ? sf_field( 'success_message', sf_page_id( 'repair-inquiry' ), '' ) : '';
	wp_send_json_success( array( 'message' => $message ? $message : __( 'Thank you! Your message has been sent. We will get back to you.', 'synthfix' ) ) );
}

/**
 * Check uploaded attachments and move them to wp-content/uploads/sf-private/inquiries/.
 *
 * @param string|null $profile Rules (sf_attach_rules) or null when the form has no attachments.
 * @return string[]|WP_Error Paths of the saved files.
 */
function sf_take_uploads( $profile ) {
	if ( ! $profile || empty( $_FILES['attachments']['name'] ) || ! is_array( $_FILES['attachments']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in sf_handle_form
		return array();
	}
	$r     = sf_attach_rules( $profile );
	$f     = $_FILES['attachments']; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$names = array_filter( $f['name'] );
	if ( count( $names ) > $r['max'] ) {
		/* translators: %d: number of files */
		return new WP_Error( 'sf_files', sprintf( __( 'Please send at most %d files.', 'synthfix' ), $r['max'] ) );
	}
	$dir = sf_private_dir( 'inquiries/' . gmdate( 'Y/m' ) );
	$out = array();
	foreach ( $f['name'] as $i => $name ) {
		if ( '' === $name ) {
			continue;
		}
		if ( UPLOAD_ERR_OK !== $f['error'][ $i ] || ! is_uploaded_file( $f['tmp_name'][ $i ] ) ) {
			/* translators: %s: file name */
			return new WP_Error( 'sf_files', sprintf( __( '%s could not be uploaded.', 'synthfix' ), $name ) );
		}
		if ( $f['size'][ $i ] > $r['mb'] * MB_IN_BYTES ) {
			/* translators: 1: file name, 2: size in MB */
			return new WP_Error( 'sf_files', sprintf( __( '%1$s is larger than %2$d MB.', 'synthfix' ), $name, $r['mb'] ) );
		}
		$check = wp_check_filetype_and_ext( $f['tmp_name'][ $i ], $name, $r['mimes'] );
		if ( ! $check['type'] ) {
			/* translators: 1: file name, 2: allowed types */
			return new WP_Error( 'sf_files', sprintf( __( '%1$s: only %2$s files are accepted.', 'synthfix' ), $name, $r['label'] ) );
		}
		$target = $dir . '/' . wp_unique_filename( $dir, wp_generate_password( 8, false ) . '-' . sanitize_file_name( $name ) );
		if ( ! move_uploaded_file( $f['tmp_name'][ $i ], $target ) ) {
			/* translators: %s: file name */
			return new WP_Error( 'sf_files', sprintf( __( '%s could not be saved.', 'synthfix' ), $name ) );
		}
		$out[] = $target;
	}
	return $out;
}

/**
 * Folder under uploads/sf-private that is closed for direct access (Apache; for nginx see README).
 *
 * @param string      $sub     Subfolder.
 * @param string|null $basedir Uploads folder; pass it from inside an upload_dir filter, where wp_upload_dir() would call the filter again.
 */
function sf_private_dir( $sub = '', $basedir = null ) {
	$base = trailingslashit( $basedir ?? wp_upload_dir()['basedir'] ) . 'sf-private';
	if ( ! is_dir( $base ) ) {
		wp_mkdir_p( $base );
	}
	if ( ! file_exists( $base . '/.htaccess' ) ) {
		file_put_contents( $base . '/.htaccess', "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $base . '/index.php', "<?php\n// Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
	$dir = $sub ? $base . '/' . trim( $sub, '/' ) : $base;
	wp_mkdir_p( $dir );
	return $dir;
}

/* ------------------------------------------------------------------ admin view of an inquiry */
add_action( 'add_meta_boxes_sf_inquiry', function () {
	add_meta_box( 'sf_inquiry', __( 'Inquiry', 'synthfix' ), 'sf_inquiry_box', 'sf_inquiry', 'normal', 'high' );
	remove_meta_box( 'submitdiv', 'sf_inquiry', 'side' );
} );

/** Content of the inquiry box in the admin. */
function sf_inquiry_box( $post ) {
	$form   = get_post_meta( $post->ID, '_sf_form', true );
	$values = (array) get_post_meta( $post->ID, '_sf_fields', true );
	$items  = (array) get_post_meta( $post->ID, '_sf_items', true );
	$files  = (array) get_post_meta( $post->ID, '_sf_files', true );
	echo '<table class="widefat striped"><tbody>';
	echo '<tr><th>' . esc_html__( 'Form', 'synthfix' ) . '</th><td>' . esc_html( sf_form_label( $form ) ) . '</td></tr>';
	echo '<tr><th>' . esc_html__( 'Sent', 'synthfix' ) . '</th><td>' . esc_html( get_the_date( 'Y-m-d H:i', $post ) ) . '</td></tr>';
	foreach ( sf_form_fields( $form ) as $name => list( $label ) ) {
		if ( '' !== ( $values[ $name ] ?? '' ) ) {
			echo '<tr><th>' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( $values[ $name ] ) ) . '</td></tr>';
		}
	}
	echo '</tbody></table>';
	if ( $items ) {
		echo '<h3>' . esc_html__( 'Inquiry list', 'synthfix' ) . '</h3><ul>';
		foreach ( $items as $it ) {
			printf( '<li>%d × <a href="%s" target="_blank">%s</a> (%s)</li>', (int) $it['qty'], esc_url( $it['url'] ), esc_html( $it['title'] ), esc_html( $it['sku'] ) );
		}
		echo '</ul>';
	}
	if ( $files ) {
		echo '<h3>' . esc_html__( 'Attachments', 'synthfix' ) . '</h3><ul>';
		foreach ( $files as $i => $path ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=sf_inquiry_file&post=' . $post->ID . '&file=' . $i ), 'sf_inquiry_file_' . $post->ID );
			echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( basename( $path ) ) . '</a></li>';
		}
		echo '</ul>';
	}
}

/** Attachments of inquiries are opened through the admin only. */
add_action( 'admin_post_sf_inquiry_file', function () {
	$post = (int) ( $_GET['post'] ?? 0 );
	check_admin_referer( 'sf_inquiry_file_' . $post );
	if ( ! current_user_can( 'edit_post', $post ) ) {
		wp_die( esc_html__( 'Not allowed.', 'synthfix' ), 403 );
	}
	$files = (array) get_post_meta( $post, '_sf_files', true );
	$path  = $files[ (int) ( $_GET['file'] ?? -1 ) ] ?? '';
	if ( ! $path || ! is_readable( $path ) || ! str_starts_with( realpath( $path ), realpath( sf_private_dir() ) ) ) {
		wp_die( esc_html__( 'File not found.', 'synthfix' ), 404 );
	}
	nocache_headers();
	header( 'Content-Type: ' . ( wp_check_filetype( $path )['type'] ?: 'application/octet-stream' ) );
	header( 'Content-Disposition: inline; filename="' . basename( $path ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	exit;
} );

/** Delete the files together with the inquiry. */
add_action( 'before_delete_post', function ( $id ) {
	if ( 'sf_inquiry' !== get_post_type( $id ) ) {
		return;
	}
	foreach ( (array) get_post_meta( $id, '_sf_files', true ) as $path ) {
		if ( $path && is_file( $path ) ) {
			wp_delete_file( $path );
		}
	}
} );
