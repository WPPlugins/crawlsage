<?php
/**
 * Uninstall for CrawlSage Connector.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.SchemaChange

global $wpdb;

// WordPress invokes plugin uninstall in the current site context. Keeping the
// cleanup scoped to that context avoids an unbounded network-wide operation;
// multisite network uninstall invokes this file for each site.
$delete_tables = (bool) get_option( 'crawlsage_delete_data_on_uninstall', false );

// Credentials, connection metadata, workflow state, and settings are always
// removed. Non-sensitive audit/deployment data is controlled by the setting.
$options = array(
	'crawlsage_connector_version',
	'crawlsage_connected',
	'crawlsage_site_id',
	'crawlsage_access_token',
	'crawlsage_hmac_secret',
	'crawlsage_api_base_url',
	'crawlsage_app_base_url',
	'crawlsage_connection_key',
	'crawlsage_connection_secret',
	'crawlsage_site_secret',
	'crawlsage_jwt_token',
	'crawlsage_refresh_token',
	'crawlsage_token_expires_at',
	'crawlsage_connected_at',
	'crawlsage_connected_email',
	'crawlsage_credits',
	'crawlsage_credits_last_synced_at',
	'crawlsage_plan',
	'crawlsage_last_sync_at',
	'crawlsage_last_url_discovery_at',
	'crawlsage_discovery_schema_version',
	'crawlsage_synced_hashes',
	'crawlsage_workflow_state',
	'crawlsage_workflow_updated_at',
	'crawlsage_onboarding_state',
	'crawlsage_workspace_id',
	'crawlsage_developer_mode',
	'crawlsage_log_retention_days',
	'crawlsage_log_max_rows',
	'crawlsage_delete_data_on_uninstall',
);

foreach ( $options as $option_name ) {
	delete_option( $option_name );
}

// OAuth state, replay protection, rate limiting, and plugin cache transients
// are security-sensitive and must not survive uninstall.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		'_transient_crawlsage_%',
		'_transient_timeout_crawlsage_%'
	)
);

// No CrawlSage cron event should remain after uninstall, including duplicate
// timestamps left by an interrupted activation/deactivation cycle.
foreach ( array( 'crawlsage_cleanup_logs', 'crawlsage_weekly_discovery_event' ) as $hook ) {
	while ( $timestamp = wp_next_scheduled( $hook ) ) {
		wp_unschedule_event( $timestamp, $hook );
	}
}

if ( $delete_tables ) {
	$table_names = array(
		$wpdb->prefix . 'crawlsage_logs',
		$wpdb->prefix . 'crawlsage_urls',
		$wpdb->prefix . 'crawlsage_fixes',
		$wpdb->prefix . 'crawlsage_audit_jobs',
		$wpdb->prefix . 'crawlsage_audit_results',
		$wpdb->prefix . 'crawlsage_audit_history',
		$wpdb->prefix . 'crawlsage_recommendations',
		$wpdb->prefix . 'crawlsage_deployments',
		$wpdb->prefix . 'crawlsage_automation_rules',
		$wpdb->prefix . 'crawlsage_ai_memory',
		$wpdb->prefix . 'crawlsage_discovery_cache',
	);

	foreach ( $table_names as $table_name ) {
		$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $table_name ) . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
