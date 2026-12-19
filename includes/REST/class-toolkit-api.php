<?php
/**
 * REST API for Product Builder Toolkit Addons & Feature Settings.
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Toolkit_Api
 */
final class Toolkit_Api {

	const OPTION_KEY = 'cpbpwc_toolkit_settings';

	/**
	 * Persist default toolkit settings on first plugin activation (once).
	 *
	 * @return void
	 */
	public static function seed_initial_settings_if_missing() {
		if ( null !== get_option( self::OPTION_KEY, null ) ) {
			return;
		}

		$defaults = self::get_defaults();
		update_option(
			self::OPTION_KEY,
			array(
				'addons'          => $defaults['addons'],
				'builder_modules' => $defaults['builder_modules'],
				'settings'        => $defaults['settings'],
			),
			false
		);
	}

	/**
	 * Bootstrap hooks.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes() {
		register_rest_route(
			'cpbpwc/v1',
			'/toolkit',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_toolkit_data' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_toolkit_data' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
	}

	/**
	 * Permission check.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Default toolkit addons states and configurations.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		$saved_fonts = function_exists( 'cpbpwc_get_textbox_fonts' ) ? cpbpwc_get_textbox_fonts() : get_option( 'cpbpwc_textbox_font_family', array( 'Roboto', 'Open Sans', 'Poppins' ) );
		if ( ! is_array( $saved_fonts ) || empty( $saved_fonts ) ) {
			$saved_fonts = array( 'Roboto', 'Open Sans', 'Poppins' );
		}

		$ai_enabled = get_option( 'cpbpwc_ai_enabled', 'no' ) === 'yes' ? 'yes' : 'no';
		$ai_prefix  = (string) get_option( 'cpbpwc_ai_prompt_prefix', 'Premium product design: ' );

		return array(
			'builder_modules' => Builder_Features::get_default_module_states(),
			'addons' => array(
				'product-templates'         => '1',
				'bulk-product-setup'        => '0',
				'design-library'            => '1',
				'clipart-manager'           => '1',
				'custom-fonts'              => '1',
				'export-import'             => '0',
				'order-design-export'       => '1',
				'webhook'                   => '0',
				'ai-design-assistant'       => 'yes' === $ai_enabled ? '1' : '0',
				'ai-design-composer'        => '0',
				'virtual-try-on'            => '0',
				'product-builder-analytics' => '1',
			),
			'settings' => array(
				'custom-fonts' => array(
					'textbox_font_family'          => $saved_fonts,
					'label_add_text'               => '',
					'text_character_limit_enabled' => '0',
					'text_character_limit'         => 50,
					'text_shadow'                  => '1',
					'text_uppercase'               => '0',
					'text_all_colors'              => '1',
					'text_colors'                  => array( '#000000', '#ffffff', '#e11d48', '#2563eb', '#16a34a', '#ca8a04' ),
				),
				'ai-design-assistant' => array(
					'ai_enabled'                  => $ai_enabled,
					'ai_prompt_prefix'            => $ai_prefix,
					'has_openai_api_key'          => function_exists( 'cpbpwc_is_ai_api_configured' ) && cpbpwc_is_ai_api_configured(),
					'openai_api_key_masked'       => self::get_masked_api_key(),
					'label_ai_creative'           => '',
					'ai_generation_limit_enabled' => '0',
					'ai_generation_limit'         => 5,
				),
				'ai-design-composer' => array(
					'composer_enabled'                  => get_option( 'cpbpwc_ai_composer_enabled', 'no' ),
					'label_ai_design_composer'          => '',
					'suggestion_count'                  => 3,
					'composer_generation_limit_enabled' => '0',
					'composer_generation_limit'         => 10,
				),
				'virtual-try-on' => array(
					'try_on_enabled'             => get_option( 'cpbpwc_virtual_try_on_enabled', 'no' ),
					'label_virtual_try_on'       => '',
					'allow_camera'               => '1',
					'default_scale'              => 58,
					'default_offset_y'           => 34,
					'ai_try_on_enabled'          => 'yes',
					'try_on_ai_limit_enabled'    => '0',
					'try_on_ai_generation_limit' => 5,
				),
				'clipart-manager' => array(
					'label_merge'                       => '',
					'user_upload_clipart_price_enabled' => '0',
					'user_upload_clipart_price'         => '0',
					'clipart_image_limit_enabled'       => '0',
					'clipart_image_limit'               => 10,
					'remove_background_clipart'         => '0',
				),
				'order-design-export' => array(
					'label_download'       => '',
					'print_export'         => '0',
					'print_unit'           => 'mm',
					'print_width'          => 50,
					'print_height'         => 50,
					'print_dpi'            => 300,
					'print_pdf'            => '0',
					'print_without_mockup' => '0',
					'print_transparent'    => '0',
				),
				'product-templates' => array(
					'label_add_background'         => '',
					'user_upload_bg_price_enabled' => '0',
					'user_upload_bg_price'         => '0',
					'remove_background'            => '0',
				),
				'design-library' => array(
					'label_preview'           => '',
					'label_draw'              => '',
					'label_reset'             => '',
					'product_fill_color'      => '0',
					'product_fill_all_colors' => '1',
					'product_fill_colors'     => array( '#ffffff', '#000000', '#f87171', '#60a5fa', '#34d399' ),
					'product_fill_default'    => '#ffffff',
				),
				'webhook' => array(
					'webhook_url'    => '',
					'webhook_events' => array( 'order_created' ),
					'secret'         => '',
				),
				'bulk-product-setup' => array(
					'default_builder_type' => 'simple',
				),
				'export-import' => array(),
				'product-builder-analytics' => array(
					'track_views'  => '1',
					'track_clicks' => '1',
				),
			),
		);
	}

	/**
	 * Get masked API key for display.
	 *
	 * @return string
	 */
	private static function get_masked_api_key() {
		$key = trim( (string) get_option( 'cpbpwc_openai_api_key', '' ) );
		if ( '' === $key ) {
			return '';
		}
		if ( strlen( $key ) <= 8 ) {
			return '••••••••';
		}
		return substr( $key, 0, 3 ) . '••••••••' . substr( $key, -4 );
	}

