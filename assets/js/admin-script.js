/**
 * Admin script for Custom Product Builder for WooCommerce.
 */
jQuery(document).ready(
    function ($) {

        var modal = $('#cpb_config_modal');
        var trigger = $('#cpb-configure-trigger');
        var toggle = $('#enable_cpbwc_toggle');
        var videoModal = $('#cpb-video-modal');
        var videoIframe = $('#cpb-video-iframe');
        var openVideoBtn = $('#cpb-open-video-modal');
        var closeVideoBtn = $('.cpb-video-close');

        /**
         * Open video modal.
         */
        openVideoBtn.on(
            'click', function (e) {
                e.preventDefault();
                var videoId = $(this).data('video-id');
                var embedUrl = 'https://www.youtube.com/embed/' + videoId + '?autoplay=1&rel=0';
                videoIframe.attr('src', embedUrl);
                videoModal.fadeIn(300);
                $('body').css('overflow', 'hidden');
            }
        );

        /**
         * Close video modal.
         */
        closeVideoBtn.on(
            'click', function () {
                videoModal.fadeOut(300);
                videoIframe.attr('src', '');
                $('body').css('overflow', 'auto');
            }
        );

        /**
         * Close video modal on click outside.
         */
        videoModal.on(
            'click', function (e) {
                if ($(e.target).is(videoModal)) {
                    videoModal.fadeOut(300);
                    videoIframe.attr('src', '');
                    $('body').css('overflow', 'auto');
                }
            }
        );

        /**
         * Close video modal on ESC key press.
         */
        $(document).on(
            'keydown', function (e) {
                if (e.keyCode === 27 && videoModal.is(':visible')) {
                    videoModal.fadeOut(300);
                    videoIframe.attr('src', '');
                    $('body').css('overflow', 'auto');
                }
            }
        );

        /**
         * Toggle visibility of configure trigger.
         */
        toggle.on(
            'change', function () {
                if ($(this).is(':checked')) {
                    trigger.fadeIn();
                } else {
                    trigger.fadeOut();
                }
            }
        );

        /**
         * Open modal.
         */
        trigger.on(
            'click', function (e) {
                e.preventDefault();
                modal.fadeIn();
            }
        );

        /**
         * Close modal.
         */
        $('.cpb-close-modal').on(
            'click', function () {
                modal.fadeOut();
                setTimeout(
                    function () {
                        goToStep(1);
                    }, 300
                );
            }
        );

        /**
         * Close modal on click outside.
         */
        $(window).on(
            'click', function (event) {
                if ($(event.target).is(modal)) {
                    modal.fadeOut();
                    setTimeout(
                        function () {
                            goToStep(1);
                        }, 300
                    );
                }
            }
        );

        var currentStep = 1;

        /**
         * Go to step.
         */
        function goToStep(step)
        {
            currentStep = step;

            $('.cpb-wizard-step').removeClass('active completed');
            $('.cpb-wizard-step').each(
                function () {
                    var stepNum = $(this).data('step');
                    if (stepNum < currentStep) {
                        $(this).addClass('completed');
                    } else if (stepNum === currentStep) {
                        $(this).addClass('active');
                    }
                }
            );

            var $steps = $('.cpb-wizard-steps');
            var $progressFill = $steps.find('.cpb-wizard-progress-fill');

            if ($progressFill.length === 0) {
                $steps.append('<div class="cpb-wizard-progress-fill"></div>');
                $progressFill = $steps.find('.cpb-wizard-progress-fill');
            }

            var progressPercent = 0;
            if (step === 2) {
                progressPercent = 50;
            } else if (step === 3) {
                progressPercent = 100;
            }

            var totalWidth = $steps.width() - 260;
            var fillWidth = (totalWidth * progressPercent) / 100;
            $progressFill.css('width', fillWidth + 'px');

            $('.cpb-wizard-content').removeClass('active');
            $('.cpb-wizard-content[data-step="' + step + '"]').addClass('active');

            var titles = {
                1: 'Step 1: Choose Builder Type',
                2: 'Step 2: Add Your Assets',
                3: 'Step 3: Configure Builder'
            };
            $('#cpb-wizard-title').text(titles[step]);

            if (step === 1) {
                $('.cpb-prev-step').hide();
                $('.cpb-next-step').show();
                $('.cpb-done-btn').hide();
            } else if (step === 3) {
                $('.cpb-prev-step').show();
                $('.cpb-next-step').hide();
                $('.cpb-done-btn').show();
            } else {
                $('.cpb-prev-step').show();
                $('.cpb-next-step').show();
                $('.cpb-done-btn').hide();
            }

            $('.cpb-modal-body').scrollTop(0);
        }

        /**
         * Next step.
         */
        $(document).on(
            'click', '.cpb-next-step', function (e) {
                e.preventDefault();
                if (currentStep < 3) {
                    goToStep(currentStep + 1);
                }
            }
        );

        /**
         * Previous step.
         */
        $(document).on(
            'click', '.cpb-prev-step', function (e) {
                e.preventDefault();
                if (currentStep > 1) {
                    goToStep(currentStep - 1);
                }
            }
        );

        /**
         * Done button.
         */
        $(document).on(
            'click', '.cpb-done-btn', function (e) {
                e.preventDefault();
                var $btn = $(this);
                var originalText = $btn.text();

                $btn.text('Saving...').prop('disabled', true);

                var data = {
                    action: 'cpbwc_save_settings',
                    security: $('#cpbwc_nonce').val(),
                    post_id: $('#post_ID').val(),
                    enable_cpbwc: $('#enable_cpbwc_toggle').is(':checked') ? '1' : '0',
                    cpbwc_builder_type: $('input[name="cpbwc_builder_type"]:checked').val(),
                    cpbwc_hide_merge_image: $('input[name="cpbwc_hide_merge_image"]').is(':checked') ? '1' : '0',
                    cpbwc_hide_draw: $('input[name="cpbwc_hide_draw"]').is(':checked') ? '1' : '0',
                    cpbwc_hide_preview: $('input[name="cpbwc_hide_preview"]').is(':checked') ? '1' : '0',
                    cpbwc_hide_add_template: $('input[name="cpbwc_hide_add_template"]').is(':checked') ? '1' : '0',
                    cpbwc_hide_add_textbox: $('input[name="cpbwc_hide_add_textbox"]').is(':checked') ? '1' : '0',
                    cpbwc_hide_download: $('input[name="cpbwc_hide_download"]').is(':checked') ? '1' : '0',
                    cpbwc_hide_reset: $('input[name="cpbwc_hide_reset"]').is(':checked') ? '1' : '0',
                    cpbwc_uploaded_product_images: [],
                    cpbwc_uploaded_product_builders: []
                };

                $('input[name="cpbwc_uploaded_product_images[]"]').each(
                    function () {
                        data.cpbwc_uploaded_product_images.push($(this).val());
                    }
                );
                $('input[name="cpbwc_uploaded_product_builders[]"]').each(
                    function () {
                        data.cpbwc_uploaded_product_builders.push($(this).val());
                    }
                );

                $.post(
                    ajaxurl, data, function (response) {
                        if (response.success) {
                            $btn.text('Saved!').css('background', '#10B981');
                            setTimeout(
                                function () {
                                    modal.fadeOut();
                                    $btn.text(originalText).prop('disabled', false).css('background', '');
                                    goToStep(1);
                                }, 800
                            );
                        } else {
                            alert(response.data.message || 'Error saving settings');
                            $btn.text(originalText).prop('disabled', false);
                        }
                    }
                ).fail(
                    function () {
                        alert('Server error. Please try again.');
                        $btn.text(originalText).prop('disabled', false);
                    }
                );
            }
        );

        /**
         * Builder option.
         */
        $(document).on(
            'click', '.cpb-builder-option:not(.cpb-pro-option)', function (e) {
                e.preventDefault();
                $('.cpb-builder-option').removeClass('selected');
                $(this).addClass('selected');
                $(this).find('input[type="radio"]').prop('checked', true);
            }
        );

        /**
         * Pro option.
         */
        $(document).on(
            'click', '.cpb-builder-option.cpb-pro-option', function (e) {
                e.preventDefault();
                window.open('https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=advanced-builder', '_blank');
            }
        );

        /**
         * Remove image.
         */
        $(document).on(
            'click', '.cpb-remove-img', function (e) {
                e.preventDefault();
                var $item = $(this).closest('.cpb-image-item');

                $item.css(
                    {
                        'transform': 'scale(0.8)',
                        'opacity': '0'
                    }
                );

                setTimeout(
                    function () {
                        $item.remove();
                    }, 300
                );
            }
        );

        /**
         * Canvas backgrounds — edit icon opens restriction preview (Pro feature; modal is preview-only in Free).
         */
        var $restrictModal = $('#cpb_restrict_modal');
        var $restrictPreview = $('#cpb_restrict_preview');
        var $restrictBox = $('#cpb_restrict_box');
        var $restrictX = $('#cpb_restrict_x');
        var $restrictY = $('#cpb_restrict_y');
        var $restrictW = $('#cpb_restrict_w');
        var $restrictH = $('#cpb_restrict_h');

        function cpbwcClamp(v, min, max) {
            return Math.max(min, Math.min(max, v));
        }

        function cpbwcGetRestrictStageMetrics() {
            var $wrapper = $restrictPreview.closest('.cpb-restrict-preview-wrapper');
            return {
                imgW: $restrictPreview.outerWidth() || 1,
                imgH: $restrictPreview.outerHeight() || 1
            };
        }

        function cpbwcSetRestrictBoxFromPercents(rect) {
            rect = rect || { x: 0, y: 0, w: 100, h: 100 };
            var m = cpbwcGetRestrictStageMetrics();
            var left = m.imgW * (rect.x / 100);
            var top = m.imgH * (rect.y / 100);
            var width = m.imgW * (rect.w / 100);
            var height = m.imgH * (rect.h / 100);
            $restrictBox.css({ left: left, top: top, width: width, height: height }).show();
            $restrictX.val(rect.x);
            $restrictY.val(rect.y);
            $restrictW.val(rect.w);
            $restrictH.val(rect.h);
        }

        function cpbwcOpenRestrictPreviewModal(imgId) {
            if (!$restrictModal.length || !imgId) {
                return;
            }
            $restrictModal.fadeIn(150).attr('aria-hidden', 'false');
            $('body').css('overflow', 'hidden');

            var attachment = wp.media.attachment(imgId);
            attachment.fetch().then(
                function () {
                    var sizes = attachment.get('sizes');
                    var url = sizes && sizes.large ? sizes.large.url : attachment.get('url');
                    if (!url) {
                        url = attachment.get('url');
                    }
                    $restrictPreview.attr('src', url);
                    if ($restrictPreview[0].complete && $restrictPreview[0].naturalWidth) {
                        setTimeout(
                            function () {
                                cpbwcSetRestrictBoxFromPercents({ x: 0, y: 0, w: 100, h: 100 });
                            }, 50
                        );
                    }
                }
            );

            $restrictPreview.off('load.cpbwcRestrict').on(
                'load.cpbwcRestrict', function () {
                    setTimeout(
                        function () {
                            cpbwcSetRestrictBoxFromPercents({ x: 0, y: 0, w: 100, h: 100 });
                        }, 50
                    );
                }
            );
        }

        function cpbwcCloseRestrictModal() {
            $restrictModal.fadeOut(150).attr('aria-hidden', 'true');
            $('body').css('overflow', 'auto');
        }

        $(document).on(
            'click', '.cpb-edit-img', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var imgId = parseInt($(this).data('id'), 10);
                cpbwcOpenRestrictPreviewModal(imgId);
            }
        );

        $(document).on(
            'click', '.cpb-restrict-close', function (e) {
                e.preventDefault();
                cpbwcCloseRestrictModal();
            }
        );

        $restrictModal.on(
            'click', function (e) {
                if ($(e.target).is($restrictModal)) {
                    cpbwcCloseRestrictModal();
                }
            }
        );

        /**
         * Upload images.
         */
        $(document).on(
            'click', '.cpbwc-upload-images', function (e) {
                e.preventDefault();
                var $placeholder = $(this);
                var category = $placeholder.data('name');

                var frame = wp.media(
                    {
                        title: 'Select or Upload Product Assets',
                        button: {
                            text: 'Add to Designer'
                        },
                        multiple: true
                    }
                );

                frame.on(
                    'selection:select selection:deselect selection:update', function () {
                        if (frame.toolbar) {
                            var selectButton = frame.toolbar.get('select');
                            if (selectButton) {
                                selectButton.options.text = 'Add to Designer';
                                selectButton.refresh();
                            }
                        }
                    }
                );

                frame.on(
                    'select', function () {
                        var attachments = frame.state().get('selection').toJSON();
                        attachments.forEach(
                            function (attachment) {
                                if ($('.image-' + attachment.id + '[name*="' + category + '"]').length > 0) { return;
                                }

                                var thumbUrl = attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;

                                var editBtn = '';
                                if (category === 'images') {
                                    editBtn = '<span class="cpb-edit-img edit" data-id="' + attachment.id + '" data-name="' + category + '" title="Edit logo restriction area">✎</span>';
                                }

                                var html = `
                                <div class='cpb-image-item image-${attachment.id}' style='display:none'>
                                    <img src='${thumbUrl}' />
                                    <input type='hidden' name='cpbwc_uploaded_product_${category}[]' value='${attachment.id}'>
                                    ${editBtn}
                                    <span class='cpb-remove-img remove' data-id='${attachment.id}' data-name='${category}'>&times;</span>
                                </div>`;

                                var $newImg = $(html);
                                $placeholder.before($newImg);
                                $newImg.fadeIn();
                            }
                        );

                        frame.close();
                    }
                );

                frame.open();
            }
        );

        /**
         * Google fonts.
         */
        var googleFonts = [
        'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Oswald', 'Raleway', 'PT Sans',
        'Ubuntu', 'Poppins', 'Noto Sans', 'Nunito', 'Playfair Display', 'Merriweather',
        'Mukta', 'Rubik', 'Work Sans', 'Inter', 'Quicksand', 'Bebas Neue', 'Kanit',
        'Barlow', 'Oxygen', 'Lora', 'Mulish', 'Inconsolata', 'Heebo', 'Fira Sans',
        'Titillium Web', 'DM Sans', 'Karla', 'Hind', 'Josefin Sans', 'Libre Baskerville',
        'Arimo', 'Bitter', 'Cabin', 'Crimson Text', 'Dosis', 'EB Garamond', 'Exo 2',
        'Fjalla One', 'IBM Plex Sans', 'Libre Franklin', 'Lobster', 'Manrope',
        'Nanum Gothic', 'Noto Serif', 'Nunito Sans', 'Pacifico', 'Permanent Marker',
        'Prompt', 'PT Serif', 'Questrial', 'Righteous', 'Shadows Into Light',
        'Signika Negative', 'Slabo 27px', 'Teko', 'Yanone Kaffeesatz', 'Zilla Slab',
        'Anton', 'Comfortaa', 'Dancing Script', 'Indie Flower', 'Satisfy', 'Caveat',
        'Abril Fatface', 'Acme', 'Alfa Slab One', 'Amatic SC', 'Archivo', 'Asap',
        'Bangers', 'Barlow Condensed', 'Bree Serif', 'Cormorant', 'Domine', 'Epilogue',
        'Hind Siliguri', 'Jost', 'Lexend', 'Martel', 'Maven Pro', 'Monoton', 'Noto Sans JP',
        'Old Standard TT', 'Patua One', 'Pathway Gothic One', 'Play', 'Ramabhadra',
        'Red Hat Display', 'Russo One', 'Saira', 'Source Code Pro', 'Space Grotesk',
        'Staatliches', 'Varela Round', 'Vollkorn', 'Yellowtail', 'Zeyada',
        'Abel', 'Advent Pro', 'Alegreya', 'Alegreya Sans', 'Almarai', 'Amiri',
        'Architects Daughter', 'Archivo Black', 'Archivo Narrow', 'Asap Condensed',
        'Assistant', 'Audiowide', 'Cairo', 'Cardo', 'Catamaran', 'Coda', 'Concert One',
        'Courgette', 'Damion', 'Frank Ruhl Libre', 'Gelasio', 'Gloria Hallelujah',
        'Gothic A1', 'Great Vibes', 'Impact', 'Kalam', 'Kaushan Script', 'Kreon',
        'Libre Caslon Text', 'Literata', 'Lobster Two', 'Merienda', 'Noticia Text',
        'Overpass', 'Parisienne', 'Passion One', 'Patrick Hand', 'Philosopher',
        'Poiret One', 'Press Start 2P', 'Rambla', 'Rokkitt', 'Saira Condensed',
        'Sanchez', 'Sansita', 'Sarabun', 'Secular One', 'Sen', 'Signika', 'Six Caps',
        'Spartan', 'Spectral', 'Tajawal', 'Taviraj', 'Telex', 'Ultra', 'Unna',
        'Vidaloka', 'Volkhov', 'Yantramanav'
        ];

        var allFonts = googleFonts.sort();
        var selectedFonts = [];

        $('#cpbwc-font-tags .cpbwc-font-tag').each(
            function () {
                selectedFonts.push($(this).data('font'));
            }
        );

        /**
         * Remove font.
         */
        $(document).on(
            'click', '.cpbwc-remove-font', function (e) {
                e.preventDefault();
                var $tag = $(this).closest('.cpbwc-font-tag');
                var font = $tag.data('font');

                $tag.fadeOut(
                    200, function () {
                        $(this).remove();
                    }
                );

                selectedFonts = selectedFonts.filter(
                    function (f) {
                        return f !== font; }
                );
            }
        );

        /**
         * Add font.
         */
        $('#cpbwc-add-font-btn').on(
            'click', function (e) {
                e.preventDefault();
                renderFontList(allFonts);
                $('#cpbwc-font-modal').fadeIn(200);
            }
        );

        /**
         * Close modal.
         */
        $('#cpbwc-modal-close').on(
            'click', function (e) {
                e.preventDefault();
                $('#cpbwc-font-modal').fadeOut(200);
            }
        );

        /**
         * Close modal on click outside.
         */
        $('.cpbwc-modal-overlay').on(
            'click', function (e) {
                if (e.target === this) {
                    $('#cpbwc-font-modal').fadeOut(200);
                }
            }
        );

        /**
         * Search font.
         */
        $('#cpbwc-font-search').on(
            'input', function () {
                var search = $(this).val().toLowerCase();
                var filtered = allFonts.filter(
                    function (font) {
                        return font.toLowerCase().indexOf(search) !== -1;
                    }
                );
                renderFontList(filtered);
            }
        );

        /**
         * Render font list.
         */
        function renderFontList(fonts)
        {
            var $list = $('#cpbwc-font-list');
            $list.empty();

            fonts.forEach(
                function (font) {
                    var isSelected = selectedFonts.indexOf(font) !== -1;
                    var $item = $('<div class="cpbwc-font-item' + (isSelected ? ' selected' : '') + '"></div>')
                    .text(font)
                    .css('font-family', "'" + font + "', sans-serif")
                    .data('font', font);

                    $list.append($item);

                    if (!document.querySelector('link[href*="' + font.replace(/ /g, '+') + '"]')) {
                        var link = document.createElement('link');
                        link.href = 'https://fonts.googleapis.com/css2?family=' + font.replace(/ /g, '+') + '&display=swap';
                        link.rel = 'stylesheet';
                        document.head.appendChild(link);
                    }
                }
            );

            /**
             * Select font.
             */
            $('.cpbwc-font-item').on(
                'click', function () {
                    var font = $(this).data('font');

                    if (selectedFonts.indexOf(font) === -1) {
                        selectedFonts.push(font);
                        addFontTag(font);
                        $(this).addClass('selected');
                    } else {
                        selectedFonts = selectedFonts.filter(
                            function (f) {
                                return f !== font; }
                        );
                        $('#cpbwc-font-tags .cpbwc-font-tag[data-font="' + font + '"]').fadeOut(
                            200, function () {
                                $(this).remove();
                            }
                        );
                        $(this).removeClass('selected');
                    }
                }
            );
        }

        /**
         * Add font tag.
         */
        function addFontTag(font)
        {
            var $tag = $(
                '<span class="cpbwc-font-tag" data-font="' + font + '">' +
                font +
                '<button type="button" class="cpbwc-remove-font" aria-label="Remove font">×</button>' +
                '<input type="hidden" name="cpbwc_textbox_font_family[]" value="' + font + '">' +
                '</span>'
            );

            $('#cpbwc-font-tags').append($tag);
            $tag.hide().fadeIn(200);
        }

        /**
         * Add font tag.
         */
        selectedFonts.forEach(
            function (font) {
                if (!document.querySelector('link[href*="' + font.replace(/ /g, '+') + '"]')) {
                    var link = document.createElement('link');
                    link.href = 'https://fonts.googleapis.com/css2?family=' + font.replace(/ /g, '+') + '&display=swap';
                    link.rel = 'stylesheet';
                    document.head.appendChild(link);
                }
            }
        );
    }
);