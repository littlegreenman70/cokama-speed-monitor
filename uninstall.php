<?php
/**
 * Uninstall cleanup for Cokama Speed Monitor.
 *
 * Removes the results table, every cokama_sm_* option and transient, and scheduled events.
 *
 * @package Cokama\SpeedMonitor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove everything for the current site.
 *
 * @return void
 */
function cokama_sm_uninstall_site() {
	global $wpdb;

	wp_clear_scheduled_hook( 'cokama_sm_scheduled_run' );
	wp_clear_scheduled_hook( 'cokama_sm_process_queue' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Dropping our own table on uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'cokama_sm_results' ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	$names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( 'cokama_sm_' ) . '%',
			$wpdb->esc_like( '_transient_cokama_sm_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_cokama_sm_' ) . '%'
		)
	);
	if ( is_array( $names ) ) {
		foreach ( $names as $name ) {
			if ( 0 === strpos( $name, '_transient_timeout_' ) ) {
				continue;
			}
			if ( 0 === strpos( $name, '_transient_' ) ) {
				delete_transient( substr( $name, strlen( '_transient_' ) ) );
				continue;
			}
			delete_option( $name );
		}
	}
}

if ( is_multisite() ) {
	$cokama_sm_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $cokama_sm_sites as $cokama_sm_site_id ) {
		switch_to_blog( (int) $cokama_sm_site_id );
		cokama_sm_uninstall_site();
		restore_current_blog();
	}
} else {
	cokama_sm_uninstall_site();
}
