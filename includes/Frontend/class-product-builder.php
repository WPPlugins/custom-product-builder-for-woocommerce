<?php

/**
 * Class: ProductBuilder
 * @package Custom Product Builder Pro For WooCommerce
 */
namespace CustomProductBuilderProWC;

use CustomProductBuilderProWC\Toolkit\Toolkit_Loader;
defined( 'ABSPATH' ) || exit;
/**
 * Class ProductBuilder
 */
final class ProductBuilder {
    /**
     * Loads Simple Builder's script
     */
    public static function load_simple_builder_front_scripts() {
        add_action( 'wp_enqueue_scripts', static function () {
            if ( !is_product() ) {
                return;
            }
            $product_id = get_the_ID();
            if ( !$product_id || !cpbpwc_is_enabled( $product_id ) ) {
                return;
            }
            if ( cpbpwc_is_setting_enabled( 'enable_advance', $product_id ) ) {
                return;
            }
            wp_enqueue_style(
                'cpbpwc-builder-skeleton',
                CPBPWC_PLUGIN_URL . '/assets/css/cpb-builder-skeleton.css',
                array(),
                self::asset_version( 'assets/css/cpb-builder-skeleton.css' )
            );
            wp_enqueue_script(
                'cpbpwc-designer-placement',
                cpbpwc_resolve_asset_url( 'assets/js/cpb-designer-placement.js' ),
                array(),
                cpbpwc_asset_version_for_path( 'assets/js/cpb-designer-placement.js' ),
                true
            );
        }, 5 );
        add_action( 'wp_enqueue_scripts', array(__CLASS__, 'wp_enqueue_simple_builder_scripts') );
    }