	/**
	 * Apply onboarding wizard feature toggles to global Toolkit builder modules.
	 *
	 * Keeps Toolkit cards in sync with what the merchant chose in the setup wizard.
	 *
	 * @param array<string, mixed> $features Map of feature_key => bool|int|string.
	 * @return void
	 */
	public static function sync_builder_modules_from_wizard_features( array $features ) {
		if ( ! class_exists( __NAMESPACE__ . '\\Builder_Features' ) ) {
			require_once dirname( CPBPWC_PLUGIN_FILE ) . '/includes/Core/class-builder-features.php';
		}

		self::seed_initial_settings_if_missing();

		$data            = self::get_all_data();
		$builder_modules = isset( $data['builder_modules'] ) && is_array( $data['builder_modules'] )
			? $data['builder_modules']
			: Builder_Features::get_default_module_states();
		$addons          = isset( $data['addons'] ) && is_array( $data['addons'] ) ? $data['addons'] : array();
		$settings        = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();

		foreach ( Builder_Features::get_definitions() as $key => $def ) {
			if ( ! array_key_exists( $key, $features ) ) {
				continue;
			}

			$is_on = ! empty( $features[ $key ] );
			if ( $is_on && function_exists( 'cpbpwc_builder_module_requires_pro' ) && cpbpwc_builder_module_requires_pro( $key ) ) {
				$is_on = false;
			}

			$builder_modules[ $key ] = $is_on ? '1' : '0';
		}

		$ai_on = ! empty( $builder_modules['ai_creative'] ) && '1' === (string) $builder_modules['ai_creative'];
		if ( array_key_exists( 'ai-design-assistant', $addons ) ) {
			$addons['ai-design-assistant'] = $ai_on ? '1' : '0';
			if ( ! ( function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() ) ) {
				update_option( 'cpbpwc_ai_enabled', $ai_on ? 'yes' : 'no' );
			}
		}

		$composer_on = ! empty( $builder_modules['ai_design_composer'] ) && '1' === (string) $builder_modules['ai_design_composer'];
		if ( array_key_exists( 'ai-design-composer', $addons ) ) {
			$addons['ai-design-composer'] = $composer_on ? '1' : '0';
			if ( ! ( function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() ) ) {
				update_option( 'cpbpwc_ai_composer_enabled', $composer_on ? 'yes' : 'no' );
			}
		}

		$try_on = ! empty( $builder_modules['virtual_try_on'] ) && '1' === (string) $builder_modules['virtual_try_on'];
		if ( array_key_exists( 'virtual-try-on', $addons ) ) {
			$addons['virtual-try-on'] = $try_on ? '1' : '0';
			if ( ! ( function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() ) ) {
				update_option( 'cpbpwc_virtual_try_on_enabled', $try_on ? 'yes' : 'no' );
			}
		}

		self::keep_stored_pro_flags( $addons, $builder_modules );

		update_option(
			self::OPTION_KEY,
			array(
				'addons'          => $addons,
				'builder_modules' => $builder_modules,
				'settings'        => $settings,
			),
			false
		);
	}

