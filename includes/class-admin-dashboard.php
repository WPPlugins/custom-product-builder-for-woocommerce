<?php

namespace CustomProductBuilderWC;

final class AdminDashboard {


	private static $_instance;

	/**
	 * Get Instance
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
		add_action('admin_menu', array( $this, 'add_submenus' ));
		add_action('admin_footer', array( $this, 'open_docs_new_tab_script' ));
	}

	/**
	 * Add Submenus
	 */
	public function add_submenus() {
		add_menu_page(
			__('Custom Product Builder', 'cpbwc'),
			__('Product Builder', 'cpbwc'),
			'manage_options',
			'cpb-dashboard',
			array( $this, 'render_dashboard' ),
			'dashicons-art',
			5
		);

		add_submenu_page(
			'cpb-dashboard',
			__('Get Started', 'cpbwc'),
			__('Get Started', 'cpbwc'),
			'manage_options',
			'cpb-dashboard',
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			'cpb-dashboard',
			__('Settings', 'cpbwc'),
			__('Settings', 'cpbwc'),
			'manage_options',
			'cpb-settings',
			array( $this, 'render_settings' )
		);

		add_submenu_page(
			'cpb-dashboard',
			__('Documentation', 'cpbwc'),
			__('Documentation', 'cpbwc'),
			'manage_options',
			'cpb-documentation',
			'__return_null'
		);

		add_submenu_page(
			'cpb-dashboard',
			__('Upgrade Now', 'cpbwc'),
			'<span>' . __('👑 Upgrade to Pro', 'cpbwc') . '</span>',
			'manage_options',
			'cpb-upgrade',
			array( $this, 'render_upgrade' )
		);

		add_action('admin_init', array( $this, 'handle_external_redirects' ));
	}

	/**
	 * Handle External Redirects
	 */
	public function handle_external_redirects() {
		if (isset($_GET['page']) && $_GET['page'] === 'cpb-documentation' ) {
			wp_redirect('https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=product-page&utm_campaign=view-documentation');
			exit;
		}
	}

