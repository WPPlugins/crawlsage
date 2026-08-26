<?php
/**
 * Health Check Service Framework for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage health service component.
 */
class Health_Service {

	/**
	 * Registered diagnostic check callbacks.
	 *
	 * @var array<string, callable>
	 */
	private array $checks = array();

	/**
	 * Register a diagnostic health check.
	 *
	 * @param string   $id Check identifier.
	 * @param callable $callback Diagnostic check returning array{status: bool, message: string}.
	 * @return void
	 */
	public function register_check( string $id, callable $callback ): void {
		$this->checks[ $id ] = $callback;
	}

	/**
	 * Run all registered health checks.
	 *
	 * @return array<string, array{status: bool, message: string}>
	 */
	public function run_all(): array {
		$results = array();
		foreach ( $this->checks as $id => $callback ) {
			try {
				$res            = call_user_func( $callback );
				$results[ $id ] = array(
					'status'  => ! empty( $res['status'] ),
					'message' => sanitize_text_field( (string) ( $res['message'] ?? '' ) ),
				);
			} catch ( \Throwable $e ) {
				$results[ $id ] = array(
					'status'  => false,
					'message' => 'Check failed: ' . $e->getMessage(),
				);
			}
		}
		return $results;
	}

	/**
	 * Run a specific health check by ID.
	 *
	 * @param string $id Check identifier.
	 * @return array{status: bool, message: string}
	 */
	public function run_check( string $id ): array {
		if ( ! isset( $this->checks[ $id ] ) ) {
			return array(
				'status'  => false,
				'message' => sprintf( 'Check %s not registered.', $id ),
			);
		}

		try {
			$res = call_user_func( $this->checks[ $id ] );
			return array(
				'status'  => ! empty( $res['status'] ),
				'message' => sanitize_text_field( (string) ( $res['message'] ?? '' ) ),
			);
		} catch ( \Throwable $e ) {
			return array(
				'status'  => false,
				'message' => 'Check failed: ' . $e->getMessage(),
			);
		}
	}
}
