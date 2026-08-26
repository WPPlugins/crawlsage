<?php
/**
 * Audit Events Lifecycle Emitter for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage audit events component.
 */
class Audit_Events {

	public const AUDIT_STARTED  = 'crawlsage_audit_started';
	public const RULE_STARTED   = 'crawlsage_audit_rule_started';
	public const RULE_COMPLETED = 'crawlsage_audit_rule_completed';
	public const AUDIT_FINISHED = 'crawlsage_audit_finished';
	public const AUDIT_FAILED   = 'crawlsage_audit_failed';

	/**
	 * Dispatch event hook.
	 *
	 * @param string $event Event name constant.
	 * @param mixed  $data Payload.
	 * @return void
	 */
	public static function emit( string $event, $data = null ): void {
		$allowed_events = array(
			self::AUDIT_STARTED,
			self::RULE_STARTED,
			self::RULE_COMPLETED,
			self::AUDIT_FINISHED,
			self::AUDIT_FAILED,
		);
		if ( in_array( $event, $allowed_events, true ) ) {
			do_action( $event, $data ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
		}
	}
}
