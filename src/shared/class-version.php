<?php
/**
 * Centralized version helper.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage version component.
 */
final class Version {
	/**
	 * Get current plugin version.
	 */
	public static function current(): string {
		if ( defined( 'CRAWLSAGE_PLUGIN_VERSION' ) ) {
			return (string) CRAWLSAGE_PLUGIN_VERSION;
		}

		if ( defined( 'CRAWLSAGE_VERSION' ) ) {
			return (string) CRAWLSAGE_VERSION;
		}

		return '0.0.0';
	}

	/**
	 * Compare two semantic versions.
	 *
	 * @param string $left Parameter value.
	 * @param string $right Parameter value.
	 * @param string $operator Parameter value.
	 */
	public static function compare( string $left, string $right, string $operator = '>=' ): bool {
		return version_compare( $left, $right, $operator );
	}

	/**
	 * Check whether current plugin version is newer than provided version.
	 *
	 * @param string $version Parameter value.
	 */
	public static function is_newer_than( string $version ): bool {
		return self::compare( self::current(), $version, '>' );
	}

	/**
	 * Check whether current plugin version is older than provided version.
	 *
	 * @param string $version Parameter value.
	 */
	public static function is_older_than( string $version ): bool {
		return self::compare( self::current(), $version, '<' );
	}

	/**
	 * Return update/migration marker option key for a specific version.
	 *
	 * @param string $version Parameter value.
	 */
	public static function migration_key( string $version ): string {
		return 'crawlsage_migrated_' . sanitize_key( str_replace( '.', '_', $version ) );
	}
}
