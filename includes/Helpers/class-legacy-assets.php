<?php

/**
 * Backward-compatible asset URLs and WordPress script/style handles.
 *
 * @package CustomProductBuilderProWC
 */
namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;
/**
 * Registers legacy handles so older themes/snippets can enqueue the same bundles.
 */
final class Legacy_Assets {
    /**
     * @return void
     */
    public static function init() {
        add_action( 'wp_enqueue_scripts', array(__CLASS__, 'register_storefront_handles'), 1 );
    }

    /**
     * Register historical handles (modules may enqueue the same handles later).
     *
     * @return void
     */
    public static function register_storefront_handles() {
        self::register_script_if_missing( 'cpbpwc-print-export', 'assets/js/cpb-print-export.js', array('jquery') );
        self::register_script_if_missing( 'cpbpwc-remove-bg', 'assets/js/cpb-remove-bg.js', array('jquery') );
    }

    /**
     * @param string   $handle      Script handle.
     * @param string   $legacy_path Legacy relative path.
     * @param string[] $deps        Dependencies.
     * @return void
     */
    private static function register_script_if_missing( $handle, $legacy_path, array $deps ) {
        if ( wp_script_is( $handle, 'registered' ) ) {
            return;
        }
        wp_register_script(
            $handle,
            cpbpwc_resolve_asset_url( $legacy_path ),
            $deps,
            cpbpwc_asset_version_for_path( $legacy_path ),
            true
        );
    }

}
