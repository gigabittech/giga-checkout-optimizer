<?php
/**
 * Giga Checkout Optimizer - Internationalization Class
 *
 * Handles plugin internationalization and translation.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_I18n
 */
class Giga_CO_I18n {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        add_action('init', array($this, 'load_plugin_textdomain'));
    }

    /**
     * Load plugin text domain
     */
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'giga-checkout-optimizer',
            false,
            dirname(GIGA_CO_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Get translated string with context
     *
     * @param string $string The string to translate
     * @param string $context The context for the string
     * @return string Translated string
     */
    public static function translate_with_context($string, $context = '') {
        return _x($string, $context, 'giga-checkout-optimizer');
    }

    /**
     * Get translated string
     *
     * @param string $string The string to translate
     * @return string Translated string
     */
    public static function translate($string) {
        return __($string, 'giga-checkout-optimizer');
    }

    /**
     * Echo translated string
     *
     * @param string $string The string to translate
     */
    public static function _e($string) {
        _e($string, 'giga-checkout-optimizer');
    }

    /**
     * Echo translated string with context
     *
     * @param string $string The string to translate
     * @param string $context The context for the string
     */
    public static function _ex($string, $context = '') {
        _ex($string, $context, 'giga-checkout-optimizer');
    }

    /**
     * Get translated singular/plural string
     *
     * @param string $single The singular form
     * @param string $plural The plural form
     * @param int $number The number to compare against
     * @return string Translated string
     */
    public static function translate_plural($single, $plural, $number) {
        return _n($single, $plural, $number, 'giga-checkout-optimizer');
    }

    /**
     * Echo translated singular/plural string
     *
     * @param string $single The singular form
     * @param string $plural The plural form
     * @param int $number The number to compare against
     */
    public static function translate_ne($single, $plural, $number) {
        echo _n($single, $plural, $number, 'giga-checkout-optimizer');
    }
}
