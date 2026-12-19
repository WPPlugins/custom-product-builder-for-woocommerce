<?php
/**
 * Single builder Toolkit module (one folder under /toolkit).
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC\Toolkit;

use CustomProductBuilderProWC\Builder_Features;

defined( 'ABSPATH' ) || exit;

/**
 * Loads module assets and optional admin hooks from toolkit/addons/{module_dir}/.
 */
final class Toolkit_Module {

	const CONTEXT_SIMPLE  = 'simple';
	const CONTEXT_ADVANCE = 'advance';

	/**
	 * @var string
	 */
	private $feature_key;

	/**
	 * @var string
	 */
	private $module_dir;

	/**
	 * @param string $feature_key Builder feature key (e.g. draw).
	 * @param string $module_dir  Folder under plugin toolkit/addons/ (e.g. draw-tool).
	 */
	public function __construct( $feature_key, $module_dir ) {
		$this->feature_key = sanitize_key( (string) $feature_key );
		$this->module_dir  = sanitize_file_name( (string) $module_dir );
	}

	/**
	 * @param string $feature_key Feature key.
	 * @param string $module_dir  Module directory slug.
	 * @return self
	 */
	public static function create( $feature_key, $module_dir ) {
		return new self( $feature_key, $module_dir );
	}

	/**
	 * Register WordPress hooks for this module.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'cpbpwc_enqueue_simple_builder_modules', array( $this, 'enqueue_simple' ) );
		add_action( 'cpbpwc_enqueue_advance_builder_modules', array( $this, 'enqueue_advance' ) );

		if ( is_admin() ) {
			$admin_hooks = $this->path( 'admin/hooks.php' );
			if ( is_readable( $admin_hooks ) ) {
				require_once $admin_hooks;
			}
		}

		/**
		 * Fires after a Toolkit module is registered.
		 *
		 * @param Toolkit_Module $module      Module instance.
		 * @param string         $feature_key Feature key.
		 */
		do_action( 'cpbpwc_toolkit_module_registered', $this, $this->feature_key );
	}

	/**
	 * @return string
	 */
	public function get_feature_key() {
		return $this->feature_key;
	}

	/**
	 * @return string
	 */
	public function get_module_dir() {
		return $this->module_dir;
	}

	/**
	 * Absolute path inside this module folder.
	 *
	 * @param string $relative Path relative to module root.
	 * @return string
	 */
	public function path( $relative = '' ) {
		$plugin_root = trailingslashit( dirname( CPBPWC_PLUGIN_FILE ) );
		$relative    = $relative ? ltrim( (string) $relative, '/' ) : '';

		if ( $relative && 0 === strpos( $relative, '@plugin/' ) ) {
			return $plugin_root . substr( $relative, 8 );
		}

		$root = $plugin_root . 'toolkit/addons/' . $this->module_dir . '/';
		return $relative ? $root . $relative : $root;
	}

	/**
	 * Public URL for a module asset.
	 *
	 * @param string $relative Path relative to module root, or @plugin/assets/... for plugin-root assets.
	 * @return string
	 */
	public function url( $relative ) {
		$relative = ltrim( (string) $relative, '/' );
		if ( 0 === strpos( $relative, '@plugin/' ) ) {
			return trailingslashit( CPBPWC_PLUGIN_URL ) . substr( $relative, 8 );
		}

		return trailingslashit( CPBPWC_PLUGIN_URL ) . 'toolkit/addons/' . $this->module_dir . '/' . $relative;
	}

	/**
	 * Simple builder storefront assets.
	 *
	 * @return void
	 */
	public function enqueue_simple() {
		$this->enqueue_storefront( self::CONTEXT_SIMPLE );
	}

	/**
	 * Advance builder storefront assets.
	 *
	 * @return void
	 */
	public function enqueue_advance() {
		$this->enqueue_storefront( self::CONTEXT_ADVANCE );
	}

	/**
	 * Enqueue storefront JS/CSS when the feature is active for the current product.
	 *
	 * @param string $context simple|advance.
	 * @return void
	 */
	public function enqueue_storefront( $context = self::CONTEXT_SIMPLE ) {
		if ( in_array( $this->feature_key, array( 'batch_designs', 'variations_grid' ), true ) ) {
			return;
		}

		if ( ! Builder_Features::is_module_enabled( $this->feature_key ) ) {
			return;
		}

		if ( ! $this->should_enqueue_for_product() ) {
			return;
		}

		$builder_handle = self::CONTEXT_ADVANCE === $context ? 'cpbpwc-advance-builder' : 'cpbpwc-builder';
		$style_deps     = self::CONTEXT_ADVANCE === $context
			? array( 'cpbpwc-advance-professional' )
			: array( 'cpbpwc-front-style' );

		/**
		 * Short-circuit or extend module asset enqueue.
		 *
		 * @param bool|null      $skip        Return true to skip default enqueue.
		 * @param Toolkit_Module $module      Module instance.
		 * @param string         $context     simple|advance.
		 * @param string         $builder_handle Script handle for the main builder bundle.
		 */
		$skip = apply_filters( 'cpbpwc_toolkit_skip_default_enqueue', null, $this, $context, $builder_handle );
		if ( true === $skip ) {
			return;
		}

		$manifest = $this->get_asset_manifest();
		$scripts  = ! empty( $manifest['scripts'] )
			? (array) $manifest['scripts']
			: array( $this->get_default_storefront_script() );

		$deps = array( 'jquery', $builder_handle );
		foreach ( $this->normalize_script_entries( $scripts ) as $index => $entry ) {
			if ( ! $this->script_entry_allowed( $entry ) ) {
				continue;
			}

			$file = (string) $entry['file'];
			$absolute = $this->path( $file );
			if ( ! is_readable( $absolute ) ) {
				continue;
			}

			$handle = ! empty( $entry['handle'] )
				? sanitize_key( (string) $entry['handle'] )
				: 'cpbpwc-toolkit-' . $this->feature_key . ( 0 === $index ? '' : '-' . $index );

			$script_deps = ! empty( $entry['deps'] ) ? (array) $entry['deps'] : $deps;
			$script_deps = array_merge( array( 'jquery', $builder_handle ), $script_deps );
			$script_deps = array_values( array_unique( $script_deps ) );

			// Legacy handles may be pre-registered with simple-builder-only deps.
			if ( wp_script_is( $handle, 'registered' ) ) {
				wp_deregister_script( $handle );
			}

			wp_enqueue_script(
				$handle,
				$this->url( $file ),
				$script_deps,
				(string) filemtime( $absolute ),
				true
			);
			Toolkit_Loader::note_script_handle( $handle );
			$deps = array( $handle );
		}

		$styles = ! empty( $manifest['styles'] ) ? (array) $manifest['styles'] : array( 'assets/css/storefront.css' );
		foreach ( $this->normalize_style_entries( $styles ) as $entry ) {
			if ( ! $this->script_entry_allowed( $entry ) ) {
				continue;
			}
			$file     = (string) $entry['file'];
			$absolute = $this->path( $file );
			$body     = is_readable( $absolute ) ? (string) file_get_contents( $absolute ) : '';
			if ( '' === $body || false === strpos( $body, '{' ) ) {
				continue;
			}
			$handle = ! empty( $entry['handle'] )
				? sanitize_key( (string) $entry['handle'] )
				: 'cpbpwc-toolkit-' . $this->feature_key . '-style';
			wp_enqueue_style(
				$handle,
				$this->url( $file ),
				$style_deps,
				(string) filemtime( $absolute )
			);
		}
	}

	/**
	 * @param array<int, string|array<string, mixed>> $scripts Manifest script list.
	 * @return array<int, array<string, mixed>>
	 */
	private function normalize_script_entries( array $scripts ) {
		$out = array();
		foreach ( $scripts as $script ) {
			if ( is_string( $script ) ) {
				$out[] = array( 'file' => $script );
				continue;
			}
			if ( is_array( $script ) && ! empty( $script['file'] ) ) {
				$out[] = $script;
			}
		}
		return $out;
	}

	/**
	 * @param array<int, string|array<string, mixed>> $styles Manifest style list.
	 * @return array<int, array<string, mixed>>
	 */
	private function normalize_style_entries( array $styles ) {
		$out = array();
		foreach ( $styles as $style ) {
			if ( is_string( $style ) ) {
				$out[] = array( 'file' => $style );
				continue;
			}
			if ( is_array( $style ) && ! empty( $style['file'] ) ) {
				$out[] = $style;
			}
		}
		return $out;
	}

	/**
	 * Canonical storefront script for this feature (under assets/js/features/).
	 *
	 * @return string Manifest path (@plugin/... or legacy module-relative).
	 */
	private function get_default_storefront_script() {
		$map = array(
			'add_image'            => '@plugin/assets/js/features/merge.js',
			'draw'                 => '@plugin/assets/js/features/draw.js',
			'preview'              => '@plugin/assets/js/features/preview.js',
			'add_background_image' => '@plugin/assets/js/features/templates.js',
			'add_text'             => '@plugin/assets/js/features/custom-text.js',
			'reset'                => '@plugin/assets/js/features/reset.js',
			'download_image'       => '@plugin/assets/js/features/download.js',
			'product_fill_color'   => '@plugin/assets/js/features/fill-color.js',
			'design_layers'        => '@plugin/assets/js/features/design-layers.js',
			'ai_creative'          => '@plugin/assets/js/features/ai-creative.js',
			'ai_design_composer'   => '@plugin/assets/js/features/ai-design-composer.js',
			'virtual_try_on'       => '@plugin/assets/js/features/virtual-try-on.js',
		);

		return isset( $map[ $this->feature_key ] )
			? $map[ $this->feature_key ]
			: 'assets/js/storefront.js';
	}

	/**
	 * Whether this module's storefront assets should load for the current product.
	 *
	 * @return bool
	 */
	private function should_enqueue_for_product() {
		$context    = Toolkit_Loader::get_enqueue_context();
		$product_id = isset( $context['product_id'] ) ? (int) $context['product_id'] : (int) get_the_ID();
		$settings   = isset( $context['settings'] ) && is_array( $context['settings'] ) ? $context['settings'] : array();

		if ( 'add_image' === $this->feature_key ) {
			$needs_remove_bg = $this->context_setting_enabled( 'remove_background' ) || $this->context_setting_enabled( 'remove_background_clipart' );
			if ( $needs_remove_bg ) {
				return true;
			}
		}

		// Print-export helper used to load on every builder page when the module is on.
		if ( 'download_image' === $this->feature_key ) {
			return true;
		}

		// Script bundle loads when API is on; product toggle is enforced in storefront.js (legacy behavior).
		if ( 'ai_creative' === $this->feature_key ) {
			return true;
		}

		if ( 'ai_design_composer' === $this->feature_key ) {
			return true;
		}

		if ( 'virtual_try_on' === $this->feature_key ) {
			return true;
		}

		if ( ! function_exists( 'cpbpwc_is_setting_enabled' ) ) {
			return true;
		}

		return cpbpwc_is_setting_enabled( $this->feature_key, $product_id );
	}

	/**
	 * Whether a boolean-ish flag in the product enqueue context is on.
	 *
	 * @param string $key Setting key.
	 * @return bool
	 */
	private function context_setting_enabled( $key ) {
		$context  = Toolkit_Loader::get_enqueue_context();
		$settings = isset( $context['settings'] ) && is_array( $context['settings'] ) ? $context['settings'] : array();
		$key      = sanitize_key( (string) $key );

		// Remove-BG flags follow the product's Global / Individual mode, so use
		// the resolved value instead of the raw product meta.
		$product_id = isset( $context['product_id'] ) ? (int) $context['product_id'] : (int) get_the_ID();
		if ( 'remove_background' === $key && function_exists( 'cpbpwc_is_remove_background_enabled' ) ) {
			return cpbpwc_is_remove_background_enabled( $product_id );
		}
		if ( 'remove_background_clipart' === $key && function_exists( 'cpbpwc_is_remove_background_clipart_enabled' ) ) {
			return cpbpwc_is_remove_background_clipart_enabled( $product_id );
		}

		if ( ! array_key_exists( $key, $settings ) ) {
			return false;
		}

		$val = $settings[ $key ];
		if ( true === $val || 1 === $val ) {
			return true;
		}

		$str = strtolower( (string) $val );
		return '1' === $str || 'yes' === $str;
	}

	/**
	 * @param array<string, mixed> $entry Script or style manifest entry.
	 * @return bool
	 */
	private function script_entry_allowed( array $entry ) {
		if ( empty( $entry['if_settings_any'] ) || ! is_array( $entry['if_settings_any'] ) ) {
			return true;
		}

		foreach ( $entry['if_settings_any'] as $setting_key ) {
			if ( $this->context_setting_enabled( $setting_key ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Optional assets/manifest.php — lists extra JS/CSS paths relative to module root.
	 *
	 * @return array{scripts?: string[], styles?: string[]}
	 */
	private function get_asset_manifest() {
		$manifest_file = $this->path( 'assets/manifest.php' );
		if ( ! is_readable( $manifest_file ) ) {
			return array();
		}
		$manifest = require $manifest_file;
		return is_array( $manifest ) ? $manifest : array();
	}
}
