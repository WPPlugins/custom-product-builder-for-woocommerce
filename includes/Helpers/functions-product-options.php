<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_get_variation_pricing' ) ) :
	function cpbpwc_get_variation_pricing( $image_type, $product_id = '' ) {

		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$pricing = get_post_meta( $product_id, "cpbpwc_product_{$image_type}_variation_pricing", true );

		return $pricing;
	}
endif;

/**
 * Get button labels for frontend (per-product with global fallback)
 *
 * @param int $product_id Product ID.
 * @return array
 * @since 2.0.0
 */
if ( ! function_exists( 'cpbpwc_sanitize_storefront_button_label' ) ) :
	/**
	 * Reject visibility-mode strings accidentally stored as button labels.
	 *
	 * @param mixed $value Raw label.
	 * @return string Empty when invalid.
	 */
	function cpbpwc_sanitize_storefront_button_label( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $value ) {
			return '';
		}
		if ( in_array( strtolower( $value ), array( 'global', 'individual', 'disable' ), true ) ) {
			return '';
		}
		return $value;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_product_add_to_cart_button_text' ) ) :
	/**
	 * WooCommerce single-product add to cart button label.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	function cpbpwc_get_product_add_to_cart_button_text( $product_id ) {
		$product_id = absint( $product_id );
		$text       = __( 'Add to cart', 'cpbpwc' );
		if ( function_exists( 'wc_get_product' ) && $product_id > 0 ) {
			$product = wc_get_product( $product_id );
			if ( $product ) {
				$text = $product->single_add_to_cart_text();
			}
		}
		return (string) $text;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_toolkit_button_label_field_map' ) ) :
	/**
	 * Toolkit addon field for each storefront toolbar label key.
	 *
	 * @return array<string, array{addon: string, field: string}>
	 */
	function cpbpwc_get_toolkit_button_label_field_map() {
		return array(
			'merge'              => array(
				'addon' => 'clipart-manager',
				'field' => 'label_merge',
			),
			'draw'               => array(
				'addon' => 'design-library',
				'field' => 'label_draw',
			),
			'add_image'          => array(
				'addon' => 'product-templates',
				'field' => 'label_add_background',
			),
			'preview'            => array(
				'addon' => 'design-library',
				'field' => 'label_preview',
			),
			'download'           => array(
				'addon' => 'order-design-export',
				'field' => 'label_download',
			),
			'reset'              => array(
				'addon' => 'design-library',
				'field' => 'label_reset',
			),
			'add_textbox'        => array(
				'addon' => 'custom-fonts',
				'field' => 'label_add_text',
			),
			'ai_creative'        => array(
				'addon' => 'ai-design-assistant',
				'field' => 'label_ai_creative',
			),
			'ai_design_composer' => array(
				'addon' => 'ai-design-composer',
				'field' => 'label_ai_design_composer',
			),
			'virtual_try_on'     => array(
				'addon' => 'virtual-try-on',
				'field' => 'label_virtual_try_on',
			),
		);
	}
endif;

if ( ! function_exists( 'cpbpwc_get_toolkit_button_label' ) ) :
	/**
	 * Global toolbar label from Toolkit addon settings.
	 *
	 * @param string $label_key merge|draw|add_image|preview|download|reset|add_textbox|...
	 * @return string Empty when unset.
	 */
	function cpbpwc_get_toolkit_button_label( $label_key ) {
		$map = cpbpwc_get_toolkit_button_label_field_map();
		$key = sanitize_key( (string) $label_key );
		if ( ! isset( $map[ $key ] ) ) {
			return '';
		}

		$addon_settings = cpbpwc_get_toolkit_addon_settings( $map[ $key ]['addon'] );
		$field          = $map[ $key ]['field'];
		if ( ! is_array( $addon_settings ) || ! isset( $addon_settings[ $field ] ) ) {
			return '';
		}

		return cpbpwc_sanitize_storefront_button_label( $addon_settings[ $field ] );
	}
endif;

