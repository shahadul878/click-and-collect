<?php
/**
 * Timeslot Manager Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Timeslot Manager for Click & Collect
 */
class ClickAndCollect_Timeslot_Manager {

    /**
     * Constructor
     */
    public function __construct() {
        // Timeslot management hooks will be added here if needed
    }

    /**
     * Get available timeslots for a branch on a specific date
     */
    public function get_available_timeslots($branch_id, $date) {
        // Validate inputs
        if (!$branch_id || !$date) {
            return array();
        }

        // Check if branch exists and is active
        $branch_status = get_post_meta($branch_id, '_branch_status', true);
        if ($branch_status !== 'active') {
            return array();
        }

        // Get branch working hours
        $working_hours = get_post_meta($branch_id, '_branch_working_hours', true);
        $default_hours = get_option('click_collect_settings')['default_working_hours'] ?? array();
        
        if (empty($working_hours)) {
            $working_hours = $default_hours;
        }

        // Get day of week
        $day_name = strtolower(date('l', strtotime($date)));
        
        // Check if branch is open on this day
        if (empty($working_hours[$day_name]) || !$working_hours[$day_name]['enabled']) {
            return array();
        }

        $day_hours = $working_hours[$day_name];
        $start_time = $day_hours['start'];
        $end_time = $day_hours['end'];

        // Get slot duration
        $slot_duration = get_post_meta($branch_id, '_branch_slot_duration', true);
        $default_duration = get_option('click_collect_settings')['default_slot_duration'] ?? 30;
        
        if (empty($slot_duration)) {
            $slot_duration = $default_duration;
        }

        // Generate timeslots
        $timeslots = $this->generate_timeslots($date, $start_time, $end_time, $slot_duration);

        // Filter out past timeslots and fully booked slots
        $available_timeslots = $this->filter_available_timeslots($branch_id, $timeslots);

        return $available_timeslots;
    }

    /**
     * Generate timeslots for a given date and time range
     */
    private function generate_timeslots($date, $start_time, $end_time, $slot_duration) {
        $timeslots = array();
        
        $start_datetime = new DateTime($date . ' ' . $start_time);
        $end_datetime = new DateTime($date . ' ' . $end_time);
        
        $current_time = clone $start_datetime;
        
        while ($current_time < $end_datetime) {
            $slot_end = clone $current_time;
            $slot_end->add(new DateInterval('PT' . $slot_duration . 'M'));
            
            // Don't create slots that would go past closing time
            if ($slot_end > $end_datetime) {
                break;
            }
            
            $timeslots[] = array(
                'start' => $current_time->format('Y-m-d H:i:s'),
                'end' => $slot_end->format('Y-m-d H:i:s'),
                'start_formatted' => $current_time->format('H:i'),
                'end_formatted' => $slot_end->format('H:i'),
                'available' => true,
                'booked_count' => 0
            );
            
            $current_time->add(new DateInterval('PT' . $slot_duration . 'M'));
        }
        
        return $timeslots;
    }

    /**
     * Filter timeslots to show only available ones
     */
    private function filter_available_timeslots($branch_id, $timeslots) {
        global $wpdb;
        
        $now = current_time('Y-m-d H:i:s');
        $available_timeslots = array();
        
        foreach ($timeslots as $timeslot) {
            // Skip past timeslots
            if ($timeslot['start'] <= $now) {
                continue;
            }
            
            // Check capacity
            $booked_count = $this->get_booked_count($branch_id, $timeslot['start'], $timeslot['end']);
            $max_capacity = get_post_meta($branch_id, '_branch_capacity', true);
            $default_capacity = get_option('click_collect_settings')['max_bookings_per_slot'] ?? 10;
            
            if (empty($max_capacity)) {
                $max_capacity = $default_capacity;
            }
            
            $timeslot['booked_count'] = $booked_count;
            $timeslot['available'] = $booked_count < $max_capacity;
            $timeslot['remaining'] = $max_capacity - $booked_count;
            
            if ($timeslot['available']) {
                $available_timeslots[] = $timeslot;
            }
        }
        
        return $available_timeslots;
    }

