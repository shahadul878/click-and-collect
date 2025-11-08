<?php
/**
 * WooCommerce Checkout Integration Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * WooCommerce Checkout Integration
 */
class ClickAndCollect_Checkout_Integration {
    
    /**
     * Whether AJAX handlers have been registered
     */
    private static $ajax_registered = false;
    
    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Constructor
     */
    public function __construct() {
        // Call init() directly since WordPress init has already fired
        $this->init();
        add_action('wp_loaded', array($this, 'register_ajax_handlers'));
    }
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Register AJAX handlers
     */
    public function register_ajax_handlers() {
        // Only register once to prevent conflicts
        if (self::$ajax_registered) {
            return;
        }
        
        // Create a single instance for AJAX handlers
        $instance = self::get_instance();
        
        // Register AJAX handlers using instance methods
        add_action('wp_ajax_get_branch_timeslots', array($instance, 'get_branch_timeslots'));
        add_action('wp_ajax_nopriv_get_branch_timeslots', array($instance, 'get_branch_timeslots'));
        add_action('wp_ajax_search_nearby_branches', array($instance, 'search_nearby_branches'));
        add_action('wp_ajax_nopriv_search_nearby_branches', array($instance, 'search_nearby_branches'));
        
        
        // Mark as registered
        self::$ajax_registered = true;
        
    }

    /**
     * Initialize checkout integration
     */
    public function init() {
        if (!class_exists('WooCommerce')) {
            return;
        }
        
        // Check if Click & Collect is enabled
        if (!ClickAndCollect_Settings::is_enabled()) {
            return;
        }

        // Initialize payment gateway
        add_action('woocommerce_loaded', array($this, 'init_payment_gateway'));
        add_filter('woocommerce_payment_gateways', array($this, 'add_cash_on_collection_gateway'));
        
        // Block support for payment gateway
        add_action('woocommerce_blocks_loaded', array($this, 'register_block_payment_method'));
        add_filter('woocommerce_blocks_payment_method_type_registration', array($this, 'register_payment_method_type'));
        
        // Add custom shipping method
        add_action('woocommerce_shipping_init', array($this, 'init_click_collect_shipping'));
        add_filter('woocommerce_shipping_methods', array($this, 'add_click_collect_shipping'));
        
        // Modify checkout fields
        add_filter('woocommerce_checkout_fields', array($this, 'modify_checkout_fields'));
        
        // Handle payment method change
        add_action('wp_footer', array($this, 'add_checkout_scripts'));
        
        // Auto-select local pickup shipping when cash on collection is selected - DISABLED
        // add_action('wp_ajax_woocommerce_update_shipping_method', array($this, 'auto_select_local_pickup_shipping'));
        // add_action('wp_ajax_nopriv_woocommerce_update_shipping_method', array($this, 'auto_select_local_pickup_shipping'));
        
        // Handle payment method change to auto-select shipping - DISABLED
        // add_action('woocommerce_checkout_process', array($this, 'ensure_shipping_method_selected'));
        
        // Hide other shipping methods when cash on collection is selected
        add_filter('woocommerce_package_rates', array($this, 'filter_shipping_methods'), 10, 2);
        
        // Remove shipping from checkout when cash on collection is selected
        add_action('woocommerce_checkout_process', array($this, 'remove_shipping_for_cash_on_collection'));
        
        // Modify checkout fields to remove shipping when cash on collection is selected
        add_filter('woocommerce_checkout_fields', array($this, 'modify_checkout_fields_for_cash_on_collection'), 20);
        
        // Add custom CSS and JS for shipping method control
        add_action('wp_footer', array($this, 'add_shipping_control_scripts'));
        
        // AJAX handler for payment method change
        add_action('wp_ajax_update_shipping_methods', array($this, 'ajax_update_shipping_methods'));
        add_action('wp_ajax_nopriv_update_shipping_methods', array($this, 'ajax_update_shipping_methods'));
        
        
        // Validate checkout
        add_action('woocommerce_checkout_process', array($this, 'validate_checkout'));
        
        // Bypass shipping method validation for cash on collection
        add_filter('woocommerce_cart_needs_shipping', array($this, 'bypass_shipping_validation_for_cash_on_collection'));
        
        // Save pickup data
        add_action('woocommerce_checkout_order_processed', array($this, 'save_pickup_data'), 10, 1);
        
        // Display pickup info in checkout - REMOVED: Duplicate display handled by payment gateway
        // add_action('woocommerce_review_order_after_shipping', array($this, 'display_pickup_info'));


        
    }

