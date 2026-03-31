<?php
/**
 * Giga Checkout Optimizer - Config Helper
 *
 * Centralizes plugin defaults and request-scoped preview overrides.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Giga_CO_Config {

    /**
     * Cached preview settings.
     *
     * @var array|null
     */
    private static $preview_settings = null;

    /**
     * Get plugin defaults.
     *
     * @return array
     */
    public static function get_default_options() {
        return array(
            'giga_co_version'                      => defined('GIGA_CO_VERSION') ? GIGA_CO_VERSION : '1.0.0',
            'giga_co_preset'                       => 'standard',
            'giga_co_fields_enabled'               => true,
            'giga_co_trust_badges_enabled'         => true,
            'giga_co_email_capture_enabled'        => true,
            'giga_co_email_capture_position'       => 'step1',
            'giga_co_email_capture_consent_enabled'=> false,
            'giga_co_phone_field_required'         => false,
            'giga_co_order_notes_enabled'          => false,
            'giga_co_multistep_enabled'            => true,
            'giga_co_trust_badges'                 => array(
                'payment_security' => array(
                    'enabled'         => true,
                    'text'            => __('Secure 256-bit SSL encrypted checkout', 'giga-checkout-optimizer'),
                    'position'        => 'top',
                    'custom_selector' => '',
                    'count'           => 10000,
                ),
                'payment_logos' => array(
                    'enabled'         => true,
                    'text'            => __('Accepted payment methods', 'giga-checkout-optimizer'),
                    'position'        => 'below_payment_form',
                    'custom_selector' => '',
                    'count'           => 0,
                ),
                'money_back_guarantee' => array(
                    'enabled'         => true,
                    'text'            => __('30-day money-back guarantee', 'giga-checkout-optimizer'),
                    'position'        => 'below_payment_form',
                    'custom_selector' => '',
                    'count'           => 0,
                ),
                'customer_count' => array(
                    'enabled'         => false,
                    'text'            => __('Join 10,000+ happy customers', 'giga-checkout-optimizer'),
                    'position'        => 'below_order_button',
                    'custom_selector' => '',
                    'count'           => 10000,
                ),
                'ssl_indicator' => array(
                    'enabled'         => true,
                    'text'            => __('Your data is protected', 'giga-checkout-optimizer'),
                    'position'        => 'below_order_button',
                    'custom_selector' => '',
                    'count'           => 0,
                ),
            ),
            'giga_co_trust_badge_style'            => array(
                'color_mode' => 'theme',
                'accent'     => '#1d7a63',
                'ink'        => '#17364a',
                'soft'       => '#62737f',
                'icon_style' => 'outline',
            ),
            'giga_co_multistep_style'             => array(
                'accent'           => '#1d7a63',
                'active_surface'   => '#eef6f3',
                'inactive_surface' => '#f7f6f3',
                'radius'           => 'soft',
                'index_shape'      => 'circle',
            ),
            'giga_co_fields_to_remove'             => array(
                'billing_company'   => true,
                'billing_address_2' => true,
                'billing_phone'     => false,
                'shipping_company'  => true,
                'shipping_address_2'=> true,
                'order_comments'    => true,
            ),
            'giga_co_field_config'                 => array(),
            'giga_co_fields_to_add'                => array(),
            'giga_co_field_order'                  => array(),
            'giga_co_license_key'                  => '',
        );
    }

    /**
     * Get the default value for a specific option.
     *
     * @param string $key Option key.
     * @param mixed  $fallback Fallback value if the key is unknown.
     * @return mixed
     */
    public static function get_default_option($key, $fallback = null) {
        $defaults = self::get_default_options();

        return array_key_exists($key, $defaults) ? $defaults[$key] : $fallback;
    }

    /**
     * Get an option, honoring preview overrides for the current request.
     *
     * @param string $key Option key.
     * @param mixed  $fallback Optional fallback.
     * @return mixed
     */
    public static function get_option($key, $fallback = null) {
        $preview_settings = self::get_preview_settings();

        if (array_key_exists($key, $preview_settings)) {
            return $preview_settings[$key];
        }

        $default = func_num_args() > 1 ? $fallback : self::get_default_option($key, $fallback);

        return get_option($key, $default);
    }

    /**
     * Check if the current request is previewing a preset.
     *
     * @return bool
     */
    public static function has_preview() {
        return !empty(self::get_preview_settings());
    }

    /**
     * Get the preset being previewed, if any.
     *
     * @return string
     */
    public static function get_preview_preset_id() {
        if (!is_admin() && !function_exists('is_checkout')) {
            return '';
        }

        $preset_id = Giga_CO_Security::get_get_value('giga_co_preview_preset', 'key', '');
        $nonce     = Giga_CO_Security::get_get_value('giga_co_preview_nonce', 'text', '');

        if (!$preset_id || !$nonce) {
            return '';
        }

        if (!Giga_CO_Security::verify_capability('manage_woocommerce')) {
            return '';
        }

        if (!$preset_id || !Giga_CO_Security::verify_nonce($nonce, 'giga_co_preview_' . $preset_id)) {
            return '';
        }

        return class_exists('Giga_CO_Presets') && Giga_CO_Presets::get_preset($preset_id) ? $preset_id : '';
    }

    /**
     * Build preview settings from the requested preset.
     *
     * @return array
     */
    public static function get_preview_settings() {
        if (null !== self::$preview_settings) {
            return self::$preview_settings;
        }

        self::$preview_settings = array();

        $preset_id = self::get_preview_preset_id();

        if (!$preset_id || !class_exists('Giga_CO_Presets')) {
            return self::$preview_settings;
        }

        $preset = Giga_CO_Presets::get_preset($preset_id);

        if (!$preset || empty($preset['features']) || !is_array($preset['features'])) {
            return self::$preview_settings;
        }

        foreach ($preset['features'] as $key => $value) {
            self::$preview_settings['giga_co_' . $key] = $value;
        }

        self::$preview_settings['giga_co_preset'] = $preset_id;

        return self::$preview_settings;
    }

    /**
     * Get checkout URL.
     *
     * @param array $args Optional query args.
     * @return string
     */
    public static function get_checkout_url($args = array()) {
        $url = function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/');

        if (!empty($args)) {
            $url = add_query_arg($args, $url);
        }

        return $url;
    }

    /**
     * Get a secure preview URL for a preset.
     *
     * @param string $preset_id Preset identifier.
     * @return string
     */
    public static function get_preset_preview_url($preset_id) {
        return self::get_checkout_url(
            array(
                'giga_co_preview_preset' => sanitize_key($preset_id),
                'giga_co_preview_nonce'  => wp_create_nonce('giga_co_preview_' . sanitize_key($preset_id)),
            )
        );
    }

    /**
     * Get normalized multi-step progress style settings.
     *
     * @param array|null $saved_settings Optional raw style settings.
     * @return array
     */
    public static function get_multistep_style_settings($saved_settings = null) {
        $defaults = self::get_default_option('giga_co_multistep_style', array());

        if (null === $saved_settings) {
            $saved_settings = self::get_option('giga_co_multistep_style', array());
        }

        if (!is_array($saved_settings)) {
            $saved_settings = array();
        }

        return array(
            'accent'           => sanitize_hex_color($saved_settings['accent'] ?? $defaults['accent']) ?: $defaults['accent'],
            'active_surface'   => sanitize_hex_color($saved_settings['active_surface'] ?? $defaults['active_surface']) ?: $defaults['active_surface'],
            'inactive_surface' => sanitize_hex_color($saved_settings['inactive_surface'] ?? $defaults['inactive_surface']) ?: $defaults['inactive_surface'],
            'radius'           => in_array($saved_settings['radius'] ?? '', array('soft', 'rounded', 'pill'), true) ? $saved_settings['radius'] : $defaults['radius'],
            'index_shape'      => in_array($saved_settings['index_shape'] ?? '', array('circle', 'square', 'pill'), true) ? $saved_settings['index_shape'] : $defaults['index_shape'],
        );
    }

    /**
     * Reset plugin options to their defaults.
     */
    public static function reset_to_defaults() {
        foreach (self::get_default_options() as $key => $value) {
            update_option($key, $value);
        }
    }
}
