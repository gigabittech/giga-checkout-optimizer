<?php
/**
 * Giga Checkout Optimizer - Settings Class
 *
 * Handles plugin settings page and configuration.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Settings
 */
class Giga_CO_Settings {

    /**
     * Single instance of the class.
     *
     * @var Giga_CO_Settings|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Giga_CO_Settings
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
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_settings_save'));
    }

    /**
     * Register settings.
     */
    public function register_settings() {
        register_setting('giga_co_settings', 'giga_co_preset', array(
            'type' => 'string',
            'sanitize_callback' => array('Giga_CO_Security', 'sanitize_input'),
        ));

        register_setting('giga_co_settings', 'giga_co_fields_enabled', array(
            'type' => 'boolean',
            'sanitize_callback' => array('Giga_CO_Security', 'sanitize_input'),
        ));

        register_setting('giga_co_settings', 'giga_co_trust_badges_enabled', array(
            'type' => 'boolean',
            'sanitize_callback' => array('Giga_CO_Security', 'sanitize_input'),
        ));

        register_setting('giga_co_settings', 'giga_co_email_capture_enabled', array(
            'type' => 'boolean',
            'sanitize_callback' => array('Giga_CO_Security', 'sanitize_input'),
        ));

        register_setting('giga_co_settings', 'giga_co_email_capture_position', array(
            'type' => 'string',
            'sanitize_callback' => array('Giga_CO_Security', 'sanitize_input'),
        ));

        register_setting('giga_co_settings', 'giga_co_phone_field_required', array(
            'type' => 'boolean',
            'sanitize_callback' => array('Giga_CO_Security', 'sanitize_input'),
        ));

        register_setting('giga_co_settings', 'giga_co_order_notes_enabled', array(
            'type' => 'boolean',
            'sanitize_callback' => array('Giga_CO_Security', 'sanitize_input'),
        ));

        register_setting('giga_co_settings', 'giga_co_trust_badges', array(
            'type' => 'array',
            'sanitize_callback' => array('Giga_CO_Security', 'sanitize_settings'),
        ));

        register_setting('giga_co_settings', 'giga_co_fields_to_remove', array(
            'type' => 'array',
            'sanitize_callback' => array('Giga_CO_Security', 'sanitize_settings'),
        ));
    }

    /**
     * Handle settings save.
     */
    public function handle_settings_save() {
        if (!isset($_POST['giga_co_save_settings'])) {
            return;
        }

        if (!isset($_POST['giga_co_nonce']) || !Giga_CO_Security::verify_nonce(wp_unslash($_POST['giga_co_nonce']), 'giga_co_save_settings')) {
            wp_die(__('Security check failed.', 'giga-checkout-optimizer'));
        }

        if (!Giga_CO_Security::verify_capability()) {
            wp_die(__('You do not have permission to save settings.', 'giga-checkout-optimizer'));
        }

        $this->save_general_settings();
        $this->save_field_settings();
        $this->save_trust_badge_settings();
        update_option('giga_co_preset', 'custom');

        $redirect_url = add_query_arg(
            'settings-updated',
            'true',
            admin_url('admin.php?page=giga-checkout-optimizer-settings')
        );
        wp_safe_redirect($redirect_url);
        exit;
    }

