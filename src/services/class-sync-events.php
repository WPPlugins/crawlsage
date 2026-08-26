<?php
/**
 * Synchronization Event Lifecycle Emitter for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage sync events component.
 */
class Sync_Events {

	public const SYNC_STARTED     = 'crawlsage_sync_started';
	public const PAYLOAD_PREPARED = 'crawlsage_sync_payload_prepared';
	public const DELTA_DETECTED   = 'crawlsage_sync_delta_detected';
	public const BATCH_UPLOADED   = 'crawlsage_sync_batch_uploaded';
	public const JOB_CREATED      = 'crawlsage_sync_job_created';
	public const JOB_COMPLETED    = 'crawlsage_sync_job_completed';
	public const SYNC_FAILED      = 'crawlsage_sync_failed';

	/**
	 * Emit event.
	 *
	 * @param string $event Event name.
	 * @param mixed  $data Payload data.
	 * @return void
	 */
	public static function emit( string $event, $data = null ): void {
		$allowed_events = array(
			self::SYNC_STARTED,
			self::PAYLOAD_PREPARED,
			self::DELTA_DETECTED,
			self::BATCH_UPLOADED,
			self::JOB_CREATED,
			self::JOB_COMPLETED,
			self::SYNC_FAILED,
		);
		if ( in_array( $event, $allowed_events, true ) ) {
			do_action( $event, $data ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
		}
	}
}
