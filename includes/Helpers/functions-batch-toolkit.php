<?php
/**
 * Batch Designs toolkit module — storefront assets (after multi-view is enqueued).
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

use CustomProductBuilderProWC\Builder_Features;

if ( ! function_exists( 'cpbpwc_enqueue_batch_design_storefront_assets' ) ) :
	/**
	 * Enqueue batch design session script when the Toolkit module is on.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $data       Localized payload (unused).
	 * @return void
	 */
	function cpbpwc_enqueue_batch_design_storefront_assets( $product_id, $data ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		unset( $product_id, $data );

		if ( ! class_exists( Builder_Features::class ) || ! Builder_Features::is_module_enabled( 'batch_designs' ) ) {
			return;
		}

		$style_deps  = wp_style_is( 'cpbpwc-advance-professional', 'enqueued' ) ? array( 'cpbpwc-advance-professional' ) : array( 'cpbpwc-front-style' );
		$script_deps = wp_script_is( 'cpbpwc-advance-builder-front', 'enqueued' )
			? array( 'jquery', 'cpbpwc-advance-builder-front', 'cpbpwc-multi-view' )
			: array( 'jquery', 'cpbpwc-builder-front', 'cpbpwc-multi-view' );

		wp_enqueue_script(
			'cpbpwc-batch-variants',
			cpbpwc_resolve_asset_url( 'assets/js/cpb-batch-variants.js' ),
			$script_deps,
			cpbpwc_asset_version_for_path( 'assets/js/cpb-batch-variants.js' ),
			true
		);

		wp_enqueue_style(
			'cpbpwc-batch-variants',
			plugins_url( 'assets/css/cpb-batch-variants.css', CPBPWC_PLUGIN_FILE ),
			$style_deps,
			cpbpwc_asset_version_for_path( 'assets/css/cpb-batch-variants.css' )
		);
	}
endif;

add_action( 'cpbpwc_enqueue_simple_builder_assets', 'cpbpwc_enqueue_batch_design_storefront_assets', 10, 2 );
add_action( 'cpbpwc_enqueue_advance_builder_assets', 'cpbpwc_enqueue_batch_design_storefront_assets', 10, 2 );
