<?php
/**
 * Product edit screen — builder metabox and configuration wizard.
 *
 * @package CustomProductBuilderProWC
 *
 * @var \CustomProductBuilderProWC\Admin $cpbpwc_admin
 */

defined( 'ABSPATH' ) || exit;

use CustomProductBuilderProWC\Builder_Features;

$cpb_toolkit_admin_url   = admin_url( 'admin.php?page=cpbpwc-toolkit' );
$cpb_has_builder_modules = ! empty( $active_builder_modules ) && is_array( $active_builder_modules );

?>
		<div class="cpb-admin-card">
			<div class="cpb-toggle-wrap">
				<span class="cpb-toggle-label"><?php esc_html_e( 'Enable Builder', 'cpbpwc' ); ?></span>
				<label class="cpb-switch">
					<input type="checkbox" id="enable_cpbpwc_toggle" name="enable_cpbpwc" value="1" <?php echo esc_attr( $checked ); ?> />
					<span class="cpb-slider"></span>
				</label>
			</div>

			<div id="cpb-configure-trigger" class="cpb-configure-btn" style="<?php echo $is_enabled ? '' : 'display:none;'; ?>">
				<span class="dashicons dashicons-admin-tools" style="font-size: 14px;"></span>
				<?php esc_html_e( 'Configure Designer', 'cpbpwc' ); ?>
			</div>

			<div style="margin-top: 15px; font-size: 11px; color: #718096;">
				<a href="https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=product-page&utm_campaign=view-documentation" target="_blank" style="text-decoration: none; color: #887cfd; display: flex; font-family: 'poppins', sans-serif;">
					<span class="dashicons dashicons-editor-help" style="font-size: 16px; margin-right: 4px;"></span> <?php esc_html_e( 'View Documentation', 'cpbpwc' ); ?>
				</a>
			</div>
		</div>

		<div id="cpb_config_modal" class="cpb-modal-overlay is-hidden">
			<div class="cpb-modal-content cpb-wizard-modal">
				<div class="cpb-modal-header">
					<h2 id="cpb-wizard-title"><?php esc_html_e( 'Step 1: Choose Builder Template', 'cpbpwc' ); ?></h2>
					<span class="cpb-close-modal">&times;</span>
				</div>

				<div class="cpb-wizard-steps">
					<div class="cpb-wizard-step active" data-step="1">
						<span class="cpb-step-number">1</span>
						<span class="cpb-step-label"><?php esc_html_e( 'Builder Template', 'cpbpwc' ); ?></span>
					</div>
					<div class="cpb-wizard-step" data-step="2">
						<span class="cpb-step-number">2</span>
						<span class="cpb-step-label"><?php esc_html_e( 'Assets', 'cpbpwc' ); ?></span>
					</div>
					<div class="cpb-wizard-step" data-step="3">
						<span class="cpb-step-number">3</span>
						<span class="cpb-step-label"><?php esc_html_e( 'Configure Builder', 'cpbpwc' ); ?></span>
					</div>
				</div>

				<div class="cpb-modal-body">
					<div class="cpb-wizard-content active" data-step="1">
						<div class="cpb-builder-options">
							<label class="cpb-builder-option <?php echo ( 'simple' === $builder_type ) ? 'selected' : ''; ?>">
								<input type="radio" name="cpbpwc_builder_type" value="simple" <?php checked( $builder_type, 'simple' ); ?>>
								<div class="cpb-builder-card">
									<?php if ( $simple_gif_url ) : ?>
										<img
											class="cpb-builder-type-gif"
											src="<?php echo esc_url( $simple_gif_url ); ?>"
											alt=""
											aria-hidden="true"
										/>
									<?php endif; ?>
									<span class="dashicons dashicons-lightbulb"></span>
									<h3><?php esc_html_e( 'Simple Builder', 'cpbpwc' ); ?></h3>
									<p><?php esc_html_e( 'Simple builder, native experience, Fast, clean, and theme-friendly.', 'cpbpwc' ); ?></p>
								</div>
							</label>
							<?php $cpbpwc_advance_locked = function_exists( 'cpbpwc_is_advance_builder_allowed' ) && ! cpbpwc_is_advance_builder_allowed(); ?>
							<label class="cpb-builder-option <?php echo ( 'advance' === $builder_type ) ? 'selected' : ''; ?><?php echo $cpbpwc_advance_locked ? ' is-pro-locked' : ''; ?>"<?php echo $cpbpwc_advance_locked ? ' aria-disabled="true"' : ''; ?>>
								<input type="radio" name="cpbpwc_builder_type" value="advance" <?php checked( $builder_type, 'advance' ); ?><?php disabled( $cpbpwc_advance_locked ); ?>>
								<?php if ( $cpbpwc_advance_locked ) : ?>
									<span class="cpb-pro-badge cpb-builder-pro-badge" aria-label="<?php esc_attr_e( 'Pro feature', 'cpbpwc' ); ?>"><?php esc_html_e( 'PRO', 'cpbpwc' ); ?></span>
								<?php endif; ?>
								<div class="cpb-builder-card">
									<?php if ( $advanced_gif_url ) : ?>
										<img
											class="cpb-advanced-builder-type-gif"
											src="<?php echo esc_url( $advanced_gif_url ); ?>"
											alt=""
											aria-hidden="true"
										/>
									<?php endif; ?>
									<span class="dashicons dashicons-admin-tools"></span>
									<h3><?php esc_html_e( 'Advanced Builder', 'cpbpwc' ); ?></h3>
									<p><?php esc_html_e( 'Design your products on a visual canvas.', 'cpbpwc' ); ?></p>
								</div>
							</label>
						</div>
					</div>

					<div class="cpb-wizard-content" data-step="2">
						<div class="cpb-modal-section">
							<h3><span class="dashicons dashicons-images-alt2"></span> <?php esc_html_e( 'Canvas Backgrounds', 'cpbpwc' ); ?></h3>
							<p style="font-size: 12px; color: #64748b; margin: 0 0 12px; font-style: italic;"><?php esc_html_e( 'Add a canvas, then use Manage views to label each side (Front, Back, Left, Right, etc.) and assign an image for each. The first view is shown as the thumbnail here.', 'cpbpwc' ); ?></p>
							<div class="cpb-images-container" id="cpb-canvas-list">
								<?php echo wp_kses( $cpbpwc_admin->render_image_grid( 'images', $product_id ), $cpbpwc_admin->get_image_grid_allowed_html() ); ?>
								<div class="cpb-upload-placeholder cpbpwc-upload-images" data-name="images">
									<span class="dashicons dashicons-cloud-upload"></span>
									<span style="font-size: 11px; margin-top: 5px; font-weight: 600;"><?php esc_html_e( 'Upload Canvas', 'cpbpwc' ); ?></span>
								</div>
							</div>
						</div>

						<div style="height: 1px; background: #f1f5f9; margin: 25px 0;"></div>

						<div class="cpb-modal-section">
							<h3><span class="dashicons dashicons-art"></span> <?php esc_html_e( 'Clipart & Elements', 'cpbpwc' ); ?></h3>
							<p style="font-size: 12px; color: #64748b; margin: 0 0 12px; font-style: italic;"><?php esc_html_e( 'Add images that customers can place and resize on top of the canvas.', 'cpbpwc' ); ?></p>
							<p class="cpb-variation-pricing-hint" style="font-size: 12px; color: #64748b; margin: 0 0 12px;"><?php esc_html_e( 'Per-variation prices add to the product base price (WooCommerce regular price). If you set three variations at $30 each on a $35 product, the live total reflects base plus selected add-ons—not $30 alone.', 'cpbpwc' ); ?></p>
							<div class="cpb-images-container" id="cpb-builders-list">
								<div class="cpb-image-item-with-price cpb-ai-clipart-price-box">
									<div class="cpb-upload-placeholder">
										<img src="<?php echo esc_url( cpbpwc_get_plugin_image_url( 'ai-image-generation' ) ); ?>" alt="" class="cpb-ai-creative-icon" />
										<span class="cpb-ai-creative-label"><?php esc_html_e( 'AI Generated', 'cpbpwc' ); ?></span>
									</div>
									<span class="cpb-asset-price-wrap">
										<span class="cpb-variation-heading"><?php esc_html_e( 'Set AI Price', 'cpbpwc' ); ?></span>
										<input type="number"
											class="cpbpwc-variation-price cpb-asset-price-field"
											name="cpbpwc_ai_clipart_price"
											value="<?php echo esc_attr( $ai_clipart_price ); ?>"
											placeholder="<?php esc_attr_e( 'Price (0)', 'cpbpwc' ); ?>"
											min="0"
											step="1">
									</span>
								</div>
								<?php echo wp_kses( $cpbpwc_admin->render_image_grid( 'builders', $product_id ), $cpbpwc_admin->get_image_grid_allowed_html() ); ?>
								<div class="cpb-upload-placeholder cpbpwc-upload-images" data-name="builders">
									<span class="dashicons dashicons-cloud-upload"></span>
									<span style="font-size: 11px; margin-top: 5px; font-weight: 600;"><?php esc_html_e( 'Upload Element', 'cpbpwc' ); ?></span>
								</div>
							</div>
						</div>
					</div>

					<div class="cpb-wizard-content cpb-wizard-content-advanced" data-step="3">
						<div class="cpb-button-toggles">
							<div class="cpb-title-flex">
								<h3><?php esc_html_e( 'Configure Builder Features', 'cpbpwc' ); ?></h3>
							</div>
							<p style="font-size: 12px; color: #64748b; margin: 0 0 18px;"><?php esc_html_e( 'Set Global, Individual, or Disable for each builder module on this product.', 'cpbpwc' ); ?></p>

							<div
								id="cpb-toolkit-empty-notice"
								class="cpb-toolkit-empty-notice"
								role="alert"
								<?php echo $cpb_has_builder_modules ? 'hidden' : ''; ?>
							>
								<span class="cpb-toolkit-empty-notice__icon dashicons dashicons-warning" aria-hidden="true"></span>
								<div class="cpb-toolkit-empty-notice__body">
									<strong><?php esc_html_e( 'No builder modules enabled', 'cpbpwc' ); ?></strong>
									<p><?php esc_html_e( 'Turn on at least one module in Toolkit before you can configure builder features for this product.', 'cpbpwc' ); ?></p>
									<a class="cpb-toolkit-empty-notice__link" href="<?php echo esc_url( $cpb_toolkit_admin_url ); ?>" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'Open Toolkit settings', 'cpbpwc' ); ?>
										<span aria-hidden="true">→</span>
									</a>
								</div>
							</div>

							<div class="cpb-toggle-list">
								<div class="cpb-toggle-item" data-builder-feature="add_image"<?php echo in_array( 'add_image', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-images-alt2"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'add_image', 'title' ) ); ?></strong>
											<input type="text" name="cpbpwc_label_merge" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( $label_merge ); ?>" style="<?php echo ( '1' == $add_image ) ? '' : 'display:none;'; ?>">
											<p><?php echo esc_html( Builder_Features::get_feature_label( 'add_image', 'description' ) ); ?></p>
											<div class="cpb-toggle-child-settings cpb-clipart-child-settings cpb-nested-settings-box" style="<?php echo ( '1' == $add_image ) ? '' : 'display:none;'; ?>">
												<?php
												echo wp_kses(
													$cpbpwc_admin->render_custom_price_panel(
														array(
															'enabled'         => $user_upload_clipart_price_enabled,
															'price'           => $user_upload_clipart_price,
															'enable_name'     => 'cpbpwc_user_upload_clipart_price_enabled',
															'price_name'      => 'cpbpwc_user_upload_clipart_price',
															'fields_id'       => 'cpb-clipart-custom-price-fields',
															'currency_symbol' => $cpb_currency_symbol,
															'extra_class'     => 'cpb-panel--in-group',
														)
													),
													$cpbpwc_admin->get_custom_price_panel_allowed_html()
												);
												?>
												<?php
												echo wp_kses(
													$cpbpwc_admin->render_limit_panel(
														array(
															'enabled'     => $clipart_image_limit_enabled,
															'limit'       => $clipart_image_limit,
															'enable_name' => 'cpbpwc_clipart_image_limit_enabled',
															'limit_name'  => 'cpbpwc_clipart_image_limit',
															'fields_id'   => 'cpb-clipart-image-limit-fields',
															'title'       => __( 'Image Limit', 'cpbpwc' ),
															'description' => __( 'Maximum clipart images a customer can add.', 'cpbpwc' ),
															'extra_class' => 'cpb-panel--in-group',
														)
													),
													$cpbpwc_admin->get_custom_price_panel_allowed_html()
												);
												?>
												<div class="cpb-text-option-row">
													<div class="cpb-text-option-head">
														<span class="cpb-text-option-label"><?php esc_html_e( 'Allow Remove Background', 'cpbpwc' ); ?></span>
														<label class="cpb-switch cpb-switch-sm">
															<input type="hidden" name="cpbpwc_remove_background_clipart" value="0" />
															<input type="checkbox" name="cpbpwc_remove_background_clipart" value="1" <?php checked( $remove_background_clipart, '1' ); ?> />
															<span class="cpb-slider"></span>
														</label>
													</div>
													<p class="cpb-text-option-desc">
														<?php esc_html_e( 'Let customers remove the background from uploaded clipart images.', 'cpbpwc' ); ?>
													</p>
												</div>
											</div>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'add_image', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_add_image" value="<?php echo esc_attr( $add_image ); ?>" class="cpb-feature-enabled-input" data-feature="add_image" />
									</div>
								</div>

								<div class="cpb-toggle-item" data-builder-feature="draw"<?php echo in_array( 'draw', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-art"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'draw', 'title' ) ); ?></strong>
											<input type="text" name="cpbpwc_label_draw" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( $label_draw ); ?>" style="<?php echo ( '1' == $draw ) ? '' : 'display:none;'; ?>">
											<p><?php echo esc_html( Builder_Features::get_feature_label( 'draw', 'description' ) ); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'draw', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_draw" value="<?php echo esc_attr( $draw ); ?>" class="cpb-feature-enabled-input" data-feature="draw" />
									</div>
								</div>

								<div class="cpb-toggle-item" data-builder-feature="add_background_image"<?php echo in_array( 'add_background_image', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-format-image"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'add_background_image', 'title' ) ); ?></strong>
											<input type="text" name="cpbpwc_label_add_background" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( $label_add_background ); ?>" style="<?php echo ( '1' == $add_background_image ) ? '' : 'display:none;'; ?>">
											<p><?php echo esc_html( Builder_Features::get_feature_label( 'add_background_image', 'description' ) ); ?></p>
											<div class="cpb-toggle-child-settings cpb-templates-child-settings cpb-nested-settings-box" style="<?php echo ( '1' == $add_background_image ) ? '' : 'display:none;'; ?>">
												<?php
												echo wp_kses(
													$cpbpwc_admin->render_custom_price_panel(
														array(
															'enabled'         => $user_upload_bg_price_enabled,
															'price'           => $user_upload_bg_price,
															'enable_name'     => 'cpbpwc_user_upload_bg_price_enabled',
															'price_name'      => 'cpbpwc_user_upload_bg_price',
															'fields_id'       => 'cpb-templates-custom-price-fields',
															'currency_symbol' => $cpb_currency_symbol,
															'extra_class'     => 'cpb-panel--in-group',
														)
													),
													$cpbpwc_admin->get_custom_price_panel_allowed_html()
												);
												?>
												<div class="cpb-text-option-row">
													<div class="cpb-text-option-head">
														<span class="cpb-text-option-label"><?php esc_html_e( 'Allow Remove Background', 'cpbpwc' ); ?></span>
														<label class="cpb-switch cpb-switch-sm">
															<input type="hidden" name="cpbpwc_remove_background" value="0" />
															<input type="checkbox" name="cpbpwc_remove_background" value="1" <?php checked( $remove_background, '1' ); ?> />
															<span class="cpb-slider"></span>
														</label>
													</div>
													<p class="cpb-text-option-desc">
														<?php esc_html_e( 'Let customers remove the background from uploaded template images.', 'cpbpwc' ); ?>
													</p>
												</div>
											</div>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'add_background_image', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_add_background_image" value="<?php echo esc_attr( $add_background_image ); ?>" class="cpb-feature-enabled-input" data-feature="add_background_image" />
									</div>
								</div>

								<div class="cpb-toggle-item" data-builder-feature="preview"<?php echo in_array( 'preview', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-visibility"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'preview', 'title' ) ); ?></strong>
											<input type="text" name="cpbpwc_label_preview" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( $label_preview ); ?>" style="<?php echo ( '1' == $preview ) ? '' : 'display:none;'; ?>">
											<p><?php echo esc_html( Builder_Features::get_feature_label( 'preview', 'description' ) ); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'preview', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_preview" value="<?php echo esc_attr( $preview ); ?>" class="cpb-feature-enabled-input" data-feature="preview" />
									</div>
								</div>

								<div class="cpb-toggle-item" data-builder-feature="download_image"<?php echo in_array( 'download_image', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-download"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'download_image', 'title' ) ); ?></strong>
											<input type="text" name="cpbpwc_label_download" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( $label_download ); ?>" style="<?php echo ( '1' == $download_image ) ? '' : 'display:none;'; ?>">
											<p><?php echo esc_html( Builder_Features::get_feature_label( 'download_image', 'description' ) ); ?></p>
											<div class="cpb-toggle-child-settings cpb-download-child-settings cpb-nested-settings-box" style="<?php echo ( '1' == $download_image ) ? '' : 'display:none;'; ?>">
												<div class="cpb-text-option-row">
													<div class="cpb-text-option-head">
														<span class="cpb-text-option-label"><?php esc_html_e( 'Print-ready Export', 'cpbpwc' ); ?></span>
														<label class="cpb-switch cpb-switch-sm">
															<input type="checkbox" name="cpbpwc_print_export" value="1" class="cpb-print-export-toggle" data-target="cpb-print-export-fields" <?php checked( $print_export, '1' ); ?>>
															<span class="cpb-slider"></span>
														</label>
													</div>
													<p class="cpb-text-option-desc">
														<?php esc_html_e( 'Export at exact physical size (1:1) for printers. Use with shaped PNG canvases for cupcakes, pies, cookies, etc.', 'cpbpwc' ); ?>
													</p>
												</div>
												<div id="cpb-print-export-fields" class="cpb-print-export-fields" style="<?php echo ( '1' === $print_export ) ? '' : 'display:none;'; ?>">
													<div class="cpb-print-export-grid">
														<label>
															<span><?php esc_html_e( 'Unit', 'cpbpwc' ); ?></span>
															<select name="cpbpwc_print_unit">
																<option value="mm" <?php selected( $print_unit, 'mm' ); ?>><?php esc_html_e( 'Millimeters (mm)', 'cpbpwc' ); ?></option>
																<option value="in" <?php selected( $print_unit, 'in' ); ?>><?php esc_html_e( 'Inches (in)', 'cpbpwc' ); ?></option>
															</select>
														</label>
														<label>
															<span><?php esc_html_e( 'Width', 'cpbpwc' ); ?></span>
															<input type="number" name="cpbpwc_print_width" min="1" max="500" step="0.1" value="<?php echo esc_attr( (string) $print_width ); ?>" />
														</label>
														<label>
															<span><?php esc_html_e( 'Height', 'cpbpwc' ); ?></span>
															<input type="number" name="cpbpwc_print_height" min="1" max="500" step="0.1" value="<?php echo esc_attr( (string) $print_height ); ?>" />
														</label>
														<label>
															<span><?php esc_html_e( 'DPI', 'cpbpwc' ); ?></span>
															<input type="number" name="cpbpwc_print_dpi" min="72" max="600" step="1" value="<?php echo esc_attr( (string) $print_dpi ); ?>" />
														</label>
													</div>
													<div class="cpb-text-option-row" style="margin-top:10px;">
														<div class="cpb-text-option-head">
															<span class="cpb-text-option-label"><?php esc_html_e( 'Download as PDF', 'cpbpwc' ); ?></span>
															<label class="cpb-switch cpb-switch-sm">
																<input type="checkbox" name="cpbpwc_print_pdf" value="1" <?php checked( $print_pdf, '1' ); ?>>
																<span class="cpb-slider"></span>
															</label>
														</div>
														<p class="cpb-text-option-desc">
															<?php esc_html_e( 'If on, customers get a PDF page matching the print size (no resize needed). If off, they get a high-resolution PNG at the same pixel size.', 'cpbpwc' ); ?>
														</p>
													</div>
													<div class="cpb-text-option-row" style="margin-top:10px;">
														<div class="cpb-text-option-head">
															<span class="cpb-text-option-label"><?php esc_html_e( 'Exclude product mockup', 'cpbpwc' ); ?></span>
															<label class="cpb-switch cpb-switch-sm">
																<input type="checkbox" name="cpbpwc_print_without_mockup" value="1" <?php checked( isset( $print_without_mockup ) ? $print_without_mockup : '0', '1' ); ?>>
																<span class="cpb-slider"></span>
															</label>
														</div>
														<p class="cpb-text-option-desc">
															<?php esc_html_e( 'Export only the customer design (clipart, text, drawings) — without the product template/mockup. Use for print files (e.g. cupcake toppers).', 'cpbpwc' ); ?>
														</p>
													</div>
													<div class="cpb-text-option-row" style="margin-top:10px;">
														<div class="cpb-text-option-head">
															<span class="cpb-text-option-label"><?php esc_html_e( 'Transparent background (PNG)', 'cpbpwc' ); ?></span>
															<label class="cpb-switch cpb-switch-sm">
																<input type="checkbox" name="cpbpwc_print_transparent" value="1" <?php checked( isset( $print_transparent ) ? $print_transparent : '0', '1' ); ?>>
																<span class="cpb-slider"></span>
															</label>
														</div>
														<p class="cpb-text-option-desc">
															<?php esc_html_e( 'Download a PNG with no white background, so white artwork stays visible (e.g. prints for dark garments). Always a PNG, even when Download as PDF is on. Best with Exclude product mockup.', 'cpbpwc' ); ?>
														</p>
													</div>
												</div>
											</div>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'download_image', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_download_image" value="<?php echo esc_attr( $download_image ); ?>" class="cpb-feature-enabled-input" data-feature="download_image" />
									</div>
								</div>

								<div class="cpb-toggle-item" data-builder-feature="reset"<?php echo in_array( 'reset', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-image-rotate"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'reset', 'title' ) ); ?></strong>
											<input type="text" name="cpbpwc_label_reset" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( $label_reset ); ?>" style="<?php echo ( '1' == $reset ) ? '' : 'display:none;'; ?>">
											<p><?php echo esc_html( Builder_Features::get_feature_label( 'reset', 'description' ) ); ?></p>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'reset', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_reset" value="<?php echo esc_attr( $reset ); ?>" class="cpb-feature-enabled-input" data-feature="reset" />
									</div>
								</div>

								<div class="cpb-toggle-item" data-builder-feature="add_text"<?php echo in_array( 'add_text', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-editor-textcolor"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'add_text', 'title' ) ); ?></strong>
											<input type="text" name="cpbpwc_label_add_text" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( $label_add_text ); ?>" style="<?php echo ( '1' == $add_text ) ? '' : 'display:none;'; ?>">
											<p>
												<?php
												echo wp_kses_post(
													sprintf(
														/* translators: %s: Toolkit Custom Text settings URL. */
														__(
															'Custom text on the product. Manage <a href="%s" target="_blank" rel="noopener noreferrer">font families</a> in Toolkit → Custom Text.',
															'cpbpwc'
														),
														esc_url( admin_url( 'admin.php?page=cpbpwc-toolkit#/addon/add_text' ) )
													)
												);
												?>
											</p>
											<div class="cpb-text-child-settings cpb-nested-settings-box" style="<?php echo ( '1' == $add_text ) ? '' : 'display:none;'; ?>">
												<?php
												echo wp_kses(
													$cpbpwc_admin->render_limit_panel(
														array(
															'enabled'     => $text_character_limit_enabled,
															'limit'       => $text_character_limit,
															'enable_name' => 'cpbpwc_text_character_limit_enabled',
															'limit_name'  => 'cpbpwc_text_character_limit',
															'fields_id'   => 'cpb-text-character-limit-fields',
															'title'       => __( 'Character Limit', 'cpbpwc' ),
															'description' => __( 'Maximum characters customers can type in each text box.', 'cpbpwc' ),
															'extra_class' => 'cpb-limit-panel--in-text',
														)
													),
													$cpbpwc_admin->get_custom_price_panel_allowed_html()
												);
												?>
												<div class="cpb-text-option-row">
													<div class="cpb-text-option-head">
														<span class="cpb-text-option-label"><?php esc_html_e( 'Shadow', 'cpbpwc' ); ?></span>
														<label class="cpb-switch cpb-switch-sm">
															<input type="checkbox" name="cpbpwc_text_shadow" value="1" <?php checked( $text_shadow, '1' ); ?>>
															<span class="cpb-slider"></span>
														</label>
													</div>
													<p class="cpb-text-option-desc">
														<?php esc_html_e( 'If off, the Shadow option will be hidden on the frontend text controls.', 'cpbpwc' ); ?>
													</p>
												</div>
												<div class="cpb-text-option-row">
													<div class="cpb-text-option-head">
														<span class="cpb-text-option-label"><?php esc_html_e( 'UpperCase', 'cpbpwc' ); ?></span>
														<label class="cpb-switch cpb-switch-sm">
															<input type="checkbox" name="cpbpwc_text_uppercase" value="1" <?php checked( $text_uppercase, '1' ); ?>>
															<span class="cpb-slider"></span>
														</label>
													</div>
													<p class="cpb-text-option-desc">
														<?php esc_html_e( 'If off, the UpperCase option will be hidden on the frontend text controls.', 'cpbpwc' ); ?>
													</p>
												</div>
												<div class="cpb-text-colors-settings" style="margin-top:14px;">
													<div class="cpb-text-option-row">
														<div class="cpb-text-option-head">
															<span class="cpb-text-option-label"><?php esc_html_e( 'All Colors', 'cpbpwc' ); ?></span>
															<label class="cpb-switch cpb-switch-sm">
																<input type="checkbox" name="cpbpwc_text_all_colors" value="1" class="cpb-text-all-colors-toggle" <?php checked( $text_all_colors, '1' ); ?>>
																<span class="cpb-slider"></span>
															</label>
														</div>
														<p class="cpb-text-option-desc">
															<?php esc_html_e( 'If on, customers can choose any color on the product page. If off, only the selected colors below are available for text.', 'cpbpwc' ); ?>
														</p>
													</div>
													<div class="cpb-text-colors-palette" style="<?php echo ( '1' === $text_all_colors ) ? 'display:none;' : ''; ?>">
													<strong style="display:block; font-size:13px; color:#1e293b; margin-bottom:6px;"><?php esc_html_e( 'Selected Colors for Text', 'cpbpwc' ); ?></strong>
													<p style="margin:0 0 10px; font-size:12px; color:#64748b;">
														<?php esc_html_e( 'Choose which colors customers can pick for text fill on the product page. Outline color always uses the full color picker.', 'cpbpwc' ); ?>
													</p>
													<div class="cpb-text-colors-list">
														<?php foreach ( $text_colors as $text_color ) : ?>
															<div class="cpb-text-color-row">
																<input type="color" name="cpbpwc_text_colors[]" value="<?php echo esc_attr( $text_color ); ?>" class="cpb-text-color-input" />
																<button type="button" class="button-link cpb-remove-text-color" aria-label="<?php esc_attr_e( 'Remove color', 'cpbpwc' ); ?>"><?php esc_html_e( 'Remove', 'cpbpwc' ); ?></button>
															</div>
														<?php endforeach; ?>
													</div>
													<button type="button" class="button button-small cpb-add-text-color" style="margin-top:8px;"><?php esc_html_e( 'Add Color', 'cpbpwc' ); ?></button>
													</div>
												</div>
											</div>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'add_text', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_add_text" value="<?php echo esc_attr( $add_text ); ?>" class="cpb-feature-enabled-input" data-feature="add_text" />
									</div>
								</div>

								<div class="cpb-toggle-item" data-builder-feature="product_fill_color"<?php echo in_array( 'product_fill_color', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-art"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'product_fill_color', 'title' ) ); ?></strong>
											<p><?php echo esc_html( Builder_Features::get_feature_label( 'product_fill_color', 'description' ) ); ?></p>
											<div class="cpb-toggle-child-settings cpb-fill-child-settings cpb-nested-settings-box" style="<?php echo ( '1' == $product_fill_color ) ? '' : 'display:none;'; ?>">
												<div class="cpb-text-colors-settings cpb-product-fill-colors-settings">
													<div class="cpb-text-option-row">
														<div class="cpb-text-option-head">
															<span class="cpb-text-option-label"><?php esc_html_e( 'All Colors', 'cpbpwc' ); ?></span>
															<label class="cpb-switch cpb-switch-sm">
																<input type="checkbox" name="cpbpwc_product_fill_all_colors" value="1" class="cpb-product-fill-all-colors-toggle" <?php checked( $product_fill_all_colors, '1' ); ?>>
																<span class="cpb-slider"></span>
															</label>
														</div>
														<p class="cpb-text-option-desc">
															<?php esc_html_e( 'If on, customers can choose any background color. If off, only the selected colors below are available.', 'cpbpwc' ); ?>
														</p>
													</div>
													<div class="cpb-product-fill-colors-palette" style="<?php echo ( '1' === $product_fill_all_colors ) ? 'display:none;' : ''; ?>">
														<strong style="display:block; font-size:13px; color:#1e293b; margin-bottom:6px;"><?php esc_html_e( 'Selected Background Colors', 'cpbpwc' ); ?></strong>
														<p style="margin:0 0 10px; font-size:12px; color:#64748b;">
															<?php esc_html_e( 'Choose which colors customers can apply to the product shape.', 'cpbpwc' ); ?>
														</p>
														<div class="cpb-text-colors-list cpb-product-fill-colors-list">
															<?php foreach ( $product_fill_colors as $fill_color ) : ?>
																<div class="cpb-text-color-row cpb-product-fill-color-row">
																	<input type="color" name="cpbpwc_product_fill_colors[]" value="<?php echo esc_attr( $fill_color ); ?>" class="cpb-text-color-input cpb-product-fill-color-input" />
																	<button type="button" class="button-link cpb-remove-product-fill-color" aria-label="<?php esc_attr_e( 'Remove color', 'cpbpwc' ); ?>"><?php esc_html_e( 'Remove', 'cpbpwc' ); ?></button>
																</div>
															<?php endforeach; ?>
														</div>
														<button type="button" class="button button-small cpb-add-product-fill-color" style="margin-top:8px;"><?php esc_html_e( 'Add Color', 'cpbpwc' ); ?></button>
													</div>
													<div class="cpb-text-option-row" style="margin-top:12px;">
														<span class="cpb-text-option-label"><?php esc_html_e( 'Default Color', 'cpbpwc' ); ?></span>
														<input type="color" name="cpbpwc_product_fill_default" value="<?php echo esc_attr( $product_fill_default ); ?>" class="cpb-text-color-input" />
														<p class="cpb-text-option-desc">
															<?php esc_html_e( 'Starting background color when the builder loads.', 'cpbpwc' ); ?>
														</p>
													</div>
												</div>
											</div>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'product_fill_color', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_product_fill_color" value="<?php echo esc_attr( $product_fill_color ); ?>" class="cpb-feature-enabled-input" data-feature="product_fill_color" />
									</div>
								</div>

								<div class="cpb-toggle-item" data-builder-feature="design_layers"<?php echo in_array( 'design_layers', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-editor-ul cpb-toggle-icon-img" aria-hidden="true"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'design_layers', 'title' ) ); ?></strong>
											<p class="description" style="margin:4px 0 0;">
												<?php echo esc_html( Builder_Features::get_feature_label( 'design_layers', 'description' ) ); ?>
											</p>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'design_layers', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_design_layers" value="<?php echo esc_attr( isset( $design_layers ) ? $design_layers : '0' ); ?>" class="cpb-feature-enabled-input" data-feature="design_layers" />
									</div>
								</div>

								<?php // Variations Grid is Pro-only: on Free the row is left out so saving never adds its key. ?>
								<?php if ( ! function_exists( 'cpbpwc_builder_module_requires_pro' ) || ! cpbpwc_builder_module_requires_pro( 'variations_grid' ) ) : ?>
								<div class="cpb-toggle-item" data-builder-feature="variations_grid"<?php echo in_array( 'variations_grid', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-grid-view cpb-toggle-icon-img" aria-hidden="true"></span>
										<div>
											<strong><?php echo esc_html( Builder_Features::get_feature_label( 'variations_grid', 'title' ) ); ?></strong>
											<p class="description" style="margin:4px 0 0;">
												<?php esc_html_e( 'Shows a colour and size quantity grid instead of the variation dropdowns. Applies to variable products only.', 'cpbpwc' ); ?>
											</p>
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'variations_grid', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_variations_grid" value="<?php echo esc_attr( isset( $variations_grid ) ? $variations_grid : '1' ); ?>" class="cpb-feature-enabled-input" data-feature="variations_grid" />
									</div>
								</div>
								<?php endif; ?>

								<div class="cpb-toggle-item" data-builder-feature="ai_creative"<?php echo in_array( 'ai_creative', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<img src="<?php echo esc_url( cpbpwc_get_plugin_image_url( 'ai-image-generation-without-bg' ) ); ?>" alt="" class="cpb-toggle-icon-img" />
										<div>
											<strong class="cpb-toggle-title-row">
												<?php echo esc_html( Builder_Features::get_feature_label( 'ai_creative', 'title' ) ); ?>
												<?php if ( function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() ) : ?>
													<span class="cpb-pro-badge" aria-label="<?php esc_attr_e( 'Pro feature', 'cpbpwc' ); ?>"><?php esc_html_e( 'PRO', 'cpbpwc' ); ?></span>
												<?php endif; ?>
											</strong>
											<input type="text" name="cpbpwc_label_ai_creative" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( $label_ai_creative ); ?>" style="<?php echo ( '1' == $ai_creative ) ? '' : 'display:none;'; ?>">
											<?php if ( ! cpbpwc_is_ai_api_configured() ) : ?>
												<div class="cpb-ai-api-warning" role="alert">
													<span class="dashicons dashicons-warning" aria-hidden="true"></span>
													<span>
														<?php
														echo wp_kses_post(
															sprintf(
																/* translators: %s: Toolkit AI Creative settings URL. */
																__(
																	'OpenAI API is not configured. Add and enable your API key in <a href="%s" target="_blank" rel="noopener noreferrer">Toolkit → AI Creative</a> before customers can use AI Creative.',
																	'cpbpwc'
																),
																esc_url( admin_url( 'admin.php?page=cpbpwc-toolkit#/addon/ai_creative' ) )
															)
														);
														?>
													</span>
												</div>
											<?php else : ?>
											<p>
												<?php
												echo wp_kses_post(
													sprintf(
														/* translators: %s: Toolkit AI Creative settings URL. */
														__(
															'AI-generated artwork in the builder. Configure your API key and defaults <a href="%s" target="_blank" rel="noopener noreferrer">in Toolkit → AI Creative</a>.',
															'cpbpwc'
														),
														esc_url( admin_url( 'admin.php?page=cpbpwc-toolkit#/addon/ai_creative' ) )
													)
												);
												?>
											</p>
											<?php endif; ?>
											<div class="cpb-toggle-child-settings cpb-ai-child-settings" style="<?php echo ( '1' == $ai_creative ) ? '' : 'display:none;'; ?>">
												<?php
												echo wp_kses(
													$cpbpwc_admin->render_limit_panel(
														array(
															'enabled'     => $ai_generation_limit_enabled,
															'limit'       => $ai_generation_limit,
															'enable_name' => 'cpbpwc_ai_generation_limit_enabled',
															'limit_name'  => 'cpbpwc_ai_generation_limit',
															'fields_id'   => 'cpb-ai-generation-limit-fields',
															'title'       => __( 'AI Generation Limit', 'cpbpwc' ),
															'description' => __( 'Maximum AI images a customer can generate for this product.', 'cpbpwc' ),
															'extra_class' => 'cpb-limit-panel--spaced',
														)
													),
													$cpbpwc_admin->get_custom_price_panel_allowed_html()
												);
												?>
											</div>
										</div>
									</div>
								<div class="cpb-toggle-action">
									<?php echo wp_kses( Builder_Features::render_visibility_control( 'ai_creative', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
									<input type="hidden" name="cpbpwc_ai_creative" value="<?php echo esc_attr( $ai_creative ); ?>" class="cpb-feature-enabled-input" data-feature="ai_creative" />
								</div>
							</div>

								<div class="cpb-toggle-item" data-builder-feature="virtual_try_on"<?php echo in_array( 'virtual_try_on', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-video-alt3 cpb-toggle-icon-img" aria-hidden="true"></span>
										<div>
											<strong class="cpb-toggle-title-row">
												<?php echo esc_html( Builder_Features::get_feature_label( 'virtual_try_on', 'title' ) ); ?>
												<?php if ( function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() ) : ?>
													<span class="cpb-pro-badge" aria-label="<?php esc_attr_e( 'Pro feature', 'cpbpwc' ); ?>"><?php esc_html_e( 'PRO', 'cpbpwc' ); ?></span>
												<?php endif; ?>
											</strong>
											<p class="description" style="margin:4px 0 0;">
												<?php echo esc_html( Builder_Features::get_feature_label( 'virtual_try_on', 'description' ) ); ?>
											</p>
											<input type="text" name="cpbpwc_label_virtual_try_on" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( isset( $label_virtual_try_on ) ? $label_virtual_try_on : '' ); ?>" style="<?php echo ( '1' === $virtual_try_on ) ? '' : 'display:none;'; ?>">
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'virtual_try_on', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_virtual_try_on" value="<?php echo esc_attr( isset( $virtual_try_on ) ? $virtual_try_on : '0' ); ?>" class="cpb-feature-enabled-input" data-feature="virtual_try_on" />
									</div>
								</div>

								<div class="cpb-toggle-item" data-builder-feature="ai_design_composer"<?php echo in_array( 'ai_design_composer', $active_builder_modules, true ) ? '' : ' style="display:none;"'; ?>>
									<div class="cpb-toggle-info">
										<span class="dashicons dashicons-lightbulb cpb-toggle-icon-img" aria-hidden="true"></span>
										<div>
											<strong class="cpb-toggle-title-row">
												<?php echo esc_html( Builder_Features::get_feature_label( 'ai_design_composer', 'title' ) ); ?>
												<?php if ( function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() ) : ?>
													<span class="cpb-pro-badge" aria-label="<?php esc_attr_e( 'Pro feature', 'cpbpwc' ); ?>"><?php esc_html_e( 'PRO', 'cpbpwc' ); ?></span>
												<?php endif; ?>
											</strong>
											<p class="description" style="margin:4px 0 0;">
												<?php echo esc_html( Builder_Features::get_feature_label( 'ai_design_composer', 'description' ) ); ?>
											</p>
											<input type="text" name="cpbpwc_label_ai_design_composer" class="cpb-button-label-input" placeholder="<?php esc_attr_e( 'Enter Custom Label Here', 'cpbpwc' ); ?>" value="<?php echo esc_attr( isset( $label_ai_design_composer ) ? $label_ai_design_composer : '' ); ?>" style="<?php echo ( '1' === $ai_design_composer ) ? '' : 'display:none;'; ?>">
										</div>
									</div>
									<div class="cpb-toggle-action">
										<?php echo wp_kses( Builder_Features::render_visibility_control( 'ai_design_composer', is_array( $settings ) ? $settings : array() ), $cpbpwc_admin->get_feature_visibility_allowed_html() ); ?>
										<input type="hidden" name="cpbpwc_ai_design_composer" value="<?php echo esc_attr( isset( $ai_design_composer ) ? $ai_design_composer : '0' ); ?>" class="cpb-feature-enabled-input" data-feature="ai_design_composer" />
									</div>
								</div>

						</div>

						</div>
					</div>
				</div>

				<div class="cpb-modal-footer cpb-wizard-footer cpb-wizard-footer--first-step">
					<button type="button" class="button cpb-prev-step is-hidden">
						<?php esc_html_e( 'Previous', 'cpbpwc' ); ?>
					</button>
					<button type="button" class="button button-primary cpb-next-step">
						<?php esc_html_e( 'Next', 'cpbpwc' ); ?>
					</button>
					<button type="button" class="button button-primary cpb-done-btn is-hidden">
						<?php esc_html_e( 'Done', 'cpbpwc' ); ?>
					</button>
				</div>
			</div>
		</div>

		<div id="cpb_restrict_modal" class="cpb-restrict-modal is-hidden" aria-hidden="true">
			<div class="cpb-restrict-modal__content" role="dialog" aria-modal="true" aria-labelledby="cpb_restrict_modal_title">
				<div class="cpb-restrict-modal__header">
					<h3 id="cpb_restrict_modal_title" class="cpb-restrict-modal__title"><?php esc_html_e( 'Logo placement restriction', 'cpbpwc' ); ?></h3>
					<button type="button" class="cpb-restrict-close cpb-restrict-close--icon" aria-label="<?php esc_attr_e( 'Close', 'cpbpwc' ); ?>">&times;</button>
				</div>
				<div class="cpb-restrict-modal__body">
					<p class="cpb-restrict-hint"><?php esc_html_e( 'Drag/resize the box to define where customers can place logos on this background. If this canvas has multiple views, use the thumbnails below to set a different area for each image.', 'cpbpwc' ); ?></p>
					<div class="cpb-restrict-stage">
						<div class="cpb-restrict-loader" aria-hidden="true">
							<span class="cpb-restrict-loader-spinner"></span>
						</div>
						<div class="cpb-restrict-preview-wrapper">
							<div class="cpb-restrict-image-layer">
								<img id="cpb_restrict_preview" src="" alt="" />
								<div id="cpb_restrict_box" class="cpb-restrict-box"></div>
							</div>
						</div>
					</div>
					<div id="cpb_restrict_view_thumbs" class="cpb-restrict-view-thumbs" hidden></div>
					<div class="cpb-restrict-fields">
						<label><?php esc_html_e( 'X %', 'cpbpwc' ); ?> <input type="number" id="cpb_restrict_x" min="0" max="100" step="0.1"></label>
						<label><?php esc_html_e( 'Y %', 'cpbpwc' ); ?> <input type="number" id="cpb_restrict_y" min="0" max="100" step="0.1"></label>
						<label><?php esc_html_e( 'W %', 'cpbpwc' ); ?> <input type="number" id="cpb_restrict_w" min="1" max="100" step="0.1"></label>
						<label><?php esc_html_e( 'H %', 'cpbpwc' ); ?> <input type="number" id="cpb_restrict_h" min="1" max="100" step="0.1"></label>
					</div>
				</div>
				<div class="cpb-restrict-modal__footer">
					<button type="button" class="cpb-restrict-close cpb-restrict-close--footer"><?php esc_html_e( 'Close', 'cpbpwc' ); ?></button>
					<button type="button" class="cpb-restrict-reset"><?php esc_html_e( 'Reset', 'cpbpwc' ); ?></button>
					<button type="button" class="cpb-restrict-save"><?php esc_html_e( 'Save', 'cpbpwc' ); ?></button>
				</div>
			</div>
		</div>

		<div id="cpb_canvas_views_modal" class="cpb-canvas-views-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="cpb_canvas_views_title" data-product-id="<?php echo esc_attr( (string) (int) get_the_ID() ); ?>">
			<div class="cpb-canvas-views-modal__content">
				<div class="cpb-canvas-views-modal__header">
					<div class="cpb-canvas-views-modal__header-text">
						<h3 id="cpb_canvas_views_title"><?php esc_html_e( 'Canvas views', 'cpbpwc' ); ?></h3>
						<p class="cpb-canvas-views-hint"><?php esc_html_e( 'Add one row per view, pick an image, and choose or create a label. The first row is the main thumbnail in the grid. Labels you add are kept for this product only.', 'cpbpwc' ); ?></p>
					</div>
					<button type="button" class="cpb-canvas-views-close" aria-label="<?php esc_attr_e( 'Close', 'cpbpwc' ); ?>">&times;</button>
				</div>
				<div id="cpb_canvas_views_warning" class="cpb-cv-modal-warning" role="alert" aria-live="polite">
					<span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<span class="cpb-cv-modal-warning__text"></span>
				</div>
				<div class="cpb-canvas-views-modal__body">
					<div id="cpb_canvas_views_rows" class="cpb-canvas-views-rows">
						<button type="button" id="cpb_cv_add_view_slot" class="cpb-cv-add-slot cpb-canvas-views-add-row" aria-label="<?php esc_attr_e( 'Add view', 'cpbpwc' ); ?>">
							<span class="cpb-cv-add-slot-visual">
								<span class="cpb-cv-add-slot-icon" aria-hidden="true"></span>
								<span class="cpb-cv-add-slot-text"><?php esc_html_e( 'Add view', 'cpbpwc' ); ?></span>
							</span>
							<span class="cpb-cv-add-slot-label-spacer" aria-hidden="true"></span>
						</button>
					</div>
				</div>
				<div class="cpb-canvas-views-modal__footer">
					<button type="button" class="cpb-canvas-views-cancel"><?php esc_html_e( 'Cancel', 'cpbpwc' ); ?></button>
					<button type="button" class="cpb-canvas-views-apply"><?php esc_html_e( 'Apply', 'cpbpwc' ); ?></button>
				</div>
			</div>
		</div>
