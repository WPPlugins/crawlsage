<?php
/**
 * Request authentication for CrawlSage signed requests.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage auth component.
 */
class Auth {

	/**
	 * Verify HMAC signature for signed CrawlSage requests.
	 *
	 * Canonical signature payload:
	 * METHOD + "\n" + PATH + "\n" + TIMESTAMP + "\n" + RAW_BODY
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return true|\WP_Error
	 */
	public static function verify_signature( \WP_REST_Request $request ) {
		$verifier = new \CrawlSage\API\Auth_Verifier();
		$headers  = $verifier->get_headers( $request );

		$verifier  = new \CrawlSage\API\Auth_Verifier();
		$headers   = $verifier->get_headers( $request );
		$site_id   = self::get_header( $headers, array( 'x-crawlsage-site-id', 'x-crawlsage-siteid' ) );
		$timestamp = self::get_header( $headers, array( 'x-crawlsage-timestamp' ) );
		$signature = self::get_header( $headers, array( 'x-crawlsage-signature' ) );
		$method    = strtoupper( (string) $request->get_method() );
		$path      = self::resolve_request_path( $request );
		$body      = $verifier->get_raw_body( $request );
		$payload   = $verifier->build_payload( $method, $path, $timestamp, $body );

		if ( '' === $site_id || '' === $timestamp || '' === $signature ) {
			self::log_invalid_signature( \CrawlSage\Shared\Error_Codes::MISSING_HEADERS, $request, $headers, $payload, '', '' );
			return self::unauthorized_error( \CrawlSage\Shared\Error_Codes::MISSING_HEADERS );
		}

		$timestamp_validation = $verifier->validate_timestamp( $timestamp, 300 );
		if ( ! $timestamp_validation['valid'] ) {
			self::log_invalid_signature( $timestamp_validation['reason'], $request, $headers, $payload, '', '', (int) $timestamp_validation['time_delta'] );
			return self::unauthorized_error( $timestamp_validation['reason'] );
		}

		$hmac_secret = class_exists( '\\CrawlSage\\Shared\\Token_Vault' )
			? \CrawlSage\Shared\Token_Vault::get_hmac_secret()
			: '';

		if ( '' === $hmac_secret ) {
			self::log_invalid_signature( \CrawlSage\Shared\Error_Codes::SECRET_MISSING, $request, $headers, $payload, '', '' );
			return self::unauthorized_error( \CrawlSage\Shared\Error_Codes::SECRET_MISSING );
		}

		$route           = (string) $request->get_route();
		$canonical_route = '/wp-json' . ( ( '' !== $route && '/' !== $route[0] ) ? '/' : '' ) . $route;
		$candidate_paths = array_filter(
			array_unique(
				array(
					$canonical_route,
					$path,
				)
			)
		);

		$signature_check = array(
			'valid'              => false,
			'expected_signature' => '',
		);
		$expected        = '';

		foreach ( $candidate_paths as $cand_path ) {
			$cand_payload = $verifier->build_payload( $method, $cand_path, $timestamp, $body );
			$check        = $verifier->validate_signature( $signature, $cand_payload, $hmac_secret );
			if ( $check['valid'] ) {
				$signature_check = $check;
				$expected        = $check['expected_signature'];
				$path            = $cand_path;
				$payload         = $cand_payload;
				break;
			}
		}

		if ( ! $signature_check['valid'] ) {
			$log_method  = self::sanitize_log_value( $method, 16 );
			$log_path    = self::sanitize_log_value( $path, 200 );
			$log_site_id = self::sanitize_log_value( $site_id, 64 );
			if ( self::auth_failure_log_allowed() ) {
				\CrawlSage\Shared\Logger::log( 'signature_fail', sprintf( 'method=%s | path=%s | site_id=%s', $log_method, $log_path, $log_site_id ), array(), \CrawlSage\Shared\Logger::LEVEL_ERROR );
			}
			self::log_invalid_signature( \CrawlSage\Shared\Error_Codes::INVALID_SIGNATURE, $request, $headers, $payload, $signature, $expected, (int) $timestamp_validation['time_delta'] );
			return self::unauthorized_error( \CrawlSage\Shared\Error_Codes::INVALID_SIGNATURE );
		}

		$replay_key = 'crawlsage_replay_' . hash( 'sha256', $method . '|' . $path . '|' . $timestamp . '|' . $signature );
		if ( get_transient( $replay_key ) ) {
			self::log_invalid_signature( \CrawlSage\Shared\Error_Codes::REPLAY_DETECTED, $request, $headers, $payload, $signature, $expected, (int) $timestamp_validation['time_delta'] );
			return self::unauthorized_error( \CrawlSage\Shared\Error_Codes::REPLAY_DETECTED );
		}

		set_transient( $replay_key, 1, 10 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Build debug-auth response payload.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return array<string,mixed>
	 */
	public static function debug_auth_payload( \WP_REST_Request $request ): array {
		$verifier = new \CrawlSage\API\Auth_Verifier();
		$headers  = $verifier->get_headers( $request );

		$signature = self::get_header( $headers, array( 'x-crawlsage-signature' ) );
		$timestamp = self::get_header( $headers, array( 'x-crawlsage-timestamp' ) );
		$method    = strtoupper( (string) $request->get_method() );
		$path      = self::resolve_request_path( $request );
		$body      = $verifier->get_raw_body( $request );
		$payload   = $verifier->build_payload( $method, $path, $timestamp, $body );
		$secret    = \CrawlSage\Shared\Token_Vault::get_hmac_secret();
		$check     = $verifier->validate_signature( $signature, $payload, $secret );

		return array(
			'request_path'              => self::sanitize_log_value( $path, 200 ),
			'request_method'            => $method,
			'timestamp_present'         => '' !== $timestamp,
			'received_signature_prefix' => '' !== $signature ? substr( $signature, 0, 4 ) . '****' : '',
			'expected_signature_prefix' => '' !== (string) $check['expected_signature'] ? substr( (string) $check['expected_signature'], 0, 4 ) . '****' : '',
			'match'                     => (bool) $check['valid'],
		);
	}

	/**
	 * Resolve canonical request path.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return string
	 */
	private static function resolve_request_path( \WP_REST_Request $request ): string {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' !== $request_uri ) {
			$path = wp_parse_url( $request_uri, PHP_URL_PATH );
			if ( is_string( $path ) && '' !== $path ) {
				return $path;
			}
		}

		$route = (string) $request->get_route();
		if ( '' !== $route && '/' !== $route[0] ) {
			$route = '/' . $route;
		}
		return '/wp-json' . $route;
	}

	/**
	 * Get first non-empty header by aliases.
	 *
	 * @param array<string,string> $headers Headers.
	 * @param array<int,string>    $aliases Aliases.
	 * @return string
	 */
	private static function get_header( array $headers, array $aliases ): string {
		foreach ( $aliases as $alias ) {
			if ( isset( $headers[ $alias ] ) ) {
				$value = trim( (string) $headers[ $alias ] );
				if ( '' !== $value ) {
					return $value;
				}
			}
		}
		return '';
	}

	/**
	 * Build unauthorized error.
	 *
	 * @param string $reason Reason code.
	 * @return \WP_Error
	 */
	private static function unauthorized_error( string $reason ): \WP_Error {
		$data = array(
			'status' => 401,
			'code'   => $reason,
		);
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$data['reason'] = $reason;
		}
		return new \WP_Error( \CrawlSage\Shared\Error_Codes::CRAWLSAGE_UNAUTHORIZED, __( 'Unauthorized request.', 'crawlsage' ), $data );
	}

