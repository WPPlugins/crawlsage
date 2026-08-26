<?php
/**
 * Native WordPress UI Extensions for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage native actions component.
 */
class Native_Actions {

	/**
	 * Register actions and filters.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		// Media library extensions.
		add_filter( 'manage_media_columns', array( $this, 'add_media_column' ) );
		add_action( 'manage_media_custom_column', array( $this, 'render_media_column' ), 10, 2 );
	}

	/**
	 * Add crawlsage ALT SEO column to Media library.
	 *
	 * @param array $columns Columns list.
	 * @return array
	 */
	public function add_media_column( array $columns ): array {
		$columns['crawlsage_alt_seo'] = __( 'CrawlSage ALT SEO', 'crawlsage' );
		return $columns;
	}

	/**
	 * Render alt status inside media library rows.
	 *
	 * @param string $column_name Column key.
	 * @param int    $id Media ID.
	 * @return void
	 */
	public function render_media_column( string $column_name, int $id ): void {
		if ( 'crawlsage_alt_seo' !== $column_name ) {
			return;
		}

		$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );

		if ( ! empty( $alt ) ) {
			echo '<span class="crawlsage-status-badge crawlsage-status-connected" style="display:inline-block;padding:2px 6px;">' . esc_html__( 'Alt Tag Present', 'crawlsage' ) . '</span>';
			echo '<div style="font-size:11px;color:#64748b;margin-top:4px;">' . esc_html( $alt ) . '</div>';
		} else {
			echo '<span class="crawlsage-status-badge crawlsage-status-warning" style="display:inline-block;padding:2px 6px;margin-bottom:6px;">' . esc_html__( 'Alt Missing', 'crawlsage' ) . '</span>';

			// Show auto generator helper inline link.
			$ajax_url = admin_url( 'admin-ajax.php?action=crawlsage_media_alt_gen&media_id=' . $id . '&nonce=' . wp_create_nonce( 'media_alt_' . $id ) );
			echo '<div style="font-size:11px;"><a href="#" class="crawlsage-media-alt-btn" data-url="' . esc_url( $ajax_url ) . '" style="color:#6d28d9;font-weight:bold;text-decoration:none;">✨ ' . esc_html__( 'Generate ALT', 'crawlsage' ) . '</a></div>';
		}
	}
}
