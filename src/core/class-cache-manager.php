<?php
/**
 * Unified Cache Manager for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage cache manager component.
 */
class Cache_Manager {

	/**
	 * In-memory runtime cache store.
	 *
	 * @var array<string, mixed>
	 */
	private array $memory_cache = array();

	/**
	 * Cache group namespace.
	 *
	 * @var string
	 */
	private string $group = 'crawlsage';

	/**
	 * Retrieve cached item.
	 *
	 * @param string $key Cache key.
	 * @param mixed  $default_value Fallback value.
	 * @return mixed
	 */
	public function get( string $key, $default_value = null ) {
		if ( array_key_exists( $key, $this->memory_cache ) ) {
			return $this->memory_cache[ $key ];
		}

		// Try WP Object Cache.
		$found = false;
		$val   = wp_cache_get( $key, $this->group, false, $found );
		if ( $found && false !== $val ) {
			$this->memory_cache[ $key ] = $val;
			return $val;
		}

		// Fallback to Transients.
		$transient_val = get_transient( 'crawlsage_' . $key );
		if ( false !== $transient_val ) {
			$this->memory_cache[ $key ] = $transient_val;
			return $transient_val;
		}

		return $default_value;
	}

	/**
	 * Store item in cache.
	 *
	 * @param string $key Cache key.
	 * @param mixed  $value Cache value.
	 * @param int    $ttl Time to live in seconds.
	 * @return bool
	 */
	public function set( string $key, $value, int $ttl = 3600 ): bool {
		$this->memory_cache[ $key ] = $value;
		wp_cache_set( $key, $value, $this->group, $ttl );
		return set_transient( 'crawlsage_' . $key, $value, $ttl );
	}

	/**
	 * Delete item from cache.
	 *
	 * @param string $key Cache key.
	 * @return bool
	 */
	public function delete( string $key ): bool {
		unset( $this->memory_cache[ $key ] );
		wp_cache_delete( $key, $this->group );
		return delete_transient( 'crawlsage_' . $key );
	}

	/**
	 * Remember cached item or compute and cache closure result.
	 *
	 * @param string   $key Cache key.
	 * @param int      $ttl Time to live.
	 * @param callable $callback Closure computing value.
	 * @return mixed
	 */
	public function remember( string $key, int $ttl, callable $callback ) {
		$value = $this->get( $key );
		if ( null !== $value ) {
			return $value;
		}

		$computed = call_user_func( $callback );
		$this->set( $key, $computed, $ttl );
		return $computed;
	}
}
