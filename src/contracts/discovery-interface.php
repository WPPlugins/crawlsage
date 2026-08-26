<?php
/**
 * Discovery Engine Interface Contract for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface Discovery_Interface {

	/**
	 * Run full site URL discovery scan.
	 *
	 * @return int Total processed URLs.
	 */
	public function discover_all(): int;

	/**
	 * Run single batch/chunk chunked URL scan.
	 *
	 * @param int $offset Offset.
	 * @param int $limit Limit batch count.
	 * @return array{processed: int, remaining: int, status: string}
	 */
	public function discover_chunk( int $offset = 0, int $limit = 100 ): array;

	/**
	 * Refresh or discover a single URL item by ID and object type.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $object_type Object type ('post', 'term', 'author', etc).
	 * @return bool
	 */
	public function refresh_item( int $object_id, string $object_type ): bool;

	/**
	 * Get summary statistics for discovered inventory.
	 *
	 * @return array<string, mixed>
	 */
	public function get_statistics(): array;
}
