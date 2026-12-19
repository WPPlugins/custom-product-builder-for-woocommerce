<?php
/**
 * AJAX: print-ready PDF export from canvas image.
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_cpbpwc_generate_print_pdf', 'cpbpwc_generate_print_pdf_handler' );
add_action( 'wp_ajax_nopriv_cpbpwc_generate_print_pdf', 'cpbpwc_generate_print_pdf_handler' );

/**
 * AJAX: build print-ready PDF from canvas image at exact physical size.
 */
function cpbpwc_generate_print_pdf_handler() {
	$nonce_ok = check_ajax_referer( 'cpbpwc-security', 'security', false );
	if ( false === $nonce_ok ) {
		wp_send_json_error(
			array(
				'message' => __( 'Security check failed. Please refresh the page and try again.', 'cpbpwc' ),
			)
		);
	}

	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	if ( $product_id && function_exists( 'cpbpwc_is_enabled' ) && ! cpbpwc_is_enabled( $product_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Product builder is not enabled for this product.', 'cpbpwc' ) ) );
	}

	$config = cpbpwc_get_print_export_config( $product_id );
	if ( empty( $config['enabled'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Print-ready export is not enabled for this product.', 'cpbpwc' ) ) );
	}

	$image_data = isset( $_POST['image'] ) ? wp_unslash( $_POST['image'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( ! is_string( $image_data ) || '' === $image_data ) {
		wp_send_json_error( array( 'message' => __( 'Missing design image.', 'cpbpwc' ) ) );
	}

	// Prefer stored product/toolkit config; ignore client overrides that exceed configured size.
	$config_w  = (float) $config['width_mm'];
	$config_h  = (float) $config['height_mm'];
	$width_mm  = isset( $_POST['width_mm'] ) ? (float) wp_unslash( $_POST['width_mm'] ) : $config_w;
	$height_mm = isset( $_POST['height_mm'] ) ? (float) wp_unslash( $_POST['height_mm'] ) : $config_h;
	$width_mm  = max( 1, min( $config_w > 0 ? $config_w : 500, min( 500, $width_mm ) ) );
	$height_mm = max( 1, min( $config_h > 0 ? $config_h : 500, min( 500, $height_mm ) ) );

	$jpeg = cpbpwc_image_data_to_jpeg_binary( $image_data );
	if ( ! $jpeg ) {
		wp_send_json_error( array( 'message' => __( 'Could not process the design image for PDF.', 'cpbpwc' ) ) );
	}

	$pdf = cpbpwc_build_print_pdf_from_jpeg( $jpeg, $width_mm, $height_mm );
	if ( ! $pdf ) {
		wp_send_json_error( array( 'message' => __( 'Could not generate the print PDF.', 'cpbpwc' ) ) );
	}

	wp_send_json_success(
		array(
			'pdf'       => 'data:application/pdf;base64,' . base64_encode( $pdf ),
			'width_mm'  => $width_mm,
			'height_mm' => $height_mm,
			'filename'  => 'print-design.pdf',
		)
	);
}
