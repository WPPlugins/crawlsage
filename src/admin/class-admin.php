<?php
/**
 * Admin area controller.
 */

namespace CrawlSage\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.SchemaChange

class Admin {


	/**
	 * Register admin menu.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'CrawlSage', 'crawlsage' ),
			__( 'CrawlSage', 'crawlsage' ),
			'manage_options',
			'crawlsage',
			array( $this, 'render_dashboard_page' ),
			plugins_url( 'assets/images/crawlsage-favicon.svg', CRAWLSAGE_FILE ),
			58
		);

		add_submenu_page(
			'crawlsage',
			__( 'Dashboard', 'crawlsage' ),
			__( 'Dashboard', 'crawlsage' ),
			'manage_options',
			'crawlsage',
			array( $this, 'render_dashboard_page' )
		);

		add_submenu_page(
			'crawlsage',
			__( 'Audit Center', 'crawlsage' ),
			__( 'Audit Center', 'crawlsage' ),
			'manage_options',
			'crawlsage-audit',
			array( $this, 'render_audit_center_page' )
		);

		add_submenu_page(
			'crawlsage',
			__( 'Report', 'crawlsage' ),
			__( 'Report', 'crawlsage' ),
			'manage_options',
			'crawlsage-report',
			array( $this, 'render_report_page' )
		);

		add_submenu_page(
			'crawlsage',
			__( 'History', 'crawlsage' ),
			__( 'History', 'crawlsage' ),
			'manage_options',
			'crawlsage-history',
			array( $this, 'render_fix_logs_page' )
		);

		add_submenu_page(
			'crawlsage',
			__( 'Settings', 'crawlsage' ),
			__( 'Settings', 'crawlsage' ),
			'manage_options',
			'crawlsage-settings',
			array( $this, 'render_settings_page' )
		);

		// Hidden Submenu Pages (Registered for WP capability & route authorization — no sidebar entry)
		add_submenu_page(
			null,
			__( 'AI SEO Workspace', 'crawlsage' ),
			__( 'AI SEO Workspace', 'crawlsage' ),
			'manage_options',
			'crawlsage-workspace',
			array( $this, 'render_workspace_page' )
		);

		add_submenu_page(
			null,
			__( 'URL Inventory', 'crawlsage' ),
			__( 'URL Inventory', 'crawlsage' ),
			'manage_options',
			'crawlsage-url-inventory',
			array( $this, 'render_url_inventory_page' )
		);

		add_submenu_page(
			null,
			__( 'System Logs', 'crawlsage' ),
			__( 'System Logs', 'crawlsage' ),
			'manage_options',
			'crawlsage-system-logs',
			array( $this, 'render_system_logs_page' )
		);

		add_submenu_page(
			null,
			__( 'Activity Timeline', 'crawlsage' ),
			__( 'Activity Timeline', 'crawlsage' ),
			'manage_options',
			'crawlsage-activity',
			array( $this, 'render_activity_page' )
		);

		add_submenu_page(
			null,
			__( 'Health & Diagnostics', 'crawlsage' ),
			__( 'Health & Diagnostics', 'crawlsage' ),
			'manage_options',
			'crawlsage-health',
			array( $this, 'render_health_page' )
		);
	}

	/**
	 * Handle disconnect POST request during admin_init.
	 *
	 * @return void
	 */
	public function handle_disconnect(): void {
		if ( isset( $_POST['crawlsage_disconnect'] ) ) {
			if ( check_admin_referer( 'crawlsage_disconnect_action', 'crawlsage_disconnect_nonce' ) ) {
				if ( ! current_user_can( 'manage_options' ) ) {
					wp_die(
						esc_html__( 'You do not have permission to disconnect this site.', 'crawlsage' ),
						esc_html__( 'Permission denied', 'crawlsage' ),
						array( 'response' => 403 )
					);
				}

				\CrawlSage\Shared\Connection_State::reset_connection();
				wp_safe_redirect( admin_url( 'admin.php?page=crawlsage-settings&tab=connection' ) );
				exit;
			}
		}
	}

	/**
	 * Output CrawlSage SVG favicon on CrawlSage admin screens.
	 *
	 * @return void
	 */
	public function render_favicon(): void {
		// Favicon styling is enqueued through admin_enqueue_scripts.
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'crawlsage_settings_group',
			'crawlsage_api_base_url',
			array(
				'type'              => 'string',
				'default'           => \CrawlSage\API\Client::get_api_base_url(),
				'sanitize_callback' => array( $this, 'sanitize_api_base_url' ),
			)
		);

