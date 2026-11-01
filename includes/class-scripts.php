<?php
/**
 * Shared script and style enqueue helpers.
 *
 * @package CustomProductBuilderWC
 */

namespace CustomProductBuilderWC;

/**
 * Registers admin and front-end assets.
 */
final class Scripts {

	/**
	 * Register admin asset hooks.
	 *
	 * @return void
	 */
	public static function load_admin_scripts() {
		add_action( 'admin_enqueue_scripts', array( new self(), 'admin_enqueue_scripts' ) );
	}

	/**
	 * Register front-end asset hooks.
	 *
	 * @return void
	 */
	public static function load_front_scripts() {
		add_action( 'wp_enqueue_scripts', array( new self(), 'wp_enqueue_scripts' ), 100 );
	}

	/**
	 * Whether the current request needs cart/checkout front styles.
	 *
	 * @return bool
	 */
	private function needs_wc_flow_assets() {
		if ( ! function_exists( 'is_cart' ) ) {
			return false;
		}

		return is_cart() || is_checkout() || is_account_page() || is_order_received_page();
	}

	/**
	 * Enqueue admin scripts and styles on product edit screens only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function admin_enqueue_scripts( $hook_suffix ) {
		$is_product_screen = in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true )
			&& isset( $GLOBALS['post_type'] )
			&& 'product' === $GLOBALS['post_type'];

		$is_plugins_screen = 'plugins.php' === $hook_suffix;

		if ( $is_plugins_screen ) {
			wp_enqueue_style( 'cpbwc-admin-style', CPBWC_PLUGIN_URL . '/assets/css/admin-style.css', array(), CPBWC_VERSION );
			return;
		}

		if ( ! $is_product_screen ) {
			return;
		}

		wp_enqueue_script( 'cpbwc-admin-script', CPBWC_PLUGIN_URL . '/assets/js/admin-script.js', array( 'jquery', 'media-editor' ), CPBWC_VERSION, true );
		wp_enqueue_style(
			'cpbwc-poppins',
			'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
			array(),
			CPBWC_VERSION
		);
		wp_enqueue_style( 'cpbwc-admin-style', CPBWC_PLUGIN_URL . '/assets/css/admin-style.css', array( 'cpbwc-poppins' ), CPBWC_VERSION );
		wp_enqueue_media();
	}

	/**
	 * Enqueue front-end styles and WooCommerce Blocks integration where needed.
	 *
	 * @return void
	 */
	public function wp_enqueue_scripts() {
		if ( ! $this->needs_wc_flow_assets() ) {
			return;
		}

		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		wp_enqueue_style( 'cpbwc-front-style', CPBWC_PLUGIN_URL . '/assets/css/front-style.css', array(), CPBWC_VERSION );

		if ( ! file_exists( CPBWC_PLUGIN_PATH . '/build/index.js' ) ) {
			return;
		}

		$dependencies = array();

		$wc_blocks_deps = array(
			'wc-blocks-checkout',
			'wc-blocks-cart',
			'wc-blocks-registry',
			'wp-element',
			'wp-data',
			'wp-hooks',
			'wc-settings',
		);

		foreach ( $wc_blocks_deps as $dep ) {
			if ( wp_script_is( $dep, 'registered' ) ) {
				$dependencies[] = $dep;
			}
		}

		wp_enqueue_script(
			'cpbwc-blocks-integration',
			CPBWC_PLUGIN_URL . '/build/index.js',
			$dependencies,
			CPBWC_VERSION,
			true
		);

		$cart_images = array();

		if ( function_exists( 'WC' ) ) {
			if ( ! WC()->cart || is_null( WC()->cart ) ) {
				wc_load_cart();
			}

			if ( WC()->cart && ! WC()->cart->is_empty() ) {
				foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
					if ( ! cpbwc_is_enabled( $cart_item['product_id'] ) ) {
						continue;
					}

					$image_url = cpbwc_get_cart_item_design_url( $cart_item );

					if ( ! $image_url ) {
						$hash = ! empty( $cart_item['cpbwc_hash'] ) ? $cart_item['cpbwc_hash'] : cpbwc_get_cart_hash();
						if ( $hash ) {
							$upload_dir = wp_upload_dir();
							$cpbwc_dir  = $upload_dir['basedir'] . '/cpbwc';
							$product_id = (int) $cart_item['product_id'];

							if ( file_exists( $cpbwc_dir ) ) {
								$files = glob( $cpbwc_dir . '/' . $hash . '-*.{jpeg,jpg,png}', GLOB_BRACE );

								if ( empty( $files ) ) {
									$files = glob( $cpbwc_dir . '/*-' . $product_id . '.{jpeg,jpg,png}', GLOB_BRACE );
								}

								if ( ! empty( $files ) ) {
									usort(
										$files,
										function ( $a, $b ) {
											return filemtime( $b ) - filemtime( $a );
										}
									);
									$image_url = str_replace( $upload_dir['basedir'], $upload_dir['baseurl'], $files[0] );
								}
							}
						}
					}

					if ( $image_url ) {
						$file_path = str_replace( wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $image_url );
						if ( file_exists( $file_path ) ) {
							$cart_images[ $cart_item_key ] = $image_url;
						}
					}
				}
			}
		}

		wp_localize_script(
			'cpbwc-blocks-integration',
			'cpbwcData',
			array(
				'cartImages' => $cart_images,
			)
		);
	}
}
