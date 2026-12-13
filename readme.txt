=== App Wizards Order Statuses for WooCommerce ===
Contributors: appwizards
Tags: woocommerce, order status, custom order status, order workflow, bulk actions
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add your own order statuses such as Packed, Awaiting pickup or Ready to ship, with colours, bulk actions and safe deletion.

== Description ==

App Wizards Order Statuses, from [Plugin Wizards](https://pluginwizards.com), lets you match WooCommerce's order flow to how your shop really works: Packed, Ready to ship, Awaiting pickup, Awaiting parts, or whatever your fulfilment workflow needs. New statuses behave like the built-in ones: they appear in the order status dropdown, the orders list filters, bulk actions, My Account and reports, and they work with High-Performance Order Storage.

**Features**

* As many custom statuses as you need.
* Name, slug and badge colour for each.
* "Counts as paid" so downloads stay available and orders count in reports.
* "Change status to …" bulk action on the orders list.
* Safe deletion: choose which status the orders move to. Customers are not emailed about the move, and each order gets a note.
* Statuses are registered on every request, so no order ever disappears.

**Pro version**

[The Pro version](https://pluginwizards.com/plugins/custom-order-statuses/) adds:

* One-click quick action buttons on the orders list, e.g. "Mark as packed" on Processing orders.
* A customer email for each status, with the order details, editable under WooCommerce > Settings > Emails.

Everything listed under Features is in the free version, with no limit on the number of statuses.

WooCommerce is a trademark of WooCommerce, Inc. This plugin is made by Plugin Wizards and is not affiliated with or endorsed by WooCommerce.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/` or install it from the Plugins screen.
2. Activate it. WooCommerce 9.0 or newer must be active.
3. Go to WooCommerce > Order Statuses and add a status.

== Frequently Asked Questions ==

= Is there a limit on the number of statuses? =

No. The free version has no limit and nothing in it stops working later.

= Can the customer get an email when an order enters a custom status? =

That is part of the Pro version, which adds an email for each status that you edit under WooCommerce > Settings > Emails. In the free version the status name still appears in My Account.


= Can I rename a status? =

Yes, change its name at any time. The slug is fixed once created because orders store it.

= What happens to orders when I delete a status? =

You choose a status to move them to before the status is removed. The move adds an order note and sends no emails.

= Will my statuses survive deactivating the plugin? =

Orders keep their status in the database, but WooCommerce only shows statuses that are registered, so keep the plugin active, or move orders to a built-in status first.

= Does it work with the block checkout and High-Performance Order Storage? =

Yes. Statuses are registered the way WooCommerce's own are, so they work with HPOS, the block and classic checkout, and the orders list in both storage modes.

= Can customers see a custom status? =

Yes. The status name appears in My Account and in the order emails WooCommerce sends, so name statuses for customers rather than for the warehouse.

= Do orders in a custom status count in reports? =

If the status is marked "Counts as paid", its orders appear in reports and analytics and downloads stay available, like a Processing order. Otherwise they are treated like On hold.

= Can I move orders automatically after a set time? =

No. The plugin registers statuses and lets you change them by hand or in bulk; it has no timed transitions or rules about which status may follow which.

= Can I get a Slack or Telegram message when an order enters a status? =

Yes, with Slack, Telegram and Discord Order Notifications for WooCommerce, which can alert on status changes for chosen statuses, including custom ones.

== External services ==

This plugin includes the Freemius SDK. Nothing is sent to Freemius unless you choose "Allow & Continue" on the screen shown after activation. "Skip" keeps the plugin fully working and sends nothing.

If you allow it, Freemius receives, as that screen lists before you choose:

* Your WordPress user's first and last name and email address.
* The site's address and title, its WordPress and PHP versions and its language.
* This plugin's version, and whether it is active or was uninstalled.
* The names, versions and active state of the site's plugins and themes.

We use this to see which versions are in use and to send security notices. Freemius also handles the licence if you buy the Pro version.

Freemius: [terms of service](https://freemius.com/terms/) and [privacy policy](https://freemius.com/privacy/).

== Screenshots ==

1. The Order Statuses screen: your statuses with their colours, the paid flag and bulk actions, and the form to add one.
2. Custom status badges and filters on the orders list.
3. Custom statuses in an order's status menu.

== Changelog ==

= 1.1.0 =
* First release on WordPress.org.
