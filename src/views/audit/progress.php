<?php
/**
 * CrawlSage Audit Progress View (Step 2: Run Audit)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$audit_id = ! empty( $audit_id )
	? sanitize_text_field( (string) $audit_id )
	: ( isset( $_GET['audit_id'] ) ? sanitize_text_field( wp_unslash( $_GET['audit_id'] ) ) : '' );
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

		<div class="crawlsage-header-actions-group" style="display:flex; align-items:center; gap:8px;">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-report' ) ); ?>" class="cs-btn cs-btn-secondary cs-btn-sm">Minimize to Background</a>
		</div>
	</div>

	<!-- LAYER 2: CONTEXT TOOLBAR -->
	<div class="crawlsage-context-toolbar">
		<div class="crawlsage-breadcrumbs">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>">CrawlSage</a>
			<span class="sep">/</span>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit' ) ); ?>">Audit Center</a>
			<span class="sep">/</span>
			<span style="font-weight:600; color:var(--cs-text-primary);">Step 2: Live Crawl Progress</span>
		</div>
		<div style="margin-left:auto; display:flex; align-items:center; gap:6px; font-size:11px; font-weight:700; color:#4338ca; background:#e0e7ff; padding:3px 10px; border-radius:12px;">
			<span style="color:#a855f7; display:inline-block;" class="animate-pulse">●</span> CRAWL IN PROGRESS
		</div>
	</div>

	<!-- LAYER 3: PRIMARY TITLE & SUBTITLE -->
	<div style="background:#fff; border-bottom:1px solid var(--cs-border-subtle); padding:16px 24px;">
		<h2 style="margin:0 0 4px 0; font-size:18px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
			LIVE CRAWL PROGRESS <span style="font-size:10px; color:#a855f7;">●</span>
		</h2>
		<div style="font-size:12px; color:#64748b;"><?php echo esc_html__( 'Analyzing page headings, metadata length, schema syntax, and image alt attributes.', 'crawlsage' ); ?></div>
	</div>

	<!-- LAYER 4: PRIMARY ACTION BAR / STEPPER -->
	<div class="crawlsage-primary-action-bar" style="background:#fff; border-bottom:1px solid var(--cs-border-subtle); padding:12px 24px;">
		<div style="display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; width:100%; justify-content:space-between;">
			<div style="color:var(--cs-success-text);">(1. Select Content)</div>
			<div style="color:var(--cs-brand-600);">===></div>
			<div style="display:flex; align-items:center; gap:8px; color:var(--cs-brand-600);">
				<span class="cs-badge cs-badge-brand">Step 2</span>
				<span>2. Audit</span>
			</div>
			<div style="color:var(--cs-slate-400);">===></div>
			<div style="color:var(--cs-slate-400);">(3. Report)</div>
			<div style="color:var(--cs-slate-400);">===></div>
			<div style="color:var(--cs-slate-400);">(4. Deploy)</div>
		</div>
	</div>

	<!-- LAYER 4: MAIN CONTENT CANVAS -->
	<div class="crawlsage-main-canvas">
		<div class="cs-card">
			<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
				<div>
					<h2 style="font-size:16px; font-weight:600; margin:0 0 4px; color:var(--cs-text-primary);"><?php echo esc_html__( 'AI SEO Audit Execution in Progress', 'crawlsage' ); ?></h2>
					<p style="margin:0; font-size:12px; color:var(--cs-text-muted);"><?php echo esc_html__( 'Analyzing page headings, metadata length, schema syntax, and image alt attributes.', 'crawlsage' ); ?></p>
				</div>
				<div>
					<span id="crawlsage-status-badge" class="cs-badge cs-badge-brand"><?php echo esc_html__( 'Running Audit', 'crawlsage' ); ?></span>
				</div>
			</div>

			<!-- Progress Bar Container -->
			<div style="background:var(--cs-slate-100); height:12px; border-radius:6px; overflow:hidden; border:1px solid var(--cs-border-subtle); margin-bottom:10px;">
				<div id="crawlsage-progress-bar-fill" style="background:var(--cs-brand-600); height:100%; width:0%; transition:width 0.2s ease;"></div>
			</div>

			<div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; color:var(--cs-text-body); margin-bottom:20px;">
				<div>Processed: <span id="crawlsage-progress-fraction">0 / 0</span></div>
				<div>Progress: <span id="crawlsage-progress-percent-text">0%</span></div>
			</div>

			<!-- Current Step Box -->
			<div style="background:var(--cs-slate-50); border:1px solid var(--cs-border-subtle); border-radius:6px; padding:12px 16px; margin-bottom:20px;">
				<div id="crawlsage-current-step" style="font-weight:600; color:var(--cs-brand-600); font-size:13px;"><?php echo esc_html__( 'Initiating scan...', 'crawlsage' ); ?></div>
				<div id="crawlsage-current-url" style="font-size:11px; color:var(--cs-text-muted); font-family:monospace; margin-top:4px;">-</div>
			</div>

			<!-- Terminal Console Log Stream -->
			<h3 style="font-size:13px; font-weight:600; margin:0 0 8px 0; color:var(--cs-text-primary);"><?php echo esc_html__( 'Processing Log Terminal', 'crawlsage' ); ?></h3>
			<textarea id="crawlsage-log-area" readonly style="width:100%; height:180px; font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:11px; padding:12px; background:#0f172a; color:#38bdf8; border:1px solid #1e293b; border-radius:6px; resize:none; box-sizing:border-box;"></textarea>

			<!-- Action Triggers -->
			<div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
				<button type="button" id="crawlsage-cancel-job" class="cs-btn cs-btn-danger cs-btn-sm"><?php echo esc_html__( 'Cancel Audit', 'crawlsage' ); ?></button>
				<a href="<?php echo esc_url( admin_url( 'admin.php' ) . '?page=crawlsage-audit&step=3&audit_id=' . esc_attr( $audit_id ) ); ?>" id="crawlsage-finish-btn" class="cs-btn cs-btn-primary cs-btn-sm" style="display:none;"><?php echo esc_html__( 'Proceed to Step 3: Report →', 'crawlsage' ); ?></a>
			</div>
		</div>
	</div>

	<!-- LAYER 6: FOOTER STATUS BAR -->
	<div class="crawlsage-footer-status">
		<div>Audit ID: <code><?php echo esc_html( $audit_id ); ?></code></div>
		<div>Audit Execution Pipeline Running</div>
	</div>
</div>
