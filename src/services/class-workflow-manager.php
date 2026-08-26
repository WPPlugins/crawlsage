<?php
/**
 * Workflow State Transition Manager for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage workflow manager component.
 */
class Workflow_Manager {

	/**
	 * Get current workflow state.
	 *
	 * @return string
	 */
	public function get_current_state(): string {
		return (string) get_option( 'crawlsage_workflow_state', Workflow_State::IDLE );
	}

	/**
	 * Transition workflow to a new state.
	 *
	 * @param string $new_state Proposed new state.
	 * @param array  $context Context payload.
	 * @return bool
	 * @throws Workflow_Exception If the operation fails.
	 */
	public function transition_to( string $new_state, array $context = array() ): bool {
		$current_state = $this->get_current_state();

		if ( ! Workflow_State::is_valid_transition( $current_state, $new_state ) ) {
			Workflow_Events::emit(
				Workflow_Events::WORKFLOW_FAILED,
				array(
					'from' => $current_state,
					'to'   => $new_state,
				)
			);
			throw Workflow_Exception::invalidTransition( $current_state, $new_state ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		update_option( 'crawlsage_workflow_state', $new_state );
		update_option( 'crawlsage_workflow_updated_at', current_time( 'mysql', true ) );

		Workflow_Events::emit(
			Workflow_Events::WORKFLOW_PROGRESS,
			array(
				'from'    => $current_state,
				'to'      => $new_state,
				'context' => $context,
			)
		);

		return true;
	}
}
