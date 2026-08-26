<?php
/**
 * Discovery count caching helper.
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class Discovery_Cache {

	/**
	 * Get cached stats, or trigger discovery scan if empty.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_stats(): array {
		$repo  = new \CrawlSage\Discovery\Discovery_Repository();
		$stats = $repo->get_all_cached_stats();

		// Rebuild once when the discovery schema changes so newly supported
		// SEO-editable scopes (authors, CPTs, taxonomies) appear immediately.
		$schema_version = (int) get_option( 'crawlsage_discovery_schema_version', 0 );
		if ( empty( $stats ) || $schema_version < 2 ) {
			$service = new \CrawlSage\Discovery\Discovery_Service();
			$service->run_discovery();
			$stats = $repo->get_all_cached_stats();
		}

		return $stats;
	}

	/**
	 * Invalidate discovery counts cache forcing a refresh.
	 *
	 * @return void
	 */
	public function invalidate(): void {
		global $wpdb;
		$table_name = \CrawlSage\Discovery\Discovery_Repository::table_name();
		$wpdb->query( "TRUNCATE TABLE {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
