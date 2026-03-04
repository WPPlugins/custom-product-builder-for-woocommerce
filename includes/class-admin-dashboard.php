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
			wp_redirect('https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc');
			exit;
		}
	}

	/**
	 * Render Dashboard
	 */
	public function render_dashboard() {
		$logo_url = CPBWC_PLUGIN_URL . 'assets/images/icon-128x128.png';
		?>
		<div class="cpb-dashboard-container">
			<div class="cpb-dashboard-wrap">
				<div class="cpb-header-banner">
					<div class="cpb-logo-wrap">
						<img src="<?php echo esc_url($logo_url); ?>" alt="CoderPress Logo" class="cpb-logo">
					</div>
					<h1>Custom Product Builder</h1>
					<p>Transform your WooCommerce store into a fully functional product design studio. Professional tools for professional stores.</p>
				</div>

				<div class="cpb-main-content">
					<div class="cpb-video-section">
						<div class="cpb-section-title">
							<h2>How to Create Your First Product Layout with CPB (step by step)</h2>
							<p>CPB makes it easy to create custom product designers in WordPress. You can watch the video tutorial or read our guide on how to create your first product.</p>
						</div>
						<div class="cpb-video-wrapper">
							<div class="cpb-video-placeholder">
								<a href="#" id="cpb-open-video-modal" data-video-id="7iBEgabLyAU">
									<span class="dashicons dashicons-video-alt3"></span>
									<span>Click Here to Watch Video</span>
								</a>
							</div>
						</div>
						<div class="cpb-video-footer">
							<a href="<?php echo esc_url ( admin_url('post-new.php?post_type=product') ); ?>" target="_blank" class="cpb-btn cpb-btn-primary">Create Your First Product</a>
							<a href="https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc" target="_blank" class="cpb-btn cpb-btn-secondary">Read the Full Guide</a>
						</div>
					</div>

					<div id="cpb-video-modal" class="cpb-video-modal" style="display: none;">
						<div class="cpb-video-modal-content">
							<span class="cpb-video-close">&times;</span>
							<div class="cpb-video-container">
								<iframe id="cpb-video-iframe" src="" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
							</div>
						</div>
					</div>

					<div class="cpb-challenge-section">
						<div class="cpb-challenge-content">
							<div class="cpb-challenge-text">
								<h3>Take the CPB Challenge</h3>
								<p>Create your first product layout with our guided setup wizard in less than 5 minutes to experience the CPB difference.</p>
								<a href="https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc" target="_blank" class="cpb-btn cpb-btn-challenge">Start the CPB Challenge</a>
							</div>
							<div class="cpb-challenge-steps">
								<h4>Complete the CPB Challenge and get up and running within 5 minutes.</h4>
								<ul>
									<li><span class="dashicons dashicons-marker"></span> Name Your Product</li>
									<li><span class="dashicons dashicons-marker"></span> Select a Template</li>
									<li><span class="dashicons dashicons-marker"></span> Add Elements & Tools</li>
									<li><span class="dashicons dashicons-marker"></span> Save & Publish</li>
								</ul>
							</div>
						</div>
					</div>

					<div class="cpb-features-section">
						<div class="cpb-section-title">
							<h2>CPB Features</h2>
							<p>CPB is both easy to use and extremely powerful. We have tons of helpful features that allow us to give you everything you need from a product builder.</p>
						</div>
						<div class="cpb-features-grid-new">
							<div class="cpb-feature-item">
								<span class="dashicons dashicons-layout"></span>
								<div>
									<h4>Drag & Drop Builder</h4>
									<p>Easily create an amazing form in just a few minutes without writing any code.</p>
								</div>
							</div>
							<div class="cpb-feature-item">
								<span class="dashicons dashicons-admin-appearance"></span>
								<div>
									<h4>Custom Elements</h4>
									<p>Add unlimited cliparts, shapes, and design assets for your customers to use.</p>
								</div>
							</div>
							<div class="cpb-feature-item">
								<span class="dashicons dashicons-smartphone"></span>
								<div>
									<h4>Responsive Mobile Friendly</h4>
									<p>CPB is 100% responsive meaning it works on mobile, tablets & desktop.</p>
								</div>
							</div>
							<div class="cpb-feature-item">
								<span class="dashicons dashicons-edit"></span>
								<div>
									<h4>Drawing Tool</h4>
									<p>Eanbles freehand drawing directly on the product with adjustable pen colors.</p>
								</div>
							</div>
							<div class="cpb-feature-item">
								<span class="dashicons dashicons-format-chat"></span>
								<div>
									<h4>Text & Fonts</h4>
									<p>Buyers can add text, change colors, adjust font sizes, and select from various fonts.</p>
								</div>
							</div>
							<div class="cpb-feature-item">
								<span class="dashicons dashicons-images-alt2"></span>
								<div>
									<h4>Image Uploads</h4>
									<p>Allow buyers to upload their own images to be printed on products.</p>
								</div>
							</div>
							<div class="cpb-feature-item">
								<span class="dashicons dashicons-cart"></span>
								<div>
									<h4>Variation Support</h4>
									<p>Full support for WooCommerce variations with dynamic pricing.</p>
								</div>
							</div>
							<div class="cpb-feature-item">
								<span class="dashicons dashicons-printer"></span>
								<div>
									<h4>Ready to Print</h4>
									<p>Get high-quality design snapshots directly in your admin panel for production.</p>
								</div>
							</div>
						</div>
						<div class="cpb-features-footer">
							<a href="https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc" target="_blank" class="cpb-btn cpb-btn-secondary">See All Features</a>
						</div>
					</div>

					<div class="cpb-upgrade-pro-section">
						<span class="cpb-badge-value">Best Value</span>
						<div class="cpb-upgrade-content">
							<div class="cpb-upgrade-info">
								<h3>Lifetime Unlimited</h3>
								<p class="cpb-upgrade-desc">One-time payment. Unlimited websites. Lifetime updates and priority support included.</p>
								
								<div class="cpb-upgrade-grid">
									<ul>
										<li><span>✔</span> Lifetime Updates</li>
										<li><span>✔</span> Unlimited Websites</li>
									</ul>
									<ul>
										<li><span>✔</span> Lifetime Support</li>
										<li><span>✔</span> All Premium Features</li>
									</ul>
								</div>
							</div>
							
							<div class="cpb-pricing-box">
								<div class="price">
									<span class="currency">$</span>
									<span class="amount">699</span>
									<span class="period">one-time</span>
								</div>
								<span class="sub-price">No renewals • No hidden fees</span>
								<a href="https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc#cp-pricing-toggle" target="_blank" class="cpb-btn cpb-btn-pro-large">Get Lifetime Unlimited</a>
							</div>
						</div>
					</div>

					<div class="cpb-testimonials-section">
						<div class="cpb-section-title">
							<h2>Testimonials</h2>
						</div>
						<div class="cpb-testimonial-card">
							<div class="testimonial-avatar">
								<span class="dashicons dashicons-admin-users"></span>
							</div>
							<div class="testimonial-content">
								<p>"Everything works as it should, fantastic support. Requests and plugin customization fulfilled in a few moments."</p>
								<strong>WordPress Developer, Freelancer</strong>
							</div>
						</div>
						<div class="cpb-testimonial-card">
							<div class="testimonial-avatar">
								<span class="dashicons dashicons-admin-users"></span>
							</div>
							<div class="testimonial-content">
								<p>"App works great, Syed helped me troubleshoot and everything. Definitely recommend it!"</p>
								<strong>Founder, Suni Solutions</strong>
							</div>
						</div>
					</div>
				</div>

				<div class="cpb-action-bar">
					<a href="<?php echo esc_url ( admin_url('post-new.php?post_type=product') ); ?>" target="_blank" class="cpb-btn cpb-btn-primary">Create Your First Product</a>
					<a href="https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc#cp-pricing-toggle" target="_blank" class="cpb-btn cpb-btn-secondary">Upgrade to CPB Pro <span class="dashicons dashicons-arrow-right-alt2"></span></a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Upgrade Page
	 */
	public function render_upgrade() {
		wp_redirect('https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin&utm_medium=plugins-page&utm_campaign=cpbwc#cp-pricing-toggle');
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