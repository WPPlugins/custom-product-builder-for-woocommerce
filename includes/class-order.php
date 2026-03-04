<?php

namespace CustomProductBuilderWC;

class Order {


	private static $_instance;

	/**
	 * Gets Instance
	 */
	public static function get_instance() {
		if (self::$_instance == null ) {
			self::$_instance = new self();
		}

		return self::$_instance;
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
		add_filter('woocommerce_admin_order_item_thumbnail', array( $this, 'ordered_image' ), 10, 3);
		add_filter('woocommerce_order_item_thumbnail', array( $this, 'ordered_image' ), 10, 3);
		add_filter('woocommerce_email_order_item_thumbnail', array( $this, 'ordered_image' ), 10, 3);
		add_action('woocommerce_order_item_meta_end', array( $this, 'display_design_in_order' ), 10, 4);
		add_action('woocommerce_after_order_itemmeta', array( $this, 'display_design_in_admin_order' ), 10, 3);
		add_filter('woocommerce_hidden_order_itemmeta', array( $this, 'hide_design_meta' ));
		add_filter('woocommerce_order_item_display_meta_key', array( $this, 'hide_design_meta_key' ), 10, 3);
		add_filter('woocommerce_order_item_display_meta_value', array( $this, 'hide_design_meta_value' ), 10, 3);
		add_filter('woocommerce_order_item_get_formatted_meta_data', array( $this, 'remove_design_meta_from_display' ), 10, 2);
		
		if (! is_admin() && ! ( defined('REST_REQUEST') && REST_REQUEST ) ) {
			add_filter('woocommerce_order_item_name', array( $this, 'add_design_to_order_item_name' ), 10, 2);
		}
	}

	/**
	 * Get design image URL for order item
	 */
	private function get_design_image_url( $item_id, $product_id ) {
		if (function_exists('cpbwc_get_order_item_design_url') ) {
			return cpbwc_get_order_item_design_url($item_id, $product_id);
		}

		return false;
	}

	/**
	 * Show Ordered image to order item thumbnail
	 */
	public function ordered_image( $image, $item_id = null, $item = null ) {
		if (is_object($item_id) && is_callable(array( $item_id, 'get_product_id' )) ) {
			$item = $item_id;
			$item_id = is_callable(array( $item, 'get_id' )) ? $item->get_id() : null;
		}

		if (! is_object($item) || ! is_callable(array( $item, 'get_product_id' )) ) {
			return $image;
		}

		$product_id = $item->get_product_id();

		if (function_exists('cpbwc_is_enabled') && cpbwc_is_enabled($product_id) ) {
			$image_url = $this->get_design_image_url($item_id, $product_id);
		   
			if ($image_url ) {
				if (is_admin() ) {
					add_filter('woocommerce_admin_html_order_item_class', array( $this, 'add_class' ));
				}
				$image = "<img src='" . esc_url($image_url) . "' alt='" . esc_attr__('Custom Design', 'custom-product-builder-wc') . "' style='max-width: 60px; height: auto; border-radius: 4px;' />";
			}
		}

		return $image;
	}

	/**
	 * Adds design image after product name in order details and emails
	 */
	public function add_design_to_order_item_name( $item_name, $item ) {
		if (! is_object($item) || ! is_callable(array( $item, 'get_product_id' )) || ! is_callable(array( $item, 'get_id' )) ) {
			return $item_name;
		}

		$product_id = $item->get_product_id();
		$item_id = $item->get_id();

		if (function_exists('cpbwc_is_enabled') && cpbwc_is_enabled($product_id) ) {
			$image_url = $this->get_design_image_url($item_id, $product_id);

			if ($image_url ) {
				$item_name .= '<br/><div class="cpbwc-order-item-design-preview" style="margin-top: 5px;">';
				$item_name .= '<img src="' . esc_url($image_url) . '" alt="' . esc_attr__('Custom Design Preview', 'custom-product-builder-wc') . '" style="max-width: 100px; height: auto; border: 1px solid #eee; padding: 2px;" />';
				$item_name .= '</div>';
			}
		}

		return $item_name;
	}

	/**
	 * Adds class to designed product
	 */
	public function add_class() {
		return 'cpbwc-zoom';
	}

