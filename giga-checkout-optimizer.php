<?php
/**
 * Plugin Name: Giga Checkout Optimizer
 * Plugin URI: https://gigabithosting.com/giga-checkout-optimizer
 * Description: Lightweight WooCommerce checkout improvements with presets, multi-step flow, trust badges, field controls, and earlier email emphasis.
 * Version: 1.0.0
 * Author: Gigabit Hosting
 * Author URI: https://gigabit.agency
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: giga-checkout-optimizer
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 10.6
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('GIGA_CO_VERSION', '1.0.0');
define('GIGA_CO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GIGA_CO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GIGA_CO_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('GIGA_CO_PLUGIN_FILE', __FILE__);
define('GIGA_CO_ADMIN_URL', GIGA_CO_PLUGIN_URL . 'admin/');
define('GIGA_CO_PUBLIC_URL', GIGA_CO_PLUGIN_URL . 'public/');

add_action(
    'before_woocommerce_init',
    function() {
        if (!class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            return;
        }

        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
);

require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-plugin.php';

register_activation_hook(__FILE__, array('Giga_CO_Plugin', 'activate'));
register_deactivation_hook(__FILE__, array('Giga_CO_Plugin', 'deactivate'));

/**
 * Initialize the plugin
 */
if (!function_exists('giga_checkout_optimizer')) {
    function giga_checkout_optimizer() {
        return Giga_CO_Plugin::get_instance();
    }
}

// Start the plugin
giga_checkout_optimizer();
