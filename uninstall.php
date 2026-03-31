<?php
/**
 * Giga Checkout Optimizer - Uninstall Script
 *
 * Handles plugin uninstallation.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Remove current and legacy options from earlier development builds.
$options = array(
    'giga_co_version',
    'giga_co_preset',
    'giga_co_fields_enabled',
    'giga_co_trust_badges_enabled',
    'giga_co_multistep_enabled',
    'giga_co_email_capture_enabled',
    'giga_co_email_capture_position',
    'giga_co_email_capture_consent_enabled',
    'giga_co_phone_field_required',
    'giga_co_order_notes_enabled',
    'giga_co_trust_badges',
    'giga_co_trust_badge_style',
    'giga_co_multistep_steps',
    'giga_co_fields_to_remove',
    'giga_co_field_config',
    'giga_co_fields_to_add',
    'giga_co_field_order',
    'giga_co_analytics_enabled',
    'giga_co_ab_testing_enabled',
    'giga_co_db_version',
);

foreach ($options as $option) {
    delete_option($option);
}

// Remove custom database tables from older builds.
global $wpdb;

$tables = array(
    $wpdb->prefix . 'giga_co_events',
    $wpdb->prefix . 'giga_co_abandoned_emails',
);

foreach ($tables as $table) {
    $wpdb->query('DROP TABLE IF EXISTS `' . esc_sql($table) . '`');
}

// Clear current and legacy transients.
$transients = array(
    'giga_co_activated',
    'giga_co_deactivated',
    'giga_co_checkout_fields',
    'giga_co_trust_badges_cache',
    'giga_co_multistep_config',
    'giga_co_presets_cache',
);

foreach ($transients as $transient) {
    delete_transient($transient);
}

// Clear legacy scheduled events from earlier development builds.
wp_clear_scheduled_hook('giga_co_cleanup_abandoned_carts');
wp_clear_scheduled_hook('giga_co_send_recovery_emails');

// Leave order meta intact so historical orders stay consistent after uninstall.
