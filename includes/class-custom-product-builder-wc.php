<?php
/**
 * Main plugin bootstrap class.
 *
 * @package CustomProductBuilderWC
 */

namespace CustomProductBuilderWC;

/**
 * Initializes plugin dependencies and loads components.
 */
final class Init {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance;

	/**
	 * Get singleton instance.
	 *
	 * @return self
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
		$this->init();
	}

	/**
	 * Initialize plugin when WooCommerce is active.
	 *
	 * @return void
	 */
	public function init() {
		if ( in_array( 'woocommerce/woocommerce.php', get_option( 'active_plugins' ), true ) ) {
			$this->run();
		} else {
			add_action( 'admin_notices', array( $this, 'require_notice' ) );
		}
	}

	/**
	 * Display admin notice when WooCommerce is missing.
	 *
	 * @return void
	 */
	public function require_notice() {
		?>
		<div class="notice notice-error">
			<p><?php esc_attr_e( 'In order to user Custom Product Builder, Make sure you\'ve', 'cpbwc' ); ?> <a href="https://wordpress.org/plugins/woocommerce/"><?php esc_attr_e( 'WooCommerce', 'cpbwc' ); ?></a> <?php esc_attr_e( 'Installed and Activated.', 'cpbwc' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Load plugin classes and hooks.
	 *
	 * @return void
	 */
	public function run() {
		$this->add_actions();

		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/functions.php';
		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-scripts.php';
		\CustomProductBuilderWC\Scripts::load_front_scripts();

		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-product.php';
		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-product-builder.php';
		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-cpt.php';
		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-admin-dashboard.php';
		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-settings.php';
		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-admin-dashboard-api.php';
		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-admin-settings-api.php';

		\CustomProductBuilderWC\CPT::get_instance();
		\CustomProductBuilderWC\AdminDashboard::get_instance();

		if ( is_admin() ) {
			include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-admin.php';
		}

		include_once dirname( CPBWC_PLUGIN_FILE ) . '/includes/class-order.php';
	}

	/**
	 * Register core actions.
	 *
	 * @return void
	 */
	public function add_actions() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Load plugin text domain.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'cpbwc', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
}
