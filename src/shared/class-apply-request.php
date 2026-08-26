<?php
/**
 * Immutable apply request wrapper.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage apply request component.
 */
final class Apply_Request {
	/**
	 * Data.
	 *
	 * @var array<string,mixed>
	 */
	private array $data;

	/**
	 * Data.
	 *
	 * @param array<string,mixed> $data Request data.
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
