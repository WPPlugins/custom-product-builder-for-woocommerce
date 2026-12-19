/**
 * Toolkit: Design Layers — Canva-style adjustable layer stack.
 *
 * @package CustomProductBuilderProWC
 */
( function ( window, $ ) {
	'use strict';

	if ( ! window.cpbpwc || ! $ ) {
		return;
	}

	if ( window.cpbpwc.toolkit && window.cpbpwc.toolkit.registerModule ) {
		window.cpbpwc.toolkit.registerModule( 'design_layers', {
			source: 'toolkit/design-layers',
		} );
	}

	window.cpbpwc.features = window.cpbpwc.features || {};
	var settings = ( window.cpbpwc.data && window.cpbpwc.data.settings ) || {};
	var enabled = String( settings.design_layers ) === '1';
	window.cpbpwc.features.design_layers = { enabled: enabled };

	if ( ! enabled ) {
		return;
	}

	var selectedKey = null;
	var lastHostCtx = null;
	var dragKey = null;
	var suppressRefresh = false;

	function i18n( key, fallback ) {
		if ( cpbpwc.i18n && cpbpwc.i18n[ key ] ) {
			return cpbpwc.i18n[ key ];
		}
		if ( cpbpwc.data && cpbpwc.data.i18n && cpbpwc.data.i18n[ key ] ) {
			return cpbpwc.data.i18n[ key ];
		}
		return fallback;
	}

	function getHost( $root ) {
		if ( $root && $root.length ) {
			var direct = $root.data( 'cpbpwcLayerHost' );
			if ( direct ) {
				lastHostCtx = { host: direct, $container: $root };
				return lastHostCtx;
			}
		}
		if ( lastHostCtx && lastHostCtx.host ) {
			return lastHostCtx;
		}
		var found = null;
		$(
			'.wrapper-memes-main, .cpbpwc-advance-builder, #product-designer, .cpbpwc-designer-shell, .amm_canvas'
		)
			.add( $( '.amm_canvas' ).closest( 'div' ) )
			.each( function () {
				var $el = $( this );
				var h = $el.data( 'cpbpwcLayerHost' );
				if ( h ) {
					found = { host: h, $container: $el };
					return false;
				}
			} );
		if ( found ) {
			lastHostCtx = found;
		}
		return found;
	}

	function truncate( str, max ) {
		str = String( str || '' );
		return str.length > max ? str.slice( 0, max ) + '...' : str;
	}

	// Customer uploads are read as data: or blob: URLs; splitting those on "/" yields base64 noise.
	function isInlineSrc( src ) {
		return /^(data|blob):/i.test( String( src || '' ) );
	}

	function productLayerLabel( img ) {
		if ( ! img ) {
			return i18n( 'layerProductText', 'Main image' );
		}
		var title = ( img.title || img.alt || '' ).toString().trim();
		if ( title ) {
			return truncate( title, 22 );
		}
		var src = ( img.src || img.currentSrc || '' ).toString();
		if ( isInlineSrc( src ) ) {
			return i18n( 'layerUploadText', 'Uploaded image' );
		}
		if ( src ) {
			var file = src.split( '?' )[ 0 ].split( '/' ).pop() || '';
			try {
				file = decodeURIComponent( file );
			} catch ( e ) {
				/* ignore */
			}
			if ( file ) {
				return truncate( file, 22 );
			}
		}
		return i18n( 'layerProductText', 'Main image' );
	}

	function layerLabel( layer ) {
		if ( layer.type === 'product' ) {
			return productLayerLabel( layer.ref );
		}
		if ( layer.type === 'image' ) {
			var img = layer.ref && layer.ref.img ? layer.ref.img : null;
			var title = ( img && ( img.title || img.alt ) ) || '';
			if ( title && ! /admin-ajax\.php/i.test( title ) ) {
				return truncate( title, 22 );
			}
			if ( img && ( img._cpbpwcLineType === 'ai' || /admin-ajax\.php/i.test( String( img.src || '' ) ) ) ) {
				return i18n( 'layerAiText', 'AI artwork' );
			}
			if ( img && isInlineSrc( img.src ) ) {
				return i18n( 'layerUploadText', 'Uploaded image' );
			}
			if ( img && img.src ) {
				var clipFile = String( img.src )
					.split( '?' )[ 0 ]
					.split( '/' )
					.pop();
				if ( clipFile ) {
					try {
						clipFile = decodeURIComponent( clipFile );
					} catch ( e2 ) {
						/* ignore */
					}
					return truncate( clipFile, 22 );
				}
			}
			return i18n( 'layerImageText', 'Image' );
		}
		var $input = $( '#' + layer.id );
		var val = ( $input.val() || '' ).toString().trim();
		if ( ! val ) {
			return i18n( 'layerTextText', 'Text' );
		}
		return truncate( val, 22 );
	}

	function getProductLayer( ctx ) {
		if ( ! ctx || ! ctx.host || typeof ctx.host.getCanvasInfo !== 'function' ) {
			return null;
		}
		var info = ctx.host.getCanvasInfo();
		if ( ! info || ! info.img ) {
			return null;
		}
		return {
			type: 'product',
			id: 'base',
			locked: true,
			z: 0,
			ref: info.img,
		};
	}

	function layerThumbHtml( layer ) {
		if ( layer.type === 'product' && layer.ref && layer.ref.src ) {
			return (
				'<span class="cpbpwc-layers-item__thumb" style="background-image:url(\'' +
				String( layer.ref.src ).replace( /'/g, '%27' ) +
				'\')"></span>'
			);
		}
		if ( layer.type === 'image' && layer.ref && layer.ref.img && layer.ref.img.src ) {
			return (
				'<span class="cpbpwc-layers-item__thumb" style="background-image:url(\'' +
				String( layer.ref.img.src ).replace( /'/g, '%27' ) +
				'\')"></span>'
			);
		}
		if ( layer.type === 'text' ) {
			var preview = truncate( layerLabel( layer ), 8 );
			return (
				'<span class="cpbpwc-layers-item__thumb cpbpwc-layers-item__thumb--text">' +
				$( '<span/>' ).text( preview ).html() +
				'</span>'
			);
		}
		return '<span class="cpbpwc-layers-item__thumb cpbpwc-layers-item__thumb--empty"></span>';
	}

	function ensurePanel() {
		var $panel = $( '#cpbpwc-layers-panel' );
		if ( $panel.length ) {
			return $panel;
		}

		$panel = $(
			'<aside id="cpbpwc-layers-panel" class="cpbpwc-layers-panel" aria-label="' +
				i18n( 'layersPanelText', 'Layers' ) +
				'">' +
				'<div class="cpbpwc-layers-panel__head">' +
				'<strong class="cpbpwc-layers-panel__title">' +
				i18n( 'layersPanelText', 'Layers' ) +
				'</strong>' +
				'<button type="button" class="cpbpwc-layers-panel__toggle" aria-expanded="true" title="' +
				i18n( 'collapseText', 'Collapse' ) +
				'">−</button>' +
				'</div>' +
				'<div class="cpbpwc-layers-panel__toolbar" role="toolbar" aria-label="' +
				i18n( 'arrangeText', 'Arrange' ) +
				'">' +
				'<button type="button" class="cpbpwc-layers-btn" data-layer-action="front" title="' +
				i18n( 'bringToFrontText', 'Bring to front' ) +
				'"><span aria-hidden="true">⬆⬆</span></button>' +
				'<button type="button" class="cpbpwc-layers-btn" data-layer-action="up" title="' +
				i18n( 'bringForwardText', 'Bring forward' ) +
				'"><span aria-hidden="true">⬆</span></button>' +
				'<button type="button" class="cpbpwc-layers-btn" data-layer-action="down" title="' +
				i18n( 'sendBackwardText', 'Send backward' ) +
				'"><span aria-hidden="true">⬇</span></button>' +
				'<button type="button" class="cpbpwc-layers-btn" data-layer-action="back" title="' +
				i18n( 'sendToBackText', 'Send to back' ) +
				'"><span aria-hidden="true">⬇⬇</span></button>' +
				'</div>' +
				'<p class="cpbpwc-layers-panel__hint">' +
				i18n( 'layersDragHintText', 'Drag layers to reorder' ) +
				'</p>' +
				'<ul class="cpbpwc-layers-panel__list" role="listbox"></ul>' +
				'<p class="cpbpwc-layers-panel__empty">' +
				i18n( 'layersEmptyText', 'Add text or images to see layers.' ) +
				'</p>' +
				'</aside>'
		);

		var $mount =
			$( '.cpbpwc-canvas-overlay-dock' ).first().length
				? $( '.cpbpwc-canvas-overlay-dock' ).first()
				: $(
						'.wrapper-memes-preview, .cpbpwc-canvas-container, #wrapper_canvas_background'
				  ).first();

		if ( $mount.length ) {
			$mount.append( $panel );
		} else {
			$( 'body' ).append( $panel );
		}

		var placeLayersPanel = function () {
			var narrow = window.matchMedia( '(max-width: 900px)' ).matches;
			if ( narrow ) {
				var $anchor = $(
					'.wrapper-memes-main, .cpbpwc-canvas-stage, .wrapper-memes-preview'
				).first();
				if ( $anchor.length ) {
					$anchor.after( $panel );
				}
				$panel.addClass( 'is-stacked' );
				return;
			}
			var $dock = $( '.cpbpwc-canvas-overlay-dock' ).first();
			if ( $dock.length ) {
				$dock.append( $panel );
			}
			$panel.removeClass( 'is-stacked' );
		};
		placeLayersPanel();
		$( window ).on( 'resize.cpbpwcLayers', placeLayersPanel );

		$panel.on( 'click', '.cpbpwc-layers-panel__toggle', function () {
			var collapsed = $panel
				.toggleClass( 'is-collapsed' )
				.hasClass( 'is-collapsed' );
			$( this )
				.attr( 'aria-expanded', collapsed ? 'false' : 'true' )
				.text( collapsed ? '+' : '−' );
		} );

		$panel.on( 'click', '.cpbpwc-layers-item', function ( e ) {
			if ( $( e.target ).closest( '.cpbpwc-layers-item__grip' ).length ) {
				return;
			}
			selectedKey = $( this ).attr( 'data-layer-key' );
			refreshList();
			if ( $( this ).hasClass( 'is-locked' ) ) {
				// Main image / locked: clear canvas selection outline from other layers.
				clearCanvasLayerSelection();
			} else {
				focusLayer( selectedKey );
			}
		} );

		$panel.on( 'click', '[data-layer-action]', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			applyAction( $( this ).attr( 'data-layer-action' ) );
		} );

		bindDrag( $panel );

		return $panel;
	}

	function bindDrag( $panel ) {
		var $list = $panel.find( '.cpbpwc-layers-panel__list' );

		$list.on( 'dragstart', '.cpbpwc-layers-item:not(.is-locked)', function ( e ) {
			dragKey = $( this ).attr( 'data-layer-key' );
			selectedKey = dragKey;
			$( this ).addClass( 'is-dragging' );
			$panel.addClass( 'is-reordering' );
			if ( e.originalEvent && e.originalEvent.dataTransfer ) {
				e.originalEvent.dataTransfer.effectAllowed = 'move';
				e.originalEvent.dataTransfer.setData( 'text/plain', dragKey );
			}
		} );

		$list.on( 'dragend', '.cpbpwc-layers-item', function () {
			$( this ).removeClass( 'is-dragging' );
			$panel.removeClass( 'is-reordering' );
			$list.find( '.is-drop-before, .is-drop-after' ).removeClass( 'is-drop-before is-drop-after' );
			dragKey = null;
		} );

		$list.on( 'dragover', '.cpbpwc-layers-item', function ( e ) {
			e.preventDefault();
			if ( ! dragKey ) {
				return;
			}
			var $target = $( this );
			if ( $target.attr( 'data-layer-key' ) === dragKey ) {
				return;
			}
			// Allow drop on PRODUCT (locked) to move above/behind it.
			$list
				.find( '.is-drop-before, .is-drop-after' )
				.removeClass( 'is-drop-before is-drop-after' );
			var rect = this.getBoundingClientRect();
			var before = e.originalEvent.clientY < rect.top + rect.height / 2;
			$target.addClass( before ? 'is-drop-before' : 'is-drop-after' );
			if ( e.originalEvent && e.originalEvent.dataTransfer ) {
				e.originalEvent.dataTransfer.dropEffect = 'move';
			}
		} );

		$list.on( 'dragleave', '.cpbpwc-layers-item', function () {
			$( this ).removeClass( 'is-drop-before is-drop-after' );
		} );

		$list.on( 'drop', '.cpbpwc-layers-item', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			var $target = $( this );
			$list
				.find( '.is-drop-before, .is-drop-after' )
				.removeClass( 'is-drop-before is-drop-after' );
			if ( ! dragKey ) {
				return;
			}
			var targetKey = $target.attr( 'data-layer-key' );
			if ( ! targetKey || targetKey === dragKey ) {
				return;
			}
			var rect = this.getBoundingClientRect();
			var placeBefore =
				e.originalEvent.clientY < rect.top + rect.height / 2;
			reorderByDrag( dragKey, targetKey, placeBefore );
			dragKey = null;
			$panel.removeClass( 'is-reordering' );
		} );
	}

	function clearCanvasLayerSelection() {
		var ctx = getHost();
		if ( ! ctx || ! ctx.$container ) {
			return;
		}
		ctx.$container
			.find( '.imageBoxDR, .boxDR' )
			.removeClass( 'cpbpwc-layer-selected' );
	}

	function focusLayer( key ) {
		if ( ! key ) {
			return;
		}
		var parts = String( key ).split( ':' );
		var type = parts[ 0 ];
		var id = parts.slice( 1 ).join( ':' );
		var ctx = getHost();
		if ( ! ctx ) {
			return;
		}
		if ( type === 'product' ) {
			clearCanvasLayerSelection();
			return;
		}
		if ( type === 'image' ) {
			clearCanvasLayerSelection();
			ctx.$container
				.find( '#' + id )
				.addClass( 'cpbpwc-layer-selected' )
				.trigger( 'mousedown' );
		} else if ( type === 'text' ) {
			var texts = ctx.host.getTexts();
			var t = texts && texts[ id ];
			clearCanvasLayerSelection();
			if ( t && t.id_box ) {
				ctx.$container.find( '#' + t.id_box ).addClass( 'cpbpwc-layer-selected' );
				ctx.$container.find( '#' + id ).trigger( 'focus' );
			}
		}
	}

	/**
	 * Panel rows top→bottom = front→back.
	 * Front design layers, then locked PRODUCT, then behind-product layers.
	 */
	function buildPanelRows( ctx ) {
		var sorted = ctx.host.collect() || [];
		var frontAsc = [];
		var behindAsc = [];
		sorted.forEach( function ( layer ) {
			if ( layer.ref && layer.ref.behindProduct ) {
				behindAsc.push( layer );
			} else {
				frontAsc.push( layer );
			}
		} );
		var rows = frontAsc.slice().reverse();
		var product = getProductLayer( ctx );
		if ( product ) {
			rows.push( product );
		}
		behindAsc
			.slice()
			.reverse()
			.forEach( function ( layer ) {
				rows.push( layer );
			} );
		return rows;
	}

	/** Apply z-order + behindProduct from panel rows (front→back). */
	function commitPanelRows( ctx, rows ) {
		var productIdx = -1;
		var i;
		for ( i = 0; i < rows.length; i++ ) {
			if ( rows[ i ].type === 'product' ) {
				productIdx = i;
				break;
			}
		}

		var frontLayers = [];
		var behindLayers = [];
		rows.forEach( function ( layer, rowIdx ) {
			if ( layer.type === 'product' ) {
				return;
			}
			if ( productIdx >= 0 && rowIdx > productIdx ) {
				behindLayers.push( layer );
			} else {
				frontLayers.push( layer );
			}
		} );

		frontLayers.forEach( function ( layer, fi ) {
			layer.ref.behindProduct = false;
			layer.ref.zIndex = ( frontLayers.length - fi ) * 10 + 1000;
		} );
		behindLayers.forEach( function ( layer, bi ) {
			layer.ref.behindProduct = true;
			layer.ref.zIndex = ( behindLayers.length - bi ) * 10;
		} );

		suppressRefresh = true;
		ctx.host.syncDom();
		ctx.host.repaint();
		suppressRefresh = false;
		refreshList();
	}

	/**
	 * Drag reorder in panel (front→back). PRODUCT is a fixed pivot.
	 * placeBefore: insert above target in the list.
	 */
	function reorderByDrag( fromKey, toKey, placeBefore ) {
		var ctx = getHost();
		if ( ! ctx ) {
			return;
		}
		if ( String( fromKey ).indexOf( 'product:' ) === 0 ) {
			return;
		}

		var rows = buildPanelRows( ctx );
		var fromIdx = -1;
		var toIdx = -1;
		var i;
		for ( i = 0; i < rows.length; i++ ) {
			var key = rows[ i ].type + ':' + rows[ i ].id;
			if ( key === fromKey ) {
				fromIdx = i;
			}
			if ( key === toKey ) {
				toIdx = i;
			}
		}
		if ( fromIdx < 0 || toIdx < 0 || fromIdx === toIdx ) {
			return;
		}

		var moving = rows.splice( fromIdx, 1 )[ 0 ];
		if ( fromIdx < toIdx ) {
			toIdx -= 1;
		}
		var insertAt = placeBefore ? toIdx : toIdx + 1;
		if ( insertAt < 0 ) {
			insertAt = 0;
		}
		if ( insertAt > rows.length ) {
			insertAt = rows.length;
		}
		rows.splice( insertAt, 0, moving );

		selectedKey = fromKey;
		commitPanelRows( ctx, rows );
	}

	function refreshList() {
		if ( suppressRefresh ) {
			return;
		}
		var ctx = getHost();
		var $panel = ensurePanel();
		var $list = $panel.find( '.cpbpwc-layers-panel__list' );
		var $empty = $panel.find( '.cpbpwc-layers-panel__empty' );
		var $hint = $panel.find( '.cpbpwc-layers-panel__hint' );
		$list.empty();

		// A design already in the cart shows a static preview instead of the builder.
		var builderHidden =
			$( '.cpbpwc-design-preview-mode:visible, .cpbpwc-advance-saved-preview:visible' ).length > 0;
		$panel.toggleClass( 'is-builder-hidden', builderHidden ).prop( 'hidden', builderHidden );
		if ( builderHidden ) {
			return;
		}

		if ( ! ctx || ! ctx.host.collect ) {
			$empty.show();
			$hint.hide();
			return;
		}

		var rows = buildPanelRows( ctx );
		var designCount = rows.filter( function ( l ) {
			return l.type !== 'product';
		} ).length;

		if ( ! rows.length ) {
			$empty.show();
			$hint.hide();
			return;
		}
		$empty.hide();
		$hint.toggle( designCount > 0 );

		rows.forEach( function ( layer ) {
			var key = layer.type + ':' + layer.id;
			var locked = !! layer.locked || layer.type === 'product';
			var typeLabel =
				layer.type === 'product'
					? i18n( 'layerProductText', 'Main image' )
					: layer.type === 'image'
					? i18n( 'layerImageText', 'Image' )
					: i18n( 'layerTextText', 'Text' );
			var $li = $(
				'<li class="cpbpwc-layers-item' +
					( selectedKey === key ? ' is-active' : '' ) +
					( locked ? ' is-locked' : '' ) +
					'" role="option" data-layer-key="' +
					key +
					'" data-layer-type="' +
					layer.type +
					'"' +
					( locked
						? ' aria-disabled="true"'
						: ' draggable="true"' ) +
					'>' +
					( locked
						? '<span class="cpbpwc-layers-item__grip cpbpwc-layers-item__grip--locked" aria-hidden="true"></span>'
						: '<span class="cpbpwc-layers-item__grip" title="' +
						  i18n( 'layersDragHintText', 'Drag to reorder' ) +
						  '" aria-hidden="true">' +
						  '<span></span><span></span><span></span><span></span><span></span><span></span>' +
						  '</span>' ) +
					layerThumbHtml( layer ) +
					'<span class="cpbpwc-layers-item__meta">' +
					'<span class="cpbpwc-layers-item__type"></span>' +
					'<span class="cpbpwc-layers-item__label"></span>' +
					'</span>' +
					( locked
						? '<span class="cpbpwc-layers-item__lock" title="' +
						  i18n( 'layerLockedText', 'Base product layer (fixed)' ) +
						  '">lock</span>'
						: '' ) +
					'</li>'
			);
			$li.find( '.cpbpwc-layers-item__type' ).text( typeLabel );
			$li.find( '.cpbpwc-layers-item__label' ).text( layerLabel( layer ) );
			$list.append( $li );
		} );
	}

	function applyAction( action ) {
		var ctx = getHost();
		if ( ! ctx || ! selectedKey ) {
			return;
		}
		var parts = String( selectedKey ).split( ':' );
		var type = parts[ 0 ];
		var id = parts.slice( 1 ).join( ':' );
		if ( type === 'product' ) {
			return;
		}

		var rows = buildPanelRows( ctx );
		var idx = -1;
		var i;
		for ( i = 0; i < rows.length; i++ ) {
			if (
				rows[ i ].type === type &&
				String( rows[ i ].id ) === String( id )
			) {
				idx = i;
				break;
			}
		}
		if ( idx < 0 ) {
			return;
		}

		// Panel is front→back (index 0 = top/front).
		var target = idx;
		if ( action === 'front' ) {
			target = 0;
		} else if ( action === 'back' ) {
			target = rows.length - 1;
		} else if ( action === 'up' ) {
			target = Math.max( 0, idx - 1 );
		} else if ( action === 'down' ) {
			target = Math.min( rows.length - 1, idx + 1 );
		}

		if ( target === idx ) {
			return;
		}

		// `target` is the layer's final position. Moving past the locked
		// PRODUCT row simply puts the layer above or below it. (Shifting the
		// index after removal made "Send backward" a no-op.)
		var moving = rows.splice( idx, 1 )[ 0 ];
		rows.splice( target, 0, moving );
		commitPanelRows( ctx, rows );
	}

	function resolveKeyFromTarget( $el ) {
		if ( ! $el || ! $el.length ) {
			return null;
		}
		var $img = $el.closest( '.imageBoxDR' );
		if ( $img.length && $img.attr( 'id' ) ) {
			return 'image:' + $img.attr( 'id' );
		}
		var $box = $el.closest( '.boxDR' );
		if ( $box.length ) {
			var boxId = $box.attr( 'id' );
			var ctx = getHost();
			if ( ctx && ctx.host.getTexts ) {
				var texts = ctx.host.getTexts() || {};
				var found = null;
				var keyList = texts.keys || [];
				$.each( keyList, function ( _i, tid ) {
					if ( texts[ tid ] && texts[ tid ].id_box === boxId ) {
						found = 'text:' + tid;
						return false;
					}
				} );
				if ( found ) {
					return found;
				}
			}
			var $ta = $box.find( 'textarea.amm-text, textarea' ).first();
			if ( $ta.length && $ta.attr( 'id' ) ) {
				return 'text:' + $ta.attr( 'id' );
			}
		}
		return null;
	}

	/** When right-click lands on canvas, pick the topmost overlay under the cursor. */
	function resolveKeyAtPoint( x, y ) {
		var hit = document.elementFromPoint( x, y );
		var fromEl = resolveKeyFromTarget( $( hit ) );
		if ( fromEl ) {
			return fromEl;
		}
		var ctx = getHost();
		var $root = ctx && ctx.$container ? ctx.$container : $( document );
		var best = null;
		var bestZ = -Infinity;
		$root.find( '.imageBoxDR, .boxDR' ).each( function () {
			var r = this.getBoundingClientRect();
			if ( x < r.left || x > r.right || y < r.top || y > r.bottom ) {
				return;
			}
			var z = parseInt( window.getComputedStyle( this ).zIndex, 10 );
			if ( isNaN( z ) ) {
				z = 0;
			}
			if ( z >= bestZ ) {
				bestZ = z;
				best = $( this );
			}
		} );
		return best ? resolveKeyFromTarget( best ) : null;
	}

	function ensureContextMenu() {
		var $menu = $( '#cpbpwc-layers-context' );
		if ( $menu.length ) {
			return $menu;
		}

		$menu = $(
			'<div id="cpbpwc-layers-context" class="cpbpwc-layers-context" hidden role="menu">' +
				'<div class="cpbpwc-layers-context__group" role="none">' +
				'<button type="button" class="cpbpwc-layers-context__item" role="menuitem" data-layer-action="front">' +
				'<span class="cpbpwc-layers-context__icon" aria-hidden="true">' +
				'<svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M4 8h12v2H4V8zm2-4h12v2H6V4zm-2 8h12v2H4v-2zm2 4h12v2H6v-2z"/></svg>' +
				'</span>' +
				'<span class="cpbpwc-layers-context__label"></span>' +
				'<kbd class="cpbpwc-layers-context__kbd">Ctrl+Alt+]</kbd>' +
				'</button>' +
				'<button type="button" class="cpbpwc-layers-context__item" role="menuitem" data-layer-action="up">' +
				'<span class="cpbpwc-layers-context__icon" aria-hidden="true">' +
				'<svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M7 14l5-5 5 5H7z"/></svg>' +
				'</span>' +
				'<span class="cpbpwc-layers-context__label"></span>' +
				'<kbd class="cpbpwc-layers-context__kbd">Ctrl+]</kbd>' +
				'</button>' +
				'<button type="button" class="cpbpwc-layers-context__item" role="menuitem" data-layer-action="down">' +
				'<span class="cpbpwc-layers-context__icon" aria-hidden="true">' +
				'<svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M7 10l5 5 5-5H7z"/></svg>' +
				'</span>' +
				'<span class="cpbpwc-layers-context__label"></span>' +
				'<kbd class="cpbpwc-layers-context__kbd">Ctrl+[</kbd>' +
				'</button>' +
				'<button type="button" class="cpbpwc-layers-context__item" role="menuitem" data-layer-action="back">' +
				'<span class="cpbpwc-layers-context__icon" aria-hidden="true">' +
				'<svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M4 16h12v2H4v-2zm2-4h12v2H6v-2zm-2-4h12v2H4V8zm2-4h12v2H6V4z"/></svg>' +
				'</span>' +
				'<span class="cpbpwc-layers-context__label"></span>' +
				'<kbd class="cpbpwc-layers-context__kbd">Ctrl+Alt+[</kbd>' +
				'</button>' +
				'</div>' +
				'<div class="cpbpwc-layers-context__sep" role="separator"></div>' +
				'<button type="button" class="cpbpwc-layers-context__item" role="menuitem" data-layer-action="show">' +
				'<span class="cpbpwc-layers-context__icon" aria-hidden="true">' +
				'<svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M4 6h16v2H4V6zm0 5h16v2H4v-2zm0 5h10v2H4v-2z"/></svg>' +
				'</span>' +
				'<span class="cpbpwc-layers-context__label"></span>' +
				'<kbd class="cpbpwc-layers-context__kbd">Alt+1</kbd>' +
				'</button>' +
				'</div>'
		);

		$menu
			.find( '[data-layer-action="front"] .cpbpwc-layers-context__label' )
			.text( i18n( 'bringToFrontText', 'Bring to front' ) );
		$menu
			.find( '[data-layer-action="up"] .cpbpwc-layers-context__label' )
			.text( i18n( 'bringForwardText', 'Bring forward' ) );
		$menu
			.find( '[data-layer-action="down"] .cpbpwc-layers-context__label' )
			.text( i18n( 'sendBackwardText', 'Send backward' ) );
		$menu
			.find( '[data-layer-action="back"] .cpbpwc-layers-context__label' )
			.text( i18n( 'sendToBackText', 'Send to back' ) );
		$menu
			.find( '[data-layer-action="show"] .cpbpwc-layers-context__label' )
			.text( i18n( 'showLayersText', 'Show layers' ) );

		$( 'body' ).append( $menu );

		$menu.on( 'click', '[data-layer-action]', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			var action = $( this ).attr( 'data-layer-action' );
			hideContextMenu();
			if ( action === 'show' ) {
				showLayersPanel();
				return;
			}
			applyAction( action );
		} );

		return $menu;
	}

	function hideContextMenu() {
		var $menu = $( '#cpbpwc-layers-context' );
		if ( $menu.length ) {
			$menu.attr( 'hidden', 'hidden' ).removeClass( 'is-open' ).hide();
		}
	}

	function showContextMenu( x, y, key, hasLayer ) {
		var $menu = ensureContextMenu();
		$menu
			.find(
				'[data-layer-action="front"], [data-layer-action="up"], [data-layer-action="down"], [data-layer-action="back"]'
			)
			.prop( 'disabled', ! hasLayer )
			.toggleClass( 'is-disabled', ! hasLayer );

		if ( key ) {
			selectedKey = key;
			refreshList();
			// Select without synthetic mousedown — that was instantly closing the menu.
			var parts = String( key ).split( ':' );
			var ctx = getHost();
			if ( ctx && parts[ 0 ] === 'image' ) {
				ctx.$container
					.find( '.imageBoxDR' )
					.removeClass( 'cpbpwc-layer-selected' );
				ctx.$container
					.find( '#' + parts.slice( 1 ).join( ':' ) )
					.addClass( 'cpbpwc-layer-selected' );
			} else if ( ctx && parts[ 0 ] === 'text' ) {
				var texts = ctx.host.getTexts();
				var t = texts && texts[ parts.slice( 1 ).join( ':' ) ];
				ctx.$container
					.find( '.boxDR' )
					.removeClass( 'cpbpwc-layer-selected' );
				if ( t && t.id_box ) {
					ctx.$container
						.find( '#' + t.id_box )
						.addClass( 'cpbpwc-layer-selected' );
				}
			}
		}

		$menu.removeAttr( 'hidden' ).addClass( 'is-open' ).show();

		var pad = 8;
		var mw = $menu.outerWidth() || 240;
		var mh = $menu.outerHeight() || 200;
		var left = Math.min( x, window.innerWidth - mw - pad );
		var top = Math.min( y, window.innerHeight - mh - pad );
		left = Math.max( pad, left );
		top = Math.max( pad, top );
		$menu.css( { left: left + 'px', top: top + 'px' } );
	}

	function showLayersPanel() {
		var $panel = ensurePanel();
		$panel.removeClass( 'is-collapsed' );
		$panel
			.find( '.cpbpwc-layers-panel__toggle' )
			.attr( 'aria-expanded', 'true' )
			.text( '−' );
		$panel.addClass( 'is-flash' );
		refreshList();
		window.setTimeout( function () {
			$panel.removeClass( 'is-flash' );
		}, 900 );
		try {
			$panel[ 0 ].scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
		} catch ( err ) {
			/* ignore */
		}
	}

	function isBuilderContextTarget( el ) {
		var $t = $( el );
		if ( ! $t.length ) {
			return false;
		}
		if (
			$t.closest(
				'#cpbpwc-layers-panel, #cpbpwc-layers-context, .cpbpwc-layers-context'
			).length
		) {
			return false;
		}
		return !! $t.closest(
			'.imageBoxDR, .boxDR, .wrapper_canvas, .amm_canvas, #wrapper_canvas_background, .cpbpwc-canvas-container, .wrapper-memes-preview, .cpbpwc-advance-builder, .wrapper-memes-main'
		).length;
	}

	function onContextMenuCapture( e ) {
		if ( ! isBuilderContextTarget( e.target ) ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		getHost( $( e.target ).closest(
			'.wrapper-memes-main, .cpbpwc-advance-builder, .cpbpwc-canvas-container, .wrapper_canvas'
		) );
		var key =
			resolveKeyFromTarget( $( e.target ) ) ||
			resolveKeyAtPoint( e.clientX, e.clientY );
		showContextMenu( e.clientX, e.clientY, key, !! key );
	}

	function bindContextMenu() {
		if ( ! window._cpbpwcLayersCtxBound ) {
			document.addEventListener(
				'contextmenu',
				onContextMenuCapture,
				true
			);
			window._cpbpwcLayersCtxBound = true;
		}

		$( document ).off( 'mousedown.cpbpwcLayersHide' ).on(
			'mousedown.cpbpwcLayersHide',
			function ( e ) {
				// Right-button mousedown happens before contextmenu — don't kill the menu.
				if ( e.which === 3 || e.button === 2 ) {
					return;
				}
				if ( ! $( e.target ).closest( '#cpbpwc-layers-context' ).length ) {
					hideContextMenu();
				}
			}
		);

		$( document ).off( 'keydown.cpbpwcLayersMenu' ).on(
			'keydown.cpbpwcLayersMenu',
			function ( e ) {
				if ( e.key === 'Escape' ) {
					hideContextMenu();
				}
			}
		);

		$( document ).off( 'keydown.cpbpwcLayersHotkeys' ).on(
			'keydown.cpbpwcLayersHotkeys',
			function ( e ) {
				if (
					$( e.target ).is(
						'input, textarea, select, [contenteditable="true"]'
					)
				) {
					return;
				}
				var ctx = getHost();
				if ( ! ctx ) {
					return;
				}
				var key = e.key;
				var ctrl = e.ctrlKey || e.metaKey;
				var alt = e.altKey;

				if ( alt && ! ctrl && ( key === '1' || key === 'Digit1' ) ) {
					e.preventDefault();
					showLayersPanel();
					return;
				}
				if ( ! selectedKey || ! ctrl ) {
					return;
				}
				if ( key === ']' || key === 'BracketRight' ) {
					e.preventDefault();
					applyAction( alt ? 'front' : 'up' );
				} else if ( key === '[' || key === 'BracketLeft' ) {
					e.preventDefault();
					applyAction( alt ? 'back' : 'down' );
				}
			}
		);
	}

	function boot() {
		ensurePanel();
		ensureContextMenu();
		refreshList();
	}

	$( document ).on( 'cpbpwc:layer-host-ready', function ( _e, container ) {
		if ( container && container.jquery ) {
			getHost( container );
		}
		boot();
	} );

	// Undo/redo rebuild the canvas without firing CanvasPostChange, so they ask for a refresh.
	$( document ).on( 'CanvasPostChange cpbpwc:layers-refresh', function () {
		if ( enabled && ! suppressRefresh ) {
			refreshList();
		}
	} );

	$( function () {
		bindContextMenu();
		boot();
		setTimeout( boot, 800 );
	} );
} )( window, window.jQuery );
