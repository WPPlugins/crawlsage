<?php
/**
 * Validation helpers for fix execution flow.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage fix validation service component.
 */
final class Fix_Validation_Service {
	/**
	 * Input.
	 *
	 * @param array<string,mixed> $input Sanitized input.
	 * @return \WP_Error|true
	 */
	public function validate_required_fields( array $input ) {
		$fix_id = (string) ( $input['fix_id'] ?? '' );
		$after  = (string) ( $input['after'] ?? '' );

		if ( '' === $fix_id || '' === $after ) {
			return new \WP_Error( 'INVALID_PAYLOAD', 'Missing required fix fields.' );
		}

		if ( ! in_array( (string) $input['fix_type'], \CrawlSage\Shared\Fix_Types::all(), true ) ) {
			return new \WP_Error( 'UNSUPPORTED_FIX_TYPE', 'Unsupported target field/fix type.' );
		}

		return true;
	}
}
