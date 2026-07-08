# WooCommerce Admin Order Notifier

A real, installable WooCommerce PHP plugin that sends customisable HTML email alerts to the store admin whenever an order moves to a watched status.

## Features

- Hooks into `woocommerce_order_status_changed` — one of WooCommerce's core order lifecycle hooks
- Dedicated settings tab under **WooCommerce → Settings → Order Notifier**
- Configurable recipient email, watched statuses (multi-select), and email subject line
- Subject line supports `{order_id}`, `{status}`, and `{site_name}` placeholders
- Rich HTML email with order details table and a direct admin link
- Private order note logged on every trigger — confirms the hook fired even without a mail server
- Shortcode `[woan_order_summary order_id="X"]` renders a compact order summary on any page or post
- Follows WordPress coding standards: `esc_html()`, `wp_kses_post()`, `sanitize_email()`, nonce-safe options via `woocommerce_update_options()`
- Translation-ready with `__()` and `_e()`

## Installation

1. Download the `.zip` from [Releases](https://github.com/chandansrao/woo-admin-order-notifier/releases) or clone this repo
2. In WordPress admin go to **Plugins → Add New → Upload Plugin**
3. Upload the `.zip` and click **Activate**
4. Configure under **WooCommerce → Settings → Order Notifier**

## How It Works
Order status changes in WooCommerce
↓
woocommerce_order_status_changed hook fires
↓
Plugin checks: notifications enabled? new status in watched list?
↓
Builds HTML email → wp_mail() → admin inbox
↓
Private order note logged (works even without a mail server)
## Settings

| Setting | Description |
|---------|-------------|
| Enable Notifications | Master on/off toggle |
| Notification Email | Recipient address (defaults to site admin email) |
| Watch These Statuses | Multi-select: On hold, Cancelled, Failed, etc. |
| Email Subject | Customisable with `{order_id}`, `{status}`, `{site_name}` |
| Log to Order Notes | Adds a private note on every trigger for easy verification |

## Shortcode
[woan_order_summary order_id="5"]
Renders a compact order summary box (status, total, date) on any page or post.

## Tech Stack

- PHP 7.4+
- WordPress 6.0+
- WooCommerce 7.0+
- WooCommerce Settings API
- WordPress Plugin Boilerplate standards

## Local Development

Built and tested on:
- Windows 11 + WSL 2 (Ubuntu 22.04)
- Docker Desktop (WordPress + MySQL containers)
- WordPress at `localhost:8888`

## License

GPL-2.0+
