<?php

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

class Order_Email {

	/**
	 * Order_Email constructor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_email_order_items_args', array( $this, 'enable_order_image' ) );
		add_filter( 'woocommerce_order_item_thumbnail', array( $this, 'replace_with_designed_image' ), 10, 2 );
	}

	/**
	 * Enable to show image in order email
	 */
	public function enable_order_image( $args ) {

		$args['show_image'] = true;

		return $args;
	}

	/**
	 * Replace order image with designed image
	 */
	public function replace_with_designed_image( $image, $item ) {

		$product_id = $item->get_product_id();
		$item_id = $item->get_id();

		if ( cpbpwc_is_enabled( $product_id ) ) {

			if ( wc_get_order_item_meta( $item_id, 'cpbpwc_order' ) ) {
				$hash = wc_get_order_item_meta( $item_id, 'cpbpwc_order' );
				$dir = wp_get_upload_dir()['baseurl'] . '/cpbpwc';
				$image = "{$hash}-{$product_id}.jpeg";
				$image = '<img src="' . $dir . '/' . $image . '" width="32" height="32"  class="woocommerce-placeholder wp-post-image" alt="Placeholder" loading="lazy" style="border: none; display: inline-block; font-size: 14px; font-weight: bold; height: auto; outline: none; text-decoration: none; text-transform: capitalize; vertical-align: middle; margin-right: 10px; max-width: 100%;" border="0" />';
			}
		}

		return $image;
	}
}

new Order_Email();
