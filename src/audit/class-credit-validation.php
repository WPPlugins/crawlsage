<?php
/**
 * Credit and Connection Validation Service.
 */

namespace CrawlSage\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class Credit_Validation {
	/**
	 * Fetch the last known CrawlSage credit balance for display only.
	 *
	 * @param bool $force_refresh Whether to force refresh from backend.
	 * @return int Credit balance.
	 */
	public function get_remaining_credits( bool $force_refresh = false ): int {
		$connected = (bool) get_option( 'crawlsage_connected', false );
		if ( ! $connected ) {
			return 0;
		}

		$last_synced    = (int) get_option( 'crawlsage_credits_last_synced_at', 0 );
		$should_refresh = $force_refresh || ( time() - $last_synced > 30 );

		if ( $should_refresh ) {
			$client  = new \CrawlSage\API\Client();
			$fetched = $client->fetch_credits();
			if ( null !== $fetched ) {
				return is_array( $fetched ) ? max( 0, (int) ( $fetched['credits'] ?? 0 ) ) : max( 0, (int) $fetched );
			}
		}

		$credits = get_option( 'crawlsage_credits', null );
		if ( null !== $credits ) {
			return max( 0, (int) $credits );
		}

		// A missing backend balance is not a local entitlement calculation. The
		// backend remains the only authority for whether a cloud audit can start.
		return 0;
	}
}
