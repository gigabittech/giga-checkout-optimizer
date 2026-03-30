<?php
/**
 * Giga Checkout Optimizer - Fields Feature Class
 *
 * Handles checkout field management including removal, addition, and reordering.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Fields
 */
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
        add_filter('woocommerce_checkout_fields', array($this, 'modify_checkout_fields'), 10, 1);
        add_filter('woocommerce_default_address_fields', array($this, 'modify_address_fields'), 10, 2);
        add_filter('woocommerce_billing_fields', array($this, 'modify_billing_fields'), 10, 1);
        add_filter('woocommerce_shipping_fields', array($this, 'modify_shipping_fields'), 10, 1);
        add_filter('woocommerce_enable_order_notes_field', array($this, 'filter_order_notes_field_enabled'), 10, 1);
        add_filter('option_woocommerce_checkout_company_field', array($this, 'filter_checkout_company_field_option'), 10, 1);
        add_filter('default_option_woocommerce_checkout_company_field', array($this, 'filter_checkout_company_field_option'), 10, 1);
        add_filter('option_woocommerce_checkout_address_2_field', array($this, 'filter_checkout_address_2_field_option'), 10, 1);
        add_filter('default_option_woocommerce_checkout_address_2_field', array($this, 'filter_checkout_address_2_field_option'), 10, 1);
        add_filter('option_woocommerce_checkout_phone_field', array($this, 'filter_checkout_phone_field_option'), 10, 1);
        add_filter('default_option_woocommerce_checkout_phone_field', array($this, 'filter_checkout_phone_field_option'), 10, 1);
        add_filter('woocommerce_order_button_html', array($this, 'add_custom_fields_to_order'), 10, 1);
    }

    /**
     * Modify checkout fields.
     *
     * @param array $fields Checkout fields.
     * @return array
     */
    public function modify_checkout_fields($fields) {
        if (isset($fields['billing'])) {
            $fields['billing'] = $this->optimize_phone_field($fields['billing']);
        }

        if (isset($fields['order'])) {
            $fields['order'] = $this->optimize_order_fields($fields['order']);
        }

        if (!get_option('giga_co_fields_enabled', true)) {
            return $fields;
        }

        $fields_to_remove = self::get_normalized_fields_to_remove();

        if (isset($fields['billing'])) {
            $fields['billing'] = $this->remove_fields($fields['billing'], $fields_to_remove);
        }

        if (isset($fields['shipping'])) {
            $fields['shipping'] = $this->remove_fields($fields['shipping'], $fields_to_remove);
        }

        if (isset($fields['account'])) {
            $fields['account'] = $this->remove_fields($fields['account'], $fields_to_remove);
        }

        $fields_to_add = get_option('giga_co_fields_to_add', array());
        $fields        = $this->add_checkout_custom_fields($fields, $fields_to_add);

        $field_order = get_option('giga_co_field_order', array());

        if (isset($fields['billing'])) {
            $fields['billing'] = $this->reorder_fields($fields['billing'], $field_order);
        }

        if (isset($fields['shipping'])) {
            $fields['shipping'] = $this->reorder_fields($fields['shipping'], $field_order);
        }

        return $fields;
    }

    /**
     * Modify default address fields.
     *
     * WooCommerce may call this filter with one or two arguments depending on
     * the execution path, so the country argument must remain optional.
     *
     * @param array  $fields  Address fields.
     * @param string $country Country code.
     * @return array
     */
    public function modify_address_fields($fields, $country = '') {
        if (!get_option('giga_co_fields_enabled', true)) {
            return $fields;
        }

        $fields_to_remove = self::get_normalized_fields_to_remove();

        return $this->remove_default_address_fields($fields, $fields_to_remove);
    }

    /**
     * Modify billing fields.
     *
     * @param array $fields Billing fields.
     * @return array
     */
    public function modify_billing_fields($fields) {
        $fields = $this->optimize_phone_field($fields);

        if (!get_option('giga_co_fields_enabled', true)) {
            return $fields;
        }

        $fields_to_remove = self::get_normalized_fields_to_remove();
        $fields           = $this->remove_fields($fields, $fields_to_remove);

        $fields_to_add = get_option('giga_co_fields_to_add', array());
        $fields        = $this->add_custom_fields($fields, $fields_to_add, 'billing');

        return $fields;
    }

    /**
     * Modify shipping fields.
     *
     * @param array $fields Shipping fields.
     * @return array
     */
    public function modify_shipping_fields($fields) {
        if (!get_option('giga_co_fields_enabled', true)) {
            return $fields;
        }

        $fields_to_remove = self::get_normalized_fields_to_remove();
        $fields           = $this->remove_fields($fields, $fields_to_remove);

        $fields_to_add = get_option('giga_co_fields_to_add', array());
        $fields        = $this->add_custom_fields($fields, $fields_to_add, 'shipping');

        return $fields;
    }

    /**
     * Remove fields from a field group.
     *
     * @param array $fields            Field array.
     * @param array $fields_to_remove  Removal map.
     * @return array
     */
    private function remove_fields($fields, $fields_to_remove) {
        foreach ($fields_to_remove as $field_key => $should_remove) {
            if ($should_remove && isset($fields[$field_key])) {
                unset($fields[$field_key]);
            }
        }

        return $fields;
    }

    /**
     * Remove shared default address fields using the billing/shipping choices.
     *
     * @param array $fields           Address fields.
     * @param array $fields_to_remove Removal map.
     * @return array
     */
    private function remove_default_address_fields($fields, $fields_to_remove) {
        $default_address_map = array(
            'company'   => array('billing_company', 'shipping_company'),
            'address_2' => array('billing_address_2', 'shipping_address_2'),
        );

        foreach ($default_address_map as $address_key => $related_fields) {
            foreach ($related_fields as $related_field) {
                if (!empty($fields_to_remove[$related_field]) && isset($fields[$address_key])) {
                    unset($fields[$address_key]);
                    break;
                }
            }
        }

        return $fields;
    }

    /**
     * Adjust the billing phone field.
     *
     * @param array $fields Billing fields.
     * @return array
     */
    private function optimize_phone_field($fields) {
        if (empty($fields['billing_phone'])) {
            return $fields;
        }

        if (get_option('giga_co_fields_enabled', true) && !empty(self::get_normalized_fields_to_remove()['billing_phone'])) {
            unset($fields['billing_phone']);
            return $fields;
        }

        if (!get_option('giga_co_phone_field_required', true)) {
            $fields['billing_phone']['required'] = false;

            if (isset($fields['billing_phone']['label'])) {
                $fields['billing_phone']['label'] = __('Phone (optional)', 'giga-checkout-optimizer');
            }
        }

        return $fields;
    }

    /**
     * Adjust the additional order fields.
     *
     * @param array $fields Order fields.
     * @return array
     */
    private function optimize_order_fields($fields) {
        if (!get_option('giga_co_order_notes_enabled', true) && isset($fields['order_comments'])) {
            unset($fields['order_comments']);
        }

        return $fields;
    }

    /**
     * Keep order notes visibility in sync with plugin settings.
     *
     * @param bool $enabled Current WooCommerce value.
     * @return bool
     */
    public function filter_order_notes_field_enabled($enabled) {
        if (!get_option('giga_co_order_notes_enabled', true)) {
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
        if (!get_option('giga_co_fields_enabled', true)) {
            return $value;
        }

        $fields_to_remove = self::get_normalized_fields_to_remove();

        if (!empty($fields_to_remove['billing_company']) || !empty($fields_to_remove['shipping_company'])) {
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
        if (!get_option('giga_co_fields_enabled', true)) {
            return $value;
        }

        $fields_to_remove = self::get_normalized_fields_to_remove();

        if (!empty($fields_to_remove['billing_address_2']) || !empty($fields_to_remove['shipping_address_2'])) {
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
        if (get_option('giga_co_fields_enabled', true) && !empty(self::get_normalized_fields_to_remove()['billing_phone'])) {
            return 'hidden';
        }

        return get_option('giga_co_phone_field_required', true) ? 'required' : 'optional';
    }

    /**
     * Add custom fields.
     *
     * @param array  $fields        Field array.
     * @param array  $fields_to_add Custom fields.
     * @param string $type          Optional field type.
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
                'class'       => $field_config['class'],
                'required'    => $field_config['required'],
                'default'     => $field_config['default'],
                'custom'      => true,
                'priority'    => 10,
            );
        }

        return $fields;
    }

    /**
     * Add custom fields into the correct checkout sections.
     *
     * @param array $fields        Checkout field tree.
     * @param array $fields_to_add Custom fields.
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
     * Reorder fields.
     *
     * @param array $fields      Field array.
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
        $fields_to_add = get_option('giga_co_fields_to_add', array());

        if (empty($fields_to_add)) {
            return $order_button_html;
        }

        $custom_fields_html = '';

        foreach ($fields_to_add as $field) {
            if (!empty($field['name']) && isset($_POST[$field['name']])) {
                $value = sanitize_text_field(wp_unslash($_POST[$field['name']]));
                $custom_fields_html .= sprintf(
                    '<input type="hidden" name="%s" value="%s" />',
                    esc_attr($field['name']),
                    esc_attr($value)
                );
            }
        }

        return $custom_fields_html . $order_button_html;
    }

    /**
     * Save custom field data.
     *
     * @param int $order_id Order ID.
     */
    public static function save_custom_field_data($order_id) {
        $fields_to_add = get_option('giga_co_fields_to_add', array());

        foreach ($fields_to_add as $field) {
            if (!empty($field['name']) && isset($_POST[$field['name']])) {
                $value = sanitize_text_field(wp_unslash($_POST[$field['name']]));
                update_post_meta($order_id, '_' . $field['name'], $value);
            }
        }
    }

    /**
     * Get field configuration.
     *
     * @param string $field_key Field key.
     * @return array|false
     */
    public static function get_field_config($field_key) {
        $fields_to_add = get_option('giga_co_fields_to_add', array());

        foreach ($fields_to_add as $field) {
            if (isset($field['name']) && $field['name'] === $field_key) {
                return $field;
            }
        }

        return false;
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
     * Get available billing fields.
     *
     * @return array
     */
    public static function get_available_billing_fields() {
        return array(
            'billing_company'    => __('Company Name', 'giga-checkout-optimizer'),
            'billing_address_2'  => __('Address Line 2', 'giga-checkout-optimizer'),
            'billing_phone'      => __('Phone', 'giga-checkout-optimizer'),
        );
    }

    /**
     * Get available shipping fields.
     *
     * @return array
     */
    public static function get_available_shipping_fields() {
        return array(
            'shipping_company'    => __('Company Name', 'giga-checkout-optimizer'),
            'shipping_address_2'  => __('Address Line 2', 'giga-checkout-optimizer'),
        );
    }

    /**
     * Get normalized field-removal settings using only the supported safe keys.
     *
     * @param array|null $settings Optional raw settings array.
     * @return array
     */
    public static function get_normalized_fields_to_remove($settings = null) {
        if (null === $settings) {
            $settings = get_option('giga_co_fields_to_remove', array());
        }

        if (!is_array($settings)) {
            $settings = array();
        }

        $supported_fields = array_merge(
            array_keys(self::get_available_billing_fields()),
            array_keys(self::get_available_shipping_fields())
        );

        $normalized = array_fill_keys($supported_fields, false);

        foreach ($supported_fields as $field_key) {
            $normalized[$field_key] = !empty($settings[$field_key]);
        }

        return $normalized;
    }

    /**
     * Migrate older field-removal settings to the current supported shape.
     */
    private function maybe_migrate_legacy_settings() {
        $raw_settings        = get_option('giga_co_fields_to_remove', array());
        $normalized_settings = self::get_normalized_fields_to_remove($raw_settings);

        if ($raw_settings !== $normalized_settings) {
            update_option('giga_co_fields_to_remove', $normalized_settings);
        }
    }
}
