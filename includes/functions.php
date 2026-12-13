<?php
/**
 * Small procedural helpers.
 *
 * @package AppWizards\CustomOrderStatuses
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read a plugin option. Options are stored as individual rows
 * prefixed with cosw_ so the WooCommerce settings API can manage them.
 *
 * @param string $key     Option key without prefix.
 * @param mixed  $default Fallback value.
 * @return mixed
 */
function cosw_get_option( $key, $default = '' ) {
	return get_option( COSW_PREFIX . $key, $default );
}

/**
 * Whether this copy is the Pro version. The free version does not contain the Pro
 * code at all (it is left out when the release is built), so this only decides
 * whether our own screens mention Pro.
 *
 * @return bool
 */
function cosw_is_pro() {
	$fs = cosw_fs();
	return $fs ? (bool) $fs->is_premium() : false;
}
