<?php
/**
 * Workflow context DTO for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage workflow context DTO.
 */
class Workflow_Context {

	/**
	 * Workflow id.
	 *
	 * @var string
	 */
	public string $workflow_id;
	/**
	 * Current state.
	 *
	 * @var string
	 */
	public string $current_state;
	/**
	 * Items discovered.
	 *
	 * @var int
	 */
	public int $items_discovered;
	/**
	 * Items synced.
	 *
	 * @var int
	 */
	public int $items_synced;
	/**
	 * Job id.
	 *
	 * @var string
	 */
	public string $job_id;
	/**
	 * Metadata.
	 *
	 * @var array
	 */
	public array $metadata;
	/**
	 * Updated at.
	 *
	 * @var string
	 */
	public string $updated_at;

	/**
	 * Initialize the workflow context.
	 *
	 * @param array $data Parameter value.
	 */
	public function __construct( array $data = array() ) {
		$this->workflow_id      = (string) ( $data['workflow_id'] ?? 'wf_' . wp_generate_password( 10, false ) );
		$this->current_state    = (string) ( $data['current_state'] ?? Workflow_State::IDLE );
		$this->items_discovered = (int) ( $data['items_discovered'] ?? 0 );
		$this->items_synced     = (int) ( $data['items_synced'] ?? 0 );
		$this->job_id           = (string) ( $data['job_id'] ?? '' );
		$this->metadata         = (array) ( $data['metadata'] ?? array() );
		$this->updated_at       = (string) ( $data['updated_at'] ?? current_time( 'mysql', true ) );
	}
}
