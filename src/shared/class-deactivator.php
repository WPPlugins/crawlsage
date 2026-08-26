<?php
/**
 * Deactivation tasks for CrawlSage Connector.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage deactivator component.
 */
class Deactivator {

	/**
	 * Runs on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		// Remove every occurrence of CrawlSage's recurring hooks. Deactivation
		// preserves user data and credentials, but no scheduled work may run while
		// the plugin is inactive.
		foreach ( array( 'crawlsage_cleanup_logs', 'crawlsage_weekly_discovery_event' ) as $hook ) {
			$timestamp = wp_next_scheduled( $hook );
			while ( $timestamp ) {
				wp_unschedule_event( $timestamp, $hook );
				$timestamp = wp_next_scheduled( $hook );
			}
		}
	}
}
