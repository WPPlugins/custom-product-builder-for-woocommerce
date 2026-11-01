<?php
/**
 * Plugin bootstrap for Custom Product Builder for WooCommerce.
 *
 * @package CustomProductBuilderWC
 */

/**
 * Plugin Name: Custom Product Builder For WooCommerce
 * Requires Plugins: woocommerce
 * Plugin URI: https://coderpress.co/products/coinbase-commerce-for-woocommerce/
 * Author: CoderPress
 * Author URI: https://coderpress.co/products/coinbase-commerce-for-woocommerce/
 * Description: Custom Product Builder for WooCommerce that enables customers to personalize and design products before purchase.
 * Version: 1.2.0
 * Author: CoderPress
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Tags: woocommerce, product builder, custom, designer, customized
 *
 * @author CoderPress
 * @url    https://twitter.com/CoderPress
 */

if ( ! function_exists( 'cpbfw_fs' ) ) {
	/**
	 * Freemius SDK accessor.
	 *
	 * @return \Freemius Freemius SDK instance.
	 */
	function cpbfw_fs() {
		global $cpbfw_fs;

		if ( ! isset( $cpbfw_fs ) ) {
			// Include Freemius SDK.
			include_once __DIR__ . '/freemius/start.php';

			$cpbfw_fs = fs_dynamic_init(
				array(
					'id'             => '10782',
					'slug'           => 'custom-product-builder-for-woocommerce',
					'type'           => 'plugin',
					'public_key'     => 'pk_e669ea0b2d0e2b820d37e67a6f940',
					'is_premium'     => false,
					'has_addons'     => false,
					'has_paid_plans' => false,
					'menu'           => array(
						'account' => false,
						'support' => false,
					),
				)
			);
		}

		return $cpbfw_fs;
	}

	// Init Freemius.
	cpbfw_fs();
	// Signal that SDK was initiated.
	do_action( 'cpbfw_fs_loaded' );

	/**
	 * Hide "Activate License" on plugins page — Pro is a separate plugin, not license-in-free.
	 */
	cpbfw_fs()->add_action(
		'init',
		function () {
			add_filter(
				'plugin_action_links_' . plugin_basename( __FILE__ ),
				function ( $links ) {
					foreach ( array_keys( $links ) as $key ) {
						if ( is_string( $key ) && 0 === strpos( $key, 'activate-license' ) ) {
							unset( $links[ $key ] );
						}
					}
					return $links;
				},
				999
			);
		}
	);
}

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'CPBWC_PLUGIN_FILE' ) ) {
	define( 'CPBWC_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'CPBWC_PLUGIN_URL' ) ) {
	define( 'CPBWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'CPBWC_PLUGIN_PATH' ) ) {
	define( 'CPBWC_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'CPBWC_VERSION' ) ) {
	define( 'CPBWC_VERSION', '1.2.0' );
}

/**
 * Activation Hook
 */
register_activation_hook( __FILE__, 'cpbwc_plugin_activation' );

/**
 * Store activation redirect flag.
 *
 * @return void
 */
function cpbwc_plugin_activation() {
	set_transient( 'cpbwc_activation_redirect', true, 30 );
}

/**
 * Handle Activation Redirect
 */
add_action( 'admin_init', 'cpbwc_handle_activation_redirect' );

/**
 * Redirect to the plugin dashboard after single-site activation.
 *
 * @return void
 */
function cpbwc_handle_activation_redirect() {

	// If activation redirect is set, redirect to the dashboard.
	if ( get_transient( 'cpbwc_activation_redirect' ) ) {
		delete_transient( 'cpbwc_activation_redirect' );

		// Skip redirect during network bulk activation.
		if ( ! isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- core activation flow.
			wp_safe_redirect( admin_url( 'admin.php?page=cpb-dashboard' ) );
			exit;
		}
	}
}

require dirname( CPBWC_PLUGIN_FILE ) . '/includes/functions.php';
require dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-custom-product-builder-wc.php';

\CustomProductBuilderWC\Init::get_instance();
