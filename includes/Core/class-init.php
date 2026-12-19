<?php

/**
 * Plugin bootstrap and dependency checks.
 *
 * @package CustomProductBuilderProWC
 */
namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;
/**
 * Main plugin initializer.
 */
final class Init {
    /**
     * Singleton instance.
     *
     * @var Init|null
     */
    private static $instance = null;

    /**
     * Get singleton instance.
     *
     * @return Init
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
    private function __construct() {
        add_action( 'init', array($this, 'load_rest_api_modules'), 5 );
        $this->init();
    }

    /**
     * Register REST routes early so admin React apps can POST on first request.
     *
     * @return void
     */
    public function load_rest_api_modules() {
        $rest = $this->includes_path( 'REST/' );
        require_once $rest . 'class-onboarding-api.php';
        require_once $rest . 'class-toolkit-api.php';
        require_once $this->includes_path( 'Core/' ) . 'class-builder-features.php';
        require_once $rest . 'class-admin-dashboard-api.php';
        require_once $rest . 'class-admin-settings-api.php';
        require_once $this->includes_path( 'Helpers/functions-custom-fonts.php' );
        require_once $rest . 'class-custom-fonts-api.php';
    }

    /**
     * Absolute path to a subdirectory under includes/.
     *
     * @param string $subdir Subdirectory with trailing slash optional.
     * @return string
     */
    private function includes_path( $subdir = '' ) {
        return trailingslashit( dirname( CPBPWC_PLUGIN_FILE ) . '/includes' ) . ltrim( $subdir, '/' );
    }

    /**
     * Check dependencies and start the plugin or show admin notices.
     *
     * @return void
     */
    public function init() {
        if ( $this->is_woocommerce_active() ) {
            $this->run();
        } else {
            add_action( 'admin_notices', array($this, 'require_notice') );
        }
    }

    /**
     * Whether WooCommerce is active.
     *
     * @return bool
     */
    private function is_woocommerce_active() {
        if ( function_exists( 'cpbpwc_is_woocommerce_active' ) ) {
            return cpbpwc_is_woocommerce_active();
        }
        return class_exists( 'WooCommerce' );
    }

    /**
     * Admin notice when WooCommerce is missing.
     *
     * @return void
     */
    public function require_notice() {
        // Prefer the main-file notice registered on plugins_loaded (fires when WC is absent).
        if ( function_exists( 'cpbpwc_woocommerce_dependency_notice' ) ) {
            cpbpwc_woocommerce_dependency_notice();
            return;
        }
        ?>
		<div class="notice notice-error">
			<p>
				<?php 
        esc_html_e( 'Custom Product Builder requires WooCommerce to be installed and active.', 'cpbpwc' );
        ?>
			</p>
		</div>
		<?php 
    }

    /**
     * Load plugin modules and hooks.
     *
     * @return void
     */
    public function run() {
        $this->load_textdomain();
        $this->update_version();
        add_action( 'init', array($this, 'load_textdomain'), 0 );
        require_once $this->includes_path( 'Helpers/functions.php' );
        require_once $this->includes_path( 'REST/class-toolkit-api.php' );
        require_once $this->includes_path( 'Core/class-builder-features.php' );
        require_once $this->includes_path( 'Helpers/class-scripts.php' );
        require_once $this->includes_path( 'WooCommerce/class-product.php' );
        require_once $this->includes_path( 'AJAX/class-product-builder-ajax.php' );
        \CustomProductBuilderProWC\AJAX\Product_Builder_Ajax::init();
        require_once $this->includes_path( 'Frontend/class-product-builder.php' );
        require_once $this->includes_path( 'WooCommerce/class-order.php' );
        require_once $this->includes_path( 'WooCommerce/class-order-email.php' );
        require_once $this->includes_path( 'Admin/class-settings.php' );
        require_once $this->includes_path( 'REST/class-admin-dashboard-api.php' );
        require_once $this->includes_path( 'REST/class-admin-settings-api.php' );
        require_once $this->includes_path( 'REST/class-custom-fonts-api.php' );
        $toolkit_includes = trailingslashit( dirname( CPBPWC_PLUGIN_FILE ) ) . 'toolkit/includes/';
        require_once $toolkit_includes . 'class-toolkit-module.php';
        require_once $toolkit_includes . 'class-toolkit-loader.php';
        require_once $toolkit_includes . 'module-bootstrap.php';
        require_once $this->includes_path( 'Features/class-feature-assets.php' );
        require_once $this->includes_path( 'Helpers/class-legacy-assets.php' );
        \CustomProductBuilderProWC\Toolkit\Toolkit_Loader::init();
        Legacy_Assets::init();
        Scripts::load_front_scripts();
        if ( is_admin() ) {
            require_once $this->includes_path( 'Admin/class-admin.php' );
            require_once $this->includes_path( 'AJAX/class-admin-product-ajax.php' );
            \CustomProductBuilderProWC\AJAX\Admin_Product_Ajax::init();
            require_once $this->includes_path( 'Admin/class-dashboard.php' );
        }
    }

    /**
     * Persist plugin version after upgrades.
     *
     * @return void
     */
    public function update_version() {
        $stored_version = get_option( 'cpbpwc_version', '' );
        if ( CPBPWC_VERSION === $stored_version ) {
            return;
        }
        update_option( 'cpbpwc_version', CPBPWC_VERSION );
    }

    /**
     * Load plugin text domain.
     *
     * @return void
     */
    public function load_textdomain() {
        load_plugin_textdomain( 'cpbpwc', false, dirname( plugin_basename( CPBPWC_PLUGIN_FILE ) ) . '/languages' );
    }

}
