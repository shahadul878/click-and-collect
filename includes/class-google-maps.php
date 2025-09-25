<?php
/**
 * Google Maps API Integration Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Google Maps API Integration
 */
class ClickAndCollect_Google_Maps {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_ajax_click_collect_geocode', array($this, 'ajax_geocode_address'));
        add_action('wp_ajax_nopriv_click_collect_geocode', array($this, 'ajax_geocode_address'));
        add_action('click_collect_geocode_address', array($this, 'geocode_address'), 10, 2);
    }

    /**
     * Get Google Maps API key
     */
    private function get_api_key() {
        $settings = get_option('click_collect_settings', array());
        return $settings['google_maps_api_key'] ?? '';
    }

    /**
     * AJAX handler for geocoding
     */
    public function ajax_geocode_address() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'click_collect_geocode_nonce')) {
            wp_die(__('Security check failed', 'click-and-collect'));
        }

        $address = sanitize_text_field($_POST['address']);
        
        if (empty($address)) {
            wp_send_json_error(__('Address is required', 'click-and-collect'));
        }

        $coordinates = $this->geocode_address_by_string($address);
        
        if ($coordinates) {
            wp_send_json_success($coordinates);
        } else {
            wp_send_json_error(__('Unable to geocode address', 'click-and-collect'));
        }
    }

    /**
     * Geocode address for a post
     */
    public function geocode_address($post_id, $address) {
        if (empty($address)) {
            return false;
        }

        $coordinates = $this->geocode_address_by_string($address);
        
        if ($coordinates) {
            update_post_meta($post_id, '_branch_latitude', $coordinates['lat']);
            update_post_meta($post_id, '_branch_longitude', $coordinates['lng']);
            return true;
        }
        
        return false;
    }

    /**
     * Geocode address string using Google Maps API
     */
    public function geocode_address_by_string($address) {
        $api_key = $this->get_api_key();
        
        if (empty($api_key)) {
            return false;
        }

        // Build geocoding URL
        $encoded_address = urlencode($address);
        $url = "https://maps.googleapis.com/maps/api/geocode/json?address={$encoded_address}&key={$api_key}";

        // Make request
        $response = wp_remote_get($url, array(
            'timeout' => 10,
            'headers' => array(
                'User-Agent' => 'WordPress/' . get_bloginfo('version') . '; ' . home_url()
            )
        ));

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return false;
        }

        if ($data['status'] === 'OK' && !empty($data['results'])) {
            $location = $data['results'][0]['geometry']['location'];
            return array(
                'lat' => $location['lat'],
                'lng' => $location['lng']
            );
        }

        return false;
    }

    /**
     * Reverse geocode coordinates to get address
     */
    public function reverse_geocode($latitude, $longitude) {
        $api_key = $this->get_api_key();
        
        if (empty($api_key)) {
            return false;
        }

        $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$latitude},{$longitude}&key={$api_key}";

        $response = wp_remote_get($url, array(
            'timeout' => 10,
            'headers' => array(
                'User-Agent' => 'WordPress/' . get_bloginfo('version') . '; ' . home_url()
            )
        ));

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($data['status'] === 'OK' && !empty($data['results'])) {
            return $data['results'][0]['formatted_address'];
        }

        return false;
    }

    /**
     * Calculate distance between two coordinates using Haversine formula
     */
    public function calculate_distance($lat1, $lng1, $lat2, $lng2, $unit = 'km') {
        if (($lat1 == $lat2) && ($lng1 == $lng2)) {
            return 0;
        }

        $theta = $lng1 - $lng2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $dist = $dist * 60 * 1.1515;

        if ($unit === 'km') {
            $dist = $dist * 1.609344;
        } elseif ($unit === 'm') {
            $dist = $dist * 1609.344;
        }

        return $dist;
    }

    /**
     * Get branches within radius
     */
    public function get_branches_within_radius($latitude, $longitude, $radius_km = 50) {
        global $wpdb;

        $branches = $wpdb->get_results($wpdb->prepare(
            "SELECT p.ID, p.post_title, 
                    latitude.meta_value as latitude, 
                    longitude.meta_value as longitude,
                    address.meta_value as address,
                    phone.meta_value as phone,
                    status.meta_value as status
             FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} latitude ON p.ID = latitude.post_id AND latitude.meta_key = '_branch_latitude'
             LEFT JOIN {$wpdb->postmeta} longitude ON p.ID = longitude.post_id AND longitude.meta_key = '_branch_longitude'
             LEFT JOIN {$wpdb->postmeta} address ON p.ID = address.post_id AND address.meta_key = '_branch_address'
             LEFT JOIN {$wpdb->postmeta} phone ON p.ID = phone.post_id AND phone.meta_key = '_branch_phone'
             LEFT JOIN {$wpdb->postmeta} status ON p.ID = status.post_id AND status.meta_key = '_branch_status'
             WHERE p.post_type = 'click_collect_branch'
             AND p.post_status = 'publish'
             AND latitude.meta_value IS NOT NULL
             AND longitude.meta_value IS NOT NULL
             AND status.meta_value = 'active'"
        ));

        $nearby_branches = array();

        foreach ($branches as $branch) {
            $distance = $this->calculate_distance(
                $latitude,
                $longitude,
                floatval($branch->latitude),
                floatval($branch->longitude)
            );

            if ($distance <= $radius_km) {
                $branch->distance = round($distance, 2);
                $nearby_branches[] = $branch;
            }
        }

        // Sort by distance
        usort($nearby_branches, function($a, $b) {
            return $a->distance <=> $b->distance;
        });

        return $nearby_branches;
    }

    /**
     * Get user's current location via browser geolocation
     */
    public function get_user_location_via_geolocation() {
        // This will be handled by JavaScript on the frontend
        // The JavaScript will call an AJAX endpoint to save the coordinates
        return array();
    }

    /**
     * Generate Google Maps embed URL
     */
    public function get_maps_embed_url($latitude, $longitude, $address = '') {
        $api_key = $this->get_api_key();
        
        if (empty($api_key)) {
            return '';
        }

        $params = array(
            'key' => $api_key,
            'q' => $address ?: "{$latitude},{$longitude}",
            'center' => "{$latitude},{$longitude}",
            'zoom' => 15
        );

        return 'https://www.google.com/maps/embed/v1/place?' . http_build_query($params);
    }

    /**
     * Generate Google Maps directions URL
     */
    public function get_directions_url($destination_lat, $destination_lng, $destination_name = '') {
        $params = array(
            'api' => 1,
            'destination' => $destination_lat . ',' . $destination_lng
        );

        if ($destination_name) {
            $params['destination'] = urlencode($destination_name);
        }

        return 'https://www.google.com/maps/dir/?' . http_build_query($params);
    }
}
