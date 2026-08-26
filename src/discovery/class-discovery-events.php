<?php
/**
 * Discovery Events Lifecycle Emitter for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage discovery events component.
 */
class Discovery_Events {

	public const STARTED      = 'crawlsage_discovery_started';
	public const COMPLETED    = 'crawlsage_discovery_completed';
	public const ITEM_FOUND   = 'crawlsage_url_discovered';
	public const ITEM_UPDATED = 'crawlsage_url_updated';
	public const ITEM_DELETED = 'crawlsage_url_deleted';

	/**
	 * Emit a discovery event.
	 *
	 * @param string $event Event name constant.
	 * @param mixed  $data Data payload.
	 * @return void
	 */
	public static function emit( string $event, $data = null ): void {
		$allowed_events = array(
			self::STARTED,
			self::COMPLETED,
			self::ITEM_FOUND,
			self::ITEM_UPDATED,
			self::ITEM_DELETED,
		);
		if ( in_array( $event, $allowed_events, true ) ) {
			do_action( $event, $data ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
		}
	}
}
