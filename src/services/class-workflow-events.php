<?php
/**
 * Workflow Events Emitter for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage workflow events component.
 */
class Workflow_Events {

	public const WORKFLOW_STARTED   = 'crawlsage_workflow_started';
	public const WORKFLOW_PROGRESS  = 'crawlsage_workflow_progress';
	public const WORKFLOW_COMPLETED = 'crawlsage_workflow_completed';
	public const WORKFLOW_FAILED    = 'crawlsage_workflow_failed';
	public const WORKFLOW_CANCELLED = 'crawlsage_workflow_cancelled';
	public const WORKFLOW_RESUMED   = 'crawlsage_workflow_resumed';
	public const WORKFLOW_RETRY     = 'crawlsage_workflow_retry';

	/**
	 * Emit event hook.
	 *
	 * @param string $event Event name.
	 * @param mixed  $data Payload.
	 * @return void
	 */
	public static function emit( string $event, $data = null ): void {
		$allowed_events = array(
			self::WORKFLOW_STARTED,
			self::WORKFLOW_PROGRESS,
			self::WORKFLOW_COMPLETED,
			self::WORKFLOW_FAILED,
			self::WORKFLOW_CANCELLED,
			self::WORKFLOW_RESUMED,
			self::WORKFLOW_RETRY,
		);
		if ( in_array( $event, $allowed_events, true ) ) {
			do_action( $event, $data ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
		}
	}
}
