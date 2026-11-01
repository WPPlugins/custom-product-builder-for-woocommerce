/**
 * Front script for Custom Product Builder for WooCommerce
 */
jQuery( document ).ready( function ( $ ) {
	/**
	 * Fallback: never leave skeleton visible if builder scripts fail to boot.
	 */
	function cpbwcFinishDesignerShell() {
		$( '.cpbwc-main-designer-container' )
			.addClass( 'cpbwc-designer-ready' )
			.removeClass( 'cpbwc-is-loading' );
	}

	if ( $( '.cpbwc-designer-skeleton' ).length ) {
		setTimeout( function () {
			$( '.cpbwc-designer-skeleton' ).remove();
			cpbwcFinishDesignerShell();
		}, 10000 );
	}

	/**
	 * Initialize the builder
	 */
	if (
		( $( '#product-designer' ).length > 0 || $( '.cpbwc-design-preview-mode' ).length > 0 ) &&
		typeof cpbwc !== 'undefined'
	) {
		var $designer = $( '#product-designer' );
		var initialized = false;
		var shellReady = false;
		var designerLayoutDone = false;
		var skeletonHidden = false;
		var skeletonShownAt = 0;
		var skeletonMinDisplayMs = 350;

		/**
		 * Show skeleton overlay (positioned above designer until fully loaded).
		 */
		function revealSkeleton() {
			if ( skeletonHidden ) {
				return;
			}
			var $skeleton = $( '.cpbwc-designer-skeleton' );
			if ( $skeleton.length && ! $skeleton.hasClass( 'cpbwc-skeleton-active' ) ) {
				$skeleton
					.addClass( 'cpbwc-skeleton-active' )
					.css( { opacity: '', visibility: '', 'pointer-events': '' } );
				skeletonShownAt = Date.now();
			}
		}

		function showDesignerSkeletonEarly() {
			var $container = $( '.cpbwc-main-designer-container' ).first();
			if ( ! $container.length || ! $container.find( '.cpbwc-designer-skeleton' ).length ) {
				return;
			}
			$container.addClass( 'cpbwc-shell-ready' );
			revealSkeleton();
		}

		/**
		 * Mark designer shell ready and tear down skeleton.
		 */
		function finishDesignerReady() {
			cpbwcFinishDesignerShell();
		}

		/**
		 * Hide the designer skeleton overlay.
		 */
		function hideDesignerSkeleton() {
			if ( skeletonHidden ) {
				return;
			}

			var tearDown = function () {
				if ( skeletonHidden ) {
					return;
				}
				skeletonHidden = true;

				var $skeleton = $( '.cpbwc-designer-skeleton' );
				if ( ! $skeleton.length ) {
					finishDesignerReady();
					return;
				}

				$skeleton
					.removeClass( 'cpbwc-skeleton-active' )
					.addClass( 'cpbwc-skeleton-hiding' );
				setTimeout( function () {
					$skeleton.remove();
					finishDesignerReady();
				}, 260 );
			};

			if ( ! skeletonShownAt ) {
				tearDown();
				return;
			}

			var elapsed = Date.now() - skeletonShownAt;
			var wait = Math.max( 0, skeletonMinDisplayMs - elapsed );
			setTimeout( tearDown, wait );
		}

		/**
		 * Whether the designer UI has finished rendering.
		 */
		function isDesignerReady() {
			var $root = $( '.cpbwc-main-designer-container' ).first().find( '#product-designer' );
			if ( ! $root.length ) {
				$root = $( '#product-designer' ).first();
			}

			return $root.hasClass( 'amm_loaded' ) || $root.hasClass( 'cpbwc-empty-designer' );
		}

		/**
		 * Watch for designer ready state and hide skeleton.
		 */
		function watchDesignerReady() {
			if ( isDesignerReady() ) {
				layoutDesigner( true );
				hideDesignerSkeleton();
				return;
			}

			var $container = $( '.cpbwc-main-designer-container' ).first();
			var observeTarget = $container.find( '#product-designer' )[ 0 ] || $container[ 0 ];

			if ( observeTarget ) {
				var loadObserver = new MutationObserver( function () {
					if ( isDesignerReady() ) {
						layoutDesigner( true );
						hideDesignerSkeleton();
						loadObserver.disconnect();
					}
				} );
				loadObserver.observe( observeTarget, {
					attributes: true,
					attributeFilter: [ 'class' ],
					childList: false,
					subtree: false,
				} );
			}

			var readyCheck = setInterval( function () {
				if ( isDesignerReady() ) {
					layoutDesigner( true );
					hideDesignerSkeleton();
					clearInterval( readyCheck );
				}
			}, 150 );

			setTimeout( function () {
				clearInterval( readyCheck );
				hideDesignerSkeleton();
			}, 8000 );
		}

		/**
		 * After the shell is in the gallery column, reveal skeleton or wait for content.
		 */
		function markShellReady() {
			if ( shellReady ) {
				return;
			}
			shellReady = true;

			var $container = $( '.cpbwc-main-designer-container' ).first();
			$container.addClass( 'cpbwc-shell-ready' );

			revealSkeleton();

			var $staticDesignImg = $( '#cpbwc-designed-static-img' );
			if ( $staticDesignImg.length ) {
				if ( $staticDesignImg[ 0 ].complete ) {
					hideDesignerSkeleton();
				} else {
					$staticDesignImg.on( 'load error', hideDesignerSkeleton );
				}
			} else {
				watchDesignerReady();
			}
		}

		/**
		 * Fullscreen helpers — move designer to body so theme transforms don't break layout.
		 * @param $main
		 */
		function cpbwcExitDesignerFullscreen( $main ) {
			if ( ! $main || ! $main.length || ! $main.hasClass( 'is-fullscreen' ) ) {
				return;
			}

			$main.removeClass( 'is-fullscreen' );
			var $ph = $main.data( 'cpbwcFsPlaceholder' );
			if ( $ph && $ph.length ) {
				$ph.before( $main );
				$ph.remove();
			}
			$main.removeData( 'cpbwcFsPlaceholder' );
			$( document ).off( 'keydown.cpbwcFullscreen' );
			$( window ).off( 'resize.cpbwcFullscreen' );
			$( 'body' ).removeClass( 'cpbwc-designer-fullscreen-active' );
			document.documentElement.style.overflow = '';
			document.body.style.overflow = '';
			cpbwcResetFullscreenDesignerLayout( $main );
		}

		function cpbwcEnterDesignerFullscreen( $main ) {
			if ( ! $main || ! $main.length || $main.hasClass( 'is-fullscreen' ) ) {
				return;
			}

			var $ph = $( '<div class="cpbwc-fs-placeholder" aria-hidden="true"></div>' );
			$main.after( $ph );
			$main.data( 'cpbwcFsPlaceholder', $ph );
			$( 'body' ).append( $main );
			$main.addClass( 'is-fullscreen' );
			$( 'body' ).addClass( 'cpbwc-designer-fullscreen-active' );
			document.documentElement.style.overflow = 'hidden';
			document.body.style.overflow = 'hidden';

			$( document ).on( 'keydown.cpbwcFullscreen', function ( e ) {
				if ( e.key === 'Escape' ) {
					cpbwcExitDesignerFullscreen( $main );
				}
			} );

			$( window ).on( 'resize.cpbwcFullscreen', function () {
				if ( $main.hasClass( 'is-fullscreen' ) ) {
					cpbwcScaleDesignerCanvasForFullscreen( $main, true );
					cpbwcTriggerDesignerResize();
				}
			} );

			cpbwcApplyFullscreenDesignerLayout( $main );
		}

		function cpbwcTriggerDesignerResize() {
			$( window ).trigger( 'resize' );
			window.setTimeout( function () {
				$( window ).trigger( 'resize' );
			}, 100 );
			window.setTimeout( function () {
				$( window ).trigger( 'resize' );
			}, 350 );
		}

		function cpbwcToggleDesignerFullscreen( $main ) {
			if ( $main.hasClass( 'is-fullscreen' ) ) {
				cpbwcExitDesignerFullscreen( $main );
			} else {
				cpbwcEnterDesignerFullscreen( $main );
			}
		}

		/**
		 * Smoothly switch from live designer to saved design preview (no reload).
		 * @param imageSrc
		 * @param productId
		 */
		function showDesignPreview( imageSrc, productId ) {
			var $container = $( '.cpbwc-main-designer-container' ).first();
			if ( ! $container.length || ! imageSrc ) {
				return;
			}

			cpbwcExitDesignerFullscreen( $container.find( '.wrapper-memes-main' ).first() );

			var $preview = $container.find( '.cpbwc-design-preview-mode' );
			if ( ! $preview.length ) {
				$preview = $(
					'<div class="cpbwc-design-preview-mode" style="display:none;position:relative;width:100%;">' +
						'<img class="cpbwc-design-static-image" id="cpbwc-designed-static-img" alt="" />' +
						'<div class="cpbwc-reset-cross" title="Redesign">&times;</div>' +
						'</div>'
				);
				if ( productId ) {
					$preview.find( '.cpbwc-reset-cross' ).attr( 'data-product-id', productId );
				}
				$container.append( $preview );
			}

			$preview.find( 'img' ).attr( 'src', imageSrc );
			$container
				.find( '#product-designer' )
				.stop( true )
				.fadeOut( 200, function () {
					$preview.fadeIn( 200 );
				} );
		}

		function cpbwcCleanAddToCartButton( $btn ) {
			$btn.prop( 'disabled', false ).removeClass( 'cpbwc-processing' ).css( 'opacity', '' );
			$btn.find( '.cpbwc-loader' ).remove();
		}

		/**
		 * Apply WooCommerce AJAX fragments (insert notices if wrapper is missing).
		 * @param fragments
		 */
		function cpbwcApplyCartFragments( fragments ) {
			if ( ! fragments ) {
				return;
			}

			$.each( fragments, function ( key, value ) {
				var $target = $( key );

				if ( $target.length ) {
					$target.replaceWith( value );
					return;
				}

				if ( key.indexOf( 'woocommerce-notices-wrapper' ) !== -1 ) {
					cpbwcPlaceNoticeHtml( value );
				}
			} );
		}

		/**
		 * Place notice markup on single product pages.
		 * @param html
		 */
		function cpbwcPlaceNoticeHtml( html ) {
			var $existing = $( '.woocommerce-notices-wrapper' ).first();

			if ( $existing.length ) {
				$existing.replaceWith( html );
				return;
			}

			var $host = $( '.single-product div.product' ).first();

			if ( ! $host.length ) {
				$host = $( 'div.product' ).first();
			}

			if ( $host.length ) {
				$host.prepend( html );
			}
		}

		/**
		 * Fallback green bar when theme has no notices wrapper in fragments.
		 */
		function cpbwcShowAddedToCartNotice() {
			if ( $( '.woocommerce-message, .woocommerce-info' ).length ) {
				return;
			}

			if ( typeof wc_add_to_cart_params === 'undefined' ) {
				return;
			}

			var productName = $.trim(
				$( '.single-product .product_title, .single-product h1.product_title' )
					.first()
					.text()
			);
			var cartUrl = wc_add_to_cart_params.cart_url || '';
			var addedText = productName
				? '\u201c' + productName + '\u201d has been added to your cart.'
				: 'Product has been added to your cart.';
			var message = cartUrl
				? addedText + ' <a href="' + cartUrl + '" class="button wc-forward">View cart</a>'
				: addedText;
			var html =
				'<div class="woocommerce-notices-wrapper"><div class="woocommerce-message" role="alert">' +
				message +
				'</div></div>';

			cpbwcPlaceNoticeHtml( html );

			var $notice = $( '.woocommerce-message' ).first();
			if ( $notice.length ) {
				$( 'html, body' ).animate( { scrollTop: $notice.offset().top - 100 }, 300 );
			}
		}

		/**
		 * Submit add-to-cart once after canvas save (AJAX when possible — avoids double load).
		 * @param $btn
		 * @param $form
		 */
		function cpbwcFallbackFormSubmit( $btn, $form ) {
			$btn.data( 'cpbwc-passed', true );
			cpbwcCleanAddToCartButton( $btn );

			if ( $form.length && $form.get( 0 ).requestSubmit ) {
				$form.get( 0 ).requestSubmit();
			} else if ( $form.length ) {
				$form.submit();
			} else {
				$btn.get( 0 ).click();
			}

			setTimeout( function () {
				$btn.data( 'cpbwc-passed', false );
			}, 1000 );
		}

		function cpbwcAddToCartAfterSave( $btn, $form, dataURL, productId ) {
			var quantity = $form.find( 'input.qty' ).val() || 1;
			var variationId = parseInt( $form.find( 'input[name="variation_id"]' ).val(), 10 ) || 0;

			if ( typeof wc_add_to_cart_params !== 'undefined' ) {
				var ajaxData = {
					product_id: productId,
					quantity,
				};

				if ( variationId > 0 ) {
					ajaxData.variation_id = variationId;
					$form.find( '.variations select' ).each( function () {
						var name = $( this ).attr( 'name' );
						if ( name ) {
							ajaxData[ name ] = $( this ).val();
						}
					} );
				}

				$.ajax( {
					type: 'POST',
					url: wc_add_to_cart_params.wc_ajax_url
						.toString()
						.replace( '%%endpoint%%', 'add_to_cart' ),
					data: ajaxData,
					success( response ) {
						if ( ! response ) {
							cpbwcFallbackFormSubmit( $btn, $form );
							return;
						}

						if ( response.error && response.product_url ) {
							window.location = response.product_url;
							return;
						}

						if ( wc_add_to_cart_params.cart_redirect_after_add === 'yes' ) {
							window.location = wc_add_to_cart_params.cart_url;
							return;
						}

						if ( response.fragments ) {
							cpbwcApplyCartFragments( response.fragments );
						}

						cpbwcShowAddedToCartNotice();

						$btn.removeClass( 'loading' ).addClass( 'added' );
						// Pass null so WooCommerce does not inject "View cart" under qty/button.
						$( document.body ).trigger( 'added_to_cart', [
							response.fragments,
							response.cart_hash,
							null,
						] );
						$form.find( 'a.added_to_cart' ).remove();

						showDesignPreview( dataURL, productId );
						cpbwcCleanAddToCartButton( $btn );
					},
					error() {
						cpbwcFallbackFormSubmit( $btn, $form );
					},
				} );
				return;
			}

			cpbwcFallbackFormSubmit( $btn, $form );
		}

		/**
		 * Whether the builder has at least one usable image URL (canvas or elements).
		 * @param items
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
			hideDesignerSkeleton();
			var msg =
				typeof cpbwc.i18n !== 'undefined' && cpbwc.i18n.empty_design_assets
					? cpbwc.i18n.empty_design_assets
					: 'No design assets configured. Please add canvas images or elements in the builder settings.';
			$designer
				.empty()
				.addClass( 'cpbwc-empty-designer' )
				.append(
					$( '<div class="cpbwc-empty-designer-inner" />' ).append(
						$( '<p class="cpbwc-empty-designer-text" />' ).text( msg )
					)
				);
		}

		function cpbwcIsDesignerFullscreen() {
			return $( '.wrapper-memes-main' ).first().hasClass( 'is-fullscreen' );
		}

		/**
		 * Scale the design canvas to use available fullscreen space.
		 * @param {jQuery} $main
		 * @param {boolean} isFullscreen
		 */
		function cpbwcScaleDesignerCanvasForFullscreen( $main, isFullscreen ) {
			var $canvas = $main.find( 'canvas.amm_canvas' ).first();
			var $wrap = $main.find( '#wrapper_canvas_background' ).first();

			if ( ! $canvas.length ) {
				return;
			}

			if ( ! isFullscreen ) {
				$canvas.css( { width: '', height: '' } );
				$wrap.css( { width: '', height: '', minHeight: '' } );
				return;
			}

			var natW = parseInt( $canvas.attr( 'width' ), 10 ) || $canvas[ 0 ].width || 500;
			var natH = parseInt( $canvas.attr( 'height' ), 10 ) || $canvas[ 0 ].height || 700;
			var ratio = natW / natH;
			var padX = 48;
			var padY = 72;
			var maxW = Math.max( 280, window.innerWidth - padX );
			var maxH = Math.max( 320, window.innerHeight - padY );
			var w = maxW;
			var h = w / ratio;

			if ( h > maxH ) {
				h = maxH;
				w = h * ratio;
			}

			w = Math.round( w );
			h = Math.round( h );

			$canvas.css( { width: w + 'px', height: h + 'px' } );
			$wrap.css( { width: w + 'px', height: h + 'px', minHeight: 0 } );
		}

		function cpbwcHideDesignerSelectionForFullscreen( $main ) {
			$main.find( '.boxDR, .imageBoxDR' ).addClass( 'ForceHide' );
		}

		function cpbwcRestoreDesignerSelectionAfterFullscreen( $main ) {
			$main.find( '.boxDR, .imageBoxDR' ).removeClass( 'ForceHide' );
			cpbwcKeepDesignerSelectionVisible();
		}

		function cpbwcApplyFullscreenDesignerLayout( $main ) {
			cpbwcScaleDesignerCanvasForFullscreen( $main, true );
			cpbwcHideDesignerSelectionForFullscreen( $main );
			cpbwcTriggerDesignerResize();
		}

		function cpbwcResetFullscreenDesignerLayout( $main ) {
			cpbwcScaleDesignerCanvasForFullscreen( $main, false );
			cpbwcRestoreDesignerSelectionAfterFullscreen( $main );
			cpbwcTriggerDesignerResize();
		}

		/**
		 * Keep selection boxes and resize handles visible (builder fades them to opacity 0 after add).
		 */
		function cpbwcKeepDesignerSelectionVisible() {
			if ( cpbwcIsDesignerFullscreen() ) {
				return;
			}

			$designer.find( '.boxDR, .imageBoxDR' ).each( function () {
				$( this ).stop( true, true ).css( 'opacity', 1 );
			} );
		}

		function cpbwcScheduleSelectionVisibility() {
			if ( cpbwcIsDesignerFullscreen() ) {
				cpbwcHideDesignerSelectionForFullscreen(
					$designer.find( '.wrapper-memes-main' ).first()
				);
				return;
			}

			cpbwcKeepDesignerSelectionVisible();
			requestAnimationFrame( function () {
				cpbwcKeepDesignerSelectionVisible();
				requestAnimationFrame( cpbwcKeepDesignerSelectionVisible );
			} );
		}

		/**
		 * Stop builder fade-out on selection boxes and keep handles visible.
		 */
		function cpbwcBindDesignerSelectionVisibility() {
			if ( $designer.data( 'cpbwcSelectionBound' ) ) {
				return;
			}
			$designer.data( 'cpbwcSelectionBound', true );

			$designer.on( 'CanvasPreChange CanvasPostChange', cpbwcScheduleSelectionVisibility );

			var $canvas = $designer.find( '.wrapper_canvas' ).first();
			if ( $canvas.length ) {
				var selectionObserver = new MutationObserver( function () {
					cpbwcScheduleSelectionVisibility();
				} );
				selectionObserver.observe( $canvas[ 0 ], {
					childList: true,
					subtree: true,
				} );
			}

			$designer.on(
				'click',
				'.wrapper-select-merge-image-amm',
				cpbwcScheduleSelectionVisibility
			);

			$designer.on(
				'mousedown',
				'.boxDR, .imageBoxDR, .ui-resizable-handle',
				cpbwcKeepDesignerSelectionVisible
			);
		}

		/**
		 * Arrange designer DOM inside #product-designer (once). Optional resize for initial layout.
		 * @param {boolean} triggerResize Whether to fire window resize for the builder canvas.
		 */
		function layoutDesigner( triggerResize ) {
			var $root = $( '#product-designer' );
			var $main = $root.find( '.wrapper-memes-main' ).first();
			var $sidebar = $root.find( '.view-images-memes-ar-amm' );
			var $preview = $root.find( '.wrapper-memes-preview' ).first();
			var $assets = $root.find( '.wrapper-amm-select-merge-images' ).first();

			if ( ! $main.length ) {
				return false;
			}

			if ( ! designerLayoutDone ) {
				$main.append( $sidebar, $preview, $assets );
				$main
					.find(
						'.wrapper-memes-preview-operations, .amm-text-boxes, .wrapper-memes-operations, .add_textbox, .form-generat-meme'
					)
					.remove();
				designerLayoutDone = true;
			}

			if ( $preview.length && $preview.find( '.cpbwc-fullscreen-trigger' ).length === 0 ) {
				var $fsTrigger = $(
					'<div class="cpbwc-fullscreen-trigger" title="Full Screen"></div>'
				);
				$preview.append( $fsTrigger );

				$fsTrigger.on( 'click', function () {
					cpbwcToggleDesignerFullscreen( $main );
				} );
			}

			if ( triggerResize ) {
				$( window ).trigger( 'resize' );
			}
			return true;
		}

		/**
		 * Boot builder and layout as soon as DOM is available.
		 */
		function bootDesigner() {
			initializeBuilder();
			layoutDesigner( false );
		}

		function initializeBuilder() {
			if ( initialized ) {
				return;
			}

			if (
				! cpbwcHasValidAssetUrls( typeof cpbwc.images !== 'undefined' ? cpbwc.images : [] )
			) {
				showEmptyDesignState();
				return;
			}

			$designer.imageMaker( {
				templates: cpbwc.images,
				merge_images: cpbwc.builders,
				text_boxes_count: 0,
				downloadGeneratedImage: false,
				onInitialize() {
					layoutDesigner( false );
					cpbwcBindDesignerSelectionVisibility();
				},
				onLoad() {
					layoutDesigner( true );
					cpbwcKeepDesignerSelectionVisible();
					hideDesignerSkeleton();
				},
			} );

			initialized = true;
		}

		/**
		 * Move the designer to the target element
		 */
		function moveDesigner() {
			var $container = $( '.cpbwc-main-designer-container' ).first();
			if ( $container.length === 0 ) {
				return;
			}

			var $allGalleries = $(
				'.woocommerce-product-gallery:not(.cpbwc-main-designer-container), ' +
					'.images:not(.cpbwc-main-designer-container), ' +
					'.wp-block-woocommerce-product-image-gallery, ' +
					'.wc-block-components-product-image, ' +
					'.woocommerce-product-gallery__wrapper:not(.cpbwc-main-designer-container *)'
			);

			if ( $allGalleries.length > 0 ) {
				var $prime = $allGalleries.first();

				$allGalleries.addClass( 'cpbwc-suppressed-gallery' ).hide();

				$(
					'.flex-control-nav, .woocommerce-product-gallery__trigger, .woocommerce-product-gallery__image'
				).hide();
				if (
					! $container.parent().is( $prime.parent() ) ||
					$prime.prev( '.cpbwc-main-designer-container' ).length === 0
				) {
					$container.insertBefore( $prime );
				}
			}

			var $allContainers = $( '.cpbwc-main-designer-container' );
			if ( $allContainers.length > 1 ) {
				$allContainers.not( $container ).remove();
			}

			$container
				.css( {
					height: 'auto',
					display: 'block',
					position: 'relative',
					'z-index': '10',
				} )
				.show();

			/*
                 Toggle between Preview Mode and Designer Mode
                 */
			if ( $container.find( '.cpbwc-design-preview-mode' ).length > 0 ) {
				$container.find( '.cpbwc-design-preview-mode' ).show();
				$container.find( '#product-designer' ).addClass( 'cpbwc-hidden' ).hide();
			} else {
				$container.find( '.cpbwc-design-preview-mode' ).hide();
				$container.find( '#product-designer' ).removeClass( 'cpbwc-hidden' ).show();
				bootDesigner();
			}

			return true;
		}

		function attemptShellPosition() {
			if ( moveDesigner() ) {
				markShellReady();
				return true;
			}
			return false;
		}

		showDesignerSkeletonEarly();

		if ( ! attemptShellPosition() ) {
			var attempts = 0;
			var moveInterval = setInterval( function () {
				attempts++;
				if ( attemptShellPosition() || attempts > 30 ) {
					clearInterval( moveInterval );
					if ( ! shellReady ) {
						markShellReady();
					}
					if ( attempts > 30 && ! initialized ) {
						initializeBuilder();
					}
				}
			}, 100 );
		}

		/**
		 * Add click event listeners for the add to cart button
		 */
		$( document ).on( 'click', '.single_add_to_cart_button', function ( e ) {
			var $btn = $( this );
			var $form = $btn.closest( 'form.cart' );
			var $canvas = $( '.amm_canvas' ).first();

			if ( $btn.hasClass( 'cpbwc-processing' ) ) {
				e.preventDefault();
				return;
			}

			if ( $btn.data( 'cpbwc-passed' ) ) {
				setTimeout( function () {
					$btn.data( 'cpbwc-passed', false );
				}, 1000 );
				return;
			}

			if ( e.originalEvent === undefined ) {
				return;
			}

			if ( ! $designer.hasClass( 'amm_loaded' ) || $canvas.length === 0 ) {
				return;
			}

			e.preventDefault();
			e.stopImmediatePropagation();

			$btn.prop( 'disabled', true ).addClass( 'cpbwc-processing' ).css( 'opacity', '0.7' );
			if ( $btn.find( '.cpbwc-loader' ).length === 0 ) {
				$btn.prepend( '<span class="cpbwc-loader"></span>' );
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

			var dataURL = $canvas[ 0 ].toDataURL( 'image/png' );

			if ( productId ) {
				localStorage.removeItem( 'cpbwc_design_' + productId );
			}

			$.ajax( {
				url: cpbwc.data.ajaxurl,
				type: 'POST',
				data: {
					action: 'cpbwc-save-canvas',
					token: cpbwc.data.token,
					product_id: productId,
					cart_hash: cpbwc.data.cart_hash,
					image_url: dataURL,
				},
				success( response ) {
					if ( response && response.data && response.data.cart_hash ) {
						cpbwc.data.cart_hash = response.data.cart_hash;
					}
					if ( productId ) {
						localStorage.removeItem( 'cpbwc_design_' + productId );
						localStorage.removeItem( 'cpbwc_restored_' + productId );
					}
					cpbwcAddToCartAfterSave( $btn, $form, dataURL, productId );
				},
				error() {
					cpbwcCleanAddToCartButton( $btn );
				},
			} );
		} );

		/**
		 * Handle Reset Logic (Global)
		 */
		$( document ).on( 'click', '.cpbwc-reset-cross', function ( e ) {
			e.preventDefault();
			e.stopPropagation();

			var $crossBtn = $( this );

			if ( confirm( 'Are you sure you want to reset the design?' ) ) {
				// Replace cross button with loader
				var productId =
					$crossBtn.data( 'product-id' ) ||
					( cpbwc.data && cpbwc.data.product_id ) ||
					$( 'body' )
						.attr( 'class' )
						.match( /postid-(\d+)/ )?.[ 1 ];

				$crossBtn
					.html( '<span class="cpbwc-loader"></span>' )
					.removeClass( 'cpbwc-reset-cross' )
					.addClass( 'cpbwc-reset-loader' );

				// Delete canvas from backend (this also removes from cart)
				$.ajax( {
					url: cpbwc.data.ajaxurl,
					type: 'POST',
					data: {
						action: 'cpbwc-delete-canvas',
						token: cpbwc.data.token,
						product_id: productId,
					},
					success( response ) {
						// Clean up localStorage
						if ( productId ) {
							localStorage.removeItem( 'cpbwc_design_' + productId );
							localStorage.removeItem( 'cpbwc_restored_' + productId );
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
									.replace( '%%endpoint%%', 'get_refreshed_fragments' ),
								data: {
									time: Date.now(),
								},
								success( fragments ) {
									if ( fragments && fragments.fragments ) {
										$.each( fragments.fragments, function ( key, value ) {
											$( key ).replaceWith( value );
										} );
										$( 'body' ).trigger( 'wc_fragment_refresh' );
										$( 'body' ).trigger( 'wc_update_cart' );
									}
									// Reload page after updating fragments
									setTimeout( function () {
										location.reload();
									}, 300 );
								},
								error() {
									// Reload even if fragment update fails
									location.reload();
								},
							} );
						} else {
							// Reload page
							location.reload();
						}
					},
					error() {
						// Clean up localStorage even on error
						if ( productId ) {
							localStorage.removeItem( 'cpbwc_design_' + productId );
							localStorage.removeItem( 'cpbwc_restored_' + productId );
						}
						// Reload page
						location.reload();
					},
				} );
			}
		} );
	}
} );
