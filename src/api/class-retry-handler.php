<?php
/**
 * Exponential Backoff Retry Handler for CrawlSage API Layer.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage retry handler component.
 */
class Retry_Handler {

	/**
	 * Max retries.
	 *
	 * @var int
	 */
	private int $max_retries;

	/**
	 * Constructor.
	 *
	 * @param int $max_retries Max retry attempts.
	 */
	public function __construct( int $max_retries = 3 ) {
		$this->max_retries = $max_retries;
	}

	/**
	 * Execute request closure with exponential backoff retries.
	 *
	 * @param string   $method HTTP method.
	 * @param callable $execute_callback Closure performing request.
	 * @return API_Response_DTO
	 * @throws API_Exception If the operation fails.
	 */
	public function execute_with_retry( string $method, callable $execute_callback ): API_Response_DTO {
		$attempt = 0;
		$is_safe = in_array( strtoupper( $method ), array( 'GET', 'HEAD' ), true );

		do {
			try {
				return call_user_func( $execute_callback );
			} catch ( API_Exception $e ) {
				$code = $e->getHttpCode();

				// Never retry auth failures (401, 403) or non-safe mutative requests.
				if ( in_array( $code, array( 401, 403, 404, 422 ), true ) || ! $is_safe ) {
					throw $e;
				}

				++$attempt;
				if ( $attempt >= $this->max_retries ) {
					throw $e;
				}

				API_Events::emit(
					API_Events::RETRY_STARTED,
					array(
						'attempt' => $attempt,
						'error'   => $e->getMessage(),
					)
				);
				$delay = (int) ( pow( 2, $attempt - 1 ) * 1000000 ); // Microseconds: 1s, 2s, 4s.
				usleep( min( $delay, 4000000 ) );
			}
		} while ( $attempt < $this->max_retries );

		throw API_Exception::transportError( 'Max retry attempts exhausted.' );
	}
}
