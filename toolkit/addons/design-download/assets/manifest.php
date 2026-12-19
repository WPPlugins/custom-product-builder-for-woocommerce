<?php
/**
 * Design Download module assets.
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

return array(
	'scripts' => array(
		array(
			'file'   => '@plugin/assets/js/features/download.js',
			'handle' => 'cpbpwc-toolkit-download_image',
		),
		array(
			'file'   => 'assets/js/print-export.js',
			'handle' => 'cpbpwc-print-export',
			'deps'   => array(),
		),
	),
);
