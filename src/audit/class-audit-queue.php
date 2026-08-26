<?php
/**
 * Audit job queue engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage audit queue component.
 */
class Audit_Queue {

	/**
	 * Repository instance.
	 *
	 * @var \CrawlSage\Audit\Audit_Repository
	 */
	private \CrawlSage\Audit\Audit_Repository $repo;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repo = new \CrawlSage\Audit\Audit_Repository();
	}

	/**
	 * Create and initialize a new audit job in the queue.
	 *
	 * @param string $target_type Content type category being scanned.
	 * @param int    $total_items Number of items to analyze.
	 * @return array Job record array.
	 * @param array  $target_ids Parameter value.
	 * @param string $custom_job_id Parameter value.
	 */
	public function create_job( $target_type, int $total_items = 0, array $target_ids = array(), string $custom_job_id = '' ): array {
		if ( is_array( $target_type ) ) {
			$args            = $target_type;
			$custom_job_id   = (string) ( $args['job_id'] ?? '' );
			$target_type_str = (string) ( $args['target_type'] ?? 'post' );
			$items           = is_array( $args['items'] ?? null ) ? $args['items'] : (array) ( $args['target_ids'] ?? array() );
			$total_items_val = isset( $args['total_items'] ) ? (int) $args['total_items'] : count( $items );

			return $this->create_job( $target_type_str, $total_items_val, $items, $custom_job_id );
		}

		$job_id = '' !== trim( $custom_job_id ) ? trim( $custom_job_id ) : wp_generate_uuid4();

		$meta_header = wp_json_encode( $target_ids ) . "\n";
		$job_data    = array(
			'job_id'           => $job_id,
			'status'           => 'queued',
			'target_type'      => $target_type,
			'total_items'      => $total_items,
			'processed_items'  => 0,
			'current_item_url' => '',
			'current_step'     => __( 'Job Queued', 'crawlsage' ),
			'log_messages'     => $meta_header . sprintf( "[%s] Job created. Target: %s (%d items)\n", current_time( 'mysql', true ), $target_type, $total_items ),
		);

		$this->repo->save_job( $job_data );

		return $job_data;
	}

	/**
	 * Fetch currently running or queued job.
	 *
	 * @return array|null
	 */
	public function get_active_job(): ?array {
		return $this->repo->get_active_job();
	}

	/**
	 * Update job progress in the database.
	 *
	 * @param string $job_id       Job UUID.
	 * @param int    $processed    Number of processed items.
	 * @param string $current_url  Current URL being processed.
	 * @param string $current_step Current sub-step label.
	 * @param string $log_msg      Check message to log.
	 * @return bool
	 */
	public function update_progress( string $job_id, int $processed, string $current_url, string $current_step, string $log_msg ): bool {
		$job = $this->repo->get_job( $job_id );
		if ( ! $job ) {
			return false;
		}

		$log_messages  = (string) ( $job['log_messages'] ?? '' );
		$log_messages .= sprintf( "[%s] %s\n", current_time( 'mysql', true ), $log_msg );

		$job_data = array(
			'job_id'           => $job_id,
			'status'           => 'running',
			'target_type'      => $job['target_type'],
			'total_items'      => (int) $job['total_items'],
			'processed_items'  => $processed,
			'current_item_url' => $current_url,
			'current_step'     => $current_step,
			'log_messages'     => $log_messages,
		);

		return $this->repo->save_job( $job_data );
	}

	/**
	 * Complete a job, transitioning it to a final state and logging history.
	 *
	 * @param string $job_id Job UUID.
	 * @param string $status Final status (completed, failed, cancelled).
	 * @param string $reason Reason description.
	 * @return bool
	 */
	public function complete_job( string $job_id, string $status = 'completed', string $reason = '' ): bool {
		$job = $this->repo->get_job( $job_id );
		if ( ! $job ) {
			return false;
		}

		$log_messages  = (string) ( $job['log_messages'] ?? '' );
		$log_messages .= sprintf( "[%s] Job status transitioned to %s. %s\n", current_time( 'mysql', true ), strtoupper( $status ), $reason );

		$job_data = array(
			'job_id'           => $job_id,
			'status'           => $status,
			'target_type'      => $job['target_type'],
			'total_items'      => (int) $job['total_items'],
			'processed_items'  => (int) $job['processed_items'],
			'current_item_url' => '',
			'current_step'     => sprintf(
				/* translators: %s: Job status name. */
				__( 'Job %s', 'crawlsage' ),
				ucfirst( $status )
			),
			'log_messages'     => $log_messages,
		);

		$this->repo->save_job( $job_data );

		if ( 'completed' === $status ) {
			$engine = new \CrawlSage\Audit\Recommendation_Engine();
			$engine->generate_recommendations( $job_id );
		}

		// Record persistent history details.
		$created_time = strtotime( (string) $job['created_at'] );
		$duration     = time() - ( $created_time ? $created_time : time() );

		$history_data = array(
			'job_id'           => $job_id,
			'target_type'      => $job['target_type'],
			'status'           => $status,
			'total_items'      => (int) $job['processed_items'],
			'duration_seconds' => max( 1, $duration ),
		);

		return $this->repo->save_history( $history_data );
	}
}
