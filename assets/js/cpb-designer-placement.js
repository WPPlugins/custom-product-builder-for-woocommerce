/**
 * Move simple builder shell into the gallery column before first paint (block themes).
 *
 * @package CustomProductBuilderProWC
 */
( function () {
	'use strict';

	function placeDesignerShell() {
		var container = document.querySelector(
			'.cpbpwc-main-designer-container.cpbpwc-awaiting-placement'
		);
		if ( ! container ) {
			return true;
		}

		var gallery = document.querySelector(
			'.wp-block-woocommerce-product-image-gallery, ' +
				'.woocommerce-product-gallery:not(.cpbpwc-main-designer-container), ' +
				'div.product div.images:not(.cpbpwc-main-designer-container)'
		);

		if ( gallery ) {
			if ( gallery.previousElementSibling !== container ) {
				gallery.parentNode.insertBefore( container, gallery );
			}

			gallery.setAttribute( 'style', 'display:none !important;' );
		} else if (
			container.closest( 'div.product' ) &&
			( container.classList.contains( 'images' ) ||
				container.classList.contains( 'woocommerce-product-gallery' ) )
		) {
			/* Classic Woo: designer already outputs in the gallery column. */
		} else {
			return false;
		}

		container.classList.remove( 'cpbpwc-awaiting-placement' );
		container.classList.add( 'cpbpwc-designer-placed', 'cpbpwc-shell-ready' );
		document.body.classList.add( 'cpbpwc-designer-placed' );

		return true;
	}

	if ( placeDesignerShell() ) {
		return;
	}

	var observer = new MutationObserver( function () {
		if ( placeDesignerShell() ) {
			observer.disconnect();
		}
	} );

	function startObserver() {
		if ( ! document.body ) {
			return;
		}
		observer.observe( document.body, { childList: true, subtree: true } );
		if ( placeDesignerShell() ) {
			observer.disconnect();
		}
	}

	if ( document.body ) {
		startObserver();
	} else {
		document.addEventListener( 'DOMContentLoaded', startObserver );
	}
} )();
