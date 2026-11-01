/**
 * Admin script for Custom Product Builder for WooCommerce.
 */
jQuery( document ).ready( function ( $ ) {
	var modal = $( '#cpb_config_modal' );
	var trigger = $( '#cpb-configure-trigger' );
	var toggle = $( '#enable_cpbwc_toggle' );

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

	function cpbwcHideFlexModal( $overlay, duration, afterClose ) {
		duration = duration || 200;
		$overlay.animate( { opacity: 0 }, duration, function () {
			$overlay.addClass( 'is-hidden' ).css( { display: '', opacity: '' } );
			if ( typeof afterClose === 'function' ) {
				afterClose();
			}
		} );
	}

	/**
	 * Toggle visibility of configure trigger.
	 */
	toggle.on( 'change', function () {
		trigger.toggleClass( 'is-hidden', ! $( this ).is( ':checked' ) );
	} );

	/**
	 * Open modal.
	 */
	trigger.on( 'click', function ( e ) {
		e.preventDefault();
		goToStep( 1 );
		cpbwcShowFlexModal( modal );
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

	/**
	 * Go to step.
	 * @param step
	 */
	function goToStep( step ) {
		currentStep = step;

		$( '.cpb-wizard-step' ).removeClass( 'active completed' );
		$( '.cpb-wizard-step' ).each( function () {
			var stepNum = $( this ).data( 'step' );
			if ( stepNum < currentStep ) {
				$( this ).addClass( 'completed' );
			} else if ( stepNum === currentStep ) {
				$( this ).addClass( 'active' );
			}
		} );

		var $steps = $( '.cpb-wizard-steps' );
		var $progressFill = $steps.find( '.cpb-wizard-progress-fill' );

		if ( $progressFill.length === 0 ) {
			$steps.append( '<div class="cpb-wizard-progress-fill"></div>' );
			$progressFill = $steps.find( '.cpb-wizard-progress-fill' );
		}

		var progressPercent = 0;
		if ( step === 2 ) {
			progressPercent = 50;
		} else if ( step === 3 ) {
			progressPercent = 100;
		}

		var totalWidth = $steps.width() - 260;
		var fillWidth = ( totalWidth * progressPercent ) / 100;
		$progressFill.css( 'width', fillWidth + 'px' );

		$( '.cpb-wizard-content' ).removeClass( 'active' );
		$( '.cpb-wizard-content[data-step="' + step + '"]' ).addClass( 'active' );

		var titles = {
			1: 'Step 1: Choose Builder Type',
			2: 'Step 2: Add Your Assets',
			3: 'Step 3: Configure Builder',
		};
		$( '#cpb-wizard-title' ).text( titles[ step ] );

		var $footer = $( '.cpb-wizard-footer' );

		if ( step === 1 ) {
			$( '.cpb-prev-step' ).addClass( 'is-hidden' );
			$( '.cpb-next-step' ).removeClass( 'is-hidden' );
			$( '.cpb-done-btn' ).addClass( 'is-hidden' );
			$footer.addClass( 'cpb-wizard-footer--first-step' );
		} else if ( step === 3 ) {
			$( '.cpb-prev-step' ).removeClass( 'is-hidden' );
			$( '.cpb-next-step' ).addClass( 'is-hidden' );
			$( '.cpb-done-btn' ).removeClass( 'is-hidden' );
			$footer.removeClass( 'cpb-wizard-footer--first-step' );
		} else {
			$( '.cpb-prev-step' ).removeClass( 'is-hidden' );
			$( '.cpb-next-step' ).removeClass( 'is-hidden' );
			$( '.cpb-done-btn' ).addClass( 'is-hidden' );
			$footer.removeClass( 'cpb-wizard-footer--first-step' );
		}

		$( '.cpb-modal-body' ).scrollTop( 0 );
	}

	goToStep( 1 );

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
	 * Done button.
	 */
	$( document ).on( 'click', '.cpb-done-btn', function ( e ) {
		e.preventDefault();
		var $btn = $( this );
		var originalText = $btn.text();

		$btn.text( 'Saving...' ).prop( 'disabled', true );

		var data = {
			action: 'cpbwc_save_settings',
			security: $( '#cpbwc_nonce' ).val(),
			post_id: $( '#post_ID' ).val(),
			enable_cpbwc: $( '#enable_cpbwc_toggle' ).is( ':checked' ) ? '1' : '0',
			cpbwc_builder_type: $( 'input[name="cpbwc_builder_type"]:checked' ).val(),
			cpbwc_hide_merge_image: $( 'input[name="cpbwc_hide_merge_image"]' ).is( ':checked' )
				? '1'
				: '0',
			cpbwc_hide_draw: $( 'input[name="cpbwc_hide_draw"]' ).is( ':checked' ) ? '1' : '0',
			cpbwc_hide_preview: $( 'input[name="cpbwc_hide_preview"]' ).is( ':checked' )
				? '1'
				: '0',
			cpbwc_hide_add_template: $( 'input[name="cpbwc_hide_add_template"]' ).is( ':checked' )
				? '1'
				: '0',
			cpbwc_hide_add_textbox: $( 'input[name="cpbwc_hide_add_textbox"]' ).is( ':checked' )
				? '1'
				: '0',
			cpbwc_hide_download: $( 'input[name="cpbwc_hide_download"]' ).is( ':checked' )
				? '1'
				: '0',
			cpbwc_hide_reset: $( 'input[name="cpbwc_hide_reset"]' ).is( ':checked' ) ? '1' : '0',
			cpbwc_uploaded_product_images: [],
			cpbwc_uploaded_product_builders: [],
		};

		$( 'input[name="cpbwc_uploaded_product_images[]"]' ).each( function () {
			data.cpbwc_uploaded_product_images.push( $( this ).val() );
		} );
		$( 'input[name="cpbwc_uploaded_product_builders[]"]' ).each( function () {
			data.cpbwc_uploaded_product_builders.push( $( this ).val() );
		} );

		$.post( ajaxurl, data, function ( response ) {
			if ( response.success ) {
				$btn.text( 'Saved!' ).css( 'background', '#10B981' );
				setTimeout( function () {
					cpbwcHideFlexModal( modal, 200, function () {
						goToStep( 1 );
					} );
					$btn.text( originalText ).prop( 'disabled', false ).css( 'background', '' );
				}, 800 );
			} else {
				alert( response.data.message || 'Error saving settings' );
				$btn.text( originalText ).prop( 'disabled', false );
			}
		} ).fail( function () {
			alert( 'Server error. Please try again.' );
			$btn.text( originalText ).prop( 'disabled', false );
		} );
	} );

	/**
	 * Builder option.
	 */
	$( document ).on( 'click', '.cpb-builder-option:not(.cpb-pro-option)', function ( e ) {
		e.preventDefault();
		$( '.cpb-builder-option' ).removeClass( 'selected' );
		$( this ).addClass( 'selected' );
		$( this ).find( 'input[type="radio"]' ).prop( 'checked', true );
	} );

	/**
	 * Pro option.
	 */
	$( document ).on( 'click', '.cpb-builder-option.cpb-pro-option', function ( e ) {
		e.preventDefault();
		window.open(
			'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=advanced-builder',
			'_blank'
		);
	} );

	/**
	 * Pro toggle rows — drop focus ring after click.
	 */
	$( document ).on( 'click', '.cpb-toggle-list > a', function () {
		var $link = $( this );
		window.setTimeout( function () {
			$link.blur();
		}, 0 );
	} );

	/**
	 * Remove image.
	 */
	$( document ).on( 'click', '.cpb-remove-img', function ( e ) {
		e.preventDefault();
		var $item = $( this ).closest( '.cpb-image-item' );

		$item.css( {
			transform: 'scale(0.8)',
			opacity: '0',
		} );

		setTimeout( function () {
			$item.remove();
		}, 300 );
	} );

	/**
	 * Canvas backgrounds — edit icon opens restriction preview (Pro feature; modal is preview-only in Free).
	 */
	var $restrictModal = $( '#cpb_restrict_modal' );
	var $restrictPreview = $( '#cpb_restrict_preview' );
	var $restrictBox = $( '#cpb_restrict_box' );
	var $restrictX = $( '#cpb_restrict_x' );
	var $restrictY = $( '#cpb_restrict_y' );
	var $restrictW = $( '#cpb_restrict_w' );
	var $restrictH = $( '#cpb_restrict_h' );

	function cpbwcGetRestrictStageMetrics() {
		return {
			imgW: $restrictPreview.outerWidth() || 1,
			imgH: $restrictPreview.outerHeight() || 1,
		};
	}

	function cpbwcSetRestrictBoxFromPercents( rect ) {
		rect = rect || { x: 0, y: 0, w: 100, h: 100 };
		var m = cpbwcGetRestrictStageMetrics();
		var left = m.imgW * ( rect.x / 100 );
		var top = m.imgH * ( rect.y / 100 );
		var width = m.imgW * ( rect.w / 100 );
		var height = m.imgH * ( rect.h / 100 );
		$restrictBox.css( { left, top, width, height } ).show();
		$restrictX.val( rect.x );
		$restrictY.val( rect.y );
		$restrictW.val( rect.w );
		$restrictH.val( rect.h );
	}

	function cpbwcOpenRestrictPreviewModal( imgId ) {
		if ( ! $restrictModal.length || ! imgId ) {
			return;
		}
		cpbwcShowFlexModal( $restrictModal, 150 );
		$restrictModal.attr( 'aria-hidden', 'false' );
		$( 'body' ).css( 'overflow', 'hidden' );

		var attachment = wp.media.attachment( imgId );
		attachment.fetch().then( function () {
			var sizes = attachment.get( 'sizes' );
			var url = sizes && sizes.large ? sizes.large.url : attachment.get( 'url' );
			if ( ! url ) {
				url = attachment.get( 'url' );
			}
			$restrictPreview.attr( 'src', url );
			if ( $restrictPreview[ 0 ].complete && $restrictPreview[ 0 ].naturalWidth ) {
				setTimeout( function () {
					cpbwcSetRestrictBoxFromPercents( { x: 0, y: 0, w: 100, h: 100 } );
				}, 50 );
			}
		} );

		$restrictPreview.off( 'load.cpbwcRestrict' ).on( 'load.cpbwcRestrict', function () {
			setTimeout( function () {
				cpbwcSetRestrictBoxFromPercents( { x: 0, y: 0, w: 100, h: 100 } );
			}, 50 );
		} );
	}

	function cpbwcCloseRestrictModal() {
		cpbwcHideFlexModal( $restrictModal, 150 );
		$restrictModal.attr( 'aria-hidden', 'true' );
		$( 'body' ).css( 'overflow', 'auto' );
	}

	$( document ).on( 'click', '.cpb-edit-img', function ( e ) {
		e.preventDefault();
		e.stopPropagation();
		var imgId = parseInt( $( this ).data( 'id' ), 10 );
		cpbwcOpenRestrictPreviewModal( imgId );
	} );

	$( document ).on( 'click', '.cpb-restrict-close', function ( e ) {
		e.preventDefault();
		cpbwcCloseRestrictModal();
	} );

	$restrictModal.on( 'click', function ( e ) {
		if ( $( e.target ).is( $restrictModal ) ) {
			cpbwcCloseRestrictModal();
		}
	} );

	/**
	 * Upload images.
	 */
	$( document ).on( 'click', '.cpbwc-upload-images', function ( e ) {
		e.preventDefault();
		var $placeholder = $( this );
		var category = $placeholder.data( 'name' );

		var frame = wp.media( {
			title: 'Select or Upload Product Assets',
			button: {
				text: 'Add to Designer',
			},
			multiple: true,
		} );

		frame.on( 'selection:select selection:deselect selection:update', function () {
			if ( frame.toolbar ) {
				var selectButton = frame.toolbar.get( 'select' );
				if ( selectButton ) {
					selectButton.options.text = 'Add to Designer';
					selectButton.refresh();
				}
			}
		} );

		frame.on( 'select', function () {
			var attachments = frame.state().get( 'selection' ).toJSON();
			attachments.forEach( function ( attachment ) {
				if ( $( '.image-' + attachment.id + '[name*="' + category + '"]' ).length > 0 ) {
					return;
				}

				var thumbUrl = attachment.sizes.thumbnail
					? attachment.sizes.thumbnail.url
					: attachment.url;

				var editBtn = '';
				if ( category === 'images' ) {
					editBtn =
						'<span class="cpb-edit-img edit" data-id="' +
						attachment.id +
						'" data-name="' +
						category +
						'" title="Edit logo restriction area">✎</span>';
				}

				var html = `
                                <div class='cpb-image-item image-${ attachment.id } is-hidden'>
                                    <img src='${ thumbUrl }' />
                                    <input type='hidden' name='cpbwc_uploaded_product_${ category }[]' value='${ attachment.id }'>
                                    ${ editBtn }
                                    <span class='cpb-remove-img remove' data-id='${ attachment.id }' data-name='${ category }'>&times;</span>
                                </div>`;

				var $newImg = $( html );
				$placeholder.before( $newImg );
				$newImg.fadeIn();
			} );

			frame.close();
		} );

		frame.open();
	} );
} );
