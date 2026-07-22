<?php
/**
 * Plugin Name: DiscountFlow Studio for WooCommerce
 * Description: Smart discount management for WooCommerce — global discounts, product-specific rules, quantity-based tiered pricing, coupon codes, and promotional banners. No coding required.
 * Version: 1.0.1
 * Author: Prokash Sarker
 * Author URI: https://profiles.wordpress.org/prokashsarker2026/
 * Text Domain: discountflow-studio-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 7.0.2
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Define plugin constants
define('WCSD_VERSION', '1.0.1');
define('WCSD_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WCSD_PLUGIN_URL', plugin_dir_url(__FILE__));

// Check if WooCommerce is active
function wcsd_check_woocommerce() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            echo '<div class="error"><p>' . esc_html__('DiscountFlow Studio for WooCommerce requires WooCommerce to be installed and active.', 'discountflow-studio-for-woocommerce') . '</p></div>';
        });
        return false;
    }
    return true;
}

// Activation hook
register_activation_hook(__FILE__, 'wcsd_activate');
function wcsd_activate() {
    if (!class_exists('WooCommerce')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(esc_html__('DiscountFlow Studio for WooCommerce requires WooCommerce to be installed and active.', 'discountflow-studio-for-woocommerce'));
    }
    
    // Create default settings
    $default_settings = array(
        'global_discount_enabled' => false,
        'global_discount_type' => 'percentage',
        'global_discount_value' => 0,
        'quantity_discount_enabled' => false,
        'coupon_code_enabled' => true,
        'coupon_code' => 'SAVE20',
        'coupon_discount_type' => 'percentage',
        'coupon_discount_amount' => 10,
        'promo_text_prefix' => 'Online exclusive. Use Code:',
        'promo_text_suffix' => 'in basket',
        'quantity_discount_rules' => array(),
    );
    
    add_option('wcsd_settings', $default_settings);
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'wcsd_deactivate');
function wcsd_deactivate() {
    // Cleanup if needed
}

// Initialize plugin
add_action('plugins_loaded', 'wcsd_init');
function wcsd_init() {
    // Load plugin text domain for translations
    load_plugin_textdomain(
        'discountflow-studio-for-woocommerce',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages'
    );

    if (!wcsd_check_woocommerce()) {
        return;
    }
    
    // Load admin
    if (is_admin()) {
        require_once WCSD_PLUGIN_DIR . 'includes/class-admin.php';
        new WCSD_Admin();
        
        // Add product meta box
        require_once WCSD_PLUGIN_DIR . 'includes/class-product-meta.php';
        new WCSD_Product_Meta();
    }
    
    // Load frontend
    require_once WCSD_PLUGIN_DIR . 'includes/class-discount-handler.php';
    new WCSD_Discount_Handler();
    
    // Load display
    require_once WCSD_PLUGIN_DIR . 'includes/class-display.php';
    new WCSD_Display();
}

// Declare HPOS compatibility
add_action('before_woocommerce_init', function() {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});