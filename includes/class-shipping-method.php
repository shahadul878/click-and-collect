<?php
/**
 * Click & Collect Shipping Method
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Click & Collect Shipping Method Class
 */
class ClickAndCollect_Shipping_Method extends WC_Shipping_Method {

    /**
     * Constructor
     */
    public function __construct($instance_id = 0) {
        $this->id = 'click_collect_shipping';
        $this->instance_id = absint($instance_id);
        $this->method_title = __('Click & Collect', 'click-and-collect');
        $this->method_description = __('Allow customers to collect their orders from pickup points.', 'click-and-collect');
        $this->supports = array(
            'shipping-zones',
            'instance-settings',
            'instance-settings-modal',
        );
        $this->init();

        $this->enabled = isset($this->settings['enabled']) ? $this->settings['enabled'] : 'yes';
        $this->title = isset($this->settings['title']) ? $this->settings['title'] : __('Click & Collect', 'click-and-collect');
    }

    /**
     * Initialize the shipping method
     */
    public function init() {
        // Load the settings API
        $this->init_form_fields();
        $this->init_settings();

        // Save settings in admin
        add_action('woocommerce_update_options_shipping_' . $this->id, array($this, 'process_admin_options'));
    }

    /**
     * Initialize form fields
     */
    public function init_form_fields() {
        $this->instance_form_fields = array(
            'title' => array(
                'title' => __('Method Title', 'click-and-collect'),
                'type' => 'text',
                'description' => __('This controls the title which the user sees during checkout.', 'click-and-collect'),
                'default' => __('Click & Collect', 'click-and-collect'),
                'desc_tip' => true,
            ),
            'tax_status' => array(
                'title' => __('Tax Status', 'click-and-collect'),
                'type' => 'select',
                'default' => 'taxable',
                'options' => array(
                    'taxable' => __('Taxable', 'click-and-collect'),
                    'none' => _x('None', 'Tax status', 'click-and-collect'),
                ),
                'class' => 'wc-enhanced-select',
            ),
            'cost' => array(
                'title' => __('Cost', 'click-and-collect'),
                'type' => 'number',
                'description' => __('Optional cost for click & collect service.', 'click-and-collect'),
                'default' => 0,
                'desc_tip' => true,
                'custom_attributes' => array(
                    'step' => '0.01',
                    'min' => '0',
                ),
            ),
            'free_shipping_threshold' => array(
                'title' => __('Free Shipping Threshold', 'click-and-collect'),
                'type' => 'number',
                'description' => __('Minimum order amount for free click & collect shipping.', 'click-and-collect'),
                'default' => 0,
                'desc_tip' => true,
                'custom_attributes' => array(
                    'step' => '0.01',
                    'min' => '0',
                ),
            ),
            'description' => array(
                'title' => __('Description', 'click-and-collect'),
                'type' => 'textarea',
                'description' => __('Optional description that will be shown to customers.', 'click-and-collect'),
                'default' => __('Collect your order from our convenient pickup points.', 'click-and-collect'),
                'desc_tip' => true,
            ),
        );
    }

    /**
     * Calculate shipping
     */
    public function calculate_shipping($package = array()) {
        $cost = $this->get_option('cost', 0);
        $free_shipping_threshold = $this->get_option('free_shipping_threshold', 0);

        // Check if order qualifies for free shipping
        if ($free_shipping_threshold > 0) {
            $cart_total = WC()->cart->get_cart_contents_total() + WC()->cart->get_cart_contents_tax();
            if ($cart_total >= $free_shipping_threshold) {
                $cost = 0;
            }
        }

        // Check if cash on collection payment method is selected for processing
        $chosen_payment_method = WC()->session->get('chosen_payment_method');
        $is_cash_on_collection = ($chosen_payment_method === 'click_collect_cash_on_collect');
        
        $rate = array(
            'id' => $this->get_rate_id(),
            'label' => $this->title,
            'cost' => $cost,
            'package' => $package,
        );

        // Add additional data to indicate payment method requirement
        if (!$is_cash_on_collection) {
            $rate['meta_data'] = array(
                array(
                    'key' => 'requires_cash_on_collection',
                    'value' => 'true'
                )
            );
        }

        // Add the rate
        $this->add_rate($rate);
    }

    /**
     * Get rate ID
     */
    public function get_rate_id($suffix = '') {
        return $this->id . ':' . $this->instance_id . $suffix;
    }

