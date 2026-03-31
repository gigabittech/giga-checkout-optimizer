<?php
/**
 * Giga Checkout Optimizer - Trust Badges Feature Class
 *
 * Handles trust badge display, configuration, and lightweight runtime styling.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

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

        add_action('woocommerce_before_checkout_form', array($this, 'display_top_trust_badges'), 8);
        add_action('woocommerce_review_order_before_payment', array($this, 'display_below_payment_trust_badges'), 8);
        add_action('woocommerce_review_order_after_submit', array($this, 'display_below_order_button_trust_badges'), 8);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    /**
     * Get available trust badges.
     *
     * @return array
     */
    public static function get_trust_badges() {
        return array(
            'payment_security' => array(
                'name'     => __('Payment Security Badge', 'giga-checkout-optimizer'),
                'icon'     => 'lock',
                'text'     => __('Secure 256-bit SSL encrypted checkout', 'giga-checkout-optimizer'),
                'position' => 'top',
            ),
            'payment_logos' => array(
                'name'     => __('Payment Method Logos', 'giga-checkout-optimizer'),
                'icon'     => 'credit-card',
                'text'     => __('Accepted payment methods', 'giga-checkout-optimizer'),
                'position' => 'below_payment_form',
            ),
            'money_back_guarantee' => array(
                'name'     => __('Money-Back Guarantee', 'giga-checkout-optimizer'),
                'icon'     => 'shield',
                'text'     => __('30-day money-back guarantee', 'giga-checkout-optimizer'),
                'position' => 'below_payment_form',
            ),
            'customer_count' => array(
                'name'     => __('Customer Count', 'giga-checkout-optimizer'),
                'icon'     => 'users',
                'text'     => __('Join 10,000+ happy customers', 'giga-checkout-optimizer'),
                'position' => 'below_order_button',
                'count'    => 10000,
            ),
            'ssl_indicator' => array(
                'name'     => __('SSL Indicator', 'giga-checkout-optimizer'),
                'icon'     => 'shield-check',
                'text'     => __('Your data is protected', 'giga-checkout-optimizer'),
                'position' => 'below_order_button',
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

            $badge['text']            = $saved_settings[$badge_id]['text'];
            $badge['position']        = $saved_settings[$badge_id]['position'];
            $badge['custom_selector'] = $saved_settings[$badge_id]['custom_selector'];
            $badge['count']           = isset($saved_settings[$badge_id]['count']) ? (int) $saved_settings[$badge_id]['count'] : 0;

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
    public function display_trust_badges($position) {
        echo self::get_trust_badges_markup($position);
    }

    /**
     * Get trust badge markup for a given position.
     *
     * @param string $position Position slug.
     * @return string
     */
    public static function get_trust_badges_markup($position = 'below_payment_form') {
        if (!Giga_CO_Config::get_option('giga_co_trust_badges_enabled', true)) {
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

        $style_settings = self::get_style_settings();
        $html           = sprintf(
            '<div class="giga-co-trust-badges giga-co-trust-badges-%1$s" data-position="%1$s" style="%2$s">',
            esc_attr($position),
            esc_attr(self::get_style_attribute($style_settings))
        );

        foreach ($position_badges as $badge_id => $badge) {
            $html .= self::render_trust_badge($badge_id, $badge, $style_settings);
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Get custom selector badge injections.
     *
     * @return array
     */
    public static function get_custom_selector_badges() {
        $items = array();

        foreach (self::get_enabled_trust_badges() as $badge_id => $badge) {
            if ('custom_selector' !== $badge['position'] || empty($badge['custom_selector'])) {
                continue;
            }

            $items[] = array(
                'selector' => $badge['custom_selector'],
                'markup'   => self::get_single_badge_markup($badge_id, $badge),
            );
        }

        return $items;
    }

    /**
     * Get a single badge markup fragment.
     *
     * @param string $badge_id Badge identifier.
     * @param array  $badge Badge config.
     * @return string
     */
    public static function get_single_badge_markup($badge_id, $badge) {
        return self::render_trust_badge($badge_id, $badge, self::get_style_settings());
    }

    /**
     * Display top badges.
     */
    public function display_top_trust_badges() {
        $this->display_trust_badges('top');
    }

    /**
     * Display badges below the payment form.
     */
    public function display_below_payment_trust_badges() {
        $this->display_trust_badges('below_payment_form');
    }

    /**
     * Display badges below the order button.
     */
    public function display_below_order_button_trust_badges() {
        $this->display_trust_badges('below_order_button');
    }

    /**
     * Render a single badge.
     *
     * @param string $badge_id Badge identifier.
     * @param array  $badge Badge config.
     * @param array  $style_settings Global style settings.
     * @return string
     */
    private static function render_trust_badge($badge_id, $badge, $style_settings) {
        $content = self::get_badge_body($badge_id, $badge);
        $icon    = self::get_badge_icon($badge['icon'], $style_settings['icon_style']);

        return sprintf(
            '<div class="giga-co-trust-badge giga-co-trust-badge-%1$s" data-badge-id="%1$s">%2$s<div class="giga-co-trust-badge-copy">%3$s</div></div>',
            esc_attr($badge_id),
            sprintf('<div class="giga-co-trust-badge-icon">%s</div>', $icon),
            $content
        );
    }

    /**
     * Get badge body HTML.
     *
     * @param string $badge_id Badge identifier.
     * @param array  $badge Badge config.
     * @return string
     */
    private static function get_badge_body($badge_id, $badge) {
        switch ($badge_id) {
            case 'payment_logos':
                return sprintf(
                    '<div class="giga-co-trust-badge-text">%1$s</div><div class="giga-co-payment-logos">%2$s</div>',
                    esc_html($badge['text']),
                    self::render_payment_logos()
                );

            case 'customer_count':
                return sprintf(
                    '<div class="giga-co-trust-badge-text">%s</div>',
                    esc_html(self::format_customer_count_text($badge))
                );

            case 'ssl_indicator':
                return sprintf(
                    '<div class="giga-co-trust-badge-text">%s</div><small class="giga-co-trust-badge-meta">%s</small>',
                    esc_html($badge['text']),
                    esc_html(is_ssl() ? __('SSL certificate detected', 'giga-checkout-optimizer') : __('SSL certificate not detected', 'giga-checkout-optimizer'))
                );

            default:
                return sprintf('<div class="giga-co-trust-badge-text">%s</div>', esc_html($badge['text']));
        }
    }

    /**
     * Format customer count copy.
     *
     * @param array $badge Badge config.
     * @return string
     */
    private static function format_customer_count_text($badge) {
        $count = !empty($badge['count']) ? (int) $badge['count'] : 10000;
        $text  = !empty($badge['text']) ? $badge['text'] : __('Join 10,000+ happy customers', 'giga-checkout-optimizer');

        if (false !== strpos($text, '{count}')) {
            return str_replace('{count}', number_format_i18n($count), $text);
        }

        return $text;
    }

    /**
     * Render payment logo pills based on installed gateways.
     *
     * @return string
     */
    private static function render_payment_logos() {
        $brands = self::get_gateway_brand_labels();
        $markup = '';

        foreach ($brands as $brand) {
            $markup .= sprintf('<span class="giga-co-payment-logo-pill">%s</span>', esc_html($brand));
        }

        return $markup;
    }

    /**
     * Get brand labels for available gateways.
     *
     * @return array
     */
    private static function get_gateway_brand_labels() {
        $labels = array();

        if (function_exists('WC') && WC() && method_exists(WC(), 'payment_gateways')) {
            $gateways = WC()->payment_gateways()->get_available_payment_gateways();

            foreach ($gateways as $gateway_id => $gateway) {
                $id    = strtolower((string) $gateway_id);
                $title = isset($gateway->title) ? wp_strip_all_tags($gateway->title) : ucfirst($id);

                if (false !== strpos($id, 'stripe')) {
                    $labels = array_merge($labels, array('Visa', 'Mastercard', 'Amex', 'Discover', 'Stripe'));
                    continue;
                }

                if (false !== strpos($id, 'paypal')) {
                    $labels[] = 'PayPal';
                    continue;
                }

                if (false !== strpos($id, 'woo') && false !== strpos($id, 'payments')) {
                    $labels[] = 'WooPay';
                    continue;
                }

                $labels[] = $title;
            }
        }

        if (empty($labels)) {
            $labels = array('Visa', 'Mastercard', 'Amex', 'PayPal');
        }

        return array_values(array_unique($labels));
    }

    /**
     * Get badge icon SVG.
     *
     * @param string $icon_name Icon name.
     * @param string $icon_style Icon style.
     * @return string
     */
    private static function get_badge_icon($icon_name, $icon_style = 'outline') {
        $is_filled = 'filled' === $icon_style;
        $fill      = $is_filled ? 'currentColor' : 'none';
        $stroke    = $is_filled ? 'rgba(255,255,255,0.2)' : 'currentColor';

        $icons = array(
            'lock' => sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="%1$s" stroke="%2$s" stroke-width="1.7" aria-hidden="true" focusable="false"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V8a4 4 0 0 1 8 0v3"></path></svg>', esc_attr($fill), esc_attr($stroke)),
            'shield' => sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="%1$s" stroke="%2$s" stroke-width="1.7" aria-hidden="true" focusable="false"><path d="M12 3l7 3v6c0 5-3.5 8-7 9-3.5-1-7-4-7-9V6l7-3z"></path></svg>', esc_attr($fill), esc_attr($stroke)),
            'shield-check' => sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="%1$s" stroke="%2$s" stroke-width="1.7" aria-hidden="true" focusable="false"><path d="M12 3l7 3v6c0 5-3.5 8-7 9-3.5-1-7-4-7-9V6l7-3z"></path><path d="m9 12 2 2 4-4"></path></svg>', esc_attr($fill), esc_attr($stroke)),
            'users' => sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="%1$s" stroke="%2$s" stroke-width="1.7" aria-hidden="true" focusable="false"><path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>', esc_attr($fill), esc_attr($stroke)),
            'credit-card' => sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="%1$s" stroke="%2$s" stroke-width="1.7" aria-hidden="true" focusable="false"><rect x="2" y="5" width="20" height="14" rx="2"></rect><path d="M2 10h20"></path></svg>', esc_attr($fill), esc_attr($stroke)),
        );

        return isset($icons[$icon_name]) ? $icons[$icon_name] : '';
    }

    /**
     * Enqueue frontend assets.
     */
    public function enqueue_assets() {
        if (!function_exists('is_checkout') || !is_checkout() || !Giga_CO_Config::get_option('giga_co_trust_badges_enabled', true)) {
            return;
        }

        wp_enqueue_style(
            'giga-co-trust-badges',
            GIGA_CO_PUBLIC_URL . 'css/trust-badges.css',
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
            'top'                => __('Top of checkout', 'giga-checkout-optimizer'),
            'below_payment_form' => __('Below payment methods', 'giga-checkout-optimizer'),
            'below_order_button' => __('Below order button', 'giga-checkout-optimizer'),
            'custom_selector'    => __('Custom CSS selector', 'giga-checkout-optimizer'),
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
            $saved_settings = Giga_CO_Config::get_option('giga_co_trust_badges', array());
        }

        if (!is_array($saved_settings)) {
            $saved_settings = array();
        }

        $normalized = array();
        $positions  = array_keys(self::get_positions());

        foreach ($defaults as $badge_id => $badge) {
            $raw = isset($saved_settings[$badge_id]) && is_array($saved_settings[$badge_id]) ? $saved_settings[$badge_id] : array();

            $normalized[$badge_id] = array(
                'enabled'         => array_key_exists($badge_id, $saved_settings) ? !empty($raw['enabled']) : true,
                'text'            => !empty($raw['text']) ? sanitize_text_field($raw['text']) : $badge['text'],
                'position'        => !empty($raw['position']) && in_array($raw['position'], $positions, true) ? $raw['position'] : $badge['position'],
                'custom_selector' => !empty($raw['custom_selector']) ? sanitize_text_field($raw['custom_selector']) : '',
                'count'           => !empty($raw['count']) ? absint($raw['count']) : (!empty($badge['count']) ? absint($badge['count']) : 0),
            );
        }

        return $normalized;
    }

    /**
     * Get global badge style settings.
     *
     * @param array|null $saved_settings Optional raw style settings.
     * @return array
     */
    public static function get_style_settings($saved_settings = null) {
        $defaults = Giga_CO_Config::get_default_option('giga_co_trust_badge_style', array());

        if (null === $saved_settings) {
            $saved_settings = Giga_CO_Config::get_option('giga_co_trust_badge_style', array());
        }

        if (!is_array($saved_settings)) {
            $saved_settings = array();
        }

        return array(
            'color_mode' => in_array($saved_settings['color_mode'] ?? '', array('theme', 'custom'), true) ? $saved_settings['color_mode'] : $defaults['color_mode'],
            'accent'     => sanitize_hex_color($saved_settings['accent'] ?? $defaults['accent']) ?: $defaults['accent'],
            'ink'        => sanitize_hex_color($saved_settings['ink'] ?? $defaults['ink']) ?: $defaults['ink'],
            'soft'       => sanitize_hex_color($saved_settings['soft'] ?? $defaults['soft']) ?: $defaults['soft'],
            'icon_style' => in_array($saved_settings['icon_style'] ?? '', array('outline', 'filled'), true) ? $saved_settings['icon_style'] : $defaults['icon_style'],
        );
    }

    /**
     * Build inline CSS variables for a wrapper.
     *
     * @param array $style_settings Style settings.
     * @return string
     */
    private static function get_style_attribute($style_settings) {
        if ('custom' !== $style_settings['color_mode']) {
            return '';
        }

        return sprintf(
            '--giga-badge-accent:%1$s;--giga-badge-ink:%2$s;--giga-badge-soft:%3$s;--giga-badge-line:%4$s;',
            $style_settings['accent'],
            $style_settings['ink'],
            $style_settings['soft'],
            'rgba(23,54,74,0.12)'
        );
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

        $raw_style        = get_option('giga_co_trust_badge_style', array());
        $normalized_style = self::get_style_settings($raw_style);

        if ($raw_style !== $normalized_style) {
            update_option('giga_co_trust_badge_style', $normalized_style);
        }
    }
}