    /**
     * Render settings page.
     */
    public static function render_settings_page() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have permission to access this page.', 'giga-checkout-optimizer'));
        }

        $current_preset       = Giga_CO_Presets::get_current_preset();
        $preset               = Giga_CO_Presets::get_preset($current_preset);
        $enabled_features     = self::get_enabled_feature_count();
        $removed_fields_count = self::get_removed_field_count();
        $enabled_badges_count = Giga_CO_Trust_Badges::get_enabled_count();
        $checkout_url         = self::get_checkout_url();
        ?>
        <div class="wrap giga-co-settings-wrap">
            <section class="giga-co-page-hero giga-co-page-hero-settings">
                <div class="giga-co-page-hero-copy">
                    <span class="giga-co-eyebrow"><?php echo esc_html__('Checkout Settings Studio', 'giga-checkout-optimizer'); ?></span>
                    <h1><?php echo esc_html__('Tune Your Checkout Experience', 'giga-checkout-optimizer'); ?></h1>
                    <p><?php echo esc_html__('Mix presets, remove friction-heavy fields, and shape reassurance messaging without touching template files.', 'giga-checkout-optimizer'); ?></p>
                    <div class="giga-co-stat-pills">
                        <span class="giga-co-stat-pill"><strong data-giga-co-feature-count><?php echo esc_html($enabled_features); ?></strong><?php echo esc_html__(' modules active', 'giga-checkout-optimizer'); ?></span>
                        <span class="giga-co-stat-pill"><strong data-giga-co-removed-count><?php echo esc_html($removed_fields_count); ?></strong><?php echo esc_html__(' fields hidden', 'giga-checkout-optimizer'); ?></span>
                        <span class="giga-co-stat-pill"><strong data-giga-co-badge-count><?php echo esc_html($enabled_badges_count); ?></strong><?php echo esc_html__(' badges enabled', 'giga-checkout-optimizer'); ?></span>
                    </div>
                </div>
                <div class="giga-co-hero-actions">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=giga-checkout-optimizer')); ?>" class="button"><?php echo esc_html__('Back to Dashboard', 'giga-checkout-optimizer'); ?></a>
                    <a href="<?php echo esc_url($checkout_url); ?>" class="button button-primary" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Preview Checkout', 'giga-checkout-optimizer'); ?></a>
                </div>
            </section>

            <?php if (isset($_GET['settings-updated']) && 'true' === sanitize_text_field(wp_unslash($_GET['settings-updated']))) : ?>
                <div class="notice notice-success is-dismissible giga-co-notice">
                    <p><?php echo esc_html__('Settings saved successfully.', 'giga-checkout-optimizer'); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="" id="giga-co-settings-form">
                <?php wp_nonce_field('giga_co_save_settings', 'giga_co_nonce'); ?>
                <input type="hidden" name="giga_co_save_settings" value="1">

                <div class="giga-co-settings-shell">
                    <div class="giga-co-settings-main">
                        <div class="giga-co-settings-tabs">
                            <nav class="nav-tab-wrapper">
                                <a href="#general" class="nav-tab nav-tab-active" data-tab="general"><?php echo esc_html__('General', 'giga-checkout-optimizer'); ?></a>
                                <a href="#presets" class="nav-tab" data-tab="presets"><?php echo esc_html__('Presets', 'giga-checkout-optimizer'); ?></a>
                                <a href="#fields" class="nav-tab" data-tab="fields"><?php echo esc_html__('Fields', 'giga-checkout-optimizer'); ?></a>
                                <a href="#trust-badges" class="nav-tab" data-tab="trust-badges"><?php echo esc_html__('Trust Badges', 'giga-checkout-optimizer'); ?></a>
                            </nav>
                            <span class="giga-co-save-state" data-giga-co-save-state><?php echo esc_html__('All changes saved', 'giga-checkout-optimizer'); ?></span>
                        </div>

                        <div class="giga-co-settings-content">
                            <?php self::render_general_settings(); ?>
                            <?php self::render_presets_settings(); ?>
                            <?php self::render_fields_settings(); ?>
                            <?php self::render_trust_badges_settings(); ?>
                        </div>

                        <p class="submit giga-co-submit-bar">
                            <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo esc_attr__('Save Settings', 'giga-checkout-optimizer'); ?>">
                            <button type="reset" class="button" id="giga-co-reset-settings"><?php echo esc_html__('Reset Form', 'giga-checkout-optimizer'); ?></button>
                        </p>
                    </div>

                    <aside class="giga-co-settings-sidebar">
                        <section class="giga-co-card giga-co-summary-card">
                            <div class="giga-co-card-header">
                                <h2><?php echo esc_html__('Current Summary', 'giga-checkout-optimizer'); ?></h2>
                                <span class="giga-co-status-pill giga-co-status-pill-live"><?php echo esc_html($preset ? $preset['name'] : __('Custom', 'giga-checkout-optimizer')); ?></span>
                            </div>
                            <ul class="giga-co-detail-list">
                                <li><strong><?php echo esc_html__('Email flow:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html('step1' === get_option('giga_co_email_capture_position', 'step1') ? __('Early emphasis', 'giga-checkout-optimizer') : __('Default position', 'giga-checkout-optimizer')); ?></li>
                                <li><strong><?php echo esc_html__('Phone field:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html(get_option('giga_co_phone_field_required', true) ? __('Required', 'giga-checkout-optimizer') : __('Optional', 'giga-checkout-optimizer')); ?></li>
                                <li><strong><?php echo esc_html__('Order notes:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html(get_option('giga_co_order_notes_enabled', true) ? __('Visible', 'giga-checkout-optimizer') : __('Hidden', 'giga-checkout-optimizer')); ?></li>
                            </ul>
                        </section>

                        <section class="giga-co-card">
                            <div class="giga-co-card-header">
                                <h2><?php echo esc_html__('What Changes on Checkout', 'giga-checkout-optimizer'); ?></h2>
                            </div>
                            <ul class="giga-co-action-list giga-co-action-list-static">
                                <li><?php echo esc_html__('Trim away lower-value fields that slow the form down.', 'giga-checkout-optimizer'); ?></li>
                                <li><?php echo esc_html__('Move reassurance messaging closer to the place customers hesitate.', 'giga-checkout-optimizer'); ?></li>
                                <li><?php echo esc_html__('Control how early the email field is emphasized for order updates and receipts.', 'giga-checkout-optimizer'); ?></li>
                            </ul>
                        </section>
                    </aside>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * Render general settings.
     */
    private static function render_general_settings() {
        ?>
        <section id="general" class="giga-co-settings-panel active">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('General Controls', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Switch major modules on or off and tune the checkout details most likely to affect completion rate.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <div class="giga-co-toggle-grid">
                <?php
                self::render_feature_toggle(
                    'giga_co_fields_enabled',
                    __('Field Cleanup', 'giga-checkout-optimizer'),
                    __('Remove secondary checkout fields and tighten the form structure.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_fields_enabled', true)
                );
                self::render_feature_toggle(
                    'giga_co_trust_badges_enabled',
                    __('Trust Badges', 'giga-checkout-optimizer'),
                    __('Show reassurance signals around the checkout form.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_trust_badges_enabled', true)
                );
                self::render_feature_toggle(
                    'giga_co_email_capture_enabled',
                    __('Email Emphasis', 'giga-checkout-optimizer'),
                    __('Highlight the billing email field and reinforce order communication.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_email_capture_enabled', true)
                );
                ?>
            </div>

            <div class="giga-co-settings-card">
                <div class="giga-co-card-header">
                    <h3><?php echo esc_html__('Checkout Flow Tuning', 'giga-checkout-optimizer'); ?></h3>
                </div>
                <div class="giga-co-control-grid">
                    <label class="giga-co-control-card">
                        <span class="giga-co-control-copy">
                            <strong><?php echo esc_html__('Email placement', 'giga-checkout-optimizer'); ?></strong>
                            <small><?php echo esc_html__('Choose whether the email field should be pulled forward or left in the usual order.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                        <select name="giga_co_email_capture_position">
                            <?php $email_capture_position = get_option('giga_co_email_capture_position', 'step1'); ?>
                            <option value="step1" <?php selected($email_capture_position, 'step1'); ?>><?php echo esc_html__('Earlier in checkout', 'giga-checkout-optimizer'); ?></option>
                            <option value="step2" <?php selected($email_capture_position, 'step2'); ?>><?php echo esc_html__('Default WooCommerce position', 'giga-checkout-optimizer'); ?></option>
                        </select>
                    </label>

                    <label class="giga-co-control-card giga-co-control-card-checkbox">
                        <input type="checkbox" name="giga_co_phone_field_required" value="1" <?php checked(get_option('giga_co_phone_field_required', true), 1); ?>>
                        <span class="giga-co-control-copy">
                            <strong><?php echo esc_html__('Require billing phone', 'giga-checkout-optimizer'); ?></strong>
                            <small><?php echo esc_html__('Turn this off to make the phone field optional for stores that do not need it.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                    </label>

                    <label class="giga-co-control-card giga-co-control-card-checkbox">
                        <input type="checkbox" name="giga_co_order_notes_enabled" value="1" <?php checked(get_option('giga_co_order_notes_enabled', true), 1); ?>>
                        <span class="giga-co-control-copy">
                            <strong><?php echo esc_html__('Show order notes', 'giga-checkout-optimizer'); ?></strong>
                            <small><?php echo esc_html__('Hide the optional order notes textarea to reduce clutter for simpler stores.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                    </label>
                </div>
            </div>
        </section>
        <?php
    }

    /**
     * Render presets settings.
     */
    private static function render_presets_settings() {
        $presets        = Giga_CO_Presets::get_presets();
        $current_preset = Giga_CO_Presets::get_current_preset();
        ?>
        <section id="presets" class="giga-co-settings-panel">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('Quick Setup Presets', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Start with a preset, then fine tune the store-specific details in the other tabs.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <div class="giga-co-presets-grid">
                <?php foreach ($presets as $preset_id => $preset) : ?>
                    <?php $preview = Giga_CO_Presets::get_preset_preview($preset_id); ?>
                    <article class="giga-co-preset-card <?php echo $preset_id === $current_preset ? 'active' : ''; ?>" data-preset="<?php echo esc_attr($preset_id); ?>">
                        <div class="giga-co-preset-icon"><?php echo self::get_preset_icon($preset_id); ?></div>
                        <div class="giga-co-preset-content">
                            <div class="giga-co-card-header">
                                <h3><?php echo esc_html($preset['name']); ?></h3>
                                <?php if ($preset_id === $current_preset) : ?>
                                    <span class="giga-co-status-pill giga-co-status-pill-live"><?php echo esc_html__('Current', 'giga-checkout-optimizer'); ?></span>
                                <?php endif; ?>
                            </div>
                            <p><?php echo esc_html($preset['description']); ?></p>
                            <div class="giga-co-preset-meta">
                                <span><?php echo esc_html(count($preview['fields_removed'])); ?> <?php echo esc_html__('fields cleaned', 'giga-checkout-optimizer'); ?></span>
                                <span><?php echo esc_html(count($preview['trust_badges'])); ?> <?php echo esc_html__('badges enabled', 'giga-checkout-optimizer'); ?></span>
                                <span><?php echo esc_html($preview['phone_field_required'] ? __('Phone required', 'giga-checkout-optimizer') : __('Phone optional', 'giga-checkout-optimizer')); ?></span>
                            </div>
                            <button type="button" class="button giga-co-apply-preset" data-preset="<?php echo esc_attr($preset_id); ?>"><?php echo esc_html__('Apply Preset', 'giga-checkout-optimizer'); ?></button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    /**
     * Render fields settings.
     */
    private static function render_fields_settings() {
        $available_billing_fields  = Giga_CO_Fields::get_available_billing_fields();
        $available_shipping_fields = Giga_CO_Fields::get_available_shipping_fields();
        $fields_to_remove          = Giga_CO_Fields::get_normalized_fields_to_remove();
        ?>
        <section id="fields" class="giga-co-settings-panel">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('Field Cleanup', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Hide non-essential fields that tend to add visual weight without helping most transactions.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <div class="giga-co-two-column-grid">
                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <h3><?php echo esc_html__('Billing Fields', 'giga-checkout-optimizer'); ?></h3>
                    </div>
                    <div class="giga-co-checklist-grid">
                        <?php foreach ($available_billing_fields as $field_key => $field_name) : ?>
                            <label class="giga-co-check-item">
                                <input type="checkbox" data-giga-co-remove-toggle name="giga_co_fields_to_remove[<?php echo esc_attr($field_key); ?>]" value="1" <?php checked(isset($fields_to_remove[$field_key]) && $fields_to_remove[$field_key], 1); ?>>
                                <span><?php echo esc_html($field_name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <h3><?php echo esc_html__('Shipping Fields', 'giga-checkout-optimizer'); ?></h3>
                    </div>
                    <div class="giga-co-checklist-grid">
                        <?php foreach ($available_shipping_fields as $field_key => $field_name) : ?>
                            <label class="giga-co-check-item">
                                <input type="checkbox" data-giga-co-remove-toggle name="giga_co_fields_to_remove[<?php echo esc_attr($field_key); ?>]" value="1" <?php checked(isset($fields_to_remove[$field_key]) && $fields_to_remove[$field_key], 1); ?>>
                                <span><?php echo esc_html($field_name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>
        </section>
        <?php
    }

    /**
     * Render trust badges settings.
     */
    private static function render_trust_badges_settings() {
        $trust_badges   = Giga_CO_Trust_Badges::get_trust_badges();
        $saved_badges   = Giga_CO_Trust_Badges::get_normalized_badge_settings();
        $positions      = Giga_CO_Trust_Badges::get_positions();
        ?>
        <section id="trust-badges" class="giga-co-settings-panel">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('Trust Badge Messaging', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Turn individual badges on or off, rewrite the copy, and decide whether each badge should appear above or below the billing area.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <div class="giga-co-badge-grid">
                <?php foreach ($trust_badges as $badge_id => $badge) : ?>
                    <?php
                    $badge_settings = isset($saved_badges[$badge_id]) && is_array($saved_badges[$badge_id]) ? $saved_badges[$badge_id] : array();
                    $enabled        = array_key_exists($badge_id, $saved_badges) ? !empty($badge_settings['enabled']) : true;
                    $text           = !empty($badge_settings['text']) ? $badge_settings['text'] : $badge['text'];
                    $position       = !empty($badge_settings['position']) ? $badge_settings['position'] : $badge['position'];
                    ?>
                    <article class="giga-co-badge-card">
                        <label class="giga-co-badge-toggle">
                            <input type="checkbox" data-giga-co-badge-toggle name="giga_co_trust_badges[<?php echo esc_attr($badge_id); ?>][enabled]" value="1" <?php checked($enabled, true); ?>>
                            <span>
                                <strong><?php echo esc_html($badge['name']); ?></strong>
                                <small><?php echo esc_html__('Shown to customers during checkout.', 'giga-checkout-optimizer'); ?></small>
                            </span>
                        </label>
                        <label class="giga-co-field-inline">
                            <span><?php echo esc_html__('Badge text', 'giga-checkout-optimizer'); ?></span>
                            <input type="text" name="giga_co_trust_badges[<?php echo esc_attr($badge_id); ?>][text]" value="<?php echo esc_attr($text); ?>">
                        </label>
                        <label class="giga-co-field-inline">
                            <span><?php echo esc_html__('Position', 'giga-checkout-optimizer'); ?></span>
                            <select name="giga_co_trust_badges[<?php echo esc_attr($badge_id); ?>][position]">
                                <?php foreach ($positions as $position_key => $position_label) : ?>
                                    <option value="<?php echo esc_attr($position_key); ?>" <?php selected($position, $position_key); ?>><?php echo esc_html($position_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    /**
     * Render a feature toggle card.
     *
     * @param string $name        Field name.
     * @param string $title       Card title.
     * @param string $description Card description.
     * @param bool   $enabled     Current state.
     */
    private static function render_feature_toggle($name, $title, $description, $enabled) {
        $enabled_label  = __('Enabled', 'giga-checkout-optimizer');
        $disabled_label = __('Disabled', 'giga-checkout-optimizer');
        ?>
        <label class="giga-co-feature-card <?php echo $enabled ? 'is-enabled' : 'is-disabled'; ?>">
            <input type="checkbox" data-giga-co-feature-toggle name="<?php echo esc_attr($name); ?>" value="1" <?php checked($enabled, true); ?>>
            <span class="giga-co-feature-card-copy">
                <strong><?php echo esc_html($title); ?></strong>
                <small><?php echo esc_html($description); ?></small>
            </span>
            <span
                class="giga-co-feature-card-state"
                data-enabled-label="<?php echo esc_attr($enabled_label); ?>"
                data-disabled-label="<?php echo esc_attr($disabled_label); ?>"
            ><?php echo esc_html($enabled ? $enabled_label : $disabled_label); ?></span>
        </label>
        <?php
    }

    /**
     * Get preset icon markup.
     *
     * @param string $preset_id Preset identifier.
     * @return string
     */
    private static function get_preset_icon($preset_id) {
        $icons = array(
            'minimal' => '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line></svg>',
            'standard' => '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="6" x2="12" y2="12"></line><line x1="12" y1="12" x2="12" y2="18"></line></svg>',
            'maximum' => '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="6" x2="12" y2="12"></line><line x1="12" y1="12" x2="12" y2="18"></line><line x1="6" y1="12" x2="18" y2="12"></line></svg>',
        );

        return isset($icons[$preset_id]) ? $icons[$preset_id] : '';
    }

    /**
     * Save feature toggles and general settings.
     */
    private function save_general_settings() {
        update_option('giga_co_fields_enabled', isset($_POST['giga_co_fields_enabled']));
        update_option('giga_co_trust_badges_enabled', isset($_POST['giga_co_trust_badges_enabled']));
        update_option('giga_co_email_capture_enabled', isset($_POST['giga_co_email_capture_enabled']));
        update_option('giga_co_phone_field_required', isset($_POST['giga_co_phone_field_required']));
        update_option('giga_co_order_notes_enabled', isset($_POST['giga_co_order_notes_enabled']));

        $email_capture_position = isset($_POST['giga_co_email_capture_position'])
            ? sanitize_text_field(wp_unslash($_POST['giga_co_email_capture_position']))
            : 'step1';
        if (!in_array($email_capture_position, array('step1', 'step2'), true)) {
            $email_capture_position = 'step1';
        }

        update_option('giga_co_email_capture_position', $email_capture_position);
    }

    /**
     * Save field removal settings.
     */
    private function save_field_settings() {
        $fields_to_remove = isset($_POST['giga_co_fields_to_remove']) ? (array) wp_unslash($_POST['giga_co_fields_to_remove']) : array();
        update_option('giga_co_fields_to_remove', Giga_CO_Fields::get_normalized_fields_to_remove($fields_to_remove));
    }

    /**
     * Save trust badge settings.
     */
    private function save_trust_badge_settings() {
        $submitted_badges = isset($_POST['giga_co_trust_badges']) ? (array) wp_unslash($_POST['giga_co_trust_badges']) : array();
        $badges           = Giga_CO_Trust_Badges::get_trust_badges();
        $normalized       = array();

        foreach ($badges as $badge_id => $badge) {
            $badge_settings = isset($submitted_badges[$badge_id]) ? (array) $submitted_badges[$badge_id] : array();
            $position       = isset($badge_settings['position'])
                ? sanitize_text_field(wp_unslash($badge_settings['position']))
                : $badge['position'];

            if (!in_array($position, array('top', 'bottom'), true)) {
                $position = $badge['position'];
            }

            $normalized[$badge_id] = array(
                'enabled' => isset($badge_settings['enabled']),
                'text' => isset($badge_settings['text'])
                    ? sanitize_text_field(wp_unslash($badge_settings['text']))
                    : $badge['text'],
                'position' => $position,
            );
        }

        update_option('giga_co_trust_badges', $normalized);
    }

    /**
     * Count enabled feature modules.
     *
     * @return int
     */
    private static function get_enabled_feature_count() {
        $count = 0;

        if (get_option('giga_co_fields_enabled', true)) {
            $count++;
        }

        if (get_option('giga_co_trust_badges_enabled', true)) {
            $count++;
        }

        if (get_option('giga_co_email_capture_enabled', true)) {
            $count++;
        }

        return $count;
    }

    /**
     * Count removed checkout fields.
     *
     * @return int
     */
    private static function get_removed_field_count() {
        return count(array_filter(Giga_CO_Fields::get_normalized_fields_to_remove()));
    }

    /**
     * Get the checkout URL if WooCommerce is available.
     *
     * @return string
     */
    private static function get_checkout_url() {
        if (function_exists('wc_get_checkout_url')) {
            return wc_get_checkout_url();
        }

        return home_url('/checkout/');
    }
}
