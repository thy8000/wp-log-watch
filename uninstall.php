<?php
/**
 * Uninstall handler for Thunay Audit Trail Monitor.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}thunay_audit_trail_logs" );

delete_option( 'thunay_audit_trail_db_version' );
delete_option( 'thunay_audit_trail_retention_days' );
delete_option( 'thunay_audit_trail_registered_post_types' );
delete_option( 'thunay_audit_trail_registered_taxonomies' );

wp_clear_scheduled_hook( 'thunay_audit_trail_retention' );

$thunay_audit_trail_role_names = array_keys( wp_roles()->roles );

foreach ( $thunay_audit_trail_role_names as $thunay_audit_trail_role_name ) {
	$thunay_audit_trail_role = get_role( (string) $thunay_audit_trail_role_name );

	if ( $thunay_audit_trail_role instanceof WP_Role ) {
		$thunay_audit_trail_role->remove_cap( 'view_thunay_audit_trail_logs' );
		$thunay_audit_trail_role->remove_cap( 'manage_thunay_audit_trail_settings' );
	}
}
