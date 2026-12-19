<?php
/**
 * Per-feature asset registration (Freemius can exclude files per build).
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC;

use CustomProductBuilderProWC\Toolkit\Toolkit_Loader;

defined( 'ABSPATH' ) || exit;

/**
 * Registers modular feature scripts/styles on the storefront.
 */
final class Feature_Assets {

	/**
	 * Enqueue feature bundles for the simple builder.
	 *
	 * @return void
	 */
	public static function enqueue_simple_builder_features() {
		Toolkit_Loader::enqueue_simple_builder_modules();
	}

	/**
	 * Enqueue Toolkit modules on the advance builder.
	 *
	 * @return void
	 */
	public static function enqueue_advance_builder_features() {
		Toolkit_Loader::enqueue_advance_builder_modules();
	}
}
