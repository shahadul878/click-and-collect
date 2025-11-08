<?php
/**
 * Order Handler Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Order Handler for Click & Collect
 */
class ClickAndCollect_Order_Handler {

    /**
     * Instance of this class
     */
    private static $instance = null;

    /**
     * Get instance of this class
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    public function __construct() {
        add_action('woocommerce_admin_order_data_after_shipping_address', array($this, 'display_pickup_info_in_admin'));
        add_action('woocommerce_email_after_order_table', array($this, 'display_pickup_info_in_email'), 10, 4);
        add_action('woocommerce_order_status_changed', array($this, 'handle_order_status_change'), 10, 4);
        add_filter('woocommerce_order_formatted_shipping_address', array($this, 'format_pickup_address'), 10, 2);
        add_action('woocommerce_thankyou', array($this, 'display_pickup_info_on_thankyou'));
        add_action('woocommerce_order_details_after_order_table', array($this, 'display_pickup_info_on_order_details'));
        add_filter('woocommerce_order_item_display_meta_key', array($this, 'format_order_item_meta_key'), 10, 2);
        add_filter('woocommerce_order_item_display_meta_value', array($this, 'format_order_item_meta_value'), 10, 2);
        
        // HPOS compatibility
        add_action('before_woocommerce_init', array($this, 'declare_hpos_compatibility'));
        
        // AJAX handlers for admin pickup editing
        add_action('wp_ajax_save_pickup_details', array($this, 'ajax_save_pickup_details'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Fallback enqueue for admin pages
        add_action('admin_footer', array($this, 'fallback_enqueue_admin_scripts'));
        
        // Save pickup details when order is updated in admin
        add_action('woocommerce_process_shop_order_meta', array($this, 'save_pickup_details_on_order_update'), 10, 2);
        add_action('woocommerce_update_order', array($this, 'save_pickup_details_on_order_update_hpos'), 10, 1);
    }

    /**
     * Display pickup information in admin order page
     */
    public function display_pickup_info_in_admin($order) {
        $pickup_branch_id = $order->get_meta('_pickup_branch_id');
        
        if (!$pickup_branch_id) {
            return;
        }

        $pickup_branch_name = $order->get_meta('_pickup_branch_name');
        $pickup_branch_address = $order->get_meta('_pickup_branch_address');
        $pickup_branch_phone = $order->get_meta('_pickup_branch_phone');
        $pickup_branch_latitude = $order->get_meta('_pickup_branch_latitude');
        $pickup_branch_longitude = $order->get_meta('_pickup_branch_longitude');
        $pickup_timeslot = $order->get_meta('_pickup_timeslot');
        $pickup_distance = $order->get_meta('_pickup_distance');

        // Parse timeslot - format: YYYY-MM-DD|HH:MM|HH:MM
        $timeslot_parts = explode('|', $pickup_timeslot);
        $pickup_date = '';
        $pickup_time = '';
        
        if (count($timeslot_parts) === 3) {
            // Format: date|start_time|end_time
            $pickup_date = date('l, F j, Y', strtotime($timeslot_parts[0]));
            $start_time = date('g:i A', strtotime($timeslot_parts[1]));
            $end_time = date('g:i A', strtotime($timeslot_parts[2]));
            $pickup_time = $start_time . ' - ' . $end_time;
        } elseif (count($timeslot_parts) === 2) {
            // Fallback for old format: date|time
            $pickup_date = date('l, F j, Y', strtotime($timeslot_parts[0]));
            $pickup_time = date('g:i A', strtotime($timeslot_parts[0])) . ' - ' . date('g:i A', strtotime($timeslot_parts[1]));
        }

        ?>
        <div class="pickup-info-admin">
            <h3>
                <?php esc_html_e('Click & Collect Details', 'click-and-collect'); ?>
                <span class="edit-pickup-details">
                    <a href="#" class="edit-pickup-link">
                        <span class="dashicons dashicons-edit"></span>
                        <?php esc_html_e('Edit', 'click-and-collect'); ?>
                    </a>
                </span>
            </h3>
            
            <div class="pickup-details-container">
                <!-- Display Mode -->
                <div class="pickup-details-display">
                    <div class="pickup-details-grid">
                        <div class="pickup-detail-item">
                            <strong><?php esc_html_e('Branch:', 'click-and-collect'); ?></strong><br>
                            <span class="pickup-branch-name"><?php echo esc_html($pickup_branch_name); ?></span>
                        </div>
                        
                        <div class="pickup-detail-item">
                            <strong><?php esc_html_e('Address:', 'click-and-collect'); ?></strong><br>
                            <span class="pickup-branch-address"><?php echo esc_html($pickup_branch_address); ?></span>
                        </div>
                        
                        <?php if ($pickup_branch_phone): ?>
                        <div class="pickup-detail-item">
                            <strong><?php esc_html_e('Phone:', 'click-and-collect'); ?></strong><br>
                            <span class="pickup-branch-phone">
                                <a href="tel:<?php echo esc_attr($pickup_branch_phone); ?>"><?php echo esc_html($pickup_branch_phone); ?></a>
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="pickup-detail-item">
                            <strong><?php esc_html_e('Collection Date:', 'click-and-collect'); ?></strong><br>
                            <span class="pickup-date"><?php echo esc_html($pickup_date); ?></span>
                        </div>
                        
                        <div class="pickup-detail-item">
                            <strong><?php esc_html_e('Collection Time:', 'click-and-collect'); ?></strong><br>
                            <span class="pickup-time"><?php echo esc_html($pickup_time); ?></span>
                        </div>
                        
                        <div class="pickup-detail-item">
                            <strong><?php esc_html_e('Customer Notes:', 'click-and-collect'); ?></strong><br>
                            <span class="pickup-customer-notes"><?php echo esc_html($order->get_meta('_pickup_customer_notes')); ?></span>
                        </div>
                        
                        <?php if ($pickup_distance): ?>
                        <div class="pickup-detail-item">
                            <strong><?php esc_html_e('Distance from Customer:', 'click-and-collect'); ?></strong><br>
                            <span class="pickup-distance"><?php echo esc_html($pickup_distance); ?> km</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($pickup_branch_latitude && $pickup_branch_longitude): ?>
                        <div class="pickup-detail-item">
                            <strong><?php esc_html_e('Location:', 'click-and-collect'); ?></strong><br>
                            <a href="<?php echo esc_url($this->get_google_maps_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_address)); ?>" target="_blank">
                                <?php esc_html_e('View on Google Maps', 'click-and-collect'); ?>
                            </a><br>
                            <a href="<?php echo esc_url($this->get_directions_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_name)); ?>" target="_blank">
                                <?php esc_html_e('Get Directions', 'click-and-collect'); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Edit Mode -->
                <div class="pickup-details-edit" style="display: none;">
                    <form class="pickup-edit-form" data-order-id="<?php echo esc_attr($order->get_id()); ?>">
                        <div class="pickup-edit-grid">
                            <div class="pickup-edit-item">
                                <label for="pickup_branch_name_edit">
                                    <strong><?php esc_html_e('Branch Name:', 'click-and-collect'); ?></strong>
                                </label>
                                <input type="text" id="pickup_branch_name_edit" name="pickup_branch_name" 
                                       value="<?php echo esc_attr($pickup_branch_name); ?>" class="widefat">
                            </div>
                            
                            <div class="pickup-edit-item">
                                <label for="pickup_branch_address_edit">
                                    <strong><?php esc_html_e('Branch Address:', 'click-and-collect'); ?></strong>
                                </label>
                                <textarea id="pickup_branch_address_edit" name="pickup_branch_address" 
                                          class="widefat" rows="3"><?php echo esc_textarea($pickup_branch_address); ?></textarea>
                            </div>
                            
                            <div class="pickup-edit-item">
                                <label for="pickup_branch_phone_edit">
                                    <strong><?php esc_html_e('Branch Phone:', 'click-and-collect'); ?></strong>
                                </label>
                                <input type="text" id="pickup_branch_phone_edit" name="pickup_branch_phone" 
                                       value="<?php echo esc_attr($pickup_branch_phone); ?>" class="widefat">
                            </div>
                            
                            <div class="pickup-edit-item">
                                <label for="pickup_date_edit">
                                    <strong><?php esc_html_e('Collection Date:', 'click-and-collect'); ?></strong>
                                </label>
                                <input type="date" id="pickup_date_edit" name="pickup_date" 
                                       value="<?php echo esc_attr($timeslot_parts[0] ?? ''); ?>" class="widefat">
                            </div>
                            
                            <div class="pickup-edit-item">
                                <label for="pickup_time_start_edit">
                                    <strong><?php esc_html_e('Collection Time Start:', 'click-and-collect'); ?></strong>
                                </label>
                                <input type="time" id="pickup_time_start_edit" name="pickup_time_start" 
                                       value="<?php echo esc_attr($timeslot_parts[1] ?? ''); ?>" class="widefat">
                            </div>
                            
                            <div class="pickup-edit-item">
                                <label for="pickup_time_end_edit">
                                    <strong><?php esc_html_e('Collection Time End:', 'click-and-collect'); ?></strong>
                                </label>
                                <input type="time" id="pickup_time_end_edit" name="pickup_time_end" 
                                       value="<?php echo esc_attr($timeslot_parts[2] ?? ''); ?>" class="widefat">
                            </div>
                            
                            <div class="pickup-edit-item">
                                <label for="pickup_customer_notes_edit">
                                    <strong><?php esc_html_e('Customer Notes:', 'click-and-collect'); ?></strong>
                                </label>
                                <textarea id="pickup_customer_notes_edit" name="pickup_customer_notes" 
                                          class="widefat" rows="3"><?php echo esc_textarea($order->get_meta('_pickup_customer_notes')); ?></textarea>
                            </div>
                            
                            <div class="pickup-edit-item">
                                <label for="pickup_admin_notes_edit">
                                    <strong><?php esc_html_e('Admin Notes:', 'click-and-collect'); ?></strong>
                                </label>
                                <textarea id="pickup_admin_notes_edit" name="pickup_admin_notes" 
                                          class="widefat" rows="3" placeholder="<?php esc_attr_e('Internal notes for staff...', 'click-and-collect'); ?>"><?php echo esc_textarea($order->get_meta('_pickup_admin_notes')); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="pickup-edit-actions">
                            <button type="submit" class="button button-primary">
                                <?php esc_html_e('Save Changes', 'click-and-collect'); ?>
                            </button>
                            <button type="button" class="button cancel-edit">
                                <?php esc_html_e('Cancel', 'click-and-collect'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <style>
                .pickup-info-admin {
                    background: #f8f9fa;
                    border: 1px solid #e0e0e0;
                    border-radius: 6px;
                    padding: 16px;
                    margin-top: 20px;
                }
                .pickup-info-admin h3 {
                    margin: 0 0 16px 0;
                    font-size: 16px;
                    color: #333;
                }
                .pickup-details-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 16px;
                }
                .pickup-detail-item {
                    font-size: 14px;
                    line-height: 1.4;
                }
                .pickup-detail-item strong {
                    color: #333;
                    font-weight: 600;
                }
                .pickup-detail-item a {
                    color: #0073aa;
                    text-decoration: none;
                }
                .pickup-detail-item a:hover {
                    text-decoration: underline;
                }
            </style>
        </div>
        <?php
    }

