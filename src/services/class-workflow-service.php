<?php
/**
 * Master Workflow Orchestrator Service for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

use CrawlSage\Discovery\URL_Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage workflow service component.
 */
class Workflow_Service {

	/**
	 * Manager.
	 *
	 * @var Workflow_Manager
	 */
	private Workflow_Manager $manager;
	/**
	 * Discovery engine.
	 *
	 * @var URL_Discovery
	 */
	private URL_Discovery $discovery_engine;
	/**
	 * Sync engine.
	 *
	 * @var Sync_Service
	 */
	private Sync_Service $sync_engine;

	/**
	 * Constructor.
	 *
	 * @param ?Workflow_Manager $manager Parameter value.
	 * @param ?URL_Discovery    $discovery_engine Parameter value.
	 * @param ?Sync_Service     $sync_engine Parameter value.
	 */
	public function __construct(
		?Workflow_Manager $manager = null,
		?URL_Discovery $discovery_engine = null,
		?Sync_Service $sync_engine = null
	) {
		$this->manager          = $manager ?? new Workflow_Manager();
		$this->discovery_engine = $discovery_engine ?? new URL_Discovery();
		$this->sync_engine      = $sync_engine ?? new Sync_Service();
	}

	/**
	 * Run complete website optimization workflow.
	 *
	 * @return Workflow_Result_DTO
	 */
	public function execute_full_workflow(): Workflow_Result_DTO {
		Workflow_Events::emit( Workflow_Events::WORKFLOW_STARTED );
		$wf_id = 'wf_' . wp_generate_password( 10, false );

		try {
			// Step 1: Discovery.
			$this->manager->transition_to( Workflow_State::DISCOVERY_RUNNING );
			$discovered_count = $this->discovery_engine->discover_all();
			$this->manager->transition_to( Workflow_State::DISCOVERY_COMPLETED );

			// Step 2: Synchronization.
			$this->manager->transition_to( Workflow_State::SYNC_RUNNING );
			$sync_dto = $this->sync_engine->sync_incremental( 100 );
			$this->manager->transition_to( Workflow_State::SYNC_COMPLETED );

			// This legacy orchestrator has no production caller. Paid audits must
			// be started through REST_Controller::start_audit(), which validates
			// the connection and credits before invoking the external service.
			$this->manager->transition_to( Workflow_State::IDLE );

			$res = new Workflow_Result_DTO(
				array(
					'success'     => false,
					'workflow_id' => $wf_id,
					'final_state' => Workflow_State::IDLE,
					'message'     => 'Legacy workflow disabled. Start audits through the external CrawlSage audit flow.',
					'summary'     => array(
						'discovered' => $discovered_count,
						'synced_job' => $sync_dto->job_id,
						'recs_count' => 0,
					),
				)
			);

			Workflow_Events::emit( Workflow_Events::WORKFLOW_COMPLETED, $res->to_array() );
			return $res;
		} catch ( \Throwable $e ) {
			$this->manager->transition_to( Workflow_State::IDLE );
			Workflow_Events::emit( Workflow_Events::WORKFLOW_FAILED, array( 'error' => $e->getMessage() ) );
			return new Workflow_Result_DTO(
				array(
					'success'     => false,
					'workflow_id' => $wf_id,
					'final_state' => Workflow_State::IDLE,
					'message'     => 'Workflow failed: ' . $e->getMessage(),
				)
			);
		}
	}
}
