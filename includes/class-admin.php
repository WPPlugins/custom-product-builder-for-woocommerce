<?php

namespace CustomProductBuilderWC;

final class Admin {


	private static $_instance;

	/**
	 * Gets Instance
	 */
	public static function get_instance() {
		if (self::$_instance == null ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	/**
	 * Init constructor
	 */
	public function __construct() {
		$this->add_actions();
	}

	/**
	 * Add Actions
	 */
	public function add_actions() {
		add_action('add_meta_boxes', array( $this, 'add_meta_box' ));
		add_action('save_post_product', array( $this, 'save_product' ), 10, 3);
		add_action('wp_ajax_cpbwc_save_settings', array( $this, 'ajax_save_settings' ));
		add_filter('plugin_action_links_custom-product-builder-for-woocommerce/custom-product-builder-for-wc.php', array( $this, 'add_plugin_link' ));
		add_filter('plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 4);
		\CustomProductBuilderWC\Scripts::load_admin_scripts();
	}

	/**
	 * Add Meta Boxes
	 */
	public function add_meta_box() {
		add_meta_box(
			'cpbwc-main-metabox',
			__('Custom Product Builder', 'cpbwc'),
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
		$is_enabled = cpbwc_is_enabled($product_id);
		$checked = ( $is_enabled ) ? 'checked' : '';
		$builder_type = get_post_meta( $product_id, '_cpbwc_builder_type', true ) ? get_post_meta( $product_id, '_cpbwc_builder_type', true ) : (
			get_post_meta( $product_id, 'cpbwc_builder_type', true ) ? get_post_meta( $product_id, 'cpbwc_builder_type', true ) : 'simple'
		);
		$hide_merge_image = '1';
		$hide_draw = '1';
		$hide_preview = '1';
		$hide_add_template = '1';
		$hide_add_textbox = '1';
		$hide_download = '1';
		$hide_reset = '1';
		
		wp_nonce_field('cpbwc_save_settings_nonce', 'cpbwc_nonce');
		?>
		<div class="cpb-admin-card">
			<div class="cpb-toggle-wrap">
				<span class="cpb-toggle-label"><?php esc_html_e('Enable Builder', 'cpbwc'); ?></span>
				<label class="cpb-switch">
					<input type="checkbox" id="enable_cpbwc_toggle" name="enable_cpbwc" value="1" <?php echo esc_attr( $checked ); ?> />
					<span class="cpb-slider"></span>
				</label>
			</div>

			<div id="cpb-configure-trigger" class="cpb-configure-btn" style="<?php echo $is_enabled ? '' : 'display:none;'; ?>">
				<span class="dashicons dashicons-admin-tools" style="font-size: 14px;"></span>
				<?php esc_html_e('Configure Designer', 'cpbwc'); ?>
			</div>

			<div style="margin-top: 15px; font-size: 11px; color: #718096; font-family: 'Poppins', sans-serif;">
				<a href="https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc" target="_blank" style="text-decoration: none; color: #3498db; display: flex; align-items: center;">
					<span class="dashicons dashicons-editor-help" style="font-size: 16px; margin-right: 4px;"></span> <?php esc_html_e('View Documentation', 'cpbwc'); ?>
				</a>
			</div>
		</div>

		<div id="cpb_config_modal" style="display:none; position: fixed; z-index: 99999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px);">
			<div class="cpb-modal-content cpb-wizard-modal">
				<div class="cpb-modal-header">
					<h2 id="cpb-wizard-title"><?php esc_html_e('Step 1: Choose Builder Type', 'cpbwc'); ?></h2>
					<span class="cpb-close-modal">&times;</span>
				</div>

				<div class="cpb-wizard-steps">
					<div class="cpb-wizard-step active" data-step="1">
						<span class="cpb-step-number">1</span>
						<span class="cpb-step-label"><?php esc_html_e('Builder Type', 'cpbwc'); ?></span>
					</div>
					<div class="cpb-wizard-step" data-step="2">
						<span class="cpb-step-number">2</span>
						<span class="cpb-step-label"><?php esc_html_e('Assets', 'cpbwc'); ?></span>
					</div>
					<div class="cpb-wizard-step" data-step="3">
						<span class="cpb-step-number">3</span>
						<span class="cpb-step-label"><?php esc_html_e('Button Controls', 'cpbwc'); ?></span>
					</div>
				</div>

				<div class="cpb-modal-body">
					<div class="cpb-wizard-content active" data-step="1">
						<div class="cpb-builder-options">
							<label class="cpb-builder-option selected">
								<input type="radio" name="cpbwc_builder_type" value="simple" checked>
								<div class="cpb-builder-card">
									<span class="dashicons dashicons-lightbulb"></span>
									<h3><?php esc_html_e('Simple Builder', 'cpbwc'); ?></h3>
									<p><?php esc_html_e('Basic design tools for quick customization. Perfect for simple products.', 'cpbwc'); ?></p>
								</div>
							</label>
							<div class="cpb-builder-option cpb-pro-option">
								<div class="cpb-builder-card">
									<span class="cpb-pro-badge">👑 PRO</span>
									<span class="dashicons dashicons-admin-tools"></span>
									<h3><?php esc_html_e('Advanced Builder', 'cpbwc'); ?></h3>
									<p><?php esc_html_e('Full suite of design tools including drawing, advanced text, and more.', 'cpbwc'); ?></p>
									<span class="cpb-pro-label"><?php esc_html_e('Premium Feature', 'cpbwc'); ?></span>

								</div>
							</div>
						</div>
					</div>

					<div class="cpb-wizard-content" data-step="2">
						<div class="cpb-modal-section">
							<h3><span class="dashicons dashicons-images-alt2"></span> <?php esc_html_e('Canvas Backgrounds', 'cpbwc'); ?></h3>
							<p style="font-size: 12px; color: #64748b; margin: 0 0 12px; font-style: italic;"><?php esc_html_e('Add images that act as the base frame (e.g. T-Shirt, Mug front).', 'cpbwc'); ?></p>
							<div class="cpb-images-container" id="cpb-canvas-list">
								<?php echo wp_kses( $this->render_image_grid('images', $product_id), $this->get_image_grid_allowed_html() ); ?>
								<div class="cpb-upload-placeholder cpbwc-upload-images" data-name="images">
									<span class="dashicons dashicons-cloud-upload"></span>
									<span style="font-size: 11px; margin-top: 5px; font-weight: 600;"><?php esc_html_e('Upload Canvas', 'cpbwc'); ?></span>
								</div>
							</div>
						</div>

						<div style="height: 1px; background: #f1f5f9; margin: 25px 0;"></div>

						<div class="cpb-modal-section">
							<h3><span class="dashicons dashicons-art"></span> <?php esc_html_e('Clipart & Elements', 'cpbwc'); ?></h3>
							<p style="font-size: 12px; color: #64748b; margin: 0 0 12px; font-style: italic;"><?php esc_html_e('Add images that customers can place and resize on top of the canvas.', 'cpbwc'); ?></p>
							<div class="cpb-images-container" id="cpb-builders-list">
								<?php echo wp_kses( $this->render_image_grid('builders', $product_id), $this->get_image_grid_allowed_html() ); ?>
								<div class="cpb-upload-placeholder cpbwc-upload-images" data-name="builders">
									<span class="dashicons dashicons-cloud-upload"></span>
									<span style="font-size: 11px; margin-top: 5px; font-weight: 600;"><?php esc_html_e('Upload Element', 'cpbwc'); ?></span>
								</div>
							</div>
						</div>

						<a href="https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=modal&utm_campaign=cpbwc" target="_blank" class="cpb-pro-info-static">
							 👑 <?php esc_html_e('PRO FEATURE: Unlock Buyer Image Uploads & Curved Text!', 'cpbwc'); ?>
						</a>
					</div>

					<div class="cpb-wizard-content" data-step="3">
						<div class="cpb-button-toggles">
							<div class="cpb-title-flex">
								<h3><?php esc_html_e('Frontend Button Controls', 'cpbwc'); ?></h3>
								<span class="cpb-pro-tag">PRO</span>
							</div>
							<p style="font-size: 12px; color: #64748b; margin: 0 0 18px;"><?php esc_html_e('Toggle which buttons are visible to customers on the product page.', 'cpbwc'); ?></p>
							
							<div class="cpb-toggle-list" style="position: relative;">
								<div class="cpb-toggle-item">
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-images-alt2"></span>
										<div>
											<strong><?php esc_html_e('Hide Merge Image Button', 'cpbwc'); ?></strong>
											<p><?php esc_html_e('Hides the merge/add clipart elements button', 'cpbwc'); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action is-pro-disabled">
										<span class="cpb-pro-tag-badge">PRO</span>
										<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_merge_image" value="1" <?php checked($hide_merge_image, '1'); ?>>
											<span class="cpb-slider"></span>
										</label>
									</div>
								</div>

								<div class="cpb-toggle-item">
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-art"></span>
										<div>
											<strong><?php esc_html_e('Hide Draw Button', 'cpbwc'); ?></strong>
											<p><?php esc_html_e('Hides the freehand drawing button', 'cpbwc'); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action is-pro-disabled">
										<span class="cpb-pro-tag-badge">PRO</span>
										<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_draw" value="1" <?php checked($hide_draw, '1'); ?>>
											<span class="cpb-slider"></span>
										</label>
									</div>
								</div>

								<div class="cpb-toggle-item">
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-visibility"></span>
										<div>
											<strong><?php esc_html_e('Hide Preview Button', 'cpbwc'); ?></strong>
											<p><?php esc_html_e('Hides the design preview button', 'cpbwc'); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action is-pro-disabled">
										<span class="cpb-pro-tag-badge">PRO</span>
										<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_preview" value="1" <?php checked($hide_preview, '1'); ?>>
											<span class="cpb-slider"></span>
										</label>
									</div>
								</div>

								<div class="cpb-toggle-item">
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-format-image"></span>
										<div>
											<strong><?php esc_html_e('Hide Add Template Button', 'cpbwc'); ?></strong>
											<p><?php esc_html_e('Hides the custom image upload button', 'cpbwc'); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action is-pro-disabled">
										<span class="cpb-pro-tag-badge">PRO</span>
										<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_add_template" value="1" <?php checked($hide_add_template, '1'); ?>>
											<span class="cpb-slider"></span>
										</label>
									</div>
								</div>

								<div class="cpb-toggle-item">
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-editor-textcolor"></span>
										<div>
											<strong><?php esc_html_e('Hide Add TextBox Button', 'cpbwc'); ?></strong>
											<p><?php esc_html_e('Hides the custom text addition button', 'cpbwc'); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action is-pro-disabled">
										<span class="cpb-pro-tag-badge">PRO</span>
										<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_add_textbox" value="1" <?php checked($hide_add_textbox, '1'); ?>>
											<span class="cpb-slider"></span>
										</label>
									</div>
								</div>

								<div class="cpb-toggle-item">
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-download"></span>
										<div>
											<strong><?php esc_html_e('Hide Download Image Button', 'cpbwc'); ?></strong>
											<p><?php esc_html_e('Hides the design download button', 'cpbwc'); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action is-pro-disabled">
										<span class="cpb-pro-tag-badge">PRO</span>
										<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_download" value="1" <?php checked($hide_download, '1'); ?>>
											<span class="cpb-slider"></span>
										</label>
									</div>
								</div>

								<div class="cpb-toggle-item">
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-image-rotate"></span>
										<div>
											<strong><?php esc_html_e('Hide Reset Button', 'cpbwc'); ?></strong>
											<p><?php esc_html_e('Hides the design reset button', 'cpbwc'); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action is-pro-disabled">
										<span class="cpb-pro-tag-badge">PRO</span>
										<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_reset" value="1" <?php checked($hide_reset, '1'); ?>>
											<span class="cpb-slider"></span>
										</label>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="cpb-modal-footer cpb-wizard-footer">
					<button type="button" class="button cpb-prev-step" style="display:none;">
						<?php esc_html_e('Previous', 'cpbwc'); ?>
					</button>
					<button type="button" class="button button-primary cpb-next-step">
						<?php esc_html_e('Next', 'cpbwc'); ?>
					</button>
					<button type="button" class="button button-primary cpb-done-btn cpb-close-modal" style="display:none;">
						<?php esc_html_e('Done', 'cpbwc'); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Allowed HTML for image grid output
	 */
	private function get_image_grid_allowed_html() {
		return array(
			'div'  => array( 'class' => array() ),
			'img'  => array( 'src' => array() ),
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
			),
		);
	}

	/**
	 * Render Image Grid
	 */
	public function render_image_grid( $category, $product_id = '' ) {
		$product_images = cpbwc_get_product_images($category, $product_id);
		$content = '';

		if ($product_images) {
			foreach ($product_images as $value) {
				$url = wp_get_attachment_image_url($value, 'thumbnail');
				$url = $url ? esc_url($url) : '';
				$value = absint($value);
				$category = sanitize_key($category);
				$content .= "
                    <div class='cpb-image-item image-{$value}'>
                        <img src='{$url}' />
                        <input type='hidden' name='cpbwc_uploaded_product_{$category}[]' value='{$value}'>
                        <span class='cpb-remove-img remove' data-id='{$value}' data-name='{$category}'>&times;</span>
                    </div>";
			}
		}
		return $content;
	}

	/**
	 * Saves/ Updates product settings
	 */
	public function save_product( $post_id, $post, $update ) {

		if ( isset( $_POST['enable_cpbwc'] ) ) {

			// Verify nonce
			if ( ! isset( $_POST['cpbwc_nonce'] ) || ! wp_verify_nonce( $_POST['cpbwc_nonce'], 'cpbwc_save_settings_nonce' ) ) {
				wp_die( esc_html__( 'Security check failed. Please try again.', 'cpbwc' ) );
			}
			
			$enable = sanitize_text_field($_POST['enable_cpbwc'] );
			$product_images = isset( $_POST['cpbwc_uploaded_product_images'] ) && is_array( $_POST['cpbwc_uploaded_product_images'] ) ? cpbwc_sanitize_array( $_POST['cpbwc_uploaded_product_images'] ) : array();
			$builder_images = isset( $_POST['cpbwc_uploaded_product_builders'] ) && is_array( $_POST['cpbwc_uploaded_product_builders'] ) ? cpbwc_sanitize_array( $_POST['cpbwc_uploaded_product_builders'] ) : array();

			// Backward compatibility 
			$old_enabled_id = get_option('enable_cpbwc');

			if ( ( int ) $old_enabled_id === ( int ) $post_id ) {
				if ( empty( $product_images ) ) {
					$product_images = get_option('cpbwc_product_images', array() );
					$product_images = is_array($product_images) ? $product_images : array();
				}

				if ( empty( $builder_images ) ) {
					$builder_images = get_option('cpbwc_product_builders', array() );
					$builder_images = is_array($builder_images) ? $builder_images : array();
				}
			}

			$builder_type = 'simple';        

			$hide_merge_image = isset($_POST['cpbwc_hide_merge_image']) ? '1' : '0';
			$hide_draw = isset($_POST['cpbwc_hide_draw']) ? '1' : '0';
			$hide_preview = isset($_POST['cpbwc_hide_preview']) ? '1' : '0';
			$hide_add_template = isset($_POST['cpbwc_hide_add_template']) ? '1' : '0';
			$hide_add_textbox = isset($_POST['cpbwc_hide_add_textbox']) ? '1' : '0';
			$hide_download = isset($_POST['cpbwc_hide_download']) ? '1' : '0';
			$hide_reset = isset($_POST['cpbwc_hide_reset']) ? '1' : '0';

			if ($enable == '1' ) {
				update_post_meta($post_id, '_enable_cpbwc', 'yes');
				update_post_meta($post_id, '_cpbwc_product_images', $product_images);
				update_post_meta($post_id, '_cpbwc_product_builders', $builder_images);
				update_post_meta($post_id, '_cpbwc_builder_type', $builder_type);
				update_post_meta($post_id, '_cpbwc_hide_merge_image', $hide_merge_image);
				update_post_meta($post_id, '_cpbwc_hide_draw', $hide_draw);
				update_post_meta($post_id, '_cpbwc_hide_preview', $hide_preview);
				update_post_meta($post_id, '_cpbwc_hide_add_template', $hide_add_template);
				update_post_meta($post_id, '_cpbwc_hide_add_textbox', $hide_add_textbox);
				update_post_meta($post_id, '_cpbwc_hide_download', $hide_download);
				update_post_meta($post_id, '_cpbwc_hide_reset', $hide_reset);
				if ((int) get_option('enable_cpbwc') === (int) $post_id ) {
					delete_option('enable_cpbwc');
					delete_option('cpbwc_product_images');
					delete_option('cpbwc_product_builders');
				}
			}
		} else {
			update_post_meta($post_id, '_enable_cpbwc', 'no');
		}
	}

	/**
	 * AJAX Save Settings
	 */
	public function ajax_save_settings() {

		check_ajax_referer('cpbwc_save_settings_nonce', 'security');

		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;

		if (! $post_id ) {
			wp_send_json_error(array( 'message' => __('Invalid Post ID', 'cpbwc') ));
		}

		$enable = isset($_POST['enable_cpbwc']) && $_POST['enable_cpbwc'] === '1' ? '1' : '0';
		$product_images = isset($_POST['cpbwc_uploaded_product_images']) && is_array($_POST['cpbwc_uploaded_product_images']) ? cpbwc_sanitize_array($_POST['cpbwc_uploaded_product_images']) : array();
		$builder_images = isset($_POST['cpbwc_uploaded_product_builders']) && is_array($_POST['cpbwc_uploaded_product_builders']) ? cpbwc_sanitize_array($_POST['cpbwc_uploaded_product_builders']) : array();

		// Backward compatibility
		$old_enabled_id = get_option('enable_cpbwc');

		if ((int) $old_enabled_id === (int) $post_id ) {
			if (empty($product_images) ) {
				$product_images = get_option('cpbwc_product_images', array());
				$product_images = is_array($product_images) ? $product_images : array();
			}

			if (empty($builder_images) ) {
				$builder_images = get_option('cpbwc_product_builders', array());
				$builder_images = is_array($builder_images) ? $builder_images : array();
			}
		}

		$builder_type = 'simple';
		
		$hide_merge_image = isset($_POST['cpbwc_hide_merge_image']) && $_POST['cpbwc_hide_merge_image'] === '1' ? '1' : '0';
		$hide_draw = isset($_POST['cpbwc_hide_draw']) && $_POST['cpbwc_hide_draw'] === '1' ? '1' : '0';
		$hide_preview = isset($_POST['cpbwc_hide_preview']) && $_POST['cpbwc_hide_preview'] === '1' ? '1' : '0';
		$hide_add_template = isset($_POST['cpbwc_hide_add_template']) && $_POST['cpbwc_hide_add_template'] === '1' ? '1' : '0';
		$hide_add_textbox = isset($_POST['cpbwc_hide_add_textbox']) && $_POST['cpbwc_hide_add_textbox'] === '1' ? '1' : '0';
		$hide_download = isset($_POST['cpbwc_hide_download']) && $_POST['cpbwc_hide_download'] === '1' ? '1' : '0';
		$hide_reset = isset($_POST['cpbwc_hide_reset']) && $_POST['cpbwc_hide_reset'] === '1' ? '1' : '0';

		if ($enable == '1' ) {
			update_post_meta($post_id, '_enable_cpbwc', 'yes');
			update_post_meta($post_id, '_cpbwc_product_images', $product_images);
			update_post_meta($post_id, '_cpbwc_product_builders', $builder_images);
			update_post_meta($post_id, '_cpbwc_builder_type', $builder_type);
			update_post_meta($post_id, '_cpbwc_hide_merge_image', $hide_merge_image);
			update_post_meta($post_id, '_cpbwc_hide_draw', $hide_draw);
			update_post_meta($post_id, '_cpbwc_hide_preview', $hide_preview);
			update_post_meta($post_id, '_cpbwc_hide_add_template', $hide_add_template);
			update_post_meta($post_id, '_cpbwc_hide_add_textbox', $hide_add_textbox);
			update_post_meta($post_id, '_cpbwc_hide_download', $hide_download);
			update_post_meta($post_id, '_cpbwc_hide_reset', $hide_reset);

			if ((int) get_option('enable_cpbwc') === (int) $post_id ) {
				delete_option('enable_cpbwc');
				delete_option('cpbwc_product_images');
				delete_option('cpbwc_product_builders');
			}
		} else {
			update_post_meta($post_id, '_enable_cpbwc', 'no');
		}

		wp_send_json_success(array( 'message' => __('Settings saved successfully!', 'cpbwc') ));
	}

	/**
	 * Adds row on Plugin page
	 */
	public function plugin_row_meta( $plugin_meta, $plugin_file, $plugin_data, $status ) {

		if (isset($plugin_data['slug']) && $plugin_data['slug'] == 'custom-product-builder-for-woocommerce' ) {
			$plugin_meta[] = sprintf(
				'<a href="%s" style="color: blue; font-weight: bold" target="_blank">%s</a>',
				esc_url('https://cpbw.coderpress.co/shop/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc'),
				__('Demo')
			);
			$plugin_meta[] = sprintf(
				'<a href="%s" style="color: red; font-weight: bold" target="_blank">%s</a>',
				esc_url('https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc'),
				__('How to setup❓')
			);
		}

		return $plugin_meta;
	}

	/**
	 * Add Plugin Link
	 */
	public function add_plugin_link( $links ) {

		$links['a_upgrade-to-pro'] = sprintf(
			'<a href="%s" style="color: #00a32a; font-weight: bold" target="_blank">%s</a>',
			esc_url('https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc'),
			__('Upgrade to Pro')
		);

		return $links;
	}
}

\CustomProductBuilderWC\Admin::get_instance();