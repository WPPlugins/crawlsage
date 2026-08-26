<?php
/**
 * Recommendation Caching Layer for CrawlSage AI.
 *
 * @package CrawlSage
 */

namespace CrawlSage\AI;

use CrawlSage\Core\Cache_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage recommendation cache component.
 */
class Recommendation_Cache {

	/**
	 * Cache.
	 *
	 * @var Cache_Manager
	 */
	private Cache_Manager $cache;

	/**
	 * Constructor.
	 *
	 * @param Cache_Manager|null $cache Cache manager instance.
	 */
	public function __construct( ?Cache_Manager $cache = null ) {
		$this->cache = $cache ?? new Cache_Manager();
	}

	/**
	 * Generate cache key from audit payload fingerprint hash.
	 *
	 * @param array $payload Payload data.
	 * @return string
	 */
	public function get_cache_key( array $payload ): string {
		$fingerprint = md5( wp_json_encode( $payload ) );
		return 'ai_rec_' . $fingerprint;
	}

	/**
	 * Get cached recommendation collection if available.
	 *
	 * @param array $payload Payload data.
	 * @return Recommendation_Collection_DTO|null
	 */
	public function get( array $payload ): ?Recommendation_Collection_DTO {
		$key    = $this->get_cache_key( $payload );
		$cached = $this->cache->get( $key );

		if ( is_array( $cached ) ) {
			$collection = new Recommendation_Collection_DTO();
			foreach ( $cached as $item_data ) {
				$collection->add( new Recommendation_DTO( $item_data ) );
			}
			Recommendation_Events::emit( Recommendation_Events::CACHED, array( 'key' => $key ) );
			return $collection;
		}

		return null;
	}

	/**
	 * Save recommendation collection to cache.
	 *
	 * @param array                         $payload Payload data.
	 * @param Recommendation_Collection_DTO $collection Collection DTO.
	 * @param int                           $ttl TTL seconds.
	 * @return bool
	 */
	public function set( array $payload, Recommendation_Collection_DTO $collection, int $ttl = 86400 ): bool {
		$key  = $this->get_cache_key( $payload );
		$list = array();
		foreach ( $collection->items as $item ) {
			$list[] = $item->to_array();
		}
		return $this->cache->set( $key, $list, $ttl );
	}
}
