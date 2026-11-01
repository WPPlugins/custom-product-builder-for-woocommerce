<?php
/**
 * WooCommerce product admin metabox and settings.
 *
 * @package CustomProductBuilderWC
 */

namespace CustomProductBuilderWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Admin
 */
final class Admin {

	/**
	 * Singleton instance.
	 *
	 * @var Admin|null
	 */
	private static $instance;

	/**
	 * Gets instance.
	 *
	 * @return Admin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Init constructor.
	 */
	public function __construct() {
		$this->add_actions();
	}

	/**
	 * Add actions.
	 */
	public function add_actions() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_product', array( $this, 'save_product' ), 10, 3 );
		add_action( 'wp_ajax_cpbwc_save_settings', array( $this, 'ajax_save_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CPBWC_PLUGIN_FILE ), array( $this, 'add_plugin_link' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 4 );
		\CustomProductBuilderWC\Scripts::load_admin_scripts();
	}

	/**
	 * Add meta boxes.
	 */
	public function add_meta_box() {
		add_meta_box(
			'cpbwc-main-metabox',
			__( 'Custom Product Builder', 'cpbwc' ),
			array( $this, 'render_main_metabox' ),
			'product',
			'side',
			'high'
		);
	}

	/**
	 * Render main metabox.
	 */
	public function render_main_metabox() {
		$product_id   = get_the_ID();
		$is_enabled   = cpbwc_is_enabled( $product_id );
		$checked      = ( $is_enabled ) ? 'checked' : '';
		$builder_type = get_post_meta( $product_id, '_cpbwc_builder_type', true ) ? get_post_meta( $product_id, '_cpbwc_builder_type', true ) : (
			get_post_meta( $product_id, 'cpbwc_builder_type', true ) ? get_post_meta( $product_id, 'cpbwc_builder_type', true ) : 'simple'
		);

		// Hover preview GIFs for builder type.
		$simple_gif_url        = '';
		$advanced_gif_url      = '';
		$simple_gif_candidates = array(
			CPBWC_PLUGIN_PATH . 'assets/images/cpb-simple.gif',
			CPBWC_PLUGIN_PATH . 'assets/cpb-simple.gif',
			CPBWC_PLUGIN_PATH . 'assets/gifs/cpb-simple.gif',
		);
		foreach ( $simple_gif_candidates as $candidate ) {
			if ( file_exists( $candidate ) ) {
				$simple_gif_url = str_replace( CPBWC_PLUGIN_PATH, CPBWC_PLUGIN_URL, $candidate );
				break;
			}
		}
		$advanced_gif_candidates = array(
			CPBWC_PLUGIN_PATH . 'assets/images/cpb-advanced.gif',
			CPBWC_PLUGIN_PATH . 'assets/cpb-advanced.gif',
			CPBWC_PLUGIN_PATH . 'assets/gifs/cpb-advanced.gif',
		);
		foreach ( $advanced_gif_candidates as $candidate ) {
			if ( file_exists( $candidate ) ) {
				$advanced_gif_url = str_replace( CPBWC_PLUGIN_PATH, CPBWC_PLUGIN_URL, $candidate );
				break;
			}
		}

		wp_nonce_field( 'cpbwc_save_settings_nonce', 'cpbwc_nonce' );
		?>
		<div class="cpb-admin-card">
			<div class="cpb-toggle-wrap">
				<span class="cpb-toggle-label"><?php esc_html_e( 'Enable Builder', 'cpbwc' ); ?></span>
				<label class="cpb-switch">
					<input type="checkbox" id="enable_cpbwc_toggle" name="enable_cpbwc" value="1" <?php echo esc_attr( $checked ); ?> />
					<span class="cpb-slider"></span>
				</label>
			</div>

			<div id="cpb-configure-trigger" class="cpb-configure-btn<?php echo $is_enabled ? '' : ' is-hidden'; ?>">
				<span class="dashicons dashicons-admin-tools"></span>
				<?php esc_html_e( 'Configure Designer', 'cpbwc' ); ?>
			</div>

			<div class="cpb-metabox-docs">
				<a href="https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=product-page&utm_campaign=view-documentation" target="_blank" class="cpb-metabox-docs__link">
					<span class="dashicons dashicons-editor-help cpb-metabox-docs__icon"></span> <?php esc_html_e( 'View Documentation', 'cpbwc' ); ?>
				</a>
			</div>
		</div>

		<div id="cpb_config_modal" class="cpb-modal-overlay is-hidden">
			<div class="cpb-modal-content cpb-wizard-modal">
				<div class="cpb-modal-header">
					<h2 id="cpb-wizard-title"><?php esc_html_e( 'Step 1: Choose Builder Type', 'cpbwc' ); ?></h2>
					<span class="cpb-close-modal">&times;</span>
				</div>

				<div class="cpb-wizard-steps">
					<div class="cpb-wizard-step active" data-step="1">
						<span class="cpb-step-number">1</span>
						<span class="cpb-step-label"><?php esc_html_e( 'Builder Template', 'cpbwc' ); ?></span>
					</div>
					<div class="cpb-wizard-step" data-step="2">
						<span class="cpb-step-number">2</span>
						<span class="cpb-step-label"><?php esc_html_e( 'Assets', 'cpbwc' ); ?></span>
					</div>
					<div class="cpb-wizard-step" data-step="3">
						<span class="cpb-step-number">3</span>
						<span class="cpb-step-label"><?php esc_html_e( 'Configure Builder', 'cpbwc' ); ?></span>
					</div>
				</div>

				<div class="cpb-modal-body">
					<div class="cpb-wizard-content active" data-step="1">
						<div class="cpb-builder-options">
							<label class="cpb-builder-option selected">
								<input type="radio" name="cpbwc_builder_type" value="simple" checked>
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
									<h3><?php esc_html_e( 'Simple Builder', 'cpbwc' ); ?></h3>
									<p><?php esc_html_e( 'Simple builder, native experience, Fast, clean, and theme-friendly.', 'cpbwc' ); ?></p>
								</div>
							</label>
							<div class="cpb-builder-option cpb-pro-option">
								<div class="cpb-builder-card">
									<?php if ( $advanced_gif_url ) : ?>
										<img
											class="cpb-advanced-builder-type-gif"
											src="<?php echo esc_url( $advanced_gif_url ); ?>"
											alt=""
											aria-hidden="true"
										/>
									<?php endif; ?>
									<span class="cpb-pro-badge-ring cpb-pro-badge-ring--corner" aria-hidden="true">
										<span class="cpb-pro-badge"><?php esc_html_e( 'PRO', 'cpbwc' ); ?></span>
									</span>
									<span class="dashicons dashicons-admin-tools"></span>
									<h3><?php esc_html_e( 'Advanced Builder', 'cpbwc' ); ?></h3>
									<p><?php esc_html_e( 'Design your products on a visual canvas.', 'cpbwc' ); ?></p>
									<span class="cpb-pro-label"><?php esc_html_e( 'Premium Feature', 'cpbwc' ); ?></span>

								</div>
							</div>
						</div>
					</div>

					<div class="cpb-wizard-content" data-step="2">
						<div class="cpb-modal-section">
							<h3><span class="dashicons dashicons-images-alt2"></span> <?php esc_html_e( 'Canvas Backgrounds', 'cpbwc' ); ?></h3>
							<p class="cpb-wizard-hint"><?php esc_html_e( 'Add images that act as the base frame (e.g. T-Shirt, Mug front).', 'cpbwc' ); ?></p>
							<div class="cpb-images-container" id="cpb-canvas-list">
								<?php echo wp_kses( $this->render_image_grid( 'images', $product_id ), $this->get_image_grid_allowed_html() ); ?>
								<div class="cpb-upload-placeholder cpbwc-upload-images" data-name="images">
									<span class="dashicons dashicons-cloud-upload"></span>
									<span class="cpb-upload-label"><?php esc_html_e( 'Upload Canvas', 'cpbwc' ); ?></span>
								</div>
							</div>
						</div>

						<div class="cpb-modal-divider"></div>

						<div class="cpb-modal-section">
							<h3><span class="dashicons dashicons-art"></span> <?php esc_html_e( 'Clipart & Elements', 'cpbwc' ); ?></h3>
							<p class="cpb-wizard-hint"><?php esc_html_e( 'Add images that customers can place and resize on top of the canvas.', 'cpbwc' ); ?></p>
							<div class="cpb-images-container" id="cpb-builders-list">
								<?php echo wp_kses( $this->render_image_grid( 'builders', $product_id ), $this->get_image_grid_allowed_html() ); ?>
								<a href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=ai-generated-tile' ); ?>" target="_blank" rel="noopener noreferrer" class="cpb-ai-creative-pro-lock">
									<div class="cpb-upload-placeholder cpb-ai-creative cpb-ai-creative--pro-locked">
										<span class="cpb-ai-creative-pro-badge" aria-hidden="true"><?php esc_html_e( 'Pro', 'cpbwc' ); ?></span>
										<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
										<span class="cpb-ai-creative-label"><?php esc_html_e( 'AI Generated', 'cpbwc' ); ?></span>
									</div>
								</a>
								<div class="cpb-upload-placeholder cpbwc-upload-images" data-name="builders">
									<span class="dashicons dashicons-cloud-upload"></span>
									<span class="cpb-upload-label"><?php esc_html_e( 'Upload Element', 'cpbwc' ); ?></span>
								</div>
							</div>
						</div>

						<a href="https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=pro-feature-notice" target="_blank" class="cpb-pro-info-static">
							👑 <?php esc_html_e( 'PRO FEATURE: Unlock Buyer Image Uploads & Curved Text!', 'cpbwc' ); ?>
						</a>
					</div>

					<div class="cpb-wizard-content" data-step="3">
						<div class="cpb-button-toggles">
							<div class="cpb-title-flex">
								<h3><?php esc_html_e( 'Configure Builder Features', 'cpbwc' ); ?></h3>
								<span class="cpb-pro-tag">PRO</span>
							</div>
							<p class="cpb-wizard-hint cpb-wizard-hint--spaced"><?php esc_html_e( 'Toggle which features should be enabled to customers on the product page.', 'cpbwc' ); ?></p>
							
							<div class="cpb-toggle-list">
								<a href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=clipart-button' ); ?>" target="_blank" rel="noopener noreferrer">
									<div class="cpb-toggle-item">
										<div class="cpb-toggle-info">
											<span class="dashicons dashicons-images-alt2"></span>
											<div>
												<strong><?php esc_html_e( 'Show Clipart Button', 'cpbwc' ); ?></strong>
												<p><?php esc_html_e( 'Hides the merge/add clipart elements button', 'cpbwc' ); ?></p>
											</div>
										</div>
										<div class="cpb-toggle-action is-pro-disabled">
											<span class="cpb-pro-tag-badge">PRO</span>
											<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_merge_image" value="1" disabled="disabled" checked="checked">
												<span class="cpb-slider"></span>
											</label>
										</div>
									</div>
								</a>

								<a href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=draw-tool' ); ?>" target="_blank" rel="noopener noreferrer">
									<div class="cpb-toggle-item">
										<div class="cpb-toggle-info">
											<span class="dashicons dashicons-art"></span>
											<div>
												<strong><?php esc_html_e( 'Show Draw Tool', 'cpbwc' ); ?></strong>
												<p><?php esc_html_e( 'Hides the freehand drawing button', 'cpbwc' ); ?></p>
											</div>
										</div>
										<div class="cpb-toggle-action is-pro-disabled">
											<span class="cpb-pro-tag-badge">PRO</span>
											<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_draw" value="1" disabled="disabled" checked="checked">
												<span class="cpb-slider"></span>
											</label>
										</div>
									</div>
								</a>

								<a href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=preview-button' ); ?>" target="_blank" rel="noopener noreferrer">
									<div class="cpb-toggle-item">
										<div class="cpb-toggle-info">
											<span class="dashicons dashicons-visibility"></span>
											<div>
												<strong><?php esc_html_e( 'Show Preview Button', 'cpbwc' ); ?></strong>
												<p><?php esc_html_e( 'Hides the design preview button', 'cpbwc' ); ?></p>
											</div>
										</div>
										<div class="cpb-toggle-action is-pro-disabled">
											<span class="cpb-pro-tag-badge">PRO</span>
											<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_preview" value="1" disabled="disabled" checked="checked">
												<span class="cpb-slider"></span>
											</label>
										</div>
									</div>
								</a>

								<a href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=templates-button' ); ?>" target="_blank" rel="noopener noreferrer">
									<div class="cpb-toggle-item">
										<div class="cpb-toggle-info">
											<span class="dashicons dashicons-format-image"></span>
											<div>
												<strong><?php esc_html_e( 'Show Templates Button', 'cpbwc' ); ?></strong>
												<p><?php esc_html_e( 'Hides the custom image upload button', 'cpbwc' ); ?></p>
											</div>
										</div>
										<div class="cpb-toggle-action is-pro-disabled">
											<span class="cpb-pro-tag-badge">PRO</span>
											<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_add_template" value="1" disabled="disabled" checked="checked">
												<span class="cpb-slider"></span>
											</label>
										</div>
									</div>
								</a>

								<a href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=text-button' ); ?>" target="_blank" rel="noopener noreferrer">
									<div class="cpb-toggle-item">
										<div class="cpb-toggle-info">
											<span class="dashicons dashicons-editor-textcolor"></span>
											<div>
												<strong><?php esc_html_e( 'Show Text Button', 'cpbwc' ); ?></strong>
												<p><?php esc_html_e( 'Hides the custom text addition button', 'cpbwc' ); ?></p>
											</div>
										</div>
										<div class="cpb-toggle-action is-pro-disabled">
											<span class="cpb-pro-tag-badge">PRO</span>
											<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_add_textbox" value="1" disabled="disabled" checked="checked">
												<span class="cpb-slider"></span>
											</label>
										</div>
									</div>
								</a>

								<a href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=download-button' ); ?>" target="_blank" rel="noopener noreferrer">
									<div class="cpb-toggle-item">
										<div class="cpb-toggle-info">
											<span class="dashicons dashicons-download"></span>
											<div>
												<strong><?php esc_html_e( 'Show Download Button', 'cpbwc' ); ?></strong>
												<p><?php esc_html_e( 'Hides the design download button', 'cpbwc' ); ?></p>
											</div>
										</div>
										<div class="cpb-toggle-action is-pro-disabled">
											<span class="cpb-pro-tag-badge">PRO</span>
											<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_download" value="1" disabled="disabled" checked="checked">
												<span class="cpb-slider"></span>
											</label>
										</div>
									</div>
								</a>

								<a href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=reset-design' ); ?>" target="_blank" rel="noopener noreferrer">
									<div class="cpb-toggle-item">
										<div class="cpb-toggle-info">
											<span class="dashicons dashicons-image-rotate"></span>
											<div>
												<strong><?php esc_html_e( 'Show Reset Design Button', 'cpbwc' ); ?></strong>
												<p><?php esc_html_e( 'Hides the design reset button', 'cpbwc' ); ?></p>
											</div>
										</div>
										<div class="cpb-toggle-action is-pro-disabled">
											<span class="cpb-pro-tag-badge">PRO</span>
											<label class="cpb-switch">
											<input type="checkbox" name="cpbwc_hide_reset" value="1" disabled="disabled" checked="checked">
												<span class="cpb-slider"></span>
											</label>
										</div>
									</div>
								</a>

								<a href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=ai-creative' ); ?>" target="_blank" rel="noopener noreferrer">
									<div class="cpb-toggle-item">
										<div class="cpb-toggle-info">
											<span class="dashicons dashicons-star-filled"></span>
											<div>
												<strong><?php esc_html_e( 'Show AI Creative Tool', 'cpbwc' ); ?></strong>
												<p><?php esc_html_e( 'Enable to show the AI Creative tab and Open AI Tool button.', 'cpbwc' ); ?></p>
											</div>
										</div>
										<div class="cpb-toggle-action is-pro-disabled">
											<span class="cpb-pro-tag-badge">PRO</span>
											<label class="cpb-switch">
												<input type="checkbox" name="cpbwc_hide_reset" value="1" disabled="disabled" checked="checked">
												<span class="cpb-slider"></span>
											</label>
										</div>
									</div>
								</a>
							</div>
						</div>
					</div>
				</div>

				<div class="cpb-modal-footer cpb-wizard-footer cpb-wizard-footer--first-step">
					<button type="button" class="button cpb-prev-step is-hidden">
						<?php esc_html_e( 'Back', 'cpbwc' ); ?>
					</button>
					<button type="button" class="button button-primary cpb-next-step">
						<?php esc_html_e( 'Next', 'cpbwc' ); ?>
					</button>
					<button type="button" class="button button-primary cpb-done-btn cpb-close-modal is-hidden">
						<?php esc_html_e( 'Done', 'cpbwc' ); ?>
					</button>
				</div>
			</div>
		</div>

		<div id="cpb_restrict_modal" class="cpb-restrict-modal cpb-restrict-modal--cpbwc-pro-locked is-hidden" aria-hidden="true">
			<div class="cpb-restrict-modal__content" role="dialog" aria-modal="true" aria-labelledby="cpb_restrict_modal_title">
				<div class="cpb-restrict-modal__header">
					<h3 id="cpb_restrict_modal_title" class="cpb-restrict-modal__title"><?php esc_html_e( 'Logo placement restriction', 'cpbwc' ); ?></h3>
					<button type="button" class="cpb-restrict-close cpb-restrict-close--icon" aria-label="<?php esc_attr_e( 'Close', 'cpbwc' ); ?>">&times;</button>
				</div>
				<div class="cpb-restrict-modal__body">
					<p class="cpb-restrict-hint"><?php esc_html_e( 'Preview your canvas. Drag and resize to set logo limits is available in Pro.', 'cpbwc' ); ?></p>
					<div class="cpb-restrict-pro-visual cpb-restrict-no-drop-zone">
						<div class="cpb-restrict-stage">
							<div class="cpb-restrict-preview-wrapper">
								<img id="cpb_restrict_preview" src="" alt="" />
								<div id="cpb_restrict_box" class="cpb-restrict-box cpb-restrict-box--locked-preview"></div>
							</div>
						</div>
						<div class="cpb-restrict-fields">
							<label><?php esc_html_e( 'X %', 'cpbwc' ); ?> <input type="number" id="cpb_restrict_x" min="0" max="100" step="0.1" disabled="disabled" readonly="readonly"></label>
							<label><?php esc_html_e( 'Y %', 'cpbwc' ); ?> <input type="number" id="cpb_restrict_y" min="0" max="100" step="0.1" disabled="disabled" readonly="readonly"></label>
							<label><?php esc_html_e( 'W %', 'cpbwc' ); ?> <input type="number" id="cpb_restrict_w" min="1" max="100" step="0.1" disabled="disabled" readonly="readonly"></label>
							<label><?php esc_html_e( 'H %', 'cpbwc' ); ?> <input type="number" id="cpb_restrict_h" min="1" max="100" step="0.1" disabled="disabled" readonly="readonly"></label>
						</div>
					</div>
				</div>
				<div class="cpb-restrict-modal__footer">
					<button type="button" class="cpb-restrict-close cpb-restrict-close--footer"><?php esc_html_e( 'Close', 'cpbwc' ); ?></button>
					<a class="cpb-restrict-pro-upgrade" href="<?php echo esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=configuration-modal&utm_campaign=restrict-area-modal' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to Pro', 'cpbwc' ); ?></a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Allowed HTML for image grid output.
	 *
	 * @return array
	 */
	private function get_image_grid_allowed_html() {
		return array(
			'div'   => array( 'class' => true ),
			'img'   => array( 'src' => true ),
			'input' => array(
				'type'  => true,
				'name'  => true,
				'value' => true,
				'class' => true,
			),
			'span'  => array(
				'class'     => true,
				'data-id'   => true,
				'data-name' => true,
				'title'     => true,
			),
		);
	}

	/**
	 * Render image grid.
	 *
	 * @param string     $category   Image category slug.
	 * @param int|string $product_id Product ID.
	 * @return string
	 */
	public function render_image_grid( $category, $product_id = '' ) {
		$product_images = cpbwc_get_product_images( $category, $product_id );
		$content        = '';

		if ( $product_images ) {
			foreach ( $product_images as $value ) {
				$url      = wp_get_attachment_image_url( $value, 'thumbnail' );
				$url      = $url ? esc_url( $url ) : '';
				$value    = absint( $value );
				$category = sanitize_key( $category );
				$edit_btn = '';
				if ( 'images' === $category ) {
					$edit_btn = "<span class='cpb-edit-img edit' data-id='{$value}' data-name='{$category}' title='" . esc_attr__( 'Edit logo restriction area', 'cpbwc' ) . "'>✎</span>";
				}
				$content .= "
                    <div class='cpb-image-item image-{$value}'>
                        <img src='{$url}' />
                        <input type='hidden' name='cpbwc_uploaded_product_{$category}[]' value='{$value}'>
                        {$edit_btn}
                        <span class='cpb-remove-img remove' data-id='{$value}' data-name='{$category}'>&times;</span>
                    </div>";
			}
		}
		return $content;
	}

	/**
	 * Saves or updates product settings.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @param bool    $update  Whether this is an existing post being updated.
	 * @return void
	 */
	public function save_product( $post_id, $post, $update ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed

		if ( isset( $_POST['enable_cpbwc'] ) ) {

			// Verify nonce.
			if ( ! isset( $_POST['cpbwc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cpbwc_nonce'] ) ), 'cpbwc_save_settings_nonce' ) ) {
				wp_die( esc_html__( 'Security check failed. Please try again.', 'cpbwc' ) );
			}

			$enable         = sanitize_text_field( wp_unslash( $_POST['enable_cpbwc'] ) );
			$product_images = isset( $_POST['cpbwc_uploaded_product_images'] ) && is_array( $_POST['cpbwc_uploaded_product_images'] ) ? map_deep( wp_unslash( $_POST['cpbwc_uploaded_product_images'] ), 'sanitize_text_field' ) : array();
			$builder_images = isset( $_POST['cpbwc_uploaded_product_builders'] ) && is_array( $_POST['cpbwc_uploaded_product_builders'] ) ? map_deep( wp_unslash( $_POST['cpbwc_uploaded_product_builders'] ), 'sanitize_text_field' ) : array();

			// Backward compatibility.
			$old_enabled_id = get_option( 'enable_cpbwc' );

			if ( (int) $old_enabled_id === (int) $post_id ) {
				if ( empty( $product_images ) ) {
					$product_images = get_option( 'cpbwc_product_images', array() );
					$product_images = is_array( $product_images ) ? $product_images : array();
				}

				if ( empty( $builder_images ) ) {
					$builder_images = get_option( 'cpbwc_product_builders', array() );
					$builder_images = is_array( $builder_images ) ? $builder_images : array();
				}
			}

			$builder_type = 'simple';

			if ( '1' === $enable ) {
				update_post_meta( $post_id, '_enable_cpbwc', 'yes' );
				update_post_meta( $post_id, '_cpbwc_product_images', $product_images );
				update_post_meta( $post_id, '_cpbwc_product_builders', $builder_images );
				update_post_meta( $post_id, '_cpbwc_builder_type', $builder_type );
				if ( (int) get_option( 'enable_cpbwc' ) === (int) $post_id ) {
					delete_option( 'enable_cpbwc' );
					delete_option( 'cpbwc_product_images' );
					delete_option( 'cpbwc_product_builders' );
				}
			}
		} else {
			update_post_meta( $post_id, '_enable_cpbwc', 'no' );
		}
	}

