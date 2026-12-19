/**
 * Feature: merge / add image (clipart-elements)
 */
( function ( window ) {
	'use strict';
	if ( ! window.cpbpwc ) {
		return;
	}
	if ( window.cpbpwc.toolkit && window.cpbpwc.toolkit.registerModule ) {
		window.cpbpwc.toolkit.registerModule( 'add_image', { source: 'toolkit/clipart-elements' } );
	}
	window.cpbpwc.features = window.cpbpwc.features || {};
	var settings = ( window.cpbpwc.data && window.cpbpwc.data.settings ) || {};
	window.cpbpwc.features['add_image'] = {
		enabled: String( settings['add_image'] ) === '1',
	};
}( window ) );
