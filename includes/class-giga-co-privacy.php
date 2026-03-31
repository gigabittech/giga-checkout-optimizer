<?php
/**
 * Giga Checkout Optimizer - Privacy Integration
 *
 * Registers privacy policy content plus WordPress exporter and eraser support.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Giga_CO_Privacy {

    /**
     * Singleton instance.
     *
     * @var Giga_CO_Privacy|null
     */
    private static $instance = null;

    /**
     * Get the singleton instance.
     *
     * @return Giga_CO_Privacy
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
        add_action('admin_init', array($this, 'add_privacy_policy_content'));
        add_filter('wp_privacy_personal_data_exporters', array($this, 'register_exporter'));
        add_filter('wp_privacy_personal_data_erasers', array($this, 'register_eraser'));
    }

    /**
     * Register suggested privacy policy text.
     */
    public function add_privacy_policy_content() {
        if (!function_exists('wp_add_privacy_policy_content')) {
            return;
        }

        $content  = '<p>' . esc_html__('Giga Checkout Optimizer changes WooCommerce checkout presentation locally on your site. The plugin does not send checkout data to an external service.', 'giga-checkout-optimizer') . '</p>';
        $content .= '<p>' . esc_html__('If you enable the optional save-for-later email feature, the plugin stores the shopper email address only after the shopper explicitly checks the consent box during multi-step checkout. The stored record can include the email address, consent status, an internal hashed session token, and the created/updated timestamps.', 'giga-checkout-optimizer') . '</p>';
        $content .= '<p>' . esc_html__('Store owners can review or erase these saved email records through WordPress personal data export and erasure tools, or by uninstalling the plugin.', 'giga-checkout-optimizer') . '</p>';

        wp_add_privacy_policy_content(
            __('Giga Checkout Optimizer', 'giga-checkout-optimizer'),
            wp_kses_post($content)
        );
    }

    /**
     * Register the exporter callback.
     *
     * @param array $exporters Registered exporters.
     * @return array
     */
    public function register_exporter($exporters) {
        $exporters['giga-checkout-optimizer-email-save'] = array(
            'exporter_friendly_name' => __('Giga Checkout Optimizer Email Saves', 'giga-checkout-optimizer'),
            'callback'               => array($this, 'export_personal_data'),
        );

        return $exporters;
    }

    /**
     * Register the eraser callback.
     *
     * @param array $erasers Registered erasers.
     * @return array
     */
    public function register_eraser($erasers) {
        $erasers['giga-checkout-optimizer-email-save'] = array(
            'eraser_friendly_name' => __('Giga Checkout Optimizer Email Saves', 'giga-checkout-optimizer'),
            'callback'             => array($this, 'erase_personal_data'),
        );

        return $erasers;
    }

    /**
     * Export stored email-save records for a given email address.
     *
     * @param string $email_address Target email address.
     * @param int    $page Export page.
     * @return array
     */
    public function export_personal_data($email_address, $page = 1) {
        global $wpdb;

        $response = array(
            'data' => array(),
            'done' => true,
        );

        if (!$this->has_email_save_table()) {
            return $response;
        }

        $email_address = sanitize_email($email_address);
        $page          = max(1, (int) $page);
        $number        = 250;
        $offset        = ($page - 1) * $number;
        $table         = $wpdb->prefix . 'giga_co_abandoned_emails';

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT email, consent, status, created_at, updated_at
                FROM {$table}
                WHERE email = %s
                ORDER BY id ASC
                LIMIT %d OFFSET %d",
                $email_address,
                $number,
                $offset
            ),
            ARRAY_A
        );

        foreach ($rows as $index => $row) {
            $response['data'][] = array(
                'group_id'    => 'giga-co-email-saves',
                'group_label' => __('Giga Checkout Optimizer Email Saves', 'giga-checkout-optimizer'),
                'item_id'     => 'giga-co-email-save-' . ($offset + $index + 1),
                'data'        => array(
                    array(
                        'name'  => __('Email address', 'giga-checkout-optimizer'),
                        'value' => sanitize_email($row['email']),
                    ),
                    array(
                        'name'  => __('Consent granted', 'giga-checkout-optimizer'),
                        'value' => !empty($row['consent']) ? __('Yes', 'giga-checkout-optimizer') : __('No', 'giga-checkout-optimizer'),
                    ),
                    array(
                        'name'  => __('Status', 'giga-checkout-optimizer'),
                        'value' => sanitize_text_field($row['status']),
                    ),
                    array(
                        'name'  => __('Created at', 'giga-checkout-optimizer'),
                        'value' => sanitize_text_field($row['created_at']),
                    ),
                    array(
                        'name'  => __('Updated at', 'giga-checkout-optimizer'),
                        'value' => sanitize_text_field($row['updated_at']),
                    ),
                ),
            );
        }

        $response['done'] = count($rows) < $number;

        return $response;
    }

    /**
     * Erase stored email-save records for a given email address.
     *
     * @param string $email_address Target email address.
     * @param int    $page Eraser page.
     * @return array
     */
    public function erase_personal_data($email_address, $page = 1) {
        global $wpdb;

        $response = array(
            'items_removed'  => false,
            'items_retained' => false,
            'messages'       => array(),
            'done'           => true,
        );

        if (!$this->has_email_save_table()) {
            return $response;
        }

        $table         = $wpdb->prefix . 'giga_co_abandoned_emails';
        $email_address = sanitize_email($email_address);

        if (!$email_address) {
            return $response;
        }

        $deleted_rows = $wpdb->delete(
            $table,
            array('email' => $email_address),
            array('%s')
        );

        if (false === $deleted_rows) {
            $response['messages'][] = __('Giga Checkout Optimizer could not erase the saved email data.', 'giga-checkout-optimizer');

            return $response;
        }

        $response['items_removed'] = $deleted_rows > 0;

        return $response;
    }

    /**
     * Check whether the optional email-save table exists.
     *
     * @return bool
     */
    private function has_email_save_table() {
        global $wpdb;

        $table = $wpdb->prefix . 'giga_co_abandoned_emails';

        return $table === $wpdb->get_var(
            $wpdb->prepare('SHOW TABLES LIKE %s', $table)
        );
    }
}
