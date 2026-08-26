<?php
/**
 * Discovery cron scheduler.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage discovery scheduler component.
 */
class Discovery_Scheduler {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'cron_schedules', array( $this, 'add_weekly_cron_schedule' ) );
		add_action( 'crawlsage_weekly_discovery_event', array( $this, 'run_weekly_discovery' ) );
		add_action( 'admin_init', array( $this, 'schedule_weekly_discovery' ) );
	}

	/**
	 * Add custom weekly schedule if missing.
	 *
	 * @param array $schedules WP Cron schedules.
	 * @return array
	 */
	public function add_weekly_cron_schedule( array $schedules ): array {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = array(
				'interval' => 7 * 24 * 3600,
				'display'  => __( 'Once Weekly', 'crawlsage' ),
			);
		}
		return $schedules;
	}

	/**
	 * Schedule the weekly discovery cron job.
	 *
	 * @return void
	 */
	public function schedule_weekly_discovery(): void {
		if ( ! wp_next_scheduled( 'crawlsage_weekly_discovery_event' ) ) {
			wp_schedule_event( time() + 3600, 'weekly', 'crawlsage_weekly_discovery_event' );
		}
	}

	/**
	 * Execute the cron scan task.
	 *
	 * @return void
	 */
	public function run_weekly_discovery(): void {
		$service = new \CrawlSage\Discovery\Discovery_Service();
		$service->run_discovery();
	}

	/**
	 * Clear scheduled cron event on deactivation.
	 *
	 * @return void
	 */
	public static function clear_schedule(): void {
		$timestamp = wp_next_scheduled( 'crawlsage_weekly_discovery_event' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'crawlsage_weekly_discovery_event' );
		}
	}
}