	/**
	 * Free tier: keep the stored Pro module / Pro add-on flags. Reads come
	 * back forced off on Free, and saving them back overwrote the store's Pro
	 * choices, so an upgrade (or re-upgrade) lost them.
	 *
	 * @param array $addons          Add-on flags about to be saved.
	 * @param array $builder_modules Builder module flags about to be saved.
	 * @return void
	 */
	private static function keep_stored_pro_flags( array &$addons, array &$builder_modules ) {
		if ( ! function_exists( 'cpbpwc_is_free' ) || ! cpbpwc_is_free() ) {
			return;
		}
		$stored         = get_option( self::OPTION_KEY, array() );
		$stored_modules = isset( $stored['builder_modules'] ) && is_array( $stored['builder_modules'] ) ? $stored['builder_modules'] : array();
		$stored_addons  = isset( $stored['addons'] ) && is_array( $stored['addons'] ) ? $stored['addons'] : array();

		$pro_modules = function_exists( 'cpbpwc_get_pro_builder_module_keys' ) ? cpbpwc_get_pro_builder_module_keys() : array();
		foreach ( $pro_modules as $key ) {
			if ( array_key_exists( $key, $stored_modules ) ) {
				$builder_modules[ $key ] = $stored_modules[ $key ];
			}
		}

		$pro_addons = array_merge(
			array( 'ai-design-assistant', 'ai-design-composer', 'virtual-try-on' ),
			function_exists( 'cpbpwc_get_pro_addon_ids' ) ? cpbpwc_get_pro_addon_ids() : array()
		);
		foreach ( $pro_addons as $addon_id ) {
			if ( array_key_exists( $addon_id, $stored_addons ) ) {
				$addons[ $addon_id ] = $stored_addons[ $addon_id ];
			}
		}
	}

	/**
	 * Retrieve all stored toolkit data merged with defaults.
	 *
	 * @return array
	 */
	public static function get_all_data() {
		$defaults = self::get_defaults();
		$stored   = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$addons   = isset( $stored['addons'] ) && is_array( $stored['addons'] )
			? wp_parse_args( $stored['addons'], $defaults['addons'] )
			: $defaults['addons'];

		$builder_modules = isset( $stored['builder_modules'] ) && is_array( $stored['builder_modules'] )
			? wp_parse_args( $stored['builder_modules'], $defaults['builder_modules'] )
			: $defaults['builder_modules'];

		if ( isset( $builder_modules['pro_extensions'] ) ) {
			if ( ! isset( $builder_modules['variations_grid'] ) ) {
				$builder_modules['variations_grid'] = $builder_modules['pro_extensions'];
			}
			unset( $builder_modules['pro_extensions'] );
		}

		self::align_addons_with_enabled_modules( $addons, $builder_modules );

		if ( function_exists( 'cpbpwc_get_pro_builder_module_keys' ) && function_exists( 'cpbpwc_builder_module_requires_pro' ) ) {
			foreach ( cpbpwc_get_pro_builder_module_keys() as $pro_key ) {
				if ( cpbpwc_builder_module_requires_pro( $pro_key ) ) {
					$builder_modules[ $pro_key ] = '0';
				}
			}
		}

		// Pro-only integrations (Webhook, Export Settings) stay off on the free tier.
		if ( function_exists( 'cpbpwc_get_pro_addon_ids' ) && function_exists( 'cpbpwc_addon_requires_pro' ) ) {
			foreach ( cpbpwc_get_pro_addon_ids() as $pro_addon ) {
				if ( cpbpwc_addon_requires_pro( $pro_addon ) && isset( $addons[ $pro_addon ] ) ) {
					$addons[ $pro_addon ] = '0';
				}
			}
		}

		$settings = $defaults['settings'];
		if ( isset( $stored['settings'] ) && is_array( $stored['settings'] ) ) {
			foreach ( $defaults['settings'] as $addon_id => $addon_defaults ) {
				if ( isset( $stored['settings'][ $addon_id ] ) && is_array( $stored['settings'][ $addon_id ] ) ) {
					$settings[ $addon_id ] = wp_parse_args( $stored['settings'][ $addon_id ], $addon_defaults );
				}
			}
		}

		self::migrate_text_uppercase_default( $settings );

		// Keep dynamic values refreshed from options
		$ai_key = trim( (string) get_option( 'cpbpwc_openai_api_key', '' ) );
		$settings['ai-design-assistant']['has_openai_api_key']    = '' !== $ai_key;
		$settings['ai-design-assistant']['openai_api_key_masked'] = self::get_masked_api_key();
		$settings['ai-design-assistant']['ai_enabled']            = get_option( 'cpbpwc_ai_enabled', 'no' );
		$settings['ai-design-assistant']['ai_prompt_prefix']      = get_option( 'cpbpwc_ai_prompt_prefix', 'Premium product design: ' );
		$settings['custom-fonts']['textbox_font_family']          = $defaults['settings']['custom-fonts']['textbox_font_family'];
		unset( $settings['ai-design-assistant']['openai_api_key'] );

		return array(
			'addons'          => $addons,
			'builder_modules' => $builder_modules,
			'settings'        => $settings,
		);
	}

