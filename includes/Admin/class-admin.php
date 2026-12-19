<?php
/**
 * Class Admin
 * @package Custom Product Builder Pro For WooCommerce
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Admin
 */
final class Admin {

	/**
	 * Admin class instance.
	 */
	private static $instance;

	/**
	 * Allowed HTML.
	 */
	public $allowed_html;

	/**
	 * Gets Instance
	 */
	public static function get_instance() {

		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Init constructor.
	 */
	public function __construct() {
		$this->add_actions();
		$this->load();
	}

	/**
	 * Add Actions
	 */
	public function add_actions() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_product', array( $this, 'save_product' ), 10, 3 );
		\CustomProductBuilderProWC\Scripts::load_admin_scripts();
	}

	/**
	 * Load requirements
	 */
	public function load() {
		$this->allowed_html = array(
			'div'   => array(
				'class' => array(),
				'style' => array(),
				'id' => array(),
				'data-step' => array(),
			),
			'span'  => array(
				'class' => array(),
				'style' => array(),
				'data-id' => array(),
				'data-name' => array(),
			),
			'a'     => array(
				'class'     => array(),
				'href' => array(),
				'data-name' => array(),
				'data-id'   => array(),
				'title'     => array(),
				'target' => array(),
			),
			'img'   => array(
				'src'    => array(),
				'width'  => array(),
				'height' => array(),
				'class'  => array(),
			),
			'input' => array(
				'class' => array(),
				'type'  => array(),
				'name'  => array(),
				'value' => array(),
				'id' => array(),
				'checked' => array(),
				'placeholder' => array(),
				'step' => array(),
			),
			'ul'    => array(
				'class' => array(),
			),
			'li'    => array(),
			'h2' => array( 'id' => array() ),
			'h3' => array(),
			'p' => array( 'style' => array() ),
			'button' => array(
				'type' => array(),
				'class' => array(),
				'style' => array(),
			),
			'strong' => array(),
			'label' => array(
				'class' => array(),
				'for' => array(),
			),
			'hr' => array(),
		);
	}

	/**
	 * Add Meta Boxes
	 */
	public function add_meta_box() {
		add_meta_box(
			'cpbpwc-main-metabox',
			function_exists( 'cpbpwc_get_plugin_menu_name' ) ? cpbpwc_get_plugin_menu_name() : __( 'Product Builder', 'cpbpwc' ),
			array( $this, 'render_main_metabox' ),
			'product',
			'side',
			'high'
		);
	}

