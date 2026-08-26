<?php
/**
 * Deployment Service Orchestrator for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage deployment service component.
 */
class Deployment_Service {

	/**
	 * Manager.
	 *
	 * @var Deployment_Manager
	 */
	private Deployment_Manager $manager;
	/**
	 * Repository.
	 *
	 * @var Fix_Repository
	 */
	private Fix_Repository $repository;
	/**
	 * Rollback service.
	 *
	 * @var Rollback_Service
	 */
	private Rollback_Service $rollback_service;

	/**
	 * Constructor.
	 *
	 * @param Deployment_Manager|null $manager Manager.
	 * @param Fix_Repository|null     $repository Repository.
	 * @param Rollback_Service|null   $rollback_service Rollback service.
	 */
	public function __construct(
		?Deployment_Manager $manager = null,
		?Fix_Repository $repository = null,
		?Rollback_Service $rollback_service = null
	) {
		$this->manager          = $manager ?? new Deployment_Manager();
		$this->repository       = $repository ?? new Fix_Repository();
		$this->rollback_service = $rollback_service ?? new Rollback_Service( $this->repository, $this->manager );
	}

	/**
	 * Execute deployment request.
	 *
	 * @param Deployment_Request_DTO $request Request DTO.
	 * @return Deployment_Result_DTO
	 * @throws Deployment_Exception If the operation fails.
	 */
	public function deploy( Deployment_Request_DTO $request ): Deployment_Result_DTO {
		Deployment_Events::emit( Deployment_Events::DEPLOYMENT_STARTED, (array) $request );

		// Validate user permission.
		if ( ! current_user_can( 'edit_post', $request->object_id ) ) {
			Deployment_Events::emit( Deployment_Events::DEPLOYMENT_FAILED, array( 'error' => 'Permission denied.' ) );
			throw Deployment_Exception::validationFailed( 'Current user lacks permission to edit target post.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$post = get_post( $request->object_id );
		if ( ! $post instanceof \WP_Post ) {
			Deployment_Events::emit( Deployment_Events::DEPLOYMENT_FAILED, array( 'error' => 'Target post not found.' ) );
			throw Deployment_Exception::validationFailed( sprintf( 'Post ID %d does not exist.', $request->object_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$provider_used = ( 'auto' === $request->provider ) ? Deployment_Manager::detect_provider() : $request->provider;
		$current_value = $this->manager->get( $request->object_id, $request->field_type, $provider_used );

		// Execute deployment via provider manager.
		$success = $this->manager->apply( $request->object_id, $request->field_type, $request->new_value, $provider_used );
		if ( ! $success ) {
			Deployment_Events::emit( Deployment_Events::DEPLOYMENT_FAILED, array( 'error' => 'Apply failed.' ) );
			throw Deployment_Exception::executionFailed( 'Provider adapter failed to apply meta update.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		// Log deployment transaction in database repository.
		$fix_id = $this->repository->create_fix(
			array(
				'recommendation_id' => $request->recommendation_id,
				'object_id'         => $request->object_id,
				'object_type'       => $post->post_type,
				'field_type'        => $request->field_type,
				'old_value'         => $current_value,
				'new_value'         => $request->new_value,
				'provider_used'     => $provider_used,
				'status'            => 'applied',
				'user_id'           => get_current_user_id(),
			)
		);

		$res = new Deployment_Result_DTO(
			array(
				'success'       => true,
				'deployment_id' => (string) $fix_id,
				'field_type'    => $request->field_type,
				'old_value'     => $current_value,
				'new_value'     => $request->new_value,
				'provider_used' => $provider_used,
				'message'       => 'Deployment applied successfully.',
			)
		);

		Deployment_Events::emit( Deployment_Events::DEPLOYMENT_COMPLETED, $res->to_array() );
		return $res;
	}

	/**
	 * Rollback transaction by fix ID.
	 *
	 * @param int $fix_id Fix ID.
	 * @return Deployment_Result_DTO
	 */
	public function rollback( int $fix_id ): Deployment_Result_DTO {
		return $this->rollback_service->rollback( $fix_id );
	}
}
