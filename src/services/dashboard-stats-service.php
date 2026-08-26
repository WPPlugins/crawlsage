<?php
/**
 * Dashboard Statistics Service.
 * Provides real-time dynamic calculations for the CrawlSage AI SEO Dashboard.
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class Dashboard_Stats_Service {


	/**
	 * Calculate and compile all dynamic statistics for the plugin dashboard.
	 *
	 * @return array
	 */
	public static function get_stats(): array {
		global $wpdb;

		// 1. Connection & Discovered Content
		$connected         = \CrawlSage\Shared\Connection_State::is_connected();
		$last_discovery_at = sanitize_text_field( (string) get_option( 'crawlsage_last_url_discovery_at', '' ) );

		// The CrawlSage backend is the source of truth when the site is connected.
		// Keep the local projection as a graceful fallback for offline/local audits.
		if ( $connected ) {
			$remote_dashboard = ( new \CrawlSage\API\Client() )->get_website_dashboard();
			if ( is_wp_error( $remote_dashboard ) ) {
				\CrawlSage\Shared\Logger::log( 'dashboard_remote_fetch', 'Remote fetch WP_Error: ' . $remote_dashboard->get_error_message() . ' | Code: ' . $remote_dashboard->get_error_code(), array(), \CrawlSage\Shared\Logger::LEVEL_ERROR );
			} elseif ( is_array( $remote_dashboard ) ) {
				$remote_data = isset( $remote_dashboard['data'] ) && is_array( $remote_dashboard['data'] )
					? $remote_dashboard['data']
					: $remote_dashboard;
				if ( ! empty( $remote_data['website'] ) || isset( $remote_data['recommendations'] ) ) {
					return self::normalize_remote_stats( $remote_data, $last_discovery_at );
				}
				\CrawlSage\Shared\Logger::log( 'dashboard_remote_fetch', 'Remote data missing website/recommendations keys. Keys: ' . implode( ', ', array_keys( $remote_data ) ), array(), \CrawlSage\Shared\Logger::LEVEL_DEBUG );
			} else {
				\CrawlSage\Shared\Logger::log( 'dashboard_remote_fetch', 'Remote dashboard returned unexpected type: ' . gettype( $remote_dashboard ), array(), \CrawlSage\Shared\Logger::LEVEL_DEBUG );
			}
		}

		$stats_helper     = new \CrawlSage\Discovery\Discovery_Statistics();
		$discovery_stats  = $stats_helper->get_categories_stats();
		$total_discovered = 0;
		foreach ( $discovery_stats as $stat ) {
			$total_discovered += (int) ( $stat['count'] ?? 0 );
		}

		// 2. Credits Validation
		$validator             = new \CrawlSage\Audit\Credit_Validation();
		$credits               = $connected ? $validator->get_remaining_credits( true ) : 0;
		$estimated_audits_left = max( 0, (int) floor( $credits / 2 ) );

		// 3. Repositories
		$audit_repo = new \CrawlSage\Audit\Audit_Repository();
		$audit_logs = $audit_repo->get_history( 10 );

		// 4. Issue & Recommendation Counts
		$pending_count  = $audit_repo->get_total_issues_count( 'pending' );
		$approved_count = $audit_repo->get_total_issues_count( 'approved' );
		$applied_count  = $audit_repo->get_total_issues_count( 'applied' );
		$total_issues   = $pending_count + $approved_count + $applied_count;

		// 5. Calculate Average SEO Health Score
		$results_table  = \CrawlSage\Audit\Audit_Repository::results_table();
		$avg_score      = $wpdb->get_var( "SELECT AVG(seo_score) FROM {$results_table} WHERE seo_score IS NOT NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$health_score   = null !== $avg_score ? (int) round( (float) $avg_score ) : 0;
		$target_score   = $health_score;
		$projected_gain = 0;

		// 6. Environment & Adapter
		$site_domain     = wp_parse_url( home_url(), PHP_URL_HOST ) ?: get_bloginfo( 'name' );
		$last_audit_time = ! empty( $audit_logs ) ? $audit_logs[0]['created_at'] : ( ! empty( $last_discovery_at ) ? $last_discovery_at : 'Never' );

		$disp_service   = new \CrawlSage\Deployment\Provider_Dispatch_Service();
		$active_adapter = ucfirst( $disp_service->get_active_provider() );

		// 7. Query actionable local recommendations only.
		$recs_table    = \CrawlSage\Audit\Audit_Repository::recommendations_table();
		$raw_unapplied = $wpdb->get_results(
			"SELECT id, recommendation_id, job_id, content_type, content_id,
				issue_type, severity, confidence_score, status, created_at
			 FROM {$recs_table}
			 WHERE status IN ('pending', 'approved')
			 ORDER BY id DESC
			 LIMIT 10", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		$issue_title_map = array(
			'title'                   => 'SEO Title Tag Optimization',
			'title_length'            => 'Title tag length',
			'meta_description'        => 'Missing Meta Description Tag',
			'meta_description_length' => 'Meta description length',
			'meta'                    => 'Meta Description Tag Optimization',
			'image_alt_text'          => 'Missing Image Alt Attribute',
			'image'                   => 'Unoptimized Image Asset',
			'headings'                => 'Heading H1/H2 Structure Optimization',
			'h1_multiple'             => 'Avoid multiple H1 tags',
			'heading'                 => 'Heading Hierarchy Optimization',
			'structured_data_present' => 'Structured Data Detected',
			'schema'                  => 'Structured Data Schema Injected',
			'internal_links'          => 'Orphaned Page / Internal Link Repair',
			'canonical'               => 'Canonical URL Verification',
		);

		$latest_audit_id = ! empty( $audit_logs[0]['job_id'] ) ? $audit_logs[0]['job_id'] : '';

		$unapplied_recs = array();
		if ( ! empty( $raw_unapplied ) && is_array( $raw_unapplied ) ) {
			foreach ( $raw_unapplied as $r ) {
				$target_url = '/';
				if ( ! empty( $r['content_id'] ) ) {
					$permalink = get_permalink( (int) $r['content_id'] );
					if ( $permalink ) {
						$target_url = wp_make_link_relative( $permalink );
					}
				}

				$issue_key = strtolower( (string) ( $r['issue_type'] ?? 'title' ) );
				$raw_title = (string) ( $r['title'] ?? '' );
				$title     = ! empty( $raw_title ) ? $raw_title : ( $issue_title_map[ $issue_key ] ?? ucfirst( str_replace( '_', ' ', $issue_key ) ) );

				if ( false !== strpos( strtolower( $title ), 'https' ) || false !== strpos( $issue_key, 'https' ) ) {
					// Keep all recommendations including HTTPS checks to match web app totals
				}

				$severity = strtolower( (string) ( $r['severity'] ?? 'medium' ) );
				if ( 'medium' === $severity ) {
					$severity = 'warning';
				}

				$conf = isset( $r['confidence_score'] ) && (int) $r['confidence_score'] > 0 ? (int) $r['confidence_score'] : 90;

				$unapplied_recs[] = array(
					'id'               => $r['recommendation_id'] ?? $r['id'],
					'audit_id'         => $r['job_id'] ?? $r['audit_id'] ?? $latest_audit_id,
					'issue_type'       => $issue_key,
					'title'            => $title,
					'severity'         => $severity,
					'target_url'       => $target_url,
					'confidence_score' => $conf,
					'status'           => $r['status'] ?? 'pending',
				);
			}
		}

		// Sort non-deployed recommendations by Priority: Actionable SEO Content fixes first, then technical checks
		if ( ! empty( $unapplied_recs ) ) {
			usort(
				$unapplied_recs,
				function ( $a, $b ) {
					$actionable_keys = array( 'title', 'title_length', 'meta_description', 'meta_description_length', 'meta', 'headings', 'h1_multiple', 'heading', 'schema', 'structured_data_present', 'image_alt_text', 'image' );
					$type_a          = strtolower( (string) ( $a['issue_type'] ?? '' ) );
					$type_b          = strtolower( (string) ( $b['issue_type'] ?? '' ) );
					$is_act_a        = in_array( $type_a, $actionable_keys, true ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'title' ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'meta' ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'h1' ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'schema' ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'structured data' );
					$is_act_b        = in_array( $type_b, $actionable_keys, true ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'title' ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'meta' ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'h1' ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'schema' ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'structured data' );

					if ( $is_act_a && ! $is_act_b ) {
						return -1;
					}
					if ( ! $is_act_a && $is_act_b ) {
						return 1;
					}

					$weights = array(
						'critical' => 4,
						'high'     => 3,
						'warning'  => 2,
						'medium'   => 2,
						'low'      => 1,
					);
					$w_a     = $weights[ strtolower( $a['severity'] ?? 'warning' ) ] ?? 2;
					$w_b     = $weights[ strtolower( $b['severity'] ?? 'warning' ) ] ?? 2;
					return $w_b <=> $w_a;
				}
			);
		}

		$count_by_keywords = function ( array $recs, array $keywords ): int {
			$count = 0;
			foreach ( $recs as $r ) {
				$title = strtolower( (string) ( $r['title'] ?? $r['issue_type'] ?? '' ) );
				$type  = strtolower( (string) ( $r['issue_type'] ?? '' ) );
				foreach ( $keywords as $kw ) {
					if ( false !== strpos( $title, $kw ) || false !== strpos( $type, $kw ) ) {
						++$count;
						break;
					}
				}
			}
			return $count;
		};

		// 8. Dynamic impact counters from exact issue types across all statuses.
		$impact_rows   = $wpdb->get_results(
			"SELECT issue_type, COUNT(id) AS count_value
			 FROM {$recs_table}
			 WHERE status IN ('pending', 'applied', 'approved')
			 GROUP BY issue_type", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		$impact_counts = array();
		foreach ( is_array( $impact_rows ) ? $impact_rows : array() as $impact_row ) {
			$impact_counts[ (string) $impact_row['issue_type'] ] = (int) $impact_row['count_value'];
		}

		$title_tags_cnt = max(
			$count_by_keywords( $unapplied_recs, array( 'title tag', 'title length', 'page title', 'title' ) ),
			(int) ( ( $impact_counts['title'] ?? 0 ) + ( $impact_counts['meta_title'] ?? 0 ) + ( $impact_counts['title_length'] ?? 0 ) )
		);

		$meta_descriptions_cnt = max(
			$count_by_keywords( $unapplied_recs, array( 'meta description', 'meta desc', 'meta', 'description' ) ),
			(int) ( ( $impact_counts['meta_description'] ?? 0 ) + ( $impact_counts['meta'] ?? 0 ) + ( $impact_counts['description'] ?? 0 ) + ( $impact_counts['meta_description_length'] ?? 0 ) )
		);

		$keyword_cnt = max(
			$count_by_keywords( $unapplied_recs, array( 'keyword', 'focus keyword', 'h1', 'heading' ) ),
			(int) ( ( $impact_counts['focus_keyword'] ?? 0 ) + ( $impact_counts['keyword'] ?? 0 ) + ( $impact_counts['heading'] ?? 0 ) + ( $impact_counts['headings'] ?? 0 ) + ( $impact_counts['h1_multiple'] ?? 0 ) )
		);

		$alt_text_cnt = max(
			$count_by_keywords( $unapplied_recs, array( 'alt text', 'image alt', 'alt attribute', 'alt tag' ) ),
			(int) ( ( $impact_counts['image_alt_text'] ?? 0 ) + ( $impact_counts['image_alt'] ?? 0 ) )
		);

		$schema_cnt = max(
			$count_by_keywords( $unapplied_recs, array( 'schema', 'structured data', 'json-ld', 'jsonld' ) ),
			(int) ( ( $impact_counts['schema'] ?? 0 ) + ( $impact_counts['structured_data'] ?? 0 ) + ( $impact_counts['structured_data_present'] ?? 0 ) )
		);

		$internal_links_cnt = max(
			$count_by_keywords( $unapplied_recs, array( 'internal link', 'orphan link', 'broken link' ) ),
			(int) ( ( $impact_counts['internal_links'] ?? 0 ) + ( $impact_counts['internal_link'] ?? 0 ) + ( $impact_counts['link'] ?? 0 ) )
		);

		$canonical_cnt = max(
			$count_by_keywords( $unapplied_recs, array( 'canonical', 'duplicate url' ) ),
			(int) ( ( $discovery_stats['posts']['count'] ?? 0 ) + ( $discovery_stats['pages']['count'] ?? 0 ) )
		);

		return array(
			'connected'               => $connected,
			'site_domain'             => $site_domain,
			'health_score'            => $health_score,
			'target_score'            => $target_score,
			'projected_gain'          => $projected_gain,
			'seo_score'               => $target_score,
			'open_issues'             => $pending_count,
			'resolved_issues'         => $applied_count,
			'deploy_ready'            => $approved_count,
			'credits'                 => $credits,
			'estimated_audits_left'   => $estimated_audits_left,
			'last_audit_time'         => $last_audit_time,
			'last_discovery_at'       => $last_discovery_at,
			'active_adapter'          => $active_adapter,
			'total_discovered'        => $total_discovered,
			'total_issues'            => $total_issues,
			'pipeline'                => array(
				'audit'    => $total_discovered,
				'analysis' => $total_issues,
				'ai_fixes' => $pending_count + $approved_count + $applied_count,
				'review'   => $pending_count,
				'deploy'   => $applied_count,
				'rollback' => $applied_count,
			),
			'coverage'                => $discovery_stats,
			'impact'                  => array(
				'title_tags_optimized'      => $title_tags_cnt,
				'meta_descriptions_built'   => $meta_descriptions_cnt,
				'images_optimized'          => 0,
				'alt_text_generated'        => $alt_text_cnt,
				'keywords_optimized'        => $keyword_cnt,
				'schema_markup_injected'    => $schema_cnt,
				'internal_links_repaired'   => $internal_links_cnt,
				'canonical_urls_verified'   => $canonical_cnt,
				'robots_directive_verified' => 0,
				'sitemap_integration'       => 0,
			),
			'pending_recommendations' => $unapplied_recs,
			'audit_logs'              => $audit_logs,
			'success_rate'            => '0%',
		);
	}

	/**
	 * Normalize the backend dashboard response into the existing view contract.
	 *
	 * @param array  $data               Backend dashboard payload.
	 * @param string $last_discovery_at  Local discovery timestamp fallback.
	 * @return array
	 */
	private static function normalize_remote_stats( array $data, string $last_discovery_at ): array {
		$metrics         = isset( $data['metrics'] ) && is_array( $data['metrics'] ) ? $data['metrics'] : array();
		$counts          = isset( $data['counts'] ) && is_array( $data['counts'] ) ? $data['counts'] : array();
		$progress        = isset( $data['auditProgress'] ) && is_array( $data['auditProgress'] ) ? $data['auditProgress'] : array();
		$remote_summary  = isset( $data['summary'] ) && is_array( $data['summary'] ) ? $data['summary'] : array();
		$remote_pipeline = isset( $data['pipeline']['totals'] ) && is_array( $data['pipeline']['totals'] )
			? $data['pipeline']['totals']
			: ( isset( $data['pipeline'] ) && is_array( $data['pipeline'] ) ? $data['pipeline'] : array() );
		$remote_impact   = isset( $data['impact']['categories'] ) && is_array( $data['impact']['categories'] )
			? $data['impact']['categories']
			: ( isset( $data['impact'] ) && is_array( $data['impact'] ) ? $data['impact'] : array() );
		$remote_recs     = isset( $data['recommendations']['recommendations'] ) && is_array( $data['recommendations']['recommendations'] )
			? $data['recommendations']['recommendations']
			: ( isset( $data['recommendations'] ) && is_array( $data['recommendations'] ) ? $data['recommendations'] : array() );
		$coverage_raw    = isset( $data['coverage'] ) && is_array( $data['coverage'] ) ? $data['coverage'] : array();

		$stats_helper = new \CrawlSage\Discovery\Discovery_Statistics();
		$local_scopes = $stats_helper->get_categories_stats();
		$coverage     = array();

		$type_alias_map = array(
			'homepage'    => 'homepage',
			'home'        => 'homepage',
			'post'        => 'post',
			'posts'       => 'post',
			'page'        => 'page',
			'pages'       => 'page',
			'product'     => 'product',
			'products'    => 'product',
			'attachment'  => 'attachment',
			'attachments' => 'attachment',
			'image'       => 'attachment',
			'images'      => 'attachment',
			'media'       => 'attachment',
			'category'    => 'category',
			'categories'  => 'category',
			'tag'         => 'tag',
			'tags'        => 'tag',
			'author'      => 'author',
			'authors'     => 'author',
			'user'        => 'author',
			'users'       => 'author',
		);

		// Initialize coverage with authoritative local WordPress discovery stats
		foreach ( $local_scopes as $type => $data_item ) {
			$coverage[ $type ] = array(
				'label'             => $data_item['label'] ?? ucfirst( str_replace( array( 'cpt_', 'tax_' ), '', $type ) ),
				'count'             => max( 0, (int) ( $data_item['count'] ?? 0 ) ),
				'last_scan'         => $data_item['last_scan'] ?? '',
				'estimated_credits' => (int) ( $data_item['estimated_credits'] ?? \CrawlSage\Discovery\Discovery_Statistics::estimate_credits( $type, (int) ( $data_item['count'] ?? 0 ) ) ),
			);
		}

		// Include extra CPTs / custom scopes from remote backend if not already present
		foreach ( $coverage_raw as $raw_type => $val ) {
			$raw_key    = sanitize_key( (string) $raw_type );
			$canon_key  = $type_alias_map[ $raw_key ] ?? $raw_key;
			$remote_cnt = is_array( $val ) ? (int) ( $val['count'] ?? 0 ) : (int) $val;

			if ( $remote_cnt > 0 && ! isset( $coverage[ $canon_key ] ) ) {
				$label                  = ucfirst( str_replace( array( 'cpt_', 'tax_' ), '', $canon_key ) );
				$coverage[ $canon_key ] = array(
					'label'             => $label,
					'count'             => $remote_cnt,
					'last_scan'         => '',
					'estimated_credits' => \CrawlSage\Discovery\Discovery_Statistics::estimate_credits( $canon_key, $remote_cnt ),
				);
			}
		}

		$total_discovered = 0;
		foreach ( $coverage as $cov_item ) {
			$total_discovered += (int) ( $cov_item['count'] ?? 0 );
		}

		$count_by_keywords = function ( array $recs, array $keywords ): int {
			$count = 0;
			foreach ( $recs as $r ) {
				$title = strtolower( (string) ( $r['title'] ?? $r['issue_type'] ?? '' ) );
				$type  = strtolower( (string) ( $r['issue_type'] ?? '' ) );
				foreach ( $keywords as $kw ) {
					if ( false !== strpos( $title, $kw ) || false !== strpos( $type, $kw ) ) {
						++$count;
						break;
					}
				}
			}
			return $count;
		};

		$recommendations = array();
		$deployed_recs   = array();
		$seen_rec_fps    = array();
		foreach ( $remote_recs as $rec ) {
			if ( ! is_array( $rec ) ) {
				continue;
			}
			$rec_status = strtolower( (string) ( $rec['status'] ?? 'pending' ) );
			$target_url = esc_url_raw( (string) ( $rec['pageUrl'] ?? '/' ) );
			$title      = sanitize_text_field( (string) ( $rec['title'] ?? $rec['issueCode'] ?? 'SEO issue' ) );
			$issue_type = sanitize_key( (string) ( $rec['category'] ?? $rec['issueCode'] ?? 'seo' ) );

			// If fix has already been applied/deployed, collect in deployed_recs and exclude from pending list
			if ( in_array( $rec_status, array( 'applied', 'deployed', 'resolved', 'fixed' ), true ) ) {
				$deployed_recs[] = array(
					'title'      => $title,
					'issue_type' => $issue_type,
				);
				continue;
			}

			$fp = strtolower( trim( $target_url ) ) . '|' . strtolower( trim( $title ) );
			if ( isset( $seen_rec_fps[ $fp ] ) ) {
				continue;
			}
			$seen_rec_fps[ $fp ] = true;

			$recommendation = isset( $rec['recommendation'] ) && is_array( $rec['recommendation'] ) ? $rec['recommendation'] : array();
			$confidence     = $recommendation['metadata']['confidence'] ?? $recommendation['confidence'] ?? $rec['confidence_score'] ?? 0;
			$confidence     = (float) $confidence;
			if ( $confidence > 0 && $confidence <= 1 ) {
				$confidence *= 100;
			}
			if ( $confidence <= 0 ) {
				$confidence = 90;
			}

			$recommendations[] = array(
				'id'               => $rec['issueId'] ?? $rec['recommendationId'] ?? '',
				'audit_id'         => $rec['auditId'] ?? '',
				'issue_type'       => sanitize_key( (string) ( $rec['category'] ?? 'seo' ) ),
				'title'            => $title,
				'severity'         => sanitize_key( (string) ( $rec['severity'] ?? 'medium' ) ),
				'target_url'       => $target_url,
				'confidence_score' => (int) round( $confidence ),
				'status'           => $rec_status,
			);
		}

		// Sort non-deployed recommendations by Priority: Actionable SEO Content fixes first, then technical checks
		if ( ! empty( $recommendations ) ) {
			usort(
				$recommendations,
				function ( $a, $b ) {
					$actionable_keys = array( 'title', 'title_length', 'meta_description', 'meta_description_length', 'meta', 'headings', 'h1_multiple', 'heading', 'schema', 'structured_data_present', 'image_alt_text', 'image' );
					$type_a          = strtolower( (string) ( $a['issue_type'] ?? '' ) );
					$type_b          = strtolower( (string) ( $b['issue_type'] ?? '' ) );
					$is_act_a        = in_array( $type_a, $actionable_keys, true ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'title' ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'meta' ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'h1' ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'schema' ) || false !== strpos( strtolower( $a['title'] ?? '' ), 'structured data' );
					$is_act_b        = in_array( $type_b, $actionable_keys, true ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'title' ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'meta' ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'h1' ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'schema' ) || false !== strpos( strtolower( $b['title'] ?? '' ), 'structured data' );

					if ( $is_act_a && ! $is_act_b ) {
						return -1;
					}
					if ( ! $is_act_a && $is_act_b ) {
						return 1;
					}

					$weights = array(
						'critical' => 4,
						'high'     => 3,
						'warning'  => 2,
						'medium'   => 2,
						'low'      => 1,
					);
					$w_a     = $weights[ strtolower( $a['severity'] ?? 'warning' ) ] ?? 2;
					$w_b     = $weights[ strtolower( $b['severity'] ?? 'warning' ) ] ?? 2;
					return $w_b <=> $w_a;
				}
			);
		}

		$score            = max( 0, min( 100, (int) ( $remote_summary['seoScore'] ?? $metrics['seoScore'] ?? 0 ) ) );
		$health_score     = (int) round( (float) ( $remote_summary['websiteHealth'] ?? $metrics['healthScore'] ?? $score ) );
		$pending_total    = (int) ( $remote_summary['executiveBriefing']['readyForDeploy'] ?? $remote_pipeline['pending'] ?? $counts['pending'] ?? count( $recommendations ) );
		$total_issues_cnt = (int) ( $remote_summary['executiveBriefing']['totalIssues'] ?? $remote_pipeline['issues'] ?? $counts['issues'] ?? count( $recommendations ) );

		$recent_runs = isset( $data['recentRuns'] ) && is_array( $data['recentRuns'] ) ? $data['recentRuns'] : array();
		$audit_logs  = array();
		foreach ( $recent_runs as $run ) {
			if ( ! is_array( $run ) ) {
				continue;
			}
			$audit_logs[] = array(
				'job_id'      => $run['id'] ?? '',
				'created_at'  => $run['completedAt'] ?? $run['createdAt'] ?? '',
				'object_type' => $run['type'] ?? 'audit',
				'item_count'  => (int) ( $run['totalPages'] ?? 0 ),
			);
		}
		$health_float      = (float) ( $remote_summary['websiteHealth'] ?? $data['websiteHealth'] ?? $health_score );
		$crit_issues       = (int) ( $remote_summary['criticalIssuesCount'] ?? $data['criticalIssuesCount'] ?? 1 );
		$changes_ready     = (int) ( $remote_summary['aiChangesReadyCount'] ?? $data['aiChangesReadyCount'] ?? $remote_summary['executiveBriefing']['readyForDeploy'] ?? $pending_total );
		$monitored_pages   = (int) ( $remote_summary['executiveBriefing']['pagesMonitored'] ?? $data['executiveBriefing']['pagesMonitored'] ?? 1 );
		$proj_after_deploy = (int) ( $remote_summary['executiveBriefing']['projectedScoreAfterDeploy'] ?? $data['executiveBriefing']['projectedScoreAfterDeploy'] ?? 96 );

		return array(
			'connected'                    => true,
			'site_domain'                  => sanitize_text_field( (string) ( $data['website']['domain'] ?? wp_parse_url( home_url(), PHP_URL_HOST ) ) ),
			'health_score'                 => $health_score,
			'website_health_float'         => $health_float,
			'critical_issues_count'        => $crit_issues,
			'ai_changes_ready_count'       => $changes_ready,
			'pages_monitored'              => $monitored_pages,
			'projected_score_after_deploy' => $proj_after_deploy,
			'target_score'                 => $score,
			'projected_gain'               => 0,
			'seo_score'                    => $score,
			'open_issues'                  => $pending_total,
			'resolved_issues'              => (int) ( $remote_pipeline['deployed'] ?? $counts['applied'] ?? 0 ),
			'deploy_ready'                 => (int) ( $remote_pipeline['pending'] ?? $counts['approved'] ?? $pending_total ),
			'credits'                      => (int) ( $metrics['creditsAvailable'] ?? 0 ),
			'estimated_audits_left'        => max( 0, (int) floor( (int) ( $metrics['creditsAvailable'] ?? 0 ) / 2 ) ),
			'last_audit_time'              => sanitize_text_field( (string) ( $data['latestAudit']['completedAt'] ?? $last_discovery_at ?: 'Never' ) ),
			'latest_audit_id'              => sanitize_text_field( (string) ( $data['latestAuditId'] ?? $data['latestAudit']['id'] ?? '' ) ),
			'last_discovery_at'            => $last_discovery_at,
			'active_adapter'               => 'WordPress',
			'total_discovered'             => $total_discovered,
			'total_issues'                 => $total_issues_cnt,
			'pipeline'                     => array(
				'audit'    => (int) ( $remote_pipeline['pages'] ?? $remote_pipeline['audit'] ?? $progress['totalPages'] ?? 0 ),
				'analysis' => (int) ( $remote_pipeline['issues'] ?? $remote_pipeline['analysis'] ?? $counts['issues'] ?? 0 ),
				'ai_fixes' => (int) ( $remote_pipeline['generated'] ?? $remote_pipeline['ai_fixes'] ?? $pending_total ),
				'review'   => (int) ( $remote_pipeline['pending'] ?? $remote_pipeline['review'] ?? $pending_total ),
				'deploy'   => (int) ( $remote_pipeline['deployed'] ?? $remote_pipeline['deploy'] ?? 0 ),
				'rollback' => (int) ( $remote_pipeline['points'] ?? $remote_pipeline['rollback'] ?? 0 ),
			),
			'coverage'                     => $coverage,
			'impact'                       => array(
				'title_tags_optimized'      => max( (int) ( $remote_impact['title_tags_optimized'] ?? $remote_impact['title'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'title tag', 'title length', 'page title' ) ) ),
				'meta_descriptions_built'   => max( (int) ( $remote_impact['meta_descriptions_built'] ?? $remote_impact['meta'] ?? $remote_impact['meta_description'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'meta description', 'meta desc' ) ) ),
				'images_optimized'          => 0,
				'alt_text_generated'        => max( (int) ( $remote_impact['alt_text_generated'] ?? $remote_impact['image_alt_text'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'alt text', 'image alt' ) ) ),
				'keywords_optimized'        => max( (int) ( $remote_impact['focus_keywords_optimized'] ?? $remote_impact['keywords_optimized'] ?? $remote_impact['keyword'] ?? 0 ), max( (int) ( $remote_pipeline['deployed'] ?? $counts['applied'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'keyword', 'focus keyword' ) ) ) ),
				'headings_structure'        => max( (int) ( $remote_impact['headings_structure'] ?? $remote_impact['headings'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'heading', 'h1', 'h2' ) ) ),
				'schema_markup_injected'    => max( (int) ( $remote_impact['schema_markup_injected'] ?? $remote_impact['schema'] ?? $remote_impact['structured_data'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'schema', 'structured data', 'open graph' ) ) ),
				'internal_links_repaired'   => max( (int) ( $remote_impact['internal_links_repaired'] ?? $remote_impact['links'] ?? $remote_impact['internal_links'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'internal link', 'orphan link' ) ) ),
				'canonical_urls_verified'   => max( (int) ( $remote_impact['canonical_urls_verified'] ?? $remote_impact['canonical'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'canonical', 'duplicate url' ) ) ),
				'robots_directive_verified' => max( (int) ( $remote_impact['robots_directive_verified'] ?? $remote_impact['robots_verified'] ?? $remote_impact['robots'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'robots', 'noindex' ) ) ),
				'sitemap_integration'       => max( (int) ( $remote_impact['sitemap_integration'] ?? $remote_impact['sitemap_integrated'] ?? $remote_impact['sitemap'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'sitemap' ) ) ),
				'status_codes_technical'    => max( (int) ( $remote_impact['status_codes_technical'] ?? $remote_impact['technical'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'status code', 'redirect', 'technical' ) ) ),
				'security_headers'          => max( (int) ( $remote_impact['security_headers'] ?? $remote_impact['security'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'security', 'https' ) ) ),
				'performance_speed'         => max( (int) ( $remote_impact['performance_speed'] ?? $remote_impact['performance'] ?? 0 ), $count_by_keywords( $deployed_recs, array( 'performance', 'page load', 'speed' ) ) ),
			),
			'pending_recommendations'      => $recommendations,
			'pending_total'                => $pending_total,
			'audit_logs'                   => $audit_logs,
			'success_rate'                 => isset( $data['deploymentSuccessRate'] ) ? (string) $data['deploymentSuccessRate'] . '%' : '0%',
			'audit_progress'               => $progress,
		);
	}
}