if ( ! function_exists( 'cpbpwc_get_button_labels' ) ) :
	function cpbpwc_get_button_labels( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$settings   = cpbpwc_get_settings( $product_id );

		$product_labels = array();
		if ( is_array( $settings ) && ! empty( $settings['button_labels'] ) && is_array( $settings['button_labels'] ) ) {
			$product_labels = $settings['button_labels'];
		}

		$legacy_global = get_option( 'cpbpwc_button_labels', array() );
		if ( ! is_array( $legacy_global ) ) {
			$legacy_global = array();
		}

		$label_features = array(
			'merge'              => 'add_image',
			'draw'               => 'draw',
			'add_image'          => 'add_background_image',
			'preview'            => 'preview',
			'download'           => 'download_image',
			'reset'              => 'reset',
			'add_textbox'        => 'add_text',
			'ai_creative'        => 'ai_creative',
			'ai_design_composer' => 'ai_design_composer',
			'virtual_try_on'     => 'virtual_try_on',
		);

		$resolved = array();
		foreach ( $label_features as $label_key => $feature_key ) {
			$toolkit_label = cpbpwc_get_toolkit_button_label( $label_key );
			$default_label = cpbpwc_get_default_button_label( $label_key );

			if ( cpbpwc_feature_uses_global_settings( $feature_key, $product_id ) ) {
				if ( '' !== $toolkit_label ) {
					$resolved[ $label_key ] = $toolkit_label;
				} elseif ( isset( $legacy_global[ $label_key ] ) ) {
					$legacy = cpbpwc_sanitize_storefront_button_label( $legacy_global[ $label_key ] );
					$resolved[ $label_key ] = ( '' !== $legacy ) ? $legacy : $default_label;
				} else {
					$resolved[ $label_key ] = $default_label;
				}
				continue;
			}

			$product_label = '';
			if ( isset( $product_labels[ $label_key ] ) && is_scalar( $product_labels[ $label_key ] ) ) {
				$product_label = cpbpwc_sanitize_storefront_button_label( $product_labels[ $label_key ] );
			}

			if ( '' !== $product_label ) {
				$resolved[ $label_key ] = $product_label;
			} elseif ( '' !== $toolkit_label ) {
				$resolved[ $label_key ] = $toolkit_label;
			} elseif ( isset( $legacy_global[ $label_key ] ) ) {
				$legacy = cpbpwc_sanitize_storefront_button_label( $legacy_global[ $label_key ] );
				$resolved[ $label_key ] = ( '' !== $legacy ) ? $legacy : $default_label;
			} else {
				$resolved[ $label_key ] = $default_label;
			}
		}

		return $resolved;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_default_button_label' ) ) :
	/**
	 * Storefront default toolbar label when a feature uses Individual mode and no custom label is set.
	 *
	 * @param string $label_key merge|draw|add_image|preview|download|reset|add_textbox|ai_creative|ai_design_composer|virtual_try_on.
	 * @return string
	 */
	function cpbpwc_get_default_button_label( $label_key ) {
		$defaults = array(
			'merge'              => __( 'Clipart', 'cpbpwc' ),
			'draw'               => __( 'Draw', 'cpbpwc' ),
			'add_image'          => __( 'Templates', 'cpbpwc' ),
			'preview'            => __( 'Preview', 'cpbpwc' ),
			'download'           => __( 'Download', 'cpbpwc' ),
			'reset'              => __( 'Reset', 'cpbpwc' ),
			'add_textbox'        => __( 'Text', 'cpbpwc' ),
			'ai_creative'        => __( 'AI Creative', 'cpbpwc' ),
			'ai_design_composer' => __( 'AI Composer', 'cpbpwc' ),
			'virtual_try_on'     => __( 'Try On', 'cpbpwc' ),
		);

		$key = sanitize_key( (string) $label_key );

		return isset( $defaults[ $key ] ) ? (string) $defaults[ $key ] : '';
	}
endif;

/**
 * Sanitize an array of hex color values.
 *
 * @param mixed $colors Raw color list.
 * @return array
 */
if ( ! function_exists( 'cpbpwc_sanitize_text_colors' ) ) :
	function cpbpwc_sanitize_text_colors( $colors ) {
		if ( ! is_array( $colors ) ) {
			return array();
		}

		$sanitized = array();

		foreach ( $colors as $color ) {
			$color = sanitize_hex_color( (string) $color );
			if ( $color ) {
				$sanitized[] = strtolower( $color );
			}
		}

		return array_values( array_unique( $sanitized ) );
	}
endif;

/**
 * Default text color palette for the builder.
 *
 * @return array
 */
if ( ! function_exists( 'cpbpwc_default_text_colors' ) ) :
	function cpbpwc_default_text_colors() {
		return array( '#000000', '#ffffff' );
	}
endif;

/**
 * Admin-stored user upload price (defaults to 0 when not configured).
 *
 * @param int    $product_id Product ID.
 * @param string $meta_key   Post meta key.
 * @return float
 */
if ( ! function_exists( 'cpbpwc_get_admin_user_upload_price' ) ) :
	function cpbpwc_get_admin_user_upload_price( $product_id, $meta_key ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$raw        = get_post_meta( $product_id, $meta_key, true );

		if ( '' === $raw || false === $raw || null === $raw ) {
			return 0.0;
		}

		return is_numeric( $raw ) ? max( 0, (float) $raw ) : 0.0;
	}
endif;

/**
 * Price charged when a customer uploads their own background/template image.
 *
 * @param int $product_id Product ID.
 * @return int
 */
if ( ! function_exists( 'cpbpwc_is_user_upload_bg_price_enabled' ) ) :
	/**
	 * Whether customer template uploads are priced.
	 *
	 * Global mode uses the Custom Template toolkit setting. Individual mode
	 * uses the product meta value, then the toolkit value when meta is empty.
	 *
	 * @param int|string $product_id Product ID.
	 * @return bool
	 */
	function cpbpwc_is_user_upload_bg_price_enabled( $product_id = '' ) {
		// Free tier: custom upload prices are Pro-only.
		if ( function_exists( 'cpbpwc_pro_settings_locked' ) && cpbpwc_pro_settings_locked() ) {
			return false;
		}
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$toolkit    = cpbpwc_get_toolkit_addon_settings( 'product-templates' );

		if ( cpbpwc_feature_uses_global_settings( 'add_background_image', $product_id ) ) {
			return isset( $toolkit['user_upload_bg_price_enabled'] ) && cpbpwc_flag_is_on( $toolkit['user_upload_bg_price_enabled'] );
		}

		$val = get_post_meta( $product_id, 'cpbpwc_user_upload_bg_price_enabled', true );
		if ( '' !== $val && false !== $val ) {
			return cpbpwc_flag_is_on( $val );
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbpwc_is_user_upload_clipart_price_enabled' ) ) :
	function cpbpwc_is_user_upload_clipart_price_enabled( $product_id = '' ) {
		// Free tier: custom upload prices are Pro-only.
		if ( function_exists( 'cpbpwc_pro_settings_locked' ) && cpbpwc_pro_settings_locked() ) {
			return false;
		}
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		$toolkit = cpbpwc_get_clipart_manager_toolkit_settings();

		if ( cpbpwc_feature_uses_global_settings( 'add_image', $product_id ) ) {
			return isset( $toolkit['user_upload_clipart_price_enabled'] ) && cpbpwc_flag_is_on( $toolkit['user_upload_clipart_price_enabled'] );
		}

		$val = get_post_meta( $product_id, 'cpbpwc_user_upload_clipart_price_enabled', true );
		if ( '' !== $val && false !== $val ) {
			return cpbpwc_flag_is_on( $val );
		}

		return false;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_user_upload_bg_price' ) ) :
	function cpbpwc_get_user_upload_bg_price( $product_id = '' ) {
		if ( ! cpbpwc_is_user_upload_bg_price_enabled( $product_id ) ) {
			return 0;
		}

		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$toolkit    = cpbpwc_get_toolkit_addon_settings( 'product-templates' );

		if ( cpbpwc_feature_uses_global_settings( 'add_background_image', $product_id ) ) {
			return ( isset( $toolkit['user_upload_bg_price'] ) && is_numeric( $toolkit['user_upload_bg_price'] ) )
				? max( 0, (float) $toolkit['user_upload_bg_price'] )
				: 0;
		}

		$raw = get_post_meta( $product_id, 'cpbpwc_user_upload_bg_price', true );
		if ( '' !== $raw && false !== $raw && is_numeric( $raw ) ) {
			return max( 0, (float) $raw );
		}

		return 0;
	}
endif;

/**
 * Price charged when a customer uploads their own clipart/overlay image.
 *
 * @param int $product_id Product ID.
 * @return float
 */
if ( ! function_exists( 'cpbpwc_get_user_upload_clipart_price' ) ) :
	function cpbpwc_get_user_upload_clipart_price( $product_id = '' ) {
		if ( ! cpbpwc_is_user_upload_clipart_price_enabled( $product_id ) ) {
			return 0;
		}

		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		$toolkit = cpbpwc_get_clipart_manager_toolkit_settings();

		if ( cpbpwc_feature_uses_global_settings( 'add_image', $product_id ) ) {
			return ( isset( $toolkit['user_upload_clipart_price'] ) && is_numeric( $toolkit['user_upload_clipart_price'] ) )
				? max( 0, (float) $toolkit['user_upload_clipart_price'] )
				: 0;
		}

		$raw = get_post_meta( $product_id, 'cpbpwc_user_upload_clipart_price', true );
		if ( '' !== $raw && false !== $raw && is_numeric( $raw ) ) {
			return max( 0, (float) $raw );
		}

		return 0;
	}
endif;

/**
 * Whether a builder feature uses toolkit (Global) settings for this product.
 *
 * @param string $feature_key Feature key.
 * @param int    $product_id  Product ID.
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_feature_uses_global_settings' ) ) :
	function cpbpwc_feature_uses_global_settings( $feature_key, $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$settings   = cpbpwc_get_settings( $product_id );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		if ( ! class_exists( \CustomProductBuilderProWC\Builder_Features::class ) ) {
			return true;
		}
		return \CustomProductBuilderProWC\Builder_Features::VISIBILITY_GLOBAL
			=== \CustomProductBuilderProWC\Builder_Features::get_product_visibility_mode( $feature_key, $settings );
	}
endif;

/**
 * Toolkit addon that stores the global settings for a builder feature.
 *
 * @param string $feature_key Feature key.
 * @return string Addon id, or an empty string when the feature has no toolkit settings.
 */
if ( ! function_exists( 'cpbpwc_get_feature_toolkit_addon' ) ) :
	function cpbpwc_get_feature_toolkit_addon( $feature_key ) {
		$map = array(
			'add_image'            => 'clipart-manager',
			'add_text'             => 'custom-fonts',
			'add_background_image' => 'product-templates',
			'download_image'       => 'order-design-export',
			'product_fill_color'   => 'design-library',
			'preview'              => 'design-library',
			'draw'                 => 'design-library',
			'reset'                => 'design-library',
			'design_layers'        => 'design-library',
			'ai_creative'          => 'ai-design-assistant',
			'ai_design_composer'   => 'ai-design-composer',
			'virtual_try_on'       => 'virtual-try-on',
		);

		$feature_key = sanitize_key( (string) $feature_key );
		return isset( $map[ $feature_key ] ) ? $map[ $feature_key ] : '';
	}
endif;

/**
 * Saved toolkit settings for one addon.
 *
 * @param string $addon_id Addon id.
 * @return array<string, mixed>
 */
if ( ! function_exists( 'cpbpwc_get_toolkit_addon_settings' ) ) :
	function cpbpwc_get_toolkit_addon_settings( $addon_id ) {
		$settings = array();
		$addon_id = sanitize_key( (string) $addon_id );

		if ( '' !== $addon_id && class_exists( \CustomProductBuilderProWC\Toolkit_Api::class ) ) {
			$stored = \CustomProductBuilderProWC\Toolkit_Api::get_addon_settings( $addon_id );
			if ( is_array( $stored ) ) {
				$settings = $stored;
			}
		}

		/**
		 * Filters toolkit addon settings used when resolving Global vs Individual values.
		 *
		 * @param array<string, mixed> $settings Addon settings.
		 * @param string               $addon_id Addon id.
		 */
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'cpbpwc_toolkit_addon_settings', $settings, $addon_id );
			if ( is_array( $filtered ) ) {
				$settings = $filtered;
			}
		}

		return $settings;
	}
endif;

/**
 * Resolve one feature setting.
 *
 * Global mode reads the toolkit value. Individual (and legacy product) mode
 * reads the product value when that key was saved, otherwise the toolkit value.
 *
 * @param string     $feature_key Feature key.
 * @param string     $key         Setting key.
 * @param int|string $product_id  Product ID.
 * @param mixed|null $default     Value when neither source has the key.
 * @return mixed
 */
if ( ! function_exists( 'cpbpwc_resolve_feature_setting' ) ) :
	function cpbpwc_resolve_feature_setting( $feature_key, $key, $product_id = '', $default = null ) {
		// Free tier: Pro-only advanced options use their defaults.
		if ( function_exists( 'cpbpwc_pro_settings_locked' ) && cpbpwc_pro_settings_locked() ) {
			return $default;
		}
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$settings   = cpbpwc_get_settings( $product_id );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! cpbpwc_feature_uses_global_settings( $feature_key, $product_id ) ) {
			if ( array_key_exists( $key, $settings ) ) {
				return $settings[ $key ];
			}

			return $default;
		}

		$toolkit = cpbpwc_get_toolkit_addon_settings( cpbpwc_get_feature_toolkit_addon( $feature_key ) );
		if ( array_key_exists( $key, $toolkit ) ) {
			return $toolkit[ $key ];
		}

		return $default;
	}
endif;

/**
 * Merge product and toolkit values for a limit pair.
 *
 * Global mode lets toolkit values replace the product copy. Individual mode
 * keeps explicit product values and fills any missing keys from the toolkit.
 *
 * @param string               $feature_key Feature key.
 * @param int|string           $product_id  Product ID.
 * @param array<int, string>   $keys        Setting keys that belong to the feature.
 * @return array<string, mixed>
 */
if ( ! function_exists( 'cpbpwc_get_scoped_feature_settings' ) ) :
	function cpbpwc_get_scoped_feature_settings( $feature_key, $product_id, $keys ) {
		// Free tier: limits are Pro-only, so none apply.
		if ( function_exists( 'cpbpwc_pro_settings_locked' ) && cpbpwc_pro_settings_locked() ) {
			return array();
		}
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$settings   = cpbpwc_get_settings( $product_id );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$toolkit = cpbpwc_get_toolkit_addon_settings( cpbpwc_get_feature_toolkit_addon( $feature_key ) );
		if ( cpbpwc_feature_uses_global_settings( $feature_key, $product_id ) ) {
			return array_merge( $settings, $toolkit );
		}

		foreach ( $keys as $key ) {
			if ( array_key_exists( $key, $settings ) ) {
				continue;
			}
			if ( false !== strpos( $key, '_enabled' ) ) {
				$settings[ $key ] = 0;
			} elseif ( false !== strpos( $key, 'limit' ) ) {
				$settings[ $key ] = 1;
			}
		}

		return $settings;
	}
endif;

/**
 * Storefront builder settings for simple and advance canvases.
 *
 * @param int $product_id Product ID.
 * @return array<string, int>
 */
if ( ! function_exists( 'cpbpwc_get_storefront_builder_settings' ) ) :
	function cpbpwc_get_storefront_builder_settings( $product_id ) {
		if ( function_exists( 'cpbpwc_migrate_text_uppercase_default' ) ) {
			cpbpwc_migrate_text_uppercase_default();
		}
		$product_id       = absint( $product_id );
		$product_settings = cpbpwc_get_settings( $product_id );
		if ( ! is_array( $product_settings ) ) {
			$product_settings = array();
		}

		return array(
			'add_image'                 => cpbpwc_is_setting_enabled( 'add_image', $product_id ) ? 1 : 0,
			'draw'                      => cpbpwc_is_setting_enabled( 'draw', $product_id ) ? 1 : 0,
			'add_background_image'      => cpbpwc_is_setting_enabled( 'add_background_image', $product_id ) ? 1 : 0,
			'remove_background'         => cpbpwc_is_remove_background_enabled( $product_id ) ? 1 : 0,
			'remove_background_clipart' => cpbpwc_is_remove_background_clipart_enabled( $product_id ) ? 1 : 0,
			'download_image'            => cpbpwc_is_setting_enabled( 'download_image', $product_id ) ? 1 : 0,
			'reset'                     => cpbpwc_is_setting_enabled( 'reset', $product_id ) ? 1 : 0,
			'add_text'                  => cpbpwc_is_setting_enabled( 'add_text', $product_id ) ? 1 : 0,
			'preview'                   => cpbpwc_is_setting_enabled( 'preview', $product_id ) ? 1 : 0,
			'text_shadow'               => cpbpwc_is_text_shadow_enabled( $product_id ) ? 1 : 0,
			'text_uppercase'            => cpbpwc_flag_is_on( cpbpwc_resolve_custom_text_setting( 'text_uppercase', $product_id, '0' ) ) ? 1 : 0,
			'ai_creative'               => cpbpwc_is_setting_enabled( 'ai_creative', $product_id ) ? 1 : 0,
			'ai_design_composer'        => cpbpwc_is_setting_enabled( 'ai_design_composer', $product_id ) ? 1 : 0,
			'virtual_try_on'            => cpbpwc_is_setting_enabled( 'virtual_try_on', $product_id ) ? 1 : 0,
			'ai_enabled'                => get_option( 'cpbpwc_ai_enabled', 'no' ) === 'yes' ? 1 : 0,
			'ai_composer_enabled'       => function_exists( 'cpbpwc_is_ai_composer_globally_enabled' ) && cpbpwc_is_ai_composer_globally_enabled() ? 1 : 0,
			'try_on_enabled'            => function_exists( 'cpbpwc_is_virtual_try_on_globally_enabled' ) && cpbpwc_is_virtual_try_on_globally_enabled() ? 1 : 0,
			'try_on_ai_enabled'         => function_exists( 'cpbpwc_is_virtual_try_on_ai_enabled' ) && cpbpwc_is_virtual_try_on_ai_enabled() ? 1 : 0,
			'try_on_ai_limit'           => function_exists( 'cpbpwc_get_virtual_try_on_ai_limit' ) ? cpbpwc_get_virtual_try_on_ai_limit( $product_id ) : 0,
			'ai_has_api_key'            => '' !== trim( (string) get_option( 'cpbpwc_openai_api_key', '' ) ) ? 1 : 0,
			'product_fill_color'        => cpbpwc_is_product_fill_color_enabled( $product_id ) ? 1 : 0,
			'design_layers'             => cpbpwc_is_setting_enabled( 'design_layers', $product_id ) ? 1 : 0,
			'clipart_image_limit'       => cpbpwc_get_clipart_image_limit( $product_id ),
			'text_character_limit'      => cpbpwc_get_text_character_limit( $product_id ),
			'ai_generation_limit'       => cpbpwc_get_ai_generation_limit( $product_id ),
		);
	}
endif;

/**
 * Text tool runtime config shared by both builder skins.
 *
 * @param int      $product_id Product ID.
 * @param string[] $fonts      Font families.
 * @return array<string, mixed>
 */
if ( ! function_exists( 'cpbpwc_get_textbox_runtime_settings' ) ) :
	function cpbpwc_get_textbox_runtime_settings( $product_id, $fonts ) {
		if ( ! is_array( $fonts ) ) {
			$fonts = array();
		}

		return array(
			'font_family'     => $fonts,
			// Uploaded fonts load from the store, not Google Fonts.
			'custom_fonts'    => function_exists( 'cpbpwc_get_custom_font_families' ) ? cpbpwc_get_custom_font_families() : array(),
			'font_size'       => 50,
			'shadow'          => cpbpwc_is_text_shadow_enabled( $product_id ) ? '1' : '0',
			'uppercase'       => cpbpwc_flag_is_on( cpbpwc_resolve_custom_text_setting( 'text_uppercase', $product_id, '0' ) ) ? '1' : '0',
			'text_all_colors' => cpbpwc_is_text_all_colors_enabled( $product_id ) ? '1' : '0',
			'text_colors'     => cpbpwc_get_text_colors( $product_id ),
		);
	}
endif;

/**
 * Toolkit Clipart & Elements addon settings.
 *
 * @return array<string, mixed>
 */
if ( ! function_exists( 'cpbpwc_get_clipart_manager_toolkit_settings' ) ) :
	function cpbpwc_get_clipart_manager_toolkit_settings() {
		return cpbpwc_get_toolkit_addon_settings( 'clipart-manager' );
	}
endif;

/**
 * Resolve a Clipart & Elements setting (Global toolkit vs Individual product).
 *
 * @param string     $key        Setting key.
 * @param int        $product_id Product ID.
 * @param mixed|null $default    Default when unset.
 * @return mixed
 */
if ( ! function_exists( 'cpbpwc_resolve_clipart_setting' ) ) :
	function cpbpwc_resolve_clipart_setting( $key, $product_id = '', $default = null ) {
		return cpbpwc_resolve_feature_setting( 'add_image', $key, $product_id, $default );
	}
endif;

/**
 * Effective customer clipart upload limit for the storefront (0 = unlimited).
 *
 * @param int $product_id Product ID.
 * @return int
 */
if ( ! function_exists( 'cpbpwc_get_clipart_image_limit' ) ) :
	function cpbpwc_get_clipart_image_limit( $product_id = '' ) {
		$settings = cpbpwc_get_scoped_feature_settings(
			'add_image',
			$product_id,
			array( 'clipart_image_limit', 'clipart_image_limit_enabled' )
		);

		return cpbpwc_get_effective_limit( 'clipart_image_limit', 'clipart_image_limit_enabled', $settings );
	}
endif;

/**
 * Whether one-click background removal is enabled for customer clipart uploads.
 *
 * @param int $product_id Product ID.
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_is_remove_background_clipart_enabled' ) ) :
	function cpbpwc_is_remove_background_clipart_enabled( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( ! cpbpwc_is_setting_enabled( 'add_image', $product_id ) ) {
			return false;
		}

		$value = cpbpwc_resolve_clipart_setting( 'remove_background_clipart', $product_id, '0' );
		return cpbpwc_flag_is_on( $value );
	}
endif;

/**
 * Toolkit Custom Text / Fonts settings.
 *
 * @return array<string, mixed>
 */
if ( ! function_exists( 'cpbpwc_get_custom_fonts_toolkit_settings' ) ) :
	function cpbpwc_get_custom_fonts_toolkit_settings() {
		return cpbpwc_get_toolkit_addon_settings( 'custom-fonts' );
	}
endif;

/**
 * Resolve a Custom Text setting (Global toolkit vs Individual product meta).
 *
 * @param string     $key        Setting key.
 * @param int        $product_id Product ID.
 * @param mixed|null $default    Default when unset.
 * @return mixed
 */
if ( ! function_exists( 'cpbpwc_migrate_text_uppercase_default' ) ) :
	/**
	 * Turn off the old saved uppercase default once.
	 *
	 * @return void
	 */
	function cpbpwc_migrate_text_uppercase_default() {
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'update_option' ) ) {
			return;
		}
		if ( get_option( 'cpbpwc_text_uppercase_default_v241' ) ) {
			return;
		}
		update_option( 'cpbpwc_text_uppercase_default_v241', '1', false );

		if ( class_exists( '\CustomProductBuilderProWC\Toolkit_Api' ) ) {
			$stored = get_option( \CustomProductBuilderProWC\Toolkit_Api::OPTION_KEY, array() );
			if ( is_array( $stored ) ) {
				if ( ! isset( $stored['settings'] ) || ! is_array( $stored['settings'] ) ) {
					$stored['settings'] = array();
				}
				if ( ! isset( $stored['settings']['custom-fonts'] ) || ! is_array( $stored['settings']['custom-fonts'] ) ) {
					$stored['settings']['custom-fonts'] = array();
				}
				$stored['settings']['custom-fonts']['text_uppercase'] = '0';
				update_option( \CustomProductBuilderProWC\Toolkit_Api::OPTION_KEY, $stored, false );
			}
		}

		$product_ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => 'enable_cpbpwc',
			)
		);
		foreach ( $product_ids as $product_id ) {
			$settings = get_post_meta( $product_id, 'enable_cpbpwc', true );
			if ( ! is_array( $settings ) || ! isset( $settings['text_uppercase'] ) ) {
				continue;
			}
			if ( function_exists( 'cpbpwc_flag_is_on' ) && cpbpwc_flag_is_on( $settings['text_uppercase'] ) ) {
				$settings['text_uppercase'] = '0';
				update_post_meta( $product_id, 'enable_cpbpwc', $settings );
			}
		}
	}
