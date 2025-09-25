<?php
/**
 * Frontend Assets Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Frontend Assets Manager
 */
class ClickAndCollect_Frontend_Assets {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_footer', array($this, 'add_pickup_modal'));
    }

    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        // Only load on checkout page
        if (!is_checkout()) {
            return;
        }

        // Check if Click & Collect is enabled
        if (!ClickAndCollect_Settings::is_enabled()) {
            return;
        }

        wp_enqueue_style(
            'click-collect-frontend',
            CLICK_COLLECT_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            CLICK_COLLECT_VERSION
        );

        wp_enqueue_script(
            'click-collect-frontend',
            CLICK_COLLECT_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery'),
            CLICK_COLLECT_VERSION,
            true
        );

        // Localize script
        wp_localize_script('click-collect-frontend', 'clickCollect', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('click_collect_nonce'),
            'geocodeNonce' => wp_create_nonce('click_collect_geocode_nonce'),
            'strings' => array(
                'selectPickupPoint' => __('Select Pickup Point', 'click-and-collect'),
                'pickupPointSelected' => __('Pickup point selected', 'click-and-collect'),
                'noPickupPointSelected' => __('Please select a pickup point', 'click-and-collect'),
                'loading' => __('Loading...', 'click-and-collect'),
                'error' => __('An error occurred. Please try again.', 'click-and-collect'),
                'enterPostalCode' => __('Enter your postal code', 'click-and-collect'),
                'orUseLocation' => __('or use your current location', 'click-and-collect'),
                'searchBranches' => __('Search Branches', 'click-and-collect'),
                'selectBranch' => __('Select Branch', 'click-and-collect'),
                'selectTimeSlot' => __('Select Time Slot', 'click-and-collect'),
                'confirmSelection' => __('Confirm Selection', 'click-and-collect'),
                'cancel' => __('Cancel', 'click-and-collect'),
                'close' => __('Close', 'click-and-collect'),
                'noBranchesFound' => __('No pickup points found in your area', 'click-and-collect'),
                'tryDifferentPostalCode' => __('Try a different postal code or increase search radius', 'click-and-collect'),
                'noTimeSlotsAvailable' => __('No time slots available for this date', 'click-and-collect'),
                'selectDate' => __('Select Date', 'click-and-collect'),
                'kmAway' => __('km away', 'click-and-collect'),
                'available' => __('Available', 'click-and-collect'),
                'fullyBooked' => __('Fully booked', 'click-and-collect'),
                'getDirections' => __('Get Directions', 'click-and-collect'),
                'callBranch' => __('Call Branch', 'click-and-collect'),
                'pickupDetails' => __('Pickup Details', 'click-and-collect'),
                'branch' => __('Branch', 'click-and-collect'),
                'address' => __('Address', 'click-and-collect'),
                'phone' => __('Phone', 'click-and-collect'),
                'collectionTime' => __('Collection Time', 'click-and-collect'),
                'distance' => __('Distance', 'click-and-collect'),
                'getCurrentLocation' => __('Get Current Location', 'click-and-collect'),
                'locationPermissionDenied' => __('Location permission denied. Please enter your postal code manually.', 'click-and-collect'),
                'locationNotAvailable' => __('Location not available. Please enter your postal code manually.', 'click-and-collect'),
                'invalidPostalCode' => __('Please enter a valid postal code', 'click-and-collect'),
                'selectTimeSlotFirst' => __('Please select a time slot first', 'click-and-collect'),
                'confirmPickupSelection' => __('Confirm Pickup Selection', 'click-and-collect'),
                'youHaveSelected' => __('You have selected:', 'click-and-collect'),
                'pickupPoint' => __('Pickup Point', 'click-and-collect'),
                'timeSlot' => __('Time Slot', 'click-and-collect'),
                'proceedToCheckout' => __('Proceed to Checkout', 'click-and-collect')
            ),
            'settings' => array(
                'enableGeolocation' => get_option('click_collect_settings')['enable_geolocation'] ?? true,
                'searchRadius' => get_option('click_collect_settings')['search_radius'] ?? 50,
                'maxBookingsPerSlot' => get_option('click_collect_settings')['max_bookings_per_slot'] ?? 10
            )
        ));
    }

    /**
     * Add pickup selection modal to footer
     */
    public function add_pickup_modal() {
        if (!is_checkout()) {
            return;
        }

        ?>
        <!-- Click & Collect Pickup Point Selection Modal -->
        <div id="click-collect-modal" class="click-collect-modal" style="display: none;">
            <div class="click-collect-modal-overlay"></div>
            <div class="click-collect-modal-content">
                <div class="click-collect-modal-header">
                    <h3><?php esc_html_e('Select Pickup Point', 'click-and-collect'); ?></h3>
                    <button type="button" class="click-collect-modal-close" aria-label="<?php esc_attr_e('Close', 'click-and-collect'); ?>">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
                
                <div class="click-collect-modal-body">
                    <!-- Step 1: Location Input -->
                    <div class="click-collect-step" id="step-location" data-step="1">
                        <div class="click-collect-location-input">
                            <label for="postal-code-input"><?php esc_html_e('Enter your postal code', 'click-and-collect'); ?></label>
                            <div class="location-input-group">
                                <input type="text" id="postal-code-input" placeholder="<?php esc_attr_e('e.g., 12345', 'click-and-collect'); ?>" maxlength="10">
                                <button type="button" id="search-branches-btn" class="button primary"><?php esc_html_e('Search', 'click-and-collect'); ?></button>
                            </div>
                            
                            <div class="location-divider">
                                <span><?php esc_html_e('or', 'click-and-collect'); ?></span>
                            </div>
                            
                            <button type="button" id="get-location-btn" class="button secondary">
                                <span class="dashicons dashicons-location"></span>
                                <?php esc_html_e('Use Current Location', 'click-and-collect'); ?>
                            </button>
                            
                            <div class="location-loading" style="display: none;">
                                <span class="spinner is-active"></span>
                                <?php esc_html_e('Getting your location...', 'click-and-collect'); ?>
                            </div>
                        </div>
                        
                        <div class="click-collect-error" id="location-error" style="display: none;"></div>
                    </div>
                    
                    <!-- Step 2: Branch Selection -->
                    <div class="click-collect-step" id="step-branches" data-step="2" style="display: none;">
                        <div class="branches-header">
                            <h4><?php esc_html_e('Available Pickup Points', 'click-and-collect'); ?></h4>
                            <button type="button" id="change-location-btn" class="button secondary small"><?php esc_html_e('Change Location', 'click-and-collect'); ?></button>
                        </div>
                        
                        <div class="branches-list" id="branches-list">
                            <!-- Branches will be populated here -->
                        </div>
                        
                        <div class="click-collect-error" id="branches-error" style="display: none;"></div>
                    </div>
                    
                    <!-- Step 3: Time Slot Selection -->
                    <div class="click-collect-step" id="step-timeslots" data-step="3" style="display: none;">
                        <div class="timeslots-header">
                            <h4><?php esc_html_e('Select Collection Time', 'click-and-collect'); ?></h4>
                            <button type="button" id="change-branch-btn" class="button secondary small"><?php esc_html_e('Change Branch', 'click-and-collect'); ?></button>
                        </div>
                        
                        <div class="selected-branch-info" id="selected-branch-info">
                            <!-- Selected branch info will be displayed here -->
                        </div>
                        
                        <div class="date-selector">
                            <label for="pickup-date"><?php esc_html_e('Select Date', 'click-and-collect'); ?></label>
                            <input type="date" id="pickup-date" min="<?php echo esc_attr(date('Y-m-d')); ?>" max="<?php echo esc_attr(date('Y-m-d', strtotime('+30 days'))); ?>">
                        </div>
                        
                        <div class="timeslots-list" id="timeslots-list">
                            <!-- Time slots will be populated here -->
                        </div>
                        
                        <div class="click-collect-error" id="timeslots-error" style="display: none;"></div>
                    </div>
                    
                    <!-- Step 4: Confirmation -->
                    <div class="click-collect-step" id="step-confirmation" data-step="4" style="display: none;">
                        <div class="confirmation-header">
                            <h4><?php esc_html_e('Confirm Your Selection', 'click-and-collect'); ?></h4>
                        </div>
                        
                        <div class="confirmation-details" id="confirmation-details">
                            <!-- Confirmation details will be displayed here -->
                        </div>
                    </div>
                </div>
                
                <div class="click-collect-modal-footer">
                    <div class="modal-buttons">
                        <button type="button" id="modal-cancel-btn" class="button secondary"><?php esc_html_e('Cancel', 'click-and-collect'); ?></button>
                        <button type="button" id="modal-back-btn" class="button secondary" style="display: none;"><?php esc_html_e('Back', 'click-and-collect'); ?></button>
                        <button type="button" id="modal-confirm-btn" class="button primary" style="display: none;"><?php esc_html_e('Confirm Selection', 'click-and-collect'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Pickup Point Selection Button -->
        <div id="pickup-selection-trigger" style="display: none;">
            <button type="button" id="select-pickup-point-btn" class="button alt">
                <span class="dashicons dashicons-store"></span>
                <?php esc_html_e('Select Pickup Point', 'click-and-collect'); ?>
            </button>
        </div>
        
        <!-- Pickup Info Display -->
        <div id="pickup-info-display" style="display: none;">
            <div class="pickup-info-card">
                <div class="pickup-info-header">
                    <h4><?php esc_html_e('Pickup Details', 'click-and-collect'); ?></h4>
                    <button type="button" id="change-pickup-btn" class="button secondary small"><?php esc_html_e('Change', 'click-and-collect'); ?></button>
                </div>
                <div class="pickup-info-content" id="pickup-info-content">
                    <!-- Pickup info will be displayed here -->
                </div>
            </div>
        </div>
        <?php
    }
}
