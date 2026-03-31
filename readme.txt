=== Giga Checkout Optimizer ===
Contributors: gigabithosting
Tags: woocommerce, checkout, trust badges, checkout fields, conversion
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight WooCommerce checkout improvements with presets, multi-step checkout, trust badges, field controls, and earlier email emphasis.

== Description ==

Giga Checkout Optimizer helps simplify the WooCommerce checkout experience without adding a heavy checkout builder.

This release focuses on a smaller, stable feature set:

* Three quick-start presets for common checkout cleanup needs
* Field cleanup plus configurable labels, placeholders, required states, and field order
* Optional 3-step checkout flow with progress indicators
* Trust badges with editable copy, multiple placement controls, and shared style settings
* Earlier email emphasis to make order updates and receipts clearer
* Optional shopper opt-in email save for multi-step checkout continuation
* Optional billing phone requirement and order notes visibility controls
* Preset preview links for testing before you save
* A polished WooCommerce admin dashboard for setup and iteration

Version 1.0.0 focuses on stable checkout presentation changes and does not modify payment processing.

If you enable the optional email-save feature, the plugin stores the shopper email locally only after the shopper explicitly opts in on checkout. The plugin does not send checkout data to an external service.

This version does not include:

* Full analytics dashboards or A/B testing
* Native express payment integrations
* Extra compliance certifications or legal guarantees

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/giga-checkout-optimizer` directory, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the `Plugins` screen in WordPress.
3. Go to `Giga Checkout Optimizer -> Settings`.
4. Choose a preset or enable only the features you want.
5. Test your checkout on a staging site before using it on a live store.

== Frequently Asked Questions ==

= Does this plugin work with WooCommerce Checkout Blocks? =

It includes compatibility-minded frontend support and WooCommerce compatibility declarations, but you should still test your exact Checkout Blocks setup on staging before using it on a live store.

= Does this plugin create custom database tables? =

Yes. Version 1.0.0 creates a lightweight internal table for the optional opt-in email save feature.

= Does this plugin send abandoned cart emails? =

No. It can optionally save the shopper email early during multi-step checkout only after the shopper opts in, but it does not send recovery emails in this release.

= Does this plugin collect personal data? =

By default, the plugin adjusts checkout presentation and does not send checkout data to an external service. If you enable the optional email-save feature, the plugin stores the shopper email locally only after the shopper checks the opt-in box. The plugin also supports WordPress personal data export and erasure tools for these records.

= Can I enable only one feature? =

Yes. You can enable or disable field management, trust badges, email emphasis, and multi-step checkout independently.

= Can I change which trust badges are shown? =

Yes. Each included badge can be enabled or disabled independently, with its own copy, position, and optional custom selector.

= Can I preview a preset before saving it? =

Yes. Each preset card includes a preview link that opens checkout with that preset applied for your current session only.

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
* Added checkout field cleanup, copy, ordering, and required-state controls
* Added optional multi-step checkout flow with progress indicators
* Added trust badge text, placement, style, and payment logo controls
* Added earlier billing email emphasis for classic checkout
* Added billing phone requirement and order notes visibility controls
* Added preset preview and plugin default reset tools
* Added a refreshed admin dashboard and settings experience
* Added lightweight internal storage for optional opt-in email save

== Upgrade Notice ==

= 1.0.0 =
Initial release focused on classic WooCommerce checkout improvements.
