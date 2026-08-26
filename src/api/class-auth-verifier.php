<?php
/**
 * CrawlSage request auth verifier.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage auth verifier component.
 */
class Auth_Verifier {
	/**
	 * Get normalized request headers.
	 *
	 * @param \WP_REST_Request|null $request Optional request.
	 * @return array<string,string>
	 */
	public function get_headers( $request = null ): array {
		$headers = array();

		if ( is_object( $request ) && method_exists( $request, 'get_headers' ) ) {
			$request_headers = $request->get_headers();
			if ( is_array( $request_headers ) ) {
				foreach ( $request_headers as $key => $value ) {
					$header_key = strtolower( str_replace( '_', '-', (string) $key ) );
					if ( is_array( $value ) ) {
						$headers[ $header_key ] = isset( $value[0] ) ? (string) $value[0] : '';
					} else {
						$headers[ $header_key ] = (string) $value;
					}
				}
			}
		}

		if ( function_exists( 'getallheaders' ) ) {
			$server_headers = getallheaders();
			if ( is_array( $server_headers ) ) {
				foreach ( $server_headers as $key => $value ) {
					$headers[ strtolower( (string) $key ) ] = (string) $value;
				}
			}
		}

		foreach ( $_SERVER as $key => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( 0 === strpos( (string) $key, 'HTTP_' ) ) {
				$header_key             = strtolower( str_replace( '_', '-', substr( (string) $key, 5 ) ) );
				$headers[ $header_key ] = (string) $value;
			}
		}

		return $headers;
	}

	/**
	 * Get raw request body.
	 *
	 * @param \WP_REST_Request|null $request Optional request.
	 * @return string
	 */
	public function get_raw_body( $request = null ): string {
		if ( is_object( $request ) && method_exists( $request, 'get_body' ) ) {
			$body = (string) $request->get_body();
			if ( '' !== $body ) {
				return $body;
			}
		}

		$raw_body = file_get_contents( 'php://input' );
		if ( is_string( $raw_body ) && '' !== $raw_body ) {
			return $raw_body;
		}

		return '';
	}

	/**
	 * Build canonical signature payload.
	 *
	 * @param string $method HTTP method.
	 * @param string $path Request path.
	 * @param string $timestamp Timestamp header.
	 * @param string $body Raw body.
	 * @return string
	 */
	public function build_payload( string $method, string $path, string $timestamp, string $body ): string {
		return strtoupper( $method ) . "\n" .
			$path . "\n" .
			$timestamp . "\n" .
			$body;
	}

	/**
	 * Validate signature hash.
	 *
	 * @param string $received_signature Received signature.
	 * @param string $payload Canonical payload.
	 * @param string $shared_secret Shared secret.
	 * @return array{valid:bool,expected_signature:string}
	 */
	public function validate_signature( string $received_signature, string $payload, string $shared_secret ): array {
		$expected_signature = hash_hmac( 'sha256', $payload, $shared_secret );
		return array(
			'valid'              => hash_equals( $expected_signature, $received_signature ),
			'expected_signature' => $expected_signature,
		);
	}

	/**
	 * Validate request timestamp within accepted skew.
	 *
	 * @param string $timestamp Timestamp string.
	 * @param int    $max_age_seconds Allowed age seconds.
	 * @return array{valid:bool,reason:string,time_delta:int|null}
	 */
	public function validate_timestamp( string $timestamp, int $max_age_seconds = 300 ): array {
		if ( '' === $timestamp || ! ctype_digit( $timestamp ) ) {
			return array(
				'valid'      => false,
				'reason'     => \CrawlSage\Shared\Error_Codes::INVALID_TIMESTAMP,
				'time_delta' => null,
			);
		}

		$timestamp_int = (int) $timestamp;
		$time_delta    = abs( time() - $timestamp_int );
		if ( $time_delta > $max_age_seconds ) {
			return array(
				'valid'      => false,
				'reason'     => \CrawlSage\Shared\Error_Codes::REQUEST_EXPIRED,
				'time_delta' => $time_delta,
			);
		}

		return array(
			'valid'      => true,
			'reason'     => '',
			'time_delta' => $time_delta,
		);
	}
}
