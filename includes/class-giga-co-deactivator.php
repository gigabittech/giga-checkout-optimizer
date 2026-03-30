<?php
/**
 * Giga Checkout Optimizer - Deactivator Class
 *
 * Handles plugin deactivation routines.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Deactivator
 */
class Giga_CO_Deactivator {

    /**
     * Deactivate the plugin
     */
    public static function deactivate() {
        // Clear transients
        self::clear_transients();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Clear legacy scheduled events from earlier development builds.
        wp_clear_scheduled_hook('giga_co_cleanup_abandoned_carts');
        wp_clear_scheduled_hook('giga_co_send_recovery_emails');
        
        // Set deactivation transient
        set_transient('giga_co_deactivated', true, 30);
    }

    /**
     * Clear plugin transients
     */
    private static function clear_transients() {
        // Clear current and legacy plugin-related transients.
        $transients = array(
            'giga_co_activated',
            'giga_co_deactivated',
            'giga_co_checkout_fields',
            'giga_co_trust_badges_cache',
            'giga_co_multistep_config',
            'giga_co_presets_cache',
        );
        
        foreach ($transients as $transient) {
            delete_transient($transient);
        }
    }
}
