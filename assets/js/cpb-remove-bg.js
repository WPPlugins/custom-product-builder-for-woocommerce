/**
 * Client-side background removal helper (@imgly/background-removal).
 *
 * Loads lazily on button click only — never on page load — to avoid freezing.
 *
 * @package CustomProductBuilderProWC
 */
( function ( window, $ ) {
	'use strict';

	var LIB_VERSION = '1.5.5';
	var LIB_URLS = [
		'https://cdn.jsdelivr.net/npm/@imgly/background-removal@' +
			LIB_VERSION +
			'/+esm',
		'https://esm.sh/@imgly/background-removal@' + LIB_VERSION,
	];
	var PUBLIC_PATH =
		'https://staticimgly.com/@imgly/background-removal-data/' +
		LIB_VERSION +
		'/dist/';
	// Keep inference light for browser CPU.
	var MAX_INPUT_EDGE = 640;
	var LOAD_TIMEOUT_MS = 90000;
	var RUN_TIMEOUT_MS = 180000;
	var BLOB_TIMEOUT_MS = 20000;
	var SLIDE_MS = 1100;

	var removeBackgroundFn = null;
	var loadPromise = null;
	var libGeneration = 0;

	function isNetworkError( err ) {
		var msg = String( ( err && err.message ) || err || '' );
		return /fetch|network|load failed/i.test( msg );
	}

	function resetLibrary() {
		removeBackgroundFn = null;
		loadPromise = null;
		libGeneration++;
	}

	function getI18n( key, fallback ) {
		if (
			typeof cpbpwc !== 'undefined' &&
			cpbpwc.i18n &&
			cpbpwc.i18n[ key ]
		) {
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
		return fallback;
	}

	function withTimeout( promise, ms, message ) {
		var settled = false;
		return new Promise( function ( resolve, reject ) {
			var timer = window.setTimeout( function () {
				if ( settled ) {
					return;
				}
				settled = true;
				reject( new Error( message || 'Timed out' ) );
			}, ms );

			promise.then(
				function ( value ) {
					if ( settled ) {
						return;
					}
					settled = true;
					window.clearTimeout( timer );
					resolve( value );
				},
				function ( err ) {
					if ( settled ) {
						return;
					}
					settled = true;
					window.clearTimeout( timer );
					reject( err );
				}
			);
		} );
	}

	function nextFrame() {
		return new Promise( function ( resolve ) {
			var done = false;
			var finish = function () {
				if ( ! done ) {
					done = true;
					window.setTimeout( resolve, 0 );
				}
			};
			window.requestAnimationFrame( finish );
			// Background tabs get no animation frames; don't stall there.
			window.setTimeout( finish, 100 );
		} );
	}

	function loadViaModuleScript( url ) {
		return new Promise( function ( resolve, reject ) {
			var callbackName =
				'__cpbpwcRemoveBgReady_' + String( Date.now() );
			var rejected = false;
			var script;

			window[ callbackName ] = function ( mod ) {
				try {
					delete window[ callbackName ];
				} catch ( e ) {
					window[ callbackName ] = undefined;
				}
				if ( script && script.parentNode ) {
					script.parentNode.removeChild( script );
				}
				resolve( mod );
			};

			script = document.createElement( 'script' );
			script.type = 'module';
			script.textContent =
				'import * as mod from "' +
				url +
				'";\n' +
				'window["' +
				callbackName +
				'"](mod);';
			script.onerror = function () {
				if ( rejected ) {
					return;
				}
				rejected = true;
				try {
					delete window[ callbackName ];
				} catch ( e2 ) {
					window[ callbackName ] = undefined;
				}
				reject(
					new Error( 'Failed to load background removal module' )
				);
			};
			document.head.appendChild( script );
		} );
	}

	function importFromUrl( url ) {
		var importAttempt;
		try {
			importAttempt = import( /* webpackIgnore: true */ url );
		} catch ( importErr ) {
			importAttempt = Promise.reject( importErr );
		}
		return importAttempt.catch( function () {
			return loadViaModuleScript( url );
		} );
	}

	function importLibrarySequentially( index ) {
		index = index || 0;
		if ( index >= LIB_URLS.length ) {
			return Promise.reject(
				new Error( 'Could not load background removal library' )
			);
		}
		var url = LIB_URLS[ index ];
		// After a failed run, load a fresh module instance: the library keeps
		// a failed model download cached and would fail instantly otherwise.
		if ( libGeneration ) {
			url +=
				( url.indexOf( '?' ) === -1 ? '?' : '&' ) +
				'cpbretry=' +
				libGeneration;
		}
		return importFromUrl( url ).catch( function ( err ) {
			if ( window.console && console.warn ) {
				console.warn(
					'[CPB Remove BG] CDN failed:',
					LIB_URLS[ index ],
					err
				);
			}
			return importLibrarySequentially( index + 1 );
		} );
	}

	function resolveRemoveFn( mod ) {
		if ( ! mod ) {
			return null;
		}
		if ( typeof mod === 'function' ) {
			return mod;
		}
		if ( typeof mod.default === 'function' ) {
			return mod.default;
		}
		if ( typeof mod.removeBackground === 'function' ) {
			return mod.removeBackground;
		}
		return null;
	}

	function getDefaultConfig( onProgress, useWorker ) {
		return {
			debug: false,
			device: 'cpu',
			model: 'isnet_quint8',
			// Prefer worker so the page stays responsive.
			proxyToWorker: useWorker !== false,
			publicPath: PUBLIC_PATH,
			output: {
				format: 'image/png',
				quality: 0.85,
			},
			progress:
				typeof onProgress === 'function' ? onProgress : undefined,
		};
	}

	function loadLibrary( onProgress ) {
		if ( removeBackgroundFn ) {
			return Promise.resolve( removeBackgroundFn );
		}
		if ( loadPromise ) {
			return loadPromise;
		}

		if ( typeof onProgress === 'function' ) {
			onProgress( 'library', 0, 1 );
		}

		loadPromise = withTimeout(
			importLibrarySequentially( 0 ),
			LOAD_TIMEOUT_MS,
			'Loading background removal library timed out'
		)
			.then( function ( mod ) {
				removeBackgroundFn = resolveRemoveFn( mod );
				if ( ! removeBackgroundFn ) {
					throw new Error(
						'Background removal module missing export'
					);
				}
				if ( typeof onProgress === 'function' ) {
					onProgress( 'library', 1, 1 );
				}
				return removeBackgroundFn;
			} )
			.catch( function ( err ) {
				loadPromise = null;
				throw err;
			} );

		return loadPromise;
	}

	function isSameOriginUrl( src ) {
		if ( ! src ) {
			return false;
		}
		try {
			return (
				new URL( src, window.location.href ).origin ===
				window.location.origin
			);
		} catch ( err ) {
			return false;
		}
	}

	function dataUrlToBlob( dataUrl ) {
		var parts = String( dataUrl ).split( ',' );
		var header = parts[ 0 ] || '';
		var body = parts[ 1 ] || '';
		var mimeMatch = header.match( /:(.*?);/ );
		var mime = ( mimeMatch && mimeMatch[ 1 ] ) || 'image/jpeg';
		var binary = window.atob( body );
		var len = binary.length;
		var bytes = new Uint8Array( len );
		for ( var i = 0; i < len; i++ ) {
			bytes[ i ] = binary.charCodeAt( i );
		}
		return new Blob( [ bytes ], { type: mime } );
	}

	function canvasToJpegBlob( canvas ) {
		return new Promise( function ( resolve, reject ) {
			var finish = function ( blob ) {
				if ( ! blob ) {
					reject( new Error( 'Could not encode image blob' ) );
					return;
				}
				resolve( blob );
			};

			try {
				if ( typeof canvas.toBlob === 'function' ) {
					var settled = false;
					var timer = window.setTimeout( function () {
						if ( settled ) {
							return;
						}
						settled = true;
						try {
							finish(
								dataUrlToBlob(
									canvas.toDataURL( 'image/jpeg', 0.82 )
								)
							);
						} catch ( err ) {
							reject( err );
						}
					}, 4000 );
					canvas.toBlob(
						function ( blob ) {
							if ( settled ) {
								return;
							}
							settled = true;
							window.clearTimeout( timer );
							finish( blob );
						},
						'image/jpeg',
						0.82
					);
					return;
				}
				finish( dataUrlToBlob( canvas.toDataURL( 'image/jpeg', 0.82 ) ) );
			} catch ( err ) {
				reject( err );
			}
		} );
	}

	function encodeLoadedImage( img ) {
		var w = img.naturalWidth || img.width || 0;
		var h = img.naturalHeight || img.height || 0;
		if ( ! w || ! h ) {
			return Promise.reject( new Error( 'Image has no dimensions' ) );
		}

		var scale = Math.min( 1, MAX_INPUT_EDGE / Math.max( w, h ) );
		var tw = Math.max( 1, Math.round( w * scale ) );
		var th = Math.max( 1, Math.round( h * scale ) );
		var canvas = document.createElement( 'canvas' );
		canvas.width = tw;
		canvas.height = th;
		var ctx = canvas.getContext( '2d' );
		ctx.drawImage( img, 0, 0, tw, th );
		return canvasToJpegBlob( canvas );
	}

	function loadImageFromSrc( src ) {
		return new Promise( function ( resolve, reject ) {
			if ( ! src ) {
				reject( new Error( 'Invalid image source' ) );
				return;
			}

			var img = new window.Image();
			img.onload = function () {
				resolve( img );
			};
			img.onerror = function () {
				reject( new Error( 'Could not load image for processing' ) );
			};

			// Same-origin WordPress media often has no CORS headers.
			// Setting crossOrigin there can hang onload/onerror via cache mismatch.
			if ( /^https?:/i.test( src ) && ! isSameOriginUrl( src ) ) {
				img.crossOrigin = 'anonymous';
			}
			img.src = src;
		} );
	}

	function imageToBlob( imageSource ) {
		if ( imageSource instanceof Blob ) {
			return Promise.resolve( imageSource );
		}

		var src = '';
		if ( typeof imageSource === 'string' ) {
			src = imageSource;
		} else if ( imageSource && imageSource.src ) {
			src = imageSource.src;
		}

		if (
			imageSource &&
			imageSource.complete &&
			( imageSource.naturalWidth || imageSource.width )
		) {
			return encodeLoadedImage( imageSource ).catch( function () {
				return loadImageFromSrc( src ).then( encodeLoadedImage );
			} );
		}

		return loadImageFromSrc( src ).then( encodeLoadedImage );
	}

	function runRemove( removeBackground, blob, onProgress ) {
		// Run on the main thread. The library's worker mode failed to start
		// ("worker not ready" / "Failed to fetch") or hung, and a failed worker
		// run could also break the main-thread fallback. Input is capped at
		// MAX_INPUT_EDGE, so the main-thread pass is only a short pause.
		return removeBackground( blob, getDefaultConfig( onProgress, false ) );
	}

	function getCanvasHost( $root ) {
		if ( ! $ || ! $root || ! $root.length ) {
			return null;
		}
		// Prefer the actual product canvas box. In advanced builder
		var $host = $root.find( '.wrapper_canvas' ).first();
		if ( ! $host.length ) {
			$host = $root.find( '#wrapper_canvas_background' ).first();
		}
		if ( ! $host.length ) {
			$host = $root.find( '.wrapper_canvas_background' ).first();
		}
		return $host.length ? $host : null;
	}

	function ensureOverlay( $host ) {
		var $overlay = $host.children( '.cpb-remove-bg-overlay' );
		if ( $overlay.length ) {
			return $overlay;
		}

		$overlay = $(
			'<div class="cpb-remove-bg-overlay" aria-live="polite" aria-busy="true">' +
				'<div class="cpb-remove-bg-overlay-dim"></div>' +
				'<div class="cpb-remove-bg-sparkles" aria-hidden="true">' +
				'<span></span><span></span><span></span><span></span><span></span><span></span>' +
				'</div>' +
				'<div class="cpb-remove-bg-overlay-copy">' +
				'<div class="cpb-remove-bg-overlay-title"></div>' +
				'<div class="cpb-remove-bg-overlay-sub"></div>' +
				'</div>' +
				'<div class="cpb-remove-bg-reveal" style="display:none;">' +
				'<div class="cpb-remove-bg-reveal-after"></div>' +
				'<div class="cpb-remove-bg-reveal-before"></div>' +
				'<div class="cpb-remove-bg-reveal-handle" aria-hidden="true"></div>' +
				'</div>' +
				'</div>'
		);
		var pos = ( $host.css( 'position' ) || '' ).toLowerCase();
		if ( ! pos || pos === 'static' ) {
			$host.css( 'position', 'relative' );
		}
		$host.append( $overlay );
		return $overlay;
	}

	function resolveOverlayHost( $root, $hostOverride ) {
		if ( $hostOverride && $hostOverride.length ) {
			return $hostOverride.first();
		}
		return getCanvasHost( $root );
	}

	window.cpbpwcShowRemoveBgOverlay = function (
		$root,
		title,
		sub,
		$hostOverride
	) {
		if ( ! $ ) {
			return;
		}
		var $host = resolveOverlayHost( $root, $hostOverride );
		if ( ! $host ) {
			return;
		}
		var $overlay = ensureOverlay( $host );
		$overlay
			.removeClass( 'is-revealing is-done' )
			.addClass( 'is-processing' )
			.show();
		$overlay.find( '.cpb-remove-bg-reveal' ).hide();
		$overlay
			.find( '.cpb-remove-bg-sparkles, .cpb-remove-bg-overlay-copy' )
			.show();
		$overlay
			.find( '.cpb-remove-bg-overlay-title' )
			.text(
				title ||
					getI18n(
						'removeBackgroundWorkingText',
						'Removing background…'
					)
			);
		$overlay.find( '.cpb-remove-bg-overlay-sub' ).text( sub || '' );
	};

	window.cpbpwcUpdateRemoveBgOverlay = function (
		$root,
		title,
		sub,
		$hostOverride
	) {
		if ( ! $ ) {
			return;
		}
		var $host = resolveOverlayHost( $root, $hostOverride );
		if ( ! $host ) {
			return;
		}
		var $overlay = $host.children( '.cpb-remove-bg-overlay' );
		if ( ! $overlay.length ) {
			return;
		}
		if ( title ) {
			$overlay.find( '.cpb-remove-bg-overlay-title' ).text( title );
		}
		if ( typeof sub === 'string' ) {
			$overlay.find( '.cpb-remove-bg-overlay-sub' ).text( sub );
		}
	};

	window.cpbpwcHideRemoveBgOverlay = function ( $root, $hostOverride ) {
		if ( ! $ ) {
			return;
		}
		var $host = resolveOverlayHost( $root, $hostOverride );
		if ( $host ) {
			$host.children( '.cpb-remove-bg-overlay' ).remove();
		}
		if ( $root && $root.length && ! ( $hostOverride && $hostOverride.length ) ) {
			$root
				.find(
					'.wrapper_canvas > .cpb-remove-bg-overlay, #wrapper_canvas_background > .cpb-remove-bg-overlay'
				)
				.remove();
		}
	};

	window.cpbpwcPlayRemoveBgSlideReveal = function (
		$root,
		beforeSrc,
		afterBlob,
		done
	) {
		if ( ! $ || ! afterBlob ) {
			if ( typeof done === 'function' ) {
				done();
			}
			return;
		}
		var $host = getCanvasHost( $root );
		if ( ! $host ) {
			if ( typeof done === 'function' ) {
				done();
			}
			return;
		}

		var $overlay = ensureOverlay( $host );
		var afterUrl = URL.createObjectURL( afterBlob );
		var finished = false;
		var finish = function () {
			if ( finished ) {
				return;
			}
			finished = true;
			URL.revokeObjectURL( afterUrl );
			$overlay.remove();
			if ( typeof done === 'function' ) {
				done();
			}
		};

		$overlay
			.removeClass( 'is-processing' )
			.addClass( 'is-revealing' )
			.show();
		$overlay
			.find( '.cpb-remove-bg-sparkles, .cpb-remove-bg-overlay-copy' )
			.hide();

		var $reveal = $overlay.find( '.cpb-remove-bg-reveal' ).show();
		var $after = $reveal.find( '.cpb-remove-bg-reveal-after' );
		var $before = $reveal.find( '.cpb-remove-bg-reveal-before' );
		var $handle = $reveal.find( '.cpb-remove-bg-reveal-handle' );

		$after.css( {
			backgroundImage: 'url("' + afterUrl + '")',
		} );
		$before.css( {
			backgroundImage: 'url("' + beforeSrc + '")',
			clipPath: 'inset(0 0 0 0)',
			webkitClipPath: 'inset(0 0 0 0)',
		} );
		$handle.css( 'left', '0%' );

		window.requestAnimationFrame( function () {
			$reveal.addClass( 'is-animating' );
			$before.css( {
				clipPath: 'inset(0 0 0 100%)',
				webkitClipPath: 'inset(0 0 0 100%)',
				transition:
					'clip-path ' +
					SLIDE_MS +
					'ms cubic-bezier(0.4, 0, 0.2, 1)',
			} );
			$handle.css( {
				left: '100%',
				transition:
					'left ' + SLIDE_MS + 'ms cubic-bezier(0.4, 0, 0.2, 1)',
			} );
		} );

		window.setTimeout( finish, SLIDE_MS + 80 );
	};

	/**
	 * Remove background from an image source.
	 * Heavy work starts only after a paint frame so the overlay can show first.
	 *
	 * @param {ImageBitmapSource|string|Blob|HTMLImageElement} imageSource Image input.
	 * @param {Function=} onProgress Optional progress callback (key, current, total).
	 * @return {Promise<Blob>} PNG blob with transparent background.
	 */
	window.cpbpwcRemoveBackgroundFromImage = function (
		imageSource,
		onProgress
	) {
		return removeBackgroundAttempt( imageSource, onProgress ).catch(
			function ( err ) {
				if ( ! isNetworkError( err ) ) {
					throw err;
				}
				// A model download dropped: retry once with a fresh library.
				if ( window.console && console.warn ) {
					console.warn(
						'[CPB Remove BG] Download failed, retrying once:',
						err
					);
				}
				resetLibrary();
				return removeBackgroundAttempt( imageSource, onProgress );
			}
		);
	};

	function removeBackgroundAttempt( imageSource, onProgress ) {
		return nextFrame()
			.then( function () {
				return loadLibrary( onProgress );
			} )
			.then( function ( removeBackground ) {
				return nextFrame().then( function () {
					return withTimeout(
						imageToBlob( imageSource ),
						BLOB_TIMEOUT_MS,
						'Could not prepare image for background removal'
					).then( function ( blob ) {
						if ( typeof onProgress === 'function' ) {
							onProgress( 'prepare', 1, 1 );
						}
						return nextFrame().then( function () {
							return withTimeout(
								runRemove(
									removeBackground,
									blob,
									onProgress
								),
								RUN_TIMEOUT_MS,
								'Background removal timed out. Please try a smaller image.'
							);
						} );
					} );
				} );
			} )
			.catch( function ( err ) {
				if ( window.console && console.error ) {
					console.error( '[CPB Remove BG]', err );
				}
				throw err;
			} );
	}

	// Intentionally NO page-load preload/warmup — that froze the tab.
	window.cpbpwcPreloadRemoveBackground = function () {
		// no-op kept for API compatibility
	};

	window.cpbpwcRemoveBackgroundI18n = {
		label: function () {
			return getI18n( 'removeBackgroundText', 'Remove BG' );
		},
		working: function () {
			return getI18n(
				'removeBackgroundWorkingText',
				'Removing background…'
			);
		},
		failed: function () {
			return getI18n(
				'removeBackgroundFailedText',
				'Could not remove the background. Please try again.'
			);
		},
		loading: function () {
			return getI18n(
				'removeBackgroundLoadingText',
				'Preparing…'
			);
		},
	};

	window.cpbpwcIsRemoveBackgroundEnabled = function () {
		if (
			typeof cpbpwc === 'undefined' ||
			! cpbpwc.data ||
			! cpbpwc.data.settings
		) {
			return false;
		}
		var settings = cpbpwc.data.settings;
		var addBg = settings.add_background_image;
		if (
			addBg !== 1 &&
			addBg !== '1' &&
			addBg !== true &&
			addBg !== 'yes'
		) {
			return false;
		}
		var val = settings.remove_background;
		return (
			val === 1 ||
			val === '1' ||
			val === true ||
			val === 'yes'
		);
	};

	window.cpbpwcIsClipartRemoveBackgroundEnabled = function () {
		if (
			typeof cpbpwc === 'undefined' ||
			! cpbpwc.data ||
			! cpbpwc.data.settings
		) {
			return false;
		}
		var val = cpbpwc.data.settings.remove_background_clipart;
		return (
			val === 1 ||
			val === '1' ||
			val === true ||
			val === 'yes'
		);
	};

	// Show the toolbar button for template backgrounds and for customer
	// photos, so customers can find the feature before adding an image.
	window.cpbpwcShouldShowToolbarRemoveBg = function () {
		return (
			window.cpbpwcIsRemoveBackgroundEnabled() ||
			window.cpbpwcIsClipartRemoveBackgroundEnabled()
		);
	};
} )( window, window.jQuery );