    /**
     * Check if shipping method is available
     */
    public function is_available($package) {
        // Check if Click & Collect is enabled
        if (!ClickAndCollect_Settings::is_enabled()) {
            return false;
        }

        // Always show the shipping method to resolve the "no shipping options" issue
        // This ensures customers can see the option even before selecting payment method
        return parent::is_available($package);
    }

    /**
     * Get active branches
     */
    private function get_active_branches() {
        $args = array(
            'post_type' => 'click_collect_branch',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_branch_status',
                    'value' => 'active',
                    'compare' => '='
                )
            )
        );

        return get_posts($args);
    }

    /**
     * Get shipping method description
     */
    public function get_description() {
        return $this->get_option('description', '');
    }

    /**
     * Get method title for admin
     */
    public function get_method_title() {
        return $this->method_title;
    }

    /**
     * Get method description for admin
     */
    public function get_method_description() {
        return $this->method_description;
    }

    /**
     * Get admin options HTML
     */
    public function admin_options() {
        ?>
        <h3><?php echo esc_html($this->get_method_title()); ?></h3>
        <p><?php echo esc_html($this->get_method_description()); ?></p>
        <table class="form-table">
            <?php $this->generate_settings_html(); ?>
        </table>
        <?php
    }

    /**
     * Validate cost field
     */
    public function validate_cost_field($key) {
        $value = $_POST[$this->plugin_id . $this->id . '_' . $key];
        
        if (isset($value) && $value < 0) {
            $value = 0;
        }
        
        return $value;
    }

    /**
     * Validate free shipping threshold field
     */
    public function validate_free_shipping_threshold_field($key) {
        $value = $_POST[$this->plugin_id . $this->id . '_' . $key];
        
        if (isset($value) && $value < 0) {
            $value = 0;
        }
        
        return $value;
    }

    /**
     * Get instance option
     */
    public function get_instance_option($key, $empty_value = null) {
        if (empty($this->instance_settings)) {
            $this->init_instance_settings();
        }

        // Get option default if unset
        if (!isset($this->instance_settings[$key])) {
            $form_fields = $this->get_instance_form_fields();
            $this->instance_settings[$key] = isset($form_fields[$key]) ? $this->get_field_default($form_fields[$key]) : '';
        }

        if (!is_null($empty_value) && '' === $this->instance_settings[$key]) {
            $this->instance_settings[$key] = $empty_value;
        }

        return $this->instance_settings[$key];
    }

    /**
     * Get field default
     */
    public function get_field_default($field) {
        return empty($field['default']) ? '' : $field['default'];
    }

    /**
     * Generate settings HTML
     */
    public function generate_settings_html($form_fields = [], $echo = true) {
        if (empty($form_fields)) {
            $form_fields = $this->get_instance_form_fields();
        }

        $html = '';
        foreach ($form_fields as $k => $v) {
            $type = $this->get_field_type($v);

            if (method_exists($this, 'generate_' . $type . '_html')) {
                $html .= $this->{'generate_' . $type . '_html'}($k, $v);
            } else {
                $html .= $this->generate_text_html($k, $v);
            }
        }

        if ($echo) {
            echo $html;
        }

        return $html;
    }

    /**
     * Get field type
     */
    public function get_field_type($field) {
        return empty($field['type']) ? 'text' : $field['type'];
    }

    /**
     * Generate text HTML
     */
    public function generate_text_html($key, $data) {
        $field_key = $this->get_field_key($key);
        $defaults = array(
            'title' => '',
            'disabled' => false,
            'class' => '',
            'css' => '',
            'placeholder' => '',
            'type' => 'text',
            'desc_tip' => false,
            'description' => '',
            'custom_attributes' => array(),
        );

        $data = wp_parse_args($data, $defaults);

        ob_start();
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?></label>
                <?php echo $this->get_tooltip_html($data); ?>
            </th>
            <td class="forminp">
                <fieldset>
                    <legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
                    <input class="input-text regular-input <?php echo esc_attr($data['class']); ?>" type="<?php echo esc_attr($data['type']); ?>" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" value="<?php echo esc_attr($this->get_instance_option($key)); ?>" placeholder="<?php echo esc_attr($data['placeholder']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); ?> />
                    <?php echo $this->get_description_html($data); ?>
                </fieldset>
            </td>
        </tr>
        <?php

        return ob_get_clean();
    }

    /**
     * Generate number HTML
     */
    public function generate_number_html($key, $data) {
        $field_key = $this->get_field_key($key);
        $defaults = array(
            'title' => '',
            'disabled' => false,
            'class' => '',
            'css' => '',
            'placeholder' => '',
            'type' => 'number',
            'desc_tip' => false,
            'description' => '',
            'custom_attributes' => array(),
        );

        $data = wp_parse_args($data, $defaults);

        ob_start();
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?></label>
                <?php echo $this->get_tooltip_html($data); ?>
            </th>
            <td class="forminp">
                <fieldset>
                    <legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
                    <input class="input-text regular-input <?php echo esc_attr($data['class']); ?>" type="<?php echo esc_attr($data['type']); ?>" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" value="<?php echo esc_attr($this->get_instance_option($key)); ?>" placeholder="<?php echo esc_attr($data['placeholder']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); ?> />
                    <?php echo $this->get_description_html($data); ?>
                </fieldset>
            </td>
        </tr>
        <?php

        return ob_get_clean();
    }

    /**
     * Generate textarea HTML
     */
    public function generate_textarea_html($key, $data) {
        $field_key = $this->get_field_key($key);
        $defaults = array(
            'title' => '',
            'disabled' => false,
            'class' => '',
            'css' => '',
            'placeholder' => '',
            'desc_tip' => false,
            'description' => '',
            'custom_attributes' => array(),
        );

        $data = wp_parse_args($data, $defaults);

        ob_start();
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?></label>
                <?php echo $this->get_tooltip_html($data); ?>
            </th>
            <td class="forminp">
                <fieldset>
                    <legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
                    <textarea rows="3" cols="20" class="input-text wide-input <?php echo esc_attr($data['class']); ?>" type="<?php echo esc_attr($data['type']); ?>" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" placeholder="<?php echo esc_attr($data['placeholder']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); ?>><?php echo esc_textarea($this->get_instance_option($key)); ?></textarea>
                    <?php echo $this->get_description_html($data); ?>
                </fieldset>
            </td>
        </tr>
        <?php

        return ob_get_clean();
    }

    /**
     * Generate select HTML
     */
    public function generate_select_html($key, $data) {
        $field_key = $this->get_field_key($key);
        $defaults = array(
            'title' => '',
            'disabled' => false,
            'class' => '',
            'css' => '',
            'placeholder' => '',
            'type' => 'select',
            'desc_tip' => false,
            'description' => '',
            'custom_attributes' => array(),
            'options' => array(),
        );

        $data = wp_parse_args($data, $defaults);

        ob_start();
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?></label>
                <?php echo $this->get_tooltip_html($data); ?>
            </th>
            <td class="forminp">
                <fieldset>
                    <legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
                    <select class="select <?php echo esc_attr($data['class']); ?>" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); ?>>
                        <?php foreach ((array) $data['options'] as $option_key => $option_value) : ?>
                            <option value="<?php echo esc_attr($option_key); ?>" <?php selected($option_key, $this->get_instance_option($key)); ?>><?php echo esc_attr($option_value); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php echo $this->get_description_html($data); ?>
                </fieldset>
            </td>
        </tr>
        <?php

        return ob_get_clean();
    }

    /**
     * Get field key
     */
    public function get_field_key($key) {
        return $this->plugin_id . $this->id . '_' . $key;
    }

    /**
     * Get tooltip HTML
     */
    public function get_tooltip_html($data) {
        if (true === $data['desc_tip']) {
            $tip = $data['description'];
        } elseif (!empty($data['desc_tip'])) {
            $tip = $data['desc_tip'];
        } else {
            $tip = '';
        }

        return $tip ? wc_help_tip($tip, true) : '';
    }

    /**
     * Get description HTML
     */
    public function get_description_html($data) {
        if (true === $data['desc_tip']) {
            $description = '';
        } elseif (!empty($data['description'])) {
            $description = $data['description'];
        } else {
            $description = '';
        }

        return $description ? '<p class="description">' . wp_kses_post($description) . '</p>' . "\n" : '';
    }

    /**
     * Get custom attribute HTML
     */
    public function get_custom_attribute_html($data) {
        $custom_attributes = array();

        if (!empty($data['custom_attributes']) && is_array($data['custom_attributes'])) {
            foreach ($data['custom_attributes'] as $attribute => $attribute_value) {
                $custom_attributes[] = esc_attr($attribute) . '="' . esc_attr($attribute_value) . '"';
            }
        }

        return implode(' ', $custom_attributes);
    }
}
