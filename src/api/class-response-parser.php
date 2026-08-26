<?php
/**
 * Response Parser for CrawlSage API Layer.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage response parser component.
 */
class Response_Parser {

	/**
	 * Parse WordPress HTTP response into API_Response_DTO.
	 *
	 * @param array|\WP_Error $response HTTP response array or WP_Error.
	 * @return API_Response_DTO
	 * @throws API_Exception If the operation fails.
	 */
	public static function parse( $response ): API_Response_DTO {
		if ( is_wp_error( $response ) ) {
			throw API_Exception::transportError( $response->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body_raw    = (string) wp_remote_retrieve_body( $response );
		$headers     = (array) wp_remote_retrieve_headers( $response );

		$decoded = json_decode( $body_raw, true );
		if ( null === $decoded && '' !== trim( $body_raw ) && 204 !== $status_code ) {
			throw API_Exception::serverError( 'Malformed JSON response received from API server.', $status_code ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$data    = is_array( $decoded ) ? $decoded : array();
		$success = ( $status_code >= 200 && $status_code < 300 );
		$message = (string) ( $data['message'] ?? ( $success ? 'Request successful.' : 'Request failed.' ) );

		if ( ! $success ) {
			Error_Mapper::throw_for_status( $status_code, $message, $data );
		}

		return new API_Response_DTO( $success, $status_code, $data, $message, $headers );
	}
}
