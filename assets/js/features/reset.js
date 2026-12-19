/**
 * Toolkit module: reset-design
 * Core builder logic still in assets/js/core/builder.js — migrate here incrementally.
 */
( function ( window ) {
	'use strict';
	if ( ! window.cpbpwc ) {
		return;
	}
	if ( window.cpbpwc.toolkit && window.cpbpwc.toolkit.registerModule ) {
		window.cpbpwc.toolkit.registerModule( 'reset', { source: 'toolkit/reset-design' } );
	}
	window.cpbpwc.features = window.cpbpwc.features || {};
	var settings = ( window.cpbpwc.data && window.cpbpwc.data.settings ) || {};
	window.cpbpwc.features['reset'] = {
		enabled: String( settings['reset'] ) === '1',
	};
}( window ) );
