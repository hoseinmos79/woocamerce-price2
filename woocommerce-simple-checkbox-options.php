<?php
/**
 * Plugin Name: ووکامرس - گزینه‌های ساده تیک دار
 * Plugin URI: 
 * Description: این افزونه امکان اضافه کردن هر تعداد گزینه (چک‌باکس) با قیمت مجزا به محصولات ووکامرس را فراهم می‌کند.
 * Version: 1.0
 * Author: hoseinmos
 * Text Domain: woocommerce-simple-checkbox-options
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * WC requires at least: 5.0
 * WC tested up to: 8.5
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    return;
}

class WooCommerce_Simple_Checkbox_Options {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
    }
    
    public function init() {
        // Add metabox to product edit page
        add_action('add_meta_boxes', array($this, 'add_product_metabox'));
        
        // Save metabox data
        add_action('save_post', array($this, 'save_product_metabox'));
        
        // Display options on product page
        add_action('woocommerce_before_add_to_cart_button', array($this, 'display_product_options'));
        
        // Add selected options to cart item data
        add_filter('woocommerce_add_cart_item_data', array($this, 'add_cart_item_data'), 10, 3);
        
        // Calculate cart item price
        add_action('woocommerce_before_calculate_totals', array($this, 'calculate_cart_item_price'));
        
        // Display options in cart
        add_filter('woocommerce_cart_item_name', array($this, 'display_cart_item_options'), 10, 3);
        
        // Display options in checkout
        add_filter('woocommerce_checkout_cart_item_quantity', array($this, 'display_checkout_item_options'), 10, 3);
        
        // Display options in order details
        add_action('woocommerce_order_item_meta_start', array($this, 'display_order_item_options'), 10, 4);
        
        // Add options to order item meta
        add_action('woocommerce_checkout_create_order_line_item', array($this, 'add_order_item_meta'), 10, 4);
    }
    
    /**
     * Add metabox to product edit page
     */
    public function add_product_metabox() {
        add_meta_box(
            'woocommerce_checkbox_options',
            'گزینه‌های تیک‌دار محصول',
            array($this, 'product_metabox_callback'),
            'product',
            'normal',
            'high'
        );
    }
    
    /**
     * Metabox callback function
     */
    public function product_metabox_callback($post) {
        wp_nonce_field('woocommerce_checkbox_options_nonce', 'woocommerce_checkbox_options_nonce');
        
        $options = get_post_meta($post->ID, '_checkbox_options', true);
        if (!is_array($options)) {
            $options = array();
        }
        
        echo '<div id="checkbox-options-container">';
        echo '<p>برای اضافه کردن گزینه‌های جدید، روی دکمه "افزودن گزینه" کلیک کنید.</p>';
        
        if (!empty($options)) {
            foreach ($options as $index => $option) {
                $this->render_option_row($index, $option);
            }
        }
        
        echo '</div>';
        echo '<button type="button" id="add-checkbox-option" class="button">افزودن گزینه</button>';
        
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var optionIndex = <?php echo count($options); ?>;
            
            $('#add-checkbox-option').click(function() {
                var optionHtml = '<?php echo addslashes($this->get_option_row_html('__INDEX__')); ?>';
                optionHtml = optionHtml.replace(/__INDEX__/g, optionIndex);
                $('#checkbox-options-container').append(optionHtml);
                optionIndex++;
            });
            
            $(document).on('click', '.remove-option', function() {
                $(this).closest('.option-row').remove();
            });
        });
        </script>
        
        <style>
        .option-row {
            border: 1px solid #ddd;
            padding: 15px;
            margin: 10px 0;
            background: #f9f9f9;
        }
        .option-row label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .option-row input[type="text"], .option-row input[type="number"] {
            width: 100%;
            max-width: 300px;
        }
        .remove-option {
            color: #a00;
            text-decoration: none;
            float: right;
        }
        .remove-option:hover {
            color: #dc3232;
        }
        </style>
        <?php
    }
    
    /**
     * Render option row
     */
    private function render_option_row($index, $option) {
        $title = isset($option['title']) ? $option['title'] : '';
        $price = isset($option['price']) ? $option['price'] : '';
        
        echo '<div class="option-row">';
        echo '<a href="#" class="remove-option">حذف</a>';
        echo '<label for="checkbox_option_title_' . $index . '">عنوان گزینه:</label>';
        echo '<input type="text" id="checkbox_option_title_' . $index . '" name="checkbox_options[' . $index . '][title]" value="' . esc_attr($title) . '" placeholder="مثال: گارانتی اضافی" />';
        echo '<label for="checkbox_option_price_' . $index . '">قیمت گزینه:</label>';
        echo '<input type="number" id="checkbox_option_price_' . $index . '" name="checkbox_options[' . $index . '][price]" value="' . esc_attr($price) . '" step="0.01" min="0" placeholder="0.00" />';
        echo '</div>';
    }
    
    /**
     * Get option row HTML for JavaScript
     */
    private function get_option_row_html($index) {
        $html = '<div class="option-row">';
        $html .= '<a href="#" class="remove-option">حذف</a>';
        $html .= '<label for="checkbox_option_title_' . $index . '">عنوان گزینه:</label>';
        $html .= '<input type="text" id="checkbox_option_title_' . $index . '" name="checkbox_options[' . $index . '][title]" value="" placeholder="مثال: گارانتی اضافی" />';
        $html .= '<label for="checkbox_option_price_' . $index . '">قیمت گزینه:</label>';
        $html .= '<input type="number" id="checkbox_option_price_' . $index . '" name="checkbox_options[' . $index . '][price]" value="" step="0.01" min="0" placeholder="0.00" />';
        $html .= '</div>';
        return $html;
    }
    
    /**
     * Save metabox data
     */
    public function save_product_metabox($post_id) {
        if (!isset($_POST['woocommerce_checkbox_options_nonce']) || 
            !wp_verify_nonce($_POST['woocommerce_checkbox_options_nonce'], 'woocommerce_checkbox_options_nonce')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        if (isset($_POST['checkbox_options']) && is_array($_POST['checkbox_options'])) {
            $options = array();
            foreach ($_POST['checkbox_options'] as $option) {
                if (!empty($option['title']) && is_numeric($option['price'])) {
                    $options[] = array(
                        'title' => sanitize_text_field($option['title']),
                        'price' => floatval($option['price'])
                    );
                }
            }
            update_post_meta($post_id, '_checkbox_options', $options);
        } else {
            delete_post_meta($post_id, '_checkbox_options');
        }
    }
    
    /**
     * Display options on product page
     */
    public function display_product_options() {
        global $product;
        
        $options = get_post_meta($product->get_id(), '_checkbox_options', true);
        if (empty($options) || !is_array($options)) {
            return;
        }
        
        echo '<div class="checkbox-options-wrapper" style="margin: 20px 0;">';
        echo '<h4>گزینه‌های اضافی:</h4>';
        
        foreach ($options as $index => $option) {
            $option_id = 'checkbox_option_' . $product->get_id() . '_' . $index;
            $price_formatted = wc_price($option['price']);
            
            echo '<div class="checkbox-option" style="margin: 10px 0;">';
            echo '<label for="' . $option_id . '" style="display: flex; align-items: center; cursor: pointer;">';
            echo '<input type="checkbox" id="' . $option_id . '" name="checkbox_options[]" value="' . $index . '" style="margin-left: 10px;" />';
            echo '<span>' . esc_html($option['title']) . ' - ' . $price_formatted . '</span>';
            echo '</label>';
            echo '</div>';
        }
        
        echo '</div>';
        
        // Add JavaScript for price calculation
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var basePrice = <?php echo $product->get_price(); ?>;
            var currencySymbol = '<?php echo get_woocommerce_currency_symbol(); ?>';
            
            function updatePrice() {
                var totalPrice = basePrice;
                $('input[name="checkbox_options[]"]:checked').each(function() {
                    var optionIndex = $(this).val();
                    var optionPrice = <?php echo json_encode(array_column($options, 'price')); ?>[optionIndex];
                    if (optionPrice) {
                        totalPrice += parseFloat(optionPrice);
                    }
                });
                
                $('.price .amount').text(currencySymbol + totalPrice.toFixed(2));
            }
            
            $('input[name="checkbox_options[]"]').change(updatePrice);
        });
        </script>
        <?php
    }
    
    /**
     * Add selected options to cart item data
     */
    public function add_cart_item_data($cart_item_data, $product_id, $variation_id) {
        if (isset($_POST['checkbox_options']) && is_array($_POST['checkbox_options'])) {
            $options = get_post_meta($product_id, '_checkbox_options', true);
            $selected_options = array();
            
            foreach ($_POST['checkbox_options'] as $option_index) {
                if (isset($options[$option_index])) {
                    $selected_options[] = $options[$option_index];
                }
            }
            
            if (!empty($selected_options)) {
                $cart_item_data['checkbox_options'] = $selected_options;
            }
        }
        
        return $cart_item_data;
    }
    
    /**
     * Calculate cart item price including options
     */
    public function calculate_cart_item_price($cart) {
        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            if (isset($cart_item['checkbox_options'])) {
                $base_price = $cart_item['data']->get_price();
                $options_price = 0;
                
                foreach ($cart_item['checkbox_options'] as $option) {
                    $options_price += $option['price'];
                }
                
                $cart_item['data']->set_price($base_price + $options_price);
            }
        }
    }
    
    /**
     * Display options in cart
     */
    public function display_cart_item_options($item_name, $cart_item, $cart_item_key) {
        if (isset($cart_item['checkbox_options']) && !empty($cart_item['checkbox_options'])) {
            $options_html = '<div class="checkbox-options-summary" style="margin-top: 5px; font-size: 0.9em; color: #666;">';
            foreach ($cart_item['checkbox_options'] as $option) {
                $options_html .= '<div>✓ ' . esc_html($option['title']) . ' - ' . wc_price($option['price']) . '</div>';
            }
            $options_html .= '</div>';
            $item_name .= $options_html;
        }
        
        return $item_name;
    }
    
    /**
     * Display options in checkout
     */
    public function display_checkout_item_options($quantity, $cart_item, $cart_item_key) {
        if (isset($cart_item['checkbox_options']) && !empty($cart_item['checkbox_options'])) {
            $options_html = '<div class="checkbox-options-summary" style="margin-top: 5px; font-size: 0.9em; color: #666;">';
            foreach ($cart_item['checkbox_options'] as $option) {
                $options_html .= '<div>✓ ' . esc_html($option['title']) . ' - ' . wc_price($option['price']) . '</div>';
            }
            $options_html .= '</div>';
            $quantity .= $options_html;
        }
        
        return $quantity;
    }
    
    /**
     * Add options to order item meta
     */
    public function add_order_item_meta($item, $cart_item_key, $values, $order) {
        if (isset($values['checkbox_options']) && !empty($values['checkbox_options'])) {
            foreach ($values['checkbox_options'] as $option) {
                $item->add_meta_data('گزینه: ' . $option['title'], wc_price($option['price']));
            }
        }
    }
    
    /**
     * Display options in order details
     */
    public function display_order_item_options($item_id, $item, $order, $plain_text) {
        if ($item->get_meta_data()) {
            foreach ($item->get_meta_data() as $meta) {
                if (strpos($meta->key, 'گزینه: ') === 0) {
                    $option_name = str_replace('گزینه: ', '', $meta->key);
                    echo '<div style="margin: 5px 0; color: #666;">';
                    echo '✓ ' . esc_html($option_name) . ' - ' . $meta->value;
                    echo '</div>';
                }
            }
        }
    }
}

// Initialize the plugin
new WooCommerce_Simple_Checkbox_Options();