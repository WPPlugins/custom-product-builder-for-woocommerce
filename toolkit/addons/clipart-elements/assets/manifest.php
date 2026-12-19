<?php
/**
 * Clipart & Elements module assets.
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

return array(
	'scripts' => array(
		array(
			'file' => '@plugin/assets/js/features/merge.js',
		),
		array(
			'file'             => 'assets/js/remove-background.js',
			'handle'           => 'cpbpwc-remove-bg',
			'if_settings_any'  => array( 'remove_background', 'remove_background_clipart' ),
		),
	),
);