		register_setting(
			'crawlsage_settings_group',
			'crawlsage_delete_data_on_uninstall',
			array(
				'type'              => 'boolean',
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);

		register_setting(
			'crawlsage_settings_group',
			'crawlsage_developer_mode',
			array(
				'type'              => 'boolean',
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
	}

	/**
	 * Sanitize API base URL setting.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public function sanitize_api_base_url( $value ): string {
		$raw_url = \CrawlSage\API\Client::normalize_api_base_url_value( (string) $value );
		$url     = '' !== $raw_url ? $raw_url : \CrawlSage\API\Client::get_api_base_url();
		$client  = new \CrawlSage\API\Client();

		if ( ! $client->is_valid_api_base_url( $url ) ) {
			add_settings_error(
				'crawlsage_api_base_url',
				'crawlsage_invalid_api_base_url',
				__( 'Invalid CrawlSage API Base URL.', 'crawlsage' ),
				'error'
			);
			$existing = get_option( 'crawlsage_api_base_url', \CrawlSage\API\Client::DEFAULT_API_BASE_URL );
			return \CrawlSage\API\Client::normalize_api_base_url_value( (string) $existing );
		}

		return $url;
	}

	/**
	 * Enqueue admin assets on plugin pages.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		wp_enqueue_style( 'crawlsage-admin-favicon', CRAWLSAGE_URL . 'assets/css/admin-favicon.css', array(), CRAWLSAGE_VERSION );
		wp_enqueue_style( 'crawlsage-floating-assistant', CRAWLSAGE_URL . 'assets/css/floating-assistant.css', array(), CRAWLSAGE_VERSION );

		if ( false === strpos( $hook_suffix, 'crawlsage' ) ) {
			return;
		}

		wp_enqueue_style( 'crawlsage-tokens', CRAWLSAGE_URL . 'assets/css/tokens.css', array(), CRAWLSAGE_VERSION );
		wp_enqueue_style( 'crawlsage-layout', CRAWLSAGE_URL . 'assets/css/layout.css', array( 'crawlsage-tokens' ), CRAWLSAGE_VERSION );
		wp_enqueue_style( 'crawlsage-components', CRAWLSAGE_URL . 'assets/css/components.css', array( 'crawlsage-tokens', 'crawlsage-layout' ), CRAWLSAGE_VERSION );
		wp_enqueue_style( 'crawlsage-admin', CRAWLSAGE_URL . 'assets/css/admin.css', array( 'crawlsage-tokens', 'crawlsage-layout', 'crawlsage-components' ), CRAWLSAGE_VERSION );

		if ( 'toplevel_page_crawlsage' === $hook_suffix ) {
			wp_enqueue_style( 'crawlsage-dashboard-responsive', CRAWLSAGE_URL . 'assets/css/dashboard-responsive.css', array( 'crawlsage-admin' ), CRAWLSAGE_VERSION );
		}
		if ( false !== strpos( $hook_suffix, 'crawlsage-audit' ) || false !== strpos( $hook_suffix, 'crawlsage-workspace' ) ) {
			wp_enqueue_style( 'crawlsage-workspace', CRAWLSAGE_URL . 'assets/css/workspace.css', array( 'crawlsage-admin' ), CRAWLSAGE_VERSION );
		}

		wp_enqueue_script(
			'crawlsage-admin',
			CRAWLSAGE_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			CRAWLSAGE_VERSION,
			true
		);
		wp_enqueue_script(
			'crawlsage-floating-assistant',
			CRAWLSAGE_URL . 'assets/js/floating-assistant.js',
			array( 'jquery' ),
			CRAWLSAGE_VERSION,
			true
		);

		if ( 'toplevel_page_crawlsage' === $hook_suffix && ! \CrawlSage\Shared\Onboarding_Manager::is_ready() ) {
			wp_enqueue_script(
				'crawlsage-onboarding',
				CRAWLSAGE_URL . 'assets/js/onboarding.js',
				array( 'jquery' ),
				CRAWLSAGE_VERSION,
				true
			);
			wp_localize_script(
				'crawlsage-onboarding',
				'crawlsageOnboarding',
				array(
					'appBaseUrl'    => untrailingslashit( \CrawlSage\API\Client::get_app_base_url() ),
					'restBaseUrl'   => untrailingslashit( get_rest_url() ),
					'restUrl'       => get_rest_url(),
					'restNonce'     => wp_create_nonce( 'wp_rest' ),
					'wpVersion'     => get_bloginfo( 'version' ),
					'phpVersion'    => PHP_VERSION,
					'pluginVersion' => CRAWLSAGE_VERSION,
					'timezone'      => wp_timezone_string(),
				)
			);
		}

		if ( in_array( $hook_suffix, array( 'crawlsage_page_crawlsage-settings', 'crawlsage_page_crawlsage-system-logs', 'crawlsage_page_crawlsage-health' ), true ) ) {
			wp_enqueue_script(
				'crawlsage-settings',
				CRAWLSAGE_URL . 'assets/js/settings.js',
				array( 'jquery', 'crawlsage-admin' ),
				CRAWLSAGE_VERSION,
				true
			);
			wp_localize_script(
				'crawlsage-settings',
				'crawlsageSettings',
				array(
					'appBaseUrl'    => untrailingslashit( \CrawlSage\API\Client::get_app_base_url() ),
					'restBaseUrl'   => untrailingslashit( get_rest_url() ),
					'restUrl'       => get_rest_url(),
					'restNonce'     => wp_create_nonce( 'wp_rest' ),
					'wpVersion'     => get_bloginfo( 'version' ),
					'phpVersion'    => PHP_VERSION,
					'pluginVersion' => CRAWLSAGE_VERSION,
					'timezone'      => wp_timezone_string(),
				)
			);
		}

		if ( 'crawlsage_page_crawlsage-report' === $hook_suffix ) {
			wp_enqueue_script(
				'crawlsage-report',
				CRAWLSAGE_URL . 'assets/js/report.js',
				array( 'jquery' ),
				CRAWLSAGE_VERSION,
				true
			);
			wp_localize_script(
				'crawlsage-report',
				'crawlsageReport',
				array(
					'deleteUrl' => rest_url( 'crawlsage/v1/audits/' ),
					'nonce'     => wp_create_nonce( 'wp_rest' ),
				)
			);
		}

		if ( 'crawlsage_page_crawlsage-history' === $hook_suffix ) {
			wp_enqueue_script(
				'crawlsage-fix-logs',
				CRAWLSAGE_URL . 'assets/js/fix-logs.js',
				array( 'jquery' ),
				CRAWLSAGE_VERSION,
				true
			);
			wp_localize_script(
				'crawlsage-fix-logs',
				'crawlsageFixLogs',
				array(
					'rollbackUrl' => rest_url( 'crawlsage/v1/recommendations/rollback' ),
					'nonce'       => wp_create_nonce( 'wp_rest' ),
				)
			);
		}

		if ( 'crawlsage_page_crawlsage-audit' === $hook_suffix ) {
			wp_enqueue_script(
				'crawlsage-audit-center',
				CRAWLSAGE_URL . 'assets/js/audit-center.js',
				array( 'jquery' ),
				CRAWLSAGE_VERSION,
				true
			);
			wp_localize_script(
				'crawlsage-audit-center',
				'crawlsageAuditCenter',
				array(
					'discoveryUrl' => rest_url( 'crawlsage/v1/discovery/refresh' ),
					'startUrl'     => rest_url( 'crawlsage/v1/audit/start' ),
					'progressUrl'  => admin_url( 'admin.php?page=crawlsage-audit&audit_id=' ),
					'nonce'        => wp_create_nonce( 'wp_rest' ),
					'messages'     => array(
						'launchFailed' => __( 'Failed to launch audit.', 'crawlsage' ),
						'launchError'  => __( 'Error launching audit.', 'crawlsage' ),
					),
				)
			);

			$audit_id = isset( $_GET['audit_id'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['audit_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( '' === $audit_id ) {
				$active_job = ( new \CrawlSage\Audit\Audit_Repository() )->get_active_job();
				if ( is_array( $active_job ) ) {
					$active_job_status = strtolower( (string) ( $active_job['status'] ?? '' ) );
					$active_job_audit_id = (string) ( $active_job['audit_id'] ?? $active_job['job_id'] ?? '' );
					if ( in_array( $active_job_status, array( 'queued', 'running' ), true ) ) {
						$audit_id = sanitize_text_field( $active_job_audit_id );
					}
				}
			}
			if ( '' !== $audit_id ) {
				wp_enqueue_script(
					'crawlsage-audit-progress',
					CRAWLSAGE_URL . 'assets/js/audit-progress.js',
					array( 'jquery' ),
					CRAWLSAGE_VERSION,
					true
				);
				wp_localize_script(
					'crawlsage-audit-progress',
					'crawlsageAuditProgress',
					array(
						'auditId'    => $audit_id,
					'statusUrl' => rest_url( 'crawlsage/v1/audit/status?audit_id=' ),
						'progressUrl' => rest_url( 'crawlsage/v1/audit/progress?audit_id=' ),
						'cancelUrl'  => rest_url( 'crawlsage/v1/audit/cancel' ),
						'nonce'      => wp_create_nonce( 'wp_rest' ),
						'messages'   => array(
							'statusFailed' => __( 'Failed to fetch audit status.', 'crawlsage' ),
							'processing'   => __( 'Processing audit...', 'crawlsage' ),
						),
					)
				);
			}

			$selection_step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( (string) $_GET['step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$selection_type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( (string) $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( '' !== $selection_type && '3' !== $selection_step && '4' !== $selection_step && '' === $audit_id ) {
				wp_enqueue_script(
					'crawlsage-audit-url-selection',
					CRAWLSAGE_URL . 'assets/js/audit-url-selection.js',
					array( 'jquery' ),
					CRAWLSAGE_VERSION,
					true
				);
			}
		}

		$workspace_step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( (string) $_GET['step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'crawlsage_page_crawlsage-workspace' === $hook_suffix || ( 'crawlsage_page_crawlsage-audit' === $hook_suffix && in_array( $workspace_step, array( '3', '4' ), true ) ) ) {
			wp_enqueue_script(
				'crawlsage-audit-workspace',
				CRAWLSAGE_URL . 'assets/js/audit-workspace.js',
				array( 'jquery' ),
				CRAWLSAGE_VERSION,
				true
			);
		}

		if ( 'toplevel_page_crawlsage' === $hook_suffix ) {
			wp_enqueue_script(
				'crawlsage-dashboard',
				CRAWLSAGE_URL . 'assets/js/dashboard.js',
				array( 'jquery' ),
				CRAWLSAGE_VERSION,
				true
			);
			wp_localize_script(
				'crawlsage-dashboard',
				'crawlsageDashboard',
				array(
					'ajax_url' => rest_url( 'crawlsage/v1/discovery/refresh' ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
				)
			);
		}

		wp_localize_script(
			'crawlsage-admin',
			'crawlsageConnector',
			array(
				'ajax_url'         => admin_url( 'admin-ajax.php' ),
				'disconnect_nonce' => wp_create_nonce( 'crawlsage_disconnect_action' ),
				'discover_nonce'   => wp_create_nonce( 'crawlsage_discover_urls_nonce' ),
				'rollback_nonce'   => wp_create_nonce( 'crawlsage_rollback_fix_nonce' ),
				'connection_state' => \CrawlSage\Shared\Connection_State::get_state(),
				'strings'          => array(
					'connecting'         => __( 'Connecting...', 'crawlsage' ),
					'connect'            => __( 'Connect to CrawlSage', 'crawlsage' ),
					'discovering'        => __( 'Discovering...', 'crawlsage' ),
					'discover'           => __( 'Discover URLs Now', 'crawlsage' ),
					'verifying'          => __( 'Verifying...', 'crawlsage' ),
					'verify'             => __( 'Verify Connection', 'crawlsage' ),
					'verified'           => __( 'Connection verified successfully.', 'crawlsage' ),
					'verify_fail'        => __( 'Connection verification failed.', 'crawlsage' ),
					'copied'             => __( 'Copied', 'crawlsage' ),
					'rollback_confirm'   => __( 'Are you sure you want to rollback this change? This will restore the previous value.', 'crawlsage' ),
					'rollbacking'        => __( 'Rolling back...', 'crawlsage' ),
					'disconnecting'      => __( 'Disconnecting...', 'crawlsage' ),
					'disconnected'       => __( 'Website disconnected successfully.', 'crawlsage' ),
					'disconnect_confirm' => __( 'Are you sure you want to disconnect this site? This will clear all connection settings.', 'crawlsage' ),
				),
			)
		);
	}

	/**
	 * Enqueue Gutenberg editor sidebar assets (Reserved for future release).
	 *
	 * @return void
	 */
	public function enqueue_block_editor_assets(): void {
		// Reserved for future release
	}

	/**
	 * Load TinyMCE external script (Reserved for future release).
	 *
	 * @param array $plugins Active plugins.
	 * @return array
	 */
	public function mce_external_plugins( array $plugins ): array {
		return $plugins;
	}

	/**
	 * Register TinyMCE editor button (Reserved for future release).
	 *
	 * @param array $buttons Editor buttons.
	 * @return array
	 */
	public function mce_buttons( array $buttons ): array {
		// $buttons[] = 'crawlsage_ai';
		return $buttons;
	}

	/**
	 * Render global admin notices for onboarding safety.
	 *
	 * @return void
	 */
	public function render_admin_notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$connected = (bool) get_option( 'crawlsage_connected', false );
		if ( ! $connected && isset( $_GET['page'] ) && 'crawlsage-dashboard' === sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<div class="notice notice-warning">
				<p>
					<?php echo esc_html__( 'CrawlSage is not connected yet. Complete onboarding in Connection to enable authenticated cloud features and SEO apply operations.', 'crawlsage' ); ?>
					<a
						href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-settings' ) ); ?>"><?php echo esc_html__( 'Open Connection Settings', 'crawlsage' ); ?></a>
				</p>
			</div>
			<?php
		}
	}

	/**
	 * Locate view template path dynamically.
	 *
	 * @param string $relative_path Relative path to view file.
	 * @return string
	 */
	public static function get_view_path( string $relative_path ): string {
		$clean_path = ltrim( $relative_path, '/' );
		$lowercase_path = CRAWLSAGE_PATH . 'src/views/' . $clean_path;
		if ( file_exists( $lowercase_path ) ) {
			return $lowercase_path;
		}
		return CRAWLSAGE_PATH . 'src/views/' . $clean_path;
	}

	/**
	 * Render dashboard page.
	 *
	 * @return void
	 */
	public function render_dashboard_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		if ( ! \CrawlSage\Shared\Onboarding_Manager::is_ready() ) {
			require self::get_view_path( 'admin/onboarding.php' );
			return;
		}

		require self::get_view_path( 'dashboard/dashboard.php' );
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		require self::get_view_path( 'settings/settings.php' );
	}

