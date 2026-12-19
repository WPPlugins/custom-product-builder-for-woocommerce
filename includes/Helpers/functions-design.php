<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_get_cart_hash' ) ) :
	/**
	 * Gets cart hash
	 *
	 * @return bool|mixed
	 * @since 1.0
	 * @version 1.0
	 */
	function cpbpwc_get_cart_hash() {
		$cart_hash = false;

		if ( isset( $_COOKIE['cpbpwc_cart'] ) ) {
			$cart_hash = sanitize_text_field( wp_unslash( $_COOKIE['cpbpwc_cart'] ) );
		}

		return $cart_hash;
	}
endif;

if ( ! function_exists( 'cpbpwc_ensure_design_session_hash' ) ) :
	/**
	 * Return a non-empty design session hash (creates cookie when missing).
	 *
	 * @return string
	 */
	function cpbpwc_ensure_design_session_hash( $product_id = 0 ) {
		$product_id = absint( $product_id );
		$hash       = '';
		if ( $product_id && function_exists( 'cpbpwc_get_cart_item_design_hash' ) ) {
			$hash = cpbpwc_sanitize_design_hash( cpbpwc_get_cart_item_design_hash( $product_id, 0 ) );
		}
		if ( '' === $hash ) {
			$cookie = cpbpwc_get_cart_hash();
			$cookie = is_string( $cookie ) ? cpbpwc_sanitize_design_hash( $cookie ) : '';
			if ( '' !== $cookie && function_exists( 'cpbpwc_session_owns_design_hash' ) && cpbpwc_session_owns_design_hash( $cookie ) ) {
				$hash = $cookie;
			}
		}
		if ( '' === $hash || ( function_exists( 'cpbpwc_design_hash_is_locked' ) && cpbpwc_design_hash_is_locked( $hash ) ) ) {
			$hash = wp_generate_password( 12, false, false );
		}
		$hash = cpbpwc_sanitize_design_hash( $hash );
		if ( function_exists( 'cpbpwc_session_register_design_hash' ) ) {
			cpbpwc_session_register_design_hash( $hash );
		}
		cpbpwc_set_design_hash_cookie( $hash );
		return $hash;
	}
endif;

if ( ! function_exists( 'cpbpwc_sanitize_design_hash' ) ) :
	/**
	 * Sanitize a design session hash.
	 *
	 * @param mixed $hash Raw hash.
	 * @return string
	 */
	function cpbpwc_sanitize_design_hash( $hash ) {
		return preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $hash );
	}
endif;

if ( ! function_exists( 'cpbpwc_design_hash_is_locked' ) ) :
	/**
	 * Whether a design hash is already stored on a placed order.
	 *
	 * Placed-order artwork must not be overwritten by a later canvas save.
	 *
	 * @param string $hash Design hash.
	 * @return bool
	 */
	function cpbpwc_design_hash_is_locked( $hash ) {
		global $wpdb;

		$hash = cpbpwc_sanitize_design_hash( $hash );
		if ( '' === $hash ) {
			return false;
		}

		$table = $wpdb->prefix . 'woocommerce_order_itemmeta';
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT meta_id FROM {$table} WHERE meta_key = %s AND meta_value = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from $wpdb->prefix; values are placeholders.
				'cpbpwc_order',
				$hash
			)
		);

		return ! empty( $found );
	}
endif;

if ( ! function_exists( 'cpbpwc_session_owned_design_hashes' ) ) :
	/**
	 * Design hashes issued to the current WooCommerce session.
	 *
	 * @return string[]
	 */
	function cpbpwc_session_owned_design_hashes() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return array();
		}
		$owned = WC()->session->get( 'cpbpwc_owned_hashes', array() );
		if ( ! is_array( $owned ) ) {
			return array();
		}
		$clean = array();
		foreach ( $owned as $hash ) {
			$hash = cpbpwc_sanitize_design_hash( $hash );
			if ( '' !== $hash ) {
				$clean[] = $hash;
			}
		}
		return array_values( array_unique( $clean ) );
	}
endif;

