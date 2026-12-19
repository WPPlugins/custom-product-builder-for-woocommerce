/**
 * Simple builder core (canvas, layers, shared toolbar host).
 * Feature-specific code lives under toolkit/addons/{module}/assets and assets/js/features/.
 *
 * Sections (search for section markers):
 * 1. Plugin entry, selectors, markup builders (initialElements)
 * 2. Per-canvas init (`$.each`) — sizing, layers, MemeGenerator core
 * 3. Text boxes, images, brushes, toolbar events
 * 4. Undo/redo, zoom, multi-view flush
 * 5. Export helpers, theme colors, generate / cart
 *
 * @package CustomProductBuilderProWC
 */
( function ( global, $ ) {
	if ( typeof $ === 'undefined' ) {
		console.error( 'Image Maker requires jQuery.' );
	}

	$.fn.imageMaker = function ( options ) {
		var selectors = {
			wrapperMain: '.wrapper-memes-main',
			wrapperOperations: '.wrapper-memes-operations',
			wrapperUploadImage: '.wrapper_upload_image',
			wrapperTextBoxes: '.amm-text-boxes',
			wrapperMemesPreview: '.wrapper-memes-preview',
			wrapperMemesPreviewOperations: '.wrapper-memes-preview-operations',
			wrapperCanvasBackground: '.wrapper_canvas_background',
			wrapperCanvas: '.wrapper_canvas',
			wrapperSelectImageAmm: '.wrapper_select_image_amm',
			wrapperHoverTitleMemeAmm: '.wrapper_hover_title_meme_amm',
			wrapperThumbnailMeme: '.wrapper_thumbnail_meme',
			ammCanvas: '.amm_canvas',
			addTextBox: '.add_textbox',
			generateMeme: 'generateMeme',
		};

		function unique_id() {
			return Math.floor(
				Math.random() * Math.floor( Math.random() * Date.now() )
			);
		}

		function cpbpwcSettingFlagOn( key ) {
			if (
				typeof cpbpwc === 'undefined' ||
				! cpbpwc.data ||
				! cpbpwc.data.settings
			) {
				return false;
			}
			var val = cpbpwc.data.settings[ key ];
			return (
				val === 1 ||
				val === '1' ||
				val === true ||
				val === 'yes'
			);
		}

		function cpbpwcShouldShowToolbarRemoveBg() {
			if (
				typeof window.cpbpwcShouldShowToolbarRemoveBg === 'function'
			) {
				return window.cpbpwcShouldShowToolbarRemoveBg();
			}
			return (
				cpbpwcSettingFlagOn( 'add_background_image' ) &&
				cpbpwcSettingFlagOn( 'remove_background' )
			);
		}

		var initialElements = function ( canvas_info ) {
			var buildImagesMemes = '<div class="view-images-memes-ar-amm">';
			buildImagesMemes +=
				'<div class="wrapper_hover_title_meme_amm"></div>';
			buildImagesMemes += '<div class="wrapper_thumbnail_meme">';

			$.each( canvas_info.templates, function ( delta, img ) {
				var price = parseFloat( img.price );
				var templateId =
					img && typeof img.id !== 'undefined' ? img.id : '';
				var templateIdAttr =
					templateId !== ''
						? ` data-template-id="${ templateId }"`
						: '';
				var backUrl = img && img.back_url ? img.back_url : '';
				var backId = img && img.back_id ? String( img.back_id ) : '';
				var multiViews =
					img && img.views && img.views.length ? img.views : null;
				var viewsEnc = '';
				if ( multiViews ) {
					try {
						viewsEnc = encodeURIComponent(
							JSON.stringify( multiViews )
						);
					} catch ( e ) {
						viewsEnc = '';
					}
				}

				var displayPrice = price;
				if (
					multiViews &&
					multiViews[ 0 ] &&
					typeof multiViews[ 0 ].price !== 'undefined'
				) {
					displayPrice = parseFloat( multiViews[ 0 ].price );
					if ( isNaN( displayPrice ) ) {
						displayPrice = price;
					}
				}
				buildImagesMemes += '<div class="wrapper_select_image_amm"';
				if ( multiViews && viewsEnc ) {
					buildImagesMemes +=
						' data-cpb-views="' +
						viewsEnc +
						'" data-active-view="' +
						String( multiViews[ 0 ].key || 'v0' ).replace(
							/"/g,
							'&quot;'
						) +
						'" data-front-url="' +
						( multiViews[ 0 ].url || '' ).replace(
							/"/g,
							'&quot;'
						) +
						'" data-front-template-id="' +
						String( multiViews[ 0 ].id || '' ).replace(
							/"/g,
							'&quot;'
						) +
						'" data-canvas-price="' +
						String( price ).replace( /"/g, '&quot;' ) +
						'"';
				} else {
					buildImagesMemes +=
						' data-active-side="front" data-front-url="' +
						( img.url || '' ).replace( /"/g, '&quot;' ) +
						'" data-front-template-id="' +
						String( templateId ).replace( /"/g, '&quot;' ) +
						'"';
					if ( backUrl ) {
						buildImagesMemes +=
							' data-back-url="' +
							backUrl.replace( /"/g, '&quot;' ) +
							'" data-back-template-id="' +
							backId.replace( /"/g, '&quot;' ) +
							'"';
					}
				}
				buildImagesMemes += '>';

				var tplThumbSrcB =
					multiViews && multiViews[ 0 ] && multiViews[ 0 ].url
						? multiViews[ 0 ].url
						: img.url;
				buildImagesMemes += `<img typeof="foaf:Image"${ templateIdAttr } data-price=${ displayPrice } width="${ canvas_info.template_thumbnail_width }" height="${ canvas_info.template_thumbnail_height }" src="${ tplThumbSrcB }" title="${ img.title }">`;
				buildImagesMemes += '</div>';
			} );

			buildImagesMemes += '</div>';
			buildImagesMemes += '</div>';

			// Show the clipart gallery only when Clipart & Elements is on for
			// this product and it has clipart images (no empty bar otherwise).
			var hasMergeImages =
				cpbpwcSettingFlagOn( 'add_image' ) &&
				canvas_info.merge_images &&
				canvas_info.merge_images.length > 0;
			var buildImagesMergeMemes =
				'<div class="wrapper-amm-select-merge-images"' +
				( hasMergeImages ? '' : ' style="display:none;"' ) +
				'>';
			buildImagesMergeMemes +=
				'<div class="wrapper-amm-hover-title-merge-images"></div>';
			buildImagesMergeMemes +=
				'<div class="wrapper-thumbnail-merge-images">';

			$.each( canvas_info.merge_images, function ( delta, img ) {
				var price = parseFloat( img.price );
				buildImagesMergeMemes +=
					'<div class="wrapper-select-merge-image-amm">';
				buildImagesMergeMemes += `<img typeof="foaf:Image" data-price="${ price }" width="${ canvas_info.merge_image_thumbnail_width }" height="${ canvas_info.merge_image_thumbnail_height }" src="${ img.url }" title="${ img.title }">`;
				buildImagesMergeMemes += '</div>';
			} );

			buildImagesMergeMemes += '</div>';
			buildImagesMergeMemes += '</div>';

			var builder = `<div class="wrapper-memes-main"><div class="wrapper-memes-preview"><div class="wrapper-memes-preview-operations">`;
			if ( cpbpwc.data.settings.add_image == 1 ) {
				builder +=
					`<button class="trigger-element first fileUpload btn btn-sm btn-default" target_element_triggered=".amm-addImage" id="amm-merge-image-trigger" data-cpb-tooltip="` +
					canvas_info.i18n.mergeImageText +
					`" aria-label="` +
					canvas_info.i18n.mergeImageText +
					`" title="` +
					canvas_info.i18n.mergeImageText +
					`"><input type="file" class="upload amm-addImage" name="addImage"><span class="glyphicon glyphicon-picture"></span><span class="text_value">` +
					canvas_info.i18n.mergeImageText +
					`</span></button>`;
			}
			if ( cpbpwc.data.settings.draw == 1 ) {
				builder +=
					`<button class="trigger-element btn btn-sm btn-default" id="amm-brushes" data-cpb-tooltip="` +
					canvas_info.i18n.drawText +
					`" aria-label="` +
					canvas_info.i18n.drawText +
					`" title="` +
					canvas_info.i18n.drawText +
					`"><span class="glyphicon glyphicon-pencil"></span><span class="text_value">` +
					canvas_info.i18n.drawText +
					`</span></button>`;
			}
			if ( cpbpwc.data.settings.add_background_image == 1 ) {
				builder +=
					`<button href="#" class="trigger-element responsive-button hide-responsive-button first fileUpload btn btn-sm btn-default" target_element_triggered="#amm-input-upload-image-meme-responsive" id="amm-upload-image-meme-responsive" data-cpb-tooltip="` +
					canvas_info.i18n.addTemplateText +
					`" aria-label="` +
					canvas_info.i18n.addTemplateText +
					`" title="` +
					canvas_info.i18n.addTemplateText +
					`"><input type="file" class="upload" id="amm-input-upload-image-meme-responsive" name="addImage-responsive"><span class="glyphicon glyphicon-paperclip"></span><span class="text_value">` +
					canvas_info.i18n.addTemplateText +
					`</span></button>`;
			}
			builder +=
				`<button class="responsive-button hide-responsive-button last btn btn-sm btn-default" id="amm-preview-responsive" data-cpb-tooltip="` +
				canvas_info.i18n.previewText +
				`" aria-label="` +
				canvas_info.i18n.previewText +
				`" title="` +
				canvas_info.i18n.previewText +
				`"><span class="glyphicon glyphicon-eye-open"></span><span class="text_value">` +
				canvas_info.i18n.previewText +
				`</span></button><div class="wrapper-amm-stop-brushes"><button type="submit" class="btn btn-danger" value="Clear" id="amm-clear-brush">Clear</button><button type="submit" class="btn btn-default" value="Stop Brushing" id="amm-stop-brushing">` +
				canvas_info.i18n.stopBrushingText +
				`</button><input type="color" data-on="brushes" class="amm-color-picker colorSelectorBrushes" name="colorSelectorBrushes" value="#ffffff" List /><div class="clear_both"></div></div><div class="clear_both"></div><div class="cpb-canvas-toolbar-wrap cpb-canvas-toolbar-slot" role="toolbar" aria-label="Canvas tools"><div class="cpb-canvas-toolbar"><button type="button" class="cpb-tbar-btn cpb-toolbar-undo" disabled title="` +
				canvas_info.i18n.canvasUndoLabel +
				`" aria-label="` +
				canvas_info.i18n.canvasUndoLabel +
				`"><svg class="cpb-tbar-svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12.5 8c-2.65 0-5.05.99-6.9 2.6L2 7v9h9l-3.62-3.62c1.39-1.16 3.16-1.88 5.12-1.88 3.54 0 6.55 2.31 7.6 5.5l2.37-.78C21.08 11.03 17.15 8 12.5 8z"/></svg></button><button type="button" class="cpb-tbar-btn cpb-toolbar-redo" disabled title="` +
				canvas_info.i18n.canvasRedoLabel +
				`" aria-label="` +
				canvas_info.i18n.canvasRedoLabel +
				`"><svg class="cpb-tbar-svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M11.5 8c2.65 0 5.05.99 6.9 2.6L22 7v9h-9l3.62-3.62c-1.39-1.16-3.16-1.88-5.12-1.88-3.54 0-6.55 2.31-7.6 5.5l-2.37-.78C2.92 11.03 6.85 8 11.5 8z"/></svg></button><span class="cpb-tbar-sep" aria-hidden="true"></span><button type="button" class="cpb-tbar-btn cpb-zoom-out" disabled title="` +
				canvas_info.i18n.canvasZoomOutText +
				`" aria-label="` +
				canvas_info.i18n.canvasZoomOutText +
				`"><span class="cpb-tbar-zoom" aria-hidden="true">−</span></button><button type="button" class="cpb-tbar-btn cpb-zoom-in" disabled title="` +
				canvas_info.i18n.canvasZoomInText +
				`" aria-label="` +
				canvas_info.i18n.canvasZoomInText +
				`"><span class="cpb-tbar-zoom" aria-hidden="true">+</span></button><span class="cpb-tbar-sep" aria-hidden="true"></span><div class="cpb-side-select-wrap" style="display:none;"><label class="cpb-tbar-sr-only" for="cpb-side-select-` +
				canvas_info.id +
				`">` +
				canvas_info.i18n.canvasViewSelectLabel +
				`</label><select class="cpb-side-select cpb-tbar-select" id="cpb-side-select-` +
				canvas_info.id +
				`" title="` +
				canvas_info.i18n.canvasSwitchViewText +
				`" aria-label="` +
				canvas_info.i18n.canvasSwitchViewText +
				`"></select></div>` +
				( cpbpwcShouldShowToolbarRemoveBg()
					? `<span class="cpb-tbar-sep cpb-remove-bg-sep" aria-hidden="true"></span><button type="button" class="cpb-tbar-btn cpb-remove-bg-btn" title="` +
					  ( ( canvas_info.i18n &&
							canvas_info.i18n.removeBackgroundText ) ||
							'Remove BG' ) +
					  `" aria-label="` +
					  ( ( canvas_info.i18n &&
							canvas_info.i18n.removeBackgroundText ) ||
							'Remove BG' ) +
					  `"><svg class="cpb-tbar-svg cpb-remove-bg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.1 3.3L16 8l-3.3 1.1L12 12.4 10.9 9.1 8 8l3.1-1.1L12 3z"/><path d="M19 14l.7 2.1 2.1.7-2.1.7L19 19.5l-.7-2.1-2.1-.7 2.1-.7L19 14z"/></svg><span class="cpb-remove-bg-label">` +
					  ( ( canvas_info.i18n &&
							canvas_info.i18n.removeBackgroundText ) ||
							'Remove BG' ) +
					  `</span></button>`
					: '' ) +
				`</div></div></div><div id="wrapper_canvas_background"><div class="cpb-canvas-zoom-root"><div class="wrapper_canvas"><canvas id="` +
				canvas_info.id +
				`" class="amm_canvas"></canvas></div></div><div class="canvas_loading">` +
				canvas_info.i18n.canvasLoadingText +
				`</div></div><form class="form-generat-meme" action="meme-generator-callback" method="post" enctype="multipart/form-data">`;
			if ( cpbpwc.data.settings.download_image == 1 ) {
				builder +=
					`<a href="#" type="submit" class="generate_meme btn btn-default btn-primary form-submit" disabled="disabled">` +
					canvas_info.i18n.imageGeneratorText +
					`</a>`;
			}
			if ( cpbpwc.data.settings.reset == 1 ) {
				builder +=
					`<button type="submit" class="btn btn-default btn-danger form-submit reset_meme">` +
					canvas_info.i18n.resetText +
					`</button>`;
			}
			builder +=
				`</form></div><div class="wrapper-memes-operations">` +
				buildImagesMergeMemes +
				`` +
				buildImagesMemes +
				( function () {
					if (
						typeof cpbpwc === 'undefined' ||
						! cpbpwc.data ||
						! cpbpwc.data.settings ||
						! cpbpwc.data.settings.product_fill_color
					) {
						return '';
					}
					var fill = cpbpwc.data.product_fill || {};
					var label =
						( canvas_info.i18n &&
							canvas_info.i18n.productFillColorText ) ||
						'Background';
					var current = (
						fill.default ||
						( fill.colors && fill.colors[ 0 ] ) ||
						'#f5d0a9'
					).toLowerCase();
					if ( current.charAt( 0 ) !== '#' ) {
						current = '#' + current;
					}
					var html =
						'<div class="cpb-product-fill-panel" role="group" aria-label="' +
						label +
						'"><span class="cpb-product-fill-label">' +
						label +
						'</span><div class="cpb-product-fill-controls">';
					if ( String( fill.all_colors ) === '1' ) {
						html +=
							'<input type="color" class="cpb-product-fill-picker" value="' +
							current +
							'" title="' +
							label +
							'" aria-label="' +
							label +
							'" />';
					} else {
						var colors =
							fill.colors && fill.colors.length
								? fill.colors
								: [ current ];
						html += '<div class="cpb-product-fill-swatches">';
						for ( var fi = 0; fi < colors.length; fi++ ) {
							var fc = String( colors[ fi ] || '' ).toLowerCase();
							if ( fc.charAt( 0 ) !== '#' ) {
								fc = '#' + fc;
							}
							html +=
								'<button type="button" class="cpb-product-fill-swatch' +
								( fc === current ? ' is-active' : '' ) +
								'" data-color="' +
								fc +
								'" style="background-color:' +
								fc +
								'" title="' +
								fc +
								'" aria-label="' +
								fc +
								'"></button>';
						}
						html += '</div>';
					}
					html += '</div></div>';
					return html;
				} )() +
				`<div class="amm-text-boxes"></div><form action="/" method="post" class="advanced-options-operations-form" accept-charset="UTF-8"><div><input type="hidden" name="form_build_id" value="form-C56rQ956oZXaasEGaFTd4nA7cf4GnkPvYCU0HEoO-fg"><input type="hidden" name="form_id" value="advanced_options_operations_form">`;
			if ( cpbpwc.data.settings.add_text == 1 ) {
				builder +=
					`<button class="add_textbox btn btn-success form-submit edit-add-textbox" name="op" value="add_textbox" type="button" data-cpb-tooltip="` +
					canvas_info.i18n.addTextBoxText +
					`" aria-label="` +
					canvas_info.i18n.addTextBoxText +
					`" title="` +
					canvas_info.i18n.addTextBoxText +
					`"></button>`;
			}
			builder += `</div></form></div><div class="clear_both"></div></div>`;
			return builder;
		};

		/* --- Section 2: per-canvas instance (init, canvas state) --- */
		$( this ).each( function ( delta ) {
			var container = $( this );
			var canvas_info = {
				id: this.id ? this.id : unique_id(),
				canvas: null,
				ctx: null,
				final_width: 0,
				final_height: 0,
				_maxWidth: 500,
				_maxHeight: 700,
				position_left: 0,
				ratio_image: 1,
				ratio_width: 0,
				ratio_height: 0,
				height_div: 100,
				text_boxes_count: 2,
				merge_images: [],
				merge_image_thumbnail_width: 'auto',
				merge_image_thumbnail_height: 50,
				template_thumbnail_width: 50,
				template_thumbnail_height: 50,
				templates: [],
				img: null,
				currentTemplateId: null,
				downloadGeneratedImage: true,
				onGenerate: function ( data, formData ) { },
				preRender: function ( html ) {
					return html;
				},
				onInitialize: function ( canvas_info ) { },
				onLoad: function ( canvas_info ) { },
				alterTextInfo: function ( text_info ) { },
				alterFontFamilies: function ( All_FontFamilies ) {
					All_FontFamilies.length = 0;
					if (
						typeof cpbpwc !== 'undefined' &&
						cpbpwc.data &&
						cpbpwc.data.fonts &&
						cpbpwc.data.fonts.length
					) {
						jQuery.each(
							cpbpwc.data.fonts,
							function ( index, font ) {
								All_FontFamilies.push( font );
							}
						);
					}
				},
				i18n: {
					fontFamilyText: 'Font Family',
					enterTextText: 'Enter Text',
					topText: 'Top Text',
					bottomText: 'Bottom Text',
					sizeText: 'Size',
					sizeTextTip: 'Font Size',
					uperCaseText: 'UpperCase',
					mergeImageText: 'Merge Image',
					drawText: 'Draw',
					addTextBoxText: 'Add TextBox',
					previewText: 'Preview',
					addTemplateText: 'Add template',
					resetText: 'Reset',
					imageGeneratorText: 'Image maker',
					stopBrushingText: 'Stop Brushing',
					canvasLoadingText: 'Canvas Loading',
					canvasZoomInText: 'Zoom in',
					canvasZoomOutText: 'Zoom out',
					canvasSwitchViewText: 'Switch view',
					canvasUndoLabel: 'Undo',
					canvasRedoLabel: 'Redo',
					canvasViewSelectLabel: 'Product view',
					textColorTip: 'Text Color',
					outlineColorTip: 'Outline Color',
					outlineWidthTip: 'Outline Width',
					moreOptionsTip: 'More Options',
					removeTextTip: 'Remove Text',
					removeBackgroundText: 'Remove BG',
					removeBackgroundWorkingText: 'Removing background…',
					removeBackgroundLoadingText: 'Preparing…',
					removeBackgroundFailedText:
						'Could not remove the background. Please try again.',
				},
				weight: 'brushes',
			};
			$.extend( true, canvas_info, options );
			if ( cpbIsProductFillEnabled() ) {
				canvas_info.productFillColor = cpbNormalizeFillHex(
					canvas_info.productFillColor ||
						cpbGetDefaultProductFillColor()
				);
			}
			if ( ! canvas_info.templates.length ) {
				canvas_info.templates.push( {
					url: 'data:image/gif;base64,R0lGODlhAQABAIAAAAUEBAAAACwAAAAAAQABAAACAkQBADs',
					title: 'Empty black',
				} );
			}

			var html = initialElements( canvas_info );
			html = canvas_info.preRender( html );
			container.append( html );
			canvas_info.onInitialize( canvas_info );

			Texts = function () { };

			Object.defineProperty( Texts.prototype, 'length', {
				get: function () {
					var count = 0;
					for ( var key in this ) {
						if ( this.hasOwnProperty( key ) ) count++;
					}
					return count;
				},
			} );

			Object.defineProperty( Texts.prototype, 'keys', {
				get: function () {
					var keys = [];
					for ( var key in this ) {
						if ( this.hasOwnProperty( key ) ) keys.push( key );
					}
					return keys;
				},
			} );

			Object.defineProperty( Texts.prototype, 'empty', {
				get: function () {
					for ( var key in this ) {
						if (
							this.hasOwnProperty( key ) &&
							this[ key ] != null &&
							$.trim( this[ key ].text )
						)
							return false;
					}
					return true;
				},
			} );

			Texts.prototype.reset = function () {
				for ( var member in this ) this[ member ].text = '';
				$( MemeGenerator.get_texts_class() ).val( '' );
				container.trigger( {
					type: 'CanvasPostChange',
					value: this,
					on: 'resetTexts',
				} );

				return true;
			};

			var texts = new Texts();

			var Images = function () { };

			var formDataMemeGeneratorData = new FormData();
			Object.defineProperty( Images.prototype, 'length', {
				get: function () {
					var count = 0;
					for ( var key in this ) {
						if ( this.hasOwnProperty( key ) ) count++;
					}
					return count;
				},
			} );

			Object.defineProperty( Images.prototype, 'keys', {
				get: function () {
					var keys = [];
					for ( var key in this ) {
						if ( this.hasOwnProperty( key ) ) keys.push( key );
					}
					return keys;
				},
			} );

			Images.prototype.reset = function () {
				for ( var member in this ) delete this[ member ];
				$( MemeGenerator.get_images_class() ).remove();
				container.trigger( {
					type: 'CanvasPostChange',
					value: this,
					on: 'resetImages',
				} );

				return true;
			};

			var BrushesPoints = function () { };

			Object.defineProperty( BrushesPoints.prototype, 'length', {
				get: function () {
					var count = 0;
					for ( var key in this ) {
						if ( this.hasOwnProperty( key ) ) count++;
					}
					return count;
				},
			} );

			Object.defineProperty( BrushesPoints.prototype, 'add', {
				get: function ( point ) {
					this[ this.length ] = point;
				},
			} );

			Object.defineProperty( BrushesPoints.prototype, 'keys', {
				get: function () {
					var keys = [];
					for ( var key in this ) {
						if ( this.hasOwnProperty( key ) ) keys.push( key );
					}
					return keys;
				},
			} );

			BrushesPoints.prototype.reset = function () {
				for ( var member in this ) delete this[ member ];
				container.trigger( {
					type: 'CanvasPostChange',
					value: this,
					on: 'resetBrushes',
				} );

				return true;
			};

			var brushespoints = new BrushesPoints();
			var cpbBrushSpaceW = 0;
			var cpbBrushSpaceH = 0;
			var pointOptions = {
				lineWidth: 3,
				strokeStyle: '#ffffff',
			};

			var Point = function ( x, y ) {
				this.x = x;
				this.y = y;
				Point.prototype.lineWidth = 3;
				Point.prototype.strokeStyle = '#ffffff';
			};

			function cpbScaleBrushesToCanvasSize( nextW, nextH ) {
				if ( ! nextW || ! nextH ) {
					return;
				}
				if ( ! cpbBrushSpaceW || ! cpbBrushSpaceH ) {
					cpbBrushSpaceW = nextW;
					cpbBrushSpaceH = nextH;
					return;
				}
				if (
					Math.abs( cpbBrushSpaceW - nextW ) < 0.5 &&
					Math.abs( cpbBrushSpaceH - nextH ) < 0.5
				) {
					return;
				}
				var sx = nextW / cpbBrushSpaceW;
				var sy = nextH / cpbBrushSpaceH;
				var i;
				for ( i = 0; i < brushespoints.length; i++ ) {
					var p = brushespoints[ i ];
					if ( p && typeof p.x === 'number' && typeof p.y === 'number' ) {
						p.x *= sx;
						p.y *= sy;
					}
				}
				cpbBrushSpaceW = nextW;
				cpbBrushSpaceH = nextH;
			}

			function cpbRedrawCanvasLayers() {
				if ( ! canvas_info.img ) {
					return;
				}
				MemeGeneratorAPI.canvas_reset( canvas_info.img );
				MemeGeneratorAPI.drawBrushesPoints();
				MemeGeneratorAPI.canvas_addimage( null, null );
				MemeGeneratorAPI.canvas_filltext( null, null );
			}

			function cpbIsProductFillEnabled() {
				return !!(
					typeof cpbpwc !== 'undefined' &&
					cpbpwc.data &&
					cpbpwc.data.settings &&
					cpbpwc.data.settings.product_fill_color
				);
			}

			function cpbGetProductFillConfig() {
				return ( typeof cpbpwc !== 'undefined' &&
					cpbpwc.data &&
					cpbpwc.data.product_fill ) ||
					{};
			}

			function cpbGetDefaultProductFillColor() {
				var fill = cpbGetProductFillConfig();
				if ( fill.default ) {
					return fill.default;
				}
				if ( fill.colors && fill.colors.length ) {
					return fill.colors[ 0 ];
				}
				return '#f5d0a9';
			}

			function cpbNormalizeFillHex( color ) {
				if ( ! color ) {
					return '';
				}
				color = String( color ).trim();
				if ( color.charAt( 0 ) !== '#' ) {
					color = '#' + color;
				}
				return color.toLowerCase();
			}

			function cpbApplyProductFillColor( color, triggerHistory ) {
				if ( ! cpbIsProductFillEnabled() ) {
					return;
				}
				canvas_info.productFillColor = cpbNormalizeFillHex( color );
				cpbRedrawCanvasLayers();
				if ( triggerHistory !== false ) {
					container.trigger( {
						type: 'CanvasPostChange',
						event: 'changeProductFill',
					} );
				}
			}

			function cpbBuildProductFillPanelHtml() {
				if ( ! cpbIsProductFillEnabled() ) {
					return '';
				}
				var fill = cpbGetProductFillConfig();
				var label =
					( canvas_info.i18n &&
						canvas_info.i18n.productFillColorText ) ||
					'Background';
				var current = cpbNormalizeFillHex(
					canvas_info.productFillColor ||
						cpbGetDefaultProductFillColor()
				);
				var html =
					'<div class="cpb-product-fill-panel" role="group" aria-label="' +
					label +
					'">';
				html +=
					'<span class="cpb-product-fill-label">' +
					label +
					'</span>';
				html += '<div class="cpb-product-fill-controls">';
				if ( String( fill.all_colors ) === '1' ) {
					html +=
						'<input type="color" class="cpb-product-fill-picker" value="' +
						current +
						'" title="' +
						label +
						'" aria-label="' +
						label +
						'" />';
				} else {
					var colors =
						fill.colors && fill.colors.length
							? fill.colors
							: [ current ];
					html += '<div class="cpb-product-fill-swatches">';
					for ( var i = 0; i < colors.length; i++ ) {
						var c = cpbNormalizeFillHex( colors[ i ] );
						var active =
							c === current ? ' is-active' : '';
						html +=
							'<button type="button" class="cpb-product-fill-swatch' +
							active +
							'" data-color="' +
							c +
							'" style="background-color:' +
							c +
							'" title="' +
							c +
							'" aria-label="' +
							c +
							'"></button>';
					}
					html += '</div>';
				}
				html += '</div></div>';
				return html;
			}

			var images = new Images();

			var ImageInfo = function () {
				this.id = null;
				this.delta = null;
				this.top = 20;
				this.left = 20;
				this.height = 100;
				this.width = 100;
				this.angle = 0;
				this.zIndex = 0;
				var canvasW =
					container.find( selectors.ammCanvas ).width() || 1;
				var canvasH =
					container.find( selectors.ammCanvas ).height() || 1;
				var fw = canvas_info.final_width || canvasW;
				var fh = canvas_info.final_height || canvasH;
				if ( fw < 1 ) {
					fw = canvasW;
				}
				if ( fh < 1 ) {
					fh = canvasH;
				}
				this.ratioWidth = this.width / canvasW;
				this.ratioHeight = this.height / canvasH;
				this.ratioLeft = this.left / canvasW;
				this.ratioTop = this.top / canvasH;
				this.img = null;
			};

			function cpbGetCanvasOverlayMetrics() {
				var $canvas = container.find( selectors.ammCanvas );
				var $wrapper = container.find( selectors.wrapperCanvas );
				var canvasEl = $canvas.get( 0 );
				var wrapEl = $wrapper.get( 0 );
				var displayW = $canvas.outerWidth() || 1;
				var displayH = $canvas.outerHeight() || 1;
				var fw = canvas_info.final_width || displayW;
				var fh = canvas_info.final_height || displayH;
				if ( fw < 1 ) {
					fw = displayW;
				}
				if ( fh < 1 ) {
					fh = displayH;
				}
				var offsetLeft = 0;
				var offsetTop = 0;
				if ( canvasEl && wrapEl ) {
					var cr = canvasEl.getBoundingClientRect();
					var wr = wrapEl.getBoundingClientRect();
					offsetLeft = cr.left - wr.left;
					offsetTop = cr.top - wr.top;
				}
				return {
					displayW: displayW,
					displayH: displayH,
					fw: fw,
					fh: fh,
					offsetLeft: offsetLeft,
					offsetTop: offsetTop,
				};
			}

			function cpbSyncWrapperToCanvasDisplay() {
				var $canvas = container.find( selectors.ammCanvas );
				var $wrapper = container.find( selectors.wrapperCanvas );
				if ( ! $canvas.length || ! $wrapper.length ) {
					return;
				}
				var w = Math.round( $canvas.outerWidth() );
				var h = Math.round( $canvas.outerHeight() );
				if ( w > 0 && h > 0 ) {
					$wrapper.css( {
						width: w + 'px',
						height: h + 'px',
						maxWidth: '100%',
					} );
				}
			}

			function cpbSyncImageRatiosFromPixels( image_info ) {
				var m = cpbGetCanvasOverlayMetrics();
				var localLeft = image_info.left - m.offsetLeft;
				var localTop = image_info.top - m.offsetTop;
				image_info.ratioLeft = localLeft / m.displayW;
				image_info.ratioTop = localTop / m.displayH;
				image_info.ratioWidth = image_info.width / m.displayW;
				image_info.ratioHeight = image_info.height / m.displayH;
			}

			function cpbImageBoxPixelsFromRatios( image_info ) {
				var m = cpbGetCanvasOverlayMetrics();
				return {
					left:
						m.offsetLeft +
						( image_info.ratioLeft || 0 ) * m.displayW,
					top:
						m.offsetTop + ( image_info.ratioTop || 0 ) * m.displayH,
					width:
						( image_info.ratioWidth || 0 ) * m.displayW ||
						image_info.width,
					height:
						( image_info.ratioHeight || 0 ) * m.displayH ||
						image_info.height,
				};
			}

			function cpbInitMergeImagePlacement( image_info ) {
				if ( image_info._cpbpwcRestored ) {
					return;
				}
				var nw = image_info.img.naturalWidth || 100;
				var nh = image_info.img.naturalHeight || 100;
				var canvasW =
					container.find( selectors.ammCanvas ).width() || 1;
				var canvasH =
					container.find( selectors.ammCanvas ).height() || 1;
				// Initial placement size (~35% of logo zone / ~30% of canvas).
				var maxCanvasFrac = 0.3;
				var maxZoneFrac = 0.35;
				var maxW = Math.min( canvasW * maxCanvasFrac, nw );
				var maxH = Math.min( canvasH * maxCanvasFrac, nh );
				var rect = getRestrictionRectPx();
				if ( rect && rect.width && rect.height ) {
					maxW = Math.min( maxW, rect.width * maxZoneFrac );
					maxH = Math.min( maxH, rect.height * maxZoneFrac );
				}
				var scale = Math.min( maxW / nw, maxH / nh, 1 );
				if ( ! isFinite( scale ) || scale <= 0 ) {
					scale = 1;
				}
				var minBox = Math.max(
					24,
					Math.round( Math.min( canvasW, canvasH ) * 0.05 )
				);
				image_info.width = Math.max(
					minBox,
					Math.round( nw * scale )
				);
				image_info.height = Math.max(
					minBox,
					Math.round( nh * scale )
				);
				if ( rect && rect.width && rect.height ) {
					image_info.left =
						rect.left + ( rect.width - image_info.width ) / 2;
					image_info.top =
						rect.top + ( rect.height - image_info.height ) / 2;
				} else {
					image_info.left = Math.max(
						0,
						( canvasW - image_info.width ) / 2
					);
					image_info.top = Math.max(
						0,
						( canvasH - image_info.height ) / 2
					);
				}
				cpbSyncImageRatiosFromPixels( image_info );
			}

			function cpbApplyImageBoxAngle( $box, angle ) {
				var deg = parseFloat( angle ) || 0;
				var $tools = $box.find( '.cpb-image-box-tools' );
				$box.css(
					'transform',
					deg ? 'rotate(' + deg + 'deg)' : ''
				);
				// Keep image tools upright and centered under the box.
				$tools.css(
					'transform',
					deg
						? 'translateX(-50%) rotate(' + -deg + 'deg)'
						: 'translateX(-50%)'
				);
			}

			function cpbApplyTextBoxAngle( $box, angle ) {
				var deg = parseFloat( angle ) || 0;
				$box.css( 'transform', deg ? 'rotate(' + deg + 'deg)' : '' );
				// Keep the rotate handle upright beside the box.
				$box.children( '.cpb-text-box-tools' ).css(
					'transform',
					deg
						? 'translateY(-50%) rotate(' + -deg + 'deg)'
						: 'translateY(-50%)'
				);
			}

			function cpbBindClipartRemoveBgButton( $rmBg, image_info ) {
				var rmBgLock = 0;
				$rmBg.on(
					'mousedown touchstart pointerdown',
					function ( e ) {
						e.stopPropagation();
					}
				);
				$rmBg.on( 'click touchend', function ( e ) {
					e.preventDefault();
					e.stopPropagation();
					var now = Date.now();
					if ( now - rmBgLock < 500 ) {
						return;
					}
					rmBgLock = now;
					cpbRemoveBackgroundFromClipart( image_info, $rmBg );
				} );
			}

			function cpbCreateClipartRemoveBgButton( image_info ) {
				if ( ! cpbIsClipartRemoveBackgroundEnabled() ) {
					return null;
				}
				var removeBgLabel =
					( canvas_info.i18n &&
						canvas_info.i18n.removeBackgroundText ) ||
					'Remove BG';
				var $rmBg = $(
					'<button type="button" class="remove-bg-box-amm" title="' +
						removeBgLabel +
						'" aria-label="' +
						removeBgLabel +
						'"><span class="cpb-remove-bg-chip-label">' +
						removeBgLabel +
						'</span></button>'
				);
				cpbBindClipartRemoveBgButton( $rmBg, image_info );
				return $rmBg;
			}

			function cpbEnsureClipartRemoveBgOnBox( $box, image_info ) {
				if ( ! $box || ! $box.length || ! image_info ) {
					return;
				}
				var $tools = $box.find( '.cpb-image-box-tools' );
				if ( ! $tools.length ) {
					return;
				}
				if ( ! cpbIsClipartRemoveBackgroundEnabled() ) {
					$tools.find( '.remove-bg-box-amm' ).remove();
					return;
				}
				if ( $tools.find( '.remove-bg-box-amm' ).length ) {
					return;
				}
				var $rmBg = cpbCreateClipartRemoveBgButton( image_info );
				if ( $rmBg && $rmBg.length ) {
					$tools.append( $rmBg );
				}
			}

			function cpbRefreshAllClipartRemoveBgControls() {
				if ( ! cpbIsClipartRemoveBackgroundEnabled() ) {
					return;
				}
				container.find( '.imageBoxDR' ).each( function () {
					var id = this.id;
					if ( ! id || ! images[ id ] ) {
						return;
					}
					cpbEnsureClipartRemoveBgOnBox( $( this ), images[ id ] );
				} );
			}

			function cpbWireImageRotateHandle( $box, image_info ) {
				var $tools = $( '<div class="cpb-image-box-tools"></div>' );
				var $handle = $(
					'<button type="button" class="rotate-box-amm" title="Rotate" aria-label="Rotate"></button>'
				);
				$tools.append( $handle );

				var $rmBg = cpbCreateClipartRemoveBgButton( image_info );
				if ( $rmBg && $rmBg.length ) {
					$tools.append( $rmBg );
				}

				$box.append( $tools );
				cpbApplyImageBoxAngle( $box, image_info.angle || 0 );

				var ns = '.cpbRotate_' + image_info.id;
				var rotating = false;
				var startAngle = 0;
				var pointerStart = 0;

				function pointerAngle( e ) {
					var oe = e.originalEvent || e;
					var touch =
						oe.touches && oe.touches[ 0 ]
							? oe.touches[ 0 ]
							: oe.changedTouches && oe.changedTouches[ 0 ]
							? oe.changedTouches[ 0 ]
							: null;
					var px = touch ? touch.clientX : e.clientX;
					var py = touch ? touch.clientY : e.clientY;
					var off = $box.offset();
					var cx = off.left + $box.outerWidth() / 2;
					var cy = off.top + $box.outerHeight() / 2;
					return ( Math.atan2( py - cy, px - cx ) * 180 ) / Math.PI;
				}

				function redrawRotated() {
					container.trigger( {
						type: 'CanvasPreChange',
						value: image_info,
						on: 'rotateImage',
					} );
					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_filltext( null, null );
					MemeGeneratorAPI.canvas_addimage( null, null );
					container.trigger( {
						type: 'CanvasPostChange',
						value: image_info,
						on: 'rotateImage',
					} );
				}

				$handle.on( 'mousedown touchstart', function ( e ) {
					e.preventDefault();
					e.stopPropagation();
					rotating = true;
					startAngle = parseFloat( image_info.angle ) || 0;
					pointerStart = pointerAngle( e );
					$box.addClass( 'is-rotating' );
					try {
						$box.draggable( 'disable' );
					} catch ( err ) {}
				} );

				$( document ).on(
					'mousemove' + ns + ' touchmove' + ns,
					function ( e ) {
						if ( ! rotating ) {
							return;
						}
						e.preventDefault();
						var next =
							startAngle + ( pointerAngle( e ) - pointerStart );
						while ( next > 180 ) {
							next -= 360;
						}
						while ( next < -180 ) {
							next += 360;
						}
						image_info.angle = Math.round( next * 10 ) / 10;
						cpbApplyImageBoxAngle( $box, image_info.angle );
						redrawRotated();
					}
				);

				$( document ).on(
					'mouseup' + ns + ' touchend' + ns,
					function () {
						if ( ! rotating ) {
							return;
						}
						rotating = false;
						$box.removeClass( 'is-rotating' );
						try {
							$box.draggable( 'enable' );
						} catch ( err ) {}
					}
				);
			}

			/**
			 * Rotate handle for text boxes (same control as images). The angle
			 * is stored on text_info.angle and applied when the text is drawn.
			 */
			function cpbWireTextRotateHandle( $box, text_info ) {
				var $tools = $(
					'<div class="cpb-image-box-tools cpb-text-box-tools"></div>'
				);
				var rotateLabel =
					( canvas_info.i18n && canvas_info.i18n.rotateText ) ||
					'Rotate';
				var $handle = $(
					'<button type="button" class="rotate-box-amm" title="' +
						rotateLabel +
						'" aria-label="' +
						rotateLabel +
						'"></button>'
				);
				$tools.append( $handle );
				$box.append( $tools );
				cpbApplyTextBoxAngle( $box, text_info.angle || 0 );

				var ns = '.cpbRotateText_' + text_info.id_box;
				var rotating = false;
				var startAngle = 0;
				var pointerStart = 0;

				function pointerAngle( e ) {
					var oe = e.originalEvent || e;
					var touch =
						oe.touches && oe.touches[ 0 ]
							? oe.touches[ 0 ]
							: oe.changedTouches && oe.changedTouches[ 0 ]
							? oe.changedTouches[ 0 ]
							: null;
					var px = touch ? touch.clientX : e.clientX;
					var py = touch ? touch.clientY : e.clientY;
					var off = $box.offset();
					var cx = off.left + $box.outerWidth() / 2;
					var cy = off.top + $box.outerHeight() / 2;
					return ( Math.atan2( py - cy, px - cx ) * 180 ) / Math.PI;
				}

				function redrawRotated() {
					container.trigger( {
						type: 'CanvasPreChange',
						value: text_info,
						on: 'rotateText',
					} );
					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_addimage( null, null );
					MemeGeneratorAPI.canvas_filltext( null, null );
					container.trigger( {
						type: 'CanvasPostChange',
						value: text_info,
						on: 'rotateText',
					} );
				}

				$handle.on( 'mousedown touchstart', function ( e ) {
					e.preventDefault();
					e.stopPropagation();
					rotating = true;
					startAngle = parseFloat( text_info.angle ) || 0;
					pointerStart = pointerAngle( e );
					$box.addClass( 'is-rotating' );
					try {
						$box.draggable( 'disable' );
					} catch ( err ) {}
				} );

				$( document ).on(
					'mousemove' + ns + ' touchmove' + ns,
					function ( e ) {
						if ( ! rotating ) {
							return;
						}
						e.preventDefault();
						var next =
							startAngle + ( pointerAngle( e ) - pointerStart );
						while ( next > 180 ) {
							next -= 360;
						}
						while ( next < -180 ) {
							next += 360;
						}
						// Snap to straight angles within 3 degrees.
						var snapped = Math.round( next / 90 ) * 90;
						if ( Math.abs( next - snapped ) < 3 ) {
							next = snapped;
						}
						text_info.angle = Math.round( next * 10 ) / 10;
						cpbApplyTextBoxAngle( $box, text_info.angle );
						redrawRotated();
					}
				);

				$( document ).on(
					'mouseup' + ns + ' touchend' + ns,
					function () {
						if ( ! rotating ) {
							return;
						}
						rotating = false;
						$box.removeClass( 'is-rotating' );
						try {
							$box.draggable( 'enable' );
						} catch ( err ) {}
					}
				);
			}

			var memeGeneratorData = {
				originalImage: null,
				memeGenerator: 0,
				text: 0,
			};
			/* --- MemeGenerator: canvas draw API & layer state --- */
			var MemeGenerator = {};
			MemeGenerator = {
				get_pointOptions: function () {
					return pointOptions;
				},
				get_brushesPoints: function () {
					return brushespoints;
				},
				get_texts: function () {
					return texts;
				},
				get_texts_class: function () {
					return '.amm-text';
				},
				get_images_class: function () {
					return '.imageBoxDR';
				},
				get_images: function () {
					return images;
				},
				set_images: function ( images_arg ) {
					images = images_arg;
				},
				get_text_id: function ( delta ) {
					return 'text_' + canvas_info.id + '_' + delta;
				},
				get_text: function ( delta ) {
					return texts[ 'text_' + canvas_info.id + '_' + delta ];
				},
				set_text: function ( text_info ) {
					texts[ 'text_' + canvas_info.id + '_' + text_info.delta ] =
						text_info;
				},
				set_texts: function ( texts_arg ) {
					texts = texts_arg;
				},
				get_canvas_info: function () {
					return canvas_info;
				},
				set_canvas_info: function ( canvas_info_arg ) {
					canvas_info = canvas_info_arg;
				},
				is_responsive: function () {
					return $( window ).width() <= 800;
				},
				is_parent_mobile_screen: function () {
					return container.width() <= 800;
				},
				focusout: function () {
					container.find( 'textarea' ).blur();
				},
				find_highest_ZIndex: function () {
					return Math.max.apply(
						null,
						$.map( $( 'body *' ), function ( e, n ) {
							if ( $( e ).css( 'position' ) != 'static' )
								return parseInt( $( e ).css( 'z-index' ) ) || 1;
						} )
					);
				},
			};

			window.onload = function () { };

			function initialize() {
				canvas_info.canvas = container.find( selectors.ammCanvas );
				canvas_info.ctx = canvas_info.canvas
					.get( 0 )
					.getContext( '2d' );
				cpbSetRemoveBackgroundVisible( true );
				container.find( '.wrapper_select_image_amm:first' ).click();
			}

			var lastPoint;

			/* --- Section 3: text boxes & primary canvas UI events --- */
			container.on( 'click', '.add_textbox', function ( event ) {
				event.preventDefault();

				var text_info = {
					toUpperCase: !!(
						cpbpwc.data &&
						cpbpwc.data.settings &&
						( cpbpwc.data.settings.text_uppercase == 1 ||
							cpbpwc.data.settings.text_uppercase === '1' ||
							cpbpwc.data.settings.text_uppercase === 'yes' )
					),
					id: null,
					id_box: null,
					delta: null,
					zIndex: 0,
					ratioWidth: Math.min(
						1,
						300 /
							( container.find( selectors.ammCanvas ).width() ||
								1 )
					),
					ratioHeight:
						canvas_info.height_div / canvas_info.final_height,
					ratioLeft: 0,
					ratioTop: 0,
					text: '',
					shadowColor: 'transparent',
					shadowBlur: 0,
					textColor: MemeGeneratorTheme.pickPaletteColor(
						'#000000',
						0
					),
					textAlign: 'center',
					strokeColor: MemeGeneratorTheme.pickPaletteColor(
						'#000000',
						1
					),
					lineWidth: 3,
					fontStyle: 'normal',
					fontVariant: 'normal',
					fontWeight: 'bold',
					// Store's first configured font; Impact only when none are set.
					fontFamily:
						( typeof cpbpwc !== 'undefined' &&
							cpbpwc.data &&
							cpbpwc.data.fonts &&
							cpbpwc.data.fonts[ 0 ] ) ||
						'impact',
					fontSize: 50,
					inputFontSize: 50,
					lockFontSize: false,
					top: 0,
					left: 0,
					heigth: 0,
					width: 0,
					placeholder: canvas_info.i18n.enterTextText,
					elementChanged: null,
					event: null,
					isNew: true,
					getParent: function () {
						return $( '.wrapper-text[delta="' + this.delta + '"]' );
					},
					getParentClass: function () {
						return '.wrapper-text[delta="' + this.delta + '"]';
					},
					getInfo: function () {
						return '';
					},
					clone: function () {
						var obj = this;
						var copiedObject = {};
						jQuery.extend( copiedObject, obj );
						return copiedObject;
					},
				};
				var delta = texts.length;

				$.each( texts.keys, function ( index, id ) {
					if ( texts[ id ] == null ) {
						var splited = id.split( '_', '' );
						delta = splited[ splited.length - 1 ];
					}
				} );

				text_info.id = 'text_' + canvas_info.id + '_' + delta;
				text_info.id_box = 'boxDR_' + canvas_info.id + '_' + delta;
				text_info.delta = delta;
				if ( ! text_info.zIndex ) {
					text_info.zIndex = cpbNextLayerZIndex();
				}
				canvas_info.alterTextInfo( text_info );

				var style = '';
				var canvasWidth = container
					.find( selectors.ammCanvas )
					.outerWidth();
				var canvasHeight = container
					.find( selectors.ammCanvas )
					.outerHeight();
				var boxWidth = canvasWidth * text_info.ratioWidth;
				var boxHeight = canvasHeight * text_info.ratioHeight;
				var left = ( canvasWidth - boxWidth ) / 2;
				var top = ( canvasHeight - boxHeight ) / 2;
				if ( delta == 0 )
					text_info.placeholder = canvas_info.i18n.topText;
				if ( delta == 1 ) {
					text_info.placeholder = canvas_info.i18n.bottomText;
				}
				text_info.ratioLeft = left / canvasWidth;
				text_info.ratioTop = top / canvasHeight;
				style = '';
				texts[ text_info.id ] = text_info;

				var textarea = MemeGeneratorTheme.wrapper_text( text_info );
				container.find( '.amm-text-boxes' ).append( textarea );

				var boxDR = $(
					'<div id="' +
						text_info.id_box +
						'"' +
						style +
						' font="20px Arial" class="boxDR"></div>'
				);
				var delete_box = $(
					'<button href="#" class="delete-box-amm delete-text-boxes"></button>'
				);
				boxDR.append( delete_box );
				cpbWireTextRotateHandle( boxDR, text_info );

				delete_box.on( 'click tap touchstart', function () {
					container
						.find( '#' + text_info.id )
						.closest( '.wrapper-text' )
						.remove();

					container
						.find( '#' + text_info.id_box )
						.resizable( 'destroy' )
						.draggable( 'destroy' )
						.remove();

					texts[ text_info.id ] = null;
					container.trigger( {
						type: 'CanvasPreChange',
						value: canvas_info.img,
						on: 'fillText',
					} );

					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_addimage( null, null );
					MemeGeneratorAPI.canvas_filltext( null, null );
					container.trigger( {
						type: 'CanvasPostChange',
						value: canvas_info.img,
						on: 'fillText',
					} );
				} );

				container.find( '.wrapper_canvas' ).prepend( boxDR );

				container
					.find( '#' + text_info.id_box )
					.draggable( {
						containment: container.find( selectors.wrapperCanvas ),
						refreshPositionsType: true,
						create: function ( event, ui ) { },
						start: function ( event, ui ) { },
						drag: function ( event, ui ) {
							container.trigger( {
								type: 'CanvasPreChange',
								value: {
									ui: ui,
									delta: delta,
									this: $( this ),
								},
								on: 'dragText',
							} );

							MemeGeneratorAPI.canvas_reset( canvas_info.img );
							MemeGeneratorAPI.drawBrushesPoints();
							MemeGeneratorAPI.canvas_addimage( null, null );
							MemeGeneratorAPI.canvas_filltext(
								ui,
								$( this ).attr( 'id' )
							);

							container.trigger( {
								type: 'CanvasPostChange',
								value: {
									ui: ui,
									delta: delta,
									this: $( this ),
								},
								on: 'dragText',
							} );
						},
						stop: function ( event, ui ) { },
					} )
					.resizable( {
						handles: 'all',
						resize: function ( event, ui ) {
							var idResize = MemeGenerator.get_text_id( delta );
							if ( texts[ idResize ] ) {
								texts[ idResize ].lockFontSize = false;
							}
							container.trigger( {
								type: 'CanvasPreChange',
								value: {
									ui: ui,
									delta: delta,
									this: $( this ),
								},
								on: 'resizeText',
							} );

							MemeGeneratorAPI.canvas_reset( canvas_info.img );
							MemeGeneratorAPI.drawBrushesPoints();
							MemeGeneratorAPI.canvas_addimage( null, null );
							MemeGeneratorAPI.canvas_filltext(
								ui,
								$( this ).attr( 'id' )
							);

							container.trigger( {
								type: 'CanvasPostChange',
								value: {
									ui: ui,
									delta: delta,
									this: $( this ),
								},
								on: 'resizeText',
							} );
						},
						containment: container.find( selectors.wrapperCanvas ),
						minHeight: 50,
						minWidth: 50,
					} )
					.css( {
						border: '1px dashed white',
						position: 'absolute',
						width: boxWidth + 'px',
						height: boxHeight + 'px',
						left: left + 'px',
						top: top + 'px',
					} );

				cpbRedrawCanvasLayers();
				$( window ).resize();
			} );

			container.on( 'click', '.btn', function ( event ) {
				var sel = $( this ).attr( 'target_element_triggered' );
				if ( ! $( event.target ).is( sel ) ) {
					if ( $( this ).hasClass( 'trigger-element' ) )
						container
							.find(
								$( this ).attr( 'target_element_triggered' )
							)
							.click();
				} else {
				}
			} );

			$( '#amm-preview-responsive' ).click( function ( event ) {
				if ( $( '.boxDR, .imageBoxDR' ).hasClass( 'ForceHide' ) ) {
					$( this ).removeClass( 'active' );
					$( '.boxDR, .imageBoxDR' ).removeClass( 'ForceHide' );
				} else {
					$( this ).addClass( 'active' );
					$( '.boxDR, .imageBoxDR' ).addClass( 'ForceHide' );
				}
			} );

			$( window ).resize( function ( event ) {
				if ( event.target == window ) {
					cpbRepositionCanvasOverlays();
					clearTimeout( cpbCanvasLayoutResizeTimer );
					cpbCanvasLayoutResizeTimer = setTimeout( function () {
						var isFs = container
							.find( selectors.wrapperMain )
							.hasClass( 'is-fullscreen' );
						cpbUpdateCanvasDimensions( isFs );
					}, 150 );
				}
			} );

			container.on(
				'keyup input',
				'.wrapper-text .amm-text',
				function ( event ) {
					var $ta = $( this );
					var charLim = cpbGetTextCharacterLimit();
					if ( charLim > 0 ) {
						var val = $ta.val() || '';
						if ( val.length > charLim ) {
							val = val.substring( 0, charLim );
							$ta.val( val );
						}
					}
					var delta = $ta.closest( '.wrapper-text' ).attr( 'delta' );
					var id = 'text_' + canvas_info.id + '_' + delta;
					texts[ id ].event = event;
					texts[ id ].text = $( '#' + texts[ id ].id ).val();
					container.trigger( {
						type: 'CanvasPreChange',
						value: delta,
						on: 'fillText',
					} );

					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_addimage( null, null );
					MemeGeneratorAPI.canvas_filltext( null, null );
					container.trigger( {
						type: 'CanvasPostChange',
						value: delta,
						on: 'fillText',
					} );
				}
			);

			function cpbpwcGetUserUploadClipartPrice() {
				if ( typeof cpbpwc === 'undefined' || ! cpbpwc.data ) return 0;

				var price = parseFloat( cpbpwc.data.user_upload_clipart_price );
				return isNaN( price ) || price < 0 ? 0 : price;
			}

			function cpbpwcApplyUserUploadBackgroundPrice() {
				if (
					typeof window.cpbpwcPricing !== 'undefined' &&
					window.cpbpwcPricing
				)
					return;
				if ( typeof cpbpwc === 'undefined' || ! cpbpwc.data ) return;

				var price = parseFloat( cpbpwc.data.user_upload_bg_price );
				if ( isNaN( price ) || price <= 0 ) return;

				var $priceEl = jQuery( '.cpbpwc-price' );
				if ( ! $priceEl.length ) return;

				var currentPrice = parseFloat( $priceEl.attr( 'data-price' ) );
				if ( isNaN( currentPrice ) ) currentPrice = 0;

				var $input = jQuery(
					'input[type="hidden"][name="cpbpwc_pricing"]'
				);
				var lastPrice = $input.length
					? parseFloat( $input.attr( 'data-last-user-bg-price' ) )
					: 0;
				if ( isNaN( lastPrice ) ) lastPrice = 0;

				var newPrice = currentPrice - lastPrice + price;
				if ( $input.length === 0 ) {
					$input = jQuery( '<input>', {
						type: 'hidden',
						name: 'cpbpwc_pricing',
						value: newPrice,
						class: 'cpbpwc-pricing',
						'data-last-user-bg-price': price,
					} );
					jQuery( 'body' ).append( $input );
				} else {
					$input.val( newPrice );
					$input.attr( 'data-last-user-bg-price', price );
				}
				$priceEl.attr( 'data-price', newPrice );
				$priceEl.text( '' + newPrice );
			}

			function amm_add_image( event ) {
				window.cpbpwc_is_user_clipart_upload = true;

				var image_info = new ImageInfo();
				image_info.img = new Image();

				var reader = new FileReader();

				reader.onload = function ( event ) {
					image_info.img.src = event.target.result;
					amm_add_image_load( image_info );
				};

				reader.readAsDataURL( this.files[ 0 ] );
			}

			function amm_canvas_refresh() {}

			function cpbGetClipartImageLimit() {
				var settings =
					typeof cpbpwc !== 'undefined' &&
					cpbpwc.data &&
					cpbpwc.data.settings
						? cpbpwc.data.settings
						: {};
				var lim = parseInt( settings.clipart_image_limit, 10 );
				return isNaN( lim ) || lim < 0 ? 0 : lim;
			}

			function cpbGetTextCharacterLimit() {
				var settings =
					typeof cpbpwc !== 'undefined' &&
					cpbpwc.data &&
					cpbpwc.data.settings
						? cpbpwc.data.settings
						: {};
				var lim = parseInt( settings.text_character_limit, 10 );
				return isNaN( lim ) || lim < 0 ? 0 : lim;
			}

			function cpbCountUserClipartUploads() {
				var count = 0;
				for ( var key in images ) {
					if ( ! Object.prototype.hasOwnProperty.call( images, key ) ) {
						continue;
					}
					var info = images[ key ];
					if (
						info &&
						info.img &&
						info.img._cpbpwcUserClipartUpload
					) {
						count++;
					}
				}
				return count;
			}

			function cpbCanAddMoreClipartImages() {
				var lim = cpbGetClipartImageLimit();
				if ( ! lim ) {
					return true;
				}
				return cpbCountUserClipartUploads() < lim;
			}

			function cpbNotifyClipartImageLimit() {
				var msg =
					( canvas_info.i18n &&
						canvas_info.i18n.clipartImageLimitText ) ||
					( typeof cpbpwc !== 'undefined' &&
						cpbpwc.i18n &&
						cpbpwc.i18n.clipartImageLimitText ) ||
					'You have reached the maximum number of images allowed.';
				if ( typeof cpbpwcShowNotification === 'function' ) {
					cpbpwcShowNotification( msg );
				} else {
					window.alert( msg );
				}
			}

			function amm_add_image_load( image_info ) {
				if (
					! image_info._cpbpwcRestored &&
					! cpbCanAddMoreClipartImages()
				) {
					cpbNotifyClipartImageLimit();
					window.cpbpwc_is_ai_upload = false;
					window.cpbpwc_is_user_clipart_upload = false;
					return;
				}
				if (
					window.cpbpwc_is_ai_upload &&
					typeof cpbpwc !== 'undefined' &&
					cpbpwc.data &&
					typeof cpbpwc.data.ai_clipart_price !== 'undefined'
				) {
					image_info.img._cpbpwcLineType = 'ai';
					var aiPrice = parseFloat( cpbpwc.data.ai_clipart_price );
					if ( ! isNaN( aiPrice ) && aiPrice > 0 ) {
						image_info.img.price = aiPrice;
					}
					image_info.img.title = 'AI artwork';
					image_info.img.alt = 'AI artwork';
					window.cpbpwc_is_ai_upload = false;
				} else if ( window.cpbpwc_is_user_clipart_upload ) {
					image_info.img._cpbpwcLineType = 'user_clipart';
					image_info.img._cpbpwcUserClipartUpload = true;
					var uploadClipPrice = cpbpwcGetUserUploadClipartPrice();
					if ( uploadClipPrice > 0 ) {
						image_info.img.price = uploadClipPrice;
					}
					window.cpbpwc_is_user_clipart_upload = false;
				}
				image_info.id =
					'imageBoxDR' + '_' + canvas_info.id + '_' + images.length;
				image_info.delta = images.length;
				if ( ! image_info.zIndex ) {
					image_info.zIndex = cpbNextLayerZIndex();
				}
				images[ image_info.id ] = image_info;

				image_info.img.onload = function () {
					if ( ! image_info._cpbpwcRestored ) {
						cpbInitMergeImagePlacement( image_info );
					}

					container.trigger( {
						type: 'CanvasPreChange',
						value: image_info.img,
						on: 'addImage',
					} );

					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_addimage( null, null );
					MemeGeneratorAPI.canvas_filltext( null, null );
					container.trigger( {
						type: 'CanvasPostChange',
						value: image_info.img,
						on: 'addImage',
					} );

					if (
						! image_info._cpbpwcSkipPrice &&
						typeof image_info.img.price !== 'undefined'
					) {
						var addPrice = parseFloat( image_info.img.price );
						if ( ! isNaN( addPrice ) && addPrice !== 0 ) {
							var $priceEl = jQuery( '.cpbpwc-price' );
							if ( $priceEl.length ) {
								var currentPrice = parseFloat(
									$priceEl.attr( 'data-price' )
								);
								if ( isNaN( currentPrice ) ) currentPrice = 0;

								var newPrice = currentPrice + addPrice;
								$priceEl.attr( 'data-price', newPrice );
								$priceEl.text( '' + newPrice );

								var $pricingInput = jQuery(
									'input[type="hidden"][name="cpbpwc_pricing"]'
								);
								if ( $pricingInput.length ) {
									$pricingInput.val( newPrice );
								}
							}
						}
					}

					var lineType = image_info.img._cpbpwcLineType || 'clipart';
					var imageBoxDR = $(
						'<div id="' +
							image_info.id +
							'" class="imageBoxDR" data-cpbpwc-line-type="' +
							lineType +
							'" data-cpbpwc-line-src="' +
							( image_info.img.src || '' ).replace( /"/g, '' ) +
							'"></div>'
					);
					var delete_box = $(
						`<button type="button" class="delete-box-amm delete-pr-merge-image" data-price="${ image_info.img.price }"></button>`
					);
					imageBoxDR.append( delete_box );
					cpbWireImageRotateHandle( imageBoxDR, image_info );

					delete_box.on( 'click tap touchstart', function () {
						var price = jQuery( this ).data( 'price' );
						var currencySymbol = jQuery(
							'.woocommerce-Price-amount'
						)
							.find( '.woocommerce-Price-currencySymbol' )
							.html();
						var currencyAndSymbol = jQuery(
							'.entry-summary .woocommerce-Price-amount bdi'
						).text();
						var currentPrice = currencyAndSymbol.replace(
							currencySymbol,
							''
						);
						currentPrice = parseFloat( currentPrice );
						price = parseFloat( price );

						var newPrice = currentPrice - price;
						var $input = jQuery(
							'input[type="hidden"][name="cpbpwc_pricing"]'
						);
						if ( $input.length === 0 ) {
							$input = jQuery( '<input>', {
								type: 'hidden',
								name: 'cpbpwc_pricing',
								value: newPrice,
								class: 'cpbpwc-pricing',
							} );
							jQuery( 'body' ).append( $input );
						} else {
							$input.val( newPrice );
							$input.addClass( 'cpbpwc-pricing' );
						}
						jQuery(
							'.entry-summary .woocommerce-Price-amount bdi'
						).text( `${ currencySymbol } ${ newPrice }` );

						container
							.find( '#' + image_info.id )
							.resizable( 'destroy' )
							.draggable( 'destroy' )
							.remove();

						delete images[ image_info.id ];
						container.trigger( {
							type: 'CanvasPreChange',
							value: canvas_info.img,
							on: 'deleteMergeImage',
						} );

						MemeGeneratorAPI.canvas_reset( canvas_info.img );
						MemeGeneratorAPI.drawBrushesPoints();
						MemeGeneratorAPI.canvas_addimage( null, null );
						MemeGeneratorAPI.canvas_filltext( null, null );
						container.trigger( {
							type: 'CanvasPostChange',
							value: canvas_info.img,
							on: 'deleteMergeImage',
						} );
					} );

					container.find( '.wrapper_canvas' ).prepend( imageBoxDR );

					var restrictionRect = getRestrictionRectPx();
					if ( restrictionRect ) {
						var maxLeft = Math.max(
							restrictionRect.left,
							restrictionRect.right - image_info.width
						);
						var maxTop = Math.max(
							restrictionRect.top,
							restrictionRect.bottom - image_info.height
						);
						image_info.left = Math.max(
							restrictionRect.left,
							Math.min( maxLeft, image_info.left )
						);
						image_info.top = Math.max(
							restrictionRect.top,
							Math.min( maxTop, image_info.top )
						);
					}

					var canvasW =
						container.find( selectors.ammCanvas ).width() || 1;
					var canvasH =
						container.find( selectors.ammCanvas ).height() || 1;
					if ( image_info._cpbpwcRestored ) {
						var canvasWr =
							container.find( selectors.ammCanvas ).width() || 1;
						var canvasHr =
							container.find( selectors.ammCanvas ).height() || 1;
						image_info.width =
							( image_info.ratioWidth || 0 ) *
								( canvas_info.final_width || canvasWr ) ||
							image_info.width;
						image_info.height =
							( image_info.ratioHeight || 0 ) *
								( canvas_info.final_height || canvasHr ) ||
							image_info.height;
						image_info.left =
							( image_info.ratioLeft || 0 ) * canvasWr;
						image_info.top =
							( image_info.ratioTop || 0 ) * canvasHr;
					} else {
						cpbSyncImageRatiosFromPixels( image_info );
					}
					cpbSyncWrapperToCanvasDisplay();
					var boxPx = cpbImageBoxPixelsFromRatios( image_info );
					image_info.left = boxPx.left;
					image_info.top = boxPx.top;
					image_info.width = boxPx.width;
					image_info.height = boxPx.height;
					container.find( '#' + image_info.id ).css( {
						border: '1px dashed white',
						position: 'absolute',
						width: image_info.width + 'px',
						height: image_info.height + 'px',
						left: image_info.left + 'px',
						top: image_info.top + 'px',
					} );
					cpbApplyImageBoxAngle(
						container.find( '#' + image_info.id ),
						image_info.angle
					);

					container.trigger( {
						type: 'CanvasPreChange',
						value: image_info.img,
						on: 'repositionAddedImage',
					} );

					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_addimage( null, null );
					MemeGeneratorAPI.canvas_filltext( null, null );
					container.trigger( {
						type: 'CanvasPostChange',
						value: image_info.img,
						on: 'repositionAddedImage',
					} );

					container
						.find( '#' + image_info.id )
						.draggable( {
							containment: container.find(
								selectors.wrapperCanvas
							),
							refreshPositions: true,
							create: function ( event, ui ) {
								jQuery.ajax( {
									url: cpbpwc.data.ajaxurl,
									method: 'POST',
									data: {
										action: 'cpbpwc-upload-builder',
										image: image_info.img.src,
										token: cpbpwc.data.token,
										product_id: cpbpwc.data && cpbpwc.data.product_id ? cpbpwc.data.product_id : 0,
										line_type: image_info.img._cpbpwcLineType || ( image_info.img._cpbpwcUserClipartUpload ? 'user_clipart' : 'clipart' ),
									},
									success: function () { },
									error: function () { },
								} );
							},
							drag: function ( event, ui ) {
								clampUiToRestriction( ui, $( this ) );
								container.trigger( {
									type: 'CanvasPreChange',
									value: {
										ui: ui,
										delta: image_info.delta,
										this: $( this ),
									},
									on: 'dragImage',
								} );

								MemeGeneratorAPI.canvas_reset(
									canvas_info.img
								);
								cpbRepaintDesignLayers(
									ui,
									$( this ).attr( 'id' )
								);

								container.trigger( {
									type: 'CanvasPostChange',
									value: {
										ui: ui,
										delta: image_info.delta,
										this: $( this ),
									},
									on: 'dragImage',
								} );
							},
							stop: function ( event, ui ) {
								clampUiToRestriction( ui, $( this ) );
								MemeGeneratorAPI.canvas_reset(
									canvas_info.img
								);
								cpbRepaintDesignLayers(
									ui,
									$( this ).attr( 'id' )
								);
							},
						} )
						.resizable( {
							handles: 'all',
							aspectRatio: image_info.width / image_info.height,
							resize: function ( event, ui ) {
								cpbClampImageResizeToRestriction( ui );
								container.trigger( {
									type: 'CanvasPreChange',
									value: {
										ui: ui,
										delta: image_info.delta,
										this: $( this ),
									},
									on: 'resizeImage',
								} );

								MemeGeneratorAPI.canvas_reset(
									canvas_info.img
								);
								cpbRepaintDesignLayers(
									ui,
									$( this ).attr( 'id' )
								);

								container.trigger( {
									type: 'CanvasPostChange',
									value: {
										ui: ui,
										delta: image_info.delta,
										this: $( this ),
									},
									on: 'resizeImage',
								} );
							},
							stop: function ( event, ui ) {
								cpbClampImageResizeToRestriction( ui );
								clampUiToRestriction( ui, $( this ) );
								$( this ).css( {
									width: ui.size.width + 'px',
									height: ui.size.height + 'px',
									left: ui.position.left + 'px',
									top: ui.position.top + 'px',
								} );
								MemeGeneratorAPI.canvas_reset(
									canvas_info.img
								);
								cpbRepaintDesignLayers(
									ui,
									$( this ).attr( 'id' )
								);
							},
							containment: container.find(
								selectors.wrapperCanvas
							),
							minHeight: 50,
							minWidth: 50,
						} )
						.css( {
							border: '1px dashed white',
							position: 'absolute',
							width: image_info.width + 'px',
							height: image_info.height + 'px',
						} );
					cpbApplyImageBoxAngle(
						container.find( '#' + image_info.id ),
						image_info.angle
					);

					$( window ).resize();
				};
			}

			container.find( '.amm-addImage' ).change( amm_add_image );

			container.find( '.reset_meme' ).click( function ( event ) {
				event.preventDefault();
				container
					.find( '.wrapper_select_image_amm.SI_amm_selected' )
					.first()
					.removeData( 'cpbMultiView' );

				MemeGeneratorAPI.canvas_reset( canvas_info.img );
				brushespoints.reset();
				texts.reset();
				images.reset();
			} );

			container.on(
				'click',
				'.wrapper-select-merge-image-amm',
				function ( event ) {
					// The Variations Grid picks variations itself; nudging the
					// add-to-cart button there would open Batch Designs instead.
					if (
						jQuery( '.single_add_to_cart_button' ).hasClass(
							'wc-variation-selection-needed'
						) &&
						! jQuery( '#cpbpwc-variations-grid' ).length
					) {
						jQuery( '.single_add_to_cart_button' ).click();
					} else {
						var price = jQuery( this )
							.find( 'img' )
							.data( 'price' );
						var currencySymbol = jQuery(
							'.woocommerce-Price-amount'
						)
							.find( '.woocommerce-Price-currencySymbol' )
							.html();
						var currencyAndSymbol = jQuery(
							'.entry-summary .woocommerce-Price-amount bdi'
						).text();
						var currentPrice = currencyAndSymbol.replace(
							currencySymbol,
							''
						);
						currentPrice = parseFloat( currentPrice );
						price = parseFloat( price );

						var newPrice = currentPrice + price;
						var $input = jQuery(
							'input[type="hidden"][name="cpbpwc_pricing"]'
						);
						if ( $input.length === 0 ) {
							$input = jQuery( '<input>', {
								type: 'hidden',
								name: 'cpbpwc_pricing',
								value: newPrice,
								class: 'cpbpwc-pricing',
							} );
							jQuery( 'body' ).append( $input );
						} else {
							$input.val( newPrice );
							$input.addClass( 'cpbpwc-pricing' );
						}
						jQuery(
							'.entry-summary .woocommerce-Price-amount bdi'
						).text( `${ currencySymbol } ${ newPrice }` );
					}
					container
						.find( '.wrapper-amm-hover-title-merge-images' )
						.text( $( this ).find( 'img' ).attr( 'title' ) );

					container.find( '*' ).removeClass( 'SI_amm_mi_selected' );
					$( this ).addClass( 'SI_amm_mi_selected' );

					var image_info = new ImageInfo();
					image_info.img = new Image();
					image_info.img.src = $( this ).find( 'img' ).attr( 'src' );
					image_info.img.price = $( this )
						.find( 'img' )
						.data( 'price' );
					if (
						/^([\w]+\:)?\/\//.test( canvas_info.img.src ) &&
						canvas_info.img.src.indexOf( location.host ) === -1
					) {
						image_info.img.crossOrigin = 'anonymous';
					}
					amm_add_image_load( image_info );
				}
			);

			var cpbGetActiveViewPrice = function ( $wrap ) {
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
				} catch ( e ) { }
				return basePrice;
			};

			var cpbApplyVariationPriceDelta = function ( newPrice ) {
				newPrice = parseFloat( newPrice );
				if ( isNaN( newPrice ) ) {
					newPrice = 0;
				}
				if (
					typeof window.cpbpwcPricing !== 'undefined' &&
					window.cpbpwcPricing
				) {
					var $selectedWrap = container
						.find( '.wrapper_select_image_amm.SI_amm_selected' )
						.first();
					if ( ! $selectedWrap.length ) {
						return;
					}
					if (
						typeof window.cpbpwcApplyBackgroundPricing ===
						'function'
					) {
						window.cpbpwcApplyBackgroundPricing(
							$selectedWrap,
							null,
							newPrice,
							false
						);

						return;
					}
					if (
						typeof window.cpbpwcPricing
							.setSingleCanvasBackgroundPrice === 'function'
					) {
						window.cpbpwcPricing.setSingleCanvasBackgroundPrice(
							'template_' + $selectedWrap.index(),
							newPrice
						);
					}
					return;
				}

				var currencySymbol = jQuery( '.woocommerce-Price-amount' )
					.find( '.woocommerce-Price-currencySymbol' )
					.html();
				var currencyAndSymbol = jQuery(
					'.entry-summary .woocommerce-Price-amount bdi'
				).text();
				var currentPrice = parseFloat(
					currencyAndSymbol.replace( currencySymbol, '' )
				);
				if ( isNaN( currentPrice ) ) {
					currentPrice = 0;
				}

				var $input = jQuery(
					'input[type="hidden"][name="cpbpwc_pricing"]'
				);
				var lastPrice = $input.length
					? parseFloat( $input.attr( 'data-last-variation-price' ) )
					: 0;
				if ( isNaN( lastPrice ) ) {
					lastPrice = 0;
				}

				var newTotal = currentPrice - lastPrice + newPrice;
				if ( $input.length === 0 ) {
					$input = jQuery( '<input>', {
						type: 'hidden',
						name: 'cpbpwc_pricing',
						value: newTotal,
						class: 'cpbpwc-pricing',
						'data-last-variation-price': newPrice,
					} );
					jQuery( 'body' ).append( $input );
				} else {
					$input.val( newTotal );
					$input.attr( 'data-last-variation-price', newPrice );
				}
				jQuery( '.entry-summary .woocommerce-Price-amount bdi' ).text(
					`${ currencySymbol } ${ newTotal }`
				);
			};

			var cpbGetFormVariationId = function () {
				var $form = jQuery( 'form.variations_form, form.cart' ).first();
				var vid = parseInt(
					$form.find( 'input[name="variation_id"]' ).val(),
					10
				);
				return isNaN( vid ) ? 0 : vid;
			};

			var cpbGetFormSelectedAttributes = function () {
				var attrs = {};
				var $form = jQuery( 'form.variations_form' ).first();
				if ( ! $form.length ) {
					return attrs;
				}
				$form.find( '[name^="attribute_"]' ).each( function () {
					var $el = jQuery( this );
					var name = $el.attr( 'name' );
					if ( ! name ) {
						return;
					}
					var val = $el.val();
					if ( val && String( val ).length ) {
						attrs[ name ] = String( val );
					}
				} );
				return attrs;
			};

			var cpbGetProductVariationsData = function () {
				var $form = jQuery( 'form.variations_form' ).first();
				if ( ! $form.length ) {
					return [];
				}
				var raw = $form.attr( 'data-product_variations' );
				if ( ! raw || raw === 'false' ) {
					return [];
				}
				try {
					var parsed = JSON.parse( raw );
					return Array.isArray( parsed ) ? parsed : [];
				} catch ( e ) {
					return [];
				}
			};

			var cpbGetVariationIdsMatchingAttributes = function ( selectedAttrs ) {
				if ( ! selectedAttrs ) {
					return [];
				}
				var keys = Object.keys( selectedAttrs );
				if ( ! keys.length ) {
					return [];
				}
				var variations = cpbGetProductVariationsData();
				if ( ! variations.length ) {
					return [];
				}
				var ids = [];
				for ( var vi = 0; vi < variations.length; vi++ ) {
					var variation = variations[ vi ];
					if ( ! variation || ! variation.variation_id ) {
						continue;
					}
					var varAttrs = variation.attributes || {};
					var matches = true;
					for ( var ki = 0; ki < keys.length; ki++ ) {
						var key = keys[ ki ];
						var selected = selectedAttrs[ key ];
						if ( ! selected ) {
							continue;
						}
						if (
							Object.prototype.hasOwnProperty.call(
								varAttrs,
								key
							) &&
							varAttrs[ key ] !== '' &&
							varAttrs[ key ] !== selected
						) {
							matches = false;
							break;
						}
					}
					if ( matches ) {
						ids.push( parseInt( variation.variation_id, 10 ) );
					}
				}
				return ids;
			};

			var cpbResolveVariationFilterIds = function ( forcedVariationId ) {
				var variationId = 0;
				if (
					typeof forcedVariationId !== 'undefined' &&
					forcedVariationId !== null
				) {
					variationId = parseInt( forcedVariationId, 10 );
				} else {
					variationId = cpbGetFormVariationId();
				}
				if ( ! isNaN( variationId ) && variationId > 0 ) {
					return [ variationId ];
				}
				return cpbGetVariationIdsMatchingAttributes(
					cpbGetFormSelectedAttributes()
				);
			};

			var cpbViewsHaveVariationMappings = function ( views ) {
				if ( ! views || ! views.length ) {
					return false;
				}
				for ( var mi = 0; mi < views.length; mi++ ) {
					// An empty list means "no variation picked" = shown for all.
					if (
						views[ mi ] &&
						Array.isArray( views[ mi ].variations ) &&
						views[ mi ].variations.length
					) {
						return true;
					}
				}
				return false;
			};

			var cpbAnyThumbnailHasVariationMappings = function () {
				var found = false;
				container.find( '.wrapper_select_image_amm' ).each( function () {
					var enc = jQuery( this ).attr( 'data-cpb-views' );
					if ( ! enc ) {
						return;
					}
					try {
						if (
							cpbViewsHaveVariationMappings(
								JSON.parse( decodeURIComponent( enc ) )
							)
						) {
							found = true;
							return false;
						}
					} catch ( e ) {}
				} );
				return found;
			};

			var cpbViewMatchesFilterIds = function ( view, filterIds, strict ) {
				if ( ! filterIds || ! filterIds.length ) {
					return true;
				}
				if (
					! view ||
					! Object.prototype.hasOwnProperty.call( view, 'variations' )
				) {
					return ! strict;
				}
				if ( ! Array.isArray( view.variations ) ) {
					return false;
				}
				if ( ! view.variations.length ) {
					// Saved with no variation ticked: the view is for every variation
					// (same rule as cpbpwc_selected_canvas_price() on the server).
					return true;
				}
				for ( var i = 0; i < view.variations.length; i++ ) {
					var vid = parseInt( view.variations[ i ], 10 );
					if ( filterIds.indexOf( vid ) !== -1 ) {
						return true;
					}
				}
				return false;
			};

			var cpbViewAllowsVariation = function ( view, filterIds ) {
				return cpbViewMatchesFilterIds( view, filterIds, false );
			};

			var cpbFilterViewsByVariation = function ( views, filterIds ) {
				if ( ! views || ! views.length || ! filterIds || ! filterIds.length ) {
					return views || [];
				}
				var strict = cpbViewsHaveVariationMappings( views );
				var out = [];
				for ( var i = 0; i < views.length; i++ ) {
					if (
						cpbViewMatchesFilterIds( views[ i ], filterIds, strict )
					) {
						out.push( views[ i ] );
					}
				}
				return out;
			};

			var cpbCanvasAllowsVariation = function ( $wrap, filterIds, strict ) {
				if ( ! filterIds || ! filterIds.length ) {
					return true;
				}
				var enc = $wrap.attr( 'data-cpb-views' );
				if ( ! enc ) {
					return ! strict;
				}
				try {
					var views = JSON.parse( decodeURIComponent( enc ) );
					if ( ! views || ! views.length ) {
						return ! strict;
					}
					for ( var ci = 0; ci < views.length; ci++ ) {
						if (
							cpbViewMatchesFilterIds(
								views[ ci ],
								filterIds,
								strict
							)
						) {
							return true;
						}
					}
					return false;
				} catch ( e ) {
					return ! strict;
				}
			};

			var cpbFilterCanvasThumbnails = function ( forcedVariationId ) {
				var filterIds = cpbResolveVariationFilterIds(
					forcedVariationId
				);
				var strict = cpbAnyThumbnailHasVariationMappings();
				if ( ! filterIds.length ) {
					strict = false;
					cpbSetVariationBlocked( false );
				}

				var $thumbs = container.find( '.wrapper_select_image_amm' );
				if ( ! $thumbs.length ) {
					return;
				}

				var $firstVisible = null;
				$thumbs.each( function () {
					var $thumb = jQuery( this );
					var show =
						! filterIds.length ||
						cpbCanvasAllowsVariation( $thumb, filterIds, strict );
					$thumb.toggleClass( 'cpb-variation-filter-hidden', ! show );
					if ( show ) {
						$thumb.show();
						if ( ! $firstVisible ) {
							$firstVisible = $thumb;
						}
					} else {
						$thumb.hide();
					}
				} );

				if ( filterIds.length && $firstVisible && $firstVisible.length ) {
					var $selected = $thumbs.filter( '.SI_amm_selected' );
					if (
						! $selected.length ||
						! $selected.is( ':visible' )
					) {
						if ( ! $firstVisible.hasClass( 'SI_amm_selected' ) ) {
							$firstVisible.trigger( 'click' );
						}
					}
				}
			};

			var cpbGetVariationNoticeText = function () {
				if (
					typeof cpbpwc !== 'undefined' &&
					cpbpwc.i18n &&
					cpbpwc.i18n.batchViewUnavailable
				) {
					return cpbpwc.i18n.batchViewUnavailable;
				}
				if (
					typeof cpbpwc !== 'undefined' &&
					cpbpwc.data &&
					cpbpwc.data.i18n &&
					cpbpwc.data.i18n.batchViewUnavailable
				) {
					return cpbpwc.data.i18n.batchViewUnavailable;
				}
				return 'This view is not available for the selected size/color.';
			};

			var cpbEnsureVariationNotice = function () {
				var $notice = container.children( '.cpbpwc-variation-notice' );
				if ( ! $notice.length ) {
					$notice = jQuery(
						'<div class="cpbpwc-variation-notice" role="alert" aria-live="polite"></div>'
					);
					var $main = container.find( '.wrapper-memes-main' ).first();
					if ( $main.length ) {
						$main.prepend( $notice );
					} else {
						container.prepend( $notice );
					}
				}
				return $notice;
			};

			var cpbSetVariationBlocked = function ( isBlocked ) {
				container.toggleClass( 'cpbpwc-view-blocked', !! isBlocked );
				var $notice = cpbEnsureVariationNotice();
				if ( isBlocked ) {
					$notice
						.text( cpbGetVariationNoticeText() )
						.addClass( 'is-visible' );
				} else {
					$notice.removeClass( 'is-visible' ).text( '' );
				}
				if (
					typeof window.cpbpwcSyncSaveButtonState === 'function'
				) {
					window.cpbpwcSyncSaveButtonState();
				}
			};

			var cpbUpdateSideDropdown = function ( $wrap, forcedVariationId ) {
				var $ddWrap = container.find( '.cpb-side-select-wrap' );
				var $dd = $ddWrap.find( '.cpb-side-select' );
				if ( ! $wrap || ! $wrap.length ) {
					$ddWrap.hide();
					cpbSetVariationBlocked( false );
					return;
				}

				var filterIds = cpbResolveVariationFilterIds(
					forcedVariationId
				);
				var enc = $wrap.attr( 'data-cpb-views' );
				if ( enc ) {
					try {
						var views = JSON.parse( decodeURIComponent( enc ) );
						var allowed = cpbFilterViewsByVariation(
							views,
							filterIds
						);
						var list = filterIds.length ? allowed : views;

						if ( views && views.length ) {
							cpbSetVariationBlocked(
								filterIds.length && ! allowed.length
							);

							if ( filterIds.length && ! list.length ) {
								$ddWrap.hide();
								return;
							}

							$dd.empty();
							for ( var vi = 0; vi < list.length; vi++ ) {
								var vx = list[ vi ];
								$dd.append(
									jQuery( '<option/>' )
										.val( vx.key )
										.text( vx.label || vx.key )
								);
							}

							var activeKey =
								$wrap.attr( 'data-active-view' ) ||
								( list[ 0 ] && list[ 0 ].key ) ||
								'v0';
							var activeOk = false;
							for ( var ai = 0; ai < list.length; ai++ ) {
								if ( list[ ai ].key === activeKey ) {
									activeOk = true;
									break;
								}
							}
							if ( ! activeOk ) {
								activeKey =
									list[ 0 ] && list[ 0 ].key
										? list[ 0 ].key
										: 'v0';
							}

							if ( list.length > 1 ) {
								$ddWrap.show();
							} else {
								$ddWrap.hide();
							}
							$dd.val( activeKey );

							if (
								activeKey !==
								( $wrap.attr( 'data-active-view' ) || '' )
							) {
								$dd.trigger( 'change' );
							}

							return;
						}
					} catch ( e ) { }
				}
				cpbSetVariationBlocked( false );
				if ( $wrap.attr( 'data-back-url' ) ) {
					$dd.html(
						'<option value="front">Front View</option><option value="back">Back View</option>'
					);

					$ddWrap.show();
					$dd.val( $wrap.attr( 'data-active-side' ) || 'front' );
				} else {
					$ddWrap.hide();
					$dd.val( 'front' );
				}
			};

			var cpbApplyVariationViewFilter = function ( variationId ) {
				// Pricing only charges the views available for this variation.
				// Same ids the view dropdown filters by (grid colour = all its sizes).
				window.cpbpwcActiveVariationIds = cpbResolveVariationFilterIds( variationId ).map( Number );
				cpbFilterCanvasThumbnails( variationId );

				var $selected = container
					.find( '.wrapper_select_image_amm.SI_amm_selected' )
					.first();
				if ( ! $selected.length || ! $selected.is( ':visible' ) ) {
					$selected = container
						.find( '.wrapper_select_image_amm:visible' )
						.first();
				}
				if ( ! $selected.length ) {
					cpbSetVariationBlocked( false );
					return;
				}
				cpbUpdateSideDropdown( $selected, variationId );
				if ( typeof window.cpbpwcApplyAllCanvasViewPricing === 'function' ) {
					window.cpbpwcApplyAllCanvasViewPricing( $selected );
				}
			};

			window.cpbpwcApplyVariationViewFilter = cpbApplyVariationViewFilter;

			var cpbUndoStack = [];
			var cpbRedoStack = [];
			var cpbHistMaxSnaps = 14;
			var cpbHistApplying = false;
			var cpbHistTimer = null;
			// A change waiting for its 500 ms undo snapshot, and what kind it is.
			var cpbHistPending = false;
			var cpbHistPendingKind = '';

			function cpbCaptureCanvasSnapshot() {
				var cv = container.find( '.amm_canvas' ).get( 0 );
				if ( ! cv || ! cv.width || ! cv.height ) return null;
				try {
					return cv.toDataURL( 'image/png' );
				} catch ( err ) {
					return null;
				}
			}

			function cpbSerializeBrushesHistory() {
				var out = [];
				var i;
				for ( i = 0; i < brushespoints.length; i++ ) {
					var p = brushespoints[ i ];
					if ( p == null || p === undefined ) {
						out.push( null );
					} else {
						out.push( {
							x: p.x,
							y: p.y,
							lineWidth: p.lineWidth || 3,
							strokeStyle: p.strokeStyle || '#ffffff',
						} );
					}
				}
				return out;
			}

			function cpbRestoreBrushesHistory( saved ) {
				var member;
				for ( member in brushespoints ) {
					if (
						Object.prototype.hasOwnProperty.call(
							brushespoints,
							member
						)
					) {
						delete brushespoints[ member ];
					}
				}
				cpbBrushSpaceW = canvas_info.final_width || 0;
				cpbBrushSpaceH = canvas_info.final_height || 0;
				if ( ! saved || ! saved.length ) {
					return;
				}
				var i;
				for ( i = 0; i < saved.length; i++ ) {
					var p = saved[ i ];
					if ( p == null || p === undefined ) {
						brushespoints[ i ] = null;
					} else {
						var point = new Point( p.x, p.y );
						point.lineWidth = p.lineWidth || 3;
						point.strokeStyle = p.strokeStyle || '#ffffff';
						brushespoints[ i ] = point;
					}
				}
			}

			function cpbClearImageOverlaysSilent() {
				container.find( '.imageBoxDR' ).each( function () {
					var $el = $( this );
					try {
						if ( $el.data( 'ui-resizable' ) ) {
							$el.resizable( 'destroy' );
						}
					} catch ( eR ) { }
					try {
						if ( $el.data( 'ui-draggable' ) ) {
							$el.draggable( 'destroy' );
						}
					} catch ( eD ) { }
				} );
				container.find( '.imageBoxDR' ).remove();
				var member;
				for ( member in images ) {
					if (
						Object.prototype.hasOwnProperty.call( images, member )
					) {
						delete images[ member ];
					}
				}
			}

			function cpbSyncTextsFromHistoryLayers( savedTexts ) {
				if ( ! savedTexts || ! savedTexts.length ) {
					$.each( texts.keys, function ( _i, id ) {
						var t = texts[ id ];
						if ( ! t ) return;
						t.text = '';
						container.find( '#' + t.id ).val( '' );
					} );
					return;
				}
				var byDelta = {};
				$.each( savedTexts, function ( _i, saved ) {
					if ( saved && typeof saved.delta !== 'undefined' ) {
						byDelta[ saved.delta ] = saved;
					}
				} );
				$.each( texts.keys, function ( _i, id ) {
					var t = texts[ id ];
					if ( ! t ) return;
					var saved = byDelta[ t.delta ];
					if ( ! saved ) {
						t.text = '';
						t.angle = 0;
						cpbApplyTextBoxAngle(
							container.find( '#' + t.id_box ),
							0
						);
						container.find( '#' + t.id ).val( '' );
						return;
					}
					t.text = saved.text || '';
					t.placeholder = saved.placeholder || t.placeholder;
					if ( typeof saved.fontSize !== 'undefined' ) {
						t.fontSize = saved.fontSize;
					} else if ( typeof saved.size !== 'undefined' ) {
						t.fontSize = saved.size;
					}
					// Rendering resets fontSize to inputFontSize, so restore both.
					if ( typeof saved.inputFontSize !== 'undefined' ) {
						t.inputFontSize = saved.inputFontSize;
					} else if ( typeof saved.fontSize !== 'undefined' || typeof saved.size !== 'undefined' ) {
						t.inputFontSize = t.fontSize;
					}
					if ( typeof saved.textColor !== 'undefined' ) {
						t.textColor = saved.textColor;
					} else if ( typeof saved.color !== 'undefined' ) {
						t.textColor = saved.color;
					}
					if ( typeof saved.fontFamily !== 'undefined' ) {
						t.fontFamily = saved.fontFamily;
					} else if ( typeof saved.font !== 'undefined' ) {
						t.fontFamily = saved.font;
					}
					if ( typeof saved.textAlign !== 'undefined' ) {
						t.textAlign = saved.textAlign;
					} else if ( typeof saved.align !== 'undefined' ) {
						t.textAlign = saved.align;
					}
					if ( typeof saved.shadowBlur !== 'undefined' ) {
						t.shadowBlur = saved.shadowBlur;
					} else if ( typeof saved.shadow !== 'undefined' ) {
						t.shadowBlur = saved.shadow;
					}
					if ( typeof saved.shadowColor !== 'undefined' ) {
						t.shadowColor = saved.shadowColor;
					}
					if ( typeof saved.strokeColor !== 'undefined' ) {
						t.strokeColor = saved.strokeColor;
					}
					if ( typeof saved.lineWidth !== 'undefined' ) {
						t.lineWidth = saved.lineWidth;
					}
					if ( typeof saved.fontStyle !== 'undefined' ) {
						t.fontStyle = saved.fontStyle;
					}
					if ( typeof saved.fontVariant !== 'undefined' ) {
						t.fontVariant = saved.fontVariant;
					}
					if ( typeof saved.fontWeight !== 'undefined' ) {
						t.fontWeight = saved.fontWeight;
					}
					if ( typeof saved.toUpperCase !== 'undefined' ) {
						t.toUpperCase = saved.toUpperCase;
					}
					if ( typeof saved.ratioWidth !== 'undefined' ) {
						t.ratioWidth = saved.ratioWidth;
					}
					if ( typeof saved.ratioHeight !== 'undefined' ) {
						t.ratioHeight = saved.ratioHeight;
					}
					if ( typeof saved.ratioLeft !== 'undefined' ) {
						t.ratioLeft = saved.ratioLeft;
					}
					if ( typeof saved.ratioTop !== 'undefined' ) {
						t.ratioTop = saved.ratioTop;
					}
					t.angle = parseFloat( saved.angle ) || 0;
					if ( typeof saved.lockFontSize !== 'undefined' ) {
						t.lockFontSize = !! saved.lockFontSize;
					}
					cpbApplyTextBoxAngle(
						container.find( '#' + t.id_box ),
						t.angle
					);
					container.find( '#' + t.id ).val( t.text );
					cpbSyncTextControls( t );
				} );
			}

			/**
			 * Bring a text box's always-visible controls (colour swatches,
			 * outline width) back in line with its restored values.
			 */
			function cpbSyncTextControls( t ) {
				var $w = container.find( '.wrapper-text[delta="' + t.delta + '"]' );
				if ( ! $w.length ) {
					return;
				}
				$.each(
					{ text: t.textColor, outline: t.strokeColor },
					function ( on, color ) {
						var c = String( color || '' ).toLowerCase();
						if ( /^#[0-9a-f]{6}$/.test( c ) ) {
							$w.find( '.amm-color-picker[data-on="' + on + '"]' ).val( c );
						}
						$w.find(
							'.cpb-color-swatch-group[data-on="' + on + '"] .cpb-color-swatch'
						).each( function () {
							$( this ).toggleClass(
								'is-active',
								String( $( this ).data( 'color' ) ).toLowerCase() === c
							);
						} );
					}
				);
				$w.find( '.EventChange[var]' ).each( function () {
					var key = String( $( this ).attr( 'var' ) ).split( ',' )[ 0 ];
					if ( ! key || typeof t[ key ] === 'undefined' ) {
						return;
					}
					if ( this.type === 'checkbox' ) {
						this.checked = !! parseInt( t[ key ], 10 );
					} else {
						$( this ).val( t[ key ] );
					}
				} );
			}

			/**
			 * Recreate text boxes after a multi-view clear so saved text can be synced.
			 */
			function cpbEnsureTextBoxesForSavedLayers( savedTexts ) {
				if ( ! savedTexts || ! savedTexts.length ) {
					return;
				}

				var maxDelta = -1;
				$.each( savedTexts, function ( _i, saved ) {
					if ( ! saved ) {
						return;
					}
					var d =
						typeof saved.delta !== 'undefined'
							? parseInt( saved.delta, 10 )
							: _i;
					if ( ! isNaN( d ) && d > maxDelta ) {
						maxDelta = d;
					}
				} );
				var need = Math.max( maxDelta + 1, savedTexts.length );
				if ( need < 1 ) {
					return;
				}

				var wasTextMode = jQuery( 'body' ).hasClass( 'cpb-text-mode' );
				var guard = 0;
				while ( texts.length < need && guard < 24 ) {
					guard++;
					container.find( '.add_textbox' ).first().trigger( 'click' );
				}
				// Restored boxes get saved values; stop front.js applying store defaults over them.
				container.find( '.wrapper-text' ).data( 'settings-applied', true );
				if ( ! wasTextMode ) {
					jQuery( 'body' ).removeClass( 'cpb-text-mode' );
					container.find( '.amm-text-boxes' ).css( 'display', 'none' );
					jQuery( '#cpbpwc-back-btn' ).attr(
						'style',
						'display: none;'
					);
				}
			}

			function cpbCaptureHistoryEntry() {
				var preview = cpbCaptureCanvasSnapshot();
				if ( ! preview ) return null;
				return {
					preview: preview,
					layers: cpbSerializeMultiViewLayers(),
					brushes: cpbSerializeBrushesHistory(),
				};
			}

			function cpbHistoryEntryKey( entry ) {
				if ( ! entry ) return '';
				if ( typeof entry === 'string' ) return entry;
				try {
					return JSON.stringify( {
						layers: entry.layers || null,
						brushes: entry.brushes || null,
					} );
				} catch ( eK ) {
					return entry.preview || '';
				}
			}

			function cpbUpdateToolbarUndoRedo() {
				container
					.find( '.cpb-toolbar-undo' )
					.prop( 'disabled', cpbUndoStack.length <= 1 );

				container
					.find( '.cpb-toolbar-redo' )
					.prop( 'disabled', cpbRedoStack.length === 0 );
			}

			function cpbPushCanvasSnapshot() {
				if ( cpbHistApplying ) return;
				cpbHistPending = false;

				var s = cpbCaptureHistoryEntry();
				if ( ! s ) return;
				if (
					cpbUndoStack.length &&
					cpbHistoryEntryKey(
						cpbUndoStack[ cpbUndoStack.length - 1 ]
					) === cpbHistoryEntryKey( s )
				)
					return;
				cpbUndoStack.push( s );
				if ( cpbUndoStack.length > cpbHistMaxSnaps )
					cpbUndoStack.shift();
				cpbRedoStack.length = 0;
				cpbUpdateToolbarUndoRedo();
			}

			function cpbScheduleCanvasSnapshot( kind ) {
				clearTimeout( cpbHistTimer );
				cpbHistPending = true;
				cpbHistPendingKind = kind || '';
				cpbHistTimer = setTimeout( function () {
					cpbPushCanvasSnapshot();
				}, 500 );
			}

			/*
			 * Record a waiting snapshot now, so a quick follow-up change of another
			 * kind (or an undo) gets its own step instead of merging with it.
			 * Changes of the same kind (dragging a colour picker) still merge.
			 */
			function cpbFlushPendingSnapshot( sameKind ) {
				if ( ! cpbHistPending || cpbHistApplying ) return;
				if ( sameKind && sameKind === cpbHistPendingKind ) return;
				clearTimeout( cpbHistTimer );
				cpbPushCanvasSnapshot();
			}

			function cpbApplyCanvasSnapshot( dataUrl, cb ) {
				var cv = container.find( '.amm_canvas' ).get( 0 );
				if ( ! cv || ! dataUrl ) {
					if ( cb ) cb();
					return;
				}

				var ctx = cv.getContext( '2d' );
				var im = new Image();

				im.onload = function () {
					ctx.clearRect( 0, 0, cv.width, cv.height );
					ctx.drawImage( im, 0, 0, cv.width, cv.height );
					if ( cb ) cb();
				};

				im.onerror = function () {
					if ( cb ) cb();
				};

				im.src = dataUrl;
			}

			function cpbApplyHistoryEntry( entry, cb ) {
				if ( ! entry ) {
					if ( cb ) cb();
					return;
				}

				// Legacy undo entries were plain canvas data URLs.
				if ( typeof entry === 'string' ) {
					cpbApplyCanvasSnapshot( entry, cb );
					return;
				}

				var layers = entry.layers || { images: [], texts: [] };
				cpbClearImageOverlaysSilent();
				cpbRestoreBrushesHistory( entry.brushes || [] );
				cpbEnsureTextBoxesForSavedLayers( layers.texts || [] );
				cpbSyncTextsFromHistoryLayers( layers.texts || [] );

				var finish = function () {
					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_addimage( null, null );
					MemeGeneratorAPI.canvas_filltext( null, null );
					if ( typeof cpbRepositionCanvasOverlays === 'function' ) {
						cpbRepositionCanvasOverlays();
					}
					if ( cb ) cb();
				};

				if (
					layers.images &&
					layers.images.length
				) {
					cpbRestoreMultiViewLayers( layers, finish );
				} else {
					finish();
				}
			}

			function cpbClearMemeOverlaysMultiView() {
				brushespoints.reset();
				cpbBrushSpaceW = 0;
				cpbBrushSpaceH = 0;
				images.reset();
				container.find( '.amm-text-boxes' ).empty();

				var tk;
				for ( tk in texts ) {
					if ( Object.prototype.hasOwnProperty.call( texts, tk ) ) {
						delete texts[ tk ];
					}
				}
				container.find( '.wrapper_canvas .boxDR' ).remove();
			}

			function cpbSerializeMultiViewLayers() {
				var out = {
					images: [],
					texts: [],
					brushes: cpbSerializeBrushesHistory(),
				};

				$.each( texts.keys, function ( _i, id ) {
					var tSync = texts[ id ];
					if ( tSync ) {
						var liveVal = container.find( '#' + tSync.id ).val();
						if ( typeof liveVal === 'string' ) {
							tSync.text = liveVal;
						}
					}
				} );

				$.each( images.keys, function ( _i, id ) {
					var im = images[ id ];
					if ( ! im || ! im.img || ! im.img.src ) return;
					out.images.push( {
						src: im.img.src,
						price:
							typeof im.img.price !== 'undefined'
								? im.img.price
								: 0,
						left: im.left,
						top: im.top,
						width: im.width,
						height: im.height,
						ratioWidth: im.ratioWidth,
						ratioHeight: im.ratioHeight,
						ratioLeft: im.ratioLeft,
						ratioTop: im.ratioTop,
						angle: im.angle || 0,
					} );
				} );

				$.each( texts.keys, function ( _i, id ) {
					var t = texts[ id ];
					if ( ! t ) return;
					out.texts.push( {
						text: t.text || '',
						placeholder: t.placeholder || '',
						fontSize: t.fontSize,
						textColor: t.textColor,
						fontFamily: t.fontFamily,
						textAlign: t.textAlign,
						shadowBlur: t.shadowBlur,
						shadowColor: t.shadowColor,
						strokeColor: t.strokeColor,
						lineWidth: t.lineWidth,
						fontStyle: t.fontStyle,
						fontVariant: t.fontVariant,
						fontWeight: t.fontWeight,
						toUpperCase: t.toUpperCase,
						// Legacy aliases (older saved snaps / history).
						size: t.fontSize,
						color: t.textColor,
						font: t.fontFamily,
						align: t.textAlign,
						shadow: t.shadowBlur,
						ratioWidth: t.ratioWidth,
						ratioHeight: t.ratioHeight,
						ratioLeft: t.ratioLeft,
						ratioTop: t.ratioTop,
						angle: parseFloat( t.angle ) || 0,
						inputFontSize: t.inputFontSize,
						lockFontSize: !! t.lockFontSize,
						delta: t.delta,
					} );
				} );

				return out;
			}

			function cpbGetViewBackground() {
				var src = '';
				if ( canvas_info.img && canvas_info.img.src ) {
					src = canvas_info.img.src;
				}
				return {
					backgroundSrc: src,
					templateId:
						typeof canvas_info.currentTemplateId !== 'undefined' &&
						canvas_info.currentTemplateId !== null
							? canvas_info.currentTemplateId
							: null,
					customBackground: src.indexOf( 'data:' ) === 0,
				};
			}

			function cpbNormalizeViewSnap( snap ) {
				if ( ! snap )
					return {
						preview: null,
						layers: null,
						backgroundSrc: null,
						templateId: null,
						customBackground: false,
					};
				if ( typeof snap === 'string' )
					return {
						preview: snap,
						layers: null,
						backgroundSrc: null,
						templateId: null,
						customBackground: false,
					};
				return {
					preview: snap.preview || null,
					layers: snap.layers || null,
					backgroundSrc: snap.backgroundSrc || null,
					templateId:
						typeof snap.templateId !== 'undefined' &&
						snap.templateId !== null
							? snap.templateId
							: null,
					customBackground:
						!! snap.customBackground ||
						( snap.backgroundSrc &&
							snap.backgroundSrc.indexOf( 'data:' ) === 0 ),
				};
			}

			function cpbPackViewSnap( preview, layers, background ) {
				var bg = background || {};
				return {
					preview: preview || null,
					layers: layers || {
						images: [],
						texts: [],
					},
					backgroundSrc: bg.backgroundSrc || '',
					templateId:
						typeof bg.templateId !== 'undefined' &&
						bg.templateId !== null
							? bg.templateId
							: null,
					customBackground:
						!! bg.customBackground ||
						( bg.backgroundSrc &&
							bg.backgroundSrc.indexOf( 'data:' ) === 0 ),
				};
			}

			function cpbSyncMultiViewBackground() {
				var $sel = container
					.find( '.wrapper_select_image_amm.SI_amm_selected' )
					.first();
				if ( ! $sel.length || ! $sel.attr( 'data-cpb-views' ) ) return;
				try {
					var viewsU = JSON.parse(
						decodeURIComponent( $sel.attr( 'data-cpb-views' ) )
					);
					var activeKey =
						$sel.attr( 'data-active-view' ) ||
						( viewsU[ 0 ] && viewsU[ 0 ].key ) ||
						'v0';
					var stU = $sel.data( 'cpbMultiView' ) || {};
					var snapU = cpbNormalizeViewSnap( stU[ activeKey ] );
					stU[ activeKey ] = cpbPackViewSnap(
						snapU.preview || cpbCaptureCanvasSnapshot(),
						snapU.layers || cpbSerializeMultiViewLayers(),
						cpbGetViewBackground()
					);
					$sel.data( 'cpbMultiView', stU );
				} catch ( eU ) { }
			}

			/**
			 * Keep the left sidebar canvas thumbnail in sync with the active canvas background.
			 */
			function cpbSyncSidebarThumbnailFromCanvas() {
				if ( ! canvas_info.img || ! canvas_info.img.src ) {
					return;
				}

				var newSrc = canvas_info.img.src;
				var $sel = container
					.find( '.wrapper_select_image_amm.SI_amm_selected' )
					.first();
				if ( ! $sel.length ) {
					$sel = container
						.find( '.wrapper_select_image_amm' )
						.first();
				}
				if ( ! $sel.length ) {
					return;
				}

				var $img = $sel.find( 'img' ).first();
				if ( ! $img.length ) {
					return;
				}

				$img.attr( 'src', newSrc );

				var side =
					$sel.attr( 'data-active-side' ) ||
					$sel.attr( 'data-active-view' ) ||
					'front';
				if ( side === 'back' && $sel.is( '[data-back-url]' ) ) {
					$sel.attr( 'data-back-url', newSrc );
				} else {
					$sel.attr( 'data-front-url', newSrc );
				}

				// Custom upload is no longer the catalog template.
				canvas_info.currentTemplateId = null;
				$img.removeAttr( 'data-template-id' );
			}

			function cpbRestoreMultiViewLayers( layers, done ) {
				if (
					! layers ||
					( ( ! layers.images || ! layers.images.length ) &&
						( ! layers.texts || ! layers.texts.length ) &&
						( ! layers.brushes || ! layers.brushes.length ) )
				) {
					if ( done ) done();
					return;
				}

				cpbRestoreBrushesHistory( layers.brushes || [] );
				cpbBrushSpaceW = canvas_info.final_width || 0;
				cpbBrushSpaceH = canvas_info.final_height || 0;
				cpbEnsureTextBoxesForSavedLayers( layers.texts || [] );
				cpbSyncTextsFromHistoryLayers( layers.texts || [] );

				var pending =
					layers.images && layers.images.length
						? layers.images.length
						: 0;

				var finish = function () {
					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_addimage( null, null );
					MemeGeneratorAPI.canvas_filltext( null, null );
					if ( typeof cpbRepositionCanvasOverlays === 'function' ) {
						cpbRepositionCanvasOverlays();
					}
					if ( done ) done();
				};

				if ( ! pending ) {
					finish();
					return;
				}

				var remaining = pending;

				$.each( layers.images, function ( _i, saved ) {
					var image_info = new ImageInfo();
					image_info.img = new Image();
					if (
						/^([\w]+\:)?\/\//.test( saved.src ) &&
						saved.src.indexOf( location.host ) === -1
					) {
						image_info.img.crossOrigin = 'anonymous';
					}
					image_info.img.price = saved.price || 0;
					image_info._cpbpwcSkipPrice = true;
					image_info.img._cpbpwcSkipPrice = true;
					image_info._cpbpwcRestored = true;
					image_info.left = saved.left;
					image_info.top = saved.top;
					image_info.width = saved.width;
					image_info.height = saved.height;
					image_info.ratioWidth = saved.ratioWidth;
					image_info.ratioHeight = saved.ratioHeight;
					image_info.ratioLeft = saved.ratioLeft;
					image_info.ratioTop = saved.ratioTop;
					image_info.angle = saved.angle || 0;
					amm_add_image_load( image_info );

					var origOnload = image_info.img.onload;

					image_info.img.onload = function () {
						image_info.left = saved.left;
						image_info.top = saved.top;
						image_info.width = saved.width;
						image_info.height = saved.height;
						image_info.ratioWidth = saved.ratioWidth;
						image_info.ratioHeight = saved.ratioHeight;
						image_info.ratioLeft = saved.ratioLeft;
						image_info.ratioTop = saved.ratioTop;
						image_info.angle = saved.angle || 0;
						if ( typeof origOnload === 'function' ) {
							origOnload.apply( this, arguments );
						}

						var canvasWr =
							container.find( selectors.ammCanvas ).width() || 1;
						var canvasHr =
							container.find( selectors.ammCanvas ).height() || 1;
						image_info.left =
							( image_info.ratioLeft || 0 ) * canvasWr;
						image_info.top =
							( image_info.ratioTop || 0 ) * canvasHr;
						image_info.width =
							( image_info.ratioWidth || 0 ) *
								( canvas_info.final_width || canvasWr ) ||
							image_info.width;
						image_info.height =
							( image_info.ratioHeight || 0 ) *
								( canvas_info.final_height || canvasHr ) ||
							image_info.height;
						var $restoredBox = container.find(
							'#' + image_info.id
						);
						$restoredBox.css( {
							width: image_info.width + 'px',
							height: image_info.height + 'px',
							left: image_info.left + 'px',
							top: image_info.top + 'px',
						} );
						cpbApplyImageBoxAngle( $restoredBox, image_info.angle );

						remaining -= 1;
						if ( remaining <= 0 ) {
							setTimeout( finish, 40 );
						}
					};

					image_info.img.onerror = function () {
						remaining -= 1;
						if ( remaining <= 0 ) {
							setTimeout( finish, 40 );
						}
					};

					image_info.img.src = saved.src;
				} );
			}

			window.cpbpwcApplyDesignLayers = function ( layers, done ) {
				if ( ! layers || typeof cpbRestoreMultiViewLayers !== 'function' ) {
					if ( typeof done === 'function' ) {
						done();
					}
					return;
				}
				container.find( '.reset_meme' ).first().trigger( 'click' );
				setTimeout( function () {
					cpbRestoreMultiViewLayers( layers, function () {
						if ( typeof done === 'function' ) {
							done();
						}
					} );
				}, 350 );
			};

			/* --- Section 4: toolbar history, zoom, multi-view --- */
			container.on( 'click', '.cpb-toolbar-undo', function ( e ) {
				e.preventDefault();
				cpbFlushPendingSnapshot();
				if ( cpbUndoStack.length <= 1 ) return;

				clearTimeout( cpbHistTimer );
				var cur = cpbUndoStack.pop();
				cpbRedoStack.push( cur );

				var prev = cpbUndoStack[ cpbUndoStack.length - 1 ];
				cpbHistApplying = true;

				cpbApplyHistoryEntry( prev, function () {
					cpbHistApplying = false;
					cpbUpdateToolbarUndoRedo();
					$( document ).trigger( 'cpbpwc:layers-refresh' );
				} );
			} );

			container.on( 'click', '.cpb-toolbar-redo', function ( e ) {
				e.preventDefault();
				if ( ! cpbRedoStack.length ) return;

				clearTimeout( cpbHistTimer );
				var next = cpbRedoStack.pop();
				cpbUndoStack.push( next );
				cpbHistApplying = true;

				cpbApplyHistoryEntry( next, function () {
					cpbHistApplying = false;
					cpbUpdateToolbarUndoRedo();
					$( document ).trigger( 'cpbpwc:layers-refresh' );
				} );
			} );

			container.on( 'cpbpwcFlushMultiView', function () {
				var $selected = container
					.find( '.wrapper_select_image_amm.SI_amm_selected' )
					.first();
				var enc = $selected.attr( 'data-cpb-views' );
				if ( ! enc ) return;
				try {
					var viewsF = JSON.parse( decodeURIComponent( enc ) );
					var sideF =
						$selected.attr( 'data-active-view' ) ||
						( viewsF[ 0 ] && viewsF[ 0 ].key ) ||
						'v0';
					var stf = $selected.data( 'cpbMultiView' ) || {};
					var sf = cpbCaptureCanvasSnapshot();
					stf[ sideF ] = cpbPackViewSnap(
						sf,
						cpbSerializeMultiViewLayers(),
						cpbGetViewBackground()
					);
					stf._undo = stf._undo || {};
					stf._redo = stf._redo || {};
					stf._undo[ sideF ] = cpbUndoStack.slice();
					stf._redo[ sideF ] = cpbRedoStack.slice();
					$selected.data( 'cpbMultiView', stf );
				} catch ( errF ) { }
			} );

			var cpbCanvasZoomLevel = 1;
			var cpbCanvasZoomMin = 0.5;
			var cpbCanvasZoomMax = 2.5;
			var cpbCanvasZoomStep = 0.1;
			var cpbCanvasZoomReady = false;
			var cpbCanvasLayoutResizeTimer = null;
			var cpbCanvasLastLayout = {
				width: 0,
				height: 0,
				fullscreen: false,
			};
			var cpbCanvasDefaultMaxWidth = 500;
			var cpbCanvasDefaultMaxHeight = 700;

			var cpbMeasureCanvasBounds = function ( isFullscreen ) {
				var opsH =
					container
						.find( selectors.wrapperMemesPreviewOperations )
						.outerHeight() || 0;
				var assetsH =
					container
						.find( '.wrapper-amm-select-merge-images' )
						.outerHeight() || 0;
				var textH = container
					.find( selectors.wrapperTextBoxes )
					.is( ':visible' )
					? container
							.find( selectors.wrapperTextBoxes )
							.outerHeight() || 0
					: 0;
				var sidebarW =
					container
						.find( '.view-images-memes-ar-amm' )
						.outerWidth() || 100;
				var pad = 24;
				var maxW;
				var maxH;
				if ( isFullscreen ) {
					maxW = Math.max(
						320,
						window.innerWidth - sidebarW - pad * 2
					);
					maxH = Math.max(
						320,
						window.innerHeight - opsH - assetsH - textH - pad * 3
					);
				} else {
					maxW = cpbCanvasDefaultMaxWidth;
					maxH = cpbCanvasDefaultMaxHeight;
				}
				return {
					width: maxW,
					height: maxH,
				};
			};

			var cpbRepositionCanvasOverlays = function () {
				cpbSyncWrapperToCanvasDisplay();
				$.each( texts.keys, function ( index, id ) {
					if ( texts[ id ] != null ) {
						container
							.find( '#' + texts[ id ].id_box )
							.width(
								container
									.find( selectors.ammCanvas )
									.outerWidth() * texts[ id ].ratioWidth
							);

						container
							.find( '#' + texts[ id ].id_box )
							.height(
								container
									.find( selectors.ammCanvas )
									.outerHeight() * texts[ id ].ratioHeight
							);

						container
							.find( '#' + texts[ id ].id_box )
							.css(
								'left',
								container
									.find( selectors.ammCanvas )
									.outerWidth() *
									texts[ id ].ratioLeft +
									'px'
							);

						container
							.find( '#' + texts[ id ].id_box )
							.css(
								'top',
								container
									.find( selectors.ammCanvas )
									.outerHeight() *
									texts[ id ].ratioTop +
									'px'
							);
					}
				} );

				$.each( images.keys, function ( index, id ) {
					var im = images[ id ];
					var px = cpbImageBoxPixelsFromRatios( im );
					im.left = px.left;
					im.top = px.top;
					im.width = px.width;
					im.height = px.height;
					container.find( '#' + im.id ).css( {
						width: px.width + 'px',
						height: px.height + 'px',
						left: px.left + 'px',
						top: px.top + 'px',
					} );
				} );
			};

			var cpbUpdateCanvasDimensions = function ( isFullscreen ) {
				var info = MemeGenerator.get_canvas_info();
				if ( ! info || ! info.img ) {
					return;
				}
				if ( cpbHistApplying ) {
					cpbRepositionCanvasOverlays();
					return;
				}

				var bounds = cpbMeasureCanvasBounds( !! isFullscreen );
				if (
					bounds.width === cpbCanvasLastLayout.width &&
					bounds.height === cpbCanvasLastLayout.height &&
					!! isFullscreen === cpbCanvasLastLayout.fullscreen
				) {
					cpbRepositionCanvasOverlays();
					return;
				}
				cpbCanvasLastLayout = {
					width: bounds.width,
					height: bounds.height,
					fullscreen: !! isFullscreen,
				};
				info._maxWidth = bounds.width;
				info._maxHeight = bounds.height;
				MemeGeneratorAPI.canvas_reset( info.img );
				MemeGeneratorAPI.drawBrushesPoints();
				MemeGeneratorAPI.canvas_addimage( null, null );
				MemeGeneratorAPI.canvas_filltext( null, null );
				cpbRepositionCanvasOverlays();
				cpbUpdateZoomButtons();
			};

			var cpbGetCanvasZoomMax = function () {
				return cpbCanvasZoomMax;
			};

			var cpbUpdateZoomButtons = function () {
				var $zoomIn = container.find( '.cpb-zoom-in' );
				var $zoomOut = container.find( '.cpb-zoom-out' );
				if ( ! $zoomIn.length ) {
					return;
				}
				if ( ! cpbCanvasZoomReady ) {
					$zoomIn.prop( 'disabled', true );
					$zoomOut.prop( 'disabled', true );
					return;
				}
				var zoomMax = cpbGetCanvasZoomMax();
				$zoomIn.prop(
					'disabled',
					cpbCanvasZoomLevel >= zoomMax - 0.001
				);
				$zoomOut.prop(
					'disabled',
					cpbCanvasZoomLevel <= cpbCanvasZoomMin + 0.001
				);
			};

			var cpbEnableCanvasZoom = function () {
				cpbCanvasZoomReady = true;
				cpbUpdateZoomButtons();
			};

			var cpbApplyCanvasZoom = function () {
				var $z = container.find( '.cpb-canvas-zoom-root' );
				if ( $z.length ) {
					$z.css( 'transform', 'scale(' + cpbCanvasZoomLevel + ')' );
				}
				cpbUpdateZoomButtons();
			};

			window.cpbpwcResetCanvasZoom = function () {
				cpbCanvasZoomLevel = 1;
				cpbApplyCanvasZoom();
			};

			window.cpbpwcUpdateCanvasZoomButtons = cpbUpdateZoomButtons;

			window.cpbpwcRefreshCanvasLayout = function ( isFullscreen ) {
				if ( ! isFullscreen ) {
					cpbCanvasLastLayout = {
						width: 0,
						height: 0,
						fullscreen: false,
					};
				}
				cpbUpdateCanvasDimensions( !! isFullscreen );
			};

			container.on( 'click', '.cpb-zoom-in', function ( e ) {
				e.preventDefault();
				if ( $( this ).prop( 'disabled' ) ) {
					return;
				}
				cpbCanvasZoomLevel = Math.min(
					cpbGetCanvasZoomMax(),
					Math.round(
						( cpbCanvasZoomLevel + cpbCanvasZoomStep ) * 100
					) / 100
				);
				cpbApplyCanvasZoom();
			} );

			container.on( 'click', '.cpb-zoom-out', function ( e ) {
				e.preventDefault();
				if ( $( this ).prop( 'disabled' ) ) {
					return;
				}
				cpbCanvasZoomLevel = Math.max(
					cpbCanvasZoomMin,
					Math.round(
						( cpbCanvasZoomLevel - cpbCanvasZoomStep ) * 100
					) / 100
				);
				cpbApplyCanvasZoom();
			} );

			container.on( 'CanvasPostChange', function ( event ) {
				if (
					event.on === 'selectImage' ||
					event.on === 'uploadImage'
				) {
					cpbEnableCanvasZoom();
				}
			} );

			cpbUpdateZoomButtons();

			function cpbHasSavedMultiViewState( $wrap ) {
				var st = $wrap.data( 'cpbMultiView' );
				if ( ! st || typeof st !== 'object' ) {
					return false;
				}
				var key;
				for ( key in st ) {
					if (
						! Object.prototype.hasOwnProperty.call( st, key ) ||
						key === '_undo' ||
						key === '_redo'
					) {
						continue;
					}
					if ( st[ key ] ) {
						return true;
					}
				}
				return false;
			}

			/**
			 * Persist the active shirt's front/back (or multi-view) work before leaving it.
			 */
			function cpbFlushSelectedShirtState() {
				var $selected = container
					.find( '.wrapper_select_image_amm.SI_amm_selected' )
					.first();
				if ( ! $selected.length ) {
					return;
				}

				var enc = $selected.attr( 'data-cpb-views' );
				if ( enc ) {
					try {
						var viewsF = JSON.parse( decodeURIComponent( enc ) );
						var sideF =
							$selected.attr( 'data-active-view' ) ||
							( viewsF[ 0 ] && viewsF[ 0 ].key ) ||
							'v0';
						var stf = $selected.data( 'cpbMultiView' ) || {};
						stf[ sideF ] = cpbPackViewSnap(
							cpbCaptureCanvasSnapshot(),
							cpbSerializeMultiViewLayers(),
							cpbGetViewBackground()
						);
						stf._undo = stf._undo || {};
						stf._redo = stf._redo || {};
						stf._undo[ sideF ] = cpbUndoStack.slice();
						stf._redo[ sideF ] = cpbRedoStack.slice();
						$selected.data( 'cpbMultiView', stf );
					} catch ( errF ) { }
					return;
				}

				/* Front/Back (and single-side) shirts — pack layers like side-select */
				var side2 =
					$selected.attr( 'data-active-side' ) || 'front';
				var stFrontBack = $selected.data( 'cpbMultiView' ) || {};
				stFrontBack[ side2 ] = cpbPackViewSnap(
					cpbCaptureCanvasSnapshot(),
					cpbSerializeMultiViewLayers(),
					cpbGetViewBackground()
				);
				stFrontBack._undo = stFrontBack._undo || {};
				stFrontBack._redo = stFrontBack._redo || {};
				stFrontBack._undo[ side2 ] = cpbUndoStack.slice();
				stFrontBack._redo[ side2 ] = cpbRedoStack.slice();
				$selected.data( 'cpbMultiView', stFrontBack );

				if (
					$selected.attr( 'data-front-url' ) ||
					$selected.is( '[data-back-url]' )
				) {
					var src =
						canvas_info.img && canvas_info.img.src
							? canvas_info.img.src
							: '';
					if ( src ) {
						if ( side2 === 'back' ) {
							$selected.attr( 'data-back-url', src );
						} else {
							$selected.attr( 'data-front-url', src );
						}
						$selected.find( 'img' ).first().attr( 'src', src );
					}
				}
			}

			var cpbApplyTemplateImage = function ( $wrap, options ) {
				options = options || {};
				var forceReload = !! options.forceReload;
				var $prev = container
					.find( '.wrapper_select_image_amm.SI_amm_selected' )
					.first();

				if (
					! forceReload &&
					$prev.length &&
					$wrap.length &&
					$prev[ 0 ] === $wrap[ 0 ]
				) {
					return;
				}

				if ( $prev.length && $wrap.length && $prev[ 0 ] !== $wrap[ 0 ] ) {
					cpbFlushSelectedShirtState();
				}

				/* Restore any saved per-shirt layers (multi-view or front/back) */
				if ( cpbHasSavedMultiViewState( $wrap ) ) {
					container.find( '*' ).removeClass( 'SI_amm_selected' );
					$wrap.addClass( 'SI_amm_selected' );
					cpbUpdateSideDropdown( $wrap );
					container.find( '.cpb-side-select' ).trigger( 'change' );
					return;
				}

				/* Virgin shirt — clear previous shirt's overlays first */
				cpbClearMemeOverlaysMultiView();

				cpbCanvasZoomLevel = 1;
				cpbApplyCanvasZoom();

				cpbUndoStack.length = 0;
				cpbRedoStack.length = 0;
				cpbUpdateToolbarUndoRedo();
				formDataMemeGeneratorData.append( 'originalMeme', null );

				var $tplImg = $wrap.find( 'img' );
				if ( $wrap.is( '[data-back-url]' ) || $wrap.attr( 'data-front-url' ) ) {
					var sideAttr = $wrap.attr( 'data-active-side' ) || 'front';
					if (
						sideAttr === 'back' &&
						$wrap.attr( 'data-back-url' )
					) {
						$tplImg.attr( 'src', $wrap.attr( 'data-back-url' ) );
						$tplImg.attr(
							'data-template-id',
							$wrap.attr( 'data-back-template-id' )
						);
					} else if ( $wrap.attr( 'data-front-url' ) ) {
						$tplImg.attr( 'src', $wrap.attr( 'data-front-url' ) );
						$tplImg.attr(
							'data-template-id',
							$wrap.attr( 'data-front-template-id' )
						);
					}
				}

				var Original_image = $tplImg.attr( 'src' );
				var templateId = $tplImg.attr( 'data-template-id' );
				canvas_info.currentTemplateId = templateId
					? parseInt( templateId, 10 )
					: null;
				container
					.find( '.wrapper_hover_title_meme_amm' )
					.text( $tplImg.attr( 'title' ) );

				container.find( '*' ).removeClass( 'SI_amm_selected' );
				$wrap.addClass( 'SI_amm_selected' );
				canvas_info.img = new Image();
				canvas_info.img.src = Original_image;
				if (
					/^([\w]+\:)?\/\//.test( canvas_info.img.src ) &&
					canvas_info.img.src.indexOf( location.host ) === -1
				) {
					canvas_info.img.crossOrigin = 'anonymous';
				}
				cpbUpdateSideDropdown( $wrap );

				canvas_info.img.onload = function () {
					memeGeneratorData.originalImage = canvas_info.img;
					container.trigger( {
						type: 'CanvasPreChange',
						value: Original_image,
						on: 'selectImage',
					} );

					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_addimage( null, null );
					MemeGeneratorAPI.canvas_filltext( null, null );
					container.trigger( {
						type: 'CanvasPostChange',
						value: Original_image,
						on: 'selectImage',
					} );
					cpbSetRemoveBackgroundVisible( true );

					container.find( '.canvas_loading' ).remove();
					canvas_info.canvas.css( 'display', 'block' );
					if ( texts.length == 0 ) {
						for ( i = 0; i < canvas_info.text_boxes_count; i++ ) {
							container.find( '.add_textbox' ).click();
						}
					}
					$( window ).resize();
				};
			};

			container.on( 'change', '.cpb-side-select', function () {
				var $selected = container
					.find( '.wrapper_select_image_amm.SI_amm_selected' )
					.first();
				if ( ! $selected.length ) return;

				var side = jQuery( this ).val();
				var $img = $selected.find( 'img' );
				var enc = $selected.attr( 'data-cpb-views' );
				if ( enc ) {
					try {
						var views = JSON.parse( decodeURIComponent( enc ) );
						var chosen = null;
						if ( views ) {
							for ( var i = 0; i < views.length; i++ ) {
								if ( views[ i ].key === side ) {
									chosen = views[ i ];
									break;
								}
							}
						}
						if ( chosen ) {
							var prevKey =
								$selected.attr( 'data-active-view' ) ||
								( views[ 0 ] && views[ 0 ].key ) ||
								'v0';
							if ( prevKey !== side ) {
								var st0 =
									$selected.data( 'cpbMultiView' ) || {};
								var s0 = cpbCaptureCanvasSnapshot();
								st0[ prevKey ] = cpbPackViewSnap(
									s0,
									cpbSerializeMultiViewLayers(),
									cpbGetViewBackground()
								);
								st0._undo = st0._undo || {};
								st0._redo = st0._redo || {};
								st0._undo[ prevKey ] = cpbUndoStack.slice();
								st0._redo[ prevKey ] = cpbRedoStack.slice();
								$selected.data( 'cpbMultiView', st0 );
							}

							var st = $selected.data( 'cpbMultiView' ) || {};
							var snap = st[ side ];
							var snapNormPre = cpbNormalizeViewSnap( snap );
							var tplSrc =
								snapNormPre.backgroundSrc || chosen.url || '';
							var templateId2 =
								snapNormPre.templateId !== null &&
								snapNormPre.templateId !== undefined
									? snapNormPre.templateId
									: chosen.id;
							$selected.attr( 'data-active-view', side );
							$img.attr( 'src', tplSrc );
							$img.attr( 'data-template-id', templateId2 );
							if ( side === 'back' ) {
								$selected.attr( 'data-back-url', tplSrc );
								$selected.attr(
									'data-back-template-id',
									String( templateId2 )
								);
							} else if ( side === 'front' ) {
								$selected.attr( 'data-front-url', tplSrc );
								$selected.attr(
									'data-front-template-id',
									String( templateId2 )
								);
							} else if (
								side ===
								( ( views[ 0 ] && views[ 0 ].key ) || 'v0' )
							) {
								$selected.attr( 'data-front-url', tplSrc );
								$selected.attr(
									'data-front-template-id',
									String( templateId2 )
								);
							}

							cpbCanvasZoomLevel = 1;
							cpbApplyCanvasZoom();

							if (
								! snapNormPre.backgroundSrc ||
								snapNormPre.backgroundSrc.indexOf( 'data:' ) !==
									0
							) {
								formDataMemeGeneratorData.append(
									'originalMeme',
									null
								);
							}
							canvas_info.currentTemplateId = templateId2
								? parseInt( String( templateId2 ), 10 )
								: null;
							container
								.find( '.wrapper_hover_title_meme_amm' )
								.text( $img.attr( 'title' ) );

							canvas_info.img = new Image();
							canvas_info.img.src = tplSrc;
							if (
								/^([\w]+\:)?\/\//.test( canvas_info.img.src ) &&
								canvas_info.img.src.indexOf( location.host ) ===
									-1
							) {
								canvas_info.img.crossOrigin = 'anonymous';
							}

							canvas_info.img.onload = function () {
								memeGeneratorData.originalImage =
									canvas_info.img;

								var snapNorm = cpbNormalizeViewSnap( snap );
								var snapPreview = snapNorm.preview;
								var snapLayers = snapNorm.layers;
								if ( snap && ( snapLayers || snapPreview ) ) {
									container.trigger( {
										type: 'CanvasPreChange',
										value: tplSrc,
										on: 'selectImage',
									} );

									cpbClearMemeOverlaysMultiView();
									cpbHistApplying = true;

									var afterRestore = function () {
										var histBase =
											cpbCaptureHistoryEntry() ||
											( snapPreview
												? {
														preview: snapPreview,
														layers:
															snapLayers || {
																images: [],
																texts: [],
															},
														brushes: [],
												  }
												: null );
										cpbUndoStack =
											st._undo &&
											st._undo[ side ] &&
											st._undo[ side ].length
												? st._undo[ side ].slice()
												: histBase
												? [ histBase ]
												: [];
										cpbRedoStack =
											st._redo && st._redo[ side ]
												? st._redo[ side ].slice()
												: [];
										container.trigger( {
											type: 'CanvasPostChange',
											value: tplSrc,
											on: 'selectImage',
										} );
										cpbHistApplying = false;
										cpbUpdateToolbarUndoRedo();

										container
											.find( '.canvas_loading' )
											.remove();

										canvas_info.canvas.css(
											'display',
											'block'
										);

										if (
											typeof cpbRepositionCanvasOverlays ===
											'function'
										) {
											cpbRepositionCanvasOverlays();
										}
									};

									if (
										snapLayers &&
										( ( snapLayers.images &&
											snapLayers.images.length ) ||
											( snapLayers.texts &&
												snapLayers.texts.length ) ||
											( snapLayers.brushes &&
												snapLayers.brushes.length ) )
									) {
										cpbRestoreMultiViewLayers(
											snapLayers,
											afterRestore
										);
									} else if ( snapPreview ) {
										cpbApplyCanvasSnapshot(
											snapPreview,
											afterRestore
										);
									} else {
										afterRestore();
									}
								} else {
									container.trigger( {
										type: 'CanvasPreChange',
										value: tplSrc,
										on: 'selectImage',
									} );

									cpbClearMemeOverlaysMultiView();
									MemeGeneratorAPI.canvas_reset(
										canvas_info.img
									);

									MemeGeneratorAPI.drawBrushesPoints();
									MemeGeneratorAPI.canvas_addimage(
										null,
										null
									);

									MemeGeneratorAPI.canvas_filltext(
										null,
										null
									);

									container.trigger( {
										type: 'CanvasPostChange',
										value: tplSrc,
										on: 'selectImage',
									} );

									container
										.find( '.canvas_loading' )
										.remove();

									canvas_info.canvas.css(
										'display',
										'block'
									);

									cpbUndoStack.length = 0;
									cpbRedoStack.length = 0;
									cpbPushCanvasSnapshot();
									cpbUpdateToolbarUndoRedo();
									if ( texts.length == 0 ) {
										for (
											i = 0;
											i < canvas_info.text_boxes_count;
											i++
										) {
											container
												.find( '.add_textbox' )
												.click();
										}
									}
									$( window ).resize();
								}
							};
						}
					} catch ( e ) { }
					return;
				}

				// Front/Back (data-front-url / data-back-url): persist layers like multi-view.
				var prevSide = $selected.attr( 'data-active-side' ) || 'front';
				if ( prevSide !== side ) {
					var stFb = $selected.data( 'cpbMultiView' ) || {};
					stFb[ prevSide ] = cpbPackViewSnap(
						cpbCaptureCanvasSnapshot(),
						cpbSerializeMultiViewLayers(),
						cpbGetViewBackground()
					);
					stFb._undo = stFb._undo || {};
					stFb._redo = stFb._redo || {};
					stFb._undo[ prevSide ] = cpbUndoStack.slice();
					stFb._redo[ prevSide ] = cpbRedoStack.slice();
					$selected.data( 'cpbMultiView', stFb );
				}

				$selected.attr( 'data-active-side', side );
				if ( side === 'back' && $selected.attr( 'data-back-url' ) ) {
					$img.attr( 'src', $selected.attr( 'data-back-url' ) );
					$img.attr(
						'data-template-id',
						$selected.attr( 'data-back-template-id' )
					);
				} else {
					$img.attr( 'src', $selected.attr( 'data-front-url' ) );
					$img.attr(
						'data-template-id',
						$selected.attr( 'data-front-template-id' )
					);
				}

				var stSide = $selected.data( 'cpbMultiView' ) || {};
				var snapFb = stSide[ side ];
				var snapNormFb = cpbNormalizeViewSnap( snapFb );
				var tplSrcFb =
					snapNormFb.backgroundSrc || $img.attr( 'src' ) || '';

				cpbCanvasZoomLevel = 1;
				cpbApplyCanvasZoom();
				canvas_info.currentTemplateId = $img.attr( 'data-template-id' )
					? parseInt( String( $img.attr( 'data-template-id' ) ), 10 )
					: null;

				canvas_info.img = new Image();
				canvas_info.img.src = tplSrcFb;
				if (
					/^([\w]+\:)?\/\//.test( canvas_info.img.src ) &&
					canvas_info.img.src.indexOf( location.host ) === -1
				) {
					canvas_info.img.crossOrigin = 'anonymous';
				}

				canvas_info.img.onload = function () {
					memeGeneratorData.originalImage = canvas_info.img;
					container.trigger( {
						type: 'CanvasPreChange',
						value: tplSrcFb,
						on: 'selectImage',
					} );

					cpbClearMemeOverlaysMultiView();
					cpbHistApplying = true;

					var afterRestoreFb = function () {
						var histBaseFb =
							cpbCaptureHistoryEntry() ||
							( snapNormFb.preview
								? {
										preview: snapNormFb.preview,
										layers: snapNormFb.layers || {
											images: [],
											texts: [],
										},
										brushes: [],
								  }
								: null );
						cpbUndoStack =
							stSide._undo &&
							stSide._undo[ side ] &&
							stSide._undo[ side ].length
								? stSide._undo[ side ].slice()
								: histBaseFb
								? [ histBaseFb ]
								: [];
						cpbRedoStack =
							stSide._redo && stSide._redo[ side ]
								? stSide._redo[ side ].slice()
								: [];
						container.trigger( {
							type: 'CanvasPostChange',
							value: tplSrcFb,
							on: 'selectImage',
						} );
						cpbHistApplying = false;
						cpbUpdateToolbarUndoRedo();
						container.find( '.canvas_loading' ).remove();
						canvas_info.canvas.css( 'display', 'block' );
						if (
							typeof cpbRepositionCanvasOverlays === 'function'
						) {
							cpbRepositionCanvasOverlays();
						}
						$( window ).resize();
					};

					var snapLayersFb = snapNormFb.layers;
					if (
						snapFb &&
						snapLayersFb &&
						( ( snapLayersFb.images &&
							snapLayersFb.images.length ) ||
							( snapLayersFb.texts &&
								snapLayersFb.texts.length ) ||
							( snapLayersFb.brushes &&
								snapLayersFb.brushes.length ) )
					) {
						cpbRestoreMultiViewLayers(
							snapLayersFb,
							afterRestoreFb
						);
					} else if ( snapFb && snapNormFb.preview ) {
						cpbApplyCanvasSnapshot(
							snapNormFb.preview,
							afterRestoreFb
						);
					} else {
						MemeGeneratorAPI.canvas_reset( canvas_info.img );
						MemeGeneratorAPI.drawBrushesPoints();
						MemeGeneratorAPI.canvas_addimage( null, null );
						MemeGeneratorAPI.canvas_filltext( null, null );
						cpbHistApplying = false;
						cpbUndoStack.length = 0;
						cpbRedoStack.length = 0;
						cpbPushCanvasSnapshot();
						cpbUpdateToolbarUndoRedo();
						container.trigger( {
							type: 'CanvasPostChange',
							value: tplSrcFb,
							on: 'selectImage',
						} );
						container.find( '.canvas_loading' ).remove();
						canvas_info.canvas.css( 'display', 'block' );
						$( window ).resize();
					}
				};
			} );

			container.on(
				'click',
				'.wrapper_select_image_amm',
				function ( event ) {
					// Always load the mockup. Variable products start with
					// wc-variation-selection-needed — blocking here left the
					// canvas blank on first page load.
					cpbApplyTemplateImage( jQuery( this ) );
				}
			);

			function parseRestrictionData( raw ) {
				if ( ! raw ) {
					return null;
				}
				if ( typeof raw === 'string' ) {
					try {
						raw = JSON.parse( raw );
					} catch ( err ) {
						return null;
					}
				}
				if ( typeof raw !== 'object' ) {
					return null;
				}
				var x = parseFloat( raw.x );
				var y = parseFloat( raw.y );
				var w = parseFloat( raw.w );
				var h = parseFloat( raw.h );
				if ( isNaN( x ) || isNaN( y ) || isNaN( w ) || isNaN( h ) ) {
					return null;
				}
				return { x: x, y: y, w: w, h: h };
			}

			function getRestrictionRectPx() {
				try {
					var tid = canvas_info.currentTemplateId;
					var restrictions =
						typeof cpbpwc !== 'undefined' &&
						cpbpwc.data &&
						cpbpwc.data.canvas_logo_restrictions
							? cpbpwc.data.canvas_logo_restrictions
							: null;
					if (
						! tid ||
						! restrictions ||
						! restrictions[ String( tid ) ]
					) {
						return null;
					}

					var parsed = parseRestrictionData(
						restrictions[ String( tid ) ]
					);
					if ( ! parsed ) {
						return null;
					}

					var cw =
						container.find( selectors.ammCanvas ).outerWidth() ||
						0;
					var ch =
						container.find( selectors.ammCanvas ).outerHeight() ||
						0;
					if ( ! cw || ! ch ) {
						return null;
					}
					return {
						left: ( parsed.x / 100 ) * cw,
						top: ( parsed.y / 100 ) * ch,
						right: ( ( parsed.x + parsed.w ) / 100 ) * cw,
						bottom: ( ( parsed.y + parsed.h ) / 100 ) * ch,
						width: ( parsed.w / 100 ) * cw,
						height: ( parsed.h / 100 ) * ch,
					};
				} catch ( e ) {
					return null;
				}
			}

			function clampUiToRestriction( ui, $el ) {
				var rect = getRestrictionRectPx();
				if ( ! rect ) return ui;

				var m = cpbGetCanvasOverlayMetrics();
				var elW = $el.outerWidth() || 0;
				var elH = $el.outerHeight() || 0;
				var minLeft = m.offsetLeft + rect.left;
				var minTop = m.offsetTop + rect.top;
				var maxLeft = m.offsetLeft + rect.right - elW;
				var maxTop = m.offsetTop + rect.bottom - elH;
				ui.position.left = Math.max(
					minLeft,
					Math.min( maxLeft, ui.position.left )
				);
				ui.position.top = Math.max(
					minTop,
					Math.min( maxTop, ui.position.top )
				);
				return ui;
			}

			function cpbClampImageResizeToRestriction( ui ) {
				var rect = getRestrictionRectPx();
				if ( ! rect ) {
					return;
				}

				var m = cpbGetCanvasOverlayMetrics();
				var minLeft = m.offsetLeft + rect.left;
				var minTop = m.offsetTop + rect.top;
				ui.position.left = Math.max( minLeft, ui.position.left );
				ui.position.top = Math.max( minTop, ui.position.top );

				var maxW = Math.max(
					50,
					m.offsetLeft + rect.right - ui.position.left
				);
				var maxH = Math.max(
					50,
					m.offsetTop + rect.bottom - ui.position.top
				);
				var w = ui.size.width;
				var h = ui.size.height;

				if ( w <= maxW && h <= maxH ) {
					return;
				}

				var scale = Math.min( maxW / w, maxH / h );
				ui.size.width = Math.max( 50, w * scale );
				ui.size.height = Math.max( 50, h * scale );
			}

			function cpbShouldShowToolbarRemoveBg() {
				if (
					typeof window.cpbpwcShouldShowToolbarRemoveBg ===
					'function'
				) {
					return window.cpbpwcShouldShowToolbarRemoveBg();
				}
				return (
					cpbpwcSettingFlagOn( 'remove_background' ) ||
					cpbpwcSettingFlagOn( 'remove_background_clipart' )
				);
			}

			function cpbIsRemoveBackgroundEnabled() {
				if (
					typeof window.cpbpwcIsRemoveBackgroundEnabled ===
					'function'
				) {
					return window.cpbpwcIsRemoveBackgroundEnabled();
				}
				return cpbpwcSettingFlagOn( 'remove_background' );
			}

			// Image the customer last clicked or dragged (see the mousedown below).
			var cpbLastTouchedImageBoxId = '';
			container.on(
				'mousedown touchstart',
				'.imageBoxDR',
				function () {
					cpbLastTouchedImageBoxId = this.id || '';
				}
			);

			function cpbGetToolbarClipartRemoveBgTarget() {
				var $boxes = container.find( '.imageBoxDR' ).filter( function () {
					return this.id && images[ this.id ];
				} );
				var $visible = $boxes.filter( ':visible' );
				if ( $visible.length ) {
					$boxes = $visible;
				}
				if ( ! $boxes.length ) {
					return null;
				}
				// Prefer the image the customer last touched, else the newest one.
				var $picked = cpbLastTouchedImageBoxId
					? $boxes.filter( function () {
						return this.id === cpbLastTouchedImageBoxId;
					} )
					: $();
				if ( ! $picked.length ) {
					var newest = -1;
					$boxes.each( function () {
						var delta = parseInt( images[ this.id ].delta, 10 );
						delta = isNaN( delta ) ? 0 : delta;
						if ( delta >= newest ) {
							newest = delta;
							$picked = $( this );
						}
					} );
				}
				var targetId = $picked.first().attr( 'id' );
				return targetId && images[ targetId ]
					? { info: images[ targetId ], $box: $picked.first() }
					: null;
			}

			function cpbIsClipartRemoveBackgroundEnabled() {
				if (
					typeof window.cpbpwcIsClipartRemoveBackgroundEnabled ===
					'function'
				) {
					return window.cpbpwcIsClipartRemoveBackgroundEnabled();
				}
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
			}

			function cpbSetRemoveBackgroundVisible( visible ) {
				var $btn = container.find( '.cpb-remove-bg-btn' );
				var $sep = container.find( '.cpb-remove-bg-sep' );
				if ( ! $btn.length ) {
					return;
				}
				// Keep toolbar Remove BG visible whenever the product setting is on.
				if ( cpbShouldShowToolbarRemoveBg() ) {
					$btn.css( 'display', 'inline-flex' );
					$sep.css( 'display', '' );
					if ( ! visible ) {
						$btn.prop( 'disabled', false ).removeClass( 'is-busy' );
					}
				} else {
					$btn
						.css( 'display', 'none' )
						.prop( 'disabled', false )
						.removeClass( 'is-busy' );
					$sep.css( 'display', 'none' );
				}
			}

			function cpbApplyRemovedBackgroundToClipart(
				image_info,
				blob,
				done
			) {
				var reader = new FileReader();
				reader.onload = function () {
					var dataUrl = reader.result;
					var img = new Image();
					img.onload = function () {
						var old = image_info.img;
						if ( old ) {
							if ( typeof old.price !== 'undefined' ) {
								img.price = old.price;
							}
							if ( old._cpbpwcUserClipartUpload ) {
								img._cpbpwcUserClipartUpload = true;
							}
							if ( old._cpbpwcSkipPrice ) {
								img._cpbpwcSkipPrice = true;
							}
						}
						image_info.img = img;
						container.trigger( {
							type: 'CanvasPreChange',
							value: image_info,
							on: 'removeBackgroundImage',
						} );
						MemeGeneratorAPI.canvas_reset( canvas_info.img );
						MemeGeneratorAPI.drawBrushesPoints();
						MemeGeneratorAPI.canvas_addimage( null, null );
						MemeGeneratorAPI.canvas_filltext( null, null );
						container.trigger( {
							type: 'CanvasPostChange',
							value: image_info,
							on: 'removeBackgroundImage',
						} );
						cpbScheduleCanvasSnapshot();
						if ( typeof done === 'function' ) {
							done();
						}
					};
					img.onerror = function () {
						if ( typeof done === 'function' ) {
							done();
						}
					};
					img.src = dataUrl;
				};
				reader.onerror = function () {
					if ( typeof done === 'function' ) {
						done();
					}
				};
				reader.readAsDataURL( blob );
			}

			function cpbRemoveBackgroundFromClipart( image_info, $btn ) {
				if ( ! cpbIsClipartRemoveBackgroundEnabled() ) {
					return;
				}
				if (
					typeof window.cpbpwcRemoveBackgroundFromImage !== 'function'
				) {
					return;
				}
				if (
					! image_info ||
					! image_info.img ||
					( $btn && $btn.hasClass( 'is-busy' ) )
				) {
					return;
				}

				var workingLabel =
					( canvas_info.i18n &&
						canvas_info.i18n.removeBackgroundWorkingText ) ||
					( window.cpbpwcRemoveBackgroundI18n &&
						window.cpbpwcRemoveBackgroundI18n.working() ) ||
					'Removing background…';
				var failedLabel =
					( canvas_info.i18n &&
						canvas_info.i18n.removeBackgroundFailedText ) ||
					( window.cpbpwcRemoveBackgroundI18n &&
						window.cpbpwcRemoveBackgroundI18n.failed() ) ||
					'Could not remove the background. Please try again.';
				var loadingLabel =
					( canvas_info.i18n &&
						canvas_info.i18n.removeBackgroundLoadingText ) ||
					( window.cpbpwcRemoveBackgroundI18n &&
						window.cpbpwcRemoveBackgroundI18n.loading &&
						window.cpbpwcRemoveBackgroundI18n.loading() ) ||
					'Preparing…';

				if ( $btn && $btn.length ) {
					$btn.addClass( 'is-busy' ).prop( 'disabled', true );
				}

				// Overlay only on the selected clipart box — not the full canvas.
				var $clipHost = container.find( '#' + image_info.id );
				if ( ! $clipHost.length && $btn && $btn.length ) {
					$clipHost = $btn.closest( '.imageBoxDR' );
				}
				if ( typeof window.cpbpwcShowRemoveBgOverlay === 'function' ) {
					window.cpbpwcShowRemoveBgOverlay(
						container,
						workingLabel,
						'',
						$clipHost
					);
				}

				var source = image_info.img.src || image_info.img;
				var resetBtn = function () {
					if ( $btn && $btn.length ) {
						$btn
							.removeClass( 'is-busy' )
							.prop( 'disabled', false );
					}
				};
				var onProgress = function ( key, current, total ) {
					var title = workingLabel;
					var sub = '';
					if (
						key &&
						String( key ).indexOf( 'fetch' ) !== -1 &&
						total > 0
					) {
						var pct = Math.max(
							0,
							Math.min(
								99,
								Math.round( ( current / total ) * 100 )
							)
						);
						title = loadingLabel;
						sub = pct + '%';
					} else if ( key === 'library' && current < total ) {
						title = loadingLabel;
					}
					if (
						typeof window.cpbpwcUpdateRemoveBgOverlay === 'function'
					) {
						window.cpbpwcUpdateRemoveBgOverlay(
							container,
							title,
							sub,
							$clipHost
						);
					}
				};

				window
					.cpbpwcRemoveBackgroundFromImage( source, onProgress )
					.then( function ( blob ) {
						cpbApplyRemovedBackgroundToClipart(
							image_info,
							blob,
							function () {
								if (
									typeof window.cpbpwcHideRemoveBgOverlay ===
									'function'
								) {
									window.cpbpwcHideRemoveBgOverlay(
										container,
										$clipHost
									);
								}
								resetBtn();
							}
						);
					} )
					.catch( function ( err ) {
						if ( window.console && console.error ) {
							console.error( '[CPB Remove BG]', err );
						}
						if (
							typeof window.cpbpwcHideRemoveBgOverlay ===
							'function'
						) {
							window.cpbpwcHideRemoveBgOverlay(
								container,
								$clipHost
							);
						}
						if (
							typeof window.cpbpwcShowNotification === 'function'
						) {
							window.cpbpwcShowNotification( failedLabel, 3500 );
						}
						resetBtn();
					} );
			}

			function cpbApplyRemovedBackgroundBlob( blob, done ) {
				var reader = new FileReader();
				reader.onload = function () {
					var dataUrl = reader.result;
					var img = new Image();
					img.onload = function () {
						canvas_info.img = img;
						container.trigger( {
							type: 'CanvasPreChange',
							value: canvas_info.img,
							on: 'removeBackground',
						} );
						MemeGeneratorAPI.canvas_reset( canvas_info.img );
						MemeGeneratorAPI.drawBrushesPoints();
						MemeGeneratorAPI.canvas_addimage( null, null );
						MemeGeneratorAPI.canvas_filltext( null, null );
						container.trigger( {
							type: 'CanvasPostChange',
							value: canvas_info.img,
							on: 'removeBackground',
						} );
						cpbSyncSidebarThumbnailFromCanvas();
						cpbSyncMultiViewBackground();
						cpbScheduleCanvasSnapshot();
						if ( typeof done === 'function' ) {
							done();
						}
					};
					img.onerror = function () {
						if ( typeof done === 'function' ) {
							done();
						}
					};
					img.src = dataUrl;
				};
				reader.onerror = function () {
					if ( typeof done === 'function' ) {
						done();
					}
				};
				reader.readAsDataURL( blob );
			}

			function cpbGetCanvasPreviewSrc() {
				try {
					var cv = container.find( '.amm_canvas' ).get( 0 );
					if ( cv && cv.toDataURL ) {
						return cv.toDataURL( 'image/png' );
					}
				} catch ( err ) {}
				return ( canvas_info.img && canvas_info.img.src ) || '';
			}

			// Toolbar Remove BG with no image on the design: open the upload
			// dialog and remove the background as soon as the photo lands.
			var cpbPendingToolbarRemoveBgAt = 0;
			container.on( 'CanvasPostChange', function ( ev ) {
				if (
					! cpbPendingToolbarRemoveBgAt ||
					ev.on !== 'addImage' ||
					! ev.value ||
					! ev.value._cpbpwcUserClipartUpload
				) {
					return;
				}
				var fresh = Date.now() - cpbPendingToolbarRemoveBgAt < 300000;
				cpbPendingToolbarRemoveBgAt = 0;
				if ( ! fresh ) {
					return;
				}
				window.setTimeout( function () {
					var target = cpbGetToolbarClipartRemoveBgTarget();
					if ( target ) {
						cpbRemoveBackgroundFromClipart(
							target.info,
							target.$box.find( '.remove-bg-box-amm' ).first()
						);
					}
				}, 60 );
			} );

			container.on( 'click', '.cpb-remove-bg-btn', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				if ( ! cpbShouldShowToolbarRemoveBg() ) {
					return;
				}
				if (
					typeof window.cpbpwcRemoveBackgroundFromImage !== 'function'
				) {
					return;
				}
				var $btn = $( this );
				if ( $btn.hasClass( 'is-busy' ) ) {
					return;
				}

				// Customer photos / clipart: work on the latest image on the design.
				if ( cpbIsClipartRemoveBackgroundEnabled() ) {
					var clipTarget = cpbGetToolbarClipartRemoveBgTarget();
					if ( clipTarget ) {
						cpbRemoveBackgroundFromClipart(
							clipTarget.info,
							clipTarget.$box.find( '.remove-bg-box-amm' ).first()
						);
						return;
					}
					if ( ! cpbIsRemoveBackgroundEnabled() ) {
						cpbPendingToolbarRemoveBgAt = Date.now();
						container
							.find( '.fileUpload:visible' )
							.first()
							.trigger( 'click' );
						return;
					}
				}

				if ( ! cpbIsRemoveBackgroundEnabled() || ! canvas_info.img ) {
					return;
				}

				var workingLabel =
					( canvas_info.i18n &&
						canvas_info.i18n.removeBackgroundWorkingText ) ||
					( window.cpbpwcRemoveBackgroundI18n &&
						window.cpbpwcRemoveBackgroundI18n.working() ) ||
					'Removing background…';
				var failedLabel =
					( canvas_info.i18n &&
						canvas_info.i18n.removeBackgroundFailedText ) ||
					( window.cpbpwcRemoveBackgroundI18n &&
						window.cpbpwcRemoveBackgroundI18n.failed() ) ||
					'Could not remove the background. Please try again.';
				var idleLabel =
					( canvas_info.i18n &&
						canvas_info.i18n.removeBackgroundText ) ||
					( window.cpbpwcRemoveBackgroundI18n &&
						window.cpbpwcRemoveBackgroundI18n.label() ) ||
					'Remove Background';
				var loadingLabel =
					( canvas_info.i18n &&
						canvas_info.i18n.removeBackgroundLoadingText ) ||
					( window.cpbpwcRemoveBackgroundI18n &&
						window.cpbpwcRemoveBackgroundI18n.loading &&
						window.cpbpwcRemoveBackgroundI18n.loading() ) ||
					'Preparing…';

				var beforeSrc = cpbGetCanvasPreviewSrc();
				$btn.addClass( 'is-busy' ).prop( 'disabled', true );
				$btn.find( '.cpb-remove-bg-label' ).text( workingLabel );
				if ( typeof window.cpbpwcShowRemoveBgOverlay === 'function' ) {
					window.cpbpwcShowRemoveBgOverlay(
						container,
						workingLabel,
						''
					);
				}

				var source = canvas_info.img.src || canvas_info.img;
				var resetRemoveBgBtn = function () {
					$btn.removeClass( 'is-busy' ).prop( 'disabled', false );
					$btn.find( '.cpb-remove-bg-label' ).text( idleLabel );
				};
				var onRemoveBgProgress = function ( key, current, total ) {
					var title = workingLabel;
					var sub = '';
					if (
						key &&
						String( key ).indexOf( 'fetch' ) !== -1 &&
						total > 0
					) {
						var pct = Math.max(
							0,
							Math.min( 99, Math.round( ( current / total ) * 100 ) )
						);
						title = loadingLabel;
						sub = pct + '%';
						$btn
							.find( '.cpb-remove-bg-label' )
							.text( loadingLabel + ' ' + pct + '%' );
					} else if ( key === 'library' && current < total ) {
						title = loadingLabel;
						$btn.find( '.cpb-remove-bg-label' ).text( loadingLabel );
					} else {
						$btn.find( '.cpb-remove-bg-label' ).text( workingLabel );
					}
					if (
						typeof window.cpbpwcUpdateRemoveBgOverlay === 'function'
					) {
						window.cpbpwcUpdateRemoveBgOverlay(
							container,
							title,
							sub
						);
					}
				};

				window
					.cpbpwcRemoveBackgroundFromImage( source, onRemoveBgProgress )
					.then( function ( blob ) {
						var applyAndReset = function () {
							cpbApplyRemovedBackgroundBlob( blob, function () {
								if (
									typeof window.cpbpwcHideRemoveBgOverlay ===
									'function'
								) {
									window.cpbpwcHideRemoveBgOverlay( container );
								}
								resetRemoveBgBtn();
							} );
						};
						if (
							typeof window.cpbpwcPlayRemoveBgSlideReveal ===
								'function' &&
							beforeSrc
						) {
							window.cpbpwcPlayRemoveBgSlideReveal(
								container,
								beforeSrc,
								blob,
								applyAndReset
							);
						} else {
							applyAndReset();
						}
					} )
					.catch( function ( err ) {
						if ( window.console && console.error ) {
							console.error( '[CPB Remove BG]', err );
						}
						if (
							typeof window.cpbpwcHideRemoveBgOverlay ===
							'function'
						) {
							window.cpbpwcHideRemoveBgOverlay( container );
						}
						if (
							typeof window.cpbpwcShowNotification === 'function'
						) {
							window.cpbpwcShowNotification( failedLabel, 3500 );
						}
						resetRemoveBgBtn();
					} );
			} );

			container
				.find( '#amm-input-upload-image-meme-responsive' )
				.change( function ( e ) {
					var reader = new FileReader();

					reader.onload = function ( event ) {
						canvas_info.img = new Image();

						canvas_info.img.onload = function () {
							container.trigger( {
								type: 'CanvasPreChange',
								value: canvas_info.img,
								on: 'uploadImage',
							} );

							MemeGeneratorAPI.canvas_reset( canvas_info.img );
							MemeGeneratorAPI.drawBrushesPoints();
							MemeGeneratorAPI.canvas_addimage( null, null );
							MemeGeneratorAPI.canvas_filltext( null, null );
							container.trigger( {
								type: 'CanvasPostChange',
								value: canvas_info.img,
								on: 'uploadImage',
							} );

							cpbSyncSidebarThumbnailFromCanvas();
							cpbSyncMultiViewBackground();
							cpbpwcApplyUserUploadBackgroundPrice();
							cpbSetRemoveBackgroundVisible( true );
							if (
								typeof window.cpbpwcPreloadRemoveBackground ===
								'function'
							) {
								window.cpbpwcPreloadRemoveBackground();
							}
						};

						canvas_info.img.src = event.target.result;
						formDataMemeGeneratorData.append(
							'originalMeme',
							e.target.files[ 0 ]
						);

						$( window ).resize();
					};

					reader.readAsDataURL( e.target.files[ 0 ] );
				} );

			function prepareGenerateMeme( link, canvasId, filename ) {
				link.href = document.getElementById( canvasId ).toDataURL();
				link.download = filename;
			}

			container.on( 'input change', '.ow.EventChange[var="lineWidth"]', function () {
				var raw = parseInt( $( this ).val(), 10 );
				if ( isNaN( raw ) ) {
					raw = 0;
				}
				var clamped = Math.max( 0, Math.min( 9, raw ) );
				if ( String( $( this ).val() ) !== String( clamped ) ) {
					$( this ).val( clamped );
				}
			} );

			container.on( 'input change', '.EventChange', function ( event ) {
				var value = event.target.value;
				if (
					$( this ).attr( 'type' ) == 'checkbox' &&
					! $( this ).is( ':checked' )
				)
					value = 0;

				var $this = $( this );
				var varAttr = $this.attr( 'var' ) || '';
				var variables = varAttr.split( ',' );
				var id = MemeGenerator.get_text_id(
					$this.closest( '.wrapper-text' ).attr( 'delta' )
				);
				if ( ! texts[ id ] ) {
					return;
				}

				var prevFontSize =
					parseInt( texts[ id ].inputFontSize, 10 ) ||
					parseInt( texts[ id ].fontSize, 10 ) ||
					50;
				var isFontSizeChange =
					variables.indexOf( 'fontSize' ) !== -1 ||
					variables.indexOf( 'inputFontSize' ) !== -1 ||
					$this.hasClass( 'InputFontSize' );

				if ( $this.hasClass( 'ow' ) && $this.attr( 'var' ) === 'lineWidth' ) {
					var lw = parseInt( value, 10 );
					if ( isNaN( lw ) ) {
						lw = 0;
					}
					lw = Math.max( 0, Math.min( 9, lw ) );
					value = lw;
					$this.val( lw );
				}

				if (
					$this.hasClass( 'InputShadow' ) ||
					varAttr === 'shadowBlur'
				) {
					if ( $this.is( ':checked' ) ) {
						var blur = parseInt( $this.attr( 'value' ), 10 );
						if ( ! blur || isNaN( blur ) ) {
							blur = 5;
						}
						value = blur;
						$this.attr( 'value', blur );
						if (
							! texts[ id ].shadowColor ||
							texts[ id ].shadowColor === 'transparent'
						) {
							texts[ id ].shadowColor = 'rgba(0,0,0,0.55)';
						}
					} else {
						value = 0;
					}
				}

				if (
					$this.hasClass( 'InputUpperCase' ) ||
					varAttr === 'toUpperCase'
				) {
					value = $this.is( ':checked' ) ? 1 : 0;
				}

				if ( isFontSizeChange ) {
					var fs = parseInt( value, 10 );
					if ( isNaN( fs ) ) {
						fs = prevFontSize;
					}
					// While typing, allow incomplete values; commit clamp on change/blur.
					if ( event.type === 'change' || String( value ).length >= 2 ) {
						fs = Math.max( 10, Math.min( 100, fs ) );
						value = fs;
						$this.val( fs );
					} else if ( fs < 10 ) {
						// Keep raw short value in the field, but don't apply tiny sizes yet.
						return;
					} else {
						value = fs;
					}
				}

				var alreadyApplied = true;
				$.each( variables, function ( index, variable ) {
					if (
						String( texts[ id ][ variable ] ) !== String( value )
					) {
						alreadyApplied = false;
					}
				} );
				if ( alreadyApplied && event.type === 'change' ) {
					return;
				}

				$.each( variables, function ( index, variable ) {
					texts[ id ][ variable ] = value;
				} );

				if ( isFontSizeChange ) {
					texts[ id ].fontSize = parseInt( value, 10 ) || prevFontSize;
					texts[ id ].inputFontSize = texts[ id ].fontSize;
					texts[ id ].lockFontSize = true;
					MemeGeneratorAPI.fitTextBoxToFontSize( texts[ id ] );
				}

				container.trigger( {
					type: 'CanvasPreChange',
					value: variables[ 0 ] || varAttr,
					on: 'buttonsEventChange',
				} );

				MemeGeneratorAPI.canvas_reset( canvas_info.img );
				MemeGeneratorAPI.drawBrushesPoints();
				MemeGeneratorAPI.canvas_addimage( null, null );
				MemeGeneratorAPI.canvas_filltext( null, null );
				container.trigger( {
					type: 'CanvasPostChange',
					value: variables[ 0 ] || varAttr,
					on: 'buttonsEventChange',
				} );
			} );

			container.click( function ( event ) {
				if (
					! $( event.target ).closest(
						'.amm-popup, .amm-popup-trigger'
					).length
				) {
					if ( container.find( '.amm-popup' ).is( ':visible' ) ) {
						container.find( '.amm-popup-trigger.opened' ).click();
					}
				}
			} );

			container.on(
				'click',
				'.wrapper_canvas_background',
				function ( event ) {
					event.preventDefault();
					MemeGenerator.focusout();
				}
			);

			container.on( 'click', '.moreOption', function ( event ) {
				var delta = $( this )
					.closest( '.wrapper-text' )
					.attr( 'delta' );
				if ( $( this ).hasClass( 'opened' ) ) {
					$( this )
						.closest( '.wrapper-text' )
						.find( '.wrapperRenderPopupMoreOptions' )
						.remove();

					$( this ).removeClass( 'opened' );
				} else {
					container.find( '.amm-popup-trigger.opened' ).click();
					$( this ).addClass( 'opened' );

					var id = MemeGenerator.get_text_id( delta );
					texts[ id ].elementChanged = $( this );
					MemeGeneratorAPI.popupMoreOption( texts[ id ] );
					texts[ id ].elementChanged = null;
				}
				event.preventDefault();
			} );

			container.on( 'CanvasPreChange', function ( event ) {
				if ( event.on == 'dragText' || event.on == 'resizeText' ) {
					var id = 'text_' + canvas_info.id + '_' + event.value.delta;
					if ( event.on == 'resizeText' ) {
						texts[ id ].ratioWidth =
							event.value.ui.size.width /
							container.find( selectors.ammCanvas ).width();
						texts[ id ].ratioHeight =
							event.value.ui.size.height /
							container.find( selectors.ammCanvas ).height();
					}
					texts[ id ].ratioTop =
						event.value.ui.position.top /
						container.find( selectors.ammCanvas ).height();
					texts[ id ].ratioLeft =
						event.value.ui.position.left /
						container.find( selectors.ammCanvas ).width();
					MemeGenerator.focusout();
				}
				if ( event.on == 'dragImage' || event.on == 'resizeImage' ) {
					var id =
						'imageBoxDR_' +
						canvas_info.id +
						'_' +
						event.value.delta;
					var m = cpbGetCanvasOverlayMetrics();
					if ( event.on == 'resizeImage' ) {
						images[ id ].ratioWidth =
							event.value.ui.size.width / m.displayW;
						images[ id ].ratioHeight =
							event.value.ui.size.height / m.displayH;
					}
					images[ id ].ratioTop =
						( event.value.ui.position.top - m.offsetTop ) /
						m.displayH;
					images[ id ].ratioLeft =
						( event.value.ui.position.left - m.offsetLeft ) /
						m.displayW;
					MemeGenerator.focusout();
				}
				if ( ! container.hasClass( 'amm_loaded' ) ) {
					container.addClass( 'amm_loaded' );
					canvas_info.onLoad( canvas_info );
					// Store fonts are web fonts the canvas cannot use until loaded; load them
					// up front and redraw so text (and saved designs) never use a fallback font.
					if (
						document.fonts &&
						document.fonts.load &&
						typeof cpbpwc !== 'undefined' &&
						cpbpwc.data &&
						cpbpwc.data.fonts &&
						cpbpwc.data.fonts.length
					) {
						Promise.all(
							cpbpwc.data.fonts.map( function ( family ) {
								return Promise.all( [
									document.fonts.load( '40px "' + family + '"' ),
									document.fonts.load( 'bold 40px "' + family + '"' ),
								] ).catch( function () {} );
							} )
						).then( function () {
							MemeGeneratorAPI.canvas_reset( canvas_info.img );
							MemeGeneratorAPI.drawBrushesPoints();
							MemeGeneratorAPI.canvas_addimage( null, null );
							MemeGeneratorAPI.canvas_filltext( null, null );
						} );
					}
					setTimeout( function () {
						cpbRefreshAllClipartRemoveBgControls();
					}, 50 );
				}
			} );

			container.on( 'CanvasPostChange', function ( event ) {
				switch ( event.on ) {
					case 'fillText':
					case 'addImage':
					case 'brushes':
					case 'resetTexts':
					case 'resetImages':
					case 'resetBrushes':
						if (
							! texts.empty ||
							brushespoints.length ||
							images.length
						) {
							container
								.find( '.generate_meme' )
								.removeAttr( 'disabled' );
						} else
							container
								.find( '.generate_meme' )
								.attr( 'disabled', 'disabled' );
						break;
				}
			} );

			container.on( 'CanvasPostChange', function ( event ) {
				if ( cpbHistApplying ) return;

				var on = event.on;
				if ( on === 'selectImage' ) {
					/*
					 * Side/shirt restore already rebuilt stacks — do not wipe them.
					 * Virgin loads need an immediate baseline so the first edit is undoable.
					 */
					if ( ! cpbUndoStack.length ) {
						clearTimeout( cpbHistTimer );
						cpbPushCanvasSnapshot();
					}
					cpbUpdateToolbarUndoRedo();
					return;
				}
				if (
					[
						'fillText',
						'addImage',
						'deleteMergeImage',
						'dragText',
						'resizeText',
						'dragImage',
						'resizeImage',
						'rotateImage',
						'rotateText',
						'buttonsEventChange',
						'uploadImage',
						'changeColor',
						'resetBrushes',
						'resetTexts',
						'resetImages',
						'brushes',
					].indexOf( on ) !== -1
				) {
					cpbScheduleCanvasSnapshot( on );
				}
			} );

			container.on( 'OnChangeColor', function ( event ) {
				cpbFlushPendingSnapshot( 'changeColor' );
				var id = 'text_' + canvas_info.id + '_' + event.delta;
				if ( event.on == 'text' ) texts[ id ].textColor = event.color;
				else if ( event.on == 'outline' )
					texts[ id ].strokeColor = event.color;
				else if ( event.on == 'brushes' ) {
					pointOptions.strokeStyle = event.color;
				}
				container.trigger( {
					type: 'CanvasPreChange',
					value: event,
					on: 'changeColor',
				} );

				MemeGeneratorAPI.canvas_reset( canvas_info.img );
				MemeGeneratorAPI.drawBrushesPoints();
				MemeGeneratorAPI.canvas_addimage( null, null );
				MemeGeneratorAPI.canvas_filltext( null, null );
				container.trigger( {
					type: 'CanvasPostChange',
					value: event,
					on: 'changeColor',
				} );
			} );

			var brush = false;

			var cpbDrawModeHideSelector =
				'#amm-merge-image-trigger, #amm-brushes, .wrapper-memes-preview-operations .responsive-button, #amm-download-image-responsive, #amm-reset-responsive, #amm-ai-creative-responsive, .wrapper-memes-preview-operations .add_textbox, .cpb-canvas-toolbar-wrap';

			$( container ).on(
				'click',
				'#amm-brushes, #amm-clear-brush, #amm-stop-brushing',
				function ( event ) {
					event.preventDefault();
					switch ( this.id ) {
						case 'amm-brushes':
							canvas_info.canvas.addClass( 'MouseCrossHair' );
							container
								.find( '.boxDR, .imageBoxDR' )
								.addClass( 'ForceHide' );
							container
								.find( '.wrapper-amm-stop-brushes' )
								.addClass( 'show' );
							container.find( cpbDrawModeHideSelector ).hide();
							brush = true;
							if ( ! $( '*' ).hasClass( 'pickpop-brushes' ) ) {
							}
							break;

						case 'amm-stop-brushing':
							canvas_info.canvas.removeClass( 'MouseCrossHair' );
							container
								.find( '.boxDR, .imageBoxDR' )
								.removeClass( 'ForceHide' );
							container
								.find( '.wrapper-amm-stop-brushes' )
								.removeClass( 'show' );
							container.find( cpbDrawModeHideSelector ).show();
							if ( MemeGenerator.is_responsive() ) {
								container
									.find(
										'.wrapper-memes-preview-operations .responsive-button'
									)
									.show();
							}
							brush = false;
							break;

						case 'amm-clear-brush':
							brushespoints.reset();
							MemeGeneratorAPI.canvas_reset( canvas_info.img );
							MemeGeneratorAPI.canvas_addimage( null, null );
							MemeGeneratorAPI.canvas_filltext( null, null );
							MemeGeneratorAPI.drawBrushesPoints();
							break;
					}
				}
			);

			var isMouseDown = false;
			var draw = container.find( selectors.ammCanvas ).get( 0 );
			document.addEventListener(
				'mouseup',
				function () {
					isMouseDown = false;
					if (
						brush &&
						brushespoints.length &&
						brushespoints[ brushespoints.length - 1 ] != null
					) {
						brushespoints[ brushespoints.length ] = null;
					}
				},
				false
			);

			draw.addEventListener(
				'mousedown',
				function ( e ) {
					e.preventDefault();
					isMouseDown = true;
				},
				false
			);

			draw.addEventListener( 'mousemove', amm_brushing, false );

			function amm_brushing( event ) {
				if ( brush ) {
					if ( isMouseDown ) {
						var x, y;
						var element = container
							.find( selectors.ammCanvas )
							.get( 0 );
						var rect = element.getBoundingClientRect();
						var scrollTop = document.documentElement.scrollTop
							? document.documentElement.scrollTop
							: document.body.scrollTop;
						var scrollLeft = document.documentElement.scrollLeft
							? document.documentElement.scrollLeft
							: document.body.scrollLeft;
						var elementLeft = rect.left + scrollLeft;
						var elementTop = rect.top + scrollTop;
						if ( document.all ) {
							x = event.clientX + scrollLeft - elementLeft;
							y = event.clientY + scrollTop - elementTop;
						} else {
							x = event.pageX - elementLeft;
							y = event.pageY - elementTop;
						}

						var point = new Point( x, y );
						point.strokeStyle = pointOptions.strokeStyle;
						point.lineWidth = pointOptions.lineWidth || 3;

						var ratio_width_responsive =
							canvas_info.final_width /
							container.find( selectors.ammCanvas ).width();
						var ratio_height_responsive =
							canvas_info.final_height /
							container.find( selectors.ammCanvas ).height();
						point.x = point.x * ratio_width_responsive;
						point.y = point.y * ratio_height_responsive;
						brushespoints[ brushespoints.length ] = point;
						lastPoint = point;
						if ( ! cpbBrushSpaceW || ! cpbBrushSpaceH ) {
							cpbBrushSpaceW = canvas_info.final_width;
							cpbBrushSpaceH = canvas_info.final_height;
						}
						container.trigger( {
							type: 'CanvasPreChange',
							value: brushespoints,
							on: 'brushes',
						} );

						MemeGeneratorAPI.canvas_reset( canvas_info.img );
						MemeGeneratorAPI.canvas_addimage( null, null );
						MemeGeneratorAPI.canvas_filltext( null, null );
						MemeGeneratorAPI.drawBrushesPoints();
						container.trigger( {
							type: 'CanvasPostChange',
							value: brushespoints,
							on: 'brushes',
						} );

						delete x,
							y,
							element,
							rect,
							scrollTop,
							scrollLeft,
							elementLeft,
							elementTop,
							point;
					}
				}
			}

			draw.addEventListener(
				'touchstart',
				function ( e ) {
					mousePos = getTouchPos( draw, e );

					var touch = e.touches[ 0 ];
					var mouseEvent = new MouseEvent( 'mousedown', {
						clientX: touch.clientX,
						clientY: touch.clientY,
					} );
					draw.dispatchEvent( mouseEvent );
				},
				false
			);

			draw.addEventListener(
				'touchend',
				function ( e ) {
					var mouseEvent = new MouseEvent( 'mouseup', {} );
					draw.dispatchEvent( mouseEvent );
				},
				false
			);

			draw.addEventListener(
				'touchmove',
				function ( e ) {
					if ( e.changedTouches.length == 0 ) {
						draw.dispatchEvent( new MouseEvent( 'mouseup', {} ) );
					} else {
						var touch = e.touches[ 0 ];
						var mouseEvent = new MouseEvent( 'mousemove', {
							clientX: touch.clientX,
							clientY: touch.clientY,
						} );
						draw.dispatchEvent( mouseEvent );
					}
				},
				false
			);

			function getTouchPos( canvasDom, touchEvent ) {
				var rect = canvasDom.getBoundingClientRect();
				return {
					x: touchEvent.touches[ 0 ].clientX - rect.left,
					y: touchEvent.touches[ 0 ].clientY - rect.top,
				};
			}

			$( container ).on(
				'hover',
				'.wrapper_select_image_amm img',
				function ( ev ) {
					var title = $( this ).attr( 'title' );
					if ( ev.type == 'mouseenter' ) {
						container
							.find( '.wrapper_hover_title_meme_amm' )
							.text( title );
					}
					if ( ev.type == 'mouseleave' ) {
						container
							.find( '.wrapper_hover_title_meme_amm' )
							.text(
								$( '.SI_amm_selected img' ).attr( 'title' )
							);
					}
				}
			);

			container.find( '.generate_meme' ).click( function ( event ) {
				if ( ! canvas_info.downloadGeneratedImage ) {
					event.preventDefault();
				}

				var _this = $( this );
				var all_texts = [];

				$.each( texts.keys, function ( index, id ) {
					if ( texts[ id ].text ) all_texts.push( texts[ id ].text );
				} );

				var sourceCanvas = canvas_info.canvas.get( 0 );
				var dataURL = sourceCanvas.toDataURL();

				if (
					canvas_info.downloadGeneratedImage &&
					window.cpbpwcPrintExport &&
					typeof window.cpbpwcPrintExport.isEnabled === 'function' &&
					window.cpbpwcPrintExport.isEnabled()
				) {
					event.preventDefault();
					var printName =
						container
							.find( selectors.wrapperHoverTitleMemeAmm )
							.text() || 'design';
					var preparing = (
						( typeof cpbpwc !== 'undefined' &&
							cpbpwc.i18n &&
							cpbpwc.i18n.printExportPreparingText ) ||
						( typeof cpbpwc !== 'undefined' &&
							cpbpwc.data &&
							cpbpwc.data.i18n &&
							cpbpwc.data.i18n.printExportPreparingText ) ||
						'Preparing print file…'
					);
					_this.addClass( 'cpbpwc-print-exporting' ).attr( 'aria-busy', 'true' );
					if ( typeof window.cpbpwcShowNotification === 'function' ) {
						window.cpbpwcShowNotification( preparing, 2500 );
					}
					window.cpbpwcPrintExport
						.downloadFromCanvas( sourceCanvas, printName )
						.fail( function ( err ) {
							var msg =
								( typeof err === 'string' && err ) ||
								( typeof cpbpwc !== 'undefined' &&
									cpbpwc.i18n &&
									cpbpwc.i18n.printExportFailedText ) ||
								( typeof cpbpwc !== 'undefined' &&
									cpbpwc.data &&
									cpbpwc.data.i18n &&
									cpbpwc.data.i18n.printExportFailedText ) ||
								'Could not create the print file. Please try again.';
							alert( msg );
						} )
						.always( function () {
							_this
								.removeClass( 'cpbpwc-print-exporting' )
								.removeAttr( 'aria-busy' );
						} );
					return false;
				}

				if ( canvas_info.downloadGeneratedImage ) {
					var image = sourceCanvas
						.toDataURL( 'image/png' )
						.replace( 'image/png', 'image/octet-stream' );
					$( this ).attr(
						'download',
						container
							.find( selectors.wrapperHoverTitleMemeAmm )
							.text() + 'download.png'
					);

					$( this ).attr( 'href', image );
				}

				var file = dataURL;
				formDataMemeGeneratorData.append( 'amm_canvas', file );
				formDataMemeGeneratorData.append(
					'all_texts',
					JSON.stringify( all_texts )
				);

				formDataMemeGeneratorData.append( 'textsIsEmpty', texts.empty );
				formDataMemeGeneratorData.append(
					'drwaIsEmpty',
					brushespoints.length ? false : true
				);

				formDataMemeGeneratorData.append(
					'imagesIsEmpty',
					images.length ? false : true
				);

				canvas_info.onGenerate(
					{
						amm_canvas: file,
						all_texts: all_texts,
						drwaIsEmpty: brushespoints.length,
						imagesIsEmpty: images.length,
					},
					formDataMemeGeneratorData
				);
			} );

			container.on( 'click', '.cpb-color-swatch', function ( event ) {
				event.preventDefault();

				var color = $( this ).data( 'color' );
				var $group = $( this ).closest( '.cpb-color-swatch-group' );
				$group.find( '.cpb-color-swatch' ).removeClass( 'is-active' );
				$( this ).addClass( 'is-active' );
				$group
					.find( '.amm-color-picker' )
					.val( color )
					.trigger( 'change' );
			} );

			container.on( 'change', '.amm-color-picker', function () {
				var on = $( this ).data( 'on' );
				var id = $( this ).attr( 'id' );
				var delta =
					on != 'brushes'
						? $( this ).closest( '.wrapper-text' ).attr( 'delta' )
						: null;
				var hex = $( this ).val().replace( '#', '' );
				if ( on === 'text' || on === 'outline' ) {
					var $group = $( this ).closest( '.cpb-color-swatch-group' );
					if ( $group.length ) {
						var fullHex = '#' + hex;
						$group
							.find( '.cpb-color-swatch' )
							.removeClass( 'is-active' );

						$group
							.find( '.cpb-color-swatch' )
							.filter( function () {
								return (
									(
										$( this ).data( 'color' ) || ''
									).toLowerCase() === fullHex.toLowerCase()
								);
							} )
							.addClass( 'is-active' );
					}
				}
				if ( on == 'brushes' ) {
					container
						.find( '#colorSelectorBrushes div' )
						.css( 'backgroundColor', '#' + hex );
				}
				container.trigger( {
					type: 'OnChangeColor',
					id: id,
					color: '#' + hex,
					this: $( this ),
					on: on,
					delta: delta,
				} );
			} );

			container.on( 'click', '.cpb-product-fill-swatch', function ( event ) {
				event.preventDefault();
				var color = $( this ).data( 'color' );
				container
					.find( '.cpb-product-fill-swatch' )
					.removeClass( 'is-active' );
				$( this ).addClass( 'is-active' );
				cpbApplyProductFillColor( color );
			} );

			container.on( 'change', '.cpb-product-fill-picker', function () {
				cpbApplyProductFillColor( $( this ).val() );
			} );

			/* --- Section 5: export helpers, theme colors, generate / cart --- */
			var MemeGeneratorAPI = {};

			MemeGeneratorAPI.currentScriptPath = function () {
				var scripts = document.querySelectorAll( 'script[src]' );
				var currentScript = scripts[ scripts.length - 1 ].src;
				var currentScriptChunks = currentScript.split( '/' );
				var currentScriptFile =
					currentScriptChunks[ currentScriptChunks.length - 1 ];
				return currentScript.replace( currentScriptFile, '' );
			};

			MemeGeneratorAPI.window_width = function () {
				var paddingLeft = parseInt(
					container
						.find( '.main-container' )
						.css( 'padding-left' )
						.replace( 'px', '' )
				);
				var paddingRight = parseInt(
					container
						.find( '.main-container' )
						.css( 'padding-right' )
						.replace( 'px', '' )
				);
				return $( window ).width() > 600
					? 500
					: $( window ).width() - paddingLeft - paddingRight;
			};

			MemeGeneratorAPI.wrapText = function (
				context,
				text,
				x,
				y,
				maxWidth,
				maxHeight,
				text_info
			) {
				var words = text.split( ' ' );
				var CopyContext = context;
				var spaceLines = 3;
				var line = '';
				var canShrink = ! text_info.lockFontSize;
				if ( words.length == 1 ) {
					line = text;

					var metrics = context.measureText( line );
					while (
						canShrink &&
						metrics.width > maxWidth &&
						text_info.fontSize > 8
					) {
						MemeGeneratorAPI.decrease_font_size(
							context,
							text_info
						);

						metrics = context.measureText( line );
					}
					y += text_info.fontSize;
					context.strokeText( line, x, y + spaceLines );
					context.fillText( line, x, y + spaceLines );
				} else {
					var delta = 0;
					for ( var n = 0; n < words.length; n++ ) {
						var testLine = line + words[ n ] + ' ';
						var metrics = CopyContext.measureText( testLine );
						if ( metrics.width > maxWidth ) {
							while (
								canShrink &&
								( delta + 2 ) * text_info.fontSize +
									spaceLines * ( delta + 2 ) >
									maxHeight &&
								text_info.fontSize > 8
							) {
								MemeGeneratorAPI.decrease_font_size(
									CopyContext,
									text_info
								);
							}
							line = words[ n ] + ' ';
							metrics = CopyContext.measureText( line );
							while (
								canShrink &&
								metrics.width > maxWidth &&
								text_info.fontSize > 8
							) {
								MemeGeneratorAPI.decrease_font_size(
									CopyContext,
									text_info
								);

								metrics = CopyContext.measureText( line );
							}
							delta++;
						} else line += words[ n ] + ' ';
					}
					line = '';

					var delta = 0;
					var top = null;
					for ( var n = 0; n < words.length; n++ ) {
						var testLine = line + words[ n ] + ' ';
						var metrics = context.measureText( testLine );
						if ( metrics.width > maxWidth ) {
							top =
								y +
								text_info.fontSize * ( delta + 1 ) +
								spaceLines * ( delta + 1 );
							context.strokeText( line, x, top );
							context.fillText( line, x, top );
							line = words[ n ] + ' ';
							delta++;
						} else line += words[ n ] + ' ';
					}
					top =
						y +
						text_info.fontSize * ( delta + 1 ) +
						spaceLines * ( delta + 1 );
					context.strokeText( line, x, top );
					context.fillText( line, x, top );
				}
				MemeGeneratorAPI.reset_font_size( context, text_info );
			};

			// Rotate the whole text block around its box centre (x is the
			// horizontal centre, y the box top) when the text has an angle.
			var cpbWrapTextUnrotated = MemeGeneratorAPI.wrapText;
			MemeGeneratorAPI.wrapText = function (
				context,
				text,
				x,
				y,
				maxWidth,
				maxHeight,
				text_info
			) {
				var deg = text_info ? parseFloat( text_info.angle ) || 0 : 0;
				if ( ! deg ) {
					return cpbWrapTextUnrotated.apply( this, arguments );
				}
				var cy = y + maxHeight / 2;
				context.save();
				context.translate( x, cy );
				context.rotate( ( deg * Math.PI ) / 180 );
				context.translate( -x, -cy );
				var result = cpbWrapTextUnrotated.apply( this, arguments );
				context.restore();
				return result;
			};

			MemeGeneratorAPI.drawBrushesPoints = function () {
				var canvas_info = MemeGenerator.get_canvas_info();
				var lastPoint = null;
				var brushesPoints = MemeGenerator.get_brushesPoints();

				$.each( brushesPoints, function ( index, point ) {
					if ( point == undefined || point == null ) {
						lastPoint = point;
					}
					if ( lastPoint !== undefined && lastPoint !== null ) {
						canvas_info.ctx.beginPath();
						canvas_info.ctx.moveTo( lastPoint.x, lastPoint.y );
						canvas_info.ctx.lineTo( point.x, point.y );
						canvas_info.ctx.lineWidth =
							point.lineWidth ||
							( pointOptions && pointOptions.lineWidth ) ||
							3;
						canvas_info.ctx.strokeStyle =
							point.strokeStyle ||
							( pointOptions && pointOptions.strokeStyle ) ||
							'#ffffff';
						canvas_info.ctx.shadowBlur = 0;
						canvas_info.ctx.stroke();
					}
					lastPoint = point;
				} );
			};

			MemeGeneratorAPI.skipWidth = function (
				context,
				textInfo,
				text,
				maxWidth,
				fontSize
			) {
				var FZ = textInfo.fontSize;
				textInfo.fontSize = fontSize;
				context.font = MemeGeneratorAPI.buildFont( textInfo );

				var metrics = context.measureText( text );
				textInfo.fontSize = FZ;
				context.font = MemeGeneratorAPI.buildFont( textInfo );
				if ( metrics.width > maxWidth - 20 ) return true;
				return false;
			};

			MemeGeneratorAPI.reset_font_size = function ( context, text_info ) {
				text_info.fontSize = text_info.inputFontSize;
				context.font = MemeGeneratorAPI.buildFont( text_info );
			};

			MemeGeneratorAPI.decrease_font_size = function (
				context,
				text_info
			) {
				text_info.fontSize -= 1;
				context.font = MemeGeneratorAPI.buildFont( text_info );
			};

			MemeGeneratorAPI.increase_font_size = function (
				context,
				text_info
			) {
				text_info.fontSize += 1;
				context.font = MemeGeneratorAPI.buildFont( text_info );
			};

			/**
			 * Grow the text box so the requested font size can render
			 * without wrapText auto-shrinking it back to the old size.
			 */
			MemeGeneratorAPI.fitTextBoxToFontSize = function ( text_info ) {
				if ( ! text_info || ! text_info.id_box ) {
					return;
				}
				var $box = container.find( '#' + text_info.id_box );
				var $canvas = container.find( selectors.ammCanvas );
				if ( ! $box.length || ! $canvas.length ) {
					return;
				}

				var canvasW =
					$canvas.width() || canvas_info.final_width || 1;
				var canvasH =
					$canvas.height() || canvas_info.final_height || 1;
				var newSize =
					parseInt( text_info.inputFontSize, 10 ) ||
					parseInt( text_info.fontSize, 10 ) ||
					50;
				text_info.fontSize = newSize;
				text_info.inputFontSize = newSize;
				text_info.lockFontSize = true;

				var left = text_info.ratioLeft * canvasW;
				var top = text_info.ratioTop * canvasH;
				var newWidth = Math.max(
					50,
					( text_info.ratioWidth || 0.2 ) * canvasW
				);
				var newHeight = Math.max( newSize + 24, 50 );
				var spaceLines = 3;

				var text = container.find( '#' + text_info.id ).val() || '';
				if ( text && text_info.toUpperCase ) {
					text = text.toUpperCase();
				}
				if ( text && canvas_info.ctx ) {
					canvas_info.ctx.font =
						MemeGeneratorAPI.buildFont( text_info );
					var fullW =
						canvas_info.ctx.measureText( text ).width + 24;
					if ( fullW <= canvasW ) {
						newWidth = Math.max( 50, fullW );
						newHeight = Math.max( 50, newSize + 24 );
					} else {
						newWidth = Math.max( 50, canvasW * 0.95 );
						var words = text.split( /\s+/ );
						var line = '';
						var lines = 1;
						for ( var i = 0; i < words.length; i++ ) {
							var testLine = line
								? line + ' ' + words[ i ]
								: words[ i ];
							if (
								canvas_info.ctx.measureText( testLine ).width >
								newWidth - 8
							) {
								lines++;
								line = words[ i ];
							} else {
								line = testLine;
							}
						}
						newHeight = Math.max(
							50,
							lines * ( newSize + spaceLines ) + 16
						);
					}
				} else {
					newWidth = Math.max(
						newWidth,
						Math.min( canvasW, newSize * 3 )
					);
				}

				newWidth = Math.min( canvasW, newWidth );
				newHeight = Math.min( canvasH, newHeight );

				if ( left + newWidth > canvasW ) {
					left = Math.max( 0, canvasW - newWidth );
				}
				if ( top + newHeight > canvasH ) {
					top = Math.max( 0, canvasH - newHeight );
				}

				text_info.ratioWidth = newWidth / canvasW;
				text_info.ratioHeight = newHeight / canvasH;
				text_info.ratioLeft = left / canvasW;
				text_info.ratioTop = top / canvasH;

				$box.css( {
					width: newWidth + 'px',
					height: newHeight + 'px',
					left: left + 'px',
					top: top + 'px',
				} );
			};

			function cpbSourceHasTransparency( img ) {
				if ( ! img || ! img.width || ! img.height ) {
					return false;
				}
				var src = String( img.src || '' ).toLowerCase();
				if ( src.indexOf( '.jpg' ) !== -1 || src.indexOf( '.jpeg' ) !== -1 ) {
					return false;
				}
				try {
					var probe = document.createElement( 'canvas' );
					probe.width = Math.min( 24, img.width );
					probe.height = Math.min( 24, img.height );
					var pctx = probe.getContext( '2d' );
					pctx.drawImage( img, 0, 0, probe.width, probe.height );
					var data = pctx.getImageData( 0, 0, probe.width, probe.height ).data;
					for ( var i = 3; i < data.length; i += 16 ) {
						if ( data[ i ] < 250 ) {
							return true;
						}
					}
				} catch ( err ) {
					return false;
				}
				return false;
			}

			MemeGeneratorAPI.canvas_reset = function ( img ) {
				var canvas_info = MemeGenerator.get_canvas_info();
				canvas_info.ratio_width = canvas_info._maxWidth / img.width;
				canvas_info.ratio_height = canvas_info._maxHeight / img.height;
				if ( canvas_info.ratio_width < canvas_info.ratio_height )
					canvas_info.ratio_image = canvas_info.ratio_width;
				else canvas_info.ratio_image = canvas_info.ratio_height;
				canvas_info.final_width = img.width * canvas_info.ratio_image;
				canvas_info.final_height = img.height * canvas_info.ratio_image;
				cpbScaleBrushesToCanvasSize(
					canvas_info.final_width,
					canvas_info.final_height
				);
				container
					.find( selectors.ammCanvas )
					.attr( 'width', canvas_info.final_width )
					.attr( 'height', canvas_info.final_height );
				cpbSyncWrapperToCanvasDisplay();

				var fillColor = null;
				if ( cpbIsProductFillEnabled() ) {
					fillColor = cpbNormalizeFillHex(
						canvas_info.productFillColor ||
							cpbGetDefaultProductFillColor()
					);
				}

				if ( fillColor && cpbSourceHasTransparency( img ) ) {
					canvas_info.ctx.clearRect(
						0,
						0,
						canvas_info.final_width,
						canvas_info.final_height
					);
					canvas_info.ctx.fillStyle = fillColor;
					canvas_info.ctx.fillRect(
						0,
						0,
						canvas_info.final_width,
						canvas_info.final_height
					);
					canvas_info.ctx.globalCompositeOperation = 'destination-in';
					canvas_info.ctx.drawImage(
						img,
						0,
						0,
						img.width,
						img.height,
						0,
						0,
						canvas_info.final_width,
						canvas_info.final_height
					);
					canvas_info.ctx.globalCompositeOperation = 'source-over';
				} else {
					canvas_info.ctx.drawImage(
						img,
						0,
						0,
						img.width,
						img.height,
						0,
						0,
						canvas_info.final_width,
						canvas_info.final_height
					);
				}
			};

			function cpbDesignLayersEnabled() {
				try {
					return !!(
						window.cpbpwc &&
						cpbpwc.data &&
						cpbpwc.data.settings &&
						String( cpbpwc.data.settings.design_layers ) === '1'
					);
				} catch ( err ) {
					return false;
				}
			}

			function cpbNextLayerZIndex() {
				var maxZ = 0;
				$.each( images.keys, function ( _i, id ) {
					if ( images[ id ] && typeof images[ id ].zIndex === 'number' ) {
						maxZ = Math.max( maxZ, images[ id ].zIndex );
					}
				} );
				$.each( texts.keys, function ( _i, id ) {
					if ( texts[ id ] && typeof texts[ id ].zIndex === 'number' ) {
						maxZ = Math.max( maxZ, texts[ id ].zIndex );
					}
				} );
				return maxZ + 10;
			}

			function cpbSyncOverlayZIndexes() {
				$.each( images.keys, function ( _i, id ) {
					if ( ! images[ id ] ) {
						return;
					}
					container
						.find( '#' + id )
						.css( 'z-index', images[ id ].zIndex || 1 );
				} );
				$.each( texts.keys, function ( _i, id ) {
					if ( ! texts[ id ] ) {
						return;
					}
					container
						.find( '#' + texts[ id ].id_box )
						.css( 'z-index', texts[ id ].zIndex || 1 );
				} );
			}

			function cpbApplyImageUiUpdate( image_object, ui ) {
				var overlayMetrics = cpbGetCanvasOverlayMetrics();
				if ( ! image_object || ! ui ) {
					return;
				}
				if ( ui.position ) {
					image_object.left = ui.position.left;
					image_object.top = ui.position.top;
					image_object.ratioLeft =
						( ui.position.left - overlayMetrics.offsetLeft ) /
						overlayMetrics.displayW;
					image_object.ratioTop =
						( ui.position.top - overlayMetrics.offsetTop ) /
						overlayMetrics.displayH;
				}
				if ( ui.size ) {
					image_object.width = ui.size.width;
					image_object.height = ui.size.height;
					image_object.ratioWidth =
						ui.size.width / overlayMetrics.displayW;
					image_object.ratioHeight =
						ui.size.height / overlayMetrics.displayH;
				}
			}

			function cpbDrawOneImage( image_object ) {
				if ( ! image_object || ! image_object.img ) {
					return;
				}
				var info = MemeGenerator.get_canvas_info();
				var x = info.final_width * image_object.ratioLeft;
				var y = info.final_height * image_object.ratioTop;
				var w = info.final_width * image_object.ratioWidth;
				var h = info.final_height * image_object.ratioHeight;
				var angleDeg = parseFloat( image_object.angle ) || 0;
				if ( angleDeg ) {
					info.ctx.save();
					info.ctx.translate( x + w / 2, y + h / 2 );
					info.ctx.rotate( ( angleDeg * Math.PI ) / 180 );
					info.ctx.drawImage( image_object.img, -w / 2, -h / 2, w, h );
					info.ctx.restore();
				} else {
					info.ctx.drawImage( image_object.img, x, y, w, h );
				}
			}

			/**
			 * Outline settings for a text. A width of 0 (or "No outline") turns
			 * the outline off: canvas ignores lineWidth = 0 and would keep
			 * drawing the previous width.
			 */
			function cpbApplyTextOutline( ctx, text_object ) {
				var w = parseInt( text_object.lineWidth, 10 );
				var c = String( text_object.strokeColor || '' )
					.trim()
					.toLowerCase();
				if ( isNaN( w ) || w <= 0 || ! c || c === 'transparent' || c === 'none' ) {
					ctx.strokeStyle = 'transparent';
					ctx.lineWidth = 1;
					return;
				}
				ctx.strokeStyle = text_object.strokeColor;
				ctx.lineWidth = w;
			}

			function cpbDrawOneText( text_object, ui, current_box_id ) {
				if ( ! text_object ) {
					return;
				}
				var canvas_info = MemeGenerator.get_canvas_info();
				text_object.fontSize = parseInt( text_object.fontSize, 10 );
				var _this = container.find( '#' + text_object.id_box );
				var text = container.find( '#' + text_object.id ).val();
				if ( text == null || text === '' ) {
					return;
				}
				var position = _this.position();
				if (
					canvas_info.final_height <
					position.top + _this.outerHeight()
				) {
					position.top =
						canvas_info.final_height - _this.outerHeight();
					text_object.top = position.top;
				}
				var maxWidth = _this.outerWidth();
				var maxHeight = _this.outerHeight();
				if ( current_box_id == text_object.id_box && ui ) {
					position = ui.position;
					maxWidth = ui.size ? ui.size.width : maxWidth;
					maxHeight = ui.size ? ui.size.height : maxHeight;
				}
				canvas_info.ctx.font = MemeGeneratorAPI.buildFont( text_object );
				var shadowBlur = parseInt( text_object.shadowBlur, 10 ) || 0;
				canvas_info.ctx.shadowBlur = shadowBlur;
				canvas_info.ctx.shadowColor =
					shadowBlur > 0 &&
					text_object.shadowColor &&
					text_object.shadowColor !== 'transparent'
						? text_object.shadowColor
						: shadowBlur > 0
						? 'rgba(0,0,0,0.55)'
						: 'transparent';
				cpbApplyTextOutline( canvas_info.ctx, text_object );
				canvas_info.ctx.fillStyle = text_object.textColor;
				canvas_info.ctx.textAlign = text_object.textAlign;
				if ( text_object.toUpperCase ) {
					text = text.toUpperCase();
				}
				maxWidth = canvas_info.final_width * text_object.ratioWidth;
				maxHeight = canvas_info.final_height * text_object.ratioHeight;
				var left = canvas_info.final_width * text_object.ratioLeft;
				var top = canvas_info.final_height * text_object.ratioTop;
				MemeGeneratorAPI.wrapText(
					canvas_info.ctx,
					text,
					left + maxWidth / 2,
					top,
					maxWidth,
					maxHeight,
					text_object
				);
			}

			function cpbCollectSortedDesignLayers() {
				var stack = [];
				var autoZ = 10;
				$.each( images.keys, function ( _i, id ) {
					if ( images[ id ] ) {
						if ( ! images[ id ].zIndex ) {
							images[ id ].zIndex = autoZ;
							autoZ += 10;
						}
						stack.push( {
							type: 'image',
							id: id,
							z: images[ id ].zIndex,
							ref: images[ id ],
						} );
					}
				} );
				$.each( texts.keys, function ( _i, id ) {
					if ( texts[ id ] ) {
						if ( ! texts[ id ].zIndex ) {
							texts[ id ].zIndex = autoZ;
							autoZ += 10;
						}
						stack.push( {
							type: 'text',
							id: id,
							z: texts[ id ].zIndex,
							ref: texts[ id ],
						} );
					}
				} );
				stack.sort( function ( a, b ) {
					return a.z - b.z;
				} );
				return stack;
			}

			function cpbDrawProductBaseImage( img ) {
				if ( ! img || ! canvas_info || ! canvas_info.ctx ) {
					return;
				}
				canvas_info.ctx.drawImage(
					img,
					0,
					0,
					img.width,
					img.height,
					0,
					0,
					canvas_info.final_width,
					canvas_info.final_height
				);
			}

			MemeGeneratorAPI.canvas_paint_design_layers = function (
				ui,
				current_box_id
			) {
				var stack = cpbCollectSortedDesignLayers();
				var behind = [];
				var front = [];
				$.each( stack, function ( _i, layer ) {
					if ( layer.ref && layer.ref.behindProduct ) {
						behind.push( layer );
					} else {
						front.push( layer );
					}
				} );

				canvas_info.ctx.clearRect(
					0,
					0,
					canvas_info.final_width,
					canvas_info.final_height
				);
				$.each( behind, function ( _i, layer ) {
					if ( layer.type === 'image' ) {
						if ( current_box_id == layer.ref.id && ui ) {
							cpbApplyImageUiUpdate( layer.ref, ui );
						}
						cpbDrawOneImage( layer.ref );
					} else {
						cpbDrawOneText( layer.ref, ui, current_box_id );
					}
				} );
				if ( canvas_info.img ) {
					cpbDrawProductBaseImage( canvas_info.img );
				}
				MemeGeneratorAPI.drawBrushesPoints();
				$.each( front, function ( _i, layer ) {
					if ( layer.type === 'image' ) {
						if ( current_box_id == layer.ref.id && ui ) {
							cpbApplyImageUiUpdate( layer.ref, ui );
						}
						cpbDrawOneImage( layer.ref );
					} else {
						cpbDrawOneText( layer.ref, ui, current_box_id );
					}
				} );
				cpbSyncOverlayZIndexes();
			};

			function cpbRepaintDesignLayers( ui, current_box_id ) {
				if ( cpbDesignLayersEnabled() ) {
					MemeGeneratorAPI.canvas_paint_design_layers(
						ui || null,
						current_box_id || null
					);
				} else {
					MemeGeneratorAPI.drawBrushesPoints();
					MemeGeneratorAPI.canvas_addimage(
						ui || null,
						current_box_id || null
					);
					MemeGeneratorAPI.canvas_filltext( null, null );
					cpbSyncOverlayZIndexes();
				}
			}

			MemeGeneratorAPI.canvas_addimage = function ( ui, current_box_id ) {
				var images = MemeGenerator.get_images();
				var image_object = null;
				var ordered = images.keys.slice().sort( function ( a, b ) {
					var za = ( images[ a ] && images[ a ].zIndex ) || 0;
					var zb = ( images[ b ] && images[ b ].zIndex ) || 0;
					return za - zb;
				} );

				$.each( ordered, function ( index, id ) {
					image_object = images[ id ];
					if ( ! image_object ) {
						return;
					}
					if ( current_box_id == image_object.id && ui ) {
						cpbApplyImageUiUpdate( image_object, ui );
					}
					cpbDrawOneImage( image_object );
				} );
			};

			MemeGeneratorAPI.canvas_filltext = function ( ui, current_box_id ) {
				var canvas_info = MemeGenerator.get_canvas_info();
				var texts = MemeGenerator.get_texts();
				var text_object = null;

				$.each( texts.keys, function ( index, id ) {
					if ( texts[ id ] != null ) {
						text_object = texts[ id ];
						text_object.fontSize = parseInt( text_object.fontSize );

						var _this = container.find( '#' + text_object.id_box );
						var text = container.find( '#' + id ).val();
						if ( text == null || text == '' ) return;

						var position = _this.position();
						if (
							canvas_info.final_height <
							position.top + _this.outerHeight()
						) {
							position.top =
								canvas_info.final_height - _this.outerHeight();
							texts[ id ].top = position.top;
						}

						var maxWidth = _this.outerWidth();
						var maxHeight = _this.outerHeight();
						var oldMaxWidth = maxWidth;
						var oldMaxHeight = maxHeight;
						if ( current_box_id == text_object.id_box ) {
							position = ui.position;
							maxWidth = ui.size ? ui.size.width : maxWidth;
							maxHeight = ui.size ? ui.size.height : maxHeight;
						}
						canvas_info.ctx.font =
							MemeGeneratorAPI.buildFont( text_object );
						var shadowBlur =
							parseInt( text_object.shadowBlur, 10 ) || 0;
						canvas_info.ctx.shadowBlur = shadowBlur;
						canvas_info.ctx.shadowColor =
							shadowBlur > 0 &&
							text_object.shadowColor &&
							text_object.shadowColor !== 'transparent'
								? text_object.shadowColor
								: shadowBlur > 0
								? 'rgba(0,0,0,0.55)'
								: 'transparent';
						cpbApplyTextOutline( canvas_info.ctx, text_object );
						canvas_info.ctx.fillStyle = text_object.textColor;
						canvas_info.ctx.textAlign = text_object.textAlign;
						if ( text_object.toUpperCase )
							text = text.toUpperCase();
						maxWidth =
							canvas_info.final_width * text_object.ratioWidth;
						maxHeight =
							canvas_info.final_height * text_object.ratioHeight;

						var left =
							canvas_info.final_width * text_object.ratioLeft;
						var top =
							canvas_info.final_height * text_object.ratioTop;
						MemeGeneratorAPI.wrapText(
							canvas_info.ctx,
							text,
							left + maxWidth / 2,
							top,
							maxWidth,
							maxHeight,
							text_object
						);
					}
				} );
			};

			MemeGeneratorAPI.buildFont = function ( text_info ) {
				switch ( text_info.fontFamily ) {
					case 'impact':
						return text_info.fontSize + 'px impact';
				}
				return (
					text_info.fontStyle +
					' ' +
					text_info.fontVariant +
					' ' +
					text_info.fontWeight +
					' ' +
					text_info.fontSize +
					'px ' +
					text_info.fontFamily
				);
			};

			MemeGeneratorAPI.popupMoreOption = function ( text_info ) {
				var HTML =
					MemeGeneratorTheme.renderPopupMoreOptions( text_info );
				var parentElement = text_info.getParent();
				parentElement.append( HTML );

				var $btn = text_info.elementChanged;
				var $popup = container
					.find( '.wrapperRenderPopupMoreOptions' )
					.last();
				var rect = $btn[ 0 ].getBoundingClientRect();
				var popupWidth = $popup.outerWidth();
				var popupHeight = $popup.outerHeight();
				var gap = 8;
				var top = rect.top - popupHeight - gap;
				var left = rect.left + rect.width / 2 - popupWidth / 2;
				if ( top < 10 ) top = 10;
				if ( left < 10 ) left = 10;
				if ( left + popupWidth > window.innerWidth - 10 )
					left = window.innerWidth - popupWidth - 10;
				$popup
					.css( {
						position: 'fixed',
						top: top + 'px',
						left: left + 'px',
						bottom: 'auto',
						'z-index': MemeGenerator.find_highest_ZIndex(),
					} )
					.show();
			};

			MemeGeneratorAPI.rgb2hex = function ( rgb ) {
				var result = new String();
				var number = new Number();
				var numbers = rgb.match( /\d+/g ),
					j,
					result,
					number;
				for ( j = 0; j < numbers.length; j += 1 ) {
					number = numbers[ j ] * 1;
					number = number.toString( 16 );
					if ( number.length < 2 ) {
						number = '0' + number;
					}
					result += number;
				}
				return result;
			};

			var MemeGeneratorTheme = {};

			MemeGeneratorTheme.getTextColors = function () {
				if (
					cpbpwc.textbox_settings &&
					cpbpwc.textbox_settings.text_all_colors === '1'
				) {
					return null;
				}

				var colors =
					cpbpwc.textbox_settings &&
					cpbpwc.textbox_settings.text_colors;
				return Array.isArray( colors ) && colors.length ? colors : null;
			};

			// Free picker only when "Allow All Text Colors" is on; otherwise show the merchant palette.
			MemeGeneratorTheme.useNativeColorPicker = function () {
				return ! MemeGeneratorTheme.getTextColors();
			};

			MemeGeneratorTheme.normalizeHexColor = function (
				color,
				fallback
			) {
				if ( ! color ) return fallback || '#ffffff';
				return color.charAt( 0 ) === '#' ? color : '#' + color;
			};

			MemeGeneratorTheme.pickPaletteColor = function (
				value,
				fallbackIndex
			) {
				var palette = MemeGeneratorTheme.getTextColors();
				if ( ! palette || ! palette.length ) {
					return MemeGeneratorTheme.normalizeHexColor( value );
				}

				var normalized = palette.map( function ( c ) {
					return MemeGeneratorTheme.normalizeHexColor( c );
				} );
				var current = MemeGeneratorTheme.normalizeHexColor( value );
				if ( normalized.indexOf( current ) !== -1 ) return current;

				var index =
					typeof fallbackIndex === 'number' ? fallbackIndex : 0;
				return normalized[ Math.min( index, normalized.length - 1 ) ];
			};

			MemeGeneratorTheme.renderColorControl = function (
				on,
				value,
				title,
				className
			) {
				var colors = MemeGeneratorTheme.useNativeColorPicker( on )
					? null
					: MemeGeneratorTheme.getTextColors();
				var current = MemeGeneratorTheme.normalizeHexColor( value );
				var tip =
					title ||
					( on === 'outline' ? 'Outline Color' : 'Text Color' );
				if ( ! colors ) {
					return (
						'<span class="cpb-textbox-tip" data-cpb-tooltip="' +
						tip +
						'">' +
						'<input type="color" data-on="' +
						on +
						'" class="amm-color-picker ' +
						className +
						'" title="' +
						tip +
						'" name="' +
						className +
						'" value="' +
						current +
						'" aria-label="' +
						tip +
						'">' +
						'</span>'
					);
				}

				var fallbackIndex =
					on === 'outline' ? Math.min( 1, colors.length - 1 ) : 0;
				current = MemeGeneratorTheme.pickPaletteColor(
					current,
					fallbackIndex
				);

				var swatches = '';

				colors.forEach( function ( color ) {
					var hex = MemeGeneratorTheme.normalizeHexColor( color );
					var active =
						hex.toLowerCase() === current.toLowerCase()
							? ' is-active'
							: '';
					swatches +=
						'<button type="button" class="cpb-color-swatch' +
						active +
						'" data-color="' +
						hex +
						'" style="background-color:' +
						hex +
						';" data-cpb-tooltip="' +
						tip +
						'" title="' +
						tip +
						'" aria-label="' +
						tip +
						'"></button>';
				} );

				return (
					'<div class="cpb-color-swatch-group" data-on="' +
					on +
					'" data-label="' +
					( on === 'outline'
						? ( canvas_info.i18n && canvas_info.i18n.outlineLabel ) || 'Outline'
						: ( canvas_info.i18n && canvas_info.i18n.textLabel ) || 'Text' ) +
					'">' +
					swatches +
					'<input type="color" data-on="' +
					on +
					'" class="amm-color-picker cpb-color-swatch-hidden ' +
					className +
					'" title="' +
					tip +
					'" name="' +
					className +
					'" value="' +
					current +
					'" tabindex="-1" aria-hidden="true">' +
					'</div>'
				);
			};

			MemeGeneratorTheme.wrapper_text = function ( text_info ) {
				var charLim = cpbGetTextCharacterLimit();
				var maxAttr =
					charLim > 0 ? ' maxlength="' + charLim + '"' : '';
				var textColorTip =
					( canvas_info.i18n && canvas_info.i18n.textColorTip ) ||
					'Text Color';
				var outlineColorTip =
					( canvas_info.i18n && canvas_info.i18n.outlineColorTip ) ||
					'Outline Color';
				var outlineWidthTip =
					( canvas_info.i18n && canvas_info.i18n.outlineWidthTip ) ||
					'Outline Width';
				var moreOptionsTip =
					( canvas_info.i18n && canvas_info.i18n.moreOptionsTip ) ||
					'More Options';
				return (
					`<div class="wrapper-text" delta="` +
					text_info.delta +
					`"><textarea  placeholder="` +
					text_info.placeholder +
					`" id="` +
					text_info.id +
					`" class="amm-text"` +
					maxAttr +
					`></textarea><div class="fontOps">` +
					MemeGeneratorTheme.renderColorControl(
						'text',
						text_info.textColor,
						textColorTip,
						'pickerTextColor'
					) +
					`` +
					MemeGeneratorTheme.renderColorControl(
						'outline',
						text_info.strokeColor,
						outlineColorTip,
						'pickerStrokeColor'
					) +
					`<span class="cpb-textbox-tip" data-cpb-tooltip="` +
					outlineWidthTip +
					`"><input id="ow0" class="ow EventChange" var="lineWidth" value="` +
					text_info.lineWidth +
					`" type="number" maxlength="1" min="0" max="9" title="` +
					outlineWidthTip +
					`" aria-label="` +
					outlineWidthTip +
					`" tabindex="-1"></span><a href="#" class="btn btn-xs btn-default moreOption amm-popup-trigger" data-cpb-tooltip="` +
					moreOptionsTip +
					`" title="` +
					moreOptionsTip +
					`" aria-label="` +
					moreOptionsTip +
					`"></a></div><div class="clear_both"></div></div>`
				);
			};

			MemeGeneratorTheme.renderPopupMoreOptions = function ( text_info ) {
				var InputFontSize =
					'<div class="wrapperInputFontSize"><label>' +
					canvas_info.i18n.sizeText +
					': </label><input class="InputFontSize EventChange" var="fontSize,inputFontSize" type="number" max="100" min="10" title="Change Size Text" tabindex="-1" value="' +
					text_info.inputFontSize +
					'"></div>';
				var All_FontFamilies = [
					'Verdana',
					'impact',
					'Times New Roman',
					'Arial',
					'Courier New',
					'serif',
					'sans-serif',
				];
				canvas_info.alterFontFamilies( All_FontFamilies );

				var HTML_FontFamilies = '';
				var checked = '';

				$( All_FontFamilies ).each( function ( index, value ) {
					if ( text_info.fontFamily == value )
						HTML_FontFamilies +=
							'<option selected="selected">' +
							value +
							'</option>';
					else HTML_FontFamilies += '<option>' + value + '</option>';
				} );

				var InputFontFamily =
					'<div class="wrapperInputFontFamily"><label>' +
					canvas_info.i18n.fontFamilyText +
					': </label><select var="fontFamily" class="InputFontFamily EventChange" >' +
					HTML_FontFamilies +
					'</select></div>';
				checked = '';
				if ( text_info.shadowBlur ) checked = 'checked="checked"';

				var showShadowOption = ! (
					cpbpwc.data &&
					cpbpwc.data.settings &&
					cpbpwc.data.settings.text_shadow == 0
				);
				var showUppercaseOption = ! (
					cpbpwc.data &&
					cpbpwc.data.settings &&
					cpbpwc.data.settings.text_uppercase == 0
				);
				var InputShadow = showShadowOption
					? '<div class="wrapperInputFontFamily"><label>Shadow: </label><input class="InputShadow EventChange" var="shadowBlur" value="5" type="checkbox" ' +
					  checked +
					  '></div>'
					: '';
				var InputUpperCase = showUppercaseOption
					? '<div class="wrapperInputUpperCase"><label>' +
					  canvas_info.i18n.uperCaseText +
					  ': </label><input class="InputUpperCase EventChange" var="toUpperCase" value="1" type="checkbox" ' +
					  ( text_info.toUpperCase ? 'checked="checked"' : '' ) +
					  '></div>'
					: '';
				var ELEMENT =
					'<div class="wrapperRenderPopupMoreOptions amm-popup">' +
					InputFontFamily +
					InputFontSize +
					InputShadow +
					InputUpperCase +
					'</div>';
				return ELEMENT;
			};

			MemeGeneratorTheme.popupDownloadCanvas = function ( args ) {
				var canvas_info = Drupal.meme_generator.get_canvas_info();
				return (
					'<div class="wrapper-popup-download-canvas"><img class="done-image-canvas" src="' +
					canvas_info.canvas.toDataURL() +
					'"><div class="PDC-wrapper-share-download">Loading</div></div>'
				);
			};

			container.data( 'cpbpwcLayerHost', {
				enabled: cpbDesignLayersEnabled,
				getImages: function () {
					return images;
				},
				getTexts: function () {
					return texts;
				},
				nextZ: cpbNextLayerZIndex,
				syncDom: cpbSyncOverlayZIndexes,
				collect: cpbCollectSortedDesignLayers,
				repaint: function () {
					if ( ! canvas_info.img ) {
						return;
					}
					MemeGeneratorAPI.canvas_reset( canvas_info.img );
					cpbRepaintDesignLayers( null, null );
					container.trigger( {
						type: 'CanvasPostChange',
						value: null,
						on: 'layerReorder',
					} );
				},
				getCanvasInfo: function () {
					return canvas_info;
				},
				/**
				 * Offscreen canvas with design only (no product mockup).
				 *
				 * @return {HTMLCanvasElement|null}
				 */
				exportDesignOnlyCanvas: function () {
					var w = Math.max(
						1,
						Math.floor( canvas_info.final_width || 0 )
					);
					var h = Math.max(
						1,
						Math.floor( canvas_info.final_height || 0 )
					);
					if ( ! w || ! h ) {
						return null;
					}
					var off = document.createElement( 'canvas' );
					off.width = w;
					off.height = h;
					var offCtx = off.getContext( '2d' );
					if ( ! offCtx ) {
						return null;
					}
					var prevCtx = canvas_info.ctx;
					try {
						canvas_info.ctx = offCtx;
						offCtx.clearRect( 0, 0, w, h );
						// Paint every design layer (front + behind) — never the product.
						var stack = cpbCollectSortedDesignLayers();
						if ( stack.length ) {
							$.each( stack, function ( _i, layer ) {
								try {
									if ( layer.type === 'image' ) {
										cpbDrawOneImage( layer.ref );
									} else {
										cpbDrawOneText( layer.ref, null, null );
									}
								} catch ( layerErr ) {
									// Skip broken layer; keep exporting the rest.
								}
							} );
						} else {
							MemeGeneratorAPI.canvas_addimage( null, null );
							MemeGeneratorAPI.canvas_filltext( null, null );
						}
						if ( typeof MemeGeneratorAPI.drawBrushesPoints === 'function' ) {
							MemeGeneratorAPI.drawBrushesPoints();
						}
					} catch ( err ) {
						canvas_info.ctx = prevCtx;
						return null;
					}
					canvas_info.ctx = prevCtx;
					return off;
				},
			} );
			jQuery( document ).trigger( 'cpbpwc:layer-host-ready', [
				container,
			] );

			initialize();
		} );
	};
} )( this, window.jQuery );
