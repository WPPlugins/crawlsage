<?php
/**
 * CrawlSage Health Diagnostics View.
 * Displays Radial Gauge, Capability Checks Grid, and Actionable Repair Triggers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$health = \CrawlSage\Admin\Admin::get_health_diagnostics();

$checks = array(
	'connected'   => array(
		'label'       => __( 'Plugin Connected', 'crawlsage' ),
		'ok'          => ! empty( $health['connected'] ),
		'value'       => ! empty( $health['connected'] ) ? __( 'Connected', 'crawlsage' ) : __( 'Disconnected', 'crawlsage' ),
		'status'      => ! empty( $health['connected'] ) ? 'healthy' : 'failed',
		'description' => __( 'Cloud API handshake verification.', 'crawlsage' ),
		'score_value' => 20,
	),
	'signed_auth' => array(
		'label'       => __( 'Signed HMAC Auth', 'crawlsage' ),
		'ok'          => ! empty( $health['signed_auth'] ),
		'value'       => ! empty( $health['signed_auth'] ) ? __( 'Active', 'crawlsage' ) : __( 'Missing Token', 'crawlsage' ),
		'status'      => ! empty( $health['signed_auth'] ) ? 'healthy' : 'failed',
		'description' => __( 'HMAC-SHA256 signature key registered.', 'crawlsage' ),
		'score_value' => 15,
	),
	'rest_api'    => array(
		'label'       => __( 'REST API Reachable', 'crawlsage' ),
		'ok'          => ! empty( $health['rest_health_ok'] ),
		'value'       => ! empty( $health['rest_health_ok'] ) ? __( 'Reachable', 'crawlsage' ) : __( 'Not Reachable', 'crawlsage' ),
		'status'      => ! empty( $health['rest_health_ok'] ) ? 'healthy' : 'failed',
		'description' => __( 'Loopback REST endpoint response status.', 'crawlsage' ),
		'score_value' => 15,
	),
	'wordpress'   => array(
		'label'       => __( 'WordPress Version', 'crawlsage' ),
		'ok'          => ! empty( $health['wp_min_ok'] ),
		'value'       => sprintf(
			/* translators: %s: WordPress version number. */
			__( 'v%s', 'crawlsage' ),
			$health['wp_version']
		),
		'status'      => ! empty( $health['wp_min_ok'] ) ? 'healthy' : 'warning',
		'description' => __( 'Core WordPress compatibility check.', 'crawlsage' ),
		'score_value' => 10,
	),
	'php'         => array(
		'label'       => __( 'PHP Version', 'crawlsage' ),
		'ok'          => ! empty( $health['php_min_ok'] ),
		'value'       => sprintf(
			/* translators: %s: PHP version number. */
			__( 'v%s', 'crawlsage' ),
			$health['php_version']
		),
		'status'      => ! empty( $health['php_min_ok'] ) ? 'healthy' : 'warning',
		'description' => __( 'PHP engine compatibility check.', 'crawlsage' ),
		'score_value' => 10,
	),
	'cron'        => array(
		'label'       => __( 'WP-Cron Scheduler', 'crawlsage' ),
		'ok'          => ! empty( $health['cron_enabled'] ),
		'value'       => ! empty( $health['cron_enabled'] ) ? __( 'Active', 'crawlsage' ) : __( 'Disabled', 'crawlsage' ),
		'status'      => ! empty( $health['cron_enabled'] ) ? 'healthy' : 'warning',
		'description' => __( 'Scheduler active for background tasks.', 'crawlsage' ),
		'score_value' => 10,
	),
	'uploads'     => array(
		'label'       => __( 'Uploads Directory', 'crawlsage' ),
		'ok'          => ! empty( $health['uploads_writable'] ),
		'value'       => ! empty( $health['uploads_writable'] ) ? __( 'Writable', 'crawlsage' ) : __( 'Read-Only', 'crawlsage' ),
		'status'      => ! empty( $health['uploads_writable'] ) ? 'healthy' : 'failed',
		'description' => __( 'Filesystem permissions check.', 'crawlsage' ),
		'score_value' => 10,
	),
	'database'    => array(
		'label'       => __( 'Database Tables', 'crawlsage' ),
		'ok'          => ! empty( $health['tables_ok'] ),
		'value'       => ! empty( $health['tables_ok'] ) ? __( 'Ready', 'crawlsage' ) : __( 'Missing Tables', 'crawlsage' ),
		'status'      => ! empty( $health['tables_ok'] ) ? 'healthy' : 'failed',
		'description' => __( 'Custom database schema tables check.', 'crawlsage' ),
		'score_value' => 10,
	),
);

