<?php
/**
 * WooCommerce > Order Statuses: list, add, edit and delete custom statuses.
 *
 * @package AppWizards\CustomOrderStatuses
 */

namespace AppWizards\CustomOrderStatuses;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen and its form handlers.
 */
class AdminPage {

	const PAGE = 'cosw-statuses';

	/**
	 * Hook up.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_post_cosw_save', array( $this, 'save' ) );
		add_action( 'admin_post_cosw_delete', array( $this, 'delete' ) );
		add_action( 'admin_post_cosw_options', array( $this, 'save_options' ) );
	}

	/**
	 * Submenu.
	 */
	public function menu() {
		add_submenu_page( 'woocommerce', __( 'Order Statuses', 'app-wizards-order-statuses' ), __( 'Order Statuses', 'app-wizards-order-statuses' ), 'manage_woocommerce', self::PAGE, array( $this, 'render' ) );
	}

	/**
	 * Page URL.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Redirect back with a message code.
	 *
	 * @param string $code   Message code.
	 * @param array  $extra  Extra args.
	 */
	private function back( $code, $extra = array() ) {
		wp_safe_redirect( self::url( array_merge( array( 'cosw_msg' => $code ), $extra ) ) );
		exit;
	}

	/**
	 * Messages by code.
	 *
	 * @return array code => [type, text].
	 */
	private function messages() {
		return array(
			'saved'       => array( 'success', __( 'Status saved.', 'app-wizards-order-statuses' ) ),
			'deleted'     => array( 'success', __( 'Status deleted and its orders moved.', 'app-wizards-order-statuses' ) ),
			'options'     => array( 'success', __( 'Options saved.', 'app-wizards-order-statuses' ) ),
			'no_label'    => array( 'error', __( 'Please enter a status name.', 'app-wizards-order-statuses' ) ),
			'bad_slug'    => array( 'error', __( 'The slug may only use lowercase letters, numbers and dashes, up to 17 characters, and cannot be only numbers. If you left it empty, it was made from the name: type a slug with a letter in it.', 'app-wizards-order-statuses' ) ),
			'taken'       => array( 'error', __( 'That slug is already used by another order status.', 'app-wizards-order-statuses' ) ),
			'bad_target'  => array( 'error', __( 'Please choose the status to move existing orders to.', 'app-wizards-order-statuses' ) ),
			'not_found'   => array( 'error', __( 'That status no longer exists.', 'app-wizards-order-statuses' ) ),
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view switches.
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
		$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
		$msg  = isset( $_GET['cosw_msg'] ) ? sanitize_key( wp_unslash( $_GET['cosw_msg'] ) ) : '';
		// phpcs:enable

		echo '<div class="wrap cosw-screen"><h1 class="wp-heading-inline">' . esc_html__( 'Order Statuses', 'app-wizards-order-statuses' ) . '</h1><hr class="wp-header-end">';
		$messages = $this->messages();
		if ( isset( $messages[ $msg ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $msg ][0] ), esc_html( $messages[ $msg ][1] ) );
		}

		$custom = Statuses::all();
		if ( 'delete' === $view && isset( $custom[ $slug ] ) ) {
			$this->render_delete( $slug, $custom[ $slug ] );
		} else {
			$this->render_table( $custom );
			$this->render_form( 'edit' === $view && isset( $custom[ $slug ] ) ? $slug : '', $custom );
			$this->render_options();
		}
		echo '</div>';
	}

