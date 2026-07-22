<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCSD_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }
    
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Discount Settings', 'discountflow-studio-for-woocommerce'),
            __('Discount Settings', 'discountflow-studio-for-woocommerce'),
            'manage_options',
            'wcsd-settings',
            array($this, 'render_settings_page')
        );
    }
    
    public function enqueue_assets($hook) {
        if ($hook !== 'woocommerce_page_wcsd-settings') {
            return;
        }
        
        wp_enqueue_style('wcsd-admin-css', WCSD_PLUGIN_URL . 'css/admin.css', array(), WCSD_VERSION);
        wp_enqueue_script('wcsd-admin-js', WCSD_PLUGIN_URL . 'js/admin.js', array('jquery'), WCSD_VERSION, true);
        
        // Pass translatable strings to JavaScript
        wp_localize_script('wcsd-admin-js', 'wcsd_i18n', array(
            'min_qty'          => esc_html__('Min Qty:', 'discountflow-studio-for-woocommerce'),
            'max_qty'          => esc_html__('Max Qty:', 'discountflow-studio-for-woocommerce'),
            'discount_pct'     => esc_html__('Discount %:', 'discountflow-studio-for-woocommerce'),
            'label_optional'   => esc_html__('Label (optional):', 'discountflow-studio-for-woocommerce'),
            'label_placeholder'=> esc_html__('e.g. 2 or 3 products', 'discountflow-studio-for-woocommerce'),
            'remove'           => esc_html__('Remove', 'discountflow-studio-for-woocommerce'),
            'min_one_rule'     => esc_html__('You must have at least one discount rule.', 'discountflow-studio-for-woocommerce'),
            'unlimited'        => esc_html__('0 = unlimited', 'discountflow-studio-for-woocommerce'),
        ));
    }
    
    public function register_settings() {
        register_setting('wcsd_settings_group', 'wcsd_settings', array($this, 'sanitize_settings'));
    }
    
    public function sanitize_settings($input) {
        $sanitized = array();
        
        // Global Discount
        $sanitized['global_discount_enabled'] = isset($input['global_discount_enabled']) ? true : false;
        $sanitized['global_discount_type'] = sanitize_text_field($input['global_discount_type'] ?? 'percentage');
        $sanitized['global_discount_value'] = floatval($input['global_discount_value'] ?? 0);
        
        // Quantity Discount
        $sanitized['quantity_discount_enabled'] = isset($input['quantity_discount_enabled']) ? true : false;
        $sanitized['use_custom_rules'] = isset($input['use_custom_rules']) && $input['use_custom_rules'] === 'yes';
        
        $sanitized['coupon_code'] = sanitize_text_field($input['coupon_code'] ?? 'SAVE20');
        $sanitized['coupon_code_enabled'] = isset($input['coupon_code_enabled']) ? true : false;
        $sanitized['coupon_discount_type'] = in_array($input['coupon_discount_type'] ?? 'percentage', array('percentage', 'fixed'), true) ? $input['coupon_discount_type'] : 'percentage';
        $sanitized['coupon_discount_amount'] = floatval($input['coupon_discount_amount'] ?? 0);
        $sanitized['promo_text_prefix'] = sanitize_text_field($input['promo_text_prefix'] ?? 'Online exclusive. Use Code:');
        $sanitized['promo_text_suffix'] = sanitize_text_field($input['promo_text_suffix'] ?? 'in basket');
        
        // Auto-create WooCommerce coupon if enabled
        if ($sanitized['coupon_code_enabled'] && !empty($sanitized['coupon_code'])) {
            $this->create_woocommerce_coupon($sanitized);
        }
        
        // Quantity Rules
        if (isset($input['use_predefined_rules']) && $input['use_predefined_rules'] === 'yes') {
            // Use predefined rules: 10% for 2-3, 15% for 4+
            $sanitized['use_predefined_rules'] = true;
            $sanitized['quantity_discount_rules'] = array(
                array('min_qty' => 2, 'max_qty' => 3, 'discount' => 10, 'label' => '2 or 3 products'),
                array('min_qty' => 4, 'max_qty' => 0, 'discount' => 15, 'label' => '4 or more products'),
            );
        } else {
            $sanitized['use_predefined_rules'] = false;
            if ($sanitized['use_custom_rules'] && isset($input['quantity_rules']) && is_array($input['quantity_rules'])) {
                foreach ($input['quantity_rules'] as $rule) {
                    if (!empty($rule['min_qty']) && !empty($rule['discount'])) {
                        $sanitized['quantity_discount_rules'][] = array(
                            'min_qty' => intval($rule['min_qty']),
                            'max_qty' => intval($rule['max_qty'] ?? 0),
                            'discount' => floatval($rule['discount']),
                            'label' => sanitize_text_field($rule['label'] ?? '')
                        );
                    }
                }
            } else {
                $sanitized['quantity_discount_rules'] = array();
            }
        }
        
        return $sanitized;
    }
    
    public function render_settings_page() {
        $settings = get_option('wcsd_settings', array());
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form method="post" action="options.php">
                <?php settings_fields('wcsd_settings_group'); ?>
                
                <!-- Global Discount Section -->
                <div class="wcsd-section">
                    <h2><?php echo esc_html__('1. Global Discount (All Products)', 'discountflow-studio-for-woocommerce'); ?></h2>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php echo esc_html__('Enable Global Discount', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="wcsd_settings[global_discount_enabled]" value="1" <?php checked($settings['global_discount_enabled'] ?? false); ?>>
                                    <?php echo esc_html__('Enable discount for all products', 'discountflow-studio-for-woocommerce'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Discount Type', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <select name="wcsd_settings[global_discount_type]">
                                    <option value="percentage" <?php selected($settings['global_discount_type'] ?? 'percentage', 'percentage'); ?>><?php echo esc_html__('Percentage (%)', 'discountflow-studio-for-woocommerce'); ?></option>
                                    <option value="fixed" <?php selected($settings['global_discount_type'] ?? 'percentage', 'fixed'); ?>><?php echo esc_html__('Fixed Amount', 'discountflow-studio-for-woocommerce'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Discount Value', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <input type="number" step="0.01" name="wcsd_settings[global_discount_value]" value="<?php echo esc_attr($settings['global_discount_value'] ?? 0); ?>" class="small-text">
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- Coupon Code Section -->
                <div class="wcsd-section">
                    <h2><?php echo esc_html__('3. Coupon Code Settings', 'discountflow-studio-for-woocommerce'); ?></h2>
                    <p class="description"><?php echo esc_html__('Configure the promo code displayed on product pages. Example: Online exclusive. Use Code: SAVE20 in basket', 'discountflow-studio-for-woocommerce'); ?></p>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php echo esc_html__('Enable Coupon Code Display', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="wcsd_settings[coupon_code_enabled]" value="1" <?php checked($settings['coupon_code_enabled'] ?? true); ?>>
                                    <?php echo esc_html__('Show coupon code in promotional banner', 'discountflow-studio-for-woocommerce'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Coupon Code', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <input type="text" name="wcsd_settings[coupon_code]" value="<?php echo esc_attr($settings['coupon_code'] ?? 'SAVE20'); ?>" class="regular-text" style="text-transform: uppercase;">
                                <p class="description"><?php echo esc_html__('Enter the coupon code customers should use at checkout.', 'discountflow-studio-for-woocommerce'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Discount Type', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <select name="wcsd_settings[coupon_discount_type]" class="regular-select">
                                    <option value="percentage" <?php selected($settings['coupon_discount_type'] ?? 'percentage', 'percentage'); ?>><?php echo esc_html__('Percentage (%)', 'discountflow-studio-for-woocommerce'); ?></option>
                                    <option value="fixed" <?php selected($settings['coupon_discount_type'] ?? 'percentage', 'fixed'); ?>><?php echo esc_html__('Fixed Amount', 'discountflow-studio-for-woocommerce'); ?></option>
                                </select>
                                <p class="description"><?php echo esc_html__('Choose whether the coupon gives a percentage discount or a fixed amount off.', 'discountflow-studio-for-woocommerce'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Discount Amount', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <input type="number" step="0.01" min="0" name="wcsd_settings[coupon_discount_amount]" value="<?php echo esc_attr($settings['coupon_discount_amount'] ?? 10); ?>" class="small-text">
                                <p class="description"><?php echo esc_html__('Enter the coupon value. For percentage select %, for fixed amount select fixed.', 'discountflow-studio-for-woocommerce'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Promo Text', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <input type="text" name="wcsd_settings[promo_text_prefix]" value="<?php echo esc_attr($settings['promo_text_prefix'] ?? 'Online exclusive. Use Code:'); ?>" class="regular-text">
                                <p class="description"><?php echo esc_html__('Text before the coupon code. Example: "Online exclusive. Use Code:"', 'discountflow-studio-for-woocommerce'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Promo Text Suffix', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <input type="text" name="wcsd_settings[promo_text_suffix]" value="<?php echo esc_attr($settings['promo_text_suffix'] ?? 'in basket'); ?>" class="regular-text">
                                <p class="description"><?php echo esc_html__('Text after the coupon code. Example: "in basket"', 'discountflow-studio-for-woocommerce'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- Quantity Discount Section -->
                <div class="wcsd-section">
                    <h2><?php echo esc_html__('4. Quantity Based Discount', 'discountflow-studio-for-woocommerce'); ?></h2>
                    <p class="description"><?php echo esc_html__('Set discounts based on number of products in cart.', 'discountflow-studio-for-woocommerce'); ?></p>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php echo esc_html__('Enable Quantity Discount', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="wcsd_settings[quantity_discount_enabled]" value="1" <?php checked($settings['quantity_discount_enabled'] ?? false); ?>>
                                    <?php echo esc_html__('Enable quantity based discount', 'discountflow-studio-for-woocommerce'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php echo esc_html__('Use Predefined Rules', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" id="wcsd-predefined-rules-toggle" name="wcsd_settings[use_predefined_rules]" value="yes" <?php checked($settings['use_predefined_rules'] ?? false); ?>>
                                    <?php echo esc_html__('Use default tiered discount rules (10% off 2–3 products, 15% off 4+ products)', 'discountflow-studio-for-woocommerce'); ?>
                                </label>
                                <p class="description" id="wcsd-predefined-desc" style="<?php echo ($settings['use_predefined_rules'] ?? false) ? '' : 'display:none;'; ?>">
                                    <strong>10% off</strong> 2 or 3 products<br>
                                    <strong>15% off</strong> 4 or more products
                                </p>
                            </td>
                        </tr>
                        <tr id="wcsd-custom-rules-toggle-row" style="<?php echo ($settings['use_predefined_rules'] ?? false) ? 'display:none;' : ''; ?>">
                            <th scope="row"><?php echo esc_html__('Enable Custom Discount Rules', 'discountflow-studio-for-woocommerce'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" id="wcsd-custom-rules-toggle" name="wcsd_settings[use_custom_rules]" value="yes" <?php checked($settings['use_custom_rules'] ?? true); ?>>
                                    <?php echo esc_html__('Enable custom quantity discount rules', 'discountflow-studio-for-woocommerce'); ?>
                                </label>
                            </td>
                        </tr>
                    </table>
                    
                    <div id="wcsd-custom-rules-section" style="<?php echo ($settings['use_predefined_rules'] ?? false) ? 'display:none;' : (($settings['use_custom_rules'] ?? true) ? '' : 'display:none;'); ?>">
                        <h3><?php echo esc_html__('Custom Discount Rules', 'discountflow-studio-for-woocommerce'); ?></h3>
                        <div id="wcsd-quantity-rules">
                            <?php
                            $rules = $settings['quantity_discount_rules'] ?? array();
                            if (empty($rules)) {
                                $rules = array(array('min_qty' => 2, 'max_qty' => 3, 'discount' => 10, 'label' => '2 or 3 products'));
                            }
                            foreach ($rules as $index => $rule) :
                            ?>
                            <div class="wcsd-rule-row">
                                <label>
                                    <?php echo esc_html__('Min Qty:', 'discountflow-studio-for-woocommerce'); ?>
                                    <input type="number" name="wcsd_settings[quantity_rules][<?php echo esc_attr($index); ?>][min_qty]" value="<?php echo esc_attr($rule['min_qty']); ?>" class="small-text">
                                </label>
                                <label>
                                    <?php echo esc_html__('Max Qty:', 'discountflow-studio-for-woocommerce'); ?>
                                    <input type="number" name="wcsd_settings[quantity_rules][<?php echo esc_attr($index); ?>][max_qty]" value="<?php echo esc_attr($rule['max_qty'] ?? 0); ?>" class="small-text" placeholder="0=unlimited">
                                </label>
                                <label>
                                    <?php echo esc_html__('Discount %:', 'discountflow-studio-for-woocommerce'); ?>
                                    <input type="number" step="0.01" name="wcsd_settings[quantity_rules][<?php echo esc_attr($index); ?>][discount]" value="<?php echo esc_attr($rule['discount']); ?>" class="small-text">
                                </label>
                                 <label>
                                    <?php echo esc_html__('Label (optional):', 'discountflow-studio-for-woocommerce'); ?>
                                    <input type="text" name="wcsd_settings[quantity_rules][<?php echo esc_attr($index); ?>][label]" value="<?php echo esc_attr($rule['label'] ?? ''); ?>" class="regular-text" placeholder="<?php esc_attr_e('e.g. 2 or 3 products', 'discountflow-studio-for-woocommerce'); ?>">
                                </label>
                                <button type="button" class="button wcsd-remove-rule"><?php echo esc_html__('Remove', 'discountflow-studio-for-woocommerce'); ?></button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="button" id="wcsd-add-rule"><?php echo esc_html__('Add Rule', 'discountflow-studio-for-woocommerce'); ?></button>
                    </div>
                </div>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Create or update WooCommerce coupon programmatically
     */
    private function create_woocommerce_coupon($settings) {
        // Check if WooCommerce is active
        if (!class_exists('WC_Coupon')) {
            return;
        }
        
        $coupon_code = strtoupper(sanitize_text_field($settings['coupon_code'] ?? ''));
        
        // Check if coupon already exists
        $existing_coupon = get_posts(array(
            'post_type'      => 'shop_coupon',
            'posts_per_page' => 1,
            'title'          => $coupon_code,
            'post_status'    => 'publish',
            'fields'         => 'ids',
        ));
        
        if (!empty($existing_coupon)) {
            $coupon_id = $existing_coupon[0];
        } else {
            // Create new coupon
            $coupon = new WC_Coupon();
            $coupon->set_code($coupon_code);
            $coupon->set_description(esc_html__('Auto-generated by DiscountFlow Studio for WooCommerce plugin', 'discountflow-studio-for-woocommerce'));
            $coupon_id = $coupon->save();
        }
        
        if ($coupon_id) {
            $coupon = new WC_Coupon($coupon_id);
            
            $rules = $settings['quantity_discount_rules'] ?? array();
            $coupon_type = $settings['coupon_discount_type'] ?? 'percentage';
            $coupon_amount = floatval($settings['coupon_discount_amount'] ?? 0);
            
            // Get the highest discount from rules
            $max_discount = 0;
            foreach ($rules as $rule) {
                if ($rule['discount'] > $max_discount) {
                    $max_discount = $rule['discount'];
                }
            }
            
            // Set coupon properties
            if ($coupon_type === 'fixed') {
                $coupon->set_discount_type('fixed_cart');
                $coupon->set_amount($coupon_amount > 0 ? $coupon_amount : 1);
            } else {
                $coupon->set_discount_type('percent');
                $coupon->set_amount($coupon_amount > 0 ? $coupon_amount : ($max_discount > 0 ? $max_discount : 15));
            }
            $coupon->set_free_shipping(false);
            $coupon->set_individual_use(false);
            $coupon->set_exclude_sale_items(false);
            
            // Set usage limits
            $coupon->set_usage_limit(0); // Unlimited usage
            $coupon->set_usage_limit_per_user(0); // Unlimited per user
            
            // Set validity (optional - no expiry)
            $coupon->set_date_expires(null);
            
            $coupon->save();
        }
    }
}

