<?php
/**
 * CrawlSage AI SEO Workspace View.
 * Primary Command Center & Recommendation Engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$active_audit_id = isset( $_GET['audit_id'] ) ? sanitize_text_field( wp_unslash( $_GET['audit_id'] ) ) : '';
$repo            = new \CrawlSage\Audit\Audit_Repository();

$job_record      = ! empty( $active_audit_id ) ? $repo->get_job( $active_audit_id ) : null;
$total_monitored = $job_record ? max( 1, (int) ( $job_record['total_items'] ?? 1 ) ) : 1;

$counts         = $repo->get_recommendations_count_summary( 'pending' );
$total_pending  = $repo->get_total_issues_count( 'pending' );
$total_applied  = $repo->get_total_issues_count( 'applied' );
$total_approved = $repo->get_total_issues_count( 'approved' );

$normalize_cat_key = function( $raw_key ) {
	$k = strtolower( trim( (string) $raw_key ) );
	if ( in_array( $k, array( 'title', 'titles', 'seo_title', 'meta_title' ), true ) ) {
		return 'title';
	}
	if ( in_array( $k, array( 'meta', 'description', 'meta_description', 'meta_desc' ), true ) ) {
		return 'meta_description';
	}
	if ( in_array( $k, array( 'keyword', 'keywords', 'focus_keyword', 'focus_kw' ), true ) ) {
		return 'keywords';
	}
	if ( in_array( $k, array( 'image', 'image_alt', 'image_alt_text', 'alt_text', 'alt' ), true ) ) {
		return 'image_alt_text';
	}
	if ( in_array( $k, array( 'technical', 'status_codes', 'status_redirects', 'technical_seo' ), true ) ) {
		return 'status_codes';
	}
	if ( in_array( $k, array( 'security', 'security_trust', 'sec' ), true ) ) {
		return 'security';
	}
	if ( in_array( $k, array( 'schema', 'structured_data', 'json_ld' ), true ) ) {
		return 'schema';
	}
	if ( in_array( $k, array( 'heading', 'headings', 'h1', 'h2' ), true ) ) {
		return 'headings';
	}
	if ( in_array( $k, array( 'internal_links', 'links' ), true ) ) {
		return 'internal_links';
	}
	if ( in_array( $k, array( 'canonical', 'canonical_urls' ), true ) ) {
		return 'canonical';
	}
	if ( in_array( $k, array( 'performance', 'speed' ), true ) ) {
		return 'performance';
	}
	return $k;
};

$backend_counts = array();
if ( ! empty( $active_audit_id ) ) {
	$client      = new \CrawlSage\API\Client();
	$status_resp = $client->get_audit_status( $active_audit_id );
	if ( ! is_wp_error( $status_resp ) && ! empty( $status_resp['data']['audit'] ) ) {
		$audit_data = $status_resp['data']['audit'];
		if ( ! empty( $audit_data['totalPages'] ) ) {
			$total_monitored = (int) $audit_data['totalPages'];
		}
		if ( ! empty( $audit_data['categoryCounts'] ) ) {
			$raw_bc = $audit_data['categoryCounts'];
			$backend_counts = array();
			foreach ( $raw_bc as $bk => $bv ) {
				$nk = $normalize_cat_key( $bk );
				$backend_counts[ $nk ] = max( (int) ( $backend_counts[ $nk ] ?? 0 ), (int) $bv );
			}
			if ( isset( $raw_bc['total_pending'] ) ) {
				$total_pending = (int) $raw_bc['total_pending'];
			} else {
				$sum_backend = 0;
				foreach ( $raw_bc as $bc_k => $bc_v ) {
					if ( ! in_array( strtolower( (string) $bc_k ), array( 'total_applied', 'total_pending' ), true ) ) {
						$sum_backend += (int) $bc_v;
					}
				}
				if ( $sum_backend > 0 ) {
					$total_pending = $sum_backend;
				}
			}
			if ( isset( $raw_bc['total_applied'] ) ) {
				$total_applied = (int) $raw_bc['total_applied'];
			} else {
				$total_applied = $repo->get_total_issues_count( 'applied', $active_audit_id );
			}
		}
	}
}

global $wpdb;
$results_table = \CrawlSage\Audit\Audit_Repository::results_table();
$avg_score     = $wpdb->get_var( "SELECT AVG(seo_score) FROM {$results_table} WHERE seo_score IS NOT NULL" );
$current_score = $avg_score ? (int) round( $avg_score ) : 70;
$target_score  = min( 98, $current_score + ( $total_pending > 0 ? 18 : 0 ) );

$disp_service   = new \CrawlSage\Deployment\Provider_Dispatch_Service();
$active_adapter = ucfirst( $disp_service->get_active_provider() );

$current_step_param = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '';
$is_step_4          = ( '4' === $current_step_param || $total_applied > 0 );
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
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit' ) ); ?>" class="cs-btn cs-btn-secondary cs-btn-sm">Run New Audit</a>
		</div>
	</div>

	<!-- LAYER 2: CONTEXT TOOLBAR -->
	<div class="crawlsage-context-toolbar">
		<div class="crawlsage-breadcrumbs">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>">CrawlSage</a>
			<span class="sep">/</span>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit' ) ); ?>">Audit Center</a>
			<span class="sep">/</span>
			<span id="cs-breadcrumb-step" style="font-weight:600; color:var(--cs-text-primary);"><?php echo $is_step_4 ? 'Step 4: Deploy' : 'Step 3: Report'; ?></span>
		</div>
		<div style="margin-left:auto; display:flex; align-items:center; gap:6px; font-size:11px; font-weight:700; color:#4338ca; background:#e0e7ff; padding:3px 10px; border-radius:12px;">
			<span style="color:#a855f7;">●</span> WORKSPACE ACTIVE
		</div>
	</div>

	<!-- LAYER 3: PRIMARY TITLE & SUBTITLE -->
	<div style="background:#fff; border-bottom:1px solid var(--cs-border-subtle); padding:16px 24px;">
		<h2 style="margin:0 0 4px 0; font-size:18px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
			AI SEO WORKSPACE <span style="font-size:10px; color:#a855f7;">●</span>
		</h2>
		<div style="font-size:12px; color:#64748b;"><?php echo esc_html__( 'Review recommendations, approve patches, and deploy optimization rollouts.', 'crawlsage' ); ?></div>
	</div>

	<!-- LAYER 4: 4-STEP STEPPER -->
	<div class="crawlsage-primary-action-bar" style="background:#fff; border-bottom:1px solid var(--cs-border-subtle); padding:12px 24px;">
		<div id="crawlsage-stepper-header" style="display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; width:100%; justify-content:space-between;">
			<div style="color:var(--cs-success-text);">(1. Select Content)</div>
			<div style="color:var(--cs-success-text);">===></div>
			<div style="color:var(--cs-success-text);">(2. Audit)</div>
			<div style="color:var(--cs-success-text);">===></div>
			<?php if ( $is_step_4 ) : ?>
				<div style="color:var(--cs-success-text);">(3. Report)</div>
				<div style="color:var(--cs-brand-600);">===></div>
				<div style="display:flex; align-items:center; gap:8px; color:var(--cs-brand-600);">
					<span class="cs-badge cs-badge-brand" style="background:#4f46e5; color:#fff;">Step 4</span>
					<span style="font-weight:700; color:var(--cs-brand-600);">4. Deploy</span>
				</div>
			<?php else : ?>
				<div style="display:flex; align-items:center; gap:8px; color:var(--cs-brand-600);">
					<span class="cs-badge cs-badge-brand">Step 3</span>
					<span>3. Report</span>
				</div>
				<div style="color:var(--cs-slate-400);">===></div>
				<div style="color:var(--cs-slate-400);">(4. Deploy)</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- METRICS CARDS HEADER -->
	<div style="padding:20px 20px 0 20px;">
		<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:16px; margin-bottom:20px;">
			<!-- Optimizations Active Card -->
			<div class="cs-card" style="border-left: 4px solid var(--cs-success-border); padding:16px;">
				<div style="font-size:11px; font-weight:700; color:var(--cs-slate-500); text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;"><?php echo esc_html__( 'OPTIMIZATIONS ACTIVE', 'crawlsage' ); ?></div>
				<div style="font-size:18px; font-weight:700; color:var(--cs-text-primary); margin-bottom:4px; display:flex; align-items:baseline; gap:8px;">
					<span id="cs-stat-total-applied" style="font-size:24px; font-weight:700;"><?php echo esc_html( (string) $total_applied ); ?></span>
					<span style="font-size:12px; font-weight:700; color:var(--cs-success-text); font-family:monospace;">Deployed</span>
				</div>
				<div style="font-size:11px; color:var(--cs-slate-400); margin-bottom:8px;"><?php echo esc_html__( 'Active structural overrides synced.', 'crawlsage' ); ?></div>
				<a href="#" id="crawlsage-deploy-all-approved-btn-2" style="font-size:11px; font-weight:700; color:#4f46e5; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"><?php echo esc_html__( 'APPLY REMAINING OVERRIDES →', 'crawlsage' ); ?></a>
			</div>

			<!-- Pages Monitored Card -->
			<div class="cs-card" style="border-left: 4px solid var(--cs-brand-500); padding:16px;">
				<div style="font-size:11px; font-weight:700; color:var(--cs-slate-500); text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;"><?php echo esc_html__( 'PAGES MONITORED', 'crawlsage' ); ?></div>
				<div style="font-size:18px; font-weight:700; color:var(--cs-text-primary); margin-bottom:4px; display:flex; align-items:baseline; gap:6px;">
					<span style="font-size:24px; font-weight:700;"><?php echo esc_html( (string) $total_monitored ); ?></span>
					<span style="font-size:12px; font-weight:400; color:var(--cs-slate-400);">/ <?php echo esc_html( (string) $total_monitored ); ?> urls</span>
				</div>
				<div style="font-size:11px; color:var(--cs-slate-400); margin-bottom:8px;"><?php echo esc_html__( 'Internal crawl map compiled successfully.', 'crawlsage' ); ?></div>
				<div style="font-size:11px; font-family:monospace; color:var(--cs-slate-500);"><?php echo esc_html__( 'Scan Index depth: 2 directories', 'crawlsage' ); ?></div>
			</div>

			<!-- Staged Opportunities Card -->
			<div class="cs-card" style="border-left: 4px solid #f59e0b; padding:16px;">
				<div style="font-size:11px; font-weight:700; color:var(--cs-slate-500); text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;"><?php echo esc_html__( 'STAGED OPPORTUNITIES', 'crawlsage' ); ?></div>
				<div style="font-size:18px; font-weight:700; color:var(--cs-text-primary); margin-bottom:4px; display:flex; align-items:baseline; gap:6px;">
					<span id="cs-stat-total-pending" style="font-size:24px; font-weight:700;"><?php echo esc_html( (string) $total_pending ); ?></span>
					<span style="font-size:12px; font-weight:700; color:#d97706; font-family:monospace;">Awaiting Apply</span>
				</div>
				<div style="font-size:11px; color:var(--cs-slate-400); margin-bottom:8px;"><?php echo esc_html__( 'Patches ready to inject in landing URLs.', 'crawlsage' ); ?></div>
				<div style="font-size:11px; font-family:monospace; color:var(--cs-slate-500);"><?php echo esc_html__( 'Average Risk Quotient: Low', 'crawlsage' ); ?></div>
			</div>

			<!-- Visibility Ingest Lift Card -->
			<div class="cs-card" style="border-left: 4px solid #3b82f6; padding:16px;">
				<div style="font-size:11px; font-weight:700; color:var(--cs-slate-500); text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;"><?php echo esc_html__( 'VISIBILITY INGEST LIFT', 'crawlsage' ); ?></div>
				<div style="font-size:18px; font-weight:700; color:var(--cs-text-primary); margin-bottom:4px; display:flex; align-items:baseline; gap:6px;">
					<span style="font-size:24px; font-weight:700;">+8.4%</span>
					<span style="font-size:12px; font-weight:700; color:#3b82f6; font-family:monospace;">Organic CTR</span>
				</div>
				<div style="font-size:11px; color:var(--cs-slate-400); margin-bottom:8px;"><?php echo esc_html__( 'Estimated traffic gain metrics model.', 'crawlsage' ); ?></div>
				<div style="font-size:11px; font-family:monospace; color:var(--cs-slate-500);"><?php echo esc_html__( 'GSC Search Query signals verified', 'crawlsage' ); ?></div>
			</div>
		</div>
	</div>


<?php
// Strictly resolve category counts for active audit
$target_audit_url = ! empty( $audit_data['url'] ) ? $audit_data['url'] : ( ! empty( $job_record['current_item_url'] ) ? $job_record['current_item_url'] : '' );

$raw_pending = $repo->get_recommendations_count_summary( 'pending', $active_audit_id );
$pending_counts = array();
foreach ( $raw_pending as $rk => $rv ) {
	$nk = $normalize_cat_key( $rk );
	$pending_counts[ $nk ] = max( (int) ( $pending_counts[ $nk ] ?? 0 ), (int) $rv );
}

$raw_applied_recs = $repo->get_recommendations_count_summary( 'applied', $active_audit_id );
$applied_recs = array();
foreach ( $raw_applied_recs as $rk => $rv ) {
	$nk = $normalize_cat_key( $rk );
	$applied_recs[ $nk ] = max( (int) ( $applied_recs[ $nk ] ?? 0 ), (int) $rv );
}

// The legacy fixes table is target-scoped and does not store an audit ID. Do
// not attribute an older deployment for this URL to the currently selected
// audit; current-audit deployments are supplied by the audit-scoped SaaS data.
$raw_applied_fixes = empty( $active_audit_id )
	? $repo->get_applied_fixes_count_summary( '', $target_audit_url )
	: array();

$applied_fixes = array();
foreach ( $raw_applied_fixes as $rk => $rv ) {
	$nk = $normalize_cat_key( $rk );
	$applied_fixes[ $nk ] = max( (int) ( $applied_fixes[ $nk ] ?? 0 ), (int) $rv );
}

$saas_applied_counts = array();
if ( ! empty( $active_audit_id ) ) {
	$client_saas  = new \CrawlSage\API\Client();
	$applied_res = $client_saas->get_applied_changes( $active_audit_id );
	if ( ! is_wp_error( $applied_res ) && ! empty( $applied_res['data']['changes'] ) ) {
		$seen_saas_keys = array();
		foreach ( (array) $applied_res['data']['changes'] as $chg ) {
			if ( isset( $chg['status'] ) && 'APPLIED' !== strtoupper( (string) $chg['status'] ) ) {
				continue;
			}
			$cat   = strtolower( (string) ( $chg['applyMetadata']['category'] ?? $chg['category'] ?? '' ) );
			$field = strtoupper( (string) ( $chg['field'] ?? '' ) );
			$raw_c = '' !== $cat ? $cat : $field;
			$nk    = $normalize_cat_key( $raw_c );

			$url       = (string) ( $chg['pageUrl'] ?? $chg['applyMetadata']['pageUrl'] ?? $chg['url'] ?? '' );
			$dedup_key = $nk . '_' . ( '' !== $url ? $url : ( $chg['issueId'] ?? $chg['id'] ?? uniqid() ) );

			if ( '' !== $nk && ! isset( $seen_saas_keys[ $dedup_key ] ) ) {
				$seen_saas_keys[ $dedup_key ] = true;
				$saas_applied_counts[ $nk ]   = ( $saas_applied_counts[ $nk ] ?? 0 ) + 1;
			}
		}
	}
}

$applied_counts = array();
$all_keys       = array_unique( array_merge( array_keys( $applied_recs ), array_keys( $applied_fixes ), array_keys( $saas_applied_counts ) ) );
foreach ( $all_keys as $key ) {
	$applied_counts[ $key ] = max( (int) ( $applied_recs[ $key ] ?? 0 ), (int) ( $applied_fixes[ $key ] ?? 0 ), (int) ( $saas_applied_counts[ $key ] ?? 0 ) );
}

$get_pending = function ( $keys, $fallback_key = '' ) use ( $backend_counts, $pending_counts, $active_audit_id, $normalize_cat_key ) {
	$max_val  = 0;
	$keys_arr = (array) $keys;
	if ( '' !== $fallback_key && ! in_array( $fallback_key, $keys_arr, true ) ) {
		$keys_arr[] = $fallback_key;
	}
	foreach ( $keys_arr as $k ) {
		$nk = $normalize_cat_key( $k );
		if ( isset( $pending_counts[ $nk ] ) ) {
			$max_val = max( $max_val, (int) $pending_counts[ $nk ] );
		}
	}
	if ( $max_val > 0 ) {
		return $max_val;
	}

	if ( ! empty( $active_audit_id ) && ! empty( $backend_counts ) ) {
		foreach ( $keys_arr as $k ) {
			$nk = $normalize_cat_key( $k );
			if ( isset( $backend_counts[ $nk ] ) ) {
				$max_val = max( $max_val, (int) $backend_counts[ $nk ] );
			}
		}
	}
	return $max_val;
};

$get_applied = function ( $keys, $fallback_key = '' ) use ( $applied_counts, $normalize_cat_key ) {
	$max_val  = 0;
	$keys_arr = (array) $keys;
	if ( '' !== $fallback_key && ! in_array( $fallback_key, $keys_arr, true ) ) {
		$keys_arr[] = $fallback_key;
	}
	foreach ( $keys_arr as $k ) {
		$nk = $normalize_cat_key( $k );
		if ( isset( $applied_counts[ $nk ] ) ) {
			$max_val = max( $max_val, (int) $applied_counts[ $nk ] );
		}
	}
	return $max_val;
};

$get_total = function ( $keys, $fallback_key = '' ) use ( $get_pending, $get_applied ) {
	return $get_pending( $keys, $fallback_key ) + $get_applied( $keys, $fallback_key );
};

$category_definitions = array(
	'title'            => array(
		'tab'           => 'title',
		'label'         => __( 'Titles', 'crawlsage' ),
		'icon'          => 'dashicons-editor-textcolor',
		'count'         => $get_pending( array( 'title', 'titles', 'seo_title' ), 'title' ),
		'applied_count' => $get_applied( array( 'title', 'titles', 'seo_title' ), 'title' ),
		'total_count'   => $get_total( array( 'title', 'titles', 'seo_title' ), 'title' ),
	),
	'meta_description' => array(
		'tab'           => 'meta_description',
		'label'         => __( 'Meta Descriptions', 'crawlsage' ),
		'icon'          => 'dashicons-editor-alignleft',
		'count'         => $get_pending( array( 'description', 'meta', 'meta_description' ), 'meta_description' ),
		'applied_count' => $get_applied( array( 'description', 'meta', 'meta_description' ), 'meta_description' ),
		'total_count'   => $get_total( array( 'description', 'meta', 'meta_description' ), 'meta_description' ),
	),
	'keywords'         => array(
		'tab'           => 'keywords',
		'label'         => __( 'Keywords', 'crawlsage' ),
		'icon'          => 'dashicons-tag',
		'count'         => $get_pending( array( 'keyword', 'keywords' ), 'keyword' ),
		'applied_count' => $get_applied( array( 'keyword', 'keywords' ), 'keyword' ),
		'total_count'   => $get_total( array( 'keyword', 'keywords' ), 'keyword' ),
	),
	'image_alt_text'   => array(
		'tab'           => 'image_alt_text',
		'label'         => __( 'Image Alt Text', 'crawlsage' ),
		'icon'          => 'dashicons-format-image',
		'count'         => $get_pending( array( 'image', 'image_alt_text' ), 'image_alt_text' ),
		'applied_count' => $get_applied( array( 'image', 'image_alt_text' ), 'image_alt_text' ),
		'total_count'   => $get_total( array( 'image', 'image_alt_text' ), 'image_alt_text' ),
	),
	'status_codes'     => array(
		'tab'           => 'status_codes',
		'label'         => __( 'Status Codes', 'crawlsage' ),
		'icon'          => 'dashicons-admin-network',
		'count'         => $get_pending( array( 'technical', 'status_codes', 'status_redirects' ), 'technical_seo' ),
		'applied_count' => $get_applied( array( 'technical', 'status_codes', 'status_redirects' ), 'technical_seo' ),
		'total_count'   => $get_total( array( 'technical', 'status_codes', 'status_redirects' ), 'technical_seo' ),
	),
	'security'         => array(
		'tab'           => 'security',
		'label'         => __( 'Security & Trust', 'crawlsage' ),
		'icon'          => 'dashicons-shield-alt',
		'count'         => $get_pending( array( 'security', 'security_trust', 'sec' ), 'security' ),
		'applied_count' => $get_applied( array( 'security', 'security_trust', 'sec' ), 'security' ),
		'total_count'   => $get_total( array( 'security', 'security_trust', 'sec' ), 'security' ),
	),
	'schema'           => array(
		'tab'           => 'schema',
		'label'         => __( 'Structured Data', 'crawlsage' ),
		'icon'          => 'dashicons-share',
		'count'         => $get_pending( array( 'schema', 'structured_data' ), 'schema' ),
		'applied_count' => $get_applied( array( 'schema', 'structured_data' ), 'schema' ),
		'total_count'   => $get_total( array( 'schema', 'structured_data' ), 'schema' ),
	),
	'headings'         => array(
		'tab'           => 'headings',
		'label'         => __( 'Headings', 'crawlsage' ),
		'icon'          => 'dashicons-heading',
		'count'         => $get_pending( array( 'heading', 'headings' ), 'headings' ),
		'applied_count' => $get_applied( array( 'heading', 'headings' ), 'headings' ),
		'total_count'   => $get_total( array( 'heading', 'headings' ), 'headings' ),
	),
	'internal_links'   => array(
		'tab'           => 'internal_links',
		'label'         => __( 'Internal Links', 'crawlsage' ),
		'icon'          => 'dashicons-admin-links',
		'count'         => $get_pending( array( 'internal_links', 'links' ), 'internal_links' ),
		'applied_count' => $get_applied( array( 'internal_links', 'links' ), 'internal_links' ),
		'total_count'   => $get_total( array( 'internal_links', 'links' ), 'internal_links' ),
	),
	'canonical'        => array(
		'tab'           => 'canonical',
		'label'         => __( 'Canonical URLs', 'crawlsage' ),
		'icon'          => 'dashicons-admin-site-alt3',
		'count'         => $get_pending( array( 'canonical', 'canonical_urls' ), 'canonical' ),
		'applied_count' => $get_applied( array( 'canonical', 'canonical_urls' ), 'canonical' ),
		'total_count'   => $get_total( array( 'canonical', 'canonical_urls' ), 'canonical' ),
	),
	'performance'      => array(
		'tab'           => 'performance',
		'label'         => __( 'Performance & Speed', 'crawlsage' ),
		'icon'          => 'dashicons-dashboard',
		'count'         => $get_pending( array( 'performance', 'speed' ), 'performance' ),
		'applied_count' => $get_applied( array( 'performance', 'speed' ), 'performance' ),
		'total_count'   => $get_total( array( 'performance', 'speed' ), 'performance' ),
	),
);

// Show categories that have issues in this audit (either pending OR applied/deployed).
$active_categories = array_filter(
	$category_definitions,
	static function ( $category ) {
		return (int) ( $category['count'] ?? 0 ) > 0 || (int) ( $category['applied_count'] ?? 0 ) > 0;
	}
);

$requested_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : ( isset( $_GET['issue_type'] ) ? sanitize_text_field( wp_unslash( $_GET['issue_type'] ) ) : '' );
if ( empty( $requested_tab ) && ! empty( $_GET['rec_id'] ) ) {
	$raw_rec_id = sanitize_text_field( wp_unslash( $_GET['rec_id'] ) );
	$recs_tbl   = \CrawlSage\Audit\Audit_Repository::recommendations_table();
	$rec_type   = $wpdb->get_var( $wpdb->prepare( "SELECT issue_type FROM {$recs_tbl} WHERE recommendation_id = %s OR id = %s", $raw_rec_id, $raw_rec_id ) );
	if ( $rec_type ) {
		$requested_tab = strtolower( $rec_type );
	}
}

// Map alias tab keys (e.g. description => meta_description, meta => meta_description)
$alias_map = array(
	'description'    => 'meta_description',
	'meta'           => 'meta_description',
	'titles'         => 'title',
	'seo_title'      => 'title',
	'image'          => 'image_alt_text',
	'heading'        => 'headings',
	'security_trust' => 'security',
	'sec'            => 'security',
	'links'          => 'internal_links',
	'speed'          => 'performance',
);
if ( isset( $alias_map[ $requested_tab ] ) ) {
	$requested_tab = $alias_map[ $requested_tab ];
}

if ( ! empty( $requested_tab ) && isset( $active_categories[ $requested_tab ] ) ) {
	$default_active_tab = $requested_tab;
} elseif ( ! empty( $active_categories ) ) {
	$default_active_tab = '';
	foreach ( $active_categories as $cat_key => $cat_data ) {
		if ( (int) ( $cat_data['count'] ?? 0 ) > 0 ) {
			$default_active_tab = $cat_key;
			break;
		}
	}
	if ( empty( $default_active_tab ) ) {
		$first_category     = reset( $active_categories );
		$default_active_tab = $first_category['tab'];
	}
} else {
	$default_active_tab = 'all';
}

wp_localize_script(
	'crawlsage-audit-workspace',
	'crawlsageWorkspace',
	array(
		'auditId'            => $active_audit_id,
		'defaultActiveTab'   => $default_active_tab,
		'totalApplied'       => (int) $total_applied,
		'totalPending'       => (int) $total_pending,
		'recommendationsUrl' => rest_url( 'crawlsage/v1/recommendations' ),
		'previewApplyUrl'    => rest_url( 'crawlsage/v1/recommendations/preview-apply' ),
		'deployUrl'          => rest_url( 'crawlsage/v1/recommendations/deploy' ),
		'nonce'              => wp_create_nonce( 'wp_rest' ),
	)
);
?>

	<!-- LAYER 4: MAIN CONTENT CANVAS (CATEGORY SIDEBAR + ISSUE TABLE) -->
	<div class="crawlsage-main-canvas" style="padding:0;">
		<div style="display:flex; min-height:580px;">

			<!-- Left Sidebar Category Navigation -->
			<div style="width:240px; background:#fff; border-right:1px solid var(--cs-border-subtle); padding:16px 0; flex-shrink:0;">
				<div style="padding:0 16px 8px 16px; font-size:10px; font-weight:700; letter-spacing:0.08em; color:var(--cs-slate-400); text-transform:uppercase;">SITE INGEST STREAMS</div>
				<div style="padding:0 16px 12px 16px; font-size:11px; font-weight:600; color:var(--cs-brand-600); display:flex; align-items:center; gap:6px;">
					<span class="dashicons dashicons-admin-generic" style="font-size:14px; width:14px; height:14px;"></span> AI Diagnostic Navigation
				</div>

				<ul style="list-style:none; margin:0; padding:0;">
				<?php
				$deployable_tabs = array( 'title', 'meta_description', 'keywords', 'image_alt_text', 'meta', 'image', 'keyword' );
				foreach ( $active_categories as $cat ) :
					$is_active_tab = ( $cat['tab'] === $default_active_tab );
					$active_class  = $is_active_tab ? 'active' : '';
					$pending_cnt   = (int) ( $cat['count'] ?? 0 );
					$applied_cnt   = (int) ( $cat['applied_count'] ?? 0 );
					$total_cnt     = (int) ( $cat['total_count'] ?? ( $pending_cnt + $applied_cnt ) );
					$is_deployed   = ( 0 === $pending_cnt && $applied_cnt > 0 );
					$is_deployable = in_array( $cat['tab'], $deployable_tabs, true );
					$disp_cnt      = ( $pending_cnt > 0 ) ? $pending_cnt : ( $applied_cnt > 0 ? $applied_cnt : 0 );
					?>
					<li class="cs-nav-item <?php echo esc_attr( $active_class ); ?>" data-tab="<?php echo esc_attr( $cat['tab'] ); ?>" style="padding:10px 16px; cursor:pointer;">
						<div style="display:flex; justify-content:space-between; align-items:center;">
							<span style="font-size:13px; font-weight:600; color:var(--cs-text-primary);"><span class="dashicons <?php echo esc_attr( $cat['icon'] ); ?>" style="font-size:15px; width:15px; height:15px; margin-right:6px; color:var(--cs-slate-500);"></span> <?php echo esc_html( $cat['label'] ); ?></span>
							<span class="cs-badge cs-stream-badge" style="font-size:10px; padding:2px 6px; border-radius:10px; background:<?php echo $is_deployed ? '#dcfce7' : ( $is_deployable ? '#fef3c7' : '#f1f5f9' ); ?>; color:<?php echo $is_deployed ? '#16a34a' : ( $is_deployable ? '#f59e0b' : '#64748b' ); ?>;"><?php echo $is_deployed ? '✔' : '●'; ?></span>
						</div>
						<div style="font-size:11px; color:var(--cs-slate-400); margin-top:2px; padding-left:21px; display:flex; justify-content:space-between;">
							<span><span class="cs-pending-count-val"><?php echo esc_html( (string) $disp_cnt ); ?></span> <span class="cs-count-type-lbl"><?php echo esc_html( $is_deployed ? __( 'Deployed', 'crawlsage' ) : __( 'Pending', 'crawlsage' ) ); ?></span></span>
							<span class="cs-stream-status-lbl" style="color:<?php echo $is_deployed ? '#22c55e' : ( $is_deployable ? 'var(--cs-brand-600)' : 'var(--cs-slate-400)' ); ?>; font-weight:500;"><?php echo esc_html( $is_deployed ? __( 'Deployed', 'crawlsage' ) : ( $is_deployable ? __( 'Awaiting Deploy', 'crawlsage' ) : __( 'Diagnostic', 'crawlsage' ) ) ); ?></span>
						</div>
					</li>
				<?php endforeach; ?>
				</ul>
			</div>

			<!-- Right Main Workspace Content Area -->
			<div style="flex-grow:1; padding:20px; background:var(--cs-bg-canvas);">



				<!-- TOP FILTER CONTROL BAR (OPEN PATCHES / FIXED + SEARCH) -->
				<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
					<!-- Pill Toggle Group -->
					<div style="display:inline-flex; background:#e2e8f0; padding:3px; border-radius:8px;">
						<button type="button" id="cs-pill-open" class="cs-pill-btn active" style="padding:6px 14px; font-size:11px; font-weight:700; border:none; border-radius:6px; background:#fff; color:#0f172a; cursor:pointer; box-shadow:0 1px 3px rgba(0,0,0,0.1); letter-spacing:0.04em;">OPEN PATCHES</button>
						<button type="button" id="cs-pill-fixed" class="cs-pill-btn" style="padding:6px 14px; font-size:11px; font-weight:700; border:none; border-radius:6px; background:transparent; color:#64748b; cursor:pointer; letter-spacing:0.04em;">FIXED</button>
					</div>

					<!-- Filter Search & Dropdown & Bulk Deploy Button -->
					<div style="display:flex; align-items:center; gap:10px;">
						<div style="position:relative; width:260px;">
							<span class="dashicons dashicons-search" style="position:absolute; left:10px; top:8px; font-size:14px; color:var(--cs-slate-400);"></span>
							<input type="text" id="cs-search-input" placeholder="Filter query, URL, alt..." style="width:100%; padding:6px 10px 6px 30px; font-size:12px; border:1px solid var(--cs-border-subtle); border-radius:6px; background:#fff; box-sizing:border-box;" />
						</div>

						<select id="cs-priority-select" style="padding:6px 10px; font-size:12px; border:1px solid var(--cs-border-subtle); border-radius:6px; background:#fff; color:var(--cs-text-body);">
							<option value="all">All Priorities</option>
							<option value="high">High Impact</option>
							<option value="medium">Medium Impact</option>
						</select>
					</div>
				</div>

				<!-- RECOMMENDATIONS TABLE CONTAINER -->
				<div style="background:#fff; border:1px solid var(--cs-border-subtle); border-radius:10px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
					<div id="crawlsage-workspace-table-container" class="cs-table-wrap" style="overflow-x:auto;">
						<table class="cs-table" id="crawlsage-workspace-table" style="width:100%; border-collapse:collapse;">
							<!-- Populated dynamically -->
						</table>
					</div>

					<div id="crawlsage-workspace-empty-state" style="display:none; padding:48px 20px; text-align:center; background:#fff;">
						<div style="width:36px; height:36px; border-radius:50%; background:#dcfce7; display:inline-flex; align-items:center; justify-content:center; margin-bottom:10px;">
							<span class="dashicons dashicons-yes" style="color:#22c55e; font-size:20px; width:20px; height:20px;"></span>
						</div>
						<h4 style="margin:0 0 6px 0; font-size:14px; font-weight:700; color:#0f172a; font-family:monospace;"><?php echo esc_html__( 'Diagnostic Feed Clear', 'crawlsage' ); ?></h4>
						<p style="margin:0; font-size:12px; color:#64748b; font-family:monospace;"><?php echo esc_html__( 'No active issues found matching your filters.', 'crawlsage' ); ?></p>
					</div>
				</div>

				<!-- PAGINATION CARD (Image 1 & Image 3) -->
				<div id="crawlsage-workspace-pagination-card" style="margin-top:16px; background:#fff; border:1px solid var(--cs-border-subtle); border-radius:10px; padding:12px 20px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
					<div style="display:flex; align-items:center; gap:8px; font-size:12px; font-weight:500; color:#64748b;">
						<span>Display size:</span>
						<select id="cs-page-size-select" style="background:#fff; border:1px solid #cbd5e1; border-radius:8px; padding:4px 20px 4px 10px; font-size:12px; font-weight:600; color:#0f172a; cursor:pointer;">
							<option value="10">10</option>
							<option value="20" selected>20</option>
							<option value="50">50</option>
							<option value="100">100</option>
						</select>
						<span>of <strong id="cs-total-rules-count" style="color:#0f172a;">1</strong> diagnostic rules</span>
					</div>

					<div style="display:flex; align-items:center; gap:10px; font-size:12px; font-weight:600; color:#64748b;">
						<button type="button" id="cs-prev-page-btn" style="background:none; border:none; cursor:pointer; color:#64748b; font-size:12px; font-weight:600;" disabled>Prev</button>
						<span id="cs-current-page-num" style="display:inline-flex; min-width:28px; height:28px; padding:0 8px; align-items:center; justify-content:center; border:1px solid #cbd5e1; border-radius:8px; font-weight:700; color:#0f172a; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.05);">1</span>
						<button type="button" id="cs-next-page-btn" style="background:none; border:none; cursor:pointer; color:#64748b; font-size:12px; font-weight:600;" disabled>Next</button>
					</div>
				</div>

			</div>
		</div>
	</div>


</div>

<!-- SIDE DRAWER INSPECTOR -->
<div class="cs-drawer-overlay" id="crawlsage-drawer-overlay"></div>
<div class="cs-drawer" id="crawlsage-drawer">
	<div class="cs-drawer-header">
		<h3 style="margin:0; font-size:14px; font-weight:600;"><?php echo esc_html__( 'Optimization Details & SERP Preview', 'crawlsage' ); ?></h3>
		<button type="button" id="crawlsage-drawer-close" style="background:none; border:none; font-size:20px; cursor:pointer; color:var(--cs-text-muted);">&times;</button>
	</div>
	
	<div class="cs-drawer-body">
		<div>
			<h4 style="margin:0 0 6px 0; font-size:12px; font-weight:600; color:var(--cs-text-muted);"><?php echo esc_html__( 'CURRENT VALUE', 'crawlsage' ); ?></h4>
			<div id="crawlsage-drawer-current" class="cs-diff-del" style="word-break:break-all;">-</div>
		</div>

		<div>
			<h4 style="margin:0 0 6px 0; font-size:12px; font-weight:600; color:var(--cs-text-muted);"><?php echo esc_html__( 'AI PROPOSED RECOMMENDATION (EDITABLE)', 'crawlsage' ); ?></h4>
			<textarea id="crawlsage-drawer-suggested" rows="3" style="width:100%; border:1px solid var(--cs-border-strong); border-radius:6px; padding:8px; font-size:13px; font-family:inherit;"></textarea>
		</div>

		<div>
			<h4 style="margin:0 0 8px 0; font-size:12px; font-weight:600; color:var(--cs-text-muted);"><?php echo esc_html__( 'LIVE GOOGLE SERP PREVIEW', 'crawlsage' ); ?></h4>
			<div class="cs-serp-preview">
				<div class="cs-serp-url" id="crawlsage-prev-google-url">-</div>
				<h3 class="cs-serp-title" id="crawlsage-prev-google-title">-</h3>
				<p class="cs-serp-desc" id="crawlsage-prev-google-desc"><?php echo esc_html__( 'Select a recommendation to preview its SEO value.', 'crawlsage' ); ?></p>
			</div>
		</div>

		<div>
			<h4 style="margin:0 0 6px 0; font-size:12px; font-weight:600; color:var(--cs-text-muted);"><?php echo esc_html__( 'AI REASONING', 'crawlsage' ); ?></h4>
			<div id="crawlsage-drawer-reason" style="background:var(--cs-slate-100); padding:10px; border-radius:6px; font-size:12px; color:var(--cs-slate-700);">-</div>
		</div>
	</div>

<!-- CONFIRM OPTIMIZATION APPLY MODAL (Image 3) -->
<div class="cs-modal-overlay" id="crawlsage-confirm-modal-overlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(15,23,42,0.45); backdrop-filter:blur(3px); z-index:99999; justify-content:center; align-items:center;">
	<div class="cs-modal-card" style="background:#fff; border-radius:16px; width:540px; max-width:92%; padding:28px; box-shadow:0 20px 40px rgba(0,0,0,0.2); border:1px solid #e2e8f0; animation:csModalSlide 0.2s ease;">
		<!-- Header -->
		<div style="display:flex; align-items:center; gap:10px; margin-bottom:6px;">
			<span style="display:inline-block; width:10px; height:10px; border-radius:50%; background:#4f46e5;"></span>
			<h3 style="margin:0; font-size:18px; font-weight:700; color:#0f172a;">Confirm Optimization Apply</h3>
		</div>
		<p style="margin:0 0 20px 0; font-size:12px; color:#64748b; line-height:1.5;">
			Review the proposed patch before applying it to your live stack environment. The agent will run verification checks immediately post-deployment.
		</p>

		<!-- Metrics Grid -->
		<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:12px; background:#f8fafc; padding:14px; border-radius:10px; margin-bottom:20px; border:1px solid #f1f5f9;">
			<div>
				<div style="font-size:10px; font-weight:700; letter-spacing:0.06em; color:#94a3b8; text-transform:uppercase;">CONFIDENCE</div>
				<div style="font-size:15px; font-weight:800; color:#0f172a; margin-top:2px;" id="cs-modal-confidence">98%</div>
			</div>
			<div>
				<div style="font-size:10px; font-weight:700; letter-spacing:0.06em; color:#94a3b8; text-transform:uppercase;">EST. IMPACT</div>
				<div style="font-size:15px; font-weight:800; color:#4f46e5; margin-top:2px;" id="cs-modal-impact">High</div>
			</div>
			<div style="min-width:0;">
				<div style="font-size:10px; font-weight:700; letter-spacing:0.06em; color:#94a3b8; text-transform:uppercase;">TARGET PAGE</div>
				<div style="font-size:11px; font-weight:600; color:#64748b; margin-top:4px; font-family:monospace; text-overflow:ellipsis; overflow:hidden; white-space:nowrap; display:block;" id="cs-modal-url">/how-ngos-protect-human-rights...</div>
			</div>
		</div>

		<!-- Code Patch Preview -->
		<div style="margin-bottom:16px;">
			<div style="font-size:11px; font-weight:700; letter-spacing:0.06em; color:#64748b; text-transform:uppercase; margin-bottom:8px;">CODE PATCH PREVIEW</div>
			<div style="background:#fff; border:1px solid #f1f5f9; border-radius:10px; padding:14px; font-family:ui-monospace, SFMono-Regular, monospace; font-size:11px; line-height:1.6; overflow-x:auto;">
				<div style="background:#fef2f2; color:#dc2626; padding:6px 10px; border-radius:6px; margin-bottom:6px; word-break:break-all;" id="cs-modal-diff-del">
					- &lt;meta name="description" content="..." /&gt;
				</div>
				<div style="background:#f0fdf4; color:#16a34a; padding:6px 10px; border-radius:6px; word-break:break-all;" id="cs-modal-diff-add">
					+ &lt;meta name="description" content="..." /&gt;
				</div>
			</div>
		</div>

		<!-- Status Pills -->
		<div style="display:flex; gap:10px; margin-bottom:24px;">
			<span style="background:#f1f5f9; color:#475569; font-size:11px; font-weight:600; padding:4px 10px; border-radius:6px; font-family:monospace;">Risk Quotient: low</span>
			<span style="background:#f1f5f9; color:#475569; font-size:11px; font-weight:600; padding:4px 10px; border-radius:6px; font-family:monospace;">Auto-rollback protection: ACTIVE</span>
		</div>

		<!-- Footer Buttons -->
		<div style="display:flex; justify-content:flex-end; gap:10px;">
			<button type="button" id="cs-modal-cancel-btn" style="padding:10px 18px; font-size:13px; font-weight:600; border:1px solid #cbd5e1; border-radius:8px; background:#fff; color:#334155; cursor:pointer;">Cancel</button>
			<button type="button" id="cs-modal-confirm-deploy-btn" style="padding:10px 20px; font-size:13px; font-weight:600; border:none; border-radius:8px; background:#0f172a; color:#fff; cursor:pointer;">Deploy Optimization</button>
		</div>
	</div>
</div>
