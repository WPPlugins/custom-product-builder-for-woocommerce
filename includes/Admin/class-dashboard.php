<?php
/**
 * Product Builder admin menu and React dashboard shell.
 *
 * @package CustomProductBuilderProWC
 */

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

/**
 * Class Dashboard
 */
class Dashboard {

	/**
	 * Top-level menu slug (Dashboard).
	 */
	const MENU_SLUG = 'cpbpwc-pro';

	/**
	 * Wizard setup page slug.
	 */
	const WIZARD_SLUG = 'cpbpwc-wizard-setup';

	/**
	 * Dashboard constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_title_hooks' ), 99 );
		add_action( 'admin_menu', array( $this, 'hide_submenu_until_wizard_done' ), PHP_INT_MAX );
		add_action( 'admin_menu', array( $this, 'redirect_freemius_account_to_wizard' ), PHP_INT_MAX );
		add_action( 'admin_page_access_denied', array( $this, 'redirect_freemius_account_to_wizard' ) );
		add_action( 'current_screen', array( $this, 'ensure_admin_screen_title' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
		add_filter( 'parent_file', array( $this, 'filter_parent_file' ) );
		add_action( 'admin_init', array( $this, 'suppress_admin_notices' ), 1 );
		add_action( 'admin_init', array( $this, 'maybe_redirect_wizard' ), 5 );
		add_action( 'admin_head', array( $this, 'print_freemius_activation_layout_fix' ), 20 );
		add_action( 'admin_head', array( $this, 'print_setup_pending_menu_css' ), 20 );
	}

	/**
	 * Collapse empty admin chrome above Freemius activation forms.
	 *
	 * @return void
	 */
	public function print_freemius_activation_layout_fix() {
		if ( ! function_exists( 'cpbpwc_freemius_ui_active' ) || ! cpbpwc_freemius_ui_active() ) {
			return;
		}
		?>
		<style id="cpbpwc-freemius-activation-layout">
			body.cpbpwc-freemius-activation #wpcontent,
			body.cpbpwc-freemius-activation #wpbody,
			body.cpbpwc-freemius-activation #wpbody-content {
				padding-top: 0 !important;
				margin-top: 0 !important;
			}
			body.cpbpwc-freemius-activation #wpbody-content > .wrap {
				margin-top: 12px;
			}
			body.cpbpwc-freemius-activation #cpbpwc-admin-dashboard-root {
				display: none !important;
				min-height: 0 !important;
				height: 0 !important;
				margin: 0 !important;
				padding: 0 !important;
			}
		</style>
		<?php
	}

	/**
	 * Hide the Product Builder flyout until setup is finished.
	 *
	 * @return void
	 */
	public function print_setup_pending_menu_css() {
		if ( ! $this->admin_nav_locked() ) {
			return;
		}
		?>
		<style id="cpbpwc-setup-pending-menu">
			#toplevel_page_cpbpwc-pro .wp-submenu,
			#toplevel_page_cpbpwc-pro .wp-menu-arrow {
				display: none !important;
			}
		</style>
		<?php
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
				self::WIZARD_SLUG,
				'cpbpwc-settings',
				'cpbpwc-custom-orders',
				'cpbpwc-toolkit',
				'cpbpwc-help',
			),
			true
		);
	}

	/**
	 * Remove WordPress / third-party admin notices on Product Builder screens.
	 */
	public function suppress_admin_notices() {
		if ( ! $this->is_current_plugin_page() ) {
			return;
		}

		if ( function_exists( 'cpbpwc_freemius_ui_active' ) && cpbpwc_freemius_ui_active() ) {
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
		if ( $this->admin_nav_locked() ) {
			$classes .= ' cpbpwc-setup-pending';
		}

		if ( function_exists( 'cpbpwc_freemius_ui_active' ) && cpbpwc_freemius_ui_active() ) {
			return $classes . ' cpbpwc-freemius-activation';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		$our_pages = array(
			self::MENU_SLUG,
			self::WIZARD_SLUG,
			'cpbpwc-settings',
			'cpbpwc-custom-orders',
			'cpbpwc-toolkit',
			'cpbpwc-help',
		);

		if ( in_array( $page, $our_pages, true ) ) {
			$classes .= ' cpbpwc-full-dashboard';
			if ( self::WIZARD_SLUG === $page ) {
				$classes .= ' cpbpwc-wizard-fullpage cpbpwc-wizard-fullscreen';
			}
		}

		return $classes;
	}

	/**
	 * Whether Dashboard, Toolkit, and the other sections must stay hidden.
	 *
	 * True until the setup wizard is completed or skipped.
	 *
	 * @return bool
	 */
	private function admin_nav_locked() {
		return class_exists( Onboarding_Api::class ) && Onboarding_Api::should_show_onboarding();
	}

	/**
	 * Register Product Builder menu and submenus.
	 */
	public function register_menu() {
		$plugin_name      = function_exists( 'cpbpwc_get_plugin_name' ) ? cpbpwc_get_plugin_name() : __( 'Custom Product Builder For Woocommerce', 'cpbpwc' );
		$plugin_menu_name = function_exists( 'cpbpwc_get_plugin_menu_name' ) ? cpbpwc_get_plugin_menu_name() : __( 'Product Builder', 'cpbpwc' );
		$nav_locked       = $this->admin_nav_locked();

		add_menu_page(
			$nav_locked ? __( 'Setup Wizard', 'cpbpwc' ) : $plugin_name,
			$plugin_menu_name,
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_app' ),
			'dashicons-art',
			56
		);

		// Keep the wizard URL registered. Parent null so it never appears in the flyout.
		add_submenu_page(
			null,
			__( 'Setup Wizard', 'cpbpwc' ),
			__( 'Setup Wizard', 'cpbpwc' ),
			'manage_woocommerce',
			self::WIZARD_SLUG,
			array( $this, 'render_app' )
		);

		if ( $nav_locked ) {
			return;
		}

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard', 'cpbpwc' ),
			__( 'Dashboard', 'cpbpwc' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_app' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Custom Orders', 'cpbpwc' ),
			__( 'Custom Orders', 'cpbpwc' ),
			'manage_woocommerce',
			'cpbpwc-custom-orders',
			array( $this, 'render_app' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Toolkit', 'cpbpwc' ),
			__( 'Toolkit', 'cpbpwc' ),
			'manage_woocommerce',
			'cpbpwc-toolkit',
			array( $this, 'render_app' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'cpbpwc' ),
			__( 'Settings', 'cpbpwc' ),
			'manage_woocommerce',
			'cpbpwc-settings',
			array( $this, 'render_app' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Help & Docs', 'cpbpwc' ),
			__( 'Help & Docs', 'cpbpwc' ),
			'manage_woocommerce',
			'cpbpwc-help',
			array( $this, 'render_app' )
		);
	}

	/**
	 * Leave only the Product Builder parent until the wizard is finished.
	 *
	 * WordPress clones the parent as a submenu item, and Freemius adds Upgrade
	 * later on admin_menu. Both are removed so the flyout stays closed.
	 *
	 * @return void
	 */
	public function hide_submenu_until_wizard_done() {
		if ( ! $this->admin_nav_locked() ) {
			return;
		}

		global $submenu;

		if ( isset( $submenu[ self::MENU_SLUG ] ) ) {
			// WordPress clones the parent item and Freemius appends Upgrade after add_menu_page.
			$submenu[ self::MENU_SLUG ] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
	}

	/**
	 * Keep Product Builder highlighted while the wizard is the current screen.
	 *
	 * @param string $parent_file Parent menu slug.
	 * @return string
	 */
	public function filter_parent_file( $parent_file ) {
		if ( $this->admin_nav_locked() && $this->is_current_plugin_page() ) {
			return self::MENU_SLUG;
		}

		return $parent_file;
	}

	/**
	 * Ensure $title is a string before admin-header.php runs strip_tags() (PHP 8.1+).
	 *
	 * Hidden submenu pages (parent null) often leave $title unset.
	 *
	 * @return void
	 */
	public function register_admin_title_hooks() {
		$hooks = array(
			'toplevel_page_' . self::MENU_SLUG,
			self::MENU_SLUG . '_page_cpbpwc-custom-orders',
			self::MENU_SLUG . '_page_cpbpwc-toolkit',
			self::MENU_SLUG . '_page_cpbpwc-settings',
			self::MENU_SLUG . '_page_cpbpwc-help',
			'admin_page_' . self::WIZARD_SLUG,
		);

		foreach ( $hooks as $hook ) {
			add_action( 'load-' . $hook, array( $this, 'set_admin_page_title' ) );
		}
	}

	/**
	 * Set the global admin page title for Product Builder screens.
	 *
	 * @return void
	 */
	public function set_admin_page_title() {
		global $title;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : self::MENU_SLUG;

		$plugin_menu_name = function_exists( 'cpbpwc_get_plugin_menu_name' ) ? cpbpwc_get_plugin_menu_name() : __( 'Product Builder', 'cpbpwc' );
		$titles = array(
			self::MENU_SLUG          => $plugin_menu_name,
			self::WIZARD_SLUG        => __( 'Setup Wizard', 'cpbpwc' ),
			'cpbpwc-custom-orders' => __( 'Custom Orders', 'cpbpwc' ),
			'cpbpwc-toolkit'       => __( 'Toolkit', 'cpbpwc' ),
			'cpbpwc-help'          => __( 'Help & Docs', 'cpbpwc' ),
			'cpbpwc-settings'      => __( 'Settings', 'cpbpwc' ),
		);

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Admin screen title is set via global $title on load-{hook}.
		$title = isset( $titles[ $page ] ) ? $titles[ $page ] : $plugin_menu_name;
	}

	/**
	 * Keep the admin screen title set for hidden Product Builder pages.
	 *
	 * @return void
	 */
	public function ensure_admin_screen_title() {
		if ( ! $this->is_current_plugin_page() ) {
			return;
		}

		$this->set_admin_page_title();
	}

	/**
	 * Freemius sends a successful licence activation to the account screen.
	 *
	 * That screen is not registered (Account menu is off), so WordPress shows
	 * "Sorry, you are not allowed to access this page." Send the merchant to
	 * the wizard instead, before that denial runs.
	 *
	 * @return void
	 */
	public function redirect_freemius_account_to_wizard() {
		if ( wp_doing_ajax() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! in_array( $page, array( 'cpbpwc-pro-account', 'cpbpwc-pro-contact', 'cpbpwc-pro-pricing' ), true ) ) {
			return;
		}

		if ( function_exists( 'cpbpwc_premium_license_pending' ) && cpbpwc_premium_license_pending() ) {
			$target = admin_url( 'admin.php?page=' . self::MENU_SLUG );
		} elseif ( class_exists( Onboarding_Api::class ) && Onboarding_Api::should_show_onboarding() ) {
			$target = admin_url( 'admin.php?page=' . self::WIZARD_SLUG );
		} else {
			$target = admin_url( 'admin.php?page=' . self::MENU_SLUG );
		}

		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * License screen first, then the wizard. Dashboard stays closed until the wizard is done.
	 *
	 * @return void
	 */
	public function maybe_redirect_wizard() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! is_admin() ) {
			return;
		}

		if ( ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}

		$fs_ui           = function_exists( 'cpbpwc_freemius_ui_active' ) && cpbpwc_freemius_ui_active();
		$premium_code    = function_exists( 'cpbpwc_is_premium_codebase' ) && cpbpwc_is_premium_codebase();
		$license_active  = function_exists( 'cpbpwc_is_premium' ) && cpbpwc_is_premium();
		$pending         = function_exists( 'cpbpwc_freemius_is_pending_activation' ) && cpbpwc_freemius_is_pending_activation();
		$activation_flag = (bool) get_option( 'cpbpwc_pro_do_activation_redirect', false );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		$on_license_screen = function_exists( 'cpbpwc_is_freemius_license_screen' ) && cpbpwc_is_freemius_license_screen();
		$license_pending   = $premium_code && ! $license_active && ! $pending;

		// No wizard or other plugin screen until the premium licence is active.
		if ( $license_pending ) {
			if ( $activation_flag && ( $on_license_screen || $this->is_current_plugin_page() ) ) {
				delete_option( 'cpbpwc_pro_do_activation_redirect' );
			}
			if ( ! $on_license_screen && $this->is_current_plugin_page() && function_exists( 'cpbpwc_open_freemius_license_screen' ) ) {
				cpbpwc_open_freemius_license_screen();
			}
			if ( $on_license_screen || $this->is_current_plugin_page() ) {
				return;
			}
		}

		// Licence just became active on a Freemius screen: continue to the wizard.
		if ( $on_license_screen || ( $fs_ui && ! $this->is_current_plugin_page() ) ) {
			if ( $premium_code && $license_active && ! $pending && self::WIZARD_SLUG !== $page && $this->admin_nav_locked() ) {
				wp_safe_redirect( admin_url( 'admin.php?page=' . self::WIZARD_SLUG ) );
				exit;
			}
			return;
		}

		if ( ! class_exists( Onboarding_Api::class ) ) {
			return;
		}

		$needs_wizard = Onboarding_Api::should_show_onboarding();
		$wizard_url   = admin_url( 'admin.php?page=' . self::WIZARD_SLUG );

		if ( ! $needs_wizard && self::WIZARD_SLUG === $page ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG ) );
			exit;
		}

		if ( $needs_wizard && self::WIZARD_SLUG !== $page && $this->is_current_plugin_page() ) {
			wp_safe_redirect( $wizard_url );
			exit;
		}
	}

	/**
	 * Whether the current screen is a Product Builder admin page.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return bool
	 */
	private function is_plugin_admin_page( $hook_suffix ) {
		// Always allow when ?page= matches (reliable across WP menu hook naming).
		if ( $this->is_current_plugin_page() ) {
			return true;
		}

		$hooks = array(
			'toplevel_page_' . self::MENU_SLUG,
			self::MENU_SLUG . '_page_cpbpwc-settings',
			self::MENU_SLUG . '_page_cpbpwc-custom-orders',
			self::MENU_SLUG . '_page_cpbpwc-toolkit',
			self::MENU_SLUG . '_page_cpbpwc-help',
			self::MENU_SLUG . '_page_' . self::WIZARD_SLUG,
			'admin_page_' . self::WIZARD_SLUG,
			'product-builder_page_cpbpwc-settings',
			'product-builder_page_cpbpwc-custom-orders',
			'product-builder_page_cpbpwc-toolkit',
			'product-builder_page_cpbpwc-help',
			'product-builder_page_' . self::MENU_SLUG,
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
			self::MENU_SLUG          => 'dashboard',
			self::WIZARD_SLUG        => 'wizard-setup',
			'cpbpwc-settings'      => 'settings',
			'cpbpwc-custom-orders' => 'custom-orders',
			'cpbpwc-toolkit'       => 'toolkit',
			'cpbpwc-help'          => 'help',
		);

		return isset( $map[ $page ] ) ? $map[ $page ] : 'dashboard';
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

		if ( function_exists( 'cpbpwc_freemius_ui_active' ) && cpbpwc_freemius_ui_active() ) {
			return;
		}

		$asset_file = dirname( CPBPWC_PLUGIN_FILE ) . '/build/admin-dashboard.asset.php';
		$script     = CPBPWC_PLUGIN_URL . 'build/admin-dashboard.js';
		$style      = CPBPWC_PLUGIN_URL . 'build/style-admin-dashboard.css';

		if ( ! file_exists( $asset_file ) ) {
			add_action(
				'admin_footer',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Product Builder dashboard assets are missing. Run npm run build in the plugin folder.', 'cpbpwc' ) . '</p></div>';
				} 
			);
			return;
		}

		$asset = include $asset_file;

		$deps = isset( $asset['dependencies'] ) ? $asset['dependencies'] : array();
		if ( ! in_array( 'wp-element', $deps, true ) ) {
			$deps[] = 'wp-element';
		}

		wp_enqueue_style(
			'cpbpwc-poppins',
			'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap',
			array(),
			CPBPWC_VERSION
		);

		wp_enqueue_style(
			'cpbpwc-admin-dashboard',
			$style,
			array( 'cpbpwc-poppins' ),
			isset( $asset['version'] ) ? $asset['version'] : CPBPWC_VERSION
		);
		wp_style_add_data( 'cpbpwc-admin-dashboard', 'rtl', 'replace' );

		wp_enqueue_script(
			'cpbpwc-admin-dashboard',
			$script,
			$deps,
			isset( $asset['version'] ) ? $asset['version'] : CPBPWC_VERSION,
			true
		);

		wp_set_script_translations( 'cpbpwc-admin-dashboard', 'cpbpwc' );

		$current_page   = $this->get_current_page();

		$needs_stats    = in_array( $current_page, array( 'dashboard', 'custom-orders' ), true );
		$needs_settings = ( 'settings' === $current_page );
		$initial_stats  = null;
		$initial_settings = null;

		if ( $needs_stats ) {
			$initial_stats = self::get_empty_stats_payload();
			if ( class_exists( Admin_Dashboard_Api::class ) && function_exists( 'WC' ) ) {
				try {
					$loaded = Admin_Dashboard_Api::get_stats_data();
					if ( is_array( $loaded ) ) {
						$initial_stats = $loaded;
					}
				} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
					// Keep empty bootstrap payload.
				}
			}
		}

		if ( $needs_settings && class_exists( Settings::class ) ) {
			$initial_settings = Settings::get_settings_data();
		}

		$cpbpwc_is_premium_tier = function_exists( 'cpbpwc_is_premium' ) && cpbpwc_is_premium();

		$cpbpwc_admin_config = array(
			'isPremium'           => $cpbpwc_is_premium_tier,
			'isFree'              => ! $cpbpwc_is_premium_tier,
			'proBuilderModules'   => function_exists( 'cpbpwc_get_pro_builder_module_keys' ) ? cpbpwc_get_pro_builder_module_keys() : array(),
			'proAddons'           => function_exists( 'cpbpwc_get_pro_addon_ids' ) ? cpbpwc_get_pro_addon_ids() : array(),
			'currencySymbol'      => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '$',
			'showOnboarding'      => class_exists( Onboarding_Api::class ) ? Onboarding_Api::should_show_onboarding() : false,
			'upgradeUrl'          => function_exists( 'cpbpwc_get_upgrade_url' ) ? cpbpwc_get_upgrade_url( 'admin-dashboard', 'upgrade-to-pro' ) : '',
			'proFeatures'         => function_exists( 'cpbpwc_get_pro_features' ) ? cpbpwc_get_pro_features() : array(),
			'onboardingRestUrl'   => $this->get_rest_endpoint( 'cpbpwc/v1/onboarding/product' ),
			'onboardingCompleteUrl' => $this->get_rest_endpoint( 'cpbpwc/v1/onboarding/complete' ),
			'onboardingUploadUrl' => $this->get_rest_endpoint( 'cpbpwc/v1/onboarding/upload' ),
			'mediaRestUrl'        => $this->get_rest_endpoint( 'wp/v2/media' ),
			'page'             => $current_page,
			'menuSlug'         => self::MENU_SLUG,
			'adminBase'        => admin_url( 'admin.php' ),
			'pageSlugs'        => array(
				'dashboard'      => self::MENU_SLUG,
				'wizard-setup'   => self::WIZARD_SLUG,
				'settings'       => 'cpbpwc-settings',
				'custom-orders'  => 'cpbpwc-custom-orders',
				'toolkit'        => 'cpbpwc-toolkit',
				'help'           => 'cpbpwc-help',
			),
			'initialStats'     => $initial_stats,
			'initialSettings'  => $initial_settings,
			'initialToolkit'   => class_exists( Toolkit_Api::class ) ? Toolkit_Api::get_all_data() : array(),
			'restUrl'          => $this->get_rest_endpoint( 'cpbpwc/v1/dashboard-stats' ),
			'restBase'         => $this->get_rest_endpoint( 'cpbpwc/v1' ),
			'settingsRestUrl'  => $this->get_rest_endpoint( 'cpbpwc/v1/settings' ),
			'toolkitRestUrl'   => $this->get_rest_endpoint( 'cpbpwc/v1/toolkit' ),
			'googleFontsRestUrl' => $this->get_rest_endpoint( 'cpbpwc/v1/google-fonts' ),
			'customFontsRestUrl' => $this->get_rest_endpoint( 'cpbpwc/v1/custom-fonts' ),
			'restNonce'        => wp_create_nonce( 'wp_rest' ),
			'dashboardUrl'     => admin_url( 'admin.php?page=' . self::MENU_SLUG ),
			'wizardSetupUrl'   => admin_url( 'admin.php?page=' . self::WIZARD_SLUG ),
			'customOrdersUrl'  => admin_url( 'admin.php?page=cpbpwc-custom-orders' ),
			'toolkitUrl'       => admin_url( 'admin.php?page=cpbpwc-toolkit' ),
			'helpUrl'          => admin_url( 'admin.php?page=cpbpwc-help' ),
			'currentUserName'  => wp_get_current_user()->display_name,
			'avatarUrl'        => get_avatar_url( get_current_user_id(), array( 'size' => 64 ) ),
			'settingsUrl'      => admin_url( 'admin.php?page=cpbpwc-settings' ),
			'productsUrl'   => admin_url( 'edit.php?post_type=product' ),
			'newProductUrl' => admin_url( 'post-new.php?post_type=product' ),
			'ordersUrl'     => admin_url( 'edit.php?post_type=shop_order' ),
			'docsUrl'            => 'https://coderpress.co/docs/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=admin-dashboard&utm_campaign=help-docs',
			'supportUrl'         => 'https://coderpress.co/support/?utm_source=plugin-cpbwc&utm_medium=admin-dashboard&utm_campaign=support',
			'changelogUrl'       => 'https://coderpress.co/docs/custom-product-builder-for-woocommerce/changelog/?utm_source=plugin-cpbwc&utm_medium=admin-dashboard&utm_campaign=changelog',
			'featureRequestUrl'  => 'https://coderpress.co/support/?utm_source=plugin-cpbwc&utm_medium=admin-dashboard&utm_campaign=feature-request',
			'videoTutorialUrl'   => 'https://youtu.be/_7L23nDoCpg',
			/**
			 * Getting-started video on the Help page. Return '' to fall back to the
			 * external videoTutorialUrl link instead of the bundled file.
			 *
			 * @param string $src Video URL.
			 */
			'videoTutorialSrc'      => (string) apply_filters( 'cpbpwc_tutorial_video_src', $this->get_tutorial_asset_url( 'getting-started.webm' ) ),
			'videoTutorialPoster'   => (string) apply_filters( 'cpbpwc_tutorial_video_poster', $this->get_tutorial_asset_url( 'getting-started-poster.jpg' ) ),
			'videoTutorialDuration' => '1:13',
			'shopUrl'               => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ),
			'pluginVersion' => CPBPWC_VERSION,
			'logoUrl'       => $this->get_logo_url(),
			'i18n'          => array(
				'appTitle'       => function_exists( 'cpbpwc_get_plugin_name' ) ? cpbpwc_get_plugin_name() : __( 'Custom Product Builder For Woocommerce', 'cpbpwc' ),
				'appSubtitle'    => '',
				'adminConsole'   => __( 'Admin console', 'cpbpwc' ),
				'dashboardTitle' => __( 'Product Builder · Dashboard', 'cpbpwc' ),
				'dashboardSubtitle' => __( 'Custom design orders overview — last 7 days', 'cpbpwc' ),
				'dashboardDragWidgetHint' => __( 'Drag widgets using the handle to customize your dashboard layout.', 'cpbpwc' ),
				'dashboardLayoutEdit' => __( 'Customize dashboard layout', 'cpbpwc' ),
				'dashboardLayoutDone' => __( 'Done customizing layout', 'cpbpwc' ),
				'dashboardResetLayout' => __( 'Reset layout', 'cpbpwc' ),
				'dashboardDragWidgetStatBuilder' => __( 'Drag Builder Products widget', 'cpbpwc' ),
				'dashboardDragWidgetStatOrders' => __( 'Drag Orders with Designs widget', 'cpbpwc' ),
				'dashboardDragWidgetStatRevenue' => __( 'Drag Total Revenue widget', 'cpbpwc' ),
				'dashboardDragWidgetStatAvg' => __( 'Drag Avg. Order Value widget', 'cpbpwc' ),
				'dashboardDragWidgetRevenueChart' => __( 'Drag Average sales widget', 'cpbpwc' ),
				'dashboardDragWidgetSuccessGauge' => __( 'Drag Success rate widget', 'cpbpwc' ),
				'dashboardDragWidgetCompletion' => __( 'Drag Order completion widget', 'cpbpwc' ),
				'dashboardDragWidgetStatusDonut' => __( 'Drag Orders by Status widget', 'cpbpwc' ),
				'dashboardDragWidgetRecentOrders' => __( 'Drag Recent Orders widget', 'cpbpwc' ),
				'dashboardDragWidgetRecentActivity' => __( 'Drag Recent activity widget', 'cpbpwc' ),
				'bannerTitle'    => __( 'Enable the builder on your products', 'cpbpwc' ),
				'bannerText'     => __( 'Create personalized products and track design orders from this dashboard.', 'cpbpwc' ),
				'dashboard'      => __( 'Dashboard', 'cpbpwc' ),
				'settings'       => __( 'Settings', 'cpbpwc' ),
				'settingsPageTitle' => __( 'Product Builder · Settings', 'cpbpwc' ),
				'settingsSubtitle' => __( 'Store-wide data options for Product Builder.', 'cpbpwc' ),
				'privacySettingsTitle' => __( 'Data retention', 'cpbpwc' ),
				'privacySettingsDesc' => __( 'Control what happens to plugin data when the plugin is deleted from WordPress.', 'cpbpwc' ),
				'deleteDataOnUninstallLabel' => __( 'Delete plugin data on uninstall', 'cpbpwc' ),
				'deleteDataOnUninstallHint' => __( 'When enabled, removing the plugin will delete settings, product builder meta, cached AI images, and uploaded design files. Customer orders in WooCommerce are not removed.', 'cpbpwc' ),
				'textboxSettingsTitle' => __( 'TextBox Settings', 'cpbpwc' ),
				'textboxSettingsDesc' => __( 'Configure default settings for the TextBox feature on the product page.', 'cpbpwc' ),
				'fontFamiliesLabel' => __( 'Font families for TextBox', 'cpbpwc' ),
				'fontFamiliesHint' => __( 'Select Google Font families available on the product page TextBox.', 'cpbpwc' ),
				'fontPlaceholder' => __( 'Search Google Fonts…', 'cpbpwc' ),
				'searchFonts'    => __( 'Search Google Fonts', 'cpbpwc' ),
				'noFontsFound'   => __( 'No fonts found.', 'cpbpwc' ),
				'loadingFonts'   => __( 'Loading font library…', 'cpbpwc' ),
				'addFont'        => __( 'Add font', 'cpbpwc' ),
				'removeFont'     => __( 'Remove', 'cpbpwc' ),
				'aiSettingsTitle' => __( 'AI Creative Tool Settings', 'cpbpwc' ),
				'aiSettingsDesc' => __( 'Configure OpenAI DALL-E integration for AI image generation.', 'cpbpwc' ),
				'aiEnabledLabel' => __( 'Enable AI Creative Tool', 'cpbpwc' ),
				'aiEnabledHint'  => __( 'Allow customers to generate images using AI in the builder.', 'cpbpwc' ),
				'openaiKeyLabel' => __( 'OpenAI API Key', 'cpbpwc' ),
				'openaiKeyPlaceholder' => __( 'Enter your API key', 'cpbpwc' ),
				'openaiKeyPlaceholderSet' => __( 'Leave blank to keep current key', 'cpbpwc' ),
				'openaiKeyHint'  => __( 'Your OpenAI API key for DALL-E image generation.', 'cpbpwc' ),
				'openaiKeyConfigured' => __( 'An API key is saved. Click "Change key" to replace it.', 'cpbpwc' ),
				'openaiKeyChange'     => __( 'Change key', 'cpbpwc' ),
				'openaiKeyCancelChange' => __( 'Cancel', 'cpbpwc' ),
				'openaiKeySavedHint' => __( 'Your OpenAI API key was saved.', 'cpbpwc' ),
				'openaiKeySaveError' => __( 'Settings saved, but the OpenAI API key could not be stored. Please enter it again and save.', 'cpbpwc' ),
				'aiPrefixLabel'  => __( 'Default Prompt Prefix', 'cpbpwc' ),
				'aiPrefixHint'   => __( 'Added to every user prompt for better AI results.', 'cpbpwc' ),
				'saveChanges'    => __( 'Save changes', 'cpbpwc' ),
				'saving'         => __( 'Saving…', 'cpbpwc' ),
				'saveSuccess'    => __( 'Settings saved successfully.', 'cpbpwc' ),
				'saveError'      => __( 'Could not save settings. Please try again.', 'cpbpwc' ),
				'customOrdersPageTitle' => __( 'Product Builder · Custom Orders', 'cpbpwc' ),
				'helpPageTitle'  => __( 'Product Builder · Help & Docs', 'cpbpwc' ),
				'customOrders'   => __( 'Custom Orders', 'cpbpwc' ),
				'helpDocs'       => __( 'Help & Docs', 'cpbpwc' ),
				'lightMode'      => __( 'Light mode', 'cpbpwc' ),
				'darkMode'       => __( 'Dark mode', 'cpbpwc' ),
				'loading'        => __( 'Loading dashboard…', 'cpbpwc' ),
				'loadError'      => __( 'Could not load dashboard data. Please refresh the page.', 'cpbpwc' ),
				'settingsLoadError' => __( 'Could not load settings. Please refresh the page.', 'cpbpwc' ),
				'builderProducts' => __( 'Builder Products', 'cpbpwc' ),
				'builderProductsHint' => __( 'Products with designer enabled', 'cpbpwc' ),
				'ordersWithDesign' => __( 'Orders with Designs', 'cpbpwc' ),
				'ordersWithDesignHint' => __( 'Completed & in-progress design orders', 'cpbpwc' ),
				'totalRevenue'   => __( 'Total Revenue', 'cpbpwc' ),
				'totalRevenueHint' => __( 'Lifetime revenue from design orders', 'cpbpwc' ),
				'avgOrderValue'  => __( 'Avg. Order Value', 'cpbpwc' ),
				'avgOrderValueHint' => __( 'Average per design order', 'cpbpwc' ),
				'view'           => __( 'View', 'cpbpwc' ),
				'revenueOverview' => __( 'Revenue Overview', 'cpbpwc' ),
				'last7Days'      => __( 'Last 7 days — orders with custom designs', 'cpbpwc' ),
				'dateRange'      => __( 'Date range', 'cpbpwc' ),
				'last7DaysShort' => __( 'Last 7 days', 'cpbpwc' ),
				'last14Days'     => __( 'Last 14 days', 'cpbpwc' ),
				'last30Days'     => __( 'Last 30 days', 'cpbpwc' ),
				'last90Days'     => __( 'Last 90 days', 'cpbpwc' ),
				'dateRangeHint'  => __( 'Select a start date, then an end date.', 'cpbpwc' ),
				'selectMonth'    => __( 'Select a month.', 'cpbpwc' ),
				'selectYear'     => __( 'Select a year.', 'cpbpwc' ),
				'previousMonth'  => __( 'Previous month', 'cpbpwc' ),
				'nextMonth'      => __( 'Next month', 'cpbpwc' ),
				'previousYear'   => __( 'Previous year', 'cpbpwc' ),
				'nextYear'       => __( 'Next year', 'cpbpwc' ),
				'previousYears'  => __( 'Previous years', 'cpbpwc' ),
				'nextYears'      => __( 'Next years', 'cpbpwc' ),
				'recentOrders'   => __( 'Recent Orders', 'cpbpwc' ),
				'orders'         => __( 'Orders', 'cpbpwc' ),
				'ordersByStatus' => __( 'Orders by Status', 'cpbpwc' ),
				'viewAll'        => __( 'View all', 'cpbpwc' ),
				'order'          => __( 'Order', 'cpbpwc' ),
				'customer'       => __( 'Customer', 'cpbpwc' ),
				'status'         => __( 'Status', 'cpbpwc' ),
				'total'          => __( 'Total', 'cpbpwc' ),
				'date'           => __( 'Date', 'cpbpwc' ),
				'noOrders'       => __( 'No custom design orders yet.', 'cpbpwc' ),
				'noChartData'    => __( 'No revenue data for this period.', 'cpbpwc' ),
				'customOrdersIntro' => __( 'Orders that include at least one personalized product design.', 'cpbpwc' ),
				'helpIntro'      => sprintf(
					/* translators: %s: plugin name */
					__( 'Documentation, tutorials, and support for %s.', 'cpbpwc' ),
					function_exists( 'cpbpwc_get_plugin_name' ) ? cpbpwc_get_plugin_name() : __( 'Custom Product Builder For Woocommerce', 'cpbpwc' )
				),
				'helpGettingStarted' => __( 'GETTING STARTED', 'cpbpwc' ),
				'helpHeroTitle'  => __( 'Get started in 5 minutes', 'cpbpwc' ),
				'helpHeroDesc'   => __( 'A short walkthrough of the current version: turn on modules, set up a product, and see what your customers get on the product page.', 'cpbpwc' ),
				'watchTutorial'  => __( 'Watch tutorial', 'cpbpwc' ),
				'readDocs'       => __( 'Read the guide', 'cpbpwc' ),
				'helpCardDocsTitle' => __( 'Documentation', 'cpbpwc' ),
				'helpCardDocsDesc' => __( 'Step-by-step guides for every feature', 'cpbpwc' ),
				'helpCardSupportTitle' => __( 'Support', 'cpbpwc' ),
				'helpCardSupportDesc' => __( 'Get help from our expert team', 'cpbpwc' ),
				'helpCardChangelogTitle' => __( 'Changelog', 'cpbpwc' ),
				'helpCardChangelogDesc' => __( 'See what\'s new in each release', 'cpbpwc' ),
				'helpCardFeatureTitle' => __( 'Feature Request', 'cpbpwc' ),
				'helpCardFeatureDesc' => __( 'Suggest improvements for the plugin', 'cpbpwc' ),
				'helpTestimonialQuote' => __( '"Everything works as it should, fantastic support. Requests and plugin customization fulfilled in a few moments."', 'cpbpwc' ),
				'helpTestimonialName' => __( 'Jordan Davies', 'cpbpwc' ),
				'helpTestimonialRole' => __( 'Owner, Print District Co.', 'cpbpwc' ),
				'contactSupport' => __( 'Contact Support', 'cpbpwc' ),
				'helpVideoLabel'     => __( 'Getting started with Custom Product Builder', 'cpbpwc' ),
				'helpVideoUpdated'   => __( 'Updated', 'cpbpwc' ),
				'helpVideoMeta'      => __( '1:13 · shows the current admin screens', 'cpbpwc' ),
				'helpChaptersTitle'  => __( 'In this video', 'cpbpwc' ),
				'helpChapterToolkit' => __( 'Turn on the tools you need', 'cpbpwc' ),
				'helpChapterEnable'  => __( 'Enable the builder on a product', 'cpbpwc' ),
				'helpChapterTemplate' => __( 'Pick a builder template', 'cpbpwc' ),
				'helpChapterAssets'  => __( 'Add your product images', 'cpbpwc' ),
				'helpChapterFeatures' => __( 'Choose features per product', 'cpbpwc' ),
				'helpChapterSave'    => __( 'Save the product', 'cpbpwc' ),
				'helpChapterCustomer' => __( 'What your customers see', 'cpbpwc' ),
				'helpChapterCart'    => __( 'Preview and add to cart', 'cpbpwc' ),
				'helpChapterOrders'  => __( 'Find designs in Custom Orders', 'cpbpwc' ),
				'helpSetupTitle'     => __( 'Quick setup', 'cpbpwc' ),
				'helpSetupDesc'      => __( 'Four steps from install to your first customizable product.', 'cpbpwc' ),
				'helpStepToolkitTitle' => __( 'Turn on modules', 'cpbpwc' ),
				'helpStepToolkitDesc' => __( 'Choose the tools customers can use, like text, clipart and drawing.', 'cpbpwc' ),
				'helpStepToolkitCta' => __( 'Open Toolkit', 'cpbpwc' ),
				'helpStepProductTitle' => __( 'Set up a product', 'cpbpwc' ),
				'helpStepProductDesc' => __( 'Edit a product, switch on Enable Builder and click Configure Designer.', 'cpbpwc' ),
				'helpStepProductCta' => __( 'Go to Products', 'cpbpwc' ),
				'helpStepTestTitle'  => __( 'Try it as a customer', 'cpbpwc' ),
				'helpStepTestDesc'   => __( 'Open the product page, design something and add it to the cart.', 'cpbpwc' ),
				'helpStepTestCta'    => __( 'Visit your shop', 'cpbpwc' ),
				'helpStepOrdersTitle' => __( 'Handle the orders', 'cpbpwc' ),
				'helpStepOrdersDesc' => __( 'See every customized order and the customer\'s design in one place.', 'cpbpwc' ),
				'helpStepOrdersCta'  => __( 'Open Custom Orders', 'cpbpwc' ),
				'helpFaqTitle'       => __( 'Common questions', 'cpbpwc' ),
				'helpFaqDesc'        => __( 'Quick answers to what store owners ask most.', 'cpbpwc' ),
				'helpFaqModesQ'      => __( 'What do Global, Individual and Disable mean?', 'cpbpwc' ),
				'helpFaqModesA'      => __( 'In Configure Designer, each feature has a dropdown. Global uses the settings from Toolkit, so you change them once for every product. Individual lets you set options for this product only. Disable hides the feature on this product.', 'cpbpwc' ),
				'helpFaqBgQ'         => __( 'How do customers remove the background from an image?', 'cpbpwc' ),
				'helpFaqBgA'         => __( 'In Toolkit, click the gear on Clipart & Elements and turn on One-Click Background Removal. For photos customers upload, open Custom Template settings and turn on Allow Background Isolation. You can also set this per product in Configure Designer. Customers then see a Remove BG button on the image; the first use takes a few seconds while it loads in the browser.', 'cpbpwc' ),
				'helpFaqFontsQ'      => __( 'How do I add my own fonts?', 'cpbpwc' ),
				'helpFaqFontsA'      => __( 'Open Toolkit, click the gear on Custom Text and add your font families. Uploaded fonts appear in the font list on the product page.', 'cpbpwc' ),
				'helpFaqAreaQ'       => __( 'Can I limit where customers place their design?', 'cpbpwc' ),
				'helpFaqAreaA'       => __( 'Yes. In Configure Designer → Assets, click Design area under a canvas and draw the printable area. Text and clipart stay inside it.', 'cpbpwc' ),
				'helpFaqPrintQ'      => __( 'How do I get print-ready files?', 'cpbpwc' ),
				'helpFaqPrintA'      => __( 'In Toolkit → Design Download settings, set the print size and DPI, and choose PDF or a file without the product mockup. For one product, set Design Download to Individual in Configure Designer to also offer a transparent PNG.', 'cpbpwc' ),
				'helpFaqOrdersQ'     => __( 'Where do I find a customer\'s design after they order?', 'cpbpwc' ),
				'helpFaqOrdersA'     => __( 'Open Product Builder → Custom Orders. Every order with a design is listed there; click View to see the design on the product.', 'cpbpwc' ),
				'createProduct'  => __( 'Create Builder Product', 'cpbpwc' ),
				'goodMorning'    => __( 'Good morning', 'cpbpwc' ),
				'goodAfternoon'  => __( 'Good afternoon', 'cpbpwc' ),
				'goodEvening'    => __( 'Good evening', 'cpbpwc' ),
				'orderCompletion' => __( 'Order completion', 'cpbpwc' ),
				'successRate'    => __( 'Success rate', 'cpbpwc' ),
				'averageSales'   => __( 'Average sales', 'cpbpwc' ),
				'viewStatus'     => __( 'View orders', 'cpbpwc' ),
				'recentActivity' => __( 'Recent activity', 'cpbpwc' ),
				'noActivity'     => __( 'No recent activity.', 'cpbpwc' ),
				'activityOrderPlaced' => __( 'placed design order', 'cpbpwc' ),
				'ordersActivity' => __( 'Orders Activity', 'cpbpwc' ),
				'peakDay'        => __( 'peak day', 'cpbpwc' ),
				'allTime'        => __( 'All time', 'cpbpwc' ),
				'statusDraft'    => __( 'Draft', 'cpbpwc' ),
				'statusProcessing' => __( 'Processing', 'cpbpwc' ),
				'statusCompleted' => __( 'Completed', 'cpbpwc' ),
				'statusFailed'   => __( 'Failed', 'cpbpwc' ),
				'statusRefunded' => __( 'Refunded', 'cpbpwc' ),
				'statusPending'  => __( 'Pending', 'cpbpwc' ),
				'statusOther'    => __( 'Other', 'cpbpwc' ),
				'orderDetails'   => __( 'Order details', 'cpbpwc' ),
				'designAssets'   => __( 'Design & Assets', 'cpbpwc' ),
				'viewDesignAssets' => __( 'View design & assets', 'cpbpwc' ),
				'downloadAssets' => __( 'Download design & assets (.zip)', 'cpbpwc' ),
				'uploadedAsset'  => __( 'Uploaded asset', 'cpbpwc' ),
				'billingAddress' => __( 'Billing address', 'cpbpwc' ),
				'orderItems'     => __( 'Order items', 'cpbpwc' ),
				'openInWooCommerce' => __( 'Open in WooCommerce', 'cpbpwc' ),
				'previous'       => __( 'Previous', 'cpbpwc' ),
				'next'           => __( 'Next', 'cpbpwc' ),
				'toolkit'        => __( 'Toolkit', 'cpbpwc' ),
				'toolkitDisableAll' => __( 'Disable all modules', 'cpbpwc' ),
				'toolkitDisableAllConfirm' => __( 'Disable all builder modules store-wide? You can turn them on again from each card.', 'cpbpwc' ),
				'toolkitDisableAllDone' => __( 'All builder modules disabled.', 'cpbpwc' ),
				'toolkitEnableAll' => __( 'Enable all modules', 'cpbpwc' ),
				'toolkitEnableAllConfirm' => __( 'Enable all builder modules included in your plan? Pro-only modules stay off on the free plan.', 'cpbpwc' ),
				'toolkitEnableAllDone' => __( 'Builder modules enabled.', 'cpbpwc' ),
				'proBadge'       => __( 'PRO', 'cpbpwc' ),
				'upgradeToPro'   => __( 'Upgrade to Pro', 'cpbpwc' ),
				'unlockProTitle' => __( 'Unlock Pro Features', 'cpbpwc' ),
				'unlockProDesc'  => __( 'Upgrade to Pro to access advanced analytics, settings, toolkit addons, and the full product builder experience.', 'cpbpwc' ),
				'noThanks'       => __( 'No thanks', 'cpbpwc' ),
				'onboardingWelcomeTitle' => sprintf(
					/* translators: %s: plugin name */
					__( 'Welcome to %s', 'cpbpwc' ),
					function_exists( 'cpbpwc_get_plugin_name' ) ? cpbpwc_get_plugin_name() : __( 'Custom Product Builder For Woocommerce', 'cpbpwc' )
				),
				'onboardingWelcomeDesc'  => __( 'Let\'s publish your first customizable product in a few quick steps.', 'cpbpwc' ),
				'onboardingBrandTagline' => __( 'Design, customize, and launch personalized products on your WooCommerce store.', 'cpbpwc' ),
				'onboardingStepProduct'  => __( 'Product details', 'cpbpwc' ),
				'onboardingStepImage'    => __( 'Product image', 'cpbpwc' ),
				'onboardingStepBuilder'  => __( 'Builder type', 'cpbpwc' ),
				'onboardingStepCanvas'   => __( 'Canvas', 'cpbpwc' ),
				'onboardingStepFeatures' => __( 'Features', 'cpbpwc' ),
				'onboardingStepPublish'  => __( 'Publish', 'cpbpwc' ),
				'onboardingProductName'  => __( 'Product name', 'cpbpwc' ),
				'onboardingProductPrice' => __( 'Regular price', 'cpbpwc' ),
				'onboardingProductQty'   => __( 'Stock quantity', 'cpbpwc' ),
				'onboardingProductNameHint' => __( 'This is the name customers will see in your store.', 'cpbpwc' ),
				'onboardingUploadImage'  => __( 'Upload product image', 'cpbpwc' ),
				'onboardingUploadCanvas'   => __( 'Upload canvas background', 'cpbpwc' ),
				'onboardingCanvasHint'     => __( 'Optional: the printable area customers design on. You can use your product photo if you skip this.', 'cpbpwc' ),
				'onboardingSimpleBuilder'  => __( 'Simple Builder', 'cpbpwc' ),
				'onboardingAdvancedBuilder' => __( 'Advanced Builder', 'cpbpwc' ),
				'onboardingSimpleDesc'     => __( 'Fast, clean, theme-friendly builder experience.', 'cpbpwc' ),
				'onboardingAdvancedDesc'   => __( 'Visual canvas builder with multi-view support.', 'cpbpwc' ),
				'onboardingFeatureClipart'   => __( 'Clipart & Elements', 'cpbpwc' ),
				'onboardingFeatureDraw'      => __( 'Draw Tool', 'cpbpwc' ),
				'onboardingFeatureText'      => __( 'Custom Text', 'cpbpwc' ),
				'onboardingFeaturePreview'   => __( 'Design Preview', 'cpbpwc' ),
				'onboardingFeatureDownload'  => __( 'Design Download', 'cpbpwc' ),
				'onboardingFeatureReset'     => __( 'Reset Design', 'cpbpwc' ),
				'onboardingFeatureBgUpload'  => __( 'Custom Template', 'cpbpwc' ),
				'onboardingFeatureAi'        => __( 'AI Creative', 'cpbpwc' ),
				'onboardingPublishTitle'     => __( 'Ready to publish?', 'cpbpwc' ),
				'onboardingPublishDesc'      => __( 'Your product will be published and the builder will be enabled immediately.', 'cpbpwc' ),
				'onboardingPublishBtn'       => __( 'Publish product', 'cpbpwc' ),
				'onboardingPublishing'       => __( 'Publishing…', 'cpbpwc' ),
				'onboardingSkip'             => __( 'Skip setup', 'cpbpwc' ),
				'onboardingBack'             => __( 'Back', 'cpbpwc' ),
				'onboardingContinue'         => __( 'Continue', 'cpbpwc' ),
				'onboardingSuccessTitle'     => __( 'Product published!', 'cpbpwc' ),
				'onboardingSuccessDesc'      => __( 'Your builder product is live. You can customize it further anytime from Products.', 'cpbpwc' ),
				'onboardingViewProduct'      => __( 'View product', 'cpbpwc' ),
				'onboardingGoToolkit'        => __( 'Go to Toolkit', 'cpbpwc' ),
				'onboardingGoDashboard'      => __( 'Go to Toolkit', 'cpbpwc' ),
				'onboardingError'            => __( 'Something went wrong. Please try again.', 'cpbpwc' ),
				'onboardingUploadInvalid'    => __( 'Upload failed. Please try a different image.', 'cpbpwc' ),
				'onboardingUploadForbidden'  => __( 'You do not have permission to upload files.', 'cpbpwc' ),
				'onboardingUploadTooLarge'   => __( 'The image exceeds the server upload size limit.', 'cpbpwc' ),
				'onboardingUploadMissing'    => __( 'Upload is not available. Refresh the page and try again.', 'cpbpwc' ),
				'onboardingSupportedImageFormats' => __( 'PNG, JPEG, WEBP', 'cpbpwc' ),
				'onboardingCanvasRequired'   => __( 'Add at least one canvas image & Clipart to continue.', 'cpbpwc' ),
				'onboardingUploadTypeHint'   => __( 'Unsupported file type. Supported formats: PNG, JPEG, and WEBP.', 'cpbpwc' ),
				'onboardingMediaLibraryUnavailable' => __( 'Media library is still loading. Use the upload box or refresh the page.', 'cpbpwc' ),
				'onboardingGetStarted'       => __( 'Get started', 'cpbpwc' ),
			),
		);

		wp_add_inline_script(
			'cpbpwc-admin-dashboard',
			'window.cpbpwcAdmin = ' . wp_json_encode( $cpbpwc_admin_config ) . ';',
			'before'
		);
	}

	/**
	 * Build a REST endpoint URL that works even when pretty permalinks /wp-json/ rewrites fail.
	 *
	 * @param string $path REST path (e.g. cpbpwc/v1/dashboard-stats).
	 * @return string
	 */
	private function get_rest_endpoint( $path ) {
		$path = ltrim( (string) $path, '/' );

		if ( function_exists( 'rest_url' ) ) {
			return esc_url_raw( rest_url( $path ) );
		}

		return add_query_arg( 'rest_route', '/' . $path, trailingslashit( home_url( '/' ) ) );
	}

	/**
	 * Empty dashboard stats for first activation / bootstrap fallback.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_empty_stats_payload() {
		return Admin_Dashboard_Api::get_empty_stats_payload();
	}

	/**
	 * URL of a bundled tutorial file, versioned by its modified time so a new
	 * video or poster is never served from the browser cache.
	 *
	 * @param string $file File name inside assets/video.
	 * @return string Empty when the file is not bundled.
	 */
	private function get_tutorial_asset_url( $file ) {
		$path = dirname( CPBPWC_PLUGIN_FILE ) . '/assets/video/' . $file;
		if ( ! file_exists( $path ) ) {
			return '';
		}
		return add_query_arg( 'ver', (string) filemtime( $path ), CPBPWC_PLUGIN_URL . 'assets/video/' . $file );
	}

	/**
	 * Plugin logo URL.
	 *
	 * @return string
	 */
	private function get_logo_url() {
		$icon = dirname( CPBPWC_PLUGIN_FILE ) . '/assets/images/icon.png';
		if ( file_exists( $icon ) ) {
			return CPBPWC_PLUGIN_URL . 'assets/images/icon.png';
		}

		$local_icon = dirname( CPBPWC_PLUGIN_FILE ) . '/assets/images/icon-128x128.png';
		if ( file_exists( $local_icon ) ) {
			return CPBPWC_PLUGIN_URL . 'assets/images/icon-128x128.png';
		}

		return 'https://ps.w.org/custom-product-builder-for-woocommerce/assets/icon-128x128.png';
	}

	/**
	 * Render React mount node.
	 */
	public function render_app() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'cpbpwc' ) );
		}

		if ( function_exists( 'cpbpwc_freemius_ui_active' ) && cpbpwc_freemius_ui_active() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		?>
		<div id="cpbpwc-admin-dashboard-root" class="cpbpwc-admin-dashboard-root">
			<?php
			if ( 'cpbpwc-toolkit' === $page ) {
				$this->render_toolkit_skeleton();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Placeholder shown until the React app mounts (React replaces the root's
	 * contents). Mirrors components/ToolkitSkeleton.jsx.
	 *
	 * @return void
	 */
	private function render_toolkit_skeleton() {
		$bar = static function ( $class = '', $style = '' ) {
			printf(
				'<span class="cpbpwc-dash__skeleton %1$s" style="%2$s" aria-hidden="true"></span>',
				esc_attr( $class ),
				esc_attr( $style )
			);
		};
		?>
		<div class="cpbpwc-dash cpbpwc-dash--light" data-theme="light" id="cpbpwc-toolkit-preload">
			<script>
				( function () {
					try {
						var t = window.localStorage.getItem( 'cpbpwc_admin_theme' ) === 'dark' ? 'dark' : 'light';
						var el = document.getElementById( 'cpbpwc-toolkit-preload' );
						el.className = 'cpbpwc-dash cpbpwc-dash--' + t;
						el.setAttribute( 'data-theme', t );
					} catch ( e ) {}
				}() );
			</script>
			<div class="cpbpwc-dash__shell">
				<div class="cpbpwc-dash__bg" aria-hidden="true"></div>
				<header class="cpbpwc-dash__glass cpbpwc-dash__nav">
					<div class="cpbpwc-dash__nav-left">
						<?php $bar( '', 'width:36px;height:36px;border-radius:10px;' ); ?>
						<div class="cpbpwc-dash__nav-pills">
							<?php
							foreach ( array( 88, 112, 72, 76, 92 ) as $width ) {
								$bar( '', 'width:' . (int) $width . 'px;height:32px;border-radius:999px;' );
							}
							?>
						</div>
					</div>
					<div class="cpbpwc-dash__nav-right">
						<?php $bar( '', 'width:36px;height:36px;border-radius:50%;' ); ?>
						<?php $bar( '', 'width:110px;height:36px;border-radius:999px;' ); ?>
					</div>
				</header>
				<div class="cpbpwc-dash__content">
					<div class="cpbpwc-dash__page-title">
						<h1><?php esc_html_e( 'Toolkit', 'cpbpwc' ); ?></h1>
					</div>
					<div class="cpbpwc-toolkit-skeleton" role="status" aria-busy="true" aria-label="<?php esc_attr_e( 'Loading toolkit', 'cpbpwc' ); ?>">
						<div class="cpbpwc-toolkit-skeleton__toolbar">
							<?php $bar( 'cpbpwc-toolkit-skeleton__search' ); ?>
							<div class="cpbpwc-toolkit-skeleton__filters">
								<?php $bar( 'cpbpwc-toolkit-skeleton__filter' ); ?>
								<?php $bar( 'cpbpwc-toolkit-skeleton__filter' ); ?>
							</div>
							<div class="cpbpwc-toolkit-skeleton__bulk">
								<?php $bar(); ?>
							</div>
						</div>
						<div class="cpbpwc-dash__glass cpbpwc-dash__toolkit">
							<div class="cpbpwc-dash__toolkit-grid">
								<?php for ( $i = 0; $i < 9; $i++ ) : ?>
									<div class="cpbpwc-toolkit-skeleton__card">
										<div class="cpbpwc-toolkit-skeleton__head">
											<?php $bar( 'cpbpwc-toolkit-skeleton__badge' ); ?>
											<?php $bar( 'cpbpwc-toolkit-skeleton__gear' ); ?>
										</div>
										<?php $bar( 'cpbpwc-toolkit-skeleton__title' ); ?>
										<?php $bar( 'cpbpwc-toolkit-skeleton__line' ); ?>
										<?php $bar( 'cpbpwc-toolkit-skeleton__line cpbpwc-toolkit-skeleton__line--short' ); ?>
										<div class="cpbpwc-toolkit-skeleton__foot">
											<?php $bar( 'cpbpwc-toolkit-skeleton__toggle' ); ?>
											<?php $bar( 'cpbpwc-toolkit-skeleton__status' ); ?>
										</div>
										<?php $bar( 'cpbpwc-toolkit-skeleton__art' ); ?>
									</div>
								<?php endfor; ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}

new Dashboard();

