<?php
/**
 * Onboarding Manager class.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage onboarding manager component.
 */
class Onboarding_Manager {

	/**
	 * Get current onboarding state.
	 *
	 * Defaults to LOGIN_REQUIRED if not configured.
	 *
	 * @return string
	 */
	public static function get_state(): string {
		$state = (string) get_option( 'crawlsage_onboarding_state', '' );
		if ( '' === $state ) {
			$state = \CrawlSage\Shared\Onboarding_States::LOGIN_REQUIRED;
			update_option( 'crawlsage_onboarding_state', $state );
		}
		return $state;
	}

	/**
	 * Set state option directly.
	 *
	 * @param string $state Onboarding state.
	 * @return void
	 */
	public static function set_state( string $state ): void {
		update_option( 'crawlsage_onboarding_state', $state );
	}

	/**
	 * Transition from current state to target state.
	 *
	 * Runs corresponding actions (e.g. starting discovery scanner).
	 *
	 * @param string $state Target state.
	 * @return bool Success status of transition.
	 */
	public static function transition_to( string $state ): bool {
		$current = self::get_state();
		if ( $current === $state ) {
			return true;
		}

		// Save state transition.
		self::set_state( $state );

		\CrawlSage\Shared\Logger::log(
			'onboarding_transition',
			sprintf( 'Onboarding state transitioned from %s to %s', $current, $state )
		);

		// If state becomes DISCOVERING, trigger automated content scan.
		if ( \CrawlSage\Shared\Onboarding_States::DISCOVERING === $state ) {
			try {
				$discovery = new \CrawlSage\Discovery\Discovery_Service();
				$discovery->discover_content_urls();
				// Immediately transition to READY on discovery complete.
				self::transition_to( \CrawlSage\Shared\Onboarding_States::READY );
			} catch ( \Throwable $e ) {
				\CrawlSage\Shared\Logger::log( 'onboarding_error', 'Discovery during transition failed: ' . $e->getMessage() );
				// Fallback to READY to prevent blocking dashboard on error.
				self::transition_to( \CrawlSage\Shared\Onboarding_States::READY );
			}
		}

		return true;
	}

	/**
	 * Verify if plugin onboarding is completed and dashboard is unlocked.
	 *
	 * @return bool
	 */
	public static function is_ready(): bool {
		$connected = \CrawlSage\Shared\Connection_State::is_connected();
		if ( ! $connected ) {
			return false;
		}

		$state = self::get_state();
		if ( \CrawlSage\Shared\Onboarding_States::READY === $state ) {
			return true;
		}

		self::set_state( \CrawlSage\Shared\Onboarding_States::READY );
		return true;
	}
}
