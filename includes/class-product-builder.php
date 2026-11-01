<?php
/**
 * Front-end product builder script loader.
 *
 * @package CustomProductBuilderWC
 */

namespace CustomProductBuilderWC;

/**
 * Enqueues builder JavaScript and styles on product pages.
 */
final class ProductBuilder {

	/**
	 * Register front-end script hooks.
	 *
	 * @return void
	 */
	public static function load_front_scripts() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'wp_enqueue_scripts' ) );
	}

	/**
	 * Enqueue builder assets and localize configuration.
	 *
	 * @return void
	 */
	public static function wp_enqueue_scripts() {
		$product_id = get_the_ID();
		$data       = cpbwc_get_all_images( $product_id );

		$data['data'] = array(
			'token'      => wp_create_nonce( 'cpbwc-security' ),
			'ajaxurl'    => admin_url( 'admin-ajax.php' ),
			'product_id' => $product_id,
			'cart_hash'  => cpbwc_get_cart_hash(),
		);

		$data['i18n'] = array(
			'empty_design_assets' => __( 'No design assets configured. Please add canvas images or elements in the builder settings.', 'cpbwc' ),
		);

		wp_enqueue_script( 'cpbwc-jquery-ui-touch', CPBWC_PLUGIN_URL . '/assets/js/jquery-ui-touch-punch.min.js', array( 'jquery-ui-draggable', 'jquery-ui-resizable' ), CPBWC_VERSION, true );
		wp_enqueue_script( 'cpbwc-builder', CPBWC_PLUGIN_URL . '/assets/js/builder.min.js', array( 'cpbwc-jquery-ui-touch' ), CPBWC_VERSION, true );
		$front_deps = array( 'cpbwc-builder' );
		if ( function_exists( 'WC' ) ) {
			$front_deps[] = 'wc-add-to-cart';
		}
		wp_enqueue_script( 'cpbwc-builder-front', CPBWC_PLUGIN_URL . '/assets/js/front.js', $front_deps, CPBWC_VERSION, true );
		wp_enqueue_style( 'cpbwc-builder', CPBWC_PLUGIN_URL . '/assets/css/builder.min.css', '', CPBWC_VERSION );
		wp_enqueue_style( 'cpbwc-front-style', CPBWC_PLUGIN_URL . '/assets/css/front-style.css', array(), CPBWC_VERSION );
		wp_localize_script( 'cpbwc-builder-front', 'cpbwc', $data );
	}
}
