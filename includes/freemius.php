<?php
/**
 * Freemius SDK loader: licensing, updates and the opt-in screen.
 *
 * The product id and public key come from shared/freemius.json (filled after
 * creating the product at https://dashboard.freemius.com) and are rendered
 * here by shared/bin/sync-freemius.sh. While they are empty the loader is
 * dormant and the plugin runs without licensing. The SDK itself lives in
 * vendor/freemius (a link to shared/freemius-sdk in the repo, copied into zips).
 *
 * Shared across all Plugin Wizards plugins from shared/template; change it there.
 *
 * @package AppWizards\CustomOrderStatuses
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cosw_fs' ) ) {
	/**
	 * Freemius instance, or null while the product is not configured.
	 *
	 * @return Freemius|null
	 */
	function cosw_fs() {
		global $cosw_fs;

		if ( ! isset( $cosw_fs ) ) {
			$id  = '43653';
			$key = 'pk_07133f58ac9803d21a397d379c3a4';
			$sdk = COSW_PATH . 'vendor/freemius/start.php';
			if ( '' === $id || '' === $key || ! is_readable( $sdk ) ) {
				$cosw_fs = null;
				return null;
			}
			require_once $sdk;

			$cosw_fs = fs_dynamic_init(
				array(
					'id'                  => $id,
					'slug'                => 'app-wizards-order-statuses',
					'premium_slug'        => 'custom-order-statuses-manager-for-woocommerce-premium',
					'type'                => 'plugin',
					'public_key'          => $key,
					'is_premium'          => false,
					'premium_suffix'      => '',
					'has_premium_version' => true,
					'has_addons'          => false,
					'has_paid_plans'      => true,
					'is_org_compliant'    => true,
					// No menu slug: the SDK keeps its opt-in and licence page off the menu
					// (admin.php?page=app-wizards-order-statuses) and sends the user to our settings afterwards.
					'menu'                => array(
						'first-path'  => 'admin.php?page=cosw-statuses',
						'account'     => false,
						'contact'     => false,
						'support'     => false,
						'pricing'     => false,
						'addons'      => false,
						'affiliation' => false,
					),
				)
			);
		}

		return $cosw_fs;
	}

	/**
	 * Data removal on uninstall (respects the "Remove data" setting). WordPress
	 * runs it through Freemius's after_uninstall hook, or directly when the
	 * SDK is dormant.
	 */
	function cosw_fs_uninstall() {
		include COSW_PATH . 'includes/uninstall.php';
	}

	if ( cosw_fs() ) {
		// The SDK registers its own uninstall hook and fires this one from it.
		cosw_fs()->add_action( 'after_uninstall', 'cosw_fs_uninstall' );
		do_action( 'cosw_fs_loaded' );
	} else {
		register_uninstall_hook( COSW_FILE, 'cosw_fs_uninstall' );
	}
}
