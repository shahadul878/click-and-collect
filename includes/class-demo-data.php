<?php
/**
 * Demo Data Management Class
 *
 * @package ClickAndCollect
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Demo Data Management Class
 */
class ClickAndCollect_Demo_Data {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'handle_demo_data_actions'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=click_collect_branch',
            __('Demo Data', 'click-and-collect'),
            __('Demo Data', 'click-and-collect'),
            'manage_options',
            'click-collect-demo-data',
            array($this, 'demo_data_page')
        );
    }

    /**
     * Handle demo data actions
     */
    public function handle_demo_data_actions() {
        if (!isset($_POST['click_collect_demo_action']) || !wp_verify_nonce($_POST['_wpnonce'], 'click_collect_demo_action')) {
            return;
        }

        $action = sanitize_text_field($_POST['click_collect_demo_action']);

        if ($action === 'create_demo_branches') {
            $this->create_demo_branches();
        } elseif ($action === 'delete_demo_branches') {
            $this->delete_demo_branches();
        }
    }

    /**
     * Demo data admin page
     */
    public function demo_data_page() {
        $branch_count = wp_count_posts('click_collect_branch');
        $total_branches = $branch_count->publish;
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Click & Collect Demo Data', 'click-and-collect'); ?></h1>
            
            <div class="notice notice-info">
                <p><?php esc_html_e('Use this page to create demo branches for testing the Click & Collect functionality.', 'click-and-collect'); ?></p>
            </div>

            <div class="card">
                <h2><?php esc_html_e('Current Status', 'click-and-collect'); ?></h2>
                <p><strong><?php esc_html_e('Total Branches:', 'click-and-collect'); ?></strong> <?php echo $total_branches; ?></p>
            </div>

            <div class="card">
                <h2><?php esc_html_e('Create Demo Branches', 'click-and-collect'); ?></h2>
                <p><?php esc_html_e('This will create 20 demo branches with realistic data across the UK and Ireland.', 'click-and-collect'); ?></p>
                
                <form method="post" style="display: inline;">
                    <?php wp_nonce_field('click_collect_demo_action'); ?>
                    <input type="hidden" name="click_collect_demo_action" value="create_demo_branches">
                    <input type="submit" class="button button-primary" value="<?php esc_attr_e('Create 20 Demo Branches', 'click-and-collect'); ?>" onclick="return confirm('<?php echo esc_js(__('This will create 20 demo branches. Continue?', 'click-and-collect')); ?>')">
                </form>
            </div>

            <div class="card">
                <h2><?php esc_html_e('Delete Demo Branches', 'click-and-collect'); ?></h2>
                <p><?php esc_html_e('This will delete all branches that contain "Demo" in their content. Use with caution!', 'click-and-collect'); ?></p>
                
                <form method="post" style="display: inline;">
                    <?php wp_nonce_field('click_collect_demo_action'); ?>
                    <input type="hidden" name="click_collect_demo_action" value="delete_demo_branches">
                    <input type="submit" class="button button-secondary" value="<?php esc_attr_e('Delete Demo Branches', 'click-and-collect'); ?>" onclick="return confirm('<?php echo esc_js(__('This will delete all demo branches. This action cannot be undone!', 'click-and-collect')); ?>')">
                </form>
            </div>
        </div>
        <?php
    }

    /**
     * Create demo branches
     */
    private function create_demo_branches() {
        $demo_branches = array(
            array(
                'name' => 'Central London Branch',
                'address' => '123 Oxford Street, London W1C 1DE',
                'phone' => '020 7123 4567',
                'postal_code' => 'W1C 1DE',
                'city' => 'London',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'sunday' => array('enabled' => true, 'start' => '11:00', 'end' => '17:00')
                ),
                'latitude' => '51.5154',
                'longitude' => '-0.1419'
            ),
            array(
                'name' => 'West End Collection Point',
                'address' => '456 Regent Street, London W1B 4AF',
                'phone' => '020 7234 5678',
                'postal_code' => 'W1B 4AF',
                'city' => 'London',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'tuesday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'wednesday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'thursday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'friday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'sunday' => array('enabled' => true, 'start' => '12:00', 'end' => '18:00')
                ),
                'latitude' => '51.5084',
                'longitude' => '-0.1406'
            ),
            array(
                'name' => 'East London Express',
                'address' => '789 Commercial Road, London E1 4HY',
                'phone' => '020 7345 6789',
                'postal_code' => 'E1 4HY',
                'city' => 'London',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'tuesday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'wednesday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'thursday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'friday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'saturday' => array('enabled' => true, 'start' => '09:00', 'end' => '17:00'),
                    'sunday' => array('enabled' => false, 'start' => '', 'end' => '')
                ),
                'latitude' => '51.5154',
                'longitude' => '-0.0589'
            ),
            array(
                'name' => 'City of London Plaza',
                'address' => '321 Cheapside, London EC2V 6DT',
                'phone' => '020 7456 7890',
                'postal_code' => 'EC2V 6DT',
                'city' => 'London',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '19:00'),
                    'sunday' => array('enabled' => true, 'start' => '10:00', 'end' => '19:00')
                ),
                'latitude' => '51.5154',
                'longitude' => '-0.0926'
            ),
            array(
                'name' => 'Southwark Collection Hub',
                'address' => '654 Borough High Street, London SE1 9AH',
                'phone' => '020 7567 8901',
                'postal_code' => 'SE1 9AH',
                'city' => 'London',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'saturday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'sunday' => array('enabled' => true, 'start' => '11:00', 'end' => '18:00')
                ),
                'latitude' => '51.5014',
                'longitude' => '-0.0941'
            ),
            array(
                'name' => 'Manchester Central',
                'address' => '987 Deansgate, Manchester M3 2BW',
                'phone' => '0161 456 7890',
                'postal_code' => 'M3 2BW',
                'city' => 'Manchester',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '10:00', 'end' => '21:00'),
                    'tuesday' => array('enabled' => true, 'start' => '10:00', 'end' => '21:00'),
                    'wednesday' => array('enabled' => true, 'start' => '10:00', 'end' => '21:00'),
                    'thursday' => array('enabled' => true, 'start' => '10:00', 'end' => '21:00'),
                    'friday' => array('enabled' => true, 'start' => '10:00', 'end' => '21:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '21:00'),
                    'sunday' => array('enabled' => true, 'start' => '10:00', 'end' => '21:00')
                ),
                'latitude' => '53.4808',
                'longitude' => '-2.2426'
            ),
            array(
                'name' => 'Birmingham Bull Ring',
                'address' => '147 Bull Street, Birmingham B4 6AD',
                'phone' => '0121 345 6789',
                'postal_code' => 'B4 6AD',
                'city' => 'Birmingham',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'sunday' => array('enabled' => true, 'start' => '12:00', 'end' => '17:00')
                ),
                'latitude' => '52.4862',
                'longitude' => '-1.8904'
            ),
            array(
                'name' => 'Leeds Trinity Centre',
                'address' => '258 Briggate, Leeds LS1 6HD',
                'phone' => '0113 234 5678',
                'postal_code' => 'LS1 6HD',
                'city' => 'Leeds',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'tuesday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'wednesday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'thursday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'friday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'sunday' => array('enabled' => true, 'start' => '11:00', 'end' => '17:00')
                ),
                'latitude' => '53.8008',
                'longitude' => '-1.5491'
            ),
            array(
                'name' => 'Glasgow Buchanan Street',
                'address' => '369 Buchanan Street, Glasgow G1 3HL',
                'phone' => '0141 567 8901',
                'postal_code' => 'G1 3HL',
                'city' => 'Glasgow',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '08:00', 'end' => '19:00'),
                    'tuesday' => array('enabled' => true, 'start' => '08:00', 'end' => '19:00'),
                    'wednesday' => array('enabled' => true, 'start' => '08:00', 'end' => '19:00'),
                    'thursday' => array('enabled' => true, 'start' => '08:00', 'end' => '19:00'),
                    'friday' => array('enabled' => true, 'start' => '08:00', 'end' => '19:00'),
                    'saturday' => array('enabled' => true, 'start' => '09:00', 'end' => '18:00'),
                    'sunday' => array('enabled' => true, 'start' => '10:00', 'end' => '17:00')
                ),
                'latitude' => '55.8642',
                'longitude' => '-4.2518'
            ),
            array(
                'name' => 'Edinburgh Princes Street',
                'address' => '741 Princes Street, Edinburgh EH2 2ER',
                'phone' => '0131 678 9012',
                'postal_code' => 'EH2 2ER',
                'city' => 'Edinburgh',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'saturday' => array('enabled' => true, 'start' => '09:00', 'end' => '20:00'),
                    'sunday' => array('enabled' => true, 'start' => '11:00', 'end' => '18:00')
                ),
                'latitude' => '55.9533',
                'longitude' => '-3.1883'
            ),
            array(
                'name' => 'Liverpool One',
                'address' => '852 Lord Street, Liverpool L2 1TL',
                'phone' => '0151 789 0123',
                'postal_code' => 'L2 1TL',
                'city' => 'Liverpool',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '10:00', 'end' => '19:00'),
                    'tuesday' => array('enabled' => true, 'start' => '10:00', 'end' => '19:00'),
                    'wednesday' => array('enabled' => true, 'start' => '10:00', 'end' => '19:00'),
                    'thursday' => array('enabled' => true, 'start' => '10:00', 'end' => '19:00'),
                    'friday' => array('enabled' => true, 'start' => '10:00', 'end' => '19:00'),
                    'saturday' => array('enabled' => true, 'start' => '11:00', 'end' => '18:00'),
                    'sunday' => array('enabled' => true, 'start' => '12:00', 'end' => '17:00')
                ),
                'latitude' => '53.4084',
                'longitude' => '-2.9916'
            ),
            array(
                'name' => 'Bristol Cabot Circus',
                'address' => '963 Cabot Circus, Bristol BS1 3BD',
                'phone' => '0117 890 1234',
                'postal_code' => 'BS1 3BD',
                'city' => 'Bristol',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'tuesday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'wednesday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'thursday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'friday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'sunday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00')
                ),
                'latitude' => '51.4545',
                'longitude' => '-2.5879'
            ),
            array(
                'name' => 'Newcastle Eldon Square',
                'address' => '174 Percy Street, Newcastle NE1 7RU',
                'phone' => '0191 901 2345',
                'postal_code' => 'NE1 7RU',
                'city' => 'Newcastle',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '11:00', 'end' => '20:00'),
                    'tuesday' => array('enabled' => true, 'start' => '11:00', 'end' => '20:00'),
                    'wednesday' => array('enabled' => true, 'start' => '11:00', 'end' => '20:00'),
                    'thursday' => array('enabled' => true, 'start' => '11:00', 'end' => '20:00'),
                    'friday' => array('enabled' => true, 'start' => '11:00', 'end' => '20:00'),
                    'saturday' => array('enabled' => true, 'start' => '11:00', 'end' => '20:00'),
                    'sunday' => array('enabled' => true, 'start' => '12:00', 'end' => '19:00')
                ),
                'latitude' => '54.9783',
                'longitude' => '-1.6178'
            ),
            array(
                'name' => 'Sheffield Meadowhall',
                'address' => '285 Meadowhall Way, Sheffield S9 1EA',
                'phone' => '0114 012 3456',
                'postal_code' => 'S9 1EA',
                'city' => 'Sheffield',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'tuesday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'wednesday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'thursday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'friday' => array('enabled' => true, 'start' => '08:00', 'end' => '18:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '17:00'),
                    'sunday' => array('enabled' => false, 'start' => '', 'end' => '')
                ),
                'latitude' => '53.3811',
                'longitude' => '-1.4701'
            ),
            array(
                'name' => 'Nottingham Victoria Centre',
                'address' => '396 Milton Street, Nottingham NG1 3EA',
                'phone' => '0115 123 4567',
                'postal_code' => 'NG1 3EA',
                'city' => 'Nottingham',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '07:00', 'end' => '18:00'),
                    'tuesday' => array('enabled' => true, 'start' => '07:00', 'end' => '18:00'),
                    'wednesday' => array('enabled' => true, 'start' => '07:00', 'end' => '18:00'),
                    'thursday' => array('enabled' => true, 'start' => '07:00', 'end' => '18:00'),
                    'friday' => array('enabled' => true, 'start' => '07:00', 'end' => '18:00'),
                    'saturday' => array('enabled' => true, 'start' => '09:00', 'end' => '16:00'),
                    'sunday' => array('enabled' => false, 'start' => '', 'end' => '')
                ),
                'latitude' => '52.9548',
                'longitude' => '-1.1581'
            ),
            array(
                'name' => 'Leicester Highcross',
                'address' => '507 Highcross Street, Leicester LE1 4SD',
                'phone' => '0116 234 5678',
                'postal_code' => 'LE1 4SD',
                'city' => 'Leicester',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'saturday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'sunday' => array('enabled' => true, 'start' => '11:00', 'end' => '18:00')
                ),
                'latitude' => '52.6369',
                'longitude' => '-1.1398'
            ),
            array(
                'name' => 'Cardiff Queen Street',
                'address' => '618 Queen Street, Cardiff CF10 2BY',
                'phone' => '029 345 6789',
                'postal_code' => 'CF10 2BY',
                'city' => 'Cardiff',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'sunday' => array('enabled' => true, 'start' => '12:00', 'end' => '17:00')
                ),
                'latitude' => '51.4816',
                'longitude' => '-3.1791'
            ),
            array(
                'name' => 'Belfast City Centre',
                'address' => '729 Royal Avenue, Belfast BT1 1DD',
                'phone' => '028 456 7890',
                'postal_code' => 'BT1 1DD',
                'city' => 'Belfast',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'tuesday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'wednesday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'thursday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'friday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00'),
                    'sunday' => array('enabled' => true, 'start' => '10:00', 'end' => '20:00')
                ),
                'latitude' => '54.5973',
                'longitude' => '-5.9301'
            ),
            array(
                'name' => 'Dublin Temple Bar',
                'address' => '830 Temple Bar, Dublin D02 H308',
                'phone' => '+353 1 567 8901',
                'postal_code' => 'D02 H308',
                'city' => 'Dublin',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'saturday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00'),
                    'sunday' => array('enabled' => true, 'start' => '11:00', 'end' => '17:00')
                ),
                'latitude' => '53.3459',
                'longitude' => '-6.2607'
            ),
            array(
                'name' => 'Cork Patrick Street',
                'address' => '941 Patrick Street, Cork T12 V5H6',
                'phone' => '+353 21 678 9012',
                'postal_code' => 'T12 V5H6',
                'city' => 'Cork',
                'working_hours' => array(
                    'monday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'tuesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'wednesday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'thursday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'friday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'saturday' => array('enabled' => true, 'start' => '09:00', 'end' => '19:00'),
                    'sunday' => array('enabled' => true, 'start' => '10:00', 'end' => '18:00')
                ),
                'latitude' => '51.8985',
                'longitude' => '-8.4756'
            )
        );

        $created_count = 0;
        $skipped_count = 0;

        foreach ($demo_branches as $branch_data) {
            // Check if branch already exists
            $existing_posts = get_posts(array(
                'post_type' => 'click_collect_branch',
                'post_status' => 'publish',
                'numberposts' => 1,
                'meta_query' => array(
                    array(
                        'key' => '_branch_address',
                        'value' => $branch_data['address'],
                        'compare' => '='
                    )
                )
            ));

            if (!empty($existing_posts)) {
                $skipped_count++;
                continue;
            }

            // Create the branch post
            $post_data = array(
                'post_title' => $branch_data['name'],
                'post_content' => 'Demo branch for Click & Collect plugin',
                'post_status' => 'publish',
                'post_type' => 'click_collect_branch',
                'post_author' => get_current_user_id()
            );

            $post_id = wp_insert_post($post_data);

            if ($post_id && !is_wp_error($post_id)) {
                // Add custom meta fields
                update_post_meta($post_id, '_branch_address', $branch_data['address']);
                update_post_meta($post_id, '_branch_phone', $branch_data['phone']);
                update_post_meta($post_id, '_branch_latitude', $branch_data['latitude']);
                update_post_meta($post_id, '_branch_longitude', $branch_data['longitude']);
                update_post_meta($post_id, '_branch_capacity', '50'); // Default capacity
                update_post_meta($post_id, '_branch_status', 'active');
                
                // Save postal code and city
                if (isset($branch_data['postal_code'])) {
                    update_post_meta($post_id, '_branch_postal_code', $branch_data['postal_code']);
                }
                if (isset($branch_data['city'])) {
                    update_post_meta($post_id, '_branch_city', $branch_data['city']);
                }
                
                // Save working hours in the correct format
                if (isset($branch_data['working_hours'])) {
                    update_post_meta($post_id, '_branch_working_hours', $branch_data['working_hours']);
                }

                $created_count++;
            }
        }

        // Set admin notice
        if ($created_count > 0) {
            add_action('admin_notices', function() use ($created_count, $skipped_count) {
                echo '<div class="notice notice-success is-dismissible">';
                echo '<p>' . sprintf(__('Successfully created %d demo branches. Skipped %d existing branches.', 'click-and-collect'), $created_count, $skipped_count) . '</p>';
                echo '</div>';
            });
        } else {
            add_action('admin_notices', function() use ($skipped_count) {
                echo '<div class="notice notice-warning is-dismissible">';
                echo '<p>' . sprintf(__('All demo branches already exist. Skipped %d branches.', 'click-and-collect'), $skipped_count) . '</p>';
                echo '</div>';
            });
        }
    }

    /**
     * Delete demo branches
     */
    private function delete_demo_branches() {
        $demo_posts = get_posts(array(
            'post_type' => 'click_collect_branch',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => 'post_content',
                    'value' => 'Demo branch for Click & Collect plugin',
                    'compare' => 'LIKE'
                )
            )
        ));

        $deleted_count = 0;
        foreach ($demo_posts as $post) {
            if (wp_delete_post($post->ID, true)) {
                $deleted_count++;
            }
        }

        // Set admin notice
        add_action('admin_notices', function() use ($deleted_count) {
            echo '<div class="notice notice-success is-dismissible">';
            echo '<p>' . sprintf(__('Successfully deleted %d demo branches.', 'click-and-collect'), $deleted_count) . '</p>';
            echo '</div>';
        });
    }
}
