<?php
/**
 * CrawlSage Target Selection View (Step 1 -> Step 2)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$raw_type            = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
$target_type         = $raw_type;
$type_aliases        = array(
	'posts'      => 'post',
	'pages'      => 'page',
	'products'   => 'product',
	'images'     => 'attachment',
	'categories' => 'category',
	'tags'       => 'tag',
	'authors'    => 'author',
	'home'       => 'homepage',
);
$target_type         = $type_aliases[ $target_type ] ?? $target_type;
$selection_post_type = '';
$selection_taxonomy  = '';
if ( 0 === strpos( $target_type, 'cpt_' ) ) {
	$selection_post_type = sanitize_key( substr( $target_type, 4 ) );
} elseif ( 0 === strpos( $target_type, 'tax_' ) ) {
	$selection_taxonomy = sanitize_key( substr( $target_type, 4 ) );
}
$search_query = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$paged        = max( 1, absint( isset( $_GET['p'] ) ? wp_unslash( $_GET['p'] ) : ( isset( $_GET['paged'] ) ? wp_unslash( $_GET['paged'] ) : 1 ) ) );
$per_page     = max( 10, absint( isset( $_GET['limit'] ) ? wp_unslash( $_GET['limit'] ) : ( isset( $_GET['per_page'] ) ? wp_unslash( $_GET['per_page'] ) : 20 ) ) );

$items = array();

if ( 'post' === $target_type || 'page' === $target_type || 'product' === $target_type || '' !== $selection_post_type ) {
	$args  = array(
		'post_type'      => '' !== $selection_post_type ? $selection_post_type : $target_type,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	);
	$posts = get_posts( $args );

	foreach ( $posts as $post ) {
		$items[] = array(
			'id'            => $post->ID,
			'title'         => $post->post_title,
			'url'           => get_permalink( $post->ID ),
			'modified_date' => $post->post_modified,
			'status'        => $post->post_status,
		);
	}
} elseif ( 'category' === $target_type || 'tag' === $target_type || '' !== $selection_taxonomy ) {
	$taxonomy = '' !== $selection_taxonomy ? $selection_taxonomy : ( 'category' === $target_type ? 'category' : 'post_tag' );
	$terms    = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$items[] = array(
				'id'            => $term->term_id,
				'title'         => $term->name,
				'url'           => get_term_link( $term ),
				'modified_date' => '-',
				'status'        => 'publish',
			);
		}
	}
} elseif ( 'attachment' === $target_type ) {
	$args  = array(
		'post_type'      => 'attachment',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	);
	$posts = get_posts( $args );

	foreach ( $posts as $post ) {
		$items[] = array(
			'id'            => $post->ID,
			'title'         => $post->post_title,
			'url'           => wp_get_attachment_url( $post->ID ),
			'modified_date' => $post->post_modified,
			'status'        => 'publish',
		);
	}
} elseif ( 'author' === $target_type ) {
	$users = get_users(
		array(
			'capability' => 'edit_posts',
			'number'     => -1,
			'orderby'    => 'display_name',
			'order'      => 'ASC',
		)
	);

	foreach ( $users as $user ) {
		$items[] = array(
			'id'            => $user->ID,
			'title'         => $user->display_name,
			'url'           => get_author_posts_url( $user->ID ),
			'modified_date' => '-',
			'status'        => 'publish',
		);
	}
}

// Filter by title only (case-insensitive) if a search query is provided.
if ( '' !== $search_query ) {
	$items = array_values(
		array_filter(
			$items,
			function ( $item ) use ( $search_query ) {
				return false !== stripos( $item['title'], $search_query );
			}
		)
	);
}

$client            = new \CrawlSage\API\Client();
$validator         = new \CrawlSage\Audit\Credit_Validation();
$available_credits = $validator->get_remaining_credits( true );
if ( $available_credits <= 0 ) {
	$available_credits = (int) get_option( 'crawlsage_credits', 0 );
}
$saas_billing_url = esc_url( \CrawlSage\API\Client::get_app_base_url() . '/subscription' );

$remote_audits_resp = $client->get_completed_audits( 1, 100 );
$scores_map         = array();

if ( ! is_wp_error( $remote_audits_resp ) && is_array( $remote_audits_resp ) ) {
	$audits = array();
	if ( isset( $remote_audits_resp['data']['audits'] ) && is_array( $remote_audits_resp['data']['audits'] ) ) {
		$audits = $remote_audits_resp['data']['audits'];
	} elseif ( isset( $remote_audits_resp['audits'] ) && is_array( $remote_audits_resp['audits'] ) ) {
		$audits = $remote_audits_resp['audits'];
	} elseif ( isset( $remote_audits_resp['data'] ) && is_array( $remote_audits_resp['data'] ) ) {
		$audits = $remote_audits_resp['data'];
	}

	if ( is_array( $audits ) ) {
		foreach ( $audits as $aud ) {
			if ( ! is_array( $aud ) ) {
				continue;
			}
			$aud_url   = esc_url_raw( (string) ( $aud['url'] ?? $aud['website'] ?? $aud['targetUrl'] ?? '' ) );
			$score_val = (int) ( $aud['score'] ?? $aud['seoScore'] ?? $aud['overallScore'] ?? 0 );
			$comp_at   = sanitize_text_field( (string) ( $aud['completedAt'] ?? $aud['createdAt'] ?? '' ) );
			if ( '' !== $comp_at && false !== strtotime( $comp_at ) ) {
				$comp_at = wp_date( 'Y-m-d H:i:s', strtotime( $comp_at ) );
			}

			$store_item = array(
				'score' => $score_val,
				'date'  => $comp_at,
			);

			if ( ! empty( $aud_url ) ) {
				$norm_url                = strtolower( rtrim( $aud_url, '/' ) );
				$norm_path               = strtolower( rtrim( (string) wp_parse_url( $aud_url, PHP_URL_PATH ), '/' ) );
				$scores_map[ $norm_url ] = $store_item;
				if ( '' !== $norm_path ) {
					$scores_map[ $norm_path ] = $store_item;
				}
			}

			if ( isset( $aud['pages'] ) && is_array( $aud['pages'] ) ) {
				foreach ( $aud['pages'] as $p ) {
					$p_url = is_array( $p ) ? ( $p['url'] ?? '' ) : (string) $p;
					if ( ! empty( $p_url ) ) {
						$norm_p_url                = strtolower( rtrim( esc_url_raw( $p_url ), '/' ) );
						$norm_p_path               = strtolower( rtrim( (string) wp_parse_url( $p_url, PHP_URL_PATH ), '/' ) );
						$scores_map[ $norm_p_url ] = $store_item;
						if ( '' !== $norm_p_path ) {
							$scores_map[ $norm_p_path ] = $store_item;
						}
					}
				}
			}
		}
	}
}

$total_items = count( $items );
$total_pages = max( 1, (int) ceil( $total_items / $per_page ) );
$paged       = min( $paged, $total_pages );
$offset      = ( $paged - 1 ) * $per_page;
$visible     = array_slice( $items, $offset, $per_page );

$credits_per_url = \CrawlSage\Discovery\Discovery_Statistics::CREDITS_PER_URL;
$base_url        = admin_url( 'admin.php?page=crawlsage-audit&type=' . urlencode( $target_type ) . '&limit=' . $per_page );
if ( '' !== $search_query ) {
	$base_url .= '&q=' . urlencode( $search_query );
}

wp_localize_script(
	'crawlsage-audit-url-selection',
	'crawlsageAuditUrlSelection',
	array(
		'availableCredits' => (int) $available_credits,
		'targetType'       => $target_type,
		'startUrl'         => rest_url( 'crawlsage/v1/audit/start' ),
		'progressUrl'      => admin_url( 'admin.php?page=crawlsage-audit&audit_id=' ),
		'cancelUrl'        => admin_url( 'admin.php?page=crawlsage-audit' ),
		'pageSizeUrl'      => admin_url( 'admin.php?page=crawlsage-audit&type=' . urlencode( $target_type ) . ( '' !== $search_query ? '&q=' . urlencode( $search_query ) : '' ) . '&limit=' ),
		'nonce'            => wp_create_nonce( 'wp_rest' ),
		'messages'         => array(
			'available'         => __( 'available', 'crawlsage' ),
			'singleStart'       => __( 'Proceed to Step 2: Run Single Page Audit', 'crawlsage' ),
			'batchStart'        => __( 'Proceed to Step 2: Run Audit', 'crawlsage' ),
			'pagesSelected'     => __( 'pages selected', 'crawlsage' ),
			'need'              => __( 'You need', 'crawlsage' ),
			'credits'           => __( 'credits', 'crawlsage' ),
			'toAudit'           => __( 'to audit', 'crawlsage' ),
			'pagesCurrent'      => __( 'page(s), but you currently have', 'crawlsage' ),
			'availablePeriod'   => __( 'available.', 'crawlsage' ),
			'buyMore'           => __( 'Please buy more credits to proceed with this audit.', 'crawlsage' ),
			'initiatingSingle'  => __( 'Initiating Single Page Audit...', 'crawlsage' ),
			'initiatingSelected' => __( 'Initiating Selected Pages Audit...', 'crawlsage' ),
			'startFailed'       => __( 'Failed to start audit job. Please try again.', 'crawlsage' ),
			'insufficient'      => __( 'Insufficient Credits: Please buy more credits to run this audit.', 'crawlsage' ),
			'startError'        => __( 'Error initiating audit job.', 'crawlsage' ),
		),
	)
);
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
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit' ) ); ?>"
				class="cs-btn cs-btn-secondary cs-btn-sm">Back to Categories</a>
		</div>
	</div>

	<!-- LAYER 2: CONTEXT TOOLBAR -->
	<div class="crawlsage-context-toolbar">
		<div class="crawlsage-breadcrumbs">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>">CrawlSage</a>
			<span class="sep">/</span>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit' ) ); ?>">Audit Center</a>
			<span class="sep">/</span>
			<span
				style="font-weight:600; color:var(--cs-text-primary);"><?php echo esc_html( ucfirst( $target_type ) ); ?>
				Selection</span>
		</div>
		<div
			style="margin-left:auto; display:flex; align-items:center; gap:6px; font-size:11px; font-weight:700; color:#4338ca; background:#e0e7ff; padding:3px 10px; border-radius:12px;">
			<span style="color:#a855f7;">●</span> SELECTION ACTIVE
		</div>
	</div>

	<!-- LAYER 3: PRIMARY TITLE & SUBTITLE -->
	<div style="background:#fff; border-bottom:1px solid var(--cs-border-subtle); padding:16px 24px;">
		<h2
			style="margin:0 0 4px 0; font-size:18px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
			SELECT PAGES TO AUDIT (<?php echo esc_html( strtoupper( $target_type ) ); ?>) <span
				style="font-size:10px; color:#a855f7;">●</span>
		</h2>
		<div style="font-size:12px; color:#64748b;">
			Choose individual content items to run single or batch page optimizations.
		</div>
	</div>

	<!-- LAYER 4: PRIMARY ACTION BAR -->
	<div class="crawlsage-primary-action-bar">
		<form id="crawlsage-search-form" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>"
			style="display:flex; gap:8px; align-items:center; margin:0;">
			<input type="hidden" name="page" value="crawlsage-audit" />
			<input type="hidden" name="type" value="<?php echo esc_attr( $target_type ); ?>" />
			<input type="hidden" name="paged" value="1" />
			<div style="position:relative; display:flex; align-items:center;">
				<input type="text" id="crawlsage-search-input" name="q" value="<?php echo esc_attr( $search_query ); ?>"
					placeholder="<?php echo esc_attr__( 'Search items...', 'crawlsage' ); ?>"
					style="width:400px; max-width:100%; height:34px; box-sizing:border-box; font-size:13px; padding:6px 36px 6px 12px; border:1px solid var(--cs-border-strong); border-radius:6px; background:#fff; color:var(--cs-text-primary);" />
				<?php if ( '' !== $search_query ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit&type=' . urlencode( $target_type ) ) ); ?>"
						title="Clear search"
						style="position:absolute; right:8px; top:50%; transform:translateY(-50%); color:var(--cs-text-muted); font-size:16px; line-height:1; text-decoration:none; cursor:pointer;">&times;</a>
				<?php endif; ?>
			</div>
			<button type="submit" class="cs-btn cs-btn-secondary cs-btn-sm"
				style="height:34px; box-sizing:border-box; padding:0 14px; display:inline-flex; align-items:center; justify-content:center; line-height:1; font-size:13px; margin:0;"><?php echo esc_html__( 'Search', 'crawlsage' ); ?></button>
		</form>
	</div>

	<!-- LAYER 5: MAIN CONTENT CANVAS -->
	<div class="crawlsage-main-canvas">
		<div class="cs-table-wrap">
			<table class="cs-table" style="width:100%; border-collapse:collapse; text-align:left;">
				<thead>
					<tr
						style="background:#f8fafc; border-bottom:1px solid var(--cs-border-subtle); font-size:10px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.06em;">
						<th style="padding:12px 16px; width:36px; text-align:center;">
							<input type="checkbox" id="crawlsage-bulk-select" style="cursor:pointer;" />
						</th>
						<th style="padding:12px 16px;">Title & URL</th>
						<th style="padding:12px 16px; width:120px;">Status</th>
						<th style="padding:12px 16px; width:120px;">SEO Score</th>
						<th style="padding:12px 16px; width:150px;">Last Audit</th>
						<th style="padding:12px 16px; width:150px;">Modified Date</th>
						<th style="padding:12px 16px; width:110px;">Est. Credits</th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $visible as $item ) :
						$iid           = (int) $item['id'];
						$title         = $item['title'];
						$url           = $item['url'];
						$mod           = $item['modified_date'];
						$item_url_norm = strtolower( rtrim( $url, '/' ) );
						$sinfo         = $scores_map[ $item_url_norm ] ?? $scores_map[ $iid ] ?? null;
						$score         = $sinfo ? (int) $sinfo['score'] : null;
						$adate         = $sinfo ? $sinfo['date'] : 'Never';
						?>
						<tr style="border-bottom:1px solid var(--cs-border-subtle); transition:background .15s;">
							<td style="padding:14px 16px; text-align:center; vertical-align:middle;">
								<input type="checkbox" class="crawlsage-item-checkbox"
									data-id="<?php echo esc_attr( (string) $iid ); ?>"
									data-url="<?php echo esc_attr( $url ); ?>"
									data-credits="<?php echo esc_attr( (string) $credits_per_url ); ?>"
									style="cursor:pointer;" />
							</td>
							<td style="padding:14px 16px; vertical-align:top;">
								<div style="font-size:13px; font-weight:600; color:#0f172a;">
									<?php echo esc_html( $title ); ?></div>
								<div style="font-size:11px; color:#2563eb; font-family:monospace; margin-top:2px;"
									title="<?php echo esc_attr( $url ); ?>"><?php echo esc_html( $url ); ?></div>
							</td>
							<td style="padding:14px 16px; vertical-align:middle;">
								<?php if ( null !== $score ) : ?>
									<span
										style="display:inline-block; padding:2px 8px; font-size:10px; font-weight:700; color:#16a34a; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px;">Audited</span>
								<?php else : ?>
									<span
										style="display:inline-block; padding:2px 8px; font-size:10px; font-weight:700; color:#64748b; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px;">Not
										Audited</span>
								<?php endif; ?>
							</td>
							<td style="padding:14px 16px; vertical-align:middle;">
								<?php if ( null !== $score ) : ?>
									<span
										style="font-size:11px; font-weight:700; color:#16a34a; background:#f0fdf4; padding:2px 6px; border-radius:4px; border:1px solid #bbf7d0; font-family:monospace;"><?php echo esc_html( (string) $score ); ?>/100</span>
								<?php else : ?>
									<span style="font-size:11px; color:#94a3b8; font-family:monospace;">--</span>
								<?php endif; ?>
							</td>
							<td
								style="padding:14px 16px; vertical-align:middle; font-size:12px; color:#475569; font-family:monospace;">
								<?php echo esc_html( $adate ); ?>
							</td>
							<td
								style="padding:14px 16px; vertical-align:middle; font-size:12px; color:#475569; font-family:monospace;">
								<?php echo esc_html( $mod ); ?>
							</td>
							<td
								style="padding:14px 16px; vertical-align:middle; font-size:12px; font-weight:700; color:#0f172a; font-family:monospace;">
								<?php echo esc_html( (string) $credits_per_url ); ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<!-- UNIFIED PAGINATION FOOTER -->
		<div class="crawlsage-pagination-wrap"
			style="display:flex; justify-content:space-between; align-items:center; padding:10px 20px; background:#ffffff; border-top:1px solid var(--cs-border-subtle); border-radius:0 0 10px 10px; margin-top:-1px;">
			<div style="display:flex; align-items:center; gap:8px; font-size:11px; color:#64748b;">
				Showing <strong
					style="color:#0f172a;"><?php echo esc_html( (string) ( $total_items > 0 ? $offset + 1 : 0 ) ); ?></strong>–<strong
					style="color:#0f172a;"><?php echo esc_html( (string) min( $offset + $per_page, $total_items ) ); ?></strong>
				of <strong style="color:#0f172a;"><?php echo esc_html( (string) $total_items ); ?></strong> items
				&nbsp;&nbsp;|&nbsp;&nbsp;
				<span>Show</span>
					<select id="crawlsage-selection-per-page"
						style="padding:2px 5px; font-size:11px; border:1px solid #cbd5e1; border-radius:5px; background:#fff; color:#0f172a; cursor:pointer;">
					<option value="10" <?php selected( $per_page, 10 ); ?>>10</option>
					<option value="20" <?php selected( $per_page, 20 ); ?>>20</option>
					<option value="50" <?php selected( $per_page, 50 ); ?>>50</option>
					<option value="100" <?php selected( $per_page, 100 ); ?>>100</option>
				</select>
			</div>

			<div style="display:flex; align-items:center; gap:3px;">
				<?php
				$btn_style = 'padding:2px 8px; border:1px solid #cbd5e1; border-radius:5px; font-size:11px; height:22px; display:inline-flex; align-items:center; justify-content:center; min-width:22px; box-sizing:border-box; text-decoration:none;';
				$delta     = 2;
				$range     = array();
				for ( $i = 1; $i <= $total_pages; $i++ ) {
					if ( $i === 1 || $i === $total_pages || ( $i >= $paged - $delta && $i <= $paged + $delta ) ) {
						$range[] = $i;
					}
				}
				$pages = array();
				$last  = null;
				foreach ( $range as $i ) {
					if ( $last !== null ) {
						if ( $i - $last === 2 ) {
							$pages[] = $last + 1;
						} elseif ( $i - $last > 2 ) {
							$pages[] = '…';
						}
					}
					$pages[] = $i;
					$last    = $i;
				}
				?>
				<?php if ( $paged > 1 ) : ?>
					<a href="<?php echo esc_url( $base_url . '&p=' . ( $paged - 1 ) ); ?>"
						style="<?php echo esc_attr( $btn_style ); ?> background:#f8fafc; color:#334155;">‹</a>
				<?php else : ?>
					<span
						style="<?php echo esc_attr( $btn_style ); ?> background:#f8fafc; color:#cbd5e1; cursor:not-allowed; opacity:0.4;">‹</span>
				<?php endif; ?>

				<?php foreach ( $pages as $pg ) : ?>
					<?php if ( $pg === '…' ) : ?>
						<span
							style="font-size:11px;color:#94a3b8;padding:0 2px;display:inline-flex;align-items:center;height:22px;">…</span>
					<?php elseif ( (int) $pg === $paged ) : ?>
						<span
							style="<?php echo esc_attr( $btn_style ); ?> background:#4f46e5; color:#fff; font-weight:700; border-color:#4f46e5;"><?php echo esc_html( (string) $pg ); ?></span>
					<?php else : ?>
						<a href="<?php echo esc_url( $base_url . '&p=' . $pg ); ?>"
							style="<?php echo esc_attr( $btn_style ); ?> background:#f8fafc; color:#334155;"><?php echo esc_html( (string) $pg ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>

				<?php if ( $paged < $total_pages ) : ?>
					<a href="<?php echo esc_url( $base_url . '&p=' . ( $paged + 1 ) ); ?>"
						style="<?php echo esc_attr( $btn_style ); ?> background:#f8fafc; color:#334155;">›</a>
				<?php else : ?>
					<span
						style="<?php echo esc_attr( $btn_style ); ?> background:#f8fafc; color:#cbd5e1; cursor:not-allowed; opacity:0.4;">›</span>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- STICKY BOTTOM SELECTION BAR: appears when items are checked -->
	<div id="crawlsage-sticky-selection-bar"
		style="display:none; position:fixed; bottom:0; left:160px; right:0; z-index:9999; background:#1e293b; border-top:2px solid #6366f1; box-shadow:0 -4px 24px rgba(0,0,0,0.18); padding:14px 28px; display:none;">
		<div style="width:100%; display:flex; align-items:center; justify-content:space-between; gap:16px;">
			<div style="display:flex; align-items:center; gap:12px; color:#fff; font-size:14px;">
				<span
					style="background:#6366f1; color:#fff; font-weight:700; font-size:13px; padding:4px 10px; border-radius:20px;"
					id="crawlsage-selected-count">0</span>
				<span><?php echo esc_html__( 'pages selected', 'crawlsage' ); ?></span>
				<span style="color:#475569;">|</span>
				<span style="color:#94a3b8;"><?php echo esc_html__( 'Est. Credits:', 'crawlsage' ); ?></span>
				<strong style="color:#a5b4fc;" id="crawlsage-estimated-cost">0</strong>
			</div>
			<div style="display:flex; align-items:center; gap:10px;">
				<button type="button" id="crawlsage-cancel-selection"
					style="background:transparent; border:1px solid #475569; color:#94a3b8; padding:8px 16px; border-radius:6px; font-size:13px; cursor:pointer;">
					<?php echo esc_html__( 'Cancel', 'crawlsage' ); ?>
				</button>
				<button type="button" id="crawlsage-start-audit-selection" disabled
					style="background:#6366f1; color:#fff; border:none; padding:9px 22px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; opacity:0.45; pointer-events:none; transition:all .15s;">
					<?php echo esc_html__( 'Proceed to Step 2: Run Audit', 'crawlsage' ); ?>
				</button>
				<a id="crawlsage-sticky-buy-credits-btn" href="<?php echo esc_url( $saas_billing_url ); ?>" target="_blank"
					style="display:none; background:linear-gradient(135deg,#f59e0b,#ef4444); color:#ffffff; border:none; padding:9px 22px; border-radius:8px; font-size:13px; font-weight:700; text-decoration:none; align-items:center; gap:6px; box-shadow:0 4px 14px rgba(245,158,11,0.4); transition:all .15s;">
					<?php echo esc_html__( 'Buy More Credits ↗', 'crawlsage' ); ?>
				</a>
			</div>
		</div>
	</div>

	<!-- INSUFFICIENT CREDITS MODAL -->
	<div id="crawlsage-insufficient-credits-modal"
		style="display:none; position:fixed; inset:0; z-index:99999; background:rgba(15,23,42,0.65); backdrop-filter:blur(4px); align-items:center; justify-content:center;">
		<div style="background:#ffffff; border-radius:16px; width:460px; max-width:90%; padding:28px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25); text-align:center; border:1px solid #e2e8f0;">
			<div style="width:52px; height:52px; border-radius:50%; background:#fef2f2; color:#ef4444; display:inline-flex; align-items:center; justify-content:center; margin:0 auto 16px auto; border:1px solid #fecaca;">
				<svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24">
					<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
				</svg>
			</div>
			<h3 style="margin:0 0 8px 0; font-size:18px; font-weight:700; color:#0f172a;"><?php echo esc_html__( 'Insufficient Credits', 'crawlsage' ); ?></h3>
			<p id="crawlsage-credit-error-text" style="font-size:13px; color:#64748b; line-height:1.6; margin:0 0 20px 0;">
				<?php echo esc_html__( 'You do not have enough credits to run this audit.', 'crawlsage' ); ?>
			</p>
			<div style="display:flex; gap:12px; justify-content:center;">
				<button type="button" id="crawlsage-close-credit-modal" class="cs-btn cs-btn-secondary" style="padding:9px 18px; font-size:13px; border-radius:8px; cursor:pointer;">
					<?php echo esc_html__( 'Cancel', 'crawlsage' ); ?>
				</button>
				<a id="crawlsage-buy-credits-btn" href="<?php echo esc_url( $saas_billing_url ); ?>" target="_blank" class="cs-btn" style="background:#4f46e5; color:#ffffff; padding:9px 20px; font-size:13px; font-weight:600; border-radius:8px; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
					<?php echo esc_html__( 'Buy More Credits ↗', 'crawlsage' ); ?>
				</a>
			</div>
		</div>
	</div>

</div>