	/**
	 * Render fix logs page.
	 *
	 * @return void
	 */
	public function render_fix_logs_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		if ( ! \CrawlSage\Shared\Onboarding_Manager::is_ready() ) {
			require self::get_view_path( 'admin/onboarding.php' );
			return;
		}

		require self::get_view_path( 'history/fix-logs.php' );
	}

	/**
	 * Render report page.
	 *
	 * @return void
	 */
	public function render_report_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		if ( ! \CrawlSage\Shared\Onboarding_Manager::is_ready() ) {
			require self::get_view_path( 'admin/onboarding.php' );
			return;
		}

		require self::get_view_path( 'report/report.php' );
	}

	/**
	 * Render URL inventory page.
	 *
	 * @return void
	 */
	public function render_url_inventory_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		require self::get_view_path( 'audit/url-inventory.php' );
	}

	/**
	 * Render audit center page wrapper.
	 *
	 * @return void
	 */
	public function render_audit_center_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		if ( ! \CrawlSage\Shared\Onboarding_Manager::is_ready() ) {
			require self::get_view_path( 'admin/onboarding.php' );
			return;
		}

		// Route reset action to clear all local audit test data & jobs
		$req_action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		if ( ( isset( $_REQUEST['reset'] ) || 'reset' === $req_action ) && isset( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'crawlsage_reset_audit_data' ) ) {
			global $wpdb;
			$jobs_table    = \CrawlSage\Audit\Audit_Repository::jobs_table();
			$results_table = \CrawlSage\Audit\Audit_Repository::results_table();
			$recs_table    = \CrawlSage\Audit\Audit_Repository::recommendations_table();

			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $jobs_table ) ) === $jobs_table ) {
				$wpdb->query( "TRUNCATE TABLE {$jobs_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $results_table ) ) === $results_table ) {
				$wpdb->query( "TRUNCATE TABLE {$results_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $recs_table ) ) === $recs_table ) {
				$wpdb->query( "TRUNCATE TABLE {$recs_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			wp_safe_redirect( admin_url( 'admin.php?page=crawlsage-audit' ) );
			exit;
		}

		// Route Step 3 & 4: Results Review & Deployment Workspace
		$step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '';
		if ( '3' === $step || '4' === $step ) {
			require self::get_view_path( 'audit/workspace.php' );
			return;
		}

		// Route Step 2: Live Crawl Progress (inner Audit Center page)
		$audit_id = isset( $_GET['audit_id'] ) ? sanitize_text_field( wp_unslash( $_GET['audit_id'] ) ) : '';
		if ( '' !== $audit_id ) {
			require self::get_view_path( 'audit/progress.php' );
			return;
		}

		// Route Step 1b: Target Item Selection (inner Audit Center page)
		$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		if ( '' !== $type ) {
			require self::get_view_path( 'audit/url-selection.php' );
			return;
		}

		// Default: Audit Center Overview / Step 1 Category Selection
		require self::get_view_path( 'audit/audit-center.php' );
	}

	/**
	 * Render AI SEO Workspace page.
	 *
	 * @return void
	 */
	public function render_workspace_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		if ( ! \CrawlSage\Shared\Onboarding_Manager::is_ready() ) {
			require self::get_view_path( 'admin/onboarding.php' );
			return;
		}

		require self::get_view_path( 'audit/workspace.php' );
	}

	/**
	 * AJAX image ALT text generator callback.
	 *
	 * @return void
	 */
	public function ajax_media_alt_gen(): void {
		$media_id = isset( $_GET['media_id'] ) ? absint( wp_unslash( $_GET['media_id'] ) ) : 0;
		$nonce    = isset( $_GET['nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'media_alt_' . $media_id ) || ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'crawlsage' ) ), 403 );
		}

		$title   = get_the_title( $media_id );
		$sug_alt = trim( preg_replace( '/[_-]/', ' ', $title ) );
		$sug_alt = ucwords( $sug_alt ) . ' ' . __( 'Media ALT', 'crawlsage' );

		update_post_meta( $media_id, '_wp_attachment_image_alt', $sug_alt );
		wp_send_json_success( array( 'alt' => $sug_alt ) );
	}

	/**
	 * Render system logs page.
	 *
	 * @return void
	 */
	public function render_system_logs_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		require self::get_view_path( 'settings/system-logs.php' );
	}

	/**
	 * Render activity page.
	 *
	 * @return void
	 */
	public function render_activity_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		require self::get_view_path( 'shared/activity.php' );
	}

	/**
	 * Render health page.
	 *
	 * @return void
	 */
	public function render_health_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'crawlsage' ) );
		}

		require self::get_view_path( 'settings/health.php' );
	}

	/**
	 * Handle legacy query redirects to prevent broken pages from bookmarking.
	 *
	 * @return void
	 */
	public function handle_legacy_redirects(): void {
		if ( ! is_admin() || ! isset( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$page = sanitize_text_field( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$redirect_map = array(
			'crawlsage-connector'   => admin_url( 'admin.php?page=crawlsage' ),
			'crawlsage-dashboard'   => admin_url( 'admin.php?page=crawlsage' ),
			'crawlsage-fix-logs'    => admin_url( 'admin.php?page=crawlsage-history' ),
			'crawlsage-system-logs' => admin_url( 'admin.php?page=crawlsage-settings&tab=logs' ),
			'crawlsage-health'      => admin_url( 'admin.php?page=crawlsage-settings&tab=diagnostics' ),
		);

		if ( array_key_exists( $page, $redirect_map ) ) {
			wp_safe_redirect( $redirect_map[ $page ] );
			exit;
		}
	}

	/**
	 * Get health diagnostics.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_health_diagnostics(): array {
		global $wpdb;

		$api_client        = new \CrawlSage\API\Client();
		$wp_version        = get_bloginfo( 'version' );
		$php_version       = PHP_VERSION;
		$rest_url          = rest_url( 'crawlsage/v1/health' );
		$cron_enabled      = ! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON;
		$next_cleanup      = wp_next_scheduled( 'crawlsage_cleanup_logs' );
		$api_base_url      = \CrawlSage\API\Client::get_api_base_url();
		$environment_label = \CrawlSage\Shared\Environment::get_environment_label();
		$api_valid         = $api_client->is_valid_api_base_url( $api_base_url );
		$connected         = (bool) get_option( 'crawlsage_connected', false );
		$last_sync_at      = sanitize_text_field( (string) get_option( 'crawlsage_last_sync_at', '' ) );
		$wp_min_ok         = version_compare( $wp_version, '6.0', '>=' );
		$php_min_ok        = version_compare( $php_version, '8.1', '>=' );
		$rest_health_ok    = ! is_wp_error( wp_remote_get( $rest_url, array( 'timeout' => 10 ) ) );
		$uploads           = wp_upload_dir();
		$uploads_writable  = is_array( $uploads ) && isset( $uploads['basedir'] ) ? wp_is_writable( $uploads['basedir'] ) : false;
		$plugin_conflicts  = array();

		if ( defined( 'WPSEO_VERSION' ) && defined( 'RANK_MATH_VERSION' ) ) {
			$plugin_conflicts[] = __( 'Yoast and RankMath are both active. CrawlSage will use adapter priority rules.', 'crawlsage' );
		}

		$table_checks = array(
			'logs_table' => \CrawlSage\Shared\Logger::table_name(),
			'fix_table'  => \CrawlSage\Deployment\Fix_Repository::table_name(),
			'url_table'  => \CrawlSage\Discovery\URL_Repository::table_name(),
		);
		$tables_ok    = true;
		foreach ( $table_checks as $table_name ) {
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );
			if ( $exists !== $table_name ) {
				$tables_ok = false;
				break;
			}
		}

		return array(
			'connected'        => $connected,
			'signed_auth'      => '' !== \CrawlSage\Shared\Token_Vault::get_hmac_secret(),
			'last_sync_at'     => $last_sync_at,
			'plugin_version'   => CRAWLSAGE_VERSION,
			'wp_version'       => $wp_version,
			'wp_min_ok'        => $wp_min_ok,
			'php_version'      => $php_version,
			'php_min_ok'       => $php_min_ok,
			'rest_url'         => $rest_url,
			'rest_health_ok'   => $rest_health_ok,
			'cron_enabled'     => $cron_enabled,
			'next_cleanup'     => $next_cleanup ? gmdate( 'Y-m-d H:i:s', (int) $next_cleanup ) : '',
			'uploads_writable' => (bool) $uploads_writable,
			'api_base_url'     => $api_base_url,
			'api_base_valid'   => $api_valid,
			'environment'      => $environment_label,
			'tables_ok'        => $tables_ok,
			'plugin_conflicts' => $plugin_conflicts,
		);
	}

	/**
	 * Mask sensitive values before log display.
	 *
	 * @param mixed       $value Value to mask.
	 * @param string|null $key Context key.
	 * @return mixed
	 */
	public static function mask_log_value( $value, ?string $key = null ) {
		$sensitive_keys = array( 'access_token', 'connection_key', 'password', 'secret', 'token', 'signature' );
		$safe_keys      = array( 'access_token_present', 'access_token_length', 'received_signature_prefix', 'expected_signature_prefix' );
		$key_string     = null === $key ? '' : strtolower( $key );
		$is_sensitive   = false;

		if ( ! in_array( $key_string, $safe_keys, true ) ) {
			foreach ( $sensitive_keys as $sensitive_key ) {
				if ( false !== strpos( $key_string, $sensitive_key ) ) {
					$is_sensitive = true;
					break;
				}
			}
		}

		if ( $is_sensitive ) {
			return '[masked]';
		}

		if ( is_array( $value ) ) {
			$masked = array();
			foreach ( $value as $child_key => $child_value ) {
				$masked[ $child_key ] = self::mask_log_value( $child_value, (string) $child_key );
			}
			return $masked;
		}

		return $value;
	}

	/**
	 * Mask sensitive substrings in free-form log text.
	 *
	 * @param string $text Text to mask.
	 * @return string
	 */
	public static function mask_log_text( string $text ): string {
		$masked = preg_replace( '/\b(access_token|connection_key|password|secret|token|signature)\b\s*[:=]\s*[^,\s}\]]+/i', '$1=[masked]', $text );

		return is_string( $masked ) ? $masked : $text;
	}

	/**
	 * AJAX handler: disconnect site from CrawlSage.
	 *
	 * @return void
	 */
	public function ajax_disconnect_site(): void {
		if ( ! check_ajax_referer( 'crawlsage_disconnect_action', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'crawlsage' ) ), 403 );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to perform this action.', 'crawlsage' ) ), 403 );
		}
		\CrawlSage\Shared\Connection_State::reset_connection();
		wp_send_json_success(
			array(
				'message'          => __( 'Website disconnected successfully. All credentials cleared.', 'crawlsage' ),
				'connection_state' => \CrawlSage\Shared\Connection_State::NOT_CONNECTED,
				'redirect_url'     => admin_url( 'admin.php?page=crawlsage-settings&tab=connection' ),
			)
		);
	}

	/**
	 * AJAX handler: discover public URLs.
	 *
	 * @return void
	 */
	public function ajax_discover_urls(): void {
		if ( ! check_ajax_referer( 'crawlsage_discover_urls_nonce', 'nonce', false ) ) {
			\CrawlSage\Shared\Logger::log( 'url_discovery_failed', 'Invalid AJAX nonce for URL discovery.' );
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'crawlsage' ) ), 403 );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to perform this action.', 'crawlsage' ) ), 403 );
		}
		if ( ! \CrawlSage\Shared\Connection_State::is_connected() ) {
			wp_send_json_error( array( 'message' => __( 'Site is not connected to CrawlSage App. Please connect your website first.', 'crawlsage' ) ), 400 );
		}
		$discovery = new \CrawlSage\Discovery\URL_Discovery();
		$processed = $discovery->discover_all();
		$cache     = new \CrawlSage\Discovery\Discovery_Cache();
		$cache->invalidate();
		$service = new \CrawlSage\Discovery\Discovery_Service();
		$service->run_discovery();
		$repo             = new \CrawlSage\Discovery\URL_Repository();
		$stats_helper     = new \CrawlSage\Discovery\Discovery_Statistics();
		$categories_stats = $stats_helper->get_categories_stats();
		wp_send_json_success(
			array(
				/* translators: %d: number of URLs processed during discovery. */
				'message'                 => sprintf( __( 'Discovery completed. %d URLs processed.', 'crawlsage' ), (int) $processed ),
				'processed'               => (int) $processed,
				'total_urls_discovered'   => $repo->count_urls(),
				'last_url_discovery_time' => sanitize_text_field( (string) get_option( 'crawlsage_last_url_discovery_at', '' ) ),
				'categories_stats'         => $categories_stats,
			)
		);
	}

	/**
	 * AJAX handler: rollback fix.
	 *
	 * @return void
	 */
	public function ajax_rollback_fix(): void {
		if ( ! check_ajax_referer( 'crawlsage_rollback_fix_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'crawlsage' ) ), 403 );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to perform this action.', 'crawlsage' ) ), 403 );
		}
		$raw_fix_id = filter_input( INPUT_POST, 'fix_id', FILTER_UNSAFE_RAW );
		$fix_id     = is_string( $raw_fix_id ) ? sanitize_text_field( wp_unslash( $raw_fix_id ) ) : '';
		if ( '' === $fix_id ) {
			wp_send_json_error( array( 'message' => __( 'Fix ID is required for rollback.', 'crawlsage' ) ), 400 );
		}
		$result = ( new \CrawlSage\Deployment\Fix_Engine() )->rollback_fix( array( 'fix_id' => $fix_id ) );
		if ( ! empty( $result['success'] ) ) {
			wp_send_json_success( array( 'message' => __( 'Rollback completed successfully.', 'crawlsage' ) ) );
		}
		$message = isset( $result['message'] ) ? sanitize_text_field( (string) $result['message'] ) : __( 'Rollback failed.', 'crawlsage' );
		wp_send_json_error( array( 'message' => $message ), 400 );
	}

	/**
	 * Render the global admin footer widgets.
	 *
	 * @return void
	 */
	public function render_admin_footer_widgets(): void {
		require self::get_view_path( 'shared/floating-assistant.php' );
	}

	/**
	 * Refresh expired JWT access token from CrawlSage.
	 *
	 * @return void
	 */
	public function maybe_refresh_jwt(): void {
		if ( ! current_user_can( 'manage_options' ) || ! get_option( 'crawlsage_connected' ) ) {
			return;
		}

		if ( ! \CrawlSage\Shared\Token_Vault::is_expired() ) {
			return;
		}

		// admin_init fires on every admin page, admin-ajax call and heartbeat.
		// Allow one refresh at a time and at most one attempt per 5 minutes, so
		// concurrent requests can't race a rotating refresh token and a failing
		// endpoint doesn't add a blocking HTTP call to every admin request.
		$backoff_key = 'crawlsage_jwt_refresh_backoff';
		$lock_key    = 'crawlsage_jwt_refresh_lock';
		if ( get_transient( $backoff_key ) || get_transient( $lock_key ) ) {
			return;
		}
		set_transient( $lock_key, 1, MINUTE_IN_SECONDS );
		set_transient( $backoff_key, 1, 5 * MINUTE_IN_SECONDS );

		try {
			$this->refresh_jwt();
		} finally {
			delete_transient( $lock_key );
		}

		if ( ! \CrawlSage\Shared\Token_Vault::is_expired() ) {
			delete_transient( $backoff_key );
		}
	}

	/**
	 * Exchange the stored refresh token for a new access token.
	 *
	 * @return void
	 */
	private function refresh_jwt(): void {
		$refresh_token = \CrawlSage\Shared\Token_Vault::get_refresh_token();
			if ( empty( $refresh_token ) ) {
				\CrawlSage\Shared\Onboarding_Manager::transition_to( \CrawlSage\Shared\Onboarding_States::LOGIN_REQUIRED );
				return;
			}

			// Call backend platform token refresh service endpoint with hardened network controls
			$url = \CrawlSage\API\Client::build_endpoint( '/auth/refresh' );

			$response = wp_remote_post(
				$url,
				array(
					'timeout'             => 20,
					'redirection'         => 0,
					'limit_response_size' => 262144,
					'sslverify'           => true,
					'headers'             => array(
						'Content-Type' => 'application/json',
					),
					'body'                => wp_json_encode(
						array(
							'refresh_token' => $refresh_token,
						)
					),
				)
			);

			// Handle transport / WP_Error (timeout, DNS, SSL, network connection failure)
			if ( is_wp_error( $response ) ) {
				\CrawlSage\Shared\Logger::log( 'token_refresh', sprintf( 'Transient WP_Error: %s (code: %s). Credentials retained for retry.', $response->get_error_message(), $response->get_error_code() ), array(), \CrawlSage\Shared\Logger::LEVEL_ERROR );
				return;
			}

			$status_code = (int) wp_remote_retrieve_response_code( $response );
			$raw_body    = wp_remote_retrieve_body( $response );
			$body        = json_decode( $raw_body, true );

			// 1. Success (200 OK)
			if ( 200 === $status_code ) {
				if ( is_array( $body ) && isset( $body['data']['jwt_token'] ) && is_string( $body['data']['jwt_token'] ) && '' !== $body['data']['jwt_token'] ) {
					$new_jwt     = sanitize_text_field( $body['data']['jwt_token'] );
					$new_refresh = sanitize_text_field( (string) ( $body['data']['refresh_token'] ?? $refresh_token ) );
					$expires     = (int) ( $body['data']['expires_in'] ?? 3600 );
					$expires     = max( 60, min( 2592000, $expires ) );

					\CrawlSage\Shared\Token_Vault::store_tokens( $new_jwt, $new_refresh, $expires );
					return;
				}

				// Check if response explicitly indicates invalid/expired token
				$err_code = is_array( $body ) ? strtolower( (string) ( $body['error']['code'] ?? $body['code'] ?? '' ) ) : '';
				if ( in_array( $err_code, array( 'token_expired', 'token_invalid', 'unauthorized', 'invalid_token', 'refresh_token_revoked' ), true ) ) {
					\CrawlSage\Shared\Logger::log( 'token_refresh', 'Terminal 200 response with explicit revoked token payload. Clearing tokens.', array(), \CrawlSage\Shared\Logger::LEVEL_ERROR );
					\CrawlSage\Shared\Token_Vault::clear_tokens();
					\CrawlSage\Shared\Onboarding_Manager::transition_to( \CrawlSage\Shared\Onboarding_States::LOGIN_REQUIRED );
					return;
				}

				// Malformed JSON / missing jwt_token key without explicit auth-revoked code -> Transient
				\CrawlSage\Shared\Logger::log( 'token_refresh', 'Transient malformed response on 200. Credentials retained for retry.', array(), \CrawlSage\Shared\Logger::LEVEL_DEBUG );
				return;
			}

			// 2. Terminal Authentication Revocation (401 Unauthorized, 403 Forbidden)
			if ( 401 === $status_code || 403 === $status_code ) {
				\CrawlSage\Shared\Logger::log( 'token_refresh', sprintf( 'Terminal authentication response HTTP %d. Clearing tokens.', $status_code ), array(), \CrawlSage\Shared\Logger::LEVEL_ERROR );
				\CrawlSage\Shared\Token_Vault::clear_tokens();
				\CrawlSage\Shared\Onboarding_Manager::transition_to( \CrawlSage\Shared\Onboarding_States::LOGIN_REQUIRED );
				return;
			}

			// 3. Transient / Recoverable HTTP Statuses (429 Rate Limit, 409 Conflict, 500/502/503/504 Server Errors, etc.)
			\CrawlSage\Shared\Logger::log( 'token_refresh', sprintf( 'Transient HTTP %d response. Credentials retained for retry.', $status_code ), array(), \CrawlSage\Shared\Logger::LEVEL_DEBUG );
			return;
		}

	/**
	 * Redirect any subpage attempts to main onboarding page if not authenticated.
	 *
	 * @return void
	 */
	public function maybe_redirect_onboarding(): void {
		if ( ! is_admin() || \CrawlSage\Shared\Onboarding_Manager::is_ready() ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Allow access to settings page for OAuth connection and reconnect.
		if ( 'crawlsage-settings' === $page ) {
			return;
		}

		$crawlsage_subpages = array(
			'crawlsage-audit',
			'crawlsage-workspace',
			'crawlsage-history',
			'crawlsage-report',
		);

		if ( in_array( $page, $crawlsage_subpages, true ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=crawlsage' ) );
			exit;
		}
	}

	/**
	 * AJAX handler: export system execution logs.
	 *
	 * @return void
	 */
	public function ajax_export_logs(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'crawlsage' ) ), 403 );
		}

		check_ajax_referer( 'crawlsage_admin_nonce', 'nonce' );

		$raw_format = strtolower( sanitize_key( wp_unslash( (string) ( $_GET['format'] ?? $_POST['format'] ?? 'json' ) ) ) );
		$format     = in_array( $raw_format, array( 'json', 'txt', 'log' ), true ) ? $raw_format : 'json';
		$is_text    = 'txt' === $format || 'log' === $format;
		$content  = $is_text ? \CrawlSage\Shared\Logger::export_logs_text() : \CrawlSage\Shared\Logger::export_logs_json();
		$ext      = $is_text ? 'log' : 'json';
		$mime     = $is_text ? 'text/plain' : 'application/json';
		$filename = sprintf( 'crawlsage-system-logs-%s.%s', gmdate( 'Y-m-d-His' ), $ext );

		header( 'Content-Type: ' . $mime . '; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- File download attachment stream.
		echo $content;
		exit;
	}

	/**
	 * Custom footer text on CrawlSage admin pages.
	 *
	 * @param string $text Current footer text.
	 * @return string
	 */
	public function filter_admin_footer_text( string $text ): string {
		$screen = get_current_screen();
		if ( $screen && false !== strpos( $screen->id, 'crawlsage' ) ) {
			return sprintf(
				/* translators: %s: CrawlSage name */
				__( 'Thank you for using %s.', 'crawlsage' ),
				'<strong>CrawlSage AI SEO Engineer</strong>'
			);
		}
		return $text;
	}

	/**
	 * Custom version footer text on CrawlSage admin pages.
	 *
	 * @param string $text Current version text.
	 * @return string
	 */
	public function filter_update_footer( string $text ): string {
		$screen = get_current_screen();
		if ( $screen && false !== strpos( $screen->id, 'crawlsage' ) ) {
			return sprintf( 'Version %s', CRAWLSAGE_VERSION );
		}
		return $text;
	}
}
