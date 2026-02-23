<?php
/**
 * Uninstall cleanup for Modal Maps.
 *
 * @package ModalMaps
 */
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

delete_option( 'modal_maps_db_version' );
delete_metadata( 'user', 0, '_mm_csv_import_active_session', '', true );

if ( isset( $wpdb ) && $wpdb instanceof wpdb ) {
	$modal_maps_transient_like = $wpdb->esc_like( '_transient_mm_csv_import_' ) . '%';
	$modal_maps_timeout_like   = $wpdb->esc_like( '_transient_timeout_mm_csv_import_' ) . '%';

	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$modal_maps_transient_like,
			$modal_maps_timeout_like
		)
	); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}
