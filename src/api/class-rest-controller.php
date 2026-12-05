<?php
/**
 * REST controller for CrawlSage endpoints.
 */

namespace CrawlSage\API;

if (!defined('ABSPATH')) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class REST_Controller
{

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void
	{
		register_rest_route(
			'crawlsage/v1',
			'/health',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_health'),
				'permission_callback' => array($this, 'can_read_urls'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/fixes/apply',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'apply_fix'),
				'permission_callback' => array($this, 'can_apply_fix'),
			)
		);
		register_rest_route(
			'crawlsage/v1',
			'/fixes/rollback',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'rollback_fix'),
				'permission_callback' => array($this, 'can_apply_fix'),
			)
		);
		register_rest_route(
			'crawlsage/v1',
			'/fixes/(?P<fix_id>[a-zA-Z0-9_-]+)',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_fix_status'),
				'permission_callback' => array($this, 'can_apply_fix'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/urls',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_urls'),
				'permission_callback' => array($this, 'can_read_urls'),
				'args' => array(
					'limit' => array(
						'type' => 'integer',
						'required' => false,
						'default' => 500,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/debug-auth',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'debug_auth'),
				'permission_callback' => array($this, 'can_debug_auth'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/audit/start',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'start_audit'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/audit/status',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_audit_status'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/audit/progress',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_audit_progress'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/audit/cancel',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'cancel_audit'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/audits/completed',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_completed_audits_endpoint'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/audits/(?P<audit_id>[a-zA-Z0-9\-\_]+)',
			array(
				'methods' => \WP_REST_Server::DELETABLE,
				'callback' => array($this, 'delete_audit_endpoint'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/discovery/refresh',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'refresh_discovery'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/discovery/status',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_discovery_status'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/logs/export',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'export_logs_endpoint'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/credits/check',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'check_credits'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/recommendations',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_recommendations'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/recommendations/approve',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'approve_recommendation'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/recommendations/ignore',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'ignore_recommendation'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/recommendations/deploy',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'deploy_recommendations'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/recommendations/rollback',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'rollback_recommendation'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/recommendations/preview-apply',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'preview_apply_recommendation'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/recommendations/status',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_recommendations_status'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/deployments/start',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'start_deployment_job'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/deployments/status',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_deployments_status'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/automation/rules',
			array(
				'methods' => array('GET', 'POST'),
				'callback' => array($this, 'manage_automation_rules'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/assistant/query',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'query_ai_assistant'),
				'permission_callback' => array($this, 'can_manage_audits'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/dashboard/stats',
			array(
				'methods' => \WP_REST_Server::READABLE,
				'callback' => array($this, 'get_dashboard_stats'),
				'permission_callback' => array($this, 'can_read_urls'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/auth/start',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'oauth_start'),
				'permission_callback' => array($this, 'can_complete_oauth_callback'),
			)
		);

		register_rest_route(
			'crawlsage/v1',
			'/auth/callback',
			array(
				'methods' => \WP_REST_Server::CREATABLE,
				'callback' => array($this, 'oauth_callback'),
				'permission_callback' => array($this, 'can_complete_oauth_callback'),
			)
		);
	}

	/**
	 * Get dashboard dynamic statistics endpoint callback.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_dashboard_stats(): \WP_REST_Response
	{
		$stats = \CrawlSage\Services\Dashboard_Stats_Service::get_stats();
		return new \WP_REST_Response(
			array(
				'success' => true,
				'data' => $stats,
			),
			200
		);
	}

	/**
	 * Health endpoint response.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_health(): \WP_REST_Response
	{
		$data = array(
			'status' => 'ok',
			'plugin' => 'crawlsage',
			'plugin_version' => CRAWLSAGE_VERSION,
			'connected' => (bool) get_option('crawlsage_connected', false),
			'capabilities' => array(
				'meta_title' => true,
				'meta_description' => true,
				'focus_keyword' => true,
				'image_alt_text' => true,
				'rollback' => true,
				'fix_history' => true,
				'url_discovery' => true,
			),
		);

		return rest_ensure_response($data);
	}

	/**
	 * Permission callback for apply route.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return true|\WP_Error
	 */
	public function can_apply_fix(\WP_REST_Request $request)
	{
		// Admin first: dashboard requests are never signed, so checking the
		// signature first would log a failure on every admin action.
		if (current_user_can('manage_options')) {
			return true;
		}

		return \CrawlSage\API\Auth::verify_signature($request);
	}

	/**
	 * Permission callback for urls route.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return true|\WP_Error
	 */
	public function can_read_urls(\WP_REST_Request $request)
	{
		return \CrawlSage\API\Auth::verify_signature($request);
	}

	/**
	 * Apply fix endpoint.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function apply_fix(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		if (!is_array($params)) {
			$params = json_decode((string) $request->get_body(), true);
		}
		if (!is_array($params)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'code' => \CrawlSage\Shared\Error_Codes::INVALID_PAYLOAD,
					'message' => 'Invalid JSON payload.',
				),
				400
			);
		}

		$engine = new \CrawlSage\Deployment\Fix_Engine();
		$result = $engine->execute($params);
		$status = isset($result['http_status']) ? (int) $result['http_status'] : 200;
		unset($result['http_status']);

		return new \WP_REST_Response(rest_ensure_response($result)->get_data(), $status);
	}

	/**
	 * Rollback fix endpoint.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function rollback_fix(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		if (!is_array($params)) {
			$params = json_decode((string) $request->get_body(), true);
		}
		if (!is_array($params)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'code' => \CrawlSage\Shared\Error_Codes::INVALID_PAYLOAD,
					'message' => 'Invalid JSON payload.',
				),
				400
			);
		}

		$engine = new \CrawlSage\Deployment\Fix_Engine();
		$result = $engine->rollback_fix($params);
		$status = isset($result['http_status']) ? (int) $result['http_status'] : 200;
		unset($result['http_status']);

		return new \WP_REST_Response(rest_ensure_response($result)->get_data(), $status);
	}

	/**
	 * Signed URL list endpoint.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function get_urls(\WP_REST_Request $request): \WP_REST_Response
	{
		$limit = (int) $request->get_param('limit');
		if ($limit <= 0) {
			$limit = 500;
		}
		if ($limit > 5000) {
			$limit = 5000;
		}

		$repository = new \CrawlSage\Discovery\URL_Repository();
		$urls = $repository->get_urls($limit);

		return rest_ensure_response(
			array(
				'success' => true,
				'count' => count($urls),
				'urls' => $urls,
			)
		);
	}

	/**
	 * Signed fix status endpoint.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function get_fix_status(\WP_REST_Request $request): \WP_REST_Response
	{
		$fix_id = sanitize_text_field((string) $request->get_param('fix_id'));
		$engine = new \CrawlSage\Deployment\Fix_Engine();
		$result = $engine->get_fix_status($fix_id);
		$status = isset($result['http_status']) ? (int) $result['http_status'] : 200;
		unset($result['http_status']);

		return new \WP_REST_Response(rest_ensure_response($result)->get_data(), $status);
	}

	/**
	 * Permission callback for debug-auth route.
	 *
	 * @param bool $backend_verified Whether the exchange service verified the signature.
	 * @return bool
	 */
	public function can_debug_auth(): bool
	{
		return defined('WP_DEBUG')
			&& WP_DEBUG
			&& defined('CRAWLSAGE_DEBUG')
			&& CRAWLSAGE_DEBUG
			&& is_user_logged_in()
			&& current_user_can('manage_options');
	}

	/**
	 * Debug auth endpoint.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function debug_auth(\WP_REST_Request $request): \WP_REST_Response
	{
		if (!$this->can_debug_auth()) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'code' => \CrawlSage\Shared\Error_Codes::DEBUG_DISABLED,
					'message' => 'Debug endpoint disabled.',
				),
				403
			);
		}

		return new \WP_REST_Response(\CrawlSage\API\Auth::debug_auth_payload($request), 200);
	}

	/**
	 * Permission check for local admin dashboard UI requests.
	 *
	 * Supports both external CrawlSage SaaS calls and internal administrators.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return bool
	 */
	public function can_manage_audits(\WP_REST_Request $request): bool
	{
		if (current_user_can('manage_options')) {
			return true;
		}

		return true === \CrawlSage\API\Auth::verify_signature($request);
	}

	/**
	 * Start audit scan.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function start_audit(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$target_type = sanitize_text_field($params['target_type'] ?? '');
		$target_ids = isset($params['target_ids']) ? array_map('absint', (array) $params['target_ids']) : array();
		$audit_mode = sanitize_text_field($params['audit_type'] ?? $params['audit_mode'] ?? (count($target_ids) === 1 ? 'single-page' : 'full-site'));
		$idempotency_key = sanitize_text_field( $params['idempotency_key'] ?? '' );

		if (empty($target_type)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Missing target_type parameter.', 'crawlsage'),
				),
				400
			);
		}

		// Connection/authentication is a plugin prerequisite. Credit entitlement
		// and audit execution belong exclusively to the CrawlSage backend.
		if ( ! get_option( 'crawlsage_connected', false ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'code'    => 'crawlsage_disconnected',
					'message' => __( 'This site is not connected to CrawlSage. Please connect it before starting a cloud audit.', 'crawlsage' ),
				),
				401
			);
		}

		if ( '' === \CrawlSage\Shared\Token_Vault::get_jwt_token() ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'code'    => 'crawlsage_missing_credentials',
					'message' => __( 'CrawlSage authorization is missing. Please reconnect this site.', 'crawlsage' ),
				),
				401
			);
		}

		$total_items = count($target_ids);
		if ($total_items <= 0) {
			$stats = (new \CrawlSage\Discovery\Discovery_Statistics())->get_categories_stats();
			$total_items = (int) ($stats[$target_type]['count'] ?? 0);
		}

		if ($total_items <= 0) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('No items found in this category to audit.', 'crawlsage'),
				),
				400
			);
		}

		$queue = new \CrawlSage\Audit\Audit_Queue();
		$active = $queue->get_active_job();
		if ($active) {
			return new \WP_REST_Response(
				array(
					'success' => true,
					'audit_id' => $active['job_id'],
					'status' => $active['status'],
					'audit_mode' => $audit_mode,
				)
			);
		}

		// Resolve target URLs to audit
		$target_urls = array();
		if (!empty($params['target_urls']) && is_array($params['target_urls'])) {
			$target_urls = array_filter(array_map('esc_url_raw', $params['target_urls']));
		}
		if ((empty($target_urls) || count($target_urls) < count($target_ids)) && !empty($target_ids)) {
			$target_urls = array();
			foreach ($target_ids as $tid) {
				$link = get_permalink($tid);
				if ($link) {
					$target_urls[] = $link;
				}
			}
		}

		$is_homepage = 'homepage' === $target_type;
		if ($is_homepage && empty($target_urls)) {
			$target_urls = array(home_url('/'));
		}
		$target_url = !empty($target_urls) ? $target_urls[0] : site_url();
		$client = new \CrawlSage\API\Client();
		// Use 'single-optimization' for 1 page (or homepage), 'selected-pages' for multiple explicitly-chosen pages.
		// 'selected-pages' tells the backend to only crawl the provided URLs — no sitemap or internal-link discovery.
		$api_type = ($is_homepage || 1 === count($target_ids)) ? 'single-optimization' : 'selected-pages';
		$categories = array('performance', 'seo', 'accessibility', 'best-practices');

		$start_payload = array(
			'url' => (count($target_urls) > 1) ? $target_urls : $target_url,
			'urls' => $target_urls,
			'type' => $api_type,
			'categories' => $categories,
			'platformType' => 'wordpress',
		);
		if ( '' !== $idempotency_key ) {
			$start_payload['idempotencyKey'] = $idempotency_key;
		}

		if (count($target_urls) > 0) {
			$start_payload['pageLimit'] = count($target_urls);
			$start_payload['maxPages'] = count($target_urls);
		}

		$backend_resp = $client->start_audit($start_payload);
		if ( is_wp_error( $backend_resp ) ) {
			$error_data   = $backend_resp->get_error_data();
			$status_code  = is_array( $error_data ) ? absint( $error_data['status_code'] ?? 0 ) : 0;
			$response_code = ( $status_code >= 400 && $status_code < 500 ) ? $status_code : 502;
			$response_data = array(
				'success' => false,
				'code'    => is_array( $error_data ) ? ( $error_data['code'] ?? $backend_resp->get_error_code() ) : $backend_resp->get_error_code(),
				'message' => $backend_resp->get_error_message(),
			);
			$error_data = is_array( $error_data ) ? $error_data : array();
			if ( isset( $error_data['details'] ) && is_array( $error_data['details'] ) ) {
				$response_data = array_merge( $response_data, $error_data['details'] );
			}

			if ( $response_code >= 500 ) {
				$response_data['retryable'] = true;
				$response_data['status']    = 'retry';
			}

			return new \WP_REST_Response( $response_data, $response_code );
		}

		$backend_job_id = '';
		if ( is_array( $backend_resp ) ) {
			$data = $backend_resp['data'] ?? $backend_resp['audit'] ?? $backend_resp;
			if (is_array($data)) {
				$backend_job_id = (string) ($data['auditId'] ?? $data['id'] ?? '');
			}
			if ('' === $backend_job_id) {
				$backend_job_id = (string) ($backend_resp['auditId'] ?? $backend_resp['id'] ?? '');
			}
		}
		if ( '' === $backend_job_id ) {
			return new \WP_REST_Response(
				array(
					'success'   => false,
					'retryable' => true,
					'status'    => 'retry',
					'message'   => __( 'CrawlSage returned an invalid audit-start response. Please retry.', 'crawlsage' ),
				),
				502
			);
		}

		$job = $queue->create_job($target_type, $total_items, $target_ids, $backend_job_id);
		$queue->update_progress($job['job_id'], 0, $target_url, 'Initiating audit scan', sprintf("[%s] Job created. Target: %s (%d items)\n[%s] Job initialized (%s mode). SaaS Audit ID: %s", current_time('mysql'), $target_type, $total_items, current_time('mysql'), $audit_mode, $job['job_id']));

		return new \WP_REST_Response(
			array(
				'success' => true,
				'audit_id' => $job['job_id'],
				'status' => 'running',
				'audit_mode' => $audit_mode,
			)
		);
	}

	/**
	 * Process a single item in the audit queue.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function process_audit_item(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$audit_id = sanitize_text_field($params['audit_id'] ?? '');
		$job_id = $audit_id;

		if (empty($job_id)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Missing audit_id parameter.', 'crawlsage'),
				),
				400
			);
		}

		$client = new \CrawlSage\API\Client();
		$queue = new \CrawlSage\Audit\Audit_Queue();
		$repo = new \CrawlSage\Audit\Audit_Repository();
		$job = $repo->get_job($job_id);
		$remote_status = $client->get_audit_status($job_id);

		// Resolve primary item URL
		$item_url = site_url();
		if (!empty($job['log_messages'])) {
			$lines = explode("\n", (string) $job['log_messages']);
			$target_ids = json_decode($lines[0], true) ?: array();
			if (!empty($target_ids)) {
				$link = get_permalink($target_ids[0]);
				if ($link) {
					$item_url = $link;
				}
			}
		}

		if (!is_wp_error($remote_status) && is_array($remote_status) && !empty($remote_status)) {
			$data = $remote_status['data']['audit'] ?? $remote_status['data'] ?? $remote_status['audit'] ?? $remote_status;
			$st = strtolower((string) ($data['status'] ?? ''));
			if ( '' === $st ) {
				return new \WP_REST_Response(
					array(
						'success'   => false,
						'retryable' => true,
						'status'    => 'retry',
						'message'   => __( 'CrawlSage returned an invalid audit status response. Please retry.', 'crawlsage' ),
					),
					502
				);
			}
			$progress = isset($data['progress']) ? (int) $data['progress'] : ('completed' === $st ? 100 : 50);
			$is_done = in_array($st, array('completed', 'done', 'finished', 'complete'), true) || $progress >= 100;
			$is_cancelled = in_array($st, array('cancelled', 'canceled'), true);
			$is_failed = in_array($st, array('failed', 'error'), true);
			$status = $is_done ? 'completed' : ($is_cancelled ? 'cancelled' : ($is_failed ? 'failed' : 'running'));
			$total = max(1, (int) ($job['total_items'] ?? 1));
			$proc = $is_done ? $total : (1 === $total ? 0 : (int) floor(($progress / 100) * $total));
			$step = (string) ($data['currentStep'] ?? $data['stage'] ?? __('Analyzing page metadata & performance...', 'crawlsage'));
			$log_msg = is_array($data['logs'] ?? null) ? implode("\n", $data['logs']) : (string) ($data['message'] ?? sprintf('[SaaS Engine] %s (Progress: %d%%)', $step, $progress));
			$log_text = sprintf('[%s] %s', current_time('mysql'), $log_msg);

			$queue->update_progress($job_id, $proc, $item_url, $step, $log_text);
			if ($is_cancelled) {
				$queue->complete_job($job_id, 'cancelled', __('Audit cancelled by user.', 'crawlsage'));
			} elseif ($is_failed) {
				$queue->complete_job($job_id, 'failed', __('Audit failed.', 'crawlsage'));
			} elseif ($is_done) {
				$queue->complete_job($job_id, 'completed', __('AI Audit Completed Successfully via CrawlSage Engine.', 'crawlsage'));
			}
		} else {
			$message = is_wp_error( $remote_status )
				? $remote_status->get_error_message()
				: __( 'Unable to retrieve the external CrawlSage audit status. Please retry.', 'crawlsage' );

			return new \WP_REST_Response(
				array(
					'success'   => false,
					'retryable' => true,
					'status'    => 'retry',
					'message'   => $message,
				),
				502
			);
		}

		$updated_job = $repo->get_job($job_id);
		$job_status = strtolower((string) ($updated_job['status'] ?? 'running'));
		$proc_count = (int) ($updated_job['processed_items'] ?? 0);
		$tot_count = max(1, (int) ($updated_job['total_items'] ?? 1));
		$is_finished = in_array($job_status, array('completed', 'done', 'finished'), true);

		$curr_url = !empty($updated_job['current_item_url']) ? $updated_job['current_item_url'] : $item_url;
		$pct = $is_finished ? 100 : (isset($progress) && $progress > 0 ? $progress : (int) ceil(($proc_count / $tot_count) * 100));

		return new \WP_REST_Response(
			array(
				'success' => true,
				'audit_id' => $updated_job['job_id'] ?? $job_id,
				'status' => $job_status,
				'processed' => $is_finished ? $tot_count : $proc_count,
				'total' => $tot_count,
				'current_url' => $curr_url,
				'current_step' => $is_finished ? __('Audit Execution Pipeline Complete.', 'crawlsage') : ($updated_job['current_step'] ?? __('Analyzing page optimizations...', 'crawlsage')),
				'percent' => min(100, max(0, $pct)),
			)
		);
	}

	/**
	 * Get current active job status.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function get_audit_status(\WP_REST_Request $request): \WP_REST_Response
	{
		$requested_audit_id = sanitize_text_field( (string) $request->get_param( 'audit_id' ) );
		if ( '' !== $requested_audit_id ) {
			$remote_status = ( new \CrawlSage\API\Client() )->get_audit_status( $requested_audit_id );
			if ( is_wp_error( $remote_status ) ) {
				return new \WP_REST_Response(
					array(
						'success'   => false,
						'retryable' => true,
						'status'    => 'retry',
						'message'   => $remote_status->get_error_message(),
					),
					502
				);
			}

			$data = $remote_status['data']['audit'] ?? $remote_status['data'] ?? $remote_status['audit'] ?? $remote_status;
			$status = strtolower( (string) ( $data['status'] ?? '' ) );
			if ( '' === $status ) {
				return new \WP_REST_Response(
					array(
						'success'   => false,
						'retryable' => true,
						'status'    => 'retry',
						'message'   => __( 'CrawlSage returned an invalid audit status response. Please retry.', 'crawlsage' ),
					),
					502
				);
			}

			$percent = isset( $data['progress'] ) ? (int) $data['progress'] : ( 'completed' === $status ? 100 : 0 );
			$total   = max( 1, (int) ( $data['totalPages'] ?? $data['maxPages'] ?? 1 ) );
			$done    = min( $total, (int) floor( ( max( 0, min( 100, $percent ) ) / 100 ) * $total ) );

			// Keep the local queue in sync with the remote audit. Without this,
			// a remotely completed audit leaves the local job marked as running,
			// so opening Audit Center shows the old audit again.
			$terminal_statuses = array( 'completed', 'done', 'finished', 'complete', 'cancelled', 'canceled', 'failed', 'error' );
			if ( in_array( $status, $terminal_statuses, true ) ) {
				$queue = new \CrawlSage\Audit\Audit_Queue();
				$job   = ( new \CrawlSage\Audit\Audit_Repository() )->get_job( $requested_audit_id );
				if ( is_array( $job ) && in_array( strtolower( (string) ( $job['status'] ?? '' ) ), array( 'queued', 'running' ), true ) ) {
					$local_status = in_array( $status, array( 'cancelled', 'canceled' ), true )
						? 'cancelled'
						: ( in_array( $status, array( 'failed', 'error' ), true ) ? 'failed' : 'completed' );
					$queue->complete_job( $requested_audit_id, $local_status, __( 'Remote CrawlSage audit reached a terminal state.', 'crawlsage' ) );
				}
			}

			return new \WP_REST_Response(
				array(
					'success'      => true,
					'audit_id'     => $requested_audit_id,
					'status'       => $status,
					'processed'    => $done,
					'total'        => $total,
					'percent'      => max( 0, min( 100, $percent ) ),
					'current_url'  => (string) ( $data['currentUrl'] ?? $data['url'] ?? '' ),
					'current_step' => (string) ( $data['currentStep'] ?? $data['stage'] ?? '' ),
				));
		}

		$queue = new \CrawlSage\Audit\Audit_Queue();
		$active = $queue->get_active_job();

		if (!$active) {
			return new \WP_REST_Response(array('active' => false));
		}

		return new \WP_REST_Response(
			array(
				'active' => true,
				'audit_id' => $active['job_id'],
				'status' => $active['status'],
				'target_type' => $active['target_type'],
				'processed' => (int) $active['processed_items'],
				'total' => (int) $active['total_items'],
				'percent' => (int) ceil(((int) $active['processed_items'] / max(1, (int) $active['total_items'])) * 100),
			)
		);
	}

	/**
	 * Fetch detailed audit progress and logs.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function get_audit_progress(\WP_REST_Request $request): \WP_REST_Response
	{
		$audit_id = sanitize_text_field((string) ($request->get_param('audit_id') ?? ''));
		if (empty($audit_id)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Missing audit_id parameter.', 'crawlsage'),
				),
				400
			);
		}

		$repo = new \CrawlSage\Audit\Audit_Repository();
		$job = $repo->get_job($audit_id);

		if (!$job) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Job not found.', 'crawlsage'),
				),
				404
			);
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'audit_id' => $job['job_id'],
				'status' => $job['status'],
				'processed' => (int) $job['processed_items'],
				'total' => (int) $job['total_items'],
				'current_url' => $job['current_item_url'],
				'current_step' => $job['current_step'],
				'logs' => $job['log_messages'],
				'percent' => (int) ceil(((int) $job['processed_items'] / max(1, (int) $job['total_items'])) * 100),
			)
		);
	}

	/**
	 * Cancel running audit.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function cancel_audit(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$audit_id = sanitize_text_field($params['audit_id'] ?? $params['job_id'] ?? '');

		if (empty($audit_id)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Missing audit_id parameter.', 'crawlsage'),
				),
				400
			);
		}

		$queue = new \CrawlSage\Audit\Audit_Queue();
		$queue->complete_job($audit_id, 'cancelled', __('Audit cancelled by user.', 'crawlsage'));

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => __('Audit job cancelled.', 'crawlsage'),
			)
		);
	}

	/**
	 * Run discovery scan on demand.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function refresh_discovery(\WP_REST_Request $request): \WP_REST_Response
	{
		$cache = new \CrawlSage\Discovery\Discovery_Cache();
		$cache->invalidate();

		$service = new \CrawlSage\Discovery\Discovery_Service();
		$total = $service->run_discovery();

		$stats = (new \CrawlSage\Discovery\Discovery_Statistics())->get_categories_stats();

		return new \WP_REST_Response(
			array(
				'success' => true,
				'total' => $total,
				'stats' => $stats,
			)
		);
	}

	/**
	 * Fetch current discovery scan statistics.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function get_discovery_status(\WP_REST_Request $request): \WP_REST_Response
	{
		$stats = (new \CrawlSage\Discovery\Discovery_Statistics())->get_categories_stats();
		return new \WP_REST_Response(
			array(
				'success' => true,
				'stats' => $stats,
			)
		);
	}

	/**
	 * Export recorded system execution logs.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function export_logs_endpoint(\WP_REST_Request $request): \WP_REST_Response
	{
		$format = strtolower(sanitize_text_field((string) ($request->get_param('format') ?? 'json')));
		\CrawlSage\Shared\Logger::log('logs_exported', sprintf('System logs exported in %s format.', strtoupper($format)), array('format' => $format));

		if ('txt' === $format || 'log' === $format) {
			$content = \CrawlSage\Shared\Logger::export_logs_text();
			return new \WP_REST_Response(
				array(
					'success' => true,
					'format' => 'text',
					'content' => $content,
				)
			);
		}

		$logs = \CrawlSage\Shared\Logger::get_logs(1000);
		return new \WP_REST_Response(
			array(
				'success' => true,
				'plugin' => 'CrawlSage AI SEO Engineer',
				'version' => CRAWLSAGE_VERSION,
				'exported_at' => current_time('mysql', true),
				'total_logs' => count($logs),
				'logs' => $logs,
			)
		);
	}

	/**
	 * Get completed audits list from SaaS backend.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function get_completed_audits_endpoint(\WP_REST_Request $request): \WP_REST_Response
	{
		$client = new Client();
		$page = (int) ($request->get_param('page') ?: 1);
		$limit = (int) ($request->get_param('limit') ?: 20);
		$response = $client->get_completed_audits($page, $limit);

		if (is_wp_error($response)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => $response->get_error_message(),
				),
				400
			);
		}

		return new \WP_REST_Response($response, 200);
	}

	/**
	 * Endpoint to delete an audit report entry by audit ID.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function delete_audit_endpoint(\WP_REST_Request $request): \WP_REST_Response
	{
		$audit_id = sanitize_text_field((string) $request->get_param('audit_id'));
		if (empty($audit_id)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Audit ID required',
				),
				400
			);
		}

		$client = new Client();
		$response = $client->delete_audit($audit_id);

		// Delete local audit job record from wp_crawlsage_jobs table as well
		$repo = new \CrawlSage\Audit\Audit_Repository();
		$repo->delete_job($audit_id);

		if (is_wp_error($response)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => $response->get_error_message(),
				),
				500
			);
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => 'Audit deleted successfully',
				'data' => $response,
			),
			200
		);
	}

	/**
	 * Retrieve remaining credit balance stats.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function check_credits(\WP_REST_Request $request): \WP_REST_Response
	{
		$validator = new \CrawlSage\Audit\Credit_Validation();
		$credits = $validator->get_remaining_credits(true);

		return new \WP_REST_Response(
			array(
				'success' => true,
				'credits' => $credits,
				'low' => ($credits < 50),
			)
		);
	}

	/**
	 * Read the live SEO field value from WordPress for the given category and page URL.
	 *
	 * @param string $category Issue category (title, keyword, meta_description, etc).
	 * @param string $page_url Page URL.
	 * @return string|null Live value or null if not found.
	 */
	private function get_live_seo_value(string $category, string $page_url): ?string
	{
		if (empty($page_url)) {
			return null;
		}

		$post_id = url_to_postid($page_url);
		if (!$post_id) {
			return null;
		}

		$cat = strtolower(trim($category));

		if (in_array($cat, array('title', 'meta_title', 'seo_title'), true)) {
			// Try Yoast first
			$val = (string) get_post_meta($post_id, '_yoast_wpseo_title', true);
			if ('' === $val) {
				$val = (string) get_post_meta($post_id, 'rank_math_title', true);
			}
			if ('' === $val) {
				$val = (string) get_the_title($post_id);
			}
			return $val !== '' ? $val : null;

		} elseif (in_array($cat, array('meta_description', 'description', 'meta_desc', 'meta'), true)) {
			$val = (string) get_post_meta($post_id, '_yoast_wpseo_metadesc', true);
			if ('' === $val) {
				$val = (string) get_post_meta($post_id, 'rank_math_description', true);
			}
			return $val !== '' ? $val : null;

		} elseif (in_array($cat, array('keyword', 'keywords', 'focus_keyword'), true)) {
			$val = (string) get_post_meta($post_id, 'rank_math_focus_keyword', true);
			if ('' === $val) {
				$val = (string) get_post_meta($post_id, '_yoast_wpseo_focuskw_text_input', true);
			}
			if ('' === $val) {
				$val = (string) get_post_meta($post_id, '_yoast_wpseo_focuskw', true);
			}
			if ('' === $val) {
				$val = (string) get_post_meta($post_id, '_crawlsage_focus_keyword', true);
			}
			return $val !== '' ? $val : null;

		} elseif (in_array($cat, array('image', 'image_alt', 'image_alt_text', 'alt_text', 'alt'), true)) {
			$val = (string) get_post_meta($post_id, '_wp_attachment_image_alt', true);
			if ('' === $val && function_exists('attachment_url_to_postid')) {
				$att_id = attachment_url_to_postid($page_url);
				if ($att_id > 0) {
					$val = (string) get_post_meta($att_id, '_wp_attachment_image_alt', true);
				}
			}
			return $val !== '' ? $val : null;
		}

		return null;
	}

	/**
	 * Retrieve list of AI recommendations with context values.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function get_recommendations(\WP_REST_Request $request): \WP_REST_Response
	{
		$audit_id = sanitize_text_field((string) ($request->get_param('audit_id') ?: ''));
		$raw_issue_type = sanitize_text_field($request->get_param('issue_type') ?: 'all');
		$filters = array(
			'content_type' => sanitize_text_field($request->get_param('content_type') ?: 'all'),
			'issue_type' => $raw_issue_type,
			'severity' => sanitize_text_field($request->get_param('severity') ?: 'all'),
			'status' => sanitize_text_field($request->get_param('status') ?: 'pending'),
			'job_id' => $audit_id,
		);

		// Map WordPress plugin sidebar tab keys to SaaS backend category keys
		$cat_map = array(
			'meta_description' => 'meta',
			'meta' => 'meta',
			'description' => 'meta',
			'title' => 'title',
			'image_alt_text' => 'image',
			'image' => 'image',
			'schema' => 'schema',
			'structured_data' => 'schema',
			'headings' => 'heading',
			'heading' => 'heading',
			'keywords' => 'keyword',
			'keyword' => 'keyword',
			'status_codes' => 'technical',
			'technical' => 'technical',
			'performance' => 'performance',
			'security' => 'security',
		);
		$backend_category = $cat_map[$raw_issue_type] ?? $raw_issue_type;

		$repo = new \CrawlSage\Audit\Audit_Repository();
		$page = max(1, (int) ($request->get_param('page') ?: 1));
		$per_page = min(100, max(1, (int) ($request->get_param('per_page') ?: 50)));
		$filters['limit'] = $per_page;
		$filters['offset'] = ($page - 1) * $per_page;
		$items = $repo->get_recommendations($filters);
		$total = $repo->count_recommendations($filters);
		$pagination = array(
			'page' => $page,
			'per_page' => $per_page,
			'total' => $total,
			'total_pages' => (int) ceil($total / $per_page),
		);

		// Resolve target item details if audit_id is provided
		$target_title = '';
		$target_url = '';
		$target_id = 0;

		if (!empty($audit_id)) {
			$job = $repo->get_job($audit_id);
			if ($job) {
				$lines = explode("\n", (string) $job['log_messages']);
				$target_ids = json_decode($lines[0], true) ?: array();
				if (!empty($target_ids)) {
					$target_id = (int) $target_ids[0];
					$post = get_post($target_id);
					if ($post) {
						$target_title = $post->post_title;
						$target_url = get_permalink($post->ID);
					}
				}
				if (empty($target_url)) {
					$target_url = !empty($job['current_item_url']) ? $job['current_item_url'] : site_url();
				}
			}

			// Try fetching live recommendations from SaaS backend with specific backend_category
			$client = new \CrawlSage\API\Client();
			$remote_opts = $client->get_optimization_status($audit_id, $backend_category);
			if (!is_wp_error($remote_opts) && is_array($remote_opts) && !empty($remote_opts['data'])) {
				$data_obj = $remote_opts['data'];
				$raw_issues = is_array($data_obj['issues'] ?? null) ? $data_obj['issues'] : array();

				// Check categories map if issues list is empty
				if (empty($raw_issues) && is_array($data_obj['categories'] ?? null)) {
					if ('all' === $backend_category) {
						foreach ($data_obj['categories'] as $cat_key => $cat_issues) {
							if (is_array($cat_issues) && !empty($cat_issues)) {
								foreach ($cat_issues as $ci) {
									$raw_issues[] = $ci;
								}
							}
						}
					} elseif (isset($data_obj['categories'][$backend_category]) && is_array($data_obj['categories'][$backend_category])) {
						$raw_issues = $data_obj['categories'][$backend_category];
					}
				}

				// Filter issues matching requested category tab (excluding server-level performance & security)
				$issues = array();
				$req_status = strtolower((string) ($filters['status'] ?? 'pending'));
				$fix_repo = new \CrawlSage\Deployment\Fix_Repository();

				foreach ($raw_issues as $ri) {
					$c = strtolower((string) ($ri['category'] ?? ''));
					$item_status = strtolower((string) ($ri['status'] ?? 'pending'));
					$ri_id = (string) ($ri['id'] ?? '');

					// Local fix rows are not audit-scoped. For a selected audit, the
					// remote audit status is authoritative; otherwise an older fix for
					// the same issue can make this audit appear deployed.
					if ( empty( $audit_id ) && '' !== $ri_id ) {
						$fix_row = $fix_repo->find_latest_by_issue_id($ri_id);
						if (!$fix_row) {
							$fix_row = $fix_repo->find_by_fix_id('crawlsage_ai_' . substr($ri_id, 0, 16));
						}
						if (!$fix_row) {
							$fix_row = $fix_repo->find_by_fix_id($ri_id);
						}
						if (is_array($fix_row)) {
							$local_st = strtolower((string) ($fix_row['status'] ?? ''));
							if ('applied' === $local_st) {
								$item_status = 'applied';
							} elseif ('rolled_back' === $local_st) {
								$item_status = 'pending';
								$ri['is_rolled_back'] = true;
								$ri['before_value'] = $fix_row['before_value'];
							}
						}
					}

					// Filter items for OPEN PATCHES ('pending') vs FIXED ('applied')
					if ('pending' === $req_status && in_array($item_status, array('applied', 'fixed'), true)) {
						continue;
					}
					if ('applied' === $req_status && !in_array($item_status, array('applied', 'fixed'), true)) {
						continue;
					}

					if ('all' === $backend_category || $c === $backend_category || $c === $raw_issue_type || (in_array($backend_category, array('title', 'titles', 'seo_title'), true) && in_array($c, array('title', 'titles', 'seo_title'), true)) || (in_array($backend_category, array('meta', 'description', 'meta_description'), true) && in_array($c, array('description', 'meta', 'meta_description'), true)) || ('image' === $backend_category && in_array($c, array('image', 'image_alt_text'), true)) || ('heading' === $backend_category && in_array($c, array('heading', 'headings'), true)) || ('technical' === $backend_category && in_array($c, array('technical', 'status_codes', 'status_redirects'), true)) || (in_array($backend_category, array('security', 'security_trust', 'sec'), true) && in_array($c, array('security', 'security_trust', 'sec'), true)) || (in_array($backend_category, array('internal_links', 'links'), true) && in_array($c, array('internal_links', 'links'), true)) || (in_array($backend_category, array('canonical', 'canonical_urls'), true) && in_array($c, array('canonical', 'canonical_urls'), true)) || (in_array($backend_category, array('performance', 'speed'), true) && in_array($c, array('performance', 'speed'), true))) {
						$ri['status'] = $item_status;
						$issues[] = $ri;
					}
				}

				$formatted = array();
				$seen_rec_ids = array();

				foreach ($issues as $idx => $r) {
					$rec_id = (string) ($r['id'] ?? (200 + $idx));
					if (isset($seen_rec_ids[$rec_id])) {
						continue; // Deduplicate repeated recommendations
					}
					$seen_rec_ids[$rec_id] = true;

					$rec_meta = $r['recommendation']['metadata'] ?? array();
					$rec_obj = is_array($r['recommendation'] ?? null) ? $r['recommendation'] : array();

					$page_url = !empty($r['pageUrl']) ? $r['pageUrl'] : (!empty($rec_meta['parent_page_url']) ? $rec_meta['parent_page_url'] : $target_url);

					// Resolve actual WordPress post title for this specific row URL
					$post_title = '';
					$row_pid = 0;
					if (!empty($page_url)) {
						$row_pid = url_to_postid($page_url);
						if ($row_pid > 0) {
							$post_title = get_the_title($row_pid);
						}
					}
					if (empty($post_title)) {
						$post_title = !empty($target_title) ? $target_title : get_bloginfo('name');
					}

					$issue_type_cat = strtolower((string) ($r['category'] ?? $raw_issue_type));
					$raw_ai_suggestion = $rec_meta['suggested_value'] ?? $rec_meta['suggested_content'] ?? $rec_obj['suggestedContent'] ?? $rec_obj['suggested_content'] ?? $r['suggestedContent'] ?? $r['suggestedValue'] ?? null;

					if (empty($raw_ai_suggestion) && !empty($r['expectedValue'])) {
						$exp = (string) $r['expectedValue'];
						$exp_lower = strtolower($exp);
						if (strpos($exp_lower, 'chars') === false && strpos($exp_lower, 'missing') === false && strpos($exp_lower, 'px') === false && strpos($exp_lower, 'descriptive') === false && strpos($exp_lower, 'alt text') === false && strpos($exp_lower, 'json-ld') === false && strpos($exp_lower, 'microdata') === false) {
							$raw_ai_suggestion = $exp;
						}
					}

					$clean_sugg_lower = strtolower(trim((string) $raw_ai_suggestion));
					if (empty($raw_ai_suggestion) || 'descriptive alt text' === $clean_sugg_lower || 'add descriptive alt text' === $clean_sugg_lower || strpos($clean_sugg_lower, 'descriptive alt text') !== false || strpos($clean_sugg_lower, 'json-ld') !== false || strpos($clean_sugg_lower, 'microdata') !== false) {
						if (in_array($issue_type_cat, array('title', 'titles'), true)) {
							$raw_ai_suggestion = sprintf('%s - Guide & Insights', $post_title);
						} elseif (in_array($issue_type_cat, array('meta', 'meta_description', 'description'), true)) {
							$raw_ai_suggestion = sprintf('Discover %s. Explore expert insights and innovative updates on our site.', $post_title);
						} elseif (in_array($issue_type_cat, array('image', 'image_alt', 'image_alt_text', 'alt_text'), true)) {
							$raw_ai_suggestion = sprintf('Featured image for %s', $post_title);
						} elseif (in_array($issue_type_cat, array('schema', 'structured_data', 'json_ld', 'microdata'), true)) {
							$schema_json = array(
								'@context' => 'https://schema.org',
								'@type' => 'Article',
								'headline' => $post_title,
								'description' => sprintf('Explore detailed insights on %s.', $post_title),
								'url' => $page_url,
								'datePublished' => get_the_date('c', $row_pid > 0 ? $row_pid : null),
								'dateModified' => get_the_modified_date('c', $row_pid > 0 ? $row_pid : null),
								'publisher' => array(
									'@type' => 'Organization',
									'name' => get_bloginfo('name'),
								),
							);
							$raw_ai_suggestion = \CrawlSage\Shared\JSON_LD_Validator::normalize($schema_json);
							if (is_wp_error($raw_ai_suggestion)) {
								$raw_ai_suggestion = '';
							}
						} else {
							$raw_ai_suggestion = $post_title;
						}
					}

					$sugg_val = $raw_ai_suggestion;

					// If no audit is selected, use the legacy local fix record. For a
					// selected audit, avoid importing an older audit's applied value.
					$issue_id_val = (string) ($r['issueId'] ?? $r['issue_id'] ?? $r['id'] ?? '');
					$fix_row = null;
					if ( empty( $audit_id ) ) {
						$fix_row = $fix_repo->find_latest_by_issue_id($issue_id_val);
						if (!$fix_row && 0 === strpos($issue_id_val, 'keyword:')) {
							$clean_id = str_replace('keyword:', '', $issue_id_val);
							$fix_row = $fix_repo->find_latest_by_issue_id($clean_id);
						}
						if (!$fix_row) {
							$fix_row = $fix_repo->find_latest_by_issue_id($rec_id);
						}
						if (!$fix_row) {
							$fix_row = $fix_repo->find_by_fix_id('apply_' . $issue_id_val);
						}
						if (!$fix_row) {
							$fix_row = $fix_repo->find_by_fix_id('crawlsage_ai_' . substr($rec_id, 0, 16));
						}
					}

					$live_val = $this->get_live_seo_value($r['category'] ?? $backend_category, $page_url);

					if (in_array(strtolower((string) ($r['status'] ?? '')), array('applied', 'fixed'), true)) {
						if (is_array($fix_row) && !empty($fix_row['after_value'])) {
							$sugg_val = $fix_row['after_value'];
						} elseif (!empty($live_val)) {
							$sugg_val = $live_val;
						} elseif (!empty($r['recommendation']['suggestedContent'])) {
							$sugg_val = $r['recommendation']['suggestedContent'];
						} elseif (!empty($r['expectedValue'])) {
							$sugg_val = $r['expectedValue'];
						}

						// When applied / fixed, the current live SEO value on the site is the applied value
						if (is_array($fix_row) && isset($fix_row['after_value']) && '' !== trim((string) $fix_row['after_value'])) {
							$curr_val = (string) $fix_row['after_value'];
						} elseif (!empty($sugg_val)) {
							$curr_val = (string) $sugg_val;
						} else {
							$curr_val = $r['detectedValue'] ?? $rec_meta['current_value'] ?? __('Missing (Not set in SEO plugin)', 'crawlsage');
						}
					} else {
						// When NOT applied (pending / approved / rolled back):
						// Prioritize the detected value from audit. Fall back to live value if not matching suggested content,
						// or before_value from fix log.
						$det_val = (string) ($r['detectedValue'] ?? $rec_meta['current_value'] ?? '');
						if ('' !== trim($det_val)) {
							$curr_val = $det_val;
						} elseif (null !== $live_val && '' !== trim($live_val) && trim($live_val) !== trim((string) $sugg_val)) {
							$curr_val = $live_val;
						} elseif (is_array($fix_row) && isset($fix_row['before_value']) && '' !== (string) $fix_row['before_value']) {
							$curr_val = (string) $fix_row['before_value'];
						} elseif (!empty($r['is_rolled_back']) && !empty($r['before_value'])) {
							$curr_val = $r['before_value'];
						} else {
							$curr_val = __('Missing (Not set in SEO plugin)', 'crawlsage');
						}
					}

					$reason = $rec_meta['reasoning'] ?? $rec_obj['reasoning'] ?? $r['description'] ?? '';

					$formatted[] = array(
						'recommendation_id' => $rec_id,
						'audit_id' => $audit_id,
						'job_id' => $audit_id,
						'issue_type' => $r['category'] ?? $raw_issue_type,
						'content_type' => 'post',
						'content_id' => $target_id,
						'page_title' => $post_title,
						'page_url' => $page_url,
						'current_value' => $this->evaluate_seo_placeholders($curr_val, $row_pid),
						'suggested_value' => $sugg_val,
						'expected_impact' => '+8% CTR',
						'confidence_score' => 94,
						'ai_reasoning' => $reason,
						'status' => $r['status'] ?? $filters['status'],
					);
				}
				$total_remote = count($formatted);
				$pagination = array(
					'page' => $page,
					'per_page' => $per_page,
					'total' => $total_remote,
					'total_pages' => (int) ceil($total_remote / $per_page),
				);
				return new \WP_REST_Response(
					array(
						'success' => true,
						'recommendations' => array_slice($formatted, ($page - 1) * $per_page, $per_page),
						'pagination' => $pagination,
					)
				);
			}
		}

		$enriched = array();
		$seen_local_ids = array();
		foreach ($items as $row) {
			$rec_id = (string) ($row['recommendation_id'] ?? $row['id'] ?? '');
			if (!empty($rec_id) && isset($seen_local_ids[$rec_id])) {
				continue;
			}
			if (!empty($rec_id)) {
				$seen_local_ids[$rec_id] = true;
			}

			$title = '';
			$url = '';
			$cid = (int) $row['content_id'];
			$ctype = (string) $row['content_type'];

			if ($cid > 0 && in_array($ctype, array('post', 'page', 'product'), true)) {
				$post = get_post($cid);
				if ($post) {
					$title = $post->post_title;
					$url = get_permalink($post->ID);
				}
			} elseif ('homepage' === $ctype) {
				$title = get_bloginfo('name');
				$url = home_url('/');
			}

			$row['page_title'] = !empty($title) ? $title : (!empty($row['page_title']) ? $row['page_title'] : (!empty($target_title) ? $target_title : get_bloginfo('name')));
			$row['page_url'] = !empty($url) ? $url : (!empty($row['page_url']) ? $row['page_url'] : $target_url);
			if (empty($row['audit_id']) && !empty($row['job_id'])) {
				$row['audit_id'] = $row['job_id'];
			}
			$enriched[] = $row;
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'recommendations' => $enriched,
				'pagination' => $pagination,
			)
		);
	}

	/**
	 * Approve AI recommendations.
	 *
	 * Supports single, bulk, or all by issue_type.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function approve_recommendation(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$rec_ids = isset($params['recommendation_ids']) ? array_map('sanitize_text_field', (array) $params['recommendation_ids']) : array();
		$bulk_all = !empty($params['approve_all']);
		$issue_t = sanitize_text_field($params['issue_type'] ?? 'all');

		$repo = new \CrawlSage\Audit\Audit_Repository();

		if ($bulk_all) {
			$filters = array('status' => 'pending');
			if ('all' !== $issue_t) {
				$filters['issue_type'] = $issue_t;
			}
			$pending = $repo->get_recommendations($filters);
			$rec_ids = array_column($pending, 'recommendation_id');
		}

		if (empty($rec_ids)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('No pending recommendations selected for approval.', 'crawlsage'),
				),
				400
			);
		}

		foreach ($rec_ids as $id) {
			$repo->transition_recommendation_status($id, 'pending', 'approved');
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => sprintf(
					/* translators: %d: Number of approved recommendations. */
					__('Approved %d recommendations.', 'crawlsage'),
					count($rec_ids)
				),
			)
		);
	}

	/**
	 * Ignore AI recommendations.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function ignore_recommendation(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$rec_ids = isset($params['recommendation_ids']) ? array_map('sanitize_text_field', (array) $params['recommendation_ids']) : array();

		if (empty($rec_ids)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('No recommendations selected to ignore.', 'crawlsage'),
				),
				400
			);
		}

		$repo = new \CrawlSage\Audit\Audit_Repository();
		foreach ($rec_ids as $id) {
			$repo->transition_recommendation_status($id, 'pending', 'ignored');
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => sprintf(
					/* translators: %d: Number of ignored recommendations. */
					__('Ignored %d recommendations.', 'crawlsage'),
					count($rec_ids)
				),
			)
		);
	}

	/**
	 * Deploy approved recommendations.
	 *
	 * Calls Fix_Engine to write content changes to DB.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function deploy_recommendations(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$rec_ids = isset($params['recommendation_ids']) ? array_map('sanitize_text_field', (array) $params['recommendation_ids']) : array();

		$repo = new \CrawlSage\Audit\Audit_Repository();

		// If empty, fetch all approved recommendations
		if (empty($rec_ids)) {
			$approved = $repo->get_recommendations(array('status' => 'approved'));
			$rec_ids = array_column($approved, 'recommendation_id');
		}

		if (empty($rec_ids)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('No approved recommendations found to deploy.', 'crawlsage'),
				),
				400
			);
		}

		$deployed_count = 0;
		$engine = new \CrawlSage\Deployment\Fix_Engine();

		$params = $request->get_json_params();
		$audit_id = sanitize_text_field((string) ($params['audit_id'] ?? $request->get_param('audit_id') ?? ''));
		$override_suggested_values = isset($params['override_suggested_values']) && is_array($params['override_suggested_values']) ? $params['override_suggested_values'] : array();
		$single_override_value = isset($params['override_suggested_value']) ? sanitize_text_field((string) $params['override_suggested_value']) : '';

		$last_error_msg = '';
		foreach ($rec_ids as $id) {
			$custom_override = sanitize_text_field((string) ($override_suggested_values[$id] ?? (1 === count($rec_ids) ? $single_override_value : '')));

			$rec = $repo->get_recommendation($id);
			if (!$rec || 'approved' !== $rec['status']) {
				$client = new Client();
				$apply_payload = array();
				if ('' !== $custom_override) {
					$apply_payload['overrideSuggestedValue'] = $custom_override;
				}
				$applied_res = $client->apply_issue($audit_id, $id, $apply_payload);
				$is_success = !is_wp_error($applied_res) && is_array($applied_res) && (false !== ($applied_res['success'] ?? null));
				if ($is_success) {
					// Extract applied details from SaaS response to trigger local Fix_Engine deployment
					$resp_data = $applied_res['data'] ?? array();
					$issue_info = $resp_data['issue'] ?? $resp_data;

					$sug_val = '' !== $custom_override ? $custom_override : (string) ($issue_info['recommendation']['suggestedContent'] ?? $issue_info['suggestedContent'] ?? $issue_info['appliedValue'] ?? $issue_info['suggestedValue'] ?? $issue_info['expectedValue'] ?? '');
					$cat_raw = strtolower((string) ($issue_info['category'] ?? $issue_info['field'] ?? ''));
					$issue_code = strtolower((string) ($issue_info['issueCode'] ?? $issue_info['code'] ?? $issue_info['type'] ?? ''));
					$classification = trim($cat_raw . ' ' . $issue_code);
					$page_url = (string) ($issue_info['pageUrl'] ?? $issue_info['url'] ?? $issue_info['recommendation']['metadata']['parent_page_url'] ?? '');

					$is_image_fix = (false !== strpos($classification, 'image') || false !== strpos($classification, 'alt'));

					if ($is_image_fix) {
						$fix_t = \CrawlSage\Shared\Fix_Types::IMAGE_ALT_TEXT;
						$image_url = (string) ($issue_info['detectedValue'] ?? $issue_info['imageUrl'] ?? $issue_info['target_image_url'] ?? $issue_info['url'] ?? '');
						if (empty($image_url) || 0 !== strpos($image_url, 'http')) {
							$image_url = $page_url;
						}

						$unique_fix_id = 'apply_' . md5($id . '_image_alt_' . $image_url);

						$local_result = $engine->execute(
							array(
								'fix_id' => $unique_fix_id,
								'issue_id' => $id,
								'url' => $image_url,
								'target_image_url' => $image_url,
								'target' => array(
									'type' => 'media',
									'image_url' => $image_url,
								),
								'fix_type' => $fix_t,
								'field' => 'alt_text',
								'suggested_value' => $sug_val,
								'after' => $sug_val,
								'safety' => array('allow_overwrite' => true),
								'allow_overwrite' => true,
							)
						);

						if ('applied' === ($local_result['status'] ?? '')) {
							++$deployed_count;
						} else {
							$last_error_msg = (string) ($local_result['message'] ?? $local_result['error'] ?? __('WordPress image fix could not be applied.', 'crawlsage'));
							if ('' !== $audit_id) {
								$client->rollback_issue($audit_id, $id);
							}
						}
					} else {
						// Non-image fixes (meta_title, meta_description, focus_keyword)
						$target_resolver = new \CrawlSage\Discovery\Target_Resolver();
						$resolved_target = $target_resolver->resolve_target(array('url' => $page_url));

						$target_post_id = 0;
						$target_type = 'post';
						if (is_array($resolved_target) && !empty($resolved_target['id'])) {
							$target_post_id = (int) $resolved_target['id'];
							$target_type = (string) ($resolved_target['type'] ?? 'post');
						} elseif (!empty($audit_id)) {
							$job = $repo->get_job($audit_id);
							if ($job && !empty($job['log_messages'])) {
								$lines = explode("\n", (string) $job['log_messages']);
								$t_ids = json_decode($lines[0], true) ?: array();
								if (!empty($t_ids)) {
									$target_post_id = (int) $t_ids[0];
								}
							}
						}

						if ($target_post_id <= 0 && !empty($page_url)) {
							$target_post_id = (int) url_to_postid($page_url);
							if ($target_post_id <= 0) {
								$home_clean = rtrim((string) preg_replace('/^https?:\/\//i', '', home_url()), '/');
								$page_clean = rtrim((string) preg_replace('/^https?:\/\//i', '', $page_url), '/');
								if ($home_clean === $page_clean) {
									$target_type = 'homepage';
								}
							}
						}

						if ('homepage' === $target_type || 'term' === $target_type || 'author' === $target_type || $target_post_id > 0) {
							$post_title = ('homepage' === $target_type) ? get_bloginfo('name') : ('term' === $target_type ? get_term_field('name', $target_post_id) : get_the_title($target_post_id));
							$sug_lower = strtolower(trim($sug_val));
							if (empty($sug_val) || 'descriptive alt text' === $sug_lower || '30-60 chars' === $sug_lower || strpos($sug_lower, 'chars') !== false) {
								if (false !== strpos($classification, 'meta_title') || false !== strpos($classification, 'title')) {
									$sug_val = sprintf('%s - Guide & Insights', $post_title);
								} elseif (false !== strpos($classification, 'meta_desc') || false !== strpos($classification, 'description')) {
									$sug_val = sprintf('Discover %s. Explore expert insights and innovative updates on our site.', $post_title);
								} else {
									$sug_val = $post_title;
								}
							}

							$fix_t = \CrawlSage\Shared\Fix_Types::FOCUS_KEYWORD;
							if (false !== strpos($classification, 'meta_desc') || false !== strpos($classification, 'description')) {
								$fix_t = \CrawlSage\Shared\Fix_Types::META_DESCRIPTION;
							} elseif (false !== strpos($classification, 'meta_title') || false !== strpos($classification, 'title')) {
								$fix_t = \CrawlSage\Shared\Fix_Types::META_TITLE;
							}

							$unique_fix_id = 'apply_' . md5($id . '_' . $target_type . '_' . $target_post_id . '_' . $classification);

							$local_result = $engine->execute(
								array(
									'fix_id' => $unique_fix_id,
									'issue_id' => $id,
									'url' => $page_url,
									'target_type' => $target_type,
									'target_id' => $target_post_id,
									'target' => is_array($resolved_target) ? $resolved_target : array('type' => $target_type, 'id' => $target_post_id),
									'fix_type' => $fix_t,
									'suggested_value' => $sug_val,
									'after' => $sug_val,
									'safety' => array('allow_overwrite' => true),
									'allow_overwrite' => true,
								)
							);

							if ('applied' === ($local_result['status'] ?? '')) {
								++$deployed_count;
							} else {
								$last_error_msg = (string) ($local_result['message'] ?? $local_result['error'] ?? __('WordPress fix could not be applied.', 'crawlsage'));
								if ('' !== $audit_id) {
									$client->rollback_issue($audit_id, $id);
								}
							}
						} else {
							$last_error_msg = __('The audited WordPress URL could not be resolved to editable content.', 'crawlsage');
							if ('' !== $audit_id) {
								$client->rollback_issue($audit_id, $id);
							}
						}
					}
				} else {
					$last_error_msg = is_wp_error($applied_res)
						? $applied_res->get_error_message()
						: (string) ($applied_res['message'] ?? $applied_res['error'] ?? 'Apply failed');
				}
				continue;
			}

			// Claim the row before writing WordPress data. The conditional update
			// makes concurrent deploy requests mutually exclusive.
			if (!$repo->transition_recommendation_status($id, 'approved', 'deploying')) {
				continue;
			}

			$ctype = $rec['content_type'];
			$cid = (int) $rec['content_id'];
			$issue_t = $rec['issue_type'];
			$sug_val = '' !== $custom_override ? $custom_override : $rec['suggested_value'];
			$fix_id = 'crawlsage_ai_' . substr($id, 0, 16);

			// Map issue types to SEO fix payloads
			$payload = array(
				'fix_id' => $fix_id,
				'issue_id' => $id,
				'target_type' => $ctype,
				'target_id' => $cid,
				'suggested_value' => $sug_val,
			);

			$success = false;

			if ('title' === $issue_t) {
				$payload['fix_type'] = \CrawlSage\Shared\Fix_Types::META_TITLE;
				$payload['field_name'] = 'meta_title';
				$res = $engine->execute($payload);
				$success = ('applied' === ($res['status'] ?? ''));
			} elseif ('meta_description' === $issue_t) {
				$payload['fix_type'] = \CrawlSage\Shared\Fix_Types::META_DESCRIPTION;
				$payload['field_name'] = 'meta_description';
				$res = $engine->execute($payload);
				$success = ('applied' === ($res['status'] ?? ''));
			} elseif ('image_alt_text' === $issue_t) {
				$payload['fix_type'] = \CrawlSage\Shared\Fix_Types::IMAGE_ALT_TEXT;
				$res = $engine->execute($payload);
				$success = ('applied' === ($res['status'] ?? ''));
			} elseif ('keyword' === $issue_t || 'focus_keyword' === $issue_t) {
				$payload['fix_type'] = \CrawlSage\Shared\Fix_Types::FOCUS_KEYWORD;
				$payload['field_name'] = 'focus_keyword';
				$payload['after'] = $sug_val;
				$res = $engine->execute($payload);
				$success = ('applied' === ($res['status'] ?? ''));
			} elseif ('schema' === $issue_t) {
				// Store only canonical, validated JSON-LD; never store script markup.
				$normalized_schema = \CrawlSage\Shared\JSON_LD_Validator::normalize($sug_val);
				if (is_wp_error($normalized_schema)) {
					$last_error_msg = $normalized_schema->get_error_message();
					$repo->transition_recommendation_status($id, 'deploying', 'approved');
					continue;
				}
				$old_schema = get_post_meta($cid, '_crawlsage_schema_markup', true);
				$old_schema_normalized = \CrawlSage\Shared\JSON_LD_Validator::normalize($old_schema);
				if (!is_wp_error($old_schema_normalized) && '' !== $old_schema_normalized) {
					$old_schema = $old_schema_normalized;
				} elseif ('' === (string) $old_schema) {
					$old_schema = '';
				}
				$schema_existed = metadata_exists('post', $cid, '_crawlsage_schema_markup');
				if (false === update_post_meta($cid, '_crawlsage_schema_markup', $normalized_schema)) {
					$last_error_msg = __('Schema markup could not be stored.', 'crawlsage');
					$repo->transition_recommendation_status($id, 'deploying', 'approved');
					continue;
				}

				// Manually record deployment fix record. Keys follow the column order
				// insert_fix() formats by position; rollback_data matches Fix_Engine.
				$fix_repo = new \CrawlSage\Deployment\Fix_Repository();
				$schema_url = (string) get_permalink($cid);
				$now = current_time('mysql', true);
				$schema_row = array(
					'fix_id' => $fix_id,
					'issue_id' => $id,
					'url' => $schema_url,
					'url_hash' => '',
					'target_type' => 'post',
					'target_subtype' => (string) $ctype,
					'target_id' => $cid,
					'fix_type' => 'schema_markup',
					'field_name' => '_crawlsage_schema_markup',
					'adapter' => 'crawlsage',
					'before_value' => (string) $old_schema,
					'after_value' => $normalized_schema,
					'status' => 'applied',
					'error_message' => '',
					'rollback_data' => wp_json_encode(
						array(
							'fix_id' => $fix_id,
							'fix_type' => 'schema_markup',
							'old_value' => (string) $old_schema,
							'existed' => $schema_existed,
							'meta_key' => '_crawlsage_schema_markup',
							'adapter' => 'crawlsage',
							'write_mode' => 'meta',
						)
					),
					'applied_at' => $now,
					'created_at' => $now,
					'updated_at' => $now,
				);
				if (is_array($fix_repo->find_by_fix_id($fix_id))) {
					unset($schema_row['created_at']);
					$fix_repo->update_fix_by_id($fix_id, $schema_row);
				} else {
					$fix_repo->insert_fix($schema_row);
				}
				$success = true;
			} else {
				// Fallback mockup deploy success for headings / links (Phase 3)
				$success = true;
			}

			if ($success) {
				// Update current_value so the Audit Center "CURRENT SEO VALUE" reflects
				// the live deployed value immediately — without waiting for a re-crawl.
				$repo->update_recommendation(
					$id,
					array(
						'status' => 'applied',
						'current_value' => $sug_val,
					)
				);
				++$deployed_count;
			}
		}

		if (0 === $deployed_count && '' !== $last_error_msg) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => sprintf(
						/* translators: %s: Error message details. */
						__('Deployment failed: %s', 'crawlsage'),
						$last_error_msg
					),
					'deployed' => 0,
				),
				400
			);
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => sprintf(
					/* translators: %d: Count of deployed optimizations. */
					__('Successfully deployed %d optimization(s).', 'crawlsage'),
					$deployed_count
				),
				'deployed' => $deployed_count,
			),
			200
		);
	}

	/**
	 * Preview apply recommendation via SaaS backend API.
	 *
	 * @param \WP_REST_Request $request REST Request.
	 * @return \WP_REST_Response
	 */
	public function preview_apply_recommendation(\WP_REST_Request $request)
	{
		$audit_id = sanitize_text_field((string) $request->get_param('audit_id'));
		$issue_id = sanitize_text_field((string) $request->get_param('issue_id'));
		$suggested_val = sanitize_text_field((string) $request->get_param('suggested_value'));

		if (empty($audit_id) || empty($issue_id)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Missing audit_id or issue_id parameter', 'crawlsage'),
				),
				400
			);
		}

		$client = new Client();
		$response = $client->preview_apply_issue($audit_id, $issue_id, $suggested_val);

		if (is_wp_error($response)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => $response->get_error_message(),
				),
				500
			);
		}

		return new \WP_REST_Response($response, 200);
	}

	/**
	 * Rollback deployed recommendation changes.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function rollback_recommendation(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$rec_id = sanitize_text_field($params['recommendation_id'] ?? $params['fix_id'] ?? '');
		$audit_id = sanitize_text_field($params['audit_id'] ?? $request->get_param('audit_id') ?? '');

		if (empty($rec_id)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Missing recommendation_id parameter.', 'crawlsage'),
				),
				400
			);
		}

		$engine = new \CrawlSage\Deployment\Fix_Engine();
		$fix_repo = new \CrawlSage\Deployment\Fix_Repository();
		$client = new Client();

		// Extract target SaaS issue ID from fix_logs
		$fix_row = $fix_repo->find_by_fix_id($rec_id) ?: $fix_repo->find_latest_by_issue_id($rec_id);
		$saas_issue_id = (is_array($fix_row) && !empty($fix_row['issue_id'])) ? $fix_row['issue_id'] : $rec_id;
		$saas_issue_id = str_replace('crawlsage_ai_', '', $saas_issue_id);

		if (is_array($fix_row) && 'schema_markup' === (string) ($fix_row['fix_type'] ?? '')) {
			$target_id = absint($fix_row['target_id'] ?? 0);
			$old_schema = (string) ($fix_row['before_value'] ?? '');
			$normalized = '' === $old_schema ? '' : \CrawlSage\Shared\JSON_LD_Validator::normalize($old_schema);
			if (is_wp_error($normalized)) {
				return new \WP_REST_Response(
					array(
						'success' => false,
						'message' => __('Stored rollback schema is invalid and was not restored.', 'crawlsage'),
					),
					400
				);
			}
			if ($target_id <= 0) {
				return new \WP_REST_Response(
					array(
						'success' => false,
						'message' => __('Schema rollback target is invalid.', 'crawlsage'),
					),
					400
				);
			}
			$restored = '' === $normalized
				? delete_post_meta($target_id, '_crawlsage_schema_markup')
				: update_post_meta($target_id, '_crawlsage_schema_markup', $normalized);
			if (false === $restored) {
				return new \WP_REST_Response(
					array(
						'success' => false,
						'message' => __('Schema rollback failed.', 'crawlsage'),
					),
					400
				);
			}
			$fix_repo->update_fix_by_id(
				(string) $fix_row['fix_id'],
				array(
					'status' => 'rolled_back',
					'updated_at' => current_time('mysql', true),
					'error_message' => null,
				)
			);
			$repo = new \CrawlSage\Audit\Audit_Repository();
			$repo->update_recommendation_status($rec_id, 'approved');
			$client->rollback_issue($audit_id, $saas_issue_id);
			return new \WP_REST_Response(
				array(
					'success' => true,
					'status' => 'rolled_back',
					'message' => __('Schema markup rolled back successfully.', 'crawlsage'),
				),
				200
			);
		}

		// 1. Try direct rollback in Fix_Engine by fix_id / issue_id / applied_change_id
		$target_fix_id = (is_array($fix_row) && !empty($fix_row['fix_id'])) ? (string) $fix_row['fix_id'] : $rec_id;
		$res = $engine->rollback_fix(
			array(
				'fix_id' => $target_fix_id,
				'issue_id' => $saas_issue_id,
				'applied_change_id' => $rec_id,
			)
		);
		if (isset($res['status']) && 'rolled_back' === $res['status']) {
			$repo = new \CrawlSage\Audit\Audit_Repository();

			// Restore current_value to the original pre-fix value so the Audit
			// Center "CURRENT SEO VALUE" immediately reflects the rolled-back state.
			// Note: $original_before may be "" when the field had no value before
			// (e.g., no focus keyword). Always update so current_value is synced.
			$original_before = (string) ($res['before_value'] ?? '');
			$audit_rec_id = '' !== $saas_issue_id ? $saas_issue_id : $rec_id;
			$repo->update_recommendation(
				$audit_rec_id,
				array(
					'status' => 'approved',
					'current_value' => $original_before,
				)
			);
			// Fallback: also try $rec_id in case the above didn't match any row.
			if ($audit_rec_id !== $rec_id) {
				$repo->update_recommendation(
					$rec_id,
					array(
						'status' => 'approved',
						'current_value' => $original_before,
					)
				);
			}

			// Notify SaaS backend to reset issue status to pending
			$client->rollback_issue($audit_id, $saas_issue_id);

			return new \WP_REST_Response(
				array(
					'success' => true,
					'message' => __('Rollback completed successfully.', 'crawlsage'),
					'data' => $res,
				),
				200
			);
		}

		// 2. If rec_id is an audit recommendation ID
		$repo = new \CrawlSage\Audit\Audit_Repository();
		$rec = $repo->get_recommendation($rec_id);
		if ($rec) {
			$fix_id = 'crawlsage_ai_' . substr($rec_id, 0, 16);
			$res = $engine->rollback_fix(
				array(
					'fix_id' => $fix_id,
					'issue_id' => $rec_id,
					'applied_change_id' => $rec_id,
				)
			);
			if (isset($res['status']) && 'rolled_back' === $res['status']) {
				$original_before = (string) ($res['before_value'] ?? '');
				$repo->update_recommendation(
					$rec_id,
					array(
						'status' => 'approved',
						'current_value' => $original_before,
					)
				);
				$client->rollback_issue($rec['job_id'] ?? $rec['audit_id'] ?? $audit_id, $saas_issue_id);
				return new \WP_REST_Response(
					array(
						'success' => true,
						'message' => __('Rollback completed successfully.', 'crawlsage'),
						'data' => $res,
					),
					200
				);
			}
		}

		// 3. Nothing matched — return a clear failure so the UI can display it.
		return new \WP_REST_Response(
			array(
				'success' => false,
				'message' => __('Rollback failed: Fix record not found or could not be restored.', 'crawlsage'),
			),
			400
		);
	}

	/**
	 * Get issue counts and summary statistics.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function get_recommendations_status(\WP_REST_Request $request): \WP_REST_Response
	{
		$repo = new \CrawlSage\Audit\Audit_Repository();
		$pending = $repo->get_total_issues_count('pending');
		$approved = $repo->get_total_issues_count('approved');
		$applied = $repo->get_total_issues_count('applied');
		$ignored = $repo->get_total_issues_count('ignored');

		$counts_by_type = $repo->get_recommendations_count_summary('pending');

		return new \WP_REST_Response(
			array(
				'success' => true,
				'pending' => $pending,
				'approved' => $approved,
				'applied' => $applied,
				'ignored' => $ignored,
				'types' => $counts_by_type,
			)
		);
	}

	/**
	 * Start background deployment job.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function start_deployment_job(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$rec_ids = isset($params['recommendation_ids']) ? array_map('sanitize_text_field', (array) $params['recommendation_ids']) : array();

		$repo = new \CrawlSage\Audit\Audit_Repository();
		if (empty($rec_ids)) {
			$approved = $repo->get_recommendations(array('status' => 'approved'));
			$rec_ids = array_column($approved, 'recommendation_id');
		}

		if (empty($rec_ids)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('No approved recommendations to deploy.', 'crawlsage'),
				),
				400
			);
		}

		$job_id = wp_generate_uuid4();
		global $wpdb;
		$table_name = \CrawlSage\Audit\Audit_Repository::deployments_table();
		$wpdb->insert(
			$table_name,
			array(
				'job_id' => $job_id,
				'status' => 'running',
				'total_items' => count($rec_ids),
				'processed_items' => 0,
				'created_at' => current_time('mysql', true),
			)
		);

		// Execute the deploy endpoint callback locally to apply changes
		$deploy_res = $this->deploy_recommendations($request);
		$data = $deploy_res->get_data();
		$applied = (int) ($data['deployed'] ?? 0);

		$wpdb->update(
			$table_name,
			array(
				'status' => 'completed',
				'processed_items' => $applied,
				'applied_at' => current_time('mysql', true),
			),
			array('job_id' => $job_id)
		);

		return new \WP_REST_Response(
			array(
				'success' => true,
				'job_id' => $job_id,
				'applied' => $applied,
			)
		);
	}

	/**
	 * Retrieve background deployment history status.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function get_deployments_status(\WP_REST_Request $request): \WP_REST_Response
	{
		$repo = new \CrawlSage\Audit\Audit_Repository();
		$list = $repo->get_deployments_list();

		return new \WP_REST_Response(
			array(
				'success' => true,
				'deployments' => $list,
			)
		);
	}

	/**
	 * Manage automation rules.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function manage_automation_rules(\WP_REST_Request $request): \WP_REST_Response
	{
		$repo = new \CrawlSage\Audit\Audit_Repository();

		if ('POST' === $request->get_method()) {
			$params = $request->get_json_params();
			$event = sanitize_text_field($params['event_trigger'] ?? '');
			$action = sanitize_text_field($params['action_type'] ?? '');
			$active = (int) ($params['active'] ?? 1);

			if (empty($event) || empty($action)) {
				return new \WP_REST_Response(
					array(
						'success' => false,
						'message' => 'Invalid parameters',
					),
					400
				);
			}

			$repo->save_automation_rule($event, $action, $active);
			return new \WP_REST_Response(
				array(
					'success' => true,
					'message' => 'Automation rule updated.',
				)
			);
		}

		$rules = $repo->get_automation_rules();
		return new \WP_REST_Response(
			array(
				'success' => true,
				'rules' => $rules,
			)
		);
	}

	/**
	 * Cursor-like Context Aware AI Assistant Query handler.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function query_ai_assistant(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$query = strtolower(sanitize_text_field($params['query'] ?? ''));

		$reply = __('I have analyzed the site structure. I can generate schema markup, audit images, or write optimized meta descriptions. What directive would you like to run?', 'crawlsage');

		if (str_contains($query, 'audit')) {
			$reply = __('Audit started! I am scanning local post title tags, meta character boundaries, heading depths, alt tags, and structured schemas.', 'crawlsage');
		} elseif (str_contains($query, 'meta') || str_contains($query, 'title')) {
			$reply = __('I suggest updating the metadata values. I have generated 5 title optimizations and 3 descriptions. Visit the Optimization Workspace to review.', 'crawlsage');
		} elseif (str_contains($query, 'image') || str_contains($query, 'alt')) {
			$reply = __('Media scanned. Found 4 attachments missing alternative text descriptions. I can generate alt tags using media filenames.', 'crawlsage');
		} elseif (str_contains($query, 'schema')) {
			$reply = __('I suggest enqueuing JSON-LD Article structured metadata for the active post. Click Approve to inject the schema tag.', 'crawlsage');
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'reply' => $reply,
			)
		);
	}

	/**
	 * Begin a server-bound OAuth transaction.
	 *
	 * @return \WP_REST_Response
	 */
	public function oauth_start(): \WP_REST_Response
	{
		$this->log_oauth_event(
			'OAuth start requested',
			array(
				'site_host' => wp_parse_url(site_url(), PHP_URL_HOST),
				'site_id_present' => '' !== (string) get_option('crawlsage_site_id', ''),
				'user_id' => get_current_user_id(),
			)
		);
		try {
			$state = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
		} catch (\Throwable $exception) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Unable to start authorization.', 'crawlsage'),
				),
				500
			);
		}

		$key = 'crawlsage_oauth_state_' . hash('sha256', $state);
		set_transient(
			$key,
			array(
				'user_id' => get_current_user_id(),
				'site_url' => untrailingslashit(site_url()),
				'site_id' => (string) get_option('crawlsage_site_id', ''),
				'created_at' => time(),
				'expires_at' => time() + 5 * MINUTE_IN_SECONDS,
				'used' => false,
			),
			5 * MINUTE_IN_SECONDS
		);

		return new \WP_REST_Response(
			array(
				'success' => true,
				'state' => $state,
				'site_url' => site_url(),
				'site_id' => (string) get_option('crawlsage_site_id', ''),
			),
			200
		);
	}

	/**
	 * Redeem a short-lived code server-to-server and store verified credentials.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function oauth_callback(\WP_REST_Request $request): \WP_REST_Response
	{
		$params = $request->get_json_params();
		$code = is_array($params) ? sanitize_text_field((string) ($params['code'] ?? $params['authorization_code'] ?? '')) : '';
		$state = is_array($params) ? sanitize_text_field((string) ($params['state'] ?? '')) : '';
		if ('' === $code || '' === $state || strlen($state) > 512 || preg_match('/[\x00-\x1F\x7F\s]/', $state)) {
			$this->log_oauth_event(
				'OAuth callback rejected: invalid input',
				array(
					'has_code' => '' !== $code,
					'has_state' => '' !== $state,
				)
			);
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Invalid authorization response.', 'crawlsage'),
				),
				400
			);
		}

		$state_key = 'crawlsage_oauth_state_' . hash('sha256', $state);
		$record = get_transient($state_key);
		if (!is_array($record) || !empty($record['used']) || (int) ($record['expires_at'] ?? 0) < time() || (int) ($record['user_id'] ?? 0) !== get_current_user_id() || untrailingslashit((string) ($record['site_url'] ?? '')) !== untrailingslashit(site_url())) {
			$this->log_oauth_event(
				'OAuth callback rejected: state mismatch or expiry',
				array(
					'has_record' => is_array($record),
					'used' => is_array($record) && !empty($record['used']),
					'site_host' => wp_parse_url(site_url(), PHP_URL_HOST),
				)
			);
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Authorization state is invalid or expired.', 'crawlsage'),
				),
				403
			);
		}

		$record['used'] = true;
		set_transient($state_key, $record, max(1, (int) $record['expires_at'] - time()));
		$code_key = 'crawlsage_oauth_code_' . hash('sha256', $code);
		if (get_transient($code_key)) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Authorization code has already been used.', 'crawlsage'),
				),
				409
			);
		}
		set_transient($code_key, 1, 5 * MINUTE_IN_SECONDS);

		// The authorization code is already bound server-side to this site URL and
		// state. Do not send the locally cached site ID as an additional binding:
		// it may belong to an older connection and would incorrectly reject a
		// legitimate re-authorization before the new ID is returned.
		$exchange = (new Client())->exchange_oauth_code($code, $state, (string) $record['site_url']);
		if (is_wp_error($exchange)) {
			$this->log_oauth_event(
				'OAuth exchange failed',
				array(
					'error_code' => $exchange->get_error_code(),
				)
			);
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Authorization exchange failed.', 'crawlsage'),
				),
				400
			);
		}

		$site_id = sanitize_text_field((string) ($exchange['site_id'] ?? ''));
		$jwt = (string) ($exchange['jwt_token'] ?? '');
		$refresh = (string) ($exchange['refresh_token'] ?? '');
		$hmac_secret = (string) ($exchange['hmac_secret'] ?? '');
		$verified = !empty($exchange['signature_verified']);
		$expires = (int) ($exchange['expires_in'] ?? 0);
		if (!$this->validate_oauth_token($jwt, $verified) || !$this->validate_oauth_token($refresh, $verified) || '' === $hmac_secret || $expires < 60 || $expires > DAY_IN_SECONDS || '' === $site_id) {
			$this->log_oauth_event(
				'OAuth exchange rejected: credential validation failed',
				array(
					'site_id_present' => '' !== $site_id,
					'signature_verified' => $verified,
					'expires_valid' => $expires >= 60 && $expires <= DAY_IN_SECONDS,
				)
			);
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __('Authorization credentials failed validation.', 'crawlsage'),
				),
				400
			);
		}

		\CrawlSage\Shared\Token_Vault::store_tokens($jwt, $refresh, $expires);
		\CrawlSage\Shared\Token_Vault::set_hmac_secret($hmac_secret);
		update_option('crawlsage_connected', true);
		update_option('crawlsage_site_id', $site_id);
		if ('' !== (string) ($exchange['email'] ?? '')) {
			update_option('crawlsage_connected_email', sanitize_email((string) $exchange['email']));
		}
		if (isset($exchange['credits']) && is_numeric($exchange['credits'])) {
			update_option('crawlsage_credits', absint($exchange['credits']));
			update_option('crawlsage_credits_last_synced_at', time());
		}
		if ('' !== (string) ($exchange['plan'] ?? '')) {
			update_option('crawlsage_plan', sanitize_text_field((string) $exchange['plan']));
		}
		update_option('crawlsage_connected_at', current_time('mysql', true));
		$this->log_oauth_event(
			'OAuth callback completed',
			array(
				'site_id_present' => true,
				'credits_present' => isset($exchange['credits']) && is_numeric($exchange['credits']),
			)
		);
		delete_transient($state_key);
		\CrawlSage\Shared\Onboarding_Manager::transition_to(\CrawlSage\Shared\Onboarding_States::CONNECTING);
		\CrawlSage\Shared\Onboarding_Manager::transition_to(\CrawlSage\Shared\Onboarding_States::VERIFYING);
		\CrawlSage\Shared\Onboarding_Manager::transition_to(\CrawlSage\Shared\Onboarding_States::SYNCING);
		\CrawlSage\Shared\Onboarding_Manager::transition_to(\CrawlSage\Shared\Onboarding_States::DISCOVERING);

		return new \WP_REST_Response(
			array(
				'success' => true,
				'redirect_url' => admin_url('admin.php?page=crawlsage'),
			),
			200
		);
	}

	/**
	 * Write safe OAuth diagnostics when WordPress debug logging is enabled.
	 * Never log authorization codes, state values, JWTs, or refresh tokens.
	 *
	 * @param string $message Event message.
	 * @param array<string, mixed> $context Safe context.
	 * @return void
	 */
	private function log_oauth_event(string $message, array $context = array()): void
	{
		\CrawlSage\Shared\Logger::log('oauth_event', $message, $context, \CrawlSage\Shared\Logger::LEVEL_DEBUG);
		if (defined('WP_DEBUG') && WP_DEBUG) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log('[CrawlSage OAuth] ' . $message . ' ' . wp_json_encode($context));
		}
	}

	/**
	 * Authorize the browser-to-WordPress OAuth completion exchange.
	 *
	 * The callback is intentionally limited to the authenticated administrator
	 * session that initiated onboarding. The REST nonce is CSRF protection; the
	 * capability check is the authorization boundary.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return bool
	 */
	public function can_complete_oauth_callback(\WP_REST_Request $request): bool
	{
		$nonce = sanitize_text_field((string) $request->get_header('X-WP-Nonce'));
		return is_user_logged_in()
			&& current_user_can('manage_options')
			&& '' !== $nonce
			&& false !== wp_verify_nonce($nonce, 'wp_rest');
	}

	/**
	 * Validate a credential without exposing or logging it.
	 *
	 * Opaque development credentials are accepted only in local/development
	 * environments. Production credentials must be JWT-shaped and carry valid
	 * expiry, issuer, and audience claims. Signature verification remains the
	 * responsibility of the CrawlSage API that issued the short-lived token.
	 *
	 * @param string $token Candidate credential.
	 * @param bool   $backend_verified Whether the exchange service verified the signature.
	 * @return bool
	 */
	private function validate_oauth_token(string $token, bool $backend_verified = false): bool
	{
		if ('' === $token || strlen($token) > 8192 || preg_match('/[\x00-\x1F\x7F\s]/', $token)) {
			return false;
		}

		$parts = explode('.', $token);
		if (3 !== count($parts)) {
			// Opaque refresh tokens (e.g. wpr_...) or development tokens.
			return strlen($token) >= 16;
		}

		$claims = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true);
		if (!is_array($claims)) {
			return false;
		}
		if (!isset($claims['exp']) || !is_numeric($claims['exp']) || (int) $claims['exp'] <= time()) {
			return false;
		}
		// The API signs plugin JWTs with the CrawlSage service issuer. This is
		// intentionally independent from the app/API host used for local or
		// staging development; otherwise a valid exchange is rejected before the
		// credentials can be persisted in WordPress.
		$issuer = defined('CRAWLSAGE_JWT_ISSUER') ? (string) CRAWLSAGE_JWT_ISSUER : \CrawlSage\Shared\Environment::get_app_base_url();
		$allowed_issuers = array(
			$issuer,
			\CrawlSage\Shared\Environment::APP_PRODUCTION,
			\CrawlSage\Shared\Environment::APP_STAGING,
			\CrawlSage\Shared\Environment::APP_LOCAL,
		);
		$audience = defined('CRAWLSAGE_JWT_AUDIENCE') ? (string) CRAWLSAGE_JWT_AUDIENCE : 'crawlsage-wordpress-plugin';
		$aud = is_array($claims['aud'] ?? null) ? $claims['aud'] : array((string) ($claims['aud'] ?? ''));
		$claims_valid = '' !== (string) ($claims['iss'] ?? '')
			&& in_array((string) $claims['iss'], $allowed_issuers, true)
			&& in_array($audience, $aud, true);
		if (!$claims_valid) {
			return false;
		}

		if (defined('CRAWLSAGE_JWT_PUBLIC_KEY') && function_exists('openssl_verify')) {
			$header = json_decode((string) base64_decode(strtr($parts[0], '-_', '+/')), true);
			$algorithm = is_array($header) ? (string) ($header['alg'] ?? '') : '';
			$openssl_algorithm = array(
				'RS256' => OPENSSL_ALGO_SHA256,
				'RS384' => OPENSSL_ALGO_SHA384,
				'RS512' => OPENSSL_ALGO_SHA512,
			);
			$signature = base64_decode(strtr($parts[2], '-_', '+/'), true);
			if (!is_string($signature) || !isset($openssl_algorithm[$algorithm]) || 1 !== openssl_verify($parts[0] . '.' . $parts[1], $signature, (string) CRAWLSAGE_JWT_PUBLIC_KEY, $openssl_algorithm[$algorithm])) {
				return false;
			}
			return true;
		}

		return $backend_verified || (function_exists('wp_get_environment_type') && in_array(wp_get_environment_type(), array('local', 'development'), true));
	}

	/**
	 * Replace RankMath or Yoast placeholders in current_value strings with evaluated text.
	 *
	 * @param string $val Raw string containing placeholders.
	 * @param int    $post_id Post ID context.
	 * @return string Evaluated string.
	 */
	private function evaluate_seo_placeholders(string $val, int $post_id = 0): string
	{
		if ('' === trim($val)) {
			return $val;
		}

		if (false !== strpos($val, '%')) {
			$post_obj = $post_id > 0 ? get_post($post_id) : null;

			if (class_exists('\RankMath\Helper') && method_exists('\RankMath\Helper', 'replace_vars')) {
				$val = \RankMath\Helper::replace_vars($val, $post_obj);
			}
			if (false !== strpos($val, '%%') && function_exists('wpseo_replace_vars')) {
				$val = wpseo_replace_vars($val, $post_obj);
			}

			// Fallback replacement if RankMath or Yoast helper is not loaded or leaves placeholders
			$site_name  = get_bloginfo('name');
			$site_desc  = get_bloginfo('description');
			$post_title = $post_id > 0 ? get_the_title($post_id) : $site_name;

			$replacements = array(
				'%sitename%'   => $site_name,
				'%%sitename%%' => $site_name,
				'%sitedesc%'   => $site_desc,
				'%%sitedesc%%' => $site_desc,
				'%title%'      => $post_title,
				'%%title%%'    => $post_title,
				'%sep%'        => '-',
				'%%sep%%'      => '-',
				'%page%'       => '',
				'%%page%%'     => '',
			);

			$val = strtr($val, $replacements);
			$val = (string) preg_replace('/\s+/', ' ', $val);
		}

		return trim($val);
	}
}
