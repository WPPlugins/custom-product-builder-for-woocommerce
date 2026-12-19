<?php
/**
 * REST API for first-run onboarding wizard.
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Onboarding_Api
 */
final class Onboarding_Api {

	/**
	 * Option key for completed onboarding.
	 */
	const COMPLETE_OPTION = 'cpbpwc_onboarding_complete';

	/**
	 * Bootstrap hooks.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'cpbpwc/v1',
			'/onboarding/product',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'create_product' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			'cpbpwc/v1',
			'/onboarding/complete',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'complete_onboarding' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			'cpbpwc/v1',
			'/onboarding/upload',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'upload_media' ),
				'permission_callback' => array( $this, 'can_upload' ),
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
	 * Whether the current user may upload media in the wizard.
	 *
	 * @return bool
	 */
	public function can_upload() {
		return current_user_can( 'upload_files' ) && current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Handle wizard file uploads via core media APIs (more reliable than wp/v2/media in admin).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function upload_media( $request ) {
		$files = $request->get_file_params();
		if ( empty( $files['file'] ) || empty( $files['file']['tmp_name'] ) ) {
			return new \WP_Error(
				'cpbpwc_no_file',
				__( 'No file was uploaded. Choose an image and try again.', 'cpbpwc' ),
				array( 'status' => 400 )
			);
		}

		$file = $files['file'];
		if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return new \WP_Error(
				'cpbpwc_upload_error',
				__( 'The image could not be uploaded. Check file size and format, then try again.', 'cpbpwc' ),
				array( 'status' => 400 )
			);
		}

		$filename = isset( $file['name'] ) ? (string) $file['name'] : '';
		$checked  = wp_check_filetype_and_ext( $file['tmp_name'], $filename );
		$allowed  = array( 'jpg', 'jpeg', 'png', 'webp', 'gif' );
		if ( empty( $checked['ext'] ) || ! in_array( strtolower( (string) $checked['ext'] ), $allowed, true ) ) {
			return new \WP_Error(
				'cpbpwc_upload_invalid_type',
				__( 'Unsupported image type. Please upload PNG, JPEG, or WEBP.', 'cpbpwc' ),
				array( 'status' => 400 )
			);
		}

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$upload = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => null,
			)
		);

		if ( isset( $upload['error'] ) ) {
			return new \WP_Error(
				'cpbpwc_upload_error',
				(string) $upload['error'],
				array( 'status' => 400 )
			);
		}

		$filename = isset( $file['name'] ) ? (string) $file['name'] : 'upload.jpg';
		$attachment = array(
			'post_mime_type' => $upload['type'],
			'post_title'     => sanitize_file_name( pathinfo( $filename, PATHINFO_FILENAME ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		$attachment_id = wp_insert_attachment( $attachment, $upload['file'] );

		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		$attach_data = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
		if ( is_array( $attach_data ) ) {
			wp_update_attachment_metadata( $attachment_id, $attach_data );
		}

		$url = wp_get_attachment_url( $attachment_id );

		return new \WP_REST_Response(
			array(
				'id'         => (int) $attachment_id,
				'source_url' => $url ? (string) $url : '',
			),
			201
		);
	}

	/**
	 * Whether onboarding should be shown.
	 *
	 * @return bool
	 */
	public static function should_show_onboarding() {
		static $cached = null;
		if ( null !== $cached ) {
			return $cached;
		}

		// Existing builder products must not skip setup. The menu stays closed
		// until the merchant finishes the wizard or chooses Skip setup.
		$cached = ( 'yes' !== get_option( self::COMPLETE_OPTION, '' ) );
		return $cached;
	}

	/**
	 * Create and publish a builder product from onboarding data.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_product( $request ) {
		try {
			if ( ! function_exists( 'wc_get_product' ) ) {
				return new \WP_Error( 'cpbpwc_no_wc', __( 'WooCommerce is not available.', 'cpbpwc' ), array( 'status' => 503 ) );
			}

			if ( ! function_exists( 'cpbpwc_default_text_colors' ) ) {
				require_once dirname( CPBPWC_PLUGIN_FILE ) . '/includes/Helpers/functions.php';
			}

			$params = $request->get_json_params();
			if ( ! is_array( $params ) ) {
				$params = array();
			}
			$name           = isset( $params['name'] ) ? sanitize_text_field( (string) $params['name'] ) : '';
			$price_raw = isset( $params['price'] ) ? trim( (string) $params['price'] ) : '';
			if ( '' === $price_raw || '0' === $price_raw ) {
				$price_raw = '10';
			}
			$price = wc_format_decimal( $price_raw );
			$stock_quantity = isset( $params['stock_quantity'] ) ? max( 0, absint( $params['stock_quantity'] ) ) : 100;
			$image_id       = isset( $params['image_id'] ) ? absint( $params['image_id'] ) : 0;
			$canvas_id      = isset( $params['canvas_id'] ) ? absint( $params['canvas_id'] ) : 0;
			$canvas_ids     = isset( $params['canvas_ids'] ) && is_array( $params['canvas_ids'] ) ? array_map( 'absint', $params['canvas_ids'] ) : ( $canvas_id > 0 ? array( $canvas_id ) : array() );
			$canvas_views   = isset( $params['canvas_views'] ) && is_array( $params['canvas_views'] ) ? $params['canvas_views'] : array();
			$clipart_ids    = isset( $params['clipart_ids'] ) && is_array( $params['clipart_ids'] ) ? array_map( 'absint', $params['clipart_ids'] ) : array();
			$builder_type   = isset( $params['builder_type'] ) ? sanitize_text_field( (string) $params['builder_type'] ) : 'simple';
			$features       = isset( $params['features'] ) && is_array( $params['features'] ) ? $params['features'] : array();

			if ( '' === $name ) {
				return new \WP_Error( 'cpbpwc_missing_name', __( 'Product name is required.', 'cpbpwc' ), array( 'status' => 400 ) );
			}

			if ( function_exists( 'cpbpwc_normalize_builder_type_for_tier' ) ) {
				$builder_type = cpbpwc_normalize_builder_type_for_tier( $builder_type );
			} else {
				$builder_type = ( 'advance' === $builder_type ) ? 'advance' : 'simple';
			}

			$product = new \WC_Product_Simple();
			$product->set_name( $name );
			$product->set_regular_price( $price );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$product->set_manage_stock( true );
			$product->set_stock_quantity( $stock_quantity );
			$product->set_stock_status( $stock_quantity > 0 ? 'instock' : 'outofstock' );

			if ( $image_id > 0 ) {
				$product->set_image_id( $image_id );
			}

			$product_id = $product->save();

			if ( ! $product_id ) {
				return new \WP_Error( 'cpbpwc_create_failed', __( 'Could not create the product.', 'cpbpwc' ), array( 'status' => 500 ) );
			}

			if ( ! class_exists( __NAMESPACE__ . '\\Builder_Features' ) ) {
				require_once dirname( CPBPWC_PLUGIN_FILE ) . '/includes/Core/class-builder-features.php';
			}

			$feature_modes = array();
			foreach ( Builder_Features::get_definitions() as $feature_key => $def ) {
				$is_on = ! empty( $features[ $feature_key ] );
				if ( $is_on && function_exists( 'cpbpwc_builder_module_requires_pro' ) && cpbpwc_builder_module_requires_pro( $feature_key ) ) {
					$is_on = false;
				}
				$feature_modes[ $feature_key ] = $is_on
					? Builder_Features::VISIBILITY_GLOBAL
					: Builder_Features::VISIBILITY_DISABLE;
			}

			$settings = array(
				'remove_background'           => 0,
				'remove_background_clipart'   => 0,
				'text_shadow'                 => 0,
				'text_uppercase'              => 0,
				'text_all_colors'             => 1,
				'text_colors'                 => function_exists( 'cpbpwc_default_text_colors' ) ? cpbpwc_default_text_colors() : array(),
				'product_fill_all_colors'     => 1,
				'product_fill_colors'         => function_exists( 'cpbpwc_default_product_fill_colors' ) ? cpbpwc_default_product_fill_colors() : array(),
				'product_fill_default'        => '#f5d0a9',
				'print_export'                => 0,
				'print_unit'                  => 'mm',
				'print_width'                 => 50,
				'print_height'                => 50,
				'print_dpi'                   => 300,
				'print_pdf'                   => 0,
				'clipart_image_limit_enabled' => 0,
				'clipart_image_limit'         => 1,
				'text_character_limit_enabled' => 0,
				'text_character_limit'        => 1,
				'ai_generation_limit_enabled' => 0,
				'ai_generation_limit'         => 1,
				'enable_advance'              => ( 'advance' === $builder_type ) ? 1 : 0,
				'feature_modes'               => $feature_modes,
				'button_labels'               => array(
					'merge'       => '',
					'draw'        => '',
					'add_image'   => '',
					'preview'     => '',
					'download'    => '',
					'reset'       => '',
					'add_textbox' => '',
					'ai_creative' => '',
				),
			);

			foreach ( Builder_Features::get_definitions() as $feature_key => $def ) {
				$settings[ $feature_key ] = Builder_Features::VISIBILITY_DISABLE === $feature_modes[ $feature_key ] ? 0 : 1;
			}

			update_post_meta( $product_id, 'enable_cpbpwc', $settings );

			if ( class_exists( __NAMESPACE__ . '\\Toolkit_Api' ) ) {
				Toolkit_Api::sync_builder_modules_from_wizard_features( $features );
			}
			update_post_meta( $product_id, '_cpbpwc_builder_type', $builder_type );

			$clean_canvas_ids = array_values( array_filter( $canvas_ids ) );
			if ( ! empty( $clean_canvas_ids ) ) {
				update_post_meta( $product_id, 'cpbpwc_product_images', array_map( 'strval', $clean_canvas_ids ) );

				$default_view_labels = array(
					__( 'Canvas', 'cpbpwc' ),
					__( 'Canvas 2', 'cpbpwc' ),
					__( 'Canvas 3', 'cpbpwc' ),
					__( 'Canvas 4', 'cpbpwc' ),
				);

				$views_meta = array();
				foreach ( $clean_canvas_ids as $idx => $cid ) {
					$v_label = '';
					if ( isset( $canvas_views[ $idx ]['label'] ) && '' !== trim( (string) $canvas_views[ $idx ]['label'] ) ) {
						$v_label = sanitize_text_field( $canvas_views[ $idx ]['label'] );
					} elseif ( isset( $default_view_labels[ $idx ] ) ) {
						$v_label = $default_view_labels[ $idx ];
					} else {
						/* translators: %d: canvas view number (1-based). */
						$v_label = sprintf( __( 'Canvas %d', 'cpbpwc' ), $idx + 1 );
					}

					$views_meta[] = array(
						array(
							'label' => $v_label,
							'id'    => $cid,
						),
					);
				}

				update_post_meta( $product_id, 'cpbpwc_product_canvas_views', $views_meta );
			} elseif ( $image_id > 0 ) {
				update_post_meta( $product_id, 'cpbpwc_product_images', array( (string) $image_id ) );
				update_post_meta(
					$product_id,
					'cpbpwc_product_canvas_views',
					array(
						array(
							array(
								'label' => __( 'Canvas', 'cpbpwc' ),
								'id'    => $image_id,
							),
						),
					)
				);
			}

			$clean_cliparts = array_filter( $clipart_ids );
			$builder_images = array_map( 'strval', array_values( $clean_cliparts ) );
			update_post_meta( $product_id, 'cpbpwc_product_builders', $builder_images );

			$edit_url = get_edit_post_link( $product_id, 'raw' );
			if ( ! $edit_url ) {
				$edit_url = admin_url( 'post.php?post=' . (int) $product_id . '&action=edit' );
			}

			$view_url = get_permalink( $product_id );
			if ( ! $view_url ) {
				$view_url = '';
			}

			return new \WP_REST_Response(
				array(
					'product_id' => (int) $product_id,
					'edit_url'   => (string) $edit_url,
					'view_url'   => (string) $view_url,
				),
				201
			);
		} catch ( \Throwable $e ) {
			return new \WP_Error(
				'cpbpwc_onboarding_product',
				$e->getMessage() ? $e->getMessage() : __( 'Could not create the product.', 'cpbpwc' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Mark onboarding as complete.
	 *
	 * @return \WP_REST_Response
	 */
	public function complete_onboarding() {
		update_option( self::COMPLETE_OPTION, 'yes', false );

		return rest_ensure_response(
			array(
				'success' => true,
			)
		);
	}
}

new Onboarding_Api();