    /**
     * Initialize payment gateway
     */
    public function init_payment_gateway() {
        if (!class_exists('ClickAndCollect_Cash_On_Collection_Gateway')) {
            require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-payment-gateway.php';
        }
    }

    /**
     * Add Cash on Collection payment gateway
     */
    public function add_cash_on_collection_gateway($gateways) {
        $gateways[] = 'ClickAndCollect_Cash_On_Collection_Gateway';
        return $gateways;
    }

    /**
     * Initialize Click & Collect shipping method
     */
    public function init_click_collect_shipping() {
        if (!class_exists('ClickAndCollect_Shipping_Method')) {
            require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-shipping-method.php';
        }
    }

    /**
     * Add Click & Collect shipping method
     */
    public function add_click_collect_shipping($methods) {
        $methods['click_collect_shipping'] = 'ClickAndCollect_Shipping_Method';
        return $methods;
    }

    /**
     * Modify checkout fields
     */
    public function modify_checkout_fields($fields) {
        // Add pickup information section
        $fields['billing']['pickup_info'] = array(
            'type' => 'textarea',
            'label' => __('Pickup Information', 'click-and-collect'),
            'placeholder' => __('Will be filled automatically when you select a pickup point', 'click-and-collect'),
            'required' => false,
            'class' => array('form-row-wide', 'pickup-info-field'),
            'priority' => 25,
            'custom_attributes' => array(
                'readonly' => 'readonly',
                'style' => 'display: none;'
            )
        );

        return $fields;
    }

