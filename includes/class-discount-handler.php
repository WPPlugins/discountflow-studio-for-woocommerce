<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCSD_Discount_Handler {
    
    public function __construct() {
        // Apply discounts to product prices
        add_filter('woocommerce_product_get_price', array($this, 'apply_discount'), 10, 2);
        add_filter('woocommerce_product_variation_get_price', array($this, 'apply_discount'), 10, 2);
        
        // Cart discounts
        add_action('woocommerce_before_calculate_totals', array($this, 'apply_cart_discounts'));
        add_filter('woocommerce_cart_item_price', array($this, 'display_cart_item_price'), 10, 3);
        add_filter('woocommerce_cart_item_subtotal', array($this, 'display_cart_item_subtotal'), 10, 3);
        
        // Checkout
        add_action('woocommerce_review_order_before_order_total', array($this, 'display_checkout_discount'));
    }
    
    /**
     * Apply discount to product price
     */
    public function apply_discount($price, $product) {
        if (empty($price)) {
            return $price;
        }
        
        $original_price = floatval($price);
        $discounted_price = $this->calculate_discounted_price($original_price, $product);
        
        return $discounted_price;
    }
    
    /**
     * Calculate discounted price
     */
    public function calculate_discounted_price($price, $product = null) {
        $settings = get_option('wcsd_settings', array());
        $original_price = floatval($price);
        $best_price = $original_price;
        
        // Check specific product discount
        if ($product) {
            $product_discount = $this->get_product_discount($product);
            if ($product_discount > 0) {
                $best_price = min($best_price, $original_price * (1 - ($product_discount / 100)));
            }
        }
        
        // Check global discount
        if ($settings['global_discount_enabled'] ?? false) {
            $global_value = floatval($settings['global_discount_value'] ?? 0);
            if (($settings['global_discount_type'] ?? 'percentage') === 'percentage') {
                $best_price = min($best_price, $original_price * (1 - ($global_value / 100)));
            } else {
                $best_price = min($best_price, max(0, $original_price - $global_value));
            }
        }
        
        return $best_price;
    }
    
    /**
     * Get product specific discount percentage
     */
    private function get_product_discount($product) {
        $enabled = get_post_meta($product->get_id(), '_wcsd_discount_enabled', true);
        
        if ($enabled !== 'yes') {
            return 0;
        }
        
        $type = get_post_meta($product->get_id(), '_wcsd_discount_type', true);
        $value = floatval(get_post_meta($product->get_id(), '_wcsd_discount_value', true));
        
        if ($type === 'percentage') {
            return $value;
        } else {
            // Fixed amount - convert to percentage based on current price
            $price = floatval($product->get_regular_price());
            if ($price > 0) {
                return ($value / $price) * 100;
            }
        }
        
        return 0;
    }
    
    /**
     * Apply quantity-based discounts to cart
     */
    public function apply_cart_discounts($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }
        
        if (did_action('woocommerce_before_calculate_totals') >= 2) {
            return;
        }
        
        $settings = get_option('wcsd_settings', array());
        
        if (!($settings['quantity_discount_enabled'] ?? false)) {
            WC()->session->set('wcsd_quantity_discount', 0);
            $this->reset_cart_item_prices($cart);
            return;
        }
        
        $cart_count = $cart->get_cart_contents_count();
        $discount_percent = $this->get_quantity_discount($cart_count, $settings);
        
        if ($discount_percent > 0) {
            WC()->session->set('wcsd_quantity_discount', $discount_percent);
            
            foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
                $product = $cart_item['data'];
                $regular_price = floatval($product->get_regular_price());
                $discounted_price = $regular_price * (1 - ($discount_percent / 100));
                
                $cart_item['data']->set_price($discounted_price);
            }
        } else {
            WC()->session->set('wcsd_quantity_discount', 0);
            $this->reset_cart_item_prices($cart);
        }
    }
    
    /**
     * Get discount based on cart quantity
     */
    private function get_quantity_discount($cart_count, $settings) {
        $rules = $settings['quantity_discount_rules'] ?? array();
        $applicable_discount = 0;
        
        foreach ($rules as $rule) {
            if ($cart_count >= $rule['min_qty'] && $rule['discount'] > $applicable_discount) {
                $applicable_discount = $rule['discount'];
            }
        }
        
        return $applicable_discount;
    }
    
    /**
     * Reset cart item prices when quantity discount is disabled or not applicable.
     */
    private function reset_cart_item_prices($cart) {
        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            $product = $cart_item['data'];
            $regular_price = floatval($product->get_regular_price());
            $price = $this->calculate_discounted_price($regular_price, $product);
            $product->set_price($price);
        }
    }
    
    /**
     * Display discounted price in cart
     */
    public function display_cart_item_price($price_html, $cart_item, $cart_item_key) {
        $product = $cart_item['data'];
        $regular_price = $product->get_regular_price();
        $current_price = $product->get_price();
        
        if ($regular_price > $current_price) {
            $price_html = '<del>' . wc_price($regular_price) . '</del> <ins>' . wc_price($current_price) . '</ins>';
            
            $discount = round((1 - ($current_price / $regular_price)) * 100, 2);
            if ($discount > 0) {
                $price_html .= ' <span class="wcsd-cart-discount">(-' . esc_html($discount) . '%)</span>';
            }
        }
        
        return $price_html;
    }
    
    /**
     * Display discounted subtotal in cart
     */
    public function display_cart_item_subtotal($subtotal, $cart_item, $cart_item_key) {
        return $subtotal;
    }
    
    /**
     * Display discount info on checkout
     */
    public function display_checkout_discount() {
        $discount_percent = WC()->session->get('wcsd_quantity_discount', 0);
        
        if ($discount_percent > 0) {
            ?>
            <tr class="wcsd-checkout-discount">
                <th><?php echo esc_html__('Quantity Discount', 'discountflow-studio-for-woocommerce'); ?></th>
                <td><span class="woocommerce-Price-amount amount">-<?php echo esc_html($discount_percent); ?>%</span></td>
            </tr>
            <?php
        }
    }
    
    /**
     * Get current discount percentage for a product
     */
    public static function get_product_discount_percentage($product) {
        $settings = get_option('wcsd_settings', array());
        $discount = 0;
        
        // Check specific product discount
        $enabled = get_post_meta($product->get_id(), '_wcsd_discount_enabled', true);
        if ($enabled === 'yes') {
            $type = get_post_meta($product->get_id(), '_wcsd_discount_type', true);
            $value = floatval(get_post_meta($product->get_id(), '_wcsd_discount_value', true));
            
            if ($type === 'percentage') {
                $discount = $value;
            } else {
                $price = floatval($product->get_regular_price());
                if ($price > 0) {
                    $discount = ($value / $price) * 100;
                }
            }
        }
        
        // Check global discount
        if ($settings['global_discount_enabled'] ?? false) {
            if (($settings['global_discount_type'] ?? 'percentage') === 'percentage') {
                $discount = max($discount, $settings['global_discount_value'] ?? 0);
            }
        }
        
        return round($discount, 2);
    }
}

