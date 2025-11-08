<?php
/**
 * Cash on Collection Payment Gateway
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Cash on Collection Payment Gateway Class
 */
class ClickAndCollect_Cash_On_Collection_Gateway extends WC_Payment_Gateway {

    /**
     * Gateway instructions
     *
     * @var string
     */
    public $instructions;

    /**
     * Constructor
     */
    public function __construct() {
        $this->id                 = 'click_collect_cash_on_collect';
        $this->icon               = '';
        $this->has_fields         = false;
        $this->method_title       = __('Cash on Collection', 'click-and-collect');
        $this->method_description = __('Pay with cash when you collect your order from the selected pickup point.', 'click-and-collect');
        
        // Block support
        $this->supports = array(
            'products',
            'refunds',
            'tokenization',
        );
        
        // Declare block support
        $this->declare_block_support();

        // Load the settings
        $this->init_form_fields();
        $this->init_settings();

        // Define user set variables
        $this->enabled      = $this->get_option('enabled');
        $this->title        = $this->get_option('title');
        $this->description  = $this->get_option('description');
        $this->instructions = $this->get_option('instructions', $this->description);

        // Actions
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        add_action('woocommerce_thankyou_' . $this->id, array($this, 'thankyou_page'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));

        // Customer Emails
        add_action('woocommerce_email_before_order_table', array($this, 'email_instructions'), 10, 3);
    }

