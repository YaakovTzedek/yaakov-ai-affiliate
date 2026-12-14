<?php
/**
 * Runs when the plugin is deleted from wp-admin. Removes the plugin's settings only.
 * The course pages are NOT deleted.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'yaa_settings' );
delete_option( 'yaa_pages_state' );
delete_option( 'yaa_sync_state' );
delete_option( 'yaa_version' );
delete_option( 'yaa_remote_courses_last' );
delete_transient( 'yaa_remote_courses' );
wp_clear_scheduled_hook( 'yaa_daily_sync' );
delete_option( 'yaa_code_backup' );
delete_option( 'yaa_sl_last_status' );
delete_site_transient( 'yaa_update_info' );
delete_option( 'yaa_menu_item_id' );
delete_option( 'yaa_menu_lock' );
delete_option( 'yaa_db_version' );
