<?php
/**
 * Plugin helper functions.
 *
 * @package CustomProductBuilderWC
 */

if ( ! function_exists( 'cpbwc_is_enabled' ) ) :
	/**
	 * Checks if builder is enabled or not.
	 *
	 * @param int|string $product_id Product ID.
	 * @return bool
	 */
	function cpbwc_is_enabled( $product_id = '' ) {
		if ( empty( $product_id ) ) {
			if ( is_singular( 'product' ) ) {
				$product_id = get_the_ID();
			} else {
				return false;
			}
		}

		if ( ! is_numeric( $product_id ) ) {
			return false;
		}

		$product_id = (int) $product_id;

		if ( 'product_variation' === get_post_type( $product_id ) ) {
			$parent_id = wp_get_post_parent_id( $product_id );
			if ( $parent_id ) {
				$product_id = $parent_id;
			}
		}

		$is_enabled = get_post_meta( $product_id, '_enable_cpbwc', true );

		// Backward compatibility.
		if ( empty( $is_enabled ) ) {
			$is_enabled = get_post_meta( $product_id, 'enable_cpbwc', true );
		}
		if ( empty( $is_enabled ) ) {
			$is_enabled = get_post_meta( $product_id, '_cpbwc_enabled', true );
		}
		if ( empty( $is_enabled ) ) {
			$is_enabled = get_post_meta( $product_id, 'cpbwc_enabled', true );
		}

		// Backward compatibility.
		if ( empty( $is_enabled ) ) {
			$old_enabled_product_id = get_option( 'enable_cpbwc' );
			if ( $old_enabled_product_id && (int) $old_enabled_product_id === $product_id ) {
				return true;
			}
		}

		return 'yes' === $is_enabled || '1' === $is_enabled || 1 === $is_enabled || true === $is_enabled;
	}
endif;

if ( ! function_exists( 'cpbwc_sanitize_array' ) ) :
	/**
	 * Sanitizes array.
	 *
	 * @param array $args Values to sanitize.
	 * @return array
	 */
	function cpbwc_sanitize_array( array $args ) {
		foreach ( $args as $key => $value ) {
			$args[ $key ] = sanitize_text_field( $value );
		}

		return $args;
	}
endif;

if ( ! function_exists( 'cpbwc_get_product_images' ) ) :
	/**
	 * Gets product images.
	 *
	 * @param string     $category   Image category slug.
	 * @param int|string $product_id Product ID.
	 * @return array
	 */
	function cpbwc_get_product_images( $category, $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		$images = get_post_meta( $product_id, "_cpbwc_product_{$category}", true );

		// Backward compatibility.
		if ( empty( $images ) ) {
			$images = get_post_meta( $product_id, "_cpbwc_{$category}", true );
		}
		if ( empty( $images ) ) {
			$images = get_post_meta( $product_id, "cpbwc_product_{$category}", true );
		}
		if ( empty( $images ) ) {
			$images = get_post_meta( $product_id, "cpbwc_{$category}", true );
		}

		if ( empty( $images ) && 'builders' === $category ) {
			$images = get_post_meta( $product_id, '_cpbwc_product_logo', true );
			if ( empty( $images ) ) {
				$images = get_post_meta( $product_id, 'cpbwc_product_logo', true );
			}
		}

		// Backward compatibility.
		if ( empty( $images ) && $product_id ) {
			$old_enabled_product_id = get_option( 'enable_cpbwc' );
			if ( $old_enabled_product_id && (int) $old_enabled_product_id === (int) $product_id ) {
				if ( 'images' === $category ) {
					$images = get_option( 'cpbwc_product_images', array() );
				} elseif ( 'builders' === $category ) {
					$images = get_option( 'cpbwc_product_builders', array() );
				}
			}
		}

		if ( is_string( $images ) && ! empty( $images ) ) {
			$images = explode( ',', $images );
			$images = array_map( 'trim', $images );
		}

		return is_array( $images ) ? $images : array();
	}
endif;

