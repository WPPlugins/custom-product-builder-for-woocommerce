<?php
/**
 * Builder toolbar features registry (Toolkit + per-product visibility).
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Central registry for builder toolbar modules.
 */
final class Builder_Features {

	const VISIBILITY_GLOBAL     = 'global';
	const VISIBILITY_INDIVIDUAL = 'individual';
	const VISIBILITY_DISABLE    = 'disable';

	/**
	 * Feature definitions for Toolkit + product modal.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_definitions() {
		return array(
			'add_image'            => array(
				'title'         => __( 'Clipart & Elements', 'cpbpwc' ),
				'description'   => __( 'Let customers add clipart and graphics to their product design.', 'cpbpwc' ),
				'icon'          => 'dashicons-images-alt2',
				'toolkit_addon' => 'clipart-manager',
				'module_dir'    => 'clipart-elements',
			),
			'draw'                 => array(
				'title'         => __( 'Draw Tool', 'cpbpwc' ),
				'description'   => __( 'Freehand drawing on the builder canvas.', 'cpbpwc' ),
				'icon'          => 'dashicons-art',
				'toolkit_addon' => 'design-library',
				'module_dir'    => 'draw-tool',
			),
			'add_background_image' => array(
				'title'         => __( 'Custom Template', 'cpbpwc' ),
				'description'   => __( 'Custom template uploads and placed background images.', 'cpbpwc' ),
				'icon'          => 'dashicons-format-image',
				'toolkit_addon' => 'product-templates',
				'module_dir'    => 'customer-templates',
			),
			'preview'              => array(
				'title'         => __( 'Design Preview', 'cpbpwc' ),
				'description'   => __( 'Full design preview before add to cart.', 'cpbpwc' ),
				'icon'          => 'dashicons-visibility',
				'toolkit_addon' => 'design-library',
				'module_dir'    => 'design-preview',
			),
			'download_image'       => array(
				'title'         => __( 'Design Download', 'cpbpwc' ),
				'description'   => __( 'Download the finished design image (print-ready options in settings).', 'cpbpwc' ),
				'icon'          => 'dashicons-download',
				'toolkit_addon' => 'order-design-export',
				'module_dir'    => 'design-download',
			),
			'reset'                => array(
				'title'         => __( 'Reset Design', 'cpbpwc' ),
				'description'   => __( 'Clear the canvas and start customization again.', 'cpbpwc' ),
				'icon'          => 'dashicons-image-rotate',
				'toolkit_addon' => 'design-library',
				'module_dir'    => 'reset-design',
			),
			'add_text'             => array(
				'title'         => __( 'Custom Text', 'cpbpwc' ),
				'description'   => __( 'Add and style text layers on the product.', 'cpbpwc' ),
				'icon'          => 'dashicons-editor-textcolor',
				'toolkit_addon' => 'custom-fonts',
				'module_dir'    => 'custom-text',
			),
			'product_fill_color'   => array(
				'title'         => __( 'Canvas Fill Color', 'cpbpwc' ),
				'description'   => __( 'Recolor masked canvas areas; use transparent PNG shape masks.', 'cpbpwc' ),
				'icon'          => 'dashicons-art',
				'toolkit_addon' => 'design-library',
				'module_dir'    => 'canvas-fill-color',
			),
			'design_layers'        => array(
				'title'         => __( 'Design Layers', 'cpbpwc' ),
				'description'   => __( 'Canvas-style layer stack: reorder clipart and text (bring forward / send backward).', 'cpbpwc' ),
				'icon'          => 'dashicons-editor-ul',
				'toolkit_addon' => 'design-library',
				'module_dir'    => 'design-layers',
			),
			'ai_creative'          => array(
				'title'         => __( 'AI Creative', 'cpbpwc' ),
				'description'   => __( 'AI-generated artwork inside the product builder.', 'cpbpwc' ),
				'icon'          => 'cpbpwc-ai',
				'toolkit_addon' => 'ai-design-assistant',
				'module_dir'    => 'ai-creative',
			),
			'ai_design_composer'   => array(
				'title'         => __( 'AI Design Composer', 'cpbpwc' ),
				'description'   => __( 'Generate 2–3 design ideas from the customer prompt using only this product’s clipart, text, and color settings.', 'cpbpwc' ),
				'icon'          => 'cpbpwc-ai',
				'toolkit_addon' => 'ai-design-composer',
				'module_dir'    => 'ai-design-composer',
			),
			'virtual_try_on'       => array(
				'title'         => __( 'Virtual Try-On', 'cpbpwc' ),
				'description'   => __( 'Let customers preview their customized design on an uploaded photo or live camera.', 'cpbpwc' ),
				'icon'          => 'dashicons-video-alt3',
				'toolkit_addon' => 'virtual-try-on',
				'module_dir'    => 'virtual-try-on',
			),
			'batch_designs'        => array(
				'title'         => __( 'Batch Designs', 'cpbpwc' ),
				'description'   => __( 'Let customers save multiple designs per session and add them to cart in batches.', 'cpbpwc' ),
				'icon'          => 'dashicons-images-alt',
				'toolkit_addon' => 'design-library',
				'module_dir'    => 'batch-designs',
				'product_ui'    => false,
			),
			'variations_grid'      => array(
				'title'         => __( 'Variations Grid', 'cpbpwc' ),
				'description'   => __( 'Matrix grid for variable products: enter quantities for many sizes/colors and add them all to cart at once (like WPC Variations Grid).', 'cpbpwc' ),
				'icon'          => 'dashicons-grid-view',
				'toolkit_addon' => 'bulk-product-setup',
				'module_dir'    => 'variations-grid',
			),
		);
	}

	/**
	 * Toolkit folder slug for a feature (plugin /toolkit/addons/{slug}/).
	 *
	 * @param string $feature_key Feature key.
	 * @return string
	 */
	public static function get_module_dir( $feature_key ) {
		$defs = self::get_definitions();
		$key  = sanitize_key( $feature_key );
		return isset( $defs[ $key ]['module_dir'] ) ? (string) $defs[ $key ]['module_dir'] : '';
	}

