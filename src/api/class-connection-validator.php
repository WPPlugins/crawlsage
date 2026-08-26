<?php
/**
 * Connection Validator for CrawlSage API Layer.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage connection validator component.
 */
class Connection_Validator {

	/**
	 * Validate connection prerequisite parameters before sending request.
	 *
	 * @param string $api_base_url API Base URL.
	 * @return bool
	 * @throws API_Exception If the operation fails.
	 */
	public static function validate( string $api_base_url ): bool {
		if ( '' === trim( $api_base_url ) || false === filter_var( $api_base_url, FILTER_VALIDATE_URL ) ) {
			throw API_Exception::transportError( 'Invalid CrawlSage API Base URL configuration.' );
		}

		$scheme = wp_parse_url( $api_base_url, PHP_URL_SCHEME );
		if ( 'https' !== $scheme && ! self::is_local_host( $api_base_url ) ) {
			throw API_Exception::transportError( 'CrawlSage API requires a secure HTTPS connection.' );
		}

		return true;
	}

	/**
	 * Check if host is local for dev environments.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private static function is_local_host( string $url ): bool {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		return \CrawlSage\Shared\Environment::is_local_host( (string) $host );
	}
}
