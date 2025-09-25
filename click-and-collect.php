<?php
/**
 * Plugin Name: Click & Collect
 * Plugin URI: https://github.com/shahadul878/click-and-collect
 * Description: A comprehensive Click & Collect plugin with radius search and time-slot booking for WooCommerce.
 * Version: 1.0.1
 * Author: H M Shahadul Islam
 * Author URI: https://github.com/shahadul878
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: click-and-collect
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.5
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}


// Define plugin constants
define('CLICK_COLLECT_VERSION', '1.0.1');
define('CLICK_COLLECT_PLUGIN_FILE', __FILE__);
define('CLICK_COLLECT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CLICK_COLLECT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CLICK_COLLECT_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Click & Collect Plugin Class
 */
class ClickAndCollect {

    /**
     * Single instance of the plugin
     */
    private static $instance = null;

    /**
     * Order handler instance
     */
    public $order_handler = null;

    /**
     * Get single instance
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
    private function __construct() {
        add_action('init', array($this, 'init'));
        add_action('before_woocommerce_init', array($this, 'declare_hpos_compatibility'));
        add_action('before_woocommerce_init', array($this, 'declare_block_support'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Check if WooCommerce is active
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }

        // Check HPOS compatibility
        if (!$this->check_hpos_compatibility()) {
            add_action('admin_notices', array($this, 'hpos_incompatibility_notice'));
            return;
        }

        // Load textdomain
        load_plugin_textdomain('click-and-collect', false, dirname(CLICK_COLLECT_PLUGIN_BASENAME) . '/languages');

        // Initialize components
        $this->load_dependencies();
        $this->init_hooks();
        
        // Ensure CPT is registered as backup
        $this->register_branch_cpt_backup();
    }

    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-settings.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-validation.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-branch-cpt.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-google-maps.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-timeslot-manager.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-ajax-handler.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-payment-gateway.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-checkout-integration.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-shipping-method.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-frontend-assets.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-order-handler.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-admin-interface.php';
        require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-demo-data.php';
        
        // Ensure payment gateway class is loaded
        if (!class_exists('ClickAndCollect_Cash_On_Collection_Gateway')) {
            require_once CLICK_COLLECT_PLUGIN_DIR . 'includes/class-payment-gateway.php';
        }
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Initialize components
        new ClickAndCollect_Branch_CPT();
        new ClickAndCollect_Google_Maps();
        ClickAndCollect_Checkout_Integration::get_instance();
        
        // Register payment gateway directly
        add_filter('woocommerce_payment_gateways', array($this, 'add_payment_gateway'));
        
        // Register shipping method
        add_filter('woocommerce_shipping_methods', array($this, 'add_shipping_method'));
        
        // Initialize block support
        add_action('woocommerce_blocks_loaded', array($this, 'init_block_support'));
        
        new ClickAndCollect_Timeslot_Manager();
        new ClickAndCollect_Admin_Interface();
        $this->order_handler = ClickAndCollect_Order_Handler::get_instance();
        new ClickAndCollect_Ajax_Handler();
        new ClickAndCollect_Frontend_Assets();
        new ClickAndCollect_Validation();
        new ClickAndCollect_Settings();
        new ClickAndCollect_Demo_Data();
        
        // Ensure rewrite rules are flushed after CPT registration
        add_action('init', array($this, 'maybe_flush_rewrite_rules'), 20);
        
        // Create default shipping zone for click and collect
        add_action('init', array($this, 'create_default_shipping_zone'), 25);
        
        // Load text domain for translations
        add_action('plugins_loaded', array($this, 'load_textdomain'));
    }

    /**
     * Load plugin text domain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'click-and-collect',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
    }

    /**
     * Create default shipping zone for click and collect
     */
    public function create_default_shipping_zone() {
        // Only create if WooCommerce is active
        if (!class_exists('WC_Shipping_Zones')) {
            return;
        }

        // Check if we've already created the zone in this session
        if (get_transient('click_collect_zone_created')) {
            return;
        }

        // First, clean up any problematic zones with invalid locations
        $this->cleanup_problematic_zones();
        
        // Clean up any duplicate zones
        $this->cleanup_duplicate_zones();

        // Check if we already have a click and collect shipping zone
        $zones = WC_Shipping_Zones::get_zones();
        $click_collect_zone_exists = false;

        foreach ($zones as $zone) {
            $zone_obj = new WC_Shipping_Zone($zone['id']);
            $methods = $zone_obj->get_shipping_methods();
            
            foreach ($methods as $method) {
                if ($method->id === 'click_collect_shipping') {
                    $click_collect_zone_exists = true;
                    break 2;
                }
            }
        }

        // Create shipping zone if it doesn't exist
        if (!$click_collect_zone_exists) {
            $zone = new WC_Shipping_Zone();
            $zone->set_zone_name(__('Click & Collect Zones', 'click-and-collect'));
            $zone->set_zone_order(1);
            
            // Save the zone first
            $zone_id = $zone->save();

            if ($zone_id && $zone_id > 0) {
                // Add click and collect shipping method to the zone
                $instance_id = $zone->add_shipping_method('click_collect_shipping');
                
                // Enable the shipping method
                if ($instance_id) {
                    $shipping_methods = $zone->get_shipping_methods();
                    foreach ($shipping_methods as $method) {
                        if ($method->get_instance_id() == $instance_id) {
                            $method->update_option('enabled', 'yes');
                            $method->update_option('title', __('Click & Collect', 'click-and-collect'));
                            $method->update_option('cost', '0');
                            // Note: Shipping method options are automatically saved
                            break;
                        }
                    }
                }

                // Set transient to prevent duplicate creation
                set_transient('click_collect_zone_created', true, HOUR_IN_SECONDS);
            }
        }
    }