    /**
     * Add checkout scripts
     */
    public function add_checkout_scripts() {
        if (!is_checkout()) {
            return;
        }

        wp_enqueue_script('click-collect-checkout', CLICK_COLLECT_PLUGIN_URL . 'assets/js/checkout.js', array('jquery'), CLICK_COLLECT_VERSION, true);
        
        wp_localize_script('click-collect-checkout', 'clickCollect', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('click_collect_nonce'),
            'strings' => array(
                'selectPickupPoint' => __('Select Pickup Point', 'click-and-collect'),
                'pickupPointSelected' => __('Pickup point selected', 'click-and-collect'),
                'noPickupPointSelected' => __('Please select a pickup point', 'click-and-collect'),
                'loading' => __('Loading...', 'click-and-collect'),
                'error' => __('An error occurred. Please try again.', 'click-and-collect'),
                'branch' => __('Branch', 'click-and-collect'),
                'address' => __('Address', 'click-and-collect')
            )
        ));
    }

    /**
     * Validate checkout
     */
    public function validate_checkout() {
        $payment_method = WC()->session->get('chosen_payment_method');
        
        // Check if demo branches exist
        $demo_branches = get_posts(array(
            'post_type' => 'click_collect_branch',
            'posts_per_page' => 1,
            'post_status' => 'publish'
        ));
        
        if ($payment_method === 'click_collect_cash_on_collect') {
            // Check if pickup point is selected from form data
            $pickup_branch_id = isset($_POST['pickup_branch_id']) ? sanitize_text_field($_POST['pickup_branch_id']) : '';
            $pickup_timeslot = isset($_POST['pickup_timeslot']) ? sanitize_text_field($_POST['pickup_timeslot']) : '';
            
            if (empty($pickup_branch_id) || empty($pickup_timeslot)) {
                wc_add_notice(__('Please select a pickup point and time slot for cash on collection orders.', 'click-and-collect'), 'error');
                return;
            }
            
            // Store in session for later use
            WC()->session->set('pickup_branch_id', $pickup_branch_id);
            WC()->session->set('pickup_timeslot', $pickup_timeslot);
            
            // Validate pickup selection
            $timeslot_manager = new ClickAndCollect_Timeslot_Manager();
            $timeslot_parts = explode('|', $pickup_timeslot);
            
            if (count($timeslot_parts) === 2) {
                $is_available = $timeslot_manager->is_timeslot_available(
                    $pickup_branch_id,
                    $timeslot_parts[0],
                    $timeslot_parts[1]
                );
                
                if (!$is_available) {
                    wc_add_notice(__('The selected pickup time slot is no longer available. Please select another time slot.', 'click-and-collect'), 'error');
                }
            }
        }
    }

    /**
     * Save pickup data to order
     */
    public function save_pickup_data($order_id) {
        $payment_method = WC()->session->get('chosen_payment_method');
        
        if ($payment_method === 'click_collect_cash_on_collect') {
            $pickup_branch_id = WC()->session->get('pickup_branch_id');
            $pickup_timeslot = WC()->session->get('pickup_timeslot');
            
            // Fallback: try to get from POST data if not in session
            if (!$pickup_branch_id || !$pickup_timeslot) {
                $pickup_branch_id = isset($_POST['pickup_branch_id']) ? sanitize_text_field($_POST['pickup_branch_id']) : $pickup_branch_id;
                $pickup_timeslot = isset($_POST['pickup_timeslot']) ? sanitize_text_field($_POST['pickup_timeslot']) : $pickup_timeslot;
            }
            
            
            if ($pickup_branch_id && $pickup_timeslot) {
                $order = wc_get_order($order_id);
                
                // Get branch details
                $branch = get_post($pickup_branch_id);
                $branch_address = get_post_meta($pickup_branch_id, '_branch_address', true);
                $branch_phone = get_post_meta($pickup_branch_id, '_branch_phone', true);
                $branch_latitude = get_post_meta($pickup_branch_id, '_branch_latitude', true);
                $branch_longitude = get_post_meta($pickup_branch_id, '_branch_longitude', true);
                
                // Save order meta
                $order->update_meta_data('_pickup_branch_id', $pickup_branch_id);
                $order->update_meta_data('_pickup_branch_name', $branch->post_title);
                $order->update_meta_data('_pickup_branch_address', $branch_address);
                $order->update_meta_data('_pickup_branch_phone', $branch_phone);
                $order->update_meta_data('_pickup_branch_latitude', $branch_latitude);
                $order->update_meta_data('_pickup_branch_longitude', $branch_longitude);
                $order->update_meta_data('_pickup_timeslot', $pickup_timeslot);
                
                // Calculate distance if customer location is available
                $customer_postcode = $order->get_billing_postcode();
                if ($customer_postcode && $branch_latitude && $branch_longitude) {
                    $google_maps = new ClickAndCollect_Google_Maps();
                    $customer_coords = $google_maps->geocode_address_by_string($customer_postcode);
                    
                    if ($customer_coords) {
                        $distance = $google_maps->calculate_distance(
                            $customer_coords['lat'],
                            $customer_coords['lng'],
                            $branch_latitude,
                            $branch_longitude
                        );
                        $order->update_meta_data('_pickup_distance', round($distance, 2));
                    }
                }
                
                $order->save();
                
                
                // Book the timeslot
                $timeslot_parts = explode('|', $pickup_timeslot);
                if (count($timeslot_parts) === 2) {
                    $timeslot_manager = new ClickAndCollect_Timeslot_Manager();
                    $timeslot_manager->book_timeslot(
                        $order_id,
                        $pickup_branch_id,
                        $timeslot_parts[0],
                        $timeslot_parts[1]
                    );
                }
                
                // Clear session data
                WC()->session->set('pickup_branch_id', null);
                WC()->session->set('pickup_timeslot', null);
            }
        }
    }


    /**
     * Add pickup point selection button
     */
    public function add_pickup_selection_button() {
        $payment_method = WC()->session->get('chosen_payment_method');
        
        if ($payment_method === 'click_collect_cash_on_collect') {
            ?>
            <div id="pickup-point-selection" class="pickup-selection-container">
                <button type="button" id="select-pickup-point" class="button alt">
                    <?php esc_html_e('Select Pickup Point', 'click-and-collect'); ?>
                </button>
                <div id="pickup-info-display" class="pickup-info-display" style="display: none;">
                    <!-- Pickup information will be displayed here -->
                </div>
            </div>
            <?php
        }
    }

    public function search_nearby_branches() {
        // Check if we have the required data
        if (!isset($_POST['action']) || $_POST['action'] !== 'search_nearby_branches') {
            wp_send_json_error('Invalid action');
        }

        // Check for nonce
        if (!isset($_POST['nonce'])) {
            wp_send_json_error('Missing nonce');
        }

        if (!isset($_POST['location'])) {
            wp_send_json_error('Missing location');
        }

        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'search_nearby_branches')) {
            wp_send_json_error('Invalid nonce');
        }

        $location = sanitize_text_field($_POST['location']);

        if (empty($location)) {
            wp_send_json_error('Location is required');
        }

        // Get all branches
        $branches = get_posts(array(
                'post_type' => 'click_collect_branch',
                'post_status' => 'publish',
                'numberposts' => -1,
                'orderby' => 'title',
                'order' => 'ASC'
        ));

        $nearby_branches = array();

        foreach ($branches as $branch) {
            $address = get_post_meta($branch->ID, '_branch_address', true);
            $city = get_post_meta($branch->ID, '_branch_city', true);
            $postal_code = get_post_meta($branch->ID, '_branch_postal_code', true);
            $phone = get_post_meta($branch->ID, '_branch_phone', true);
            $latitude = get_post_meta($branch->ID, '_branch_latitude', true);
            $longitude = get_post_meta($branch->ID, '_branch_longitude', true);

            // Simple matching logic - you can enhance this with proper geocoding
            $location_lower = strtolower($location);
            $is_match = false;

            // Check if location matches postal code, city, or part of address
            if ($postal_code && strpos(strtolower($postal_code), $location_lower) !== false) {
                $is_match = true;
            } elseif ($city && strpos(strtolower($city), $location_lower) !== false) {
                $is_match = true;
            } elseif ($address && strpos(strtolower($address), $location_lower) !== false) {
                $is_match = true;
            } elseif ($branch->post_title && strpos(strtolower($branch->post_title), $location_lower) !== false) {
                $is_match = true;
            }

            // If no specific match, include all branches for demo purposes
            if (!$is_match && (strpos($location_lower, 'demo') !== false || strpos($location_lower, 'test') !== false)) {
                $is_match = true;
            }

            if ($is_match) {
                // Calculate distance (simplified - you can use proper distance calculation)
                $distance = $this->calculate_distance($location, $latitude, $longitude);

                $nearby_branches[] = array(
                        'id' => $branch->ID,
                        'name' => $branch->post_title,
                        'address' => $address,
                        'city' => $city,
                        'postal_code' => $postal_code,
                        'phone' => $phone,
                        'distance' => $distance . ' miles',
                        'latitude' => $latitude,
                        'longitude' => $longitude
                );
            }
        }

        // If no matches found, show all branches as fallback
        if (empty($nearby_branches)) {
            foreach ($branches as $branch) {
                $address = get_post_meta($branch->ID, '_branch_address', true);
                $city = get_post_meta($branch->ID, '_branch_city', true);
                $postal_code = get_post_meta($branch->ID, '_branch_postal_code', true);
                $phone = get_post_meta($branch->ID, '_branch_phone', true);
                $latitude = get_post_meta($branch->ID, '_branch_latitude', true);
                $longitude = get_post_meta($branch->ID, '_branch_longitude', true);

                $distance = $this->calculate_distance($location, $latitude, $longitude);

                $nearby_branches[] = array(
                        'id' => $branch->ID,
                        'name' => $branch->post_title,
                        'address' => $address,
                        'city' => $city,
                        'postal_code' => $postal_code,
                        'phone' => $phone,
                        'distance' => $distance . ' miles',
                        'latitude' => $latitude,
                        'longitude' => $longitude
                );
            }
        }

        // Sort by distance
        usort($nearby_branches, function($a, $b) {
            return floatval($a['distance']) <=> floatval($b['distance']);
        });

        // Limit to 10 nearest branches
        $nearby_branches = array_slice($nearby_branches, 0, 10);


        wp_send_json_success(array(
                'branches' => $nearby_branches
        ));
    }

    public function get_branch_timeslots() {
        // Check if we have the required data
        if (!isset($_POST['action']) || $_POST['action'] !== 'get_branch_timeslots') {
            wp_send_json_error('Invalid action');
        }

        // Check for nonce
        if (!isset($_POST['nonce'])) {
            wp_send_json_error('Missing nonce');
        }

        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'get_branch_timeslots')) {
            wp_send_json_error('Invalid nonce');
        }

        $branch_id = intval($_POST['branch_id']);
        $date = sanitize_text_field($_POST['date']);

        if (!$branch_id || !$date) {
            wp_send_json_error('Missing required parameters');
        }

        // Get branch time slots
        $timeslots = $this->get_available_timeslots($branch_id, $date);

        if (empty($timeslots)) {
            wp_send_json_error('No time slots available');
        }

        wp_send_json_success(array(
                'timeslots' => $timeslots
        ));
    }

    private function get_available_timeslots($branch_id, $date) {
        $timeslots = array();

        // Default time slots (you can customize these)
        $default_slots = array(
                '09:00|12:00' => '9:00 AM - 12:00 PM',
                '12:00|15:00' => '12:00 PM - 3:00 PM',
                '15:00|18:00' => '3:00 PM - 6:00 PM'
        );

        // Check if it's a weekend (customize as needed)
        $day_of_week = date('w', strtotime($date));
        if ($day_of_week == 0 || $day_of_week == 6) { // Sunday or Saturday
            // Weekend slots (you can customize these)
            $default_slots = array(
                    '10:00|14:00' => '10:00 AM - 2:00 PM'
            );
        }

        foreach ($default_slots as $time_range => $label) {
            $timeslots[] = array(
                    'value' => $date . '|' . $time_range,
                    'label' => $label
            );
        }

        return $timeslots;
    }

    /**
     * Auto-select local pickup shipping when cash on collection is selected
     */
    public function auto_select_local_pickup_shipping() {
        // Since we disable all shipping methods for Cash on Collection,
        // we don't need to auto-select any shipping method
        // This method is kept for compatibility but does nothing
        return;
    }

    /**
     * Ensure shipping method is selected during checkout process
     */
    public function ensure_shipping_method_selected() {
        // Since we disable all shipping methods for Cash on Collection,
        // we don't need to ensure any shipping method is selected
        // This method is kept for compatibility but does nothing
        return;
    }

    /**
     * Filter shipping methods based on payment method
     */
    public function filter_shipping_methods($rates, $package) {
        // Only apply on checkout page
        if (!is_checkout()) {
            return $rates;
        }
        
        // Get chosen payment method from session or POST
        $chosen_payment_method = WC()->session->get('chosen_payment_method');
        
        // If not in session, try to get from POST data (AJAX requests)
        if (!$chosen_payment_method && isset($_POST['payment_method'])) {
            $chosen_payment_method = sanitize_text_field($_POST['payment_method']);
            WC()->session->set('chosen_payment_method', $chosen_payment_method);
        }
        
        // If cash on collection is selected, disable ALL shipping methods
        if ($chosen_payment_method === 'click_collect_cash_on_collect') {
            return array(); // Empty array disables all shipping methods
        }
        
        // If cash on collection is NOT selected, hide click and collect shipping
        $filtered_rates = array();
        
        foreach ($rates as $rate_key => $rate) {
            // Hide click and collect shipping method when other payment methods are selected
            if (strpos($rate_key, 'click_collect_shipping') === false) {
                $filtered_rates[$rate_key] = $rate;
            }
        }
        
        return $filtered_rates;
    }

    /**
     * Remove shipping from checkout when cash on collection is selected
     */
    public function remove_shipping_for_cash_on_collection() {
        if (!is_checkout()) {
            return;
        }
        
        $chosen_payment_method = WC()->session->get('chosen_payment_method');
        
        if ($chosen_payment_method === 'click_collect_cash_on_collect') {
            // Clear shipping methods from session
            WC()->session->set('chosen_shipping_methods', array());
            
            // Clear shipping packages
            WC()->session->set('shipping_for_package_0', null);
        }
    }

    /**
     * Bypass shipping validation for cash on collection
     */
    public function bypass_shipping_validation_for_cash_on_collection($needs_shipping) {
        if (!is_checkout()) {
            return $needs_shipping;
        }
        
        $chosen_payment_method = WC()->session->get('chosen_payment_method');
        
        // If cash on collection is selected, tell WooCommerce that shipping is not needed
        if ($chosen_payment_method === 'click_collect_cash_on_collect') {
            return false;
        }
        
        return $needs_shipping;
    }

    /**
     * Modify checkout fields to remove shipping when cash on collection is selected
     */
    public function modify_checkout_fields_for_cash_on_collection($fields) {
        if (!is_checkout()) {
            return $fields;
        }
        
        $chosen_payment_method = WC()->session->get('chosen_payment_method');
        
        if ($chosen_payment_method === 'click_collect_cash_on_collect') {
            // Remove shipping fields entirely
            if (isset($fields['shipping'])) {
                unset($fields['shipping']);
            }
            
            // Remove ship to different address option
            if (isset($fields['billing']['ship_to_different_address'])) {
                unset($fields['billing']['ship_to_different_address']);
            }
        }
        
        return $fields;
    }

    /**
     * AJAX handler to update shipping methods when payment method changes
     */
    public function ajax_update_shipping_methods() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'click_collect_nonce')) {
            wp_send_json_error('Invalid nonce');
            return;
        }
        
        $payment_method = sanitize_text_field($_POST['payment_method']);
        
        // Update the chosen payment method in session
        WC()->session->set('chosen_payment_method', $payment_method);
        
        // If cash on collection is selected, auto-select the shipping method
        if ($payment_method === 'click_collect_cash_on_collect') {
            $this->auto_select_local_pickup_shipping();
        }
        
        // Return success
        wp_send_json_success(array(
            'message' => 'Shipping methods updated',
            'payment_method' => $payment_method
        ));
    }

    /**
     * Add shipping control scripts to footer
     */
    public function add_shipping_control_scripts() {
        if (!is_checkout()) {
            return;
        }
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Enhanced payment method change handler
            $('form.checkout').on('change', 'input[name="payment_method"]', function() {
                // Trigger WooCommerce AJAX checkout update
                $('body').trigger('update_checkout');
            });
            
            function controlShippingMethods() {
                var selectedPayment = $('input[name="payment_method"]:checked').val();
                
                if (selectedPayment === 'click_collect_cash_on_collect') {
                    // Hide all shipping sections immediately
                    hideShippingSections();
                } else {
                    // Show shipping sections
                    showShippingSections();
                }
            }
            
            function hideShippingSections() {
                // Hide shipping sections with multiple selectors
                var shippingSelectors = [
                    '.woocommerce-shipping-fields',
                    '#ship-to-different-address',
                    '.shipping_address',
                    '.woocommerce-shipping-methods',
                    '.woocommerce-shipping-totals',
                    '.shipping',
                    '#shipping_method',
                    '.woocommerce-shipping',
                    '.woocommerce-checkout-review-order-table .woocommerce-shipping',
                    '.woocommerce-checkout-review-order-table tr.shipping',
                    '.shop_table .shipping'
                ];
                
                $.each(shippingSelectors, function(index, selector) {
                    $(selector).hide();
                });
                
                // Hide shipping rows in order totals table
                $('.woocommerce-checkout-review-order-table tr').each(function() {
                    var $row = $(this);
                    var text = $row.text().toLowerCase();
                    if (text.includes('shipping')) {
                        $row.hide();
                    }
                });
            }
            
            function showShippingSections() {
                // Show shipping sections
                var shippingSelectors = [
                    '.woocommerce-shipping-fields',
                    '#ship-to-different-address',
                    '.shipping_address',
                    '.woocommerce-shipping-methods',
                    '.woocommerce-shipping-totals',
                    '.shipping',
                    '#shipping_method',
                    '.woocommerce-shipping',
                    '.woocommerce-checkout-review-order-table .woocommerce-shipping',
                    '.woocommerce-checkout-review-order-table tr.shipping',
                    '.shop_table .shipping'
                ];
                
                $.each(shippingSelectors, function(index, selector) {
                    $(selector).show();
                });
            }
            
            // Run on page load
            setTimeout(controlShippingMethods, 1000);
            
            // Run when payment method changes
            $(document.body).on('change', 'input[name="payment_method"]', function() {
                controlShippingMethods();
            });
            
            // Run when checkout is updated
            $(document.body).on('updated_checkout', function() {
                setTimeout(controlShippingMethods, 500);
            });
        });
        </script>
        
        <style type="text/css">
        .disabled-shipping-method {
            opacity: 0.5;
            pointer-events: none;
            position: relative;
        }
        
        .disabled-shipping-method::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            z-index: 10;
        }
        
        .disabled-shipping-method label {
            cursor: not-allowed !important;
        }
        
        .disabled-shipping-method input[type="radio"] {
            cursor: not-allowed !important;
        }
        </style>
        <?php
    }


    private function calculate_distance($location, $branch_lat, $branch_lng) {
        // This is a simplified distance calculation
        // In a real implementation, you'd use proper geocoding and distance calculation

        // For demo purposes, return a random distance between 0.5 and 15 miles
        return round(rand(5, 150) / 10, 1);
    }

    /**
     * Register block payment method
     */
    public function register_block_payment_method() {
        // This method is called when WooCommerce blocks are loaded
        // The actual registration happens in register_payment_method_type
    }

    /**
     * Register payment method type for blocks
     *
     * @param Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry
     * @return void
     */
    public function register_payment_method_type($payment_method_registry) {
        if (!class_exists('Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry')) {
            return;
        }

        // Register the Cash on Collection payment method for blocks
        $payment_method_registry->register(
            new ClickAndCollect_Block_Payment_Method()
        );
    }
}