endif;

if ( ! function_exists( 'cpbpwc_resolve_custom_text_setting' ) ) :
	function cpbpwc_resolve_custom_text_setting( $key, $product_id = '', $default = null ) {
		return cpbpwc_resolve_feature_setting( 'add_text', $key, $product_id, $default );
	}
endif;

/**
 * Whether customers can use the full color picker (any color).
 *
 * @param int $product_id Product ID.
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_is_text_all_colors_enabled' ) ) :
	function cpbpwc_is_text_all_colors_enabled( $product_id = '' ) {
		$value = cpbpwc_resolve_custom_text_setting( 'text_all_colors', $product_id, '1' );
		if ( null === $value || '' === $value ) {
			return true;
		}
		return cpbpwc_flag_is_on( $value );
	}
endif;

/**
 * Whether text shadow is enabled for a product.
 *
 * @param int $product_id Product ID.
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_is_text_shadow_enabled' ) ) :
	function cpbpwc_is_text_shadow_enabled( $product_id = '' ) {
		$value = cpbpwc_resolve_custom_text_setting( 'text_shadow', $product_id, '1' );
		return cpbpwc_flag_is_on( $value );
	}
endif;

/**
 * Effective text character limit (0 = unlimited).
 *
 * @param int $product_id Product ID.
 * @return int
 */
