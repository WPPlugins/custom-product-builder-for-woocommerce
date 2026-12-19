<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_get_plugin_image_url' ) ) :
	/**
	 * Resolve a plugin image URL from assets/images (svg preferred, then png).
	 *
	 * @param string $basename File basename without extension.
	 * @return string
	 */
	function cpbpwc_get_plugin_image_url( $basename ) {
		$basename    = sanitize_file_name( (string) $basename );
		$plugin_path = plugin_dir_path( CPBPWC_PLUGIN_FILE );
		$plugin_url  = CPBPWC_PLUGIN_URL;

		foreach ( array( 'svg', 'png' ) as $extension ) {
			$relative = 'assets/images/' . $basename . '.' . $extension;
			if ( file_exists( $plugin_path . $relative ) ) {
				return $plugin_url . $relative;
			}
		}

		return '';
	}
endif;

if ( ! function_exists( 'cpbpwc_plugin_asset_url' ) ) :
	/**
	 * Public URL for a path relative to the plugin root.
	 *
	 * @param string $relative_path e.g. assets/js/core/builder.js.
	 * @return string
	 */
	function cpbpwc_plugin_asset_url( $relative_path ) {
		return trailingslashit( CPBPWC_PLUGIN_URL ) . ltrim( (string) $relative_path, '/' );
	}
endif;

if ( ! function_exists( 'cpbpwc_plugin_asset_path' ) ) :
	/**
	 * Absolute filesystem path for a plugin-relative asset.
	 *
	 * @param string $relative_path Path relative to plugin root.
	 * @return string
	 */
	function cpbpwc_plugin_asset_path( $relative_path ) {
		return trailingslashit( dirname( CPBPWC_PLUGIN_FILE ) ) . ltrim( (string) $relative_path, '/' );
	}
endif;

if ( ! function_exists( 'cpbpwc_legacy_asset_map' ) ) :
	/**
	 * Legacy relative paths â†’ current canonical paths (backward compatibility).
	 *
	 * @return array<string, string>
	 */
	function cpbpwc_legacy_asset_map() {
		return array(
			'assets/js/builder.js'              => 'assets/js/core/builder.js',
			'assets/js/builder.min.js'          => 'assets/js/core/builder.min.js',
			'assets/js/front.js'                => 'assets/js/core/front.js',
			'assets/js/front.min.js'            => 'assets/js/core/front.min.js',
			'assets/js/advance-builder.js'      => 'assets/js/core/advance-builder.js',
			'assets/js/advance-builder.min.js'  => 'assets/js/core/advance-builder.min.js',
			'assets/js/advance-front.js'        => 'assets/js/core/advance-front.js',
			'assets/js/advance-front.min.js'    => 'assets/js/core/advance-front.min.js',
			'assets/js/cpb-multi-view.js'       => 'assets/js/core/cpb-multi-view.js',
			'assets/js/cpb-multi-view.min.js'   => 'assets/js/core/cpb-multi-view.min.js',
			'assets/js/cpb-batch-variants.js'   => 'assets/js/core/cpb-batch-variants.js',
			'assets/js/cpb-variations-grid.js'  => 'assets/js/core/cpb-variations-grid.js',
			'assets/js/cpb-builder-skeleton.js' => 'assets/js/core/cpb-builder-skeleton.js',
			'assets/js/cpb-designer-placement.js' => 'assets/js/core/cpb-designer-placement.js',
			'assets/js/jquery-ui-touch-punch.min.js' => 'assets/js/core/jquery-ui-touch-punch.min.js',
			'assets/js/cpb-print-export.js'      => 'toolkit/addons/design-download/assets/js/print-export.js',
			'assets/js/cpb-remove-bg.js'        => 'toolkit/addons/clipart-elements/assets/js/remove-background.js',
			'assets/js/ai-tool.js'              => 'assets/js/features/ai-creative.js',
			'assets/js/ai-tool.min.js'          => 'assets/js/features/ai-creative.js',
			'assets/css/cbpwc-ai-modal.css'     => 'toolkit/addons/ai-creative/assets/css/storefront.css',
		);
	}
endif;

if ( ! function_exists( 'cpbpwc_resolve_asset_path' ) ) :
	/**
	 * Resolve a legacy or current plugin-relative path to an existing file.
	 *
	 * @param string $relative_path Path relative to plugin root.
	 * @return string Absolute path (may not exist).
	 */
	function cpbpwc_resolve_asset_path( $relative_path ) {
		$relative_path = ltrim( (string) $relative_path, '/' );
		$legacy_abs    = cpbpwc_plugin_asset_path( $relative_path );
		$map           = cpbpwc_legacy_asset_map();

		if ( isset( $map[ $relative_path ] ) ) {
			$canonical_abs = cpbpwc_plugin_asset_path( $map[ $relative_path ] );
			if ( file_exists( $canonical_abs ) ) {
				return $canonical_abs;
			}
		}

		if ( file_exists( $legacy_abs ) ) {
			return $legacy_abs;
		}

		return $legacy_abs;
	}
endif;

if ( ! function_exists( 'cpbpwc_resolve_asset_url' ) ) :
	/**
	 * Public URL for a legacy or moved asset path.
	 *
	 * @param string $relative_path Legacy path (e.g. assets/js/builder.js).
	 * @return string
	 */
	function cpbpwc_resolve_asset_url( $relative_path ) {
		$relative_path = ltrim( (string) $relative_path, '/' );
		$map           = cpbpwc_legacy_asset_map();

		if ( isset( $map[ $relative_path ] ) ) {
			$canonical = $map[ $relative_path ];
			if ( file_exists( cpbpwc_plugin_asset_path( $canonical ) ) ) {
				return cpbpwc_plugin_asset_url( $canonical );
			}
		}

		return cpbpwc_plugin_asset_url( $relative_path );
	}
endif;

if ( ! function_exists( 'cpbpwc_asset_version_for_path' ) ) :
	/**
	 * Filemtime version for a legacy or canonical asset path.
	 *
	 * @param string $relative_path Path relative to plugin root.
	 * @return string
	 */
	function cpbpwc_asset_version_for_path( $relative_path ) {
		$absolute = cpbpwc_resolve_asset_path( $relative_path );
		if ( file_exists( $absolute ) ) {
			return (string) filemtime( $absolute );
		}
		return defined( 'CPBPWC_VERSION' ) ? CPBPWC_VERSION : '1.0';
	}
endif;
