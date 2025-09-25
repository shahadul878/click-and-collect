<?php
/**
 * Validation Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Validation Helper for Click & Collect
 */
class ClickAndCollect_Validation {

    /**
     * Constructor
     */
    public function __construct() {
        // Validation methods are static and called as needed
    }

    /**
     * Validate postal code format
     */
    public static function validate_postal_code($postal_code, $country_code = '') {
        if (empty($postal_code)) {
            return new WP_Error('empty_postal_code', __('Postal code is required.', 'click-and-collect'));
        }

        $postal_code = sanitize_text_field($postal_code);
        
        // Basic length validation (most postal codes are 3-10 characters)
        if (strlen($postal_code) < 3 || strlen($postal_code) > 10) {
            return new WP_Error('invalid_postal_code', __('Invalid postal code format.', 'click-and-collect'));
        }

        // Country-specific validation can be added here
        switch (strtoupper($country_code)) {
            case 'US':
                return self::validate_us_postal_code($postal_code);
            case 'CA':
                return self::validate_canada_postal_code($postal_code);
            case 'GB':
                return self::validate_uk_postal_code($postal_code);
            case 'AU':
                return self::validate_australia_postal_code($postal_code);
            case 'DE':
                return self::validate_germany_postal_code($postal_code);
            default:
                // Generic validation for other countries
                return self::validate_generic_postal_code($postal_code);
        }
    }

    /**
     * Validate US postal code
     */
    private static function validate_us_postal_code($postal_code) {
        // US ZIP codes: 12345 or 12345-6789
        if (preg_match('/^\d{5}(-\d{4})?$/', $postal_code)) {
            return true;
        }
        
        return new WP_Error('invalid_us_postal_code', __('Invalid US postal code format.', 'click-and-collect'));
    }

    /**
     * Validate Canada postal code
     */
    private static function validate_canada_postal_code($postal_code) {
        // Canadian postal codes: A1A 1A1
        if (preg_match('/^[A-Za-z]\d[A-Za-z] ?\d[A-Za-z]\d$/', $postal_code)) {
            return true;
        }
        
        return new WP_Error('invalid_canada_postal_code', __('Invalid Canadian postal code format.', 'click-and-collect'));
    }

    /**
     * Validate UK postal code
     */
    private static function validate_uk_postal_code($postal_code) {
        // UK postal codes: various formats
        if (preg_match('/^[A-Z]{1,2}\d[A-Z\d]? ?\d[A-Z]{2}$/i', $postal_code)) {
            return true;
        }
        
        return new WP_Error('invalid_uk_postal_code', __('Invalid UK postal code format.', 'click-and-collect'));
    }

    /**
     * Validate Australia postal code
     */
    private static function validate_australia_postal_code($postal_code) {
        // Australian postal codes: 4 digits
        if (preg_match('/^\d{4}$/', $postal_code)) {
            return true;
        }
        
        return new WP_Error('invalid_australia_postal_code', __('Invalid Australian postal code format.', 'click-and-collect'));
    }

    /**
     * Validate Germany postal code
     */
    private static function validate_germany_postal_code($postal_code) {
        // German postal codes: 5 digits
        if (preg_match('/^\d{5}$/', $postal_code)) {
            return true;
        }
        
        return new WP_Error('invalid_germany_postal_code', __('Invalid German postal code format.', 'click-and-collect'));
    }

    /**
     * Validate generic postal code
     */
    private static function validate_generic_postal_code($postal_code) {
        // Basic alphanumeric validation
        if (preg_match('/^[A-Za-z0-9\s\-]+$/', $postal_code)) {
            return true;
        }
        
        return new WP_Error('invalid_postal_code', __('Invalid postal code format.', 'click-and-collect'));
    }

