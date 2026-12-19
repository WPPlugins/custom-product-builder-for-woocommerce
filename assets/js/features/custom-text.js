/**
 * Toolkit module: custom-text
 * Core builder logic still in assets/js/core/builder.js — migrate here incrementally.
 */
( function ( window ) {
	'use strict';
	if ( ! window.cpbpwc ) {
		return;
	}
	if ( window.cpbpwc.toolkit && window.cpbpwc.toolkit.registerModule ) {
		window.cpbpwc.toolkit.registerModule( 'add_text', { source: 'toolkit/custom-text' } );
	}
	window.cpbpwc.features = window.cpbpwc.features || {};
	var settings = ( window.cpbpwc.data && window.cpbpwc.data.settings ) || {};
	window.cpbpwc.features['add_text'] = {
		enabled: String( settings['add_text'] ) === '1',
	};
}( window ) );
