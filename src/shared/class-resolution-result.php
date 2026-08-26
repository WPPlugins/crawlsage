<?php
/**
 * Immutable resolution result wrapper.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage resolution result component.
 */
final class Resolution_Result {
	/**
	 * Data.
	 *
	 * @var array<string,mixed>
	 */
	private array $data;

	/**
	 * Data.
	 *
	 * @param array<string,mixed> $data Resolution data.
	 */
	public function __construct( array $data ) {
		$this->data = $data;
	}

	/**
	 * Handle the to array operation.
	 *
	 * @return array<string,mixed>
	 */
	public function to_array(): array {
		return $this->data;
	}
}
