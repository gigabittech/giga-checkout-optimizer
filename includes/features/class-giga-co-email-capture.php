<?php
/**
 * Giga Checkout Optimizer - Email Emphasis Feature Class
 *
 * Highlights the billing email field earlier in checkout.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Email_Capture
 */
class Giga_CO_Email_Capture {

    /**
     * Single instance of the class.
     *
     * @var Giga_CO_Email_Capture|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Giga_CO_Email_Capture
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
        add_filter('woocommerce_billing_fields', array($this, 'prioritize_email_field'), 5);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    /**
     * Check if the feature is enabled.
     *
     * @return bool
     */
    public static function is_enabled() {
        return (bool) get_option('giga_co_email_capture_enabled', true);
    }

    /**
     * Get the configured email position hint.
     *
     * @return string
     */
    public static function get_position() {
        return get_option('giga_co_email_capture_position', 'step1');
    }

    /**
     * Enqueue lightweight checkout styles.
     */
    public function enqueue_assets() {
        if (!is_checkout() || !self::is_enabled()) {
            return;
        }

        wp_enqueue_style(
            'giga-co-frontend',
            GIGA_CO_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            GIGA_CO_VERSION
        );
    }

    /**
     * Make the billing email field more prominent for classic checkout.
     *
     * @param array $fields Billing fields.
     * @return array
     */
    public function prioritize_email_field($fields) {
        if (!self::is_enabled() || !isset($fields['billing_email'])) {
            return $fields;
        }

        $position = self::get_position();

        $fields['billing_email']['label']       = __('Email address', 'giga-checkout-optimizer');
        $fields['billing_email']['placeholder'] = __('Enter your email address', 'giga-checkout-optimizer');
        $fields['billing_email']['description'] = __('We use this address for order updates and receipts.', 'giga-checkout-optimizer');
        $fields['billing_email']['priority']    = ('step1' === $position) ? 5 : 110;
        $fields['billing_email']['class']       = $this->append_field_classes(
            isset($fields['billing_email']['class']) ? $fields['billing_email']['class'] : array(),
            ('step1' === $position)
                ? array('giga-co-email-field', 'giga-co-email-field-priority')
                : array('giga-co-email-field', 'giga-co-email-field-standard')
        );

        return $fields;
    }

    /**
     * Append CSS classes to a WooCommerce field class list.
     *
     * @param array|string $classes Existing classes.
     * @param array        $new     Classes to append.
     * @return array
     */
    private function append_field_classes($classes, $new) {
        if (!is_array($classes)) {
            $classes = array_filter(array_map('trim', explode(' ', (string) $classes)));
        }

        foreach ($new as $class_name) {
            if (!in_array($class_name, $classes, true)) {
                $classes[] = $class_name;
            }
        }

        if (!in_array('form-row-wide', $classes, true)) {
            $classes[] = 'form-row-wide';
        }

        return $classes;
    }
}
