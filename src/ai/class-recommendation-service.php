<?php
/**
 * AI Recommendation Service for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\AI;

use CrawlSage\API\Client;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage recommendation service component.
 */
class Recommendation_Service {

	/**
	 * Api client.
	 *
	 * @var Client
	 */
	private Client $api_client;
	/**
	 * Cache.
	 *
	 * @var Recommendation_Cache
	 */
	private Recommendation_Cache $cache;

	/**
	 * Constructor.
	 *
	 * @param Client|null               $api_client API Client.
	 * @param Recommendation_Cache|null $cache Cache manager.
	 */
	public function __construct( ?Client $api_client = null, ?Recommendation_Cache $cache = null ) {
		$this->api_client = $api_client ?? new Client();
		$this->cache      = $cache ?? new Recommendation_Cache();
	}

	/**
	 * Request AI recommendations for audit findings.
	 *
	 * @param array<string, mixed> $audit_data Audit findings.
	 * @return Recommendation_Collection_DTO
	 */
	public function generate_recommendations( array $audit_data ): Recommendation_Collection_DTO {
		$payload = Recommendation_Builder::build_payload( $audit_data );

		// Check cache.
		$cached = $this->cache->get( $payload );
		if ( null !== $cached ) {
			return $cached;
		}

		Recommendation_Events::emit( Recommendation_Events::REQUESTED, $payload );

		try {
			$dto        = $this->api_client->post( '/ai/recommendations', $payload );
			$collection = new Recommendation_Collection_DTO();

			if ( $dto->success && ! empty( $dto->data['recommendations'] ) ) {
				foreach ( (array) $dto->data['recommendations'] as $rec ) {
					$collection->add( new Recommendation_DTO( (array) $rec ) );
				}
			} else {
				// Fallback deterministic recommendation generation.
					$this->populate_fallback_recommendations( $collection, $audit_data );
			}

			$this->cache->set( $payload, $collection );
			Recommendation_Events::emit( Recommendation_Events::RECEIVED, $collection->to_array() );

			return $collection;
		} catch ( \Throwable $e ) {
			$collection = new Recommendation_Collection_DTO();
			$this->populate_fallback_recommendations( $collection, $audit_data );
			return $collection;
		}
	}

	/**
	 * Populate deterministic recommendations fallback when cloud API is un-configured.
	 *
	 * @param Recommendation_Collection_DTO $collection Collection DTO.
	 * @param array                         $audit_data Audit findings.
	 * @return void
	 */
	private function populate_fallback_recommendations( Recommendation_Collection_DTO $collection, array $audit_data ): void {
		$url       = (string) ( $audit_data['url'] ?? '' );
		$object_id = (int) ( $audit_data['object_id'] ?? 0 );
		$findings  = (array) ( $audit_data['findings'] ?? array() );

		foreach ( $findings as $finding ) {
			if ( 'fail' === ( $finding['status'] ?? '' ) || 'warning' === ( $finding['status'] ?? '' ) ) {
				$type = strtolower( (string) ( $finding['rule_name'] ?? 'general' ) );
				$collection->add(
					new Recommendation_DTO(
						array(
							'url_id'               => (string) $object_id,
							'url'                  => $url,
							'content_id'           => $object_id,
							'issue_type'           => $type,
							'title_recommendation' => sprintf( 'Optimized %s Title | CrawlSage AI', get_bloginfo( 'name' ) ),
							'meta_description_recommendation' => 'Explore updated SEO recommendations optimized for improved click-through rates and search visibility.',
							'reasoning'            => (string) ( $finding['description'] ?? 'Rule violation detected during audit.' ),
							'priority'             => (string) ( $finding['severity'] ?? 'high' ),
							'status'               => 'pending',
						)
					)
				);
			}
		}
	}
}