if ( ! function_exists( 'cpbpwc_get_text_character_limit' ) ) :
	function cpbpwc_get_text_character_limit( $product_id = '' ) {
		$settings = cpbpwc_get_scoped_feature_settings(
			'add_text',
			$product_id,
			array( 'text_character_limit', 'text_character_limit_enabled' )
		);
		return cpbpwc_get_effective_limit( 'text_character_limit', 'text_character_limit_enabled', $settings );
	}
endif;

/**
 * Get admin-selected text colors for a product (empty when "all colors" is enabled).
 *
 * @param int $product_id Product ID.
 * @return array
 */
if ( ! function_exists( 'cpbpwc_get_text_colors' ) ) :
	function cpbpwc_get_text_colors( $product_id = '' ) {
		if ( cpbpwc_is_text_all_colors_enabled( $product_id ) ) {
			return array();
		}

		$colors = cpbpwc_resolve_custom_text_setting( 'text_colors', $product_id, array() );

		if ( is_array( $colors ) && ! empty( $colors ) ) {
			$colors = cpbpwc_sanitize_text_colors( $colors );
		} else {
			$colors = array();
		}

		if ( empty( $colors ) ) {
			$colors = cpbpwc_default_text_colors();
		}

		return $colors;
	}
endif;

/**
 * Default product background fill colors.
 *
 * @return array
 */
