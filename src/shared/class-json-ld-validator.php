<?php
/**
 * JSON-LD validation and canonicalization.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage json ld validator component.
 */
final class JSON_LD_Validator {
	private const MAX_BYTES = 65536;
	private const MAX_DEPTH = 16;

	/**
	 * Validate and canonicalize JSON-LD received as JSON or a decoded value.
	 *
	 * @param mixed $value JSON string or decoded object/array.
	 * @return string|\WP_Error
	 */
	public static function normalize( $value ) {
		if ( is_string( $value ) ) {
			if ( '' === $value || strlen( $value ) > self::MAX_BYTES ) {
				return new \WP_Error( 'crawlsage_invalid_json_ld', __( 'Schema markup is invalid or too large.', 'crawlsage' ) );
			}
			if ( false !== stripos( $value, '</script' ) ) {
				return new \WP_Error( 'crawlsage_invalid_json_ld', __( 'Schema markup contains unsafe script content.', 'crawlsage' ) );
			}

			try {
				$value = json_decode( $value, true, self::MAX_DEPTH, JSON_THROW_ON_ERROR );
			} catch ( \JsonException $exception ) {
				return new \WP_Error( 'crawlsage_invalid_json_ld', __( 'Schema markup must be valid JSON.', 'crawlsage' ) );
			}
		}

		if ( ! is_array( $value ) || self::depth( $value ) > self::MAX_DEPTH ) {
			return new \WP_Error( 'crawlsage_invalid_json_ld', __( 'Schema markup must be a valid JSON object or array.', 'crawlsage' ) );
		}

		$encoded = wp_json_encode(
			$value,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);
		if ( false !== stripos( (string) $encoded, '</script' ) ) {
			return new \WP_Error( 'crawlsage_invalid_json_ld', __( 'Schema markup contains unsafe script content.', 'crawlsage' ) );
		}
		if ( ! is_string( $encoded ) || '' === $encoded || strlen( $encoded ) > self::MAX_BYTES ) {
			return new \WP_Error( 'crawlsage_invalid_json_ld', __( 'Schema markup is invalid or too large.', 'crawlsage' ) );
		}

		return $encoded;
	}

	/**
	 * Recursively measure structure depth.
	 *
	 * @param mixed $value Value.
	 * @param int   $depth Current depth.
	 * @return int
	 */
	private static function depth( $value, int $depth = 0 ): int {
		if ( ! is_array( $value ) || empty( $value ) ) {
			return $depth;
		}

		$max = $depth;
		foreach ( $value as $child ) {
			$max = max( $max, self::depth( $child, $depth + 1 ) );
		}
		return $max;
	}
}
