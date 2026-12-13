<?php
/**
 * Plugin Name:       App Wizards Order Statuses for WooCommerce
 * Plugin URI:        https://pluginwizards.com/plugins/custom-order-statuses/
 * Description:       Add your own order statuses like Packed or Awaiting pickup, with colours, bulk actions and safe deletion.
 * Version:           1.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Plugin Wizards
 * Author URI:        https://pluginwizards.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       app-wizards-order-statuses
 * WC requires at least: 9.0
 * WC tested up to:   11.2
 *
 * @package AppWizards\CustomOrderStatuses
 */

defined( 'ABSPATH' ) || exit;

if ( function_exists( 'cosw_fs' ) ) {
	// The other copy of this plugin (free or Pro) is already running. This copy registers itself with it
	// and stops here: when the Pro copy is activated, the free copy is then switched off automatically.
	if ( cosw_fs() ) {
		cosw_fs()->set_basename( false, __FILE__ );
	}
	return;
}

define( 'COSW_VERSION', '1.1.0' );
define( 'COSW_FILE', __FILE__ );
define( 'COSW_PATH', plugin_dir_path( __FILE__ ) );
define( 'COSW_URL', plugin_dir_url( __FILE__ ) );
define( 'COSW_BASENAME', plugin_basename( __FILE__ ) );
define( 'COSW_SLUG', 'app-wizards-order-statuses' );
define( 'COSW_PREFIX', 'cosw_' ); // Option and hook prefix.

// Freemius (licensing, updates, opt-in) must load before anything else.
require_once COSW_PATH . 'includes/freemius.php';

/**
 * Autoload classes from /includes.
 * AppWizards\CustomOrderStatuses\Foo\BarBaz => includes/foo/class-bar-baz.php
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'AppWizards\CustomOrderStatuses\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$name     = array_pop( $parts );
		$name     = strtolower( preg_replace( '/(?<!^)[A-Z]/', '-$0', $name ) );
		$dir      = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file     = COSW_PATH . 'includes/' . $dir . 'class-' . $name . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

require_once COSW_PATH . 'includes/functions.php';

// Activation must be registered at file scope: plugins_loaded has already fired when WordPress activates a plugin.
register_activation_hook( __FILE__, array( 'AppWizards\CustomOrderStatuses\\Admin', 'on_activate' ) );

// Declare WooCommerce feature compatibility as early as possible.
add_action( 'before_woocommerce_init', array( 'AppWizards\CustomOrderStatuses\\Compat', 'declare' ) );

// Boot once all plugins are loaded so WooCommerce is available.
add_action( 'plugins_loaded', array( 'AppWizards\CustomOrderStatuses\\Plugin', 'instance' ), 20 );
