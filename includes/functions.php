<?php

/**
 * Checks if builder is enabled or not.
 *
 * @param  $product_id
 * @return bool
 */
if (! function_exists('cpbwc_is_enabled') ) :
	function cpbwc_is_enabled( $product_id = '' ) {
		if (empty($product_id) ) {
			if (is_singular('product') ) {
				$product_id = get_the_ID();
			} else {
				return false;
			}
		}

		if (! is_numeric($product_id) ) {
			return false;
		}
		
		$product_id = (int) $product_id;

		if ('product_variation' === get_post_type($product_id) ) {
			$parent_id = wp_get_post_parent_id($product_id);
			if ($parent_id ) {
				$product_id = $parent_id;
			}
		}

		$is_enabled = get_post_meta($product_id, '_enable_cpbwc', true);
		
		// Backward Compatibility
		if (empty($is_enabled) ) {
			$is_enabled = get_post_meta($product_id, 'enable_cpbwc', true);
		}
		if (empty($is_enabled) ) {
			$is_enabled = get_post_meta($product_id, '_cpbwc_enabled', true);
		}
		if (empty($is_enabled) ) {
			$is_enabled = get_post_meta($product_id, 'cpbwc_enabled', true);
		}

		// Backward Compatibility
		if (empty($is_enabled) ) {
			$old_enabled_product_id = get_option('enable_cpbwc');
			if ($old_enabled_product_id && (int) $old_enabled_product_id === $product_id ) {
				return true;
			}
		}

		return $is_enabled === 'yes' || $is_enabled === '1' || $is_enabled === 1 || $is_enabled === true;
	}
endif;

/**
 * Sanitizes array.
 *
 * @param  array $args
 * @return bool
 */
if (! function_exists('cpbwc_sanitize_array') ) :
	function cpbwc_sanitize_array( array $args ) {
		foreach ( $args as $key => $value ) {
			$args[ $key ] = sanitize_text_field($value);
		}

		return $args;
	}
endif;

/**
 * Gets product images.
 *
 * @param  $category
 * @param  string $product_id
 * @return array
 */
if (! function_exists('cpbwc_get_product_images') ) :
	function cpbwc_get_product_images( $category, $product_id = '' ) {
		$product_id = empty($product_id) ? get_the_ID() : $product_id;
		
		$images = get_post_meta($product_id, "_cpbwc_product_{$category}", true);
		
		// Backward Compatibility
		if (empty($images) ) {
			$images = get_post_meta($product_id, "_cpbwc_{$category}", true);
		}
		if (empty($images) ) {
			$images = get_post_meta($product_id, "cpbwc_product_{$category}", true);
		}
		if (empty($images) ) {
			$images = get_post_meta($product_id, "cpbwc_{$category}", true);
		}
		
		if (empty($images) && $category === 'builders' ) {
			$images = get_post_meta($product_id, '_cpbwc_product_logo', true);
			if (empty($images) ) {
				$images = get_post_meta($product_id, 'cpbwc_product_logo', true);
			}
		}

		// Backward Compatibility
		if (empty($images) && $product_id ) {
			$old_enabled_product_id = get_option('enable_cpbwc');
			if ($old_enabled_product_id && (int) $old_enabled_product_id === (int) $product_id ) {
				if ($category === 'images' ) {
					$images = get_option('cpbwc_product_images', array());
				} elseif ($category === 'builders' ) {
					$images = get_option('cpbwc_product_builders', array());
				}
			}
		}

		if (is_string($images) && ! empty($images) ) {
			$images = explode(',', $images);
			$images = array_map('trim', $images);
		}

		return is_array($images) ? $images : array();
	}
endif;

/**
 * Removes a product.
 *
 * @param  $category
 * @param  $attachment_id
 * @param  string $product_id
 * @return bool
 */
if (! function_exists('cpbwc_remove_product_image') ) :
	function cpbwc_remove_product_image( $category, $attachment_id, $product_id = '' ) {
		$product_id = empty($product_id) ? get_the_ID() : $product_id;
		$images = get_post_meta($product_id, "_cpbwc_product_{$category}", true);

		if ($images && is_array($images) && in_array($attachment_id, $images) ) {
			$key = array_search($attachment_id, $images);

			unset($images[ $key ]);

			return update_post_meta($product_id, "_cpbwc_product_{$category}", $images);
		}

		return false;
	}
