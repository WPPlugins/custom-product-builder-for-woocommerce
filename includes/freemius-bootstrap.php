<?php

/**
 * Freemius SDK bootstrap.
 *
 * @package CustomProductBuilderProWC
 */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-freemius-unavailable.php';
if ( !function_exists( 'cpbfw_fs' ) ) {
    /**
     * Freemius SDK accessor.
     *
     * @return \Freemius|\CPBPWC_Freemius_Unavailable
     */
    function cpbfw_fs() {
        global $cpbfw_fs;
        if ( !isset( $cpbfw_fs ) ) {
            $freemius_start = dirname( CPBPWC_PLUGIN_FILE ) . '/freemius/start.php';
            if ( !is_readable( $freemius_start ) ) {
                $cpbfw_fs = new CPBPWC_Freemius_Unavailable();
                return $cpbfw_fs;
            }
            require_once $freemius_start;
            $cpbfw_fs = fs_dynamic_init( array(
                'id'               => '10782',
                'slug'             => 'custom-product-builder-for-woocommerce',
                'type'             => 'plugin',
                'public_key'       => 'pk_e669ea0b2d0e2b820d37e67a6f940',
                'is_premium'       => false,
                'premium_suffix'   => '',
                'has_addons'       => false,
                'has_paid_plans'   => true,
                'menu'             => array(
                    'slug'       => 'cpbpwc-pro',
                    'first-path' => 'admin.php?page=cpbpwc-pro',
                    'support'    => false,
                    'account'    => false,
                    'contact'    => false,
                ),
                'is_live'          => true,
                'is_org_compliant' => true,
            ) );
        }
        return $cpbfw_fs;
    }

    $fs = cpbfw_fs();
    if ( $fs instanceof \Freemius ) {
        $post_freemius_redirect = static function () use($fs) {
            $licensed = method_exists( $fs, 'can_use_premium_code' ) && $fs->can_use_premium_code() || method_exists( $fs, 'is_trial' ) && $fs->is_trial();
            $pending = method_exists( $fs, 'is_pending_activation' ) && $fs->is_pending_activation();
            // Premium package stays on the license screen until a licence is active.
            if ( $fs->is_premium() && !$licensed && !$pending && method_exists( $fs, 'get_activation_url' ) ) {
                return $fs->get_activation_url();
            }
            if ( 'yes' === get_option( 'cpbpwc_onboarding_complete', '' ) ) {
                return admin_url( 'admin.php?page=cpbpwc-pro' );
            }
            if ( class_exists( '\\CustomProductBuilderProWC\\Onboarding_Api' ) && !\CustomProductBuilderProWC\Onboarding_Api::should_show_onboarding() ) {
                return admin_url( 'admin.php?page=cpbpwc-pro' );
            }
            return admin_url( 'admin.php?page=cpbpwc-wizard-setup' );
        };
        $fs->add_filter( 'after_connect_url', $post_freemius_redirect );
        $fs->add_filter( 'after_skip_url', $post_freemius_redirect );
        $fs->add_filter( 'after_pending_connect_url', $post_freemius_redirect );
        $fs->add_action( 'after_uninstall', static function () {
            if ( !function_exists( 'cpbpwc_uninstall_plugin' ) ) {
                require_once dirname( CPBPWC_PLUGIN_FILE ) . '/includes/Helpers/functions-uninstall.php';
            }
            cpbpwc_uninstall_plugin();
        } );
    }
    do_action( 'cpbfw_fs_loaded' );
}