	/**
	 * Check if an addon is enabled.
	 *
	 * @param string $addon_id Addon ID.
	 * @return bool
	 */
	public static function is_enabled( $addon_id ) {
		$data = self::get_all_data();
		return ! empty( $data['addons'][ $addon_id ] ) && ( '1' === (string) $data['addons'][ $addon_id ] || true === $data['addons'][ $addon_id ] );
	}

	/**
	 * Get settings for a specific addon.
	 *
	 * @param string $addon_id Addon ID.
	 * @return array
	 */
	public static function get_addon_settings( $addon_id ) {
		$data = self::get_all_data();
		return isset( $data['settings'][ $addon_id ] ) ? $data['settings'][ $addon_id ] : array();
	}

	/**
	 * GET REST handler.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_toolkit_data() {
		return rest_ensure_response( self::get_all_data() );
	}

	/**
	 * POST REST handler.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_toolkit_data( $request ) {
		try {
			if ( ! class_exists( __NAMESPACE__ . '\\Builder_Features' ) ) {
				require_once dirname( CPBPWC_PLUGIN_FILE ) . '/includes/Core/class-builder-features.php';
			}

			$params = $request->get_json_params();

			if ( ! is_array( $params ) || empty( $params ) ) {
				$params = $request->get_body_params();
			}

			if ( ! is_array( $params ) || empty( $params ) ) {
				$params = $request->get_params();
			}

			if ( function_exists( 'cpbpwc_toolkit_advanced_settings_require_pro' ) && cpbpwc_toolkit_advanced_settings_require_pro() ) {
				$settings_payload = isset( $params['settings'] ) && is_array( $params['settings'] ) ? $params['settings'] : array();
				$has_addon_settings = isset( $params['addon_id'], $params['settings'] ) && is_array( $params['settings'] );
				if ( $has_addon_settings || ! empty( $settings_payload ) ) {
					return new \WP_Error(
						'cpbpwc_pro_required',
						__( 'Advanced toolkit settings are available in Pro. Upgrade to configure fonts, limits, and integrations.', 'cpbpwc' ),
						array( 'status' => 403 )
					);
				}
			}

			$current         = self::get_all_data();
			$addons          = $current['addons'];
			$builder_modules = isset( $current['builder_modules'] ) && is_array( $current['builder_modules'] )
			? $current['builder_modules']
			: Builder_Features::get_default_module_states();
			$settings        = $current['settings'];

			if ( isset( $params['builder_modules'] ) && is_array( $params['builder_modules'] ) ) {
				foreach ( $params['builder_modules'] as $feature_key => $val ) {
					$key = sanitize_key( $feature_key );
					if ( isset( Builder_Features::get_definitions()[ $key ] ) ) {
						$is_on = ( '1' === (string) $val || true === $val );
						if ( $is_on && function_exists( 'cpbpwc_builder_module_requires_pro' ) && cpbpwc_builder_module_requires_pro( $key ) ) {
							$builder_modules[ $key ] = '0';
							continue;
						}
						$builder_modules[ $key ] = $is_on ? '1' : '0';
						if ( $is_on ) {
							self::enable_addon_for_module( $key, $addons );
						}
					}
				}
			}

			// Single builder module toggle: { feature_key: 'add_image', module_status: 'Enabled' }
			if ( isset( $params['feature_key'], $params['module_status'] ) ) {
				$key = sanitize_key( $params['feature_key'] );
				if ( ! isset( Builder_Features::get_definitions()[ $key ] ) ) {
					return new \WP_Error(
						'cpbpwc_unknown_module',
						__( 'Unknown builder module.', 'cpbpwc' ),
						array( 'status' => 400 )
					);
				}
				$is_on = ( 'Enabled' === $params['module_status'] || '1' === (string) $params['module_status'] || true === $params['module_status'] ) ? '1' : '0';
				if ( '1' === $is_on && function_exists( 'cpbpwc_builder_module_requires_pro' ) && cpbpwc_builder_module_requires_pro( $key ) ) {
					return new \WP_Error(
						'cpbpwc_pro_required',
						__( 'This module is a Pro feature. Upgrade to enable it.', 'cpbpwc' ),
						array( 'status' => 403 )
					);
				}
				$builder_modules[ $key ] = $is_on;
				if ( '1' === $is_on ) {
					self::enable_addon_for_module( $key, $addons );
				}
			}

			// Update Addons toggle statuses if provided
			if ( isset( $params['addons'] ) && is_array( $params['addons'] ) ) {
				foreach ( $params['addons'] as $addon_id => $val ) {
					$id = sanitize_key( $addon_id );
					if ( ! self::is_known_addon( $id ) ) {
						continue;
					}
					$addons[ $id ] = ( '1' === (string) $val || true === $val ) ? '1' : '0';
					if ( '1' === $addons[ $id ] && function_exists( 'cpbpwc_addon_requires_pro' ) && cpbpwc_addon_requires_pro( $id ) ) {
						$addons[ $id ] = '0';
					}
					self::sync_modules_for_addon( $id, $addons[ $id ], $builder_modules );
				}
			}

			// Single addon toggle shortcut: e.g. { addon_id: 'custom-fonts', status: 'Enabled' }
			if ( isset( $params['addon_id'], $params['status'] ) ) {
				$id = sanitize_key( $params['addon_id'] );
				if ( ! self::is_known_addon( $id ) ) {
					return new \WP_Error(
						'cpbpwc_unknown_addon',
						__( 'Unknown toolkit addon.', 'cpbpwc' ),
						array( 'status' => 400 )
					);
				}
				$is_on = ( 'Enabled' === $params['status'] || '1' === (string) $params['status'] || true === $params['status'] ) ? '1' : '0';
				if ( '1' === $is_on && function_exists( 'cpbpwc_addon_requires_pro' ) && cpbpwc_addon_requires_pro( $id ) ) {
					return new \WP_Error(
						'cpbpwc_pro_required',
						__( 'This integration is a Pro feature. Upgrade to enable it.', 'cpbpwc' ),
						array( 'status' => 403 )
					);
				}
				if ( '1' === $is_on && 'ai-design-assistant' === $id && function_exists( 'cpbpwc_builder_module_requires_pro' ) && cpbpwc_builder_module_requires_pro( 'ai_creative' ) ) {
					return new \WP_Error(
						'cpbpwc_pro_required',
						__( 'AI Creative is a Pro feature. Upgrade to enable it.', 'cpbpwc' ),
						array( 'status' => 403 )
					);
				}
				if ( '1' === $is_on && 'ai-design-composer' === $id && function_exists( 'cpbpwc_builder_module_requires_pro' ) && cpbpwc_builder_module_requires_pro( 'ai_design_composer' ) ) {
					return new \WP_Error(
						'cpbpwc_pro_required',
						__( 'AI Design Composer is a Pro feature. Upgrade to enable it.', 'cpbpwc' ),
						array( 'status' => 403 )
					);
				}
				if ( '1' === $is_on && 'virtual-try-on' === $id && function_exists( 'cpbpwc_builder_module_requires_pro' ) && cpbpwc_builder_module_requires_pro( 'virtual_try_on' ) ) {
					return new \WP_Error(
						'cpbpwc_pro_required',
						__( 'Virtual Try-On is a Pro feature. Upgrade to enable it.', 'cpbpwc' ),
						array( 'status' => 403 )
					);
				}
				$addons[ $id ] = $is_on;
				self::sync_modules_for_addon( $id, $is_on, $builder_modules );

				// If toggling AI Design Assistant, also sync ai_enabled
				if ( 'ai-design-assistant' === $id ) {
					update_option( 'cpbpwc_ai_enabled', '1' === $is_on ? 'yes' : 'no' );
				}
				if ( 'ai-design-composer' === $id ) {
					update_option( 'cpbpwc_ai_composer_enabled', '1' === $is_on ? 'yes' : 'no' );
				}
				if ( 'virtual-try-on' === $id ) {
					update_option( 'cpbpwc_virtual_try_on_enabled', '1' === $is_on ? 'yes' : 'no' );
				}
			}

			// Update single addon settings or batch settings
			if ( isset( $params['addon_id'], $params['settings'] ) && is_array( $params['settings'] ) ) {
				$id = sanitize_key( $params['addon_id'] );
				if ( ! self::is_known_addon( $id ) ) {
					return new \WP_Error(
						'cpbpwc_unknown_addon',
						__( 'Unknown toolkit addon.', 'cpbpwc' ),
						array( 'status' => 400 )
					);
				}
				$clean_settings  = $this->sanitize_addon_settings( $params['settings'] );
				$settings[ $id ] = wp_parse_args( $clean_settings, isset( $settings[ $id ] ) ? $settings[ $id ] : array() );
				unset( $settings[ $id ]['openai_api_key'] );
				$this->sync_specific_addon_options( $id, $params['settings'] );
			} elseif ( isset( $params['settings'] ) && is_array( $params['settings'] ) ) {
				foreach ( $params['settings'] as $addon_id => $addon_set ) {
					$id = sanitize_key( $addon_id );
					if ( ! self::is_known_addon( $id ) ) {
						continue;
					}
					if ( is_array( $addon_set ) ) {
						$clean_settings  = $this->sanitize_addon_settings( $addon_set );
						$settings[ $id ] = wp_parse_args( $clean_settings, isset( $settings[ $id ] ) ? $settings[ $id ] : array() );
						unset( $settings[ $id ]['openai_api_key'] );
						$this->sync_specific_addon_options( $id, $addon_set );
					}
				}
			}

			if ( function_exists( 'cpbpwc_builder_module_requires_pro' ) ) {
				foreach ( cpbpwc_get_pro_builder_module_keys() as $pro_key ) {
					if ( cpbpwc_builder_module_requires_pro( $pro_key ) ) {
						$builder_modules[ $pro_key ] = '0';
					}
				}
				if ( cpbpwc_builder_module_requires_pro( 'ai_creative' ) && isset( $addons['ai-design-assistant'] ) ) {
					$addons['ai-design-assistant'] = '0';
				}
				if ( cpbpwc_builder_module_requires_pro( 'ai_design_composer' ) && isset( $addons['ai-design-composer'] ) ) {
					$addons['ai-design-composer'] = '0';
				}
				if ( cpbpwc_builder_module_requires_pro( 'virtual_try_on' ) && isset( $addons['virtual-try-on'] ) ) {
					$addons['virtual-try-on'] = '0';
				}
			}

			// Save combined structure
			self::keep_stored_pro_flags( $addons, $builder_modules );
			update_option(
				self::OPTION_KEY,
				array(
					'addons'          => $addons,
					'builder_modules' => $builder_modules,
					'settings'        => $settings,
				)
			);

			return new \WP_REST_Response(
				array(
					'success' => true,
					'message' => __( 'Toolkit settings saved successfully.', 'cpbpwc' ),
					'data'    => self::get_all_data(),
				),
				200
			);
		} catch ( \Throwable $e ) {
			return new \WP_Error(
				'cpbpwc_toolkit_save',
				$e->getMessage() ? $e->getMessage() : __( 'Could not save toolkit settings.', 'cpbpwc' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Sanitize toolkit addon settings before they are stored.
	 *
	 * The OpenAI key is synced to its own option and is never kept in this array.
	 *
	 * @param array<string, mixed> $fields Raw settings.
	 * @return array<string, mixed>
	 */
	private function sanitize_addon_settings( $fields ) {
		$clean = array();

		foreach ( $fields as $key => $value ) {
			$key = sanitize_key( (string) $key );
			if ( '' === $key || 'openai_api_key' === $key ) {
				continue;
			}

			if ( is_array( $value ) ) {
				if ( false !== strpos( $key, 'color' ) && function_exists( 'cpbpwc_sanitize_text_colors' ) ) {
					$clean[ $key ] = cpbpwc_sanitize_text_colors( $value );
				} else {
					$clean[ $key ] = array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', $value ) ) ) );
				}
				continue;
			}

			if ( is_bool( $value ) ) {
				$clean[ $key ] = $value ? '1' : '0';
				continue;
			}

			// Keep "1" / "0" as strings. The toolkit UI compares toggles to the string "1".
			if ( 'webhook_url' === $key ) {
				$url = esc_url_raw( (string) $value );
				$parts = wp_parse_url( $url );
				$host  = is_array( $parts ) && ! empty( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
				$scheme = is_array( $parts ) && ! empty( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
				$dotted = (bool) preg_match( '/\.[a-z0-9-]{2,}$/i', $host );
				$is_ip  = (bool) filter_var( $host, FILTER_VALIDATE_IP );
				if ( '' !== trim( (string) $value ) && ( ! in_array( $scheme, array( 'http', 'https' ), true ) || ( ! $dotted && ! $is_ip && 'localhost' !== $host ) || ! wp_http_validate_url( $url ) ) ) {
					$clean[ $key ] = '';
					continue;
				}
				$clean[ $key ] = $url;
				continue;
			}

			$clean[ $key ] = sanitize_text_field( (string) $value );
		}

		return $clean;
	}

	/**
	 * Whether an addon id is part of the toolkit registry.
	 *
	 * @param string $addon_id Addon id.
	 * @return bool
	 */
	private static function is_known_addon( $addon_id ) {
		$defaults = self::get_defaults();
		return isset( $defaults['addons'][ $addon_id ] );
	}

	/**
	 * Turn on the toolkit addon that stores a builder module's settings.
	 *
	 * @param string               $feature_key Feature key.
	 * @param array<string,string> $addons      Addon flags, passed by reference.
	 * @return void
	 */
	private static function align_addons_with_enabled_modules( &$addons, $builder_modules ) {
		static $running = false;
		if ( $running || get_option( 'cpbpwc_addon_module_sync_v240' ) ) {
			return;
		}
		if ( ! class_exists( Builder_Features::class ) ) {
			return;
		}
		$running = true;
		update_option( 'cpbpwc_addon_module_sync_v240', '1', false );
		foreach ( Builder_Features::get_definitions() as $feature_key => $def ) {
			if ( empty( $builder_modules[ $feature_key ] ) || '1' !== (string) $builder_modules[ $feature_key ] ) {
				continue;
			}
			if ( empty( $def['toolkit_addon'] ) ) {
				continue;
			}
			$addon_id = sanitize_key( (string) $def['toolkit_addon'] );
			if ( '' === $addon_id || ! isset( $addons[ $addon_id ] ) ) {
				continue;
			}
			$addons[ $addon_id ] = '1';
			if ( 'ai-design-composer' === $addon_id ) {
				update_option( 'cpbpwc_ai_composer_enabled', 'yes' );
			}
			if ( 'virtual-try-on' === $addon_id ) {
				update_option( 'cpbpwc_virtual_try_on_enabled', 'yes' );
			}
			if ( 'ai-design-assistant' === $addon_id ) {
				update_option( 'cpbpwc_ai_enabled', 'yes' );
			}
		}
		$stored = get_option( self::OPTION_KEY, array() );
		if ( is_array( $stored ) ) {
			$stored['addons'] = $addons;
			update_option( self::OPTION_KEY, $stored, false );
		}
		$running = false;
	}

	/**
	 * Existing installs saved text_uppercase as on. New default is off, once.
	 *
	 * @param array<string, mixed> $settings Toolkit settings, passed by reference.
	 * @return void
	 */
	private static function migrate_text_uppercase_default( &$settings ) {
		$already = (bool) get_option( 'cpbpwc_text_uppercase_default_v241' );
		if ( function_exists( 'cpbpwc_migrate_text_uppercase_default' ) ) {
			cpbpwc_migrate_text_uppercase_default();
		}
		if ( $already ) {
			return;
		}
		if ( ! isset( $settings['custom-fonts'] ) || ! is_array( $settings['custom-fonts'] ) ) {
			$settings['custom-fonts'] = array();
		}
		$settings['custom-fonts']['text_uppercase'] = '0';
	}

	private static function sync_modules_for_addon( $addon_id, $is_on, &$builder_modules ) {
		if ( '1' === (string) $is_on || ! class_exists( Builder_Features::class ) ) {
			return;
		}
		foreach ( Builder_Features::get_definitions() as $feature_key => $def ) {
			if ( ! isset( $def['toolkit_addon'] ) || (string) $def['toolkit_addon'] !== (string) $addon_id ) {
				continue;
			}
			$builder_modules[ $feature_key ] = '0';
		}
	}

	private static function enable_addon_for_module( $feature_key, &$addons ) {
		$defs = Builder_Features::get_definitions();
		if ( ! isset( $defs[ $feature_key ]['toolkit_addon'] ) ) {
			return;
		}
		$addon_id = sanitize_key( (string) $defs[ $feature_key ]['toolkit_addon'] );
		if ( '' === $addon_id || ! self::is_known_addon( $addon_id ) ) {
			return;
		}
		$addons[ $addon_id ] = '1';
		if ( 'ai-design-composer' === $addon_id ) {
			update_option( 'cpbpwc_ai_composer_enabled', 'yes' );
		}
		if ( 'virtual-try-on' === $addon_id ) {
			update_option( 'cpbpwc_virtual_try_on_enabled', 'yes' );
		}
		if ( 'ai-design-assistant' === $addon_id ) {
			update_option( 'cpbpwc_ai_enabled', 'yes' );
		}
	}

	/**
	 * Sync specific addon fields with standalone WordPress options.
	 *
	 * @param string $addon_id Addon ID.
	 * @param array  $fields   Fields sent in payload.
	 */
	private function sync_specific_addon_options( $addon_id, $fields ) {
		if ( 'custom-fonts' === $addon_id ) {
			if ( isset( $fields['textbox_font_family'] ) && is_array( $fields['textbox_font_family'] ) ) {
				$clean_fonts = array_values( array_filter( array_map( 'sanitize_text_field', $fields['textbox_font_family'] ) ) );
				update_option( 'cpbpwc_textbox_font_family', $clean_fonts );
			}
		}

		if ( 'ai-design-assistant' === $addon_id ) {
			if ( isset( $fields['ai_enabled'] ) ) {
				$val = ( 'yes' === $fields['ai_enabled'] || '1' === (string) $fields['ai_enabled'] || true === $fields['ai_enabled'] ) ? 'yes' : 'no';
				update_option( 'cpbpwc_ai_enabled', $val );
			}
			if ( isset( $fields['ai_prompt_prefix'] ) ) {
				update_option( 'cpbpwc_ai_prompt_prefix', sanitize_text_field( $fields['ai_prompt_prefix'] ) );
			}
			if ( ! empty( $fields['openai_api_key'] ) ) {
				update_option( 'cpbpwc_openai_api_key', sanitize_text_field( trim( $fields['openai_api_key'] ) ) );
			}
		}

		if ( 'ai-design-composer' === $addon_id && isset( $fields['composer_enabled'] ) ) {
			$val = ( 'yes' === $fields['composer_enabled'] || '1' === (string) $fields['composer_enabled'] || true === $fields['composer_enabled'] ) ? 'yes' : 'no';
			update_option( 'cpbpwc_ai_composer_enabled', $val );
		}

		if ( 'virtual-try-on' === $addon_id && isset( $fields['try_on_enabled'] ) ) {
			$val = ( 'yes' === $fields['try_on_enabled'] || '1' === (string) $fields['try_on_enabled'] || true === $fields['try_on_enabled'] ) ? 'yes' : 'no';
			update_option( 'cpbpwc_virtual_try_on_enabled', $val );
		}
	}
}

new Toolkit_Api();