endif;

/**
 * Gets all images of builder
 *
 * @param  string $product_id
 * @param  $size
 * @return array[]
 */
if (! function_exists('cpbwc_get_all_images') ) :
	function cpbwc_get_all_images( $product_id = '', $size = 'full' ) {
		$product_id = empty($product_id) ? get_the_ID() : $product_id;
		$images = array();
		$builders = array();

		foreach ( cpbwc_get_product_images('images', $product_id) as $key => $value ) {
			$images[] = array(
				'title' =>  '',
				'url'   =>  wp_get_attachment_image_url($value, $size)
			);
		}

		foreach ( cpbwc_get_product_images('builders', $product_id) as $key => $value ) {
			$builders[] = array(
				'title' =>  '',
				'url'   =>  wp_get_attachment_image_url($value, $size)
			);
		}

		return array(
			'images'    =>  $images,
			'builders'  =>  $builders
		);
	}
endif;

/**
 * Gets cart hash
 *
 * @return bool|mixed
 */
if (! function_exists('cpbwc_get_cart_hash') ) :
	function cpbwc_get_cart_hash() {
		$cart_hash = false;

		if (isset($_COOKIE['cpbwc_cart']) ) {
			$cart_hash = sanitize_text_field($_COOKIE['cpbwc_cart']);
		}

		return $cart_hash;
	}
endif;

/**
 * Sets a new unique cart hash (e.g. for each new design so cart line and file are unique).
 *
 * @return string The new cart hash.
 */
if (! function_exists('cpbwc_set_new_cart_hash') ) :
	function cpbwc_set_new_cart_hash() {
		$cart_hash = wp_generate_password(12, false, false);
		setcookie('cpbwc_cart', $cart_hash, time() + 86400, '/');
		$_COOKIE['cpbwc_cart'] = $cart_hash;
		return $cart_hash;
	}
endif;

/**
 * Saves designed products/ cart into transient
 *
 * @param  string $product_id
 * @return bool
 */
if (! function_exists('cpbwc_save_cart') ) :
	function cpbwc_save_cart( $product_id = '' ) {
		$product_id = empty($product_id) ? get_the_ID() : $product_id;

		if (isset($_COOKIE['cpbwc_cart']) ) {
			$cart_hash = 'cpbwc_' . sanitize_text_field($_COOKIE['cpbwc_cart']);

			$saved_products = get_transient($cart_hash);
			if (! is_array($saved_products) ) {
				$saved_products = array();
			}

			$saved_products[] = (int) $product_id;
			$parent_id = wp_get_post_parent_id($product_id);
			
			if ($parent_id ) {
				$saved_products[] = (int) $parent_id;
			}

			set_transient($cart_hash, array_unique($saved_products), 86400);
			return true;
		}

		return false;
	}
endif;

/**
 * Checks is product in cart.
 *
 * @param  string $product_id
 * @return bool
 */
if (! function_exists('cpbwc_is_product_in_cart') ) :
	function cpbwc_is_product_in_cart( $product_id = '' ) {
		$product_id = empty($product_id) ? get_the_ID() : $product_id;

		if (isset($_COOKIE['cpbwc_cart']) ) {
			$cart_hash = 'cpbwc_' . $_COOKIE['cpbwc_cart'];
			$saved_products = get_transient($cart_hash);

			if ($saved_products && in_array($product_id, $saved_products) ) {
				return true;
			}
		}

		return false;
	}
endif;

/**
 * Gets image URL.
 *
 * @param  string $product_id
 * @param  string $cart_hash
 * @return string|false
 */
