<?php
/**
 * Automation lifecycle hooks class.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage automation hooks component.
 */
class Automation_Hooks {

	/**
	 * Register actions and filters.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'add_attachment', array( $this, 'handle_image_uploaded' ) );

		// Invalidate discovery counts cache whenever posts, pages, terms, or users are created, updated, or deleted.
		add_action( 'save_post', array( $this, 'invalidate_discovery_cache' ) );
		add_action( 'deleted_post', array( $this, 'invalidate_discovery_cache' ) );
		add_action( 'trashed_post', array( $this, 'invalidate_discovery_cache' ) );
		add_action( 'untrashed_post', array( $this, 'invalidate_discovery_cache' ) );
		add_action( 'created_term', array( $this, 'invalidate_discovery_cache' ) );
		add_action( 'edited_term', array( $this, 'invalidate_discovery_cache' ) );
		add_action( 'delete_term', array( $this, 'invalidate_discovery_cache' ) );
		add_action( 'user_register', array( $this, 'invalidate_discovery_cache' ) );
		add_action( 'deleted_user', array( $this, 'invalidate_discovery_cache' ) );
	}

	/**
	 * Invalidate discovery counts cache when site content changes.
	 *
	 * @return void
	 */
	public function invalidate_discovery_cache(): void {
		$cache = new \CrawlSage\Discovery\Discovery_Cache();
		$cache->invalidate();
		\CrawlSage\Shared\Logger::log(
			'discovery_cache_invalidated',
			'Discovery counts cache invalidated due to WordPress content mutation.',
			array( 'action' => current_action() )
		);
	}

	/**
	 * Automatically run audits on newly published posts.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post Post object.
	 * @return void
	 */
	public function handle_post_status_transition( string $new_status, string $old_status, \WP_Post $post ): void {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}

		if ( ! in_array( $post->post_type, array( 'post', 'page', 'product' ), true ) ) {
			return;
		}

		$repo  = new \CrawlSage\Audit\Audit_Repository();
		$rules = $repo->get_automation_rules();

		$active = false;
		foreach ( $rules as $rule ) {
			if ( 'post_published' === $rule['event_trigger'] && 'run_audit' === $rule['action_type'] ) {
				$active = (bool) $rule['active'];
				break;
			}
		}

		if ( ! $active ) {
			return;
		}

		$target_url = get_permalink( $post->ID );
		if ( ! $target_url ) {
			return;
		}

		$request = new \WP_REST_Request( 'POST', '/crawlsage/v1/audit/start' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body(
			wp_json_encode(
				array(
					'target_type'     => 'post' === $post->post_type ? 'post' : $post->post_type,
					'target_ids'      => array( $post->ID ),
					'target_urls'     => array( $target_url ),
					'audit_type'      => 'single-page',
					'audit_mode'      => 'single-page',
					'idempotency_key' => wp_generate_uuid4(),
				)
			)
		);

		$response = ( new \CrawlSage\API\REST_Controller() )->start_audit( $request );
		if ( $response->get_status() >= 400 ) {
			$data    = $response->get_data();
			$message = is_array( $data ) ? (string) ( $data['message'] ?? __( 'Automated external audit could not be started.', 'crawlsage' ) ) : __( 'Automated external audit could not be started.', 'crawlsage' );
			\CrawlSage\Shared\Logger::log( 'automated_audit_failed', $message, array( 'post_id' => $post->ID ) );
		}
	}

	/**
	 * Auto generate ALT suggestions for newly uploaded media files.
	 *
	 * @param int $attachment_id Media ID.
	 * @return void
	 */
	public function handle_image_uploaded( int $attachment_id ): void {
		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			return;
		}

		$repo  = new \CrawlSage\Audit\Audit_Repository();
		$rules = $repo->get_automation_rules();

		$active = false;
		foreach ( $rules as $rule ) {
			if ( 'image_uploaded' === $rule['event_trigger'] && 'generate_alt' === $rule['action_type'] ) {
				$active = (bool) $rule['active'];
				break;
			}
		}

		if ( ! $active ) {
			return;
		}

		// Generate suggested Alt based on filename.
		$title   = get_the_title( $attachment_id );
		$sug_alt = trim( preg_replace( '/[_-]/', ' ', $title ) );
		$sug_alt = ucwords( $sug_alt ) . ' ' . __( 'Product Image', 'crawlsage' );

		// Save direct recommendation entry.
		$repo->save_recommendation(
			array(
				'recommendation_id' => wp_generate_uuid4(),
				'content_type'      => 'attachment',
				'content_id'        => $attachment_id,
				'issue_type'        => 'image_alt_text',
				'severity'          => 'warning',
				'current_value'     => '',
				'suggested_value'   => $sug_alt,
				'ai_reasoning'      => __( 'Newly uploaded media asset lacks an alternative (alt) text identifier. Auto generated alt tags ensure image accessibility and sitemap indexation.', 'crawlsage' ),
				'confidence_score'  => 90,
				'expected_impact'   => 'medium',
				'status'            => 'pending',
			)
		);
	}
}
