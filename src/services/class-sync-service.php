<?php
/**
 * Cloud Synchronization Service for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

use CrawlSage\API\Client;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage sync service component.
 */
class Sync_Service {


	/**
	 * Api client.
	 *
	 * @var Client
	 */
	private Client $api_client;
	/**
	 * Job poller.
	 *
	 * @var Job_Status_Service
	 */
	private Job_Status_Service $job_poller;

	/**
	 * Constructor.
	 *
	 * @param Client|null             $api_client API client.
	 * @param Job_Status_Service|null $job_poller Job poller.
	 */
	public function __construct( ?Client $api_client = null, ?Job_Status_Service $job_poller = null ) {
		$this->api_client = $api_client ?? new Client();
		$this->job_poller = $job_poller ?? new Job_Status_Service( $this->api_client );
	}

	/**
	 * Execute incremental delta sync upload to CrawlSage App.
	 *
	 * @param int $batch_limit Batch size limit.
	 * @return Sync_Response_DTO
	 * @throws Sync_Exception If the synchronization request fails.
	 */
	public function sync_incremental( int $batch_limit = 100 ): Sync_Response_DTO {
		Sync_Events::emit( Sync_Events::SYNC_STARTED );

		$payload_dto = Sync_Payload_Builder::build_delta_payload( $batch_limit );
		if ( empty( $payload_dto->url_items ) ) {
			return new Sync_Response_DTO(
				array(
					'status'           => 'completed',
					'items_processed'  => 0,
					'progress_percent' => 100,
					'error_message'    => 'No changed URLs to synchronize.',
				)
			);
		}

		try {
			$dto = $this->api_client->post( '/sync/upload', $payload_dto->to_array() );
			if ( $dto->success ) {
				$job_id = (string) ( $dto->data['job_id'] ?? 'job_' . wp_generate_password( 10, false ) );

				// Update synced hashes store.
				$stored_hashes  = (array) get_option( 'crawlsage_synced_hashes', array() );
				$updated_hashes = array_merge( $stored_hashes, $payload_dto->hash_deltas );
				update_option( 'crawlsage_synced_hashes', $updated_hashes );
				update_option( 'crawlsage_last_sync_at', current_time( 'mysql', true ) );

				$res = new Sync_Response_DTO(
					array(
						'job_id'           => $job_id,
						'status'           => 'queued',
						'items_processed'  => count( $payload_dto->url_items ),
						'progress_percent' => 10,
					)
				);

				Sync_Events::emit( Sync_Events::BATCH_UPLOADED, $res->to_array() );
				return $res;
			}
		} catch ( \Throwable $e ) {
			Sync_Events::emit( Sync_Events::SYNC_FAILED, array( 'error' => $e->getMessage() ) );
			throw Sync_Exception::uploadFailed( $e->getMessage() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		throw Sync_Exception::uploadFailed( 'Unexpected sync response received from CrawlSage App.' );
	}
}
