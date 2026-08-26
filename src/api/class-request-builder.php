<?php
/**
 * Request Builder for CrawlSage API Layer.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage request builder component.
 */
class Request_Builder {

	/**
	 * Build HTTP request arguments with headers and auth credentials.
	 *
	 * @param string $method HTTP method ('GET', 'POST', 'PUT', 'DELETE').
	 * @param array  $body Body payload array.
	 * @param array  $headers Custom headers.
	 * @param int    $timeout Timeout seconds.
	 * @return array<string, mixed>
	 */
	public static function build( string $method = 'GET', array $body = array(), array $headers = array(), int $timeout = 30 ): array {
		$site_id = (string) get_option( 'crawlsage_site_id', 'site_' . substr( md5( site_url() ), 0, 16 ) );
		$token   = \CrawlSage\Shared\Token_Vault::get_jwt_token();

		$default_headers = array(
			'Accept'                  => 'application/json',
			'Content-Type'            => 'application/json',
			'X-CrawlSage-Version'     => CRAWLSAGE_VERSION,
			'X-CrawlSage-WP-Version'  => get_bloginfo( 'version' ),
			'X-CrawlSage-PHP-Version' => PHP_VERSION,
			'X-CrawlSage-Site-URL'    => site_url(),
			'X-CrawlSage-Site-ID'     => $site_id,
		);

		if ( '' !== $token ) {
			$default_headers['Authorization'] = 'Bearer ' . $token;
		}
		$merged_headers = array_merge( $default_headers, $headers );

		$args = array(
			'method'      => strtoupper( $method ),
			'timeout'     => $timeout,
			'redirection' => 5,
			'httpversion' => '1.1',
			'blocking'    => true,
			'headers'     => $merged_headers,
			'sslverify'   => true,
		);

		if ( ! empty( $body ) && in_array( strtoupper( $method ), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
			$args['body'] = wp_json_encode( $body );
		}

		return $args;
	}
}
