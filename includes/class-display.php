<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCSD_Display {
    
    public function __construct() {
        // Display discount badge on shop loop (top left corner)
        add_action('woocommerce_before_shop_loop_item_title', array($this, 'display_discount_badge'), 10);
        
        // Display promo banner below product title on shop page
        add_action('woocommerce_after_shop_loop_item_title', array($this, 'display_shop_promo_banner'), 15);
        
        // Display promo banner after add to cart button on single product page
        add_action('woocommerce_after_add_to_cart_form', array($this, 'display_promo_banner'), 15);
        
        // Modify price display to show discount
        add_filter('woocommerce_get_price_html', array($this, 'modify_price_html'), 10, 2);
        
        // Enqueue frontend styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }
    
    /**
     * Enqueue frontend assets
     */
    public function enqueue_assets() {
        if (!is_woocommerce() && !is_cart() && !is_checkout()) {
            return;
        }
        
        wp_enqueue_style('wcsd-frontend-css', WCSD_PLUGIN_URL . 'css/frontend.css', array(), WCSD_VERSION);
    }
    
    /**
     * Display discount badge on product (Shop page)
     */
    public function display_discount_badge() {
        global $product;
        
        if (!$product) {
            return;
        }
        
        $discount = WCSD_Discount_Handler::get_product_discount_percentage($product);
        
        if ($discount > 0) {
            echo '<span class="wcsd-discount-badge">-' . esc_html($discount) . '% OFF</span>';
        }
    }
    
    /**
     * Display promotional banner on single product page
     */
    public function display_promo_banner() {
        global $product;
        
        if (!$product) {
            return;
        }
        
        $settings = get_option('wcsd_settings', array());
        $rules = $settings['quantity_discount_rules'] ?? array();
        
        if (empty($rules)) {
            // Show single product discount if no quantity rules
            $discount = WCSD_Discount_Handler::get_product_discount_percentage($product);
            if ($discount > 0) {
                $discount_text = sprintf(
                    /* translators: %s: discount percentage */
                    __('<strong>%s%% off</strong> this product', 'discountflow-studio-for-woocommerce'),
                    esc_html($discount)
                );

                $this->render_promo_banner(
                    array(wp_kses_post($discount_text)),
                    $settings
                );
                return;
            }

            $coupon_enabled = $settings['coupon_code_enabled'] ?? true;
            $coupon_code = trim($settings['coupon_code'] ?? '');
            if ($coupon_enabled && $coupon_code !== '') {
                $this->render_promo_banner(array(), $settings);
            }
            return;
        }
        
        // Build discount lines from quantity rules
        $discount_lines = array();
        foreach ($rules as $rule) {
            $label = !empty($rule['label']) ? $rule['label'] : $this->get_quantity_text($rule['min_qty']);
            $discount_lines[] = sprintf(
                '<strong>%s%% off</strong> %s',
                esc_html($rule['discount']),
                esc_html($label)
            );
        }
        
        // Render the promotional banner if there are discount lines or coupon display is enabled
        $coupon_enabled = $settings['coupon_code_enabled'] ?? true;
        if (!empty($discount_lines) || $coupon_enabled) {
            $this->render_promo_banner($discount_lines, $settings);
        }
    }
    
    /**
     * Get quantity text based on min quantity
     */
    private function get_quantity_text($min_qty) {
        // Quantity label lookup table
        $qty_texts = array(
            2 => '2 or 3 products',
            3 => '2 or 3 products',
            4 => '4 or more products',
            5 => '5 or more products',
        );
        
        if (isset($qty_texts[$min_qty])) {
            return $qty_texts[$min_qty];
        }
        
        /* translators: %d: minimum quantity */
        return sprintf(esc_html__('Buy %d+', 'discountflow-studio-for-woocommerce'), $min_qty);
    }
    
    /**
     * Display compact promo banner on shop page (below product title)
     */
    public function display_shop_promo_banner() {
        global $product;
        
        if (!$product) {
            return;
        }
        
        $settings = get_option('wcsd_settings', array());
        $rules = $settings['quantity_discount_rules'] ?? array();
        
        // Build discount lines from quantity rules or product discount
        $discount_lines = array();
        
        if (!empty($rules)) {
            foreach ($rules as $rule) {
                $label = !empty($rule['label']) ? $rule['label'] : $this->get_quantity_text($rule['min_qty']);
                $discount_lines[] = sprintf(
                    '<strong>%s%% off</strong> %s',
                    esc_html($rule['discount']),
                    esc_html($label)
                );
            }
        } else {
            // Show single product discount if no quantity rules
            $discount = WCSD_Discount_Handler::get_product_discount_percentage($product);
            if ($discount > 0) {
                $discount_lines[] = sprintf('<strong>%s%% off</strong> this product', $discount);
            }
        }
        
        $coupon_enabled = $settings['coupon_code_enabled'] ?? true;

        // Render compact banner for shop
        if (!empty($discount_lines) || $coupon_enabled) {
            $this->render_shop_promo_banner($discount_lines, $settings);
        }
    }
    
    /**
     * Render compact promotional banner for shop page
     */
    private function render_shop_promo_banner($discount_lines, $settings) {
        $coupon_enabled = $settings['coupon_code_enabled'] ?? true;
        $coupon_code = trim($settings['coupon_code'] ?? '');
        $promo_prefix = $settings['promo_text_prefix'] ?? 'Online exclusive. Use Code:';
        $promo_suffix = $settings['promo_text_suffix'] ?? 'in basket';
        ?>
<div class="wcsd-promo-banner wcsd-shop-promo">
    <div class="wcsd-promo-icon">
        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path
                d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58.55 0 1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41 0-.55-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z" />
        </svg>
    </div>
    <div class="wcsd-promo-text">
        <?php foreach ($discount_lines as $line) : ?>
        <p class="wcsd-promo-discount-line"><?php echo wp_kses_post($line); ?></p>
        <?php endforeach; ?>
        <?php if ($coupon_enabled && $coupon_code !== '') : ?>
        <p class="wcsd-promo-code-info">
            <?php echo esc_html($promo_prefix); ?>
            <span class="wcsd-promo-code"><?php echo esc_html(strtoupper($coupon_code)); ?></span>
            <?php echo esc_html($promo_suffix); ?>
        </p>
        <?php endif; ?>
    </div>
</div>
<?php
    }
    
    /**
     * Render the promotional banner HTML (single product page)
     */
    private function render_promo_banner($discount_lines, $settings) {
        // Support both single line (string) or multiple lines (array)
        if (!is_array($discount_lines)) {
            $discount_lines = array($discount_lines);
        }
        
        $coupon_enabled = $settings['coupon_code_enabled'] ?? true;
        $coupon_code = $settings['coupon_code'] ?? 'SAVE20';
        $promo_prefix = $settings['promo_text_prefix'] ?? 'Online exclusive. Use Code:';
        $promo_suffix = $settings['promo_text_suffix'] ?? 'in basket';
        ?>
<div class="wcsd-promo-banner wcsd-single-product-promo">
    <div class="wcsd-promo-icon">
        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path
                d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58.55 0 1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41 0-.55-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z" />
        </svg>
    </div>
    <div class="wcsd-promo-text">
        <?php foreach ($discount_lines as $line) : ?>
        <p class="wcsd-promo-discount-line"><?php echo wp_kses_post($line); ?></p>
        <?php endforeach; ?>
        <?php if ($coupon_enabled) : ?>
        <p class="wcsd-promo-code-info">
            <?php echo esc_html($promo_prefix); ?>
            <span class="wcsd-promo-code"><?php echo esc_html(strtoupper($coupon_code)); ?></span>
            <?php echo esc_html($promo_suffix); ?>
        </p>
        <?php endif; ?>
    </div>
</div>
<?php
    }
    
    /**
     * Modify price HTML to show discount
     */
    public function modify_price_html($price_html, $product) {
        $regular_price = floatval($product->get_regular_price());
        $sale_price = floatval($product->get_price());
        
        if ($regular_price > $sale_price && $sale_price > 0) {
            $discount = round((1 - ($sale_price / $regular_price)) * 100, 2);
            
            if ($discount > 0) {
                /* translators: %s: discount percentage */
                $price_html .= ' <span class="wcsd-savings">' . sprintf(esc_html__('Save %s%%', 'discountflow-studio-for-woocommerce'), $discount) . '</span>';
            }
        }
        
        return $price_html;
    }
}
