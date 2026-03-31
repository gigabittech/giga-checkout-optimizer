<?php
/**
 * Giga Checkout Optimizer - Multi-Step Checkout Feature
 *
 * Adds request-safe multi-step configuration and optional opt-in email save.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Giga_CO_Multistep {

    /**
     * Cookie name for anonymous checkout recovery state.
     */
    const GUEST_SESSION_COOKIE = 'giga_co_session_token';

    /**
     * Single instance of the class.
     *
     * @var Giga_CO_Multistep|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Giga_CO_Multistep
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
        add_action('wp_ajax_giga_co_capture_email', array($this, 'ajax_capture_email'));
        add_action('wp_ajax_nopriv_giga_co_capture_email', array($this, 'ajax_capture_email'));
    }

    /**
     * Check if multi-step mode is enabled.
     *
     * @return bool
     */
    public static function is_enabled() {
        return (bool) Giga_CO_Config::get_option('giga_co_multistep_enabled', false);
    }

    /**
     * Check if the opt-in email-save feature is enabled.
     *
     * @return bool
     */
    public static function is_consent_enabled() {
        return (bool) Giga_CO_Config::get_option('giga_co_email_capture_consent_enabled', false);
    }

    /**
     * Capture email via AJAX only after a shopper explicitly opts in.
     */
    public function ajax_capture_email() {
        if (!Giga_CO_Security::verify_ajax_request('giga_co_capture_email', '', 'nonce')) {
            wp_send_json_error(array(
                'message' => __('Security check failed.', 'giga-checkout-optimizer'),
            ), 403);
        }

        $email   = Giga_CO_Security::get_post_value('email', 'email', '');
        $consent = (bool) Giga_CO_Security::get_post_value('consent', 'boolean', false);

        if (!self::is_enabled()) {
            wp_send_json_error(array(
                'message' => __('Multi-step checkout is currently disabled.', 'giga-checkout-optimizer'),
            ), 400);
        }

        if (!self::is_consent_enabled()) {
            wp_send_json_error(array(
                'message' => __('Optional email save is currently disabled.', 'giga-checkout-optimizer'),
            ), 400);
        }

        if (!is_email($email)) {
            wp_send_json_error(array(
                'message' => __('A valid email address is required.', 'giga-checkout-optimizer'),
            ), 400);
        }

        if (!$consent) {
            wp_send_json_error(array(
                'message' => __('Consent is required before saving the email.', 'giga-checkout-optimizer'),
            ), 400);
        }

        global $wpdb;

        $table = $wpdb->prefix . 'giga_co_abandoned_emails';
        $token = self::get_session_token();
        $now   = current_time('mysql');

        $existing_id = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$table} WHERE session_token = %s LIMIT 1",
                $token
            )
        );

        if ($existing_id > 0) {
            $updated = $wpdb->update(
                $table,
                array(
                    'email'      => $email,
                    'consent'    => $consent ? 1 : 0,
                    'updated_at' => $now,
                ),
                array('id' => $existing_id),
                array('%s', '%d', '%s'),
                array('%d')
            );

            if (false === $updated) {
                wp_send_json_error(array(
                    'message' => __('Could not save the email right now.', 'giga-checkout-optimizer'),
                ), 500);
            }
        } else {
            $inserted = $wpdb->insert(
                $table,
                array(
                    'email'         => $email,
                    'session_token' => $token,
                    'consent'       => $consent ? 1 : 0,
                    'status'        => 'captured',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ),
                array('%s', '%s', '%d', '%s', '%s', '%s')
            );

            if (false === $inserted) {
                wp_send_json_error(array(
                    'message' => __('Could not save the email right now.', 'giga-checkout-optimizer'),
                ), 500);
            }
        }

        wp_send_json_success(array(
            'message' => __('Email saved.', 'giga-checkout-optimizer'),
        ));
    }

    /**
     * Get a stable session token for capture records.
     *
     * @return string
     */
    private static function get_session_token() {
        if (function_exists('WC') && WC() && WC()->session) {
            $customer_id = WC()->session->get_customer_id();

            if (!empty($customer_id)) {
                return hash('sha256', 'wc-session|' . $customer_id);
            }
        }

        if (is_user_logged_in()) {
            return hash('sha256', 'user|' . get_current_user_id());
        }

        return self::get_guest_session_token();
    }

    /**
     * Get or create an anonymous session token without relying on IP address data.
     *
     * @return string
     */
    private static function get_guest_session_token() {
        if (Giga_CO_Security::has_cookie_value(self::GUEST_SESSION_COOKIE)) {
            $token = Giga_CO_Security::get_cookie_value(self::GUEST_SESSION_COOKIE, 'text', '');

            if (self::is_valid_guest_session_token($token)) {
                return strtolower($token);
            }
        }

        $token = hash('sha256', wp_generate_uuid4() . '|' . wp_rand());

        if (!headers_sent()) {
            if (function_exists('wc_setcookie')) {
                wc_setcookie(self::GUEST_SESSION_COOKIE, $token, time() + MONTH_IN_SECONDS, is_ssl(), true);
            } else {
                setcookie(
                    self::GUEST_SESSION_COOKIE,
                    $token,
                    time() + MONTH_IN_SECONDS,
                    defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
                    defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '',
                    is_ssl(),
                    true
                );
            }
        }

        Giga_CO_Security::set_runtime_cookie_value(self::GUEST_SESSION_COOKIE, $token);

        return $token;
    }

    /**
     * Validate the guest session token format.
     *
     * @param string $token Candidate token.
     * @return bool
     */
    private static function is_valid_guest_session_token($token) {
        return is_string($token) && 64 === strlen($token) && ctype_xdigit($token);
    }
}