    /**
     * Get number of bookings for a specific timeslot
     */
    public function get_booked_count($branch_id, $start_time, $end_time) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'click_collect_bookings';
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} 
             WHERE branch_id = %d 
             AND timeslot_start = %s 
             AND timeslot_end = %s",
            $branch_id,
            $start_time,
            $end_time
        ));
        
        return intval($count);
    }

    /**
     * Check if a timeslot is available
     */
    public function is_timeslot_available($branch_id, $start_time, $end_time) {
        $booked_count = $this->get_booked_count($branch_id, $start_time, $end_time);
        $max_capacity = get_post_meta($branch_id, '_branch_capacity', true);
        $default_capacity = get_option('click_collect_settings')['max_bookings_per_slot'] ?? 10;
        
        if (empty($max_capacity)) {
            $max_capacity = $default_capacity;
        }
        
        return $booked_count < $max_capacity;
    }

    /**
     * Book a timeslot for an order
     */
    public function book_timeslot($order_id, $branch_id, $start_time, $end_time) {
        global $wpdb;
        
        // Validate inputs
        if (!$order_id || !$branch_id || !$start_time || !$end_time) {
            return false;
        }
        
        // Check if timeslot is still available
        if (!$this->is_timeslot_available($branch_id, $start_time, $end_time)) {
            return false;
        }
        
        // Check if order already has a booking
        $existing_booking = $this->get_order_booking($order_id);
        if ($existing_booking) {
            // Update existing booking
            return $this->update_booking($existing_booking->id, $branch_id, $start_time, $end_time);
        }
        
        // Create new booking
        $table_name = $wpdb->prefix . 'click_collect_bookings';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'order_id' => $order_id,
                'branch_id' => $branch_id,
                'timeslot_start' => $start_time,
                'timeslot_end' => $end_time,
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s')
        );
        
        return $result !== false;
    }

    /**
     * Get booking for an order
     */
    public function get_order_booking($order_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'click_collect_bookings';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE order_id = %d",
            $order_id
        ));
    }

    /**
     * Update existing booking
     */
    private function update_booking($booking_id, $branch_id, $start_time, $end_time) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'click_collect_bookings';
        
        $result = $wpdb->update(
            $table_name,
            array(
                'branch_id' => $branch_id,
                'timeslot_start' => $start_time,
                'timeslot_end' => $end_time
            ),
            array('id' => $booking_id),
            array('%d', '%s', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }

    /**
     * Cancel booking for an order
     */
    public function cancel_booking($order_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'click_collect_bookings';
        
        return $wpdb->delete(
            $table_name,
            array('order_id' => $order_id),
            array('%d')
        );
    }

    /**
     * Get all bookings for a branch on a specific date
     */
    public function get_branch_bookings($branch_id, $date = null) {
        global $wpdb;
        
        if (!$date) {
            $date = current_time('Y-m-d');
        }
        
        $table_name = $wpdb->prefix . 'click_collect_bookings';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table_name} 
             WHERE branch_id = %d 
             AND DATE(timeslot_start) = %s
             ORDER BY timeslot_start ASC",
            $branch_id,
            $date
        ));
    }

    /**
     * Get upcoming bookings for a branch
     */
    public function get_upcoming_bookings($branch_id, $limit = 10) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'click_collect_bookings';
        $now = current_time('Y-m-d H:i:s');
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT b.*, p.post_title as branch_name, o.ID as order_id, o.status as order_status
             FROM {$table_name} b
             LEFT JOIN {$wpdb->posts} p ON b.branch_id = p.ID
             LEFT JOIN {$wpdb->posts} o ON b.order_id = o.ID
             WHERE b.branch_id = %d 
             AND b.timeslot_start > %s
             ORDER BY b.timeslot_start ASC
             LIMIT %d",
            $branch_id,
            $now,
            $limit
        ));
    }

    /**
     * Get timeslot statistics for admin
     */
    public function get_timeslot_stats($branch_id, $date = null) {
        if (!$date) {
            $date = current_time('Y-m-d');
        }
        
        $timeslots = $this->get_available_timeslots($branch_id, $date);
        $total_slots = count($timeslots);
        $booked_slots = 0;
        $total_capacity = 0;
        $total_booked = 0;
        
        foreach ($timeslots as $timeslot) {
            $booked_count = $timeslot['booked_count'];
            $remaining = $timeslot['remaining'];
            
            if ($booked_count > 0) {
                $booked_slots++;
            }
            
            $total_capacity += ($booked_count + $remaining);
            $total_booked += $booked_count;
        }
        
        return array(
            'total_slots' => $total_slots,
            'booked_slots' => $booked_slots,
            'available_slots' => $total_slots - $booked_slots,
            'total_capacity' => $total_capacity,
            'total_booked' => $total_booked,
            'utilization_rate' => $total_capacity > 0 ? round(($total_booked / $total_capacity) * 100, 2) : 0
        );
    }

    /**
     * Clean up old bookings (for maintenance)
     */
    public function cleanup_old_bookings($days_old = 30) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'click_collect_bookings';
        $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$days_old} days"));
        
        return $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table_name} WHERE timeslot_start < %s",
            $cutoff_date
        ));
    }
}
