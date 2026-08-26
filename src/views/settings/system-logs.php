<?php
/**
 * CrawlSage System Logs View.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

global $wpdb;

$table_name = \CrawlSage\Shared\Logger::table_name();

$today        = gmdate( 'Y-m-d' );
$errors_today = (int) $wpdb->get_var(
	$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		"SELECT COUNT(*) FROM {$table_name} WHERE created_at >= %s AND event_type IN ('connection_failed', 'fix_failed', 'attachment_resolution_failed', 'invalid_signature')",
		$today . ' 00:00:00'
	)
);

// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$all_rows = $wpdb->get_results(
	$wpdb->prepare(
		'SELECT id, event_type, message, context, created_at FROM ' . $table_name . ' ORDER BY created_at DESC, id DESC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		100
	),
	ARRAY_A
);

$event_filter = sanitize_text_field( (string) wp_unslash( (string) filter_input( INPUT_GET, 'event_type', FILTER_UNSAFE_RAW ) ) );
$search_query = sanitize_text_field( (string) wp_unslash( (string) filter_input( INPUT_GET, 'q', FILTER_UNSAFE_RAW ) ) );
$paged        = absint( filter_input( INPUT_GET, 'paged', FILTER_VALIDATE_INT ) );
$per_page     = absint( filter_input( INPUT_GET, 'per_page', FILTER_VALIDATE_INT ) );

if ( '' === $event_filter ) {
	$event_filter = 'all'; }

$event_labels = array(
	'connection_success'      => __( 'Connection Success', 'crawlsage' ),
	'connection_failed'       => __( 'Connection Failed', 'crawlsage' ),
	'fix_applied'             => __( 'Fix Applied', 'crawlsage' ),
	'fix_failed'              => __( 'Fix Failed', 'crawlsage' ),
	'url_discovery_completed' => __( 'URL Discovery Completed', 'crawlsage' ),
);

$rows = array_values(
	array_filter(
		is_array( $all_rows ) ? $all_rows : array(),
		static function ( array $row ) use ( $event_filter, $search_query ): bool {
			$event_type = sanitize_text_field( (string) ( $row['event_type'] ?? '' ) );
			$message    = sanitize_textarea_field( (string) ( $row['message'] ?? '' ) );
			$context    = sanitize_textarea_field( (string) ( $row['context'] ?? '' ) );

			if ( 'all' !== $event_filter && $event_filter !== $event_type ) {
				return false; }
			if ( '' !== $search_query ) {
				$needle = strtolower( $search_query );
				if ( false === strpos( strtolower( $event_type . ' ' . $message . ' ' . $context ), $needle ) ) {
					return false; }
			}
			return true;
		}
	)
);

$total_filtered = count( $rows );
?>

<div class="cs-card" style="margin-bottom:20px;">
	<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
		<h3 style="margin:0; font-size:15px; font-weight:600;">Advanced System Logs & Search Explorer</h3>
		<div style="display:flex; align-items:center; gap:8px;">
			<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=crawlsage_export_logs&format=json' ) ); ?>" class="cs-btn cs-btn-secondary cs-btn-sm" download>
				<span class="dashicons dashicons-download" style="font-size:12px; width:12px; height:12px; line-height:12px; margin-right:4px;"></span> Export Logs (JSON)
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=crawlsage_export_logs&format=txt' ) ); ?>" class="cs-btn cs-btn-secondary cs-btn-sm" download>
				<span class="dashicons dashicons-download" style="font-size:12px; width:12px; height:12px; line-height:12px; margin-right:4px;"></span> Export Logs (TXT)
			</a>
			<button type="button" class="cs-btn cs-btn-secondary cs-btn-sm crawlsage-copy-diagnostics-btn" data-diagnostics="<?php echo esc_attr( 'CrawlSage Diagnostics Status: Healthy. PHP v' . PHP_VERSION . ' WP v' . get_bloginfo( 'version' ) ); ?>">
				Copy Diagnostics Bundle
			</button>
		</div>
	</div>

	<form method="get" action="" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:16px;">
		<input type="hidden" name="page" value="crawlsage-settings" />
		<input type="hidden" name="tab" value="logs" />
		<select name="event_type" style="font-size:12px; padding:4px 8px; border-radius:6px; border:1px solid var(--cs-border-strong);">
			<option value="all" <?php selected( 'all', $event_filter ); ?>>All Log Events</option>
			<?php foreach ( $event_labels as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $event_filter ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="search" name="q" value="<?php echo esc_attr( $search_query ); ?>" placeholder="Search event message or payload" style="font-size:12px; padding:4px 10px; border-radius:6px; border:1px solid var(--cs-border-strong);" />
		<button type="submit" class="cs-btn cs-btn-secondary cs-btn-sm">Apply Filter</button>
	</form>

	<div class="cs-table-wrap">
		<table class="cs-table">
			<thead>
				<tr>
					<th>Time</th>
					<th>Event Type</th>
					<th>Message</th>
					<th>Context Payload</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr>
						<td colspan="4" style="text-align:center; padding:30px; color:var(--cs-text-muted);">No system debug logs recorded.</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php
						$event_type = sanitize_text_field( (string) $row['event_type'] );
						$event_lbl  = isset( $event_labels[ $event_type ] ) ? $event_labels[ $event_type ] : ucwords( str_replace( '_', ' ', $event_type ) );
						$msg        = \CrawlSage\Admin\Admin::mask_log_text( sanitize_textarea_field( (string) $row['message'] ) );
						$context    = (string) $row['context'];
						$status_cls = 'cs-badge-neutral';
						if ( in_array( $event_type, array( 'connection_success', 'fix_applied', 'url_discovery_completed' ), true ) ) {
							$status_cls = 'cs-badge-success'; } elseif ( in_array( $event_type, array( 'connection_failed', 'fix_failed' ), true ) ) {
							$status_cls = 'cs-badge-danger'; }
							?>
						<tr>
							<td style="white-space:nowrap;"><?php echo esc_html( $row['created_at'] ); ?></td>
							<td><span class="cs-badge <?php echo esc_attr( $status_cls ); ?>"><?php echo esc_html( $event_lbl ); ?></span></td>
							<td><?php echo esc_html( $msg ); ?></td>
							<td>
								<?php if ( ! empty( $context ) ) : ?>
									<details style="cursor:pointer; font-size:12px; color:var(--cs-brand-600);">
										<summary>View JSON</summary>
										<pre style="margin:4px 0 0; padding:8px; background:var(--cs-slate-900); color:#38bdf8; font-size:11px; border-radius:4px; max-width:300px; overflow-x:auto;"><?php echo esc_html( $context ); ?></pre>
									</details>
								<?php else : ?>
									<span style="color:var(--cs-text-muted);">-</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
