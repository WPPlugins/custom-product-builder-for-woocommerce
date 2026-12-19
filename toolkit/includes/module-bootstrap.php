<?php
/**
 * Shared module.php helper.
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC\Toolkit;

defined( 'ABSPATH' ) || exit;

/**
 * @param string $feature_key Feature key.
 * @param string $module_dir  Directory slug under toolkit/addons/.
 * @return Toolkit_Module
 */
function cpbpwc_toolkit_module( $feature_key, $module_dir ) {
	return Toolkit_Module::create( $feature_key, $module_dir );
}
