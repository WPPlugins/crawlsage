<?php
/**
 * Error Mapper for CrawlSage API Layer.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage error mapper component.
 */
class Error_Mapper {

	/**
	 * Map HTTP status code to typed API_Exception.
	 *
	 * @param int    $code HTTP status code.
	 * @param string $message Status message.
	 * @param array  $data Response data.
	 * @return void
	 * @throws API_Exception If the operation fails.
	 */
	public static function throw_for_status( int $code, string $message, array $data = array() ): void {
		switch ( $code ) {
			case 401:
				API_Events::emit(
					API_Events::AUTH_FAILED,
					array(
						'code'    => 401,
						'message' => $message,
					)
				);
				throw API_Exception::unauthorized( $message, $data ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

			case 403:
				API_Events::emit(
					API_Events::AUTH_FAILED,
					array(
						'code'    => 403,
						'message' => $message,
					)
				);
				throw API_Exception::forbidden( $message, $data ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

			case 404:
				throw API_Exception::notFound( $message, $data ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

			case 429:
				throw API_Exception::rateLimited( $message, $data ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

			default:
				if ( $code >= 500 ) {
					API_Events::emit(
						API_Events::CONNECTION_LOST,
						array(
							'code'    => $code,
							'message' => $message,
						)
					);
					throw API_Exception::serverError( $message, $code, $data ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
				throw new API_Exception( sprintf( 'API Error (%d): %s', $code, $message ), $code, $data ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}
}