	/**
	 * Render Main Metabox
	 */
	public function render_main_metabox() {
		$product_id = get_the_ID();

		// Backward Compatibility
		$settings = cpbpwc_get_settings( $product_id );
		$is_enabled = !empty( $settings );
		$checked = ( $is_enabled ) ? 'checked' : '';
		if ( ! $is_enabled ) {
			// Builder switched off: pre-fill with the last configuration so switching it back on restores it.
			$disabled_settings = get_post_meta( $product_id, '_cpbpwc_settings_while_disabled', true );
			if ( is_array( $disabled_settings ) && ! empty( $disabled_settings ) ) {
				$settings = $disabled_settings;
			}
		}

		// Backward compatibility
		$builder_type = get_post_meta( $product_id, '_cpbpwc_builder_type', true );

		if ( empty( $builder_type ) && ! empty( $settings['enable_advance'] ) && '1' == $settings['enable_advance'] ) {
			$builder_type = 'advance';
			update_post_meta( $product_id, '_cpbpwc_builder_type', 'advance' );
		}

		if ( empty( $builder_type ) ) {
			$builder_type = 'simple';
		}

		if ( function_exists( 'cpbpwc_normalize_builder_type_for_tier' ) ) {
			$builder_type = cpbpwc_normalize_builder_type_for_tier( $builder_type );
		}

		$add_image = ( ! isset( $settings ['add_image'] ) || '1' == $settings ['add_image'] ) ? '1' : '0';
		$draw = ( ! isset( $settings ['draw'] ) || '1' == $settings ['draw'] ) ? '1' : '0';
		$add_background_image = ( ! isset( $settings ['add_background_image'] ) || '1' == $settings ['add_background_image'] ) ? '1' : '0';
		// Show the effective value: the product's own flag in Individual mode,
		// the Toolkit flag in Global mode (product meta is cleared there).
		$remove_background           = ( function_exists( 'cpbpwc_resolve_feature_setting' ) && cpbpwc_flag_is_on( cpbpwc_resolve_feature_setting( 'add_background_image', 'remove_background', $product_id, '0' ) ) ) ? '1' : '0';
		$remove_background_clipart   = ( function_exists( 'cpbpwc_resolve_clipart_setting' ) && cpbpwc_flag_is_on( cpbpwc_resolve_clipart_setting( 'remove_background_clipart', $product_id, '0' ) ) ) ? '1' : '0';
		$download_image = ( ! isset( $settings ['download_image'] ) || '1' == $settings ['download_image'] ) ? '1' : '0';
		$reset = ( ! isset( $settings ['reset'] ) || '1' == $settings ['reset'] ) ? '1' : '0';
		$add_text = ( ! isset( $settings ['add_text'] ) || '1' == $settings ['add_text'] ) ? '1' : '0';
		$text_shadow = ( ! isset( $settings ['text_shadow'] ) || cpbpwc_flag_is_on( $settings ['text_shadow'] ) ) ? '1' : '0';
		$text_uppercase = ( isset( $settings ['text_uppercase'] ) && cpbpwc_flag_is_on( $settings ['text_uppercase'] ) ) ? '1' : '0';
		$text_all_colors = ( ! isset( $settings['text_all_colors'] ) || cpbpwc_flag_is_on( $settings['text_all_colors'] ) ) ? '1' : '0';
		// Keep the stored product palette in the form. Storefront resolution is separate.
		$text_colors = array();
		if ( ! empty( $settings['text_colors'] ) && is_array( $settings['text_colors'] ) ) {
			$text_colors = cpbpwc_sanitize_text_colors( $settings['text_colors'] );
		}
		if ( empty( $text_colors ) ) {
			$text_colors = cpbpwc_default_text_colors();
		}
		$product_fill_color = ( isset( $settings['product_fill_color'] ) && cpbpwc_flag_is_on( $settings['product_fill_color'] ) ) ? '1' : '0';
		$design_layers = ( isset( $settings['design_layers'] ) && cpbpwc_flag_is_on( $settings['design_layers'] ) ) ? '1' : '0';
		// Variations Grid is on by default for variable products (Individual mode needs the flag).
		$variations_grid = ( ! isset( $settings['variations_grid'] ) || cpbpwc_flag_is_on( $settings['variations_grid'] ) ) ? '1' : '0';
		$product_fill_all_colors = ( ! isset( $settings['product_fill_all_colors'] ) || cpbpwc_flag_is_on( $settings['product_fill_all_colors'] ) ) ? '1' : '0';
		$product_fill_colors = array();
		if ( ! empty( $settings['product_fill_colors'] ) && is_array( $settings['product_fill_colors'] ) ) {
			$product_fill_colors = cpbpwc_sanitize_text_colors( $settings['product_fill_colors'] );
		}
		if ( empty( $product_fill_colors ) ) {
			$product_fill_colors = cpbpwc_default_product_fill_colors();
		}
		$product_fill_default = ! empty( $settings['product_fill_default'] )
			? sanitize_hex_color( (string) $settings['product_fill_default'] )
			: $product_fill_colors[0];
		if ( ! $product_fill_default ) {
			$product_fill_default = $product_fill_colors[0];
		}
		$preview = ( ! isset( $settings ['preview'] ) || '1' == $settings ['preview'] ) ? '1' : '0';
		$ai_creative = ( ! isset( $settings ['ai_creative'] ) || '1' == $settings ['ai_creative'] ) ? '1' : '0';
		$ai_design_composer = ( isset( $settings['ai_design_composer'] ) && cpbpwc_flag_is_on( $settings['ai_design_composer'] ) ) ? '1' : '0';
		$virtual_try_on     = ( isset( $settings['virtual_try_on'] ) && cpbpwc_flag_is_on( $settings['virtual_try_on'] ) ) ? '1' : '0';
		$print_export = ( isset( $settings['print_export'] ) && cpbpwc_flag_is_on( $settings['print_export'] ) ) ? '1' : '0';
		$print_unit   = ( isset( $settings['print_unit'] ) && 'in' === $settings['print_unit'] ) ? 'in' : 'mm';
		$print_width  = isset( $settings['print_width'] ) ? max( 1, (float) $settings['print_width'] ) : 50;
		$print_height = isset( $settings['print_height'] ) ? max( 1, (float) $settings['print_height'] ) : 50;
		$print_dpi    = isset( $settings['print_dpi'] ) ? max( 72, absint( $settings['print_dpi'] ) ) : 300;
		$print_pdf    = ( ! isset( $settings['print_pdf'] ) || cpbpwc_flag_is_on( $settings['print_pdf'] ) ) ? '1' : '0';
		$print_without_mockup = ( isset( $settings['print_without_mockup'] ) && cpbpwc_flag_is_on( $settings['print_without_mockup'] ) ) ? '1' : '0';
		$print_transparent    = ( isset( $settings['print_transparent'] ) && cpbpwc_flag_is_on( $settings['print_transparent'] ) ) ? '1' : '0';

		// AI Clipart variation price (single price used for all AI-generated elements).
		$ai_clipart_price_raw = get_post_meta( $product_id, 'cpbpwc_ai_clipart_variation_price', true );
		$ai_clipart_price     = is_numeric( $ai_clipart_price_raw ) ? max( 0, (int) $ai_clipart_price_raw ) : 0;

		$user_upload_bg_price      = cpbpwc_get_admin_user_upload_price( $product_id, 'cpbpwc_user_upload_bg_price' );
		$user_upload_clipart_price = cpbpwc_get_admin_user_upload_price( $product_id, 'cpbpwc_user_upload_clipart_price' );
		$user_upload_bg_price_enabled       = get_post_meta( $product_id, 'cpbpwc_user_upload_bg_price_enabled', true ) === '1' ? '1' : '0';
		$user_upload_clipart_price_enabled  = get_post_meta( $product_id, 'cpbpwc_user_upload_clipart_price_enabled', true ) === '1' ? '1' : '0';
		$cpb_currency_symbol                = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
		$clipart_image_limit                = isset( $settings['clipart_image_limit'] ) ? max( 0, absint( $settings['clipart_image_limit'] ) ) : 0;
		$text_character_limit               = isset( $settings['text_character_limit'] ) ? max( 0, absint( $settings['text_character_limit'] ) ) : 0;
		$ai_generation_limit                = isset( $settings['ai_generation_limit'] ) ? max( 0, absint( $settings['ai_generation_limit'] ) ) : 0;
		$clipart_image_limit_enabled        = isset( $settings['clipart_image_limit_enabled'] )
			? ( cpbpwc_flag_is_on( $settings['clipart_image_limit_enabled'] ) ? '1' : '0' )
			: ( $clipart_image_limit > 0 ? '1' : '0' );
		$text_character_limit_enabled       = isset( $settings['text_character_limit_enabled'] )
			? ( cpbpwc_flag_is_on( $settings['text_character_limit_enabled'] ) ? '1' : '0' )
			: ( $text_character_limit > 0 ? '1' : '0' );
		$ai_generation_limit_enabled        = isset( $settings['ai_generation_limit_enabled'] )
			? ( cpbpwc_flag_is_on( $settings['ai_generation_limit_enabled'] ) ? '1' : '0' )
			: ( $ai_generation_limit > 0 ? '1' : '0' );
		if ( $clipart_image_limit < 1 ) {
			$clipart_image_limit = 1;
		}
		if ( $text_character_limit < 1 ) {
			$text_character_limit = 1;
		}
		if ( $ai_generation_limit < 1 ) {
			$ai_generation_limit = 1;
		}

		$button_labels = isset( $settings ['button_labels'] ) && is_array( $settings ['button_labels'] ) ? $settings ['button_labels'] : array();
		$label_merge = isset( $button_labels ['merge'] ) ? $button_labels ['merge'] : '';
		$label_draw = isset( $button_labels ['draw'] ) ? $button_labels ['draw'] : '';
		$label_add_background = isset( $button_labels ['add_image'] ) ? $button_labels ['add_image'] : '';
		$label_preview = isset( $button_labels ['preview'] ) ? $button_labels ['preview'] : '';
		$label_download = isset( $button_labels ['download'] ) ? $button_labels ['download'] : '';
		$label_reset = isset( $button_labels ['reset'] ) ? $button_labels ['reset'] : '';
		$label_add_text = isset( $button_labels ['add_textbox'] ) ? $button_labels ['add_textbox'] : '';
		$label_ai_creative = isset( $button_labels ['ai_creative'] ) ? $button_labels ['ai_creative'] : '';
		$label_ai_design_composer = isset( $button_labels['ai_design_composer'] ) ? $button_labels['ai_design_composer'] : '';
		$label_virtual_try_on     = isset( $button_labels['virtual_try_on'] ) ? $button_labels['virtual_try_on'] : '';

		if ( function_exists( 'cpbpwc_feature_uses_global_settings' ) && function_exists( 'cpbpwc_get_toolkit_button_label' ) && function_exists( 'cpbpwc_get_default_button_label' ) ) {
			$admin_global_label_rows = array(
				array(
					'feature' => 'add_image',
					'var' => 'label_merge',
					'toolkit_key' => 'merge'
				),
				array(
					'feature' => 'draw',
					'var' => 'label_draw',
					'toolkit_key' => 'draw'
				),
				array(
					'feature' => 'add_background_image',
					'var' => 'label_add_background',
					'toolkit_key' => 'add_image'
				),
				array(
					'feature' => 'preview',
					'var' => 'label_preview',
					'toolkit_key' => 'preview'
				),
				array(
					'feature' => 'download_image',
					'var' => 'label_download',
					'toolkit_key' => 'download'
				),
				array(
					'feature' => 'reset',
					'var' => 'label_reset',
					'toolkit_key' => 'reset'
				),
				array(
					'feature' => 'add_text',
					'var' => 'label_add_text',
					'toolkit_key' => 'add_textbox'
				),
				array(
					'feature' => 'ai_creative',
					'var' => 'label_ai_creative',
					'toolkit_key' => 'ai_creative'
				),
				array(
					'feature' => 'ai_design_composer',
					'var' => 'label_ai_design_composer',
					'toolkit_key' => 'ai_design_composer'
				),
				array(
					'feature' => 'virtual_try_on',
					'var' => 'label_virtual_try_on',
					'toolkit_key' => 'virtual_try_on'
				),
			);
			foreach ( $admin_global_label_rows as $row ) {
				// Decide from the settings shown here (the kept copy while the builder is off),
				// not the live meta, which is empty while disabled and would read as Global.
				$row_is_global = class_exists( Builder_Features::class ) && is_array( $settings )
					? Builder_Features::VISIBILITY_GLOBAL === Builder_Features::get_product_visibility_mode( $row['feature'], $settings )
					: cpbpwc_feature_uses_global_settings( $row['feature'], $product_id );
				if ( ! $row_is_global ) {
					continue;
				}
				$toolkit_label = cpbpwc_get_toolkit_button_label( $row['toolkit_key'] );
				${ $row['var'] } = ( '' !== $toolkit_label )
					? $toolkit_label
					: cpbpwc_get_default_button_label( $row['toolkit_key'] );
			}
		}

		// Hover preview GIFs for builder type.
		$simple_gif_url   = '';
		$advanced_gif_url = '';
		$plugin_path      = plugin_dir_path( CPBPWC_PLUGIN_FILE );
		$plugin_url       = CPBPWC_PLUGIN_URL;

		$simple_gif_candidates = array(
			$plugin_path . 'assets/images/cpb-simple.gif',
			$plugin_path . 'assets/cpb-simple.gif',
			$plugin_path . 'assets/gifs/cpb-simple.gif',
		);
		foreach ( $simple_gif_candidates as $candidate ) {
			if ( file_exists( $candidate ) ) {
				$simple_gif_url = str_replace( $plugin_path, $plugin_url, $candidate );
				break;
			}
		}

		$advanced_gif_candidates = array(
			$plugin_path . 'assets/images/cpb-advanced.gif',
			$plugin_path . 'assets/cpb-advanced.gif',
			$plugin_path . 'assets/gifs/cpb-advanced.gif',
		);
		foreach ( $advanced_gif_candidates as $candidate ) {
			if ( file_exists( $candidate ) ) {
				$advanced_gif_url = str_replace( $plugin_path, $plugin_url, $candidate );
				break;
			}
		}

		$active_builder_modules = class_exists( Builder_Features::class )
			? Builder_Features::get_active_module_keys()
			: array( 'add_image', 'draw', 'add_background_image', 'preview', 'download_image', 'reset', 'add_text', 'product_fill_color', 'ai_creative' );

		wp_nonce_field( 'cpbpwc_save_settings_nonce', 'cpbpwc_nonce' );

		cpbpwc_load_template(
			'product-meta-box',
			array_merge(
				compact(
					'product_id',
					'settings',
					'is_enabled',
					'checked',
					'builder_type',
					'add_image',
					'draw',
					'add_background_image',
					'remove_background',
					'remove_background_clipart',
					'download_image',
					'reset',
					'add_text',
					'text_shadow',
					'text_uppercase',
					'text_all_colors',
					'text_colors',
					'product_fill_color',
					'design_layers',
					'variations_grid',
					'product_fill_all_colors',
					'product_fill_colors',
					'product_fill_default',
					'preview',
					'ai_creative',
					'ai_design_composer',
					'virtual_try_on',
					'print_export',
					'print_unit',
					'print_width',
					'print_height',
					'print_dpi',
					'print_pdf',
					'print_without_mockup',
					'print_transparent',
					'ai_clipart_price',
					'user_upload_bg_price',
					'user_upload_clipart_price',
					'user_upload_bg_price_enabled',
					'user_upload_clipart_price_enabled',
					'cpb_currency_symbol',
					'clipart_image_limit',
					'text_character_limit',
					'ai_generation_limit',
					'clipart_image_limit_enabled',
					'text_character_limit_enabled',
					'ai_generation_limit_enabled',
					'label_merge',
					'label_draw',
					'label_add_background',
					'label_preview',
					'label_download',
					'label_reset',
					'label_add_text',
					'label_ai_creative',
					'label_ai_design_composer',
					'label_virtual_try_on',
					'virtual_try_on',
					'simple_gif_url',
					'advanced_gif_url',
					'active_builder_modules'
				),
				array( 'cpbpwc_admin' => $this )
			),
			'admin'
		);
	}

