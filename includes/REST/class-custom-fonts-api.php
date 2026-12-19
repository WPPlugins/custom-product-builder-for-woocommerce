<?php
/**
 * REST API for merchant-uploaded fonts.
 *
 * GET    /cpbpwc/v1/custom-fonts           List families.
 * POST   /cpbpwc/v1/custom-fonts           Upload one font file (multipart field "file").
 * DELETE /cpbpwc/v1/custom-fonts?family=…  Remove a family and its files.
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Custom_Fonts_Api
 */
final class Custom_Fonts_Api {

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
			'/custom-fonts',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_fonts' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'upload_font' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'delete_font' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array(
						'family' => array(
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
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
	 * Toolkit module settings are a Pro feature.
	 *
	 * @return \WP_Error|null
	 */
	private function pro_required() {
		if ( function_exists( 'cpbpwc_toolkit_advanced_settings_require_pro' ) && cpbpwc_toolkit_advanced_settings_require_pro() ) {
			return new \WP_Error(
				'cpbpwc_pro_required',
				__( 'Uploading your own fonts requires Pro.', 'cpbpwc' ),
				array( 'status' => 403 )
			);
		}
		return null;
	}

	/**
	 * Response payload: families with their styles.
	 *
	 * @return array
	 */
	private function payload() {
		$dir   = cpbpwc_custom_fonts_dir();
		$fonts = array();
		foreach ( cpbpwc_get_custom_fonts() as $font ) {
			$styles = array();
			foreach ( $font['files'] as $file ) {
				$styles[] = array(
					'label'  => $file['label'],
					'weight' => (int) $file['weight'],
					'style'  => $file['style'],
					'format' => $file['format'],
					'url'    => $dir['url'] . '/' . rawurlencode( $file['file'] ),
				);
			}
			$fonts[] = array(
				'family' => $font['family'],
				'styles' => $styles,
			);
		}
		return array( 'fonts' => $fonts );
	}

	/**
	 * GET handler.
	 *
	 * @return \WP_REST_Response
	 */
	public function list_fonts() {
		return rest_ensure_response( $this->payload() );
	}

	/**
	 * POST handler.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function upload_font( $request ) {
		$denied = $this->pro_required();
		if ( $denied ) {
			return $denied;
		}

		$files = $request->get_file_params();
		if ( empty( $files['file'] ) || ! is_array( $files['file'] ) ) {
			return new \WP_Error( 'cpbpwc_font_missing', __( 'No font file received.', 'cpbpwc' ), array( 'status' => 400 ) );
		}
		$file = $files['file'];
		if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new \WP_Error( 'cpbpwc_font_upload', __( 'The font file could not be uploaded.', 'cpbpwc' ), array( 'status' => 400 ) );
		}

		$saved = cpbpwc_add_custom_font_file( $file['tmp_name'], isset( $file['name'] ) ? (string) $file['name'] : '' );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		$out          = $this->payload();
		$out['added'] = isset( $saved['family'] ) ? $saved['family'] : '';
		return rest_ensure_response( $out );
	}

	/**
	 * DELETE handler.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_font( $request ) {
		$denied = $this->pro_required();
		if ( $denied ) {
			return $denied;
		}

		if ( ! cpbpwc_delete_custom_font_family( (string) $request->get_param( 'family' ) ) ) {
			return new \WP_Error( 'cpbpwc_font_not_found', __( 'Font not found.', 'cpbpwc' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( $this->payload() );
	}
}

$cpbpwc_custom_fonts_api = new Custom_Fonts_Api();