	/**
	 * Single feature label from the registry.
	 *
	 * @param string $feature_key Feature key.
	 * @param string $field       title|description.
	 * @return string
	 */
	public static function get_feature_label( $feature_key, $field = 'title' ) {
		$defs = self::get_definitions();
		if ( ! isset( $defs[ $feature_key ][ $field ] ) ) {
			return '';
		}
		return (string) $defs[ $feature_key ][ $field ];
	}

	/**
	 * Module keys enabled on first install / before Toolkit is saved.
	 *
	 * @return string[]
	 */
	public static function get_default_enabled_module_keys() {
		return array(
			'add_image',
			'draw',
			'add_background_image',
			'preview',
			'download_image',
			'reset',
			'add_text',
		);
	}

	/**
	 * Default Toolkit module states (enabled = module appears in product modal).
	 *
	 * @return array<string, string>
	 */
	public static function get_default_module_states() {
		$enabled = self::get_default_enabled_module_keys();
		$states  = array();
		foreach ( array_keys( self::get_definitions() ) as $key ) {
			$states[ $key ] = in_array( $key, $enabled, true ) ? '1' : '0';
		}
		return $states;
	}

	/**
	 * Whether a builder module is enabled in Toolkit.
	 *
	 * @param string $feature_key Feature key.
	 * @return bool
	 */
	public static function is_module_enabled( $feature_key ) {
		$feature_key = sanitize_key( $feature_key );
		if ( function_exists( 'cpbpwc_builder_module_requires_pro' ) && cpbpwc_builder_module_requires_pro( $feature_key ) ) {
			return false;
		}
		$defs = self::get_definitions();
		if ( isset( $defs[ $feature_key ]['toolkit_addon'] ) && class_exists( Toolkit_Api::class ) ) {
			$addon_id = (string) $defs[ $feature_key ]['toolkit_addon'];
			if ( '' !== $addon_id && method_exists( Toolkit_Api::class, 'is_enabled' ) && ! Toolkit_Api::is_enabled( $addon_id ) ) {
				return false;
			}
		}
		$data        = Toolkit_Api::get_all_data();
		$modules     = isset( $data['builder_modules'] ) && is_array( $data['builder_modules'] )
			? $data['builder_modules']
			: self::get_default_module_states();

		if ( ! isset( $modules[ $feature_key ] ) ) {
			return true;
		}

		return '1' === (string) $modules[ $feature_key ];
	}

	/**
	 * Modules that should render in the product Configure Builder step.
	 *
	 * @return string[]
	 */
	public static function get_active_module_keys() {
		$active = array();
		foreach ( self::get_definitions() as $key => $def ) {
			if ( isset( $def['product_ui'] ) && false === $def['product_ui'] ) {
				continue;
			}
			if ( self::is_module_enabled( $key ) ) {
				$active[] = $key;
			}
		}
		return $active;
	}

	/**
	 * Sanitize visibility mode.
	 *
	 * @param string $mode Raw mode.
	 * @return string
	 */
	public static function sanitize_visibility_mode( $mode ) {
		$mode = sanitize_key( (string) $mode );
		if ( in_array( $mode, array( self::VISIBILITY_GLOBAL, self::VISIBILITY_INDIVIDUAL, self::VISIBILITY_DISABLE ), true ) ) {
			return $mode;
		}
		return self::VISIBILITY_GLOBAL;
	}