    /**
     * Enqueue Simple Builder Scripts
     */
    public static function wp_enqueue_simple_builder_scripts() {
        $product_id = get_the_ID();
        $data = cpbpwc_get_all_images( $product_id );
        $restrictions = get_post_meta( $product_id, 'cpbpwc_canvas_logo_restrictions', true );
        if ( !is_array( $restrictions ) ) {
            $restrictions = array();
        }
        $labels = cpbpwc_get_button_labels( $product_id );
        $atc_text = ( function_exists( 'cpbpwc_get_product_add_to_cart_button_text' ) ? cpbpwc_get_product_add_to_cart_button_text( $product_id ) : __( 'Add to cart', 'cpbpwc' ) );
        $design_hash = cpbpwc_resolve_design_hash( $product_id );
        if ( !$design_hash && function_exists( 'cpbpwc_ensure_design_session_hash' ) ) {
            $design_hash = cpbpwc_ensure_design_session_hash( $product_id );
        } elseif ( $design_hash ) {
            cpbpwc_set_design_hash_cookie( $design_hash );
        }
        // No saved design means this page starts a fresh one; drop extras from earlier designs.
        if ( function_exists( 'cpbpwc_reset_design_price_lines' ) && '' === (string) cpbpwc_get_image_url( $product_id, $design_hash ) ) {
            cpbpwc_reset_design_price_lines( $product_id );
        }
        $wc_product = wc_get_product( $product_id );
        $raw_base_price = ( $wc_product ? (float) $wc_product->get_price( 'edit' ) : 0 );
        $cpbpwc_addon = ( $design_hash ? get_transient( "cpbpwc_product_price_{$design_hash}_{$product_id}" ) : false );
        $existing_addon_value = ( $cpbpwc_addon && is_numeric( $cpbpwc_addon ) ? (float) $cpbpwc_addon : 0.0 );
        // Fallback: derive from the cart line unit price when the transient is unavailable.
        if ( $existing_addon_value <= 0 && function_exists( 'WC' ) && WC()->cart ) {
            foreach ( WC()->cart->get_cart() as $cart_item ) {
                if ( (int) ($cart_item['product_id'] ?? 0) !== (int) $product_id ) {
                    continue;
                }
                if ( empty( $cart_item['cpbpwc_hash'] ) || empty( $cart_item['data'] ) || !is_a( $cart_item['data'], 'WC_Product' ) ) {
                    continue;
                }
                $line_unit = (float) $cart_item['data']->get_price( 'edit' );
                $derived = $line_unit - $raw_base_price;
                if ( $derived > 0 ) {
                    $existing_addon_value = $derived;
                    if ( !$design_hash ) {
                        $design_hash = cpbpwc_sanitize_design_hash( $cart_item['cpbpwc_hash'] );
                        cpbpwc_set_design_hash_cookie( $design_hash );
                    }
                }
                break;
            }
        }
        $ai_clipart_price_raw = get_post_meta( $product_id, 'cpbpwc_ai_clipart_variation_price', true );
        $ai_clipart_price = ( is_numeric( $ai_clipart_price_raw ) ? max( 0, (int) $ai_clipart_price_raw ) : 0 );
        $data['data'] = array(
            'token'                             => wp_create_nonce( 'cpbpwc-security' ),
            'ajaxurl'                           => admin_url( 'admin-ajax.php' ),
            'product_id'                        => $product_id,
            'cart_url'                          => ( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '' ),
            'cart_hash'                         => ( $design_hash ? $design_hash : (( function_exists( 'cpbpwc_ensure_design_session_hash' ) ? cpbpwc_ensure_design_session_hash( $product_id ) : cpbpwc_get_cart_hash() )) ),
            'ai_clipart_price'                  => $ai_clipart_price,
            'user_upload_bg_price'              => cpbpwc_get_user_upload_bg_price( $product_id ),
            'user_upload_clipart_price'         => cpbpwc_get_user_upload_clipart_price( $product_id ),
            'user_upload_bg_price_enabled'      => ( cpbpwc_is_user_upload_bg_price_enabled( $product_id ) ? 1 : 0 ),
            'user_upload_clipart_price_enabled' => ( cpbpwc_is_user_upload_clipart_price_enabled( $product_id ) ? 1 : 0 ),
            'base_price'                        => $raw_base_price,
            'existing_addon'                    => $existing_addon_value,
            'unit_price'                        => $raw_base_price + $existing_addon_value,
            'settings'                          => cpbpwc_get_storefront_builder_settings( $product_id ),
        );
        $data['data']['product_fill'] = cpbpwc_get_product_fill_config( $product_id );
        $data['data']['print_export'] = cpbpwc_get_print_export_config( $product_id );
        // Restrict Area (design area) is a Pro feature.
        if ( function_exists( 'cpbpwc_pro_settings_locked' ) && cpbpwc_pro_settings_locked() ) {
            $restrictions = array();
        }
        $data['data']['canvas_logo_restrictions'] = $restrictions;
        $data['cart_page_url'] = ( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '' );
        // Multi-size batch ordering config.
        $data['data']['batch'] = cpbpwc_get_batch_config( $product_id );
        $data['data']['batch_designs_enabled'] = ( Builder_Features::is_module_enabled( 'batch_designs' ) ? 1 : 0 );
        $try_on_settings = ( function_exists( 'cpbpwc_get_virtual_try_on_settings' ) ? cpbpwc_get_virtual_try_on_settings() : array() );
        $data['data']['virtual_try_on'] = array(
            'allow_camera'      => ( isset( $try_on_settings['allow_camera'] ) ? (string) $try_on_settings['allow_camera'] : '1' ),
            'default_scale'     => ( isset( $try_on_settings['default_scale'] ) ? (int) $try_on_settings['default_scale'] : 58 ),
            'default_offset_y'  => ( isset( $try_on_settings['default_offset_y'] ) ? (int) $try_on_settings['default_offset_y'] : 34 ),
            'ai_try_on_enabled' => ( function_exists( 'cpbpwc_is_virtual_try_on_ai_enabled' ) && cpbpwc_is_virtual_try_on_ai_enabled() ? 1 : 0 ),
        );
        $google_fonts = ( function_exists( 'cpbpwc_get_google_only_fonts' ) ? cpbpwc_get_google_only_fonts( cpbpwc_get_textbox_fonts() ) : cpbpwc_get_textbox_fonts() );
        $fonts = ( function_exists( 'cpbpwc_get_builder_fonts' ) ? cpbpwc_get_builder_fonts() : $google_fonts );
        // The text box font dropdown is built from data.fonts (as in the advance builder).
        $data['data']['fonts'] = $fonts;
        $data['textbox_settings'] = cpbpwc_get_textbox_runtime_settings( $product_id, $fonts );
        $data['button_visibility'] = array(
            'hide_merge_image'  => ( cpbpwc_is_setting_enabled( 'add_image', $product_id ) ? '0' : '1' ),
            'hide_draw'         => ( cpbpwc_is_setting_enabled( 'draw', $product_id ) ? '0' : '1' ),
            'hide_preview'      => ( cpbpwc_is_setting_enabled( 'preview', $product_id ) ? '0' : '1' ),
            'hide_add_template' => ( cpbpwc_is_setting_enabled( 'add_background_image', $product_id ) ? '0' : '1' ),
            'hide_add_textbox'  => ( cpbpwc_is_setting_enabled( 'add_text', $product_id ) ? '0' : '1' ),
            'hide_download'     => ( cpbpwc_is_setting_enabled( 'download_image', $product_id ) ? '0' : '1' ),
            'hide_reset'        => ( cpbpwc_is_setting_enabled( 'reset', $product_id ) ? '0' : '1' ),
        );
        $data['i18n'] = array(
            'mergeImageText'              => ( !empty( $labels['merge'] ) ? $labels['merge'] : __( 'Merge Image', 'cpbpwc' ) ),
            'drawText'                    => ( !empty( $labels['draw'] ) ? $labels['draw'] : __( 'Draw', 'cpbpwc' ) ),
            'addTextBoxText'              => ( !empty( $labels['add_textbox'] ) ? $labels['add_textbox'] : __( 'Add TextBox', 'cpbpwc' ) ),
            'previewText'                 => ( !empty( $labels['preview'] ) ? $labels['preview'] : __( 'Preview', 'cpbpwc' ) ),
            'addToCartText'               => $atc_text,
            'addTemplateText'             => ( !empty( $labels['add_image'] ) ? $labels['add_image'] : __( 'Add Template', 'cpbpwc' ) ),
            'resetText'                   => ( !empty( $labels['reset'] ) ? $labels['reset'] : __( 'Reset', 'cpbpwc' ) ),
            'imageGeneratorText'          => ( !empty( $labels['download'] ) ? $labels['download'] : __( 'Download Image', 'cpbpwc' ) ),
            'stopBrushingText'            => __( 'Stop Brushing', 'cpbpwc' ),
            'canvasLoadingText'           => __( 'Canvas Loading', 'cpbpwc' ),
            'canvasZoomInText'            => __( 'Zoom in', 'cpbpwc' ),
            'canvasZoomOutText'           => __( 'Zoom out', 'cpbpwc' ),
            'canvasSwitchViewText'        => __( 'Switch view', 'cpbpwc' ),
            'canvasUndoLabel'             => __( 'Undo', 'cpbpwc' ),
            'canvasRedoLabel'             => __( 'Redo', 'cpbpwc' ),
            'canvasViewSelectLabel'       => __( 'Product view', 'cpbpwc' ),
            'textColorTip'                => __( 'Text Color', 'cpbpwc' ),
            'outlineColorTip'             => __( 'Outline Color', 'cpbpwc' ),
            'outlineWidthTip'             => __( 'Outline Width', 'cpbpwc' ),
            'moreOptionsTip'              => __( 'More Options', 'cpbpwc' ),
            'removeTextTip'               => __( 'Remove Text', 'cpbpwc' ),
            'aiCreativeText'              => ( !empty( $labels['ai_creative'] ) ? $labels['ai_creative'] : __( 'AI Creative', 'cpbpwc' ) ),
            'aiModalTitle'                => ( !empty( $labels['ai_creative'] ) ? $labels['ai_creative'] : __( 'AI Image Generator', 'cpbpwc' ) ),
            'aiPromptPlaceholder'         => __( 'e.g., A beautiful cat in space...', 'cpbpwc' ),
            'aiGenerateButton'            => __( 'Generate', 'cpbpwc' ),
            'aiDescriptionText'           => __( 'Generate high-quality images using AI and add them to your design.', 'cpbpwc' ),
            'aiOpenModalButton'           => __( 'Open AI Tool', 'cpbpwc' ),
            'cancelText'                  => __( 'Cancel', 'cpbpwc' ),
            'empty_design_assets'         => __( 'No design assets configured. Please add canvas images or elements in the builder settings.', 'cpbpwc' ),
            'multiViewPreviewAll'         => __( 'All views', 'cpbpwc' ),
            'multiViewPreviewTitle'       => __( 'All product views', 'cpbpwc' ),
            'multiViewEmpty'              => __( 'Template only — design on canvas', 'cpbpwc' ),
            'multiViewGalleryPrev'        => __( 'Previous view', 'cpbpwc' ),
            'multiViewGalleryNext'        => __( 'Next view', 'cpbpwc' ),
            'multiViewGalleryAddToCart'   => __( 'Add to cart', 'cpbpwc' ),
            'multiViewGalleryAdding'      => __( 'Adding…', 'cpbpwc' ),
            'uploadVariationText'         => __( 'Upload Variation Image', 'cpbpwc' ),
            'uploadClipartText'           => __( 'Upload Clipart Image', 'cpbpwc' ),
            'canvasExportBlockedText'     => __( 'Could not export design image. Please disable Jetpack Site Accelerator for this product page and try again.', 'cpbpwc' ),
            'canvasNotReadyText'          => __( 'Canvas not ready, please wait a moment.', 'cpbpwc' ),
            'somethingWentWrongText'      => __( 'Something went wrong. Please try again.', 'cpbpwc' ),
            'clipartImageLimitText'       => __( 'You have reached the maximum number of images allowed.', 'cpbpwc' ),
            'aiGenerationLimitText'       => __( 'You have reached the maximum number of AI generations allowed.', 'cpbpwc' ),
            'aiComposerText'              => ( !empty( $labels['ai_design_composer'] ) ? $labels['ai_design_composer'] : __( 'AI Design', 'cpbpwc' ) ),
            'aiComposerTitle'             => ( !empty( $labels['ai_design_composer'] ) ? $labels['ai_design_composer'] : __( 'AI Design Composer', 'cpbpwc' ) ),
            'aiComposerDesc'              => __( 'Describe an idea and get ready-made layouts using this product’s colors, clipart and fonts.', 'cpbpwc' ),
            'aiComposerPlaceholder'       => __( 'e.g., Bold nautical theme with anchor and short slogan', 'cpbpwc' ),
            'aiComposerGenerate'          => __( 'Generate designs', 'cpbpwc' ),
            'aiComposerApply'             => __( 'Use this design', 'cpbpwc' ),
            'aiComposerOpen'              => __( 'Create with AI', 'cpbpwc' ),
            'aiComposerApplied'           => __( 'Design applied. You can add to cart when ready.', 'cpbpwc' ),
            'aiComposerWorking'           => __( 'Analyzing canvas, colors & clipart…', 'cpbpwc' ),
            'aiComposerPremium'           => __( 'Premium AI', 'cpbpwc' ),
            'aiComposerGarmentColors'     => __( 'garment colors', 'cpbpwc' ),
            'aiComposerCliparts'          => __( 'cliparts', 'cpbpwc' ),
            'aiComposerFillColors'        => __( 'fill colors', 'cpbpwc' ),
            'aiComposerGarment'           => __( 'Garment', 'cpbpwc' ),
            'aiComposerPromptRequired'    => __( 'Please describe your idea first.', 'cpbpwc' ),
            'tryOnButton'                 => ( !empty( $labels['virtual_try_on'] ) ? $labels['virtual_try_on'] : __( 'Try On', 'cpbpwc' ) ),
            'tryOnTitle'                  => ( !empty( $labels['virtual_try_on'] ) ? $labels['virtual_try_on'] : __( 'See it on you', 'cpbpwc' ) ),
            'tryOnPremium'                => __( 'Virtual Try-On', 'cpbpwc' ),
            'tryOnUpload'                 => __( 'Upload', 'cpbpwc' ),
            'tryOnCamera'                 => __( 'Camera', 'cpbpwc' ),
            'tryOnUploadHint'             => __( 'JPG or PNG, front-facing', 'cpbpwc' ),
            'tryOnCapture'                => __( 'Take photo', 'cpbpwc' ),
            'tryOnSize'                   => __( 'Size', 'cpbpwc' ),
            'tryOnPosition'               => __( 'Up / down', 'cpbpwc' ),
            'tryOnPreviewHint'            => __( 'Quick preview places a flat mockup on your photo. Drag it or use the sliders to line it up.', 'cpbpwc' ),
            'tryOnDownload'               => __( 'Download preview', 'cpbpwc' ),
            'tryOnNeedPhoto'              => __( 'Upload or capture a photo', 'cpbpwc' ),
            'tryOnNoDesign'               => __( 'Customize the product first', 'cpbpwc' ),
            'tryOnDesignMissing'          => __( 'Add your design on the canvas first, then open Virtual Try-On.', 'cpbpwc' ),
            'tryOnCameraDenied'           => __( 'Could not access the camera. Allow camera permission in the browser, then try again.', 'cpbpwc' ),
            'tryOnCameraMissing'          => __( 'No camera was found on this device.', 'cpbpwc' ),
            'tryOnCameraHttps'            => __( 'Live camera preview is not available on this page. Use Take photo to open your device camera, or upload a photo instead.', 'cpbpwc' ),
            'tryOnCameraHttpsShort'       => __( 'Live preview is not available here. Tap Take photo to use your device camera.', 'cpbpwc' ),
            'tryOnCameraUnsupported'      => __( 'This browser does not support the camera here. Please upload a photo instead.', 'cpbpwc' ),
            'tryOnCameraDisabled'         => __( 'Camera capture is disabled for this store. Please upload a photo.', 'cpbpwc' ),
            'tryOnCameraNotReady'         => __( 'Camera is not ready yet. Wait for the live preview, or allow camera access and try again.', 'cpbpwc' ),
            'tryOnAiTab'                  => __( 'AI try-on', 'cpbpwc' ),
            'tryOnManualTab'              => __( 'Quick preview', 'cpbpwc' ),
            'tryOnAiGenerate'             => __( 'Generate AI try-on', 'cpbpwc' ),
            'tryOnAiWorking'              => __( 'Analyzing your photo and fitting the garment…', 'cpbpwc' ),
            'tryOnAiNeedPhoto'            => __( 'Upload or capture a front-facing photo first.', 'cpbpwc' ),
            'tryOnAiFailed'               => __( 'AI try-on could not be completed. Try a clearer photo or use Quick preview.', 'cpbpwc' ),
            'tryOnAiLimit'                => __( 'You have reached the maximum number of AI try-ons for this product.', 'cpbpwc' ),
            'tryOnAiHint'                 => __( 'AI analyzes your photo and dresses you in your customized product.', 'cpbpwc' ),
            'tryOnAiHintPreview'          => __( 'Generate an AI try-on to see the product worn realistically.', 'cpbpwc' ),
            'priceLabel'                  => __( 'Price', 'cpbpwc' ),
            'productFillColorText'        => __( 'Background', 'cpbpwc' ),
            'printExportPreparingText'    => __( 'Preparing print file…', 'cpbpwc' ),
            'printExportFailedText'       => __( 'Could not create the print file. Please try again.', 'cpbpwc' ),
            'removeBackgroundText'        => __( 'Remove BG', 'cpbpwc' ),
            'rotateText'                  => __( 'Rotate', 'cpbpwc' ),
            'removeBackgroundWorkingText' => __( 'Removing background…', 'cpbpwc' ),
            'removeBackgroundLoadingText' => __( 'Preparing…', 'cpbpwc' ),
            'removeBackgroundFailedText'  => __( 'Could not remove the background. Please try again.', 'cpbpwc' ),
            'batchTitle'                  => __( 'Select variants', 'cpbpwc' ),
            'batchColors'                 => __( 'Colors', 'cpbpwc' ),
            'batchBody'                   => __( 'Sizes & quantities', 'cpbpwc' ),
            'batchQuantity'               => __( 'Quantity', 'cpbpwc' ),
            'batchPrice'                  => __( 'Price', 'cpbpwc' ),
            'batchContinue'               => __( 'Continue', 'cpbpwc' ),
            'batchAddDesign'              => __( 'Add this design', 'cpbpwc' ),
            'batchViewDesign'             => __( 'Save my design', 'cpbpwc' ),
            'batchViewDesigns'            => __( 'View my designs', 'cpbpwc' ),
            'batchSaveDesign'             => __( 'Save my design', 'cpbpwc' ),
            'batchSaving'                 => __( 'Saving…', 'cpbpwc' ),
            'batchAddAllToCart'           => __( 'Add all to cart', 'cpbpwc' ),
            'batchPreview'                => __( 'Preview', 'cpbpwc' ),
            'batchDelete'                 => __( 'Delete', 'cpbpwc' ),
            'batchSave'                   => __( 'Save', 'cpbpwc' ),
            'batchDesignLabel'            => __( 'Design', 'cpbpwc' ),
            'batchQuantityLabel'          => __( 'Quantity', 'cpbpwc' ),
            'batchPriceLabel'             => __( 'Price', 'cpbpwc' ),
            'batchClose'                  => __( 'Close', 'cpbpwc' ),
            'batchAddToCart'              => __( 'Add to cart', 'cpbpwc' ),
            'batchEmpty'                  => __( 'No designs yet. Create a design and add it to the list.', 'cpbpwc' ),
            'gridEmpty'                   => __( 'Enter a quantity for an in-stock size to add this design to the cart.', 'cpbpwc' ),
            'batchItem'                   => __( 'item', 'cpbpwc' ),
            'batchItems'                  => __( 'items', 'cpbpwc' ),
            'batchSoldOut'                => __( 'Sold out', 'cpbpwc' ),
            'batchOutOfStock'             => __( 'Out of stock', 'cpbpwc' ),
            'batchQtyFor'                 => __( 'Quantity for size %s', 'cpbpwc' ),
            'batchViewUnavailable'        => __( 'This size/color is not available for the current view.', 'cpbpwc' ),
            'batchSelectColorFirst'       => __( 'Please select a color first.', 'cpbpwc' ),
            'batchNoQty'                  => __( 'Enter at least one quantity.', 'cpbpwc' ),
            'batchAdding'                 => __( 'Adding…', 'cpbpwc' ),
        );
        Toolkit_Loader::reset_enqueue_tracking();
        Toolkit_Loader::set_enqueue_context( array(
            'product_id' => $product_id,
            'settings'   => $data['data']['settings'],
        ) );
        /** Filters the Simple builder js (default legacy path resolves to core). */
        $builder_js = apply_filters( 'cpbpwc_builder_js', cpbpwc_resolve_asset_url( 'assets/js/builder.js' ) );
        $builder_js_ver = cpbpwc_asset_version_for_path( 'assets/js/builder.js' );
        $cpb_mv_ver = cpbpwc_asset_version_for_path( 'assets/js/cpb-multi-view.js' );
        $front_js_ver = cpbpwc_asset_version_for_path( 'assets/js/front.js' );
        $skeleton_js_ver = cpbpwc_asset_version_for_path( 'assets/js/cpb-builder-skeleton.js' );
        $runtime_js_ver = cpbpwc_asset_version_for_path( 'assets/js/core/toolkit-runtime.js' );
        self::enqueue_builder_styles( 'cpbpwc-front-style', 'assets/css/front-style.css' );
        wp_enqueue_script(
            'cpbpwc-toolkit-runtime',
            cpbpwc_resolve_asset_url( 'assets/js/core/toolkit-runtime.js' ),
            array(),
            $runtime_js_ver,
            true
        );
        wp_enqueue_script(
            'cpbpwc-builder-skeleton',
            cpbpwc_resolve_asset_url( 'assets/js/cpb-builder-skeleton.js' ),
            array('jquery'),
            $skeleton_js_ver,
            true
        );
        wp_enqueue_script(
            'cpbpwc-jquery-ui-touch',
            cpbpwc_resolve_asset_url( 'assets/js/jquery-ui-touch-punch.min.js' ),
            array('jquery-ui-draggable', 'jquery-ui-resizable'),
            CPBPWC_VERSION,
            true
        );
        wp_enqueue_script(
            'cpbpwc-builder',
            $builder_js,
            array('cpbpwc-jquery-ui-touch', 'cpbpwc-toolkit-runtime'),
            $builder_js_ver,
            true
        );
        wp_localize_script( 'cpbpwc-builder', 'cpbpwc', $data );
        Feature_Assets::enqueue_simple_builder_features();
        self::maybe_enqueue_remove_background_script( $product_id, 'cpbpwc-builder' );
        $front_deps = Toolkit_Loader::get_front_script_dependencies( 'cpbpwc-builder' );
        wp_enqueue_script(
            'cpbpwc-builder-front',
            cpbpwc_resolve_asset_url( 'assets/js/front.js' ),
            $front_deps,
            $front_js_ver,
            true
        );
        wp_enqueue_script(
            'cpbpwc-multi-view',
            cpbpwc_resolve_asset_url( 'assets/js/cpb-multi-view.js' ),
            array('jquery', 'cpbpwc-builder-front'),
            $cpb_mv_ver,
            true
        );
        /**
         * Optional storefront extensions (batch designs, pro modules, etc.).
         *
         * @param int   $product_id Product ID.
         * @param array $data       Localized cpbpwc payload.
         */
        do_action( 'cpbpwc_enqueue_simple_builder_assets', $product_id, $data );
        wp_localize_script( 'cpbpwc-builder-front', 'cpbpwc', $data );
        // Always load Poppins for builder UI chrome (labels/tooltips/buttons).
        wp_enqueue_style(
            'cpbpwc-google-fonts-poppins',
            'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap',
            array(),
            null
        );
        if ( !empty( $google_fonts ) ) {
            $font_list = implode( '|', array_map( 'urlencode', $google_fonts ) );
            wp_enqueue_style(
                'cpbpwc-google-fonts',
                'https://fonts.googleapis.com/css?family=' . $font_list,
                array('cpbpwc-google-fonts-poppins'),
                null
            );
        }
        // Merchant-uploaded fonts (never part of the Google request).
        if ( function_exists( 'cpbpwc_enqueue_custom_fonts' ) ) {
            cpbpwc_enqueue_custom_fonts();
        }
    }