	/**
	 * AJAX save settings.
	 *
	 * @return void
	 */
	public function ajax_save_settings() {

		check_ajax_referer( 'cpbwc_save_settings_nonce', 'security' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid Post ID', 'cpbwc' ) ) );
		}

		$enable         = ( isset( $_POST['enable_cpbwc'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enable_cpbwc'] ) ) ) ? '1' : '0';
		$product_images = isset( $_POST['cpbwc_uploaded_product_images'] ) && is_array( $_POST['cpbwc_uploaded_product_images'] ) ? map_deep( wp_unslash( $_POST['cpbwc_uploaded_product_images'] ), 'sanitize_text_field' ) : array();
		$builder_images = isset( $_POST['cpbwc_uploaded_product_builders'] ) && is_array( $_POST['cpbwc_uploaded_product_builders'] ) ? map_deep( wp_unslash( $_POST['cpbwc_uploaded_product_builders'] ), 'sanitize_text_field' ) : array();

		// Backward compatibility.
		$old_enabled_id = get_option( 'enable_cpbwc' );

		if ( (int) $old_enabled_id === (int) $post_id ) {
			if ( empty( $product_images ) ) {
				$product_images = get_option( 'cpbwc_product_images', array() );
				$product_images = is_array( $product_images ) ? $product_images : array();
			}

			if ( empty( $builder_images ) ) {
				$builder_images = get_option( 'cpbwc_product_builders', array() );
				$builder_images = is_array( $builder_images ) ? $builder_images : array();
			}
		}

		$builder_type = 'simple';

		if ( '1' === $enable ) {
			update_post_meta( $post_id, '_enable_cpbwc', 'yes' );
			update_post_meta( $post_id, '_cpbwc_product_images', $product_images );
			update_post_meta( $post_id, '_cpbwc_product_builders', $builder_images );
			update_post_meta( $post_id, '_cpbwc_builder_type', $builder_type );

			if ( (int) get_option( 'enable_cpbwc' ) === (int) $post_id ) {
				delete_option( 'enable_cpbwc' );
				delete_option( 'cpbwc_product_images' );
				delete_option( 'cpbwc_product_builders' );
			}
		} else {
			update_post_meta( $post_id, '_enable_cpbwc', 'no' );
		}

		wp_send_json_success( array( 'message' => __( 'Settings saved successfully!', 'cpbwc' ) ) );
	}

	/**
	 * Adds row on plugin page.
	 *
	 * @param array  $plugin_meta An array of the plugin's metadata.
	 * @param string $plugin_file Path to the plugin file relative to the plugins directory.
	 * @param array  $plugin_data An array of plugin data.
	 * @param string $status      Status filter currently applied to the plugin list.
	 * @return array
	 */
	public function plugin_row_meta( $plugin_meta, $plugin_file, $plugin_data, $status ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter

		if ( isset( $plugin_data['slug'] ) && 'custom-product-builder-for-woocommerce' === $plugin_data['slug'] ) {
			$plugin_meta[] = sprintf(
				'<a href="%s" class="cpb-plugin-link cpb-plugin-link--demo" target="_blank">%s</a>',
				esc_url( 'https://cpbw.coderpress.co/shop/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc' ),
				__( 'Demo' )
			);
			$plugin_meta[] = sprintf(
				'<a href="%s" class="cpb-plugin-link cpb-plugin-link--docs" target="_blank">%s</a>',
				esc_url( 'https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=plugins-page&utm_campaign=how-to-setup' ),
				__( 'How to setup❓' )
			);
		}

		return $plugin_meta;
	}

	/**
	 * Add plugin link.
	 *
	 * @param array $links Plugin action links.
	 * @return array
	 */
	public function add_plugin_link( $links ) {

		$links['a_upgrade-to-pro'] = sprintf(
			'<a href="%s" class="cpb-plugin-link cpb-plugin-link--upgrade" target="_blank">%s</a>',
			esc_url( 'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=plugins-page&utm_campaign=upgrade-to-pro' ),
			__( 'Upgrade to Pro' )
		);

		return $links;
	}
}

\CustomProductBuilderWC\Admin::get_instance();