if ( ! function_exists( 'cpbpwc_session_register_design_hash' ) ) :
	/**
	 * Remember a server-issued design hash on the WooCommerce session.
	 *
	 * @param string $hash Design hash.
	 * @return void
	 */
	function cpbpwc_session_register_design_hash( $hash ) {
		$hash = cpbpwc_sanitize_design_hash( $hash );
		if ( '' === $hash || ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		if ( function_exists( 'cpbpwc_design_hash_is_locked' ) && cpbpwc_design_hash_is_locked( $hash ) ) {
			return;
		}
		$owned = cpbpwc_session_owned_design_hashes();
		if ( in_array( $hash, $owned, true ) ) {
			return;
		}
		// A guest without a session cookie would lose this record at the end of the request.
		if ( ! WC()->session->has_session() && ! headers_sent() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		$owned[] = $hash;
		if ( count( $owned ) > 30 ) {
			$owned = array_slice( $owned, -30 );
		}
		WC()->session->set( 'cpbpwc_owned_hashes', $owned );
	}
endif;

if ( ! function_exists( 'cpbpwc_session_owns_design_hash' ) ) :
	/**
	 * Whether the current WooCommerce session may write this design hash.
	 *
	 * A matching browser cookie is not proof of ownership.
	 *
	 * @param string $hash Design hash.
	 * @return bool
	 */
	function cpbpwc_session_owns_design_hash( $hash ) {
		$hash = cpbpwc_sanitize_design_hash( $hash );
		if ( '' === $hash ) {
			return false;
		}

		if ( in_array( $hash, cpbpwc_session_owned_design_hashes(), true ) ) {
			return true;
		}

		if ( function_exists( 'WC' ) && WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( empty( $cart_item['cpbpwc_hash'] ) ) {
					continue;
				}
				$cart_hash = cpbpwc_sanitize_design_hash( $cart_item['cpbpwc_hash'] );
				if ( '' !== $cart_hash && hash_equals( $cart_hash, $hash ) ) {
					return true;
				}
			}
		}

		if ( function_exists( 'WC' ) && WC()->session ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only lookup key into the visitor's own session; callers verify nonces before changing state.
			$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
			if ( $product_id ) {
				$recent = WC()->session->get( 'cpbpwc_recent_hash_' . $product_id, '' );
				$recent = is_string( $recent ) ? cpbpwc_sanitize_design_hash( $recent ) : '';
				if ( '' !== $recent && hash_equals( $recent, $hash ) ) {
					return true;
				}
			}
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbpwc_set_design_hash_cookie' ) ) :
	/**
	 * Align the browser design cookie with a known cart/order hash.
	 *
	 * @param string $hash Design hash.
	 * @return bool
	 */
	function cpbpwc_set_design_hash_cookie( $hash ) {
		$hash = cpbpwc_sanitize_design_hash( $hash );

		if ( '' === $hash ) {
			return false;
		}

		if ( ! headers_sent() ) {
			setcookie( 'cpbpwc_cart', $hash, time() + DAY_IN_SECONDS, cpbpwc_get_design_cookie_path(), cpbpwc_get_design_cookie_domain(), is_ssl(), false );
		}
		$_COOKIE['cpbpwc_cart'] = $hash;

		return true;
	}
endif;

if ( ! function_exists( 'cpbpwc_clear_design_hash_cookie' ) ) :
	/**
	 * Expire the browser design cookie.
	 *
	 * @return bool
	 */
	function cpbpwc_clear_design_hash_cookie() {
		if ( ! isset( $_COOKIE['cpbpwc_cart'] ) ) {
			return false;
		}

		unset( $_COOKIE['cpbpwc_cart'] );
		if ( ! headers_sent() ) {
			setcookie( 'cpbpwc_cart', '', time() - 3600, cpbpwc_get_design_cookie_path(), cpbpwc_get_design_cookie_domain(), is_ssl(), false );
		}

		return true;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_cart_item_design_hash' ) ) :
	/**
	 * Find the saved design hash for a product already in the cart.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $variation_id   Variation ID.
	 * @return string
	 */
	function cpbpwc_get_cart_item_design_hash( $product_id, $variation_id = 0 ) {
		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );

		if ( ! $product_id || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return '';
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

			if ( ! empty( $cart_item['cpbpwc_hash'] ) ) {
				return cpbpwc_sanitize_design_hash( $cart_item['cpbpwc_hash'] );
			}
		}

		return '';
	}
endif;

if ( ! function_exists( 'cpbpwc_resolve_design_hash' ) ) :
	/**
	 * Resolve the active design hash for a product.
	 *
	 * @param int    $product_id    Product ID.
	 * @param int    $variation_id  Variation ID.
	 * @param string $explicit_hash Optional explicit hash.
	 * @return string
	 */
	function cpbpwc_resolve_design_hash( $product_id, $variation_id = 0, $explicit_hash = '' ) {
		$explicit_hash = cpbpwc_sanitize_design_hash( $explicit_hash );

		if ( '' !== $explicit_hash ) {
			return $explicit_hash;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['cpbpwc_hash'] ) ) {
			$from_query = cpbpwc_sanitize_design_hash( wp_unslash( $_GET['cpbpwc_hash'] ) );
			if ( '' !== $from_query && function_exists( 'cpbpwc_session_owns_design_hash' ) && cpbpwc_session_owns_design_hash( $from_query ) ) {
				return $from_query;
			}
		}

		$from_cart = cpbpwc_get_cart_item_design_hash( $product_id, $variation_id );
		if ( '' !== $from_cart ) {
			return $from_cart;
		}

		$cookie_hash = cpbpwc_get_cart_hash();
		$cookie_hash = $cookie_hash ? cpbpwc_sanitize_design_hash( $cookie_hash ) : '';
		if ( '' !== $cookie_hash && function_exists( 'cpbpwc_session_owns_design_hash' ) && cpbpwc_session_owns_design_hash( $cookie_hash ) ) {
			return $cookie_hash;
		}

		return '';
	}
endif;

if ( ! function_exists( 'cpbpwc_get_saved_design_context' ) ) :
	/**
	 * Saved design context for cart edit / preview screens.
	 *
	 * Preview is only shown when the product is still in the cart.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID.
	 * @return array{hash:string,in_cart:bool,image_url:string,multiview:array,show_preview:bool}
	 */
	function cpbpwc_get_saved_design_context( $product_id, $variation_id = 0 ) {
		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );

		$context = array(
			'hash'          => '',
			'in_cart'         => false,
			'image_url'       => '',
			'multiview'       => array(),
			'show_preview'    => false,
		);

		$from_cart = cpbpwc_get_cart_item_design_hash( $product_id, $variation_id );
		if ( '' === $from_cart ) {
			return $context;
		}

		$image_url = cpbpwc_get_image_url( $product_id, $from_cart );
		if ( ! $image_url ) {
			return $context;
		}

		$context['hash']       = $from_cart;
		$context['in_cart']    = true;
		$context['image_url']  = $image_url;
		$context['multiview']  = cpbpwc_get_multiview_manifest_entries( $product_id, $from_cart );
		$context['show_preview'] = true;

		return $context;
	}
endif;

if ( ! function_exists( 'cpbpwc_delete_design_files' ) ) :
	/**
	 * Delete saved design files for a product/hash pair.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $hash       Design hash.
	 * @return bool
	 */
	function cpbpwc_delete_design_files( $product_id, $hash ) {
		$product_id = absint( $product_id );
		$hash       = cpbpwc_sanitize_design_hash( $hash );

		if ( ! $product_id || '' === $hash ) {
			return false;
		}

		$upload_dir = wp_upload_dir();
		$base_dir   = trailingslashit( $upload_dir['basedir'] ) . 'cpbpwc';
		$deleted    = false;

		foreach ( array( '.jpeg', '.jpg', '.png' ) as $ext ) {
			$file = $base_dir . '/' . $hash . '-' . $product_id . $ext;
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
				$deleted = true;
			}
		}

		$mv_glob = glob( $base_dir . '/' . $hash . '-' . $product_id . '-mv-*' );
		if ( is_array( $mv_glob ) ) {
			foreach ( $mv_glob as $mv_file ) {
				if ( is_file( $mv_file ) ) {
					wp_delete_file( $mv_file );
					$deleted = true;
				}
			}
		}

		delete_transient( "cpbpwc_product_price_{$hash}_{$product_id}" );

		return $deleted;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_design_cookie_path' ) ) :
	/**
	 * Cookie path for design session hash.
	 *
	 * @return string
	 */
	function cpbpwc_get_design_cookie_path() {
		return ( defined( 'COOKIEPATH' ) && COOKIEPATH ) ? COOKIEPATH : '/';
	}
endif;

if ( ! function_exists( 'cpbpwc_get_design_cookie_domain' ) ) :
	/**
	 * Cookie domain for design session hash.
	 *
	 * @return string
	 */
	function cpbpwc_get_design_cookie_domain() {
		return defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '';
	}
endif;

if ( ! function_exists( 'cpbpwc_get_builder_edit_url' ) ) :
	/**
	 * Builder URL for editing an existing cart customization.
	 *
	 * @param int    $product_id   Product ID.
	 * @param string $design_hash  Saved design hash.
	 * @param int    $variation_id Variation ID.
	 * @param array  $variation    Variation attributes.
	 * @return string
	 */
	function cpbpwc_get_builder_edit_url( $product_id, $design_hash = '', $variation_id = 0, $variation = array() ) {
		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );
		$design_hash  = cpbpwc_sanitize_design_hash( $design_hash );

		if ( ! $product_id || ! cpbpwc_is_enabled( $product_id ) ) {
			return get_permalink( $product_id );
		}

		if ( '' === $design_hash ) {
			$design_hash = cpbpwc_resolve_design_hash( $product_id, $variation_id );
		}

		if ( cpbpwc_is_setting_enabled( 'enable_advance', $product_id ) ) {
			$args = array(
				'product_id'             => $product_id,
				'cpbpwc_advance_builder' => 1,
			);

			if ( $variation_id > 0 ) {
				$args['variation_id'] = $variation_id;
			}

			if ( $design_hash ) {
				$args['cpbpwc_hash'] = $design_hash;
			}

			if ( is_array( $variation ) ) {
				foreach ( $variation as $attr_key => $attr_value ) {
					if ( is_string( $attr_key ) && '' !== $attr_value && is_scalar( $attr_value ) ) {
						$args[ $attr_key ] = (string) $attr_value;
					}
				}
			}

			return add_query_arg( $args, home_url( '/' ) );
		}

		$args = array();
		if ( $design_hash ) {
			$args['cpbpwc_hash'] = $design_hash;
		}

		return empty( $args ) ? get_permalink( $product_id ) : add_query_arg( $args, get_permalink( $product_id ) );
	}
