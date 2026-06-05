/**
 * Front script for Custom Product Builder for WooCommerce
 */
jQuery(document).ready(
    function ($) {
        /**
         * Initialize the builder
         */
        if (($('#product-designer').length > 0 || $('.cpbwc-design-preview-mode').length > 0) && typeof cpbwc !== 'undefined') {
            var $designer = $('#product-designer');
            var initialized = false;

            $('<style>.form-generat-meme { display: none !important; }</style>').appendTo('head');

            var customCSS =
            'body.cpb-drawing-mode #amm-merge-image-trigger,' +
            'body.cpb-drawing-mode .add_textbox,' +
            'body.cpb-drawing-mode #cpbwc-back-btn,' +
            'body.cpb-drawing-mode #amm-brushes,' +
            'body.cpb-drawing-mode #amm-preview-responsive,' +
            'body.cpb-drawing-mode #amm-upload-image-meme-responsive,' +
            'body.cpb-drawing-mode .wrapper-amm-select-merge-images,' +
            'body.cpb-drawing-mode .amm-text-boxes,' +
            'body.cpb-drawing-mode #amm-download-image-responsive,' +
            'body.cpb-drawing-mode #amm-reset-responsive { display: none !important; }' +

            'body.cpb-text-mode #amm-merge-image-trigger,' +
            'body.cpb-text-mode #amm-brushes,' +
            'body.cpb-text-mode #amm-preview-responsive,' +
            'body.cpb-text-mode #amm-upload-image-meme-responsive,' +
            'body.cpb-text-mode .wrapper-amm-select-merge-images,' +
            'body.cpb-text-mode #amm-download-image-responsive,' +
            'body.cpb-text-mode #amm-reset-responsive { display: none !important; }' +

            'body.cpb-text-mode .add_textbox,' +
            'body.cpb-text-mode #cpbwc-back-btn { display: inline-flex !important; }' +

            '.wrapper-amm-stop-brushes.show { gap: 8px !important; }';

            if (typeof cpbwc.button_visibility !== 'undefined') {
                var visibility = cpbwc.button_visibility;

                if (visibility.hide_merge_image === '1') {
                    customCSS += '#amm-merge-image-trigger, .amm-merge-image-trigger { display: none !important; }';
                }

                if (visibility.hide_draw === '1') {
                    customCSS += '#amm-brushes, .amm-brushes { display: none !important; }';
                }

                if (visibility.hide_preview === '1') {
                    customCSS += '#amm-preview-responsive, .amm-preview-responsive { display: none !important; }';
                }

                if (visibility.hide_add_template === '1') {
                    customCSS += '#amm-upload-image-meme-responsive, .amm-upload-image-meme-responsive { display: none !important; }';
                }

                if (visibility.hide_add_textbox === '1') {
                    customCSS += '.add_textbox, #add_textbox { display: none !important; }';
                }

                if (visibility.hide_download === '1') {
                    customCSS += '#amm-download-image-responsive, .amm-download-image-responsive { display: none !important; }';
                }

                if (visibility.hide_reset === '1') {
                    customCSS += '#amm-reset-responsive, .amm-reset-responsive { display: none !important; }';
                }
            }

            $('<style>' + customCSS + '</style>').appendTo('head');

            /**
             * Whether the builder has at least one usable image URL (canvas or elements).
             */
            function cpbwcHasValidAssetUrls(items) {
                if (!items || !items.length) {
                    return false;
                }
                var i;
                for (i = 0; i < items.length; i++) {
                    if (items[i] && items[i].url) {
                        return true;
                    }
                }
                return false;
            }

            /**
             * Show a clear message when no canvas templates are configured (avoids a blank black canvas).
             */
            function showEmptyDesignState() {
                if (initialized) {
                    return;
                }
                initialized = true;
                var msg = (
                    typeof cpbwc.i18n !== 'undefined' &&
                    cpbwc.i18n.empty_design_assets
                ) ? cpbwc.i18n.empty_design_assets
                    : 'No design assets configured. Please add canvas images or elements in the builder settings.';
                $designer.empty().addClass('cpbwc-empty-designer').append(
                    $('<div class="cpbwc-empty-designer-inner" />').append(
                        $('<p class="cpbwc-empty-designer-text" />').text(msg)
                    )
                );
            }

            /**
             * Initialize the builder
             */
            function initializeBuilder()
            {
                if (initialized) { return;
                }

                if (!cpbwcHasValidAssetUrls(typeof cpbwc.images !== 'undefined' ? cpbwc.images : [])) {
                    showEmptyDesignState();
                    return;
                }

                var fontFamilies = ['Impact'];
                if (typeof cpbwc.textbox_settings !== 'undefined' && cpbwc.textbox_settings.font_family) {
                    var backendFonts = cpbwc.textbox_settings.font_family;
                    if (Array.isArray(backendFonts)) {
                        fontFamilies = backendFonts;
                    } else if (typeof backendFonts === 'string') {
                        fontFamilies = [backendFonts];
                    }
                }

                fontFamilies.forEach(
                    function (font) {
                        if (font && font.toLowerCase() !== 'impact' && !document.querySelector('link[href*="' + font.replace(/ /g, '+') + '"]')) {
                            var link = document.createElement('link');
                            link.href = 'https://fonts.googleapis.com/css2?family=' + font.replace(/ /g, '+') + ':wght@400;700&display=swap';
                            link.rel = 'stylesheet';
                            document.head.appendChild(link);
                        }
                    }
                );

                $designer.imageMaker(
                    {
                        templates: cpbwc.images,
                        merge_images: cpbwc.builders,
                        text_boxes_count: 0,
                        downloadGeneratedImage: true,
                        alterFontFamilies: function (fonts) {
                            fonts.length = 0;
                            fontFamilies.forEach(
                                function (font) {
                                    fonts.push(font);
                                }
                            );
                        }
                    }
                );

                initialized = true;
                startTextObserver();
            }

            /**
             * Initialize the text box collapse
             */
            function initTextboxCollapse()
            {
                var $textBoxes = $('.amm-text-boxes');
                if ($textBoxes.length === 0) { return;
                }
                if ($textBoxes.find('.cpbwc-textbox-header').length === 0 && $textBoxes.find('.wrapper-text').length > 0) {
                    var header = '<div class="cpbwc-textbox-header">' +
                    '<h3><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 7 4 4 20 4 20 7"></polyline><line x1="9" y1="20" x2="15" y2="20"></line><line x1="12" y1="4" x2="12" y2="20"></line></svg>Text Settings</h3>' +
                    '<div class="cpbwc-textbox-toggle"></div>' +
                    '</div>';
                    $textBoxes.prepend(header);

                    /**
                     * Add click event listeners for the text box toggle
                     */
                    $(document).off('click', '.cpbwc-textbox-toggle').on(
                        'click', '.cpbwc-textbox-toggle', function (e) {
                            e.stopPropagation();
                            $('.cpbwc-textbox-container').toggleClass('collapsed');
                            $('.amm-text-boxes').toggleClass('collapsed');
                        }
                    );

                    /**
                     * Add click event listeners for the text box header
                     */
                    $(document).off('click', '.cpbwc-textbox-header').on(
                        'click', '.cpbwc-textbox-header', function () {
                            $('.cpbwc-textbox-container').toggleClass('collapsed');
                            $('.amm-text-boxes').toggleClass('collapsed');
                        }
                    );
                }

                var $container = $textBoxes.find('.cpbwc-textbox-container');
                if ($container.length === 0 && $textBoxes.find('.wrapper-text').length > 0) {
                    $container = $('<div class="cpbwc-textbox-container"></div>');
                    $textBoxes.append($container);
                }

                var newlyAdded = false;
                $textBoxes.find('.wrapper-text').each(
                    function () {
                        var $this = $(this);
                        if (!$this.parent().hasClass('cpbwc-textbox-container')) {
                            if ($container.length) {
                                $container.append($this);
                                newlyAdded = true;
                            }
                        }
                    }
                );

                if (newlyAdded) {
                    $('.cpbwc-textbox-container').removeClass('collapsed');
                    $('.amm-text-boxes').removeClass('collapsed');

                    setTimeout(
                        function () {
                            $container.animate(
                                {
                                    scrollTop: $container[0].scrollHeight
                                }, 500
                            );
                        }, 100
                    );
                }
            }

            /**
             * Start the text observer
             */
            function startTextObserver()
            {
                var observer = new MutationObserver(
                    function (mutations) {
                        initTextboxCollapse();

                        $('.wrapper-text').each(
                            function () {
                                var $box = $(this);
                                if ($box.find('.cpbwc-remove-text').length === 0) {
                                    var $removeBtn = $('<button type="button" class="cpbwc-remove-text" title="Remove Text">&times;</button>');
                                    $box.append($removeBtn);
                                    $removeBtn.on(
                                        'click', function () {
                                            $box.fadeOut(
                                                300, function () {
                                                    $box.find('input').val('').trigger('input').trigger('change');
                                                    $box.remove();
                                                    $(window).trigger('resize');
                                                }
                                            );
                                        }
                                    );
                                }

                                if (typeof cpbwc.textbox_settings !== 'undefined' && !$box.data('settings-applied')) {
                                    var settings = cpbwc.textbox_settings;

                                    var defaultFont = settings.font_family;
                                    if (Array.isArray(defaultFont)) {
                                        defaultFont = defaultFont[0];
                                    }

                                    var $fontSelect = $box.find('select[var="fontFamily"], .InputFontFamily');
                                    if ($fontSelect.length && defaultFont) {
                                        $fontSelect.val(defaultFont).trigger('change');
                                    }

                                    var $sizeInput = $box.find('input[var*="fontSize"], .InputFontSize');
                                    if ($sizeInput.length && settings.font_size) {
                                        $sizeInput.val(settings.font_size).trigger('input').trigger('change');
                                    }

                                    var $shadowCheckbox = $box.find('input[var="shadowBlur"], .InputShadow');
                                    if ($shadowCheckbox.length) {
                                        $shadowCheckbox.prop('checked', settings.shadow === '1').trigger('change');
                                    }

                                    var $uppercaseCheckbox = $box.find('input[var="toUpperCase"], .InputUpperCase');
                                    if ($uppercaseCheckbox.length) {
                                        $uppercaseCheckbox.prop('checked', settings.uppercase === '1').trigger('change');
                                    }

                                    $box.data('settings-applied', true);
                                }
                            }
                        );
                    }
                );

                var checkExist = setInterval(
                    function () {
                        var $container = $('.amm-text-boxes');
                        if ($container.length) {
                            observer.observe($container[0], { childList: true, subtree: true });
                            clearInterval(checkExist);
                        }
                    }, 500
                );
            }

            /**
             * Move the designer to the target element
             */
            function moveDesigner()
            {
                var $container = $('.cpbwc-main-designer-container').first();
                if ($container.length === 0) { return;
                }

                var $allGalleries = $(
                    '.woocommerce-product-gallery:not(.cpbwc-main-designer-container), ' +
                    '.images:not(.cpbwc-main-designer-container), ' +
                    '.wp-block-woocommerce-product-image-gallery, ' +
                    '.wc-block-components-product-image, ' +
                    '.woocommerce-product-gallery__wrapper:not(.cpbwc-main-designer-container *)'
                );

                if ($allGalleries.length > 0) {
                    var $prime = $allGalleries.first();

                    $allGalleries.hide().attr('style', 'display: none !important;');

                    $('.flex-control-nav, .woocommerce-product-gallery__trigger, .woocommerce-product-gallery__image').hide();
                    if (!$container.parent().is($prime.parent()) || ($prime.prev('.cpbwc-main-designer-container').length === 0)) {
                        $container.insertBefore($prime);
                    }
                }

                var $allContainers = $('.cpbwc-main-designer-container');
                if ($allContainers.length > 1) {
                    $allContainers.not($container).remove();
                }

                $container.css(
                    {
                        'opacity': '1',
                        'height': 'auto',
                        'display': 'block',
                        'visibility': 'visible',
                        'position': 'relative',
                        'z-index': '10'
                    }
                ).show();

                /*
                 Toggle between Preview Mode and Designer Mode
                 */
                if ($container.find('.cpbwc-design-preview-mode').length > 0) {
                    $container.find('.cpbwc-design-preview-mode').show();
                    $container.find('#product-designer').attr('style', 'display: none !important;').hide();
                } else {
                    $container.find('.cpbwc-design-preview-mode').hide();
                    $container.find('#product-designer').show();
                }

                setTimeout(
                    function () {
                        initializeBuilder();
                        var $main = $('.wrapper-memes-main');
                        var $sidebar = $('.view-images-memes-ar-amm');
                        var $preview = $('.wrapper-memes-preview');
                        var $assets = $('.wrapper-amm-select-merge-images');
                        var $ops = $('.wrapper-memes-preview-operations');
                        var $text = $('.amm-text-boxes');
                        var $addTextBtn = $('.add_textbox').first();

                        if ($main.length) {
                            $main.append($ops, $text, $sidebar, $preview, $assets);
                            $text.css('display', 'none');

                            if ($addTextBtn.length && $ops.length) {
                                $ops.append($addTextBtn);
                            }

                            if ($('#cpbwc-back-btn').length === 0 && $ops.length) {
                                var $backBtn = $('<button id="cpbwc-back-btn" class="btn" style="display: none;"> Back</button>');
                                if ($addTextBtn.length) {
                                    $addTextBtn.after($backBtn);
                                } else {
                                    $ops.append($backBtn);
                                }

                                $backBtn.on(
                                    'click', function () {
                                        $('body').removeClass('cpb-drawing-mode cpb-text-mode');
                                        $('.amm-text-boxes').css('display', 'none');
                                        $(this).hide();
                                    }
                                );
                            }

                            if ($ops.length) {
                                if ($('#amm-download-image-responsive').length === 0) {
                                    var $downloadBtn = $('<button id="amm-download-image-responsive" class="btn">Download Image</button>');
                                    $ops.append($downloadBtn);

                                    $downloadBtn.on(
                                        'click', function () {
                                            var $canvas = $('.amm_canvas').first();
                                            if ($canvas.length > 0) {
                                                var link = document.createElement('a');
                                                link.download = 'custom-product-' + Date.now() + '.png';
                                                link.href = $canvas[0].toDataURL('image/png');
                                                link.click();
                                            }
                                        }
                                    );
                                }

                                if ($('#amm-reset-responsive').length === 0) {
                                    var $resetBtn = $('<button id="amm-reset-responsive" class="btn">Reset</button>');
                                    $ops.append($resetBtn);

                                    $resetBtn.on(
                                        'click', function () {
                                            if (confirm('Are you sure you want to reset the design?')) {
                                                location.reload();
                                            }
                                        }
                                    );
                                }

                                if (typeof cpbwc.button_visibility !== 'undefined') {
                                    var vis = cpbwc.button_visibility;
                                    if (vis.hide_merge_image === '1') {
                                        $('#amm-merge-image-trigger').hide();
                                    }
                                    if (vis.hide_draw === '1') {
                                        $('#amm-brushes').hide();
                                    }
                                    if (vis.hide_preview === '1') {
                                        $('#amm-preview-responsive').hide();
                                    }
                                    if (vis.hide_add_template === '1') {
                                        $('#amm-upload-image-meme-responsive').hide();
                                    }
                                    if (vis.hide_add_textbox === '1') {
                                        $('.add_textbox').hide();
                                    }
                                    if (vis.hide_download === '1') {
                                        $('#amm-download-image-responsive').hide();
                                    }
                                    if (vis.hide_reset === '1') {
                                        $('#amm-reset-responsive').hide();
                                    }
                                }
                            }

                            if ($preview.find('.cpbwc-fullscreen-trigger').length === 0) {
                                var $fsTrigger = $('<div class="cpbwc-fullscreen-trigger" title="Full Screen"></div>');
                                $preview.append($fsTrigger);

                                $fsTrigger.on(
                                    'click', function () {
                                        $main.toggleClass('is-fullscreen');
                                        if ($main.hasClass('is-fullscreen')) {
                                            $('body').css('overflow', 'hidden');
                                        } else {
                                            $('body').css('overflow', '');
                                        }
                                        $(window).trigger('resize');
                                        setTimeout(
                                            function () {
                                                $(window).trigger('resize');
                                            }, 100
                                        );
                                    }
                                );
                            }

                            /**
                             * Add click event listeners for the brushes and stop brushing buttons
                             */
                            $(document).on(
                                'click', '#amm-brushes', function () {
                                    $('body').addClass('cpb-drawing-mode').removeClass('cpb-text-mode');
                                }
                            );

                            /**
                             * Add click event listeners for the stop brushing button
                             */
                            $(document).on(
                                'click', '#amm-stop-brushing', function () {
                                    $('body').removeClass('cpb-drawing-mode cpb-text-mode');
                                }
                            );

                            /**
                             * Add click event listeners for the text box buttons
                             */
                            $(document).on(
                                'click', '.add_textbox', function () {
                                    $('body').addClass('cpb-text-mode').removeClass('cpb-drawing-mode');
                                    $('.amm-text-boxes').css('display', 'flex');
                                    $('#cpbwc-back-btn').show();

                                    setTimeout(
                                        function () {
                                            initTextboxCollapse();
                                        }, 200
                                    );
                                }
                            );

                            /**
                             * Add click event listeners for the remove text and delete text boxes buttons
                             */
                            $(document).on(
                                'click', '.cpbwc-remove-text, .delete-text-boxes', function () {
                                    setTimeout(
                                        function () {
                                            if ($('.wrapper-text').length === 0) {
                                                $('body').removeClass('cpb-drawing-mode cpb-text-mode');
                                                $('#cpbwc-back-btn').hide();
                                                $('.amm-text-boxes').css('display', 'none');
                                            }
                                        }, 100
                                    );
                                }
                            );

                            setTimeout(
                                function () {
                                    initTextboxCollapse();
                                }, 1000
                            );

                            /**
                             * Add click event listeners for the more options button
                             */
                            $(document).on(
                                'click', '.moreOption', function (e) {
                                    var $button = $(this);

                                    $('.moreOption').not($button).removeClass('opened');
                                    $button.toggleClass('opened');

                                    if ($button.hasClass('opened')) {
                                        setTimeout(
                                            function () {
                                                var $popup = $button.siblings('.wrapperRenderPopupMoreOptions');
                                                if ($popup.length) {
                                                    $popup.show();
                                                    positionPopup($button, $popup);

                                                    $popup.find('label').each(
                                                        function () {
                                                            var $label = $(this);
                                                            if ($label.text().trim() === 'UperCase:') {
                                                                $label.text('UpperCase:');
                                                            }
                                                        }
                                                    );
                                                } else {
                                                    $button.removeClass('opened');
                                                }
                                            }, 100
                                        );
                                    } else {
                                        $button.siblings('.wrapperRenderPopupMoreOptions').hide();
                                    }
                                }
                            );

                            /**
                             * Add click event listeners for the document
                             */
                            $(document).on(
                                'click', function (e) {
                                    if (!$(e.target).closest('.moreOption, .wrapperRenderPopupMoreOptions').length) {
                                        $('.moreOption').removeClass('opened');
                                        $('.wrapperRenderPopupMoreOptions').fadeOut(200);
                                    }
                                }
                            );

                            /**
                             * Position the popup
                             */
                            function positionPopup($button, $popup)
                            {
                                if (!$button.length || !$popup.length) { return;
                                }

                                var buttonRect = $button[0].getBoundingClientRect();
                                var popupWidth = $popup.outerWidth();
                                var popupHeight = $popup.outerHeight();
                                var windowWidth = $(window).width();
                                var top = buttonRect.top - popupHeight - 12;
                                var left = buttonRect.left + (buttonRect.width / 2) - (popupWidth / 2);

                                if (top < 10) {
                                    top = buttonRect.bottom + 12;
                                }

                                if (left + popupWidth > windowWidth - 20) {
                                    left = windowWidth - popupWidth - 20;
                                }
                                if (left < 20) {
                                    left = 20;
                                }

                                $popup.css(
                                    {
                                        top: top + 'px',
                                        left: left + 'px',
                                        position: 'fixed',
                                        display: 'flex'
                                    }
                                );
                            }

                            $(window).on(
                                'scroll', function () {
                                    var $popup = $('.wrapperRenderPopupMoreOptions:visible');
                                    if ($popup.length) {
                                        var $button = $('.moreOption.opened');
                                        if ($button.length) {
                                            positionPopup($button, $popup);
                                        }
                                    }
                                }
                            );
                        }

                        $(window).trigger('resize');
                    }, 600
                );

                return true;
            }

            if (!moveDesigner()) {
                var attempts = 0;
                var moveInterval = setInterval(
                    function () {
                        attempts++;
                        if (moveDesigner() || attempts > 20) {
                            clearInterval(moveInterval);
                            if (attempts > 20 && !initialized) {
                                $('.cpbwc-main-designer-container').css({ 'opacity': '1', 'height': 'auto' }).show();
                                initializeBuilder();
                            }
                        }
                    }, 300
                );
            }

            /**
             * Add click event listeners for the add to cart button
             */
            $(document).on(
                'click', '.single_add_to_cart_button', function (e) {
                    var $btn = $(this);
                    var $form = $btn.closest('form.cart');
                    var $canvas = $('.amm_canvas').first();

                    if ($btn.hasClass('cpbwc-processing')) {
                        e.preventDefault();
                        return;
                    }

                    if ($btn.data('cpbwc-passed')) {
                        setTimeout(
                            function () {
                                $btn.data('cpbwc-passed', false); }, 1000
                        );
                        return;
                    }

                    if (e.originalEvent === undefined) {
                        return;
                    }

                    if (!$designer.hasClass('amm_loaded') || $canvas.length === 0) {
                        return;
                    }

                    e.preventDefault();
                    e.stopImmediatePropagation();

                    $btn.prop('disabled', true).addClass('cpbwc-processing').css('opacity', '0.7');
                    if ($btn.find('.cpbwc-loader').length === 0) {
                        $btn.prepend('<span class="cpbwc-loader"></span>');
                    }

                    var productId = $btn.val() ||
                    $form.find('[name="add-to-cart"]').val() ||
                    $form.find('[name="product_id"]').val() ||
                    $form.find('[name="variation_id"]').val();

                    if (!productId) {
                        var match = $('body').attr('class').match(/postid-(\d+)/);
                        productId = match ? match[1] : null;
                    }

                    var dataURL = $canvas[0].toDataURL('image/png');

                    if (productId) {
                        localStorage.removeItem('cpbwc_design_' + productId);
                    }

                    $.ajax(
                        {
                            url: cpbwc.data.ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'cpbwc-save-canvas',
                                token: cpbwc.data.token,
                                product_id: productId,
                                cart_hash: cpbwc.data.cart_hash,
                                image_url: dataURL
                            },
                            complete: function () {
                                if (productId) {
                                    localStorage.removeItem('cpbwc_design_' + productId);
                                    localStorage.removeItem('cpbwc_restored_' + productId);
                                }

                                $btn.prop('disabled', false).removeClass('cpbwc-processing').css('opacity', '');

                                $btn.data('cpbwc-passed', true);
                                $btn.get(0).click();

                                $btn.prop('disabled', true).removeClass('cpbwc-processing').css('opacity', '');

                                setTimeout(
                                    function () {
                                        $btn.data('cpbwc-passed', false);
                                    }, 1000
                                );
                            }
                        }
                    );
                }
            );

            /**
             * Handle Reset Logic (Global)
             */
            $(document).on(
                'click', '.cpbwc-reset-cross', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
            
                    var $crossBtn = $(this);
            
                    if (confirm('Are you sure you want to reset the design?')) {
                        // Replace cross button with loader
                        var productId = $crossBtn.data('product-id') || (cpbwc.data && cpbwc.data.product_id) || $('body').attr('class').match(/postid-(\d+)/)?.[1];
                
                        $crossBtn.html('<span class="cpbwc-loader"></span>').removeClass('cpbwc-reset-cross').addClass('cpbwc-reset-loader');

                        // Delete canvas from backend (this also removes from cart)
                        $.ajax(
                            {
                                url: cpbwc.data.ajaxurl,
                                type: 'POST',
                                data: {
                                    action: 'cpbwc-delete-canvas',
                                    token: cpbwc.data.token,
                                    product_id: productId
                                },
                                success: function (response) {
                                    // Clean up localStorage
                                    if (productId) {
                                        localStorage.removeItem('cpbwc_design_' + productId);
                                        localStorage.removeItem('cpbwc_restored_' + productId);
                                    }

                                    // If cart was removed, update cart fragments before reload
                                    if (response && response.data && response.data.cart_removed && typeof wc_add_to_cart_params !== 'undefined') {
                                        $.ajax(
                                            {
                                                type: 'POST',
                                                url: wc_add_to_cart_params.wc_ajax_url.toString().replace('%%endpoint%%', 'get_refreshed_fragments'),
                                                data: {
                                                    time: Date.now()
                                                },
                                                success: function (fragments) {
                                                    if (fragments && fragments.fragments) {
                                                        $.each(
                                                            fragments.fragments, function (key, value) {
                                                                $(key).replaceWith(value);
                                                            }
                                                        );
                                                        $('body').trigger('wc_fragment_refresh');
                                                        $('body').trigger('wc_update_cart');
                                                    }
                                                    // Reload page after updating fragments
                                                    setTimeout(
                                                        function () {
                                                            location.reload();
                                                        }, 300
                                                    );
                                                },
                                                error: function () {
                                                    // Reload even if fragment update fails
                                                    location.reload();
                                                }
                                            }
                                        );
                                    } else {
                                        // Reload page
                                        location.reload();
                                    }
                                },
                                error: function () {
                                    // Clean up localStorage even on error
                                    if (productId) {
                                        localStorage.removeItem('cpbwc_design_' + productId);
                                        localStorage.removeItem('cpbwc_restored_' + productId);
                                    }
                                    // Reload page
                                    location.reload();
                                }
                            }
                        );
                    }
                }
            );
        }
    }
);