	/**
	 * Display design image in order details (Customer side - Order received, My Account)
	 */
	public function display_design_in_order( $item_id, $item, $order, $plain_text ) {
		if ($plain_text || ! is_object($item) || ! is_callable(array( $item, 'get_product_id' )) ) {
			return;
		}

		$product_id = $item->get_product_id();

		if (function_exists('cpbwc_is_enabled') && cpbwc_is_enabled($product_id) ) {
			$image_url = $this->get_design_image_url($item_id, $product_id);

			if ($image_url ) {
				echo '<div class="cpbwc-order-design" style="margin: 15px 0; clear: both; padding: 10px; border: 1px dashed #ccc; background: #fff;">';
				echo '<strong style="display: block; margin-bottom: 8px;">' . esc_html__('Your Custom Design:', 'custom-product-builder-wc') . '</strong>';
				echo '<a href="' . esc_url($image_url) . '" target="_blank" title="' . esc_attr__('Click to view full size', 'custom-product-builder-wc') . '" style="display: block;">';
				echo '<img src="' . esc_url($image_url) . '" alt="Custom Design" style="max-width: 100%; width: 300px; height: auto; border: 1px solid #ddd; padding: 5px; display: block;" />';
				echo '</a>';
				echo '<small style="display:block; margin-top: 5px; color: #666;">' . esc_html__('Click image to view full size', 'custom-product-builder-wc') . '</small>';
				echo '</div>';
			}
		}
	}

	/**
	 * Display design image in admin order edit page
	 */
	public function display_design_in_admin_order( $item_id, $item, $product ) {
		if (! $product || ! is_object($item) || ! is_callable(array( $item, 'get_product_id' )) ) {
			return;
		}

		$product_id = $item->get_product_id();

		if (function_exists('cpbwc_is_enabled') && cpbwc_is_enabled($product_id) ) {
			$image_url = $this->get_design_image_url($item_id, $product_id);

			if ($image_url ) {
				echo '<div class="cpbwc-admin-order-design" style="margin: 10px 0; padding: 10px; background: #f9f9f9; border: 1px solid #ddd; border-left: 4px solid #4D208C;">';
				echo '<strong style="color: #4D208C;">' . esc_html__('Custom Design:', 'custom-product-builder-wc') . '</strong><br/>';
				echo '<a href="' . esc_url($image_url) . '" target="_blank" style="display: block; margin: 8px 0;">';
				echo '<img src="' . esc_url($image_url) . '" alt="Custom Design" style="max-width: 200px; height: auto; border: 1px solid #ccc; display: block;" />';
				echo '</a>';
				echo '<a href="' . esc_url($image_url) . '" class="button button-small" target="_blank">' . esc_html__('View Full Size', 'custom-product-builder-wc') . '</a>';
				echo '</div>';
			}
		}
	}

	/**
	 * Hide design meta from default meta display
	 */
	public function hide_design_meta( $hidden_meta ) {
		$hidden_meta[] = 'cpbwc_design_image';
		$hidden_meta[] = '_cpbwc_design_image';
		$hidden_meta[] = 'cpbwc_order';
		$hidden_meta[] = '_cpbwc_order';
		$hidden_meta[] = 'cpbwc_hash';
		$hidden_meta[] = '_cpbwc_hash';
		$hidden_meta[] = 'cpbwc_product_id';
		$hidden_meta[] = '_cpbwc_product_id';
		
		return $hidden_meta;
	}

	/**
	 * Hide design meta key from being displayed
	 */
	public function hide_design_meta_key( $display_key, $meta, $item ) {
		$hidden_keys = array(
			'cpbwc_order',
			'_cpbwc_order',
			'cpbwc_design_image',
			'_cpbwc_design_image',
			'cpbwc_hash',
			'_cpbwc_hash',
			'cpbwc_product_id',
			'_cpbwc_product_id',
		);
		
		if (in_array($meta->key, $hidden_keys, true) ) {
			return false;
		}
		
		return $display_key;
	}

	/**
	 * Hide design meta value from being displayed
	 */
	public function hide_design_meta_value( $display_value, $meta, $item ) {
		$hidden_keys = array(
			'cpbwc_order',
			'_cpbwc_order',
			'cpbwc_design_image',
			'_cpbwc_design_image',
			'cpbwc_hash',
			'_cpbwc_hash',
			'cpbwc_product_id',
			'_cpbwc_product_id',
		);
		
		if (in_array($meta->key, $hidden_keys, true) ) {
			return false;
		}
		
		return $display_value;
	}

	/**
	 * Remove design meta from formatted meta data array before display
	 */
	public function remove_design_meta_from_display( $formatted_meta, $item ) {
		$hidden_keys = array(
			'cpbwc_order',
			'_cpbwc_order',
			'cpbwc_design_image',
			'_cpbwc_design_image',
			'cpbwc_hash',
			'_cpbwc_hash',
			'cpbwc_product_id',
			'_cpbwc_product_id',
		);
		
		if (is_array($formatted_meta) ) {
			foreach ( $formatted_meta as $key => $meta ) {
				$meta_key = is_object($meta) && isset($meta->key) ? $meta->key : ( is_array($meta) && isset($meta['key']) ? $meta['key'] : $key );
				
				if (in_array($meta_key, $hidden_keys, true) ) {
					unset($formatted_meta[ $key ]);
				}
			}
		}
		
		return $formatted_meta;
	}
}

\CustomProductBuilderWC\Order::get_instance();
