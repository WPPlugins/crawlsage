<?php
/**
 * CrawlSage Audit Center Main View.
 * 5-Step Guided Workflow Controller
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$active_type     = isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : '';
$active_audit_id = isset( $_GET['audit_id'] ) ? sanitize_text_field( wp_unslash( $_GET['audit_id'] ) ) : '';

// Image/attachment auditing is reserved for a future release. Return legacy
// image URLs to the Audit Center so the disabled Coming Soon state is shown.
if ( in_array( $active_type, array( 'images', 'image', 'media', 'attachments', 'attachment' ), true ) ) {
	wp_safe_redirect( admin_url( 'admin.php?page=crawlsage-audit' ) );
	exit;
}

if ( 'homepage' === $active_type ) {
	wp_safe_redirect( admin_url( 'admin.php?page=crawlsage-audit' ) );
	exit;
}

// 1. If URL selection table is requested for a specific category type
if ( ! empty( $active_type ) ) {
	require __DIR__ . '/url-selection.php';
	return;
}

// 2. If a specific audit_id is active or requested to show progress
if ( ! empty( $active_audit_id ) ) {
	require __DIR__ . '/progress.php';
	return;
}

// 3. Check for active job running in DB
$audit_repo = new \CrawlSage\Audit\Audit_Repository();
$active_job = $audit_repo->get_active_job();
if ( $active_job ) {
	$aid        = $active_job['audit_id'] ?? $active_job['job_id'] ?? '';
	$job_status = strtolower( (string) ( $active_job['status'] ?? '' ) );
	if ( '' !== $aid && in_array( $job_status, array( 'queued', 'running' ), true ) ) {
		// The admin page has already started output by this point, so render the
		// existing progress view directly instead of attempting a late redirect.
		$audit_id = (string) $aid;
		require __DIR__ . '/progress.php';
		return;
	}
}

// Render Step 1: Category Scope Overview
$stats_helper   = new \CrawlSage\Discovery\Discovery_Statistics();
$categories     = $stats_helper->get_categories_stats();
$connected      = (bool) get_option( 'crawlsage_connected', false );
$disp_service   = new \CrawlSage\Deployment\Provider_Dispatch_Service();
$active_adapter = ucfirst( $disp_service->get_active_provider() );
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

		<div class="crawlsage-header-actions-group" style="display:flex; align-items:center; gap:8px;">
			<button type="button" id="crawlsage-refresh-discovery-button" class="cs-btn cs-btn-secondary cs-btn-sm">
				<span class="dashicons dashicons-update" style="font-size:12px; width:12px; height:12px; line-height:12px; margin-right:4px;"></span>
				Refresh Discovery
			</button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-report' ) ); ?>" class="cs-btn cs-btn-secondary cs-btn-sm">Back to Report</a>
		</div>
	</div>

	<!-- LAYER 2: CONTEXT TOOLBAR -->
	<div class="crawlsage-context-toolbar">
		<div class="crawlsage-breadcrumbs">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>">CrawlSage</a>
			<span class="sep">/</span>
			<span
				style="font-weight:600; color:var(--cs-text-primary);"><?php echo esc_html__( 'AI SEO Audit Center', 'crawlsage' ); ?></span>
		</div>
		<div
			style="margin-left:auto; display:flex; align-items:center; gap:6px; font-size:11px; font-weight:700; color:#4338ca; background:#e0e7ff; padding:3px 10px; border-radius:12px;">
			<span style="color:#a855f7;">●</span> AUDIT CENTER ACTIVE
		</div>
	</div>

	<!-- LAYER 3: PRIMARY TITLE & SUBTITLE -->
	<div style="background:#fff; border-bottom:1px solid var(--cs-border-subtle); padding:16px 24px;">
		<h2
			style="margin:0 0 4px 0; font-size:18px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
			SELECT CONTENT SCOPE TO AUDIT <span style="font-size:10px; color:#a855f7;">●</span>
		</h2>
		<div style="font-size:12px; color:#64748b;">
			<?php echo esc_html__( 'Choose a full content category or launch a targeted selection audit.', 'crawlsage' ); ?>
		</div>
	</div>

	<!-- LAYER 4: 4-STEP STEPPER -->
	<div class="crawlsage-primary-action-bar"
		style="background:#fff; border-bottom:1px solid var(--cs-border-subtle); padding:12px 24px;">
		<div
			style="display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; width:100%; justify-content:space-between;">
			<div style="display:flex; align-items:center; gap:8px; color:var(--cs-brand-600);">
				<span class="cs-badge cs-badge-brand">Step 1</span>
				<span>1. Select Content</span>
			</div>
			<div style="color:var(--cs-slate-400);">===></div>
			<div style="color:var(--cs-slate-400);">(2. Audit)</div>
			<div style="color:var(--cs-slate-400);">===></div>
			<div style="color:var(--cs-slate-400);">(3. Report)</div>
			<div style="color:var(--cs-slate-400);">===></div>
			<div style="color:var(--cs-slate-400);">(4. Deploy)</div>
		</div>
	</div>

	<!-- LAYER 5: MAIN CONTENT CANVAS -->
	<div class="crawlsage-main-canvas" style="padding:20px; background:var(--cs-bg-canvas);">

		<div class="crawlsage-grid" style="grid-template-columns: repeat(3, 1fr);">
			<?php foreach ( $categories as $key => $data ) : ?>
				<?php
				if ( ( 'custom_post_type' === $key || 'product' === $key ) && 0 === (int) $data['count'] ) {
					continue;
				}

				$count             = (int) $data['count'];
				$last_scan         = $data['last_scan'];
				$estimated_credits = (int) $data['estimated_credits'];
				?>
				<div class="cs-card">
					<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
						<h3 style="margin:0; font-size:15px; font-weight:600; color:var(--cs-text-primary);">
							<?php echo esc_html( $data['label'] ); ?>
						</h3>
						<span class="cs-badge cs-badge-neutral"><?php echo esc_html( (string) $count ); ?> Items</span>
					</div>

					<div
						style="font-size:12px; color:var(--cs-text-muted); display:flex; flex-direction:column; gap:4px; margin-bottom:14px;">
						<div>Last Audit:
							<strong><?php echo ! empty( $last_scan ) ? esc_html( $last_scan ) : esc_html__( 'Never', 'crawlsage' ); ?></strong>
						</div>
						<div>Est. Credits: <strong><?php echo esc_html( (string) $estimated_credits ); ?></strong></div>
					</div>

					<div>
						<?php if ( 'homepage' === $key ) : ?>
							<button type="button" class="cs-btn cs-btn-primary cs-btn-sm crawlsage-audit-homepage-btn"
								style="width:100%;" <?php disabled( ! $connected ); ?>>
								<?php echo esc_html__( 'Audit Homepage', 'crawlsage' ); ?>
							</button>
						<?php elseif ( 'attachment' === $key ) : ?>
							<button type="button" class="cs-btn cs-btn-secondary cs-btn-sm"
								style="width:100%; justify-content:center; opacity:0.55; cursor:not-allowed;" disabled
								title="Image audits are coming soon">
								<?php echo esc_html__( 'Image Audit Coming Soon', 'crawlsage' ); ?>
							</button>
						<?php else : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit&type=' . $key ) ); ?>"
								class="cs-btn cs-btn-secondary cs-btn-sm" style="width:100%; justify-content:center;" <?php echo ! $connected ? 'style="pointer-events:none; opacity:0.5;"' : ''; ?>>
								<?php echo esc_html__( 'Select & Audit', 'crawlsage' ) . ' ' . esc_html( $data['label'] ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<!-- LAYER 6: FOOTER STATUS BAR -->
	<div class="crawlsage-footer-status">
		<div>Step 1: Content Scope Selection</div>
		<div>Active Adapter: <strong><?php echo esc_html( $active_adapter ); ?></strong></div>
		<div>CrawlSage Engine v<?php echo esc_html( CRAWLSAGE_VERSION ); ?></div>
	</div>
</div>

<?php require_once \CrawlSage\Admin\Admin::get_view_path( 'shared/floating-assistant.php' ); ?>
