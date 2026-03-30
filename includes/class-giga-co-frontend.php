<?php
/**
 * Giga Checkout Optimizer - Frontend Runtime Class
 *
 * Handles lightweight frontend runtime support for classic and block checkout.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Frontend
 */
class Giga_CO_Frontend {

    /**
     * Single instance of the class.
     *
     * @var Giga_CO_Frontend|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Giga_CO_Frontend
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'), 25);
    }

    /**
     * Enqueue frontend runtime assets.
     */
    public function enqueue_assets() {
        if (!function_exists('is_checkout') || !is_checkout()) {
            return;
        }

        wp_enqueue_script(
            'giga-co-checkout-runtime',
            GIGA_CO_PLUGIN_URL . 'assets/js/frontend.js',
            array(),
            GIGA_CO_VERSION,
            true
        );

        wp_localize_script(
            'giga-co-checkout-runtime',
            'giga_co_frontend',
            array(
                'fields_enabled'      => (bool) get_option('giga_co_fields_enabled', true),
                'trust_badges_enabled'=> (bool) get_option('giga_co_trust_badges_enabled', true),
                'email_enabled'       => Giga_CO_Email_Capture::is_enabled(),
                'email_position'      => Giga_CO_Email_Capture::get_position(),
                'phone_required'      => (bool) get_option('giga_co_phone_field_required', true),
                'order_notes_enabled' => (bool) get_option('giga_co_order_notes_enabled', true),
                'fields_to_remove'    => Giga_CO_Fields::get_normalized_fields_to_remove(),
                'trust_badges'        => array(
                    'top'    => Giga_CO_Trust_Badges::get_trust_badges_markup('top'),
                    'bottom' => Giga_CO_Trust_Badges::get_trust_badges_markup('bottom'),
                ),
                'strings'             => array(
                    'optional_suffix' => __('optional', 'giga-checkout-optimizer'),
                ),
            )
        );
    }
}
