<?php
/**
 * Giga Checkout Optimizer - Activator Class
 *
 * Handles plugin activation and deactivation routines.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Activator
 */
class Giga_CO_Activator {

    /**
     * Activate the plugin
     */
    public static function activate() {
        // Check if WooCommerce is active
        if (!self::is_woocommerce_active()) {
            deactivate_plugins(GIGA_CO_PLUGIN_BASENAME);
            wp_die(
                __('Giga Checkout Optimizer requires WooCommerce to be installed and active.', 'giga-checkout-optimizer'),
                __('Plugin Activation Error', 'giga-checkout-optimizer'),
                array('back_link' => true)
            );
        }

        // Check PHP version
        if (version_compare(PHP_VERSION, '8.0', '<')) {
            deactivate_plugins(GIGA_CO_PLUGIN_BASENAME);
            wp_die(
                __('Giga Checkout Optimizer requires PHP 8.0 or higher.', 'giga-checkout-optimizer'),
                __('Plugin Activation Error', 'giga-checkout-optimizer'),
                array('back_link' => true)
            );
        }

        // Check WordPress version
        if (version_compare(get_bloginfo('version'), '6.0', '<')) {
            deactivate_plugins(GIGA_CO_PLUGIN_BASENAME);
            wp_die(
                __('Giga Checkout Optimizer requires WordPress 6.0 or higher.', 'giga-checkout-optimizer'),
                __('Plugin Activation Error', 'giga-checkout-optimizer'),
                array('back_link' => true)
            );
        }

        // Set default options
        self::set_default_options();

        // Set activation transient
        set_transient('giga_co_activated', true, 30);

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Check if WooCommerce is active
     */
    private static function is_woocommerce_active() {
        $active_plugins = (array) get_option('active_plugins', array());

        if (is_multisite()) {
            $active_plugins = array_merge(
                $active_plugins,
                array_keys((array) get_site_option('active_sitewide_plugins', array()))
            );
        }

        return in_array('woocommerce/woocommerce.php', $active_plugins, true) || class_exists('WooCommerce');
    }

    /**
     * Set default options
     */
    private static function set_default_options() {
        $defaults = array(
            'giga_co_version' => GIGA_CO_VERSION,
            'giga_co_preset' => 'standard', // minimal, standard, maximum
            'giga_co_fields_enabled' => true,
            'giga_co_trust_badges_enabled' => true,
            'giga_co_email_capture_enabled' => true,
            'giga_co_email_capture_position' => 'step1',
            'giga_co_phone_field_required' => true,
            'giga_co_order_notes_enabled' => true,
            'giga_co_trust_badges' => array(
                'secure_checkout' => array('enabled' => true),
                'money_back_guarantee' => array('enabled' => true),
                'free_shipping' => array('enabled' => true),
                'ssl_secured' => array('enabled' => true),
                'customer_support' => array('enabled' => true),
            ),
            'giga_co_fields_to_remove' => array(
                'billing_company' => false,
                'billing_address_2' => false,
                'shipping_company' => false,
                'shipping_address_2' => false,
            ),
            'giga_co_fields_to_add' => array(),
            'giga_co_field_order' => array(),
        );
        
        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
    }
}
