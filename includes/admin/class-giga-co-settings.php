<?php
/**
 * Giga Checkout Optimizer - Settings Class
 *
 * Handles plugin settings page and configuration.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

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
        add_action('admin_init', array($this, 'handle_actions'));
        add_action('admin_init', array($this, 'maybe_redirect_legacy_settings_page'));
    }

    /**
     * Register settings.
     */
    public function register_settings() {
        register_setting('giga_co_settings', 'giga_co_preset', array('sanitize_callback' => array(__CLASS__, 'sanitize_preset_setting')));
        register_setting('giga_co_settings', 'giga_co_fields_enabled', array('sanitize_callback' => array(__CLASS__, 'sanitize_boolean_setting')));
        register_setting('giga_co_settings', 'giga_co_trust_badges_enabled', array('sanitize_callback' => array(__CLASS__, 'sanitize_boolean_setting')));
        register_setting('giga_co_settings', 'giga_co_email_capture_enabled', array('sanitize_callback' => array(__CLASS__, 'sanitize_boolean_setting')));
        register_setting('giga_co_settings', 'giga_co_email_capture_position', array('sanitize_callback' => array(__CLASS__, 'sanitize_email_capture_position')));
        register_setting('giga_co_settings', 'giga_co_email_capture_consent_enabled', array('sanitize_callback' => array(__CLASS__, 'sanitize_boolean_setting')));
        register_setting('giga_co_settings', 'giga_co_multistep_enabled', array('sanitize_callback' => array(__CLASS__, 'sanitize_boolean_setting')));
        register_setting('giga_co_settings', 'giga_co_phone_field_required', array('sanitize_callback' => array(__CLASS__, 'sanitize_boolean_setting')));
        register_setting('giga_co_settings', 'giga_co_order_notes_enabled', array('sanitize_callback' => array(__CLASS__, 'sanitize_boolean_setting')));
        register_setting('giga_co_settings', 'giga_co_trust_badges', array('sanitize_callback' => array(__CLASS__, 'sanitize_trust_badges_setting')));
        register_setting('giga_co_settings', 'giga_co_trust_badge_style', array('sanitize_callback' => array(__CLASS__, 'sanitize_trust_badge_style_setting')));
        register_setting('giga_co_settings', 'giga_co_multistep_style', array('sanitize_callback' => array(__CLASS__, 'sanitize_multistep_style_setting')));
        register_setting('giga_co_settings', 'giga_co_fields_to_remove', array('sanitize_callback' => array(__CLASS__, 'sanitize_fields_to_remove_setting')));
        register_setting('giga_co_settings', 'giga_co_field_config', array('sanitize_callback' => array(__CLASS__, 'sanitize_field_config_setting')));
        register_setting('giga_co_settings', 'giga_co_field_order', array('sanitize_callback' => array(__CLASS__, 'sanitize_field_order_setting')));
        register_setting('giga_co_settings', 'giga_co_license_key', array('sanitize_callback' => array(__CLASS__, 'sanitize_license_key_setting')));
    }

    /**
     * Handle save/reset actions.
     */
    public function handle_actions() {
        if (!Giga_CO_Security::has_post_value('giga_co_nonce')) {
            return;
        }

        $context      = self::sanitize_settings_context(Giga_CO_Security::get_post_value('giga_co_settings_context', 'key', 'design'));
        $redirect_url = self::get_redirect_url_for_context($context);
        $authorization = Giga_CO_Security::authorize_admin_post('giga_co_nonce', 'giga_co_save_settings');

        if (is_wp_error($authorization)) {
            wp_die(esc_html($authorization->get_error_message()));
        }

        if (Giga_CO_Security::has_post_value('giga_co_reset_defaults')) {
            Giga_CO_Config::reset_to_defaults();
            wp_safe_redirect(
                add_query_arg(
                    'giga_co_reset',
                    'true',
                    $redirect_url
                )
            );
            exit;
        }

        if (!Giga_CO_Security::has_post_value('giga_co_save_settings')) {
            return;
        }

        $updates_affect_preset = false;

        switch ($context) {
            case 'fields':
                $this->save_field_manager_settings();
                $updates_affect_preset = true;
                break;
            case 'design':
                $this->save_design_settings();
                $this->save_trust_badge_settings();
                $updates_affect_preset = true;
                break;
            case 'license':
                $this->save_license_settings();
                break;
        }

        if ($updates_affect_preset) {
            update_option('giga_co_preset', 'custom');
        }

        wp_safe_redirect(
            add_query_arg(
                'settings-updated',
                'true',
                $redirect_url
            )
        );
        exit;
    }

    /**
     * Redirect the legacy combined settings page to Quick Start.
     */
    public static function render_settings_page() {
        wp_safe_redirect(Giga_CO_Admin::get_page_url('presets'));
        exit;
    }

    /**
     * Redirect GET requests for the legacy combined settings slug.
     */
    public function maybe_redirect_legacy_settings_page() {
        if (wp_doing_ajax()) {
            return;
        }

        if ('giga-checkout-optimizer-settings' !== Giga_CO_Security::get_get_value('page', 'key', '')) {
            return;
        }

        if (Giga_CO_Security::has_post_value('giga_co_nonce')) {
            return;
        }

        $args = array();

        if ('true' === Giga_CO_Security::get_get_value('settings-updated', 'text', '')) {
            $args['settings-updated'] = 'true';
        }

        if ('true' === Giga_CO_Security::get_get_value('giga_co_reset', 'text', '')) {
            $args['giga_co_reset'] = 'true';
        }

        wp_safe_redirect(Giga_CO_Admin::get_page_url('presets', $args));
        exit;
    }

    /**
     * Render the Optimization Presets page.
     */
    public static function render_presets_page() {
        self::assert_settings_access();

        $context = self::get_workspace_context();

        self::render_page_start(
            __('Quick Start Studio', 'giga-checkout-optimizer'),
            __('Launch a Checkout Strategy Fast', 'giga-checkout-optimizer'),
            __('Start with a one-click preset, preview it on the live checkout, then move into Field Manager or Trust & Design for deeper tuning.', 'giga-checkout-optimizer'),
            array(
                array('value' => $context['enabled_features'], 'label' => __('modules active', 'giga-checkout-optimizer')),
                array('value' => $context['removed_fields_count'], 'label' => __('fields hidden', 'giga-checkout-optimizer')),
                array('value' => $context['enabled_badges_count'], 'label' => __('badges enabled', 'giga-checkout-optimizer')),
            ),
            array(
                array('url' => Giga_CO_Admin::get_page_url('dashboard'), 'label' => __('Back to Dashboard', 'giga-checkout-optimizer')),
                array('url' => $context['checkout_url'], 'label' => __('Preview Checkout', 'giga-checkout-optimizer'), 'class' => 'button button-primary', 'target' => '_blank'),
            )
        );
        ?>
        <div class="giga-co-settings-page-shell">
            <div class="giga-co-dashboard-shell">
                <div class="giga-co-settings-main">
                    <?php self::render_presets_settings(); ?>
                </div>

                <aside class="giga-co-settings-sidebar">
                    <?php self::render_strategy_summary_card($context); ?>

                    <section class="giga-co-card">
                        <div class="giga-co-card-header">
                            <h2><?php echo esc_html__('Quick Start Flow', 'giga-checkout-optimizer'); ?></h2>
                        </div>
                        <div class="giga-co-journey-list giga-co-journey-list-compact">
                            <div class="giga-co-journey-row">
                                <span class="giga-co-journey-index">01</span>
                                <div class="giga-co-journey-copy">
                                    <strong><?php echo esc_html__('Pick a baseline', 'giga-checkout-optimizer'); ?></strong>
                                    <p><?php echo esc_html__('Choose Minimal, Standard, or Maximum based on how much guidance and cleanup your store needs.', 'giga-checkout-optimizer'); ?></p>
                                </div>
                            </div>
                            <div class="giga-co-journey-row">
                                <span class="giga-co-journey-index">02</span>
                                <div class="giga-co-journey-copy">
                                    <strong><?php echo esc_html__('Preview before saving', 'giga-checkout-optimizer'); ?></strong>
                                    <p><?php echo esc_html__('Open checkout in preview mode to validate the flow against your theme and payment setup.', 'giga-checkout-optimizer'); ?></p>
                                </div>
                            </div>
                            <div class="giga-co-journey-row">
                                <span class="giga-co-journey-index">03</span>
                                <div class="giga-co-journey-copy">
                                    <strong><?php echo esc_html__('Deepen the system', 'giga-checkout-optimizer'); ?></strong>
                                    <p><?php echo esc_html__('Use Field Manager and Trust & Design to make the preset feel native to your store.', 'giga-checkout-optimizer'); ?></p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <?php self::render_impact_forecast_card($context); ?>
                </aside>
            </div>
        </div>
        <?php
        self::render_page_end();
    }

    /**
     * Render the Field Manager page.
     */
    public static function render_fields_page() {
        self::assert_settings_access();

        $context = self::get_workspace_context();

        self::render_page_start(
            __('Field Manager', 'giga-checkout-optimizer'),
            __('Shape the Form Customers Actually See', 'giga-checkout-optimizer'),
            __('Reorder the checkout flow, hide secondary fields, and rewrite copy so the form matches the way your store really sells.', 'giga-checkout-optimizer'),
            array(
                array('value' => $context['removed_fields_count'], 'label' => __('fields hidden', 'giga-checkout-optimizer')),
                array('value' => count(Giga_CO_Fields::get_normalized_field_order()), 'label' => __('tracked fields', 'giga-checkout-optimizer')),
                array('value' => get_option('giga_co_fields_enabled', true) ? __('Live', 'giga-checkout-optimizer') : __('Paused', 'giga-checkout-optimizer'), 'label' => __('manager status', 'giga-checkout-optimizer')),
            ),
            array(
                array('url' => Giga_CO_Admin::get_page_url('presets'), 'label' => __('Back to Quick Start', 'giga-checkout-optimizer')),
                array('url' => $context['checkout_url'], 'label' => __('Preview Checkout', 'giga-checkout-optimizer'), 'class' => 'button button-primary', 'target' => '_blank'),
            )
        );

        self::render_settings_form_start('fields');
        ?>
        <div class="giga-co-settings-page-shell">
            <div class="giga-co-dashboard-shell">
                <div class="giga-co-settings-main">
                    <?php self::render_field_manager_controls(); ?>
                    <?php self::render_fields_settings(); ?>
                    <?php self::render_settings_form_end(__('Save Field Manager', 'giga-checkout-optimizer')); ?>
                </div>

                <aside class="giga-co-settings-sidebar">
                    <?php self::render_strategy_summary_card($context); ?>

                    <section class="giga-co-card">
                        <div class="giga-co-card-header">
                            <h2><?php echo esc_html__('Field Manager Focus', 'giga-checkout-optimizer'); ?></h2>
                        </div>
                        <ul class="giga-co-action-list giga-co-action-list-static">
                            <li><?php echo esc_html__('Hide only fields that do not affect your fulfillment or fraud requirements.', 'giga-checkout-optimizer'); ?></li>
                            <li><?php echo esc_html__('Lead with the fields customers expect first on mobile: name, email, and address essentials.', 'giga-checkout-optimizer'); ?></li>
                            <li><?php echo esc_html__('Use labels and placeholders to remove ambiguity instead of adding more instructional copy around the form.', 'giga-checkout-optimizer'); ?></li>
                        </ul>
                    </section>

                    <?php self::render_impact_forecast_card($context); ?>
                </aside>
            </div>
        </div>
        </form>
        <?php
        self::render_page_end();
    }

    /**
     * Render the Trust & Design page.
     */
    public static function render_design_page() {
        self::assert_settings_access();

        $context = self::get_workspace_context();

        self::render_page_start(
            __('Trust & Design', 'giga-checkout-optimizer'),
            __('Design the Confidence Layer', 'giga-checkout-optimizer'),
            __('Tune trust messaging, multi-step rhythm, and progress styling so checkout feels branded, clear, and reassuring from the first step to payment.', 'giga-checkout-optimizer'),
            array(
                array('value' => $context['enabled_badges_count'], 'label' => __('badges live', 'giga-checkout-optimizer')),
                array('value' => $context['multistep_enabled'] ? __('3-step', 'giga-checkout-optimizer') : __('single-page', 'giga-checkout-optimizer'), 'label' => __('checkout structure', 'giga-checkout-optimizer')),
                array('value' => $context['recovery_state']['value'], 'label' => __('recovery posture', 'giga-checkout-optimizer')),
            ),
            array(
                array('url' => Giga_CO_Admin::get_page_url('dashboard'), 'label' => __('Back to Dashboard', 'giga-checkout-optimizer')),
                array('url' => $context['checkout_url'], 'label' => __('Preview Checkout', 'giga-checkout-optimizer'), 'class' => 'button button-primary', 'target' => '_blank'),
            )
        );

        self::render_settings_form_start('design');
        ?>
        <div class="giga-co-settings-page-shell">
            <div class="giga-co-dashboard-shell">
                <div class="giga-co-settings-main">
                    <?php self::render_design_controls(); ?>
                    <?php self::render_trust_badges_settings(); ?>
                    <?php self::render_recovery_settings(); ?>
                    <?php self::render_settings_form_end(__('Save Trust & Design', 'giga-checkout-optimizer')); ?>
                </div>

                <aside class="giga-co-settings-sidebar">
                    <?php self::render_strategy_summary_card($context); ?>

                    <section class="giga-co-card">
                        <div class="giga-co-card-header">
                            <h2><?php echo esc_html__('Progress Preview', 'giga-checkout-optimizer'); ?></h2>
                        </div>
                        <?php self::render_multistep_style_preview(Giga_CO_Config::get_multistep_style_settings()); ?>
                    </section>

                    <?php self::render_recovery_summary_card($context); ?>
                </aside>
            </div>
        </div>
        </form>
        <?php
        self::render_page_end();
    }

    /**
     * Render the Express Payments page.
     */
    public static function render_express_payments_page() {
        self::assert_settings_access();

        $context = self::get_workspace_context();

        self::render_page_start(
            __('Express Payments', 'giga-checkout-optimizer'),
            __('Plan the Wallet Layer', 'giga-checkout-optimizer'),
            __('This Pro workspace is designed for Apple Pay, Google Pay, and wallet routing so customers can jump straight from intent to payment with less friction.', 'giga-checkout-optimizer'),
            array(
                array('value' => __('Pro', 'giga-checkout-optimizer'), 'label' => __('wallet orchestration', 'giga-checkout-optimizer')),
                array('value' => __('Pro', 'giga-checkout-optimizer'), 'label' => __('placement testing', 'giga-checkout-optimizer')),
                array('value' => __('Pro', 'giga-checkout-optimizer'), 'label' => __('funnel analytics', 'giga-checkout-optimizer')),
            ),
            array(
                array('url' => Giga_CO_Admin::get_page_url('license'), 'label' => __('Open License Settings', 'giga-checkout-optimizer')),
                array('url' => Giga_CO_Admin::get_page_url('design'), 'label' => __('Back to Trust & Design', 'giga-checkout-optimizer'), 'class' => 'button button-primary'),
            )
        );
        ?>
        <div class="giga-co-settings-page-shell">
            <div class="giga-co-dashboard-shell">
                <div class="giga-co-settings-main">
                    <section class="giga-co-settings-panel active">
                        <div class="giga-co-panel-header">
                            <h2><?php echo esc_html__('Express Payments Roadmap', 'giga-checkout-optimizer'); ?></h2>
                            <p><?php echo esc_html__('The Pro experience is structured around wallet visibility, validation, and routing so express methods feel intentional instead of bolted on.', 'giga-checkout-optimizer'); ?></p>
                        </div>

                        <div class="giga-co-pro-feature-grid">
                            <section class="giga-co-settings-card giga-co-pro-feature-card">
                                <div class="giga-co-card-header">
                                    <h3><?php echo esc_html__('Apple Pay & Google Pay', 'giga-checkout-optimizer'); ?></h3>
                                    <span class="giga-co-status-pill giga-co-status-pill-muted"><?php echo esc_html__('Pro', 'giga-checkout-optimizer'); ?></span>
                                </div>
                                <p><?php echo esc_html__('Choose where wallet buttons appear in contact, cart, and payment contexts so they accelerate checkout without breaking trust cues.', 'giga-checkout-optimizer'); ?></p>
                            </section>

                            <section class="giga-co-settings-card giga-co-pro-feature-card">
                                <div class="giga-co-card-header">
                                    <h3><?php echo esc_html__('Smart Eligibility', 'giga-checkout-optimizer'); ?></h3>
                                    <span class="giga-co-status-pill giga-co-status-pill-muted"><?php echo esc_html__('Pro', 'giga-checkout-optimizer'); ?></span>
                                </div>
                                <p><?php echo esc_html__('Surface only the wallets supported by the shopper device, currency, and gateway stack to keep checkout focused and credible.', 'giga-checkout-optimizer'); ?></p>
                            </section>

                            <section class="giga-co-settings-card giga-co-pro-feature-card">
                                <div class="giga-co-card-header">
                                    <h3><?php echo esc_html__('Wallet Analytics', 'giga-checkout-optimizer'); ?></h3>
                                    <span class="giga-co-status-pill giga-co-status-pill-muted"><?php echo esc_html__('Pro', 'giga-checkout-optimizer'); ?></span>
                                </div>
                                <p><?php echo esc_html__('Measure wallet impressions, tap-through rate, and completion performance beside the classic checkout journey.', 'giga-checkout-optimizer'); ?></p>
                            </section>
                        </div>

                        <section class="giga-co-settings-card">
                            <div class="giga-co-card-header">
                                <h3><?php echo esc_html__('Recommended Rollout Order', 'giga-checkout-optimizer'); ?></h3>
                            </div>
                            <ul class="giga-co-action-list giga-co-action-list-static">
                                <li><?php echo esc_html__('Connect your Pro license so wallet modules can register against the installed gateway stack.', 'giga-checkout-optimizer'); ?></li>
                                <li><?php echo esc_html__('Audit which gateways already provide Apple Pay or Google Pay before adding another button layer.', 'giga-checkout-optimizer'); ?></li>
                                <li><?php echo esc_html__('Preview express button placement alongside trust badges to avoid overcrowding the payment step.', 'giga-checkout-optimizer'); ?></li>
                            </ul>
                        </section>
                    </section>
                </div>

                <aside class="giga-co-settings-sidebar">
                    <?php self::render_license_status_card(); ?>
                    <?php self::render_strategy_summary_card($context); ?>
                </aside>
            </div>
        </div>
        <?php
        self::render_page_end();
    }

    /**
     * Render the License Settings page.
     */
    public static function render_license_page() {
        self::assert_settings_access();

        $context = self::get_workspace_context();

        self::render_page_start(
            __('License Settings', 'giga-checkout-optimizer'),
            __('Activate Pro When You Are Ready', 'giga-checkout-optimizer'),
            __('Store the license key locally so the plugin can unlock Pro modules and future remote validation flows when the commercial package is connected.', 'giga-checkout-optimizer'),
            array(
                array('value' => get_option('giga_co_license_key', '') ? __('Saved', 'giga-checkout-optimizer') : __('Not set', 'giga-checkout-optimizer'), 'label' => __('license key', 'giga-checkout-optimizer')),
                array('value' => __('Lite', 'giga-checkout-optimizer'), 'label' => __('current mode', 'giga-checkout-optimizer')),
                array('value' => __('Ready', 'giga-checkout-optimizer'), 'label' => __('upgrade path', 'giga-checkout-optimizer')),
            ),
            array(
                array('url' => Giga_CO_Admin::get_page_url('dashboard'), 'label' => __('Back to Dashboard', 'giga-checkout-optimizer')),
                array('url' => Giga_CO_Admin::get_page_url('express'), 'label' => __('Open Express Payments', 'giga-checkout-optimizer'), 'class' => 'button button-primary'),
            )
        );

        self::render_settings_form_start('license');
        ?>
        <div class="giga-co-settings-page-shell">
            <div class="giga-co-dashboard-shell">
                <div class="giga-co-settings-main">
                    <section class="giga-co-settings-panel active">
                        <div class="giga-co-panel-header">
                            <h2><?php echo esc_html__('License Activation', 'giga-checkout-optimizer'); ?></h2>
                            <p><?php echo esc_html__('Keep your activation flow lightweight in the admin while preserving a clear route to Pro-only modules.', 'giga-checkout-optimizer'); ?></p>
                        </div>

                        <section class="giga-co-settings-card">
                            <div class="giga-co-card-header">
                                <div>
                                    <h3><?php echo esc_html__('Activation Key', 'giga-checkout-optimizer'); ?></h3>
                                    <p><?php echo esc_html__('Paste the license key issued with your Pro plan. The key is stored locally on this site.', 'giga-checkout-optimizer'); ?></p>
                                </div>
                            </div>
                            <div class="giga-co-license-form">
                                <label class="giga-co-control-card">
                                    <span class="giga-co-control-copy">
                                        <strong><?php echo esc_html__('License key', 'giga-checkout-optimizer'); ?></strong>
                                        <small><?php echo esc_html__('Format usually looks like grouped uppercase letters and numbers separated by hyphens.', 'giga-checkout-optimizer'); ?></small>
                                    </span>
                                    <input type="text" name="giga_co_license_key" value="<?php echo esc_attr(get_option('giga_co_license_key', '')); ?>" placeholder="GIGA-XXXX-XXXX-XXXX">
                                </label>
                            </div>
                        </section>

                        <section class="giga-co-settings-card">
                            <div class="giga-co-card-header">
                                <h3><?php echo esc_html__('What Activates Next', 'giga-checkout-optimizer'); ?></h3>
                            </div>
                            <ul class="giga-co-action-list giga-co-action-list-static">
                                <li><?php echo esc_html__('Analytics Studio for step-level reporting and funnel diagnostics.', 'giga-checkout-optimizer'); ?></li>
                                <li><?php echo esc_html__('Express Payments workspace for Apple Pay and Google Pay orchestration.', 'giga-checkout-optimizer'); ?></li>
                                <li><?php echo esc_html__('Future premium checkout modules without restructuring the existing admin menu.', 'giga-checkout-optimizer'); ?></li>
                            </ul>
                        </section>
                    </section>

                    <?php self::render_settings_form_end(__('Save License Key', 'giga-checkout-optimizer')); ?>
                </div>

                <aside class="giga-co-settings-sidebar">
                    <?php self::render_license_status_card(); ?>
                    <?php self::render_strategy_summary_card($context); ?>
                </aside>
            </div>
        </div>
        </form>
        <?php
        self::render_page_end();
    }

    /**
     * Ensure the current user can access settings pages.
     */
    private static function assert_settings_access() {
        if (!Giga_CO_Security::verify_capability('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'giga-checkout-optimizer'));
        }
    }

    /**
     * Render the shared page hero and notices.
     *
     * @param string $eyebrow Eyebrow copy.
     * @param string $title Page title.
     * @param string $description Page description.
     * @param array  $stats Stat pill rows.
     * @param array  $actions Button rows.
     */
    private static function render_page_start($eyebrow, $title, $description, $stats = array(), $actions = array()) {
        ?>
        <div class="wrap giga-co-settings-wrap">
            <section class="giga-co-page-hero giga-co-page-hero-settings">
                <div class="giga-co-page-hero-copy">
                    <span class="giga-co-eyebrow"><?php echo esc_html($eyebrow); ?></span>
                    <h1><?php echo esc_html($title); ?></h1>
                    <p><?php echo esc_html($description); ?></p>
                    <?php if (!empty($stats)) : ?>
                        <div class="giga-co-stat-pills">
                            <?php foreach ($stats as $stat) : ?>
                                <span class="giga-co-stat-pill"><strong><?php echo esc_html($stat['value']); ?></strong><?php echo esc_html(' ' . $stat['label']); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="giga-co-hero-actions">
                    <?php foreach ($actions as $action) : ?>
                        <a href="<?php echo esc_url($action['url']); ?>" class="<?php echo esc_attr(!empty($action['class']) ? $action['class'] : 'button'); ?>"<?php echo !empty($action['target']) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($action['label']); ?></a>
                    <?php endforeach; ?>
                </div>
            </section>

            <?php self::render_settings_notices(); ?>
        <?php
    }

    /**
     * Close the shared settings page wrap.
     */
    private static function render_page_end() {
        echo '</div>';
    }

    /**
     * Render settings notices.
     */
    private static function render_settings_notices() {
        if ('true' === Giga_CO_Security::get_get_value('settings-updated', 'text', '')) :
            ?>
            <div class="notice notice-success is-dismissible giga-co-notice">
                <p><?php echo esc_html__('Settings saved successfully.', 'giga-checkout-optimizer'); ?></p>
            </div>
            <?php
        endif;

        if ('true' === Giga_CO_Security::get_get_value('giga_co_reset', 'text', '')) :
            ?>
            <div class="notice notice-success is-dismissible giga-co-notice">
                <p><?php echo esc_html__('Plugin defaults restored successfully.', 'giga-checkout-optimizer'); ?></p>
            </div>
            <?php
        endif;
    }

    /**
     * Render the shared settings form start.
     *
     * @param string $context Settings context key.
     */
    private static function render_settings_form_start($context) {
        ?>
        <form method="post" action="" id="giga-co-settings-form">
            <?php wp_nonce_field('giga_co_save_settings', 'giga_co_nonce'); ?>
            <input type="hidden" name="giga_co_save_settings" value="1">
            <input type="hidden" name="giga_co_settings_context" value="<?php echo esc_attr($context); ?>">
        <?php
    }

    /**
     * Render the shared settings form submit bar.
     *
     * @param string $button_label Primary button label.
     */
    private static function render_settings_form_end($button_label) {
        ?>
        <p class="submit giga-co-submit-bar giga-co-submit-bar-split">
            <span>
                <input type="submit" name="submit" class="button button-primary" value="<?php echo esc_attr($button_label); ?>">
                <button type="reset" class="button" id="giga-co-reset-settings"><?php echo esc_html__('Reset Form', 'giga-checkout-optimizer'); ?></button>
            </span>
            <button type="submit" class="button button-secondary giga-co-danger-button" name="giga_co_reset_defaults" value="1"><?php echo esc_html__('Restore Plugin Defaults', 'giga-checkout-optimizer'); ?></button>
        </p>
        <?php
    }

    /**
     * Build the shared workspace context.
     *
     * @return array
     */
    private static function get_workspace_context() {
        $current_preset       = Giga_CO_Presets::get_current_preset();
        $preset               = Giga_CO_Presets::get_preset($current_preset);
        $enabled_features     = self::get_enabled_feature_count();
        $removed_fields_count = self::get_removed_field_count();
        $enabled_badges_count = Giga_CO_Trust_Badges::get_enabled_count();
        $multistep_enabled    = (bool) get_option('giga_co_multistep_enabled', false);
        $consent_enabled      = (bool) get_option('giga_co_email_capture_consent_enabled', false);
        $workspace_signals    = self::get_workspace_signals($enabled_features, $removed_fields_count, $enabled_badges_count);

        return array(
            'current_preset'       => $current_preset,
            'preset'               => $preset,
            'enabled_features'     => $enabled_features,
            'removed_fields_count' => $removed_fields_count,
            'enabled_badges_count' => $enabled_badges_count,
            'multistep_enabled'    => $multistep_enabled,
            'consent_enabled'      => $consent_enabled,
            'workspace_score'      => self::get_workspace_score($workspace_signals),
            'workspace_signals'    => $workspace_signals,
            'checkout_url'         => Giga_CO_Config::get_checkout_url(),
            'impact_rows'          => self::get_checkout_impact_rows($multistep_enabled, $removed_fields_count, $enabled_badges_count),
            'recovery_state'       => self::get_recovery_readiness($multistep_enabled, $consent_enabled),
        );
    }

    /**
     * Render the shared strategy summary card.
     *
     * @param array $context Workspace context.
     */
    private static function render_strategy_summary_card($context) {
        ?>
        <section class="giga-co-card giga-co-summary-card">
            <div class="giga-co-card-header">
                <h2><?php echo esc_html__('Current Summary', 'giga-checkout-optimizer'); ?></h2>
                <span class="giga-co-status-pill giga-co-status-pill-live"><?php echo esc_html($context['preset'] ? $context['preset']['name'] : __('Custom', 'giga-checkout-optimizer')); ?></span>
            </div>
            <div class="giga-co-metric-grid giga-co-metric-grid-dense">
                <div class="giga-co-metric-box">
                    <span class="giga-co-metric-value"><?php echo esc_html($context['workspace_score']); ?>%</span>
                    <span class="giga-co-metric-label"><?php echo esc_html__('Studio health', 'giga-checkout-optimizer'); ?></span>
                </div>
                <div class="giga-co-metric-box">
                    <span class="giga-co-metric-value"><?php echo esc_html($context['enabled_features']); ?>/4</span>
                    <span class="giga-co-metric-label"><?php echo esc_html__('Modules live', 'giga-checkout-optimizer'); ?></span>
                </div>
            </div>
            <ul class="giga-co-detail-list">
                <li><strong><?php echo esc_html__('Checkout mode:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html($context['multistep_enabled'] ? __('3-step guided flow', 'giga-checkout-optimizer') : __('Single-page checkout', 'giga-checkout-optimizer')); ?></li>
                <li><strong><?php echo esc_html__('Email flow:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html('step1' === get_option('giga_co_email_capture_position', 'step1') ? __('Early emphasis', 'giga-checkout-optimizer') : __('Default position', 'giga-checkout-optimizer')); ?></li>
                <li><strong><?php echo esc_html__('Phone field:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html(get_option('giga_co_phone_field_required', true) ? __('Required', 'giga-checkout-optimizer') : __('Optional', 'giga-checkout-optimizer')); ?></li>
                <li><strong><?php echo esc_html__('Order notes:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html(get_option('giga_co_order_notes_enabled', true) ? __('Visible', 'giga-checkout-optimizer') : __('Hidden', 'giga-checkout-optimizer')); ?></li>
                <li><strong><?php echo esc_html__('Recovery layer:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html($context['recovery_state']['value']); ?></li>
            </ul>
        </section>
        <?php
    }

    /**
     * Render the impact forecast card.
     *
     * @param array $context Workspace context.
     */
    private static function render_impact_forecast_card($context) {
        ?>
        <section class="giga-co-card">
            <div class="giga-co-card-header">
                <h2><?php echo esc_html__('Impact Forecast', 'giga-checkout-optimizer'); ?></h2>
            </div>
            <div class="giga-co-journey-list giga-co-journey-list-compact">
                <?php foreach ($context['impact_rows'] as $row) : ?>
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
        <?php
    }

    /**
     * Render the recovery summary card.
     *
     * @param array $context Workspace context.
     */
    private static function render_recovery_summary_card($context) {
        ?>
        <section class="giga-co-card">
            <div class="giga-co-card-header">
                <h2><?php echo esc_html__('Recovery & Privacy', 'giga-checkout-optimizer'); ?></h2>
                <span class="giga-co-status-pill <?php echo 100 === (int) $context['recovery_state']['percentage'] ? 'giga-co-status-pill-live' : 'giga-co-status-pill-muted'; ?>"><?php echo esc_html($context['recovery_state']['label']); ?></span>
            </div>
            <ul class="giga-co-action-list giga-co-action-list-static">
                <li><?php echo esc_html__('Opt-in email save is never automatic; the shopper must actively consent before any checkout email is stored.', 'giga-checkout-optimizer'); ?></li>
                <li><?php echo esc_html__('Captured emails stay in the local WordPress database and are covered by exporter and eraser hooks.', 'giga-checkout-optimizer'); ?></li>
                <li><?php echo esc_html__('Future recovery automations should preserve the same explicit-consent model before any outbound messaging is added.', 'giga-checkout-optimizer'); ?></li>
            </ul>
        </section>
        <?php
    }

    /**
     * Render field manager controls.
     */
    private static function render_field_manager_controls() {
        ?>
        <section class="giga-co-settings-panel active">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('Field Manager Controls', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Control whether field cleanup is active, then tune the form order and field copy below.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <div class="giga-co-two-column-grid">
                <label class="giga-co-feature-card <?php echo get_option('giga_co_fields_enabled', true) ? 'is-enabled' : 'is-disabled'; ?>">
                    <input type="checkbox" data-giga-co-feature-toggle name="giga_co_fields_enabled" value="1" <?php checked(get_option('giga_co_fields_enabled', true), true); ?>>
                    <span class="giga-co-feature-card-copy">
                        <strong><?php echo esc_html__('Field Manager Live', 'giga-checkout-optimizer'); ?></strong>
                        <small><?php echo esc_html__('Pause field cleanup without losing your saved ordering, visibility, and copy choices.', 'giga-checkout-optimizer'); ?></small>
                    </span>
                    <span class="giga-co-feature-card-state" data-enabled-label="<?php echo esc_attr__('Enabled', 'giga-checkout-optimizer'); ?>" data-disabled-label="<?php echo esc_attr__('Disabled', 'giga-checkout-optimizer'); ?>"><?php echo esc_html(get_option('giga_co_fields_enabled', true) ? __('Enabled', 'giga-checkout-optimizer') : __('Disabled', 'giga-checkout-optimizer')); ?></span>
                </label>

                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <h3><?php echo esc_html__('Manager Notes', 'giga-checkout-optimizer'); ?></h3>
                    </div>
                    <ul class="giga-co-action-list giga-co-action-list-static">
                        <li><?php echo esc_html__('Drag-and-drop order controls affect how the standard checkout fields appear to customers.', 'giga-checkout-optimizer'); ?></li>
                        <li><?php echo esc_html__('Billing phone and order notes can be softened directly from the copy and rules tables below.', 'giga-checkout-optimizer'); ?></li>
                        <li><?php echo esc_html__('Keep labels concise so mobile customers can scan the page without extra friction.', 'giga-checkout-optimizer'); ?></li>
                    </ul>
                </section>
            </div>
        </section>
        <?php
    }

    /**
     * Render Trust & Design controls.
     */
    private static function render_design_controls() {
        $style_settings = Giga_CO_Config::get_multistep_style_settings();
        ?>
        <section class="giga-co-settings-panel active">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('Design System Controls', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Turn on the presentation layers that shape confidence, then style the guided-step progress component to fit your store.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <div class="giga-co-toggle-grid giga-co-toggle-grid-three">
                <?php
                self::render_feature_toggle(
                    'giga_co_trust_badges_enabled',
                    __('Trust Badges', 'giga-checkout-optimizer'),
                    __('Display configurable reassurance messaging around the payment moment.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_trust_badges_enabled', true)
                );
                self::render_feature_toggle(
                    'giga_co_email_capture_enabled',
                    __('Email Emphasis', 'giga-checkout-optimizer'),
                    __('Pull the email field earlier and reinforce communication benefits.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_email_capture_enabled', true)
                );
                self::render_feature_toggle(
                    'giga_co_multistep_enabled',
                    __('Multi-Step Flow', 'giga-checkout-optimizer'),
                    __('Guide shoppers through Contact, Shipping, and Payment with progress feedback.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_multistep_enabled', false)
                );
                ?>
            </div>

            <div class="giga-co-two-column-grid">
                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <div>
                            <h3><?php echo esc_html__('Journey Tuning', 'giga-checkout-optimizer'); ?></h3>
                            <p><?php echo esc_html__('Choose how strongly the checkout leads with contact collection and whether the guided recovery layer is available.', 'giga-checkout-optimizer'); ?></p>
                        </div>
                    </div>
                    <div class="giga-co-control-grid giga-co-control-grid-wide">
                        <label class="giga-co-control-card">
                            <span class="giga-co-control-copy">
                                <strong><?php echo esc_html__('Email placement', 'giga-checkout-optimizer'); ?></strong>
                                <small><?php echo esc_html__('Move the billing email forward when you want earlier commitment in the checkout flow.', 'giga-checkout-optimizer'); ?></small>
                            </span>
                            <?php $email_capture_position = get_option('giga_co_email_capture_position', 'step1'); ?>
                            <select name="giga_co_email_capture_position">
                                <option value="step1" <?php selected($email_capture_position, 'step1'); ?>><?php echo esc_html__('Earlier in checkout', 'giga-checkout-optimizer'); ?></option>
                                <option value="step2" <?php selected($email_capture_position, 'step2'); ?>><?php echo esc_html__('Default WooCommerce position', 'giga-checkout-optimizer'); ?></option>
                            </select>
                        </label>

                        <div class="giga-co-detail-block">
                            <strong><?php echo esc_html__('Recovery note', 'giga-checkout-optimizer'); ?></strong>
                            <p><?php echo esc_html__('Opt-in email save stays in the Recovery & Privacy section below so consent remains separate and explicit.', 'giga-checkout-optimizer'); ?></p>
                        </div>
                    </div>
                </section>

                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <div>
                            <h3><?php echo esc_html__('Progress Bar Styling', 'giga-checkout-optimizer'); ?></h3>
                            <p><?php echo esc_html__('These controls feed real CSS variables on the frontend so the guided-step component reflects your brand tone.', 'giga-checkout-optimizer'); ?></p>
                        </div>
                    </div>
                    <div class="giga-co-control-grid giga-co-control-grid-wide">
                        <label class="giga-co-control-card giga-co-color-control">
                            <span class="giga-co-control-copy">
                                <strong><?php echo esc_html__('Accent color', 'giga-checkout-optimizer'); ?></strong>
                                <small><?php echo esc_html__('Used for active and completed step indicators.', 'giga-checkout-optimizer'); ?></small>
                            </span>
                            <input type="color" name="giga_co_multistep_style[accent]" value="<?php echo esc_attr($style_settings['accent']); ?>">
                        </label>

                        <label class="giga-co-control-card giga-co-color-control">
                            <span class="giga-co-control-copy">
                                <strong><?php echo esc_html__('Active surface', 'giga-checkout-optimizer'); ?></strong>
                                <small><?php echo esc_html__('Background color for the active and completed progress steps.', 'giga-checkout-optimizer'); ?></small>
                            </span>
                            <input type="color" name="giga_co_multistep_style[active_surface]" value="<?php echo esc_attr($style_settings['active_surface']); ?>">
                        </label>

                        <label class="giga-co-control-card giga-co-color-control">
                            <span class="giga-co-control-copy">
                                <strong><?php echo esc_html__('Inactive surface', 'giga-checkout-optimizer'); ?></strong>
                                <small><?php echo esc_html__('Background color for steps that have not been reached yet.', 'giga-checkout-optimizer'); ?></small>
                            </span>
                            <input type="color" name="giga_co_multistep_style[inactive_surface]" value="<?php echo esc_attr($style_settings['inactive_surface']); ?>">
                        </label>

                        <label class="giga-co-control-card">
                            <span class="giga-co-control-copy">
                                <strong><?php echo esc_html__('Container shape', 'giga-checkout-optimizer'); ?></strong>
                                <small><?php echo esc_html__('Choose how rounded the progress container and step pills should feel.', 'giga-checkout-optimizer'); ?></small>
                            </span>
                            <select name="giga_co_multistep_style[radius]">
                                <option value="soft" <?php selected($style_settings['radius'], 'soft'); ?>><?php echo esc_html__('Soft rounded', 'giga-checkout-optimizer'); ?></option>
                                <option value="rounded" <?php selected($style_settings['radius'], 'rounded'); ?>><?php echo esc_html__('Tighter rounded', 'giga-checkout-optimizer'); ?></option>
                                <option value="pill" <?php selected($style_settings['radius'], 'pill'); ?>><?php echo esc_html__('Full pill', 'giga-checkout-optimizer'); ?></option>
                            </select>
                        </label>

                        <label class="giga-co-control-card">
                            <span class="giga-co-control-copy">
                                <strong><?php echo esc_html__('Step marker shape', 'giga-checkout-optimizer'); ?></strong>
                                <small><?php echo esc_html__('Control whether the index markers feel circular, square, or pill-shaped.', 'giga-checkout-optimizer'); ?></small>
                            </span>
                            <select name="giga_co_multistep_style[index_shape]">
                                <option value="circle" <?php selected($style_settings['index_shape'], 'circle'); ?>><?php echo esc_html__('Circle', 'giga-checkout-optimizer'); ?></option>
                                <option value="square" <?php selected($style_settings['index_shape'], 'square'); ?>><?php echo esc_html__('Square', 'giga-checkout-optimizer'); ?></option>
                                <option value="pill" <?php selected($style_settings['index_shape'], 'pill'); ?>><?php echo esc_html__('Pill', 'giga-checkout-optimizer'); ?></option>
                            </select>
                        </label>
                    </div>
                </section>
            </div>
        </section>
        <?php
    }

    /**
     * Render the multi-step style preview.
     *
     * @param array $style_settings Style settings.
     */
    private static function render_multistep_style_preview($style_settings) {
        $radius_map = array(
            'soft'    => '18px',
            'rounded' => '12px',
            'pill'    => '999px',
        );
        $index_radius_map = array(
            'circle' => '50%',
            'square' => '10px',
            'pill'   => '999px',
        );
        $style_attr = sprintf(
            '--giga-progress-accent:%1$s;--giga-progress-active-surface:%2$s;--giga-progress-inactive-surface:%3$s;--giga-progress-radius:%4$s;--giga-progress-index-radius:%5$s;',
            esc_attr($style_settings['accent']),
            esc_attr($style_settings['active_surface']),
            esc_attr($style_settings['inactive_surface']),
            esc_attr($radius_map[$style_settings['radius']]),
            esc_attr($index_radius_map[$style_settings['index_shape']])
        );
        ?>
        <div class="giga-co-progress-preview" data-giga-co-progress-preview style="<?php echo esc_attr($style_attr); ?>">
            <div class="giga-co-progress-preview-step is-complete">
                <span class="giga-co-progress-preview-index">1</span>
                <span class="giga-co-progress-preview-label"><?php echo esc_html__('Contact', 'giga-checkout-optimizer'); ?></span>
            </div>
            <div class="giga-co-progress-preview-step is-active">
                <span class="giga-co-progress-preview-index">2</span>
                <span class="giga-co-progress-preview-label"><?php echo esc_html__('Shipping', 'giga-checkout-optimizer'); ?></span>
            </div>
            <div class="giga-co-progress-preview-step">
                <span class="giga-co-progress-preview-index">3</span>
                <span class="giga-co-progress-preview-label"><?php echo esc_html__('Payment', 'giga-checkout-optimizer'); ?></span>
            </div>
        </div>
        <?php
    }

    /**
     * Render the license status card.
     */
    private static function render_license_status_card() {
        $license_key = get_option('giga_co_license_key', '');
        $is_saved    = !empty($license_key);
        ?>
        <section class="giga-co-card">
            <div class="giga-co-card-header">
                <h2><?php echo esc_html__('License Status', 'giga-checkout-optimizer'); ?></h2>
                <span class="giga-co-status-pill <?php echo $is_saved ? 'giga-co-status-pill-live' : 'giga-co-status-pill-muted'; ?>"><?php echo esc_html($is_saved ? __('Saved', 'giga-checkout-optimizer') : __('Lite mode', 'giga-checkout-optimizer')); ?></span>
            </div>
            <ul class="giga-co-detail-list">
                <li><strong><?php echo esc_html__('Stored key:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html($is_saved ? str_repeat('*', 8) . substr($license_key, -4) : __('No key saved yet', 'giga-checkout-optimizer')); ?></li>
                <li><strong><?php echo esc_html__('Current behavior:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html__('The Lite admin remains fully usable even before any Pro modules are unlocked.', 'giga-checkout-optimizer'); ?></li>
                <li><strong><?php echo esc_html__('Next unlock:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html__('Analytics Studio and Express Payments will appear here first when Pro is connected.', 'giga-checkout-optimizer'); ?></li>
            </ul>
        </section>
        <?php
    }

    /**
     * Sanitize a settings page context.
     *
     * @param string $context Raw context.
     * @return string
     */
    private static function sanitize_settings_context($context) {
        return in_array($context, array('fields', 'design', 'license'), true) ? $context : 'design';
    }

    /**
     * Get the redirect URL for a settings context.
     *
     * @param string $context Settings context.
     * @return string
     */
    private static function get_redirect_url_for_context($context) {
        switch ($context) {
            case 'fields':
                return Giga_CO_Admin::get_page_url('fields');
            case 'license':
                return Giga_CO_Admin::get_page_url('license');
            case 'design':
            default:
                return Giga_CO_Admin::get_page_url('design');
        }
    }

    /**
     * Render general settings.
     */
    private static function render_general_settings() {
        ?>
        <section id="general" class="giga-co-settings-panel active">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('Experience Controls', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Turn the core optimization layers on or off, then tune how strongly the checkout guides shoppers through the journey.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <div class="giga-co-toggle-grid giga-co-toggle-grid-four">
                <?php
                self::render_feature_toggle(
                    'giga_co_fields_enabled',
                    __('Field Management', 'giga-checkout-optimizer'),
                    __('Enable field cleanup, copy updates, required toggles, and ordering controls.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_fields_enabled', true)
                );
                self::render_feature_toggle(
                    'giga_co_trust_badges_enabled',
                    __('Trust Badges', 'giga-checkout-optimizer'),
                    __('Display configurable reassurance messaging around payment actions.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_trust_badges_enabled', true)
                );
                self::render_feature_toggle(
                    'giga_co_email_capture_enabled',
                    __('Email Emphasis', 'giga-checkout-optimizer'),
                    __('Pull the billing email field earlier and reinforce receipt/order updates.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_email_capture_enabled', true)
                );
                self::render_feature_toggle(
                    'giga_co_multistep_enabled',
                    __('Multi-Step Checkout', 'giga-checkout-optimizer'),
                    __('Split checkout into Contact, Shipping, and Payment with guided navigation.', 'giga-checkout-optimizer'),
                    (bool) get_option('giga_co_multistep_enabled', false)
                );
                ?>
            </div>

            <div class="giga-co-settings-card">
                <div class="giga-co-card-header">
                    <div>
                        <h3><?php echo esc_html__('Checkout Flow Tuning', 'giga-checkout-optimizer'); ?></h3>
                        <p><?php echo esc_html__('Set the default rhythm for contact collection, field strictness, and form weight.', 'giga-checkout-optimizer'); ?></p>
                    </div>
                </div>
                <div class="giga-co-control-grid giga-co-control-grid-wide">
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
                            <small><?php echo esc_html__('Turn this off to keep the phone field available but optional.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                    </label>

                    <label class="giga-co-control-card giga-co-control-card-checkbox">
                        <input type="checkbox" name="giga_co_order_notes_enabled" value="1" <?php checked(get_option('giga_co_order_notes_enabled', true), 1); ?>>
                        <span class="giga-co-control-copy">
                            <strong><?php echo esc_html__('Show order notes', 'giga-checkout-optimizer'); ?></strong>
                            <small><?php echo esc_html__('Hide the optional notes textarea if it does not help most orders.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                    </label>
                </div>
            </div>

            <div class="giga-co-two-column-grid">
                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <h3><?php echo esc_html__('Why These Controls Matter', 'giga-checkout-optimizer'); ?></h3>
                    </div>
                    <ul class="giga-co-action-list giga-co-action-list-static">
                        <li><?php echo esc_html__('Multi-step checkout reduces perceived complexity by breaking decisions into smaller moments.', 'giga-checkout-optimizer'); ?></li>
                        <li><?php echo esc_html__('Early email emphasis can create commitment sooner, especially for mobile-first stores.', 'giga-checkout-optimizer'); ?></li>
                        <li><?php echo esc_html__('Optional phone and order notes settings let you remove friction without deleting useful fields entirely.', 'giga-checkout-optimizer'); ?></li>
                    </ul>
                </section>

                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <h3><?php echo esc_html__('Recommended Flow', 'giga-checkout-optimizer'); ?></h3>
                    </div>
                    <ul class="giga-co-detail-list">
                        <li><strong><?php echo esc_html__('Lead with contact:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html__('Move email earlier when follow-up communication and account creation matter.', 'giga-checkout-optimizer'); ?></li>
                        <li><strong><?php echo esc_html__('Trim low-value asks:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html__('Keep phone and notes optional unless your store operations truly need them.', 'giga-checkout-optimizer'); ?></li>
                        <li><strong><?php echo esc_html__('Guide the path:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html__('Turn on multi-step checkout for stores with longer shipping or payment selections.', 'giga-checkout-optimizer'); ?></li>
                    </ul>
                </section>
            </div>
        </section>
        <?php
    }

    /**
     * Render recovery settings.
     */
    private static function render_recovery_settings() {
        $multistep_enabled = (bool) get_option('giga_co_multistep_enabled', false);
        $consent_enabled   = (bool) get_option('giga_co_email_capture_consent_enabled', false);
        $recovery_state    = self::get_recovery_readiness($multistep_enabled, $consent_enabled);
        ?>
        <section id="recovery" class="giga-co-settings-panel">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('Recovery & Privacy', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Keep recovery customer-friendly and submission-safe by making consent explicit and data handling transparent.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <div class="giga-co-two-column-grid">
                <section class="giga-co-settings-card giga-co-recovery-card">
                    <div class="giga-co-card-header">
                        <div>
                            <h3><?php echo esc_html__('Opt-in Email Save', 'giga-checkout-optimizer'); ?></h3>
                            <p><?php echo esc_html__('This is the current recovery foundation built into the plugin. It should stay opt-in only.', 'giga-checkout-optimizer'); ?></p>
                        </div>
                        <span class="giga-co-status-pill <?php echo 100 === (int) $recovery_state['percentage'] ? 'giga-co-status-pill-live' : 'giga-co-status-pill-muted'; ?>" data-giga-co-recovery-panel-state><?php echo esc_html($recovery_state['label']); ?></span>
                    </div>

                    <div class="giga-co-control-grid">
                        <label class="giga-co-control-card giga-co-control-card-checkbox giga-co-control-card-spotlight">
                            <input type="checkbox" name="giga_co_email_capture_consent_enabled" value="1" <?php checked($consent_enabled, true); ?>>
                            <span class="giga-co-control-copy">
                                <strong><?php echo esc_html__('Offer opt-in email save', 'giga-checkout-optimizer'); ?></strong>
                                <small><?php echo esc_html__('Show a clear consent checkbox so shoppers can choose to save progress and return later. When disabled, the plugin will not store checkout emails.', 'giga-checkout-optimizer'); ?></small>
                            </span>
                        </label>

                        <div class="giga-co-detail-block">
                            <strong><?php echo esc_html__('Customer-facing behavior', 'giga-checkout-optimizer'); ?></strong>
                            <p><?php echo esc_html__('Email storage only becomes available inside the guided multi-step checkout. The shopper must check the consent box before any email is written to the database.', 'giga-checkout-optimizer'); ?></p>
                        </div>

                        <div class="giga-co-detail-block">
                            <strong><?php echo esc_html__('Current readiness', 'giga-checkout-optimizer'); ?></strong>
                            <p data-giga-co-recovery-description><?php echo esc_html($recovery_state['description']); ?></p>
                        </div>
                    </div>
                </section>

                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <h3><?php echo esc_html__('Privacy Safeguards', 'giga-checkout-optimizer'); ?></h3>
                    </div>
                    <ul class="giga-co-detail-list">
                        <li><strong><?php echo esc_html__('Storage:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html__('Saved checkout emails remain in the local WordPress database.', 'giga-checkout-optimizer'); ?></li>
                        <li><strong><?php echo esc_html__('Disclosure:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html__('The site owner should describe this optional storage in the site privacy policy.', 'giga-checkout-optimizer'); ?></li>
                        <li><strong><?php echo esc_html__('Compliance:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html__('Exporter and eraser hooks are already registered for the stored recovery data.', 'giga-checkout-optimizer'); ?></li>
                        <li><strong><?php echo esc_html__('Submission posture:', 'giga-checkout-optimizer'); ?></strong> <?php echo esc_html__('No email is captured automatically and no outbound recovery messaging is sent by the plugin today.', 'giga-checkout-optimizer'); ?></li>
                    </ul>
                </section>
            </div>

            <section class="giga-co-settings-card">
                <div class="giga-co-card-header">
                    <div>
                        <h3><?php echo esc_html__('Future Recovery Guardrails', 'giga-checkout-optimizer'); ?></h3>
                        <p><?php echo esc_html__('Use these constraints when you expand into abandoned-cart or follow-up tooling later.', 'giga-checkout-optimizer'); ?></p>
                    </div>
                    <span class="giga-co-status-pill giga-co-status-pill-muted"><?php echo esc_html__('Roadmap', 'giga-checkout-optimizer'); ?></span>
                </div>
                <ul class="giga-co-action-list giga-co-action-list-static">
                    <li><?php echo esc_html__('Keep explicit consent separate from general checkout acceptance so customers understand exactly what they are agreeing to.', 'giga-checkout-optimizer'); ?></li>
                    <li><?php echo esc_html__('Version consent copy if automated reminder flows are added later, and store the accepted version with each record.', 'giga-checkout-optimizer'); ?></li>
                    <li><?php echo esc_html__('Add retention windows, resend limits, and unsubscribe handling before introducing any reminder campaigns.', 'giga-checkout-optimizer'); ?></li>
                </ul>
            </section>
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
                <p><?php echo esc_html__('Start with a preset, preview it on checkout without saving, then deepen the setup in Field Manager or Trust & Design.', 'giga-checkout-optimizer'); ?></p>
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
                                <span><?php echo esc_html(!empty($preview['multistep_enabled']) ? __('3-step flow', 'giga-checkout-optimizer') : __('Single-page flow', 'giga-checkout-optimizer')); ?></span>
                            </div>
                            <div class="giga-co-button-row">
                                <button type="button" class="button giga-co-apply-preset" data-preset="<?php echo esc_attr($preset_id); ?>"><?php echo esc_html__('Apply Preset', 'giga-checkout-optimizer'); ?></button>
                                <a href="<?php echo esc_url(Giga_CO_Config::get_preset_preview_url($preset_id)); ?>" class="button" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Preview', 'giga-checkout-optimizer'); ?></a>
                            </div>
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
        $available_order_fields    = Giga_CO_Fields::get_available_order_fields();
        $fields_to_remove          = Giga_CO_Fields::get_normalized_fields_to_remove();
        ?>
        <section id="fields" class="giga-co-settings-panel">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('Field Management', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Hide safe secondary fields, drag core fields into a better order, and rewrite the copy shoppers see.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <div class="giga-co-two-column-grid giga-co-three-column-grid">
                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <h3><?php echo esc_html__('Hide Billing Fields', 'giga-checkout-optimizer'); ?></h3>
                    </div>
                    <div class="giga-co-checklist-grid">
                        <?php foreach ($available_billing_fields as $field_key => $field_name) : ?>
                            <label class="giga-co-check-item">
                                <input type="checkbox" data-giga-co-remove-toggle name="giga_co_fields_to_remove[<?php echo esc_attr($field_key); ?>]" value="1" <?php checked(!empty($fields_to_remove[$field_key]), 1); ?>>
                                <span><?php echo esc_html($field_name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <h3><?php echo esc_html__('Hide Shipping Fields', 'giga-checkout-optimizer'); ?></h3>
                    </div>
                    <div class="giga-co-checklist-grid">
                        <?php foreach ($available_shipping_fields as $field_key => $field_name) : ?>
                            <label class="giga-co-check-item">
                                <input type="checkbox" data-giga-co-remove-toggle name="giga_co_fields_to_remove[<?php echo esc_attr($field_key); ?>]" value="1" <?php checked(!empty($fields_to_remove[$field_key]), 1); ?>>
                                <span><?php echo esc_html($field_name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="giga-co-settings-card">
                    <div class="giga-co-card-header">
                        <h3><?php echo esc_html__('Hide Optional Notes', 'giga-checkout-optimizer'); ?></h3>
                    </div>
                    <div class="giga-co-checklist-grid">
                        <?php foreach ($available_order_fields as $field_key => $field_name) : ?>
                            <label class="giga-co-check-item">
                                <input type="checkbox" data-giga-co-remove-toggle name="giga_co_fields_to_remove[<?php echo esc_attr($field_key); ?>]" value="1" <?php checked(!empty($fields_to_remove[$field_key]), 1); ?>>
                                <span><?php echo esc_html($field_name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <section class="giga-co-settings-card giga-co-sortable-card">
                <div class="giga-co-card-header">
                    <h3><?php echo esc_html__('Field Order', 'giga-checkout-optimizer'); ?></h3>
                    <p><?php echo esc_html__('Drag fields into the order you want them rendered. The lists save as one combined order map.', 'giga-checkout-optimizer'); ?></p>
                </div>
                <div class="giga-co-two-column-grid">
                    <?php self::render_field_order_list('billing', __('Billing Order', 'giga-checkout-optimizer')); ?>
                    <?php self::render_field_order_list('shipping', __('Shipping Order', 'giga-checkout-optimizer')); ?>
                </div>
                <div class="giga-co-one-column-grid">
                    <?php self::render_field_order_list('order', __('Additional Fields Order', 'giga-checkout-optimizer')); ?>
                </div>
            </section>

            <?php self::render_field_customization_table('billing', __('Billing Field Copy & Rules', 'giga-checkout-optimizer')); ?>
            <?php self::render_field_customization_table('shipping', __('Shipping Field Copy & Rules', 'giga-checkout-optimizer')); ?>
            <?php self::render_field_customization_table('order', __('Additional Field Copy & Rules', 'giga-checkout-optimizer')); ?>
        </section>
        <?php
    }

    /**
     * Render trust badges settings.
     */
    private static function render_trust_badges_settings() {
        $trust_badges    = Giga_CO_Trust_Badges::get_trust_badges();
        $saved_badges    = Giga_CO_Trust_Badges::get_normalized_badge_settings();
        $positions       = Giga_CO_Trust_Badges::get_positions();
        $style_settings  = Giga_CO_Trust_Badges::get_style_settings();
        ?>
        <section id="trust-badges" class="giga-co-settings-panel">
            <div class="giga-co-panel-header">
                <h2><?php echo esc_html__('Trust Badge Messaging', 'giga-checkout-optimizer'); ?></h2>
                <p><?php echo esc_html__('Enable any of the five badge types, edit the copy, choose the position, and set a shared visual style.', 'giga-checkout-optimizer'); ?></p>
            </div>

            <section class="giga-co-settings-card">
                <div class="giga-co-card-header">
                    <h3><?php echo esc_html__('Shared Badge Style', 'giga-checkout-optimizer'); ?></h3>
                </div>
                <div class="giga-co-control-grid giga-co-control-grid-wide">
                    <label class="giga-co-control-card">
                        <span class="giga-co-control-copy">
                            <strong><?php echo esc_html__('Color mode', 'giga-checkout-optimizer'); ?></strong>
                            <small><?php echo esc_html__('Use theme-friendly defaults or provide custom colors for every badge.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                        <select name="giga_co_trust_badge_style[color_mode]">
                            <option value="theme" <?php selected($style_settings['color_mode'], 'theme'); ?>><?php echo esc_html__('Use theme-friendly colors', 'giga-checkout-optimizer'); ?></option>
                            <option value="custom" <?php selected($style_settings['color_mode'], 'custom'); ?>><?php echo esc_html__('Use custom colors', 'giga-checkout-optimizer'); ?></option>
                        </select>
                    </label>

                    <label class="giga-co-control-card">
                        <span class="giga-co-control-copy">
                            <strong><?php echo esc_html__('Icon style', 'giga-checkout-optimizer'); ?></strong>
                            <small><?php echo esc_html__('Choose between outline icons or filled icons.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                        <select name="giga_co_trust_badge_style[icon_style]">
                            <option value="outline" <?php selected($style_settings['icon_style'], 'outline'); ?>><?php echo esc_html__('Outline', 'giga-checkout-optimizer'); ?></option>
                            <option value="filled" <?php selected($style_settings['icon_style'], 'filled'); ?>><?php echo esc_html__('Filled', 'giga-checkout-optimizer'); ?></option>
                        </select>
                    </label>

                    <label class="giga-co-control-card giga-co-color-control">
                        <span class="giga-co-control-copy">
                            <strong><?php echo esc_html__('Accent color', 'giga-checkout-optimizer'); ?></strong>
                            <small><?php echo esc_html__('Used for icons and highlights when custom mode is active.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                        <input type="color" name="giga_co_trust_badge_style[accent]" value="<?php echo esc_attr($style_settings['accent']); ?>">
                    </label>

                    <label class="giga-co-control-card giga-co-color-control">
                        <span class="giga-co-control-copy">
                            <strong><?php echo esc_html__('Heading color', 'giga-checkout-optimizer'); ?></strong>
                            <small><?php echo esc_html__('Sets the main ink color for badge copy.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                        <input type="color" name="giga_co_trust_badge_style[ink]" value="<?php echo esc_attr($style_settings['ink']); ?>">
                    </label>

                    <label class="giga-co-control-card giga-co-color-control">
                        <span class="giga-co-control-copy">
                            <strong><?php echo esc_html__('Body text color', 'giga-checkout-optimizer'); ?></strong>
                            <small><?php echo esc_html__('Used for supporting badge copy and metadata.', 'giga-checkout-optimizer'); ?></small>
                        </span>
                        <input type="color" name="giga_co_trust_badge_style[soft]" value="<?php echo esc_attr($style_settings['soft']); ?>">
                    </label>
                </div>
            </section>

            <div class="giga-co-badge-grid giga-co-badge-grid-full">
                <?php foreach ($trust_badges as $badge_id => $badge) : ?>
                    <?php $badge_settings = isset($saved_badges[$badge_id]) ? $saved_badges[$badge_id] : array(); ?>
                    <article class="giga-co-badge-card giga-co-badge-card-expanded">
                        <label class="giga-co-badge-toggle">
                            <input type="checkbox" data-giga-co-badge-toggle name="giga_co_trust_badges[<?php echo esc_attr($badge_id); ?>][enabled]" value="1" <?php checked(!empty($badge_settings['enabled']), true); ?>>
                            <span>
                                <strong><?php echo esc_html($badge['name']); ?></strong>
                                <small><?php echo esc_html__('Shown to customers during checkout.', 'giga-checkout-optimizer'); ?></small>
                            </span>
                        </label>

                        <div class="giga-co-form-grid giga-co-form-grid-compact">
                            <label class="giga-co-field-inline">
                                <span><?php echo esc_html__('Badge text', 'giga-checkout-optimizer'); ?></span>
                                <input type="text" name="giga_co_trust_badges[<?php echo esc_attr($badge_id); ?>][text]" value="<?php echo esc_attr($badge_settings['text']); ?>">
                            </label>

                            <label class="giga-co-field-inline">
                                <span><?php echo esc_html__('Position', 'giga-checkout-optimizer'); ?></span>
                                <select name="giga_co_trust_badges[<?php echo esc_attr($badge_id); ?>][position]">
                                    <?php foreach ($positions as $position_key => $position_label) : ?>
                                        <option value="<?php echo esc_attr($position_key); ?>" <?php selected($badge_settings['position'], $position_key); ?>><?php echo esc_html($position_label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>

                            <label class="giga-co-field-inline">
                                <span><?php echo esc_html__('Custom selector', 'giga-checkout-optimizer'); ?></span>
                                <input type="text" name="giga_co_trust_badges[<?php echo esc_attr($badge_id); ?>][custom_selector]" value="<?php echo esc_attr($badge_settings['custom_selector']); ?>" placeholder=".checkout-sidebar .custom-slot">
                            </label>

                            <?php if ('customer_count' === $badge_id) : ?>
                                <label class="giga-co-field-inline">
                                    <span><?php echo esc_html__('Customer count', 'giga-checkout-optimizer'); ?></span>
                                    <input type="number" min="1" step="1" name="giga_co_trust_badges[<?php echo esc_attr($badge_id); ?>][count]" value="<?php echo esc_attr($badge_settings['count']); ?>">
                                </label>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    /**
     * Render a feature toggle card.
     *
     * @param string $name Field name.
     * @param string $title Card title.
     * @param string $description Card description.
     * @param bool   $enabled Current state.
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
            <span class="giga-co-feature-card-state" data-enabled-label="<?php echo esc_attr($enabled_label); ?>" data-disabled-label="<?php echo esc_attr($disabled_label); ?>"><?php echo esc_html($enabled ? $enabled_label : $disabled_label); ?></span>
        </label>
        <?php
    }

    /**
     * Render a sortable field order list.
     *
     * @param string $section Section slug.
     * @param string $title Section title.
     */
    private static function render_field_order_list($section, $title) {
        $fields      = Giga_CO_Fields::get_configurable_fields_by_section($section);
        $field_order = Giga_CO_Fields::get_normalized_field_order();
        $ordered     = array();

        foreach ($field_order as $field_key) {
            if (isset($fields[$field_key])) {
                $ordered[$field_key] = $fields[$field_key];
            }
        }

        ?>
        <section class="giga-co-settings-card giga-co-order-card">
            <div class="giga-co-card-header">
                <h3><?php echo esc_html($title); ?></h3>
            </div>
            <ul class="giga-co-sortable-list" data-giga-co-sortable>
                <?php foreach ($ordered as $field_key => $field) : ?>
                    <li class="giga-co-sortable-item">
                        <span class="giga-co-sort-handle" aria-hidden="true">&#x2630;</span>
                        <span><?php echo esc_html($field['label']); ?></span>
                        <input type="hidden" name="giga_co_field_order[]" value="<?php echo esc_attr($field_key); ?>">
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php
    }

    /**
     * Render field customization controls for one section.
     *
     * @param string $section Section slug.
     * @param string $title Section title.
     */
    private static function render_field_customization_table($section, $title) {
        $fields       = Giga_CO_Fields::get_configurable_fields_by_section($section);
        $field_config = Giga_CO_Fields::get_normalized_field_config();
        ?>
        <section class="giga-co-settings-card giga-co-field-config-card">
            <div class="giga-co-card-header">
                <h3><?php echo esc_html($title); ?></h3>
            </div>
            <div class="giga-co-field-config-table">
                <div class="giga-co-field-config-head">
                    <span><?php echo esc_html__('Field', 'giga-checkout-optimizer'); ?></span>
                    <span><?php echo esc_html__('Label', 'giga-checkout-optimizer'); ?></span>
                    <span><?php echo esc_html__('Placeholder', 'giga-checkout-optimizer'); ?></span>
                    <span><?php echo esc_html__('Required', 'giga-checkout-optimizer'); ?></span>
                    <span><?php echo esc_html__('Visible', 'giga-checkout-optimizer'); ?></span>
                </div>
                <?php foreach ($fields as $field_key => $field) : ?>
                    <?php $config = isset($field_config[$field_key]) ? $field_config[$field_key] : array(); ?>
                    <div class="giga-co-field-config-row">
                        <span class="giga-co-field-name"><?php echo esc_html($field['label']); ?></span>
                        <input type="text" name="giga_co_field_config[<?php echo esc_attr($field_key); ?>][label]" value="<?php echo esc_attr($config['label']); ?>">
                        <input type="text" name="giga_co_field_config[<?php echo esc_attr($field_key); ?>][placeholder]" value="<?php echo esc_attr($config['placeholder']); ?>">
                        <label class="giga-co-switch-cell">
                            <?php if (!empty($field['supports_required'])) : ?>
                                <input type="hidden" name="giga_co_field_config[<?php echo esc_attr($field_key); ?>][required]" value="0">
                            <?php endif; ?>
                            <input type="checkbox" name="giga_co_field_config[<?php echo esc_attr($field_key); ?>][required]" value="1" <?php checked(!empty($config['required']), true); ?> <?php disabled(empty($field['supports_required']), true); ?>>
                            <span><?php echo !empty($field['supports_required']) ? esc_html__('Required', 'giga-checkout-optimizer') : esc_html__('Locked', 'giga-checkout-optimizer'); ?></span>
                        </label>
                        <label class="giga-co-switch-cell">
                            <?php if (!empty($field['supports_visibility'])) : ?>
                                <input type="hidden" name="giga_co_field_config[<?php echo esc_attr($field_key); ?>][visible]" value="0">
                            <?php endif; ?>
                            <input type="checkbox" name="giga_co_field_config[<?php echo esc_attr($field_key); ?>][visible]" value="1" <?php checked(!empty($config['visible']), true); ?> <?php disabled(empty($field['supports_visibility']), true); ?>>
                            <span><?php echo !empty($field['supports_visibility']) ? esc_html__('Visible', 'giga-checkout-optimizer') : esc_html__('Always shown', 'giga-checkout-optimizer'); ?></span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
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
            'standard' => '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><line x1="7" y1="12" x2="17" y2="12"></line><line x1="12" y1="7" x2="12" y2="17"></line></svg>',
            'maximum' => '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><path d="m8 12 2.5 2.5L16 9"></path></svg>',
        );

        return isset($icons[$preset_id]) ? $icons[$preset_id] : '';
    }

    /**
     * Save the Field Manager page settings.
     */
    private function save_field_manager_settings() {
        update_option('giga_co_fields_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_fields_enabled', 'boolean', false)));
        $this->save_field_settings();
    }

    /**
     * Save the Trust & Design page settings.
     */
    private function save_design_settings() {
        update_option('giga_co_trust_badges_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_trust_badges_enabled', 'boolean', false)));
        update_option('giga_co_email_capture_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_email_capture_enabled', 'boolean', false)));
        update_option('giga_co_multistep_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_multistep_enabled', 'boolean', false)));
        update_option('giga_co_email_capture_consent_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_email_capture_consent_enabled', 'boolean', false)));
        update_option(
            'giga_co_email_capture_position',
            self::sanitize_email_capture_position(Giga_CO_Security::get_post_value('giga_co_email_capture_position', 'key', 'step1'))
        );

        $this->save_multistep_style_settings();
    }

    /**
     * Save the multi-step progress style settings.
     */
    private function save_multistep_style_settings() {
        update_option(
            'giga_co_multistep_style',
            self::sanitize_multistep_style_setting(Giga_CO_Security::get_post_array('giga_co_multistep_style'))
        );
    }

    /**
     * Save the license settings.
     */
    private function save_license_settings() {
        update_option(
            'giga_co_license_key',
            self::sanitize_license_key_setting(Giga_CO_Security::get_post_value('giga_co_license_key', 'text', ''))
        );
    }

    /**
     * Save feature toggles and general settings.
     */
    private function save_general_settings() {
        update_option('giga_co_fields_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_fields_enabled', 'boolean', false)));
        update_option('giga_co_trust_badges_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_trust_badges_enabled', 'boolean', false)));
        update_option('giga_co_email_capture_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_email_capture_enabled', 'boolean', false)));
        update_option('giga_co_multistep_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_multistep_enabled', 'boolean', false)));
        update_option('giga_co_phone_field_required', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_phone_field_required', 'boolean', false)));
        update_option('giga_co_order_notes_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_order_notes_enabled', 'boolean', false)));
        update_option('giga_co_email_capture_consent_enabled', self::sanitize_boolean_setting(Giga_CO_Security::get_post_value('giga_co_email_capture_consent_enabled', 'boolean', false)));
        update_option(
            'giga_co_email_capture_position',
            self::sanitize_email_capture_position(Giga_CO_Security::get_post_value('giga_co_email_capture_position', 'key', 'step1'))
        );
    }

    /**
     * Save field settings.
     */
    private function save_field_settings() {
        $fields_to_remove = Giga_CO_Security::get_post_array('giga_co_fields_to_remove');
        $field_config     = Giga_CO_Security::get_post_array('giga_co_field_config');
        $field_order      = Giga_CO_Security::get_post_array('giga_co_field_order');

        $normalized_remove = Giga_CO_Fields::get_normalized_fields_to_remove($fields_to_remove);
        $normalized_config = Giga_CO_Fields::get_normalized_field_config($field_config);
        $normalized_order  = Giga_CO_Fields::get_normalized_field_order($field_order);

        if (isset($normalized_config['billing_phone'])) {
            $normalized_remove['billing_phone'] = empty($normalized_config['billing_phone']['visible']);
            update_option('giga_co_phone_field_required', !empty($normalized_config['billing_phone']['required']));
        }

        if (isset($normalized_config['order_comments'])) {
            $normalized_remove['order_comments'] = empty($normalized_config['order_comments']['visible']);
            update_option('giga_co_order_notes_enabled', !empty($normalized_config['order_comments']['visible']));
        }

        update_option('giga_co_fields_to_remove', $normalized_remove);
        update_option('giga_co_field_config', $normalized_config);
        update_option('giga_co_field_order', $normalized_order);
    }

    /**
     * Save trust badge settings.
     */
    private function save_trust_badge_settings() {
        $submitted_badges = Giga_CO_Security::get_post_array('giga_co_trust_badges');
        $badges           = Giga_CO_Trust_Badges::get_trust_badges();
        $positions        = array_keys(Giga_CO_Trust_Badges::get_positions());
        $normalized       = array();

        foreach ($badges as $badge_id => $badge) {
            $badge_settings = isset($submitted_badges[$badge_id]) ? (array) $submitted_badges[$badge_id] : array();
            $position       = isset($badge_settings['position']) ? sanitize_text_field($badge_settings['position']) : $badge['position'];

            if (!in_array($position, $positions, true)) {
                $position = $badge['position'];
            }

            $normalized[$badge_id] = array(
                'enabled'         => isset($badge_settings['enabled']),
                'text'            => isset($badge_settings['text']) ? sanitize_text_field($badge_settings['text']) : $badge['text'],
                'position'        => $position,
                'custom_selector' => isset($badge_settings['custom_selector']) ? sanitize_text_field($badge_settings['custom_selector']) : '',
                'count'           => isset($badge_settings['count']) ? absint($badge_settings['count']) : (!empty($badge['count']) ? absint($badge['count']) : 0),
            );
        }

        $submitted_style = Giga_CO_Security::get_post_array('giga_co_trust_badge_style');
        $style_settings  = Giga_CO_Trust_Badges::get_style_settings($submitted_style);

        update_option('giga_co_trust_badges', $normalized);
        update_option('giga_co_trust_badge_style', $style_settings);
    }

    /**
     * Sanitize a preset option value.
     *
     * @param mixed $value Raw value.
     * @return string
     */
    public static function sanitize_preset_setting($value) {
        $preset_id = sanitize_key($value);

        return Giga_CO_Presets::get_preset($preset_id) ? $preset_id : 'standard';
    }

    /**
     * Sanitize a boolean settings value.
     *
     * @param mixed $value Raw value.
     * @return bool
     */
    public static function sanitize_boolean_setting($value) {
        return (bool) rest_sanitize_boolean($value);
    }

    /**
     * Sanitize the email capture position setting.
     *
     * @param mixed $value Raw value.
     * @return string
     */
    public static function sanitize_email_capture_position($value) {
        $value = sanitize_key($value);

        return in_array($value, array('step1', 'step2'), true) ? $value : 'step1';
    }

    /**
     * Sanitize trust badge settings.
     *
     * @param mixed $value Raw value.
     * @return array
     */
    public static function sanitize_trust_badges_setting($value) {
        return Giga_CO_Trust_Badges::get_normalized_badge_settings(is_array($value) ? $value : array());
    }

    /**
     * Sanitize trust badge style settings.
     *
     * @param mixed $value Raw value.
     * @return array
     */
    public static function sanitize_trust_badge_style_setting($value) {
        return Giga_CO_Trust_Badges::get_style_settings(is_array($value) ? $value : array());
    }

    /**
     * Sanitize multi-step style settings.
     *
     * @param mixed $value Raw value.
     * @return array
     */
    public static function sanitize_multistep_style_setting($value) {
        return Giga_CO_Config::get_multistep_style_settings(is_array($value) ? $value : array());
    }

    /**
     * Sanitize removable field settings.
     *
     * @param mixed $value Raw value.
     * @return array
     */
    public static function sanitize_fields_to_remove_setting($value) {
        return Giga_CO_Fields::get_normalized_fields_to_remove(is_array($value) ? $value : array());
    }

    /**
     * Sanitize field configuration settings.
     *
     * @param mixed $value Raw value.
     * @return array
     */
    public static function sanitize_field_config_setting($value) {
        return Giga_CO_Fields::get_normalized_field_config(is_array($value) ? $value : array());
    }

    /**
     * Sanitize field order settings.
     *
     * @param mixed $value Raw value.
     * @return array
     */
    public static function sanitize_field_order_setting($value) {
        return Giga_CO_Fields::get_normalized_field_order(is_array($value) ? $value : array());
    }

    /**
     * Sanitize a stored license key.
     *
     * @param mixed $value Raw value.
     * @return string
     */
    public static function sanitize_license_key_setting($value) {
        $value = strtoupper(sanitize_text_field((string) $value));

        return preg_replace('/[^A-Z0-9-]/', '', $value);
    }

    /**
     * Get studio coverage signals for the settings workspace.
     *
     * @param int $enabled_feature_count Enabled feature count.
     * @param int $removed_fields_count Removed field count.
     * @param int $enabled_badges_count Enabled badge count.
     * @return array
     */
    private static function get_workspace_signals($enabled_feature_count, $removed_fields_count, $enabled_badges_count) {
        $feature_total  = 4;
        $field_total    = count(Giga_CO_Fields::get_normalized_fields_to_remove());
        $badge_total    = count(Giga_CO_Trust_Badges::get_trust_badges());
        $recovery_state = self::get_recovery_readiness();

        return array(
            array(
                'id'          => 'modules',
                'label'       => __('Module depth', 'giga-checkout-optimizer'),
                'value'       => sprintf(__('%1$d / %2$d', 'giga-checkout-optimizer'), $enabled_feature_count, $feature_total),
                'percentage'  => self::get_percentage($enabled_feature_count, $feature_total),
                'description' => __('How many major checkout layers are currently active.', 'giga-checkout-optimizer'),
            ),
            array(
                'id'          => 'fields',
                'label'       => __('Field simplification', 'giga-checkout-optimizer'),
                'value'       => sprintf(__('%1$d / %2$d', 'giga-checkout-optimizer'), $removed_fields_count, $field_total),
                'percentage'  => self::get_percentage($removed_fields_count, $field_total),
                'description' => __('How much non-essential checkout weight is already trimmed out.', 'giga-checkout-optimizer'),
            ),
            array(
                'id'          => 'badges',
                'label'       => __('Proof coverage', 'giga-checkout-optimizer'),
                'value'       => sprintf(__('%1$d / %2$d', 'giga-checkout-optimizer'), $enabled_badges_count, $badge_total),
                'percentage'  => self::get_percentage($enabled_badges_count, $badge_total),
                'description' => __('How much reassurance is visible around the decision to pay.', 'giga-checkout-optimizer'),
            ),
            array(
                'id'          => 'recovery',
                'label'       => __('Recovery readiness', 'giga-checkout-optimizer'),
                'value'       => $recovery_state['value'],
                'percentage'  => $recovery_state['percentage'],
                'description' => $recovery_state['description'],
            ),
        );
    }

    /**
     * Get a simple average workspace score.
     *
     * @param array $signals Coverage signal array.
     * @return int
     */
    private static function get_workspace_score($signals) {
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
     * Get high-level checkout impact summaries for the sidebar.
     *
     * @param bool $multistep_enabled Whether multi-step checkout is enabled.
     * @param int  $removed_fields_count Removed field count.
     * @param int  $enabled_badges_count Enabled badge count.
     * @return array
     */
    private static function get_checkout_impact_rows($multistep_enabled, $removed_fields_count, $enabled_badges_count) {
        return array(
            array(
                'step'        => '01',
                'label'       => __('Contact', 'giga-checkout-optimizer'),
                'value'       => get_option('giga_co_email_capture_enabled', true) ? __('Lead early', 'giga-checkout-optimizer') : __('Default flow', 'giga-checkout-optimizer'),
                'description' => get_option('giga_co_email_capture_enabled', true)
                    ? __('Email appears earlier to create commitment sooner in the journey.', 'giga-checkout-optimizer')
                    : __('Contact details stay in WooCommerce’s native sequence.', 'giga-checkout-optimizer'),
            ),
            array(
                'step'        => '02',
                'label'       => __('Structure', 'giga-checkout-optimizer'),
                'value'       => $multistep_enabled ? __('Guided steps', 'giga-checkout-optimizer') : __('Single page', 'giga-checkout-optimizer'),
                'description' => $multistep_enabled
                    ? __('Customers move through contact, shipping, and payment in smaller decisions.', 'giga-checkout-optimizer')
                    : sprintf(__('The form stays on one page with %d hidden low-value fields.', 'giga-checkout-optimizer'), $removed_fields_count),
            ),
            array(
                'step'        => '03',
                'label'       => __('Payment', 'giga-checkout-optimizer'),
                'value'       => sprintf(__('%d trust cues', 'giga-checkout-optimizer'), $enabled_badges_count),
                'description' => $enabled_badges_count > 0
                    ? __('Trust content reinforces the order decision near the final action.', 'giga-checkout-optimizer')
                    : __('Payment currently relies on the default WooCommerce reassurance only.', 'giga-checkout-optimizer'),
            ),
        );
    }

    /**
     * Get the current recovery readiness state.
     *
     * @param bool|null $multistep_enabled Optional multi-step state.
     * @param bool|null $consent_enabled Optional consent state.
     * @return array
     */
    private static function get_recovery_readiness($multistep_enabled = null, $consent_enabled = null) {
        if (null === $multistep_enabled) {
            $multistep_enabled = (bool) get_option('giga_co_multistep_enabled', false);
        }

        if (null === $consent_enabled) {
            $consent_enabled = (bool) get_option('giga_co_email_capture_consent_enabled', false);
        }

        if ($multistep_enabled && $consent_enabled) {
            return array(
                'label'       => __('Active', 'giga-checkout-optimizer'),
                'value'       => __('Live', 'giga-checkout-optimizer'),
                'percentage'  => 100,
                'description' => __('Guided checkout and opt-in email save are both active, so the recovery prompt can appear at the right time without automatic capture.', 'giga-checkout-optimizer'),
            );
        }

        if ($consent_enabled) {
            return array(
                'label'       => __('Configured', 'giga-checkout-optimizer'),
                'value'       => __('Consent ready', 'giga-checkout-optimizer'),
                'percentage'  => 70,
                'description' => __('Opt-in email save is configured, but multi-step checkout is still off so the recovery prompt is not currently surfaced.', 'giga-checkout-optimizer'),
            );
        }

        return array(
            'label'       => __('Off', 'giga-checkout-optimizer'),
            'value'       => __('Not collecting', 'giga-checkout-optimizer'),
            'percentage'  => 25,
            'description' => __('No checkout emails are stored today. The privacy-safe recovery foundation exists but is intentionally inactive.', 'giga-checkout-optimizer'),
        );
    }

    /**
     * Convert current and total values to a percentage.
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
     * Count enabled feature modules.
     *
     * @return int
     */
    private static function get_enabled_feature_count() {
        $count = 0;

        foreach (array(
            'giga_co_fields_enabled',
            'giga_co_trust_badges_enabled',
            'giga_co_email_capture_enabled',
            'giga_co_multistep_enabled',
        ) as $option_key) {
            if (get_option($option_key, false)) {
                $count++;
            }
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
}
