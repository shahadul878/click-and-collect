<?php
/**
 * AJAX Handler Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * AJAX Handler for Click & Collect
 */
class ClickAndCollect_Ajax_Handler {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_ajax_click_collect_search_branches', array($this, 'search_branches'));
        add_action('wp_ajax_nopriv_click_collect_search_branches', array($this, 'search_branches'));
        
        add_action('wp_ajax_click_collect_get_timeslots', array($this, 'get_available_timeslots'));
        add_action('wp_ajax_nopriv_click_collect_get_timeslots', array($this, 'get_available_timeslots'));
        
        add_action('wp_ajax_click_collect_get_user_location', array($this, 'get_user_location'));
        add_action('wp_ajax_nopriv_click_collect_get_user_location', array($this, 'get_user_location'));
        
        add_action('wp_ajax_click_collect_validate_pickup', array($this, 'validate_pickup_selection'));
        add_action('wp_ajax_nopriv_click_collect_validate_pickup', array($this, 'validate_pickup_selection'));
    }

    /**
     * Search branches within radius
     */
    public function search_branches() {
        // Check if Click & Collect is enabled
        if (!ClickAndCollect_Settings::is_enabled()) {
            wp_send_json_error(__('Click & Collect is disabled', 'click-and-collect'));
        }

        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'click_collect_nonce')) {
            wp_send_json_error(__('Security check failed', 'click-and-collect'));
        }

        $postal_code = sanitize_text_field($_POST['postal_code'] ?? '');
        $latitude = floatval($_POST['latitude'] ?? 0);
        $longitude = floatval($_POST['longitude'] ?? 0);
        $radius = intval($_POST['radius'] ?? 50);

        // Validate input
        if (empty($postal_code) && ($latitude == 0 || $longitude == 0)) {
            wp_send_json_error(__('Please provide either postal code or location coordinates', 'click-and-collect'));
        }

        $google_maps = new ClickAndCollect_Google_Maps();

        // If postal code provided, geocode it first
        if (!empty($postal_code) && ($latitude == 0 || $longitude == 0)) {
            $coordinates = $google_maps->geocode_address_by_string($postal_code);
            if (!$coordinates) {
                wp_send_json_error(__('Unable to find location for the provided postal code', 'click-and-collect'));
            }
            $latitude = $coordinates['lat'];
            $longitude = $coordinates['lng'];
        }

        // Get branches within radius
        $branches = $google_maps->get_branches_within_radius($latitude, $longitude, $radius);

        if (empty($branches)) {
            wp_send_json_error(__('No pickup points found within the specified radius', 'click-and-collect'));
        }

        // Format branch data for frontend
        $formatted_branches = array();
        foreach ($branches as $branch) {
            $formatted_branches[] = array(
                'id' => $branch->ID,
                'name' => $branch->post_title,
                'address' => $branch->address,
                'phone' => $branch->phone,
                'distance' => $branch->distance,
                'latitude' => floatval($branch->latitude),
                'longitude' => floatval($branch->longitude)
            );
        }

        wp_send_json_success(array(
            'branches' => $formatted_branches,
            'user_location' => array(
                'latitude' => $latitude,
                'longitude' => $longitude
            )
        ));
    }

    /**
     * Get available timeslots for a branch
     */
    public function get_available_timeslots() {
        // Check if Click & Collect is enabled
        if (!ClickAndCollect_Settings::is_enabled()) {
            wp_send_json_error(__('Click & Collect is disabled', 'click-and-collect'));
        }

        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'click_collect_nonce')) {
            wp_send_json_error(__('Security check failed', 'click-and-collect'));
        }

        $branch_id = intval($_POST['branch_id'] ?? 0);
        $date = sanitize_text_field($_POST['date'] ?? '');

        if (!$branch_id) {
            wp_send_json_error(__('Branch ID is required', 'click-and-collect'));
        }

        if (empty($date)) {
            $date = date('Y-m-d');
        }

        // Validate date format
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            wp_send_json_error(__('Invalid date format', 'click-and-collect'));
        }

        $timeslot_manager = new ClickAndCollect_Timeslot_Manager();
        $timeslots = $timeslot_manager->get_available_timeslots($branch_id, $date);

        if (empty($timeslots)) {
            wp_send_json_error(__('No available timeslots for the selected date', 'click-and-collect'));
        }

        wp_send_json_success(array(
            'timeslots' => $timeslots,
            'date' => $date,
            'branch_id' => $branch_id
        ));
    }

    /**
     * Get user location via geolocation
     */
    public function get_user_location() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'click_collect_nonce')) {
            wp_send_json_error(__('Security check failed', 'click-and-collect'));
        }

        $latitude = floatval($_POST['latitude'] ?? 0);
        $longitude = floatval($_POST['longitude'] ?? 0);

        if ($latitude == 0 || $longitude == 0) {
            wp_send_json_error(__('Invalid coordinates', 'click-and-collect'));
        }

        // Validate coordinates are within reasonable bounds
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            wp_send_json_error(__('Invalid coordinate values', 'click-and-collect'));
        }

        // Get address from coordinates
        $google_maps = new ClickAndCollect_Google_Maps();
        $address = $google_maps->reverse_geocode($latitude, $longitude);

        wp_send_json_success(array(
            'latitude' => $latitude,
            'longitude' => $longitude,
            'address' => $address
        ));
    }

    /**
     * Validate pickup selection
     */
    public function validate_pickup_selection() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'click_collect_nonce')) {
            wp_send_json_error(__('Security check failed', 'click-and-collect'));
        }

        $branch_id = intval($_POST['branch_id'] ?? 0);
        $timeslot_start = sanitize_text_field($_POST['timeslot_start'] ?? '');
        $timeslot_end = sanitize_text_field($_POST['timeslot_end'] ?? '');

        // Validate inputs
        if (!$branch_id) {
            wp_send_json_error(__('Branch ID is required', 'click-and-collect'));
        }

        if (empty($timeslot_start) || empty($timeslot_end)) {
            wp_send_json_error(__('Timeslot is required', 'click-and-collect'));
        }

        // Validate timeslot format
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $timeslot_start) ||
            !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $timeslot_end)) {
            wp_send_json_error(__('Invalid timeslot format', 'click-and-collect'));
        }

        // Check if branch exists and is active
        $branch = get_post($branch_id);
        if (!$branch || $branch->post_type !== 'click_collect_branch' || $branch->post_status !== 'publish') {
            wp_send_json_error(__('Invalid branch', 'click-and-collect'));
        }

        $branch_status = get_post_meta($branch_id, '_branch_status', true);
        if ($branch_status !== 'active') {
            wp_send_json_error(__('Selected branch is not available', 'click-and-collect'));
        }

        // Check if timeslot is still available
        $timeslot_manager = new ClickAndCollect_Timeslot_Manager();
        $is_available = $timeslot_manager->is_timeslot_available($branch_id, $timeslot_start, $timeslot_end);

        if (!$is_available) {
            wp_send_json_error(__('Selected timeslot is no longer available', 'click-and-collect'));
        }

        // Get branch details for response
        $branch_name = $branch->post_title;
        $branch_address = get_post_meta($branch_id, '_branch_address', true);
        $branch_phone = get_post_meta($branch_id, '_branch_phone', true);

        wp_send_json_success(array(
            'branch_id' => $branch_id,
            'branch_name' => $branch_name,
            'branch_address' => $branch_address,
            'branch_phone' => $branch_phone,
            'timeslot_start' => $timeslot_start,
            'timeslot_end' => $timeslot_end,
            'valid' => true
        ));
    }

    /**
     * Get branch details for display
     */
    public function get_branch_details() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'click_collect_nonce')) {
            wp_send_json_error(__('Security check failed', 'click-and-collect'));
        }

        $branch_id = intval($_POST['branch_id'] ?? 0);

        if (!$branch_id) {
            wp_send_json_error(__('Branch ID is required', 'click-and-collect'));
        }

        $branch = get_post($branch_id);
        if (!$branch || $branch->post_type !== 'click_collect_branch') {
            wp_send_json_error(__('Branch not found', 'click-and-collect'));
        }

        $branch_data = array(
            'id' => $branch->ID,
            'name' => $branch->post_title,
            'description' => $branch->post_content,
            'address' => get_post_meta($branch_id, '_branch_address', true),
            'phone' => get_post_meta($branch_id, '_branch_phone', true),
            'email' => get_post_meta($branch_id, '_branch_email', true),
            'latitude' => get_post_meta($branch_id, '_branch_latitude', true),
            'longitude' => get_post_meta($branch_id, '_branch_longitude', true),
            'working_hours' => get_post_meta($branch_id, '_branch_working_hours', true),
            'capacity' => get_post_meta($branch_id, '_branch_capacity', true),
            'slot_duration' => get_post_meta($branch_id, '_branch_slot_duration', true)
        );

        wp_send_json_success($branch_data);
    }

    /**
     * Get nearby branches for a given location
     */
    public function get_nearby_branches() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'click_collect_nonce')) {
            wp_send_json_error(__('Security check failed', 'click-and-collect'));
        }

        $latitude = floatval($_POST['latitude'] ?? 0);
        $longitude = floatval($_POST['longitude'] ?? 0);
        $radius = intval($_POST['radius'] ?? 25); // Default 25km radius
        $limit = intval($_POST['limit'] ?? 10); // Default limit of 10 branches

        if ($latitude == 0 || $longitude == 0) {
            wp_send_json_error(__('Invalid coordinates', 'click-and-collect'));
        }

        $google_maps = new ClickAndCollect_Google_Maps();
        $branches = $google_maps->get_branches_within_radius($latitude, $longitude, $radius);

        // Limit results
        $branches = array_slice($branches, 0, $limit);

        wp_send_json_success(array(
            'branches' => $branches,
            'count' => count($branches),
            'radius' => $radius
        ));
    }
}
