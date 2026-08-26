<?php
/**
 * URL discovery engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage url discovery component.
 */
class URL_Discovery {

	/**
	 * Repository instance.
	 *
	 * @var \CrawlSage\Discovery\URL_Repository
	 */
	private \CrawlSage\Discovery\URL_Repository $repository;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repository = new \CrawlSage\Discovery\URL_Repository();
	}

	/**
	 * Run discovery and persist URLs.
	 *
	 * @return int Number of processed URL rows.
	 */
	public function discover_all(): int {
		$processed  = 0;
		$processed += $this->process_discovered_item(
			array(
				'url'            => home_url( '/' ),
				'object_type'    => 'homepage',
				'object_subtype' => 'home',
				'object_id'      => 0,
				'source'         => 'core',
				'editable'       => 0,
				'indexable'      => 1,
			)
		);

		$processed += $this->discover_post_type_urls( 'post' );
		$processed += $this->discover_post_type_urls( 'page' );

		$public_post_types = get_post_types(
			array(
				'public' => true,
			),
			'names'
		);

		foreach ( $public_post_types as $post_type ) {
			if ( in_array( $post_type, array( 'post', 'page', 'attachment' ), true ) ) {
				continue;
			}
			$processed += $this->discover_post_type_urls( $post_type );
		}

		$processed += $this->discover_taxonomy_urls( 'category' );
		$processed += $this->discover_taxonomy_urls( 'post_tag' );

		$public_taxonomies = get_taxonomies(
			array(
				'public' => true,
			),
			'names'
		);

		foreach ( $public_taxonomies as $taxonomy ) {
			if ( in_array( $taxonomy, array( 'category', 'post_tag', 'post_format' ), true ) ) {
				continue;
			}
			$processed += $this->discover_taxonomy_urls( $taxonomy );
		}

		update_option( 'crawlsage_last_url_discovery_at', current_time( 'mysql', true ) );

		\CrawlSage\Shared\Logger::log(
			'url_discovery_success',
			'URL discovery completed successfully.',
			array(
				'processed' => $processed,
			)
		);

		return $processed;
	}

	/**
	 * Discover published URLs for a post type.
	 *
	 * @param string $post_type Post type slug.
	 * @return int
	 */
	private function discover_post_type_urls( string $post_type ): int {
		$processed = 0;
		$page      = 1;
		$per_page  = 250;

		do {
			$ids = get_posts(
				array(
					'post_type'              => $post_type,
					'post_status'            => 'publish',
					'fields'                 => 'ids',
					'posts_per_page'         => $per_page,
					'paged'                  => $page,
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'suppress_filters'       => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- Required to discover all published post URLs regardless of multilingual/translation query filters.
				)
			);

			if ( ! is_array( $ids ) || empty( $ids ) ) {
				break;
			}

			$id_count = count( $ids );
			foreach ( $ids as $post_id ) {
				$url = get_permalink( (int) $post_id );
				if ( ! is_string( $url ) || '' === $url ) {
					continue;
				}

				$processed += $this->process_discovered_item(
					array(
						'url'            => $url,
						'object_type'    => 'post',
						'object_subtype' => $post_type,
						'object_id'      => (int) $post_id,
						'source'         => 'wp_posts',
						'editable'       => 1,
						'indexable'      => 1,
					)
				);
			}

			++$page;
		} while ( $id_count === $per_page );

		return $processed;
	}

	/**
	 * Discover public term archive URLs.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return int
	 */
	private function discover_taxonomy_urls( string $taxonomy ): int {
		$processed = 0;
		$offset    = 0;
		$number    = 250;

		do {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => $number,
					'offset'     => $offset,
				)
			);

			if ( is_wp_error( $terms ) || ! is_array( $terms ) || empty( $terms ) ) {
				break;
			}

			$term_count = count( $terms );
			foreach ( $terms as $term ) {
				if ( ! $term instanceof \WP_Term ) {
					continue;
				}

				$url = get_term_link( $term );
				if ( is_wp_error( $url ) || ! is_string( $url ) || '' === $url ) {
					continue;
				}

				$processed += $this->process_discovered_item(
					array(
						'url'            => $url,
						'object_type'    => 'term',
						'object_subtype' => $taxonomy,
						'object_id'      => (int) $term->term_id,
						'source'         => 'wp_terms',
						'editable'       => 1,
						'indexable'      => 1,
					)
				);
			}

			$offset += $number;
		} while ( $term_count === $number );

		return $processed;
	}

	/**
	 * Persist one discovered item.
	 *
	 * @param array<string,mixed> $item URL item.
	 * @return int
	 */
	private function process_discovered_item( array $item ): int {
		$this->repository->upsert_url( $item );
		return 1;
	}
}
