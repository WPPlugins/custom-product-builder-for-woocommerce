<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_get_image_url' ) ) :
	function cpbpwc_get_image_url( $product_id = '', $cart_hash = '', $type = 'url' ) {

		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$cart_hash  = empty( $cart_hash ) ? cpbpwc_get_cart_hash() : $cart_hash;

		if ( $cart_hash ) {
			$base_dir = wp_get_upload_dir()['basedir'] . '/cpbpwc';
			$dir = 'url' === $type ? wp_get_upload_dir()['baseurl'] . '/cpbpwc' : $base_dir;
			$extensions = array( '.jpeg', '.png', '.jpg' );

			foreach ( $extensions as $ext ) {
				$filename = "{$cart_hash}-{$product_id}{$ext}";
				$file_path = $base_dir . '/' . $filename;

				if ( file_exists( $file_path ) ) {
					$url = "{$dir}/{$filename}";

					if ( 'url' === $type ) {
						$mtime = filemtime( $file_path );
						$url   = add_query_arg( 'v', $mtime, $url );
					}
					return $url;
				}
			}
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_multiview_manifest_entries' ) ) :
	/**
	 * URLs + labels for per-view design files (not the stacked cart thumbnail).
	 *
	 * @param int         $product_id Product ID.
	 * @param string      $cart_hash  Session hash (without prefix).
	 * @param string|null $type       Optional. 'url' or 'path'.
	 * @return array<int, array{label: string, url: string}>
	 */
	function cpbpwc_get_multiview_manifest_entries( $product_id, $cart_hash = '', $type = 'url' ) {
		$product_id = absint( $product_id );
		$cart_hash  = $cart_hash ? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $cart_hash ) : cpbpwc_get_cart_hash();
		if ( ! $product_id || ! $cart_hash ) {
			return array();
		}
		$upload     = wp_get_upload_dir();
		$base_dir   = trailingslashit( $upload['basedir'] ) . 'cpbpwc';
		$baseurl    = trailingslashit( $upload['baseurl'] ) . 'cpbpwc';
		$manifest_n = $cart_hash . '-' . $product_id . '-mv-manifest.json';
		$manifest_p = $base_dir . '/' . $manifest_n;
		if ( ! is_readable( $manifest_p ) ) {
			return array();
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local manifest under uploads.
		$decoded = json_decode( (string) file_get_contents( $manifest_p ), true );
		if ( ! is_array( $decoded ) ) {
			return array();
		}
		$out = array();
		foreach ( $decoded as $row ) {
			if ( empty( $row['file'] ) || ! is_string( $row['file'] ) ) {
				continue;
			}
			$fn = basename( $row['file'] );
			if ( ! preg_match( '/^[a-zA-Z0-9_.-]+$/', $fn ) ) {
				continue;
			}
			$path = $base_dir . '/' . $fn;
			if ( ! is_file( $path ) ) {
				continue;
			}
			$label = isset( $row['label'] ) ? (string) $row['label'] : '';
			if ( 'path' === $type ) {
				$out[] = array(
					'label' => $label,
					'url'   => $path,
				);
			} else {
				$url = $baseurl . '/' . $fn;
				$url = add_query_arg( 'v', (string) filemtime( $path ), $url );
				$out[] = array(
					'label' => $label,
					'url'   => $url,
				);
			}
		}
		return $out;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_order_item_multiview_entries' ) ) :
	/**
	 * Per-view design images for a completed order line (uses line item hash meta).
	 *
	 * @param int $item_id    Order item ID.
	 * @param int $product_id Product ID.
	 * @return array<int, array{label: string, url: string}>
	 */
	function cpbpwc_get_order_item_multiview_entries( $item_id, $product_id ) {
		$hash = wc_get_order_item_meta( $item_id, 'cpbpwc_order', true );
		if ( ! $hash ) {
			return array();
		}
		return cpbpwc_get_multiview_manifest_entries( $product_id, (string) $hash );
	}
endif;

/**
 * Get design image URL for a specific order item.
 *
 * This helper is used on the order details / thank-you page and other
 * order contexts where we only have the order item ID and product ID.
 *
 * @param int $item_id    Order item ID.
 * @param int $product_id Product ID.
 *
 * @return string|bool URL string on success, false on failure.
 */
if (! function_exists( 'cpbpwc_get_order_item_design_url' ) ) :
	function cpbpwc_get_order_item_design_url( $item_id, $product_id ) {
		$design_image = wc_get_order_item_meta( $item_id, '_cpbpwc_design_image', true );

		if (empty( $design_image ) ) {
			$design_image = wc_get_order_item_meta( $item_id, 'cpbpwc_design_image', true );
		}

		if (! empty( $design_image ) ) {
			if (strpos( $design_image, 'order-' ) === 0 ) {
				$upload_dir = wp_upload_dir();
				$image_path = $upload_dir['basedir'] . '/cpbpwc/' . $design_image;

				if (file_exists( $image_path ) ) {
					return $upload_dir['baseurl'] . '/cpbpwc/' . $design_image;
				}
			} else {
				$image_url = cpbpwc_get_image_url( $product_id, $design_image );

				if ($image_url ) {
					return $image_url;
				}
			}
		}

		$cart_hash = wc_get_order_item_meta( $item_id, 'cpbpwc_order', true );

		if ($cart_hash ) {
			return cpbpwc_get_image_url( $product_id, $cart_hash );
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_order_item_uploaded_assets' ) ) :
	/**
	 * User-uploaded assets for an order line item.
	 *
	 * @param int    $item_id    Order item ID.
	 * @param int    $product_id Product ID.
	 * @param string $type       url|path.
	 * @return array<int, array{name: string, url: string, path: string}>
	 */
	function cpbpwc_get_order_item_uploaded_assets( $item_id, $product_id, $type = 'url' ) {
		unset( $product_id );
		$hash = wc_get_order_item_meta( $item_id, 'cpbpwc_order', true );
		if ( ! $hash ) {
			return array();
		}

		$hash       = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $hash );
		$upload     = wp_upload_dir();
		$assets_dir = trailingslashit( $upload['basedir'] ) . 'cpbpwc/' . $hash;
		$assets_url = trailingslashit( $upload['baseurl'] ) . 'cpbpwc/' . $hash;

		if ( ! is_dir( $assets_dir ) ) {
			return array();
		}

		$files = scandir( $assets_dir );
		if ( ! $files ) {
			return array();
		}

		$out = array();
		foreach ( array_diff( $files, array( '.', '..' ) ) as $file ) {
			$path = $assets_dir . '/' . $file;
			if ( ! is_file( $path ) ) {
				continue;
			}
			$out[] = array(
				'name' => $file,
				'url'  => $assets_url . '/' . rawurlencode( $file ),
				'path' => $path,
			);
		}

		return $out;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_order_item_gallery' ) ) :
	/**
	 * Design images and uploaded assets for a single order line item.
	 *
	 * @param int    $item_id    Order item ID.
	 * @param int    $product_id Product ID.
	 * @param string $item_name  Line item name.
	 * @return array<int, array<string, mixed>>
	 */
	function cpbpwc_get_order_item_gallery( $item_id, $product_id, $item_name = '' ) {
		$gallery = array();

		$mv_rows = cpbpwc_get_order_item_multiview_entries( $item_id, $product_id );
		if ( ! empty( $mv_rows ) ) {
			foreach ( $mv_rows as $row ) {
				$gallery[] = array(
					'url'       => $row['url'],
					'label'     => '' !== $row['label'] ? $row['label'] : __( 'Design view', 'cpbpwc' ),
					'type'      => 'design',
					'item_name' => $item_name,
				);
			}
		} else {
			$design_url = cpbpwc_get_order_item_design_url( $item_id, $product_id );
			if ( $design_url ) {
				$gallery[] = array(
					'url'       => $design_url,
					'label'     => __( 'Custom design', 'cpbpwc' ),
					'type'      => 'design',
					'item_name' => $item_name,
				);
			}
		}

		foreach ( cpbpwc_get_order_item_uploaded_assets( $item_id, $product_id ) as $asset ) {
			$gallery[] = array(
				'url'       => $asset['url'],
				'label'     => $asset['name'],
				'type'      => 'asset',
				'item_name' => $item_name,
			);
		}

		return $gallery;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_order_gallery' ) ) :
	/**
	 * All design images and assets across an order.
	 *
	 * @param int|\WC_Order $order Order ID or object.
	 * @return array<int, array<string, mixed>>
	 */
	function cpbpwc_get_order_gallery( $order ) {
		$order = is_numeric( $order ) ? wc_get_order( $order ) : $order;
		if ( ! $order ) {
			return array();
		}

		$gallery = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			$product_id = $item->get_product_id();
			if ( ! function_exists( 'cpbpwc_is_enabled' ) || ! cpbpwc_is_enabled( $product_id ) ) {
				continue;
			}
			$gallery = array_merge(
				$gallery,
				cpbpwc_get_order_item_gallery( $item_id, $product_id, $item->get_name() )
			);
		}

		return $gallery;
	}
endif;

if ( ! function_exists( 'cpbpwc_build_order_assets_zip' ) ) :
	/**
	 * Build a temporary zip of order design files and uploaded assets.
	 *
	 * @param int|\WC_Order $order Order ID or object.
	 * @return string|false Temp zip path or false on failure.
	 */
	function cpbpwc_build_order_assets_zip( $order ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return false;
		}

		$order = is_numeric( $order ) ? wc_get_order( $order ) : $order;
		if ( ! $order ) {
			return false;
		}

		$zip      = new \ZipArchive();
		$tmp_file = tempnam( sys_get_temp_dir(), 'cpbpwc-order-' . $order->get_id() );
		if ( ! $tmp_file || true !== $zip->open( $tmp_file, \ZipArchive::OVERWRITE ) ) {
			return false;
		}

		$added = 0;
		foreach ( $order->get_items() as $item_id => $item ) {
			$product_id = $item->get_product_id();
			if ( ! function_exists( 'cpbpwc_is_enabled' ) || ! cpbpwc_is_enabled( $product_id ) ) {
				continue;
			}

			$item_slug = sanitize_file_name( $item->get_name() );
			$prefix    = $item_slug ? $item_slug . '/' : 'item-' . $item_id . '/';

			$mv_rows = cpbpwc_get_multiview_manifest_entries( $product_id, (string) wc_get_order_item_meta( $item_id, 'cpbpwc_order', true ), 'path' );
			if ( ! empty( $mv_rows ) ) {
				foreach ( $mv_rows as $row ) {
					$path = $row['url'];
					if ( is_file( $path ) ) {
						$label    = $row['label'] ? sanitize_file_name( $row['label'] ) . '-' : '';
						$zip_name = $prefix . 'designs/' . $label . basename( $path );
						if ( $zip->addFile( $path, $zip_name ) ) {
							++$added;
						}
					}
				}
			} else {
				$hash = wc_get_order_item_meta( $item_id, 'cpbpwc_order', true );
				if ( $hash ) {
					$design_path = cpbpwc_get_image_url( $product_id, $hash, 'path' );
					if ( $design_path && is_file( $design_path ) ) {
						$zip_name = $prefix . 'designs/' . basename( $design_path );
						if ( $zip->addFile( $design_path, $zip_name ) ) {
							++$added;
						}
					}
				}
			}

			foreach ( cpbpwc_get_order_item_uploaded_assets( $item_id, $product_id, 'path' ) as $asset ) {
				if ( is_file( $asset['path'] ) ) {
					$zip_name = $prefix . 'assets/' . $asset['name'];
					if ( $zip->addFile( $asset['path'], $zip_name ) ) {
						++$added;
					}
				}
			}
		}

		$zip->close();

		if ( $added < 1 ) {
			@unlink( $tmp_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- temp file cleanup.
			return false;
		}

		return $tmp_file;
	}
endif;

if ( ! function_exists( 'cpbpwc_clear_cart_cookie' ) ) :
	/**
	 * Deletes cookie and transient
	 *
	 * @param int $product_id Product Id.
	 *
	 * @return bool
	 * @since 1.0
	 * @version 1.0
	 */
	function cpbpwc_clear_cart_cookie( $product_id = '' ) {
		$cart_hash = cpbpwc_get_cart_hash();
		if ( empty( $product_id ) ) {
			if ( isset( $_COOKIE['cpbpwc_cart'] ) ) {
				$cookie = sanitize_text_field( wp_unslash( $_COOKIE['cpbpwc_cart'] ) );
				unset( $_COOKIE['cpbpwc_cart'] );
				setcookie( 'cpbpwc_cart', '', time() - 3600, '/' );
				delete_transient( "cpbpwc_{$cookie}" );
				return true;
			}
		} elseif ( $cart_hash ) {
				$tran = get_transient( "cpbpwc_{$cart_hash}" );
			if ( $tran ) {
				if ( in_array( $product_id, $tran, true ) ) {
					$key = array_search( $product_id, $tran, true );
					unset( $tran[ $key ] );
					set_transient( "cpbpwc_{$cart_hash}", $tran, 86400 );
				}
			}
				delete_transient( "cpbpwc_product_price_{$cart_hash}_{$product_id}" );
				return true;
		}
		return false;
	}
endif;

/**
 * Get settings
 *
 * @param int $product_id Product ID.
 *
 * @since 1.2.0
 */
