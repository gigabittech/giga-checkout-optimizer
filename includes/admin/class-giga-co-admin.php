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
     * Get the registered admin page map.
     *
     * @return array
     */
    public static function get_page_map() {
        return array(
            'dashboard' => array(
                'slug'       => 'giga-checkout-optimizer',
                'menu_title' => __('Dashboard', 'giga-checkout-optimizer'),
                'submenu_title' => __('Dashboard', 'giga-checkout-optimizer'),
                'page_title' => __('Dashboard', 'giga-checkout-optimizer'),
                'callback'   => array(__CLASS__, 'render_admin_page'),
                'pro'        => false,
            ),
            
            'presets' => array(
                'slug'       => 'giga-checkout-optimizer-presets',
                'menu_title' => __('Optimization Presets', 'giga-checkout-optimizer'),
                'submenu_title' => __('Optimization Presets', 'giga-checkout-optimizer'),
                'page_title' => __('Optimization Presets', 'giga-checkout-optimizer'),
                'callback'   => array('Giga_CO_Settings', 'render_presets_page'),
                'pro'        => false,
            ),
            
            'fields' => array(
                'slug'       => 'giga-checkout-optimizer-fields',
                'menu_title' => __('Field Manager', 'giga-checkout-optimizer'),
                'submenu_title' => __('Field Manager', 'giga-checkout-optimizer'),
                'page_title' => __('Field Manager', 'giga-checkout-optimizer'),
                'callback'   => array('Giga_CO_Settings', 'render_fields_page'),
                'pro'        => false,
            ),
            'design' => array(
                'slug'       => 'giga-checkout-optimizer-design',
                'menu_title' => __('Trust & Design', 'giga-checkout-optimizer'),
                'submenu_title' => __('Trust & Design', 'giga-checkout-optimizer'),
                'page_title' => __('Trust & Design', 'giga-checkout-optimizer'),
                'callback'   => array('Giga_CO_Settings', 'render_design_page'),
                'pro'        => false,
            ),
            'express' => array(
                'slug'       => 'giga-checkout-optimizer-express-payments',
                'menu_title' => __('Express Payments', 'giga-checkout-optimizer'),
                'submenu_title' => __('Express Payments (Pro)', 'giga-checkout-optimizer'),
                'page_title' => __('Express Payments', 'giga-checkout-optimizer'),
                'callback'   => array('Giga_CO_Settings', 'render_express_payments_page'),
                'pro'        => true,
            ),
            'license' => array(
                'slug'       => 'giga-checkout-optimizer-license',
                'menu_title' => __('License Settings', 'giga-checkout-optimizer'),
                'submenu_title' => __('License Settings', 'giga-checkout-optimizer'),
                'page_title' => __('License Settings', 'giga-checkout-optimizer'),
                'callback'   => array('Giga_CO_Settings', 'render_license_page'),
                'pro'        => false,
            ),
        );
    }

    /**
     * Get an admin page URL by key.
     *
     * @param string $page_key Page key.
     * @param array  $args Optional query args.
     * @return string
     */
    public static function get_page_url($page_key, $args = array()) {
        $pages = self::get_page_map();

        if (!isset($pages[$page_key])) {
            $page_key = 'dashboard';
        }

        return add_query_arg(
            $args,
            admin_url('admin.php?page=' . $pages[$page_key]['slug'])
        );
    }

    /**
     * Get an admin page key from a slug.
     *
     * @param string $slug Admin page slug.
     * @return string
     */
    public static function get_page_key_by_slug($slug) {
        foreach (self::get_page_map() as $page_key => $page) {
            if ($page['slug'] === $slug) {
                return $page_key;
            }
        }

        return 'presets';
    }

    /**
     * Get the top-level menu icon.
     *
     * @return string
     */
    private static function get_menu_icon() {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none"><path d="M3 4.2h2.1l1.5 7.1a1 1 0 0 0 1 .8h7.8a1 1 0 0 0 1-.8l1.2-5.4H6.2" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M8.1 14.8a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5Zm6.1 0a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5Z" fill="#ffffff"/><path d="M11.4 2.3 8.8 8h2l-1 3.7L14.4 6h-2.1l1.1-3.7Z" fill="#ffffff"/></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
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
        $pages = self::get_page_map();
        $parent_page = $pages['presets'];

        add_menu_page(
            __('Giga Checkout Optimizer', 'giga-checkout-optimizer'),
            __('Giga Checkout', 'giga-checkout-optimizer'),
            'manage_woocommerce',
            $parent_page['slug'],
            $parent_page['callback'],
            self::get_menu_icon(),
            56
        );

        remove_submenu_page($parent_page['slug'], $parent_page['slug']);

        foreach ($pages as $page) {
            add_submenu_page(
                $parent_page['slug'],
                $page['page_title'],
                !empty($page['submenu_title']) ? $page['submenu_title'] : $page['menu_title'],
                'manage_woocommerce',
                $page['slug'],
                $page['callback']
            );
        }

        $this->normalize_submenu_items($parent_page['slug'], $pages);
    }

    /**
     * Normalize submenu ordering and labels after WordPress injects defaults.
     *
     * @param string $parent_slug Parent menu slug.
     * @param array  $pages Registered page map.
     */
    private function normalize_submenu_items($parent_slug, $pages) {
        global $submenu;

        if (empty($submenu[$parent_slug]) || !is_array($submenu[$parent_slug])) {
            return;
        }

        $normalized = array();

        foreach ($pages as $page) {
            foreach ($submenu[$parent_slug] as $submenu_item) {
                if (!isset($submenu_item[2]) || $submenu_item[2] !== $page['slug']) {
                    continue;
                }

                $submenu_item[0] = !empty($page['submenu_title']) ? $page['submenu_title'] : $page['menu_title'];
                $normalized[]    = $submenu_item;
                break;
            }
        }

        if (!empty($normalized)) {
            $submenu[$parent_slug] = $normalized;
        }
    }

    /**
     * Display admin notices.
     */
    public function display_admin_notices() {
        if (get_transient('giga_co_activated')) {
            delete_transient('giga_co_activated');
            echo '<div class="notice notice-success is-dismissible giga-co-notice">';
            echo '<p>' . esc_html__('Giga Checkout Optimizer activated successfully!', 'giga-checkout-optimizer') . '</p>';
            echo '<p><a href="' . esc_url(self::get_page_url('presets')) . '" class="button">' . esc_html__('Open Quick Start', 'giga-checkout-optimizer') . '</a></p>';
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
            GIGA_CO_ADMIN_URL . 'css/admin.css',
            array(),
            GIGA_CO_VERSION
        );

        wp_enqueue_script(
            'giga-co-admin',
            GIGA_CO_ADMIN_URL . 'js/admin.js',
            array('jquery', 'jquery-ui-sortable'),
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
                'confirm_restore_defaults' => __('Restore all plugin defaults? This will overwrite your saved Giga Checkout Optimizer settings.', 'giga-checkout-optimizer'),
                'dirty_state' => __('Unsaved changes', 'giga-checkout-optimizer'),
                'clean_state' => __('All changes saved', 'giga-checkout-optimizer'),
                'saving_state' => __('Saving changes...', 'giga-checkout-optimizer'),
                'ajax_error' => __('Something went wrong. Please try again.', 'giga-checkout-optimizer'),
                'recovery_active' => __('Active', 'giga-checkout-optimizer'),
                'recovery_live' => __('Live', 'giga-checkout-optimizer'),
                'recovery_configured' => __('Configured', 'giga-checkout-optimizer'),
                'recovery_consent_ready' => __('Consent ready', 'giga-checkout-optimizer'),
                'recovery_off' => __('Off', 'giga-checkout-optimizer'),
                'recovery_not_collecting' => __('Not collecting', 'giga-checkout-optimizer'),
                'recovery_description_active' => __('Guided checkout and opt-in email save are both active, so the recovery prompt can appear without automatic capture.', 'giga-checkout-optimizer'),
                'recovery_description_configured' => __('Opt-in email save is configured, but multi-step checkout is off so the recovery prompt is not currently surfaced.', 'giga-checkout-optimizer'),
                'recovery_description_off' => __('No checkout emails are stored today. The recovery foundation exists, but it is intentionally inactive.', 'giga-checkout-optimizer'),
            ),
        ));
    }

    /**
     * Render the admin dashboard page.
     */
    public static function render_admin_page() {
        if (!Giga_CO_Security::verify_capability('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'giga-checkout-optimizer'));
        }

        $current_preset       = Giga_CO_Presets::get_current_preset();
        $preset               = Giga_CO_Presets::get_preset($current_preset);
        $enabled_features     = self::get_enabled_feature_labels();
        $enabled_badges_count = Giga_CO_Trust_Badges::get_enabled_count();
        $removed_fields_count = self::get_removed_fields_count();
        $checkout_url         = self::get_checkout_url();
        $dashboard_signals    = self::get_dashboard_signals(count($enabled_features), $removed_fields_count, $enabled_badges_count);
        $optimization_score   = self::get_optimization_score($dashboard_signals);
        $priority_actions     = self::get_priority_actions($enabled_badges_count, $removed_fields_count);
        $journey_rows         = self::get_checkout_journey_rows();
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
        $module_rows          = self::get_module_status_rows();
        $health_rows          = self::get_health_status_rows($woo_version);
        $analytics_rows       = self::get_analytics_preview_rows();
        $recovery_signal      = isset($dashboard_signals[3]) ? $dashboard_signals[3] : array(
            'value'       => __('Inactive', 'giga-checkout-optimizer'),
            'description' => __('Recovery is not configured yet.', 'giga-checkout-optimizer'),
        );
        $overview_rows        = array(
            array(
                'label'       => __('Preset in play', 'giga-checkout-optimizer'),
                'value'       => $preset ? $preset['name'] : __('Custom', 'giga-checkout-optimizer'),
                'description' => $preset ? $preset['description'] : __('This store is currently running a custom checkout mix.', 'giga-checkout-optimizer'),
            ),
            array(
                'label'       => __('Recovery posture', 'giga-checkout-optimizer'),
                'value'       => $recovery_signal['value'],
                'description' => $recovery_signal['description'],
            ),
            array(
                'label'       => __('Fields removed', 'giga-checkout-optimizer'),
                'value'       => (string) $removed_fields_count,
                'description' => __('Low-value inputs trimmed out of the current checkout flow.', 'giga-checkout-optimizer'),
            ),
            array(
                'label'       => __('WooCommerce runtime', 'giga-checkout-optimizer'),
                'value'       => class_exists('WooCommerce') ? $woo_version : __('Missing', 'giga-checkout-optimizer'),
                'description' => class_exists('WooCommerce')
                    ? __('The checkout dependency stack is available.', 'giga-checkout-optimizer')
                    : __('WooCommerce must be active for checkout controls to run.', 'giga-checkout-optimizer'),
            ),
        );
        $strategy_rows        = array(
            array(
                'label' => __('Email flow', 'giga-checkout-optimizer'),
                'value' => $email_mode,
            ),
            array(
                'label' => __('Phone field', 'giga-checkout-optimizer'),
                'value' => $phone_mode,
            ),
            array(
                'label' => __('Order notes', 'giga-checkout-optimizer'),
                'value' => $order_notes_mode,
            ),
            array(
                'label' => __('Recovery', 'giga-checkout-optimizer'),
                'value' => $recovery_signal['value'],
            ),
        );
        ?>
        <div class="wrap giga-co-admin-wrap">
            <section class="giga-co-global-notice-stack" id="giga-co-global-notice-stack" hidden>
                <div class="giga-co-global-notice-header">
                    <span class="giga-co-eyebrow giga-co-eyebrow-ink"><?php echo esc_html__('Store Alerts', 'giga-checkout-optimizer'); ?></span>
                    <p><?php echo esc_html__('WordPress, WooCommerce, and other active plugins can surface notices here when the store needs attention.', 'giga-checkout-optimizer'); ?></p>
                </div>
                <div class="giga-co-global-notice-body"></div>
            </section>

            <section class="giga-co-page-hero giga-co-page-hero-dashboard">
                <div class="giga-co-page-hero-copy">
                    <span class="giga-co-eyebrow"><?php echo esc_html__('Checkout Command Center', 'giga-checkout-optimizer'); ?></span>
                    <h1><?php echo esc_html__('Giga Checkout Optimizer', 'giga-checkout-optimizer'); ?></h1>
                    <p><?php echo esc_html__('Run your checkout like a product surface: measure coverage, tighten friction points, and keep the conversion path clear from contact to payment.', 'giga-checkout-optimizer'); ?></p>
                    <div class="giga-co-stat-pills">
                        <span class="giga-co-stat-pill"><strong><?php echo esc_html(count($enabled_features)); ?></strong><?php echo esc_html__(' core modules active', 'giga-checkout-optimizer'); ?></span>
                        <span class="giga-co-stat-pill"><strong><?php echo esc_html($removed_fields_count); ?></strong><?php echo esc_html__(' fields hidden', 'giga-checkout-optimizer'); ?></span>
                        <span class="giga-co-stat-pill"><strong><?php echo esc_html($enabled_badges_count); ?></strong><?php echo esc_html__(' trust badges live', 'giga-checkout-optimizer'); ?></span>
                    </div>
                </div>
                <div class="giga-co-hero-stack">
                    <div class="giga-co-hero-score-card">
                        <span class="giga-co-score-label"><?php echo esc_html__('Optimization Coverage', 'giga-checkout-optimizer'); ?></span>
                        <strong class="giga-co-score-value"><?php echo esc_html($optimization_score); ?>%</strong>
                        <div class="giga-co-meter giga-co-meter-on-dark" aria-hidden="true">
                            <span style="width: <?php echo esc_attr($optimization_score); ?>%;"></span>
                        </div>
                        <small><?php echo esc_html__('A blend of module depth, field simplification, reassurance coverage, and recovery readiness.', 'giga-checkout-optimizer'); ?></small>
                    </div>
                    <div class="giga-co-hero-actions">
                        <a href="<?php echo esc_url(self::get_page_url('presets')); ?>" class="button button-primary"><?php echo esc_html__('Quick Start Presets', 'giga-checkout-optimizer'); ?></a>
                        <a href="<?php echo esc_url(self::get_page_url('fields')); ?>" class="button"><?php echo esc_html__('Open Field Manager', 'giga-checkout-optimizer'); ?></a>
                        <a href="<?php echo esc_url($checkout_url); ?>" class="button" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Preview Checkout', 'giga-checkout-optimizer'); ?></a>
                    </div>
                </div>
            </section>

            <section class="giga-co-overview-strip">
                <?php foreach ($overview_rows as $row) : ?>
                    <article class="giga-co-overview-card">
                        <span class="giga-co-overview-label"><?php echo esc_html($row['label']); ?></span>
                        <strong class="giga-co-overview-value"><?php echo esc_html($row['value']); ?></strong>
                        <p><?php echo esc_html($row['description']); ?></p>
                    </article>
                <?php endforeach; ?>
            </section>

            <div class="giga-co-dashboard-frame">
                <div class="giga-co-dashboard-main">
                    <section class="giga-co-card giga-co-card-highlight giga-co-strategy-card">
                        <div class="giga-co-card-header">
                            <div>
                                <h2><?php echo esc_html__('Current Strategy', 'giga-checkout-optimizer'); ?></h2>
                                <p><?php echo esc_html($preset ? $preset['description'] : __('Your store is using a custom combination of settings beyond the stock presets.', 'giga-checkout-optimizer')); ?></p>
                            </div>
                            <span class="giga-co-status-pill giga-co-status-pill-live"><?php echo esc_html($preset ? $preset['name'] : __('Custom', 'giga-checkout-optimizer')); ?></span>
                        </div>
                        <div class="giga-co-module-chip-list">
                            <?php if (!empty($enabled_features)) : ?>
                                <?php foreach ($enabled_features as $feature_label) : ?>
                                    <span class="giga-co-module-chip"><?php echo esc_html($feature_label); ?></span>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <span class="giga-co-module-chip"><?php echo esc_html__('Baseline checkout only', 'giga-checkout-optimizer'); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="giga-co-detail-grid">
                            <?php foreach ($strategy_rows as $row) : ?>
                                <div class="giga-co-detail-pill">
                                    <span><?php echo esc_html($row['label']); ?></span>
                                    <strong><?php echo esc_html($row['value']); ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <div class="giga-co-duo-grid">
                        <section class="giga-co-card">
                            <div class="giga-co-card-header">
                                <div>
                                    <h2><?php echo esc_html__('Coverage Map', 'giga-checkout-optimizer'); ?></h2>
                                    <p><?php echo esc_html__('See how complete the current checkout stack is across UX, reassurance, and recovery.', 'giga-checkout-optimizer'); ?></p>
                                </div>
                                <span class="giga-co-status-pill giga-co-status-pill-live"><?php echo esc_html($optimization_score); ?>%</span>
                            </div>
                            <div class="giga-co-signal-list">
                                <?php foreach ($dashboard_signals as $signal) : ?>
                                    <div class="giga-co-signal-row">
                                        <div class="giga-co-signal-copy">
                                            <strong><?php echo esc_html($signal['label']); ?></strong>
                                            <p><?php echo esc_html($signal['description']); ?></p>
                                        </div>
                                        <div class="giga-co-signal-visual">
                                            <span class="giga-co-signal-value"><?php echo esc_html($signal['value']); ?></span>
                                            <div class="giga-co-meter" aria-hidden="true">
                                                <span style="width: <?php echo esc_attr($signal['percentage']); ?>%;"></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="giga-co-card">
                            <div class="giga-co-card-header">
                                <div>
                                    <h2><?php echo esc_html__('Checkout Journey', 'giga-checkout-optimizer'); ?></h2>
                                    <p><?php echo esc_html__('A quick read on how the current configuration supports contact, shipping, and payment decisions.', 'giga-checkout-optimizer'); ?></p>
                                </div>
                            </div>
                            <div class="giga-co-journey-list">
                                <?php foreach ($journey_rows as $row) : ?>
                                    <div class="giga-co-journey-row">
                                        <span class="giga-co-journey-index"><?php echo esc_html($row['step']); ?></span>
                                        <div class="giga-co-journey-copy">
                                            <strong><?php echo esc_html($row['label']); ?></strong>
                                            <p><?php echo esc_html($row['description']); ?></p>
                                        </div>
                                        <span class="giga-co-status-pill giga-co-status-pill-muted"><?php echo esc_html($row['value']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </div>

                    <div class="giga-co-duo-grid">
                        <section class="giga-co-card">
                            <div class="giga-co-card-header">
                                <div>
                                    <h2><?php echo esc_html__('Health Status', 'giga-checkout-optimizer'); ?></h2>
                                    <p><?php echo esc_html__('Keep an eye on the foundations that make the optimization layer stable and submission-safe.', 'giga-checkout-optimizer'); ?></p>
                                </div>
                            </div>
                            <div class="giga-co-health-list">
                                <?php foreach ($health_rows as $row) : ?>
                                    <div class="giga-co-status-row">
                                        <div>
                                            <strong><?php echo esc_html($row['label']); ?></strong>
                                            <p><?php echo esc_html($row['description']); ?></p>
                                        </div>
                                        <span class="giga-co-status-pill <?php echo $row['healthy'] ? 'giga-co-status-pill-live' : 'giga-co-status-pill-muted'; ?>">
                                            <?php echo esc_html($row['value']); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="giga-co-card">
                            <div class="giga-co-card-header">
                                <div>
                                    <h2><?php echo esc_html__('Priority Queue', 'giga-checkout-optimizer'); ?></h2>
                                    <p><?php echo esc_html__('The next moves most likely to improve clarity and conversion quality.', 'giga-checkout-optimizer'); ?></p>
                                </div>
                            </div>
                            <div class="giga-co-queue-list">
                                <?php foreach ($priority_actions as $action) : ?>
                                    <a class="giga-co-queue-item" href="<?php echo esc_url($action['href']); ?>">
                                        <strong><?php echo esc_html($action['title']); ?></strong>
                                        <p><?php echo esc_html($action['description']); ?></p>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </div>
                </div>

                <aside class="giga-co-dashboard-sidebar">
                    <section class="giga-co-card">
                        <div class="giga-co-card-header">
                            <h2><?php echo esc_html__('Module Status', 'giga-checkout-optimizer'); ?></h2>
                        </div>
                        <div class="giga-co-status-list">
                        <?php foreach ($module_rows as $row) : ?>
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

                    <section class="giga-co-card giga-co-card-highlight giga-co-pro-preview-card">
                        <div class="giga-co-card-header">
                            <div>
                                <h2><?php echo esc_html__('Analytics Studio', 'giga-checkout-optimizer'); ?></h2>
                                <p><?php echo esc_html__('See what the Pro dashboard will add on top of the current overview once advanced reporting is unlocked.', 'giga-checkout-optimizer'); ?></p>
                            </div>
                            <span class="giga-co-status-pill giga-co-status-pill-muted"><?php echo esc_html__('Pro', 'giga-checkout-optimizer'); ?></span>
                        </div>
                        <div class="giga-co-pro-metric-list">
                            <?php foreach ($analytics_rows as $row) : ?>
                                <div class="giga-co-pro-metric-row">
                                    <div class="giga-co-pro-metric-copy">
                                        <strong><?php echo esc_html($row['label']); ?></strong>
                                        <small><?php echo esc_html($row['description']); ?></small>
                                    </div>
                                    <span class="giga-co-pro-metric-value"><?php echo esc_html($row['value']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="giga-co-button-row">
                            <a href="<?php echo esc_url(self::get_page_url('license')); ?>" class="button"><?php echo esc_html__('Open License Settings', 'giga-checkout-optimizer'); ?></a>
                            <a href="<?php echo esc_url(self::get_page_url('express')); ?>" class="button button-primary"><?php echo esc_html__('Explore Pro Workflow', 'giga-checkout-optimizer'); ?></a>
                        </div>
                    </section>

                    <section class="giga-co-card">
                        <div class="giga-co-card-header">
                            <h2><?php echo esc_html__('Management Shortcuts', 'giga-checkout-optimizer'); ?></h2>
                        </div>
                        <ul class="giga-co-action-list">
                            <li><a href="<?php echo esc_url(self::get_page_url('presets')); ?>"><?php echo esc_html__('Compare presets and switch strategy', 'giga-checkout-optimizer'); ?></a></li>
                            <li><a href="<?php echo esc_url(self::get_page_url('fields')); ?>"><?php echo esc_html__('Trim secondary billing and shipping fields', 'giga-checkout-optimizer'); ?></a></li>
                            <li><a href="<?php echo esc_url(self::get_page_url('design')); ?>"><?php echo esc_html__('Rewrite badge copy and tune the progress UI', 'giga-checkout-optimizer'); ?></a></li>
                        </ul>
                    </section>
                </aside>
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

        if (get_option('giga_co_multistep_enabled', false)) {
            $labels[] = __('Multi-Step Checkout', 'giga-checkout-optimizer');
        }

        return $labels;
    }

    /**
     * Get summarized dashboard coverage signals.
     *
     * @param int $enabled_feature_count Enabled feature count.
     * @param int $removed_fields_count Removed field count.
     * @param int $enabled_badges_count Enabled badge count.
     * @return array
     */
    private static function get_dashboard_signals($enabled_feature_count, $removed_fields_count, $enabled_badges_count) {
        $feature_total = 4;
        $field_total   = max(1, count(Giga_CO_Fields::get_normalized_fields_to_remove()));
        $badge_total   = max(1, count(Giga_CO_Trust_Badges::get_trust_badges()));

        $recovery_percentage = 25;
        $recovery_value      = __('Foundation ready', 'giga-checkout-optimizer');
        $recovery_copy       = __('Opt-in email save and privacy tooling are installed but the recovery layer is not yet fully active.', 'giga-checkout-optimizer');

        if (Giga_CO_Multistep::is_enabled() && Giga_CO_Multistep::is_consent_enabled()) {
            $recovery_percentage = 100;
            $recovery_value      = __('Live', 'giga-checkout-optimizer');
            $recovery_copy       = __('Guided checkout plus opt-in email save are active for a lower-friction recovery layer.', 'giga-checkout-optimizer');
        } elseif (Giga_CO_Multistep::is_consent_enabled()) {
            $recovery_percentage = 70;
            $recovery_value      = __('Configured', 'giga-checkout-optimizer');
            $recovery_copy       = __('Opt-in email save is configured, but multi-step checkout is off so the recovery touchpoint is not yet surfaced.', 'giga-checkout-optimizer');
        }

        return array(
            array(
                'label'       => __('Module coverage', 'giga-checkout-optimizer'),
                'value'       => sprintf(__('%1$d of %2$d', 'giga-checkout-optimizer'), $enabled_feature_count, $feature_total),
                'percentage'  => self::get_percentage($enabled_feature_count, $feature_total),
                'description' => __('How many of the current experience modules are actively shaping checkout.', 'giga-checkout-optimizer'),
            ),
            array(
                'label'       => __('Field simplification', 'giga-checkout-optimizer'),
                'value'       => sprintf(__('%1$d of %2$d', 'giga-checkout-optimizer'), $removed_fields_count, $field_total),
                'percentage'  => self::get_percentage($removed_fields_count, $field_total),
                'description' => __('The amount of optional visual weight already trimmed out of the form.', 'giga-checkout-optimizer'),
            ),
            array(
                'label'       => __('Reassurance coverage', 'giga-checkout-optimizer'),
                'value'       => sprintf(__('%1$d of %2$d', 'giga-checkout-optimizer'), $enabled_badges_count, $badge_total),
                'percentage'  => self::get_percentage($enabled_badges_count, $badge_total),
                'description' => __('How much proof and reassurance is visible around the moment of payment.', 'giga-checkout-optimizer'),
            ),
            array(
                'label'       => __('Recovery readiness', 'giga-checkout-optimizer'),
                'value'       => $recovery_value,
                'percentage'  => $recovery_percentage,
                'description' => $recovery_copy,
            ),
        );
    }

    /**
     * Calculate the optimization score from dashboard signals.
     *
     * @param array $signals Coverage signals.
     * @return int
     */
    private static function get_optimization_score($signals) {
        if (empty($signals)) {
            return 0;
        }

        $total = 0;

        foreach ($signals as $signal) {
            $total += isset($signal['percentage']) ? (int) $signal['percentage'] : 0;
        }

        return (int) round($total / count($signals));
    }

    /**
     * Get journey summaries for the dashboard.
     *
     * @return array
     */
    private static function get_checkout_journey_rows() {
        $shipping_copy = array();

        if (!empty(Giga_CO_Fields::get_normalized_fields_to_remove()['shipping_company'])) {
            $shipping_copy[] = __('Shipping company hidden', 'giga-checkout-optimizer');
        }

        if (!empty(Giga_CO_Fields::get_normalized_fields_to_remove()['shipping_address_2'])) {
            $shipping_copy[] = __('Address line 2 hidden', 'giga-checkout-optimizer');
        }

        return array(
            array(
                'step'        => '01',
                'label'       => __('Contact', 'giga-checkout-optimizer'),
                'value'       => Giga_CO_Email_Capture::is_enabled() ? __('Elevated', 'giga-checkout-optimizer') : __('Standard', 'giga-checkout-optimizer'),
                'description' => Giga_CO_Email_Capture::is_enabled()
                    ? __('Email is emphasized earlier, helping customers commit to the checkout flow faster.', 'giga-checkout-optimizer')
                    : __('Contact details follow the standard WooCommerce sequence.', 'giga-checkout-optimizer'),
            ),
            array(
                'step'        => '02',
                'label'       => __('Shipping', 'giga-checkout-optimizer'),
                'value'       => !empty($shipping_copy) ? implode(' / ', $shipping_copy) : __('Default structure', 'giga-checkout-optimizer'),
                'description' => !empty($shipping_copy)
                    ? __('Secondary shipping friction has been reduced to keep the address step lighter.', 'giga-checkout-optimizer')
                    : __('Shipping fields currently follow a fuller WooCommerce structure.', 'giga-checkout-optimizer'),
            ),
            array(
                'step'        => '03',
                'label'       => __('Payment', 'giga-checkout-optimizer'),
                'value'       => sprintf(__('%d badges', 'giga-checkout-optimizer'), Giga_CO_Trust_Badges::get_enabled_count()),
                'description' => Giga_CO_Trust_Badges::get_enabled_count() > 0
                    ? __('Trust messaging is visible near the final commitment point to reinforce confidence.', 'giga-checkout-optimizer')
                    : __('Payment currently relies on native WooCommerce proof only.', 'giga-checkout-optimizer'),
            ),
        );
    }

    /**
     * Get a short priority queue for the dashboard.
     *
     * @param int $enabled_badges_count Enabled badges.
     * @param int $removed_fields_count Removed field count.
     * @return array
     */
    private static function get_priority_actions($enabled_badges_count, $removed_fields_count) {
        $actions = array();

        if (!Giga_CO_Multistep::is_enabled()) {
                $actions[] = array(
                    'title'       => __('Activate guided steps', 'giga-checkout-optimizer'),
                    'description' => __('Turn on the multi-step flow to break the form into smaller decisions and improve perceived momentum.', 'giga-checkout-optimizer'),
                    'href'        => self::get_page_url('design'),
                );
            }

        if ($removed_fields_count < 3) {
                $actions[] = array(
                    'title'       => __('Trim more optional fields', 'giga-checkout-optimizer'),
                    'description' => __('Remove secondary billing and shipping fields to shorten the visual form footprint.', 'giga-checkout-optimizer'),
                    'href'        => self::get_page_url('fields'),
                );
            }

        if ($enabled_badges_count < 3) {
                $actions[] = array(
                    'title'       => __('Expand reassurance coverage', 'giga-checkout-optimizer'),
                    'description' => __('Add or reposition trust badges so the payment step carries stronger confidence cues.', 'giga-checkout-optimizer'),
                    'href'        => self::get_page_url('design'),
                );
            }

        if (!Giga_CO_Multistep::is_consent_enabled()) {
                $actions[] = array(
                    'title'       => __('Enable opt-in email save', 'giga-checkout-optimizer'),
                    'description' => __('Give shoppers a privacy-safe way to keep progress and return later without forcing data capture.', 'giga-checkout-optimizer'),
                    'href'        => self::get_page_url('design'),
                );
            }

        if (empty($actions)) {
            $actions[] = array(
                'title'       => __('Preview the live experience', 'giga-checkout-optimizer'),
                'description' => __('Run the current configuration through a real product flow and check for theme-specific edge cases.', 'giga-checkout-optimizer'),
                'href'        => self::get_checkout_url(),
            );
                $actions[] = array(
                    'title'       => __('Compare presets for new experiments', 'giga-checkout-optimizer'),
                    'description' => __('Use preview mode to benchmark whether Minimal, Standard, or Maximum better matches your store shape.', 'giga-checkout-optimizer'),
                    'href'        => self::get_page_url('presets'),
                );
            }

        return array_slice($actions, 0, 3);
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
                'label' => __('Multi-Step Checkout', 'giga-checkout-optimizer'),
                'description' => __('Guide customers through Contact, Shipping, and Payment with progress feedback.', 'giga-checkout-optimizer'),
                'enabled' => (bool) get_option('giga_co_multistep_enabled', false),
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
     * Get health rows for the dashboard.
     *
     * @param string $woo_version WooCommerce version label.
     * @return array
     */
    private static function get_health_status_rows($woo_version) {
        return array(
            array(
                'label'       => __('WooCommerce dependency', 'giga-checkout-optimizer'),
                'description' => __('The optimization layer depends on WooCommerce being active and available at runtime.', 'giga-checkout-optimizer'),
                'value'       => $woo_version,
                'healthy'     => class_exists('WooCommerce'),
            ),
            array(
                'label'       => __('Privacy tooling', 'giga-checkout-optimizer'),
                'description' => __('Exporter, eraser, and policy helpers are installed for optional recovery data.', 'giga-checkout-optimizer'),
                'value'       => __('Ready', 'giga-checkout-optimizer'),
                'healthy'     => true,
            ),
            array(
                'label'       => __('Preset state', 'giga-checkout-optimizer'),
                'description' => __('Quick Start remains available so you can switch strategies without manual reconfiguration.', 'giga-checkout-optimizer'),
                'value'       => Giga_CO_Presets::get_preset(Giga_CO_Presets::get_current_preset()) ? __('Synced', 'giga-checkout-optimizer') : __('Custom', 'giga-checkout-optimizer'),
                'healthy'     => true,
            ),
            array(
                'label'       => __('Recovery posture', 'giga-checkout-optimizer'),
                'description' => __('Email save stays explicit and consent-based, with no automatic reminder sending in Lite.', 'giga-checkout-optimizer'),
                'value'       => Giga_CO_Multistep::is_consent_enabled() ? __('Opt-in only', 'giga-checkout-optimizer') : __('Inactive', 'giga-checkout-optimizer'),
                'healthy'     => true,
            ),
        );
    }

    /**
     * Get dashboard preview rows for Pro analytics.
     *
     * @return array
     */
    private static function get_analytics_preview_rows() {
        return array(
            array(
                'label'       => __('Checkout completion rate', 'giga-checkout-optimizer'),
                'description' => __('Track how presets and field changes affect checkout starts vs. completed orders.', 'giga-checkout-optimizer'),
                'value'       => __('Pro', 'giga-checkout-optimizer'),
            ),
            array(
                'label'       => __('Step-by-step drop-off', 'giga-checkout-optimizer'),
                'description' => __('See where shoppers exit between contact, shipping, payment, and express wallet attempts.', 'giga-checkout-optimizer'),
                'value'       => __('Pro', 'giga-checkout-optimizer'),
            ),
            array(
                'label'       => __('Field friction insights', 'giga-checkout-optimizer'),
                'description' => __('Measure validation errors, abandoned fields, and the impact of hiding low-value inputs.', 'giga-checkout-optimizer'),
                'value'       => __('Pro', 'giga-checkout-optimizer'),
            ),
        );
    }

    /**
     * Convert a current and total value to a percentage.
     *
     * @param int $current Current value.
     * @param int $total Total value.
     * @return int
     */
    private static function get_percentage($current, $total) {
        if ($total <= 0) {
            return 0;
        }

        return (int) round(($current / $total) * 100);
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
        return Giga_CO_Config::get_checkout_url();
    }
}