	/**
	 * Render nested "Enable Custom Price" panel for feature toggles.
	 *
	 * @param array $args Panel arguments.
	 * @return string
	 */
	public function render_custom_price_panel( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'enabled'         => '0',
				'price'           => 0,
				'enable_name'     => '',
				'price_name'      => '',
				'fields_id'       => '',
				'currency_symbol' => '$',
				'extra_class'     => '',
			)
		);

		$price_display = number_format( (float) $args['price'], 2, '.', '' );
		$fields_style  = ( '1' === (string) $args['enabled'] ) ? '' : 'display:none;';
		$panel_class   = trim( 'cpb-custom-price-panel cpb-nested-settings-box ' . (string) $args['extra_class'] );

		ob_start();
		?>
		<div class="<?php echo esc_attr( $panel_class ); ?>">
			<div class="cpb-custom-price-head">
				<strong><?php esc_html_e( 'Enable Custom Price', 'cpbpwc' ); ?></strong>
				<label class="cpb-switch cpb-switch-sm">
					<input type="checkbox"
						name="<?php echo esc_attr( $args['enable_name'] ); ?>"
						value="1"
						class="cpb-custom-price-toggle"
						data-target="<?php echo esc_attr( $args['fields_id'] ); ?>"
						<?php checked( $args['enabled'], '1' ); ?> />
					<span class="cpb-slider"></span>
				</label>
			</div>
			<div id="<?php echo esc_attr( $args['fields_id'] ); ?>" class="cpb-custom-price-fields" style="<?php echo esc_attr( $fields_style ); ?>">
				<div class="cpb-currency-input-wrap">
					<span class="cpb-currency-symbol" aria-hidden="true"><?php echo esc_html( $args['currency_symbol'] ); ?></span>
					<input type="number"
						inputmode="decimal"
						name="<?php echo esc_attr( $args['price_name'] ); ?>"
						class="cpb-custom-price-input"
						value="<?php echo esc_attr( $price_display ); ?>"
						placeholder="0.00"
						autocomplete="off"
						pattern="[0-9]*[.,]?[0-9]*" />
				</div>
				<p class="cpb-custom-price-desc"><?php esc_html_e( 'Customers will be charged this amount when using this feature.', 'cpbpwc' ); ?></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render nested limit panel (toggle + number input), matching custom price UI.
	 *
	 * @param array $args Panel arguments.
	 * @return string
	 */
	public function render_limit_panel( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'enabled'     => '0',
				'limit'       => 1,
				'enable_name' => '',
				'limit_name'  => '',
				'fields_id'   => '',
				'title'       => '',
				'description' => '',
				'extra_class' => '',
			)
		);

		$limit_display = max( 1, absint( $args['limit'] ) );
		$fields_style  = ( '1' === (string) $args['enabled'] ) ? '' : 'display:none;';
		$panel_class   = trim( 'cpb-custom-price-panel cpb-nested-settings-box cpb-limit-panel ' . (string) $args['extra_class'] );

		ob_start();
		?>
		<div class="<?php echo esc_attr( $panel_class ); ?>">
			<div class="cpb-custom-price-head">
				<strong><?php echo esc_html( $args['title'] ); ?></strong>
				<label class="cpb-switch cpb-switch-sm">
					<input type="checkbox"
						name="<?php echo esc_attr( $args['enable_name'] ); ?>"
						value="1"
						class="cpb-custom-price-toggle"
						data-target="<?php echo esc_attr( $args['fields_id'] ); ?>"
						<?php checked( $args['enabled'], '1' ); ?> />
					<span class="cpb-slider"></span>
				</label>
			</div>
			<div id="<?php echo esc_attr( $args['fields_id'] ); ?>" class="cpb-custom-price-fields" style="<?php echo esc_attr( $fields_style ); ?>">
				<input type="number"
					id="<?php echo esc_attr( $args['limit_name'] ); ?>"
					name="<?php echo esc_attr( $args['limit_name'] ); ?>"
					class="cpb-limit-input"
					min="1"
					step="1"
					value="<?php echo esc_attr( (string) $limit_display ); ?>"
					placeholder="1"
					autocomplete="off" />
				<p class="cpb-custom-price-desc"><?php echo esc_html( $args['description'] ); ?></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Allowed HTML for feature visibility dropdown markup.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public function get_feature_visibility_allowed_html() {
		return array(
			'div'    => array(
				'class'        => true,
				'data-feature' => true,
				'data-mode'    => true,
			),
			'select' => array(
				'name'         => true,
				'class'        => true,
				'data-feature' => true,
				'aria-label'   => true,
			),
			'option' => array(
				'value'            => true,
				'selected'         => true,
				'data-description' => true,
			),
			'span'   => array(
				'class'  => true,
				'hidden' => true,
			),
		);
	}

	/**
	 * Allowed HTML for custom price panel markup.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public function get_custom_price_panel_allowed_html() {
		return array(
			'div'    => array(
				'class' => true,
				'id'    => true,
				'style' => true,
			),
			'strong' => array(),
			'label'  => array(
				'class' => true,
			),
			'input'  => array(
				'type'        => true,
				'id'          => true,
				'name'        => true,
				'value'       => true,
				'class'       => true,
				'data-target' => true,
				'checked'     => true,
				'min'         => true,
				'step'        => true,
				'placeholder' => true,
				'inputmode'   => true,
				'autocomplete' => true,
				'pattern'     => true,
			),
			'span'   => array(
				'class'       => true,
				'aria-hidden' => true,
			),
			'p'      => array(
				'class' => true,
			),
		);
	}

	public function get_image_grid_allowed_html() {
		return array(
			'div'  => array(
				'class' => array(),
				'style' => array(),
				'data-id' => array(),
				'data-name' => array(),
			),
			'img'  => array(
				'src' => array(),
				'alt' => array(),
			),
			'input' => array(
				'type'  => array(),
				'name'  => array(),
				'value' => array(),
				'class' => array(),
			),
			'span' => array(
				'class'    => array(),
				'data-id'  => array(),
				'data-name' => array(),
				'title' => array(),
				'style' => array(),
			),
			'button' => array(
				'type'        => array(),
				'class'       => array(),
				'aria-label'  => array(),
			),
			'p' => array(
				'class' => array(),
			),
		);
	}

	/**
	 * Render Image Grid with inline price field (same as Clipart & Elements)
	 */
	public function render_image_grid( $category, $product_id = '' ) {

		$product_images = cpbpwc_get_product_images( $product_id, $category );
		$pricing = cpbpwc_get_variation_pricing( $category, $product_id );
		$logo_restrictions = get_post_meta( $product_id, 'cpbpwc_canvas_logo_restrictions', true );
		if ( ! is_array( $logo_restrictions ) ) {
			$logo_restrictions = array();
		}
		$content = '';

		$canvas_free_tier = ( 'images' === $category && function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() );

		if ( $product_images && is_array( $product_images ) ) {

			$backs = array();
			if ( 'images' === $category ) {
				$backs = get_post_meta( $product_id, 'cpbpwc_product_images_back', true );
				if ( ! is_array( $backs ) ) {
					$backs = array();
				}
			}

			foreach ( $product_images as $idx => $value ) {
				$url = wp_get_attachment_image_url( $value, 'thumbnail' );
				$url = $url ? esc_url( $url ) : '';
				$raw  = isset( $pricing[ $value ] ) ? $pricing[ $value ] : '';
				$price = is_numeric( $raw ) ? max( 0, (int) $raw ) : '';
				$price = '' !== $price ? esc_attr( (string) $price ) : '';

				$edit_btn = '';
				$restriction_input = '';

				if ( 'images' === $category ) {
					$views_meta = get_post_meta( $product_id, 'cpbpwc_product_canvas_views', true );
					if ( ! is_array( $views_meta ) ) {
						$views_meta = array();
					}
					$views_row = isset( $views_meta[ $idx ] ) && is_array( $views_meta[ $idx ] ) ? $views_meta[ $idx ] : array();
					$back_id   = isset( $backs[ $idx ] ) ? absint( $backs[ $idx ] ) : 0;
					if ( empty( $views_row ) ) {
						$views_row = array(
							array(
								'label' => '',
								'id'    => absint( $value ),
							),
						);
					}
					$views_for_json = array();
					foreach ( $views_row as $vr ) {
						$vid = isset( $vr['id'] ) ? absint( $vr['id'] ) : 0;
						if ( ! $vid ) {
							continue;
						}
						$view_price = '';
						if ( isset( $vr['price'] ) && is_numeric( $vr['price'] ) ) {
							$view_price = max( 0, (int) $vr['price'] );
						}
						$views_for_json[] = array(
							'label' => isset( $vr['label'] ) ? sanitize_text_field( $vr['label'] ) : __( 'View', 'cpbpwc' ),
							'id'    => $vid,
							'price' => $view_price,
						);
						if ( isset( $vr['variations'] ) && is_array( $vr['variations'] ) ) {
							$mapped_vids = array();
							foreach ( $vr['variations'] as $mapped_vid ) {
								$mapped_vid = absint( $mapped_vid );
								if ( $mapped_vid > 0 ) {
									$mapped_vids[] = $mapped_vid;
								}
							}
							$views_for_json[ count( $views_for_json ) - 1 ]['variations'] = array_values( array_unique( $mapped_vids ) );
						}
					}
					if ( empty( $views_for_json ) ) {
						$views_for_json[] = array(
							'label' => '',
							'id'    => absint( $value ),
						);
					}
					$views_json = wp_json_encode( $views_for_json );
					$views_json = $views_json ? esc_attr( $views_json ) : '';

					$primary_id = (int) $views_for_json[0]['id'];
					$thumb_url  = wp_get_attachment_image_url( $primary_id, 'thumbnail' );
					$thumb_url  = $thumb_url ? esc_url( $thumb_url ) : '';

					$p_raw = isset( $pricing[ $primary_id ] ) ? $pricing[ $primary_id ] : ( isset( $pricing[ $value ] ) ? $pricing[ $value ] : '' );
					$price = is_numeric( $p_raw ) ? max( 0, (int) $p_raw ) : '';
					$price = '' !== $price ? esc_attr( (string) $price ) : '';

					$restriction_inputs = '';
					foreach ( $views_for_json as $vr ) {
						$vid = isset( $vr['id'] ) ? absint( $vr['id'] ) : 0;
						if ( ! $vid ) {
							continue;
						}
						$restriction_val = '';
						if ( isset( $logo_restrictions[ (string) $vid ] ) && is_array( $logo_restrictions[ (string) $vid ] ) ) {
							$restriction_val = wp_json_encode( $logo_restrictions[ (string) $vid ] );
						}
						$restriction_val = $restriction_val ? esc_attr( $restriction_val ) : '';
						$restriction_inputs .= "<input type='hidden' class='cpb-logo-restrict-input' name='cpbpwc_canvas_logo_restrictions[{$vid}]' value='{$restriction_val}'>";
					}

					$edit_btn = "<span class='cpb-edit-img edit' data-id='{$primary_id}' data-name='{$category}' title='" . esc_attr__( 'Set design area', 'cpbpwc' ) . "'>&#9998;</span>";

					$content .= "
					<div class='cpb-image-item-with-price cpb-canvas-bg-item image-{$primary_id}' data-id='{$primary_id}' data-name='{$category}'>
						<input type='hidden' name='cpbpwc_canvas_views[]' class='cpb-canvas-views-json' value='{$views_json}'>
						<div class='cpb-canvas-slot cpb-canvas-slot-single'>
							<div class='cpb-image-item'>
								<img src='{$thumb_url}' alt='' />
								<input type='hidden' name='cpbpwc_uploaded_product_{$category}[]' value='{$primary_id}'>
								{$restriction_inputs}
								{$edit_btn}
								<span class='cpb-remove-img remove' data-id='{$primary_id}' data-name='{$category}'>&times;</span>
							</div>
						</div>";

					$content .= "
						<button type='button' class='button-link cpb-open-design-area' title='" . esc_attr__( 'Drag and resize the box over the area where customers may design', 'cpbpwc' ) . "'>" . esc_html__( 'Design area', 'cpbpwc' ) . ( $canvas_free_tier ? " <span class='cpb-pro-badge'>" . esc_html__( 'PRO', 'cpbpwc' ) . '</span>' : '' ) . '</button>';

					if ( ! $canvas_free_tier ) {
						$content .= "
						<button type='button' class='button-link cpb-open-canvas-views-modal'>" . esc_html__( 'Manage views', 'cpbpwc' ) . "</button>
						<span class='cpb-asset-price-wrap'>
							<span class='cpb-variation-heading'>" . esc_html__( 'Set Price', 'cpbpwc' ) . "</span>
							<input type='number' class='cpbpwc-variation-price cpb-asset-price-field' value='{$price}' placeholder='" . esc_attr__( 'Price (0)', 'cpbpwc' ) . "' min='0' step='1' data-id='{$primary_id}' data-type='{$category}'>
						</span>";
					}

					$content .= '
					</div>';
					continue;
				}

				$content .= "
					<div class='cpb-image-item-with-price image-{$value}' data-id='{$value}' data-name='{$category}'>
						<div class='cpb-image-item'>
							<img src='{$url}' />
							<input type='hidden' name='cpbpwc_uploaded_product_{$category}[]' value='{$value}'>
							{$restriction_input}
							{$edit_btn}
							<span class='cpb-remove-img remove' data-id='{$value}' data-name='{$category}'>&times;</span>
						</div>
						<span class='cpb-asset-price-wrap'>
							<span class='cpb-variation-heading'>" . esc_html__( 'Set Price', 'cpbpwc' ) . "</span>
							<input type='number' class='cpbpwc-variation-price cpb-asset-price-field' value='{$price}' placeholder='" . esc_attr__( 'Price (0)', 'cpbpwc' ) . "' min='0' step='1' data-id='{$value}' data-type='{$category}'>
						</span>
					</div>";
			}
		}
		return $content;
	}

	/**
	 * Render Variation Grid
	 */
	public function render_variation_grid( $category, $product_id = '' ) {

		$product_images = cpbpwc_get_product_images( $product_id, $category );
		$pricing = cpbpwc_get_variation_pricing( $category, $product_id );
		$content = '';

		if ( $product_images && is_array( $product_images ) ) {

			foreach ( $product_images as $value ) {
				$url = wp_get_attachment_image_url( $value, 'thumbnail' );
				$raw  = isset( $pricing[ $value ] ) ? $pricing[ $value ] : '';
				$price = is_numeric( $raw ) ? max( 0, (int) $raw ) : '';
				$content .= "
                    <div class='cpb-variation-item' data-id='{$value}' data-type='{$category}'>
                        <img src='{$url}' class='cpb-variation-thumb' />
                        <input type='number' class='cpbpwc-variation-price cpb-variation-price-field' value='{$price}' placeholder='Price (0)' min='0' step='1'>
                    </div>";
			}
		}

		return $content;
	}

	/**
	 * Saves product settings
	 */
	/**
	 * Persist builder settings when the WooCommerce product is updated.
	 *
	 * @param int      $post_id Product ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an update.
	 * @return void
	 */
	public function save_product( $post_id, $post, $update ) {
		unset( $post, $update );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$nonce = isset( $_POST['cpbpwc_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['cpbpwc_nonce'] ) ) : '';
		if ( $nonce && wp_verify_nonce( $nonce, 'cpbpwc_save_settings_nonce' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above. Values are sanitized in save_settings_logic().
			$this->save_settings_logic( $post_id, $_POST );
		}
	}

	/**
	 * AJAX Save Settings
	 */
	public function ajax_save_settings() {

		check_ajax_referer( 'cpbpwc_save_settings_nonce', 'security' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid Post ID', 'cpbpwc' ) ) );
		}

		if ( get_post_type( $post_id ) !== 'product' || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this product.', 'cpbpwc' ) ) );
		}

		$this->save_settings_logic( $post_id, $_POST );

		wp_send_json_success( array( 'message' => __( 'Settings saved successfully!', 'cpbpwc' ) ) );
	}

	/**
	 * Common Save Settings Logic
	 */
	private function save_settings_logic( $post_id, $data ) {
		$enable = isset( $data['enable_cpbpwc'] ) && '1' === $data['enable_cpbpwc'] ? '1' : '0';

		if ('1' === $enable) {
			$builder_type = isset( $data['cpbpwc_builder_type'] ) ? sanitize_text_field( $data['cpbpwc_builder_type'] ) : 'simple';
			if ( function_exists( 'cpbpwc_normalize_builder_type_for_tier' ) ) {
				$builder_type = cpbpwc_normalize_builder_type_for_tier( $builder_type );
			}
			// Free: the Advanced card is locked, so keep the stored type. The
			// storefront still runs the simple builder; Pro restores it on upgrade.
			if ( function_exists( 'cpbpwc_pro_settings_locked' ) && cpbpwc_pro_settings_locked() ) {
				$builder_type = ( 'advance' === get_post_meta( $post_id, '_cpbpwc_builder_type', true ) ) ? 'advance' : 'simple';
			}
			$product_images = isset( $data['cpbpwc_uploaded_product_images'] ) && is_array( $data['cpbpwc_uploaded_product_images'] ) ? cpbpwc_sanitize_array( $data['cpbpwc_uploaded_product_images'] ) : array();
			$builder_images = isset( $data['cpbpwc_uploaded_product_builders'] ) && is_array( $data['cpbpwc_uploaded_product_builders'] ) ? cpbpwc_sanitize_array( $data['cpbpwc_uploaded_product_builders'] ) : array();

			$button_labels = array(
				'merge'       => isset( $data['cpbpwc_label_merge'] ) ? sanitize_text_field( $data['cpbpwc_label_merge'] ) : '',
				'draw'        => isset( $data['cpbpwc_label_draw'] ) ? sanitize_text_field( $data['cpbpwc_label_draw'] ) : '',
				'add_image'   => isset( $data['cpbpwc_label_add_background'] ) ? sanitize_text_field( $data['cpbpwc_label_add_background'] ) : '',
				'preview'     => isset( $data['cpbpwc_label_preview'] ) ? sanitize_text_field( $data['cpbpwc_label_preview'] ) : '',
				'download'    => isset( $data['cpbpwc_label_download'] ) ? sanitize_text_field( $data['cpbpwc_label_download'] ) : '',
				'reset'       => isset( $data['cpbpwc_label_reset'] ) ? sanitize_text_field( $data['cpbpwc_label_reset'] ) : '',
				'add_textbox' => isset( $data['cpbpwc_label_add_text'] ) ? sanitize_text_field( $data['cpbpwc_label_add_text'] ) : '',
				'ai_creative' => isset( $data['cpbpwc_label_ai_creative'] ) ? sanitize_text_field( $data['cpbpwc_label_ai_creative'] ) : '',
				'ai_design_composer' => isset( $data['cpbpwc_label_ai_design_composer'] ) ? sanitize_text_field( $data['cpbpwc_label_ai_design_composer'] ) : '',
				'virtual_try_on'     => isset( $data['cpbpwc_label_virtual_try_on'] ) ? sanitize_text_field( $data['cpbpwc_label_virtual_try_on'] ) : '',
			);

			$product_fill_default = '#f5d0a9';
			if ( isset( $data['cpbpwc_product_fill_default'] ) ) {
				$sanitized_fill_default = sanitize_hex_color( (string) $data['cpbpwc_product_fill_default'] );
				if ( $sanitized_fill_default ) {
					$product_fill_default = $sanitized_fill_default;
				}
			}

			$existing_settings = cpbpwc_get_settings( $post_id );
			if ( ! is_array( $existing_settings ) || empty( $existing_settings ) ) {
				// Re-enabling: start from the configuration kept when the builder was switched off.
				$existing_settings = get_post_meta( $post_id, '_cpbpwc_settings_while_disabled', true );
			}
			if ( ! is_array( $existing_settings ) ) {
				$existing_settings = array();
			}
			delete_post_meta( $post_id, '_cpbpwc_settings_while_disabled' );

			$feature_modes = array();
			if ( ! empty( $existing_settings['feature_modes'] ) && is_array( $existing_settings['feature_modes'] ) ) {
				foreach ( $existing_settings['feature_modes'] as $feature_key => $mode ) {
					$key = sanitize_key( (string) $feature_key );
					if ( class_exists( Builder_Features::class ) && isset( Builder_Features::get_definitions()[ $key ] ) ) {
						$feature_modes[ $key ] = Builder_Features::sanitize_visibility_mode( $mode );
					}
				}
			}
			if ( isset( $data['cpbpwc_feature_mode'] ) && is_array( $data['cpbpwc_feature_mode'] ) ) {
				foreach ( $data['cpbpwc_feature_mode'] as $feature_key => $mode ) {
					$key = sanitize_key( (string) $feature_key );
					if ( class_exists( Builder_Features::class ) && isset( Builder_Features::get_definitions()[ $key ] ) ) {
						$feature_modes[ $key ] = Builder_Features::sanitize_visibility_mode( $mode );
					}
				}
			}

			if ( class_exists( Builder_Features::class ) && function_exists( 'cpbpwc_sanitize_storefront_button_label' ) ) {
				$label_feature_for_save = array(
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
				foreach ( $label_feature_for_save as $label_key => $feature_key ) {
					$mode = isset( $feature_modes[ $feature_key ] )
						? $feature_modes[ $feature_key ]
						: Builder_Features::get_product_visibility_mode( $feature_key, $existing_settings );
					if ( Builder_Features::VISIBILITY_GLOBAL === $mode ) {
						$button_labels[ $label_key ] = '';
					} elseif ( isset( $button_labels[ $label_key ] ) ) {
						$button_labels[ $label_key ] = cpbpwc_sanitize_storefront_button_label( $button_labels[ $label_key ] );
					}
				}
			}

			$resolve_feature_flag = static function ( $key, $data ) use ( $feature_modes ) {
				$mode = isset( $feature_modes[ $key ] ) ? $feature_modes[ $key ] : Builder_Features::VISIBILITY_GLOBAL;
				if ( Builder_Features::VISIBILITY_DISABLE === $mode ) {
					return 0;
				}
				if ( Builder_Features::VISIBILITY_GLOBAL === $mode ) {
					return 1;
				}
				$field = 'cpbpwc_' . $key;
				if ( ! isset( $data[ $field ] ) ) {
					return 0;
				}
				return function_exists( 'cpbpwc_flag_is_on' ) && cpbpwc_flag_is_on( $data[ $field ] ) ? 1 : 0;
			};

			$settings = array(
				'feature_modes'         => $feature_modes,
				'add_image'             => $resolve_feature_flag( 'add_image', $data ),
				'draw'                  => $resolve_feature_flag( 'draw', $data ),
				'add_background_image'  => $resolve_feature_flag( 'add_background_image', $data ),
				'remove_background'     => ( isset( $data['cpbpwc_remove_background'] ) && '1' === $data['cpbpwc_remove_background'] ) ? 1 : 0,
				'remove_background_clipart' => ( isset( $data['cpbpwc_remove_background_clipart'] ) && '1' === $data['cpbpwc_remove_background_clipart'] ) ? 1 : 0,
				'download_image'        => $resolve_feature_flag( 'download_image', $data ),
				'reset'                 => $resolve_feature_flag( 'reset', $data ),
				'add_text'              => $resolve_feature_flag( 'add_text', $data ),
				'text_shadow'           => ( isset( $data['cpbpwc_text_shadow'] ) && '1' === $data['cpbpwc_text_shadow'] ) ? 1 : 0,
				'text_uppercase'        => ( isset( $data['cpbpwc_text_uppercase'] ) && '1' === $data['cpbpwc_text_uppercase'] ) ? 1 : 0,
				'text_all_colors'       => ( isset( $data['cpbpwc_text_all_colors'] ) && '1' === $data['cpbpwc_text_all_colors'] ) ? 1 : 0,
				'text_colors'           => isset( $data['cpbpwc_text_colors'] ) ? cpbpwc_sanitize_text_colors( $data['cpbpwc_text_colors'] ) : cpbpwc_default_text_colors(),
				'product_fill_color'    => $resolve_feature_flag( 'product_fill_color', $data ),
				'design_layers'         => $resolve_feature_flag( 'design_layers', $data ),
				'variations_grid'       => $resolve_feature_flag( 'variations_grid', $data ),
				'product_fill_all_colors' => ( isset( $data['cpbpwc_product_fill_all_colors'] ) && '1' === $data['cpbpwc_product_fill_all_colors'] ) ? 1 : 0,
				'product_fill_colors'   => isset( $data['cpbpwc_product_fill_colors'] ) ? cpbpwc_sanitize_text_colors( $data['cpbpwc_product_fill_colors'] ) : cpbpwc_default_product_fill_colors(),
				'product_fill_default'  => $product_fill_default,
				'print_export'          => ( isset( $data['cpbpwc_print_export'] ) && '1' === $data['cpbpwc_print_export'] ) ? 1 : 0,
				'print_unit'            => ( isset( $data['cpbpwc_print_unit'] ) && 'in' === $data['cpbpwc_print_unit'] ) ? 'in' : 'mm',
				'print_width'           => isset( $data['cpbpwc_print_width'] ) ? max( 1, min( 500, (float) $data['cpbpwc_print_width'] ) ) : 50,
				'print_height'          => isset( $data['cpbpwc_print_height'] ) ? max( 1, min( 500, (float) $data['cpbpwc_print_height'] ) ) : 50,
				'print_dpi'             => isset( $data['cpbpwc_print_dpi'] ) ? max( 72, min( 600, absint( $data['cpbpwc_print_dpi'] ) ) ) : 300,
				'print_pdf'             => ( isset( $data['cpbpwc_print_pdf'] ) && '1' === $data['cpbpwc_print_pdf'] ) ? 1 : 0,
				'print_without_mockup'  => ( isset( $data['cpbpwc_print_without_mockup'] ) && '1' === $data['cpbpwc_print_without_mockup'] ) ? 1 : 0,
				'print_transparent'     => ( isset( $data['cpbpwc_print_transparent'] ) && '1' === $data['cpbpwc_print_transparent'] ) ? 1 : 0,
				'clipart_image_limit_enabled'  => ( isset( $data['cpbpwc_clipart_image_limit_enabled'] ) && '1' === $data['cpbpwc_clipart_image_limit_enabled'] ) ? 1 : 0,
				'clipart_image_limit'   => isset( $data['cpbpwc_clipart_image_limit'] ) ? max( 1, absint( $data['cpbpwc_clipart_image_limit'] ) ) : 1,
				'text_character_limit_enabled' => ( isset( $data['cpbpwc_text_character_limit_enabled'] ) && '1' === $data['cpbpwc_text_character_limit_enabled'] ) ? 1 : 0,
				'text_character_limit'  => isset( $data['cpbpwc_text_character_limit'] ) ? max( 1, absint( $data['cpbpwc_text_character_limit'] ) ) : 1,
				'ai_generation_limit_enabled'  => ( isset( $data['cpbpwc_ai_generation_limit_enabled'] ) && '1' === $data['cpbpwc_ai_generation_limit_enabled'] ) ? 1 : 0,
				'ai_generation_limit'   => isset( $data['cpbpwc_ai_generation_limit'] ) ? max( 1, absint( $data['cpbpwc_ai_generation_limit'] ) ) : 1,
				'ai_creative'           => $resolve_feature_flag( 'ai_creative', $data ),
				'ai_design_composer'    => $resolve_feature_flag( 'ai_design_composer', $data ),
				'virtual_try_on'        => $resolve_feature_flag( 'virtual_try_on', $data ),
				'preview'               => $resolve_feature_flag( 'preview', $data ),
				'enable_advance'        => ( 'advance' === $builder_type ) ? 1 : 0,
				'button_labels'         => $button_labels,
			);

			$preserve_when_global = static function ( $feature_key, array $keys ) use ( $feature_modes, $existing_settings, &$settings ) {
				if ( ! class_exists( Builder_Features::class ) ) {
					return;
				}
				$mode = isset( $feature_modes[ $feature_key ] )
					? $feature_modes[ $feature_key ]
					: Builder_Features::get_product_visibility_mode( $feature_key, $existing_settings );
				if ( Builder_Features::VISIBILITY_GLOBAL !== $mode ) {
					return;
				}
				foreach ( $keys as $key ) {
					if ( array_key_exists( $key, $existing_settings ) ) {
						$settings[ $key ] = $existing_settings[ $key ];
					}
				}
			};

			$preserve_when_global(
				'add_text',
				array(
					'text_shadow',
					'text_uppercase',
					'text_all_colors',
					'text_colors',
					'text_character_limit_enabled',
					'text_character_limit',
				)
			);
			$add_image_visibility = isset( $feature_modes['add_image'] )
				? $feature_modes['add_image']
				: Builder_Features::get_product_visibility_mode( 'add_image', $existing_settings );
			if ( Builder_Features::VISIBILITY_GLOBAL === $add_image_visibility ) {
				unset( $settings['remove_background_clipart'], $settings['clipart_image_limit_enabled'], $settings['clipart_image_limit'] );
			}

			$template_visibility = isset( $feature_modes['add_background_image'] )
				? $feature_modes['add_background_image']
				: Builder_Features::get_product_visibility_mode( 'add_background_image', $existing_settings );
			if ( Builder_Features::VISIBILITY_GLOBAL === $template_visibility ) {
				unset( $settings['remove_background'] );
			}

			// Free tier: Pro-only advanced options are shown locked, so never write them.
			$pro_locked = function_exists( 'cpbpwc_pro_settings_locked' ) && cpbpwc_pro_settings_locked();

			// Global clipart/template modes store remove-BG flags in Toolkit, not product meta.
			if ( ! $pro_locked && class_exists( Toolkit_Api::class ) && array_key_exists( 'cpbpwc_remove_background_clipart', $data ) && Builder_Features::VISIBILITY_GLOBAL === $add_image_visibility ) {
				$toolkit_data = Toolkit_Api::get_all_data();
				if ( ! isset( $toolkit_data['settings'] ) || ! is_array( $toolkit_data['settings'] ) ) {
					$toolkit_data['settings'] = array();
				}
				if ( ! isset( $toolkit_data['settings']['clipart-manager'] ) || ! is_array( $toolkit_data['settings']['clipart-manager'] ) ) {
					$toolkit_data['settings']['clipart-manager'] = array();
				}
				$toolkit_data['settings']['clipart-manager']['remove_background_clipart'] = ( isset( $data['cpbpwc_remove_background_clipart'] ) && '1' === (string) $data['cpbpwc_remove_background_clipart'] ) ? '1' : '0';
				update_option( Toolkit_Api::OPTION_KEY, $toolkit_data );
			}
			if ( ! $pro_locked && class_exists( Toolkit_Api::class ) && array_key_exists( 'cpbpwc_remove_background', $data ) && Builder_Features::VISIBILITY_GLOBAL === $template_visibility ) {
				$toolkit_data = Toolkit_Api::get_all_data();
				if ( ! isset( $toolkit_data['settings'] ) || ! is_array( $toolkit_data['settings'] ) ) {
					$toolkit_data['settings'] = array();
				}
				if ( ! isset( $toolkit_data['settings']['product-templates'] ) || ! is_array( $toolkit_data['settings']['product-templates'] ) ) {
					$toolkit_data['settings']['product-templates'] = array();
				}
				$toolkit_data['settings']['product-templates']['remove_background'] = ( isset( $data['cpbpwc_remove_background'] ) && '1' === (string) $data['cpbpwc_remove_background'] ) ? '1' : '0';
				update_option( Toolkit_Api::OPTION_KEY, $toolkit_data );
			}

			$preserve_when_global(
				'download_image',
				array(
					'print_export',
					'print_unit',
					'print_width',
					'print_height',
					'print_dpi',
					'print_pdf',
					'print_without_mockup',
					'print_transparent',
				)
			);
			$preserve_when_global(
				'product_fill_color',
				array(
					'product_fill_all_colors',
					'product_fill_colors',
					'product_fill_default',
				)
			);

			if ( class_exists( Builder_Features::class ) ) {
				$text_mode = isset( $feature_modes['add_text'] )
					? $feature_modes['add_text']
					: Builder_Features::get_product_visibility_mode( 'add_text', $existing_settings );
				if ( Builder_Features::VISIBILITY_GLOBAL === $text_mode && ! empty( $existing_settings['button_labels']['add_textbox'] ) ) {
					$settings['button_labels']['add_textbox'] = $existing_settings['button_labels']['add_textbox'];
				}
			}

			// Free tier cannot change Pro-only modules (incl. via manipulated
			// POST/AJAX). Keep what was stored, so an upgrade restores it; the
			// storefront already keeps these modules off on Free.
			if ( function_exists( 'cpbpwc_get_pro_builder_module_keys' ) ) {
				foreach ( cpbpwc_get_pro_builder_module_keys() as $pro_key ) {
					if ( ! function_exists( 'cpbpwc_builder_module_requires_pro' ) || ! cpbpwc_builder_module_requires_pro( $pro_key ) ) {
						continue;
					}
					if ( array_key_exists( $pro_key, $existing_settings ) ) {
						$settings[ $pro_key ] = $existing_settings[ $pro_key ];
					} else {
						unset( $settings[ $pro_key ] );
					}
					if ( isset( $existing_settings['feature_modes'][ $pro_key ] ) ) {
						$settings['feature_modes'][ $pro_key ] = $existing_settings['feature_modes'][ $pro_key ];
					} elseif ( isset( $settings['feature_modes'][ $pro_key ] ) ) {
						$settings['feature_modes'][ $pro_key ] = Builder_Features::VISIBILITY_DISABLE;
					}
				}
			}

			// Free tier: keep stored Pro-only values (for an upgrade) instead of
			// overwriting them with the locked, unsent fields.
			if ( $pro_locked && function_exists( 'cpbpwc_get_pro_advanced_setting_keys' ) ) {
				foreach ( cpbpwc_get_pro_advanced_setting_keys() as $pro_setting ) {
					if ( array_key_exists( $pro_setting, $existing_settings ) ) {
						$settings[ $pro_setting ] = $existing_settings[ $pro_setting ];
					} else {
						unset( $settings[ $pro_setting ] );
					}
				}
			}

			update_post_meta( $post_id, 'enable_cpbpwc', $settings );

			$canvas_views_in = isset( $data['cpbpwc_canvas_views'] ) && is_array( $data['cpbpwc_canvas_views'] )
				? $data['cpbpwc_canvas_views']
				: array();
			$n_img           = count( $product_images );
			$canvas_views_out = array();
			$free_tier_canvas = function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free();

			for ( $i = 0; $i < $n_img; $i++ ) {
				$raw    = isset( $canvas_views_in[ $i ] ) ? $canvas_views_in[ $i ] : '';
				$parsed = cpbpwc_parse_canvas_views_json( $raw );
				$pid    = isset( $product_images[ $i ] ) ? absint( $product_images[ $i ] ) : 0;
				if ( empty( $parsed ) && $pid ) {
					$parsed = array(
						array(
							'label' => '',
							'id'    => $pid,
						),
					);
				}
				// Free: single-view only — collapse multi-side Manage Views payloads.
				if ( $free_tier_canvas && ! empty( $parsed ) && is_array( $parsed ) ) {
					$first  = $parsed[0];
					$parsed = array(
						array(
							'label' => isset( $first['label'] ) ? (string) $first['label'] : '',
							'id'    => isset( $first['id'] ) ? absint( $first['id'] ) : $pid,
						),
					);
				}
				if ( ! empty( $parsed ) ) {
					$product_images[ $i ] = (string) $parsed[0]['id'];
				}
				$canvas_views_out[] = $parsed;
			}

			update_post_meta( $post_id, 'cpbpwc_product_images', $product_images );
			update_post_meta( $post_id, 'cpbpwc_product_canvas_views', $canvas_views_out );
			delete_post_meta( $post_id, 'cpbpwc_product_images_back' );

			update_post_meta( $post_id, 'cpbpwc_product_builders', $builder_images );
			update_post_meta( $post_id, '_cpbpwc_builder_type', $builder_type );

			$variation_images = isset( $data['variation_images'] ) ? $data['variation_images'] : ( isset( $data['cpbpwc_variation_images'] ) ? $data['cpbpwc_variation_images'] : null );
			if ( is_string( $variation_images ) ) {
				$variation_images = json_decode( stripslashes( $variation_images ), true );
			}
			// Per-image prices are Pro-only: on Free the price fields are not shown,
			// so keep the stored prices instead of overwriting them with zeros.
			if ( ! $pro_locked && ! empty( $variation_images ) && is_array( $variation_images ) ) {
				$sanitized_images = array();
				foreach ( $variation_images as $img_id => $variation_val ) {
					$val = is_numeric( $variation_val ) ? (int) $variation_val : 1;
					$sanitized_images[ $img_id ] = $val < 0 ? 0 : $val;
				}
				update_post_meta( $post_id, 'cpbpwc_product_images_variation_pricing', $sanitized_images );
			}

			$variation_builders = isset( $data['variation_builders'] ) ? $data['variation_builders'] : ( isset( $data['cpbpwc_variation_builders'] ) ? $data['cpbpwc_variation_builders'] : null );
			if ( is_string( $variation_builders ) ) {
				$variation_builders = json_decode( stripslashes( $variation_builders ), true );
			}
			if ( ! $pro_locked && ! empty( $variation_builders ) && is_array( $variation_builders ) ) {
				$sanitized_builders = array();
				foreach ( $variation_builders as $builder_id => $variation_val ) {
					$val = is_numeric( $variation_val ) ? (int) $variation_val : 1;
					$sanitized_builders[ $builder_id ] = $val < 0 ? 0 : $val;
				}
				update_post_meta( $post_id, 'cpbpwc_product_builders_variation_pricing', $sanitized_builders );
			}

			// Save single AI clipart variation price (used for AI-generated elements).
			// Pro-only: on Free the stored value is left alone.
			if ( ! $pro_locked ) {
				if ( isset( $data['cpbpwc_ai_clipart_price'] ) && '' !== $data['cpbpwc_ai_clipart_price'] ) {
					$ai_price = is_numeric( $data['cpbpwc_ai_clipart_price'] ) ? (int) $data['cpbpwc_ai_clipart_price'] : 0;
					$ai_price = $ai_price < 0 ? 0 : $ai_price;
					update_post_meta( $post_id, 'cpbpwc_ai_clipart_variation_price', $ai_price );
				} else {
					delete_post_meta( $post_id, 'cpbpwc_ai_clipart_variation_price' );
				}
			}

			if ( ! $pro_locked ) {
				update_post_meta(
					$post_id,
					'cpbpwc_user_upload_bg_price_enabled',
					( isset( $data['cpbpwc_user_upload_bg_price_enabled'] ) && '1' === $data['cpbpwc_user_upload_bg_price_enabled'] ) ? '1' : '0'
				);
				update_post_meta(
					$post_id,
					'cpbpwc_user_upload_clipart_price_enabled',
					( isset( $data['cpbpwc_user_upload_clipart_price_enabled'] ) && '1' === $data['cpbpwc_user_upload_clipart_price_enabled'] ) ? '1' : '0'
				);

				$bg_price = ( isset( $data['cpbpwc_user_upload_bg_price'] ) && is_numeric( $data['cpbpwc_user_upload_bg_price'] ) )
					? max( 0, (float) $data['cpbpwc_user_upload_bg_price'] )
					: 0;
				update_post_meta( $post_id, 'cpbpwc_user_upload_bg_price', $bg_price );

				$clip_price = ( isset( $data['cpbpwc_user_upload_clipart_price'] ) && is_numeric( $data['cpbpwc_user_upload_clipart_price'] ) )
					? max( 0, (float) $data['cpbpwc_user_upload_clipart_price'] )
					: 0;
				update_post_meta( $post_id, 'cpbpwc_user_upload_clipart_price', $clip_price );
			}

			// Save per-canvas logo restriction areas (percent-based). Pro only:
			// on Free the editor is locked, so stored areas are left untouched.
			$restrictions_raw = isset( $data['cpbpwc_canvas_logo_restrictions'] ) ? $data['cpbpwc_canvas_logo_restrictions'] : array();
			$restrictions_out = array();
			if ( $pro_locked ) {
				$restrictions_raw = null;
			}
			if ( is_array( $restrictions_raw ) ) {
				foreach ( $restrictions_raw as $img_id => $json_val ) {
					$img_id = absint( $img_id );
					if ( ! $img_id ) {
						continue;
					}
					$decoded = array();
					if ( is_string( $json_val ) && '' !== $json_val ) {
						$decoded = json_decode( wp_unslash( $json_val ), true );
					} elseif ( is_array( $json_val ) ) {
						$decoded = $json_val;
					}
					if ( ! is_array( $decoded ) ) {
						continue;
					}
					$x = isset( $decoded['x'] ) ? floatval( $decoded['x'] ) : 0.0;
					$y = isset( $decoded['y'] ) ? floatval( $decoded['y'] ) : 0.0;
					$w = isset( $decoded['w'] ) ? floatval( $decoded['w'] ) : 100.0;
					$h = isset( $decoded['h'] ) ? floatval( $decoded['h'] ) : 100.0;
					$x = max( 0.0, min( 100.0, $x ) );
					$y = max( 0.0, min( 100.0, $y ) );
					$w = max( 1.0, min( 100.0, $w ) );
					$h = max( 1.0, min( 100.0, $h ) );
					if ( $x + $w > 100.0 ) {
						$w = 100.0 - $x;
					}
					if ( $y + $h > 100.0 ) {
						$h = 100.0 - $y;
					}
					$restrictions_out[ (string) $img_id ] = array(
						'x' => $x,
						'y' => $y,
						'w' => $w,
						'h' => $h,
					);
				}
			}
			if ( ! empty( $restrictions_out ) ) {
				update_post_meta( $post_id, 'cpbpwc_canvas_logo_restrictions', $restrictions_out );
			} elseif ( ! $pro_locked ) {
				delete_post_meta( $post_id, 'cpbpwc_canvas_logo_restrictions' );
			}
		} else {
			// enable_cpbpwc doubles as the on/off flag, so it must go; keep a copy of the configuration.
			$previous = get_post_meta( $post_id, 'enable_cpbpwc', true );
			if ( is_array( $previous ) && ! empty( $previous ) ) {
				update_post_meta( $post_id, '_cpbpwc_settings_while_disabled', $previous );
			}
			delete_post_meta( $post_id, 'enable_cpbpwc' );
		}
	}

	/**
	 * Gets variation pricing
	 */
	public function get_variations_pricing() {
		check_ajax_referer( 'cpbpwc_save_settings_nonce', 'security' );

		$post_id = intval( $_POST['post_id'] );
		$pricing = array();
		$pricing['images'] = cpbpwc_get_variation_pricing( 'images', $post_id );
		$pricing['builders'] = cpbpwc_get_variation_pricing( 'builders', $post_id );

		wp_send_json_success( $pricing );
	}
}

\CustomProductBuilderProWC\Admin::get_instance();
