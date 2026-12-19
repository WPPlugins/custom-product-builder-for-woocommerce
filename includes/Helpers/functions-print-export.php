<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Toolkit "Order Design Export" addon settings.
 *
 * @return array<string, mixed>
 */
if ( ! function_exists( 'cpbpwc_get_order_design_export_toolkit_settings' ) ) :
	function cpbpwc_get_order_design_export_toolkit_settings() {
		if ( class_exists( \CustomProductBuilderProWC\Toolkit_Api::class ) ) {
			$t = \CustomProductBuilderProWC\Toolkit_Api::get_addon_settings( 'order-design-export' );
			return is_array( $t ) ? $t : array();
		}
		return array();
	}
endif;

/**
 * Whether Design Download print options should come from toolkit (Global mode).
 *
 * @param int $product_id Product ID.
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_print_export_uses_global_settings' ) ) :
	function cpbpwc_print_export_uses_global_settings( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$settings   = cpbpwc_get_settings( $product_id );
		if ( ! is_array( $settings ) ) {
			return true;
		}
		if ( class_exists( \CustomProductBuilderProWC\Builder_Features::class ) ) {
			$mode = \CustomProductBuilderProWC\Builder_Features::get_product_visibility_mode( 'download_image', $settings );
			return \CustomProductBuilderProWC\Builder_Features::VISIBILITY_GLOBAL === $mode;
		}
		return true;
	}
endif;

/**
 * Read a print-export setting: Global → toolkit; Individual → product then toolkit fallback.
 *
 * @param string               $key         Setting key (e.g. print_export).
 * @param array<string, mixed> $settings    Product settings.
 * @param array<string, mixed> $t_settings  Toolkit addon settings.
 * @param bool                 $use_global  Use toolkit first.
 * @param mixed                $default     Default when unset.
 * @return mixed
 */
if ( ! function_exists( 'cpbpwc_resolve_print_export_setting' ) ) :
	function cpbpwc_resolve_print_export_setting( $key, $settings, $t_settings, $use_global, $default = null ) {
		// Free tier: print-ready export is Pro-only.
		if ( function_exists( 'cpbpwc_pro_settings_locked' ) && cpbpwc_pro_settings_locked() ) {
			return $default;
		}
		$settings   = is_array( $settings ) ? $settings : array();
		$t_settings = is_array( $t_settings ) ? $t_settings : array();

		if ( $use_global ) {
			if ( array_key_exists( $key, $t_settings ) ) {
				return $t_settings[ $key ];
			}
			return $default;
		}

		if ( array_key_exists( $key, $settings ) ) {
			return $settings[ $key ];
		}
		if ( array_key_exists( $key, $t_settings ) ) {
			return $t_settings[ $key ];
		}
		return $default;
	}
endif;

if ( ! function_exists( 'cpbpwc_is_print_export_enabled' ) ) :
	function cpbpwc_is_print_export_enabled( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$settings   = cpbpwc_get_settings( $product_id );
		$t_settings = cpbpwc_get_order_design_export_toolkit_settings();
		$use_global = cpbpwc_print_export_uses_global_settings( $product_id );
		$value      = cpbpwc_resolve_print_export_setting( 'print_export', $settings, $t_settings, $use_global, '0' );

		return function_exists( 'cpbpwc_flag_is_on' ) ? cpbpwc_flag_is_on( $value ) : ( '1' === (string) $value );
	}
endif;

/**
 * Localized print-export config for the builder frontend.
 *
 * @param int $product_id Product ID.
 * @return array<string, mixed>
 */
