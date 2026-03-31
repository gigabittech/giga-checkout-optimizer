<?php
/**
 * Giga Checkout Optimizer - Frontend Runtime Class
 *
 * Handles checkout runtime support for classic and block checkout.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Giga_CO_Frontend {

    /**
     * Single instance of the class.
     *
     * @var Giga_CO_Frontend|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Giga_CO_Frontend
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
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'), 25);
    }

    /**
     * Enqueue frontend runtime assets.
     */
    public function enqueue_assets() {
        if (!function_exists('is_checkout') || !is_checkout()) {
            return;
        }

        wp_enqueue_style(
            'giga-co-frontend',
            GIGA_CO_PUBLIC_URL . 'css/frontend.css',
            array(),
            GIGA_CO_VERSION
        );

        wp_add_inline_style(
            'giga-co-frontend',
            $this->get_multistep_progress_inline_css()
        );

        wp_enqueue_script(
            'giga-co-checkout-runtime',
            GIGA_CO_PUBLIC_URL . 'js/frontend.js',
            array(),
            GIGA_CO_VERSION,
            true
        );

        wp_localize_script(
            'giga-co-checkout-runtime',
            'giga_co_frontend',
            array(
                'ajax_url'            => admin_url('admin-ajax.php'),
                'capture_nonce'       => wp_create_nonce('giga_co_capture_email'),
                'preview_preset'      => Giga_CO_Config::get_preview_preset_id(),
                'fields_enabled'      => (bool) Giga_CO_Config::get_option('giga_co_fields_enabled', true),
                'trust_badges_enabled'=> (bool) Giga_CO_Config::get_option('giga_co_trust_badges_enabled', true),
                'email_enabled'       => Giga_CO_Email_Capture::is_enabled(),
                'email_position'      => Giga_CO_Email_Capture::get_position(),
                'phone_required'      => (bool) Giga_CO_Config::get_option('giga_co_phone_field_required', true),
                'order_notes_enabled' => (bool) Giga_CO_Config::get_option('giga_co_order_notes_enabled', true),
                'multistep_enabled'   => Giga_CO_Multistep::is_enabled(),
                'email_consent_enabled' => Giga_CO_Multistep::is_consent_enabled(),
                'field_config'        => Giga_CO_Fields::get_normalized_field_config(),
                'field_order'         => Giga_CO_Fields::get_normalized_field_order(),
                'fields_to_remove'    => Giga_CO_Fields::get_normalized_fields_to_remove(),
                'trust_badges'        => array(
                    'top'                => Giga_CO_Trust_Badges::get_trust_badges_markup('top'),
                    'below_payment_form' => Giga_CO_Trust_Badges::get_trust_badges_markup('below_payment_form'),
                    'below_order_button' => Giga_CO_Trust_Badges::get_trust_badges_markup('below_order_button'),
                    'custom'             => Giga_CO_Trust_Badges::get_custom_selector_badges(),
                ),
                'trust_badge_style'   => Giga_CO_Trust_Badges::get_style_settings(),
                'strings'             => array(
                    'optional_suffix'   => __('optional', 'giga-checkout-optimizer'),
                    'step_contact'      => __('Contact', 'giga-checkout-optimizer'),
                    'step_shipping'     => __('Shipping', 'giga-checkout-optimizer'),
                    'step_payment'      => __('Payment', 'giga-checkout-optimizer'),
                    'continue'          => __('Continue', 'giga-checkout-optimizer'),
                    'back'              => __('Back', 'giga-checkout-optimizer'),
                    'consent_label'     => __('Save my email so I can continue this checkout later.', 'giga-checkout-optimizer'),
                    'field_required'    => __('This field is required.', 'giga-checkout-optimizer'),
                    'email_saved'       => __('Email saved for checkout recovery.', 'giga-checkout-optimizer'),
                ),
            )
        );
    }

    /**
     * Build inline CSS variables for the multi-step progress UI.
     *
     * @return string
     */
    private function get_multistep_progress_inline_css() {
        $style_settings   = Giga_CO_Config::get_multistep_style_settings();
        $radius_map       = array(
            'soft'    => '18px',
            'rounded' => '12px',
            'pill'    => '999px',
        );
        $index_radius_map = array(
            'circle' => '50%',
            'square' => '10px',
            'pill'   => '999px',
        );

        return sprintf(
            '.woocommerce-checkout, .woocommerce-page.woocommerce-checkout {' .
            '--giga-progress-accent:%1$s;' .
            '--giga-progress-active-surface:%2$s;' .
            '--giga-progress-inactive-surface:%3$s;' .
            '--giga-progress-radius:%4$s;' .
            '--giga-progress-index-radius:%5$s;' .
            '}',
            $style_settings['accent'],
            $style_settings['active_surface'],
            $style_settings['inactive_surface'],
            $radius_map[$style_settings['radius']],
            $index_radius_map[$style_settings['index_shape']]
        );
    }
}
