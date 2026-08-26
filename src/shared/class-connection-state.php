<?php
/**
 * Connection State Machine for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage connection state component.
 */
class Connection_State {

	public const NOT_CONNECTED = 'NOT_CONNECTED';
	public const CONNECTING    = 'CONNECTING';
	public const CONNECTED     = 'CONNECTED';
	public const DISCONNECTING = 'DISCONNECTING';

	/**
	 * Get current connection state.
	 *
	 * @return string
	 */
	public static function get_state(): string {
		$connected   = (bool) get_option( 'crawlsage_connected', false );
		$jwt_token   = class_exists( '\CrawlSage\Shared\Token_Vault' ) ? \CrawlSage\Shared\Token_Vault::get_jwt_token() : '';
		$hmac_secret = class_exists( '\CrawlSage\Shared\Token_Vault' ) ? \CrawlSage\Shared\Token_Vault::get_hmac_secret() : '';

		if ( $connected && '' !== $jwt_token && '' !== $hmac_secret ) {
			return self::CONNECTED;
		}

		return self::NOT_CONNECTED;
	}

	/**
	 * Check if site is fully connected.
	 *
	 * @return bool
	 */
	public static function is_connected(): bool {
		return self::CONNECTED === self::get_state();
	}

	/**
	 * Reset all connection credentials and options.
	 *
	 * @return void
	 */
	public static function reset_connection(): void {
		delete_option( 'crawlsage_connected' );
		delete_option( 'crawlsage_site_id' );
		delete_option( 'crawlsage_access_token' );
		delete_option( 'crawlsage_connection_key' );
		delete_option( 'crawlsage_connected_at' );
		delete_option( 'crawlsage_last_sync_at' );
		delete_option( 'crawlsage_connected_email' );
		delete_option( 'crawlsage_credits' );
		delete_option( 'crawlsage_credits_last_synced_at' );
		delete_option( 'crawlsage_plan' );
		delete_option( 'crawlsage_last_url_discovery_at' );

		// Clear Token Vault.
		if ( class_exists( '\CrawlSage\Shared\Token_Vault' ) ) {
			\CrawlSage\Shared\Token_Vault::clear_tokens();
		}

		// Reset Onboarding State.
		if ( class_exists( '\CrawlSage\Shared\Onboarding_Manager' ) ) {
			\CrawlSage\Shared\Onboarding_Manager::set_state( \CrawlSage\Shared\Onboarding_States::LOGIN_REQUIRED );
		}

		if ( class_exists( '\CrawlSage\Shared\Logger' ) ) {
			\CrawlSage\Shared\Logger::log( 'disconnection_success', 'Website disconnected and credentials cleared.' );
		}
	}
}
