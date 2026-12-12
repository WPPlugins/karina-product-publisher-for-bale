<?php
/**
 * Removes all plugin data when the plugin is deleted: the settings option, the product
 * send status meta and the pending admin notice transients, on every site of a network.
 *
 * The data is shared with the former "Balepress" plugin (same option and meta keys), so
 * nothing is removed while Balepress is still installed.
 *
 * @package Balepress
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( file_exists( WP_PLUGIN_DIR . '/balepress/balepress.php' ) ) {
	return;
}

/**
 * Deletes the plugin data of the current site.
 */
function balepress_uninstall_site() {
	global $wpdb;

	delete_option( 'balepress_settings' );

	foreach ( array( '_balepress_sent_at', '_balepress_message_id', '_balepress_last_error' ) as $balepress_meta_key ) {
		delete_post_meta_by_key( $balepress_meta_key );
	}

	// Per-user notice transients (balepress_notices_{user ID}). With a persistent object cache
	// they are not in the options table and simply expire after 10 minutes.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall; there is no API to delete transients by prefix.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_balepress_notices_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_balepress_notices_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $balepress_site_id ) {
		switch_to_blog( (int) $balepress_site_id );
		balepress_uninstall_site();
		restore_current_blog();
	}
} else {
	balepress_uninstall_site();
}
