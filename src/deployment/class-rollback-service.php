<?php
/**
 * Transactional Rollback Service for CrawlSage Deployment Engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage rollback service component.
 */
class Rollback_Service {

	/**
	 * Repository.
	 *
	 * @var Fix_Repository
	 */
	private Fix_Repository $repository;
	/**
	 * Manager.
	 *
	 * @var Deployment_Manager
	 */
	private Deployment_Manager $manager;

	/**
	 * Constructor.
	 *
	 * @param Fix_Repository|null     $repository Repository.
	 * @param Deployment_Manager|null $manager Manager.
	 */
	public function __construct( ?Fix_Repository $repository = null, ?Deployment_Manager $manager = null ) {
		$this->repository = $repository ?? new Fix_Repository();
		$this->manager    = $manager ?? new Deployment_Manager();
	}

	/**
	 * Rollback a deployment transaction by Fix ID.
	 *
	 * @param int $fix_id Fix transaction ID.
	 * @return Deployment_Result_DTO
	 * @throws Deployment_Exception If the operation fails.
	 */
	public function rollback( int $fix_id ): Deployment_Result_DTO {
		Deployment_Events::emit( Deployment_Events::ROLLBACK_STARTED, array( 'fix_id' => $fix_id ) );

		$fix = $this->repository->get_fix( $fix_id );
		if ( ! is_array( $fix ) || empty( $fix ) ) {
			Deployment_Events::emit( Deployment_Events::ROLLBACK_FAILED, array( 'fix_id' => $fix_id ) );
			throw Deployment_Exception::rollbackFailed( sprintf( 'Deployment transaction ID %d not found.', $fix_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$post_id   = (int) ( $fix['object_id'] ?? 0 );
		$field     = (string) ( $fix['field_type'] ?? 'title' );
		$old_value = (string) ( $fix['old_value'] ?? '' );
		$provider  = (string) ( $fix['provider_used'] ?? 'native' );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			throw Deployment_Exception::rollbackFailed( 'Permission denied to restore post data.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		// Restore exact previous value.
		$success = $this->manager->apply( $post_id, $field, $old_value, $provider );
		if ( ! $success ) {
			Deployment_Events::emit( Deployment_Events::ROLLBACK_FAILED, array( 'fix_id' => $fix_id ) );
			throw Deployment_Exception::rollbackFailed( 'Failed to write previous value during rollback execution.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		// Update database record status to rolled_back.
		$this->repository->mark_rolled_back( $fix_id );

		$res = new Deployment_Result_DTO(
			array(
				'success'       => true,
				'deployment_id' => 'rb_' . $fix_id,
				'field_type'    => $field,
				'old_value'     => (string) ( $fix['new_value'] ?? '' ),
				'new_value'     => $old_value,
				'provider_used' => $provider,
				'message'       => 'Rollback completed successfully.',
			)
		);

			Deployment_Events::emit( Deployment_Events::ROLLBACK_COMPLETED, $res->to_array() );
		return $res;
	}
}
