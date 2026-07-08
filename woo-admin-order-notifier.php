<?php
/**
 * Plugin Name:       WooCommerce Admin Order Notifier
 * Plugin URI:        https://github.com/chandansrao/woo-admin-order-notifier
 * Description:       Sends customisable HTML email alerts to the admin whenever a WooCommerce order moves to a watched status. Configure under WooCommerce › Settings › Order Notifier.
 * Version:           1.0.0
 * Author:            Chandan S Rao
 * Author URI:        https://github.com/chandansrao
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       woo-admin-order-notifier
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   8.5
 *
 * @package WooAdminOrderNotifier
 */

defined( 'ABSPATH' ) || exit;

define( 'WOAN_VERSION',         '1.0.0' );
define( 'WOAN_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class — singleton.
 */
final class WooAdminOrderNotifier {

	/** @var self|null */
	private static $instance = null;

	// -------------------------------------------------------------------------
	// Bootstrap
	// -------------------------------------------------------------------------

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	public function init() {
		// Bail if WooCommerce is not active.
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_wc_missing' ) );
			return;
		}

		// Load translations.
		load_plugin_textdomain(
			'woo-admin-order-notifier',
			false,
			dirname( WOAN_PLUGIN_BASENAME ) . '/languages'
		);

		// WooCommerce Settings API — new tab.
		add_filter( 'woocommerce_settings_tabs_array',  array( $this, 'add_settings_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_woan',   array( $this, 'render_settings'  ) );
		add_action( 'woocommerce_update_options_woan',  array( $this, 'save_settings'    ) );

		// Core order hook.
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_status_changed' ), 10, 4 );

		// Shortcode.
		add_shortcode( 'woan_order_summary', array( $this, 'shortcode_output' ) );

		// "Settings" link on the Plugins screen.
		add_filter(
			'plugin_action_links_' . WOAN_PLUGIN_BASENAME,
			array( $this, 'plugin_action_links' )
		);
	}

	// -------------------------------------------------------------------------
	// Admin notice — WooCommerce missing
	// -------------------------------------------------------------------------

	public function notice_wc_missing() {
		echo '<div class="notice notice-error"><p>' .
			esc_html__( 'WooCommerce Admin Order Notifier requires WooCommerce to be installed and active.', 'woo-admin-order-notifier' ) .
			'</p></div>';
	}

	// -------------------------------------------------------------------------
	// WooCommerce Settings API
	// -------------------------------------------------------------------------

	public function add_settings_tab( $tabs ) {
		$tabs['woan'] = esc_html__( 'Order Notifier', 'woo-admin-order-notifier' );
		return $tabs;
	}

	public function render_settings() {
		woocommerce_admin_fields( $this->get_settings() );
	}

	public function save_settings() {
		woocommerce_update_options( $this->get_settings() );
	}

	/**
	 * Returns all settings field definitions consumed by the WooCommerce Settings API.
	 *
	 * @return array
	 */
	private function get_settings() {
		return array(
			array(
				'title' => esc_html__( 'Order Notifier Settings', 'woo-admin-order-notifier' ),
				'type'  => 'title',
				'desc'  => esc_html__( 'Send HTML email alerts to the admin when orders move to watched statuses.', 'woo-admin-order-notifier' ),
				'id'    => 'woan_section_start',
			),
			array(
				'title'   => esc_html__( 'Enable Notifications', 'woo-admin-order-notifier' ),
				'desc'    => esc_html__( 'Activate email alerts for order status changes.', 'woo-admin-order-notifier' ),
				'id'      => 'woan_enabled',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'       => esc_html__( 'Notification Email', 'woo-admin-order-notifier' ),
				'desc'        => esc_html__( 'Recipient address for order alerts. Defaults to the site admin email.', 'woo-admin-order-notifier' ),
				'id'          => 'woan_email',
				'type'        => 'email',
				'default'     => get_option( 'admin_email' ),
				'placeholder' => get_option( 'admin_email' ),
				'css'         => 'min-width:320px;',
				'autoload'    => false,
			),
			array(
				'title'   => esc_html__( 'Watch These Statuses', 'woo-admin-order-notifier' ),
				'desc'    => esc_html__( 'Send a notification when an order transitions TO any of these statuses.', 'woo-admin-order-notifier' ),
				'id'      => 'woan_watched_statuses',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'css'     => 'min-width:320px;',
				'default' => array( 'on-hold', 'cancelled', 'failed' ),
				'options' => array(
					'pending'    => esc_html__( 'Pending payment', 'woo-admin-order-notifier' ),
					'processing' => esc_html__( 'Processing',      'woo-admin-order-notifier' ),
					'on-hold'    => esc_html__( 'On hold',         'woo-admin-order-notifier' ),
					'completed'  => esc_html__( 'Completed',       'woo-admin-order-notifier' ),
					'cancelled'  => esc_html__( 'Cancelled',       'woo-admin-order-notifier' ),
					'refunded'   => esc_html__( 'Refunded',        'woo-admin-order-notifier' ),
					'failed'     => esc_html__( 'Failed',          'woo-admin-order-notifier' ),
				),
			),
			array(
				'title'   => esc_html__( 'Email Subject', 'woo-admin-order-notifier' ),
				'desc'    => esc_html__( 'Placeholders: {order_id}, {status}, {site_name}', 'woo-admin-order-notifier' ),
				'id'      => 'woan_email_subject',
				'type'    => 'text',
				'default' => '[{site_name}] Order #{order_id} is now {status}',
				'css'     => 'min-width:420px;',
			),
			array(
				'title'   => esc_html__( 'Log to Order Notes', 'woo-admin-order-notifier' ),
				'desc'    => esc_html__( 'Add a private order note each time a notification is attempted. Useful for confirming the hook fired.', 'woo-admin-order-notifier' ),
				'id'      => 'woan_log_note',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'woan_section_end',
			),
		);
	}

	// -------------------------------------------------------------------------
	// Core: order status change handler
	// -------------------------------------------------------------------------

	/**
	 * Fires on woocommerce_order_status_changed.
	 *
	 * @param int      $order_id   The order ID.
	 * @param string   $old_status Previous status slug (no "wc-" prefix).
	 * @param string   $new_status Incoming status slug (no "wc-" prefix).
	 * @param WC_Order $order      The order object.
	 */
	public function on_status_changed( $order_id, $old_status, $new_status, $order ) {
		// 1. Global toggle.
		if ( 'yes' !== get_option( 'woan_enabled', 'yes' ) ) {
			return;
		}

		// 2. Status gate — only proceed for watched statuses.
		$watched = (array) get_option( 'woan_watched_statuses', array( 'on-hold', 'cancelled', 'failed' ) );
		if ( ! in_array( $new_status, $watched, true ) ) {
			return;
		}

		// 3. Resolve recipient.
		$to = sanitize_email( get_option( 'woan_email', get_option( 'admin_email' ) ) );
		if ( ! is_email( $to ) ) {
			$to = get_option( 'admin_email' );
		}

		// 4. Build subject with placeholder replacement.
		$raw_subject = get_option( 'woan_email_subject', '[{site_name}] Order #{order_id} is now {status}' );
		$subject     = str_replace(
			array( '{order_id}', '{status}',             '{site_name}'           ),
			array( $order_id,   ucfirst( $new_status ),  get_bloginfo( 'name' ) ),
			$raw_subject
		);

		// 5. Build HTML body and send.
		$body    = $this->build_email_body( $order, $old_status, $new_status );
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$sent    = wp_mail( $to, $subject, $body, $headers );

		// 6. Optional private order note (great for local testing without a mail server).
		if ( 'yes' === get_option( 'woan_log_note', 'yes' ) ) {
			if ( $sent ) {
				/* translators: %s: recipient email address */
				$note = sprintf( __( 'WOAN: Status-change notification sent to %s.', 'woo-admin-order-notifier' ), $to );
			} else {
				/* translators: %s: recipient email address */
				$note = sprintf( __( 'WOAN: Attempted to notify %s — wp_mail() returned false (check your mail config).', 'woo-admin-order-notifier' ), $to );
			}
			$order->add_order_note( $note, false );
		}
	}

	// -------------------------------------------------------------------------
	// HTML email body builder
	// -------------------------------------------------------------------------

	/**
	 * Builds the full HTML email body for an order status alert.
	 *
	 * @param WC_Order $order      The order object.
	 * @param string   $old_status Previous status.
	 * @param string   $new_status New status.
	 * @return string  HTML string.
	 */
	private function build_email_body( $order, $old_status, $new_status ) {
		$order_id  = $order->get_id();
		$order_url = admin_url( 'post.php?post=' . $order_id . '&action=edit' );
		$customer  = $order->get_formatted_billing_full_name();
		$email     = $order->get_billing_email();
		$total     = $order->get_formatted_order_total();
		$date      = wc_format_datetime( $order->get_date_created() );
		$items     = $order->get_item_count();

		ob_start();
		?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
body{font-family:Arial,sans-serif;color:#333;font-size:14px;margin:0;padding:0}
.wrap{max-width:580px;margin:0 auto;padding:20px}
.hdr{background:#7f54b3;color:#fff;padding:18px 22px;border-radius:4px 4px 0 0}
.hdr h2{margin:0;font-size:18px;font-weight:bold}
.bdy{border:1px solid #ddd;border-top:none;padding:22px;border-radius:0 0 4px 4px;background:#fff}
.badge{display:inline-block;padding:3px 10px;border-radius:3px;background:#e07b39;color:#fff;font-weight:bold;font-size:12px}
table{width:100%;border-collapse:collapse;margin:14px 0}
th,td{padding:8px 12px;border:1px solid #e0e0e0;text-align:left}
th{background:#f7f7f7;width:38%;font-weight:bold}
.btn{display:inline-block;padding:10px 22px;background:#7f54b3;color:#fff;text-decoration:none;border-radius:3px;margin-top:14px;font-size:14px}
.ftr{color:#aaa;font-size:11px;margin-top:18px;border-top:1px solid #eee;padding-top:12px}
</style>
</head>
<body>
<div class="wrap">
  <div class="hdr">
    <h2><?php echo esc_html( get_bloginfo( 'name' ) ); ?> &mdash; <?php esc_html_e( 'Order Status Alert', 'woo-admin-order-notifier' ); ?></h2>
  </div>
  <div class="bdy">
    <p>
      <?php
      printf(
        /* translators: 1: old status wrapped in <strong>, 2: new status wrapped in styled <span> */
        esc_html__( 'An order status has changed from %1$s to %2$s.', 'woo-admin-order-notifier' ),
        '<strong>' . esc_html( ucfirst( $old_status ) ) . '</strong>',
        '<span class="badge">' . esc_html( ucfirst( $new_status ) ) . '</span>'
      );
      ?>
    </p>
    <table>
      <tr>
        <th><?php esc_html_e( 'Order', 'woo-admin-order-notifier' ); ?></th>
        <td>#<?php echo esc_html( $order_id ); ?></td>
      </tr>
      <tr>
        <th><?php esc_html_e( 'Customer', 'woo-admin-order-notifier' ); ?></th>
        <td><?php echo esc_html( $customer ); ?></td>
      </tr>
      <tr>
        <th><?php esc_html_e( 'Email', 'woo-admin-order-notifier' ); ?></th>
        <td><?php echo esc_html( $email ); ?></td>
      </tr>
      <tr>
        <th><?php esc_html_e( 'Order Date', 'woo-admin-order-notifier' ); ?></th>
        <td><?php echo esc_html( $date ); ?></td>
      </tr>
      <tr>
        <th><?php esc_html_e( 'Items', 'woo-admin-order-notifier' ); ?></th>
        <td><?php echo esc_html( $items ); ?></td>
      </tr>
      <tr>
        <th><?php esc_html_e( 'Order Total', 'woo-admin-order-notifier' ); ?></th>
        <td><?php echo wp_kses_post( $total ); ?></td>
      </tr>
    </table>
    <a class="btn" href="<?php echo esc_url( $order_url ); ?>">
      <?php esc_html_e( 'View Order in Dashboard', 'woo-admin-order-notifier' ); ?>
    </a>
    <p class="ftr">
      <?php esc_html_e( 'Sent by WooCommerce Admin Order Notifier.', 'woo-admin-order-notifier' ); ?>
    </p>
  </div>
</div>
</body>
</html>
		<?php
		return ob_get_clean();
	}

	// -------------------------------------------------------------------------
	// Shortcode: [woan_order_summary order_id="123"]
	// -------------------------------------------------------------------------

	/**
	 * Renders a compact order summary box.
	 * Usage: [woan_order_summary order_id="5"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_output( $atts ) {
		$atts     = shortcode_atts( array( 'order_id' => 0 ), $atts, 'woan_order_summary' );
		$order_id = absint( $atts['order_id'] );

		if ( ! $order_id ) {
			return '<p>' . esc_html__( 'Please provide a valid order ID.', 'woo-admin-order-notifier' ) . '</p>';
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return '<p>' . esc_html__( 'Order not found.', 'woo-admin-order-notifier' ) . '</p>';
		}

		ob_start();
		?>
<div class="woan-summary" style="border:1px solid #ddd;padding:16px;border-radius:4px;max-width:380px;font-family:Arial,sans-serif;background:#fafafa;">
  <h3 style="margin:0 0 12px;color:#333;">
    <?php printf( esc_html__( 'Order #%s', 'woo-admin-order-notifier' ), esc_html( $order_id ) ); ?>
  </h3>
  <p style="margin:4px 0;">
    <strong><?php esc_html_e( 'Status:', 'woo-admin-order-notifier' ); ?></strong>
    <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>
  </p>
  <p style="margin:4px 0;">
    <strong><?php esc_html_e( 'Total:', 'woo-admin-order-notifier' ); ?></strong>
    <?php echo wp_kses_post( $order->get_formatted_order_total() ); ?>
  </p>
  <p style="margin:4px 0;">
    <strong><?php esc_html_e( 'Date:', 'woo-admin-order-notifier' ); ?></strong>
    <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?>
  </p>
</div>
		<?php
		return ob_get_clean();
	}

	// -------------------------------------------------------------------------
	// Plugin action link
	// -------------------------------------------------------------------------

	public function plugin_action_links( $links ) {
		$url  = esc_url( admin_url( 'admin.php?page=wc-settings&tab=woan' ) );
		$link = '<a href="' . $url . '">' . esc_html__( 'Settings', 'woo-admin-order-notifier' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}
}

// Boot the plugin.
WooAdminOrderNotifier::get_instance();
