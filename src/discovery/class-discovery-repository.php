<?php
/**
 * Discovery cache database storage repository.
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching
// phpcs:ignoreFile WordPress.DB.SlowDBQuery.slow_db_query_meta_value

class Discovery_Repository {

	/**
	 * Get table name.
	 *
	 * @return string
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_discovery_cache';
	}

	/**
	 * Create or update discovery cache table.
	 *
	 * @return void
	 */
	public static function create_table(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			object_type VARCHAR(50) NOT NULL,
			found_count INT NOT NULL DEFAULT 0,
			last_discovered_at DATETIME NOT NULL,
			meta_value LONGTEXT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY object_type (object_type)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	/**
	 * Set discovery count cache for an object type.
	 *
	 * @param string $object_type Object type.
	 * @param int    $count       Count of items found.
	 * @param array  $meta        Additional metadata.
	 * @return bool
	 */
	public function save_cache( string $object_type, int $count, array $meta = array() ): bool {
		global $wpdb;

		$table_name = self::table_name();
		$now        = current_time( 'mysql', true );

		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table_name} WHERE object_type = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$object_type
			)
		);

		$data = array(
			'object_type'        => $object_type,
			'found_count'        => $count,
			'last_discovered_at' => $now,
			'meta_value'         => ! empty( $meta ) ? wp_json_encode( $meta ) : null,
		);

		if ( $exists ) {
			$result = $wpdb->update(
				$table_name,
				$data,
				array( 'id' => $exists ),
				array( '%s', '%d', '%s', '%s' ),
				array( '%d' )
			);
			return false !== $result;
		}

		$result = $wpdb->insert(
			$table_name,
			$data,
			array( '%s', '%d', '%s', '%s' )
		);

		return false !== $result;
	}

	/**
	 * Get cached stats for all object types.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_all_cached_stats(): array {
		global $wpdb;

		$table_name = self::table_name();
		$results    = $wpdb->get_results( "SELECT * FROM {$table_name}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$stats = array();
		if ( is_array( $results ) ) {
			foreach ( $results as $row ) {
				$meta = array();
				if ( ! empty( $row['meta_value'] ) ) {
					$meta = json_decode( (string) $row['meta_value'], true ) ?: array();
				}

				$stats[ $row['object_type'] ] = array(
					'count'     => (int) $row['found_count'],
					'last_scan' => $row['last_discovered_at'],
					'meta'      => $meta,
				);
			}
		}

		return $stats;
	}
}
