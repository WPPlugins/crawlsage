<?php
/**
 * Rate Limiter and Throttler for CrawlSage API Layer.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage rate limiter component.
 */
class Rate_Limiter {

	/**
	 * Cache key.
	 *
	 * @var string
	 */
	private string $cache_key = 'crawlsage_rate_limit_until';

	/**
	 * Check if client is currently rate limited.
	 *
	 * @return bool
	 */
	public function is_limited(): bool {
		$until = (int) get_transient( $this->cache_key );
		return $until > time();
	}

	/**
	 * Record rate limit throttle backoff.
	 *
	 * @param int $retry_after_seconds Seconds to throttle.
	 * @return void
	 */
	public function set_limit( int $retry_after_seconds = 60 ): void {
		$seconds = max( 1, min( $retry_after_seconds, 3600 ) );
		set_transient( $this->cache_key, time() + $seconds, $seconds );
	}

	/**
	 * Get seconds remaining until rate limit expires.
	 *
	 * @return int
	 */
	public function get_remaining_seconds(): int {
		$until = (int) get_transient( $this->cache_key );
		return max( 0, $until - time() );
	}
}
