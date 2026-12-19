<?php
/**
 * Plugin uninstall cleanup (opt-in via Settings).
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the store admin opted in to delete plugin data on uninstall.
 *
 * @return bool
 */
function cpbpwc_should_delete_data_on_uninstall() {
	return 'yes' === get_option( 'cpbpwc_delete_data_on_uninstall', 'no' );
}

/**
 * Sanitize delete-on-uninstall flag.
 *
 * @param mixed $value Raw value.
 * @return string yes|no
 */
function cpbpwc_sanitize_delete_data_on_uninstall( $value ) {
	if ( true === $value || 'yes' === $value || '1' === $value || 1 === $value ) {
		return 'yes';
	}

	return 'no';
}

/**
 * Remove a directory and its contents.
 *
 * @param string $dir Absolute directory path.
 * @return void
 */
function cpbpwc_uninstall_remove_directory( $dir ) {
	$dir = wp_normalize_path( $dir );

	if ( ! is_dir( $dir ) ) {
		return;
	}

	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);

	foreach ( $iterator as $item ) {
		if ( $item->isDir() ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
			@rmdir( $item->getPathname() );
		} else {
			wp_delete_file( $item->getPathname() );
		}
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	@rmdir( $dir );
}

/**
 * Delete plugin options, transients, and post meta when opted in.
 *
 * @return void
 */
function cpbpwc_uninstall_delete_database_records() {
	global $wpdb;

	$like = $wpdb->esc_like( 'cpbpwc_' ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$like,
			'_transient_' . $like
		)
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			'_transient_timeout_' . $like
		)
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
			$like
		)
	);
}

/**
 * Remove upload subdirectories created by the plugin.
 *
 * @return void
 */
function cpbpwc_uninstall_delete_upload_dirs() {
	$upload_dir = wp_upload_dir();

	if ( ! empty( $upload_dir['error'] ) ) {
		return;
	}

	$base = trailingslashit( $upload_dir['basedir'] );

	cpbpwc_uninstall_remove_directory( $base . 'cpbpwc' );
	cpbpwc_uninstall_remove_directory( $base . 'cpbpwc-ai-cache' );
	cpbpwc_uninstall_remove_directory( $base . 'cpbpwc-fonts' );
}

/**
 * Run full uninstall cleanup when the admin enabled delete-on-uninstall.
 *
 * @return void
 */
function cpbpwc_uninstall_plugin() {
	if ( ! cpbpwc_should_delete_data_on_uninstall() ) {
		return;
	}

	cpbpwc_uninstall_delete_database_records();
	cpbpwc_uninstall_delete_upload_dirs();
}