/**
 * Block Payment Method Class for Cash on Collection
 */
class ClickAndCollect_Block_Payment_Method extends Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {

    /**
     * Payment method name defined by payment methods extending this class.
     *
     * @var string
     */
    protected $name = 'click_collect_cash_on_collect';

    /**
     * Settings from the WP options table
     *
     * @var array
     */
    protected $settings = array();

    /**
     * Constructor
     */
    public function __construct() {
        $this->settings = get_option('woocommerce_click_collect_cash_on_collect_settings', array());
    }

    /**
     * Initializes the payment method type.
     */
    public function initialize() {
        $this->settings = get_option('woocommerce_click_collect_cash_on_collect_settings', array());
    }

    /**
     * Returns if this payment method should be active. If false, the scripts will not be enqueued.
     *
     * @return boolean
     */
    public function is_active() {
        // Check if Click & Collect is enabled
        if (!ClickAndCollect_Settings::is_enabled()) {
            return false;
        }

        // Check if the gateway is enabled
        return !empty($this->settings['enabled']) && 'yes' === $this->settings['enabled'];
    }

    /**
     * Returns an array of scripts/handles to be registered for this payment method.
     *
     * @return array
     */
    public function get_payment_method_script_handles() {
        $asset_path   = CLICK_COLLECT_PLUGIN_DIR . 'build/index.asset.php';
        $version      = CLICK_COLLECT_VERSION;
        $dependencies = array();

        if (file_exists($asset_path)) {
            $asset        = require $asset_path;
            $version      = is_array($asset) && isset($asset['version']) ? $asset['version'] : $version;
            $dependencies = is_array($asset) && isset($asset['dependencies']) ? $asset['dependencies'] : $dependencies;
        }

        wp_register_script(
            'wc-click-and-collect-blocks',
            CLICK_COLLECT_PLUGIN_URL . 'build/index.js',
            $dependencies,
            $version,
            true
        );

        return array('wc-click-and-collect-blocks');
    }

