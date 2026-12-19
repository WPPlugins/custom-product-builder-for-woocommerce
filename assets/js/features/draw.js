/**
 * Feature: draw (simple builder)
 * Module: toolkit/addons/draw-tool — canvas UI still migrates from assets/js/core/builder.js.
 */
( function ( window ) {
	'use strict';
	if ( ! window.cpbpwc ) {
		return;
	}
	if ( window.cpbpwc.toolkit && window.cpbpwc.toolkit.registerModule ) {
		window.cpbpwc.toolkit.registerModule( 'draw', { source: 'toolkit/draw-tool' } );
	}
	window.cpbpwc.features = window.cpbpwc.features || {};
	var settings = ( window.cpbpwc.data && window.cpbpwc.data.settings ) || {};
	window.cpbpwc.features['draw'] = {
		enabled: String( settings['draw'] ) === '1',
	};
}( window ) );