if ( ! function_exists( 'cpbpwc_get_print_export_config' ) ) :
	function cpbpwc_get_print_export_config( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$settings   = cpbpwc_get_settings( $product_id );
		$t_settings = cpbpwc_get_order_design_export_toolkit_settings();
		$use_global = cpbpwc_print_export_uses_global_settings( $product_id );
		$enabled    = cpbpwc_is_print_export_enabled( $product_id );

		$unit_raw = cpbpwc_resolve_print_export_setting( 'print_unit', $settings, $t_settings, $use_global, 'mm' );
		$unit     = ( 'in' === $unit_raw ) ? 'in' : 'mm';

		$width  = (float) cpbpwc_resolve_print_export_setting( 'print_width', $settings, $t_settings, $use_global, 50 );
		$height = (float) cpbpwc_resolve_print_export_setting( 'print_height', $settings, $t_settings, $use_global, 50 );
		$dpi    = absint( cpbpwc_resolve_print_export_setting( 'print_dpi', $settings, $t_settings, $use_global, 300 ) );
		$pdf    = (string) '1' === (string) cpbpwc_resolve_print_export_setting( 'print_pdf', $settings, $t_settings, $use_global, '0' );
		$without_mockup = (string) '1' === (string) cpbpwc_resolve_print_export_setting( 'print_without_mockup', $settings, $t_settings, $use_global, '0' );
		$transparent    = (string) '1' === (string) cpbpwc_resolve_print_export_setting( 'print_transparent', $settings, $t_settings, $use_global, '0' );

		$width  = max( 1, min( 500, $width ) );
		$height = max( 1, min( 500, $height ) );
		$dpi    = max( 72, min( 600, $dpi ? $dpi : 300 ) );

		$width_mm  = ( 'in' === $unit ) ? ( $width * 25.4 ) : $width;
		$height_mm = ( 'in' === $unit ) ? ( $height * 25.4 ) : $height;
		$px_w      = (int) max( 1, round( ( $width_mm / 25.4 ) * $dpi ) );
		$px_h      = (int) max( 1, round( ( $height_mm / 25.4 ) * $dpi ) );

		// Guard against huge canvases (memory / browser limits).
		$max_edge = 5000;
		if ( $px_w > $max_edge || $px_h > $max_edge ) {
			$scale = min( $max_edge / $px_w, $max_edge / $px_h );
			$px_w  = (int) max( 1, floor( $px_w * $scale ) );
			$px_h  = (int) max( 1, floor( $px_h * $scale ) );
		}

		return array(
			'enabled'        => $enabled ? 1 : 0,
			'unit'           => $unit,
			'width'          => $width,
			'height'         => $height,
			'width_mm'       => round( $width_mm, 4 ),
			'height_mm'      => round( $height_mm, 4 ),
			'dpi'            => $dpi,
			'pdf'            => $pdf ? 1 : 0,
			'without_mockup' => $without_mockup ? 1 : 0,
			'transparent'    => $transparent ? 1 : 0,
			'px_width'       => $px_w,
			'px_height'      => $px_h,
		);
	}
endif;

/**
 * Build a single-page PDF containing one JPEG at exact physical page size.
 *
 * @param string $jpeg_binary JPEG bytes.
 * @param float  $width_mm    Page width in millimeters.
 * @param float  $height_mm   Page height in millimeters.
 * @return string|false PDF binary or false on failure.
 */
