<?php
/**
 * Deletes the settings and the log, on sites that chose that under Tools.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/core/registry.php';

/**
 * Cleans up the current site.
 */
function ligtsmtp_uninstall_site() {
	global $wpdb;

	ligtsmtp_clear_cron();
	$settings = get_option( 'ligtsmtp_settings' );
	if ( ! is_array( $settings ) || empty( $settings['delete_data'] ) ) {
		return;
	}
	foreach ( ligtsmtp_modules() as $module ) {
		array_map( 'delete_option', $module['options'] );
		foreach ( $module['tables'] as $table ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $table ) ); // phpcs:ignore WordPress.DB -- Our own table.
		}
	}
	delete_option( 'ligtsmtp_settings' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $ligtsmtp_site ) { // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		switch_to_blog( $ligtsmtp_site );
		ligtsmtp_uninstall_site();
		restore_current_blog();
	}
} else {
	ligtsmtp_uninstall_site();
}

// What the updater remembers.
delete_site_transient( 'ligtsmtp_github_release' );
delete_site_option( 'ligtsmtp_last_release' );
