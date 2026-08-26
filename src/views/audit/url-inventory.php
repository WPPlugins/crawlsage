<?php
/**
 * CrawlSage URL inventory view.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$repo              = new \CrawlSage\Discovery\URL_Repository();
$all_urls          = $repo->get_urls( 1000 );
$total_urls        = count( $all_urls );
$last_discovery_at = sanitize_text_field( (string) get_option( 'crawlsage_last_url_discovery_at', '' ) );

$object_type_filter = sanitize_text_field( (string) wp_unslash( (string) filter_input( INPUT_GET, 'object_type', FILTER_UNSAFE_RAW ) ) );
$editable_filter    = sanitize_text_field( (string) wp_unslash( (string) filter_input( INPUT_GET, 'editable', FILTER_UNSAFE_RAW ) ) );
$search_query       = sanitize_text_field( (string) wp_unslash( (string) filter_input( INPUT_GET, 'q', FILTER_UNSAFE_RAW ) ) );
$paged              = absint( filter_input( INPUT_GET, 'paged', FILTER_VALIDATE_INT ) );
$per_page           = absint( filter_input( INPUT_GET, 'per_page', FILTER_VALIDATE_INT ) );

if ( '' === $object_type_filter ) {
	$object_type_filter = 'all';
}

if ( '' === $editable_filter ) {
	$editable_filter = 'all';
}

$allowed_object_types = array( 'all', 'post', 'page', 'term', 'attachment', 'home' );
$allowed_editable     = array( 'all', 'editable', 'not_editable' );
$allowed_per_page     = array( 10, 20, 50 );

if ( ! in_array( $object_type_filter, $allowed_object_types, true ) ) {
	$object_type_filter = 'all';
}

if ( ! in_array( $editable_filter, $allowed_editable, true ) ) {
	$editable_filter = 'all';
}

if ( ! in_array( $per_page, $allowed_per_page, true ) ) {
	$per_page = 20;
}

if ( $paged < 1 ) {
	$paged = 1;
}

$summary = array(
	'editable'     => 0,
	'not_editable' => 0,
);

foreach ( $all_urls as $row ) {
	$is_editable = ! empty( $row['editable'] );
	if ( $is_editable ) {
		++$summary['editable'];
	} else {
		++$summary['not_editable'];
	}
}

$rows = array_values(
	array_filter(
		$all_urls,
		static function ( array $row ) use ( $object_type_filter, $editable_filter, $search_query ): bool {
			$object_type    = sanitize_text_field( (string) ( $row['object_type'] ?? '' ) );
			$object_subtype = sanitize_text_field( (string) ( $row['object_subtype'] ?? '' ) );
			$url            = esc_url_raw( (string) ( $row['url'] ?? '' ) );
			$is_editable    = ! empty( $row['editable'] );

			$normalized_type = $object_type;
			if ( 'post' === $object_type && 'page' === $object_subtype ) {
				$normalized_type = 'page';
			} elseif ( 'homepage' === $object_type || 'home' === $object_subtype ) {
				$normalized_type = 'home';
			}

			if ( 'all' !== $object_type_filter && $normalized_type !== $object_type_filter ) {
				return false;
			}

			if ( 'editable' === $editable_filter && ! $is_editable ) {
				return false;
			}
			if ( 'not_editable' === $editable_filter && $is_editable ) {
				return false;
			}

			if ( '' !== $search_query ) {
				$needle   = strtolower( $search_query );
				$haystack = strtolower( $url );
				if ( false === strpos( $haystack, $needle ) ) {
					return false;
				}
			}

			return true;
		}
	)
);

$total_filtered = count( $rows );
$total_pages    = max( 1, (int) ceil( $total_filtered / $per_page ) );

if ( $paged > $total_pages ) {
	$paged = $total_pages;
}

$offset       = ( $paged - 1 ) * $per_page;
$visible_rows = array_slice( $rows, $offset, $per_page );

$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'crawlsage-url-inventory';
$base_url     = admin_url( 'admin.php?page=' . $current_page );
$query_args   = array(
	'object_type' => $object_type_filter,
	'editable'    => $editable_filter,
	'q'           => $search_query,
	'per_page'    => $per_page,
);

$pagination_links = paginate_links(
	array(
		'base'      => add_query_arg( array_merge( $query_args, array( 'paged' => '%#%' ) ), $base_url ),
		'format'    => '',
		'current'   => $paged,
		'total'     => $total_pages,
		'prev_text' => __( '« Prev', 'crawlsage' ),
		'next_text' => __( 'Next »', 'crawlsage' ),
		'type'      => 'array',
	)
);
?>
<div class="wrap crawlsage-wrap crawlsage-page">
	<!-- LAYER 1: GLOBAL HEADER BAR -->
	<div class="crawlsage-global-header">
		<div class="crawlsage-header-brand-group">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>" class="crawlsage-header-logo" style="display:inline-flex; align-items:center; gap:8px;">
				<img src="<?php echo esc_url( plugins_url( 'assets/images/crawlsage-favicon.svg', CRAWLSAGE_FILE ) ); ?>" alt="CrawlSage" style="width:24px; height:24px; display:inline-block; vertical-align:middle;" />
				CrawlSage AI SEO Engineer
			</a>
		</div>

		<div class="crawlsage-header-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit' ) ); ?>" class="cs-btn cs-btn-secondary cs-btn-sm">
				<?php esc_html_e( 'Back to Audit Center', 'crawlsage' ); ?>
			</a>
		</div>
	</div>

	<!-- BREADCRUMB NAVIGATION -->
	<div class="crawlsage-breadcrumb" style="margin: 12px 0 16px 0; font-size:12px; color:var(--cs-slate-500);">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage' ) ); ?>" style="color:var(--cs-slate-500); text-decoration:none;"><?php esc_html_e( 'CrawlSage', 'crawlsage' ); ?></a>
		<span style="margin:0 6px;">/</span>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=crawlsage-audit' ) ); ?>" style="color:var(--cs-slate-500); text-decoration:none;"><?php esc_html_e( 'Audit Center', 'crawlsage' ); ?></a>
		<span style="margin:0 6px;">/</span>
		<span style="color:var(--cs-slate-900); font-weight:600;"><?php esc_html_e( 'URL Inventory', 'crawlsage' ); ?></span>
	</div>

	<div class="crawlsage-header" style="margin-bottom: 20px;">
		<h1 class="crawlsage-header-title" style="font-size:24px; font-weight:700; margin:0 0 4px 0;"><?php echo esc_html__( 'URL Inventory', 'crawlsage' ); ?></h1>
		<p class="crawlsage-header-subtitle" style="color:var(--cs-slate-500); margin:0;"><?php echo esc_html__( 'URLs discovered from WordPress posts, pages, taxonomies, media, and public content.', 'crawlsage' ); ?></p>
	</div>

	<div class="crawlsage-grid crawlsage-grid-kpi-4">
		<div class="crawlsage-card crawlsage-stat-card">
			<div class="crawlsage-kpi-value"><?php echo esc_html( (string) $total_urls ); ?></div>
			<div class="crawlsage-kpi-label"><?php echo esc_html__( 'Total URLs', 'crawlsage' ); ?></div>
		</div>
		<div class="crawlsage-card crawlsage-stat-card">
			<div class="crawlsage-kpi-value"><?php echo esc_html( (string) $summary['editable'] ); ?></div>
			<div class="crawlsage-kpi-label"><?php echo esc_html__( 'Editable URLs', 'crawlsage' ); ?></div>
		</div>
		<div class="crawlsage-card crawlsage-stat-card">
			<div class="crawlsage-kpi-value"><?php echo esc_html( (string) $summary['not_editable'] ); ?></div>
			<div class="crawlsage-kpi-label"><?php echo esc_html__( 'Non-editable URLs', 'crawlsage' ); ?></div>
		</div>
		<div class="crawlsage-card crawlsage-stat-card">
			<div class="crawlsage-kpi-value crawlsage-kpi-value-small"><?php echo '' !== $last_discovery_at ? esc_html( $last_discovery_at ) : esc_html__( 'Never', 'crawlsage' ); ?></div>
			<div class="crawlsage-kpi-label"><?php echo esc_html__( 'Last Discovery', 'crawlsage' ); ?></div>
		</div>
	</div>

	<div class="crawlsage-card">
		<p>
			<button type="button" id="crawlsage-discover-urls-button" class="button crawlsage-button-secondary">
				<?php echo esc_html__( 'Discover URLs Now', 'crawlsage' ); ?>
			</button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $current_page ) ); ?>" class="button crawlsage-button-secondary">
				<?php echo esc_html__( 'Refresh', 'crawlsage' ); ?>
			</a>
		</p>
		<div id="crawlsage-discovery-status-message" class="crawlsage-status-message" aria-live="polite"></div>

		<form method="get" action="" class="crawlsage-filters">
			<input type="hidden" name="page" value="<?php echo esc_attr( $current_page ); ?>" />
			<input type="hidden" name="paged" value="1" />
			<select name="object_type">
				<option value="all" <?php selected( 'all', $object_type_filter ); ?>><?php echo esc_html__( 'All Object Types', 'crawlsage' ); ?></option>
				<option value="post" <?php selected( 'post', $object_type_filter ); ?>><?php echo esc_html__( 'Post', 'crawlsage' ); ?></option>
				<option value="page" <?php selected( 'page', $object_type_filter ); ?>><?php echo esc_html__( 'Page', 'crawlsage' ); ?></option>
				<option value="term" <?php selected( 'term', $object_type_filter ); ?>><?php echo esc_html__( 'Term', 'crawlsage' ); ?></option>
				<option value="attachment" <?php selected( 'attachment', $object_type_filter ); ?>><?php echo esc_html__( 'Attachment', 'crawlsage' ); ?></option>
				<option value="home" <?php selected( 'home', $object_type_filter ); ?>><?php echo esc_html__( 'Home', 'crawlsage' ); ?></option>
			</select>
			<select name="editable">
				<option value="all" <?php selected( 'all', $editable_filter ); ?>><?php echo esc_html__( 'All Editability', 'crawlsage' ); ?></option>
				<option value="editable" <?php selected( 'editable', $editable_filter ); ?>><?php echo esc_html__( 'Editable', 'crawlsage' ); ?></option>
				<option value="not_editable" <?php selected( 'not_editable', $editable_filter ); ?>><?php echo esc_html__( 'Not Editable', 'crawlsage' ); ?></option>
			</select>
			<input type="search" name="q" value="<?php echo esc_attr( $search_query ); ?>" placeholder="<?php echo esc_attr__( 'Search URL', 'crawlsage' ); ?>" style="width:500px; max-width:100%; height:34px; box-sizing:border-box; font-size:13px; padding:6px 12px; border:1px solid var(--cs-border-strong); border-radius:6px; background:#fff; color:var(--cs-text-primary);" />
			<button type="submit" class="cs-btn cs-btn-secondary cs-btn-sm" style="height:34px; box-sizing:border-box; padding:0 14px; display:inline-flex; align-items:center; justify-content:center; line-height:1; font-size:13px; margin:0;"><?php echo esc_html__( 'Apply Filters', 'crawlsage' ); ?></button>
		</form>

		<div class="crawlsage-table-wrap">
			<table class="crawlsage-table">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'URL', 'crawlsage' ); ?></th>
						<th><?php echo esc_html__( 'Object Subtype', 'crawlsage' ); ?></th>
						<th><?php echo esc_html__( 'Object ID', 'crawlsage' ); ?></th>
						<th><?php echo esc_html__( 'Editable', 'crawlsage' ); ?></th>
						<th><?php echo esc_html__( 'Indexable', 'crawlsage' ); ?></th>
						<th><?php echo esc_html__( 'Last Seen', 'crawlsage' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $visible_rows ) ) : ?>
						<tr>
							<td colspan="6" class="crawlsage-empty-state"><?php echo esc_html__( 'No URLs found for the selected filters.', 'crawlsage' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $visible_rows as $row ) : ?>
							<?php
							$url            = esc_url_raw( (string) ( $row['url'] ?? '' ) );
							$object_type    = sanitize_text_field( (string) ( $row['object_type'] ?? '' ) );
							$object_subtype = sanitize_text_field( (string) ( $row['object_subtype'] ?? '' ) );
							$object_id      = isset( $row['object_id'] ) ? (int) $row['object_id'] : 0;
							$editable       = ! empty( $row['editable'] );
							$indexable      = ! empty( $row['indexable'] );
							$last_seen_at   = sanitize_text_field( (string) ( $row['last_seen_at'] ?? '' ) );

							$display_url = $url;
							if ( strlen( $display_url ) > 68 ) {
								$display_url = substr( $display_url, 0, 65 ) . '...';
							}
							?>
							<tr>
								<td>
									<?php if ( '' !== $url ) : ?>
										<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( $url ); ?>"><?php echo esc_html( $display_url ); ?></a>
									<?php else : ?>
										<span class="crawlsage-muted"><?php echo esc_html__( 'N/A', 'crawlsage' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( '' !== $object_subtype ) : ?>
										<?php echo esc_html( $object_subtype ); ?>
									<?php else : ?>
										<span class="crawlsage-muted">-</span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( $object_id > 0 ) : ?>
										<?php echo esc_html( (string) $object_id ); ?>
									<?php else : ?>
										<span class="crawlsage-muted">-</span>
									<?php endif; ?>
								</td>
								<td>
									<span class="crawlsage-status-badge <?php echo $editable ? 'crawlsage-status-connected' : 'crawlsage-status-neutral'; ?>">
										<?php echo $editable ? esc_html__( 'Editable', 'crawlsage' ) : esc_html__( 'Not Editable', 'crawlsage' ); ?>
									</span>
								</td>
								<td>
									<span class="crawlsage-status-badge <?php echo $indexable ? 'crawlsage-status-connected' : 'crawlsage-status-warning'; ?>">
										<?php echo $indexable ? esc_html__( 'Indexable', 'crawlsage' ) : esc_html__( 'Noindex', 'crawlsage' ); ?>
									</span>
								</td>
								<td><?php echo '' !== $last_seen_at ? esc_html( $last_seen_at ) : esc_html__( 'N/A', 'crawlsage' ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if ( $total_filtered > 0 ) : ?>
			<div class="crawlsage-pagination-wrap">
				<p class="crawlsage-muted">
					<?php
					$start = $offset + 1;
					$end   = min( $offset + $per_page, $total_filtered );
					echo esc_html(
						sprintf(
							/* translators: 1: start row, 2: end row, 3: total rows */
							__( 'Showing %1$d-%2$d of %3$d URLs', 'crawlsage' ),
							$start,
							$end,
							$total_filtered
						)
					);
					?>
				</p>
				<div class="crawlsage-pagination-controls">
					<form method="get" action="" class="crawlsage-pagination-limit-form">
						<input type="hidden" name="page" value="<?php echo esc_attr( $current_page ); ?>" />
						<input type="hidden" name="object_type" value="<?php echo esc_attr( $object_type_filter ); ?>" />
						<input type="hidden" name="editable" value="<?php echo esc_attr( $editable_filter ); ?>" />
						<input type="hidden" name="q" value="<?php echo esc_attr( $search_query ); ?>" />
						<input type="hidden" name="paged" value="1" />
						<label for="crawlsage-per-page" class="crawlsage-muted"><?php echo esc_html__( 'Show', 'crawlsage' ); ?></label>
						<select id="crawlsage-per-page" name="per_page">
							<option value="10" <?php selected( 10, $per_page ); ?>>10</option>
							<option value="20" <?php selected( 20, $per_page ); ?>>20</option>
							<option value="50" <?php selected( 50, $per_page ); ?>>50</option>
						</select>
					</form>
					<?php if ( ! empty( $pagination_links ) ) : ?>
						<nav class="crawlsage-pagination" aria-label="<?php echo esc_attr__( 'URL inventory pagination', 'crawlsage' ); ?>">
							<?php foreach ( $pagination_links as $link ) : ?>
								<?php echo wp_kses_post( $link ); ?>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>