if (! function_exists('cpbwc_get_image_url') ) :  
	function cpbwc_get_image_url( $product_id = '', $cart_hash = '' ) {
		$product_id = empty($product_id) ? get_the_ID() : (int) $product_id;
		$cart_hash = empty($cart_hash) ? cpbwc_get_cart_hash() : sanitize_text_field($cart_hash);

		if ($cart_hash && $product_id ) {
			$upload_dir = wp_upload_dir();
			$dir = $upload_dir['baseurl'] . '/cpbwc';
			$dir_path = $upload_dir['basedir'] . DIRECTORY_SEPARATOR . 'cpbwc';
			$dir_path = str_replace(array( '/', '\\' ), DIRECTORY_SEPARATOR, $dir_path);

			$ids_to_check = array( $product_id );
			
			$saved_products = get_transient('cpbwc_' . $cart_hash);
			if (is_array($saved_products) ) {
				$ids_to_check = array_unique(array_merge($ids_to_check, $saved_products));
			}
			
			$product = wc_get_product($product_id);
			if ($product ) {
				if ($product->is_type('variable') ) {
					$ids_to_check = array_unique(array_merge($ids_to_check, $product->get_children()));
				} elseif ($product->is_type('variation') ) {
					$ids_to_check[] = $product->get_parent_id();
				}
			}

			$extensions = array( '.jpeg', '.png' );
			
			foreach ( $ids_to_check as $id ) {
				if (! $id ) {
continue;
				}

				foreach ( $extensions as $ext ) {
					$image = "{$cart_hash}-{$id}{$ext}";
					$image_path = "{$dir_path}" . DIRECTORY_SEPARATOR . "{$image}";

					if (file_exists($image_path) ) {
						return "{$dir}/{$image}";
					}
				}
			}
		}

		return false;
	}
endif;

/**
 * Deletes cookie and transient
 *
 * @return bool
 */
if (! function_exists('cpbwc_clear_cart_cookie') ) :
	function cpbwc_clear_cart_cookie() {
		if (isset($_COOKIE['cpbwc_cart']) ) {
			$cookie = sanitize_text_field($_COOKIE['cpbwc_cart']);
			unset($_COOKIE['cpbwc_cart']);
			delete_transient("cpbwc_{$cookie}");
			return true;
		}

		return false;
	}
endif;

/**
 * Debug function - check if design image exists for order item
 *
 * @param  int $item_id Order item ID
 * @return array Debug information
 */
if (! function_exists('cpbwc_debug_order_item_design') ) :
	function cpbwc_debug_order_item_design( $item_id ) {
		$debug = array();
		
		$debug['item_id'] = $item_id;
		$debug['_cpbwc_design_image'] = wc_get_order_item_meta($item_id, '_cpbwc_design_image', true);
		$debug['cpbwc_design_image'] = wc_get_order_item_meta($item_id, 'cpbwc_design_image', true);
		$debug['cpbwc_order'] = wc_get_order_item_meta($item_id, 'cpbwc_order', true);
		
		$upload_dir = wp_upload_dir();
		$debug['upload_basedir'] = $upload_dir['basedir'];
		$debug['upload_baseurl'] = $upload_dir['baseurl'];
		
		if (! empty($debug['_cpbwc_design_image']) ) {
			$file_path = $upload_dir['basedir'] . '/cpbwc/' . $debug['_cpbwc_design_image'];
			$debug['file_path'] = $file_path;
			$debug['file_exists'] = file_exists($file_path) ? 'YES' : 'NO';
			
			if (file_exists($file_path) ) {
				$debug['file_url'] = $upload_dir['baseurl'] . '/cpbwc/' . $debug['_cpbwc_design_image'];
			}
		}
		
		return $debug;
	}
endif;

/**
 * Get order item design image URL
 *
 * @param  int $item_id Order item ID
 * @param  int $product_id Product ID
 * @return string|false Image URL or false if not found
 */
if (! function_exists('cpbwc_get_order_item_design_url') ) :
	function cpbwc_get_order_item_design_url( $item_id, $product_id ) {
		$design_image = wc_get_order_item_meta($item_id, '_cpbwc_design_image', true);
		
		if (empty($design_image) ) {
			$design_image = wc_get_order_item_meta($item_id, 'cpbwc_design_image', true);
		}
		
		if (! empty($design_image) ) {
			if (strpos($design_image, 'order-') === 0 ) {
				$upload_dir = wp_upload_dir();
				$image_path = $upload_dir['basedir'] . '/cpbwc/' . $design_image;
				
				if (file_exists($image_path) ) {
					return $upload_dir['baseurl'] . '/cpbwc/' . $design_image;
				}
			} else {
				$image_url = cpbwc_get_image_url($product_id, $design_image);
				
				if ($image_url ) {
					return $image_url;
				}
			}
		}
		
		$cart_hash = wc_get_order_item_meta($item_id, 'cpbwc_order', true);
		
		if ($cart_hash ) {
			return cpbwc_get_image_url($product_id, $cart_hash);
		}
		
		return false;
	}
endif;
