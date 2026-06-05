<?php

namespace CustomProductBuilderWC;

final class Scripts {

	
	/**
	 * Load admin scripts
	 */
	public static function load_admin_scripts() {
		add_action('admin_enqueue_scripts', array( ( new self() ), 'admin_enqueue_scripts' ));
	}

	/**
	 * Load front scripts
	 */
	public static function load_front_scripts() {
		add_action('wp_enqueue_scripts', array( ( new self() ), 'wp_enqueue_scripts' ));
	}

	/**
	 * Admin enqueue scripts
	 */
	public static function admin_enqueue_scripts() {
		wp_enqueue_script('cpbwc-admin-script', CPBWC_PLUGIN_URL . '/assets/js/admin-script.js', array( 'jquery', 'media-editor' ), CPBWC_VERSION, true);
		wp_enqueue_style(
			'cpbwc-poppins',
			'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
			array(),
			null
		);
		wp_enqueue_style('cpbwc-admin-style', CPBWC_PLUGIN_URL . '/assets/css/admin-style.css', array( 'cpbwc-poppins' ), CPBWC_VERSION . '.' . time());
		wp_enqueue_media();
	}
	
	/**
	 * Front enqueue scripts
	 */
	public function wp_enqueue_scripts() {
		$is_order_page = false;
		if (function_exists('is_order_received_page') && is_order_received_page() ) {
			$is_order_page = true;
		}
		if (function_exists('is_account_page') && is_account_page() ) {
			$is_order_page = true;
		}
		if (function_exists('is_checkout') && is_checkout() ) {
			$is_order_page = true;
		}
		if (function_exists('is_cart') && is_cart() ) {
			$is_order_page = true;
		}

		if ($is_order_page && function_exists('wc_load_cart') ) {
			wc_load_cart();
		}

		if (true ) {
			wp_enqueue_style('cpbwc-front-style', CPBWC_PLUGIN_URL . '/assets/css/front-style.css', array(), CPBWC_VERSION);
			
			if (file_exists(CPBWC_PLUGIN_PATH . '/build/index.js') ) {
				$dependencies = array();
				
				$wc_blocks_deps = array(
					'wc-blocks-checkout',
					'wc-blocks-cart',
					'wp-element',
					'wp-data',
					'wc-settings'
				);
				
				foreach ( $wc_blocks_deps as $dep ) {
					if (wp_script_is($dep, 'registered') ) {
						$dependencies[] = $dep;
					}
				}
				
				wp_enqueue_script(
					'cpbwc-blocks-integration',
					CPBWC_PLUGIN_URL . '/build/index.js',
					$dependencies, 
					CPBWC_VERSION . '.' . time(),
					true
				);
				
				$cart_images = array();
				
				if (function_exists('WC') ) {
					if (! WC()->cart || is_null(WC()->cart) ) {
						wc_load_cart();
					}
					
					if (WC()->cart && ! WC()->cart->is_empty() ) {
						foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
							$product_id = $cart_item['product_id'];
							if (cpbwc_is_enabled($product_id) ) {
								$hash = null;
								
								if (isset($cart_item['cpbwc_hash']) ) {
									$hash = $cart_item['cpbwc_hash'];
								}
								
								if (! $hash ) {
									$hash = cpbwc_get_cart_hash();
								}
								
								$image_url = cpbwc_get_image_url($product_id, $hash);
								
								if (! $image_url && $hash ) {
									$upload_dir = wp_upload_dir();
									$cpbwc_dir = $upload_dir['basedir'] . '/cpbwc';
									
									if (file_exists($cpbwc_dir) ) {
										$files = glob($cpbwc_dir . '/' . $hash . '-*.{jpeg,jpg,png}', GLOB_BRACE);
										
										if (empty($files) ) {
											$files = glob($cpbwc_dir . '/*-' . $product_id . '.{jpeg,jpg,png}', GLOB_BRACE);
										}
										
										if (! empty($files) ) {
											usort(
												$files, function ( $a, $b ) {
													return filemtime($b) - filemtime($a);
												}
											);

											$image_url = str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $files[0]);
										}
									}
								}
								
								if ($image_url ) {
									$upload_dir = wp_upload_dir();
									$file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $image_url);
									$file_exists = file_exists($file_path);
									
									if ($file_exists ) {
										$cart_images[ $product_id ] = $image_url;
									}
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
				
				wp_localize_script(
					'cpbwc-blocks-integration',
					'cpbwcData',
					array(
						'cartImages' => $cart_images,
						'debug' => defined('WP_DEBUG') && WP_DEBUG,
						'isCheckout' => function_exists('is_checkout') && is_checkout(),
						'isCart' => function_exists('is_cart') && is_cart(),
						'debugLog' => array(
							'timestamp' => time(),
							'cartCount' => count($cart_images)
						)
					)
				);
			}
		}
	}
}
