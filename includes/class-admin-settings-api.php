<?php
/**
 * REST API for Product Builder admin settings.
 *
 * @package CustomProductBuilderWC
 */

namespace CustomProductBuilderWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Admin_Settings_Api
 */
final class Admin_Settings_Api {

	/**
	 * Bootstrap hooks.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes() {
		register_rest_route(
			'cpbwc/v1',
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			'cpbwc/v1',
			'/google-fonts',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_google_fonts' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
	}

	/**
	 * Permission check.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
	}

	/**
	 * GET settings.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_settings() {
		return rest_ensure_response( Settings::get_settings_data() );
	}

	/**
	 * GET Google Fonts library list.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_google_fonts() {
		return rest_ensure_response( Settings::get_google_fonts_list() );
	}

	/**
	 * POST settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_settings( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		return new \WP_Error(
			'cpbwc_pro_required',
			__( 'Settings are a Pro feature. Please upgrade to unlock.', 'cpbwc' ),
			array( 'status' => 403 )
		);
	}
}

new Admin_Settings_Api();
