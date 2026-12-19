<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_get_product_images' ) ) :
	function cpbpwc_get_product_images( $post_id, $category ) {

		return get_post_meta( $post_id, "cpbpwc_product_{$category}", true );
	}
endif;

if ( ! function_exists( 'cpbpwc_remove_product_image' ) ) :
	/**
	 * Removes a product.
	 *
	 * @param string $category Post Category.
	 * @param int    $attachment_id Attachment ID.
	 *
	 * @return bool
	 * @since 1.0
	 * @version 1.0
	 */
	function cpbpwc_remove_product_image( $category, $attachment_id ) {
		$images = get_option( "cpbpwc_product_{$category}" );

		if ( $images && in_array( $attachment_id, $images, true ) ) {
			$key = array_search( $attachment_id, $images, true );

			unset( $images[ $key ] );

			return update_option( "cpbpwc_product_{$category}", $images );
		}

		return false;
	}
endif;

/**
 * Gets all images of builder
 *
 * @param int    $post_id Post id.
 * @param string $size Image size.
 *
 * @return array[]
 * @since 1.0
 * @version 1.0
 */
if ( ! function_exists( 'cpbpwc_get_all_images' ) ) :
	function cpbpwc_get_all_images( $post_id, $size = 'full' ) {

		$images   = array();
		$builders = array();
		$product_images = cpbpwc_get_product_images( $post_id, 'images' );

		if ( $product_images ) {

			$pricing = get_post_meta( $post_id, 'cpbpwc_product_images_variation_pricing', true );
			$backs   = get_post_meta( $post_id, 'cpbpwc_product_images_back', true );
			if ( ! is_array( $backs ) ) {
				$backs = array();
			}
			$views_meta = get_post_meta( $post_id, 'cpbpwc_product_canvas_views', true );
			if ( ! is_array( $views_meta ) ) {
				$views_meta = array();
			}

			foreach ( $product_images as $key => $value ) {

				// Per-canvas default (SET VARIATION). Reset each row so prices do not leak across canvases.
				$price = 0;
				if ( $pricing && is_array( $pricing ) && array_key_exists( $value, $pricing ) ) {
					$price = $pricing[ $value ];
				}

				$main_id = absint( $value );
				$views   = isset( $views_meta[ $key ] ) && is_array( $views_meta[ $key ] ) ? $views_meta[ $key ] : array();

				if ( empty( $views ) ) {
					$views = array(
						array(
							'label' => '',
							'id'    => $main_id,
						),
					);
				}

				$views_out = array();
				$vk        = 0;
				foreach ( $views as $v ) {
					$vid = isset( $v['id'] ) ? absint( $v['id'] ) : 0;
					if ( ! $vid || ! wp_attachment_is_image( $vid ) ) {
						continue;
					}
					$vlabel = isset( $v['label'] ) ? sanitize_text_field( $v['label'] ) : __( 'View', 'cpbpwc' );
					if ( '' === $vlabel ) {
						$vlabel = __( 'View', 'cpbpwc' );
					}
					$vprice = 0;
					if ( isset( $v['price'] ) && is_numeric( $v['price'] ) ) {
						$vprice = max( 0, (int) $v['price'] );
					} elseif ( $pricing && is_array( $pricing ) && array_key_exists( $vid, $pricing ) ) {
						$vprice = max( 0, (int) $pricing[ $vid ] );
					} else {
						$vprice = max( 0, (int) $price );
					}
					$view_row = array(
						'key'   => 'v' . $vk,
						'label' => $vlabel,
						'id'    => $vid,
						'url'   => wp_get_attachment_image_url( $vid, $size ),
						'price' => $vprice,
					);
					if ( isset( $v['variations'] ) && is_array( $v['variations'] ) ) {
						$mapped = array();
						foreach ( $v['variations'] as $mapped_vid ) {
							$mapped_vid = absint( $mapped_vid );
							if ( $mapped_vid > 0 ) {
								$mapped[] = $mapped_vid;
							}
						}
						$view_row['variations'] = array_values( array_unique( $mapped ) );
					}
					$views_out[] = $view_row;
					++$vk;
				}

				if ( empty( $views_out ) && $main_id && wp_attachment_is_image( $main_id ) ) {
					$views_out[] = array(
						'key'   => 'v0',
						'label' => __( 'View', 'cpbpwc' ),
						'id'    => $main_id,
						'url'   => wp_get_attachment_image_url( $main_id, $size ),
						'price' => max( 0, (int) $price ),
					);
				}

				$primary_id = $views_out ? (int) $views_out[0]['id'] : $main_id;
				$row_price  = $views_out ? (int) $views_out[0]['price'] : (int) $price;
				$row        = array(
					'id'    => $primary_id,
					'price' => $row_price,
					'title' => '',
					'url'   => $views_out ? $views_out[0]['url'] : wp_get_attachment_image_url( $value, $size ),
					'views' => $views_out,
				);
				if ( count( $views_out ) > 1 ) {
					$row['back_id']  = (int) $views_out[1]['id'];
					$row['back_url'] = $views_out[1]['url'];
				} else {
					$row['back_id']  = 0;
					$row['back_url'] = '';
				}
				$images[] = $row;

			}

		}

		$product_images = cpbpwc_get_product_images( $post_id, 'builders' );

		if ( $product_images ) {

			$pricing = get_post_meta( $post_id, 'cpbpwc_product_builders_variation_pricing', true );

			foreach ( $product_images as $key => $value ) {

				$price = 0;
				if ( $pricing && is_array( $pricing ) && array_key_exists( $value, $pricing ) ) {
					$price = $pricing[ $value ];
				}

				$builders[] = array(
					'id'    => (int) $value,
					'price' => $price,
					'title' => '',
					'url'   => wp_get_attachment_image_url( $value, $size ),
				);

			}

		}

		return array(
			'images'   => $images,
			'builders' => $builders,
		);
	}
endif;
