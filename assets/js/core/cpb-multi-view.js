/**
 * Multi-canvas views: stacked cart thumbnail, gallery lightbox, side select UI.
 *
 * Depends on #product-designer triggering cpbpwcFlushMultiView (registered by builder).
 *
 * @package CustomProductBuilderProWC
 */
( function ( $ ) {
	'use strict';

	function cpbpwcMvI18n( key, fallback ) {
		var o = window.cpbpwc || {};
		var i = o.i18n || ( o.data && o.data.i18n ) || {};
		var s = i[ key ];
		return s || fallback || '';
	}

	function isAdvanceBuilderPage() {
		return !! document.querySelector( '.cpbpwc-advance-builder' );
	}

	/**
	 * Which canvas the customer designed on, and which sides use their own
	 * uploaded background. Sent with every canvas save so the server can charge
	 * canvas / view prices and the background fee from product meta.
	 *
	 * @return {{cpbpwc_canvas_id: string, cpbpwc_user_bg_sides: string}}
	 */
	window.cpbpwcSelectedCanvasPricingFields = function () {
		var $wrap = $(
			'#product-designer .wrapper_select_image_amm.SI_amm_selected, .cpbpwc-advance-builder .wrapper_select_image_amm.SI_amm_selected'
		).first();
		if ( ! $wrap.length ) {
			return {};
		}
		var sides = [];
		var overrides = $wrap.data( 'cpbViewPriceOverrides' );
		if ( overrides && typeof overrides === 'object' ) {
			Object.keys( overrides ).forEach( function ( key ) {
				if ( key && sides.indexOf( key ) === -1 ) {
					sides.push( key );
				}
			} );
		}
		return {
			cpbpwc_canvas_id: String( $wrap.attr( 'data-front-template-id' ) || '' ),
			cpbpwc_user_bg_sides: JSON.stringify( sides ),
		};
	};

	function getDesignerRoot() {
		return $( '#product-designer' ).first();
	}

	function parseSelectedViews( $root ) {
		var $sel = $root
			.find( '.wrapper_select_image_amm.SI_amm_selected' )
			.first();
		var enc = $sel.attr( 'data-cpb-views' );
		if ( ! enc ) {
			return null;
		}
		try {
			var views = JSON.parse( decodeURIComponent( enc ) );
			if ( views && views.length ) {
				return { $selected: $sel, views: views };
			}
		} catch ( e ) {}
		return null;
	}

	function getActiveViewKey( $sel ) {
		if ( ! $sel || ! $sel.length ) {
			return 'v0';
		}
		return (
			$sel.attr( 'data-active-view' ) ||
			$sel.attr( 'data-active-side' ) ||
			'v0'
		);
	}

	function getViewEntryUrl( entry, fallbackUrl ) {
		if ( typeof entry === 'string' && entry ) {
			return entry;
		}
		if ( entry && typeof entry === 'object' ) {
			if ( entry.preview ) {
				return entry.preview;
			}
			if ( entry.backgroundSrc ) {
				return entry.backgroundSrc;
			}
		}
		return fallbackUrl || '';
	}

	function getActiveViewPreviewUrl( $root ) {
		if ( ! $root || ! $root.length ) {
			return null;
		}
		$root.trigger( 'cpbpwcFlushMultiView' );
		var $sel = $root
			.find( '.wrapper_select_image_amm.SI_amm_selected' )
			.first();
		if ( ! $sel.length ) {
			return null;
		}
		var activeKey = getActiveViewKey( $sel );
		var parsed = parseSelectedViews( $root );
		if ( parsed ) {
			var st = parsed.$selected.data( 'cpbMultiView' ) || {};
			var entry = st[ activeKey ];
			var fallback = '';
			for ( var i = 0; i < parsed.views.length; i++ ) {
				if ( parsed.views[ i ].key === activeKey ) {
					fallback = parsed.views[ i ].url || '';
					break;
				}
			}
			var url = getViewEntryUrl( entry, fallback );
			if ( url && /^data:image\//i.test( String( url ) ) ) {
				return url;
			}
		}
		var cv = $root.find( '.amm_canvas' ).get( 0 );
		if ( cv && cv.toDataURL ) {
			try {
				return cv.toDataURL( 'image/png' );
			} catch ( err ) {
				return null;
			}
		}
		return null;
	}

	function getActiveViewLabel( $root ) {
		var $sel = $root
			.find( '.wrapper_select_image_amm.SI_amm_selected' )
			.first();
		var activeKey = getActiveViewKey( $sel );
		var parsed = parseSelectedViews( $root );
		if ( parsed ) {
			for ( var i = 0; i < parsed.views.length; i++ ) {
				if ( parsed.views[ i ].key === activeKey ) {
					return parsed.views[ i ].label || activeKey;
				}
			}
		}
		if ( activeKey === 'front' ) {
			return cpbpwcMvI18n( 'frontView', 'Front' );
		}
		if ( activeKey === 'back' ) {
			return cpbpwcMvI18n( 'backView', 'Back' );
		}
		return activeKey;
	}

	/**
	 * Build a single PNG where views look like a deck of cards (overlapping), for cart/checkout thumbnail.
	 */
	function drawStackedDeckComposite( items, callback ) {
		if ( ! items || ! items.length ) {
			callback( null );
			return;
		}

		var loaded = [];
		var done = 0;

		function finish() {
			if ( done < items.length ) {
				return;
			}

			var valid = [];
			for ( var i = 0; i < loaded.length; i++ ) {
				if ( loaded[ i ] ) {
					valid.push( loaded[ i ] );
				}
			}
			if ( ! valid.length ) {
				callback( null );
				return;
			}

			var n = valid.length;
			var cardW = 210;
			var cardH = 270;
			var offsetX = 16;
			var offsetY = 14;
			var pad = 22;
			var tw = pad * 2 + cardW + ( n - 1 ) * offsetX;
			var th = pad * 2 + cardH + ( n - 1 ) * offsetY;
			var cv = document.createElement( 'canvas' );
			cv.width = tw;
			cv.height = th;

			var ctx = cv.getContext( '2d' );
			ctx.fillStyle = '#ffffff';
			ctx.fillRect( 0, 0, tw, th );
			// Paint the last view first so the first (front) view ends up on
			// top of the deck; drawing in order put the back view over it.
			for ( var layer = n - 1; layer >= 0; layer-- ) {
				var im = valid[ layer ];
				var scale = Math.min( cardW / im.width, cardH / im.height, 1 );
				var dw = im.width * scale;
				var dh = im.height * scale;
				var x = pad + layer * offsetX;
				var y = pad + layer * offsetY;
				var ix = x + ( cardW - dw ) / 2;
				var iy = y + ( cardH - dh ) / 2;
				ctx.save();
				ctx.shadowColor = 'rgba(15, 23, 42, 0.22)';
				ctx.shadowBlur = 10;
				ctx.shadowOffsetX = 3;
				ctx.shadowOffsetY = 4;
				ctx.fillStyle = '#ffffff';
				ctx.fillRect( x, y, cardW, cardH );
				ctx.shadowColor = 'transparent';
				ctx.strokeStyle = '#e2e8f0';
				ctx.lineWidth = 1;
				ctx.strokeRect( x + 0.5, y + 0.5, cardW - 1, cardH - 1 );
				ctx.drawImage( im, ix, iy, dw, dh );
				ctx.restore();
			}

			var maxDim = 420;
			var scaleOut = Math.min( 1, maxDim / Math.max( tw, th ) );
			var outCv = cv;
			if ( scaleOut < 1 ) {
				outCv = document.createElement( 'canvas' );
				outCv.width = Math.round( tw * scaleOut );
				outCv.height = Math.round( th * scaleOut );
				outCv
					.getContext( '2d' )
					.drawImage( cv, 0, 0, outCv.width, outCv.height );
			}
			try {
				callback( outCv.toDataURL( 'image/png' ) );
			} catch ( err ) {
				callback( null );
			}
		}

		for ( var idx = 0; idx < items.length; idx++ ) {
			( function ( index ) {
				var url = items[ index ].url;
				var im = new Image();
				if (
					/^https?:\/\//i.test( url ) ||
					url.indexOf( '//' ) === 0
				) {
					im.crossOrigin = 'anonymous';
				}

				im.onload = function () {
					loaded[ index ] = im;
					done++;
					finish();
				};

				im.onerror = function () {
					loaded[ index ] = null;
					done++;
					finish();
				};

				im.src = url;
			} )( idx );
		}
	}

	window.cpbpwcGetStackedDesignDataURL = function ( callback ) {
		var $root = getDesignerRoot();
		if ( ! $root.length ) {
			callback( null );
			return;
		}
		$root.trigger( 'cpbpwcFlushMultiView' );

		var parsed = parseSelectedViews( $root );
		if ( ! parsed || parsed.views.length < 2 ) {
			callback( getActiveViewPreviewUrl( $root ) );
			return;
		}

		var st = parsed.$selected.data( 'cpbMultiView' ) || {};
		var list = [];
		for ( var i = 0; i < parsed.views.length; i++ ) {
			var v = parsed.views[ i ];
			var entry = st[ v.key ];
			var url = getViewEntryUrl( entry, v.url || '' );
			if ( url ) {
				list.push( { url: url, key: v.key } );
			}
		}
		drawStackedDeckComposite( list, callback );
	};

	/**
	 * Active canvas view only — used by View my designs session rows + cart thumbnail.
	 */
	window.cpbpwcGetActiveViewDesignDataURL = function ( callback ) {
		callback( getActiveViewPreviewUrl( getDesignerRoot() ) );
	};

	window.cpbpwcGetActiveViewLabel = function () {
		return getActiveViewLabel( getDesignerRoot() );
	};

	/**
	 * JSON string for cpbpwc_mv_manifest: per-view PNG data URLs (server saves separate files for orders).
	 * Returns '' when not a multi-view template (do not POST — leaves existing manifest unchanged).
	 */
	window.cpbpwcSerializeMultiViewForSave = function () {
		var $root = getDesignerRoot();
		if ( ! $root.length ) {
			return '';
		}
		$root.trigger( 'cpbpwcFlushMultiView' );

		var parsed = parseSelectedViews( $root );
		if ( ! parsed ) {
			return '';
		}

		var st = parsed.$selected.data( 'cpbMultiView' ) || {};
		var items = [];
		for ( var i = 0; i < parsed.views.length; i++ ) {
			var v = parsed.views[ i ];
			var entry = st[ v.key ];
			var url = getViewEntryUrl( entry, '' );
			if ( url && /^data:image\//i.test( String( url ) ) ) {
				items.push( {
					key: v.key,
					label: v.label || v.key,
					image_url: url,
				} );
			}
		}
		return JSON.stringify( items );
	};

	/**
	 * Manifest for the active view only (design session / single-view cart line).
	 */
	window.cpbpwcSerializeActiveViewForSave = function () {
		var $root = getDesignerRoot();
		if ( ! $root.length ) {
			return '';
		}
		var activeKey = getActiveViewKey(
			$root.find( '.wrapper_select_image_amm.SI_amm_selected' ).first()
		);
		var url = getActiveViewPreviewUrl( $root );
		if ( ! url || !/^data:image\//i.test( String( url ) ) ) {
			return '';
		}
		return JSON.stringify( [
			{
				key: activeKey,
				label: getActiveViewLabel( $root ),
				image_url: url,
			},
		] );
	};

	function galleryItemsFromParsed( parsed ) {
		var st = parsed.$selected.data( 'cpbMultiView' ) || {};
		var out = [];
		for ( var i = 0; i < parsed.views.length; i++ ) {
			var v = parsed.views[ i ];
			var entry = st[ v.key ];
			var url = '';
			if ( typeof entry === 'string' ) {
				url = entry;
			} else if ( entry && typeof entry === 'object' && entry.preview ) {
				url = entry.preview;
			} else {
				url = v.url || '';
			}
			out.push( {
				url: url || '',
				label: v.label || v.key,
			} );
		}
		return out;
	}

	function ensureGalleryModal() {
		var id = 'cpbpwc-multi-view-modal';
		var $m = $( '#' + id );
		if ( $m.length ) {
			return $m;
		}

		var prevL = cpbpwcMvI18n( 'multiViewGalleryPrev', 'Previous' );
		var nextL = cpbpwcMvI18n( 'multiViewGalleryNext', 'Next' );
		$m = $( '<div/>', {
			id: id,
			class: 'cpbpwc-mv-gallery',
			style: 'display:none',
			role: 'dialog',
			'aria-modal': 'true',
		} );
		$m.attr(
			'aria-label',
			cpbpwcMvI18n( 'multiViewPreviewTitle', 'All product views' )
		);

		var $backdrop = $( '<div class="cpbpwc-mv-gallery__backdrop"/>' );
		var $panel = $( '<div class="cpbpwc-mv-gallery__panel"/>' );
		var $head = $( '<div class="cpbpwc-mv-gallery__head"/>' );
		var $title = $( '<h2 class="cpbpwc-mv-gallery__title"/>' );
		var $headRight = $( '<div class="cpbpwc-mv-gallery__head-right"/>' );
		var $addToCart = $(
			'<button type="button" class="cpbpwc-mv-gallery__addtocart"/>'
		);
		$addToCart
			.text( cpbpwcMvI18n( 'multiViewGalleryAddToCart', 'Add to cart' ) )
			.hide();

		var $close = $(
			'<button type="button" class="cpbpwc-mv-gallery__close">&times;</button>'
		);
		$close.attr( 'aria-label', cpbpwcMvI18n( 'cancelText', 'Close' ) );
		$headRight.append( $addToCart, $close );

		var $stage = $( '<div class="cpbpwc-mv-gallery__stage"/>' );
		var $prev = $(
			'<button type="button" class="cpbpwc-mv-gallery__nav cpbpwc-mv-gallery__nav--prev"><span aria-hidden="true">&#10094;</span></button>'
		);
		$prev.attr( 'aria-label', prevL );

		var $next = $(
			'<button type="button" class="cpbpwc-mv-gallery__nav cpbpwc-mv-gallery__nav--next"><span aria-hidden="true">&#10095;</span></button>'
		);
		$next.attr( 'aria-label', nextL );

		var $frame = $( '<div class="cpbpwc-mv-gallery__frame"/>' );
		var $main = $( '<img class="cpbpwc-mv-gallery__main" alt="" />' );
		var $ph = $( '<div class="cpbpwc-mv-gallery__placeholder"/>' );
		var $cap = $( '<p class="cpbpwc-mv-gallery__caption"/>' );
		var $stripWrap = $( '<div class="cpbpwc-mv-gallery__strip-wrap"/>' );
		var $strip = $( '<div class="cpbpwc-mv-gallery__strip"/>' );
		$frame.append( $main, $ph );
		$stage.append( $prev, $frame, $next );
		$stripWrap.append( $strip );
		$head.append( $title, $headRight );
		$panel.append( $head, $stage, $cap, $stripWrap );
		$m.append( $backdrop, $panel );
		$( 'body' ).append( $m );

		function closeGallery() {
			$( 'body' ).removeClass( 'cpbpwc-mv-gallery-open' );
			$m.fadeOut( 200 );
			$( '#amm-preview-responsive' ).removeClass( 'active' );
			$( '.boxDR, .imageBoxDR' ).removeClass( 'ForceHide' );
		}

		$m.find( '.cpbpwc-mv-gallery__backdrop, .cpbpwc-mv-gallery__close' ).on(
			'click',
			closeGallery
		);

		$addToCart.on( 'click', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			if (
				isAdvanceBuilderPage() &&
				typeof window.cpbpwcAdvanceGallerySubmitToCart === 'function'
			) {
				window.cpbpwcAdvanceGallerySubmitToCart();
			} else if (
				typeof window.cpbpwcSimpleGallerySubmitToCart === 'function'
			) {
				window.cpbpwcSimpleGallerySubmitToCart();
			}
		} );

		function showIndex( idx ) {
			var items = $m.data( 'mvItems' ) || [];
			if ( ! items.length ) {
				return;
			}

			var n = items.length;
			idx = ( ( idx % n ) + n ) % n;
			$m.data( 'mvIndex', idx );

			var item = items[ idx ];
			var $main = $m.find( '.cpbpwc-mv-gallery__main' );
			var $ph = $m.find( '.cpbpwc-mv-gallery__placeholder' );
			if ( item.url ) {
				$main.show().attr( 'src', item.url ).attr( 'alt', item.label );
				$ph.hide().text( '' );
			} else {
				$main.hide().attr( 'src', '' ).attr( 'alt', '' );
				$ph.show().text(
					cpbpwcMvI18n(
						'multiViewEmpty',
						'Template only — design on canvas'
					)
				);
			}
			$m.find( '.cpbpwc-mv-gallery__caption' ).text( item.label );
			$m.find( '.cpbpwc-mv-gallery__thumb' )
				.removeClass( 'is-active' )
				.attr( 'aria-selected', 'false' );

			var $th = $m.find( '.cpbpwc-mv-gallery__thumb' ).eq( idx );
			$th.addClass( 'is-active' ).attr( 'aria-selected', 'true' );
			if ( $th.length && $th[ 0 ].scrollIntoView ) {
				try {
					$th[ 0 ].scrollIntoView( {
						behavior: 'smooth',
						inline: 'nearest',
						block: 'nearest',
					} );
				} catch ( scrollErr ) {
					$th[ 0 ].scrollIntoView( false );
				}
			}
			$m.find( '.cpbpwc-mv-gallery__nav--prev' ).prop(
				'disabled',
				n <= 1
			);

			$m.find( '.cpbpwc-mv-gallery__nav--next' ).prop(
				'disabled',
				n <= 1
			);
		}

		$m.find( '.cpbpwc-mv-gallery__nav--prev' ).on( 'click', function () {
			var cur = $m.data( 'mvIndex' ) || 0;
			showIndex( cur - 1 );
		} );

		$m.find( '.cpbpwc-mv-gallery__nav--next' ).on( 'click', function () {
			var cur = $m.data( 'mvIndex' ) || 0;
			showIndex( cur + 1 );
		} );

		$m.on( 'click', '.cpbpwc-mv-gallery__thumb', function () {
			var idx = $( this ).data( 'index' );
			if ( typeof idx === 'number' ) {
				showIndex( idx );
			}
		} );

		$m.data( 'showIndexFn', showIndex );
		$m.data( 'closeFn', closeGallery );

		return $m;
	}

	function isSimpleBuilderProductPage() {
		return (
			!! document.getElementById( 'product-designer' ) &&
			! document.querySelector( '.cpbpwc-advance-builder' )
		);
	}

	function openMultiViewGallery( opts ) {
		opts = opts || {};

		var $root = getDesignerRoot();
		if ( ! $root.length ) {
			return;
		}
		$root.trigger( 'cpbpwcFlushMultiView' );

		var parsed = parseSelectedViews( $root );
		var items;
		if ( parsed ) {
			items = galleryItemsFromParsed( parsed );
		} else if ( opts.allowSingleCanvasPreview ) {
			var cvSingle = $root.find( '.amm_canvas' ).get( 0 );
			if ( ! cvSingle ) {
				return;
			}
			try {
				items = [
					{
						url: cvSingle.toDataURL( 'image/png' ),
						label: cpbpwcMvI18n( 'previewText', 'Preview' ),
					},
				];
			} catch ( singleErr ) {
				return;
			}
		} else {
			return;
		}
		if ( ! items || ! items.length ) {
			return;
		}

		var $modal = ensureGalleryModal();
		var showAtc = false;
		if ( opts.advanceAddToCart === true ) {
			showAtc = true;
		} else if ( typeof opts.simpleAddToCart === 'boolean' ) {
			showAtc = opts.simpleAddToCart;
		} else if ( isSimpleBuilderProductPage() ) {
			showAtc = true;
		}
		$modal
			.find( '.cpbpwc-mv-gallery__addtocart' )
			.removeData( 'cpbpwcOrigHtml' )
			.text( cpbpwcMvI18n( 'multiViewGalleryAddToCart', 'Add to cart' ) )
			.prop( 'disabled', false )
			.toggle( showAtc );

		$modal.data( 'mvItems', items );
		$modal
			.find( '.cpbpwc-mv-gallery__title' )
			.text(
				cpbpwcMvI18n( 'multiViewPreviewTitle', 'All product views' )
			);

		var $strip = $modal.find( '.cpbpwc-mv-gallery__strip' ).empty();
		for ( var i = 0; i < items.length; i++ ) {
			var it = items[ i ];
			var $t = $(
				'<button type="button" class="cpbpwc-mv-gallery__thumb" />'
			);
			$t.attr( 'data-index', i )
				.attr( 'aria-label', it.label )
				.attr( 'role', 'tab' );

			if ( it.url ) {
				$t.append( $( '<img alt="" />' ).attr( 'src', it.url ) );
			} else {
				$t.append(
					$(
						'<span class="cpbpwc-mv-gallery__thumb-ph"></span>'
					).text( '—' )
				);
			}
			$strip.append( $t );
		}
		$( 'body' ).addClass( 'cpbpwc-mv-gallery-open' );
		$modal.fadeIn( 200 );

		var showIndex = $modal.data( 'showIndexFn' );
		if ( typeof showIndex === 'function' ) {
			showIndex( 0 );
		}
	}

	window.cpbpwcOpenMultiViewGallery = openMultiViewGallery;

	var galleryKeyHandlerBound = false;

	function bindGalleryKeyboard() {
		if ( galleryKeyHandlerBound ) {
			return;
		}
		galleryKeyHandlerBound = true;

		$( document ).on( 'keydown.cpbpwcMvGallery', function ( e ) {
			var $m = $( '#cpbpwc-multi-view-modal' );
			if ( ! $m.is( ':visible' ) ) {
				return;
			}
			if ( e.key === 'Escape' ) {
				var closeFn = $m.data( 'closeFn' );
				if ( typeof closeFn === 'function' ) {
					closeFn();
				}
				return;
			}
			if ( e.key === 'ArrowLeft' ) {
				e.preventDefault();
				$m.find( '.cpbpwc-mv-gallery__nav--prev' ).trigger( 'click' );
			}
			if ( e.key === 'ArrowRight' ) {
				e.preventDefault();
				$m.find( '.cpbpwc-mv-gallery__nav--next' ).trigger( 'click' );
			}
		} );
	}

	$( function () {
		bindGalleryKeyboard();

		$( document ).on( 'click', '.cpbpwc-inline-mv__thumb', function ( e ) {
			e.preventDefault();

			var $t = $( this );
			var full = $t.attr( 'data-full' );
			if ( ! full ) {
				return;
			}

			var $wrap = $t.closest( '.cpbpwc-inline-mv' );
			$wrap
				.find( '.cpbpwc-inline-mv__main' )
				.attr( 'src', full )
				.attr( 'alt', $t.attr( 'aria-label' ) || '' );

			$wrap
				.find( '.cpbpwc-inline-mv__thumb' )
				.removeClass( 'is-active' )
				.attr( 'aria-selected', 'false' );

			$t.addClass( 'is-active' ).attr( 'aria-selected', 'true' );
		} );

		$( document ).on(
			'click',
			'.cpb-multi-view-preview-all',
			function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				openMultiViewGallery();
			}
		);

		// Open gallery from toolbar Preview when product has multiple canvas views (capture phase so builder toggle does not run).
		document.addEventListener(
			'click',
			function ( ev ) {
				var el = ev.target;
				if ( ! el || ! el.closest ) {
					return;
				}

				var btn = el.closest( '#amm-preview-responsive' );
				if ( ! btn ) {
					return;
				}
				if ( ! document.getElementById( 'product-designer' ) ) {
					return;
				}

				var $root = $( '#product-designer' );
				var parsedToolbar = parseSelectedViews( $root );
				var adv = isAdvanceBuilderPage();
				if ( ! parsedToolbar && ! adv ) {
					ev.preventDefault();
					ev.stopImmediatePropagation();
					$( btn ).addClass( 'active' );
					$( '.boxDR, .imageBoxDR' ).addClass( 'ForceHide' );
					/* Preview toolbar: gallery only — Add to cart stays on the product page. */
					openMultiViewGallery( {
						simpleAddToCart: false,
						allowSingleCanvasPreview: true,
					} );
					return;
				}
				if ( ! parsedToolbar && adv ) {
					ev.preventDefault();
					ev.stopImmediatePropagation();
					$( btn ).addClass( 'active' );
					$( '.boxDR, .imageBoxDR' ).addClass( 'ForceHide' );
					openMultiViewGallery( {
						simpleAddToCart: false,
						advanceAddToCart: true,
						allowSingleCanvasPreview: true,
					} );
					return;
				}
				ev.preventDefault();
				ev.stopImmediatePropagation();
				$( btn ).addClass( 'active' );
				$( '.boxDR, .imageBoxDR' ).addClass( 'ForceHide' );
				openMultiViewGallery( {
					simpleAddToCart: false,
					advanceAddToCart: adv,
					allowSingleCanvasPreview: adv && ! parsedToolbar,
				} );
			},
			true
		);
	} );

	function isMobileSideSelect() {
		try {
			if ( window.matchMedia( '(max-width: 900px)' ).matches ) {
				return true;
			}
		} catch ( err ) {}
		return !!(
			document.documentElement.classList.contains(
				'cpbpwc-mobile-layout'
			) ||
			document.body.classList.contains( 'cpbpwc-mobile-layout' )
		);
	}

	function placeSideSelectMenu( $trigger, $menu ) {
		if ( ! isMobileSideSelect() ) {
			$menu.removeAttr( 'style' );
			return;
		}

		var el = $trigger.get( 0 );
		if ( ! el ) {
			return;
		}
		var rect = el.getBoundingClientRect();
		var width = Math.max( rect.width, 140 );
		var left = rect.left;
		if ( left + width > window.innerWidth - 8 ) {
			left = Math.max( 8, window.innerWidth - width - 8 );
		}
		$menu.css( {
			position: 'fixed',
			top: Math.round( rect.bottom + 6 ) + 'px',
			left: Math.round( left ) + 'px',
			right: 'auto',
			width: Math.round( width ) + 'px',
			minWidth: Math.round( width ) + 'px',
			maxWidth: '240px',
			zIndex: 10080,
		} );
	}

	function closeAllSideSelectMenus() {
		$( '.cpb-side-select-menu.is-open' )
			.removeClass( 'is-open' )
			.removeAttr( 'style' );
		$( '.cpb-side-select-trigger' ).attr( 'aria-expanded', 'false' );
	}

	function sideSelectShirtIconSvg() {
		return '<svg class="cpb-side-select-shirt-icon" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16 21H8a1 1 0 0 1-1-1v-4.4L3.5 14.1V9.4L7.5 6.5h9L20.5 9.4v4.7L17 15.6V20a1 1 0 0 1-1 1zm-1-2v-3.1l2.8-1.6.7-3.5-2.5-1.9h-8.6L5.5 11.8l.7 3.5 2.8 1.6V19h6z"/></svg>';
	}

	function syncSideSelectSegments( $select ) {
		var $wrap = $select.closest( '.cpb-side-select-wrap' );
		var $segments = $wrap.find( '.cpb-side-select-segments' );
		if ( ! $segments.length ) {
			return;
		}

		var current = $select.val();
		var iconSvg = sideSelectShirtIconSvg();
		$segments.empty();

		$select.find( 'option' ).each( function () {
			var $opt = $( this );
			var val = $opt.attr( 'value' );
			var label = $opt.text();
			var isActive = val === current;
			var $btn = $(
				'<button type="button" class="cpb-side-select-segment" role="tab" />'
			)
				.attr( 'data-value', val )
				.attr( 'aria-selected', isActive ? 'true' : 'false' );

			if ( isActive ) {
				$btn.addClass( 'is-active' );
			}

			var thumbUrl = $opt.attr( 'data-thumb-url' ) || '';
			var $icon = $( '<span class="cpb-side-select-segment-icon" />' );
			if ( thumbUrl ) {
				$icon.append(
					$( '<img class="cpb-side-select-segment-thumb" alt="" />' )
						.attr( 'src', thumbUrl )
						.attr( 'loading', 'lazy' )
						.attr( 'decoding', 'async' )
				);
			} else {
				$icon.html( iconSvg );
			}

			$btn.append(
				$icon,
				$( '<span class="cpb-side-select-segment-label" />' ).text(
					label
				)
			);
			$segments.append( $btn );
		} );
	}

	function syncSideSelectUi( $select ) {
		var $wrap = $select.closest( '.cpb-side-select-wrap' );
		var $ui = $wrap.find( '.cpb-side-select-ui' );
		if ( ! $ui.length ) {
			return;
		}

		if ( $wrap.hasClass( 'cpb-side-select-segments-mode' ) ) {
			syncSideSelectSegments( $select );
			return;
		}

		var $trigger = $ui.find( '.cpb-side-select-trigger' );
		var $menu = $ui.find( '.cpb-side-select-menu' );
		var current = $select.val();
		$menu.empty();

		$select.find( 'option' ).each( function () {
			var $opt = $( this );
			var val = $opt.attr( 'value' );
			var label = $opt.text();
			var $li = $( '<li role="option" />' )
				.attr( 'data-value', val )
				.text( label );
			if ( val === current ) {
				$li.addClass( 'is-selected' ).attr( 'aria-selected', 'true' );
			}
			$menu.append( $li );
		} );

		var $selected = $select.find( 'option:selected' );
		var label = $selected.length ? $selected.text() : '';
		var iconSvg = sideSelectShirtIconSvg();
		$trigger.empty();
		$trigger.append(
			$( '<span class="cpb-side-select-trigger-icon" />' ).html( iconSvg ),
			$( '<span class="cpb-side-select-trigger-label" />' ).text( label )
		);
	}

	function enhanceSideSelect( $select ) {
		if ( ! $select.length ) {
			return;
		}

		var $wrap = $select.closest( '.cpb-side-select-wrap' );
		if ( ! $wrap.length ) {
			return;
		}
		if ( $select.find( 'option' ).length <= 1 ) {
			$wrap.removeClass( 'cpb-side-select-visible' );
			$wrap.find( '.cpb-side-select-ui' ).hide();
			return;
		}
		$wrap.addClass( 'cpb-side-select-visible' );
		$wrap.find( '.cpb-side-select-ui' ).show();
		if ( ! $select.data( 'cpbEnhanced' ) ) {
			$select.data( 'cpbEnhanced', true );
			$select.addClass( 'cpb-side-select-native' );
			$wrap.addClass( 'cpb-side-select-enhanced' );

			var useSegments = isAdvanceBuilderPage();
			if ( useSegments ) {
				$wrap.addClass( 'cpb-side-select-segments-mode' );
			}

			var $ui = $(
				'<div class="cpb-side-select-ui' +
					( useSegments ? ' cpb-side-select-ui--segments' : '' ) +
					'" />'
			);
			$wrap.append( $ui );

			if ( useSegments ) {
				var $segments = $(
					'<div class="cpb-side-select-segments" role="tablist" aria-label="' +
						cpbpwcMvI18n( 'canvasViewSelectLabel', 'Canvas view' ) +
						'" />'
				);
				$ui.append( $segments );

				$segments.on(
					'click',
					'.cpb-side-select-segment',
					function ( e ) {
						e.preventDefault();
						e.stopPropagation();
						var val = $( this ).attr( 'data-value' );
						if (
							val !== undefined &&
							$select.val() !== val
						) {
							$select.val( val ).trigger( 'change' );
						} else {
							syncSideSelectUi( $select );
						}
					}
				);
			} else {
				var $trigger = $(
					'<button type="button" class="cpb-side-select-trigger" aria-haspopup="listbox" aria-expanded="false" />'
				);
				var $menu = $(
					'<ul class="cpb-side-select-menu" role="listbox" />'
				);
				$ui.append( $trigger, $menu );

				$trigger.on( 'mousedown touchstart pointerdown', function ( e ) {
					e.stopPropagation();
				} );

				$trigger.on( 'click', function ( e ) {
					e.preventDefault();
					e.stopPropagation();

					var isOpen = $menu.hasClass( 'is-open' );
					closeAllSideSelectMenus();

					if ( ! isOpen ) {
						$menu.addClass( 'is-open' );
						$trigger.attr( 'aria-expanded', 'true' );
						placeSideSelectMenu( $trigger, $menu );
					}
				} );

				$menu.on( 'click', 'li[role="option"]', function ( e ) {
					e.stopPropagation();

					var val = $( this ).attr( 'data-value' );
					if ( val !== undefined && $select.val() !== val ) {
						$select.val( val ).trigger( 'change' );
					} else {
						syncSideSelectUi( $select );
					}
					$menu.removeClass( 'is-open' ).removeAttr( 'style' );
					$trigger.attr( 'aria-expanded', 'false' );
				} );

				$trigger.closest( '.cpb-canvas-toolbar-wrap' ).on(
					'scroll.cpbSideUi',
					closeAllSideSelectMenus
				);
			}

			$select.on( 'change.cpbSideUi', function () {
				syncSideSelectUi( $select );
			} );

			if ( window.MutationObserver ) {
				var obs = new MutationObserver( function () {
					syncSideSelectUi( $select );
				} );
				obs.observe( $select[ 0 ], {
					childList: true,
					subtree: true,
					characterData: true,
				} );
			}
		}
		syncSideSelectUi( $select );
	}

	function initSideSelectEnhancements() {
		$( '#product-designer .cpb-side-select' ).each( function () {
			enhanceSideSelect( $( this ) );
		} );
	}

	$( document ).on( 'click.cpbSideSelectUi', function () {
		closeAllSideSelectMenus();
	} );

	$( window ).on( 'resize.cpbSideSelectUi', function () {
		closeAllSideSelectMenus();
	} );

	var sideSelectEnhanceAttempts = 0;
	var sideSelectEnhanceTimer = setInterval( function () {
		sideSelectEnhanceAttempts++;
		initSideSelectEnhancements();
		if ( sideSelectEnhanceAttempts > 40 ) {
			clearInterval( sideSelectEnhanceTimer );
		}
	}, 250 );
} )( jQuery );
