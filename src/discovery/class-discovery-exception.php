<?php
/**
 * Discovery Exception class for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage discovery exception component.
 */
class Discovery_Exception extends \RuntimeException {

	/**
	 * Create exception for invalid item.
	 *
	 * @param string $message Error message.
	 * @return self
	 */
	public static function invalidItem( string $message ): self {
		return new self( 'Discovery Invalid Item: ' . $message );
	}

	/**
	 * Create exception for scan failure.
	 *
	 * @param string $message Error message.
	 * @return self
	 */
	public static function scanFailed( string $message ): self {
		return new self( 'Discovery Scan Failed: ' . $message );
	}
}
