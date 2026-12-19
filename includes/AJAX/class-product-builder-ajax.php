<?php
/**
 * Storefront product builder AJAX (canvas, uploads, cart).
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC\AJAX;

use CustomProductBuilderProWC\Product;

defined( 'ABSPATH' ) || exit;

/**
 * Registers storefront builder AJAX handlers on the Product service.
 */
final class Product_Builder_Ajax {

	/**
	 * Hook AJAX actions.
	 *
	 * @return void
	 */
	public static function init() {
		$product = Product::get_instance();

		add_action( 'wp_ajax_cpbpwc-save-canvas', array( $product, 'save_canvas' ) );
		add_action( 'wp_ajax_nopriv_cpbpwc-save-canvas', array( $product, 'save_canvas' ) );
		add_action( 'wp_ajax_cpbpwc-upload-builder', array( $product, 'upload_builder_image' ) );
		add_action( 'wp_ajax_nopriv_cpbpwc-upload-builder', array( $product, 'upload_builder_image' ) );
		add_action( 'wp_ajax_cpbpwc-delete-canvas', array( $product, 'delete_canvas' ) );
		add_action( 'wp_ajax_nopriv_cpbpwc-delete-canvas', array( $product, 'delete_canvas' ) );
		add_action( 'wp_ajax_cpbpwc-issue-design-hash', array( $product, 'issue_design_hash' ) );
		add_action( 'wp_ajax_nopriv_cpbpwc-issue-design-hash', array( $product, 'issue_design_hash' ) );
		add_action( 'wp_ajax_cpbpwc-add-existing-to-cart', array( $product, 'add_existing_design_to_cart' ) );
		add_action( 'wp_ajax_nopriv_cpbpwc-add-existing-to-cart', array( $product, 'add_existing_design_to_cart' ) );
	}
}
