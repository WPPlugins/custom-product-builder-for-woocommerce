<?php
/**
 * Product Builder admin menu and React dashboard shell.
 *
 * @package CustomProductBuilderWC
 */

namespace CustomProductBuilderWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class AdminDashboard
 */
final class AdminDashboard {

	/**
	 * Top-level menu slug (Dashboard).
	 */
	const MENU_SLUG = 'cpb-dashboard';

	/**
	 * Singleton instance.
	 *
	 * @var AdminDashboard|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return AdminDashboard
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_menu_cta_styles' ), 9999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
		add_action( 'admin_init', array( $this, 'suppress_admin_notices' ), 1 );
		add_action( 'admin_footer', array( $this, 'print_get_pro_menu_new_tab_script' ), 20 );
	}

	/**
	 * Whether we are on a Product Builder admin screen.
	 *
	 * @return bool
	 */
	private function is_current_plugin_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		return in_array(
			$page,
			array(
				self::MENU_SLUG,
				'cpb-settings',
				'cpb-custom-orders',
				'cpb-help',
			),
			true
		);
	}

	/**
	 * Remove admin notices on Product Builder screens.
	 */
	public function suppress_admin_notices() {
		if ( ! $this->is_current_plugin_page() ) {
			return;
		}

		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
		remove_all_actions( 'network_admin_notices' );
		remove_all_actions( 'user_admin_notices' );
	}

	/**
	 * Add body class for full-width dashboard layout.
	 *
	 * @param string $classes Space-separated admin body classes.
	 * @return string
	 */
	public function admin_body_class( $classes ) {
		if ( $this->is_current_plugin_page() ) {
			$classes .= ' cpbpwc-full-dashboard';
		}

		return $classes;
	}

	/**
	 * Register Product Builder menu and submenus.
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Product Builder', 'cpbwc' ),
			__( 'Product Builder', 'cpbwc' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_app' ),
			'dashicons-art',
			56
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard', 'cpbwc' ),
			__( 'Dashboard', 'cpbwc' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_app' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Custom Orders', 'cpbwc' ),
			__( 'Custom Orders', 'cpbwc' ),
			'manage_woocommerce',
			'cpb-custom-orders',
			array( $this, 'render_app' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'cpbwc' ),
			__( 'Settings', 'cpbwc' ),
			'manage_woocommerce',
			'cpb-settings',
			array( $this, 'render_app' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Help & Docs', 'cpbwc' ),
			__( 'Help & Docs', 'cpbwc' ),
			'manage_woocommerce',
			'cpb-help',
			array( $this, 'render_app' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Get Pro Now', 'cpbwc' ),
			__( '⭐ Get Pro Now', 'cpbwc' ),
			'manage_woocommerce',
			'cpb-upgrade',
			array( $this, 'render_upgrade_redirect' )
		);
	}

	/**
	 * External upgrade / pricing page URL.
	 *
	 * @param string $utm_medium  UTM medium tag.
	 * @param string $utm_campaign UTM campaign tag.
	 * @return string
	 */
	private function get_upgrade_url( $utm_medium = 'admin-menu', $utm_campaign = 'get-pro-now' ) {
		return sprintf(
			'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=%s&utm_campaign=%s#cp-pricing-toggle',
			rawurlencode( $utm_medium ),
			rawurlencode( $utm_campaign )
		);
	}

	/**
	 * Point Get Pro Now submenu link directly to pricing in a new tab.
	 */
	public function print_get_pro_menu_new_tab_script() {
		$upgrade_url = $this->get_upgrade_url();
		?>
		<script>
		(function () {
			var upgradeUrl = <?php echo wp_json_encode( $upgrade_url ); ?>;
			document.querySelectorAll( 'a[href*="page=cpb-upgrade"]' ).forEach( function ( el ) {
				el.classList.add( 'cpbwc-upgrade-menu-link' );
				el.setAttribute( 'href', upgradeUrl );
				el.setAttribute( 'target', '_blank' );
				el.setAttribute( 'rel', 'noopener noreferrer' );
				if ( el.parentElement ) {
					el.parentElement.classList.add( 'cpbwc-upgrade-menu-item' );
				}
			} );
		}());
		</script>
		<?php
	}

	/**
	 * Redirect Get Pro Now submenu to the upgrade page.
	 */
	public function render_upgrade_redirect() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'cpbwc' ) );
		}

		wp_safe_redirect( esc_url_raw( $this->get_upgrade_url() ) );
		exit;
	}

	/**
	 * Whether the current screen is a Product Builder admin page.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return bool
	 */
	private function is_plugin_admin_page( $hook_suffix ) {
		if ( $this->is_current_plugin_page() ) {
			return true;
		}

		$hooks = array(
			'toplevel_page_' . self::MENU_SLUG,
			self::MENU_SLUG . '_page_cpb-settings',
			self::MENU_SLUG . '_page_cpb-custom-orders',
			self::MENU_SLUG . '_page_cpb-help',
			'product-builder_page_cpb-settings',
			'product-builder_page_cpb-custom-orders',
			'product-builder_page_cpb-help',
		);

		return in_array( $hook_suffix, $hooks, true );
	}

	/**
	 * Map admin page slug to React route id.
	 *
	 * @return string
	 */
	private function get_current_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : self::MENU_SLUG;

		$map = array(
			self::MENU_SLUG     => 'dashboard',
			'cpb-settings'      => 'settings',
			'cpb-custom-orders' => 'custom-orders',
			'cpb-help'          => 'help',
		);

		return isset( $map[ $page ] ) ? $map[ $page ] : 'dashboard';
	}

	/**
	 * Enqueue Get Pro Now sidebar CTA styles on every wp-admin screen.
	 *
	 * @return void
	 */
	public function enqueue_admin_menu_cta_styles() {
		wp_enqueue_style(
			'cpbwc-admin-menu-cta',
			CPBWC_PLUGIN_URL . '/assets/css/admin-menu-cta.css',
			array(),
			CPBWC_VERSION
		);
	}

	/**
	 * Enqueue React dashboard assets.
	 *
	 * @param string $hook_suffix Hook suffix.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( ! $this->is_plugin_admin_page( $hook_suffix ) ) {
			return;
		}

		$asset_file = dirname( CPBWC_PLUGIN_FILE ) . '/build/admin-dashboard.asset.php';
		$script     = CPBWC_PLUGIN_URL . 'build/admin-dashboard.js';
		$style      = CPBWC_PLUGIN_URL . 'build/style-admin-dashboard.css';

		if ( ! file_exists( $asset_file ) ) {
			add_action(
				'admin_footer',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Product Builder dashboard assets are missing. Run npm run build in the plugin folder.', 'cpbwc' ) . '</p></div>';
				}
			);
			return;
		}

		$asset = include $asset_file;
		$deps  = isset( $asset['dependencies'] ) ? $asset['dependencies'] : array();

		if ( ! in_array( 'wp-element', $deps, true ) ) {
			$deps[] = 'wp-element';
		}

		wp_enqueue_style(
			'cpbwc-poppins',
			'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap',
			array(),
			CPBWC_VERSION
		);

		wp_enqueue_style(
			'cpbwc-admin-dashboard',
			$style,
			array( 'cpbwc-poppins' ),
			isset( $asset['version'] ) ? $asset['version'] : CPBWC_VERSION
		);

		wp_enqueue_script(
			'cpbwc-admin-dashboard',
			$script,
			$deps,
			isset( $asset['version'] ) ? $asset['version'] : CPBWC_VERSION,
			true
		);

		wp_set_script_translations( 'cpbwc-admin-dashboard', 'cpbwc' );

		$current_page     = $this->get_current_page();
		$needs_stats      = in_array( $current_page, array( 'dashboard', 'custom-orders' ), true );
		$needs_settings   = ( 'settings' === $current_page );
		$initial_stats    = null;
		$initial_settings = null;

		if ( $needs_stats && class_exists( Admin_Dashboard_Api::class ) && function_exists( 'WC' ) ) {
			try {
				$initial_stats = Admin_Dashboard_Api::get_stats_data();
			} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
				$initial_stats = null;
			}
		}

		if ( $needs_settings && class_exists( Settings::class ) ) {
			$initial_settings = Settings::get_settings_data();
		}

		$cpbwc_admin_config = array(
			'isFree'             => true,
			'upgradeUrl'         => $this->get_upgrade_url( 'admin-dashboard', 'upgrade-to-pro' ),
			'page'               => $current_page,
			'menuSlug'           => self::MENU_SLUG,
			'adminBase'          => admin_url( 'admin.php' ),
			'pageSlugs'          => array(
				'dashboard'     => self::MENU_SLUG,
				'settings'      => 'cpb-settings',
				'custom-orders' => 'cpb-custom-orders',
				'help'          => 'cpb-help',
			),
			'initialStats'       => $initial_stats,
			'initialSettings'    => $initial_settings,
			'restUrl'            => rest_url( 'cpbwc/v1/dashboard-stats' ),
			'restBase'           => rest_url( 'cpbwc/v1' ),
			'settingsRestUrl'    => rest_url( 'cpbwc/v1/settings' ),
			'googleFontsRestUrl' => rest_url( 'cpbwc/v1/google-fonts' ),
			'restNonce'          => wp_create_nonce( 'wp_rest' ),
			'dashboardUrl'       => admin_url( 'admin.php?page=' . self::MENU_SLUG ),
			'customOrdersUrl'    => admin_url( 'admin.php?page=cpb-custom-orders' ),
			'helpUrl'            => admin_url( 'admin.php?page=cpb-help' ),
			'currentUserName'    => wp_get_current_user()->display_name,
			'avatarUrl'          => get_avatar_url( get_current_user_id(), array( 'size' => 64 ) ),
			'settingsUrl'        => admin_url( 'admin.php?page=cpb-settings' ),
			'productsUrl'        => admin_url( 'edit.php?post_type=product' ),
			'newProductUrl'      => admin_url( 'post-new.php?post_type=product' ),
			'ordersUrl'          => admin_url( 'edit.php?post_type=shop_order' ),
			'docsUrl'            => 'https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=admin-dashboard&utm_campaign=help-docs',
			'supportUrl'         => 'https://coderpress.co/support/?utm_source=plugin-cpbwc&utm_medium=admin-dashboard&utm_campaign=support',
			'changelogUrl'       => 'https://coderpress.co/docs/custom-product-builder-for-woocommerce/changelog/?utm_source=plugin-cpbwc&utm_medium=admin-dashboard&utm_campaign=changelog',
			'featureRequestUrl'  => 'https://coderpress.co/support/?utm_source=plugin-cpbwc&utm_medium=admin-dashboard&utm_campaign=feature-request',
			'videoTutorialUrl'   => 'https://youtu.be/_7L23nDoCpg',
			'pluginVersion'      => CPBWC_VERSION,
			'logoUrl'            => $this->get_logo_url(),
			'i18n'               => $this->get_i18n_strings(),
			'proFeatures'        => array(
				__( 'Advanced sales analytics & revenue charts', 'cpbwc' ),
				__( 'Success rate & order completion insights', 'cpbwc' ),
				__( 'Orders by status breakdown', 'cpbwc' ),
				__( 'Recent activity timeline', 'cpbwc' ),
				__( 'TextBox & AI generator settings', 'cpbwc' ),
				__( 'HPOS & block-based checkout compatible', 'cpbwc' ),
			),
		);

		wp_add_inline_script(
			'cpbwc-admin-dashboard',
			'window.cpbpwcAdmin = ' . wp_json_encode( $cpbwc_admin_config ) . ';',
			'before'
		);
	}

	/**
	 * Translated strings for the React dashboard.
	 *
	 * @return array<string, string>
	 */
	private function get_i18n_strings() {
		return array(
			'appTitle'                => __( 'Custom Product Builder', 'cpbwc' ),
			'appSubtitle'             => __( 'For WooCommerce', 'cpbwc' ),
			'adminConsole'            => __( 'Admin console', 'cpbwc' ),
			'dashboardTitle'          => __( 'Product Builder · Dashboard', 'cpbwc' ),
			'dashboardSubtitle'       => __( 'Custom design orders overview — last 7 days', 'cpbwc' ),
			'bannerTitle'             => __( 'Enable the builder on your products', 'cpbwc' ),
			'bannerText'              => __( 'Create personalized products and track design orders from this dashboard.', 'cpbwc' ),
			'dashboard'               => __( 'Dashboard', 'cpbwc' ),
			'settings'                => __( 'Settings', 'cpbwc' ),
			'settingsPageTitle'       => __( 'Product Builder · Settings', 'cpbwc' ),
			'settingsSubtitle'        => __( 'TextBox fonts and AI creative tool configuration', 'cpbwc' ),
			'settingsTabGeneral'      => __( 'General', 'cpbwc' ),
			'settingsTabAi'           => __( 'AI Creative Tool', 'cpbwc' ),
			'textboxSettingsTitle'    => __( 'TextBox Settings', 'cpbwc' ),
			'textboxSettingsDesc'     => __( 'Configure default settings for the TextBox feature on the product page.', 'cpbwc' ),
			'fontFamiliesLabel'       => __( 'Font families for TextBox', 'cpbwc' ),
			'fontFamiliesHint'        => __( 'Select Google Font families available on the product page TextBox.', 'cpbwc' ),
			'fontPlaceholder'         => __( 'Search Google Fonts…', 'cpbwc' ),
			'searchFonts'             => __( 'Search Google Fonts', 'cpbwc' ),
			'noFontsFound'            => __( 'No fonts found.', 'cpbwc' ),
			'loadingFonts'            => __( 'Loading font library…', 'cpbwc' ),
			'addFont'                 => __( 'Add font', 'cpbwc' ),
			'removeFont'              => __( 'Remove', 'cpbwc' ),
			'aiSettingsTitle'         => __( 'AI Creative Tool Settings', 'cpbwc' ),
			'aiSettingsDesc'          => __( 'Configure OpenAI DALL-E integration for AI image generation.', 'cpbwc' ),
			'aiEnabledLabel'          => __( 'Enable AI Creative Tool', 'cpbwc' ),
			'aiEnabledHint'           => __( 'Allow customers to generate images using AI in the builder.', 'cpbwc' ),
			'openaiKeyLabel'          => __( 'OpenAI API Key', 'cpbwc' ),
			'openaiKeyPlaceholder'    => __( 'Enter your API key', 'cpbwc' ),
			'openaiKeyPlaceholderSet' => __( 'Leave blank to keep current key', 'cpbwc' ),
			'openaiKeyHint'           => __( 'Your OpenAI API key for DALL-E image generation.', 'cpbwc' ),
			'aiPrefixLabel'           => __( 'Default Prompt Prefix', 'cpbwc' ),
			'aiPrefixHint'            => __( 'Added to every user prompt for better AI results.', 'cpbwc' ),
			'saveChanges'             => __( 'Save changes', 'cpbwc' ),
			'saving'                  => __( 'Saving…', 'cpbwc' ),
			'saveSuccess'             => __( 'Settings saved successfully.', 'cpbwc' ),
			'saveError'               => __( 'Could not save settings. Please try again.', 'cpbwc' ),
			'customOrdersPageTitle'   => __( 'Product Builder · Custom Orders', 'cpbwc' ),
			'helpPageTitle'           => __( 'Product Builder · Help & Docs', 'cpbwc' ),
			'customOrders'            => __( 'Custom Orders', 'cpbwc' ),
			'helpDocs'                => __( 'Help & Docs', 'cpbwc' ),
			'lightMode'               => __( 'Light mode', 'cpbwc' ),
			'darkMode'                => __( 'Dark mode', 'cpbwc' ),
			'loading'                 => __( 'Loading dashboard…', 'cpbwc' ),
			'loadError'               => __( 'Could not load dashboard data. Please refresh the page.', 'cpbwc' ),
			'orderDetailsLoadError'   => __( 'Could not load order details. Please try again.', 'cpbwc' ),
			'settingsLoadError'       => __( 'Could not load settings. Please refresh the page.', 'cpbwc' ),
			'builderProducts'         => __( 'Builder Products', 'cpbwc' ),
			'builderProductsHint'     => __( 'Products with designer enabled', 'cpbwc' ),
			'ordersWithDesign'        => __( 'Orders with Designs', 'cpbwc' ),
			'ordersWithDesignHint'    => __( 'Completed & in-progress design orders', 'cpbwc' ),
			'totalRevenue'            => __( 'Total Revenue', 'cpbwc' ),
			'totalRevenueHint'        => __( 'Lifetime revenue from design orders', 'cpbwc' ),
			'avgOrderValue'           => __( 'Avg. Order Value', 'cpbwc' ),
			'avgOrderValueHint'       => __( 'Average per design order', 'cpbwc' ),
			'view'                    => __( 'View', 'cpbwc' ),
			'revenueOverview'         => __( 'Revenue Overview', 'cpbwc' ),
			'last7Days'               => __( 'Last 7 days — orders with custom designs', 'cpbwc' ),
			'dateRange'               => __( 'Date range', 'cpbwc' ),
			'last7DaysShort'          => __( 'Last 7 days', 'cpbwc' ),
			'last14Days'              => __( 'Last 14 days', 'cpbwc' ),
			'last30Days'              => __( 'Last 30 days', 'cpbwc' ),
			'last90Days'              => __( 'Last 90 days', 'cpbwc' ),
			'dateRangeHint'           => __( 'Select a start date, then an end date.', 'cpbwc' ),
			'selectMonth'             => __( 'Select a month.', 'cpbwc' ),
			'selectYear'              => __( 'Select a year.', 'cpbwc' ),
			'previousMonth'           => __( 'Previous month', 'cpbwc' ),
			'nextMonth'               => __( 'Next month', 'cpbwc' ),
			'previousYear'            => __( 'Previous year', 'cpbwc' ),
			'nextYear'                => __( 'Next year', 'cpbwc' ),
			'previousYears'           => __( 'Previous years', 'cpbwc' ),
			'nextYears'               => __( 'Next years', 'cpbwc' ),
			'recentOrders'            => __( 'Recent Orders', 'cpbwc' ),
			'orders'                  => __( 'Orders', 'cpbwc' ),
			'ordersByStatus'          => __( 'Orders by Status', 'cpbwc' ),
			'viewAll'                 => __( 'View all', 'cpbwc' ),
			'order'                   => __( 'Order', 'cpbwc' ),
			'customer'                => __( 'Customer', 'cpbwc' ),
			'status'                  => __( 'Status', 'cpbwc' ),
			'total'                   => __( 'Total', 'cpbwc' ),
			'date'                    => __( 'Date', 'cpbwc' ),
			'noOrders'                => __( 'No custom design orders yet.', 'cpbwc' ),
			'noChartData'             => __( 'No revenue data for this period.', 'cpbwc' ),
			'customOrdersIntro'       => __( 'Orders that include at least one personalized product design.', 'cpbwc' ),
			'helpIntro'               => __( 'Documentation, tutorials, and support for Custom Product Builder.', 'cpbwc' ),
			'helpGettingStarted'      => __( 'GETTING STARTED', 'cpbwc' ),
			'helpHeroTitle'           => __( 'Get started in 5 minutes', 'cpbwc' ),
			'helpHeroDesc'            => __( 'Watch a quick walkthrough of how to enable the builder, upload canvases, and publish your first customizable product.', 'cpbwc' ),
			'watchTutorial'           => __( 'Watch tutorial', 'cpbwc' ),
			'readDocs'                => __( 'Read the guide', 'cpbwc' ),
			'helpCardDocsTitle'       => __( 'Documentation', 'cpbwc' ),
			'helpCardDocsDesc'        => __( 'Step-by-step guides for every feature', 'cpbwc' ),
			'helpCardSupportTitle'    => __( 'Support', 'cpbwc' ),
			'helpCardSupportDesc'     => __( 'Get help from our expert team', 'cpbwc' ),
			'helpCardChangelogTitle'  => __( 'Changelog', 'cpbwc' ),
			'helpCardChangelogDesc'   => __( 'See what\'s new in each release', 'cpbwc' ),
			'helpCardFeatureTitle'    => __( 'Feature Request', 'cpbwc' ),
			'helpCardFeatureDesc'     => __( 'Suggest improvements for the plugin', 'cpbwc' ),
			'helpTestimonialQuote'    => __( '"Everything works as it should, fantastic support. Requests and plugin customization fulfilled in a few moments."', 'cpbwc' ),
			'helpTestimonialName'     => __( 'Jordan Davies', 'cpbwc' ),
			'helpTestimonialRole'     => __( 'Owner, Print District Co.', 'cpbwc' ),
			'contactSupport'          => __( 'Contact Support', 'cpbwc' ),
			'createProduct'           => __( 'Create Builder Product', 'cpbwc' ),
			'goodMorning'             => __( 'Good morning', 'cpbwc' ),
			'goodAfternoon'           => __( 'Good afternoon', 'cpbwc' ),
			'goodEvening'             => __( 'Good evening', 'cpbwc' ),
			'orderCompletion'         => __( 'Order completion', 'cpbwc' ),
			'successRate'             => __( 'Success rate', 'cpbwc' ),
			'averageSales'            => __( 'Average sales', 'cpbwc' ),
			'viewStatus'              => __( 'View orders', 'cpbwc' ),
			'recentActivity'          => __( 'Recent activity', 'cpbwc' ),
			'noActivity'              => __( 'No recent activity.', 'cpbwc' ),
			'activityOrderPlaced'     => __( 'placed design order', 'cpbwc' ),
			'ordersActivity'          => __( 'Orders Activity', 'cpbwc' ),
			'peakDay'                 => __( 'peak day', 'cpbwc' ),
			'allTime'                 => __( 'All time', 'cpbwc' ),
			'statusDraft'             => __( 'Draft', 'cpbwc' ),
			'statusProcessing'        => __( 'Processing', 'cpbwc' ),
			'statusCompleted'         => __( 'Completed', 'cpbwc' ),
			'statusFailed'            => __( 'Failed', 'cpbwc' ),
			'statusRefunded'          => __( 'Refunded', 'cpbwc' ),
			'statusPending'           => __( 'Pending', 'cpbwc' ),
			'statusOther'             => __( 'Other', 'cpbwc' ),
			'orderDetails'            => __( 'Order details', 'cpbwc' ),
			'designAssets'            => __( 'Design & Assets', 'cpbwc' ),
			'viewDesignAssets'        => __( 'View design & assets', 'cpbwc' ),
			'downloadAssets'          => __( 'Download design & assets (.zip)', 'cpbwc' ),
			'uploadedAsset'           => __( 'Uploaded asset', 'cpbwc' ),
			'billingAddress'          => __( 'Billing address', 'cpbwc' ),
			'orderItems'              => __( 'Order items', 'cpbwc' ),
			'openInWooCommerce'       => __( 'Open in WooCommerce', 'cpbwc' ),
			'previous'                => __( 'Previous', 'cpbwc' ),
			'next'                    => __( 'Next', 'cpbwc' ),
			'proBadge'                => __( 'PRO', 'cpbwc' ),
			'proFeature'              => __( 'Premium Feature', 'cpbwc' ),
			'proFeatureDesc'          => __( 'Upgrade to Pro to unlock analytics, custom orders, and advanced settings.', 'cpbwc' ),
			'upgradeToPro'            => __( 'Upgrade to Pro', 'cpbwc' ),
			'upgradeNow'              => __( 'Upgrade Now', 'cpbwc' ),
			'unlockProTitle'          => __( 'Unlock Pro Features', 'cpbwc' ),
			'unlockProDesc'           => __( 'Take your product builder to the next level with these powerful features:', 'cpbwc' ),
			'noThanks'                => __( 'No thanks', 'cpbwc' ),
		);
	}

	/**
	 * Plugin logo URL.
	 *
	 * @return string
	 */
	private function get_logo_url() {
		$icon = dirname( CPBWC_PLUGIN_FILE ) . '/assets/images/icon.png';
		if ( file_exists( $icon ) ) {
			return CPBWC_PLUGIN_URL . 'assets/images/icon.png';
		}

		$fallback = dirname( CPBWC_PLUGIN_FILE ) . '/assets/images/icon-128x128.png';
		if ( file_exists( $fallback ) ) {
			return CPBWC_PLUGIN_URL . 'assets/images/icon-128x128.png';
		}

		return 'https://ps.w.org/custom-product-builder-for-woocommerce/assets/icon-128x128.png';
	}

	/**
	 * Render React mount node.
	 */
	public function render_app() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'cpbwc' ) );
		}
		?>
		<div id="cpbpwc-admin-dashboard-root" class="cpbpwc-admin-dashboard-root"></div>
		<?php
	}
}
