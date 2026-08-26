<?php
/**
 * URL storage repository.
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class URL_Repository {

	/**
	 * Get URL table name.
	 *
	 * @return string
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_urls';
	}

	/**
	 * Create or update URL table.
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
			url TEXT NOT NULL,
			url_hash VARCHAR(64) NOT NULL,
			object_type VARCHAR(50) NULL,
			object_subtype VARCHAR(100) NULL,
			object_id BIGINT UNSIGNED NULL,
			source VARCHAR(100) NULL,
			editable TINYINT(1) NOT NULL DEFAULT 0,
			indexable TINYINT(1) NOT NULL DEFAULT 1,
			seo_adapter VARCHAR(100) NULL,
			last_seen_at DATETIME NOT NULL,
			last_synced_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY url_hash (url_hash),
			KEY object_type (object_type),
			KEY object_subtype (object_subtype),
			KEY object_id (object_id),
			KEY editable (editable),
			KEY indexable (indexable)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	/**
	 * Insert or update a URL row.
	 *
	 * @param array $item URL data.
	 * @return void
	 */
	public function upsert_url( array $item ): void {
		global $wpdb;

		$url = isset( $item['url'] ) ? esc_url_raw( (string) $item['url'] ) : '';
		if ( '' === $url ) {
			return;
		}

		$url_hash = hash( 'sha256', $url );
		$now      = current_time( 'mysql', true );

		$data = array(
			'url'            => $url,
			'url_hash'       => $url_hash,
			'object_type'    => isset( $item['object_type'] ) ? sanitize_text_field( (string) $item['object_type'] ) : '',
			'object_subtype' => isset( $item['object_subtype'] ) ? sanitize_text_field( (string) $item['object_subtype'] ) : '',
			'object_id'      => isset( $item['object_id'] ) ? absint( $item['object_id'] ) : null,
			'source'         => isset( $item['source'] ) ? sanitize_text_field( (string) $item['source'] ) : 'discovery',
			'editable'       => ! empty( $item['editable'] ) ? 1 : 0,
			'indexable'      => array_key_exists( 'indexable', $item ) ? ( ! empty( $item['indexable'] ) ? 1 : 0 ) : 1,
			'seo_adapter'    => isset( $item['seo_adapter'] ) ? sanitize_text_field( (string) $item['seo_adapter'] ) : null,
			'last_seen_at'   => $now,
			'updated_at'     => $now,
		);

		$data['created_at'] = $now;

		$table_name = self::table_name();
		$sql        = $wpdb->prepare(
			"INSERT INTO {$table_name}
			(url, url_hash, object_type, object_subtype, object_id, source, editable, indexable, seo_adapter, last_seen_at, updated_at, created_at)
			VALUES (%s, %s, %s, %s, %d, %s, %d, %d, %s, %s, %s, %s)
			ON DUPLICATE KEY UPDATE
				url = VALUES(url),
				object_type = VALUES(object_type),
				object_subtype = VALUES(object_subtype),
				object_id = VALUES(object_id),
				source = VALUES(source),
				editable = VALUES(editable),
				indexable = VALUES(indexable),
				seo_adapter = VALUES(seo_adapter),
				last_seen_at = VALUES(last_seen_at),
				updated_at = VALUES(updated_at)",
			$data['url'],
			$data['url_hash'],
			$data['object_type'],
			$data['object_subtype'],
			(int) $data['object_id'],
			$data['source'],
			(int) $data['editable'],
			(int) $data['indexable'],
			(string) $data['seo_adapter'],
			$data['last_seen_at'],
			$data['updated_at'],
			$data['created_at']
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( $sql );
	}

	/**
	 * Count discovered URLs.
	 *
	 * @return int
	 */
	public function count_urls(): int {
		global $wpdb;
		$count = $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table_name() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $count;
	}

	/**
	 * Get discovered URLs.
	 *
	 * @param int $limit Max rows.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_urls( int $limit = 500 ): array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, url, url_hash, object_type, object_subtype, object_id, source, editable, indexable, seo_adapter, last_seen_at, last_synced_at, created_at, updated_at FROM ' . self::table_name() . ' ORDER BY id DESC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$limit
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		foreach ( $rows as $index => $row ) {
			$rows[ $index ]['id']        = (int) $row['id'];
			$rows[ $index ]['object_id'] = null === $row['object_id'] ? null : (int) $row['object_id'];
			$rows[ $index ]['editable']  = (bool) $row['editable'];
			$rows[ $index ]['indexable'] = (bool) $row['indexable'];
		}

		return $rows;
	}
}
