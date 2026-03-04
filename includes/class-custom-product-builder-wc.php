<?php

namespace CustomProductBuilderWC;

final class Init {


	private static $_instance;

	/**
	 * Gets Instance
	 */
	public static function get_instance() {
		if (self::$_instance == null ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	/**
	 * Init constructor.
	 */
	public function __construct() {
		$this->init();
	}

	/**
	 * Initializes plugin
	 */
	public function init() {
		if (in_array('woocommerce/woocommerce.php', get_option('active_plugins')) ) {
			$this->run();
		} else {
			add_action('admin_notices', array( $this, 'require_notice' ));
		}
	}

	/**
	 * Requires Notice
	 */
	public function require_notice() {
		?>
		<div class="notice notice-error">
			<p><?php esc_attr_e('In order to user Custom Product Builder, Make sure you\'ve', 'cpbwc'); ?> <a href="https://wordpress.org/plugins/woocommerce/"><?php esc_attr_e('WooCommerce', 'cpbwc'); ?></a> <?php esc_attr_e('Installed and Activated.', 'cpbwc'); ?></p>
		</div>
		<?php
	}

	/**
	 * Runs Plugin
	 */
	public function run() {
		$this->add_actions();

		include_once dirname(CPBWC_PLUGIN_FILE) . '/includes/functions.php';
		include_once dirname(CPBWC_PLUGIN_FILE) . '/includes/class-scripts.php';
		\CustomProductBuilderWC\Scripts::load_front_scripts();

		include_once dirname(CPBWC_PLUGIN_FILE) . '/includes/class-product.php';
		include_once dirname(CPBWC_PLUGIN_FILE) . '/includes/class-product-builder.php';
		include_once dirname(CPBWC_PLUGIN_FILE) . '/includes/class-cpt.php';
		include_once dirname(CPBWC_PLUGIN_FILE) . '/includes/class-admin-dashboard.php';
		include_once dirname(CPBWC_PLUGIN_FILE) . '/includes/class-settings.php';

		\CustomProductBuilderWC\CPT::get_instance();
		\CustomProductBuilderWC\AdminDashboard::get_instance();

		if (is_admin() ) {
			include_once dirname(CPBWC_PLUGIN_FILE) . '/includes/class-admin.php';
		}
		
		include_once dirname(CPBWC_PLUGIN_FILE) . '/includes/class-order.php';
	}

	/**
	 * Add Actions
	 */
	public function add_actions() {
		add_action('init', array( $this, 'load_textdomain' ));
	}

	/**
	 * Load textdomain
	 */
	public function load_textdomain() {
		load_plugin_textdomain('cpbwc', false, dirname(plugin_basename(__FILE__)) . '/languages');
	}
}
