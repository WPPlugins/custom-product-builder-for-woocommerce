<?php
/**
 * Class: Order
 * @package Custom Product Builder Pro For WooCommerce
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Order
 */
class Order {

	/**
	 * Order instance.
	 */
	private static $instance;

	/**
	 * Gets Instance
	 */
	public static function get_instance() {

		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Init constructor.
	 */
	public function __construct() {
		$this->add_actions();
	}

	/**
	 * Add Actions
	 */
	public function add_actions() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_order_design_styles' ) );
		add_filter( 'woocommerce_admin_order_item_thumbnail', array( $this, 'ordered_image' ), 10, 3 );
		add_filter( 'woocommerce_order_item_thumbnail', array( $this, 'ordered_image' ), 10, 3 );
		add_filter( 'woocommerce_email_order_item_thumbnail', array( $this, 'ordered_image' ), 10, 3 );
		add_action( 'woocommerce_order_item_meta_end', array( $this, 'display_design_in_order' ), 10, 4 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hide_design_meta' ) );
		add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'hide_design_meta_key' ), 10, 3 );
		add_filter( 'woocommerce_order_item_display_meta_value', array( $this, 'hide_design_meta_value' ), 10, 3 );
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'remove_design_meta_from_display' ), 10, 2 );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'admin_post_cpbpwc_download_order_zip', array( $this, 'download_order_zip' ) );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'dispatch_order_webhook' ), 20, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'dispatch_order_webhook' ), 20, 1 );

		if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			add_filter( 'woocommerce_order_item_name', array( $this, 'add_design_to_order_item_name' ), 10, 2 );
		}
	}

	/**
	 * Enqueue checkout / order design preview styles.
	 */
	/**
	 * POST a signed payload when a customized order is placed.
	 *
	 * @param int|\WC_Order $order Order ID or object.
	 * @return void
	 */
	public function dispatch_order_webhook( $order ) {
		if ( ! class_exists( Toolkit_Api::class ) || ! Toolkit_Api::is_enabled( 'webhook' ) ) {
			return;
		}

		$settings = Toolkit_Api::get_addon_settings( 'webhook' );
		$url      = isset( $settings['webhook_url'] ) ? esc_url_raw( (string) $settings['webhook_url'] ) : '';
		if ( '' === $url || ! wp_http_validate_url( $url ) ) {
			return;
		}

		$events = isset( $settings['webhook_events'] ) && is_array( $settings['webhook_events'] ) ? $settings['webhook_events'] : array( 'order_created' );
		if ( ! in_array( 'order_created', $events, true ) ) {
			return;
		}

		$order = $order instanceof \WC_Order ? $order : wc_get_order( $order );
		if ( ! $order ) {
			return;
		}

		if ( $order->get_meta( '_cpbpwc_webhook_sent' ) ) {
			return;
		}

		$payload = wp_json_encode(
			array(
				'event'    => 'order_created',
				'order_id' => $order->get_id(),
				'total'    => $order->get_total(),
				'currency' => $order->get_currency(),
				'status'   => $order->get_status(),
			)
		);
		$secret  = isset( $settings['secret'] ) ? (string) $settings['secret'] : '';
		$headers = array( 'Content-Type' => 'application/json' );
		if ( '' !== $secret ) {
			$headers['X-CPBPWC-Signature'] = hash_hmac( 'sha256', $payload, $secret );
		}

		wp_remote_post(
			$url,
			array(
				'timeout' => 8,
				'headers' => $headers,
				'body'    => $payload,
			)
		);

		$order->update_meta_data( '_cpbpwc_webhook_sent', '1' );
		$order->save();
	}

	public function enqueue_order_design_styles() {
		if ( ! function_exists( 'is_checkout' ) ) {
			return;
		}

		$load = is_checkout() || is_cart() || is_order_received_page();
		if ( ! $load && function_exists( 'is_wc_endpoint_url' ) ) {
			$load = is_wc_endpoint_url( 'view-order' );
		}

		if ( ! $load ) {
			return;
		}

		$css_path = CPBPWC_PLUGIN_URL . '/assets/css/cpbpwc-order-design.css';
		$css_file = dirname( CPBPWC_PLUGIN_FILE ) . '/assets/css/cpbpwc-order-design.css';
		$ver      = file_exists( $css_file ) ? (string) filemtime( $css_file ) : CPBPWC_VERSION;

		wp_enqueue_style( 'cpbpwc-order-design', $css_path, array(), $ver );
	}

	/**
	 * SVG icon for design preview header.
	 *
	 * @return string
	 */
	private function design_preview_icon_svg() {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a5 5 0 0 1 5 5c0 1.37-.56 2.61-1.46 3.5L12 14l-3.54-3.5A4.98 4.98 0 0 1 7 7a5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3m-5 14v-2h10v2H7z"/></svg>';
	}

	/**
	 * SVG icon for zoom hint on preview link.
	 *
	 * @return string
	 */
	private function design_zoom_icon_svg() {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>';
	}

	/**
	 * Render customer-facing design preview card.
	 *
	 * @param array<int, array{url: string, label: string}> $entries Design images.
	 */
	private function render_customer_design_preview( $entries ) {
		cpbpwc_load_template(
			'order-customer-design',
			array(
				'entries'          => $entries,
				'preview_icon_svg' => $this->design_preview_icon_svg(),
				'zoom_icon_svg'    => $this->design_zoom_icon_svg(),
			),
			'frontend'
		);
	}

	/**
	 * Get design image URL for order item
	 */
	private function get_design_image_url( $item_id, $product_id ) {

		if ( function_exists( 'cpbpwc_get_order_item_design_url' ) ) {
			return cpbpwc_get_order_item_design_url( $item_id, $product_id );
		}

		return false;
	}

	/**
	 * Per-view design images when a multiview manifest exists (thank-you, account, admin).
	 */
	private function get_multiview_design_entries( $item_id, $product_id ) {
		if ( function_exists( 'cpbpwc_get_order_item_multiview_entries' ) ) {
			return cpbpwc_get_order_item_multiview_entries( $item_id, $product_id );
		}
		return array();
	}

	/**
	 * Show Ordered image to order item thumbnail
	 */
	public function ordered_image( $image, $item_id, $item = null ) {

		if ( is_null( $item ) && is_object( $item_id ) ) {
			$item    = $item_id;
			$item_id = is_callable( array( $item, 'get_id' ) ) ? $item->get_id() : null;
		} elseif ( is_object( $item_id ) && is_callable( array( $item_id, 'get_product_id' ) ) ) {
			// Backward compatibility
			$item     = $item_id;
			$item_id  = is_callable( array( $item, 'get_id' ) ) ? $item->get_id() : null;
		}

		if ( ! is_object( $item ) || ! is_callable( array( $item, 'get_product_id' ) ) ) {
			return $image;
		}

		$product_id = $item->get_product_id();

		if ( function_exists( 'cpbpwc_is_enabled' ) && cpbpwc_is_enabled( $product_id ) ) {
			$image_url = $this->get_design_image_url( $item_id, $product_id );

			if ( $image_url ) {

				if ( is_admin() ) {
					add_filter( 'woocommerce_admin_html_order_item_class', array( $this, 'add_class' ) );
				}

				$image = "<img src='" . esc_url( $image_url ) . "' alt='" . esc_attr__( 'Custom Design', 'cpbpwc' ) . "' style='max-width: 60px; height: auto; border-radius: 4px;' />";
			}
		}

		return $image;
	}

	/**
	 * Adds class to designed product
	 */
	public function add_class() {
		return 'cpbpwc-zoom';
	}

	/**
	 * Adds design image after product name in order details and emails
	 */
	public function add_design_to_order_item_name( $item_name, $item ) {
		if ( ! is_object( $item ) || ! is_callable( array( $item, 'get_product_id' ) ) || ! is_callable( array( $item, 'get_id' ) ) ) {
			return $item_name;
		}

		$product_id = $item->get_product_id();
		$item_id = $item->get_id();

		if ( function_exists( 'cpbpwc_is_enabled' ) && cpbpwc_is_enabled( $product_id ) ) {
			$image_url = $this->get_design_image_url( $item_id, $product_id );
			if ( $image_url ) {
				$item_name .= '<div class="cpbpwc-order-item-design-preview">';
				$item_name .= '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr__( 'Custom Design Preview', 'cpbpwc' ) . '" loading="lazy" />';
				$item_name .= '</div>';
			}
		}

		return $item_name;
	}

	/**
	 * Display design image in order details (Customer side - Order received, My Account)
	 */
	public function display_design_in_order( $item_id, $item, $order, $plain_text ) {

		if ( $plain_text || ! is_object( $item ) || ! is_callable( array( $item, 'get_product_id' ) ) ) {
			return;
		}

		$product_id = $item->get_product_id();

		if ( function_exists( 'cpbpwc_is_enabled' ) && cpbpwc_is_enabled( $product_id ) ) {
			$mv = $this->get_multiview_design_entries( $item_id, $product_id );
			if ( ! empty( $mv ) ) {
				$this->render_customer_design_preview( $mv );
				return;
			}

			$image_url = $this->get_design_image_url( $item_id, $product_id );
			if ( $image_url ) {
				$this->render_customer_design_preview(
					array(
						array(
							'url'   => $image_url,
							'label' => '',
						),
					)
				);
			}
		}
	}

	/**
	 * Hide design meta from default meta display
	 */
	public function hide_design_meta( $hidden_meta ) {
		$hidden_meta[] = 'cpbpwc_design_image';
		$hidden_meta[] = '_cpbpwc_design_image';
		$hidden_meta[] = 'cpbpwc_order';
		$hidden_meta[] = '_cpbpwc_order';
		$hidden_meta[] = 'cpbpwc_hash';
		$hidden_meta[] = '_cpbpwc_hash';
		$hidden_meta[] = 'cpbpwc_product_id';
		$hidden_meta[] = '_cpbpwc_product_id';

		return $hidden_meta;
	}

	/**
	 * Hide design meta key from being displayed
	 */
	public function hide_design_meta_key( $display_key, $meta, $item ) {
		$hidden_keys = array(
			'cpbpwc_order',
			'_cpbpwc_order',
			'cpbpwc_design_image',
			'_cpbpwc_design_image',
			'cpbpwc_hash',
			'_cpbpwc_hash',
			'cpbpwc_product_id',
			'_cpbpwc_product_id',
		);

		if (in_array( $meta->key, $hidden_keys, true ) ) {
			return false;
		}

		return $display_key;
	}

	/**
	 * Hide design meta value from being displayed
	 */
	public function hide_design_meta_value( $display_value, $meta, $item ) {
		$hidden_keys = array(
			'cpbpwc_order',
			'_cpbpwc_order',
			'cpbpwc_design_image',
			'_cpbpwc_design_image',
			'cpbpwc_hash',
			'_cpbpwc_hash',
			'cpbpwc_product_id',
			'_cpbpwc_product_id',
		);

		if ( in_array( $meta->key, $hidden_keys, true ) ) {
			return false;
		}

		return $display_value;
	}

	/**
	 * Remove design meta from formatted meta data array before display
	 */
	public function remove_design_meta_from_display( $formatted_meta, $item ) {
		$hidden_keys = array(
			'cpbpwc_order',
			'_cpbpwc_order',
			'cpbpwc_design_image',
			'_cpbpwc_design_image',
			'cpbpwc_hash',
			'_cpbpwc_hash',
			'cpbpwc_product_id',
			'_cpbpwc_product_id',
		);

		if ( is_array( $formatted_meta ) ) {
			foreach ( $formatted_meta as $key => $meta ) {
				$meta_key = is_object( $meta ) && isset( $meta->key ) ? $meta->key : ( is_array( $meta ) && isset( $meta['key'] ) ? $meta['key'] : $key );

				if ( in_array( $meta_key, $hidden_keys, true ) ) {
					unset( $formatted_meta[ $key ] );
				}
			}
		}

		return $formatted_meta;
	}

	/**
	 * Adds meta box
	 */
	public function add_meta_box() {

		$screen = 'shop_order';

		if ( class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' ) ) {
			$screen = wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
			? wc_get_page_screen_id( 'shop-order' )
			: 'shop_order';
		}

		add_meta_box(
			'cpbpwc-order-assets',
			__( 'Custom Product Builder Order Assets', 'cpbpwc' ),
			array( $this, 'render_assets' ),
			$screen,
			'advanced',
			'high'
		);
	}

	/**
	 * Renders the assets
	 */
	public function render_assets( $order ) {
		$order = ( $order instanceof \WP_Post ) ? wc_get_order( $order->ID ) : $order;

		if ( ! $order ) {
			return;
		}

		$recover_nonce = isset( $_POST['cpbpwc_recover_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['cpbpwc_recover_nonce'] ) ) : '';
		if ( isset( $_POST['cpbpwc_recover_hash'] ) && isset( $_POST['cpbpwc_recover_item_id'] ) &&
			 $recover_nonce && wp_verify_nonce( $recover_nonce, 'cpbpwc_recover_hash' ) ) {
			$hash = sanitize_text_field( $_POST['cpbpwc_recover_hash'] );
			$item_id = absint( $_POST['cpbpwc_recover_item_id'] );
			wc_update_order_item_meta( $item_id, 'cpbpwc_order', $hash );
			echo '<div class="notice notice-success" style="padding: 10px; margin: 10px 0;"><strong>Success!</strong> Hash recovered. Please refresh the page.</div>';
		}

		$html = '';
		$has_designs = false;

		foreach ( $order->get_items() as $item_id => $item ) {

			$product_id = $item->get_product_id();

			if ( cpbpwc_is_enabled( $product_id ) ) {

				$hash = wc_get_order_item_meta( $item_id, 'cpbpwc_order' );

				if ( empty( $hash ) ) {
					$upload_base = wp_upload_dir()['basedir'] . '/cpbpwc/';
					if ( is_dir( $upload_base ) ) {
						$files = glob( $upload_base . "*-{$product_id}.{jpeg,jpg,png}", GLOB_BRACE );
						if ( ! empty( $files ) ) {
							$html .= '<div style="margin: 15px 0; padding: 12px; background: #fff3cd; border-left: 4px solid #ffc107;">';
							$html .= '<strong style="color: #856404;">⚠ Design Hash Missing</strong><br/>';
							$html .= '<p style="margin: 8px 0; color: #856404; font-size: 13px;">Found possible design files for this product. Click to recover:</p>';
							foreach ( $files as $file ) {
								$basename = basename( $file );
								preg_match( '/^(.+)-\d+\.(jpeg|jpg|png)$/', $basename, $matches );
								if ( isset( $matches[1] ) ) {
									$possible_hash = $matches[1];
									$html .= '<form method="post" style="display:inline-block; margin: 5px;">';
									$html .= '<input type="hidden" name="cpbpwc_recover_hash" value="' . esc_attr( $possible_hash ) . '"/>';
									$html .= '<input type="hidden" name="cpbpwc_recover_item_id" value="' . esc_attr( $item_id ) . '"/>';
									wp_nonce_field( 'cpbpwc_recover_hash', 'cpbpwc_recover_nonce' );
									$html .= '<button type="submit" class="button button-small button-primary">Use Hash: ' . esc_html( $possible_hash ) . '</button>';
									$html .= '</form>';
								}
							}
							$html .= '</div>';
						}
					}
					continue;
				}

				$has_designs = true;
				$image       = cpbpwc_get_image_url( $product_id, $hash );
				$item_title  = $item->get_name();

				$html .= '<h3 style="margin-top: 20px; margin-bottom: 10px; color: #333;">' . esc_html( $item_title ) . '</h3>';

				$mv_rows = function_exists( 'cpbpwc_get_order_item_multiview_entries' )
					? cpbpwc_get_order_item_multiview_entries( $item_id, $product_id )
					: array();

				if ( ! empty( $mv_rows ) ) {
					$html .= '<h4 style="margin: 0 0 10px; color: #333; font-size: 13px;">' . esc_html__( 'Design views', 'cpbpwc' ) . '</h4>';
					$html .= '<div class="cpbpwc-order-assets-mv-row">';
					foreach ( $mv_rows as $mvr ) {
						$html .= '<div class="cpbpwc-order-assets-mv-cell">';
						$html .= '<a href="' . esc_url( $mvr['url'] ) . '" target="_blank" rel="noopener noreferrer">';
						$html .= '<img src="' . esc_url( $mvr['url'] ) . '" alt="" />';
						$html .= '</a>';
						if ( ! empty( $mvr['label'] ) ) {
							$html .= '<small>' . esc_html( $mvr['label'] ) . '</small>';
						}
						$html .= '</div>';
					}
					$html .= '</div>';
				} elseif ( $image ) {
					$html .= "<a href='" . esc_url( $image ) . "' target='_blank' rel='noopener noreferrer' style='display: inline-block;'>";
					$html .= "<img src='" . esc_url( $image ) . "' style='max-width: 200px; height: auto; border: 2px solid #ddd; padding: 5px; background: #fff; border-radius: 4px;' alt='' />";
					$html .= '</a>';
				} else {
					$html .= "<p style='color: #d63638; font-style: italic;'>⚠ Design image file not found</p>";
				}

				$upload_dir = trailingslashit( wp_upload_dir()['basedir'] ) . "cpbpwc/{$hash}";

				if ( is_dir( $upload_dir ) ) {
					$files = scandir( $upload_dir );

					if ( $files ) {
						$files = array_diff( $files, array( '.', '..' ) );

						if ( ! empty( $files ) ) {
							$html .= '<h4 style="margin-top: 15px; margin-bottom: 8px; color: #555; font-size: 13px;">Additional Assets:</h4>';
							$html .= '<div style="display: flex; gap: 10px; flex-wrap: wrap;">';

							foreach ( $files as $file ) {
								$html .= "<a href='" . WP_CONTENT_URL . "/uploads/cpbpwc/{$hash}/{$file}' target='_blank' style='display: block;'>";
								$html .= "<img src='" . WP_CONTENT_URL . "/uploads/cpbpwc/{$hash}/{$file}' style='width: 60px; height: 60px; object-fit: cover; border: 1px solid #ddd; padding: 2px; background: #fff; border-radius: 3px;' />";
								$html .= '</a>';
							}

							$html .= '</div>';
						}
					}
				}

				$html .= '<hr style="margin: 20px 0; border: none; border-top: 1px solid #eee;"/>';
			}

		}

		if ( $has_designs ) {
			$zip_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=cpbpwc_download_order_zip&order_id=' . $order->get_id() ),
				'cpbpwc_download_order_zip_' . $order->get_id()
			);
			$html    = '<p><a class="button button-primary" href="' . esc_url( $zip_url ) . '">' . esc_html__( 'Download ZIP', 'cpbpwc' ) . '</a></p>' . $html;
		}

		if ( ! $has_designs && empty( $html ) ) {
			echo '<p style="color: #666; font-style: italic;">No custom designs found for this order.</p>';
		} else {
			echo wp_kses_post( $html );
		}
	}

	/**
	 * Stream the order design archive from the WooCommerce order screen.
	 *
	 * @return void
	 */
	public function download_order_zip() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to download these assets.', 'cpbpwc' ), '', array( 'response' => 403 ) );
		}

		$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
		check_admin_referer( 'cpbpwc_download_order_zip_' . $order_id );

		$order = $order_id ? wc_get_order( $order_id ) : false;
		$file  = ( $order && function_exists( 'cpbpwc_build_order_assets_zip' ) ) ? cpbpwc_build_order_assets_zip( $order ) : false;
		if ( ! $file || ! is_readable( $file ) ) {
			wp_die( esc_html__( 'Could not build the asset archive.', 'cpbpwc' ), '', array( 'response' => 404 ) );
		}

		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="order-' . $order_id . '-assets.zip"' );
		header( 'Content-Length: ' . (string) filesize( $file ) );
		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- binary download.
		wp_delete_file( $file );
		exit;
	}
}

\CustomProductBuilderProWC\Order::get_instance();
