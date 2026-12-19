<?php
/**
 * Disable WordPress admin view transitions that break Freemius / React in Chrome.
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register admin hooks as early as possible (do not wait for WooCommerce init).
 *
 * @return void
 */
function cpbpwc_register_admin_view_transition_compat() {
	if ( ! is_admin() ) {
		return;
	}

	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_view_transitions_admin_css' );

	add_action( 'admin_head', 'cpbpwc_print_admin_view_transition_compat', -99999 );
	add_action( 'admin_enqueue_scripts', 'cpbpwc_dequeue_wp_admin_view_transitions', 999 );
	add_action( 'admin_print_footer_scripts', 'cpbpwc_print_freemius_ajax_loading_fallback', 1 );
}

/**
 * Meta tag, CSS override, and startViewTransition shim in <head> before WP admin scripts.
 *
 * @return void
 */
function cpbpwc_print_admin_view_transition_compat() {
	echo '<meta name="view-transition" content="same-origin" />' . "\n";
	echo '<style id="cpbpwc-vt-compat">@media (prefers-reduced-motion: no-preference) { @view-transition { navigation: none; } }</style>' . "\n";
	if ( function_exists( 'wp_print_inline_script_tag' ) ) {
		wp_print_inline_script_tag(
			cpbpwc_get_admin_view_transition_shim_js(),
			array( 'id' => 'cpbpwc-admin-vt-compat' )
		);
	} else {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted static shim from cpbpwc_get_admin_view_transition_shim_js().
		echo '<script id="cpbpwc-admin-vt-compat">' . cpbpwc_get_admin_view_transition_shim_js() . '</script>' . "\n";
	}
}

/**
 * @return string
 */
function cpbpwc_get_admin_view_transition_shim_js() {
	return <<<'JS'
(function () {
	var settled = Promise.resolve();

	if (typeof document !== 'undefined' && typeof document.startViewTransition === 'function') {
		document.startViewTransition = function (updateCallback) {
			var runUpdate = updateCallback;
			if (runUpdate && typeof runUpdate === 'object' && typeof runUpdate.update === 'function') {
				runUpdate = runUpdate.update;
			}
			var updateDone = settled;
			try {
				if (typeof runUpdate === 'function') {
					updateDone = Promise.resolve().then(runUpdate);
				}
			} catch (err) {
				updateDone = settled;
			}
			updateDone = updateDone.catch(function () {});
			return {
				finished: updateDone,
				ready: settled,
				updateCallbackDone: updateDone,
				skipTransition: function () {},
			};
		};
	}

	window.addEventListener('unhandledrejection', function (event) {
		var reason = event.reason;
		if (!reason || reason.name !== 'InvalidStateError') {
			return;
		}
		var message = String(reason.message || '');
		if (message.indexOf('ViewTransition') === -1 && message.indexOf('view transition') === -1) {
			return;
		}
		event.preventDefault();
	});
})();
JS;
}

/**
 * Remove WP 7.0 admin menu cross-document view transition CSS (backup if something re-enqueues it).
 *
 * @return void
 */
function cpbpwc_dequeue_wp_admin_view_transitions() {
	wp_dequeue_style( 'wp-view-transitions-admin' );
	wp_deregister_style( 'wp-view-transitions-admin' );
}

/**
 * Freemius connect/license AJAX has no error handler; reset stuck "Please wait…" UI on failure.
 *
 * @return void
 */
function cpbpwc_print_freemius_ajax_loading_fallback() {
	if ( ! function_exists( 'cpbfw_fs' ) ) {
		return;
	}

	$fs = cpbfw_fs();
	if ( ! is_object( $fs ) || ! method_exists( $fs, 'is_activation_mode' ) || ! $fs->is_activation_mode() ) {
		return;
	}

	echo '<script id="cpbpwc-freemius-ajax-fallback">' . <<<'JS'
(function ($) {
	$(function () {
		var $cta = $('#fs_connect .fs-actions .button-primary').first();
		if (!$cta.length) {
			return;
		}

		var initialLabel = $cta.html();

		$(document).ajaxError(function (_event, _xhr, settings) {
			var data = settings && settings.data;
			if (typeof data !== 'string') {
				return;
			}
			if (
				data.indexOf('fetch_is_marketing_required_flag_value') === -1 &&
				data.indexOf('activate_license') === -1 &&
				data.indexOf('network_activate') === -1
			) {
				return;
			}

			$cta.html(initialLabel).prop('disabled', false).removeClass('fs-loading');
			$('body').css('cursor', '').removeClass('fs-loading');
		});
	});
})(jQuery);
JS
	. '</script>' . "\n";
}

if ( is_admin() ) {
	cpbpwc_register_admin_view_transition_compat();
}
