<?php
/**
 * Uninstall plugin
 *
 * @package WooCommerce_Smart_Discounts
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin settings
delete_option('wcsd_settings');

// Delete all product meta keys
delete_post_meta_by_key('_wcsd_discount_enabled');
delete_post_meta_by_key('_wcsd_discount_type');
delete_post_meta_by_key('_wcsd_discount_value');

// Clear any cached data
wp_cache_flush();
