<?php
/**
 * Recommendation Collection DTO for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\AI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage recommendation collection dto component.
 */
class Recommendation_Collection_DTO {

	/**
	 * Collection items.
	 *
	 * @var array<int, Recommendation_DTO>
	 */
	public array $items = array();

	/**
	 * Total count.
	 *
	 * @var int
	 */
	public int $total_count = 0;

	/**
	 * Pending count.
	 *
	 * @var int
	 */
	public int $pending_count = 0;

	/**
	 * Approved count.
	 *
	 * @var int
	 */
	public int $approved_count = 0;

	/**
	 * Rejected count.
	 *
	 * @var int
	 */
	public int $rejected_count = 0;

	/**
	 * Add DTO item to collection.
	 *
	 * @param Recommendation_DTO $item Recommendation item.
	 * @return void
	 */
	public function add( Recommendation_DTO $item ): void {
		$this->items[] = $item;
		++$this->total_count;

		if ( 'pending' === $item->status ) {
			++$this->pending_count;
		} elseif ( 'approved' === $item->status ) {
			++$this->approved_count;
		} elseif ( 'rejected' === $item->status ) {
			++$this->rejected_count;
		}
	}

	/**
	 * Convert collection to array representation.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$list = array();
		foreach ( $this->items as $item ) {
			$list[] = $item->to_array();
		}

		return array(
			'total_count'     => $this->total_count,
			'pending_count'   => $this->pending_count,
			'approved_count'  => $this->approved_count,
			'rejected_count'  => $this->rejected_count,
			'recommendations' => $list,
		);
	}
}
