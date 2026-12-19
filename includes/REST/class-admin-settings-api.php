<?php
/**
 * REST API for Product Builder admin settings.
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC;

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
			'cpbpwc/v1',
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
			'cpbpwc/v1',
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
		return current_user_can( 'manage_woocommerce' );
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
	public function save_settings( $request ) {
		if ( function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() ) {
			return new \WP_Error(
				'cpbpwc_pro_required',
				__( 'Saving advanced settings requires Pro. Please upgrade to unlock this feature.', 'cpbpwc' ),
				array( 'status' => 403 )
			);
		}

		$params = $request->get_json_params();

		if ( ! is_array( $params ) || array() === $params ) {
			$params = $request->get_body_params();
		}

		if ( ! is_array( $params ) || array() === $params ) {
			$params = $request->get_params();
		}

		if ( ! is_array( $params ) ) {
			$params = array();
		}

		unset( $params['_locale'] );

		$saved = Settings::save_settings_data( $params );

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return rest_ensure_response(
			array(
				'success'  => true,
				'message'  => __( 'Settings saved successfully.', 'cpbpwc' ),
				'settings' => Settings::get_settings_data(),
			)
		);
	}
}

new Admin_Settings_Api();
