<?php
/**
 * Logger helper for CrawlSage Connector.
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class Logger {
	public const LEVEL_ERROR             = 'error';
	public const LEVEL_INFO              = 'info';
	public const LEVEL_DEBUG             = 'debug';
	private const DEFAULT_RETENTION_DAYS = 30;
	private const DEFAULT_MAX_ROWS       = 50000;

	/**
	 * Returns logs table name.
	 *
	 * @return string
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'crawlsage_logs';
	}

	/**
	 * Writes log event.
	 *
	 * @param string $event_type Event type.
	 * @param string $message Message.
	 * @param array  $context Optional context.
	 * @return void
	 */
	public static function log( string $event_type, string $message = '', array $context = array(), string $level = self::LEVEL_INFO ): void {
		if ( ! self::should_log( $level ) ) {
			return;
		}

		global $wpdb;
		$sanitized_context = self::sanitize_context( $context );

		$wpdb->insert(
			self::table_name(),
			array(
				'event_type' => sanitize_text_field( $event_type ),
				'message'    => sanitize_textarea_field( $message ),
				'context'    => wp_json_encode( $sanitized_context ),
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Retrieve recorded log entries.
	 *
	 * @param int $limit Max limit.
	 * @return array
	 */
	public static function get_logs( int $limit = 500 ): array {
		global $wpdb;
		$table_name = self::table_name();
		$rows       = $wpdb->get_results(
			$wpdb->prepare( "SELECT id, event_type, message, context, created_at FROM {$table_name} ORDER BY id DESC LIMIT %d", $limit ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Export logs in JSON format.
	 *
	 * @param int $limit Limit.
	 * @return string JSON payload.
	 */
	public static function export_logs_json( int $limit = 1000 ): string {
		$logs        = self::get_logs( $limit );
		$export_data = array(
			'plugin'      => 'CrawlSage AI SEO Engineer',
			'version'     => defined( 'CRAWLSAGE_VERSION' ) ? CRAWLSAGE_VERSION : '1.0.0',
			'exported_at' => current_time( 'mysql', true ),
			'wp_version'  => get_bloginfo( 'version' ),
			'php_version' => PHP_VERSION,
			'total_logs'  => count( $logs ),
			'logs'        => $logs,
		);
		return (string) wp_json_encode( $export_data, JSON_PRETTY_PRINT );
	}

	/**
	 * Export logs in plain text format.
	 *
	 * @param int $limit Limit.
	 * @return string Plain text payload.
	 */
	public static function export_logs_text( int $limit = 1000 ): string {
		$logs    = self::get_logs( $limit );
		$output  = "====================================================\n";
		$output .= " CrawlSage AI SEO Engineer - System Execution Logs\n";
		$output .= ' Exported At: ' . current_time( 'mysql', true ) . "\n";
		$output .= ' Plugin Version: ' . ( defined( 'CRAWLSAGE_VERSION' ) ? CRAWLSAGE_VERSION : '1.0.0' ) . "\n";
		$output .= "====================================================\n\n";

		foreach ( $logs as $row ) {
			$output .= sprintf(
				"[%s] EVENT: %s | MSG: %s\nCONTEXT: %s\n----------------------------------------------------\n",
				$row['created_at'] ?? '',
				$row['event_type'] ?? '',
				$row['message'] ?? '',
				$row['context'] ?? '{}'
			);
		}

		return $output;
	}

	/**
	 * Cleanup old/excessive logs to keep DB size bounded.
	 *
	 * @return void
	 */
	public static function cleanup_retention(): void {
		global $wpdb;

		$retention_days = (int) get_option( 'crawlsage_log_retention_days', self::DEFAULT_RETENTION_DAYS );
		if ( $retention_days > 0 ) {
			$wpdb->query(
				$wpdb->prepare(
					'DELETE FROM ' . self::table_name() . ' WHERE created_at < (UTC_TIMESTAMP() - INTERVAL %d DAY)', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
					$retention_days
				)
			);
		}

		$max_rows = (int) get_option( 'crawlsage_log_max_rows', self::DEFAULT_MAX_ROWS );
		if ( $max_rows > 0 ) {
			$total_rows = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table_name() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( $total_rows > $max_rows ) {
				$delete_count = $total_rows - $max_rows;
				$wpdb->query(
					$wpdb->prepare(
						'DELETE FROM ' . self::table_name() . ' ORDER BY id ASC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
						$delete_count
					)
				);
			}
		}
	}

	/**
	 * Schedule periodic cleanup event.
	 *
	 * @return void
	 */
	public static function schedule_cleanup_event(): void {
		if ( ! function_exists( 'wp_next_scheduled' ) || ! function_exists( 'wp_schedule_event' ) ) {
			return;
		}
		if ( ! wp_next_scheduled( 'crawlsage_cleanup_logs' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'crawlsage_cleanup_logs' );
		}
	}

	/**
	 * Clear periodic cleanup event.
	 *
	 * @return void
	 */
	public static function clear_cleanup_event(): void {
		if ( ! function_exists( 'wp_next_scheduled' ) || ! function_exists( 'wp_unschedule_event' ) ) {
			return;
		}
		$timestamp = wp_next_scheduled( 'crawlsage_cleanup_logs' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'crawlsage_cleanup_logs' );
		}
	}

	private static function should_log( string $level ): bool {
		$normalized_level = strtolower( trim( $level ) );
		if ( self::LEVEL_DEBUG === $normalized_level ) {
			return defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'CRAWLSAGE_DEBUG' ) && CRAWLSAGE_DEBUG;
		}
		return true;
	}

	private static function sanitize_context( array $context ): array {
		$masked = array();
		foreach ( $context as $key => $value ) {
			$key_string = strtolower( (string) $key );
			if ( is_array( $value ) ) {
				$masked[ $key ] = self::sanitize_context( $value );
				continue;
			}
			if ( is_object( $value ) ) {
				$masked[ $key ] = '[object]';
				continue;
			}
			if ( is_string( $value ) && self::is_sensitive_key( $key_string ) ) {
				$masked[ $key ] = self::mask_value( $value );
				continue;
			}
			if ( is_string( $value ) ) {
				$masked[ $key ] = self::mask_sensitive_text( $value );
				continue;
			}
			$masked[ $key ] = $value;
		}
		return $masked;
	}

	private static function is_sensitive_key( string $key ): bool {
		$needles = array( 'signature', 'token', 'secret', 'authorization', 'auth', 'password', 'key' );
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $key, $needle ) ) {
				return true;
			}
		}
		return false;
	}

	private static function mask_value( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		if ( strlen( $value ) <= 4 ) {
			return '****';
		}
		return substr( $value, 0, 4 ) . '****';
	}

	private static function mask_sensitive_text( string $text ): string {
		$pattern = '/\b(signature|authorization|access_token|token|secret|connection_key|password)\b\s*[:=]\s*([^\s,}\]]+)/i';
		$masked  = preg_replace_callback(
			$pattern,
			static function ( array $matches ): string {
				$label = isset( $matches[1] ) ? (string) $matches[1] : 'value';
				$raw   = isset( $matches[2] ) ? (string) $matches[2] : '';
				$short = strlen( $raw ) > 4 ? substr( $raw, 0, 4 ) . '****' : '****';
				return $label . '=' . $short;
			},
			$text
		);
		return is_string( $masked ) ? $masked : $text;
	}
}
