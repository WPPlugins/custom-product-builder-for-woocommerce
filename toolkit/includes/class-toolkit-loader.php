<?php
/**
 * Boots Toolkit modules from /toolkit/addons/{module_dir}/module.php.
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC\Toolkit;

use CustomProductBuilderProWC\Builder_Features;

defined( 'ABSPATH' ) || exit;

/**
 * Discovers and registers builder Toolkit modules.
 */
final class Toolkit_Loader {

	/**
	 * @var array<string, Toolkit_Module>
	 */
	private static $modules = array();

	/**
	 * Product context for conditional module assets.
	 *
	 * @var array<string, mixed>
	 */
	private static $enqueue_context = array();

	/**
	 * Script handles registered during module enqueue (for front.js deps).
	 *
	 * @var string[]
	 */
	private static $registered_handles = array();

	/**
	 * Hook loader into WordPress.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'load_modules' ), 20 );
	}

	/**
	 * @param array<string, mixed> $context Product enqueue context.
	 * @return void
	 */
	public static function set_enqueue_context( array $context ) {
		self::$enqueue_context = $context;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_enqueue_context() {
		return self::$enqueue_context;
	}

	/**
	 * @param string $handle Script handle.
	 * @return void
	 */
	public static function note_script_handle( $handle ) {
		$handle = sanitize_key( (string) $handle );
		if ( '' !== $handle ) {
			self::$registered_handles[] = $handle;
		}
	}

	/**
	 * Reset per-request enqueue tracking.
	 *
	 * @return void
	 */
	public static function reset_enqueue_tracking() {
		self::$registered_handles = array();
	}

	/**
	 * Dependencies for front orchestration scripts after modules load.
	 *
	 * @param string $builder_handle cpbpwc-builder|cpbpwc-advance-builder.
	 * @return string[]
	 */
	public static function get_front_script_dependencies( $builder_handle ) {
		$deps = array( $builder_handle, 'cpbpwc-builder-skeleton' );
		if ( in_array( 'cpbpwc-print-export', self::$registered_handles, true ) ) {
			$deps[] = 'cpbpwc-print-export';
		}
		if (
			wp_script_is( 'cpbpwc-remove-bg', 'enqueued' )
			|| wp_script_is( 'cpbpwc-remove-bg', 'registered' )
			|| in_array( 'cpbpwc-remove-bg', self::$registered_handles, true )
		) {
			$deps[] = 'cpbpwc-remove-bg';
		}
		return array_values( array_unique( $deps ) );
	}

	/**
	 * Require each enabled module's bootstrap file.
	 *
	 * @return void
	 */
	public static function load_modules() {
		if ( ! class_exists( Builder_Features::class ) ) {
			return;
		}

		foreach ( Builder_Features::get_definitions() as $feature_key => $definition ) {
			if ( empty( $definition['module_dir'] ) ) {
				continue;
			}
			if ( ! Builder_Features::is_module_enabled( $feature_key ) ) {
				continue;
			}

			$module_dir = sanitize_file_name( (string) $definition['module_dir'] );
			$bootstrap  = trailingslashit( dirname( CPBPWC_PLUGIN_FILE ) ) . 'toolkit/addons/' . $module_dir . '/module.php';

			if ( ! is_readable( $bootstrap ) ) {
				continue;
			}

			$module = require $bootstrap;

			if ( $module instanceof Toolkit_Module ) {
				$module->register();
				self::$modules[ $feature_key ] = $module;
			}
		}
	}

	/**
	 * Enqueue all registered module storefront assets (simple builder).
	 *
	 * @return void
	 */
	public static function enqueue_simple_builder_modules() {
		do_action( 'cpbpwc_enqueue_simple_builder_modules' );
	}

	/**
	 * Enqueue advance builder module storefront assets.
	 *
	 * @return void
	 */
	public static function enqueue_advance_builder_modules() {
		do_action( 'cpbpwc_enqueue_advance_builder_modules' );
	}

	/**
	 * @param string $feature_key Feature key.
	 * @return Toolkit_Module|null
	 */
	public static function get_module( $feature_key ) {
		$key = sanitize_key( $feature_key );
		return isset( self::$modules[ $key ] ) ? self::$modules[ $key ] : null;
	}

	/**
	 * @return array<string, Toolkit_Module>
	 */
	public static function get_modules() {
		return self::$modules;
	}
}
