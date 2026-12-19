<?php
/**
 * Plugin Name: Custom Product Builder For Woocommerce
 * Description: Custom Product Builder For Woocommerce — let customers personalize and design products before purchase.
 * Version: 2.0.0
 * Requires Plugins: woocommerce
 * Author: CoderPress
 * Author URI: https://www.coderpress.co/
 * Text Domain: cpbpwc
 * Domain Path: /languages
 *
 * WC requires at least: 8.0
 * WC tested up to: 10.0
 *
 * Tested up to: 6.9
 * Requires PHP: 7.4
 *
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package CustomProductBuilderProWC
  */

defined( 'ABSPATH' ) || exit;

/*
 * Free and Pro share the same code. When the other edition is already loaded
 * (both installed and this one being activated), hand over to Freemius: it
 * deactivates the other edition. Loading this copy too would redeclare every
 * function and stop activation with a fatal error.
 */
if ( function_exists( 'cpbfw_fs' ) ) {
	if ( method_exists( cpbfw_fs(), 'set_basename' ) ) {
		cpbfw_fs()->set_basename( false, __FILE__ );
	}
	return;
}

if ( ! defined( 'CPBPWC_PLUGIN_FILE' ) ) {
	define( 'CPBPWC_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'CPBPWC_PLUGIN_URL' ) ) {
	define( 'CPBPWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'CPBPWC_VERSION' ) ) {
	define( 'CPBPWC_VERSION', '2.0.0' );
}

require_once __DIR__ . '/includes/plugin-main.php';
