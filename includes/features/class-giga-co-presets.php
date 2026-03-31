<?php
/**
 * Giga Checkout Optimizer - Presets Feature Class
 *
 * Handles preset-based setup for quick configuration.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Presets
 */
class Giga_CO_Presets {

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
        add_action('admin_init', array($this, 'handle_preset_application'));
        add_action('wp_ajax_giga_co_apply_preset', array($this, 'ajax_apply_preset'));
    }

    /**
     * Get available presets
     *
     * @return array Available presets
     */
    public static function get_presets() {
        return array(
            'minimal' => array(
                'name' => __('Minimal', 'giga-checkout-optimizer'),
                'description' => __('Essential optimizations only. Keeps checkout single-page, trims non-essential fields, and adds core trust signals.', 'giga-checkout-optimizer'),
                'features' => array(
                    'fields_enabled' => true,
                    'trust_badges_enabled' => true,
                    'email_capture_enabled' => true,
                    'email_capture_position' => 'step1',
                    'multistep_enabled' => false,
                    'phone_field_required' => true,
                    'order_notes_enabled' => false,
                    'fields_to_remove' => array(
                        'billing_company' => true,
                        'billing_address_2' => true,
                        'order_comments' => true,
                        'shipping_company' => true,
                        'shipping_address_2' => true,
                    ),
                    'trust_badges' => array(
                        'payment_security' => array('enabled' => true, 'position' => 'top'),
                        'ssl_indicator' => array('enabled' => true, 'position' => 'below_order_button'),
                        'payment_logos' => array('enabled' => false, 'position' => 'below_payment_form'),
                        'money_back_guarantee' => array('enabled' => false, 'position' => 'below_payment_form'),
                        'customer_count' => array('enabled' => false, 'position' => 'below_order_button', 'count' => 10000),
                    ),
                ),
            ),
            'standard' => array(
                'name' => __('Standard', 'giga-checkout-optimizer'),
                'description' => __('Recommended optimizations for most stores. Adds a guided 3-step checkout flow, stronger reassurance, and cleaner field order.', 'giga-checkout-optimizer'),
                'features' => array(
                    'fields_enabled' => true,
                    'trust_badges_enabled' => true,
                    'email_capture_enabled' => true,
                    'email_capture_position' => 'step1',
                    'multistep_enabled' => true,
                    'phone_field_required' => false,
                    'order_notes_enabled' => false,
                    'fields_to_remove' => array(
                        'billing_company' => true,
                        'billing_address_2' => true,
                        'order_comments' => true,
                        'shipping_company' => true,
                        'shipping_address_2' => true,
                    ),
                    'trust_badges' => array(
                        'payment_security' => array('enabled' => true, 'position' => 'top'),
                        'payment_logos' => array('enabled' => true, 'position' => 'below_payment_form'),
                        'money_back_guarantee' => array('enabled' => true, 'position' => 'below_payment_form'),
                        'ssl_indicator' => array('enabled' => true, 'position' => 'below_order_button'),
                        'customer_count' => array('enabled' => false, 'position' => 'below_order_button', 'count' => 10000),
                    ),
                ),
            ),
            'maximum' => array(
                'name' => __('Maximum', 'giga-checkout-optimizer'),
                'description' => __('The fullest optimization mode. Uses the 3-step flow plus all five trust badge types and the most assertive cleanup choices.', 'giga-checkout-optimizer'),
                'features' => array(
                    'fields_enabled' => true,
                    'trust_badges_enabled' => true,
                    'email_capture_enabled' => true,
                    'email_capture_position' => 'step1',
                    'multistep_enabled' => true,
                    'phone_field_required' => false,
                    'order_notes_enabled' => false,
                    'fields_to_remove' => array(
                        'billing_company' => true,
                        'billing_address_2' => true,
                        'order_comments' => true,
                        'shipping_company' => true,
                        'shipping_address_2' => true,
                    ),
                    'trust_badges' => array(
                        'payment_security' => array('enabled' => true, 'position' => 'top'),
                        'payment_logos' => array('enabled' => true, 'position' => 'below_payment_form'),
                        'money_back_guarantee' => array('enabled' => true, 'position' => 'below_payment_form'),
                        'ssl_indicator' => array('enabled' => true, 'position' => 'below_order_button'),
                        'customer_count' => array('enabled' => true, 'position' => 'below_order_button', 'count' => 10000),
                    ),
                ),
            ),
        );
    }

    /**
     * Get preset by ID
     *
     * @param string $preset_id The preset ID
     * @return array|false Preset configuration or false if not found
     */
    public static function get_preset($preset_id) {
        $preset_id = sanitize_key($preset_id);
        $presets = self::get_presets();
        return isset($presets[$preset_id]) ? $presets[$preset_id] : false;
    }

    /**
     * Apply preset
     *
     * @param string $preset_id The preset ID to apply
     * @return bool True if successful, false otherwise
     */
    public static function apply_preset($preset_id) {
        $preset_id = sanitize_key($preset_id);
        $preset = self::get_preset($preset_id);
        
        if (!$preset) {
            return false;
        }

        $features = self::normalize_preset_features($preset['features']);

        // Update options based on preset features
        foreach ($features as $key => $value) {
            update_option('giga_co_' . $key, $value);
        }

        // Update current preset
        update_option('giga_co_preset', $preset_id);

        // Clear cache
        self::clear_preset_cache();

        // Trigger action for other features to respond
        do_action('giga_co_preset_applied', $preset_id, $features);

        return true;
    }

    /**
     * Handle preset application from admin
     */
    public function handle_preset_application() {
        if (!Giga_CO_Security::has_post_value('giga_co_apply_preset') || !Giga_CO_Security::has_post_value('giga_co_preset')) {
            return;
        }

        $authorization = Giga_CO_Security::authorize_admin_post('giga_co_nonce', 'giga_co_apply_preset');

        if (is_wp_error($authorization)) {
            wp_die(esc_html($authorization->get_error_message()));
        }

        $preset_id = Giga_CO_Security::get_post_value('giga_co_preset', 'key', '');
        $result = self::apply_preset($preset_id);

        if ($result) {
            // Add admin notice
            add_action('admin_notices', function() use ($preset_id) {
                $preset = self::get_preset($preset_id);
                $message = sprintf(
                    __('Preset "%s" applied successfully!', 'giga-checkout-optimizer'),
                    $preset['name']
                );
                echo '<div class="notice notice-success is-dismissible giga-co-notice"><p>' . esc_html($message) . '</p></div>';
            });
        } else {
            // Add error notice
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error is-dismissible giga-co-notice"><p>' . esc_html__('Failed to apply preset. Please try again.', 'giga-checkout-optimizer') . '</p></div>';
            });
        }

        // Redirect to settings page
        wp_safe_redirect(Giga_CO_Admin::get_page_url('presets'));
        exit;
    }

    /**
     * Handle AJAX preset application
     */
    public function ajax_apply_preset() {
        if (!Giga_CO_Security::verify_ajax_request('giga_co_apply_preset', 'manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'giga-checkout-optimizer')), 403);
        }

        $preset_id = Giga_CO_Security::get_post_value('preset_id', 'key', '');

        $result = self::apply_preset($preset_id);

        if ($result) {
            $preset = self::get_preset($preset_id);
            wp_send_json_success(array(
                'message' => sprintf(
                    __('Preset "%s" applied successfully!', 'giga-checkout-optimizer'),
                    $preset['name']
                ),
                'preset_id' => $preset_id,
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to apply preset.', 'giga-checkout-optimizer')));
        }
    }

    /**
     * Get current preset
     *
     * @return string Current preset ID
     */
    public static function get_current_preset() {
        return sanitize_key(get_option('giga_co_preset', 'standard'));
    }

    /**
     * Clear preset cache
     */
    public static function clear_preset_cache() {
        delete_transient('giga_co_presets_cache');
    }

    /**
     * Get preset preview
     *
     * @param string $preset_id The preset ID
     * @return array Preview data
     */
    public static function get_preset_preview($preset_id) {
        $preset = self::get_preset($preset_id);
        
        if (!$preset) {
            return array();
        }

        $features = $preset['features'];
        $preview = array();

        // Build preview data
        $preview['fields_removed'] = isset($features['fields_to_remove']) ? array_filter($features['fields_to_remove']) : array();
        $preview['trust_badges'] = array();

        if (!empty($features['trust_badges']) && is_array($features['trust_badges'])) {
            foreach ($features['trust_badges'] as $badge_id => $badge) {
                if (!empty($badge['enabled'])) {
                    $preview['trust_badges'][$badge_id] = $badge;
                }
            }
        }
        $preview['email_capture_enabled'] = isset($features['email_capture_enabled']) ? $features['email_capture_enabled'] : false;
        $preview['email_capture_position'] = isset($features['email_capture_position']) ? $features['email_capture_position'] : 'step1';
        $preview['phone_field_required'] = isset($features['phone_field_required']) ? $features['phone_field_required'] : true;
        $preview['order_notes_enabled'] = isset($features['order_notes_enabled']) ? $features['order_notes_enabled'] : true;
        $preview['multistep_enabled'] = isset($features['multistep_enabled']) ? $features['multistep_enabled'] : false;

        return $preview;
    }

    /**
     * Normalize preset features before persisting them.
     *
     * @param array $features Raw feature configuration.
     * @return array
     */
    private static function normalize_preset_features($features) {
        if (!is_array($features)) {
            return array();
        }

        $normalized = array();

        foreach ($features as $key => $value) {
            switch ($key) {
                case 'fields_enabled':
                case 'trust_badges_enabled':
                case 'email_capture_enabled':
                case 'email_capture_consent_enabled':
                case 'multistep_enabled':
                case 'phone_field_required':
                case 'order_notes_enabled':
                    $normalized[$key] = (bool) rest_sanitize_boolean($value);
                    break;
                case 'email_capture_position':
                    $normalized[$key] = in_array($value, array('step1', 'step2'), true) ? $value : 'step1';
                    break;
                case 'fields_to_remove':
                    $normalized[$key] = Giga_CO_Fields::get_normalized_fields_to_remove(is_array($value) ? $value : array());
                    break;
                case 'field_config':
                    $normalized[$key] = Giga_CO_Fields::get_normalized_field_config(is_array($value) ? $value : array());
                    break;
                case 'field_order':
                    $normalized[$key] = Giga_CO_Fields::get_normalized_field_order(is_array($value) ? $value : array());
                    break;
                case 'trust_badges':
                    $normalized[$key] = Giga_CO_Trust_Badges::get_normalized_badge_settings(is_array($value) ? $value : array());
                    break;
                case 'trust_badge_style':
                    $normalized[$key] = Giga_CO_Trust_Badges::get_style_settings(is_array($value) ? $value : array());
                    break;
                default:
                    $normalized[$key] = $value;
                    break;
            }
        }

        return $normalized;
    }
}
