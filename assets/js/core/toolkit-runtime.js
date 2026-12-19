/**
 * Toolkit module registry (loaded before builder front scripts).
 *
 * @package CustomProductBuilderProWC
 */
( function ( window ) {
	'use strict';

	window.cpbpwc = window.cpbpwc || {};
	window.cpbpwc.toolkit = window.cpbpwc.toolkit || {};
	window.cpbpwc.toolkit.modules = window.cpbpwc.toolkit.modules || {};

	/**
	 * @param {string} featureKey Builder feature key.
	 * @param {object} meta        Optional module metadata.
	 */
	window.cpbpwc.toolkit.registerModule = function ( featureKey, meta ) {
		window.cpbpwc.toolkit.modules[ featureKey ] = meta || { key: featureKey };
	};
}( window ) );
