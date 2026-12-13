<?php
/**
 * Custom status storage and registration with WordPress and WooCommerce.
 *
 * @package AppWizards\CustomOrderStatuses
 */

namespace AppWizards\CustomOrderStatuses;

defined( 'ABSPATH' ) || exit;

/**
 * Statuses are stored as option cosw_statuses: slug (without "wc-") => settings.
 */
class Statuses {

	const OPTION = 'cosw_statuses';

	/**
	 * Hook up. Registration must happen for every request so orders never lose their status.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register' ), 9 );
		add_filter( 'wc_order_statuses', array( $this, 'add_to_list' ) );
		add_filter( 'woocommerce_order_is_paid_statuses', array( $this, 'paid_statuses' ) );
		add_filter( 'woocommerce_reports_order_statuses', array( $this, 'report_statuses' ) );
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( $this, 'bulk_actions' ), 20 );
		add_filter( 'bulk_actions-edit-shop_order', array( $this, 'bulk_actions' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_colors' ) );
	}

	/**
	 * Defaults for one status.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'label'          => '',
			'color'          => '#5b841b',
			'paid'           => 'no',
			'bulk'           => 'yes',
			'action_from'    => '',
			'email_customer' => 'no',
		);
	}

	/**
	 * All custom statuses.
	 *
	 * @return array slug => settings.
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		$out    = array();
		foreach ( is_array( $stored ) ? $stored : array() as $slug => $status ) {
			if ( is_array( $status ) && self::valid_slug_format( $slug ) ) {
				$out[ $slug ] = wp_parse_args( $status, self::defaults() );
			}
		}
		return $out;
	}

	/**
	 * Persist all statuses.
	 *
	 * @param array $statuses slug => settings.
	 */
	public static function save_all( $statuses ) {
		update_option( self::OPTION, $statuses );
	}

	/**
	 * Slug shape: lowercase letters, numbers, dashes, at most 17 characters (20 with "wc-").
	 *
	 * @param string $slug Slug without prefix.
	 * @return bool
	 */
	public static function valid_slug_format( $slug ) {
		// Not only digits: PHP turns a key like "777" into an integer, so such a status could be saved but never listed.
		return is_string( $slug ) && (bool) preg_match( '/^[a-z0-9][a-z0-9-]{0,16}$/', $slug ) && ! ctype_digit( $slug );
	}

	/**
	 * Register post statuses so the legacy order screens and counts know them.
	 */
	public function register() {
		foreach ( self::all() as $slug => $status ) {
			register_post_status(
				'wc-' . $slug,
				array(
					'label'                     => $status['label'],
					'public'                    => false,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					'label_count'               => self::label_count( $status['label'] ),
				)
			);
		}
	}

	/**
	 * "Packed (3)" for the status links above the orders list, in the shape WordPress expects for label_count.
	 * The name is the shop's own text, so it is used as typed and not passed to the translation functions.
	 *
	 * @param string $label Status name.
	 * @return array
	 */
	public static function label_count( $label ) {
		// A "%" in the name is doubled so it is not read as a placeholder when the count is put in.
		$text = str_replace( '%', '%%', esc_html( $label ) ) . ' <span class="count">(%s)</span>';
		return array(
			0          => $text,
			1          => $text,
			'singular' => $text,
			'plural'   => $text,
			'context'  => null,
			'domain'   => null,
		);
	}

	/**
	 * Insert custom statuses before "Completed" so they read as steps in the flow.
	 *
	 * @param array $statuses wc-slug => label.
	 * @return array
	 */
	public function add_to_list( $statuses ) {
		$custom = array();
		foreach ( self::all() as $slug => $status ) {
			if ( ! isset( $statuses[ 'wc-' . $slug ] ) ) {
				$custom[ 'wc-' . $slug ] = $status['label'];
			}
		}
		if ( ! $custom ) {
			return $statuses;
		}
		$out = array();
		foreach ( $statuses as $key => $label ) {
			if ( 'wc-completed' === $key ) {
				$out    = array_merge( $out, $custom );
				$custom = array();
			}
			$out[ $key ] = $label;
		}
		return array_merge( $out, $custom );
	}

	/**
	 * Statuses that count as paid (downloads, reports, "paid" checks).
	 *
	 * @param array $statuses Slugs without prefix.
	 * @return array
	 */
	public function paid_statuses( $statuses ) {
		foreach ( self::all() as $slug => $status ) {
			if ( 'yes' === $status['paid'] && ! in_array( $slug, $statuses, true ) ) {
				$statuses[] = $slug;
			}
		}
		return $statuses;
	}

	/**
	 * Legacy reports include paid custom statuses.
	 *
	 * @param array|false $statuses Statuses.
	 * @return array|false
	 */
	public function report_statuses( $statuses ) {
		if ( ! is_array( $statuses ) ) {
			return $statuses;
		}
		return $this->paid_statuses( $statuses );
	}

	/**
	 * "Change status to …" bulk actions.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public function bulk_actions( $actions ) {
		foreach ( self::all() as $slug => $status ) {
			if ( 'yes' === $status['bulk'] ) {
				/* translators: %s: status name */
				$actions[ 'mark_' . $slug ] = sprintf( __( 'Change status to %s', 'app-wizards-order-statuses' ), strtolower( $status['label'] ) );
			}
		}
		return $actions;
	}

	/**
	 * Readable text colour for a background.
	 *
	 * @param string $hex Background colour.
	 * @return string
	 */
	public static function text_color( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return '#1d2327';
		}
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );
		return ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) > 150 ? '#1d2327' : '#ffffff';
	}

	/**
	 * Status badge colours on the orders list and order screen, added as inline CSS of a style with no file.
	 */
	public function admin_colors() {
		$css = '';
		foreach ( self::all() as $slug => $status ) {
			$bg   = sanitize_hex_color( $status['color'] ) ? sanitize_hex_color( $status['color'] ) : '#5b841b';
			$css .= '.order-status.status-' . $slug . '{background:' . $bg . ';color:' . self::text_color( $bg ) . ';}';
		}
		if ( '' !== $css ) {
			wp_register_style( 'cosw-status-colors', false, array(), COSW_VERSION );
			wp_enqueue_style( 'cosw-status-colors' );
			wp_add_inline_style( 'cosw-status-colors', $css );
		}
	}
}