    /**
     * Clean up duplicate shipping zones
     */
    private function cleanup_duplicate_zones() {
        global $wpdb;
        
        // Find all Click & Collect zones
        $duplicate_zones = $wpdb->get_results("
            SELECT zone_id, zone_name 
            FROM {$wpdb->prefix}woocommerce_shipping_zones 
            WHERE zone_name LIKE '%Click%Collect%' OR zone_name LIKE '%Click & Collect%'
            ORDER BY zone_id ASC
        ");
        
        if (count($duplicate_zones) > 1) {
            // Keep the first one, remove the rest
            $keep_zone_id = $duplicate_zones[0]->zone_id;
            
            for ($i = 1; $i < count($duplicate_zones); $i++) {
                $zone_id = $duplicate_zones[$i]->zone_id;
                
                // Delete shipping methods first
                $wpdb->delete(
                    $wpdb->prefix . 'woocommerce_shipping_zone_methods',
                    array('zone_id' => $zone_id),
                    array('%d')
                );
                
                // Delete zone locations
                $wpdb->delete(
                    $wpdb->prefix . 'woocommerce_shipping_zone_locations',
                    array('zone_id' => $zone_id),
                    array('%d')
                );
                
                // Delete the zone
                $wpdb->delete(
                    $wpdb->prefix . 'woocommerce_shipping_zones',
                    array('zone_id' => $zone_id),
                    array('%d')
                );
            }
        }
    }

    /**
     * Clean up problematic shipping zones with invalid location data
     */
    public function cleanup_problematic_zones() {
        global $wpdb;
        
        // Find zones with problematic location data
        $problematic_zones = $wpdb->get_results("
            SELECT zone_id 
            FROM {$wpdb->prefix}woocommerce_shipping_zone_locations 
            WHERE location_code = '*' AND location_type = 'country'
        ");
        
        if (!empty($problematic_zones)) {
            $cleaned_count = 0;
            foreach ($problematic_zones as $zone_data) {
                // Delete the problematic location
                $deleted = $wpdb->delete(
                    $wpdb->prefix . 'woocommerce_shipping_zone_locations',
                    array(
                        'zone_id' => $zone_data->zone_id,
                        'location_code' => '*',
                        'location_type' => 'country'
                    ),
                    array('%d', '%s', '%s')
                );
                
                if ($deleted) {
                    $cleaned_count++;
                }
            }
            
            // Add admin notice if we cleaned up zones
            if ($cleaned_count > 0 && is_admin()) {
                add_action('admin_notices', function() use ($cleaned_count) {
                    echo '<div class="notice notice-success is-dismissible">';
                    echo '<p><strong>Click & Collect:</strong> Cleaned up ' . $cleaned_count . ' problematic shipping zone location(s).</p>';
                    echo '</div>';
                });
            }
        }
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Load dependencies first
        $this->load_dependencies();
        
        // Clean up any problematic shipping zones first
        $this->cleanup_problematic_zones();
        
        // Register CPT immediately
        $branch_cpt = new ClickAndCollect_Branch_CPT();
        $branch_cpt->register_branch_cpt();
        
        // Create database tables if needed
        $this->create_tables();
        
        // Set default options
        $this->set_default_options();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Create database tables
     */
    private function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Timeslot bookings table
        $table_name = $wpdb->prefix . 'click_collect_bookings';
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            order_id bigint(20) NOT NULL,
            branch_id bigint(20) NOT NULL,
            timeslot_start datetime NOT NULL,
            timeslot_end datetime NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY order_id (order_id),
            KEY branch_id (branch_id),
            KEY timeslot_start (timeslot_start)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Set default options
     */
    private function set_default_options() {
        $default_options = array(
            'enable_click_collect' => true,
            'google_maps_api_key' => '',
            'default_slot_duration' => 30,
            'max_bookings_per_slot' => 10,
            'search_radius' => 50,
            'enable_geolocation' => true,
            'default_working_hours' => array(
                'monday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                'tuesday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                'wednesday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                'thursday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                'friday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                'saturday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                'sunday' => array('start' => '10:00', 'end' => '16:00', 'enabled' => false),
            )
        );
        
        add_option('click_collect_settings', $default_options);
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
     * Declare block support
     */
    public function declare_block_support() {
        if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', CLICK_COLLECT_PLUGIN_FILE, true);
        }
    }

    /**
     * Initialize block support for payment gateway
     */
    public function init_block_support() {
        // Ensure the payment gateway class is loaded
        if (class_exists('ClickAndCollect_Cash_On_Collection_Gateway')) {
            $gateway = new ClickAndCollect_Cash_On_Collection_Gateway();
            
            // Initialize block support for the gateway
            if (method_exists($gateway, 'declare_block_support')) {
                $gateway->declare_block_support();
            }
        }
    }

    /**
     * Add payment gateway directly
     */
    public function add_payment_gateway($gateways) {
        $gateways[] = 'ClickAndCollect_Cash_On_Collection_Gateway';
        return $gateways;
    }

    /**
     * Add shipping method to WooCommerce
     */
    public function add_shipping_method($methods) {
        $methods['click_collect_shipping'] = 'ClickAndCollect_Shipping_Method';
        return $methods;
    }

    /**
     * Maybe flush rewrite rules
     */
    public function maybe_flush_rewrite_rules() {
        $version = get_option('click_collect_flush_rewrite_rules', '0');
        if (version_compare($version, CLICK_COLLECT_VERSION, '<')) {
            flush_rewrite_rules();
            update_option('click_collect_flush_rewrite_rules', CLICK_COLLECT_VERSION);
        }
    }

    /**
     * Register branch CPT as backup
     */
    private function register_branch_cpt_backup() {
        if (!post_type_exists('click_collect_branch')) {
            $labels = array(
                'name' => _x('Branches', 'Post type general name', 'click-and-collect'),
                'singular_name' => _x('Branch', 'Post type singular name', 'click-and-collect'),
                'menu_name' => _x('Branches', 'Admin Menu text', 'click-and-collect'),
                'add_new' => __('Add New', 'click-and-collect'),
                'add_new_item' => __('Add New Branch', 'click-and-collect'),
                'edit_item' => __('Edit Branch', 'click-and-collect'),
                'all_items' => __('All Branches', 'click-and-collect'),
            );

            $args = array(
                'labels' => $labels,
                'public' => false,
                'show_ui' => true,
                'show_in_menu' => true,
                'menu_icon' => 'dashicons-store',
                'supports' => array('title', 'editor', 'thumbnail'),
                'show_in_rest' => true,
            );

            register_post_type('click_collect_branch', $args);
             
            // Disable block editor for this post type
            add_filter('use_block_editor_for_post_type', array($this, 'disable_block_editor_for_branch_backup'), 10, 2);
        }
    }

    /**
     * Disable block editor for branch post type (backup)
     */
    public function disable_block_editor_for_branch_backup($use_block_editor, $post_type) {
        if ($post_type === 'click_collect_branch') {
            return false;
        }
        return $use_block_editor;
    }

    /**
     * Check HPOS compatibility
     */
    private function check_hpos_compatibility() {
        // Check if HPOS is enabled
        if (class_exists('\Automattic\WooCommerce\Utilities\OrderUtil')) {
            // Return true if HPOS is NOT enabled (plugin is compatible)
            // Return true if HPOS is enabled (plugin now supports it)
            return true;
        }
        
        // Fallback for older WooCommerce versions
        return true;
    }

    /**
     * WooCommerce missing notice
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <strong><?php esc_html_e('Click & Collect', 'click-and-collect'); ?></strong> 
                <?php esc_html_e('requires WooCommerce to be installed and active.', 'click-and-collect'); ?>
            </p>
        </div>
        <?php
    }

    /**
     * HPOS incompatibility notice
     */
    public function hpos_incompatibility_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <strong><?php esc_html_e('Click & Collect', 'click-and-collect'); ?></strong> 
                <?php esc_html_e('is incompatible with the enabled WooCommerce feature "High-Performance order storage". Please disable HPOS or update the plugin.', 'click-and-collect'); ?>
            </p>
            <p>
                <a href="<?php echo esc_url(admin_url('admin.php?page=wc-settings&tab=advanced&section=hpos')); ?>" class="button button-primary">
                    <?php esc_html_e('Manage HPOS Settings', 'click-and-collect'); ?>
                </a>
            </p>
        </div>
        <?php
    }
}

// Initialize the plugin
function click_and_collect() {
    return ClickAndCollect::get_instance();
}

// Start the plugin
click_and_collect();