    /**
     * Ensure background-removal helper script loads when clipart or canvas BG removal is enabled.
     *
     * @param int    $product_id     Product ID.
     * @param string $builder_handle Main builder script handle.
     * @return void
     */
    private static function maybe_enqueue_remove_background_script( $product_id, $builder_handle ) {
        $needs = false;
        if ( function_exists( 'cpbpwc_is_remove_background_clipart_enabled' ) && cpbpwc_is_remove_background_clipart_enabled( $product_id ) ) {
            $needs = true;
        }
        if ( !$needs && function_exists( 'cpbpwc_is_remove_background_enabled' ) && cpbpwc_is_remove_background_enabled( $product_id ) ) {
            $needs = true;
        }
        if ( !$needs ) {
            return;
        }
        $relative = 'assets/js/cpb-remove-bg.js';
        if ( wp_script_is( 'cpbpwc-remove-bg', 'registered' ) || wp_script_is( 'cpbpwc-remove-bg', 'enqueued' ) ) {
            wp_deregister_script( 'cpbpwc-remove-bg' );
        }
        wp_enqueue_script(
            'cpbpwc-remove-bg',
            cpbpwc_resolve_asset_url( $relative ),
            array('jquery', $builder_handle),
            self::asset_version( $relative ),
            true
        );
        if ( class_exists( Toolkit_Loader::class ) ) {
            Toolkit_Loader::note_script_handle( 'cpbpwc-remove-bg' );
        }
    }

