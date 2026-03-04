<?php

namespace CustomProductBuilderWC;

final class Product {


	private static $_instance;

	/**
	 * Get single instance of class.
	 */
	public static function get_instance() {
		if (self::$_instance == null ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->add_actions();
	}

	/**
	 * Add actions and filters.
	 */
	public function add_actions() {
		add_action('wp', array( $this, 'load_designer' ));
		add_action('wp_ajax_cpbwc-save-canvas', array( $this, 'save_canvas' ));
		add_action('wp_ajax_nopriv_cpbwc-save-canvas', array( $this, 'save_canvas' ));
		add_action('wp_ajax_cpbwc-delete-canvas', array( $this, 'delete_canvas' ));
		add_action('wp_ajax_nopriv_cpbwc-delete-canvas', array( $this, 'delete_canvas' ));
		add_action('init', array( $this, 'set_cookie' ));
		
		// Store cart hash in cart item data.
		add_filter('woocommerce_add_cart_item_data', array( $this, 'add_design_to_cart_item' ), 10, 3);
		add_filter('woocommerce_get_cart_item_from_session', array( $this, 'load_design_data' ), 10, 2);
		
		// Transfer hash to order on checkout
		add_action('woocommerce_checkout_create_order_line_item', array( $this, 'save_design_to_order_item' ), 10, 4);
		add_action('woocommerce_checkout_order_created', array( $this, 'order_design' ));
		add_action('woocommerce_remove_cart_item', array( $this, 'update_cart' ), 10, 2);
		add_action('wp_footer', array( $this, 'delete_cookie_on_order' ));

		add_filter('woocommerce_cart_item_thumbnail', array( $this, 'get_designed_product_image' ), 10, 3);

		// Support Block-based checkouts
		add_filter('woocommerce_store_api_cart_item_data', array( $this, 'get_designed_product_image_blocks' ), 9999, 2);
		add_filter('woocommerce_store_api_cart_item_images', array( $this, 'get_designed_product_image_blocks_images' ), 9999, 2);
		add_action('woocommerce_store_api_register_endpoint_data', array( $this, 'register_store_api_extension' ));
	}

	/**
	 * Load designer.
	 */
	public function load_designer() {
		if (! is_product() || ! cpbwc_is_enabled() ) {
			return;
		}

		\CustomProductBuilderWC\ProductBuilder::load_front_scripts();

		add_action(
			'template_redirect', function () {
				remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 10);
				remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20);
				remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 30);
				remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 99);
				remove_action('woocommerce_product_thumbnails', 'woocommerce_show_product_thumbnails', 20);
				remove_action('woocommerce_product_thumbnails', 'woocommerce_show_product_thumbnails', 30);
				add_action('woocommerce_before_single_product_summary', array( $this, 'output_designer' ), 5);
			}
		);
		
		add_action('wp_footer', array( $this, 'output_designer' ));
		add_filter('woocommerce_single_product_image_thumbnail_html', array( $this, 'filter_designer' ), 10, 2);
	}

	/**
	 * Filter designer.
	 */
	public function filter_designer( $html, $post_thumbnail_id ) {
		return $this->render_designer($html, $post_thumbnail_id);
	}

	/**
	 * Output designer.
	 */
	public function output_designer() {
		echo wp_kses_post( $this->render_designer( '', 0 ) );
	}

	/**
	 * Render designer.
	 */
	public function render_designer( $html, $post_thumbnail_id ) {
		global $product;
		$product_id = is_object($product) ? $product->get_id() : get_the_ID();
		
		if (! $product_id ) {
			return $html;
		}

		$design_url = cpbwc_get_image_url($product_id);
		
		$extra_class = function_exists('wp_is_block_theme') && wp_is_block_theme() ? '' : 'images';
		$content = '<div class="woocommerce-product-gallery cpbwc-main-designer-container ' . $extra_class . '">';
		
		if ($design_url ) {
			$content .= '<div class="cpbwc-design-preview-mode" style="position: relative; display: inline-block; width: 100%;">';
			$content .= '<img src="' . $design_url . '" class="cpbwc-design-static-image" id="cpbwc-designed-static-img" style="width: 100%; height: auto; display: block;" />';
			$content .= '<div class="cpbwc-reset-cross" title="Redesign" data-product-id="' . $product_id . '" style="display: flex !important;">&times;</div>';
			$content .= '</div>';
			$content .= '<div id="product-designer" style="display: none !important;"></div>';
		} else {
			$content .= '<div id="product-designer"></div>';
		}
		
		$content .= '</div>';

		return apply_filters('cpbwc_f_designer_html', $content);
	}

	/**
	 * Save canvas.
	 */
	public function save_canvas() {
		if (isset($_POST['action']) && $_POST['action'] == 'cpbwc-save-canvas' ) {
			if (! check_ajax_referer('cpbwc-security', 'token', false) ) {
				wp_send_json_error('Invalid security token', 403);
			}

			$product_id = sanitize_text_field($_POST['product_id']);

			if (! cpbwc_is_enabled($product_id) ) {
				wp_send_json_error('Builder not enabled', 403);
			}

			$image_url = $_POST['image_url'];
			$cart_hash = cpbwc_set_new_cart_hash();

			cpbwc_save_cart($product_id);
			$upload_base = wp_upload_dir()['basedir'];
			$upload_dir = $upload_base . DIRECTORY_SEPARATOR . 'cpbwc';

			if (! file_exists($upload_dir) ) {
				wp_mkdir_p($upload_dir);
			}

			$upload_path = $upload_dir . DIRECTORY_SEPARATOR;

			$ext = '.jpeg';
			if (strpos($image_url, 'data:image/png') !== false ) {
				$ext = '.png';
			}
			
			$filename = "{$cart_hash}-{$product_id}{$ext}";
			$img = str_replace('data:image/png;base64,', '', $image_url);
			$img = str_replace(' ', '+', $img);
			$decoded = base64_decode($img);
			$upload_file = file_put_contents($upload_path . $filename, $decoded);

			if ($upload_file ) {
				wp_send_json_success(array(), 200);
			} else {
				wp_send_json_error(array(), 403);
			}
		}
	}

	/**
	 * Delete canvas.
	 */
	public function delete_canvas() {
		if (isset($_POST['action']) && $_POST['action'] == 'cpbwc-delete-canvas' ) {
			if (! check_ajax_referer('cpbwc-security', 'token', false) ) {
				wp_send_json_error('Invalid security token', 403);
			}

			$product_id = sanitize_text_field($_POST['product_id']);
			$cart_hash = cpbwc_get_cart_hash();

			if ($cart_hash && $product_id ) {
				$upload_base = wp_upload_dir()['basedir'];
				$upload_dir = $upload_base . DIRECTORY_SEPARATOR . 'cpbwc';
				
				$extensions = array( '.jpeg', '.png' );
				$deleted = false;

				foreach ( $extensions as $ext ) {
					$file_path = $upload_dir . DIRECTORY_SEPARATOR . "{$cart_hash}-{$product_id}{$ext}";
					if (file_exists($file_path) ) {
						if (@unlink($file_path) ) {
							$deleted = true;
						}
					}
				}

				// Remove cart items for this product
				$cart_items_removed = false;
				if (function_exists('WC') && WC()->cart ) {
					$cart = WC()->cart;
					$cart_items = $cart->get_cart();
					
					foreach ( $cart_items as $cart_item_key => $cart_item ) {
						$cart_product_id = isset($cart_item['product_id']) ? $cart_item['product_id'] : 0;
						$cart_variation_id = isset($cart_item['variation_id']) ? $cart_item['variation_id'] : 0;
						
						// Remove if product ID matches or variation ID matches
						if ($cart_product_id == $product_id || $cart_variation_id == $product_id ) {
							$cart->remove_cart_item($cart_item_key);
							$cart_items_removed = true;
						}
					}
					
					// Calculate cart totals after removal
					if ($cart_items_removed ) {
						$cart->calculate_totals();
					}
				}

				if ($deleted ) {
					// Set a new hash so the next design gets its own file and cart line.
					cpbwc_set_new_cart_hash();
					wp_send_json_success(
						array( 
							'message' => 'Design deleted',
							'cart_removed' => $cart_items_removed
						), 200 
					);
				} else {
					wp_send_json_error(array( 'message' => 'File not found' ), 404);
				}
			}
			
			wp_send_json_error(array( 'message' => 'Invalid parameters' ), 400);
		}
	}

	/**
	 * Set cookie.
	 */
	public function set_cookie() {
		if (! isset($_COOKIE['cpbwc_cart']) ) {
			$cart_hash = wp_generate_password(12, false, false);
			setcookie('cpbwc_cart', $cart_hash, time() + 86400, '/');
			$_COOKIE['cpbwc_cart'] = $cart_hash;
		}
	}

	/**
	 * Get designed product image.
	 */
	public function get_designed_product_image( $image, $cart_item, $cart_item_key ) {
		$product_id = isset($cart_item['product_id']) ? $cart_item['product_id'] : 0;
		$item_hash = isset($cart_item['cpbwc_hash']) ? $cart_item['cpbwc_hash'] : '';

		if ($product_id && cpbwc_is_enabled($product_id) ) {
			$image_url = cpbwc_get_image_url($product_id, $item_hash);
			
			if ($image_url ) {
				$image = "<img src='{$image_url}' />";
			}
		}

		return $image;
	}

	/**
	 * Get designed product image blocks.
	 */
	public function get_designed_product_image_blocks( $data, $cart_item ) {
		$product_id = isset($cart_item['product_id']) ? $cart_item['product_id'] : 0;
		if ($product_id && cpbwc_is_enabled($product_id) ) {
			$image_url = cpbwc_get_image_url($product_id);
			if ($image_url ) {
				$data['thumbnail'] = $image_url;
				$data['src'] = $image_url;
				$data['image'] = $image_url;

				if (! isset($data['extensions'])) {
$data['extensions'] = array();
				}
				$data['extensions']['cpbwc'] = array( 'design_image_url' => $image_url );
			}
		}
		return $data;
	}

	/**
	 * Get designed product image blocks images.
	 */
	public function get_designed_product_image_blocks_images( $images, $cart_item ) {
		$product_id = isset($cart_item['product_id']) ? $cart_item['product_id'] : 0;

		if ($product_id && cpbwc_is_enabled($product_id) ) {
			$image_url = cpbwc_get_image_url($product_id);

			if ($image_url ) {

				if (!empty($images) && isset($images[0]) ) {

					if (is_object($images[0]) ) { 
						$images[0]->src = $image_url; 
						$images[0]->thumbnail = $image_url; 
					} else { 
						$images[0]['src'] = $image_url; 
						$images[0]['thumbnail'] = $image_url; 
					}

				} else {
					$images = array(
						array(
							'id' => 0,
							'src' => $image_url,
							'thumbnail' => $image_url
						)
					);
				}
			}
		}

		return $images;
	}

	/**
	 * Register store API extension.
	 */
	public function register_store_api_extension() {
		if (! function_exists('woocommerce_store_api_register_endpoint_data') ) {
			return;
		}

		$endpoints = array( 'cart', 'cart/items' );
		
		foreach ( $endpoints as $endpoint ) {
			woocommerce_store_api_register_endpoint_data(
				array(
					'endpoint'        => $endpoint,
					'namespace'       => 'cpbwc',
					'data_callback'   => function ( $cart_item ) {
						 $url = cpbwc_get_image_url($cart_item['product_id']);
						 return array( 'design_image_url' => $url ? esc_url($url) : '' );
					},
					'schema_callback' => function () {
						return array( 'design_image_url' => array( 'type' => 'string' ) );
					},
				) 
			);
		}
	}

	/**
	 * Get store API cart item extension data.
	 */
	public function get_store_api_cart_item_extension_data( $cart_item ) {
		$product_id = isset($cart_item['product_id']) ? $cart_item['product_id'] : 0;
		$variation_id = isset($cart_item['variation_id']) ? $cart_item['variation_id'] : 0;
		
		$hash = '';
		if (isset($cart_item['cpbwc_hash']) ) {
			$hash = $cart_item['cpbwc_hash'];
		} elseif (isset($cart_item['data']) && is_array($cart_item['data']) && isset($cart_item['data']['cpbwc_hash']) ) {
			$hash = $cart_item['data']['cpbwc_hash'];
		}
		
		if (empty($hash) ) {
			$hash = cpbwc_get_cart_hash();
		}

		$search_id = $variation_id ? $variation_id : $product_id;

		if ($search_id && cpbwc_is_enabled($product_id) ) {
			$image_url = cpbwc_get_image_url($search_id, $hash);
			
			if (!$image_url && $variation_id ) {
				$image_url = cpbwc_get_image_url($product_id, $hash);
			}

			if ($image_url ) {
				return array(
					'design_image_url' => $image_url,
				);
			}
		}
		return array(
			'design_image_url' => '',
		);
	}

	/**
	 * Get store API cart item extension schema.
	 */
	public function get_store_api_cart_item_extension_schema() {
		return array(
			'design_image_url' => array(
				'description' => __('Custom design image URL', 'cpbwc'),
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		);
	}

	/**
	 * Add design to cart item.
	 */
	public function add_design_to_cart_item( $cart_item_data, $product_id, $variation_id ) {
		if (cpbwc_is_enabled($product_id) ) {
			$cart_hash = cpbwc_get_cart_hash();
			
			if ($cart_hash ) {
				$cart_item_data['cpbwc_hash'] = $cart_hash;
			}
		}
		
		return $cart_item_data;
	}

	/**
	 * Load design data.
	 */
	public function load_design_data( $cart_item, $values ) {
		if (isset($values['cpbwc_hash']) ) {
			$cart_item['cpbwc_hash'] = $values['cpbwc_hash'];
		}
		
		return $cart_item;
	}

	/**
	 * Save design to order item.
	 */
	public function save_design_to_order_item( $item, $cart_item_key, $values, $order ) {
		if (isset($values['cpbwc_hash']) ) {
			$item->add_meta_data('cpbwc_order', $values['cpbwc_hash'], true);
		}
		
		return $item;
	}

		/**
		 * Orders the designed product (legacy/fallback method)
		 */
	public function order_design( $order ) {
		$items = $order->get_items();

		foreach ( $items as $item_id => $item ) {
			$product_id = $item->get_product_id();
			
			$existing_hash = $item->get_meta('cpbwc_order', true);
			
			if (cpbwc_is_enabled($product_id) && empty($existing_hash) ) {
				$cart_hash = cpbwc_get_cart_hash();
				
				if ($cart_hash ) {
					$item->add_meta_data('cpbwc_order', $cart_hash, true);
					$item->save_meta_data();
				}
			}
		}
		cpbwc_clear_cart_cookie();
	}

	/**
	 * Update cart.
	 */
	public function update_cart( $cart_item_key, $cart ) {
		$product_id = $cart->cart_contents[ $cart_item_key ]['product_id'];
		$cart_hash = cpbwc_get_cart_hash();

		if (cpbwc_is_enabled($product_id) ) {
			cpbwc_clear_cart_cookie();
		}
	}

	/**
	 * Deletes Cookie when order is successfully placed
	 */
	public function delete_cookie_on_order() {
		if (is_checkout() && !empty(is_wc_endpoint_url('order-received')) ) {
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