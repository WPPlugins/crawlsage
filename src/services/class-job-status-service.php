<?php
/**
 * Job Status Poller & Progress Tracker for CrawlSage App Sync Engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

use CrawlSage\API\Client;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage job status service component.
 */
class Job_Status_Service {


	/**
	 * Api client.
	 *
	 * @var Client
	 */
	private Client $api_client;

	/**
	 * Constructor.
	 *
	 * @param Client|null $api_client API client instance.
	 */
	public function __construct( ?Client $api_client = null ) {
		$this->api_client = $api_client ?? new Client();
	}

	/**
	 * Poll status for given Job ID.
	 *
	 * @param string $job_id Cloud Sync Job ID.
	 * @return Sync_Response_DTO
	 */
	public function poll_job_status( string $job_id ): Sync_Response_DTO {
		if ( '' === trim( $job_id ) ) {
			return new Sync_Response_DTO(
				array(
					'status'        => 'failed',
					'error_message' => 'Empty Job ID provided.',
				)
			);
		}

		try {
			$dto = $this->api_client->get( '/sync/jobs/' . rawurlencode( $job_id ) );
			if ( $dto->success ) {
				$res = new Sync_Response_DTO(
					array(
						'job_id'           => $job_id,
						'status'           => (string) ( $dto->data['status'] ?? 'processing' ),
						'items_processed'  => (int) ( $dto->data['items_processed'] ?? 0 ),
						'progress_percent' => (int) ( $dto->data['progress_percent'] ?? 50 ),
						'error_message'    => (string) ( $dto->data['error_message'] ?? '' ),
					)
				);

				if ( 'completed' === $res->status ) {
					Sync_Events::emit( Sync_Events::JOB_COMPLETED, $res->to_array() );
				}

				return $res;
			}
		} catch ( \Throwable $e ) {
			return new Sync_Response_DTO(
				array(
					'job_id'        => $job_id,
					'status'        => 'failed',
					'error_message' => $e->getMessage(),
				)
			);
		}

		return new Sync_Response_DTO(
			array(
				'job_id'        => $job_id,
				'status'        => 'failed',
				'error_message' => 'Unexpected status response from cloud.',
			)
		);
	}
}
