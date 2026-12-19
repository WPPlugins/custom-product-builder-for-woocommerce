<?php
/**
 * Plugin bootstrap, loaded by the main plugin file only when no other
 * edition (Free or Pro) of this plugin is already loaded.
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Declare WooCommerce HPOS compatibility.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CPBPWC_PLUGIN_FILE, true );
		}
	}
);

require_once __DIR__ . '/Helpers/canvas-media.php';
require_once __DIR__ . '/admin-view-transition-compat.php';
require_once __DIR__ . '/freemius-bootstrap.php';
require_once __DIR__ . '/Helpers/class-freemius-helper.php';

if ( ! is_readable( dirname( __DIR__ ) . '/freemius/start.php' ) ) {
	/**
	 * Admin notice when the Freemius SDK folder is missing from the package.
	 *
	 * @return void
	 */
	function cpbpwc_missing_freemius_sdk_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		esc_html_e( 'Custom Product Builder For Woocommerce is missing the Freemius SDK (freemius/ folder). Re-upload the complete plugin zip from your release build.', 'cpbpwc' );
		echo '</p></div>';
	}
	add_action( 'admin_notices', 'cpbpwc_missing_freemius_sdk_notice' );
}

/**
 * Deactivate the WooCommerce.org free plugin when the Freemius premium package is active.
 *
 * @return void
 */
function cpbpwc_maybe_deactivate_woo_free_plugin() {
	if ( ! function_exists( 'cpbfw_fs' ) ) {
		return;
	}

	$fs = cpbfw_fs();
	if ( ! is_object( $fs ) || ! method_exists( $fs, 'is_premium' ) || ! $fs->is_premium() ) {
		return;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$free_plugin = 'custom-product-builder-for-wc/custom-product-builder-for-wc.php';

	if ( plugin_basename( CPBPWC_PLUGIN_FILE ) === $free_plugin ) {
		return;
	}

	if ( is_plugin_active( $free_plugin ) ) {
		deactivate_plugins( $free_plugin, true );
	}
}

add_action( 'admin_init', 'cpbpwc_maybe_deactivate_woo_free_plugin' );

/**
 * Activation: deactivate free sibling, set redirect flag, flush rewrites.
 *
 * @return void
 */
function cpbpwc_pro_on_activate() {
	if ( ! function_exists( 'deactivate_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( function_exists( 'cpbfw_fs' ) ) {
		$fs = cpbfw_fs();
		if ( is_object( $fs ) && method_exists( $fs, 'is_premium' ) && $fs->is_premium() ) {
			deactivate_plugins( 'custom-product-builder-for-wc/custom-product-builder-for-wc.php', true );
		}
	}

	if ( class_exists( '\CustomProductBuilderProWC\Toolkit_Api' ) ) {
		\CustomProductBuilderProWC\Toolkit_Api::seed_initial_settings_if_missing();
	} else {
		require_once __DIR__ . '/Core/class-builder-features.php';
		require_once __DIR__ . '/REST/class-toolkit-api.php';
		\CustomProductBuilderProWC\Toolkit_Api::seed_initial_settings_if_missing();
	}

	if ( is_network_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}

	add_option( 'cpbpwc_pro_do_activation_redirect', true );
	flush_rewrite_rules( false );
}

register_activation_hook( CPBPWC_PLUGIN_FILE, 'cpbpwc_pro_on_activate' );

/**
 * Perform the one-time activation redirect.
 *
 * Runs after Freemius admin_init so the SDK can open its own connect screen first.
 * Premium installs that are still unlicensed go to the Freemius license screen.
 * Everyone else goes to the setup wizard until that is completed or skipped.
 *
 * @return void
 */
function cpbpwc_pro_maybe_do_activation_redirect() {
	if ( ! is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
		return;
	}

	if ( ! get_option( 'cpbpwc_pro_do_activation_redirect', false ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
		delete_option( 'cpbpwc_pro_do_activation_redirect' );
		return;
	}

	// Already on the Freemius connect / license screen.
	if ( function_exists( 'cpbpwc_is_freemius_license_screen' ) && cpbpwc_is_freemius_license_screen() ) {
		delete_option( 'cpbpwc_pro_do_activation_redirect' );
		return;
	}

	delete_option( 'cpbpwc_pro_do_activation_redirect' );

	if ( function_exists( 'cpbpwc_premium_license_pending' ) && cpbpwc_premium_license_pending() ) {
		if ( function_exists( 'cpbpwc_open_freemius_license_screen' ) ) {
			cpbpwc_open_freemius_license_screen();
		}
		return;
	}

	$onboarding_done = 'yes' === get_option( 'cpbpwc_onboarding_complete', '' );
	$target          = admin_url( 'admin.php?page=cpbpwc-pro' );
	if (
		! $onboarding_done
		&& class_exists( '\CustomProductBuilderProWC\Onboarding_Api' )
		&& \CustomProductBuilderProWC\Onboarding_Api::should_show_onboarding()
	) {
		$target = admin_url( 'admin.php?page=cpbpwc-wizard-setup' );
	}

	if ( function_exists( 'cpbpwc_admin_request_matches_url' ) && cpbpwc_admin_request_matches_url( $target ) ) {
		return;
	}

	wp_safe_redirect( $target );
	exit;
}

add_action( 'admin_init', 'cpbpwc_pro_maybe_do_activation_redirect', 20 );

/**
 * Whether WooCommerce is installed and active.
 *
 * @return bool
 */
function cpbpwc_is_woocommerce_active() {
	if ( class_exists( 'WooCommerce' ) ) {
		return true;
	}

	$plugin = 'woocommerce/woocommerce.php';

	if ( in_array( $plugin, (array) get_option( 'active_plugins', array() ), true ) ) {
		return true;
	}

	if ( is_multisite() ) {
		$network_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );
		if ( isset( $network_plugins[ $plugin ] ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Admin notice when WooCommerce is missing (independent of woocommerce_init).
 *
 * @return void
 */
function cpbpwc_woocommerce_dependency_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	?>
	<div class="notice notice-error">
		<p>
			<?php esc_html_e( 'Custom Product Builder requires WooCommerce to be installed and active.', 'cpbpwc' ); ?>
			<a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ); ?>">
				<?php esc_html_e( 'Install or activate WooCommerce', 'cpbpwc' ); ?>
			</a>
		</p>
	</div>
	<?php
}

/**
 * Register the WooCommerce dependency notice when WC is inactive.
 *
 * Must run without waiting for woocommerce_init — that hook never fires if WC is missing.
 *
 * @return void
 */
function cpbpwc_maybe_register_woocommerce_dependency_notice() {
	if ( cpbpwc_is_woocommerce_active() ) {
		return;
	}

	add_action( 'admin_notices', 'cpbpwc_woocommerce_dependency_notice' );
}

add_action( 'plugins_loaded', 'cpbpwc_maybe_register_woocommerce_dependency_notice', 5 );

/**
 * Bootstrap plugin features after WooCommerce loads.
 *
 * Free and premium share one build; Freemius gates individual features at runtime.
 *
 * @return \CustomProductBuilderProWC\Init|null
 */
function cpbpwc_pro_init() {
	require_once __DIR__ . '/Core/class-init.php';

	return \CustomProductBuilderProWC\Init::get_instance();
}

add_action( 'woocommerce_init', 'cpbpwc_pro_init' );
