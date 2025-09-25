<?php
/**
 * Uninstall Click & Collect Plugin
 *
 * @package ClickAndCollect
 */

// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Check if we should keep data
$keep_data = get_option('click_collect_keep_data_on_uninstall', false);

if ($keep_data) {
    return;
}

// Remove plugin options
delete_option('click_collect_settings');
delete_option('click_collect_version');
delete_option('click_collect_db_version');
delete_option('click_collect_keep_data_on_uninstall');

// Remove user meta
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'click_collect_%'");

// Remove post meta
$wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_pickup_%'");
$wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_branch_%'");

// Remove custom tables
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}click_collect_bookings");

// Remove custom post type posts (branches)
$branches = get_posts(array(
    'post_type' => 'click_collect_branch',
    'posts_per_page' => -1,
    'post_status' => 'any'
));

foreach ($branches as $branch) {
    wp_delete_post($branch->ID, true);
}

// Clear any cached data
wp_cache_flush();

// Remove scheduled events
wp_clear_scheduled_hook('click_collect_cleanup_old_bookings');
wp_clear_scheduled_hook('click_collect_send_pickup_reminders');

// Remove rewrite rules
flush_rewrite_rules();