	/**
	 * Render Dashboard
	 */
	public function render_dashboard() {
		$logo_url = CPBWC_PLUGIN_URL . 'assets/images/icon-128x128.png';

		if ( ! file_exists( CPBWC_PLUGIN_FILE . '/assets/images/icon-128x128.png' ) ) {
			$logo_url = 'https://ps.w.org/custom-product-builder-for-woocommerce/assets/icon-128x128.png';
		}

		$plugin_data = get_plugin_data( CPBWC_PLUGIN_FILE );
		$version      = isset( $plugin_data['Version'] ) ? (string) $plugin_data['Version'] : '';
		?>
		<div class="cpb-onboarding-page">
			<header class="cpb-onboarding-header">
				<div class="cpb-onboarding-logo">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="CPB Logo">
				</div>
				<h1><?php esc_html_e( 'Custom Product Builder', 'cpbwc' ); ?></h1>
				<p><?php esc_html_e( 'Allow shoppers to upload images, add text, change colors, and customize products in real time — all without needing a designer.', 'cpbwc' ); ?></p>
			</header>

			<main class="cpb-onboarding-content">
				<section class="cpb-onboarding-card cpb-video-card">
					<div class="cpb-card-header centered">
						<span class="cpb-header-indicator indicator-blue"></span>
						<h2><?php esc_html_e( 'Get Started in Minutes', 'cpbwc' ); ?></h2>
					</div>
					<p class="cpb-card-subtitle centered"><?php esc_html_e( 'Watch this quick tutorial to create your first product layout.', 'cpbwc' ); ?></p>

					<div class="cpb-video-placeholder-new" style="background-image: url('https://img.youtube.com/vi/_7L23nDoCpg/hqdefault.jpg');">
						<a href="#" id="cpb-open-video-modal" data-video-id="_7L23nDoCpg" class="cpb-play-button-wrapper">
							<div class="cpb-play-button">
								<span class="dashicons dashicons-controls-play"></span>
							</div>
						</a>
					</div>

					<div class="cpb-onboarding-actions">
						<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>" target="_blank" class="cpb-btn-primary-new">
							<?php esc_html_e( 'Create Your First Product', 'cpbwc' ); ?>
							<span class="dashicons dashicons-arrow-right-alt2"></span>
						</a>
						<a href="https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=onboarding-page&utm_campaign=read-the-guide" target="_blank" class="cpb-btn-outline-new">
							<span class="dashicons dashicons-book-alt"></span>
							<?php esc_html_e( 'Read the Guide', 'cpbwc' ); ?>
						</a>
					</div>
				</section>

				<section class="cpb-onboarding-card">
					<div class="cpb-card-header centered">
						<span class="cpb-header-indicator indicator-green"></span>
						<h2><?php esc_html_e( 'What You Can Do', 'cpbwc' ); ?></h2>
					</div>

					<div class="cpb-features-grid-new">
						<div class="cpb-feature-item-new">
							<div class="cpb-feature-icon-wrap">
								<span class="dashicons dashicons-move"></span>
							</div>
							<h3><?php esc_html_e( 'Drag & Drop Builder', 'cpbwc' ); ?></h3>
							<p><?php esc_html_e( 'Drag & drop elements, live customization.', 'cpbwc' ); ?></p>
						</div>

						<div class="cpb-feature-item-new">
							<div class="cpb-feature-icon-wrap">
								<span class="dashicons dashicons-cloud-upload"></span>
							</div>
							<h3><?php esc_html_e( 'Image Uploads', 'cpbwc' ); ?></h3>
							<p><?php esc_html_e( 'Customers upload their own images.', 'cpbwc' ); ?></p>
						</div>

						<div class="cpb-feature-item-new">
							<div class="cpb-feature-icon-wrap">
								<span class="dashicons dashicons-art"></span>
								<span class="cpb-pro-badge-onboarding"><?php esc_html_e( 'Pro', 'cpbwc' ); ?></span>
							</div>
							<h3><?php esc_html_e( 'AI Image Generation', 'cpbwc' ); ?></h3>
							<p><?php esc_html_e( 'Generate product visuals with AI instantly.', 'cpbwc' ); ?></p>
						</div>

						<div class="cpb-feature-item-new">
							<div class="cpb-feature-icon-wrap">
								<span class="dashicons dashicons-editor-textcolor"></span>
								<span class="cpb-pro-badge-onboarding"><?php esc_html_e( 'Pro', 'cpbwc' ); ?></span>
							</div>
							<h3><?php esc_html_e( 'Text & Fonts', 'cpbwc' ); ?></h3>
							<p><?php esc_html_e( 'Custom text with font options.', 'cpbwc' ); ?></p>
						</div>

						<div class="cpb-feature-item-new">
							<div class="cpb-feature-icon-wrap">
								<span class="dashicons dashicons-admin-generic"></span>
								<span class="cpb-pro-badge-onboarding"><?php esc_html_e( 'Pro', 'cpbwc' ); ?></span>
							</div>
							<h3><?php esc_html_e( 'Restrict Area', 'cpbwc' ); ?></h3>
							<p><?php esc_html_e( 'Allow buyer to design on selected area only.', 'cpbwc' ); ?></p>
						</div>

						<div class="cpb-feature-item-new">
							<div class="cpb-feature-icon-wrap">
								<span class="dashicons dashicons-groups"></span>
								<span class="cpb-pro-badge-onboarding"><?php esc_html_e( 'Pro', 'cpbwc' ); ?></span>
							</div>
							<h3><?php esc_html_e( 'Variation Support', 'cpbwc' ); ?></h3>
							<p><?php esc_html_e( 'Add custom pricing to each element.', 'cpbwc' ); ?></p>
						</div>
					</div>
				</section>

				<section class="cpb-onboarding-card cpb-upgrade-card">
					<div class="cpb-upgrade-header centered">
						<div class="cpb-upgrade-icon">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>
						</div>
						<h2><?php esc_html_e( 'Upgrade to CPB Pro', 'cpbwc' ); ?></h2>
						<p><?php esc_html_e( 'Unlock the full power of Custom Product Builder', 'cpbwc' ); ?></p>
					</div>

					<div class="cpb-upgrade-features">
						<div class="cpb-upgrade-feature-item">
							<div class="cpb-feature-svg-wrap">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
							</div>
							<span><?php esc_html_e( 'Unlimited Products & Templates', 'cpbwc' ); ?></span>
						</div>
						<div class="cpb-upgrade-feature-item">
							<div class="cpb-feature-svg-wrap">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
							</div>
							<span><?php esc_html_e( 'Priority Email Support', 'cpbwc' ); ?></span>
						</div>
						<div class="cpb-upgrade-feature-item">
							<div class="cpb-feature-svg-wrap">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>
							</div>
							<span><?php esc_html_e( 'All Premium Elements & Tools', 'cpbwc' ); ?></span>
						</div>
						<div class="cpb-upgrade-feature-item">
							<div class="cpb-feature-svg-wrap">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
							</div>
							<span><?php esc_html_e( 'Regular Updates Included', 'cpbwc' ); ?></span>
						</div>
					</div>

					<div class="cpb-pricing-container-new">
						<div class="cpb-pricing-box">
							<div class="cpb-price">
								<span class="currency">$</span>
								<span class="amount">59.99</span>
								<span class="period">/year</span>
							</div>
							<p class="cpb-price-note"><?php esc_html_e( 'Cancel anytime • No hidden fees', 'cpbwc' ); ?></p>
						</div>

						<div class="cpb-upgrade-action-new">
							<a href="https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=onboarding-page&utm_campaign=unlock-all-pro-features#cp-pricing-toggle" target="_blank" class="cpb-btn-upgrade-new">
								<?php esc_html_e( 'Unlock All Pro Features', 'cpbwc' ); ?>
								<span class="dashicons dashicons-external"></span>
							</a>
						</div>
					</div>
				</section>

				<section class="cpb-review-card-new">
					<div class="cpb-review-card-content">
						<div class="cpb-review-avatar">WD</div>
						<div class="cpb-review-main">
							<div class="cpb-review-stars">
								<span class="dashicons dashicons-star-filled"></span>
								<span class="dashicons dashicons-star-filled"></span>
								<span class="dashicons dashicons-star-filled"></span>
								<span class="dashicons dashicons-star-filled"></span>
								<span class="dashicons dashicons-star-filled"></span>
							</div>
							<p>"Everything works as it should, fantastic support. Requests and plugin customization fulfilled in a few moments."</p>
							<cite>WordPress Developer - Freelancer</cite>
						</div>
					</div>
				</section>
			</main>

			<footer class="cpb-onboarding-footer">
				<p>
				<?php
				/* translators: %s: Plugin version number. */
				printf( esc_html__( 'Custom Product Builder v%s', 'cpbwc' ), esc_html( $version ) );
				?>
				• <a href="https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=onboarding-page&utm_campaign=read-the-guide" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'cpbwc' ); ?></a> • <a href="https://coderpress.co/support/?utm_source=plugin-cpbwc&utm_medium=onboarding-page&utm_campaign=support" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support', 'cpbwc' ); ?></a></p>
			</footer>

			<div id="cpb-video-modal" class="cpb-video-modal" style="display: none;">
				<div class="cpb-video-modal-content">
					<span class="cpb-video-close">&times;</span>
					<div class="cpb-video-container">
						<iframe id="cpb-video-iframe" src="" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Upgrade Page
	 */
	public function render_upgrade() {
		wp_redirect('https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=onboarding-page&utm_campaign=unlock-all-pro-features#cp-pricing-toggle');
		exit;
	}

	/**
	 * Render Settings Page
	 */
	public function render_settings() {
		$settings = \CustomProductBuilderWC\Settings::get_instance();
		$settings->render_settings_page();
	}

	/**
	 * Open Documentation in new tab script
	 */
	public function open_docs_new_tab_script() {
		?>
		<script type="text/javascript">
			jQuery(document).ready(function($) {
				$('a[href*="page=cpb-documentation"], a[href*="page=cpb-upgrade"]').attr('target', '_blank');
			});
		</script>
		<?php
	}
}