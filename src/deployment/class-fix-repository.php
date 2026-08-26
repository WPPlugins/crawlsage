<?php
/**
 * Fix repository.
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class Fix_Repository {

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_fixes';
	}

	/**
	 * Create or update table.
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
			fix_id VARCHAR(100) NOT NULL,
			issue_id VARCHAR(100) NULL,
			url TEXT NULL,
			url_hash VARCHAR(64) NULL,
			target_type VARCHAR(50) NOT NULL,
			target_subtype VARCHAR(100) NULL,
			target_id BIGINT UNSIGNED NULL,
			fix_type VARCHAR(100) NOT NULL,
			field_name VARCHAR(100) NULL,
			adapter VARCHAR(100) NULL,
			before_value LONGTEXT NULL,
			after_value LONGTEXT NULL,
			status VARCHAR(50) NOT NULL,
			error_message TEXT NULL,
			rollback_data LONGTEXT NULL,
			applied_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY fix_id (fix_id),
			KEY url_hash (url_hash),
			KEY status (status),
			KEY target_lookup (target_type, target_id)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	/**
	 * Find row by fix_id.
	 *
	 * @param string $fix_id Fix ID.
	 * @return array<string,mixed>|null
	 */
	public function find_by_fix_id( string $fix_id ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE fix_id = %s LIMIT 1', $fix_id ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Find most recent row by issue_id.
	 *
	 * @param string $issue_id Issue ID.
	 * @return array<string,mixed>|null
	 */
	public function find_latest_by_issue_id( string $issue_id ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table_name() . ' WHERE issue_id = %s ORDER BY id DESC LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$issue_id
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Find most recent row by applied_change_id stored in rollback_data JSON.
	 *
	 * @param string $applied_change_id Applied change ID.
	 * @return array<string,mixed>|null
	 */
	public function find_latest_by_applied_change_id( string $applied_change_id ): ?array {
		global $wpdb;

		$escaped_like = '%' . $wpdb->esc_like( '\"applied_change_id\":\"' . $applied_change_id . '\"' ) . '%';
		$row          = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table_name() . ' WHERE rollback_data LIKE %s ORDER BY id DESC LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$escaped_like
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Find the EARLIEST fix record for a specific post target + fix_type.
	 * Used during rollback to retrieve the true original pre-fix value even if
	 * the same fix was applied multiple times (each re-apply would overwrite
	 * before_value with the previous AI value, masking the true original).
	 *
	 * @param int    $target_id Post/term/attachment ID.
	 * @param string $fix_type  Fix type (meta_description, meta_title, etc.).
	 * @return array<string,mixed>|null
	 */
	public function find_earliest_by_target( int $target_id, string $fix_type ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table_name() . ' WHERE target_id = %d AND fix_type = %s ORDER BY id ASC LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$target_id,
				$fix_type
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Insert fix row.
	 *
	 * @param array $data Row data.
	 * @return int
	 */
	public function insert_fix( array $data ): int {
		global $wpdb;
		$wpdb->insert(
			self::table_name(),
			$data,
			array(
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%d',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Update fix row by fix_id.
	 *
	 * @param string $fix_id Fix ID.
	 * @param array  $data Update data.
	 * @return void
	 */
	public function update_fix_by_id( string $fix_id, array $data ): void {
		global $wpdb;

		$formats = array();
		foreach ( array_keys( $data ) as $key ) {
			if ( in_array( $key, array( 'target_id' ), true ) ) {
				$formats[] = '%d';
			} else {
				$formats[] = '%s';
			}
		}

		$wpdb->update(
			self::table_name(),
			$data,
			array( 'fix_id' => $fix_id ),
			$formats,
			array( '%s' )
		);
	}

	/**
	 * Compare-and-set a fix status for rollback/deployment concurrency control.
	 *
	 * @param string $fix_id Fix ID.
	 * @param string $from   Expected current status.
	 * @param string $to     New status.
	 * @return bool
	 */
	public function transition_status( string $fix_id, string $from, string $to ): bool {
		global $wpdb;
		$result = $wpdb->update(
			self::table_name(),
			array(
				'status'     => sanitize_key( $to ),
				'updated_at' => current_time( 'mysql', true ),
			),
			array(
				'fix_id' => $fix_id,
				'status' => sanitize_key( $from ),
			),
			array( '%s', '%s' ),
			array( '%s', '%s' )
		);
		return 1 === (int) $result;
	}

	/** Atomically claim a fix id for processing. */
	public function claim_processing( array $input ): bool {
		global $wpdb;
		$fix_id = sanitize_text_field( (string) ( $input['fix_id'] ?? '' ) );
		if ( '' === $fix_id ) {
			return true;
		}
		$existing = $this->find_by_fix_id( $fix_id );
		if ( is_array( $existing ) ) {
			$existing_status = (string) $existing['status'];
			if ( 'failed' === $existing_status ) {
				return $this->transition_status( $fix_id, 'failed', 'processing' );
			}
			// Allow re-applying a previously rolled-back or already-applied fix.
			// This resets the row so execute() can capture a fresh before_value
			// and correctly record the true current state before the new deploy.
			if ( in_array( $existing_status, array( 'rolled_back', 'applied' ), true ) ) {
				return $this->transition_status( $fix_id, $existing_status, 'processing' );
			}
			return false;
		}
		$now    = current_time( 'mysql', true );
		$result = $wpdb->insert(
			self::table_name(),
			array(
				'fix_id'         => $fix_id,
				'issue_id'       => sanitize_text_field( (string) ( $input['issue_id'] ?? '' ) ),
				'url'            => esc_url_raw( (string) ( $input['url'] ?? '' ) ),
				'target_type'    => sanitize_key( (string) ( $input['target_type'] ?? '' ) ),
				'target_subtype' => sanitize_key( (string) ( $input['target_subtype'] ?? '' ) ),
				'target_id'      => absint( $input['target_id'] ?? 0 ),
				'fix_type'       => sanitize_key( (string) ( $input['fix_type'] ?? '' ) ),
				'field_name'     => sanitize_key( (string) ( $input['field'] ?? '' ) ),
				'status'         => 'processing',
				'created_at'     => $now,
				'updated_at'     => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
		);
		return 1 === (int) $result;
	}

	/**
	 * Count applied fixes.
	 *
	 * @return int
	 */
	public function count_applied(): int {
		global $wpdb;
		$count = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table_name() . ' WHERE status = %s', 'applied' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $count;
	}

	/**
	 * Count failed fixes.
	 *
	 * @return int
	 */
	public function count_failed(): int {
		global $wpdb;
		$count = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table_name() . ' WHERE status = %s', 'failed' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $count;
	}

	/**
	 * Last applied timestamp.
	 *
	 * @return string
	 */
	public function last_applied_at(): string {
		global $wpdb;
		$value = $wpdb->get_var( $wpdb->prepare( 'SELECT applied_at FROM ' . self::table_name() . ' WHERE status = %s ORDER BY applied_at DESC LIMIT 1', 'applied' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return sanitize_text_field( (string) $value );
	}

	/**
	 * Get latest fix logs for admin.
	 *
	 * @param int $limit Limit rows.
	 * @return array<int,array<string,mixed>>
	 */
	public function get_recent( int $limit = 100 ): array {
		global $wpdb;
		self::create_table();
		$table = self::table_name();
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, fix_id, url, target_type, target_subtype, target_id, fix_type, adapter, status, applied_at, created_at, error_message, before_value, after_value, rollback_data FROM {$table} ORDER BY id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}
}