    /**
     * Initialize Gateway Settings Form Fields
     */
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title'       => __('Enable/Disable', 'click-and-collect'),
                'label'       => __('Enable Cash on Collection', 'click-and-collect'),
                'type'        => 'checkbox',
                'description' => '',
                'default'     => 'yes'
            ),
            'title' => array(
                'title'       => __('Title', 'click-and-collect'),
                'type'        => 'text',
                'description' => __('This controls the title which the user sees during checkout.', 'click-and-collect'),
                'default'     => __('Cash on Collection', 'click-and-collect'),
                'desc_tip'    => true,
            ),
            'description' => array(
                'title'       => __('Description', 'click-and-collect'),
                'type'        => 'textarea',
                'description' => __('Payment method description that the customer will see on your checkout.', 'click-and-collect'),
                'default'     => __('Pay with cash when you collect your order from the selected pickup point.', 'click-and-collect'),
                'desc_tip'    => true,
            ),
            'instructions' => array(
                'title'       => __('Instructions', 'click-and-collect'),
                'type'        => 'textarea',
                'description' => __('Instructions that will be added to the thank you page and emails.', 'click-and-collect'),
                'default'     => __('Please bring exact cash amount when collecting your order.', 'click-and-collect'),
                'desc_tip'    => true,
            ),
        );
    }

    /**
     * Enqueue scripts and styles for the payment gateway
     */
    public function enqueue_scripts() {
        // Only enqueue on checkout page when this gateway is available
        if (!is_checkout() || !$this->is_available()) {
            return;
        }

        // Enqueue the external JavaScript file
        wp_enqueue_script(
            'click-and-collect-pickup-modal',
            CLICK_COLLECT_PLUGIN_URL . 'assets/js/pickup-modal.js',
            array('jquery'),
            '1.0.0',
            true
        );

        // Enqueue the CSS file
        wp_enqueue_style(
            'click-and-collect-frontend',
            CLICK_COLLECT_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            '1.0.0'
        );

        // Localize script with AJAX data
        wp_localize_script('click-and-collect-pickup-modal', 'clickAndCollectAjax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonces' => array(
                'search_nearby_branches' => wp_create_nonce('search_nearby_branches'),
                'get_branch_timeslots' => wp_create_nonce('get_branch_timeslots')
            ),
            'messages' => array(
                'enter_location' => __('Please enter a location.', 'click-and-collect'),
                'no_pickup_points' => __('No pickup points found near your location.', 'click-and-collect'),
                'search_error' => __('Error searching for pickup points. Please try again.', 'click-and-collect'),
                'no_timeslots' => __('No time slots available for this date.', 'click-and-collect'),
                'load_timeslots_error' => __('Error loading time slots. Please try again.', 'click-and-collect'),
                'select' => __('Select', 'click-and-collect'),
                'loading' => __('Loading...', 'click-and-collect'),
                'branch' => __('Branch', 'click-and-collect'),
                'address' => __('Address', 'click-and-collect'),
                'date' => __('Date', 'click-and-collect'),
                'time' => __('Time', 'click-and-collect')
            )
        ));
    }

    /**
     * Check if the gateway is available for use
     */
    public function is_available() {
        // Check if Click & Collect is enabled
        if (!ClickAndCollect_Settings::is_enabled()) {
            return false;
        }

        // Check if the gateway is enabled in WooCommerce settings
        if ($this->enabled !== 'yes') {
            return false;
        }

        return parent::is_available();
    }

    /**
     * Output payment fields for checkout
     */
    public function payment_fields() {
        if ($this->description) {
            echo wpautop(wptexturize($this->description));
        }
        
        // Display pickup selection interface
        $this->display_pickup_selection();
    }
    
    /**
     * Display pickup selection interface
     */
    private function display_pickup_selection() {
        // Check if Click & Collect is enabled
        if (!ClickAndCollect_Settings::is_enabled()) {
            return;
        }
        
        // Get all active branches
        $branches = get_posts(array(
            'post_type' => 'click_collect_branch',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'meta_query' => array(
                array(
                    'key' => '_branch_status',
                    'value' => 'active',
                    'compare' => '='
                )
            )
        ));
        
        $branch_count = count($branches);
        
        echo '<div class="click-collect-pickup-selection">';
        
        // If 3 or fewer branches, show select dropdown
        if ($branch_count <= 3 && $branch_count > 0) {
            echo '<div class="pickup-point-selector-dropdown">';
            echo '<label for="pickup-branch-select">' . __('Select Pickup Point:', 'click-and-collect') . '</label>';
            echo '<select id="pickup-branch-select" name="pickup_branch_id" class="click-collect-branch-select" required>';
            echo '<option value="">' . __('Choose a pickup point...', 'click-and-collect') . '</option>';
            
            foreach ($branches as $branch) {
                $branch_id = $branch->ID;
                $branch_name = get_the_title($branch_id);
                $address = get_post_meta($branch_id, '_branch_address', true);
                $city = get_post_meta($branch_id, '_branch_city', true);
                $postcode = get_post_meta($branch_id, '_branch_postcode', true);
                
                $full_address = trim($address . ', ' . $city . ' ' . $postcode);
                
                echo '<option value="' . esc_attr($branch_id) . '" data-address="' . esc_attr($full_address) . '">';
                echo esc_html($branch_name) . ' - ' . esc_html($full_address);
                echo '</option>';
            }
            
            echo '</select>';
            echo '</div>';
        } else {
            // If more than 3 branches, show modal button
            echo '<div class="pickup-point-selector">';
            echo '<button type="button" id="select-pickup-point-btn" class="click-collect-button click-collect-pickup-selection-btn">';
            echo __('Select Pickup Point', 'click-and-collect');
            echo '</button>';
            echo '</div>';
        }
        
        // Selected pickup info display
        echo '<div id="selected-pickup-info" class="selected-pickup-info" style="display: none;">';
        echo '<div class="pickup-info-content"></div>';
        echo '<button type="button" id="change-pickup-point" class="click-collect-button click-collect-change-pickup-btn">';
        echo __('Change Pickup Point', 'click-and-collect');
        echo '</button>';
        echo '</div>';
        
        // Hidden fields to store selection
        echo '<input type="hidden" name="pickup_branch_id_hidden" id="pickup_branch_id_hidden" value="">';
        echo '<input type="hidden" name="pickup_timeslot" id="pickup_timeslot" value="">';
        
        echo '</div>';
        
        // Always add modal HTML for testing (temporarily)
        // TODO: Change back to: if ($branch_count > 3)
        $this->add_pickup_modal();
    }
    
    /**
     * Add pickup selection modal
     */
    private function add_pickup_modal() {
        ?>
        <!-- Pickup Point Selection Modal -->
        <div id="pickup-point-modal" class="pickup-modal" style="display: none;">
            <div class="pickup-modal-overlay"></div>
            <div class="pickup-modal-content">
                <div class="pickup-modal-header">
                    <h3><?php _e('Select Pickup Point', 'click-and-collect'); ?></h3>
                    <button type="button"  class="click-collect-modal-close">&times;</button>
                </div>
                
                <div class="pickup-modal-body">
                    <!-- Step 1: Location Search -->
                    <div class="pickup-step" id="step-location" data-step="1">
                        <h4><?php _e('Enter your location', 'click-and-collect'); ?></h4>
                        <div class="location-search">
                            <input type="text" id="pickup-location-search" placeholder="<?php _e('Enter postal code or city...', 'click-and-collect'); ?>" />
                            <button type="button" id="search-location-btn" class="click-collect-button click-collect-search-btn"><?php _e('Search', 'click-and-collect'); ?></button>
                        </div>
                        <div class="location-error" id="location-error" style="display: none;"></div>
                    </div>
                    
                    <!-- Step 2: Branch Selection -->
                    <div class="pickup-step" id="step-branches" data-step="2" style="display: none;">
                        <div class="branches-header">
                            <h4><?php _e('Nearest Pickup Points', 'click-and-collect'); ?></h4>
                            <button type="button" id="back-to-location" class="click-collect-button click-collect-back-btn click-collect-small"><?php _e('Change Location', 'click-and-collect'); ?></button>
                        </div>
                        
                        <div class="branches-list" id="branches-list">
                            <!-- Branches will be populated here -->
                        </div>
                        
                        <div class="branches-error" id="branches-error" style="display: none;"></div>
                    </div>
                    
                    <!-- Step 3: Time Slot Selection -->
                    <div class="pickup-step" id="step-timeslots" data-step="3" style="display: none;">
                        <div class="timeslots-header">
                            <h4><?php _e('Select Collection Time', 'click-and-collect'); ?></h4>
                            <button type="button" id="back-to-branches" class="click-collect-button click-collect-back-btn click-collect-small"><?php _e('Change Branch', 'click-and-collect'); ?></button>
                        </div>
                        
                        <div class="selected-branch-info" id="selected-branch-info">
                            <!-- Selected branch info will be displayed here -->
                        </div>
                        
                        <div class="date-selector">
                            <label for="pickup-date"><?php _e('Select Date:', 'click-and-collect'); ?></label>
                            <input type="date" id="pickup-date" min="<?php echo esc_attr(date('Y-m-d')); ?>" max="<?php echo esc_attr(date('Y-m-d', strtotime('+30 days'))); ?>">
                        </div>
                        
                        <div class="timeslots-list" id="timeslots-list">
                            <!-- Time slots will be populated here -->
                        </div>
                        
                        <div class="timeslots-error" id="timeslots-error" style="display: none;"></div>
                    </div>
                    
                    <!-- Step 4: Confirmation -->
                    <div class="pickup-step" id="step-confirmation" data-step="4" style="display: none;">
                        <h4><?php _e('Confirm Your Selection', 'click-and-collect'); ?></h4>
                        
                        <div class="confirmation-details" id="confirmation-details">
                            <!-- Confirmation details will be displayed here -->
                        </div>
                        
                        <div class="modal-actions">
                            <button type="button" id="confirm-pickup-selection" class="click-collect-button click-collect-confirm-btn click-collect-primary"><?php _e('Confirm Selection', 'click-and-collect'); ?></button>
                            <button type="button" id="back-to-timeslots" class="click-collect-button click-collect-back-btn click-collect-secondary"><?php _e('Back', 'click-and-collect'); ?></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    

    /**
     * Process the payment and return the result
     */
    public function process_payment($order_id) {
        $order = wc_get_order($order_id);

        if (!$order) {
            return array(
                'result'   => 'failure',
                'redirect' => ''
            );
        }

        // Mark as on-hold (we're awaiting payment)
        $order->update_status('on-hold', __('Awaiting cash payment on collection', 'click-and-collect'));

        // Reduce stock levels
        $order->reduce_order_stock();

        // Remove cart
        WC()->cart->empty_cart();

        // Return thankyou redirect
        return array(
            'result'   => 'success',
            'redirect' => $this->get_return_url($order)
        );
    }

    /**
     * Output for the order received page
     */
    public function thankyou_page($order_id) {
        // Prevent duplicate display of instructions
        static $instructions_displayed = false;
        if ($instructions_displayed) {
            return;
        }
        
        if ($this->instructions) {
            echo wpautop(wptexturize($this->instructions));
            $instructions_displayed = true;
        }
        
        // Pickup information is now handled by the order handler to avoid duplicates
    }

    /**
     * Add content to the WC emails
     */
    public function email_instructions($order, $sent_to_admin, $plain_text = false) {
        if ($this->instructions && !$sent_to_admin && $this->id === $order->get_payment_method()) {
            echo wpautop(wptexturize($this->instructions)) . PHP_EOL;
        }
    }



    /**
     * Returns true if the gateway shows fields on the checkout
     *
     * @return bool
     */
    public function has_fields() {
        return false;
    }

    /**
     * Returns true if the gateway shows fields on the checkout
     *
     * @return bool
     */
    public function get_has_fields() {
        return $this->has_fields;
    }

    /**
     * Returns the gateway's icon
     *
     * @return string
     */
    public function get_icon() {
        return apply_filters('woocommerce_gateway_icon', $this->icon, $this->id);
    }

    /**
     * Get gateway title
     *
     * @return string
     */
    public function get_title() {
        return apply_filters('woocommerce_gateway_title', $this->title, $this->id);
    }

    /**
     * Get gateway description
     *
     * @return string
     */
    public function get_description() {
        return apply_filters('woocommerce_gateway_description', $this->description, $this->id);
    }

    /**
     * Process refunds
     *
     * @param int $order_id
     * @param float $amount
     * @param string $reason
     * @return bool|\WP_Error
     */
    public function process_refund($order_id, $amount = null, $reason = '') {
        // Cash payments don't support refunds through this gateway
        return new WP_Error('refund_not_supported', __('Refunds are not supported for cash on collection payments.', 'click-and-collect'));
    }

    /**
     * Check if the gateway is available for use in blocks
     *
     * @return bool
     */
    public function is_available_for_blocks() {
        return $this->is_available();
    }

    /**
     * Get gateway settings for blocks
     *
     * @return array
     */
    public function get_gateway_settings() {
        return array(
            'title' => $this->get_title(),
            'description' => $this->get_description(),
            'icon' => $this->get_icon(),
            'supports' => $this->supports,
            'features' => $this->get_supported_features(),
        );
    }

    /**
     * Declare block support for this payment gateway
     */
    public function declare_block_support() {
        // Check if WooCommerce blocks are available
        if (class_exists('\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')) {
            // Register block support
            add_action('woocommerce_blocks_loaded', array($this, 'register_block_payment_method'));
        }
    }

    /**
     * Register block payment method
     */
    public function register_block_payment_method() {
        // Check if the block integration class exists
        if (class_exists('ClickAndCollect_Block_Payment_Method')) {
            \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry::get_instance()->register(
                new \ClickAndCollect_Block_Payment_Method()
            );
        }
    }

    /**
     * Get supported features for block checkout
     *
     * @return array
     */
    public function get_supported_features() {
        return array(
            'products' => true,
            'refunds' => false, // Cash payments don't support refunds
        );
    }

    /**
     * Process payment for block checkout
     *
     * @param int $order_id Order ID.
     * @return array
     */
    public function process_payment_block($order_id) {
        $order = wc_get_order($order_id);

        if (!$order) {
            return array(
                'result' => 'failure',
                'messages' => __('Invalid order.', 'click-and-collect'),
            );
        }

        // Mark order as processing (we'll reduce stock on payment)
        $order->update_status('processing', __('Payment to be made on collection.', 'click-and-collect'));

        // Reduce stock levels
        wc_reduce_stock_levels($order_id);

        // Remove cart
        WC()->cart->empty_cart();

        // Return success
        return array(
            'result' => 'success',
            'redirect' => $this->get_return_url($order),
        );
    }

    /**
     * Get payment method data for blocks
     *
     * @return array
     */
    public function get_payment_method_data() {
        return array(
            'name' => $this->id,
            'title' => $this->get_title(),
            'description' => $this->get_description(),
            'supports' => $this->supports,
            'features' => $this->get_supported_features(),
            'settings' => $this->get_gateway_settings(),
        );
    }
}
