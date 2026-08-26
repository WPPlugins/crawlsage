<?php
/**
 * Global Command Palette & Helper template.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<!-- Command Palette Modal (CMD+K) -->
<div class="crawlsage-palette-overlay" id="crawlsage-palette-overlay" style="display:none;">
	<div class="crawlsage-palette">
		<div class="crawlsage-palette-header">
			<span class="dashicons dashicons-search" style="font-size:20px; width:20px; height:20px; color:#64748b; margin-top:2px;"></span>
			<input type="text" id="crawlsage-palette-input" placeholder="<?php esc_attr_e( 'Search CrawlSage commands (Audit, Workspace, History)...', 'crawlsage' ); ?>" autofocus />
			<kbd>ESC</kbd>
		</div>
		<div class="crawlsage-palette-body">
			<ul class="crawlsage-palette-results" id="crawlsage-palette-results">
				<li class="crawlsage-palette-item active" data-url="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit' ) ); ?>">
					<span class="dashicons dashicons-performance"></span>
					<div>
						<div style="font-weight:600;"><?php echo esc_html__( 'Audit Center', 'crawlsage' ); ?></div>
						<div style="font-size:12px; color:#64748b;"><?php echo esc_html__( 'Scan and analyze content on this site.', 'crawlsage' ); ?></div>
					</div>
				</li>
				<li class="crawlsage-palette-item" data-url="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-workspace' ) ); ?>">
					<span class="dashicons dashicons-editor-textcolor"></span>
					<div>
						<div style="font-weight:600;"><?php echo esc_html__( 'AI SEO Workspace', 'crawlsage' ); ?></div>
						<div style="font-size:12px; color:#64748b;"><?php echo esc_html__( 'Review titles, descriptions, images, and schema.', 'crawlsage' ); ?></div>
					</div>
				</li>
				<li class="crawlsage-palette-item" data-url="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-history' ) ); ?>">
					<span class="dashicons dashicons-backup"></span>
					<div>
						<div style="font-weight:600;"><?php echo esc_html__( 'Fix History & Rollback Logs', 'crawlsage' ); ?></div>
						<div style="font-size:12px; color:#64748b;"><?php echo esc_html__( 'Revert and undo deployed fixes.', 'crawlsage' ); ?></div>
					</div>
				</li>
			</ul>
		</div>
	</div>
</div>
