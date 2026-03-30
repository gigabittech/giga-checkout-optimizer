<?php
/**
 * Plugin Name: Giga Checkout Optimizer
 * Plugin URI: https://gigabithosting.com/giga-checkout-optimizer
 * Description: Lightweight WooCommerce checkout improvements with presets, trust badges, field cleanup, and earlier email emphasis.
 * Version: 1.0.0
 * Author: Gigabit Hosting
 * Author URI: https://gigabithosting.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: giga-checkout-optimizer
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * WC requires at least: 8.0
 * WC tested up to: 10.6
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('GIGA_CO_VERSION', '1.0.0');
define('GIGA_CO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GIGA_CO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GIGA_CO_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('GIGA_CO_PLUGIN_FILE', __FILE__);

add_action(
    'before_woocommerce_init',
    function() {
        if (!class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            return;
        }

        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
);

/**
 * Main Giga Checkout Optimizer Class
 */
class Giga_Checkout_Optimizer {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->includes();
        Giga_CO_I18n::get_instance();
        Giga_CO_Security::get_instance();
        $this->init_hooks();
    }

    /**
     * Include required files
     */
    private function includes() {
        // Core classes
        require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-activator.php';
        require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-deactivator.php';
        require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-security.php';
        require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-i18n.php';
        require_once GIGA_CO_PLUGIN_DIR . 'includes/class-giga-co-frontend.php';
        
        // Feature classes
        require_once GIGA_CO_PLUGIN_DIR . 'includes/features/class-giga-co-presets.php';
        require_once GIGA_CO_PLUGIN_DIR . 'includes/features/class-giga-co-fields.php';
        require_once GIGA_CO_PLUGIN_DIR . 'includes/features/class-giga-co-trust-badges.php';
        require_once GIGA_CO_PLUGIN_DIR . 'includes/features/class-giga-co-email-capture.php';
        
        // Admin classes
        require_once GIGA_CO_PLUGIN_DIR . 'includes/admin/class-giga-co-admin.php';
        require_once GIGA_CO_PLUGIN_DIR . 'includes/admin/class-giga-co-settings.php';
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array('Giga_CO_Activator', 'activate'));
        register_deactivation_hook(__FILE__, array('Giga_CO_Deactivator', 'deactivate'));
        add_action('init', array($this, 'init'));
    }

    /**
     * Initialize plugin
     */
    public function init() {
        // Initialize features
        Giga_CO_Presets::get_instance();
        Giga_CO_Fields::get_instance();
        Giga_CO_Trust_Badges::get_instance();
        Giga_CO_Email_Capture::get_instance();
        Giga_CO_Frontend::get_instance();
        
        // Initialize admin
        if (is_admin()) {
            Giga_CO_Admin::get_instance();
            Giga_CO_Settings::get_instance();
        }
    }
}

/**
 * Initialize the plugin
 */
function giga_checkout_optimizer() {
    return Giga_Checkout_Optimizer::get_instance();
}

// Start the plugin
giga_checkout_optimizer();
