<?php
/**
 * CrawlSage Settings View.
 * Clean single-page 2-column layout matching design.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Process Disconnect Site Action
if ( isset( $_POST['crawlsage_disconnect'] ) ) {
	if ( check_admin_referer( 'crawlsage_disconnect_action', 'crawlsage_disconnect_nonce' ) ) {
		\CrawlSage\Shared\Connection_State::reset_connection();
		if ( ! headers_sent() ) {
			wp_safe_redirect( admin_url( 'admin.php?page=crawlsage-settings' ) );
		} else {
			wp_add_inline_script( 'crawlsage-admin', 'window.location.href = ' . wp_json_encode( esc_url_raw( admin_url( 'admin.php?page=crawlsage-settings' ) ) ) . ';', 'after' );
		}
		exit;
	}
}

// Process Lifecycle Settings Action
if ( isset( $_POST['crawlsage_save_lifecycle'] ) ) {
	if ( check_admin_referer( 'crawlsage_lifecycle_action', 'crawlsage_lifecycle_nonce' ) ) {
		$delete_data = ! empty( $_POST['crawlsage_delete_data_on_uninstall'] );
		update_option( 'crawlsage_delete_data_on_uninstall', $delete_data );
		if ( ! headers_sent() ) {
			wp_safe_redirect( admin_url( 'admin.php?page=crawlsage-settings' ) );
		} else {
			wp_add_inline_script( 'crawlsage-admin', 'window.location.href = ' . wp_json_encode( esc_url_raw( admin_url( 'admin.php?page=crawlsage-settings' ) ) ) . ';', 'after' );
		}
		exit;
	}
}

$connection_state = \CrawlSage\Shared\Connection_State::get_state();
$connected        = \CrawlSage\Shared\Connection_State::CONNECTED === $connection_state;
$site_id          = sanitize_text_field( (string) get_option( 'crawlsage_site_id', '' ) );
if ( empty( $site_id ) ) {
	$site_id = 'site_' . substr( md5( get_site_url() ), 0, 16 );
}
$connected_at = $connected ? sanitize_text_field( (string) get_option( 'crawlsage_connected_at', '' ) ) : 'Never';
if ( empty( $connected_at ) || ! $connected ) {
	$connected_at = 'Never';
}
$delete_data_on_uninstall = (bool) get_option( 'crawlsage_delete_data_on_uninstall', false );
$developer_mode           = (bool) get_option( 'crawlsage_developer_mode', false );

$connected_email_val = sanitize_email( (string) get_option( 'crawlsage_connected_email', '' ) );
$connected_email     = $connected ? ( '' !== $connected_email_val ? $connected_email_val : 'Connected' ) : 'Not Connected';
$credits             = $connected ? ( new \CrawlSage\Audit\Credit_Validation() )->get_remaining_credits( true ) : 0;

$disp_service   = new \CrawlSage\Deployment\Provider_Dispatch_Service();
$active_adapter = ucfirst( $disp_service->get_active_provider() );
$is_https       = is_ssl();
?>

<div class="crawlsage-app-shell">
	<!-- LAYER 1: GLOBAL HEADER BAR -->
	<div class="crawlsage-global-header">
		<div class="crawlsage-header-brand-group">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>" class="crawlsage-header-logo"
				style="display:inline-flex; align-items:center; gap:8px;">
				<img src="<?php echo esc_url( plugins_url( 'assets/images/crawlsage-favicon.svg', CRAWLSAGE_FILE ) ); ?>"
					alt="CrawlSage" style="width:24px; height:24px; display:inline-block; vertical-align:middle;" />
				CrawlSage AI SEO Engineer
			</a>
		</div>

		<div class="crawlsage-header-actions-group">
			<span
				class="cs-badge crawlsage-status-badge-connection <?php echo $connected ? 'cs-badge-success' : 'cs-badge-danger'; ?>"
				style="font-size:11px; padding:3px 10px; border-radius:12px;">
				<?php echo $connected ? 'Connected' : 'Disconnected'; ?>
			</span>
		</div>
	</div>

	<!-- LAYER 2: CONTEXT TOOLBAR -->
	<div class="crawlsage-context-toolbar">
		<div class="crawlsage-breadcrumbs">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>">CrawlSage</a>
			<span class="sep">/</span>
			<span style="font-weight:600; color:var(--cs-text-primary);">Settings & Configuration</span>
		</div>
	</div>

	<!-- LAYER 3: MAIN CONTENT CANVAS (SINGLE PAGE / NO TABS) -->
	<div class="crawlsage-main-canvas" style="padding:20px; background:var(--cs-bg-canvas);">

		<!-- 2-COLUMN LAYOUT -->
		<div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:20px; align-items:start;">

			<!-- LEFT COLUMN (Connection Status) -->
			<div style="display:flex; flex-direction:column; gap:20px;">

				<!-- CARD 1: CONNECTION STATUS -->
				<div class="cs-card"
					style="background:#fff; border:1px solid var(--cs-border-subtle); border-radius:12px; padding:20px;">
					<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
						<h3 style="margin:0; font-size:15px; font-weight:700; color:#0f172a;">Connection Status</h3>
						<span
							class="cs-badge crawlsage-status-badge-connection <?php echo $connected ? 'cs-badge-success' : 'cs-badge-danger'; ?>"
							style="font-size:11px; padding:3px 10px; border-radius:12px;">
							<?php echo $connected ? 'Connected' : 'Disconnected'; ?>
						</span>
					</div>

					<div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px 24px; font-size:12px;">
						<div>
							<div
								style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;">
								CONNECTION STATE</div>
							<div id="crawlsage-info-connection-state" style="font-weight:700; color:#0f172a;">
								<?php echo $connected ? 'Active' : 'Offline / Unlinked'; ?></div>
						</div>

						<div>
							<div
								style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;">
								SITE ID</div>
							<div id="crawlsage-info-site-id"
								style="font-family:monospace; background:#f1f5f9; padding:2px 8px; border-radius:4px; font-weight:600; color:#475569; display:inline-block; font-size:11px;">
								<?php echo esc_html( $connected ? ( substr( $site_id, 0, 9 ) . '...' . substr( $site_id, -6 ) ) : 'Not Available' ); ?>
							</div>
						</div>

						<div>
							<div
								style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;">
								PLUGIN VERSION</div>
							<div style="font-weight:700; color:#0f172a;"><?php echo esc_html( CRAWLSAGE_VERSION ); ?>
							</div>
						</div>

						<div>
							<div
								style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;">
								CONNECTED AT</div>
							<div id="crawlsage-info-connected-at" style="font-weight:700; color:#0f172a;">
								<?php echo esc_html( $connected ? $connected_at : 'Never' ); ?></div>
						</div>

						<div>
							<div
								style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;">
								CONNECTED ACCOUNT</div>
							<div id="crawlsage-info-connected-email" style="font-weight:700; color:#0f172a;">
								<?php echo esc_html( $connected_email ); ?></div>
						</div>

						<div>
							<div
								style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;">
								AVAILABLE CREDITS</div>
							<div id="crawlsage-info-credits" style="font-weight:800; color:#4f46e5; font-size:13px;">
								<?php echo esc_html( $connected ? number_format( $credits ) . ' Credits' : '0 Credits' ); ?>
							</div>
						</div>
					</div>

					<div style="margin-top:20px; padding-top:16px; border-top:1px solid #f1f5f9; display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
						<button type="button" id="crawlsage-settings-popup-auth-btn" class="cs-btn cs-btn-primary cs-btn-sm" style="background:#6366f1; border-color:#6366f1; font-weight:600; padding:8px 18px;">
							<?php echo esc_html( $connected ? __( 'Reconnect with CrawlSage', 'crawlsage' ) : __( 'Connect with CrawlSage', 'crawlsage' ) ); ?>
						</button>
					</div>
					<div id="crawlsage-status-message" class="crawlsage-status-message" style="display:none; margin:14px 0 0 0;"></div>
				</div>

			</div>

			<!-- RIGHT COLUMN (Security Parameters + Danger Zone) -->
			<div style="display:flex; flex-direction:column; gap:20px;">

				<!-- CARD 1: SECURITY PARAMETERS -->
				<div class="cs-card"
					style="background:#fff; border:1px solid var(--cs-border-subtle); border-radius:12px; padding:20px;">
					<h3 style="margin:0 0 16px 0; font-size:15px; font-weight:700; color:#0f172a;">Security Parameters
					</h3>

					<div style="display:flex; flex-direction:column; gap:12px; font-size:12px;">
						<div
							style="display:flex; justify-content:space-between; align-items:center; background:#f8fafc; padding:10px 14px; border-radius:8px; border:1px solid #e2e8f0;">
							<span style="font-weight:600; color:#334155;">Signed Authentication</span>
							<span class="cs-badge cs-badge-success"
								style="font-size:10px; font-weight:700; background:#dcfce7; color:#15803d;">HMAC-SHA256</span>
						</div>

						<div
							style="display:flex; justify-content:space-between; align-items:center; background:#f8fafc; padding:10px 14px; border-radius:8px; border:1px solid #e2e8f0;">
							<span style="font-weight:600; color:#334155;">Secure Communication</span>
							<span class="cs-badge <?php echo $is_https ? 'cs-badge-success' : 'cs-badge-warning'; ?>"
								style="font-size:10px; font-weight:700;">
								<?php echo $is_https ? 'HTTPS Encrypted' : 'HTTP'; ?>
							</span>
						</div>

						<div
							style="display:flex; justify-content:space-between; align-items:center; background:#f8fafc; padding:10px 14px; border-radius:8px; border:1px solid #e2e8f0;">
							<span style="font-weight:600; color:#334155;">Request Validation</span>
							<span class="cs-badge cs-badge-success"
								style="font-size:10px; font-weight:700; background:#dcfce7; color:#15803d;">Nonce +
								Time</span>
						</div>
					</div>
				</div>

				<!-- CARD 2: DANGER ZONE -->
				<div class="cs-card" id="crawlsage-danger-zone-card"
					style="background:#fff; border:1px solid #fecaca; border-radius:12px; padding:20px;">
					<h3 style="margin:0 0 16px 0; font-size:15px; font-weight:700; color:#dc2626;">Danger Zone</h3>

					<!-- Data Lifecycle -->
					<form method="post" action="" style="margin-bottom:20px;">
						<?php wp_nonce_field( 'crawlsage_lifecycle_action', 'crawlsage_lifecycle_nonce' ); ?>
						<div style="font-size:12px; font-weight:700; color:#0f172a; margin-bottom:6px;">Data Lifecycle
						</div>
						<label
							style="display:flex; align-items:flex-start; gap:8px; font-size:12px; color:#475569; cursor:pointer; margin-bottom:10px;">
							<input type="checkbox" name="crawlsage_delete_data_on_uninstall" value="1" <?php checked( true, $delete_data_on_uninstall ); ?> style="margin-top:2px;" />
							<span>
								<strong>Delete CrawlSage data on uninstall</strong><br />
								<span style="font-size:11px; color:#94a3b8;">Removes all custom database tables when
									plugin is deleted.</span>
							</span>
						</label>
						<button type="submit" name="crawlsage_save_lifecycle" class="cs-btn cs-btn-secondary cs-btn-sm"
							style="font-size:11px; border:1px solid #6366f1; color:#4f46e5; background:#fff; font-weight:600;">
							Save Lifecycle Settings
						</button>
					</form>

					<!-- Disconnect Site -->
					<div style="border-top:1px solid #fee2e2; padding-top:16px;">
						<div style="font-size:12px; font-weight:700; color:#0f172a; margin-bottom:4px;">Disconnect Site
						</div>
						<p style="margin:0 0 12px 0; font-size:11px; color:#64748b; line-height:1.4;">
							Clears OAuth credentials and sync history.
						</p>

						<form method="post" action="" id="crawlsage-disconnect-form">
							<?php wp_nonce_field( 'crawlsage_disconnect_action', 'crawlsage_disconnect_nonce' ); ?>
							<input type="hidden" name="crawlsage_disconnect" value="1" />
							<button type="submit" id="crawlsage-disconnect-btn" class="cs-btn cs-btn-danger cs-btn-sm"
								style="background:#dc2626; color:#ffffff; font-weight:700; border:1px solid #b91c1c; font-size:11px; padding:6px 14px; border-radius:6px; cursor:pointer;">
								Disconnect Site
							</button>
						</form>
					</div>
				</div>

			</div>

		</div>

		<?php if ( $developer_mode ) : ?>
			<div style="margin-top:20px; display:flex; flex-direction:column; gap:20px;">
				<?php require \CrawlSage\Admin\Admin::get_view_path( 'settings/health.php' ); ?>
				<?php require \CrawlSage\Admin\Admin::get_view_path( 'settings/system-logs.php' ); ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- LAYER 6: FOOTER STATUS BAR -->
	<div class="crawlsage-footer-status">
		<div>Active SEO Provider: <strong><?php echo esc_html( $active_adapter ); ?></strong></div>
		<div>Signed HMAC Auth: <span class="cs-badge cs-badge-success"
				style="height:16px; font-size:10px;">Active</span></div>
	</div>
</div>


<?php require_once \CrawlSage\Admin\Admin::get_view_path( 'shared/floating-assistant.php' ); ?>
