<?php
/**
 * Giga Checkout Optimizer - Admin Class
 *
 * Handles admin menu and dashboard functionality.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Giga_CO_Admin
 */
class Giga_CO_Admin {

    /**
     * Single instance of the class.
     *
     * @var Giga_CO_Admin|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @return Giga_CO_Admin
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
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_notices', array($this, 'display_admin_notices'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Add admin menu.
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Giga Checkout Optimizer', 'giga-checkout-optimizer'),
            __('Giga Checkout Optimizer', 'giga-checkout-optimizer'),
            'manage_woocommerce',
            'giga-checkout-optimizer',
            array(__CLASS__, 'render_admin_page'),
            'dashicons-cart',
            56
        );

        add_submenu_page(
            'giga-checkout-optimizer',
            __('Settings', 'giga-checkout-optimizer'),
            __('Settings', 'giga-checkout-optimizer'),
            'manage_woocommerce',
            'giga-checkout-optimizer-settings',
            array('Giga_CO_Settings', 'render_settings_page')
        );
    }

    /**
     * Display admin notices.
     */
    public function display_admin_notices() {
        if (get_transient('giga_co_activated')) {
            delete_transient('giga_co_activated');
            echo '<div class="notice notice-success is-dismissible giga-co-notice">';
            echo '<p>' . esc_html__('Giga Checkout Optimizer activated successfully!', 'giga-checkout-optimizer') . '</p>';
            echo '<p><a href="' . esc_url(admin_url('admin.php?page=giga-checkout-optimizer-settings')) . '" class="button">' . esc_html__('Configure Settings', 'giga-checkout-optimizer') . '</a></p>';
            echo '</div>';
        }

        if (get_transient('giga_co_deactivated')) {
            delete_transient('giga_co_deactivated');
            echo '<div class="notice notice-info is-dismissible giga-co-notice">';
            echo '<p>' . esc_html__('Giga Checkout Optimizer deactivated.', 'giga-checkout-optimizer') . '</p>';
            echo '</div>';
        }

        if (!class_exists('WooCommerce')) {
            echo '<div class="notice notice-error is-dismissible giga-co-notice">';
            echo '<p>' . esc_html__('Giga Checkout Optimizer requires WooCommerce to be installed and active.', 'giga-checkout-optimizer') . '</p>';
            echo '</div>';
        }
    }

