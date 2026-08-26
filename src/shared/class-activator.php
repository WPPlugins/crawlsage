<?php
/**
 * Activation tasks for CrawlSage Connector.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage activator component.
 */
class Activator {

	/**
	 * Runs on plugin activation.
	 *
	 * @return void
	 */
	public static function activate(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table_name      = \CrawlSage\Shared\Logger::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_type VARCHAR(100) NOT NULL,
			message TEXT NULL,
			context LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY event_type (event_type),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql );
		\CrawlSage\Discovery\URL_Repository::create_table();
		\CrawlSage\Deployment\Fix_Repository::create_table();
		\CrawlSage\Discovery\Discovery_Repository::create_table();
		\CrawlSage\Audit\Audit_Repository::create_table();
		if ( ! \CrawlSage\Audit\Audit_Repository::ensure_recommendations_schema() ) {
			\CrawlSage\Shared\Logger::log( 'schema_activation_warning', 'Recommendations schema repair returned false.' );
		}
		\CrawlSage\Shared\Logger::schedule_cleanup_event();

		$default_api_base_url = \CrawlSage\API\Client::is_local_environment()
			? \CrawlSage\API\Client::LOCAL_API_BASE_URL
			: \CrawlSage\API\Client::DEFAULT_API_BASE_URL;
		if ( defined( 'CRAWLSAGE_API_BASE_URL' ) ) {
			$config_api_base_url = \CrawlSage\API\Client::normalize_api_base_url_value( (string) CRAWLSAGE_API_BASE_URL );
			if ( '' !== $config_api_base_url ) {
				$default_api_base_url = $config_api_base_url;
			}
		}

		update_option( 'crawlsage_db_schema_version', \CrawlSage\Audit\Audit_Repository::SCHEMA_VERSION );
		update_option( 'crawlsage_connector_version', CRAWLSAGE_VERSION );
		add_option( 'crawlsage_api_base_url', $default_api_base_url );

		$default_app_base_url = \CrawlSage\API\Client::is_local_environment()
			? \CrawlSage\API\Client::LOCAL_APP_BASE_URL
			: \CrawlSage\API\Client::DEFAULT_APP_BASE_URL;
		if ( defined( 'CRAWLSAGE_APP_BASE_URL' ) ) {
			$config_app_base_url = \CrawlSage\API\Client::normalize_api_base_url_value( (string) CRAWLSAGE_APP_BASE_URL );
			if ( '' !== $config_app_base_url ) {
				$default_app_base_url = $config_app_base_url;
			}
		}

		add_option( 'crawlsage_app_base_url', $default_app_base_url );
		add_option( 'crawlsage_connected', false );
		add_option( 'crawlsage_site_id', '' );
		add_option( 'crawlsage_jwt_token', '', '', 'no' );
		add_option( 'crawlsage_refresh_token', '', '', 'no' );
		add_option( 'crawlsage_token_expires_at', 0, '', 'no' );
		add_option( 'crawlsage_connected_at', '' );
		add_option( 'crawlsage_last_sync_at', '' );
		add_option( 'crawlsage_last_url_discovery_at', '' );
		add_option( 'crawlsage_log_retention_days', 30 );
		add_option( 'crawlsage_log_max_rows', 50000 );
		add_option( 'crawlsage_delete_data_on_uninstall', false );
		\CrawlSage\Shared\Token_Vault::ensure_non_autoloaded_options();
	}
}
