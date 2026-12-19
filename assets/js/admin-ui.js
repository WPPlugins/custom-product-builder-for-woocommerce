/**
 * Product metabox admin UI: configure wizard, canvas views, logo restrictions.
 *
 * @package CustomProductBuilderProWC
 */
jQuery( document ).ready( function ( $ ) {
	var modal = $( '#cpb_config_modal' );
	var trigger = $( '#cpb-configure-trigger' );
	var toggle = $( '#enable_cpbpwc_toggle' );

	/**
	 * Show/hide flex-centered modals without jQuery forcing display:block.
	 * @param {jQuery} $overlay
	 * @param {number} duration
	 */
	function cpbwcShowFlexModal( $overlay, duration ) {
		duration = duration || 200;
		$overlay
			.removeClass( 'is-hidden' )
			.css( { display: 'flex', opacity: 0 } )
			.animate( { opacity: 1 }, duration );
	}

	/**
	 * Hide a flex-centered modal overlay.
	 *
	 * @param {jQuery}   $overlay    Modal overlay element.
	 * @param {number}   duration    Fade duration in milliseconds.
	 * @param {Function} afterClose  Optional callback after close animation.
	 */
	function cpbwcHideFlexModal( $overlay, duration, afterClose ) {
		duration = duration || 200;

		$overlay.animate( { opacity: 0 }, duration, function () {
			$overlay
				.addClass( 'is-hidden' )
				.css( { display: '', opacity: '' } );

			if ( typeof afterClose === 'function' ) {
				afterClose();
			}
		} );
	}

	var cpbTier = window.cpbpwc || {};
	var cpbIsFree = Boolean( cpbTier.isFree );

	function cpbGoToPricing() {
		if ( cpbTier.upgradeUrl ) {
			window.open( cpbTier.upgradeUrl, '_blank', 'noopener,noreferrer' );
		}
	}

	// Locked Pro items open the pricing page in a new tab, no confirm box.
	function cpbPromptProUpgrade() {
		cpbGoToPricing();
	}

	/**
	 * Toggle visibility of configure trigger.
	 */
	toggle.on( 'change', function () {
		if ( $( this ).is( ':checked' ) ) {
			trigger.fadeIn();
		} else {
			trigger.fadeOut();
		}
	} );

	/**
	 * Open modal.
	 */
	trigger.on( 'click', function ( e ) {
		e.preventDefault();
		goToStep( 1 );
		cpbwcShowFlexModal( modal );
		toggleAssetPriceFields();
		cpbApplyProductAssetsFreeTierUi();
		updateWizardProgress();
	} );

	/**
	 * Close modal.
	 */
	$( '.cpb-close-modal' ).on( 'click', function () {
		cpbwcHideFlexModal( modal, 200, function () {
			goToStep( 1 );
		} );
	} );

	/**
	 * Close modal on click outside.
	 */
	$( window ).on( 'click', function ( event ) {
		if ( $( event.target ).is( modal ) ) {
			cpbwcHideFlexModal( modal, 200, function () {
				goToStep( 1 );
			} );
		}
	} );

	var currentStep = 1;

	/* Canvas logo restriction editor (canvas background edit icon). */
	var $restrictModal = $( '#cpb_restrict_modal' );
	var $restrictPreview = $( '#cpb_restrict_preview' );
	var $restrictBox = $( '#cpb_restrict_box' );
	var $restrictLoader = $restrictModal.find( '.cpb-restrict-loader' );
	var $restrictX = $( '#cpb_restrict_x' );
	var $restrictY = $( '#cpb_restrict_y' );
	var $restrictW = $( '#cpb_restrict_w' );
	var $restrictH = $( '#cpb_restrict_h' );
	var restrictTargetInput = null;
	var restrictTargetImgId = null;
	var restrictContextCard = null;

	var $canvasViewsModal = $( '#cpb_canvas_views_modal' );
	var cpbCvTargetCard = null;
	var cpbCvPlaceholder = null;

	var cpbCvSessionLabels = [];

	function cpbCvResetSessionLabels() {
		cpbCvSessionLabels = [];
	}

	function cpbCvEscapeAttr( v ) {
		return String( v )
			.replace( /&/g, '&amp;' )
			.replace( /"/g, '&quot;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' );
	}

	function cpbCvEnsureLabelInList( lab ) {
		lab = String( lab || '' ).trim();
		if ( ! lab || lab === '__add__' ) {
			return;
		}

		var key = lab.toLowerCase();
		var exists = cpbCvSessionLabels.some( function ( x ) {
			return String( x ).toLowerCase() === key;
		} );
		if ( ! exists ) {
			cpbCvSessionLabels.push( lab );
		}
	}

	function cpbCvSyncLabelsFromViews( views ) {
		if ( ! views || ! views.length ) {
			return;
		}

		views.forEach( function ( v ) {
			var lab = v && v.label != null ? String( v.label ).trim() : '';
			if ( lab ) {
				cpbCvEnsureLabelInList( lab );
			}
		} );
	}

	function cpbCvMergedLabelList() {
		var seen = {};
		var out = [];

		function add( l ) {
			l = String( l || '' ).trim();
			if ( ! l || l === '__add__' ) {
				return;
			}

			var key = l.toLowerCase();
			if ( seen[ key ] ) {
				return;
			}
			seen[ key ] = true;
			out.push( l );
		}

		cpbCvSessionLabels.forEach( add );

		$( '#cpb_canvas_views_rows .cpb-cv-label' ).each( function () {
			add( $( this ).val() );
		} );

		return out;
	}

	function cpbCvLabelSelectOptionsHtml( selected ) {
		selected = String( selected || '' ).trim();

		var merged = cpbCvMergedLabelList();
		if (
			selected &&
			! merged.some( function ( l ) {
				return String( l ).toLowerCase() === selected.toLowerCase();
			} )
		) {
			merged = merged.concat( [ selected ] );
		}

		var html =
			'<option value="">' + cpbCvEscapeAttr( 'Select label' ) + '</option>';
		for ( var i = 0; i < merged.length; i++ ) {
			var l = merged[ i ];
			var isSel =
				l === selected ||
				( selected &&
					String( l ).toLowerCase() === selected.toLowerCase() );
			html +=
				'<option value="' +
				cpbCvEscapeAttr( l ) +
				'"' +
				( isSel ? ' selected' : '' ) +
				'>' +
				cpbCvEscapeAttr( l ) +
				'</option>';
		}
		html +=
			'<option value="__add__">' +
			cpbCvEscapeAttr( '+ Add label' ) +
			'</option>';
		return html;
	}

	function cpbCvRefreshAllRowLabels( $preferredRow, preferredLabel ) {
		preferredLabel = preferredLabel ? String( preferredLabel ).trim() : '';

		$( '#cpb_canvas_views_rows .cpb-cv-row' ).each( function () {
			var $r = $( this );
			var cur = $r.find( '.cpb-cv-label' ).val();
			if ( cur === '__add__' ) {
				cur = '';
			}
			if (
				$preferredRow &&
				$preferredRow.length &&
				$r[ 0 ] === $preferredRow[ 0 ] &&
				preferredLabel
			) {
				cur = preferredLabel;
			}
			$r.find( '.cpb-cv-label' ).html(
				cpbCvLabelSelectOptionsHtml( cur )
			);
		} );
	}

	function cpbCvSetLoading( $row, on ) {
		var $z = $row.find( '.cpb-cv-upload-zone' );
		$z.toggleClass( 'is-loading', !! on );
		if ( on ) {
			$z.attr( 'aria-busy', 'true' );
		} else {
			$z.removeAttr( 'aria-busy' );
		}
	}

	function cpbCvSetRowImage( $row, attId, thumb ) {
		var $img = $row.find( '.cpb-cv-upload-img' );
		var $zone = $row.find( '.cpb-cv-upload-zone' );
		$img.off( 'load.cpbCv error.cpbCv' );
		$row.find( '.cpb-cv-attachment-id' ).val(
			attId ? String( attId ) : ''
		);

		if ( attId && thumb ) {
			cpbCvSetLoading( $row, true );

			$img.on( 'load.cpbCv', function () {
				cpbCvSetLoading( $row, false );
			} );

			$img.on( 'error.cpbCv', function () {
				cpbCvSetLoading( $row, false );
			} );

			$img.attr( 'src', thumb ).attr( 'alt', '' );
			$zone.addClass( 'has-image' );
			if ( $img[ 0 ].complete && $img[ 0 ].naturalWidth ) {
				cpbCvSetLoading( $row, false );
			}
		} else {
			cpbCvSetLoading( $row, false );
			$img.removeAttr( 'src' ).attr( 'alt', '' );
			$zone.removeClass( 'has-image' );
		}
	}

	function cpbCvCreateRow( data ) {
		data = data || {};

		var lab = data.label != null ? String( data.label ).trim() : '';
		var idv = data.id ? String( data.id ) : '';
		var thumbUrl = data.thumbUrl || '';
		var priceVal =
			data.price !== undefined && data.price !== null && data.price !== ''
				? String( data.price )
				: '';
		var selectedVariations = data.variations && Array.isArray( data.variations )
			? data.variations.map( function ( v ) { return parseInt( v, 10 ); } )
			: [];
		var $row = $(
			'<div class="cpb-cv-row">' +
				'<div class="cpb-cv-upload-wrap">' +
				'<input type="hidden" class="cpb-cv-attachment-id" value="' +
				idv.replace( /"/g, '' ) +
				'" />' +
				'<button type="button" class="cpb-cv-upload-zone cpb-cv-pick">' +
				'<span class="cpb-cv-upload-empty">' +
				'<span class="cpb-cv-upload-icon" aria-hidden="true"></span>' +
				'<span class="cpb-cv-upload-text">Upload image</span>' +
				'</span>' +
				'<span class="cpb-cv-upload-loader" aria-hidden="true"></span>' +
				'<img class="cpb-cv-upload-img" src="" alt="" />' +
				'</button>' +
				'<button type="button" class="cpb-cv-remove-row" aria-label="Remove view">&times;</button>' +
				'</div>' +
				'<div class="cpb-cv-row-bottom">' +
				'<div class="cpb-cv-price-row">' +
				'<span class="cpb-cv-price-heading">Set Price</span>' +
				'<input type="number" class="cpb-cv-price" placeholder="Price (0)" min="0" step="1" value="' +
				priceVal.replace( /"/g, '' ) +
				'" />' +
				'</div>' +
				'<div class="cpb-cv-label-row">' +
				'<span class="cpb-cv-label-heading">Label</span>' +
				'<div class="cpb-cv-label-select-wrap">' +
				'<select class="cpb-cv-label">' +
				cpbCvLabelSelectOptionsHtml( lab ) +
				'</select>' +
				'</div>' +
				'</div>' +
				'<div class="cpb-cv-label-add-panel">' +
				'<input type="text" class="cpb-cv-label-new-input" maxlength="120" placeholder="New label name" autocomplete="off" />' +
				'<button type="button" class="cpb-cv-label-add-btn">Add</button>' +
				'</div>' +
				'</div>' +
				'</div>'
		);
		if ( thumbUrl && idv ) {
			cpbCvSetRowImage( $row, idv, thumbUrl );
		}
		return $row;
	}

	function cpbCvVariationsHeading() {
		return ( window.cpbpwc && window.cpbpwc.cvI18n && window.cpbpwc.cvI18n.mappedVariation )
			? window.cpbpwc.cvI18n.mappedVariation : 'Mapped Variation';
	}

	function cpbCvCheckAllLabel() {
		return ( window.cpbpwc && window.cpbpwc.cvI18n && window.cpbpwc.cvI18n.checkAll )
			? window.cpbpwc.cvI18n.checkAll : 'Check all';
	}

	function cpbCvSearchPlaceholder() {
		return ( window.cpbpwc && window.cpbpwc.cvI18n && window.cpbpwc.cvI18n.searchVariations )
			? window.cpbpwc.cvI18n.searchVariations : 'Search…';
	}

	function cpbCvSyncCheckAllState( $row ) {
		var $boxes = $row.find( '.cpb-cv-variations-list .cpb-cv-variation-checkbox' ).filter( ':visible' );
		var $visibleBoxes = $boxes.filter( function () { return ! $( this ).closest( '.cpb-cv-variation-option' ).hasClass( 'is-hidden' ); } );
		var total = $visibleBoxes.length;
		var checked = $visibleBoxes.filter( ':checked' ).length;
		var $checkAll = $row.find( '.cpb-cv-variations-checkall-box' );
		if ( total === 0 ) {
			$checkAll.prop( { checked: false, indeterminate: false } );
		} else if ( checked === total ) {
			$checkAll.prop( { checked: true, indeterminate: false } );
		} else if ( checked > 0 ) {
			$checkAll.prop( { checked: false, indeterminate: true } );
		} else {
			$checkAll.prop( { checked: false, indeterminate: false } );
		}
	}

	function cpbCvVariationsChecklistHtml( selectedIds ) {
		var variations = ( window.cpbpwc && window.cpbpwc.variations ) ? window.cpbpwc.variations : [];
		if ( ! variations.length ) {
			var noVar = ( window.cpbpwc && window.cpbpwc.cvI18n && window.cpbpwc.cvI18n.noVariations )
				? window.cpbpwc.cvI18n.noVariations : 'No WooCommerce variations found for this product.';
			return '<p class="cpb-cv-variations-empty">' + noVar + '</p>';
		}
		var sel = {};
		( selectedIds || [] ).forEach( function ( id ) {
			var n = parseInt( id, 10 );
			if ( ! isNaN( n ) && n > 0 ) {
				sel[ String( n ) ] = true;
			}
		} );
		var html = '';
		variations.forEach( function ( v ) {
			var vid = parseInt( v.id, 10 );
			if ( isNaN( vid ) || vid < 1 ) {
				return;
			}
			var checked = sel[ String( vid ) ] ? ' checked' : '';
			var labelText = cpbCvEscapeAttr( v.label || ( '#' + vid ) );
			html +=
				'<label class="cpb-cv-variation-option">' +
				'<input type="checkbox" class="cpb-cv-variation-checkbox" value="' + vid + '"' + checked + ' />' +
				'<span class="cpb-cv-variation-label" title="' + labelText + '">' + labelText + '</span>' +
				'</label>';
		} );
		return html;
	}

	function cpbCvI18n( key, fallback ) {
		if (
			typeof cpbpwc !== 'undefined' &&
			cpbpwc.cvI18n &&
			cpbpwc.cvI18n[ key ]
		) {
			return cpbpwc.cvI18n[ key ];
		}

		return fallback;
	}

	function cpbCvClearRowErrors() {
		$( '#cpb_canvas_views_rows .cpb-cv-row' ).removeClass(
			'is-validation-error'
		);
	}

	function cpbCvHideWarning() {
		$( '#cpb_canvas_views_warning' )
			.removeClass( 'is-visible' )
			.find( '.cpb-cv-modal-warning__text' )
			.text( '' );
		cpbCvClearRowErrors();
	}

	function cpbCvShowWarning( message, $highlightRow ) {
		var $warning = $( '#cpb_canvas_views_warning' );
		if ( ! $warning.length ) {
			window.alert( message );
			return;
		}

		cpbCvClearRowErrors();
		if ( $highlightRow && $highlightRow.length ) {
			$highlightRow.addClass( 'is-validation-error' );
			var rowEl = $highlightRow.get( 0 );
			if ( rowEl && rowEl.scrollIntoView ) {
				window.setTimeout( function () {
					rowEl.scrollIntoView( {
						behavior: 'smooth',
						block: 'nearest',
					} );
				}, 80 );
			}
		}

		$warning
			.find( '.cpb-cv-modal-warning__text' )
			.text( message );
		$warning.addClass( 'is-visible' );

		var warningEl = $warning.get( 0 );
		if ( warningEl && warningEl.scrollIntoView ) {
			warningEl.scrollIntoView( {
				behavior: 'smooth',
				block: 'nearest',
			} );
		}
	}

	function cpbCvCloseModal() {
		cpbCvHideWarning();
		$canvasViewsModal.fadeOut( 150 );
		$( 'body' ).css( 'overflow', 'auto' );
		cpbCvTargetCard = null;
		cpbCvPlaceholder = null;
	}

	function openCanvasViewsModal( $card, $placeholder ) {
		if ( cpbIsFree ) {
			cpbPromptProUpgrade();
			return;
		}

		cpbCvResetSessionLabels();
		cpbCvTargetCard = $card && $card.length ? $card : null;
		cpbCvPlaceholder =
			$placeholder && $placeholder.length ? $placeholder : null;

		var $rows = $( '#cpb_canvas_views_rows' );
		var $addSlot = $( '#cpb_cv_add_view_slot' );
		$rows.find( '.cpb-cv-row' ).remove();

		var insertBeforeAdd = function ( $node ) {
			if ( $addSlot.length ) {
				$addSlot.before( $node );
			} else {
				$rows.append( $node );
			}
		};

		if ( cpbCvTargetCard ) {
			var raw = cpbCvTargetCard.find( '.cpb-canvas-views-json' ).val();
			var views = [];
			try {
				views = raw ? JSON.parse( raw ) : [];
			} catch ( err ) {
				views = [];
			}
			if ( ! views.length ) {
				insertBeforeAdd( cpbCvCreateRow( { label: '' } ) );
			} else {
				cpbCvSyncLabelsFromViews( views );

				views.forEach( function ( v ) {
					var id = parseInt( v.id, 10 );
					var lab = v.label || '';
					var $r = cpbCvCreateRow( {
						label: lab,
						id: id,
						price: v.price,
						variations: v.variations,
					} );
					insertBeforeAdd( $r );
					if ( id ) {
						( function ( $row, attId ) {
							cpbCvSetLoading( $row, true );

							var att = wp.media.attachment( attId );

							var done = function () {
								var u =
									att.get( 'sizes' ) &&
									att.get( 'sizes' ).thumbnail
										? att.get( 'sizes' ).thumbnail.url
										: att.get( 'url' );
								if ( u ) {
									cpbCvSetRowImage( $row, attId, u );
								} else {
									cpbCvSetLoading( $row, false );
								}
							};

							var fail = function () {
								cpbCvSetLoading( $row, false );
							};

							var req = att.fetch();
							if ( req && typeof req.done === 'function' ) {
								req.done( done ).fail( fail );
							} else if (
								req &&
								typeof req.then === 'function'
							) {
								req.then( done ).catch( fail );
							} else {
								done();
							}
						} )( $r, id );
					}
				} );
			}
		} else {
		insertBeforeAdd( cpbCvCreateRow( { label: '' } ) );
	}
	$( 'body' ).css( 'overflow', 'hidden' );
		cpbCvHideWarning();
		$canvasViewsModal.fadeIn( 150 );

		// Sync "Check all" indeterminate state for any pre-selected variations.
		$( '#cpb_canvas_views_rows .cpb-cv-row' ).each( function () {
			cpbCvSyncCheckAllState( $( this ) );
		} );
	}

	function cpbCvCollectViewsFromModal() {
		var out = [];

		$( '#cpb_canvas_views_rows .cpb-cv-row' ).each( function () {
			var $r = $( this );
			var id = parseInt( $r.find( '.cpb-cv-attachment-id' ).val(), 10 );
			if ( ! id ) {
				return;
			}

			var lab = ( $r.find( '.cpb-cv-label' ).val() || '' ).trim();
			if ( ! lab || lab === '__add__' ) {
				return;
			}

			// Empty = unset → frontend falls back to canvas SET VARIATION default.
			var rawPrice = ( $r.find( '.cpb-cv-price' ).val() || '' ).trim();
			var row = { label: lab, id: id };
			if ( rawPrice !== '' ) {
				var priceVal = parseInt( rawPrice, 10 );
				if ( ! isNaN( priceVal ) && priceVal >= 0 ) {
					row.price = priceVal;
				}
			}

			// Collect mapped WooCommerce variation IDs from the multi-select checkboxes.
			var variationIds = [];
			$r.find( '.cpb-cv-variation-checkbox' ).each( function () {
				if ( ! this.checked ) {
					return;
				}
				var vid = parseInt( this.value, 10 );
				if ( ! isNaN( vid ) && vid > 0 && variationIds.indexOf( vid ) === -1 ) {
					variationIds.push( vid );
				}
			} );
			row.variations = variationIds;

			out.push( row );
		} );

		return out;
	}

	function cpbCvBuildCard( views, thumbUrl, restrictionsById ) {
		restrictionsById = restrictionsById || {};

		var primaryId = views[ 0 ].id;
		var $card = $(
			'<div class="cpb-image-item-with-price cpb-canvas-bg-item" data-name="images">'
		);
		$card.addClass( 'image-' + primaryId ).attr( 'data-id', primaryId );

		var $hiddenViews = $(
			'<input type="hidden" name="cpbpwc_canvas_views[]" class="cpb-canvas-views-json" />'
		);
		$hiddenViews.val( JSON.stringify( views ) );
		$card.append( $hiddenViews );

		var $slot = $(
			'<div class="cpb-canvas-slot cpb-canvas-slot-single"><div class="cpb-image-item"></div></div>'
		);
		var $item = $slot.find( '.cpb-image-item' );
		$item.append(
			$( '<img />' ).attr( { src: thumbUrl || '', alt: '' } ),
			$(
				'<input type="hidden" name="cpbpwc_uploaded_product_images[]" />'
			).val( primaryId )
		);

		views.forEach( function ( v ) {
			var rid = parseInt( v.id, 10 );
			if ( ! rid ) {
				return;
			}

			var val = restrictionsById[ String( rid ) ];
			if ( val === undefined || val === null ) {
				val = '';
			}
			$item.append(
				$( '<input type="hidden" class="cpb-logo-restrict-input" />' )
					.attr(
						'name',
						'cpbpwc_canvas_logo_restrictions[' + rid + ']'
					)
					.val( String( val ) )
			);
		} );

		$item.append(
			$(
				'<span class="cpb-edit-img edit" data-name="images" title="Set design area">✎</span>'
			).attr( 'data-id', primaryId ),
			$(
				'<span class="cpb-remove-img remove" data-name="images">&times;</span>'
			).attr( 'data-id', primaryId )
		);

		$card.append( $slot );

		$card.append(
			$(
				'<button type="button" class="button-link cpb-open-design-area" title="Drag and resize the box over the area where customers may design">Design area' +
					( cpbIsFree ? ' <span class="cpb-pro-badge" title="View Pro pricing">PRO</span>' : '' ) +
					'</button>'
			)
		);

		if ( ! cpbIsFree ) {
			$card.append(
				$(
					'<button type="button" class="button-link cpb-open-canvas-views-modal">Manage views</button>'
				),
				$(
					'<span class="cpb-asset-price-wrap">' +
						'<span class="cpb-variation-heading">Set Price</span>' +
						'<input type="number" class="cpbpwc-variation-price cpb-asset-price-field" placeholder="Price (0)" min="0" step="1" data-type="images" />' +
						'</span>'
				)
			);
			$card.find( '.cpbpwc-variation-price' ).attr( 'data-id', primaryId );
		}

		return $card;
	}

	function cpbApplyProductAssetsFreeTierUi() {
		if ( ! cpbIsFree ) {
			return;
		}

		var $canvasList = $( '#cpb-canvas-list' );
		if ( $canvasList.length ) {
			$canvasList.addClass( 'cpb-canvas-free-tier' );
			$canvasList.find( '.cpb-canvas-bg-item' ).each( function () {
				$( this )
					.find( '.cpb-open-canvas-views-modal, .cpb-asset-price-wrap' )
					.remove();
			} );
			$canvasList
				.find( '.cpbpwc-upload-images[data-name="images"]' )
				.show();
		}

		$( '#cpb-builders-list .cpb-asset-price-wrap' ).hide();
	}

	function cpbFreeUploadSingleCanvas( $placeholder ) {
		var frame = wp.media( {
			title: 'Select Canvas Image',
			button: {
				text: 'Use Image',
			},
			multiple: false,
		} );

		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			var thumb =
				att.sizes && att.sizes.thumbnail
					? att.sizes.thumbnail.url
					: att.url;
			var views = [ { label: '', id: att.id } ];
			var $newCard = cpbCvBuildCard( views, thumb, {} );
			$placeholder.before( $newCard );
			cpbApplyProductAssetsFreeTierUi();
			frame.close();
		} );

		frame.open();
	}

	$( document ).on( 'change', '.cpb-cv-label', function () {
		var $sel = $( this );
		var $r = $sel.closest( '.cpb-cv-row' );
		var v = $sel.val();
		if ( v === '__add__' ) {
			$sel.html( cpbCvLabelSelectOptionsHtml( '' ) );
			$r.find( '.cpb-cv-label-add-panel' ).addClass( 'is-visible' );
			$r.find( '.cpb-cv-label-new-input' ).val( '' ).trigger( 'focus' );
		} else {
			$r.find( '.cpb-cv-label-add-panel' ).removeClass( 'is-visible' );
		}
	} );

	// Mapped Variation: "Check all" toggle — affects only currently visible (non-search-filtered) items.
	$( document ).on( 'change', '.cpb-cv-variations-checkall-box', function () {
		var $row = $( this ).closest( '.cpb-cv-row' );
		var checked = $( this ).prop( 'checked' );
		$row.find( '.cpb-cv-variations-list .cpb-cv-variation-option' ).each( function () {
			if ( $( this ).hasClass( 'is-hidden' ) ) { return; }
			$( this ).find( '.cpb-cv-variation-checkbox' ).prop( 'checked', checked );
		} );
		cpbCvSyncCheckAllState( $row );
	} );

	// Mapped Variation: individual checkbox change — update "Check all" indeterminate state.
	$( document ).on( 'change', '.cpb-cv-variation-checkbox', function () {
		var $row = $( this ).closest( '.cpb-cv-row' );
		cpbCvSyncCheckAllState( $row );
	} );

	// Mapped Variation: search filter — hide non-matching items, update "Check all" state.
	$( document ).on( 'input', '.cpb-cv-variations-search', function () {
		var $row = $( this ).closest( '.cpb-cv-row' );
		var q = $( this ).val().toLowerCase().trim();
		$row.find( '.cpb-cv-variations-list .cpb-cv-variation-option' ).each( function () {
			var $opt = $( this );
			var label = ( $opt.find( '.cpb-cv-variation-label' ).text() || '' ).toLowerCase();
			if ( q === '' || label.indexOf( q ) !== -1 ) {
				$opt.removeClass( 'is-hidden' ).show();
			} else {
				$opt.addClass( 'is-hidden' ).hide();
			}
		} );
		cpbCvSyncCheckAllState( $row );
	} );

	$( document ).on( 'click', '.cpb-cv-label-add-btn', function ( e ) {
		e.preventDefault();

		var $r = $( this ).closest( '.cpb-cv-row' );
		var name = $r.find( '.cpb-cv-label-new-input' ).val().trim();
		if ( ! name ) {
			cpbCvShowWarning(
				cpbCvI18n(
					'warningEnterLabel',
					'Please enter a label name.'
				),
				$r
			);
			return;
		}
		if ( name === '__add__' ) {
			cpbCvShowWarning(
				cpbCvI18n(
					'warningLabelNotAllowed',
					'This label name is not allowed.'
				),
				$r
			);
			return;
		}
		cpbCvEnsureLabelInList( name );
		cpbCvRefreshAllRowLabels( $r, name );
		$r.find( '.cpb-cv-label-add-panel' ).removeClass( 'is-visible' );
		$r.find( '.cpb-cv-label-new-input' ).val( '' );
		cpbCvHideWarning();
	} );

	$( document ).on( 'keydown', '.cpb-cv-label-new-input', function ( e ) {
		if ( e.which === 13 ) {
			e.preventDefault();
			$( this )
				.closest( '.cpb-cv-row' )
				.find( '.cpb-cv-label-add-btn' )
				.trigger( 'click' );
		}
	} );

	$( document ).on( 'click', '.cpb-cv-remove-row', function ( e ) {
		e.preventDefault();
		e.stopPropagation();

		var $rows = $( '#cpb_canvas_views_rows .cpb-cv-row' );
		if ( $rows.length <= 1 ) {
			return;
		}
		$( this ).closest( '.cpb-cv-row' ).remove();
	} );

	$( document ).on( 'click', '.cpb-cv-pick', function ( e ) {
		e.preventDefault();

		var $row = $( this ).closest( '.cpb-cv-row' );
		var frame = wp.media( {
			title: 'Select canvas image',
			button: { text: 'Use this image' },
			multiple: false,
		} );

		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			var thumb =
				att.sizes && att.sizes.thumbnail
					? att.sizes.thumbnail.url
					: att.url;
			cpbCvSetRowImage( $row, att.id, thumb || att.url || '' );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.cpb-canvas-views-add-row', function ( e ) {
		e.preventDefault();

		if ( cpbIsFree ) {
			cpbPromptProUpgrade();
			return;
		}

		var $slot = $( '#cpb_cv_add_view_slot' );
		var $newRow = cpbCvCreateRow( { label: '' } );
		if ( $slot.length ) {
			$slot.before( $newRow );
		} else {
			$( '#cpb_canvas_views_rows' ).append( $newRow );
		}
		cpbCvSyncCheckAllState( $newRow );
	} );

	$( document ).on(
		'click',
		'.cpb-canvas-views-close, .cpb-canvas-views-cancel',
		function ( e ) {
			e.preventDefault();
			cpbCvCloseModal();
		}
	);

	$canvasViewsModal.on( 'click', function ( e ) {
		if ( $( e.target ).is( $canvasViewsModal ) ) {
			cpbCvCloseModal();
		}
	} );

	$( document ).on( 'change', '.cpb-cv-label', function () {
		cpbCvHideWarning();
	} );

	$( document ).on( 'click', '.cpb-canvas-views-apply', function ( e ) {
		e.preventDefault();

		var missingLabel = false;
		var $missingRow = null;

		$( '#cpb_canvas_views_rows .cpb-cv-row' ).each( function () {
			var id = parseInt(
				$( this ).find( '.cpb-cv-attachment-id' ).val(),
				10
			);
			if ( ! id ) {
				return;
			}

			var lab = ( $( this ).find( '.cpb-cv-label' ).val() || '' ).trim();
			if ( ! lab || lab === '__add__' ) {
				missingLabel = true;
				if ( ! $missingRow ) {
					$missingRow = $( this );
				}
				return false;
			}
		} );

		if ( missingLabel ) {
			cpbCvShowWarning(
				cpbCvI18n(
					'warningMissingLabel',
					'Please select or add a label for each view that has an image.'
				),
				$missingRow
			);

			return;
		}

		var views = cpbCvCollectViewsFromModal();
		if ( ! views.length ) {
			cpbCvShowWarning(
				cpbCvI18n(
					'warningNoViews',
					'Add at least one view with an image.'
				)
			);
			return;
		}

		views.forEach( function ( v ) {
			cpbCvEnsureLabelInList( v.label );
		} );

		var primaryId = views[ 0 ].id;
		if (
			$( '.cpb-canvas-bg-item.image-' + primaryId ).length &&
			( ! cpbCvTargetCard ||
				! cpbCvTargetCard.hasClass( 'image-' + primaryId ) )
		) {
			cpbCvShowWarning(
				cpbCvI18n(
					'warningDuplicateImage',
					'This image is already used as another canvas. Choose a different image.'
				)
			);

			return;
		}

		var priceVal = '';
		var restrictionsById = {};
		if ( cpbCvTargetCard && cpbCvTargetCard.length ) {
			priceVal = cpbCvTargetCard.find( '.cpbpwc-variation-price' ).val();

			cpbCvTargetCard
				.find( 'input.cpb-logo-restrict-input' )
				.each( function () {
					var $h = $( this );
					var name = $h.attr( 'name' ) || '';
					var m = name.match( /\[(\d+)\]/ );
					if ( m ) {
						restrictionsById[ m[ 1 ] ] = $h.val() || '';
					}
				} );
		}

		var att = wp.media.attachment( primaryId );

		att.fetch().then( function () {
			var thumbUrl =
				att.get( 'sizes' ) && att.get( 'sizes' ).thumbnail
					? att.get( 'sizes' ).thumbnail.url
					: att.get( 'url' );
			var $newCard = cpbCvBuildCard(
				views,
				thumbUrl || '',
				restrictionsById
			);
			if (
				priceVal !== undefined &&
				priceVal !== null &&
				priceVal !== ''
			) {
				$newCard.find( '.cpbpwc-variation-price' ).val( priceVal );
			} else if (
				views.length &&
				typeof views[ 0 ].price !== 'undefined'
			) {
				$newCard
					.find( '.cpbpwc-variation-price' )
					.val( views[ 0 ].price );
			}
			if ( cpbCvTargetCard && cpbCvTargetCard.length ) {
				cpbCvTargetCard.replaceWith( $newCard );
			} else if ( cpbCvPlaceholder && cpbCvPlaceholder.length ) {
				cpbCvPlaceholder.before( $newCard );
			}
			toggleAssetPriceFields();
			cpbCvCloseModal();
		} );
	} );

	$( document ).on( 'click', '.cpb-open-canvas-views-modal', function ( e ) {
		e.preventDefault();

		if ( cpbIsFree ) {
			cpbPromptProUpgrade();
			return;
		}

		var $card = $( this ).closest( '.cpb-canvas-bg-item' );
		openCanvasViewsModal( $card, null );
	} );

	function clamp( v, min, max ) {
		return Math.max( min, Math.min( max, v ) );
	}

	function getRestrictLayer() {
		return $restrictPreview.closest( '.cpb-restrict-image-layer' );
	}

	function ensureRestrictBoxInLayer() {
		var $layer = getRestrictLayer();
		if ( $layer.length && ! $restrictBox.parent().is( $layer ) ) {
			$layer.append( $restrictBox );
		}
		// Keep overlay out of document flow (jQuery UI can leave position:relative).
		$restrictBox.css( 'position', 'absolute' );
	}

	function getStageMetrics() {
		ensureRestrictBoxInLayer();

		var imgEl = $restrictPreview[ 0 ];
		var imgW = 0;
		var imgH = 0;

		if ( imgEl ) {
			var imgRect = imgEl.getBoundingClientRect();
			imgW = imgRect.width || imgEl.offsetWidth || 0;
			imgH = imgRect.height || imgEl.offsetHeight || 0;
		}

		if ( imgW < 1 ) {
			imgW = $restrictPreview.outerWidth() || 0;
		}
		if ( imgH < 1 ) {
			imgH = $restrictPreview.outerHeight() || 0;
		}

		var $layer = getRestrictLayer();
		if ( $layer.length && imgW > 0 && imgH > 0 ) {
			$layer.css( {
				position: 'relative',
				width: imgW,
				height: imgH,
				maxWidth: '100%',
			} );
		}

		return {
			layer: $layer,
			imgW: imgW,
			imgH: imgH,
			imgLeft: 0,
			imgTop: 0,
		};
	}

	function constrainBoxToImageBounds() {
		var m = getStageMetrics();
		if ( m.imgW < 1 || m.imgH < 1 ) {
			return;
		}

		var left = parseFloat( $restrictBox.css( 'left' ) ) || 0;
		var top = parseFloat( $restrictBox.css( 'top' ) ) || 0;
		var width = $restrictBox.outerWidth() || 1;
		var height = $restrictBox.outerHeight() || 1;

		width = Math.min( Math.max( width, 1 ), m.imgW );
		height = Math.min( Math.max( height, 1 ), m.imgH );

		left = clamp( left, m.imgLeft, m.imgLeft + m.imgW - width );
		top = clamp( top, m.imgTop, m.imgTop + m.imgH - height );

		$restrictBox.css( {
			position: 'absolute',
			left: left,
			top: top,
			width: width,
			height: height,
		} );
	}

	function setBoxFromPercents( rect ) {
		rect = rect || { x: 0, y: 0, w: 100, h: 100 };

		ensureRestrictBoxInLayer();

		var m = getStageMetrics();
		if ( m.imgW < 1 || m.imgH < 1 ) {
			return false;
		}

		var left = m.imgLeft + m.imgW * ( rect.x / 100 );
		var top = m.imgTop + m.imgH * ( rect.y / 100 );
		var width = m.imgW * ( rect.w / 100 );
		var height = m.imgH * ( rect.h / 100 );

		$restrictBox
			.css( {
				position: 'absolute',
				display: 'block',
				visibility: 'visible',
				opacity: 1,
				left: left,
				top: top,
				width: width,
				height: height,
				margin: 0,
			} )
			.show();

		constrainBoxToImageBounds();

		var saved = readBoxToPercents();
		$restrictX.val( saved.x );
		$restrictY.val( saved.y );
		$restrictW.val( saved.w );
		$restrictH.val( saved.h );

		return $restrictBox.is( ':visible' ) && $restrictBox.outerWidth() > 1;
	}

	function readBoxToPercents() {
		var m = getStageMetrics();
		if ( m.imgW < 1 || m.imgH < 1 ) {
			return { x: 0, y: 0, w: 100, h: 100 };
		}

		var left = parseFloat( $restrictBox.css( 'left' ) );
		var top = parseFloat( $restrictBox.css( 'top' ) );
		if ( isNaN( left ) || isNaN( top ) ) {
			var pos = $restrictBox.position();
			left = pos.left;
			top = pos.top;
		}

		var x = clamp( ( ( left - m.imgLeft ) / m.imgW ) * 100, 0, 100 );
		var y = clamp( ( ( top - m.imgTop ) / m.imgH ) * 100, 0, 100 );
		var w = clamp( ( $restrictBox.outerWidth() / m.imgW ) * 100, 1, 100 );
		var h = clamp( ( $restrictBox.outerHeight() / m.imgH ) * 100, 1, 100 );

		if ( x + w > 100 ) {
			w = 100 - x;
		}
		if ( y + h > 100 ) {
			h = 100 - y;
		}

		return {
			x: +x.toFixed( 2 ),
			y: +y.toFixed( 2 ),
			w: +w.toFixed( 2 ),
			h: +h.toFixed( 2 ),
		};
	}

	function syncRestrictFieldsFromBox() {
		var rect = readBoxToPercents();
		$restrictX.val( rect.x );
		$restrictY.val( rect.y );
		$restrictW.val( rect.w );
		$restrictH.val( rect.h );
	}

	function destroyRestrictInteractions() {
		if ( typeof $restrictBox.draggable === 'function' ) {
			try {
				$restrictBox.draggable( 'destroy' );
			} catch ( err ) {}
		}
		if ( typeof $restrictBox.resizable === 'function' ) {
			try {
				$restrictBox.resizable( 'destroy' );
			} catch ( err ) {}
		}
		$restrictBox.css( 'position', 'absolute' );
	}

	function initRestrictInteractions() {
		destroyRestrictInteractions();

		if (
			typeof $restrictBox.draggable !== 'function' ||
			typeof $restrictBox.resizable !== 'function' ||
			! $restrictBox.is( ':visible' )
		) {
			return;
		}

		$restrictBox
			.draggable( {
				containment: 'parent',
				scroll: false,
				drag: function () {
					constrainBoxToImageBounds();
					syncRestrictFieldsFromBox();
				},
				stop: function () {
					constrainBoxToImageBounds();
					syncRestrictFieldsFromBox();
				},
			} )
			.resizable( {
				containment: 'parent',
				handles: 'all',
				minWidth: 20,
				minHeight: 20,
				resize: function () {
					constrainBoxToImageBounds();
					syncRestrictFieldsFromBox();
				},
				stop: function () {
					constrainBoxToImageBounds();
					syncRestrictFieldsFromBox();
				},
			} );
	}

	function showRestrictBoxAfterLoad( rect, attempt ) {
		attempt = attempt || 0;
		rect = rect || { x: 0, y: 0, w: 100, h: 100 };

		if ( setBoxFromPercents( rect ) ) {
			initRestrictInteractions();
			return;
		}

		if ( attempt < 24 ) {
			window.setTimeout( function () {
				showRestrictBoxAfterLoad( rect, attempt + 1 );
			}, 50 );
		}
	}

	function cpbRestrictPersistCurrentToInput() {
		if (
			! restrictTargetInput ||
			! restrictTargetInput.length ||
			! restrictTargetImgId
		) {
			return;
		}
		if ( $restrictModal.hasClass( 'is-hidden' ) ) {
			return;
		}
		try {
			if (
				$restrictBox.is( ':visible' ) &&
				$restrictPreview.attr( 'src' )
			) {
				restrictTargetInput.val(
					JSON.stringify( readBoxToPercents() )
				);
			}
		} catch ( err ) {}
	}

	function setRestrictThumbActive( imgId ) {
		var $wrap = $( '#cpb_restrict_view_thumbs' );
		$wrap
			.find( '.cpb-restrict-view-thumb' )
			.removeClass( 'is-active' )
			.attr( 'aria-pressed', 'false' );

		$wrap
			.find( '.cpb-restrict-view-thumb[data-img-id="' + imgId + '"]' )
			.addClass( 'is-active' )
			.attr( 'aria-pressed', 'true' );
	}

	function buildRestrictViewThumbs( views ) {
		var $wrap = $( '#cpb_restrict_view_thumbs' );
		$wrap.empty();
		if ( ! views || views.length < 2 ) {
			$wrap.prop( 'hidden', true );
			return;
		}
		$wrap.prop( 'hidden', false );

		views.forEach( function ( v ) {
			var id = parseInt( v.id, 10 );
			if ( ! id ) {
				return;
			}

			var lab = v.label || 'View ' + id;
			var $btn = $(
				'<button type="button" class="cpb-restrict-view-thumb" />'
			)
				.attr( 'data-img-id', id )
				.attr( 'title', lab )
				.attr( 'aria-label', lab )
				.attr( 'aria-pressed', 'false' );
			var $img = $( '<img alt="" />' );
			$btn.append(
				$img,
				$( '<span class="cpb-restrict-view-thumb-label" />' ).text(
					lab
				)
			);

			$wrap.append( $btn );

			var att = wp.media.attachment( id );

			var done = function () {
				var thumb =
					att.get( 'sizes' ) && att.get( 'sizes' ).thumbnail
						? att.get( 'sizes' ).thumbnail.url
						: att.get( 'url' );
				$img.attr( 'src', thumb || '' );
			};

			var req = att.fetch();
			if ( req && typeof req.done === 'function' ) {
				req.done( done );
			} else if ( req && typeof req.then === 'function' ) {
				req.then( done );
			} else {
				done();
			}
		} );
	}

	function applyRestrictView( imgId, $input ) {
		restrictTargetInput = $input;
		restrictTargetImgId = imgId;

		var existing = null;
		try {
			existing =
				$input && $input.val() ? JSON.parse( $input.val() ) : null;
		} catch ( err ) {
			existing = null;
		}

		setRestrictThumbActive( imgId );
		destroyRestrictInteractions();
		$restrictLoader.addClass( 'is-visible' );
		$restrictBox.hide();
		getRestrictLayer().css( { width: '', height: '' } );
		$restrictPreview.css( { opacity: 0, width: '', height: '' } );

		var attachment = wp.media.attachment( imgId );

		var fetchDone = function () {
			var url = attachment.get( 'sizes' )
				? attachment.get( 'sizes' ).large
					? attachment.get( 'sizes' ).large.url
					: attachment.get( 'url' )
				: attachment.get( 'url' );
			if ( ! url ) {
				url = attachment.get( 'url' );
			}
			$restrictPreview.attr( 'src', url || '' );
			if (
				$restrictPreview[ 0 ] &&
				$restrictPreview[ 0 ].complete &&
				$restrictPreview[ 0 ].naturalWidth
			) {
				$restrictPreview.trigger( 'load.cpbRestrict' );
			}
		};

		var req = attachment.fetch();
		if ( req && typeof req.done === 'function' ) {
			req.done( fetchDone );
		} else if ( req && typeof req.then === 'function' ) {
			req.then( fetchDone );
		} else {
			fetchDone();
		}

		$restrictPreview
			.off( 'load.cpbRestrict' )
			.on( 'load.cpbRestrict', function () {
				$restrictLoader.removeClass( 'is-visible' );
				$restrictPreview.css( 'opacity', 1 );
				window.setTimeout( function () {
					showRestrictBoxAfterLoad(
						existing || { x: 0, y: 0, w: 100, h: 100 }
					);
				}, 50 );
			} );

		$restrictPreview
			.off( 'error.cpbRestrict' )
			.on( 'error.cpbRestrict', function () {
				$restrictLoader.removeClass( 'is-visible' );
				$restrictPreview.css( 'opacity', 1 );
				$restrictBox.hide();
			} );
	}

	function openRestrictModal( imgId, $input, $contextCard ) {
		restrictContextCard =
			$contextCard && $contextCard.length ? $contextCard : null;

		var views = [];
		if (
			restrictContextCard &&
			restrictContextCard.find( '.cpb-canvas-views-json' ).length
		) {
			try {
				var raw = restrictContextCard
					.find( '.cpb-canvas-views-json' )
					.val();
				views = raw ? JSON.parse( raw ) : [];
			} catch ( err ) {
				views = [];
			}
		}
		buildRestrictViewThumbs( views );
		cpbwcShowFlexModal( $restrictModal, 150 );
		$( 'body' ).css( 'overflow', 'hidden' );
		applyRestrictView( imgId, $input );
	}

	function closeRestrictModal() {
		destroyRestrictInteractions();
		$restrictLoader.removeClass( 'is-visible' );
		cpbwcHideFlexModal( $restrictModal, 150 );
		$( 'body' ).css( 'overflow', 'auto' );
		$( '#cpb_restrict_view_thumbs' ).empty().prop( 'hidden', true );
		restrictTargetInput = null;
		restrictTargetImgId = null;
		restrictContextCard = null;
	}

	// Visible "Design area" link: same editor as the small pencil on the canvas thumbnail.
	$( document ).on( 'click', '.cpb-open-design-area', function ( e ) {
		e.preventDefault();
		// Restrict Area (design area) is a Pro feature.
		if ( cpbIsFree ) {
			cpbPromptProUpgrade();
			return;
		}
		$( this )
			.closest( '.cpb-image-item-with-price' )
			.find( '.cpb-edit-img' )
			.first()
			.trigger( 'click' );
	} );

	$( document ).on( 'click', '.cpb-edit-img', function ( e ) {
		e.preventDefault();
		if ( cpbIsFree ) {
			cpbPromptProUpgrade();
			return;
		}

		var imgId = parseInt( $( this ).data( 'id' ), 10 );
		if ( ! imgId ) {
			return;
		}

		var $card = $( this ).closest( '.cpb-image-item-with-price' );
		var $input = $card.find(
			'input.cpb-logo-restrict-input[name="cpbpwc_canvas_logo_restrictions[' +
				imgId +
				']"]'
		);
		if ( ! $input.length ) {
			$input = $card.find( 'input.cpb-logo-restrict-input' ).first();
		}
		if ( ! $input.length ) {
			return;
		}

		var $ctx = $card.hasClass( 'cpb-canvas-bg-item' ) ? $card : null;
		openRestrictModal( imgId, $input, $ctx );
	} );

	$( document ).on( 'click', '.cpb-restrict-view-thumb', function ( e ) {
		e.preventDefault();

		var id = parseInt( $( this ).attr( 'data-img-id' ), 10 );
		if ( ! id || ! restrictContextCard || ! restrictContextCard.length ) {
			return;
		}
		if ( id === restrictTargetImgId ) {
			return;
		}
		cpbRestrictPersistCurrentToInput();

		var $inp = restrictContextCard.find(
			'input.cpb-logo-restrict-input[name="cpbpwc_canvas_logo_restrictions[' +
				id +
				']"]'
		);
		if ( ! $inp.length ) {
			return;
		}
		applyRestrictView( id, $inp );
	} );

	$( document ).on( 'click', '.cpb-restrict-close', function ( e ) {
		e.preventDefault();
		closeRestrictModal();
	} );

	$restrictModal.on( 'click', function ( e ) {
		if ( $( e.target ).is( $restrictModal ) ) {
			closeRestrictModal();
		}
	} );

	$( document ).on( 'click', '.cpb-restrict-reset', function ( e ) {
		e.preventDefault();
		destroyRestrictInteractions();
		showRestrictBoxAfterLoad( { x: 0, y: 0, w: 100, h: 100 } );
	} );

	$( document ).on( 'click', '.cpb-restrict-save', function ( e ) {
		e.preventDefault();
		if ( ! restrictTargetInput || ! restrictTargetImgId ) {
			return;
		}
		restrictTargetInput.val( JSON.stringify( readBoxToPercents() ) );
		closeRestrictModal();
	} );

	$( document ).on(
		'change blur',
		'#cpb_restrict_x, #cpb_restrict_y, #cpb_restrict_w, #cpb_restrict_h',
		function () {
			var rect = {
				x: parseFloat( $restrictX.val() || 0 ),
				y: parseFloat( $restrictY.val() || 0 ),
				w: parseFloat( $restrictW.val() || 100 ),
				h: parseFloat( $restrictH.val() || 100 ),
			};
			rect.x = clamp( rect.x, 0, 100 );
			rect.y = clamp( rect.y, 0, 100 );
			rect.w = clamp( rect.w, 1, 100 );
			rect.h = clamp( rect.h, 1, 100 );
			if ( rect.x + rect.w > 100 ) rect.w = 100 - rect.x;
			if ( rect.y + rect.h > 100 ) rect.h = 100 - rect.y;
			destroyRestrictInteractions();
			setBoxFromPercents( rect );
			initRestrictInteractions();
		}
	);

	/**
	 * Toggle price fields
	 */
	function toggleAssetPriceFields() {
		if ( cpbIsFree ) {
			cpbApplyProductAssetsFreeTierUi();
			return;
		}
		$( '.cpb-advanced-only' ).show();
	}

	/**
	 * Show yellow notice on Step 3 when no builder modules are enabled in Toolkit.
	 */
	function cpbSyncToolkitEmptyNotice() {
		var $notice = $( '#cpb-toolkit-empty-notice' );
		if ( ! $notice.length ) {
			return;
		}
		var visibleModules = $(
			'.cpb-wizard-content[data-step="3"] .cpb-toggle-item[data-builder-feature]'
		).filter( function () {
			return $( this ).css( 'display' ) !== 'none';
		} ).length;
		if ( visibleModules === 0 ) {
			$notice.prop( 'hidden', false );
		} else {
			$notice.prop( 'hidden', true );
		}
	}

	/**
	 * Go to step.
	 */
	function goToStep( step ) {
		currentStep = step;

		$( '.cpb-wizard-step' ).removeClass( 'active completed' );
		toggleAssetPriceFields();

		$( '.cpb-wizard-step' ).each( function () {
			var stepNum = $( this ).data( 'step' );

			if ( stepNum < currentStep ) {
				$( this ).addClass( 'completed' );
			} else if ( stepNum === currentStep ) {
				$( this ).addClass( 'active' );
			}
		} );

		updateWizardProgress();

		$( '.cpb-wizard-content' ).removeClass( 'active' );

		var $targetContent = $(
			'.cpb-wizard-content[data-step="' + step + '" ]'
		);

		if ( $targetContent.length ) {
			$targetContent.addClass( 'active' );
		}

		if ( step === 3 ) {
			cpbSyncToolkitEmptyNotice();
		}

		var titles = {
			1: 'Step 1: Choose Builder Type',
			2: 'Step 2: Add Your Assets',
			3: 'Step 3: Configure Builder',
		};

		$( '#cpb-wizard-title' ).text( titles[ step ] || 'Configuration' );

		var maxSteps = 3;

		if ( step === 1 ) {
			$( '.cpb-prev-step' ).addClass( 'is-hidden' );
			$( '.cpb-next-step' ).removeClass( 'is-hidden' );
			$( '.cpb-done-btn' ).addClass( 'is-hidden' );
			$( '.cpb-wizard-footer' ).addClass(
				'cpb-wizard-footer--first-step'
			);
		} else if ( step === maxSteps ) {
			$( '.cpb-prev-step' ).removeClass( 'is-hidden' );
			$( '.cpb-next-step' ).addClass( 'is-hidden' );
			$( '.cpb-done-btn' ).removeClass( 'is-hidden' );
			$( '.cpb-wizard-footer' ).removeClass(
				'cpb-wizard-footer--first-step'
			);
		} else {
			$( '.cpb-prev-step' ).removeClass( 'is-hidden' );
			$( '.cpb-next-step' ).removeClass( 'is-hidden' );
			$( '.cpb-done-btn' ).addClass( 'is-hidden' );
			$( '.cpb-wizard-footer' ).removeClass(
				'cpb-wizard-footer--first-step'
			);
		}

		$( '.cpb-modal-body' ).scrollTop( 0 );
	}

	function updateWizardProgress() {
		var $stepsContainer = $( '.cpb-wizard-steps' );
		var $progressFill = $stepsContainer.find( '.cpb-wizard-progress-fill' );

		if ( $progressFill.length === 0 ) {
			$stepsContainer.append(
				'<div class="cpb-wizard-progress-fill"></div>'
			);

			$progressFill = $stepsContainer.find( '.cpb-wizard-progress-fill' );
		}

		var progressPercent = 0;

		if ( currentStep === 2 ) progressPercent = 50;
		else if ( currentStep === 3 ) progressPercent = 100;

		var $steps = $( '.cpb-wizard-step' );

		if ( $steps.length > 1 ) {
			var firstStepPos =
				$steps.first().position().left + $steps.first().width() / 2;
			var lastStepPos =
				$steps.last().position().left + $steps.last().width() / 2;
			var totalWidth = lastStepPos - firstStepPos;
			var fillWidth = ( totalWidth * progressPercent ) / 100;

			$progressFill.css( {
				left: firstStepPos + 'px',
				width: fillWidth + 'px',
			} );
		}
	}

	/**
	 * Next step.
	 */
	$( document ).on( 'click', '.cpb-next-step', function ( e ) {
		e.preventDefault();

		if ( currentStep < 3 ) {
			goToStep( currentStep + 1 );
		}
	} );

	/**
	 * Previous step.
	 */
	$( document ).on( 'click', '.cpb-prev-step', function ( e ) {
		e.preventDefault();

		if ( currentStep > 1 ) {
			goToStep( currentStep - 1 );
		}
	} );

	/**
	 * Collect variation images/builders from modal.
	 */
	function collectVariationData() {
		var variationImages = {};

		$( 'input[name="cpbpwc_uploaded_product_images[]"]' ).each(
			function () {
				var id = $( this ).val();
				var $card = $( this ).closest( '.cpb-image-item-with-price' );
				var val = parseInt(
					$card.find( 'input.cpbpwc-variation-price' ).val(),
					10
				);
				if ( id ) {
					variationImages[ id ] = isNaN( val ) || val < 0 ? 0 : val;
				}
			}
		);

		var variationBuilders = {};

		$( 'input[name="cpbpwc_uploaded_product_builders[]"]' ).each(
			function () {
				var id = $( this ).val();
				var $card = $( this ).closest( '.cpb-image-item-with-price' );
				var val = parseInt(
					$card.find( 'input.cpbpwc-variation-price' ).val(),
					10
				);
				if ( id ) {
					variationBuilders[ id ] = isNaN( val ) || val < 0 ? 0 : val;
				}
			}
		);

		return {
			variationImages: variationImages,
			variationBuilders: variationBuilders,
		};
	}

	/**
	 * Before product form submits, inject current variation data so it is saved with the post.
	 */
	$( '#post' ).on( 'submit', function () {
		if ( ! $( '#enable_cpbpwc_toggle' ).is( ':checked' ) ) return;

		var collected = collectVariationData();
		$( '#post' ).find( 'input[name="cpbpwc_variation_images"]' ).remove();
		$( '#post' ).find( 'input[name="cpbpwc_variation_builders"]' ).remove();
		$( '#post' ).append(
			$( '<input>', {
				type: 'hidden',
				name: 'cpbpwc_variation_images',
				value: JSON.stringify( collected.variationImages ),
			} )
		);

		$( '#post' ).append(
			$( '<input>', {
				type: 'hidden',
				name: 'cpbpwc_variation_builders',
				value: JSON.stringify( collected.variationBuilders ),
			} )
		);
	} );

	/**
	 * Done button.
	 */
	$( document ).on( 'click', '.cpb-done-btn', function ( e ) {
		e.preventDefault();

		var $btn = $( this );
		var originalText = $btn.text();

		$btn.text( 'Saving...' ).prop( 'disabled', true );

		// Helper function for checkbox
		function getCheckboxValue( selector ) {
			return $( selector ).is( ':checked' ) ? '1' : '0';
		}

		/**
		 * Feature flags are hidden inputs (not checkboxes) updated by
		 * Global / Individual / Disable visibility selects.
		 *
		 * @param {string} name Input name attribute.
		 * @return {string} '1' or '0'
		 */
		function getFeatureFlagValue( name ) {
			var $el = $( 'input[name="' + name + '"]' ).first();
			if ( ! $el.length ) {
				return '0';
			}
			if ( $el.is( ':checkbox' ) ) {
				return $el.is( ':checked' ) ? '1' : '0';
			}
			return String( $el.val() ) === '1' ? '1' : '0';
		}

		var collected = collectVariationData();
		var variationImages = collected.variationImages;
		var variationBuilders = collected.variationBuilders;

		var featureModes = {};
		$( '.cpb-feature-visibility-select' ).each( function () {
			var feature =
				$( this ).attr( 'data-feature' ) ||
				$( this ).data( 'feature' );
			if ( feature ) {
				featureModes[ feature ] = $( this ).val() || 'global';
			}
		} );

		var data = {
			action: 'cpbpwc_save_settings_ajax',
			security: $( '#cpbpwc_nonce' ).val(),
			post_id: $( '#post_ID' ).val(),

			enable_cpbpwc: getCheckboxValue( '#enable_cpbpwc_toggle' ),
			cpbpwc_builder_type:
				$( 'input[name="cpbpwc_builder_type"]:checked' ).val() || '',

			cpbpwc_feature_mode: featureModes,

			cpbpwc_add_image: getFeatureFlagValue( 'cpbpwc_add_image' ),
			cpbpwc_draw: getFeatureFlagValue( 'cpbpwc_draw' ),
			cpbpwc_add_background_image: getFeatureFlagValue(
				'cpbpwc_add_background_image'
			),
			cpbpwc_download_image: getFeatureFlagValue( 'cpbpwc_download_image' ),
			cpbpwc_print_export: getCheckboxValue(
				'input[name="cpbpwc_print_export"]'
			),
			cpbpwc_print_unit:
				$( 'select[name="cpbpwc_print_unit"]' ).val() || 'mm',
			cpbpwc_print_width:
				$( 'input[name="cpbpwc_print_width"]' ).val() || '50',
			cpbpwc_print_height:
				$( 'input[name="cpbpwc_print_height"]' ).val() || '50',
			cpbpwc_print_dpi:
				$( 'input[name="cpbpwc_print_dpi"]' ).val() || '300',
			cpbpwc_print_pdf: getCheckboxValue(
				'input[name="cpbpwc_print_pdf"]'
			),
			cpbpwc_print_without_mockup: getCheckboxValue(
				'input[name="cpbpwc_print_without_mockup"]'
			),
			cpbpwc_print_transparent: getCheckboxValue(
				'input[name="cpbpwc_print_transparent"]'
			),
			cpbpwc_reset: getFeatureFlagValue( 'cpbpwc_reset' ),
			cpbpwc_add_text: getFeatureFlagValue( 'cpbpwc_add_text' ),
			cpbpwc_text_shadow: getCheckboxValue(
				'input[name="cpbpwc_text_shadow"]'
			),
			cpbpwc_text_uppercase: getCheckboxValue(
				'input[name="cpbpwc_text_uppercase"]'
			),
			cpbpwc_text_all_colors: getCheckboxValue(
				'input[name="cpbpwc_text_all_colors"]'
			),
			cpbpwc_product_fill_color: getFeatureFlagValue(
				'cpbpwc_product_fill_color'
			),
			cpbpwc_design_layers: getFeatureFlagValue( 'cpbpwc_design_layers' ),
			cpbpwc_variations_grid: getFeatureFlagValue( 'cpbpwc_variations_grid' ),
			cpbpwc_product_fill_all_colors: getCheckboxValue(
				'input[name="cpbpwc_product_fill_all_colors"]'
			),
			cpbpwc_product_fill_default:
				$( 'input[name="cpbpwc_product_fill_default"]' ).val() ||
				'#f5d0a9',
			cpbpwc_clipart_image_limit_enabled: getCheckboxValue(
				'input[name="cpbpwc_clipart_image_limit_enabled"]'
			),
			cpbpwc_clipart_image_limit:
				$( 'input[name="cpbpwc_clipart_image_limit"]' ).val() || '1',
			cpbpwc_text_character_limit_enabled: getCheckboxValue(
				'input[name="cpbpwc_text_character_limit_enabled"]'
			),
			cpbpwc_text_character_limit:
				$( 'input[name="cpbpwc_text_character_limit"]' ).val() || '1',
			cpbpwc_ai_generation_limit_enabled: getCheckboxValue(
				'input[name="cpbpwc_ai_generation_limit_enabled"]'
			),
			cpbpwc_ai_generation_limit:
				$( 'input[name="cpbpwc_ai_generation_limit"]' ).val() || '1',
			cpbpwc_text_colors: [],
			cpbpwc_product_fill_colors: [],
			cpbpwc_preview: getFeatureFlagValue( 'cpbpwc_preview' ),
			cpbpwc_ai_creative: getFeatureFlagValue( 'cpbpwc_ai_creative' ),
			// Missing from Done before: Individual mode always saved these two as off.
			cpbpwc_ai_design_composer: getFeatureFlagValue( 'cpbpwc_ai_design_composer' ),
			cpbpwc_virtual_try_on: getFeatureFlagValue( 'cpbpwc_virtual_try_on' ),

			cpbpwc_label_merge:
				$( 'input[name="cpbpwc_label_merge"]' ).val() || '',
			cpbpwc_label_draw:
				$( 'input[name="cpbpwc_label_draw"]' ).val() || '',
			cpbpwc_label_add_background:
				$( 'input[name="cpbpwc_label_add_background"]' ).val() || '',
			cpbpwc_label_download:
				$( 'input[name="cpbpwc_label_download"]' ).val() || '',
			cpbpwc_label_reset:
				$( 'input[name="cpbpwc_label_reset"]' ).val() || '',
			cpbpwc_label_add_text:
				$( 'input[name="cpbpwc_label_add_text"]' ).val() || '',
			cpbpwc_label_preview:
				$( 'input[name="cpbpwc_label_preview"]' ).val() || '',
			cpbpwc_label_ai_creative:
				$( 'input[name="cpbpwc_label_ai_creative"]' ).val() || '',
			// The server saves these labels too; without them Done blanked them out.
			cpbpwc_label_ai_design_composer:
				$( 'input[name="cpbpwc_label_ai_design_composer"]' ).val() || '',
			cpbpwc_label_virtual_try_on:
				$( 'input[name="cpbpwc_label_virtual_try_on"]' ).val() || '',

			cpbpwc_ai_clipart_price:
				$( 'input[name="cpbpwc_ai_clipart_price"]' ).val() || '',
			cpbpwc_user_upload_bg_price_enabled: getCheckboxValue(
				'input[name="cpbpwc_user_upload_bg_price_enabled"]'
			),
			cpbpwc_remove_background: getCheckboxValue(
				'input[name="cpbpwc_remove_background"]'
			),
			cpbpwc_remove_background_clipart: getCheckboxValue(
				'input[name="cpbpwc_remove_background_clipart"]'
			),
			cpbpwc_user_upload_clipart_price_enabled: getCheckboxValue(
				'input[name="cpbpwc_user_upload_clipart_price_enabled"]'
			),
			cpbpwc_user_upload_bg_price: cpbpwcGetPriceFieldValue(
				'input[name="cpbpwc_user_upload_bg_price"]'
			),
			cpbpwc_user_upload_clipart_price: cpbpwcGetPriceFieldValue(
				'input[name="cpbpwc_user_upload_clipart_price"]'
			),

			cpbpwc_uploaded_product_images: [],
			cpbpwc_canvas_views: [],
			cpbpwc_uploaded_product_builders: [],

			variation_images: JSON.stringify( variationImages ),
			variation_builders: JSON.stringify( variationBuilders ),
			cpbpwc_canvas_logo_restrictions: {},
		};

		// Collect uploaded images
		$( 'input[name="cpbpwc_uploaded_product_images[]"]' ).each(
			function () {
				data.cpbpwc_uploaded_product_images.push( $( this ).val() );
			}
		);

		$( 'input[name="cpbpwc_canvas_views[]"]' ).each( function () {
			var raw = $( this ).val() || '[]';
			try {
				data.cpbpwc_canvas_views.push( JSON.stringify( JSON.parse( raw ) ) );
			} catch ( err ) {
				data.cpbpwc_canvas_views.push( raw );
			}
		} );

		$( 'input[name="cpbpwc_text_colors[]"]' ).each( function () {
			var color = $( this ).val();
			if ( color ) {
				data.cpbpwc_text_colors.push( color );
			}
		} );

		$( 'input[name="cpbpwc_product_fill_colors[]"]' ).each( function () {
			var color = $( this ).val();
			if ( color ) {
				data.cpbpwc_product_fill_colors.push( color );
			}
		} );

		// Collect uploaded builders
		$( 'input[name="cpbpwc_uploaded_product_builders[]"]' ).each(
			function () {
				data.cpbpwc_uploaded_product_builders.push( $( this ).val() );
			}
		);

		// Collect logo restrictions
		$( '.cpb-logo-restrict-input' ).each( function () {
			var name = $( this ).attr( 'name' );
			var match = name.match( /\[(\d+)\]/ );
			if ( match && match[ 1 ] ) {
				data.cpbpwc_canvas_logo_restrictions[ match[ 1 ] ] =
					$( this ).val();
			}
		} );

		$.post( ajaxurl, data )
			.done( function ( response ) {
				if ( response.success ) {
					$btn.text( 'Saved!' ).css( 'background', '#10B981' );

					setTimeout( function () {
						if ( typeof modal !== 'undefined' ) {
							cpbwcHideFlexModal( modal, 200 );
						}

						$btn.text( originalText )
							.prop( 'disabled', false )
							.css( 'background', '' );

						if ( typeof goToStep === 'function' ) {
							goToStep( 1 );
						}
					}, 800 );
				} else {
					alert(
						( response.data && response.data.message ) ||
							'Error saving settings'
					);

					$btn.text( originalText ).prop( 'disabled', false );
				}
			} )
			.fail( function () {
				alert( 'Server error. Please try again.' );
				$btn.text( originalText ).prop( 'disabled', false );
			} );
	} );

	/**
	 * Builder option.
	 */
	$( document ).on( 'click', '.cpb-builder-option', function ( e ) {
		e.preventDefault();
		// Free plan: the Advanced Builder card is Pro-only.
		if ( $( this ).hasClass( 'is-pro-locked' ) ) {
			cpbPromptProUpgrade();
			return;
		}
		$( '.cpb-builder-option' ).removeClass( 'selected' );
		$( this ).addClass( 'selected' );
		$( this ).find( 'input[type="radio"]' ).prop( 'checked', true );
		toggleAssetPriceFields();
		updateWizardProgress();
	} );

	/**
	 * Remove image.
	 */
	$( document ).on( 'click', '.cpb-remove-img', function ( e ) {
		e.preventDefault();

		var $wrapper = $( this ).closest( '.cpb-image-item-with-price' );
		var $item = $wrapper.length
			? $wrapper
			: $( this ).closest( '.cpb-image-item' );

		$item.css( {
			transform: 'scale( 0.8 )',
			opacity: '0',
		} );

		setTimeout( function () {
			$item.remove();
			cpbApplyProductAssetsFreeTierUi();
		}, 300 );
	} );

	$( document ).on( 'change blur', '.cpb-cv-price', function () {
		var $input = $( this );
		var raw = ( $input.val() || '' ).trim();
		// Leave empty so the canvas SET VARIATION default is used on the storefront.
		if ( raw === '' ) {
			$input.val( '' );
			return;
		}
		var val = parseInt( raw, 10 );
		if ( isNaN( val ) || val < 0 ) {
			$input.val( '' );
		} else {
			$input.val( val );
		}
	} );

	/**
	 * Restrict Set Price fields to positive numbers only.
	 */
	$( document ).on( 'change blur', '.cpbpwc-variation-price', function () {
		var $input = $( this );
		var val = parseInt( $input.val(), 10 );
		if ( isNaN( val ) || val < 0 ) {
			$input.val( 0 );
		}
	} );

	/**
	 * Upload images (canvas backgrounds use multi-view modal; builders use media library).
	 */
	$( document ).on( 'click', '.cpbpwc-upload-images', function ( e ) {
		e.preventDefault();

		var $placeholder = $( this );
		var category = $placeholder.data( 'name' );

		if ( category === 'images' ) {
			if ( cpbIsFree ) {
				cpbFreeUploadSingleCanvas( $placeholder );
				return;
			}
			openCanvasViewsModal( null, $placeholder );
			return;
		}

		var frame = wp.media( {
			title: 'Select or Upload Product Assets',
			button: {
				text: 'Add to Designer',
			},
			multiple: true,
		} );

		frame.on( 'select', function () {
			var attachments = frame.state().get( 'selection' ).toJSON();

			attachments.forEach( function ( attachment ) {
				if (
					$( '.cpb-image-item-with-price.image-' + attachment.id )
						.length > 0 ||
					$( '.cpb-image-item.image-' + attachment.id ).length > 0
				)
					return;

				var thumbUrl = attachment.sizes.thumbnail
					? attachment.sizes.thumbnail.url
					: attachment.url;
				var editBtn = '';
				var restrictionInput = '';

				var html = `
                    <div class='cpb-image-item-with-price image-${ attachment.id }' data-id='${ attachment.id }' data-name='${ category }'>
                        <div class='cpb-image-item'>
                            <img src='${ thumbUrl }' />
                            <input type='hidden' name='cpbpwc_uploaded_product_${ category }[]' value='${ attachment.id }'>
                            ${ restrictionInput }
                            ${ editBtn }
                            <span class='cpb-remove-img remove' data-id='${ attachment.id }' data-name='${ category }'>&times;</span>
                        </div>
                        <span class='cpb-asset-price-wrap'>
                            <span class='cpb-variation-heading'>Set Price</span>
                            <input type='number' class='cpbpwc-variation-price cpb-asset-price-field' value='' placeholder='Price (0)' min='0' step='1' data-id='${ attachment.id }' data-type='${ category }'>
                        </span>
                    </div>`;

				var $newImg = $( html );
				$placeholder.before( $newImg );
				toggleAssetPriceFields();
			} );

			frame.close();
		} );

		frame.open();
	} );

	/**
	 * Google fonts list
	 */
	var googleFonts = [
		'Roboto',
		'Open Sans',
		'Lato',
		'Montserrat',
		'Oswald',
		'Raleway',
		'PT Sans',
		'Ubuntu',
		'Poppins',
		'Noto Sans',
		'Nunito',
		'Playfair Display',
		'Merriweather',
		'Mukta',
		'Rubik',
		'Work Sans',
		'Inter',
		'Quicksand',
		'Bebas Neue',
		'Kanit',
		'Barlow',
		'Oxygen',
		'Lora',
		'Mulish',
		'Inconsolata',
		'Heebo',
		'Fira Sans',
		'Titillium Web',
		'DM Sans',
		'Karla',
		'Hind',
		'Josefin Sans',
		'Libre Baskerville',
		'Arimo',
		'Bitter',
		'Cabin',
		'Crimson Text',
		'Dosis',
		'EB Garamond',
		'Exo 2',
		'Fjalla One',
		'IBM Plex Sans',
		'Libre Franklin',
		'Lobster',
		'Manrope',
		'Nanum Gothic',
		'Noto Serif',
		'Nunito Sans',
		'Pacifico',
		'Permanent Marker',
		'Prompt',
		'PT Serif',
		'Questrial',
		'Righteous',
		'Shadows Into Light',
		'Signika Negative',
		'Slabo 27px',
		'Teko',
		'Yanone Kaffeesatz',
		'Zilla Slab',
		'Anton',
		'Comfortaa',
		'Dancing Script',
		'Indie Flower',
		'Satisfy',
		'Caveat',
		'Abril Fatface',
		'Acme',
		'Alfa Slab One',
		'Amatic SC',
		'Archivo',
		'Asap',
		'Bangers',
		'Barlow Condensed',
		'Bree Serif',
		'Cormorant',
		'Domine',
		'Epilogue',
		'Hind Siliguri',
		'Jost',
		'Lexend',
		'Martel',
		'Maven Pro',
		'Monoton',
		'Noto Sans JP',
		'Old Standard TT',
		'Patua One',
		'Pathway Gothic One',
		'Play',
		'Ramabhadra',
		'Red Hat Display',
		'Russo One',
		'Saira',
		'Source Code Pro',
		'Space Grotesk',
		'Staatliches',
		'Varela Round',
		'Vollkorn',
		'Yellowtail',
		'Zeyada',
		'Abel',
		'Advent Pro',
		'Alegreya',
		'Alegreya Sans',
		'Almarai',
		'Amiri',
		'Architects Daughter',
		'Archivo Black',
		'Archivo Narrow',
		'Asap Condensed',
		'Assistant',
		'Audiowide',
		'Cairo',
		'Cardo',
		'Catamaran',
		'Coda',
		'Concert One',
		'Courgette',
		'Damion',
		'Frank Ruhl Libre',
		'Gelasio',
		'Gloria Hallelujah',
		'Gothic A1',
		'Great Vibes',
		'Impact',
		'Kalam',
		'Kaushan Script',
		'Kreon',
		'Libre Caslon Text',
		'Literata',
		'Lobster Two',
		'Merienda',
		'Noticia Text',
		'Overpass',
		'Parisienne',
		'Passion One',
		'Patrick Hand',
		'Philosopher',
		'Poiret One',
		'Press Start 2P',
		'Rambla',
		'Rokkitt',
		'Saira Condensed',
		'Sanchez',
		'Sansita',
		'Sarabun',
		'Secular One',
		'Sen',
		'Signika',
		'Six Caps',
		'Spartan',
		'Spectral',
		'Tajawal',
		'Taviraj',
		'Telex',
		'Ultra',
		'Unna',
		'Vidaloka',
		'Volkhov',
		'Yantramanav',
	];

	/**
	 * Text color palette (admin).
	 */
	function buildTextColorRow( color ) {
		var value = color || '#ffffff';
		return (
			'<div class="cpb-text-color-row">' +
			'<input type="color" name="cpbpwc_text_colors[]" value="' +
			value +
			'" class="cpb-text-color-input" />' +
			'<button type="button" class="button-link cpb-remove-text-color">Remove</button>' +
			'</div>'
		);
	}

	$( document ).on( 'click', '.cpb-add-text-color', function ( e ) {
		e.preventDefault();
		$( this )
			.closest( '.cpb-text-colors-settings' )
			.find( '.cpb-text-colors-list' )
			.append( buildTextColorRow( '#3b82f6' ) );
	} );

	$( document ).on( 'click', '.cpb-remove-text-color', function ( e ) {
		e.preventDefault();

		var $list = $( this ).closest( '.cpb-text-colors-list' );
		if ( $list.find( '.cpb-text-color-row' ).length <= 1 ) {
			return;
		}
		$( this ).closest( '.cpb-text-color-row' ).remove();
	} );

	function toggleTextColorsPalette() {
		var allColors = $( 'input[name="cpbpwc_text_all_colors"]' ).is(
			':checked'
		);
		$( '.cpb-text-colors-palette' ).toggle( ! allColors );
	}

	$( document ).on(
		'change',
		'.cpb-text-all-colors-toggle',
		toggleTextColorsPalette
	);

	toggleTextColorsPalette();

	/**
	 * Product fill color palette (admin).
	 */
	function buildProductFillColorRow( color ) {
		var value = color || '#f5d0a9';
		return (
			'<div class="cpb-text-color-row cpb-product-fill-color-row">' +
			'<input type="color" name="cpbpwc_product_fill_colors[]" value="' +
			value +
			'" class="cpb-text-color-input cpb-product-fill-color-input" />' +
			'<button type="button" class="button-link cpb-remove-product-fill-color">Remove</button>' +
			'</div>'
		);
	}

	$( document ).on( 'click', '.cpb-add-product-fill-color', function ( e ) {
		e.preventDefault();
		$( this )
			.closest( '.cpb-product-fill-colors-settings' )
			.find( '.cpb-product-fill-colors-list' )
			.append( buildProductFillColorRow( '#e8b86d' ) );
	} );

	$( document ).on( 'click', '.cpb-remove-product-fill-color', function ( e ) {
		e.preventDefault();

		var $list = $( this ).closest( '.cpb-product-fill-colors-list' );
		if ( $list.find( '.cpb-product-fill-color-row' ).length <= 1 ) {
			return;
		}
		$( this ).closest( '.cpb-product-fill-color-row' ).remove();
	} );

	function toggleProductFillColorsPalette() {
		var allColors = $( 'input[name="cpbpwc_product_fill_all_colors"]' ).is(
			':checked'
		);
		$( '.cpb-product-fill-colors-palette' ).toggle( ! allColors );
	}

	$( document ).on(
		'change',
		'.cpb-product-fill-all-colors-toggle',
		toggleProductFillColorsPalette
	);

	toggleProductFillColorsPalette();

	function togglePrintExportFields() {
		var enabled = $( 'input[name="cpbpwc_print_export"]' ).is( ':checked' );
		$( '#cpb-print-export-fields' ).toggle( enabled );
	}

	$( document ).on(
		'change',
		'.cpb-print-export-toggle',
		togglePrintExportFields
	);
	togglePrintExportFields();

	function cpbpwcGetPriceFieldValue( selector ) {
		var $field = $( selector );
		if ( ! $field.length ) {
			return '0';
		}

		var val = $field.val();
		if ( val === '' || val === null || typeof val === 'undefined' ) {
			return '0';
		}
		return val;
	}

	function cpbpwcNormalizeCustomPriceInputs( $scope ) {
		var $root = $scope && $scope.length ? $scope : $( document );

		$root.find( '.cpb-custom-price-input' ).each( function () {
			var val = $( this ).val();
			if (
				val === '' ||
				val === null ||
				typeof val === 'undefined' ||
				isNaN( parseFloat( val ) )
			) {
				$( this ).val( '0.00' );
			}
		} );
	}

	function toggleCustomPriceFields( $toggle ) {
		var targetId = $toggle.data( 'target' );
		if ( ! targetId ) {
			return;
		}

		var $fields = $( '#' + targetId );
		$fields.toggle( $toggle.is( ':checked' ) );
		if ( $toggle.is( ':checked' ) ) {
			cpbpwcNormalizeCustomPriceInputs( $fields );
		}
	}

	$( document ).on( 'change', '.cpb-custom-price-toggle', function () {
		toggleCustomPriceFields( $( this ) );
	} );

	$( '.cpb-custom-price-toggle' ).each( function () {
		toggleCustomPriceFields( $( this ) );
	} );

	cpbpwcNormalizeCustomPriceInputs();

	/**
	 * Toggle button label input visibility
	 */
	$( document ).on( 'change', '.cpb-button-toggle', function () {
		var targetName = $( this ).data( 'target' );
		var childTarget = $( this ).data( 'child-target' );
		var $input = $( 'input[ name="' + targetName + '" ]' );
		var isTextToggle = $( this ).attr( 'name' ) === 'cpbpwc_add_text';

		if ( $( this ).is( ':checked' ) ) {
			$input.slideDown( 200 );
			if ( isTextToggle ) {
				$( '.cpb-text-child-settings' ).slideDown( 200 );
			}
			if ( childTarget ) {
				$( '.' + childTarget ).slideDown( 200 );
			}
		} else {
			$input.slideUp( 200 );
			if ( isTextToggle ) {
				$( '.cpb-text-child-settings' ).slideUp( 200 );
			}
			if ( childTarget ) {
				$( '.' + childTarget ).slideUp( 200 );
			}
		}
	} );

	/**
	 * WooCommerce Product Builder settings
	 */
	( function initTextboxFontMultiselect() {
		var $select = $( '#cpbpwc_textbox_font_family' );

		if ( ! $select.length || typeof $.fn.selectWoo !== 'function' ) {
			return;
		}

		$select.css( {
			width: 'auto',
			'min-width': '250px',
			'max-width': '350px',
		} );

		if ( $select.data( 'select2' ) ) {
			$select.select2( 'destroy' );
		}

		if ( Array.isArray( googleFonts ) ) {
			var existing = {};

			$select.find( 'option' ).each( function () {
				var val = $( this ).val();
				if ( val ) {
					existing[ val ] = true;
				}
			} );

			googleFonts.forEach( function ( font ) {
				if ( ! existing[ font ] ) {
					$select.append(
						$( '<option/>', { value: font, text: font } )
					);
				}
			} );
		}

		$select.selectWoo( {
			tags: true,
			multiple: true,
			width: 'resolve',
			placeholder: 'Start typing a Google Font name…',
		} );
	} )();

	/**
	 * Builder feature visibility (Global / Individual / Disable) in product modal.
	 */
	var cpbFeatureModeLabels = {
		global: 'Global',
		individual: 'Individual',
		disable: 'Disable',
	};

	var cpbProModules = Array.isArray( cpbTier.proBuilderModules ) ? cpbTier.proBuilderModules : [ 'ai_creative', 'design_layers' ];

	function cpbFeatureRequiresPro( featureKey ) {
		return cpbProModules.indexOf( featureKey ) !== -1;
	}

	function cpbEnsureProBadge( $head ) {
		if ( ! $head.length || $head.find( '.cpb-pro-badge--link' ).length ) {
			return;
		}
		var $label = $head.find( 'strong, .cpb-text-option-label' ).first();
		if ( ! $label.length ) {
			return;
		}
		$label.after(
			' <button type="button" class="cpb-pro-badge cpb-pro-badge--link" title="View Pro pricing">Pro</button>'
		);
	}

	function cpbLockProAdvancedPanels( $item ) {
		if ( ! cpbIsFree ) {
			return;
		}
		$item.find( '.cpb-toggle-child-settings, .cpb-nested-settings-box' ).each( function () {
			var $panel = $( this );
			$panel.addClass( 'cpb-pro-advanced-locked' );
			$panel.find( '.cpb-pro-advanced-notice' ).remove();

			$panel.find( '.cpb-custom-price-head, .cpb-text-option-head' ).each( function () {
				cpbEnsureProBadge( $( this ) );
			} );

			$panel
				.find( 'input, select, textarea, button' )
				.not( '.cpb-pro-badge--link' )
				.prop( 'disabled', true );
		} );
	}

	function ensureFeatureTitleTag( $item ) {
		var $strong = $item.find( '.cpb-toggle-info strong' ).first();
		if ( ! $strong.length ) {
			return $();
		}
		$strong.addClass( 'cpb-toggle-title-row' );
		if ( ! $strong.find( '.cpb-feature-mode-tag--title' ).length ) {
			$strong.append( '<span class="cpb-feature-mode-tag cpb-feature-mode-tag--title" aria-hidden="true"></span>' );
		}
		return $strong.find( '.cpb-feature-mode-tag--title' );
	}

	function updateFeatureTitleTag( $item, mode ) {
		var $tag = ensureFeatureTitleTag( $item );
		if ( ! $tag.length ) {
			return;
		}
		var safeMode = cpbFeatureModeLabels[ mode ] ? mode : 'global';
		$tag
			.text( cpbFeatureModeLabels[ safeMode ] )
			.removeClass( 'cpb-feature-mode-tag--global cpb-feature-mode-tag--individual cpb-feature-mode-tag--disable' )
			.addClass( 'cpb-feature-mode-tag--' + safeMode );
	}

	function markFeatureIndividualFields( $item ) {
		$item.find( '.cpb-button-label-input, .cpb-text-child-settings, .cpb-toggle-child-settings' ).addClass( 'cpb-feature-individual-only' );
	}

	function applyFeatureVisibilityMode( $item, mode, animate ) {
		var $fields = $item.find( '.cpb-feature-individual-only' );
		var $hidden = $item.find( '.cpb-feature-enabled-input' );
		var $wrap = $item.find( '.cpb-feature-visibility' );
		var safeMode = cpbFeatureModeLabels[ mode ] ? mode : 'global';

		$wrap
			.removeClass( 'is-mode-global is-mode-individual is-mode-disable' )
			.addClass( 'is-mode-' + safeMode )
			.attr( 'data-mode', safeMode );

		$item
			.removeClass( 'is-mode-global is-mode-individual is-mode-disable' )
			.addClass( 'is-mode-' + safeMode );

		updateFeatureTitleTag( $item, safeMode );

		if ( safeMode === 'individual' ) {
			if ( animate ) {
				$fields.slideDown( 200 );
			} else {
				$fields.show();
			}
			$hidden.val( '1' );
		} else {
			if ( animate ) {
				$fields.slideUp( 200 );
			} else {
				$fields.hide();
			}
			$hidden.val( safeMode === 'global' ? '1' : '0' );
		}
	}

	function closeFeatureVisibilityMenus( $except ) {
		$( '.cpb-feature-visibility.is-open' ).each( function () {
			var $wrap = $( this );
			if ( $except && $wrap.is( $except ) ) {
				return;
			}
			$wrap.removeClass( 'is-open' );
			$wrap.closest( '.cpb-toggle-item' ).removeClass( 'is-dropdown-open' );
			$wrap.find( '.cpb-feature-visibility-trigger' ).attr( 'aria-expanded', 'false' );
			$wrap.find( '.cpb-feature-visibility-menu' ).prop( 'hidden', true );
		} );
	}

	function syncFeatureVisibilityUi( $wrap ) {
		var $select = $wrap.find( '.cpb-feature-visibility-select' );
		var value = $select.val() || 'global';
		var label = cpbFeatureModeLabels[ value ] || cpbFeatureModeLabels.global;
		$wrap.find( '.cpb-feature-visibility-trigger__label' ).text( label );
		$wrap.find( '.cpb-feature-visibility-trigger' ).attr( 'title', label );
		$wrap.find( '.cpb-feature-visibility-option' ).each( function () {
			var $opt = $( this );
			var selected = $opt.attr( 'data-value' ) === value;
			$opt.toggleClass( 'is-selected', selected ).attr( 'aria-selected', selected ? 'true' : 'false' );
		} );
	}

	function enhanceFeatureVisibilitySelect( $select ) {
		var $wrap = $select.closest( '.cpb-feature-visibility' );
		if ( ! $wrap.length || $wrap.data( 'cpbEnhanced' ) ) {
			return;
		}
		$wrap.data( 'cpbEnhanced', true );

		var esc = function ( str ) {
			return $( '<div/>' ).text( str ).html();
		};
		var featureKey = $select.closest( '.cpb-toggle-item' ).data( 'builder-feature' );
		var proLocked = cpbIsFree && cpbFeatureRequiresPro( featureKey );
		var menuId = 'cpb-fv-menu-' + String( featureKey || Math.random().toString( 36 ).slice( 2 ) ).replace( /[^a-z0-9_-]/gi, '' );

		var optionsHtml = '';
		$select.find( 'option' ).each( function () {
			var $opt = $( this );
			var val = String( $opt.attr( 'value' ) || '' );
			var text = $.trim( $opt.text() );
			var desc = $.trim( $opt.attr( 'data-description' ) || '' );
			var locked = proLocked && val !== 'disable';
			optionsHtml +=
				'<li role="none">' +
				'<button type="button" class="cpb-feature-visibility-option is-mode-' +
				esc( val ) +
				( locked ? ' is-pro-locked' : '' ) +
				'" role="option" tabindex="-1" data-value="' +
				esc( val ).replace( /"/g, '&quot;' ) +
				'" aria-selected="false">' +
				'<span class="cpb-feature-visibility-option__dot" aria-hidden="true"></span>' +
				'<span class="cpb-feature-visibility-option__text">' +
				'<span class="cpb-feature-visibility-option__title">' +
				esc( text ) +
				( locked ? ' <span class="cpb-feature-visibility-option__pro">Pro</span>' : '' ) +
				'</span>' +
				( desc ? '<span class="cpb-feature-visibility-option__desc">' + esc( desc ) + '</span>' : '' ) +
				'</span>' +
				'<span class="cpb-feature-visibility-option__check" aria-hidden="true"></span>' +
				'</button>' +
				'</li>';
		} );

		var currentLabel =
			cpbFeatureModeLabels[ $select.val() ] ||
			$.trim( $select.find( 'option:selected' ).text() ) ||
			'Global';

		$select.after(
			'<button type="button" class="cpb-feature-visibility-trigger" aria-haspopup="listbox" aria-expanded="false" aria-controls="' +
				menuId +
				'" aria-label="' +
				esc( $select.attr( 'aria-label' ) || 'Feature visibility' ) +
				'">' +
				'<span class="cpb-feature-visibility-trigger__dot" aria-hidden="true"></span>' +
				'<span class="cpb-feature-visibility-trigger__label">' +
				esc( currentLabel ) +
				'</span>' +
				'<span class="cpb-feature-visibility-trigger__chevron" aria-hidden="true"></span>' +
				'</button>' +
				'<ul class="cpb-feature-visibility-menu" id="' +
				menuId +
				'" role="listbox" hidden>' +
				optionsHtml +
				'</ul>'
		);

		syncFeatureVisibilityUi( $wrap );
	}

	// Open a menu upwards when there isn't room below it inside the modal.
	function positionFeatureVisibilityMenu( $wrap ) {
		var $menu = $wrap.find( '.cpb-feature-visibility-menu' );
		$wrap.removeClass( 'is-drop-up' );
		var menuEl = $menu.get( 0 );
		var triggerEl = $wrap.find( '.cpb-feature-visibility-trigger' ).get( 0 );
		if ( ! menuEl || ! triggerEl ) {
			return;
		}
		var topLimit = 0;
		var bottomLimit = window.innerHeight;
		var $scroller = $wrap.parents().filter( function () {
			var oy = $( this ).css( 'overflow-y' );
			return oy === 'auto' || oy === 'scroll';
		} ).first();
		if ( $scroller.length ) {
			var box = $scroller.get( 0 ).getBoundingClientRect();
			topLimit = Math.max( topLimit, box.top );
			bottomLimit = Math.min( bottomLimit, box.bottom );
		}
		var t = triggerEl.getBoundingClientRect();
		var needed = menuEl.offsetHeight + 8;
		var below = bottomLimit - t.bottom;
		var above = t.top - topLimit;
		if ( below >= needed ) {
			return;
		}
		if ( above >= needed ) {
			$wrap.addClass( 'is-drop-up' );
			return;
		}
		// Fits neither way (small screens): open downwards and scroll it into view.
		if ( $scroller.length ) {
			$scroller.scrollTop( $scroller.scrollTop() + ( needed - below ) + 4 );
		}
	}

	function openFeatureVisibilityMenu( $wrap, focusWhich ) {
		var $item = $wrap.closest( '.cpb-toggle-item' );
		closeFeatureVisibilityMenus( $wrap );
		$wrap.addClass( 'is-open' );
		$item.addClass( 'is-dropdown-open' );
		$wrap.find( '.cpb-feature-visibility-trigger' ).attr( 'aria-expanded', 'true' );
		$wrap.find( '.cpb-feature-visibility-menu' ).prop( 'hidden', false );
		positionFeatureVisibilityMenu( $wrap );
		if ( focusWhich ) {
			var $opts = $wrap.find( '.cpb-feature-visibility-option' );
			var $target = $opts.filter( '.is-selected' );
			if ( focusWhich === 'first' ) {
				$target = $opts.first();
			} else if ( focusWhich === 'last' ) {
				$target = $opts.last();
			}
			( $target.length ? $target : $opts.first() ).trigger( 'focus' );
		}
	}

	cpbSyncToolkitEmptyNotice();

	$( '.cpb-toggle-item[data-builder-feature]' ).each( function () {
		var $item = $( this );
		markFeatureIndividualFields( $item );
		var $select = $item.find( '.cpb-feature-visibility-select' );
		enhanceFeatureVisibilitySelect( $select );
		var mode = $select.val() || 'global';
		applyFeatureVisibilityMode( $item, mode, false );
		syncFeatureVisibilityUi( $select.closest( '.cpb-feature-visibility' ) );
		if ( cpbIsFree ) {
			var feature = $item.data( 'builder-feature' );
			if ( cpbFeatureRequiresPro( feature ) && mode !== 'disable' ) {
				$select.val( 'disable' );
				applyFeatureVisibilityMode( $item, 'disable', false );
				syncFeatureVisibilityUi( $select.closest( '.cpb-feature-visibility' ) );
			}
			cpbLockProAdvancedPanels( $item );
		}
	} );

	$( document ).on( 'click', '.cpb-feature-visibility-trigger', function ( e ) {
		e.preventDefault();
		e.stopPropagation();
		var $wrap = $( this ).closest( '.cpb-feature-visibility' );
		if ( $wrap.hasClass( 'is-open' ) ) {
			closeFeatureVisibilityMenus();
		} else {
			// Keyboard "click" (Enter/Space) moves focus into the list.
			openFeatureVisibilityMenu( $wrap, e.detail === 0 ? 'selected' : null );
		}
	} );

	$( document ).on( 'keydown', '.cpb-feature-visibility-trigger', function ( e ) {
		var $wrap = $( this ).closest( '.cpb-feature-visibility' );
		if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
			e.preventDefault();
			openFeatureVisibilityMenu( $wrap, 'selected' );
		}
	} );

	$( document ).on( 'keydown', '.cpb-feature-visibility-option', function ( e ) {
		var $btn = $( this );
		var $wrap = $btn.closest( '.cpb-feature-visibility' );
		var $opts = $wrap.find( '.cpb-feature-visibility-option' );
		var idx = $opts.index( $btn );
		var $next = null;
		if ( e.key === 'ArrowDown' ) {
			$next = $opts.eq( ( idx + 1 ) % $opts.length );
		} else if ( e.key === 'ArrowUp' ) {
			$next = $opts.eq( ( idx - 1 + $opts.length ) % $opts.length );
		} else if ( e.key === 'Home' ) {
			$next = $opts.first();
		} else if ( e.key === 'End' ) {
			$next = $opts.last();
		} else if ( e.key === 'Escape' ) {
			e.preventDefault();
			e.stopPropagation();
			closeFeatureVisibilityMenus();
			$wrap.find( '.cpb-feature-visibility-trigger' ).trigger( 'focus' );
			return;
		} else if ( e.key === 'Tab' ) {
			closeFeatureVisibilityMenus();
			return;
		}
		if ( $next ) {
			e.preventDefault();
			$next.trigger( 'focus' );
		}
	} );

	$( document ).on( 'click', '.cpb-feature-visibility-option', function ( e ) {
		e.preventDefault();
		e.stopPropagation();
		var $btn = $( this );
		var $wrap = $btn.closest( '.cpb-feature-visibility' );
		var $select = $wrap.find( '.cpb-feature-visibility-select' );
		var nextMode = $btn.attr( 'data-value' ) || 'global';
		closeFeatureVisibilityMenus();
		$wrap.find( '.cpb-feature-visibility-trigger' ).trigger( 'focus' );
		if ( $select.val() !== nextMode ) {
			$select.val( nextMode ).trigger( 'change' );
		}
	} );

	$( document ).on( 'click', function () {
		closeFeatureVisibilityMenus();
	} );

	$( document ).on( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) {
			closeFeatureVisibilityMenus();
		}
	} );

	$( document ).on( 'change', '.cpb-feature-visibility-select', function () {
		var $select = $( this );
		var $item = $select.closest( '.cpb-toggle-item' );
		var $wrap = $select.closest( '.cpb-feature-visibility' );
		var nextMode = $select.val();
		if ( cpbIsFree && cpbFeatureRequiresPro( $item.data( 'builder-feature' ) ) && nextMode !== 'disable' ) {
			cpbPromptProUpgrade();
			$select.val( 'disable' );
			applyFeatureVisibilityMode( $item, 'disable', true );
			syncFeatureVisibilityUi( $wrap );
			return;
		}
		applyFeatureVisibilityMode( $item, nextMode, true );
		syncFeatureVisibilityUi( $wrap );
		if ( cpbIsFree && nextMode === 'individual' ) {
			cpbLockProAdvancedPanels( $item );
		}
	} );

	if ( cpbIsFree ) {
		cpbApplyProductAssetsFreeTierUi();

		// Any PRO tag opens the pricing page in a new tab right away (no
		// confirm), and stops the click reaching the button/card around it.
		$( '.cpb-pro-badge' ).attr( 'title', cpbTier.upgradeBadgeTitle || 'View Pro pricing' );
		$( document ).on( 'click', '.cpb-pro-badge', function ( e ) {
			e.preventDefault();
			e.stopImmediatePropagation();
			cpbGoToPricing();
		} );

		$( document ).on(
			'click',
			'.cpb-pro-advanced-locked .cpb-custom-price-head, .cpb-pro-advanced-locked .cpb-text-option-head, .cpb-pro-advanced-locked .cpb-custom-price-fields, .cpb-pro-advanced-locked .cpb-text-option-desc',
			function ( e ) {
				if ( $( e.target ).closest( '.cpb-pro-badge' ).length ) {
					return;
				}
				e.preventDefault();
				cpbPromptProUpgrade();
			}
		);
	}
} );