endif;

if ( ! function_exists( 'cpbpwc_save_cart' ) ) :
	/**
	 * Saves designed products/ cart into transient
	 *
	 * @param string $product_id Product id.
	 *
	 * @return bool
	 * @version 1.0
	 * @since 1.0
	 */
	function cpbpwc_save_cart( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( isset( $_COOKIE['cpbpwc_cart'] ) ) {
			$cart_hash = 'cpbpwc_' . sanitize_text_field( wp_unslash( $_COOKIE['cpbpwc_cart'] ) );

			$saved_products = get_transient( $cart_hash );

			if ( $saved_products ) {
				$saved_products[] = $product_id;

				set_transient( $cart_hash, $saved_products, 86400 );

				return true;
			} else {
				$saved_products = array( $product_id );

				set_transient( $cart_hash, $saved_products, 86400 );

				return true;
			}
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbpwc_is_product_in_cart' ) ) :
	/**
	 * Checks is product in cart.
	 *
	 * @param string $product_id Post Id.
	 *
	 * @return bool
	 * @since 1.0
	 * @version 1.0
	 */
	function cpbpwc_is_product_in_cart( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( isset( $_COOKIE['cpbpwc_cart'] ) ) {
			$cart_hash = 'cpbpwc_' . sanitize_text_field( wp_unslash( $_COOKIE['cpbpwc_cart'] ) );

			$saved_products = get_transient( $cart_hash );

			if ( $saved_products && in_array( $product_id, $saved_products, true ) ) {
				return true;
			}
		}

		return false;
	}
endif;

/**
 * Gets image URL.
 *
 * @param string $product_id Post ID.
 * @param string $cart_hash Cart hash.
 * @param string $type url|path.
 *
 * @return string|bool
 */
