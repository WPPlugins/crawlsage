<?php
/**
 * Workflow State Machine for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage workflow state component.
 */
class Workflow_State {

	public const DISCONNECTED          = 'Disconnected';
	public const CONNECTED             = 'Connected';
	public const DISCOVERY_RUNNING     = 'DiscoveryRunning';
	public const DISCOVERY_COMPLETED   = 'DiscoveryCompleted';
	public const SYNC_RUNNING          = 'SynchronizationRunning';
	public const SYNC_COMPLETED        = 'SynchronizationCompleted';
	public const CLOUD_PROCESSING      = 'CloudProcessing';
	public const AUDIT_COMPLETED       = 'AuditCompleted';
	public const RECOMMENDATIONS_READY = 'RecommendationsReady';
	public const DEPLOYMENT_PENDING    = 'DeploymentPending';
	public const DEPLOYMENT_RUNNING    = 'DeploymentRunning';
	public const DEPLOYMENT_COMPLETED  = 'DeploymentCompleted';
	public const ROLLBACK_AVAILABLE    = 'RollbackAvailable';
	public const IDLE                  = 'Idle';

	/**
	 * Map of allowed state transitions.
	 *
	 * @var array<string, array<int, string>>
	 */
	private static array $allowed_transitions = array(
		self::DISCONNECTED          => array( self::CONNECTED ),
		self::CONNECTED             => array( self::DISCOVERY_RUNNING, self::DISCONNECTED ),
		self::DISCOVERY_RUNNING     => array( self::DISCOVERY_COMPLETED, self::CONNECTED ),
		self::DISCOVERY_COMPLETED   => array( self::SYNC_RUNNING, self::IDLE ),
		self::SYNC_RUNNING          => array( self::SYNC_COMPLETED, self::CONNECTED ),
		self::SYNC_COMPLETED        => array( self::CLOUD_PROCESSING, self::IDLE ),
		self::CLOUD_PROCESSING      => array( self::AUDIT_COMPLETED, self::CONNECTED ),
		self::AUDIT_COMPLETED       => array( self::RECOMMENDATIONS_READY, self::IDLE ),
		self::RECOMMENDATIONS_READY => array( self::DEPLOYMENT_PENDING, self::IDLE ),
		self::DEPLOYMENT_PENDING    => array( self::DEPLOYMENT_RUNNING, self::IDLE ),
		self::DEPLOYMENT_RUNNING    => array( self::DEPLOYMENT_COMPLETED, self::DEPLOYMENT_PENDING ),
		self::DEPLOYMENT_COMPLETED  => array( self::ROLLBACK_AVAILABLE, self::IDLE ),
		self::ROLLBACK_AVAILABLE    => array( self::IDLE ),
		self::IDLE                  => array( self::DISCOVERY_RUNNING, self::SYNC_RUNNING, self::DEPLOYMENT_PENDING, self::DISCONNECTED ),
	);

	/**
	 * Validate transition from current state to new state.
	 *
	 * @param string $current_state Current state.
	 * @param string $new_state Proposed state.
	 * @return bool
	 */
	public static function is_valid_transition( string $current_state, string $new_state ): bool {
		if ( $current_state === $new_state ) {
			return true;
		}

		$allowed = self::$allowed_transitions[ $current_state ] ?? array();
		return in_array( $new_state, $allowed, true );
	}
}