if ( ! function_exists( 'cpbwc_remove_product_image' ) ) :
	/**
	 * Removes a product image.
	 *
	 * @param string     $category      Image category slug.
	 * @param int        $attachment_id Attachment ID to remove.
	 * @param int|string $product_id    Product ID.
	 * @return bool
	 */
	function cpbwc_remove_product_image( $category, $attachment_id, $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$images     = get_post_meta( $product_id, "_cpbwc_product_{$category}", true );

		if ( $images && is_array( $images ) && in_array( $attachment_id, $images, true ) ) {
			$key = array_search( $attachment_id, $images, true );

			unset( $images[ $key ] );

			return update_post_meta( $product_id, "_cpbwc_product_{$category}", $images );
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbwc_get_all_images' ) ) :
	/**
	 * Gets all images of builder.
	 *
	 * @param int|string $product_id Product ID.
	 * @param string     $size       Image size.
	 * @return array
	 */
	function cpbwc_get_all_images( $product_id = '', $size = 'full' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$images     = array();
		$builders   = array();

		foreach ( cpbwc_get_product_images( 'images', $product_id ) as $key => $value ) {
			$images[] = array(
				'title' => '',
				'url'   => wp_get_attachment_image_url( $value, $size ),
			);
		}

		foreach ( cpbwc_get_product_images( 'builders', $product_id ) as $key => $value ) {
			$builders[] = array(
				'title' => '',
				'url'   => wp_get_attachment_image_url( $value, $size ),
			);
		}

		return array(
			'images'   => $images,
			'builders' => $builders,
		);
	}
endif;

if ( ! function_exists( 'cpbwc_get_cart_hash' ) ) :
	/**
	 * Gets cart hash.
	 *
	 * @return string|false
	 */
	function cpbwc_get_cart_hash() {
		$cart_hash = false;

		if ( isset( $_COOKIE['cpbwc_cart'] ) ) {
			$cart_hash = sanitize_text_field( wp_unslash( $_COOKIE['cpbwc_cart'] ) );
		}

		return $cart_hash;
	}
endif;

if ( ! function_exists( 'cpbwc_set_new_cart_hash' ) ) :
	/**
	 * Sets a new unique cart hash (e.g. for each new design so cart line and file are unique).
	 *
	 * @return string The new cart hash.
	 */
	function cpbwc_set_new_cart_hash() {
		$cart_hash = wp_generate_password( 12, false, false );
		setcookie( 'cpbwc_cart', $cart_hash, time() + 86400, '/' );
		$_COOKIE['cpbwc_cart'] = $cart_hash;
		return $cart_hash;
	}
endif;

if ( ! function_exists( 'cpbwc_save_cart' ) ) :
	/**
	 * Saves designed products/cart into transient.
	 *
	 * @param int|string $product_id Product ID.
	 * @return bool
	 */
	function cpbwc_save_cart( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( isset( $_COOKIE['cpbwc_cart'] ) ) {
			$cart_hash = 'cpbwc_' . sanitize_text_field( wp_unslash( $_COOKIE['cpbwc_cart'] ) );

			$saved_products = get_transient( $cart_hash );
			if ( ! is_array( $saved_products ) ) {
				$saved_products = array();
			}

			$saved_products[] = (int) $product_id;
			$parent_id        = wp_get_post_parent_id( $product_id );

			if ( $parent_id ) {
				$saved_products[] = (int) $parent_id;
			}

			set_transient( $cart_hash, array_unique( $saved_products ), 86400 );
			return true;
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbwc_is_product_in_cart' ) ) :
	/**
	 * Checks if product is in cart.
	 *
	 * @param int|string $product_id Product ID.
	 * @return bool
	 */
	function cpbwc_is_product_in_cart( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( isset( $_COOKIE['cpbwc_cart'] ) ) {
			$cart_hash      = 'cpbwc_' . sanitize_text_field( wp_unslash( $_COOKIE['cpbwc_cart'] ) );
			$saved_products = get_transient( $cart_hash );

			if ( $saved_products && in_array( $product_id, $saved_products, true ) ) {
				return true;
			}
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbwc_get_image_url' ) ) :
	/**
	 * Gets image URL.
	 *
	 * @param int|string $product_id Product ID.
	 * @param string     $cart_hash  Cart hash.
	 * @return string|false
	 */
	function cpbwc_get_image_url( $product_id = '', $cart_hash = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : (int) $product_id;
		$cart_hash  = empty( $cart_hash ) ? cpbwc_get_cart_hash() : sanitize_text_field( $cart_hash );

		if ( $cart_hash && $product_id ) {
			$upload_dir = wp_upload_dir();
			$dir        = $upload_dir['baseurl'] . '/cpbwc';
			$dir_path   = $upload_dir['basedir'] . DIRECTORY_SEPARATOR . 'cpbwc';
			$dir_path   = str_replace( array( '/', '\\' ), DIRECTORY_SEPARATOR, $dir_path );

			$ids_to_check = array( $product_id );

			$saved_products = get_transient( 'cpbwc_' . $cart_hash );
			if ( is_array( $saved_products ) ) {
				$ids_to_check = array_unique( array_merge( $ids_to_check, $saved_products ) );
			}

			$product = wc_get_product( $product_id );
			if ( $product ) {
				if ( $product->is_type( 'variable' ) ) {
					$ids_to_check = array_unique( array_merge( $ids_to_check, $product->get_children() ) );
				} elseif ( $product->is_type( 'variation' ) ) {
					$ids_to_check[] = $product->get_parent_id();
				}
			}

			$extensions = array( '.jpeg', '.png' );

			foreach ( $ids_to_check as $id ) {
				if ( ! $id ) {
					continue;
				}

				foreach ( $extensions as $ext ) {
					$image      = "{$cart_hash}-{$id}{$ext}";
					$image_path = "{$dir_path}" . DIRECTORY_SEPARATOR . "{$image}";

					if ( file_exists( $image_path ) ) {
						return "{$dir}/{$image}";
					}
				}
			}
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbwc_get_cart_item_design_url' ) ) :
	/**
	 * Design image URL for a cart line item (uses per-item cpbwc_hash when set).
	 *
	 * @param array $cart_item WooCommerce cart item.
	 * @return string|false
	 */
	function cpbwc_get_cart_item_design_url( $cart_item ) {
		if ( ! is_array( $cart_item ) ) {
			return false;
		}

		$product_id   = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
		$variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;

		if ( ! $product_id || ! cpbwc_is_enabled( $product_id ) ) {
			return false;
		}

		$hash = '';
		if ( ! empty( $cart_item['cpbwc_hash'] ) ) {
			$hash = $cart_item['cpbwc_hash'];
		}
		if ( empty( $hash ) ) {
			$hash = cpbwc_get_cart_hash();
		}
		if ( empty( $hash ) ) {
			return false;
		}

		$search_id = $variation_id ? $variation_id : $product_id;
		$image_url = cpbwc_get_image_url( $search_id, $hash );

		if ( ! $image_url && $variation_id ) {
			$image_url = cpbwc_get_image_url( $product_id, $hash );
		}

		return $image_url ? $image_url : false;
	}
endif;

if ( ! function_exists( 'cpbwc_build_design_image_object' ) ) :
	/**
	 * Store API image object for a custom design URL.
	 *
	 * @param string $image_url Design image URL.
	 * @return object
	 */
	function cpbwc_build_design_image_object( $image_url ) {
		$url = esc_url( $image_url );

		return (object) array(
			'id'               => 0,
			'src'              => $url,
			'thumbnail'        => $url,
			'srcset'           => '',
			'sizes'            => '',
			'thumbnail_srcset' => '',
			'thumbnail_sizes'  => '',
			'name'             => '',
			'alt'              => __( 'Custom Design', 'cpbwc' ),
		);
	}
endif;

if ( ! function_exists( 'cpbwc_apply_design_to_cart_images' ) ) :
	/**
	 * Apply a design URL to Store API cart item image objects.
	 *
	 * @param array  $images    Existing product images from Store API.
	 * @param string $image_url Custom design image URL.
	 * @return array
	 */
	function cpbwc_apply_design_to_cart_images( $images, $image_url ) {
		if ( ! $image_url ) {
			return $images;
		}

		if ( ! empty( $images ) && isset( $images[0] ) && is_object( $images[0] ) ) {
			$images[0]->src              = esc_url( $image_url );
			$images[0]->thumbnail        = esc_url( $image_url );
			$images[0]->srcset           = '';
			$images[0]->sizes            = '';
			$images[0]->thumbnail_srcset = '';
			$images[0]->thumbnail_sizes  = '';
			return $images;
		}

		return array( cpbwc_build_design_image_object( $image_url ) );
	}
endif;

if ( ! function_exists( 'cpbwc_clear_cart_cookie' ) ) :
	/**
	 * Deletes cookie and transient.
	 *
	 * @return bool
	 */
	function cpbwc_clear_cart_cookie() {
		if ( isset( $_COOKIE['cpbwc_cart'] ) ) {
			$cookie = sanitize_text_field( wp_unslash( $_COOKIE['cpbwc_cart'] ) );
			unset( $_COOKIE['cpbwc_cart'] );
			delete_transient( "cpbwc_{$cookie}" );
			return true;
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbwc_get_order_item_design_url' ) ) :
	/**
	 * Get order item design image URL.
	 *
	 * @param int $item_id    Order item ID.
	 * @param int $product_id Product ID.
	 * @return string|false Image URL or false if not found.
	 */
	function cpbwc_get_order_item_design_url( $item_id, $product_id ) {
		$design_image = wc_get_order_item_meta( $item_id, '_cpbwc_design_image', true );

		if ( empty( $design_image ) ) {
			$design_image = wc_get_order_item_meta( $item_id, 'cpbwc_design_image', true );
		}

		if ( ! empty( $design_image ) ) {
			if ( 0 === strpos( $design_image, 'order-' ) ) {
				$upload_dir = wp_upload_dir();
				$image_path = $upload_dir['basedir'] . '/cpbwc/' . $design_image;

				if ( file_exists( $image_path ) ) {
					return $upload_dir['baseurl'] . '/cpbwc/' . $design_image;
				}
			} else {
				$image_url = cpbwc_get_image_url( $product_id, $design_image );

				if ( $image_url ) {
					return $image_url;
				}
			}
		}

		$cart_hash = wc_get_order_item_meta( $item_id, 'cpbwc_order', true );

		if ( $cart_hash ) {
			return cpbwc_get_image_url( $product_id, $cart_hash );
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbwc_get_order_item_gallery' ) ) :
	/**
	 * Design images for a single order line item.
	 *
	 * @param int    $item_id    Order item ID.
	 * @param int    $product_id Product ID.
	 * @param string $item_name  Line item name.
	 * @return array<int, array<string, mixed>>
	 */
	function cpbwc_get_order_item_gallery( $item_id, $product_id, $item_name = '' ) {
		$gallery = array();

		$design_url = cpbwc_get_order_item_design_url( $item_id, $product_id );
		if ( $design_url ) {
			$gallery[] = array(
				'url'       => $design_url,
				'label'     => __( 'Custom design', 'cpbwc' ),
				'type'      => 'design',
				'item_name' => $item_name,
			);
		}

		return $gallery;
	}
endif;

if ( ! function_exists( 'cpbwc_get_order_gallery' ) ) :
	/**
	 * All design images across an order.
	 *
	 * @param int|\WC_Order $order Order ID or object.
	 * @return array<int, array<string, mixed>>
	 */
	function cpbwc_get_order_gallery( $order ) {
		$order = is_numeric( $order ) ? wc_get_order( $order ) : $order;
		if ( ! $order ) {
			return array();
		}

		$gallery = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			$product_id = $item->get_product_id();
			if ( ! cpbwc_is_enabled( $product_id ) ) {
				continue;
			}

			$gallery = array_merge(
				$gallery,
				cpbwc_get_order_item_gallery( $item_id, $product_id, $item->get_name() )
			);
		}

		return $gallery;
	}
endif;
