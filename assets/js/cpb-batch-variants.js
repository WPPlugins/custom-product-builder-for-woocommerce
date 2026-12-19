/**
 * View my designs — session list + modal for Simple and Advance builders.
 *
 * Replaces the Preview / multi-view gallery button. Each time the customer
 * finishes a design (and clicks View my design), it is captured as a row.
 *
 * @package CustomProductBuilderProWC
 */

( function ( $ ) {
	'use strict';

	window.cpbpwcBatchDesignsExtensionActive = false;

	if ( ! $ ) {
		return;
	}

	var S = {
		designs: [],
		designSeq: 0,
		lastFingerprint: '',
		productId: 0,
		i18n: {},
		busy: false,
	};

	function t( key, fb ) {
		var i = S.i18n;
		if ( i && i[ key ] ) {
			return i[ key ];
		}
		var d = ( window.cpbpwc && window.cpbpwc.data && window.cpbpwc.data.i18n ) || {};
		return d[ key ] || fb || key;
	}

	function esc( v ) {
		return String( v == null ? '' : v )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}

	function iconCartSvg() {
		return (
			'<svg class="cpbpwc-batch-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">' +
				'<path fill="currentColor" d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12L8.1 13h7.45c.75 0 1.41-.41 1.75-1.03L21.7 4H5.21l-.94-2H1z"/>' +
			'</svg>'
		);
	}

	function iconDeleteSvg() {
		return (
			'<svg class="cpbpwc-batch-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">' +
				'<path fill="currentColor" fill-rule="evenodd" clip-rule="evenodd" d="M12 5.5A2.25 2.25 0 0 0 9.878 7h4.244A2.251 2.251 0 0 0 12 5.5ZM12 4a3.751 3.751 0 0 0-3.675 3H5v1.5h1.27l.818 8.997a2.75 2.75 0 0 0 2.739 2.501h4.347a2.75 2.75 0 0 0 2.738-2.5L17.73 8.5H19V7h-3.325A3.751 3.751 0 0 0 12 4Zm4.224 4.5H7.776l.806 8.861a1.25 1.25 0 0 0 1.245 1.137h4.347a1.25 1.25 0 0 0 1.245-1.137l.805-8.861Z"/>' +
			'</svg>'
		);
	}

	function currentCanvasFields() {
		return typeof window.cpbpwcSelectedCanvasPricingFields === 'function'
			? window.cpbpwcSelectedCanvasPricingFields()
			: null;
	}

	function genHash() {
		return ( 'cpbpwc_' + Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 10 ) )
			.replace( /[^a-zA-Z0-9_-]/g, '' );
	}

	function viewDesignLabel() {
		return t( 'batchSaveDesign', t( 'batchViewDesign', 'Save my design' ) );
	}

	function saveButtonLoading( on ) {
		var $btn = $( '.single_add_to_cart_button' ).first();
		if ( ! $btn.length ) {
			return;
		}
		if ( on ) {
			if ( ! $btn.data( 'cpbpwc-save-original-html' ) ) {
				$btn.data( 'cpbpwc-save-original-html', $btn.html() );
			}
			$btn
				.addClass( 'is-loading cpbpwc-processing' )
				.prop( 'disabled', true )
				.text( t( 'batchSaving', 'Saving…' ) );
			return;
		}
		$btn.removeClass( 'is-loading cpbpwc-processing' ).prop( 'disabled', false );
		relabelButtons();
	}

	function ajaxErrorMessage( res, fallback ) {
		if ( res && res.data ) {
			if ( typeof res.data.message === 'string' && res.data.message ) {
				return res.data.message;
			}
			if ( typeof res.data === 'string' && res.data ) {
				return res.data;
			}
		}
		return fallback || t( 'somethingWentWrongText', 'Something went wrong. Please try again.' );
	}

	function getDesignerRoot() {
		var $d = $( '#product-designer' );
		if ( $d.length ) {
			return $d;
		}
		return $( '.cpbpwc-advance-builder' ).first();
	}

	function getSelectedWrap() {
		return getDesignerRoot()
			.find( '.wrapper_select_image_amm.SI_amm_selected' )
			.first();
	}

	function getCanvasImages() {
		return ( window.cpbpwc && cpbpwc.images ) ? cpbpwc.images : [];
	}

	function getViewsForMockup( mockupIndex ) {
		var images = getCanvasImages();
		var idx = parseInt( mockupIndex, 10 );
		if ( isNaN( idx ) || idx < 0 || ! images[ idx ] ) {
			return null;
		}
		return images[ idx ].views || null;
	}

	function getViewsFromWrap( $wrap ) {
		if ( ! $wrap || ! $wrap.length ) {
			return null;
		}
		var enc = $wrap.attr( 'data-cpb-views' );
		if ( ! enc ) {
			return null;
		}
		try {
			return JSON.parse( decodeURIComponent( enc ) );
		} catch ( e ) {
			return null;
		}
	}

	function viewAllowsVariation( view, variationId ) {
		variationId = parseInt( variationId, 10 ) || 0;
		if ( ! variationId ) {
			return true;
		}
		if (
			! view ||
			! Object.prototype.hasOwnProperty.call( view, 'variations' )
		) {
			return true;
		}
		if ( ! Array.isArray( view.variations ) ) {
			return false;
		}
		if ( ! view.variations.length ) {
			// Saved with no variation ticked: the view is for every variation.
			return true;
		}
		for ( var i = 0; i < view.variations.length; i++ ) {
			if ( parseInt( view.variations[ i ], 10 ) === variationId ) {
				return true;
			}
		}
		return false;
	}

	function findViewByKey( views, key ) {
		if ( ! views || ! views.length || ! key ) {
			return null;
		}
		for ( var i = 0; i < views.length; i++ ) {
			if ( views[ i ].key === key ) {
				return views[ i ];
			}
		}
		return null;
	}

	function isVariationViewAllowed( mockupIndex, activeViewKey, variationId ) {
		variationId = parseInt( variationId, 10 ) || 0;
		if ( ! variationId ) {
			return true;
		}

		var views = getViewsForMockup( mockupIndex );
		if ( ( ! views || ! views.length ) && mockupIndex >= 0 ) {
			var $wrap = getSelectedWrap();
			if ( $wrap.length ) {
				views = getViewsFromWrap( $wrap );
			}
		}
		if ( ! views || ! views.length ) {
			return true;
		}

		var view = findViewByKey( views, activeViewKey );
		if ( ! view ) {
			view = views[ 0 ];
		}
		return viewAllowsVariation( view, variationId );
	}

	function isDesignAllowed( design ) {
		if ( ! design ) {
			return false;
		}
		var vid = parseInt( design.variationId, 10 ) || 0;
		if ( ! vid ) {
			return true;
		}
		if (
			design.mockupIndex !== undefined &&
			design.mockupIndex !== null &&
			design.mockupIndex >= 0 &&
			design.activeViewKey
		) {
			return isVariationViewAllowed(
				design.mockupIndex,
				design.activeViewKey,
				vid
			);
		}

		var images = getCanvasImages();
		var hasMappings = false;
		var allowedAnywhere = false;
		for ( var m = 0; m < images.length; m++ ) {
			var views = images[ m ].views;
			if ( ! views || ! views.length ) {
				continue;
			}
			for ( var v = 0; v < views.length; v++ ) {
				if (
					Object.prototype.hasOwnProperty.call(
						views[ v ],
						'variations'
					)
				) {
					hasMappings = true;
					if ( viewAllowsVariation( views[ v ], vid ) ) {
						allowedAnywhere = true;
						break;
					}
				}
			}
			if ( allowedAnywhere ) {
				break;
			}
		}
		if ( ! hasMappings ) {
			return true;
		}
		return allowedAnywhere;
	}

	function isCurrentCanvasAllowed() {
		var state = collectFormState();
		return isVariationViewAllowed(
			state.mockupIndex,
			state.activeViewKey,
			state.variationId
		);
	}

	function getAllowedDesigns() {
		return S.designs.filter( isDesignAllowed );
	}

	function pruneInvalidDesigns() {
		S.designs = getAllowedDesigns();
		persistDesigns();
	}

	function storageKey() {
		return 'cpbpwc_designs_v1_' + ( S.productId || 0 );
	}

	function persistDesigns() {
		if ( ! S.productId ) {
			return;
		}
		try {
			var stored = S.designs.map( function ( d ) {
				var copy = $.extend( {}, d );
				if ( copy.uploaded && copy.previewUrl ) {
					delete copy.png;
				}
				return copy;
			} );
			sessionStorage.setItem(
				storageKey(),
				JSON.stringify( {
					designs: stored,
					designSeq: S.designSeq,
				} )
			);
		} catch ( e ) {}
	}

	function designPreviewSrc( design ) {
		if ( ! design ) {
			return '';
		}
		if ( isDataImageUrl( design.png ) ) {
			return design.png;
		}
		return design.previewUrl || '';
	}

	function buildSaveAjaxData( design, preparedPng, addToCart ) {
		var data = window.cpbpwc || {};
		var d = data.data || {};
		var productPrice =
			design.productPrice !== undefined && design.productPrice !== null
				? design.productPrice
				: productPriceForServer();
		var ajaxData = {
			action: 'cpbpwc-save-canvas',
			token: d.token,
			product_id: S.productId,
			cart_hash: design.hash,
			product_price: productPrice,
			// Server prices each saved design from the extras it had when saved.
			cpbpwc_batch_design: '1',
		};
		if ( design.canvasFields ) {
			$.extend( ajaxData, design.canvasFields );
		}
		if ( addToCart ) {
			ajaxData.add_to_cart = '1';
			ajaxData.quantity = design.quantity || 1;
		}
		if ( design.uploaded && design.previewUrl && ! isDataImageUrl( preparedPng ) ) {
			ajaxData.cpbpwc_use_existing = '1';
		} else if ( isDataImageUrl( preparedPng ) ) {
			ajaxData.image_url = preparedPng;
		}
		if ( design.variationId ) {
			ajaxData.variation_id = design.variationId;
		} else if ( design.attributes ) {
			for ( var k in design.attributes ) {
				if ( Object.prototype.hasOwnProperty.call( design.attributes, k ) ) {
					ajaxData[ k ] = design.attributes[ k ];
				}
			}
		}
		if ( design.manifest ) {
			ajaxData.cpbpwc_mv_manifest = design.manifest;
		}
		return ajaxData;
	}

	/**
	 * Saves only accept design hashes the server issued to this session,
	 * so swap the local placeholder hash for a server one before the first save.
	 */
	function ensureServerHash( design, cb ) {
		if ( ! design ) {
			cb( false );
			return;
		}
		if ( design.serverHash && design.hash ) {
			cb( true );
			return;
		}
		var d = ( window.cpbpwc && window.cpbpwc.data ) || {};
		$.ajax( {
			url: d.ajaxurl || window.ajaxurl || '',
			type: 'POST',
			data: {
				action: 'cpbpwc-issue-design-hash',
				token: d.token,
				product_id: S.productId,
			},
			success: function ( res ) {
				if ( res && res.success && res.data && res.data.hash ) {
					design.hash = res.data.hash;
					design.serverHash = true;
					persistDesigns();
					cb( true );
					return;
				}
				cb( false, res );
			},
			error: function ( xhr ) {
				cb( false, xhr && xhr.responseJSON ? xhr.responseJSON : null );
			},
		} );
	}

	function uploadDesignFile( design, png, cb ) {
		if ( design && ! design.serverHash ) {
			ensureServerHash( design, function ( ok ) {
				if ( ! ok ) {
					cb( false );
					return;
				}
				uploadDesignFile( design, png, cb );
			} );
			return;
		}
		if ( ! design || ! design.hash ) {
			cb( false );
			return;
		}
		if ( design.uploaded && design.previewUrl ) {
			cb( true, design.previewUrl );
			return;
		}
		if ( ! isDataImageUrl( png ) ) {
			cb( false );
			return;
		}
		prepareDesignImage( png, function ( preparedPng ) {
			if ( ! isDataImageUrl( preparedPng ) ) {
				cb( false );
				return;
			}
			var data = window.cpbpwc || {};
			var d = data.data || {};
			$.ajax( {
				url: d.ajaxurl || window.ajaxurl || '',
				type: 'POST',
				data: buildSaveAjaxData( design, preparedPng, false ),
				success: function ( res ) {
					if ( res && res.success === true ) {
						var url =
							res.data && res.data.image_url
								? res.data.image_url
								: '';
						cb( !! url, url );
						return;
					}
					cb( false );
				},
				error: function () {
					cb( false );
				},
			} );
		} );
	}

	function restoreDesigns() {
		if ( ! S.productId ) {
			return;
		}
		try {
			var raw = sessionStorage.getItem( storageKey() );
			if ( ! raw ) {
				return;
			}
			var parsed = JSON.parse( raw );
			if ( parsed && Array.isArray( parsed.designs ) ) {
				S.designs = parsed.designs;
				S.designSeq = parseInt( parsed.designSeq, 10 ) || S.designs.length;
				S.designs.forEach( function ( d ) {
					if ( d.previewUrl && ! d.uploaded ) {
						d.uploaded = true;
					}
				} );
			}
		} catch ( e ) {}
	}

	function isDataImageUrl( url ) {
		return !! (
			url &&
			typeof url === 'string' &&
			/^data:image\//i.test( url )
		);
	}

	function captureCanvasPng( cb ) {
		var $root = getDesignerRoot();
		if ( $root.length ) {
			$root.trigger( 'cpbpwcFlushMultiView' );
		}
		var $canvas = $( '.amm_canvas' ).first();
		if ( $canvas.length && $canvas[ 0 ].toDataURL ) {
			try {
				var png = $canvas[ 0 ].toDataURL( 'image/png' );
				if ( isDataImageUrl( png ) ) {
					cb( png );
					return;
				}
			} catch ( e ) {}
		}
		cb( null );
	}

	function capturePng( cb ) {
		captureCanvasPng( function ( canvasPng ) {
			if ( isDataImageUrl( canvasPng ) ) {
				cb( canvasPng );
				return;
			}
			if ( typeof window.cpbpwcGetActiveViewDesignDataURL === 'function' ) {
				window.cpbpwcGetActiveViewDesignDataURL( function ( png ) {
					if ( isDataImageUrl( png ) ) {
						cb( png );
						return;
					}
					capturePngFallback( cb );
				} );
				return;
			}
			capturePngFallback( cb );
		} );
	}

	function capturePngFallback( cb ) {
		var $canvas = $( '.amm_canvas' ).first();
		if ( typeof window.cpbpwcGetStackedDesignDataURL === 'function' ) {
			window.cpbpwcGetStackedDesignDataURL( function ( stacked ) {
				var png = stacked;
				if ( ! png && $canvas.length && $canvas[ 0 ].toDataURL ) {
					try { png = $canvas[ 0 ].toDataURL( 'image/png' ); } catch ( e ) { png = null; }
				}
				cb( png || null );
			} );
			return;
		}
		var single = null;
		if ( $canvas.length && $canvas[ 0 ].toDataURL ) {
			try { single = $canvas[ 0 ].toDataURL( 'image/png' ); } catch ( e ) { single = null; }
		}
		cb( single );
	}

	function captureManifestForState( png, state ) {
		if ( typeof window.cpbpwcSerializeActiveViewForSave === 'function' ) {
			try {
				var activeManifest = window.cpbpwcSerializeActiveViewForSave();
				if ( activeManifest ) {
					return activeManifest;
				}
			} catch ( e ) {}
		}
		if ( isDataImageUrl( png ) ) {
			return JSON.stringify( [
				{
					key: state.activeViewKey || 'v0',
					label: state.viewLabel || state.activeViewKey || 'View',
					image_url: png,
				},
			] );
		}
		return '';
	}

	function captureManifest() {
		if ( typeof window.cpbpwcSerializeActiveViewForSave === 'function' ) {
			try {
				return window.cpbpwcSerializeActiveViewForSave() || '';
			} catch ( e ) {
				return '';
			}
		}
		if ( typeof window.cpbpwcSerializeMultiViewForSave === 'function' ) {
			try { return window.cpbpwcSerializeMultiViewForSave() || ''; } catch ( e ) { return ''; }
		}
		return '';
	}

	function getViewLabel() {
		if ( typeof window.cpbpwcGetActiveViewLabel === 'function' ) {
			var lab = window.cpbpwcGetActiveViewLabel();
			if ( lab ) {
				return lab;
			}
		}
		return '';
	}

	function formatMoney( amount ) {
		amount = parseFloat( amount );
		if ( isNaN( amount ) ) {
			amount = 0;
		}
		var sym = '';
		var batchCfg = window.cpbpwc && cpbpwc.data && cpbpwc.data.batch;
		if ( window.cpbpwcPricing && cpbpwcPricing.currencySymbol ) {
			sym = cpbpwcPricing.currencySymbol;
		} else if ( batchCfg && batchCfg.currency_symbol ) {
			// Advance studio: no cpbpwcPricing and no WooCommerce price markup.
			sym = batchCfg.currency_symbol;
		} else {
			var $sym = $( '.woocommerce-Price-currencySymbol' ).first();
			if ( $sym.length ) {
				sym = $.trim( $sym.text() );
			}
		}
		var formatted = amount.toFixed( 2 );
		return sym ? sym + ' ' + formatted : formatted;
	}

	function collectFormState() {
		var $form = $( 'form.cart' ).first();
		var variationId = parseInt( $form.find( 'input[name="variation_id"]' ).val(), 10 ) || 0;
		// The advance studio has no cart form; its variation comes from the URL.
		if ( ! variationId && typeof URLSearchParams !== 'undefined' ) {
			try {
				variationId = parseInt( new URLSearchParams( window.location.search ).get( 'variation_id' ), 10 ) || 0;
			} catch ( e ) {}
		}
		var quantity = parseInt( $form.find( 'input.qty, input[name="quantity"]' ).first().val(), 10 ) || 1;
		var attributes = {};
		var labels = [];
		$form.find( 'select[name^="attribute_"], input[name^="attribute_"]' ).each( function () {
			var name = $( this ).attr( 'name' );
			var val = $( this ).val();
			if ( ! name || ! val ) {
				return;
			}
			attributes[ name ] = val;
			var $opt = $( this ).is( 'select' ) ? $( this ).find( 'option:selected' ) : $();
			var lab = $opt.length ? $.trim( $opt.text() ) : val;
			if ( lab && lab.toLowerCase().indexOf( 'choose' ) === -1 ) {
				labels.push( lab );
			}
		} );

		var $sel = getSelectedWrap();
		var mockupIndex = -1;
		var activeViewKey = 'v0';
		if ( $sel.length ) {
			mockupIndex = getDesignerRoot()
				.find( '.wrapper_select_image_amm' )
				.index( $sel );
			activeViewKey =
				$sel.attr( 'data-active-view' ) ||
				$sel.attr( 'data-active-side' ) ||
				'v0';
		}
		if ( ! variationId && $sel.length ) {
			var enc = $sel.attr( 'data-cpb-views' );
			if ( enc ) {
				try {
					var views = JSON.parse( decodeURIComponent( enc ) );
					if ( views && views[ 0 ] && views[ 0 ].variations && views[ 0 ].variations[ 0 ] ) {
						variationId = parseInt( views[ 0 ].variations[ 0 ], 10 ) || 0;
					}
				} catch ( e ) {}
			}
		}

		var title = $sel.find( 'img' ).attr( 'title' ) || '';
		var viewLabel = getViewLabel();
		var metaParts = labels.length ? labels.slice() : [];
		if ( title && ! metaParts.length ) {
			metaParts.push( title );
		}
		if ( viewLabel ) {
			metaParts.push( viewLabel );
		}
		return {
			variationId: variationId,
			quantity: quantity < 1 ? 1 : quantity,
			attributes: attributes,
			metaLabel: metaParts.length ? metaParts.join( ' / ' ) : '',
			mockupIndex: mockupIndex,
			activeViewKey: activeViewKey,
			viewLabel: viewLabel,
			productPrice: productPriceForServer(),
		};
	}

	function addonPrice() {
		var a = 0;
		if ( window.cpbpwcPricing ) {
			a = parseFloat( cpbpwcPricing.baseAddon ) || 0;
			var assets = cpbpwcPricing.selectedAssets || {};
			for ( var id in assets ) {
				if ( Object.prototype.hasOwnProperty.call( assets, id ) ) {
					a += parseFloat( assets[ id ] ) || 0;
				}
			}
		}
		return a;
	}

	function productPriceForServer() {
		if ( typeof window.cpbpwcTotalPriceForServer === 'function' ) {
			return window.cpbpwcTotalPriceForServer();
		}
		// Advance studio keeps its live total on the header price element.
		var studioTotal = parseFloat( $( '.cpbpwc-price' ).first().attr( 'data-price' ) );
		if ( ! isNaN( studioTotal ) && studioTotal > 0 ) {
			return studioTotal;
		}
		var base = 0;
		var d = ( window.cpbpwc && cpbpwc.data ) || {};
		if ( d.base_price !== undefined ) {
			base = parseFloat( d.base_price ) || 0;
		}
		if (
			window.cpbpwcPricing &&
			! isNaN( cpbpwcPricing.basePrice ) &&
			cpbpwcPricing.basePrice > 0
		) {
			base = parseFloat( cpbpwcPricing.basePrice ) || base;
		}
		return base + addonPrice();
	}

	function prepareDesignImage( png, cb ) {
		if ( ! png ) {
			cb( null );
			return;
		}
		if ( typeof window.cpbpwcPrepareDesignDataUrl === 'function' ) {
			window.cpbpwcPrepareDesignDataUrl( png, cb );
			return;
		}
		cb( png );
	}

	function resolveCartUrl() {
		var d = ( window.cpbpwc && cpbpwc.data ) || {};
		return d.cart_url || d.cartPageURL || d.cart_page_url || '';
	}

	function fingerprint( png, state ) {
		return [
			state.mockupIndex || 0,
			state.activeViewKey || '',
			state.viewLabel || '',
			state.variationId || 0,
			state.quantity || 1,
			state.metaLabel || '',
			( png || '' ).length,
			( png || '' ).slice( -120 ),
		].join( '|' );
	}

	function addCapturedDesign( png, state ) {
		if ( ! isVariationViewAllowed(
			state.mockupIndex,
			state.activeViewKey,
			state.variationId
		) ) {
			return null;
		}
		var fp = fingerprint( png, state );
		var exists = S.designs.filter( function ( d ) { return d.fingerprint === fp; } )[ 0 ];
		if ( exists ) {
			exists.png = png;
			exists.uploaded = false;
			exists.previewUrl = '';
			exists.manifest = captureManifestForState( png, state );
			exists.productPrice = state.productPrice;
			exists.canvasFields = currentCanvasFields();
			exists.quantity = state.quantity;
			exists.metaLabel = state.metaLabel;
			S.lastFingerprint = fp;
			persistDesigns();
			return exists;
		}
		S.designSeq += 1;
		var row = {
			id: 'd' + Date.now() + '_' + S.designSeq,
			seq: S.designSeq,
			png: png,
			manifest: captureManifestForState( png, state ),
			hash: genHash(),
			canvasFields: currentCanvasFields(),
			variationId: state.variationId,
			quantity: state.quantity,
			attributes: state.attributes,
			metaLabel: state.metaLabel,
			viewLabel: state.viewLabel || '',
			mockupIndex: state.mockupIndex,
			activeViewKey: state.activeViewKey,
			productPrice: state.productPrice,
			fingerprint: fp,
			saved: false,
		};
		S.designs.push( row );
		S.lastFingerprint = fp;
		persistDesigns();
		return row;
	}

	function ensureModal() {
		var $m = $( '#cpbpwc-designs-modal' );
		if ( $m.length ) {
			return $m;
		}
		$m = $(
			'<div id="cpbpwc-designs-modal" class="cpbpwc-designs-modal" role="dialog" aria-modal="true">' +
				'<div class="cpbpwc-designs-modal__dialog">' +
					'<div class="cpbpwc-designs-modal__header">' +
						'<h3 class="cpbpwc-designs-modal__title"></h3>' +
						'<button type="button" class="cpbpwc-designs-modal__close" aria-label="Close">&times;</button>' +
					'</div>' +
					'<div class="cpbpwc-designs-modal__list"></div>' +
					'<div class="cpbpwc-designs-modal__footer">' +
						'<button type="button" class="cpbpwc-batch-btn cpbpwc-batch-btn--primary cpbpwc-designs-addall"></button>' +
					'</div>' +
				'</div>' +
			'</div>'
		);
		$( 'body' ).append( $m );
		$m.find( '.cpbpwc-designs-modal__title' ).text( t( 'batchViewDesigns', 'View my designs' ) );
		$m.find( '.cpbpwc-designs-addall' ).text( t( 'batchAddAllToCart', 'Add all to cart' ) );
		$m.on( 'click', '.cpbpwc-designs-modal__close', function () { $m.removeClass( 'is-open' ); } );
		$m.on( 'click', function ( e ) { if ( e.target === $m[ 0 ] ) { $m.removeClass( 'is-open' ); } } );
		$m.on( 'click', '.cpbpwc-batch-row-delete', function () {
			var id = $( this ).attr( 'data-id' );
			S.designs = S.designs.filter( function ( x ) { return x.id !== id; } );
			persistDesigns();
			renderList();
		} );
		$m.on( 'click', '.cpbpwc-batch-row-addcart', function () {
			var id = $( this ).attr( 'data-id' );
			addOneToCart( id, $( this ) );
		} );
		$m.on( 'click', '.cpbpwc-batch-row-preview', function ( e ) {
			e.preventDefault();
			openDesignPreview( $( this ).attr( 'data-id' ) );
		} );
		$m.on( 'click', '.cpbpwc-designs-addall', addAllToCart );
		return $m;
	}

	function renderList() {
		var $m = ensureModal();
		var $list = $m.find( '.cpbpwc-designs-modal__list' );
		$list.empty();
		pruneInvalidDesigns();
		var visible = getAllowedDesigns();
		if ( ! visible.length ) {
			$list.html( '<p class="cpbpwc-batch-designs__empty">' + esc( t( 'batchEmpty', 'No designs yet.' ) ) + '</p>' );
			$m.find( '.cpbpwc-designs-addall' ).prop( 'disabled', true );
			return;
		}
		$m.find( '.cpbpwc-designs-addall' ).prop( 'disabled', false );
		visible.forEach( function ( d ) {
			var previewSrc = designPreviewSrc( d );
			var thumb = previewSrc
				? '<img src="' + esc( previewSrc ) + '" alt="" />'
				: '<span class="cpbpwc-batch-design-row__thumb-placeholder">—</span>';
			var qty = d.quantity && d.quantity > 0 ? d.quantity : 1;
			var meta = d.metaLabel ? esc( d.metaLabel ) : '';
			if ( qty > 1 ) {
				meta = ( meta ? meta + ' — ' : '' ) + '\u00d7 ' + qty;
			}
			var priceHtml = '';
			if ( d.productPrice !== undefined && d.productPrice !== null ) {
				priceHtml =
					'<p class="cpbpwc-batch-design-row__price">' +
					esc( t( 'batchPriceLabel', 'Price' ) ) +
					' (' +
					esc( formatMoney( d.productPrice ) ) +
					')</p>';
			}
			var $row = $( '<div class="cpbpwc-batch-design-row" data-id="' + d.id + '"></div>' );
			if ( d.saved ) {
				$row.addClass( 'is-saved' );
			}
			$row.append(
				'<button type="button" class="cpbpwc-batch-design-row__thumb cpbpwc-batch-row-preview" data-id="' +
					d.id +
					'" aria-label="' +
					esc( t( 'batchPreview', 'Preview' ) ) +
					'">' +
					thumb +
				'</button>'
			);
			$row.append(
				'<div class="cpbpwc-batch-design-row__info">' +
					'<p class="cpbpwc-batch-design-row__name">' +
						esc( t( 'batchQuantityLabel', 'Quantity' ) ) +
						' x ' +
						qty +
					'</p>' +
					priceHtml +
					( meta ? '<p class="cpbpwc-batch-design-row__meta">' + meta + '</p>' : '' ) +
				'</div>'
			);
			var $actions = $( '<div class="cpbpwc-batch-design-row__actions"></div>' );
			$actions.append(
				'<button type="button" class="cpbpwc-batch-design-row__action cpbpwc-batch-design-row__action--icon cpbpwc-batch-design-row__action--cart cpbpwc-batch-row-addcart" data-id="' +
					d.id +
					'" title="' +
					esc( t( 'batchAddToCart', 'Add to cart' ) ) +
					'" aria-label="' +
					esc( t( 'batchAddToCart', 'Add to cart' ) ) +
					'">' +
					iconCartSvg() +
				'</button>' +
				'<button type="button" class="cpbpwc-batch-design-row__action cpbpwc-batch-design-row__action--icon cpbpwc-batch-design-row__action--delete cpbpwc-batch-row-delete" data-id="' +
					d.id +
					'" title="' +
					esc( t( 'batchDelete', 'Delete' ) ) +
					'" aria-label="' +
					esc( t( 'batchDelete', 'Delete' ) ) +
					'">' +
					iconDeleteSvg() +
				'</button>'
			);
			$row.append( $actions );
			$list.append( $row );
		} );
	}

	function openDesignPreview( id ) {
		var d = S.designs.filter( function ( x ) { return x.id === id; } )[ 0 ];
		var previewSrc = designPreviewSrc( d );
		if ( ! d || ! previewSrc ) {
			return;
		}
		var $p = $( '#cpbpwc-batch-preview-modal' );
		if ( ! $p.length ) {
			$p = $(
				'<div id="cpbpwc-batch-preview-modal" class="cpbpwc-batch-preview-modal">' +
					'<div class="cpbpwc-batch-preview-modal__content">' +
						'<div class="cpbpwc-batch-preview-modal__header">' +
							'<h3 class="cpbpwc-batch-preview-modal__title"></h3>' +
							'<button type="button" class="cpbpwc-batch-preview-modal__close">&times;</button>' +
						'</div>' +
						'<img class="cpbpwc-batch-preview-modal__img" alt="" />' +
						'<p class="cpbpwc-batch-preview-modal__caption"></p>' +
					'</div>' +
				'</div>'
			);
			$( 'body' ).append( $p );
			$p.on( 'click', '.cpbpwc-batch-preview-modal__close', function () {
				$p.removeClass( 'is-open' );
			} );
			$p.on( 'click', function ( e ) {
				if ( e.target === $p[ 0 ] ) {
					$p.removeClass( 'is-open' );
				}
			} );
		}
		var caption = d.metaLabel || '';
		if ( d.productPrice !== undefined && d.productPrice !== null ) {
			caption = ( caption ? caption + ' — ' : '' ) +
				t( 'batchPriceLabel', 'Price' ) +
				' (' +
				formatMoney( d.productPrice ) +
				')';
		}
		$p.find( '.cpbpwc-batch-preview-modal__title' ).text(
			t( 'batchQuantityLabel', 'Quantity' ) + ' x ' + ( d.quantity || 1 )
		);
		$p.find( '.cpbpwc-batch-preview-modal__img' ).attr( 'src', previewSrc );
		$p.find( '.cpbpwc-batch-preview-modal__caption' ).text( caption );
		$p.addClass( 'is-open' );
	}

	function captureAndAdd( done ) {
		if ( S.busy ) {
			return;
		}
		if ( ! isCurrentCanvasAllowed() ) {
			if ( done ) {
				done( false );
			}
			return;
		}
		S.busy = true;
		capturePng( function ( png ) {
			S.busy = false;
			if ( ! isDataImageUrl( png ) ) {
				window.alert( t( 'canvasExportBlockedText', 'Could not export design image.' ) );
				if ( done ) { done( false ); }
				return;
			}
			var row = addCapturedDesign( png, collectFormState() );
			if ( ! row ) {
				if ( done ) { done( false ); }
				return;
			}
			S.busy = true;
			uploadDesignFile( row, png, function ( ok, url ) {
				S.busy = false;
				if ( ok && url ) {
					row.uploaded = true;
					row.previewUrl = url;
					persistDesigns();
				}
				if ( done ) { done( !! ok ); }
			} );
		} );
	}

	function openSession() {
		pruneInvalidDesigns();
		if ( isCurrentCanvasAllowed() ) {
			saveButtonLoading( true );
			captureAndAdd( function () {
				saveButtonLoading( false );
				renderList();
				ensureModal().addClass( 'is-open' );
			} );
			return;
		}
		renderList();
		ensureModal().addClass( 'is-open' );
	}

	function fetchPreviewAsDataUrl( url, cb ) {
		if ( ! url || typeof fetch !== 'function' ) {
			cb( null );
			return;
		}
		fetch( url, { credentials: 'same-origin', cache: 'force-cache' } )
			.then( function ( res ) {
				if ( ! res.ok ) {
					throw new Error( 'fetch failed' );
				}
				return res.blob();
			} )
			.then( function ( blob ) {
				if ( ! blob || typeof FileReader === 'undefined' ) {
					cb( null );
					return;
				}
				var reader = new FileReader();
				reader.onload = function () {
					cb( typeof reader.result === 'string' ? reader.result : null );
				};
				reader.onerror = function () {
					cb( null );
				};
				reader.readAsDataURL( blob );
			} )
			.catch( function () {
				cb( null );
			} );
	}

	function postDesignToCart( design, preparedPng, cb ) {
		var data = window.cpbpwc || {};
		var d = data.data || {};
		$.ajax( {
			url: d.ajaxurl || window.ajaxurl || '',
			type: 'POST',
			data: buildSaveAjaxData( design, preparedPng, true ),
			success: function ( res ) {
				if ( res && res.success === true ) {
					var imageUrl =
						res.data && res.data.image_url
							? res.data.image_url
							: '';
					if (
						imageUrl &&
						typeof window.cpbpwcApplyDesignImage === 'function'
					) {
						window.cpbpwcApplyDesignImage(
							'hash:' + design.hash,
							imageUrl,
							'hash:' + design.hash
						);
					}
					cb( true, res );
					return;
				}
				cb( false, res );
			},
			error: function ( xhr ) {
				var res = null;
				try {
					res = xhr.responseJSON || null;
				} catch ( e ) {
					res = null;
				}
				cb( false, res );
			},
		} );
	}

	function sendDesignToCart( design, cb ) {
		if ( design && ! design.serverHash ) {
			ensureServerHash( design, function ( ok, res ) {
				if ( ! ok ) {
					cb( false, res );
					return;
				}
				sendDesignToCart( design, cb );
			} );
			return;
		}
		if ( ! design || ! design.hash ) {
			cb( false );
			return;
		}
		if ( ! isDataImageUrl( design.png ) && ! ( design.uploaded && design.previewUrl ) ) {
			cb( false );
			return;
		}

		// Reuse the image saved with the design: the server prices it with the extras recorded at that save.
		var png = design.uploaded && design.previewUrl
			? null
			: ( isDataImageUrl( design.png ) ? design.png : null );
		var send = function ( preparedPng, allowRetry ) {
			if (
				! isDataImageUrl( preparedPng ) &&
				! ( design.uploaded && design.previewUrl )
			) {
				cb( false );
				return;
			}
			postDesignToCart( design, preparedPng, function ( ok, res ) {
				if ( ok ) {
					cb( true, res );
					return;
				}
				var missingImage =
					res &&
					res.data &&
					res.data.code === 'missing_image';
				if (
					allowRetry !== false &&
					missingImage &&
					design.previewUrl &&
					! isDataImageUrl( preparedPng )
				) {
					fetchPreviewAsDataUrl( design.previewUrl, function ( fetched ) {
						if ( ! isDataImageUrl( fetched ) ) {
							cb( false, res );
							return;
						}
						design.png = fetched;
						design.uploaded = false;
						prepareDesignImage( fetched, function ( retryPng ) {
							send( retryPng, false );
						} );
					} );
					return;
				}
				cb( false, res );
			} );
		};

		if ( png ) {
			prepareDesignImage( png, send );
			return;
		}
		send( null );
	}

	function addOneToCart( id, $btn ) {
		var design = S.designs.filter( function ( x ) { return x.id === id; } )[ 0 ];
		if ( ! design || ( $btn && $btn.hasClass( 'is-loading' ) ) ) {
			return;
		}
		if ( $btn ) {
			$btn.addClass( 'is-loading' ).prop( 'disabled', true );
		}
		sendDesignToCart( design, function ( ok, res ) {
			if ( $btn ) {
				$btn.removeClass( 'is-loading' ).prop( 'disabled', false );
			}
			if ( ! ok ) {
				window.alert(
					ajaxErrorMessage(
						res,
						t( 'somethingWentWrongText', 'Something went wrong. Please try again.' )
					)
				);
				return;
			}
			if ( typeof window.cpbpwcRefreshWcCartStore === 'function' ) {
				window.cpbpwcRefreshWcCartStore();
			}
			S.designs = S.designs.filter( function ( x ) { return x.id !== id; } );
			persistDesigns();
			renderList();
		} );
	}

	function addAllToCart() {
		pruneInvalidDesigns();
		var allowed = getAllowedDesigns();
		if ( ! allowed.length ) {
			return;
		}
		var $btn = $( '.cpbpwc-designs-addall' );
		var originalLabel = t( 'batchAddAllToCart', 'Add all to cart' );
		$btn
			.addClass( 'is-loading' )
			.prop( 'disabled', true )
			.text( t( 'batchAdding', 'Adding…' ) );
		var i = 0;
		var failures = 0;

		function finish( ok ) {
			$btn
				.removeClass( 'is-loading' )
				.prop( 'disabled', false )
				.text( originalLabel );
			if ( ! ok ) {
				window.alert(
					t( 'somethingWentWrongText', 'Something went wrong.' )
				);
				renderList();
				return;
			}
			if ( typeof window.cpbpwcRefreshWcCartStore === 'function' ) {
				window.cpbpwcRefreshWcCartStore();
			}
			S.designs = [];
			persistDesigns();
			var go = resolveCartUrl();
			if ( go ) {
				window.location.assign( go );
			} else {
				window.location.reload();
			}
		}

		function next() {
			if ( i >= allowed.length ) {
				finish( failures === 0 );
				return;
			}
			sendDesignToCart( allowed[ i++ ], function ( ok, res ) {
				if ( ! ok ) {
					failures += 1;
				}
				next();
			} );
		}
		next();
	}

	function relabelButtons() {
		var label = viewDesignLabel();
		var $atc = $( '.single_add_to_cart_button' ).first();
		if ( $atc.length ) {
			$atc.addClass( 'cpbpwc-view-designs-btn' );
			if ( ! $atc.data( 'cpbpwc-atc-original-html' ) ) {
				$atc.data( 'cpbpwc-atc-original-html', $atc.html() );
			}
			$atc.html( label );
		}
		var $prev = $( '#amm-preview-responsive' );
		if ( $prev.length ) {
			$prev.attr( 'data-cpb-tooltip', label ).attr( 'aria-label', label ).attr( 'title', label );
		}
		var $advPrev = $( '.cpbpwc-advance-preview-open' );
		if ( $advPrev.length ) {
			$advPrev.attr( 'aria-label', label ).attr( 'title', label );
			$advPrev.find( '.cpbpwc-advance-header-preview-btn__label' ).text( label );
		}
		if ( typeof window.cpbpwcSyncSaveButtonState === 'function' ) {
			window.cpbpwcSyncSaveButtonState();
		}
	}

	function isOurTrigger( el ) {
		if ( ! el || ! el.closest ) {
			return false;
		}
		if ( el.closest( '#amm-preview-responsive' ) ) {
			return true;
		}
		if ( el.closest( '.single_add_to_cart_button' ) ) {
			return true;
		}
		// Advance studio header "Preview" button (no WooCommerce add-to-cart button there).
		if ( el.closest( '.cpbpwc-advance-preview-open' ) ) {
			return true;
		}
		return false;
	}

	function isVariationFormComplete() {
		var $form = $( 'form.variations_form' ).first();
		if ( ! $form.length ) {
			return true;
		}
		var vid = parseInt( $form.find( 'input[name="variation_id"]' ).val(), 10 ) || 0;
		if ( vid > 0 ) {
			return true;
		}
		if ( typeof window.cpbpwcVariationsGridGetCartExtras === 'function' ) {
			var extras = window.cpbpwcVariationsGridGetCartExtras();
			if ( extras && extras.cpbpwc_batch === '1' ) {
				return true;
			}
		}
		if (
			! $form.find(
				'select[name^="attribute_"], input[name^="attribute_"]'
			).length
		) {
			return true;
		}
		return ! $form.hasClass( 'wc-variation-selection-needed' );
	}

	function isDesignerViewBlocked() {
		return (
			$( '#product-designer' ).hasClass( 'cpbpwc-view-blocked' ) ||
			$( '.cpbpwc-advance-builder' ).hasClass( 'cpbpwc-view-blocked' )
		);
	}

	function syncSaveButtonState() {
		var $btn = $( '.single_add_to_cart_button' ).first();
		if ( ! $btn.length ) {
			return;
		}
		if ( $btn.hasClass( 'cpbpwc-processing' ) || $btn.hasClass( 'is-loading' ) ) {
			return;
		}
		var shouldDisable =
			! isVariationFormComplete() || isDesignerViewBlocked();
		$btn.prop( 'disabled', shouldDisable );
		$btn.attr( 'aria-disabled', shouldDisable ? 'true' : 'false' );
		$btn.toggleClass( 'disabled', shouldDisable );
	}

	function bindIntercepts() {
		document.addEventListener(
			'click',
			function ( ev ) {
				if ( S.busy ) {
					ev.preventDefault();
					ev.stopImmediatePropagation();
					return;
				}
				if ( ! isOurTrigger( ev.target ) ) {
					return;
				}
				if ( typeof window.cpbpwcVariationsGridGetCartExtras === 'function' ) {
					var gridExtras = window.cpbpwcVariationsGridGetCartExtras();
					if (
						gridExtras &&
						gridExtras.cpbpwc_batch === '1' &&
						ev.target.closest( '.single_add_to_cart_button' )
					) {
						return;
					}
				}
				var $btn = $( ev.target ).closest( '.single_add_to_cart_button' );
				if (
					$btn.length &&
					( $btn.prop( 'disabled' ) ||
						$btn.hasClass( 'disabled' ) ||
						$btn.attr( 'aria-disabled' ) === 'true' )
				) {
					ev.preventDefault();
					ev.stopImmediatePropagation();
					return;
				}
				if ( $btn.length && $btn.hasClass( 'cpbpwc-processing' ) ) {
					return;
				}
				if ( ! isVariationFormComplete() || isDesignerViewBlocked() ) {
					ev.preventDefault();
					ev.stopImmediatePropagation();
					return;
				}
				ev.preventDefault();
				ev.stopImmediatePropagation();
				openSession();
			},
			true
		);
	}

	function isBatchModuleEnabled() {
		var d = ( window.cpbpwc && window.cpbpwc.data ) || {};
		return (
			d.batch_designs_enabled === 1 ||
			d.batch_designs_enabled === true ||
			d.batch_designs_enabled === '1'
		);
	}

	function init() {
		var data = window.cpbpwc || {};
		var d = data.data || {};
		if ( ! isBatchModuleEnabled() ) {
			window.cpbpwcBatchDesignsExtensionActive = false;
			return;
		}
		window.cpbpwcBatchDesignsExtensionActive = true;
		if ( ! $( '#product-designer' ).length && ! $( '.cpbpwc-advance-builder' ).length ) {
			return;
		}
		S.i18n = $.extend( {}, d.i18n || {}, data.i18n || {} );
		S.productId = parseInt( d.product_id, 10 ) || 0;
		if ( ! S.productId ) {
			var m = ( $( 'body' ).attr( 'class' ) || '' ).match( /postid-(\d+)/ );
			S.productId = m ? parseInt( m[ 1 ], 10 ) : 0;
		}
		restoreDesigns();
		relabelButtons();
		bindIntercepts();
		syncSaveButtonState();
		$( document.body ).on(
			'found_variation',
			'form.variations_form',
			function () {
				pruneInvalidDesigns();
				syncSaveButtonState();
			}
		);
		$( document.body ).on(
			'reset_data',
			'form.variations_form',
			function () {
				pruneInvalidDesigns();
				syncSaveButtonState();
			}
		);
		$( document.body ).on(
			'woocommerce_variation_has_changed',
			'form.variations_form',
			function () {
				syncSaveButtonState();
			}
		);
		$( document.body ).on(
			'change',
			'form.variations_form [name^="attribute_"]',
			function () {
				window.setTimeout( syncSaveButtonState, 30 );
			}
		);
		setTimeout( relabelButtons, 400 );
		setTimeout( function () {
			relabelButtons();
			syncSaveButtonState();
		}, 1200 );
	}

	window.cpbpwcDesignSession = {
		open: openSession,
		addCurrent: function ( cb ) { captureAndAdd( cb ); },
		relabel: relabelButtons,
		prune: pruneInvalidDesigns,
		list: function () { return S.designs.slice(); },
	};

	window.cpbpwcSyncSaveButtonState = syncSaveButtonState;

	$( function () {
		var tries = 0;
		function boot() {
			if ( $( '.amm_canvas' ).length || $( '#product-designer' ).length || $( '.cpbpwc-advance-builder' ).length ) {
				init();
				return;
			}
			if ( tries++ < 20 ) {
				setTimeout( boot, 250 );
			}
		}
		boot();
	} );
} )( jQuery );