	/**
	 * Status overview table.
	 *
	 * @param array $custom Custom statuses.
	 */
	private function render_table( $custom ) {
		$all = wc_get_order_statuses();
		/**
		 * Extra columns of the Order Statuses table, after "Bulk action".
		 *
		 * @param array $columns key => heading. Each cell is printed by the action cosw_table_cell_{key}.
		 */
		$extra = (array) apply_filters( 'cosw_table_columns', array() );
		$heads = array_merge(
			array( __( 'Status', 'app-wizards-order-statuses' ), __( 'Slug', 'app-wizards-order-statuses' ), __( 'Orders', 'app-wizards-order-statuses' ), __( 'Paid', 'app-wizards-order-statuses' ), __( 'Bulk action', 'app-wizards-order-statuses' ) ),
			array_values( $extra ),
			array( '' )
		);
		echo '<table class="widefat striped cosw-table"><thead><tr>';
		foreach ( $heads as $head ) {
			echo '<th>' . esc_html( $head ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		$paid = wc_get_is_paid_statuses();
		foreach ( $all as $key => $label ) {
			$slug      = substr( $key, 3 );
			$is_custom = isset( $custom[ $slug ] );
			$status    = $is_custom ? $custom[ $slug ] : null;
			$count     = wc_orders_count( $slug );
			$color     = $is_custom && sanitize_hex_color( $status['color'] ) ? sanitize_hex_color( $status['color'] ) : '';
			echo '<tr' . ( $is_custom ? ' class="cosw-custom"' : '' ) . '>';
			echo '<td><mark class="order-status status-' . esc_attr( $slug ) . '"' . ( $color ? ' style="background:' . esc_attr( $color ) . ';color:' . esc_attr( Statuses::text_color( $color ) ) . '"' : '' ) . '><span>' . esc_html( $label ) . '</span></mark>' . ( $is_custom ? '' : ' <span class="description">' . esc_html__( 'built in', 'app-wizards-order-statuses' ) . '</span>' ) . '</td>';
			echo '<td><code>' . esc_html( $slug ) . '</code></td>';
			echo '<td><a href="' . esc_url( admin_url( 'admin.php?page=wc-orders&status=' . $key ) ) . '">' . (int) $count . '</a></td>';
			echo '<td>' . ( in_array( $slug, $paid, true ) ? '&#10003;' : '' ) . '</td>';
			if ( $is_custom ) {
				echo '<td>' . ( 'yes' === $status['bulk'] ? '&#10003;' : '' ) . '</td>';
				foreach ( array_keys( $extra ) as $column ) {
					echo '<td>';
					do_action( 'cosw_table_cell_' . sanitize_key( $column ), $slug, $status );
					echo '</td>';
				}
				echo '<td class="cosw-row-actions"><a href="' . esc_url( self::url( array( 'view' => 'edit', 'slug' => $slug ) ) ) . '">' . esc_html__( 'Edit', 'app-wizards-order-statuses' ) . '</a> | <a class="cosw-delete" href="' . esc_url( self::url( array( 'view' => 'delete', 'slug' => $slug ) ) ) . '">' . esc_html__( 'Delete', 'app-wizards-order-statuses' ) . '</a></td>';
			} else {
				echo str_repeat( '<td></td>', 2 + count( $extra ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Empty cells.
			}
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Add / edit form.
	 *
	 * @param string $editing Slug being edited or ''.
	 * @param array  $custom  Custom statuses.
	 */
	private function render_form( $editing, $custom ) {
		$status = $editing ? $custom[ $editing ] : Statuses::defaults();

		echo '<h2 id="cosw-form">' . esc_html( $editing ? __( 'Edit status', 'app-wizards-order-statuses' ) : __( 'Add a status', 'app-wizards-order-statuses' ) ) . '</h2>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cosw-form">
			<input type="hidden" name="action" value="cosw_save" />
			<input type="hidden" name="editing" value="<?php echo esc_attr( $editing ); ?>" />
			<?php wp_nonce_field( 'cosw_save' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="cosw-label"><?php esc_html_e( 'Name', 'app-wizards-order-statuses' ); ?></label></th>
					<td><input type="text" id="cosw-label" name="label" class="regular-text" maxlength="50" required value="<?php echo esc_attr( $status['label'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Packed', 'app-wizards-order-statuses' ); ?>" /></td></tr>
				<tr><th scope="row"><label for="cosw-slug"><?php esc_html_e( 'Slug', 'app-wizards-order-statuses' ); ?></label></th>
					<td><input type="text" id="cosw-slug" name="slug" maxlength="17" pattern="(?=.*[a-z\-])[a-z0-9][a-z0-9\-]*" value="<?php echo esc_attr( $editing ); ?>" <?php disabled( (bool) $editing ); ?> placeholder="<?php esc_attr_e( 'Generated from the name', 'app-wizards-order-statuses' ); ?>" />
					<p class="description"><?php esc_html_e( 'Lowercase letters, numbers and dashes, up to 17 characters. It cannot be changed later.', 'app-wizards-order-statuses' ); ?></p></td></tr>
				<tr><th scope="row"><label for="cosw-color"><?php esc_html_e( 'Colour', 'app-wizards-order-statuses' ); ?></label></th>
					<td><input type="color" id="cosw-color" name="color" value="<?php echo esc_attr( sanitize_hex_color( $status['color'] ) ? sanitize_hex_color( $status['color'] ) : '#5b841b' ); ?>" /></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Counts as paid', 'app-wizards-order-statuses' ); ?></th>
					<td><label><input type="checkbox" name="paid" value="yes" <?php checked( 'yes', $status['paid'] ); ?> /> <?php esc_html_e( 'Treat orders in this status as paid: downloads stay available and they count in reports.', 'app-wizards-order-statuses' ); ?></label></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Bulk action', 'app-wizards-order-statuses' ); ?></th>
					<td><label><input type="checkbox" name="bulk" value="yes" <?php checked( 'yes', $status['bulk'] ); ?> /> <?php esc_html_e( 'Add "Change status to …" to the orders list bulk actions.', 'app-wizards-order-statuses' ); ?></label></td></tr>
				<?php
				/**
				 * More rows for the add / edit form.
				 *
				 * @param string $editing Slug being edited or ''.
				 * @param array  $status  Status settings.
				 */
				do_action( 'cosw_status_form_rows', $editing, $status );
				?>
			</table>
			<?php submit_button( $editing ? __( 'Save status', 'app-wizards-order-statuses' ) : __( 'Add status', 'app-wizards-order-statuses' ), 'primary', 'submit', false ); ?>
			<?php if ( $editing ) : ?>
				<a class="button" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Cancel', 'app-wizards-order-statuses' ); ?></a>
			<?php endif; ?>
		</form>
		<?php
		if ( ! cosw_is_pro() ) {
			$this->render_pro_note();
		}
	}

	/**
	 * What the Pro version adds, shown once under the form in the free version.
	 */
	private function render_pro_note() {
		?>
		<div class="cosw-pro-note">
			<p><strong><?php esc_html_e( 'More in Pro', 'app-wizards-order-statuses' ); ?></strong></p>
			<ul>
				<li><?php esc_html_e( 'One-click buttons on the orders list, e.g. "Mark as packed" on Processing orders.', 'app-wizards-order-statuses' ); ?></li>
				<li><?php esc_html_e( 'A customer email for each status, with the order details and your own subject and text.', 'app-wizards-order-statuses' ); ?></li>
			</ul>
			<p><a class="button" href="<?php echo esc_url( Admin::pro_url( 'statuses-screen' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See Custom Order Statuses Pro', 'app-wizards-order-statuses' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * Delete confirmation with reassignment.
	 *
	 * @param string $slug   Slug.
	 * @param array  $status Status.
	 */
	private function render_delete( $slug, $status ) {
		$count = wc_orders_count( $slug );
		/* translators: %s: status name */
		echo '<h2>' . esc_html( sprintf( __( 'Delete the "%s" status', 'app-wizards-order-statuses' ), $status['label'] ) ) . '</h2>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="cosw_delete" />
			<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>" />
			<?php wp_nonce_field( 'cosw_delete_' . $slug ); ?>
			<p>
				<?php
				/* translators: %d: number of orders */
				echo esc_html( sprintf( _n( '%d order has this status. Choose where to move it. Customers are not emailed about the move.', '%d orders have this status. Choose where to move them. Customers are not emailed about the move.', $count, 'app-wizards-order-statuses' ), $count ) );
				?>
			</p>
			<p><label for="cosw-target"><?php esc_html_e( 'Move orders to', 'app-wizards-order-statuses' ); ?></label>
				<select id="cosw-target" name="target" required>
					<?php foreach ( self::selectable_statuses() as $key => $label ) : ?>
						<?php if ( 'wc-' . $slug === $key ) { continue; } ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( 'wc-on-hold', $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select></p>
			<?php submit_button( __( 'Delete status', 'app-wizards-order-statuses' ), 'delete', 'submit', false ); ?>
			<a class="button" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Cancel', 'app-wizards-order-statuses' ); ?></a>
		</form>
		<?php
	}

	/**
	 * Plugin options.
	 */
	private function render_options() {
		?>
		<h2><?php esc_html_e( 'Options', 'app-wizards-order-statuses' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="cosw_options" />
			<?php wp_nonce_field( 'cosw_options' ); ?>
			<label><input type="checkbox" name="remove_data" value="yes" <?php checked( 'yes', get_option( 'cosw_remove_data', 'no' ) ); ?> /> <?php esc_html_e( 'Remove settings when the plugin is deleted. Orders in custom statuses should be moved first.', 'app-wizards-order-statuses' ); ?></label>
			<?php submit_button( __( 'Save options', 'app-wizards-order-statuses' ), 'secondary' ); ?>
		</form>
		<?php
	}

	/**
	 * Statuses an order can sensibly be moved to: everything except WooCommerce's internal checkout draft.
	 *
	 * @return array wc-slug => label.
	 */
	public static function selectable_statuses() {
		$statuses = wc_get_order_statuses();
		unset( $statuses['wc-checkout-draft'] );
		return $statuses;
	}

	/**
	 * Permission gate for handlers.
	 */
	private function gate() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'app-wizards-order-statuses' ) );
		}
	}

	/**
	 * Add or update a status.
	 */
	public function save() {
		$this->gate();
		check_admin_referer( 'cosw_save' );
		$custom  = Statuses::all();
		$editing = isset( $_POST['editing'] ) ? sanitize_key( wp_unslash( $_POST['editing'] ) ) : '';
		$label   = isset( $_POST['label'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['label'] ) ) ) : '';
		if ( '' === $label ) {
			$this->back( 'no_label', $editing ? array( 'view' => 'edit', 'slug' => $editing ) : array() );
		}
		$label = mb_substr( $label, 0, 50 );

		if ( $editing ) {
			if ( ! isset( $custom[ $editing ] ) ) {
				$this->back( 'not_found' );
			}
			$slug = $editing;
		} else {
			$raw  = isset( $_POST['slug'] ) ? sanitize_text_field( wp_unslash( $_POST['slug'] ) ) : '';
			$slug = '' !== $raw ? strtolower( $raw ) : sanitize_title( $label );
			$slug = preg_replace( '/^wc-/', '', $slug );
			if ( '' === $raw ) {
				$slug = trim( substr( $slug, 0, 17 ), '-' );
			}
			if ( ! Statuses::valid_slug_format( $slug ) ) {
				$this->back( 'bad_slug' );
			}
			if ( isset( wc_get_order_statuses()[ 'wc-' . $slug ] ) || in_array( $slug, array( 'trash', 'draft', 'auto-draft', 'checkout-draft' ), true ) ) {
				$this->back( 'taken' );
			}
		}

		// Settings this form does not show keep their stored value.
		$status = array_merge(
			isset( $custom[ $slug ] ) ? $custom[ $slug ] : Statuses::defaults(),
			array(
				'label' => $label,
				'color' => sanitize_hex_color( isset( $_POST['color'] ) ? wp_unslash( $_POST['color'] ) : '' ) ? sanitize_hex_color( wp_unslash( $_POST['color'] ) ) : '#5b841b',
				'paid'  => isset( $_POST['paid'] ) ? 'yes' : 'no',
				'bulk'  => isset( $_POST['bulk'] ) ? 'yes' : 'no',
			)
		);
		/**
		 * The status about to be saved, after the form's own fields were read.
		 *
		 * @param array  $status Status settings.
		 * @param string $slug   Slug without prefix.
		 */
		$filtered        = apply_filters( 'cosw_status_to_save', $status, $slug );
		$custom[ $slug ] = is_array( $filtered ) ? $filtered : $status;
		Statuses::save_all( $custom );
		$this->back( 'saved' );
	}

	/**
	 * Delete a status after moving its orders.
	 */
	public function delete() {
		$this->gate();
		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
		check_admin_referer( 'cosw_delete_' . $slug );
		$custom = Statuses::all();
		if ( ! isset( $custom[ $slug ] ) ) {
			$this->back( 'not_found' );
		}
		$target = isset( $_POST['target'] ) ? sanitize_text_field( wp_unslash( $_POST['target'] ) ) : '';
		if ( ! isset( self::selectable_statuses()[ $target ] ) || 'wc-' . $slug === $target ) {
			$this->back( 'bad_target', array( 'view' => 'delete', 'slug' => $slug ) );
		}
		self::move_orders( $slug, substr( $target, 3 ), $custom[ $slug ]['label'] );
		unset( $custom[ $slug ] );
		Statuses::save_all( $custom );
		$this->back( 'deleted' );
	}

	/**
	 * Move every order from one status to another without sending emails.
	 *
	 * @param string $from  Slug without prefix.
	 * @param string $to    Slug without prefix.
	 * @param string $label Old status label for the order note.
	 * @return int Orders moved.
	 */
	public static function move_orders( $from, $to, $label ) {
		$silence = static function () {
			return false;
		};
		foreach ( WC()->mailer()->get_emails() as $email ) {
			add_filter( 'woocommerce_email_enabled_' . $email->id, $silence, PHP_INT_MAX );
		}
		$moved = 0;
		do {
			$ids = wc_get_orders(
				array(
					'status' => array( 'wc-' . $from ),
					'limit'  => 100,
					'return' => 'ids',
				)
			);
			foreach ( $ids as $id ) {
				$order = wc_get_order( $id );
				if ( $order ) {
					/* translators: %s: deleted status name */
					$order->update_status( $to, sprintf( __( 'Moved here because the "%s" status was deleted.', 'app-wizards-order-statuses' ), $label ) );
					++$moved;
				}
			}
		} while ( count( $ids ) === 100 );
		foreach ( WC()->mailer()->get_emails() as $email ) {
			remove_filter( 'woocommerce_email_enabled_' . $email->id, $silence, PHP_INT_MAX );
		}
		return $moved;
	}

	/**
	 * Save plugin options.
	 */
	public function save_options() {
		$this->gate();
		check_admin_referer( 'cosw_options' );
		update_option( 'cosw_remove_data', isset( $_POST['remove_data'] ) ? 'yes' : 'no' );
		$this->back( 'options' );
	}
}
