<?php
/**
 * Workflow result DTO for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage workflow result DTO.
 */
class Workflow_Result_DTO {

	/**
	 * Success.
	 *
	 * @var bool
	 */
	public bool $success;
	/**
	 * Workflow id.
	 *
	 * @var string
	 */
	public string $workflow_id;
	/**
	 * Final state.
	 *
	 * @var string
	 */
	public string $final_state;
	/**
	 * Message.
	 *
	 * @var string
	 */
	public string $message;
	/**
	 * Summary.
	 *
	 * @var array
	 */
	public array $summary;
	/**
	 * Timestamp.
	 *
	 * @var string
	 */
	public string $timestamp;

	/**
	 * Initialize the workflow result DTO.
	 *
	 * @param array $data Parameter value.
	 */
	public function __construct( array $data = array() ) {
		$this->success     = ! empty( $data['success'] );
		$this->workflow_id = (string) ( $data['workflow_id'] ?? '' );
		$this->final_state = (string) ( $data['final_state'] ?? Workflow_State::IDLE );
		$this->message     = (string) ( $data['message'] ?? '' );
		$this->summary     = (array) ( $data['summary'] ?? array() );
		$this->timestamp   = (string) ( $data['timestamp'] ?? current_time( 'mysql', true ) );
	}

	/**
	 * Handle the to array operation.
	 */
	public function to_array(): array {
		return array(
			'success'     => $this->success,
			'workflow_id' => $this->workflow_id,
			'final_state' => $this->final_state,
			'message'     => $this->message,
			'summary'     => $this->summary,
			'timestamp'   => $this->timestamp,
		);
	}
}
