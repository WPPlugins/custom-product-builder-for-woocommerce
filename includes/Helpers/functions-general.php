<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_is_enabled' ) ) :
	function cpbpwc_is_enabled( $product_id = '' ) {

		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( 'product_variation' === get_post_type( $product_id ) ) {
			$parent_id = wp_get_post_parent_id( $product_id );
			if ( $parent_id ) {
				$product_id = $parent_id;
			}
		}

		return get_post_meta( $product_id, 'enable_cpbpwc', true ) ? true : false;
	}
endif;

if ( ! function_exists( 'cpbpwc_sanitize_array' ) ) :
	/**
	 * Sanitizes array.
	 *
	 * @param array $args Array sanitizing.
	 *
	 * @return array
	 * @since 1.0
	 * @version 1.0
	 */
	function cpbpwc_sanitize_array( array $args ) {
		foreach ( $args as $key => $value ) {
			$args[ $key ] = sanitize_text_field( $value );
		}

		return $args;
	}
endif;

if ( ! function_exists( 'cpbpwc_parse_canvas_views_json' ) ) :
	/**
	 * Parse and sanitize canvas view rows (label + attachment id) from JSON or array.
	 *
	 * @param string|array $raw Posted value.
	 * @return array<int, array{label: string, id: int, price?: int}>
	 */
	function cpbpwc_parse_canvas_views_json( $raw ) {
		if ( is_array( $raw ) ) {
			$decoded = $raw;
		} elseif ( is_string( $raw ) && '' !== $raw ) {
			$decoded = json_decode( wp_unslash( $raw ), true );
		} else {
			return array();
		}
		if ( ! is_array( $decoded ) ) {
			return array();
		}
		$out = array();
		foreach ( $decoded as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( ! $id || ! wp_attachment_is_image( $id ) ) {
				continue;
			}
			$label = isset( $item['label'] ) ? sanitize_text_field( $item['label'] ) : '';
			$row = array(
				'label' => $label,
				'id'    => $id,
			);
			if ( isset( $item['price'] ) && is_numeric( $item['price'] ) ) {
				$row['price'] = max( 0, (int) $item['price'] );
			}
			// Preserve mapped WooCommerce variation IDs (multi-select in Canvas views modal).
			if ( isset( $item['variations'] ) ) {
				$raw_vids = $item['variations'];
				if ( is_string( $raw_vids ) ) {
					$decoded_vids = json_decode( $raw_vids, true );
					$raw_vids = is_array( $decoded_vids ) ? $decoded_vids : explode( ',', $raw_vids );
				}
				if ( is_array( $raw_vids ) ) {
					$vids = array();
					foreach ( $raw_vids as $vid ) {
						$vid = absint( $vid );
						if ( $vid > 0 ) {
							$vids[] = $vid;
						}
					}
					$row['variations'] = array_values( array_unique( $vids ) );
				}
			}
			$out[] = $row;
		}
		return $out;
	}
endif;
