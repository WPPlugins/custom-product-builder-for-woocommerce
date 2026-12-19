<?php

/**
 * Fallback used when the Freemius SDK is missing from a package.
 *
 * @package CustomProductBuilderProWC
 */
defined( 'ABSPATH' ) || exit;
if ( !class_exists( 'CPBPWC_Freemius_Unavailable' ) ) {
    /**
     * Inert stand-in used only when the Freemius SDK folder is missing from a
     * broken package, so the premium-only guards never fatal.
     */
    final class CPBPWC_Freemius_Unavailable {
        /**
         * Edition switching needs the SDK; nothing to do without it.
         *
         * @param bool   $is_premium Whether the calling file is the premium edition.
         * @param string $caller     Main plugin file of the calling edition.
         * @return void
         */
        public function set_basename( $is_premium, $caller ) {
            unset($is_premium, $caller);
        }

    }

}