	/**
	 * Product-level visibility mode for a feature.
	 *
	 * @param string               $feature_key Feature key.
	 * @param array<string, mixed> $settings    Product builder settings.
	 * @return string
	 */
	public static function get_product_visibility_mode( $feature_key, $settings ) {
		if ( ! is_array( $settings ) ) {
			return self::VISIBILITY_GLOBAL;
		}

		// When feature_modes has been saved (even partially), honor it.
		// Missing keys default to global — do NOT map enabled flags to "individual"
		// (that back-compat incorrectly reverted Global → Individual after AJAX save).
		if ( array_key_exists( 'feature_modes', $settings ) && is_array( $settings['feature_modes'] ) ) {
			$modes = $settings['feature_modes'];
			if ( isset( $modes[ $feature_key ] ) ) {
				return self::sanitize_visibility_mode( $modes[ $feature_key ] );
			}
			return self::VISIBILITY_GLOBAL;
		}

		// Legacy products with no feature_modes key yet.
		if ( isset( $settings[ $feature_key ] ) ) {
			return ( '1' === (string) $settings[ $feature_key ] || 1 === $settings[ $feature_key ] )
				? self::VISIBILITY_INDIVIDUAL
				: self::VISIBILITY_DISABLE;
		}

		return self::VISIBILITY_GLOBAL;
	}

	/**
	 * Whether the feature is enabled on the storefront for a product.
	 *
	 * @param string               $feature_key Feature key.
	 * @param array<string, mixed> $settings    Product settings.
	 * @return bool
	 */
	public static function is_feature_active_for_product( $feature_key, $settings ) {
		$feature_key = sanitize_key( (string) $feature_key );
		$defs        = self::get_definitions();

		// Non-feature product settings (e.g. enable_advance, text_shadow) must not use
		// Global visibility — missing keys were incorrectly treated as always-on.
		if ( ! isset( $defs[ $feature_key ] ) ) {
			if ( ! is_array( $settings ) || ! array_key_exists( $feature_key, $settings ) ) {
				return true;
			}
			return '1' === (string) $settings[ $feature_key ] || 1 === $settings[ $feature_key ];
		}

		if ( ! self::is_module_enabled( $feature_key ) ) {
			return false;
		}

		$mode = self::get_product_visibility_mode( $feature_key, $settings );

		if ( self::VISIBILITY_DISABLE === $mode ) {
			return false;
		}

		if ( self::VISIBILITY_INDIVIDUAL === $mode ) {
			return isset( $settings[ $feature_key ] )
				&& function_exists( 'cpbpwc_flag_is_on' )
				&& cpbpwc_flag_is_on( $settings[ $feature_key ] );
		}

		// Global: on by default unless explicitly turned off in toolkit module list.
		return true;
	}

	/**
	 * Render visibility dropdown for the product configuration modal.
	 *
	 * @param string               $feature_key Feature key.
	 * @param array<string, mixed> $settings    Product settings.
	 * @return string
	 */
	public static function render_visibility_control( $feature_key, $settings ) {
		$mode = self::get_product_visibility_mode( $feature_key, $settings );
		$name = 'cpbpwc_feature_mode[' . esc_attr( $feature_key ) . ']';

		$html  = '<div class="cpb-feature-visibility" data-feature="' . esc_attr( $feature_key ) . '" data-mode="' . esc_attr( $mode ) . '">';
		$html .= '<select name="' . esc_attr( $name ) . '" class="cpb-feature-visibility-select" data-feature="' . esc_attr( $feature_key ) . '" aria-label="' . esc_attr__( 'Feature visibility', 'cpbpwc' ) . '">';
		$html .= '<option value="' . esc_attr( self::VISIBILITY_GLOBAL ) . '" data-description="' . esc_attr__( 'Use the default Toolkit settings', 'cpbpwc' ) . '" ' . selected( $mode, self::VISIBILITY_GLOBAL, false ) . '>' . esc_html__( 'Global', 'cpbpwc' ) . '</option>';
		$html .= '<option value="' . esc_attr( self::VISIBILITY_INDIVIDUAL ) . '" data-description="' . esc_attr__( 'Set custom options for this product', 'cpbpwc' ) . '" ' . selected( $mode, self::VISIBILITY_INDIVIDUAL, false ) . '>' . esc_html__( 'Individual', 'cpbpwc' ) . '</option>';
		$html .= '<option value="' . esc_attr( self::VISIBILITY_DISABLE ) . '" data-description="' . esc_attr__( 'Hide this feature on this product', 'cpbpwc' ) . '" ' . selected( $mode, self::VISIBILITY_DISABLE, false ) . '>' . esc_html__( 'Disable', 'cpbpwc' ) . '</option>';
		$html .= '</select>';
		$html .= '</div>';

		return $html;
	}
}
