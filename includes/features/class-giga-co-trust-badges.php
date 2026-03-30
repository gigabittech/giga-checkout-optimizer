<?php
/**
 * Giga Checkout Optimizer - Trust Badges Feature Class
 *
 * Handles trust badge display and configuration.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Trust_Badges
 */
class Giga_CO_Trust_Badges {

    /**
     * Single instance of the class.
     *
     * @var Giga_CO_Trust_Badges|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Giga_CO_Trust_Badges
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
        add_action('woocommerce_before_checkout_form', array($this, 'display_top_trust_badges'), 10);
        add_action('woocommerce_after_checkout_billing_form', array($this, 'display_bottom_trust_badges'), 10);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    /**
     * Get available trust badges.
     *
     * @return array
     */
    public static function get_trust_badges() {
        return array(
            'secure_checkout' => array(
                'name'     => __('Secure Checkout', 'giga-checkout-optimizer'),
                'icon'     => 'lock',
                'text'     => __('Your payment information is secure', 'giga-checkout-optimizer'),
                'position' => 'top',
            ),
            'money_back_guarantee' => array(
                'name'     => __('Money Back Guarantee', 'giga-checkout-optimizer'),
                'icon'     => 'shield',
                'text'     => __('30-day money back guarantee', 'giga-checkout-optimizer'),
                'position' => 'top',
            ),
            'free_shipping' => array(
                'name'     => __('Free Shipping', 'giga-checkout-optimizer'),
                'icon'     => 'truck',
                'text'     => __('Free shipping on orders over $50', 'giga-checkout-optimizer'),
                'position' => 'bottom',
            ),
            'ssl_secured' => array(
                'name'     => __('SSL Secured', 'giga-checkout-optimizer'),
                'icon'     => 'shield-check',
                'text'     => __('256-bit SSL encryption', 'giga-checkout-optimizer'),
                'position' => 'bottom',
            ),
            'customer_support' => array(
                'name'     => __('Customer Support', 'giga-checkout-optimizer'),
                'icon'     => 'headset',
                'text'     => __('24/7 customer support available', 'giga-checkout-optimizer'),
                'position' => 'bottom',
            ),
        );
    }

    /**
     * Get enabled trust badges merged with saved customizations.
     *
     * @return array
     */
    public static function get_enabled_trust_badges() {
        $defaults       = self::get_trust_badges();
        $saved_settings = self::get_normalized_badge_settings();
        $badges         = array();

        foreach ($defaults as $badge_id => $badge) {
            if (empty($saved_settings[$badge_id]['enabled'])) {
                continue;
            }

            $badge['text']     = $saved_settings[$badge_id]['text'];
            $badge['position'] = $saved_settings[$badge_id]['position'];

            $badges[$badge_id] = $badge;
        }

        return $badges;
    }

    /**
     * Get the number of enabled trust badges.
     *
     * @return int
     */
    public static function get_enabled_count() {
        return count(self::get_enabled_trust_badges());
    }

    /**
     * Display trust badges at the requested position.
     *
     * @param string $position Position slug.
     */
    public function display_trust_badges($position = 'bottom') {
        echo self::get_trust_badges_markup($position);
    }