$overall_score = 0;
foreach ( $checks as $check ) {
	if ( 'healthy' === $check['status'] ) {
		$overall_score += $check['score_value']; }
}

$radius        = 40;
$circumference = 2 * pi() * $radius;
$stroke_offset = $circumference - ( $overall_score / 100 ) * $circumference;

$disp_service   = new \CrawlSage\Deployment\Provider_Dispatch_Service();
$active_adapter = ucfirst( $disp_service->get_active_provider() );
?>

<div class="cs-card" style="margin-bottom:20px;">
	<div style="display:flex; gap:20px; align-items:center;">
		<div style="position:relative; width:100px; height:100px; display:flex; align-items:center; justify-content:center;">
			<svg width="100" height="100" viewBox="0 0 100 100">
				<circle cx="50" cy="50" r="40" stroke="var(--cs-slate-200)" stroke-width="8" fill="none" />
				<circle cx="50" cy="50" r="40" stroke="var(--cs-brand-600)" stroke-width="8" fill="none" stroke-dasharray="<?php echo esc_attr( sprintf( '%f %f', $circumference, $circumference ) ); ?>" stroke-dashoffset="<?php echo esc_attr( (string) $stroke_offset ); ?>" stroke-linecap="round" transform="rotate(-90 50 50)" />
			</svg>
			<div style="position:absolute; font-weight:700; font-size:18px; color:var(--cs-text-primary);"><?php echo esc_html( (string) $overall_score ); ?>/100</div>
		</div>
		<div>
			<h3 style="margin:0 0 4px 0; font-size:16px; font-weight:600;">System Diagnostic Score: <?php echo esc_html( (string) $overall_score ); ?>/100</h3>
			<p style="margin:0; font-size:13px; color:var(--cs-text-muted);">
				Aggregates API connectivity, database table status, PHP compatibility, and WP-Cron scheduler health.
			</p>
		</div>
	</div>
</div>

<div class="crawlsage-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom:20px;">
	<?php foreach ( $checks as $check ) : ?>
		<div class="cs-card">
			<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
				<strong style="font-size:13px;"><?php echo esc_html( $check['label'] ); ?></strong>
				<span class="cs-badge <?php echo 'healthy' === $check['status'] ? 'cs-badge-success' : 'cs-badge-danger'; ?>"><?php echo esc_html( $check['value'] ); ?></span>
			</div>
			<div style="font-size:11px; color:var(--cs-text-muted);"><?php echo esc_html( $check['description'] ); ?></div>
		</div>
	<?php endforeach; ?>
</div>

<!-- ACTIONABLE RECOVERY TRIGGERS -->
<div class="cs-card">
	<h3 style="margin:0 0 12px 0; font-size:14px; font-weight:600;">Actionable Recovery Triggers</h3>
	<div style="display:flex; flex-direction:column; gap:10px; font-size:13px;">
		<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--cs-border-subtle); padding-bottom:8px;">
			<span>Database tables missing or corrupted?</span>
			<button type="button" class="cs-btn cs-btn-secondary cs-btn-sm crawlsage-health-action" data-message="Database table generation routine executed.">Re-create Database Tables</button>
		</div>
		<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--cs-border-subtle); padding-bottom:8px;">
			<span>REST API unreachable or returning 404?</span>
			<button type="button" class="cs-btn cs-btn-secondary cs-btn-sm crawlsage-health-action" data-message="WordPress Permalinks Flushed.">Flush WP Permalinks</button>
		</div>
		<div style="display:flex; justify-content:space-between; align-items:center;">
			<span>Stale API token signature?</span>
			<button type="button" class="cs-btn cs-btn-secondary cs-btn-sm crawlsage-health-action" data-message="Authorization Handshake refreshed.">Refresh Handshake</button>
		</div>
	</div>
</div>
