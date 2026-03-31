<?php
/**
 * Giga Checkout Optimizer - Fields Feature Class
 *
 * Handles checkout field visibility, copy, required states, ordering,
 * and custom field persistence.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Giga_CO_Fields {

    /**
     * Single instance of the class.
     *
     * @var Giga_CO_Fields|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Giga_CO_Fields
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
        $this->maybe_migrate_legacy_settings();

        add_filter('woocommerce_checkout_fields', array($this, 'modify_checkout_fields'), 20, 1);
        add_filter('woocommerce_default_address_fields', array($this, 'modify_address_fields'), 20, 2);
        add_filter('woocommerce_billing_fields', array($this, 'modify_billing_fields'), 20, 1);
        add_filter('woocommerce_shipping_fields', array($this, 'modify_shipping_fields'), 20, 1);
        add_filter('woocommerce_enable_order_notes_field', array($this, 'filter_order_notes_field_enabled'), 10, 1);
        add_filter('option_woocommerce_checkout_company_field', array($this, 'filter_checkout_company_field_option'), 10, 1);
        add_filter('default_option_woocommerce_checkout_company_field', array($this, 'filter_checkout_company_field_option'), 10, 1);
        add_filter('option_woocommerce_checkout_address_2_field', array($this, 'filter_checkout_address_2_field_option'), 10, 1);
        add_filter('default_option_woocommerce_checkout_address_2_field', array($this, 'filter_checkout_address_2_field_option'), 10, 1);
        add_filter('option_woocommerce_checkout_phone_field', array($this, 'filter_checkout_phone_field_option'), 10, 1);
        add_filter('default_option_woocommerce_checkout_phone_field', array($this, 'filter_checkout_phone_field_option'), 10, 1);
        add_filter('woocommerce_order_button_html', array($this, 'add_custom_fields_to_order'), 10, 1);
        add_action('woocommerce_checkout_update_order_meta', array(__CLASS__, 'save_custom_field_data'), 10, 1);
    }

    /**
     * Modify the full checkout field tree.
     *
     * @param array $fields Checkout field groups.
     * @return array
     */
    public function modify_checkout_fields($fields) {
        $field_config = self::get_normalized_field_config();
        $field_order  = self::get_normalized_field_order();

        foreach (array('billing', 'shipping', 'order') as $section) {
            if (!isset($fields[$section]) || !is_array($fields[$section])) {
                continue;
            }

            $fields[$section] = $this->apply_section_config($fields[$section], $section, $field_config, $field_order);
        }

        $fields_to_add = Giga_CO_Config::get_option('giga_co_fields_to_add', array());
        $fields        = $this->add_checkout_custom_fields($fields, $fields_to_add);

        return $fields;
    }

    /**
     * Modify default address fields.
     *
     * @param array  $fields Address fields.
     * @param string $country Country code.
     * @return array
     */
    public function modify_address_fields($fields, $country = '') {
        $field_config = self::get_normalized_field_config();

        if (!empty($field_config['billing_company']['visible']) || !empty($field_config['shipping_company']['visible'])) {
            // Keep company field available if either billing or shipping still uses it.
        } elseif (isset($fields['company'])) {
            unset($fields['company']);
        }

        if (!empty($field_config['billing_address_2']['visible']) || !empty($field_config['shipping_address_2']['visible'])) {
            if (isset($fields['address_2']['required'])) {
                $fields['address_2']['required'] = false;
            }
        } elseif (isset($fields['address_2'])) {
            unset($fields['address_2']);
        }

        return $fields;
    }

    /**
     * Modify billing fields.
     *
     * @param array $fields Billing fields.
     * @return array
     */
    public function modify_billing_fields($fields) {
        return $this->apply_section_config(
            $fields,
            'billing',
            self::get_normalized_field_config(),
            self::get_normalized_field_order()
        );
    }

    /**
     * Modify shipping fields.
     *
     * @param array $fields Shipping fields.
     * @return array
     */
    public function modify_shipping_fields($fields) {
        return $this->apply_section_config(
            $fields,
            'shipping',
            self::get_normalized_field_config(),
            self::get_normalized_field_order()
        );
    }

    /**
     * Apply configured field changes to a section.
     *
     * @param array $fields Section fields.
     * @param string $section Section slug.
     * @param array $field_config Normalized config.
     * @param array $field_order Normalized order.
     * @return array
     */
    private function apply_section_config($fields, $section, $field_config, $field_order) {
        $fields_module_enabled = Giga_CO_Config::get_option('giga_co_fields_enabled', true);

        foreach ($fields as $field_key => $field_args) {
            if (!isset($field_config[$field_key])) {
                continue;
            }

            $field_settings = $field_config[$field_key];
            $catalog_entry  = self::get_field_catalog_entry($field_key);

            if (!$catalog_entry || $catalog_entry['section'] !== $section) {
                continue;
            }

            if (!$fields_module_enabled && !in_array($field_key, array('billing_phone', 'order_comments'), true)) {
                continue;
            }

            if (empty($field_settings['visible'])) {
                unset($fields[$field_key]);
                continue;
            }

            $fields[$field_key] = $this->apply_single_field_config($field_args, $field_settings, $field_key);
        }

        if ($fields_module_enabled) {
            return $this->reorder_fields($fields, $field_order);
        }

        return $fields;
    }

    /**
     * Apply a single field config.
     *
     * @param array  $field_args Existing field args.
     * @param array  $field_settings Config values.
     * @param string $field_key Field key.
     * @return array
     */
    private function apply_single_field_config($field_args, $field_settings, $field_key) {
        if (!empty($field_settings['label'])) {
            $field_args['label'] = $field_settings['label'];
        }

        if (array_key_exists('placeholder', $field_settings)) {
            $field_args['placeholder'] = $field_settings['placeholder'];
        }

        if (array_key_exists('required', $field_settings)) {
            $field_args['required'] = !empty($field_settings['required']);
        }

        if ('billing_phone' === $field_key && empty($field_settings['required']) && !empty($field_args['label'])) {
            $clean_label          = preg_replace('/\s*\(optional\)$/i', '', $field_args['label']);
            $field_args['label']  = trim($clean_label) . ' (' . __('optional', 'giga-checkout-optimizer') . ')';
        }

        return $field_args;
    }

    /**
     * Keep order notes visibility in sync with plugin settings.
     *
     * @param bool $enabled Current value.
     * @return bool
     */
    public function filter_order_notes_field_enabled($enabled) {
        $config = self::get_normalized_field_config();

        if (isset($config['order_comments']) && empty($config['order_comments']['visible'])) {
            return false;
        }

        return $enabled;
    }

    /**
     * Filter the WooCommerce company field option for block checkout compatibility.
     *
     * @param string $value Current field mode.
     * @return string
     */
    public function filter_checkout_company_field_option($value) {
        $config = self::get_normalized_field_config();

        if ((isset($config['billing_company']) && empty($config['billing_company']['visible']))
            && (isset($config['shipping_company']) && empty($config['shipping_company']['visible']))) {
            return 'hidden';
        }

        return $value;
    }

    /**
     * Filter the WooCommerce address 2 field option for block checkout compatibility.
     *
     * @param string $value Current field mode.
     * @return string
     */
    public function filter_checkout_address_2_field_option($value) {
        $config = self::get_normalized_field_config();

        if ((isset($config['billing_address_2']) && empty($config['billing_address_2']['visible']))
            && (isset($config['shipping_address_2']) && empty($config['shipping_address_2']['visible']))) {
            return 'hidden';
        }

        return $value;
    }

    /**
     * Filter the WooCommerce phone field option for block checkout compatibility.
     *
     * @param string $value Current field mode.
     * @return string
     */
    public function filter_checkout_phone_field_option($value) {
        $config = self::get_normalized_field_config();

        if (isset($config['billing_phone']) && empty($config['billing_phone']['visible'])) {
            return 'hidden';
        }

        return !empty($config['billing_phone']['required']) ? 'required' : 'optional';
    }

    /**
     * Add custom fields to a field set.
     *
     * @param array  $fields Existing fields.
     * @param array  $fields_to_add Custom fields.
     * @param string $type Field group.
     * @return array
     */
    private function add_custom_fields($fields, $fields_to_add, $type = '') {
        foreach ($fields_to_add as $field) {
            if (!empty($type) && isset($field['type']) && $field['type'] !== $type) {
                continue;
            }

            $field_config = Giga_CO_Security::sanitize_field_config($field);

            if (empty($field_config['name'])) {
                continue;
            }

            $fields[$field_config['name']] = array(
                'type'        => $field_config['type'],
                'label'       => $field_config['label'],
                'placeholder' => $field_config['placeholder'],
                'class'       => array_filter(array($field_config['class'])),
                'required'    => $field_config['required'],
                'default'     => $field_config['default'],
                'custom'      => true,
                'priority'    => 999,
            );
        }

        return $fields;
    }

    /**
     * Add custom fields into the full checkout field tree.
     *
     * @param array $fields Checkout field tree.
     * @param array $fields_to_add Custom field definitions.
     * @return array
     */
    private function add_checkout_custom_fields($fields, $fields_to_add) {
        if (empty($fields_to_add)) {
            return $fields;
        }

        if (isset($fields['billing'])) {
            $fields['billing'] = $this->add_custom_fields($fields['billing'], $fields_to_add, 'billing');
        }

        if (isset($fields['shipping'])) {
            $fields['shipping'] = $this->add_custom_fields($fields['shipping'], $fields_to_add, 'shipping');
        }

        return $fields;
    }

    /**
     * Reorder fields according to the saved order map.
     *
     * @param array $fields Fields.
     * @param array $field_order Desired order.
     * @return array
     */
    private function reorder_fields($fields, $field_order) {
        if (empty($field_order)) {
            return $fields;
        }

        $reordered = array();
        $ordered   = array();

        foreach ($field_order as $field_key) {
            if (isset($fields[$field_key])) {
                $reordered[$field_key] = $fields[$field_key];
                $ordered[]             = $field_key;
            }
        }

        foreach ($fields as $field_key => $field) {
            if (!in_array($field_key, $ordered, true)) {
                $reordered[$field_key] = $field;
            }
        }

        return $reordered;
    }

    /**
     * Add hidden custom field values before the order button.
     *
     * @param string $order_button_html Order button HTML.
     * @return string
     */
    public function add_custom_fields_to_order($order_button_html) {
        $fields_to_add = Giga_CO_Config::get_option('giga_co_fields_to_add', array());

        if (empty($fields_to_add)) {
            return $order_button_html;
        }

        $custom_fields_html = '';

        foreach ($fields_to_add as $field) {
            $field_config = Giga_CO_Security::sanitize_field_config($field);
            $field_name   = $field_config['name'];

            if (empty($field_name) || !Giga_CO_Security::has_post_value($field_name)) {
                continue;
            }

            $value = Giga_CO_Security::get_post_value($field_name, self::get_custom_field_value_type($field_config), '');
            $custom_fields_html .= sprintf(
                '<input type="hidden" name="%s" value="%s" />',
                esc_attr($field_name),
                esc_attr($value)
            );
        }

        return $custom_fields_html . $order_button_html;
    }

    /**
     * Save custom field data.
     *
     * @param int $order_id Order ID.
     */
    public static function save_custom_field_data($order_id) {
        $fields_to_add = Giga_CO_Config::get_option('giga_co_fields_to_add', array());

        foreach ($fields_to_add as $field) {
            $field_config = Giga_CO_Security::sanitize_field_config($field);
            $field_name   = $field_config['name'];

            if (empty($field_name) || !Giga_CO_Security::has_post_value($field_name)) {
                continue;
            }

            $value = Giga_CO_Security::get_post_value($field_name, self::get_custom_field_value_type($field_config), '');
            update_post_meta($order_id, '_' . $field_name, $value);
        }
    }

    /**
     * Get field configuration for a custom field.
     *
     * @param string $field_key Field key.
     * @return array|false
     */
    public static function get_field_config($field_key) {
        $field_key      = sanitize_key($field_key);
        $fields_to_add = Giga_CO_Config::get_option('giga_co_fields_to_add', array());

        foreach ($fields_to_add as $field) {
            $field_config = Giga_CO_Security::sanitize_field_config($field);

            if (!empty($field_config['name']) && $field_config['name'] === $field_key) {
                return $field_config;
            }
        }

        return false;
    }

    /**
     * Resolve the expected sanitizer for a custom field submission value.
     *
     * @param array $field_config Normalized custom field config.
     * @return string
     */
    private static function get_custom_field_value_type($field_config) {
        if (empty($field_config['type'])) {
            return 'text';
        }

        if ('email' === $field_config['type']) {
            return 'email';
        }

        if ('textarea' === $field_config['type']) {
            return 'textarea';
        }

        return 'text';
    }

    /**
     * Get available field types.
     *
     * @return array
     */
    public static function get_field_types() {
        return array(
            'text'     => __('Text', 'giga-checkout-optimizer'),
            'email'    => __('Email', 'giga-checkout-optimizer'),
            'tel'      => __('Phone', 'giga-checkout-optimizer'),
            'textarea' => __('Textarea', 'giga-checkout-optimizer'),
            'select'   => __('Select', 'giga-checkout-optimizer'),
            'checkbox' => __('Checkbox', 'giga-checkout-optimizer'),
            'radio'    => __('Radio', 'giga-checkout-optimizer'),
            'date'     => __('Date', 'giga-checkout-optimizer'),
        );
    }

    /**
     * Get the supported standard field catalog.
     *
     * @return array
     */
    public static function get_field_catalog() {
        return array(
            'billing_email' => array(
                'section'             => 'billing',
                'label'               => __('Email address', 'giga-checkout-optimizer'),
                'placeholder'         => __('Enter your email address', 'giga-checkout-optimizer'),
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'billing_first_name' => array(
                'section'             => 'billing',
                'label'               => __('First name', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'billing_last_name' => array(
                'section'             => 'billing',
                'label'               => __('Last name', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'billing_company' => array(
                'section'             => 'billing',
                'label'               => __('Company name', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => false,
                'visible'             => true,
                'supports_visibility' => true,
                'supports_required'   => true,
            ),
            'billing_country' => array(
                'section'             => 'billing',
                'label'               => __('Country / Region', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'billing_address_1' => array(
                'section'             => 'billing',
                'label'               => __('Street address', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'billing_address_2' => array(
                'section'             => 'billing',
                'label'               => __('Apartment, suite, unit, etc.', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => false,
                'visible'             => true,
                'supports_visibility' => true,
                'supports_required'   => false,
            ),
            'billing_city' => array(
                'section'             => 'billing',
                'label'               => __('Town / City', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'billing_state' => array(
                'section'             => 'billing',
                'label'               => __('State / County', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'billing_postcode' => array(
                'section'             => 'billing',
                'label'               => __('Postcode / ZIP', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'billing_phone' => array(
                'section'             => 'billing',
                'label'               => __('Phone', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => true,
                'supports_required'   => true,
            ),
            'shipping_first_name' => array(
                'section'             => 'shipping',
                'label'               => __('First name', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'shipping_last_name' => array(
                'section'             => 'shipping',
                'label'               => __('Last name', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'shipping_company' => array(
                'section'             => 'shipping',
                'label'               => __('Company name', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => false,
                'visible'             => true,
                'supports_visibility' => true,
                'supports_required'   => true,
            ),
            'shipping_country' => array(
                'section'             => 'shipping',
                'label'               => __('Country / Region', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'shipping_address_1' => array(
                'section'             => 'shipping',
                'label'               => __('Street address', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'shipping_address_2' => array(
                'section'             => 'shipping',
                'label'               => __('Apartment, suite, unit, etc.', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => false,
                'visible'             => true,
                'supports_visibility' => true,
                'supports_required'   => false,
            ),
            'shipping_city' => array(
                'section'             => 'shipping',
                'label'               => __('Town / City', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'shipping_state' => array(
                'section'             => 'shipping',
                'label'               => __('State / County', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'shipping_postcode' => array(
                'section'             => 'shipping',
                'label'               => __('Postcode / ZIP', 'giga-checkout-optimizer'),
                'placeholder'         => '',
                'required'            => true,
                'visible'             => true,
                'supports_visibility' => false,
                'supports_required'   => true,
            ),
            'order_comments' => array(
                'section'             => 'order',
                'label'               => __('Order notes', 'giga-checkout-optimizer'),
                'placeholder'         => __('Notes about your order, e.g. special notes for delivery.', 'giga-checkout-optimizer'),
                'required'            => false,
                'visible'             => true,
                'supports_visibility' => true,
                'supports_required'   => false,
            ),
        );
    }

    /**
     * Get a single catalog entry.
     *
     * @param string $field_key Field key.
     * @return array|null
     */
    public static function get_field_catalog_entry($field_key) {
        $catalog = self::get_field_catalog();

        return isset($catalog[$field_key]) ? $catalog[$field_key] : null;
    }

    /**
     * Get configurable fields for a section.
     *
     * @param string $section Section slug.
     * @return array
     */
    public static function get_configurable_fields_by_section($section) {
        return array_filter(
            self::get_field_catalog(),
            function($field) use ($section) {
                return isset($field['section']) && $field['section'] === $section;
            }
        );
    }

    /**
     * Get safe removable billing fields.
     *
     * @return array
     */
    public static function get_available_billing_fields() {
        return array(
            'billing_company'   => __('Company Name', 'giga-checkout-optimizer'),
            'billing_address_2' => __('Address Line 2', 'giga-checkout-optimizer'),
            'billing_phone'     => __('Phone', 'giga-checkout-optimizer'),
        );
    }

    /**
     * Get safe removable shipping fields.
     *
     * @return array
     */
    public static function get_available_shipping_fields() {
        return array(
            'shipping_company'   => __('Company Name', 'giga-checkout-optimizer'),
            'shipping_address_2' => __('Address Line 2', 'giga-checkout-optimizer'),
        );
    }

    /**
     * Get safe removable order fields.
     *
     * @return array
     */
    public static function get_available_order_fields() {
        return array(
            'order_comments' => __('Order Notes', 'giga-checkout-optimizer'),
        );
    }

    /**
     * Get normalized field-removal settings.
     *
     * @param array|null $settings Optional raw settings.
     * @return array
     */
    public static function get_normalized_fields_to_remove($settings = null) {
        if (null === $settings) {
            $settings = Giga_CO_Config::get_option('giga_co_fields_to_remove', array());
        }

        if (!is_array($settings)) {
            $settings = array();
        }

        $supported_fields = array_merge(
            array_keys(self::get_available_billing_fields()),
            array_keys(self::get_available_shipping_fields()),
            array_keys(self::get_available_order_fields())
        );

        $normalized = array_fill_keys($supported_fields, false);

        foreach ($supported_fields as $field_key) {
            $normalized[$field_key] = !empty($settings[$field_key]);
        }

        return $normalized;
    }

    /**
     * Get default field config.
     *
     * @return array
     */
    public static function get_default_field_config() {
        $defaults = array();

        foreach (self::get_field_catalog() as $field_key => $field) {
            $defaults[$field_key] = array(
                'label'       => $field['label'],
                'placeholder' => $field['placeholder'],
                'required'    => !empty($field['required']),
                'visible'     => !empty($field['visible']),
            );
        }

        return $defaults;
    }

    /**
     * Get normalized field config.
     *
     * @param array|null $settings Optional raw settings.
     * @return array
     */
    public static function get_normalized_field_config($settings = null) {
        $defaults         = self::get_default_field_config();
        $legacy_removals  = self::get_normalized_fields_to_remove();

        if (null === $settings) {
            $settings = Giga_CO_Config::get_option('giga_co_field_config', array());
        }

        if (!is_array($settings)) {
            $settings = array();
        }

        $normalized = array();

        foreach (self::get_field_catalog() as $field_key => $field) {
            $raw = isset($settings[$field_key]) && is_array($settings[$field_key]) ? $settings[$field_key] : array();

            $visible = $defaults[$field_key]['visible'];
            if (isset($field['supports_visibility']) && $field['supports_visibility'] && array_key_exists($field_key, $legacy_removals) && $legacy_removals[$field_key]) {
                $visible = false;
            }
            if (array_key_exists('visible', $raw) && $field['supports_visibility']) {
                $visible = !empty($raw['visible']);
            }

            $required = $defaults[$field_key]['required'];
            if ('billing_phone' === $field_key && !Giga_CO_Config::get_option('giga_co_phone_field_required', true)) {
                $required = false;
            }
            if (array_key_exists('required', $raw) && $field['supports_required']) {
                $required = !empty($raw['required']);
            }

            if ('order_comments' === $field_key && !Giga_CO_Config::get_option('giga_co_order_notes_enabled', true)) {
                $visible = false;
            }

            $normalized[$field_key] = array(
                'label'       => isset($raw['label']) ? sanitize_text_field($raw['label']) : $defaults[$field_key]['label'],
                'placeholder' => isset($raw['placeholder']) ? sanitize_text_field($raw['placeholder']) : $defaults[$field_key]['placeholder'],
                'required'    => $required,
                'visible'     => $visible,
            );
        }

        return $normalized;
    }

    /**
     * Get normalized field order.
     *
     * @param array|null $settings Optional raw order.
     * @return array
     */
    public static function get_normalized_field_order($settings = null) {
        if (null === $settings) {
            $settings = Giga_CO_Config::get_option('giga_co_field_order', array());
        }

        if (!is_array($settings)) {
            $settings = array();
        }

        $supported = array_keys(self::get_field_catalog());
        $cleaned   = array();

        foreach ($settings as $field_key) {
            $field_key = sanitize_key($field_key);

            if ($field_key && in_array($field_key, $supported, true) && !in_array($field_key, $cleaned, true)) {
                $cleaned[] = $field_key;
            }
        }

        foreach ($supported as $field_key) {
            if (!in_array($field_key, $cleaned, true)) {
                $cleaned[] = $field_key;
            }
        }

        return $cleaned;
    }

    /**
     * Migrate legacy settings into the new field config format.
     */
    private function maybe_migrate_legacy_settings() {
        $raw_config        = get_option('giga_co_field_config', array());
        $normalized_config = self::get_normalized_field_config($raw_config);

        if ($raw_config !== $normalized_config) {
            update_option('giga_co_field_config', $normalized_config);
        }

        $raw_removals        = get_option('giga_co_fields_to_remove', array());
        $normalized_removals = self::get_normalized_fields_to_remove($raw_removals);

        if ($raw_removals !== $normalized_removals) {
            update_option('giga_co_fields_to_remove', $normalized_removals);
        }

        $raw_order        = get_option('giga_co_field_order', array());
        $normalized_order = self::get_normalized_field_order($raw_order);

        if ($raw_order !== $normalized_order) {
            update_option('giga_co_field_order', $normalized_order);
        }
    }
}
