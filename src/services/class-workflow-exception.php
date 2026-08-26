<?php
/**
 * Workflow Exception class for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage workflow exception component.
 */
class Workflow_Exception extends \RuntimeException {

	/**
	 * Handle the invalid transition operation.
	 *
	 * @param string $from Parameter value.
	 * @param string $to Parameter value.
	 */
	public static function invalidTransition( string $from, string $to ): self {
		return new self( sprintf( 'Invalid workflow transition from %s to %s.', $from, $to ) );
	}

	/**
	 * Handle the execution failed operation.
	 *
	 * @param string $message Parameter value.
	 */
	public static function executionFailed( string $message ): self {
		return new self( 'Workflow Execution Failed: ' . $message );
	}
}