    /**
     * Get trust badge markup for a given position.
     *
     * @param string $position Position slug.
     * @return string
     */
    public static function get_trust_badges_markup($position = 'bottom') {
        if (!get_option('giga_co_trust_badges_enabled', true)) {
            return '';
        }

        $badges = self::get_enabled_trust_badges();

        if (empty($badges)) {
            return '';
        }

        $position_badges = array_filter(
            $badges,
            function($badge) use ($position) {
                return isset($badge['position']) && $badge['position'] === $position;
            }
        );

        if (empty($position_badges)) {
            return '';
        }

        $html = '<div class="giga-co-trust-badges giga-co-trust-badges-' . esc_attr($position) . '">';

        foreach ($position_badges as $badge_id => $badge) {
            $html .= self::render_trust_badge($badge_id, $badge);
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Display trust badges above the checkout form.
     */
    public function display_top_trust_badges() {
        $this->display_trust_badges('top');
    }

    /**
     * Display trust badges below the billing area.
     */
    public function display_bottom_trust_badges() {
        $this->display_trust_badges('bottom');
    }

    /**
     * Render a trust badge.
     *
     * @param string $badge_id Badge identifier.
     * @param array  $badge    Badge configuration.
     * @return string
     */
    private static function render_trust_badge($badge_id, $badge) {
        $icon = self::get_badge_icon($badge['icon']);
        $text = esc_html($badge['text']);

        $html = sprintf(
            '<div class="giga-co-trust-badge giga-co-trust-badge-%s" data-badge-id="%s" aria-label="%s">',
            esc_attr($badge_id),
            esc_attr($badge_id),
            esc_attr($badge['name'])
        );

        $html .= sprintf('<div class="giga-co-trust-badge-icon">%s</div>', $icon);
        $html .= sprintf('<div class="giga-co-trust-badge-text">%s</div>', $text);
        $html .= '</div>';

        return $html;
    }

    /**
     * Get badge icon SVG.
     *
     * @param string $icon_name Icon name.
     * @return string
     */
    private static function get_badge_icon($icon_name) {
        $icons = array(
            'lock' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><rect x="5" y="11" width="14" height="10" rx="2" ry="2"></rect><path d="M8 11V8a4 4 0 0 1 8 0v3"></path></svg>',
            'shield' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 3l7 3v6c0 5-3.5 8-7 9-3.5-1-7-4-7-9V6l7-3z"></path></svg>',
            'shield-check' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 3l7 3v6c0 5-3.5 8-7 9-3.5-1-7-4-7-9V6l7-3z"></path><path d="m9 12 2 2 4-4"></path></svg>',
            'truck' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M3 7h11v8H3z"></path><path d="M14 10h3l3 3v2h-6z"></path><circle cx="7.5" cy="18.5" r="1.5"></circle><circle cx="17.5" cy="18.5" r="1.5"></circle></svg>',
            'headset' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M4 12a8 8 0 0 1 16 0"></path><rect x="3" y="12" width="4" height="7" rx="2" ry="2"></rect><rect x="17" y="12" width="4" height="7" rx="2" ry="2"></rect><path d="M7 19a5 5 0 0 0 10 0"></path></svg>',
        );

        return isset($icons[$icon_name]) ? $icons[$icon_name] : '';
    }

    /**
     * Enqueue frontend assets.
     */
    public function enqueue_assets() {
        if (!is_checkout() || !get_option('giga_co_trust_badges_enabled', true)) {
            return;
        }

        wp_enqueue_style(
            'giga-co-trust-badges',
            GIGA_CO_PLUGIN_URL . 'assets/css/trust-badges.css',
            array(),
            GIGA_CO_VERSION
        );
    }

    /**
     * Get available badge positions.
     *
     * @return array
     */
    public static function get_positions() {
        return array(
            'top'    => __('Top of Checkout', 'giga-checkout-optimizer'),
            'bottom' => __('Below Billing Fields', 'giga-checkout-optimizer'),
        );
    }

    /**
     * Get normalized trust badge settings.
     *
     * @param array|null $saved_settings Optional raw settings array.
     * @return array
     */
    public static function get_normalized_badge_settings($saved_settings = null) {
        $defaults = self::get_trust_badges();

        if (null === $saved_settings) {
            $saved_settings = get_option('giga_co_trust_badges', array());
        }

        if (!is_array($saved_settings)) {
            $saved_settings = array();
        }

        $normalized = array();

        foreach ($defaults as $badge_id => $badge) {
            $raw_value = isset($saved_settings[$badge_id]) ? $saved_settings[$badge_id] : null;

            if (is_bool($raw_value)) {
                $raw_value = array(
                    'enabled' => $raw_value,
                );
            }

            if (!is_array($raw_value)) {
                $raw_value = array();
            }

            $normalized[$badge_id] = array(
                'enabled'  => array_key_exists($badge_id, $saved_settings)
                    ? !empty($raw_value['enabled'])
                    : true,
                'text'     => !empty($raw_value['text'])
                    ? sanitize_text_field($raw_value['text'])
                    : $badge['text'],
                'position' => !empty($raw_value['position']) && in_array($raw_value['position'], array('top', 'bottom'), true)
                    ? $raw_value['position']
                    : $badge['position'],
            );
        }

        return $normalized;
    }

    /**
     * Update trust badge configuration.
     *
     * @param array $config Badge configuration.
     * @return bool
     */
    public static function update_trust_badges($config) {
        $sanitized = array();

        foreach ($config as $badge_id => $badge_config) {
            $sanitized[$badge_id] = Giga_CO_Security::sanitize_trust_badge_config($badge_config);
        }

        delete_transient('giga_co_trust_badges_cache');

        return update_option('giga_co_trust_badges', $sanitized);
    }

    /**
     * Normalize older trust badge settings into the current shape.
     */
    private function maybe_migrate_legacy_settings() {
        $raw_settings        = get_option('giga_co_trust_badges', array());
        $normalized_settings = self::get_normalized_badge_settings($raw_settings);

        if ($raw_settings !== $normalized_settings) {
            update_option('giga_co_trust_badges', $normalized_settings);
        }
    }
}
