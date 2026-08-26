<?php
/**
 * Deployment Exception class for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage deployment exception component.
 */
class Deployment_Exception extends \RuntimeException {

	/**
	 * Handle the validation failed operation.
	 *
	 * @param string $message Parameter value.
	 */
	public static function validationFailed( string $message ): self {
		return new self( 'Deployment Validation Failed: ' . $message );
	}

	/**
	 * Handle the execution failed operation.
	 *
	 * @param string $message Parameter value.
	 */
	public static function executionFailed( string $message ): self {
		return new self( 'Deployment Execution Failed: ' . $message );
	}

	/**
	 * Handle the rollback failed operation.
	 *
	 * @param string $message Parameter value.
	 */
	public static function rollbackFailed( string $message ): self {
		return new self( 'Deployment Rollback Failed: ' . $message );
	}
}
