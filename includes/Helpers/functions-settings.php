<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a stored on/off flag is enabled.
 *
 * Product meta stores these as integers. Toolkit options store them as strings.
 * A strict compare against the string "1" treats a saved integer 1 as off.
 *
 * @param mixed $value Raw flag.
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_flag_is_on' ) ) :
	function cpbpwc_flag_is_on( $value ) {
		return true === $value || 1 === $value || '1' === (string) $value || 'yes' === $value;
	}
endif;

if ( ! function_exists( 'cpbpwc_default_textbox_fonts' ) ) :
	/**
	 * Font families offered before the merchant saves their own list.
	 *
	 * @return string[]
	 */
	function cpbpwc_default_textbox_fonts() {
		return array( 'Roboto', 'Open Sans', 'Poppins' );
	}
endif;

if ( ! function_exists( 'cpbpwc_get_textbox_fonts' ) ) :
	/**
	 * Font families for the text tool, shared by Toolkit, Settings and the storefront.
	 *
	 * @return string[]
	 */
	function cpbpwc_get_textbox_fonts() {
		$fonts = get_option( 'cpbpwc_textbox_font_family', cpbpwc_default_textbox_fonts() );
		if ( ! is_array( $fonts ) ) {
			$fonts = array( $fonts );
		}
		$fonts = array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', $fonts ) ) ) );

		return empty( $fonts ) ? cpbpwc_default_textbox_fonts() : $fonts;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_settings' ) ) :
	/**
	 * Product builder settings stored on the product (or its parent variation).
	 *
	 * @param int|string $product_id Product or variation ID. Empty uses the current post.
	 * @return mixed Settings array, or an empty value when the builder is not configured.
	 */
	function cpbpwc_get_settings( $product_id = '' ) {

		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( 'product_variation' === get_post_type( $product_id ) ) {
			$parent_id = wp_get_post_parent_id( $product_id );
			if ( $parent_id ) {
				$product_id = $parent_id;
			}
		}

		$settings = get_post_meta( $product_id, 'enable_cpbpwc', true );

		return $settings;
	}
endif;

/**
 * Is setting enabled
 *
 * @param String $settings_key setting key.
 * @param int $product_id Product ID.
 *
 * @return bool
 * @since 1.2.0
 * @version 1.0
 */
if ( ! function_exists( 'cpbpwc_is_setting_enabled' ) ) :
	function cpbpwc_is_setting_enabled( $settings_key, $product_id = '' ) {

		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( 'product_variation' === get_post_type( $product_id ) ) {
			$parent_id = wp_get_post_parent_id( $product_id );
			if ( $parent_id ) {
				$product_id = $parent_id;
			}
		}

		$settings_key = sanitize_key( (string) $settings_key );

		// Builder type is product config, not a Toolkit feature module.
		// Routing enable_advance through Builder_Features treated it as Global → always true.
		if ( 'enable_advance' === $settings_key ) {
			$builder_type = get_post_meta( $product_id, '_cpbpwc_builder_type', true );
			if ( function_exists( 'cpbpwc_normalize_builder_type_for_tier' ) ) {
				$builder_type = cpbpwc_normalize_builder_type_for_tier( $builder_type );
			}
			if ( ! empty( $builder_type ) ) {
				return 'advance' === $builder_type;
			}

			$settings = get_post_meta( $product_id, 'enable_cpbpwc', true );
			if ( ! is_array( $settings ) ) {
				return false;
			}

			return isset( $settings['enable_advance'] )
				&& ( '1' === (string) $settings['enable_advance'] || 1 === $settings['enable_advance'] );
		}

		// Check global Toolkit addon toggle if applicable
		$addon_map = array(
			'add_image'            => 'clipart-manager',
			'add_text'             => 'custom-fonts',
			'ai_creative'          => 'ai-design-assistant',
			'ai_design_composer'   => 'ai-design-composer',
			'virtual_try_on'       => 'virtual-try-on',
			'download_image'       => 'order-design-export',
			'add_background_image' => 'product-templates',
			'draw'                 => 'design-library',
			'preview'              => 'design-library',
		);

		if ( class_exists( \CustomProductBuilderProWC\Builder_Features::class ) ) {
			if ( ! \CustomProductBuilderProWC\Builder_Features::is_module_enabled( $settings_key ) ) {
				return false;
			}
		} elseif ( isset( $addon_map[ $settings_key ] ) && class_exists( \CustomProductBuilderProWC\Toolkit_Api::class ) ) {
			if ( ! \CustomProductBuilderProWC\Toolkit_Api::is_enabled( $addon_map[ $settings_key ] ) ) {
				return false;
			}
		}

		$settings = get_post_meta( $product_id, 'enable_cpbpwc', true );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( class_exists( \CustomProductBuilderProWC\Builder_Features::class ) ) {
			return \CustomProductBuilderProWC\Builder_Features::is_feature_active_for_product( $settings_key, $settings );
		}

		// Default to true (Show) if the setting is not set for visibility keys
		if ( ! isset( $settings[ $settings_key ] ) ) {
			return true;
		}

		if ( '1' == $settings[ $settings_key ] ) {
			return true;
		}

		return false;
	}
endif;

/**
 * Whether OpenAI / AI Creative is configured in plugin settings.
 *
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_is_ai_api_configured' ) ) :
	function cpbpwc_is_ai_api_configured() {
		$api_enabled = get_option( 'cpbpwc_ai_enabled', 'no' ) === 'yes';
		$api_key     = trim( (string) get_option( 'cpbpwc_openai_api_key', '' ) );

		return $api_enabled && '' !== $api_key;
	}
endif;

/**
 * Effective numeric limit for a feature (0 = unlimited / disabled).
 *
 * @param string               $limit_key   Settings key for the limit value.
 * @param string               $enabled_key Settings key for the enable toggle.
 * @param array<string, mixed> $settings    Product builder settings.
 * @return int
 */
if ( ! function_exists( 'cpbpwc_get_effective_limit' ) ) :
	function cpbpwc_get_effective_limit( $limit_key, $enabled_key, $settings ) {
		if ( ! is_array( $settings ) ) {
			return 0;
		}

		$limit = isset( $settings[ $limit_key ] ) ? absint( $settings[ $limit_key ] ) : 0;
		if ( $limit < 1 ) {
			return 0;
		}

		if ( isset( $settings[ $enabled_key ] ) ) {
			return cpbpwc_flag_is_on( $settings[ $enabled_key ] ) ? $limit : 0;
		}

		// Back-compat: older saves only stored the limit number.
		return $limit;
	}
endif;

/**
 * Build a stable visitor key for AI generation rate limiting.
 *
 * @param int $product_id Product ID.
 * @return string
 */
if ( ! function_exists( 'cpbpwc_get_ai_generation_visitor_key' ) ) :
	function cpbpwc_get_ai_generation_visitor_key( $product_id = 0 ) {
		unset( $product_id );

		if ( is_user_logged_in() ) {
			return 'u_' . get_current_user_id();
		}

		if ( function_exists( 'WC' ) && WC()->session ) {
			$customer_id = WC()->session->get_customer_id();
			if ( ! empty( $customer_id ) ) {
				return 's_' . sanitize_key( (string) $customer_id );
			}
		}

		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
		return 'ip_' . md5( $ip . wp_salt( 'nonce' ) );
	}
endif;

/**
 * Transient key for AI generation counts.
 *
 * @param int $product_id Product ID.
 * @return string
 */
if ( ! function_exists( 'cpbpwc_get_ai_generation_count_transient_key' ) ) :
	function cpbpwc_get_ai_generation_count_transient_key( $product_id ) {
		$product_id = absint( $product_id );
		$visitor    = cpbpwc_get_ai_generation_visitor_key( $product_id );
		return 'cpbpwc_ai_gen_' . $product_id . '_' . md5( $visitor );
	}
endif;

/**
 * Get current AI generation count for a visitor/product.
 *
 * @param int $product_id Product ID.
 * @return int
 */
if ( ! function_exists( 'cpbpwc_get_ai_generation_count' ) ) :
	function cpbpwc_get_ai_generation_count( $product_id ) {
		$count = get_transient( cpbpwc_get_ai_generation_count_transient_key( $product_id ) );
		return is_numeric( $count ) ? max( 0, absint( $count ) ) : 0;
	}
endif;

/**
 * Increment AI generation count for a visitor/product.
 *
 * @param int $product_id Product ID.
 * @return int New count.
 */
if ( ! function_exists( 'cpbpwc_increment_ai_generation_count' ) ) :
	function cpbpwc_increment_ai_generation_count( $product_id ) {
		$key   = cpbpwc_get_ai_generation_count_transient_key( $product_id );
		$count = cpbpwc_get_ai_generation_count( $product_id ) + 1;
		set_transient( $key, $count, DAY_IN_SECONDS );
		return $count;
	}
endif;
