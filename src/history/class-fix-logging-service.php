<?php
/**
 * Logging helper service for fix execution.
 *
 * @package CrawlSage
 */

namespace CrawlSage\History;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage fix logging service component.
 */
final class Fix_Logging_Service {
	/**
	 * Event type.
	 *
	 * @param string              $event_type Event type.
	 * @param string              $message Message.
	 * @param array<string,mixed> $context Context.
	 * @return void
	 */
	public function log( string $event_type, string $message, array $context = array() ): void {
		\CrawlSage\Shared\Logger::log( $event_type, $message, $context );
	}
}
