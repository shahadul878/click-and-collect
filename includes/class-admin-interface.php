<?php
/**
 * Admin Interface Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin Interface for Click & Collect
 */
class ClickAndCollect_Admin_Interface {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_dashboard_setup', array($this, 'add_dashboard_widget'));
        add_filter('manage_shop_order_posts_columns', array($this, 'add_order_columns'));
        add_action('manage_shop_order_posts_custom_column', array($this, 'display_order_columns'), 10, 2);
        add_filter('manage_edit-shop_order_sortable_columns', array($this, 'make_order_columns_sortable'));
        add_action('restrict_manage_posts', array($this, 'add_order_filters'));
        add_action('pre_get_posts', array($this, 'filter_orders_by_pickup'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Click & Collect', 'click-and-collect'),
            __('Click & Collect', 'click-and-collect'),
            'manage_woocommerce',
            'click-collect',
            array($this, 'admin_page'),
            'dashicons-store',
            56
        );

        add_submenu_page(
            'click-collect',
            __('Settings', 'click-and-collect'),
            __('Settings', 'click-and-collect'),
            'manage_woocommerce',
            'click-collect-settings',
            array($this, 'settings_page')
        );

        add_submenu_page(
            'click-collect',
            __('Reports', 'click-and-collect'),
            __('Reports', 'click-and-collect'),
            'manage_woocommerce',
            'click-collect-reports',
            array($this, 'reports_page')
        );
    }

    /**
     * Admin init
     */
    public function admin_init() {
        register_setting('click_collect_settings', 'click_collect_settings', array($this, 'validate_settings'));
    }

