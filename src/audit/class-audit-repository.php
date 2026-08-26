<?php
/**
 * Audit database repository.
 */

namespace CrawlSage\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.SchemaChange

class Audit_Repository {

	/** Current database schema version for audit tables. */
	public const SCHEMA_VERSION = '1.0.3';

	/**
	 * Get audit jobs table name.
	 *
	 * @return string
	 */
	public static function jobs_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_audit_jobs';
	}

	/**
	 * Get audit results table name.
	 *
	 * @return string
	 */
	public static function results_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_audit_results';
	}

	/**
	 * Get audit history table name.
	 *
	 * @return string
	 */
	public static function history_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_audit_history';
	}

	/**
	 * Create or update audit tables.
	 *
	 * @return void
	 */
	public static function create_table(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$jobs_table      = self::jobs_table();
		$results_table   = self::results_table();
		$history_table   = self::history_table();

		// 1. Audit Jobs Table
		$sql_jobs = "CREATE TABLE {$jobs_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			job_id VARCHAR(64) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'queued',
			target_type VARCHAR(50) NOT NULL,
			total_items INT NOT NULL DEFAULT 0,
			processed_items INT NOT NULL DEFAULT 0,
			current_item_url TEXT NULL,
			current_step VARCHAR(100) NULL,
			log_messages LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY job_id (job_id),
			KEY status (status),
			KEY status_id (status, id)
		) {$charset_collate};";

		dbDelta( $sql_jobs );

		// 2. Audit Results Table
		$sql_results = "CREATE TABLE {$results_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			job_id VARCHAR(64) NOT NULL,
			url TEXT NOT NULL,
			url_hash VARCHAR(64) NOT NULL,
			object_type VARCHAR(50) NULL,
			object_id BIGINT UNSIGNED NULL,
			seo_score INT NULL,
			audit_meta LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY url_hash (url_hash),
			KEY job_id (job_id),
			KEY object_type (object_type),
			KEY object_id (object_id)
		) {$charset_collate};";

		dbDelta( $sql_results );

		// 3. Audit History Table
		$sql_history = "CREATE TABLE {$history_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			job_id VARCHAR(64) NOT NULL,
			target_type VARCHAR(50) NOT NULL,
			status VARCHAR(20) NOT NULL,
			total_items INT NOT NULL DEFAULT 0,
			duration_seconds INT NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY job_id (job_id)
		) {$charset_collate};";

		dbDelta( $sql_history );

		// 4. Recommendations Table
		$recommendations_table = self::recommendations_table();
		$sql_recs              = "CREATE TABLE {$recommendations_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			recommendation_id VARCHAR(64) NOT NULL,
			job_id VARCHAR(64) NOT NULL DEFAULT '',
			content_type VARCHAR(50) NOT NULL,
			content_id BIGINT UNSIGNED NOT NULL,
			issue_type VARCHAR(50) NOT NULL,
			severity VARCHAR(20) NOT NULL,
			current_value LONGTEXT NULL,
			suggested_value LONGTEXT NULL,
			ai_reasoning TEXT NULL,
			confidence_score INT NOT NULL DEFAULT 0,
			expected_impact VARCHAR(20) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			created_at DATETIME NOT NULL,
			applied_at DATETIME NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY recommendation_id (recommendation_id),
			KEY job_id (job_id),
			KEY content_type (content_type),
			KEY content_id (content_id),
			KEY issue_type (issue_type),
			KEY status (status)
		) {$charset_collate};";

		dbDelta( $sql_recs );
		self::ensure_recommendations_schema();

		// 5. Deployments Job Table
		$deployments_table = self::deployments_table();
		$sql_deploys       = "CREATE TABLE {$deployments_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			job_id VARCHAR(64) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'queued',
			total_items INT NOT NULL DEFAULT 0,
			processed_items INT NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			applied_at DATETIME NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY job_id (job_id),
			KEY status (status)
		) {$charset_collate};";
		dbDelta( $sql_deploys );

		// 6. Automation Rules Table
		$rules_table = self::automation_rules_table();
		$sql_rules   = "CREATE TABLE {$rules_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_trigger VARCHAR(100) NOT NULL,
			action_type VARCHAR(100) NOT NULL,
			active TINYINT NOT NULL DEFAULT 1,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY event_trigger (event_trigger)
		) {$charset_collate};";
		dbDelta( $sql_rules );

		// 7. AI Memory Table
		$memory_table = self::ai_memory_table();
		$sql_mem      = "CREATE TABLE {$memory_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			key_name VARCHAR(100) NOT NULL,
			value_data LONGTEXT NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY key_name (key_name)
		) {$charset_collate};";
		dbDelta( $sql_mem );
	}

	/**
	 * Save an audit job.
	 *
	 * @param array $job_data Job data.
	 * @return bool
	 */
	public function save_job( array $job_data ): bool {
		global $wpdb;

		$table_name = self::jobs_table();
		$job_id     = sanitize_text_field( $job_data['job_id'] ?? '' );
		$now        = current_time( 'mysql', true );

		if ( '' === $job_id ) {
			return false;
		}

		$exists = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table_name} WHERE job_id = %s", $job_id ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		$data = array(
			'job_id'           => $job_id,
			'status'           => sanitize_text_field( $job_data['status'] ?? 'queued' ),
			'target_type'      => sanitize_text_field( $job_data['target_type'] ?? '' ),
			'total_items'      => (int) ( $job_data['total_items'] ?? 0 ),
			'processed_items'  => (int) ( $job_data['processed_items'] ?? 0 ),
			'current_item_url' => esc_url_raw( $job_data['current_item_url'] ?? '' ),
			'current_step'     => sanitize_text_field( $job_data['current_step'] ?? '' ),
			'log_messages'     => sanitize_textarea_field( $job_data['log_messages'] ?? '' ),
			'updated_at'       => $now,
		);

		if ( $exists ) {
			$result = $wpdb->update(
				$table_name,
				$data,
				array( 'id' => $exists ),
				array( '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
			return false !== $result;
		}

		$data['created_at'] = $now;
		$result             = $wpdb->insert(
			$table_name,
			$data,
			array( '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		return false !== $result;
	}

	/**
	 * Fetch job status by ID.
	 *
	 * @param string $job_id Job ID.
	 * @return array|null
	 */
	public function get_job( string $job_id ): ?array {
		global $wpdb;

		$table_name = self::jobs_table();
		$row        = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table_name} WHERE job_id = %s", $job_id ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Delete a job entry by job ID.
	 *
	 * @param string $job_id Job ID.
	 * @return bool
	 */
	public function delete_job( string $job_id ): bool {
		global $wpdb;
		$table_name = self::jobs_table();
		$deleted    = $wpdb->delete( $table_name, array( 'job_id' => $job_id ), array( '%s' ) );
		return false !== $deleted;
	}

	/**
	 * Fetch current running or queued job.
	 *
	 * @return array|null
	 */
	public function get_active_job(): ?array {
		global $wpdb;

		$table_name = self::jobs_table();
		$row        = $wpdb->get_row(
			"SELECT * FROM {$table_name} WHERE status IN ('queued', 'running') ORDER BY id DESC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! is_array( $row ) ) {
			return null;
		}

		// Check if job is stale (not updated in > 5 minutes / 300 seconds)
		$last_updated = ! empty( $row['updated_at'] ) ? strtotime( (string) $row['updated_at'] ) : ( ! empty( $row['created_at'] ) ? strtotime( (string) $row['created_at'] ) : 0 );
		if ($last_updated > 0 && (time() - $last_updated) > 300) {
			$wpdb->update(
				$table_name,
				array(
					'status' => 'cancelled',
					'current_step' => __('Job timed out / abandoned', 'crawlsage'),
					'updated_at' => current_time('mysql', true),
				),
				array('id' => (int) $row['id']),
				array('%s', '%s', '%s'),
				array('%d')
			);
			return null;
		}

		return $row;
	}

	/**
	 * Save an audit result.
	 *
	 * @param array $result_data Result fields.
	 * @return bool
	 */
	public function save_result(array $result_data): bool
	{
		global $wpdb;

		$table_name = self::results_table();
		$url = esc_url_raw($result_data['url'] ?? '');
		$url_hash = sha1($url);
		$now = current_time('mysql', true);

		$exists = $wpdb->get_var(
			$wpdb->prepare("SELECT id FROM {$table_name} WHERE url_hash = %s", $url_hash)
		);

		$data = array(
			'job_id' => sanitize_text_field($result_data['job_id'] ?? ''),
			'url' => $url,
			'url_hash' => $url_hash,
			'object_type' => sanitize_text_field($result_data['object_type'] ?? ''),
			'object_id' => isset($result_data['object_id']) ? (int) $result_data['object_id'] : null,
			'seo_score' => isset($result_data['seo_score']) ? (int) $result_data['seo_score'] : null,
			'audit_meta' => !empty($result_data['audit_meta']) ? wp_json_encode($result_data['audit_meta']) : null,
		);

		if ($exists) {
			$result = $wpdb->update(
				$table_name,
				$data,
				array('id' => $exists),
				array('%s', '%s', '%s', '%s', '%d', '%d', '%s'),
				array('%d')
			);
			return false !== $result;
		}

		$data['created_at'] = $now;
		$result = $wpdb->insert(
			$table_name,
			$data,
			array('%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s')
		);

		return false !== $result;
	}

	/**
	 * Log completed audit history.
	 *
	 * @param array $history_data History log.
	 * @return bool
	 */
	public function save_history(array $history_data): bool
	{
		global $wpdb;

		$table_name = self::history_table();
		$now = current_time('mysql', true);

		$data = array(
			'job_id' => sanitize_text_field($history_data['job_id'] ?? ''),
			'target_type' => sanitize_text_field($history_data['target_type'] ?? ''),
			'status' => sanitize_text_field($history_data['status'] ?? ''),
			'total_items' => (int) ($history_data['total_items'] ?? 0),
			'duration_seconds' => (int) ($history_data['duration_seconds'] ?? 0),
			'created_at' => $now,
		);

		$result = $wpdb->insert(
			$table_name,
			$data,
			array('%s', '%s', '%s', '%d', '%d', '%s')
		);

		return false !== $result;
	}

	/**
	 * Get history list.
	 *
	 * @param int $limit Max rows.
	 * @return array
	 */
	public function get_history(int $limit = 20): array
	{
		global $wpdb;

		$table_name = self::history_table();
		$results = $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$table_name} ORDER BY id DESC LIMIT %d", $limit),
			ARRAY_A
		);

		return is_array($results) ? $results : array();
	}

	/**
	 * Get recommendations table name.
	 *
	 * @return string
	 */
	public static function recommendations_table(): string
	{
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_recommendations';
	}

	/**
	 * Repair recommendation-table fields that dbDelta may miss on older installs.
	 *
	 * @return bool True when the required column and index are available.
	 */
	public static function ensure_recommendations_schema(): bool
	{
		static $checked = false;
		if ($checked) {
			return true;
		}

		$current_version = get_option('crawlsage_db_schema_version', '');
		if (version_compare((string) $current_version, self::SCHEMA_VERSION, '>=')) {
			$checked = true;
			return true;
		}

		global $wpdb;

		$table_name = self::recommendations_table();
		$table_found = $wpdb->get_var(
			$wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_name))
		);

		if ($table_name !== $table_found) {
			return false;
		}

		$column_found = $wpdb->get_var(
			$wpdb->prepare("SHOW COLUMNS FROM {$table_name} LIKE %s", 'job_id')
		);
		if ('job_id' !== $column_found) {
			// The table name is generated from the trusted WordPress table prefix during controlled schema migration.
			$wpdb->query("ALTER TABLE {$table_name} ADD COLUMN job_id VARCHAR(64) NOT NULL DEFAULT '' AFTER recommendation_id"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		$index_found = $wpdb->get_var(
			$wpdb->prepare("SHOW INDEX FROM {$table_name} WHERE Key_name = %s", 'job_id')
		);
		if (null === $index_found) {
			$wpdb->query("ALTER TABLE {$table_name} ADD KEY job_id (job_id)"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		$checked = true;
		return self::recommendations_schema_is_current();
	}

	/**
	 * Confirm that the recommendations table includes the current required fields.
	 *
	 * The schema version option alone is not sufficient because an interrupted
	 * dbDelta() run can leave an older physical table behind.
	 *
	 * @return bool True when the current recommendations schema is available.
	 */
	public static function recommendations_schema_is_current(): bool
	{
		global $wpdb;

		$table_name = self::recommendations_table();
		$table_found = $wpdb->get_var(
			$wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_name))
		);

		if ($table_name !== $table_found) {
			return false;
		}

		$column_found = $wpdb->get_var(
			$wpdb->prepare("SHOW COLUMNS FROM {$table_name} LIKE %s", 'job_id')
		);
		if ('job_id' !== $column_found) {
			return false;
		}

		$index_found = $wpdb->get_var(
			$wpdb->prepare("SHOW INDEX FROM {$table_name} WHERE Column_name = %s", 'job_id')
		);

		return null !== $index_found;
	}

	/**
	 * Save AI recommendation database record.
	 *
	 * @param array $rec_data Recommendation fields.
	 * @return bool
	 */
	public function save_recommendation(array $rec_data): bool
	{
		global $wpdb;

		$table_name = self::recommendations_table();
		$rec_id = sanitize_text_field($rec_data['recommendation_id'] ?? '');
		if ('' === $rec_id) {
			return false;
		}

		$exists = $wpdb->get_var(
			$wpdb->prepare("SELECT id FROM {$table_name} WHERE recommendation_id = %s", $rec_id)
		);

		$data = array(
			'recommendation_id' => $rec_id,
			'job_id' => sanitize_text_field($rec_data['job_id'] ?? ''),
			'content_type' => sanitize_text_field($rec_data['content_type'] ?? ''),
			'content_id' => (int) ($rec_data['content_id'] ?? 0),
			'issue_type' => sanitize_text_field($rec_data['issue_type'] ?? ''),
			'severity' => sanitize_text_field($rec_data['severity'] ?? ''),
			'current_value' => sanitize_textarea_field($rec_data['current_value'] ?? ''),
			'suggested_value' => sanitize_textarea_field($rec_data['suggested_value'] ?? ''),
			'ai_reasoning' => sanitize_textarea_field($rec_data['ai_reasoning'] ?? ''),
			'confidence_score' => (int) ($rec_data['confidence_score'] ?? 0),
			'expected_impact' => sanitize_text_field($rec_data['expected_impact'] ?? ''),
			'status' => sanitize_text_field($rec_data['status'] ?? 'pending'),
		);

		if ($exists) {
			$result = $wpdb->update(
				$table_name,
				$data,
				array('id' => $exists),
				array('%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s'),
				array('%d')
			);
			return false !== $result;
		}

		$data['created_at'] = current_time('mysql', true);
		$result = $wpdb->insert(
			$table_name,
			$data,
			array('%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s')
		);

		return false !== $result;
	}

	/**
	 * Get recommendation by recommendation_id.
	 *
	 * @param string $rec_id UUID string.
	 * @return array|null
	 */
	public function get_recommendation(string $rec_id): ?array
	{
		global $wpdb;

		$table_name = self::recommendations_table();
		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT id, recommendation_id, job_id, content_type, content_id, issue_type, severity, current_value, suggested_value, ai_reasoning, confidence_score, expected_impact, status, created_at, applied_at FROM {$table_name} WHERE recommendation_id = %s", $rec_id),
			ARRAY_A
		);

		return is_array($row) ? $row : null;
	}

	/**
	 * Get recommendations matching filters.
	 *
	 * @param array $filters Filter fields.
	 * @return array
	 */
	public function get_recommendations(array $filters = array()): array
	{
		global $wpdb;

		$table_name = self::recommendations_table();
		$where = array('1=1');
		$params = array();

		if (!empty($filters['content_type']) && 'all' !== $filters['content_type']) {
			$where[] = 'content_type = %s';
			$params[] = sanitize_text_field($filters['content_type']);
		}

		if (!empty($filters['issue_type']) && 'all' !== $filters['issue_type']) {
			$where[] = 'issue_type = %s';
			$params[] = sanitize_text_field($filters['issue_type']);
		}

		if (!empty($filters['severity']) && 'all' !== $filters['severity']) {
			$where[] = 'severity = %s';
			$params[] = sanitize_text_field($filters['severity']);
		}

		if (!empty($filters['status']) && 'all' !== $filters['status']) {
			$where[] = 'status = %s';
			$params[] = sanitize_text_field($filters['status']);
		}

		if (!empty($filters['job_id']) && 'all' !== $filters['job_id']) {
			$where[] = 'job_id = %s';
			$params[] = sanitize_text_field($filters['job_id']);
		}

		$where_str = implode(' AND ', $where);
		$query = "SELECT id, recommendation_id, job_id, content_type, content_id,
			issue_type, severity, current_value, suggested_value, ai_reasoning,
			confidence_score, expected_impact, status, created_at, applied_at
			FROM {$table_name} WHERE {$where_str} ORDER BY id ASC";

		if (isset($filters['limit'])) {
			$limit = min(50, max(1, (int) $filters['limit']));
			$offset = max(0, (int) ($filters['offset'] ?? 0));
			$query .= ' LIMIT %d OFFSET %d';
			$params[] = $limit;
			$params[] = $offset;
		}

		if (!empty($params)) {
			$query = $wpdb->prepare($query, $params); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		$results = $wpdb->get_results($query, ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return is_array($results) ? $results : array();
	}

	/** Count recommendations using the same filters as the list query. */
	public function count_recommendations(array $filters = array()): int
	{
		global $wpdb;
		$where = array('1=1');
		$params = array();
		foreach (array('content_type', 'issue_type', 'severity', 'status', 'job_id') as $field) {
			if (!empty($filters[$field]) && 'all' !== $filters[$field]) {
				$where[] = "{$field} = %s";
				$params[] = sanitize_text_field($filters[$field]);
			}
		}
		$query = 'SELECT COUNT(id) FROM ' . self::recommendations_table() . ' WHERE ' . implode(' AND ', $where);
		if (!empty($params)) {
			$query = $wpdb->prepare($query, $params); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		return (int) $wpdb->get_var($query); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Update recommendation status.
	 *
	 * @param string $rec_id Recommendation ID.
	 * @param string $status Target status.
	 * @return bool
	 */
	public function update_recommendation_status(string $rec_id, string $status): bool
	{
		global $wpdb;

		$table_name = self::recommendations_table();
		$data = array('status' => $status);

		if ('applied' === $status) {
			$data['applied_at'] = current_time('mysql', true);
		}

		$result = $wpdb->update(
			$table_name,
			$data,
			array('recommendation_id' => $rec_id),
			array('%s', '%s'),
			array('%s')
		);

		return false !== $result;
	}

	/**
	 * Compare-and-set a recommendation status.
	 *
	 * @param string $rec_id Expected recommendation ID.
	 * @param string $from   Current status required by the transition.
	 * @param string $to     New status.
	 * @return bool True only when this request won the transition.
	 */
	public function transition_recommendation_status(string $rec_id, string $from, string $to): bool
	{
		global $wpdb;

		$data = array('status' => sanitize_key($to));
		$formats = array('%s');
		if ('applied' === $to) {
			$data['applied_at'] = current_time('mysql', true);
			$formats[] = '%s';
		}
		$result = $wpdb->update(
			self::recommendations_table(),
			$data,
			array(
				'recommendation_id' => $rec_id,
				'status'            => sanitize_key( $from ),
			),
			$formats,
			array('%s', '%s')
		);

		return 1 === (int) $result;
	}

	/**
	 * Update a recommendation payload while preserving the status transition API.
	 *
	 * @param string $rec_id Recommendation ID.
	 * @param array  $data   Sanitized fields.
	 * @return bool
	 */
	public function update_recommendation(string $rec_id, array $data): bool
	{
		$status = isset($data['status']) ? sanitize_key((string) $data['status']) : '';
		if ('' !== $status) {
			unset($data['status']);
			if ($this->transition_recommendation_status($rec_id, 'deploying', $status)) {
				return true;
			}
			if ('applied' === $status && $this->transition_recommendation_status($rec_id, 'approved', $status)) {
				return true;
			}
		}
		if (empty($data)) {
			return false;
		}
		global $wpdb;
		$formats = array_fill(0, count($data), '%s');
		return false !== $wpdb->update(self::recommendations_table(), $data, array('recommendation_id' => $rec_id), $formats, array('%s'));
	}

	/**
	 * Count recommendations grouped by issue_type.
	 *
	 * @param string $status Filter status.
	 * @return array<string,int>
	 */
	public function get_recommendations_count_summary(string $status = 'pending', string $audit_id = ''): array
	{
		global $wpdb;

		$table_name = self::recommendations_table();
		if (!empty($audit_id)) {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT issue_type, COUNT(id) as cnt FROM {$table_name} WHERE status = %s AND job_id = %s GROUP BY issue_type",
					$status,
					$audit_id
				),
				ARRAY_A
			);
		} else {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT issue_type, COUNT(id) as cnt FROM {$table_name} WHERE status = %s GROUP BY issue_type",
					$status
				),
				ARRAY_A
			);
		}

		$summary = array(
			'title' => 0,
			'meta_description' => 0,
			'headings' => 0,
			'image_alt_text' => 0,
			'keywords' => 0,
			'keyword' => 0,
			'internal_links' => 0,
			'schema' => 0,
			'open_graph' => 0,
			'twitter_cards' => 0,
			'technical_seo' => 0,
			'status_codes' => 0,
		);

		if (is_array($results)) {
			foreach ($results as $row) {
				$type = strtolower((string) $row['issue_type']);
				$summary[$type] = (int) $row['cnt'];
			}
		}

		return $summary;
	}

	/**
	 * Count applied fixes grouped by fix_type from crawlsage_fixes table.
	 *
	 * @return array<string,int>
	 */
	public function get_applied_fixes_count_summary( string $audit_id = '', string $target_url = '' ): array {
		global $wpdb;

		$table_name = $wpdb->prefix . 'crawlsage_fixes';
		if ( ! empty( $target_url ) ) {
			$post_id  = url_to_postid( $target_url );
			$url_hash = md5( $target_url );

			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT fix_type, COUNT(id) as cnt FROM {$table_name}
					 WHERE status = 'applied'
					 AND ( ( %d > 0 AND target_id = %d ) OR ( %s != '' AND url = %s ) OR ( %s != '' AND url_hash = %s ) )
					 GROUP BY fix_type", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
					$post_id,
					$post_id,
					$target_url,
					$target_url,
					$url_hash,
					$url_hash
				),
				ARRAY_A
			);
		} elseif ( ! empty( $audit_id ) ) {
			// Fix rows are not audit-scoped in the current table schema. Without a
			// target URL, do not query a non-existent job_id column or over-count.
			$results = array();
		} else {
			$results = $wpdb->get_results(
				"SELECT fix_type, COUNT(id) as cnt FROM {$table_name} WHERE status = 'applied' GROUP BY fix_type", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				ARRAY_A
			);
		}

		$summary = array();
		if ( is_array( $results ) ) {
			foreach ( $results as $row ) {
				$type             = strtolower( (string) $row['fix_type'] );
				$summary[ $type ] = (int) $row['cnt'];
			}
		}

		if ( isset( $summary['meta_description'] ) ) {
			$summary['description'] = $summary['meta_description'];
			$summary['meta']        = $summary['meta_description'];
		} elseif ( isset( $summary['description'] ) ) {
			$summary['meta_description'] = $summary['description'];
			$summary['meta']             = $summary['description'];
		}

		if ( isset( $summary['meta_title'] ) ) {
			$summary['title']  = $summary['meta_title'];
			$summary['titles'] = $summary['meta_title'];
		} elseif ( isset( $summary['title'] ) ) {
			$summary['titles']     = $summary['title'];
			$summary['meta_title'] = $summary['title'];
		} elseif ( isset( $summary['titles'] ) ) {
			$summary['title']      = $summary['titles'];
			$summary['meta_title'] = $summary['titles'];
		}

		if ( isset( $summary['focus_keyword'] ) ) {
			$summary['keyword']  = $summary['focus_keyword'];
			$summary['keywords'] = $summary['focus_keyword'];
		}

		if ( isset( $summary['image_alt_text'] ) ) {
			$summary['image'] = $summary['image_alt_text'];
		} elseif ( isset( $summary['image'] ) ) {
			$summary['image_alt_text'] = $summary['image'];
		}

		return $summary;
	}

	/**
	 * Get total count of issues.
	 *
	 * @param string $status Status.
	 * @return int
	 */
	public function get_total_issues_count( string $status = 'pending', string $job_id = '' ): int {
		global $wpdb;

		if ( 'applied' === $status ) {
			$fixes_table = $wpdb->prefix . 'crawlsage_fixes';
			$rec_table   = self::recommendations_table();
			if ( '' !== $job_id ) {
				// Fix rows are not audit-scoped; use audit-scoped recommendations here.
				$fixes_cnt = 0;
				$rec_cnt   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM {$rec_table} WHERE job_id = %s AND status = %s", $job_id, 'applied' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			} else {
				$fixes_cnt = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT issue_id) FROM {$fixes_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$rec_cnt   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM {$rec_table} WHERE status = %s", 'applied' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			}
			return max( $fixes_cnt, $rec_cnt );
		}

		$table_name = self::recommendations_table();
		if ( '' !== $job_id ) {
			$count = $wpdb->get_var(
				$wpdb->prepare( "SELECT COUNT(id) FROM {$table_name} WHERE job_id = %s AND status = %s", $job_id, $status ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			);
		} else {
			$count = $wpdb->get_var(
				$wpdb->prepare( "SELECT COUNT(id) FROM {$table_name} WHERE status = %s", $status ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			);
		}

		return (int) $count;
	}

	/**
	 * Get deployments table name.
	 *
	 * @return string
	 */
	public static function deployments_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_deployments';
	}

	/**
	 * Get automation rules table name.
	 *
	 * @return string
	 */
	public static function automation_rules_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_automation_rules';
	}

	/**
	 * Get AI memory table name.
	 *
	 * @return string
	 */
	public static function ai_memory_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_ai_memory';
	}

	/**
	 * Retrieve memory value.
	 *
	 * @param string $key_name Memory key.
	 * @param mixed  $default Default return value.
	 * @return mixed
	 */
	public function get_memory_value( string $key_name, $default = '' ) {
		global $wpdb;

		$table_name = self::ai_memory_table();
		$val        = $wpdb->get_var(
			$wpdb->prepare( "SELECT value_data FROM {$table_name} WHERE key_name = %s", $key_name ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);

		return null !== $val ? json_decode( $val, true ) : $default;
	}

	/**
	 * Save key value in AI memory.
	 *
	 * @param string $key_name Memory key.
	 * @param mixed  $value Payload.
	 * @return bool
	 */
	public function save_memory_value( string $key_name, $value ): bool {
		global $wpdb;

		$table_name = self::ai_memory_table();
		$val_str    = (string) wp_json_encode( $value );

		$exists = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table_name} WHERE key_name = %s", $key_name ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);

		if ( $exists ) {
			$result = $wpdb->update(
				$table_name,
				array(
					'value_data' => $val_str,
					'updated_at' => current_time( 'mysql', true ),
				),
				array( 'id' => $exists )
			);
		} else {
			$result = $wpdb->insert(
				$table_name,
				array(
					'key_name'   => $key_name,
					'value_data' => $val_str,
					'updated_at' => current_time( 'mysql', true ),
				)
			);
		}

		return false !== $result;
	}

	/**
	 * Get list of automation rules.
	 *
	 * @return array
	 */
	public function get_automation_rules(): array
	{
		global $wpdb;

		$table_name = self::automation_rules_table();
		$results    = $wpdb->get_results( "SELECT * FROM {$table_name} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		// Seed initial default automation rules if database is empty
		if ( empty( $results ) ) {
			$defaults = array(
				array(
					'event_trigger' => 'post_published',
					'action_type'   => 'run_audit',
					'active'        => 1,
				),
				array(
					'event_trigger' => 'image_uploaded',
					'action_type'   => 'generate_alt',
					'active'        => 1,
				),
				array(
					'event_trigger' => 'product_updated',
					'action_type'   => 'generate_schema',
					'active'        => 0,
				),
			);
			foreach ( $defaults as $r ) {
				$this->save_automation_rule( $r['event_trigger'], $r['action_type'], $r['active'] );
			}
			$results = $wpdb->get_results( "SELECT * FROM {$table_name} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Save/update automation rule.
	 *
	 * @param string $event Event hook key.
	 * @param string $action Action target.
	 * @param int    $active Enabled state.
	 * @return bool
	 */
	public function save_automation_rule( string $event, string $action, int $active ): bool {
		global $wpdb;

		$table_name = self::automation_rules_table();
		$exists     = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table_name} WHERE event_trigger = %s AND action_type = %s", $event, $action ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);

		if ( $exists ) {
			$result = $wpdb->update(
				$table_name,
				array( 'active' => $active ),
				array( 'id' => $exists )
			);
		} else {
			$result = $wpdb->insert(
				$table_name,
				array(
					'event_trigger' => $event,
					'action_type'   => $action,
					'active'        => $active,
					'created_at'    => current_time( 'mysql', true ),
				)
			);
		}

		return false !== $result;
	}

	/**
	 * Get deployments.
	 *
	 * @param int $limit Max rows.
	 * @return array
	 */
	public function get_deployments_list( int $limit = 20 ): array {
		global $wpdb;

		$table_name = self::deployments_table();
		$results    = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table_name} ORDER BY id DESC LIMIT %d", $limit ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			ARRAY_A
		);

		return is_array($results) ? $results : array();
	}
}
