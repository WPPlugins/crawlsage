<?php
/**
 * Audit Exception class for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage audit exception component.
 */
class Audit_Exception extends \RuntimeException {

	/**
	 * Create exception for invalid context.
	 *
	 * @param string $message Error message.
	 * @return self
	 */
	public static function invalidContext( string $message ): self {
		return new self( 'Audit Context Invalid: ' . $message );
	}

	/**
	 * Create exception for failed evaluation.
	 *
	 * @param string $message Error message.
	 * @return self
	 */
	public static function evaluationFailed( string $message ): self {
		return new self( 'Audit Evaluation Failed: ' . $message );
	}
}