if ( ! function_exists( 'cpbpwc_build_print_pdf_from_jpeg' ) ) :
	function cpbpwc_build_print_pdf_from_jpeg( $jpeg_binary, $width_mm, $height_mm ) {
		if ( ! is_string( $jpeg_binary ) || '' === $jpeg_binary ) {
			return false;
		}

		$width_mm  = max( 1, (float) $width_mm );
		$height_mm = max( 1, (float) $height_mm );
		$w_pt      = $width_mm / 25.4 * 72;
		$h_pt      = $height_mm / 25.4 * 72;

		$img_len = strlen( $jpeg_binary );
		$objects = array();

		$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
		$objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
		$objects[3] = sprintf(
			'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.4F %.4F] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>',
			$w_pt,
			$h_pt
		);
		$objects[4] = sprintf(
			"<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
			(int) max( 1, (int) round( ( $width_mm / 25.4 ) * 300 ) ), // placeholder; real dims set below
			(int) max( 1, (int) round( ( $height_mm / 25.4 ) * 300 ) ),
			$img_len,
			$jpeg_binary
		);

		// Prefer real JPEG pixel dimensions when available.
		$img_w = 0;
		$img_h = 0;
		if ( function_exists( 'getimagesizefromstring' ) ) {
			$info = @getimagesizefromstring( $jpeg_binary ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( is_array( $info ) ) {
				$img_w = isset( $info[0] ) ? absint( $info[0] ) : 0;
				$img_h = isset( $info[1] ) ? absint( $info[1] ) : 0;
			}
		}
		if ( $img_w < 1 || $img_h < 1 ) {
			$img_w = max( 1, (int) round( ( $width_mm / 25.4 ) * 300 ) );
			$img_h = max( 1, (int) round( ( $height_mm / 25.4 ) * 300 ) );
		}

		$objects[4] = sprintf(
			"<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
			$img_w,
			$img_h,
			$img_len,
			$jpeg_binary
		);

		$content_stream = sprintf( 'q %.4F 0 0 %.4F 0 0 cm /Im0 Do Q', $w_pt, $h_pt );
		$objects[5]     = sprintf(
			"<< /Length %d >>\nstream\n%s\nendstream",
			strlen( $content_stream ),
			$content_stream
		);

		$pdf    = "%PDF-1.4\n";
		$offsets = array( 0 );

		for ( $i = 1; $i <= 5; $i++ ) {
			$offsets[ $i ] = strlen( $pdf );
			$pdf          .= $i . " 0 obj\n" . $objects[ $i ] . "\nendobj\n";
		}

		$xref_pos = strlen( $pdf );
		$pdf     .= "xref\n0 6\n";
		$pdf     .= "0000000000 65535 f \n";
		for ( $i = 1; $i <= 5; $i++ ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offsets[ $i ] );
		}
		$pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\n";
		$pdf .= "startxref\n" . $xref_pos . "\n%%EOF";

		return $pdf;
	}
endif;

/**
 * Convert a PNG/JPEG data-URI (or raw base64) into JPEG binary.
 *
 * @param string $image_data Data URI or base64 image.
 * @return string|false
 */
if ( ! function_exists( 'cpbpwc_image_data_to_jpeg_binary' ) ) :
	function cpbpwc_image_data_to_jpeg_binary( $image_data ) {
		if ( ! is_string( $image_data ) || '' === $image_data ) {
			return false;
		}

		if ( preg_match( '/^data:image\/(\w+);base64,/', $image_data, $m ) ) {
			$image_data = substr( $image_data, strpos( $image_data, ',' ) + 1 );
		}

		$binary = base64_decode( $image_data, true );
		if ( false === $binary ) {
			return false;
		}

		// Already JPEG?
		if ( function_exists( 'getimagesizefromstring' ) ) {
			$info = @getimagesizefromstring( $binary ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( is_array( $info ) && isset( $info['mime'] ) && 'image/jpeg' === $info['mime'] ) {
				return $binary;
			}
		}

		if ( ! function_exists( 'imagecreatefromstring' ) || ! function_exists( 'imagejpeg' ) ) {
			return false;
		}

		$img = @imagecreatefromstring( $binary ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $img ) {
			return false;
		}

		if ( function_exists( 'imagepalettetotruecolor' ) ) {
			imagepalettetotruecolor( $img );
		}
		if ( function_exists( 'imagealphablending' ) ) {
			imagealphablending( $img, true );
		}
		if ( function_exists( 'imagesavealpha' ) ) {
			imagesavealpha( $img, false );
		}

		// Flatten transparency onto white for print.
		$w = imagesx( $img );
		$h = imagesy( $img );
		$flat = imagecreatetruecolor( $w, $h );
		$white = imagecolorallocate( $flat, 255, 255, 255 );
		imagefilledrectangle( $flat, 0, 0, $w, $h, $white );
		imagecopy( $flat, $img, 0, 0, 0, 0, $w, $h );
		if ( PHP_VERSION_ID < 80000 ) { // No-op (and deprecated in 8.5) on PHP 8+.
			imagedestroy( $img );
		}

		ob_start();
		imagejpeg( $flat, null, 92 );
		$jpeg = ob_get_clean();
		if ( PHP_VERSION_ID < 80000 ) { // No-op (and deprecated in 8.5) on PHP 8+.
			imagedestroy( $flat );
		}

		return ( is_string( $jpeg ) && '' !== $jpeg ) ? $jpeg : false;
	}
endif;
