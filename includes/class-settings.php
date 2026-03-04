<?php

namespace CustomProductBuilderWC;

final class Settings {


	private static $_instance;

	/**
	 * Get the instance of the class
	 */
	public static function get_instance() {
		if (self::$_instance == null ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action('admin_init', array( $this, 'register_settings' ));
		add_action('admin_post_cpbwc_save_settings', array( $this, 'save_settings' ));
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		register_setting('cpbwc_settings_group', 'cpbwc_textbox_font_family');
	}

	/**
	 * Save settings
	 */
	public function save_settings() {
		if (! current_user_can('manage_options') ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'cpbwc' ) );
		}

		check_admin_referer('cpbwc_settings_nonce');

		$font_families = isset($_POST['cpbwc_textbox_font_family']) && is_array($_POST['cpbwc_textbox_font_family']) 
			? array_map('sanitize_text_field', $_POST['cpbwc_textbox_font_family']) 
			: array( 'Roboto' );

		update_option('cpbwc_textbox_font_family', $font_families);

		wp_redirect(admin_url('admin.php?page=cpb-settings&updated=true'));
		exit;
	}

	/**
	 * Render settings page
	 */
	public function render_settings_page() {
		$selected_fonts = get_option('cpbwc_textbox_font_family', array( 'Roboto' ));
		
		// Backward compatibility
		if (! is_array($selected_fonts) ) {
			$selected_fonts = array( $selected_fonts );
		}
		?>
		<div class="wrap cpbwc-settings-wrap is-pro-disabled">
			<div class="cpbwc-settings-container">
				<?php if (isset($_GET['updated']) && $_GET['updated'] === 'true' ) : ?>
					<div class="cpbwc-success-message">
						<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
							<polyline points="22 4 12 14.01 9 11.01"></polyline>
						</svg>
						<span><?php esc_html_e('Settings saved successfully!', 'cpbwc'); ?></span>
						<button type="button" class="cpbwc-dismiss-message" onclick="this.parentElement.style.display='none'">
							<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<line x1="18" y1="6" x2="6" y2="18"></line>
								<line x1="6" y1="6" x2="18" y2="18"></line>
							</svg>
						</button>
					</div>
				<?php endif; ?>

				<div class="cpbwc-settings-header">
					<div class="cpbwc-header-icon">
						<span class="dashicons dashicons-admin-generic"></span>
					</div>
					<div class="cpbwc-header-content">
						<div class="cpb-title-flex">
							<h1><?php esc_html_e('TextBox Settings', 'cpbwc'); ?></h1>
							<span class="cpb-pro-tag">PRO</span>
						</div>
						<p class="description"><?php esc_html_e('Configure default settings for the AddTextBox button on frontend.', 'cpbwc'); ?></p>
					</div>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url ( 'admin-post.php' ) ); ?>" class="cpbwc-settings-form">
					<input type="hidden" name="action" value="cpbwc_save_settings">
					<?php wp_nonce_field('cpbwc_settings_nonce'); ?>

					<div class="cpbwc-settings-card">
						<div class="cpb-locked-overlay">
							<div class="cpb-locked-content">
								<span class="dashicons dashicons-lock"></span>
								<h4><?php esc_html_e('Premium Feature', 'cpbwc'); ?></h4>
								<p><?php esc_html_e('Curved text and custom font management are available in Pro version.', 'cpbwc'); ?></p>
								<a href="admin.php?page=cpb-upgrade" class="cpb-upgrade-now-btn"><?php esc_html_e('Upgrade Now', 'cpbwc'); ?></a>
							</div>
						</div>
						<div class="cpbwc-field-row">
							<div class="cpbwc-field-label">
								<span class="cpbwc-label-icon">
									<span class="dashicons dashicons-editor-textcolor"></span>
								</span>
								<label for="cpbwc_textbox_font_family"><?php esc_html_e('Font Family', 'cpbwc'); ?></label>
							</div>
							<div class="cpbwc-field-input">
								<div class="cpbwc-font-tags-container">
									<div class="cpbwc-font-tags" id="cpbwc-font-tags">
										<?php foreach ( $selected_fonts as $font ) : ?>
											<span class="cpbwc-font-tag" data-font="<?php echo esc_attr($font); ?>">
												<?php echo esc_html($font); ?>
												<button type="button" class="cpbwc-remove-font" aria-label="Remove font">×</button>
												<input type="hidden" name="cpbwc_textbox_font_family[]" value="<?php echo esc_attr($font); ?>">
											</span>
										<?php endforeach; ?>
									</div>
									<button type="button" class="cpbwc-add-font-btn" id="cpbwc-add-font-btn" disabled>
										<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add font', 'cpbwc'); ?>
									</button>
								</div>
								<p class="cpbwc-field-description"><?php esc_html_e('Select multiple font families from Google Fonts library. These fonts will be available for text boxes on frontend.', 'cpbwc'); ?></p>
							</div>
						</div>

						<div class="cpbwc-settings-footer">
							<button type="submit" class="cpbwc-save-btn" disabled>
								<span class="dashicons dashicons-saved"></span>
								<?php esc_html_e('Save Settings', 'cpbwc'); ?>
							</button>
						</div>
					</div>
				</form>

				<div class="cpbwc-settings-info">
					<div class="cpbwc-info-box">
						<span class="dashicons dashicons-info-outline"></span>
						<div>
							<strong><?php esc_html_e('How it works:', 'cpbwc'); ?></strong>
							<p><?php esc_html_e('These settings will be applied automatically when customers click the "Add TextBox" button on the product page. Font selections will be available in the text customization dropdown.', 'cpbwc'); ?></p>
						</div>
					</div>
				</div>
			</div>

			<div class="cpbwc-modal-overlay" id="cpbwc-font-modal" style="display: none;">
				<div class="cpbwc-modal">
					<div class="cpbwc-modal-header">
						<h3><?php esc_html_e('Select Font Family', 'cpbwc'); ?></h3>
						<button type="button" class="cpbwc-modal-close" id="cpbwc-modal-close">
							<span class="dashicons dashicons-no-alt"></span>
						</button>
					</div>
					<div class="cpbwc-modal-body">
						<div class="cpbwc-font-search">
							<input type="text" id="cpbwc-font-search" placeholder="<?php esc_html_e('Search fonts...', 'cpbwc'); ?>" autocomplete="off">
						</div>
						<div class="cpbwc-font-list" id="cpbwc-font-list"></div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}

\CustomProductBuilderWC\Settings::get_instance();