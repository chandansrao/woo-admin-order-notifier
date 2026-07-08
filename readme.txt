=== WooCommerce Admin Order Notifier ===
Contributors: chandansrao
Tags: woocommerce, order, notification, email, admin, status
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
WC requires at least: 7.0
WC tested up to: 8.5
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sends customisable HTML email alerts to the admin whenever a WooCommerce order moves to a watched status.

== Description ==

WooCommerce Admin Order Notifier keeps store owners in the loop by firing a rich HTML email alert the moment an order transitions to any status you choose — on-hold, failed, cancelled, or any other native WooCommerce status.

**Features**

* Configurable notification email address
* Multi-select: choose exactly which statuses trigger an alert
* Custom email subject line with {order_id}, {status}, {site_name} placeholders
* Rich HTML email with order table and a direct "View Order" button
* Private order note logged on every send attempt — works even without a real mail server
* Shortcode [woan_order_summary order_id="X"] embeds a compact order summary anywhere
* Settings page at WooCommerce › Settings › Order Notifier
* WordPress coding standards: escaped output, sanitised input, translation-ready

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/, or go to Plugins › Add New › Upload Plugin.
2. Activate the plugin.
3. Go to WooCommerce › Settings › Order Notifier to configure.

== Frequently Asked Questions ==

= Does this work without a real mail server? =
Yes. Even if wp_mail() cannot send, a private order note is added to the order so you can confirm the hook fired.

= Which statuses can I watch? =
Any native WooCommerce status: Pending, Processing, On Hold, Completed, Cancelled, Refunded, Failed.

= What placeholders are available in the subject line? =
{order_id}, {status}, and {site_name}.

= How do I use the shortcode? =
Add [woan_order_summary order_id="5"] to any page or post, replacing 5 with a real order ID.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