    /**
     * Validate coordinates
     */
    public static function validate_coordinates($latitude, $longitude) {
        $latitude = floatval($latitude);
        $longitude = floatval($longitude);

        if ($latitude < -90 || $latitude > 90) {
            return new WP_Error('invalid_latitude', __('Latitude must be between -90 and 90 degrees.', 'click-and-collect'));
        }

        if ($longitude < -180 || $longitude > 180) {
            return new WP_Error('invalid_longitude', __('Longitude must be between -180 and 180 degrees.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate branch ID
     */
    public static function validate_branch_id($branch_id) {
        $branch_id = intval($branch_id);
        
        if ($branch_id <= 0) {
            return new WP_Error('invalid_branch_id', __('Invalid branch ID.', 'click-and-collect'));
        }

        $branch = get_post($branch_id);
        
        if (!$branch || $branch->post_type !== 'click_collect_branch') {
            return new WP_Error('branch_not_found', __('Branch not found.', 'click-and-collect'));
        }

        if ($branch->post_status !== 'publish') {
            return new WP_Error('branch_not_active', __('Branch is not active.', 'click-and-collect'));
        }

        $branch_status = get_post_meta($branch_id, '_branch_status', true);
        if ($branch_status !== 'active') {
            return new WP_Error('branch_inactive', __('Branch is inactive.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate timeslot format
     */
    public static function validate_timeslot($timeslot_start, $timeslot_end) {
        if (empty($timeslot_start) || empty($timeslot_end)) {
            return new WP_Error('empty_timeslot', __('Timeslot start and end times are required.', 'click-and-collect'));
        }

        // Validate datetime format
        $start_time = strtotime($timeslot_start);
        $end_time = strtotime($timeslot_end);

        if ($start_time === false) {
            return new WP_Error('invalid_start_time', __('Invalid timeslot start time format.', 'click-and-collect'));
        }

        if ($end_time === false) {
            return new WP_Error('invalid_end_time', __('Invalid timeslot end time format.', 'click-and-collect'));
        }

        if ($start_time >= $end_time) {
            return new WP_Error('invalid_timeslot_range', __('Timeslot start time must be before end time.', 'click-and-collect'));
        }

        // Check if timeslot is in the past
        if ($start_time < current_time('timestamp')) {
            return new WP_Error('past_timeslot', __('Cannot book timeslots in the past.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate order ID
     */
    public static function validate_order_id($order_id) {
        $order_id = intval($order_id);
        
        if ($order_id <= 0) {
            return new WP_Error('invalid_order_id', __('Invalid order ID.', 'click-and-collect'));
        }

        $order = wc_get_order($order_id);
        
        if (!$order) {
            return new WP_Error('order_not_found', __('Order not found.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate phone number
     */
    public static function validate_phone_number($phone_number) {
        if (empty($phone_number)) {
            return new WP_Error('empty_phone', __('Phone number is required.', 'click-and-collect'));
        }

        $phone_number = sanitize_text_field($phone_number);
        
        // Basic phone number validation (allows various international formats)
        if (!preg_match('/^[\+]?[\d\s\-\(\)\.]{7,20}$/', $phone_number)) {
            return new WP_Error('invalid_phone', __('Invalid phone number format.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate email address
     */
    public static function validate_email($email) {
        if (empty($email)) {
            return new WP_Error('empty_email', __('Email address is required.', 'click-and-collect'));
        }

        $email = sanitize_email($email);
        
        if (!is_email($email)) {
            return new WP_Error('invalid_email', __('Invalid email address format.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate branch data
     */
    public static function validate_branch_data($data) {
        $errors = new WP_Error();

        // Validate required fields
        if (empty($data['name'])) {
            $errors->add('missing_name', __('Branch name is required.', 'click-and-collect'));
        }

        if (empty($data['address'])) {
            $errors->add('missing_address', __('Branch address is required.', 'click-and-collect'));
        }

        // Validate phone if provided
        if (!empty($data['phone'])) {
            $phone_validation = self::validate_phone_number($data['phone']);
            if (is_wp_error($phone_validation)) {
                $errors->merge_from($phone_validation);
            }
        }

        // Validate email if provided
        if (!empty($data['email'])) {
            $email_validation = self::validate_email($data['email']);
            if (is_wp_error($email_validation)) {
                $errors->merge_from($email_validation);
            }
        }

        // Validate coordinates if provided
        if (!empty($data['latitude']) && !empty($data['longitude'])) {
            $coords_validation = self::validate_coordinates($data['latitude'], $data['longitude']);
            if (is_wp_error($coords_validation)) {
                $errors->merge_from($coords_validation);
            }
        }

        // Validate capacity
        if (!empty($data['capacity'])) {
            $capacity = intval($data['capacity']);
            if ($capacity < 1 || $capacity > 100) {
                $errors->add('invalid_capacity', __('Branch capacity must be between 1 and 100.', 'click-and-collect'));
            }
        }

        // Validate slot duration
        if (!empty($data['slot_duration'])) {
            $duration = intval($data['slot_duration']);
            if ($duration < 15 || $duration > 120) {
                $errors->add('invalid_slot_duration', __('Slot duration must be between 15 and 120 minutes.', 'click-and-collect'));
            }
        }

        return $errors->has_errors() ? $errors : true;
    }

    /**
     * Validate working hours
     */
    public static function validate_working_hours($working_hours) {
        $errors = new WP_Error();

        if (!is_array($working_hours)) {
            $errors->add('invalid_working_hours', __('Working hours must be an array.', 'click-and-collect'));
            return $errors;
        }

        $days = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');

        foreach ($days as $day) {
            if (isset($working_hours[$day])) {
                $day_hours = $working_hours[$day];

                if (!is_array($day_hours)) {
                    $errors->add('invalid_day_hours', sprintf(__('Invalid working hours format for %s.', 'click-and-collect'), $day));
                    continue;
                }

                if (!empty($day_hours['enabled'])) {
                    if (empty($day_hours['start']) || empty($day_hours['end'])) {
                        $errors->add('missing_hours', sprintf(__('Start and end times are required for %s.', 'click-and-collect'), $day));
                        continue;
                    }

                    // Validate time format
                    if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $day_hours['start'])) {
                        $errors->add('invalid_start_time', sprintf(__('Invalid start time format for %s.', 'click-and-collect'), $day));
                    }

                    if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $day_hours['end'])) {
                        $errors->add('invalid_end_time', sprintf(__('Invalid end time format for %s.', 'click-and-collect'), $day));
                    }

                    // Check if start time is before end time
                    if ($day_hours['start'] >= $day_hours['end']) {
                        $errors->add('invalid_time_range', sprintf(__('Start time must be before end time for %s.', 'click-and-collect'), $day));
                    }
                }
            }
        }

        return $errors->has_errors() ? $errors : true;
    }

    /**
     * Sanitize branch data
     */
    public static function sanitize_branch_data($data) {
        $sanitized = array();

        $sanitized['name'] = sanitize_text_field($data['name'] ?? '');
        $sanitized['description'] = sanitize_textarea_field($data['description'] ?? '');
        $sanitized['address'] = sanitize_textarea_field($data['address'] ?? '');
        $sanitized['city'] = sanitize_text_field($data['city'] ?? '');
        $sanitized['postal_code'] = sanitize_text_field($data['postal_code'] ?? '');
        $sanitized['country'] = sanitize_text_field($data['country'] ?? '');
        $sanitized['phone'] = sanitize_text_field($data['phone'] ?? '');
        $sanitized['email'] = sanitize_email($data['email'] ?? '');
        $sanitized['latitude'] = sanitize_text_field($data['latitude'] ?? '');
        $sanitized['longitude'] = sanitize_text_field($data['longitude'] ?? '');
        $sanitized['capacity'] = intval($data['capacity'] ?? 10);
        $sanitized['slot_duration'] = intval($data['slot_duration'] ?? 30);
        $sanitized['status'] = sanitize_text_field($data['status'] ?? 'active');

        // Sanitize working hours
        if (isset($data['working_hours']) && is_array($data['working_hours'])) {
            $sanitized['working_hours'] = array();
            foreach ($data['working_hours'] as $day => $hours) {
                $sanitized['working_hours'][$day] = array(
                    'enabled' => !empty($hours['enabled']),
                    'start' => sanitize_text_field($hours['start'] ?? '09:00'),
                    'end' => sanitize_text_field($hours['end'] ?? '18:00')
                );
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize order data
     */
    public static function sanitize_order_data($data) {
        $sanitized = array();

        $sanitized['branch_id'] = intval($data['branch_id'] ?? 0);
        $sanitized['timeslot_start'] = sanitize_text_field($data['timeslot_start'] ?? '');
        $sanitized['timeslot_end'] = sanitize_text_field($data['timeslot_end'] ?? '');
        $sanitized['customer_notes'] = sanitize_textarea_field($data['customer_notes'] ?? '');

        return $sanitized;
    }

    /**
     * Validate Google Maps API key
     */
    public static function validate_google_maps_api_key($api_key) {
        if (empty($api_key)) {
            return new WP_Error('empty_api_key', __('Google Maps API key is required.', 'click-and-collect'));
        }

        $api_key = sanitize_text_field($api_key);
        
        // Basic format validation (Google API keys are typically 39 characters)
        if (strlen($api_key) < 30 || strlen($api_key) > 50) {
            return new WP_Error('invalid_api_key', __('Invalid Google Maps API key format.', 'click-and-collect'));
        }

        // Check if it contains valid characters
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $api_key)) {
            return new WP_Error('invalid_api_key', __('Invalid Google Maps API key format.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate nonce
     */
    public static function validate_nonce($nonce, $action) {
        if (!wp_verify_nonce($nonce, $action)) {
            return new WP_Error('invalid_nonce', __('Security check failed. Please refresh the page and try again.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate user capability
     */
    public static function validate_user_capability($capability = 'manage_woocommerce') {
        if (!current_user_can($capability)) {
            return new WP_Error('insufficient_permissions', __('You do not have permission to perform this action.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate AJAX request
     */
    public static function validate_ajax_request($action, $capability = 'manage_woocommerce') {
        // Check nonce
        $nonce_validation = self::validate_nonce($_POST['nonce'] ?? '', 'click_collect_nonce');
        if (is_wp_error($nonce_validation)) {
            return $nonce_validation;
        }

        // Check user capability
        $capability_validation = self::validate_user_capability($capability);
        if (is_wp_error($capability_validation)) {
            return $capability_validation;
        }

        return true;
    }

    /**
     * Validate search radius
     */
    public static function validate_search_radius($radius) {
        $radius = intval($radius);
        
        if ($radius < 1) {
            return new WP_Error('invalid_radius', __('Search radius must be at least 1 km.', 'click-and-collect'));
        }

        if ($radius > 200) {
            return new WP_Error('invalid_radius', __('Search radius cannot exceed 200 km.', 'click-and-collect'));
        }

        return true;
    }

    /**
     * Validate date range
     */
    public static function validate_date_range($start_date, $end_date) {
        $start_timestamp = strtotime($start_date);
        $end_timestamp = strtotime($end_date);

        if ($start_timestamp === false) {
            return new WP_Error('invalid_start_date', __('Invalid start date format.', 'click-and-collect'));
        }

        if ($end_timestamp === false) {
            return new WP_Error('invalid_end_date', __('Invalid end date format.', 'click-and-collect'));
        }

        if ($start_timestamp > $end_timestamp) {
            return new WP_Error('invalid_date_range', __('Start date must be before end date.', 'click-and-collect'));
        }

        // Check if date range is not too far in the future
        $max_future_date = strtotime('+1 year');
        if ($end_timestamp > $max_future_date) {
            return new WP_Error('date_too_far', __('Date range cannot exceed 1 year in the future.', 'click-and-collect'));
        }

        return true;
    }
}
