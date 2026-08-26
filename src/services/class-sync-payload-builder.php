<?php
/**
 * Delta Change Detection & Payload Builder for CrawlSage Sync Engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

use CrawlSage\Discovery\URL_Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage sync payload builder component.
 */
class Sync_Payload_Builder {

	/**
	 * Build delta synchronization payload containing only changed or new URLs.
	 *
	 * @param int $limit Max items per batch chunk.
	 * @return Sync_DTO
	 */
	public static function build_delta_payload( int $limit = 100 ): Sync_DTO {
		$repo          = new URL_Repository();
		$discovered    = $repo->get_urls( array( 'limit' => $limit ) );
		$stored_hashes = (array) get_option( 'crawlsage_synced_hashes', array() );

		$delta_items = array();
		$new_hashes  = array();

		foreach ( $discovered as $item ) {
			$url  = (string) ( $item['url'] ?? '' );
			$hash = (string) ( $item['hash'] ?? md5( $url . '|' . ( $item['title'] ?? '' ) . '|' . ( $item['last_modified'] ?? '' ) ) );

			// Delta check: Skip if URL hash has not changed.
			if ( isset( $stored_hashes[ $url ] ) && $stored_hashes[ $url ] === $hash ) {
				continue;
			}

			$delta_items[] = array(
				'site_id'        => (string) get_option( 'crawlsage_site_id', '' ),
				'workspace_id'   => (string) get_option( 'crawlsage_workspace_id', '' ),
				'url'            => $url,
				'object_id'      => (int) ( $item['object_id'] ?? 0 ),
				'object_type'    => (string) ( $item['object_type'] ?? 'post' ),
				'title'          => (string) ( $item['title'] ?? '' ),
				'slug'           => (string) ( $item['slug'] ?? '' ),
				'status'         => (string) ( $item['status'] ?? 'publish' ),
				'canonical'      => (string) ( $item['canonical_url'] ?? $url ),
				'language'       => get_bloginfo( 'language' ),
				'last_modified'  => (string) ( $item['last_modified'] ?? current_time( 'mysql', true ) ),
				'hash'           => $hash,
				'seo_plugin'     => (string) ( $item['seo_provider'] ?? 'native' ),
				'wp_version'     => get_bloginfo( 'version' ),
				'plugin_version' => CRAWLSAGE_VERSION,
			);

			$new_hashes[ $url ] = $hash;
		}

		Sync_Events::emit( Sync_Events::DELTA_DETECTED, array( 'changed_count' => count( $delta_items ) ) );

		return new Sync_DTO(
			array(
				'url_items'   => $delta_items,
				'hash_deltas' => $new_hashes,
			)
		);
	}
}
