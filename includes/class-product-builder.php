<?php

namespace CustomProductBuilderWC;

final class ProductBuilder {


	/**
	 * Loads Builder's script
	 */
	public static function load_front_scripts() {
		add_action('wp_enqueue_scripts', array( __CLASS__, 'wp_enqueue_scripts' ));
	}

	/**
	 * Enqueue Scripts
	 */
	public static function wp_enqueue_scripts() {
		$custom_css = '
        .moreOption {
            background-image: url(' . CPBWC_PLUGIN_URL . '/assets/images/gear.svg)!important;
        }
        .delete-box-amm {
            background-image: url(' . CPBWC_PLUGIN_URL . '/assets/images/x.svg)!important;
        }
        ';
		$product_id = get_the_ID();
		$data = cpbwc_get_all_images($product_id);

		$data['data'] = array(
			'token'      =>  wp_create_nonce('cpbwc-security'),
			'ajaxurl'    =>  admin_url('admin-ajax.php'),
			'product_id' =>  $product_id,
			'cart_hash'  =>  cpbwc_get_cart_hash()
		);

		// Backward compatibility
		$font_families = get_option('cpbwc_textbox_font_family');
		if (empty($font_families) ) {
			$font_families = get_option('cpbwc_font_family', array( 'Impact' ));
		}
		
		if (! is_array($font_families) ) {
			$font_families = array( $font_families );
		}
		
		if (empty($font_families) ) {
			$font_families = array( 'Impact' );
		}
		
		$font_size = get_option('cpbwc_textbox_font_size');
		if (empty($font_size) ) {
			$font_size = get_option('cpbwc_font_size', 50);
		}

		$shadow = get_option('cpbwc_textbox_shadow');
		if ($shadow === false ) {
			$shadow = get_option('cpbwc_shadow', '1');
		}

		$uppercase = get_option('cpbwc_textbox_uppercase');
		if ($uppercase === false ) {
			$uppercase = get_option('cpbwc_uppercase', '1');
		}

		$data['textbox_settings'] = array(
			'font_family'   => $font_families,
			'font_size'     => $font_size,
			'shadow'        => $shadow,
			'uppercase'     => $uppercase
		);

		$data['button_visibility'] = array(
			'hide_merge_image'  => '1',
			'hide_draw'         => '1',
			'hide_preview'      => '1',
			'hide_add_template' => '1',
			'hide_add_textbox'  => '1',
			'hide_download'     => '1',
			'hide_reset'        => '1'
		);

		$data['i18n'] = array(
			'empty_design_assets' => __( 'No design assets configured. Please add canvas images or elements in the builder settings.', 'cpbwc' ),
		);

		wp_enqueue_script('cpbwc-jquery-ui-touch', CPBWC_PLUGIN_URL . '/assets/js/jquery-ui-touch-punch.min.js', array( 'jquery-ui-draggable', 'jquery-ui-resizable' ), CPBWC_VERSION, true);
		wp_enqueue_script('cpbwc-builder', CPBWC_PLUGIN_URL . '/assets/js/builder.min.js', array( 'cpbwc-jquery-ui-touch' ), CPBWC_VERSION, true);
		wp_enqueue_script('cpbwc-builder-front', CPBWC_PLUGIN_URL . '/assets/js/front.js', array( 'cpbwc-builder' ), CPBWC_VERSION, true);
		wp_enqueue_style('cpbwc-builder', CPBWC_PLUGIN_URL . '/assets/css/builder.min.css', '', CPBWC_VERSION);
		wp_enqueue_style('cpbwc-front-style', CPBWC_PLUGIN_URL . '/assets/css/front-style.css', array(), CPBWC_VERSION);
		wp_add_inline_style('cpbwc-builder', $custom_css);
		wp_localize_script('cpbwc-builder-front', 'cpbwc', $data);
	}
}
