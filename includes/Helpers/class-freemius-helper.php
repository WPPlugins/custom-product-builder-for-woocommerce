<?php
/**
 * Freemius tier helpers for unified free/pro build.
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_get_plugin_name' ) ) {
	/**
	 * Official plugin display name (plugins list, onboarding, page titles).
	 *
	 * @return string
	 */
	function cpbpwc_get_plugin_name() {
		return __( 'Custom Product Builder For Woocommerce', 'cpbpwc' );
	}
}

if ( ! function_exists( 'cpbpwc_get_plugin_menu_name' ) ) {
	/**
	 * Short admin label (WP sidebar menu, product meta box).
	 *
	 * @return string
	 */
	function cpbpwc_get_plugin_menu_name() {
		return __( 'Product Builder', 'cpbpwc' );
	}
}

if ( ! function_exists( 'cpbpwc_is_premium_codebase' ) ) {
	/**
	 * Whether this install is the premium package (Freemius is_premium), not the free build.
	 *
	 * @return bool
	 */
	function cpbpwc_is_premium_codebase() {
		if ( ! function_exists( 'cpbfw_fs' ) ) {
			return false;
		}

		$fs = cpbfw_fs();

		return is_object( $fs ) && method_exists( $fs, 'is_premium' ) && $fs->is_premium();
	}
}

if ( ! function_exists( 'cpbpwc_freemius_is_pending_activation' ) ) {
	/**
	 * Whether Freemius is waiting on the opt-in confirmation email.
	 *
	 * @return bool
	 */
	function cpbpwc_freemius_is_pending_activation() {
		if ( ! function_exists( 'cpbfw_fs' ) ) {
			return false;
		}

		$fs = cpbfw_fs();

		return is_object( $fs ) && method_exists( $fs, 'is_pending_activation' ) && $fs->is_pending_activation();
	}
}