if ( ! function_exists( 'cpbpwc_default_product_fill_colors' ) ) :
	function cpbpwc_default_product_fill_colors() {
		return array( '#f5d0a9', '#e8b86d', '#c4a484', '#ffffff', '#ffb6c1', '#98d8c8', '#8b4513' );
	}
endif;

/**
 * Whether product background fill color is enabled.
 *
 * @param int $product_id Product ID.
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_is_remove_background_enabled' ) ) :
	/**
	 * Whether customers can remove the background from an uploaded template.
	 *
	 * @param int|string $product_id Product ID.
	 * @return bool
	 */
	function cpbpwc_is_remove_background_enabled( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( ! cpbpwc_is_setting_enabled( 'add_background_image', $product_id ) ) {
			return false;
		}

		return cpbpwc_flag_is_on( cpbpwc_resolve_feature_setting( 'add_background_image', 'remove_background', $product_id, '0' ) );
	}
endif;

if ( ! function_exists( 'cpbpwc_get_ai_generation_limit' ) ) :
	/**
	 * Effective AI Creative generation limit (0 = unlimited).
	 *
	 * Global mode uses the AI Design Assistant toolkit limit. Individual mode
	 * uses the product limit when it was saved.
	 *
	 * @param int|string $product_id Product ID.
	 * @return int
	 */
	function cpbpwc_get_ai_generation_limit( $product_id = '' ) {
		$settings = cpbpwc_get_scoped_feature_settings(
			'ai_creative',
			$product_id,
			array( 'ai_generation_limit', 'ai_generation_limit_enabled' )
		);

		return cpbpwc_get_effective_limit( 'ai_generation_limit', 'ai_generation_limit_enabled', $settings );
	}
