<?php
/**
 * API Pipeline Event Emitter for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage api events component.
 */
class API_Events {

	public const BEFORE_REQUEST    = 'crawlsage_api_before_request';
	public const REQUEST_SENT      = 'crawlsage_api_request_sent';
	public const RESPONSE_RECEIVED = 'crawlsage_api_response_received';
	public const AUTH_FAILED       = 'crawlsage_api_auth_failed';
	public const RETRY_STARTED     = 'crawlsage_api_retry_started';
	public const RETRY_FINISHED    = 'crawlsage_api_retry_finished';
	public const CONNECTION_LOST   = 'crawlsage_api_connection_lost';
	public const HEARTBEAT_PASSED  = 'crawlsage_api_heartbeat_passed';

	/**
	 * Dispatch event.
	 *
	 * @param string $event Event name.
	 * @param mixed  $data Payload.
	 * @return void
	 */
	public static function emit( string $event, $data = null ): void {
		$allowed_events = array(
			self::BEFORE_REQUEST,
			self::REQUEST_SENT,
			self::RESPONSE_RECEIVED,
			self::AUTH_FAILED,
			self::RETRY_STARTED,
			self::RETRY_FINISHED,
			self::CONNECTION_LOST,
			self::HEARTBEAT_PASSED,
		);
		if ( in_array( $event, $allowed_events, true ) ) {
			do_action( $event, $data ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
		}
	}
}