if ( ! function_exists( 'cpbpwc_admin_request_matches_url' ) ) {
	/**
	 * Whether the current admin request is already the given admin URL.
	 *
	 * @param string $url Absolute admin URL.
	 * @return bool
	 */
	function cpbpwc_admin_request_matches_url( $url ) {
		$target = wp_parse_url( (string) $url );
		if ( ! is_array( $target ) ) {
			return false;
		}

		$target_page = '';
		if ( ! empty( $target['query'] ) ) {
			parse_str( $target['query'], $query );
			$target_page = isset( $query['page'] ) ? sanitize_key( (string) $query['page'] ) : '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return '' !== $target_page && $target_page === $current_page;
	}
}

if ( ! function_exists( 'cpbpwc_premium_license_pending' ) ) {
	/**
	 * Premium package is installed but no usable licence is active yet.
	 *
	 * @return bool
	 */
	function cpbpwc_premium_license_pending() {
		if ( ! function_exists( 'cpbpwc_is_premium_codebase' ) || ! cpbpwc_is_premium_codebase() ) {
			return false;
		}

		if ( function_exists( 'cpbpwc_freemius_is_pending_activation' ) && cpbpwc_freemius_is_pending_activation() ) {
			return false;
		}

		return ! function_exists( 'cpbpwc_is_premium' ) || ! cpbpwc_is_premium();
	}
}

if ( ! function_exists( 'cpbpwc_force_license_activation_mode' ) ) {
	/**
	 * Keep Freemius in licence-activation mode until a premium licence is active.
	 *
	 * Must run before admin_menu so the connect form replaces the plugin screen.
	 *
	 * @return void
	 */
	function cpbpwc_force_license_activation_mode() {
		if ( ! is_admin() || ! function_exists( 'cpbpwc_premium_license_pending' ) || ! cpbpwc_premium_license_pending() ) {
			return;
		}

		if ( ! function_exists( 'cpbfw_fs' ) || ! class_exists( 'FS_Storage' ) ) {
			return;
		}

		$fs = cpbfw_fs();
		if ( ! is_object( $fs ) || ! method_exists( $fs, 'get_slug' ) ) {
			return;
		}

		if ( method_exists( $fs, 'is_registered' ) && ! $fs->is_registered() && method_exists( $fs, 'has_api_connectivity' ) ) {
			$fs->has_api_connectivity();
		}

		$storage = FS_Storage::instance( 'plugin', $fs->get_slug() );
		$storage->require_license_activation = true;
	}
}

if ( ! function_exists( 'cpbpwc_open_freemius_license_screen' ) ) {
	/**
	 * Send the admin to the Freemius connect / license screen.
	 *
	 * Anonymous installs are reopened via connect_again() so a previous free-plugin
	 * skip does not dump them on the dashboard. The account screen is not
	 * registered, so the connect form on the plugin page is the license screen.
	 *
	 * @return void
	 */
	function cpbpwc_open_freemius_license_screen() {
		if ( ! function_exists( 'cpbfw_fs' ) ) {
			return;
		}

		$fs = cpbfw_fs();
		if ( ! is_object( $fs ) ) {
			return;
		}

		if ( method_exists( $fs, 'is_anonymous' ) && $fs->is_anonymous() && method_exists( $fs, 'connect_again' ) ) {
			$fs->connect_again();
		}

		$url = '';
		if ( method_exists( $fs, 'get_activation_url' ) ) {
			$url = $fs->get_activation_url();
		}

		if ( ! is_string( $url ) || '' === $url || cpbpwc_admin_request_matches_url( $url ) ) {
			return;
		}

		wp_safe_redirect( $url );
		exit;
	}
}

if ( ! function_exists( 'cpbpwc_is_freemius_license_screen' ) ) {
	/**
	 * Whether this request is the Freemius connect or account license screen.
	 *
	 * Activation mode alone is not enough: that flag is true on every admin
	 * page, including plugins.php, until the opt-in is finished.
	 *
	 * @return bool
	 */
	function cpbpwc_is_freemius_license_screen() {
		if ( ! function_exists( 'cpbfw_fs' ) ) {
			return false;
		}

		$fs = cpbfw_fs();
		if ( ! is_object( $fs ) ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$fs_action = isset( $_GET['fs_action'] ) ? sanitize_key( wp_unslash( $_GET['fs_action'] ) ) : '';

		if ( '' !== $fs_action && 0 === strpos( $page, 'cpbpwc-pro' ) ) {
			return true;
		}

		if ( in_array( $page, array( 'cpbpwc-pro-account', 'cpbpwc-pro-contact', 'cpbpwc-pro-pricing' ), true ) ) {
			return true;
		}

		if ( method_exists( $fs, 'is_account_page' ) && $fs->is_account_page() ) {
			return true;
		}

		if ( method_exists( $fs, 'is_activation_mode' ) && $fs->is_activation_mode() && 'cpbpwc-pro' === $page ) {
			return true;
		}

		return false;
	}
}

if ( ! function_exists( 'cpbpwc_freemius_ui_active' ) ) {
	/**
	 * Whether Freemius connect / license / opt-in UI should own the admin screen.
	 *
	 * When true, do not load the React dashboard on the same page (it breaks activation).
	 *
	 * @return bool
	 */
	function cpbpwc_freemius_ui_active() {
		if ( ! function_exists( 'cpbfw_fs' ) ) {
			return false;
		}

		$fs = cpbfw_fs();
		if ( ! is_object( $fs ) ) {
			return false;
		}

		// Email opt-in sent but not confirmed yet — keep React dashboard visible (Freemius shows admin notice only).
		if ( method_exists( $fs, 'is_pending_activation' ) && $fs->is_pending_activation() ) {
			return false;
		}

		// Licence is active: the setup wizard must render even if Freemius is still in activation mode.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$wizard_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'cpbpwc-wizard-setup' === $wizard_page && function_exists( 'cpbpwc_is_premium' ) && cpbpwc_is_premium() ) {
			return false;
		}

		if ( method_exists( $fs, 'is_activation_mode' ) && $fs->is_activation_mode() ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$fs_action = isset( $_GET['fs_action'] ) ? sanitize_key( wp_unslash( $_GET['fs_action'] ) ) : '';

		if ( '' !== $fs_action && 0 === strpos( $page, 'cpbpwc-pro' ) ) {
			return true;
		}

		if ( in_array( $page, array( 'cpbpwc-pro-account', 'cpbpwc-pro-contact', 'cpbpwc-pro-pricing' ), true ) ) {
			return true;
		}

		if ( method_exists( $fs, 'is_account_page' ) && $fs->is_account_page() ) {
			return true;
		}

		if ( method_exists( $fs, 'is_contact_page' ) && $fs->is_contact_page() ) {
			return true;
		}

		return false;
	}
}

if ( ! function_exists( 'cpbpwc_is_premium' ) ) {
	/**
	 * Whether the current site has an active premium license.
	 *
	 * @return bool
	 */
	function cpbpwc_is_premium() {
		if ( ! function_exists( 'cpbfw_fs' ) ) {
			return false;
		}

		$fs = cpbfw_fs();
		if ( ! is_object( $fs ) ) {
			return false;
		}

		// The free package has no premium code, so it always runs as free (even with a licence).
		if ( ! method_exists( $fs, 'is_premium' ) || ! $fs->is_premium() ) {
			return false;
		}

		if ( method_exists( $fs, 'is_registered' ) && ! $fs->is_registered() ) {
			return false;
		}

		// Free plan must never unlock Pro UI, even if other FS flags are loose in dev.
		if ( method_exists( $fs, 'is_free_plan' ) && $fs->is_free_plan() ) {
			return false;
		}

		if ( method_exists( $fs, 'can_use_premium_code' ) && $fs->can_use_premium_code() ) {
			return true;
		}

		if ( method_exists( $fs, 'is_trial' ) && $fs->is_trial() ) {
			return true;
		}

		return false;
	}
}

if ( ! function_exists( 'cpbpwc_is_free' ) ) {
	/**
	 * Whether the plugin is running in free tier mode.
	 *
	 * @return bool
	 */
	function cpbpwc_is_free() {
		return ! cpbpwc_is_premium();
	}
}

if ( ! function_exists( 'cpbpwc_admin_is_free_tier' ) ) {
	/**
	 * Free tier flag for admin JS (defaults to free when Freemius helpers are unavailable).
	 *
	 * @return bool
	 */
	function cpbpwc_admin_is_free_tier() {
		return function_exists( 'cpbpwc_is_premium' ) ? ! cpbpwc_is_premium() : true;
	}
}

if ( ! function_exists( 'cpbpwc_get_upgrade_url' ) ) {
	/**
	 * External upgrade / pricing page URL.
	 *
	 * @param string $utm_medium   UTM medium tag.
	 * @param string $utm_campaign UTM campaign tag.
	 * @return string
	 */
	function cpbpwc_get_upgrade_url( $utm_medium = 'admin-dashboard', $utm_campaign = 'upgrade-to-pro' ) {
		return sprintf(
			'https://coderpress.co/products/custom-product-builder-for-woocommerce/?utm_source=plugin-cpbwc&utm_medium=%s&utm_campaign=%s#cp-pricing-toggle',
			rawurlencode( (string) $utm_medium ),
			rawurlencode( (string) $utm_campaign )
		);
	}
}

if ( ! function_exists( 'cpbpwc_get_pro_builder_module_keys' ) ) {
	/**
	 * Toolkit / builder module keys that require Pro to enable on free tier.
	 *
	 * @return string[]
	 */
	function cpbpwc_get_pro_builder_module_keys() {
		return array( 'ai_creative', 'ai_design_composer', 'virtual_try_on', 'variations_grid', 'product_fill_color', 'batch_designs', 'design_layers' );
	}
}

if ( ! function_exists( 'cpbpwc_get_pro_addon_ids' ) ) {
	/**
	 * Store-level Toolkit add-ons (integrations) that are Pro-only.
	 *
	 * @return string[]
	 */
	function cpbpwc_get_pro_addon_ids() {
		return array( 'webhook', 'export-import' );
	}
}

if ( ! function_exists( 'cpbpwc_addon_requires_pro' ) ) {
	/**
	 * Whether a store-level add-on cannot be enabled on the free tier.
	 *
	 * @param string $addon_id Add-on ID.
	 * @return bool
	 */
	function cpbpwc_addon_requires_pro( $addon_id ) {
		return cpbpwc_is_free() && in_array( (string) $addon_id, cpbpwc_get_pro_addon_ids(), true );
	}
}

if ( ! function_exists( 'cpbpwc_pro_settings_locked' ) ) {
	/**
	 * Whether Pro-only advanced options (limits, custom prices, text style
	 * controls, Remove BG, print export…) are locked. On the free tier they
	 * fall back to their defaults; stored values are kept for an upgrade.
	 *
	 * @return bool
	 */
	function cpbpwc_pro_settings_locked() {
		return cpbpwc_is_free();
	}
}

if ( ! function_exists( 'cpbpwc_get_pro_advanced_setting_keys' ) ) {
	/**
	 * Product setting keys for the Pro-only advanced options.
	 *
	 * @return string[]
	 */
	function cpbpwc_get_pro_advanced_setting_keys() {
		return array(
			'remove_background',
			'remove_background_clipart',
			'clipart_image_limit_enabled',
			'clipart_image_limit',
			'text_character_limit_enabled',
			'text_character_limit',
			'text_shadow',
			'text_uppercase',
			'text_all_colors',
			'text_colors',
			'product_fill_all_colors',
			'product_fill_colors',
			'product_fill_default',
			'print_export',
			'print_unit',
			'print_width',
			'print_height',
			'print_dpi',
			'print_pdf',
			'print_without_mockup',
			'print_transparent',
			'ai_generation_limit_enabled',
			'ai_generation_limit',
		);
	}
}

if ( ! function_exists( 'cpbpwc_builder_module_requires_pro' ) ) {
	/**
	 * Whether a builder module cannot be enabled on the free tier.
	 *
	 * @param string $feature_key Feature key.
	 * @return bool
	 */
	function cpbpwc_builder_module_requires_pro( $feature_key ) {
		return cpbpwc_is_free() && in_array( (string) $feature_key, cpbpwc_get_pro_builder_module_keys(), true );
	}
}

if ( ! function_exists( 'cpbpwc_toolkit_advanced_settings_require_pro' ) ) {
	/**
	 * Whether global toolkit addon settings (gear screens) are Pro-only.
	 *
	 * @return bool
	 */
	function cpbpwc_toolkit_advanced_settings_require_pro() {
		return cpbpwc_is_free();
	}
}

if ( ! function_exists( 'cpbpwc_normalize_builder_type_for_tier' ) ) {
	/**
	 * Force simple builder on free tier; only Pro may use advance.
	 *
	 * @param string $builder_type Raw builder type (simple|advance).
	 * @return string simple|advance
	 */
	function cpbpwc_normalize_builder_type_for_tier( $builder_type ) {
		$builder_type = sanitize_key( (string) $builder_type );
		if ( function_exists( 'cpbpwc_is_free' ) && cpbpwc_is_free() ) {
			return 'simple';
		}
		return ( 'advance' === $builder_type ) ? 'advance' : 'simple';
	}
}

if ( ! function_exists( 'cpbpwc_is_advance_builder_allowed' ) ) {
	/**
	 * Whether the visual advance builder is available for this site tier.
	 *
	 * @return bool
	 */
	function cpbpwc_is_advance_builder_allowed() {
		return function_exists( 'cpbpwc_is_premium' ) && cpbpwc_is_premium();
	}
}

if ( ! function_exists( 'cpbpwc_get_pro_features' ) ) {
	/**
	 * Feature list shown in upgrade modal.
	 *
	 * @return string[]
	 */
	function cpbpwc_get_pro_features() {
		return array(
			__( 'Advanced visual canvas builder', 'cpbpwc' ),
			__( 'Full analytics dashboard & revenue charts', 'cpbpwc' ),
			__( 'Toolkit advanced settings & per-product limits', 'cpbpwc' ),
			__( 'AI Creative module', 'cpbpwc' ),
			__( 'Custom orders activity & asset downloads', 'cpbpwc' ),
		);
	}
}

if ( is_admin() && function_exists( 'cpbpwc_force_license_activation_mode' ) ) {
	cpbpwc_force_license_activation_mode();
}
