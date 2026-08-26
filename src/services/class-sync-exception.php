<?php
/**
 * Synchronization Exception class for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage sync exception component.
 */
class Sync_Exception extends \RuntimeException {

	/**
	 * Create exception for payload error.
	 *
	 * @param string $message Error message.
	 * @return self
	 */
	public static function payloadError( string $message ): self {
		return new self( 'Cloud Sync Payload Error: ' . $message );
	}

	/**
	 * Create exception for batch upload failure.
	 *
	 * @param string $message Error message.
	 * @return self
	 */
	public static function uploadFailed( string $message ): self {
		return new self( 'Cloud Sync Upload Failed: ' . $message );
	}
}
