<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Amr_Newsletters
 */

// If uninstall is not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin option and the subscribers storage directory.
 */
function amr_newsletters_uninstall_site() {
	delete_option( 'amr_newsletters_settings' );
	delete_option( 'amr_newsletters_pending' );

	$uploads = wp_upload_dir();
	$dir     = trailingslashit( $uploads['basedir'] ) . 'amr-newsletters';

	if ( ! is_dir( $dir ) ) {
		return;
	}

	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);

	foreach ( $files as $item ) {
		if ( $item->isDir() ) {
			@rmdir( $item->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		} else {
			@unlink( $item->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
	}

	@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
}

if ( is_multisite() ) {
	$amr_nl_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $amr_nl_sites as $amr_nl_site_id ) {
		switch_to_blog( $amr_nl_site_id );
		amr_newsletters_uninstall_site();
		restore_current_blog();
	}
} else {
	amr_newsletters_uninstall_site();
}