    /**
     * Display pickup information in emails
     */
    public function display_pickup_info_in_email($order, $sent_to_admin, $plain_text, $email) {
        $pickup_branch_id = $order->get_meta('_pickup_branch_id');
        
        if (!$pickup_branch_id) {
            return;
        }

        $pickup_branch_name = $order->get_meta('_pickup_branch_name');
        $pickup_branch_address = $order->get_meta('_pickup_branch_address');
        $pickup_branch_phone = $order->get_meta('_pickup_branch_phone');
        $pickup_branch_latitude = $order->get_meta('_pickup_branch_latitude');
        $pickup_branch_longitude = $order->get_meta('_pickup_branch_longitude');
        $pickup_timeslot = $order->get_meta('_pickup_timeslot');
        $pickup_distance = $order->get_meta('_pickup_distance');

        // Parse timeslot - format: YYYY-MM-DD|HH:MM|HH:MM
        $timeslot_parts = explode('|', $pickup_timeslot);
        $pickup_date = '';
        $pickup_time = '';
        
        if (count($timeslot_parts) === 3) {
            // Format: date|start_time|end_time
            $pickup_date = date('l, F j, Y', strtotime($timeslot_parts[0]));
            $start_time = date('g:i A', strtotime($timeslot_parts[1]));
            $end_time = date('g:i A', strtotime($timeslot_parts[2]));
            $pickup_time = $start_time . ' - ' . $end_time;
        } elseif (count($timeslot_parts) === 2) {
            // Fallback for old format: date|time
            $pickup_date = date('l, F j, Y', strtotime($timeslot_parts[0]));
            $pickup_time = date('g:i A', strtotime($timeslot_parts[0])) . ' - ' . date('g:i A', strtotime($timeslot_parts[1]));
        }

        if ($plain_text) {
            echo "\n" . __('CLICK & COLLECT DETAILS', 'click-and-collect') . "\n";
            echo str_repeat('=', 30) . "\n";
            echo __('Branch:', 'click-and-collect') . ' ' . $pickup_branch_name . "\n";
            echo __('Address:', 'click-and-collect') . ' ' . $pickup_branch_address . "\n";
            if ($pickup_branch_phone) {
                echo __('Phone:', 'click-and-collect') . ' ' . $pickup_branch_phone . "\n";
            }
            echo __('Collection Date:', 'click-and-collect') . ' ' . $pickup_date . "\n";
            echo __('Collection Time:', 'click-and-collect') . ' ' . $pickup_time . "\n";
            if ($pickup_distance) {
                echo __('Distance:', 'click-and-collect') . ' ' . $pickup_distance . ' km' . "\n";
            }
            if ($pickup_branch_latitude && $pickup_branch_longitude) {
                echo __('Google Maps:', 'click-and-collect') . ' ' . $this->get_google_maps_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_address) . "\n";
                echo __('Directions:', 'click-and-collect') . ' ' . $this->get_directions_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_name) . "\n";
            }
            echo "\n";
        } else {
            ?>
            <div style="margin-top: 20px; padding: 16px; background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 6px;">
                <h3 style="margin: 0 0 16px 0; font-size: 16px; color: #333;"><?php esc_html_e('Click & Collect Details', 'click-and-collect'); ?></h3>
                
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 8px 0; font-weight: 600; color: #333; width: 120px;"><?php esc_html_e('Branch:', 'click-and-collect'); ?></td>
                        <td style="padding: 8px 0; color: #666;"><?php echo esc_html($pickup_branch_name); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; font-weight: 600; color: #333;"><?php esc_html_e('Address:', 'click-and-collect'); ?></td>
                        <td style="padding: 8px 0; color: #666;"><?php echo esc_html($pickup_branch_address); ?></td>
                    </tr>
                    <?php if ($pickup_branch_phone): ?>
                    <tr>
                        <td style="padding: 8px 0; font-weight: 600; color: #333;"><?php esc_html_e('Phone:', 'click-and-collect'); ?></td>
                        <td style="padding: 8px 0; color: #666;">
                            <a href="tel:<?php echo esc_attr($pickup_branch_phone); ?>" style="color: #0073aa; text-decoration: none;"><?php echo esc_html($pickup_branch_phone); ?></a>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td style="padding: 8px 0; font-weight: 600; color: #333;"><?php esc_html_e('Collection Date:', 'click-and-collect'); ?></td>
                        <td style="padding: 8px 0; color: #666;"><?php echo esc_html($pickup_date); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; font-weight: 600; color: #333;"><?php esc_html_e('Collection Time:', 'click-and-collect'); ?></td>
                        <td style="padding: 8px 0; color: #666;"><?php echo esc_html($pickup_time); ?></td>
                    </tr>
                    <?php if ($pickup_distance): ?>
                    <tr>
                        <td style="padding: 8px 0; font-weight: 600; color: #333;"><?php esc_html_e('Distance:', 'click-and-collect'); ?></td>
                        <td style="padding: 8px 0; color: #666;"><?php echo esc_html($pickup_distance); ?> km</td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($pickup_branch_latitude && $pickup_branch_longitude): ?>
                    <tr>
                        <td style="padding: 8px 0; font-weight: 600; color: #333;"><?php esc_html_e('Location:', 'click-and-collect'); ?></td>
                        <td style="padding: 8px 0; color: #666;">
                            <a href="<?php echo esc_url($this->get_google_maps_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_address)); ?>" target="_blank" style="color: #0073aa; text-decoration: none; margin-right: 12px;"><?php esc_html_e('View on Google Maps', 'click-and-collect'); ?></a>
                            <a href="<?php echo esc_url($this->get_directions_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_name)); ?>" target="_blank" style="color: #0073aa; text-decoration: none;"><?php esc_html_e('Get Directions', 'click-and-collect'); ?></a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            <?php
        }
    }

    /**
     * Handle order status changes
     */
    public function handle_order_status_change($order_id, $old_status, $new_status, $order) {
        $pickup_branch_id = $order->get_meta('_pickup_branch_id');
        
        if (!$pickup_branch_id) {
            return;
        }

        // Send pickup reminder email when order is ready for collection
        if ($new_status === 'completed' || $new_status === 'ready-for-pickup') {
            $this->send_pickup_reminder_email($order);
        }

        // Cancel booking if order is cancelled
        if ($new_status === 'cancelled') {
            $timeslot_manager = new ClickAndCollect_Timeslot_Manager();
            $timeslot_manager->cancel_booking($order_id);
        }
    }

    /**
     * Send pickup reminder email
     */
    private function send_pickup_reminder_email($order) {
        // This would integrate with your email system
        // For now, we'll just silently handle it
    }

    /**
     * Format pickup address for display
     */
    public function format_pickup_address($address, $order) {
        $pickup_branch_id = $order->get_meta('_pickup_branch_id');
        
        if (!$pickup_branch_id) {
            return $address;
        }

        $pickup_branch_name = $order->get_meta('_pickup_branch_name');
        $pickup_branch_address = $order->get_meta('_pickup_branch_address');
        $pickup_timeslot = $order->get_meta('_pickup_timeslot');

        // Parse timeslot
        $timeslot_parts = explode('|', $pickup_timeslot);
        $pickup_date = '';
        $pickup_time = '';
        
        if (count($timeslot_parts) === 2) {
            $pickup_date = date('M j, Y', strtotime($timeslot_parts[0]));
            $pickup_time = date('g:i A', strtotime($timeslot_parts[0])) . ' - ' . date('g:i A', strtotime($timeslot_parts[1]));
        }

        return array(
            'first_name' => '',
            'last_name' => '',
            'company' => $pickup_branch_name,
            'address_1' => $pickup_branch_address,
            'address_2' => __('Collection:', 'click-and-collect') . ' ' . $pickup_date . ' ' . $pickup_time,
            'city' => '',
            'state' => '',
            'postcode' => '',
            'country' => ''
        );
    }

    /**
     * Display pickup info on thank you page
     */
    public function display_pickup_info_on_thankyou($order_id) {
        // Prevent duplicate display
        static $displayed = false;
        if ($displayed) {
            return;
        }
        $displayed = true;
        $order = wc_get_order($order_id);
        $pickup_branch_id = $order->get_meta('_pickup_branch_id');
        
        if (!$pickup_branch_id) {
            return;
        }

        $pickup_branch_name = $order->get_meta('_pickup_branch_name');
        $pickup_branch_address = $order->get_meta('_pickup_branch_address');
        $pickup_branch_phone = $order->get_meta('_pickup_branch_phone');
        $pickup_branch_latitude = $order->get_meta('_pickup_branch_latitude');
        $pickup_branch_longitude = $order->get_meta('_pickup_branch_longitude');
        $pickup_timeslot = $order->get_meta('_pickup_timeslot');

        // Parse timeslot - format: YYYY-MM-DD|HH:MM|HH:MM
        $timeslot_parts = explode('|', $pickup_timeslot);
        $pickup_date = '';
        $pickup_time = '';
        
        if (count($timeslot_parts) === 3) {
            // Format: date|start_time|end_time
            $pickup_date = date('l, F j, Y', strtotime($timeslot_parts[0]));
            $start_time = date('g:i A', strtotime($timeslot_parts[1]));
            $end_time = date('g:i A', strtotime($timeslot_parts[2]));
            $pickup_time = $start_time . ' - ' . $end_time;
        } elseif (count($timeslot_parts) === 2) {
            // Fallback for old format: date|time
            $pickup_date = date('l, F j, Y', strtotime($timeslot_parts[0]));
            $pickup_time = date('g:i A', strtotime($timeslot_parts[0])) . ' - ' . date('g:i A', strtotime($timeslot_parts[1]));
        }

        ?>
        <section class="woocommerce-order-details-section click-collect-collection-details">
            <h2 class="woocommerce-order-details__title"><?php esc_html_e('Collection Details', 'click-and-collect'); ?></h2>
            
            <table class="woocommerce-table woocommerce-table--order-details shop_table order_details">
                <thead>
                    <tr>
                        <th class="woocommerce-table__product-name product-name"><?php esc_html_e('Details', 'click-and-collect'); ?></th>
                        <th class="woocommerce-table__product-table-total product-total"><?php esc_html_e('Information', 'click-and-collect'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="woocommerce-table__line-item order_item">
                        <td class="woocommerce-table__product-name product-name">
                            <strong><?php esc_html_e('Branch:', 'click-and-collect'); ?></strong>
                        </td>
                        <td class="woocommerce-table__product-total product-total">
                            <?php echo esc_html($pickup_branch_name); ?>
                        </td>
                    </tr>
                    <tr class="woocommerce-table__line-item order_item">
                        <td class="woocommerce-table__product-name product-name">
                            <strong><?php esc_html_e('Address:', 'click-and-collect'); ?></strong>
                        </td>
                        <td class="woocommerce-table__product-total product-total">
                            <?php echo esc_html($pickup_branch_address); ?>
                        </td>
                    </tr>
                    <?php if ($pickup_branch_phone): ?>
                    <tr class="woocommerce-table__line-item order_item">
                        <td class="woocommerce-table__product-name product-name">
                            <strong><?php esc_html_e('Phone:', 'click-and-collect'); ?></strong>
                        </td>
                        <td class="woocommerce-table__product-total product-total">
                            <a href="tel:<?php echo esc_attr($pickup_branch_phone); ?>" class="phone-link"><?php echo esc_html($pickup_branch_phone); ?></a>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr class="woocommerce-table__line-item order_item">
                        <td class="woocommerce-table__product-name product-name">
                            <strong><?php esc_html_e('Collection Date:', 'click-and-collect'); ?></strong>
                        </td>
                        <td class="woocommerce-table__product-total product-total">
                            <?php echo esc_html($pickup_date); ?>
                        </td>
                    </tr>
                    <tr class="woocommerce-table__line-item order_item">
                        <td class="woocommerce-table__product-name product-name">
                            <strong><?php esc_html_e('Collection Time:', 'click-and-collect'); ?></strong>
                        </td>
                        <td class="woocommerce-table__product-total product-total">
                            <?php echo esc_html($pickup_time); ?>
                        </td>
                    </tr>
                    <?php if ($pickup_branch_latitude && $pickup_branch_longitude): ?>
                    <tr class="woocommerce-table__line-item order_item">
                        <td class="woocommerce-table__product-name product-name">
                            <strong><?php esc_html_e('Actions:', 'click-and-collect'); ?></strong>
                        </td>
                        <td class="woocommerce-table__product-total product-total">
                            <a href="<?php echo esc_url($this->get_google_maps_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_address)); ?>" target="_blank" class="click-collect-button click-collect-maps-button" style="margin-right: 10px;">
                                <span class="click-collect-icon">🗺️</span>
                                <?php esc_html_e('View on Google Maps', 'click-and-collect'); ?>
                            </a>
                            <a href="<?php echo esc_url($this->get_directions_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_name)); ?>" target="_blank" class="click-collect-button click-collect-directions-button">
                                <span class="click-collect-icon">🧭</span>
                                <?php esc_html_e('Get Directions', 'click-and-collect'); ?>
                            </a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <div class="collection-reminder" style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; padding: 15px; margin-top: 20px;">
                <h4 style="margin: 0 0 10px 0; color: #856404;"><?php esc_html_e('📋 Important Reminders', 'click-and-collect'); ?></h4>
                <ul style="margin: 0; padding-left: 20px; color: #856404;">
                    <li><?php esc_html_e('Please bring a valid ID and your order confirmation.', 'click-and-collect'); ?></li>
                    <li><?php esc_html_e('Arrive within your selected time slot for the best service.', 'click-and-collect'); ?></li>
                    <li><?php esc_html_e('Contact the branch directly if you need to reschedule.', 'click-and-collect'); ?></li>
                </ul>
            </div>
        <?php
    }

    /**
     * Display pickup info on order details page (my account)
     */
    public function display_pickup_info_on_order_details($order) {
        // Only display on order details page, not on thank you page
        if (is_wc_endpoint_url('order-received')) {
            return;
        }
        
        $pickup_branch_id = $order->get_meta('_pickup_branch_id');
        
        if (!$pickup_branch_id) {
            return;
        }

        $pickup_branch_name = $order->get_meta('_pickup_branch_name');
        $pickup_branch_address = $order->get_meta('_pickup_branch_address');
        $pickup_branch_phone = $order->get_meta('_pickup_branch_phone');
        $pickup_branch_latitude = $order->get_meta('_pickup_branch_latitude');
        $pickup_branch_longitude = $order->get_meta('_pickup_branch_longitude');
        $pickup_timeslot = $order->get_meta('_pickup_timeslot');
        $pickup_distance = $order->get_meta('_pickup_distance');

        // Parse timeslot - format: YYYY-MM-DD|HH:MM|HH:MM
        $timeslot_parts = explode('|', $pickup_timeslot);
        $pickup_date = '';
        $pickup_time = '';
        
        if (count($timeslot_parts) === 3) {
            // Format: date|start_time|end_time
            $pickup_date = date('l, F j, Y', strtotime($timeslot_parts[0]));
            $start_time = date('g:i A', strtotime($timeslot_parts[1]));
            $end_time = date('g:i A', strtotime($timeslot_parts[2]));
            $pickup_time = $start_time . ' - ' . $end_time;
        } elseif (count($timeslot_parts) === 2) {
            // Fallback for old format: date|time
            $pickup_date = date('l, F j, Y', strtotime($timeslot_parts[0]));
            $pickup_time = date('g:i A', strtotime($timeslot_parts[0])) . ' - ' . date('g:i A', strtotime($timeslot_parts[1]));
        }

        ?>
        <section class="woocommerce-order-details-section click-collect-order-details">
            <h2 class="woocommerce-order-details__title"><?php esc_html_e('Collection Details', 'click-and-collect'); ?></h2>
            <div class="pickup-details-container">
                <div class="pickup-info-grid">
                    <div class="pickup-branch-section">
                        <h3><?php esc_html_e('Pickup Location', 'click-and-collect'); ?></h3>
                        <div class="branch-details">
                            <h4><?php echo esc_html($pickup_branch_name); ?></h4>
                            <p class="branch-address"><?php echo esc_html($pickup_branch_address); ?></p>
                            <?php if ($pickup_branch_phone): ?>
                                <p class="branch-phone">
                                    <strong><?php esc_html_e('Phone:', 'click-and-collect'); ?></strong> 
                                    <a href="tel:<?php echo esc_attr($pickup_branch_phone); ?>" class="phone-link"><?php echo esc_html($pickup_branch_phone); ?></a>
                                </p>
                            <?php endif; ?>
                            <?php if ($pickup_distance): ?>
                                <p class="branch-distance">
                                    <strong><?php esc_html_e('Distance from your location:', 'click-and-collect'); ?></strong> 
                                    <?php echo esc_html($pickup_distance); ?> km
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="pickup-time-section">
                        <h3><?php esc_html_e('Collection Time', 'click-and-collect'); ?></h3>
                        <div class="time-details">
                            <p class="collection-date"><strong><?php echo esc_html($pickup_date); ?></strong></p>
                            <p class="collection-time"><?php echo esc_html($pickup_time); ?></p>
                        </div>
                    </div>
                </div>
                
                <?php if ($pickup_branch_latitude && $pickup_branch_longitude): ?>
                <div class="pickup-actions-section">
                    <h3><?php esc_html_e('Get Directions', 'click-and-collect'); ?></h3>
                    <div class="action-buttons">
                        <a href="<?php echo esc_url($this->get_google_maps_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_address)); ?>" target="_blank" class="click-collect-button click-collect-maps-button">
                            <span class="click-collect-icon">🗺️</span>
                            <?php esc_html_e('View on Google Maps', 'click-and-collect'); ?>
                        </a>
                        <a href="<?php echo esc_url($this->get_directions_url($pickup_branch_latitude, $pickup_branch_longitude, $pickup_branch_name)); ?>" target="_blank" class="click-collect-button click-collect-directions-button">
                            <span class="click-collect-icon">🧭</span>
                            <?php esc_html_e('Get Directions', 'click-and-collect'); ?>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="pickup-instructions">
                    <h3><?php esc_html_e('Collection Instructions', 'click-and-collect'); ?></h3>
                    <div class="instructions-content">
                        <ul>
                            <li><?php esc_html_e('Please bring a valid ID and your order confirmation.', 'click-and-collect'); ?></li>
                            <li><?php esc_html_e('Arrive within your selected time slot for the best service.', 'click-and-collect'); ?></li>
                            <li><?php esc_html_e('Contact the branch directly if you need to reschedule your collection.', 'click-and-collect'); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <style>
                .click-collect-order-details {
                    margin: 30px 0;
                    border: 1px solid #e0e0e0;
                    border-radius: 8px;
                    overflow: hidden;
                }
                .click-collect-order-details .woocommerce-order-details__title {
                    background: #f8f9fa;
                    margin: 0;
                    padding: 16px 20px;
                    border-bottom: 1px solid #e0e0e0;
                    font-size: 18px;
                    color: #333;
                }
                .pickup-details-container {
                    padding: 20px;
                    background: #fff;
                }
                .pickup-info-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 30px;
                    margin-bottom: 25px;
                }
                .pickup-branch-section h3,
                .pickup-time-section h3 {
                    margin: 0 0 12px 0;
                    color: #333;
                    font-size: 16px;
                    font-weight: 600;
                }
                .branch-details h4 {
                    margin: 0 0 8px 0;
                    color: #333;
                    font-size: 16px;
                    font-weight: 600;
                }
                .branch-address {
                    margin: 8px 0;
                    color: #666;
                    line-height: 1.5;
                }
                .branch-phone,
                .branch-distance {
                    margin: 6px 0;
                    color: #666;
                    font-size: 14px;
                }
                .phone-link {
                    color: #0073aa;
                    text-decoration: none;
                }
                .phone-link:hover {
                    text-decoration: underline;
                }
                .time-details .collection-date {
                    margin: 8px 0;
                    color: #333;
                    font-size: 16px;
                }
                .time-details .collection-time {
                    margin: 8px 0;
                    color: #666;
                    font-size: 14px;
                }
                .pickup-actions-section {
                    margin-bottom: 25px;
                    padding: 20px;
                    background: #f8f9fa;
                    border-radius: 6px;
                }
                .pickup-actions-section h3 {
                    margin: 0 0 16px 0;
                    color: #333;
                    font-size: 16px;
                    font-weight: 600;
                }
                .action-buttons {
                    display: flex;
                    gap: 12px;
                    flex-wrap: wrap;
                }
                .action-buttons .button {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    padding: 12px 16px;
                    background: #0073aa;
                    color: #fff;
                    text-decoration: none;
                    border-radius: 4px;
                    font-weight: 500;
                    transition: background-color 0.2s ease;
                }
                .action-buttons .button:hover {
                    background: #005a87;
                    color: #fff;
                }
                .action-buttons .icon {
                    font-size: 16px;
                }
                .pickup-instructions {
                    padding: 20px;
                    background: #fff3cd;
                    border: 1px solid #ffeaa7;
                    border-radius: 6px;
                }
                .pickup-instructions h3 {
                    margin: 0 0 12px 0;
                    color: #856404;
                    font-size: 16px;
                    font-weight: 600;
                }
                .instructions-content ul {
                    margin: 0;
                    padding-left: 20px;
                    color: #856404;
                }
                .instructions-content li {
                    margin-bottom: 6px;
                    line-height: 1.4;
                }
                @media (max-width: 768px) {
                    .pickup-info-grid {
                        grid-template-columns: 1fr;
                        gap: 20px;
                    }
                    .action-buttons {
                        flex-direction: column;
                    }
                    .action-buttons .button {
                        justify-content: center;
                    }
                }
            </style>
        </section>
        <?php
    }

    /**
     * Format order item meta key
     */
    public function format_order_item_meta_key($display_key, $meta) {
        if ($meta->key === '_pickup_branch_name') {
            return __('Pickup Branch', 'click-and-collect');
        }
        if ($meta->key === '_pickup_timeslot') {
            return __('Collection Time', 'click-and-collect');
        }
        return $display_key;
    }

    /**
     * Format order item meta value
     */
    public function format_order_item_meta_value($display_value, $meta) {
        if ($meta->key === '_pickup_timeslot') {
            $timeslot_parts = explode('|', $meta->value);
            if (count($timeslot_parts) === 2) {
                return date('M j, Y g:i A', strtotime($timeslot_parts[0])) . ' - ' . date('g:i A', strtotime($timeslot_parts[1]));
            }
        }
        return $display_value;
    }

    /**
     * Get Google Maps URL
     */
    private function get_google_maps_url($latitude, $longitude, $address = '') {
        $google_maps = new ClickAndCollect_Google_Maps();
        return $google_maps->get_maps_embed_url($latitude, $longitude, $address);
    }

    /**
     * Get directions URL
     */
    private function get_directions_url($latitude, $longitude, $name = '') {
        $google_maps = new ClickAndCollect_Google_Maps();
        return $google_maps->get_directions_url($latitude, $longitude, $name);
    }

    /**
     * Declare HPOS compatibility
     */
    public function declare_hpos_compatibility() {
        if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', CLICK_COLLECT_PLUGIN_FILE, true);
        }
    }

    /**
     * Get pickup statistics for admin dashboard
     */
    public function get_pickup_statistics($date_range = '30') {
        global $wpdb;
        
        $start_date = date('Y-m-d', strtotime("-{$date_range} days"));
        $end_date = date('Y-m-d');
        
        // Use HPOS-compatible query
        if (class_exists('\Automattic\WooCommerce\Utilities\OrderUtil') && 
            \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {
            
            $order_table = \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_orders_table_name();
            $order_meta_table = \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_meta_table_name();
            
            $stats = $wpdb->get_results($wpdb->prepare(
                "SELECT 
                    COUNT(*) as total_orders,
                    COUNT(DISTINCT branch_meta.meta_value) as unique_branches,
                    AVG(CASE WHEN distance_meta.meta_value IS NOT NULL THEN CAST(distance_meta.meta_value AS DECIMAL(10,2)) END) as avg_distance
                 FROM {$order_table} o
                 LEFT JOIN {$order_meta_table} branch_meta ON o.id = branch_meta.order_id AND branch_meta.meta_key = '_pickup_branch_id'
                 LEFT JOIN {$order_meta_table} distance_meta ON o.id = distance_meta.order_id AND distance_meta.meta_key = '_pickup_distance'
                 WHERE o.type = 'shop_order'
                 AND o.status IN ('wc-completed', 'wc-processing', 'wc-on-hold')
                 AND branch_meta.meta_value IS NOT NULL
                 AND DATE(o.date_created_gmt) >= %s
                 AND DATE(o.date_created_gmt) <= %s",
                $start_date,
                $end_date
            ));
        } else {
            // Fallback to traditional posts table
            $stats = $wpdb->get_results($wpdb->prepare(
                "SELECT 
                    COUNT(*) as total_orders,
                    COUNT(DISTINCT meta_value) as unique_branches,
                    AVG(CASE WHEN distance.meta_value IS NOT NULL THEN CAST(distance.meta_value AS DECIMAL(10,2)) END) as avg_distance
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} branch ON p.ID = branch.post_id AND branch.meta_key = '_pickup_branch_id'
                 LEFT JOIN {$wpdb->postmeta} distance ON p.ID = distance.post_id AND distance.meta_key = '_pickup_distance'
                 WHERE p.post_type = 'shop_order'
                 AND p.post_status IN ('wc-completed', 'wc-processing', 'wc-on-hold')
                 AND branch.meta_value IS NOT NULL
                 AND DATE(p.post_date) >= %s
                 AND DATE(p.post_date) <= %s",
                $start_date,
                $end_date
            ));
        }
        
        return $stats[0] ?? null;
    }
    
    /**
     * Enqueue admin scripts for pickup editing
     */
    public function enqueue_admin_scripts($hook) {
        // Check if we're on an order page (multiple possible hooks for WooCommerce orders)
        $is_order_page = (
            $hook === 'post.php' || 
            $hook === 'post-new.php' ||
            $hook === 'woocommerce_page_wc-orders' ||
            strpos($hook, 'shop_order') !== false
        );
        
        if (!$is_order_page) {
            return;
        }
        
        global $post;
        
        // For HPOS (High-Performance Order Storage), check if we're on an order page
        if (class_exists('\Automattic\WooCommerce\Utilities\OrderUtil') && 
            \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {
            // HPOS enabled - we're likely on the order page
        } else {
            // Traditional posts table - check post type
            if (!$post || $post->post_type !== 'shop_order') {
                return;
            }
        }
        
        wp_enqueue_script(
            'click-collect-admin-edit',
            CLICK_COLLECT_PLUGIN_URL . 'assets/js/admin-pickup-edit.js',
            array('jquery'),
            CLICK_COLLECT_VERSION,
            true
        );
        
        wp_localize_script('click-collect-admin-edit', 'clickCollectAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('click_collect_admin_edit'),
            'messages' => array(
                'saving' => __('Saving...', 'click-and-collect'),
                'saved' => __('Saved successfully!', 'click-and-collect'),
                'error' => __('Error saving pickup details.', 'click-and-collect'),
                'confirm' => __('Are you sure you want to discard changes?', 'click-and-collect'),
                'edit' => __('Edit', 'click-and-collect'),
                'cancel' => __('Cancel', 'click-and-collect')
            )
        ));
        
        wp_enqueue_style(
            'click-collect-admin-edit',
            CLICK_COLLECT_PLUGIN_URL . 'assets/css/admin-pickup-edit.css',
            array(),
            CLICK_COLLECT_VERSION
        );
    }
    
    /**
     * Save pickup details when order is updated (Traditional)
     */
    public function save_pickup_details_on_order_update($order_id, $post) {
        if (!isset($_POST['pickup_branch_name'])) {
            return;
        }
        
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        $this->process_pickup_details_save($order);
    }
    
    /**
     * Save pickup details when order is updated (HPOS)
     */
    public function save_pickup_details_on_order_update_hpos($order_id) {
        if (!isset($_POST['pickup_branch_name'])) {
            return;
        }
        
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        $this->process_pickup_details_save($order);
    }
    
    /**
     * Process and save pickup details
     */
    private function process_pickup_details_save($order) {
        // Sanitize and save pickup details
        $pickup_branch_name = sanitize_text_field($_POST['pickup_branch_name'] ?? '');
        $pickup_branch_address = sanitize_textarea_field($_POST['pickup_branch_address'] ?? '');
        $pickup_branch_phone = sanitize_text_field($_POST['pickup_branch_phone'] ?? '');
        $pickup_date = sanitize_text_field($_POST['pickup_date'] ?? '');
        $pickup_time_start = sanitize_text_field($_POST['pickup_time_start'] ?? '');
        $pickup_time_end = sanitize_text_field($_POST['pickup_time_end'] ?? '');
        $pickup_customer_notes = sanitize_textarea_field($_POST['pickup_customer_notes'] ?? '');
        $pickup_admin_notes = sanitize_textarea_field($_POST['pickup_admin_notes'] ?? '');
        
        // Update order meta
        if ($pickup_branch_name) {
            $order->update_meta_data('_pickup_branch_name', $pickup_branch_name);
        }
        if ($pickup_branch_address) {
            $order->update_meta_data('_pickup_branch_address', $pickup_branch_address);
        }
        if ($pickup_branch_phone) {
            $order->update_meta_data('_pickup_branch_phone', $pickup_branch_phone);
        }
        if ($pickup_customer_notes !== '') {
            $order->update_meta_data('_pickup_customer_notes', $pickup_customer_notes);
        }
        if ($pickup_admin_notes !== '') {
            $order->update_meta_data('_pickup_admin_notes', $pickup_admin_notes);
        }
        
        // Update timeslot
        if ($pickup_date && $pickup_time_start && $pickup_time_end) {
            $timeslot = $pickup_date . '|' . $pickup_time_start . '|' . $pickup_time_end;
            $order->update_meta_data('_pickup_timeslot', $timeslot);
        }
        
        $order->save();
    }
    
    /**
     * AJAX handler for saving pickup details
     */
    public function ajax_save_pickup_details() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'click_collect_admin_edit')) {
            wp_send_json_error(__('Security check failed.', 'click-and-collect'));
        }
        
        // Check permissions
        if (!current_user_can('edit_shop_orders')) {
            wp_send_json_error(__('Insufficient permissions.', 'click-and-collect'));
        }
        
        $order_id = intval($_POST['order_id']);
        if (!$order_id) {
            wp_send_json_error(__('Invalid order ID.', 'click-and-collect'));
        }
        
        $order = wc_get_order($order_id);
        if (!$order) {
            wp_send_json_error(__('Order not found.', 'click-and-collect'));
        }
        
        // Sanitize and save pickup details
        $pickup_branch_name = sanitize_text_field($_POST['pickup_branch_name']);
        $pickup_branch_address = sanitize_textarea_field($_POST['pickup_branch_address']);
        $pickup_branch_phone = sanitize_text_field($_POST['pickup_branch_phone']);
        $pickup_date = sanitize_text_field($_POST['pickup_date']);
        $pickup_time_start = sanitize_text_field($_POST['pickup_time_start']);
        $pickup_time_end = sanitize_text_field($_POST['pickup_time_end']);
        $pickup_customer_notes = sanitize_textarea_field($_POST['pickup_customer_notes']);
        $pickup_admin_notes = sanitize_textarea_field($_POST['pickup_admin_notes']);
        
        // Update order meta
        $order->update_meta_data('_pickup_branch_name', $pickup_branch_name);
        $order->update_meta_data('_pickup_branch_address', $pickup_branch_address);
        $order->update_meta_data('_pickup_branch_phone', $pickup_branch_phone);
        $order->update_meta_data('_pickup_customer_notes', $pickup_customer_notes);
        $order->update_meta_data('_pickup_admin_notes', $pickup_admin_notes);
        
        // Update timeslot
        if ($pickup_date && $pickup_time_start && $pickup_time_end) {
            $timeslot = $pickup_date . '|' . $pickup_time_start . '|' . $pickup_time_end;
            $order->update_meta_data('_pickup_timeslot', $timeslot);
        }
        
        $order->save();
        
        // Add order note
        $order->add_order_note(
            sprintf(
                __('Pickup details updated by %s', 'click-and-collect'),
                wp_get_current_user()->display_name
            )
        );
        
        wp_send_json_success(__('Pickup details saved successfully.', 'click-and-collect'));
    }
    
    /**
     * Fallback method to enqueue admin scripts if not already enqueued
     */
    public function fallback_enqueue_admin_scripts() {
        // Check if we're on an order page and scripts aren't already enqueued
        global $pagenow, $post;
        
        $is_order_page = false;
        
        // Check for traditional order page
        if ($pagenow === 'post.php' && $post && $post->post_type === 'shop_order') {
            $is_order_page = true;
        }
        
        // Check for HPOS order page
        if (isset($_GET['page']) && $_GET['page'] === 'wc-orders') {
            $is_order_page = true;
        }
        
        if ($is_order_page && !wp_script_is('click-collect-admin-edit', 'enqueued')) {
            wp_enqueue_script(
                'click-collect-admin-edit',
                CLICK_COLLECT_PLUGIN_URL . 'assets/js/admin-pickup-edit.js',
                array('jquery'),
                '1.0.0',
                true
            );
            
            wp_localize_script('click-collect-admin-edit', 'clickCollectAdmin', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('click_collect_admin_edit'),
                'messages' => array(
                    'saving' => __('Saving...', 'click-and-collect'),
                    'saved' => __('Saved successfully!', 'click-and-collect'),
                    'error' => __('Error saving pickup details.', 'click-and-collect'),
                    'confirm' => __('Are you sure you want to discard changes?', 'click-and-collect'),
                    'edit' => __('Edit', 'click-and-collect'),
                    'cancel' => __('Cancel', 'click-and-collect')
                )
            ));
            
            wp_enqueue_style(
                'click-collect-admin-edit',
                CLICK_COLLECT_PLUGIN_URL . 'assets/css/admin-pickup-edit.css',
                array(),
                '1.0.0'
            );
        }
    }
}
