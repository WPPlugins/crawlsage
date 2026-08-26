<?php
/**
 * CrawlSage Fix History & Rollback Logs View.
 * Displays optimization rollout history matching Image 1 design.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

\CrawlSage\Deployment\Fix_Repository::create_table();
$repo     = new \CrawlSage\Deployment\Fix_Repository();
$all_rows = $repo->get_recent( 500 );

$status_filter   = sanitize_text_field( (string) wp_unslash( (string) ( $_GET['status'] ?? 'all' ) ) );
$fix_type_filter = sanitize_text_field( (string) wp_unslash( (string) ( $_GET['fix_type'] ?? 'all' ) ) );
$search_query    = sanitize_text_field( (string) wp_unslash( (string) ( $_GET['q'] ?? '' ) ) );

if ( '' === $status_filter ) {
	$status_filter = 'all';
}
if ( '' === $fix_type_filter ) {
	$fix_type_filter = 'all';
}
$has_active_filters = 'all' !== $status_filter || 'all' !== $fix_type_filter || '' !== $search_query;

$summary = array(
	'applied'     => 0,
	'failed'      => 0,
	'rolled_back' => 0,
	'total'       => 0,
);

if ( ! empty( $all_rows ) ) {
	// Deduplicate history logs: Keep only the latest execution per unique URL + fix_type
	$unique_rows = array();
	$seen        = array();
	foreach ( $all_rows as $r ) {
		$url_clean  = strtolower( rtrim( (string) ( $r['url'] ?? '' ), '/' ) );
		$type_clean = strtolower( (string) ( $r['fix_type'] ?? '' ) );
		$key        = $url_clean . '|' . $type_clean;

		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ]  = true;
		$unique_rows[] = $r;
	}
	$all_rows = $unique_rows;

	$summary['total']       = count( $all_rows );
	$summary['applied']     = 0;
	$summary['failed']      = 0;
	$summary['rolled_back'] = 0;
	foreach ( $all_rows as $r ) {
		$st = $r['status'] ?? '';
		if ( isset( $summary[ $st ] ) ) {
			++$summary[ $st ]; }
	}
}

$display_rows = array_values(
	array_filter(
		$all_rows,
		static function ( $row ) use ( $status_filter, $fix_type_filter, $search_query ) {
			$status = strtolower( (string) ( $row['status'] ?? '' ) );
			$type   = strtolower( (string) ( $row['fix_type'] ?? '' ) );
			$needle = strtolower( $search_query );

			$status_match = 'all' === $status_filter || $status === strtolower( $status_filter );
			$type_match   = 'all' === $fix_type_filter || in_array(
				strtolower( $fix_type_filter ),
				array( $type, str_replace( '_', '', $type ), str_replace( '_', '-', $type ) ),
				true
			);
			$search_match = '' === $needle || false !== stripos(
				(string) ( $row['url'] ?? '' ) . ' ' . (string) ( $row['fix_id'] ?? '' ),
				$needle
			);

			return $status_match && $type_match && $search_match;
		}
	)
);

if ( count( $display_rows ) > 1 ) {
	usort(
		$display_rows,
		static function ( $a, $b ) {
			if ( ! is_array( $a ) || ! is_array( $b ) ) {
				return 0;
			}
			$date_a = (string) ( $a['applied_at'] ?? $a['created_at'] ?? '' );
			$date_b = (string) ( $b['applied_at'] ?? $b['created_at'] ?? '' );

			$ts_a = strtotime( $date_a ) ?: 0;
			$ts_b = strtotime( $date_b ) ?: 0;

			if ( $ts_a === $ts_b ) {
				$id_a = (int) ( $a['id'] ?? 0 );
				$id_b = (int) ( $b['id'] ?? 0 );
				return $id_b <=> $id_a;
			}

			return $ts_b <=> $ts_a;
		}
	);
}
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
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-report' ) ); ?>" class="cs-btn cs-btn-secondary cs-btn-sm">Back to Report</a>
		</div>
	</div>

	<!-- LAYER 2: CONTEXT TOOLBAR -->
	<div class="crawlsage-context-toolbar">
		<div class="crawlsage-breadcrumbs">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>">CrawlSage</a>
			<span class="sep">/</span>
			<span style="font-weight:600; color:var(--cs-text-primary);">Fix History</span>
		</div>
		<div style="margin-left:auto; display:flex; align-items:center; gap:6px; font-size:11px; font-weight:700; color:#4338ca; background:#e0e7ff; padding:3px 10px; border-radius:12px;">
			<span style="color:#a855f7;">●</span> HISTORY ACTIVE
		</div>
	</div>

	<!-- LAYER 3: PAGE TITLE & SUBTITLE -->
	<div style="background:#fff; border-bottom:1px solid var(--cs-border-subtle); padding:16px 24px;">
		<h2 style="margin:0 0 4px 0; font-size:18px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
			FIX HISTORY <span style="font-size:10px; color:#a855f7;">●</span>
		</h2>
		<div style="font-size:12px; color:#64748b;">Review and manage optimization rollouts deployed by CrawlSage.</div>
	</div>

	<!-- LAYER 4: MAIN CONTENT CANVAS -->
	<div class="crawlsage-main-canvas" style="padding:20px; background:var(--cs-bg-canvas);">

		<!-- 4 KPI SUMMARY CARDS (Matching Image 1) -->
		<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:16px; margin-bottom:20px;">
			<div style="background:#fff; border:1px solid var(--cs-border-subtle); border-radius:10px; padding:18px 20px;">
				<div style="font-size:32px; font-weight:800; color:#16a34a; line-height:1;"><?php echo esc_html( (string) $summary['applied'] ); ?></div>
				<div style="font-size:10px; font-weight:700; letter-spacing:0.07em; color:#64748b; text-transform:uppercase; margin-top:8px;">SUCCESS</div>
			</div>

			<div style="background:#fff; border:1px solid var(--cs-border-subtle); border-radius:10px; padding:18px 20px;">
				<div style="font-size:32px; font-weight:800; color:#ef4444; line-height:1;"><?php echo esc_html( (string) $summary['failed'] ); ?></div>
				<div style="font-size:10px; font-weight:700; letter-spacing:0.07em; color:#64748b; text-transform:uppercase; margin-top:8px;">FAILED</div>
			</div>

			<div style="background:#fff; border:1px solid var(--cs-border-subtle); border-radius:10px; padding:18px 20px;">
				<div style="font-size:32px; font-weight:800; color:#2563eb; line-height:1;"><?php echo esc_html( (string) $summary['rolled_back'] ); ?></div>
				<div style="font-size:10px; font-weight:700; letter-spacing:0.07em; color:#64748b; text-transform:uppercase; margin-top:8px;">ROLLED BACK</div>
			</div>

			<div style="background:#fff; border:1px solid var(--cs-border-subtle); border-radius:10px; padding:18px 20px;">
				<div style="font-size:32px; font-weight:800; color:#7c3aed; line-height:1;"><?php echo esc_html( (string) $summary['total'] ); ?></div>
				<div style="font-size:10px; font-weight:700; letter-spacing:0.07em; color:#64748b; text-transform:uppercase; margin-top:8px;">TOTAL FIXES</div>
			</div>
		</div>

		<!-- FILTER CONTROL BAR (Shared Reports / History design) -->
		<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
			<form method="get" action="" style="display:flex; align-items:center; gap:10px; flex:1; max-width:760px; flex-wrap:wrap; margin:0;">
				<input type="hidden" name="page" value="crawlsage-history" />

				<div style="position:relative; flex:1; min-width:240px;">
					<input type="search" id="cs-hist-search" name="q" value="<?php echo esc_attr( $search_query ); ?>" placeholder="Search URL or Fix ID" style="width:100%; height:36px; padding:6px 10px; font-size:12px; border:1px solid var(--cs-border-subtle); border-radius:6px; background:#fff; box-sizing:border-box;" />
				</div>

				<select name="fix_type" id="cs-hist-type" style="width:140px; height:36px; padding:6px 10px; font-size:12px; border:1px solid var(--cs-border-subtle); border-radius:6px; background:#fff; color:#334155;">
					<option value="all" <?php selected( $fix_type_filter, 'all' ); ?>>Fix Type</option>
					<option value="meta_title" <?php selected( $fix_type_filter, 'meta_title' ); ?>>SEO Title</option>
					<option value="meta_description" <?php selected( $fix_type_filter, 'meta_description' ); ?>>Meta Description</option>
					<option value="focus_keyword" <?php selected( $fix_type_filter, 'focus_keyword' ); ?>>Focus Keyword</option>
					<option value="image_alt_text" <?php selected( $fix_type_filter, 'image_alt_text' ); ?>>Image Alt Text</option>
				</select>

				<select name="status" id="cs-hist-status" style="width:140px; height:36px; padding:6px 10px; font-size:12px; border:1px solid var(--cs-border-subtle); border-radius:6px; background:#fff; color:#334155;">
					<option value="all" <?php selected( $status_filter, 'all' ); ?>>Status</option>
					<option value="applied" <?php selected( $status_filter, 'applied' ); ?>>Success</option>
					<option value="failed" <?php selected( $status_filter, 'failed' ); ?>>Failed</option>
					<option value="rolled_back" <?php selected( $status_filter, 'rolled_back' ); ?>>Rolled Back</option>
				</select>

				<button type="submit" class="cs-btn cs-btn-secondary cs-btn-sm" style="width:140px; height:36px; font-size:12px; padding:6px 10px; border:1px solid var(--cs-border-subtle); background:#fff; color:#334155;">Apply Filters</button>
				<?php if ( $has_active_filters ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-history' ) ); ?>" style="font-size:12px; color:#64748b; text-decoration:none; margin-left:2px; font-weight:500;">Reset Filters</a>
				<?php endif; ?>
			</form>
		</div>

		<!-- FIX HISTORY TABLE (Matching Image 1) -->
		<div style="background:#fff; border:1px solid var(--cs-border-subtle); border-radius:10px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
			<div class="cs-table-wrap" style="overflow-x:auto;">
				<table class="cs-table" id="cs-history-table" style="width:100%; border-collapse:collapse; text-align:left;">
					<thead>
						<tr style="background:#f8fafc; border-bottom:1px solid var(--cs-border-subtle); font-size:10px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.06em;">
							<th style="padding:12px 16px; width:160px;">DATE</th>
							<th style="padding:12px 16px;">URL</th>
							<th style="padding:12px 16px;">FIX TYPE</th>
							<th style="padding:12px 16px;">STATUS</th>
							<th style="padding:12px 16px;">ROLLBACK AVAILABLE</th>
							<th style="padding:12px 16px; text-align:left;">ACTION</th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $display_rows ) ) : ?>
							<tr>
								<td colspan="6" style="padding:40px 16px; text-align:center; color:#64748b; font-size:12px;"><?php echo esc_html( $has_active_filters ? 'No deployment history records match the selected filters.' : 'No deployment history yet. Approved and deployed changes will appear here.' ); ?></td>
							</tr>
						<?php endif; ?>
						<?php
						foreach ( $display_rows as $idx => $row ) :
							$id           = $row['fix_id'] ?? ( 'apply_' . $idx );
							$url          = $row['url'] ?? '';
							$fix_type_raw = strtolower( (string) ( $row['fix_type'] ?? '' ) );
							if ( 'focus_keyword' === $fix_type_raw || 'keyword' === $fix_type_raw ) {
								$fix_type_label = 'Focus Keyword';
							} elseif ( 'meta_title' === $fix_type_raw || 'title' === $fix_type_raw ) {
								$fix_type_label = 'SEO Title';
							} elseif ( 'meta_description' === $fix_type_raw || 'description' === $fix_type_raw ) {
								$fix_type_label = 'Meta Description';
							} elseif ( 'image_alt_text' === $fix_type_raw || 'image_alt' === $fix_type_raw ) {
								$fix_type_label = 'Image Alt Text';
							} else {
								$fix_type_label = ! empty( $row['fix_type'] ) ? ucwords( str_replace( '_', ' ', (string) $row['fix_type'] ) ) : 'Meta Description';
							}

							$adapter_label = ! empty( $row['adapter'] ) ? ucfirst( (string) $row['adapter'] ) : 'RankMath';
							$status        = strtolower( (string) ( $row['status'] ?? 'applied' ) );
							$date          = $row['applied_at'] ?? $row['created_at'] ?? '2026-07-30 19:58:10';

							$before = isset( $row['before_value'] ) && '' !== (string) $row['before_value'] ? (string) $row['before_value'] : ( (string) ( $row['before'] ?? '' ) );
							$after  = isset( $row['after_value'] ) && '' !== (string) $row['after_value'] ? (string) $row['after_value'] : ( (string) ( $row['after'] ?? '' ) );

							if ( '' === $before && ! empty( $row['rollback_data'] ) ) {
								$rb = is_string( $row['rollback_data'] ) ? json_decode( $row['rollback_data'], true ) : $row['rollback_data'];
								if ( is_array( $rb ) ) {
									$before = (string) ( $rb['old_value'] ?? $rb['before'] ?? '' );
								}
							}

							if ( false !== strpos( $before, '%' ) ) {
								if ( class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'replace_vars' ) ) {
									$before = \RankMath\Helper::replace_vars( $before );
								}
								$before = strtr( $before, array(
									'%sitename%'   => get_bloginfo( 'name' ),
									'%%sitename%%' => get_bloginfo( 'name' ),
									'%sitedesc%'   => get_bloginfo( 'description' ),
									'%%sitedesc%%' => get_bloginfo( 'description' ),
									'%title%'      => get_bloginfo( 'name' ),
									'%%title%%'    => get_bloginfo( 'name' ),
									'%sep%'        => '-',
									'%%sep%%'      => '-',
									'%page%'       => '',
									'%%page%%'     => '',
								) );
								$before = (string) preg_replace( '/\s+/', ' ', $before );
							}

							if ( '' === trim( $before ) ) {
								$before = 'Missing (Not set in SEO plugin)';
							}
							if ( '' === trim( $after ) ) {
								$after = 'AI Optimization suggestion deployed by CrawlSage.';
							}
							?>
						<tr class="cs-hist-row" data-id="<?php echo esc_attr( $id ); ?>" style="border-bottom:1px solid var(--cs-border-subtle); transition:background 0.15s;">
							
							<!-- DATE -->
							<td style="padding:14px 16px; vertical-align:top; font-size:12px; color:#475569; white-space:nowrap;">
								<?php echo esc_html( $date ); ?>
							</td>

							<!-- URL & FIX ID -->
							<td style="padding:14px 16px; vertical-align:top; max-width:320px;">
								<div style="font-size:12px; font-weight:600; color:#2563eb; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:280px;" title="<?php echo esc_attr( $url ); ?>">
									<?php echo esc_html( $url ); ?>
								</div>
								<div style="font-size:10px; color:#94a3b8; font-family:monospace; margin-top:2px;">
									Fix ID: <?php echo esc_html( substr( $id, 0, 18 ) ); ?>...
								</div>
							</td>

							<!-- FIX TYPE & ADAPTER -->
							<td style="padding:14px 16px; vertical-align:top;">
								<div style="font-size:12px; font-weight:600; color:#0f172a;"><?php echo esc_html( $fix_type_label ); ?></div>
								<div style="font-size:10px; color:#94a3b8; margin-top:2px;"><?php echo esc_html( $adapter_label ); ?></div>
							</td>

							<!-- STATUS -->
							<td style="padding:14px 16px; vertical-align:top;">
								<?php if ( 'rolled_back' === $status ) : ?>
									<span class="cs-badge" style="font-size:11px; padding:3px 10px; border-radius:12px; background:#eff6ff; color:#2563eb; font-weight:600; display:inline-block;">
										Rolled Back
									</span>
								<?php elseif ( 'failed' === $status ) : ?>
									<span class="cs-badge" style="font-size:11px; padding:3px 10px; border-radius:12px; background:#fef2f2; color:#dc2626; font-weight:600; display:inline-block;">
										Failed
									</span>
								<?php else : ?>
									<span class="cs-badge cs-badge-success" style="font-size:11px; padding:3px 10px; border-radius:12px; background:#dcfce7; color:#15803d; font-weight:600; display:inline-block;">
										Success
									</span>
								<?php endif; ?>
							</td>

							<!-- ROLLBACK AVAILABLE -->
							<td style="padding:14px 16px; vertical-align:top;">
								<?php if ( 'rolled_back' === $status || 'failed' === $status ) : ?>
									<span style="font-size:11px; font-weight:700; color:#94a3b8; background:#f1f5f9; padding:3px 8px; border-radius:4px; display:inline-block;">No</span>
								<?php else : ?>
									<span style="font-size:11px; font-weight:700; color:#16a34a; background:#f0fdf4; padding:3px 8px; border-radius:4px; display:inline-block;">Yes</span>
								<?php endif; ?>
							</td>

							<!-- ACTION -->
							<td style="padding:14px 16px; vertical-align:top;">
								<button type="button" class="cs-toggle-hist-detail" data-id="<?php echo esc_attr( $id ); ?>" style="background:none; border:none; cursor:pointer; font-size:12px; font-weight:600; color:#334155; padding:0; display:block; margin-bottom:6px;">
									<span id="cs-hist-arrow-<?php echo esc_attr( $id ); ?>">▸</span> Changes Detail
								</button>
								<?php if ( 'rolled_back' !== $status && 'failed' !== $status ) : ?>
									<button type="button" class="cs-btn cs-btn-secondary cs-btn-sm cs-hist-rollback-btn" data-id="<?php echo esc_attr( $id ); ?>" style="font-size:11px; padding:3px 10px; background:#fff; border:1px solid #cbd5e1; border-radius:6px; color:#334155; cursor:pointer;">
										Rollback
									</button>
								<?php endif; ?>
							</td>

						</tr>

						<!-- EXPANDABLE INLINE CHANGES DETAIL ROW (Image 1) -->
						<tr class="cs-hist-detail-row" id="cs-hist-detail-<?php echo esc_attr( $id ); ?>" style="display:none; background:#fafafa; border-bottom:1px solid var(--cs-border-subtle);">
							<td colspan="6" style="padding:16px 24px;">
								<div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:16px; font-size:12px; color:#334155; line-height:1.6; box-shadow:0 1px 3px rgba(0,0,0,0.02);">
									<div style="font-weight:700; font-size:12px; color:#0f172a; margin-bottom:8px; display:flex; align-items:center; gap:6px;">
										<?php if ( 'rolled_back' === $status ) : ?>
											<span style="color:#2563eb;">↩</span> Rollback executed — original content has been restored:
										<?php else : ?>
											<span style="color:#4f46e5;">▸</span> Detailed information about the rollout fix on this target page:
										<?php endif; ?>
									</div>

									<?php if ( 'rolled_back' === $status ) : ?>
										<!-- ROLLED BACK: Show AI value that was removed, then original restored value -->
										<div style="background:#fef2f2; border:1px solid #fee2e2; color:#dc2626; padding:8px 12px; border-radius:6px; margin-bottom:8px; word-break:break-word;">
											<strong style="text-transform:uppercase; font-size:10px; letter-spacing:0.05em; display:block; margin-bottom:2px; color:#991b1b;">❌ AI Value Removed (was deployed):</strong>
											<?php echo esc_html( $after ); ?>
										</div>

										<div style="background:#eff6ff; border:1px solid #bfdbfe; color:#1d4ed8; padding:8px 12px; border-radius:6px; margin-bottom:8px; word-break:break-word;">
											<strong style="text-transform:uppercase; font-size:10px; letter-spacing:0.05em; display:block; margin-bottom:2px; color:#1e40af;">✓ Original Value Restored (current):</strong>
											<?php echo esc_html( '' !== trim( $before ) ? $before : 'Missing (Not set in SEO plugin)' ); ?>
										</div>
									<?php else : ?>
										<!-- APPLIED: Show original before and AI deployed after -->
										<div style="background:#fef2f2; border:1px solid #fee2e2; color:#dc2626; padding:8px 12px; border-radius:6px; margin-bottom:8px; word-break:break-word;">
											<strong style="text-transform:uppercase; font-size:10px; letter-spacing:0.05em; display:block; margin-bottom:2px; color:#991b1b;">Before (Previous value):</strong>
											<?php echo esc_html( $before ); ?>
										</div>

										<div style="background:#f0fdf4; border:1px solid #dcfce7; color:#16a34a; padding:8px 12px; border-radius:6px; margin-bottom:12px; word-break:break-word;">
											<strong style="text-transform:uppercase; font-size:10px; letter-spacing:0.05em; display:block; margin-bottom:2px; color:#166534;">After (AI Optimization Deployed):</strong>
											<?php echo esc_html( $after ); ?>
										</div>

										<?php if ( 'rolled_back' !== $status && 'failed' !== $status ) : ?>
											<div style="display:flex; justify-content:flex-end;">
												<button type="button" class="cs-btn cs-btn-secondary cs-btn-sm cs-hist-rollback-btn" data-id="<?php echo esc_attr( $id ); ?>" style="font-size:11px; padding:5px 14px; background:#fff; border:1px solid #cbd5e1; border-radius:6px; color:#334155; font-weight:600; cursor:pointer;">
													Rollback
												</button>
											</div>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- UNIFIED PAGINATION FOOTER -->
		<div class="crawlsage-pagination-wrap" style="display:flex; justify-content:space-between; align-items:center; padding:10px 20px; background:#fff; border-top:1px solid var(--cs-border-subtle); border-radius:0 0 10px 10px;">
			<div style="display:flex; align-items:center; gap:8px; font-size:11px; color:#64748b;">
				Showing <strong style="color:#0f172a;" id="cs-hist-start-num">1</strong>–<strong style="color:#0f172a;" id="cs-hist-end-num">20</strong> of <strong style="color:#0f172a;" id="cs-hist-total-num"><?php echo count( $display_rows ); ?></strong>
				&nbsp;&nbsp;|&nbsp;&nbsp;
				<span>Show</span>
				<select id="cs-hist-page-size" style="padding:2px 5px; font-size:11px; border:1px solid #cbd5e1; border-radius:5px; background:#fff; color:#0f172a; cursor:pointer;">
					<option value="10">10</option>
					<option value="20" selected>20</option>
					<option value="50">50</option>
					<option value="100">100</option>
				</select>
			</div>
			<div id="cs-hist-pagination-controls" style="display:flex; align-items:center; gap:3px;"></div>
		</div>
	</div>

	<!-- LAYER 6: FOOTER STATUS BAR INSIDE APP SHELL -->
	<div class="crawlsage-footer-status" style="background:#fff; border-top:1px solid var(--cs-border-subtle); padding:12px 20px; display:flex; align-items:center; justify-content:space-between; font-size:12px; color:#64748b; border-radius:0 0 10px 10px;">
		<div>Thank you for using <strong>CrawlSage AI SEO Engineer</strong>.</div>
		<div>Version <?php echo esc_html( CRAWLSAGE_VERSION ); ?></div>
	</div>
</div>
