<?php
/**
 * Template loader for admin and storefront views.
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_get_template_path' ) ) :
	/**
	 * Absolute path to a template file under templates/{group}/.
	 *
	 * @param string $name  Template basename without .php.
	 * @param string $group Subdirectory e.g. admin, frontend, emails.
	 * @return string
	 */
	function cpbpwc_get_template_path( $name, $group = '' ) {
		$name  = sanitize_file_name( (string) $name );
		$group = '' !== (string) $group ? sanitize_file_name( (string) $group ) . '/' : '';
		return trailingslashit( dirname( CPBPWC_PLUGIN_FILE ) ) . 'templates/' . $group . $name . '.php';
	}
endif;

if ( ! function_exists( 'cpbpwc_load_template' ) ) :
	/**
	 * Load a template and expose $args as variables in the template scope.
	 *
	 * @param string               $name  Template basename.
	 * @param array<string, mixed> $args  Variables for the template.
	 * @param string               $group admin|frontend|emails.
	 * @return void
	 */
	function cpbpwc_load_template( $name, $args = array(), $group = '' ) {
		$file = cpbpwc_get_template_path( $name, $group );
		if ( ! is_readable( $file ) ) {
			return;
		}

		if ( ! empty( $args ) && is_array( $args ) ) {
			// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- template variables.
			extract( $args, EXTR_SKIP );
		}

		include $file; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingInclude
	}
endif;

if ( ! function_exists( 'cpbpwc_get_template_html' ) ) :
	/**
	 * Return buffered template output.
	 *
	 * @param string               $name  Template basename.
	 * @param array<string, mixed> $args  Template variables.
	 * @param string               $group Template group.
	 * @return string
	 */
	function cpbpwc_get_template_html( $name, $args = array(), $group = '' ) {
		ob_start();
		cpbpwc_load_template( $name, $args, $group );
		$html = ob_get_clean();
		return is_string( $html ) ? $html : '';
	}
endif;
