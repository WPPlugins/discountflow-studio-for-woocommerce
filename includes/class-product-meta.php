<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCSD_Product_Meta {
    
    public function __construct() {
        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        add_action('save_post', array($this, 'save_meta_data'));
    }
    
    public function add_meta_box() {
        add_meta_box(
            'wcsd_product_discount',
            __('2. Specific Product Discount', 'discountflow-studio-for-woocommerce'),
            array($this, 'render_meta_box'),
            'product',
            'side',
            'high'
        );
    }
    
    public function render_meta_box($post) {
        wp_nonce_field('wcsd_save_meta', 'wcsd_meta_nonce');
        
        $enabled = get_post_meta($post->ID, '_wcsd_discount_enabled', true);
        $type = get_post_meta($post->ID, '_wcsd_discount_type', true) ?: 'percentage';
        $value = get_post_meta($post->ID, '_wcsd_discount_value', true) ?: '';
        ?>
        <p>
            <label>
                <input type="checkbox" name="wcsd_discount_enabled" value="1" <?php checked($enabled, 'yes'); ?>>
                <?php echo esc_html__('Enable discount for this product', 'discountflow-studio-for-woocommerce'); ?>
            </label>
        </p>
        <p>
            <label for="wcsd_discount_type"><?php echo esc_html__('Discount Type:', 'discountflow-studio-for-woocommerce'); ?></label><br>
            <select name="wcsd_discount_type" id="wcsd_discount_type">
                <option value="percentage" <?php selected($type, 'percentage'); ?>><?php echo esc_html__('Percentage (%)', 'discountflow-studio-for-woocommerce'); ?></option>
                <option value="fixed" <?php selected($type, 'fixed'); ?>><?php echo esc_html__('Fixed Amount', 'discountflow-studio-for-woocommerce'); ?></option>
            </select>
        </p>
        <p>
            <label for="wcsd_discount_value"><?php echo esc_html__('Discount Value:', 'discountflow-studio-for-woocommerce'); ?></label><br>
            <input type="number" step="0.01" name="wcsd_discount_value" id="wcsd_discount_value" value="<?php echo esc_attr($value); ?>" class="widefat">
        </p>
        <?php
    }
    
    public function save_meta_data($post_id) {
        $nonce = isset($_POST['wcsd_meta_nonce']) ? sanitize_text_field(wp_unslash($_POST['wcsd_meta_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'wcsd_save_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_product', $post_id)) {
            return;
        }
        
        $enabled = isset($_POST['wcsd_discount_enabled']) ? 'yes' : 'no';
        update_post_meta($post_id, '_wcsd_discount_enabled', $enabled);
        
        if (isset($_POST['wcsd_discount_type'])) {
            update_post_meta($post_id, '_wcsd_discount_type', sanitize_text_field(wp_unslash($_POST['wcsd_discount_type'])));
        }
        
        if (isset($_POST['wcsd_discount_value'])) {
            update_post_meta($post_id, '_wcsd_discount_value', floatval(wp_unslash($_POST['wcsd_discount_value'])));
        }
    }
}

