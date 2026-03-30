=== Giga Checkout Optimizer ===
Contributors: gigabithosting
Tags: woocommerce, checkout, trust badges, checkout fields, conversion
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight WooCommerce checkout improvements for classic checkout with presets, trust badges, field cleanup, and earlier email emphasis.

== Description ==

Giga Checkout Optimizer helps simplify the classic WooCommerce checkout experience without adding a heavy checkout builder.

This release focuses on a smaller, stable feature set:

* Three quick-start presets for common checkout cleanup needs
* Field cleanup for commonly unnecessary billing and shipping fields
* Trust badges with editable copy and placement controls
* Earlier email emphasis to make order updates and receipts clearer
* Optional billing phone requirement and order notes visibility controls
* A polished WooCommerce admin dashboard for setup and iteration

Giga Checkout Optimizer is designed for WooCommerce's classic checkout flow in version 1.0.0.

This version does not include:

* WooCommerce Checkout Blocks support
* Abandoned cart tracking or recovery emails
* A/B testing or analytics
* Extra compliance certifications or legal guarantees

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/giga-checkout-optimizer` directory, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the `Plugins` screen in WordPress.
3. Go to `Giga Checkout Optimizer -> Settings`.
4. Choose a preset or enable only the features you want.
5. Test your checkout on a staging site before using it on a live store.

== Frequently Asked Questions ==

= Does this plugin work with WooCommerce Checkout Blocks? =

Not in version 1.0.0. This release is built for WooCommerce's classic checkout flow.

= Does this plugin create custom database tables? =

No. Version 1.0.0 does not create custom tables.

= Does this plugin send abandoned cart emails? =

No. This release highlights the email field earlier in checkout, but it does not track abandoned carts or send recovery emails.

= Can I enable only one feature? =

Yes. You can enable or disable field cleanup, trust badges, and email emphasis independently.

= Can I change which trust badges are shown? =

Yes. The included trust badges can be enabled or disabled from the settings page, and each badge can have its own text and position.

= Can I make the billing phone field optional? =

Yes. You can choose whether billing phone remains required from the plugin settings.

= Can I hide order notes? =

Yes. You can hide the optional order notes textarea for a cleaner checkout.

= Will it modify existing orders? =

No. The plugin adjusts checkout presentation and field behavior for new checkouts. It does not rewrite existing orders.

== Changelog ==

= 1.0.0 =
* Initial public release
* Added three quick-start presets
* Added checkout field cleanup controls
* Added trust badge text and placement controls
* Added earlier billing email emphasis for classic checkout
* Added billing phone requirement and order notes visibility controls
* Added a refreshed admin dashboard and settings experience
* Added WordPress.org-ready packaging and documentation cleanup

== Upgrade Notice ==

= 1.0.0 =
Initial release focused on classic WooCommerce checkout improvements.
