/**
 * Print-ready export: hi-res PNG / exact-size PDF.
 * Optional: exclude product mockup (design layers only).
 *
 * @package CustomProductBuilderProWC
 */
( function ( window, $ ) {
	'use strict';

	function getConfig() {
		if (
			typeof cpbpwc === 'undefined' ||
			! cpbpwc.data ||
			! cpbpwc.data.print_export
		) {
			return null;
		}
		return cpbpwc.data.print_export;
	}

	function isEnabled() {
		var cfg = getConfig();
		return !!( cfg && parseInt( cfg.enabled, 10 ) === 1 );
	}

	function shouldExcludeMockup() {
		var cfg = getConfig();
		return !!( cfg && parseInt( cfg.without_mockup, 10 ) === 1 );
	}

	// Transparent PNG: no white underlay, so white artwork stays visible.
	function isTransparent() {
		var cfg = getConfig();
		return !!( cfg && parseInt( cfg.transparent, 10 ) === 1 );
	}

	function i18n( key, fallback ) {
		if ( typeof cpbpwc !== 'undefined' && cpbpwc.i18n && cpbpwc.i18n[ key ] ) {
			return cpbpwc.i18n[ key ];
		}
		if (
			typeof cpbpwc !== 'undefined' &&
			cpbpwc.data &&
			cpbpwc.data.i18n &&
			cpbpwc.data.i18n[ key ]
		) {
			return cpbpwc.data.i18n[ key ];
		}
		return fallback || '';
	}

	function triggerDownload( dataUrl, filename ) {
		var link = document.createElement( 'a' );
		link.href = dataUrl;
		link.download = filename || 'print-design';
		document.body.appendChild( link );
		link.click();
		document.body.removeChild( link );
	}

	function findLayerHost() {
		var found = null;
		$(
			'.wrapper-memes-main, .cpbpwc-advance-builder, #product-designer, .cpbpwc-designer-shell, .cpbpwc-canvas-container, .amm_canvas'
		).each( function () {
			var $el = $( this );
			var h = $el.data( 'cpbpwcLayerHost' );
			if ( h ) {
				found = h;
				return false;
			}
			var $parent = $el.closest( 'div' );
			while ( $parent.length ) {
				h = $parent.data( 'cpbpwcLayerHost' );
				if ( h ) {
					found = h;
					return false;
				}
				$parent = $parent.parent();
				if ( $parent.is( 'body, html' ) ) {
					break;
				}
			}
			return true;
		} );
		return found;
	}

	/**
	 * True when canvas has almost no non-white ink (empty print file).
	 *
	 * @param {HTMLCanvasElement} canvas
	 * @return {boolean}
	 */
	function isCanvasVisuallyEmpty( canvas, byAlpha ) {
		if ( ! canvas || ! canvas.width || ! canvas.height ) {
			return true;
		}
		var ctx = canvas.getContext( '2d' );
		if ( ! ctx ) {
			return true;
		}
		var w = canvas.width;
		var h = canvas.height;
		var step = Math.max( 1, Math.floor( Math.min( w, h ) / 80 ) );
		var data;
		try {
			data = ctx.getImageData( 0, 0, w, h ).data;
		} catch ( err ) {
			return false;
		}
		var ink = 0;
		var samples = 0;
		var x;
		var y;
		var i;
		for ( y = 0; y < h; y += step ) {
			for ( x = 0; x < w; x += step ) {
				i = ( y * w + x ) * 4;
				samples++;
				if ( data[ i + 3 ] < 12 ) {
					continue;
				}
				// Transparent exports: any visible pixel counts, white included.
				if (
					byAlpha ||
					data[ i ] < 248 ||
					data[ i + 1 ] < 248 ||
					data[ i + 2 ] < 248
				) {
					ink++;
					if ( ink > 8 ) {
						return false;
					}
				}
			}
		}
		return samples > 0;
	}

	/**
	 * Crop a design-only canvas to its artwork (plus a small margin) so the
	 * artwork fills the print area instead of keeping its size on the product.
	 * Transparent canvases are cropped by alpha (white artwork counts);
	 * opaque ones (mockup stripped onto white) by non-white pixels.
	 *
	 * @param {HTMLCanvasElement} canvas Design-only canvas.
	 * @return {HTMLCanvasElement|null} Cropped canvas, or null to keep as is.
	 */
	function cropToArtwork( canvas ) {
		if ( ! canvas || ! canvas.width || ! canvas.height ) {
			return null;
		}
		var ctx = canvas.getContext( '2d' );
		if ( ! ctx ) {
			return null;
		}
		var w = canvas.width;
		var h = canvas.height;
		var data;
		try {
			data = ctx.getImageData( 0, 0, w, h ).data;
		} catch ( err ) {
			return null;
		}
		var cornerAlpha = Math.min(
			data[ 3 ],
			data[ ( w - 1 ) * 4 + 3 ],
			data[ ( ( h - 1 ) * w ) * 4 + 3 ],
			data[ ( h * w - 1 ) * 4 + 3 ]
		);
		var byAlpha = cornerAlpha < 12;
		var minX = w;
		var minY = h;
		var maxX = -1;
		var maxY = -1;
		var x;
		var y;
		var i;
		var ink;
		for ( y = 0; y < h; y++ ) {
			for ( x = 0; x < w; x++ ) {
				i = ( y * w + x ) * 4;
				if ( byAlpha ) {
					ink = data[ i + 3 ] > 12;
				} else {
					ink =
						data[ i + 3 ] > 12 &&
						( data[ i ] < 245 ||
							data[ i + 1 ] < 245 ||
							data[ i + 2 ] < 245 );
				}
				if ( ink ) {
					if ( x < minX ) {
						minX = x;
					}
					if ( x > maxX ) {
						maxX = x;
					}
					if ( y < minY ) {
						minY = y;
					}
					if ( y > maxY ) {
						maxY = y;
					}
				}
			}
		}
		if ( maxX < minX || maxY < minY ) {
			return null;
		}
		var pad = Math.round( Math.max( w, h ) * 0.02 );
		minX = Math.max( 0, minX - pad );
		minY = Math.max( 0, minY - pad );
		maxX = Math.min( w - 1, maxX + pad );
		maxY = Math.min( h - 1, maxY + pad );
		var cw = maxX - minX + 1;
		var ch = maxY - minY + 1;
		if ( cw >= w && ch >= h ) {
			return null;
		}
		var out = document.createElement( 'canvas' );
		out.width = cw;
		out.height = ch;
		var octx = out.getContext( '2d' );
		if ( ! octx ) {
			return null;
		}
		octx.drawImage( canvas, minX, minY, cw, ch, 0, 0, cw, ch );
		return out;
	}

	/**
	 * Strip the product mockup from the live design canvas (fallback only).
	 * Keeps artwork in transparent holes + artwork drawn on top of the product.
	 * Note: cannot recover clipart fully covered by opaque mockup — use
	 * exportDesignOnlyCanvas for that.
	 *
	 * @param {HTMLCanvasElement} sourceCanvas Live builder canvas.
	 * @return {HTMLCanvasElement|null}
	 */
	function stripMockupFromCanvas( sourceCanvas ) {
		if ( ! sourceCanvas || ! sourceCanvas.width || ! sourceCanvas.height ) {
			return null;
		}
		var host = findLayerHost();
		if ( ! host || typeof host.getCanvasInfo !== 'function' ) {
			return null;
		}
		var info = host.getCanvasInfo();
		var productImg = info && info.img ? info.img : null;
		if ( ! productImg || ! productImg.complete || ! productImg.naturalWidth ) {
			return null;
		}

		var w = sourceCanvas.width;
		var h = sourceCanvas.height;

		var full = document.createElement( 'canvas' );
		full.width = w;
		full.height = h;
		var fctx = full.getContext( '2d' );
		if ( ! fctx ) {
			return null;
		}
		fctx.drawImage( sourceCanvas, 0, 0 );

		var prod = document.createElement( 'canvas' );
		prod.width = w;
		prod.height = h;
		var pctx = prod.getContext( '2d' );
		if ( ! pctx ) {
			return null;
		}
		pctx.clearRect( 0, 0, w, h );
		pctx.drawImage(
			productImg,
			0,
			0,
			productImg.naturalWidth || productImg.width,
			productImg.naturalHeight || productImg.height,
			0,
			0,
			w,
			h
		);

		var out = document.createElement( 'canvas' );
		out.width = w;
		out.height = h;
		var octx = out.getContext( '2d' );
		if ( ! octx ) {
			return null;
		}
		if ( ! isTransparent() ) {
			octx.fillStyle = '#ffffff';
			octx.fillRect( 0, 0, w, h );
		}

		var fullData = fctx.getImageData( 0, 0, w, h );
		var prodData = pctx.getImageData( 0, 0, w, h );
		var outData = octx.getImageData( 0, 0, w, h );
		var fd = fullData.data;
		var pd = prodData.data;
		var od = outData.data;
		var i;
		var keep;
		var dr;
		var dg;
		var db;
		// Higher threshold avoids anti-aliased mockup edge ghosts.
		var diffThresh = 72;

		for ( i = 0; i < fd.length; i += 4 ) {
			keep = false;
			if ( pd[ i + 3 ] < 24 ) {
				// Transparent mockup hole — keep whatever shows through (design behind).
				if ( fd[ i + 3 ] > 8 ) {
					keep = true;
				}
			} else {
				// Opaque mockup — keep pixels that clearly differ (design on top).
				dr = Math.abs( fd[ i ] - pd[ i ] );
				dg = Math.abs( fd[ i + 1 ] - pd[ i + 1 ] );
				db = Math.abs( fd[ i + 2 ] - pd[ i + 2 ] );
				if (
					dr + dg + db > diffThresh ||
					Math.abs( fd[ i + 3 ] - pd[ i + 3 ] ) > diffThresh
				) {
					keep = true;
				}
			}
			if ( keep ) {
				od[ i ] = fd[ i ];
				od[ i + 1 ] = fd[ i + 1 ];
				od[ i + 2 ] = fd[ i + 2 ];
				od[ i + 3 ] = 255;
			}
		}

		octx.putImageData( outData, 0, 0 );
		return out;
	}

	/**
	 * Fallback: rebuild design layers only via layer host.
	 *
	 * @return {HTMLCanvasElement|null}
	 */
	function getDesignOnlyCanvas() {
		var host = findLayerHost();
		if ( host && typeof host.exportDesignOnlyCanvas === 'function' ) {
			try {
				return host.exportDesignOnlyCanvas() || null;
			} catch ( err ) {
				return null;
			}
		}
		return null;
	}

	/**
	 * Resolve the canvas used for download/print.
	 * When excluding mockup: paint design layers only first (keeps clipart that
	 * sits behind the product). Pixel-diff strip is a last resort — it cannot
	 * recover artwork covered by opaque mockup pixels.
	 *
	 * @param {HTMLCanvasElement} fallback Visible builder canvas.
	 * @return {HTMLCanvasElement}
	 */
	function resolveSourceCanvas( fallback ) {
		if ( ! shouldExcludeMockup() ) {
			return fallback;
		}

		var designOnly = getDesignOnlyCanvas();
		if ( designOnly && ! isCanvasVisuallyEmpty( designOnly, isTransparent() ) ) {
			return designOnly;
		}

		var stripped = stripMockupFromCanvas( fallback );
		if ( stripped && ! isCanvasVisuallyEmpty( stripped, isTransparent() ) ) {
			return stripped;
		}

		if ( designOnly ) {
			return designOnly;
		}
		if ( stripped ) {
			return stripped;
		}
		return fallback;
	}

	/**
	 * Upscale the visible design canvas to configured print pixels.
	 *
	 * @param {HTMLCanvasElement} sourceCanvas Display canvas.
	 * @return {HTMLCanvasElement|null}
	 */
	function renderPrintCanvas( sourceCanvas ) {
		var cfg = getConfig();
		if ( ! cfg || ! sourceCanvas ) {
			return null;
		}

		var w = parseInt( cfg.px_width, 10 ) || 0;
		var h = parseInt( cfg.px_height, 10 ) || 0;
		if ( w < 1 || h < 1 ) {
			return null;
		}

		var off = document.createElement( 'canvas' );
		off.width = w;
		off.height = h;
		var ctx = off.getContext( '2d' );
		if ( ! ctx ) {
			return null;
		}

		ctx.imageSmoothingEnabled = true;
		if ( 'imageSmoothingQuality' in ctx ) {
			ctx.imageSmoothingQuality = 'high';
		}

		// White underlay so transparent areas print cleanly, unless the
		// store asked for a transparent PNG (e.g. white art for dark fabric).
		if ( ! isTransparent() ) {
			ctx.fillStyle = '#ffffff';
			ctx.fillRect( 0, 0, w, h );
		}

		// Fit the design inside the print area without changing its
		// proportions (stretching sheared text and artwork), centred.
		var srcW = sourceCanvas.width || w;
		var srcH = sourceCanvas.height || h;
		var scale = Math.min( w / srcW, h / srcH );
		var drawW = Math.round( srcW * scale );
		var drawH = Math.round( srcH * scale );
		ctx.drawImage(
			sourceCanvas,
			Math.round( ( w - drawW ) / 2 ),
			Math.round( ( h - drawH ) / 2 ),
			drawW,
			drawH
		);
		return off;
	}

	function requestPdf( imageDataUrl, filename ) {
		var cfg = getConfig();
		var ajaxUrl =
			( cpbpwc.data && cpbpwc.data.ajaxurl ) ||
			( typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php' );

		return $.ajax( {
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'cpbpwc_generate_print_pdf',
				security: cpbpwc.data ? cpbpwc.data.token : '',
				product_id:
					cpbpwc.data && cpbpwc.data.product_id
						? cpbpwc.data.product_id
						: 0,
				image: imageDataUrl,
				width_mm: cfg.width_mm,
				height_mm: cfg.height_mm,
			},
		} ).then( function ( response ) {
			if ( ! response || ! response.success || ! response.data || ! response.data.pdf ) {
				return $.Deferred()
					.reject(
						( response &&
							response.data &&
							response.data.message ) ||
							i18n(
								'printExportFailedText',
								'Could not create the print file. Please try again.'
							)
					)
					.promise();
			}
			triggerDownload(
				response.data.pdf,
				filename || response.data.filename || 'print-design.pdf'
			);
			return response.data;
		} );
	}

	/**
	 * Download print-ready file from a canvas element.
	 *
	 * @param {HTMLCanvasElement} sourceCanvas
	 * @param {string}            baseName
	 * @return {jQuery.Promise}
	 */
	function downloadFromCanvas( sourceCanvas, baseName ) {
		var cfg = getConfig();
		if ( ! isEnabled() || ! cfg ) {
			return $.Deferred().reject( 'disabled' ).promise();
		}

		var resolved = resolveSourceCanvas( sourceCanvas );
		// Design-only files: trim to the artwork so it fills the print area.
		if ( shouldExcludeMockup() ) {
			resolved = cropToArtwork( resolved ) || resolved;
		}
		var printCanvas = renderPrintCanvas( resolved );
		if ( ! printCanvas ) {
			return $.Deferred()
				.reject(
					i18n(
						'printExportFailedText',
						'Could not create the print file. Please try again.'
					)
				)
				.promise();
		}

		if ( shouldExcludeMockup() && isCanvasVisuallyEmpty( printCanvas, isTransparent() ) ) {
			return $.Deferred()
				.reject(
					i18n(
						'printExportEmptyDesignText',
						'Nothing to export without the mockup. Add clipart or text first, then download again.'
					)
				)
				.promise();
		}

		var safeName = ( baseName || 'design' )
			.toString()
			.replace( /[^\w\-]+/g, '_' )
			.replace( /^_+|_+$/g, '' );
		if ( ! safeName ) {
			safeName = 'design';
		}
		if ( shouldExcludeMockup() ) {
			safeName += '-print-design';
		}

		// PDFs embed a JPEG (no transparency), so transparent exports stay PNG.
		var wantPdf = parseInt( cfg.pdf, 10 ) === 1 && ! isTransparent();
		if ( wantPdf ) {
			var jpegUrl = printCanvas.toDataURL( 'image/jpeg', 0.95 );
			return requestPdf( jpegUrl, safeName + '.pdf' );
		}

		var pngUrl = printCanvas.toDataURL( 'image/png' );
		triggerDownload( pngUrl, safeName + '.png' );
		return $.Deferred().resolve( { png: pngUrl } ).promise();
	}

	window.cpbpwcPrintExport = {
		isEnabled: isEnabled,
		getConfig: getConfig,
		shouldExcludeMockup: shouldExcludeMockup,
		isTransparent: isTransparent,
		getDesignOnlyCanvas: getDesignOnlyCanvas,
		stripMockupFromCanvas: stripMockupFromCanvas,
		resolveSourceCanvas: resolveSourceCanvas,
		downloadFromCanvas: downloadFromCanvas,
		renderPrintCanvas: renderPrintCanvas,
	};
} )( window, jQuery );
