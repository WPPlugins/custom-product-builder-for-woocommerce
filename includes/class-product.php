<?php
/**
 * Front-end product designer, cart integration, and AJAX canvas handlers.
 *
 * @package CustomProductBuilderWC
 */

namespace CustomProductBuilderWC;

/**
 * WooCommerce product designer integration.
 */
final class Product {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance;

	/**
	 * Whether the designer markup has been output this request.
	 *
	 * @var bool
	 */
	private static $designer_rendered = false;

	/**
	 * Get single instance of class.
	 *
	 * @return self
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @return void
	 */
	public function __construct() {
		$this->add_actions();
	}

	/**
	 * Add actions and filters.
	 *
	 * @return void
	 */
	public function add_actions() {
		add_action( 'wp', array( $this, 'load_designer' ) );
		add_action( 'wp_ajax_cpbwc-save-canvas', array( $this, 'save_canvas' ) );
		add_action( 'wp_ajax_nopriv_cpbwc-save-canvas', array( $this, 'save_canvas' ) );
		add_action( 'wp_ajax_cpbwc-delete-canvas', array( $this, 'delete_canvas' ) );
		add_action( 'wp_ajax_nopriv_cpbwc-delete-canvas', array( $this, 'delete_canvas' ) );
		add_action( 'init', array( $this, 'set_cookie' ) );

		// Store cart hash in cart item data.
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_design_to_cart_item' ), 10, 3 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'load_design_data' ), 10, 2 );

		// Transfer hash to order on checkout.
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_design_to_order_item' ), 10, 4 );
		add_action( 'woocommerce_checkout_order_created', array( $this, 'order_design' ) );
		add_action( 'woocommerce_remove_cart_item', array( $this, 'update_cart' ), 10, 2 );
		add_action( 'wp_footer', array( $this, 'delete_cookie_on_order' ) );

		add_filter( 'woocommerce_cart_item_thumbnail', array( $this, 'get_designed_product_image' ), 10, 3 );

		// Support Block-based checkouts.
		add_filter( 'woocommerce_store_api_cart_item_data', array( $this, 'get_designed_product_image_blocks' ), 9999, 2 );
		add_filter( 'woocommerce_store_api_cart_item_images', array( $this, 'get_designed_product_image_blocks_images' ), 9999, 2 );
		add_action( 'woocommerce_store_api_register_endpoint_data', array( $this, 'register_store_api_extension' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'add_notices_to_cart_fragments' ) );
		add_action( 'woocommerce_ajax_added_to_cart', array( $this, 'queue_ajax_add_to_cart_notice' ), 5 );
	}

	/**
	 * Queue the green success notice for AJAX add-to-cart (WC 10.6+ skips this when redirect is off).
	 *
	 * @param int $product_id Product ID added to the cart.
	 *
	 * @return void
	 */
	public function queue_ajax_add_to_cart_notice( $product_id ) {
		if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			return;
		}

