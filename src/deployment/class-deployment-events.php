<?php
/**
 * Deployment Events Emitter for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage deployment events component.
 */
class Deployment_Events {

	public const DEPLOYMENT_STARTED   = 'crawlsage_deployment_started';
	public const DEPLOYMENT_VALIDATED = 'crawlsage_deployment_validated';
	public const DEPLOYMENT_PREVIEWED = 'crawlsage_deployment_previewed';
	public const DEPLOYMENT_COMPLETED = 'crawlsage_deployment_completed';
	public const DEPLOYMENT_FAILED    = 'crawlsage_deployment_failed';
	public const ROLLBACK_STARTED     = 'crawlsage_rollback_started';
	public const ROLLBACK_COMPLETED   = 'crawlsage_rollback_completed';
	public const ROLLBACK_FAILED      = 'crawlsage_rollback_failed';

	/**
	 * Emit event hook.
	 *
	 * @param string $event Event name.
	 * @param mixed  $data Payload.
	 * @return void
	 */
	public static function emit( string $event, $data = null ): void {
		$allowed_events = array(
			self::DEPLOYMENT_STARTED,
			self::DEPLOYMENT_VALIDATED,
			self::DEPLOYMENT_PREVIEWED,
			self::DEPLOYMENT_COMPLETED,
			self::DEPLOYMENT_FAILED,
			self::ROLLBACK_STARTED,
			self::ROLLBACK_COMPLETED,
			self::ROLLBACK_FAILED,
		);
		if ( in_array( $event, $allowed_events, true ) ) {
			do_action( $event, $data ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
		}
	}
}
