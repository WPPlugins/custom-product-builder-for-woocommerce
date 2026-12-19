<?php
/**
 * Class: Product
 * @package Custom Product Builder Pro For WooCommerce
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Product
 */
final class Product {


	/**
	 * Product instance.
	 */
	private static $instance;

	/**
	 * Hash queued for the next add-to-cart call (AJAX save flow).
	 *
	 * @var string
	 */
	private static $pending_cart_hash = '';

	/**
	 * Gets Instance
	 */
	public static function get_instance() {

		if (is_null( self::$instance )) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Init constructor.
	 */
	public function __construct() {
		$this->add_actions();
	}

	/**
	 * Add Actions
	 */
	public function add_actions() {
		add_action( 'wp', array( $this, 'load_designer' ) );
		add_action( 'init', array( $this, 'set_cookie' ) );
		add_action( 'template_redirect', array( $this, 'maybe_start_guest_session' ), 1 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 3 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'get_cart_item_from_session' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_price', array( $this, 'display_custom_price_in_cart' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'display_custom_price_in_cart' ), 10, 3 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_order_item_meta' ), 10, 4 );
		add_action( 'woocommerce_checkout_order_created', array( $this, 'order_design' ) );
		add_action( 'woocommerce_cart_item_removed', array( $this, 'on_cart_item_removed' ), 10, 2 );
		add_action( 'wp_footer', array( $this, 'delete_cookie_on_order' ) );
		add_filter( 'woocommerce_cart_item_thumbnail', array( $this, 'get_designed_product_image' ), 10, 3 );
		add_filter( 'woocommerce_store_api_cart_item_data', array( $this, 'get_designed_product_image_blocks' ), 9999, 2 );
		add_filter( 'woocommerce_store_api_cart_item_images', array( $this, 'get_designed_product_image_blocks_images' ), 9999, 2 );
		add_action( 'woocommerce_store_api_register_endpoint_data', array( $this, 'register_store_api_extension' ) );
		add_filter( 'woocommerce_product_get_price', array( $this, 'add_variation_cost' ), 99, 2 );
		add_filter( 'woocommerce_product_variation_get_price', array( $this, 'add_variation_cost' ), 99, 2 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'filter_single_product_price_html' ), 99, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'allow_advance_builder_ajax_add_to_cart' ), 9999, 6 );
		add_filter( 'woocommerce_cart_item_permalink', array( $this, 'filter_cart_item_permalink' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_name', array( $this, 'append_cart_edit_design_link' ), 10, 3 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_builder_price_to_cart' ), 20, 1 );
		add_action( 'init', array( $this, 'maybe_sync_design_hash_cookie' ), 20 );
	}

	/**
	 * Queue hash for the next add-to-cart operation.
	 *
	 * @param string $hash Design hash.
	 */
	public static function set_pending_cart_hash( $hash ) {
		self::$pending_cart_hash = cpbpwc_sanitize_design_hash( $hash );
	}

	/**
	 * Get queued hash for add-to-cart.
	 *
	 * @return string
	 */
	public static function get_pending_cart_hash() {
		return self::$pending_cart_hash;
	}

	/**
	 * Loads Designer on product
	 */
	public function load_designer() {

		$product_id = get_the_ID();
		if (!is_product() || !cpbpwc_is_enabled( $product_id )) {
			return;
		}

		if (cpbpwc_is_setting_enabled( 'enable_advance', $product_id )) {
			return;
		}

		ProductBuilder::load_simple_builder_front_scripts();

		add_filter(
			'body_class',
			static function ( $classes ) {
				$classes[] = 'cpbpwc-simple-shell-pending';
				return $classes;
			}
		);

		add_action(
			'template_redirect',
			function () {
				remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 10 );
				remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
				remove_action( 'woocommerce_product_thumbnails', 'woocommerce_show_product_thumbnails', 20 );
				add_action( 'woocommerce_before_single_product_summary', array( $this, 'output_designer' ), 5 );
			}
		);

		add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'render_designer' ), 10, 2 );
	}

	/**
	 * Output designer.
	 */
	public function output_designer() {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin template HTML.
		echo $this->render_designer( '', 0 );
	}

	/**
	 * Renders builder
	 */
	public function render_designer( $html, $post_thumbnail_id ) {
		global $product;
		$product_id = is_object( $product ) ? $product->get_id() : get_the_ID();

		if (!$product_id) {
			return $html;
		}

		$design_hash = cpbpwc_resolve_design_hash( $product_id );
		if ( ! $design_hash && function_exists( 'cpbpwc_ensure_design_session_hash' ) ) {
			$design_hash = cpbpwc_ensure_design_session_hash( $product_id );
		} elseif ( $design_hash && function_exists( 'cpbpwc_set_design_hash_cookie' ) ) {
			cpbpwc_set_design_hash_cookie( $design_hash );
		}
		$design_url  = cpbpwc_get_image_url( $product_id, $design_hash );

		$extra_class = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ? '' : 'images';
		$mv_entries  = function_exists( 'cpbpwc_get_multiview_manifest_entries' ) ? cpbpwc_get_multiview_manifest_entries( $product_id, $design_hash ) : array();

		$content = cpbpwc_get_template_html(
			'designer-simple-gallery',
			array(
				'product_id'   => $product_id,
				'extra_class'  => $extra_class,
				'design_url'   => $design_url,
				'mv_entries'   => $mv_entries,
			),
			'frontend'
		);

		return apply_filters( 'cpbpwc_f_designer_html', $content );
	}

	/**
	 * Saves Designed Product
	 */
	public function save_canvas() {
		$nonce = '';

		if (isset( $_POST['token'] )) {
			$nonce = sanitize_text_field( wp_unslash( $_POST['token'] ) );
		} elseif (isset( $_POST['_ajax_nonce'] )) {
			$nonce = sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) );
		}

		$nonce_valid = !empty( $nonce ) && wp_verify_nonce( $nonce, 'cpbpwc-security' );
		if ( ! $nonce_valid ) {
			wp_send_json_error( __( 'Security check failed', 'cpbpwc' ), 403 );
		}

		$product_id = isset( $_POST['product_id'] )
			? absint( wp_unslash( $_POST['product_id'] ) )
			: 0;

		if (!$product_id || !cpbpwc_is_enabled( $product_id )) {
			wp_send_json_error( __( 'Invalid product', 'cpbpwc' ), 400 );
		}

		$requested_hash = isset( $_POST['cart_hash'] ) ? cpbpwc_sanitize_design_hash( wp_unslash( $_POST['cart_hash'] ) ) : '';
		if ( $requested_hash && function_exists( 'cpbpwc_design_hash_is_locked' ) && cpbpwc_design_hash_is_locked( $requested_hash ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'This design is already attached to an order and cannot be changed.', 'cpbpwc' ),
					'code'    => 'design_locked',
				),
				403
			);
		}
		if ( $requested_hash && function_exists( 'cpbpwc_session_owns_design_hash' ) && ! cpbpwc_session_owns_design_hash( $requested_hash ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'This design session does not belong to you.', 'cpbpwc' ),
					'code'    => 'design_session_mismatch',
				),
				403
			);
		}
		if ($requested_hash) {
			cpbpwc_set_design_hash_cookie( $requested_hash );
			$cart_hash = $requested_hash;
		} else {
			$cart_hash = cpbpwc_get_cart_hash();
		}
		$safe_cart_hash = is_string( $cart_hash ) ? cpbpwc_sanitize_design_hash( $cart_hash ) : '';
		if ( $safe_cart_hash && function_exists( 'cpbpwc_session_owns_design_hash' ) && ! cpbpwc_session_owns_design_hash( $safe_cart_hash ) ) {
			$safe_cart_hash = '';
		}
		if (!$safe_cart_hash && function_exists( 'cpbpwc_ensure_design_session_hash' )) {
			$safe_cart_hash = cpbpwc_ensure_design_session_hash( $product_id );
			$cart_hash      = $safe_cart_hash;
		}
		if (!$safe_cart_hash) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid session', 'cpbpwc' ),
					'code'    => 'invalid_session',
				),
				400
			);
		}
		if ( function_exists( 'cpbpwc_session_register_design_hash' ) ) {
			cpbpwc_session_register_design_hash( $safe_cart_hash );
		}
		if (function_exists( 'WC' ) && WC()->session) {
			WC()->session->set( 'cpbpwc_recent_hash_' . $product_id, $safe_cart_hash );
		}

		$client_unit_price = null;
		if (isset( $_POST['product_price'] ) && is_numeric( wp_unslash( $_POST['product_price'] ) )) {
			$client_unit_price = (float) wp_unslash( $_POST['product_price'] );
		}
		$variation_for_addon = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
		$addon_only = self::compute_builder_addon_amount( $product_id, $client_unit_price, $variation_for_addon, $safe_cart_hash );
		if ( false === $addon_only ) {
			wp_send_json_error(
				array(
					'message' => __( 'The submitted price does not match this product. Refresh the page and try again.', 'cpbpwc' ),
					'code'    => 'price_rejected',
				),
				400
			);
		}
		$product_price = $addon_only;
		set_transient( "cpbpwc_product_price_{$cart_hash}_{$product_id}", $addon_only, MONTH_IN_SECONDS );

		cpbpwc_save_cart( $product_id );

		// Upload directory
		$upload_dir = wp_upload_dir();
		$upload_path = trailingslashit( $upload_dir['basedir'] ) . 'cpbpwc/';

		wp_mkdir_p( $upload_path );

		$base_name   = $safe_cart_hash . '-' . $product_id;
		$use_existing = isset( $_POST['cpbpwc_use_existing'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['cpbpwc_use_existing'] ) );
		$existing_image_path = cpbpwc_get_image_url( $product_id, $safe_cart_hash, 'path' );
		$skip_image_write = $use_existing && $existing_image_path;

		$upload_file = false;
		if ($skip_image_write) {
			$upload_file = true;
		} else {
			// Validate image payload before sanitizing base64 content.
			$image_url_raw = isset( $_POST['image_url'] ) ? wp_unslash( $_POST['image_url'] ) : '';
			if (!is_string( $image_url_raw ) || !preg_match( '/^data:image\/(png|jpeg|jpg|gif);base64,(.+)$/s', $image_url_raw, $m )) {
				if ($use_existing) {
					wp_send_json_error(
						array(
							'message' => __( 'Design image file is missing. Please save the design again.', 'cpbpwc' ),
							'code'    => 'missing_image',
						),
						400
					);
				}
				wp_send_json_error( __( 'Invalid image data', 'cpbpwc' ), 400 );
			}
			$image_url = 'data:image/' . sanitize_text_field( $m[1] ) . ';base64,' . preg_replace( '/[^A-Za-z0-9+\/=]/', '', $m[2] );

			// Decode image safely (any data:image/*;base64, prefix).
			$img = preg_replace( '/^data:image\/[^;]+;base64,/', '', $image_url );
			$img = str_replace( ' ', '+', $img );

			$decoded = base64_decode( $img, true );

			if (false === $decoded) {
				wp_send_json_error( __( 'Invalid image data', 'cpbpwc' ), 400 );
			}

			// Validate decoded content is actual image data before writing (breaks user-input → file taint).
			$validated_image = self::validate_image_bytes( $decoded );
			if (false === $validated_image) {
				wp_send_json_error( __( 'Invalid image data', 'cpbpwc' ), 400 );
			}

			$png_sig = "\x89PNG\r\n\x1a\n";
			$extension = ( substr( $validated_image, 0, strlen( $png_sig ) ) === $png_sig ) ? '.png' : '.jpeg';
			$basename = basename( $base_name . $extension );

			// Remove prior design files for this hash/product so cart always picks the latest upload.
			foreach (array( '.jpeg', '.jpg', '.png' ) as $ext) {
				$old = $upload_path . $base_name . $ext;
				if (is_file( $old )) {
					// Path built from sanitized cart hash and product id only.
					// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- controlled upload path.
					@unlink( $old );
				}
			}

			$existing_path = $upload_path . $basename;
			// Path from sanitized $safe_cart_hash + $product_id; content validated as JPEG/PNG bytes.
			// nosemgrep: audit.php.lang.security.file.read-write-delete
			$upload_file = file_put_contents( $existing_path, $validated_image );
		}

		if (false !== $upload_file) {
			if (isset( $_POST['add_to_cart'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['add_to_cart'] ) )) {

				set_transient( "cpbpwc_product_price_{$cart_hash}_{$product_id}", $addon_only, MONTH_IN_SECONDS );

				// Multi-size batch add-to-cart: one shared design hash, one cart line per size.
				if (isset( $_POST['cpbpwc_batch'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['cpbpwc_batch'] ) ) && cpbpwc_is_batch_enabled( $product_id )) {
					$batch_color = isset( $_POST['cpbpwc_batch_color'] ) ? sanitize_title( wp_unslash( $_POST['cpbpwc_batch_color'] ) ) : '';

					$sizes = function_exists( 'cpbpwc_decode_batch_sizes_from_post' )
					? cpbpwc_decode_batch_sizes_from_post()
					: array();

					if ( ! empty( $sizes ) ) {
						$color_attr = function_exists( 'cpbpwc_detect_color_attribute' )
						? cpbpwc_detect_color_attribute( $product_id )
						: '';
						if ( $color_attr && '' === $batch_color ) {
							$batch_config = cpbpwc_get_batch_config( $product_id );
							if ( ! empty( $batch_config['variations'] ) && is_array( $batch_config['variations'] ) ) {
								foreach ( array_keys( $batch_config['variations'] ) as $color_key ) {
									if ( CPBPWC_BATCH_DEFAULT_COLOR_KEY === $color_key || '' === (string) $color_key ) {
										continue;
									}
									$batch_color = sanitize_title( (string) $color_key );
									break;
								}
							}
						}
						if ( $color_attr && '' === $batch_color ) {
							wc_clear_notices();
							wp_send_json_error(
								array(
									'message' => __( 'Please select a color in the variants grid before adding to cart.', 'cpbpwc' ),
									'code'    => 'batch_color_required',
								),
								400
							);
						}

						if (!WC()->cart) {
							wc_load_cart();
						}

						if (isset( $_POST['cpbpwc_mv_manifest'] )) {
							$this->sync_multiview_manifest_files( wp_unslash( $_POST['cpbpwc_mv_manifest'] ), $upload_path, $base_name );
						}

						// Multi-size: add one cart line per size, all sharing the same design hash.
						$added_any = false;
						$first_error = '';
						self::set_pending_cart_hash( $safe_cart_hash );
						foreach ($sizes as $size_slug => $qty) {
							$var_id = function_exists( 'cpbpwc_get_batch_variation_id' )
							? cpbpwc_get_batch_variation_id( $product_id, $batch_color, $size_slug )
							: cpbpwc_resolve_variation_for_color_size( $product_id, $batch_color, $size_slug );
							if (! $var_id) {
								continue;
							}
							$variation_product = wc_get_product( $var_id );
							if ( $variation_product && ! $variation_product->is_in_stock() ) {
								continue;
							}
							if ( $variation_product && $variation_product->managing_stock() ) {
								$stock_qty = $variation_product->get_stock_quantity();
								if ( null !== $stock_qty ) {
									$qty = min( $qty, max( 0, (int) $stock_qty ) );
								}
							}
							if ( $qty < 1 ) {
								continue;
							}
							$attrs = $this->get_variation_attributes_from_request( $var_id );
							$ok = (bool) WC()->cart->add_to_cart( (int) $product_id, $qty, $var_id, $attrs, array( 'cpbpwc_hash' => $safe_cart_hash ) );
							if ($ok) {
								$added_any = true;
							} elseif ('' === $first_error) {
									$notices = wc_get_notices( 'error' );
								if (!empty( $notices ) && is_array( $notices )) {
									$first = reset( $notices );
									if (is_array( $first ) && !empty( $first['notice'] )) {
										$first_error = wp_strip_all_tags( $first['notice'] );
									}
								}
									wc_clear_notices();
							}
						}
						self::set_pending_cart_hash( '' );

						if (!$added_any) {
							wc_clear_notices();
							wp_send_json_error(
								array(
									'message' => $first_error ? $first_error : __( 'Could not add to cart. Check that the selected color and sizes match your product variations.', 'cpbpwc' ),
									'code'    => 'batch_variation_mismatch',
								),
								400
							);
						}

						$saved_image_url = cpbpwc_get_image_url( $product_id, $safe_cart_hash );
						wp_send_json_success(
							array(
								'image_url' => $saved_image_url ? $saved_image_url : '',
								'cart_hash' => $safe_cart_hash,
							)
						);
					}
				}

				if (!WC()->cart) {
					wc_load_cart();
				}
				$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
				$variation_attributes = $this->get_variation_attributes_from_request( $variation_id );
				$quantity = isset( $_POST['quantity'] ) ? absint( wp_unslash( $_POST['quantity'] ) ) : 1;
				if ($quantity < 1) {
					$quantity = 1;
				}
				self::set_pending_cart_hash( $safe_cart_hash );
				$cart_item_meta = array(
					'cpbpwc_hash' => $safe_cart_hash,
				);
				$added_to_cart = false;
				$already_in_cart = false;
				$cart_item_key_found = '';
				foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
					if ((int) $cart_item['product_id'] === (int) $product_id) {
						$cart_variation_id = isset( $cart_item['variation_id'] ) ? absint( $cart_item['variation_id'] ) : 0;
						$existing_hash     = isset( $cart_item['cpbpwc_hash'] ) ? cpbpwc_sanitize_design_hash( $cart_item['cpbpwc_hash'] ) : '';
						$variation_match   = ( $variation_id > 0 && $cart_variation_id === $variation_id ) || ( 0 === $variation_id && 0 === $cart_variation_id );
						$hash_match        = ( $existing_hash === $safe_cart_hash );
						if ($variation_match && $hash_match) {
							$already_in_cart = true;
							$cart_item_key_found = $cart_item_key;
							WC()->cart->cart_contents[ $cart_item_key ]['cpbpwc_hash'] = $safe_cart_hash;
							break;
						}
					}
				}
				if ($already_in_cart) {
					if ($cart_item_key_found) {
						WC()->cart->set_quantity( $cart_item_key_found, $quantity, true );
					}
					WC()->cart->set_session();
				}
				if (!$already_in_cart) {
					if ($variation_id > 0) {
						$added_to_cart = (bool) WC()->cart->add_to_cart( (int) $product_id, $quantity, $variation_id, $variation_attributes, $cart_item_meta );
					} else {
						$added_to_cart = (bool) WC()->cart->add_to_cart( (int) $product_id, $quantity, 0, array(), $cart_item_meta );
					}
				} else {
					$added_to_cart = true;
				}
				self::set_pending_cart_hash( '' );

				if (!$added_to_cart) {
					$notices = wc_get_notices( 'error' );
					$msg = __( 'Could not add to cart.', 'cpbpwc' );
					if (!empty( $notices ) && is_array( $notices )) {
						$first = reset( $notices );
						if (is_array( $first ) && !empty( $first['notice'] )) {
							$msg = wp_strip_all_tags( $first['notice'] );
						}
					}
					wc_clear_notices();
					wp_send_json_error( array( 'message' => $msg ), 400 );
				}
			}

			if (isset( $_POST['cpbpwc_mv_manifest'] )) {
				$this->sync_multiview_manifest_files( wp_unslash( $_POST['cpbpwc_mv_manifest'] ), $upload_path, $base_name );
			}

			$saved_image_url = cpbpwc_get_image_url( $product_id, $safe_cart_hash );
			wp_send_json_success(
				array(
					'image_url' => $saved_image_url ? $saved_image_url : '',
					'cart_hash' => $safe_cart_hash,
				)
			);
		}

		wp_send_json_error( __( 'File upload failed', 'cpbpwc' ), 500 );
	}

	/**
	 * Add to cart again using the design files already saved for this session (simple builder product page static preview).
	 */
	public function add_existing_design_to_cart() {
		$nonce = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$nonce_valid = !empty( $nonce ) && wp_verify_nonce( $nonce, 'cpbpwc-security' );
		if (!$nonce_valid && is_user_logged_in()) {
			wp_send_json_error( __( 'Security check failed', 'cpbpwc' ), 403 );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		if (!$product_id || !cpbpwc_is_enabled( $product_id )) {
			wp_send_json_error( __( 'Invalid product', 'cpbpwc' ), 400 );
		}

		if (!cpbpwc_get_image_url( $product_id )) {
			wp_send_json_error( __( 'No saved design found.', 'cpbpwc' ), 400 );
		}

		$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
		$variation_attributes = $this->get_variation_attributes_from_request( $variation_id );
		$quantity = isset( $_POST['quantity'] ) ? absint( wp_unslash( $_POST['quantity'] ) ) : 1;
		if ($quantity < 1) {
			$quantity = 1;
		}

		if (!WC()->cart) {
			wc_load_cart();
		}

		cpbpwc_save_cart( $product_id );

		if ($variation_id > 0) {
			$added = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation_attributes );
		} else {
			$added = WC()->cart->add_to_cart( $product_id, $quantity );
		}

		if ($added) {
			wp_send_json_success(
				array(
					'cart_url' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
				)
			);
		}

		$notices = wc_get_notices( 'error' );
		$msg = __( 'Could not add to cart.', 'cpbpwc' );
		if (!empty( $notices ) && is_array( $notices )) {
			$first = reset( $notices );
			if (is_array( $first ) && !empty( $first['notice'] )) {
				$msg = wp_strip_all_tags( $first['notice'] );
			}
		}
		wc_clear_notices();
		wp_send_json_error( array( 'message' => $msg ), 400 );
	}

	/**
	 * Save per-view PNGs + manifest from JSON (stacked composite remains the main cart thumbnail file).
	 */
	private function sync_multiview_manifest_files( $post_raw, $upload_path, $base_name ) {
		if (!is_string( $post_raw )) {
			return;
		}
		$post_raw = trim( $post_raw );
		if ('' === $post_raw) {
			return;
		}
		$list = json_decode( $post_raw, true );
		if (!is_array( $list )) {
			return;
		}
		$pattern = trailingslashit( $upload_path ) . $base_name . '-mv-*';
		$mv_glob = glob( $pattern );
		$mv_glob = is_array( $mv_glob ) ? $mv_glob : array();
		foreach ($mv_glob as $old) {
			if (is_file( $old )) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- controlled upload path.
				@unlink( $old );
			}
		}
		if (empty( $list )) {
			return;
		}
		$manifest = array();
		$max = 16;
		$n = 0;
		foreach ($list as $row) {
			if ($n >= $max) {
				break;
			}
			if (!is_array( $row ) || empty( $row['key'] ) || empty( $row['image_url'] )) {
				continue;
			}
			$key = sanitize_key( (string) $row['key'] );
			if ('' === $key || strlen( $key ) > 40) {
				continue;
			}
			$label = isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : $key;
			$image_url = (string) $row['image_url'];
			if (!preg_match( '/^data:image\/(png|jpeg|jpg|gif);base64,(.*)$/s', $image_url, $m )) {
				continue;
			}
			$b64 = preg_replace( '/[^A-Za-z0-9+\/=]/', '', (string) $m[2] );
			$raw = base64_decode( $b64, true );
			if (false === $raw) {
				continue;
			}
			$validated = self::validate_image_bytes( $raw );
			if (false === $validated) {
				continue;
			}
			$png_sig = "\x89PNG\r\n\x1a\n";
			$extension = ( substr( $validated, 0, strlen( $png_sig ) ) === $png_sig ) ? '.png' : '.jpeg';
			$filename = $base_name . '-mv-' . $key . $extension;
			$full = trailingslashit( $upload_path ) . $filename;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- validated image bytes.
			if (false === file_put_contents( $full, $validated )) {
				continue;
			}
			$manifest[] = array(
				'key' => $key,
				'label' => $label,
				'file' => $filename,
			);
			$n++;
		}
		if (!empty( $manifest )) {
			$manifest_path = trailingslashit( $upload_path ) . $base_name . '-mv-manifest.json';
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $manifest_path, wp_json_encode( $manifest ) );
		}
	}

	/**
	 * Delete canvas via AJAX.
	 */
	public function delete_canvas() {

		if (isset( $_POST['action'] ) && 'cpbpwc-delete-canvas' == $_POST['action']) {
			if (!check_ajax_referer( 'cpbpwc-security', 'token', false )) {
				wp_send_json_error( 'Security check failed', 403 );
			}

			$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
			$requested_hash = isset( $_POST['cart_hash'] ) ? cpbpwc_sanitize_design_hash( wp_unslash( $_POST['cart_hash'] ) ) : '';
			if ( $requested_hash && function_exists( 'cpbpwc_design_hash_is_locked' ) && cpbpwc_design_hash_is_locked( $requested_hash ) ) {
				wp_send_json_error(
					array(
						'message' => __( 'This design is already attached to an order and cannot be changed.', 'cpbpwc' ),
						'code'    => 'design_locked',
					),
					403
				);
			}
			if ( $requested_hash && function_exists( 'cpbpwc_session_owns_design_hash' ) && ! cpbpwc_session_owns_design_hash( $requested_hash ) ) {
				wp_send_json_error(
					array(
						'message' => __( 'This design session does not belong to you.', 'cpbpwc' ),
						'code'    => 'design_session_mismatch',
					),
					403
				);
			}
			$cart_hash = $requested_hash;

			if ('' === $cart_hash) {
				$cart_hash = cpbpwc_get_cart_item_design_hash( $product_id );
			}
			if ('' === $cart_hash) {
				$cookie_hash = cpbpwc_get_cart_hash();
				$cart_hash = is_string( $cookie_hash ) ? cpbpwc_sanitize_design_hash( $cookie_hash ) : '';
			}

			if ($cart_hash && $product_id) {
				$deleted = cpbpwc_delete_design_files( $product_id, $cart_hash );

				// Remove cart items for this product
				$cart_items_removed = false;
				if (function_exists( 'WC' ) && WC()->cart) {
					$cart = WC()->cart;
					$cart_items = $cart->get_cart();

					foreach ($cart_items as $cart_item_key => $cart_item) {
						$cart_product_id = isset( $cart_item['product_id'] ) ? $cart_item['product_id'] : 0;
						$cart_variation_id = isset( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : 0;

						// Remove if product ID matches or variation ID matches
						if ($cart_product_id == $product_id || $cart_variation_id == $product_id) {
							$cart->remove_cart_item( $cart_item_key );
							$cart_items_removed = true;
						}
					}

					// Calculate cart totals after removal
					if ($cart_items_removed) {
						$cart->calculate_totals();
					}
				}

				cpbpwc_clear_cart_cookie( $product_id );
				cpbpwc_clear_design_hash_cookie();

				if ($deleted || $cart_items_removed) {
					wp_send_json_success(
						array(
							'message'      => 'Design deleted',
							'cart_removed' => $cart_items_removed,
						),
						200
					);
				}

				wp_send_json_error( array( 'message' => 'File not found' ), 404 );
			}

			wp_send_json_error( array( 'message' => 'Invalid parameters' ), 400 );
		}
	}

	/**
	 * Validates that binary data is a valid JPEG or PNG image; returns the data if valid, false otherwise.
	 * Used to ensure only validated image bytes are passed to file functions.
	 *
	 * @param string $data Raw binary data.
	 * @return string|false The same data if valid image, false otherwise.
	 */
	private static function validate_image_bytes( $data ) {
		if (!is_string( $data ) || strlen( $data ) < 12) {
			return false;
		}
		$jpeg_sig = "\xff\xd8\xff";
		$png_sig = "\x89PNG\r\n\x1a\n";
		$is_jpeg = substr( $data, 0, 3 ) === $jpeg_sig;
		$is_png  = substr( $data, 0, 8 ) === $png_sig;
		if ( ! $is_jpeg && ! $is_png ) {
			return false;
		}
		if ( ! function_exists( 'imagecreatefromstring' ) ) {
			return false;
		}
		$image = @imagecreatefromstring( $data );
		if ( ! $image ) {
			return false;
		}
		ob_start();
		if ( $is_png ) {
			imagealphablending( $image, false );
			imagesavealpha( $image, true );
			$ok = imagepng( $image );
		} else {
			$ok = imagejpeg( $image, null, 90 );
		}
		$clean = ob_get_clean();
		if ( PHP_VERSION_ID < 80000 ) { // No-op (and deprecated in 8.5) on PHP 8+.
			imagedestroy( $image );
		}
		if ( ! $ok || ! is_string( $clean ) || strlen( $clean ) < 12 ) {
			return false;
		}
		return $clean;
	}

	/**
	 * JS sends total unit price (WooCommerce base + builder extras).
	 */
	/**
	 * Builder extras are priced from catalog meta and the design line list.
	 *
	 * The client unit price is never used as the charge. A total far above the
	 * server total is rejected so a tampered product_price cannot raise the cart.
	 *
	 * @param int        $product_id            Product ID.
	 * @param float|null $total_from_client     Posted unit price, or null.
	 * @param int        $variation_id_for_price Variation ID.
	 * @param string     $design_hash            Design hash being saved.
	 * @return float|false Addon amount, or false when the posted price must be rejected.
	 */
	private static function compute_builder_addon_amount( $product_id, $total_from_client, $variation_id_for_price = 0, $design_hash = '' ) {
		$design_hash = function_exists( 'cpbpwc_sanitize_design_hash' ) ? cpbpwc_sanitize_design_hash( $design_hash ) : '';
		$product_id = absint( $product_id );
		$base       = 0.0;
		$product    = wc_get_product( $product_id );
		if ( $product ) {
			$base = (float) $product->get_price( 'edit' );
		}

		$variation_id_for_price = absint( $variation_id_for_price );
		if ( $variation_id_for_price > 0 ) {
			$variation = wc_get_product( $variation_id_for_price );
			if ( $variation && $variation->is_type( 'variation' ) ) {
				$base = (float) $variation->get_price( 'edit' );
			}
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce checked in save_canvas().
		$is_cart_add  = isset( $_POST['add_to_cart'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['add_to_cart'] ) );
		$is_batch     = isset( $_POST['cpbpwc_batch_design'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['cpbpwc_batch_design'] ) );
		$use_existing = isset( $_POST['cpbpwc_use_existing'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['cpbpwc_use_existing'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$snapshot = null;
		if ( $design_hash && $is_batch && $is_cart_add && $use_existing && function_exists( 'cpbpwc_take_design_price_snapshot' ) ) {
			// A design saved earlier (Batch Designs) keeps the extras it had when saved.
			// Only when the stored image is reused, so the price always matches that image.
			$snapshot = cpbpwc_take_design_price_snapshot( $product_id, $design_hash );
		}

		if ( null !== $snapshot && function_exists( 'cpbpwc_price_design_lines' ) ) {
			$addon = cpbpwc_price_design_lines( $product_id, $snapshot );
		} else {
			$addon = function_exists( 'cpbpwc_price_design_lines_from_request' )
				? cpbpwc_price_design_lines_from_request( $product_id )
				: 0.0;
			if ( $design_hash && $is_batch && ! $is_cart_add && function_exists( 'cpbpwc_store_design_price_snapshot' ) ) {
				cpbpwc_store_design_price_snapshot( $product_id, $design_hash );
			}
		}

		// Canvas / view prices and the custom-background fee are shown on the storefront
		// but were never recorded server-side, so they were not charged. Price them from
		// product meta for the canvas the customer designed on.
		if ( function_exists( 'cpbpwc_selected_canvas_fields_from_request' ) && function_exists( 'cpbpwc_selected_canvas_price' ) ) {
			$canvas = cpbpwc_selected_canvas_fields_from_request();
			if ( $canvas['canvas_id'] ) {
				$view_variation_id = $variation_id_for_price;
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in save_canvas().
				$batch_color = isset( $_POST['cpbpwc_batch_color'] ) ? sanitize_title( wp_unslash( $_POST['cpbpwc_batch_color'] ) ) : '';
				if ( ! $view_variation_id && '' !== $batch_color && function_exists( 'cpbpwc_resolve_variation_for_color_size' ) ) {
					// Variations Grid posts a colour, not a variation: views mapped by colour still apply.
					$view_variation_id = absint( cpbpwc_resolve_variation_for_color_size( $product_id, $batch_color ) );
				}
				$addon += cpbpwc_selected_canvas_price( $product_id, $canvas['canvas_id'], $canvas['user_bg_sides'], $view_variation_id );
			}
		}
		$addon = max( 0.0, (float) $addon );

		if ( null !== $total_from_client ) {
			$server_total = $base + $addon;
			$posted       = (float) $total_from_client;
			if ( $posted > ( $server_total + 1 ) && $posted > ( $server_total * 2 ) && $posted > ( $base + 50 ) ) {
				return false;
			}
		}

		return $addon;
	}

	/**
	 * Get variation attributes from request
	 */
	private function get_variation_attributes_from_request( $variation_id = 0 ) {
		$variation_id = absint( $variation_id );

		if ( $variation_id > 0 ) {
			$variation = wc_get_product( $variation_id );
			if ( $variation instanceof \WC_Product_Variation ) {
				$attributes = array();
				foreach ( $variation->get_variation_attributes() as $key => $value ) {
					$attr_key = is_string( $key ) ? $key : '';
					if ( '' === $attr_key || '' === $value ) {
						continue;
					}
					if ( strpos( $attr_key, 'attribute_' ) !== 0 ) {
						$attr_key = 'attribute_' . sanitize_title( $attr_key );
					}
					$attributes[ sanitize_key( $attr_key ) ] = wc_clean( (string) $value );
				}
				return $attributes;
			}
		}

		$attributes = array();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only used by AJAX handlers that verify nonce.
		foreach ( $_POST as $raw_key => $raw_value ) {
			if ( ! is_string( $raw_key ) || strpos( $raw_key, 'attribute_' ) !== 0 ) {
				continue;
			}
			if ( is_array( $raw_value ) ) {
				continue;
			}
			$key = sanitize_key( wp_unslash( $raw_key ) );
			$value = wc_clean( wp_unslash( (string) $raw_value ) );
			if ( '' === $key || '' === $value ) {
				continue;
			}
			$attributes[ $key ] = $value;
		}

		return $attributes;
	}

	/**
	 * Sets Cookie
	 */
	public function set_cookie() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		if ( headers_sent() || isset( $_COOKIE['cpbpwc_cart'] ) ) {
			return;
		}

		$cart_hash = wp_generate_password( 12, false, false );
		setcookie( 'cpbpwc_cart', $cart_hash, time() + DAY_IN_SECONDS, cpbpwc_get_design_cookie_path(), cpbpwc_get_design_cookie_domain(), is_ssl(), false );
		$_COOKIE['cpbpwc_cart'] = $cart_hash;
	}

	/**
	 * Add cart hash to cart item data
	 */
	public function add_cart_item_data( $cart_item_data, $product_id, $variation_id ) {

		if (cpbpwc_is_enabled( $product_id )) {
			$cart_hash = self::get_pending_cart_hash();
			if (!$cart_hash) {
				$cart_hash = cpbpwc_get_cart_hash();
			}
			if (!$cart_hash && function_exists( 'WC' ) && WC()->session) {
				$cart_hash = WC()->session->get( 'cpbpwc_recent_hash_' . $product_id, '' );
			}
			$cart_hash = cpbpwc_sanitize_design_hash( $cart_hash );
			if ($cart_hash) {
				$cart_item_data['cpbpwc_hash'] = $cart_hash;
			}
		}

		return $cart_item_data;
	}

	/**
	 * Get cart item from session
	 */
	public function get_cart_item_from_session( $cart_item, $values ) {

		if (isset( $values['cpbpwc_hash'] )) {
			$cart_item['cpbpwc_hash'] = $values['cpbpwc_hash'];
		}

		return $cart_item;
	}

	/**
	 * Display custom price in cart
	 */
	public function display_custom_price_in_cart( $price_html, $cart_item, $cart_item_key ) {
		if (empty( $cart_item['cpbpwc_hash'] )) {
			return $price_html;
		}

		$product = ( isset( $cart_item['data'] ) && $cart_item['data'] instanceof \WC_Product )
			? $cart_item['data']
			: wc_get_product( isset( $cart_item['product_id'] ) ? $cart_item['product_id'] : 0 );

		if (!$product || !is_a( $product, 'WC_Product' )) {
			return $price_html;
		}

		// Use edit context so the cart-line set_price() value is not stacked again by add_variation_cost.
		$unit = (float) $product->get_price( 'edit' );
		$current_filter = current_filter();

		if ('woocommerce_cart_item_subtotal' === $current_filter) {
			$qty = isset( $cart_item['quantity'] ) ? max( 1, (int) $cart_item['quantity'] ) : 1;
			return wc_price( $unit * $qty );
		}

		return wc_price( $unit );
	}

	/**
	 * Add order item meta from cart item
	 */
	public function add_order_item_meta( $item, $cart_item_key, $values, $order ) {

		if (isset( $values['cpbpwc_hash'] )) {
			$item->add_meta_data( 'cpbpwc_order', $values['cpbpwc_hash'], true );
		}
	}

	/**
	 * Gets desgined product image on cart
	 */
	public function get_designed_product_image( $image, $cart_item, $cart_item_key ) {
		$product_id = isset( $cart_item['product_id'] ) ? $cart_item['product_id'] : 0;

		if ($product_id && cpbpwc_is_enabled( $product_id )) {
			$cart_hash = isset( $cart_item['cpbpwc_hash'] ) ? sanitize_text_field( (string) $cart_item['cpbpwc_hash'] ) : '';
			$image_url = cpbpwc_get_image_url( $product_id, $cart_hash );
			if ($image_url) {
				$image = "<img src='{$image_url}' />";
			}
		}

		return $image;
	}

	/**
	 * Get designed product image blocks support
	 */
	public function get_designed_product_image_blocks( $data, $cart_item ) {
		$product_id = isset( $cart_item['product_id'] ) ? $cart_item['product_id'] : 0;

		if ($product_id && cpbpwc_is_enabled( $product_id )) {
			$cart_hash = isset( $cart_item['cpbpwc_hash'] ) ? sanitize_text_field( (string) $cart_item['cpbpwc_hash'] ) : '';
			$image_url = cpbpwc_get_image_url( $product_id, $cart_hash );
			if ($image_url) {
				$data['thumbnail'] = $image_url;
				$data['src'] = $image_url;
				$data['image'] = $image_url;

				if (!isset( $data['extensions'] )) {
					$data['extensions'] = array();
				}
				$data['extensions']['cpbpwc'] = array( 'design_image_url' => $image_url );
			}
		}

		return $data;
	}

	/**
	 * Get designed product image blocks images support
	 *
	 * @param array  $images        Product images from Store API.
	 * @param array  $cart_item     Cart item.
	 * @param string $cart_item_key Cart item key.
	 * @return array
	 */
	public function get_designed_product_image_blocks_images( $images, $cart_item, $cart_item_key = '' ) {
		unset( $cart_item_key );
		$product_id = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;

		if (!$product_id || !cpbpwc_is_enabled( $product_id )) {
			return $images;
		}

		$cart_hash = isset( $cart_item['cpbpwc_hash'] ) ? sanitize_text_field( (string) $cart_item['cpbpwc_hash'] ) : '';
		if ('' === $cart_hash) {
			return $images;
		}

		$image_url = cpbpwc_get_image_url( $product_id, $cart_hash );
		if (!$image_url) {
			return $images;
		}

		$alt = '';
		if (!empty( $cart_item['data'] ) && is_a( $cart_item['data'], 'WC_Product' )) {
			$alt = $cart_item['data']->get_name();
		}

		// Mini Cart (Interactivity API) reads images[0].thumbnail only — must be a valid object.
		return array(
			(object) array(
				'id'        => 0,
				'src'       => $image_url,
				'thumbnail' => $image_url,
				'srcset'    => '',
				'sizes'     => '',
				'name'      => $alt,
				'alt'       => $alt,
			),
		);
	}

	/**
	 * Register store API extension.
	 */
	public function register_store_api_extension() {

		if (!function_exists( 'woocommerce_store_api_register_endpoint_data' )) {
			return;
		}

		$endpoints = array( 'cart', 'cart/items' );

		foreach ($endpoints as $endpoint) {
			woocommerce_store_api_register_endpoint_data(
				array(
					'endpoint' => $endpoint,
					'namespace' => 'cpbpwc',
					'data_callback' => function ( $cart_item ) {
						$product_id = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
						$cart_hash = isset( $cart_item['cpbpwc_hash'] ) ? sanitize_text_field( (string) $cart_item['cpbpwc_hash'] ) : '';
						$url = cpbpwc_get_image_url( $product_id, $cart_hash );
						$variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;
						$variation = ( !empty( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ) ? $cart_item['variation'] : array();
						$edit_url = $cart_hash ? cpbpwc_get_builder_edit_url( $product_id, $cart_hash, $variation_id, $variation ) : '';
						return array(
							'design_image_url' => !empty( $url ) ? $url : '',
							'design_hash'      => $cart_hash,
							'edit_url'         => $edit_url,
						);
					},
					'schema_callback' => function () {
						return array(
							'design_image_url' => array( 'type' => 'string' ),
							'design_hash'      => array( 'type' => 'string' ),
							'edit_url'         => array( 'type' => 'string' ),
						);
					},
				)
			);
		}
	}

	/**
	 * Orders the designed product
	 */
	public function order_design( $order ) {
		$items = $order->get_items();

		foreach ($items as $item_id => $item) {
			$product_id = $item->get_product_id();
			$existing_hash = $item->get_meta( 'cpbpwc_order', true );

			if (cpbpwc_is_enabled( $product_id ) && empty( $existing_hash )) {
				$cart_hash = cpbpwc_get_cart_hash();

				if ($cart_hash) {
					$item->add_meta_data( 'cpbpwc_order', $cart_hash, true );
					$item->save_meta_data();
				}
			}
		}

		cpbpwc_clear_cart_cookie();
	}

	/**
	 * Clears saved design when a cart line is removed.
	 *
	 * @param string   $cart_item_key Cart item key.
	 * @param \WC_Cart $cart          Cart object.
	 */
	public function on_cart_item_removed( $cart_item_key, $cart ) {
		if (!is_object( $cart ) || !isset( $cart->removed_cart_contents[ $cart_item_key ] )) {
			return;
		}

		$cart_item = $cart->removed_cart_contents[ $cart_item_key ];
		$product_id = isset( $cart_item['product_id'] ) ? absint( $cart_item['product_id'] ) : 0;

		if (!$product_id || !cpbpwc_is_enabled( $product_id )) {
			return;
		}

		$hash = '';
		if (!empty( $cart_item['cpbpwc_hash'] )) {
			$hash = cpbpwc_sanitize_design_hash( $cart_item['cpbpwc_hash'] );
		}

		if ('' === $hash) {
			$cookie_hash = cpbpwc_get_cart_hash();
			$hash = is_string( $cookie_hash ) ? cpbpwc_sanitize_design_hash( $cookie_hash ) : '';
		}

		if ('' !== $hash) {
			cpbpwc_delete_design_files( $product_id, $hash );
		}

		cpbpwc_clear_cart_cookie( $product_id );
		cpbpwc_clear_design_hash_cookie();
	}

	/**
	 * Upload Builder Image
	 */
	public function upload_builder_image() {

		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		if (!$token || !wp_verify_nonce( $token, 'cpbpwc-security' )) {
			wp_die( 'Security check failed.' );
		}

		if (isset( $_POST['image'] )) {
			$image_data = wp_unslash( $_POST['image'] );
			if ( ! is_string( $image_data ) ) {
				wp_send_json_error( array( 'message' => 'Invalid format' ), 400 );
			}

			// Handle data URLs (user uploaded images)
			if (preg_match( '/^data:image\/(png|jpeg|jpg|gif);base64,([A-Za-z0-9+\/=\s]+)$/s', $image_data, $matches )) {
				$decoded_image_data = base64_decode( str_replace( ' ', '+', $matches[2] ), true );
				$validated_image    = self::validate_image_bytes( $decoded_image_data );
				if ( false === $validated_image ) {
					wp_send_json_error( array( 'message' => __( 'Invalid image data', 'cpbpwc' ) ), 400 );
				}
				$cart_hash = cpbpwc_sanitize_design_hash( cpbpwc_get_cart_hash() );
				if ( $cart_hash && function_exists( 'cpbpwc_session_owns_design_hash' ) && ! cpbpwc_session_owns_design_hash( $cart_hash ) ) {
					$cart_hash = '';
				}
				if ( '' === $cart_hash && function_exists( 'cpbpwc_ensure_design_session_hash' ) ) {
					$upload_product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
					$cart_hash         = cpbpwc_ensure_design_session_hash( $upload_product_id );
				}
				if ( '' === $cart_hash ) {
					wp_send_json_error( array( 'message' => __( 'Invalid session', 'cpbpwc' ) ), 400 );
				}
				$upload_dir = wp_upload_dir();
				$upload_path = trailingslashit( $upload_dir['basedir'] ) . "cpbpwc/{$cart_hash}/";
				wp_mkdir_p( $upload_path );
				$png_sig  = "\x89PNG\r\n\x1a\n";
				$extension = ( substr( $validated_image, 0, strlen( $png_sig ) ) === $png_sig ) ? 'png' : 'jpeg';
				$filename = wp_unique_filename( $upload_path, uniqid( 'upload-', true ) . '.' . $extension );

				if (file_put_contents( $upload_path . $filename, $validated_image ) !== false) {
					$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
					$line_type  = isset( $_POST['line_type'] ) ? sanitize_key( wp_unslash( $_POST['line_type'] ) ) : 'user_clipart';
					if ( 'user_bg' !== $line_type ) {
						$line_type = 'user_clipart';
					}
					if ( function_exists( 'cpbpwc_remember_design_price_line' ) ) {
						cpbpwc_remember_design_price_line( $product_id, array( 'type' => $line_type ) );
					}
					wp_send_json_success( array( 'url' => trailingslashit( $upload_dir['baseurl'] ) . "cpbpwc/{$cart_hash}/{$filename}" ), 200 );
				} else {
					wp_send_json_error( array(), 403 );
				}

				die;
			}

			// If it's a normal URL (existing media / logo), we don't need to re-upload it.
			if (filter_var( $image_data, FILTER_VALIDATE_URL ) || strpos( $image_data, 'wp-content/' ) !== false) {
				$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
				$line_type  = isset( $_POST['line_type'] ) ? sanitize_key( wp_unslash( $_POST['line_type'] ) ) : 'clipart';
				$attachment_id = function_exists( 'cpbpwc_attachment_id_from_src' ) ? cpbpwc_attachment_id_from_src( $image_data ) : 0;
				if ( $product_id && function_exists( 'cpbpwc_remember_design_price_line' ) ) {
					if ( 'ai' === $line_type ) {
						cpbpwc_remember_design_price_line( $product_id, array( 'type' => 'ai' ) );
					} elseif ( $attachment_id && function_exists( 'cpbpwc_catalog_asset_price' ) ) {
						cpbpwc_remember_design_price_line(
							$product_id,
							array(
								'type' => in_array( $line_type, array( 'view', 'template' ), true ) ? $line_type : 'clipart',
								'id'   => $attachment_id,
							)
						);
					}
				}
				wp_send_json_success( array( 'message' => 'Skip upload for existing image.' ), 200 );
				die;
			}

			// Unknown format.
			wp_send_json_error( array( 'message' => 'Invalid format' ), 403 );
			die;
		}
	}

	/**
	 * Deletes Cookie when order is successfully placed
	 */
	public function delete_cookie_on_order() {
		if (is_checkout() && !empty( is_wc_endpoint_url( 'order-received' ) )) {
			?>
			<script type="text/javascript">
				jQuery(document).ready(function ($) {
					document.cookie = 'cpbpwc_cart=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
				});
			</script>
			<?php
		}
	}

	/**
	 * Sync design cookie when cart links include cpbpwc_hash.
	 */
	public function maybe_sync_design_hash_cookie() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if (!isset( $_GET['cpbpwc_hash'] )) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$hash = cpbpwc_sanitize_design_hash( wp_unslash( $_GET['cpbpwc_hash'] ) );

		if ( $hash && function_exists( 'cpbpwc_design_hash_is_locked' ) && cpbpwc_design_hash_is_locked( $hash ) ) {
			return;
		}

		if ( $hash && function_exists( 'cpbpwc_session_owns_design_hash' ) && cpbpwc_session_owns_design_hash( $hash ) ) {
			if ( function_exists( 'cpbpwc_session_register_design_hash' ) ) {
				cpbpwc_session_register_design_hash( $hash );
			}
			cpbpwc_set_design_hash_cookie( $hash );
		}
	}

	/**
	 * Send cart item links back to the builder with the saved design hash.
	 *
	 * @param string $permalink     Product permalink.
	 * @param array  $cart_item     Cart item.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public function filter_cart_item_permalink( $permalink, $cart_item, $cart_item_key ) {
		unset( $cart_item_key, $cart_item );

		// Keep default WooCommerce product permalink; customization editing uses append_cart_edit_design_link().
		return $permalink;
	}

	/**
	 * Add an explicit edit-design link below cart item names.
	 *
	 * @param string $name          Item name HTML.
	 * @param array  $cart_item     Cart item.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public function append_cart_edit_design_link( $name, $cart_item, $cart_item_key ) {
		unset( $cart_item_key );

		$product_id = isset( $cart_item['product_id'] ) ? absint( $cart_item['product_id'] ) : 0;
		$hash       = isset( $cart_item['cpbpwc_hash'] ) ? cpbpwc_sanitize_design_hash( $cart_item['cpbpwc_hash'] ) : '';

		if (!$product_id || !$hash || !cpbpwc_is_enabled( $product_id )) {
			return $name;
		}

		$variation_id = isset( $cart_item['variation_id'] ) ? absint( $cart_item['variation_id'] ) : 0;
		$variation    = ( !empty( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ) ? $cart_item['variation'] : array();
		$edit_url     = cpbpwc_get_builder_edit_url( $product_id, $hash, $variation_id, $variation );

		if (!$edit_url) {
			return $name;
		}

		$name .= '<div class="cpbpwc-cart-edit-design"><a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit customization', 'cpbpwc' ) . '</a></div>';

		return $name;
	}

	/**
	 * Whether this product instance is the live cart-line object (already priced via set_price).
	 *
	 * @param \WC_Product $product Product instance.
	 * @return bool
	 */
	private function is_cart_line_product_instance( $product ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( isset( $cart_item['data'] ) && $cart_item['data'] === $product ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Saved builder addon for a product (cart hash preferred over cookie).
	 *
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID.
	 * @return float
	 */
	private function get_saved_builder_addon_amount( $product_id, $variation_id = 0 ) {
		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );

		if ( ! $product_id || ! cpbpwc_is_enabled( $product_id ) ) {
			return 0.0;
		}

		$hash = function_exists( 'cpbpwc_resolve_design_hash' )
			? cpbpwc_resolve_design_hash( $product_id, $variation_id )
			: cpbpwc_get_cart_hash();

		if ( $hash ) {
			$addon = get_transient( "cpbpwc_product_price_{$hash}_{$product_id}" );
			if ( is_numeric( $addon ) && (float) $addon > 0 ) {
				return (float) $addon;
			}
		}

		// Fallback: derive addon from the priced cart line when the transient is missing.
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return 0.0;
		}

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$cart_product_id   = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
			$cart_variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;

			if ( $cart_product_id !== $product_id ) {
				continue;
			}
			if ( $variation_id > 0 && $cart_variation_id !== $variation_id ) {
				continue;
			}
			if ( empty( $cart_item['cpbpwc_hash'] ) || empty( $cart_item['data'] ) || ! is_a( $cart_item['data'], 'WC_Product' ) ) {
				continue;
			}

			$base_product = $cart_variation_id > 0 ? wc_get_product( $cart_variation_id ) : wc_get_product( $product_id );
			if ( ! $base_product ) {
				continue;
			}

			$catalog_base = (float) $base_product->get_price( 'edit' );
			$line_unit    = (float) $cart_item['data']->get_price( 'edit' );
			$derived      = $line_unit - $catalog_base;

			return $derived > 0 ? $derived : 0.0;
		}

		return 0.0;
	}

	/**
	 * Apply saved builder addon pricing directly to cart line items.
	 *
	 * @param \WC_Cart $cart Cart object.
	 */
	public function apply_builder_price_to_cart( $cart ) {
		if (is_admin() && !defined( 'DOING_AJAX' )) {
			return;
		}

		if (!$cart || !is_a( $cart, 'WC_Cart' )) {
			return;
		}

		foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
			if (empty( $cart_item['cpbpwc_hash'] ) || empty( $cart_item['data'] ) || !is_a( $cart_item['data'], 'WC_Product' )) {
				continue;
			}

			$product_id   = isset( $cart_item['product_id'] ) ? absint( $cart_item['product_id'] ) : 0;
			$variation_id = isset( $cart_item['variation_id'] ) ? absint( $cart_item['variation_id'] ) : 0;
			$hash         = cpbpwc_sanitize_design_hash( $cart_item['cpbpwc_hash'] );

			if (!$product_id || !$hash || !cpbpwc_is_enabled( $product_id )) {
				continue;
			}

			$addon = get_transient( "cpbpwc_product_price_{$hash}_{$product_id}" );
			if (!is_numeric( $addon )) {
				continue;
			}

			$base_product = $variation_id > 0 ? wc_get_product( $variation_id ) : wc_get_product( $product_id );
			if (!$base_product) {
				continue;
			}

			// Always start from catalog raw price so calculate_totals never stacks addon twice.
			$base_price = (float) $base_product->get_price( 'edit' );
			$cart_item['data']->set_price( $base_price + (float) $addon );
		}
	}

	/**
	 * Add variation cost
	 */
	public function add_variation_cost( $price, $product ) {
		// Cart line objects are priced by apply_builder_price_to_cart()->set_price() — do not stack.
		if ( $this->is_cart_line_product_instance( $product ) ) {
			return $price;
		}
		if (function_exists( 'is_cart' ) && is_cart()) {
			return $price;
		}
		if (function_exists( 'is_checkout' ) && is_checkout()) {
			return $price;
		}
		if (isset( $_GET['cpbpwc_advance_builder'] )) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $price;
		}

		$product_id = $product->get_id();
		$lookup_id = $product_id;
		$variation_id = 0;

		if (method_exists( $product, 'is_type' ) && $product->is_type( 'variation' )) {
			$parent_id = $product->get_parent_id();

			if ($parent_id) {
				$lookup_id = $parent_id;
				$variation_id = $product_id;
			}
		}

		$product_price = $this->get_saved_builder_addon_amount( $lookup_id, $variation_id );

		if ( $product_price > 0 ) {
			wc_delete_product_transients( $product_id );
			$price = (float) $price + $product_price;
		}

		return $price;
	}

	/**
	 * Force single-product price HTML to include the saved cart customization addon.
	 *
	 * @param string      $price_html Price HTML.
	 * @param \WC_Product $product    Product.
	 * @return string
	 */
	public function filter_single_product_price_html( $price_html, $product ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $price_html;
		}
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $price_html;
		}
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return $price_html;
		}
		if ( $this->is_cart_line_product_instance( $product ) ) {
			return $price_html;
		}
		if ( isset( $_GET['cpbpwc_advance_builder'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $price_html;
		}

		$lookup_id    = $product->get_id();
		$variation_id = 0;

		if ( method_exists( $product, 'is_type' ) && $product->is_type( 'variation' ) ) {
			$parent_id = $product->get_parent_id();
			if ( $parent_id ) {
				$lookup_id    = $parent_id;
				$variation_id = $product->get_id();
			}
		}

		$queried_id = (int) get_queried_object_id();
		if ( $queried_id && (int) $lookup_id !== $queried_id && (int) $product->get_id() !== $queried_id ) {
			return $price_html;
		}

		$addon = $this->get_saved_builder_addon_amount( $lookup_id, $variation_id );
		if ( $addon <= 0 ) {
			return $price_html;
		}

		$base = (float) $product->get_price( 'edit' );

		return wc_price( $base + $addon );
	}

	/**
	 * Give guests a WooCommerce session before the builder renders.
	 *
	 * Design hashes are recorded on the WooCommerce session, which WooCommerce only
	 * stores for guests once a session cookie exists (normally after the first add
	 * to cart). Without this, a first-time guest's own design was rejected on save
	 * ("This design session does not belong to you").
	 *
	 * @return void
	 */
	public function maybe_start_guest_session() {
		if ( is_admin() || wp_doing_ajax() || headers_sent() ) {
			return;
		}
		if ( ! function_exists( 'WC' ) || ! WC()->session || WC()->session->has_session() ) {
			return;
		}

		$product_id = 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing check.
		if ( isset( $_GET['cpbpwc_advance_builder'], $_GET['product_id'] ) ) {
			$product_id = absint( wp_unslash( $_GET['product_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} elseif ( function_exists( 'is_product' ) && is_product() ) {
			$product_id = (int) get_queried_object_id();
		}

		if ( ! $product_id || ! cpbpwc_is_enabled( $product_id ) ) {
			return;
		}

		WC()->session->set_customer_session_cookie( true );
	}

	/**
	 * Issue a fresh design hash owned by this session.
	 *
	 * Batch Designs keeps several designs per page, each needing its own hash.
	 * Saves only accept hashes the server issued, so the client asks for them here.
	 *
	 * @return void
	 */
	public function issue_design_hash() {
		if ( ! check_ajax_referer( 'cpbpwc-security', 'token', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'cpbpwc' ) ), 403 );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		if ( ! $product_id || ! cpbpwc_is_enabled( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product', 'cpbpwc' ) ), 400 );
		}

		if ( ! function_exists( 'WC' ) || ! WC()->session || ! function_exists( 'cpbpwc_session_register_design_hash' ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid session', 'cpbpwc' ) ), 400 );
		}

		// Guests need a session cookie, or the registered hash is lost after this request.
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}

		$hash = cpbpwc_sanitize_design_hash( wp_generate_password( 12, false, false ) );
		cpbpwc_session_register_design_hash( $hash );

		wp_send_json_success( array( 'hash' => $hash ) );
	}

	/**
	 * Keep advance-builder AJAX add-to-cart compatible with option/field validators on client sites.
	 * This only bypasses third-party validation for cpbpwc's own AJAX actions.
	 */
	public function allow_advance_builder_ajax_add_to_cart( $passed, $product_id, $quantity, $variation_id = 0, $variations = array(), $cart_item_data = array() ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce validation filter; only checks action name.
		$action = isset( $_POST['action'] ) ? sanitize_text_field( wp_unslash( $_POST['action'] ) ) : '';
		$is_cpbpwc_ajax = in_array( $action, array( 'cpbpwc-save-canvas', 'cpbpwc-add-existing-to-cart' ), true );
		if (!$is_cpbpwc_ajax) {
			return $passed;
		}

		$lookup_id = absint( $variation_id > 0 ? wp_get_post_parent_id( $variation_id ) : $product_id );
		if (!$lookup_id || !cpbpwc_is_enabled( $lookup_id )) {
			return $passed;
		}

		// Design flow already validated by cpbpwc before calling add_to_cart.
		wc_clear_notices();
		return true;
	}
}

\CustomProductBuilderProWC\Product::get_instance();
