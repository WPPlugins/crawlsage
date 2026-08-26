<?php
/**
 * SEO adapter interface.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface SEO_Adapter {

	/**
	 * Adapter slug.
	 *
	 * @return string
	 */
	public function get_name(): string;

	/**
	 * Adapter availability.
	 *
	 * @return bool
	 */
	public function is_available(): bool;

	/**
	 * Whether adapter supports this target/fix pair.
	 *
	 * @param array  $target Target descriptor.
	 * @param string $fix_type Fix type.
	 * @return bool
	 */
	public function supports( array $target, string $fix_type ): bool;

	/**
	 * Read current value.
	 *
	 * @param array  $target Target descriptor.
	 * @param string $fix_type Fix type.
	 * @return string
	 */
	public function get_value( array $target, string $fix_type ): string;

	/**
	 * Apply value.
	 *
	 * @param array  $target Target descriptor.
	 * @param string $fix_type Fix type.
	 * @param string $value New value.
	 * @return bool
	 */
	public function set_value( array $target, string $fix_type, string $value ): bool;
}
