<?php
/**
 * Giga Checkout Optimizer - Core Plugin Bootstrap
 *
 * Keeps the root plugin file lean and loads admin/public code conditionally.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Giga_CO_Plugin')) {
    class Giga_CO_Plugin {

        /**
         * Plugin singleton instance.
         *
         * @var Giga_CO_Plugin|null
         */
        private static $instance = null;

        /**
         * Whether the runtime has finished booting.
         *
         * @var bool
         */
        private $booted = false;

        /**
         * Get the singleton instance.
         *
         * @return Giga_CO_Plugin
         */
        public static function get_instance() {
            if (null === self::$instance) {
                self::$instance = new self();
            }

            return self::$instance;
        }

        /**
         * Activation hook callback.
         */
        public static function activate() {
            self::load_shared_dependencies();
            Giga_CO_Activator::activate();
        }

        /**
         * Deactivation hook callback.
         */
        public static function deactivate() {
            self::load_shared_dependencies();
            Giga_CO_Deactivator::deactivate();
        }

        /**
         * Constructor.
         */
        private function __construct() {
            self::load_shared_dependencies();

            add_action('plugins_loaded', array($this, 'run'));
        }

        /**
         * Boot plugin services once WordPress finishes loading plugins.
         */
        public function run() {
            if ($this->booted) {
                return;
            }

            Giga_CO_I18n::get_instance();
            Giga_CO_Security::get_instance();
            Giga_CO_Privacy::get_instance();

            if (!$this->is_woocommerce_available()) {
                $this->register_missing_woocommerce_notice();
                $this->booted = true;
                return;
            }

            Giga_CO_Presets::get_instance();
            Giga_CO_Fields::get_instance();
            Giga_CO_Trust_Badges::get_instance();
            Giga_CO_Email_Capture::get_instance();
            Giga_CO_Multistep::get_instance();

            if (is_admin() && !wp_doing_ajax()) {
                $this->load_admin_dependencies();
                Giga_CO_Admin::get_instance();
                Giga_CO_Settings::get_instance();
            } elseif (!is_admin()) {
                $this->load_public_dependencies();
                Giga_CO_Frontend::get_instance();
            }

            $this->booted = true;
        }

        /**
         * Load core files used in every context.
         */
        private static function load_shared_dependencies() {
            require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-config.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-activator.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-deactivator.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-security.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-i18n.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-privacy.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/features/class-giga-co-presets.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/features/class-giga-co-fields.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/features/class-giga-co-trust-badges.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/features/class-giga-co-email-capture.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/features/class-giga-co-multistep.php';
        }

        /**
         * Load admin-only classes.
         */
        private function load_admin_dependencies() {
            require_once GIGA_CO_PLUGIN_DIR . 'includes/admin/class-giga-co-admin.php';
            require_once GIGA_CO_PLUGIN_DIR . 'includes/admin/class-giga-co-settings.php';
        }

        /**
         * Load frontend-only classes.
         */
        private function load_public_dependencies() {
            require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-frontend.php';
        }

        /**
         * Check whether WooCommerce is available for runtime hooks.
         *
         * @return bool
         */
        private function is_woocommerce_available() {
            return class_exists('WooCommerce');
        }

        /**
         * Register a missing dependency notice for administrators.
         */
        private function register_missing_woocommerce_notice() {
            if (!is_admin() || wp_doing_ajax()) {
                return;
            }

            add_action('admin_notices', array($this, 'render_missing_woocommerce_notice'));
        }

        /**
         * Render the missing WooCommerce notice.
         */
        public function render_missing_woocommerce_notice() {
            if (!Giga_CO_Security::verify_capability('activate_plugins')) {
                return;
            }

            echo '<div class="notice notice-error"><p>';
            echo esc_html__('Giga Checkout Optimizer requires WooCommerce to be installed and active. Plugin features are paused until WooCommerce is available.', 'giga-checkout-optimizer');
            echo '</p></div>';
        }
    }
}
