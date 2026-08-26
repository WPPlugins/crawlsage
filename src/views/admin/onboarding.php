<?php
/**
 * Onboarding Welcome & Auth Screen.
 * Non-destructive Application Shell with Pre-Flight Diagnostic Checks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$current_state = \CrawlSage\Shared\Onboarding_Manager::get_state();
$health        = \CrawlSage\Admin\Admin::get_health_diagnostics();
?>

<div class="crawlsage-app-shell">
	<!-- LAYER 1: GLOBAL HEADER BAR -->
	<div class="crawlsage-global-header">
		<div class="crawlsage-header-brand-group">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>" class="crawlsage-header-logo" style="display:inline-flex; align-items:center; gap:8px;">
				<img src="<?php echo esc_url( plugins_url( 'assets/images/crawlsage-favicon.svg', CRAWLSAGE_FILE ) ); ?>" alt="CrawlSage" style="width:24px; height:24px; display:inline-block; vertical-align:middle;" />
				CrawlSage AI SEO Engineer
			</a>
		</div>
		<div class="crawlsage-header-actions-group">
			<span class="cs-badge cs-badge-warning"><?php echo esc_html__( 'Setup Required', 'crawlsage' ); ?></span>
		</div>
	</div>

	<!-- LAYER 2: CONTEXT TOOLBAR -->
	<div class="crawlsage-context-toolbar">
		<div class="crawlsage-breadcrumbs">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>">CrawlSage</a>
			<span class="sep">/</span>
			<span style="font-weight:600; color:var(--cs-text-primary);"><?php echo esc_html__( 'Onboarding & Authorization', 'crawlsage' ); ?></span>
		</div>
	</div>

	<!-- LAYER 3: PRIMARY ACTION BAR / STEPPER -->
	<div class="crawlsage-primary-action-bar" style="background:#fff; border-bottom:1px solid var(--cs-border-subtle);">
		<div style="display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; width:100%; justify-content:space-between;">
			<div style="display:flex; align-items:center; gap:8px; color:var(--cs-brand-600);">
				<span class="cs-badge cs-badge-brand">Step 1</span>
				<span>1. Pre-Flight Check</span>
			</div>
			<div style="color:var(--cs-brand-600);">===></div>
			<div style="display:flex; align-items:center; gap:8px; color:var(--cs-brand-600);">
				<span class="cs-badge cs-badge-brand">Step 2</span>
				<span>2. Connect Account</span>
			</div>
			<div style="color:var(--cs-slate-400);">===></div>
			<div style="color:var(--cs-slate-400);">(3. Discover Content)</div>
		</div>
	</div>

	<!-- LAYER 4: MAIN CONTENT CANVAS -->
	<div class="crawlsage-main-canvas" style="display:flex; justify-content:center; padding:40px 20px;">
		<div style="width:100%; max-width:680px;">
			<!-- Pre-Flight Diagnostic Badges -->
			<div class="cs-card" style="margin-bottom:20px;">
				<h3 style="margin:0 0 10px 0; font-size:14px; font-weight:600; color:var(--cs-text-primary);"><?php echo esc_html__( 'System Pre-Flight Readiness Checks', 'crawlsage' ); ?></h3>
				<div style="display:grid; grid-template-columns: repeat(2, 1fr); gap:10px; font-size:12px;">
					<div style="display:flex; justify-content:space-between; align-items:center; background:var(--cs-slate-50); padding:8px 12px; border-radius:6px;">
						<span>REST API Endpoint</span>
						<span class="cs-badge <?php echo ! empty( $health['rest_health_ok'] ) ? 'cs-badge-success' : 'cs-badge-danger'; ?>"><?php echo ! empty( $health['rest_health_ok'] ) ? 'PASS' : 'BLOCKED'; ?></span>
					</div>
					<div style="display:flex; justify-content:space-between; align-items:center; background:var(--cs-slate-50); padding:8px 12px; border-radius:6px;">
						<span>PHP Version</span>
						<span class="cs-badge <?php echo ! empty( $health['php_min_ok'] ) ? 'cs-badge-success' : 'cs-badge-warning'; ?>">v<?php echo esc_html( PHP_VERSION ); ?></span>
					</div>
					<div style="display:flex; justify-content:space-between; align-items:center; background:var(--cs-slate-50); padding:8px 12px; border-radius:6px;">
						<span>WordPress Core</span>
						<span class="cs-badge <?php echo ! empty( $health['wp_min_ok'] ) ? 'cs-badge-success' : 'cs-badge-warning'; ?>">v<?php echo esc_html( get_bloginfo( 'version' ) ); ?></span>
					</div>
					<div style="display:flex; justify-content:space-between; align-items:center; background:var(--cs-slate-50); padding:8px 12px; border-radius:6px;">
						<span>Database Schema</span>
						<span class="cs-badge <?php echo ! empty( $health['tables_ok'] ) ? 'cs-badge-success' : 'cs-badge-danger'; ?>"><?php echo ! empty( $health['tables_ok'] ) ? 'Ready' : 'Error'; ?></span>
					</div>
				</div>
			</div>

			<!-- Main Auth Card -->
			<div class="cs-card" style="text-align:center; padding:36px !important;">
				<span class="dashicons dashicons-admin-generic" style="font-size: 40px; width: 40px; height: 40px; color: var(--cs-brand-600); margin-bottom: 12px;"></span>
				<h2 style="font-size: 20px; font-weight: 700; color: var(--cs-text-primary); margin: 0 0 6px;">
					<?php echo esc_html__( 'Welcome to CrawlSage AI SEO Engineer', 'crawlsage' ); ?>
				</h2>
				<p style="font-size: 13px; color: var(--cs-text-muted); margin: 0 0 24px;">
					<?php echo esc_html__( 'Connect your WordPress to the CrawlSage AI SEO Engineer to unlock automated audits and fixed issue and deployment.', 'crawlsage' ); ?>
				</p>

				<!-- Control Panels -->
				<div id="crawlsage-onboarding-panel-start">
					<div style="display: flex; flex-direction: column; gap: 12px; align-items: center;">
						<button type="button" id="crawlsage-popup-auth-btn" class="cs-btn cs-btn-primary" style="padding: 0 24px; height: 36px;">
							<?php echo esc_html__( 'Connect with CrawlSage', 'crawlsage' ); ?>
						</button>
					</div>
				</div>

				<div id="crawlsage-onboarding-panel-progress" style="display: none; text-align: center; margin-top:20px;">
					<h3 id="crawlsage-onboarding-status-title" style="margin: 0 0 10px; font-size: 14px; font-weight: 600;">Authenticating Site...</h3>
					<div style="background:var(--cs-slate-100); height:8px; border-radius:4px; overflow:hidden; border:1px solid var(--cs-border-subtle); margin-bottom:8px;">
						<div id="crawlsage-onboarding-progress-fill" style="background:var(--cs-brand-600); height:100%; width:15%; transition:width 0.2s ease;"></div>
					</div>
					<p id="crawlsage-onboarding-status-desc" style="font-size: 12px; color:var(--cs-text-muted); margin:0;">Establishing secure handshake...</p>
				</div>
			</div>
		</div>
	</div>

	<!-- LAYER 6: FOOTER STATUS BAR -->
	<div class="crawlsage-footer-status">
		<div>Pre-Flight Checks Passed</div>
		<div>Ready for Authorization</div>
	</div>
</div>
