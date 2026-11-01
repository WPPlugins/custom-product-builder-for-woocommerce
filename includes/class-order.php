<?php
/**
 * WooCommerce order display and design meta handling.
 *
 * @package CustomProductBuilderWC
 */

namespace CustomProductBuilderWC;

/**
 * Customizes order item thumbnails, names, and design metadata display.
 */
class Order {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance;

	/**
	 * Get singleton instance.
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
	 * Init constructor.
	 *
	 * @return void
	 */
	public function __construct() {
		$this->add_actions();
	}

	/**
	 * Add Actions.
	 *
	 * @return void
	 */
	public function add_actions() {
		add_filter( 'woocommerce_admin_order_item_thumbnail', array( $this, 'ordered_image' ), 10, 3 );
		add_filter( 'woocommerce_order_item_thumbnail', array( $this, 'ordered_image' ), 10, 3 );
		add_filter( 'woocommerce_email_order_item_thumbnail', array( $this, 'ordered_image' ), 10, 3 );
		add_action( 'woocommerce_order_item_meta_end', array( $this, 'display_design_in_order' ), 10, 4 );
		add_action( 'woocommerce_after_order_itemmeta', array( $this, 'display_design_in_admin_order' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_order_styles' ) );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hide_design_meta' ) );
		add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'hide_design_meta_key' ), 10, 3 );
		add_filter( 'woocommerce_order_item_display_meta_value', array( $this, 'hide_design_meta_value' ), 10, 3 );
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'remove_design_meta_from_display' ), 10, 2 );

		if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			add_filter( 'woocommerce_order_item_name', array( $this, 'add_design_to_order_item_name' ), 10, 2 );
		}
	}

	/**
	 * Get design image URL for order item.
	 *
	 * @param int $item_id    Order item ID.
	 * @param int $product_id Product ID.
	 * @return string|false Image URL or false if not found.
	 */
	private function get_design_image_url( $item_id, $product_id ) {
		if ( function_exists( 'cpbwc_get_order_item_design_url' ) ) {
			return cpbwc_get_order_item_design_url( $item_id, $product_id );
		}

		return false;
	}

	/**
	 * Show Ordered image to order item thumbnail.
	 *
	 * @param string                      $image   Thumbnail HTML.
	 * @param int|\WC_Order_Item_Product  $item_id Order item ID or item object.
	 * @param \WC_Order_Item_Product|null $item    Order item object.
	 * @return string Thumbnail HTML.
	 */
	public function ordered_image( $image, $item_id = null, $item = null ) {
		if ( is_object( $item_id ) && is_callable( array( $item_id, 'get_product_id' ) ) ) {
			$item    = $item_id;
			$item_id = is_callable( array( $item, 'get_id' ) ) ? $item->get_id() : null;
		}

		if ( ! is_object( $item ) || ! is_callable( array( $item, 'get_product_id' ) ) ) {
			return $image;
		}

		$product_id = $item->get_product_id();

		if ( function_exists( 'cpbwc_is_enabled' ) && cpbwc_is_enabled( $product_id ) ) {
			$image_url = $this->get_design_image_url( $item_id, $product_id );

			if ( $image_url ) {
				if ( is_admin() ) {
					add_filter( 'woocommerce_admin_html_order_item_class', array( $this, 'add_class' ) );
				}
				$image = "<img src='" . esc_url( $image_url ) . "' alt='" . esc_attr__( 'Custom Design', 'custom-product-builder-wc' ) . "' class='cpbwc-order-item-design-preview__thumb' />";
			}
		}

		return $image;
	}

	/**
	 * Adds design image after product name in order details and emails.
	 *
	 * @param string                 $item_name Order item name HTML.
	 * @param \WC_Order_Item_Product $item      Order item object.
	 * @return string Order item name HTML.
	 */
	public function add_design_to_order_item_name( $item_name, $item ) {
		if ( ! is_object( $item ) || ! is_callable( array( $item, 'get_product_id' ) ) || ! is_callable( array( $item, 'get_id' ) ) ) {
			return $item_name;
		}

		$product_id = $item->get_product_id();
		$item_id    = $item->get_id();

		if ( function_exists( 'cpbwc_is_enabled' ) && cpbwc_is_enabled( $product_id ) ) {
			$image_url = $this->get_design_image_url( $item_id, $product_id );

			if ( $image_url ) {
				$item_name .= '<br/><div class="cpbwc-order-item-design-preview">';
				$item_name .= '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr__( 'Custom Design Preview', 'custom-product-builder-wc' ) . '" />';
				$item_name .= '</div>';
			}
		}

		return $item_name;
	}

	/**
	 * Adds class to designed product.
	 *
	 * @return string CSS class name.
	 */
	public function add_class() {
		return 'cpbwc-zoom';
	}

	/**
	 * Display design image in order details (Customer side - Order received, My Account).
	 *
	 * @param int                    $item_id    Order item ID.
	 * @param \WC_Order_Item_Product $item       Order item object.
	 * @param \WC_Order              $order      Order object.
	 * @param bool                   $plain_text Whether the email is plain text.
	 * @return void
	 */
	public function display_design_in_order( $item_id, $item, $order, $plain_text ) {
		if ( $plain_text || ! is_object( $item ) || ! is_callable( array( $item, 'get_product_id' ) ) ) {
			return;
		}

		$product_id = $item->get_product_id();

		if ( function_exists( 'cpbwc_is_enabled' ) && cpbwc_is_enabled( $product_id ) ) {
			$image_url = $this->get_design_image_url( $item_id, $product_id );

			if ( $image_url ) {
				echo '<div class="cpbwc-order-design">';
				echo '<strong>' . esc_html__( 'Your Custom Design:', 'custom-product-builder-wc' ) . '</strong>';
				echo '<a class="cpbwc-order-design__link" href="' . esc_url( $image_url ) . '" target="_blank" title="' . esc_attr__( 'Click to view full size', 'custom-product-builder-wc' ) . '">';
				echo '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr__( 'Custom Design', 'custom-product-builder-wc' ) . '" />';
				echo '</a>';
				echo '<small class="cpbwc-order-design__hint">' . esc_html__( 'Click image to view full size', 'custom-product-builder-wc' ) . '</small>';
				echo '</div>';
			}
		}
	}

	/**
	 * Display design image in admin order edit page.
	 *
	 * @param int                    $item_id Order item ID.
	 * @param \WC_Order_Item_Product $item    Order item object.
	 * @param \WC_Product|false      $product Product object.
	 * @return void
	 */
	public function display_design_in_admin_order( $item_id, $item, $product ) {
		if ( ! $product || ! is_object( $item ) || ! is_callable( array( $item, 'get_product_id' ) ) ) {
			return;
		}

		$product_id = $item->get_product_id();

		if ( function_exists( 'cpbwc_is_enabled' ) && cpbwc_is_enabled( $product_id ) ) {
			$image_url = $this->get_design_image_url( $item_id, $product_id );

			if ( $image_url ) {
				echo '<div class="cpbwc-admin-order-design">';
				echo '<strong class="cpbwc-admin-order-design__title">' . esc_html__( 'Custom Design:', 'custom-product-builder-wc' ) . '</strong>';
				echo '<a class="cpbwc-admin-order-design__link" href="' . esc_url( $image_url ) . '" target="_blank">';
				echo '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr__( 'Custom Design', 'custom-product-builder-wc' ) . '" />';
				echo '</a>';
				echo '<a href="' . esc_url( $image_url ) . '" class="button button-small" target="_blank">' . esc_html__( 'View Full Size', 'custom-product-builder-wc' ) . '</a>';
				echo '</div>';
			}
		}
	}

	/**
	 * Enqueue order admin styles on WooCommerce order screens.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin_order_styles( $hook_suffix ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return;
		}

		$is_order_screen = in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true )
			|| in_array( $hook_suffix, array( 'post.php', 'post-new.php', 'woocommerce_page_wc-orders' ), true );

		if ( ! $is_order_screen ) {
			return;
		}

		wp_enqueue_style(
			'cpbwc-admin-style',
			CPBWC_PLUGIN_URL . '/assets/css/admin-style.css',
			array(),
			CPBWC_VERSION
		);
	}

	/**
	 * Hide design meta from default meta display.
	 *
	 * @param array $hidden_meta Hidden order item meta keys.
	 * @return array Hidden order item meta keys.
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
	 * Hide design meta key from being displayed.
	 *
	 * @param string|false           $display_key Display key.
	 * @param \WC_Meta_Data          $meta        Meta data object.
	 * @param \WC_Order_Item_Product $item        Order item object.
	 * @return string|false Display key or false to hide.
	 */
	public function hide_design_meta_key( $display_key, $meta, $item ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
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

		if ( in_array( $meta->key, $hidden_keys, true ) ) {
			return false;
		}

		return $display_key;
	}

	/**
	 * Hide design meta value from being displayed.
	 *
	 * @param string|false           $display_value Display value.
	 * @param \WC_Meta_Data          $meta          Meta data object.
	 * @param \WC_Order_Item_Product $item          Order item object.
	 * @return string|false Display value or false to hide.
	 */
	public function hide_design_meta_value( $display_value, $meta, $item ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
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

		if ( in_array( $meta->key, $hidden_keys, true ) ) {
			return false;
		}

		return $display_value;
	}

	/**
	 * Remove design meta from formatted meta data array before display.
	 *
	 * @param array                  $formatted_meta Formatted meta data.
	 * @param \WC_Order_Item_Product $item           Order item object.
	 * @return array Formatted meta data without design keys.
	 */
	public function remove_design_meta_from_display( $formatted_meta, $item ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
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

		if ( is_array( $formatted_meta ) ) {
			foreach ( $formatted_meta as $key => $meta ) {
				$meta_key = is_object( $meta ) && isset( $meta->key ) ? $meta->key : ( is_array( $meta ) && isset( $meta['key'] ) ? $meta['key'] : $key );

				if ( in_array( $meta_key, $hidden_keys, true ) ) {
					unset( $formatted_meta[ $key ] );
				}
			}
		}

		return $formatted_meta;
	}
}

\CustomProductBuilderWC\Order::get_instance();
