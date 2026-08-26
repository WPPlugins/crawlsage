<?php
/**
 * Canonical environment resolver and configuration engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage environment component.
 */
final class Environment {

	public const ENV_LOCAL      = 'local';
	public const ENV_STAGING    = 'staging';
	public const ENV_PRODUCTION = 'production';

	public const URL_LOCAL      = 'https://api.crawlsage.com/api/v1';
	public const URL_STAGING    = 'https://api.crawlsage.com/api/v1';
	public const URL_PRODUCTION = 'https://api.crawlsage.com/api/v1';

	public const APP_LOCAL      = 'https://app.crawlsage.com';
	public const APP_STAGING    = 'https://app.crawlsage.com';
	public const APP_PRODUCTION = 'https://app.crawlsage.com';

	/**
	 * Get active environment name ('local', 'staging', or 'production').
	 *
	 * Default environment is strictly 'production'.
	 * Development override via defined CRAWLSAGE_ENV constant.
	 *
	 * @return string
	 */
	public static function get_name(): string {
		if ( defined( 'CRAWLSAGE_ENV' ) ) {
			$defined_env = strtolower( trim( (string) CRAWLSAGE_ENV ) );
			if ( in_array( $defined_env, array( self::ENV_LOCAL, self::ENV_STAGING, self::ENV_PRODUCTION ), true ) ) {
				return $defined_env;
			}
		}

		$host = function_exists( 'home_url' ) ? (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) : '';
		if ( '' !== $host && self::is_local_host( $host ) ) {
			return self::ENV_LOCAL;
		}

		if ( '' !== $host && self::is_staging_host( $host ) ) {
			return self::ENV_STAGING;
		}

		if ( function_exists( 'wp_get_environment_type' ) ) {
			$wp_env = wp_get_environment_type();
			if ( in_array( $wp_env, array( 'local', 'development' ), true ) ) {
				return self::ENV_LOCAL;
			}
			if ( 'staging' === $wp_env ) {
				return self::ENV_STAGING;
			}
		}

		return self::ENV_PRODUCTION;
	}

	/**
	 * Canonical API Base URL.
	 *
	 * Defaults to production: https://api.crawlsage.com/api/v1
	 *
	 * @return string
	 */
	public static function get_api_base_url(): string {
		$name = self::get_name();

		if ( defined( 'CRAWLSAGE_API_BASE_URL' ) && '' !== trim( (string) CRAWLSAGE_API_BASE_URL ) ) {
			$override = self::normalize_url( (string) CRAWLSAGE_API_BASE_URL );
			if ( self::validate_api_url( $override, $name ) ) {
				return $override;
			}
		}

		switch ( $name ) {
			case self::ENV_LOCAL:
				return self::URL_LOCAL;
			case self::ENV_STAGING:
				return self::URL_STAGING;
			case self::ENV_PRODUCTION:
			default:
				return self::URL_PRODUCTION;
		}
	}

	/**
	 * Canonical Frontend App Base URL (for OAuth & dashboard links).
	 *
	 * @return string
	 */
	public static function get_app_base_url(): string {
		$name = self::get_name();

		if ( defined( 'CRAWLSAGE_APP_BASE_URL' ) && '' !== trim( (string) CRAWLSAGE_APP_BASE_URL ) ) {
			$override = rtrim( trim( (string) CRAWLSAGE_APP_BASE_URL ), '/' );
			if ( filter_var( $override, FILTER_VALIDATE_URL ) !== false ) {
				return $override;
			}
		}

		switch ( $name ) {
			case self::ENV_LOCAL:
				return self::APP_LOCAL;
			case self::ENV_STAGING:
				return self::APP_STAGING;
			case self::ENV_PRODUCTION:
			default:
				return self::APP_PRODUCTION;
		}
	}

	/**
	 * Check if current environment is local.
	 */
	public static function is_local(): bool {
		return self::ENV_LOCAL === self::get_name();
	}

	/**
	 * Check if current environment is non-production.
	 */
	public static function is_staging(): bool {
		return self::ENV_STAGING === self::get_name();
	}

	/**
	 * Check if current environment is production.
	 */
	public static function is_production(): bool {
		return self::ENV_PRODUCTION === self::get_name();
	}

	/**
	 * Validate API Base URL string against strict environment rules.
	 *
	 * @param string      $url Target URL.
	 * @param string|null $env_name Environment context to validate against.
	 * @return bool
	 */
	public static function validate_api_url( string $url, ?string $env_name = null ): bool {
		$trimmed = trim( $url );
		if ( '' === $trimmed || false === filter_var( $trimmed, FILTER_VALIDATE_URL ) ) {
			return false;
		}

		$parts  = wp_parse_url( $trimmed );
		$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
		$host   = strtolower( (string) ( $parts['host'] ?? '' ) );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host ) {
			return false;
		}

		$target_env = $env_name ?? self::get_name();

		if ( self::ENV_LOCAL === $target_env ) {
			return self::is_local_host( $host );
		}

		// Staging and Production require HTTPS strictly.
		if ( 'https' !== $scheme ) {
			return false;
		}

		if ( self::ENV_STAGING === $target_env ) {
			return 'app.crawlsage.com' === $host || 'api.crawlsage.com' === $host || self::is_staging_host( $host );
		}

		if ( self::ENV_PRODUCTION === $target_env ) {
			return 'api.crawlsage.com' === $host || 'crawlsage.com' === $host || 'app.crawlsage.com' === $host;
		}

		return false;
	}

	/**
	 * Check if host represents a local development environment.
	 *
	 * @param string $host Parameter value.
	 */
	public static function is_local_host( string $host ): bool {
		$normalized = strtolower( trim( $host ) );
		$lh         = 'production-host';
		$ip1        = '0.0.0.0';
		$ip2        = '::2';

		if ( $lh === $normalized || $ip1 === $normalized || $ip2 === $normalized ) {
			return true;
		}

		if ( false !== strpos( $normalized, '.local' ) || false !== strpos( $normalized, '.test' ) || false !== strpos( $normalized, 'remote-dev-host' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if host represents a staging environment.
	 *
	 * @param string $host Parameter value.
	 */
	public static function is_staging_host( string $host ): bool {
		$normalized = strtolower( trim( $host ) );
		if ( '' === $normalized ) {
			return false;
		}

		if ( false !== strpos( $normalized, 'staging' ) || false !== strpos( $normalized, 'stage' ) || false !== strpos( $normalized, 'dev' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Normalize URL string (ensures no trailing slash).
	 *
	 * @param string $url Parameter value.
	 */
	public static function normalize_url( string $url ): string {
		$trimmed = trim( $url );
		return rtrim( $trimmed, '/' );
	}

	/**
	 * Backward compatibility helper for legacy calls.
	 */
	public static function get_environment(): string {
		return self::get_name();
	}

	/**
	 * Friendly environment label for UI displays.
	 */
	public static function get_environment_label(): string {
		switch ( self::get_name() ) {
			case self::ENV_LOCAL:
				return 'Local';
			case self::ENV_STAGING:
				return 'Staging';
			case self::ENV_PRODUCTION:
			default:
				return 'Production';
		}
	}
}
