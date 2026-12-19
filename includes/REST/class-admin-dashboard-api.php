<?php
/**
 * REST API for the Product Builder admin dashboard.
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Admin_Dashboard_Api
 */
final class Admin_Dashboard_Api {

	/**
	 * Design-related order item meta keys.
	 */
	const DESIGN_META_KEYS = array(
		'cpbpwc_order',
		'_cpbpwc_design_image',
		'cpbpwc_design_image',
		'cpbwc_order',
		'_cpbwc_design_image',
		'cpbwc_design_image',
	);

	/**
	 * Bootstrap hooks.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes() {
		register_rest_route(
			'cpbpwc/v1',
			'/dashboard-stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_dashboard_stats' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'days' => array(
						'default'           => 7,
						'sanitize_callback' => 'absint',
					),
					'from' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'to'   => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			'cpbpwc/v1',
			'/orders/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_order_details' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'id' => array(
						'validate_callback' => static function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
				),
			)
		);

		register_rest_route(
			'cpbpwc/v1',
			'/orders/(?P<id>\d+)/download',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'download_order_assets' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'id' => array(
						'validate_callback' => static function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
				),
			)
		);
	}

	/**
	 * Permission check.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Dashboard stats payload (REST).
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_dashboard_stats( $request ) {
		if ( ! function_exists( 'WC' ) ) {
			return rest_ensure_response( self::get_empty_stats_payload() );
		}

		try {
			if ( $request instanceof \WP_REST_Request ) {
				$from = self::normalize_date_param( $request->get_param( 'from' ) );
				$to   = self::normalize_date_param( $request->get_param( 'to' ) );

				if ( $from && $to ) {
					if ( $from > $to ) {
						return new \WP_Error(
							'cpbpwc_invalid_date_range',
							__( 'Invalid date range.', 'cpbpwc' ),
							array( 'status' => 400 )
						);
					}

					return rest_ensure_response( self::get_stats_data( 7, $from, $to ) );
				}

				$days = absint( $request->get_param( 'days' ) );
				if ( ! in_array( $days, array( 7, 14, 30, 90 ), true ) ) {
					$days = 7;
				}

				return rest_ensure_response( self::get_stats_data( $days ) );
			}

			return rest_ensure_response( self::get_stats_data( 7 ) );
		} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			return rest_ensure_response( self::get_empty_stats_payload() );
		}
	}

	/**
	 * Redact Pro-only chart/analytics fields for Free tier.
	 *
	 * Stat cards and recent orders remain available on Free; revenue charts and
	 * status analytics widgets must not expose live Pro analytics via the API.
	 *
	 * @param array<string, mixed> $payload Stats payload.
	 * @return array<string, mixed>
	 */
	public static function redact_pro_analytics_for_free( $payload ) {
		if ( ! is_array( $payload ) ) {
			return $payload;
		}

		if ( ! function_exists( 'cpbpwc_is_free' ) || ! cpbpwc_is_free() ) {
			return $payload;
		}

		$empty = self::get_empty_stats_payload();
		$payload['revenue_chart'] = isset( $empty['revenue_chart'] ) ? $empty['revenue_chart'] : array();
		$payload['orders_donut']  = isset( $empty['orders_donut'] ) ? $empty['orders_donut'] : array();

		if ( isset( $payload['cards']['trends'] ) && is_array( $payload['cards']['trends'] ) ) {
			$payload['cards']['trends'] = array(
				'orders_with_design' => 0.0,
				'total_revenue'      => 0.0,
				'avg_order_value'    => 0.0,
			);
		}

		return $payload;
	}

	/**
	 * Build dashboard stats (used by REST and admin page bootstrap).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_stats_data( $days = 7, $from = null, $to = null ) {
		global $cpbpwc_admin_dashboard_api;

		$days = absint( $days );
		if ( ! in_array( $days, array( 7, 14, 30, 90 ), true ) ) {
			$days = 7;
		}

		$from = self::normalize_date_param( $from );
		$to   = self::normalize_date_param( $to );

		if ( $cpbpwc_admin_dashboard_api instanceof self ) {
			$payload = $cpbpwc_admin_dashboard_api->build_stats_payload( $days, $from, $to );
		} else {
			$api     = new self();
			$payload = $api->build_stats_payload( $days, $from, $to );
		}

		return self::redact_pro_analytics_for_free( $payload );
	}

	/**
	 * Normalize YYYY-MM-DD query param.
	 *
	 * @param mixed $value Raw value.
	 * @return string|null
	 */
	public static function normalize_date_param( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return null;
		}