endif;

if ( ! function_exists( 'cpbpwc_is_product_fill_color_enabled' ) ) :
	function cpbpwc_is_product_fill_color_enabled( $product_id = '' ) {
		if ( function_exists( 'cpbpwc_is_setting_enabled' ) ) {
			return cpbpwc_is_setting_enabled( 'product_fill_color', $product_id );
		}

		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$settings   = cpbpwc_get_settings( $product_id );

		if ( ! is_array( $settings ) || ! isset( $settings['product_fill_color'] ) ) {
			return false;
		}

		return cpbpwc_flag_is_on( $settings['product_fill_color'] );
	}
endif;

/**
 * Whether customers can pick any fill color.
 *
 * Global mode uses the design-library toolkit palette mode.
 *
 * @param int $product_id Product ID.
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_is_product_fill_all_colors_enabled' ) ) :
	function cpbpwc_is_product_fill_all_colors_enabled( $product_id = '' ) {
		$value = cpbpwc_resolve_feature_setting( 'product_fill_color', 'product_fill_all_colors', $product_id, '1' );
		if ( null === $value || '' === $value ) {
			return true;
		}

		return cpbpwc_flag_is_on( $value );
	}
endif;

/**
 * Get the fill palette (empty when "all colors" is enabled).
 *
 * @param int $product_id Product ID.
 * @return array
 */
