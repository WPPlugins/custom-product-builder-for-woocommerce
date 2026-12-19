<?php
/**
 * Script and style registration.
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues admin and storefront assets.
 */
final class Scripts {

	/**
	 * Register admin asset hooks.
	 *
	 * @return void
	 */
	public static function load_admin_scripts() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_enqueue_scripts' ) );
	}

	/**
	 * Register storefront asset hooks.
	 *
	 * @return void
	 */
	public static function load_front_scripts() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'wp_enqueue_scripts' ) );
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 * @return void
	 */
	public static function admin_enqueue_scripts( $hook_suffix ) {
		if ( ! self::should_load_admin_ui_assets( $hook_suffix ) ) {
			return;
		}

		$admin_js  = CPBPWC_PLUGIN_URL . '/assets/js/admin-ui.js';
		$admin_css = CPBPWC_PLUGIN_URL . '/assets/css/admin-ui.css';
		$js_ver    = self::asset_version( 'assets/js/admin-ui.js' );
		$css_ver   = self::asset_version( 'assets/css/admin-ui.css' );

		wp_enqueue_style(
			'cpbpwc-poppins-admin',
			'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap',
			array(),
			CPBPWC_VERSION
		);

		wp_enqueue_script(
			'cpbpwc-admin-ui',
			$admin_js,
			array( 'jquery', 'jquery-ui-draggable', 'jquery-ui-resizable' ),
			$js_ver,
			true
		);

		wp_enqueue_style(
			'cpbpwc-admin-ui',
			$admin_css,
			array( 'cpbpwc-poppins-admin' ),
			$css_ver
		);

		wp_enqueue_media();

		// Provide WooCommerce variations of the current product for the Canvas views "Mapped Variation" multi-select.
		$admin_variations = array();
		$current_post_id = 0;
		if ( ! empty( $_GET['post'] ) ) {
			$current_post_id = absint( $_GET['post'] );
		} elseif ( function_exists( 'get_the_ID' ) ) {
			$current_post_id = get_the_ID();
		}
		if ( $current_post_id ) {
			$product_obj = wc_get_product( $current_post_id );
			if ( $product_obj && $product_obj->is_type( 'variable' ) ) {
				$variation_ids = $product_obj->get_children();
				foreach ( $variation_ids as $vid ) {
					$variation = wc_get_product( $vid );
					if ( ! $variation ) {
						continue;
					}
					$attrs = $variation->get_variation_attributes();
					$parts = array();
					foreach ( $attrs as $attr_slug => $attr_value ) {
						$parts[] = ucwords( str_replace( array( 'attribute_', 'pa_' ), '', $attr_slug ) ) . ': ' . $attr_value;
					}
					$admin_variations[] = array(
						'id'    => $vid,
						'label' => implode( ' - ', $parts ),
					);
				}
			}
		}

		wp_localize_script(
			'cpbpwc-admin-ui',
			'cpbpwc',
			array(
				'security'    => wp_create_nonce( 'security' ),
				'isFree'      => function_exists( 'cpbpwc_is_free' ) ? cpbpwc_is_free() : false,
				'upgradeUrl'  => function_exists( 'cpbpwc_get_upgrade_url' ) ? cpbpwc_get_upgrade_url( 'product-modal', 'upgrade-to-pro' ) : '',
				'proBuilderModules' => function_exists( 'cpbpwc_get_pro_builder_module_keys' ) ? cpbpwc_get_pro_builder_module_keys() : array( 'ai_creative' ),
				'variations'  => $admin_variations,
				'cvI18n'      => array(
					'mappedVariation'       => __( 'Mapped Variation', 'cpbpwc' ),
					'noVariations'          => __( 'No WooCommerce variations found for this product.', 'cpbpwc' ),
					'selectVariations'      => __( 'Select variations…', 'cpbpwc' ),
					'checkAll'              => __( 'Check all', 'cpbpwc' ),
					'searchVariations'      => __( 'Search…', 'cpbpwc' ),
					'warningMissingLabel'   => __( 'Please select or add a label for each view that has an image.', 'cpbpwc' ),
					'warningNoViews'        => __( 'Add at least one view with an image.', 'cpbpwc' ),
					'warningDuplicateImage' => __( 'This image is already used as another canvas. Choose a different image.', 'cpbpwc' ),
					'warningEnterLabel'     => __( 'Please enter a label name.', 'cpbpwc' ),
					'warningLabelNotAllowed'=> __( 'This label name is not allowed.', 'cpbpwc' ),
				),
			)
		);
	}

	/**
	 * Enqueue WooCommerce Blocks cart/checkout integration script.
	 *
	 * @return void
	 */
	public static function wp_enqueue_scripts() {
		if ( ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
			return;
		}

		if ( ! is_cart() && ! is_checkout() ) {
			return;
		}

		$blocks_js = dirname( CPBPWC_PLUGIN_FILE ) . '/build/index.js';

		if ( ! file_exists( $blocks_js ) ) {
			return;
		}

		$dependencies = array();

		foreach ( array( 'wc-blocks-checkout', 'wc-blocks-cart', 'wp-element', 'wp-data', 'wc-settings' ) as $dep ) {
			if ( wp_script_is( $dep, 'registered' ) ) {
				$dependencies[] = $dep;
			}
		}

		$blocks_ver = self::asset_version( 'build/index.js' );

		wp_enqueue_script(
			'cpbpwc-blocks-integration',
			CPBPWC_PLUGIN_URL . '/build/index.js',
			$dependencies,
			$blocks_ver,
			true
		);

		wp_localize_script(
			'cpbpwc-blocks-integration',
			'cpbpwcData',
			array(
				'cartImages' => self::get_cart_design_images(),
				'cookiePath' => function_exists( 'cpbpwc_get_design_cookie_path' ) ? cpbpwc_get_design_cookie_path() : '/',
				'isCheckout' => function_exists( 'is_checkout' ) && is_checkout(),
				'isCart'     => function_exists( 'is_cart' ) && is_cart(),
			)
		);
	}

	/**
	 * Whether product metabox / order assets admin UI assets should load.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 * @return bool
	 */
	private static function should_load_admin_ui_assets( $hook_suffix ) {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();
		if ( ! $screen ) {
			return false;
		}

		if ( 'product' === $screen->post_type && in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return true;
		}

		if ( 'shop_order' === $screen->id || 'shop_order' === $screen->post_type ) {
			return true;
		}

		if ( function_exists( 'wc_get_page_screen_id' ) && wc_get_page_screen_id( 'shop-order' ) === $screen->id ) {
			return true;
		}

		return false;
	}

	/**
	 * Resolve a cache-busting version from file modification time.
	 *
	 * @param string $relative_path Path relative to plugin root.
	 * @return string
	 */
	private static function asset_version( $relative_path ) {
		$absolute_path = dirname( CPBPWC_PLUGIN_FILE ) . '/' . ltrim( $relative_path, '/' );

		if ( file_exists( $absolute_path ) ) {
			return (string) filemtime( $absolute_path );
		}

		return CPBPWC_VERSION;
	}

	/**
	 * Collect custom design thumbnails for items currently in the cart.
	 *
	 * @return array<string, string>
	 */
	private static function get_cart_design_images() {
		if ( ! function_exists( 'WC' ) || ! function_exists( 'cpbpwc_is_enabled' ) ) {
			return array();
		}

		if ( self::is_order_flow_page() && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return array();
		}

		$cart_images = array();

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$product_id = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;

			if ( ! $product_id || ! cpbpwc_is_enabled( $product_id ) ) {
				continue;
			}

			$hash = '';
			if ( ! empty( $cart_item['cpbpwc_hash'] ) ) {
				$hash = (string) $cart_item['cpbpwc_hash'];
			} elseif ( function_exists( 'cpbpwc_get_cart_hash' ) ) {
				$hash = (string) cpbpwc_get_cart_hash();
			}

			$image_url = '';
			if ( $hash && function_exists( 'cpbpwc_get_image_url' ) ) {
				$image_url = (string) cpbpwc_get_image_url( $product_id, $hash );
			}

			if ( ! $image_url && $hash ) {
				$image_url = self::resolve_design_image_from_disk( $product_id, $hash );
			}

			if ( $image_url ) {
				$cart_images[ (string) $cart_item_key ] = $image_url;
				if ( $hash && function_exists( 'cpbpwc_sanitize_design_hash' ) ) {
					$safe_hash = cpbpwc_sanitize_design_hash( $hash );
					if ( '' !== $safe_hash ) {
						$cart_images[ 'hash:' . $safe_hash ] = $image_url;
					}
				}
				// Legacy fallback when only one designed line exists for this product.
				if ( ! isset( $cart_images[ (string) $product_id ] ) ) {
					$cart_images[ (string) $product_id ] = $image_url;
				}
			}
		}

		return $cart_images;
	}

	/**
	 * Whether the current request is cart, checkout, or order confirmation.
	 *
	 * @return bool
	 */
	private static function is_order_flow_page() {
		foreach ( array( 'is_order_received_page', 'is_account_page', 'is_checkout', 'is_cart' ) as $callback ) {
			if ( function_exists( $callback ) && call_user_func( $callback ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Find a saved design file on disk when helper URL lookup fails.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $hash       Design hash.
	 * @return string
	 */
	private static function resolve_design_image_from_disk( $product_id, $hash ) {
		$upload_dir = wp_upload_dir();
		$cpbpwc_dir = trailingslashit( $upload_dir['basedir'] ) . 'cpbpwc';

		if ( ! is_dir( $cpbpwc_dir ) ) {
			return '';
		}

		$files = glob( $cpbpwc_dir . '/' . $hash . '-*.{jpeg,jpg,png}', GLOB_BRACE );

		if ( empty( $files ) ) {
			$files = glob( $cpbpwc_dir . '/*-' . $product_id . '.{jpeg,jpg,png}', GLOB_BRACE );
		}

		if ( empty( $files ) ) {
			return '';
		}

		usort(
			$files,
			static function ( $a, $b ) {
				return filemtime( $b ) - filemtime( $a );
			}
		);

		$file_path = $files[0];
		if ( ! is_file( $file_path ) ) {
			return '';
		}

		return str_replace( $upload_dir['basedir'], $upload_dir['baseurl'], $file_path );
	}
}
