<?php
/**
 * Giga Checkout Optimizer - Activator Class
 *
 * Handles plugin activation routines.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Giga_CO_Activator {

    /**
     * Activate the plugin.
     */
    public static function activate() {
        if (!self::is_woocommerce_active()) {
            deactivate_plugins(GIGA_CO_PLUGIN_BASENAME);
            wp_die(
                __('Giga Checkout Optimizer requires WooCommerce to be installed and active.', 'giga-checkout-optimizer'),
                __('Plugin Activation Error', 'giga-checkout-optimizer'),
                array('back_link' => true)
            );
        }

        if (version_compare(PHP_VERSION, '8.0', '<')) {
            deactivate_plugins(GIGA_CO_PLUGIN_BASENAME);
            wp_die(
                __('Giga Checkout Optimizer requires PHP 8.0 or higher.', 'giga-checkout-optimizer'),
                __('Plugin Activation Error', 'giga-checkout-optimizer'),
                array('back_link' => true)
            );
        }

        if (version_compare(get_bloginfo('version'), '6.0', '<')) {
            deactivate_plugins(GIGA_CO_PLUGIN_BASENAME);
            wp_die(
                __('Giga Checkout Optimizer requires WordPress 6.0 or higher.', 'giga-checkout-optimizer'),
                __('Plugin Activation Error', 'giga-checkout-optimizer'),
                array('back_link' => true)
            );
        }

        self::set_default_options();
        self::create_plugin_tables();

        set_transient('giga_co_activated', true, 30);
        flush_rewrite_rules();
    }

    /**
     * Check if WooCommerce is active.
     *
     * @return bool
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
     * Set default plugin options.
     */
    private static function set_default_options() {
        foreach (Giga_CO_Config::get_default_options() as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
                continue;
            }

            if ('giga_co_version' === $key) {
                update_option($key, $value);
            }
        }
    }

    /**
     * Create plugin data tables.
     */
    private static function create_plugin_tables() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();
        $emails_table    = $wpdb->prefix . 'giga_co_abandoned_emails';

        $emails_sql = "CREATE TABLE {$emails_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            email varchar(190) NOT NULL,
            session_token varchar(64) NOT NULL,
            consent tinyint(1) NOT NULL DEFAULT 0,
            status varchar(40) NOT NULL DEFAULT 'captured',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY session_token (session_token),
            KEY email (email),
            KEY created_at (created_at)
        ) {$charset_collate};";

        dbDelta($emails_sql);
    }
}
