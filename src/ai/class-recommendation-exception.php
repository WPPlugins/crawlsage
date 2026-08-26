<?php
/**
 * Recommendation Exception class for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\AI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage recommendation exception component.
 */
class Recommendation_Exception extends \RuntimeException {

	/**
	 * Create exception for invalid payload.
	 *
	 * @param string $message Error message.
	 * @return self
	 */
	public static function invalidPayload( string $message ): self {
		return new self( 'AI Recommendation Invalid Payload: ' . $message );
	}

	/**
	 * Create exception for request failure.
	 *
	 * @param string $message Error message.
	 * @return self
	 */
	public static function requestFailed( string $message ): self {
		return new self( 'AI Recommendation Request Failed: ' . $message );
	}
}
