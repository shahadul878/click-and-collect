<?php
/**
 * Settings Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Settings Manager for Click & Collect
 */
class ClickAndCollect_Settings {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_init', array($this, 'init_settings'));
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_filter('plugin_action_links_' . CLICK_COLLECT_PLUGIN_BASENAME, array($this, 'add_action_links'));
        
        // Ensure default settings are set
        add_action('admin_init', array($this, 'ensure_default_settings'), 5);
        
        // Handle custom form submission
        add_action('admin_init', array($this, 'handle_custom_form_submission'));
    }

    /**
     * Ensure default settings are set
     */
    public function ensure_default_settings() {
        $current_settings = get_option('click_collect_settings', array());
        
        // If settings don't exist or are empty, set defaults
        if (empty($current_settings)) {
            $default_settings = array(
                'enable_click_collect' => true,
                'search_radius' => 50,
                'enable_geolocation' => true,
                'google_maps_api_key' => '',
                'google_maps_language' => 'en',
                'default_slot_duration' => 30,
                'max_bookings_per_slot' => 10,
                'advance_booking_days' => 30,
                'default_working_hours' => array(
                    'monday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                    'tuesday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                    'wednesday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                    'thursday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                    'friday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                    'saturday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
                    'sunday' => array('start' => '10:00', 'end' => '16:00', 'enabled' => false),
                ),
            );
            
            update_option('click_collect_settings', $default_settings);
        }
    }


    /**
     * Handle custom form submission
     */
    public function handle_custom_form_submission() {
        // Check if this is a settings form submission
        if (isset($_POST['option_page']) && $_POST['option_page'] === 'click_collect_settings') {
            
            // If the checkboxes are in the POST data, force them into the settings
            if (isset($_POST['click_collect_settings']['enable_click_collect']) || isset($_POST['click_collect_settings']['enable_geolocation'])) {
                $current_settings = get_option('click_collect_settings', array());
                
                if (isset($_POST['click_collect_settings']['enable_click_collect'])) {
                    $current_settings['enable_click_collect'] = $_POST['click_collect_settings']['enable_click_collect'];
                }
                
                if (isset($_POST['click_collect_settings']['enable_geolocation'])) {
                    $current_settings['enable_geolocation'] = $_POST['click_collect_settings']['enable_geolocation'];
                }
                
                update_option('click_collect_settings', $current_settings);
            }
        }
    }

    /**
     * Initialize settings
     */
    public function init_settings() {
        // Register settings
        register_setting('click_collect_settings', 'click_collect_settings', array($this, 'validate_settings'));

        // Add settings sections
        add_settings_section(
            'click_collect_general',
            __('General Settings', 'click-and-collect'),
            array($this, 'general_section_callback'),
            'click_collect_settings'
        );

        add_settings_section(
            'click_collect_google_maps',
            __('Google Maps Settings', 'click-and-collect'),
            array($this, 'google_maps_section_callback'),
            'click_collect_settings'
        );

        add_settings_section(
            'click_collect_timeslots',
            __('Time Slot Settings', 'click-and-collect'),
            array($this, 'timeslots_section_callback'),
            'click_collect_settings'
        );

        add_settings_section(
            'click_collect_working_hours',
            __('Default Working Hours', 'click-and-collect'),
            array($this, 'working_hours_section_callback'),
            'click_collect_settings'
        );

        // Add settings fields
        $this->add_settings_fields();
    }

    /**
     * Add settings page
     */
    public function add_settings_page() {
        add_options_page(
            __('Click & Collect Settings', 'click-and-collect'),
            __('Click & Collect', 'click-and-collect'),
            'manage_options',
            'click-collect-settings',
            array($this, 'settings_page_callback')
        );
    }

    /**
     * Add settings fields
     */
    private function add_settings_fields() {
        // General Settings
        add_settings_field(
            'enable_click_collect',
            __('Enable Click & Collect', 'click-and-collect'),
            array($this, 'enable_click_collect_callback'),
            'click_collect_settings',
            'click_collect_general'
        );

        add_settings_field(
            'search_radius',
            __('Default Search Radius (km)', 'click-and-collect'),
            array($this, 'search_radius_callback'),
            'click_collect_settings',
            'click_collect_general'
        );

        add_settings_field(
            'enable_geolocation',
            __('Enable Geolocation', 'click-and-collect'),
            array($this, 'enable_geolocation_callback'),
            'click_collect_settings',
            'click_collect_general'
        );

        // Google Maps Settings
        add_settings_field(
            'google_maps_api_key',
            __('Google Maps API Key', 'click-and-collect'),
            array($this, 'google_maps_api_key_callback'),
            'click_collect_settings',
            'click_collect_google_maps'
        );

        add_settings_field(
            'google_maps_language',
            __('Google Maps Language', 'click-and-collect'),
            array($this, 'google_maps_language_callback'),
            'click_collect_settings',
            'click_collect_google_maps'
        );

        // Time Slot Settings
        add_settings_field(
            'default_slot_duration',
            __('Default Slot Duration (minutes)', 'click-and-collect'),
            array($this, 'default_slot_duration_callback'),
            'click_collect_settings',
            'click_collect_timeslots'
        );

        add_settings_field(
            'max_bookings_per_slot',
            __('Max Bookings per Slot', 'click-and-collect'),
            array($this, 'max_bookings_per_slot_callback'),
            'click_collect_settings',
            'click_collect_timeslots'
        );

        add_settings_field(
            'advance_booking_days',
            __('Advance Booking Days', 'click-and-collect'),
            array($this, 'advance_booking_days_callback'),
            'click_collect_settings',
            'click_collect_timeslots'
        );

        // Working Hours Settings
        $this->add_working_hours_fields();
    }

    /**
     * Add working hours fields
     */
    private function add_working_hours_fields() {
        $days = array(
            'monday' => __('Monday', 'click-and-collect'),
            'tuesday' => __('Tuesday', 'click-and-collect'),
            'wednesday' => __('Wednesday', 'click-and-collect'),
            'thursday' => __('Thursday', 'click-and-collect'),
            'friday' => __('Friday', 'click-and-collect'),
            'saturday' => __('Saturday', 'click-and-collect'),
            'sunday' => __('Sunday', 'click-and-collect'),
        );

        foreach ($days as $day => $day_label) {
            add_settings_field(
                'working_hours_' . $day,
                $day_label,
                array($this, 'working_hours_day_callback'),
                'click_collect_settings',
                'click_collect_working_hours',
                array('day' => $day)
            );
        }
    }

    /**
     * Settings page callback
     */
    public function settings_page_callback() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Click & Collects Settings', 'click-and-collect'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('click_collect_settings');
                do_settings_sections('click_collect_settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Section callbacks
     */
    public function general_section_callback() {
        echo '<p>' . esc_html__('Configure general Click & Collect settings.', 'click-and-collect') . '</p>';
    }

    public function google_maps_section_callback() {
        echo '<p>' . esc_html__('Configure Google Maps integration settings.', 'click-and-collect') . '</p>';
    }

    public function timeslots_section_callback() {
        echo '<p>' . esc_html__('Configure time slot booking settings.', 'click-and-collect') . '</p>';
    }

    public function working_hours_section_callback() {
        echo '<p>' . esc_html__('Set default working hours for all branches. These can be overridden per branch.', 'click-and-collect') . '</p>';
    }

    /**
     * Field callbacks
     */
    public function enable_click_collect_callback() {
        $settings = get_option('click_collect_settings', array());
        $enabled = true; // Default
        if (isset($settings['enable_click_collect'])) {
            if (is_bool($settings['enable_click_collect'])) {
                $enabled = $settings['enable_click_collect'];
            } else {
                $enabled = ($settings['enable_click_collect'] === '1' || $settings['enable_click_collect'] === 1 || $settings['enable_click_collect'] === true);
            }
        }
        
        
        ?>
        <label>
            <input type="checkbox" name="click_collect_settings[enable_click_collect]" value="1" <?php checked($enabled); ?> />
            <?php esc_html_e('Enable Click & Collect functionality', 'click-and-collect'); ?>
        </label>
        <p class="description"><?php esc_html_e('Uncheck to disable the Click & Collect feature.', 'click-and-collect'); ?></p>
        <?php
    }

    public function search_radius_callback() {
        $settings = get_option('click_collect_settings', array());
        $radius = $settings['search_radius'] ?? 50;
        ?>
        <input type="number" name="click_collect_settings[search_radius]" value="<?php echo esc_attr($radius); ?>" 
               min="1" max="5000" class="small-text" />
        <p class="description"><?php esc_html_e('Maximum distance (in kilometers) to search for branches.', 'click-and-collect'); ?></p>
        <?php
    }

    public function enable_geolocation_callback() {
        $settings = get_option('click_collect_settings', array());
        
        // Handle both boolean and string values properly
        $enabled = true; // Default
        if (isset($settings['enable_geolocation'])) {
            if (is_bool($settings['enable_geolocation'])) {
                $enabled = $settings['enable_geolocation'];
            } else {
                $enabled = ($settings['enable_geolocation'] === '1' || $settings['enable_geolocation'] === 1 || $settings['enable_geolocation'] === true);
            }
        }
        
        ?>
        <label>
            <input type="checkbox" name="click_collect_settings[enable_geolocation]" value="1" <?php checked($enabled); ?> />
            <?php esc_html_e('Allow customers to use their current location', 'click-and-collect'); ?>
        </label>
        <p class="description"><?php esc_html_e('Enables the "Use Current Location" button in the pickup point selection.', 'click-and-collect'); ?></p>
        <?php
    }

    public function google_maps_api_key_callback() {
        $settings = get_option('click_collect_settings', array());
        $api_key = $settings['google_maps_api_key'] ?? '';
        ?>
        <input type="text" name="click_collect_settings[google_maps_api_key]" value="<?php echo esc_attr($api_key); ?>" 
               class="regular-text" />
        <p class="description">
            <?php esc_html_e('Required for geocoding addresses and distance calculations.', 'click-and-collect'); ?>
            <a href="https://developers.google.com/maps/documentation/javascript/get-api-key" target="_blank">
                <?php esc_html_e('Get API Key', 'click-and-collect'); ?>
            </a>
        </p>
        <?php
    }

    public function google_maps_language_callback() {
        $settings = get_option('click_collect_settings', array());
        $language = $settings['google_maps_language'] ?? get_locale();
        ?>
        <select name="click_collect_settings[google_maps_language]">
            <option value="en" <?php selected($language, 'en'); ?>><?php esc_html_e('English', 'click-and-collect'); ?></option>
            <option value="es" <?php selected($language, 'es'); ?>><?php esc_html_e('Spanish', 'click-and-collect'); ?></option>
            <option value="fr" <?php selected($language, 'fr'); ?>><?php esc_html_e('French', 'click-and-collect'); ?></option>
            <option value="de" <?php selected($language, 'de'); ?>><?php esc_html_e('German', 'click-and-collect'); ?></option>
            <option value="it" <?php selected($language, 'it'); ?>><?php esc_html_e('Italian', 'click-and-collect'); ?></option>
            <option value="pt" <?php selected($language, 'pt'); ?>><?php esc_html_e('Portuguese', 'click-and-collect'); ?></option>
        </select>
        <p class="description"><?php esc_html_e('Language for Google Maps interface.', 'click-and-collect'); ?></p>
        <?php
    }

    public function default_slot_duration_callback() {
        $settings = get_option('click_collect_settings', array());
        $duration = $settings['default_slot_duration'] ?? 30;
        ?>
        <input type="number" name="click_collect_settings[default_slot_duration]" value="<?php echo esc_attr($duration); ?>" 
               min="15" max="120" step="15" class="small-text" />
        <p class="description"><?php esc_html_e('Default duration for each time slot in minutes.', 'click-and-collect'); ?></p>
        <?php
    }

    public function max_bookings_per_slot_callback() {
        $settings = get_option('click_collect_settings', array());
        $max_bookings = $settings['max_bookings_per_slot'] ?? 10;
        ?>
        <input type="number" name="click_collect_settings[max_bookings_per_slot]" value="<?php echo esc_attr($max_bookings); ?>" 
               min="1" max="50" class="small-text" />
        <p class="description"><?php esc_html_e('Maximum number of orders that can be booked per time slot.', 'click-and-collect'); ?></p>
        <?php
    }

    public function advance_booking_days_callback() {
        $settings = get_option('click_collect_settings', array());
        $days = $settings['advance_booking_days'] ?? 30;
        ?>
        <input type="number" name="click_collect_settings[advance_booking_days]" value="<?php echo esc_attr($days); ?>" 
               min="1" max="90" class="small-text" />
        <p class="description"><?php esc_html_e('Maximum number of days in advance customers can book a pickup.', 'click-and-collect'); ?></p>
        <?php
    }

    public function working_hours_day_callback($args) {
        $day = $args['day'];
        $settings = get_option('click_collect_settings', array());
        $working_hours = $settings['default_working_hours'] ?? array();
        $day_hours = $working_hours[$day] ?? array('start' => '09:00', 'end' => '18:00', 'enabled' => true);
        ?>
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
        <?php
    }

    /**
     * Validate settings
     */
    public function validate_settings($input) {
        $output = array();
        
        
        // General settings - handle checkboxes properly
        $output['search_radius'] = intval($input['search_radius'] ?? 50);
        
        // Try multiple ways to get the enable_click_collect value
        $enable_click_collect = '0'; // Default
        if (isset($input['enable_click_collect']) && $input['enable_click_collect'] === '1') {
            $enable_click_collect = '1';
        } elseif (isset($_POST['click_collect_settings']['enable_click_collect']) && $_POST['click_collect_settings']['enable_click_collect'] === '1') {
            $enable_click_collect = '1';
        }
        
        $output['enable_click_collect'] = $enable_click_collect;
        
        // Try multiple ways to get the enable_geolocation value
        $enable_geolocation = '0'; // Default
        if (isset($input['enable_geolocation']) && $input['enable_geolocation'] === '1') {
            $enable_geolocation = '1';
        } elseif (isset($_POST['click_collect_settings']['enable_geolocation']) && $_POST['click_collect_settings']['enable_geolocation'] === '1') {
            $enable_geolocation = '1';
        }
        
        $output['enable_geolocation'] = $enable_geolocation;
        

        // Validate search radius
        if ($output['search_radius'] < 1) {
            $output['search_radius'] = 1;
        } elseif ($output['search_radius'] > 200) {
            $output['search_radius'] = 200;
        }
        
        // Google Maps settings
        $output['google_maps_api_key'] = sanitize_text_field($input['google_maps_api_key'] ?? '');
        $output['google_maps_language'] = sanitize_text_field($input['google_maps_language'] ?? 'en');
        
        // Time slot settings
        $output['default_slot_duration'] = intval($input['default_slot_duration'] ?? 30);
        $output['max_bookings_per_slot'] = intval($input['max_bookings_per_slot'] ?? 10);
        $output['advance_booking_days'] = intval($input['advance_booking_days'] ?? 30);
        
        // Validate slot duration
        if ($output['default_slot_duration'] < 15) {
            $output['default_slot_duration'] = 15;
        } elseif ($output['default_slot_duration'] > 120) {
            $output['default_slot_duration'] = 120;
        }
        
        // Ensure slot duration is in 15-minute increments
        $output['default_slot_duration'] = round($output['default_slot_duration'] / 15) * 15;
        
        // Validate max bookings
        if ($output['max_bookings_per_slot'] < 1) {
            $output['max_bookings_per_slot'] = 1;
        } elseif ($output['max_bookings_per_slot'] > 50) {
            $output['max_bookings_per_slot'] = 50;
        }
        
        // Validate advance booking days
        if ($output['advance_booking_days'] < 1) {
            $output['advance_booking_days'] = 1;
        } elseif ($output['advance_booking_days'] > 90) {
            $output['advance_booking_days'] = 90;
        }
        
        // Working hours
        if (isset($input['default_working_hours'])) {
            $output['default_working_hours'] = array();
            foreach ($input['default_working_hours'] as $day => $hours) {
                $output['default_working_hours'][$day] = array(
                    'enabled' => !empty($hours['enabled']),
                    'start' => sanitize_text_field($hours['start'] ?? '09:00'),
                    'end' => sanitize_text_field($hours['end'] ?? '18:00')
                );
                
                // Validate time format
                if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $output['default_working_hours'][$day]['start'])) {
                    $output['default_working_hours'][$day]['start'] = '09:00';
                }
                
                if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $output['default_working_hours'][$day]['end'])) {
                    $output['default_working_hours'][$day]['end'] = '18:00';
                }
                
                // Ensure start time is before end time
                if ($output['default_working_hours'][$day]['enabled'] && 
                    $output['default_working_hours'][$day]['start'] >= $output['default_working_hours'][$day]['end']) {
                    $output['default_working_hours'][$day]['end'] = '18:00';
                }
            }
        }
        
        return $output;
    }

    /**
     * Add action links to plugin page
     */
    public function add_action_links($links) {
        $settings_link = '<a href="' . admin_url('options-general.php?page=click-collect-settings') . '">' . 
                        __('Settings', 'click-and-collect') . '</a>';
        array_unshift($links, $settings_link);
        
        $dashboard_link = '<a href="' . admin_url('admin.php?page=click-collect') . '">' . 
                         __('Dashboard', 'click-and-collect') . '</a>';
        array_unshift($links, $dashboard_link);
        
        return $links;
    }

    /**
     * Get setting value
     */
    public static function get_setting($key, $default = null) {
        $settings = get_option('click_collect_settings', array());
        return $settings[$key] ?? $default;
    }

    /**
     * Check if Click & Collect is enabled
     */
    public static function is_enabled() {
        $settings = get_option('click_collect_settings', array());
        
        // Handle both boolean and string values properly
        $enabled = true; // Default
        if (isset($settings['enable_click_collect'])) {
            if (is_bool($settings['enable_click_collect'])) {
                $enabled = $settings['enable_click_collect'];
            } else {
                $enabled = ($settings['enable_click_collect'] === '1' || $settings['enable_click_collect'] === 1 || $settings['enable_click_collect'] === true);
            }
        }
        
        return $enabled;
    }

    /**
     * Get Google Maps API key
     */
    public static function get_google_maps_api_key() {
        return self::get_setting('google_maps_api_key', '');
    }

    /**
     * Get search radius
     */
    public static function get_search_radius() {
        return self::get_setting('search_radius', 50);
    }

    /**
     * Get default slot duration
     */
    public static function get_default_slot_duration() {
        return self::get_setting('default_slot_duration', 30);
    }

    /**
     * Get max bookings per slot
     */
    public static function get_max_bookings_per_slot() {
        return self::get_setting('max_bookings_per_slot', 10);
    }

    /**
     * Get advance booking days
     */
    public static function get_advance_booking_days() {
        return self::get_setting('advance_booking_days', 30);
    }

    /**
     * Get default working hours
     */
    public static function get_default_working_hours() {
        return self::get_setting('default_working_hours', array(
            'monday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
            'tuesday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
            'wednesday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
            'thursday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
            'friday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
            'saturday' => array('start' => '09:00', 'end' => '18:00', 'enabled' => true),
            'sunday' => array('start' => '10:00', 'end' => '16:00', 'enabled' => false),
        ));
    }

    /**
     * Check if geolocation is enabled
     */
    public static function is_geolocation_enabled() {
        return self::get_setting('enable_geolocation', true);
    }
}
