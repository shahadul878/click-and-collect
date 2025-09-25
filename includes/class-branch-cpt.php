<?php
/**
 * Branch Custom Post Type Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Branch Custom Post Type
 */
class ClickAndCollect_Branch_CPT {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'register_branch_cpt'), 10);
        add_action('add_meta_boxes', array($this, 'add_branch_meta_boxes'));
        add_action('save_post', array($this, 'save_branch_meta'));
        add_filter('manage_click_collect_branch_posts_columns', array($this, 'add_branch_columns'));
        add_action('manage_click_collect_branch_posts_custom_column', array($this, 'display_branch_columns'), 10, 2);
        
        // Ensure CPT is registered early
        add_action('after_setup_theme', array($this, 'register_branch_cpt'));
        
        // Check CPT registration on admin pages
        add_action('admin_init', array($this, 'check_cpt_registration'));
    }

    /**
     * Register Branch Custom Post Type
     */
    public function register_branch_cpt() {
        // Prevent duplicate registration
        if (post_type_exists('click_collect_branch')) {
            return;
        }

        $labels = array(
            'name'                  => _x('Branches', 'Post type general name', 'click-and-collect'),
            'singular_name'         => _x('Branch', 'Post type singular name', 'click-and-collect'),
            'menu_name'             => _x('Branches', 'Admin Menu text', 'click-and-collect'),
            'name_admin_bar'        => _x('Branch', 'Add New on Toolbar', 'click-and-collect'),
            'add_new'               => __('Add New', 'click-and-collect'),
            'add_new_item'          => __('Add New Branch', 'click-and-collect'),
            'new_item'              => __('New Branch', 'click-and-collect'),
            'edit_item'             => __('Edit Branch', 'click-and-collect'),
            'view_item'             => __('View Branch', 'click-and-collect'),
            'all_items'             => __('All Branches', 'click-and-collect'),
            'search_items'          => __('Search Branches', 'click-and-collect'),
            'parent_item_colon'     => __('Parent Branches:', 'click-and-collect'),
            'not_found'             => __('No branches found.', 'click-and-collect'),
            'not_found_in_trash'    => __('No branches found in Trash.', 'click-and-collect'),
            'featured_image'        => _x('Branch Image', 'Overrides the "Featured Image" phrase', 'click-and-collect'),
            'set_featured_image'    => _x('Set branch image', 'Overrides the "Set featured image" phrase', 'click-and-collect'),
            'remove_featured_image' => _x('Remove branch image', 'Overrides the "Remove featured image" phrase', 'click-and-collect'),
            'use_featured_image'    => _x('Use as branch image', 'Overrides the "Use as featured image" phrase', 'click-and-collect'),
            'archives'              => _x('Branch archives', 'The post type archive label', 'click-and-collect'),
            'insert_into_item'      => _x('Insert into branch', 'Overrides the "Insert into post" phrase', 'click-and-collect'),
            'uploaded_to_this_item' => _x('Uploaded to this branch', 'Overrides the "Uploaded to this post" phrase', 'click-and-collect'),
            'filter_items_list'     => _x('Filter branches list', 'Screen reader text for the filter links', 'click-and-collect'),
            'items_list_navigation' => _x('Branches list navigation', 'Screen reader text for the pagination', 'click-and-collect'),
            'items_list'            => _x('Branches list', 'Screen reader text for the items list', 'click-and-collect'),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'menu_icon'          => 'dashicons-store',
            'menu_position'      => 25,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'branch'),
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'supports'           => array('title', 'editor', 'thumbnail'),
            'show_in_rest'       => true,
        );

        register_post_type('click_collect_branch', $args);
        
        // Disable block editor for this post type
        add_filter('use_block_editor_for_post_type', array($this, 'disable_block_editor_for_branch'), 10, 2);
        add_filter('use_block_editor_for_post', array($this, 'disable_block_editor_for_branch_post'), 10, 2);
    }

    /**
     * Check CPT registration
     */
    public function check_cpt_registration() {
        if (!post_type_exists('click_collect_branch')) {
            add_action('admin_notices', array($this, 'cpt_not_registered_notice'));
        }
    }

    /**
     * Show notice if CPT is not registered
     */
    public function cpt_not_registered_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <strong><?php esc_html_e('Click & Collect Error:', 'click-and-collect'); ?></strong>
                <?php esc_html_e('Branch custom post type is not registered. Please deactivate and reactivate the plugin.', 'click-and-collect'); ?>
            </p>
            <p>
                <a href="<?php echo esc_url(admin_url('plugins.php')); ?>" class="button button-primary">
                    <?php esc_html_e('Go to Plugins', 'click-and-collect'); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * Disable block editor for branch post type
     */
    public function disable_block_editor_for_branch($use_block_editor, $post_type) {
        if ($post_type === 'click_collect_branch') {
            return false;
        }
        return $use_block_editor;
    }

    /**
     * Disable block editor for individual branch posts
     */
    public function disable_block_editor_for_branch_post($use_block_editor, $post) {
        if (isset($post->post_type) && $post->post_type === 'click_collect_branch') {
            return false;
        }
        return $use_block_editor;
    }

    /**
     * Add meta boxes for branch
     */
    public function add_branch_meta_boxes() {
        add_meta_box(
            'branch_details',
            __('Branch Details', 'click-and-collect'),
            array($this, 'branch_details_callback'),
            'click_collect_branch',
            'normal',
            'high'
        );

        add_meta_box(
            'branch_location',
            __('Location Details', 'click-and-collect'),
            array($this, 'branch_location_callback'),
            'click_collect_branch',
            'normal',
            'high'
        );

        add_meta_box(
            'branch_working_hours',
            __('Working Hours & Capacity', 'click-and-collect'),
            array($this, 'branch_working_hours_callback'),
            'click_collect_branch',
            'normal',
            'high'
        );
    }

    /**
     * Branch details meta box callback
     */
    public function branch_details_callback($post) {
        wp_nonce_field('click_collect_branch_meta', 'click_collect_branch_meta_nonce');

        $phone = get_post_meta($post->ID, '_branch_phone', true);
        $email = get_post_meta($post->ID, '_branch_email', true);
        $capacity = get_post_meta($post->ID, '_branch_capacity', true);
        $slot_duration = get_post_meta($post->ID, '_branch_slot_duration', true);
        $status = get_post_meta($post->ID, '_branch_status', true);

        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="branch_phone"><?php esc_html_e('Phone Number', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <input type="tel" id="branch_phone" name="branch_phone" 
                           value="<?php echo esc_attr($phone); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="branch_email"><?php esc_html_e('Email Address', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <input type="email" id="branch_email" name="branch_email" 
                           value="<?php echo esc_attr($email); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="branch_capacity"><?php esc_html_e('Maximum Bookings per Slot', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <input type="number" id="branch_capacity" name="branch_capacity" 
                           value="<?php echo esc_attr($capacity); ?>" min="1" class="small-text" />
                    <p class="description"><?php esc_html_e('Maximum number of pickups allowed per time slot.', 'click-and-collect'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="branch_slot_duration"><?php esc_html_e('Slot Duration (minutes)', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <input type="number" id="branch_slot_duration" name="branch_slot_duration" 
                           value="<?php echo esc_attr($slot_duration); ?>" min="15" max="120" step="15" class="small-text" />
                    <p class="description"><?php esc_html_e('Duration of each time slot in minutes.', 'click-and-collect'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="branch_status"><?php esc_html_e('Branch Status', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <select id="branch_status" name="branch_status">
                        <option value="active" <?php selected($status, 'active'); ?>><?php esc_html_e('Active', 'click-and-collect'); ?></option>
                        <option value="inactive" <?php selected($status, 'inactive'); ?>><?php esc_html_e('Inactive', 'click-and-collect'); ?></option>
                    </select>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Branch location meta box callback
     */
    public function branch_location_callback($post) {
        $address = get_post_meta($post->ID, '_branch_address', true);
        $postal_code = get_post_meta($post->ID, '_branch_postal_code', true);
        $city = get_post_meta($post->ID, '_branch_city', true);
        $country = get_post_meta($post->ID, '_branch_country', true);
        $latitude = get_post_meta($post->ID, '_branch_latitude', true);
        $longitude = get_post_meta($post->ID, '_branch_longitude', true);

        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="branch_address"><?php esc_html_e('Address', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <textarea id="branch_address" name="branch_address" rows="3" class="large-text"><?php echo esc_textarea($address); ?></textarea>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="branch_postal_code"><?php esc_html_e('Postal Code', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <input type="text" id="branch_postal_code" name="branch_postal_code" 
                           value="<?php echo esc_attr($postal_code); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="branch_city"><?php esc_html_e('City', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <input type="text" id="branch_city" name="branch_city" 
                           value="<?php echo esc_attr($city); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="branch_country"><?php esc_html_e('Country', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <input type="text" id="branch_country" name="branch_country" 
                           value="<?php echo esc_attr($country); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="branch_coordinates"><?php esc_html_e('Coordinates', 'click-and-collect'); ?></label>
                </th>
                <td>
                    <input type="text" id="branch_latitude" name="branch_latitude" 
                           value="<?php echo esc_attr($latitude); ?>" placeholder="<?php esc_attr_e('Latitude', 'click-and-collect'); ?>" class="" />
                    <input type="text" id="branch_longitude" name="branch_longitude" 
                           value="<?php echo esc_attr($longitude); ?>" placeholder="<?php esc_attr_e('Longitude', 'click-and-collect'); ?>" class="" />
                    <button type="button" id="get_coordinates" class="button"><?php esc_html_e('Get Coordinates from Address', 'click-and-collect'); ?></button>
                    <p class="description"><?php esc_html_e('Coordinates will be automatically filled when you save the address, or you can manually enter them.', 'click-and-collect'); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Branch working hours meta box callback
     */
    public function branch_working_hours_callback($post) {
        $working_hours = get_post_meta($post->ID, '_branch_working_hours', true);
        $default_hours = get_option('click_collect_settings')['default_working_hours'] ?? array();

        if (empty($working_hours)) {
            $working_hours = $default_hours;
        }

        $days = array(
            'monday' => __('Monday', 'click-and-collect'),
            'tuesday' => __('Tuesday', 'click-and-collect'),
            'wednesday' => __('Wednesday', 'click-and-collect'),
            'thursday' => __('Thursday', 'click-and-collect'),
            'friday' => __('Friday', 'click-and-collect'),
            'saturday' => __('Saturday', 'click-and-collect'),
            'sunday' => __('Sunday', 'click-and-collect'),
        );

        ?>
        <table class="form-table">
            <?php foreach ($days as $day => $day_label): ?>
                <tr>
                    <th scope="row"><?php echo esc_html($day_label); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="branch_working_hours[<?php echo esc_attr($day); ?>][enabled]" 
                                   value="1" <?php checked($working_hours[$day]['enabled'] ?? false); ?> />
                            <?php esc_html_e('Open', 'click-and-collect'); ?>
                        </label>
                        <br>
                        <input type="time" name="branch_working_hours[<?php echo esc_attr($day); ?>][start]" 
                               value="<?php echo esc_attr($working_hours[$day]['start'] ?? '09:00'); ?>" />
                        <span><?php esc_html_e('to', 'click-and-collect'); ?></span>
                        <input type="time" name="branch_working_hours[<?php echo esc_attr($day); ?>][end]" 
                               value="<?php echo esc_attr($working_hours[$day]['end'] ?? '18:00'); ?>" />
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php
    }

    /**
     * Save branch meta data
     */
    public function save_branch_meta($post_id) {
        // Check nonce
        if (!isset($_POST['click_collect_branch_meta_nonce']) || 
            !wp_verify_nonce($_POST['click_collect_branch_meta_nonce'], 'click_collect_branch_meta')) {
            return;
        }

        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Check if this is an autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check post type
        if (get_post_type($post_id) !== 'click_collect_branch') {
            return;
        }

        // Sanitize and save meta data
        $fields = array(
            'branch_phone',
            'branch_email',
            'branch_capacity',
            'branch_slot_duration',
            'branch_status',
            'branch_address',
            'branch_postal_code',
            'branch_city',
            'branch_country',
            'branch_latitude',
            'branch_longitude'
        );

        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = sanitize_text_field($_POST[$field]);
                update_post_meta($post_id, '_' . $field, $value);
            }
        }

        // Save working hours
        if (isset($_POST['branch_working_hours'])) {
            $working_hours = array();
            foreach ($_POST['branch_working_hours'] as $day => $hours) {
                $working_hours[$day] = array(
                    'enabled' => isset($hours['enabled']) ? (bool) $hours['enabled'] : false,
                    'start' => sanitize_text_field($hours['start']),
                    'end' => sanitize_text_field($hours['end'])
                );
            }
            update_post_meta($post_id, '_branch_working_hours', $working_hours);
        }

        // Auto-fill coordinates if address is provided and coordinates are empty
        $address = get_post_meta($post_id, '_branch_address', true);
        $latitude = get_post_meta($post_id, '_branch_latitude', true);
        $longitude = get_post_meta($post_id, '_branch_longitude', true);

        if (!empty($address) && (empty($latitude) || empty($longitude))) {
            // This will be handled by the Google Maps class
            do_action('click_collect_geocode_address', $post_id, $address);
        }
    }

    /**
     * Add custom columns to branches list
     */
    public function add_branch_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['address'] = __('Address', 'click-and-collect');
        $new_columns['phone'] = __('Phone', 'click-and-collect');
        $new_columns['status'] = __('Status', 'click-and-collect');
        $new_columns['date'] = $columns['date'];

        return $new_columns;
    }

    /**
     * Display custom column content
     */
    public function display_branch_columns($column, $post_id) {
        switch ($column) {
            case 'address':
                $address = get_post_meta($post_id, '_branch_address', true);
                echo esc_html($address);
                break;
            case 'phone':
                $phone = get_post_meta($post_id, '_branch_phone', true);
                echo esc_html($phone);
                break;
            case 'status':
                $status = get_post_meta($post_id, '_branch_status', true);
                $status_class = $status === 'active' ? 'active' : 'inactive';
                echo '<span class="status-' . esc_attr($status_class) . '">' . esc_html(ucfirst($status)) . '</span>';
                break;
        }
    }
}
