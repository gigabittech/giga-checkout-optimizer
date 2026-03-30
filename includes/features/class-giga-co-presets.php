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
                'description' => __('Essential optimizations only. Removes unnecessary fields, highlights the email field, and adds core trust badges.', 'giga-checkout-optimizer'),
                'features' => array(
                    'fields_enabled' => true,
                    'trust_badges_enabled' => true,
                    'email_capture_enabled' => true,
                    'email_capture_position' => 'step1',
                    'phone_field_required' => true,
                    'order_notes_enabled' => false,
                    'fields_to_remove' => array(
                        'billing_company' => true,
                        'billing_address_2' => true,
                        'shipping_company' => true,
                        'shipping_address_2' => true,
                    ),
                    'trust_badges' => array(
                        'secure_checkout' => array('enabled' => true),
                        'ssl_secured' => array('enabled' => true),
                    ),
                ),
            ),
            'standard' => array(
                'name' => __('Standard', 'giga-checkout-optimizer'),
                'description' => __('Recommended optimizations for most stores. Balances simplicity with stronger trust signals and cleaner checkout fields.', 'giga-checkout-optimizer'),
                'features' => array(
                    'fields_enabled' => true,
                    'trust_badges_enabled' => true,
                    'email_capture_enabled' => true,
                    'email_capture_position' => 'step1',
                    'phone_field_required' => false,
                    'order_notes_enabled' => false,
                    'fields_to_remove' => array(
                        'billing_company' => true,
                        'billing_address_2' => true,
                        'shipping_company' => true,
                        'shipping_address_2' => true,
                    ),
                    'trust_badges' => array(
                        'secure_checkout' => array('enabled' => true),
                        'money_back_guarantee' => array('enabled' => true),
                        'free_shipping' => array('enabled' => true),
                        'ssl_secured' => array('enabled' => true),
                    ),
                ),
            ),
            'maximum' => array(
                'name' => __('Maximum', 'giga-checkout-optimizer'),
                'description' => __('All current optimizations enabled. Uses every available trust badge and the most aggressive field cleanup preset.', 'giga-checkout-optimizer'),
                'features' => array(
                    'fields_enabled' => true,
                    'trust_badges_enabled' => true,
                    'email_capture_enabled' => true,
                    'email_capture_position' => 'step1',
                    'phone_field_required' => false,
                    'order_notes_enabled' => false,
                    'fields_to_remove' => array(
                        'billing_company' => true,
                        'billing_address_2' => true,
                        'shipping_company' => true,
                        'shipping_address_2' => true,
                    ),
                    'trust_badges' => array(
                        'secure_checkout' => array('enabled' => true),
                        'money_back_guarantee' => array('enabled' => true),
                        'free_shipping' => array('enabled' => true),
                        'ssl_secured' => array('enabled' => true),
                        'customer_support' => array('enabled' => true),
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
        $preset = self::get_preset($preset_id);
        
        if (!$preset) {
            return false;
        }

        $features = $preset['features'];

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
        if (!isset($_POST['giga_co_apply_preset']) || !isset($_POST['giga_co_preset'])) {
            return;
        }

        // Verify nonce
        if (!isset($_POST['giga_co_nonce']) || !Giga_CO_Security::verify_nonce(wp_unslash($_POST['giga_co_nonce']), 'giga_co_apply_preset')) {
            wp_die(__('Security check failed.', 'giga-checkout-optimizer'));
        }

        // Verify capability
        if (!Giga_CO_Security::verify_capability()) {
            wp_die(__('You do not have permission to perform this action.', 'giga-checkout-optimizer'));
        }

        // Apply preset
        $preset_id = sanitize_text_field(wp_unslash($_POST['giga_co_preset']));
        $result = self::apply_preset($preset_id);

        if ($result) {
            // Add admin notice
            add_action('admin_notices', function() use ($preset_id) {
                $preset = self::get_preset($preset_id);
                $message = sprintf(
                    __('Preset "%s" applied successfully!', 'giga-checkout-optimizer'),
                    $preset['name']
                );
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($message) . '</p></div>';
            });
        } else {
            // Add error notice
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Failed to apply preset. Please try again.', 'giga-checkout-optimizer') . '</p></div>';
            });
        }

        // Redirect to settings page
        wp_safe_redirect(admin_url('admin.php?page=giga-checkout-optimizer-settings'));
        exit;
    }

    /**
     * Handle AJAX preset application
     */
    public function ajax_apply_preset() {
        // Verify AJAX request
        if (!Giga_CO_Security::verify_ajax_request('giga_co_apply_preset')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'giga-checkout-optimizer')));
        }

        // Get preset ID
        $preset_id = isset($_POST['preset_id']) ? sanitize_text_field(wp_unslash($_POST['preset_id'])) : '';

        // Apply preset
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
        return get_option('giga_co_preset', 'standard');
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
        $preview['trust_badges'] = isset($features['trust_badges']) ? array_filter($features['trust_badges']) : array();
        $preview['email_capture_enabled'] = isset($features['email_capture_enabled']) ? $features['email_capture_enabled'] : false;
        $preview['email_capture_position'] = isset($features['email_capture_position']) ? $features['email_capture_position'] : 'step1';
        $preview['phone_field_required'] = isset($features['phone_field_required']) ? $features['phone_field_required'] : true;
        $preview['order_notes_enabled'] = isset($features['order_notes_enabled']) ? $features['order_notes_enabled'] : true;

        return $preview;
    }
}
