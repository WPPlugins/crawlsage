<?php
/**
 * API Response DTO for CrawlSage API Layer.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage api response dto component.
 */
class API_Response_DTO {

	/**
	 * Success.
	 *
	 * @var bool
	 */
	public bool $success;
	/**
	 * Status code.
	 *
	 * @var int
	 */
	public int $status_code;
	/**
	 * Data.
	 *
	 * @var array
	 */
	public array $data;
	/**
	 * Message.
	 *
	 * @var string
	 */
	public string $message;
	/**
	 * Headers.
	 *
	 * @var array
	 */
	public array $headers;
	/**
	 * Timestamp.
	 *
	 * @var string
	 */
	public string $timestamp;

	/**
	 * Constructor.
	 *
	 * @param bool   $success Success flag.
	 * @param int    $status_code HTTP status code.
	 * @param array  $data Payload data.
	 * @param string $message Status message.
	 * @param array  $headers Response headers.
	 */
	public function __construct( bool $success, int $status_code, array $data = array(), string $message = '', array $headers = array() ) {
		$this->success     = $success;
		$this->status_code = $status_code;
		$this->data        = $data;
		$this->message     = $message;
		$this->headers     = $headers;
		$this->timestamp   = current_time( 'mysql', true );
	}

	/**
	 * Convert DTO payload to array.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'success'     => $this->success,
			'status_code' => $this->status_code,
			'data'        => $this->data,
			'message'     => $this->message,
			'headers'     => $this->headers,
			'timestamp'   => $this->timestamp,
		);
	}
}
