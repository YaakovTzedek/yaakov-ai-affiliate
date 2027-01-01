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
// 1.6.0 lesson pages: the catalog options.
$yaa_ls_idx = get_option( 'yaa_ls_index', array() );
if ( is_array( $yaa_ls_idx ) && ! empty( $yaa_ls_idx['courses'] ) && is_array( $yaa_ls_idx['courses'] ) ) {
	foreach ( array_keys( $yaa_ls_idx['courses'] ) as $yaa_ls_slug ) {
		delete_option( 'yaa_ls_c_' . $yaa_ls_slug );
	}
}
foreach ( array( 'yaa_ls_index', 'yaa_ls_state', 'yaa_ls_rules', 'yaa_ls_version' ) as $yaa_ls_o ) {
	delete_option( $yaa_ls_o );
}
wp_clear_scheduled_hook( 'yaa_ls_first' );
