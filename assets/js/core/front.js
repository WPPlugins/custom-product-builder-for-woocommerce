/**
 * Simple builder storefront: init, pricing, cart, toolbar, and canvas helpers.
 *
 * @package CustomProductBuilderProWC
 */
jQuery( document ).ready( function ( $ ) {
	/**
	 * Initialize the builder
	 */
	if (
		( $( '#product-designer' ).length > 0 ||
			$( '.cpbpwc-design-preview-mode' ).length > 0 ) &&
		typeof cpbpwc !== 'undefined'
	) {
		var $designer = $( '#product-designer' );
		var initialized = false;
		var cpbpwcSimpleLastMobileLayout = null;

		/**
		 * Match advance builder: toggle mobile layout class at 900px
		 * and refresh canvas so the product fills the new stage.
		 */
		function cpbpwcSimpleSyncMobileLayout() {
			var isMobile = false;
			try {
				isMobile = window.matchMedia( '(max-width: 900px)' ).matches;
			} catch ( err ) {
				isMobile = window.innerWidth <= 900;
			}

			var layoutChanged = cpbpwcSimpleLastMobileLayout !== isMobile;
			cpbpwcSimpleLastMobileLayout = isMobile;

			$( 'html' ).toggleClass( 'cpbpwc-mobile-layout', isMobile );
			$( 'body' ).toggleClass( 'cpbpwc-mobile-layout', isMobile );
			$( 'body' ).toggleClass(
				'cpbpwc-simple-builder-page',
				$( '.cpbpwc-main-designer-container' ).length > 0 ||
					$designer.length > 0
			);

			if ( ! layoutChanged ) {
				return;
			}

			window.setTimeout( function () {
				if ( typeof window.cpbpwcRefreshCanvasLayout === 'function' ) {
					window.cpbpwcRefreshCanvasLayout(
						$( '.wrapper-memes-main' ).hasClass( 'is-fullscreen' )
					);
				}
				$( window ).trigger( 'resize' );
			}, 50 );
		}

		cpbpwcSimpleSyncMobileLayout();
		$( window ).on(
			'resize.cpbpwcSimpleMobile orientationchange.cpbpwcSimpleMobile',
			cpbpwcSimpleSyncMobileLayout
		);

		function cpbpwcSelectedTemplateHasMultiView() {
			var $sel = $(
				'#product-designer .wrapper_select_image_amm.SI_amm_selected'
			).first();
			if ( ! $sel.length ) {
				return false;
			}

			var enc = $sel.attr( 'data-cpb-views' );
			if ( ! enc ) {
				return false;
			}
			try {
				var v = JSON.parse( decodeURIComponent( enc ) );
				return v && v.length > 1;
			} catch ( err ) {
				return false;
			}
		}

		function cpbpwcGetActiveViewPrice( $wrap ) {
			var $img = $wrap.find( 'img' );
			var basePrice = parseFloat( $wrap.attr( 'data-canvas-price' ) );
			if ( isNaN( basePrice ) ) {
				basePrice = parseFloat( $img.data( 'price' ) );
			}
			if ( isNaN( basePrice ) ) {
				basePrice = 0;
			}

			var enc = $wrap.attr( 'data-cpb-views' );
			if ( ! enc ) {
				return basePrice;
			}
			try {
				var views = JSON.parse( decodeURIComponent( enc ) );
				var active =
					$wrap.attr( 'data-active-view' ) ||
					( views[ 0 ] && views[ 0 ].key ) ||
					'v0';
				for ( var i = 0; i < views.length; i++ ) {
					if ( views[ i ].key === active ) {
						if (
							typeof views[ i ].price !== 'undefined' &&
							views[ i ].price !== null &&
							views[ i ].price !== ''
						) {
							var vp = parseFloat( views[ i ].price );
							return isNaN( vp ) ? basePrice : vp;
						}
						break;
					}
				}
			} catch ( err ) {}
			return basePrice;
		}

		function cpbpwcGetViewPriceForSide( $wrap, sideKey ) {
			var $img = $wrap.find( 'img' );
			var basePrice = parseFloat( $wrap.attr( 'data-canvas-price' ) );
			if ( isNaN( basePrice ) ) {
				basePrice = parseFloat( $img.data( 'price' ) );
			}
			if ( isNaN( basePrice ) ) {
				basePrice = 0;
			}

			var enc = $wrap.attr( 'data-cpb-views' );
			if ( ! enc ) {
				return basePrice;
			}
			try {
				var views = JSON.parse( decodeURIComponent( enc ) );
				for ( var i = 0; i < views.length; i++ ) {
					if ( views[ i ].key === sideKey ) {
						if (
							typeof views[ i ].price !== 'undefined' &&
							views[ i ].price !== null &&
							views[ i ].price !== ''
						) {
							var vp = parseFloat( views[ i ].price );
							return isNaN( vp ) ? basePrice : vp;
						}
						return basePrice;
					}
				}
			} catch ( err ) {}
			return basePrice;
		}

		function cpbpwcCanvasHasMultiView( $wrap ) {
			if ( ! $wrap || ! $wrap.length ) {
				return false;
			}

			var enc = $wrap.attr( 'data-cpb-views' );
			if ( enc ) {
				try {
					var views = JSON.parse( decodeURIComponent( enc ) );
					return !! ( views && views.length > 1 );
				} catch ( errEnc ) {}
			}
			return !! $wrap.attr( 'data-back-url' );
		}

		function cpbpwcGetCanvasIndex( $wrap ) {
			return $wrap.index( '.wrapper_select_image_amm' );
		}

		function cpbpwcGetActiveSideKey( $wrap ) {
			if ( $wrap.attr( 'data-cpb-views' ) ) {
				return $wrap.attr( 'data-active-view' ) || 'v0';
			}
			return $wrap.attr( 'data-active-side' ) || 'front';
		}

		function cpbpwcIsCustomBackgroundSrc( src ) {
			return !! (
				src &&
				typeof src === 'string' &&
				src.indexOf( 'data:' ) === 0
			);
		}

		/**
		 * Persist custom background-upload prices on the shirt wrap so they
		 * survive clearBackgroundPricing() when switching left-bar canvases.
		 */
		function cpbpwcGetViewPriceOverrides( $wrap ) {
			if ( ! $wrap || ! $wrap.length ) {
				return {};
			}
			var overrides = $wrap.data( 'cpbViewPriceOverrides' );
			return overrides && typeof overrides === 'object' ? overrides : {};
		}

		function cpbpwcSetViewPriceOverride( $wrap, sideKey, price ) {
			if ( ! $wrap || ! $wrap.length ) {
				return;
			}
			var overrides = cpbpwcGetViewPriceOverrides( $wrap );
			var side = sideKey || cpbpwcGetActiveSideKey( $wrap );
			var num = parseFloat( price );
			if ( isNaN( num ) ) {
				num = 0;
			}
			overrides[ side ] = num;
			if ( ! cpbpwcCanvasHasMultiView( $wrap ) ) {
				overrides._bg = num;
			}
			$wrap.data( 'cpbViewPriceOverrides', overrides );
		}

		function cpbpwcClearAllViewPriceOverrides() {
			jQuery( '#product-designer .wrapper_select_image_amm' ).each(
				function () {
					jQuery( this ).removeData( 'cpbViewPriceOverrides' );
					jQuery( this ).removeData( 'cpbOverlayPricing' );
				}
			);
		}

		/**
		 * Persist clipart addons on the shirt wrap so switching colors
		 * only shows that shirt's overlay price (not the previous one).
		 */
		function cpbpwcSaveOverlayPricingToWrap( $wrap ) {
			if (
				! $wrap ||
				! $wrap.length ||
				typeof cpbpwcPricing === 'undefined'
			) {
				return;
			}
			$wrap.data(
				'cpbOverlayPricing',
				cpbpwcPricing.getOverlayPricingSnapshot()
			);
		}

		function cpbpwcRestoreOverlayPricingFromWrap( $wrap ) {
			if (
				! $wrap ||
				! $wrap.length ||
				typeof cpbpwcPricing === 'undefined'
			) {
				return;
			}
			cpbpwcPricing.applyOverlayPricingSnapshot(
				$wrap.data( 'cpbOverlayPricing' ) || {}
			);
		}

		function cpbpwcSyncOverlayPricingToSelectedWrap() {
			var $selected = jQuery(
				'#product-designer .wrapper_select_image_amm.SI_amm_selected'
			).first();
			cpbpwcSaveOverlayPricingToWrap( $selected );
		}

		function cpbpwcApplyBackgroundPricing(
			$wrap,
			sideKey,
			price,
			isCustomUpload
		) {
			if (
				! $wrap ||
				! $wrap.length ||
				typeof cpbpwcPricing === 'undefined'
			) {
				return;
			}

			var canvasIdx = cpbpwcGetCanvasIndex( $wrap );
			var side = sideKey || cpbpwcGetActiveSideKey( $wrap );
			if ( isCustomUpload ) {
				cpbpwcSetViewPriceOverride( $wrap, side, price );
			}
			if ( cpbpwcCanvasHasMultiView( $wrap ) ) {
				cpbpwcPricing.setMultiViewSidePrice(
					canvasIdx,
					side,
					price,
					!! isCustomUpload
				);
			} else {
				cpbpwcPricing.setSingleCanvasBackgroundPrice(
					isCustomUpload ? 'user_upload_bg' : 'template_' + canvasIdx,
					price
				);
			}
		}

		/**
		 * Apply prices for every canvas view (Front + Back + …).
		 * Custom Add Template uploads stored on the wrap override catalog prices.
		 */
		function cpbpwcApplyAllCanvasViewPricing( $wrap ) {
			if (
				! $wrap ||
				! $wrap.length ||
				typeof cpbpwcPricing === 'undefined'
			) {
				return;
			}

			var overrides = cpbpwcGetViewPriceOverrides( $wrap );
			var enc = $wrap.attr( 'data-cpb-views' );
			if ( enc ) {
				try {
					var views = JSON.parse( decodeURIComponent( enc ) );
					if ( views && views.length > 1 ) {
						var canvasIdx = cpbpwcGetCanvasIndex( $wrap );
						var activeVids = Array.isArray( window.cpbpwcActiveVariationIds ) ? window.cpbpwcActiveVariationIds : [];
						for ( var i = 0; i < views.length; i++ ) {
							var sideKey =
								views[ i ].key || 'v' + String( i );
							var mappedVids = Array.isArray( views[ i ].variations ) ? views[ i ].variations : [];
							if (
								activeVids.length &&
								mappedVids.length &&
								! mappedVids.map( Number ).some( function ( id ) { return activeVids.indexOf( id ) !== -1; } )
							) {
								// View belongs to another variation: not part of this design.
								cpbpwcPricing.setMultiViewSidePrice( canvasIdx, sideKey, 0, false );
								continue;
							}
							var overridePrice = null;
							if (
								Object.prototype.hasOwnProperty.call(
									overrides,
									sideKey
								)
							) {
								overridePrice = parseFloat(
									overrides[ sideKey ]
								);
							}
							if (
								overridePrice !== null &&
								! isNaN( overridePrice )
							) {
								cpbpwcPricing.setMultiViewSidePrice(
									canvasIdx,
									sideKey,
									overridePrice,
									true
								);
							} else {
								cpbpwcPricing.setMultiViewSidePrice(
									canvasIdx,
									sideKey,
									cpbpwcGetViewPriceForSide(
										$wrap,
										sideKey
									),
									false
								);
							}
						}
						return;
					}
				} catch ( errAllViews ) {}
			}

			var side = cpbpwcGetActiveSideKey( $wrap );
			var singleOverride = null;
			if ( Object.prototype.hasOwnProperty.call( overrides, side ) ) {
				singleOverride = parseFloat( overrides[ side ] );
			} else if (
				Object.prototype.hasOwnProperty.call( overrides, '_bg' )
			) {
				singleOverride = parseFloat( overrides._bg );
			}

			if ( singleOverride !== null && ! isNaN( singleOverride ) ) {
				cpbpwcApplyBackgroundPricing(
					$wrap,
					side,
					singleOverride,
					true
				);
				return;
			}

			cpbpwcApplyBackgroundPricing(
				$wrap,
				side,
				cpbpwcGetActiveViewPrice( $wrap ),
				false
			);
		}

		function cpbpwcIsBatchDesignsEnabled() {
			var d = cpbpwc && cpbpwc.data;
			if ( ! d ) {
				return false;
			}
			return (
				d.batch_designs_enabled === 1 ||
				d.batch_designs_enabled === true ||
				d.batch_designs_enabled === '1'
			);
		}

		function cpbpwcGetStorefrontI18n() {
			var o = window.cpbpwc || {};
			return o.i18n || ( o.data && o.data.i18n ) || {};
		}

		function cpbpwcIsDesignPreviewBeforeCartEnabled() {
			var vis = cpbpwc && cpbpwc.button_visibility;
			if ( vis && vis.hide_preview === '1' ) {
				return false;
			}
			var s = ( cpbpwc && cpbpwc.data && cpbpwc.data.settings ) || {};
			return String( s.preview ) === '1';
		}

		function cpbpwcDefaultAddToCartLabel() {
			var i18n = cpbpwcGetStorefrontI18n();
			return i18n.addToCartText || 'Add to cart';
		}

		function cpbpwcBatchViewDesignLabel() {
			var i18n = cpbpwcGetStorefrontI18n();
			return (
				i18n.batchSaveDesign ||
				i18n.batchViewDesign ||
				i18n.batchViewDesigns ||
				'Save my design'
			);
		}

		function cpbpwcDesignPreviewAtcLabel() {
			var i18n = cpbpwcGetStorefrontI18n();
			return i18n.previewText || 'Preview';
		}

		function cpbpwcEnsureAtcOriginalHtml( $btn ) {
			if ( ! $btn || ! $btn.length ) {
				return;
			}
			if ( $btn.data( 'cpbpwc-atc-original-html' ) ) {
				return;
			}
			var html = $.trim( $btn.html() );
			var text = $.trim( $btn.text() );
			var polluted = [
				cpbpwcDesignPreviewAtcLabel(),
				cpbpwcBatchViewDesignLabel(),
				'Preview',
				'individual',
				'Individual',
			];
			if (
				! html ||
				$btn.hasClass( 'cpbpwc-multi-view-atc-is-preview' ) ||
				$btn.hasClass( 'cpbpwc-view-designs-btn' ) ||
				polluted.indexOf( text ) !== -1
			) {
				html = cpbpwcDefaultAddToCartLabel();
			}
			$btn.data( 'cpbpwc-atc-original-html', html );
		}

		function cpbpwcRestoreDefaultAddToCartButton( $btn ) {
			if ( ! $btn || ! $btn.length ) {
				return;
			}
			cpbpwcEnsureAtcOriginalHtml( $btn );
			var orig = $btn.data( 'cpbpwc-atc-original-html' );
			var fallback = cpbpwcDefaultAddToCartLabel();
			var polluted = [
				cpbpwcDesignPreviewAtcLabel(),
				cpbpwcBatchViewDesignLabel(),
				'individual',
				'Individual',
			];
			var origText = orig ? $.trim( $( '<div/>' ).html( orig ).text() ) : '';
			if ( ! orig || polluted.indexOf( origText ) !== -1 ) {
				orig = fallback;
			}
			$btn
				.removeClass(
					'cpbpwc-multi-view-atc-is-preview cpbpwc-view-designs-btn'
				)
				.html( orig );
		}

		function cpbpwcIsSimpleStaticPreviewMode() {
			var $pv = $(
				'.cpbpwc-main-designer-container .cpbpwc-design-preview-mode'
			).first();
			return $pv.length > 0 && $pv.is( ':visible' );
		}

		function cpbpwcGetCanvasDataUrlSafe( $canvas ) {
			if (
				! $canvas ||
				! $canvas.length ||
				! $canvas[ 0 ] ||
				typeof $canvas[ 0 ].toDataURL !== 'function'
			) {
				return null;
			}
			try {
				return $canvas[ 0 ].toDataURL( 'image/png' );
			} catch ( err ) {
				if (
					window.console &&
					typeof window.console.warn === 'function'
				) {
					window.console.warn(
						'[cpbpwc] Canvas export blocked (possibly Jetpack CDN/CORS):',
						err
					);
				}
				return null;
			}
		}

		function cpbpwcSetIconButtonTooltip( $btn, label ) {
			if ( ! $btn || ! $btn.length || ! label ) {
				return;
			}
			$btn.attr( {
				'data-cpb-tooltip': label,
				'aria-label': label,
			} );
			$btn.removeAttr( 'title' );
		}

		window.cpbpwcSetIconButtonTooltip = cpbpwcSetIconButtonTooltip;

		function cpbpwcApplySimpleBuilderIconTooltips() {
			var i18n =
				typeof cpbpwc !== 'undefined' && cpbpwc.i18n ? cpbpwc.i18n : {};
			var buttons = [
				[
					'#amm-merge-image-trigger',
					i18n.mergeImageText || 'Merge Image',
				],
				[ '#amm-brushes', i18n.drawText || 'Draw' ],
				[
					'#amm-upload-image-meme-responsive',
					i18n.addTemplateText || 'Add Template',
				],
				[ '#amm-preview-responsive', i18n.previewText || 'Preview' ],
				[
					'.wrapper-memes-preview-operations .add_textbox',
					i18n.addTextBoxText || 'Add TextBox',
				],
				[
					'#amm-download-image-responsive',
					i18n.imageGeneratorText || 'Download Image',
				],
				[ '#amm-reset-responsive', i18n.resetText || 'Reset' ],
				[
					'#amm-ai-creative-responsive',
					i18n.aiCreativeText || 'AI Creative',
				],
				[ '#amm-clear-brush', i18n.clearBrushText || 'Clear' ],
				[
					'#amm-stop-brushing',
					i18n.stopBrushingText || 'Stop Brushing',
				],
				[ '#cpbpwc-back-btn', 'Back' ],
			];

			buttons.forEach( function ( pair ) {
				var $btn = $( pair[ 0 ] ).first();
				if ( $btn.length ) {
					cpbpwcSetIconButtonTooltip( $btn, pair[ 1 ] );
				}
			} );
		}

		function cpbpwcEstimateDataUrlBytes( dataUrl ) {
			if ( typeof dataUrl !== 'string' ) {
				return 0;
			}

			var commaIndex = dataUrl.indexOf( ',' );
			if ( commaIndex < 0 ) {
				return dataUrl.length;
			}

			var base64 = dataUrl.slice( commaIndex + 1 );
			var padding = 0;
			if ( base64.slice( -2 ) === '==' ) {
				padding = 2;
			} else if ( base64.slice( -1 ) === '=' ) {
				padding = 1;
			}
			return Math.max(
				0,
				Math.floor( ( base64.length * 3 ) / 4 ) - padding
			);
		}

		function cpbpwcPrepareDesignDataUrl( dataUrl, done ) {
			if ( typeof done !== 'function' ) {
				return;
			}
			if (
				typeof dataUrl !== 'string' ||
				dataUrl.indexOf( 'data:image/' ) !== 0
			) {
				done( dataUrl );
				return;
			}

			var maxBytes = parseInt(
				( cpbpwc && cpbpwc.data && cpbpwc.data.max_design_payload ) ||
					cpbpwc.max_design_payload ||
					'900000',
				10
			);
			if ( isNaN( maxBytes ) || maxBytes <= 0 ) {
				maxBytes = 900000;
			}

			if ( cpbpwcEstimateDataUrlBytes( dataUrl ) <= maxBytes ) {
				done( dataUrl );
				return;
			}

			var img = new window.Image();

			img.onload = function () {
				var scales = [ 1, 0.9, 0.8, 0.7, 0.6, 0.5 ];
				var qualities = [ 0.82, 0.74, 0.66, 0.58, 0.5, 0.42 ];
				var best = dataUrl;
				var canvas = document.createElement( 'canvas' );
				var ctx = canvas.getContext( '2d' );

				if ( ! ctx || ! img.width || ! img.height ) {
					done( dataUrl );
					return;
				}

				for ( var s = 0; s < scales.length; s++ ) {
					var scale = scales[ s ];
					canvas.width = Math.max(
						1,
						Math.floor( img.width * scale )
					);
					canvas.height = Math.max(
						1,
						Math.floor( img.height * scale )
					);
					ctx.clearRect( 0, 0, canvas.width, canvas.height );
					ctx.drawImage( img, 0, 0, canvas.width, canvas.height );

					for ( var q = 0; q < qualities.length; q++ ) {
						var candidate = canvas.toDataURL(
							'image/jpeg',
							qualities[ q ]
						);
						if (
							cpbpwcEstimateDataUrlBytes( candidate ) <
							cpbpwcEstimateDataUrlBytes( best )
						) {
							best = candidate;
						}
						if (
							cpbpwcEstimateDataUrlBytes( candidate ) <= maxBytes
						) {
							done( candidate );
							return;
						}
					}
				}

				done( best );
			};

			img.onerror = function () {
				done( dataUrl );
			};

			img.src = dataUrl;
		}

		function cpbpwcHandleCanvasExportFailure() {
			var msg =
				cpbpwc.i18n && cpbpwc.i18n.canvasExportBlockedText
					? cpbpwc.i18n.canvasExportBlockedText
					: 'Could not export design image. Please disable Jetpack Site Accelerator for this product page and try again.';
			window.alert( msg );
		}

		function cpbpwcSyncSimpleAtcButton() {
			var $btn = $( '.single_add_to_cart_button' ).first();
			if ( ! $btn.length || ! $designer.hasClass( 'amm_loaded' ) ) {
				return;
			}
			cpbpwcEnsureAtcOriginalHtml( $btn );

			if ( cpbpwcIsSimpleStaticPreviewMode() ) {
				cpbpwcRestoreDefaultAddToCartButton( $btn );
				return;
			}

			/* Multiple canvas sides → product-page button becomes Preview (gallery + ATC). */
			if ( cpbpwcSelectedTemplateHasMultiView() ) {
				$btn
					.removeClass( 'cpbpwc-view-designs-btn' )
					.addClass( 'cpbpwc-multi-view-atc-is-preview' );
				$btn.html( cpbpwcDesignPreviewAtcLabel() );
				return;
			}

			if ( cpbpwcIsBatchDesignsEnabled() ) {
				$btn
					.removeClass( 'cpbpwc-view-designs-btn' )
					.addClass( 'cpbpwc-multi-view-atc-is-preview' );
				$btn.html( cpbpwcBatchViewDesignLabel() );
				return;
			}

			if ( cpbpwcIsDesignPreviewBeforeCartEnabled() ) {
				$btn
					.removeClass( 'cpbpwc-view-designs-btn' )
					.addClass( 'cpbpwc-multi-view-atc-is-preview' );
				$btn.html( cpbpwcDesignPreviewAtcLabel() );
				return;
			}

			cpbpwcRestoreDefaultAddToCartButton( $btn );
		}

		window.cpbpwcSyncSimpleAtcButton = cpbpwcSyncSimpleAtcButton;

		$( '<style>.form-generat-meme { display: none; }</style>' ).appendTo(
			'head'
		);

		/* Mode/chrome CSS lives in front-style.css — only button visibility is dynamic */
		var customCSS = '';

		if ( typeof cpbpwc.button_visibility !== 'undefined' ) {
			var visibility = cpbpwc.button_visibility;

			if ( visibility.hide_merge_image === '1' ) {
				customCSS +=
					'#amm-merge-image-trigger, .amm-merge-image-trigger { display: none; }';
			}

			if ( visibility.hide_draw === '1' ) {
				customCSS += '#amm-brushes, .amm-brushes { display: none; }';
			}

			if ( visibility.hide_preview === '1' ) {
				customCSS +=
					'#amm-preview-responsive, .amm-preview-responsive { display: none; }';
			}

			if ( visibility.hide_add_template === '1' ) {
				customCSS +=
					'#amm-upload-image-meme-responsive, .amm-upload-image-meme-responsive { display: none; }';
			}

			if ( visibility.hide_add_textbox === '1' ) {
				customCSS += '.add_textbox, #add_textbox { display: none; }';
			}

			if ( visibility.hide_download === '1' ) {
				customCSS +=
					'#amm-download-image-responsive, .amm-download-image-responsive { display: none; }';
			}

			if ( visibility.hide_reset === '1' ) {
				customCSS +=
					'#amm-reset-responsive, .amm-reset-responsive { display: none; }';
			}
		}

		if ( customCSS ) {
			$( '<style>' + customCSS + '</style>' ).appendTo( 'head' );
		}

		/**
		 * Returns the currency symbol string.
		 */
		function cpbpwcGetCurrencySymbol() {
			var $sym = jQuery( '.woocommerce-Price-currencySymbol' ).first();
			if ( $sym.length ) {
				var html = $sym.html();
				if ( html ) return html;
			}

			var raw = cpbpwcGetPriceElement().text().trim();
			if ( raw ) {
				var sym = raw.replace( /[\d.,\s]+/g, '' ).trim();
				if ( sym ) return sym;
			}
			return '';
		}

		/**
		 * Parse a numeric price from displayed price text.
		 */
		function cpbpwcParsePriceText( priceText ) {
			if ( ! priceText ) {
				return 0;
			}

			var sym = cpbpwcGetCurrencySymbol();
			var normalized = priceText
				.replace( sym, '' )
				.replace( /[^0-9.]/g, '' )
				.trim();
			var parsed = parseFloat( normalized );
			return isNaN( parsed ) ? 0 : parsed;
		}

		/**
		 * Returns the customer-facing price element (sale price when on sale).
		 */
		function cpbpwcGetPriceElement() {
			var saleSelectors = [
				'.entry-summary .price ins .woocommerce-Price-amount bdi',
				'.product .price ins .woocommerce-Price-amount bdi',
				'.wp-block-woocommerce-product-price ins .woocommerce-Price-amount bdi',
				'.wc-block-components-product-price ins .woocommerce-Price-amount bdi',
				'.wc-block-components-product-price__value',
			];
			var i;
			for ( i = 0; i < saleSelectors.length; i++ ) {
				var $saleEl = jQuery( saleSelectors[ i ] ).first();
				if ( $saleEl.length ) {
					return $saleEl;
				}
			}

			var regularSelectors = [
				'.entry-summary .price .woocommerce-Price-amount bdi',
				'.wp-block-woocommerce-product-price .woocommerce-Price-amount bdi',
				'.wc-block-components-product-price .woocommerce-Price-amount bdi',
				'.product .price .woocommerce-Price-amount bdi',
				'.woocommerce-Price-amount bdi',
			];
			for ( i = 0; i < regularSelectors.length; i++ ) {
				var $el = jQuery( regularSelectors[ i ] ).first();
				if ( $el.length && ! $el.closest( 'del' ).length ) {
					return $el;
				}
			}
			return jQuery();
		}

		/**
		 * When a customized design is already in cart, show base + saved addon immediately.
		 */
		function cpbpwcApplySavedCartPriceToDisplay() {
			if ( typeof cpbpwc === 'undefined' || ! cpbpwc.data ) {
				return false;
			}

			var addon = parseFloat( cpbpwc.data.existing_addon );
			if ( isNaN( addon ) || addon <= 0 ) {
				return false;
			}

			var base = parseFloat( cpbpwc.data.base_price );
			if ( isNaN( base ) ) {
				base = 0;
			}

			var unit = parseFloat( cpbpwc.data.unit_price );
			if ( isNaN( unit ) || unit <= 0 ) {
				unit = base + addon;
			}

			var currencySymbol = cpbpwcGetCurrencySymbol();
			var $priceEl = cpbpwcGetPriceElement();
			if ( ! $priceEl.length ) {
				return false;
			}

			$priceEl.text( currencySymbol + ' ' + unit.toFixed( 2 ) );
			return true;
		}

		// Apply as soon as possible (before canvas init), then retry briefly for late-rendered price blocks.
		cpbpwcApplySavedCartPriceToDisplay();
		var savedPriceTries = 0;
		var savedPriceTimer = window.setInterval( function () {
			savedPriceTries++;
			if ( cpbpwcApplySavedCartPriceToDisplay() || savedPriceTries > 10 ) {
				window.clearInterval( savedPriceTimer );
			}
		}, 200 );

		/**
		 * Whether the builder has at least one usable image URL (canvas or elements).
		 */
		function cpbwcHasValidAssetUrls( items ) {
			if ( ! items || ! items.length ) {
				return false;
			}

			var i;
			for ( i = 0; i < items.length; i++ ) {
				if ( items[ i ] && items[ i ].url ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Show a clear message when no canvas templates are configured (avoids a blank black canvas).
		 */
		function showEmptyDesignState() {
			if ( initialized ) {
				return;
			}
			initialized = true;

			var msg =
				typeof cpbpwc.i18n !== 'undefined' &&
				cpbpwc.i18n.empty_design_assets
					? cpbpwc.i18n.empty_design_assets
					: 'No design assets configured. Please add canvas images or elements in the builder settings.';
			$designer
				.empty()
				.addClass( 'cpbwc-empty-designer' )
				.append(
					$( '<div class="cpbwc-empty-designer-inner" />' ).append(
						$( '<p class="cpbwc-empty-designer-text" />' ).text(
							msg
						)
					)
				);
		}

		// Initialize pricing tracker for Simple Builder
		var cpbpwcPricing = {
			basePrice: 0,
			baseAddon: 0,
			currencySymbol: '',
			selectedAssets: {},
			overlayCounter: 0,
			_pendingRemoval: 0,

			init: function () {
				this.currencySymbol = cpbpwcGetCurrencySymbol();

				var phpBase =
					cpbpwc.data && cpbpwc.data.base_price !== undefined
						? parseFloat( cpbpwc.data.base_price )
						: NaN;
				if ( ! isNaN( phpBase ) && phpBase > 0 ) {
					this.basePrice = phpBase;
				} else {
					var priceText = cpbpwcGetPriceElement().text();
					if ( priceText ) {
						this.basePrice = cpbpwcParsePriceText( priceText );
					}
				}

				var existingAddon =
					cpbpwc.data && cpbpwc.data.existing_addon !== undefined
						? parseFloat( cpbpwc.data.existing_addon ) || 0
						: 0;
				var firstTplPrice =
					cpbpwc.images && cpbpwc.images.length > 0
						? parseFloat( cpbpwc.images[ 0 ].price ) || 0
						: 0;
				this.baseAddon = Math.max( 0, existingAddon - firstTplPrice );
			},

			addAsset: function ( assetId, price ) {
				this.selectedAssets[ assetId ] = parseFloat( price ) || 0;
				this.updatePrice();
			},

			removeAsset: function ( assetId ) {
				delete this.selectedAssets[ assetId ];
				this.updatePrice();
			},

			_isBackgroundAssetKey: function ( key ) {
				return (
					key.indexOf( 'template_' ) === 0 ||
					key === 'user_upload_bg' ||
					key.indexOf( 'view_upload_' ) === 0 ||
					( key.indexOf( 'view_' ) === 0 &&
						key.indexOf( 'view_upload_' ) !== 0 )
				);
			},

			_isOverlayAssetKey: function ( key ) {
				return (
					key.indexOf( 'merge_overlay_' ) === 0 ||
					key.indexOf( 'user_upload_clipart_' ) === 0
				);
			},

			clearBackgroundPricing: function () {
				var keys = Object.keys( this.selectedAssets );
				for ( var i = 0; i < keys.length; i++ ) {
					if ( this._isBackgroundAssetKey( keys[ i ] ) ) {
						delete this.selectedAssets[ keys[ i ] ];
					}
				}
				this.updatePrice();
			},

			/**
			 * Clipart/overlay addons belong to the active shirt only.
			 */
			clearOverlayPricing: function () {
				var keys = Object.keys( this.selectedAssets );
				for ( var i = 0; i < keys.length; i++ ) {
					if ( this._isOverlayAssetKey( keys[ i ] ) ) {
						delete this.selectedAssets[ keys[ i ] ];
					}
				}
				this.updatePrice();
			},

			getOverlayPricingSnapshot: function () {
				var out = {};
				var keys = Object.keys( this.selectedAssets );
				for ( var i = 0; i < keys.length; i++ ) {
					var key = keys[ i ];
					if ( this._isOverlayAssetKey( key ) ) {
						out[ key ] = this.selectedAssets[ key ];
					}
				}
				return out;
			},

			applyOverlayPricingSnapshot: function ( snap ) {
				if ( ! snap || typeof snap !== 'object' ) {
					return;
				}
				var keys = Object.keys( snap );
				for ( var i = 0; i < keys.length; i++ ) {
					this.selectedAssets[ keys[ i ] ] =
						parseFloat( snap[ keys[ i ] ] ) || 0;
				}
				this.updatePrice();
			},

			/**
			 * Single-view canvas: replace background addon (switching canvas color/template).
			 */
			setSingleCanvasBackgroundPrice: function ( assetId, price ) {
				this.clearBackgroundPricing();
				this.selectedAssets[ assetId ] = parseFloat( price ) || 0;
				this.updatePrice();
			},

			/**
			 * Multi-view: set price for one side only; other sides keep their addons.
			 */
			setMultiViewSidePrice: function (
				canvasIdx,
				sideKey,
				price,
				isCustomUpload
			) {
				var stdKey = 'view_' + canvasIdx + '_' + sideKey;
				var uploadKey = 'view_upload_' + canvasIdx + '_' + sideKey;
				delete this.selectedAssets[ stdKey ];
				delete this.selectedAssets[ uploadKey ];

				var key = isCustomUpload ? uploadKey : stdKey;
				this.selectedAssets[ key ] = parseFloat( price ) || 0;
				this.updatePrice();
			},

			/** @deprecated Use setSingleCanvasBackgroundPrice */
			setTemplatePrice: function ( assetId, price ) {
				this.setSingleCanvasBackgroundPrice( assetId, price );
			},

			reset: function () {
				this.selectedAssets = {};
				this.overlayCounter = 0;
				this.updatePrice();
			},

			removeOverlayByPrice: function ( price ) {
				var keys = Object.keys( this.selectedAssets );
				var found = false;
				for ( var i = keys.length - 1; i >= 0; i-- ) {
					if ( this.selectedAssets[ keys[ i ] ] === price ) {
						delete this.selectedAssets[ keys[ i ] ];
						found = true;
						break;
					}
				}
				if ( ! found ) {
					this.baseAddon = Math.max( 0, this.baseAddon - price );
				}
				this.updatePrice();
			},

			updatePrice: function () {
				var totalAddon = this.baseAddon;
				for ( var id in this.selectedAssets ) {
					if (
						Object.prototype.hasOwnProperty.call(
							this.selectedAssets,
							id
						)
					) {
						totalAddon +=
							parseFloat( this.selectedAssets[ id ] ) || 0;
					}
				}

				var finalPrice = this.basePrice + totalAddon;

				// Update display — works for both classic and block themes.
				var currencySymbol =
					this.currencySymbol || cpbpwcGetCurrencySymbol();
				cpbpwcGetPriceElement().text(
					currencySymbol + ' ' + finalPrice.toFixed( 2 )
				);

				var $input = jQuery(
					'input[type="hidden"][name="cpbpwc_pricing"]'
				);
				if ( $input.length === 0 ) {
					$input = jQuery( '<input>', {
						type: 'hidden',
						name: 'cpbpwc_pricing',
						value: totalAddon,
						class: 'cpbpwc-pricing',
					} );
					jQuery( 'body' ).append( $input );
				} else {
					$input.val( totalAddon );
				}
				$input.removeAttr( 'data-last-variation-price' );
			},
		};

		/**
		 * Total unit price for server (Woo base + builder add-ons)
		 */
		function cpbpwcCollectPricingLines() {
			var lines = [];
			jQuery( '.imageBoxDR' ).each( function () {
				var type = jQuery( this ).attr( 'data-cpbpwc-line-type' ) || 'clipart';
				var src = jQuery( this ).attr( 'data-cpbpwc-line-src' ) || '';
				if ( type === 'user_clipart' || type === 'ai' || type === 'user_bg' ) {
					lines.push( { type: type } );
				} else if ( src ) {
					lines.push( { type: 'clipart', src: src } );
				}
			} );
			jQuery( '.wrapper_select_image_amm.SI_amm_selected' ).each( function () {
				var $wrap = jQuery( this );
				if ( $wrap.attr( 'data-cpbpwc-user-bg' ) === '1' ) {
					lines.push( { type: 'user_bg' } );
				}
				var enc = $wrap.attr( 'data-cpb-views' );
				if ( ! enc ) {
					return;
				}
				try {
					var views = JSON.parse( decodeURIComponent( enc ) );
					var active =
						$wrap.attr( 'data-active-view' ) ||
						( views[ 0 ] && views[ 0 ].key ) ||
						'v0';
					views.forEach( function ( view ) {
						if ( ! view || String( view.key ) !== String( active ) ) {
							return;
						}
						var id = parseInt( view.id, 10 );
						if ( id > 0 && parseFloat( view.price ) > 0 ) {
							lines.push( { type: 'view', id: id } );
						}
					} );
				} catch ( err ) {}
			} );
			return lines;
		}

		window.cpbpwcCollectPricingLines = cpbpwcCollectPricingLines;

		function cpbpwcTotalPriceForServer() {
			var addon = 0;
			if ( typeof cpbpwcPricing !== 'undefined' && cpbpwcPricing ) {
				addon = cpbpwcPricing.baseAddon || 0;

				var assets = cpbpwcPricing.selectedAssets || {};
				for ( var k in assets ) {
					if ( Object.prototype.hasOwnProperty.call( assets, k ) ) {
						addon += parseFloat( assets[ k ] ) || 0;
					}
				}
			}
			if ( addon === 0 ) {
				var $h = jQuery(
					'input[type="hidden"][name="cpbpwc_pricing"]'
				).first();
				if ( $h.length ) {
					var hv = parseFloat( $h.val() );
					if ( ! isNaN( hv ) && hv > 0 ) {
						addon = hv;
					}
				}
			}

			var base = 0;
			if (
				typeof cpbpwcPricing !== 'undefined' &&
				cpbpwcPricing &&
				! isNaN( cpbpwcPricing.basePrice )
			) {
				base = parseFloat( cpbpwcPricing.basePrice ) || 0;
			}
			if (
				! base &&
				cpbpwc.data &&
				cpbpwc.data.base_price !== undefined
			) {
				base = parseFloat( cpbpwc.data.base_price ) || 0;
			}
			return base + addon;
		}

		window.cpbpwcPrepareDesignDataUrl = cpbpwcPrepareDesignDataUrl;
		window.cpbpwcTotalPriceForServer = cpbpwcTotalPriceForServer;

		function cpbpwcGetMappedVariationIds( $wrap ) {
			var ids = [];
			var enc = $wrap.attr( 'data-cpb-views' );
			if ( ! enc ) {
				return ids;
			}
			try {
				var views = JSON.parse( decodeURIComponent( enc ) );
				if ( ! views || ! views.length ) {
					return ids;
				}
				views.forEach( function ( v ) {
					if ( ! v || ! v.variations || ! v.variations.length ) {
						return;
					}
					v.variations.forEach( function ( vid ) {
						vid = parseInt( vid, 10 );
						if ( vid > 0 && ids.indexOf( vid ) === -1 ) {
							ids.push( vid );
						}
					} );
				} );
			} catch ( e ) {}
			return ids;
		}

		function cpbpwcSelectCanvasForVariation( variationId ) {
			variationId = parseInt( variationId, 10 );
			if ( ! variationId ) {
				return;
			}
			var $match = $();
			jQuery( '#product-designer .wrapper_select_image_amm, .cpbpwc-advance-builder .wrapper_select_image_amm' ).each(
				function () {
					var ids = cpbpwcGetMappedVariationIds( jQuery( this ) );
					if ( ids.indexOf( variationId ) !== -1 ) {
						$match = jQuery( this );
						return false;
					}
				}
			);
			if ( $match.length && ! $match.hasClass( 'SI_amm_selected' ) ) {
				$match.trigger( 'click' );
			}
		}

		window.cpbpwcSelectCanvasForVariation = cpbpwcSelectCanvasForVariation;

		function cpbpwcEnsureFirstCanvasLoaded() {
			var $root = jQuery( '#product-designer' );
			if ( ! $root.length ) {
				return;
			}
			var $sel = $root.find( '.wrapper_select_image_amm.SI_amm_selected' );
			if ( $sel.length ) {
				return;
			}
			var $first = $root.find( '.wrapper_select_image_amm' ).first();
			if ( $first.length ) {
				$first.trigger( 'click' );
			}
			if (
				typeof window.cpbpwcApplyVariationViewFilter === 'function'
			) {
				window.cpbpwcApplyVariationViewFilter();
			}
		}

		$( document.body ).on(
			'found_variation',
			'form.variations_form',
			function ( event, variation ) {
				if ( ! variation ) {
					return;
				}

				if ( typeof cpbpwcPricing !== 'undefined' ) {
					var p = parseFloat( variation.display_price );
					if ( ! isNaN( p ) && p >= 0 ) {
						cpbpwcPricing.basePrice = p;
						cpbpwcPricing.updatePrice();
					}
				}

				if ( variation.variation_id ) {
					cpbpwcSelectCanvasForVariation( variation.variation_id );
					var $atc = $( '.single_add_to_cart_button' ).first();
					if ( $atc.length && variation.is_in_stock !== false && variation.is_purchasable !== false ) {
						$atc.prop( 'disabled', false )
							.attr( 'aria-disabled', 'false' )
							.removeClass( 'disabled wc-variation-selection-needed' );
					}
					if (
						typeof window.cpbpwcApplyVariationViewFilter ===
						'function'
					) {
						window.cpbpwcApplyVariationViewFilter();
					}
					if (
						window.cpbpwcDesignSession &&
						typeof window.cpbpwcDesignSession.prune === 'function'
					) {
						window.cpbpwcDesignSession.prune();
					}
				}
			}
		);

		$( document.body ).on(
			'reset_data',
			'form.variations_form',
			function () {
				if ( typeof cpbpwcPricing !== 'undefined' ) {
					var phpBase =
						cpbpwc.data && cpbpwc.data.base_price !== undefined
							? parseFloat( cpbpwc.data.base_price )
							: NaN;
					if ( ! isNaN( phpBase ) && phpBase > 0 ) {
						cpbpwcPricing.basePrice = phpBase;
					} else {
						var priceText = cpbpwcGetPriceElement().text();
						if ( priceText ) {
							cpbpwcPricing.basePrice =
								cpbpwcParsePriceText( priceText );
						}
					}
					cpbpwcPricing.updatePrice();
				}

				if (
					typeof window.cpbpwcApplyVariationViewFilter === 'function'
				) {
					window.cpbpwcApplyVariationViewFilter( 0 );
				}
			}
		);

		$( document.body ).on(
			'woocommerce_variation_has_changed',
			'form.variations_form',
			function () {
				if (
					typeof window.cpbpwcApplyVariationViewFilter === 'function'
				) {
					window.cpbpwcApplyVariationViewFilter();
				}
			}
		);

		$( document.body ).on(
			'change',
			'form.variations_form [name^="attribute_"]',
			function () {
				window.setTimeout( function () {
					if (
						typeof window.cpbpwcApplyVariationViewFilter ===
						'function'
					) {
						window.cpbpwcApplyVariationViewFilter();
					}
					if (
						typeof window.cpbpwcSyncSaveButtonState === 'function'
					) {
						window.cpbpwcSyncSaveButtonState();
					}
				}, 30 );
			}
		);

		/**
		 * Initialize the builder
		 */
		function initializeBuilder() {
			if ( initialized ) return;

			if (
				! cpbwcHasValidAssetUrls(
					typeof cpbpwc.images !== 'undefined' ? cpbpwc.images : []
				)
			) {
				showEmptyDesignState();
				return;
			}

			var fontFamilies = [ 'Impact' ];
			if (
				typeof cpbpwc.textbox_settings !== 'undefined' &&
				cpbpwc.textbox_settings.font_family
			) {
				var backendFonts = cpbpwc.textbox_settings.font_family;
				if ( Array.isArray( backendFonts ) ) {
					fontFamilies = backendFonts;
				} else if ( typeof backendFonts === 'string' ) {
					fontFamilies = [ backendFonts ];
				}
			}

			// Uploaded fonts are served by the store (@font-face), not Google.
			var uploadedFonts = (
				( cpbpwc.textbox_settings &&
					cpbpwc.textbox_settings.custom_fonts ) ||
				[]
			).map( function ( f ) {
				return String( f ).toLowerCase();
			} );

			fontFamilies.forEach( function ( font ) {
				if (
					font &&
					font.toLowerCase() !== 'impact' &&
					uploadedFonts.indexOf( String( font ).toLowerCase() ) === -1 &&
					! document.querySelector(
						'link[href*="' + font.replace( / /g, '+' ) + '"]'
					)
				) {
					var link = document.createElement( 'link' );
					link.href =
						'https://fonts.googleapis.com/css2?family=' +
						font.replace( / /g, '+' ) +
						':wght@400;700&display=swap';
					link.rel = 'stylesheet';
					document.head.appendChild( link );
				}
			} );

			var canvasToolbarI18n = {};
			if ( cpbpwc.i18n ) {
				if ( cpbpwc.i18n.canvasZoomInText ) {
					canvasToolbarI18n.canvasZoomInText =
						cpbpwc.i18n.canvasZoomInText;
				}
				if ( cpbpwc.i18n.canvasZoomOutText ) {
					canvasToolbarI18n.canvasZoomOutText =
						cpbpwc.i18n.canvasZoomOutText;
				}
				if ( cpbpwc.i18n.canvasSwitchViewText ) {
					canvasToolbarI18n.canvasSwitchViewText =
						cpbpwc.i18n.canvasSwitchViewText;
				}
				if ( cpbpwc.i18n.canvasUndoLabel ) {
					canvasToolbarI18n.canvasUndoLabel =
						cpbpwc.i18n.canvasUndoLabel;
				}
				if ( cpbpwc.i18n.canvasRedoLabel ) {
					canvasToolbarI18n.canvasRedoLabel =
						cpbpwc.i18n.canvasRedoLabel;
				}
				if ( cpbpwc.i18n.canvasViewSelectLabel ) {
					canvasToolbarI18n.canvasViewSelectLabel =
						cpbpwc.i18n.canvasViewSelectLabel;
				}
				if ( cpbpwc.i18n.clipartImageLimitText ) {
					canvasToolbarI18n.clipartImageLimitText =
						cpbpwc.i18n.clipartImageLimitText;
				}
				if ( cpbpwc.i18n.productFillColorText ) {
					canvasToolbarI18n.productFillColorText =
						cpbpwc.i18n.productFillColorText;
				}
				if ( cpbpwc.i18n.removeBackgroundText ) {
					canvasToolbarI18n.removeBackgroundText =
						cpbpwc.i18n.removeBackgroundText;
				}
				if ( cpbpwc.i18n.removeBackgroundWorkingText ) {
					canvasToolbarI18n.removeBackgroundWorkingText =
						cpbpwc.i18n.removeBackgroundWorkingText;
				}
				if ( cpbpwc.i18n.removeBackgroundFailedText ) {
					canvasToolbarI18n.removeBackgroundFailedText =
						cpbpwc.i18n.removeBackgroundFailedText;
				}
			}

			$designer.imageMaker( {
				templates: cpbpwc.images,
				merge_images: cpbpwc.builders,
				text_boxes_count: 0,
				downloadGeneratedImage: true,
				i18n: canvasToolbarI18n,
				alterFontFamilies: function ( fonts ) {
					fonts.length = 0;

					fontFamilies.forEach( function ( font ) {
						fonts.push( font );
					} );
				},
			} );

			// Initialize pricing tracker
			cpbpwcPricing.init();
			window.cpbpwcPricing = cpbpwcPricing;
			window.cpbpwcApplyBackgroundPricing = cpbpwcApplyBackgroundPricing;
			window.cpbpwcApplyAllCanvasViewPricing =
				cpbpwcApplyAllCanvasViewPricing;

			// Saved cart design: show customized unit price, do not re-price default templates.
			if (
				typeof cpbpwc !== 'undefined' &&
				cpbpwc.data &&
				parseFloat( cpbpwc.data.existing_addon ) > 0
			) {
				var savedAddon =
					parseFloat( cpbpwc.data.existing_addon ) || 0;
				cpbpwcPricing.selectedAssets = {};
				cpbpwcPricing.baseAddon = Math.max( 0, savedAddon );
				cpbpwcPricing.updatePrice();
			} else if ( typeof cpbpwc !== 'undefined' ) {
				// Auto-select first canvas — charge sum of all view prices (Front+Back+…).
				var $firstCanvas = jQuery(
					'#product-designer .wrapper_select_image_amm'
				).first();
				if ( $firstCanvas.length ) {
					cpbpwcApplyAllCanvasViewPricing( $firstCanvas );
				} else if ( cpbpwc.images && cpbpwc.images.length > 0 ) {
					var firstTplPrice = parseFloat( cpbpwc.images[ 0 ].price );
					if ( ! isNaN( firstTplPrice ) ) {
						cpbpwcPricing.setSingleCanvasBackgroundPrice(
							'template_0',
							firstTplPrice
						);
					}
				}
			}

			// Capture phase: run before builder sets SI_amm_selected on the new canvas.
			document.addEventListener(
				'click',
				function ( e ) {
					var el =
						e.target && e.target.closest
							? e.target.closest(
									'#product-designer .wrapper_select_image_amm'
							  )
							: null;
					if ( ! el || typeof cpbpwcPricing === 'undefined' ) {
						return;
					}

					var $wrap = jQuery( el );
					if ( $wrap.hasClass( 'SI_amm_selected' ) ) {
						return;
					}

					/* Keep clipart addons on the shirt that owns them. */
					var $prev = jQuery(
						'#product-designer .wrapper_select_image_amm.SI_amm_selected'
					).first();
					cpbpwcSaveOverlayPricingToWrap( $prev );

					cpbpwcPricing.clearOverlayPricing();
					cpbpwcPricing.clearBackgroundPricing();
					cpbpwcApplyAllCanvasViewPricing( $wrap );
					cpbpwcRestoreOverlayPricingFromWrap( $wrap );
				},
				true
			);

			jQuery( document ).on(
				'click',
				'.wrapper_select_image_amm',
				function () {
					setTimeout( cpbpwcSyncSimpleAtcButton, 400 );
				}
			);

			// Side switch: visual only — all view prices already summed; total unchanged.

			// Reset button handler
			jQuery( document ).on(
				'click',
				'.reset_meme, #amm-reset-responsive',
				function () {
					cpbpwcClearAllViewPriceOverrides();
					cpbpwcPricing.reset();

					var $firstCanvas = jQuery(
						'#product-designer .wrapper_select_image_amm'
					).first();
					if ( $firstCanvas.length ) {
						cpbpwcApplyAllCanvasViewPricing( $firstCanvas );
					} else if (
						typeof cpbpwc !== 'undefined' &&
						cpbpwc.images &&
						cpbpwc.images.length > 0
					) {
						var firstTplPrice = parseFloat(
							cpbpwc.images[ 0 ].price
						);
						if ( ! isNaN( firstTplPrice ) ) {
							cpbpwcPricing.setSingleCanvasBackgroundPrice(
								'template_0',
								firstTplPrice
							);
						}
					}
				}
			);

			document.addEventListener(
				'click',
				function ( e ) {
					var btn =
						e.target && e.target.closest
							? e.target.closest( '.delete-pr-merge-image' )
							: null;
					if ( ! btn ) return;

					var price =
						parseFloat( jQuery( btn ).data( 'price' ) ) || 0;
					if ( price > 0 ) {
						cpbpwcPricing._pendingRemoval = price;
					}
				},
				true
			);

			$designer.on( 'CanvasPostChange', function ( event ) {
				if (
					event.on === 'addImage' &&
					event.value &&
					event.value._cpbpwcSkipPrice
				) {
					return;
				}
				if ( event.on === 'uploadImage' ) {
					jQuery( '#product-designer .wrapper_select_image_amm.SI_amm_selected, .cpbpwc-advance-builder .wrapper_select_image_amm.SI_amm_selected' )
						.first()
						.attr( 'data-cpbpwc-user-bg', '1' );
					var bgPrice =
						cpbpwc.data &&
						cpbpwc.data.user_upload_bg_price !== undefined
							? parseFloat( cpbpwc.data.user_upload_bg_price )
							: 0;
					if ( ! isNaN( bgPrice ) && bgPrice > 0 ) {
						var $selected = jQuery(
							'#product-designer .wrapper_select_image_amm.SI_amm_selected'
						).first();
						if ( $selected.length ) {
							cpbpwcApplyBackgroundPricing(
								$selected,
								cpbpwcGetActiveSideKey( $selected ),
								bgPrice,
								true
							);
						}
					}
					return;
				}
				if ( event.on === 'addImage' && event.value ) {
					if ( event.value._cpbpwcPriced ) {
						return;
					}

					var clipPrice = 0;
					if ( event.value._cpbpwcUserClipartUpload ) {
						clipPrice = parseFloat( event.value.price );
						if ( isNaN( clipPrice ) || clipPrice <= 0 ) {
							clipPrice =
								cpbpwc.data &&
								cpbpwc.data.user_upload_clipart_price !==
									undefined
									? parseFloat(
											cpbpwc.data
												.user_upload_clipart_price
									  )
									: 0;
						}
					} else {
						clipPrice = parseFloat( event.value.price );
					}
					if ( ! isNaN( clipPrice ) && clipPrice !== 0 ) {
						event.value._cpbpwcPriced = true;

						var overlayId = event.value._cpbpwcUserClipartUpload
							? 'user_upload_clipart_' +
							  ++cpbpwcPricing.overlayCounter
							: 'merge_overlay_' + ++cpbpwcPricing.overlayCounter;
						cpbpwcPricing.addAsset( overlayId, clipPrice );
						cpbpwcSyncOverlayPricingToSelectedWrap();
					}
					return;
				}
				if (
					event.on === 'deleteMergeImage' &&
					cpbpwcPricing._pendingRemoval
				) {
					var price = cpbpwcPricing._pendingRemoval;
					cpbpwcPricing._pendingRemoval = 0;
					cpbpwcPricing.removeOverlayByPrice( price );
					cpbpwcSyncOverlayPricingToSelectedWrap();
				}
			} );

			initialized = true;
			startTextObserver();
			setTimeout( cpbpwcSyncSimpleAtcButton, 700 );
		}

		/**
		 * Initialize the text box collapse
		 */
		function initTextboxCollapse() {
			var $textBoxes = $( '.amm-text-boxes' );
			if ( $textBoxes.length === 0 ) return;
			if (
				$textBoxes.find( '.cpbpwc-textbox-header' ).length === 0 &&
				$textBoxes.find( '.wrapper-text' ).length > 0
			) {
				var header =
					'<div class="cpbpwc-textbox-header">' +
					'<h3><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 7 4 4 20 4 20 7"></polyline><line x1="9" y1="20" x2="15" y2="20"></line><line x1="12" y1="4" x2="12" y2="20"></line></svg>Text Settings</h3>' +
					'<div class="cpbpwc-textbox-toggle"></div>' +
					'</div>';
				$textBoxes.prepend( header );

				/**
				 * Add click event listeners for the text box toggle
				 */
				$( document )
					.off( 'click', '.cpbpwc-textbox-toggle' )
					.on( 'click', '.cpbpwc-textbox-toggle', function ( e ) {
						e.stopPropagation();
						$( '.cpbpwc-textbox-container' ).toggleClass(
							'collapsed'
						);

						$( '.amm-text-boxes' ).toggleClass( 'collapsed' );
					} );

				/**
				 * Add click event listeners for the text box header
				 */
				$( document )
					.off( 'click', '.cpbpwc-textbox-header' )
					.on( 'click', '.cpbpwc-textbox-header', function () {
						$( '.cpbpwc-textbox-container' ).toggleClass(
							'collapsed'
						);

						$( '.amm-text-boxes' ).toggleClass( 'collapsed' );
					} );
			}

			var $container = $textBoxes.find( '.cpbpwc-textbox-container' );
			if (
				$container.length === 0 &&
				$textBoxes.find( '.wrapper-text' ).length > 0
			) {
				$container = $(
					'<div class="cpbpwc-textbox-container"></div>'
				);
				$textBoxes.append( $container );
			}

			var newlyAdded = false;

			$textBoxes.find( '.wrapper-text' ).each( function () {
				var $this = $( this );
				if ( ! $this.parent().hasClass( 'cpbpwc-textbox-container' ) ) {
					if ( $container.length ) {
						// Moving a row drops focus, so a shopper typing in it would
						// lose the rest of their text. Put focus and the caret back
						// in the same step, before the next keystroke arrives.
						var active = document.activeElement;
						var keepFocus =
							active && this.contains( active ) ? active : null;
						var selStart = keepFocus ? keepFocus.selectionStart : null;
						var selEnd = keepFocus ? keepFocus.selectionEnd : null;

						$container.append( $this );
						newlyAdded = true;

						if ( keepFocus ) {
							keepFocus.focus( { preventScroll: true } );
							if (
								null !== selStart &&
								typeof keepFocus.setSelectionRange === 'function'
							) {
								try {
									keepFocus.setSelectionRange( selStart, selEnd );
								} catch ( err ) {}
							}
						}
					}
				}
			} );

			if ( newlyAdded ) {
				$( '.cpbpwc-textbox-container' ).removeClass( 'collapsed' );
				$( '.amm-text-boxes' ).removeClass( 'collapsed' );

				setTimeout( function () {
					$container.animate(
						{
							scrollTop: $container[ 0 ].scrollHeight,
						},
						500
					);
				}, 100 );
			}
		}

		/**
		 * Start the text observer
		 */
		function startTextObserver() {
			var observer = new MutationObserver( function ( mutations ) {
				initTextboxCollapse();

				$( '.wrapper-text' ).each( function () {
					var $box = $( this );
					if ( $box.find( '.cpbpwc-remove-text' ).length === 0 ) {
						var $removeBtn = $(
							'<button type="button" class="cpbpwc-remove-text" data-cpb-tooltip="Remove Text" title="Remove Text" aria-label="Remove Text">' +
								'<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.3 5.7a1 1 0 0 0-1.4-1.4L12 9.17 7.1 4.3A1 1 0 0 0 5.7 5.7L10.59 10.6 5.7 15.5a1 1 0 1 0 1.4 1.4L12 12l4.9 4.9a1 1 0 0 0 1.4-1.4l-4.9-4.9 4.9-4.9z"/></svg>' +
								'</button>'
						);
						var $fontOps = $box.find( '.fontOps' ).first();
						if ( $fontOps.length ) {
							$fontOps.append( $removeBtn );
						} else {
							$box.append( $removeBtn );
						}

						$removeBtn.on( 'click', function () {
							var $textarea = $box.find( '.amm-text' ).first();
							if ( $textarea.length ) {
								var textId = $textarea.attr( 'id' );
								if (
									textId &&
									textId.indexOf( 'text_' ) === 0
								) {
									var suffix = textId.substring( 5 );
									var boxId = 'boxDR_' + suffix;
									var $deleteBtn = $( '#' + boxId )
										.find( '.delete-text-boxes' )
										.first();
									if ( $deleteBtn.length ) {
										$deleteBtn.trigger( 'click' );
										return;
									}
								}
							}

							$box.fadeOut( 300, function () {
								$box.find( 'input' )
									.val( '' )
									.trigger( 'input' )
									.trigger( 'change' );

								$box.remove();
								$( window ).trigger( 'resize' );
							} );
						} );
					} else {
						var $existingRemove = $box
							.find( '.cpbpwc-remove-text' )
							.first();
						var $ops = $box.find( '.fontOps' ).first();
						if (
							$ops.length &&
							! $existingRemove.parent().hasClass( 'fontOps' )
						) {
							$ops.append( $existingRemove );
						}
					}

					if (
						typeof cpbpwc.textbox_settings !== 'undefined' &&
						! $box.data( 'settings-applied' )
					) {
						var settings = cpbpwc.textbox_settings;

						var defaultFont = settings.font_family;
						if ( Array.isArray( defaultFont ) ) {
							defaultFont = defaultFont[ 0 ];
						}

						var $fontSelect = $box.find(
							'select[var="fontFamily"], .InputFontFamily'
						);
						if ( $fontSelect.length && defaultFont ) {
							$fontSelect.val( defaultFont ).trigger( 'change' );
						}

						var $sizeInput = $box.find(
							'input[var*="fontSize"], .InputFontSize'
						);
						if ( $sizeInput.length && settings.font_size ) {
							$sizeInput
								.val( settings.font_size )
								.trigger( 'input' )
								.trigger( 'change' );
						}

						var $shadowCheckbox = $box.find(
							'input[var="shadowBlur"], .InputShadow'
						);
						if ( $shadowCheckbox.length ) {
							$shadowCheckbox
								.prop( 'checked', settings.shadow === '1' )
								.trigger( 'change' );
						}

						var $uppercaseCheckbox = $box.find(
							'input[var="toUpperCase"], .InputUpperCase'
						);
						if ( $uppercaseCheckbox.length ) {
							$uppercaseCheckbox
								.prop( 'checked', settings.uppercase === '1' )
								.trigger( 'change' );
						}

						if (
							settings.text_all_colors !== '1' &&
							settings.text_colors &&
							settings.text_colors.length
						) {
							var textColor = settings.text_colors[ 0 ];
							var $textPicker = $box.find( '.pickerTextColor' );
							if ( $textPicker.length ) {
								$textPicker
									.val( textColor )
									.trigger( 'change' );
							}
						}

						$box.data( 'settings-applied', true );
					}
				} );
			} );

			var checkExist = setInterval( function () {
				var $container = $( '.amm-text-boxes' );
				if ( $container.length ) {
					observer.observe( $container[ 0 ], {
						childList: true,
						subtree: true,
					} );

					clearInterval( checkExist );
				}
			}, 500 );
		}

		/**
		 * Move the designer to the target element
		 */
		function moveDesigner() {
			var $container = $( '.cpbpwc-main-designer-container' ).first();
			if ( $container.length === 0 ) {
				return false;
			}

			var $allGalleries = $(
				'.woocommerce-product-gallery:not(.cpbpwc-main-designer-container), ' +
					'.images:not(.cpbpwc-main-designer-container), ' +
					'.wp-block-woocommerce-product-image-gallery, ' +
					'.wc-block-components-product-image, ' +
					'.woocommerce-product-gallery__wrapper:not(.cpbpwc-main-designer-container *)'
			);

			if ( $allGalleries.length > 0 ) {
				var $prime = $allGalleries.first();

				$allGalleries.hide().attr( 'style', 'display: none;' );

				$(
					'.flex-control-nav, .woocommerce-product-gallery__trigger, .woocommerce-product-gallery__image'
				).hide();

				if (
					! $container.parent().is( $prime.parent() ) ||
					$prime.prev( '.cpbpwc-main-designer-container' ).length ===
						0
				) {
					$container.insertBefore( $prime );
				}
			} else if (
				$container.closest( 'div.product' ).length &&
				( $container.hasClass( 'images' ) ||
					$container.hasClass( 'woocommerce-product-gallery' ) )
			) {
				/* Classic Woo: shell is already in the gallery column. */
			}

			var $allContainers = $( '.cpbpwc-main-designer-container' );
			if ( $allContainers.length > 1 ) {
				$allContainers.not( $container ).remove();
			}

			var hasSkeleton =
				$container.find( '.cpbpwc-designer-skeleton' ).length > 0;
			var containerStyles = {
				height: 'auto',
				display: 'block',
				position: 'relative',
				'z-index': '10',
			};

			if ( ! hasSkeleton ) {
				containerStyles.opacity = '1';
				containerStyles.visibility = 'visible';
			}

			$container
				.removeClass( 'cpbpwc-awaiting-placement' )
				.addClass( 'cpbpwc-designer-placed cpbpwc-shell-ready' );
			$( 'body' ).addClass( 'cpbpwc-designer-placed' );

			$container.css( containerStyles ).show();

			/*
             Toggle between Preview Mode and Designer Mode
             */
			if ( $container.find( '.cpbpwc-design-preview-mode' ).length > 0 ) {
				$container.find( '.cpbpwc-design-preview-mode' ).show();
				$container
					.find( '#product-designer' )
					.attr( 'style', 'display: none;' )
					.hide();
			} else {
				$container.find( '.cpbpwc-design-preview-mode' ).hide();
				$container.find( '#product-designer' ).show();
			}

			setTimeout( function () {
				initializeBuilder();
				cpbpwcEnsureFirstCanvasLoaded();

				if (
					typeof window.cpbpwcApplyVariationViewFilter === 'function'
				) {
					window.cpbpwcApplyVariationViewFilter();
				}

				var $main = $( '.wrapper-memes-main' );
				var $sidebar = $( '.view-images-memes-ar-amm' );
				var $preview = $( '.wrapper-memes-preview' );
				var $assets = $( '.wrapper-amm-select-merge-images' );
				var $ops = $( '.wrapper-memes-preview-operations' );
				var $tbarSlot = $ops.find( '.cpb-canvas-toolbar-slot' ).first();
				var $text = $( '.amm-text-boxes' );
				var $addTextBtn = $( '.add_textbox' ).first();
				var $fillPanel = $( '.cpb-product-fill-panel' ).first();

				/**
				 * Keep Add Text / Download / Reset above the canvas toolbar (and above AI when injected).
				 * Appending to $ops placed them after the toolbar row.
				 */
				function insertBeforeCanvasToolbar( $el ) {
					if ( ! $el || ! $el.length || ! $ops.length ) {
						return;
					}

					var $ai = $( '#amm-ai-creative-responsive' ).first();
					var $anchor = $ai.length ? $ai : $tbarSlot;
					if ( $anchor.length ) {
						$anchor.before( $el );
					} else {
						$ops.append( $el );
					}
				}

				function reorderSimpleIconToolbar() {
					if ( ! $ops.length ) {
						return;
					}

					var iconSelectors = [
						'#amm-merge-image-trigger',
						'#amm-brushes',
						'#amm-upload-image-meme-responsive',
						'#amm-preview-responsive',
						'#cpbpwc-back-btn',
						'.add_textbox',
						'#amm-download-image-responsive',
						'#amm-reset-responsive',
						'#amm-ai-creative-responsive',
					];
					var $iconButtons = $();

					iconSelectors.forEach( function ( selector ) {
						var $btn = $ops.find( selector ).first();
						if ( $btn.length ) {
							$iconButtons = $iconButtons.add( $btn );
						}
					} );

					if ( ! $iconButtons.length ) {
						return;
					}

					var $layoutAnchor = $ops
						.children(
							'.wrapper-amm-stop-brushes, .clear_both, .cpb-canvas-toolbar-slot'
						)
						.first();
					if ( $layoutAnchor.length ) {
						$layoutAnchor.before( $iconButtons );
					} else {
						$ops.prepend( $iconButtons );
					}
				}

				window.cpbpwcReorderSimpleIconToolbar =
					reorderSimpleIconToolbar;

				if ( $main.length ) {
					if (
						typeof cpbpwc !== 'undefined' &&
						cpbpwc.data &&
						cpbpwc.data.settings &&
						cpbpwc.data.settings.product_fill_color
					) {
						$main.addClass( 'cpbpwc-has-product-fill' );
					}
					$main.append(
						$ops,
						$text,
						$sidebar,
						$preview,
						$fillPanel,
						$assets
					);
					$text.css( 'display', 'none' );

					/* Legacy shell is empty after relocate — hide so it cannot break CSS grid */
					$main
						.addClass( 'cpbpwc-simple-layout-ready' )
						.children( '.wrapper-memes-operations, .clear_both' )
						.hide();

					/* Force mobile class + canvas fit after DOM order change */
					cpbpwcSimpleLastMobileLayout = null;
					cpbpwcSimpleSyncMobileLayout();
					window.setTimeout( function () {
						if (
							typeof window.cpbpwcRefreshCanvasLayout ===
							'function'
						) {
							window.cpbpwcRefreshCanvasLayout(
								$main.hasClass( 'is-fullscreen' )
							);
						}
						$( window ).trigger( 'resize' );
						cpbpwcEnsureFirstCanvasLoaded();
						if (
							typeof window.cpbpwcApplyVariationViewFilter ===
							'function'
						) {
							window.cpbpwcApplyVariationViewFilter();
						}
					}, 100 );

					if ( $addTextBtn.length && $ops.length ) {
						insertBeforeCanvasToolbar( $addTextBtn );
					}

					if ( $ops.length ) {
						// Icon-only toolbar: labels live in hover tooltips, not visible button text.
						if ( cpbpwc.i18n ) {
							$( '#amm-merge-image-trigger' )
								.find( '.text_value' )
								.text(
									cpbpwc.i18n.mergeImageText || 'Merge Image'
								);

							$( '#amm-brushes' ).find( '.text_value' ).length &&
								$( '#amm-brushes' )
									.find( '.text_value' )
									.text( cpbpwc.i18n.drawText || 'Draw' );
							$( '.add_textbox' ).empty();
							$( '#amm-upload-image-meme-responsive' )
								.find( '.text_value' )
								.text(
									cpbpwc.i18n.addTemplateText ||
										'Add Template'
								);

							$( '#amm-preview-responsive' ).find( '.text_value' )
								.length &&
								$( '#amm-preview-responsive' )
									.find( '.text_value' )
									.text(
										cpbpwc.i18n.previewText || 'Preview'
									);
							$( '#amm-download-image-responsive' ).find(
								'.text_value'
							).length &&
								$( '#amm-download-image-responsive' )
									.find( '.text_value' )
									.text(
										cpbpwc.i18n.imageGeneratorText ||
											'Download Image'
									);
							$( '#amm-reset-responsive' ).find( '.text_value' )
								.length &&
								$( '#amm-reset-responsive' )
									.find( '.text_value' )
									.text( cpbpwc.i18n.resetText || 'Reset' );
						}

						if (
							$( '#cpbpwc-back-btn' ).length === 0 &&
							$ops.length
						) {
							var $backBtn = $(
								'<button id="cpbpwc-back-btn" class="btn" type="button" style="display: none;"></button>'
							);
							cpbpwcSetIconButtonTooltip( $backBtn, 'Back' );
							if ( $addTextBtn.length ) {
								$addTextBtn.before( $backBtn );
							} else {
								$ops.append( $backBtn );
							}

							$backBtn.on( 'click', function () {
								$( 'body' ).removeClass(
									'cpb-drawing-mode cpb-text-mode'
								);

								$( '.amm-text-boxes' ).css( 'display', 'none' );
								$( '#cpbpwc-back-btn' ).attr(
									'style',
									'display: none;'
								);
							} );
						}

						if ( $ops.length ) {
							var vis = cpbpwc.button_visibility || {};

							if (
								vis.hide_preview !== '1' &&
								$( '#amm-preview-responsive' ).length === 0
							) {
								var $previewBtn = $(
									'<button id="amm-preview-responsive" class="btn" type="button" style="display: inline-flex;"></button>'
								);
								cpbpwcSetIconButtonTooltip(
									$previewBtn,
									cpbpwc.i18n.previewText || 'Preview'
								);

								$ops.append( $previewBtn );

								$previewBtn.on( 'click', function () {
									var $internalPreview =
										$( '.amm-preview' ).first();
									if ( $internalPreview.length ) {
										$internalPreview.click();
									} else {
										var $canvas =
											$( '.amm_canvas' ).first();
										if ( $canvas.length ) {
											var dataUrl =
												cpbpwcGetCanvasDataUrlSafe(
													$canvas
												);
											if ( ! dataUrl ) {
												cpbpwcHandleCanvasExportFailure();
												return;
											}

											var win = window.open();
											win.document.write(
												'<img src="' +
													dataUrl +
													'" style="max-width:100%; height:auto;" />'
											);
										}
									}
								} );
							}

							if (
								vis.hide_download !== '1' &&
								$( '#amm-download-image-responsive' ).length ===
									0
							) {
								var $downloadBtn = $(
									'<button id="amm-download-image-responsive" class="btn" type="button" style="display: inline-flex;"></button>'
								);
								cpbpwcSetIconButtonTooltip(
									$downloadBtn,
									cpbpwc.i18n.imageGeneratorText ||
										'Download Image'
								);

								insertBeforeCanvasToolbar( $downloadBtn );

								$downloadBtn.on( 'click', function () {
									var $canvas = $( '.amm_canvas' ).first();
									if ( $canvas.length === 0 ) {
										return;
									}

									var canvasEl = $canvas.get( 0 );
									var $btn = $( this );

									// Print-ready export (exact size PNG / PDF).
									if (
										window.cpbpwcPrintExport &&
										typeof window.cpbpwcPrintExport
											.isEnabled === 'function' &&
										window.cpbpwcPrintExport.isEnabled()
									) {
										var preparing =
											( cpbpwc.i18n &&
												cpbpwc.i18n
													.printExportPreparingText ) ||
											'Preparing print file…';
										$btn
											.addClass( 'cpbpwc-print-exporting' )
											.attr( 'aria-busy', 'true' );
										if (
											typeof window.cpbpwcShowNotification ===
											'function'
										) {
											window.cpbpwcShowNotification(
												preparing,
												2500
											);
										}
										window.cpbpwcPrintExport
											.downloadFromCanvas(
												canvasEl,
												'custom-product'
											)
											.fail( function ( err ) {
												var msg =
													( typeof err ===
														'string' &&
														err ) ||
													( cpbpwc.i18n &&
														cpbpwc.i18n
															.printExportFailedText ) ||
													'Could not create the print file. Please try again.';
												alert( msg );
											} )
											.always( function () {
												$btn
													.removeClass(
														'cpbpwc-print-exporting'
													)
													.removeAttr( 'aria-busy' );
											} );
										return;
									}

									var png =
										cpbpwcGetCanvasDataUrlSafe( $canvas );
									if ( ! png ) {
										cpbpwcHandleCanvasExportFailure();
										return;
									}

									var link = document.createElement( 'a' );
									link.download =
										'custom-product-' +
										Date.now() +
										'.png';
									link.href = png;
									link.click();
								} );
							}

							if (
								vis.hide_reset !== '1' &&
								$( '#amm-reset-responsive' ).length === 0
							) {
								var $resetBtn = $(
									'<button id="amm-reset-responsive" class="btn" type="button" style="display: inline-flex;"></button>'
								);
								cpbpwcSetIconButtonTooltip(
									$resetBtn,
									cpbpwc.i18n.resetText || 'Reset'
								);

								insertBeforeCanvasToolbar( $resetBtn );

								$resetBtn.on( 'click', function () {
									if (
										confirm(
											'Are you sure you want to reset the design?'
										)
									) {
										location.reload();
									}
								} );
							}

							// Handle existing core elements
							if ( vis.hide_merge_image === '1' ) {
								$( '#amm-merge-image-trigger' ).remove();
							}
							if ( vis.hide_draw === '1' ) {
								$( '#amm-brushes' ).remove();
							}
							if ( vis.hide_add_template === '1' ) {
								$(
									'#amm-upload-image-meme-responsive'
								).remove();
							}
							if ( vis.hide_add_textbox === '1' ) {
								$( '.add_textbox' ).remove();
							}
							if ( vis.hide_preview === '1' ) {
								$( '#amm-preview-responsive' ).remove();
							}
							if ( vis.hide_download === '1' ) {
								$( '#amm-download-image-responsive' ).remove();
							}
							if ( vis.hide_reset === '1' ) {
								$( '#amm-reset-responsive' ).remove();
							}

							reorderSimpleIconToolbar();
							cpbpwcApplySimpleBuilderIconTooltips();
						}
					}

					var $canvasWrap = $preview.find(
						'#wrapper_canvas_background'
					);
					if ( ! $canvasWrap.length ) {
						$canvasWrap = $main.find(
							'#wrapper_canvas_background'
						);
					}

					/* Keep fullscreen control on the canvas (original place). */
					var $fsExisting = $main.find( '.cpbpwc-fullscreen-trigger' );
					if ( $fsExisting.length && $canvasWrap.length ) {
						$canvasWrap.append( $fsExisting.first() );
						$fsExisting.slice( 1 ).remove();
					} else if (
						$canvasWrap.length &&
						$canvasWrap.find( '.cpbpwc-fullscreen-trigger' )
							.length === 0
					) {
						$canvasWrap.append(
							$(
								'<button type="button" class="cpbpwc-fullscreen-trigger" title="Full Screen" aria-label="Full Screen"></button>'
							)
						);
					}

					$( document )
						.off( 'click.cpbpwcFullscreen', '.cpbpwc-fullscreen-trigger' )
						.on(
							'click.cpbpwcFullscreen',
							'.cpbpwc-fullscreen-trigger',
							function ( e ) {
								e.preventDefault();
								e.stopPropagation();

								var $trigger = $( this );
								var $fsMain = $trigger.closest(
									'.wrapper-memes-main'
								);
								if ( ! $fsMain.length ) {
									$fsMain = $( '.wrapper-memes-main' ).first();
								}
								if ( ! $fsMain.length ) {
									return;
								}

								var entering = ! $fsMain.hasClass(
									'is-fullscreen'
								);
								$fsMain.toggleClass(
									'is-fullscreen',
									entering
								);
								$( 'body' ).css(
									'overflow',
									entering ? 'hidden' : ''
								);
								$trigger.attr( {
									title: entering
										? 'Exit Full Screen'
										: 'Full Screen',
									'aria-label': entering
										? 'Exit Full Screen'
										: 'Full Screen',
								} );

								if (
									typeof window.cpbpwcResetCanvasZoom ===
									'function'
								) {
									window.cpbpwcResetCanvasZoom();
								}

								var refreshLayout = function () {
									if (
										typeof window.cpbpwcRefreshCanvasLayout ===
										'function'
									) {
										window.cpbpwcRefreshCanvasLayout(
											$fsMain.hasClass( 'is-fullscreen' )
										);
									}
									if (
										typeof window.cpbpwcUpdateCanvasZoomButtons ===
										'function'
									) {
										window.cpbpwcUpdateCanvasZoomButtons();
									}
									$( window ).trigger( 'resize' );
								};

								setTimeout( refreshLayout, 50 );
								setTimeout( refreshLayout, 200 );
								setTimeout( refreshLayout, 500 );
							}
						);

					var scheduleCanvasLayoutRefresh = function () {
						if (
							typeof window.cpbpwcRefreshCanvasLayout !==
							'function'
						) {
							return;
						}

						var isFs = $main.hasClass( 'is-fullscreen' );
						window.cpbpwcRefreshCanvasLayout( isFs );
						if (
							typeof window.cpbpwcUpdateCanvasZoomButtons ===
							'function'
						) {
							window.cpbpwcUpdateCanvasZoomButtons();
						}
					};

					setTimeout( scheduleCanvasLayoutRefresh, 300 );
					setTimeout( scheduleCanvasLayoutRefresh, 800 );
					$( window ).on(
						'load.cpbpwcCanvasLayout',
						scheduleCanvasLayoutRefresh
					);
					cpbpwcSimpleSyncMobileLayout();

					/**
					 * Add click event listeners for the brushes and stop brushing buttons
					 */
					$( document ).on( 'click', '#amm-brushes', function () {
						$( 'body' )
							.addClass( 'cpb-drawing-mode' )
							.removeClass( 'cpb-text-mode' );

						$( '#cpbpwc-back-btn' ).attr(
							'style',
							'display: none;'
						);
					} );

					/**
					 * Add click event listeners for the stop brushing button
					 */
					$( document ).on(
						'click',
						'#amm-stop-brushing',
						function () {
							$( 'body' ).removeClass(
								'cpb-drawing-mode cpb-text-mode'
							);

							$( '#cpbpwc-back-btn' ).attr(
								'style',
								'display: none;'
							);
						}
					);

					/**
					 * Add click event listeners for the text box buttons
					 */
					$( document ).on( 'click', '.add_textbox', function () {
						$( 'body' )
							.addClass( 'cpb-text-mode' )
							.removeClass( 'cpb-drawing-mode' );

						$( '.amm-text-boxes' ).css( 'display', 'flex' );
						$( '#cpbpwc-back-btn' ).attr(
							'style',
							'display: inline-flex;'
						);

						setTimeout( function () {
							initTextboxCollapse();
						}, 200 );
					} );

					/**
					 * Re-open Text Settings when clicking an existing text box on the canvas
					 */
					$( document ).on( 'click', '.boxDR', function ( e ) {
						if (
							$( e.target ).closest( '.delete-text-boxes' ).length
						) {
							return;
						}

						var boxId = $( this ).attr( 'id' );
						if ( ! boxId || boxId.indexOf( 'boxDR_' ) !== 0 ) {
							return;
						}

						var suffix = boxId.substring( 'boxDR_'.length );
						var textId = 'text_' + suffix;
						var $textarea = $( '#' + textId );

						if ( $textarea.length ) {
							var $wrapper = $textarea.closest( '.wrapper-text' );

							$( 'body' )
								.addClass( 'cpb-text-mode' )
								.removeClass( 'cpb-drawing-mode' );

							$( '.amm-text-boxes' ).css( 'display', 'flex' );
							$( '#cpbpwc-back-btn' ).attr(
								'style',
								'display: inline-flex;'
							);

							var $container = $( '.cpbpwc-textbox-container' );
							if ( $container.length ) {
								$container.removeClass( 'collapsed' );
								$( '.amm-text-boxes' ).removeClass(
									'collapsed'
								);

								var offsetTop =
									$wrapper.position().top +
									$container.scrollTop();
								$container.animate(
									{ scrollTop: offsetTop },
									300
								);
							}

							$textarea.focus();
						}
					} );

					/**
					 * Add click event listeners for the remove text and delete text boxes buttons
					 */
					$( document ).on(
						'click',
						'.cpbpwc-remove-text, .delete-text-boxes',
						function () {
							setTimeout( function () {
								if ( $( '.wrapper-text' ).length === 0 ) {
									$( 'body' ).removeClass(
										'cpb-drawing-mode cpb-text-mode'
									);

									$( '#cpbpwc-back-btn' ).attr(
										'style',
										'display: none;'
									);

									$( '.amm-text-boxes' ).css(
										'display',
										'none'
									);
								}
							}, 100 );
						}
					);

					setTimeout( function () {
						initTextboxCollapse();
					}, 1000 );

					/**
					 * Add click event listeners for the more options button
					 */
					$( document ).on( 'click', '.moreOption', function ( e ) {
						var $button = $( this );

						$( '.moreOption' )
							.not( $button )
							.removeClass( 'opened' );

						$button.toggleClass( 'opened' );

						if ( $button.hasClass( 'opened' ) ) {
							setTimeout( function () {
								var $popup = $button.siblings(
									'.wrapperRenderPopupMoreOptions'
								);
								if ( $popup.length ) {
									$popup.show();
									positionPopup( $button, $popup );

									$popup.find( 'label' ).each( function () {
										var $label = $( this );
										if (
											$label.text().trim() === 'UperCase:'
										) {
											$label.text( 'UpperCase:' );
										}
									} );
								} else {
									$button.removeClass( 'opened' );
								}
							}, 100 );
						} else {
							$button
								.siblings( '.wrapperRenderPopupMoreOptions' )
								.hide();
						}
					} );

					/**
					 * Add click event listeners for the document
					 */
					$( document ).on( 'click', function ( e ) {
						if (
							! $( e.target ).closest(
								'.moreOption, .wrapperRenderPopupMoreOptions'
							).length
						) {
							$( '.moreOption' ).removeClass( 'opened' );
							$( '.wrapperRenderPopupMoreOptions' ).fadeOut(
								200
							);
						}
					} );

					/**
					 * Position the popup
					 */
					function positionPopup( $button, $popup ) {
						if ( ! $button.length || ! $popup.length ) return;

						var buttonRect = $button[ 0 ].getBoundingClientRect();
						var popupWidth = $popup.outerWidth();
						var popupHeight = $popup.outerHeight();
						var windowWidth = $( window ).width();
						var top = buttonRect.top - popupHeight - 12;
						var left =
							buttonRect.left +
							buttonRect.width / 2 -
							popupWidth / 2;

						if ( top < 10 ) {
							top = buttonRect.bottom + 12;
						}

						if ( left + popupWidth > windowWidth - 20 ) {
							left = windowWidth - popupWidth - 20;
						}
						if ( left < 20 ) {
							left = 20;
						}

						$popup.css( {
							top: top + 'px',
							left: left + 'px',
							position: 'fixed',
							display: 'flex',
						} );
					}

					$( window ).on( 'scroll', function () {
						var $popup = $(
							'.wrapperRenderPopupMoreOptions:visible'
						);
						if ( $popup.length ) {
							var $button = $( '.moreOption.opened' );
							if ( $button.length ) {
								positionPopup( $button, $popup );
							}
						}
					} );
				}

				$( window ).trigger( 'resize' );
			}, 600 );

			return true;
		}

		function markDesignerShellReady() {
			var $container = $( '.cpbpwc-main-designer-container' ).first();
			if ( ! $container.length ) {
				return;
			}
			if (
				window.cpbpwcDesignerSkeleton &&
				typeof window.cpbpwcDesignerSkeleton.markShellReady ===
					'function'
			) {
				window.cpbpwcDesignerSkeleton.markShellReady( $container );
				return;
			}
			$container
				.addClass( 'cpbpwc-shell-ready cpbpwc-designer-ready' )
				.removeClass( 'cpbpwc-is-loading' )
				.css( { opacity: '1', height: 'auto', visibility: 'visible' } )
				.show();
		}

		function attemptShellPosition() {
			if ( moveDesigner() ) {
				markDesignerShellReady();
				return true;
			}
			return false;
		}

		if ( ! attemptShellPosition() ) {
			var attempts = 0;
			var moveInterval = setInterval( function () {
				attempts++;
				if ( attemptShellPosition() || attempts > 20 ) {
					clearInterval( moveInterval );
					if ( attempts > 20 && ! initialized ) {
						markDesignerShellReady();
						initializeBuilder();
					}
				}
			}, 300 );
		}

		/**
		 * Save design + add to cart + redirect (from multi-view gallery, Simple builder).
		 */
		function cpbpwcResolveSessionCartHash() {
			var d = cpbpwc && cpbpwc.data ? cpbpwc.data : {};
			var h = d.cart_hash;
			if ( h !== null && h !== undefined && String( h ).length > 0 ) {
				return String( h );
			}
			h =
				'cpbpwc_' +
				Date.now().toString( 36 ) +
				'_' +
				Math.random().toString( 36 ).slice( 2, 11 );
			if ( cpbpwc && cpbpwc.data ) {
				cpbpwc.data.cart_hash = h;
			}
			return h;
		}

		function cpbpwcExtractAjaxError( res, xhr ) {
			var msg = '';
			if ( res && res.data ) {
				if ( typeof res.data === 'string' ) {
					msg = res.data;
				} else if ( res.data.message ) {
					msg = res.data.message;
				}
			}
			if ( ! msg && xhr && xhr.responseJSON && xhr.responseJSON.data ) {
				var d = xhr.responseJSON.data;
				msg = typeof d === 'string' ? d : d.message || '';
			}
			if (
				! msg &&
				typeof cpbpwc !== 'undefined' &&
				cpbpwc.i18n &&
				cpbpwc.i18n.somethingWentWrongText
			) {
				msg = cpbpwc.i18n.somethingWentWrongText;
			}
			return msg;
		}

		function cpbpwcShowAjaxError( res, xhr ) {
			var msg = cpbpwcExtractAjaxError( res, xhr );
			if ( ! msg ) {
				return;
			}
			if ( typeof window.cpbpwcShowNotification === 'function' ) {
				window.cpbpwcShowNotification( msg, 6000 );
			} else {
				window.alert( msg );
			}
		}

		function cpbpwcResolveCartPageUrl() {
			var u =
				( cpbpwc.data && cpbpwc.data.cart_url ) ||
				( typeof cpbpwc.cart_page_url === 'string'
					? cpbpwc.cart_page_url
					: '' );
			if ( u ) {
				return u;
			}
			if (
				typeof wc_add_to_cart_params !== 'undefined' &&
				wc_add_to_cart_params.cart_url
			) {
				return wc_add_to_cart_params.cart_url;
			}

			var st = window.wcSettings && window.wcSettings.storePages;
			if ( st && st.cart ) {
				return st.cart;
			}
			return '';
		}

		/**
		 * Read WooCommerce qty from the product form (fallback 1).
		 */
		function cpbpwcGetCartQuantity( $form ) {
			var $scope =
				$form && $form.length
					? $form
					: $( 'form.cart' ).first();
			var $qty = $scope
				.find( 'input.qty, input[name="quantity"]' )
				.first();
			if ( ! $qty.length ) {
				$qty = $( 'input.qty, input[name="quantity"]' ).first();
			}
			var q = parseInt( $qty.val(), 10 );
			if ( isNaN( q ) || q < 1 ) {
				q = 1;
			}
			return q;
		}

		function cpbpwcAddExistingDesignToCart( $btn ) {
			var $form = $btn.closest( 'form.cart' );
			if ( $btn.hasClass( 'cpbpwc-processing' ) ) {
				return;
			}

			var productId =
				$btn.val() ||
				$form.find( '[name="add-to-cart"]' ).val() ||
				$form.find( '[name="product_id"]' ).val() ||
				$form.find( '[name="variation_id"]' ).val();
			if ( ! productId ) {
				var match = $( 'body' )
					.attr( 'class' )
					.match( /postid-(\d+)/ );
				productId = match ? match[ 1 ] : null;
			}
			if ( ! productId ) {
				return;
			}

			var variationIdRaw = $form
				.find( 'input[name="variation_id"]' )
				.val();
			var variationId = variationIdRaw
				? parseInt( variationIdRaw, 10 )
				: 0;
			var quantity = cpbpwcGetCartQuantity( $form );

			$btn.prop( 'disabled', true )
				.addClass( 'cpbpwc-processing' )
				.css( 'opacity', '0.7' );

			if ( $btn.find( '.cpbpwc-loader' ).length === 0 ) {
				$btn.prepend( '<span class="cpbpwc-loader"></span>' );
			}

			$.ajax( {
				url: cpbpwc.data.ajaxurl,
				type: 'POST',
				data: {
					action: 'cpbpwc-add-existing-to-cart',
					token: cpbpwc.data.token,
					product_id: productId,
					variation_id: variationId,
					quantity: quantity,
				},
				success: function ( res ) {
					$btn.prop( 'disabled', false )
						.removeClass( 'cpbpwc-processing' )
						.css( 'opacity', '' );

					$btn.find( '.cpbpwc-loader' ).remove();
					if ( ! res || ! res.success ) {
						return;
					}

					var go =
						res.data && res.data.cart_url
							? res.data.cart_url
							: cpbpwcResolveCartPageUrl();
					if ( go ) {
						window.location.assign( go );
					} else {
						window.location.reload();
					}
				},
				error: function () {
					$btn.prop( 'disabled', false )
						.removeClass( 'cpbpwc-processing' )
						.css( 'opacity', '' );

					$btn.find( '.cpbpwc-loader' ).remove();
				},
			} );
		}

		window.cpbpwcSimpleGallerySubmitToCart = function () {
			var $btn = $( '.single_add_to_cart_button' ).first();
			var $form = $btn.closest( 'form.cart' );
			var $canvas = $( '.amm_canvas' ).first();
			var $modal = $( '#cpbpwc-multi-view-modal' );
			var $atcGallery = $modal.find( '.cpbpwc-mv-gallery__addtocart' );
			var galleryAtcVisible =
				$atcGallery.length && $atcGallery.is( ':visible' );

			function galleryAddingLabel() {
				var o = window.cpbpwc || {};
				var i = o.i18n || ( o.data && o.data.i18n ) || {};
				return i.multiViewGalleryAdding || 'Adding…';
			}

			function setGalleryAtcLoading( isLoading ) {
				if ( galleryAtcVisible ) {
					if ( isLoading ) {
						if ( ! $atcGallery.data( 'cpbpwcOrigHtml' ) ) {
							$atcGallery.data(
								'cpbpwcOrigHtml',
								$atcGallery.html()
							);
						}
						$atcGallery.prop( 'disabled', true );
						$atcGallery.html(
							'<span class="cpbpwc-loader"></span> ' +
								galleryAddingLabel()
						);
					} else {
						var orig = $atcGallery.data( 'cpbpwcOrigHtml' );
						$atcGallery.prop( 'disabled', false );
						if ( orig ) {
							$atcGallery.html( orig );
						}
					}
				}

				if ( ! $btn.length ) {
					return;
				}
				if ( isLoading ) {
					$btn.prop( 'disabled', true )
						.addClass( 'cpbpwc-processing' )
						.css( 'opacity', '0.7' );
					if ( $btn.find( '.cpbpwc-loader' ).length === 0 ) {
						$btn.prepend(
							'<span class="cpbpwc-loader"></span>'
						);
					}
				} else {
					$btn.prop( 'disabled', false )
						.removeClass( 'cpbpwc-processing' )
						.css( 'opacity', '' );
					$btn.find( '.cpbpwc-loader' ).remove();
				}
			}

			var cartUrl = cpbpwcResolveCartPageUrl();

			if ( $btn.data( 'cpbpwc-saved-once' ) === true ) {
				setGalleryAtcLoading( true );
				if ( cartUrl ) {
					window.location.assign( cartUrl );
				}
				return;
			}

			if (
				! $designer.hasClass( 'amm_loaded' ) ||
				$canvas.length === 0
			) {
				return;
			}

			setGalleryAtcLoading( true );

			var productId =
				$btn.val() ||
				$form.find( '[name="add-to-cart"]' ).val() ||
				$form.find( '[name="product_id"]' ).val();

			if ( ! productId ) {
				var match = $( 'body' )
					.attr( 'class' )
					.match( /postid-(\d+)/ );
				productId = match ? match[ 1 ] : null;
			}

			var variationIdRaw = $form
				.find( 'input[name="variation_id"]' )
				.val();
			var variationId = variationIdRaw
				? parseInt( variationIdRaw, 10 )
				: 0;

			var addonPrice = 0;
			if ( typeof cpbpwcPricing !== 'undefined' && cpbpwcPricing ) {
				addonPrice = cpbpwcPricing.baseAddon || 0;

				var assetsG = cpbpwcPricing.selectedAssets || {};
				for ( var idg in assetsG ) {
					if (
						Object.prototype.hasOwnProperty.call( assetsG, idg )
					) {
						addonPrice += parseFloat( assetsG[ idg ] ) || 0;
					}
				}
			}
			if ( addonPrice === 0 ) {
				var $pig = jQuery(
					'input[type="hidden"][name="cpbpwc_pricing"]'
				).first();
				if ( $pig.length ) {
					var piValg = parseFloat( $pig.val() );
					if ( ! isNaN( piValg ) && piValg > 0 ) {
						addonPrice = piValg;
					}
				}
			}

			var productPriceG = cpbpwcTotalPriceForServer();

			if ( productId ) {
				localStorage.removeItem( 'cpbpwc_design_' + productId );
			}

			function sendGallerySave( dataURL ) {
				var ajaxData = {
					action: 'cpbpwc-save-canvas',
					token: cpbpwc.data.token,
					product_id: productId,
					cart_hash: cpbpwcResolveSessionCartHash(),
					image_url: dataURL,
					product_price: productPriceG,
					pricing_lines: JSON.stringify( cpbpwcCollectPricingLines() ),
					add_to_cart: '1',
					quantity: cpbpwcGetCartQuantity( $form ),
				};
				if ( variationId > 0 ) {
					ajaxData.variation_id = variationId;
				}
				if (
					typeof window.cpbpwcSerializeMultiViewForSave === 'function'
				) {
					var mv = window.cpbpwcSerializeMultiViewForSave();
					if ( mv !== '' ) {
						ajaxData.cpbpwc_mv_manifest = mv;
					}
				}
				if ( typeof window.cpbpwcVariationsGridGetCartExtras === 'function' ) {
					$.extend( ajaxData, window.cpbpwcVariationsGridGetCartExtras() );
				}
				if ( typeof window.cpbpwcSelectedCanvasPricingFields === 'function' ) {
					$.extend( ajaxData, window.cpbpwcSelectedCanvasPricingFields() );
				}
				$.ajax( {
					url: cpbpwc.data.ajaxurl,
					type: 'POST',
					data: ajaxData,
					success: function ( res ) {
						if ( productId ) {
							localStorage.removeItem(
								'cpbpwc_design_' + productId
							);

							localStorage.removeItem(
								'cpbpwc_restored_' + productId
							);
						}
						if ( ! res || res.success !== true ) {
							setGalleryAtcLoading( false );
							cpbpwcShowAjaxError( res );
							return;
						}
						$btn.data( 'cpbpwc-saved-once', true );
						$btn.prop( 'disabled', false )
							.removeClass( 'cpbpwc-processing' )
							.css( 'opacity', '' );

						var go = cpbpwcResolveCartPageUrl();
						if ( go ) {
							window.location.assign( go );
						} else {
							window.location.reload();
						}
					},
					error: function ( xhr ) {
						setGalleryAtcLoading( false );
						cpbpwcShowAjaxError( null, xhr );
					},
				} );
			}

			if ( typeof window.cpbpwcGetStackedDesignDataURL === 'function' ) {
				window.cpbpwcGetStackedDesignDataURL( function ( stacked ) {
					var png = stacked || cpbpwcGetCanvasDataUrlSafe( $canvas );
					if ( ! png ) {
						setGalleryAtcLoading( false );
						cpbpwcHandleCanvasExportFailure();
						return;
					}
					cpbpwcPrepareDesignDataUrl( png, sendGallerySave );
				} );
			} else {
				var singlePng = cpbpwcGetCanvasDataUrlSafe( $canvas );
				if ( ! singlePng ) {
					setGalleryAtcLoading( false );
					cpbpwcHandleCanvasExportFailure();
					return;
				}
				cpbpwcPrepareDesignDataUrl( singlePng, sendGallerySave );
			}
		};

		/**
		 * Add click event listeners for the add to cart button
		 */
		$( document ).on(
			'click',
			'.single_add_to_cart_button',
			function ( e ) {
				var $btn = $( this );
				var $form = $btn.closest( 'form.cart' );
				var $canvas = $( '.amm_canvas' ).first();

				if (
					$btn.prop( 'disabled' ) ||
					$btn.hasClass( 'disabled' ) ||
					$btn.attr( 'aria-disabled' ) === 'true'
				) {
					e.preventDefault();
					e.stopImmediatePropagation();
					return;
				}

				if ( $btn.data( 'cpbpwc-saved-once' ) === true ) {
					return;
				}

				if ( $btn.hasClass( 'cpbpwc-processing' ) ) {
					e.preventDefault();
					return;
				}

				if ( $btn.data( 'cpbpwc-passed' ) ) {
					setTimeout( function () {
						$btn.data( 'cpbpwc-passed', false );
					}, 1000 );

					return;
				}

				if ( e.originalEvent === undefined ) {
					return;
				}

				if ( cpbpwcIsSimpleStaticPreviewMode() ) {
					e.preventDefault();
					e.stopImmediatePropagation();
					cpbpwcAddExistingDesignToCart( $btn );
					return;
				}

				if (
					! $designer.hasClass( 'amm_loaded' ) ||
					$canvas.length === 0
				) {
					return;
				}

				var gridExtras =
					typeof window.cpbpwcVariationsGridGetCartExtras === 'function'
						? window.cpbpwcVariationsGridGetCartExtras()
						: null;
				var gridReady = gridExtras && gridExtras.cpbpwc_batch === '1';

				// The grid moves this button out of form.cart, so a native resubmit adds nothing.
				// Send the design and every size quantity in one AJAX add instead.
				if (
					gridReady &&
					typeof window.cpbpwcSimpleGallerySubmitToCart === 'function'
				) {
					e.preventDefault();
					e.stopImmediatePropagation();
					window.cpbpwcSimpleGallerySubmitToCart();
					return;
				}

				if (
					! gridReady &&
					window.cpbpwcDesignSession &&
					typeof window.cpbpwcDesignSession.open === 'function' &&
					cpbpwcIsBatchDesignsEnabled()
				) {
					e.preventDefault();
					e.stopImmediatePropagation();
					window.cpbpwcDesignSession.open();
					return;
				}

				if ( ! gridReady && cpbpwcSelectedTemplateHasMultiView() ) {
					e.preventDefault();
					e.stopImmediatePropagation();
					if (
						window.cpbpwcDesignSession &&
						typeof window.cpbpwcDesignSession.open === 'function' &&
						cpbpwcIsBatchDesignsEnabled()
					) {
						window.cpbpwcDesignSession.open();
						return;
					}
					/* Multi-side: product button is Preview → open gallery (ATC inside modal). */
					if (
						typeof window.cpbpwcOpenMultiViewGallery === 'function'
					) {
						window.cpbpwcOpenMultiViewGallery( {
							simpleAddToCart: true,
						} );
					}
					return;
				}

				if (
					! gridReady &&
					cpbpwcIsDesignPreviewBeforeCartEnabled() &&
					typeof window.cpbpwcOpenMultiViewGallery === 'function'
				) {
					e.preventDefault();
					e.stopImmediatePropagation();
					window.cpbpwcOpenMultiViewGallery( {
						simpleAddToCart: true,
						allowSingleCanvasPreview: true,
					} );
					return;
				}

				e.preventDefault();
				e.stopImmediatePropagation();

				$btn.prop( 'disabled', true )
					.addClass( 'cpbpwc-processing' )
					.css( 'opacity', '0.7' );

				if ( $btn.find( '.cpbpwc-loader' ).length === 0 ) {
					$btn.prepend( '<span class="cpbpwc-loader"></span>' );
				}

				var productId =
					$btn.val() ||
					$form.find( '[name="add-to-cart"]' ).val() ||
					$form.find( '[name="product_id"]' ).val() ||
					$form.find( '[name="variation_id"]' ).val();

				if ( ! productId ) {
					var match = $( 'body' )
						.attr( 'class' )
						.match( /postid-(\d+)/ );
					productId = match ? match[ 1 ] : null;
				}

				var variationIdSaveRaw = $form
					.find( 'input[name="variation_id"]' )
					.val();
				var variationIdSave = variationIdSaveRaw
					? parseInt( variationIdSaveRaw, 10 )
					: 0;

				var addonPrice = 0;

				if ( typeof cpbpwcPricing !== 'undefined' && cpbpwcPricing ) {
					addonPrice = cpbpwcPricing.baseAddon || 0;

					var assets = cpbpwcPricing.selectedAssets || {};
					for ( var id in assets ) {
						if (
							Object.prototype.hasOwnProperty.call( assets, id )
						) {
							addonPrice += parseFloat( assets[ id ] ) || 0;
						}
					}
				}

				if ( addonPrice === 0 ) {
					var $pi = jQuery(
						'input[type="hidden"][name="cpbpwc_pricing"]'
					).first();
					if ( $pi.length ) {
						var piVal = parseFloat( $pi.val() );
						if ( ! isNaN( piVal ) && piVal > 0 ) {
							addonPrice = piVal;
						}
					}
				}

				var productPrice = cpbpwcTotalPriceForServer();

				if ( productId ) {
					localStorage.removeItem( 'cpbpwc_design_' + productId );
				}

				function cpbpwcSendCanvasSave( dataURL ) {
					var postData = {
						action: 'cpbpwc-save-canvas',
						token: cpbpwc.data.token,
						product_id: productId,
						cart_hash: cpbpwc.data.cart_hash,
						image_url: dataURL,
						product_price: productPrice,
						pricing_lines: JSON.stringify( cpbpwcCollectPricingLines() ),
					};
					if ( variationIdSave > 0 ) {
						postData.variation_id = variationIdSave;
					}
					if ( typeof window.cpbpwcSelectedCanvasPricingFields === 'function' ) {
						$.extend( postData, window.cpbpwcSelectedCanvasPricingFields() );
					}
					if (
						typeof window.cpbpwcSerializeMultiViewForSave ===
						'function'
					) {
						var mvPost = window.cpbpwcSerializeMultiViewForSave();
						if ( mvPost !== '' ) {
							postData.cpbpwc_mv_manifest = mvPost;
						}
					}
					$.ajax( {
						url: cpbpwc.data.ajaxurl,
						type: 'POST',
						data: postData,
						success: function ( response ) {
							if (
								response &&
								response.success &&
								response.data &&
								response.data.image_url
							) {
								if ( ! window.cpbpwcData ) {
									window.cpbpwcData = {};
								}
								if ( ! window.cpbpwcData.cartImages ) {
									window.cpbpwcData.cartImages = {};
								}
								window.cpbpwcData.cartImages[
									String( productId )
								] = response.data.image_url;
								if (
									typeof window.cpbpwcApplyDesignImage ===
									'function'
								) {
									window.cpbpwcApplyDesignImage(
										String( productId ),
										response.data.image_url
									);
								}
							}
						},
						complete: function () {
							if ( productId ) {
								localStorage.removeItem(
									'cpbpwc_design_' + productId
								);

								localStorage.removeItem(
									'cpbpwc_restored_' + productId
								);
							}

							$btn.data( 'cpbpwc-saved-once', true );
							$btn.prop( 'disabled', false )
								.removeClass( 'cpbpwc-processing' )
								.css( 'opacity', '' );

							$btn.data( 'cpbpwc-passed', true );
							$btn.get( 0 ).click();

							$btn.prop( 'disabled', true )
								.removeClass( 'cpbpwc-processing' )
								.css( 'opacity', '' );

							setTimeout( function () {
								$btn.data( 'cpbpwc-passed', false );
							}, 1000 );
						},
					} );
				}

				if (
					typeof window.cpbpwcGetStackedDesignDataURL === 'function'
				) {
					window.cpbpwcGetStackedDesignDataURL( function ( stacked ) {
						var png =
							stacked || cpbpwcGetCanvasDataUrlSafe( $canvas );
						if ( ! png ) {
							$btn.prop( 'disabled', false )
								.removeClass( 'cpbpwc-processing' )
								.css( 'opacity', '' );

							cpbpwcHandleCanvasExportFailure();
							return;
						}
						cpbpwcPrepareDesignDataUrl( png, cpbpwcSendCanvasSave );
					} );
				} else {
					var singleCanvasPng = cpbpwcGetCanvasDataUrlSafe( $canvas );
					if ( ! singleCanvasPng ) {
						$btn.prop( 'disabled', false )
							.removeClass( 'cpbpwc-processing' )
							.css( 'opacity', '' );

						cpbpwcHandleCanvasExportFailure();
						return;
					}
					cpbpwcPrepareDesignDataUrl(
						singleCanvasPng,
						cpbpwcSendCanvasSave
					);
				}
			}
		);

		/**
		 * Handle Reset Logic (Global)
		 */
		$( document ).on( 'click', '.cpbpwc-reset-cross', function ( e ) {
			e.preventDefault();
			e.stopPropagation();

			var $crossBtn = $( this );

			if ( confirm( 'Are you sure you want to reset the design?' ) ) {
				// Replace cross button with loader
				var productId =
					$crossBtn.data( 'product-id' ) ||
					( cpbpwc.data && cpbpwc.data.product_id ) ||
					$( 'body' )
						.attr( 'class' )
						.match( /postid-(\d+)/ )?.[ 1 ];

				$crossBtn
					.html( '<span class="cpbpwc-loader"></span>' )
					.removeClass( 'cpbpwc-reset-cross' )
					.addClass( 'cpbpwc-reset-loader' );

				// Delete canvas from backend (this also removes from cart)
				$.ajax( {
					url: cpbpwc.data.ajaxurl,
					type: 'POST',
					data: {
						action: 'cpbpwc-delete-canvas',
						token: cpbpwc.data.token,
						product_id: productId,
					},
					success: function ( response ) {
						// Clean up localStorage
						if ( productId ) {
							localStorage.removeItem(
								'cpbpwc_design_' + productId
							);

							localStorage.removeItem(
								'cpbpwc_restored_' + productId
							);
						}

						// If cart was removed, update cart fragments before reload
						if (
							response &&
							response.data &&
							response.data.cart_removed &&
							typeof wc_add_to_cart_params !== 'undefined'
						) {
							$.ajax( {
								type: 'POST',
								url: wc_add_to_cart_params.wc_ajax_url
									.toString()
									.replace(
										'%%endpoint%%',
										'get_refreshed_fragments'
									),
								data: {
									time: Date.now(),
								},
								success: function ( fragments ) {
									if ( fragments && fragments.fragments ) {
										$.each(
											fragments.fragments,
											function ( key, value ) {
												$( key ).replaceWith( value );
											}
										);

										$( 'body' ).trigger(
											'wc_fragment_refresh'
										);

										$( 'body' ).trigger( 'wc_update_cart' );
									}
									// Reload page after updating fragments
									setTimeout( function () {
										location.reload();
									}, 300 );
								},
								error: function () {
									// Reload even if fragment update fails
									location.reload();
								},
							} );
						} else {
							// Reload page
							location.reload();
						}
					},
					error: function () {
						// Clean up localStorage even on error
						if ( productId ) {
							localStorage.removeItem(
								'cpbpwc_design_' + productId
							);

							localStorage.removeItem(
								'cpbpwc_restored_' + productId
							);
						}
						// Reload page
						location.reload();
					},
				} );
			}
		} );
	}
} );