    /**
     * Resolve a cache-busting version from file modification time.
     *
     * @param string $relative_path Path relative to plugin root.
     * @return string
     */
    private static function asset_version( $relative_path ) {
        if ( function_exists( 'cpbpwc_asset_version_for_path' ) ) {
            return cpbpwc_asset_version_for_path( $relative_path );
        }
        $absolute_path = plugin_dir_path( CPBPWC_PLUGIN_FILE ) . ltrim( $relative_path, '/' );
        if ( file_exists( $absolute_path ) ) {
            return (string) filemtime( $absolute_path );
        }
        return CPBPWC_VERSION;
    }

    /**
     * Enqueue shared storefront builder styles.
     *
     * Order: skeleton → canvas core → shared toolbar → skin → multiview.
     *
     * @param string $skin_handle       Registered style handle for mode-specific CSS.
     * @param string $skin_relative_path Relative path to mode-specific CSS file.
     * @return void
     */
    private static function enqueue_builder_styles( $skin_handle, $skin_relative_path ) {
        wp_enqueue_style(
            'cpbpwc-builder-skeleton',
            CPBPWC_PLUGIN_URL . '/assets/css/cpb-builder-skeleton.css',
            array(),
            self::asset_version( 'assets/css/cpb-builder-skeleton.css' )
        );
        wp_enqueue_style(
            'cpbpwc-builder',
            CPBPWC_PLUGIN_URL . '/assets/css/builder.min.css',
            array('cpbpwc-builder-skeleton'),
            self::asset_version( 'assets/css/builder.min.css' )
        );
        wp_enqueue_style(
            'cpbpwc-builder-shared',
            CPBPWC_PLUGIN_URL . '/assets/css/builder-shared.css',
            array('cpbpwc-builder'),
            self::asset_version( 'assets/css/builder-shared.css' )
        );
        wp_enqueue_style(
            $skin_handle,
            CPBPWC_PLUGIN_URL . '/' . ltrim( $skin_relative_path, '/' ),
            array('cpbpwc-builder-shared', 'dashicons'),
            self::asset_version( $skin_relative_path )
        );
        wp_enqueue_style(
            'cpbpwc-multi-view',
            CPBPWC_PLUGIN_URL . '/assets/css/cpb-multi-view.css',
            array($skin_handle),
            self::asset_version( 'assets/css/cpb-multi-view.css' )
        );
    }

}
