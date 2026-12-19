/**
 * Toolkit module: design-preview
 * Core builder logic still in assets/js/core/builder.js — migrate here incrementally.
 */
( function ( window ) {
	'use strict';
	if ( ! window.cpbpwc ) {
		return;
	}
	if ( window.cpbpwc.toolkit && window.cpbpwc.toolkit.registerModule ) {
		window.cpbpwc.toolkit.registerModule( 'preview', { source: 'toolkit/design-preview' } );
	}
	window.cpbpwc.features = window.cpbpwc.features || {};
	var settings = ( window.cpbpwc.data && window.cpbpwc.data.settings ) || {};
	window.cpbpwc.features['preview'] = {
		enabled: String( settings['preview'] ) === '1',
	};
}( window ) );
