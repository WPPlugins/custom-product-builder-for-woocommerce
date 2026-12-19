<?php
/**
 * Canvas export helpers — keep upload URLs on the site origin.
 *
 * CDN rewrites (Jetpack Photon, Optimole) can taint HTML5 canvas and block toDataURL().
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Full-screen advance builder request (?cpbpwc_advance_builder=1&product_id=).
 * Not a product singular query, so is_product() is false — handle explicitly.
 *
 * @return bool
 */
function cpbpwc_is_advance_builder_request() {
	if ( ! isset( $_GET['cpbpwc_advance_builder'], $_GET['product_id'] ) ) {
		return false;
	}

	if ( 1 !== (int) wp_unslash( $_GET['cpbpwc_advance_builder'] ) ) {
		return false;
	}

	return absint( wp_unslash( $_GET['product_id'] ) ) > 0;
}

/**
 * Whether media URLs must stay on the site origin for canvas export.
 *
 * @return bool
 */
function cpbpwc_needs_local_media_urls_for_canvas() {
	if ( cpbpwc_is_advance_builder_request() ) {
		return true;
	}

	if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) {
		return false;
	}

	if ( ! function_exists( 'cpbpwc_is_enabled' ) ) {
		return false;
	}

	$product_id = get_queried_object_id();
	if ( ! $product_id ) {
		return false;
	}

	return (bool) cpbpwc_is_enabled( $product_id );
}

/**
 * Prevent Jetpack Site Accelerator from rewriting images when canvas export needs local URLs.
 *
 * @param bool $skip Existing skip flag.
 * @return bool
 */
function cpbpwc_jetpack_photon_skip_image( $skip ) {
	if ( cpbpwc_needs_local_media_urls_for_canvas() ) {
		return true;
	}

	return (bool) $skip;
}

add_filter( 'jetpack_photon_skip_image', 'cpbpwc_jetpack_photon_skip_image', 10, 4 );
add_filter( 'jetpack_photon_skip_for_url', 'cpbpwc_jetpack_photon_skip_image', 10, 2 );

/**
 * Optimole: skip CDN rewrite on designer views (same CORS/canvas issue as Jetpack).
 *
 * @param bool   $skip Existing skip flag.
 * @param string $url  Requested image URL.
 * @return bool
 */
function cpbpwc_optml_dont_replace_url( $skip, $url ) {
	unset( $url );

	if ( $skip ) {
		return true;
	}

	return cpbpwc_needs_local_media_urls_for_canvas();
}

add_filter( 'optml_dont_replace_url', 'cpbpwc_optml_dont_replace_url', 10, 2 );
