<?php
/**
 * Provider dispatch contract.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface Provider_Dispatch {
	/**
	 * Handle the is rankmath available operation.
	 */
	public function is_rankmath_available(): bool;
	/**
	 * Handle the is yoast available operation.
	 */
	public function is_yoast_available(): bool;
	/**
	 * Handle the get active provider operation.
	 */
	public function get_active_provider(): string;
}
