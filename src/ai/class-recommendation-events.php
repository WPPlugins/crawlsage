<?php
/**
 * Recommendation Events Emitter for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\AI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage recommendation events component.
 */
class Recommendation_Events {

	public const REQUESTED = 'crawlsage_recommendation_requested';
	public const RECEIVED  = 'crawlsage_recommendation_received';
	public const CACHED    = 'crawlsage_recommendation_cached';
	public const APPROVED  = 'crawlsage_recommendation_approved';
	public const REJECTED  = 'crawlsage_recommendation_rejected';
	public const EXPIRED   = 'crawlsage_recommendation_expired';

	/**
	 * Emit event.
	 *
	 * @param string $event Event name.
	 * @param mixed  $data Payload.
	 * @return void
	 */
	public static function emit( string $event, $data = null ): void {
		$allowed_events = array(
			self::REQUESTED,
			self::RECEIVED,
			self::CACHED,
			self::APPROVED,
			self::REJECTED,
			self::EXPIRED,
		);
		if ( in_array( $event, $allowed_events, true ) ) {
			do_action( $event, $data ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
		}
	}
}