	/**
	 * Log auth verification failure.
	 *
	 * @param string               $reason Failure reason.
	 * @param \WP_REST_Request     $request Request.
	 * @param array<string,string> $headers Normalized headers.
	 * @param string               $payload Canonical payload.
	 * @param string               $received_signature Received signature.
	 * @param string               $expected_signature Expected signature.
	 * @param int|null             $time_delta Timestamp delta.
	 * @return void
	 */
	private static function log_invalid_signature( string $reason, \WP_REST_Request $request, array $headers, string $payload, string $received_signature, string $expected_signature, ?int $time_delta = null ): void {
		$debug_enabled = self::is_debug_enabled();

		// No CrawlSage headers at all is anonymous traffic, not a signing attempt.
		if ( \CrawlSage\Shared\Error_Codes::MISSING_HEADERS === $reason && ! $debug_enabled ) {
			return;
		}
		if ( ! self::auth_failure_log_allowed() ) {
			return;
		}

		$request_site_id = self::get_header( $headers, array( 'x-crawlsage-site-id', 'x-crawlsage-siteid' ) );
		$timestamp       = self::get_header( $headers, array( 'x-crawlsage-timestamp' ) );
		$method          = strtoupper( (string) $request->get_method() );
		$path            = self::resolve_request_path( $request );
		$body            = ( new \CrawlSage\API\Auth_Verifier() )->get_raw_body( $request );
		$header_names    = array();
		foreach ( array_keys( $headers ) as $header_name ) {
			$header_names[] = self::sanitize_log_value( $header_name, 64 );
		}
		$header_names = array_values( array_unique( array_filter( $header_names ) ) );

		$context = array(
			'reason'                    => self::sanitize_log_value( $reason, 64 ),
			'request_path'              => self::sanitize_log_value( $path, 200 ),
			'request_method'            => self::sanitize_log_value( $method, 16 ),
			'saved_site_id_present'     => '' !== (string) get_option( 'crawlsage_site_id', '' ),
			'saved_site_id_prefix'      => self::sanitize_log_value( substr( (string) get_option( 'crawlsage_site_id', '' ), 0, 12 ), 12 ),
			'request_site_id_prefix'    => self::sanitize_log_value( substr( $request_site_id, 0, 12 ), 12 ),
			'timestamp'                 => self::sanitize_log_value( $timestamp, 32 ),
			'time_delta'                => $time_delta,
			'request_id_present'        => false,
			'request_id_prefix'         => '',
			'body_length'               => strlen( $body ),
			'received_signature_length' => strlen( $received_signature ),
			'expected_signature_length' => strlen( $expected_signature ),
			'received_signature_prefix' => '' !== $received_signature ? substr( $received_signature, 0, 8 ) : '',
			'expected_signature_prefix' => '' !== $expected_signature ? substr( $expected_signature, 0, 8 ) : '',
		);

		if ( $debug_enabled ) {
			$context['header_names']       = $header_names;
			$context['payload_length']     = strlen( $payload );
			$context['received_signature'] = '' !== $received_signature ? substr( $received_signature, 0, 4 ) . '****' : '';
			$context['expected_signature'] = '' !== $expected_signature ? substr( $expected_signature, 0, 4 ) . '****' : '';
			$context['match']              = '' !== $expected_signature && '' !== $received_signature ? hash_equals( $expected_signature, $received_signature ) : false;
		}

		\CrawlSage\Shared\Logger::log( 'invalid_signature', 'HMAC verification failed', $context, \CrawlSage\Shared\Logger::LEVEL_ERROR );
	}

	/**
	 * Whether verbose CrawlSage debugging is enabled.
	 *
	 * @return bool
	 */
	private static function is_debug_enabled(): bool {
		return defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'CRAWLSAGE_DEBUG' ) && CRAWLSAGE_DEBUG;
	}

	/**
	 * Cap auth-failure log rows so unauthenticated traffic cannot flood the log table.
	 *
	 * @return bool
	 */
	private static function auth_failure_log_allowed(): bool {
		$key   = 'crawlsage_auth_fail_log_count';
		$count = (int) get_transient( $key );
		if ( $count >= 20 ) {
			return false;
		}
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Create a bounded, log/output-safe representation of an untrusted value.
	 *
	 * @param mixed $value Value to sanitize.
	 * @param int   $max_length Maximum length.
	 * @return string
	 */
	private static function sanitize_log_value( $value, int $max_length = 128 ): string {
		$sanitized = sanitize_text_field( (string) $value );
		return strlen( $sanitized ) > $max_length ? substr( $sanitized, 0, $max_length ) : $sanitized;
	}
}