		$timestamp = strtotime( $value . ' 00:00:00' );
		if ( ! $timestamp ) {
			return null;
		}

		return gmdate( 'Y-m-d', $timestamp );
	}

	/**
	 * Assemble stats array.
	 *
	 * @return array<string, mixed>
	 */
	private function build_stats_payload( $days = 7, $from = null, $to = null ) {
		$days = absint( $days );
		if ( ! in_array( $days, array( 7, 14, 30, 90 ), true ) ) {
			$days = 7;
		}

		$from = self::normalize_date_param( $from );
		$to   = self::normalize_date_param( $to );

		$order_ids = $this->get_design_order_ids();

		if ( $from && $to ) {
			$period_orders = $this->filter_orders_by_dates( $order_ids, $from, $to );
			$range_days    = $this->count_days_in_range( $from, $to );
			$prev_range    = $this->get_previous_range( $from, $to );
			$prev_orders   = $this->filter_orders_by_dates( $order_ids, $prev_range['from'], $prev_range['to'] );
			$chart_days    = $range_days;
			$chart_from    = $from;
			$chart_to      = $to;
		} else {
			$period_orders = $this->filter_orders_by_days( $order_ids, $days );
			$prev_orders   = $this->filter_orders_by_days( $order_ids, $days, $days );
			$range_days    = $days;
			$chart_days    = $days;
			$chart_from    = null;
			$chart_to      = null;
		}

		$currency_symbol = function_exists( 'get_woocommerce_currency_symbol' )
			? get_woocommerce_currency_symbol()
			: '$';

		$payload = array(
			'period_days' => $range_days,
			'cards'       => array(
				'builder_products'   => $this->count_builder_products(),
				'orders_with_design' => count( $period_orders ),
				'total_revenue'      => $this->sum_order_revenue( $period_orders ),
				'avg_order_value'    => $this->avg_order_revenue( $period_orders ),
				'trends'             => array(
					'orders_with_design' => $this->percent_change( count( $period_orders ), count( $prev_orders ) ),
					'total_revenue'      => $this->percent_change(
						$this->sum_order_revenue( $period_orders ),
						$this->sum_order_revenue( $prev_orders )
					),
					'avg_order_value'    => $this->percent_change(
						$this->avg_order_revenue( $period_orders ),
						$this->avg_order_revenue( $prev_orders )
					),
				),
			),
			'revenue_chart' => $this->get_revenue_chart( $order_ids, $chart_days, $chart_from, $chart_to ),
			'orders_donut'  => $this->get_orders_donut( $period_orders ),
			'recent_orders' => $this->get_recent_orders( $period_orders ),
			'currency'      => array(
				'symbol'   => html_entity_decode( $currency_symbol ),
				'code'     => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD',
				'position' => get_option( 'woocommerce_currency_pos', 'left' ),
			),
		);

		if ( $from && $to ) {
			$payload['period_from'] = $from;
			$payload['period_to']   = $to;
		}

		return $payload;
	}

	/**
	 * Filter order IDs to a rolling day window.
	 *
	 * @param int[] $order_ids Order IDs.
	 * @param int   $days      Window length in days.
	 * @param int   $offset    Days to shift window back.
	 * @return int[]
	 */
	private function filter_orders_by_days( $order_ids, $days, $offset = 0 ) {
		if ( empty( $order_ids ) || ! function_exists( 'wc_get_order' ) ) {
			return array();
		}

		$end   = strtotime( '-' . absint( $offset ) . ' days' );
		$start = strtotime( '-' . ( absint( $offset ) + absint( $days ) ) . ' days', $end );
		$out   = array();

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}
			$created = $order->get_date_created();
			if ( ! $created ) {
				continue;
			}
			$ts = $created->getTimestamp();
			if ( $ts >= $start && $ts < $end ) {
				$out[] = $order_id;
			}
		}

		return $out;
	}

	/**
	 * Filter order IDs to an inclusive calendar date range.
	 *
	 * @param int[]  $order_ids Order IDs.
	 * @param string $from      Start date (Y-m-d).
	 * @param string $to        End date (Y-m-d).
	 * @return int[]
	 */
	private function filter_orders_by_dates( $order_ids, $from, $to ) {
		if ( empty( $order_ids ) || ! function_exists( 'wc_get_order' ) ) {
			return array();
		}

		$start = strtotime( $from . ' 00:00:00' );
		$end   = strtotime( $to . ' 23:59:59' );
		$out   = array();

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}

			$created = $order->get_date_created();
			if ( ! $created ) {
				continue;
			}

			$ts = $created->getTimestamp();
			if ( $ts >= $start && $ts <= $end ) {
				$out[] = $order_id;
			}
		}

		return $out;
	}

	/**
	 * Count inclusive days between two dates.
	 *
	 * @param string $from Start date (Y-m-d).
	 * @param string $to   End date (Y-m-d).
	 * @return int
	 */
	private function count_days_in_range( $from, $to ) {
		$start = strtotime( $from . ' 00:00:00' );
		$end   = strtotime( $to . ' 00:00:00' );

		if ( ! $start || ! $end || $end < $start ) {
			return 1;
		}

		return (int) floor( ( $end - $start ) / DAY_IN_SECONDS ) + 1;
	}

	/**
	 * Previous period of equal length immediately before a range.
	 *
	 * @param string $from Start date (Y-m-d).
	 * @param string $to   End date (Y-m-d).
	 * @return array{from:string, to:string}
	 */
	private function get_previous_range( $from, $to ) {
		$days     = $this->count_days_in_range( $from, $to );
		$prev_to  = strtotime( '-1 day', strtotime( $from . ' 00:00:00' ) );
		$prev_from = strtotime( '-' . ( $days - 1 ) . ' days', $prev_to );

		return array(
			'from' => gmdate( 'Y-m-d', $prev_from ),
			'to'   => gmdate( 'Y-m-d', $prev_to ),
		);
	}

	/**
	 * Percent change between two values.
	 *
	 * @param float $current Current value.
	 * @param float $previous Previous value.
	 * @return float
	 */
	private function percent_change( $current, $previous ) {
		$current  = (float) $current;
		$previous = (float) $previous;

		if ( $previous <= 0 ) {
			return $current > 0 ? 100.0 : 0.0;
		}

		return round( ( ( $current - $previous ) / $previous ) * 100, 1 );
	}

	/**
	 * Count products with the builder enabled.
	 *
	 * @return int
	 */
	private function count_builder_products() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				AND pm.meta_value != ''
				AND pm.meta_value != 'a:0:{}'
				AND p.post_type = 'product'
				AND p.post_status IN ('publish','draft','private')",
				'enable_cpbpwc'
			)
		);

		return absint( $count );
	}

	/**
	 * Order IDs that contain at least one custom design line item.
	 *
	 * @return int[]
	 */
	private function get_design_order_ids() {
		global $wpdb;

		$items_table = $wpdb->prefix . 'woocommerce_order_items';
		$meta_table  = $wpdb->prefix . 'woocommerce_order_itemmeta';

		$placeholders = implode( ',', array_fill( 0, count( self::DESIGN_META_KEYS ), '%s' ) );
		$sql          = "SELECT DISTINCT oi.order_id
			FROM {$items_table} oi
			INNER JOIN {$meta_table} oim ON oi.order_item_id = oim.order_item_id
			WHERE oim.meta_key IN ($placeholders)
			AND oim.meta_value != ''";

		$suppress = $wpdb->suppress_errors( true );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$ids = $wpdb->get_col( $wpdb->prepare( $sql, self::DESIGN_META_KEYS ) );

		$wpdb->suppress_errors( $suppress );

		if ( empty( $ids ) ) {
			return array();
		}

		return array_map( 'absint', $ids );
	}

	/**
	 * Sum total for given order IDs.
	 *
	 * @param int[] $order_ids Order IDs.
	 * @return float
	 */
	private function sum_order_revenue( $order_ids ) {
		if ( empty( $order_ids ) || ! function_exists( 'wc_get_order' ) ) {
			return 0.0;
		}

		$total = 0.0;
		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$total += (float) $order->get_total();
			}
		}

		return round( $total, 2 );
	}

	/**
	 * Average order value for design orders.
	 *
	 * @param int[] $order_ids Order IDs.
	 * @return float
	 */
	private function avg_order_revenue( $order_ids ) {
		$count = count( $order_ids );
		if ( $count < 1 ) {
			return 0.0;
		}

		return round( $this->sum_order_revenue( $order_ids ) / $count, 2 );
	}

	/**
	 * Last 7 days revenue from design orders.
	 *
	 * @param int[] $order_ids Order IDs.
	 * @return array<int, array{label:string, revenue:float, orders:int}>
	 */
	private function get_revenue_chart( $order_ids, $range_days = 7, $from = null, $to = null ) {
		$range_days = absint( $range_days );
		if ( $range_days < 1 ) {
			$range_days = 7;
		}

		$from = self::normalize_date_param( $from );
		$to   = self::normalize_date_param( $to );

		$days = array();

		if ( $from && $to ) {
			$cursor = strtotime( $from . ' 00:00:00' );
			$end    = strtotime( $to . ' 00:00:00' );

			while ( $cursor <= $end ) {
				$key          = gmdate( 'Y-m-d', $cursor );
				$days[ $key ] = array(
					'label'   => gmdate( 'M j', $cursor ),
					'revenue' => 0.0,
					'orders'  => 0,
				);
				$cursor = strtotime( '+1 day', $cursor );
			}
		} else {
			for ( $i = $range_days - 1; $i >= 0; $i-- ) {
				$key          = gmdate( 'Y-m-d', strtotime( "-{$i} days" ) );
				$days[ $key ] = array(
					'label'   => gmdate( 'M j', strtotime( $key ) ),
					'revenue' => 0.0,
					'orders'  => 0,
				);
			}
		}

		if ( empty( $order_ids ) || ! function_exists( 'wc_get_order' ) ) {
			return array_values( $days );
		}

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}

			$created = $order->get_date_created();
			if ( ! $created ) {
				continue;
			}

			$key = $created->date( 'Y-m-d' );
			if ( ! isset( $days[ $key ] ) ) {
				continue;
			}

			$days[ $key ]['revenue'] += (float) $order->get_total();
			$days[ $key ]['orders']++;
		}

		foreach ( $days as &$day ) {
			$day['revenue'] = round( $day['revenue'], 2 );
		}

		return array_values( $days );
	}

	/**
	 * Order status breakdown for donut chart.
	 *
	 * @param int[] $order_ids Order IDs.
	 * @return array<int, array{status:string, label:string, count:int}>
	 */
	private function get_orders_donut( $order_ids ) {
		$keys = array( 'completed', 'processing', 'failed', 'refunded' );
		$labels = array(
			'completed'  => __( 'Completed', 'cpbpwc' ),
			'processing' => __( 'Processing', 'cpbpwc' ),
			'failed'     => __( 'Failed', 'cpbpwc' ),
			'refunded'   => __( 'Refunded', 'cpbpwc' ),
		);
		$counts = array_fill_keys( $keys, 0 );

		if ( ! empty( $order_ids ) && function_exists( 'wc_get_order' ) ) {
			foreach ( $order_ids as $order_id ) {
				$order = wc_get_order( $order_id );
				if ( ! $order ) {
					continue;
				}

				$status = $this->resolve_order_status( $order );
				if ( isset( $counts[ $status ] ) ) {
					$counts[ $status ]++;
				}
			}
		}

		$output = array();
		foreach ( $keys as $status ) {
			$output[] = array(
				'status' => $status,
				'label'  => $labels[ $status ],
				'count'  => $counts[ $status ],
			);
		}

		return $output;
	}

	/**
	 * Recent design orders for the table.
	 *
	 * @param int[] $order_ids Order IDs.
	 * @return array<int, array<string, mixed>>
	 */
	private function get_recent_orders( $order_ids ) {
		if ( empty( $order_ids ) || ! function_exists( 'wc_get_order' ) ) {
			return array();
		}

		$orders = array();
		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$orders[] = $order;
			}
		}

		usort(
			$orders,
			static function ( $a, $b ) {
				$ta = $a->get_date_created() ? $a->get_date_created()->getTimestamp() : 0;
				$tb = $b->get_date_created() ? $b->get_date_created()->getTimestamp() : 0;
				return $tb - $ta;
			}
		);

		$recent = array();
		foreach ( array_slice( $orders, 0, 8 ) as $order ) {
			$design_preview = '';
			foreach ( $order->get_items() as $item ) {
				$item_id    = $item->get_id();
				$product_id = $item->get_product_id();
				if ( function_exists( 'cpbpwc_get_order_item_design_url' ) ) {
					$url = cpbpwc_get_order_item_design_url( $item_id, $product_id );
					if ( $url ) {
						$design_preview = $url;
						break;
					}
				}
			}

			$status = $this->resolve_order_status( $order );

			$customer_name = trim( $order->get_formatted_billing_full_name() );

			$recent[] = array(
				'id'       => $order->get_id(),
				'number'   => $order->get_order_number(),
				'customer' => '' !== $customer_name ? $customer_name : __( 'Guest', 'cpbpwc' ),
				'status'   => $status,
				'status_label' => wc_get_order_status_name( $status ),
				'total'    => (float) $order->get_total(),
				'date'     => $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) : '',
				'edit_url' => $order->get_edit_order_url(),
				'preview'  => $design_preview,
			);
		}

		return $recent;
	}

	/**
	 * Resolve WooCommerce order status for dashboard display.
	 *
	 * Handles HPOS/CPT mismatches where get_status() returns draft while the order is placed.
	 *
	 * @param \WC_Order $order Order object.
	 * @return string
	 */
	private function resolve_order_status( $order ) {
		$status = $order->get_status();

		if ( ! in_array( $status, array( 'draft', 'auto-draft', 'checkout-draft' ), true ) ) {
			return $status;
		}

		$post_status = get_post_status( $order->get_id() );
		if ( is_string( $post_status ) && 0 === strpos( $post_status, 'wc-' ) ) {
			$status = substr( $post_status, 3 );
		}

		if ( in_array( $status, array( 'draft', 'auto-draft', 'checkout-draft' ), true )
			&& class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			global $wpdb;

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name uses trusted $wpdb->prefix.
			$hpos_status = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT status FROM ' . $wpdb->prefix . 'wc_orders WHERE id = %d LIMIT 1',
					$order->get_id()
				)
			);

			if ( is_string( $hpos_status ) && '' !== $hpos_status ) {
				$status = str_replace( 'wc-', '', $hpos_status );
			}
		}

		if ( in_array( $status, array( 'draft', 'auto-draft', 'checkout-draft' ), true ) && $order->get_date_paid() ) {
			$status = $order->needs_processing() ? 'processing' : 'completed';
		}

		return $status;
	}

	/**
	 * Order details for dashboard modal.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_order_details( $request ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return new \WP_Error( 'cpbpwc_no_wc', __( 'WooCommerce is not available.', 'cpbpwc' ), array( 'status' => 503 ) );
		}

		$order = wc_get_order( absint( $request['id'] ) );
		if ( ! $order ) {
			return new \WP_Error( 'cpbpwc_order_not_found', __( 'Order not found.', 'cpbpwc' ), array( 'status' => 404 ) );
		}

		$items = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			$product_id = $item->get_product_id();
			$line       = array(
				'id'         => $item_id,
				'name'       => $item->get_name(),
				'quantity'   => $item->get_quantity(),
				'total'      => (float) $item->get_total(),
				'product_id' => $product_id,
				'gallery'    => array(),
			);

			if ( function_exists( 'cpbpwc_is_enabled' ) && cpbpwc_is_enabled( $product_id ) ) {
				$line['gallery'] = cpbpwc_get_order_item_gallery( $item_id, $product_id, $item->get_name() );
			}

			$items[] = $line;
		}

		$billing = $order->get_address( 'billing' );
		$status  = $this->resolve_order_status( $order );
		$customer_name = trim( $order->get_formatted_billing_full_name() );

		return rest_ensure_response(
			array(
				'id'           => $order->get_id(),
				'number'       => $order->get_order_number(),
				'customer'     => '' !== $customer_name ? $customer_name : __( 'Guest', 'cpbpwc' ),
				'email'        => $order->get_billing_email(),
				'phone'        => $order->get_billing_phone(),
				'status'       => $status,
				'status_label' => wc_get_order_status_name( $status ),
				'total'        => (float) $order->get_total(),
				'date'         => $order->get_date_created()
					? $order->get_date_created()->date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) )
					: '',
				'edit_url'     => $order->get_edit_order_url(),
				'billing'      => array(
					'address_1' => $billing['address_1'] ?? '',
					'address_2' => $billing['address_2'] ?? '',
					'city'      => $billing['city'] ?? '',
					'state'     => $billing['state'] ?? '',
					'postcode'  => $billing['postcode'] ?? '',
					'country'   => $billing['country'] ?? '',
				),
				'items'        => $items,
				'gallery'      => function_exists( 'cpbpwc_get_order_gallery' ) ? cpbpwc_get_order_gallery( $order ) : array(),
			)
		);
	}

	/**
	 * Stream a zip of order design files and uploaded assets.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function download_order_assets( $request ) {
		if ( function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() ) {
			return new \WP_Error(
				'cpbpwc_pro_required',
				__( 'Order design ZIP download is a Pro feature. Please upgrade to Pro.', 'cpbpwc' ),
				array( 'status' => 403 )
			);
		}

		if ( ! function_exists( 'wc_get_order' ) ) {
			return new \WP_Error( 'cpbpwc_no_wc', __( 'WooCommerce is not available.', 'cpbpwc' ), array( 'status' => 503 ) );
		}

		$order = wc_get_order( absint( $request['id'] ) );
		if ( ! $order ) {
			return new \WP_Error( 'cpbpwc_order_not_found', __( 'Order not found.', 'cpbpwc' ), array( 'status' => 404 ) );
		}

		if ( ! function_exists( 'cpbpwc_build_order_assets_zip' ) ) {
			return new \WP_Error( 'cpbpwc_zip_unavailable', __( 'Zip support is not available on this server.', 'cpbpwc' ), array( 'status' => 500 ) );
		}

		$zip_path = cpbpwc_build_order_assets_zip( $order );
		if ( ! $zip_path || ! is_readable( $zip_path ) ) {
			return new \WP_Error( 'cpbpwc_no_assets', __( 'No design files or assets found for this order.', 'cpbpwc' ), array( 'status' => 404 ) );
		}

		$filename = 'order-' . $order->get_order_number() . '-assets.zip';
		$filename = sanitize_file_name( $filename );

		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . (string) filesize( $zip_path ) );
		header( 'Pragma: public' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streaming temp zip.
		readfile( $zip_path );
		@unlink( $zip_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- temp file cleanup.
		exit;
	}

	/**
	 * Empty dashboard stats for first activation / bootstrap fallback.
	 *
	 * Lives here (always loaded) so REST requests never depend on the admin-only Dashboard class.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_empty_stats_payload() {
		$currency_symbol = function_exists( 'get_woocommerce_currency_symbol' )
			? get_woocommerce_currency_symbol()
			: '$';

		$days = array();
		for ( $i = 6; $i >= 0; $i-- ) {
			$key    = gmdate( 'Y-m-d', strtotime( "-{$i} days" ) );
			$days[] = array(
				'label'   => gmdate( 'M j', strtotime( $key ) ),
				'revenue' => 0.0,
				'orders'  => 0,
			);
		}

		return array(
			'period_days'   => 7,
			'cards'         => array(
				'builder_products'   => 0,
				'orders_with_design' => 0,
				'total_revenue'      => 0.0,
				'avg_order_value'    => 0.0,
				'trends'             => array(
					'orders_with_design' => 0.0,
					'total_revenue'      => 0.0,
					'avg_order_value'    => 0.0,
				),
			),
			'revenue_chart' => $days,
			'orders_donut'  => array(
				array(
					'status' => 'completed',
					'label'  => __( 'Completed', 'cpbpwc' ),
					'count'  => 0,
				),
				array(
					'status' => 'processing',
					'label'  => __( 'Processing', 'cpbpwc' ),
					'count'  => 0,
				),
				array(
					'status' => 'failed',
					'label'  => __( 'Failed', 'cpbpwc' ),
					'count'  => 0,
				),
				array(
					'status' => 'refunded',
					'label'  => __( 'Refunded', 'cpbpwc' ),
					'count'  => 0,
				),
			),
			'recent_orders' => array(),
			'currency'      => array(
				'symbol'   => html_entity_decode( $currency_symbol ),
				'code'     => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD',
				'position' => get_option( 'woocommerce_currency_pos', 'left' ),
			),
		);
	}
}

$cpbpwc_admin_dashboard_api = new Admin_Dashboard_Api();