    /**
     * Returns an array of key=>value pairs of data made available to the payment methods script.
     *
     * @return array
     */
    public function get_payment_method_data() {
        return array(
            'click_collect_cash_on_collect_data' => array(
                'title'       => $this->get_setting('title', __('Cash on Collection', 'click-and-collect')),
                'description' => $this->get_setting('description', __('Pay with cash when you collect your order from the selected pickup point.', 'click-and-collect')),
                'supports'    => $this->get_supported_features(),
            ),
        );
    }

    /**
     * Returns an array of supported features.
     *
     * @return string[]
     */
    public function get_supported_features() {
        return apply_filters(
            'woocommerce_click_and_collect_payment_supported_features',
            array('products')
        );
    }

    /**
     * Get setting from gateway settings
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    protected function get_setting($key, $default = '') {
        return isset($this->settings[$key]) ? $this->settings[$key] : $default;
    }
    
    /**
     * Get branch time slots via AJAX
     */
    public function get_branch_timeslots() {
        // Check if we have the required data
        if (!isset($_POST['action']) || $_POST['action'] !== 'get_branch_timeslots') {
            wp_send_json_error('Invalid action');
        }
        
        // Check for nonce
        if (!isset($_POST['nonce'])) {
            wp_send_json_error('Missing nonce');
        }
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'get_branch_timeslots')) {
            wp_send_json_error('Invalid nonce');
        }
        
        $branch_id = intval($_POST['branch_id']);
        $date = sanitize_text_field($_POST['date']);
        
        if (!$branch_id || !$date) {
            wp_send_json_error('Missing required parameters');
        }
        
        // Get branch time slots
        $timeslots = $this->get_available_timeslots($branch_id, $date);
        
        if (empty($timeslots)) {
            wp_send_json_error('No time slots available');
        }
        
        wp_send_json_success(array(
            'timeslots' => $timeslots
        ));
    }
    
    /**
     * Get available time slots for a branch and date
     */
    private function get_available_timeslots($branch_id, $date) {
        $timeslots = array();
        
        // Default time slots (you can customize these)
        $default_slots = array(
            '09:00|12:00' => '9:00 AM - 12:00 PM',
            '12:00|15:00' => '12:00 PM - 3:00 PM',
            '15:00|18:00' => '3:00 PM - 6:00 PM'
        );
        
        // Check if it's a weekend (customize as needed)
        $day_of_week = date('w', strtotime($date));
        if ($day_of_week == 0 || $day_of_week == 6) { // Sunday or Saturday
            // Weekend slots (you can customize these)
            $default_slots = array(
                '10:00|14:00' => '10:00 AM - 2:00 PM'
            );
        }
        
        foreach ($default_slots as $time_range => $label) {
            $timeslots[] = array(
                'value' => $date . '|' . $time_range,
                'label' => $label
            );
        }
        
        return $timeslots;
    }
    
    /**
     * Search for nearby branches via AJAX
     */
    public function search_nearby_branches() {
        // Check if we have the required data
        if (!isset($_POST['action']) || $_POST['action'] !== 'search_nearby_branches') {
            wp_send_json_error('Invalid action');
        }
        
        // Check for nonce
        if (!isset($_POST['nonce'])) {
            wp_send_json_error('Missing nonce');
        }
        
        if (!isset($_POST['location'])) {
            wp_send_json_error('Missing location');
        }
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'search_nearby_branches')) {
            wp_send_json_error('Invalid nonce');
        }
        
        $location = sanitize_text_field($_POST['location']);

        if (empty($location)) {
            wp_send_json_error('Location is required');
        }

        // Get all branches
        $branches = get_posts(array(
            'post_type' => 'click_collect_branch',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));

        $nearby_branches = array();

        foreach ($branches as $branch) {
            $address = get_post_meta($branch->ID, '_branch_address', true);
            $city = get_post_meta($branch->ID, '_branch_city', true);
            $postal_code = get_post_meta($branch->ID, '_branch_postal_code', true);
            $phone = get_post_meta($branch->ID, '_branch_phone', true);
            $latitude = get_post_meta($branch->ID, '_branch_latitude', true);
            $longitude = get_post_meta($branch->ID, '_branch_longitude', true);

            // Simple matching logic - you can enhance this with proper geocoding
            $location_lower = strtolower($location);
            $is_match = false;

            // Check if location matches postal code, city, or part of address
            if ($postal_code && strpos(strtolower($postal_code), $location_lower) !== false) {
                $is_match = true;
            } elseif ($city && strpos(strtolower($city), $location_lower) !== false) {
                $is_match = true;
            } elseif ($address && strpos(strtolower($address), $location_lower) !== false) {
                $is_match = true;
            } elseif ($branch->post_title && strpos(strtolower($branch->post_title), $location_lower) !== false) {
                $is_match = true;
            }

            // If no specific match, include all branches for demo purposes
            if (!$is_match && (strpos($location_lower, 'demo') !== false || strpos($location_lower, 'test') !== false)) {
                $is_match = true;
            }

            if ($is_match) {
                // Calculate distance (simplified - you can use proper distance calculation)
                $distance = $this->calculate_distance($location, $latitude, $longitude);

                $nearby_branches[] = array(
                    'id' => $branch->ID,
                    'name' => $branch->post_title,
                    'address' => $address,
                    'city' => $city,
                    'postal_code' => $postal_code,
                    'phone' => $phone,
                    'distance' => $distance . ' miles',
                    'latitude' => $latitude,
                    'longitude' => $longitude
                );
            }
        }

        // If no matches found, show all branches as fallback
        if (empty($nearby_branches)) {
            foreach ($branches as $branch) {
                $address = get_post_meta($branch->ID, '_branch_address', true);
                $city = get_post_meta($branch->ID, '_branch_city', true);
                $postal_code = get_post_meta($branch->ID, '_branch_postal_code', true);
                $phone = get_post_meta($branch->ID, '_branch_phone', true);
                $latitude = get_post_meta($branch->ID, '_branch_latitude', true);
                $longitude = get_post_meta($branch->ID, '_branch_longitude', true);

                $distance = $this->calculate_distance($location, $latitude, $longitude);

                $nearby_branches[] = array(
                    'id' => $branch->ID,
                    'name' => $branch->post_title,
                    'address' => $address,
                    'city' => $city,
                    'postal_code' => $postal_code,
                    'phone' => $phone,
                    'distance' => $distance . ' miles',
                    'latitude' => $latitude,
                    'longitude' => $longitude
                );
            }
        }

        // Sort by distance
        usort($nearby_branches, function($a, $b) {
            return floatval($a['distance']) <=> floatval($b['distance']);
        });

        // Limit to 10 nearest branches
        $nearby_branches = array_slice($nearby_branches, 0, 10);
        
        
        wp_send_json_success(array(
            'branches' => $nearby_branches
        ));
    }
    
    /**
     * Calculate distance between location and branch (simplified)
     */
    private function calculate_distance($location, $branch_lat, $branch_lng) {
        // This is a simplified distance calculation
        // In a real implementation, you'd use proper geocoding and distance calculation
        
        // For demo purposes, return a random distance between 0.5 and 15 miles
        return round(rand(5, 150) / 10, 1);
    }
    
    
}

