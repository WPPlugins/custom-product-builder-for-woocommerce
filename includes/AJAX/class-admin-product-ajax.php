<?php
/**
 * Admin product builder AJAX (product edit screen).
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC\AJAX;

use CustomProductBuilderProWC\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers admin-only product configuration AJAX handlers.
 */
final class Admin_Product_Ajax {

	/**
	 * Hook AJAX actions.
	 *
	 * @return void
	 */
	public static function init() {
		$admin = Admin::get_instance();
		add_action( 'wp_ajax_cpbpwc_save_settings_ajax', array( $admin, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_cpbpwc-get-variations-pricing', array( $admin, 'get_variations_pricing' ) );
	}
}
