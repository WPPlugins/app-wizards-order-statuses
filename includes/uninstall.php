<?php
/**
 * Remove plugin options when the user opted in to data removal.
 *
 * @package AppWizards\CustomOrderStatuses
 * Runs from the uninstall hook (see includes/freemius.php), so there is no root uninstall.php.
 */

defined( 'ABSPATH' ) || exit;

if ( 'yes' !== get_option( 'cosw_remove_data' ) ) {
	return;
}

global $wpdb;
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( 'cosw_' ) . '%'
	)
);

wp_cache_flush();
