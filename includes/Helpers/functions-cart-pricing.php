<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_get_product_price_by_id_from_cart' ) ) :
	function cpbpwc_get_product_price_by_id_from_cart( $product_id ) {

		$cart = WC()->cart;

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( $cart_item['product_id'] == $product_id ) {
				return $cart_item['line_total'];
			}
		}

		return 0;
	}
endif;

if ( ! function_exists( 'cpbpwc_attachment_id_from_src' ) ) :
	/**
	 * Resolve a media library attachment from a storefront image URL.
	 *
	 * @param string $src Image URL.
	 * @return int
	 */
	function cpbpwc_attachment_id_from_src( $src ) {
		$src = esc_url_raw( (string) $src );
		if ( '' === $src ) {
			return 0;
		}

		$id = attachment_url_to_postid( $src );
		if ( $id ) {
			return (int) $id;
		}

		$path = (string) wp_parse_url( $src, PHP_URL_PATH );
		$unstamped = preg_replace( '/-\d+x\d+(?=\.(jpe?g|png|gif|webp)$)/i', '', $path );
		if ( is_string( $unstamped ) && $unstamped !== $path ) {
			$home = home_url( $unstamped );
			$id   = attachment_url_to_postid( $home );
		}

		return $id ? (int) $id : 0;
	}
endif;

if ( ! function_exists( 'cpbpwc_catalog_asset_price' ) ) :
	/**
	 * Catalog price for one attachment on a builder product.
	 *
	 * @param int $product_id    Product ID.
	 * @param int $attachment_id Attachment ID.
	 * @return float
	 */
	function cpbpwc_catalog_asset_price( $product_id, $attachment_id ) {
		$product_id    = absint( $product_id );
		$attachment_id = absint( $attachment_id );
		if ( ! $product_id || ! $attachment_id ) {
			return 0.0;
		}

		$meta_keys = array(
			'cpbpwc_product_builders_variation_pricing',
			'cpbpwc_product_images_variation_pricing',
		);
		foreach ( $meta_keys as $meta_key ) {
			$pricing = get_post_meta( $product_id, $meta_key, true );
			if ( is_array( $pricing ) && isset( $pricing[ $attachment_id ] ) && is_numeric( $pricing[ $attachment_id ] ) ) {
				return max( 0.0, (float) $pricing[ $attachment_id ] );
			}
		}

		$views = get_post_meta( $product_id, 'cpbpwc_product_canvas_views', true );
		if ( is_array( $views ) ) {
			foreach ( $views as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				foreach ( $row as $view ) {
					if ( ! is_array( $view ) ) {
						continue;
					}
					$view_id = isset( $view['id'] ) ? absint( $view['id'] ) : 0;
					if ( $view_id === $attachment_id && isset( $view['price'] ) && is_numeric( $view['price'] ) ) {
						return max( 0.0, (float) $view['price'] );
					}
				}
			}
		}

		return 0.0;
	}
endif;

if ( ! function_exists( 'cpbpwc_design_price_seen' ) ) :
	/**
	 * Assets recorded for this product during the current session.
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array<string, mixed>>
	 */
	function cpbpwc_design_price_seen( $product_id ) {
		$product_id = absint( $product_id );
		if ( ! $product_id || ! function_exists( 'WC' ) || ! WC()->session ) {
			return array();
		}
		$seen = WC()->session->get( 'cpbpwc_price_seen_' . $product_id, array() );
		return is_array( $seen ) ? $seen : array();
	}
endif;