    /**
     * Enqueue admin assets.
     */
    public function enqueue_admin_assets() {
        $screen = get_current_screen();

        if (!$screen || false === strpos($screen->id, 'giga-checkout-optimizer')) {
            return;
        }

        wp_enqueue_style(
            'giga-co-admin',
            GIGA_CO_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            GIGA_CO_VERSION
        );

        wp_enqueue_script(
            'giga-co-admin',
            GIGA_CO_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            GIGA_CO_VERSION,
            true
        );

        wp_localize_script('giga-co-admin', 'giga_co_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'preset_nonce' => wp_create_nonce('giga_co_apply_preset'),
            'strings' => array(
                'apply_preset' => __('Apply Preset', 'giga-checkout-optimizer'),
                'applying_preset' => __('Applying Preset...', 'giga-checkout-optimizer'),
                'settings_saved' => __('Settings saved successfully.', 'giga-checkout-optimizer'),
                'reset_form' => __('Reset Form', 'giga-checkout-optimizer'),
                'confirm_reset' => __('Reset the unsaved form changes?', 'giga-checkout-optimizer'),
                'dirty_state' => __('Unsaved changes', 'giga-checkout-optimizer'),
                'clean_state' => __('All changes saved', 'giga-checkout-optimizer'),
                'saving_state' => __('Saving changes...', 'giga-checkout-optimizer'),
                'ajax_error' => __('Something went wrong. Please try again.', 'giga-checkout-optimizer'),
            ),
        ));
    }

    /**
     * Render the admin dashboard page.
     */
    public static function render_admin_page() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have permission to access this page.', 'giga-checkout-optimizer'));
        }

        $current_preset       = Giga_CO_Presets::get_current_preset();
        $preset               = Giga_CO_Presets::get_preset($current_preset);
        $enabled_features     = self::get_enabled_feature_labels();
        $enabled_badges_count = Giga_CO_Trust_Badges::get_enabled_count();
        $removed_fields_count = self::get_removed_fields_count();
        $checkout_url         = self::get_checkout_url();
        $email_mode           = ('step1' === Giga_CO_Email_Capture::get_position())
            ? __('Early emphasis', 'giga-checkout-optimizer')
            : __('Default WooCommerce position', 'giga-checkout-optimizer');
        $phone_mode           = get_option('giga_co_phone_field_required', true)
            ? __('Phone is required', 'giga-checkout-optimizer')
            : __('Phone is optional', 'giga-checkout-optimizer');
        $order_notes_mode     = get_option('giga_co_order_notes_enabled', true)
            ? __('Order notes shown', 'giga-checkout-optimizer')
            : __('Order notes hidden', 'giga-checkout-optimizer');
        $woo_version          = (function_exists('WC') && WC()) ? WC()->version : __('Unavailable', 'giga-checkout-optimizer');
        ?>
        <div class="wrap giga-co-admin-wrap">
            <section class="giga-co-page-hero">
                <div class="giga-co-page-hero-copy">
                    <span class="giga-co-eyebrow"><?php echo esc_html__('WooCommerce Checkout Control Center', 'giga-checkout-optimizer'); ?></span>
                    <h1><?php echo esc_html__('Giga Checkout Optimizer', 'giga-checkout-optimizer'); ?></h1>
                    <p><?php echo esc_html__('Clean up friction points, tune reassurance signals, and keep the checkout experience intentional without turning your store into a settings maze.', 'giga-checkout-optimizer'); ?></p>
                    <div class="giga-co-stat-pills">
                        <span class="giga-co-stat-pill"><strong><?php echo esc_html(count($enabled_features)); ?></strong><?php echo esc_html__(' core modules active', 'giga-checkout-optimizer'); ?></span>
                        <span class="giga-co-stat-pill"><strong><?php echo esc_html($removed_fields_count); ?></strong><?php echo esc_html__(' fields hidden', 'giga-checkout-optimizer'); ?></span>
                        <span class="giga-co-stat-pill"><strong><?php echo esc_html($enabled_badges_count); ?></strong><?php echo esc_html__(' trust badges live', 'giga-checkout-optimizer'); ?></span>
                    </div>
                </div>
                <div class="giga-co-hero-actions">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=giga-checkout-optimizer-settings')); ?>" class="button button-primary"><?php echo esc_html__('Open Settings', 'giga-checkout-optimizer'); ?></a>
                    <a href="<?php echo esc_url($checkout_url); ?>" class="button" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Preview Checkout', 'giga-checkout-optimizer'); ?></a>
                </div>
            </section>

            <div class="giga-co-dashboard-grid">
                <section class="giga-co-card giga-co-card-highlight">
                    <div class="giga-co-card-header">
                        <h2><?php echo esc_html__('Current Strategy', 'giga-checkout-optimizer'); ?></h2>
                        <span class="giga-co-status-pill giga-co-status-pill-live"><?php echo esc_html($preset ? $preset['name'] : __('Custom', 'giga-checkout-optimizer')); ?></span>
                    </div>
                    <p class="giga-co-lead-copy"><?php echo esc_html($preset ? $preset['description'] : __('Your store is using a custom combination of settings beyond the stock presets.', 'giga-checkout-optimizer')); ?></p>
                    <ul class="giga-co-detail-list">
                        <li><strong><?php echo esc_html__('Email flow:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html($email_mode); ?></li>
                        <li><strong><?php echo esc_html__('Phone field:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html($phone_mode); ?></li>
                        <li><strong><?php echo esc_html__('Order notes:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html($order_notes_mode); ?></li>
                    </ul>
                </section>

                <section class="giga-co-card">
                    <div class="giga-co-card-header">
                        <h2><?php echo esc_html__('Store Snapshot', 'giga-checkout-optimizer'); ?></h2>
                    </div>
                    <div class="giga-co-metric-grid">
                        <div class="giga-co-metric-box">
                            <span class="giga-co-metric-value"><?php echo esc_html(GIGA_CO_VERSION); ?></span>
                            <span class="giga-co-metric-label"><?php echo esc_html__('Plugin Version', 'giga-checkout-optimizer'); ?></span>
                        </div>
                        <div class="giga-co-metric-box">
                            <span class="giga-co-metric-value"><?php echo esc_html($woo_version); ?></span>
                            <span class="giga-co-metric-label"><?php echo esc_html__('WooCommerce', 'giga-checkout-optimizer'); ?></span>
                        </div>
                        <div class="giga-co-metric-box">
                            <span class="giga-co-metric-value"><?php echo esc_html($enabled_badges_count); ?></span>
                            <span class="giga-co-metric-label"><?php echo esc_html__('Enabled Badges', 'giga-checkout-optimizer'); ?></span>
                        </div>
                        <div class="giga-co-metric-box">
                            <span class="giga-co-metric-value"><?php echo esc_html($removed_fields_count); ?></span>
                            <span class="giga-co-metric-label"><?php echo esc_html__('Hidden Fields', 'giga-checkout-optimizer'); ?></span>
                        </div>
                    </div>
                </section>

                <section class="giga-co-card">
                    <div class="giga-co-card-header">
                        <h2><?php echo esc_html__('Modules', 'giga-checkout-optimizer'); ?></h2>
                    </div>
                    <div class="giga-co-status-list">
                        <?php foreach (self::get_module_status_rows() as $row) : ?>
                            <div class="giga-co-status-row">
                                <div>
                                    <strong><?php echo esc_html($row['label']); ?></strong>
                                    <p><?php echo esc_html($row['description']); ?></p>
                                </div>
                                <span class="giga-co-status-pill <?php echo $row['enabled'] ? 'giga-co-status-pill-live' : 'giga-co-status-pill-muted'; ?>">
                                    <?php echo esc_html($row['enabled'] ? __('On', 'giga-checkout-optimizer') : __('Off', 'giga-checkout-optimizer')); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="giga-co-card">
                    <div class="giga-co-card-header">
                        <h2><?php echo esc_html__('Next Steps', 'giga-checkout-optimizer'); ?></h2>
                    </div>
                    <ul class="giga-co-action-list">
                        <li><a href="<?php echo esc_url(admin_url('admin.php?page=giga-checkout-optimizer-settings#presets')); ?>"><?php echo esc_html__('Compare presets and switch strategy', 'giga-checkout-optimizer'); ?></a></li>
                        <li><a href="<?php echo esc_url(admin_url('admin.php?page=giga-checkout-optimizer-settings#fields')); ?>"><?php echo esc_html__('Trim secondary billing and shipping fields', 'giga-checkout-optimizer'); ?></a></li>
                        <li><a href="<?php echo esc_url(admin_url('admin.php?page=giga-checkout-optimizer-settings#trust-badges')); ?>"><?php echo esc_html__('Rewrite badge copy and adjust positions', 'giga-checkout-optimizer'); ?></a></li>
                    </ul>
                </section>
            </div>
        </div>
        <?php
    }

    /**
     * Get enabled feature labels.
     *
     * @return array
     */
    private static function get_enabled_feature_labels() {
        $labels = array();

        if (get_option('giga_co_fields_enabled', true)) {
            $labels[] = __('Field Cleanup', 'giga-checkout-optimizer');
        }

        if (get_option('giga_co_trust_badges_enabled', true)) {
            $labels[] = __('Trust Badges', 'giga-checkout-optimizer');
        }

        if (get_option('giga_co_email_capture_enabled', true)) {
            $labels[] = __('Email Emphasis', 'giga-checkout-optimizer');
        }

        return $labels;
    }

    /**
     * Get module status rows for the dashboard.
     *
     * @return array
     */
    private static function get_module_status_rows() {
        return array(
            array(
                'label' => __('Field Cleanup', 'giga-checkout-optimizer'),
                'description' => __('Hide lower-value checkout fields and keep the form tighter.', 'giga-checkout-optimizer'),
                'enabled' => (bool) get_option('giga_co_fields_enabled', true),
            ),
            array(
                'label' => __('Trust Badges', 'giga-checkout-optimizer'),
                'description' => __('Show reassurance messaging above or below the customer details area.', 'giga-checkout-optimizer'),
                'enabled' => (bool) get_option('giga_co_trust_badges_enabled', true),
            ),
            array(
                'label' => __('Email Emphasis', 'giga-checkout-optimizer'),
                'description' => __('Pull the email field forward and reinforce order communication.', 'giga-checkout-optimizer'),
                'enabled' => (bool) get_option('giga_co_email_capture_enabled', true),
            ),
            array(
                'label' => __('Phone Requirement', 'giga-checkout-optimizer'),
                'description' => __('Control whether billing phone remains mandatory during checkout.', 'giga-checkout-optimizer'),
                'enabled' => (bool) get_option('giga_co_phone_field_required', true),
            ),
            array(
                'label' => __('Order Notes', 'giga-checkout-optimizer'),
                'description' => __('Keep or hide the optional order notes area to reduce visual weight.', 'giga-checkout-optimizer'),
                'enabled' => (bool) get_option('giga_co_order_notes_enabled', true),
            ),
        );
    }

    /**
     * Count hidden checkout fields.
     *
     * @return int
     */
    private static function get_removed_fields_count() {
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
