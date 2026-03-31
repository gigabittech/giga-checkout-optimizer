<?php
/**
 * Giga Checkout Optimizer - Security Class
 *
 * Handles security-related functionality including input sanitization,
 * output escaping, nonce verification, and capability checks.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Security
 */
class Giga_CO_Security {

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
        // Intentionally empty. The class provides shared helpers used by
        // feature modules and admin request handlers.
    }

    /**
     * Sanitize input
     *
     * @param mixed $value The value to sanitize
     * @param string $type The type of sanitization (text, email, url, integer, boolean, array)
     * @return mixed Sanitized value
     */
    public static function sanitize_input($value, $type = 'text') {
        if (is_array($value)) {
            return array_map(function($item) use ($type) {
                return self::sanitize_input($item, $type);
            }, $value);
        }
        
        switch ($type) {
            case 'text':
                return sanitize_text_field($value);
            case 'email':
                return sanitize_email($value);
            case 'url':
                return esc_url_raw($value);
            case 'integer':
                return intval($value);
            case 'float':
                return floatval($value);
            case 'boolean':
                return rest_sanitize_boolean($value);
            case 'key':
                return sanitize_key($value);
            case 'html':
                return wp_kses_post($value);
            case 'textarea':
                return sanitize_textarea_field($value);
            case 'array':
                return array_map(function($item) {
                    return self::sanitize_input($item, 'text');
                }, $value);
            default:
                return sanitize_text_field($value);
        }
    }

    /**
     * Escape output
     *
     * @param mixed $value The value to escape
     * @param string $type The type of escaping (html, attr, url, js)
     * @return mixed Escaped value
     */
    public static function escape_output($value, $type = 'html') {
        if (is_array($value)) {
            return array_map(function($item) use ($type) {
                return self::escape_output($item, $type);
            }, $value);
        }

        switch ($type) {
            case 'html':
                return esc_html($value);
            case 'attr':
                return esc_attr($value);
            case 'url':
                return esc_url($value);
            case 'js':
                return esc_js($value);
            default:
                return esc_html($value);
        }
    }

    /**
     * Verify nonce
     *
     * @param string $nonce The nonce to verify
     * @param string $action The action name
     * @return bool True if valid, false otherwise
     */
    public static function verify_nonce($nonce, $action = 'giga_co_nonce') {
        return wp_verify_nonce($nonce, $action) !== false;
    }

    /**
     * Create nonce
     *
     * @param string $action The action name
     * @return string Nonce value
     */
    public static function create_nonce($action = 'giga_co_nonce') {
        return wp_create_nonce($action);
    }

    /**
     * Verify capability
     *
     * @param string $capability The capability to check
     * @return bool True if user has capability, false otherwise
     */
    public static function verify_capability($capability = 'manage_woocommerce') {
        if (empty($capability)) {
            return true;
        }

        return current_user_can($capability);
    }

    /**
     * Authorize an admin POST request with a nonce and capability check.
     *
     * @param string $nonce_key Nonce field key.
     * @param string $action Nonce action.
     * @param string $capability Required capability.
     * @return true|WP_Error
     */
    public static function authorize_admin_post($nonce_key, $action, $capability = 'manage_woocommerce') {
        $nonce = self::get_post_value($nonce_key, 'text', '');

        if (empty($nonce) || !self::verify_nonce($nonce, $action)) {
            return new WP_Error(
                'giga_co_invalid_nonce',
                __('Security check failed.', 'giga-checkout-optimizer')
            );
        }

        if (!self::verify_capability($capability)) {
            return new WP_Error(
                'giga_co_forbidden',
                __('You do not have permission to perform this action.', 'giga-checkout-optimizer')
            );
        }

        return true;
    }

    /**
     * Sanitize settings array
     *
     * @param array $settings The settings to sanitize
     * @return array Sanitized settings
     */
    public static function sanitize_settings($settings) {
        $sanitized = array();

        foreach ($settings as $key => $value) {
            switch ($key) {
                case 'preset':
                    $sanitized[$key] = in_array($value, array('minimal', 'standard', 'maximum'), true) ? $value : 'standard';
                    break;
                case 'fields_enabled':
                case 'trust_badges_enabled':
                case 'email_capture_enabled':
                case 'phone_field_required':
                case 'order_notes_enabled':
                    $sanitized[$key] = rest_sanitize_boolean($value);
                    break;
                case 'email_capture_position':
                    $sanitized[$key] = in_array($value, array('step1', 'step2'), true) ? $value : 'step1';
                    break;
                case 'trust_badges':
                    $sanitized[$key] = array();
                    if (is_array($value)) {
                        foreach ($value as $badge_id => $badge_config) {
                            $sanitized[$key][sanitize_key($badge_id)] = array(
                                'enabled' => !empty($badge_config['enabled']),
                                'text' => sanitize_text_field($badge_config['text'] ?? ''),
                                'position' => in_array($badge_config['position'] ?? '', array('top', 'bottom'), true)
                                    ? $badge_config['position']
                                    : 'bottom',
                            );
                        }
                    }
                    break;
                case 'fields_to_remove':
                case 'fields_to_add':
                case 'field_order':
                    $sanitized[$key] = is_array($value) ? array_map('sanitize_text_field', $value) : array();
                    break;
                default:
                    $sanitized[$key] = sanitize_text_field($value);
                    break;
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize field configuration
     *
     * @param array $field The field configuration to sanitize
     * @return array Sanitized field configuration
     */
    public static function sanitize_field_config($field) {
        $allowed_types = array('text', 'email', 'tel', 'textarea', 'select', 'checkbox', 'radio', 'date');
        $field_type    = sanitize_key($field['type'] ?? 'text');

        if (!in_array($field_type, $allowed_types, true)) {
            $field_type = 'text';
        }

        $sanitized = array(
            'name' => sanitize_key($field['name'] ?? ''),
            'label' => sanitize_text_field($field['label'] ?? ''),
            'type' => $field_type,
            'required' => rest_sanitize_boolean($field['required'] ?? false),
            'placeholder' => sanitize_text_field($field['placeholder'] ?? ''),
            'default' => sanitize_text_field($field['default'] ?? ''),
            'class' => sanitize_html_class($field['class'] ?? ''),
        );

        return $sanitized;
    }

    /**
     * Sanitize trust badge configuration
     *
     * @param array $badge The trust badge configuration to sanitize
     * @return array Sanitized trust badge configuration
     */
    public static function sanitize_trust_badge_config($badge) {
        $sanitized = array(
            'id' => sanitize_text_field($badge['id'] ?? ''),
            'type' => sanitize_text_field($badge['type'] ?? 'icon'),
            'icon' => sanitize_text_field($badge['icon'] ?? ''),
            'text' => sanitize_text_field($badge['text'] ?? ''),
            'position' => sanitize_text_field($badge['position'] ?? 'bottom'),
            'enabled' => rest_sanitize_boolean($badge['enabled'] ?? true),
            'custom_url' => esc_url_raw($badge['custom_url'] ?? ''),
        );

        return $sanitized;
    }

    /**
     * Verify AJAX request
     *
     * @param string $action The action to verify
     * @return bool True if valid, false otherwise
     */
    public static function verify_ajax_request($action, $capability = 'manage_woocommerce', $nonce_key = 'nonce') {
        if (!wp_doing_ajax()) {
            return false;
        }

        $nonce = self::get_post_value($nonce_key, 'text', '');

        if (empty($nonce) || !self::verify_nonce($nonce, $action)) {
            return false;
        }

        if (!self::verify_capability($capability)) {
            return false;
        }

        return true;
    }

    /**
     * Check whether a POST key exists.
     *
     * @param string $key Request key.
     * @return bool
     */
    public static function has_post_value($key) {
        return isset($_POST[$key]);
    }

    /**
     * Check whether a GET key exists.
     *
     * @param string $key Request key.
     * @return bool
     */
    public static function has_get_value($key) {
        return isset($_GET[$key]);
    }

    /**
     * Check whether a cookie key exists.
     *
     * @param string $key Request key.
     * @return bool
     */
    public static function has_cookie_value($key) {
        return isset($_COOKIE[$key]);
    }

    /**
     * Get sanitized POST value
     *
     * @param string $key The key to retrieve
     * @param string $type The type of sanitization
     * @param mixed $default The default value
     * @return mixed Sanitized value
     */
    public static function get_post_value($key, $type = 'text', $default = '') {
        if (!isset($_POST[$key])) {
            return $default;
        }

        return self::sanitize_input(wp_unslash($_POST[$key]), $type);
    }

    /**
     * Get an unslashed POST array.
     *
     * @param string $key The key to retrieve.
     * @param array  $default The default value.
     * @return array
     */
    public static function get_post_array($key, $default = array()) {
        if (!isset($_POST[$key])) {
            return $default;
        }

        $value = wp_unslash($_POST[$key]);

        return is_array($value) ? $value : $default;
    }

    /**
     * Get sanitized GET value
     *
     * @param string $key The key to retrieve
     * @param string $type The type of sanitization
     * @param mixed $default The default value
     * @return mixed Sanitized value
     */
    public static function get_get_value($key, $type = 'text', $default = '') {
        if (!isset($_GET[$key])) {
            return $default;
        }

        return self::sanitize_input(wp_unslash($_GET[$key]), $type);
    }

    /**
     * Get sanitized cookie value.
     *
     * @param string $key The key to retrieve.
     * @param string $type The type of sanitization.
     * @param mixed  $default The default value.
     * @return mixed
     */
    public static function get_cookie_value($key, $type = 'text', $default = '') {
        if (!isset($_COOKIE[$key])) {
            return $default;
        }

        return self::sanitize_input(wp_unslash($_COOKIE[$key]), $type);
    }

    /**
     * Persist a cookie value for the current request lifecycle.
     *
     * @param string $key Cookie key.
     * @param string $value Cookie value.
     */
    public static function set_runtime_cookie_value($key, $value) {
        $_COOKIE[$key] = $value;
    }
}