if ( ! function_exists( 'cpbpwc_remember_design_price_line' ) ) :
	/**
	 * Record one asset the server has actually accepted for this design.
	 *
	 * @param int                  $product_id Product ID.
	 * @param array<string, mixed> $line       Type and catalog id.
	 * @return void
	 */
	function cpbpwc_remember_design_price_line( $product_id, $line ) {
		$product_id = absint( $product_id );
		if ( ! $product_id || ! is_array( $line ) || ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		$type = isset( $line['type'] ) ? sanitize_key( $line['type'] ) : '';
		if ( ! in_array( $type, array( 'clipart', 'view', 'template', 'user_clipart', 'user_bg', 'ai' ), true ) ) {
			return;
		}
		$clean = array( 'type' => $type );
		if ( ! empty( $line['id'] ) ) {
			$clean['id'] = absint( $line['id'] );
		}
		$seen = cpbpwc_design_price_seen( $product_id );
		foreach ( $seen as $existing ) {
			if ( ! is_array( $existing ) || ( $existing['type'] ?? '' ) !== $type ) {
				continue;
			}
			if ( in_array( $type, array( 'user_clipart', 'user_bg', 'ai' ), true ) ) {
				continue;
			}
			if ( ! empty( $clean['id'] ) && (int) ( $existing['id'] ?? 0 ) === (int) $clean['id'] ) {
				return;
			}
		}
		$seen[] = $clean;
		if ( count( $seen ) > 40 ) {
			$seen = array_slice( $seen, -40 );
		}
		WC()->session->set( 'cpbpwc_price_seen_' . $product_id, $seen );
	}
endif;

if ( ! function_exists( 'cpbpwc_reset_design_price_lines' ) ) :
	/**
	 * Start a new design with no recorded extras.
	 *
	 * The builder keeps no design across page loads, so lines left from an earlier
	 * design (already in the cart, reset, or abandoned) would otherwise be charged
	 * again on the next add to cart.
	 *
	 * @param int $product_id Product ID.
	 * @return void
	 */
	function cpbpwc_reset_design_price_lines( $product_id ) {
		$product_id = absint( $product_id );
		if ( ! $product_id || ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		if ( empty( cpbpwc_design_price_seen( $product_id ) ) ) {
			return;
		}
		WC()->session->set( 'cpbpwc_price_seen_' . $product_id, array() );
	}
endif;

if ( ! function_exists( 'cpbpwc_forget_design_price_line' ) ) :
	/**
	 * Drop one previously recorded asset after the customer removes it.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       Line type.
	 * @param int    $attachment_id Attachment ID, or 0 for the latest untyped line.
	 * @return void
	 */
	function cpbpwc_forget_design_price_line( $product_id, $type, $attachment_id = 0 ) {
		$product_id    = absint( $product_id );
		$type          = sanitize_key( $type );
		$attachment_id = absint( $attachment_id );
		if ( ! $product_id || ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		$seen  = cpbpwc_design_price_seen( $product_id );
		$next  = array();
		$dropped = false;
		foreach ( $seen as $line ) {
			if ( $dropped || ! is_array( $line ) || ( $line['type'] ?? '' ) !== $type ) {
				$next[] = $line;
				continue;
			}
			$line_id = (int) ( $line['id'] ?? 0 );
			if ( $attachment_id && $line_id !== $attachment_id ) {
				$next[] = $line;
				continue;
			}
			$dropped = true;
		}
		WC()->session->set( 'cpbpwc_price_seen_' . $product_id, $next );
	}
endif;

if ( ! function_exists( 'cpbpwc_price_design_lines_from_request' ) ) :
	/**
	 * Sum builder extras from assets this session has already stored.
	 *
	 * Posted pricing_lines are ignored. A tampered save cannot add or remove extras.
	 *
	 * @param int $product_id Product ID.
	 * @return float
	 */
	function cpbpwc_price_design_lines_from_request( $product_id ) {
		return cpbpwc_price_design_lines( $product_id, cpbpwc_design_price_seen( $product_id ) );
	}
endif;

if ( ! function_exists( 'cpbpwc_selected_canvas_fields_from_request' ) ) :
	/**
	 * Selected canvas and custom-background sides posted with a canvas save.
	 *
	 * @return array{canvas_id:int, user_bg_sides:string[]}
	 */
	function cpbpwc_selected_canvas_fields_from_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce checked by the caller.
		$canvas_id = isset( $_POST['cpbpwc_canvas_id'] ) ? absint( wp_unslash( $_POST['cpbpwc_canvas_id'] ) ) : 0;
		$sides     = array();
		if ( isset( $_POST['cpbpwc_user_bg_sides'] ) ) {
			$raw = wp_unslash( $_POST['cpbpwc_user_bg_sides'] );
			$raw = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
			if ( is_array( $raw ) ) {
				foreach ( array_slice( $raw, 0, 20 ) as $side ) {
					$side = sanitize_key( (string) $side );
					if ( '' !== $side ) {
						$sides[] = $side;
					}
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return array(
			'canvas_id'     => $canvas_id,
			'user_bg_sides' => array_values( array_unique( $sides ) ),
		);
	}
endif;

if ( ! function_exists( 'cpbpwc_selected_canvas_price' ) ) :
	/**
	 * Canvas and view extras for the canvas the customer designed on.
	 *
	 * Mirrors the storefront total: a multi-view canvas charges every view
	 * (view price, else the canvas SET PRICE); a single canvas charges its price.
	 * A side with a customer-uploaded background charges the upload fee instead.
	 * Prices come from product meta; the client only says which canvas it used.
	 *
	 * @param int      $product_id    Product ID.
	 * @param int      $canvas_id     Primary attachment ID of the selected canvas.
	 * @param string[] $user_bg_sides Side keys (v0, v1, _bg) with a customer background.
	 * @param int      $variation_id  Variation ID, to honour views mapped to variations.
	 * @return float
	 */
	function cpbpwc_selected_canvas_price( $product_id, $canvas_id, $user_bg_sides = array(), $variation_id = 0 ) {
		$product_id = absint( $product_id );
		$canvas_id  = absint( $canvas_id );
		if ( ! $product_id || ! $canvas_id || ! function_exists( 'cpbpwc_get_all_images' ) ) {
			return 0.0;
		}

		$data = cpbpwc_get_all_images( $product_id, 'thumbnail' );
		$row  = null;
		foreach ( isset( $data['images'] ) && is_array( $data['images'] ) ? $data['images'] : array() as $image ) {
			if ( isset( $image['id'] ) && (int) $image['id'] === $canvas_id ) {
				$row = $image;
				break;
			}
		}
		if ( null === $row ) {
			// Not one of this product's canvases: charge nothing rather than guess.
			return 0.0;
		}

		$user_bg_sides = is_array( $user_bg_sides ) ? $user_bg_sides : array();
		$bg_fee        = function_exists( 'cpbpwc_get_user_upload_bg_price' ) ? (float) cpbpwc_get_user_upload_bg_price( $product_id ) : 0.0;
		$variation_id  = absint( $variation_id );

		$views = array();
		foreach ( isset( $row['views'] ) && is_array( $row['views'] ) ? $row['views'] : array() as $view ) {
			$mapped = isset( $view['variations'] ) && is_array( $view['variations'] ) ? $view['variations'] : array();
			if ( $variation_id && ! empty( $mapped ) && ! in_array( $variation_id, array_map( 'absint', $mapped ), true ) ) {
				continue;
			}
			$views[] = $view;
		}

		if ( count( $views ) > 1 ) {
			$total = 0.0;
			foreach ( $views as $view ) {
				$key    = isset( $view['key'] ) ? sanitize_key( (string) $view['key'] ) : '';
				$total += ( '' !== $key && in_array( $key, $user_bg_sides, true ) )
					? $bg_fee
					: max( 0.0, (float) ( $view['price'] ?? 0 ) );
			}
			return $total;
		}

		if ( ! empty( $user_bg_sides ) ) {
			return $bg_fee;
		}

		// One view left (single canvas, or only one view mapped to this variation): its own price.
		if ( 1 === count( $views ) ) {
			return max( 0.0, (float) ( $views[0]['price'] ?? 0 ) );
		}

		return max( 0.0, (float) ( $row['price'] ?? 0 ) );
	}
endif;

if ( ! function_exists( 'cpbpwc_design_price_snapshot_key' ) ) :
	/**
	 * Session key for one saved design's priced assets.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $hash       Design hash.
	 * @return string
	 */
	function cpbpwc_design_price_snapshot_key( $product_id, $hash ) {
		return 'cpbpwc_price_lines_' . absint( $product_id ) . '_' . cpbpwc_sanitize_design_hash( $hash );
	}
endif;

if ( ! function_exists( 'cpbpwc_store_design_price_snapshot' ) ) :
	/**
	 * Freeze the assets recorded right now for a saved (not yet carted) design.
	 *
	 * Batch Designs saves several designs before adding them, so each must keep
	 * the extras it had when saved rather than whatever the canvas holds later.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $hash       Design hash.
	 * @return void
	 */
	function cpbpwc_store_design_price_snapshot( $product_id, $hash ) {
		if ( ! absint( $product_id ) || '' === cpbpwc_sanitize_design_hash( $hash ) || ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		WC()->session->set( cpbpwc_design_price_snapshot_key( $product_id, $hash ), cpbpwc_design_price_seen( $product_id ) );
	}
endif;

if ( ! function_exists( 'cpbpwc_take_design_price_snapshot' ) ) :
	/**
	 * Read and clear a saved design's priced assets.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $hash       Design hash.
	 * @return array<int, array<string, mixed>>|null Null when no snapshot exists.
	 */
	function cpbpwc_take_design_price_snapshot( $product_id, $hash ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return null;
		}
		$key  = cpbpwc_design_price_snapshot_key( $product_id, $hash );
		$snap = WC()->session->get( $key, null );
		if ( ! is_array( $snap ) ) {
			return null;
		}
		WC()->session->__unset( $key );
		return $snap;
	}
endif;

if ( ! function_exists( 'cpbpwc_price_design_lines' ) ) :
	/**
	 * Sum builder extras for a list of recorded assets.
	 *
	 * @param int                              $product_id Product ID.
	 * @param array<int, array<string, mixed>> $lines      Recorded asset lines.
	 * @return float
	 */
	function cpbpwc_price_design_lines( $product_id, $lines ) {
		$product_id = absint( $product_id );
		if ( ! $product_id || empty( $lines ) || ! is_array( $lines ) ) {
			return 0.0;
		}

		$user_clip = function_exists( 'cpbpwc_get_user_upload_clipart_price' ) ? (float) cpbpwc_get_user_upload_clipart_price( $product_id ) : 0.0;
		$user_bg   = function_exists( 'cpbpwc_get_user_upload_bg_price' ) ? (float) cpbpwc_get_user_upload_bg_price( $product_id ) : 0.0;
		$ai_price  = get_post_meta( $product_id, 'cpbpwc_ai_clipart_variation_price', true );
		$ai_price  = is_numeric( $ai_price ) ? max( 0.0, (float) $ai_price ) : 0.0;

		$total = 0.0;
		foreach ( $lines as $line ) {
			switch ( $line['type'] ) {
				case 'user_clipart':
					$total += $user_clip;
					break;
				case 'user_bg':
					$total += $user_bg;
					break;
				case 'ai':
					$total += $ai_price;
					break;
				case 'clipart':
				case 'view':
				case 'template':
					$attachment_id = ! empty( $line['id'] ) ? absint( $line['id'] ) : 0;
					if ( ! $attachment_id && ! empty( $line['src'] ) ) {
						$attachment_id = cpbpwc_attachment_id_from_src( $line['src'] );
					}
					$total += cpbpwc_catalog_asset_price( $product_id, $attachment_id );
					break;
			}
		}

		return max( 0.0, $total );
	}
endif;