		$quantity = 1;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies add-to-cart AJAX nonce before this hook runs.
		if ( isset( $_POST['quantity'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce verifies nonce; wc_stock_amount() sanitizes quantity.
			$quantity = wc_stock_amount( wp_unslash( $_POST['quantity'] ) );
		}

		wc_add_to_cart_message( array( absint( $product_id ) => $quantity ), true );
	}

	/**
	 * Include WooCommerce success/error notices in AJAX cart fragments.
	 *
	 * @param array $fragments Cart fragment HTML keyed by selector.
	 *
	 * @return array
	 */
	public function add_notices_to_cart_fragments( $fragments ) {
		if ( ! function_exists( 'woocommerce_output_all_notices' ) ) {
			return $fragments;
		}

		ob_start();
		woocommerce_output_all_notices();
		$html = ob_get_clean();

		if ( $html && trim( wp_strip_all_tags( $html ) ) !== '' ) {
			$fragments['div.woocommerce-notices-wrapper'] = $html;
		}

		return $fragments;
	}

	/**
	 * Load designer.
	 *
	 * @return void
	 */
	public function load_designer() {
		if ( ! is_product() || ! cpbwc_is_enabled() ) {
			return;
		}

		\CustomProductBuilderWC\ProductBuilder::load_front_scripts();

		add_action(
			'template_redirect',
			function () {
				remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 10 );
				remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
				remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 30 );
				remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 99 );
				remove_action( 'woocommerce_product_thumbnails', 'woocommerce_show_product_thumbnails', 20 );
				remove_action( 'woocommerce_product_thumbnails', 'woocommerce_show_product_thumbnails', 30 );
				add_action( 'woocommerce_before_single_product_summary', array( $this, 'output_designer' ), 5 );
			}
		);

		add_action( 'wp_footer', array( $this, 'output_designer' ) );
		add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'filter_designer' ), 10, 2 );
	}

	/**
	 * Filter designer.
	 *
	 * @param string $html               Product image HTML.
	 * @param int    $post_thumbnail_id  Attachment ID for the thumbnail.
	 *
	 * @return string
	 */
	public function filter_designer( $html, $post_thumbnail_id ) {
		return $this->render_designer( $html, $post_thumbnail_id );
	}

	/**
	 * Output designer.
	 *
	 * @return void
	 */
	public function output_designer() {
		if ( self::$designer_rendered ) {
			return;
		}
		self::$designer_rendered = true;
		echo wp_kses_post( $this->render_designer( '', 0 ) );
	}

	/**
	 * Render designer.
	 *
	 * @param string $html               Product image HTML.
	 * @param int    $post_thumbnail_id  Attachment ID for the thumbnail.
	 *
	 * @return string
	 */
	public function render_designer( $html, $post_thumbnail_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		global $product;
		$product_id = is_object( $product ) ? $product->get_id() : get_the_ID();

		if ( ! $product_id ) {
			return $html;
		}

		$design_url = cpbwc_get_image_url( $product_id );

		$extra_class = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ? '' : 'images';
		$content     = '<div class="woocommerce-product-gallery cpbwc-main-designer-container cpbwc-is-loading ' . $extra_class . '">';
		$content    .= $this->render_designer_skeleton();

		if ( $design_url ) {
			$content .= '<div class="cpbwc-design-preview-mode" style="position: relative; display: inline-block; width: 100%;">';
			$content .= '<img src="' . $design_url . '" class="cpbwc-design-static-image" id="cpbwc-designed-static-img" style="width: 100%; height: auto; display: block;" />';
			$content .= '<div class="cpbwc-reset-cross" title="Redesign" data-product-id="' . $product_id . '">&times;</div>';
			$content .= '</div>';
			$content .= '<div id="product-designer" class="cpbwc-hidden"></div>';
		} else {
			$content .= '<div id="product-designer"></div>';
		}

		$content .= '</div>';

		return apply_filters( 'cpbwc_f_designer_html', $content );
	}

	/**
	 * Skeleton placeholder shown while the designer UI is loading.
	 *
	 * @return string
	 */
	private function render_designer_skeleton() {
		$thumbs = '';
		for ( $i = 0; $i < 4; $i++ ) {
			$thumbs .= '<div class="cpbwc-skeleton-block cpbwc-skeleton-thumb" aria-hidden="true"></div>';
		}

		$assets = '';
		for ( $i = 0; $i < 5; $i++ ) {
			$assets .= '<div class="cpbwc-skeleton-block cpbwc-skeleton-asset" aria-hidden="true"></div>';
		}

		return '<div class="cpbwc-designer-skeleton" aria-busy="true" aria-label="' . esc_attr__( 'Loading designer', 'cpbwc' ) . '">'
			. '<div class="cpbwc-skeleton-grid">'
			. '<div class="cpbwc-skeleton-sidebar">' . $thumbs . '</div>'
			. '<div class="cpbwc-skeleton-preview-wrap">'
			. '<div class="cpbwc-skeleton-block cpbwc-skeleton-preview" aria-hidden="true"></div>'
			. '</div>'
			. '<div class="cpbwc-skeleton-assets">' . $assets . '</div>'
			. '</div>'
			. '</div>';
	}

	/**
	 * Save canvas.
	 *
	 * @return void
	 */
	public function save_canvas() {
		if ( isset( $_POST['action'] ) && 'cpbwc-save-canvas' === $_POST['action'] ) {
			if ( ! check_ajax_referer( 'cpbwc-security', 'token', false ) ) {
				wp_send_json_error( 'Invalid security token', 403 );
			}

			if ( ! isset( $_POST['product_id'], $_POST['image_url'] ) ) {
				wp_send_json_error( 'Missing required fields', 400 );
			}

			$product_id = sanitize_text_field( wp_unslash( $_POST['product_id'] ) );
			$image_url  = sanitize_text_field( wp_unslash( $_POST['image_url'] ) );

			if ( ! cpbwc_is_enabled( $product_id ) ) {
				wp_send_json_error( 'Builder not enabled', 403 );
			}

			$cart_hash = cpbwc_get_cart_hash();
			if ( ! $cart_hash ) {
				$cart_hash = cpbwc_set_new_cart_hash();
			} else {
				setcookie( 'cpbwc_cart', $cart_hash, time() + 86400, '/' );
				$_COOKIE['cpbwc_cart'] = $cart_hash;
			}

			cpbwc_save_cart( $product_id );
			$upload_base = wp_upload_dir()['basedir'];
			$upload_dir  = $upload_base . DIRECTORY_SEPARATOR . 'cpbwc';

			if ( ! file_exists( $upload_dir ) ) {
				wp_mkdir_p( $upload_dir );
			}

			$upload_path = $upload_dir . DIRECTORY_SEPARATOR;

			$ext = '.jpeg';
			if ( strpos( $image_url, 'data:image/png' ) !== false ) {
				$ext = '.png';
			}

			$filename    = "{$cart_hash}-{$product_id}{$ext}";
			$img         = str_replace( 'data:image/png;base64,', '', $image_url );
			$img         = str_replace( ' ', '+', $img );
			$decoded     = base64_decode( $img, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$file_path   = $upload_path . $filename;
			$upload_file = false;

			if ( false !== $decoded ) {
				global $wp_filesystem;

				if ( empty( $wp_filesystem ) ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
					WP_Filesystem();
				}

				if ( $wp_filesystem ) {
					$upload_file = $wp_filesystem->put_contents( $file_path, $decoded, FS_CHMOD_FILE );
				}
			}

			if ( $upload_file ) {
				wp_send_json_success(
					array(
						'cart_hash' => $cart_hash,
					),
					200
				);
			} else {
				wp_send_json_error( array(), 403 );
			}
		}
	}

	/**
	 * Delete canvas.
	 *
	 * @return void
	 */
	public function delete_canvas() {
		if ( isset( $_POST['action'] ) && 'cpbwc-delete-canvas' === $_POST['action'] ) {
			if ( ! check_ajax_referer( 'cpbwc-security', 'token', false ) ) {
				wp_send_json_error( 'Invalid security token', 403 );
			}

			if ( ! isset( $_POST['product_id'] ) ) {
				wp_send_json_error( array( 'message' => 'Invalid parameters' ), 400 );
			}

			$product_id = sanitize_text_field( wp_unslash( $_POST['product_id'] ) );
			$cart_hash  = cpbwc_get_cart_hash();

			if ( $cart_hash && $product_id ) {
				$upload_base = wp_upload_dir()['basedir'];
				$upload_dir  = $upload_base . DIRECTORY_SEPARATOR . 'cpbwc';

				$extensions = array( '.jpeg', '.png' );
				$deleted    = false;

				foreach ( $extensions as $ext ) {
					$file_path = $upload_dir . DIRECTORY_SEPARATOR . "{$cart_hash}-{$product_id}{$ext}";
					if ( file_exists( $file_path ) ) {
						wp_delete_file( $file_path );
						if ( ! file_exists( $file_path ) ) {
							$deleted = true;
						}
					}
				}

				// Remove cart items for this product.
				$cart_items_removed = false;
				if ( function_exists( 'WC' ) && WC()->cart ) {
					$cart       = WC()->cart;
					$cart_items = $cart->get_cart();

					foreach ( $cart_items as $cart_item_key => $cart_item ) {
						$cart_product_id   = isset( $cart_item['product_id'] ) ? $cart_item['product_id'] : 0;
						$cart_variation_id = isset( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : 0;

						// Remove if product ID matches or variation ID matches.
						if ( (int) $cart_product_id === (int) $product_id || (int) $cart_variation_id === (int) $product_id ) {
							$cart->remove_cart_item( $cart_item_key );
							$cart_items_removed = true;
						}
					}

					// Calculate cart totals after removal.
					if ( $cart_items_removed ) {
						$cart->calculate_totals();
					}
				}

				if ( $deleted ) {
					// Set a new hash so the next design gets its own file and cart line.
					cpbwc_set_new_cart_hash();
					wp_send_json_success(
						array(
							'message'      => 'Design deleted',
							'cart_removed' => $cart_items_removed,
						),
						200
					);
				} else {
					wp_send_json_error( array( 'message' => 'File not found' ), 404 );
				}
			}

			wp_send_json_error( array( 'message' => 'Invalid parameters' ), 400 );
		}
	}

	/**
	 * Set cookie.
	 *
	 * @return void
	 */
	public function set_cookie() {
		if ( ! isset( $_COOKIE['cpbwc_cart'] ) ) {
			$cart_hash = wp_generate_password( 12, false, false );
			setcookie( 'cpbwc_cart', $cart_hash, time() + 86400, '/' );
			$_COOKIE['cpbwc_cart'] = $cart_hash;
		}
	}

	/**
	 * Get designed product image.
	 *
	 * @param string $image          Cart item thumbnail HTML.
	 * @param array  $cart_item      Cart item data.
	 * @param string $cart_item_key  Cart item key.
	 *
	 * @return string
	 */
	public function get_designed_product_image( $image, $cart_item, $cart_item_key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$image_url = cpbwc_get_cart_item_design_url( $cart_item );

		if ( $image_url ) {
			$image = '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr__( 'Custom Design', 'cpbwc' ) . '" />';
		}

		return $image;
	}

	/**
	 * Get designed product image blocks.
	 *
	 * @param array $data       Store API cart item data.
	 * @param array $cart_item  Cart item data.
	 *
	 * @return array
	 */
	public function get_designed_product_image_blocks( $data, $cart_item ) {
		$image_url = cpbwc_get_cart_item_design_url( $cart_item );

		if ( $image_url ) {
			$data['thumbnail'] = $image_url;
			$data['src']       = $image_url;
			$data['image']     = $image_url;

			if ( ! isset( $data['extensions'] ) ) {
				$data['extensions'] = array();
			}
			$data['extensions']['cpbwc'] = array( 'design_image_url' => esc_url( $image_url ) );
		}

		return $data;
	}

	/**
	 * Get designed product image blocks images.
	 *
	 * @param array $images     Store API cart item images.
	 * @param array $cart_item  Cart item data.
	 *
	 * @return array
	 */
	public function get_designed_product_image_blocks_images( $images, $cart_item ) {
		$image_url = cpbwc_get_cart_item_design_url( $cart_item );

		if ( $image_url ) {
			$images = cpbwc_apply_design_to_cart_images( $images, $image_url );
		}

		return $images;
	}

	/**
	 * Register store API extension.
	 *
	 * @return void
	 */
	public function register_store_api_extension() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'cart-item',
				'namespace'       => 'cpbwc',
				'data_callback'   => array( $this, 'get_store_api_cart_item_extension_data' ),
				'schema_callback' => array( $this, 'get_store_api_cart_item_extension_schema' ),
			)
		);
	}

	/**
	 * Get store API cart item extension data.
	 *
	 * @param array $cart_item Cart item data.
	 *
	 * @return array
	 */
	public function get_store_api_cart_item_extension_data( $cart_item ) {
		$image_url = cpbwc_get_cart_item_design_url( $cart_item );

		return array(
			'design_image_url' => $image_url ? esc_url( $image_url ) : '',
		);
	}

	/**
	 * Get store API cart item extension schema.
	 *
	 * @return array
	 */
	public function get_store_api_cart_item_extension_schema() {
		return array(
			'design_image_url' => array(
				'description' => __( 'Custom design image URL', 'cpbwc' ),
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		);
	}

	/**
	 * Add design to cart item.
	 *
	 * @param array $cart_item_data Cart item data to add.
	 * @param int   $product_id     Product ID.
	 * @param int   $variation_id   Variation ID.
	 *
	 * @return array
	 */
	public function add_design_to_cart_item( $cart_item_data, $product_id, $variation_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( cpbwc_is_enabled( $product_id ) ) {
			$cart_hash = cpbwc_get_cart_hash();

			if ( $cart_hash ) {
				$cart_item_data['cpbwc_hash'] = $cart_hash;
			}
		}

		return $cart_item_data;
	}

	/**
	 * Load design data.
	 *
	 * @param array $cart_item Cart item data.
	 * @param array $values    Session values for the cart item.
	 *
	 * @return array
	 */
	public function load_design_data( $cart_item, $values ) {
		if ( isset( $values['cpbwc_hash'] ) ) {
			$cart_item['cpbwc_hash'] = $values['cpbwc_hash'];
		}

		return $cart_item;
	}

	/**
	 * Save design to order item.
	 *
	 * @param \WC_Order_Item_Product $item          Order line item.
	 * @param string                 $cart_item_key Cart item key.
	 * @param array                  $values        Cart item values.
	 * @param \WC_Order              $order         Order object.
	 *
	 * @return \WC_Order_Item_Product
	 */
	public function save_design_to_order_item( $item, $cart_item_key, $values, $order ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( isset( $values['cpbwc_hash'] ) ) {
			$item->add_meta_data( 'cpbwc_order', $values['cpbwc_hash'], true );
		}

		return $item;
	}

	/**
	 * Orders the designed product (legacy/fallback method).
	 *
	 * @param \WC_Order $order Order object.
	 *
	 * @return void
	 */
	public function order_design( $order ) {
		$items = $order->get_items();

		foreach ( $items as $item_id => $item ) {
			$product_id = $item->get_product_id();

			$existing_hash = $item->get_meta( 'cpbwc_order', true );

			if ( cpbwc_is_enabled( $product_id ) && empty( $existing_hash ) ) {
				$cart_hash = cpbwc_get_cart_hash();

				if ( $cart_hash ) {
					$item->add_meta_data( 'cpbwc_order', $cart_hash, true );
					$item->save_meta_data();
				}
			}
		}
		cpbwc_clear_cart_cookie();
	}

	/**
	 * Update cart.
	 *
	 * @param string   $cart_item_key Cart item key being removed.
	 * @param \WC_Cart $cart          Cart object.
	 *
	 * @return void
	 */
	public function update_cart( $cart_item_key, $cart ) {
		$product_id = $cart->cart_contents[ $cart_item_key ]['product_id'];
		$cart_hash  = cpbwc_get_cart_hash();

		if ( cpbwc_is_enabled( $product_id ) ) {
			cpbwc_clear_cart_cookie();
		}
	}

	/**
	 * Deletes Cookie when order is successfully placed.
	 *
	 * @return void
	 */
	public function delete_cookie_on_order() {
		if ( is_checkout() && ! empty( is_wc_endpoint_url( 'order-received' ) ) ) {
			?>
			<script type="text/javascript">
				jQuery(document).ready(function($) {
					document.cookie = 'cpbwc_cart=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
				});
			</script>
			<?php
		}
	}
}

\CustomProductBuilderWC\Product::get_instance();