if ( ! function_exists( 'cpbpwc_get_product_fill_colors' ) ) :
	function cpbpwc_get_product_fill_colors( $product_id = '' ) {
		if ( cpbpwc_is_product_fill_all_colors_enabled( $product_id ) ) {
			return array();
		}

		$colors = cpbpwc_resolve_feature_setting( 'product_fill_color', 'product_fill_colors', $product_id, array() );
		if ( is_array( $colors ) && ! empty( $colors ) ) {
			$colors = cpbpwc_sanitize_text_colors( $colors );
		} else {
			$colors = array();
		}

		if ( empty( $colors ) ) {
			$colors = cpbpwc_default_product_fill_colors();
		}

		return $colors;
	}
endif;

/**
 * Default fill color for a product.
 *
 * @param int $product_id Product ID.
 * @return string
 */
if ( ! function_exists( 'cpbpwc_get_product_fill_default' ) ) :
	function cpbpwc_get_product_fill_default( $product_id = '' ) {
		$fallback  = '#f5d0a9';
		$raw       = cpbpwc_resolve_feature_setting( 'product_fill_color', 'product_fill_default', $product_id, '' );
		$sanitized = sanitize_hex_color( (string) $raw );
		if ( $sanitized ) {
			return strtolower( $sanitized );
		}

		$colors = cpbpwc_get_product_fill_colors( $product_id );
		if ( ! empty( $colors[0] ) ) {
			return $colors[0];
		}

		$defaults = cpbpwc_default_product_fill_colors();
		return ! empty( $defaults[0] ) ? $defaults[0] : $fallback;
	}
endif;

/**
 * Localized product fill config for the builder frontend.
 *
 * @param int $product_id Product ID.
 * @return array<string, mixed>
 */
if ( ! function_exists( 'cpbpwc_get_product_fill_config' ) ) :
	function cpbpwc_get_product_fill_config( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;
		$enabled    = cpbpwc_is_product_fill_color_enabled( $product_id );

		return array(
			'enabled'    => $enabled ? 1 : 0,
			'all_colors' => cpbpwc_is_product_fill_all_colors_enabled( $product_id ) ? '1' : '0',
			'colors'     => $enabled ? cpbpwc_get_product_fill_colors( $product_id ) : array(),
			'default'    => $enabled ? cpbpwc_get_product_fill_default( $product_id ) : '',
		);
	}
endif;

/**
 * Whether print-ready export is enabled for a product.
 *
 * @param int $product_id Product ID.
 * @return bool
 */
