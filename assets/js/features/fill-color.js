/**
 * Toolkit module: canvas-fill-color
 * Core builder logic still in assets/js/core/builder.js — migrate here incrementally.
 */
( function ( window ) {
	'use strict';
	if ( ! window.cpbpwc ) {
		return;
	}
	if ( window.cpbpwc.toolkit && window.cpbpwc.toolkit.registerModule ) {
		window.cpbpwc.toolkit.registerModule( 'product_fill_color', { source: 'toolkit/canvas-fill-color' } );
	}
	window.cpbpwc.features = window.cpbpwc.features || {};
	var settings = ( window.cpbpwc.data && window.cpbpwc.data.settings ) || {};
	window.cpbpwc.features['product_fill_color'] = {
		enabled: String( settings['product_fill_color'] ) === '1',
	};
}( window ) );
