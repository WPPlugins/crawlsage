<?php
/**
 * Discovery statistics and credit estimation helper.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage discovery statistics component.
 */
class Discovery_Statistics {
	/**
	 * Credit charge for one URL audit.
	 */
	public const CREDITS_PER_URL = 2;

	/**
	 * Mappings of credit multipliers per object type.
	 */
	public const CREDIT_MULTIPLIERS = array(
		'homepage'         => 1.0,
		'post'             => 1.0,
		'page'             => 1.0,
		'product'          => 1.0,
		'attachment'       => 1.0,
		'category'         => 1.0,
		'tag'              => 1.0,
		'author'           => 1.0,
		'custom_post_type' => 1.0,
	);

	/**
	 * Get credit multiplier for a content category type.
	 *
	 * @param string $type Content type.
	 * @return float
	 */
	public static function get_multiplier( string $type ): float {
		return (float) ( self::CREDIT_MULTIPLIERS[ $type ] ?? 1.0 );
	}

	/**
	 * Estimate credit cost for a category or number of items.
	 *
	 * @param string $type  Content type.
	 * @param int    $count Number of items.
	 * @return int Estimated credit cost (rounded up).
	 */
	public static function estimate_credits( string $type, int $count ): int {
		return max( 0, $count ) * self::CREDITS_PER_URL;
	}

	/**
	 * Get detailed stats and estimated credits for all categories.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_categories_stats(): array {
		$cache = new \CrawlSage\Discovery\Discovery_Cache();
		$stats = $cache->get_stats();

		$categories = array();

		foreach ( $stats as $type => $data ) {
			$count = (int) ( $data['count'] ?? 0 );
			if ( $count <= 0 ) {
				continue; // Omit empty or inactive content types.
			}

			$label = $data['meta']['label'] ?? '';
			if ( empty( $label ) ) {
				$default_labels = array(
					'homepage'   => __( 'Homepage', 'crawlsage' ),
					'post'       => __( 'Posts', 'crawlsage' ),
					'page'       => __( 'Pages', 'crawlsage' ),
					'product'    => __( 'Products', 'crawlsage' ),
					'attachment' => __( 'Images', 'crawlsage' ),
					'category'   => __( 'Categories', 'crawlsage' ),
					'tag'        => __( 'Tags', 'crawlsage' ),
					'author'     => __( 'Authors', 'crawlsage' ),
				);
				$raw_slug       = str_replace( array( 'cpt_', 'tax_' ), '', $type );
				$label          = $default_labels[ $type ] ?? ucfirst( $raw_slug );
			}

			$last_scan = $data['last_scan'] ?? $data['meta']['scanned_at'] ?? '';

			$categories[ $type ] = array(
				'label'             => $label,
				'count'             => $count,
				'last_scan'         => $last_scan,
				'estimated_credits' => self::estimate_credits( $type, $count ),
			);
		}

		return $categories;
	}
}
