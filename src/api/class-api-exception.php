<?php
/**
 * Typed API Exception for CrawlSage API Layer.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage api exception component.
 */
class API_Exception extends \RuntimeException {

	/**
	 * Http code.
	 *
	 * @var int
	 */
	private int $http_code;
	/**
	 * Response data.
	 *
	 * @var array
	 */
	private array $response_data;

	/**
	 * Initialize the api exception.
	 *
	 * @param string      $message Parameter value.
	 * @param int         $http_code Parameter value.
	 * @param array       $response_data Parameter value.
	 * @param ?\Throwable $previous Parameter value.
	 */
	public function __construct( string $message, int $http_code = 0, array $response_data = array(), ?\Throwable $previous = null ) {
		parent::__construct( $message, $http_code, $previous );
		$this->http_code     = $http_code;
		$this->response_data = $response_data;
	}

	/**
	 * Handle the get http code operation.
	 */
	public function getHttpCode(): int {
		return $this->http_code;
	}

	/**
	 * Handle the get response data operation.
	 */
	public function getResponseData(): array {
		return $this->response_data;
	}

	/**
	 * Handle the unauthorized operation.
	 *
	 * @param string $message Parameter value.
	 * @param array  $data Parameter value.
	 */
	public static function unauthorized( string $message = 'Unauthorized request.', array $data = array() ): self {
		return new self( 'API Authentication Failed (401): ' . $message, 401, $data );
	}

	/**
	 * Handle the forbidden operation.
	 *
	 * @param string $message Parameter value.
	 * @param array  $data Parameter value.
	 */
	public static function forbidden( string $message = 'Access forbidden.', array $data = array() ): self {
		return new self( 'API Forbidden (403): ' . $message, 403, $data );
	}

	/**
	 * Handle the not found operation.
	 *
	 * @param string $message Parameter value.
	 * @param array  $data Parameter value.
	 */
	public static function notFound( string $message = 'Resource not found.', array $data = array() ): self {
		return new self( 'API Resource Not Found (404): ' . $message, 404, $data );
	}

	/**
	 * Handle the rate limited operation.
	 *
	 * @param string $message Parameter value.
	 * @param array  $data Parameter value.
	 */
	public static function rateLimited( string $message = 'Rate limit exceeded.', array $data = array() ): self {
		return new self( 'API Rate Limit Exceeded (429): ' . $message, 429, $data );
	}

	/**
	 * Handle the server error operation.
	 *
	 * @param string $message Parameter value.
	 * @param int    $code Parameter value.
	 * @param array  $data Parameter value.
	 */
	public static function serverError( string $message = 'Server error.', int $code = 500, array $data = array() ): self {
		return new self( sprintf( 'API Server Error (%d): %s', $code, $message ), $code, $data );
	}

	/**
	 * Handle the transport error operation.
	 *
	 * @param string $message Parameter value.
	 */
	public static function transportError( string $message ): self {
		return new self( 'API Transport Failure: ' . $message, 0 );
	}
}
