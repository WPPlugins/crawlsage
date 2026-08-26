<?php
/**
 * Connection Heartbeat Service for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage heartbeat service component.
 */
class Heartbeat_Service {

	/**
	 * Client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Constructor.
	 *
	 * @param Client|null $client API client instance.
	 */
	public function __construct( ?Client $client = null ) {
		$this->client = $client ?? new Client();
	}

	/**
	 * Perform lightweight connection health check.
	 *
	 * @return array{connected: bool, message: string, server_version: string, license_status: string}
	 */
	public function check_connection(): array {
		try {
			$dto = $this->client->get( '/health' );
			if ( $dto->success ) {
				API_Events::emit( API_Events::HEARTBEAT_PASSED, $dto->data );
				return array(
					'connected'      => true,
					'message'        => 'Connection verified successfully.',
					'server_version' => (string) ( $dto->data['server_version'] ?? CRAWLSAGE_VERSION ),
					'license_status' => (string) ( $dto->data['license_status'] ?? 'active' ),
				);
			}
		} catch ( \Throwable $e ) {
			API_Events::emit( API_Events::CONNECTION_LOST, array( 'error' => $e->getMessage() ) );
			return array(
				'connected'      => false,
				'message'        => 'Heartbeat check failed: ' . $e->getMessage(),
				'server_version' => '',
				'license_status' => 'unknown',
			);
		}

		return array(
			'connected'      => false,
			'message'        => 'Heartbeat returned unexpected response.',
			'server_version' => '',
			'license_status' => 'unknown',
		);
	}
}