    /**
     * Enqueue admin scripts
     */
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'click-collect') !== false || $hook === 'post.php' || $hook === 'post-new.php') {
            wp_enqueue_style(
                'click-collect-admin',
                CLICK_COLLECT_PLUGIN_URL . 'assets/css/admin.css',
                array(),
                CLICK_COLLECT_VERSION
            );

            wp_enqueue_script(
                'click-collect-admin',
                CLICK_COLLECT_PLUGIN_URL . 'assets/js/admin.js',
                array('jquery'),
                CLICK_COLLECT_VERSION,
                true
            );

            wp_localize_script('click-collect-admin', 'clickCollectAdmin', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('click_collect_admin_nonce'),
                'strings' => array(
                    'confirmDelete' => __('Are you sure you want to delete this branch?', 'click-and-collect'),
                    'confirmCancelBooking' => __('Are you sure you want to cancel this booking?', 'click-and-collect'),
                    'loading' => __('Loading...', 'click-and-collect'),
                    'error' => __('An error occurred. Please try again.', 'click-and-collect'),
                    'success' => __('Operation completed successfully.', 'click-and-collect')
                )
            ));
        }
    }

    /**
     * Main admin page
     */
    public function admin_page() {
        $stats = $this->get_dashboard_stats();
        $recent_orders = $this->get_recent_pickup_orders();
        $branch_stats = $this->get_branch_statistics();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Click & Collect Dashboard', 'click-and-collect'); ?></h1>
            
            <div class="click-collect-dashboard">
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <span class="dashicons dashicons-cart"></span>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo esc_html($stats['total_orders']); ?></div>
                            <div class="stat-label"><?php esc_html_e('Total Pickup Orders', 'click-and-collect'); ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <span class="dashicons dashicons-store"></span>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo esc_html($stats['active_branches']); ?></div>
                            <div class="stat-label"><?php esc_html_e('Active Branches', 'click-and-collect'); ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <span class="dashicons dashicons-clock"></span>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo esc_html($stats['pending_pickups']); ?></div>
                            <div class="stat-label"><?php esc_html_e('Pending Pickups', 'click-and-collect'); ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <span class="dashicons dashicons-chart-line"></span>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo esc_html($stats['avg_distance']); ?> km</div>
                            <div class="stat-label"><?php esc_html_e('Avg Distance', 'click-and-collect'); ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Orders -->
                <div class="dashboard-section">
                    <h2><?php esc_html_e('Recent Pickup Orders', 'click-and-collect'); ?></h2>
                    <div class="recent-orders-table">
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Order', 'click-and-collect'); ?></th>
                                    <th><?php esc_html_e('Customer', 'click-and-collect'); ?></th>
                                    <th><?php esc_html_e('Branch', 'click-and-collect'); ?></th>
                                    <th><?php esc_html_e('Collection Time', 'click-and-collect'); ?></th>
                                    <th><?php esc_html_e('Status', 'click-and-collect'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recent_orders)): ?>
                                    <?php foreach ($recent_orders as $order): ?>
                                        <tr>
                                            <td>
                                                <a href="<?php echo esc_url(get_edit_post_link($order->ID)); ?>">
                                                    #<?php echo esc_html($order->ID); ?>
                                                </a>
                                            </td>
                                            <td><?php echo esc_html($order->customer_name); ?></td>
                                            <td><?php echo esc_html($order->branch_name); ?></td>
                                            <td><?php echo esc_html($order->pickup_timeslot); ?></td>
                                            <td>
                                                <span class="order-status status-<?php echo esc_attr($order->status); ?>">
                                                    <?php echo esc_html(ucfirst($order->status)); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5"><?php esc_html_e('No recent pickup orders found.', 'click-and-collect'); ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Branch Statistics -->
                <div class="dashboard-section">
                    <h2><?php esc_html_e('Branch Performance', 'click-and-collect'); ?></h2>
                    <div class="branch-stats-grid">
                        <?php foreach ($branch_stats as $branch): ?>
                            <div class="branch-stat-card">
                                <h3><?php echo esc_html($branch->branch_name); ?></h3>
                                <div class="branch-metrics">
                                    <div class="metric">
                                        <span class="metric-value"><?php echo esc_html($branch->total_orders); ?></span>
                                        <span class="metric-label"><?php esc_html_e('Orders', 'click-and-collect'); ?></span>
                                    </div>
                                    <div class="metric">
                                        <span class="metric-value"><?php echo esc_html($branch->utilization_rate); ?>%</span>
                                        <span class="metric-label"><?php esc_html_e('Utilization', 'click-and-collect'); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="dashboard-section">
                    <h2><?php esc_html_e('Quick Actions', 'click-and-collect'); ?></h2>
                    <div class="quick-actions">
                        <a href="<?php echo esc_url(admin_url('post-new.php?post_type=click_collect_branch')); ?>" class="button button-primary">
                            <?php esc_html_e('Add New Branch', 'click-and-collect'); ?>
                        </a>
                        <a href="<?php echo esc_url(admin_url('edit.php?post_type=click_collect_branch')); ?>" class="button">
                            <?php esc_html_e('Manage Branches', 'click-and-collect'); ?>
                        </a>
                        <a href="<?php echo esc_url(admin_url('edit.php?post_type=shop_order&pickup_orders=1')); ?>" class="button">
                            <?php esc_html_e('View Pickup Orders', 'click-and-collect'); ?>
                        </a>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=click-collect-settings')); ?>" class="button">
                            <?php esc_html_e('Settings', 'click-and-collect'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
            .click-collect-dashboard {
                margin-top: 20px;
            }
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }
            .stat-card {
                background: #fff;
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                padding: 20px;
                display: flex;
                align-items: center;
                gap: 15px;
            }
            .stat-icon {
                font-size: 32px;
                color: #0073aa;
            }
            .stat-number {
                font-size: 24px;
                font-weight: 600;
                color: #333;
            }
            .stat-label {
                font-size: 14px;
                color: #666;
            }
            .dashboard-section {
                background: #fff;
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                padding: 20px;
                margin-bottom: 20px;
            }
            .dashboard-section h2 {
                margin-top: 0;
                color: #333;
            }
            .recent-orders-table {
                overflow-x: auto;
            }
            .branch-stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 15px;
            }
            .branch-stat-card {
                background: #f8f9fa;
                border: 1px solid #e0e0e0;
                border-radius: 6px;
                padding: 15px;
            }
            .branch-stat-card h3 {
                margin: 0 0 10px 0;
                font-size: 14px;
                color: #333;
            }
            .branch-metrics {
                display: flex;
                gap: 20px;
            }
            .metric {
                text-align: center;
            }
            .metric-value {
                display: block;
                font-size: 18px;
                font-weight: 600;
                color: #0073aa;
            }
            .metric-label {
                font-size: 12px;
                color: #666;
            }
            .quick-actions {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
            }
            .order-status {
                padding: 4px 8px;
                border-radius: 4px;
                font-size: 12px;
                font-weight: 500;
            }
            .status-completed { background: #d4edda; color: #155724; }
            .status-processing { background: #d1ecf1; color: #0c5460; }
            .status-on-hold { background: #fff3cd; color: #856404; }
            .status-pending { background: #f8d7da; color: #721c24; }
        </style>
        <?php
    }

    /**
     * Settings page
     */
    public function settings_page() {
        $settings = get_option('click_collect_settings', array());
        
        if (isset($_POST['submit'])) {
            $settings = $this->validate_settings($_POST['click_collect_settings']);
            update_option('click_collect_settings', $settings);
            echo '<div class="notice notice-success"><p>' . esc_html__('Settings saved successfully.', 'click-and-collect') . '</p></div>';
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Click & Collect Settings', 'click-and-collect'); ?></h1>
            
            <form method="post" action="">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="google_maps_api_key"><?php esc_html_e('Google Maps API Key', 'click-and-collect'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="google_maps_api_key" name="click_collect_settings[google_maps_api_key]" 
                                   value="<?php echo esc_attr($settings['google_maps_api_key'] ?? ''); ?>" class="regular-text" />
                            <p class="description">
                                <?php esc_html_e('Required for geocoding addresses and distance calculations.', 'click-and-collect'); ?>
                                <a href="https://developers.google.com/maps/documentation/javascript/get-api-key" target="_blank">
                                    <?php esc_html_e('Get API Key', 'click-and-collect'); ?>
                                </a>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="search_radius"><?php esc_html_e('Default Search Radius (km)', 'click-and-collect'); ?></label>
                        </th>
                        <td>
                            <input type="number" id="search_radius" name="click_collect_settings[search_radius]" 
                                   value="<?php echo esc_attr($settings['search_radius'] ?? 50); ?>" min="1" max="200" class="small-text" />
                            <p class="description"><?php esc_html_e('Maximum distance to search for branches.', 'click-and-collect'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="default_slot_duration"><?php esc_html_e('Default Slot Duration (minutes)', 'click-and-collect'); ?></label>
                        </th>
                        <td>
                            <input type="number" id="default_slot_duration" name="click_collect_settings[default_slot_duration]" 
                                   value="<?php echo esc_attr($settings['default_slot_duration'] ?? 30); ?>" min="15" max="120" step="15" class="small-text" />
                            <p class="description"><?php esc_html_e('Default duration for each time slot.', 'click-and-collect'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="max_bookings_per_slot"><?php esc_html_e('Max Bookings per Slot', 'click-and-collect'); ?></label>
                        </th>
                        <td>
                            <input type="number" id="max_bookings_per_slot" name="click_collect_settings[max_bookings_per_slot]" 
                                   value="<?php echo esc_attr($settings['max_bookings_per_slot'] ?? 10); ?>" min="1" max="50" class="small-text" />
                            <p class="description"><?php esc_html_e('Maximum number of orders per time slot.', 'click-and-collect'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="enable_geolocation"><?php esc_html_e('Enable Geolocation', 'click-and-collect'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" id="enable_geolocation" name="click_collect_settings[enable_geolocation]" 
                                       value="1" <?php checked($settings['enable_geolocation'] ?? true); ?> />
                                <?php esc_html_e('Allow customers to use their current location', 'click-and-collect'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <h2><?php esc_html_e('Default Working Hours', 'click-and-collect'); ?></h2>
                <table class="form-table">
                    <?php
                    $days = array(
                        'monday' => __('Monday', 'click-and-collect'),
                        'tuesday' => __('Tuesday', 'click-and-collect'),
                        'wednesday' => __('Wednesday', 'click-and-collect'),
                        'thursday' => __('Thursday', 'click-and-collect'),
                        'friday' => __('Friday', 'click-and-collect'),
                        'saturday' => __('Saturday', 'click-and-collect'),
                        'sunday' => __('Sunday', 'click-and-collect'),
                    );
                    
                    $default_hours = $settings['default_working_hours'] ?? array();
                    
                    foreach ($days as $day => $day_label):
                        $day_hours = $default_hours[$day] ?? array('start' => '09:00', 'end' => '18:00', 'enabled' => true);
                    ?>
                        <tr>
                            <th scope="row"><?php echo esc_html($day_label); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="click_collect_settings[default_working_hours][<?php echo esc_attr($day); ?>][enabled]" 
                                           value="1" <?php checked($day_hours['enabled']); ?> />
                                    <?php esc_html_e('Open', 'click-and-collect'); ?>
                                </label>
                                <br>
                                <input type="time" name="click_collect_settings[default_working_hours][<?php echo esc_attr($day); ?>][start]" 
                                       value="<?php echo esc_attr($day_hours['start']); ?>" />
                                <span><?php esc_html_e('to', 'click-and-collect'); ?></span>
                                <input type="time" name="click_collect_settings[default_working_hours][<?php echo esc_attr($day); ?>][end]" 
                                       value="<?php echo esc_attr($day_hours['end']); ?>" />
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Reports page
     */
    public function reports_page() {
        // Implementation for reports page
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Click & Collect Reports', 'click-and-collect'); ?></h1>
            <p><?php esc_html_e('Reports functionality coming soon...', 'click-and-collect'); ?></p>
        </div>
        <?php
    }

    /**
     * Add dashboard widget
     */
    public function add_dashboard_widget() {
        wp_add_dashboard_widget(
            'click_collect_dashboard_widget',
            __('Click & Collect Overview', 'click-and-collect'),
            array($this, 'dashboard_widget_content')
        );
    }

    /**
     * Dashboard widget content
     */
    public function dashboard_widget_content() {
        $stats = $this->get_dashboard_stats();
        ?>
        <div class="click-collect-widget">
            <div class="widget-stats">
                <div class="stat-item">
                    <span class="stat-number"><?php echo esc_html($stats['total_orders']); ?></span>
                    <span class="stat-label"><?php esc_html_e('Total Orders', 'click-and-collect'); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo esc_html($stats['active_branches']); ?></span>
                    <span class="stat-label"><?php esc_html_e('Active Branches', 'click-and-collect'); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo esc_html($stats['pending_pickups']); ?></span>
                    <span class="stat-label"><?php esc_html_e('Pending Pickups', 'click-and-collect'); ?></span>
                </div>
            </div>
            <p>
                <a href="<?php echo esc_url(admin_url('admin.php?page=click-collect')); ?>" class="button button-primary">
                    <?php esc_html_e('View Dashboard', 'click-and-collect'); ?>
                </a>
            </p>
        </div>
        
        <style>
            .click-collect-widget .widget-stats {
                display: flex;
                justify-content: space-around;
                margin-bottom: 15px;
            }
            .click-collect-widget .stat-item {
                text-align: center;
            }
            .click-collect-widget .stat-number {
                display: block;
                font-size: 20px;
                font-weight: 600;
                color: #0073aa;
            }
            .click-collect-widget .stat-label {
                font-size: 12px;
                color: #666;
            }
        </style>
        <?php
    }

    /**
     * Add order columns
     */
    public function add_order_columns($columns) {
        $new_columns = array();
        foreach ($columns as $key => $column) {
            $new_columns[$key] = $column;
            if ($key === 'order_total') {
                $new_columns['pickup_info'] = __('Pickup Info', 'click-and-collect');
            }
        }
        return $new_columns;
    }

    /**
     * Display order columns
     */
    public function display_order_columns($column, $post_id) {
        if ($column === 'pickup_info') {
            $pickup_branch_id = get_post_meta($post_id, '_pickup_branch_id', true);
            
            if ($pickup_branch_id) {
                $branch_name = get_post_meta($post_id, '_pickup_branch_name', true);
                $pickup_timeslot = get_post_meta($post_id, '_pickup_timeslot', true);
                
                if ($branch_name) {
                    echo '<strong>' . esc_html($branch_name) . '</strong><br>';
                }
                
                if ($pickup_timeslot) {
                    $timeslot_parts = explode('|', $pickup_timeslot);
                    if (count($timeslot_parts) === 2) {
                        echo esc_html(date('M j, g:i A', strtotime($timeslot_parts[0])));
                    }
                }
            } else {
                echo '<span style="color: #999;">—</span>';
            }
        }
    }

    /**
     * Make order columns sortable
     */
    public function make_order_columns_sortable($columns) {
        $columns['pickup_info'] = 'pickup_info';
        return $columns;
    }

    /**
     * Add order filters
     */
    public function add_order_filters() {
        global $typenow;
        
        if ($typenow === 'shop_order') {
            $selected = isset($_GET['pickup_orders']) ? $_GET['pickup_orders'] : '';
            ?>
            <select name="pickup_orders">
                <option value=""><?php esc_html_e('All Orders', 'click-and-collect'); ?></option>
                <option value="1" <?php selected($selected, '1'); ?>><?php esc_html_e('Pickup Orders Only', 'click-and-collect'); ?></option>
            </select>
            <?php
        }
    }

    /**
     * Filter orders by pickup
     */
    public function filter_orders_by_pickup($query) {
        global $pagenow;
        
        if ($pagenow === 'edit.php' && isset($_GET['pickup_orders']) && $_GET['pickup_orders'] === '1') {
            $meta_query = array(
                array(
                    'key' => '_pickup_branch_id',
                    'compare' => 'EXISTS'
                )
            );
            
            $query->set('meta_query', $meta_query);
        }
    }

    /**
     * Validate settings
     */
    public function validate_settings($settings) {
        $validated = array();
        
        $validated['google_maps_api_key'] = sanitize_text_field($settings['google_maps_api_key'] ?? '');
        $validated['search_radius'] = intval($settings['search_radius'] ?? 50);
        $validated['default_slot_duration'] = intval($settings['default_slot_duration'] ?? 30);
        $validated['max_bookings_per_slot'] = intval($settings['max_bookings_per_slot'] ?? 10);
        $validated['enable_geolocation'] = !empty($settings['enable_geolocation']);
        
        // Validate working hours
        if (isset($settings['default_working_hours'])) {
            $validated['default_working_hours'] = array();
            foreach ($settings['default_working_hours'] as $day => $hours) {
                $validated['default_working_hours'][$day] = array(
                    'enabled' => !empty($hours['enabled']),
                    'start' => sanitize_text_field($hours['start'] ?? '09:00'),
                    'end' => sanitize_text_field($hours['end'] ?? '18:00')
                );
            }
        }
        
        return $validated;
    }

    /**
     * Get dashboard statistics
     */
    private function get_dashboard_stats() {
        global $wpdb;
        
        // Check if HPOS is enabled
        if (class_exists('\Automattic\WooCommerce\Utilities\OrderUtil') && 
            \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {
            
            $order_table = \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_orders_table_name();
            $order_meta_table = \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_meta_table_name();
            
            // Total pickup orders
            $total_orders = $wpdb->get_var(
                "SELECT COUNT(*) FROM {$order_table} o
                 LEFT JOIN {$order_meta_table} pm ON o.id = pm.order_id
                 WHERE o.type = 'shop_order'
                 AND pm.meta_key = '_pickup_branch_id'
                 AND pm.meta_value IS NOT NULL"
            );
            
            // Pending pickups
            $pending_pickups = $wpdb->get_var(
                "SELECT COUNT(*) FROM {$order_table} o
                 LEFT JOIN {$order_meta_table} pm ON o.id = pm.order_id
                 WHERE o.type = 'shop_order'
                 AND o.status IN ('wc-processing', 'wc-on-hold')
                 AND pm.meta_key = '_pickup_branch_id'
                 AND pm.meta_value IS NOT NULL"
            );
            
            // Average distance
            $avg_distance = $wpdb->get_var(
                "SELECT AVG(CAST(pm2.meta_value AS DECIMAL(10,2)))
                 FROM {$order_table} o
                 LEFT JOIN {$order_meta_table} pm1 ON o.id = pm1.order_id AND pm1.meta_key = '_pickup_branch_id'
                 LEFT JOIN {$order_meta_table} pm2 ON o.id = pm2.order_id AND pm2.meta_key = '_pickup_distance'
                 WHERE o.type = 'shop_order'
                 AND pm1.meta_value IS NOT NULL
                 AND pm2.meta_value IS NOT NULL"
            );
        } else {
            // Fallback to traditional posts table
            // Total pickup orders
            $total_orders = $wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                 WHERE p.post_type = 'shop_order'
                 AND pm.meta_key = '_pickup_branch_id'
                 AND pm.meta_value IS NOT NULL"
            );
            
            // Pending pickups
            $pending_pickups = $wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                 WHERE p.post_type = 'shop_order'
                 AND p.post_status IN ('wc-processing', 'wc-on-hold')
                 AND pm.meta_key = '_pickup_branch_id'
                 AND pm.meta_value IS NOT NULL"
            );
            
            // Average distance
            $avg_distance = $wpdb->get_var(
                "SELECT AVG(CAST(pm2.meta_value AS DECIMAL(10,2)))
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_pickup_branch_id'
                 LEFT JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_pickup_distance'
                 WHERE p.post_type = 'shop_order'
                 AND pm1.meta_value IS NOT NULL
                 AND pm2.meta_value IS NOT NULL"
            );
        }
        
        // Active branches (this doesn't use HPOS, so it's the same)
        $active_branches = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.post_type = 'click_collect_branch'
             AND p.post_status = 'publish'
             AND pm.meta_key = '_branch_status'
             AND pm.meta_value = 'active'"
        );
        
        return array(
            'total_orders' => intval($total_orders),
            'active_branches' => intval($active_branches),
            'pending_pickups' => intval($pending_pickups),
            'avg_distance' => round(floatval($avg_distance), 1)
        );
    }

    /**
     * Get recent pickup orders
     */
    private function get_recent_pickup_orders($limit = 5) {
        global $wpdb;
        
        // Check if HPOS is enabled
        if (class_exists('\Automattic\WooCommerce\Utilities\OrderUtil') && 
            \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {
            
            $order_table = \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_orders_table_name();
            $order_meta_table = \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_meta_table_name();
            
            return $wpdb->get_results($wpdb->prepare(
                "SELECT o.id as ID, o.status,
                        pm1.meta_value as branch_name,
                        pm2.meta_value as pickup_timeslot,
                        pm3.meta_value as customer_name
                 FROM {$order_table} o
                 LEFT JOIN {$order_meta_table} pm1 ON o.id = pm1.order_id AND pm1.meta_key = '_pickup_branch_name'
                 LEFT JOIN {$order_meta_table} pm2 ON o.id = pm2.order_id AND pm2.meta_key = '_pickup_timeslot'
                 LEFT JOIN {$order_meta_table} pm3 ON o.id = pm3.order_id AND pm3.meta_key = '_billing_first_name'
                 WHERE o.type = 'shop_order'
                 AND EXISTS (
                     SELECT 1 FROM {$order_meta_table} pm4 
                     WHERE pm4.order_id = o.id 
                     AND pm4.meta_key = '_pickup_branch_id'
                 )
                 ORDER BY o.date_created_gmt DESC
                 LIMIT %d",
                $limit
            ));
        } else {
            // Fallback to traditional posts table
            return $wpdb->get_results($wpdb->prepare(
                "SELECT p.ID, p.post_status as status,
                        pm1.meta_value as branch_name,
                        pm2.meta_value as pickup_timeslot,
                        pm3.meta_value as customer_name
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_pickup_branch_name'
                 LEFT JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_pickup_timeslot'
                 LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_billing_first_name'
                 WHERE p.post_type = 'shop_order'
                 AND EXISTS (
                     SELECT 1 FROM {$wpdb->postmeta} pm4 
                     WHERE pm4.post_id = p.ID 
                     AND pm4.meta_key = '_pickup_branch_id'
                 )
                 ORDER BY p.post_date DESC
                 LIMIT %d",
                $limit
            ));
        }
    }

    /**
     * Get branch statistics
     */
    private function get_branch_statistics() {
        global $wpdb;
        
        // Check if HPOS is enabled
        if (class_exists('\Automattic\WooCommerce\Utilities\OrderUtil') && 
            \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {
            
            $order_table = \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_orders_table_name();
            $order_meta_table = \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore::get_meta_table_name();
            
            return $wpdb->get_results(
                "SELECT pm1.meta_value as branch_name,
                        COUNT(o.id) as total_orders,
                        ROUND((COUNT(o.id) * 100.0 / (
                            SELECT COUNT(*) FROM {$order_table} o2
                            LEFT JOIN {$order_meta_table} pm5 ON o2.id = pm5.order_id
                            WHERE o2.type = 'shop_order'
                            AND pm5.meta_key = '_pickup_branch_id'
                            AND pm5.meta_value = pm1.meta_value
                        )), 2) as utilization_rate
                 FROM {$order_table} o
                 LEFT JOIN {$order_meta_table} pm1 ON o.id = pm1.order_id AND pm1.meta_key = '_pickup_branch_name'
                 LEFT JOIN {$order_meta_table} pm2 ON o.id = pm2.order_id AND pm2.meta_key = '_pickup_branch_id'
                 WHERE o.type = 'shop_order'
                 AND pm1.meta_value IS NOT NULL
                 GROUP BY pm1.meta_value
                 ORDER BY total_orders DESC
                 LIMIT 5"
            );
        } else {
            // Fallback to traditional posts table
            return $wpdb->get_results(
                "SELECT pm1.meta_value as branch_name,
                        COUNT(p.ID) as total_orders,
                        ROUND((COUNT(p.ID) * 100.0 / (
                            SELECT COUNT(*) FROM {$wpdb->posts} p2
                            LEFT JOIN {$wpdb->postmeta} pm5 ON p2.ID = pm5.post_id
                            WHERE p2.post_type = 'shop_order'
                            AND pm5.meta_key = '_pickup_branch_id'
                            AND pm5.meta_value = pm1.meta_value
                        )), 2) as utilization_rate
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_pickup_branch_name'
                 LEFT JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_pickup_branch_id'
                 WHERE p.post_type = 'shop_order'
                 AND pm1.meta_value IS NOT NULL
                 GROUP BY pm1.meta_value
                 ORDER BY total_orders DESC
                 LIMIT 5"
            );
        }
    }
}
