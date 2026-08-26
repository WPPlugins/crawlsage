<?php
/**
 * Synchronization Response DTO for CrawlSage App Sync Engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage sync response dto component.
 */
class Sync_Response_DTO {


	/**
	 * Job id.
	 *
	 * @var string
	 */
	public string $job_id;
	/**
	 * Status.
	 *
	 * @var string
	 */
	public string $status;
	/**
	 * Items processed.
	 *
	 * @var int
	 */
	public int $items_processed;
	/**
	 * Progress percent.
	 *
	 * @var int
	 */
	public int $progress_percent;
	/**
	 * Error message.
	 *
	 * @var string
	 */
	public string $error_message;
	/**
	 * Created at.
	 *
	 * @var string
	 */
	public string $created_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Response data.
	 */
	public function __construct( array $data = array() ) {
		$this->job_id           = (string) ( $data['job_id'] ?? '' );
		$this->status           = (string) ( $data['status'] ?? 'queued' );
		$this->items_processed  = (int) ( $data['items_processed'] ?? 0 );
		$this->progress_percent = (int) ( $data['progress_percent'] ?? 0 );
		$this->error_message    = (string) ( $data['error_message'] ?? '' );
		$this->created_at       = (string) ( $data['created_at'] ?? current_time( 'mysql', true ) );
	}

	/**
	 * Convert DTO to array.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'job_id'           => $this->job_id,
			'status'           => $this->status,
			'items_processed'  => $this->items_processed,
			'progress_percent' => $this->progress_percent,
			'error_message'    => $this->error_message,
			'created_at'       => $this->created_at,
		);
	}
}
