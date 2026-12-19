/**
 * Toolkit module: customer-templates
 * Core builder logic still in assets/js/core/builder.js — migrate here incrementally.
 */
( function ( window ) {
	'use strict';
	if ( ! window.cpbpwc ) {
		return;
	}
	if ( window.cpbpwc.toolkit && window.cpbpwc.toolkit.registerModule ) {
		window.cpbpwc.toolkit.registerModule( 'add_background_image', { source: 'toolkit/customer-templates' } );
	}
	window.cpbpwc.features = window.cpbpwc.features || {};
	var settings = ( window.cpbpwc.data && window.cpbpwc.data.settings ) || {};
	window.cpbpwc.features['add_background_image'] = {
		enabled: String( settings['add_background_image'] ) === '1',
	};
}( window ) );
